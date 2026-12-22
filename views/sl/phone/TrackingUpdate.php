<?php
/**
 * Add a tracking event to a sea package or a consolidation (customer_package_tracking.php,
 * consolidate_shipment_tracking.php, consolidate_package_shipment_tracking.php). Same $d as the web page
 * (views/sl/data/ops_forms.php sl_trackUpdateData): posts its field names to $d['action'].
 * Client: dataJs/sl/phone/ops_forms.js (also the pickup code sheet for Picked up / Delivered).
 */
require_once __DIR__ . '/_e.php';
require_once CDP_ROOT . '/helpers/pickup_code.php';
$slPhone['nav'] = 'staff'; $slPhone['tab'] = 'Menu';
$slPhone['scripts'][] = 'dataJs/sl/phone/ops_forms.js';
$s = $d['sum'];
if (!$d['inScope']) { // the save would be refused: say so instead of showing a form (and another office's customer)
    echo sl_eTop('Update tracking', $s['track'], $d['back']), '<main class="mx-body">', sl_phoneState('lock', 'Another office has this one', $s['track'] . ' belongs to another office, so only they can update it.', [['Go back', $d['back']]]), '</main>';
    return;
}
$con = $d['kind'] !== 'package';
$sea = $d['module'] === 'sea';
$ico = ['Customer' => 'user', 'Phone' => 'phone', 'Recipient' => 'users', 'From' => 'pin', 'To' => 'pin', 'Weight' => 'box', 'Created' => 'calendar'];
$ev = array_map(fn($e) => ['t' => $e['t'], 's' => implode(' · ', array_filter([$e['at'], $e['where'], $e['note']]))], array_reverse($d['events']));
$co = '<option value="">Choose a country</option>';
foreach ($d['countries'] as $c) $co .= '<option value="' . h($c->name) . '">' . h($c->name) . '</option>';
?>
<?= sl_eTop('Update tracking', $s['track'], $d['back'], [['icon' => $con ? 'layers' : 'box', 'label' => 'Open the ' . strtolower($s['label']), 'href' => $s['view']]]) ?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-r1.css')) ?>">
<main class="mx-body">
<section class="mx-card r1-cust"><span class="mx-li"><i class="ic i-<?= $sea ? 'ship' : 'plane' ?>" aria-hidden="true"></i></span><span class="mx-rm"><b class="mono"><?= h($s['track']) ?></b><small><?= h($s['label'] . ' · ' . $d['owner']) ?></small></span><span class="sl-pill <?= h($s['pc']) ?>"><?= h(sl_eSt($s['status'])) ?></span></section>
<form class="e-form" id="ops-form" action="<?= h($d['action']) ?>" method="post" data-ok="<?= h($d['back']) ?>"<?php if (!$con): ?> data-pickup-module="<?= h($d['module']) ?>" data-pickup-id="<?= (int) $d['id'] ?>"<?php endif; ?> novalidate>
<?php if ($d['idField']): ?><input type="hidden" name="<?= h($d['idField']) ?>" value="<?= (int) $d['id'] ?>"><?php endif; ?>
<section class="mx-card mx-form">
<?= sl_eSel('New status', 'status_courier', sl_eOpts($d['statuses'], 'mod_style', $d['statusId']), true) ?>
<label class="mx-f"><small>Where is it now?</small><input class="mx-in" name="address" placeholder="Place or address" required autocomplete="off" data-sl-address></label>
<?= sl_eSel('Country', 'country', $co, true, 'data-r1-keep="country"') ?>
<?= sl_eSel('Office', 'office', sl_eOpts($d['offices'], 'name_off', $d['office']), true) ?>
<label class="mx-f"><small>Date</small><input class="mx-in" type="date" name="t_date" value="<?= h($d['today']) ?>" required></label>
<?php if ($d['flight']): ?><div class="mx-two"><label class="mx-f"><small>Flight number</small><input class="mx-in mono" name="flight_no" autocomplete="off" autocapitalize="characters"></label><label class="mx-f"><small>AWB number</small><input class="mx-in mono" name="awb_no" autocomplete="off" inputmode="text"></label></div><?php endif; ?>
<label class="mx-f"><small>Note, shown on the tracking page</small><textarea class="mx-in" name="comments" maxlength="250"></textarea></label>
</section>
<?php if ($d['notify']): ?>
<section class="mx-card mx-tgs"><?php foreach ($d['notify'] as $n): ?><label class="mx-tg"><span class="mx-rm"><b><?= h($n[1]) ?></b></span><input type="checkbox" class="e-sw" name="<?= h($n[0]) ?>" value="1" aria-label="<?= h($n[1]) ?>"<?= $n[2] ? ' checked' : '' ?>></label><?php endforeach; ?></section>
<?php elseif ($con): ?><p class="mx-note">When the status changes, every customer with a parcel inside is told about their own parcels.</p><?php endif; ?>
<div class="mx-btns"><button type="submit" class="mx-btn go">Save the event</button><a class="mx-btn sec" href="<?= h($d['back']) ?>">Cancel</a></div>
</form>
<?= sl_mxSec('History · ' . count($d['events'])) ?>
<?php if ($ev): ?><section class="mx-card"><?= sl_eTimeline($ev, [], false, $sea, 100) ?></section><?php else: ?><?= sl_mxEmpty('route', 'No events yet', 'The first one you save shows here.') ?><?php endif; ?>
<?= sl_mxSec('Details') ?>
<section class="mx-card mx-kv"><?php foreach ($s['kv'] as [$k, $v]) echo sl_eKv($ico[$k] ?? 'file', $k, h($v)); ?></section>
</main>
<?php if (!$con) include __DIR__ . '/_code_sheet.php'; ?>
