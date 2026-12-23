<?php
/** Protected area on a phone (design board M-Unlock): the password confirmation of helpers/protected_area.php sl_protectedGuard(), same endpoint and rules as views/sl/inc/protected_unlock.php. */
$slPhone['cls'] .= ' one'; // one column on a tablet
$slChk = fn($i, $t, $s) => '<div class="v2-chk"><span class="v2-dm"><i class="ic ic-sm i-' . $i . '" aria-hidden="true"></i></span><span><b>' . h($t) . '</b><small>' . h($s) . '</small></span></div>';
?>
<?= sl_phoneTop('Protected area', (string) $d['label'], ['back' => $d['back']], sl_phoneMore()) ?>
<main class="mx-body">
<div style="flex:1"></div>
<section class="v2-st"><span class="v2-ico"><i class="ic i-lock" aria-hidden="true"></i></span><h2><?= h($d['label']) ?> is locked</h2>
<p>Enter your password<?= $d['name'] !== '' ? ', ' . h($d['name']) . ',' : '' ?> to open it. It stays open while you work and asks again after 15 minutes away.</p></section>
<form id="pz-form" autocomplete="off">
<input type="hidden" name="area" value="<?= h($d['area']) ?>"><input type="hidden" name="<?= h($d['csrfParam']) ?>" value="<?= h($d['csrf']) ?>">
<section class="mx-card mx-form"><label class="mx-f"><small>Password</small><input class="mx-in" type="password" name="password" autocomplete="current-password" required></label>
<p id="pz-err" class="v2-err" role="alert" hidden></p></section>
<div class="mx-btns" style="margin-top:12px"><button class="mx-btn" type="submit"><i class="ic ic-sm i-lock" aria-hidden="true"></i>Unlock</button><a class="mx-btn sec" href="<?= h($d['back']) ?>">Back to home</a></div>
</form>
<section class="mx-card"><?= $slChk('eye', 'Your name shows across the screen', 'Screenshots can be traced') . $slChk('clock', 'Five wrong tries', 'Pauses unlocking for 15 minutes') . $slChk('file', 'Every visit is recorded', 'It goes in the audit log') ?></section>
<div style="flex:1"></div>
</main>
<script>
document.getElementById('pz-form').addEventListener('submit', function (e) {
  e.preventDefault(); var f = e.target, b = f.querySelector('[type=submit]'), err = document.getElementById('pz-err'); b.disabled = true; err.hidden = true;
  function no(m) { err.textContent = m; err.hidden = false; b.disabled = false; }
  fetch('ajax/sl/protect_ajax.php', { method: 'POST', body: new FormData(f), credentials: 'same-origin', headers: { 'X-CSRF-Token': <?= json_encode($d['csrf'], JSON_HEX_TAG | JSON_HEX_AMP) ?>, 'X-Requested-With': 'XMLHttpRequest' } })
    .then(function (r) { return r.json(); }).then(function (j) { if (j && j.ok) location.reload(); else { no((j && j.message) || 'That did not work. Try again.'); f.password.value = ''; f.password.focus(); } })
    .catch(function () { no('No connection. Try again.'); });
});
</script>
