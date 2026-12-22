<?php
/**
 * M-HrCheckin as the office sign-in gate (hr_signin.php): shown before the app opens when office sign-in is on.
 * Same behaviour as views/sl/pages/HrSignin.php: dataJs/hr_signin.js reads the device location and posts to
 * ajax/hrm/signin_ajax.php?action=check (ids hrs_go, hrs_msg, hrs_pin). $d: name, offices, radius.
 */
$slPhone['nav'] = 'none';
$slPhone['cls'] = 'mx-bare';
$slPhone['scripts'][] = 'dataJs/hr_signin.js';
$slPhone['scripts'][] = 'dataJs/sl/phone_hrm.js';
$names = array_map(fn($o) => (string) $o['name'], (array) ($d['offices'] ?? []));
$radius = (int) ($d['radius'] ?? 50);
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-hrm.css')) ?>">
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-g.css')) ?>">
<?= sl_phoneTop('Sign in for work', trim((string) ($d['name'] ?? '') . ($names ? ' · ' . implode(', ', $names) : ''))) ?>
<main class="mx-body">
<section class="nc-geo ph-hr-geo">
<svg viewBox="0 0 360 230" preserveAspectRatio="xMidYMid slice" aria-label="Map: your office with its <?= $radius ?> metre sign-in circle"><rect class="g-m0" width="360" height="230"/><rect x="16" y="14" width="86" height="58" rx="8" class="g-m1"/><rect x="262" y="160" width="80" height="54" rx="8" class="g-m1"/><g class="g-m2" stroke-width="12" stroke-linecap="round"><path d="M-10 115H370M180 -10V240"/></g><g class="g-m2" stroke-width="5"><path d="M-10 40H370M-10 190H370M60 -10V240M300 -10V240"/></g>
<circle cx="180" cy="115" r="78" class="g-m3" stroke-width="2" stroke-dasharray="6 5"/><g transform="translate(180 115)"><rect x="-15" y="-15" width="30" height="30" rx="9" class="g-m4"/><path d="M-7 5V-3L0-8 7-3V5Z" class="g-m5" stroke-width="2" stroke-linejoin="round"/></g></svg>
<span class="nc-gl off" id="hrs_pin"><i></i>Confirm you are at your office</span>
<span class="nc-gd"><b><?= $radius ?> m</b><small><?= $names ? 'from ' . h(implode(', ', $names)) : 'sign-in radius' ?></small></span>
</section>
<section class="mx-card nc-clk">
<b class="nc-time" data-hr-clock><?= date('H:i') ?></b>
<small><?= h(date('l, j F Y')) ?></small>
<?= sl_pill('Not signed in', 'plain') ?>
<div class="mx-two"><button type="button" class="mx-btn" id="hrs_go"><i class="ic ic-sm i-pin" aria-hidden="true"></i>Sign in for work</button><form method="post" action="logout.php" style="display:contents"><input type="hidden" name="<?= h(cdp_csrf_param()) ?>" value="<?= h(cdp_csrf_token()) ?>"><button type="submit" class="mx-btn sec"><i class="ic ic-sm i-logout" aria-hidden="true"></i>Sign out</button></form></div>
<p class="nc-geot" id="hrs_msg" role="status" aria-live="polite">Hello <?= h((string) ($d['name'] ?? '')) ?>. To start work, confirm you are at your office. Your phone will ask to share your location once.</p>
<?php if ($names): ?><p class="nc-geot">Sign-in works within <b><?= $radius ?> m</b> of <?= h(implode(', ', $names)) ?>.</p><?php endif; ?>
</section>
<p class="mx-note">When office sign-in is on, the app asks you to sign in for work here before it opens. Your check-ins and the last 14 days are under HR &amp; Payroll › Attendance › My check-in.</p>
</main>
