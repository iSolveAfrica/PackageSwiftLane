<?php
/** T-RMe, location: when the position is sent, who sees it and what was kept. $d = rk_privacyData(). */
require __DIR__ . '/_rapp.php';
$slPhone['tab'] = 'Menu';
if (empty($d['isRider'])) { rx_notRider('Location'); return; }
$slPhone['scripts'][] = 'dataJs/sl/phone/rider_stops.js';
$r = $d['route']; $sh = $d['share']; $t = $d['today']; $on = $r || $sh; $go = $d['duty']['online'];
$pts = [];
foreach (array_reverse($t['pts']) as $i => $p) $pts[] = ['id' => $i + 1, 'seq' => $i + 1, 'lat' => (float) $p['lat'], 'lng' => (float) $p['lng'], 'label' => sl_date($p['recorded_at'], 'H:i:s'), 'next' => $i === count($t['pts']) - 1];
echo sl_tabletTop('Location', $on ? 'Sharing can be on now' : 'Not sharing', rx_seg([['Me', sl_route('RiderAccount'), false], ['Safety', sl_route('RiderSafety'), false], ['Location', 'rider_privacy.php', true]], 'Me')); ?>
<main class="tc"><div class="g">
<section class="hero rx-he s7 p7"><div class="rowx"><small>Location sharing</small><span class="sl-pill <?= $on ? 'onway' : 'plain' ?> push"><?= $on ? 'On' : 'Off' ?></span></div><b class="rx-am"><?= $sh ? 'One delivery' : ($r ? ($r['status'] === 'onroute' ? 'On your route' : 'Loading') : 'Off') ?></b><small><?= $sh ? 'It stops when you leave its page.' : ($r ? 'Sent while the Route page is open.' : 'Sent only on a planned route, or when you share a delivery.') ?></small>
<?php if ($sh): ?><button type="button" class="tbtn gold rx-big" style="margin-top:auto" data-rk-stop="<?= (int) $sh->request_id ?>">Stop sharing</button><?php elseif ($r): ?><a class="tbtn gold rx-big" style="margin-top:auto" href="<?= h(sl_route('RiderMap')) ?>"><?= rx_ic('route') ?>Open the route</a><?php endif; ?></section>
<section class="pn pad s5 p5"><div class="ph"><h2>Who sees it</h2></div><?= rx_li('check', 'Dispatch', 'On your route or a shared delivery', '', '', '', 'green') . rx_li('x', 'Customers', 'Only the status and time', '', '', '', 'red') . rx_li('x', 'Everyone else', 'Never', '', '', '', 'red') ?></section>
<section class="pn clip s7 rx-tr"><div class="ph in"><h2>Today</h2><small><?= $t['n'] ?> point<?= $t['n'] === 1 ? '' : 's' ?><?= $t['m'] > 0 ? ', ' . round($t['m'] / 1000, 1) . ' km' : '' ?></small></div><?= $pts ? rx_map($pts, 'Where you were today', ['class' => 'rx-tm']) : '<div class="none">' . rx_ic('pin') . '<b>Nothing recorded today</b>' . ($d['kept']['n'] ? '<span>The last point is from ' . h(sl_date($d['kept']['last'], 'j F, H:i')) . '</span>' : '') . '</div>' ?></section>
<section class="pn pad s5"><div class="ph"><h2>Settings</h2></div><div class="rx-ls"><div><span>Points kept for</span><b><?= (int) RK_KEEP_DAYS ?> days</b></div><div><span>Kept now</span><b><?= sl_num($d['kept']['n']) ?></b></div><div><span>Tablet permission</span><b data-rk-perm aria-live="polite">Set in your tablet</b></div><div><span>Duty</span><b><?= $go ? 'Online' : 'Offline' ?></b></div></div>
<?php if ($d['duty']['ready'] && !$d['duty']['suspended']): ?><button type="button" class="tbtn wide rx-big" data-sl-action="ajax/sl/rider_ops_ajax.php" data-p-op="online" data-p-value="<?= $go ? 0 : 1 ?>"<?= $go ? ' data-sl-confirm="Go offline? Dispatch cannot give you new jobs. Jobs you have stay with you."' : '' ?> data-sl-reload><?= $go ? 'Go offline' : 'Go online' ?></button><?php endif; ?></section>
</div></main>
