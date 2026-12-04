<?php /** Passkeys - fingerprint and face sign-in on the web (passkeys.php). Same data as the phone screen. */ ?>
<div class="sl-head"><div><h1 class="sl-title">Fingerprint sign-in</h1><p class="sl-lede">Sign in with your fingerprint, face or screen lock instead of a password. Nothing about your face or finger leaves your device.</p></div><div class="row g8"><a class="sl-btn ghost" href="<?= h($d['back']) ?>">Back to security</a></div></div>
<?php if (!$d['enabled']): ?>
<section class="sl-card"><div class="sl-banner info"><i class="ic i-info" aria-hidden="true"></i><span>Fingerprint sign-in is not switched on for this system. You sign in with your password<?= function_exists('cdp_otpEnabled') && cdp_otpEnabled() ? ' and a code' : '' ?>. An administrator can turn it on under Settings › Login page.</span></div></section>
<?php else: ?>
<section class="sl-card col g12">
  <h2 class="sl-ct">Your passkeys</h2>
  <?php foreach ($d['keys'] as $k): ?><div class="row between g8"><span><b class="fw5"><?= h($k['label']) ?></b><?= $k['here'] ? ' <span class="sl-pill paid">This device</span>' : '' ?><br><span class="mut sm">Added <?= h($k['added']) ?> · used <?= h($k['used']) ?></span></span><button type="button" class="sl-btn ghost sm" data-sl-action="ajax/sl/passkey_ajax.php" data-p-op="delete" data-p-id="<?= (int) $k['id'] ?>" data-sl-confirm="Remove fingerprint sign-in for <?= h($k['label']) ?>?" data-sl-reload><i class="ic ic-sm i-trash" aria-hidden="true"></i>Delete</button></div><?php endforeach; ?>
  <?php if (!$d['keys']): ?><span class="mut sm">No passkey yet. Set one up on each device you sign in from.</span><?php endif; ?>
  <div class="sl-banner info" data-pk-unsupported hidden><i class="ic i-info" aria-hidden="true"></i><span>This browser or device cannot do fingerprint sign-in. Open the site on your phone (Chrome or Safari) to set it up there.</span></div>
  <div class="row g8"><button type="button" class="sl-btn" data-pk-add data-pk-needs hidden><i class="ic ic-sm i-key" aria-hidden="true"></i>Set up on this device</button></div>
  <span class="mut sm">Deleting a passkey only stops it here. You can still sign in with your password and a code.</span>
</section>
<?php endif; ?>
