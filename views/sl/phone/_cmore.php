<?php
/**
 * The customer screens' "More" sheet (the design's #more at the foot of .mx-body): Home, Track a parcel,
 * Notifications, Help and support, Full menu, Share. Link the app bar's More button to "#more".
 * Optional before including: $cmShare (text shared with the page URL).
 */
$cmShare = (string) ($cmShare ?? '');
?>
<section class="mx-card mx-sheet" id="more"><div class="mx-grab" aria-hidden="true"></div>
<b class="mx-sht">More</b>
<a class="mx-row" href="<?= h(sl_route('Main')) ?>"><span class="mx-li"><i class="ic i-home" aria-hidden="true"></i></span><span class="mx-rm"><b>Home</b></span></a>
<a class="mx-row" href="<?= h(sl_route('PublicTracking')) ?>"><span class="mx-li"><i class="ic i-search" aria-hidden="true"></i></span><span class="mx-rm"><b>Track a parcel</b></span></a>
<a class="mx-row" href="<?= h(sl_route('MyNotifications')) ?>"><span class="mx-li"><i class="ic i-bell" aria-hidden="true"></i></span><span class="mx-rm"><b>Notifications</b></span></a>
<a class="mx-row" href="support.php"><span class="mx-li"><i class="ic i-help" aria-hidden="true"></i></span><span class="mx-rm"><b>Help and support</b></span></a>
<a class="mx-row" href="customer_menu.php"><span class="mx-li"><i class="ic i-more" aria-hidden="true"></i></span><span class="mx-rm"><b>Full menu</b></span></a>
<button type="button" class="mx-row" style="width:100%;border:0;background:transparent;font:inherit;text-align:left;cursor:pointer" data-mx-share="<?= h((string) ($_SERVER['REQUEST_URI'] ?? '')) ?>" data-text="<?= h($cmShare) ?>" aria-label="Share this screen"><span class="mx-li"><i class="ic i-send" aria-hidden="true"></i></span><span class="mx-rm"><b>Share</b></span></button>
</section>
