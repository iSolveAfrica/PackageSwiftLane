<?php
/**
 * T-RiderLive from rider_tracking.php (staff). Jobs: $d['tc'] and $d['riders'] (views/sl/data/track_console.php).
 * Positions, routes and stops: rp_fleetState() and rp_route() (helpers/route_planner.php), the latter only for people
 * who may plan (the check of route_planner.php). GET rider, st (rider state), q, f (kind of job).
 */
require_once CDP_ROOT . '/helpers/sl_phone_centres.php';
require_once CDP_ROOT . '/helpers/delivery_service.php';
require_once CDP_ROOT . '/views/sl/phone/_e.php';
require_once __DIR__ . '/_opmap.php';
$slPhone['nav'] = 'staff';
$slPhone['scripts'] = array_merge((array) $slPhone['scripts'], ['assets/swiftlane/route-map.js', 'dataJs/sl/tablet/ops.js']);
$fleet = []; $depot = null; $plans = dl_manager($user) && $user->cdp_hasPermission(['dispatch_riders', 'assign_drivers']);
if (is_file(CDP_ROOT . '/helpers/route_planner.php')) {
    require_once CDP_ROOT . '/helpers/route_planner.php';
    try {
        foreach (rp_fleetState(date('Y-m-d'), dl_agency())['riders'] as $x) $fleet[(int) $x['id']] = $x;
        $p = rp_startPlace(); if (!empty($p['lat'])) $depot = ['lat' => (float) $p['lat'], 'lng' => (float) $p['lng'], 'label' => $p['label'] ?? 'Start'];
    } catch (Throwable $e) { $fleet = []; }
}
$mins = fn(int $m) => $m >= 90 ? round($m / 60, 1) . ' h' : max(0, $m) . ' min';
$q = (string) $d['q'];
$hit = []; foreach ($d['tc']['items'] as $it) if (!empty($it['driver']['id'])) $hit[(int) $it['driver']['id']] = true;
$all = [];
foreach (array_unique(array_merge(array_keys($d['riders']), array_keys($fleet))) as $id) {
    $f = $fleet[$id] ?? null; $n = (int) ($d['riders'][$id]['n'] ?? 0); $dr = (int) ($d['riders'][$id]['door'] ?? 0);
    $seen = $f && $f['last_ping_at'] ? strtotime($f['last_ping_at']) : 0;
    $out = $f && in_array($f['route_status'], ['onroute', 'loading'], true);
    $late = $out && $f['next_eta'] && strtotime($f['next_eta']) < time();
    $st = $late ? 'late' : ($out && !$f['pos'] ? 'lost' : ($out ? ($f['route_status'] === 'loading' ? 'load' : 'road') : (!empty($d['riders'][$id]['road']) ? 'road' : ($n || $dr || ($f && $f['route_id']) ? 'jobs' : 'free'))));
    $left = $f && $f['next_eta'] ? (int) round((strtotime($f['next_eta']) - time()) / 60) : null;
    $all[$id] = ['id' => $id, 'name' => ($f['name'] ?? '') ?: ($d['riders'][$id]['name'] ?: 'Rider ' . $id), 'n' => $n, 'f' => $f, 'st' => $st, 'seen' => $seen, 'left' => $left, 'late' => $late,
        'sub' => $f && $f['route_id'] ? $f['progress']['done'] . ' of ' . $f['progress']['total'] . ($late ? ' · ' . $mins(-$left) . ' late' : ($out && $left !== null ? ' · next ' . $mins($left) : ' stops')) : ($n || $dr ? implode(' · ', array_filter([$n ? $n . ($n === 1 ? ' job' : ' jobs') : '', $dr ? $dr . ($dr === 1 ? ' door delivery' : ' door deliveries') : ''])) : 'No jobs'), 'door' => $dr];
}
$ord = ['late' => 0, 'road' => 1, 'load' => 2, 'lost' => 3, 'jobs' => 4, 'free' => 5];
uasort($all, fn($a, $b) => $ord[$a['st']] <=> $ord[$b['st']] ?: $b['n'] <=> $a['n'] ?: strcmp($a['name'], $b['name']));
$words = ['late' => ['Late', 'overdue'], 'road' => ['On route', 'transit'], 'load' => ['Loading', 'pending'], 'lost' => ['No signal', 'sorting'], 'jobs' => ['Not started', 'plain'], 'free' => ['Free', 'delivered']];
$tally = array_count_values(array_column($all, 'st'));
$f = (string) $d['filter'];
$view = (string) ($_GET['st'] ?? ''); if (!isset($words[$view])) $view = '';
$list = array_filter($all, fn($r) => ($view === '' || $r['st'] === $view) && (($q === '' && $f === 'all') || isset($hit[$r['id']]) || ($f === 'all' && stripos($r['name'], $q) !== false)));
$sel = $all[(int) $d['riderSel']] ?? (reset($list) ?: null);
$jobs = $sel ? sl_trackConsoleData($user, $core, 'all', 60, ['riders' => true, 'driver' => $sel['id'], 'filter' => $f])['items'] : [];
$stops = []; $route = null;
if ($sel && $plans && ($sel['f']['route_id'] ?? 0)) { try { $route = rp_route((int) $sel['f']['route_id'], (int) $user->uid, 'manager'); $stops = array_values(array_filter($route['stops'], fn($s) => $s['status'] !== 'removed')); } catch (Throwable $e) { $route = null; } }
$next = null; foreach ($stops as $s) if (in_array($s['status'], ['pending', 'arrived'], true)) { $next = $s; break; }
$map = ['depot' => $depot, 'stops' => array_map(fn($s) => ['id' => $s['id'], 'seq' => $s['seq'], 'lat' => $s['lat'], 'lng' => $s['lng'], 'label' => $s['label'], 'status' => $s['status'], 'eta' => $s['eta']], $stops), 'color' => '#2F7DD1', 'routes' => [], 'tzOffsetMin' => (int) (date('Z') / 60),
    'riders' => array_values(array_map(fn($r) => ['id' => $r['id'], 'name' => $r['name'], 'lat' => $r['f']['pos']['lat'], 'lng' => $r['f']['pos']['lng'], 'color' => $sel && $r['id'] === $sel['id'] ? '#F6AD00' : ($r['late'] ? '#D92D34' : '#161615'), 'at' => date('c', $r['seen'])], array_filter($list, fn($r) => !empty($r['f']['pos']))))];
