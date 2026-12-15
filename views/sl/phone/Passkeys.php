<?php
/**
 * M-CPasskeys "Fingerprint sign-in" (passkeys.php). Setting up and deleting go through dataJs/sl/passkey.js
 * ([data-pk-add]) and ajax/sl/passkey_ajax.php; [data-pk-needs] / [data-pk-unsupported] are shown by that script
 * once the browser has said whether a platform authenticator exists. Nothing is faked when the feature is off.
 */
$slPhone['tab'] = sl_userIs('client') ? 'Menu' : '';
$on = !empty($d['enabled']);
$keys = (array) $d['keys'];
$bio = (string) ($d['dev']['biometric'] ?? 'Fingerprint');
$cmShare = 'Fingerprint sign-in';
?>
<?= sl_phoneTop('Fingerprint sign-in', 'Fingerprint and face sign-in', ['back' => $d['back']], '<a class="mx-ib" href="#more" aria-label="More actions"><i class="ic i-more" aria-hidden="true"></i></a>') ?>
<main class="mx-body">
<section class="b3-pk"><span class="b3-pki"><i class="ic i-key" aria-hidden="true"></i></span><b>Sign in with a touch</b><p>Use your fingerprint, face or phone PIN instead of a password. Nothing about your face or finger leaves this <?= h($d['place']) ?>.</p>
<?php if (!$on): ?><span class="b3-st am">Not available on this system yet</span>
<?php else: ?><span class="b3-st ok" data-pk-needs hidden>This <?= h($d['place']) ?> supports it</span><span class="b3-st am" data-pk-unsupported hidden>This browser cannot use it · open Chrome or Safari</span><?php endif; ?></section>
<?php if (!$on): ?>
<div class="mx-ban info"><i class="ic ic-sm i-info" aria-hidden="true"></i><span>Fingerprint sign-in is switched off for this system. You sign in with your password<?= function_exists('cdp_otpEnabled') && cdp_otpEnabled() ? ' and a code' : '' ?>. An administrator can turn it on under Settings › Login page; your screen then shows the passkeys you add.</span></div>
<?php else: ?>
<div class="mx-sec"><h2>Your passkeys</h2></div>
<?php if ($keys): ?>
<section class="mx-card mx-list">
<?php foreach ($keys as $k): ?>
<div class="mx-row"><span class="mx-li"><i class="ic i-<?= $k['mobile'] ? 'phone' : 'monitor' ?>" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($k['label']) ?><?= $k['here'] ? ' · this ' . h($d['place']) : '' ?></b><small>Added <?= h($k['added']) ?> · used <?= h($k['used']) ?></small></span><button type="button" class="b3-x bad" aria-label="Delete <?= h($k['label']) ?> passkey" data-sl-action="ajax/sl/passkey_ajax.php" data-p-op="delete" data-p-id="<?= (int) $k['id'] ?>" data-sl-confirm="Remove fingerprint sign-in for <?= h($k['label']) ?>?" data-sl-reload><i class="ic ic-sm i-trash" aria-hidden="true"></i></button></div>
<?php endforeach; ?>
</section>
<p class="b3-cap">Deleting a passkey only stops it here. You can still sign in with your password and a code.</p>
<?php else: ?>
<section class="mx-card"><?= sl_mxEmpty('key', 'No passkey yet', 'Set one up on each device you sign in from. It takes a few seconds.') ?></section>
<?php endif; ?>
<div class="mx-sec"><h2>After you sign in, we ask</h2></div>
<section class="b3-pv"><small class="b3-pvt">Preview</small><span class="b3-pki sm"><i class="ic i-key" aria-hidden="true"></i></span><b>Sign in with your <?= h(strtolower($bio)) ?> next time?</b><small>Faster and safer than a password on this <?= h($d['place']) ?>.</small><div class="b3-row2"><button type="button" class="b3-gh" onclick="this.closest('.b3-pv').hidden=true">Not now</button><button type="button" class="b3-cta" data-pk-add data-pk-needs hidden>Turn on</button></div></section>
<?php endif; ?>
<?php include __DIR__ . '/_cmore.php'; ?>
</main>
<div class="mx-foot"><div class="b3-ft"><a class="b3-gh" href="<?= h($d['back']) ?>">Done</a><?php if ($on): ?><button type="button" class="mx-btn" data-pk-add data-pk-needs hidden><i class="ic ic-sm i-key" aria-hidden="true"></i>Set up on this device</button><button type="button" class="mx-btn" disabled data-pk-unsupported hidden><i class="ic ic-sm i-key" aria-hidden="true"></i>Not supported here</button><?php else: ?><button type="button" class="mx-btn" disabled aria-disabled="true"><i class="ic ic-sm i-key" aria-hidden="true"></i>Set up on this device</button><?php endif; ?></div></div>
<?php if ($on): ?>
<script>
/* passkey.js marks [data-pk-add] .loading while the phone asks for the fingerprint; when that ends, show what is really stored. */
(function () { document.querySelectorAll('[data-pk-add]').forEach(function (b) { var busy = false; new MutationObserver(function () { var now = b.classList.contains('loading'); if (busy && !now) setTimeout(function () { location.reload(); }, 600); busy = now; }).observe(b, { attributes: true, attributeFilter: ['class'] }); }); })();
</script>
<?php endif; ?>
