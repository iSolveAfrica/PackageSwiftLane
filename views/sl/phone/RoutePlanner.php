<?php
/**
 * M-RoutePlan: the route planner on a staff phone (route_planner.php, ?tab=plan|live|fleet|timeline|settings,
 * ?date=, ?rider=). $d = sl_routePlannerData() (views/sl/data/route_planner.php), the web page's data: KPIs, the
 * draft plan with each rider's load and capacity, the cargo hold, the live map. Writes go to
 * ajax/sl/route_planner_ajax.php with the web page's ops (propose, lock, move, confirm, discard) via data-sl-form /
 * data-sl-action. "Suggested rider assignments": the planned rider with the nearest planned stop to each waiting
 * delivery (straight-line), not an AI opinion.
 */
require_once CDP_ROOT . '/helpers/sl_mx.php';
require_once __DIR__ . '/_nb.php';
require_once __DIR__ . '/_e.php';
$slPhone['tab'] = 'Menu';
$ajax = $d['ajax'];
$tab = $d['tab'];
$riders = array_values($d['riders'] ?? []);
$plan = $d['plan'] ?? null;
$issues = $d['planIssues'] ?? null;
$kp = [];
foreach ($d['kpis'] as $k) $kp[$k['k']] = $k;
$overR = array_filter($riders, fn($r) => $r['over']);
$anyOver = (bool) $overR;
$block = !empty($issues['block']);
$hold = $d['hold'] ?? []; $holdBad = $d['holdUnplaceable'] ?? [];
$holdKg = round(array_sum(array_column($hold, 'kg')), 1);
$area = (string) ($_GET['area'] ?? '');
$notes = (array) ($d['notes'] ?? []);
// Suggested rider: nearest planned stop of a rider in the draft plan, straight line.
$suggest = [];
if ($plan && function_exists('rpv_hav')) {
    foreach (array_slice($hold, 0, 6) as $u) {
        if ($u['lat'] === null || $u['lng'] === null) continue;
        $best = null;
        foreach ($riders as $r) {
            if (!$r['planUnits'] || $r['status'] === 'off' || $r['status'] === 'suspended') continue;
            foreach ($r['planUnits'] as $pu) {
                if ($pu['lat'] === null || $pu['lng'] === null) continue;
                $m = rpv_hav((float) $u['lat'], (float) $u['lng'], (float) $pu['lat'], (float) $pu['lng']);
                if ($best === null || $m < $best['m']) $best = ['m' => $m, 'rider' => $r];
            }
        }
        if ($best) $suggest[] = ['u' => $u, 'rider' => $best['rider'], 'km' => rpv_km($best['m'])];
    }
}
$fmtKg = fn($v) => rtrim(rtrim(number_format((float) $v, 1), '0'), '.');
$sel = $d['sel'] ?? null;
$slPhone['scripts'] = array_merge((array) $slPhone['scripts'], SL_NB_SCRIPTS);
$mapCfg = ['depot' => $d['map']['depot'], 'routes' => $d['map']['routes'], 'riders' => $d['map']['riders'], 'stops' => []];
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-nb.css')) ?>">
<?= sl_eCss() ?>
<?= sl_phoneTop('Route planner', 'Last-mile delivery · ' . $d['dateLabel'], ['back' => 'menu.php'], sl_phoneMore(sl_eMoreRows('Route planner'))) ?>
<main class="mx-body">
<?php if (empty($d['ready'])): ?>
<?= sl_mxEmpty('route', 'The route planner is not ready', 'Its tables could not be created. Ask a developer to run the delivery migrations.') ?>
<?php else: ?>
<section class="mx-k c2">
<?php if (isset($kp['ready'])): ?><?= sl_nbKpi('box', $kp['ready']['l'], sl_num($kp['ready']['v']), $kp['ready']['s']) ?><?php endif; ?>
<?php if (isset($kp['allocated'])): ?><?= sl_nbKpi('route', $kp['allocated']['l'], sl_num($kp['allocated']['v']), $plan ? 'draft plan #' . (int) $plan['id'] : $kp['allocated']['s']) ?><?php endif; ?>
<?php if (isset($kp['onway'])): ?><?= sl_nbKpi('truck', $kp['onway']['l'], sl_num($kp['onway']['v']), $kp['onway']['s'], (int) $kp['onway']['v'] > 0 ? 'up' : '') ?><?php endif; ?>
<?php if (isset($kp['delivered'])): ?><?= sl_nbKpi('check', $kp['delivered']['l'], sl_num($kp['delivered']['v']), isset($kp['failed']) ? sl_num($kp['failed']['v']) . ' failed' : $kp['delivered']['s'], isset($kp['failed']) && (int) $kp['failed']['v'] > 0 ? 'down' : 'up') ?><?php endif; ?>
</section>
<nav class="mx-seg" role="tablist" aria-label="Planner views"><?php foreach ($d['tabs'] as $tb): ?><a role="tab" aria-selected="<?= $tb['on'] ? 'true' : 'false' ?>" class="<?= $tb['on'] ? 'on' : '' ?>" href="<?= h($tb['href']) ?>"><?= h($tb['label']) ?></a><?php endforeach; ?></nav>
<?php foreach ($notes as $n): ?><div class="mx-ban info"><i class="ic ic-sm i-info" aria-hidden="true"></i><span><?= h($n) ?></span></div><?php endforeach; ?>
<?php if ($tab === 'plan'): ?>
<form class="mx-card mx-form" data-sl-form action="<?= h($ajax) ?>" data-sl-reload><input type="hidden" name="op" value="propose"><input type="hidden" name="date" value="<?= h($d['date']) ?>">
<div class="mx-two"><label class="mx-f"><small>Day</small><input class="mx-in" type="date" name="day" value="<?= h($d['date']) ?>" aria-label="Day" onchange="location.href='<?= h(sl_url(['date' => '__D__', 'rider' => null])) ?>'.replace('__D__', this.value)"></label>
<label class="mx-f"><small>Start place</small><span class="e-sel"><select class="mx-in" name="start_id"><?php foreach ($d['starts'] as $sp): ?><option value="<?= h($sp['id']) ?>"<?= (string) $sp['id'] === (string) $d['startId'] ? ' selected' : '' ?>><?= h($sp['label']) ?></option><?php endforeach; ?></select></span></label></div>
<div class="mx-f"><small>Goal</small><div class="mx-fseg e-fseg" role="group" aria-label="Goal"><?php foreach (['fill' => 'Fewest riders, fullest loads', 'balance' => 'Balance work'] as $mk => $ml): ?><label class="<?= ($d['fillMode'] ?? 'fill') === $mk ? 'on' : '' ?>"><input type="radio" name="mode" value="<?= $mk ?>"<?= ($d['fillMode'] ?? 'fill') === $mk ? ' checked' : '' ?> style="position:absolute;opacity:0;width:0;height:0" data-nb-radio><?= h($ml) ?></label><?php endforeach; ?></div></div>
<?php foreach ($riders as $r): if ($r['locked']): ?><input type="hidden" name="lock[]" value="<?= (int) $r['id'] ?>"><?php endif; endforeach; ?>
<button type="submit" class="mx-btn sec"<?= $d['date'] < date('Y-m-d') ? ' disabled' : '' ?>><i class="ic ic-sm i-wand" aria-hidden="true"></i><?= $plan ? 'Re-run auto-allocate' : 'Auto-allocate' ?></button>
</form>
<?php if ($plan): ?><div class="mx-ban info"><i class="ic ic-sm i-route" aria-hidden="true"></i><span>Draft plan #<?= (int) $plan['id'] ?> · <?= (int) $plan['n'] ?> stop<?= $plan['n'] === 1 ? '' : 's' ?> across <?= (int) $plan['riders'] ?> rider<?= $plan['riders'] === 1 ? '' : 's' ?><?= $plan['created'] ? ' · proposed ' . h($plan['created']) : '' ?>. Move stops between riders, lock a rider to keep their set, then confirm.</span></div>
<?php elseif ($hold): ?><div class="mx-ban info"><i class="ic ic-sm i-route" aria-hidden="true"></i><span>No draft plan yet. Auto-allocate shares the <?= count($hold) ?> waiting deliver<?= count($hold) === 1 ? 'y' : 'ies' ?> between the riders on duty; you see the plan before anything is assigned.</span></div><?php endif; ?>
<?php if ($issues): ?><div class="mx-ban warn"><i class="ic ic-sm i-alert" aria-hidden="true"></i><span>Plan out of date: <?= h(implode('; ', $issues['msgs'])) ?>. Re-run auto-allocate<?= $block ? ' before confirming' : '' ?>.</span></div><?php endif; ?>
<?= sl_mxSec('Rider load and capacity') ?>
<p class="mx-note">The fullest dimension decides: weight, volume or parcel count.</p>
<?php $shownR = array_values(array_filter($riders, fn($r) => $r['planUnits'] || $r['routeId'] || !in_array($r['status'], ['off', 'suspended'], true))); ?>
<?php if ($shownR): foreach ($shownR as $r): $veh = $r['vehicle']; $nStops = count($r['planUnits']) ?: (int) $r['progress']['total']; ?>
<section class="mx-card nb-lc<?= $r['over'] ? ' over' : '' ?>">
<a class="nb-lch" href="<?= h($r['href']) ?>"><span class="mx-ava nb-av" style="--rc:<?= h($r['color']) ?>"><?= h($r['initials']) ?></span><span class="mx-rm"><b><?= h($r['name']) ?></b><small><?= h(implode(' · ', array_filter([$veh['typeLabel'] . ($veh['max_kg'] ? ' ' . $fmtKg($veh['max_kg']) . ' kg' : ''), $veh['max_l'] ? (int) $veh['max_l'] . ' L' : '', $veh['max_n'] ? (int) $veh['max_n'] . ' pc' : '', $r['stLabel']]))) ?></small></span><?php if ($r['locked']): ?><span class="sl-pill plain"><i class="ic ic-sm i-lock" aria-hidden="true"></i> Locked</span><?php endif; ?><b class="nb-lcn"><?= $nStops ?><small>stops</small></b></a>
<div class="nb-lbs"><?php foreach ($r['bars'] as $b): ?><div class="nb-lb"><span><?= h($b['label']) ?></span><span class="mx-trk"><i class="<?= $b['pct'] > 100 ? 'bad' : ($b['pct'] >= 85 ? 'warn' : ($b['pct'] >= 60 ? 'or' : '')) ?>" style="width:<?= (int) $b['w'] ?>%"></i></span><b><?= (int) $b['pct'] ?>%</b></div><?php endforeach; ?></div>
<?php if ($r['route']): $rt = $r['route']; ?><div class="nb-lcf"><i class="ic ic-sm i-route" aria-hidden="true"></i><span><?= h(implode(' · ', array_filter([$fmtKg(array_sum(array_column($r['planUnits'], 'kg'))) . ' kg', $rt['km'], $rt['time'], $rt['improved'] > 0 ? '−' . $rt['improved'] . '% vs nearest first' : '', $rt['late_fixed'] ? $rt['late_fixed'] . ' late stop' . ($rt['late_fixed'] === 1 ? '' : 's') . ' fixed' : '', $rt['late'] ? $rt['late'] . ' late' : '']))) ?></span></div><?php elseif ($r['routeId']): ?><div class="nb-lcf"><i class="ic ic-sm i-route" aria-hidden="true"></i><span>Confirmed route · <?= (int) $r['progress']['done'] ?> of <?= (int) $r['progress']['total'] ?> stops done<?= $r['nextEta'] !== '' ? ' · next ' . h($r['nextEta']) : '' ?><?= $r['lastPing'] !== '' ? ' · ping ' . h($r['lastPing']) : '' ?></span></div><?php endif; ?>
<?php if ($r['over']): $top = null; foreach ($r['bars'] as $b) if (!$top || $b['pct'] > $top['pct']) $top = $b; ?><div class="nb-ov"><i class="ic ic-sm i-alert" aria-hidden="true"></i><span><?= h($top['label']) ?> <?= (int) $top['pct'] ?>% of the vehicle.</span></div><?php endif; ?>
<?php if ($plan && $r['planUnits']): ?><div class="nb-tags"><?php foreach ($r['planUnits'] as $pu): ?><span class="nb-tag<?= $pu['late'] ? ' bad' : '' ?>" title="<?= h($pu['address']) ?>"><?= (int) $pu['seq'] ?>. #<?= (int) $pu['id'] ?> <?= h($pu['contact'] ?: $pu['area']) ?><?= $pu['eta'] !== '' ? ' · ' . h($pu['eta']) : '' ?></span><?php endforeach; ?></div>
<div class="nb-tags"><button type="button" class="nb-tag nb-tagbtn" data-sl-action="<?= h($ajax) ?>" data-p-op="lock" data-p-plan_id="<?= (int) $plan['id'] ?>" data-p-driver_id="<?= (int) $r['id'] ?>" data-p-locked="<?= $r['locked'] ? '0' : '1' ?>" data-sl-reload><?= $r['locked'] ? 'Unlock' : 'Lock this set' ?></button></div><?php endif; ?>
</section>
<?php endforeach; else: ?>
<?= sl_mxEmpty('scooter', 'No riders on duty', 'Riders and their vehicles are set up under Riders.', sl_phoneMayOpen(sl_route('Drivers')) ? 'Riders' : '', sl_route('Drivers')) ?>
<?php endif; ?>
<?php if ($block): ?><div class="mx-ban bad"><i class="ic ic-sm i-alert" aria-hidden="true"></i><span>Some stops do not suit their rider’s vehicle or a rider is far over capacity. Move them, or re-run auto-allocate, before confirming.</span></div><?php endif; ?>
<?php if ($plan): $pr = array_filter($riders, fn($r) => $r['route']); $imp = $pr ? array_sum(array_map(fn($r) => $r['route']['improved'], $pr)) / count($pr) : 0; $lateFixed = array_sum(array_map(fn($r) => $r['route']['late_fixed'], $pr)); ?>
<?= sl_mxSec('Route optimisation', 'Re-optimise', '#reopt') ?>
<section class="mx-card mx-kv"><div><span><i class="ic ic-sm i-route" aria-hidden="true"></i>Distance saved vs nearest first</span><b><?= $imp > 0 ? round($imp, 1) . '%' : '—' ?></b></div><div><span><i class="ic ic-sm i-info" aria-hidden="true"></i>Late stops fixed</span><b><?= (int) $lateFixed ?></b></div><div><span><i class="ic ic-sm i-route" aria-hidden="true"></i>Distances</span><b><?= ($d['provider'] ?? 'estimate') === 'google' ? 'Road distances' : 'Estimated · straight line × road factor' ?></b></div><div><span><i class="ic ic-sm i-layers" aria-hidden="true"></i>Plan</span><b><?= $issues ? 'Out of date' : 'Up to date' ?><?= $plan['created'] ? ' · ' . h($plan['created']) : '' ?></b></div></section>
<?php endif; ?>
<?= sl_mxSec('Suggested rider assignments') ?>
<p class="mx-note">Suggestions use the straight-line distance to a stop already in the draft plan. Dispatch confirms every assignment.</p>
<?php if ($suggest): ?>
<section class="mx-card nb-ais0">
<?php foreach ($suggest as $sg): $u = $sg['u']; $r = $sg['rider']; ?>
<form class="nb-ai" data-sl-form action="<?= h($ajax) ?>" data-sl-reload><input type="hidden" name="op" value="move"><input type="hidden" name="plan_id" value="<?= (int) $plan['id'] ?>"><input type="hidden" name="request_id" value="<?= (int) $u['id'] ?>">
<span class="mx-rm"><b>Delivery #<?= (int) $u['id'] ?></b><small><?= h(implode(' · ', array_filter([$u['area'] ?: $u['address'], $u['n'] . ' pc', $fmtKg($u['kg']) . ' kg']))) ?></small></span>
<select class="mx-in nb-ais" name="to" aria-label="Rider for delivery #<?= (int) $u['id'] ?>"><?php foreach ($riders as $o): if (!$o['planUnits'] && $o['status'] !== 'available') continue; ?><option value="<?= (int) $o['id'] ?>"<?= $o['id'] === $r['id'] ? ' selected' : '' ?>><?= h($o['name']) ?> · <?= count($o['planUnits']) ?> stops</option><?php endforeach; ?></select>
<p class="nb-aim"><i class="ic ic-sm i-spark" aria-hidden="true"></i>Nearest: <?= h($r['name']) ?> · <?= count($r['planUnits']) ?> planned stops · <?= h($sg['km']) ?> from one of them</p>
<div class="nb-aib"><?php if (function_exists('sl_navAllowed') && sl_navAllowed('ai:use', [])): ?><a class="nb-sb" href="<?= h(sl_route('StaffAI')) ?>"><i class="ic ic-sm i-ai" aria-hidden="true"></i>Ask AI</a><?php endif; ?><button type="submit" class="nb-sb">Add to plan</button></div>
</form>
<?php endforeach; ?>
</section>
<?php else: ?>
<?= sl_mxEmpty('spark', $plan ? 'Nothing left to suggest' : 'No draft plan yet', $plan ? 'Every waiting delivery with a map pin is in the plan or cannot be routed.' : 'Run auto-allocate first; suggestions compare waiting deliveries with the planned stops.') ?>
<?php endif; ?>
<span id="reopt"></span>
<?= sl_mxSec('Cargo hold · ' . count($hold) . ' parcel' . (count($hold) === 1 ? '' : 's') . ' · ' . $fmtKg($holdKg) . ' kg', $area !== '' ? 'All areas' : ($d['holdAreas'] ? count($d['holdAreas']) . ' areas' : ''), sl_url(['area' => null])) ?>
<?php if ($d['holdAreas'] && count($d['holdAreas']) > 1): ?><nav class="mx-chips nb-chip" aria-label="Area"><button type="button" class="on" data-nb-filter="all" data-nb-scope="#hold">All</button><?php foreach ($d['holdAreas'] as $ar): ?><button type="button" data-nb-filter="<?= h(md5($ar)) ?>" data-nb-scope="#hold"><?= h($ar) ?></button><?php endforeach; ?></nav><?php endif; ?>
<?php if ($hold || $holdBad): ?>
<section class="mx-card mx-list" id="hold">
<?php $sgBy = []; foreach ($suggest as $sg) $sgBy[$sg['u']['id']] = (int) $sg['rider']['id']; ?>
<?php foreach ($hold as $u): $hv = in_array('high_value', $u['handling'], true); $fr = in_array('fragile', $u['handling'], true); $heavy = $u['kg'] >= 20; $sgTo = $sgBy[$u['id']] ?? 0; ?>
<div class="mx-row" data-nb-k="<?= h(md5($u['area'])) ?>"><span class="mx-li"><i class="ic i-box" aria-hidden="true"></i></span><span class="mx-rm"><b>#<?= (int) $u['id'] ?> · <?= h($u['contact'] ?: $u['address']) ?></b><small><?= h(implode(' · ', array_filter([$u['area'], $u['n'] . ' pc', $fmtKg($u['kg']) . ' kg', $u['window'] !== '' ? 'window ' . $u['window'] : '']))) ?></small></span><span class="mx-rr"><?php if ($u['prioLabel'] !== ''): ?><span class="sl-pill overdue"><?= h($u['prioLabel']) ?></span><?php elseif ($heavy): ?><span class="sl-pill pending">Heavy</span><?php elseif ($fr): ?><span class="sl-pill sorting">Fragile</span><?php elseif ($hv): ?><span class="sl-pill sorting">High value</span><?php endif; ?><?php if ($plan): ?><button type="button" class="nb-sb" data-sl-action="<?= h($ajax) ?>" data-p-op="move" data-p-plan_id="<?= (int) $plan['id'] ?>" data-p-request_id="<?= (int) $u['id'] ?>" data-p-to="<?= $sgTo ?>" data-sl-reload<?= $sgTo ? '' : ' hidden' ?>>Add to <?= h($sgTo ? explode(' ', $d['riders'][$sgTo]['name'])[0] : '') ?></button><?php else: ?><small>Any rider</small><?php endif; ?></span></div>
<?php endforeach; ?>
<?php foreach ($holdBad as $u): ?>
<a class="mx-row" data-nb-k="<?= h(md5($u['area'])) ?>" href="<?= h(sl_route('DeliveryTracking', ['sel' => $u['id']])) ?>"><span class="mx-li"><i class="ic i-alert" aria-hidden="true"></i></span><span class="mx-rm"><b>#<?= (int) $u['id'] ?> · <?= h($u['contact'] ?: $u['address']) ?></b><small><?= h($u['area'] ? $u['area'] . ' · ' : '') ?>cannot be routed: <?= h(lcfirst($u['reason'])) ?></small></span><span class="mx-rr"><span class="sl-pill overdue">Fix</span></span></a>
<?php endforeach; ?>
</section>
<?php else: ?>
<?= sl_mxEmpty('box', 'The cargo hold is empty', 'Deliveries ready at the warehouse and not yet on a route appear here.') ?>
<?php endif; ?>
<?php if ($plan): ?>
<form class="mx-card mx-form" data-sl-form action="<?= h($ajax) ?>" data-sl-reload id="confirm"><input type="hidden" name="op" value="confirm"><input type="hidden" name="plan_id" value="<?= (int) $plan['id'] ?>">
<?php if ($anyOver): ?><?php foreach ($overR as $r): ?><label class="nb-ck"><input type="checkbox" name="ack_over" value="1" data-nb-ck required><span class="nb-cb"><i class="ic ic-sm i-check" aria-hidden="true"></i></span><span class="mx-rm"><b>I accept the overload for <?= h($r['name']) ?></b><small>At most 110% of the vehicle</small></span></label><?php endforeach; ?><?php endif; ?>
<div class="mx-btns" style="padding:0"><button type="submit" class="mx-btn"<?= $block ? ' disabled' : '' ?>><i class="ic ic-sm i-check" aria-hidden="true"></i>Confirm and assign <?= (int) $plan['n'] ?> stop<?= $plan['n'] === 1 ? '' : 's' ?></button><button type="button" class="mx-btn sec" data-sl-action="<?= h($ajax) ?>" data-p-op="discard" data-p-plan_id="<?= (int) $plan['id'] ?>" data-sl-confirm="Discard draft plan #<?= (int) $plan['id'] ?>? Nothing has been assigned yet." data-sl-reload>Discard</button></div>
</form>
<?php else: ?>
<div class="mx-btns"><a class="mx-btn sec" href="<?= h(sl_route('SmartRouting')) ?>">Smart Routing</a></div>
<?php endif; ?>
<?php elseif ($tab === 'live'): ?>
<?= sl_nbMap($mapCfg, '<div class="mx-dmeta">' . implode('', array_map(fn($mr) => '<span><i style="background:' . h($mr['color']) . '"></i>' . h(explode(' ', $mr['name'])[0]) . '</span>', array_slice($d['map']['routes'], 0, 5))) . '</div>', 'Live map: ' . count($d['map']['routes']) . ' confirmed routes, ' . count($d['map']['riders']) . ' riders with a position', 260) ?>
<?php foreach ($d['alerts'] as $a): ?><div class="mx-ban <?= $a['pc'] === 'pending' ? 'bad' : 'warn' ?>"><i class="ic ic-sm i-alert" aria-hidden="true"></i><span><?= h($a['name'] !== '' ? $a['name'] . ': ' : '') ?><?= h($a['msg']) ?></span></div><?php endforeach; ?>
<?= sl_mxSec('Riders on the road') ?>
<?php $live = array_values(array_filter($riders, fn($r) => $r['routeId'])); if ($live): ?>
<section class="mx-card mx-list">
<?php foreach ($live as $r): ?><a class="mx-row" href="<?= h($r['href']) ?>"><span class="mx-ava nb-av" style="--rc:<?= h($r['color']) ?>"><?= h($r['initials']) ?></span><span class="mx-rm"><b><?= h($r['name']) ?></b><small><?= (int) $r['progress']['done'] ?> of <?= (int) $r['progress']['total'] ?> stops<?= $r['nextEta'] !== '' ? ' · next ' . h($r['nextEta']) : '' ?><?= $r['lastPing'] !== '' ? ' · ping ' . h($r['lastPing']) : ' · no position' ?></small></span><span class="mx-rr"><span class="sl-pill <?= h($r['stCls']) ?>"><?= h($r['stLabel']) ?></span></span></a><?php endforeach; ?>
</section>
<?php else: ?>
<?= sl_mxEmpty('scooter', 'No confirmed routes today', 'Confirm a plan and the routes appear here as riders move.') ?>
<?php endif; ?>
<?php elseif ($tab === 'fleet'): ?>
<?= sl_mxSec('Fleet · ' . count($riders) . ' rider' . (count($riders) === 1 ? '' : 's')) ?>
<?php foreach ($d['groups'] as $g): if (!$g['n']) continue; ?>
<p class="mx-note"><?= h($g['label']) ?> · <?= (int) $g['n'] ?></p>
<section class="mx-card mx-list">
<?php foreach ($g['ids'] as $rid): $r = $d['riders'][$rid]; $veh = $r['vehicle']; ?><a class="mx-row<?= $r['sel'] ? ' on' : '' ?>" href="<?= h($r['href']) ?>"><span class="mx-ava nb-av" style="--rc:<?= h($r['color']) ?>"><?= h($r['initials']) ?></span><span class="mx-rm"><b><?= h($r['name']) ?></b><small><?= h(implode(' · ', array_filter([$veh['typeLabel'], $veh['plate'], $veh['max_kg'] ? $fmtKg($veh['max_kg']) . ' kg' : '', $r['zone']]))) ?></small></span><span class="mx-rr"><span class="sl-pill <?= h($r['stCls']) ?>"><?= h($r['stLabel']) ?></span></span></a><?php endforeach; ?>
</section>
<?php endforeach; ?>
<?php if ($sel): $veh = $sel['vehicle']; ?>
<?= sl_mxSec('Vehicle · ' . $sel['name'], sl_phoneMayOpen(sl_route('RiderDetail')) ? 'Rider' : '', sl_route('RiderDetail', ['id' => $sel['id']])) ?>
<section class="mx-card mx-kv"><div><span><i class="ic ic-sm i-tag" aria-hidden="true"></i>Type</span><b><?= h($veh['typeLabel']) ?><?= $veh['make'] !== '' ? ' · ' . h($veh['make']) : '' ?></b></div><div><span><i class="ic ic-sm i-info" aria-hidden="true"></i>Number plate</span><b><?= h($veh['plate'] ?: 'Not recorded') ?></b></div><div><span><i class="ic ic-sm i-card" aria-hidden="true"></i>Payload</span><b><?= $veh['max_kg'] ? $fmtKg($veh['max_kg']) . ' kg' : 'Not set' ?></b></div><div><span><i class="ic ic-sm i-info" aria-hidden="true"></i>Load volume</span><b><?= $veh['max_l'] ? (int) $veh['max_l'] . ' L' : 'Not set' ?></b></div><div><span><i class="ic ic-sm i-box" aria-hidden="true"></i>Most pieces</span><b><?= $veh['max_n'] ? (int) $veh['max_n'] : 'Not set' ?></b></div><div><span><i class="ic ic-sm i-info" aria-hidden="true"></i>Takes</span><b><?= h(implode(' · ', array_filter([$veh['fragile'] ? 'Fragile' : '', $veh['cold'] ? 'Cold box' : '', $veh['hv'] ? 'High value' : ''])) ?: 'Standard parcels') ?></b></div></section>
<?php if (!empty($sel['inventory'])): ?><section class="mx-card mx-mts"><?php foreach ($sel['inventory']['cells'] as [$cl, $cn, $cc]): ?><div class="mx-mt"><div><span><?= h($cl) ?></span><b><?= (int) $cn ?></b></div><span class="mx-trk"><i class="<?= $cc === 'delivered' ? 'ok' : 'or' ?>" style="width:<?= $sel['inventory']['total'] ? max(2, (int) round($cn / $sel['inventory']['total'] * 100)) : 0 ?>%"></i></span></div><?php endforeach; ?></section><?php endif; ?>
<?php endif; ?>
<?php elseif ($tab === 'timeline'): $tl = $d['timeline']; ?>
<?= sl_mxSec('Timeline · ' . $d['dateLabel']) ?>
<?php if (!empty($tl['rows'])): ?>
<section class="mx-card mx-list">
<?php foreach ($tl['rows'] as $row): ?><div class="mx-row"><span class="mx-ava nb-av" style="--rc:<?= h($row['color']) ?>"><?= h($row['initials']) ?></span><span class="mx-rm"><b><?= h($row['name']) ?></b><small><?= h($row['vehicle']) ?> · <?= h($row['work']) ?> working · <?= count($row['stops']) ?> stop<?= count($row['stops']) === 1 ? '' : 's' ?></small><span class="mx-trk" style="margin-top:6px;position:relative"><?php foreach ($row['blocks'] as $b): ?><i class="<?= $b['state'] === 'onway' ? 'or' : ($b['state'] === 'planned' ? '' : 'ok') ?>" style="position:absolute;left:<?= h((string) $b['x']) ?>%;width:<?= h((string) $b['w']) ?>%" title="<?= h($b['label'] . ' ' . $b['time']) ?>"></i><?php endforeach; ?></span></span></div><?php endforeach; ?>
</section>
<p class="mx-note">Bars run from <?= h($tl['hours'][0]['h'] ?? '06') ?>:00 to <?= h(end($tl['hours'])['h'] ?? '21') ?>:00 · orange = on the way, dark = loading or waiting, grey = planned.</p>
<?php else: ?>
<?= sl_mxEmpty('clock', 'Nothing on the timeline', 'Riders’ loading, waiting and driving time appear here as the day goes on.') ?>
<?php endif; ?>
<?php elseif ($tab === 'settings'): $sf = $d['settingsForm'] ?? []; ?>
<?= sl_mxSec('Planner settings') ?>
<?php if (!empty($sf)): ?>
<section class="mx-card mx-kv"><div><span><i class="ic ic-sm i-route" aria-hidden="true"></i>Goal</span><b><?= ($sf['fill_mode'] ?? 'fill') === 'balance' ? 'Balance work' : 'Fewest riders, fullest loads' ?></b></div><?php foreach ((array) ($sf['fields'] ?? []) as $fd): ?><div><span><i class="ic ic-sm i-clock" aria-hidden="true"></i><?= h(trim((string) $fd[1], '…')) ?></span><b><?= h((string) $fd[2]) ?></b></div><?php endforeach; ?></section>
<?php endif; ?>
<p class="mx-note"><?= !empty($d['canSettings']) ? 'Settings are edited on a computer: the planner page has the full form (start places, speeds and vehicle defaults).' : 'Settings apply to every agency and are changed by head-office managers on a computer.' ?></p>
<?php endif; ?>
<?php endif; ?>
</main>
