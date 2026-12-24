<?php
/**
 * T-Ship: Shipments, the managers' view of every parcel on the move. $d = views/sl/data/phone_admin.php pa_operations(),
 * the same as the phone screen: what is on its way, where parcels are, what is stuck, a year of days.
 */
require_once __DIR__ . '/_map.php';
require_once CDP_ROOT . '/views/sl/phone/_charts.php';
require_once CDP_ROOT . '/views/sl/phone/_e.php';
$slPhone['nav'] = 'admin'; $slPhone['tab'] = 'Shipments';
$slPhone['scripts'][] = 'dataJs/sl/phone/charts.js';
$slPhone['scripts'][] = 'dataJs/sl/tablet/ship.js';
$mv = sl_tbMoving($user, $core);
$on = $mv[0]['id'] ?? '';
$air = $user->cdp_hasPermission('view_shipment_list') && sl_moduleEnabled('air');
$sea = $user->cdp_hasPermission('view_package_list') && sl_moduleEnabled('sea');
$charts = [];
foreach ($d['charts'] as $c) $charts[$c['title']] = $c;
$scope = sl_opsScope('a');

// where they are now, air and sea. 34 = arrived in Accra, being cleared
$groups = ['Registered' => [1], 'On the way' => [3, 5], 'Warehouse' => [2, 4, 34], 'Ready to collect' => [6, 32], 'Out for delivery' => [7]];
$stage = ['air' => [], 'sea' => []];
if ($air) foreach (sl_rows("SELECT a.status_courier s, COUNT(*) n FROM cdb_add_order a WHERE a.is_deleted = 0 AND a.is_pickup = 0 $scope GROUP BY a.status_courier") as $r) $stage['air'][(int) $r->s] = (int) $r->n;
if ($sea) foreach (sl_rows("SELECT a.status_courier s, COUNT(*) n FROM cdb_customers_packages a WHERE 1 = 1 $scope GROUP BY a.status_courier") as $r) $stage['sea'][(int) $r->s] = (int) $r->n;
$modes = array_keys(array_filter(['air' => $air, 'sea' => $sea]));
if (count($modes) > 1) array_unshift($modes, 'all');
$at = fn(string $m, array $st) => array_sum(array_map(fn($k) => array_sum(array_intersect_key($stage[$k], array_flip($st))), $m === 'all' ? ['air', 'sea'] : [$m]));
$closed = [8, 12, 15, 21];
$open = array_sum(array_diff_key($stage['air'], array_flip($closed))) + array_sum(array_diff_key($stage['sea'], array_flip($closed)));
$today = array_sum(array_map(fn($s) => (int) end($s[2]), $charts['Shipments']['series'] ?? []));

// this month, air beside sea
$month = [];
$from = date('Y-m-01');
$cell = [];
if ($air) $cell['Air'] = [
    sl_scalar("SELECT COUNT(*) FROM cdb_add_order a WHERE a.is_deleted = 0 AND a.is_pickup = 0 AND a.order_date >= :m $scope", [':m' => $from]),
    sl_scalar("SELECT COUNT(DISTINCT t.order_track) FROM cdb_courier_track t JOIN cdb_add_order a ON t.order_track = CONCAT(a.order_prefix, a.order_no) WHERE a.is_deleted = 0 AND t.status_courier IN (8,15) AND t.t_date >= :m $scope", [':m' => $from]),
    sl_scalar("SELECT COUNT(*) FROM cdb_add_order a WHERE a.is_deleted = 0 AND a.status_invoice IN (2,23) AND a.status_courier NOT IN (14,21) $scope")];
if ($sea) $cell['Sea'] = [
    sl_scalar("SELECT COUNT(*) FROM cdb_customers_packages a WHERE a.order_date >= :m $scope", [':m' => $from]),
    sl_scalar("SELECT COUNT(DISTINCT t.order_track) FROM cdb_courier_track t JOIN cdb_customers_packages a ON t.order_track = CONCAT(a.order_prefix, a.order_no) WHERE t.status_courier IN (8,15) AND t.t_date >= :m $scope", [':m' => $from]),
    sl_scalar("SELECT COUNT(*) FROM cdb_customers_packages a WHERE a.status_invoice <> 1 AND a.status_courier <> 21 $scope")];

