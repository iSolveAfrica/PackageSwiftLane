<?php
/**
 * Rider app · Account (design: M-RMe). Data: sl_riderAccountData() in views/sl/data/rider_money.php.
 * Identity and vehicle come from the rider's user record (staff edit them); the payout account, navigation
 * app and offer sounds are saved per rider in cdb_rider_prefs. Tiers, document expiry dates, auto-accept,
 * voice, dark map and delivery-type filters have no backend and are left out.
 */
if (!isset($d)) { $d = []; }
$ph = !empty($GLOBALS['slRmPhone']);
$ajax = 'ajax/sl/rider_app_ajax.php';
$bell = sl_mxIcon('bell', 'Notifications', sl_route('Notifications'), (int) ($d['unread'] ?? 0));
echo sl_rmOpen($ph ? 'Everything' : 'Account', '', $d['isRider'] ? ['avatar' => $d['ini'], 'href' => sl_route('RiderAccount')] : ['back' => sl_route('Main')], $d['isRider'] ? $bell : '', true);
if (!$d['isRider']) { echo sl_rmNotRider(), sl_rmClose(); return; }
$p = $d['p'];
$a = $d['account'];
$ch = '<i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i>';
$vehLine = trim(($d['veh'] !== '' ? $d['veh'] : '') . ($d['plate'] !== '' ? ' · ' . $d['plate'] : ''), ' ·');
?>
<?php if ($ph):
    require_once CDP_ROOT . '/views/sl/phone/_desk.php';
    sl_deskAppearance();
    // every screen a rider can open: [id, icon, title, sub, href, other words people type]
    $all = [['jobs', 'box', 'Jobs', 'Today’s stops in order', sl_route('RiderQueue'), 'queue deliveries pickups'], ['tasks', 'inbox', 'Task list', 'New jobs from dispatch', sl_route('RiderTasks'), 'offers assigned new'], ['route', 'route', 'Route', 'Map of today’s stops', sl_route('RiderMap'), 'map planned order directions'], ['scan', 'scan', 'Pickup scan', 'Check parcels before you leave', sl_route('RiderScan'), 'barcode hub collect load'],
        ['vehicle', 'scooter', 'My vehicle', 'Vehicle, documents and routes', sl_route('RiderVehicle'), 'motorbike car plate insurance licence papers hours'], ['earn', 'dollar', 'Earnings', 'Your share by day and week', sl_route('RiderEarnings'), 'pay money income'], ['wallet', 'card', 'Wallet', $d['owed'] . ' owed to you', sl_route('RiderWallet'), 'payout cash money balance'], ['quests', 'rocket', 'Quests', 'Extra pay for a trip target', sl_route('RiderQuests'), 'bonus boost reward'], ['blocks', 'calendar', 'Delivery blocks', 'Hours you plan to ride', sl_route('RiderShifts'), 'shifts schedule hours'],
        ['ratings', 'star', 'Ratings', 'Finished and failed trips', sl_route('RiderRatings'), 'performance completion'], ['msg', 'message', 'Messages', 'Customers and dispatch', sl_route('RiderChat'), 'help contact chat call office'], ['safety', 'shield', 'Safety', 'Emergency numbers and checklist', sl_route('RiderSafety'), 'sos accident emergency'], ['collect', 'download', 'Collect at hub', 'Tick your parcels and take them', 'rider_collect.php', 'custody load pick up'], ['issue', 'flag', 'Report a stop problem', 'Refused, damaged, nobody home', 'rider_issue.php', 'failed customer address'], ['return', 'reply', 'Return to hub', 'Parcels you could not deliver', 'rider_return.php', 'failed back'], ['sync', 'upload', 'Waiting to send', 'What the server has confirmed', 'rider_sync.php', 'offline upload queue'], ['privacy', 'pin', 'Location sharing', 'When it is on and who sees it', 'rider_privacy.php', 'gps privacy position'], ['notif', 'bell', 'Notifications', 'Messages from the office', sl_route('Notifications'), 'alerts'], ['security', 'lock', 'Account security', 'Password and devices', sl_route('AccountSecurity'), 'password sign in']];
    require_once CDP_ROOT . '/helpers/sl_phone_tools.php';
    $all[] = ['photo', 'image', 'Photo and name', 'How your name shows in the app', 'my_photo.php', 'avatar picture'];
    $all[] = ['proof', 'image', 'Proof of delivery', 'Photos, codes and signatures', 'rider_proof.php', 'photo signature'];
    foreach (sl_phoneOwnTools() as [$l, $s, $ic, $u, $w]) $all[] = [strtok($u, '.'), $ic, $l, $s, $u, $w];
