<?php
/**
 * M-DelivReq: customer delivery requests. Same $d as the web page (views/sl/data/delivery.php dl_dispatchData):
 * ?state= filter and ?id= one request. Writes go to the existing ajax/sl/delivery_ajax.php (op assign | cancel,
 * id, driver_id, note), exactly as the web form.
 */
require_once CDP_ROOT . '/helpers/sl_mx.php';
require_once CDP_ROOT . '/views/sl/phone/_desk.php';
$slPhone['nav'] = 'staff';
$slPhone['tab'] = 'Menu';
$states = ['open' => 'Open', 'pending' => 'New', 'price' => 'To price', 'assigned' => 'Assigned', 'onroute' => 'On route', 'failed' => 'Failed', 'delivered' => 'Done', 'cancelled' => 'Cancelled', 'all' => 'All'];
$pill = ['awaiting_price' => 'pending', 'pending' => 'pending', 'assigned' => 'sorting', 'onroute' => 'onway', 'failed' => 'overdue', 'delivered' => 'delivered', 'cancelled' => 'overdue'];
$nParcels = fn($r) => count(json_decode((string) $r->parcel_json, true) ?: []);
$r = $d['request'] ?? null;
$word = fn($st) => ['awaiting_price' => 'Price needed', 'pending' => 'New', 'assigned' => 'Assigned', 'onroute' => 'On route', 'failed' => 'Failed', 'delivered' => 'Delivered', 'cancelled' => 'Cancelled'][$st] ?? ucfirst(str_replace('_', ' ', (string) $st));
$acts = (!dl_agency() && $user->cdp_hasPermission(['manage_freight', 'manage_rider_fees'])) ? [['icon' => 'pin', 'label' => 'Delivery zones', 'href' => 'delivery_zones.php'], ['icon' => 'sliders', 'label' => 'Pricing, maps and zones', 'href' => 'delivery_settings.php']] : [];
$acts = sl_deskMore(array_merge([['icon' => 'layers', 'label' => 'Dispatch queues', 'href' => 'dispatch_queues.php'], ['icon' => 'wheel', 'label' => 'Dispatch board', 'href' => sl_route('RiderDispatch')]], $acts));
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-centres.css')) ?>">
<?php if ($r): ?>
<?php
$breakdown = json_decode((string) $r->breakdown_json, true) ?: [];
$items = (new DeliveryService())->sql('SELECT tracking FROM cdb_delivery_items WHERE request_id=?', [$r->id])->fetchAll(PDO::FETCH_COLUMN);
$riderName = (string) ($r->rider_name ?? '');
foreach ($d['riders'] as $rider) if ((int) $rider->id === (int) $r->driver_id) $riderName = (string) $rider->name;
if ($riderName === '' && (int) $r->driver_id) foreach ($d['requests'] as $q) if ((int) $q->driver_id === (int) $r->driver_id && $q->rider_name) $riderName = (string) $q->rider_name;
$dest = 'https://www.google.com/maps/dir/?api=1&destination=' . rawurlencode($r->lat . ',' . $r->lng) . '&destination_place_id=' . rawurlencode((string) $r->place_id) . '&travelmode=driving';
?>
<?= sl_phoneTop('Delivery #' . (int) $r->id, $word($r->state), ['back' => 'delivery_dispatch.php?state=' . rawurlencode((string) ($d['filter'] ?? 'open'))], $acts) ?>
<main class="mx-body">
<section class="mx-hero">
  <div class="mx-hk"><?= $r->state === 'awaiting_price' ? 'Delivery price' : 'Approved delivery fee' ?><span class="mx-tag"><?= h($word($r->state)) ?></span></div>
  <b class="mx-hv"><?= $r->state === 'awaiting_price' ? 'Set the price' : h(dl_money((int) $r->amount_cents, $r->currency)) ?></b>
  <small><?= h(number_format($r->distance_m / 1000, 2)) ?> road km · <?= (int) $nParcels($r) ?> parcel<?= $nParcels($r) === 1 ? '' : 's' ?> · <?= $r->fee_collected ? 'fee collected' : 'fee due on delivery' ?></small>
