<?php
/** T-NoAccess, signed out (error403.php). */
require __DIR__ . '/_signed.php';
?>
<main class="tc fit so"><?= so_hero('login') ?><section class="so-f"><?= so_bar('login.php') ?><div class="scr"><div class="so-c"><span class="so-ico bad"><?= so_ic('lock') ?></span><div><h1>You cannot open this page</h1><p>You are not signed in.</p></div>
<a class="tbtn pri wide" href="login.php?form=1">Sign in</a><a class="tbtn wide" href="<?= h(sl_route('PublicTracking')) ?>">Track a parcel</a></div></div></section></main>
