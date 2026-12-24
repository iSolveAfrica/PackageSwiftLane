<?php
/**
 * M-Expired (login.php when the session ended by itself): why, the password, and back to the same page. The same form,
 * CSRF token, return address check and passkey button as the sign-in screen. $d: errors, why, username, known, remember, next, back, passkeys.
 */
$slPhone['nav'] = 'none';
$slPhone['cls'] = 'mx-bare';
$slPhone['scripts'][] = 'dataJs/sl/auth.js';
$slPhone['scripts'][] = 'dataJs/sl/passkey.js';
$slPhone['scripts'][] = 'dataJs/sl/phone/signed_out.js';
$known = $d['known'] !== '' && $d['known'] === $d['username'];
$why = ['idle' => 'There was no activity for a while, so your session ended. Nothing you saved is lost.',
    'password' => 'The password of this account was changed, so every open session ended. Sign in with the new password.',
    'account' => 'This account is no longer open here. Ask the team if you think that is wrong.',
    'other_device' => 'This session was signed out from another device.', 'too_old' => 'It has been a while since you last signed in here.'][$d['why']] ?? 'Your session ended. Sign in again and carry on where you were.';
$back = $d['back'];
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-auth.css')) ?>">
<main class="mx-body">
<section class="v2-st"><span class="v2-ico"><i class="ic i-clock" aria-hidden="true"></i></span><h1 class="mx-big" style="margin:0">You were signed out</h1><p><?= h($why) ?></p></section>
<?php foreach ($d['errors'] as $err): ?><div class="mx-ban bad" role="alert"><i class="ic ic-sm i-alert" aria-hidden="true"></i><span><?= h($err) ?></span></div><?php endforeach; ?>
<form method="post" action="login.php" id="login-form" autocomplete="on" style="display:contents">
<input type="hidden" name="<?= h(cdp_csrf_param()) ?>" value="<?= h(cdp_csrf_token()) ?>">
<input type="hidden" name="login" value="1">
<input type="hidden" name="view" value="expired">
<?php if ($d['next'] !== ''): ?><input type="hidden" name="next" value="<?= h($d['next']) ?>"><?php endif; ?>
<input type="hidden" name="remember_me" value="<?= $d['remember'] ? '1' : '0' ?>">
<?php if ($known): ?>
<input type="text" name="username" value="<?= h($d['username']) ?>" autocomplete="username" hidden>
<section class="mx-card mx-list"><div class="mx-row"><span class="mx-li"><i class="ic i-user" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($d['username']) ?></b><small>Your account</small></span></div></section>
<?php else: ?>
<label class="mx-f"><small>Username or email</small><input class="mx-in mx-inp" id="username" name="username" type="text" inputmode="email" autocomplete="username" autocapitalize="none" spellcheck="false" required value="<?= h($d['username']) ?>"></label>
<?php endif; ?>
<div class="mx-f"><small><label for="password">Password</label></small><div style="position:relative"><input class="mx-in mx-inp" id="password" name="password" type="password" autocomplete="current-password" required style="padding-right:52px"><button type="button" class="mx-ib" data-sl-peek="#password" aria-label="Show password" aria-pressed="false" style="position:absolute;right:2px;top:2px;border:0;background:transparent"><i class="ic ic-sm i-eye" aria-hidden="true"></i></button></div></div>
<div class="mx-btns"><button class="go mx-btn b4-b" type="submit">Sign in and continue</button><?php if ($d['passkeys']): ?><button type="button" class="mx-btn sec b4-b" data-pk-login hidden><i class="ic ic-sm i-key" aria-hidden="true"></i>Use fingerprint or face</button><?php endif; ?></div>
</form>
<?php if ($back): ?><section class="mx-card mx-list"><div class="mx-row"><span class="mx-li"><i class="ic i-<?= h($back[0]) ?>" aria-hidden="true"></i></span><span class="mx-rm"><b>We will take you back to</b><small><?= h($back[1]) ?>, if you can still open it</small></span></div></section><?php endif; ?>
<nav class="b4-auth-links" aria-label="More options"><a class="mx-lnk" href="<?= h(sl_route('ForgotPassword')) ?>"><i class="ic ic-sm i-key" aria-hidden="true"></i>Reset my password with a one-time code</a></nav>
<div class="mx-btns"><a class="mx-btn sec" href="login.php?form=1&amp;other=1"><?= $known ? 'Not you? Switch account' : 'Go to the usual sign-in' ?></a></div>
</main>
