<?php
/**
 * T-SmartRoute and T-SmartRiders: Smart Routing on a tablet (smart_routing.php). Riders, map and the chosen route side by side;
 * ?view=riders shows the riders beside one rider's vehicle, routes and time. $d = sl_smartRoutingData() (views/sl/data/smart_routing.php).
 * Pieces: views/sl/phone/_sr.php. Scripts: dataJs/sl/phone/routing.js and ops.js. Writes: ajax/sl/smart_routing_ajax.php.
 */
require_once CDP_ROOT . '/helpers/sl_mx.php';
require_once CDP_ROOT . '/views/sl/phone/_nb.php';
require_once CDP_ROOT . '/views/sl/phone/_sr.php';
require_once __DIR__ . '/_opmap.php';
$slPhone['tab'] = 'Routes';
$slPhone['scripts'] = array_merge((array) $slPhone['scripts'], ['assets/swiftlane/route-map.js', 'dataJs/sl/tablet/ops.js', 'dataJs/sl/phone/charts.js', 'dataJs/sl/phone/routing.js']);
$view = $d['view'] ?? 'overview';
echo '<link rel="stylesheet" href="' . h(cdp_asset('assets/swiftlane/pwa/tablet/ops.css')) . '">' . rt_css();
if (empty($d['ready'])) {
    echo sl_tabletTop('Smart Routing', '', ''); ?><main class="tc fit"><section class="pn"><div class="none" style="height:100%"><i class="ic i-route" aria-hidden="true"></i><b>Not set up yet</b></div></section></main><?php
    return;
}
rt_sheets($d);
$riders = array_values($d['riders']); $kp = $d['kpis'];
sl_phoneSheet('more', 'More actions', implode('', array_map('sl_phoneSheetRow', sl_phoneMayRows([['icon' => 'map', 'label' => 'Planner', 'sub' => 'Timeline and rules', 'href' => $d['urls']['planner']], ['icon' => 'users', 'label' => 'Dispatch board', 'href' => sl_route('RiderDispatch')], ['icon' => 'inbox', 'label' => 'Delivery requests', 'href' => sl_route('DeliveryDispatch')]]))));
$views = '<nav class="op-seg" aria-label="View"><a href="' . h($d['urls']['overview']) . '"' . ($view !== 'riders' ? ' class="on" aria-current="page"' : '') . '>Routes</a><a href="' . h($d['urls']['riders']) . '"' . ($view === 'riders' ? ' class="on" aria-current="page"' : '') . '>Riders and vehicles</a></nav>';
$act = $views . sl_tabletIcon('more', 'More actions', '', 'data-sheet="more" aria-haspopup="dialog"') . ($d['isPast'] ? '' : '<button type="button" class="tbtn pri" data-sheet="rt-create" aria-haspopup="dialog">' . rt_ic('plus') . 'Create route</button>');
$find = '<label class="rt-find">' . rt_ic('search') . '<input type="search" data-rt-find="#rt-list" placeholder="Rider, vehicle or plate" aria-label="Find a rider" autocomplete="off"></label>';
$day = $d['isToday'] ? 'Today' : sl_date($d['date'], 'D j M');