</section>
<section class="mx-card mx-kv">
  <div><span><i class="ic ic-sm i-user" aria-hidden="true"></i>Contact</span><b><?= h($r->contact_name) ?></b></div>
  <div><span><i class="ic ic-sm i-phone" aria-hidden="true"></i>Phone</span><b><?= h($r->contact_phone ?: '—') ?></b></div>
  <div><span><i class="ic ic-sm i-pin" aria-hidden="true"></i>Destination</span><b><?= h($r->address) ?></b></div>
<?php if (!empty($breakdown['zone_name'])): ?>  <div><span><i class="ic ic-sm i-route" aria-hidden="true"></i>Zone</span><b><?= h($breakdown['zone_name']) ?></b></div><?php endif; ?>
  <div><span><i class="ic ic-sm i-wheel" aria-hidden="true"></i>Rider</span><b><?= h($riderName !== '' ? $riderName : ((int) $r->driver_id ? 'Rider #' . (int) $r->driver_id : 'Needs dispatch')) ?></b></div>
<?php if ($r->instructions): ?>  <div><span><i class="ic ic-sm i-note" aria-hidden="true"></i>Instructions</span><b><?= h($r->instructions) ?></b></div><?php endif; ?>
<?php if ($items): ?>  <div><span><i class="ic ic-sm i-box" aria-hidden="true"></i>Packages</span><b class="mono"><?= h(implode(', ', $items)) ?></b></div><?php endif; ?>
<?php if ($r->proof_photo): ?>  <div><span><i class="ic ic-sm i-check" aria-hidden="true"></i>Received by</span><b><?= h($r->receiver_name) ?> · <?= h(sl_date($r->completed_at, 'M j, H:i')) ?></b></div><?php endif; ?>
</section>
<div class="mx-btns"><?php if ($r->contact_phone): ?><a class="mx-btn sec" href="tel:<?= h(preg_replace('/[^0-9+]/', '', (string) $r->contact_phone)) ?>">Call <?= h(strtok((string) $r->contact_name, ' ')) ?></a><?php endif; ?><a class="mx-btn sec" href="<?= h($dest) ?>" target="_blank" rel="noopener">Navigate with Google Maps</a><?php if ($r->proof_photo): ?><a class="mx-btn sec" href="delivery_proof.php?id=<?= (int) $r->id ?>" target="_blank" rel="noopener">View delivery photo</a><?php endif; ?></div>
<?php if ($r->state === 'awaiting_price'): ?>
<form class="mx-card mx-form" data-sl-form data-sl-redirect action="ajax/sl/delivery_ajax.php" method="post"><input type="hidden" name="op" value="price"><input type="hidden" name="id" value="<?= (int) $r->id ?>">
  <label class="mx-f"><small>Delivery price (<?= h($r->currency) ?>)</small><input class="mx-in" name="amount" inputmode="decimal" pattern="\d{1,7}(\.\d{1,2})?" placeholder="0.00" required autocomplete="off"></label>
  <label class="mx-f"><small>Note to the customer (optional)</small><input class="mx-in" name="note" maxlength="160" autocomplete="off"></label>
  <button class="mx-btn pc-btn" type="submit">Send the price</button>
  <p class="mx-note">The customer gets the price on their delivery link and can approve it there.</p>
</form>
<?php endif; ?>
<?php if (in_array($r->state, ['pending', 'assigned', 'failed'], true)): ?>
<form class="mx-card mx-form" data-sl-form data-sl-redirect action="ajax/sl/delivery_ajax.php" method="post">
  <input type="hidden" name="op" value="assign"><input type="hidden" name="id" value="<?= (int) $r->id ?>">
  <label class="mx-f"><small>Assign or reassign a rider</small><select class="mx-in" name="driver_id" required><option value="">Choose a rider</option><?php foreach ($d['riders'] as $rider): if ($r->agency_id && (int) ($rider->agency_id ?? 0) !== (int) $r->agency_id) continue; ?><option value="<?= (int) $rider->id ?>"<?= (int) $rider->id === (int) $r->driver_id ? ' selected' : '' ?>><?= h($rider->name) ?></option><?php endforeach; ?></select></label>
  <div class="pc-acts"><button class="mx-btn pc-btn" type="submit">Assign delivery</button><button class="mx-btn bad" type="button" data-sl-action="ajax/sl/delivery_ajax.php" data-p-op="cancel" data-p-id="<?= (int) $r->id ?>" data-sl-confirm="Cancel this delivery? The customer will have to ask again." data-sl-reload>Cancel request</button></div>
