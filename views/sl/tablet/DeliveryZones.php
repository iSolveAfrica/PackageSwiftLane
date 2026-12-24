<?php
/**
 * T-Delivery, zones: delivery_zones.php, $d = ds_zonesData() (views/sl/data/dispatch_screens.php). Saves through
 * ajax/sl/delivery_settings_ajax.php (zone, zone_delete). With the Google browser key the areas are drawn on the map with
 * dataJs/sl/delivery_zones_map.js; without it dataJs/sl/phone/delivery_desk.js fills the same form.
 */
require_once __DIR__ . '/_delivery.php';
$Z = $d['js'] ?? [];
echo sl_opDelTop('zones', sl_opN(count(array_filter($Z, fn($z) => $z['active'])), 'zone') . ' in use', $user);
if (!$d['ready']) { echo sl_opNotReady(); return; }
$c = $d['config']; $cur = (string) $c['currency']; $key = $d['mapKey'] !== '';
$slPhone['scripts'][] = 'dataJs/sl/phone/delivery_desk.js'; if ($key) $slPhone['scripts'][] = 'dataJs/sl/delivery_zones_map.js';
$col = ['#5b3df5', '#0f9d76', '#e8590c', '#1c7ed6', '#c2255c', '#7048e8', '#2b8a3e', '#d9480f', '#0c8599', '#9c36b5']; // the order of the map editor
$kind = fn($z) => $z['polygon'] ? 'Drawn area' : ($z['radius'] ? rtrim(rtrim(number_format($z['radius'], 2), '0'), '.') . ' km around a point' : 'Named places');
$shape = []; $lat = $lng = [];
foreach ($Z as $i => $z) {
    if ($z['polygon']) { foreach ($z['polygon'] as $p) { $lat[] = (float) $p[0]; $lng[] = (float) $p[1]; } $shape[] = $i; }
    elseif ($z['radius'] && $z['lat'] !== null) { $dy = $z['radius'] / 111.32; $dx = $dy / max(.1, cos(deg2rad($z['lat']))); array_push($lat, $z['lat'] - $dy, $z['lat'] + $dy); array_push($lng, $z['lng'] - $dx, $z['lng'] + $dx); $shape[] = $i; }
}
$modes = ['zone' => 'By zone', 'kilometre' => 'By distance', 'package' => 'By parcel', 'direct' => 'By the office'];
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-centres.css')) ?>"><link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-dispatch.css')) ?>">
<main class="tc fit"><div class="op-live op-rte op-zn">
<section class="pn tl op-l1" aria-label="Zones"><div class="ph in"><h2>Zones</h2><?php if (!$key): ?><button type="button" class="lk" data-ds-new>New zone</button><?php endif; ?></div><div class="rows"><?php foreach ($Z as $i => $z): $n = $d['uses'][$z['id']] ?? 0; ?><button type="button" class="lr" data-dz-pick="<?= $z['id'] ?>" data-zone="<?= h(json_encode($z)) ?>"><span class="dz-dot" style="background:<?= $col[$i % 10] ?>"></span><span class="tx"><b><?= h($z['name']) ?></b><small><?= h($z['active'] ? $kind($z) . ' · ' . $n . ' used' : 'Not in use') ?></small></span><span class="rt"><b><?= h(preg_replace('/\.00$/', '', sl_moneyFmt((float) $z['fee'], $cur, 2))) ?></b></span></button><?php endforeach; ?><?php if (!$Z): ?><div class="none"><i class="ic i-pin" aria-hidden="true"></i><b>No zones yet</b></div><?php endif; ?></div></section>
<section class="pn op-l2 ds-map" aria-label="Map"><?php if ($key): ?><div id="dz-config" data-browser-key="<?= h($d['mapKey']) ?>" data-country="<?= h($c['country']) ?>" data-currency="<?= h($cur) ?>" hidden></div><script type="application/json" id="dz-zones"><?= json_encode($Z, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
<div class="dz-map op-zmap"><div id="dz-map" aria-label="Map of the delivery zones"></div><div class="dz-tools" role="group" aria-label="Drawing"><?php foreach (['box' => ['expand', 'Box'], 'free' => ['edit', 'Draw'], 'pan' => ['pin', 'Move']] as $k => [$ic, $l]): ?><button type="button" data-dz-tool="<?= $k ?>" aria-pressed="false"><i class="ic ic-sm i-<?= $ic ?>" aria-hidden="true"></i><?= $l ?></button><?php endforeach; ?></div><div class="dz-hint" data-dz-hint aria-live="polite">Choose Box or Draw, then drag across the map.</div></div>
<?php elseif ($shape): $kx = cos(deg2rad(array_sum($lat) / count($lat))); $W = 600; $H = 520;
$span = max((max($lng) - min($lng)) * $kx / ($W - 40), (max($lat) - min($lat)) / ($H - 40), 1e-6); $cx = (max($lng) + min($lng)) / 2; $cy = (max($lat) + min($lat)) / 2;
$X = fn($v) => round($W / 2 + ($v - $cx) * $kx / $span, 1); $Y = fn($v) => round($H / 2 - ($v - $cy) / $span, 1); $txt = ''; ?>
<svg class="op-zsvg" viewBox="0 0 <?= $W ?> <?= $H ?>" role="img" aria-label="Drawing of the delivery zones, north is up"><?php foreach ($shape as $i): $z = $Z[$i]; $f = $col[$i % 10]; $o = $z['active'] ? '.2' : '.06';
if ($z['polygon']) { $la = array_column($z['polygon'], 0); $ln = array_column($z['polygon'], 1); $px = $X((max($ln) + min($ln)) / 2); $py = $Y((max($la) + min($la)) / 2); echo '<polygon points="' . h(implode(' ', array_map(fn($p) => $X((float) $p[1]) . ',' . $Y((float) $p[0]), $z['polygon']))) . '" fill="' . $f . '" fill-opacity="' . $o . '" stroke="' . $f . '" stroke-width="2.5"/>'; }
else { $px = $X($z['lng']); $py = $Y($z['lat']); echo '<circle cx="' . $px . '" cy="' . $py . '" r="' . round($z['radius'] / 111.32 / $span, 1) . '" fill="' . $f . '" fill-opacity="' . $o . '" stroke="' . $f . '" stroke-width="2.5"/>'; }
$l = preg_replace('/\.00$/', '', sl_moneyFmt((float) $z['fee'], $cur, 2)); $wd = strlen($l) * 9 + 20; $txt .= '<rect class="lb" x="' . round($px - $wd / 2, 1) . '" y="' . round($py - 14, 1) . '" width="' . $wd . '" height="28" rx="14"/><text x="' . $px . '" y="' . round($py + 5, 1) . '" text-anchor="middle">' . h($l) . '</text>'; endforeach; echo $txt; ?></svg>
<?php else: ?><div class="none" style="margin:auto"><i class="ic i-map" aria-hidden="true"></i><b>No area drawn yet</b></div><?php endif; ?></section>
<section class="pn scr op-l3 op-show" aria-label="Zone"><form class="op-fm op-zf" data-sl-form data-sl-reload method="post" action="ajax/sl/delivery_settings_ajax.php" data-dz-form hidden><input type="hidden" name="op" value="zone"><input type="hidden" name="id" value="0"><input type="hidden" name="polygon" value=""><input type="hidden" name="agency_id" value="0">
<div><h2 data-dz-title tabindex="-1">New zone</h2><small data-dz-size></small></div>
<div class="op-two2"><label class="fld"><span>Name</span><input name="name" maxlength="100" required autocomplete="off"></label><label class="fld"><span>Price, <?= h($cur) ?></span><input name="fee" inputmode="decimal" pattern="\d{1,6}(\.\d{1,2})?" title="A price such as 35.00" required autocomplete="off"></label></div>
<label class="fld"><span>Places, with commas</span><input name="city_match" maxlength="500" autocomplete="off"></label>
<div class="op-two2"><label class="fld"><span>Latitude</span><input name="lat" autocomplete="off"></label><label class="fld"><span>Longitude</span><input name="lng" autocomplete="off"></label><label class="fld"><span>Km around it</span><input name="radius_km" inputmode="decimal" autocomplete="off"></label><button type="button" class="tbtn" style="align-self:end" data-ds-here><i class="ic i-pin" aria-hidden="true"></i>I am here</button></div>
<div class="op-two2"><label class="fld"><span>Rider</span><select name="driver_id"><option value="0">Dispatch chooses</option><?php foreach ($d['riders'] as $r): ?><option value="<?= (int) $r->id ?>"><?= h($r->name) ?></option><?php endforeach; ?></select></label><label class="fld"><span>Order, lower wins</span><input type="number" name="priority" min="0" max="9999" value="100"></label></div>
<label class="op-sw"><span>Zone in use</span><input type="checkbox" role="switch" name="active" value="1" checked></label>
<button type="submit" class="tbtn pri wide">Save zone</button><div class="op-two2"><button type="button" class="tbtn" data-dz-cancel>Cancel</button><button type="button" class="tbtn bad" data-dz-delete data-sl-action="ajax/sl/delivery_settings_ajax.php" data-p-op="zone_delete" data-p-id="0" data-sl-reload data-sl-confirm="Delete this zone? A zone that a delivery already used is switched off instead." hidden>Delete</button></div></form>
<div class="op-in op-zr"><div class="ph"><h2>Rules</h2><?php if (sl_phoneMayOpen('delivery_settings.php')): ?><a class="lk" href="delivery_settings.php">Change</a><?php endif; ?></div><div class="kv"><div><small>Priced</small><b><?= h($modes[$c['default_mode']] ?? ucfirst((string) $c['default_mode'])) ?></b></div><div><small>Outside every zone</small><b><?= !empty($c['direct_fallback']) ? 'The office prices it' : 'Refused' ?></b></div><div><small>A price holds</small><b><?= (int) $c['quote_hours'] ?> hours</b></div><div><small>Rider share</small><b><?= h(rtrim(rtrim(number_format((float) $c['rider_pct'], 2), '0'), '.')) ?>%</b></div><div><small>Lowest price</small><b><?= h(dl_money((int) $c['minimum_cents'], $cur)) ?></b></div><div><small>Per km</small><b><?= h(dl_money((int) $c['per_km_cents'], $cur)) ?></b></div></div><?php if ($d['toPrice']): ?><a class="note" href="delivery_prices.php"><i class="ic i-tag" aria-hidden="true"></i><?= sl_opN($d['toPrice'], 'request') ?> to price</a><?php endif; ?></div></section>
</div></main>
