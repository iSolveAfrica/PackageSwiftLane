<?php
/** T-RToday: where the rider's stops are, on and off duty, the next job to start and the next stop. $d = driver_app.php. With ?job=ID the page of one assigned shipment. */
require __DIR__ . '/_rapp.php';
$slPhone['tab'] = 'Home';
if (empty($d['isRider'])) { rx_notRider('Rider app'); return; }
if (!empty($d['job']) || !empty($d['missingJob'])) { $slPhone['tab'] = 'Jobs'; require __DIR__ . '/_rapp_hand.php'; rx_orderPage($d); return; }
$hour = (int) date('G');
$duty = $d['duty'];
$all = rx_stops($d);
$rv = rx_plan();
$next = null;
foreach ($all as $s) if ($s['next']) $next = $s;
$new = array_values(array_filter($all, fn($s) => $s['grp'] === 'start'));
$off = null;
foreach ($new as $s) if (!$next || $s['key'] !== $next['key']) { $off = $s; break; }
$run = array_values(array_filter($all, fn($s) => $s['grp'] === 'route' || ($rv && $s['rp'] && $s['state'] === 'done')));
$pts = array_values(array_filter(array_map('rx_point', $run ?: array_values(array_filter($all, fn($s) => in_array($s['grp'], ['done', 'way', 'start'], true))))));
$place = fn($s) => $s['addr'] !== '' ? implode(',', array_slice(explode(',', $s['addr']), 0, 2)) : $s['ref'];
$after = array_slice(array_values(array_filter($all, fn($s) => $next && in_array($s['grp'], ['route', 'way', 'start'], true) && $s['no'] > $next['no'])), 0, 3);
$week = $d['week'] ?? [];
$quest = $d['quest'] ?? null;
$shift = $d['shift'] ?? null;
$more = [['icon' => 'inbox', 'label' => 'Task list', 'sub' => count($d['new']) ? count($d['new']) . ' not started' : 'Nothing waiting to start', 'href' => sl_route('RiderTasks')]];
if ($shift) $more[] = ['icon' => 'calendar', 'label' => $shift['when'], 'sub' => trim('Your next shift' . ($shift['hub'] !== '' ? ', ' . $shift['hub'] : '')), 'href' => sl_route('RiderShifts')];
if ($d['failed']) $more[] = ['icon' => 'alert', 'label' => count($d['failed']) . ' with dispatch', 'sub' => 'Waiting for a decision', 'href' => sl_route('RiderQueue') . '?f=dispatch'];
if ($quest) $more[] = ['icon' => 'flag', 'label' => $quest['title'] . ', ' . $quest['done'] . ' of ' . $quest['target'], 'sub' => $quest['reward'] . ' when you finish', 'href' => sl_route('RiderQuests')];
if ($week) $more[] = ['icon' => 'chart', 'label' => $week['total'] . ' this week', 'sub' => $week['yesterday']['txt'] . ' yesterday', 'href' => sl_route('RiderEarnings')];
$more[] = ['icon' => 'message', 'label' => 'Chat', 'href' => sl_route('RiderChat')];
sl_phoneSheet('more', 'Today', implode('', array_map('sl_phoneSheetRow', $more)));
echo sl_tabletTop(($hour < 12 ? 'Good morning' : ($hour < 18 ? 'Good afternoon' : 'Good evening')) . ', ' . $d['first'], implode(' · ', array_filter([sl_date(date('Y-m-d'), 'l j F'), $d['sub']])), sl_tabletIcon('bell', 'Alerts', sl_route('Notifications'), '', (int) $d['unread']) . sl_tabletIcon('more', 'More', '', 'data-sheet="more" aria-haspopup="dialog"') . '<a class="tbtn" href="' . h(sl_route('RiderScan')) . '">' . rx_ic('scan') . 'Scan</a>');
$set = fn($v) => ' data-sl-action="ajax/sl/rider_ops_ajax.php" data-p-op="online" data-p-value="' . $v . '" data-sl-reload';
ob_start(); ?>
<div class="rx-on"><div class="rowx"><span class="tx wr"><b><?= $duty['suspended'] ? 'Your account is suspended' : ($duty['online'] ? 'You are online' : 'You are offline') ?></b><small><?= $duty['suspended'] ? 'Contact the office' : ($duty['online'] ? 'Dispatch can send you jobs' : 'No new jobs until you go online') ?></small></span><?php if ($duty['since'] !== ''): ?><span class="sl-pill <?= $duty['online'] ? 'delivered' : 'plain' ?>">Since <?= h(sl_date($duty['since'], substr($duty['since'], 0, 10) === date('Y-m-d') ? 'H:i' : 'j M')) ?></span><?php endif; ?></div>
<?php if ($duty['ready'] && !$duty['suspended']): ?><div class="rx-sw" role="group" aria-label="Your duty"><?php if ($duty['online']): ?><button type="button"<?= $set(0) ?> aria-label="Go offline">Offline</button><span class="on gn"><?= rx_ic('bolt', 'ic-sm') ?>Online</span><?php else: ?><span class="on">Offline</span><button type="button"<?= $set(1) ?> aria-label="Go online"><?= rx_ic('bolt', 'ic-sm') ?>Online</button><?php endif; ?></div><?php endif; ?></div>
<?= rx_mapBtns() ?>
<div class="rx-tt"><?php foreach ([['Earned today', $d['earnedTxt'], sl_route('RiderEarnings')], ['Trips', (int) $d['trips'], sl_route('RiderQueue') . '?f=done'], ['To do', count($d['open']), sl_route('RiderQueue') . '?f=all'], ['Parcels', (int) $d['parcelsOpen'], 'rider_proof.php?view=collect'], ['Your share', (int) $d['pct'] . '%', sl_route('RiderWallet')]] as [$l, $v, $u]): ?><a href="<?= h($u) ?>"><small><?= $l ?></small><b><?= h((string) $v) ?></b></a><?php endforeach; ?></div>
<?php $over = ob_get_clean(); ?>
<main class="tc fit"><div class="rx-g">
<?= rx_map($pts, 'Map of your stops', ['depot' => $rv['json']['map']['depot'] ?? null, 'path' => $rv['json']['map']['path'] ?? null, 'line' => (bool) $run, 'riders' => isset($rv['json']['map']['rider_pos']['lat']) ? [['id' => 'me', 'name' => 'You', 'color' => '#F6AD00'] + $rv['json']['map']['rider_pos']] : [], 'class' => 'rx-td'], $over) ?>
<nav hidden><?php foreach ($all as $s): ?><a data-rx-stop="<?= h($s['key']) ?>" href="<?= h(sl_route('RiderQueue') . '?f=all&sel=' . $s['key']) ?>"><?= h($s['who']) ?></a><?php endforeach; ?></nav>
<div class="rx-sd">
<?php if ($off): $door = $off['src'] === 'request'; ?>
<section class="rx-of" aria-label="Next job to start"><div><small><?= count($new) === 1 ? 'New job' : count($new) . ' jobs to start' ?></small><b class="rx-am"><?= h($off['payTxt']) ?></b></div>
<div class="rx-ch"><span><small>Distance</small><b><?= $off['km'] !== null ? h((string) $off['km']) . ' km' : 'Not set' ?></b></span><span><small>Load</small><b><?= h($off['kg'] !== null ? round((float) $off['kg'], 1) . ' ' . ro_unit() : $off['nTxt']) ?></b></span><span><small><?= $off['collect'] ? 'Collect' : 'Fee' ?></small><b><?= h($off['feeTxt']) ?></b></span></div>
<div class="rx-rt"><?php foreach (array_slice(array_values(array_filter($new, fn($x) => $x['key'] !== $off['key'] && (!$next || $x['key'] !== $next['key']))), 0, 3, true) as $i => $x): if (!$i): ?><div><i></i><span><b><?= h($off['who']) ?></b><small><?= h($place($off)) ?></small></span><em></em></div><?php endif; ?><div><i></i><span><b><?= h($x['who']) ?></b><small><?= h($place($x)) ?></small></span><em><?= h($x['payTxt']) ?></em></div><?php endforeach; if (count($new) < 2 || (count($new) === 2 && $next && $next['grp'] === 'start')): ?><div><i></i><span><b><?= h($off['who']) ?></b><small><?= h($off['addr'] !== '' ? $off['addr'] : $off['ref']) ?></small></span><em></em></div><?php endif; ?></div>
<div class="rx-bt"><a class="tbtn no" href="<?= h(sl_route('RiderQueue') . '?f=start') ?>">See all</a><a class="tbtn gold" href="<?= h(sl_route('RiderQueue') . '?f=start&sel=' . $off['key']) ?>">Open the job</a></div></section>
<?php else: ?>
<section class="rx-of" aria-label="This week"><div><small>Earned this week</small><b class="rx-am"><?= h($week['total'] ?? sl_money(0)) ?></b></div>
<div class="rx-rows"><?php foreach (array_slice($more, 0, 4) as $m): ?><a class="lr" href="<?= h($m['href']) ?>"><span class="rx-i"><?= rx_ic($m['icon']) ?></span><span class="tx"><b><?= h($m['label']) ?></b><small><?= h($m['sub'] ?? '') ?></small></span><?= rx_ic('right', 'ic-sm') ?></a><?php endforeach; ?></div>
<a class="tbtn gold rx-big" style="margin-top:auto" href="<?= h(sl_route('RiderWallet')) ?>">Open wallet</a></section>
<?php endif; ?>
<?php if ($next): [$big, $small] = rx_time($next); ?>
<section class="pn rx-nx" aria-label="Next stop"><div class="rowx" style="align-items:flex-start"><span class="tx wr"><small>Next stop, <?= $next['rp'] ? (int) $next['rp']['seq'] . ' of ' . count($rv['stops']) : (int) $next['no'] . ' of ' . (count($d['open']) + count($d['done'])) ?></small><h2><?= h($next['who']) ?></h2></span><span class="rt"><b><?= h($big) ?></b><?= h($small) ?></span></div>
<div class="kv"><div><small>Address</small><b><?= h($next['addr'] !== '' ? strtok($next['addr'], ',') : 'Not supplied') ?></b></div><div><small><?= $next['collect'] ? 'Collect' : 'Your pay' ?></small><b><?= h($next['collect'] ? $next['feeTxt'] : $next['payTxt']) ?></b></div></div>
<div class="only-pt rx-more"><?php if ($next['note'] !== ''): ?><p><?= h($next['note']) ?></p><?php endif; foreach ($after as $x): ?><a href="<?= h(sl_route('RiderQueue') . '?f=all&sel=' . $x['key']) ?>"><span><?= h($x['who']) ?></span><b><?= h(rx_time($x)[0]) ?></b></a><?php endforeach; ?></div>
<div class="rowx rx-act"><a class="tbtn red rx-big" href="<?= h($next['rp'] ? sl_route('RiderMap') : sl_route('RiderQueue') . '?f=all&sel=' . $next['key']) ?>"><?= rx_ic('route') ?><?= $next['grp'] === 'start' ? 'Open' : 'Continue' ?></a><?= rx_reach($next, true) ?></div></section>
<?php else: ?>
<section class="pn rx-nx"><div class="none" style="padding:22px 10px"><?= rx_ic('check') ?><b>No stops now</b><span>Your next job appears here when dispatch sends it.</span></div></section>
<?php endif; ?>
</div></div></main>
