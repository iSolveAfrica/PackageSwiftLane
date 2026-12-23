<?php
/**
 * Staff book a home pickup on a phone (pickup_add_full.php; pickup_add.php sends staff there). Same $d (sl_schedulePickupData), field
 * names and endpoint as views/sl/pages/SchedulePickup.php: ajax/sl/pickup_ajax.php op=create through data-sl-form, op=addresses for the
 * customer's addresses. Script: dataJs/sl/phone/schedule_pickup.js. The customer's own screen is SchedulePickup.customer.php.
 */
require_once __DIR__ . '/_r2.php';
$slPhone['nav'] = 'staff'; $slPhone['tab'] = 'Queue';
array_push($slPhone['scripts'], 'dataJs/sl/phone/schedule_pickup.js', 'dataJs/sl/phone/discard.js'); // asks before leaving, keeps no draft (see _r2.php)
$L = $d['lookups']; $def = $d['def']; $wins = array_values((array) $d['windows']);
$unit = (string) ($core->weight_p ?? '');
$list = sl_route('Pickups'); $mayList = sl_phoneMayOpen($list); $back = $mayList ? $list : sl_phoneMenuUrl();
$canEditCust = $user->cdp_hasPermission('edit_client');
$rows = [
    ['icon' => 'truck', 'label' => 'Home pickups', 'sub' => 'Without saving', 'href' => $list],
    ['icon' => 'wheel', 'label' => 'Riders', 'href' => sl_route('Drivers')],
];
?>
<?= r2_top('Schedule a pickup', '', $back, $rows) ?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-r5-schedulepickup.css')) ?>">
<form id="r5-form" class="r2-form r5-form" data-sl-form action="ajax/sl/pickup_ajax.php" method="post" novalidate
  data-all="<?= count($d['customers']) < 500 ? '1' : '0' ?>"<?= $mayList ? '' : ' data-after="' . h($back) . '"' ?>>
<main class="mx-body">
<input type="hidden" name="op" value="create">

<div class="mx-f sl-field"><small id="r5-kl">Type</small><input type="hidden" name="kind" id="r5-kind" value="collect">
<div class="mx-fseg" role="group" aria-labelledby="r5-kl" data-mx-pick="#r5-kind"><button type="button" class="on" aria-pressed="true" data-value="collect">Collect from customer</button><button type="button" aria-pressed="false" data-value="deliver">Deliver to customer</button></div></div>

<?= sl_mxSec('Who and where') ?>
<section class="mx-card mx-form">
<?= r2_who('Customer', '') ?>
<select name="sender_id" id="r5-cust" hidden aria-label="Customer"><option value="">Choose a customer</option><?php foreach ($d['customers'] as $c): ?><option value="<?= (int) $c->id ?>" data-phone="<?= h($c->phone) ?>" data-locker="<?= h($c->locker) ?>"><?= h(trim($c->fname . ' ' . $c->lname)) ?></option><?php endforeach; ?></select>
<?= r2_sel('Address', 'sender_address_id', '<option value="">Choose the customer first</option>', 'id="r5-addr"') ?>
<p class="r2-hint r5-full" id="r5-full" hidden></p>
<div class="mx-ban warn" id="r5-noaddr" role="status" hidden><i class="ic ic-sm i-pin" aria-hidden="true"></i><span><span data-r5-atext></span><?php if ($canEditCust): ?><a class="r5-lk" id="r5-aedit" href="<?= h(sl_route('Customers')) ?>" target="_blank">Open the customer to add one</a><?php endif; ?><button type="button" class="r5-lk" id="r5-again">Check again</button></span></div>
<?= r2_in('Contact phone', 'phone', '', 'id="r5-phone" type="tel" inputmode="tel" autocomplete="off" maxlength="40" placeholder="+233 …"', '', 'mono') ?>
</section>

