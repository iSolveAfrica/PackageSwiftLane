<?php
/**
 * M-SmartRoute, M-RouteDetail and M-SmartRiders: Smart Routing on a staff phone (smart_routing.php). ?route=ID is one route,
 * ?view=riders the riders and vehicles, ?view=riders&rider=ID one rider. $d = sl_smartRoutingData() (views/sl/data/smart_routing.php).
 * Pieces: _sr.php. Script: dataJs/sl/phone/routing.js. Writes: ajax/sl/smart_routing_ajax.php.
 */
require_once CDP_ROOT . '/helpers/sl_mx.php';
require_once __DIR__ . '/_nb.php';
require_once __DIR__ . '/_e.php';
require_once __DIR__ . '/_sr.php';
$slPhone['tab'] = 'Routes';
$slPhone['scripts'] = array_merge((array) $slPhone['scripts'], SL_NB_SCRIPTS, ['dataJs/sl/phone/routing.js']);
$view = $d['view'] ?? 'overview';
echo '<link rel="stylesheet" href="' . h(cdp_asset('assets/swiftlane/pwa/phone-nb.css')) . '">' . sl_eCss() . rt_css();
$more = fn(string $t) => sl_phoneMore(array_merge(sl_phoneMayRows([['icon' => 'map', 'label' => 'Planner', 'sub' => 'Timeline and rules', 'href' => $d['urls']['planner']], ['icon' => 'users', 'label' => 'Dispatch board', 'href' => sl_route('RiderDispatch')], ['icon' => 'inbox', 'label' => 'Delivery requests', 'href' => sl_route('DeliveryDispatch')]]), sl_eMoreRows($t)));

if (empty($d['ready'])) {
    echo sl_phoneTop('Smart Routing', '', ['back' => sl_route('RiderDispatch')]) . '<main class="mx-body">' . sl_mxEmpty('route', 'Not set up yet', '', 'Open dispatch', sl_route('RiderDispatch')) . '</main>';
    return;
}
rt_sheets($d);
$views = '<nav class="rt-seg" aria-label="View"><a href="' . h($d['urls']['overview']) . '"' . ($view !== 'riders' ? ' class="on" aria-current="page"' : '') . '>' . rt_ic('route', 'ic-sm') . 'Routes</a><a href="' . h($d['urls']['riders']) . '"' . ($view === 'riders' ? ' class="on" aria-current="page"' : '') . '>' . rt_ic('scooter', 'ic-sm') . 'Riders and vehicles</a></nav>';

/* one route */
if ($view === 'route' && $det = $d['detail']):
    $r = $det['rider']; $sm = $det['summary']; $edit = $det['editable'];
    $open = $det['total'] - $det['doneN'];
    echo sl_phoneTop(rt_first($r['name']) . "\u{2019}s route", ($d['isToday'] ? 'Today' : sl_date($d['date'], 'D j M')) . ' · ' . $det['stLabel'], ['back' => $det['backUrl']], $more('Route')); ?>
