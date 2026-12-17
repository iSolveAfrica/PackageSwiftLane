<?php
/**
 * On a confirmed protected page (helpers/protected_area.php): the "Protected" strip, the watermark (name, account, time)
 * and the idle lock (10 minutes) with a password box to continue.
 */
$pzArea = (string) ($GLOBALS['slProtected'] ?? '');
$pzLabel = sl_protectedAreas()[$pzArea][0] ?? $pzArea;
$pzWho = '';
try { $pzU = sl_row('SELECT fname, lname, username, email, lastlogin FROM cdb_users WHERE id = :id', [':id' => (int) $_SESSION['userid']]); $pzWho = $pzU ? trim(trim($pzU->fname . ' ' . $pzU->lname) . ' · ' . ($pzU->username ?: $pzU->email)) : ''; } catch (Throwable $e) {}
// Permanent watermark, the same in light and dark: who, signed in when, the time now and from where.
$pzIn = isset($pzU) && $pzU && !empty($pzU->lastlogin) && strtotime((string) $pzU->lastlogin) ? 'signed in ' . date('d M H:i', strtotime((string) $pzU->lastlogin)) : '';
$pzLine1 = $pzWho;
$pzLine2 = implode(' · ', array_filter([$pzIn, 'viewed ' . date('d M Y H:i'), 'IP ' . ($_SERVER['REMOTE_ADDR'] ?? '')]));
$pzX = fn($t) => htmlspecialchars($t, ENT_QUOTES | ENT_XML1);
$pzSvg = '<svg xmlns="http://www.w3.org/2000/svg" width="460" height="240"><g transform="rotate(-24 230 120)" font-family="sans-serif" fill="#000"><text x="20" y="114" font-size="14" font-weight="700">' . $pzX($pzLine1) . '</text><text x="20" y="134" font-size="12">' . $pzX($pzLine2) . '</text></g></svg>';
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/protected.css')) ?>">
<?php $pzFirst = isset($pzU) && $pzU ? (trim((string) $pzU->fname) ?: (string) $pzU->username) : ''; $pzMin = (int) (SL_PROT_IDLE / 60); $pzTls = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https'); ?>
<section class="pz-strip" role="note" aria-label="Secured area">
  <span class="pz-seal" aria-hidden="true"><i class="ic i-shield"></i><i class="ic ic-sm i-lock pz-seal-lock"></i></span>
  <div class="pz-s-main"><span class="pz-s-k"><i class="pz-live" aria-hidden="true"></i>Secured area</span><b><?= h($pzLabel) ?></b><small>Highly sensitive. Only people with this permission who confirmed their password can see it.</small></div>
  <ul class="pz-facts">
    <li><i class="ic ic-sm i-user" aria-hidden="true"></i><span><small>Password confirmed</small><b><?= h($pzFirst ?: 'You') ?></b></span></li>
    <li><i class="ic ic-sm i-activity" aria-hidden="true"></i><span><small>Audit trail</small><b>Every action recorded</b></span></li>
    <li><i class="ic ic-sm i-eye" aria-hidden="true"></i><span><small>Watermark</small><b>Your name on screen</b></span></li>
    <li><i class="ic ic-sm i-key" aria-hidden="true"></i><span><small>Connection</small><b><?= $pzTls ? 'Encrypted (HTTPS)' : 'Not encrypted' ?></b></span></li>
    <li class="pz-count"><i class="ic ic-sm i-clock" aria-hidden="true"></i><span><small>Locks when idle in</small><b data-pz-count><?= $pzMin ?>:00</b></span></li>
  </ul>
  <button type="button" class="pz-lock-now" data-pz-lock><i class="ic ic-sm i-lock" aria-hidden="true"></i>Lock now</button>
</section>
<div class="pz-wm" aria-hidden="true" style="--pz-wm:url('data:image/svg+xml;utf8,<?= rawurlencode($pzSvg) ?>')"></div>
<div class="pz-idle" data-pz-idle hidden role="dialog" aria-modal="true" aria-labelledby="pz-ih">
  <form class="pz-card sm" data-pz-form autocomplete="off">
    <span class="pz-shield" aria-hidden="true"><i class="ic i-lock"></i></span>
    <h2 id="pz-ih">Locked</h2><p class="mut sm"><?= h($pzLabel) ?> locked after a while without activity. Enter your password to continue where you were.</p>
    <input type="hidden" name="area" value="<?= h($pzArea) ?>">
    <input class="sl-in" type="password" name="password" autocomplete="current-password" required aria-label="Your password">
    <p class="pz-err" data-pz-err role="alert" hidden></p>
    <button class="sl-btn" type="submit">Unlock</button>
  </form>
</div>
<script>
(function () {
  var IDLE = <?= (int) SL_PROT_IDLE ?> * 1000, last = Date.now(), box = document.querySelector('[data-pz-idle]'), form = box.querySelector('[data-pz-form]'), err = box.querySelector('[data-pz-err]');
  function lock() { if (!box.hidden) return; box.hidden = false; document.documentElement.classList.add('pz-locked'); setTimeout(function () { form.password.focus(); }, 30); }
  ['pointerdown', 'keydown', 'wheel', 'touchstart', 'mousemove'].forEach(function (k) { addEventListener(k, function () { if (box.hidden) last = Date.now(); }, { passive: true, capture: true }); });
  var cnt = document.querySelector('[data-pz-count]');
  setInterval(function () { if (!cnt || !box.hidden) return; var left = Math.max(0, Math.round((IDLE - (Date.now() - last)) / 1000)); cnt.textContent = Math.floor(left / 60) + ':' + ('0' + left % 60).slice(-2); cnt.parentNode.parentNode.classList.toggle('soon', left <= 60); }, 1000);
  setInterval(function () { if (box.hidden && Date.now() - last > IDLE) { lock(); if (window.SL && SL.post) SL.post('ajax/sl/protect_ajax.php', { action: 'lock', area: form.area.value }); } }, 5000);
  document.addEventListener('click', function (e) { if (e.target.closest('[data-pz-lock]')) { lock(); if (window.SL && SL.post) SL.post('ajax/sl/protect_ajax.php', { action: 'lock', area: form.area.value }); } });
  form.addEventListener('submit', function (e) {
    e.preventDefault(); err.hidden = true;
    SL.post('ajax/sl/protect_ajax.php', { area: form.area.value, password: form.password.value }).then(function (j) {
      if (j && j.ok) { box.hidden = true; document.documentElement.classList.remove('pz-locked'); form.password.value = ''; last = Date.now(); }
      else { err.textContent = (j && j.message) || 'Wrong password.'; err.hidden = false; form.password.value = ''; form.password.focus(); }
    });
  });
})();
</script>
