<?php
/**
 * Phone screen of a customer door delivery for its rider. Two screens of one address:
 *   delivery_job.php?id=N             the stop (design: M-RJob)
 *   delivery_job.php?id=N&step=proof  the handover (design: M-RProof)
 * Same $d as views/sl/pages/DeliveryJob.php (dl_jobData) and the same form: fields op, id, code, receiver, photo,
 * fee_collected to ajax/sl/delivery_ajax.php, stepped by assets/swiftlane/pwa/handover.js (data-pwa-* hooks).
 * Left out: masked calls, signature pad, cash change calculator, customer rating; none exist in the system.
 */
require_once CDP_ROOT . '/helpers/sl_mx.php';
require_once CDP_ROOT . '/views/sl/data/rider_ops.php';
$slPhone['cls'] = 'rs-r';
$slPhone['tab'] = 'Jobs';
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/route-map.css')) ?>">
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-rider-flow.css')) ?>">
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-rider-v2.css')) ?>">
<?php
$r = $d['request'] ?? null;
if (empty($d['ready']) || !$r) {
    echo sl_phoneTop('Delivery', '', ['back' => sl_route('RiderQueue')]);
    echo '<main class="mx-body" id="sl-main" tabindex="-1">' . sl_mxEmpty('box', 'This delivery is not yours', 'It is not assigned to you, or it is no longer available.', 'Back to my jobs', sl_route('RiderQueue')) . '</main>';
    return;
}
$slPhone['scripts'][] = 'dataJs/sl/rider_map.js';
$slPhone['scripts'][] = 'assets/swiftlane/route-map.js';
$slPhone['scripts'][] = 'dataJs/sl/rider_stop_map.js';
$slPhone['scripts'][] = 'assets/swiftlane/pwa/handover.js';
$slPhone['scripts'][] = 'dataJs/sl/rider_position.js';
$id = (int) $r->id;
$plan = $d['rpStop'] ?? null;
$parcelCount = count(json_decode((string) $r->parcel_json, true) ?: []);
$origin = json_decode((string) $r->origin_json, true) ?: [];
$items = sl_tableExists('cdb_delivery_items') ? sl_rows('SELECT module, order_id, tracking FROM cdb_delivery_items WHERE request_id = :i', [':i' => $id]) : [];
$facts = [];
foreach ($d['rpParcels'] ?? [] as $p) if (!empty($p['tracking'])) $facts[(string) $p['tracking']] = $p;
$unit = ro_unit();
$kg = fn($v) => rtrim(rtrim(number_format((float) $v * (stripos($unit, 'lb') === 0 ? 2.20462262 : 1), 1), '0'), '.') . ' ' . $unit;
$fee = ro_cents((int) $r->amount_cents, (string) $r->currency);
$share = ro_cents((int) $r->rider_cents, (string) $r->currency);
$first = explode(' ', trim((string) $r->contact_name))[0];
$navUrl = 'https://www.google.com/maps/dir/?' . http_build_query(['api' => 1, 'destination' => $r->lat . ',' . $r->lng, 'destination_place_id' => $r->place_id, 'travelmode' => 'driving']);
$tel = ro_tel((string) $r->contact_phone);
$wa = sl_riderMessageLink((string) $r->contact_phone);
$stateTxt = ['assigned' => 'Not started', 'onroute' => 'On the way', 'failed' => 'With dispatch', 'delivered' => 'Delivered', 'cancelled' => 'Cancelled'][$r->state] ?? ucfirst((string) $r->state);
$jobUrl = sl_route('DeliveryJob', ['id' => $id]);
$proofUrl = sl_route('DeliveryJob', ['id' => $id, 'step' => 'proof']);
$back = $plan ? sl_route('RiderMap') . '#rr-stop-' . (int) $plan->id : sl_route('RiderQueue');
$eta = $plan && $plan->eta && $r->state === 'onroute' ? date('H:i', strtotime($plan->eta)) : '';
$window = $plan && ($plan->window_start || $plan->window_end) ? trim(substr((string) $plan->window_start, 0, 5) . '–' . substr((string) $plan->window_end, 0, 5), '–') : '';
$ch = '<i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i>';

