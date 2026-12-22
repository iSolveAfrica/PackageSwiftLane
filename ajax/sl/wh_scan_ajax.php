<?php
/**
 * Scanner of the warehouse phone screens (scan.php, load_check.php, unload.php, package_intake.php check step).
 *   op=find      code=                         what a label is, and what this person may do with it (reads only)
 *   op=load      t=air|sea id= code=           the parcel goes into the consolidation (it must be on its list)
 *   op=unload    t= id= code=                  the parcel is counted in
 *   op=damage    t= id= order= on=1|0          a counted parcel is damaged (or not)
 *   op=undo      t= id= order= what=load|unload  take one scan back
 *   op=close | reopen  t= id= what=load|unload   the check is finished / open again. Unload with receive=1 puts the counted
 *                parcels in the warehouse (same rule as warehouse_ajax.php op=receive); ex=1 opens exceptions for missing
 *                and damaged parcels (manage_freight)
 *   op=same      customer=                     other parcels of one customer expected or received today (reads only)
 * No operation here writes to a customer.
 */
require_once __DIR__ . '/../../loader.php';
require_once __DIR__ . '/../../helpers/ajax_guard.php';
require_once __DIR__ . '/../../helpers/sl_view.php';
require_once __DIR__ . '/../../helpers/activity_log.php';
require_once __DIR__ . '/../../helpers/querys.php';
$user = new User; $core = new Core;
require_login();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') sl_json(['success' => false, 'message' => 'POST required'], 405);
if (sl_userIs('client') || sl_userIs('driver')) sl_json(['success' => false, 'message' => 'Not allowed'], 403);
$user->cdp_getUserPermissions();
$userData = $user->cdp_getUserData();
require_once CDP_ROOT . '/views/sl/data/wh_phone.php';
$op = (is_string($_POST['op'] ?? null) ? $_POST['op'] : '');
$uid = (int) $_SESSION['userid'];

if ($op === 'find') {
    if (!sl_wpSee('air') && !sl_wpSee('sea')) sl_json(['success' => false, 'message' => 'You do not have access to parcels'], 403);
    sl_json(sl_wpFind((is_string($_POST['code'] ?? null) ? $_POST['code'] : '')));
}

if ($op === 'same') {
    require_permission(['package_intake', 'add_package']);
    $cid = (int) ($_POST['customer'] ?? 0);
    $c = sl_row('SELECT id FROM cdb_users WHERE id = :id AND userlevel = 1' . sl_wpCustScope('id'), [':id' => $cid]);
    // what the pre-alert said (it has no weight or piece count) and how many of today's pre-alerts are in
    $pa = (int) ($_POST['prealert'] ?? 0) ? sl_row('SELECT tracking, provider_shop, purchase_price, package_description, estimated_date FROM cdb_pre_alert WHERE pre_alert_id = :i' . sl_wpCustScope('customer_id'), [':i' => (int) $_POST['prealert']]) : null;
    $exp = $pa ? ['shop' => (string) $pa->provider_shop, 'value' => (float) $pa->purchase_price, 'what' => mb_strimwidth((string) $pa->package_description, 0, 90, '…'), 'track' => (string) $pa->tracking] : null;
    $day = sl_row('SELECT COUNT(*) n, SUM(is_package <> 0) d FROM cdb_pre_alert WHERE estimated_date = CURDATE()' . sl_wpCustScope('customer_id'));
    $day = ['n' => (int) $day->n, 'done' => (int) $day->d];
    if (!$c) sl_json(['success' => true, 'rows' => [], 'expected' => $exp, 'day' => $day]);
    $rows = [];
    foreach (sl_rows('SELECT a.order_id, a.order_prefix, a.order_no, a.total_weight FROM cdb_customers_packages a WHERE a.sender_id = :c AND a.order_date >= CURDATE()' . sl_opsScope('a') . ' ORDER BY a.order_id DESC LIMIT 5', [':c' => $cid]) as $r) $rows[] = ['t' => $r->order_prefix . $r->order_no, 's' => sl_weight($r->total_weight), 'in' => true];
    foreach (sl_rows('SELECT tracking, provider_shop FROM cdb_pre_alert WHERE customer_id = :c AND is_package = 0 ORDER BY estimated_date LIMIT 8', [':c' => $cid]) as $r) $rows[] = ['t' => (string) $r->tracking, 's' => trim(($r->provider_shop ?: 'Pre-alert') . ' · not in yet'), 'in' => false];
    sl_json(['success' => true, 'rows' => $rows, 'expected' => $exp, 'day' => $day]);
}

