<?php
/**
 * Register a sea package (customer_packages_add.php, also ?prealert_id=). Same $d (views/sl/data/packages.php sl_newPackageData)
 * and field names as views/sl/pages/NewPackage.php; posts to ajax/sl/package_ajax.php op=create. Estimate and boxes:
 * dataJs/sl/phone/ship_form.js, with the arithmetic of that endpoint (it charges no tax, so no tax line is shown).
 */
require_once __DIR__ . '/_r2.php';
require_once CDP_ROOT . '/helpers/sl_auth.php';
$slPhone['nav'] = 'staff'; $slPhone['tab'] = 'Queue';
array_push($slPhone['scripts'], 'dataJs/sl/ops_forms.js', 'dataJs/sl/phone/ship_form.js', 'dataJs/sl/phone/discard.js'); // ops_forms.js: names of the chosen files
$def = $d['def']; $pa = $d['prealert']; $unit = $d['unit']; $dim = $d['dim'];
$cust = null;
foreach ($d['customers'] as $c) if ($pa && (int) $c->id === (int) $pa['customer']) { $cust = $c; break; }
$custName = $cust ? trim($cust->fname . ' ' . $cust->lname) . ($cust->locker ? ' (' . $cust->locker . ')' : '') : '';
$insMode = (string) sl_setting('shipment_insurance_mode', 'percentage'); $insFixed = (float) sl_setting('shipment_insurance_fixed', 0);
$cfg = ['rate' => $d['rate'], 'ins' => $d['insurance'], 'insMode' => $insMode, 'insFixed' => $insFixed, 'meter' => max(1, $d['meter']), 'sym' => (string) ($core->for_symbol ?? ($core->currency ?? '$')), 'unit' => $unit];
$list = '';
foreach ($d['prealerts'] as $p) {
    $n = trim($p->fname . ' ' . $p->lname);
    $list .= '<a class="mx-row" data-v2-item="' . h($p->tracking) . '" href="' . h(sl_route('NewPackage', ['prealert_id' => (int) $p->pre_alert_id])) . '"><span class="mx-li"><i class="ic i-bell" aria-hidden="true"></i></span><span class="mx-rm"><b>' . h($n !== '' ? $n : 'No customer') . '</b><small>' . h(implode(' · ', array_filter([(string) $p->provider_shop, (string) $p->tracking]))) . '</small></span></a>';
}
sl_phoneSheet('np-pre', 'Open pre-alerts', $list !== ''
    ? '<div class="v2-shb"><label class="mx-f"><small>Customer, store or number</small><input class="mx-in" type="search" data-v2-filter="#np-prel" data-v2-none="#np-pre0" autocomplete="off"></label></div><div id="np-prel">' . $list . '</div><p class="mx-note r2-pad" id="np-pre0" hidden>No open pre-alert matches.</p>'
    : '<div class="v2-shb"><p class="mx-note">No pre-alert is waiting. Fill the package in by hand.</p></div>');
$rows = [['icon' => 'bell', 'label' => 'Start from a pre-alert', 'attrs' => 'data-sheet="np-pre"']];
if ($user->cdp_hasPermission('add_multiple_packages')) $rows[] = ['icon' => 'layers', 'label' => 'Add many at once', 'href' => 'customer_packages_multiple.php'];
$dec = 'type="number" min="0" step="any" inputmode="decimal"';
?>
<?= r2_top('New package', '', sl_route('SeaPackages'), $rows) ?>
<form data-sl-form id="np-form" class="r2-form" action="ajax/sl/package_ajax.php" method="post" enctype="multipart/form-data" data-cfg="<?= h(json_encode($cfg)) ?>">
<main class="mx-body">
<input type="hidden" name="op" value="create"><input type="hidden" name="prealert_id" value="<?= (int) ($pa['id'] ?? 0) ?>"><input type="hidden" name="packages" value="[]">
<?php if ($user->cdp_hasPermission('add_shipment')): ?><nav class="mx-seg" aria-label="Air or sea"><a href="<?= h(sl_route('NewShipment')) ?>">Air</a><a class="on" href="<?= h(sl_route('NewPackage')) ?>" aria-current="page">Sea</a></nav><?php endif; ?>
<?php if ($pa): ?>
<div class="mx-ban ok"><i class="ic ic-sm i-check" aria-hidden="true"></i><span>Filled from the pre-alert: <b><?= h($pa['what'] ?: 'parcel') ?></b><?= $pa['shop'] !== '' ? ' from ' . h($pa['shop']) : '' ?><?= $pa['date'] ? ', expected ' . h($pa['date']) : '' ?>. It closes when you save.</span></div>
<?php else: ?>
<section class="mx-card mx-list"><button type="button" class="mx-row" data-sheet="np-pre" aria-haspopup="dialog"><span class="mx-li"><i class="ic i-bell" aria-hidden="true"></i></span><span class="mx-rm"><b>Start from a pre-alert</b><small><?= $d['prealerts'] ? (count($d['prealerts']) >= 50 ? 'The latest 50 are waiting' : count($d['prealerts']) . ' waiting') : 'None waiting now' ?></small></span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></button></section>
<?php endif; ?>

