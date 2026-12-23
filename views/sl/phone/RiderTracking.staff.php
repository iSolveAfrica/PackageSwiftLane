<?php
/**
 * M-RiderLive: rider live tracking on a staff phone (rider_tracking.php). $d is the web page's
 * (views/sl/data/track_console.php sl_trackConsoleData with riders => true: every record in a rider's hands,
 * ?rider= and ?f= filters) plus, when the route engine is installed, the riders' last ping, battery and position
 * from rp_fleetState() (helpers/route_planner.php) for the map and the ping column. Riders' own view keeps the web page.
 */
require_once CDP_ROOT . '/helpers/sl_mx.php';
require_once __DIR__ . '/_nb.php';
require_once __DIR__ . '/_e.php';
$slPhone['tab'] = 'Menu';
$tc = $d['tc'];
$items = $tc['items'];
$riders = (array) $d['riders'];
$sel = (int) $d['riderSel'];
// Class of a job: the web page's rule (arrived → done, late → delayed, pct <= 8 → loading, else on route).
$cls = fn(array $it) => $it['arrived'] ? 'done' : ($it['late'] ? 'late' : ($it['pct'] <= 8 ? 'loading' : 'onroute'));
$tally = ['loading' => 0, 'onroute' => 0, 'late' => 0, 'done' => 0];
$byRider = [];
foreach ($items as $it) {
    $tally[$cls($it)]++;
    $rid = (int) ($it['driver']['id'] ?? 0);
    if ($rid) { $byRider[$rid]['jobs'][] = $it; $byRider[$rid]['name'] = $it['driver']['name']; $byRider[$rid]['phone'] = $it['driver']['phone'] ?? ''; }
}
// Fleet pings (route engine): position, battery, last ping, next stop.
$fleet = [];
if (is_file(CDP_ROOT . '/helpers/route_planner.php')) {
    require_once CDP_ROOT . '/helpers/route_planner.php';
    require_once CDP_ROOT . '/helpers/delivery_service.php';
    if (function_exists('rp_fleetState') && function_exists('dl_agency')) {
        try { foreach (rp_fleetState(date('Y-m-d'), dl_agency())['riders'] as $fr) $fleet[(int) $fr['id']] = $fr; } catch (Throwable $e) { $fleet = []; }
    }
}
$colors = ['#F6AD00', '#2F7FC8', '#0EAD78', '#7A5FBF', '#C98A2B', '#E5484D'];
$rows = []; $i = 0; $live = 0; $offline = 0; $pings = [];
foreach ($riders as $rid => $r) {
    $jobs = $byRider[$rid]['jobs'] ?? [];
    $open = array_filter($jobs, fn($j) => !$j['arrived']);
    $late = array_filter($jobs, fn($j) => $j['late'] && !$j['arrived']);
    $f = $fleet[$rid] ?? null;
    $ping = $f['last_ping_at'] ?? null;
    $age = $ping ? time() - strtotime($ping) : null;
    $online = $age !== null && $age <= 15 * 60;
    if ($f) { $online ? $live++ : $offline++; if ($age !== null) $pings[] = $age; }
    $st = $late ? ['Delayed', 'overdue'] : ($open ? (array_filter($open, fn($j) => $j['pct'] <= 8) && !array_filter($open, fn($j) => $j['pct'] > 8) ? ['Loading', 'sorting'] : ['On Route', 'transit']) : ($jobs ? ['Arrived', 'delivered'] : ['Assigned', 'plain']));
    if ($f && !$online && $ping) $st = ['Offline', 'plain'];
    $veh = $f ? ucfirst((string) ($f['vehicle_type'] ?? '')) : '';
    $next = $f['next_stop']['label'] ?? '';
    $nextEta = !empty($f['next_eta']) ? date('H:i', strtotime($f['next_eta'])) : '';
    $dr = (int) ($r['door'] ?? 0);
    $sub = array_filter([$veh, (int) $r['n'] || !$dr ? (int) $r['n'] . ' job' . ((int) $r['n'] === 1 ? '' : 's') : '', $dr ? $dr . ($dr === 1 ? ' door delivery' : ' door deliveries') : '', $late ? count($late) . ' late' : ($next !== '' ? 'next stop ' . $next . ($nextEta !== '' ? ' · ' . $nextEta : '') : '')]);
    $rows[] = ['id' => $rid, 'name' => $r['name'] ?: 'Rider #' . $rid, 'ini' => sl_initials($r['name'] ?: '?'), 'color' => $st[0] === 'Offline' ? '#A9A8A2' : $colors[$i++ % 6], 'sub' => implode(' · ', $sub), 'st' => $st,
        'bat' => $f['battery'] ?? null, 'ping' => $ping ? sl_ago($ping) : '', 'pos' => $f['pos'] ?? null, 'jobs' => $jobs, 'door' => $dr, 'phone' => $byRider[$rid]['phone'] ?? ''];
}
$selRow = null;
foreach ($rows as $r) if ($r['id'] === $sel) $selRow = $r;
if (!$selRow && $rows) $selRow = $rows[0];
$delayed = count(array_filter($rows, fn($r) => $r['st'][0] === 'Delayed'));
$avgPing = $pings ? (int) round(array_sum($pings) / count($pings)) : null;
$mapRiders = [];
foreach ($rows as $r) if ($r['pos']) $mapRiders[] = ['id' => $r['id'], 'name' => $r['name'], 'lat' => $r['pos']['lat'], 'lng' => $r['pos']['lng'], 'color' => $r['color'], 'status' => $r['st'][0], 'at' => $fleet[$r['id']]['last_ping_at'] ?? null];
$chips = [['all', 'All'], ['air', 'Air'], ['sea', 'Sea'], ['late', 'Delayed'], ['ready', 'Arrived'], ['done', 'Delivered']];
$tallyBar = [['loading', 'Loading', '#C98A2B'], ['onroute', 'On Route', '#2F7FC8'], ['late', 'Delayed', '#E5484D'], ['done', 'Arrived', '#0EAD78']];
$slPhone['scripts'] = array_merge((array) $slPhone['scripts'], SL_NB_SCRIPTS);
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-nb.css')) ?>">
<?= sl_eCss() ?>
<?= sl_phoneTop('Rider live tracking', '', ['back' => 'menu.php'], sl_phoneMore(sl_eMoreRows('Rider live tracking'))) ?>
<main class="mx-body">
<section class="mx-k c2">
<?= sl_nbKpi('scooter', 'Riders live', $fleet ? sl_num($live) : sl_num(count($rows)), $fleet ? ($offline ? $offline . ' offline' : ($live ? 'all pinging' : 'no rider app pings yet')) : 'with jobs · no GPS pings yet') ?>
<?= sl_nbKpi('truck', 'Jobs on the road', sl_num($tally['loading'] + $tally['onroute'] + $tally['late']), $tally['done'] . ' arrived today') ?>
<?= sl_nbKpi('clock', 'Delayed', $delayed ? '<span class="nb-r">' . sl_num($delayed) . '</span>' : '0', $delayed ? implode(' · ', array_slice(array_map(fn($r) => explode(' ', $r['name'])[0], array_filter($rows, fn($r) => $r['st'][0] === 'Delayed')), 0, 2)) : 'nobody is late', $delayed ? 'down' : '') ?>
<?= sl_nbKpi('activity', 'Avg ping', $avgPing === null ? '—' : ($avgPing < 60 ? $avgPing . ' s' : ($avgPing < 3600 ? (int) round($avgPing / 60) . ' min' : (int) round($avgPing / 3600) . ' h')), $avgPing === null ? 'no rider app pings' : 'since the last position') ?>
</section>
<?= sl_nbMap(['riders' => $mapRiders, 'stops' => [], 'routes' => []], '<div class="nb-tally">' . implode('', array_map(fn($x) => '<a href="' . h(sl_url(['f' => $x[0] === 'late' ? 'late' : ($x[0] === 'done' ? 'ready' : null), 'page' => null])) . '"' . ($d['filter'] === ($x[0] === 'late' ? 'late' : ($x[0] === 'done' ? 'ready' : '')) && $x[0] !== 'loading' && $x[0] !== 'onroute' ? ' class="on"' : '') . '><i style="background:' . $x[2] . '"></i>' . $x[1] . '<b>' . sl_num($tally[$x[0]]) . '</b></a>', $tallyBar)) . '</div>', 'Map of every delivery in a rider’s hands: ' . count($rows) . ' riders, ' . count($items) . ' jobs') ?>
<nav class="mx-chips nb-chip" aria-label="Show"><?php foreach ($chips as [$k, $l]): $on = $d['filter'] === $k; ?><a class="<?= $on ? 'on' : '' ?>" href="<?= h(sl_url(['f' => $k === 'all' ? null : $k, 'page' => null])) ?>"<?= $on ? ' aria-current="page"' : '' ?>><?= h($l) ?></a><?php endforeach; ?></nav>
<?= sl_mxSec('Riders', $user->cdp_hasPermission('view_user_list') ? 'All riders · ' . count($rows) : '', sl_route('Drivers')) ?>
<?php if ($rows): ?>
<section class="mx-card mx-list">
<?php foreach ($rows as $r): ?>
<a class="mx-row nb-rl<?= $selRow && $r['id'] === $selRow['id'] ? ' on' : '' ?>" href="<?= h(sl_url(['rider' => $r['id'], 'page' => null])) ?>#route"><span class="mx-ava nb-av" style="--rc:<?= h($r['color']) ?>"><?= h($r['ini']) ?></span><span class="mx-rm"><b><?= h($r['name']) ?></b><small><?= h($r['sub']) ?></small></span><span class="mx-rr"><span class="sl-pill <?= h($r['st'][1]) ?>"><?= h($r['st'][0]) ?></span><?php if ($r['ping'] !== ''): ?><small class="nb-png"><?php if ($r['bat'] !== null): ?><span class="nb-bat <?= $r['bat'] < 20 ? 'bad' : ($r['bat'] < 40 ? 'warn' : '') ?>" aria-label="Battery <?= (int) $r['bat'] ?>%"><i style="width:<?= (int) $r['bat'] ?>%"></i></span><?= (int) $r['bat'] ?>% · <?php endif; ?><?= h($r['ping']) ?></small><?php endif; ?></span></a>
<?php endforeach; ?>
</section>
<?php else: ?>
<?= sl_mxEmpty('scooter', 'No rider has a job right now', 'Assign deliveries from the dispatch board and they appear here.', 'Open dispatch board', sl_route('RiderDispatch')) ?>
<?php endif; ?>
<?php if ($selRow): $jobs = $selRow['jobs']; ?>
<span id="route"></span>
<?= sl_mxSec($selRow['name'] . ' · route', sl_phoneMayOpen(sl_route('RiderDetail')) ? 'Rider detail' : '', sl_route('RiderDetail', ['id' => $selRow['id']])) ?>
<?php if ($jobs): ?>
<section class="mx-card"><ol class="mx-tl">
<?php foreach ($jobs as $n => $j): $c = $cls($j); ?><li class="<?= $c === 'done' ? 'done' : ($c === 'onroute' || $c === 'late' ? 'cur' : '') ?>"><span class="mx-td"><i class="ic ic-sm <?= $c === 'done' ? 'i-check' : ($c === 'loading' ? 'i-warehouse' : 'i-scooter') ?>" aria-hidden="true"></i></span><div><b>Stop <?= $n + 1 ?> · <?= h($j['customer']) ?><?= $j['where'] !== '' ? ', ' . h($j['where']) : '' ?></b><small><?= h($j['arrived'] ? 'Arrived · ' . $j['st'] : ($j['late'] ? 'Running late · ETA ' . $j['eta'] : $j['st'] . ' · ETA ' . $j['eta'])) ?></small></div></li><?php endforeach; ?>
</ol></section>
<div class="mx-pc nb-rail">
<?php foreach ($jobs as $j): $c = $cls($j); $ph = preg_replace('/[^\d+]/', '', (string) ($j['sender']['phone'] ?? '')); ?>
<div class="nb-job">
<div class="nb-jobh"><b class="mono"><?= h($j['code']) ?></b><span class="sl-pill <?= $c === 'done' ? 'delivered' : ($c === 'late' ? 'overdue' : ($c === 'loading' ? 'sorting' : 'transit')) ?>"><?= $c === 'done' ? 'Arrived' : ($c === 'late' ? 'Delayed' : ($c === 'loading' ? 'Loading' : 'On Route')) ?></span></div><b><?= h($j['customer']) ?></b><small><?= h($j['from']['code'] . ' → ' . ($j['where'] !== '' ? $j['where'] : $j['to']['city'])) ?></small><span class="mx-trk"><i class="or" style="width:<?= max(2, (int) $j['pct']) ?>%"></i></span>
<div class="nb-jobf"><small>ETA: <?= h($j['eta']) ?> · <?= (int) $j['pct'] ?>%</small><span><a class="mx-ib" href="<?= h($j['href']) ?>" aria-label="Open <?= h($j['code']) ?>"><i class="ic ic-sm i-right" aria-hidden="true"></i></a><?php if ($ph !== ''): ?><a class="mx-ib" href="tel:<?= h($ph) ?>" aria-label="Call <?= h($j['customer']) ?>"><i class="ic ic-sm i-phone" aria-hidden="true"></i></a><?php endif; ?></span></div>
</div>
<?php endforeach; ?>
</div>
<?php else: ?>
<?= $selRow['door'] ? sl_mxEmpty('home', $selRow['door'] . ($selRow['door'] === 1 ? ' door delivery' : ' door deliveries'), '', sl_phoneMayOpen(sl_route('DeliveryDispatch')) ? 'Open deliveries' : '', sl_route('DeliveryDispatch')) : sl_mxEmpty('route', 'No jobs match this filter for ' . $selRow['name']) ?>
<?php endif; ?>
<?php endif; ?>
<?php if ($tc['shown'] < $tc['total']): ?><p class="mx-note">Newest <?= sl_num($tc['shown']) ?> of <?= sl_num($tc['total']) ?> records. Pick a rider or a filter to narrow.</p><?php endif; ?>
<div class="mx-btns"><a class="mx-btn" href="<?= h(sl_route('RiderDispatch')) ?>">Open dispatch board</a><a class="mx-btn sec" href="<?= h(sl_route('LiveTracking')) ?>">Freight tracking</a></div>
</main>
