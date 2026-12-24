<?php
/**
 * Data for the warehouse phone screens: my queue, scan, load check, unload, custody trail, one exception,
 * ready to hand over, print log, print many, and the pictures of one consolidation.
 *
 * Load and unload scans are rows of cdb_warehouse_scans (action load | unload | unload_bad, note = the consolidation,
 * see sl_wpRef()); closing or reopening a check is a row with order_id 0 (load_close, load_open, unload_close,
 * unload_open). They never change a status or write to a customer; finishing an unload receives the counted parcels
 * with the same rule as ajax/sl/warehouse_ajax.php op=receive.
 */
require_once CDP_ROOT . '/helpers/sl_device.php';
require_once __DIR__ . '/ops_common.php';
require_once __DIR__ . '/consolidations.php';
require_once __DIR__ . '/warehouse.php';

/** Permissions that let a person look at a parcel of each mode. */
const SL_WP_SEE = [
    'air' => ['view_shipment_details', 'view_shipment_list', 'warehouse_view', 'view_warehouse_delivery', 'warehouse_receive'],
    'sea' => ['view_package_details', 'view_package_list', 'warehouse_view', 'view_warehouse_delivery', 'warehouse_receive'],
];
/** Same permissions as ajax/sl/warehouse_ajax.php op=receive. */
const SL_WP_RECEIVE = ['warehouse_receive', 'add_package', 'add_shipment'];

/** These screens are for staff: customer and rider accounts are refused, whatever an old role carries. */
function sl_wpStaffOnly(): void
{
    if (sl_userIs('client') || sl_userIs('driver')) {
        header('Location: error403.php');
        exit;
    }
}

/** There is no computer version of the screen: go to the closest page the person may open. */
function sl_wpPhoneOnly(string $web): void
{
    if (!sl_isPhone()) {
        header('Location: ' . $web);
        exit;
    }
}

function sl_wpSea(): bool
{
    if (is_file(CDP_ROOT . '/helpers/sl_modules.php')) require_once CDP_ROOT . '/helpers/sl_modules.php';
    return !function_exists('sl_moduleOffFor') || sl_moduleOffFor('customer_packages_list.php') === '';
}

function sl_wpSee(string $mod): bool
{
    global $user;
    return ($mod !== 'sea' || sl_wpSea()) && $user->cdp_hasPermission(SL_WP_SEE[$mod === 'sea' ? 'sea' : 'air']);
}

/** Pages in this person's menu: file name => true (permission and module checks of the menu). */
function sl_wpMenu(): array
{
    static $open = null;
    if ($open !== null) return $open;
    require_once CDP_ROOT . '/helpers/sl_nav.php';
    $open = [];
    foreach (sl_navResolve('') as $g) {
        foreach ($g['items'] ?? [] as $it) {
            foreach (array_merge([$it], $it['children'] ?? []) as $x) $open[(string) strtok((string) ($x['href'] ?? ''), '?#')] = true;
        }
    }
    return $open;
}

/** May this person open the page? Pages without their own menu line follow the page they belong to. */
function sl_wpMay(string $href): bool
{
    global $user;
    $f = basename((string) strtok($href, '?#'));
    $perm = [
        'warehouse_delivery.php' => 'view_warehouse_delivery', 'pickup_client.php' => ['view_warehouse_delivery', 'warehouse_deliver_package', 'view_shipment_list'],
        'courier_view.php' => 'view_shipment_details', 'customer_packages_view.php' => ['view_package_details', 'view_package_list'],
        'pickup_aging.php' => 'view_pickup_aging', 'cargo_exceptions.php' => 'view_freight', 'exception.php' => 'view_freight',
        'handover_ready.php' => ['warehouse_view', 'view_warehouse_delivery'], 'handover_log.php' => 'view_warehouse_delivery',
    ];
    if (isset($perm[$f])) return (sl_wpOn($f)) && $user->cdp_hasPermission($perm[$f]);
    $parent = ['support_ticket.php' => 'support_inbox.php', 'compose_message.php' => 'comms_send.php', 'accounting_banking.php' => 'accounting.php', 'comms_surveys.php' => 'comms_surveys.php'];
    return isset(sl_wpMenu()[$parent[$f] ?? $f]);
}

/** Is the module behind a page switched on? */
function sl_wpOn(string $file): bool
{
    sl_wpSea();
    return !function_exists('sl_moduleOffFor') || sl_moduleOffFor($file) === '';
}

/** The page belongs to this module: show the "switched off" page when the Module Controller has it off. */
function sl_wpModule(string $file): void
{
    if (sl_wpOn($file)) return;
    sl_moduleOffPage(sl_moduleOffFor($file), true);
    exit;
}

/** Pre-alerts of the person's branch: the same rule as views/sl/data/prealerts.php. $col: customer id column. */
function sl_wpCustScope(string $col): string
{
    $ctx = function_exists('cdp_getAgencyContext') ? cdp_getAgencyContext() : [];
    if (empty($ctx['is_restricted']) || empty($ctx['agency_id'])) return '';
    $a = (int) $ctx['agency_id'];
    return " AND ($col IN (SELECT sender_id FROM cdb_add_order WHERE agency = $a) OR $col IN (SELECT sender_id FROM cdb_customers_packages WHERE agency = $a) OR $col IN (SELECT id FROM cdb_users WHERE agency_id = $a))";
}

function sl_wpTable(string $mod): string
{
    return $mod === 'sea' ? 'cdb_customers_packages' : 'cdb_add_order';
}

/** One parcel in the person's branch, or null. */
function sl_wpParcel(string $mod, int $id): ?object
{
    if ($id < 1 || !sl_wpSee($mod)) return null;
    $r = sl_row('SELECT a.* FROM ' . sl_wpTable($mod) . ' a WHERE a.order_id = :id' . ($mod === 'sea' ? '' : ' AND a.is_deleted = 0'), [':id' => $id]);
    return $r && sl_opsInScope($r) ? $r : null;
}

/** Detail page of a parcel when the person may open it, else ''. */
function sl_wpHref(string $mod, int $id): string
{
    $u = $mod === 'sea' ? sl_route('PackageDetail', ['id' => $id]) : sl_route('ShipmentDetail', ['id' => $id]);
    return sl_wpMay($u) ? $u : '';
}

/** What a scanner read, cleaned: a tracking link inside a QR code gives its number. */
function sl_wpCode(string $raw): string
{
    $raw = trim(preg_replace('/[\x00-\x1F\x7F]+/', '', $raw));
    if (preg_match('~^https?://~i', $raw)) {
        parse_str((string) parse_url($raw, PHP_URL_QUERY), $q);
        foreach (['order_track', 'tracking', 'track', 'q', 'code'] as $k) if (!empty($q[$k]) && is_string($q[$k])) return mb_substr(trim($q[$k]), 0, 120);
    }
    return mb_substr($raw, 0, 120);
}

/** Parcels whose own, carrier or store number is exactly $code: [[mod, order_id], ...], the person's branch only. */
function sl_wpMatch(string $code): array
{
    $out = [];
    if ($code === '') return $out;
    $flat = preg_replace('/\s+/', '', $code);
    if (sl_wpSee('air')) {
        $post = sl_tableExists('cdb_package_tracking_number') ? ' OR a.order_id IN (SELECT order_id FROM cdb_package_tracking_number WHERE tracking_number IN (:c, :d))' : '';
        $b = [':a' => $code, ':b' => $code, ':e' => $code, ':f' => $flat] + ($post !== '' ? [':c' => $code, ':d' => $flat] : []);
        foreach (sl_rows("SELECT a.order_id FROM cdb_add_order a WHERE a.is_deleted = 0 AND (CONCAT(a.order_prefix, a.order_no) = :a OR a.order_no = :b OR a.tracking_purchase IN (:e, :f)$post)" . sl_opsScope('a') . ' ORDER BY a.order_id DESC LIMIT 5', $b) as $r) $out[] = ['air', (int) $r->order_id];
    }
    if (sl_wpSee('sea')) {
        foreach (sl_rows('SELECT a.order_id FROM cdb_customers_packages a WHERE (CONCAT(a.order_prefix, a.order_no) = :a OR a.order_no = :b OR a.tracking_purchase IN (:e, :f))' . sl_opsScope('a') . ' ORDER BY a.order_id DESC LIMIT 5', [':a' => $code, ':b' => $code, ':e' => $code, ':f' => $flat]) as $r) $out[] = ['sea', (int) $r->order_id];
    }
    return $out;
}

