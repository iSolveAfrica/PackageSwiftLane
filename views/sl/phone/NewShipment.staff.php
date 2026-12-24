<?php
/**
 * M-NewShip (staff): new air shipment on a phone. $d = views/sl/data/shipments.php sl_newShipmentData().
 * Same form, field names and data-ns-* hooks as views/sl/pages/NewShipment.php, so dataJs/sl/new_shipment.js
 * drives it and it posts to the same endpoint ($d['endpoint']). After saving, the phone opens the shipment
 * (the label pop-up of the web page is left out; Label is one tap on the shipment screen).
 */
require_once __DIR__ . '/_e.php';
$slPhone['tab'] = 'Queue'; $slPhone['nav'] = 'staff';
require_once __DIR__ . '/_r2.php';
$slPhone['scripts'][] = 'dataJs/sl/new_shipment.js';
$df = array_merge($d['defaults'], array_intersect_key($d['prefs'], $d['defaults']));
$pa = $d['prealert'];
$unit = $d['rates']['weight'];
$opts = function (array $rows, string $labelKey, $cur, string $empty = ''): string {
    $o = $empty !== '' ? '<option value="">' . h($empty) . '</option>' : '';
    foreach ($rows as $r) {
        $id = (int) (is_array($r) ? $r['id'] : $r->id);
        $lab = is_array($r) ? $r[$labelKey] : ($r->$labelKey ?? '');
        $o .= '<option value="' . $id . '"' . ($id === (int) $cur ? ' selected' : '') . '>' . h(str_replace('_', ' ', (string) $lab)) . '</option>';
    }
    return $o;
};
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-ph-ops.css')) ?>">
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-r2.css')) ?>">
<?= sl_eTop('New shipment', '', sl_route('AirShipments')) ?>
<main class="mx-body">
<?php include __DIR__ . '/_discard.php'; ?>
<form id="ns-form" class="mx-nsform" action="<?= h($d['endpoint']) ?>" method="post" enctype="multipart/form-data" novalidate
  data-client="0" data-prefix="<?= h($d['prefix']) ?>" data-rates="<?= h(json_encode($d['rates'])) ?>" data-detail="<?= h(sl_route('ShipmentDetail')) ?>" data-new="<?= h(sl_self()) ?>" data-labels="<?= h(sl_route('LabelStudio')) ?>">
<input type="hidden" name="quick_load_v2" value="1">
<input type="hidden" name="code_prefix" value="<?= h($d['prefix']) ?>"><input type="hidden" name="order_no" value="<?= h($d['nextNo']) ?>">
<input type="hidden" name="tariff_mode" value="1">
<div class="mx-prog" style="background:var(--active)" aria-hidden="true"><i data-e-prog style="width:33%"></i></div>
<nav class="mx-seg" aria-label="Steps" data-e-steps><a class="on" href="#ns-s1">1 Customer</a><a href="#ns-s2">2 Package</a><a href="#ns-s3">3 Notify</a></nav>