</form>
<?php elseif ($r->state === 'onroute'): ?>
<form class="mx-card mx-form" data-sl-form data-sl-redirect action="ajax/sl/delivery_ajax.php" method="post">
  <input type="hidden" name="op" value="cancel"><input type="hidden" name="id" value="<?= (int) $r->id ?>">
  <label class="mx-f"><small>Recall / cancel reason (confirm parcel custody with the rider first)</small><input class="mx-in" name="note" minlength="3" maxlength="500" required autocomplete="off"></label>
  <button class="mx-btn bad" type="submit">Recall and cancel delivery</button>
</form>
<?php endif; ?>
<?php if ($d['events']): ?>
<?= sl_mxSec('History') ?>
<section class="mx-card"><ol class="mx-tl">
<?php foreach ($d['events'] as $i => $e): ?>
  <li class="<?= $i === 0 ? 'cur' : 'done' ?>"><span class="mx-td"><i class="ic ic-sm i-<?= $i === 0 ? 'truck' : 'check' ?>" aria-hidden="true"></i></span><div><b><?= h($word($e->state)) ?></b><small><?= h(trim(($e->note ? $e->note . ' · ' : '') . sl_date($e->created_at, 'M j, H:i'))) ?></small></div></li>
<?php endforeach; ?>
</ol></section>
<?php endif; ?>
</main>
<?php else: ?>
<?= sl_phoneTop('Delivery requests', '', ['back' => 'menu.php'], $acts) ?>
<main class="mx-body">
<?php if (!$d['ready']): ?>
<div class="mx-ban warn"><i class="ic ic-sm i-alert" aria-hidden="true"></i><span>Install the courier delivery database migration.</span></div>
<?php else: ?>
<?php if (!empty($d['notFound'])): ?><div class="mx-ban bad"><i class="ic ic-sm i-alert" aria-hidden="true"></i><span>Request not found in your agency.</span></div><?php endif; ?>
<?php if (($d['filter'] ?? '') === 'offers'):
    /* customers with ready parcels and no delivery asked for: same form as views/sl/pages/partials/delivery_offers_list.php */
    $cands = $d['offerCands'] ?? []; $oq = trim((string) ($_GET['q'] ?? '')); ?>