<?= sl_mxSec('When') ?>
<section class="mx-card mx-form">
<?= r2_in('Date', 'order_date', (string) $d['today'], 'id="r5-date" type="date" min="' . h(date('Y-m-d')) . '"') ?>
<div class="mx-f sl-field"><small id="r5-wl">Time window</small><input type="hidden" name="window" id="r5-win" value="<?= h($wins[1] ?? ($wins[0] ?? '')) ?>">
<div class="b2-chs" id="r5-wins" role="group" aria-labelledby="r5-wl" data-mx-pick="#r5-win"><?php foreach ($wins as $i => $w): $on = $w === ($wins[1] ?? $wins[0]); ?><button type="button" class="<?= $on ? 'on' : '' ?>" aria-pressed="<?= $on ? 'true' : 'false' ?>" data-value="<?= h($w) ?>"><?= h($w) ?></button><?php endforeach; ?></div></div>
<div class="mx-f sl-field"><small id="r5-rl">Repeat</small><input type="hidden" name="repeat" id="r5-rep" value="">
<div class="mx-fseg" role="group" aria-labelledby="r5-rl" data-mx-pick="#r5-rep"><button type="button" class="on" aria-pressed="true" data-value="">Does not repeat</button><button type="button" aria-pressed="false" data-value="weekly">Weekly, 4 pickups</button></div>
<span class="r2-hint" id="r5-dates" aria-live="polite" hidden></span></div>
</section>

<?= sl_mxSec('Parcels') ?>
<section class="mx-card mx-form">
<input type="hidden" name="packages" id="r5-pk" value="[]">
<div id="r5-list" class="r5-list"></div>
<button type="button" class="mx-btn sec" id="r5-add"><i class="ic ic-sm i-plus" aria-hidden="true"></i>Add another parcel</button>
<?= r2_f('Notes for the rider', '<textarea class="mx-in" name="notes" maxlength="1500" placeholder="Gate, landmark, call on arrival"></textarea>') ?>
</section>
<?php /* r5_... names are for this screen only (they let discard.js see a change); the script takes them out before sending */ ?>
<template id="r5-tpl"><div class="r5-p" data-r5-p><div class="v2-bkh"><b data-r5-n>Parcel 1</b><button type="button" class="mx-ib" data-r5-rm aria-label="Remove parcel 1"><i class="ic ic-sm i-trash" aria-hidden="true"></i></button></div>
<label class="mx-f sl-field"><small>What is it?</small><input class="mx-in" name="r5_description" data-k="description" maxlength="250" autocomplete="off" placeholder="For example 2 boxes of clothes"></label>
<div class="mx-two"><label class="mx-f sl-field"><small>Pieces</small><input class="mx-in mono" name="r5_qty" data-k="qty" type="number" min="1" step="1" value="1" inputmode="numeric" autocomplete="off"></label><label class="mx-f sl-field"><small>Weight, all pieces<?= $unit !== '' ? ' (' . h($unit) . ')' : '' ?></small><input class="mx-in mono" name="r5_weight" data-k="weight" type="number" min="0" step="any" value="1" inputmode="decimal" autocomplete="off"></label></div></div></template>

<?= sl_mxSec('Rider', ...(sl_phoneMayOpen(sl_route('Drivers')) ? ['See all riders', sl_route('Drivers')] : [])) ?>
<section class="mx-card mx-form">
<?= r2_sel('Assign to', 'driver_id', '<option value="0">Assign later</option>' . r2_opts($d['drivers'], 'label', 0)) ?>
</section>

<details class="mx-card mx-form r2-more" id="r5-book"><summary><span class="mx-li"><i class="ic i-sliders" aria-hidden="true"></i></span><span class="mx-rm r5-wrap"><b>Booking details</b><small data-r5-book>Agency, office and payment</small></span><i class="ic ic-sm i-down" aria-hidden="true"></i></summary>
<?= r2_sel('Agency', 'agency', r2_opts($L['agencies'], 'label', $def['agency'] ?? 0)) ?>
<?= r2_sel('Office', 'origin_off', r2_opts($L['offices'], 'label', $def['origin_off'] ?? 0)) ?>
<?= r2_sel('Payment', 'order_payment_method', r2_opts($L['paymethods'], 'label', 0)) ?>
</details>

<?= sl_mxSec('Customer is told') ?>
<section class="mx-card mx-tgs"><?= r2_tg('whatsapp', 'notify_whatsapp', 'WhatsApp', 'Date and time window', true) ?></section>
<p class="mx-note">The pickup code goes out later, with the ready message, when the parcels can be collected.</p>
</main>
<div class="mx-foot"><div class="b2-ft"><span><small id="r5-sum"></small><b id="r5-count" aria-live="polite"></b></span><button type="submit" class="b2-cta go"><i class="ic ic-sm i-truck" aria-hidden="true"></i>Book pickup</button></div></div>
</form>