/** The open consolidation a parcel is in: [id, code, status], or null. */
function sl_wpLoadOf(string $mod, int $oid): ?array
{
    global $user;
    $M = sl_conMode($mod);
    if (!$user->cdp_hasPermission([$M['p']['view'], $M['p']['list']])) return null;
    $c = sl_row("SELECT c.consolidate_id, c.c_prefix, c.c_no, c.status_courier FROM {$M['detail']} d JOIN {$M['head']} c ON c.consolidate_id = d.consolidate_id WHERE d.order_id = :o " . sl_opsScope('c') . ' ORDER BY c.consolidate_id DESC', [':o' => $oid]);
    return $c ? ['id' => (int) $c->consolidate_id, 'code' => $c->c_prefix . $c->c_no, 'st' => (int) $c->status_courier] : null;
}

/** Answer of the scanner for one code: what it is, and what this person may do with it. Never a customer's phone or money. */
function sl_wpFind(string $raw): array
{
    global $user;
    $code = sl_wpCode($raw);
    $res = ['success' => true, 'code' => $code, 'found' => false, 'rows' => [], 'message' => 'No parcel has this label'];
    if ($code === '') return ['success' => false, 'message' => 'Scan a label or type a number'];
    $terminal = array_map('intval', explode(',', SL_WH_TERMINAL));
    foreach (sl_wpMatch($code) as [$mod, $oid]) {
        $p = sl_wpParcel($mod, $oid);
        if (!$p) continue;
        $sea = $mod === 'sea';
        $st = (int) $p->status_courier;
        $trk = $p->order_prefix . $p->order_no;
        $u = sl_usersById([(int) $p->sender_id])[(int) $p->sender_id] ?? null;
        $what = (string) sl_scalar('SELECT order_item_description FROM ' . ($sea ? 'cdb_customers_packages_detail' : 'cdb_add_order_item') . ' WHERE order_id = :o ORDER BY order_item_id', [':o' => $oid], '');
        $bay = trim((string) ($p->warehouse_bay ?? ''));
        $ready = in_array($st, [6, 32], true) || (!$sea && !in_array($st, $terminal, true) && cdp_fsIsCleared($p->fs_cleared_for_delivery ?? 0) && $st === 4);
        $load = sl_wpLoadOf($mod, $oid);
        $acts = [];
        if ($ready && sl_wpMay('pickup_client.php')) $acts[] = ['Hand out', sl_route('HandOut', ['q' => $trk])];
        if ($load && !cdp_isHandedOver($load['st'])) $acts[] = sl_stageOf($load['st']) >= 3 ? ['Unload ' . $load['code'], 'unload.php?id=' . $load['id'] . '&t=' . $mod] : ['Load ' . $load['code'], 'load_check.php?id=' . $load['id'] . '&t=' . $mod];
        if (sl_wpHref($mod, $oid) !== '') $acts[] = ['Open', sl_wpHref($mod, $oid)];
        $acts[] = ['Custody trail', 'custody.php?id=' . $oid . '&t=' . $mod];
        $res['rows'][] = [
            'kind' => 'parcel', 'mod' => $mod, 'id' => $oid, 'icon' => $sea ? 'ship' : 'plane', 'code' => $trk,
            'title' => trim(sl_userName($u) . ($what !== '' ? ' · ' . mb_strimwidth($what, 0, 40, '…') : '')),
            'sub' => implode(' · ', array_filter([$trk, (float) $p->total_weight > 0 ? sl_weight($p->total_weight) : '', $bay !== '' ? 'bay ' . $bay : 'no bay yet', $load ? 'in ' . $load['code'] : ''])),
            'pill' => ucfirst(mb_strtolower(sl_statusLabel($st))), 'cls' => sl_statusClass($st), 'acts' => $acts,
            'canReceive' => in_array($st, [1, 2, 3, 5], true) && sl_wpOn('warehouse.php') && $user->cdp_hasPermission(SL_WP_RECEIVE),
            'load' => $load ? ['id' => $load['id'], 'code' => $load['code']] : null,
        ];
    }
    // a consolidation's own number
    foreach (['air', 'sea'] as $m) {
        $M = sl_conMode($m);
        if (($m === 'sea' && !sl_wpSea()) || !$user->cdp_hasPermission([$M['p']['view'], $M['p']['list']])) continue;
        $c = sl_row("SELECT c.consolidate_id, c.c_prefix, c.c_no, c.status_courier FROM {$M['head']} c WHERE (CONCAT(c.c_prefix, c.c_no) = :a OR c.c_no = :b) " . sl_opsScope('c') . ' ORDER BY c.consolidate_id DESC', [':a' => $code, ':b' => $code]);
        if (!$c) continue;
        $cid = (int) $c->consolidate_id; $st = (int) $c->status_courier; $n = (int) sl_scalar("SELECT COUNT(*) FROM {$M['detail']} WHERE consolidate_id = :c", [':c' => $cid]);
        $res['rows'][] = ['kind' => 'load', 'mod' => $m, 'id' => $cid, 'icon' => 'layers', 'code' => $c->c_prefix . $c->c_no, 'title' => $c->c_prefix . $c->c_no, 'sub' => ($m === 'sea' ? 'Sea' : 'Air') . ' consolidation · ' . $n . ' parcel' . ($n === 1 ? '' : 's'),
            'pill' => ucfirst(mb_strtolower(sl_statusLabel($st))), 'cls' => sl_statusClass($st), 'canReceive' => false, 'load' => ['id' => $cid, 'code' => $c->c_prefix . $c->c_no],
            'acts' => cdp_isHandedOver($st) || $st === 21 ? [['Open', sl_route('ConsolidationDetail', ['id' => $cid, 'type' => $m])]]
                : [sl_stageOf($st) >= 3 ? ['Unload', 'unload.php?id=' . $cid . '&t=' . $m] : ['Load', 'load_check.php?id=' . $cid . '&t=' . $m], ['Open', sl_route('ConsolidationDetail', ['id' => $cid, 'type' => $m])]]];
    }
    // a customer's locker number: only for people who hand out or may see customers
    if ($user->cdp_hasPermission(['view_warehouse_delivery', 'warehouse_deliver_package', 'view_client_list'])) {
        $u = sl_row('SELECT id, fname, lname, locker FROM cdb_users WHERE userlevel = 1 AND locker = :l', [':l' => $code]);
        if ($u) {
            $mine = 0; $seen = 0;
            foreach (['air', 'sea'] as $m) {
                if (!sl_wpSee($m)) continue;
                $seen += (int) sl_scalar('SELECT COUNT(*) FROM ' . sl_wpTable($m) . ' a WHERE a.sender_id = :u' . ($m === 'air' ? ' AND a.is_deleted = 0' : '') . sl_opsScope('a'), [':u' => (int) $u->id]);
            }
            $mine = sl_whReady(' AND a.sender_id = ' . (int) $u->id, [], 0, 0, true);
            $ctx = function_exists('cdp_getAgencyContext') ? cdp_getAgencyContext() : [];
            if ($seen || empty($ctx['is_restricted'])) {
                $acts = [];
                if ($mine && sl_wpMay('pickup_client.php')) $acts[] = ['Hand out', sl_route('HandOut', ['customer' => (int) $u->id])];
                if (sl_wpMay(sl_route('LockerSearch'))) $acts[] = ['See the parcels', sl_route('LockerSearch', ['q' => $u->locker])];
                $res['rows'][] = ['kind' => 'locker', 'mod' => '', 'id' => (int) $u->id, 'icon' => 'user', 'code' => (string) $u->locker, 'title' => sl_userName($u), 'sub' => 'Locker ' . $u->locker . ' · ' . $mine . ' ready to hand out', 'pill' => $mine ? 'Ready' : 'Nothing ready', 'cls' => $mine ? 'delivered' : 'plain', 'acts' => $acts, 'canReceive' => false, 'load' => null];
            }
        }
    }
    $intake = sl_wpMay('package_intake.php');
    if (!$res['rows'] && ($intake || $user->cdp_hasPermission('prealert_list'))) {
        $pa = sl_row("SELECT p.pre_alert_id, p.provider_shop, p.tracking, u.fname, u.lname, u.locker FROM cdb_pre_alert p LEFT JOIN cdb_users u ON u.id = p.customer_id WHERE p.is_package = 0 AND REPLACE(UPPER(p.tracking), ' ', '') = :t" . sl_wpCustScope('p.customer_id'), [':t' => strtoupper(preg_replace('/\s+/', '', $code))]);
        if ($pa) {
            $res['rows'][] = ['kind' => 'prealert', 'mod' => 'sea', 'id' => (int) $pa->pre_alert_id, 'icon' => 'inbox', 'code' => $code, 'title' => trim($pa->fname . ' ' . $pa->lname) . ' · ' . ($pa->provider_shop ?: 'pre-alert'), 'sub' => 'Pre-alert ' . $pa->tracking . ' · not received yet', 'pill' => 'Expected', 'cls' => 'pending',
                'acts' => $intake ? [['Receive it', sl_route('PackageIntake', ['tracking' => $code])]] : [['Open the pre-alert', sl_route('PreAlerts', ['q' => $pa->tracking])]], 'canReceive' => false, 'load' => null];
        }
    }
    if ($res['rows']) { $res['found'] = true; $res['message'] = $res['rows'][0]['code']; }
    else $res['intake'] = $intake ? sl_route('PackageIntake', ['tracking' => $code]) : '';
    return $res;
}