?>
<div class="mx-srch v2-find"><label><i class="ic i-search" aria-hidden="true"></i><input type="search" id="rm-find" placeholder="Search jobs, pay, safety…" aria-label="Search the rider app" autocomplete="off"></label></div>
<div class="v2-res" id="rm-res" hidden><section class="mx-card mx-list"><?php foreach ($all as [$k, $ic, $t, $sub, $href, $words]): ?><div class="mx-row" data-rm-tool="<?= h($k) ?>" data-words="<?= h(mb_strtolower($t . ' ' . $sub . ' ' . $words)) ?>"><a class="v2-ra" href="<?= h($href) ?>"><span class="mx-li"><i class="ic i-<?= h($ic) ?>" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($t) ?></b><small><?= h($sub) ?></small></span></a><button type="button" class="v2-pin" aria-pressed="false" aria-label="Pin <?= h($t) ?>"><i class="ic ic-sm i-star" aria-hidden="true"></i></button></div><?php endforeach; ?></section><p class="mx-note" id="rm-none" hidden>Nothing matches that. Try another word.</p></div>
<div class="v2-rest" id="rm-rest">
<div class="mx-sec"><h2>Pinned</h2><small>Search to pin others</small></div>
<section class="mx-act c4 v2-pins"><?php foreach ($all as [$k, $ic, $t, , $href]): ?><a href="<?= h($href) ?>" data-rm-pinned="<?= h($k) ?>" aria-label="<?= h($t) ?>"<?= in_array($k, ['jobs', 'route', 'scan', 'safety'], true) ? '' : ' hidden' ?>><span><i class="ic i-<?= h($ic) ?>" aria-hidden="true"></i></span><small><?= h($t) ?></small></a><?php endforeach; ?></section>
<button type="button" class="mx-card mx-row dsk-b rm-app" data-sheet="appearance" aria-haspopup="dialog"><span class="mx-li"><i class="ic i-moon" aria-hidden="true"></i></span><span class="mx-rm"><b>Appearance</b><small>Light, dark, text size and contrast</small></span><?= '<i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i>' ?></button>
<script>
(function () {
  var KEY = 'sl.rider.pins', q = document.getElementById('rm-find'), res = document.getElementById('rm-res'), rest = document.getElementById('rm-rest'), pins = ['jobs', 'route', 'scan', 'safety'];
  try { var p = JSON.parse(localStorage.getItem(KEY)); if (Array.isArray(p) && p.length) pins = p.slice(0, 8); } catch (e) {}
  function draw() {
    document.querySelectorAll('[data-rm-pinned]').forEach(function (a) { a.hidden = pins.indexOf(a.dataset.rmPinned) < 0; });
    document.querySelectorAll('[data-rm-tool]').forEach(function (r) { var on = pins.indexOf(r.dataset.rmTool) >= 0, b = r.querySelector('.v2-pin'); b.classList.toggle('on', on); b.setAttribute('aria-pressed', String(on)); });
  }
  q.addEventListener('input', function () {
    var t = q.value.trim().toLowerCase(), n = 0; res.hidden = !t; rest.hidden = !!t;
    document.querySelectorAll('[data-rm-tool]').forEach(function (r) { var m = r.dataset.words.indexOf(t) >= 0; r.hidden = !m; if (m) n++; });
    document.getElementById('rm-none').hidden = n > 0;
  });
  res.addEventListener('click', function (e) {
    var b = e.target.closest('.v2-pin'); if (!b) return;
    var k = b.closest('[data-rm-tool]').dataset.rmTool, i = pins.indexOf(k);
    if (i >= 0) { if (pins.length > 1) pins.splice(i, 1); } else { pins.push(k); if (pins.length > 8) pins.shift(); }
    try { localStorage.setItem(KEY, JSON.stringify(pins)); } catch (x) {}
    draw();
  });
  draw();
})();
</script>
<?php endif; ?>
<div class="mxp-grid">
<div class="mxp-col">
<a class="rd-pf" href="<?= h(sl_route('RiderRatings')) ?>"><span class="rd-ph"><?= h($d['ini']) ?><?php if ($d['active']): ?><i aria-hidden="true"><i class="ic ic-sm i-check" aria-hidden="true"></i></i><?php endif; ?></span><span class="mx-rm"><b><?= h($d['name']) ?></b><small><?= sl_num($p['done']) ?> trips in 90 days · <?= $ph ? 'since' : 'rider since' ?> <?= h($d['since']) ?></small><small><?= $vehLine !== '' ? h($vehLine) : 'No vehicle on your record' ?></small><?php if ($ph && $d['zone'] !== ''): ?><small><i class="ic ic-sm i-pin" aria-hidden="true"></i> <?= h($d['zone']) ?></small><?php endif; ?></span><?php if ($d['zone'] !== '' && !$ph): ?><span class="rd-tier rm-zone"><i class="ic ic-sm i-pin" aria-hidden="true"></i> <?= h($d['zone']) ?></span><?php endif; ?></a>
<section class="mx-k c3">
  <?= sl_mxKpi('check', 'Finished', (string) $p['done'], '90 days') ?>
  <?= sl_mxKpi('thumb', 'Completion', $p['finish'] !== null ? $p['finish'] . '%' : '—', 'of attempts') ?>
  <?= sl_mxKpi('clock', 'Handover', $d['handover'], 'door deliveries') ?>
