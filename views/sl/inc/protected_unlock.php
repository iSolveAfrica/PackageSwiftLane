<?php
/** Password confirmation before a protected area (helpers/protected_area.php sl_protectedGuard). Expects $area, $label, $name, $back, $csrf, $csrfParam, $title. */
?><!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow">
<meta name="csrf-token" content="<?= h($csrf) ?>"><title>Protected area · <?= h($label) ?></title>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/swiftlane.css')) ?>"><link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/color.css')) ?>"><link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/protected.css')) ?>">
</head><body class="sl-app pz-body">
<main class="pz-card" role="main" aria-labelledby="pz-h">
  <span class="pz-shield" aria-hidden="true"><i class="ic i-shield"></i></span>
  <span class="pz-tag"><i class="ic ic-sm i-lock" aria-hidden="true"></i>Protected area · Highly sensitive</span>
  <h1 id="pz-h">Confirm it's you to open <?= h($label) ?></h1>
  <p class="mut"><?= h($title !== '' ? $title . ' is' : 'This page is') ?> part of <?= h($label) ?>, which holds sensitive <?= $area === 'finance' ? 'money and accounting' : 'system and developer' ?> data. Enter your password<?= $name !== '' ? ', ' . h($name) : '' ?>. You stay unlocked while you work; after 15 minutes away it asks again.</p>
  <form class="pz-form" id="pz-form" autocomplete="off">
    <input type="hidden" name="area" value="<?= h($area) ?>"><input type="hidden" name="<?= h($csrfParam) ?>" value="<?= h($csrf) ?>">
    <label class="sl-field"><span class="sl-lab">Your password</span><input class="sl-in" type="password" name="password" autocomplete="current-password" required autofocus></label>
    <p class="pz-err" id="pz-err" role="alert" hidden></p>
    <button class="sl-btn" type="submit"><i class="ic ic-sm i-lock" aria-hidden="true"></i>Unlock <?= h($label) ?></button>
    <a class="sl-btn ghost" href="<?= h($back) ?>">Back to the dashboard</a>
  </form>
  <ul class="pz-list"><li>Every visit is written to the audit log</li><li>Pages carry a watermark with your name and the time</li><li>Locks itself after 10 minutes without activity</li></ul>
</main>
<script>
document.getElementById('pz-form').addEventListener('submit', function (e) {
  e.preventDefault(); var f = e.target, b = f.querySelector('[type=submit]'), err = document.getElementById('pz-err'); b.disabled = true; err.hidden = true;
  fetch('ajax/sl/protect_ajax.php', { method: 'POST', body: new FormData(f), credentials: 'same-origin', headers: { 'X-CSRF-Token': '<?= h($csrf) ?>', 'X-Requested-With': 'XMLHttpRequest' } })
    .then(function (r) { return r.json(); }).then(function (j) { if (j && j.ok) location.reload(); else { err.textContent = (j && j.message) || 'That did not work. Try again.'; err.hidden = false; b.disabled = false; f.password.value = ''; f.password.focus(); } })
    .catch(function () { err.textContent = 'No connection. Try again.'; err.hidden = false; b.disabled = false; });
});
</script>
</body></html>
