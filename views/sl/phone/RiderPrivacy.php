<?php
/**
 * M-RPrivacy: location sharing, from what the system really does. Points are recorded only while today's route is
 * loading or on the way and the route screen is open (rp_recordPing(), dataJs/sl/rider_route.js); one delivery can be
 * shared for a moment from its own screen (ajax/sl/rider_position.php). Customers never get a rider's position.
 */
$slPhone['tab'] = 'Menu';
include __DIR__ . '/_rk.php';
if (empty($d['isRider'])) { ro_notRider(true, 'Location sharing'); return; }
echo rk_top('Location sharing', '', sl_route('RiderSafety'));
$r = $d['route']; $sh = $d['share']; $t = $d['today'];
$on = $r || $sh;
$started = $r && $r['started_at'] ? sl_date($r['started_at'], 'H:i') : '';
?>
<section class="mx-card v2-next"><div class="v2-nh"><span class="mx-li"><i class="ic i-pin" aria-hidden="true"></i></span><span class="mx-rm"><b><?= $on ? 'Sharing can be on now' : 'Not sharing' ?></b><small><?= $r ? 'Your route is ' . ($r['status'] === 'onroute' ? 'on the way' . ($started !== '' ? ' since ' . h($started) : '') : 'being loaded') . '. Your position is sent while the Route screen is open. It stops when you leave that screen or finish the route.' : ($sh ? 'You are sharing one delivery. It stops when you leave its screen.' : 'Your position is sent only while you work a planned route or share a delivery yourself.') ?></small></span><?= rk_pill($on ? 'onway' : 'plain', $on ? 'On' : 'Off') ?></div>
<?php if ($sh): ?><button type="button" class="mx-btn sec" data-rk-stop="<?= (int) $sh->request_id ?>">Stop sharing delivery #<?= (int) $sh->request_id ?></button>
<?php elseif ($r): ?><a class="mx-btn sec" href="<?= h(sl_route('RiderMap')) ?>">Open the Route screen</a><?php endif; ?></section>
<div class="mx-sec"><h2>Who sees it</h2></div>
<section class="mx-card">
<?= rk_note('check', 'Dispatch', 'While you load or work today’s route, or share a delivery', 'add') ?>
<?= rk_note('x', 'Customers', 'They see the status and the planned time, never your position', 'del') ?>
<?= rk_note('x', 'Everyone else', 'Never, and not after your route', 'del') ?>
</section>
<section class="mx-card mx-kv">
  <div><span><i class="ic ic-sm i-clock" aria-hidden="true"></i>Points kept for</span><b><?= (int) RK_KEEP_DAYS ?> days</b></div>
  <div><span><i class="ic ic-sm i-phone" aria-hidden="true"></i>Phone permission</span><b data-rk-perm aria-live="polite">Set in your phone</b></div>
  <div><span><i class="ic ic-sm i-user" aria-hidden="true"></i>On duty</span><b><?= $d['duty']['online'] ? 'Online' : 'Offline' ?></b></div>
</section>
<?php if ($d['duty']['ready'] && !$d['duty']['suspended']): $go = $d['duty']['online']; ?>
<div class="mx-btns"><button type="button" class="mx-btn sec" data-sl-action="ajax/sl/rider_ops_ajax.php" data-p-op="online" data-p-value="<?= $go ? 0 : 1 ?>"<?= $go ? ' data-sl-confirm="Go offline? Dispatch cannot give you new jobs. Jobs you already have stay with you, and an open Route screen still shares your position."' : '' ?> data-sl-reload><i class="ic ic-sm i-user" aria-hidden="true"></i><?= $go ? 'Go offline' : 'Go online' ?></button></div>
<?php endif; ?>
<section class="mx-card mx-list">
<?= sl_mxRow('layers', 'Location is off?', 'You can still work from the stop list', rk_ch(), sl_route('RiderQueue')) ?>
<button type="button" class="mx-row" data-sheet="trail" aria-haspopup="dialog"><span class="mx-li"><i class="ic i-route" aria-hidden="true"></i></span><span class="mx-rm"><b>See today’s trail</b><small><?= $t['n'] ? $t['n'] . ' points recorded' : 'Nothing recorded today' ?></small></span><?= rk_ch() ?></button>
</section>
<p class="mx-note">Turn location off for this site in your phone’s settings to stop it completely.</p>
</main>
<?php
$html = '<div class="v2-shb">';
if ($t['n']) {
    $html .= '<section class="mx-card mx-kv"><div><span>From</span><b>' . h(sl_date($t['a'], 'H:i')) . '</b></div><div><span>To</span><b>' . h(sl_date($t['b'], 'H:i')) . '</b></div>' . ($t['m'] > 0 ? '<div><span>Distance</span><b>' . h(round($t['m'] / 1000, 1) . ' km') . '</b></div>' : '') . '</section></div>';
    foreach ($t['pts'] as $p) $html .= '<a class="mx-row" href="' . h('https://www.google.com/maps/search/?' . http_build_query(['api' => 1, 'query' => $p['lat'] . ',' . $p['lng']])) . '" target="_blank" rel="noopener"><span class="mx-li"><i class="ic i-pin" aria-hidden="true"></i></span><span class="mx-rm"><b>' . h(sl_date($p['recorded_at'], 'H:i:s')) . '</b><small>' . ($p['accuracy_m'] !== null ? 'Within ' . (int) $p['accuracy_m'] . ' m' : 'Accuracy not sent') . '</small></span>' . rk_ch() . '</a>';
    if ($t['n'] > count($t['pts'])) $html .= '<p class="mx-note" style="padding:8px 16px">The newest ' . count($t['pts']) . ' of ' . (int) $t['n'] . ' points.</p>';
} else {
    $html .= '<p>We recorded no position today.' . ($d['kept']['n'] ? ' The last one is from ' . h(sl_date($d['kept']['last'], 'M j, H:i')) . '. ' . (int) $d['kept']['n'] . ' points of the last ' . RK_KEEP_DAYS . ' days are still kept.' : '') . '</p></div>';
}
sl_phoneSheet('trail', 'What we recorded today', $html);
