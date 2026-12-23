<?php
/** No access while signed out, on a phone (error403.php). */
$slPhone['nav'] = 'none';
$slPhone['cls'] = 'mx-bare';
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-auth.css')) ?>">
<main class="mx-body">
<section class="v2-st"><span class="v2-ico"><i class="ic i-lock" aria-hidden="true"></i></span><h1 class="mx-big" style="margin:0">You can’t open this</h1><p>You are not signed in.</p></section>
<div class="mx-btns"><a class="mx-btn" href="login.php?form=1">Sign in</a><a class="mx-btn sec" href="<?= h(sl_route('PublicTracking')) ?>">Track a parcel</a></div>
</main>
