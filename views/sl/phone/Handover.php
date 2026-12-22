<?php
/**
 * Hand over one shipment, package or consolidation (courier_deliver_shipment.php, customer_package_deliver.php,
 * consolidate_deliver_shipment.php, consolidate_package_deliver_shipment.php). Same $d as the web page
 * (views/sl/data/ops_forms.php sl_handoverData): posts its field names to $d['action']. Client: dataJs/sl/phone/ops_forms.js,
 * which also asks for the pickup code (ajax/pickup_code/pickup_code_ajax.php) where the server requires one.
 */
require_once __DIR__ . '/_e.php';
require_once CDP_ROOT . '/helpers/pickup_code.php';
$slPhone['nav'] = 'staff'; $slPhone['tab'] = 'Menu';
$slPhone['scripts'][] = 'dataJs/sl/phone/ops_forms.js';
$s = $d['sum'];
if (sl_userIs('client')) { // some customer roles hold deliver_shipment: this form is for staff
    $slPhone['nav'] = 'customer'; $slPhone['tab'] = '';
    echo sl_eTop('Hand over', '', 'index.php'), '<main class="mx-body">', sl_phoneState('lock', 'This is for our staff', 'Staff record the hand-over when you collect your parcel. Bring your pickup code.', [['Back to home', 'index.php']]), '</main>';
    return;
}
if (!$d['inScope']) { // the save would be refused: say so instead of showing a form (and another office's customer)
    echo sl_eTop('Hand over', $s['track'], $d['back']), '<main class="mx-body">', sl_phoneState('lock', 'Another office has this one', $s['track'] . ' belongs to another office, so only they can hand it over.', [['Go back', $d['back']]]), '</main>';
    return;
}
$what = strtolower($s['label']);
$con = in_array($d['kind'], ['consol', 'consol_pkg'], true);
$verified = $d['gate'] && !empty(cdp_pickupCodeVerifiedFor($d['module'], [(int) $d['id']]));
$ico = ['Customer' => 'user', 'Phone' => 'phone', 'Recipient' => 'users', 'From' => 'pin', 'To' => 'pin', 'Weight' => 'box', 'Created' => 'calendar'];
$opts = '<option value="">Choose</option>';
foreach ($d['drivers'] as $dr) $opts .= '<option value="' . (int) $dr['id'] . '"' . ($dr['id'] === $d['driver'] ? ' selected' : '') . '>' . h($dr['label']) . '</option>';
?>
<?= sl_eTop('Hand over', $s['track'], $d['back'], [['icon' => $con ? 'layers' : 'box', 'label' => 'Open the ' . $what, 'href' => $s['view']]]) ?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-r1.css')) ?>">
<main class="mx-body">
<?php if ($d['handed']): ?><div class="mx-ban warn" role="status"><i class="ic ic-sm i-alert" aria-hidden="true"></i><span>Already marked <?= h(strtolower(sl_eSt($s['status']))) ?>. Saving again records a new hand-over.</span></div><?php endif; ?>
<section class="mx-card r1-cust"><span class="mx-li"><i class="ic i-<?= $d['module'] === 'sea' ? 'ship' : 'plane' ?>" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($d['owner']) ?></b><small><?= h($s['label'] . ' ' . $s['track']) ?></small></span><span class="sl-pill <?= h($s['pc']) ?>"><?= h(sl_eSt($s['status'])) ?></span></section>
<form class="e-form" id="ops-form" action="<?= h($d['action']) ?>" method="post" enctype="multipart/form-data" data-ok="<?= h($d['back']) ?>"<?php if ($d['gate']): ?> data-pickup-module="<?= h($d['module']) ?>" data-pickup-id="<?= (int) $d['id'] ?>"<?php endif; ?> novalidate>
<?php if ($d['idField']): ?><input type="hidden" name="<?= h($d['idField']) ?>" value="<?= (int) $d['id'] ?>"><?php endif; ?>
<?php if ($d['gate']): ?>
<section class="mx-card mx-list"><button type="button" class="mx-row" data-ops-code<?= $verified ? ' disabled' : '' ?> aria-haspopup="dialog"><span class="mx-li"><i class="ic i-key" aria-hidden="true"></i></span><span class="mx-rm"><b>Pickup code</b><small data-ops-codet><?= $verified ? 'Checked. The parcel can go.' : 'Needed before it can go' ?></small></span><span class="sl-pill <?= $verified ? 'delivered' : 'pending' ?>" data-ops-codep><?= $verified ? 'Checked' : 'Check it' ?></span></button></section>
<?php endif; ?>
<section class="mx-card mx-form">
<div class="mx-f" role="group" aria-label="How was it handed over?"><small>How was it handed over?</small><div class="mx-fseg e-fseg r1-kind"><label><input type="radio" name="handover_type" value="picked_up" checked>Customer collected it</label><label><input type="radio" name="handover_type" value="delivered">We took it to them</label></div></div>
<label class="mx-f"><small>Received by</small><input class="mx-in" name="person_receives" placeholder="Full name" required autocomplete="off" autocapitalize="words"></label>
<?php if (!$con && trim($d['owner']) !== ''): ?><button type="button" class="mx-lnk" data-ops-owner="<?= h($d['owner']) ?>" style="align-self:flex-start;border:0;background:none">Use <?= h($d['owner']) ?></button><?php endif; ?>
<?= sl_eSel('Handled by (rider or staff)', 'driver_id', $opts, true) ?>
<label class="mx-f"><small>Date</small><input class="mx-in" type="date" name="<?= h($d['dateField']) ?>" value="<?= h($d['today']) ?>" required></label>
</section>
<?php if (!$d['drivers']): ?><div class="mx-ban warn"><i class="ic ic-sm i-alert" aria-hidden="true"></i><span>No rider is set up yet, and the hand-over needs one. Add a rider first.</span></div><?php endif; ?>
<section class="mx-card mx-form">
<div class="mx-f"><div class="r1-hd"><small>Signature</small><button type="button" class="mx-lnk" data-sig-clear style="border:0;background:none" hidden>Clear</button></div><canvas class="r1-sig" data-sig aria-label="Signature: sign with a finger" role="img"></canvas><input type="hidden" name="sig-dataUrl" value="" disabled><p class="mx-note">Sign with a finger inside the box.</p></div>
<div class="mx-f r1-photo"><div class="r1-hd"><small>Photo at the hand-over</small><button type="button" class="mx-lnk" data-ph-clear style="border:0;background:none" hidden>Remove</button></div><img alt="Photo at the hand-over" data-ph-img hidden><input type="file" name="miarchivo" accept="image/*" hidden><div class="r1-two"><button type="button" class="mx-btn sec" data-ph-pick="camera"><i class="ic ic-sm i-image" aria-hidden="true"></i>Take a photo</button><button type="button" class="mx-btn sec" data-ph-pick="file">Choose one</button></div></div>
</section>
<?= sl_mxSec('Tell the customer') ?>
<section class="mx-card mx-tgs"><?php foreach ($d['notify'] as $n): ?><label class="mx-tg"><span class="mx-rm"><b><?= h($n[1]) ?></b></span><input type="checkbox" class="e-sw" name="<?= h($n[0]) ?>" value="1" aria-label="<?= h($n[1]) ?>"<?= $n[2] ? ' checked' : '' ?>></label><?php endforeach; ?></section>
<?php if ($con): ?><p class="mx-note">When the status changes, every customer with a parcel inside is told about their own parcels.</p><?php endif; ?>
<div class="mx-btns"><button type="submit" class="mx-btn go"><i class="ic ic-sm i-check" aria-hidden="true"></i>Confirm hand-over</button><a class="mx-btn sec" href="<?= h($d['back']) ?>">Cancel</a></div>
</form>
<?= sl_mxSec($con ? 'Packages inside · ' . count($d['items']) : 'Items') ?>
<?php if ($d['items']): ?>
<section class="mx-card mx-kv" data-r1-list><?php foreach ($d['items'] as $i => $it): ?><div<?= $i >= 10 ? ' hidden' : '' ?>><span><?= $con ? '' : (int) $it['q'] . ' × ' ?><?= h($it['t']) ?></span><b><?= h(sl_weight($it['w'], 2)) ?><?= $it['dims'] !== '' ? '<br><small class="v2-dim">' . h($it['dims']) . '</small>' : '' ?></b></div><?php endforeach; ?></section>
<?php if (count($d['items']) > 10): ?><div class="mx-btns"><button type="button" class="mx-btn sec" data-r1-more="10">Show more</button></div><?php endif; ?>
<?php else: ?><?= sl_mxEmpty('box', 'No items recorded') ?><?php endif; ?>
<?= sl_mxSec('Details') ?>
<section class="mx-card mx-kv"><?php foreach ($s['kv'] as [$k, $v]) echo sl_eKv($ico[$k] ?? 'file', $k, h($v)); ?></section>
</main>
<?php if ($d['gate']) include __DIR__ . '/_code_sheet.php'; ?>
