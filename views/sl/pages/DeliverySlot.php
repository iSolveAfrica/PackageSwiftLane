<?php /** Delivery time link (design: M-CSlot), closed state, plain page. Data: see delivery_schedule.php. */
if (!isset($d)) { $d = []; }
$tel = preg_replace('/[^\d+]/', '', (string) ($d['phone'] ?? ''));
?>
<div class="mxp">
  <header class="b4-brand"><a class="b4-logo" href="index.php"><?= sl_brandLogo('color', 30) ?></a><span class="b4-lock"><i class="ic ic-sm i-lock" aria-hidden="true"></i>Delivery link</span></header>
  <section class="b4-end warn"><span class="b4-endi"><i class="ic i-lock" aria-hidden="true"></i></span><b>This link is closed</b>
    <p>Booking a delivery time online is no longer available. Our team arranges the delivery of your parcel with you.<?php if (($d['phone'] ?? '') !== ''): ?> Call the hub on <a href="tel:<?= h($tel) ?>"><?= h($d['phone']) ?></a> if you need help.<?php elseif (($d['email'] ?? '') !== ''): ?> Write to <a href="mailto:<?= h($d['email']) ?>"><?= h($d['email']) ?></a>.<?php endif; ?></p></section>
  <div class="mx-btns"><a class="mx-btn" href="track.php<?= ($d['ref'] ?? '') !== '' ? '?order_track=' . h(rawurlencode($d['ref'])) : '' ?>"><?= ($d['ref'] ?? '') !== '' ? 'Track ' . h($d['ref']) : 'Track my parcel' ?></a><a class="mx-btn sec" href="<?= !empty($d['signedIn']) ? h(sl_route('MyParcels')) : 'login.php' ?>"><?= !empty($d['signedIn']) ? 'My parcels' : 'Sign in' ?></a></div>
</div>