/* ---------- accounts has not cleared one of the parcels: the server refuses the handover until then ---------- */
$held = '';
if (in_array($r->state, ['assigned', 'onroute'], true)) {
    require_once CDP_ROOT . '/helpers/finance_switch.php';
    foreach ($items as $it) if ($it->module === 'air' && !cdp_fsIsCleared((int) sl_scalar('SELECT fs_cleared_for_delivery FROM cdb_add_order WHERE order_id = :i', [':i' => $it->order_id], 0))) {
        $held = '<a class="mx-ban bad" href="rider_hold.php?id=d' . $id . '"><i class="ic ic-sm i-lock" aria-hidden="true"></i><span>Accounts has a hold on ' . h((string) $it->tracking) . '. Do not hand it over yet. See the hold</span></a>';
        break;
    }
}

$sync = $plan ? '<script>
/* Planned route: after deliver or fail, sync the route stop, as on the web page. */
document.addEventListener("sl:done",function(e){var f=e.target,op=f&&f.querySelector&&f.querySelector("input[name=op]");if(!e.detail||e.detail.success!==true||!op||["deliver","fail"].indexOf(op.value)<0)return;if(window.SL&&SL.post)SL.post("ajax/sl/rider_route_ajax.php",{op:"sync",request_id:' . $id . '}).catch(function(){});});
</script>' : '';

/* ---------- M-RProof: the handover ---------- */
if ($r->state === 'onroute' && (string) ($_GET['step'] ?? '') === 'proof'):
    echo sl_phoneTop('Proof of delivery', 'Delivery #' . $id . ' · ' . $r->contact_name, ['back' => $jobUrl], sl_phoneIcon('message', 'Messages', sl_route('RiderChat')));
?>
<main class="mx-body" id="sl-main" tabindex="-1">
<?= $held ?>
<form class="ro-form" data-pwa-handover data-parcel-count="<?= $parcelCount ?>" data-sl-form data-sl-redirect method="post" action="ajax/sl/delivery_ajax.php" enctype="multipart/form-data"><input type="hidden" name="op" value="deliver"><input type="hidden" name="id" value="<?= $id ?>">
<ol class="rb-steps ro-s3" aria-label="Handover steps" data-pwa-steps hidden><li aria-current="step"><i>1</i><span>Code</span></li><li><i>2</i><span>Photo</span></li><li><i>3</i><span>Confirm</span></li></ol>
<fieldset data-pwa-step="0"><legend class="rr-sr">Customer pickup code</legend><section class="mx-card mx-codew rb-codew"><small>Customer pickup code<?= $parcelCount > 1 ? 's' : '' ?></small><input class="ro-in <?= $parcelCount === 1 ? 'ro-pin' : '' ?>" name="code" aria-label="Pickup code" required <?= $parcelCount === 1 ? 'inputmode="numeric" maxlength="6" pattern="[0-9]{6}"' : 'maxlength="350" pattern="[0-9]{6}( *, *[0-9]{6})*"' ?> autocomplete="off" placeholder="<?= $parcelCount === 1 ? '······' : '······, ······' ?>"></section><p class="mx-note">Ask for the code on <?= h($first) ?>’s phone.<?= $parcelCount > 1 ? ' If the parcels have different codes, put a comma between them.' : '' ?> It is checked when you complete the delivery. If it does not match, do not hand over the parcel.</p><button type="button" class="mx-btn" data-pwa-next hidden>Continue to the photo</button></fieldset>
<fieldset data-pwa-step="1"><legend class="rr-sr">Photo proof</legend><div class="mx-sec"><h2>Photo proof</h2></div><label class="ro-photo"><i class="ic i-image" aria-hidden="true"></i><span data-pwa-photo-label>Take a photo of the handover</span><input type="file" name="photo" accept="image/jpeg,image/png,image/webp" capture="environment" required aria-label="Delivery proof photo"></label><img class="ro-prev" alt="Selected delivery proof" data-pwa-photo-preview hidden><label class="mx-f"><small>Who received it</small><input class="ro-in" name="receiver" required minlength="2" maxlength="150" autocomplete="name" placeholder="Full name"></label><div class="mx-two"><button type="button" class="mx-btn sec" data-pwa-prev hidden>Back</button><button type="button" class="mx-btn" data-pwa-next hidden>Check it</button></div></fieldset>
<fieldset data-pwa-step="2"><legend class="rr-sr">Check and confirm</legend><section class="mx-card rb-cash"><div class="rb-cah"><span class="mx-li"><i class="ic i-dollar" aria-hidden="true"></i></span><span class="mx-rm"><b>Fee to collect</b><small><?= $parcelCount ?> parcel<?= $parcelCount === 1 ? '' : 's' ?> · received by <span data-pwa-review-receiver>the name above</span></small></span><b class="rb-camt"><?= h($fee) ?></b></div><label class="ro-check"><input type="checkbox" name="fee_collected" value="1"><span>I collected the <?= h($fee) ?> delivery fee</span></label></section><p class="mx-note">This records the delivery fee only, not the shipping invoice. The delivery is complete only when the server confirms the code and the photo.</p><div class="mx-btns"><button class="mx-btn" type="submit"><i class="ic ic-sm i-check" aria-hidden="true"></i>Complete delivery</button><button type="button" class="mx-btn sec" data-pwa-prev hidden>Back</button></div></fieldset>
</form>
<div class="mx-btns"><a class="mx-btn sec" href="rider_issue.php?id=d<?= $id ?>">Customer not home</a></div>
</main>
<?= $sync ?>
<?php return; endif;

