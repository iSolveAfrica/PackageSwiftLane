<?php
/** T-Code: the 6-digit code after the password or after sign-up. Posts otp_code or resend to auth-otp.php, like the phone screen. */
$slPhone['nav'] = 'none';
$slPhone['cls'] = 'mx-bare';
$slPhone['scripts'][] = 'dataJs/sl/auth.js';
$flow = (string) ($d['flow'] ?? 'login');
$signup = $flow === 'signup';
$age = $d['age'] ?? null;
$end = (int) ($d['countdownEnd'] ?? 0);
$expires = $end > 0 ? $end + 240 : 0; // a code lives 5 minutes, the countdown ends after 1
$csrf = '<input type="hidden" name="' . h(cdp_csrf_param()) . '" value="' . h(cdp_csrf_token()) . '">';
$pic = sl_loginPictures('otp');
$slide = $pic['show'] ? ($pic['slides'][0] ?? null) : null;
$cap = $slide && $pic['captions'] ? $slide : null;
$phone = !$signup && !empty($d['hasPhone']) && ($d['phone'] ?? '') !== '';
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/tablet/dev.css')) ?>">
<main class="tc fit dv-ot">
<div class="mx-auth-hero ot-p"<?= $slide && $slide['url'] !== '' ? ' style="background-image:url(' . h($slide['url']) . ')"' : '' ?>><span class="ot-l"><?= sl_brandLogo('auto', 40) ?></span><div><?php if ($cap && $cap['title'] !== ''): ?><small><?= h($cap['title']) ?></small><?php endif; ?><p class="mx-hl"><?= h($cap && $cap['sub'] !== '' ? $cap['sub'] : 'Welcome to ' . $d['site']) ?></p></div></div>
<section class="ot-f"><div class="rowx"><a class="tbtn ot-b" href="<?= h($d['back'] ?? sl_route('Login')) ?>" aria-label="<?= h($d['backLabel'] ?? 'Back') ?>"><i class="ic i-left" aria-hidden="true"></i></a><small class="push"><?= $signup ? 'Step 2 of 3' : 'Step 2 of 2' ?></small></div>
<div class="scr"><div class="ot-c"><div><h1><?= $signup ? 'Confirm your email' : 'Enter your code' ?></h1><p>Sent to <?= h($d['email'] ?? '') ?><?= $phone ? ' and WhatsApp ' . h($d['phone']) : '' ?></p></div>
<?php if (($d['message'] ?? '') !== ''): ?><div class="note ok" role="status"><i class="ic i-check" aria-hidden="true"></i><span><?= h($d['message']) ?></span></div><?php endif; ?>
<?php if (($d['error'] ?? '') !== ''): ?><div class="note bad" role="alert"><i class="ic i-alert" aria-hidden="true"></i><span><?= h(str_replace('OTP', 'code', $d['error'])) ?></span></div><?php endif; ?>
<form method="post" action="auth-otp.php?flow=<?= h($flow) ?>" id="otp-form"><?= $csrf ?>
<div class="ot-x"><div data-sl-otp="#otp_code" aria-hidden="true"><span></span><span></span><span></span><span></span><span></span><span></span></div><input id="otp_code" name="otp_code" inputmode="numeric" autocomplete="one-time-code" maxlength="6" pattern="[0-9]{6}" required aria-label="6-digit code"></div>
<?php if (!$signup && !empty($d['remember'])): ?><div class="rowx ot-t"><i class="ic i-check up" aria-hidden="true"></i><span>This tablet is trusted for 30 days after you sign in</span></div><?php endif; ?>
<button class="tbtn red wide" type="submit">Continue</button></form>
<form method="post" action="auth-otp.php?flow=<?= h($flow) ?>" class="rowx ot-r"><?= $csrf ?><button type="submit" name="resend" value="1" id="resendBtn" class="tbtn"<?= !empty($d['canResend']) ? '' : ' disabled' ?>><i class="ic i-refresh" aria-hidden="true"></i>Send a new code</button><b data-sl-countdown="<?= $end ?>" data-sl-countdown-btn="#resendBtn" hidden></b><?php if ($expires > 0): ?><small class="push">Works for <span data-mx-countdown="<?= h(date('c', $expires)) ?>" data-done="0 s, send a new one"><?= max(0, $expires - time()) ?> s</span></small><?php endif; ?></form>
<?php if ($age && (!empty($age['expired']) || (int) $age['left'] <= 14)): ?><div class="note"><i class="ic i-key" aria-hidden="true"></i><span><?= !empty($age['expired']) ? 'Your password has expired' : 'Your password expires in ' . max(0, (int) $age['left']) . ' days' ?></span><a class="tbtn push" href="<?= h(sl_route('PasswordReset')) ?>">Change</a></div><?php endif; ?>
<a class="ot-a" href="<?= h($d['back'] ?? sl_route('Login')) ?>"><?= $signup ? h($d['backLabel']) : 'Use my password' ?></a>
</div></div></section></main>
