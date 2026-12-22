<?php
/**
 * Data of the staff delivery screens: running late (rider_sla.php), dispatch queues (dispatch_queues.php), offers
 * (delivery_offers.php), price requests (delivery_prices.php) and zones (delivery_zones.php). Reads the route planner,
 * the door deliveries and the dispatch board; every list keeps the agency limit of dl_agency() and sl_rdScope().
 */
require_once CDP_ROOT . '/helpers/sl_mx.php';
require_once CDP_ROOT . '/helpers/delivery_offers.php';
require_once CDP_ROOT . '/views/sl/data/delivery.php';
require_once CDP_ROOT . '/views/sl/data/riders.php';
require_once CDP_ROOT . '/helpers/route_planner.php';

/** These screens are for the office. Riders and customers are refused before any permission is looked at. */
function ds_gate(bool $ok): void
{
    if (sl_userIs('client') || sl_userIs('driver') || !$ok) {
        header('Location: error403.php');
        exit;
    }
    if (!sl_moduleEnabled('delivery')) sl_moduleOffPage('delivery');
    header('Cache-Control: private, no-store');
}

/** " AND x.agency_id = N" for a partner agency, '' for the head office. */
function ds_scope(string $col): string
{
    $a = dl_agency();
    return $a ? " AND $col = " . (int) $a : '';
}

function ds_ago(int $s): string
{
    $m = max(0, (int) floor($s / 60));
    return $m < 60 ? $m . ' min' : ($m < 1440 ? floor($m / 60) . ' h' . ($m % 60 && $m < 600 ? ' ' . $m % 60 . ' min' : '') : floor($m / 1440) . ' day' . ($m >= 2880 ? 's' : ''));
}

