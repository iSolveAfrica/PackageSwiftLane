<?php
/**
 * Delivery offer link page (delivery_offer.php?t=…, no sign-in). Data: delivery_offer.php.
 * States: choose (pick parcels + drop-off point) · request (waiting for our price / price to approve /
 * on its way) · expired · declined · paused · gone · invalid. Map and search: dataJs/sl/delivery.js
 * (same element ids as the signed-in delivery request page). Actions: ajax/sl/delivery_offer_ajax.php.
 */
$c = $d['config'];
$t = $d['token'];
$cu = $d['customer'];
$first = $cu ? ucfirst(mb_strtolower((string) strtok(trim((string) $cu->fname), ' '))) : '';
$mode = (string) $c['default_mode'];
$stateLabel = ['awaiting_price' => 'We are pricing your delivery', 'quoted' => 'Your delivery price', 'pending' => 'Approved · waiting for a rider', 'assigned' => 'A rider is assigned', 'onroute' => 'On the way to you', 'failed' => 'Delivery attempt failed', 'delivered' => 'Delivered'];
$hidden = '<input type="hidden" name="t" value="' . h($t) . '">';
$nParcels = 0;
foreach ($d['parcels'] as $list) $nParcels += count($list);
?>
<main class="do-page">
  <header class="do-top"><?= sl_brandLogo('color', 34, 'on-light') ?><?= sl_brandLogo('white', 34, 'on-dark') ?><span>Delivery to your door</span></header>

<?php if (in_array($d['state'], ['invalid', 'expired', 'declined', 'paused', 'gone'], true)):
    $msg = [
        'invalid' => ['This link is not valid', 'Check that you opened the full link from our message, or ask us to send a new one.', 'i-alert'],
        'expired' => ['This link has expired', 'Delivery links work for ' . DL_OFFER_DAYS . ' days. Ask us for a new one, or collect your parcels with your pickup code.', 'i-clock'],
        'declined' => ['No problem', 'You chose to collect your parcels yourself. Changed your mind? Ask for delivery below.', 'i-check'],
        'paused' => ['Door delivery is paused', 'We are not taking delivery requests right now. You can still collect your parcels with your pickup code.', 'i-truck'],
        'gone' => ['Nothing left to deliver', 'These parcels have already been collected, delivered or booked for delivery.', 'i-box'],
    ][$d['state']]; ?>
  <section class="do-card do-msg"><span class="do-ic"><i class="ic <?= h($msg[2]) ?>" aria-hidden="true"></i></span><h1><?= h($msg[0]) ?></h1><p><?= h($msg[1]) ?></p>
    <?php if ($d['state'] === 'declined'): ?><form data-sl-form data-sl-redirect method="post" action="ajax/sl/delivery_offer_ajax.php"><?= $hidden ?><input type="hidden" name="op" value="undecline"><button class="sl-btn" type="submit">I want delivery after all</button></form><?php endif; ?>
    <a class="sl-btn ghost" href="track.php">Track a parcel</a></section>

<?php elseif ($d['state'] === 'request'): $r = $d['request']; $b = json_decode((string) $r->breakdown_json, true) ?: []; $exp = strtotime((string) $r->expires_at) <= time(); ?>
  <section class="do-card do-hero <?= h($r->state) ?>">
    <span class="do-ic"><i class="ic <?= $r->state === 'awaiting_price' ? 'i-clock' : ($r->state === 'quoted' ? 'i-tag' : ($r->state === 'delivered' ? 'i-check' : 'i-truck')) ?>" aria-hidden="true"></i></span>
    <small><?= h($stateLabel[$r->state] ?? ucfirst($r->state)) ?></small>
    <?php if ($r->state === 'awaiting_price'): ?>
      <h1>Thanks<?= $first !== '' ? ', ' . h($first) : '' ?>. We are working out your price.</h1>
      <p>Our team prices this delivery by hand. You will get a message with the price and this same link to approve it.</p>
    <?php else: ?>
      <b class="do-price"><?= h(dl_money((int) $r->amount_cents, $r->currency)) ?></b>
      <p><?= $r->state === 'quoted' ? 'Delivery fee for ' . count(json_decode((string) $r->parcel_json, true) ?: []) . ' parcel(s). Paid when the parcel reaches you; separate from your shipping bill.' : 'Approved delivery fee.' ?></p>
    <?php endif; ?>
  </section>
  <section class="do-card do-kv">
    <div><span>Drop-off point</span><b><?= h($r->address) ?></b></div>
    <div><span>Distance</span><b><?= h(number_format($r->distance_m / 1000, 1)) ?> km by road<?= !empty($b['zone_name']) ? ' · ' . h($b['zone_name']) . ' zone' : '' ?></b></div>
    <div><span>Contact</span><b><?= h($r->contact_name . ' · ' . $r->contact_phone) ?></b></div>
    <?php if (!empty($b['note'])): ?><div><span>Note from us</span><b><?= h($b['note']) ?></b></div><?php endif; ?>
  </section>
  <?php if ($r->state === 'quoted' && !$exp): ?>
    <form data-sl-form data-sl-redirect method="post" action="ajax/sl/delivery_offer_ajax.php" class="do-actions"><?= $hidden ?><input type="hidden" name="op" value="approve">
      <button class="sl-btn do-big" type="submit"><i class="ic ic-sm i-check" aria-hidden="true"></i>Approve · <?= h(dl_money((int) $r->amount_cents, $r->currency)) ?></button></form>
    <p class="do-note">Held until <?= h(sl_date($r->expires_at, 'M j, H:i')) ?>. No rider is sent until you approve.</p>
  <?php elseif ($r->state === 'quoted'): ?>
    <div class="sl-banner warn">This price expired. Cancel and ask again for a new price.</div>
  <?php endif; ?>
  <?php if (in_array($r->state, ['awaiting_price', 'quoted'], true)): ?>
    <form data-sl-form data-sl-redirect method="post" action="ajax/sl/delivery_offer_ajax.php" class="do-actions"><?= $hidden ?><input type="hidden" name="op" value="cancel">
      <button class="sl-btn ghost" type="submit">Change location or cancel</button></form>
  <?php endif; ?>

