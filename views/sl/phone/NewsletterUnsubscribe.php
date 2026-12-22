<?php
/**
 * M-CUnsub "Unsubscribe" (newsletter_unsubscribe.php, view NewsletterUnsubscribe): the e-mail link, public.
 * States: confirm (GET with a valid signed link), done (after the POST), bad link. The POST keeps the page's own
 * fields (e, t); re-subscribing is done from the notification preferences.
 */
require_once __DIR__ . '/_cmore.php';
$slPhone['nav'] = 'none';
$slPhone['cls'] = 'mx-bare';
global $core;
?>
<main class="mx-body">
<header class="b4-brand"><a class="b4-logo" href="<?= h(sl_route('Main')) ?>"><?= sl_brandLogo('color', 30) ?></a><span class="b4-lock"><i class="ic ic-sm i-lock" aria-hidden="true"></i>E-mail link</span></header>
<?php if (empty($d['valid'])): ?>
<div class="b4-st"><section class="b4-end bad"><span class="b4-endi"><i class="ic i-alert" aria-hidden="true"></i></span><b>Link not recognised</b><p>This link is incomplete or has been changed. Sign in to manage your e-mails, or open the latest newsletter and use its link.</p></section>
<div class="mx-btns"><a class="mx-btn" href="<?= h(sl_route('Login')) ?>">Sign in</a><a class="mx-btn sec" href="<?= h(sl_route('CustomerNotifications')) ?>">Notification preferences</a></div></div>
<?php elseif (!empty($d['done'])): ?>
<div class="b4-st"><section class="b4-end ok"><span class="b4-endi"><i class="ic i-check" aria-hidden="true"></i></span><b>You are unsubscribed</b><p>We stopped newsletters to <b><?= h($d['email']) ?></b>. Messages about your shipments are not affected. Mail already scheduled can take up to 48 hours to stop.</p></section>
<div class="mx-btns"><a class="mx-btn" href="<?= h(sl_route('Main')) ?>">Go to <?= h($core->site_name ?? 'Swift Lane') ?></a></div>
<a class="mx-lnk b4-c" href="<?= h(sl_route('CustomerNotifications')) ?>">Changed your mind? Choose what we send</a></div>
<?php else: ?>
<form method="post" action="newsletter_unsubscribe.php" class="b4-st"><input type="hidden" name="e" value="<?= h($d['email']) ?>"><input type="hidden" name="t" value="<?= h($d['token']) ?>">
<div class="b4-head"><h1 class="b4-h1">Unsubscribe</h1><p class="b4-lede">Stop sending newsletters to <b><?= h($d['email']) ?></b>?</p></div>
<section class="b4-card"><div class="b4-two"><span class="mx-li"><i class="ic i-mail" aria-hidden="true"></i></span><span class="mx-rm"><b>Newsletters and offers</b><small>Promotions and announcements</small></span><span class="b4-pill bad sm">Stops</span></div><div class="b4-two"><span class="mx-li"><i class="ic i-box" aria-hidden="true"></i></span><span class="mx-rm"><b>Shipment messages</b><small>Arrivals, bills, pickup codes</small></span><span class="b4-pill ok sm">Not affected</span></div></section>
<div class="mx-btns"><button type="submit" class="mx-btn b4-b">Unsubscribe</button><a class="mx-btn sec" href="<?= h(sl_route('CustomerNotifications')) ?>">Choose what we send instead</a></div>
</form>
<?php endif; ?>
</main>