/* ---------- M-RJob: the stop ---------- */
$slPhone['cls'] = 'rs-r rs-nohd';
$eventAt = []; $arrivedAt = '';
foreach (array_reverse($d['events'] ?? []) as $e) { if ($e->state === 'onroute' && stripos((string) $e->note, 'arrived') !== false) $arrivedAt = (string) $e->created_at; else $eventAt[$e->state] = $eventAt[$e->state] ?? (string) $e->created_at; }
$t = fn($at) => $at ? sl_date($at, date('Y-m-d', strtotime($at)) === date('Y-m-d') ? 'H:i' : 'M j, H:i') : '';
$at = ['assigned' => 1, 'onroute' => $arrivedAt || ($plan && $plan->status === 'arrived') ? 2 : 1, 'failed' => 2, 'delivered' => 3][$r->state] ?? 0;
if ($r->state === 'assigned') $at = 0;
$tl = [['box', 'Assigned to you', $t($r->assigned_at ?: ($eventAt['assigned'] ?? '')), (string) ($origin['address'] ?? '')],
    ['truck', 'On the way', $t($eventAt['onroute'] ?? ''), $parcelCount . ' parcel' . ($parcelCount === 1 ? '' : 's')],
    ['pin', $at >= 2 ? 'Arrived' : 'Arriving', $arrivedAt ? $t($arrivedAt) : ($eta !== '' ? 'ETA ' . $eta : ''), explode(',', (string) $r->address)[0]],
    ['check', 'Delivered', $t($r->completed_at), (string) ($r->receiver_name ?: $r->contact_name)]];