if ($view === 'riders'): $sel = $d['rv']['sel']; if ($sel) rt_vehicleSheets($sel, true);
$d['sub'] = rt_n((int) $d['rv']['count'], 'rider'); echo sl_tabletTop('Smart Routing', $d['sub'], $act); ?>
<main class="tc fit"><div class="rt-two2">
<section class="pn tl" aria-label="Riders" data-tb-part="list"><div class="rt-pane" style="padding-top:16px" data-tb-scroll="rows"><?= $find ?><div id="rt-list" style="display:contents"><?php foreach ($d['rv']['groups'] as $g) if ($g['rows']) echo rt_group($g, 'data-tb-swap data-tb-drill', (int) ($sel['id'] ?? 0)); ?></div><?php if (!$sel): ?><?= sl_tabNone('wheel', 'No riders yet', sl_phoneMayOpen(sl_route('InviteStaff')) ? 'Add rider' : '', sl_route('InviteStaff')) ?><?php endif; ?></div></section>
<div class="rt-page" data-tb-part="rider"><?php if ($sel): $now = $sel['now']; ?>
<section class="rt-card rt-who1" style="flex-direction:row" aria-label="<?= h($sel['name']) ?>"><button type="button" class="mx-ib rt-up" data-tb-list aria-label="Back to the list"><?= rt_ic('left') ?></button><?= rt_av($sel, 'big') ?><span class="rt-tx"><b><?= h($sel['name']) ?></b><small><?= h(implode(' · ', array_filter([$sel['state'], $sel['phone'], $sel['zone']]))) ?></small></span>
<button type="button" class="mx-ib rt-fav" data-rt-fav="<?= (int) $sel['id'] ?>" aria-pressed="<?= $sel['fav'] ? 'true' : 'false' ?>" aria-label="Favourite"><?= rt_ic('star') ?></button><?php if ($sel['tel']): ?><a class="mx-ib" href="<?= h($sel['tel']) ?>" aria-label="Call"><?= rt_ic('phone') ?></a><?php endif; if ($sel['wa']): ?><a class="mx-ib" href="<?= h($sel['wa']) ?>" target="_blank" rel="noopener" aria-label="WhatsApp"><?= rt_ic('whatsapp') ?></a><?php endif; ?></section>
<div class="rt-col"><?= rt_vehicleCard($sel['vehicle'], true) . rt_routes($now, $sel['earlier'], $now ? sl_opMap(rt_miniMap($now, $sel), 'Route of ' . $sel['name']) : '', $sel['history']) ?></div>
<div class="rt-col"><?= rt_stats($sel['stats'], array_map(fn($x) => [$x['label'], str_replace('#sr-stats', '', $x['href']), $x['on'], $x['title']], $sel['ranges']), 'data-tb-swap') ?></div>
<?php endif; ?></div>
<div hidden data-tb-part="json"><?= rt_json($d) ?></div>
</div></main>
<?php return; endif;

