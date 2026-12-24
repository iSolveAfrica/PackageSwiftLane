<?php
/**
 * Edit a shipment (courier_edit.php), complete a customer's shipment (courier_accept.php), accept a pickup (pickup_accept.php),
 * edit a sea package (customer_package_edit.php) and register one from a pre-alert (customer_packages_add_from_prealert.php).
 * Same $d (views/sl/data/ops_forms.php sl_shipFormData), field names, endpoint and data-sf-* hooks as views/sl/pages/ShipmentForm.php,
 * so dataJs/sl/shipment_form.js and ops_forms.js drive it. The bulk modes have their own screen (BulkAdd.php).
 *
 * The estimate follows what each endpoint really does (dataJs/sl/phone/ship_form.js): only "edit" multiplies by the pieces and takes
 * a custom price or a discount as an amount. Values an endpoint does not store stay hidden, unchanged, instead of being offered.
 */
require_once __DIR__ . '/_r2.php';
$slPhone['nav'] = 'staff'; $slPhone['tab'] = 'Queue';
array_push($slPhone['scripts'], 'dataJs/sl/ops_forms.js', 'dataJs/sl/shipment_form.js', 'dataJs/sl/phone/ship_form.js', 'dataJs/sl/phone/discard.js');
$v = $d['vals']; $pre = $d['pre']; $mode = $d['mode'];
$pkg = $d['kind'] === 'package'; $edit = $mode === 'edit'; $unit = $d['rates']['weight'];
$titles = ['edit' => 'Edit shipment', 'accept' => 'Complete shipment', 'pickup' => 'Accept pickup', 'package_edit' => 'Edit package', 'prealert' => 'Register package'];
$go = ['edit' => 'Save changes', 'accept' => 'Accept', 'pickup' => 'Accept pickup', 'package_edit' => 'Save changes', 'prealert' => 'Register'][$mode] ?? $d['submit'];
$dateSaved = $mode === 'prealert';                          // the other endpoints keep the stored date
$etaSaved = $mode !== 'accept';
$trkSaved = in_array($mode, ['edit', 'pickup'], true);      // carrier number of an air shipment
$rows = [];
if ($d['sum']) $rows[] = ['icon' => $pkg ? 'ship' : 'plane', 'label' => 'Open ' . $d['sum']['track'], 'sub' => 'Without saving', 'href' => $d['sum']['view']];
elseif ($mode === 'prealert') $rows[] = ['icon' => 'bell', 'label' => 'Pre-alerts', 'href' => $d['back']['href']];
if ($d['hasRecipient'] && $user->cdp_hasPermission('view_recipients')) $rows[] = ['icon' => 'users', 'label' => 'Recipients and addresses', 'href' => sl_route('Recipients')];
$dec = 'inputmode="decimal" autocomplete="off"';
$num = fn($x) => (float) $x == 0.0 ? '0' : rtrim(rtrim(number_format((float) $x, 2, '.', ''), '0'), '.');
$sms = [];
if ($d['notify']['whatsapp'] && in_array($mode, ['accept', 'pickup', 'prealert', 'package_edit'], true)) $sms[] = r2_tg('whatsapp', 'notify_whatsapp_sender', 'WhatsApp to the customer', '', true);
if (in_array($mode, ['edit', 'pickup', 'package_edit'], true)) $sms[] = r2_tg('phone', 'notify_sms_sender', 'SMS to the customer', '', false);
if ($d['hasRecipient'] && in_array($mode, ['edit', 'pickup'], true)) $sms[] = r2_tg('phone', 'notify_sms_receiver', 'SMS to the recipient', '', false);
?>
<?= r2_top($titles[$mode] ?? $d['title'], $d['sum']['track'] ?? '', $d['back']['href'], $rows) ?>
<form id="sf-form" class="r2-form" action="<?= h($d['endpoint']) ?>" method="post" enctype="multipart/form-data" novalidate
  data-rates="<?= h(json_encode($d['rates'])) ?>" data-ok="<?= h($d['ok']) ?>" data-mode="<?= h($mode) ?>" data-recipient="<?= $d['hasRecipient'] ? '1' : '0' ?>"
  data-pre="<?= h(json_encode($pre)) ?>" data-items="<?= h(json_encode($d['items'])) ?>" data-pickup-module="<?= $pkg ? 'sea' : 'air' ?>" data-pickup-ids="<?= (int) $d['id'] ?>">
