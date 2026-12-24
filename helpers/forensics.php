<?php
/**
 * Forensics engine (Insights › Forensics, forensics.php).
 *
 * Reads every table that records something about a parcel, a person or an action and turns it into one
 * normalised event stream, so any record, staff member, customer or day can be traced end to end:
 *
 *   record     the shipment / pickup / package / consolidation row itself (creation)
 *   registry   cdb_unique_ids: when each number was handed out (also numbers that never became a record)
 *   activity   cdb_activity_log: every create, edit, delete, print, export, login, permission change
 *   status     cdb_courier_track: every status change with place, office, flight and AWB
 *   history    cdb_order_user_history: the legacy per-record action history
 *   message    cdb_message_log: every WhatsApp / SMS / e-mail sent, to whom, by whom, delivery status
 *   notify     cdb_notifications: in-app notifications
 *   handover   cdb_warehouse_handovers: hand-outs at the warehouse, code used or skipped (and why)
 *   code       cdb_pickup_codes / cdb_pickup_code_items: pickup codes issued, sent, verified
 *   file       cdb_order_files / cdb_customer_package_files: photos and documents attached
 *   payment    cdb_charges_order, cdb_fs_payments, cdb_fs_payment_events: money in, refunds, reversals
 *   delivery   cdb_delivery_requests / cdb_delivery_events: door delivery, rider, proof of delivery
 *   dispute    cdb_tracking_disputes: tracking disputes raised and resolved
 *   prealert   cdb_pre_alert: pre-alerts received and linked
 *   support    cdb_cs_links: support tickets about the record
 *   login      cdb_login_attempts: failed sign-ins
 *   profile    cdb_profile_update_history: customer / staff profile changes
 *
 * Event shape (every source returns this):
 *   ts, src, kind, icon, tone (ok|warn|bad|info|plain), title, detail, who, uid, ip, ref, rec[t,id], extra[]
 *
 * Everything here is read-only and never throws: a missing table or column simply yields nothing.
 */

