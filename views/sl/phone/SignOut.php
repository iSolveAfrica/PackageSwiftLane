<?php /** "Sign out?" on a phone (logout.php). The form posts back with the CSRF token; opening the page never signs anyone out. */ ?>
<?= sl_phoneTop('Sign out', '', ['back' => sl_route('Main')]) ?>
<main class="mx-body">
<section class="v2-st"><span class="v2-ico"><i class="ic i-logout" aria-hidden="true"></i></span><h2>Sign out?</h2><p>You will need to sign in again to continue.</p></section>
<form method="post" action="logout.php"><input type="hidden" name="<?= h(cdp_csrf_param()) ?>" value="<?= h(cdp_csrf_token()) ?>"><div class="mx-btns"><button type="submit" class="mx-btn">Sign out</button><a class="mx-btn sec" href="<?= h(sl_route('Main')) ?>">Cancel</a></div></form>
</main>