</section>
<?= sl_mxSec('Your details') ?>
<section class="mx-card mx-list">
  <?= sl_mxRow('phone', $d['phone'] !== '' ? $d['phone'] : 'No phone number', 'Phone on your record') ?>
  <?php if ($d['email'] !== ''): ?><?= sl_mxRow('mail', $d['email'], 'Email on your record') ?><?php endif; ?>
  <?php foreach ($d['docs'] as $x): ?><?= sl_mxRow($x['icon'], $x['title'], $x['sub'], $x['pill'] !== '' ? '<span class="sl-pill ' . h($x['cls']) . '">' . h($x['pill']) . '</span>' : '') ?><?php endforeach; ?>
</section>
<p class="mx-note">The office keeps these details. To change your phone, vehicle or documents, <?php if ($ph): ?>contact the office.<?php else: ?><a class="mx-lnk rm-inl" href="<?= h(sl_route('RiderChat')) ?>">contact the office</a>.<?php endif; ?></p>
<div id="payout"></div>
<?= sl_mxSec('Payout') ?>
<section class="mx-card mx-list">
  <?= sl_mxRow($a['method'] === 'bank' ? 'card' : ($a['method'] === 'cash' ? 'dollar' : 'phone'), $a['set'] ? $a['label'] . ($a['provider'] !== '' ? ' · ' . $a['provider'] : '') . ($a['masked'] !== '' ? ' · ' . $a['masked'] : '') : 'No payout account saved', $a['set'] ? ($a['name'] !== '' ? $a['name'] : 'You collect your pay at the office') : 'Add one so the office knows where to pay you') ?>
  <?= sl_mxRow('card', 'Wallet', 'Owed to you now', '<b>' . h($d['owed']) . '</b>', sl_route('RiderWallet')) ?>
