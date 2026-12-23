<?php
/**
 * T-Bulk: many parcels for one customer, a row each. Air is courier_add_multiple.php, sea is customer_packages_multiple.php;
 * both post the web form's own fields to $d['endpoint']. The bulk part of dataJs/sl/phone/n.js drives the form;
 * dataJs/sl/tablet/ship.js marks the rows that are not ready and spreads rows pasted from a spreadsheet.
 */
require_once CDP_ROOT . '/views/sl/phone/_e.php';
$slPhone['tab'] = 'Menu';
$slPhone['scripts'][] = 'dataJs/sl/phone/n.js';
$slPhone['scripts'][] = 'dataJs/sl/tablet/ship.js';
$sea = $d['kind'] === 'package';
$v = $d['vals']; $unit = $d['rates']['weight']; $one = $sea ? 'package' : 'parcel';
$opts = fn(array $rows, string $l, $sel) => sl_eOpts($rows, $l, (int) $sel);
$pick = fn(string $label, string $name, string $o) => '<label class="fld">' . h($label) . '<select name="' . h($name) . '">' . $o . '</select></label>';
$modes = !sl_moduleEnabled('sea') ? [] : array_filter(['Air' => $user->cdp_hasPermission('add_multiple_shipments') ? 'courier_add_multiple.php' : '', 'Sea' => $user->cdp_hasPermission('add_multiple_packages') ? 'customer_packages_multiple.php' : '']);
$zero = ['insured_value' => 0, 'reexpedicion_value' => 0, 'discount_value' => 0, 'discount_type' => 'amount', 'tax_value' => 0, 'insurance_value' => $d['rates']['insurance'], 'tariffs_value' => 0, 'declared_value_tax' => 0, 'distance_miles' => 0, 'packages' => '[]', 'order_item_category' => (int) $v['order_item_category']];
$zero += $sea ? ['tracking_purchase' => ''] : ['recipient_type' => 'recipient', 'tariff_mode' => 1, 'tracking_number' => ''];
sl_phoneSheet('ba-who', 'Choose the customer', '<div class="ts-col ts-sh"><label class="fld">Name, locker, phone or email<input type="search" data-ba-q autocomplete="off" enterkeyhint="search"></label><div data-ba-found aria-live="polite"></div><a class="tbtn wide" href="' . h(sl_route('AddCustomer')) . '">Add a new customer</a></div>');
sl_phoneSheet('ba-ok', 'Save?', '<div class="ts-col ts-sh"><p data-ba-say style="margin:0;color:var(--ink-2)"></p><button type="button" class="tbtn pri wide" data-ba-go="print">Save and print labels</button><button type="button" class="tbtn wide" data-ba-go="">Save only</button><button type="button" class="tbtn wide" data-sheet-close>Go back</button></div>');
$seg = '';
if (count($modes) > 1) { foreach ($modes as $l => $u) $seg .= '<a href="' . $u . '"' . (($l === 'Sea') === $sea ? ' class="on" aria-current="page"' : '') . '>' . $l . '</a>'; $seg = '<nav class="ts-seg" aria-label="Air or sea">' . $seg . '</nav>'; }
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/tablet/ship.css')) ?>">
<?= sl_tabletTop('Add many', '', $seg . '<a class="tbtn" href="' . h(sl_route($sea ? 'NewPackage' : 'NewShipment')) . '"><i class="ic i-plus" aria-hidden="true"></i>Add one</a>', $d['back']['href']) ?>
<main class="tc fit">
<form id="ba-f" class="ts-ba" method="post" action="<?= h($d['endpoint']) ?>" data-one="<?= $one ?>" data-type="<?= $sea ? 'sea' : 'air' ?>" data-unit="<?= h($unit) ?>" data-list="<?= h($d['back']['href']) ?>" novalidate>
<?php foreach ($d['hidden'] + $zero as $k => $hv): ?><input type="hidden" name="<?= h($k) ?>" value="<?= h((string) $hv) ?>"><?php endforeach; ?>
<section class="pn ts-bl" aria-label="Rows"><div class="ph in"><h2 data-ba-count></h2><span class="ts-n" data-ba-sum></span><button type="button" class="tbtn push" data-ba-add><i class="ic i-plus" aria-hidden="true"></i>Row</button></div>
<div class="ts-bh" aria-hidden="true"><span></span><span>Carrier number</span><span>What is in it</span><span><?= h($unit) ?></span><span></span></div>
<div class="ts-br" data-ba-list></div>
<template data-ba-tpl><div class="ts-bw" data-ba-row><small data-ba-n></small><input class="mono" data-k="tracking" maxlength="100" aria-label="Carrier number" placeholder="Scan or type" autocomplete="off" autocapitalize="characters" spellcheck="false"><input data-k="description" maxlength="250" aria-label="What is in it" placeholder=" " autocomplete="off"><input data-k="weight" inputmode="decimal" aria-label="Weight in <?= h($unit) ?>" placeholder="0.0" autocomplete="off"><button type="button" class="mx-ib" data-ba-rm><i class="ic i-x" aria-hidden="true"></i></button><em role="status"></em></div></template></section>
<section class="pn ts-bs2" aria-label="Customer and booking"><div class="ts-fb">
<div class="ts-rd"><b data-ts-ok>0</b><span data-ts-of></span></div><div class="bar g1"><i data-ts-okbar style="width:0"></i></div>
<div class="fld"><span id="ba-cl">Customer</span><button type="button" class="ts-pk" data-sheet="ba-who" aria-haspopup="dialog" aria-describedby="ba-cl"><span data-ba-name>Choose a customer</span><i class="ic ic-sm i-down" aria-hidden="true"></i></button><input type="hidden" name="sender_id" value=""></div>
<?php if (!$sea): ?><?= $pick('Recipient', 'recipient_id', '<option value="">Choose the customer first</option>') ?><div class="ts-2"><?= $pick('From', 'sender_address_id', '<option value="">–</option>') ?><?= $pick('To', 'recipient_address_id', '<option value="">–</option>') ?></div>
<?php else: ?><?= $pick('Customer address', 'sender_address_id', '<option value="">Choose the customer first</option>') ?><div class="ts-2"><label class="fld">Store<input name="provider_purchase" maxlength="100" autocomplete="off"></label><label class="fld">Price paid, each<input name="price_purchase" inputmode="decimal" autocomplete="off"></label></div><?php endif; ?>
<details class="ts-det"><summary>Booking details<i class="ic ic-sm i-down push" aria-hidden="true"></i></summary><div class="ts-2">
<?php if ($d['agencyLocked']): ?><input type="hidden" name="agency" value="<?= (int) $v['agency'] ?>"><?php else: ?><?= $pick('Agency', 'agency', $opts($d['agencies'], 'label', $v['agency'])) ?><?php endif; ?>
<?= $pick('Office', 'origin_off', $opts($d['offices'], 'label', $v['origin_off'])) ?><?= $pick('Carrier', 'order_courier', $opts($d['couriers'], 'label', $v['order_courier'])) ?><?= $pick('Status', 'status_courier', $opts($d['statuses'], 'mod_style', $v['status_courier'])) ?><?= $pick('Packaging', 'order_package', $opts($d['packaging'], 'label', $v['order_package'])) ?><?= $pick('Service', 'order_service_options', $opts($d['services'], 'label', $v['order_service_options'])) ?><?= $pick('Delivery time', 'order_deli_time', $opts($d['delitimes'], 'label', $v['order_deli_time'])) ?>
<?php if (!$sea): ?><?= $pick('Payment terms', 'order_payment_method', $opts($d['payTerms'], 'label', $v['order_payment_method'])) ?><?php endif; ?>
<?= $pick('Rider', 'driver_id', '<option value="0">Not assigned</option>' . $opts(array_map(fn($r) => (object) $r, $d['drivers']), 'label', $v['driver_id'])) ?>
<label class="fld">Date<input type="date" name="order_date" value="<?= h($v['order_date']) ?>"></label><?php if (!$sea): ?><label class="fld">Expected arrival<input type="date" name="estimated_eta" value=""></label><?php endif; ?>
<label class="fld">Price per <?= h(rtrim($unit, 's')) ?>, $<input name="price_lb" inputmode="decimal" value="<?= h(number_format((float) $v['price_lb'], 2, '.', '')) ?>"></label></div>
<?php if ($d['notify']['whatsapp']): ?><label class="rowx"><span>WhatsApp to the customer</span><input type="checkbox" class="sw push" name="notify_whatsapp_sender" value="1" checked></label><?php endif; ?>
<?php if (!$sea): ?><label class="rowx"><span>SMS to the recipient</span><input type="checkbox" class="sw push" name="notify_sms_receiver" value="1"></label><?php endif; ?></details>
</div><div class="foot" style="flex-direction:column"><p class="ts-wn" data-ba-warn role="status"><i class="ic ic-sm i-alert" aria-hidden="true"></i><span></span></p><button type="submit" class="tbtn red wide" disabled>Check and save</button></div></section>
</form></main>
