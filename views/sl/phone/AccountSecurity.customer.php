<?php
/**
 * M-CSecurity "Security and ID": the customer's own sign-in security (account_security.php).
 * $d = sl_accountSecurityData() (devices, sign-ins, passkeys) + $d['profile'] = sl_profileEditData() (password age,
 * WhatsApp number, ID card, checklist). Writes go to the same endpoints as the web pages:
 *   ajax/sl/account_security_ajax.php (revoke_device, revoke_all_devices), ajax/sl/passkey_ajax.php (passkey.js),
 *   ajax/send_profile_phone_otp_ajax.php / verify_profile_phone_otp_ajax.php (WhatsApp code),
 *   ajax/save_profile_document_ajax.php (ID type, number and photos through sl_idDialogsHtml()).
 */
require_once __DIR__ . '/_cmore.php';
$slPhone['tab'] = 'Menu';
$p = (array) ($d['profile'] ?? []);
$r = $p['row'] ?? null;
$id = (int) ($r->id ?? $_SESSION['userid']);
$doc = (array) ($p['doc'] ?? []);
$pw = (array) ($p['pass'] ?? []);
$ps = (string) ($p['phoneStatus'] ?? 'unknown');
$phone = trim((string) ($r->phone ?? ''));
$types = (array) ($p['docTypes'] ?? []);
if (($doc['type'] ?? '') !== '' && !isset($types[$doc['type']])) $types[$doc['type']] = $doc['type'];
$items = (int) ($p['items'] ?? 0); $done = (int) ($p['done'] ?? 0);
$pct = $items > 0 ? (int) round($done / $items * 100) : 0;
$dash = round(163.4 * $pct / 100, 1);
$todo = (array) ($p['todo'] ?? []);
$check = fn(string $k) => !in_array($k, $todo, true);
$dev = $d['dev']; $pk = $d['pk']; $devs = (array) $d['devices'];
$current = null; $others = [];
foreach ($devs as $dv) { if ($dv['current']) $current = $dv; else $others[] = $dv; }
if ($pk !== null) { $slPhone['scripts'][] = 'dataJs/sl/passkey.js'; }
$cmShare = 'Security and ID';
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-ph-cust.css')) ?>">
<?= sl_phoneTop('Security and ID', 'Keep your parcels safe', ['back' => sl_route('MyAccount')], sl_custMore($cmShare)) ?>
<main class="mx-body">
<?php if ($items > 0): ?>
<section class="b3-cd b3-sc1"><div class="b3-ch"><span class="mx-rm"><b><?= $done ?> of <?= $items ?> done</b><small><?= $todo ? 'Finish these so we can release parcels without delay' : 'Everything is in order' ?></small></span><span class="b3-ring" style="width:52px;height:52px" role="img" aria-label="Security <?= $pct ?>% complete"><svg viewBox="0 0 64 64" aria-hidden="true"><circle cx="32" cy="32" r="26" fill="none" stroke="var(--active)" stroke-width="6"/><circle cx="32" cy="32" r="26" fill="none" stroke="currentColor" stroke-width="6" stroke-linecap="round" stroke-dasharray="<?= $dash ?> 163.4" transform="rotate(-90 32 32)"/></svg><b><?= $pct ?>%</b></span></div>
<div class="b3-pb lg"><i style="width:<?= $pct ?>%"></i></div>
<ul class="b3-ck">
<li class="<?= $check('phone') ? 'on' : '' ?>"><i aria-hidden="true"><?= $check('phone') ? '<i class="ic ic-sm i-check" aria-hidden="true"></i>' : '' ?></i><span>WhatsApp number verified</span><?php if (!$check('phone')): ?><a href="#wa">Verify</a><?php endif; ?></li>
<li class="<?= $check('idno') ? 'on' : '' ?>"><i aria-hidden="true"><?= $check('idno') ? '<i class="ic ic-sm i-check" aria-hidden="true"></i>' : '' ?></i><span>ID number saved</span><?php if (!$check('idno')): ?><a href="#idcard">Add</a><?php endif; ?></li>
<li class="<?= $check('front') ? 'on' : '' ?>"><i aria-hidden="true"><?= $check('front') ? '<i class="ic ic-sm i-check" aria-hidden="true"></i>' : '' ?></i><span>ID front photo</span><?php if (!$check('front')): ?><button type="button" class="mx-lnk" data-idu-open="front">Add</button><?php endif; ?></li>
<?php if (!empty($doc['hasBackCol'])): ?><li class="<?= $check('back') ? 'on' : '' ?>"><i aria-hidden="true"><?= $check('back') ? '<i class="ic ic-sm i-check" aria-hidden="true"></i>' : '' ?></i><span>ID back photo</span><?php if (!$check('back')): ?><button type="button" class="mx-lnk" data-idu-open="back">Add</button><?php endif; ?></li><?php endif; ?>
<?php if (($pw['changed'] ?? '') !== '' || !empty($pw['expired'])): ?><li class="<?= $check('password') ? 'on' : '' ?>"><i aria-hidden="true"><?= $check('password') ? '<i class="ic ic-sm i-check" aria-hidden="true"></i>' : '' ?></i><span>Password not expired</span><?php if (!$check('password')): ?><a href="<?= h(sl_route('PasswordReset')) ?>">Change</a><?php endif; ?></li><?php endif; ?>
</ul></section>
<?php endif; ?>
<div class="mx-sec"><h2>Password</h2></div>
<a class="b3-cd b3-rw" href="<?= h(sl_route('PasswordReset')) ?>"><span class="mx-li"><i class="ic i-lock" aria-hidden="true"></i></span><span class="mx-rm"><b>Change password</b><small><?php if (($pw['ago'] ?? '') !== ''): ?>Changed <?= h($pw['ago']) ?><?= ($pw['next'] ?? '') !== '' ? (!empty($pw['expired']) ? ' · expired' : ' · expires ' . h($pw['next'])) : '' ?><?php else: ?>No change on record · a long, private password keeps parcels safe<?php endif; ?></small></span><?php if (!empty($pw['expired'])): ?><span class="b3-st bad">Expired</span><?php elseif (($pw['next'] ?? '') !== '' && strtotime($pw['next']) - time() < 21 * 86400): ?><span class="b3-st am">Soon</span><?php else: ?><span class="b3-lk">Change<i class="ic ic-sm i-right" aria-hidden="true"></i></span><?php endif; ?></a>
<div class="mx-sec" id="wa"><h2>WhatsApp number</h2></div>
<section class="b3-cd b3-pad"><div class="b3-ch"><span class="mx-rm"><b class="mono"><?= $phone !== '' ? h($phone) : 'No number on file' ?></b><small><?= $phone === '' ? 'Add it: codes and parcel updates come on WhatsApp' : ($ps === 'verified' ? 'Verified · used for codes and updates' : 'Not confirmed yet · confirm it below') ?></small></span><span class="b3-st <?= $ps === 'verified' && $phone !== '' ? 'ok' : 'am' ?>"><?= $phone === '' ? 'Missing' : ($ps === 'verified' ? 'Verified' : 'Not confirmed') ?></span></div>
<div id="pe-step1"><div class="b3-wa"><label class="mx-f"><small>New number with country code</small><input class="mx-in mx-inp mono" id="pe-phone-in" type="tel" inputmode="tel" autocomplete="tel" value="<?= h($phone) ?>" placeholder="+233 20 000 0000"></label><button type="button" class="b3-gh" id="pe-send">Send code</button></div></div>
<div id="pe-step2" hidden><small class="b3-lbl">Enter the 6-digit code we sent on WhatsApp to <b id="pe-masked"></b></small>
<div class="b3-c6" aria-hidden="true" id="pe-c6"><span></span><span></span><span></span><span></span><span></span><span></span></div>
<input class="mx-in mx-inp mono" id="pe-code" inputmode="numeric" autocomplete="one-time-code" maxlength="6" aria-label="6-digit code" style="letter-spacing:.3em;text-align:center">
<div class="b3-lks"><button type="button" class="mx-lnk" id="pe-resend">Resend code</button><button type="button" class="mx-lnk" id="pe-back">Use another number</button></div>
<button type="button" class="b3-cta" id="pe-verify" style="margin-top:8px"><i class="ic ic-sm i-check" aria-hidden="true"></i>Confirm number</button></div>
<div class="mx-ban info" id="pe-msg" hidden></div></section>
<div class="mx-sec" id="idcard"><h2>ID card</h2></div>
<form data-sl-form data-sl-reload action="ajax/save_profile_document_ajax.php" method="post">
<input type="hidden" name="id" value="<?= $id ?>">
<section class="b3-cd b3-pad">
<input type="hidden" name="document_type" id="pe-doc-type" value="<?= h((string) ($doc['type'] ?? '')) ?>">
<div class="b3-mini wide" role="radiogroup" aria-label="ID type" id="pe-doc-seg"><?php foreach ($types as $k => $l): $on = (string) $k === (string) ($doc['type'] ?? ''); ?><button type="button" role="radio" aria-checked="<?= $on ? 'true' : 'false' ?>" class="<?= $on ? 'on' : '' ?>" data-t="<?= h($k) ?>"><?= h($l) ?></button><?php endforeach; ?></div>
<label class="mx-f"><small><?= h(($doc['typeLabel'] ?? '') !== '' ? $doc['typeLabel'] . ' number' : 'ID number') ?></small><input class="mx-in mx-inp mono" name="document_number" value="<?= h($doc['number'] ?? '') ?>" autocomplete="off" placeholder="As printed on the card"></label>
<button type="submit" class="b3-gh">Save type and number</button>
<div class="b3-idp">
<?php foreach (['front' => 'Front', 'back' => 'Back'] as $side => $label): if ($side === 'back' && empty($doc['hasBackCol'])) continue; $url = (string) ($doc[$side] ?? ''); ?>
<div class="<?= $url !== '' ? 'ok' : '' ?>"><span><i class="ic <?= $url !== '' ? 'i-check' : 'i-upload' ?>" aria-hidden="true"></i></span><b><?= $label ?></b><small><?= $url !== '' ? 'On file' : 'JPG or PNG · 5 MB' ?></small><div><?php if ($url !== ''): ?><button type="button" class="mx-lnk" data-idv-open="<?= $side ?>">View</button><button type="button" class="mx-lnk" data-idu-open="<?= $side ?>">Replace</button><?php else: ?><button type="button" class="mx-lnk" data-idu-open="<?= $side ?>">Upload</button><?php endif; ?></div></div>
<?php endforeach; ?>
</div></section></form>
<div class="mx-sec"><h2>Fingerprint and face sign-in</h2></div>
<?php if ($pk !== null): ?>
<a class="b3-cd b3-rw" href="passkeys.php"><span class="mx-li"><i class="ic i-key" aria-hidden="true"></i></span><span class="mx-rm"><b><?= $pk['here'] ? 'On for this ' . h($d['place']) : ($pk['count'] ? 'On for ' . (int) $pk['count'] . ' device' . ($pk['count'] === 1 ? '' : 's') : 'Off') ?></b><small><?= $pk['here'] && $pk['count'] > 1 ? ((int) $pk['count'] - 1) . ' more device' . ($pk['count'] === 2 ? '' : 's') : 'Use your fingerprint, face or phone PIN instead of a password' ?></small></span><span class="b3-lk">Manage<i class="ic ic-sm i-right" aria-hidden="true"></i></span></a>
<?php else: ?>
<a class="b3-cd b3-rw" href="passkeys.php"><span class="mx-li"><i class="ic i-key" aria-hidden="true"></i></span><span class="mx-rm"><b>Not available yet</b><small>Fingerprint sign-in is not switched on for this system</small></span><span class="b3-lk">Details<i class="ic ic-sm i-right" aria-hidden="true"></i></span></a>
<?php endif; ?>
<div class="mx-sec" id="devices"><h2>Remembered devices</h2><?php if (count($others) > 3): ?><button type="button" class="mx-lnk" data-pe-reveal="pe-more-dev">Show all <?= count($devs) ?></button><?php endif; ?></div>
<section class="mx-card mx-list">
<div class="mx-row"><span class="mx-li"><i class="ic i-<?= $dev['form'] === 'desktop' ? 'monitor' : 'phone' ?>" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($dev['label']) ?></b><small><?= $current ? 'Remembered until ' . h($current['expires']) : 'This device is not remembered: a sign-in code is asked next time' ?></small></span><span class="b3-st ok">This <?= h($d['place']) ?></span></div>
<?php foreach ($others as $i => $dv): ?>
<div class="mx-row"<?= $i >= 3 ? ' hidden data-pe-more="pe-more-dev"' : '' ?>><span class="mx-li"><i class="ic i-<?= $dv['mobile'] ? 'phone' : 'monitor' ?>" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($dv['label']) ?></b><small><?= h(ucfirst($dv['used'])) ?> · until <?= h($dv['expires']) ?></small></span><button type="button" class="b3-x" data-sl-action="ajax/sl/account_security_ajax.php" data-p-op="revoke_device" data-p-id="<?= (int) $dv['id'] ?>" data-sl-confirm="Forget <?= h($dv['label']) ?>? It is asked for a sign-in code next time." data-sl-reload>Forget</button></div>
<?php endforeach; ?>
</section>
<?php if ($devs): ?><button type="button" class="b3-gh bad" data-sl-action="ajax/sl/account_security_ajax.php" data-p-op="revoke_all_devices" data-sl-confirm="Forget all <?= count($devs) ?> remembered <?= count($devs) === 1 ? 'device' : 'devices' ?>? Each one, this one included, is asked for a sign-in code next time." data-sl-reload>Forget all devices</button><?php else: ?><p class="mx-note">A device shows here after you choose “Remember this device” at sign-in.</p><?php endif; ?>
<div class="mx-sec"><h2>Recent sign-ins</h2></div>
<?php if ($d['signins']): ?>
<section class="mx-card mx-list">
<?php foreach ($d['signins'] as $s): ?>
<div class="mx-row"><span class="mx-li"><i class="ic i-<?= $s['ok'] ? 'check' : 'alert' ?>" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($s['at']) ?></b><small><?= h($s['device']) ?><?= $s['ip'] !== '' ? ' · ' . h($s['ip']) : '' ?></small></span><span class="mx-rr"><small><?= $s['ok'] ? 'Signed in' : 'Failed' ?></small></span></div>
<?php endforeach; ?>
</section>
<?php if ($d['failed']): ?><div class="mx-ban warn"><i class="ic ic-sm i-alert" aria-hidden="true"></i><span><?= (int) $d['failed'] ?> of your last <?= count($d['signins']) ?> sign-in attempts failed. If that was not you, change your password.</span></div><?php endif; ?>
<?php else: ?><section class="mx-card"><?= sl_mxEmpty('shield', 'No sign-ins recorded yet', 'Your recent sign-ins show here with the device and place.') ?></section><?php endif; ?>
<a class="b3-lk wide" href="<?= h(sl_route('PasswordReset')) ?>">Not you? Change your password<i class="ic ic-sm i-right" aria-hidden="true"></i></a>
<a class="b3-lk wide mut" href="close_account.php">Close account and download my data<i class="ic ic-sm i-right" aria-hidden="true"></i></a>
<div class="mx-sec"><h2>Where you are signed in</h2></div>
<section class="mx-card mx-list"><a class="mx-row" href="#devices"><span class="mx-li"><i class="ic i-monitor" aria-hidden="true"></i></span><span class="mx-rm"><b>Signed-in devices</b><small>Forget any device you don’t know</small></span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></a></section>
</main>
<?= $doc && function_exists('sl_idDialogsHtml') ? sl_idDialogsHtml($doc, ['canUpload' => true, 'endpoint' => 'ajax/save_profile_document_ajax.php', 'hidden' => ['id' => $id], 'fields' => ['front' => 'document_photo', 'back' => 'document_photo_back']]) : '' ?>
<script>
(function () {
  var seg = document.getElementById('pe-doc-seg');
  if (seg) seg.addEventListener('click', function (e) { var b = e.target.closest('[data-t]'); if (!b) return; seg.querySelectorAll('button').forEach(function (x) { var on = x === b; x.classList.toggle('on', on); x.setAttribute('aria-checked', on ? 'true' : 'false'); }); document.getElementById('pe-doc-type').value = b.getAttribute('data-t'); });
  document.addEventListener('click', function (e) { var r = e.target.closest('[data-pe-reveal]'); if (!r) return; document.querySelectorAll('[data-pe-more="' + r.getAttribute('data-pe-reveal') + '"]').forEach(function (x) { x.hidden = false; }); r.hidden = true; });
  var msg = document.getElementById('pe-msg'), phone = document.getElementById('pe-phone-in'), code = document.getElementById('pe-code'), c6 = document.getElementById('pe-c6');
  if (!phone) return;
  function note(t, bad) { msg.hidden = !t; msg.textContent = t || ''; msg.className = 'mx-ban ' + (bad ? 'bad' : 'info'); }
  function step(n) { document.getElementById('pe-step1').hidden = n !== 1; document.getElementById('pe-step2').hidden = n !== 2; }
  function done() { SL.toast('WhatsApp number saved'); setTimeout(function () { location.reload(); }, 600); }
  function paint() { var v = code.value.replace(/\D/g, ''); c6.querySelectorAll('span').forEach(function (s, i) { s.textContent = v[i] || ''; s.className = v[i] ? 'on' : (i === v.length ? 'cur' : ''); }); }
  code.addEventListener('input', paint); paint();
  function send(resend) {
    var v = phone.value.trim(); if (!v) { note('Enter your WhatsApp number', true); return; }
    var data = { phone: v }; if (resend) data.resend = 1;
    note('');
    SL.post('ajax/send_profile_phone_otp_ajax.php', data).then(function (j) {
      if (j.status !== 'success') { note(j.message || 'That number could not receive a WhatsApp message. Please use another number.', true); step(1); return; }
      if (j.otp_required === false) { done(); return; }
      document.getElementById('pe-masked').textContent = j.masked || v; step(2); note(resend ? 'A new code has been sent.' : ''); code.focus();
    }).catch(function () { note('Network error. Please try again.', true); });
  }
  document.getElementById('pe-send').addEventListener('click', function () { send(false); });
  document.getElementById('pe-resend').addEventListener('click', function () { send(true); });
  document.getElementById('pe-back').addEventListener('click', function () { step(1); note(''); phone.focus(); });
  document.getElementById('pe-verify').addEventListener('click', function () {
    var c = code.value.replace(/\D/g, ''); if (c.length < 4) { note('Enter the code from WhatsApp', true); return; }
    SL.post('ajax/verify_profile_phone_otp_ajax.php', { otp_code: c }).then(function (j) { if (j.status === 'success') done(); else note(j.message || 'Verification failed.', true); }).catch(function () { note('Network error. Please try again.', true); });
  });
})();
</script>