<?php else: /* choose */ $modules = array_keys($d['parcels']); ?>
  <section class="do-card do-hero">
    <span class="do-ic"><i class="ic i-truck" aria-hidden="true"></i></span>
    <small><?= $nParcels ?> parcel<?= $nParcels === 1 ? '' : 's' ?> ready</small>
    <h1>Hi<?= $first !== '' ? ' ' . h($first) : '' ?>, want <?= $nParcels === 1 ? 'it' : 'them' ?> delivered to your door?</h1>
    <p><?= $mode === 'direct' ? 'Choose where we should bring them. Our team sends you the price, and nothing happens until you approve it.' : 'Choose where we should bring them and see the delivery price straight away. Nothing happens until you approve it.' ?></p>
  </section>
  <form id="dl-quote" class="do-form" data-sl-form data-sl-redirect method="post" action="ajax/sl/delivery_offer_ajax.php">
    <?= $hidden ?><input type="hidden" name="op" value="quote"><input type="hidden" name="place_id" id="dl-place">
    <h2 class="do-h">1 · Parcels</h2>
    <?php if (count($modules) > 1): ?><label class="sl-field"><span class="sl-lab">Shipment type (one delivery per type)</span><select name="module" id="dl-module" class="sl-in"><?php foreach ($modules as $m): ?><option value="<?= h($m) ?>"><?= $m === 'air' ? 'Air parcels' : 'Sea packages' ?></option><?php endforeach; ?></select></label>
    <?php else: ?><input type="hidden" name="module" id="dl-module" value="<?= h($modules[0]) ?>"><?php endif; ?>
    <?php foreach ($d['parcels'] as $m => $list): ?><div class="do-card do-pks" data-dl-module="<?= h($m) ?>">
      <?php foreach ($list as $p): ?><label class="do-pk"><input type="checkbox" name="parcels[]" value="<?= (int) $p['id'] ?>" checked><span class="do-cb" aria-hidden="true"><i class="ic ic-sm i-check"></i></span><span><b class="mono"><?= h($p['trk']) ?></b><small><?= $m === 'air' ? 'Air' : 'Sea' ?> · ready since <?= h(sl_date($p['since'], 'M j')) ?></small></span></label><?php endforeach; ?>
    </div><?php endforeach; ?>
    <h2 class="do-h">2 · Where should we bring <?= $nParcels === 1 ? 'it' : 'them' ?>?</h2>
    <div id="dl-place-search" class="do-search"></div>
    <div class="do-map"><div id="dl-map" class="dl-map" role="region" aria-label="Delivery location map"></div><button type="button" class="sl-ib do-loc" id="dl-locate" aria-label="Use my location" title="Use my location"><i class="ic i-pin" aria-hidden="true"></i></button></div>
    <div id="dl-map-error" class="sl-banner warn" role="alert" hidden>Google Maps could not load. Please retry or call us.</div>
    <div class="do-card do-addr"><i class="ic ic-sm i-pin" aria-hidden="true"></i><span><b id="dl-location" role="status">Search above, tap the map or use your location</b><small>The rider comes to this exact spot</small></span></div>
    <h2 class="do-h">3 · Contact for the rider</h2>
    <div class="do-grid">
      <label class="sl-field"><span class="sl-lab">Name</span><input class="sl-in" name="contact_name" maxlength="150" required autocomplete="name" value="<?= h($cu ? trim($cu->fname . ' ' . $cu->lname) : '') ?>"></label>
      <label class="sl-field"><span class="sl-lab">Phone</span><input class="sl-in" type="tel" inputmode="tel" name="contact_phone" required maxlength="30" autocomplete="tel" value="<?= h($cu->phone ?? '') ?>"></label>
    </div>
    <label class="sl-field"><span class="sl-lab">Landmark or gate note (optional)</span><textarea class="sl-in" name="instructions" maxlength="500" rows="2" placeholder="E.g. blue gate opposite the pharmacy"></textarea></label>
    <button type="submit" class="sl-btn do-big" id="dl-quote-button" disabled><?= $mode === 'direct' ? 'Ask for my delivery price' : 'See my delivery price' ?></button>
    <p class="do-note"><?= $mode === 'direct' ? 'Our team prices each delivery and messages you. You approve before a rider is sent.' : 'The price comes from your delivery zone. You approve it before a rider is sent.' ?> The fee is paid when the parcel reaches you.</p>
  </form>
  <form data-sl-form data-sl-redirect method="post" action="ajax/sl/delivery_offer_ajax.php" class="do-actions"><?= $hidden ?><input type="hidden" name="op" value="decline"><button class="sl-btn ghost" type="submit">No thanks, I will collect <?= $nParcels === 1 ? 'it' : 'them' ?></button></form>
  <div id="dl-map-config" data-browser-key="<?= h(getenv('CDP_GOOGLE_MAPS_BROWSER_KEY') ?: $c['browser_key']) ?>" data-country="<?= h($c['country']) ?>" data-origin="<?= h($c['origin_place_id']) ?>"></div>
<?php endif; ?>
  <footer class="do-foot"><?= h($d['site']) ?> · <a href="track.php">Track a parcel</a></footer>
</main>