/* ------------------------------------------------------------------ load check and unload */

/** How a consolidation is named in cdb_warehouse_scans.note. */
function sl_wpRef(string $code, int $id): string
{
    return $code . ' #' . $id;
}

/** Scans of a consolidation: load[oid], unload[oid] => [at, who, bad]; closed => [load => [at, who] | null, unload => ...]. */
function sl_wpScans(string $mod, string $ref): array
{
    $out = ['load' => [], 'unload' => [], 'closed' => ['load' => null, 'unload' => null], 'last' => ['load' => null, 'unload' => null]];
    if (!sl_tableExists('cdb_warehouse_scans')) return $out;
    foreach (sl_rows("SELECT s.id, s.order_id, s.action, s.created_at, s.user_id, CONCAT(u.fname, ' ', u.lname) AS who FROM cdb_warehouse_scans s LEFT JOIN cdb_users u ON u.id = s.user_id WHERE s.module = :m AND s.note = :n AND s.action IN ('load','unload','unload_bad','load_close','load_open','unload_close','unload_open') ORDER BY s.id", [':m' => $mod, ':n' => $ref]) as $s) {
        $k = strpos((string) $s->action, 'unload') === 0 ? 'unload' : 'load';
        $e = ['at' => $s->created_at, 'who' => trim((string) $s->who) ?: 'Staff', 'uid' => (int) $s->user_id, 'bad' => $s->action === 'unload_bad'];
        if (substr((string) $s->action, -6) === '_close') $out['closed'][$k] = $e;
        elseif (substr((string) $s->action, -5) === '_open') $out['closed'][$k] = null;
        else { $out[$k][(int) $s->order_id] = $e; $out['last'][$k] = $e; }
    }
    return $out;
}