<div class="mx-sec" id="ns-s1"><h2>Customer</h2></div>
<section class="mx-card mx-form">
<div class="mx-nsgrp" data-ns-search>
<label class="mx-fld"><span>Find the sender</span><span class="mx-nsfind"><input type="search" aria-label="Locker ID, name, phone or email" data-ns-find placeholder="Name, locker ID or phone" value="<?= h($pa['locker'] ?? '') ?>" autocomplete="off" enterkeyhint="search"><button type="button" class="mx-chipbtn" data-ns-findbtn>Search</button></span></label>
<div class="ns-results" data-ns-results hidden></div>
</div>
<div class="mx-nsgrp" data-ns-sender-fields hidden>
<div class="ns-selected" data-ns-sender-summary></div>
<label class="mx-fld"><span>Sender address</span><select name="sender_address_id" data-ns-saddr required><option value="">Pick the sender first</option></select></label>
<button type="button" class="mx-chipbtn" data-ns-change-sender>Change customer</button>
<select name="sender_id" data-ns-sender required hidden><?php if ($pa): ?><option value="<?= (int) $pa['customer_id'] ?>" selected><?= h($pa['customer']) ?></option><?php else: ?><option value="">Search above to pick a customer</option><?php endif; ?></select>
</div>
<div class="mx-nsgrp" data-ns-recipient-panel hidden>
<input type="hidden" name="recipient_type" value="recipient" data-ns-rtype>
<div class="mx-nsgrp" data-ns-rec-search><span class="mx-fldl">Recipient</span><div class="ns-results" data-ns-rec-results hidden></div><p class="mx-note" data-ns-rec-empty hidden>No recipients saved for this customer yet.</p></div>
<div class="mx-nsgrp" data-ns-recipient-fields hidden>
<div class="ns-selected" data-ns-recipient-summary></div>
<label class="mx-fld"><span>Delivery address</span><select name="recipient_address_id" data-ns-raddr required><option value="">Pick the recipient first</option></select></label>
<button type="button" class="mx-chipbtn" data-ns-change-recip>Change recipient</button>
<select name="recipient_id" data-ns-recip required hidden><option value="">Pick the sender first</option></select>
</div>
</div>
<input type="hidden" name="prealert_id" value="<?= (int) ($pa['id'] ?? 0) ?>">
<p class="mx-note" data-ns-prealert-note hidden></p>
<div class="ns-selected" data-ns-pa hidden></div>
<?php if (sl_moduleEnabled('sea') && $user->cdp_hasPermission('add_package')): ?><div class="mx-f"><small>Mode</small><div class="mx-fseg e-fseg"><a class="on" href="<?= h(sl_route('NewShipment')) ?>" aria-current="page">Air</a><a href="<?= h(sl_route('NewPackage')) ?>">Sea</a></div></div><?php endif; ?>
<div class="mx-two"><?= sl_eSel('From', 'origin_off', $opts($d['offices'], 'label', $df['origin_off'])) ?><?= sl_eSel('Service', 'order_service_options', $opts($d['services'], 'label', $df['order_service_options'])) ?></div>
<label class="mx-fld"><span>Number country</span><select name="number_country" data-ns-country><option value="">Default</option><?php foreach ($d['numberCountries'] as $country): ?><option value="<?= h($country->iso2) ?>"><?= h($country->name) ?></option><?php endforeach; ?></select></label>
<button type="button" hidden data-ns-number-change aria-expanded="false"></button><span data-ns-country-tag hidden></span><div class="ns-number-edit" hidden></div>
</section>

<div class="mx-sec" id="ns-s2"><h2>Package</h2></div>
<section class="mx-card mx-form">
<input type="hidden" name="order_item_category" value="<?= (int) $df['order_item_category'] ?>">
<input type="hidden" name="agency" value="<?= (int) $df['agency'] ?>"><input type="hidden" name="order_package" value="<?= (int) $df['order_package'] ?>"><input type="hidden" name="order_payment_method" value="<?= (int) $df['order_payment_method'] ?>"><input type="hidden" name="order_deli_time" value="<?= (int) $df['order_deli_time'] ?>"><input type="hidden" name="order_date" value="<?= h($d['today']) ?>"><input type="hidden" name="estimated_eta" value="">
<input type="hidden" name="driver_id" value="0">
<div class="mx-f"><small>Carrier</small>
<?= cdp_carrierPicker('order_courier', $d['couriers'], $pa['courier_id'] ?? $df['order_courier'], ['size' => 'sm', 'label' => 'Carrier']) ?></div>
<div class="mx-fld"><span id="ns-track-label">Tracking from store</span>
<div class="ns-chips mx-nschips" data-ns-track-box role="group" aria-labelledby="ns-track-label"><span class="ns-chip-list" data-ns-track-chips role="list" aria-live="polite"></span><input class="ns-chip-input mono" data-ns-track-input placeholder="Scan or type, then Enter" autocomplete="off" autocapitalize="characters" enterkeyhint="enter" aria-label="Add a tracking number"></div>
<textarea name="tracking_number" data-ns-track-value hidden><?= h($pa['tracking'] ?? '') ?></textarea></div>
<?= cdp_dgPicker() ?>

</section>

