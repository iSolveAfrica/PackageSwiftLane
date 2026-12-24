<?php
/**
 * Phone Menu of the rider app (rider_account.php): search, pinned places, the profile card, then every place in groups.
 * $d = sl_riderAccountData() (views/sl/data/rider_money.php). The payout account and the rider's details open as sheets;
 * rider_account.php#payout opens the first one. The computer page is views/sl/pages/RiderAccount.php.
 */
$GLOBALS['slRmPhone'] = true;
$slPhone['cls'] = 'rs-r';
$slPhone['tab'] = 'Account';
$slPhone['scripts'][] = 'dataJs/sl/rider_app.js';
echo '<link rel="stylesheet" href="' . h(cdp_asset('assets/swiftlane/pwa/phone-rider-v2.css')) . '">';
echo sl_rmOpen('Menu', '', $d['isRider'] ? ['avatar' => $d['ini'], 'href' => sl_route('RiderAccount')] : ['back' => sl_route('Main')], $d['isRider'] ? sl_mxIcon('bell', 'Notifications', sl_route('Notifications'), (int) ($d['unread'] ?? 0)) : '', true);
if (!$d['isRider']) { echo sl_rmNotRider(), sl_rmClose(); return; }
require_once __DIR__ . '/_desk.php';
require_once CDP_ROOT . '/helpers/sl_phone_tools.php';
$p = $d['p'];
$a = $d['account'];
$ajax = 'ajax/sl/rider_app_ajax.php';
$ch = '<i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i>';
$veh = trim(($d['veh'] !== '' ? $d['veh'] : '') . ($d['plate'] !== '' ? ' · ' . $d['plate'] : ''), ' ·');
$paid = $a['set'] ? $a['label'] . ($a['provider'] !== '' ? ' · ' . $a['provider'] : '') . ($a['masked'] !== '' ? ' · ' . $a['masked'] : '') : 'Not set yet';

// the groups: [id, icon, name, small line (only when it says something), address, other words people type]
$groups = [
    'Work' => [['jobs', 'box', 'Jobs', '', sl_route('RiderQueue'), 'today stops queue deliveries pickups'], ['route', 'route', 'Route', '', sl_route('RiderMap'), 'map planned order directions'], ['proof', 'image', 'Proof', '', 'rider_proof.php', 'photo signature code delivered'], ['scan', 'scan', 'Scan', '', sl_route('RiderScan'), 'barcode label check pickup'], ['return', 'reply', 'Return to hub', '', 'rider_return.php', 'failed back']],
    'Money' => [['wallet', 'card', 'Wallet', sl_moneyExact(sl_rmBalance($d['id'])['owed']) . ' owed to you', sl_route('RiderWallet'), 'payout cash money balance'], ['earn', 'dollar', 'Earnings', '', sl_route('RiderEarnings'), 'pay money income week'], ['quests', 'rocket', 'Quests', $d['liveQuests'] ? $d['liveQuests'] . ' running' : '', sl_route('RiderQuests'), 'bonus boost reward']],
    'Me' => [['vehicle', 'scooter', 'My vehicle', $veh, sl_route('RiderVehicle'), 'motorbike car plate insurance hours'], ['blocks', 'calendar', 'Shifts', $d['nextShift'] !== '' ? 'Next ' . $d['nextShift'] : 'No shifts booked', sl_route('RiderShifts'), 'schedule hours blocks'], ['ratings', 'star', 'Ratings', $p['finish'] !== null ? $p['finish'] . '% finished' : '', sl_route('RiderRatings'), 'performance completion'], ['docs', 'folder', 'Documents', '', sl_route('RiderVehicle') . '#papers', 'licence insurance papers'], ['myhr', 'user', 'My HR', '', 'my_hr.php', 'leave payslip attendance']],
    'Help' => [['msg', 'message', 'Chat', '', sl_route('RiderChat'), 'help contact call office dispatch messages'], ['safety', 'shield', 'Safety', $d['contact']['set'] ? 'Emergency contact: ' . $d['contact']['name'] : 'Add an emergency contact', sl_route('RiderSafety'), 'sos accident emergency']],
];
// places without a row of their own: found by searching, and can be pinned
$all = array_merge(...array_values($groups));
array_push($all, ['tasks', 'inbox', 'New jobs', '', sl_route('RiderTasks'), 'offers assigned task list'], ['collect', 'download', 'Collect at hub', '', 'rider_collect.php', 'custody load pick up'], ['load', 'truck', 'Load today’s route', '', sl_route('RiderMap', ['view' => 'load']), 'hub parcels tick'], ['issue', 'flag', 'Report a problem', '', 'rider_issue.php', 'refused damaged failed customer address nobody home'], ['sync', 'upload', 'Waiting to send', '', 'rider_sync.php', 'offline upload queue'], ['privacy', 'pin', 'Location sharing', '', 'rider_privacy.php', 'gps privacy position'], ['notif', 'bell', 'Notifications', '', sl_route('Notifications'), 'alerts'], ['security', 'lock', 'Security', '', sl_route('AccountSecurity'), 'password sign in devices'], ['photo', 'image', 'Photo and name', '', 'my_photo.php', 'avatar picture profile']);
foreach (sl_phoneOwnTools() as [$l, , $ic, $u, $w]) $all[] = [strtok($u, '.'), $ic, $l, '', $u, $w];

