<?php
/**
 * Rider app: hold, stop problem, return to hub, sent and not sent, collect at hub, location sharing and proof.
 * Everything is read for the signed-in rider only: stops come from ro_data() and ro_stop(), which list the rider's
 * own work, so a key of somebody else's job never matches. No screen here writes; the forms post to the existing
 * ajax/sl/delivery_ajax.php, rider_ajax.php, rider_ops_ajax.php and rider_position.php.
 */
require_once CDP_ROOT . '/views/sl/data/rider_ops.php';
require_once CDP_ROOT . '/views/sl/data/rider_money.php';
require_once CDP_ROOT . '/helpers/route_planner.php';

/** The rider_* addresses of this file. */
function rk_url(string $page, string $key = ''): string
{
    return 'rider_' . $page . '.php' . ($key !== '' ? '?id=' . rawurlencode($key) : '');
}

/** The existing page of a stop key, for computers. */
function rk_jobUrl(string $key): string
{
    if (!preg_match('/^([od])([0-9]{1,12})$/', $key, $m)) return sl_route('RiderQueue');
    return $m[1] === 'd' ? sl_route('DeliveryJob', ['id' => (int) $m[2]]) : sl_route('RiderHome', ['job' => (int) $m[2]]);
}

function rk_base($user, $core): array
{
    $d = ro_data($user, $core);
    $d['contacts'] = $d['isRider'] ? sl_rmDispatchContacts($core) : [];
    return $d;
}

/** "0244 555 123" as "0244 ••• 123": enough to recognise, not to copy. */
function rk_mask(string $phone): string
{
    $p = preg_replace('/[^0-9+]/', '', $phone);
    return strlen($p) < 7 ? '' : substr($p, 0, -7) . ' ••• ' . substr($p, -4);
}

/** Declared weight and cleared flag of parcels, keyed "air:12". Call it with the rider's own parcels only. */
function rk_facts(array $parcels): array
{
    $ids = ['air' => [], 'sea' => []];
    foreach ($parcels as $p) if (isset($ids[$p['module'] ?? ''])) $ids[$p['module']][] = (int) $p['id'];
    $out = [];
    foreach (['air' => 'cdb_add_order', 'sea' => 'cdb_customers_packages'] as $m => $table) {
        if (!$ids[$m] || !sl_tableExists($table)) continue;
        $cl = $m === 'air' ? ', o.fs_cleared_for_delivery AS cleared, o.fs_cleared_at AS cleared_at' : ', 1 AS cleared, NULL AS cleared_at';
        foreach (sl_rows("SELECT o.order_id, o.total_weight$cl FROM $table o WHERE o.order_id IN (" . implode(',', array_unique($ids[$m])) . ')') as $r) {
            $out[$m . ':' . (int) $r->order_id] = ['w' => (float) $r->total_weight > 0 ? round((float) $r->total_weight, 1) . ' ' . ro_unit() : '', 'cleared' => $r->cleared, 'cleared_at' => (string) $r->cleared_at];
        }
    }
    return $out;
}

/** Parcels of one of the rider's door deliveries that Accounts has not cleared: the rule DeliveryService::cleared() enforces. */
function rk_heldParcels(array $stop): array
{
    if ($stop['src'] !== 'request' || !in_array($stop['state'], ['new', 'active', 'failed'], true)) return [];
    require_once CDP_ROOT . '/helpers/finance_switch.php';
    $facts = rk_facts($stop['parcels']);
    return array_values(array_filter($stop['parcels'], fn($p) => $p['module'] === 'air' && !cdp_fsIsCleared($facts['air:' . $p['id']]['cleared'] ?? 0)));
}

/* ---------- hold ---------- */

function rk_holdData($user, $core): array
{
    $d = rk_base($user, $core);
    if (!$d['isRider']) return $d;
    $key = (is_string($_GET['id'] ?? null) ? $_GET['id'] : '');
    $d['stop'] = ro_stop($d, $key);
    $d['asked'] = $key !== '';
    $d['held'] = $d['stop'] ? rk_heldParcels($d['stop']) : [];
    $d['facts'] = $d['stop'] ? rk_facts($d['stop']['parcels']) : [];
    $d['clearedAt'] = '';
    foreach ($d['facts'] as $f) if ($f['cleared_at'] > $d['clearedAt']) $d['clearedAt'] = $f['cleared_at'];
    $d['others'] = [];
    foreach ($d['open'] as $s) {
        if ($d['stop'] && $s['key'] === $d['stop']['key']) continue;
        $h = rk_heldParcels($s);
        if ($h) $d['others'][] = [$s, count($h)];
    }
    return $d;
}