$body = '';
if ($stops) $body .= sl_opStops(array_map(fn($s) => [$s['label'], $s['area'] !== '' ? $s['area'] : (string) $s['address'], $s['done_at'] ? date('H:i', strtotime($s['done_at'])) : ($s['eta'] ? date('H:i', strtotime($s['eta'])) : ''), $s['status'] === 'delivered' ? 'ok' : (in_array($s['status'], ['failed', 'returned'], true) ? 'bad' : ($next && $s['id'] === $next['id'] ? 'now' : '')), ''], $stops));
foreach ($jobs as $j) $body .= '<a class="lr" style="padding-left:0;padding-right:0" href="' . h($j['href']) . '" data-tb-pane><span class="op-ti"><i class="ic i-' . ($j['mode'] === 'sea' ? 'ship' : 'box') . '" aria-hidden="true"></i></span><span class="tx"><b>' . h($j['customer']) . '</b><small><span class="mono">' . h($j['code']) . '</span>' . ($j['where'] !== '' ? ' · ' . h($j['where']) : '') . '</small></span><span class="rt"><span class="sl-pill ' . ($j['arrived'] ? 'delivered' : ($j['late'] ? 'overdue' : 'transit')) . '">' . h($j['arrived'] ? 'Arrived' : ($j['late'] ? 'Late' : sl_eSt((string) $j['st']))) . '</span>' . h($j['eta'] === 'Not set' ? '' : $j['eta']) . '</span></a>';
$doors = $sel && !$stops ? (int) $sel['door'] : 0;
if ($doors && $f === 'all') $body = '<' . sl_phoneTag(sl_route('DeliveryDispatch')) . ' class="lr" style="padding-left:0;padding-right:0"><span class="op-ti"><i class="ic i-home" aria-hidden="true"></i></span><span class="tx"><b>' . $doors . ($doors === 1 ? ' door delivery' : ' door deliveries') . '</b></span><i class="ic i-right" aria-hidden="true"></i></' . sl_phoneTagEnd(sl_route('DeliveryDispatch')) . '>' . $body;
if ($body === '') $body = '<div class="none"><i class="ic i-box" aria-hidden="true"></i><b>No jobs' . ($f !== 'all' ? ' of this kind' : '') . '</b></div>';
$n = count($stops) ?: count($jobs);
if ($sel) sl_phoneSheet('stops', $sel['name'], '<div style="padding:0 20px 20px">' . $body . '</div>');
$kinds = ''; foreach (['all' => ['All jobs', 'layers'], 'air' => ['Air', 'plane'], 'sea' => ['Sea', 'ship'], 'late' => ['Late jobs', 'clock'], 'ready' => ['Arrived', 'check'], 'done' => ['Delivered', 'home']] as $k => [$l, $i]) if ($k !== 'sea' || sl_moduleEnabled('sea')) $kinds .= sl_phoneSheetRow(['icon' => $i, 'label' => $l . ($f === $k ? ', shown now' : ''), 'href' => sl_url(['f' => $k === 'all' ? null : $k, 'rider' => null])]);
sl_phoneSheet('more', 'More actions', $kinds . implode('', array_map('sl_phoneSheetRow', sl_phoneMayRows([['icon' => 'users', 'label' => 'All riders', 'href' => sl_route('Drivers')], ['icon' => 'plane', 'label' => 'Freight tracking', 'href' => sl_route('LiveTracking')], $plans ? ['icon' => 'route', 'label' => 'Routes', 'href' => 'route_planner.php'] : null]))));
$tel = $sel ? slpc_tel((string) (sl_row('SELECT phone FROM cdb_users WHERE id = :i', [':i' => $sel['id']])->phone ?? '')) : '';
$road = ($tally['road'] ?? 0) + ($tally['late'] ?? 0) + ($tally['lost'] ?? 0);
$note = $f !== 'all' ? ['air' => 'air jobs', 'sea' => 'sea jobs', 'late' => 'late jobs', 'ready' => 'arrived', 'done' => 'delivered'][$f] ?? '' : '';
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/route-map.css')) ?>">
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/tablet/ops.css')) ?>">
<?= sl_tabletTop('Live riders', sl_num($road) . ' on the road, ' . sl_num(array_sum(array_column($all, 'n'))) . ' jobs out' . ($note !== '' ? ' · only ' . $note : ''), sl_tabletIcon('more', 'More actions', '', 'data-sheet="more" aria-haspopup="dialog"') . (sl_phoneMayOpen(sl_route('RiderDispatch')) ? '<a class="tbtn pri" href="' . h(sl_route('RiderDispatch')) . '"><i class="ic i-route" aria-hidden="true"></i>Dispatch</a>' : '')) ?>
<main class="tc fit"><div class="op-live">
<section class="pn tl op-l1" aria-label="Riders" data-tb-part="list"><div class="top"><form method="get" role="search" data-tb-swap><?php foreach (['st' => $view, 'f' => $f === 'all' ? '' : $f] as $k => $v) if ($v !== '') echo '<input type="hidden" name="' . $k . '" value="' . h($v) . '">'; ?><label class="srch"><i class="ic i-search" aria-hidden="true"></i><input type="search" name="q" value="<?= h($q) ?>" aria-label="Find a rider or a job" placeholder="Rider, customer or parcel" autocomplete="off" enterkeyhint="search"></label></form></div>
<div class="rows" data-tb-scroll="rows"><?php foreach ($list as $r): $on = $sel && $r['id'] === $sel['id']; ?><a class="lr<?= $on ? ' on' : '' ?>"<?= $on ? ' aria-current="true"' : '' ?> href="<?= h(sl_url(['rider' => $r['id']])) ?>" data-tb-swap><span class="av" aria-hidden="true"><?= h(sl_initials($r['name'])) ?></span><span class="tx"><b><?= h($r['name']) ?></b><small<?= $r['late'] ? ' class="dn"' : '' ?>><?= h($r['sub']) ?></small></span><span class="rt"><span class="sl-pill <?= $words[$r['st']][1] ?>"><?= $words[$r['st']][0] ?></span><?= isset($r['f']['battery']) ? '<span' . ($r['f']['battery'] < 20 ? ' class="dn"' : '') . ' aria-label="Battery">' . (int) $r['f']['battery'] . '%</span>' : '' ?></span></a><?php endforeach; ?>
<?php if (!$list): ?><div class="none"><i class="ic i-wheel" aria-hidden="true"></i><b><?= $q !== '' ? 'No match' : 'No riders here' ?></b></div><?php endif; ?></div></section>
<section class="pn op-l2" aria-label="Map" data-tb-part="map"><button type="button" class="mx-ib tb-up" data-tb-list aria-label="Back to the list"><i class="ic i-left" aria-hidden="true"></i></button><div class="op-l2m"><nav class="chips" aria-label="Show"><a<?= $view === '' ? ' class="on" aria-current="true"' : '' ?> href="<?= h(sl_url(['st' => null, 'rider' => null])) ?>" data-tb-swap>All<em><?= count($all) ?></em></a><?php foreach (['road', 'late', 'load', 'lost', 'jobs', 'free'] as $k): if (empty($tally[$k])) continue; ?><a<?= $view === $k ? ' class="on" aria-current="true"' : '' ?> href="<?= h(sl_url(['st' => $k, 'rider' => null])) ?>" data-tb-swap><?= $words[$k][0] ?><em><?= (int) $tally[$k] ?></em></a><?php endforeach; ?></nav>
<?= sl_opMap($map, count($map['riders']) . ' riders and ' . count($map['stops']) . ' stops on the map') ?></div>
<?php if ($sel): $sf = $sel['f']; $done = (int) ($sf['progress']['done'] ?? 0); $tot = (int) ($sf['progress']['total'] ?? 0); ?><div class="op-lc"><div><div class="rowx"><span class="av" aria-hidden="true"><?= h(sl_initials($sel['name'])) ?></span><a class="tx" href="<?= h(sl_route('RiderDetail', ['id' => $sel['id']])) ?>" data-tb-pane><b><?= h($sel['name']) ?></b><small><?= h(implode(' · ', array_filter([ucfirst((string) ($sf['vehicle_type'] ?? '')), $sel['seen'] ? 'seen ' . sl_ago(date('Y-m-d H:i:s', $sel['seen'])) : 'no signal yet']))) ?></small></a></div><div class="op-two2"><?php if ($tel): ?><a class="tbtn" href="<?= h($tel) ?>"><i class="ic i-phone" aria-hidden="true"></i>Call</a><?php endif; ?><a class="tbtn" href="<?= h(sl_route('ComposeMessage', ['to' => $sel['id']])) ?>"><i class="ic i-message" aria-hidden="true"></i>Message</a></div></div>
<div><div class="rowx"><span class="tx"><b><?= h($next ? $next['label'] . ($next['area'] !== '' ? ', ' . $next['area'] : '') : ($jobs ? $jobs[0]['customer'] : ($doors ? $doors . ($doors === 1 ? ' door delivery' : ' door deliveries') : 'No stops'))) ?></b><small><?= h($next ? 'Next stop' . ($next['window_end'] ? ', by ' . $next['window_end'] : '') : ($jobs ? sl_eSt((string) $jobs[0]['st']) : ($doors ? '' : 'Nothing to deliver'))) ?></small></span><?php if ($next && $sel['left'] !== null && in_array($sf['route_status'], ['onroute', 'loading'], true)): ?><strong class="op-min<?= $sel['late'] ? ' dn' : '' ?>"><?= $sel['late'] ? $mins(-$sel['left']) . ' late' : $mins($sel['left']) ?></strong><?php endif; ?></div><div class="op-bar lt"><i style="width:<?= $tot ? (int) round($done / $tot * 100) : 0 ?>%"></i></div><div class="rowx"><span style="flex:1;color:var(--muted);font-size:14px"><?= $tot ? $done . ' of ' . $tot . ' on this route' : ($sel['n'] ? $sel['n'] . ' open' : ($doors ? '' : 'No route today')) ?></span><button type="button" class="tbtn op-ls" data-sheet="stops" aria-haspopup="dialog"><?= $stops ? 'Stops' : 'Jobs' ?><?= $n ? ' ' . $n : '' ?></button></div></div></div><?php endif; ?></section>
<section class="pn scr op-l3" aria-label="Stops" data-tb-part="stops"><div class="op-in"><?php if ($sel): ?><div class="ph"><h2><?= $stops ? 'Stops' : 'Jobs' ?></h2><?php if ($route): ?><a class="lk" href="<?= h('route_planner.php?rider=' . $sel['id']) ?>">Change route</a><?php endif; ?></div><div><?= $body ?></div><?php endif; ?></div></section>
</div></main>
