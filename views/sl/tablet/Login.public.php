<?php
/** T-Welcome and T-Login: the first screen, then the sign-in form (login.php?form=1). Same fields, CSRF and passkey button as the phone and the web page. */
require __DIR__ . '/_signed.php';
$slPhone['scripts'][] = 'dataJs/sl/passkey.js';
$slPhone['scripts'][] = 'dataJs/sl/phone/signed_out.js';
$errors = (array) ($d['errors'] ?? []);
$next = (string) ($d['next'] ?? '');
$form = isset($_GET['form']) || $_SERVER['REQUEST_METHOD'] === 'POST' || $errors || ($d['notice'] ?? '') !== '' || ($d['username'] ?? '') !== '';
$rider = defined('SL_PWA_ROLE') && SL_PWA_ROLE === 'rider';
if (!$form): [$bg, $a, $b] = so_pic('login'); ?>
<main class="tc fit so-w"><div class="mx-auth-hero so-p"<?= $bg ?>><?= so_logo() ?><div class="so-wt"><?php if ($a !== ''): ?><small><?= h($a) ?></small><?php endif; ?><h1 class="mx-hl"><?= h($b) ?></h1></div>
<section class="so-wc"><h2>Welcome</h2><div class="so-w2"><a class="tbtn red wide" href="<?= h(sl_route('Login') . '?form=1' . ($next !== '' ? '&next=' . rawurlencode($next) : '')) ?>"><?= h($d['button'] ?? 'Sign in') ?></a><?php if (!$rider): ?><a class="tbtn wide" href="<?= h(sl_route('SignUp')) ?>">Create an account</a><?php endif; ?></div>
<?php if (!$rider): ?><form method="get" action="<?= h(sl_route('PublicTracking')) ?>" role="search" class="so-tr"><label for="so-trk">Track a parcel</label><div class="rowx"><input id="so-trk" type="search" name="order_track" required pattern="[A-Za-z0-9-]+" autocapitalize="characters" autocomplete="off" placeholder="Tracking number"><button type="submit" class="mx-ib so-ib" aria-label="Track"><?= so_ic('search') ?></button></div></form><?php endif; ?>
<div class="rowx so-wd"><span>Dark colours</span><span class="push"></span><?= so_dark() ?></div></section></div></main>
<?php else: $trust = !empty($d['otp']) ? 'Trust this tablet for 30 days' : 'Keep me signed in'; ?>
<main class="tc fit so"><?= so_hero('login') ?><section class="so-f"><?= so_bar(sl_route('Login')) ?><div class="scr"><div class="so-c"><h1><?= h($d['heading'] ?? 'Welcome back') ?></h1><?= so_say((string) ($d['notice'] ?? ''), 'info') . implode('', array_map(fn($e) => so_say((string) $e), $errors)) ?>
<form method="post" action="login.php" id="login-form" autocomplete="on" class="so-fm"><?= so_csrf() ?><input type="hidden" name="login" value="1"><?php if ($next !== ''): ?><input type="hidden" name="next" value="<?= h($next) ?>"><?php endif; ?><input type="hidden" name="remember_me" id="remember_me" value="<?= !empty($d['remember']) ? '1' : '0' ?>">
<label class="fld">Username or email<input id="username" name="username" type="text" inputmode="email" autocomplete="username" autocapitalize="none" spellcheck="false" required value="<?= h($d['username'] ?? '') ?>"></label>
<?= so_pw('password', 'Password', 'autocomplete="current-password"') ?>
<div class="rowx"><?= so_switch('remember_me', $trust, !empty($d['remember'])) ?><a class="so-a push" href="<?= h(sl_route('ForgotPassword')) ?>">Forgot it?</a></div>
<button class="tbtn red wide" type="submit"><?= h($d['button'] ?? 'Sign in') ?></button>
<?php if (!empty($d['passkeys'])): ?><button type="button" class="tbtn wide" data-pk-login hidden><?= so_ic('key') ?>Fingerprint or face</button><?php endif; ?></form>
<?php if (!$rider): ?><div class="rowx"><a class="so-a" href="<?= h(sl_route('SignUp')) ?>">Create an account</a><a class="so-a push" href="<?= h(sl_route('PublicTracking')) ?>">Track a parcel</a></div><?php endif; ?></div></div></section></main>
<?php endif;