// the phone's operation tabs and queues, in a panel
ob_start();
(function (array $d, array $ph) use ($user) {
    $opNoWeek = true;
    foreach (['queues', 'cards'] as $k) $d[$k] = array_filter($d[$k] ?? [], fn($x) => ($x['href'] ?? '') === '' || sl_phoneMayOpen($x['href']));
    $d['queueTotal'] = array_sum(array_map(fn($q) => (int) str_replace(',', '', (string) $q['n']), $d['queues']));
    include CDP_ROOT . '/views/sl/phone/_operation.php';
})($d['ov'], $d['ph']);
sl_phoneSheet('op', 'Today and queues', '<div class="v2-shb ts-op">' . ob_get_clean() . '</div>');
$more = [['icon' => 'layers', 'label' => 'Today and queues', 'attrs' => 'data-sheet="op"']];
foreach ([['upload', 'Add many at once', $user->cdp_hasPermission('add_multiple_shipments') ? 'courier_add_multiple.php' : ''], ['layers', 'New load', $user->cdp_hasPermission('add_consolidate_shipment') ? sl_route('NewConsolidation') : ''],
    ['file', 'Documents', sl_route('Documents')], ['chart', 'Master report', $d['report'] ? 'master_report.php' : ''], ['check', 'Approvals', 'approvals.php']] as [$i, $l, $u]) if ($u !== '' && sl_phoneMayOpen($u)) $more[] = ['icon' => $i, 'label' => $l, 'href' => $u];