<?= sl_mxSec('Customer') ?>
<section class="mx-card mx-form">
<?= r2_who('Customer', $custName) ?>
<select name="sender_id" hidden aria-label="Customer"><?php if ($cust): ?><option value="<?= (int) $cust->id ?>" selected><?= h($custName) ?></option><?php else: ?><option value="">Choose a customer</option><?php endif; ?></select>
<?= r2_sel('Delivery address', 'sender_address_id', '<option value="">Choose the customer first</option>', 'required') ?>
</section>

<?= sl_mxSec('What arrived') ?>
<section class="mx-card mx-form">
<?= r2_in('Supplier tracking number', 'tracking_purchase', (string) ($pa['tracking'] ?? ''), 'required autocomplete="off" autocapitalize="characters" spellcheck="false"', '', 'mono') ?>
<?php if (!$pa): ?><div data-np-hint aria-live="polite"></div><?php endif; ?>
<div class="mx-two"><?= r2_in('Supplier', 'provider_purchase', (string) ($pa['shop'] ?? ''), 'required autocomplete="off"') ?><?= r2_in('Purchase price', 'price_purchase', $pa ? number_format($pa['price'], 2, '.', '') : '', $dec . ' required', '', 'mono') ?></div>
<div class="mx-f sl-field"><small>Carrier that brought it</small><?= cdp_carrierPicker('order_courier', $d['couriers'], $pa['courier'] ?? $def['courier'], ['size' => 'sm', 'label' => 'Carrier that brought it', 'required' => true]) ?></div>
</section>

<?= sl_mxSec('Boxes') ?>
<div class="r2-boxes" data-np-list style="display:contents"></div>
<template data-np-tpl><section class="mx-card mx-form" data-np-row>
<div class="v2-bkh"><b data-np-n>Box</b><button type="button" class="mx-ib" data-np-rm aria-label="Remove box"><i class="ic ic-sm i-trash" aria-hidden="true"></i></button></div>
<label class="mx-f"><small>What is inside</small><input class="mx-in" data-k="description" name="r2_description" maxlength="250" required autocomplete="off"></label>
<div class="mx-two"><label class="mx-f"><small>Weight (<?= h($unit) ?>)</small><input class="mx-in mono" data-k="weight" name="r2_weight" <?= $dec ?> value="" placeholder="0.0"></label><label class="mx-f"><small>Pieces</small><input class="mx-in mono" data-k="qty" name="r2_qty" type="number" min="1" step="1" inputmode="numeric" value="1"></label></div>
<label class="mx-f"><small>Declared value</small><input class="mx-in mono" data-k="declared_value" name="r2_declared" <?= $dec ?> value="" placeholder="0.00"></label>
<div class="r2-3"><label class="mx-f"><small>Length (<?= h($dim) ?>)</small><input class="mx-in mono" data-k="length" name="r2_length" <?= $dec ?> value="" placeholder="0"></label><label class="mx-f"><small>Width (<?= h($dim) ?>)</small><input class="mx-in mono" data-k="width" name="r2_width" <?= $dec ?> value="" placeholder="0"></label><label class="mx-f"><small>Height (<?= h($dim) ?>)</small><input class="mx-in mono" data-k="height" name="r2_height" <?= $dec ?> value="" placeholder="0"></label></div>
<p class="mx-note" data-np-vol></p>
</section></template>
<div class="mx-btns"><button type="button" class="mx-btn sec" data-np-add><i class="ic ic-sm i-plus" aria-hidden="true"></i>Add another box</button></div>

<?= sl_mxSec('Photos') ?>
<section class="mx-card mx-list">
<?= r2_file('np-cam', 'image', 'Take a photo', 'Each box, before it is sealed', 'files[]', 'accept="image/*" capture="environment"') ?>
<?= r2_file('np-files', 'upload', 'Add files', 'Photos or a PDF invoice', 'files[]', 'multiple accept="image/*,.pdf"') ?>
</section>