/* ---------- stop problem ---------- */

/** What a rider can report. The words become the note of the existing failed-attempt action. */
const RK_ISSUES = [
    'ref' => ['Refused', 'Why did they refuse?', ['Not what they ordered', 'They will not pay the delivery fee', 'They do not want it any more', 'They say it is not theirs', 'Another reason'], 'In their words'],
    'dam' => ['Damaged', 'What is damaged?', ['Box crushed, item looks fine', 'Box torn or open', 'Parcel is wet', 'Item inside is broken', 'Something else'], 'What you see'],
    'no' => ['No answer', 'What did you try?', ['Called and knocked, nobody answered', 'Phone is off or unreachable', 'They asked for another day'], 'Anything else'],
    'adr' => ['Wrong address', '', [], 'Where are you now?'],
];

function rk_issueData($user, $core): array
{
    $d = rk_base($user, $core);
    if (!$d['isRider']) return $d;
    $d['stop'] = ro_stop($d, (is_string($_GET['id'] ?? null) ? $_GET['id'] : ''));
    // A door delivery takes a report only while it is on the way; an assigned shipment or pickup while it is open.
    $can = fn($s) => $s['src'] === 'request' ? $s['state'] === 'active' : in_array($s['state'], ['active', 'new'], true);
    $d['can'] = $d['stop'] && $can($d['stop']);
    $d['pick'] = array_values(array_filter($d['open'], $can));
    $d['planned'] = $d['stop'] && $d['stop']['src'] === 'request' && rp_val("SELECT s.id FROM cdb_rp_stops s JOIN cdb_rp_routes r ON r.id = s.route_id WHERE s.request_id = ? AND r.driver_id = ? AND s.status <> 'removed' LIMIT 1", [$d['stop']['id'], $d['id']]) !== null;
    return $d;
}

/* ---------- return to hub ---------- */

function rk_returnData($user, $core): array
{
    $d = rk_base($user, $core);
    if (!$d['isRider']) return $d;
    $back = [];
    $all = [];
    foreach ($d['failed'] as $s) {
        $why = ''; $at = '';
        if ($s['src'] === 'request') {
            $e = sl_row("SELECT note, created_at FROM cdb_delivery_events WHERE request_id = :i AND state = 'failed' ORDER BY id DESC LIMIT 1", [':i' => $s['id']]);
            $why = trim((string) ($e->note ?? '')); $at = (string) ($e->created_at ?? '');
        } elseif ($s['pickup']) {
            continue; // nothing was collected
        }
        $back[] = ['s' => $s, 'why' => $why ?: $s['st'], 'at' => $at];
    }
    // An assigned shipment keeps its status after a failed attempt: the attempt is a tracking note of today.
    foreach ($d['active'] as $s) {
        if ($s['src'] !== 'order' || $s['pickup']) continue;
        $e = sl_row("SELECT comments, t_date FROM cdb_courier_track WHERE order_id = :i AND user_id = :u AND comments LIKE 'Failed attempt:%' AND t_date >= CURDATE() ORDER BY id DESC LIMIT 1", [':i' => $s['id'], ':u' => $d['id']]);
        if ($e) $back[] = ['s' => $s, 'why' => trim(substr((string) $e->comments, 15)), 'at' => (string) $e->t_date];
    }
    foreach ($back as $b) $all = array_merge($all, $b['s']['parcels']);
    $d['facts'] = rk_facts($all);
    $d['back'] = $back;
    $d['nBack'] = array_sum(array_map(fn($b) => max(count($b['s']['parcels']), $b['s']['n']), $back));
    // The hub is where the delivery was priced from; without one, the start place of the route planner.
    $hub = null;
    foreach ($back as $b) {
        if ($b['s']['src'] !== 'request') continue;
        $o = json_decode((string) sl_scalar('SELECT origin_json FROM cdb_delivery_requests WHERE id = :i AND driver_id = :u', [':i' => $b['s']['id'], ':u' => $d['id']]), true) ?: [];
        if (trim((string) ($o['address'] ?? '')) !== '') { $hub = ['name' => (string) $o['address'], 'q' => is_numeric($o['lat'] ?? null) && is_numeric($o['lng'] ?? null) ? $o['lat'] . ',' . $o['lng'] : (string) $o['address']]; break; }
    }
    if (!$hub) { $p = rp_startPlace(); $hub = ['name' => (string) $p['label'], 'q' => $p['lat'] . ',' . $p['lng']]; }
    $hub['nav'] = 'https://www.google.com/maps/dir/?' . http_build_query(['api' => 1, 'destination' => $hub['q'], 'travelmode' => 'driving']);
    $d['hub'] = $hub;
    return $d;
}

