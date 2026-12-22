<?php
/**
 * M-DelivPrice: door deliveries the office prices itself. Saving uses the existing action (ajax/sl/delivery_ajax.php op
 * price), which also tells the customer. Changing a price that was sent is the same action while it is not approved.
 */
include __DIR__ . '/_ds.php';
echo sl_phoneTop('Price delivery requests', 'Waiting for a price', ['back' => 'delivery_dispatch.php'], sl_deskMore(ds_links('prices', $user)));
$R = $d['rows']; $c = $d['config']; $hold = max(1, (int) ($c['quote_hours'] ?? 72)); $tab = $d['tab'];
$zones = !dl_agency() && $user->cdp_hasPermission(['manage_freight', 'manage_rider_fees']);
$today = array_filter($R['yes'], fn($r) => substr((string) $r->approved_at, 0, 10) === date('Y-m-d'));
$sum = []; foreach ($today as $r) $sum[(string) $r->currency] = ($sum[(string) $r->currency] ?? 0) + (int) $r->amount_cents;
$np = fn($r) => count(json_decode((string) $r->parcel_json, true) ?: []);
$map = fn($r) => 'https://www.google.com/maps/search/?' . http_build_query(['api' => 1, 'query' => $r->lat . ',' . $r->lng]);
?>
<main class="mx-body" id="sl-main" tabindex="-1">
<?php if (!$d['ready']): ?><?= sl_mxEmpty('tag', 'Deliveries are not set up yet', 'The database needs an upgrade first. Ask your administrator.', 'Back to the menu', 'menu.php') ?></main><?php return; endif; ?>
<section class="mx-k c2"><?= sl_mxKpi('clock', 'To price', (string) count($R['wait']), $R['wait'] ? 'oldest ' . ds_ago(time() - strtotime($R['wait'][0]->created_at)) : 'nobody waits', $R['wait'] ? 'warn' : 'up') ?><?= sl_mxKpi('tag', 'Priced', (string) count($R['priced']), 'held ' . $hold . ' h') ?><?= sl_mxKpi('check', 'Approved', (string) count($today), $sum ? implode(' + ', array_map(fn($k, $v) => dl_money($v, $k), array_keys($sum), $sum)) : 'today', $today ? 'up' : '') ?><?= sl_mxKpi('alert', 'Expired', (string) count($R['expired']), 'not approved', $R['expired'] ? 'down' : '') ?></section>
<section class="mx-card mx-intro"><b>Direct pricing</b><p>When a customer is outside every zone, or direct pricing is on, the office sets the price. We tell the customer, and they approve it before a rider is sent.</p></section>
<nav class="mx-seg" aria-label="Requests"><?php foreach ($d['tabs'] as $k => $l): ?><a class="<?= $tab === $k ? 'on' : '' ?>"<?= $tab === $k ? ' aria-current="page"' : '' ?> href="delivery_prices.php?tab=<?= $k ?>"><?= h($l) ?> <?= count($R[$k]) ?></a><?php endforeach; ?></nav>
<?php if (!$R[$tab]): ?><?= sl_mxEmpty('tag', ['wait' => 'No request waits for a price', 'priced' => 'No price waits for an answer', 'yes' => 'No approved price in 14 days', 'expired' => 'No price has expired'][$tab], $tab === 'wait' ? 'New ones appear here when a customer is outside the zones.' : 'Prices you send appear here.') ?><?php endif; ?>
<?php if ($tab === 'wait' || $tab === 'priced' || $tab === 'expired'): foreach ($R[$tab] as $r): $id = (int) $r->id; $w = $d['w'][$id] ?? 0; ?>
<section class="mx-card ds-card" id="p<?= $id ?>"><div class="mx-rch"><span class="mx-ava"><?= h(sl_initials($r->contact_name)) ?></span><span class="mx-rm"><b><?= h($r->contact_name) ?></b><small><?= h($r->address) ?></small></span><?= $tab === 'wait' ? ds_pill('overdue', ds_ago(time() - strtotime($r->created_at))) : ds_pill($tab === 'priced' ? 'onway' : 'overdue', $tab === 'priced' ? 'Priced' : 'Expired') ?></div>
<div class="mx-rcb"><div><small>Distance by road</small><span><?= (int) $r->distance_m > 0 ? h(round((int) $r->distance_m / 1000, 1)) . ' km' : 'Not measured' ?></span></div><div><small>Zone</small><span><?= h($r->zone_name ?: 'Outside every zone') ?></span></div><div><small>Parcels</small><span><?= ($np($r) ?: 'Not listed') . ($w > 0 ? ' · ' . h(round($w, 1) . ' ' . ds_unit()) : '') ?></span></div><?php if ($tab !== 'wait'): ?><div><small><?= $tab === 'priced' ? 'Held until' : 'Ended' ?></small><span><?= h(sl_date($r->expires_at, 'D j M, H:i')) ?></span></div><?php endif; ?></div>
<?php if ($r->instructions): ?><p class="mx-note">“<?= h($r->instructions) ?>”</p><?php endif; ?>
<form data-sl-form data-sl-reload data-ds-price method="post" action="ajax/sl/delivery_ajax.php"><input type="hidden" name="op" value="price"><input type="hidden" name="id" value="<?= $id ?>">
<div class="mx-two"><label class="mx-f"><small>Price (<?= h($r->currency) ?>)</small><input class="mx-in" name="amount" inputmode="decimal" pattern="\d{1,7}(\.\d{1,2})?" title="A price such as 35.00" placeholder="0.00" value="<?= $tab === 'wait' ? '' : number_format((int) $r->amount_cents / 100, 2, '.', '') ?>" required autocomplete="off"></label><label class="mx-f"><small>Note (optional)</small><input class="mx-in" name="note" maxlength="160" placeholder="For the customer" autocomplete="off"></label></div>
<div class="mx-two"><button class="mx-btn" type="submit"><?= $tab === 'wait' ? 'Send price' : 'Send new price' ?></button><a class="mx-btn sec" href="<?= h($map($r)) ?>" target="_blank" rel="noopener">See on map</a></div></form></section>
<?php endforeach; elseif ($R['yes']): ?>
<section class="mx-card mx-list ds-w"><?php foreach ($R['yes'] as $r): ?><a class="mx-row" href="delivery_dispatch.php?id=<?= (int) $r->id ?>"><span class="mx-ava"><?= h(sl_initials($r->contact_name)) ?></span><span class="mx-rm"><b><?= h($r->contact_name . ' · ' . ds_area($r->address)) ?></b><small><?= h(dl_money((int) $r->amount_cents, $r->currency) . ' · ' . sl_date($r->approved_at, 'M j, H:i')) ?></small></span><span class="mx-rr"><?= ds_pill('delivered', 'Approved') ?></span></a><?php endforeach; ?></section>
<?php endif; ?>
<div class="mx-ban info"><i class="ic ic-sm i-info" aria-hidden="true"></i><span>The rider keeps <?= h(rtrim(rtrim(number_format((float) $c['rider_pct'], 2), '0'), '.')) ?>% of the price. No rider is sent until the customer approves.</span></div>
<div class="mx-btns"><?php if ($zones): ?><a class="mx-btn" href="delivery_zones.php">Zones and prices</a><?php endif; ?><a class="mx-btn sec" href="delivery_offers.php">Offer home delivery</a></div>
</main>