<?= sl_mxSec('Where it goes') ?>
<section class="mx-card mx-form">
<?= r2_sel('Container', 'consolidate_id', '<option value="0">Not in a container yet</option>' . implode('', array_map(fn($c) => '<option value="' . (int) $c->consolidate_id . '">' . h($c->c_prefix . $c->c_no . ' · ' . sl_date($c->c_date)) . '</option>', $d['containers']))) ?>
<?= r2_sel('Warehouse', 'origin_off', r2_opts($d['offices'], 'label', $def['office']), 'required') ?>
<?= r2_in('Notes', 'notes', '', 'maxlength="2000" autocomplete="off" placeholder="Fragile, keep upright"') ?>
</section>
<details class="mx-card mx-form r2-more"><summary><span class="mx-li"><i class="ic i-sliders" aria-hidden="true"></i></span><span class="mx-rm"><b>Booking details</b><small>Number, dates, type, agency and rider</small></span><i class="ic ic-sm i-down" aria-hidden="true"></i></summary>
<div class="mx-two"><?= r2_in('Number starts with', 'code_prefix', $d['prefix'], 'autocomplete="off"', '', 'mono') ?><?= r2_in('Package number', 'order_no', $d['nextNo'], 'autocomplete="off" placeholder="Next free number"', '', 'mono') ?></div>
<p class="mx-note">Leave the number as it is to use the next free one.</p>
<?= r2_in('Received on', 'order_date', $d['today'], 'type="date" required') ?>
<?= r2_in('Expected arrival', 'estimated_eta', '', 'type="date"') ?>
<?= r2_sel('Package type', 'order_item_category', r2_opts($d['categories'], 'label', $def['category'])) ?>
<?= r2_sel('Packaging', 'order_package', r2_opts($d['packaging'], 'label', $def['packaging']), 'required') ?>
<?= r2_sel('Delivery time', 'order_deli_time', r2_opts($d['delitimes'], 'label', $def['delitime']), 'required') ?>
<?= r2_sel('Agency', 'agency', r2_opts($d['agencies'], 'label', $def['agency']), 'required') ?>
<?= r2_sel('Rider', 'driver_id', '<option value="0">No rider</option>' . implode('', array_map(fn($x) => '<option value="' . (int) $x->id . '">' . h(trim($x->fname . ' ' . $x->lname)) . '</option>', $d['drivers']))) ?>
</details>

<?= sl_mxSec('Tell the customer') ?>
<section class="mx-card mx-tgs">
<?php foreach ([['notify_whatsapp', 'whatsapp', 'WhatsApp', 'With the tracking number'], ['notify_email', 'mail', 'E-mail', 'With the package details']] as [$k, $ic, $l, $s]): ?>
<div class="mx-tg"><span class="mx-li"><i class="ic i-<?= $ic ?>" aria-hidden="true"></i></span><span class="mx-rm"><b><?= $l ?></b><small><?= $s ?></small></span><button type="button" class="mx-sw on" role="switch" aria-checked="true" aria-label="<?= $l ?>" data-input="#np-<?= $k ?>"></button><input type="hidden" name="<?= $k ?>" id="np-<?= $k ?>" value="1"></div>
<?php endforeach; ?>
</section>
<p class="mx-note">SMS follows your message settings.</p>

<?= sl_mxSec('Price') ?>
<section class="mx-card mx-form"><?= r2_in('Discount (%)', 'discount_value', '0', 'type="number" min="0" max="100" step="0.5" inputmode="decimal"', '', 'mono') ?></section>
<section class="mx-card mx-kv" aria-label="Estimate">
<?= sl_eKv('box', 'Weight on the scale', '<span data-r2="w">–</span>') ?>
<?= sl_eKv('layers', 'Weight by size', '<span data-r2="vw">–</span>') ?>
<?= sl_eKv('tag', 'Rate', h($cfg['sym'] . number_format($d['rate'], 2)) . ' per ' . h($unit)) ?>
<?= sl_eKv('ship', 'Freight', '<span data-r2="freight">–</span>') ?>
<div data-r2-row="disc" hidden><span><i class="ic ic-sm i-minus" aria-hidden="true"></i>Discount</span><b><span data-r2="disc"></span></b></div>
<?= sl_eKv('shield', 'Insurance, ' . ($insMode === 'fixed' ? 'fixed' : (float) $d['insurance'] . '% of declared value'), '<span data-r2="ins">–</span>') ?>
</section>
<p class="mx-note">The higher of the two weights is charged. The final price is confirmed when you save.</p>
</main>
<?= r2_foot('Total due', '–', 'Create package', 'data-r2="total"') ?>
</form>