<div class="mx-sec" id="ns-items"><h2>Items in the parcel</h2></div>
<section class="mx-card mx-form ns-itemcard">
<div class="mx-nsitems"><table><tbody data-ns-items>
<tr data-ns-item><td class="mx-nsdesc"><label class="mx-fld"><span>Description</span><input data-k="description" placeholder="What is inside" value="<?= h($pa['desc'] ?? '') ?>"></label></td><td><label class="mx-fld"><span>Pieces</span><input class="mono" data-k="qty" value="1" inputmode="numeric"></label></td><td><label class="mx-fld"><span>Weight (<?= h($unit) ?>)</span><input class="mono" data-k="weight" inputmode="decimal" placeholder="0.0"></label></td><td><label class="mx-fld"><span>Declared value</span><input class="mono" data-k="declared_value" inputmode="decimal" placeholder="0.00" value="<?= $pa && $pa['price'] > 0 ? h(number_format($pa['price'], 2, '.', '')) : '' ?>"></label></td><td><label class="mx-fld"><span>Custom price</span><input class="mono" data-k="custom_price" inputmode="decimal" placeholder="—" title="Price this item by a fixed amount instead of by weight"></label></td><td class="mx-nsrm"><button type="button" class="mx-chipbtn" data-ns-rm aria-label="Remove item"><i class="ic ic-sm i-trash" aria-hidden="true"></i></button></td></tr>
</tbody></table></div>
<button type="button" class="mx-btn sec" data-ns-add><i class="ic ic-sm i-plus" aria-hidden="true"></i>Add item</button>
<input type="hidden" name="packages" value="[]" data-ns-packages>
<label class="mx-fld"><span>Original total weight (<?= h($unit) ?>)</span><input class="mono" name="package_total_weight" inputmode="decimal" placeholder="Auto from items" data-ns-calc></label>
<p class="mx-note" data-ns-wsum>0 <?= h($unit) ?> · 0 pieces</p>
</section>

<div class="mx-sec"><h2>Photos and notes</h2></div>
<section class="mx-card mx-list">
<?= r2_file('ns-cam', 'image', 'Take a photo', 'Each box, before it is sealed', 'filesMultiple[]', 'accept="image/*" capture="environment" data-ns-files') ?>
<?= r2_file('ns-docs', 'upload', 'Add files', 'Photos or a PDF invoice', 'filesMultiple[]', 'multiple accept="image/*,application/pdf" data-ns-files') ?>
</section>
<section class="mx-card mx-form">
<input type="file" name="filesVideo[]" accept="video/*" hidden data-ns-files><span data-ns-fname hidden></span>
<label class="mx-fld"><span>Notes</span><textarea name="courier_notes" placeholder="Condition of the box, anything the next person should know"></textarea></label>
</section>