sl_deskAppearance();
sl_phoneSheet('details', 'Your details', '<div class="v2-shl">' . sl_mxRow('phone', $d['phone'] !== '' ? $d['phone'] : 'No phone number', 'Phone') . ($d['email'] !== '' ? sl_mxRow('mail', $d['email'], 'Email') : '') . ($d['zone'] !== '' ? sl_mxRow('pin', $d['zone'], 'Zone') : '')
    . implode('', array_map(fn($x) => sl_mxRow($x['icon'], $x['title'], $x['sub'], $x['pill'] !== '' ? '<span class="sl-pill ' . h($x['cls']) . '">' . h($x['pill']) . '</span>' : ''), $d['docs'])) . sl_mxRow('user', $d['riderRef'], 'Rider number' . ($d['version'] !== '' ? ' · app version ' . $d['version'] : '')) . sl_mxRow('image', 'Photo and name', '', $ch, 'my_photo.php') . sl_mxRow('message', 'Ask the office to change something', '', $ch, sl_route('RiderChat')) . '</div>');
if ($d['ready']) {
    ob_start(); ?>
<form class="v2-shb rm-pay" data-sl-form data-sl-reload action="<?= h($ajax) ?>" method="post">
  <input type="hidden" name="op" value="payout_account">
  <label class="mx-f"><small>How you want to be paid</small><select class="mx-in" name="method" data-rm-method><?php foreach ($a['labels'] as $k => $l): ?><option value="<?= h($k) ?>"<?= ($a['method'] ?: 'momo') === $k ? ' selected' : '' ?>><?= h($l) ?></option><?php endforeach; ?></select></label>
  <div class="rm-fields" data-rm-method-fields<?= $a['method'] === 'cash' ? ' hidden' : '' ?>>
  <label class="mx-f"><small>Network or bank</small><input class="mx-in" name="provider" maxlength="60" value="<?= h($a['provider']) ?>" autocomplete="off"></label>
  <label class="mx-f"><small>Name on the account</small><input class="mx-in" name="name" maxlength="100" value="<?= h($a['name']) ?>" autocomplete="name"></label>
  <label class="mx-f"><small>Number<?= $a['masked'] !== '' ? ' · saved: ' . h($a['masked']) : '' ?></small><input class="mx-in" name="number" inputmode="tel" maxlength="40" value="" autocomplete="off" placeholder="<?= $a['masked'] !== '' ? 'Type the full number again' : '' ?>"></label>
  </div>
  <button type="submit" class="mx-btn">Save</button>
</form>
<?php sl_phoneSheet('payout', 'Payout account', (string) ob_get_clean());
}
?>
<div class="mx-srch v2-find"><label><i class="ic i-search" aria-hidden="true"></i><input type="search" id="rm-find" placeholder="Search jobs, pay, safety…" aria-label="Search the rider app" autocomplete="off"></label></div>
<div class="v2-res" id="rm-res" hidden><section class="mx-card mx-list"><?php foreach ($all as [$k, $ic, $t, $sub, $href, $words]): ?><div class="mx-row" data-rm-tool="<?= h($k) ?>" data-words="<?= h(mb_strtolower($t . ' ' . $sub . ' ' . $words)) ?>"><a class="v2-ra" href="<?= h($href) ?>"><span class="mx-li"><i class="ic i-<?= h($ic) ?>" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($t) ?></b><?php if ($sub !== ''): ?><small><?= h($sub) ?></small><?php endif; ?></span></a><button type="button" class="v2-pin" aria-pressed="false" aria-label="Pin <?= h($t) ?>"><i class="ic ic-sm i-star" aria-hidden="true"></i></button></div><?php endforeach; ?></section><p class="mx-note" id="rm-none" hidden>Nothing matches that. Try another word.</p></div>
<div class="v2-rest" id="rm-rest">
<div class="mx-sec"><h2>Pinned</h2><small>Search to pin others</small></div>
<section class="mx-act c4 v2-pins"><?php foreach ($all as [$k, $ic, $t, , $href]): ?><a href="<?= h($href) ?>" data-rm-pinned="<?= h($k) ?>" aria-label="<?= h($t) ?>"<?= in_array($k, ['jobs', 'route', 'scan', 'safety'], true) ? '' : ' hidden' ?>><span><i class="ic i-<?= h($ic) ?>" aria-hidden="true"></i></span><small><?= h($t) ?></small></a><?php endforeach; ?></section>
<button type="button" class="rd-pf rm-app" data-sheet="details" aria-haspopup="dialog"><span class="rd-ph"><?= h($d['ini']) ?><?php if ($d['active']): ?><i aria-hidden="true"><i class="ic ic-sm i-check" aria-hidden="true"></i></i><?php endif; ?></span><span class="mx-rm"><b><?= h($d['name']) ?></b><small><?= sl_num($p['done']) ?> trips in 90 days · since <?= h($d['since']) ?></small><?php if ($veh !== ''): ?><small><?= h($veh) ?></small><?php endif; ?></span><?= $ch ?></button>
<?php foreach ($groups as $g => $rows): ?>
<?= sl_mxSec($g) ?>
<section class="mx-card mx-list"><?php foreach ($rows as [, $ic, $t, $sub, $href]) echo sl_mxRow($ic, $t, $sub, $ch, $href); ?>
<?php if ($g === 'Money' && $d['ready']): ?><button type="button" class="mx-row rm-app" data-sheet="payout" aria-haspopup="dialog"><span class="mx-li"><i class="ic i-dollar" aria-hidden="true"></i></span><span class="mx-rm"><b>Payout account</b><small><?= h($paid) ?></small></span><?= $ch ?></button><?php endif; ?></section>
<?php endforeach; ?>
<?= sl_mxSec('App') ?>
<section class="mx-card mx-list">
<button type="button" class="mx-row rm-app" data-sheet="appearance" aria-haspopup="dialog"><span class="mx-li"><i class="ic i-moon" aria-hidden="true"></i></span><span class="mx-rm"><b>Appearance</b><small>Colours and text size</small></span><?= $ch ?></button>
<?php if ($d['ready']): ?>
<div class="mx-row rm-navr"><span class="mx-li"><i class="ic i-route" aria-hidden="true"></i></span><span class="mx-rm"><b id="rm-nav-l">Navigation app</b></span><div class="mx-fseg" role="group" aria-labelledby="rm-nav-l" data-rm-pref="nav_app" data-rm-url="<?= h($ajax) ?>"><?php foreach (['google' => 'Google', 'waze' => 'Waze'] as $k => $l): ?><button type="button" class="<?= $d['nav'] === $k ? 'on' : '' ?>" aria-pressed="<?= $d['nav'] === $k ? 'true' : 'false' ?>" data-value="<?= h($k) ?>"><?= h($l) ?></button><?php endforeach; ?></div></div>
<button type="button" class="mx-row mx-thr" role="switch" aria-checked="<?= $d['sounds'] ? 'true' : 'false' ?>" aria-label="Offer sounds" data-rm-switch="offer_sounds" data-rm-url="<?= h($ajax) ?>"><span class="mx-li"><i class="ic i-bell" aria-hidden="true"></i></span><span class="mx-rm"><b>Offer sounds</b></span><span class="mx-sw<?= $d['sounds'] ? ' on' : '' ?>" aria-hidden="true"></span></button>
<?php endif; ?>
<?= sl_mxRow('pin', 'Location sharing', '', $ch, 'rider_privacy.php') . sl_mxRow('lock', 'Security', '', $ch, sl_route('AccountSecurity')) ?>
<a class="mx-row bad" href="logout.php"><span class="mx-li"><i class="ic i-logout" aria-hidden="true"></i></span><span class="mx-rm"><b>Sign out</b></span></a>
</section>
</div>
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
<script>
document.addEventListener('click', function (e) {
  var b = e.target.closest('[data-rm-switch]'); if (!b || b.getAttribute('aria-busy') === 'true' || !window.SL || !SL.post) return;
  var on = b.getAttribute('aria-checked') !== 'true';
  function set(v) { b.setAttribute('aria-checked', String(v)); b.querySelector('.mx-sw').classList.toggle('on', v); }
  set(on); b.setAttribute('aria-busy', 'true');
  SL.post(b.dataset.rmUrl, { key: b.dataset.rmSwitch, value: on ? 1 : 0 }).then(function (j) { if (j.success !== true) set(!on); if (SL.toast && j.message) SL.toast(j.message, j.success !== true); }).catch(function () { set(!on); if (SL.toast) SL.toast(SL.netError || 'No connection. Not saved.', true); }).finally(function () { b.removeAttribute('aria-busy'); });
});
</script>
<script>
/* rider_account.php#payout opens the payout account */
(function () { function go() { if (location.hash === '#payout' && window.SL && SL.sheet) SL.sheet('payout'); } addEventListener('load', go); addEventListener('hashchange', go); })();
</script>
<?= sl_rmClose() ?>
