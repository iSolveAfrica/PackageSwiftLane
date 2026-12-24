<?php
/** T-NewPassword: a new password after the code (mode forgot) or when it is due (mode rotate, signed in). Posts to forgot-reset.php. */
require __DIR__ . '/_signed.php';
$age = $d['age'] ?? null;
$rotate = ($d['mode'] ?? '') === 'rotate'; ?>
<main class="tc fit so"><?= so_hero('forgot') ?><section class="so-f"><?= so_bar($d['back'] ?? sl_route('Login')) ?><div class="scr"><div class="so-c">
<?php if (empty($d['done'])): ?><div><h1>New password</h1><?php if ($age): ?><p><?= !empty($age['expired']) ? 'The old one has expired' : 'The old one is ' . (int) $age['days'] . ' days old' ?></p><?php endif; ?></div><?= so_say((string) ($d['error'] ?? '')) ?>
<form method="post" action="forgot-reset.php" id="reset-form" autocomplete="off" class="so-fm"><?= so_csrf() ?>
<?php if (!empty($d['askCurrent'])): ?><?= so_pw('current_password', 'Current password', 'autocomplete="current-password"') ?><small>Do not know it? <a class="so-a" href="logout.php">Sign out</a>, then choose Forgot password.</small><?php endif; ?>
<?= so_pw('password', 'New password', 'autocomplete="new-password" minlength="8" data-sl-pw="#pw-meter" data-sl-pw-msg="#pw-msg" data-sl-pw-confirm="#password_confirm" data-sl-pw-match="#pw-match" data-sl-pw-submit="#pw-submit"') ?>
<div class="rowx"><span class="so-mt" id="pw-meter" aria-hidden="true"><i></i><i></i><i></i><i></i></span><small id="pw-msg" aria-live="polite"></small></div><?= so_rules() ?>
<label class="fld">Type it again<input id="password_confirm" name="password_confirm" type="password" autocomplete="new-password" minlength="8" required></label><small id="pw-match" aria-live="polite"></small>
<input type="hidden" name="sign_out_others" id="sign_out_others" value="1"><?= $rotate ? so_switch('sign_out_others', 'Sign out my other devices', true) : '<small>Your other devices are signed out</small>' ?>
<button class="tbtn pri wide" type="submit" id="pw-submit">Save new password</button></form>
<?php else: ?><span class="so-ico ok"><?= so_ic('check') ?></span><div role="status"><h1>Password saved</h1><p>Use it next time you sign in.<?= !empty($d['signedOut']) ? ' Your other devices were signed out.' : '' ?><?= ($d['nextDue'] ?? '') !== '' ? ' The next change is due ' . h($d['nextDue']) . '.' : '' ?></p></div><a class="tbtn pri wide" href="<?= h($d['continue'] ?? sl_route('Login')) ?>">Continue</a><?php endif; ?>
<div class="rowx"><?php if (($d['help'] ?? '') !== ''): ?><a class="so-a" href="<?= h($d['help']) ?>">Need help?</a><?php endif; ?><a class="so-a push" href="<?= h(sl_route('PublicTracking')) ?>">Track a parcel</a></div></div></div></section></main>
