<?php /** The customer screens' "More" sheet (#more): Home, Track a parcel, Notifications, Help and support, Full menu, Share. */ ?>
<section class="mx-card mx-sheet" id="more"><div class="mx-grab" aria-hidden="true"></div><b class="mx-sht">More</b>
<a class="mx-row" href="<?= h(sl_route('Main')) ?>"><span class="mx-li"><i class="ic i-home" aria-hidden="true"></i></span><span class="mx-rm"><b>Home</b></span></a>
<a class="mx-row" href="<?= h(sl_route('PublicTracking')) ?>"><span class="mx-li"><i class="ic i-search" aria-hidden="true"></i></span><span class="mx-rm"><b>Track a parcel</b></span></a>
<a class="mx-row" href="<?= h(sl_route('MyNotifications')) ?>"><span class="mx-li"><i class="ic i-bell" aria-hidden="true"></i></span><span class="mx-rm"><b>Notifications</b></span></a>
<a class="mx-row" href="support.php"><span class="mx-li"><i class="ic i-help" aria-hidden="true"></i></span><span class="mx-rm"><b>Help and support</b></span></a>
<a class="mx-row" href="<?= h(sl_route('MyAccount')) ?>"><span class="mx-li"><i class="ic i-more" aria-hidden="true"></i></span><span class="mx-rm"><b>Full menu</b></span></a>
<button type="button" class="mx-row b1-rowbtn" data-sl-copy="<?= h((isset($core->site_url) && $core->site_url !== '' ? rtrim((string) $core->site_url, '/') : '') . '/' . basename((string) ($_SERVER['REQUEST_URI'] ?? ''))) ?>" aria-label="Share this screen"><span class="mx-li"><i class="ic i-send" aria-hidden="true"></i></span><span class="mx-rm"><b>Share</b><small>Copies the link</small></span></button>
</section>