/** Open stops of today's running routes that are past their planned time plus the late limit of the planner. */
function ds_lateStops(): array
{
    $late = max(0, (int) (rp_settings()['late_min'] ?? 0)) * 60;
    $out = [];
    foreach (sl_rows("SELECT s.id, s.request_id, s.seq, s.address, s.contact_name, s.eta, s.status, r.driver_id, CONCAT(u.fname, ' ', u.lname) AS rider, u.phone, q.zone_id, q.state
        FROM cdb_rp_stops s JOIN cdb_rp_routes r ON r.id = s.route_id JOIN cdb_users u ON u.id = r.driver_id JOIN cdb_delivery_requests q ON q.id = s.request_id
        WHERE r.route_date = :d AND r.status = 'onroute' AND s.status IN ('pending', 'arrived') AND q.state = 'onroute' AND s.eta IS NOT NULL" . ds_scope('q.agency_id') . ' ORDER BY s.eta', [':d' => date('Y-m-d')]) as $s) {
        $by = time() - strtotime($s->eta);
        if ($by <= $late) continue;
        $s->by = $by;
        $out[] = $s;
    }
    return $out;
}

/** Last 40 minutes of one rider as an svg path, only while the planner may show the position (working and recent). */
function ds_trail(array $rider): ?array
{
    if (!$rider['pos']) return null;
    $p = sl_rows('SELECT lat, lng, recorded_at FROM cdb_rp_pings WHERE driver_id = :d AND recorded_at >= :t ORDER BY recorded_at, id LIMIT 400', [':d' => $rider['id'], ':t' => date('Y-m-d H:i:s', time() - 2400)]);
    if (count($p) < 2) return null;
    $la = array_map(fn($x) => (float) $x->lat, $p); $ln = array_map(fn($x) => (float) $x->lng, $p);
    $k = cos(deg2rad(array_sum($la) / count($la)));
    $span = max((max($ln) - min($ln)) * $k / 300, (max($la) - min($la)) / 130, 1e-6);
    $cx = (max($ln) + min($ln)) / 2; $cy = (max($la) + min($la)) / 2;
    $xy = [];
    foreach ($p as $i => $x) $xy[] = [round(180 + ($ln[$i] - $cx) * $k / $span, 1), round(90 - ($la[$i] - $cy) / $span, 1)];
    return ['name' => $rider['name'], 'xy' => $xy, 'from' => (string) $p[0]->recorded_at, 'to' => (string) end($p)->recorded_at];
}

function ds_slaData($user): array
{
    $today = date('Y-m-d');
    $f = rp_fleetState($today, dl_agency());
    $set = rp_settings();
    $late = ds_lateStops();
    $lim = (int) ($set['late_min'] ?? 0) * 60;
    $done = sl_rows("SELECT s.eta, s.done_at FROM cdb_rp_stops s JOIN cdb_rp_routes r ON r.id = s.route_id JOIN cdb_delivery_requests q ON q.id = s.request_id
        WHERE r.route_date = :d AND s.status = 'delivered' AND s.eta IS NOT NULL AND s.done_at IS NOT NULL" . ds_scope('q.agency_id'), [':d' => $today]);
    $onTime = count(array_filter($done, fn($s) => strtotime($s->done_at) <= strtotime($s->eta) + $lim));
    $ids = array_values(array_unique(array_map(fn($s) => (int) $s->driver_id, $late)));
    $out = array_values(array_filter($f['riders'], fn($r) => in_array($r['route_status'], ['loading', 'onroute'], true)));
    $trail = null;
    foreach ($out as $r) if (in_array($r['id'], $ids, true) && ($trail = ds_trail($r))) break;
    if (!$trail) foreach ($out as $r) if ($trail = ds_trail($r)) break;
    $jobs = [];
    if (dl_manager($user)) {
        $_GET['state'] = 'pending';
        unset($_GET['id']);
        $dd = dl_dispatchData();
        foreach (array_reverse($dd['requests']) as $q) if (!empty($dd['suggestions'][(int) $q->id])) { $jobs = ['q' => $q, 'best' => array_slice($dd['suggestions'][(int) $q->id], 0, 3)]; break; }
    }
    return ['late' => $late, 'lateRiders' => count($ids), 'out' => count($out), 'done' => count($done), 'onTime' => $onTime, 'set' => $set, 'trail' => $trail, 'next' => $jobs,
        'alerts' => array_values(array_filter($f['alerts'], fn($a) => ($a['type'] ?? '') !== 'late')), 'kpis' => $f['kpis'], 'planner' => dl_manager($user) && $user->cdp_hasPermission(['dispatch_riders', 'assign_drivers'])];
}

function ds_queuesData($user, $core): array
{
    $tabs = ['new' => 'Unassigned', 'out' => 'Accepted', 'late' => 'Late', 'failed' => 'Failed'];
    $tab = is_string($_GET['tab'] ?? null) && isset($tabs[$_GET['tab']]) ? $_GET['tab'] : 'new';
    $zone = (is_string($_GET['zone'] ?? null) ? $_GET['zone'] : '');
    $door = dl_manager($user);
    $orders = $user->cdp_hasPermission(['dispatch_riders', 'assign_drivers', 'assign_driver_pickup']);
    $rows = ['new' => [], 'out' => [], 'late' => [], 'failed' => []];
    $n = array_fill_keys(array_keys($tabs), 0);
    $req = function (string $state) {
        return sl_rows("SELECT q.id, q.agency_id, q.state, q.contact_name, q.address, q.zone_id, q.parcel_json, q.created_at, q.approved_at, q.assigned_at, q.updated_at, q.driver_id, CONCAT(u.fname, ' ', u.lname) AS rider
            FROM cdb_delivery_requests q LEFT JOIN cdb_users u ON u.id = q.driver_id WHERE q.state IN ($state)" . ds_scope('q.agency_id') . ' ORDER BY COALESCE(q.approved_at, q.created_at), q.id LIMIT 200');
    };
    if ($door) {
        $rows['new'] = $req("'pending'");
        $rows['out'] = $req("'assigned', 'onroute'");
        $rows['failed'] = $req("'failed'");
        $rows['late'] = ds_lateStops();
    }
    foreach ($rows as $k => $r) $n[$k] = count($r);
    $board = null;
    if ($orders) {
        $_GET['kind'] = 'all'; $_GET['q'] = '';
        $board = sl_riderDispatchData($user, $core);
        $n['new'] += (int) $board['count'];
        $taken = sl_rows("SELECT o.order_id, o.order_prefix, o.order_no, o.is_pickup, o.status_courier, CONCAT(u.fname, ' ', u.lname) AS rider, CONCAT(s.fname, ' ', s.lname) AS cust, st.mod_style AS status_name
            FROM cdb_add_order o JOIN cdb_users u ON u.id = o.driver_id LEFT JOIN cdb_users s ON s.id = o.sender_id LEFT JOIN cdb_styles st ON st.id = o.status_courier
            WHERE o.is_deleted = 0 AND o.status_courier IN (" . implode(',', array_merge(SL_RD_OPEN_PICKUP, SL_RD_OPEN_DELIVERY)) . ')' . sl_rdScope()
            . (sl_tableExists('cdb_delivery_claims') ? " AND NOT EXISTS (SELECT 1 FROM cdb_delivery_claims dc WHERE dc.module = 'air' AND dc.order_id = o.order_id)" : '') . ' ORDER BY o.order_id DESC LIMIT 200');
        $n['out'] += count($taken);
        $board['taken'] = $taken;
    }
    $zones = [];
    if (sl_tableExists('cdb_delivery_zones')) {
        $used = array_unique(array_map(fn($r) => (int) $r->zone_id, $rows[$tab]));
        foreach (sl_rows('SELECT id, name FROM cdb_delivery_zones ORDER BY name') as $z) if (in_array((int) $z->id, $used, true)) $zones[(int) $z->id] = (string) $z->name;
    }
    $zid = ctype_digit($zone) && isset($zones[(int) $zone]) ? (int) $zone : 0;
    $list = $zid ? array_values(array_filter($rows[$tab], fn($r) => (int) $r->zone_id === $zid)) : $rows[$tab];
    $w = [];
    foreach ($list as $r) foreach (json_decode((string) ($r->parcel_json ?? ''), true) ?: [] as $m) $w[] = $m;
    $agency = dl_agency(); $riders = [];
    foreach (sl_rdRiders(true) as $r) if (!$agency || (int) $r->agency_id === $agency) $riders[] = $r;
    return ['tab' => $tab, 'tabs' => $tabs, 'n' => $n, 'zones' => $zones, 'zone' => $zid, 'list' => $list, 'board' => $zid ? null : $board, 'riders' => $riders, 'door' => $door, 'orders' => $orders, 'agency' => $agency];
}

function ds_offersData(): array
{
    $d = ['ready' => dl_offerReady(), 'config' => dl_config(), 'q' => mb_substr(trim((is_string($_GET['q'] ?? null) ? $_GET['q'] : '')), 0, 80), 'cands' => [], 'sent' => [], 'k' => ['old' => 0, 'parcels' => 0, 'week' => 0, 'opened' => 0, 'yes' => 0, 'fees' => []]];
    if (!$d['ready']) return $d;
    foreach (dl_offerCandidates([], $d['q']) as $c) {
        $c['days'] = max(0, (int) floor((time() - min(array_map(fn($p) => strtotime($p['since']) ?: time(), $c['parcels']))) / 86400));
        $c['offer'] = $c['offer'] ? ['at' => (string) $c['offer']->created_at, 'live' => strtotime((string) $c['offer']->expires_at) >= time() && !$c['offer']->declined_at, 'declined' => (bool) $c['offer']->declined_at, 'opened' => (bool) $c['offer']->opened_at] : null;
        $d['k']['parcels'] += count($c['parcels']);
        if ($c['days'] > 7) $d['k']['old']++;
        unset($c['email']);
        $d['cands'][] = $c;
    }
    // offers that were sent; the link itself is private and never leaves this function
    $rows = sl_rows("SELECT o.id, o.customer_id, o.parcel_json, o.channels, o.created_at, o.expires_at, o.opened_at, o.request_id, o.declined_at, CONCAT(u.fname, ' ', u.lname) AS name, q.state, q.approved_at, q.amount_cents, q.currency
        FROM cdb_delivery_offers o JOIN cdb_users u ON u.id = o.customer_id LEFT JOIN cdb_delivery_requests q ON q.id = o.request_id WHERE o.created_at >= :t ORDER BY o.id DESC LIMIT 500", [':t' => date('Y-m-d H:i:s', time() - 30 * 86400)]);
    if ($agency = dl_agency()) { // a partner agency sees only offers about its own parcels
        $rows = array_values(array_filter($rows, function ($o) use ($agency) {
            foreach (['air' => 'cdb_add_order', 'sea' => 'cdb_customers_packages'] as $m => $t) {
                $ids = array_filter(array_map('intval', (array) ((json_decode((string) $o->parcel_json, true) ?: [])[$m] ?? [])));
                if ($ids && sl_tableExists($t) && sl_scalar("SELECT COUNT(*) FROM $t WHERE order_id IN (" . implode(',', $ids) . ') AND agency = :a', [':a' => $agency], 0) > 0) return true;
            }
            return false;
        }));
    }
    $week = strtotime('monday this week');
    foreach ($rows as $o) {
        if (strtotime($o->created_at) >= $week) $d['k']['week']++;
        if ($o->opened_at) $d['k']['opened']++;
        if ($o->approved_at) { $d['k']['yes']++; $d['k']['fees'][(string) $o->currency] = ($d['k']['fees'][(string) $o->currency] ?? 0) + (int) $o->amount_cents; }
    }
    $d['nSent'] = count($rows);
    $d['sent'] = array_slice($rows, 0, 12);
    return $d;
}

function ds_pricesData(): array
{
    $tabs = ['wait' => 'Waiting', 'priced' => 'Priced', 'yes' => 'Approved', 'expired' => 'Expired'];
    $d = ['ready' => sl_tableExists('cdb_delivery_requests'), 'config' => dl_config(), 'tabs' => $tabs, 'tab' => is_string($_GET['tab'] ?? null) && isset($tabs[$_GET['tab']]) ? $_GET['tab'] : 'wait', 'rows' => array_fill_keys(array_keys($tabs), []), 'names' => [], 'w' => []];
    if (!$d['ready']) return $d;
    $rows = sl_rows("SELECT q.*, z.name AS zone_name FROM cdb_delivery_requests q LEFT JOIN cdb_delivery_zones z ON z.id = q.zone_id
        WHERE (q.state = 'awaiting_price' OR (q.pricing_mode = 'direct' AND q.amount_cents > 0 AND (q.state = 'quoted' OR q.approved_at >= :t)))" . ds_scope('q.agency_id') . ' ORDER BY q.created_at, q.id LIMIT 300', [':t' => date('Y-m-d H:i:s', time() - 14 * 86400)]);
    foreach ($rows as $r) {
        $k = $r->state === 'awaiting_price' ? 'wait' : ($r->approved_at ? 'yes' : (strtotime((string) $r->expires_at) < time() ? 'expired' : 'priced'));
        $d['rows'][$k][] = $r;
    }
    foreach (['priced', 'yes', 'expired'] as $k) $d['rows'][$k] = array_reverse($d['rows'][$k]);
    foreach ($d['rows']['wait'] as $r) {
        $ids = array_filter(array_map('intval', json_decode((string) $r->parcel_json, true) ?: []));
        $t = $r->module === 'sea' ? 'cdb_customers_packages' : 'cdb_add_order';
        if ($ids && sl_tableExists($t)) $d['w'][(int) $r->id] = (float) sl_scalar("SELECT SUM(total_weight) FROM $t WHERE order_id IN (" . implode(',', $ids) . ')', [], 0);
    }
    return $d;
}

function ds_zonesData(): array
{
    $d = dl_settingsData();
    $d['uses'] = []; $d['toPrice'] = 0; $d['cands'] = 0;
    if (!$d['ready']) return $d;
    foreach (sl_rows("SELECT zone_id, COUNT(*) AS n FROM cdb_delivery_requests WHERE zone_id > 0 AND state NOT IN ('quoted', 'cancelled') GROUP BY zone_id") as $r) $d['uses'][(int) $r->zone_id] = (int) $r->n;
    $d['toPrice'] = (int) sl_scalar("SELECT COUNT(*) FROM cdb_delivery_requests WHERE state = 'awaiting_price'", [], 0);
    $num = fn($v) => $v !== null && $v !== '' ? (float) $v : null;
    $d['js'] = array_map(fn($z) => ['id' => (int) $z->id, 'name' => (string) $z->name, 'fee' => number_format((float) $z->fee, 2, '.', ''), 'active' => (int) $z->active, 'priority' => (int) $z->priority, 'rider' => (int) $z->rider_id, 'agency' => (int) $z->agency_id,
        'city' => (string) $z->city_match, 'polygon' => $z->polygon_json ? json_decode($z->polygon_json, true) : null, 'lat' => $num($z->centre_lat), 'lng' => $num($z->centre_lng), 'radius' => $num($z->radius_km)], $d['zones']);
    $d['mapKey'] = (string) (getenv('CDP_GOOGLE_MAPS_BROWSER_KEY') ?: $d['config']['browser_key']); // the browser key only: it is public by nature, limited to this site
    return $d;
}
