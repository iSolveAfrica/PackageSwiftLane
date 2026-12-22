<?php
/**
 * M-CDelivOffer: the delivery offer link (delivery_offer.php?t=…, no sign-in). Same data, states, field names and
 * endpoint (ajax/sl/delivery_offer_ajax.php) as views/sl/pages/DeliveryOffer.php; map and search: dataJs/sl/delivery.js,
 * so the element ids are the web page's. A request already made shows the shared block of _j_delivery.php.
 */
$slPhone['nav'] = 'none';
$slPhone['cls'] = trim($slPhone['cls'] . ' mx-bare');
$slPhone['scripts'][] = 'dataJs/sl/delivery.js';
$c = $d['config'];
$cu = $d['customer'];
$first = $cu ? ucfirst(mb_strtolower((string) strtok(trim((string) $cu->fname), ' '))) : '';
$mode = (string) $c['default_mode'];
$act = 'data-sl-form data-sl-redirect method="post" action="ajax/sl/delivery_offer_ajax.php"';
$hidden = '<input type="hidden" name="t" value="' . h($d['token']) . '">';
$n = array_sum(array_map('count', $d['parcels']));
$it = $n === 1 ? 'it' : 'them';
$until = $d['offer'] ? sl_date($d['offer']->expires_at, 'D j M') : '';
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pages/CustomerApp.css')) ?>">
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-j.css')) ?>">
<main class="mx-body ca">
<div class="jd-top"><?php if (sl_userIs('client')): ?><a class="mx-ib" href="my_deliveries.php" aria-label="Back"><i class="ic i-left" aria-hidden="true"></i></a><?php endif; ?><span class="b4-logo"><?= sl_brandLogo('color', 34) ?></span><a class="mx-btn sec" href="<?= h(sl_route('PublicTracking')) ?>">Track a parcel</a></div>
<?php if (in_array($d['state'], ['invalid', 'expired', 'declined', 'paused', 'gone'], true)):
    [$ic, $t, $x, $tone] = [
        'invalid' => ['alert', 'This link is not valid', 'Check that you opened the full link from our message, or ask us to send a new one.', 'bad'],
        'expired' => ['clock', 'This link has expired', 'Delivery links work for ' . DL_OFFER_DAYS . ' days. Ask us for a new one, or collect your parcels with your pickup code.', 'wait'],
        'declined' => ['check', 'No problem', 'You chose to collect your parcels yourself. Changed your mind? Ask for delivery below.', 'ok'],
        'paused' => ['truck', 'Door delivery is paused', 'We are not taking delivery requests right now. You can still collect your parcels with your pickup code.', 'wait'],
        'gone' => ['box', 'Nothing left to deliver', 'These parcels have already been collected, delivered or booked for delivery.', 'ok'],
    ][$d['state']]; ?>
<?= sl_phoneState($ic, $t, $x, [], $tone) ?>
<?php if ($d['state'] === 'declined'): ?><form class="j-stack" <?= $act ?>><?= $hidden ?><input type="hidden" name="op" value="undecline"><button class="mx-btn go" type="submit">I want delivery after all</button></form><?php endif; ?>
<a class="mx-btn sec" href="<?= h(sl_route('Login')) ?>"><i class="ic ic-sm i-key" aria-hidden="true"></i>Log in to see my pickup codes</a>

<?php elseif ($d['state'] === 'request' && in_array($d['request']->state, ['awaiting_price', 'quoted'], true)): require_once __DIR__ . '/_j_delivery.php'; ?>
<?= j_dlRequest($d['request'], ['action' => 'ajax/sl/delivery_offer_ajax.php', 'hidden' => $hidden, 'done' => '', 'first' => $first, 'again' => '', 'open' => !empty($c['enabled']), 'signedIn' => false]) ?>

<?php elseif ($d['state'] === 'request'): $r = $d['request'];
    $lab = ['pending' => ['Approved', 'Waiting for a rider'], 'assigned' => ['Approved', 'A rider is assigned'], 'onroute' => ['On the way', 'On the way to you'], 'failed' => ['Not delivered', 'The delivery attempt failed'], 'delivered' => ['Delivered', 'Delivered']][$r->state] ?? [ucfirst($r->state), ucfirst($r->state)]; ?>
<section class="mx-hero <?= $r->state === 'failed' ? 'h-warn' : 'h-ok' ?>"><div class="mx-hk">Delivery DL-<?= (int) $r->id ?><span class="mx-tag"><?= h($lab[0]) ?></span></div><b class="mx-hv"><?= h($lab[1]) ?></b><small>To <?= h($r->address) ?></small></section>
<section class="mx-card mx-kv"><div><span><i class="ic ic-sm i-tag" aria-hidden="true"></i>Approved delivery fee</span><b><?= h(dl_money((int) $r->amount_cents, $r->currency)) ?></b></div><div><span><i class="ic ic-sm i-phone" aria-hidden="true"></i>Contact</span><b><?= h($r->contact_name . ' · ' . $r->contact_phone) ?></b></div></section>
<p class="mx-note"><?= $r->state === 'failed' ? 'We will contact you about another try.' : ($r->state === 'delivered' ? '' : 'Have your pickup code ready for the rider, and pay the fee when the parcel reaches you.') ?></p>
<a class="mx-btn sec" href="<?= h(sl_route('Login')) ?>">Log in to see more</a>

