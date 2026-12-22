<?php
/**
 * M-CSlot (delivery_schedule.php): the delivery time link. Only the design's "link closed" state is live: delivery
 * bookings are retired and nothing books a window any more (see the controller). Data: ref, booked, phone, email, signedIn.
 */
require_once __DIR__ . '/_cmore.php';
$slPhone['nav'] = 'none';
$slPhone['cls'] = 'mx-bare';
$tel = preg_replace('/[^\d+]/', '', (string) $d['phone']);
?>
<main class="mx-body">
<header class="b4-brand"><a class="b4-logo" href="index.php"><?= sl_brandLogo('color', 30) ?></a><span class="b4-lock"><i class="ic ic-sm i-lock" aria-hidden="true"></i>Delivery link</span></header>
<div class="b4-st">
<section class="b4-end warn"><span class="b4-endi"><i class="ic i-lock" aria-hidden="true"></i></span><b>This link is closed</b>
<p>Booking a delivery time online is no longer available<?= $d['booked'] !== '' ? '; the window you chose, ' . h($d['booked']) . ', stays on file' : '' ?>. Our team arranges the delivery of your parcel with you.<?php if ($d['phone'] !== ''): ?> Call the hub on <a href="tel:<?= h($tel) ?>"><?= h($d['phone']) ?></a> if you need help.<?php elseif ($d['email'] !== ''): ?> Write to <a href="mailto:<?= h($d['email']) ?>"><?= h($d['email']) ?></a> if you need help.<?php endif; ?></p></section>
<div class="mx-btns">
<?php if ($d['ref'] !== ''): ?><a class="mx-btn" href="track.php?order_track=<?= h(rawurlencode($d['ref'])) ?>">Track <?= h($d['ref']) ?></a><?php else: ?><a class="mx-btn" href="track.php">Track my parcel</a><?php endif; ?>
<a class="mx-btn sec" href="<?= $d['signedIn'] ? h(sl_route('MyParcels')) : 'login.php' ?>"><?= $d['signedIn'] ? 'My parcels' : 'Sign in' ?></a>
</div>
<p class="mx-note">You can follow your parcel any time with its tracking number.</p>
</div>
</main>
