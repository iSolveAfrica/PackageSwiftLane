<?php
/**
 * M-DelivZones: the areas with a fixed delivery price. Saves through ajax/sl/delivery_settings_ajax.php (op zone and
 * zone_delete). Drawing on the map uses the editor of the web page (dataJs/sl/delivery_zones_map.js) and needs the Google
 * browser key; without it the zones are drawn here from their real numbers and edited as a circle or a list of places.
 * Left out: an extra price per parcel and a delivery time per zone; zones do not have them.
 */
include __DIR__ . '/_ds.php';
echo sl_phoneTop('Delivery zones', 'Areas and prices', ['back' => 'delivery_dispatch.php'], sl_deskMore(array_merge(ds_links('zones', $user), !sl_phoneMayOpen('delivery_settings.php') ? [] : [['icon' => 'sliders', 'label' => 'All delivery settings', 'href' => 'delivery_settings.php']])));
?>
<main class="mx-body" id="sl-main" tabindex="-1">
<?php if (!$d['ready']): ?><?= sl_mxEmpty('pin', 'Deliveries are not set up yet', 'The database needs an upgrade first. Ask your administrator.', 'Back to the menu', 'menu.php') ?></main><?php return; endif;
$c = $d['config']; $Z = $d['js']; $cur = (string) $c['currency']; $key = $d['mapKey'] !== '';
if ($key) $slPhone['scripts'][] = 'dataJs/sl/delivery_zones_map.js';
$col = ['#5b3df5', '#0f9d76', '#e8590c', '#1c7ed6', '#c2255c', '#7048e8', '#2b8a3e', '#d9480f', '#0c8599', '#9c36b5']; // same order as the map editor, so a dot matches its area
$kind = fn($z) => $z['polygon'] ? count($z['polygon']) . ' points' : ($z['radius'] ? rtrim(rtrim(number_format($z['radius'], 2), '0'), '.') . ' km around a point' : 'Named places');
$modes = ['zone' => 'By zone', 'kilometre' => 'By distance', 'package' => 'By parcel', 'direct' => 'Direct (the office sets it)'];
/* the areas as a plain drawing, north up, no streets */
$shapes = []; $lat = $lng = [];
foreach ($Z as $i => $z) {
    if ($z['polygon']) { foreach ($z['polygon'] as $p) { $lat[] = (float) $p[0]; $lng[] = (float) $p[1]; } $shapes[] = $i; }
    elseif ($z['radius'] && $z['lat'] !== null) { $dy = $z['radius'] / 111.32; $dx = $dy / max(0.1, cos(deg2rad($z['lat']))); array_push($lat, $z['lat'] - $dy, $z['lat'] + $dy); array_push($lng, $z['lng'] - $dx, $z['lng'] + $dx); $shapes[] = $i; }
}
?>
<section class="mx-card mx-intro"><b><?= $key ? 'Draw your delivery zones' : 'Your delivery zones' ?></b><p><?= $key ? 'Drag a box or draw around an area, set the price and save. Tap a zone in the list to change or move it.' : 'A customer inside a zone pays its price. Drawing on a map needs a Google Maps key; until then, set a zone as a circle or by place names.' ?></p></section>
<div class="ds-map">
<?php if ($key): ?>
<div id="dz-config" data-browser-key="<?= h($d['mapKey']) ?>" data-country="<?= h($c['country']) ?>" data-currency="<?= h($cur) ?>" hidden></div>
<script type="application/json" id="dz-zones"><?= json_encode($Z, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
<section class="dz-map"><div id="dz-map" aria-label="Map of the delivery zones"></div><div class="dz-tools" role="group" aria-label="Drawing tools"><?php foreach (['box' => ['expand', 'Box'], 'free' => ['edit', 'Draw'], 'pan' => ['pin', 'Move']] as $k => [$ic, $l]): ?><button type="button" data-dz-tool="<?= $k ?>" aria-pressed="false"><i class="ic ic-sm i-<?= $ic ?>" aria-hidden="true"></i><?= $l ?></button><?php endforeach; ?></div><div class="dz-hint" data-dz-hint aria-live="polite">Choose Box or Draw, then drag across the map.</div></section>
<?php elseif ($shapes):
    $mid = array_sum($lat) / count($lat); $kx = cos(deg2rad($mid));
    $span = max((max($lng) - min($lng)) * $kx / 344, (max($lat) - min($lat)) / 204, 1e-6);
    $cx = (max($lng) + min($lng)) / 2; $cy = (max($lat) + min($lat)) / 2;
    $X = fn($v) => round(180 + ($v - $cx) * $kx / $span, 1); $Y = fn($v) => round(110 - ($v - $cy) / $span, 1); $txt = ''; ?>
<section class="dz-map"><svg viewBox="0 0 360 220" role="img" aria-label="Drawing of the delivery zones, north is up"><?php foreach ($shapes as $i): $z = $Z[$i]; $f = $col[$i % 10]; $o = $z['active'] ? '.2' : '.06';
    if ($z['polygon']) { $la = array_column($z['polygon'], 0); $ln = array_column($z['polygon'], 1); $px = $X((max($ln) + min($ln)) / 2); $py = $Y((max($la) + min($la)) / 2); ?><polygon points="<?= h(implode(' ', array_map(fn($p) => $X((float) $p[1]) . ',' . $Y((float) $p[0]), $z['polygon']))) ?>" fill="<?= $f ?>" fill-opacity="<?= $o ?>" stroke="<?= $f ?>" stroke-width="2"></polygon><?php }
    else { $px = $X($z['lng']); $py = $Y($z['lat']); ?><circle cx="<?= $px ?>" cy="<?= $py ?>" r="<?= round($z['radius'] / 111.32 / $span, 1) ?>" fill="<?= $f ?>" fill-opacity="<?= $o ?>" stroke="<?= $f ?>" stroke-width="2"></circle><?php }
    $l = $cur . ' ' . rtrim(rtrim($z['fee'], '0'), '.'); $wd = strlen($l) * 7 + 16; $txt .= '<rect class="lb" x="' . round($px - $wd / 2, 1) . '" y="' . round($py - 11, 1) . '" width="' . $wd . '" height="22" rx="11"></rect><text x="' . $px . '" y="' . round($py + 4, 1) . '" text-anchor="middle">' . h($l) . '</text>';
endforeach; echo $txt; ?></svg><div class="dz-hint">A drawing of the areas, not a street map. North is up.</div></section>
<?php endif; ?>
</div>
<?php if (!$key): ?><div class="mx-btns"><button type="button" class="mx-btn" data-ds-new><i class="ic ic-sm i-plus" aria-hidden="true"></i>New zone</button></div><?php endif; ?>
<form class="mx-card ds-card" data-sl-form data-sl-reload method="post" action="ajax/sl/delivery_settings_ajax.php" data-dz-form hidden><input type="hidden" name="op" value="zone"><input type="hidden" name="id" value="0"><input type="hidden" name="polygon" value=""><input type="hidden" name="agency_id" value="0">
<h2 data-dz-title tabindex="-1" style="margin:0">New zone</h2><p class="mx-note" data-dz-size></p>
<div class="mx-two"><label class="mx-f"><small>Zone name</small><input class="mx-in" name="name" maxlength="100" required autocomplete="off"></label><label class="mx-f"><small>Price (<?= h($cur) ?>)</small><input class="mx-in" name="fee" inputmode="decimal" pattern="\d{1,6}(\.\d{1,2})?" title="A price such as 35.00" required autocomplete="off"></label></div>
<label class="mx-f"><small>Places in this zone, with commas</small><input class="mx-in" name="city_match" maxlength="500" autocomplete="off"></label>
<details<?= $key ? '' : ' open' ?> data-ds-circle><summary class="ds-sum">Circle around a point<i class="ic ic-sm i-down" aria-hidden="true"></i></summary><div class="ds-adv"><div class="mx-two"><label class="mx-f"><small>Latitude</small><input class="mx-in" name="lat" inputmode="text" autocomplete="off"></label><label class="mx-f"><small>Longitude</small><input class="mx-in" name="lng" inputmode="text" autocomplete="off"></label></div><label class="mx-f"><small>Size from the centre (km)</small><input class="mx-in" name="radius_km" inputmode="decimal" autocomplete="off"></label><button type="button" class="mx-btn sec" data-ds-here>Use where I am now</button></div></details>
<details><summary class="ds-sum">Rider and order<i class="ic ic-sm i-down" aria-hidden="true"></i></summary><div class="ds-adv"><label class="mx-f"><small>Preferred rider</small><select class="mx-in mx-inp" name="driver_id"><option value="0">Dispatch chooses</option><?php foreach ($d['riders'] as $r): ?><option value="<?= (int) $r->id ?>"><?= h($r->name) ?></option><?php endforeach; ?></select></label><label class="mx-f"><small>Order when zones overlap (lower wins)</small><input class="mx-in" type="number" name="priority" min="0" max="9999" value="100"></label></div></details>
<label class="ds-pick mx-row" style="padding:0"><input type="checkbox" name="active" value="1" checked><span class="mx-rm"><b>Zone in use</b><small>Off: customers here are not priced by it</small></span><span class="dp-cb"><i class="ic ic-sm i-check" aria-hidden="true"></i></span></label>
<div class="mx-btns"><button class="mx-btn" type="submit">Save zone</button><button class="mx-btn sec" type="button" data-dz-cancel>Cancel</button><button class="mx-btn bad" type="button" data-dz-delete data-sl-action="ajax/sl/delivery_settings_ajax.php" data-p-op="zone_delete" data-p-id="0" data-sl-reload data-sl-confirm="Delete this zone? Customers there will no longer get its price. A zone that a delivery already used is switched off instead." hidden>Delete zone</button></div>
</form>
<div class="mx-sec"><h2>Zones</h2><small><?= count($Z) ?></small></div>
<?php if ($Z): ?><section class="mx-card mx-list ds-w"><?php foreach ($Z as $i => $z): ?><button type="button" class="mx-row ds-row" data-dz-pick="<?= $z['id'] ?>" data-zone="<?= h(json_encode($z)) ?>"><span class="dz-dot" style="background:<?= $col[$i % 10] ?>"></span><span class="mx-rm"><b><?= h($z['name']) ?></b><small><?= h($kind($z) . ' · ' . ds_n($d['uses'][$z['id']] ?? 0, 'delivery', 'deliveries')) ?></small></span><span class="mx-rr"><b><?= h($cur . ' ' . $z['fee']) ?></b><small><?= $z['active'] ? 'Edit' : 'Not in use' ?></small></span></button><?php endforeach; ?></section>
<?php else: ?><?= sl_mxEmpty('pin', 'No zones yet', !empty($c['direct_fallback']) ? 'Until you add one, the office prices each request.' : 'Add one so customers can get a price.') ?><?php endif; ?>
<div class="mx-sec"><h2>Rules</h2><?php if (sl_phoneMayOpen('delivery_settings.php')): ?><a href="delivery_settings.php">Change</a><?php endif; ?></div>
<section class="mx-card mx-kv">
  <div><span><i class="ic ic-sm i-tag" aria-hidden="true"></i>Priced</span><b><?= h($modes[$c['default_mode']] ?? ucfirst((string) $c['default_mode'])) ?></b></div>
  <div><span><i class="ic ic-sm i-pin" aria-hidden="true"></i>Outside every zone</span><b><?= !empty($c['direct_fallback']) ? 'The office prices it' : 'Refused' ?></b></div>
  <div><span><i class="ic ic-sm i-clock" aria-hidden="true"></i>A price is held</span><b><?= (int) $c['quote_hours'] ?> hours</b></div>
  <div><span><i class="ic ic-sm i-user" aria-hidden="true"></i>Rider share</span><b><?= h(rtrim(rtrim(number_format((float) $c['rider_pct'], 2), '0'), '.')) ?>%</b></div>
  <div><span><i class="ic ic-sm i-dollar" aria-hidden="true"></i>Minimum price</span><b><?= h(dl_money((int) $c['minimum_cents'], $cur)) ?></b></div>
  <div><span><i class="ic ic-sm i-route" aria-hidden="true"></i>Per km, by distance</span><b><?= h(dl_money((int) $c['per_km_cents'], $cur)) ?></b></div>
</section>
<section class="mx-card mx-list"><?= sl_mxRow('tag', 'Price requests waiting', $d['toPrice'] ? $d['toPrice'] . ' need a direct price' : 'None waiting', ds_ch(), 'delivery_prices.php') ?><?php if ($m = sl_deskPage('rfees')): ?><?= sl_mxRow('truck', 'Rider fees', 'What riders are paid', ds_ch(), $m) ?><?php endif; ?></section>
</main>