if (!in_array($op, ['load', 'unload', 'damage', 'undo', 'close', 'reopen'], true)) sl_json(['success' => false, 'message' => 'Unknown operation'], 422);
if (CDP_APP_MODE_DEMO === true) sl_json(['success' => false, 'message' => 'Demo mode: changes are disabled'], 403);
$t = ($_POST['t'] ?? '') === 'sea' ? 'sea' : 'air';
// One write at a time per consolidation: two phones that press Finish together must not both put the parcels in the warehouse.
// The connection is kept open between requests, so the lock is freed by hand at the end.
$lock = new Conexion;
$lock->cdp_query('SELECT GET_LOCK(:l, 10) AS ok');
$lock->bind(':l', 'sl_wh_scan_' . $t . '_' . (int) ($_POST['id'] ?? 0));
if ((int) ($lock->cdp_registro()->ok ?? 0) !== 1) sl_json(['success' => false, 'message' => 'Somebody else is saving this consolidation. Try again.'], 409);
register_shutdown_function(function () use ($lock, $t) { $lock->cdp_query('SELECT RELEASE_LOCK(:l)'); $lock->bind(':l', 'sl_wh_scan_' . $t . '_' . (int) ($_POST['id'] ?? 0)); $lock->cdp_execute(); });
$L = sl_wpLoad($t, (int) ($_POST['id'] ?? 0));
if (!$L) sl_json(['success' => false, 'message' => 'Consolidation not found'], 404);
if ($L['over']) sl_json(['success' => false, 'message' => $L['code'] . ' is ' . mb_strtolower($L['stL']) . ': nothing more to scan.'], 409);
if (!$L['canScan']) sl_json(['success' => false, 'message' => 'You may look at this consolidation, not scan into it.'], 403);

$db = new Conexion;
$put = function (int $oid, string $trk, string $action) use ($db, $t, $L, $uid): bool {
    $db->cdp_query('INSERT INTO cdb_warehouse_scans (module, order_id, tracking, action, bay, note, user_id, created_at) VALUES (:m, :o, :t, :a, NULL, :n, :u, :now)'); // the same clock as cdb_courier_track, so the custody trail stays in order
    foreach ([':m' => $t, ':o' => $oid, ':t' => $trk, ':a' => $action, ':n' => $L['ref'], ':u' => $uid, ':now' => date('Y-m-d H:i:s')] as $k => $v) $db->bind($k, $v);
    return (bool) $db->cdp_execute();
};
$log = function (string $action, string $label, string $summary, int $oid = 0, string $trk = '') use ($t, $L): void {
    cdp_activityLog(['module' => 'warehouse', 'action' => $action, 'action_label' => $label, 'verb' => 'update', 'outcome' => 'ok', 'summary' => $summary, 'entity_type' => $oid ? ($t === 'sea' ? 'package' : 'shipment') : $L['M']['module'], 'entity_id' => $oid ?: $L['cid'], 'entity_label' => $oid ? $trk : $L['code']]);
};
$state = function (string $what) use ($t, $L): array {
    $x = sl_wpLoad($t, $L['cid']);
    $done = $what === 'load' ? $x['loaded'] : $x['in'];
    return ['done' => $done, 'n' => $x['n'], 'pct' => $x['n'] ? (int) round($done / $x['n'] * 100) : 0];
};
$what = in_array($op, ['load', 'unload'], true) ? $op : (($_POST['what'] ?? '') === 'load' ? 'load' : 'unload');
if ($op === 'damage') $what = 'unload';
if ($op !== 'reopen' && $L['scans']['closed'][$what]) sl_json(['success' => false, 'message' => 'This ' . ($what === 'load' ? 'load check' : 'unload') . ' is finished. Open it again to change it.'], 409);