<div class="mx-sec" id="ns-s3"><h2>Notify the customer</h2><?php if ($user->cdp_hasPermission('view_tools')): ?><a href="<?= h(sl_route('NotificationCenter')) ?>">Settings</a><?php endif; ?></div>
<section class="mx-card mx-tgs">
<?php if ($d['notify']['whatsapp']): ?><label class="mx-tg nt-ch"><span class="mx-rm"><b>WhatsApp</b><small>To the sender, when the shipment is created</small></span><input type="checkbox" class="e-sw" name="notify_whatsapp_sender" value="1"<?= ($d['prefs']['notify_whatsapp_sender'] ?? 1) ? ' checked' : '' ?> data-ns-chip></label><?php else: ?><input type="checkbox" name="notify_whatsapp_sender" value="1" hidden><?php endif; ?>
<label class="mx-tg nt-ch"><span class="mx-rm"><b>SMS to the recipient</b><small>SMS and email to the sender are always sent</small></span><input type="checkbox" class="e-sw" name="notify_sms_receiver" value="1"<?= !empty($d['prefs']['notify_sms_receiver']) ? ' checked' : '' ?> data-ns-chip></label>
</section>
<section class="mx-card mx-form">
<?= sl_eSel('Status', 'status_courier', $opts($d['statuses'], 'mod_style', $df['status_courier'])) ?>
<button type="button" class="mx-btn sec" data-ns-savedef>Save as my defaults</button><button type="button" hidden data-ns-edit></button>
<p class="mx-note" style="display:none" data-ns-saved>Saved as your defaults for the next shipment.</p>
</section>
<section class="mx-card mx-kv">
<div><span><i class="ic ic-sm i-tag" aria-hidden="true"></i>Price per <?= h($unit) ?></span><b><input class="mx-nsnum mono" name="price_lb" value="<?= h(number_format($d['rates']['price_lb'], 2, '.', '')) ?>" inputmode="decimal" aria-label="Price per weight unit" data-ns-calc readonly><button type="button" class="mx-chipbtn" data-ns-edit-rate aria-label="Edit price per weight unit"><i class="ic ic-sm i-edit" aria-hidden="true"></i></button></b></div>
<div><span><i class="ic ic-sm i-box" aria-hidden="true"></i>Chargeable weight</span><b data-q="w">0</b></div>
<div><span><i class="ic ic-sm i-plane" aria-hidden="true"></i>Freight</span><b data-q="freight">—</b></div>
<div><span><i class="ic ic-sm i-file" aria-hidden="true"></i>Declared value</span><b data-q="decl">—</b></div>
<div><span><i class="ic ic-sm i-shield" aria-hidden="true"></i>Insured value · <?= $d['rates']['insurance_mode'] === 'fixed' ? h(sl_money($d['rates']['insurance_fixed'])) . ' fixed' : h($d['rates']['insurance']) . '%' ?></span><b><input class="mx-nsnum mono" name="insured_value" value="0" inputmode="decimal" aria-label="Insured value" data-ns-calc> <span data-q="ins">—</span></b></div>
<div><span><i class="ic ic-sm i-refresh" aria-hidden="true"></i>Re-shipping fee</span><b><input class="mx-nsnum mono" name="reexpedicion_value" value="0" inputmode="decimal" aria-label="Re-shipping fee" data-ns-calc></b></div>
<div><span><i class="ic ic-sm i-minus" aria-hidden="true"></i>Discount</span><b><span class="mx-nsdt" data-ns-dtype><button type="button" class="mx-chipbtn on" data-v="amount" aria-label="Discount as an amount">$</button><button type="button" class="mx-chipbtn" data-v="percent" aria-label="Discount as a percentage">%</button></span><input class="mx-nsnum mono" name="discount_value" value="0" inputmode="decimal" aria-label="Discount" data-ns-calc></b></div>
<input type="hidden" name="discount_type" value="amount">
<input type="hidden" name="tax_value" value="0"><input type="hidden" name="insurance_value" value="<?= h($d['rates']['insurance']) ?>"><input type="hidden" name="tariffs_value" value="0"><input type="hidden" name="declared_value_tax" value="0"><input type="hidden" name="distance_miles" value="0">
<div><span><i class="ic ic-sm i-dollar" aria-hidden="true"></i>Estimated charge</span><b data-q="total">—</b></div>
<?php if ($d['rates']['rate'] > 0): ?><div><span><i class="ic ic-sm i-dollar" aria-hidden="true"></i>In cedis (rate <?= h(number_format($d['rates']['rate'], 2)) ?>)</span><b data-q="ghs">—</b></div><?php endif; ?>
</section>
<p class="mx-note" data-q="note">Final price is confirmed on save.</p>
<div class="mx-btns"><button type="submit" class="mx-btn">Create shipment</button><button type="submit" class="mx-btn sec" data-ns-next>Save and add next</button></div>
</form>
<?php if ($user->cdp_hasPermission('add_multiple_shipments')): ?>
<?= sl_mxSec('More than one?') ?>
<section class="mx-card mx-list"><?= sl_eGo('layers', 'Add many at once', 'One sender, several parcels', 'courier_add_multiple.php') ?></section>
<?php endif; ?>
</main>
<script>
// Steps: the section on screen lights its step and moves the bar.
(function () {
  var links = document.querySelectorAll('[data-e-steps] a'), bar = document.querySelector('[data-e-prog]'), body = document.querySelector('.mx-body');
  if (!body || !links.length) return;
  function set(n) { links.forEach(function (l, i) { l.classList.toggle('on', i === n); }); bar.style.width = [33, 66, 100][n] + '%'; }
  links.forEach(function (l, i) { l.addEventListener('click', function (e) { e.preventDefault(); set(i); document.getElementById(l.getAttribute('href').slice(1)).scrollIntoView({ block: 'start', behavior: 'smooth' }); }); });
  document.querySelector('#ns-form').addEventListener('focusin', function (e) { var n = 0; links.forEach(function (l, i) { var s = document.getElementById(l.getAttribute('href').slice(1)); if (s.compareDocumentPosition(e.target) & 4) n = i; }); set(n); });
})();
</script>
<script>
document.addEventListener('change', function (e) { // names of the chosen files, under the row
  var i = e.target, t = i.matches && i.matches('input[data-ops-file]') && document.querySelector(i.getAttribute('data-ops-file')); if (!t) return;
  t.textContent = i.files.length ? Array.prototype.map.call(i.files, function (f) { return f.name; }).join(', ') : t.getAttribute('data-empty');
});
</script>
