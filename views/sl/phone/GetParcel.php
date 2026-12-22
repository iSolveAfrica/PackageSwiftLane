<?php
/**
 * M-CChoose: ways to get one parcel (get_parcel.php, sl_getParcelData()). Collect = the pickup code; Deliver = the
 * existing request form with this parcel ticked (delivery_request.php?parcel=), where the price is shown and approved.
 * Hub opening hours, free storage and booking a collection time have no source or are retired, so they are not shown.
 */
require_once __DIR__ . '/_cmore.php';
$slPhone['tab'] = 'Parcels';
echo '<link rel="stylesheet" href="' . h(cdp_asset('assets/swiftlane/pwa/phone-j.css')) . '">';
if (!empty($d['missing'])):
    echo sl_phoneTop('Get my parcel', '', ['back' => sl_route('MyParcels')], sl_custMore('')) . '<main class="mx-body">'
        . sl_phoneState('box', 'We cannot find this parcel', 'It is not on your account, or it was removed.', [['My parcels', sl_route('MyParcels')]], 'bad') . '</main>';
    return;
endif;
$p = $d['p'];
$dv = $d['delivery'];
$r = $dv['request'];
$pl = $d['place'];
$ask = 'delivery_request.php?parcel=' . $p['id'] . '&module=' . $p['type'];
$head = implode(' · ', array_filter([$p['boxes'] > 0 ? $p['boxes'] . ' ' . ($p['boxes'] === 1 ? 'box' : 'boxes') : '', $p['weight']])) ?: ($p['sea'] ? 'Sea package' : 'Air shipment');
$kv = fn($i, $l, $v) => '<div><span><i class="ic ic-sm i-' . $i . '" aria-hidden="true"></i>' . h($l) . '</span><b>' . h($v) . '</b></div>';
$stWords = ['awaiting_price' => 'Waiting for our price', 'quoted' => 'Price ready to approve', 'pending' => 'Waiting for a rider', 'assigned' => 'Rider assigned', 'onroute' => 'On the way', 'failed' => 'Attempt failed'];
$canDeliver = $d['ready'] && $dv['on'] && $dv['free'] && !$r;
$why = !$dv['on'] ? 'Door delivery is paused right now' : (!$dv['free'] ? 'A rider already has this parcel' : '');
?>
<?= sl_phoneTop('Get my parcel', '', ['back' => $p['href']], sl_custMore('Parcel ' . $p['trk'], [['icon' => 'box', 'label' => 'Parcel details', 'href' => $p['href']]])) ?>
<main class="mx-body">
<section class="mx-card v2-next"><div class="v2-nh"><span class="mx-li"><i class="ic i-<?= $p['sea'] ? 'ship' : 'plane' ?>" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($head) ?></b><small><span class="mono"><?= h($p['trk']) ?></span><?= $pl['office'] !== '' && $d['ready'] ? ' · ' . h($pl['office']) : '' ?></small></span><span class="sl-pill <?= $d['ready'] || $d['done'] ? 'delivered' : 'transit' ?>"><?= $d['done'] ? 'Handed over' : ($d['ready'] ? 'Ready' : h($p['label'])) ?></span></div></section>
<?php if ($d['done']): ?>
<?= sl_phoneState('check', 'You already have this parcel', 'It was handed over' . ($pl['since'] !== '' ? ' on ' . sl_date($pl['since'], 'j M Y') : '') . '.', [['Parcel details', $p['href']]], 'ok') ?>
<?php elseif ($r && $r->state !== 'failed'): ?>
<?= sl_phoneState($r->state === 'quoted' ? 'tag' : ($r->state === 'awaiting_price' ? 'hourglass' : 'truck'), $r->state === 'awaiting_price' ? 'We are getting a price' : ($stWords[$r->state] ?? 'Delivery booked'), $r->state === 'awaiting_price' ? 'You will get a message and see it here. Nothing is charged until you accept.' : 'To ' . $r->address . ((int) $r->amount_cents > 0 ? ' · ' . dl_money((int) $r->amount_cents, $r->currency) : ''), [[$r->state === 'quoted' ? 'See the price' : 'See my request', in_array($r->state, ['quoted', 'awaiting_price'], true) ? 'delivery_request.php?id=' . (int) $r->id : sl_route('DeliveryDone', ['id' => (int) $r->id])], ['Back home', sl_route('Main'), true]], in_array($r->state, ['awaiting_price', 'quoted', 'pending'], true) ? 'wait' : 'ok') ?>
<?php elseif (!$d['ready']): ?>
<?= sl_phoneState('hourglass', 'Not ready yet', 'You can collect it or ask for delivery when it is ready at the hub. We will message you.', array_values(array_filter([['Track this parcel', sl_route('LiveTracking', ['q' => $p['trk']])], $d['code'] ? ['Show my code', sl_route('PickupCodes', ['code' => (int) $d['code']->id]), true] : null, ['Parcel details', $p['href'], true]])), 'wait') ?>
<?php else: ?>
<?php if ($canDeliver): ?><div class="mx-seg" role="tablist" aria-label="How to get it" data-v2-tabs><button type="button" role="tab" id="gp-t1" aria-controls="gp-col" aria-selected="true" class="on">Collect</button><button type="button" role="tab" id="gp-t2" aria-controls="gp-del" aria-selected="false"><?= $dv['direct'] ? 'Request a price' : 'Deliver to me' ?></button></div><?php endif; ?>
<div class="v2-rest"<?= $canDeliver ? ' role="tabpanel" aria-labelledby="gp-t1"' : '' ?> id="gp-col">
<section class="mx-card mx-kv"><?php
echo $kv('pin', 'Where', $pl['office'] !== '' ? $pl['office'] : 'The hub in your ready message');
if ($pl['office'] !== '' && $pl['address'] !== '') echo $kv('map', 'Address', $pl['address']);
echo $kv('shield', 'Bring', 'Photo ID and your code');
if ($pl['since'] !== '') echo $kv('check', 'Ready since', sl_date($pl['since'], 'D j M'));
if ($d['collectBy'] !== '') echo $kv('calendar', 'Please collect by', sl_date($d['collectBy'], 'D j M'));
?></section>
<div class="mx-btns"><?php if ($d['code']): ?><a class="mx-btn" href="<?= h(sl_route('PickupCodes', ['code' => (int) $d['code']->id])) ?>"><i class="ic ic-sm i-key" aria-hidden="true"></i>Show my code</a><?php else: ?><a class="mx-btn" href="support.php?q=<?= h(rawurlencode('Please send me the pickup code for ' . $p['trk'])) ?>"><i class="ic ic-sm i-key" aria-hidden="true"></i>Ask for my code</a><?php endif; ?><a class="mx-btn sec" href="support.php?q=<?= h(rawurlencode('When is the hub open to collect ' . $p['trk'] . '?')) ?>">Ask about opening hours</a></div>
<?php if (!$d['code']): ?><div class="mx-ban warn"><i class="ic ic-sm i-clock" aria-hidden="true"></i><span>No code is on file for this parcel yet. It comes with your ready message.</span></div><?php endif; ?>
</div>
<?php if ($canDeliver): ?>
<div class="v2-rest" role="tabpanel" id="gp-del" aria-labelledby="gp-t2" hidden>
<?php if ($dv['direct']): ?>
<section class="v2-st"><span class="v2-ico wait"><i class="ic i-hourglass" aria-hidden="true"></i></span><h2>This one needs a price</h2><p>Tell us where to bring it. We work out the price and send it to you. No time is promised until you accept.</p></section>
<?php elseif ($dv['address']): ?>
<section class="mx-card mx-kv"><?php
echo $kv('pin', 'To', (string) $dv['address']->address);
if (trim((string) $dv['address']->instructions) !== '') echo $kv('home', 'Landmark', (string) $dv['address']->instructions);
if ($dv['zone'] !== '' || $dv['km']) echo $kv('route', $dv['zone'] !== '' ? 'Zone' : 'Distance', implode(' · ', array_filter([$dv['zone'], $dv['km'] ? number_format($dv['km'], 1) . ' km' : ''])));
if ($dv['estimate'] !== null) echo $kv('truck', 'About', dl_money((int) $dv['estimate'], $dv['currency']));
?></section>
<p class="mx-note"><?= $dv['estimate'] !== null ? 'An estimate from your last delivery address. ' : '' ?>You see the exact fee and agree to it before we send a rider.</p>
<?php else: ?>
<section class="mx-card v2-chk"><span class="v2-dm"><i class="ic ic-sm i-pin" aria-hidden="true"></i></span><span><b>Tell us where to bring it</b><small>You see the exact fee and agree to it before we send a rider.</small></span></section>
<?php endif; ?>
<div class="mx-btns"><a class="mx-btn" href="<?= h($ask) ?>"><i class="ic ic-sm i-<?= $dv['direct'] ? 'tag' : 'truck' ?>" aria-hidden="true"></i><?= $dv['direct'] ? 'Request a price' : 'Set the place and see the fee' ?></a><a class="mx-btn sec" href="<?= h(sl_route('DeliveryPricing')) ?>">How delivery is priced</a></div>
</div>
<?php elseif ($why !== '' || ($r && $r->state === 'failed')): ?>
<?php if ($r && $r->state === 'failed'): ?><section class="mx-card mx-list"><a class="mx-row" href="<?= h(sl_route('DeliveryDone', ['id' => (int) $r->id])) ?>"><span class="mx-li"><i class="ic i-truck" aria-hidden="true"></i></span><span class="mx-rm"><b>A delivery attempt failed</b><small>See what happened and what comes next</small></span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></a></section>
<?php else: ?><div class="mx-sec"><h2>Not possible for this parcel</h2></div><section class="mx-card mx-list"><div class="mx-row"><span class="mx-li"><i class="ic i-truck" aria-hidden="true"></i></span><span class="mx-rm"><b>Deliver to me</b><small><?= h($why) ?></small></span></div></section><?php endif; ?>
<?php endif; ?>
<?php endif; ?>
</main>