<main class="mx-body">
<?php foreach ($d['hidden'] as $k => $hv): if ($k === 'order_no' && !empty($d['numberEditable'])) continue; ?><input type="hidden" name="<?= h($k) ?>" value="<?= h($hv) ?>"><?php endforeach; ?>
<input type="hidden" name="order_item_category" value="<?= (int) $v['order_item_category'] ?>">
<?php if (!$pkg): ?><input type="hidden" name="tariff_mode" value="1"><?php endif; ?>
<?php if (!$dateSaved): ?><input type="hidden" name="order_date" value="<?= h($v['order_date']) ?>"><?php endif; ?>
<?php if (!$etaSaved): ?><input type="hidden" name="estimated_eta" value="<?= h(substr((string) $v['estimated_eta'], 0, 10)) ?>"><?php endif; ?>
<?php if (!$pkg && !$trkSaved): ?><input type="hidden" name="tracking_number" value="<?= h($v['tracking_number']) ?>"><?php endif; ?>
<?php if (!$pkg && !$edit): ?><input type="hidden" name="courier_notes" value="<?= h($v['courier_notes']) ?>"><input type="hidden" name="package_total_weight" value=""><?php endif; ?>
<span hidden><input data-sf-find aria-label="Find a customer" tabindex="-1"><button type="button" data-sf-findbtn tabindex="-1">Find</button><span data-sf-wsum></span></span>

<?php if ($mode === 'accept' || $mode === 'pickup'): ?>
<div class="mx-ban info"><i class="ic ic-sm i-info" aria-hidden="true"></i><span><?= $mode === 'pickup' ? 'The customer asked for this pickup. Check it, weigh the items, then accept it to make it a priced shipment.' : 'The customer made this shipment. Check it, weigh the items, then accept it to price it and tell the customer.' ?></span></div>
<?php elseif ($mode === 'prealert' && !empty($d['prealertInfo'])): $pi = $d['prealertInfo']; ?>
<section class="mx-card mx-kv">
<?= sl_eKv('bell', 'Pre-alert', '<span class="mono">' . h($pi['tracking']) . '</span>') ?>
<?= sl_eKv('user', 'From', h($pi['customer'])) ?>
<?= $pi['shop'] !== '' ? sl_eKv('tag', 'Store', h($pi['shop'])) : '' ?>
<?= $pi['date'] ? sl_eKv('calendar', 'Sent on', h($pi['date'])) : '' ?>
<?= $pi['invoice'] ? sl_eKv('file', 'Invoice', '<a href="' . h($pi['invoice']) . '" target="_blank" rel="noopener">Open the invoice</a>') : '' ?>
</section>
<?php endif; ?>
<?= $d['sum'] ? r2_sum($d['sum']) : '' ?>
<?php if (in_array($mode, ['accept', 'pickup'], true) && trim($v['courier_notes']) !== ''): ?><div class="mx-ban"><i class="ic ic-sm i-edit" aria-hidden="true"></i><span><b>Note:</b> <?= h($v['courier_notes']) ?></span></div><?php endif; ?>