if (!function_exists('fx_rows')) {

    // -----------------------------------------------------------------------
    // Database plumbing
    // -----------------------------------------------------------------------

    function fx_db(): Conexion
    {
        static $db = null;
        if ($db === null) {
            $db = new Conexion();
        }
        return $db;
    }

    /** All rows (objects) of a query; [] on any failure. */
    function fx_rows(string $sql, array $bind = []): array
    {
        try {
            $db = fx_db();
            $db->cdp_query($sql);
            foreach ($bind as $k => $v) {
                $db->bind($k, $v);
            }
            $rows = $db->cdp_registros();
            return is_array($rows) ? $rows : [];
        } catch (Throwable $e) {
            error_log('FORENSICS ' . $e->getMessage());
            return [];
        }
    }

    function fx_one(string $sql, array $bind = [])
    {
        $r = fx_rows($sql, $bind);
        return $r ? $r[0] : null;
    }

    function fx_val(string $sql, array $bind = [], $default = 0)
    {
        $r = fx_one($sql, $bind);
        if (!$r) {
            return $default;
        }
        $a = array_values((array) $r);
        return $a[0] ?? $default;
    }

    function fx_has(string $table, string $col = ''): bool
    {
        static $t = null, $c = [];
        if ($t === null) {
            $t = [];
            foreach (fx_rows("SELECT TABLE_NAME AS n FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE()") as $r) {
                $t[strtolower($r->n)] = true;
            }
        }
        if (!isset($t[strtolower($table)])) {
            return false;
        }
        if ($col === '') {
            return true;
        }
        if (!isset($c[$table])) {
            $c[$table] = [];
            foreach (fx_rows("SELECT COLUMN_NAME AS n FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :t", [':t' => $table]) as $r) {
                $c[$table][strtolower($r->n)] = true;
            }
        }
        return isset($c[$table][strtolower($col)]);
    }

    /** Seconds to add to a MySQL NOW() stamp to get system (PHP) time; rounded to 15 minutes. */
    function fx_dbOffset(): int
    {
        static $off = null;
        if ($off === null) {
            $n = fx_val("SELECT NOW()", [], '');
            $off = $n ? (int) (round((time() - strtotime($n)) / 900) * 900) : 0;
        }
        return $off;
    }

    function fx_dbToApp($ts): string
    {
        return $ts ? date('Y-m-d H:i:s', strtotime($ts) + fx_dbOffset()) : '';
    }

    function fx_appToDb(string $ts): string
    {
        return date('Y-m-d H:i:s', strtotime($ts) - fx_dbOffset());
    }

    function fx_date($v, string $default): string
    {
        $v = trim((string) $v);
        $d = DateTime::createFromFormat('Y-m-d', $v);
        return ($d && $d->format('Y-m-d') === $v) ? $v : $default;
    }

    function fx_clip($v, int $n = 160): string
    {
        $v = trim(preg_replace('/\s+/', ' ', strip_tags((string) $v)));
        return mb_strlen($v) > $n ? mb_substr($v, 0, $n - 1) . '…' : $v;
    }

    // -----------------------------------------------------------------------
    // Lookups
    // -----------------------------------------------------------------------

    /** Users, statuses, categories, offices, agencies, roles: loaded once. */
    function fx_maps(): array
    {
        static $m = null;
        if ($m !== null) {
            return $m;
        }
        $m = ['users' => [], 'styles' => [], 'category' => [], 'offices' => [], 'agency' => [], 'roles' => []];
        foreach (fx_rows("SELECT id, username, fname, lname, locker, userlevel, email, phone, active FROM cdb_users") as $r) {
            $m['users'][(int) $r->id] = $r;
        }
        foreach (fx_rows("SELECT id, mod_style FROM cdb_styles") as $r) {
            $m['styles'][(int) $r->id] = str_replace('_', ' ', (string) $r->mod_style);
        }
        foreach (fx_rows("SELECT id, name_item FROM cdb_category") as $r) {
            $m['category'][(int) $r->id] = (string) $r->name_item;
        }
        if (fx_has('cdb_offices')) {
            foreach (fx_rows("SELECT id, name_off FROM cdb_offices") as $r) {
                $m['offices'][(int) $r->id] = (string) $r->name_off;
            }
        }
        if (fx_has('cdb_branchoffices')) {
            foreach (fx_rows("SELECT id, name_branch FROM cdb_branchoffices") as $r) {
                $m['agency'][(int) $r->id] = (string) $r->name_branch;
            }
        }
        if (fx_has('cdb_user_roles')) {
            foreach (fx_rows("SELECT role_id, role_name FROM cdb_user_roles") as $r) {
                $m['roles'][(int) $r->role_id] = (string) $r->role_name;
            }
        }
        return $m;
    }

    function fx_user(int $id)
    {
        return fx_maps()['users'][$id] ?? null;
    }

    function fx_name($id): string
    {
        $id = (int) $id;
        if ($id <= 0) {
            return '';
        }
        $u = fx_user($id);
        if (!$u) {
            return 'User #' . $id;
        }
        $n = trim($u->fname . ' ' . $u->lname);
        return $n !== '' ? $n : (string) $u->username;
    }

    function fx_custLabel($id): string
    {
        $u = fx_user((int) $id);
        if (!$u) {
            return (int) $id > 0 ? 'Customer #' . (int) $id . ' (missing)' : '';
        }
        return trim(fx_name($id) . ($u->locker ? ' · ' . $u->locker : ''));
    }

    function fx_role($id): string
    {
        $u = fx_user((int) $id);
        return $u ? (fx_maps()['roles'][(int) $u->userlevel] ?? '') : '';
    }

    function fx_status($id): string
    {
        $id = (int) $id;
        return fx_maps()['styles'][$id] ?? ($id ? 'Status #' . $id : '');
    }

    /** Is this a customer / rider account (not staff)? */
    function fx_isStaff($id): bool
    {
        $u = fx_user((int) $id);
        if (!$u) {
            return false;
        }
        $lvl = (int) $u->userlevel;
        if (function_exists('cdp_roleHasFlag')) {
            return !cdp_roleHasFlag($lvl, 'is_client') && !cdp_roleHasFlag($lvl, 'is_driver') && $lvl !== 1 && $lvl !== 3;
        }
        return !in_array($lvl, [1, 3], true);
    }

    // -----------------------------------------------------------------------
    // Presentation helpers
    // -----------------------------------------------------------------------

    /** Every source the engine reads, with its label, icon and whether it is installed here. */
    function fx_sources(): array
    {
        $s = [
            'record'   => ['Records', 'i-box', 'cdb_add_order'],
            'registry' => ['Number registry', 'i-hash', 'cdb_unique_ids'],
            'activity' => ['Activity log', 'i-activity', 'cdb_activity_log'],
            'status'   => ['Status history', 'i-route', 'cdb_courier_track'],
            'history'  => ['Record history', 'i-clock', 'cdb_order_user_history'],
            'message'  => ['Messages', 'i-message', 'cdb_message_log'],
            'notify'   => ['Notifications', 'i-bell', 'cdb_notifications'],
            'handover' => ['Hand-outs', 'i-warehouse', 'cdb_warehouse_handovers'],
            'code'     => ['Pickup codes', 'i-key', 'cdb_pickup_codes'],
            'file'     => ['Files & photos', 'i-image', 'cdb_order_files'],
            'payment'  => ['Payments', 'i-dollar', 'cdb_fs_payments'],
            'delivery' => ['Door delivery', 'i-truck', 'cdb_delivery_requests'],
            'dispute'  => ['Disputes', 'i-flag', 'cdb_tracking_disputes'],
            'prealert' => ['Pre-alerts', 'i-inbox', 'cdb_pre_alert'],
            'support'  => ['Support', 'i-ticket', 'cdb_cs_links'],
            'login'    => ['Failed sign-ins', 'i-lock', 'cdb_login_attempts'],
            'profile'  => ['Profile changes', 'i-user', 'cdb_profile_update_history'],
        ];
        $out = [];
        foreach ($s as $k => $v) {
            $out[$k] = ['label' => $v[0], 'icon' => $v[1], 'table' => $v[2], 'ready' => fx_has($v[2])];
        }
        return $out;
    }

    function fx_ev(array $e): array
    {
        return $e + ['ts' => '', 'src' => '', 'kind' => '', 'icon' => 'i-clock', 'tone' => 'plain', 'title' => '', 'detail' => '',
            'who' => '', 'uid' => 0, 'ip' => '', 'ref' => '', 'rec' => null, 'extra' => []];
    }

    /** Icon for a status name. */
    function fx_statusIcon(string $s): string
    {
        $s = strtolower($s);
        foreach ([
            'cancel' => 'i-x', 'reject' => 'i-ban', 'hold' => 'i-hourglass', 'held' => 'i-hourglass',
            'deliver' => 'i-check', 'picked up' => 'i-check', 'ready' => 'i-key', 'pick' => 'i-scooter',
            'warehouse' => 'i-warehouse', 'received' => 'i-warehouse', 'transit' => 'i-plane', 'route' => 'i-truck',
            'distribution' => 'i-truck', 'consolid' => 'i-layers', 'invoice' => 'i-receipt', 'payment' => 'i-dollar',
            'custom' => 'i-shield', 'quot' => 'i-tag', 'pending' => 'i-clock', 'available' => 'i-key',
        ] as $k => $ic) {
            if (strpos($s, $k) !== false) {
                return $ic;
            }
        }
        return 'i-route';
    }

    function fx_statusTone(string $s): string
    {
        $s = strtolower($s);
        if (strpos($s, 'cancel') !== false || strpos($s, 'reject') !== false || strpos($s, 'no picked') !== false) return 'bad';
        if (strpos($s, 'hold') !== false || strpos($s, 'held') !== false || strpos($s, 'pending') !== false) return 'warn';
        if (strpos($s, 'deliver') !== false || strpos($s, 'picked up') !== false || strpos($s, 'ready') !== false) return 'ok';
        return 'info';
    }

    /** Icon / tone for an activity-log verb. */
    function fx_verbLook(string $verb, string $outcome = 'success'): array
    {
        $map = [
            'create' => ['i-plus', 'ok'], 'update' => ['i-edit', 'info'], 'delete' => ['i-trash', 'bad'],
            'status' => ['i-route', 'info'], 'assign' => ['i-user', 'info'], 'deliver' => ['i-check', 'ok'],
            'payment' => ['i-dollar', 'ok'], 'notify' => ['i-send', 'plain'], 'upload' => ['i-upload', 'plain'],
            'export' => ['i-download', 'warn'], 'print' => ['i-print', 'plain'], 'login' => ['i-key', 'plain'],
            'logout' => ['i-logout', 'plain'], 'view' => ['i-eye', 'plain'], 'pickup' => ['i-key', 'ok'],
        ];
        $l = $map[$verb] ?? ['i-activity', 'plain'];
        if ($outcome === 'failure' || $outcome === 'denied') {
            $l[1] = 'bad';
        }
        return $l;
    }

    /** Record types. */
    function fx_types(): array
    {
        return [
            'air'    => ['label' => 'Air shipment', 'table' => 'cdb_add_order', 'icon' => 'i-plane'],
            'pickup' => ['label' => 'Pickup', 'table' => 'cdb_add_order', 'icon' => 'i-scooter'],
            'sea'    => ['label' => 'Sea package', 'table' => 'cdb_customers_packages', 'icon' => 'i-ship'],
            'cons'   => ['label' => 'Air consolidation', 'table' => 'cdb_consolidate', 'icon' => 'i-layers'],
            'conp'   => ['label' => 'Sea consolidation', 'table' => 'cdb_consolidate_packages', 'icon' => 'i-layers'],
        ];
    }

    /** Link to the record's own detail page. */
    function fx_recordHref(string $t, int $id): string
    {
        if (!function_exists('sl_route')) {
            return '';
        }
        switch ($t) {
            case 'air':    return sl_route('ShipmentDetail', ['id' => $id]);
            case 'pickup': return 'pickup_view.php?id=' . $id;
            case 'sea':    return sl_route('PackageDetail', ['id' => $id]);
            case 'cons':   return sl_route('ConsolidationDetail', ['id' => $id]);
            case 'conp':   return 'consolidate_package_view.php?id=' . $id;
        }
        return '';
    }

    /** Link to this page's trace of a record. */
    function fx_traceHref(string $t, int $id): string
    {
        return 'forensics.php?tab=trace&t=' . rawurlencode($t) . '&id=' . $id;
    }

    // -----------------------------------------------------------------------
    // Finding records
    // -----------------------------------------------------------------------

    /**
     * Find records by number, carrier tracking, pre-alert tracking, customer locker or name.
     * Returns rows: t, id, trk, date, customer, status, why (what matched).
     */
    function fx_find(string $q, int $limit = 60): array
    {
        $q = trim($q);
        if ($q === '') {
            return [];
        }
        $like = '%' . $q . '%';
        $digits = preg_match('/(\d{3,})\s*$/', $q, $m) ? $m[1] : '';
        $out = [];
        $add = function ($t, $r, $why) use (&$out) {
            $k = $t . ':' . (int) $r->id;
            if (isset($out[$k])) {
                return;
            }
            $out[$k] = ['t' => $t, 'id' => (int) $r->id, 'trk' => (string) $r->trk, 'date' => (string) $r->d,
                'customer' => fx_custLabel($r->sender_id ?? 0), 'status' => fx_status($r->status_courier ?? 0), 'why' => $why];
        };
        $pat = $digits !== '' ? '%' . $digits . '%' : $like;
        foreach (fx_rows("SELECT order_id AS id, CONCAT(order_prefix, order_no) AS trk, COALESCE(order_datetime, order_date) AS d, sender_id, status_courier, is_pickup
                            FROM cdb_add_order WHERE CONCAT(order_prefix, order_no) LIKE :a OR order_no LIKE :b"
            . (fx_has('cdb_add_order', 'tracking_purchase') ? " OR tracking_purchase LIKE :c" : " OR :c = ''") . "
                           ORDER BY order_id DESC LIMIT $limit", [':a' => $like, ':b' => $pat, ':c' => $like]) as $r) {
            $add((int) $r->is_pickup === 1 ? 'pickup' : 'air', $r, 'Number');
        }
        if (fx_has('cdb_customers_packages')) {
            foreach (fx_rows("SELECT order_id AS id, CONCAT(order_prefix, order_no) AS trk, COALESCE(order_datetime, order_date) AS d, sender_id, status_courier
                                FROM cdb_customers_packages WHERE CONCAT(order_prefix, order_no) LIKE :a OR order_no LIKE :b OR tracking_purchase LIKE :c
                               ORDER BY order_id DESC LIMIT $limit", [':a' => $like, ':b' => $pat, ':c' => $like]) as $r) {
                $add('sea', $r, 'Number');
            }
        }
        foreach (['cons' => 'cdb_consolidate', 'conp' => 'cdb_consolidate_packages'] as $t => $tb) {
            if (fx_has($tb)) {
                foreach (fx_rows("SELECT consolidate_id AS id, CONCAT(c_prefix, c_no) AS trk, COALESCE(order_datetime, c_date) AS d, sender_id, status_courier
                                    FROM $tb WHERE CONCAT(c_prefix, c_no) LIKE :a OR c_no LIKE :b OR awb_no LIKE :c
                                   ORDER BY consolidate_id DESC LIMIT 20", [':a' => $like, ':b' => $pat, ':c' => $like]) as $r) {
                    $add($t, $r, 'Consolidation number');
                }
            }
        }
        if (fx_has('cdb_package_tracking_number')) {
            foreach (fx_rows("SELECT a.order_id AS id, CONCAT(a.order_prefix, a.order_no) AS trk, COALESCE(a.order_datetime, a.order_date) AS d, a.sender_id, a.status_courier, a.is_pickup
                                FROM cdb_package_tracking_number t INNER JOIN cdb_add_order a ON a.order_id = t.order_id
                               WHERE t.tracking_number LIKE :a LIMIT 20", [':a' => $like]) as $r) {
                $add((int) $r->is_pickup === 1 ? 'pickup' : 'air', $r, 'Carrier tracking');
            }
        }
        if (fx_has('cdb_courier_track') && strlen($q) >= 4) {
            foreach (fx_rows("SELECT DISTINCT a.order_id AS id, CONCAT(a.order_prefix, a.order_no) AS trk, COALESCE(a.order_datetime, a.order_date) AS d, a.sender_id, a.status_courier, a.is_pickup
                                FROM cdb_courier_track c INNER JOIN cdb_add_order a ON CONCAT(a.order_prefix, a.order_no) = c.order_track
                               WHERE c.awb_no LIKE :a OR c.flight_no LIKE :b LIMIT 20", [':a' => $like, ':b' => $like]) as $r) {
                $add((int) $r->is_pickup === 1 ? 'pickup' : 'air', $r, 'AWB / flight');
            }
        }
        // Customer: every record of a matching customer (name, locker, phone, e-mail).
        if (count($out) < $limit && mb_strlen($q) >= 3) {
            $uids = array_map(fn($r) => (int) $r->id, fx_rows("SELECT id FROM cdb_users
                WHERE locker LIKE :a OR CONCAT(fname, ' ', lname) LIKE :b OR phone LIKE :c OR email LIKE :d OR username LIKE :e LIMIT 10",
                [':a' => $like, ':b' => $like, ':c' => $like, ':d' => $like, ':e' => $like]));
            if ($uids) {
                $in = implode(',', $uids);
                foreach (fx_rows("SELECT order_id AS id, CONCAT(order_prefix, order_no) AS trk, COALESCE(order_datetime, order_date) AS d, sender_id, status_courier, is_pickup
                                    FROM cdb_add_order WHERE sender_id IN ($in) ORDER BY order_id DESC LIMIT 40") as $r) {
                    $add((int) $r->is_pickup === 1 ? 'pickup' : 'air', $r, 'Customer');
                }
                if (fx_has('cdb_customers_packages')) {
                    foreach (fx_rows("SELECT order_id AS id, CONCAT(order_prefix, order_no) AS trk, COALESCE(order_datetime, order_date) AS d, sender_id, status_courier
                                        FROM cdb_customers_packages WHERE sender_id IN ($in) ORDER BY order_id DESC LIMIT 40") as $r) {
                        $add('sea', $r, 'Customer');
                    }
                }
            }
        }
        $rows = array_values($out);
        usort($rows, fn($a, $b) => strcmp($b['date'], $a['date']));
        return array_slice($rows, 0, $limit);
    }

    /** A number that was handed out but never saved (for the search result). */
    function fx_ghostFor(string $q): array
    {
        if (!fx_has('cdb_unique_ids') || !preg_match('/(\d{3,})\s*$/', trim($q), $m)) {
            return [];
        }
        $out = [];
        foreach (fx_rows("SELECT scope, value, created_at FROM cdb_unique_ids WHERE value = :v", [':v' => $m[1]]) as $r) {
            $exists = false;
            if ($r->scope === 'order_no') {
                $exists = (bool) fx_val("SELECT COUNT(*) FROM cdb_add_order WHERE order_no = :v", [':v' => $r->value]);
            } elseif ($r->scope === 'package_no') {
                $exists = (bool) fx_val("SELECT COUNT(*) FROM cdb_customers_packages WHERE order_no = :v", [':v' => $r->value]);
            } elseif ($r->scope === 'consolidate_no') {
                $exists = (bool) fx_val("SELECT COUNT(*) FROM cdb_consolidate WHERE c_no = :v", [':v' => $r->value])
                    || (fx_has('cdb_consolidate_packages') && (bool) fx_val("SELECT COUNT(*) FROM cdb_consolidate_packages WHERE c_no = :v", [':v' => $r->value]));
            }
            if (!$exists) {
                $out[] = ['scope' => $r->scope, 'value' => $r->value, 'at' => fx_dbToApp($r->created_at)];
            }
        }
        return $out;
    }

    // -----------------------------------------------------------------------
    // One record
    // -----------------------------------------------------------------------

    /**
     * Load a record and everything known about it as facts (no events).
     * Returns null when it does not exist.
     */
    function fx_record(string $t, int $id): ?array
    {
        $types = fx_types();
        if (!isset($types[$t]) || $id <= 0) {
            return null;
        }
        $maps = fx_maps();
        if ($t === 'air' || $t === 'pickup') {
            $r = fx_one("SELECT * FROM cdb_add_order WHERE order_id = :id", [':id' => $id]);
            if (!$r) return null;
            $t = (int) $r->is_pickup === 1 ? 'pickup' : 'air';
            $trk = $r->order_prefix . $r->order_no;
            $no = (string) $r->order_no;
            $created = fx_savedAt($r->order_date, $r->order_datetime);
        } elseif ($t === 'sea') {
            $r = fx_one("SELECT * FROM cdb_customers_packages WHERE order_id = :id", [':id' => $id]);
            if (!$r) return null;
            $trk = $r->order_prefix . $r->order_no;
            $no = (string) $r->order_no;
            $created = fx_savedAt($r->order_date, $r->order_datetime);
        } else {
            $tb = $types[$t]['table'];
            if (!fx_has($tb)) return null;
            $r = fx_one("SELECT * FROM $tb WHERE consolidate_id = :id", [':id' => $id]);
            if (!$r) return null;
            $trk = $r->c_prefix . $r->c_no;
            $no = (string) $r->c_no;
            $created = fx_savedAt($r->c_date ?? '', $r->order_datetime ?? '');
        }
        $sid = (int) ($r->status_courier ?? 0);
        $cat = (int) ($r->order_item_category ?? 0);
        $flags = [];
        if (!isset($maps['styles'][$sid])) $flags[] = ['bad', 'Status #' . $sid . ' does not exist: the record is invisible in every list that joins on status.'];
        if (in_array($t, ['air', 'pickup'], true) && $cat && !isset($maps['category'][$cat])) $flags[] = ['bad', 'Category #' . $cat . ' does not exist: hidden from the Air and Sea menus.'];
        if ((int) ($r->sender_id ?? 0) <= 0 || !fx_user((int) $r->sender_id)) $flags[] = ['bad', 'No valid customer attached: it cannot be found under any customer or handed over.'];
        if ((int) ($r->agency ?? 0) <= 0) $flags[] = ['warn', 'No agency: agency staff cannot see it.'];
        if ((int) ($r->is_deleted ?? 0) === 1) $flags[] = ['bad', 'Marked deleted.'];
        if ($sid === 21) $flags[] = ['warn', 'Cancelled' . (!empty($r->reason_cancel) ? ': ' . $r->reason_cancel : '') . '.'];
        $dupes = 0;
        if (in_array($t, ['air', 'pickup', 'sea'], true)) {
            $tb = $t === 'sea' ? 'cdb_customers_packages' : 'cdb_add_order';
            $dupes = (int) fx_val("SELECT COUNT(*) FROM $tb WHERE order_prefix = :p AND order_no = :n", [':p' => $r->order_prefix, ':n' => $r->order_no]);
            if ($dupes > 1) $flags[] = ['bad', 'The number ' . $trk . ' is stored on ' . $dupes . ' records.'];
        }
        // Consolidation membership (newest wins).
        $cons = null;
        if (in_array($t, ['air', 'pickup', 'sea'], true)) {
            [$dt, $pt, $ct] = $t === 'sea' ? ['cdb_consolidate_packages_detail', 'cdb_consolidate_packages', 'conp'] : ['cdb_consolidate_detail', 'cdb_consolidate', 'cons'];
            if (fx_has($dt) && fx_has($pt)) {
                $c = fx_one("SELECT c.consolidate_id, CONCAT(c.c_prefix, c.c_no) AS trk, c.status_courier, c.awb_no FROM $dt d INNER JOIN $pt c ON c.consolidate_id = d.consolidate_id
                              WHERE d.order_id = :id OR (d.order_prefix = :p AND d.order_no = :n) ORDER BY d.detail_id DESC LIMIT 1",
                    [':id' => $id, ':p' => $r->order_prefix, ':n' => $r->order_no]);
                if ($c) $cons = ['t' => $ct, 'id' => (int) $c->consolidate_id, 'trk' => $c->trk, 'status' => fx_status($c->status_courier), 'awb' => (string) ($c->awb_no ?? '')];
            }
        }
        $members = [];
        if ($t === 'cons' || $t === 'conp') {
            $dt = $t === 'conp' ? 'cdb_consolidate_packages_detail' : 'cdb_consolidate_detail';
            $mt = $t === 'conp' ? 'sea' : 'air';
            foreach (fx_rows("SELECT d.order_id, CONCAT(d.order_prefix, d.order_no) AS trk, d.weight FROM $dt d WHERE d.consolidate_id = :id ORDER BY d.detail_id", [':id' => $id]) as $mm) {
                $members[] = ['t' => $mt, 'id' => (int) $mm->order_id, 'trk' => $mm->trk, 'w' => $mm->weight];
            }
        }
        $carrier = [];
        if (in_array($t, ['air', 'pickup'], true) && fx_has('cdb_package_tracking_number')) {
            foreach (fx_rows("SELECT tracking_number FROM cdb_package_tracking_number WHERE order_id = :id AND tracking_number <> ''", [':id' => $id]) as $x) {
                $carrier[] = (string) $x->tracking_number;
            }
        }
        if (!empty($r->tracking_purchase)) $carrier[] = (string) $r->tracking_purchase;
        $regAt = '';
        if ($no !== '' && fx_has('cdb_unique_ids')) {
            $scope = $t === 'sea' ? 'package_no' : (in_array($t, ['cons', 'conp'], true) ? 'consolidate_no' : 'order_no');
            $regAt = fx_dbToApp(fx_val("SELECT created_at FROM cdb_unique_ids WHERE scope = :s AND value = :v", [':s' => $scope, ':v' => $no], ''));
        }
        return [
            't' => $t, 'id' => $id, 'type' => $types[$t]['label'], 'icon' => $types[$t]['icon'], 'trk' => $trk, 'no' => $no,
            'created' => $created, 'regAt' => $regAt,
            'createdBy' => fx_name($r->user_id ?? 0), 'createdById' => (int) ($r->user_id ?? 0), 'createdByRole' => fx_role($r->user_id ?? 0),
            'customer' => fx_custLabel($r->sender_id ?? 0), 'customerId' => (int) ($r->sender_id ?? 0),
            'status' => fx_status($sid), 'statusId' => $sid,
            'mode' => $maps['category'][$cat] ?? '', 'office' => $maps['offices'][(int) ($r->origin_off ?? 0)] ?? '',
            'agency' => $maps['agency'][(int) ($r->agency ?? 0)] ?? '',
            'weight' => (float) ($r->total_weight ?? 0), 'total' => (float) ($r->total_order ?? 0),
            'invoice' => (int) ($r->status_invoice ?? 0), 'driver' => fx_name($r->driver_id ?? 0),
            'eta' => (string) ($r->estimated_eta ?? ''), 'notes' => fx_clip($r->notes ?? '', 400),
            'pod' => ['who' => (string) ($r->pod_receiver ?? $r->person_receives ?? ''), 'at' => (string) ($r->pod_at ?? ''), 'photo' => (string) ($r->pod_photo ?? $r->photo_delivered ?? '')],
            'carrier' => array_values(array_unique($carrier)), 'cons' => $cons, 'members' => $members, 'dupes' => $dupes,
            'flags' => $flags, 'href' => fx_recordHref($t, $id), 'row' => $r,
        ];
    }

    function fx_savedAt($date, $datetime): string
    {
        $d = (string) $date;
        if ($d !== '' && strlen($d) <= 10) {
            $tm = $datetime ? substr((string) $datetime, 11, 8) : '';
            return $d . ($tm !== '' ? ' ' . $tm : '');
        }
        return $d !== '' ? $d : (string) $datetime;
    }

    /**
     * Every event about one record, from every source, oldest first.
     */
    function fx_recordEvents(array $rec): array
    {
        $t = $rec['t'];
        $id = $rec['id'];
        $trk = $rec['trk'];
        $ev = [];
        $recRef = ['t' => $t, 'id' => $id];
        $isAir = in_array($t, ['air', 'pickup'], true);
        $isCons = in_array($t, ['cons', 'conp'], true);

        // 1. The number was handed out.
        if ($rec['regAt'] !== '') {
            $ev[] = fx_ev(['ts' => $rec['regAt'], 'src' => 'registry', 'kind' => 'number', 'icon' => 'i-hash', 'tone' => 'plain',
                'title' => 'Number ' . $trk . ' reserved', 'detail' => 'The number registry handed this number out to the form being saved.', 'ref' => $trk, 'rec' => $recRef]);
        }
        // 2. The record was saved.
        $ev[] = fx_ev(['ts' => $rec['created'], 'src' => 'record', 'kind' => 'create', 'icon' => $rec['icon'], 'tone' => 'ok',
            'title' => $rec['type'] . ' ' . $trk . ' saved', 'detail' => trim('For ' . ($rec['customer'] ?: 'no customer') . ($rec['weight'] ? ' · ' . sl_weight($rec['weight']) : '') . ($rec['total'] ? ' · total ' . number_format($rec['total'], 2) : '')),
            'who' => $rec['createdBy'], 'uid' => $rec['createdById'], 'ref' => $trk, 'rec' => $recRef]);

        // 3. Activity log.
        if (fx_has('cdb_activity_log')) {
            $et = $isAir ? "('shipment','pickup')" : ($t === 'sea' ? "('package')" : "('consolidation','consolidate')");
            $page = $t === 'sea' ? '%package%' : ($isCons ? '%consolidate%' : '%ship%');
            $rows = fx_rows("SELECT * FROM cdb_activity_log
                              WHERE (entity_type IN $et AND entity_id = :id)
                                 OR entity_label = :trk OR summary LIKE :trkl
                                 OR (entity_type = 'document' AND entity_id = :id2 AND endpoint LIKE :page)
                              ORDER BY created_at, id LIMIT 2000",
                [':id' => (string) $id, ':trk' => $trk, ':trkl' => '%' . $trk . '%', ':id2' => (string) $id, ':page' => $page]);
            foreach ($rows as $r) {
                [$ic, $tone] = fx_verbLook((string) $r->verb, (string) $r->outcome);
                $changes = [];
                $ch = json_decode((string) $r->changes, true);
                if (is_array($ch)) {
                    foreach ($ch as $k => $v) {
                        if (is_array($v) && (array_key_exists('from', $v) || array_key_exists('to', $v))) {
                            $changes[] = [(string) ($v['label'] ?? $k), fx_clip(is_scalar($v['from'] ?? '') ? ($v['from'] ?? '') : json_encode($v['from']), 80), fx_clip(is_scalar($v['to'] ?? '') ? ($v['to'] ?? '') : json_encode($v['to']), 80)];
                        } elseif (is_array($v) && count($v) === 2 && isset($v[0], $v[1])) {
                            $changes[] = [(string) $k, fx_clip($v[0], 80), fx_clip($v[1], 80)];
                        }
                    }
                }
                $ev[] = fx_ev(['ts' => (string) $r->created_at, 'src' => 'activity', 'kind' => (string) $r->verb, 'icon' => $ic, 'tone' => $tone,
                    'title' => fx_clip($r->summary ?: $r->action_label, 140) . ($r->outcome !== 'success' && $r->outcome !== '' ? ' (' . $r->outcome . ')' : ''),
                    'detail' => trim(($r->status_name ? 'Status: ' . $r->status_name . ' · ' : '') . 'Page ' . basename((string) $r->endpoint)
                        . ((int) $r->impersonated_by > 0 ? ' · done while viewing as this user, by ' . fx_name($r->impersonated_by) : '')),
                    'who' => (string) ($r->actor_name ?: $r->actor_username), 'uid' => (int) $r->user_id, 'ip' => (string) $r->ip, 'ref' => $trk, 'rec' => $recRef,
                    'extra' => ['changes' => $changes, 'role' => (string) $r->role_name, 'agent' => fx_clip($r->user_agent, 120)]]);
            }
        }

        // 4. Status history (and, for a member, its consolidation's history once it joined).
        if (fx_has('cdb_courier_track')) {
            $rows = fx_rows("SELECT * FROM cdb_courier_track WHERE order_track = :trk OR (order_id = :id AND (order_track = '' OR order_track IS NULL)) ORDER BY t_date, id LIMIT 1000",
                [':trk' => $trk, ':id' => $id]);
            foreach ($rows as $r) {
                $st = fx_status($r->status_courier);
                $where = trim(implode(', ', array_filter([(string) $r->t_city, (string) $r->t_dest, fx_maps()['offices'][(int) $r->office_id] ?? ''])), ', ');
                $ev[] = fx_ev(['ts' => (string) $r->t_date, 'src' => 'status', 'kind' => 'status', 'icon' => fx_statusIcon($st), 'tone' => fx_statusTone($st),
                    'title' => 'Status: ' . $st, 'detail' => trim(($where !== '' ? $where : '') . ($r->comments ? ' · ' . fx_clip($r->comments, 140) : '')
                        . (!empty($r->flight_no) ? ' · flight ' . $r->flight_no : '') . (!empty($r->awb_no) ? ' · AWB ' . $r->awb_no : '') . (!empty($r->source) ? ' · via ' . $r->source : ''), ' ·'),
                    'who' => fx_name($r->user_id), 'uid' => (int) $r->user_id, 'ref' => $trk, 'rec' => $recRef, 'extra' => ['statusId' => (int) $r->status_courier]]);
            }
            if ($rec['cons']) {
                foreach (fx_rows("SELECT * FROM cdb_courier_track WHERE order_track = :trk ORDER BY t_date, id LIMIT 300", [':trk' => $rec['cons']['trk']]) as $r) {
                    $st = fx_status($r->status_courier);
                    $ev[] = fx_ev(['ts' => (string) $r->t_date, 'src' => 'status', 'kind' => 'status', 'icon' => 'i-layers', 'tone' => 'info',
                        'title' => 'Consolidation ' . $rec['cons']['trk'] . ': ' . $st, 'detail' => fx_clip(trim($r->t_city . ' ' . $r->comments), 160),
                        'who' => fx_name($r->user_id), 'uid' => (int) $r->user_id, 'ref' => $rec['cons']['trk'], 'rec' => ['t' => $rec['cons']['t'], 'id' => $rec['cons']['id']]]);
                }
            }
        }

        // 5. Legacy record history.
        if (fx_has('cdb_order_user_history')) {
            foreach (fx_rows("SELECT * FROM cdb_order_user_history WHERE order_track = :trk OR (order_id = :id AND (order_track = '' OR order_track IS NULL) AND is_consolidate = :c) ORDER BY date_history LIMIT 500",
                [':trk' => $trk, ':id' => $id, ':c' => $isCons ? 1 : 0]) as $r) {
                $a = fx_clip($r->action, 200);
                $bad = preg_match('/delet|cancel|elimin|anul/i', $a);
                $ev[] = fx_ev(['ts' => (string) $r->date_history, 'src' => 'history', 'kind' => $bad ? 'delete' : 'update', 'icon' => $bad ? 'i-trash' : 'i-clock', 'tone' => $bad ? 'bad' : 'plain',
                    'title' => $a, 'who' => fx_name($r->user_id), 'uid' => (int) $r->user_id, 'ref' => $trk, 'rec' => $recRef]);
            }
        }

        // 6. Messages sent about it.
        if (fx_has('cdb_message_log')) {
            foreach (fx_rows("SELECT * FROM cdb_message_log WHERE entity_label = :trk OR body LIKE :l OR subject LIKE :l2 ORDER BY created_at LIMIT 400",
                [':trk' => $trk, ':l' => '%' . $trk . '%', ':l2' => '%' . $trk . '%']) as $r) {
                $ok = in_array(strtolower((string) $r->status), ['sent', 'delivered', 'read', 'queued', 'ok', 'success'], true);
                $ev[] = fx_ev(['ts' => (string) $r->created_at, 'src' => 'message', 'kind' => 'message', 'icon' => $r->channel === 'email' ? 'i-mail' : 'i-message', 'tone' => $ok ? 'plain' : 'warn',
                    'title' => ucfirst((string) $r->channel) . ' to ' . ($r->recipient_name ?: $r->recipient_to) . ' · ' . ($r->status ?: 'unknown'),
                    'detail' => fx_clip(($r->subject ? $r->subject . ': ' : '') . $r->body, 220) . ($r->status_detail ? ' · ' . fx_clip($r->status_detail, 80) : ''),
                    'who' => (string) ($r->sent_by_name ?: ($r->source_label ?: 'System')), 'uid' => (int) $r->sent_by, 'ip' => (string) $r->ip, 'ref' => $trk, 'rec' => $recRef,
                    'extra' => ['to' => (string) $r->recipient_to, 'source' => (string) $r->source_label]]);
            }
        }

        // 7. In-app notifications.
        if (fx_has('cdb_notifications')) {
            $types = $t === 'sea' ? "('2','4')" : ($isCons ? "('3')" : "('1')");
            foreach (fx_rows("SELECT * FROM cdb_notifications WHERE (order_id = :id AND shipping_type IN $types) OR notification_description LIKE :l ORDER BY notification_date LIMIT 200",
                [':id' => $id, ':l' => '%' . $trk . '%']) as $r) {
                $ev[] = fx_ev(['ts' => (string) $r->notification_date, 'src' => 'notify', 'kind' => 'notify', 'icon' => 'i-bell', 'tone' => 'plain',
                    'title' => 'Notification: ' . fx_clip($r->notification_description, 140), 'who' => fx_name($r->user_id), 'uid' => (int) $r->user_id, 'ref' => $trk, 'rec' => $recRef]);
            }
        }

        // 8. Warehouse hand-outs.
        if (fx_has('cdb_warehouse_handovers')) {
            $mod = $t === 'sea' ? 'sea' : 'air';
            foreach (fx_rows("SELECT * FROM cdb_warehouse_handovers WHERE tracking = :trk OR (module = :m AND order_id = :id) ORDER BY created_at LIMIT 50", [':trk' => $trk, ':m' => $mod, ':id' => $id]) as $r) {
                $skip = (string) $r->code_method !== 'code';
                $ev[] = fx_ev(['ts' => (string) $r->created_at, 'src' => 'handover', 'kind' => 'handover', 'icon' => 'i-warehouse', 'tone' => $skip ? 'warn' : 'ok',
                    'title' => 'Handed out to ' . (fx_custLabel($r->sender_id) ?: 'customer') . ($skip ? ' WITHOUT pickup code' : ' with pickup code'),
                    'detail' => trim(($skip && $r->skip_reason ? 'Reason: ' . $r->skip_reason . ' · ' : '') . 'Paid: ' . ((int) $r->paid ? 'yes' : 'NO') . ' · ' . sl_weight($r->weight) . ' · via ' . $r->source),
                    'who' => fx_name($r->handed_by), 'uid' => (int) $r->handed_by, 'ref' => $trk, 'rec' => $recRef]);
            }
        }

        // 9. Pickup codes.
        if (fx_has('cdb_pickup_codes')) {
            $mod = $t === 'sea' ? 'sea' : 'air';
            $codes = fx_rows("SELECT c.* FROM cdb_pickup_codes c WHERE c.trackings LIKE :l"
                . (fx_has('cdb_pickup_code_items') ? " OR c.id IN (SELECT i.code_id FROM cdb_pickup_code_items i WHERE i.module = :m AND i.order_id = :id)" : " OR (:m = '' AND :id = 0)")
                . " ORDER BY c.created_at LIMIT 50", [':l' => '%' . $trk . '%', ':m' => $mod, ':id' => $id]);
            foreach ($codes as $c) {
                $ev[] = fx_ev(['ts' => (string) $c->created_at, 'src' => 'code', 'kind' => 'code', 'icon' => 'i-key', 'tone' => 'plain',
                    'title' => 'Pickup code issued' . ($c->channels ? ' (' . $c->channels . ')' : ''), 'detail' => 'Code for ' . fx_clip($c->trackings, 120) . ' · status ' . $c->status . ' · ' . (int) $c->attempts . ' wrong attempts',
                    'who' => fx_name($c->created_by), 'uid' => (int) $c->created_by, 'ref' => $trk, 'rec' => $recRef]);
                if (!empty($c->last_sent_at) && $c->last_sent_at !== $c->created_at) {
                    $ev[] = fx_ev(['ts' => (string) $c->last_sent_at, 'src' => 'code', 'kind' => 'code', 'icon' => 'i-send', 'tone' => 'plain', 'title' => 'Pickup code sent to the customer', 'ref' => $trk, 'rec' => $recRef]);
                }
                if (!empty($c->verified_at)) {
                    $ev[] = fx_ev(['ts' => (string) $c->verified_at, 'src' => 'code', 'kind' => 'code', 'icon' => 'i-check', 'tone' => 'ok', 'title' => 'Pickup code verified at hand-out',
                        'who' => fx_name($c->verified_by), 'uid' => (int) $c->verified_by, 'ref' => $trk, 'rec' => $recRef]);
                }
            }
        }

        // 10. Files and photos.
        $ft = $t === 'sea' ? 'cdb_customer_package_files' : 'cdb_order_files';
        if (fx_has($ft)) {
            $cons = fx_has($ft, 'is_consolidate') ? ' AND is_consolidate = ' . ($isCons ? 1 : 0) : '';
            foreach (fx_rows("SELECT * FROM $ft WHERE order_id = :id$cons ORDER BY date_file LIMIT 200", [':id' => $id]) as $r) {
                $ev[] = fx_ev(['ts' => (string) $r->date_file, 'src' => 'file', 'kind' => 'upload', 'icon' => preg_match('/jpe?g|png|gif|webp|heic/i', (string) $r->file_type) ? 'i-image' : 'i-paperclip', 'tone' => 'plain',
                    'title' => 'File attached: ' . fx_clip($r->name, 80), 'detail' => (string) $r->file_type, 'ref' => $trk, 'rec' => $recRef, 'extra' => ['url' => (string) $r->url]]);
            }
        }

        // 11. Payments.
        if ($isAir && fx_has('cdb_charges_order')) {
            foreach (fx_rows("SELECT * FROM cdb_charges_order WHERE order_id = :id ORDER BY charge_date LIMIT 100", [':id' => $id]) as $r) {
                $ev[] = fx_ev(['ts' => (string) $r->charge_date, 'src' => 'payment', 'kind' => 'payment', 'icon' => 'i-dollar', 'tone' => 'ok',
                    'title' => 'Payment ' . number_format((float) $r->total, 2) . ' recorded', 'detail' => trim('Ref ' . $r->number_reference . ' · ' . fx_clip($r->note, 100)),
                    'who' => fx_name($r->user_id), 'uid' => (int) $r->user_id, 'ref' => $trk, 'rec' => $recRef]);
            }
        }
        if (fx_has('cdb_fs_payments')) {
            $cw = $isCons ? 'consolidate_id = :cid OR ' : '';
            foreach (fx_rows("SELECT * FROM cdb_fs_payments WHERE {$cw}cleared_orders LIKE :l OR note LIKE :l2 OR reference = :trk ORDER BY recorded_at LIMIT 100",
                array_merge($isCons ? [':cid' => $id] : [], [':l' => '%' . $trk . '%', ':l2' => '%' . $trk . '%', ':trk' => $trk])) as $r) {
                $ev[] = fx_ev(['ts' => (string) $r->recorded_at, 'src' => 'payment', 'kind' => 'payment', 'icon' => 'i-dollar', 'tone' => !empty($r->reversed_at) ? 'warn' : 'ok',
                    'title' => 'GH₵' . number_format((float) $r->amount_ghs, 2) . ' ' . ($r->mode ?: 'payment') . ' · ' . ($r->gateway_status ?: 'recorded'),
                    'detail' => trim('Ref ' . $r->reference . ((int) $r->cleared_for_delivery ? ' · cleared for delivery' : '') . (!empty($r->refunded_at) ? ' · refunded ' . $r->refunded_ghs : '')),
                    'who' => fx_name($r->recorded_by), 'uid' => (int) $r->recorded_by, 'ref' => $trk, 'rec' => $recRef]);
                if (!empty($r->reversed_at)) {
                    $ev[] = fx_ev(['ts' => (string) $r->reversed_at, 'src' => 'payment', 'kind' => 'payment', 'icon' => 'i-refresh', 'tone' => 'bad', 'title' => 'Payment ' . $r->reference . ' reversed',
                        'detail' => fx_clip($r->reversal_reason, 160), 'ref' => $trk, 'rec' => $recRef]);
                }
            }
        }

        // 12. Door delivery.
        if (fx_has('cdb_delivery_requests')) {
            foreach (fx_rows("SELECT * FROM cdb_delivery_requests WHERE parcel_json LIKE :l ORDER BY created_at LIMIT 20", [':l' => '%' . $trk . '%']) as $d) {
                $ev[] = fx_ev(['ts' => (string) $d->created_at, 'src' => 'delivery', 'kind' => 'delivery', 'icon' => 'i-truck', 'tone' => 'info',
                    'title' => 'Door delivery requested #' . $d->id, 'detail' => fx_clip($d->address, 140) . ' · ' . $d->state, 'who' => fx_custLabel($d->customer_id), 'uid' => (int) $d->customer_id, 'ref' => $trk, 'rec' => $recRef]);
                if (fx_has('cdb_delivery_events')) {
                    foreach (fx_rows("SELECT * FROM cdb_delivery_events WHERE request_id = :r ORDER BY created_at", [':r' => (int) $d->id]) as $e) {
                        $ev[] = fx_ev(['ts' => (string) $e->created_at, 'src' => 'delivery', 'kind' => 'delivery', 'icon' => $e->state === 'completed' ? 'i-check' : 'i-truck', 'tone' => $e->state === 'completed' ? 'ok' : 'info',
                            'title' => 'Delivery #' . $d->id . ': ' . $e->state, 'detail' => fx_clip($e->note, 140), 'who' => fx_name($e->actor_id), 'uid' => (int) $e->actor_id, 'ref' => $trk, 'rec' => $recRef]);
                    }
                }
            }
        }

        // 13. Disputes.
        if (fx_has('cdb_tracking_disputes')) {
            foreach (fx_rows("SELECT * FROM cdb_tracking_disputes WHERE order_track = :trk OR order_id = :id ORDER BY raised_at", [':trk' => $trk, ':id' => $isAir ? $id : -1]) as $r) {
                $ev[] = fx_ev(['ts' => (string) $r->raised_at, 'src' => 'dispute', 'kind' => 'dispute', 'icon' => 'i-flag', 'tone' => 'bad',
                    'title' => 'Tracking dispute: ' . fx_clip($r->reason, 80), 'detail' => fx_clip($r->note, 200), 'who' => fx_name($r->raised_by), 'uid' => (int) $r->raised_by, 'ref' => $trk, 'rec' => $recRef]);
                if (!empty($r->resolved_at)) {
                    $ev[] = fx_ev(['ts' => (string) $r->resolved_at, 'src' => 'dispute', 'kind' => 'dispute', 'icon' => 'i-check', 'tone' => 'ok', 'title' => 'Dispute resolved',
                        'who' => fx_name($r->resolved_by), 'uid' => (int) $r->resolved_by, 'ref' => $trk, 'rec' => $recRef]);
                }
            }
        }

        // 14. Pre-alert.
        if (fx_has('cdb_pre_alert') && !$isCons) {
            $mods = $t === 'sea' ? "('sea','package','packages')" : "('air','shipment','shipments','courier')";
            $carrier = $rec['carrier'];
            $w = "received_order_id = :id AND received_module IN $mods";
            $b = [':id' => $id];
            foreach (array_slice($carrier, 0, 5) as $i => $c) {
                $w .= " OR tracking = :c$i";
                $b[":c$i"] = $c;
            }
            foreach (fx_rows("SELECT * FROM cdb_pre_alert WHERE $w LIMIT 10", $b) as $p) {
                $ev[] = fx_ev(['ts' => (string) $p->prealert_date, 'src' => 'prealert', 'kind' => 'prealert', 'icon' => 'i-inbox', 'tone' => 'info',
                    'title' => 'Pre-alert by the customer: ' . $p->tracking, 'detail' => fx_clip(trim($p->provider_shop . ' · ' . $p->package_description), 160), 'who' => fx_custLabel($p->customer_id), 'uid' => (int) $p->customer_id, 'ref' => $trk, 'rec' => $recRef]);
                if (!empty($p->received_at)) {
                    $ev[] = fx_ev(['ts' => (string) $p->received_at, 'src' => 'prealert', 'kind' => 'prealert', 'icon' => 'i-check', 'tone' => 'ok', 'title' => 'Pre-alert ' . $p->tracking . ' received',
                        'who' => fx_name($p->received_by), 'uid' => (int) $p->received_by, 'ref' => $trk, 'rec' => $recRef]);
                }
            }
        }

        // 15. Support tickets.
        if (fx_has('cdb_cs_links')) {
            foreach (fx_rows("SELECT * FROM cdb_cs_links WHERE entity_ref = :trk OR (entity_id = :id AND entity_type IN ('shipment','package','pickup','consolidation')) ORDER BY created_at LIMIT 20", [':trk' => $trk, ':id' => $id]) as $r) {
                $ev[] = fx_ev(['ts' => (string) $r->created_at, 'src' => 'support', 'kind' => 'support', 'icon' => 'i-ticket', 'tone' => 'warn',
                    'title' => 'Linked to support ticket #' . $r->ticket_id, 'who' => fx_name($r->created_by), 'uid' => (int) $r->created_by, 'ref' => $trk, 'rec' => $recRef]);
            }
        }

        // 16. Hand-over / proof of delivery recorded on the row itself.
        if (!empty($rec['pod']['at'])) {
            $ev[] = fx_ev(['ts' => $rec['pod']['at'], 'src' => 'record', 'kind' => 'deliver', 'icon' => 'i-check', 'tone' => 'ok',
                'title' => 'Proof of delivery recorded', 'detail' => trim('Received by ' . $rec['pod']['who']), 'ref' => $trk, 'rec' => $recRef]);
        }

        $ev = array_values(array_filter($ev, fn($e) => $e['ts'] !== '' && $e['ts'] !== '0000-00-00 00:00:00'));
        usort($ev, fn($a, $b) => strcmp($a['ts'], $b['ts']));
        return $ev;
    }

    /**
     * What the timeline says about the record: computed, explainable findings.
     * Returns [['sev' => bad|warn|info, 'text' => …]].
     */
    function fx_recordFindings(array $rec, array $ev): array
    {
        $f = [];
        foreach ($rec['flags'] as [$sev, $text]) {
            $f[] = ['sev' => $sev, 'text' => $text];
        }
        $statuses = array_values(array_filter($ev, fn($e) => $e['src'] === 'status' && ($e['rec']['id'] ?? 0) === $rec['id']));
        if (!$statuses && strtotime($rec['created']) < strtotime('-1 day')) {
            $f[] = ['sev' => 'warn', 'text' => 'No status history at all since it was saved on ' . $rec['created'] . '.'];
        }
        // Status moved backwards after a final state.
        $final = ['delivered', 'picked up', 'cancelled'];
        $seenFinal = '';
        foreach ($statuses as $s) {
            $n = strtolower(substr($s['title'], 8));
            if ($seenFinal !== '' && !in_array($n, $final, true)) {
                $f[] = ['sev' => 'bad', 'text' => 'Status changed to "' . substr($s['title'], 8) . '" on ' . $s['ts'] . ' by ' . ($s['who'] ?: 'unknown') . ' after it was already "' . $seenFinal . '".'];
            }
            foreach ($final as $x) {
                if ($n === $x) $seenFinal = substr($s['title'], 8);
            }
        }
        // Edits after hand-out.
        $handed = '';
        foreach ($ev as $e) {
            if ($e['src'] === 'handover' && $handed === '') $handed = $e['ts'];
        }
        if ($handed !== '') {
            foreach ($ev as $e) {
                if ($e['src'] === 'activity' && in_array($e['kind'], ['update', 'delete'], true) && $e['ts'] > $handed) {
                    $f[] = ['sev' => 'bad', 'text' => ucfirst($e['kind']) . ' by ' . ($e['who'] ?: 'unknown') . ' on ' . $e['ts'] . ', after the parcel was handed out (' . $handed . ').'];
                }
            }
        }
        foreach ($ev as $e) {
            if ($e['src'] === 'handover' && $e['tone'] === 'warn') $f[] = ['sev' => 'warn', 'text' => 'Handed out without the pickup code on ' . $e['ts'] . ' by ' . ($e['who'] ?: 'unknown') . '. ' . $e['detail']];
            if ($e['src'] === 'payment' && $e['tone'] === 'bad' && $e['icon'] === 'i-refresh') $f[] = ['sev' => 'warn', 'text' => $e['title'] . ' on ' . $e['ts'] . '.'];
            if ($e['src'] === 'dispute' && $e['tone'] === 'bad') $f[] = ['sev' => 'warn', 'text' => $e['title'] . ' raised on ' . $e['ts'] . '.'];
            if ($e['src'] === 'activity' && $e['kind'] === 'delete') $f[] = ['sev' => 'bad', 'text' => 'Delete action by ' . ($e['who'] ?: 'unknown') . ' on ' . $e['ts'] . ': ' . $e['title']];
            if ($e['src'] === 'activity' && !empty($e['extra']) && strpos($e['detail'], 'viewing as') !== false) $f[] = ['sev' => 'warn', 'text' => 'Action done while impersonating a user: ' . $e['title'] . ' (' . $e['ts'] . ').'];
            if ($e['src'] === 'message' && $e['tone'] === 'warn') $f[] = ['sev' => 'info', 'text' => 'A message may not have reached the customer: ' . $e['title'] . ' (' . $e['ts'] . ').'];
        }
        // Created without a matching create entry in the activity log.
        if (fx_has('cdb_activity_log')) {
            $logStart = (string) fx_val("SELECT MIN(created_at) FROM cdb_activity_log", [], '');
            $hasCreate = (bool) array_filter($ev, fn($e) => $e['src'] === 'activity' && $e['kind'] === 'create');
            if ($logStart !== '' && $rec['created'] > $logStart && !$hasCreate && in_array($rec['t'], ['air', 'pickup', 'sea'], true)) {
                $f[] = ['sev' => 'warn', 'text' => 'Saved on ' . $rec['created'] . ' but the activity log has no "created" entry for it: it was entered through an import, the API, a batch screen or directly in the database.'];
            }
        }
        // Number reserved long before the save.
        if ($rec['regAt'] !== '' && strtotime($rec['created']) - strtotime($rec['regAt']) > 600) {
            $f[] = ['sev' => 'info', 'text' => 'The number was reserved at ' . $rec['regAt'] . ', ' . fx_human(strtotime($rec['created']) - strtotime($rec['regAt'])) . ' before the record was saved.'];
        }
        $prints = count(array_filter($ev, fn($e) => $e['kind'] === 'print'));
        if ($prints >= 5) $f[] = ['sev' => 'info', 'text' => 'Printed ' . $prints . ' times.'];
        return $f;
    }

    function fx_human(int $s): string
    {
        $s = abs($s);
        if ($s < 90) return $s . ' s';
        if ($s < 5400) return round($s / 60) . ' min';
        if ($s < 172800) return round($s / 3600, 1) . ' h';
        return round($s / 86400) . ' days';
    }

    /** Durations between key milestones, for the record header. */
    function fx_recordClock(array $rec, array $ev): array
    {
        $first = $rec['created'];
        $last = $ev ? end($ev)['ts'] : $first;
        $handed = '';
        foreach ($ev as $e) {
            if (($e['src'] === 'handover' || ($e['src'] === 'status' && in_array(strtolower(substr($e['title'], 8)), ['delivered', 'picked up'], true))) && $handed === '') {
                $handed = $e['ts'];
            }
        }
        $people = [];
        foreach ($ev as $e) {
            if ($e['uid'] > 0 && fx_isStaff($e['uid'])) $people[$e['uid']] = $e['who'] ?: fx_name($e['uid']);
        }
        return [
            'age' => fx_human(time() - strtotime($first)), 'lastAgo' => fx_human(time() - strtotime($last)), 'last' => $last,
            'handed' => $handed, 'toHand' => $handed ? fx_human(strtotime($handed) - strtotime($first)) : '',
            'staff' => $people, 'events' => count($ev),
        ];
    }

    // -----------------------------------------------------------------------
    // Events across the whole system (days, staff, customers, query)
    // -----------------------------------------------------------------------

    /**
     * Unified events for a period. $f keys: from, to (Y-m-d), uid (actor), cust (customer id), src[] (sources),
     * q (free text), limit. Each source is capped at `limit`, then everything is merged newest first.
     */
    function fx_events(array $f): array
    {
        $from = ($f['from'] ?? date('Y-m-d')) . ' 00:00:00';
        $to = ($f['to'] ?? date('Y-m-d')) . ' 23:59:59';
        $uid = (int) ($f['uid'] ?? 0);
        $cust = (int) ($f['cust'] ?? 0);
        $src = (array) ($f['src'] ?? []);
        $q = trim((string) ($f['q'] ?? ''));
        $lim = max(50, min(20000, (int) ($f['limit'] ?? 3000)));
        $want = fn($k) => !$src || in_array($k, $src, true);
        $ql = '%' . $q . '%';
        $ev = [];

        if ($want('record')) {
            foreach ([['cdb_add_order', 'air'], ['cdb_customers_packages', 'sea']] as [$tb, $tt]) {
                if (!fx_has($tb)) continue;
                $w = "order_date BETWEEN :f AND :t";
                $b = [':f' => substr($from, 0, 10), ':t' => $to];
                if ($uid) { $w .= " AND user_id = :u"; $b[':u'] = $uid; }
                if ($cust) { $w .= " AND sender_id = :c"; $b[':c'] = $cust; }
                if ($q !== '') { $w .= " AND CONCAT(order_prefix, order_no) LIKE :q"; $b[':q'] = $ql; }
                $pick = $tt === 'air' ? ', is_pickup' : ', 0 AS is_pickup';
                foreach (fx_rows("SELECT order_id, order_prefix, order_no, order_date, order_datetime, user_id, sender_id, status_courier, total_weight$pick FROM $tb WHERE $w ORDER BY order_id DESC LIMIT $lim", $b) as $r) {
                    $t = $tt === 'sea' ? 'sea' : ((int) $r->is_pickup ? 'pickup' : 'air');
                    $ts = fx_savedAt($r->order_date, $r->order_datetime);
                    if ($ts < $from || $ts > $to) continue;
                    $ev[] = fx_ev(['ts' => $ts, 'src' => 'record', 'kind' => 'create', 'icon' => fx_types()[$t]['icon'], 'tone' => 'ok',
                        'title' => fx_types()[$t]['label'] . ' ' . $r->order_prefix . $r->order_no . ' saved', 'detail' => 'For ' . (fx_custLabel($r->sender_id) ?: 'no customer') . ' · ' . fx_status($r->status_courier),
                        'who' => fx_name($r->user_id), 'uid' => (int) $r->user_id, 'ref' => $r->order_prefix . $r->order_no, 'rec' => ['t' => $t, 'id' => (int) $r->order_id]]);
                }
            }
        }
        if ($want('activity') && fx_has('cdb_activity_log')) {
            $w = "created_at BETWEEN :f AND :t AND verb <> 'view'";
            $b = [':f' => $from, ':t' => $to];
            if ($uid) { $w .= " AND user_id = :u"; $b[':u'] = $uid; }
            if ($cust) { $w .= " AND entity_type IN ('user','customer') AND entity_id = :c2"; $b[':c2'] = (string) $cust; }
            if ($q !== '') { $w .= " AND (summary LIKE :q OR entity_label LIKE :q2 OR actor_name LIKE :q3 OR ip LIKE :q4)"; $b += [':q' => $ql, ':q2' => $ql, ':q3' => $ql, ':q4' => $ql]; }
            foreach (fx_rows("SELECT id, created_at, user_id, actor_name, actor_username, role_name, module, verb, outcome, summary, action_label, entity_type, entity_id, entity_label, status_name, ip, endpoint, impersonated_by
                                FROM cdb_activity_log WHERE $w ORDER BY created_at DESC, id DESC LIMIT $lim", $b) as $r) {
                [$ic, $tone] = fx_verbLook((string) $r->verb, (string) $r->outcome);
                $rr = null;
                if (in_array($r->entity_type, ['shipment', 'pickup'], true) && (int) $r->entity_id) $rr = ['t' => $r->entity_type === 'pickup' ? 'pickup' : 'air', 'id' => (int) $r->entity_id];
                if ($r->entity_type === 'package' && (int) $r->entity_id) $rr = ['t' => 'sea', 'id' => (int) $r->entity_id];
                $ev[] = fx_ev(['ts' => (string) $r->created_at, 'src' => 'activity', 'kind' => (string) $r->verb, 'icon' => $ic, 'tone' => $tone,
                    'title' => fx_clip($r->summary ?: $r->action_label, 140) . ($r->outcome !== 'success' && $r->outcome !== '' ? ' (' . $r->outcome . ')' : ''),
                    'detail' => trim(ucfirst((string) $r->module) . ($r->status_name ? ' · ' . $r->status_name : '') . ' · ' . basename((string) $r->endpoint) . ((int) $r->impersonated_by ? ' · impersonated by ' . fx_name($r->impersonated_by) : '')),
                    'who' => (string) ($r->actor_name ?: $r->actor_username), 'uid' => (int) $r->user_id, 'ip' => (string) $r->ip, 'ref' => (string) $r->entity_label, 'rec' => $rr,
                    'extra' => ['module' => (string) $r->module, 'role' => (string) $r->role_name, 'outcome' => (string) $r->outcome]]);
            }
        }
        if ($want('status') && fx_has('cdb_courier_track')) {
            $w = "t_date BETWEEN :f AND :t";
            $b = [':f' => $from, ':t' => $to];
            if ($uid) { $w .= " AND user_id = :u"; $b[':u'] = $uid; }
            if ($q !== '') { $w .= " AND (order_track LIKE :q OR comments LIKE :q2 OR awb_no LIKE :q3)"; $b += [':q' => $ql, ':q2' => $ql, ':q3' => $ql]; }
            if ($cust) { $w .= " AND order_track IN (SELECT CONCAT(order_prefix, order_no) FROM cdb_add_order WHERE sender_id = :c UNION SELECT CONCAT(order_prefix, order_no) FROM cdb_customers_packages WHERE sender_id = :c2)"; $b[':c'] = $cust; $b[':c2'] = $cust; }
            foreach (fx_rows("SELECT id, order_id, order_track, t_city, comments, t_date, status_courier, user_id, office_id FROM cdb_courier_track WHERE $w ORDER BY t_date DESC LIMIT $lim", $b) as $r) {
                $st = fx_status($r->status_courier);
                $ev[] = fx_ev(['ts' => (string) $r->t_date, 'src' => 'status', 'kind' => 'status', 'icon' => fx_statusIcon($st), 'tone' => fx_statusTone($st),
                    'title' => $r->order_track . ' → ' . $st, 'detail' => fx_clip(trim($r->t_city . ' ' . $r->comments), 140), 'who' => fx_name($r->user_id), 'uid' => (int) $r->user_id, 'ref' => (string) $r->order_track]);
            }
        }
        if ($want('history') && fx_has('cdb_order_user_history')) {
            $w = "date_history BETWEEN :f AND :t";
            $b = [':f' => $from, ':t' => $to];
            if ($uid) { $w .= " AND user_id = :u"; $b[':u'] = $uid; }
            if ($q !== '') { $w .= " AND (order_track LIKE :q OR action LIKE :q2)"; $b += [':q' => $ql, ':q2' => $ql]; }
            if (!$cust) {
                foreach (fx_rows("SELECT * FROM cdb_order_user_history WHERE $w ORDER BY date_history DESC LIMIT $lim", $b) as $r) {
                    $bad = preg_match('/delet|cancel|elimin|anul/i', (string) $r->action);
                    $ev[] = fx_ev(['ts' => (string) $r->date_history, 'src' => 'history', 'kind' => $bad ? 'delete' : 'update', 'icon' => $bad ? 'i-trash' : 'i-clock', 'tone' => $bad ? 'bad' : 'plain',
                        'title' => fx_clip($r->action, 140), 'who' => fx_name($r->user_id), 'uid' => (int) $r->user_id, 'ref' => (string) $r->order_track]);
                }
            }
        }
        if ($want('message') && fx_has('cdb_message_log')) {
            $w = "created_at BETWEEN :f AND :t";
            $b = [':f' => $from, ':t' => $to];
            if ($uid) { $w .= " AND sent_by = :u"; $b[':u'] = $uid; }
            if ($cust) { $w .= " AND recipient_user_id = :c"; $b[':c'] = $cust; }
            if ($q !== '') { $w .= " AND (entity_label LIKE :q OR recipient_to LIKE :q2 OR recipient_name LIKE :q3 OR body LIKE :q4)"; $b += [':q' => $ql, ':q2' => $ql, ':q3' => $ql, ':q4' => $ql]; }
            foreach (fx_rows("SELECT id, created_at, channel, source_label, subject, body, recipient_name, recipient_to, entity_label, status, sent_by, sent_by_name, ip FROM cdb_message_log WHERE $w ORDER BY created_at DESC LIMIT $lim", $b) as $r) {
                $ok = in_array(strtolower((string) $r->status), ['sent', 'delivered', 'read', 'queued', 'ok', 'success'], true);
                $ev[] = fx_ev(['ts' => (string) $r->created_at, 'src' => 'message', 'kind' => 'message', 'icon' => $r->channel === 'email' ? 'i-mail' : 'i-message', 'tone' => $ok ? 'plain' : 'warn',
                    'title' => ucfirst((string) $r->channel) . ' to ' . ($r->recipient_name ?: $r->recipient_to) . ' · ' . ($r->status ?: '?'), 'detail' => fx_clip(($r->subject ? $r->subject . ': ' : '') . $r->body, 160),
                    'who' => (string) ($r->sent_by_name ?: ($r->source_label ?: 'System')), 'uid' => (int) $r->sent_by, 'ip' => (string) $r->ip, 'ref' => (string) $r->entity_label]);
            }
        }
        if ($want('handover') && fx_has('cdb_warehouse_handovers')) {
            $w = "created_at BETWEEN :f AND :t";
            $b = [':f' => $from, ':t' => $to];
            if ($uid) { $w .= " AND handed_by = :u"; $b[':u'] = $uid; }
            if ($cust) { $w .= " AND sender_id = :c"; $b[':c'] = $cust; }
            if ($q !== '') { $w .= " AND tracking LIKE :q"; $b[':q'] = $ql; }
            foreach (fx_rows("SELECT * FROM cdb_warehouse_handovers WHERE $w ORDER BY created_at DESC LIMIT $lim", $b) as $r) {
                $skip = (string) $r->code_method !== 'code';
                $ev[] = fx_ev(['ts' => (string) $r->created_at, 'src' => 'handover', 'kind' => 'handover', 'icon' => 'i-warehouse', 'tone' => $skip ? 'warn' : 'ok',
                    'title' => $r->tracking . ' handed out' . ($skip ? ' without code' : ''), 'detail' => trim('To ' . fx_custLabel($r->sender_id) . ($skip && $r->skip_reason ? ' · reason: ' . $r->skip_reason : '') . ' · paid ' . ((int) $r->paid ? 'yes' : 'no')),
                    'who' => fx_name($r->handed_by), 'uid' => (int) $r->handed_by, 'ref' => (string) $r->tracking, 'rec' => ['t' => $r->module === 'sea' ? 'sea' : 'air', 'id' => (int) $r->order_id]]);
            }
        }
        if ($want('payment') && fx_has('cdb_fs_payments')) {
            $w = "recorded_at BETWEEN :f AND :t";
            $b = [':f' => $from, ':t' => $to];
            if ($uid) { $w .= " AND recorded_by = :u"; $b[':u'] = $uid; }
            if ($cust) { $w .= " AND sender_id = :c"; $b[':c'] = $cust; }
            if ($q !== '') { $w .= " AND (reference LIKE :q OR cleared_orders LIKE :q2)"; $b += [':q' => $ql, ':q2' => $ql]; }
            foreach (fx_rows("SELECT * FROM cdb_fs_payments WHERE $w ORDER BY recorded_at DESC LIMIT $lim", $b) as $r) {
                $ev[] = fx_ev(['ts' => (string) $r->recorded_at, 'src' => 'payment', 'kind' => 'payment', 'icon' => 'i-dollar', 'tone' => !empty($r->reversed_at) ? 'warn' : 'ok',
                    'title' => 'GH₵' . number_format((float) $r->amount_ghs, 2) . ' from ' . (fx_custLabel($r->sender_id) ?: 'customer') . ' · ' . ($r->gateway_status ?: $r->mode),
                    'detail' => 'Ref ' . $r->reference . (!empty($r->reversed_at) ? ' · REVERSED' : '') . (!empty($r->refunded_at) ? ' · refunded' : ''), 'who' => fx_name($r->recorded_by), 'uid' => (int) $r->recorded_by, 'ref' => (string) $r->reference]);
            }
        }
        if ($want('payment') && fx_has('cdb_charges_order')) {
            $w = "charge_date BETWEEN :f AND :t";
            $b = [':f' => $from, ':t' => $to];
            if ($uid) { $w .= " AND c.user_id = :u"; $b[':u'] = $uid; }
            if ($cust) { $w .= " AND a.sender_id = :c"; $b[':c'] = $cust; }
            foreach (fx_rows("SELECT c.*, CONCAT(a.order_prefix, a.order_no) AS trk FROM cdb_charges_order c LEFT JOIN cdb_add_order a ON a.order_id = c.order_id WHERE $w ORDER BY charge_date DESC LIMIT $lim", $b) as $r) {
                $ev[] = fx_ev(['ts' => (string) $r->charge_date, 'src' => 'payment', 'kind' => 'payment', 'icon' => 'i-dollar', 'tone' => 'ok',
                    'title' => 'Charge ' . number_format((float) $r->total, 2) . ' on ' . ($r->trk ?: '#' . $r->order_id), 'detail' => fx_clip('Ref ' . $r->number_reference . ' ' . $r->note, 120),
                    'who' => fx_name($r->user_id), 'uid' => (int) $r->user_id, 'ref' => (string) $r->trk, 'rec' => ['t' => 'air', 'id' => (int) $r->order_id]]);
            }
        }
        if ($want('code') && fx_has('cdb_pickup_codes')) {
            $w = "(created_at BETWEEN :f AND :t OR verified_at BETWEEN :f2 AND :t2)";
            $b = [':f' => $from, ':t' => $to, ':f2' => $from, ':t2' => $to];
            if ($uid) { $w .= " AND (created_by = :u OR verified_by = :u2)"; $b[':u'] = $uid; $b[':u2'] = $uid; }
            if ($cust) { $w .= " AND owner_id = :c"; $b[':c'] = $cust; }
            if ($q !== '') { $w .= " AND trackings LIKE :q"; $b[':q'] = $ql; }
            foreach (fx_rows("SELECT * FROM cdb_pickup_codes WHERE $w ORDER BY created_at DESC LIMIT $lim", $b) as $c) {
                if ($c->created_at >= $from && $c->created_at <= $to) {
                    $ev[] = fx_ev(['ts' => (string) $c->created_at, 'src' => 'code', 'kind' => 'code', 'icon' => 'i-key', 'tone' => 'plain', 'title' => 'Pickup code issued for ' . fx_clip($c->trackings, 80),
                        'detail' => 'Customer ' . fx_custLabel($c->owner_id) . ' · ' . $c->status, 'who' => fx_name($c->created_by), 'uid' => (int) $c->created_by]);
                }
                if (!empty($c->verified_at) && $c->verified_at >= $from && $c->verified_at <= $to) {
                    $ev[] = fx_ev(['ts' => (string) $c->verified_at, 'src' => 'code', 'kind' => 'code', 'icon' => 'i-check', 'tone' => 'ok', 'title' => 'Pickup code verified for ' . fx_clip($c->trackings, 80),
                        'who' => fx_name($c->verified_by), 'uid' => (int) $c->verified_by]);
                }
            }
        }
        if ($want('delivery') && fx_has('cdb_delivery_events')) {
            $w = "e.created_at BETWEEN :f AND :t";
            $b = [':f' => $from, ':t' => $to];
            if ($uid) { $w .= " AND e.actor_id = :u"; $b[':u'] = $uid; }
            if ($cust) { $w .= " AND r.customer_id = :c"; $b[':c'] = $cust; }
            foreach (fx_rows("SELECT e.*, r.customer_id, r.address FROM cdb_delivery_events e LEFT JOIN cdb_delivery_requests r ON r.id = e.request_id WHERE $w ORDER BY e.created_at DESC LIMIT $lim", $b) as $e) {
                $ev[] = fx_ev(['ts' => (string) $e->created_at, 'src' => 'delivery', 'kind' => 'delivery', 'icon' => 'i-truck', 'tone' => $e->state === 'completed' ? 'ok' : 'info',
                    'title' => 'Delivery #' . $e->request_id . ': ' . $e->state, 'detail' => fx_clip(trim(fx_custLabel($e->customer_id) . ' · ' . $e->note), 140), 'who' => fx_name($e->actor_id), 'uid' => (int) $e->actor_id]);
            }
        }
        if ($want('dispute') && fx_has('cdb_tracking_disputes')) {
            $w = "raised_at BETWEEN :f AND :t";
            $b = [':f' => $from, ':t' => $to];
            if ($uid) { $w .= " AND (raised_by = :u OR resolved_by = :u2)"; $b[':u'] = $uid; $b[':u2'] = $uid; }
            if ($cust) { $w .= " AND raised_by = :c"; $b[':c'] = $cust; }
            foreach (fx_rows("SELECT * FROM cdb_tracking_disputes WHERE $w ORDER BY raised_at DESC LIMIT $lim", $b) as $r) {
                $ev[] = fx_ev(['ts' => (string) $r->raised_at, 'src' => 'dispute', 'kind' => 'dispute', 'icon' => 'i-flag', 'tone' => 'bad', 'title' => 'Dispute on ' . $r->order_track . ': ' . fx_clip($r->reason, 80),
                    'detail' => fx_clip($r->note, 140), 'who' => fx_name($r->raised_by), 'uid' => (int) $r->raised_by, 'ref' => (string) $r->order_track, 'rec' => ['t' => 'air', 'id' => (int) $r->order_id]]);
            }
        }
        if ($want('file') && fx_has('cdb_order_files') && !$uid && !$cust) {
            foreach (fx_rows("SELECT f.*, CONCAT(a.order_prefix, a.order_no) AS trk FROM cdb_order_files f LEFT JOIN cdb_add_order a ON a.order_id = f.order_id AND f.is_consolidate = 0 WHERE f.date_file BETWEEN :f AND :t ORDER BY f.date_file DESC LIMIT $lim", [':f' => $from, ':t' => $to]) as $r) {
                $ev[] = fx_ev(['ts' => (string) $r->date_file, 'src' => 'file', 'kind' => 'upload', 'icon' => 'i-image', 'tone' => 'plain', 'title' => 'File on ' . ($r->trk ?: '#' . $r->order_id) . ': ' . fx_clip($r->name, 60), 'ref' => (string) $r->trk]);
            }
        }
        if ($want('prealert') && fx_has('cdb_pre_alert')) {
            $w = "(prealert_date BETWEEN :f AND :t OR received_at BETWEEN :f2 AND :t2)";
            $b = [':f' => $from, ':t' => $to, ':f2' => $from, ':t2' => $to];
            if ($uid) { $w .= " AND received_by = :u"; $b[':u'] = $uid; }
            if ($cust) { $w .= " AND customer_id = :c"; $b[':c'] = $cust; }
            if ($q !== '') { $w .= " AND tracking LIKE :q"; $b[':q'] = $ql; }
            foreach (fx_rows("SELECT * FROM cdb_pre_alert WHERE $w ORDER BY prealert_date DESC LIMIT $lim", $b) as $p) {
                if ($p->prealert_date >= $from && $p->prealert_date <= $to && !$uid) {
                    $ev[] = fx_ev(['ts' => (string) $p->prealert_date, 'src' => 'prealert', 'kind' => 'prealert', 'icon' => 'i-inbox', 'tone' => 'info', 'title' => 'Pre-alert ' . $p->tracking, 'detail' => fx_clip($p->provider_shop . ' · ' . $p->package_description, 120), 'who' => fx_custLabel($p->customer_id), 'uid' => (int) $p->customer_id, 'ref' => (string) $p->tracking]);
                }
                if (!empty($p->received_at) && $p->received_at >= $from && $p->received_at <= $to) {
                    $ev[] = fx_ev(['ts' => (string) $p->received_at, 'src' => 'prealert', 'kind' => 'prealert', 'icon' => 'i-check', 'tone' => 'ok', 'title' => 'Pre-alert ' . $p->tracking . ' received', 'who' => fx_name($p->received_by), 'uid' => (int) $p->received_by, 'ref' => (string) $p->tracking]);
                }
            }
        }
        if ($want('login') && fx_has('cdb_login_attempts') && !$cust) {
            $w = "created_at BETWEEN :f AND :t";
            $b = [':f' => $from, ':t' => $to];
            if ($uid) { $u = fx_user($uid); $w .= " AND username = :un"; $b[':un'] = $u ? (string) $u->username : '-'; }
            if ($q !== '') { $w .= " AND (username LIKE :q OR ip LIKE :q2)"; $b += [':q' => $ql, ':q2' => $ql]; }
            foreach (fx_rows("SELECT * FROM cdb_login_attempts WHERE $w ORDER BY created_at DESC LIMIT $lim", $b) as $r) {
                $ev[] = fx_ev(['ts' => (string) $r->created_at, 'src' => 'login', 'kind' => 'login', 'icon' => 'i-lock', 'tone' => 'warn', 'title' => 'Failed sign-in as "' . $r->username . '"', 'ip' => (string) $r->ip, 'who' => (string) $r->username]);
            }
        }
        if ($want('profile') && fx_has('cdb_profile_update_history')) {
            $w = "datetime BETWEEN :f AND :t";
            $b = [':f' => $from, ':t' => $to];
            if ($uid) { $w .= " AND update_by = :u"; $b[':u'] = $uid; }
            if ($cust) { $w .= " AND user_id = :c"; $b[':c'] = $cust; }
            foreach (fx_rows("SELECT * FROM cdb_profile_update_history WHERE $w ORDER BY datetime DESC LIMIT $lim", $b) as $r) {
                $ev[] = fx_ev(['ts' => (string) $r->datetime, 'src' => 'profile', 'kind' => 'update', 'icon' => 'i-user', 'tone' => 'info', 'title' => 'Profile of ' . fx_name($r->user_id) . ' changed', 'detail' => fx_clip($r->remarks, 140), 'who' => fx_name($r->update_by), 'uid' => (int) $r->update_by]);
            }
        }
        usort($ev, fn($a, $b) => strcmp($b['ts'], $a['ts']));
        return $ev;
    }

    /** Event counts per day / hour / source / staff for a list of events. */
    function fx_tally(array $ev): array
    {
        $t = ['day' => [], 'hour' => array_fill(0, 24, 0), 'dow' => [], 'src' => [], 'staff' => [], 'kind' => [], 'tone' => [], 'heat' => []];
        foreach ($ev as $e) {
            $ts = strtotime($e['ts']);
            if (!$ts) continue;
            $d = date('Y-m-d', $ts);
            $h = (int) date('G', $ts);
            $t['day'][$d] = ($t['day'][$d] ?? 0) + 1;
            $t['hour'][$h]++;
            $w = (int) date('N', $ts);
            $t['heat'][$w][$h] = ($t['heat'][$w][$h] ?? 0) + 1;
            $t['src'][$e['src']] = ($t['src'][$e['src']] ?? 0) + 1;
            $t['kind'][$e['kind']] = ($t['kind'][$e['kind']] ?? 0) + 1;
            $t['tone'][$e['tone']] = ($t['tone'][$e['tone']] ?? 0) + 1;
            if ($e['uid'] > 0 && fx_isStaff($e['uid'])) {
                $k = $e['uid'];
                if (!isset($t['staff'][$k])) $t['staff'][$k] = ['uid' => $k, 'name' => $e['who'] ?: fx_name($k), 'n' => 0, 'create' => 0, 'update' => 0, 'delete' => 0, 'status' => 0, 'print' => 0, 'handover' => 0, 'payment' => 0, 'export' => 0, 'late' => 0, 'first' => $e['ts'], 'last' => $e['ts']];
                $s = &$t['staff'][$k];
                $s['n']++;
                if (isset($s[$e['kind']])) $s[$e['kind']]++;
                if ($h < 6 || $h >= 22) $s['late']++;
                if ($e['ts'] < $s['first']) $s['first'] = $e['ts'];
                if ($e['ts'] > $s['last']) $s['last'] = $e['ts'];
                unset($s);
            }
        }
        ksort($t['day']);
        arsort($t['src']);
        uasort($t['staff'], fn($a, $b) => $b['n'] <=> $a['n']);
        return $t;
    }

    // -----------------------------------------------------------------------
    // Integrity checks (the forensic findings for a period)
    // -----------------------------------------------------------------------

    /**
     * Run every check for the period. Returns [key => ['sev','title','why','rows'=>[assoc rows],'cols'=>[key=>label]]].
     */
    function fx_findings(string $from, string $to): array
    {
        $F = $from . ' 00:00:00';
        $T = $to . ' 23:59:59';
        $out = [];
        $log = fx_has('cdb_activity_log');

        // 1. Ghost numbers: handed out, never saved, paired with the record most probably saved instead.
        if (fx_has('cdb_unique_ids')) {
            $prefix = ['order_no' => '', 'package_no' => '', 'consolidate_no' => ''];
            $s = fx_one("SELECT prefix, prefix_online_shopping, prefix_consolidate FROM cdb_settings LIMIT 1");
            if ($s) $prefix = ['order_no' => (string) $s->prefix, 'package_no' => (string) $s->prefix_online_shopping, 'consolidate_no' => (string) $s->prefix_consolidate];
            $ghost = fx_rows("SELECT u.scope, u.value, u.created_at FROM cdb_unique_ids u
                WHERE u.scope IN ('order_no','package_no') AND u.created_at BETWEEN :f AND :t
                  AND NOT (u.scope = 'order_no' AND EXISTS (SELECT 1 FROM cdb_add_order a WHERE a.order_no = u.value))
                  AND NOT (u.scope = 'package_no' AND EXISTS (SELECT 1 FROM cdb_customers_packages p WHERE p.order_no = u.value))
                ORDER BY u.created_at LIMIT 2000", [':f' => fx_appToDb($F), ':t' => fx_appToDb($T)]);
            $rows = [];
            foreach ($ghost as $g) {
                $at = fx_dbToApp($g->created_at);
                $try = $log ? fx_one("SELECT created_at, user_id, actor_name, meta FROM cdb_activity_log WHERE created_at BETWEEN :a AND :b AND meta LIKE :m ORDER BY created_at LIMIT 1",
                    [':a' => date('Y-m-d H:i:s', strtotime($at) - 300), ':b' => date('Y-m-d H:i:s', strtotime($at) + 300), ':m' => '%"order_no":"' . $g->value . '"%']) : null;
                $p = $try ? (json_decode((string) $try->meta, true)['params'] ?? []) : [];
                $cust = (int) ($p['sender_id'] ?? 0);
                $tb = $g->scope === 'package_no' ? 'cdb_customers_packages' : 'cdb_add_order';
                $cands = fx_rows("SELECT a.order_id, CONCAT(a.order_prefix, a.order_no) AS trk, a.user_id, a.sender_id, a.order_date, a.order_datetime, u.created_at AS reg
                    FROM cdb_unique_ids u INNER JOIN $tb a ON a.order_no = u.value
                    WHERE u.scope = :s AND u.created_at BETWEEN :a AND :b ORDER BY u.created_at LIMIT 40",
                    [':s' => $g->scope, ':a' => $g->created_at, ':b' => date('Y-m-d H:i:s', strtotime($g->created_at) + 1800)]);
                $best = null;
                $score = -1;
                foreach ($cands as $c) {
                    $sc = ($cust && (int) $c->sender_id === $cust ? 100 : 0) + ($try && (int) $c->user_id === (int) $try->user_id ? 50 : 0) + (int) round((1800 - (strtotime($c->reg) - strtotime($g->created_at))) / 60);
                    if ($sc > $score) { $score = $sc; $best = $c; }
                }
                // The prefix typed on the form wins; then the prefix of the probable match; then the settings default.
                $pre = (string) ($p['code_prefix'] ?? '');
                if ($pre === '' && $best && preg_match('/^(\D*)/', (string) $best->trk, $pm)) $pre = $pm[1];
                $rows[] = [
                    'number' => ($pre !== '' ? $pre : $prefix[$g->scope]) . $g->value, 'at' => $at, 'by' => $try ? fx_name($try->user_id) : '', 'customer' => $cust ? fx_custLabel($cust) : '',
                    'cause' => $try ? 'Save refused after the number was reserved' : 'Reserved, no save logged (double click, network drop, form closed)',
                    'now' => $best ? $best->trk : '', 'nowId' => $best ? (int) $best->order_id : 0, 'nowT' => $g->scope === 'package_no' ? 'sea' : 'air',
                    'nowBy' => $best ? fx_name($best->user_id) : '', 'nowFor' => $best ? fx_custLabel($best->sender_id) : '',
                    'conf' => $best ? ($score >= 100 ? 'High' : ($score >= 50 ? 'Medium' : 'Low')) : '',
                ];
            }
            $out['ghost'] = ['sev' => 'bad', 'title' => 'Numbers handed out but never saved', 'why' => 'A box can carry one of these numbers while the system has nothing under it. "Probably saved as" is the record most likely saved in its place.',
                'rows' => $rows, 'cols' => ['number' => 'Number on the box', 'at' => 'Reserved at', 'by' => 'Tried by', 'customer' => 'Customer on the form', 'cause' => 'Cause', 'now' => 'Probably saved as', 'nowBy' => 'Saved by', 'nowFor' => 'Saved for', 'conf' => 'Confidence'],
                'link' => ['now', 'nowT', 'nowId']];
        }

        // 2. Refused saves.
        if ($log) {
            $rows = [];
            foreach (fx_rows("SELECT created_at, user_id, actor_name, endpoint, meta, ip FROM cdb_activity_log
                WHERE created_at BETWEEN :f AND :t AND (entity_type = '' OR entity_type IS NULL)
                  AND (endpoint LIKE '%add_courier%' OR endpoint LIKE '%add_pickup%' OR endpoint LIKE '%add_customers_packages%' OR endpoint LIKE '%shipment_save%' OR endpoint LIKE '%package_save%')
                  AND endpoint NOT LIKE '%multiple%' AND endpoint NOT LIKE '%import%'
                ORDER BY created_at LIMIT 1000", [':f' => $F, ':t' => $T]) as $r) {
                $p = json_decode((string) $r->meta, true)['params'] ?? [];
                $rows[] = ['at' => $r->created_at, 'by' => $r->actor_name ?: fx_name($r->user_id), 'number' => ($p['code_prefix'] ?? '') . ($p['order_no'] ?? ''),
                    'customer' => isset($p['sender_id']) ? fx_custLabel($p['sender_id']) : '', 'page' => basename((string) $r->endpoint), 'ip' => $r->ip];
            }
            $out['refused'] = ['sev' => 'warn', 'title' => 'Save attempts that produced no record', 'why' => 'The form was submitted but the handler refused or failed before saving. The number on the form at that moment is shown.',
                'rows' => $rows, 'cols' => ['at' => 'When', 'by' => 'Who', 'number' => 'Number on the form', 'customer' => 'Customer', 'page' => 'Screen', 'ip' => 'IP']];
        }

        // 3. Hidden records.
        $maps = fx_maps();
        $rows = [];
        foreach ([['cdb_add_order', 'air'], ['cdb_customers_packages', 'sea']] as [$tb, $tt]) {
            if (!fx_has($tb)) continue;
            $pick = $tt === 'air' ? 'is_pickup' : '0 AS is_pickup';
            $cat = 'order_item_category';
            foreach (fx_rows("SELECT order_id, CONCAT(order_prefix, order_no) AS trk, order_date, order_datetime, user_id, sender_id, status_courier, $cat AS cat, agency, $pick FROM $tb WHERE order_date BETWEEN :f AND :t", [':f' => $from, ':t' => $T]) as $r) {
                $why = [];
                if (!isset($maps['styles'][(int) $r->status_courier])) $why[] = 'status #' . (int) $r->status_courier . ' missing';
                if ($tt === 'air' && (int) $r->cat && !isset($maps['category'][(int) $r->cat])) $why[] = 'category #' . (int) $r->cat . ' missing';
                if (!fx_user((int) $r->sender_id)) $why[] = 'no customer';
                if (!$why) continue;
                $t = $tt === 'sea' ? 'sea' : ((int) $r->is_pickup ? 'pickup' : 'air');
                $rows[] = ['number' => $r->trk, 'type' => fx_types()[$t]['label'], 'at' => fx_savedAt($r->order_date, $r->order_datetime), 'by' => fx_name($r->user_id), 'why' => implode(', ', $why), 't' => $t, 'id' => (int) $r->order_id];
            }
        }
        $out['hidden'] = ['sev' => 'bad', 'title' => 'Saved but invisible in the normal lists', 'why' => 'Lists join on status and filter on category and customer; these records fall through.',
            'rows' => $rows, 'cols' => ['number' => 'Number', 'type' => 'Type', 'at' => 'Saved at', 'by' => 'Entered by', 'why' => 'Why hidden'], 'link' => ['number', 't', 'id']];

        // 4. Duplicate numbers (all time, newest first).
        $rows = [];
        foreach ([['cdb_add_order', 'Shipment / pickup'], ['cdb_customers_packages', 'Sea package']] as [$tb, $lab]) {
            if (!fx_has($tb)) continue;
            foreach (fx_rows("SELECT CONCAT(order_prefix, order_no) AS num, COUNT(*) AS n, GROUP_CONCAT(order_id ORDER BY order_id) AS ids, MAX(order_date) AS last_at FROM $tb GROUP BY order_prefix, order_no HAVING COUNT(*) > 1 ORDER BY last_at DESC LIMIT 300") as $r) {
                $rows[] = ['number' => $r->num, 'type' => $lab, 'n' => (int) $r->n, 'ids' => $r->ids, 'last' => $r->last_at];
            }
        }
        $out['dupes'] = ['sev' => 'bad', 'title' => 'One number on several records', 'why' => 'Searching the number shows only one of them; labels and hand-outs can go to the wrong record.',
            'rows' => $rows, 'cols' => ['number' => 'Number', 'type' => 'Type', 'n' => 'Records', 'ids' => 'Record IDs', 'last' => 'Latest']];

        // 5. Deletions and cancellations.
        $rows = [];
        if ($log) {
            foreach (fx_rows("SELECT created_at, user_id, actor_name, summary, entity_label, ip FROM cdb_activity_log WHERE created_at BETWEEN :f AND :t
                AND (verb = 'delete' OR status_name LIKE '%cancel%') AND module IN ('shipments','pickups','packages','consolidations','warehouse','finance','customers','users')
                ORDER BY created_at LIMIT 1000", [':f' => $F, ':t' => $T]) as $r) {
                $rows[] = ['at' => $r->created_at, 'by' => $r->actor_name ?: fx_name($r->user_id), 'what' => fx_clip($r->summary, 140), 'record' => $r->entity_label, 'ip' => $r->ip, 'src' => 'Activity log'];
            }
        }
        if (fx_has('cdb_order_user_history')) {
            foreach (fx_rows("SELECT date_history, user_id, order_track, action FROM cdb_order_user_history WHERE date_history BETWEEN :f AND :t AND (action LIKE '%delet%' OR action LIKE '%cancel%' OR action LIKE '%elimin%' OR action LIKE '%anul%') ORDER BY date_history LIMIT 500", [':f' => $F, ':t' => $T]) as $r) {
                $rows[] = ['at' => $r->date_history, 'by' => fx_name($r->user_id), 'what' => fx_clip($r->action, 140), 'record' => $r->order_track, 'ip' => '', 'src' => 'Record history'];
            }
        }
        usort($rows, fn($a, $b) => strcmp($a['at'], $b['at']));
        $out['deletes'] = ['sev' => 'warn', 'title' => 'Deletions and cancellations', 'why' => 'Everything removed or cancelled in the period, with who did it.',
            'rows' => $rows, 'cols' => ['at' => 'When', 'by' => 'Who', 'what' => 'What', 'record' => 'Record', 'ip' => 'IP', 'src' => 'Source']];

        // 6. Prints of records that no longer exist.
        $rows = [];
        if ($log) {
            foreach (fx_rows("SELECT created_at, actor_name, user_id, entity_id, endpoint FROM cdb_activity_log WHERE created_at BETWEEN :f AND :t AND verb = 'print' AND entity_type = 'document' AND entity_id REGEXP '^[0-9]+$' LIMIT 5000", [':f' => $F, ':t' => $T]) as $r) {
                $page = basename((string) $r->endpoint, '.php');
                if (strpos($page, 'consolidate') !== false) continue;
                $tb = strpos($page, 'package') !== false ? 'cdb_customers_packages' : 'cdb_add_order';
                if (fx_val("SELECT COUNT(*) FROM $tb WHERE order_id = :id", [':id' => (int) $r->entity_id])) continue;
                $rows[] = ['at' => $r->created_at, 'by' => $r->actor_name ?: fx_name($r->user_id), 'page' => $page, 'id' => (int) $r->entity_id];
            }
        }
        $out['orphanprint'] = ['sev' => 'bad', 'title' => 'Labels printed for records that no longer exist', 'why' => 'A label left the building for a record that has since disappeared.',
            'rows' => $rows, 'cols' => ['at' => 'When', 'by' => 'Who', 'page' => 'Document', 'id' => 'Record ID']];

        // 7. Status going backwards after Delivered / Picked up / Cancelled.
        $rows = [];
        if (fx_has('cdb_courier_track')) {
            $finals = [];
            foreach ($maps['styles'] as $sid => $n) {
                if (preg_match('/^(delivered|picked up|cancelled)$/i', trim($n))) $finals[] = (int) $sid;
            }
            if ($finals) {
                $in = implode(',', $finals);
                foreach (fx_rows("SELECT b.order_track, a.t_date AS final_at, a.status_courier AS fs, b.t_date AS later_at, b.status_courier AS ls, b.user_id
                    FROM cdb_courier_track a INNER JOIN cdb_courier_track b ON b.order_track = a.order_track AND b.t_date > a.t_date
                    WHERE a.status_courier IN ($in) AND b.status_courier NOT IN ($in) AND b.t_date BETWEEN :f AND :t AND a.order_track <> ''
                    ORDER BY b.t_date LIMIT 500", [':f' => $F, ':t' => $T]) as $r) {
                    $rows[] = ['number' => $r->order_track, 'final' => fx_status($r->fs) . ' · ' . $r->final_at, 'later' => fx_status($r->ls) . ' · ' . $r->later_at, 'by' => fx_name($r->user_id)];
                }
            }
        }
        $out['regress'] = ['sev' => 'bad', 'title' => 'Status changed after it was final', 'why' => 'A delivered, picked-up or cancelled record was moved back to an earlier status.',
            'rows' => $rows, 'cols' => ['number' => 'Number', 'final' => 'Final status', 'later' => 'Then changed to', 'by' => 'By']];

        // 8. Hand-outs without the pickup code.
        $rows = [];
        if (fx_has('cdb_warehouse_handovers')) {
            foreach (fx_rows("SELECT * FROM cdb_warehouse_handovers WHERE created_at BETWEEN :f AND :t AND code_method <> 'code' ORDER BY created_at LIMIT 1000", [':f' => $F, ':t' => $T]) as $r) {
                $rows[] = ['at' => $r->created_at, 'number' => $r->tracking, 'to' => fx_custLabel($r->sender_id), 'by' => fx_name($r->handed_by), 'reason' => fx_clip($r->skip_reason, 100), 'paid' => (int) $r->paid ? 'yes' : 'NO'];
            }
        }
        $out['skipcode'] = ['sev' => 'warn', 'title' => 'Handed out without the pickup code', 'why' => 'The code check was skipped; the reason given is shown.',
            'rows' => $rows, 'cols' => ['at' => 'When', 'number' => 'Number', 'to' => 'Customer', 'by' => 'Handed out by', 'reason' => 'Reason', 'paid' => 'Paid']];

        // 9. Unpaid hand-outs.
        $rows = [];
        if (fx_has('cdb_warehouse_handovers')) {
            foreach (fx_rows("SELECT * FROM cdb_warehouse_handovers WHERE created_at BETWEEN :f AND :t AND paid = 0 ORDER BY created_at LIMIT 1000", [':f' => $F, ':t' => $T]) as $r) {
                $rows[] = ['at' => $r->created_at, 'number' => $r->tracking, 'to' => fx_custLabel($r->sender_id), 'by' => fx_name($r->handed_by), 'amount' => $r->amount];
            }
        }
        $out['unpaid'] = ['sev' => 'warn', 'title' => 'Handed out unpaid', 'why' => 'Parcels released while the record was not marked paid.',
            'rows' => $rows, 'cols' => ['at' => 'When', 'number' => 'Number', 'to' => 'Customer', 'by' => 'Handed out by', 'amount' => 'Amount']];

        // 10. After-hours changes.
        $rows = [];
        if ($log) {
            foreach (fx_rows("SELECT created_at, user_id, actor_name, summary, ip FROM cdb_activity_log WHERE created_at BETWEEN :f AND :t
                AND verb IN ('create','update','delete','status','payment','deliver','export','assign') AND (HOUR(created_at) < 6 OR HOUR(created_at) >= 22)
                ORDER BY created_at LIMIT 1000", [':f' => $F, ':t' => $T]) as $r) {
                $rows[] = ['at' => $r->created_at, 'by' => $r->actor_name ?: fx_name($r->user_id), 'what' => fx_clip($r->summary, 140), 'ip' => $r->ip];
            }
        }
        $out['afterhours'] = ['sev' => 'warn', 'title' => 'Changes made between 22:00 and 06:00', 'why' => 'Out-of-hours changes deserve a second look.',
            'rows' => $rows, 'cols' => ['at' => 'When', 'by' => 'Who', 'what' => 'What', 'ip' => 'IP']];

        // 11. Bursts: 25+ changes by one person within 5 minutes.
        $rows = [];
        if ($log) {
            foreach (fx_rows("SELECT user_id, MAX(actor_name) AS name, FLOOR(UNIX_TIMESTAMP(created_at) / 300) AS slot, MIN(created_at) AS start, COUNT(*) AS n
                FROM cdb_activity_log WHERE created_at BETWEEN :f AND :t AND verb IN ('create','update','delete','status','payment','deliver','export')
                GROUP BY user_id, slot HAVING COUNT(*) >= 25 ORDER BY n DESC LIMIT 200", [':f' => $F, ':t' => $T]) as $r) {
                $rows[] = ['start' => $r->start, 'by' => $r->name ?: fx_name($r->user_id), 'n' => (int) $r->n];
            }
        }
        $out['burst'] = ['sev' => 'info', 'title' => 'Bursts of changes (25+ in 5 minutes)', 'why' => 'Bulk updates or scripted activity.',
            'rows' => $rows, 'cols' => ['start' => 'From', 'by' => 'Who', 'n' => 'Changes']];

        // 12. Failed sign-in bursts.
        $rows = [];
        if (fx_has('cdb_login_attempts')) {
            foreach (fx_rows("SELECT username, ip, COUNT(*) AS n, MIN(created_at) AS first, MAX(created_at) AS last FROM cdb_login_attempts WHERE created_at BETWEEN :f AND :t GROUP BY username, ip HAVING COUNT(*) >= 5 ORDER BY n DESC LIMIT 200", [':f' => $F, ':t' => $T]) as $r) {
                $rows[] = ['user' => $r->username, 'ip' => $r->ip, 'n' => (int) $r->n, 'first' => $r->first, 'last' => $r->last];
            }
        }
        $out['bruteforce'] = ['sev' => 'bad', 'title' => 'Repeated failed sign-ins (5+)', 'why' => 'Password guessing or a locked-out user.',
            'rows' => $rows, 'cols' => ['user' => 'Username', 'ip' => 'IP', 'n' => 'Attempts', 'first' => 'First', 'last' => 'Last']];

        // 13. Records created with no activity-log entry.
        $rows = [];
        if ($log) {
            $start = (string) fx_val("SELECT MIN(created_at) FROM cdb_activity_log", [], '');
            if ($start !== '') {
                foreach ([['cdb_add_order', "('shipment','pickup')", 'air'], ['cdb_customers_packages', "('package')", 'sea']] as [$tb, $et, $tt]) {
                    if (!fx_has($tb)) continue;
                    $pick = $tt === 'air' ? 'a.is_pickup' : '0 AS is_pickup';
                    foreach (fx_rows("SELECT a.order_id, CONCAT(a.order_prefix, a.order_no) AS trk, a.order_date, a.order_datetime, a.user_id, $pick FROM $tb a
                        WHERE a.order_date BETWEEN :f AND :t AND a.order_date >= :s
                          AND NOT EXISTS (SELECT 1 FROM cdb_activity_log l WHERE l.entity_type IN $et AND l.entity_id = CAST(a.order_id AS CHAR) AND l.verb = 'create')
                          AND NOT EXISTS (SELECT 1 FROM cdb_activity_log l2 WHERE l2.entity_label = CONCAT(a.order_prefix, a.order_no) AND l2.verb = 'create')
                        LIMIT 1000", [':f' => $from, ':t' => $T, ':s' => substr($start, 0, 10)]) as $r) {
                        $t = $tt === 'sea' ? 'sea' : ((int) $r->is_pickup ? 'pickup' : 'air');
                        $rows[] = ['number' => $r->trk, 'type' => fx_types()[$t]['label'], 'at' => fx_savedAt($r->order_date, $r->order_datetime), 'by' => fx_name($r->user_id), 't' => $t, 'id' => (int) $r->order_id];
                    }
                }
            }
        }
        $out['unlogged'] = ['sev' => 'info', 'title' => 'Records with no "created" entry in the activity log', 'why' => 'Entered through a batch or import screen, the API, or directly in the database.',
            'rows' => $rows, 'cols' => ['number' => 'Number', 'type' => 'Type', 'at' => 'Saved at', 'by' => 'Entered by'], 'link' => ['number', 't', 'id']];

        // 14. Payments reversed or refunded.
        $rows = [];
        if (fx_has('cdb_fs_payments')) {
            foreach (fx_rows("SELECT * FROM cdb_fs_payments WHERE (reversed_at BETWEEN :f AND :t) OR (refunded_at BETWEEN :f2 AND :t2) ORDER BY recorded_at LIMIT 500", [':f' => $F, ':t' => $T, ':f2' => $F, ':t2' => $T]) as $r) {
                $rows[] = ['ref' => $r->reference, 'customer' => fx_custLabel($r->sender_id), 'amount' => $r->amount_ghs, 'what' => !empty($r->reversed_at) ? 'Reversed ' . $r->reversed_at . ': ' . fx_clip($r->reversal_reason, 80) : 'Refunded ' . $r->refunded_ghs . ' on ' . $r->refunded_at, 'by' => fx_name($r->recorded_by)];
            }
        }
        $out['reversals'] = ['sev' => 'warn', 'title' => 'Payments reversed or refunded', 'why' => 'Money that came back out.',
            'rows' => $rows, 'cols' => ['ref' => 'Reference', 'customer' => 'Customer', 'amount' => 'GHS', 'what' => 'What happened', 'by' => 'Recorded by']];

        // 15. Impersonation.
        $rows = [];
        if ($log && fx_has('cdb_activity_log', 'impersonated_by')) {
            foreach (fx_rows("SELECT created_at, user_id, actor_name, impersonated_by, summary FROM cdb_activity_log WHERE created_at BETWEEN :f AND :t AND impersonated_by > 0 AND verb <> 'view' ORDER BY created_at LIMIT 500", [':f' => $F, ':t' => $T]) as $r) {
                $rows[] = ['at' => $r->created_at, 'real' => fx_name($r->impersonated_by), 'as' => $r->actor_name ?: fx_name($r->user_id), 'what' => fx_clip($r->summary, 140)];
            }
        }
        $out['impersonation'] = ['sev' => 'warn', 'title' => 'Actions done while "viewing as" another user', 'why' => 'Changes made under someone else\'s identity.',
            'rows' => $rows, 'cols' => ['at' => 'When', 'real' => 'Real person', 'as' => 'Acting as', 'what' => 'What']];

        // 16. Data exports.
        $rows = [];
        if ($log) {
            foreach (fx_rows("SELECT created_at, user_id, actor_name, summary, ip FROM cdb_activity_log WHERE created_at BETWEEN :f AND :t AND verb = 'export' ORDER BY created_at LIMIT 500", [':f' => $F, ':t' => $T]) as $r) {
                $rows[] = ['at' => $r->created_at, 'by' => $r->actor_name ?: fx_name($r->user_id), 'what' => fx_clip($r->summary, 140), 'ip' => $r->ip];
            }
        }
        $out['exports'] = ['sev' => 'info', 'title' => 'Data taken out of the system (exports)', 'why' => 'Who exported what.',
            'rows' => $rows, 'cols' => ['at' => 'When', 'by' => 'Who', 'what' => 'What', 'ip' => 'IP']];

        // 17. Denied / failed actions.
        $rows = [];
        if ($log) {
            foreach (fx_rows("SELECT created_at, user_id, actor_name, summary, outcome, ip FROM cdb_activity_log WHERE created_at BETWEEN :f AND :t AND outcome IN ('denied','failure') ORDER BY created_at LIMIT 500", [':f' => $F, ':t' => $T]) as $r) {
                $rows[] = ['at' => $r->created_at, 'by' => $r->actor_name ?: fx_name($r->user_id), 'outcome' => $r->outcome, 'what' => fx_clip($r->summary, 140), 'ip' => $r->ip];
            }
        }
        $out['denied'] = ['sev' => 'info', 'title' => 'Denied or failed actions', 'why' => 'Someone tried something they are not allowed to do, or it failed.',
            'rows' => $rows, 'cols' => ['at' => 'When', 'by' => 'Who', 'outcome' => 'Outcome', 'what' => 'What', 'ip' => 'IP']];

        // 18. Disputes raised.
        $rows = [];
        if (fx_has('cdb_tracking_disputes')) {
            foreach (fx_rows("SELECT * FROM cdb_tracking_disputes WHERE raised_at BETWEEN :f AND :t ORDER BY raised_at LIMIT 500", [':f' => $F, ':t' => $T]) as $r) {
                $rows[] = ['at' => $r->raised_at, 'number' => $r->order_track, 'by' => fx_name($r->raised_by), 'reason' => fx_clip($r->reason . ' ' . $r->note, 140), 'resolved' => $r->resolved_at ?: 'open'];
            }
        }
        $out['disputes'] = ['sev' => 'warn', 'title' => 'Tracking disputes', 'why' => 'Customers or staff disagreeing with what the tracking says.',
            'rows' => $rows, 'cols' => ['at' => 'Raised', 'number' => 'Number', 'by' => 'By', 'reason' => 'Reason', 'resolved' => 'Resolved']];

        return $out;
    }

    /** Severity weight for ordering and the health score. */
    function fx_findingScore(array $findings): array
    {
        $w = ['bad' => 5, 'warn' => 2, 'info' => 0.3];
        $score = 0;
        $counts = ['bad' => 0, 'warn' => 0, 'info' => 0];
        foreach ($findings as $f) {
            $n = count($f['rows']);
            $counts[$f['sev']] += $n;
            $score += $w[$f['sev']] * min($n, 40);
        }
        $health = max(0, 100 - (int) round($score));
        return ['health' => $health, 'counts' => $counts];
    }

    // -----------------------------------------------------------------------
    // Staff and customers
    // -----------------------------------------------------------------------

    /** Staff accounts (for pickers). */
    function fx_staffList(): array
    {
        $out = [];
        foreach (fx_maps()['users'] as $id => $u) {
            if (fx_isStaff($id)) $out[] = ['id' => (int) $id, 'name' => fx_name($id), 'role' => fx_role($id), 'active' => (int) $u->active];
        }
        usort($out, fn($a, $b) => strcasecmp($a['name'], $b['name']));
        return $out;
    }

    /** Everything one staff member did in the period. */
    function fx_staffProfile(int $uid, string $from, string $to): array
    {
        $u = fx_user($uid);
        $ev = fx_events(['from' => $from, 'to' => $to, 'uid' => $uid, 'limit' => 5000]);
        $t = fx_tally($ev);
        $ips = [];
        $agents = [];
        $logins = [];
        if (fx_has('cdb_activity_log')) {
            foreach (fx_rows("SELECT ip, COUNT(*) AS n, MIN(created_at) AS first, MAX(created_at) AS last FROM cdb_activity_log WHERE user_id = :u AND created_at BETWEEN :f AND :t AND ip <> '' GROUP BY ip ORDER BY n DESC LIMIT 30",
                [':u' => $uid, ':f' => $from . ' 00:00:00', ':t' => $to . ' 23:59:59']) as $r) {
                $ips[] = ['ip' => $r->ip, 'n' => (int) $r->n, 'first' => $r->first, 'last' => $r->last];
            }
            foreach (fx_rows("SELECT user_agent, COUNT(*) AS n FROM cdb_activity_log WHERE user_id = :u AND created_at BETWEEN :f AND :t AND user_agent <> '' GROUP BY user_agent ORDER BY n DESC LIMIT 10",
                [':u' => $uid, ':f' => $from . ' 00:00:00', ':t' => $to . ' 23:59:59']) as $r) {
                $agents[] = ['ua' => fx_clip($r->user_agent, 120), 'n' => (int) $r->n];
            }
            foreach (fx_rows("SELECT created_at, ip, outcome, summary FROM cdb_activity_log WHERE user_id = :u AND created_at BETWEEN :f AND :t AND (verb IN ('login','logout') OR module = 'auth') ORDER BY created_at DESC LIMIT 100",
                [':u' => $uid, ':f' => $from . ' 00:00:00', ':t' => $to . ' 23:59:59']) as $r) {
                $logins[] = ['at' => $r->created_at, 'ip' => $r->ip, 'outcome' => $r->outcome, 'what' => fx_clip($r->summary, 80)];
            }
        }
        // Working day: first and last action each day.
        $days = [];
        foreach ($ev as $e) {
            $d = substr($e['ts'], 0, 10);
            if (!isset($days[$d])) $days[$d] = ['first' => $e['ts'], 'last' => $e['ts'], 'n' => 0, 'create' => 0, 'update' => 0, 'delete' => 0];
            $days[$d]['n']++;
            if ($e['ts'] < $days[$d]['first']) $days[$d]['first'] = $e['ts'];
            if ($e['ts'] > $days[$d]['last']) $days[$d]['last'] = $e['ts'];
            if (isset($days[$d][$e['kind']])) $days[$d][$e['kind']]++;
        }
        krsort($days);
        $created = count(array_filter($ev, fn($e) => $e['src'] === 'record'));
        return [
            'uid' => $uid, 'name' => fx_name($uid), 'username' => $u ? (string) $u->username : '', 'role' => fx_role($uid), 'email' => $u ? (string) $u->email : '', 'phone' => $u ? (string) $u->phone : '',
            'active' => $u ? (int) $u->active : 0, 'events' => $ev, 'tally' => $t, 'ips' => $ips, 'agents' => $agents, 'logins' => $logins, 'days' => $days, 'created' => $created,
            'me' => $t['staff'][$uid] ?? ['n' => count($ev), 'create' => 0, 'update' => 0, 'delete' => 0, 'status' => 0, 'print' => 0, 'handover' => 0, 'payment' => 0, 'export' => 0, 'late' => 0],
        ];
    }

    /** Find customers. */
    function fx_findCustomers(string $q): array
    {
        $q = trim($q);
        if (mb_strlen($q) < 2) return [];
        $l = '%' . $q . '%';
        $out = [];
        foreach (fx_rows("SELECT id, username, fname, lname, locker, phone, email, created FROM cdb_users WHERE (locker LIKE :a OR CONCAT(fname, ' ', lname) LIKE :b OR phone LIKE :c OR email LIKE :d OR username LIKE :e) ORDER BY id DESC LIMIT 40",
            [':a' => $l, ':b' => $l, ':c' => $l, ':d' => $l, ':e' => $l]) as $r) {
            if (fx_isStaff($r->id)) continue;
            $out[] = ['id' => (int) $r->id, 'name' => fx_name($r->id), 'locker' => (string) $r->locker, 'phone' => (string) $r->phone, 'email' => (string) $r->email, 'since' => (string) $r->created];
        }
        return $out;
    }

    /** One customer: their records, money, messages and the timeline of everything around them. */
    function fx_customerProfile(int $cid, string $from, string $to): array
    {
        $u = fx_user($cid);
        $recs = [];
        foreach (fx_rows("SELECT order_id, CONCAT(order_prefix, order_no) AS trk, order_date, order_datetime, status_courier, total_order, total_weight, user_id, is_pickup FROM cdb_add_order WHERE sender_id = :c ORDER BY order_id DESC LIMIT 300", [':c' => $cid]) as $r) {
            $t = (int) $r->is_pickup ? 'pickup' : 'air';
            $recs[] = ['t' => $t, 'id' => (int) $r->order_id, 'trk' => $r->trk, 'type' => fx_types()[$t]['label'], 'at' => fx_savedAt($r->order_date, $r->order_datetime), 'status' => fx_status($r->status_courier), 'total' => (float) $r->total_order, 'w' => (float) $r->total_weight, 'by' => fx_name($r->user_id)];
        }
        if (fx_has('cdb_customers_packages')) {
            foreach (fx_rows("SELECT order_id, CONCAT(order_prefix, order_no) AS trk, order_date, order_datetime, status_courier, total_order, total_weight, user_id FROM cdb_customers_packages WHERE sender_id = :c ORDER BY order_id DESC LIMIT 300", [':c' => $cid]) as $r) {
                $recs[] = ['t' => 'sea', 'id' => (int) $r->order_id, 'trk' => $r->trk, 'type' => 'Sea package', 'at' => fx_savedAt($r->order_date, $r->order_datetime), 'status' => fx_status($r->status_courier), 'total' => (float) $r->total_order, 'w' => (float) $r->total_weight, 'by' => fx_name($r->user_id)];
            }
        }
        usort($recs, fn($a, $b) => strcmp($b['at'], $a['at']));
        $paid = fx_has('cdb_fs_payments') ? (float) fx_val("SELECT COALESCE(SUM(amount_ghs - COALESCE(refunded_ghs,0)),0) FROM cdb_fs_payments WHERE sender_id = :c AND reversed_at IS NULL", [':c' => $cid]) : 0;
        $ev = fx_events(['from' => $from, 'to' => $to, 'cust' => $cid, 'limit' => 3000]);
        // Their own sign-ins and actions in the portal.
        if (fx_has('cdb_activity_log')) {
            foreach (fx_rows("SELECT created_at, verb, outcome, summary, ip, endpoint FROM cdb_activity_log WHERE user_id = :c AND created_at BETWEEN :f AND :t ORDER BY created_at DESC LIMIT 500",
                [':c' => $cid, ':f' => $from . ' 00:00:00', ':t' => $to . ' 23:59:59']) as $r) {
                [$ic, $tone] = fx_verbLook((string) $r->verb, (string) $r->outcome);
                $ev[] = fx_ev(['ts' => (string) $r->created_at, 'src' => 'activity', 'kind' => (string) $r->verb, 'icon' => $ic, 'tone' => $tone, 'title' => 'Customer: ' . fx_clip($r->summary, 120), 'detail' => basename((string) $r->endpoint), 'who' => fx_name($cid), 'uid' => $cid, 'ip' => (string) $r->ip]);
            }
            usort($ev, fn($a, $b) => strcmp($b['ts'], $a['ts']));
        }
        $handled = [];
        foreach ($recs as $r) {
            if ($r['by'] !== '') $handled[$r['by']] = ($handled[$r['by']] ?? 0) + 1;
        }
        arsort($handled);
        return [
            'id' => $cid, 'name' => fx_name($cid), 'locker' => $u ? (string) $u->locker : '', 'phone' => $u ? (string) $u->phone : '', 'email' => $u ? (string) $u->email : '',
            'active' => $u ? (int) $u->active : 0, 'records' => $recs, 'paid' => $paid, 'billed' => array_sum(array_column($recs, 'total')), 'events' => $ev, 'tally' => fx_tally($ev), 'handled' => $handled,
        ];
    }

    // -----------------------------------------------------------------------
    // Written summaries (deterministic; the AI adds to these when configured)
    // -----------------------------------------------------------------------

    function fx_recordNarrative(array $rec, array $ev, array $find, array $clock): array
    {
        $s = [];
        $s[] = $rec['type'] . ' ' . $rec['trk'] . ' was saved on ' . $rec['created'] . ' by ' . ($rec['createdBy'] ?: 'an unknown user') . ($rec['createdByRole'] ? ' (' . $rec['createdByRole'] . ')' : '') . ' for ' . ($rec['customer'] ?: 'no customer') . '.';
        if ($rec['regAt'] !== '') $s[] = 'Its number was reserved at ' . $rec['regAt'] . '.';
        $st = array_values(array_filter($ev, fn($e) => $e['src'] === 'status' && ($e['rec']['id'] ?? 0) === $rec['id']));
        $s[] = 'It has ' . count($st) . ' status change' . (count($st) === 1 ? '' : 's') . ' and is now "' . $rec['status'] . '"; the last event was ' . $clock['lastAgo'] . ' ago (' . $clock['last'] . ').';
        if ($rec['cons']) $s[] = 'It travels in consolidation ' . $rec['cons']['trk'] . ' (' . $rec['cons']['status'] . ').';
        if ($clock['handed']) $s[] = 'It left the warehouse on ' . $clock['handed'] . ', ' . $clock['toHand'] . ' after it was saved.';
        $msg = count(array_filter($ev, fn($e) => $e['src'] === 'message'));
        $pay = count(array_filter($ev, fn($e) => $e['src'] === 'payment'));
        $s[] = $msg . ' message' . ($msg === 1 ? '' : 's') . ' and ' . $pay . ' payment event' . ($pay === 1 ? '' : 's') . ' are linked to it; ' . count($clock['staff']) . ' staff member' . (count($clock['staff']) === 1 ? '' : 's') . ' touched it (' . implode(', ', array_slice(array_values($clock['staff']), 0, 6)) . ').';
        $bad = array_filter($find, fn($f) => $f['sev'] === 'bad');
        $warn = array_filter($find, fn($f) => $f['sev'] === 'warn');
        $s[] = $bad || $warn ? count($bad) . ' serious and ' . count($warn) . ' minor finding' . (count($warn) === 1 ? '' : 's') . ' need attention.' : 'No integrity problems were found.';
        return $s;
    }

    /** Compact JSON-able facts for the AI. */
    function fx_aiFacts(string $scope, array $data): string
    {
        $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PARTIAL_OUTPUT_ON_ERROR);
        return mb_substr((string) $json, 0, 60000);
    }

    /**
     * Ask the configured AI provider; falls back to the deterministic text.
     * $history: earlier turns of this investigation, [['q' => ..., 'a' => ...], ...] (oldest first), so follow-ups keep context.
     */
    function fx_ai(string $scope, string $question, array $facts, array $fallback, array $history = []): array
    {
        @include_once __DIR__ . '/ai_assistant.php';
        @include_once __DIR__ . '/ai_assistant_llm.php';
        if (!function_exists('cdp_aiConfigured') || !cdp_aiConfigured() || !function_exists('cdp_aiComplete')) {
            return ['ok' => true, 'source' => 'rules', 'text' => '- ' . implode("\n- ", $fallback), 'note' => 'Mr. GEE is not connected (Mr. GEE centre › settings), so this summary is computed from the data.'];
        }
        $system = 'You are a forensic auditor for a parcel-forwarding and shipping company (air shipments, sea packages, pickups, consolidations). '
            . 'You receive JSON evidence extracted from the company database: records, timelines of events (activity log, status history, messages, hand-outs, pickup codes, payments, files) and integrity findings. '
            . 'Answer ONLY from that evidence. Cite exact timestamps, tracking numbers and staff names. Never invent events, causes or people; if the evidence does not show something, say so. '
            . 'For a first question use this structure: "## Summary" (3-5 sentences), "## Key events" (chronological bullets), "## Red flags" (bullets with the evidence for each; "None found" if none), "## What to check next" (concrete steps). '
            . 'For a follow-up question in an ongoing investigation, answer it directly and only use headings if they help. '
            . 'When you investigate a problem, say whether the evidence shows a mistake, a system fault or possible misconduct, how sure you are, and which record or person to check. '
            . 'Plain business English, no jargon, under 450 words. Use Markdown.';
        $conv = '';
        foreach (array_slice($history, -6) as $t) {
            $conv .= 'Auditor: ' . mb_substr((string) ($t['q'] ?? ''), 0, 600) . "\nYou: " . mb_substr((string) ($t['a'] ?? ''), 0, 1800) . "\n\n";
        }
        $prompt = 'Scope: ' . $scope . "\n" . ($conv !== '' ? "\nEarlier in this investigation:\n" . $conv : '')
            . ($question !== '' ? 'Question from the auditor: ' . $question . "\n" : '') . "\nComputed summary:\n- " . implode("\n- ", $fallback)
            . "\n\nEVIDENCE (JSON):\n" . fx_aiFacts($scope, $facts);
        $r = cdp_aiComplete($system, $prompt, null, null, null, 2000);
        if (empty($r['ok']) || trim((string) ($r['text'] ?? '')) === '') {
            return ['ok' => true, 'source' => 'rules', 'text' => '- ' . implode("\n- ", $fallback), 'note' => 'Mr. GEE did not answer (' . ($r['error'] ?? 'empty reply') . '); showing the computed summary.'];
        }
        return ['ok' => true, 'source' => 'ai', 'text' => (string) $r['text'], 'model' => (string) ($r['model'] ?? '')];
    }

    /** Events trimmed for the AI (newest/oldest kept, middle sampled). */
    function fx_aiEvents(array $ev, int $max = 220): array
    {
        $slim = array_map(fn($e) => array_filter(['ts' => $e['ts'], 'src' => $e['src'], 'kind' => $e['kind'], 'title' => $e['title'], 'detail' => $e['detail'], 'who' => $e['who'], 'ip' => $e['ip'], 'tone' => $e['tone'] !== 'plain' ? $e['tone'] : null]), $ev);
        if (count($slim) <= $max) return array_values($slim);
        $half = (int) ($max / 2);
        return array_merge(array_slice($slim, 0, $half), [['note' => (count($slim) - $max) . ' events omitted']], array_slice($slim, -$half));
    }
}
