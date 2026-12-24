<?php
/**
 * T-Dispatch: jobs in four columns and the riders under them. $d = sl_riderDispatchData() (views/sl/data/riders.php;
 * GET q, kind, page); given jobs come from sl_rdStats() of the same file, late route stops from ds_lateStops().
 * Late = a pickup whose day has passed, or a stop past its time on today's routes. Writes: ajax/sl/rider_ajax.php
 * (assign | unassign), one job at a time.
 */
require_once CDP_ROOT . '/views/sl/phone/_e.php';
require_once CDP_ROOT . '/helpers/delivery_service.php';
$slPhone['nav'] = 'staff';
$slPhone['scripts'][] = 'dataJs/sl/tablet/ops.js';
$today = date('Y-m-d');
$door = sl_moduleEnabled('delivery');
$q = $d['q']; $kind = $d['kind'];
$unit = sl_unitWord((string) (($core->weight_p ?? '') ?: 'lb'));
$jobs = []; $names = [];
foreach (sl_rdStats($today, $today) as $id => $s) { $names[$id] = $s['rider']->name; foreach ($s['jobs'] as $x) if ($x['st'][2] === 'open') $jobs[] = sl_rdJobRow($x) + ['drv' => $id]; }
$due = [];
if ($pk = array_column(array_filter($jobs, fn($j) => $j['pickup']), 'id')) foreach (sl_rows('SELECT order_id, order_datetime FROM cdb_add_order WHERE order_id IN (' . implode(',', array_map('intval', $pk)) . ')') as $r) $due[(int) $r->order_id] = strtotime((string) $r->order_datetime);
$jobs = array_filter($jobs, fn($j) => ($kind === 'all' || ($kind === 'pickup') === (bool) $j['pickup']) && ($q === '' || stripos($j['trk'] . ' ' . $j['cust'], $q) !== false));
$cols = ['given' => [], 'road' => [], 'late' => []];
foreach ($jobs as $j) { $t = $due[$j['id']] ?? 0; $late = $t && $t < strtotime('today'); $j['when'] = $late ? floor((strtotime('today') - $t) / 86400) + 1 . 'd late' : ($t ? date('H:i', $t) : ''); $cols[$late ? 'late' : ($j['st'] === 'On route' ? 'road' : 'given')][] = $j; }
if ($cols['late']) usort($cols['late'], fn($a, $b) => $due[$a['id']] <=> $due[$b['id']]);
$stops = [];
if ($door && $kind !== 'pickup') { require_once CDP_ROOT . '/views/sl/data/dispatch_screens.php'; $stops = array_filter(ds_lateStops(), fn($s) => $q === '' || stripos($s->contact_name . ' ' . $s->address, $q) !== false); }
$n = ['wait' => (int) $d['count'], 'given' => count($cols['given']), 'road' => count($cols['road']), 'late' => count($cols['late']) + count($stops)];
$best = $d['riders'][0] ?? null;
$canPlan = $door && $user->cdp_hasPermission(['dispatch_riders', 'assign_drivers']);
$give = $d['canAssign'] && $d['riders'];
$href = fn($j) => $j['pickup'] ? 'pickup_view.php?id=' . (int) $j['id'] : sl_route('ShipmentDetail', ['id' => $j['id']]);
$short = fn($a) => $a === '—' ? 'No address' : implode(', ', array_slice(array_map('trim', explode(',', (string) $a)), 0, 2));
sl_phoneSheet('more', 'More actions', implode('', array_map('sl_phoneSheetRow', sl_phoneMayRows([
    $door ? ['icon' => 'layers', 'label' => 'Dispatch queues', 'href' => 'dispatch_queues.php'] : null, $door ? ['icon' => 'clock', 'label' => 'Running late', 'href' => 'rider_sla.php'] : null,
    dl_manager($user) ? ['icon' => 'truck', 'label' => 'Delivery requests', 'href' => sl_route('DeliveryDispatch')] : null,
    $user->cdp_hasPermission('view_pickup_list') ? ['icon' => 'alert', 'label' => 'Parcels with no scan for hours', 'href' => 'last_mile.php'] : null,
    $d['canFees'] ? ['icon' => 'sliders', 'label' => 'Rider fees', 'href' => sl_route('RiderSettings')] : null,
]))));
$money = '<div class="kv c3" style="padding:0 20px 16px"><div><small>Fees on open jobs</small><b>' . h(sl_money($d['tot']['fees'])) . '</b></div><div><small>Riders get, ' . (int) $d['pct'] . '%</small><b>' . h(sl_money($d['tot']['rid'])) . '</b></div><div><small>We keep, ' . (100 - (int) $d['pct']) . '%</small><b>' . h(sl_money($d['tot']['sw'])) . '</b></div></div>';
if ($give) {
    $o = '';
    foreach ($d['riders'] as $r) $o .= '<label class="lr op-rad"><input type="radio" name="driver_id" value="' . (int) $r['id'] . '" required><span class="av" aria-hidden="true">' . h($r['ini']) . '</span><span class="tx"><b>' . h($r['name']) . '</b><small>' . h(implode(' · ', array_filter([$r['n'] ? $r['n'] . ' open' : 'Free now', $r['veh'] !== 'Vehicle' ? $r['veh'] : '', $r['zone']]))) . '</small></span></label>';
    sl_phoneSheet('give', 'Assign rider', '<form id="op-give" class="op-fm"><div>' . $o . '</div><button type="submit" class="tbtn pri wide">Assign</button></form>');
    sl_phoneSheet('job', 'Job', '<a class="lr" data-j="href" href="#"><span class="op-ti"><i class="ic i-box" aria-hidden="true"></i></span><span class="tx"><b>Open it</b></span></a><a class="lr" data-j="tel" href="#"><span class="op-ti"><i class="ic i-phone" aria-hidden="true"></i></span><span class="tx"><b>Call the customer</b></span></a><form id="op-regive" class="op-fm" style="padding-left:12px;padding-right:12px"><div>' . $o . '</div><button type="submit" class="tbtn pri wide">Change rider</button><button type="button" class="tbtn wide" data-op-back>Back to waiting</button></form>');
}
$head = fn($c, $l, $k) => '<header><i class="' . $c . '"></i><h2>' . $l . '</h2><b>' . sl_num($n[$k]) . '</b></header>';
$card = function ($j, $kd) use ($names, $give, $href, $short) {
    $tag = '<div class="op-cb"><span class="op-by"><span class="av" aria-hidden="true">' . h(sl_initials($names[$j['drv']])) . '</span>' . h($names[$j['drv']]) . '</span><span class="sl-pill ' . ($j['pickup'] ? 'sorting' : 'transit') . '">' . ($j['pickup'] ? 'Pickup' : 'Delivery') . '</span></div>';
    $in = '<span class="op-ca"><b>' . h($j['cust']) . '</b><em class="' . ($kd === 'late' ? 'dn' : '') . '">' . h($j['when']) . '</em></span><small>' . h($short($j['addr'])) . '</small>' . $tag;
    return $give ? '<button type="button" class="op-card" data-sheet="job" aria-haspopup="dialog" data-op-job="' . (int) $j['id'] . '" data-t="' . h($j['trk']) . '" data-r="' . (int) $j['drv'] . '" data-href="' . h($href($j)) . '" data-tel="' . h(preg_replace('/[^0-9+]/', '', $j['phone'])) . '">' . $in . '</button>' : '<a class="op-card" href="' . h($href($j)) . '">' . $in . '</a>';
};
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/tablet/ops.css')) ?>">
<?= sl_tabletTop('Dispatch', sl_num($n['wait']) . ' waiting, ' . sl_num($n['given']) . ' assigned, ' . sl_num($n['road']) . ' on the road, ' . sl_num($n['late']) . ' late', ($canPlan ? sl_tabletIcon('route', 'Plan routes', 'route_planner.php') : '') . sl_tabletIcon('pin', 'Live map', sl_route('RiderTracking')) . sl_tabletIcon('more', 'More actions', '', 'data-sheet="more" aria-haspopup="dialog"') . ($give && $d['waiting'] ? '<button type="button" class="tbtn pri" data-op-givego>Assign all ' . count($d['waiting']) . '</button>' : '')) ?>
<main class="tc fit">
<div class="rowx" data-tb-part="kinds"><nav class="chips" aria-label="Show" style="flex:1"><?php foreach (['all' => 'All jobs', 'delivery' => 'Deliveries', 'pickup' => 'Pickups'] as $k => $l): ?><a<?= $k === $kind ? ' class="on" aria-current="true"' : '' ?> href="<?= h(sl_url(['kind' => $k, 'page' => null])) ?>" data-tb-swap><?= $l ?><?= $k === $kind ? '<em>' . sl_num(array_sum($n)) . '</em>' : '' ?></a><?php endforeach; ?></nav><form method="get" action="<?= h(sl_route('RiderDispatch')) ?>" role="search" data-tb-swap style="flex:0 1 260px"><input type="hidden" name="kind" value="<?= h($kind) ?>"><label class="srch"><i class="ic i-search" aria-hidden="true"></i><input type="search" name="q" value="<?= h($q) ?>" aria-label="Find a job" placeholder="Number or customer" autocomplete="off" enterkeyhint="search"></label></form></div>
<div class="op-board" data-tb-part="board">
<section aria-label="Waiting" data-op-pick="wait"><?= $head('a', 'Waiting', 'wait') ?><div><?php foreach ($d['waiting'] as $p): ?><div class="op-card op-ck"><label class="op-ca"><?php if ($give): ?><input type="checkbox" data-op-i value="<?= (int) $p['id'] ?>" aria-label="Choose <?= h($p['trk']) ?>"><?php endif; ?><b><?= h($p['cust']) ?></b><em><?= h($p['age']) ?></em></label><a href="<?= h($href($p)) ?>" data-tb-pane><small><?= h($short($p['area'])) ?></small><small><span class="mono"><?= h($p['trk']) ?></span> · <?= h(preg_replace('/ (kg|lbs?)$/', '', $p['w']) . ' ' . $unit) ?></small></a><div class="op-cb"><?php if ($give && $best): ?><button type="button" class="lk" data-sl-action="ajax/sl/rider_ajax.php" data-p-op="assign" data-p-id="<?= (int) $p['id'] ?>" data-p-driver_id="<?= (int) $best['id'] ?>" data-sl-confirm="Give <?= h($p['trk']) ?> to <?= h($best['name']) ?>?" data-sl-reload>Free: <?= h($best['name']) ?></button><?php else: ?><span></span><?php endif; ?><span class="sl-pill <?= $p['pickup'] ? 'sorting' : 'transit' ?>"><?= $p['pickup'] ? 'Pickup' : 'Delivery' ?></span></div></div><?php endforeach; ?>
<?php if (!$d['waiting']): ?><div class="none"><i class="ic i-check" aria-hidden="true"></i><b><?= $q !== '' ? 'No match' : 'Nothing is waiting' ?></b></div><?php endif; ?></div><?= sl_tabletPager((int) $d['count'], (int) $d['per'], (int) $d['page']) ?></section>
<?php foreach (['given' => ['v', 'Assigned', 'Nothing assigned'], 'road' => ['u', 'On the road', 'Nobody is out'], 'late' => ['r', 'Late', 'Nothing is late']] as $k => [$c, $l, $none]): ?>
<section aria-label="<?= $l ?>"><?= $head($c, $l, $k) ?><div><?php if ($k === 'late') foreach ($stops as $s): ?><a class="op-card" href="rider_sla.php" data-tb-pane><span class="op-ca"><b><?= h($s->contact_name ?: 'Stop ' . (int) $s->seq) ?></b><em class="dn"><?= sl_num((int) ceil($s->by / 60)) ?> min late</em></span><small><?= h($short($s->address)) ?></small><div class="op-cb"><span class="op-by"><span class="av" aria-hidden="true"><?= h(sl_initials($s->rider)) ?></span><?= h($s->rider) ?></span><span class="sl-pill transit">Delivery</span></div></a><?php endforeach; ?>
<?php foreach ($cols[$k] as $j) echo $card($j, $k); if (!$n[$k]): ?><div class="none"><i class="ic i-check" aria-hidden="true"></i><b><?= $none ?></b></div><?php endif; ?></div></section>
<?php endforeach; ?></div>
<nav class="op-riders" aria-label="Riders" data-tb-part="riders"><?php foreach ($d['riders'] as $r): $u = sl_route('RiderDetail', ['id' => $r['id']]); ?><a href="<?= h($u) ?>" data-tb-pane><span class="av" aria-hidden="true"><?= h($r['ini']) ?></span><span class="tx"><b><?= h($r['name']) ?></b><small><?= h($r['n'] ? $r['n'] . ' open' : 'Free') ?> · <?= (int) $r['done'] ?> done</small></span></a><?php endforeach; ?></nav>
</main>
