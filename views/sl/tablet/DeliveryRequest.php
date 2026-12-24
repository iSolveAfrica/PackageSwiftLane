<?php
/**
 * T-CDelivery (delivery_request.php): bring ready parcels to the door. Fields, ids and endpoint are those of the web form, so
 * dataJs/sl/delivery.js runs the map, the search and the price. How fast, the hour and the way to pay have no records, so they are not asked.
 */
include __DIR__ . '/_cust.php';
require_once __DIR__ . '/_cust_quote.php';
$slPhone['tab'] = 'Parcels';
$slPhone['scripts'][] = 'dataJs/sl/delivery.js';
$c = $d['config'];
$r = $d['request'] ?? null;
$keys = [];
foreach ((array) $d['parcels'] as $m => $l) foreach ($l as $p) $keys[] = ($m === 'sea' ? 'p' : 'a') . (int) $p->order_id;
$what = sl_cuWhat($keys);
$n = count($keys);
$pre = (int) ($_GET['parcel'] ?? 0);
$preM = in_array((string) ($_GET['module'] ?? ''), ['air', 'sea'], true) ? (string) $_GET['module'] : '';
$pr = '<nav class="cu-sg" aria-label="Door delivery"><a class="on" aria-current="page" href="' . h(sl_route('DeliveryRequest')) . '">New delivery</a><a href="' . h(sl_route('MyDeliveries')) . '">My deliveries</a></nav><a class="tbtn" href="' . h(sl_route('DeliveryPricing')) . '" data-tb-pane><i class="ic i-tag" aria-hidden="true"></i>Prices</a>';
$open = !empty($c['enabled']);
$wait = $r && in_array($r->state, ['awaiting_price', 'quoted'], true);
?>
<?= sl_tabletTop('Door delivery', $wait ? 'Delivery DL-' . (int) $r->id : ($n ? sl_num($n) . ' ready at the hub' : 'Nothing ready at the hub'), $pr) ?>
<main class="tc fit"><?php if (!empty($d['notFound'])): ?><div class="note bad" role="alert"><i class="ic i-alert" aria-hidden="true"></i><span>That delivery is not on your account.</span></div><?php endif; ?>
<?php if (empty($d['ready'])): ?><div class="pn" style="flex:1"><div class="none" style="flex:1"><i class="ic i-truck" aria-hidden="true"></i><b>Door delivery is not open yet</b><a class="tbtn" href="<?= h(sl_route('PickupCodes')) ?>">My pickup codes</a></div></div>
<?php elseif ($wait): ?><section class="pn scr" style="flex:1" aria-label="Delivery price"><?= sl_cuDelivery($r, $open) ?></section>
<?php elseif ($r): ?><section class="pn" style="flex:1" aria-label="Delivery"><div class="none" style="flex:1"><i class="ic i-truck" aria-hidden="true"></i><b><?= h($r->address) ?></b><span>Delivery DL-<?= (int) $r->id ?></span><div class="rowx wrapx" style="justify-content:center"><a class="tbtn pri" href="<?= h(sl_route('DeliveryDone', ['id' => (int) $r->id])) ?>">Open this delivery</a><a class="tbtn" href="delivery_request.php?repeat=<?= (int) $r->id ?>">Deliver here again</a><a class="tbtn" href="customer_workspace.php">Save this place</a></div></div></section>
<?php elseif (!$open || !$n): ?><div class="sp2">
<section class="pn tl" aria-label="Ready at the hub"><div class="ph in"><h2>Ready at the hub</h2><?php if ($n): ?><span class="cu-mu"><?= sl_num($n) ?></span><?php endif; ?></div><div class="rows"><?php foreach ((array) $d['parcels'] as $m => $l) foreach ($l as $p): $k = ($m === 'sea' ? 'p' : 'a') . (int) $p->order_id; $trk = $p->order_prefix . $p->order_no; $t = $what[$k] ?? $trk; ?>
<a class="lr" href="<?= h(sl_route('PickupCodes') . '?sel=' . $k) ?>"><?= sl_cuArt($t) ?><span class="tx"><b><?= h($t) ?></b><small><?= $t === $trk ? ($m === "sea" ? "By sea" : "By air") : h($trk) ?></small></span><i class="ic ic-sm i-right" aria-hidden="true"></i></a><?php endforeach; if (!$n): ?><div class="none"><i class="ic i-box" aria-hidden="true"></i><b>No parcel is ready yet</b><a class="tbtn" href="<?= h(sl_route('LiveTracking')) ?>">Track my parcels</a></div><?php endif; ?></div></section>
<section class="pn" aria-label="Door delivery"><div class="none" style="flex:1"><span class="gi cu-gl2"><i class="ic i-truck" aria-hidden="true"></i></span><b style="font-size:21px"><?= $open ? 'We bring it once it is ready' : 'Door delivery is paused' ?></b><span><?= $open ? 'Your parcels show here when they reach the hub' : 'Collect at the hub with your code' ?></span><div class="rowx wrapx" style="justify-content:center;margin-top:6px"><?php if (!$open): ?><a class="tbtn pri" href="<?= h(sl_route('PickupCodes')) ?>"><i class="ic i-key" aria-hidden="true"></i>My pickup codes</a><a class="tbtn" href="support.php"><i class="ic i-headset" aria-hidden="true"></i>Message us</a><?php else: ?><a class="tbtn pri" href="<?= h(sl_route('MyParcels')) ?>">My parcels</a><?php endif; ?></div></div></section></div>
<?php else: $mods = array_keys($d['parcels']); $rep = $d['repeatLocation'] ?? null; ?>
<form id="dl-quote" class="cu-dv" data-sl-form data-sl-redirect method="post" action="ajax/sl/delivery_ajax.php"><input type="hidden" name="op" value="quote"><input type="hidden" name="place_id" id="dl-place"><input type="hidden" name="mode" value="<?= h($c['default_mode']) ?>">
<section class="pn scr cu-dv1" aria-label="What we bring"><b class="cu-h3">What do we bring</b>
<?php if (count($mods) > 1): ?><label class="cu-fd"><span>Shipped by</span><select name="module" id="dl-module" class="cu-sel"><?php foreach ($mods as $m): ?><option value="<?= h($m) ?>"<?= $m === $preM ? ' selected' : '' ?>><?= $m === 'air' ? 'Air' : 'Sea' ?></option><?php endforeach; ?></select></label><?php else: ?><input type="hidden" name="module" id="dl-module" value="<?= h($mods[0]) ?>"><?php endif; ?>
<?php foreach ($d['parcels'] as $m => $l): ?><div class="cu-stk" data-dl-module="<?= h($m) ?>"><?php foreach ($l as $p): $id = (int) $p->order_id; $trk = $p->order_prefix . $p->order_no; $t = $what[($m === 'sea' ? 'p' : 'a') . $id] ?? $trk; ?>
<label class="cu-ch"><input type="checkbox" name="parcels[]" value="<?= $id ?>"<?= $pre === $id && ($preM === '' || $preM === $m) ? ' checked' : '' ?>><?= sl_cuArt($t) ?><span class="tx"><b><?= h($t) ?></b><small><?= $t === $trk ? ($m === "sea" ? "By sea" : "By air") : h($trk) ?></small></span><i class="cu-tk sq" aria-hidden="true"><i class="ic i-check"></i></i></label><?php endforeach; ?></div><?php endforeach; ?></section>
<section class="cu-dvm" aria-label="Where to"><div id="dl-map" class="dl-map" role="region" aria-label="Map: tap the place"></div>
<div class="cu-fl cu-dvt"><?php if (!empty($d['savedLocations'])): ?><label class="rowx"><i class="ic i-home" aria-hidden="true"></i><select class="cu-sel" data-dl-saved aria-label="A saved place"><option value="">My saved places</option><?php foreach ($d['savedLocations'] as $s): ?><option value="<?= h($s->place_id) ?>" data-name="<?= h($s->contact_name) ?>" data-phone="<?= h($s->contact_phone) ?>" data-instructions="<?= h($s->instructions) ?>"><?= h($s->label . ', ' . $s->address) ?></option><?php endforeach; ?></select></label><?php endif; ?><div id="dl-place-search"></div></div>
<button type="button" class="mx-ib cu-dvl" id="dl-locate" aria-label="Where I am now"><i class="ic i-pin" aria-hidden="true"></i></button>
<div class="cu-fl cu-dvb"><div id="dl-map-error" class="note bad" role="alert" hidden></div><div class="rowx"><span class="gi"><i class="ic i-pin" aria-hidden="true"></i></span><b id="dl-location" role="status" style="font-weight:600;min-width:0">Tap the map or search a place</b></div><input class="cu-in" name="instructions" maxlength="500" placeholder="Gate, landmark or floor" aria-label="Gate, landmark or floor"></div></section>
<section class="pn scr cu-dv3" aria-label="Who gets it"><b class="cu-h3">Who gets it</b>
<label class="cu-fd"><span>Name</span><input class="cu-in" name="contact_name" maxlength="150" required autocomplete="name" value="<?= h(trim(($userData->fname ?? '') . ' ' . ($userData->lname ?? ''))) ?>"></label>
<label class="cu-fd"><span>Phone for the rider</span><input class="cu-in" type="tel" inputmode="tel" name="contact_phone" required maxlength="30" autocomplete="tel" value="<?= h($userData->phone ?? '') ?>"></label>
<a class="lk" href="customer_workspace.php">My saved places<i class="ic ic-sm i-right" aria-hidden="true"></i></a>
<div class="cu-end"><div class="stp"><div class="now"><i><i class="ic ic-sm i-tag" aria-hidden="true"></i></i><div><b>You see the price</b></div></div><div><i><i class="ic ic-sm i-check" aria-hidden="true"></i></i><div><b>You approve it</b></div></div><div><i><i class="ic ic-sm i-truck" aria-hidden="true"></i></i><div><b>A rider brings it</b></div></div></div><button type="submit" class="tbtn pri wide" id="dl-quote-button" disabled>Get the price</button></div></section></form>
<?php if ($rep): ?><div data-dl-repeat data-place="<?= h($rep->place_id) ?>" data-name="<?= h($rep->contact_name) ?>" data-phone="<?= h($rep->contact_phone) ?>" data-instructions="<?= h($rep->instructions) ?>" hidden></div><?php endif; ?>
<div id="dl-map-config" hidden data-browser-key="<?= h(getenv('CDP_GOOGLE_MAPS_BROWSER_KEY') ?: $c['browser_key']) ?>" data-country="<?= h($c['country']) ?>" data-origin="<?= h($c['origin_place_id']) ?>"></div><?php endif; ?></main>