/* ---------- sent and not sent ---------- */

function rk_syncData($user, $core): array
{
    $d = rk_base($user, $core);
    if (!$d['isRider']) return $d;
    $d['wait'] = array_values(array_filter($d['active'], fn($s) => !$s['pickup']));
    $d['doneNew'] = array_reverse($d['done']);
    $d['reported'] = array_values(array_filter($d['failed'], fn($s) => $s['src'] === 'request' && sl_scalar("SELECT COUNT(*) FROM cdb_delivery_events WHERE request_id = :i AND state = 'failed' AND created_at >= CURDATE()", [':i' => $s['id']])));
    return $d;
}

/* ---------- collect at hub ---------- */

function rk_collectData($user, $core): array
{
    $d = rk_base($user, $core);
    if (!$d['isRider']) return $d;
    $key = (is_string($_GET['id'] ?? null) ? $_GET['id'] : '');
    $new = array_values(array_filter($d['new'], fn($s) => !$s['pickup'] && $s['parcels'] && ($key === '' || $s['key'] === $key)));
    $all = [];
    foreach ($new as $s) $all = array_merge($all, $s['parcels']);
    $d['facts'] = rk_facts($all);
    $d['take'] = array_map(fn($s) => $s + ['held' => count(rk_heldParcels($s))], $new);
    $d['nTake'] = count($all);
    $d['nTicked'] = count(array_filter($all, fn($p) => $p['scanned']));
    $d['from'] = '';
    foreach ($new as $s) if ($s['from'] !== '') { $d['from'] = $s['from']; break; }
    $me = ro_me();
    $d['vehicle'] = trim((string) ($me->enrollment ?? '')) ?: ucfirst((string) ($me->vehicle_type ?? ''));
    $d['withMe'] = array_values(array_filter($d['active'], fn($s) => !$s['pickup']));
    $d['scanReady'] = sl_tableExists('cdb_rider_scans');
    $d['route'] = rp_one("SELECT id, status FROM cdb_rp_routes WHERE driver_id = ? AND route_date = ? AND status IN ('planned','loading') ORDER BY id DESC", [$d['id'], date('Y-m-d')]);
    return $d;
}

/* ---------- location sharing ---------- */

const RK_KEEP_DAYS = 14; // rp_recordPing() purges older points: rp_purgePings(14)

function rk_privacyData($user, $core): array
{
    $d = rk_base($user, $core);
    if (!$d['isRider']) return $d;
    $id = $d['id'];
    $d['route'] = rp_one("SELECT id, status, started_at FROM cdb_rp_routes WHERE driver_id = ? AND route_date = ? AND status IN ('loading','onroute') ORDER BY FIELD(status,'onroute','loading'), id DESC", [$id, date('Y-m-d')]);
    $d['share'] = sl_tableExists('cdb_rider_positions') ? sl_row("SELECT p.request_id, TIMESTAMPDIFF(SECOND, p.recorded_at, UTC_TIMESTAMP()) AS age FROM cdb_rider_positions p JOIN cdb_delivery_requests r ON r.id = p.request_id AND r.driver_id = p.driver_id AND r.state = 'onroute' WHERE p.driver_id = :u AND p.recorded_at >= UTC_TIMESTAMP() - INTERVAL 2 MINUTE", [':u' => $id]) : null;
    $day = [date('Y-m-d 00:00:00'), date('Y-m-d 23:59:59')];
    $sum = rp_one('SELECT COUNT(*) AS n, MIN(recorded_at) AS a, MAX(recorded_at) AS b FROM cdb_rp_pings WHERE driver_id = ? AND recorded_at BETWEEN ? AND ?', [$id, ...$day]);
    $d['today'] = ['n' => (int) ($sum['n'] ?? 0), 'a' => (string) ($sum['a'] ?? ''), 'b' => (string) ($sum['b'] ?? ''), 'm' => 0, 'pts' => []];
    if ($d['today']['n']) {
        $d['today']['pts'] = rp_all('SELECT lat, lng, accuracy_m, recorded_at FROM cdb_rp_pings WHERE driver_id = ? AND recorded_at BETWEEN ? AND ? ORDER BY id DESC LIMIT 12', [$id, ...$day]);
        $d['today']['m'] = (int) (rp_riderStats($id, date('Y-m-d'), date('Y-m-d'))['distance_m'] ?? 0);
    }
    $all = rp_one('SELECT COUNT(*) AS n, MAX(recorded_at) AS b FROM cdb_rp_pings WHERE driver_id = ?', [$id]);
    $d['kept'] = ['n' => (int) ($all['n'] ?? 0), 'last' => (string) ($all['b'] ?? '')];
    return $d;
}

