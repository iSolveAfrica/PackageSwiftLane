<?php
/**
 * M-SmartRoute / M-RouteDetail: Smart Routing on a staff phone (smart_routing.php; ?route=ID opens one rider's
 * route = the "Route details" screen; ?view=riders = riders and vehicles). $d = sl_smartRoutingData()
 * (views/sl/data/smart_routing.php), the web page's data. Writes go to ajax/sl/smart_routing_ajax.php with the
 * web page's ops (create_route, reoptimise, send_route, remove_stop, change_rider) through data-sl-form / data-sl-action.
 */
require_once CDP_ROOT . '/helpers/sl_mx.php';
require_once __DIR__ . '/_nb.php';
require_once __DIR__ . '/_e.php';
$slPhone['tab'] = 'Menu';
$ajax = $d['ajax'];
$fin = !empty($d['finance']);
$cur = (string) ($d['currency'] ?? '');
$riders = array_values($d['riders'] ?? []);
$det = $d['detail'] ?? null;
$view = $d['view'] ?? 'overview';
$dateQ = $d['isToday'] ? null : $d['date'];
$self = sl_route('SmartRouting');
$kp = $d['kpis'] ?? ['waiting' => 0, 'routes' => 0, 'stops' => 0, 'done' => 0];
$active = count(array_filter($riders, fn($r) => !in_array($r['status'], ['off', 'suspended'], true)));
$onRoutes = count(array_filter($riders, fn($r) => $r['routeId'] > 0));
$slPhone['scripts'] = array_merge((array) $slPhone['scripts'], SL_NB_SCRIPTS);
$groupLabels = ['onway' => 'On trip', 'loading' => 'Loading', 'waiting' => 'Waiting', 'assigned' => 'Route planned', 'available' => 'Available', 'off' => 'Off shift', 'suspended' => 'Suspended'];
$notes = (array) ($d['notes'] ?? []);
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-nb.css')) ?>">
<?= sl_eCss() ?>
<?php if ($view === 'route' && $det): /* ───────── M-RouteDetail: one rider's route ───────── */
$rd = $det['rider']; $sm = $det['summary']; $load = $sm['load'] ?? null;
$mapCfg = ['depot' => $d['json']['map']['depot'] ?? null, 'routes' => array_values(array_filter($d['json']['map']['routes'] ?? [], fn($mr) => (int) $mr['id'] === (int) $det['id'])), 'riders' => $det['pos'] ? [['id' => $rd['id'], 'name' => $rd['name'], 'lat' => $det['pos']['lat'], 'lng' => $det['pos']['lng'], 'color' => $rd['color'], 'status' => $det['status']]] : []];
$stops = $det['stops'];
$lateStops = array_filter($stops, fn($s) => $s['late']);
$editable = !empty($det['editable']);
$mov = array_values(array_map(fn($s) => (int) $s['id'], array_filter($stops, fn($s) => !empty($s['movable']))));
?>
<?= sl_phoneTop('Route details', $rd['name'] . ' · ' . (in_array($d['dayWord'], ['Today', 'Tomorrow', 'Yesterday'], true) ? strtolower($d['dayWord']) : $d['dayWord']) . ' · ' . count($stops) . ' stop' . (count($stops) === 1 ? '' : 's'), ['back' => sl_url(['route' => null, 'rider' => $rd['id']])], sl_phoneMore(sl_eMoreRows('Route details · ' . $rd['name']))) ?>
<main class="mx-body">
<section class="mx-k c2">
<?= sl_nbKpi('route', 'Distance', h($sm['distance'] ?: '—'), !empty($sm['estimated']) ? 'estimated · straight line × road factor' : 'road distance', '') ?>
<?= sl_nbKpi('clock', 'Drive time', h($sm['drive'] ?: '—'), 'plus a stop at each address') ?>
<?= sl_nbKpi('pin', 'Last stop', h($sm['finish'] ?: ($det['status'] === 'done' ? 'Done' : '—')), $stops ? h(end($stops)['area'] ?: end($stops)['name']) : 'no stops yet') ?>
<?= $fin ? sl_nbKpi('dollar', 'To collect', h($sm['cash'] ?: ($cur ? $cur . ' 0' : '0')), count(array_filter($stops, fn($s) => $s['open'])) . ' open stop' . (count(array_filter($stops, fn($s) => $s['open'])) === 1 ? '' : 's')) : sl_nbKpi('box', 'Pieces', (string) array_sum(array_column($stops, 'n')), round(array_sum(array_column($stops, 'kg')), 1) . ' kg on the route') ?>
</section>
<?= sl_nbMap($mapCfg, '', $rd['name'] . '’s route: ' . count($stops) . ' stops, ' . (int) $det['doneN'] . ' delivered', 200) ?>
<section class="mx-card mx-mts">
<?php if ($load): $lp = (int) ($load['pct'] ?? $load['max'] ?? 0); ?><div class="mx-mt"><div><span>Vehicle load · <?= h(strtolower($rd['vehicle']['typeLabel'])) ?><?= $rd['vehicle']['max_kg'] ? ' ' . h(rtrim(rtrim(number_format($rd['vehicle']['max_kg'], 1), '0'), '.')) . ' kg' : '' ?></span><b><?= h($load['text'] ?? ($lp . '%')) ?></b></div><span class="mx-trk"><i class="<?= $lp > 100 ? 'bad' : ($lp > 85 ? 'warn' : 'or') ?>" style="width:<?= min(100, max(2, $lp)) ?>%"></i></span></div><?php endif; ?>
<div class="mx-mt"><div><span>Stops done</span><b><?= (int) $det['doneN'] ?> of <?= (int) $det['total'] ?></b></div><span class="mx-trk"><i class="ok" style="width:<?= $det['total'] ? max(2, (int) round($det['doneN'] / $det['total'] * 100)) : 0 ?>%"></i></span></div>
</section>
<?php foreach ($det['alerts'] as $a): ?><div class="mx-ban warn"><i class="ic ic-sm i-alert" aria-hidden="true"></i><span><?= h($a) ?></span></div><?php endforeach; ?>
<?php if ($lateStops && !$det['alerts']): ?><div class="mx-ban warn"><i class="ic ic-sm i-alert" aria-hidden="true"></i><span><?= count($lateStops) ?> stop<?= count($lateStops) === 1 ? ' is' : 's are' ?> planned after the time the customer asked for. Move earlier or tell the customer.</span></div><?php endif; ?>
<nav class="mx-seg" role="tablist" aria-label="Stops"><button type="button" role="tab" aria-selected="true" class="on" data-nb-filter="all" data-nb-scope="#stops">All stops</button><button type="button" role="tab" aria-selected="false" data-nb-filter="open" data-nb-scope="#stops">Still to do</button><button type="button" role="tab" aria-selected="false" data-nb-filter="done" data-nb-scope="#stops">Finished</button><button type="button" role="tab" aria-selected="false" data-nb-filter="late" data-nb-scope="#stops">Running late</button></nav>
<ol class="nb-stops" id="stops">
<li class="nb-stop <?= $det['start']['left'] ? 'done' : '' ?> start"><span class="nb-sn"><i class="ic ic-sm i-warehouse" aria-hidden="true"></i></span><div class="nb-sb2"><div class="nb-sh"><span class="mx-rm"><b>Start place · <?= h($det['start']['label']) ?></b><small><?= $det['start']['left'] ? 'Left ' : 'Leaves ' ?><?= h($det['start']['time']) ?><?= $det['lastPing'] !== '' ? ' · last ping ' . h($det['lastPing']) : '' ?></small></span></div></div></li>
<?php $curStop = null; foreach ($stops as $s): if ($curStop === null && $s['open']) $curStop = $s['id'];
$k = trim(($s['done'] ? 'done' : 'open') . ($s['late'] ? ' late' : ''));
$pillL = ['delivered' => ['Delivered', 'delivered'], 'failed' => ['Failed', 'overdue'], 'returned' => ['Returned', 'pending'], 'arrived' => ['Rider is here', 'transit'], 'pending' => ['Planned', 'plain']][$s['status']] ?? [ucfirst($s['status']), 'plain']; ?>
<li class="nb-stop <?= $s['done'] ? 'done' : ($s['status'] === 'arrived' || $s['id'] === $curStop ? 'cur' : '') ?><?= $s['late'] ? ' late' : '' ?>" data-nb-k="<?= h($k) ?>"><span class="nb-sn"><?= $s['done'] ? '<i class="ic ic-sm i-' . ($s['status'] === 'delivered' ? 'check' : 'x') . '" aria-hidden="true"></i>' : (int) $s['seq'] ?></span>
<div class="nb-sb2"><a class="nb-sh" href="<?= h(sl_route('DeliveryTracking', ['sel' => $s['request_id']])) ?>"><span class="mx-rm"><b><?= h($s['name']) ?></b><small><?= h(implode(' · ', array_filter([$s['area'] ?: $s['address'], (int) $s['request_id'] ? '#' . $s['request_id'] : '', $s['n'] ? $s['n'] . ' pc' : '']))) ?></small></span><span class="mx-rr"><span class="sl-pill <?= h($pillL[1]) ?>"><?= h($pillL[0]) ?></span><small><?= $s['done'] ? h($s['time']) : ($s['time'] !== '' ? 'ETA ' . h($s['time']) : '') ?></small></span></a>
<?php if ($s['status'] === 'delivered'): ?><div class="nb-pod"><div class="nb-podh"><i class="ic ic-sm i-check" aria-hidden="true"></i><b>Proof of delivery</b><small>Delivered <?= h($s['time']) ?><?= $s['hasNote'] ? ' · note on file' : '' ?></small></div><div class="nb-podk"><span><a href="<?= h(sl_route('DeliveryTracking', ['sel' => $s['request_id']])) ?>">Open the delivery for the photo, signature and code</a></span></div></div><?php endif; ?>
<?php if ($s['status'] === 'failed' && $s['fail'] !== ''): ?><div class="nb-tags"><span class="nb-tag bad"><?= h($s['fail']) ?></span></div><?php endif; ?>
<?php if ($s['status'] === 'arrived'): ?><div class="nb-tags"><span class="nb-tag cur">Rider is at this stop</span></div><?php endif; ?>
<?php if ($s['late'] || $s['window'] !== ''): ?><div class="nb-tags"><?php if ($s['late']): ?><span class="nb-tag bad">Late</span><?php endif; ?><?php if ($s['window'] !== ''): ?><span class="nb-tag">Asked <?= h($s['window']) ?></span><?php endif; ?></div><?php endif; ?>
<?php if ($editable && $s['movable'] && count($mov) > 1): $mi = array_search((int) $s['id'], $mov, true); ?><div class="nb-tags e-mv"><?php foreach ([['up', -1, 'earlier'], ['down', 1, 'later']] as [$ic, $by, $w]): if (!isset($mov[$mi + $by])) continue; $ord = $mov; $ord[$mi] = $mov[$mi + $by]; $ord[$mi + $by] = $mov[$mi]; ?><form data-sl-form data-sl-reload method="post" action="<?= h($ajax) ?>"><input type="hidden" name="op" value="reorder"><input type="hidden" name="route_id" value="<?= (int) $det['id'] ?>"><?php foreach ($ord as $oid): ?><input type="hidden" name="stop_ids[]" value="<?= (int) $oid ?>"><?php endforeach; ?><button type="submit" class="mx-ib" aria-label="Visit <?= h($s['name']) ?> <?= $w ?>"><i class="ic ic-sm i-<?= $ic === 'up' ? 'up' : 'down' ?>" aria-hidden="true"></i></button></form><?php endforeach; ?><?php if ($s['removable']): ?><button type="button" class="nb-tag nb-tagbtn" data-sl-action="<?= h($ajax) ?>" data-p-op="remove_stop" data-p-route_id="<?= (int) $det['id'] ?>" data-p-stop_id="<?= (int) $s['id'] ?>" data-sl-confirm="Take <?= h($s['name']) ?> off this route? The delivery waits for a rider again." data-sl-reload>Remove from route</button><?php endif; ?></div>
<?php elseif ($editable && $s['removable']): ?><div class="nb-tags"><button type="button" class="nb-tag nb-tagbtn" data-sl-action="<?= h($ajax) ?>" data-p-op="remove_stop" data-p-route_id="<?= (int) $det['id'] ?>" data-p-stop_id="<?= (int) $s['id'] ?>" data-sl-confirm="Take <?= h($s['name']) ?> off this route? The delivery waits for a rider again." data-sl-reload>Remove from route</button></div><?php endif; ?>
</div></li>
<?php endforeach; ?>
<?php if (!$stops): ?><li class="nb-stop"><span class="nb-sn">0</span><div class="nb-sb2"><div class="nb-sh"><span class="mx-rm"><b>No stops yet</b><small>Add a waiting delivery below.</small></span></div></div></li><?php endif; ?>
</ol>
<p class="mx-note"><?= $editable ? 'Use the arrows to change the order; "Optimise order" asks the route engine for the shortest order and updates the arrival times.' : 'This route is finished or in the past: it can be looked at but not changed.' ?></p>
<section class="mx-act c4">
<?php if ($editable): ?><button type="button" data-sl-action="<?= h($ajax) ?>" data-p-op="reoptimise" data-p-route_id="<?= (int) $det['id'] ?>" data-sl-reload><span><i class="ic i-wand" aria-hidden="true"></i></span><small>Optimise order</small></button><?php endif; ?>
<?php if ($editable && $d['hold']): ?><a href="#addstop"><span><i class="ic i-plus" aria-hidden="true"></i></span><small>Add a stop</small></a><?php endif; ?>
<?php if (sl_phoneMayOpen(sl_route('RiderDetail'))): ?><a href="<?= h(sl_route('RiderDetail', ['id' => $rd['id']])) ?>"><span><i class="ic i-user" aria-hidden="true"></i></span><small>View rider</small></a><?php endif; ?>
<?php if ($editable): ?><button type="button" data-sl-action="<?= h($ajax) ?>" data-p-op="send_route" data-p-route_id="<?= (int) $det['id'] ?>" data-sl-confirm="Send this route to <?= h($rd['name']) ?> now?" data-sl-reload><span><i class="ic i-send" aria-hidden="true"></i></span><small>Send to rider</small></button><?php endif; ?>
</section>
<?php if ($editable && !empty($det['canChangeRider']) && $det['others']): ?>
<form class="mx-card mx-form" data-sl-form action="<?= h($ajax) ?>" data-sl-reload><input type="hidden" name="op" value="change_rider"><input type="hidden" name="route_id" value="<?= (int) $det['id'] ?>">
<label class="mx-f"><small>Hand the route to</small><select class="mx-in" name="rider_id"><?php foreach ($det['others'] as $o): ?><option value="<?= (int) $o['id'] ?>"><?= h($o['name']) ?> · <?= h($o['stLabel']) ?></option><?php endforeach; ?></select></label>
<button type="submit" class="mx-btn sec">Hand over</button></form>
<?php elseif ($det['status'] !== 'planned' && $det['status'] !== 'done'): ?><div class="mx-ban info"><i class="ic ic-sm i-lock" aria-hidden="true"></i><span>The rider has started, so the route cannot be handed to someone else. Stops not yet picked up can still be removed.</span></div><?php endif; ?>
<?php if ($editable && $d['hold']): ?>
<span id="addstop"></span>
<?= sl_mxSec('Add a stop', count($d['hold']) . ' waiting', '#addstop') ?>
<section class="mx-card mx-list">
<?php foreach (array_slice($d['hold'], 0, 12) as $u): ?><div class="mx-row"><span class="mx-li"><i class="ic i-box" aria-hidden="true"></i></span><span class="mx-rm"><b>#<?= (int) $u['id'] ?> · <?= h($u['name']) ?></b><small><?= h(implode(' · ', array_filter([$u['area'], $u['n'] . ' pc', $u['kg'] . ' kg', $u['money']]))) ?></small></span><span class="mx-rr"><button type="button" class="nb-sb" data-sl-action="<?= h($ajax) ?>" data-p-op="add_stop" data-p-route_id="<?= (int) $det['id'] ?>" data-p-request_id="<?= (int) $u['id'] ?>" data-sl-reload>Add</button></span></div><?php endforeach; ?>
</section>
<?php endif; ?>
<?= sl_mxSec('Messages and events') ?>
<section class="mx-card"><ol class="mx-tl">
<?php if ($det['sent']): ?><li class="done"><span class="mx-td"><i class="ic ic-sm i-send" aria-hidden="true"></i></span><div><b>Route sent to <?= h(explode(' ', $rd['name'])[0]) ?><?= $det['sent']['channels'] ? ' on ' . h(implode(', ', array_map(fn($c) => is_array($c) ? ($c['label'] ?? '') : (string) $c, (array) $det['sent']['channels']))) : '' ?></b><small>Sent by <?= h($det['sent']['by']) ?> · <?= h($det['sent']['at']) ?> · <?= (int) $det['sent']['stops'] ?> stops<?= $det['sent']['changed'] ? ' · changed since' : '' ?></small></div></li><?php endif; ?>
<?php if ($det['saved']): ?><li class="done"><span class="mx-td"><i class="ic ic-sm i-archive" aria-hidden="true"></i></span><div><b>Saved as a draft</b><small>By <?= h($det['saved']['by']) ?> · <?= h($det['saved']['at']) ?></small></div></li><?php endif; ?>
<?php if (in_array($det['status'], ['loading', 'onroute', 'done'], true)): ?><li class="done"><span class="mx-td"><i class="ic ic-sm i-box" aria-hidden="true"></i></span><div><b><?= h(explode(' ', $rd['name'])[0]) ?> loaded the <?= h(strtolower($rd['vehicle']['typeLabel'])) ?></b><small>rider app</small></div></li><?php endif; ?>
<?php if (in_array($det['status'], ['onroute', 'done'], true)): ?><li class="<?= $det['status'] === 'done' ? 'done' : 'cur' ?>"><span class="mx-td"><i class="ic ic-sm i-play" aria-hidden="true"></i></span><div><b>Started the route</b><small><?= h($det['start']['time']) ?></small></div></li><?php endif; ?>
<?php if ($det['status'] === 'done'): ?><li class="done"><span class="mx-td"><i class="ic ic-sm i-check" aria-hidden="true"></i></span><div><b>Route finished</b><small><?= (int) $det['doneN'] ?> of <?= (int) $det['total'] ?> stops done</small></div></li><?php endif; ?>
<?php if (!$det['sent'] && !$det['saved'] && $det['status'] === 'planned'): ?><li><span class="mx-td"><i class="ic ic-sm i-clock" aria-hidden="true"></i></span><div><b>Not sent to the rider yet</b><small>Use "Send to rider" when the order is right.</small></div></li><?php endif; ?>
</ol></section>
<div class="mx-btns"><?php if ($editable): ?><button type="button" class="mx-btn" data-sl-action="<?= h($ajax) ?>" data-p-op="reoptimise" data-p-route_id="<?= (int) $det['id'] ?>" data-sl-reload><i class="ic ic-sm i-wand" aria-hidden="true"></i>Optimise order</button><?php endif; ?><a class="mx-btn sec" href="<?= h(sl_route('RiderTracking', ['rider' => $rd['id']])) ?>">Track live</a></div>
</main>
<?php else: /* ───────── M-SmartRoute: routing overview / riders and vehicles ───────── */
$ridersView = $view === 'riders';
$rv = $d['rv'] ?? null;
$selR = null;
foreach ($riders as $r) if ($r['sel']) $selR = $r;
if (!$selR) foreach ($riders as $r) if ($r['routeId']) { $selR = $r; break; }
if (!$selR && $riders) $selR = $riders[0];
$mapCfg = ['depot' => $d['json']['map']['depot'] ?? null, 'routes' => $d['json']['map']['routes'] ?? [], 'stops' => array_map(fn($u) => $u + ['color' => '#A9A8A2'], $d['json']['map']['unassigned'] ?? []), 'riders' => array_values(array_filter(array_map(fn($mr) => $mr['pos'] ? ['id' => $mr['driver_id'], 'name' => $mr['name'], 'lat' => $mr['pos']['lat'], 'lng' => $mr['pos']['lng'], 'color' => $mr['color'], 'status' => $mr['status']] : null, $d['json']['map']['routes'] ?? [])))];
$legend = '<div class="mx-dmeta">';
foreach (array_slice($d['json']['map']['routes'] ?? [], 0, 4) as $mr) $legend .= '<span><i style="background:' . h($mr['color']) . '"></i>' . h(explode(' ', $mr['name'])[0]) . '</span>';
$legend .= '<span><i style="background:#A9A8A2"></i>Waiting (' . count($d['hold']) . ')</span></div>';
$filterKey = (string) ($_GET['g'] ?? 'all');
$waitingPcs = array_sum(array_column($d['hold'], 'n'));
?>
<?= sl_phoneTop('Smart Routing', $d['dayWord'] . ' · ' . sl_date($d['date'], 'D j M'), ['back' => 'menu.php'], sl_phoneMore(sl_eMoreRows('Smart Routing'))) ?>
<main class="mx-body">
<?php if (empty($d['ready'])): ?>
<?= sl_mxEmpty('route', 'Smart Routing is not ready', 'Its tables could not be created. Ask a developer to run the delivery migrations.') ?>
<?php else: ?>
<section class="mx-k c2">
<?= sl_nbKpi('scooter', 'Riders on routes', sl_num($onRoutes), 'of ' . $active . ' active') ?>
<?= sl_nbKpi('box', 'Waiting on routes', $kp['waiting'] ? '<span class="nb-r">' . sl_num($kp['waiting']) . '</span>' : '0', $kp['waiting'] ? 'deliver' . ($kp['waiting'] === 1 ? 'y' : 'ies') . ' · ' . $waitingPcs . ' pc' : 'everything is on a route', $kp['waiting'] ? 'warn' : '') ?>
<?= sl_nbKpi('pin', 'Stops today', sl_num($kp['stops']), $kp['done'] . ' delivered') ?>
<?= sl_nbKpi('route', 'Routes', sl_num($kp['routes']), $kp['routes'] ? 'open the rider for the distance' : 'none yet') ?>
</section>
<nav class="mx-seg" role="tablist" aria-label="Day"><a role="tab" aria-selected="<?= $d['isToday'] ? 'true' : 'false' ?>" class="<?= $d['isToday'] ? 'on' : '' ?>" href="<?= h($d['urls']['today']) ?>">Today</a><a role="tab" aria-selected="<?= $d['date'] === $d['tomorrow'] ? 'true' : 'false' ?>" class="<?= $d['date'] === $d['tomorrow'] ? 'on' : '' ?>" href="<?= h($d['urls']['tomorrow']) ?>">Tomorrow</a><label class="nb-seg<?= !$d['isToday'] && $d['date'] !== $d['tomorrow'] ? ' on' : '' ?>" style="position:relative"><span><?= h($d['pickLabel']) ?></span><form method="get" action="<?= h($self) ?>"><?php if ($ridersView): ?><input type="hidden" name="view" value="riders"><?php endif; ?><input type="date" name="date" value="<?= h($d['date']) ?>" min="<?= h($d['minDate']) ?>" max="<?= h($d['maxDate']) ?>" aria-label="Pick another day" style="position:absolute;inset:0;opacity:0;width:100%" onchange="this.form.submit()"></form></label></nav>
<nav class="mx-seg" role="tablist" aria-label="View"><a role="tab" aria-selected="<?= !$ridersView ? 'true' : 'false' ?>" class="<?= !$ridersView ? 'on' : '' ?>" href="<?= h($d['urls']['overview']) ?>">Routing overview</a><a role="tab" aria-selected="<?= $ridersView ? 'true' : 'false' ?>" class="<?= $ridersView ? 'on' : '' ?>" href="<?= h($d['urls']['riders']) ?>">Riders and vehicles</a></nav>
<?php foreach ($notes as $n): ?><div class="mx-ban info"><i class="ic ic-sm i-info" aria-hidden="true"></i><span><?= h($n) ?></span></div><?php endforeach; ?>
<?php if (!$ridersView): ?>
<?= sl_nbMap($mapCfg, $legend, 'Riders of the day on the map: ' . count($mapCfg['routes']) . ' routes, ' . count($d['hold']) . ' deliveries waiting') ?>
<?php endif; ?>
<?= sl_mxSec('Riders', 'Route planner (advanced)', $d['urls']['planner']) ?>
<nav class="mx-chips nb-chip" aria-label="Rider status"><button type="button" class="<?= $filterKey === 'all' ? 'on' : '' ?>" data-nb-filter="all" data-nb-scope="#riders">All <?= (int) $d['counts']['all'] ?></button><?php foreach ($groupLabels as $g => $gl): if (empty($d['counts'][$g])) continue; ?><button type="button" data-nb-filter="<?= h($g) ?>" data-nb-scope="#riders"><?= h($gl) ?> <?= (int) $d['counts'][$g] ?></button><?php endforeach; ?></nav>
<?php if ($riders): ?>
<section class="mx-card nb-srl" id="riders">
<?php foreach ($riders as $r): $lp = (int) ($r['load']['pct'] ?? $r['load']['max'] ?? 0); ?>
<a class="nb-srr" data-nb-k="<?= h($r['group']) ?>" href="<?= h($r['routeUrl'] ?: $r['viewUrl']) ?>"><span class="mx-ava nb-av" style="--rc:<?= h($r['routeId'] ? $r['color'] : '#A9A8A2') ?>"><?= h($r['initials']) ?></span><span class="mx-rm"><b><?= h($r['name']) ?></b><small><?= h(implode(' · ', array_filter([$r['vehicle']['typeLabel'], $r['vehicle']['plate'], $r['routeId'] ? $r['stops'] . ' stop' . ($r['stops'] === 1 ? '' : 's') . ($r['done'] ? ' · ' . $r['done'] . ' done' : '') : 'No route yet', $r['zone']]))) ?></small><span class="nb-ld"><span class="mx-trk"><i class="<?= $lp > 0 ? 'or' : '' ?>" style="width:<?= min(100, $lp) ?>%"></i></span><small><?= $lp ?>% load</small></span></span><span class="sl-pill <?= h($r['stCls']) ?>"><?= h($r['stLabel']) ?></span></a>
<?php endforeach; ?>
</section>
<?php else: ?>
<?= sl_mxEmpty('scooter', 'No riders set up', 'Add riders (drivers) and their vehicles first.', sl_phoneMayOpen(sl_route('Drivers')) ? 'Riders' : '', sl_route('Drivers')) ?>
<?php endif; ?>
<?php if ($ridersView && $rv && $rv['sel']): $s = $rv['sel']; $veh = $s['vehicle']; ?>
<?= sl_mxSec($s['name'] . ' · ' . ($s['now']['heading'] ?? 'No route today')) ?>
<?php if ($s['now']): $nw = $s['now']; ?>
<a class="mx-card mx-row" href="<?= h($nw['url']) ?>"><span class="mx-li"><i class="ic i-route" aria-hidden="true"></i></span><span class="mx-rm"><b><?= (int) $nw['stops'] ?> stops · <?= (int) $nw['done'] ?> done · <?= h($nw['distance']) ?></b><small><?= h($nw['from']) ?> → <?= h($nw['to']) ?> · <?= (int) $nw['packages'] ?> packages · <?= h($nw['weight']) ?> · <?= h($nw['timeLeft']) ?> left</small></span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></a>
<?php endif; ?>
<?php if ($s['earlier']): ?><section class="mx-card mx-list"><?php foreach ($s['earlier'] as $e): ?><a class="mx-row" href="<?= h($e['url']) ?>"><span class="mx-li"><i class="ic i-calendar" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($e['date']) ?></b><small><?= (int) $e['stops'] ?> stops · <?= (int) $e['packages'] ?> packages · <?= h($e['from']) ?> → <?= h($e['to']) ?> · <?= h($e['distance']) ?></small></span></a><?php endforeach; ?></section><?php endif; ?>
<?php if (!empty($s['stats']['cats'])): ?><section class="mx-card mx-mts"><?php foreach ($s['stats']['cats'] as $c): ?><div class="mx-mt"><div><span><?= h($c['label']) ?></span><b><?= h($c['dur']) ?></b></div><span class="mx-trk"><i class="or" style="width:<?= max(2, (int) $c['pct']) ?>%"></i></span></div><?php endforeach; ?></section><p class="mx-note"><?= h($s['stats']['total']) ?> working time · <?= h($s['stats']['distance']) ?> · <?= (int) $s['stats']['delivered'] ?> delivered · <?= (int) $s['stats']['failed'] ?> failed (<?= h($s['ranges'][array_search(true, array_column($s['ranges'], 'on'))]['title'] ?? 'last 7 days') ?>)</p><?php endif; ?>
<div class="mx-btns" style="flex-direction:row"><?php if ($s['tel'] !== ''): ?><a class="mx-btn sec" style="flex:1" href="<?= h($s['tel']) ?>">Call</a><?php endif; ?><?php if ($s['wa'] !== ''): ?><a class="mx-btn sec" style="flex:1" href="<?= h($s['wa']) ?>">WhatsApp</a><?php endif; ?><?php if (sl_phoneMayOpen($s['history'])): ?><a class="mx-btn sec" style="flex:1" href="<?= h($s['history']) ?>">History</a><?php endif; ?></div>
<?php endif; ?>
<?php if (!$d['isPast']): ?>
<?= sl_mxSec('Create route') ?>
<p class="mx-note">Who rides, where they start and what they carry.</p>
<form class="mx-card mx-form" data-sl-form action="<?= h($ajax) ?>" data-sl-reload id="create"><input type="hidden" name="op" value="create_route"><input type="hidden" name="date" value="<?= h($d['date']) ?>">
<label class="mx-f"><small>Rider</small><select class="mx-in" name="rider_id" required><option value="">Choose a rider</option><?php foreach ($riders as $r): if (in_array($r['status'], ['off', 'suspended'], true)) continue; ?><option value="<?= (int) $r['id'] ?>"<?= $selR && $selR['id'] === $r['id'] && $r['routeId'] === 0 ? ' selected' : '' ?>><?= h($r['name']) ?> · <?= h($r['stLabel']) ?></option><?php endforeach; ?></select></label>
<label class="mx-f"><small>Start place</small><select class="mx-in" name="start_id"><?php foreach ($d['starts'] as $sp): ?><option value="<?= h($sp['id']) ?>"<?= $sp['id'] === $d['startId'] ? ' selected' : '' ?>><?= h($sp['label']) ?></option><?php endforeach; ?></select></label>
<div class="mx-two"><label class="mx-f"><small>Most stops</small><input class="mx-in" type="number" inputmode="numeric" name="max_stops" min="1" max="60" value="<?= (int) $d['maxStops'] ?>"></label><label class="mx-f"><small>Most pieces</small><input class="mx-in" type="number" inputmode="numeric" name="max_pieces" min="1" max="500" placeholder="Vehicle limit"></label></div>
<?php if ($fin): ?><label class="mx-f"><small>Most cash to collect (<?= h($cur) ?>)</small><input class="mx-in" type="number" inputmode="decimal" name="max_amount" min="0" step="0.01" placeholder="No limit"></label><?php endif; ?>
<div class="mx-ban info"><i class="ic ic-sm i-route" aria-hidden="true"></i><span>The route engine puts the ticked deliveries in the best order for this rider. To share every waiting delivery between the free riders by vehicle capacity and area, use <a href="<?= h($d['urls']['planner']) ?>">auto-allocate in the route planner</a>: you see the plan first; nothing is assigned until you confirm.</span></div>
<?= sl_mxSec('Select deliveries', count($d['hold']) . ' waiting', '#create') ?>
<?php if ($d['hold']): ?>
<section class="mx-card nb-cks">
<?php foreach ($d['hold'] as $u): ?><label class="nb-ck"><input type="checkbox" name="request_ids[]" value="<?= (int) $u['id'] ?>" data-nb-ck><span class="nb-cb"><i class="ic ic-sm i-check" aria-hidden="true"></i></span><span class="mx-rm"><b>#<?= (int) $u['id'] ?> · <?= h($u['name']) ?></b><small><?= h(implode(' · ', array_filter([$u['area'], $u['n'] . ' pc', $u['kg'] . ' kg', implode(', ', array_map(fn($x) => str_replace('_', ' ', (string) $x), $u['handling'])), $u['window'] !== '' ? 'window ' . $u['window'] : '']))) ?></small></span><?php if ($fin): ?><b class="mono"><?= h($u['money'] ?: ($cur . ' 0')) ?></b><?php endif; ?></label><?php endforeach; ?>
</section>
<?php if (!empty($d['unplaceable'])): ?><p class="mx-note"><?= count($d['unplaceable']) ?> waiting deliver<?= count($d['unplaceable']) === 1 ? 'y' : 'ies' ?> cannot be routed yet: <?= h(implode('; ', array_map(fn($u) => '#' . $u['id'] . ' ' . $u['name'] . ' (' . $u['reason'] . ')', array_slice($d['unplaceable'], 0, 3)))) ?>.</p><?php endif; ?>
<?php else: ?>
<?= sl_mxEmpty('box', 'Nothing is waiting for a rider', 'Deliveries ready at the warehouse appear here.', 'Delivery requests', sl_route('DeliveryDispatch')) ?>
<?php endif; ?>
<?php if ($selR): $veh = $selR['vehicle']; ?>
<?= sl_mxSec('Vehicle · ' . $selR['name'], 'Riders and vehicles', $d['urls']['riders']) ?>
<section class="mx-card mx-kv"><div><span><i class="ic ic-sm i-tag" aria-hidden="true"></i>Type</span><b><?= h($veh['typeLabel']) ?><?= $veh['make'] !== '' ? ' · ' . h($veh['make']) : '' ?></b></div><div><span><i class="ic ic-sm i-info" aria-hidden="true"></i>Number plate</span><b><?= h($veh['plate'] ?: 'Not recorded') ?></b></div><div><span><i class="ic ic-sm i-card" aria-hidden="true"></i>Payload</span><b><?= $veh['max_kg'] ? h(rtrim(rtrim(number_format($veh['max_kg'], 1), '0'), '.')) . ' kg' : 'Not set' ?></b></div><div><span><i class="ic ic-sm i-info" aria-hidden="true"></i>Load volume</span><b><?= $veh['max_l'] ? (int) $veh['max_l'] . ' L' : 'Not set' ?></b></div><div><span><i class="ic ic-sm i-box" aria-hidden="true"></i>Most pieces</span><b><?= $veh['max_n'] ? (int) $veh['max_n'] : 'Not set' ?></b></div><div><span><i class="ic ic-sm i-info" aria-hidden="true"></i>Takes</span><b><?= h(implode(' · ', array_filter([$veh['fragile'] ? 'Fragile' : '', $veh['cold'] ? 'Cold box' : '', $veh['hv'] ? 'High value' : ''])) ?: 'Standard parcels') ?></b></div></section>
<?php endif; ?>
<div class="mx-btns"><button type="submit" class="mx-btn"<?= $d['hold'] ? '' : ' disabled' ?>><i class="ic ic-sm i-route" aria-hidden="true"></i>Create route</button><a class="mx-btn sec" href="<?= h(sl_route('DeliveryDispatch')) ?>">Open delivery requests</a></div>
</form>
<?php else: ?>
<div class="mx-btns"><a class="mx-btn sec" href="<?= h(sl_route('DeliveryDispatch')) ?>">Open delivery requests</a></div>
<?php endif; ?>
<?php endif; ?>
</main>
<?php endif; ?>