<?= sl_mxSec($d['hasRecipient'] ? 'Sender and recipient' : 'Customer') ?>
<section class="mx-card mx-form">
<?= r2_who($d['hasRecipient'] ? 'Sender' : 'Customer', $pre['sender']['label'] ?? '') ?>
<select name="sender_id" data-sf-sender required hidden aria-label="Customer"><?php if ($pre['sender']): ?><option value="<?= (int) $pre['sender']['id'] ?>" selected><?= h($pre['sender']['label']) ?></option><?php else: ?><option value="">Choose a customer</option><?php endif; ?></select>
<?= r2_sel($d['hasRecipient'] ? 'Sender address' : 'Customer address', 'sender_address_id', '<option value="">Choose the customer first</option>', 'data-sf-saddr required') ?>
<?php if ($d['hasRecipient']): ?>
<input type="hidden" name="recipient_type" value="<?= h($pre['rtype']) ?>" data-sf-rtype>
<?= r2_sel('Recipient', 'recipient_id', '<option value="">Choose the sender first</option>', 'data-sf-recip required') ?>
<?= r2_sel('Recipient address', 'recipient_address_id', '<option value="">Choose the recipient first</option>', 'data-sf-raddr required') ?>
<?php else: ?><p class="mx-note">The package is held for the customer. The recipient is chosen when it ships.</p><?php endif; ?>
</section>

<?= sl_mxSec('Items') ?>
<section class="mx-card mx-form">
<div class="mx-nsitems r2-items"><table><tbody data-sf-items>
<tr data-sf-item><td class="mx-nsdesc"><div class="v2-bkh"><b data-r2-n>Item 1</b><button type="button" class="mx-ib" aria-label="Remove item 1" data-sf-rm><i class="ic ic-sm i-trash" aria-hidden="true"></i></button></div></td>
<td class="mx-nsdesc"><label class="mx-f"><small>What is inside</small><input class="mx-in" data-k="description" name="r2_description" maxlength="250" autocomplete="off"></label></td>
<td><label class="mx-f"><small>Pieces</small><input class="mx-in mono" data-k="qty" name="r2_qty" value="1" inputmode="numeric" autocomplete="off"></label></td>
<td><label class="mx-f"><small><?= $edit ? 'Weight each' : 'Weight, all pieces' ?> (<?= h($unit) ?>)</small><input class="mx-in mono" data-k="weight" name="r2_weight" <?= $dec ?> placeholder="0.0"></label></td>
<td<?= $edit ? '' : ' class="mx-nsdesc"' ?>><label class="mx-f"><small>Declared value<?= $edit ? ' each' : '' ?></small><input class="mx-in mono" data-k="declared_value" name="r2_declared" <?= $dec ?> placeholder="0.00"></label></td>
<?php if ($edit): ?><td><label class="mx-f"><small>Fixed price each</small><input class="mx-in mono" data-k="custom_price" name="r2_custom" <?= $dec ?> placeholder="By weight"></label></td><?php endif; ?></tr>
</tbody></table></div>
<?php if ($edit): ?><p class="mx-note">A fixed price replaces the price by weight for that item.</p><?php endif; ?>
<button type="button" class="mx-btn sec" data-sf-add><i class="ic ic-sm i-plus" aria-hidden="true"></i>Add another item</button>
<input type="hidden" name="packages" value="[]" data-sf-packages>
<?php if ($edit): ?><?= r2_in('Weight on the scale (' . $unit . ')', 'package_total_weight', (string) $v['package_total_weight'], $dec . ' placeholder="Same as the items" data-sf-calc', 'For the record only. It does not change the price.', 'mono') ?><?php endif; ?>
</section>

