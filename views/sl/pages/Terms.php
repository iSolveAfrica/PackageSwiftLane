<?php
/** Terms - public terms and conditions (terms.php), plain design page without the application shell. */
$sections = (array) ($d['sections'] ?? []);
?>
<div class="sl-wrap" style="max-width:880px;margin:0 auto;padding:32px 16px">
  <div class="row between wrap g12" style="margin-bottom:24px">
    <a class="sl-brand" href="<?= h(sl_route('Login')) ?>" style="color:inherit"><?= sl_brandLogo('color', 40) ?></a>
    <div class="row g8"><a class="sl-btn ghost sm" href="<?= h(sl_route('SignUp')) ?>"><i class="ic ic-sm i-user" aria-hidden="true"></i>Register</a><a class="sl-btn sm" href="<?= h(sl_route('Login')) ?>"><i class="ic ic-sm i-lock" aria-hidden="true"></i>Sign in</a></div>
  </div>
  <section class="sl-card col g16" style="padding:32px">
    <div class="col g6"><span class="sl-pill plain" style="align-self:flex-start">Legal</span><h1 class="sl-title">Terms and conditions</h1></div>
    <?php foreach ($sections as $i => $s): ?>
    <div class="col g6"><h2 class="sl-ct"><?= $i + 1 ?>. <?= h($s[0]) ?></h2><p style="line-height:1.6;color:var(--ink-2, var(--ink))"><?= h($s[1]) ?></p></div>
    <?php endforeach; ?>
    <div class="sl-banner info"><i class="ic ic-sm i-mail" aria-hidden="true"></i><span>For any questions or enquiries, contact us at <b><?= h($d['email']) ?></b></span></div>
  </section>
</div>
