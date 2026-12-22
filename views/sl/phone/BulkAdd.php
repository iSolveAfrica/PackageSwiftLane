<?php
/**
 * M-BulkAdd: many parcels for one customer. Air is courier_add_multiple.php, sea is customer_packages_multiple.php; both post the
 * web form's own fields to $d['endpoint']. Script: the bulk part of dataJs/sl/phone/n.js.
 */
require_once __DIR__ . '/_na_more.php';
require_once __DIR__ . '/_g.php';
require_once __DIR__ . '/_e.php';
$pick = fn(string $label, string $name, string $options) => '<label class="mx-f"><small>' . h($label) . '</small><div class="mx-in sel"><select name="' . h($name) . '">' . $options . '</select><i class="ic ic-sm i-down" aria-hidden="true"></i></div></label>';
$slPhone['tab'] = 'Menu';
$slPhone['scripts'][] = 'dataJs/sl/phone/n.js';
$sea = $d['kind'] === 'package';
$v = $d['vals']; $unit = $d['rates']['weight'];
$one = $sea ? 'package' : 'parcel';
$opts = fn(array $rows, string $l, $sel) => sl_eOpts($rows, $l, (int) $sel);
$modes = !sl_moduleEnabled('sea') ? [] : array_filter(['Air' => $user->cdp_hasPermission('add_multiple_shipments') ? 'courier_add_multiple.php' : '', 'Sea' => $user->cdp_hasPermission('add_multiple_packages') ? 'customer_packages_multiple.php' : '']);
$zero = ['insured_value' => 0, 'reexpedicion_value' => 0, 'discount_value' => 0, 'discount_type' => 'amount', 'tax_value' => 0, 'insurance_value' => $d['rates']['insurance'], 'tariffs_value' => 0, 'declared_value_tax' => 0, 'distance_miles' => 0, 'packages' => '[]', 'order_item_category' => (int) $v['order_item_category']];
if (!$sea) $zero += ['recipient_type' => 'recipient', 'tariff_mode' => 1, 'tracking_number' => ''];
else $zero += ['tracking_purchase' => ''];
sl_phoneSheet('ba-who', 'Choose the customer', '<div class="v2-shb"><label class="mx-f"><small>Name, locker, phone or email</small><input class="mx-in" type="search" data-ba-q autocomplete="off" enterkeyhint="search"></label></div><div data-ba-found aria-live="polite"></div><div class="v2-shb"><a class="mx-btn sec" href="' . h(sl_route('AddCustomer')) . '">Add a new customer</a></div>');
sl_phoneSheet('ba-ok', 'Save?', '<div class="v2-shb"><p class="mx-note" data-ba-say></p><div class="mx-btns"><button type="button" class="mx-btn" data-ba-go="print">Save and print labels</button><button type="button" class="mx-btn sec" data-ba-go="">Save only</button><button type="button" class="mx-btn sec" data-sheet-close>Go back</button></div></div>');
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-n.css')) ?>">
<?= sl_phoneTop('Add many at once', '', ['back' => $d['back']['href']], na_more([['icon' => 'plus', 'label' => $sea ? 'Add one package' : 'Add one shipment', 'href' => sl_route($sea ? 'NewPackage' : 'NewShipment')], ['icon' => $sea ? 'ship' : 'plane', 'label' => $d['back']['label'], 'href' => $d['back']['href']]], false)) ?>
<main class="mx-body">
<?php if (count($modes) > 1): ?><nav class="mx-seg" aria-label="Air or sea"><?php foreach ($modes as $l => $u): ?><a href="<?= $u ?>"<?= ($l === 'Sea') === $sea ? ' class="on" aria-current="page"' : '' ?>><?= $l ?></a><?php endforeach; ?></nav><?php endif; ?>
<form id="ba-f" class="n-form" method="post" action="<?= h($d['endpoint']) ?>" data-one="<?= $one ?>" data-type="<?= $sea ? 'sea' : 'air' ?>" data-unit="<?= h($unit) ?>" data-list="<?= h($d['back']['href']) ?>" novalidate>
<?php foreach ($d['hidden'] + $zero as $k => $hv): ?><input type="hidden" name="<?= h($k) ?>" value="<?= h((string) $hv) ?>"><?php endforeach; ?>
<section class="mx-card mx-form">
<div class="mx-f"><small id="ba-cl">Customer</small><button type="button" class="mx-in sel" data-sheet="ba-who" aria-haspopup="dialog" aria-describedby="ba-cl"><span data-ba-name>Choose a customer</span><i class="ic ic-sm i-down" aria-hidden="true"></i></button><input type="hidden" name="sender_id" value=""></div>
<?php if (!$sea): ?><?= $pick('Recipient', 'recipient_id', '<option value="">Choose the customer first</option>') ?><?php endif; ?>
<?php if (!$sea): ?><div class="mx-two"><?= $pick('From', 'sender_address_id', '<option value="">–</option>') ?><?= $pick('To', 'recipient_address_id', '<option value="">–</option>') ?></div>
<?php else: ?><?= $pick('Customer address', 'sender_address_id', '<option value="">Choose the customer first</option>') ?><div class="mx-two"><label class="mx-f"><small>Store</small><input class="mx-in" name="provider_purchase" maxlength="100" autocomplete="off"></label><label class="mx-f"><small>Price paid, each</small><input class="mx-in" name="price_purchase" inputmode="decimal" autocomplete="off"></label></div><?php endif; ?>
</section>
<details class="mx-card mx-form n-more"><summary><span class="mx-rm"><b>Booking details</b><small>The same for every <?= $one ?></small></span><i class="ic ic-sm i-down" aria-hidden="true"></i></summary>
<?php if ($d['agencyLocked']): ?><input type="hidden" name="agency" value="<?= (int) $v['agency'] ?>"><?php else: ?><?= $pick('Agency', 'agency', $opts($d['agencies'], 'label', $v['agency'])) ?><?php endif; ?>
<?= $pick('Office', 'origin_off', $opts($d['offices'], 'label', $v['origin_off'])) ?>
<?= $pick('Carrier', 'order_courier', $opts($d['couriers'], 'label', $v['order_courier'])) ?>
<?= $pick('Status', 'status_courier', $opts($d['statuses'], 'mod_style', $v['status_courier'])) ?>
<?= $pick('Packaging', 'order_package', $opts($d['packaging'], 'label', $v['order_package'])) ?>
<?= $pick('Service', 'order_service_options', $opts($d['services'], 'label', $v['order_service_options'])) ?>
<?= $pick('Delivery time', 'order_deli_time', $opts($d['delitimes'], 'label', $v['order_deli_time'])) ?>
<?php if (!$sea): ?><?= $pick('Payment terms', 'order_payment_method', $opts($d['payTerms'], 'label', $v['order_payment_method'])) ?><?php endif; ?>
<?= $pick('Rider', 'driver_id', '<option value="0">Not assigned</option>' . $opts(array_map(fn($r) => (object) $r, $d['drivers']), 'label', $v['driver_id'])) ?>
<div class="mx-two"><label class="mx-f"><small>Date</small><input class="mx-in" type="date" name="order_date" value="<?= h($v['order_date']) ?>"></label><?php if (!$sea): ?><label class="mx-f"><small>Expected arrival</small><input class="mx-in" type="date" name="estimated_eta" value=""></label><?php endif; ?></div>
<label class="mx-f"><small>Price per <?= h($unit) ?> ($)</small><input class="mx-in" name="price_lb" inputmode="decimal" value="<?= h(number_format((float) $v['price_lb'], 2, '.', '')) ?>"></label>
<?php if ($d['notify']['whatsapp']): ?><label class="n-chk"><input type="checkbox" class="n-box" name="notify_whatsapp_sender" value="1" checked><span>WhatsApp to the customer</span></label><?php endif; ?>
<?php if (!$sea): ?><label class="n-chk"><input type="checkbox" class="n-box" name="notify_sms_receiver" value="1"><span>SMS to the recipient</span></label><?php endif; ?>
</details>
<div class="n-stack" data-ba-list></div>
<template data-ba-tpl><section class="mx-card mx-form" data-ba-row><div class="v2-bkh"><b data-ba-n></b><button type="button" class="mx-ib" data-ba-rm><i class="ic ic-sm i-trash" aria-hidden="true"></i></button></div><label class="mx-f"><small>Carrier number</small><input class="mx-in mono" data-k="tracking" maxlength="100" autocomplete="off" autocapitalize="characters" spellcheck="false"></label><div class="mx-two"><label class="mx-f"><small>What is it</small><input class="mx-in" data-k="description" maxlength="250"></label><label class="mx-f"><small>Weight (<?= h($unit) ?>)</small><input class="mx-in" data-k="weight" inputmode="decimal"></label></div></section></template>
<div class="mx-btns"><button type="button" class="mx-btn sec" data-ba-add><i class="ic ic-sm i-plus" aria-hidden="true"></i>Add another <?= $one ?></button></div>
<section class="mx-card mx-list" aria-live="polite"><div class="mx-row"><span class="mx-li"><i class="ic i-<?= $sea ? 'ship' : 'plane' ?>" aria-hidden="true"></i></span><span class="mx-rm"><b data-ba-count></b><small>One label each</small></span><span class="mx-rr"><b data-ba-sum></b><small>so far</small></span></div></section>
<div class="mx-ban warn" data-ba-warn role="status"><i class="ic ic-sm i-alert" aria-hidden="true"></i><span></span></div>
<div class="mx-btns"><button type="submit" class="mx-btn" disabled>Check and save</button></div>
</form>
</main>
