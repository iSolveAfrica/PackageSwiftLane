<?php
/** T-Forgot: the email (ajax/forgot-password-ajax.php), then the code (auth-otp.php?flow=forgot). */
require __DIR__ . '/_signed.php';
$first = (int) ($d['step'] ?? 1) === 1; ?>
<main class="tc fit so"><?= so_hero('forgot') ?><section class="so-f"><?= so_bar($first ? sl_route('Login') . '?form=1' : sl_route('ForgotPassword')) ?><div class="scr"><div class="so-c"><span class="so-ico"><?= so_ic($first ? 'key' : 'mail') ?></span>
<?php if ($first): ?><h1><?= h($d['heading'] ?? 'Reset your password') ?></h1><?= so_say((string) ($d['notice'] ?? ''), 'info') ?>
<form data-sl-legacy-form action="ajax/forgot-password-ajax.php" method="post" id="forgotPassword" class="so-fm"><div data-sl-msg style="display:none" role="status"></div><label class="fld">Email address<input id="email" name="email" type="email" inputmode="email" autocomplete="email" autocapitalize="none" spellcheck="false" required></label><button class="tbtn red wide" type="submit"><?= h($d['button'] ?? 'Send me a code') ?></button></form>
<div class="rowx"><a class="so-a" href="<?= h(sl_route('Login')) ?>?form=1">Back to sign in</a><a class="so-a push" href="<?= h(sl_route('SignUp')) ?>">Create an account</a></div>
<?php else: ?><div><h1>Enter your code</h1><p>Sent to <?= h($d['email'] ?? '') ?><?= !empty($d['hasPhone']) && ($d['phone'] ?? '') !== '' ? ' and WhatsApp ' . h($d['phone']) : '' ?></p></div><?= so_say((string) ($d['message'] ?? ''), 'ok') . so_say(str_replace('OTP', 'code', (string) ($d['error'] ?? ''))) . so_code($d, 'forgot', 'Continue') ?>
<div class="rowx"><a class="so-a" href="<?= h(sl_route('ForgotPassword')) ?>">Wrong email?</a><a class="so-a push" href="<?= h(sl_route('Login')) ?>?form=1">Back to sign in</a></div><?php endif; ?></div></div></section></main>