$det = $d['detail'];
$edit = $det && $det['editable'];
$load = '';
$d['sub'] = $day . ' · ' . rt_n($kp['routes'], 'route') . ', ' . $kp['done'] . ' of ' . rt_n($kp['stops'], 'stop') . ' done'; // the script puts it in the top bar after a swap
echo sl_tabletTop('Smart Routing', $d['sub'], $act); ?>
<main class="tc fit"><div class="op-live op-rte">
<section class="pn tl op-l1" aria-label="Riders" data-tb-part="list"><div class="rt-pane" style="padding-top:16px" data-tb-scroll="rows"><?= rt_daySeg($d) . $find ?>
<div class="rt-riders" id="rt-list"><?php foreach ($riders as $r) echo rt_riderRow($r, $r['routeUrl'] ?: $r['viewUrl'], $r['routeUrl'] ? 'data-tb-swap' : '', $det && (int) $det['rider']['id'] === (int) $r['id']); ?></div><?php if (!$riders): ?><?= sl_tabNone('wheel', 'No riders yet', sl_phoneMayOpen(sl_route('InviteStaff')) ? 'Add rider' : '', sl_route('InviteStaff')) ?><?php endif; ?></div></section>
<section class="pn op-l2" aria-label="Map" data-tb-part="map"><div class="op-l2m"><?= sl_opMap(rt_mapData($d), $det ? 'Route of ' . $det['rider']['name'] . ', ' . rt_n($det['total'], 'stop') : rt_n($kp['routes'], 'route') . ', ' . $kp['waiting'] . ' waiting') ?></div>
<div class="op-fig rt-fig"><?php $late = 0; if (!$det) foreach ($d['json']['map']['routes'] as $m) foreach ($m['stops'] as $s) if ($s['late'] && in_array($s['status'], ['pending', 'arrived'], true)) $late++;
foreach ($det ? [['Distance', $det['summary']['distance']], ['Drive time', $det['summary']['drive']], ['Last stop', $det['summary']['finish'] ?: '–'], $d['finance'] ? ['To collect', $det['summary']['cash'] ?: $d['currency'] . ' 0'] : ['Weight', $det['weight']]] : [['Waiting', $kp['waiting']], ['On a route', count(array_filter($riders, fn($r) => $r['routeId']))], ['Delivered', $kp['done'] . ' of ' . $kp['stops']], ['Running late', $late]] as $x): ?><div><small><?= h($x[0]) ?></small><b><?= h((string) $x[1]) ?></b></div><?php endforeach; ?></div></section>
<section class="pn tl op-l3 op-show" aria-label="<?= $det ? 'Route' : 'Needs you' ?>" data-tb-part="stops">
<?php if ($det): $r = $det['rider']; $sm = $det['summary']; $open = $det['total'] - $det['doneN']; ?>
<div class="op-rh"><a class="mx-ib" href="<?= h($d['isToday'] ? sl_route('SmartRouting') : sl_route('SmartRouting', ['date' => $d['date']])) ?>" data-tb-swap aria-label="Back to the day"><?= rt_ic('left') ?></a><a class="tx" href="<?= h($r['viewUrl']) ?>"><b><?= h($r['name']) ?></b><small><?= h(implode(' · ', array_filter([$r['vehicle']['typeLabel'], $r['vehicle']['plate']]))) ?></small></a><span class="sl-pill <?= h($det['stCls']) ?>"><?= h($det['stLabel']) ?></span></div>
<div class="rt-pane" data-tb-scroll="stops">
<div class="rt-m2"><div><span><?= h($sm['load']['label']) ?><b><?= h($sm['load']['text']) ?></b></span><?= rt_bar($sm['load']) ?></div><div><span>Stops done<b><?= (int) $det['doneN'] ?> of <?= (int) $det['total'] ?></b></span><span class="rt-bar ok2"><i style="width:<?= $det['total'] ? (int) round($det['doneN'] / $det['total'] * 100) : 0 ?>%"></i></span></div></div>
<?php if ($edit): ?><div class="rt-bs"><?= rt_btn('Add', 'plus', '', 'type="button" data-sheet="rt-add" aria-haspopup="dialog"') ?><?php if ($open > 1) echo rt_act('reoptimise', ['route_id' => $det['id']], 'Shortest', 'wand'); if ($det['canChangeRider'] && $det['others']) echo rt_btn('Hand over', 'reply', '', 'type="button" data-sheet="rt-give" aria-haspopup="dialog"'); ?></div><?php endif; ?>
<?php foreach ($det['alerts'] as $a) if ($a !== '') echo '<div class="rt-no2">' . rt_ic('alert') . '<span>' . h($a) . '</span></div>'; ?>
<?= rt_timeline($det) ?></div>
<div class="rt-foot2"><?= rt_sent($det) ?><?php if ($edit): ?><div class="rt-bs"><?php if (!$det['sent'] && !$det['saved']) echo rt_act('save_route', ['route_id' => $det['id']], 'Save', 'archive'); echo rt_act('send_route', ['route_id' => $det['id']], $det['sent'] ? 'Send again' : 'Send to ' . rt_first($r['name']), 'send', 'dark'); ?></div><?php endif; ?></div>
<?php else: ?>
<div class="op-rh"><span class="tx"><b><?= $d['isPast'] ? h($day) : 'Needs you' ?></b></span></div>
<div class="rt-pane"><?php if (!empty($d['todo'])) echo rt_todo($d['todo'], 12); elseif ($d['isPast']) echo '<div class="rt-no2">' . rt_ic('lock') . '<span>' . h($d['notes'][0] ?? '') . '</span></div>'; else echo '<div class="none"><i class="ic i-check" aria-hidden="true"></i><b>All on its way</b></div>'; ?>
<?php foreach ($d['unplaceable'] as $u): ?><a class="rt-r" href="<?= h(sl_route('DeliveryTracking', ['sel' => $u['id']])) ?>"><span class="rt-ti red"><?= rt_ic('pin') ?></span><span class="rt-tx"><b><?= h($u['name'] ?: 'Delivery ' . $u['id']) ?></b><small><?= h(ucfirst($u['reason'])) ?></small></span><?= rt_ic('right', 'ic-sm') ?></a><?php endforeach; ?></div>
<?php endif; ?></section>
<div hidden data-tb-part="json"><?= rt_json($d) ?></div>
</div></main>