<?= sl_mxSec($pkg ? 'Package details' : 'Shipment details') ?>
<section class="mx-card mx-form">
<?php if ($mode !== 'prealert'): ?><?= r2_sel('Status', 'status_courier', r2_opts($d['statuses'], 'mod_style', $v['status_courier'])) ?><?php endif; ?>
<div class="mx-f sl-field"><small>Carrier</small><?= cdp_carrierPicker('order_courier', $d['couriers'], $v['order_courier'], ['size' => 'sm', 'label' => 'Carrier']) ?></div>
<?php if ($trkSaved): ?><?= r2_in('Postal tracking number', 'tracking_number', (string) $v['tracking_number'], 'autocomplete="off" autocapitalize="characters" spellcheck="false"', '', 'mono') ?><?php endif; ?>
<?php if ($pkg): ?>
<?= r2_in('Postal tracking number', 'tracking_purchase', (string) $v['tracking_purchase'], 'autocomplete="off" autocapitalize="characters" spellcheck="false"', '', 'mono') ?>
<div class="mx-two"><?= r2_in('Store', 'provider_purchase', (string) $v['provider_purchase'], 'autocomplete="off"') ?><?= r2_in('Purchase price', 'price_purchase', (string) $v['price_purchase'], $dec, '', 'mono') ?></div>
<?php endif; ?>
<?= r2_sel('Rider', 'driver_id', '<option value="0">Not assigned</option>' . r2_opts($d['drivers'], 'label', $v['driver_id'])) ?>
<?php if ($etaSaved): ?><?= r2_in('Expected arrival', 'estimated_eta', substr((string) $v['estimated_eta'], 0, 10), 'type="date"') ?><?php endif; ?>
<?php if (!$pkg): ?><?= cdp_dgPicker((bool) $v['is_dangerous_good'], $v['dg_tags'] ?? '') ?><?php endif; ?>
</section>

<details class="mx-card mx-form r2-more"><summary><span class="mx-li"><i class="ic i-sliders" aria-hidden="true"></i></span><span class="mx-rm"><b>Booking details</b><small><?= !empty($d['numberEditable']) ? 'Number, office, service and packaging' : 'Office, service, packaging' . ($pkg ? '' : ' and payment terms') ?></small></span><i class="ic ic-sm i-down" aria-hidden="true"></i></summary>
<?php if (!empty($d['numberEditable'])): ?><?= r2_in('Package number', 'order_no', (string) ($d['hidden']['order_no'] ?? ''), 'required autocomplete="off" autocapitalize="characters" spellcheck="false"', 'The next free number. Change it only if the parcel already carries one.', 'mono') ?><?php endif; ?>
<?php if ($d['agencyLocked']): ?><input type="hidden" name="agency" value="<?= (int) $v['agency'] ?>"><?php else: ?><?= r2_sel('Agency', 'agency', r2_opts($d['agencies'], 'label', $v['agency'])) ?><?php endif; ?>
<?= r2_sel('Branch or office', 'origin_off', r2_opts($d['offices'], 'label', $v['origin_off'])) ?>
<?= r2_sel('Service', 'order_service_options', r2_opts($d['services'], 'label', $v['order_service_options'])) ?>
<?= r2_sel('Packaging', 'order_package', r2_opts($d['packaging'], 'label', $v['order_package'])) ?>
<?= r2_sel('Delivery time', 'order_deli_time', r2_opts($d['delitimes'], 'label', $v['order_deli_time'])) ?>
<?php if (!$pkg): ?><?= r2_sel('Payment terms', 'order_payment_method', r2_opts($d['payTerms'], 'label', $v['order_payment_method'])) ?><?php endif; ?>
<?php if ($dateSaved): ?><?= r2_in('Received on', 'order_date', (string) $v['order_date'], 'type="date"') ?><?php endif; ?>
</details>

<?= sl_mxSec('Photos and documents') ?>
<?= r2_files($d['files'], (string) $d['fileDel']) ?>
<section class="mx-card mx-list">
<?php /* the pre-alert endpoint reads filesMultiple only, so its photo goes there too */ ?>
<?= r2_file('sf-cname', 'image', 'Take a photo', 'The parcel as it is now', $mode === 'package_edit' ? 'filesCapture[]' : 'filesMultiple[]', 'accept="image/*" capture="environment"') ?>
<?= r2_file('sf-fname', 'upload', 'Add files', 'Invoices, receipts, photos', 'filesMultiple[]', 'multiple accept="image/*,application/pdf"') ?>
<?php if (in_array($mode, ['edit', 'package_edit'], true)): ?><?= r2_file('sf-vname', 'play', 'Record a video', 'Show the condition of the parcel', 'filesVideo[]', 'accept="video/*" capture="environment"') ?><?php endif; ?>
</section>
<?php if ($edit): ?><section class="mx-card mx-form"><?= r2_f('Notes', '<textarea class="mx-in" name="courier_notes" placeholder="Condition of the box, anything the next person should know">' . h($v['courier_notes']) . '</textarea>') ?></section><?php endif; ?>