<form method="get" action="delivery_dispatch.php"><input type="hidden" name="state" value="offers"><div class="mx-srch"><label><i class="ic i-search" aria-hidden="true"></i><input type="search" name="q" value="<?= h($oq) ?>" aria-label="Search customer, phone, locker or tracking" placeholder="Customer, phone or tracking" autocomplete="off"></label></div></form>
<?php if (!$cands): ?><?= sl_mxEmpty('check', $oq !== '' ? 'Nobody matches' : 'Nobody to offer delivery to', $oq !== '' ? 'Try another name or number.' : 'Every ready parcel already has a delivery or is marked for collection.', 'Back to requests', 'delivery_dispatch.php') ?>
<?php else: ?>
<form method="post" action="ajax/sl/delivery_ajax.php" data-sl-form data-sl-reload data-dl-offers><input type="hidden" name="op" value="offer_send"><input type="hidden" name="id" value="0">
<div class="mx-ban info"><i class="ic ic-sm i-send" aria-hidden="true"></i><span>Each customer gets a personal link to pick a location, see the price and approve it.</span></div>
<?= sl_mxSec('Send on') ?>
<div class="pc-ch" role="group" aria-label="Send on"><?php foreach (DL_OFFER_CHANNELS as $ch => $label): ?><label><input type="checkbox" name="channels[]" value="<?= h($ch) ?>" checked><span><?= h($label) ?></span></label><?php endforeach; ?></div>
<div class="mx-sec"><h2><?= count($cands) ?> customers</h2><label class="pc-all"><input type="checkbox" data-dl-all>Select all</label></div>
<section class="mx-card mx-list"><?php foreach ($cands as $cu): $o = $cu['offer'] ?? null; $since = min(array_map(static fn($p) => strtotime($p['since']) ?: time(), $cu['parcels'])); ?><label class="mx-row pc-pick"><input type="checkbox" name="customers[]" value="<?= (int) $cu['id'] ?>" aria-label="Offer delivery to <?= h($cu['name']) ?>" data-dl-pick><span class="mx-rm"><b><?= h($cu['name']) ?></b><small><?= count($cu['parcels']) ?> ready · waiting <?= max(0, (int) floor((time() - $since) / 86400)) ?> days</small></span><span class="mx-rr"><small><?= !$o ? 'Never offered' : ($o->request_id ? 'Requested' : ($o->declined_at ? 'Declined' : (strtotime((string) $o->expires_at) < time() ? 'Link expired' : ($o->opened_at ? 'Opened' : 'Sent')))) ?></small></span></label><?php endforeach; ?></section>
<div class="mx-btns pc-stick"><button class="mx-btn" type="submit" data-dl-send disabled>Choose customers</button></div>
</form>
<script>(function () { var f = document.querySelector('[data-dl-offers]'), all = f.querySelector('[data-dl-all]'), b = f.querySelector('[data-dl-send]'); f.addEventListener('change', function (e) { if (e.target === all) f.querySelectorAll('[data-dl-pick]').forEach(function (i) { i.checked = all.checked; }); var n = f.querySelectorAll('[data-dl-pick]:checked').length, c = f.querySelectorAll('[name="channels[]"]:checked').length; b.disabled = !n || !c; b.textContent = !n ? 'Choose customers' : (!c ? 'Choose a channel' : 'Send ' + n + ' offer' + (n > 1 ? 's' : '')); }); })();</script>
<?php endif; ?>
</main>
<?php return; endif; ?>
<section class="mx-card mx-list"><?php if (dl_offerReady()): ?><?= sl_mxRow('send', 'Offer home delivery', count($d['offerCands'] ?? []) . ' customers have parcels ready', '<i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i>', 'delivery_offers.php') ?><?php endif; ?><?= sl_mxRow('tag', 'Price requests', !empty($d['toPrice']) ? (int) $d['toPrice'] . ' waiting for a price' : 'None waiting', '<i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i>', 'delivery_prices.php') ?></section>
<div class="mx-seg" role="tablist" aria-label="Delivery status">
<?php foreach ($states as $k => $l): ?>
  <a role="tab" aria-selected="<?= $d['filter'] === $k ? 'true' : 'false' ?>" class="<?= $d['filter'] === $k ? 'on' : '' ?>" href="delivery_dispatch.php?state=<?= h($k) ?>"><?= h($l) ?><?= $d['filter'] === $k ? ' ' . count($d['requests']) : '' ?></a>
<?php endforeach; ?>
</div>
<?php if ($d['requests']): ?>
<section class="mx-card mx-list">
<?php foreach ($d['requests'] as $q): $n = $nParcels($q); $area = trim((string) strtok((string) $q->address, ',')); ?>
<a class="mx-row" href="delivery_dispatch.php?id=<?= (int) $q->id ?>&amp;state=<?= h($d['filter']) ?>"><span class="mx-ava"><?= h(sl_initials((string) $q->contact_name ?: '?')) ?></span><span class="mx-rm"><b><?= h($q->contact_name) ?> → <?= h($area) ?></b><small><?= $n ?> parcel<?= $n === 1 ? '' : 's' ?> · <?= h($q->rider_name ?: 'Needs dispatch') ?> · <?= h(sl_ago($q->created_at)) ?></small></span><span class="mx-rr"><b><?= $q->state === 'awaiting_price' ? 'Set price' : h(dl_money((int) $q->amount_cents, $q->currency)) ?></b><?php if ($q->state === 'pending'): ?><small>Assign</small><?php else: ?><span class="sl-pill <?= h($pill[$q->state] ?? '') ?>"><?= h($word($q->state)) ?></span><?php endif; ?></span></a>
<?php endforeach; ?>
</section>
<?php else: ?>
<?= sl_mxEmpty('truck', 'No delivery requests in this view', 'Requests customers send from the app appear here.') ?>
<?php endif; ?>
<div class="mx-ban info"><i class="ic ic-sm i-truck" aria-hidden="true"></i><span>Requests come from customers in the app. Fees use the delivery pricing rules.</span></div>
<?php endif; ?>
</main>
<?php endif; ?>
