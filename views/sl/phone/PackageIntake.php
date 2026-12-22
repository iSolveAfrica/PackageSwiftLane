<?php
/**
 * M-Intake: package intake on a phone. $d = views/sl/data/intake.php sl_intakeData().
 * Same form, field names and data-ix-* hooks as views/sl/pages/PackageIntake.php, so dataJs/sl/package_intake.js
 * does the lookup (ajax/sl/package_intake_ajax.php) and the save (ajax/sl/package_ajax.php op=create).
 * ?tracking=… (from the pre-alert list) fills the number and looks it up.
 */
require_once __DIR__ . '/_e.php';
$slPhone['tab'] = 'Scan';
$slPhone['scripts'][] = 'dataJs/sl/package_intake.js';
$slPhone['scripts'][] = 'dataJs/sl/phone/scan_box.js';
$slPhone['scripts'][] = 'dataJs/sl/phone/intake_check.js'; // M-IntakeCheck: weight, size and condition before saving
require_once CDP_ROOT . '/views/sl/data/wh_phone.php';
$df = $d['defaults'];
$pre = mb_substr(trim((string) ($_GET['tracking'] ?? '')), 0, 80);
$name = function (array $rows, $id): string { foreach ($rows as $r) if ((int) $r->id === (int) $id) return str_replace('_', ' ', (string) $r->label); return ''; };
$chips = array_filter(['Default: Sea', $name($d['offices'], $df['origin_off']), $name($d['packaging'], $df['order_package']), 'Notify on WhatsApp']);
$opts = function (array $rows, $cur): string {
    $o = '';
    foreach ($rows as $r) $o .= '<option value="' . (int) $r->id . '"' . ((int) $r->id === (int) $cur ? ' selected' : '') . '>' . h(str_replace('_', ' ', (string) $r->label)) . '</option>';
    return $o;
};
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-ph-ops.css')) ?>">
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-m-scan.css')) ?>">
<?= sl_eTopMe('Package intake') ?>
<main class="mx-body">
<form id="ix-form" class="mx-nsform" action="ajax/sl/package_ajax.php" method="post" novalidate data-rates="<?= h(json_encode($d['rates'])) ?>">
<input type="hidden" name="op" value="create"><input type="hidden" name="code_prefix" value="<?= h($d['prefix']) ?>"><input type="hidden" name="prealert_id" value=""><input type="hidden" name="packages" value="[]">
<input type="hidden" name="order_service_options" value="<?= (int) $df['order_service_options'] ?>"><input type="hidden" name="order_item_category" value="27"><input type="hidden" name="notify_whatsapp" value="1">
<button type="button" class="mx-scan" data-e-scan="#ix-track" data-e-scan-go="[data-ix-lookup]"><span class="mx-vf" aria-hidden="true"><i></i><i></i><i></i><i></i><em></em></span><b>Scan the store barcode</b><small>Or type the tracking number</small></button>
<div class="mx-chips"><?php foreach ($chips as $c): ?><span><?= h($c) ?></span><?php endforeach; ?></div>
<section class="mx-card mx-form">
<div class="mx-f"><small>Carrier that brought it</small>
<?= cdp_carrierPicker('order_courier', $d['carriers'], $df['order_courier'], ['size' => 'sm', 'label' => 'Carrier that brought it', 'required' => true, 'class' => 'ix-carpick']) ?></div>
<div class="ix-find e-find"><input id="ix-track" class="mx-in mono" name="tracking_purchase" aria-label="Carrier tracking number" placeholder="Tracking number" autocomplete="off" autocapitalize="characters" enterkeyhint="search" value="<?= h($pre) ?>" data-ix-track><button type="button" class="mx-btn sec" data-ix-lookup>Look up</button></div>
<p class="mx-note" aria-live="polite" hidden data-ix-loading>Looking for a pre-alert<?= $d['ai'] ? ' and reading the items' : '' ?>…</p>
<p class="mx-note" hidden data-ix-msg></p>
</section>
<section class="mx-card mx-form ix-match" hidden data-ix-match aria-live="polite"></section>
<section class="mx-card mx-form" hidden data-ix-details>
<p class="mx-note"><b data-ix-conf>Check and edit</b></p>
<label class="mx-fld"><span>Find customer by locker, name or phone</span><span class="mx-nsfind"><input data-ix-cq placeholder="Locker ID or name" autocomplete="off" enterkeyhint="search"><button type="button" class="mx-chipbtn" data-ix-cfind>Find</button></span></label>
<label class="mx-fld"><span>Matched to</span><select name="sender_id" data-ix-cust required><option value="">Look up or find a customer</option></select></label>
<label class="mx-fld"><span>Customer address</span><select name="sender_address_id" data-ix-addr required><option value="">Pick the customer first</option></select></label>
<label class="mx-fld"><span>Shipped from (store)</span><input name="provider_purchase" data-ix-shop placeholder="Amazon, Shein, eBay…" required></label>
<div class="mx-two"><label class="mx-fld"><span>Weight (<?= h($d['rates']['weight']) ?>)</span><input class="mono" data-ix-w inputmode="decimal" placeholder="0.0"></label><label class="mx-fld"><span>Purchase price</span><input class="mono" name="price_purchase" data-ix-price inputmode="decimal" placeholder="0.00"></label></div>
<label class="mx-fld"><span>Size L × W × H</span><input class="mono" data-ix-dims placeholder="12 × 8 × 4" inputmode="decimal"></label>
<?php if ($d['agencyLocked']): ?><input type="hidden" name="agency" value="<?= (int) $df['agency'] ?>"><?php else: ?><label class="mx-fld"><span>Agency</span><select name="agency"><?= $opts($d['agencies'], $df['agency']) ?></select></label><?php endif; ?>
<label class="mx-fld"><span>Warehouse</span><select name="origin_off"><?= $opts($d['offices'], $df['origin_off']) ?></select></label>
<label class="mx-fld"><span>Packaging</span><select name="order_package"><?= $opts($d['packaging'], $df['order_package']) ?></select></label>
<label class="mx-fld"><span>Delivery time</span><select name="order_deli_time"><?= $opts($d['delitimes'], $df['order_deli_time']) ?></select></label>
<label class="mx-fld"><span>Estimated arrival</span><input type="date" name="estimated_eta" data-ix-eta></label>
<span class="mx-fldl">Items in the package (name · qty · value)</span>
<div class="mx-ixitems" data-ix-items></div>
<button type="button" class="mx-btn sec" data-ix-add><i class="ic ic-sm i-plus" aria-hidden="true"></i>Add item</button>
<p class="mx-note">Declared value <b class="mono" data-ix-declared>0.00</b> · estimated <b data-p="total">—</b><?php if ($d['rates']['rate'] > 0): ?> (<span data-p="ghs">—</span>)<?php endif; ?></p>
<label class="mx-fld"><span>Notes</span><input name="notes" maxlength="500" placeholder="Box dented, opened by customs…"></label>
<div class="mx-btns"><button type="submit" class="mx-btn"><?= $d['canLabel'] ? 'Check and print label' : 'Check and receive' ?></button><?php if ($d['canLabel']): ?><button type="submit" class="mx-btn sec" data-e-nolabel>Check without label</button><?php endif; ?><button type="button" class="mx-btn sec" data-ix-new>Clear</button></div>
<p class="mx-note">The customer gets a WhatsApp and SMS that it arrived; the pickup code goes out when it is ready.</p>
</section>
<div class="v2-rest" data-ic hidden tabindex="-1" aria-label="Intake check">
<section class="mx-card mx-mts" data-ic-day hidden><div class="mx-mt"><div><span>Pre-alerts due today, received</span><b></b></div><span class="mx-trk"><i></i></span></div></section>
<?= sl_mxSec('Check before saving') ?>
<div class="v2-cols"><div class="v2-ba" data-ic-exp><small>Pre-alert</small><b>None</b><small>Entered by hand</small></div><div class="v2-ba" data-ic-got><small>On the scale</small><b></b><small></small></div></div>
<div class="mx-ban warn" data-ic-warn hidden role="status"><i class="ic ic-sm i-alert" aria-hidden="true"></i><span></span></div>
<section class="mx-card mx-form">
<div class="mx-two"><label class="mx-f"><small>Weight (<?= h($d['rates']['weight']) ?>)</small><input class="mx-in" data-ic-w inputmode="decimal" placeholder="0.0" autocomplete="off"></label><label class="mx-f"><small>Size L × W × H</small><input class="mx-in" data-ic-dims placeholder="12 × 8 × 4" autocomplete="off"></label></div>
<div class="mx-f"><small id="ic-c">Condition</small><div class="mx-fseg" role="radiogroup" aria-labelledby="ic-c"><?php foreach (['Good', 'Dented', 'Open', 'Wet'] as $i => $c): ?><label><input type="radio" name="ic_cond" value="<?= $c ?>"<?= $i ? '' : ' checked' ?>><?= $c ?></label><?php endforeach; ?></div></div>
<?php $bays = sl_wpBays(); if ($bays): $o = '<option value="">Not shelved yet</option>'; foreach ($bays as $b) $o .= '<option>' . h($b) . '</option>'; ?><?= sl_eSel('Where', 'ic_bay', $o) ?><?php endif; ?>
<label class="mx-f"><small>Note</small><textarea class="mx-in area" data-ic-note rows="2" maxlength="400" placeholder="Tape cut on the side…" style="width:100%;font-size:16px;padding:12px 14px"></textarea></label>
</section>
<label class="v2-shot"><i class="ic ic-lg i-image" aria-hidden="true"></i><small data-ic-pht>Add photos</small><input type="file" name="files[]" accept="image/jpeg,image/png,image/webp" multiple aria-label="Add photos of the parcel"></label>
<div class="mx-btns"><button type="button" class="mx-btn" data-ic-save="label"><?= $d['canLabel'] ? 'Save and print the label' : 'Save the parcel' ?></button><?php if ($d['canLabel']): ?><button type="button" class="mx-btn sec" data-ic-save="next">Save and take the next one</button><?php endif; ?><button type="button" class="mx-btn sec" data-ic-back>Back to the details</button></div>
<p class="mx-note">Saving sends the customer a WhatsApp and SMS that the parcel arrived.</p>
<div data-ic-same hidden><?= sl_mxSec('Same customer') ?><section class="mx-card mx-list"></section></div>
</div>
</form>
<?= sl_mxSec('Added today (' . (int) $d['todayCount'] . ')', 'All', sl_route('SeaPackages')) ?>
<?php if ($d['recent']): ?>
<section class="mx-card mx-list">
<?php foreach ($d['recent'] as $r): ?><a class="mx-row" href="<?= h(sl_route('PackageDetail', ['id' => $r['id']])) ?>"><span class="mx-li"><i class="ic i-check" aria-hidden="true"></i></span><span class="mx-rm"><b class="mono"><?= h($r['track']) ?></b><small><?= h($r['name'] . ' · ' . $r['w']) ?></small></span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></a><?php endforeach; ?>
</section>
<?php else: ?><?= sl_phoneState('box', 'Nothing received today yet', 'Scan the first parcel above.') ?><?php endif; ?>
<?= sl_mxSec('Check what arrived') ?>
<section class="mx-card mx-list"><?= sl_eGo('box', 'Still expected', 'Open pre-alerts', sl_route('PreAlerts')) ?><?php if ($d['canLabel']): ?><?= sl_eGo('print', 'Print jobs', 'Labels not printed yet', 'print_jobs.php') ?><?php endif; ?></section>
</main>
<div class="sl-dialog mx-ixdone" id="ix-done" hidden>
<div class="mx-card mx-form" role="dialog" aria-label="Package added">
<b style="font-size:18px">Package added</b><p class="mx-note" data-ix-donesub></p><span class="sl-pill delivered" data-ix-doneprice></span>
<div class="mx-chips" role="radiogroup" aria-label="Print">
<?php if ($d['canLabel']): ?><button type="button" role="radio" aria-checked="true" class="on" data-ix-print="label">Label 4 × 6<span class="sl-chk on" hidden></span></button><button type="button" role="radio" aria-checked="false" data-ix-print="small">Shelf label<span class="sl-chk" hidden></span></button><?php endif; ?>
<?php if ($d['canReceipt']): ?><button type="button" role="radio" aria-checked="<?= $d['canLabel'] ? 'false' : 'true' ?>" class="<?= $d['canLabel'] ? '' : 'on' ?>" data-ix-print="receipt">Receipt<span class="sl-chk" hidden></span></button><?php endif; ?>
</div>
<iframe title="Print preview" data-ix-preview hidden></iframe>
<div class="mx-btns"><a class="mx-btn or" target="_blank" rel="noopener" href="#" data-ix-printgo><i class="ic ic-sm i-print" aria-hidden="true"></i>Print</a><a class="mx-btn sec" href="#" data-ix-open>Open package</a><button type="button" class="mx-btn sec" data-ix-new>Receive the next one</button></div>
</div>
</div>
<?php if ($pre !== ''): ?><script>document.addEventListener('DOMContentLoaded', function () { var b = document.querySelector('[data-ix-lookup]'); if (b) b.click(); });</script><?php endif; ?>
<script>
// "Receive without label": once the package is saved, go straight to the next one.
(function () {
  var skip = false, done = document.getElementById('ix-done'), form = document.getElementById('ix-form');
  form.addEventListener('click', function (e) { var b = e.target.closest('[type=submit]'); if (b) skip = b.hasAttribute('data-e-nolabel'); });
  new MutationObserver(function () { if (!done.hidden && skip) { skip = false; SL.toast('Package added'); done.querySelector('[data-ix-new]').click(); } }).observe(done, { attributes: true, attributeFilter: ['hidden'] });
})();
</script>