<main class="mx-body">
<section class="mx-k c2">
<?= sl_nbKpi('route', 'Distance', h($sm['distance']), $sm['estimated'] ? 'estimated' : '') . sl_nbKpi('clock', 'Drive time', h($sm['drive']), rt_n($open, 'stop') . ' left') . sl_nbKpi('pin', 'Last stop', h($sm['finish'] ?: ($det['status'] === 'done' ? 'Done' : '–')), $det['stops'] ? (end($det['stops'])['area'] ?: end($det['stops'])['name']) : '') . ($d['finance'] ? sl_nbKpi('dollar', 'To collect', h($sm['cash'] ?: $d['currency'] . ' 0'), rt_n($det['pieces'], 'piece')) : sl_nbKpi('box', 'Pieces', sl_num($det['pieces']), $det['weight'])) ?>
</section>
<?php foreach ($det['alerts'] as $a) if ($a !== '') echo '<div class="rt-no2">' . rt_ic('alert') . '<span>' . h($a) . '</span></div>'; ?>
<?= sl_nbMap(rt_mapData($d), '', $r['name'] . ', ' . rt_n($det['total'], 'stop'), 230) ?>
<section class="rt-card">
<a class="rt-r" href="<?= h($r['viewUrl']) ?>"><?= rt_av($r) ?><span class="rt-tx"><b><?= h($r['name']) ?></b><small><?= h(implode(' · ', array_filter([$r['vehicle']['typeLabel'], $r['vehicle']['plate']]))) ?></small></span><span class="sl-pill <?= h($det['stCls']) ?>"><?= h($det['stLabel']) ?></span><?= rt_ic('right', 'ic-sm') ?></a>
<div class="rt-m2"><div><span><?= h($sm['load']['label']) ?><b><?= h($sm['load']['text']) ?></b></span><?= rt_bar($sm['load']) ?></div><div><span>Stops done<b><?= (int) $det['doneN'] ?> of <?= (int) $det['total'] ?></b></span><span class="rt-bar ok2"><i style="width:<?= $det['total'] ? (int) round($det['doneN'] / $det['total'] * 100) : 0 ?>%"></i></span></div></div>
<?php if ($edit): ?><div class="rt-bs"><?= rt_btn('Add stop', 'plus', '', 'type="button" data-sheet="rt-add" aria-haspopup="dialog"') ?><?php if ($open > 1) echo rt_act('reoptimise', ['route_id' => $det['id']], 'Shortest', 'wand'); if ($det['canChangeRider'] && $det['others']) echo rt_btn('Hand over', 'reply', '', 'type="button" data-sheet="rt-give" aria-haspopup="dialog"'); ?></div><?php endif; ?>
</section>
<?php if ($det['total'] > 4): ?><div class="rt-chips" role="group" aria-label="Stops" data-rt-of=".rt-tl"><?php foreach (array_filter(['all' => ['All', $det['total']], 'open' => ['To do', $open], 'done' => ['Done', $det['doneN']], 'late' => ['Late', $det['lateN']]], fn($x) => $x[1]) as $k => [$l, $n]): ?><button type="button" class="<?= $k === 'all' ? 'on' : '' ?>" aria-pressed="<?= $k === 'all' ? 'true' : 'false' ?>" data-rt-show="<?= $k ?>"><?= $l ?> <?= (int) $n ?></button><?php endforeach; ?></div><?php endif; ?>
<section class="rt-stops" aria-label="Stops"><?= rt_timeline($det) ?></section>
<section class="rt-card"><?= rt_sent($det) ?><?php if ($edit): ?><div class="rt-bs"><?php if (!$det['sent'] && !$det['saved']) echo rt_act('save_route', ['route_id' => $det['id']], 'Save', 'archive'); echo rt_act('send_route', ['route_id' => $det['id']], $det['sent'] ? 'Send again' : 'Send to ' . rt_first($r['name']), 'send', 'dark'); ?></div><?php endif; ?></section>
</main>
<?= rt_json($d) ?>
<?php return; endif;

/* one rider */
$sel = $view === 'riders' && !empty($_GET['rider']) && (int) $d['selRider'] === (int) ($d['rv']['sel']['id'] ?? 0) ? $d['rv']['sel'] : null;
if ($sel):
    rt_vehicleSheets($sel, true);
    $now = $sel['now']; $map = '';
    if ($now) $map = sl_nbMap(rt_miniMap($now, $sel), '', 'Route of ' . $sel['name'], 180);
    echo sl_phoneTop($sel['name'], $sel['vehicle']['typeLabel'] . ' · ' . $sel['state'], ['back' => $d['urls']['riders']], '<button type="button" class="mx-ib rt-fav" data-rt-fav="' . (int) $sel['id'] . '" aria-pressed="' . ($sel['fav'] ? 'true' : 'false') . '" aria-label="Favourite">' . rt_ic('star') . '</button>' . $more($sel['name'])); ?>
<main class="mx-body">
<div class="rt-bs"><?php if ($sel['tel']): ?><a class="rt-b" href="<?= h($sel['tel']) ?>"><?= rt_ic('phone') ?><span>Call</span></a><?php endif; if ($sel['wa']): ?><a class="rt-b" href="<?= h($sel['wa']) ?>" target="_blank" rel="noopener"><?= rt_ic('whatsapp') ?><span>WhatsApp</span></a><?php endif; ?><?= rt_btn($now ? 'Add stops' : 'Create route', 'route', 'dark', 'type="button" data-sheet="rt-create" aria-haspopup="dialog"') ?></div>
<?= rt_vehicleCard($sel['vehicle'], true) . rt_routes($now, $sel['earlier'], $map, $sel['history']) . rt_stats($sel['stats'], array_map(fn($x) => [$x['label'], str_replace('#sr-stats', '#rt-stats', $x['href']), $x['on'], $x['title']], $sel['ranges'])) ?>
</main>
<?= rt_json($d) ?>
<?php return; endif;