switch ($op) {
    case 'load':
    case 'unload':
        $code = sl_wpCode((is_string($_POST['code'] ?? null) ? $_POST['code'] : ''));
        if ($code === '') sl_json(['success' => false, 'message' => 'Scan a label or type a number'], 422);
        $hit = null; $flat = strtoupper(preg_replace('/\s+/', '', $code));
        foreach ($L['rows'] as $r) if (strcasecmp($r['id'], $code) === 0 || ($r['post'] !== '' && strtoupper(preg_replace('/\s+/', '', $r['post'])) === $flat)) { $hit = $r; break; }
        $others = $hit ? [] : sl_wpMatch($code);
        foreach ($others as [$m, $oid]) if ($m === $t && isset($L['rows'][$oid])) { $hit = $L['rows'][$oid]; break; }
        if (!$hit) {
            if (!$others) sl_json(['success' => false, 'kind' => 'unknown', 'message' => 'No parcel has the label ' . $code], 404);
            [$m, $oid] = $others[0];
            $p = sl_wpParcel($m, $oid);
            $trk = $p ? $p->order_prefix . $p->order_no : $code;
            if ($m !== $t) $msg = $trk . ($m === 'air' ? ' is an air shipment. This load is sea only.' : ' is a sea package. This load is air only.');
            else { $in = sl_wpLoadOf($m, $oid); $msg = $trk . ' is not on the list of ' . $L['code'] . ($in && $in['id'] !== $L['cid'] ? '. It belongs to ' . $in['code'] . '.' : '.'); }
            sl_json(['success' => false, 'kind' => 'other', 'message' => $msg], 409);
        }
        if ($op === 'load' && $hit['no'] !== '') sl_json(['success' => false, 'kind' => 'refused', 'order' => $hit['oid'], 'message' => $hit['id'] . ' cannot go. ' . $hit['no']], 409);
        if ($hit[$op]) sl_json(['success' => true, 'again' => true, 'order' => $hit['oid'], 'message' => $hit['id'] . ' was already ' . ($op === 'load' ? 'loaded' : 'counted') . ' ' . sl_ago($hit[$op]['at'])] + $state($op));
        if (!$put($hit['oid'], $hit['id'], $op)) sl_json(['success' => false, 'message' => 'Not saved. Scan it again.'], 500);
        $log($op, $op === 'load' ? 'Loaded parcel' : 'Counted parcel in', $hit['id'] . ($op === 'load' ? ' loaded into ' : ' counted in from ') . $L['code'], $hit['oid'], $hit['id']);
        sl_json(['success' => true, 'order' => $hit['oid'], 'message' => $hit['id'] . ' · ' . $hit['name']] + $state($op));

    case 'damage':
        $r = $L['rows'][(int) ($_POST['order'] ?? 0)] ?? null;
        if (!$r || !$r['unload']) sl_json(['success' => false, 'message' => 'Count the parcel in first'], 409);
        $on = !empty($_POST['on']);
        if (!$put($r['oid'], $r['id'], $on ? 'unload_bad' : 'unload')) sl_json(['success' => false, 'message' => 'Not saved. Try again.'], 500);
        $log('unload_damage', $on ? 'Marked damaged' : 'Damage mark removed', $r['id'] . ($on ? ' came out damaged from ' : ' is not damaged, from ') . $L['code'], $r['oid'], $r['id']);
        sl_json(['success' => true, 'message' => $r['id'] . ($on ? ' marked damaged' : ' marked fine')]);

    case 'undo':
        $r = $L['rows'][(int) ($_POST['order'] ?? 0)] ?? null;
        if (!$r || !$r[$what]) sl_json(['success' => false, 'message' => 'That parcel has no scan to take back'], 409);
        $db->cdp_query("DELETE FROM cdb_warehouse_scans WHERE module = :m AND order_id = :o AND note = :n AND action IN (" . ($what === 'load' ? "'load'" : "'unload','unload_bad'") . ')');
        $db->bind(':m', $t); $db->bind(':o', $r['oid']); $db->bind(':n', $L['ref']);
        if (!$db->cdp_execute()) sl_json(['success' => false, 'message' => 'Not saved. Try again.'], 500);
        $log($what . '_undo', 'Scan taken back', $r['id'] . ' taken back from the ' . ($what === 'load' ? 'load check' : 'unload') . ' of ' . $L['code'], $r['oid'], $r['id']);
        sl_json(['success' => true, 'message' => $r['id'] . ' is waiting again']);

    case 'reopen':
        if (!$L['scans']['closed'][$what]) sl_json(['success' => true, 'message' => 'It is already open']);
        if (!$put(0, $L['code'], $what . '_open')) sl_json(['success' => false, 'message' => 'Not saved. Try again.'], 500);
        $log($what . '_reopen', 'Check opened again', ($what === 'load' ? 'Load check' : 'Unload') . ' of ' . $L['code'] . ' opened again');
        sl_json(['success' => true, 'message' => 'Open again']);

    case 'close':
        $rows = array_filter($L['rows'], fn($r) => $what === 'unload' || $r['no'] === '');
        $got = array_filter($rows, fn($r) => (bool) $r[$what]);
        $miss = array_filter($rows, fn($r) => !$r[$what]);
        if (!$got) sl_json(['success' => false, 'message' => 'Nothing is scanned yet'], 409);
        if (!$put(0, $L['code'], $what . '_close')) sl_json(['success' => false, 'message' => 'Not saved. Try again.'], 500);
        $moved = 0; $opened = 0;
        if ($what === 'unload' && !empty($_POST['receive']) && $L['canReceive'] && $L['stage'] >= 3) {
            foreach ($got as $r) {
                if (!in_array($r['st'], [1, 2, 3, 5], true)) continue;
                $p = sl_wpParcel($t, $r['oid']);
                if (!$p) continue;
                $db->cdp_query('UPDATE ' . sl_wpTable($t) . ' SET status_courier = 4 WHERE order_id = :id'); $db->bind(':id', $r['oid']);
                if (!$db->cdp_execute()) continue;
                cdp_insertCourierShipmentTrack(['user_id' => $uid, 'order_id' => $r['oid'], 'order_track' => $r['id'], 't_date' => date('Y-m-d H:i:s'), 'status_courier' => 4, 'comments' => 'Received at the warehouse · unloaded from ' . $L['code'], 'office' => (int) ($p->origin_off ?? 0)]);
                $moved++;
            }
        }
        if (!empty($_POST['ex']) && $L['canEx']) {
            $add = function (string $type, string $etype, string $ref, string $title, string $notes, ?int $cust) use ($db, $uid): int {
                if (sl_scalar("SELECT id FROM cdb_cargo_exceptions WHERE type = :t AND entity_ref = :r AND status IN ('open','in_progress')", [':t' => $type, ':r' => $ref], 0)) return 0;
                $db->cdp_query("INSERT INTO cdb_cargo_exceptions (type, entity_type, entity_ref, title, severity, status, owner_id, customer_id, notify_customer, notes, created_by, created_at) VALUES (:t, :et, :r, :ti, 'medium', 'open', :o, :c, 0, :n, :by, NOW())");
                foreach ([':t' => $type, ':et' => $etype, ':r' => $ref, ':ti' => mb_substr($title, 0, 190), ':o' => $uid, ':c' => $cust, ':n' => mb_substr($notes, 0, 4000), ':by' => $uid] as $k => $v) $db->bind($k, $v);
                return $db->cdp_execute() ? (int) $db->dbh->lastInsertId() : 0;
            };
            if ($miss) $opened += (int) (bool) $add('missing', 'consolidation', $L['code'], count($miss) . ' parcel' . (count($miss) === 1 ? '' : 's') . ($what === 'load' ? ' missing at loading' : ' missing at unloading'), 'Not scanned: ' . implode(', ', array_column($miss, 'id')), null);
            foreach ($got as $r) if ($what === 'unload' && $r['unload']['bad']) $opened += (int) (bool) $add('damaged', $t === 'sea' ? 'package' : 'shipment', $r['id'], 'Damaged when unloaded from ' . $L['code'], '', (int) (sl_wpParcel($t, $r['oid'])->sender_id ?? 0) ?: null);
        }
        $msg = $L['code'] . ($what === 'load' ? ' load check finished with ' : ' unload finished with ') . count($got) . ' of ' . count($rows);
        $log($what . '_close', $what === 'load' ? 'Load check finished' : 'Unload finished', $msg . ($moved ? ', ' . $moved . ' put in the warehouse' : '') . ($opened ? ', ' . $opened . ' exceptions opened' : ''));
        sl_json(['success' => true, 'message' => $msg . ($moved ? ' · ' . $moved . ' now in the warehouse' : '') . ($opened ? ' · ' . $opened . ' exception' . ($opened === 1 ? '' : 's') . ' opened' : '')]);
}
