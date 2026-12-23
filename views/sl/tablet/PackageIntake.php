<?php
/**
 * T-Intake: receive parcels on a tablet: what is expected, the parcel in hand and its checks beside each other.
 * $d = views/sl/data/intake.php sl_intakeData(). dataJs/sl/package_intake.js does the lookup and the save (package_ajax.php
 * op=create) with the data-ix-* hooks of the phone form; dataJs/sl/tablet/ops.js keeps the checks and holds a save back
 * until they are met, by the rules of the phone's second step (dataJs/sl/phone/intake_check.js).
 */
require_once CDP_ROOT . '/views/sl/phone/_e.php';
require_once CDP_ROOT . '/views/sl/data/wh_phone.php';
$slPhone['nav'] = 'staff';
array_push($slPhone['scripts'], 'dataJs/sl/package_intake.js', 'dataJs/sl/phone/scan_box.js', 'dataJs/sl/tablet/ops.js');
$df = $d['defaults'];
$pre = mb_substr(trim(is_string($_GET['tracking'] ?? null) ? $_GET['tracking'] : ''), 0, 80);
$opts = function (array $rows, $cur): string {
    $o = '';
    foreach ($rows as $r) $o .= '<option value="' . (int) $r->id . '"' . ((int) $r->id === (int) $cur ? ' selected' : '') . '>' . h(str_replace('_', ' ', (string) $r->label)) . '</option>';
    return $o;
};
$pa = null;
if (sl_wpMay('prealert_list.php')) {
    require_once CDP_ROOT . '/views/sl/data/prealerts.php';
    if (!in_array($_GET['filter'] ?? '', ['open', 'overdue', 'week', 'matched'], true)) $_GET['filter'] = 'open';
    $pa = sl_preAlertsData($user, new Core());
}
$bays = sl_wpBays();
$u = $d['rates']['weight'];
sl_phoneSheet('more', 'More actions', implode('', array_map('sl_phoneSheetRow', sl_phoneMayRows([
    ['icon' => 'inbox', 'label' => 'Pre-alerts', 'href' => sl_route('PreAlerts')],
    ['icon' => 'box', 'label' => 'Sea packages', 'href' => sl_route('SeaPackages')],
    ['icon' => 'print', 'label' => 'Print jobs', 'href' => 'print_jobs.php'],
]))));
$checks = ['who' => ['Customer', 'user'], 'weight' => ['Weight', 'gauge'], 'size' => ['Size', 'grid'], 'items' => ['Items', 'box'], 'shop' => ['Store', 'tag'], 'cond' => ['Condition', 'shield'], 'photo' => ['Photos', 'image']];
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/tablet/ops.css')) ?>">
<?= sl_tabletTop('Intake', sl_num($d['todayCount']) . ' received today' . ($pa ? ' · ' . sl_num($pa['openN']) . ' still expected' : ''), sl_tabletIcon('more', 'More actions', '', 'data-sheet="more" aria-haspopup="dialog"')) ?>
<main class="tc fit"><div class="sp3 op-ix">
<section class="pn tl" aria-label="<?= $pa ? 'Expected parcels' : 'Received today' ?>" data-tb-part="list">
<?php if ($pa): ?>
<div class="top"><form method="get" action="<?= h(sl_route('PackageIntake')) ?>" role="search" data-tb-swap><input type="hidden" name="filter" value="<?= h($pa['filter']) ?>"><label class="srch"><i class="ic i-search" aria-hidden="true"></i><input type="search" name="q" value="<?= h($pa['q']) ?>" aria-label="Search expected parcels" placeholder="Name, locker or number" autocomplete="off" enterkeyhint="search"></label></form>
<nav class="chips" aria-label="Show"><?php foreach (['open' => 'Expected', 'overdue' => 'Late', 'week' => 'This week', 'matched' => 'Received'] as $k => $l): $on = $k === $pa['filter']; ?><a<?= $on ? ' class="on" aria-current="true"' : '' ?> href="<?= h(sl_url(['filter' => $k, 'page' => null])) ?>" data-tb-swap><?= $l ?><?= $on ? '<em>' . sl_num($pa['count']) . '</em>' : '' ?></a><?php endforeach; ?></nav></div>
<div class="rows" data-tb-scroll="rows"><?php foreach ($pa['rows'] as $r): $on = $pre !== '' && strcasecmp($pre, (string) $r['trk']) === 0; $done = $r['edit']['state'] === 1; $ref = $done ? $r['edit']['refHref'] : ''; ?>
<a class="lr<?= $on ? ' on' : '' ?>"<?= $on ? ' aria-current="true"' : '' ?> href="<?= h($ref ?: sl_route('PackageIntake', ['tracking' => $r['trk'], 'filter' => $pa['filter'] === 'open' ? null : $pa['filter'], 'q' => $pa['q'] ?: null, 'page' => $pa['page'] > 1 ? $pa['page'] : null])) ?>"<?= $ref ? ' data-tb-pane' : '' ?>><span class="tx"><b><?= h($r['name']) ?></b><small class="mono"><?= h($r['trk']) ?></small></span><span class="rt"><span class="sl-pill <?= $done ? 'delivered' : ($r['lateBy'] ? 'overdue' : 'pending') ?>"><?= $done ? 'Received' : ($r['lateBy'] ? 'Late' : 'Expected') ?></span><?= h($r['eta']) ?></span></a>
<?php endforeach; ?><?php if (!$pa['rows']): ?><div class="none"><i class="ic i-inbox" aria-hidden="true"></i><b><?= $pa['q'] !== '' ? 'No match' : 'Nothing here' ?></b></div><?php endif; ?></div><?= sl_tabletPager($pa['count'], $pa['per'], $pa['page']) ?>
<?php else: ?><div class="ph in"><h2>Received today</h2></div><div class="rows"><?php foreach ($d['recent'] as $r): ?><a class="lr" href="<?= h(sl_route('PackageDetail', ['id' => $r['id']])) ?>" data-tb-pane><span class="tx"><b><?= h($r['name']) ?></b><small class="mono"><?= h($r['track']) ?></small></span><span class="rt"><?= h($r['w']) ?></span></a><?php endforeach; ?><?php if (!$d['recent']): ?><div class="none"><i class="ic i-box" aria-hidden="true"></i><b>Nothing received today yet</b></div><?php endif; ?></div><?php endif; ?>
</section>
<form id="ix-form" class="op-ct" action="ajax/sl/package_ajax.php" method="post" novalidate data-rates="<?= h(json_encode($d['rates'])) ?>">
<input type="hidden" name="op" value="create"><input type="hidden" name="code_prefix" value="<?= h($d['prefix']) ?>"><input type="hidden" name="prealert_id" value=""><input type="hidden" name="packages" value="[]"><input type="hidden" name="notes" value="">
<input type="hidden" name="order_service_options" value="<?= (int) $df['order_service_options'] ?>"><input type="hidden" name="order_item_category" value="27"><input type="hidden" name="notify_whatsapp" value="1">
<section class="pn scr" aria-label="Parcel in hand"><div class="op-in">
<div class="ix-find op-find"><button type="button" class="mx-ib tb-up" data-tb-list aria-label="Back to the list"><i class="ic i-left" aria-hidden="true"></i></button><i class="ic i-scan" aria-hidden="true"></i><input id="ix-track" name="tracking_purchase" aria-label="Carrier tracking number" placeholder="Scan or type a tracking number" autocomplete="off" autocapitalize="characters" spellcheck="false" enterkeyhint="search" value="<?= h($pre) ?>" data-ix-track><button type="button" class="tbtn pri" data-ix-lookup>Find</button></div>
<p class="op-say" aria-live="polite" hidden data-ix-loading>Looking for a pre-alert<?= $d['ai'] ? ' and reading the items' : '' ?>…</p>
<p class="op-say" hidden data-ix-msg></p>
<div hidden data-ix-match></div>
<button type="button" class="op-cam" data-e-scan="#ix-track" data-e-scan-go="[data-ix-lookup]"><span class="mx-vf" aria-hidden="true"><i></i><i></i><i></i><i></i><em></em></span><b>Scan the store barcode</b><small>Tap for the camera, or use a hand scanner</small></button>
<div class="op-det" hidden data-ix-details>
<div class="rowx"><b data-ix-conf style="flex:1;font-size:17px;font-weight:600">Check and edit</b><button type="button" class="tbtn" data-ix-new>Clear</button></div>
<div class="op-two2"><label class="fld"><span>Find the customer</span><span class="op-ff"><input data-ix-cq placeholder="Locker, name or phone" autocomplete="off" enterkeyhint="search"><button type="button" class="tbtn" data-ix-cfind>Find</button></span></label><label class="fld"><span>Customer</span><select name="sender_id" data-ix-cust required><option value="">Find a customer first</option></select></label></div>
<div class="op-tri"><label class="op-box"><span>Weight, <?= h($u) ?></span><input data-ix-w inputmode="decimal" placeholder="0.0" autocomplete="off"></label><label class="op-box"><span>Size L × W × H</span><input data-ix-dims placeholder="12 × 8 × 4" autocomplete="off"></label><?php if ($bays): ?><label class="op-box"><span>Shelf</span><select name="ic_bay"><option value="">Not yet</option><?php foreach ($bays as $b): ?><option><?= h($b) ?></option><?php endforeach; ?></select></label><?php else: ?><label class="op-box"><span>Paid in the store</span><input name="price_purchase" data-ix-price inputmode="decimal" placeholder="0.00"></label><?php endif; ?></div>
<div class="op-seg" role="radiogroup" aria-label="Condition"><?php foreach (['Good', 'Dented', 'Open', 'Wet'] as $i => $c): ?><label><input type="radio" name="ic_cond" value="<?= $c ?>"<?= $i ? '' : ' checked' ?>><?= $c ?></label><?php endforeach; ?></div>
<div class="op-pho" data-op-photos><label><i class="ic i-image" aria-hidden="true"></i><span>Add photos</span><input type="file" name="files[]" accept="image/jpeg,image/png,image/webp" multiple aria-label="Add photos of the parcel"></label></div>
<div class="fld"><span>What is inside: name, number, value</span><div class="op-its" data-ix-items></div><button type="button" class="tbtn" data-ix-add style="align-self:flex-start"><i class="ic ic-sm i-plus" aria-hidden="true"></i>Add item</button></div>
<label class="fld"><span>Note</span><textarea data-op-note rows="2" maxlength="400" placeholder="Tape cut on the side"></textarea></label>
<div class="op-two2"><label class="fld"><span>Store</span><input name="provider_purchase" data-ix-shop placeholder="Amazon, Shein, eBay" required></label><?php if ($bays): ?><label class="fld"><span>Paid in the store</span><input name="price_purchase" data-ix-price inputmode="decimal" placeholder="0.00"></label><?php endif; ?>
<label class="fld"><span>Customer address</span><select name="sender_address_id" data-ix-addr required><option value="">Find a customer first</option></select></label>
<label class="fld"><span>Expected on</span><input type="date" name="estimated_eta" data-ix-eta></label>
<?php if ($d['agencyLocked']): ?><input type="hidden" name="agency" value="<?= (int) $df['agency'] ?>"><?php else: ?><label class="fld"><span>Agency</span><select name="agency"><?= $opts($d['agencies'], $df['agency']) ?></select></label><?php endif; ?>
<label class="fld"><span>Warehouse</span><select name="origin_off"><?= $opts($d['offices'], $df['origin_off']) ?></select></label>
<label class="fld"><span>Packaging</span><select name="order_package"><?= $opts($d['packaging'], $df['order_package']) ?></select></label>
<label class="fld"><span>Delivery time</span><select name="order_deli_time"><?= $opts($d['delitimes'], $df['order_deli_time']) ?></select></label></div>
<div class="fld"><span>Carrier that brought it</span><?= cdp_carrierPicker('order_courier', $d['carriers'], $df['order_courier'], ['size' => 'sm', 'label' => 'Carrier that brought it', 'required' => true, 'class' => 'ix-carpick']) ?></div>
</div></div></section>
<section class="pn scr op-chk" aria-label="Checks"><div class="op-in op-fill">
<div class="op-wait"><div class="ph"><h2>Received today</h2><?= sl_wpMay('customer_packages_list.php') ? '<a class="lk" href="' . h(sl_route('SeaPackages')) . '">All</a>' : '' ?></div><?php foreach ($d['recent'] as $r): ?><a class="lr" href="<?= h(sl_route('PackageDetail', ['id' => $r['id']])) ?>" data-tb-pane><span class="op-ti g"><i class="ic i-check" aria-hidden="true"></i></span><span class="tx"><b><?= h($r['name']) ?></b><small><span class="mono"><?= h($r['track']) ?></span> · <?= h($r['w']) ?></small></span></a><?php endforeach; ?><?php if (!$d['recent']): ?><div class="none"><i class="ic i-box" aria-hidden="true"></i><b>Nothing received yet</b></div><?php endif; ?></div>
<div class="op-now"><div class="ph"><h2>Checks</h2><span class="sl-pill pending" data-op-left role="status"></span></div>
<?php foreach ($checks as $k => [$l, $ic]): ?><div class="op-cr" data-op-c="<?= $k ?>"><i class="op-cd"><i class="ic i-<?= $ic ?>" aria-hidden="true"></i></i><span class="tx"><b><?= $l ?></b><small></small></span></div><?php endforeach; ?>
<div data-op-same hidden><div class="ph"><h2>Same customer</h2></div><div></div></div></div>
<div class="op-go op-now"><div class="rowx op-est"><span>Estimated</span><b data-p="total"></b><?php if ($d['rates']['rate'] > 0): ?><span data-p="ghs"></span><?php endif; ?></div><span hidden data-ix-declared></span><small>The customer gets a WhatsApp and SMS</small><button type="submit" class="tbtn red wide"><?= $d['canLabel'] ? '<i class="ic i-print" aria-hidden="true"></i>Receive and print' : 'Receive' ?></button><?php if ($d['canLabel']): ?><button type="submit" class="tbtn wide" data-e-nolabel>No label</button><?php endif; ?></div>
</div></section>
</form>
</div></main>
<div class="sl-dialog op-dlg" id="ix-done" hidden><div class="pn op-in" role="dialog" aria-label="Parcel received">
<div class="rowx"><i class="op-okc" style="width:52px;height:52px"><i class="ic i-check" aria-hidden="true"></i></i><span class="tx"><b style="font-size:20px">Parcel received</b><small data-ix-donesub style="white-space:normal"></small></span><span class="sl-pill delivered" data-ix-doneprice></span></div>
<div class="op-seg" role="radiogroup" aria-label="Print"><?php if ($d['canLabel']): ?><button type="button" role="radio" aria-checked="true" class="on" data-ix-print="label">Label 4 × 6<span class="sl-chk" hidden></span></button><button type="button" role="radio" aria-checked="false" data-ix-print="small">Shelf label<span class="sl-chk" hidden></span></button><?php endif; ?><?php if ($d['canReceipt']): ?><button type="button" role="radio" aria-checked="<?= $d['canLabel'] ? 'false' : 'true' ?>" class="<?= $d['canLabel'] ? '' : 'on' ?>" data-ix-print="receipt">Receipt<span class="sl-chk" hidden></span></button><?php endif; ?></div>
<iframe title="Print preview" data-ix-preview hidden></iframe>
<div class="rowx" style="gap:10px"><a class="tbtn red" style="flex:1" target="_blank" rel="noopener" href="#" data-ix-printgo<?= $d['canLabel'] || $d['canReceipt'] ? '' : ' hidden' ?>><i class="ic i-print" aria-hidden="true"></i>Print</a><a class="tbtn" style="flex:1" href="#" data-ix-open>Open parcel</a><button type="button" class="tbtn" style="flex:1" data-ix-new>Next parcel</button></div>
</div></div>
<?php if ($pre !== ''): ?><script>document.addEventListener('DOMContentLoaded', function () { document.querySelector('[data-ix-lookup]').click(); });</script><?php endif; ?>
