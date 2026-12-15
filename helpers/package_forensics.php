<?php
/**
 * Package-input forensic audit.
 *
 * Answers "a number was generated / printed, but the package is not in the
 * system" from the database alone, for any date range:
 *
 *   1. Every shipment, pickup and package that was entered, grouped by day,
 *      with who entered it, when, for whom, and anything that can hide it
 *      from the normal lists.
 *   2. Ghost numbers: numbers handed out by the number registry
 *      (cdb_unique_ids) that never became a record — the classic "SAS on the
 *      box, nothing in the system". Each is paired with the record that was
 *      most probably saved in its place.
 *   3. Rejected save attempts, deletions/cancellations, labels printed for
 *      records that no longer exist, and duplicate numbers.
 *   4. A full activity timeline of package input.
 *
 * Read-only: nothing here writes to the database.
 *
 * Clocks: records and the activity log are stamped by PHP in the system time
 * zone (cdb_settings.timezone). The registry is stamped by MySQL NOW(), which
 * may run on another zone. The offset is measured once and applied, so every
 * time shown is in system time.
 */

if (!function_exists('cdp_pfDb')) {

    function cdp_pfDb()
    {
        static $db = null;
        if ($db === null) {
            $db = new Conexion;
        }
        return $db;
    }

    /** Run a query and return all rows (objects). Never throws. */
    function cdp_pfRows($sql, array $bind = [])
    {
        try {
            $db = cdp_pfDb();
            $db->cdp_query($sql);
            foreach ($bind as $k => $v) {
                $db->bind($k, $v);
            }
            $rows = $db->cdp_registros();
            return is_array($rows) ? $rows : [];
        } catch (Throwable $e) {
            error_log('PACKAGE_FORENSICS ' . $e->getMessage());
            return [];
        }
    }

    function cdp_pfTableExists($table)
    {
        static $cache = [];
        if (!isset($cache[$table])) {
            $r = cdp_pfRows("SELECT COUNT(*) AS n FROM information_schema.TABLES
                              WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :t", [':t' => $table]);
            $cache[$table] = $r && (int) $r[0]->n > 0;
        }
        return $cache[$table];
    }

    function cdp_pfColumnExists($table, $col)
    {
        static $cache = [];
        $k = $table . '.' . $col;
        if (!isset($cache[$k])) {
            $r = cdp_pfRows("SELECT COUNT(*) AS n FROM information_schema.COLUMNS
                              WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :t AND COLUMN_NAME = :c",
                [':t' => $table, ':c' => $col]);
            $cache[$k] = $r && (int) $r[0]->n > 0;
        }
        return $cache[$k];
    }

    /**
     * Seconds to ADD to a MySQL NOW() timestamp to get system (PHP) time.
     * Rounded to the nearest 15 minutes so request latency does not leak in.
     */
    function cdp_pfDbOffset()
    {
        static $off = null;
        if ($off === null) {
            $r = cdp_pfRows("SELECT NOW() AS n");
            $dbNow = $r ? strtotime($r[0]->n) : time();
            $raw = time() - $dbNow;
            $off = (int) (round($raw / 900) * 900);
        }
        return $off;
    }

    function cdp_pfDbToApp($ts)
    {
        if (!$ts) {
            return '';
        }
        return date('Y-m-d H:i:s', strtotime($ts) + cdp_pfDbOffset());
    }

    function cdp_pfAppToDb($ts)
    {
        return date('Y-m-d H:i:s', strtotime($ts) - cdp_pfDbOffset());
    }

    /** Validate a Y-m-d date, falling back to $default. */
    function cdp_pfDate($v, $default)
    {
        $v = trim((string) $v);
        $d = DateTime::createFromFormat('Y-m-d', $v);
        return ($d && $d->format('Y-m-d') === $v) ? $v : $default;
    }

    /** Lookup maps used to make ids readable. */
    function cdp_pfMaps()
    {
        static $m = null;
        if ($m !== null) {
            return $m;
        }
        $m = ['users' => [], 'styles' => [], 'category' => [], 'agency' => [], 'offices' => []];
        foreach (cdp_pfRows("SELECT id, username, fname, lname, locker, userlevel FROM cdb_users") as $r) {
            $m['users'][(int) $r->id] = $r;
        }
        foreach (cdp_pfRows("SELECT id, mod_style FROM cdb_styles") as $r) {
            $m['styles'][(int) $r->id] = $r->mod_style;
        }
        foreach (cdp_pfRows("SELECT id, name_item FROM cdb_category") as $r) {
            $m['category'][(int) $r->id] = $r->name_item;
        }
        if (cdp_pfTableExists('cdb_branchoffices')) {
            foreach (cdp_pfRows("SELECT id, name_branch FROM cdb_branchoffices") as $r) {
                $m['agency'][(int) $r->id] = $r->name_branch;
            }
        }
        if (cdp_pfTableExists('cdb_offices')) {
            foreach (cdp_pfRows("SELECT id, name_off FROM cdb_offices") as $r) {
                $m['offices'][(int) $r->id] = $r->name_off;
            }
        }
        return $m;
    }

    function cdp_pfUserName($id)
    {
        $id = (int) $id;
        if ($id <= 0) {
            return '';
        }
        $u = cdp_pfMaps()['users'][$id] ?? null;
        if (!$u) {
            return '#' . $id . ' (user not found)';
        }
        $name = trim($u->fname . ' ' . $u->lname);
        return ($name !== '' ? $name : $u->username) . ($u->username !== '' && $name !== '' ? ' (' . $u->username . ')' : '');
    }

    function cdp_pfCustomerName($id)
    {
        $id = (int) $id;
        if ($id <= 0) {
            return '';
        }
        $u = cdp_pfMaps()['users'][$id] ?? null;
        if (!$u) {
            return '#' . $id . ' (customer not found)';
        }
        $name = trim($u->fname . ' ' . $u->lname);
        return ($name !== '' ? $name : $u->username) . ($u->locker ? ' · ' . $u->locker : '');
    }

    /**
     * When a record was saved. order_date is the save day (a DATE column on
     * most installs); order_datetime carries the time of day of the save
     * (form date + server time). Combine them.
     */
    function cdp_pfSavedAt($orderDate, $orderDatetime)
    {
        $d = (string) $orderDate;
        if (strlen($d) <= 10) {
            $time = $orderDatetime ? substr((string) $orderDatetime, 11, 8) : '';
            return $d . ($time !== '' ? ' ' . $time : '');
        }
        return $d;
    }

    /**
     * Everything entered in the range: shipments and pickups (cdb_add_order)
     * and customer packages (cdb_customers_packages).
     */
    function cdp_pfRecords($from, $to)
    {
        $maps = cdp_pfMaps();
        $out = [];
        $fromTs = $from . ' 00:00:00';
        $toTs = $to . ' 23:59:59';

        // Tracking numbers typed in (cdb_package_tracking_number is keyed by
        // order_id, which both families use, so it is attached to shipments).
        $trk = [];
        if (cdp_pfTableExists('cdb_package_tracking_number')) {
            foreach (cdp_pfRows("SELECT t.order_id, GROUP_CONCAT(DISTINCT t.tracking_number SEPARATOR ', ') AS nums
                                   FROM cdb_package_tracking_number t
                                   INNER JOIN cdb_add_order a ON a.order_id = t.order_id
                                  WHERE a.order_date BETWEEN :f AND :t
                                    AND t.tracking_number <> ''
                                  GROUP BY t.order_id", [':f' => $fromTs, ':t' => $toTs]) as $r) {
                $trk[(int) $r->order_id] = $r->nums;
            }
        }

        // Registry stamp of each number (when the number was handed out).
        $reg = [];
        if (cdp_pfTableExists('cdb_unique_ids')) {
            foreach (cdp_pfRows("SELECT scope, value, created_at FROM cdb_unique_ids
                                  WHERE scope IN ('order_no','package_no')
                                    AND created_at BETWEEN :f AND :t",
                [':f' => cdp_pfAppToDb($fromTs), ':t' => cdp_pfAppToDb($toTs . '')]) as $r) {
                $reg[$r->scope . '|' . $r->value] = cdp_pfDbToApp($r->created_at);
            }
        }

        // Activity-log footprint per record: explicit create entry, prints, edits.
        $logCreate = $logPrint = $logEdit = [];
        if (cdp_pfTableExists('cdb_activity_log')) {
            foreach (cdp_pfRows("SELECT entity_type, entity_id, verb, COUNT(*) AS n, MIN(created_at) AS first_at
                                   FROM cdb_activity_log
                                  WHERE created_at >= :f
                                    AND entity_type IN ('shipment','pickup','package','document')
                                    AND verb IN ('create','print','update')
                                  GROUP BY entity_type, entity_id, verb", [':f' => $fromTs]) as $r) {
                $k = (string) $r->entity_id;
                if ($r->verb === 'create') {
                    $logCreate[$r->entity_type . '|' . $k] = $r->first_at;
                } elseif ($r->verb === 'print') {
                    $logPrint[$k] = ($logPrint[$k] ?? 0) + (int) $r->n;
                } else {
                    $logEdit[$r->entity_type . '|' . $k] = (int) $r->n;
                }
            }
        }

        $hasDeleted = cdp_pfColumnExists('cdb_add_order', 'is_deleted');
        $airIds = function_exists('cdp_shipCategoryIds') ? cdp_shipCategoryIds('air') : [];

        $ship = cdp_pfRows("SELECT a.order_id, a.user_id, a.order_prefix, a.order_no, a.order_date, a.order_datetime,
                                   a.sender_id, a.receiver_id, a.agency, a.origin_off, a.order_item_category,
                                   a.status_courier, a.status_invoice, a.is_pickup, a.is_consolidate,
                                   a.order_incomplete, a.total_weight, a.total_order, a.reason_cancel"
            . ($hasDeleted ? ", a.is_deleted" : ", 0 AS is_deleted") . "
                              FROM cdb_add_order a
                             WHERE a.order_date BETWEEN :f AND :t
                             ORDER BY a.order_date, a.order_id", [':f' => $fromTs, ':t' => $toTs]);

        foreach ($ship as $r) {
            $type = (int) $r->is_pickup === 1 ? 'Pickup' : 'Shipment';
            $flags = [];
            $sid = (int) $r->status_courier;
            if (!isset($maps['styles'][$sid])) {
                $flags[] = 'HIDDEN: status #' . $sid . ' does not exist, so the shipment list cannot show it';
            }
            if ($sid === 14) {
                $flags[] = 'HIDDEN: status 14 is excluded from the shipment list';
            }
            if ($sid === 21) {
                $flags[] = 'Cancelled' . ($r->reason_cancel ? ' (' . $r->reason_cancel . ')' : '');
            }
            if ((int) $r->is_deleted === 1) {
                $flags[] = 'Marked deleted';
            }
            $cat = (int) $r->order_item_category;
            if (!isset($maps['category'][$cat])) {
                $flags[] = 'HIDDEN from Air/Sea menus: category #' . $cat . ' does not exist';
            }
            if ((int) $r->sender_id <= 0 || !isset($maps['users'][(int) $r->sender_id])) {
                $flags[] = 'No valid customer attached';
            }
            if ((int) $r->agency <= 0) {
                $flags[] = 'No agency (agency users cannot see it)';
            }
            $no = (string) $r->order_no;
            $out[] = [
                'type'         => $type,
                'id'           => (int) $r->order_id,
                'number'       => $r->order_prefix . $no,
                'entered_at'   => cdp_pfSavedAt($r->order_date, $r->order_datetime),
                'form_date'    => $r->order_datetime,
                'number_given' => $reg['order_no|' . $no] ?? '',
                'entered_by'   => cdp_pfUserName($r->user_id),
                'entered_by_id'=> (int) $r->user_id,
                'customer'     => cdp_pfCustomerName($r->sender_id),
                'customer_id'  => (int) $r->sender_id,
                'recipient_id' => (int) $r->receiver_id,
                'tracking'     => $trk[(int) $r->order_id] ?? '',
                'mode'         => in_array($cat, $airIds, true) ? 'Air' : ($maps['category'][$cat] ?? ('#' . $cat)),
                'status'       => $maps['styles'][$sid] ?? ('#' . $sid),
                'agency'       => $maps['agency'][(int) $r->agency] ?? ((int) $r->agency ? '#' . (int) $r->agency : ''),
                'office'       => $maps['offices'][(int) $r->origin_off] ?? '',
                'weight'       => $r->total_weight,
                'total'        => $r->total_order,
                'consolidated' => (int) $r->is_consolidate === 1 ? 'Yes' : '',
                'log_created'  => $logCreate[strtolower($type) . '|' . (int) $r->order_id] ?? '',
                'prints'       => $logPrint[(string) (int) $r->order_id] ?? 0,
                'edits'        => $logEdit[strtolower($type) . '|' . (int) $r->order_id] ?? 0,
                'flags'        => implode('; ', $flags),
            ];
        }

        if (cdp_pfTableExists('cdb_customers_packages')) {
            $pk = cdp_pfRows("SELECT a.order_id, a.user_id, a.order_prefix, a.order_no, a.order_date, a.order_datetime,
                                     a.sender_id, a.agency, a.origin_off, a.order_item_category, a.status_courier,
                                     a.status_invoice, a.is_prealert, a.is_consolidate, a.total_weight, a.total_order,
                                     a.tracking_purchase
                                FROM cdb_customers_packages a
                               WHERE a.order_date BETWEEN :f AND :t
                               ORDER BY a.order_date, a.order_id", [':f' => $fromTs, ':t' => $toTs]);
            foreach ($pk as $r) {
                $flags = [];
                $sid = (int) $r->status_courier;
                if (!isset($maps['styles'][$sid])) {
                    $flags[] = 'HIDDEN: status #' . $sid . ' does not exist, so the package list cannot show it';
                }
                if ((int) $r->sender_id <= 0 || !isset($maps['users'][(int) $r->sender_id])) {
                    $flags[] = 'No valid customer attached';
                }
                if ((int) $r->agency <= 0) {
                    $flags[] = 'No agency (agency users cannot see it)';
                }
                $no = (string) $r->order_no;
                $out[] = [
                    'type'         => 'Package',
                    'id'           => (int) $r->order_id,
                    'number'       => $r->order_prefix . $no,
                    'entered_at'   => cdp_pfSavedAt($r->order_date, $r->order_datetime),
                    'form_date'    => $r->order_datetime,
                    'number_given' => $reg['package_no|' . $no] ?? '',
                    'entered_by'   => cdp_pfUserName($r->user_id),
                    'entered_by_id'=> (int) $r->user_id,
                    'customer'     => cdp_pfCustomerName($r->sender_id),
                    'customer_id'  => (int) $r->sender_id,
                    'recipient_id' => 0,
                    'tracking'     => (string) $r->tracking_purchase,
                    'mode'         => $maps['category'][(int) $r->order_item_category] ?? '',
                    'status'       => $maps['styles'][$sid] ?? ('#' . $sid),
                    'agency'       => $maps['agency'][(int) $r->agency] ?? ((int) $r->agency ? '#' . (int) $r->agency : ''),
                    'office'       => $maps['offices'][(int) $r->origin_off] ?? '',
                    'weight'       => $r->total_weight,
                    'total'        => $r->total_order,
                    'consolidated' => (int) $r->is_consolidate === 1 ? 'Yes' : '',
                    'log_created'  => $logCreate['package|' . (int) $r->order_id] ?? '',
                    'prints'       => 0,
                    'edits'        => $logEdit['package|' . (int) $r->order_id] ?? 0,
                    'flags'        => implode('; ', $flags),
                ];
            }
        }

        usort($out, function ($a, $b) {
            return strcmp($a['entered_at'], $b['entered_at']) ?: ($a['id'] <=> $b['id']);
        });
        return $out;
    }

    /** Endpoints that create shipments / pickups / packages. */
    function cdp_pfInputEndpointSql($col = 'endpoint')
    {
        return "($col LIKE '%add_courier%' OR $col LIKE '%add_pickup%'
              OR $col LIKE '%add_customers_packages%' OR $col LIKE '%import_excel_add_courier%')";
    }

    /** Decode the params an activity-log row captured. */
    function cdp_pfParams($metaJson)
    {
        $m = json_decode((string) $metaJson, true);
        return (is_array($m) && isset($m['params']) && is_array($m['params'])) ? $m['params'] : [];
    }

    /**
     * Save attempts that did NOT produce a record. A successful single save
     * writes its own "Created …" entry; when the handler refuses the save
     * (tariff not found, validation, agency, insert error) only the automatic
     * entry is written, carrying what the form posted — including the number
     * that was on screen.
     */
    function cdp_pfRejectedAttempts($from, $to)
    {
        if (!cdp_pfTableExists('cdb_activity_log')) {
            return [];
        }
        $rows = cdp_pfRows("SELECT id, created_at, user_id, actor_name, actor_username, role_name, endpoint, meta, ip, outcome
                              FROM cdb_activity_log
                             WHERE created_at BETWEEN :f AND :t
                               AND " . cdp_pfInputEndpointSql() . "
                               AND (entity_type = '' OR entity_type IS NULL)
                             ORDER BY created_at",
            [':f' => $from . ' 00:00:00', ':t' => $to . ' 23:59:59']);
        $out = [];
        foreach ($rows as $r) {
            $p = cdp_pfParams($r->meta);
            $batch = (strpos($r->endpoint, 'multiple') !== false || strpos($r->endpoint, 'import') !== false);
            $no = trim((string) ($p['order_no'] ?? ''));
            $prefix = (string) ($p['code_prefix'] ?? '');
            $exists = '';
            if ($no !== '') {
                $table = strpos($r->endpoint, 'customers_packages') !== false ? 'cdb_customers_packages' : 'cdb_add_order';
                $hit = cdp_pfRows("SELECT order_id, order_prefix, order_no FROM $table WHERE order_no = :n LIMIT 1", [':n' => $no]);
                $exists = $hit ? ('Yes: ' . $hit[0]->order_prefix . $hit[0]->order_no . ' (id ' . $hit[0]->order_id . ')') : 'NO';
            }
            $out[] = [
                'at'          => $r->created_at,
                'user'        => trim($r->actor_name . ($r->actor_username ? ' (' . $r->actor_username . ')' : '')),
                'user_id'     => (int) $r->user_id,
                'role'        => $r->role_name,
                'endpoint'    => basename($r->endpoint),
                'kind'        => $batch ? 'Batch/import (may have succeeded)' : 'Save refused or failed',
                'number'      => $no !== '' ? $prefix . $no : '',
                'raw_no'      => $no,
                'in_system'   => $exists,
                'customer'    => isset($p['sender_id']) ? cdp_pfCustomerName($p['sender_id']) : '',
                'customer_id' => (int) ($p['sender_id'] ?? 0),
                'ip'          => $r->ip,
            ];
        }
        return $out;
    }

    /**
     * Numbers the registry handed out that never became a record, each paired
     * with the record most probably saved instead (same type, entered by the
     * same person / for the same customer, shortly after).
     */
    function cdp_pfGhostNumbers($from, $to, array $records, array $attempts)
    {
        if (!cdp_pfTableExists('cdb_unique_ids')) {
            return [];
        }
        $core = class_exists('Core') ? new Core() : null;
        $prefixes = [
            'order_no'       => $core ? (string) $core->prefix : '',
            'package_no'     => $core ? (string) $core->prefix_online_shopping : '',
            'consolidate_no' => $core ? (string) $core->prefix_consolidate : '',
        ];
        // u.* so the per-person columns (held_by, status) are read when the
        // registry has them, without failing on an older registry.
        $rows = cdp_pfRows("SELECT u.*
                              FROM cdb_unique_ids u
                             WHERE u.scope IN ('order_no','package_no','consolidate_no')
                               AND u.created_at BETWEEN :f AND :t
                               AND NOT (u.scope = 'order_no'   AND EXISTS (SELECT 1 FROM cdb_add_order a WHERE a.order_no = u.value))
                               AND NOT (u.scope = 'package_no' AND EXISTS (SELECT 1 FROM cdb_customers_packages p WHERE p.order_no = u.value))
                               AND NOT (u.scope = 'consolidate_no' AND (
                                        EXISTS (SELECT 1 FROM cdb_consolidate c WHERE c.c_no = u.value)
                                     OR EXISTS (SELECT 1 FROM cdb_consolidate_packages c2 WHERE c2.c_no = u.value)))
                             ORDER BY u.created_at",
            [':f' => cdp_pfAppToDb($from . ' 00:00:00'), ':t' => cdp_pfAppToDb($to . ' 23:59:59')]);

        // Index attempts by posted number.
        $byNo = [];
        foreach ($attempts as $a) {
            if ($a['raw_no'] !== '') {
                $byNo[$a['raw_no']][] = $a;
            }
        }

        $out = [];
        foreach ($rows as $g) {
            $at = cdp_pfDbToApp($g->created_at);
            $atTs = strtotime($at);
            $tries = $byNo[$g->value] ?? [];
            $who = $tries ? $tries[0]['user'] : '';
            $whoId = $tries ? $tries[0]['user_id'] : 0;
            // Numbers issued per person record who they were issued to.
            if (!empty($g->held_by)) {
                $whoId = (int) $g->held_by;
                $who = cdp_pfUserName($whoId);
            }
            $cust = $tries ? $tries[0]['customer_id'] : 0;

            // Candidate replacement: a record of the same family entered within
            // 30 minutes after the number was handed out. Same customer scores
            // highest, then same person, then nearest in time.
            $best = null;
            $bestScore = -1;
            foreach ($records as $r) {
                $fam = $r['type'] === 'Package' ? 'package_no' : 'order_no';
                if ($fam !== $g->scope) {
                    continue;
                }
                $t = strtotime($r['number_given'] ?: $r['entered_at']);
                $d = $t - $atTs;
                if ($d < 0 || $d > 1800) {
                    continue;
                }
                $score = 0;
                if ($cust && $r['customer_id'] === $cust) {
                    $score += 100;
                }
                if ($whoId && $r['entered_by_id'] === $whoId) {
                    $score += 50;
                }
                $score += (int) round((1800 - $d) / 60); // nearer = better
                if ($score > $bestScore) {
                    $bestScore = $score;
                    $best = $r;
                }
            }

            $why = [];
            if (!empty($g->held_by)) {
                $why[] = 'issued to ' . $who . ' when they opened the form; NOT SAVED in the system';
            }
            if ($tries) {
                $why[] = count($tries) . ' refused save attempt(s) with this number';
            } else {
                $why[] = 'no refused attempt logged (network drop, double click, or form closed after the number was claimed)';
            }
            $out[] = [
                'number'       => $prefixes[$g->scope] . $g->value,
                'raw_no'       => $g->value,
                'scope'        => $g->scope === 'order_no' ? 'Shipment / pickup' : ($g->scope === 'package_no' ? 'Package' : 'Consolidation'),
                'given_at'     => $at,
                'by'           => $who,
                'customer'     => $tries ? $tries[0]['customer'] : '',
                'why'          => implode('; ', $why),
                'probably_now' => $best ? $best['number'] : '',
                'probably_id'  => $best ? $best['id'] : 0,
                'probably_type'=> $best ? $best['type'] : '',
                'probably_by'  => $best ? $best['entered_by'] : '',
                'probably_for' => $best ? $best['customer'] : '',
                'probably_at'  => $best ? $best['entered_at'] : '',
                'confidence'   => $best ? ($bestScore >= 100 ? 'High (same customer)' : ($bestScore >= 50 ? 'Medium (same staff member)' : 'Low (time only)')) : '',
            ];
        }
        return $out;
    }

    /** Deletions, cancellations and other removals of package-input records. */
    function cdp_pfRemovals($from, $to)
    {
        $out = [];
        if (cdp_pfTableExists('cdb_activity_log')) {
            foreach (cdp_pfRows("SELECT created_at, actor_name, actor_username, module, verb, summary, entity_type,
                                        entity_id, entity_label, status_name, endpoint
                                   FROM cdb_activity_log
                                  WHERE created_at BETWEEN :f AND :t
                                    AND module IN ('shipments','pickups','packages','consolidations','warehouse')
                                    AND (verb = 'delete' OR status_name LIKE '%cancel%' OR endpoint LIKE '%cancel%'
                                         OR endpoint LIKE '%delete%')
                                  ORDER BY created_at",
                [':f' => $from . ' 00:00:00', ':t' => $to . ' 23:59:59']) as $r) {
                $out[] = [
                    'at'     => $r->created_at,
                    'user'   => trim($r->actor_name . ($r->actor_username ? ' (' . $r->actor_username . ')' : '')),
                    'what'   => $r->summary,
                    'record' => $r->entity_label !== '' ? $r->entity_label : ($r->entity_id !== '' ? '#' . $r->entity_id : basename($r->endpoint)),
                    'source' => 'Activity log',
                ];
            }
        }
        if (cdp_pfTableExists('cdb_order_user_history')) {
            foreach (cdp_pfRows("SELECT h.date_history, h.user_id, h.order_id, h.order_track, h.action
                                   FROM cdb_order_user_history h
                                  WHERE h.date_history BETWEEN :f AND :t
                                    AND (h.action LIKE '%delet%' OR h.action LIKE '%cancel%' OR h.action LIKE '%elimin%'
                                         OR h.action LIKE '%anul%')
                                  ORDER BY h.date_history",
                [':f' => $from . ' 00:00:00', ':t' => $to . ' 23:59:59']) as $r) {
                $out[] = [
                    'at'     => $r->date_history,
                    'user'   => cdp_pfUserName($r->user_id),
                    'what'   => strip_tags((string) $r->action),
                    'record' => $r->order_track ?: ('#' . $r->order_id),
                    'source' => 'Shipment history',
                ];
            }
        }
        usort($out, function ($a, $b) { return strcmp($a['at'], $b['at']); });
        return $out;
    }

    /** Label / document prints whose record no longer exists. */
    function cdp_pfOrphanPrints($from, $to)
    {
        if (!cdp_pfTableExists('cdb_activity_log')) {
            return [];
        }
        $out = [];
        foreach (cdp_pfRows("SELECT l.created_at, l.actor_name, l.actor_username, l.entity_id, l.endpoint
                               FROM cdb_activity_log l
                              WHERE l.created_at BETWEEN :f AND :t
                                AND l.verb = 'print' AND l.entity_type = 'document'
                                AND l.entity_id REGEXP '^[0-9]+$'
                              ORDER BY l.created_at",
            [':f' => $from . ' 00:00:00', ':t' => $to . ' 23:59:59']) as $r) {
            $page = basename($r->endpoint, '.php');
            $isPkg = (strpos($page, 'package') !== false && strpos($page, 'consolidate') === false);
            $isCons = strpos($page, 'consolidate') !== false;
            if ($isCons) {
                continue;
            }
            $table = $isPkg ? 'cdb_customers_packages' : 'cdb_add_order';
            $hit = cdp_pfRows("SELECT 1 AS x FROM $table WHERE order_id = :id LIMIT 1", [':id' => (int) $r->entity_id]);
            if ($hit) {
                continue;
            }
            $out[] = [
                'at'     => $r->created_at,
                'user'   => trim($r->actor_name . ($r->actor_username ? ' (' . $r->actor_username . ')' : '')),
                'page'   => $page,
                'id'     => (int) $r->entity_id,
            ];
        }
        return $out;
    }

    /** The same full number stored on more than one record. */
    function cdp_pfDuplicates()
    {
        $out = [];
        foreach (['cdb_add_order' => 'Shipment/pickup', 'cdb_customers_packages' => 'Package'] as $t => $label) {
            if (!cdp_pfTableExists($t)) {
                continue;
            }
            foreach (cdp_pfRows("SELECT CONCAT(order_prefix, order_no) AS num, COUNT(*) AS n,
                                        GROUP_CONCAT(order_id ORDER BY order_id) AS ids,
                                        MIN(order_date) AS first_at, MAX(order_date) AS last_at
                                   FROM $t GROUP BY order_prefix, order_no HAVING COUNT(*) > 1
                                  ORDER BY last_at DESC LIMIT 500") as $r) {
                $out[] = ['type' => $label, 'number' => $r->num, 'count' => (int) $r->n, 'ids' => $r->ids,
                          'first_at' => $r->first_at, 'last_at' => $r->last_at];
            }
        }
        return $out;
    }

    /** Every package-input action in the activity log (the raw timeline). */
    function cdp_pfTimeline($from, $to, $limit = 5000)
    {
        if (!cdp_pfTableExists('cdb_activity_log')) {
            return [];
        }
        $out = [];
        foreach (cdp_pfRows("SELECT created_at, actor_name, actor_username, role_name, module, verb, summary,
                                    entity_type, entity_id, entity_label, status_name, endpoint, ip
                               FROM cdb_activity_log
                              WHERE created_at BETWEEN :f AND :t
                                AND module IN ('shipments','pickups','packages','consolidations','warehouse')
                                AND verb <> 'view'
                              ORDER BY created_at
                              LIMIT " . (int) $limit,
            [':f' => $from . ' 00:00:00', ':t' => $to . ' 23:59:59']) as $r) {
            $out[] = [
                'at'     => $r->created_at,
                'user'   => trim($r->actor_name . ($r->actor_username ? ' (' . $r->actor_username . ')' : '')),
                'role'   => $r->role_name,
                'action' => $r->verb,
                'what'   => $r->summary,
                'record' => $r->entity_label !== '' ? $r->entity_label : ($r->entity_id !== '' ? '#' . $r->entity_id : ''),
                'status' => (string) $r->status_name,
                'page'   => basename((string) $r->endpoint),
                'ip'     => $r->ip,
            ];
        }
        return $out;
    }

    /**
     * Everything the database knows about one number (e.g. "SAS079872" or
     * "079872"): records, registry, refused attempts, log mentions, history,
     * typed tracking numbers.
     */
    function cdp_pfLookup($q)
    {
        $q = strtoupper(trim((string) $q));
        $digits = preg_match('/(\d{3,})\s*$/', $q, $m) ? $m[1] : '';
        $like = '%' . ($digits !== '' ? $digits : $q) . '%';
        $res = ['query' => $q, 'digits' => $digits, 'records' => [], 'registry' => [], 'log' => [], 'history' => [], 'tracking' => []];

        foreach (cdp_pfRows("SELECT order_id, order_prefix, order_no, order_date, order_datetime, user_id, sender_id, status_courier, is_pickup
                               FROM cdb_add_order WHERE CONCAT(order_prefix, order_no) LIKE :l OR order_no LIKE :l2 LIMIT 50",
            [':l' => $like, ':l2' => $like]) as $r) {
            $res['records'][] = ['type' => (int) $r->is_pickup ? 'Pickup' : 'Shipment', 'id' => (int) $r->order_id,
                'number' => $r->order_prefix . $r->order_no, 'at' => cdp_pfSavedAt($r->order_date, $r->order_datetime), 'by' => cdp_pfUserName($r->user_id),
                'customer' => cdp_pfCustomerName($r->sender_id), 'status' => cdp_pfMaps()['styles'][(int) $r->status_courier] ?? ('#' . (int) $r->status_courier)];
        }
        if (cdp_pfTableExists('cdb_customers_packages')) {
            foreach (cdp_pfRows("SELECT order_id, order_prefix, order_no, order_date, order_datetime, user_id, sender_id, status_courier
                                   FROM cdb_customers_packages WHERE CONCAT(order_prefix, order_no) LIKE :l OR order_no LIKE :l2 LIMIT 50",
                [':l' => $like, ':l2' => $like]) as $r) {
                $res['records'][] = ['type' => 'Package', 'id' => (int) $r->order_id,
                    'number' => $r->order_prefix . $r->order_no, 'at' => cdp_pfSavedAt($r->order_date, $r->order_datetime), 'by' => cdp_pfUserName($r->user_id),
                    'customer' => cdp_pfCustomerName($r->sender_id), 'status' => cdp_pfMaps()['styles'][(int) $r->status_courier] ?? ('#' . (int) $r->status_courier)];
            }
        }
        if (cdp_pfTableExists('cdb_unique_ids') && $digits !== '') {
            foreach (cdp_pfRows("SELECT * FROM cdb_unique_ids WHERE value = :v", [':v' => $digits]) as $r) {
                $res['registry'][] = ['scope' => $r->scope, 'value' => $r->value, 'at' => cdp_pfDbToApp($r->created_at),
                    'issued_to' => !empty($r->held_by) ? cdp_pfUserName((int) $r->held_by) : ''];
            }
        }
        if (cdp_pfTableExists('cdb_activity_log')) {
            foreach (cdp_pfRows("SELECT created_at, actor_name, actor_username, verb, summary, entity_label, endpoint, meta
                                   FROM cdb_activity_log
                                  WHERE entity_label LIKE :l OR summary LIKE :l2 OR meta LIKE :l3
                                  ORDER BY created_at LIMIT 200",
                [':l' => $like, ':l2' => $like, ':l3' => $like]) as $r) {
                $p = cdp_pfParams($r->meta);
                $res['log'][] = ['at' => $r->created_at,
                    'user' => trim($r->actor_name . ($r->actor_username ? ' (' . $r->actor_username . ')' : '')),
                    'action' => $r->verb, 'what' => $r->summary, 'page' => basename((string) $r->endpoint),
                    'posted' => isset($p['order_no']) ? ((string) ($p['code_prefix'] ?? '') . $p['order_no']
                        . (isset($p['sender_id']) ? ' for ' . cdp_pfCustomerName($p['sender_id']) : '')) : ''];
            }
        }
        if (cdp_pfTableExists('cdb_order_user_history')) {
            foreach (cdp_pfRows("SELECT date_history, user_id, order_id, order_track, action FROM cdb_order_user_history
                                  WHERE order_track LIKE :l OR action LIKE :l2 ORDER BY date_history LIMIT 200",
                [':l' => $like, ':l2' => $like]) as $r) {
                $res['history'][] = ['at' => $r->date_history, 'user' => cdp_pfUserName($r->user_id),
                    'record' => $r->order_track ?: ('#' . $r->order_id), 'what' => strip_tags((string) $r->action)];
            }
        }
        if (cdp_pfTableExists('cdb_package_tracking_number')) {
            foreach (cdp_pfRows("SELECT order_id, tracking_number FROM cdb_package_tracking_number
                                  WHERE tracking_number LIKE :l LIMIT 50", [':l' => $like]) as $r) {
                $res['tracking'][] = ['order_id' => (int) $r->order_id, 'tracking' => $r->tracking_number];
            }
        }
        return $res;
    }

    /** Records grouped by day: day => [rows]. */
    function cdp_pfByDay(array $records)
    {
        $days = [];
        foreach ($records as $r) {
            $days[substr($r['entered_at'], 0, 10)][] = $r;
        }
        ksort($days);
        return $days;
    }

    /** Write one section as CSV to the output stream. */
    function cdp_pfCsvSection($fh, $title, array $rows)
    {
        fputcsv($fh, []);
        fputcsv($fh, ['### ' . $title . ' (' . count($rows) . ')']);
        if (!$rows) {
            fputcsv($fh, ['(none)']);
            return;
        }
        fputcsv($fh, array_keys($rows[0]));
        foreach ($rows as $r) {
            fputcsv($fh, array_map(function ($v) { return is_scalar($v) || $v === null ? (string) $v : json_encode($v); }, array_values($r)));
        }
    }
}