</section>
<?php if ($d['ready']): ?>
<details class="rm-details"<?= $a['set'] ? '' : ' open' ?>><summary class="mx-btn sec"><i class="ic ic-sm i-<?= $a['set'] ? 'edit' : 'plus' ?>" aria-hidden="true"></i><?= $a['set'] ? 'Change payout account' : 'Add payout account' ?></summary>
<section class="mx-card mx-form"><form data-sl-form data-sl-reload action="<?= h($ajax) ?>" method="post">
  <input type="hidden" name="op" value="payout_account">
  <label class="mx-f"><small>How you want to be paid</small><select class="mx-in" name="method" data-rm-method><?php foreach ($a['labels'] as $k => $l): ?><option value="<?= h($k) ?>"<?= ($a['method'] ?: 'momo') === $k ? ' selected' : '' ?>><?= h($l) ?></option><?php endforeach; ?></select></label>
  <div class="rm-fields" data-rm-method-fields<?= $a['method'] === 'cash' ? ' hidden' : '' ?>>
  <label class="mx-f"><small>Network or bank</small><input class="mx-in" name="provider" maxlength="60" value="<?= h($a['provider']) ?>" autocomplete="off"></label>
  <label class="mx-f"><small>Name on the account</small><input class="mx-in" name="name" maxlength="100" value="<?= h($a['name']) ?>" autocomplete="name"></label>
  <label class="mx-f"><small>Number<?= $a['masked'] !== '' ? ' · saved: ' . h($a['masked']) : '' ?></small><input class="mx-in" name="number" inputmode="tel" maxlength="40" value="" autocomplete="off" placeholder="<?= $a['masked'] !== '' ? 'Type the full number again' : '' ?>"></label>
  </div>
  <button type="submit" class="mx-btn">Save payout account</button>
  <p class="mx-note">The office uses this when it pays you. It is not checked with your network or bank, so type it carefully.</p>
</form></section></details>
<?php endif; ?>
</div>
<div class="mxp-col">
<?= sl_mxSec('Preferences') ?>
<?php if ($d['ready']): ?>
<section class="mx-card mx-form">
  <div class="mx-f"><small id="rm-nav-l">Navigation app</small><div class="mx-fseg" role="group" aria-labelledby="rm-nav-l" data-rm-pref="nav_app" data-rm-url="<?= h($ajax) ?>"><?php foreach (['google' => 'Google Maps', 'waze' => 'Waze'] as $k => $l): ?><button type="button" class="<?= $d['nav'] === $k ? 'on' : '' ?>" aria-pressed="<?= $d['nav'] === $k ? 'true' : 'false' ?>" data-value="<?= h($k) ?>"><?= h($l) ?></button><?php endforeach; ?></div></div>