sl_phoneSheet('more', 'More actions', implode('', array_map('sl_phoneSheetRow', $more)));
$nl = count($d['landing']);
$find = '<a class="find" aria-label="Find a parcel, load or customer" href="' . h(sl_route('LockerSearch')) . '"><i class="ic i-search" aria-hidden="true"></i><span>Find a parcel, load or customer</span></a>';
$new = $user->cdp_hasPermission('add_shipment') && sl_moduleEnabled('air') ? '<a class="tbtn pri" href="' . h(sl_route('NewShipment')) . '"><i class="ic i-plus" aria-hidden="true"></i>New shipment</a>' : '';
$sched = sl_deskPage('frsched');
$tabs = array_filter([['Shipments', 'New'], ['Delivered', 'Delivered'], ['Pre-alerts', 'Pre-alerts']], fn($t) => isset($charts[$t[0]]));
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-ph-ops.css')) ?>"><link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-home.css')) ?>"><link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-desk.css')) ?>">
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/tablet/ship.css')) ?>"><?= sl_phoneChartCss() ?>
<?= sl_tabletTop('Shipments', sl_num($open) . ' open' . ($today ? ' · ' . sl_num($today) . ' registered today' : ''), $find . sl_tabletIcon('more', 'More actions', '', 'data-sheet="more" aria-haspopup="dialog"') . $new) ?>
<main class="tc">
<?php if ($mv): ?>
<section class="g">
<article class="pn s8 clip" aria-label="Map of what is on its way"><div class="map ts-map" style="aspect-ratio:2.03"><?= sl_tbMap($mv, $on, false, fn($m) => 'data-ts-pick="' . h($m['id']) . '" aria-pressed="' . ($m['id'] === $on ? 'true' : 'false') . '"') ?></div>
<?php foreach ($mv as $m): ?><div class="ts-ft" data-ts-of="<?= h($m['id']) ?>"<?= $m['id'] === $on ? '' : ' hidden' ?>><div><b style="font-size:18px"><?= h($m['name']) ?></b><small><?= h(sl_tbWay($m)) ?></small></div><div><small><?= $m['load'] !== '' ? 'Load' : 'Carrier' ?></small><b><?= h($m['load'] !== '' ? $m['load'] : ($m['who'] ?: 'Not set')) ?></b></div><div><small>On board</small><b><?= h($m['board'] ?: 'Not set') ?></b></div><div><small><?= h($m['etaL']) ?></small><b class="<?= $m['late'] ? 'dn' : '' ?>"><?= h($m['eta']) ?></b></div><a class="tbtn" href="<?= h($m['href']) ?>" data-tb-pane>Open</a></div><?php endforeach; ?></article>
<article class="pn s4 clip"><div class="ph in"><h2>Moving now</h2><?php if ($sched !== ''): ?><a class="lk" href="<?= h($sched) ?>">Schedule</a><?php else: ?><a class="lk" href="<?= h(sl_route('LiveTracking')) ?>">Track</a><?php endif; ?></div><div class="ts-mvl">
<?php foreach ($mv as $m): ?><button type="button" class="lr<?= $m['id'] === $on ? ' on' : '' ?>" data-ts-pick="<?= h($m['id']) ?>" aria-pressed="<?= $m['id'] === $on ? 'true' : 'false' ?>"><span class="gi<?= $m['late'] ? ' red' : ($m['mode'] === 'sea' ? ' blue' : '') ?>"><i class="ic i-<?= $m['mode'] === 'sea' ? 'ship' : 'plane' ?>" aria-hidden="true"></i></span><span class="tx"><b><?= h($m['name']) ?></b><small><?= h($m['sub']) ?></small><span class="bar"><i<?= $m['late'] ? ' class="r1"' : '' ?> style="width:<?= (int) $m['pct'] ?>%"></i></span></span><span class="rt"><span class="sl-pill <?= h($m['cls']) ?>"><?= h($m['word']) ?></span></span></button><?php endforeach; ?>
</div></article>
</section>
<?php endif; ?>
<?php if ($modes): ?>
<section class="pn"><div class="ph in"><h2>Where they are now</h2><?php if (count($modes) > 1): ?><div class="ts-seg" role="group" aria-label="Air or sea" data-tb-tabs><?php foreach ($modes as $i => $m): ?><button type="button" class="<?= $i ? '' : 'on' ?>" aria-pressed="<?= $i ? 'false' : 'true' ?>" aria-controls="ts-<?= $m ?>"><?= ucfirst($m) ?></button><?php endforeach; ?></div><?php endif; ?></div>
<?php foreach ($modes as $i => $m): $sum = max(1, array_sum(array_map(fn($g) => $at($m, $g), $groups))); ?>
<div class="ts-stg" id="ts-<?= $m ?>"<?= $i ? ' hidden' : '' ?>><?php foreach ($groups as $l => $g): $n = $at($m, $g); $u = $m === 'sea' ? sl_route('SeaPackages', ['status' => $g[0]]) : ($m === 'air' ? sl_route('AirShipments', ['status' => $g[0]]) : ''); ?><<?= $u !== '' && count($g) === 1 ? 'a href="' . h($u) . '"' : 'div' ?>><small><?= $l ?></small><b><?= sl_num($n) ?></b><div class="sqr c<?= [1 => 0, 3 => 2, 2 => 0, 6 => 3, 7 => 2][$g[0]] ?>" aria-hidden="true" title="<?= round($n / $sum * 100) ?>%"><?php for ($c = 0; $c < 10; $c++): ?><i<?= $c < ($n ? max(1, round($n / $sum * 10)) : 0) ? ' class="f"' : '' ?>></i><?php endfor; ?></div></<?= $u !== '' && count($g) === 1 ? 'a' : 'div' ?>><?php endforeach; ?></div>
<?php endforeach; ?></section>
<?php endif; ?>
<section class="g">
<article class="pn s5 clip"><div class="ph in"><h2>Stuck</h2><?php if (($ex = sl_deskPage('frex')) !== ''): ?><a class="lk" href="<?= h($ex) ?>">All problems</a><?php endif; ?></div><div style="padding:0 8px 10px">
<?php foreach (array_slice($d['todo'], 0, 6) as [$ic, $t, $s, $w, $c, $u]): ?><div class="lr"><span class="gi<?= $c === 'overdue' ? ' red' : '' ?>"><i class="ic i-<?= h($ic) ?>" aria-hidden="true"></i></span><span class="tx"><b><?= h($t) ?></b><small><?= h($s) ?></small></span><?php if ($u !== ''): ?><a class="tbtn" href="<?= h($u) ?>" aria-label="<?= h('Open: ' . $t) ?>"><?= $w === 'Price' || $w === 'Decide' ? h($w) : 'Open' ?></a><?php endif; ?></div><?php endforeach; ?>
<?php if (!$d['todo']): ?><div class="none"><i class="ic i-check" aria-hidden="true"></i><b>Nothing is stuck</b></div><?php endif; ?></div></article>
<article class="pn pad s7 pc"><div class="ph"><h2>Coming in and going out</h2><?php if (count($tabs) > 1): ?><div class="ts-seg" role="group" aria-label="What to show" data-tb-tabs><?php foreach (array_values($tabs) as $i => [$k, $l]): ?><button type="button" class="<?= $i ? '' : 'on' ?>" aria-pressed="<?= $i ? 'false' : 'true' ?>" aria-controls="ts-c<?= $i ?>"><?= $l ?></button><?php endforeach; ?></div><?php endif; ?></div>
<?php foreach (array_values($tabs) as $i => [$k, $l]): ?><div id="ts-c<?= $i ?>"<?= $i ? ' hidden' : '' ?>><?= sl_phoneDayGrid($charts[$k], false, true) ?></div><?php endforeach; ?>
<div class="kv c3" style="margin-top:auto"><div><small>Late</small><b class="<?= $d['late'] ? 'dn' : 'up' ?>"><?= $d['late'] && $d['lateHref'] !== '' ? '<a href="' . h($d['lateHref']) . '">' : '' ?><?= $d['late'] ? h(sl_num($d['late']) . ', ' . $d['lateNote']) : 'None' ?><?= $d['late'] && $d['lateHref'] !== '' ? '</a>' : '' ?></b></div><div><small>Waiting over 7 days</small><b><?= $d['old'] && $d['oldHref'] !== '' ? '<a href="' . h($d['oldHref']) . '">' . h(sl_num($d['old'])) . '</a>' : h(sl_num($d['old'])) ?></b></div><div><small>Riders out</small><b><?= $d['ridersHref'] !== '' ? '<a href="' . h($d['ridersHref']) . '">' : '' ?><?= h(sl_num($d['riders']) . ($d['onTime'] !== null ? ', ' . round($d['onTime']) . '% on time' : ' of ' . sl_num($d['ridersAll']))) ?><?= $d['ridersHref'] !== '' ? '</a>' : '' ?></b></div></div></article>
</section>
<section class="g">
<?php if ($cell): ?><article class="pn s7 clip"><div class="ph in"><h2>This month</h2></div><table class="tbl"><thead><tr><th><?= h('1 to ' . date('j F')) ?></th><?php foreach ($cell as $k => $x): ?><th class="n"><?= $k ?></th><?php endforeach; ?><?php if (count($cell) > 1): ?><th class="n">Both</th><?php endif; ?></tr></thead><tbody>
<?php foreach (cdp_financeEnabled() ? ['Registered', 'Delivered', 'Not paid'] : ['Registered', 'Delivered'] as $i => $l): ?><tr><td><?= $l ?></td><?php foreach ($cell as $x): ?><td class="n"><?= sl_num($x[$i]) ?></td><?php endforeach; ?><?php if (count($cell) > 1): ?><td class="n<?= $i === 2 ? ' wn' : '' ?>"><b style="font-weight:600"><?= sl_num(array_sum(array_column($cell, $i))) ?></b></td><?php endif; ?></tr><?php endforeach; ?></tbody></table></article><?php endif; ?>
<?php if ($d['tiles']): ?><nav class="til c3 <?= $cell ? 's5' : '' ?> ts-til" aria-label="Open"><?php foreach (array_slice($d['tiles'], 0, 6) as $i => $t): ?><a href="<?= h($t[0]) ?>"><span class="gi<?= $i > 1 ? ' plain' : ($i ? ' blue' : '') ?>"><i class="ic i-<?= h($t[1]) ?>" aria-hidden="true"></i></span><?= h($t[2]) ?></a><?php endforeach; ?></nav><?php endif; ?>
</section>
</main>