$safety = '<a class="rs-rb" href="' . h(sl_route('RiderSafety')) . '" aria-label="Safety"><i class="ic i-shield" aria-hidden="true"></i></a>';
$no = $plan && $d['runTotal'] ? 'Drop-off ' . (int) $plan->seq . ' of ' . (int) $d['runTotal'] : 'Drop-off';
$tag = $eta !== '' ? 'Planned arrival ' . $eta : ((int) $r->distance_m > 0 ? round((int) $r->distance_m / 1000, 1) . ' km by road' : '');
echo ro_mapTop(ro_embed((string) $r->address), $navUrl, $no, (string) $r->contact_name, $back, $safety, $tag, false, ro_geo($r));
?>
<div class="rs-oid"><div><b>Delivery #<?= $id ?></b><span><?= h((string) ($origin['address'] ?? 'Hub')) ?> <i class="ic ic-sm i-arrow" aria-hidden="true"></i> <?= h(explode(',', (string) $r->address)[0]) ?></span></div><span class="rs-st<?= $r->state === 'delivered' ? ' ok' : '' ?>"><?= h($stateTxt) ?></span></div>
<?php if ($r->state === 'failed'): ?><div class="mx-ban warn"><i class="ic ic-sm i-alert" aria-hidden="true"></i><span>Dispatch must review and reassign this delivery before another attempt. Keep the parcels with you.</span></div>
<?php if (sl_userIs('driver')): ?><div class="mx-btns"><a class="mx-btn sec" href="rider_return.php"><i class="ic ic-sm i-reply" aria-hidden="true"></i>Take them back to the hub</a></div><?php endif; ?>
<?php elseif ($r->state === 'delivered'): ?><div class="mx-ban ok"><i class="ic ic-sm i-check" aria-hidden="true"></i><span>Received by <?= h((string) $r->receiver_name) ?> · <?= h(sl_date($r->completed_at, 'M j, H:i')) ?></span></div><?php endif; ?>
<?= $held ?>
<section class="mx-k c3"><?= $eta !== '' ? sl_mxKpi('clock', 'ETA', $eta, $window !== '' ? 'window ' . $window : 'planned') : sl_mxKpi('box', 'Parcels', (string) $parcelCount, 'you get ' . $share) ?><?= sl_mxKpi('route', 'Km', (int) $r->distance_m > 0 ? (string) round((int) $r->distance_m / 1000, 1) : '—', 'by road') ?><?= sl_mxKpi('dollar', 'Fee', number_format((int) $r->amount_cents / 100, 2), $r->currency . ($r->fee_collected ? ' collected' : ' on delivery'), $r->fee_collected ? 'up' : 'warn') ?></section>
<ol class="rs-tl"><?php foreach ($tl as $i => $x): $cls = $i < $at || $r->state === 'delivered' ? 'done' : ($i === $at ? 'cur' : 'fut'); if ($i === 2 && $r->state === 'delivered' && $x[2] === '') continue; ?><li class="<?= $cls ?>"><span class="rs-td"><i class="ic ic-sm i-<?= $x[0] ?>" aria-hidden="true"></i></span><div><b><?= h($x[1]) ?></b><small><?= h($x[2] !== '' ? $x[2] : ($i === 3 ? 'Code, photo, name' : 'Not yet')) ?></small></div><em><?= h(mb_strimwidth($x[3], 0, 26, '…')) ?></em></li><?php endforeach; ?></ol>
<section class="mx-card rs-cust"><span class="mx-ava"><?= h(sl_initials((string) $r->contact_name)) ?></span><span class="mx-rm"><b><?= h($r->contact_name) ?></b><small><?= h($r->address) ?></small></span><a class="rs-rb" href="<?= h($navUrl) ?>" target="_blank" rel="noopener" aria-label="Open in Google Maps"><i class="ic i-route" aria-hidden="true"></i></a></section>
<div class="rs-pair"><?php if ($tel !== ''): ?><a class="mx-btn rs-amb" href="<?= h($tel) ?>"><i class="ic ic-sm i-phone" aria-hidden="true"></i>Call <?= h($first) ?></a><?php endif; ?><?php if ($wa !== ''): ?><a class="mx-btn sec rs-out" href="<?= h($wa) ?>" target="_blank" rel="noopener"><i class="ic ic-sm i-whatsapp" aria-hidden="true"></i>WhatsApp</a><?php else: ?><a class="mx-btn sec rs-out" href="<?= h(sl_route('RiderChat')) ?>"><i class="ic ic-sm i-message" aria-hidden="true"></i>Dispatch</a><?php endif; ?></div>
<small class="rs-mask"><i class="ic ic-sm i-info" aria-hidden="true"></i>Calls use the customer’s own number</small>
<?php if ($r->instructions): ?><section class="mx-card rb-notes"><div class="rb-nh"><i class="ic ic-sm i-note" aria-hidden="true"></i><b>Delivery notes</b></div><p><?= h($r->instructions) ?></p></section><?php endif; ?>
<div class="mx-sec"><h2>Items</h2></div>
<section class="mx-card mx-list">
<?php foreach ($items as $it): $f = $facts[(string) $it->tracking] ?? []; ?><div class="mx-row"><span class="mx-li"><i class="ic i-<?= $it->module === 'sea' ? 'ship' : 'box' ?>" aria-hidden="true"></i></span><span class="mx-rm"><b<?= empty($f['contents']) ? ' class="mono"' : '' ?>><?= h(($f['contents'] ?? '') ?: $it->tracking) ?></b><small><?= h(implode(' · ', array_filter([!empty($f['contents']) ? $it->tracking : '', $it->module === 'sea' ? 'by sea' : 'by air', (float) ($f['kg'] ?? 0) > 0 ? $kg($f['kg']) : '']))) ?></small></span></div><?php endforeach; ?>
<div class="mx-row"><span class="mx-li"><i class="ic i-dollar" aria-hidden="true"></i></span><span class="mx-rm"><b>Delivery fee</b><small><?= $r->fee_collected ? 'Recorded as collected' : 'Paid at the door' ?></small></span><span class="mx-rr"><b><?= h($fee) ?></b><small>you get <?= h($share) ?></small></span></div>
</section>
<?php if (!empty($d['run'])): ?>
<div class="mx-sec"><h2>Coming up</h2><a href="<?= h(sl_route('RiderMap')) ?>">Route</a></div>
<section class="mx-card mx-list"><?php foreach (array_slice($d['run'], 0, 3) as $x): ?><a class="mx-row" href="<?= h($x['href']) ?>"><span class="mx-ava"><?= h(sl_initials($x['name'])) ?></span><span class="mx-rm"><b><?= h($x['name']) ?></b><small><?= h($x['sub']) ?></small></span><span class="mx-rr"><?php if ($x['at'] !== ''): ?><b><?= h($x['at']) ?></b><?php endif; ?><small><?= h($x['no']) ?></small></span></a><?php endforeach; ?></section>
<?php endif; ?>
<?php if ($r->state === 'assigned'): ?>
<button type="button" class="mx-btn ro-btn" data-sl-action="ajax/sl/delivery_ajax.php" data-p-op="start" data-p-id="<?= $id ?>" data-sl-confirm="Confirm all <?= $parcelCount ?> parcels are with you and start the delivery?" data-sl-reload><i class="ic ic-sm i-truck" aria-hidden="true"></i>I have the parcels · Start</button>
<a class="mx-btn sec rs-out" href="<?= h(sl_route('RiderScan', ['id' => 'd' . $id])) ?>"><i class="ic ic-sm i-scan" aria-hidden="true"></i>Scan the parcels first</a>
<?php elseif ($r->state === 'onroute'): $tell = $plan && $plan->status === 'pending' && $plan->route_status === 'onroute'; ?>
<a class="rb-swipe" href="<?= h($proofUrl) ?>"<?= $tell ? ' data-ro-arrive data-route="' . (int) $plan->route_id . '" data-stop="' . (int) $plan->id . '"' : '' ?>><span class="rb-knob"><i class="ic i-arrow" aria-hidden="true"></i></span><span class="rb-sl"><?= $at >= 2 ? 'Hand over the parcels' : 'I have arrived' ?></span><span class="rb-chev" aria-hidden="true"><i class="ic ic-sm i-right"></i><i class="ic ic-sm i-right"></i><i class="ic ic-sm i-right"></i></span></a>
<a class="mx-btn sec rs-out" href="rider_issue.php?id=d<?= $id ?>"><i class="ic ic-sm i-flag" aria-hidden="true"></i>Report a problem</a>
<?php if (sl_tableExists('cdb_rider_positions')): ?><section class="mx-card ro-share"><span class="mx-li"><i class="ic i-pin" aria-hidden="true"></i></span><span class="mx-rm"><b>Your location</b><small data-position-status role="status">Dispatch can follow this delivery while you share it.</small></span><button type="button" class="mx-btn sec" data-position-id="<?= $id ?>" aria-pressed="false">Share location</button></section><?php endif; ?>
<?php elseif ($r->state === 'delivered'): ?>
<a class="mx-btn" href="<?= h(sl_route('RiderDone', ['id' => 'd' . $id])) ?>"><i class="ic ic-sm i-check" aria-hidden="true"></i>See the trip summary</a>
<?php if ($r->proof_photo): ?><a class="mx-btn sec rs-out" href="delivery_proof.php?id=<?= $id ?>" target="_blank" rel="noopener"><i class="ic ic-sm i-image" aria-hidden="true"></i>View the delivery photo</a><?php endif; ?>
<?php endif; ?>
<?php if ($r->state !== 'onroute'): ?><a class="mx-btn sec rs-out" href="<?= h($back) ?>"><?= $plan ? 'Back to my route' : 'Back to my jobs' ?></a><?php endif; ?>
</section></main>
<?= $sync ?>
