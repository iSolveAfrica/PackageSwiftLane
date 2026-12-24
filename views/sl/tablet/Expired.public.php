<?php
/** T-Lock, signed out: the session ended by itself. Same form, CSRF, return page and passkey button as the phone. $d: errors, why, username, known, remember, next, back, passkeys. */
require __DIR__ . '/_signed.php';
$slPhone['scripts'][] = 'dataJs/sl/passkey.js';
$slPhone['scripts'][] = 'dataJs/sl/phone/signed_out.js';
$known = $d['known'] !== '' && $d['known'] === $d['username'];
$why = ['idle' => 'There was no activity for a while. What you saved is safe.', 'password' => 'The password of this account was changed. Use the new one.', 'account' => 'This account is no longer open here. Ask the team.', 'other_device' => 'This session was signed out from another device.', 'too_old' => 'It has been a while since you last signed in here.'][$d['why']] ?? 'Sign in again to carry on where you were.';
?>
<main class="tc fit so"><?= so_hero('login') ?><section class="so-f"><?= so_bar('login.php?form=1&other=1') ?><div class="scr"><div class="so-c"><div><h1>You were signed out</h1><p><?= h($why) ?></p></div><?= implode('', array_map(fn($e) => so_say((string) $e), $d['errors'])) ?>
<form method="post" action="login.php" id="login-form" autocomplete="on" class="so-fm"><?= so_csrf() ?><input type="hidden" name="login" value="1"><input type="hidden" name="view" value="expired"><?php if ($d['next'] !== ''): ?><input type="hidden" name="next" value="<?= h($d['next']) ?>"><?php endif; ?><input type="hidden" name="remember_me" value="<?= $d['remember'] ? '1' : '0' ?>">
<?php if ($known): ?><input type="text" name="username" value="<?= h($d['username']) ?>" autocomplete="username" hidden><div class="rowx"><span class="so-ico"><?= so_ic('user') ?></span><b class="so-n"><?= h($d['username']) ?></b></div><?php else: ?><label class="fld">Username or email<input id="username" name="username" type="text" inputmode="email" autocomplete="username" autocapitalize="none" spellcheck="false" required value="<?= h($d['username']) ?>"></label><?php endif; ?>
<?= so_pw('password', 'Password', 'autocomplete="current-password"') ?>
<button class="tbtn pri wide" type="submit">Sign in and continue</button><?php if ($d['passkeys']): ?><button type="button" class="tbtn wide" data-pk-login hidden><?= so_ic('key') ?>Fingerprint or face</button><?php endif; ?></form>
<?php if ($d['back']): ?><small>You go back to <?= h($d['back'][1]) ?></small><?php endif; ?>
<div class="rowx"><a class="so-a" href="<?= h(sl_route('ForgotPassword')) ?>">Forgot it?</a><a class="so-a push" href="login.php?form=1&amp;other=1"><?= $known ? 'Someone else' : 'Usual sign-in' ?></a></div></div></div></section></main>