<?php if ($sms): ?><?= sl_mxSec('Tell people') ?>
<section class="mx-card mx-tgs"><?= implode('', $sms) ?></section><?php endif; ?>

<?= sl_mxSec('Price') ?>
<section class="mx-card mx-form">
<div class="mx-two"><?= r2_in('Price per ' . $unit, 'price_lb', number_format((float) $v['price_lb'], 2, '.', ''), $dec . ' data-sf-calc', '', 'mono') ?><?= r2_in('Insured value', 'insured_value', $num($v['insured_value']), $dec . ' data-sf-calc', '', 'mono') ?></div>
<div class="mx-two"><?= r2_in('Re-shipping fee', 'reexpedicion_value', $num($v['reexpedicion_value']), $dec . ' data-sf-calc', '', 'mono') ?><?= r2_in($edit ? 'Discount' : 'Discount (%)', 'discount_value', $num($v['discount_value']), $dec . ' data-sf-calc', '', 'mono') ?></div>
<div class="mx-f"<?= $edit ? '' : ' hidden' ?>><small id="r2-dt">Discount is</small><div class="e-fseg r2-seg" role="group" aria-labelledby="r2-dt" data-sf-dtype><button type="button" data-v="amount" class="<?= $edit && $v['discount_type'] === 'amount' ? 'on' : '' ?>">An amount</button><button type="button" data-v="percent" class="<?= $edit && $v['discount_type'] === 'amount' ? '' : 'on' ?>">A percentage</button></div></div>
<input type="hidden" name="discount_type" value="<?= $edit ? h($v['discount_type']) : 'percent' ?>">
<input type="hidden" name="tax_value" value="0"><input type="hidden" name="insurance_value" value="<?= h($d['rates']['insurance']) ?>"><input type="hidden" name="tariffs_value" value="0"><input type="hidden" name="declared_value_tax" value="0"><input type="hidden" name="distance_miles" value="0">
</section>
<section class="mx-card mx-kv" aria-label="Estimate">
<?= sl_eKv('box', 'Weight charged', '<span data-r2="w">–</span>') ?>
<?= sl_eKv($pkg ? 'ship' : 'plane', 'Freight', '<span data-r2="freight">–</span>') ?>
<div data-r2-row="disc" hidden><span><i class="ic ic-sm i-minus" aria-hidden="true"></i>Discount</span><b><span data-r2="disc"></span></b></div>
<?= sl_eKv('shield', 'Insurance, ' . ($d['rates']['insurance_mode'] === 'fixed' ? 'fixed' : $num($d['rates']['insurance']) . '%'), '<span data-r2="ins">–</span>') ?>
<div data-r2-row="fixed" hidden><span><i class="ic ic-sm i-tag" aria-hidden="true"></i>Fixed charges</span><b><span data-r2="fixed"></span></b></div>
<div data-r2-row="re" hidden><span><i class="ic ic-sm i-refresh" aria-hidden="true"></i>Re-shipping</span><b><span data-r2="re"></span></b></div>
<?= sl_eKv('file', 'Declared value', '<span data-r2="decl">–</span>') ?>
</section>
<p class="mx-note">The final price is confirmed when you save.</p>
</main>
<?= r2_foot('Total due', '–', $go, 'data-r2="total"') ?>
</form>