$rows = array_values($d['riders']); $kp = $d['kpis'];
echo sl_phoneTop('Smart Routing', $d['isToday'] ? sl_date($d['date'], 'l j F') : $d['dayWord'] . ', ' . sl_date($d['date'], 'j F'), ['back' => sl_route('RiderDispatch')], $more('Smart Routing')); ?>
<main class="mx-body">
<?= $views ?>
<?php if ($view === 'riders'): /* riders and vehicles */ ?>
<label class="rt-find"><?= rt_ic('search') ?><input type="search" data-rt-find="#rt-rv" placeholder="Rider, vehicle or plate" aria-label="Find a rider" autocomplete="off"></label>
<div id="rt-rv" style="display:contents"><?php foreach ($d['rv']['groups'] as $g) if ($g['rows']) echo rt_group($g); ?></div>
<?php if (!$d['rv']['count']) echo sl_mxEmpty('scooter', 'No riders yet', '', sl_phoneMayOpen(sl_route('Drivers')) ? 'Riders' : '', sl_route('Drivers')); ?>
<?php else: $onR = count(array_filter($rows, fn($r) => $r['routeId'])); $free = count(array_filter($rows, fn($r) => !$r['routeId'] && $r['status'] === 'available'));
$late = 0; foreach ($d['json']['map']['routes'] as $m) foreach ($m['stops'] as $s) if ($s['late'] && in_array($s['status'], ['pending', 'arrived'], true)) $late++; ?>
<?= rt_daySeg($d) ?>
<section class="mx-k c2">
<?= sl_nbKpi('box', 'Waiting', $kp['waiting'] ? '<span class="nb-r">' . sl_num($kp['waiting']) . '</span>' : '0', rt_n((int) array_sum(array_column($d['hold'], 'n')), 'piece')) . sl_nbKpi('scooter', 'On a route', sl_num($onR), rt_n($free, 'rider') . ' free') . sl_nbKpi('check', 'Delivered', sl_num($kp['done']), 'of ' . rt_n($kp['stops'], 'stop')) . sl_nbKpi('clock', 'Running late', $late ? '<span class="nb-r">' . $late . '</span>' : '0', $late === 1 ? 'stop' : 'stops') ?>
</section>
<?= rt_todo($d['todo'] ?? [], 3) ?>
<?php if (!$d['isPast']): ?><button type="button" class="rt-b dark wide" data-sheet="rt-create" aria-haspopup="dialog"><?= rt_ic('plus') ?><span>Create route</span></button><?php else: ?><div class="rt-no2"><?= rt_ic('lock') ?><span><?= h($d['notes'][0] ?? '') ?></span></div><?php endif; ?>
<?= sl_nbMap(rt_mapData($d), '', rt_n($kp['routes'], 'route') . ', ' . $kp['waiting'] . ' waiting', 250) ?>
<?php if ($rows): ?>
<div class="rt-chips" role="group" aria-label="Riders" data-rt-of="#rt-riders"><?php foreach (array_filter(['all' => ['All', count($rows)], 'trip' => ['On trip', $d['counts']['trip'] ?? 0], 'planned' => ['Planned', $d['counts']['planned'] ?? 0], 'available' => ['Free', $d['counts']['available'] ?? 0], 'off' => ['Off', $d['counts']['off'] ?? 0]], fn($x) => $x[1]) as $k => [$l, $n]): ?><button type="button" class="<?= $k === 'all' ? 'on' : '' ?>" aria-pressed="<?= $k === 'all' ? 'true' : 'false' ?>" data-rt-show="<?= $k ?>"><?= $l ?> <?= (int) $n ?></button><?php endforeach; ?></div>
<section class="rt-riders" id="rt-riders" aria-label="Riders"><?php foreach ($rows as $r) echo rt_riderRow($r, $r['routeUrl'] ?: $r['viewUrl']); ?></section>
<?php else: echo sl_mxEmpty('scooter', 'No riders yet', '', sl_phoneMayOpen(sl_route('Drivers')) ? 'Riders' : '', sl_route('Drivers')); endif; endif; ?>
</main>
<?= rt_json($d) ?>