<?php else: $modules = array_keys($d['parcels']); ?>
<section class="mx-hero h-ok"><div class="mx-hk"><?= $first !== '' ? 'Hi ' . h($first) : 'Your parcels' ?><span class="mx-tag ok"><?= $n ?> ready</span></div><b class="mx-hv">Want <?= $it ?> delivered to your door?</b><small><?= $n === 1 ? 'Your parcel is' : $n . ' parcels are' ?> ready. Offer open until <?= h($until) ?>.</small></section>
<form id="dl-quote" class="j-stack" <?= $act ?>>
<?= $hidden ?><input type="hidden" name="op" value="quote"><input type="hidden" name="place_id" id="dl-place">
<div class="mx-sec"><h2>1 · Parcels</h2></div>
<?php if (count($modules) > 1): ?><label class="mx-f"><small>Shipment type (one delivery per type)</small><select name="module" id="dl-module" class="mx-in mx-inp"><?php foreach ($modules as $m): ?><option value="<?= h($m) ?>"><?= ($m === 'air' ? 'Air' : 'Sea') . ' · ' . count($d['parcels'][$m]) ?></option><?php endforeach; ?></select></label>
<?php else: ?><input type="hidden" name="module" id="dl-module" value="<?= h($modules[0]) ?>"><?php endif; ?>
<?php foreach ($d['parcels'] as $m => $list): ?><section class="mx-card cd-pks" data-dl-module="<?= h($m) ?>">
<?php foreach ($list as $p): ?><label class="cd-pk"><input type="checkbox" name="parcels[]" value="<?= (int) $p['id'] ?>" checked aria-label="<?= h($p['trk']) ?>"><span class="cd-cb" aria-hidden="true"><i class="ic ic-sm i-check" aria-hidden="true"></i></span><span class="mx-rm"><b class="mono"><?= h($p['trk']) ?></b><small><?= $m === 'air' ? 'Air' : 'Sea' ?> · booked <?= h(sl_date($p['since'], 'j M')) ?></small></span></label>
<?php endforeach; ?></section><?php endforeach; ?>
<div class="mx-sec"><h2>2 · Where should we bring <?= $it ?>?</h2></div>
<div id="dl-place-search"></div>
<section class="dp-map" style="height:230px"><div id="dl-map" class="dl-map" role="region" aria-label="Delivery location map"></div><div class="dp-hint"><i class="ic ic-sm i-pin" aria-hidden="true"></i><span>Search above or tap the map</span></div><button type="button" class="mx-ib dp-loc" id="dl-locate" aria-label="Use my current location"><i class="ic ic-sm i-pin" aria-hidden="true"></i></button></section>
<div id="dl-map-error" class="mx-ban warn" role="alert" hidden>The map could not load. Please try again or contact us.</div>
<section class="mx-card dp-addr"><span class="mx-li"><i class="ic i-pin" aria-hidden="true"></i></span><span class="mx-rm"><b id="dl-location" role="status">No spot chosen yet</b><small>The rider comes to this exact spot</small></span></section>
<div class="mx-sec"><h2>3 · Contact for the rider</h2></div>
<section class="mx-card mx-form">
<label class="mx-f"><small>Name</small><input class="mx-in mx-inp" name="contact_name" maxlength="150" required autocomplete="name" value="<?= h($cu ? trim($cu->fname . ' ' . $cu->lname) : '') ?>"></label>
<label class="mx-f"><small>Phone</small><input class="mx-in mx-inp" type="tel" inputmode="tel" name="contact_phone" required maxlength="30" autocomplete="tel" value="<?= h($cu->phone ?? '') ?>"></label>
<label class="mx-f"><small>Landmark or gate note (optional)</small><textarea class="mx-in mx-inp" name="instructions" maxlength="500" rows="2" placeholder="E.g. blue gate opposite the pharmacy"></textarea></label>
</section>
<button type="submit" class="mx-btn go" id="dl-quote-button" disabled><?= $mode === 'direct' ? 'Ask for my delivery price' : 'See my delivery price' ?></button>
<div class="mx-ban info"><i class="ic ic-sm i-info" aria-hidden="true"></i><span>The fee is paid when the parcel reaches you. No rider is sent until you approve.</span></div>
</form>
<form class="j-stack" <?= $act ?>><?= $hidden ?><input type="hidden" name="op" value="decline"><button class="mx-btn sec" type="submit">No thanks, I will collect <?= $it ?></button></form>
<div id="dl-map-config" data-browser-key="<?= h(getenv('CDP_GOOGLE_MAPS_BROWSER_KEY') ?: $c['browser_key']) ?>" data-country="<?= h($c['country']) ?>" data-origin="<?= h($c['origin_place_id']) ?>"></div>
<?php endif; ?>
</main>