/** One consolidation with its parcels and scans; null when it does not exist or the person may not see it. */
function sl_wpLoad(string $mod, int $id): ?array
{
    global $user;
    $mod = $mod === 'sea' ? 'sea' : 'air';
    if ($id < 1 || !sl_wpOn('consolidate_list.php') || ($mod === 'sea' && !sl_wpSea())) return null;
    $M = sl_conMode($mod);
    if (!$user->cdp_hasPermission([$M['p']['view'], $M['p']['list']])) return null;
    $c = sl_row("SELECT c.* FROM {$M['head']} c WHERE c.consolidate_id = :id", [':id' => $id]);
    if (!$c || !sl_opsInScope($c)) return null;
    $code = $c->c_prefix . $c->c_no;
    $dgCol = $mod === 'air' && sl_columnExists('cdb_add_order', 'is_dangerous_good') ? 'a.is_dangerous_good' : '0';
    $rows = sl_rows("SELECT d.order_id, d.order_prefix, d.order_no, d.weight, a.sender_id, a.status_courier, a.warehouse_bay AS bay, " . ($mod === 'air' ? sl_postalSql('a') : 'a.tracking_purchase') . " AS post, $dgCol AS dg,
            (SELECT COALESCE(SUM(i.order_item_quantity),0) FROM {$M['items']} i WHERE i.order_id = d.order_id) AS pcs
        FROM {$M['detail']} d LEFT JOIN {$M['orders']} a ON a.order_id = d.order_id WHERE d.consolidate_id = :id ORDER BY d.detail_id", [':id' => $id]);
    $users = sl_usersById(array_map(fn($r) => (int) $r->sender_id, $rows));
    $scans = sl_wpScans($mod, sl_wpRef($code, $id));
    // open customs holds and damage reports on these parcels
    $held = [];
    if ($rows && sl_tableExists('cdb_cargo_exceptions')) {
        $b = []; foreach (array_values($rows) as $i => $r) $b[':r' . $i] = $r->order_prefix . $r->order_no;
        foreach (sl_rows("SELECT entity_ref, type, title FROM cdb_cargo_exceptions WHERE status IN ('open','in_progress') AND type IN ('customs_hold','damaged') AND entity_ref IN (" . implode(',', array_keys($b)) . ')', $b) as $e) $held[$e->entity_ref] = $e;
    }
    // last place each parcel was recorded
    $seen = [];
    if ($rows && sl_tableExists('cdb_warehouse_scans')) {
        foreach (sl_rows("SELECT s.order_id, s.created_at FROM cdb_warehouse_scans s WHERE s.module = :m AND s.action IN ('receive','move') AND s.order_id IN (" . implode(',', array_map(fn($r) => (int) $r->order_id, $rows)) . ') ORDER BY s.id', [':m' => $mod]) as $s) $seen[(int) $s->order_id] = $s->created_at;
    }
    $cdg = (int) ($c->is_dangerous_good ?? 0);
    $list = []; $w = 0;
    foreach ($rows as $r) {
        $trk = $r->order_prefix . $r->order_no; $st = (int) $r->status_courier; $oid = (int) $r->order_id;
        $w += (float) $r->weight;
        $no = '';
        if ($r->status_courier === null) $no = 'This parcel was deleted.';
        elseif ($st === 21) $no = 'Cancelled.';
        elseif ($st === 12) $no = 'Rejected.';
        elseif (in_array($st, [28, 29], true)) $no = 'On hold: ' . mb_strtolower(sl_statusLabel($st)) . '.';
        elseif (cdp_isHandedOver($st)) $no = 'Already with the customer.';
        elseif (isset($held[$trk]) && $held[$trk]->type === 'customs_hold') $no = 'Customs hold: ' . $held[$trk]->title . '.';
        elseif ($mod === 'air' && (int) $r->dg !== $cdg) $no = (int) $r->dg ? 'Dangerous goods. This load is for ordinary cargo.' : 'Ordinary cargo. This load is for dangerous goods.';
        $bay = trim((string) $r->bay);
        $list[$oid] = ['oid' => $oid, 'id' => $trk, 'name' => sl_userName($users[(int) $r->sender_id] ?? null), 'w' => (float) $r->weight > 0 ? sl_weight($r->weight) : '', 'pcs' => (int) $r->pcs, 'st' => $st, 'stL' => sl_statusLabel($st), 'post' => (string) $r->post,
            'href' => sl_wpHref($mod, $oid), 'seen' => $bay !== '' ? 'Last seen in bay ' . $bay : (isset($seen[$oid]) ? 'Received ' . sl_ago($seen[$oid]) : ucfirst(mb_strtolower(sl_statusLabel($st)))), 'no' => $no,
            'load' => $scans['load'][$oid] ?? null, 'unload' => $scans['unload'][$oid] ?? null, 'gone' => $r->status_courier === null];
    }
    $s = (int) $c->status_courier;
    $closed = cdp_isHandedOver($s) || $s === 21;
    $edit = $user->cdp_hasPermission($M['p']['edit']);
    return ['cid' => $id, 't' => $mod, 'sea' => $mod === 'sea', 'code' => $code, 'ref' => sl_wpRef($code, $id), 'st' => $s, 'stL' => sl_statusLabel($s), 'stC' => sl_statusClass($s), 'stage' => sl_stageOf($s), 'over' => $closed,
        'rows' => $list, 'n' => count($list), 'w' => sl_weight($w), 'awb' => trim((string) $c->awb_no), 'seal' => trim((string) $c->seals_package), 'eta' => $c->estimated_eta ?: '', 'made' => $c->c_date ?? '', 'scans' => $scans, 'M' => $M,
        'loaded' => count(array_intersect_key($scans['load'], $list)), 'in' => count(array_intersect_key($scans['unload'], $list)),
        'canScan' => !$closed && ($edit || $user->cdp_hasPermission('warehouse_receive')) && sl_tableExists('cdb_warehouse_scans'), 'canEdit' => !$closed && $edit,
        'canReceive' => !$closed && sl_wpOn('warehouse.php') && $user->cdp_hasPermission(SL_WP_RECEIVE), 'canEx' => $user->cdp_hasPermission('manage_freight') && sl_tableExists('cdb_cargo_exceptions'),
        'trackHref' => !$closed && $user->cdp_hasPermission($M['p']['track']) ? $M['url']['track'] . '?id=' . $id : '', 'href' => sl_route('ConsolidationDetail', ['id' => $id, 'type' => $mod])];
}

/** Open consolidations the person may check: $what load (still being packed) | unload (on the way or landed). */
function sl_wpLoads(string $what, int $limit = 30): array
{
    global $user;
    $out = [];
    if (!sl_wpOn('consolidate_list.php')) return $out;
    foreach (['air', 'sea'] as $m) {
        $M = sl_conMode($m);
        if (($m === 'sea' && !sl_wpSea()) || !$user->cdp_hasPermission([$M['p']['view'], $M['p']['list']])) continue;
        $st = $what === 'load' ? 'c.status_courier NOT IN (3,4,5,6,7,8,14,15,21,32,12)' : 'c.status_courier IN (3,4,5,6,14,32)';
        // a load being packed counts the parcels that can go, like the load check itself: not the held, rejected, cancelled or handed over
        $go = $what === 'load' ? ' AND d.order_id NOT IN (SELECT x.order_id FROM ' . sl_wpTable($m) . ' x WHERE x.status_courier IN (' . implode(',', array_map('intval', array_merge([12, 21, 28, 29], cdp_handoverStatuses()))) . '))' : '';
        $rows = sl_rows("SELECT c.consolidate_id, c.c_prefix, c.c_no, c.status_courier, c.estimated_eta, c.c_date, (SELECT COUNT(*) FROM {$M['detail']} d WHERE d.consolidate_id = c.consolidate_id$go) AS n FROM {$M['head']} c WHERE $st " . sl_opsScope('c') . " ORDER BY c.consolidate_id DESC LIMIT $limit");
        if (!$rows) continue;
        $b = []; foreach ($rows as $i => $r) $b[':n' . $i] = sl_wpRef($r->c_prefix . $r->c_no, (int) $r->consolidate_id);
        $n = []; $cl = [];
        if (sl_tableExists('cdb_warehouse_scans')) {
            $act = $what === 'load' ? "'load'" : "'unload','unload_bad'";
            foreach (sl_rows("SELECT note, COUNT(DISTINCT order_id) AS n FROM cdb_warehouse_scans WHERE module = :m AND action IN ($act) AND note IN (" . implode(',', array_keys($b)) . ') GROUP BY note', [':m' => $m] + $b) as $x) $n[$x->note] = (int) $x->n;
            foreach (sl_rows("SELECT note, action FROM cdb_warehouse_scans WHERE module = :m AND action IN ('{$what}_close','{$what}_open') AND note IN (" . implode(',', array_keys($b)) . ') ORDER BY id', [':m' => $m] + $b) as $x) $cl[$x->note] = $x->action === $what . '_close';
        }
        foreach ($rows as $r) {
            $ref = sl_wpRef($r->c_prefix . $r->c_no, (int) $r->consolidate_id);
            $eta = $r->estimated_eta && $r->estimated_eta !== '0000-00-00' ? (string) $r->estimated_eta : '';
            $out[] = ['t' => $m, 'id' => (int) $r->consolidate_id, 'code' => $r->c_prefix . $r->c_no, 'n' => (int) $r->n, 'done' => min((int) $r->n, $n[$ref] ?? 0), 'closed' => !empty($cl[$ref]), 'eta' => $eta, 'late' => $eta !== '' && (int) $r->status_courier === 3 && $eta < date('Y-m-d'),
                'st' => (int) $r->status_courier, 'stL' => ucfirst(mb_strtolower(sl_statusLabel($r->status_courier))), 'stC' => sl_statusClass($r->status_courier), 'href' => ($what === 'load' ? 'load_check.php' : 'unload.php') . '?id=' . (int) $r->consolidate_id . '&t=' . $m];
        }
    }
    return $out;
}

/* ------------------------------------------------------------------ my queue */

/** The signed-in person's own work: rows by tab, with the two counts on top. Only pages the person may open. */
function sl_wpQueue($user, $userData): array
{
    require_once CDP_ROOT . '/helpers/sl_role_home.php';
    $rh = sl_roleHome($user, $userData);
    $uid = (int) ($_SESSION['userid'] ?? 0);
    $pl = fn($n, $w, $ws = '') => sl_num($n) . ' ' . ((int) $n === 1 ? $w : ($ws ?: $w . 's'));
    $now = []; $air = []; $sea = []; $over = 0; $due = 0; $oldest = 0; $counts = false; $hrefs = [];
    $add = function (array &$list, string $icon, string $t, string $s, string $pill, string $cls, string $href) use (&$hrefs): void {
        if (!sl_wpMay($href) && !in_array(basename((string) strtok($href, '?#')), ['load_check.php', 'unload.php', 'my_queue.php'], true)) return;
        $list[] = compact('icon', 't', 's', 'pill', 'cls', 'href');
        $hrefs[(string) strtok($href, '?#')] = true;
    };
    // parcels waiting at the counter
    if (sl_wpMay('handover_ready.php')) {
        $counts = true;
        $wait = defined('CDP_PA_READY_DAYS') ? (int) CDP_PA_READY_DAYS : 14;
        $rows = sl_whReady('', [], 3000);
        $past = []; $m = ['air' => 0, 'sea' => 0]; $names = [];
        foreach ($rows as $r) {
            $d = (int) floor((time() - strtotime((string) ($r->ready_at ?: $r->order_date))) / 86400);
            $m[$r->module]++;
            if ($d > $wait) { $past[] = $r; $oldest = max($oldest, $d); $names[(int) $r->sender_id] = 1; }
        }
        if ($past) {
            $over += count($past);
            $us = sl_usersById(array_slice(array_keys($names), 0, 2));
            $add($now, 'key', $pl(count($past), 'hand-out') . ' overdue', implode(', ', array_map('sl_userName', $us)) . (count($names) > 2 ? ' and ' . (count($names) - 2) . ' more' : '') . ' · over ' . $wait . ' days', 'Overdue', 'overdue', 'handover_ready.php?show=past');
        }
        if ($m['air']) $add($air, 'key', $pl($m['air'], 'parcel') . ' to hand out', 'Ready at the counter', '', '', 'handover_ready.php');
        if ($m['sea']) $add($sea, 'key', $pl($m['sea'], 'package') . ' to hand out', 'Ready at the counter', '', '', 'handover_ready.php');
    }
    // exceptions that are this person's, then the ones nobody has taken
    if (sl_wpMay('exception.php') && sl_tableExists('cdb_cargo_exceptions')) {
        $counts = true;
        $mine = $user->cdp_hasPermission('manage_freight') ? '(owner_id = :u OR owner_id IS NULL OR owner_id = 0)' : 'owner_id = :u';
        foreach (sl_rows("SELECT * FROM cdb_cargo_exceptions WHERE status IN ('open','in_progress') AND $mine ORDER BY (owner_id = :v) DESC, FIELD(severity,'urgent','high','medium','low'), created_at LIMIT 8", [':u' => $uid, ':v' => $uid]) as $e) {
            if (!sl_wpExScope($e)) continue;
            $urgent = in_array($e->severity, ['urgent', 'high'], true);
            $isSea = $e->entity_type === 'package' || strpos((string) $e->entity_ref, 'SLC') === 0;
            $row = ['alert', $e->title, $e->entity_ref . ' · ' . sl_ago($e->created_at) . ((int) $e->owner_id === $uid ? ' · yours' : ' · nobody has it'), $urgent ? ucfirst((string) $e->severity) : ($e->status === 'open' ? 'Open' : 'In progress'), $urgent ? 'overdue' : 'pending', 'exception.php?id=' . (int) $e->id];
            $add($now, ...$row);
            if ($isSea) $add($sea, ...$row); else $add($air, ...$row);
        }
    }
    // loads being packed and loads to unload: work of the people who handle parcels, not of an office desk
    $desk = in_array($rh['key'], ['finance', 'cashier', 'hr', 'developer'], true);
    $noLoads = $desk || $rh['key'] === 'customer_service';
    $packs = $noLoads ? [] : sl_wpLoads('load'); $lands = $noLoads ? [] : sl_wpLoads('unload');
    foreach ($packs as $c) {
        if ($c['closed'] || !$c['n']) continue;
        $left = $c['n'] - $c['done'];
        $row = ['layers', $c['code'] . ' · load check', $c['done'] ? $c['done'] . ' of ' . $c['n'] . ' loaded' : $pl($c['n'], 'parcel') . ' to load', $c['done'] ? 'Missing ' . $left : '', $c['done'] ? 'overdue' : '', $c['href']];
        if ($c['t'] === 'sea') $add($sea, ...$row); else $add($air, ...$row);
        if ($c['done'] && $left) $add($now, ...$row);
    }
    foreach ($lands as $c) {
        if ($c['closed'] || !$c['n']) continue;
        $counts = true;
        if ($c['late']) { $over++; $oldest = max($oldest, (int) floor((time() - strtotime($c['eta'])) / 86400)); }
        if ($c['eta'] === date('Y-m-d')) $due++;
        $row = [$c['t'] === 'sea' ? 'ship' : 'plane', $c['code'] . ' · unload', $c['done'] ? $c['done'] . ' of ' . $c['n'] . ' counted' : $pl($c['n'], 'parcel') . ' · ' . ($c['eta'] !== '' ? 'expected ' . sl_date($c['eta'], 'M j') : 'no arrival date'), $c['late'] ? 'Late' : $c['stL'], $c['late'] ? 'overdue' : $c['stC'], $c['href']];
        if ($c['t'] === 'sea') $add($sea, ...$row); else $add($air, ...$row);
        if ($c['late'] || $c['done'] || $c['eta'] === date('Y-m-d') || $c['st'] !== 3) $add($now, ...$row);
    }
    // pre-alerts
    if (!$desk && sl_wpMay(sl_route('PreAlerts'))) {
        $counts = true;
        $scope = sl_wpCustScope('customer_id');
        $p = sl_row("SELECT COUNT(*) AS n, SUM(estimated_date < CURDATE()) AS late, SUM(estimated_date = CURDATE()) AS today, MIN(CASE WHEN estimated_date > '2000-01-01' AND estimated_date < CURDATE() THEN estimated_date END) AS old FROM cdb_pre_alert WHERE is_package = 0$scope");
        if ($p && (int) $p->n) {
            $over += (int) $p->late; $due += (int) $p->today;
            if ($p->old) $oldest = max($oldest, (int) floor((time() - strtotime((string) $p->old)) / 86400));
            $shops = array_map(fn($r) => $r->provider_shop, sl_rows("SELECT provider_shop, COUNT(*) AS n FROM cdb_pre_alert WHERE is_package = 0 AND COALESCE(provider_shop,'') <> ''$scope GROUP BY provider_shop ORDER BY n DESC LIMIT 3"));
            $row = ['inbox', $pl($p->n, 'pre-alert') . ' to match', implode(', ', $shops) ?: 'Waiting for the parcels', (int) $p->late ? (int) $p->late . ' late' : ((int) $p->today ? (int) $p->today . ' today' : ''), (int) $p->late ? 'overdue' : 'pending', sl_route('PreAlerts')];
            $add($now, ...$row);
        }
    }
    // tasks given to this person on Staff & Branches
    if (sl_tableExists('cdb_staff_tasks') && sl_columnExists('cdb_staff_tasks', 'assignee_id')) {
        foreach (sl_rows("SELECT id, title, entity_ref, due_at FROM cdb_staff_tasks WHERE assignee_id = :u AND completed_at IS NULL AND status NOT IN ('done','cancelled','completed') ORDER BY due_at IS NULL, due_at LIMIT 6", [':u' => $uid]) as $t) {
            $counts = true; $day = $t->due_at ? substr((string) $t->due_at, 0, 10) : ''; $late = $day !== '' && strtotime((string) $t->due_at) < time(); $tod = $day === date('Y-m-d');
            if ($late) { $over++; $oldest = max($oldest, (int) floor((time() - strtotime((string) $t->due_at)) / 86400)); }
            elseif ($tod) $due++;
            $add($now, 'check', (string) $t->title, implode(' · ', array_filter([(string) $t->entity_ref, $t->due_at ? 'due ' . sl_date($t->due_at, 'M j, H:i') : 'no due date'])), $late ? 'Late' : ($tod ? 'Today' : ''), $late ? 'overdue' : 'pending', sl_route('Workspace'));
        }
    }
    // the role's own work (helpers/sl_role_home.php); a page already listed above is not repeated
    foreach (array_reverse($rh['work']) as $w) {
        $f = (string) strtok($w['href'], '?#');
        if (isset($hrefs[$f]) || (isset($hrefs['handover_ready.php']) && in_array($f, ['pickup_client.php', 'warehouse_pickups.php'], true)) || (isset($hrefs['exception.php']) && $f === 'cargo_exceptions.php') || (isset($hrefs['prealert_list.php']) && $f === 'package_intake.php')) continue;
        if (!sl_wpMay($w['href'])) continue;
        array_unshift($now, ['icon' => $w['icon'], 't' => $w['title'], 's' => $w['sub'], 'pill' => $w['pill'], 'cls' => $w['cls'], 'href' => $w['href']]);
    }
    usort($now, fn($a, $b) => ($b['cls'] === 'overdue') <=> ($a['cls'] === 'overdue'));
    // done today: this person's own work in the activity log
    $done = [];
    if (sl_tableExists('cdb_activity_log')) {
        foreach (sl_rows("SELECT summary, action_label, entity_label, created_at, outcome FROM cdb_activity_log WHERE user_id = :u AND created_at >= CURDATE() AND verb IN ('create','update','delete','print','approve','send') AND action NOT LIKE 'system.%' AND action NOT LIKE 'auth.%' AND action NOT LIKE 'protected.%' AND summary NOT LIKE 'Opened %' AND COALESCE(entity_type,'') <> 'document' AND summary <> '' AND outcome IN ('ok','success') ORDER BY id DESC LIMIT 25", [':u' => $uid]) as $r) {
            if (preg_match('/\([a-z0-9_.-]+\.php\)$/i', (string) $r->summary)) continue;
            $done[] = ['t' => mb_strimwidth((string) $r->summary, 0, 90, '…'), 's' => trim(sl_date($r->created_at, 'H:i') . ($r->action_label ? ' · ' . $r->action_label : ''))];
        }
    }
    $browse = [];
    if (sl_wpMay(sl_route('AirShipments'))) $browse[] = ['plane', 'All air shipments', sl_num((int) sl_scalar('SELECT COUNT(*) FROM cdb_add_order a WHERE a.is_deleted = 0 AND a.status_courier NOT IN (' . SL_WH_TERMINAL . ')' . sl_opsScope('a'))) . ' active', sl_route('AirShipments')];
    if (sl_wpSea() && sl_wpMay(sl_route('SeaPackages'))) $browse[] = ['ship', 'All sea packages', sl_num((int) sl_scalar('SELECT COUNT(*) FROM cdb_customers_packages a WHERE a.status_courier NOT IN (' . SL_WH_TERMINAL . ')' . sl_opsScope('a'))) . ' active', sl_route('SeaPackages')];
    if (!$browse) $browse[] = ['user', 'My workspace', 'Tasks, shifts and requests', sl_route('Workspace')];
    return ['key' => $rh['key'], 'label' => $rh['label'], 'scope' => $rh['scope'], 'counts' => $counts, 'over' => $over, 'due' => $due, 'oldest' => $oldest, 'kpis' => array_slice(array_values(array_filter($rh['kpis'], fn($k) => !in_array(trim((string) $k['value']), ['', '—', '-'], true))), 0, 2),
        'now' => $now, 'air' => $air, 'sea' => $sea, 'done' => $done, 'browse' => $browse, 'showAir' => sl_wpSee('air'), 'showSea' => sl_wpSee('sea')];
}

/* ------------------------------------------------------------------ custody trail */

/** Everybody who held one parcel, newest first, from tracking events, warehouse scans and the hand-out log. */
function sl_wpCustody(string $mod, int $id): ?array
{
    $p = sl_wpParcel($mod, $id);
    if (!$p) return null;
    $trk = $p->order_prefix . $p->order_no;
    $ev = [];
    $rider = (int) ($p->driver_id ?? 0) ? sl_userName(sl_usersById([(int) $p->driver_id])[(int) $p->driver_id] ?? null) : '';
    $cust = sl_userName(sl_usersById([(int) $p->sender_id])[(int) $p->sender_id] ?? null);
    foreach (sl_rows("SELECT t.*, s.mod_style, CONCAT(u.fname,' ',u.lname) AS who, o.name_off FROM cdb_courier_track t LEFT JOIN cdb_styles s ON s.id = t.status_courier LEFT JOIN cdb_users u ON u.id = t.user_id LEFT JOIN cdb_offices o ON o.id = t.office_id WHERE t.order_track = :t ORDER BY t.t_date, t.id LIMIT 80", [':t' => $trk]) as $t) {
        $st = (int) $t->status_courier;
        [$who, $kind, $icon] = match (true) {
            $st === 1 || $st === 14 => ['Shipper', 'before we had it', 'user'],
            $st === 3 => ['Carrier', $mod === 'sea' ? 'on the ship' : 'on the flight', $mod === 'sea' ? 'ship' : 'plane'],
            $st === 7 => [$rider !== '' ? $rider : 'Rider', 'rider', 'truck'],
            $st === 5 => [$t->name_off ?: 'Sorting', 'being sorted', 'route'],
            $st === 8 || $st === 15 => [$cust, 'customer', 'check'],
            in_array($st, [6, 32], true) => [$t->name_off ?: 'Counter', 'ready at the counter', 'key'],
            in_array($st, [2, 4], true) => [$t->name_off ?: 'Warehouse', 'warehouse', 'warehouse'],
            in_array($st, [28, 29], true) => ['Customs or hold', 'held', 'alert'],
            default => [$t->name_off ?: 'Swift Lane', mb_strtolower(sl_statusLabel($st)), 'box'],
        };
        $ev[] = ['at' => (string) $t->t_date, 'who' => $who, 'kind' => $kind, 'icon' => $icon, 'by' => trim((string) $t->who), 'note' => trim((string) $t->comments), 'st' => $st, 'src' => 't'];
    }
    if (sl_tableExists('cdb_warehouse_scans')) {
        foreach (sl_rows("SELECT s.*, CONCAT(u.fname,' ',u.lname) AS who FROM cdb_warehouse_scans s LEFT JOIN cdb_users u ON u.id = s.user_id WHERE s.module = :m AND s.order_id = :o AND s.action IN ('move','load','unload','unload_bad') ORDER BY s.id", [':m' => $mod, ':o' => $id]) as $s) {
            $code = trim((string) strtok((string) $s->note, '#'));
            [$who, $kind, $icon] = match ($s->action) { 'load' => ['In ' . $code, 'loaded', 'layers'], 'unload' => ['Out of ' . $code, 'counted in at the warehouse', 'download'], 'unload_bad' => ['Out of ' . $code, 'counted in, damaged', 'alert'], default => ['Bay ' . $s->bay, 'warehouse', 'warehouse'] };
            $ev[] = ['at' => (string) $s->created_at, 'who' => $who, 'kind' => $kind, 'icon' => $icon, 'by' => trim((string) $s->who), 'note' => '', 'st' => 0, 'src' => 's'];
        }
    }
    if (sl_tableExists('cdb_cargo_exceptions')) {
        foreach (sl_rows("SELECT * FROM cdb_cargo_exceptions WHERE type = 'handover' AND entity_ref = :t ORDER BY created_at", [':t' => $trk]) as $x) $ev[] = ['at' => (string) $x->created_at, 'who' => $x->handed_to ?: 'Not named', 'kind' => 'recorded hand-over', 'icon' => 'users', 'by' => (string) $x->handed_from, 'note' => (string) $x->title, 'st' => 0, 'src' => 'x'];
    }
    usort($ev, fn($a, $b) => strcmp($a['at'], $b['at']));
    // consecutive events with the same holder are one stay; the last bay or note wins
    $chain = [];
    foreach ($ev as $e) {
        $i = count($chain) - 1;
        if ($i >= 0 && $chain[$i]['who'] === $e['who'] && $chain[$i]['kind'] === $e['kind']) { $chain[$i]['n']++; if ($e['by'] !== '') $chain[$i]['by'] = $e['by']; continue; }
        $chain[] = $e + ['n' => 1];
    }
    $ho = sl_tableExists('cdb_warehouse_handovers') ? sl_row("SELECT h.*, CONCAT(u.fname,' ',u.lname) AS who FROM cdb_warehouse_handovers h LEFT JOIN cdb_users u ON u.id = h.handed_by WHERE h.module = :m AND h.order_id = :o ORDER BY h.id DESC", [':m' => $mod, ':o' => $id]) : null;
    return ['t' => $mod, 'oid' => $id, 'id' => $trk, 'st' => sl_statusLabel($p->status_courier), 'pc' => sl_statusClass($p->status_courier), 'over' => cdp_isHandedOver($p->status_courier), 'w' => sl_weight($p->total_weight), 'bay' => trim((string) ($p->warehouse_bay ?? '')),
        'chain' => array_reverse($chain), 'ho' => $ho, 'href' => sl_wpHref($mod, $id)];
}

/* ------------------------------------------------------------------ one exception */

/** Is the shipment, package or load of an exception inside the person's branch? */
function sl_wpExScope(object $e): bool
{
    $ctx = function_exists('cdp_getAgencyContext') ? cdp_getAgencyContext() : [];
    if (empty($ctx['is_restricted'])) return true;
    $r = sl_wpExTarget($e);
    return $r && sl_opsInScope($r['row']);
}

/** What the exception is about: [mod, kind parcel|load, id, row], or null for a flight, a waybill or an unknown number. */
function sl_wpExTarget(object $e): ?array
{
    $ref = (string) $e->entity_ref;
    if ($e->entity_type === 'consolidation') {
        foreach (['air', 'sea'] as $m) { $M = sl_conMode($m); if ($r = sl_row("SELECT * FROM {$M['head']} WHERE CONCAT(c_prefix, c_no) = :a OR c_no = :b", [':a' => $ref, ':b' => $ref])) return ['mod' => $m, 'kind' => 'load', 'id' => (int) $r->consolidate_id, 'row' => $r]; }
        return null;
    }
    foreach ($e->entity_type === 'package' ? ['sea'] : ($e->entity_type === 'shipment' ? ['air', 'sea'] : []) as $m) {
        $r = sl_row('SELECT * FROM ' . sl_wpTable($m) . ' WHERE (CONCAT(order_prefix, order_no) = :a OR order_no = :b)' . ($m === 'air' ? ' AND is_deleted = 0' : ''), [':a' => $ref, ':b' => $ref]);
        if ($r) return ['mod' => $m, 'kind' => 'parcel', 'id' => (int) $r->order_id, 'row' => $r];
    }
    return null;
}

function sl_wpException($user, int $id): ?array
{
    require_once __DIR__ . '/freight.php';
    if ($id < 1 || !sl_tableExists('cdb_cargo_exceptions')) return null;
    $e = sl_row("SELECT e.*, CONCAT(u.fname,' ',u.lname) AS owner, CONCAT(b.fname,' ',b.lname) AS maker, CONCAT(r.fname,' ',r.lname) AS fixer FROM cdb_cargo_exceptions e LEFT JOIN cdb_users u ON u.id = e.owner_id LEFT JOIN cdb_users b ON b.id = e.created_by LEFT JOIN cdb_users r ON r.id = e.resolved_by WHERE e.id = :id", [':id' => $id]);
    if (!$e || !sl_wpExScope($e)) return null;
    $t = sl_wpExTarget($e);
    $open = in_array($e->status, ['open', 'in_progress'], true);
    $secs = max(60, ($open ? time() : (strtotime((string) $e->resolved_at) ?: time())) - strtotime((string) $e->created_at));
    $held = $secs >= 172800 ? floor($secs / 86400) . ' days' : ($secs >= 86400 ? '1 d ' . floor(($secs - 86400) / 3600) . ' h' : ($secs >= 3600 ? floor($secs / 3600) . ' h ' . floor($secs % 3600 / 60) . ' m' : floor($secs / 60) . ' min'));
    // notes: "[Dec 21 14:40 Name] text" lines from the exception endpoint, plus what was written when it was opened
    $notes = []; $first = [];
    foreach (preg_split('/\r?\n/', (string) $e->notes) as $l) {
        if (trim($l) === '') continue;
        if (preg_match('/^\[([A-Z][a-z]{2} \d{1,2} \d{2}:\d{2}) (.*?)\] (.*)$/', $l, $m)) $notes[] = ['t' => $m[3], 's' => $m[1] . ($m[2] !== '' ? ' · ' . $m[2] : '')];
        else $first[] = $l;
    }
    $parcels = []; $load = null;
    if ($t && $t['kind'] === 'load') {
        $load = sl_wpLoad($t['mod'], $t['id']);
        foreach ($load['rows'] ?? [] as $r) $parcels[] = ['id' => $r['id'], 'sub' => implode(' · ', array_filter([$r['name'], $r['w']])), 'pill' => ucfirst(mb_strtolower($r['stL'])), 'cls' => sl_statusClass($r['st']), 'href' => $r['href']];
    } elseif ($t && ($p = sl_wpParcel($t['mod'], $t['id']))) {
        $parcels[] = ['id' => $p->order_prefix . $p->order_no, 'sub' => implode(' · ', array_filter([sl_userName(sl_usersById([(int) $p->sender_id])[(int) $p->sender_id] ?? null), sl_weight($p->total_weight)])), 'pill' => ucfirst(mb_strtolower(sl_statusLabel($p->status_courier))), 'cls' => sl_statusClass($p->status_courier), 'href' => sl_wpHref($t['mod'], $t['id'])];
    }
    $st = ['open' => ['Open', 'overdue'], 'in_progress' => ['In progress', 'onway'], 'resolved' => ['Resolved', 'delivered'], 'closed' => ['Closed', 'plain']][$e->status] ?? [ucfirst((string) $e->status), 'plain'];
    return ['e' => $e, 'id' => $id, 'type' => sl_frExTypes()[$e->type] ?? ucfirst((string) $e->type), 'open' => $open, 'held' => $held, 'st' => $st[0], 'pc' => $st[1], 'first' => implode(' ', $first), 'notes' => array_reverse($notes),
        'parcels' => $parcels, 'load' => $load, 'target' => $t ? ['mod' => $t['mod'], 'kind' => $t['kind'], 'id' => $t['id']] : null, 'photos' => array_values(array_filter((array) json_decode((string) $e->photos, true), 'is_string')),
        'track' => $t && $t['kind'] === 'parcel' ? array_slice(sl_trackHistory((string) $t['row']->order_prefix . $t['row']->order_no), 0, 3) : ($load ? array_slice(sl_trackHistory($load['code']), 0, 3) : []),
        'canManage' => $user->cdp_hasPermission('manage_freight'), 'staff' => $user->cdp_hasPermission('manage_freight') ? sl_frStaffOptions() : []];
}

/* ------------------------------------------------------------------ ready to hand over */

function sl_wpReady($user, string $show, string $q): array
{
    $d = sl_warehouseStats();
    $rows = $d['rows'];
    $sets = [
        'ready' => ['Ready', fn($r) => $r['cleared']], 'past' => ['Past ' . $d['wait'] . ' days', fn($r) => $r['dn'] > $d['wait']],
        'week' => ['7 to ' . $d['wait'] . ' days', fn($r) => $r['dn'] >= 7 && $r['dn'] <= $d['wait']], 'pay' => ['Not cleared', fn($r) => !$r['cleared']], 'bay' => ['No bay', fn($r) => $r['bay'] === '—'],
    ];
    if (!isset($sets[$show]) && $show !== 'rider') $show = 'ready';
    $n = []; foreach ($sets as $k => $s) $n[$k] = count(array_filter($rows, $s[1]));
    // parcels that already have a rider but are still here
    $rid = [];
    foreach (['air', 'sea'] as $m) {
        if (!sl_wpSee($m)) continue;
        foreach (sl_rows('SELECT a.order_id, a.driver_id FROM ' . sl_wpTable($m) . ' a WHERE a.driver_id > 0 AND a.status_courier IN (4,6,32)' . ($m === 'air' ? ' AND a.is_deleted = 0' : '') . sl_opsScope('a') . ' LIMIT 500') as $r) $rid[$m . ':' . (int) $r->order_id] = (int) $r->driver_id;
    }
    $riders = sl_usersById(array_values(array_unique($rid)));
    foreach ($rows as &$r) $r['rider'] = isset($rid[$r['module'] . ':' . $r['oid']]) ? sl_userName($riders[$rid[$r['module'] . ':' . $r['oid']]] ?? null) : '';
    unset($r);
    $n['rider'] = count(array_filter($rows, fn($r) => $r['rider'] !== ''));
    $hit = array_filter($rows, $show === 'rider' ? fn($r) => $r['rider'] !== '' : $sets[$show][1]);
    if ($q !== '') $hit = array_filter($hit, fn($r) => stripos($r['cust'] . ' ' . $r['locker'] . ' ' . $r['id'] . ' ' . $r['post'] . ' ' . $r['bay'], $q) !== false);
    $by = [];
    foreach ($hit as $r) {
        $k = $show === 'rider' ? $r['rider'] . '|' . $r['sender'] : (string) $r['sender'];
        $by[$k] = $by[$k] ?? ['cust' => $r['cust'], 'ini' => $r['ini'], 'sender' => $r['sender'], 'dn' => 0, 'rows' => [], 'rider' => $r['rider']];
        $by[$k]['dn'] = max($by[$k]['dn'], $r['dn']); $by[$k]['rows'][] = $r;
    }
    usort($by, fn($a, $b) => $b['dn'] <=> $a['dn']);
    return ['show' => $show, 'q' => $q, 'n' => $n, 'labels' => array_map(fn($s) => $s[0], $sets) + ['rider' => 'With a rider set'], 'wait' => $d['wait'], 'customers' => count(array_unique(array_column(array_filter($rows, fn($r) => $r['cleared']), 'sender'))), 'groups' => $by, 'hits' => count($hit), 'bays' => $d['bays'],
        'canMove' => $user->cdp_hasPermission(SL_WP_RECEIVE) && sl_wpOn('warehouse.php'), 'canHand' => sl_wpMay('warehouse_delivery.php') || sl_wpMay('pickup_client.php')];
}

/** Ready parcels and the bay names, with the same rules as the Warehouse page. */
function sl_warehouseStats(): array
{
    if (is_file(CDP_ROOT . '/helpers/pickup_aging.php')) require_once CDP_ROOT . '/helpers/pickup_aging.php';
    $rows = array_values(array_filter(sl_whRowsOut(sl_whReady('', [], 3000)), fn($r) => sl_wpSee($r['module'])));
    return ['rows' => $rows, 'wait' => defined('CDP_PA_READY_DAYS') ? (int) CDP_PA_READY_DAYS : 14, 'bays' => sl_wpBays()];
}

function sl_wpBays(): array
{
    if (!sl_columnExists('cdb_add_order', 'warehouse_bay')) return [];
    $prefix = (string) sl_slSetting('warehouse_bay_prefix', 'B-');
    $out = [];
    for ($i = 1, $n = min(400, max(1, (int) sl_slSetting('warehouse_bays', 50))); $i <= $n; $i++) $out[] = $prefix . str_pad((string) $i, 2, '0', STR_PAD_LEFT);
    return $out;
}

/* ------------------------------------------------------------------ printing */

/** Parcels by [mod => ids] for the print log: number, customer, weight. Branch scope applies. */
function sl_wpParcelNames(array $ids): array
{
    $out = [];
    foreach (['air', 'sea'] as $m) {
        $in = array_values(array_unique(array_filter(array_map('intval', $ids[$m] ?? []))));
        if (!$in || !sl_wpSee($m)) continue;
        $rows = sl_rows('SELECT a.order_id, a.order_prefix, a.order_no, a.sender_id, a.total_weight FROM ' . sl_wpTable($m) . ' a WHERE a.order_id IN (' . implode(',', $in) . ')' . sl_opsScope('a'));
        $us = sl_usersById(array_map(fn($r) => (int) $r->sender_id, $rows));
        foreach ($rows as $r) $out[$m . ':' . (int) $r->order_id] = ['id' => $r->order_prefix . $r->order_no, 'cust' => sl_userName($us[(int) $r->sender_id] ?? null), 'w' => sl_weight($r->total_weight)];
    }
    return $out;
}

/** The print log (labels and receipts opened for printing) and the parcels that never had a label. */
function sl_wpPrintJobs($user): array
{
    require_once __DIR__ . '/labels.php';
    $uid = (int) ($_SESSION['userid'] ?? 0);
    $all = $user->cdp_hasPermission('view_activity_logs');
    $jobs = []; $ids = ['air' => [], 'sea' => []];
    $lab = $user->cdp_hasPermission('print_label'); $rec = $user->cdp_hasPermission('print_package');
    $act = implode(',', array_filter([$lab ? "'label.print'" : '', $rec ? "'receipt.print'" : '']));
    if ($act !== '' && sl_tableExists('cdb_activity_log')) {
        foreach (sl_rows("SELECT action, entity_type, entity_id, summary, actor_name, user_id, created_at FROM cdb_activity_log WHERE action IN ($act) AND entity_type IN ('shipment','package') AND created_at >= CURDATE() - INTERVAL 30 DAY" . ($all ? '' : ' AND user_id = ' . $uid) . ' ORDER BY id DESC LIMIT 300') as $r) {
            $m = $r->entity_type === 'package' ? 'sea' : 'air'; $k = $m . ':' . (int) $r->entity_id . ':' . $r->action;
            if (isset($jobs[$k])) { $jobs[$k]['n']++; continue; }
            $small = strpos((string) $r->summary, '1 × 2') !== false;
            $jobs[$k] = ['m' => $m, 'oid' => (int) $r->entity_id, 'kind' => $r->action === 'receipt.print' ? 'Receipt' : ($small ? '1×2 in label' : '4×6 in label'), 'size' => $small ? '12' : '46', 'who' => (string) $r->actor_name, 'at' => $r->created_at, 'n' => 1];
            $ids[$m][] = (int) $r->entity_id;
        }
    }
    $names = sl_wpParcelNames($ids);
    $jobs = array_values(array_filter(array_map(fn($j) => isset($names[$j['m'] . ':' . $j['oid']]) ? $j + ['p' => $names[$j['m'] . ':' . $j['oid']]] : null, $jobs)));
    // registered in the last 14 days, still ours, and no label in the log
    $wait = [];
    if ($lab && sl_tableExists('cdb_activity_log')) {
        foreach (['air' => 'shipment', 'sea' => 'package'] as $m => $et) {
            if (!sl_wpSee($m)) continue;
            foreach (sl_rows('SELECT a.order_id, a.order_date FROM ' . sl_wpTable($m) . ' a WHERE a.order_date >= CURDATE() - INTERVAL 14 DAY AND a.status_courier NOT IN (' . SL_WH_TERMINAL . ')' . ($m === 'air' ? ' AND a.is_deleted = 0' : '') . sl_opsScope('a') . " AND NOT EXISTS (SELECT 1 FROM cdb_activity_log l WHERE l.entity_type = '$et' AND l.entity_id = CAST(a.order_id AS CHAR) AND l.action = 'label.print') ORDER BY a.order_id DESC LIMIT 60") as $r) $wait[] = ['m' => $m, 'oid' => (int) $r->order_id, 'at' => $r->order_date];
        }
        $wn = sl_wpParcelNames(['air' => array_column(array_filter($wait, fn($w) => $w['m'] === 'air'), 'oid'), 'sea' => array_column(array_filter($wait, fn($w) => $w['m'] === 'sea'), 'oid')]);
        $wait = array_values(array_filter(array_map(fn($w) => isset($wn[$w['m'] . ':' . $w['oid']]) ? $w + ['p' => $wn[$w['m'] . ':' . $w['oid']]] : null, $wait)));
        usort($wait, fn($a, $b) => strcmp((string) $b['at'], (string) $a['at']));
    }
    $pr = sl_printerOptions($uid);
    return ['jobs' => $jobs, 'wait' => $wait, 'all' => $all, 'canLabel' => $lab, 'canReceipt' => $rec, 'printer' => trim((string) ($pr['name'] ?? '')), 'from' => (string) ($pr['from'] ?? 'default'),
        'big' => sl_printerPage($pr, 'big')['label'], 'small' => sl_printerPage($pr, 'small')['label']];
}

/** Parcels to choose from on Print many. */
function sl_wpPrintPick(array $in, int $max = 100): array
{
    $st = (int) ($in['status_courier'] ?? 0); $dates = is_string($in['dates'] ?? null) ? $in['dates'] : '7'; $pay = is_string($in['pay'] ?? null) ? $in['pay'] : '';
    if (!in_array($dates, ['0', '1', '7', '30', 'all'], true)) $dates = '7';
    if (!in_array($pay, ['', 'paid', 'due'], true)) $pay = '';
    $q = mb_substr(trim(is_string($in['search'] ?? null) ? $in['search'] : ''), 0, 80);
    $out = []; $total = 0;
    $w = $st > 0 ? ' AND a.status_courier = ' . $st : '';
    if ($dates === '0') $w .= ' AND a.order_date >= CURDATE()';
    elseif ($dates === '1') $w .= ' AND a.order_date >= CURDATE() - INTERVAL 1 DAY AND a.order_date < CURDATE()';
    elseif ($dates !== 'all') $w .= ' AND a.order_date >= CURDATE() - INTERVAL ' . (int) $dates . ' DAY';
    if ($pay === 'paid') $w .= ' AND a.status_invoice IN (1,19)';
    elseif ($pay === 'due') $w .= ' AND a.status_invoice NOT IN (1,19)';
    $b = [];
    if ($q !== '') { $w .= " AND (CONCAT(a.order_prefix, a.order_no) LIKE :a OR a.tracking_purchase LIKE :b OR a.sender_id IN (SELECT id FROM cdb_users WHERE CONCAT(fname,' ',lname) LIKE :c OR locker LIKE :d))"; $b = [':a' => "%$q%", ':b' => "%$q%", ':c' => "%$q%", ':d' => "%$q%"]; }
    foreach (['air' => 'shipment', 'sea' => 'package'] as $m => $et) {
        if (!sl_wpSee($m)) continue;
        $from = ' FROM ' . sl_wpTable($m) . ' a WHERE ' . ($m === 'air' ? 'a.is_deleted = 0' : '1') . sl_opsScope('a') . ($m === 'air' ? str_replace('a.tracking_purchase LIKE :b', '(a.tracking_purchase LIKE :b OR ' . sl_shipmentCarrierLikeSql('a', 'b') . ')', $w) : $w);
        $total += (int) sl_scalar('SELECT COUNT(*)' . $from, $b);
        foreach (sl_rows("SELECT a.order_id, a.order_prefix, a.order_no, a.sender_id, a.total_weight, a.order_date, a.status_courier, (SELECT COALESCE(SUM(i.order_item_quantity),0) FROM " . ($m === 'sea' ? 'cdb_customers_packages_detail' : 'cdb_add_order_item') . " i WHERE i.order_id = a.order_id) AS pcs, (SELECT MAX(l.created_at) FROM cdb_activity_log l WHERE l.entity_type = '$et' AND l.entity_id = CAST(a.order_id AS CHAR) AND l.action = 'label.print') AS printed" . $from . ' ORDER BY a.order_date DESC, a.order_id DESC LIMIT ' . $max, $b) as $r) $out[] = $r;
        foreach ($out as $r) $r->m = $r->m ?? $m;
    }
    usort($out, fn($a, $b) => strcmp((string) $b->order_date, (string) $a->order_date));
    $out = array_slice($out, 0, $max);
    $us = sl_usersById(array_map(fn($r) => (int) $r->sender_id, $out));
    $rows = array_map(fn($r) => ['key' => ($r->m === 'sea' ? 'p' : 'a') . (int) $r->order_id, 'id' => $r->order_prefix . $r->order_no, 'cust' => sl_userName($us[(int) $r->sender_id] ?? null), 'w' => sl_weight($r->total_weight), 'pcs' => (int) $r->pcs, 'printed' => $r->printed ? sl_date($r->printed, date('Y-m-d') === substr((string) $r->printed, 0, 10) ? 'H:i' : 'M j') : '', 'sea' => $r->m === 'sea'], $out);
    return ['rows' => $rows, 'total' => $total, 'max' => $max, 'st' => $st, 'dates' => $dates, 'pay' => $pay, 'q' => $q, 'statuses' => array_values(array_filter(array_map(fn($s) => ['id' => (int) $s->id, 'l' => ucfirst(mb_strtolower(str_replace('_', ' ', (string) $s->mod_style)))], sl_statusMap()), fn($s) => !in_array($s['id'], [17, 18, 19], true)))];
}