/* ---------- proof ---------- */

function rk_proofData($user, $core): array
{
    $d = rk_base($user, $core);
    if (!$d['isRider']) return $d;
    $id = $d['id'];
    // The next stop that can be handed over now: a door delivery on the way has its own proof step.
    $ready = array_values(array_filter($d['active'], fn($s) => !$s['pickup']));
    $door = array_values(array_filter($ready, fn($s) => $s['src'] === 'request'));
    if ($door) {
        // the route planner knows which of them is next
        $first = rp_val("SELECT s.request_id FROM cdb_rp_stops s JOIN cdb_rp_routes r ON r.id = s.route_id WHERE r.driver_id = ? AND r.route_date = ? AND r.status = 'onroute' AND s.status IN ('pending','arrived') ORDER BY FIELD(s.status,'arrived','pending'), s.seq LIMIT 1", [$id, date('Y-m-d')]);
        foreach ($door as $s) if ($first !== null && $s['id'] === (int) $first) { $d['nextProof'] = $s; break; }
    }
    $d['nextProof'] = $d['nextProof'] ?? ($door[0] ?? ($ready[0] ?? null));
    $d['alsoReady'] = array_values(array_filter($ready, fn($s) => $s['key'] !== ($d['nextProof']['key'] ?? '')));
    $d['proofHeld'] = $d['nextProof'] ? count(rk_heldParcels($d['nextProof'])) : 0;

    $rows = [];
    $since = date('Y-m-d 00:00:00', strtotime('-29 day'));
    $via = '';
    if (sl_tableExists('cdb_delivery_requests')) {
        foreach (sl_rows("SELECT id, contact_name, address, receiver_name, proof_photo, completed_at FROM cdb_delivery_requests WHERE driver_id = :u AND state = 'delivered' AND completed_at >= :s ORDER BY completed_at DESC LIMIT 60", [':u' => $id, ':s' => $since]) as $r) {
            $photo = '';
            if ($r->proof_photo && preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/', (string) $r->proof_photo)) {
                $file = (getenv('CDP_DELIVERY_PROOF_DIR') ?: dirname(CDP_ROOT) . '/delivery-proof') . '/' . $r->proof_photo;
                $photo = is_file($file) ? 'delivery_proof.php?id=' . (int) $r->id : 'missing';
            }
            $rows[] = ['key' => 'd' . (int) $r->id, 'ref' => 'Delivery #' . (int) $r->id, 'name' => trim((string) ($r->receiver_name ?: $r->contact_name)), 'addr' => (string) $r->address, 'at' => (string) $r->completed_at, 'photo' => $photo];
        }
        $via = " AND NOT EXISTS (SELECT 1 FROM cdb_delivery_items i JOIN cdb_delivery_requests r ON r.id = i.request_id WHERE i.module = 'air' AND i.order_id = o.order_id AND r.driver_id = o.driver_id AND r.state = 'delivered')";
    }
    if (sl_columnExists('cdb_add_order', 'pod_at')) {
        foreach (sl_rows("SELECT o.order_id, o.order_prefix, o.order_no, o.pod_photo, o.pod_receiver, o.person_receives, o.pod_at FROM cdb_add_order o WHERE o.driver_id = :u AND o.is_deleted = 0 AND o.pod_at >= :s AND o.status_courier IN (8,15)$via ORDER BY o.pod_at DESC LIMIT 60", [':u' => $id, ':s' => $since]) as $r) {
            $p = (string) $r->pod_photo; $photo = '';
            if ($p !== '') $photo = preg_match('#^driver_files/[A-Za-z0-9_.-]+$#', $p) && is_file(CDP_ROOT . '/' . $p) ? $p : 'missing';
            $rows[] = ['key' => 'o' . (int) $r->order_id, 'ref' => $r->order_prefix . $r->order_no, 'name' => trim((string) ($r->pod_receiver ?: $r->person_receives)), 'addr' => '', 'at' => (string) $r->pod_at, 'photo' => $photo];
        }
    }
    usort($rows, fn($a, $b) => strcmp($b['at'], $a['at']));
    $d['proofs'] = array_slice($rows, 0, 60);
    $week = date('Y-m-d', strtotime('monday this week'));
    $d['pk'] = ['today' => count(array_filter($rows, fn($r) => substr($r['at'], 0, 10) === date('Y-m-d'))), 'week' => count(array_filter($rows, fn($r) => $r['at'] >= $week)), 'photo' => count(array_filter($d['proofs'], fn($r) => $r['photo'] !== ''))];
    return $d;
}