</section>
<?php if ($ph): ?><section class="mx-card mx-list"><button type="button" class="mx-row mx-thr" role="switch" aria-checked="<?= $d['sounds'] ? 'true' : 'false' ?>" aria-label="Offer sounds" data-rm-switch="offer_sounds" data-rm-url="<?= h($ajax) ?>"><span class="mx-li"><i class="ic i-bell" aria-hidden="true"></i></span><span class="mx-rm"><b>Offer sounds</b><small>Chime when a new job is offered to you</small></span><span class="mx-sw<?= $d['sounds'] ? ' on' : '' ?>" aria-hidden="true"></span></button></section>
<script>
document.addEventListener('click', function (e) {
  var b = e.target.closest('[data-rm-switch]'); if (!b || b.getAttribute('aria-busy') === 'true' || !window.SL || !SL.post) return;
  var on = b.getAttribute('aria-checked') !== 'true';
  function set(v) { b.setAttribute('aria-checked', String(v)); b.querySelector('.mx-sw').classList.toggle('on', v); }
  set(on); b.setAttribute('aria-busy', 'true');
  SL.post(b.dataset.rmUrl, { key: b.dataset.rmSwitch, value: on ? 1 : 0 }).then(function (j) { if (j.success !== true) set(!on); if (SL.toast && j.message) SL.toast(j.message, j.success !== true); }).catch(function () { set(!on); if (SL.toast) SL.toast('No connection. Not saved.', true); }).finally(function () { b.removeAttribute('aria-busy'); });
});
</script>
<?php else: ?><section class="mx-card mx-tgs"><?= sl_mxToggle('Offer sounds', 'Chime when a new job is offered to you', $d['sounds'], $ajax, 'offer_sounds') ?></section><?php endif; ?>
<?php else: ?><div class="mx-ban warn"><i class="ic ic-sm i-alert" aria-hidden="true"></i><span>Preferences are not set up on this system yet.</span></div><?php endif; ?>
<?= sl_mxSec('More') ?>
<section class="mx-card mx-list">
  <?= sl_mxRow('scooter', 'My vehicle', $vehLine !== '' ? $vehLine : 'Vehicle, documents and routes', $ch, sl_route('RiderVehicle')) ?>
  <?= sl_mxRow('calendar', $ph ? 'Delivery blocks' : 'Shifts', $d['nextShift'] !== '' ? 'Next block ' . $d['nextShift'] : 'No blocks booked', $ch, sl_route('RiderShifts')) ?>
  <?= sl_mxRow('rocket', 'Quests', $d['liveQuests'] ? $d['liveQuests'] . ($d['liveQuests'] === 1 ? ' quest' : ' quests') . ' running' : 'No quests are running', $ch, sl_route('RiderQuests')) ?>
  <?= sl_mxRow('star', $ph ? 'Ratings' : 'Performance', $p['finish'] !== null ? $p['finish'] . '% completion · ' . $p['done'] . ' trips' : 'Finished and failed trips', $ch, sl_route('RiderRatings')) ?>
  <?= sl_mxRow('shield', 'Safety', $d['contact']['set'] ? 'Emergency contact: ' . $d['contact']['name'] : 'Add an emergency contact', $ch, sl_route('RiderSafety')) ?>
  <?= sl_mxRow('message', $ph ? 'Messages' : 'Help and contact', 'Call or message dispatch', $ch, sl_route('RiderChat')) ?>
  <?= sl_mxRow('bell', 'Notifications', $d['unread'] ? $d['unread'] . ' unread' : 'Nothing new', $ch, sl_route('Notifications')) ?>
  <?= sl_mxRow('lock', 'Account security', 'Password, sign-in and devices', $ch, sl_route('AccountSecurity')) ?>
</section>
<?php if ($ph): ?>
<?= sl_mxSec('On the road') ?>
<section class="mx-card mx-list">
  <?= sl_mxRow('truck', 'Load today’s route', 'Tick your parcels at the hub', $ch, sl_route('RiderMap', ['view' => 'load'])) ?>
  <?= sl_mxRow('download', 'Collect at hub', 'Parcels of your new jobs', $ch, 'rider_collect.php') ?>
  <?= sl_mxRow('alert', 'Report a stop problem', 'Refused, damaged, nobody home', $ch, 'rider_issue.php') ?>
  <?= sl_mxRow('reply', 'Return to hub', 'Parcels you could not deliver', $ch, 'rider_return.php') ?>
  <?= sl_mxRow('upload', 'Waiting to send', 'What the server has confirmed', $ch, 'rider_sync.php') ?>
  <?= sl_mxRow('pin', 'Location sharing', 'When it is on and who sees it', $ch, 'rider_privacy.php') ?>
</section>
<?php endif; ?>
<section class="mx-card mx-list"><a class="mx-row bad" href="logout.php"><span class="mx-li"><i class="ic i-logout" aria-hidden="true"></i></span><span class="mx-rm"><b>Sign out</b></span></a></section>
<p class="mx-note"><?= h(trim($d['site'] . ' rider app' . ($d['version'] !== '' ? ' · version ' . $d['version'] : ''))) ?> · Rider ID <?= h($d['riderRef']) ?></p>
<?php if ($ph) echo '</div>'; ?>
</div>
</div>
<?= sl_rmClose() ?>
