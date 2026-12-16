<?php
/**
 * MapsSettings - Settings > Maps & addresses. Data: maps_settings.php (helpers/sl_maps.php).
 * Writes: ajax/sl/maps_settings_ajax.php. Live preview: dataJs/sl/maps_settings.js (assets/swiftlane/slmaps.js).
 */
if (!isset($d)) { $d = []; }
$c = $d['c']; $ch = $d['choices'];
$sel = function (string $name, array $opts, string $cur) {
    $o = '';
    foreach ($opts as $k => $l) $o .= '<option value="' . h($k) . '"' . ($k === $cur ? ' selected' : '') . '>' . h($l) . '</option>';
    return '<span class="sl-sel native"><select name="' . h($name) . '" data-ms="' . h($name) . '">' . $o . '</select><i class="ic ic-sm i-down" aria-hidden="true"></i></span>';
};
?>
<div class="sl-head"><div><h1 class="sl-title">Maps &amp; addresses</h1><p class="sl-lede">One mapping system for the whole platform: choose Google Maps or OpenStreetMap, how maps look and where they open. Route planning, rider routes, tracking, deliveries and address fields all follow these settings.</p></div></div>
<?php if ($c['providerSet'] === 'google' && $c['browserKey'] === ''): ?><div class="sl-card" style="border-color:var(--amber-ink,#b7791f)"><b class="fw5">Google Maps is chosen but no browser key is saved.</b> <span class="mut">Maps show OpenStreetMap until you add one.</span></div><?php endif; ?>
<form class="ms" data-sl-form data-sl-reload action="ajax/sl/maps_settings_ajax.php" method="post" autocomplete="off" id="ms-form">
<input type="hidden" name="op" value="save"><input type="hidden" name="map_prefs" value="1">
<div class="ms-grid">
<div class="col g16">
  <section class="sl-card col g12"><h2 class="sl-ct">Map provider</h2>
    <div class="ms-prov">
      <?php foreach ($ch['provider'] as $k => $l): ?><label class="ms-opt"><input type="radio" name="provider" value="<?= h($k) ?>" data-ms="provider"<?= $c['providerSet'] === $k ? ' checked' : '' ?>><span class="ms-opt-b"><b><?= h($l) ?></b><small><?= $k === 'google' ? 'Google road, satellite and terrain maps, live traffic. Needs an API key (billed by Google above the free monthly credit).' : 'Free community maps, no key. Several styles. Fair-use limits apply to the public tile servers.' ?></small></span></label><?php endforeach; ?>
    </div></section>

  <section class="sl-card col g12" data-ms-when="google"><div class="row between wrap g8"><h2 class="sl-ct">Google API keys</h2><a class="sm" href="https://console.cloud.google.com/google/maps-apis/credentials" target="_blank" rel="noopener">Google Cloud console <i class="ic ic-sm i-right" aria-hidden="true"></i></a></div>
    <div class="grid cols2" style="gap:12px">
      <label class="sl-field"><span class="sl-lab">Browser key <?= $d['browserMask'] ? '· saved ' . h($d['browserMask']) : '' ?></span><input class="sl-in mono" type="password" name="google_browser_key" placeholder="<?= $d['envBrowser'] ? 'Set by the server (environment)' : ($d['browserMask'] ? 'Leave empty to keep the saved key' : 'AIza…') ?>"<?= $d['envBrowser'] ? ' disabled' : '' ?>><span class="sl-note">Maps JavaScript API + Places API. Restrict it to your web addresses. Type <b>-</b> to remove it.</span></label>
      <label class="sl-field"><span class="sl-lab">Server key <?= $d['serverMask'] ? '· saved ' . h($d['serverMask']) : '' ?></span><input class="sl-in mono" type="password" name="google_server_key" placeholder="<?= $d['envServer'] ? 'Set by the server (environment)' : ($d['serverMask'] ? 'Leave empty to keep the saved key' : 'AIza…') ?>"<?= $d['envServer'] ? ' disabled' : '' ?>><span class="sl-note">Geocoding API + Routes API, used only on the server (delivery prices, route planning). Never sent to browsers.</span></label>
    </div>
    <div class="row g8 wrap"><button type="button" class="sl-btn ghost sm" data-sl-action="ajax/sl/maps_settings_ajax.php" data-p-op="test"><i class="ic ic-sm i-check" aria-hidden="true"></i>Test server key</button><span class="mut sm">The browser key is tested by the preview on this page.</span></div>
  </section>

  <section class="sl-card col g12"><h2 class="sl-ct">How maps look</h2>
    <div class="grid cols2" style="gap:12px" data-ms-when="google">
      <label class="sl-field"><span class="sl-lab">Google map type</span><?= $sel('google_type', $ch['google_type'], $c['googleType']) ?></label>
      <label class="sl-field"><span class="sl-lab">Google theme</span><?= $sel('google_theme', $ch['google_theme'], $c['googleTheme']) ?><span class="sl-note">Themes apply to road maps.</span></label>
      <label class="row g8 sm"><input type="checkbox" name="google_traffic" value="1" data-ms="google_traffic"<?= $c['traffic'] ? ' checked' : '' ?>> Show live traffic</label>
    </div>
    <div class="grid cols2" style="gap:12px" data-ms-when="osm">
      <label class="sl-field"><span class="sl-lab">OpenStreetMap style</span><?= $sel('osm_style', $ch['osm_style'], $c['osmStyle']) ?></label>
    </div>
  </section>

  <section class="sl-card col g12"><div class="row between wrap g8"><h2 class="sl-ct">What the map shows</h2><span class="mut sm" data-ms-when="osm">OpenStreetMap maps are fixed pictures: these apply when Google Maps is chosen.</span></div>
    <div class="ms-checks"><?php foreach ($d['layers'] as $k => $l): ?><label class="ms-check"><input type="checkbox" name="show_<?= h($k) ?>" value="1" data-ms="show_<?= h($k) ?>"<?= !empty($c['layers'][$k]) ? ' checked' : '' ?>><span><b><?= h($l[0]) ?></b><small><?= h($l[1]) ?></small></span></label><?php endforeach; ?></div>
  </section>

  <section class="sl-card col g12"><h2 class="sl-ct">Map controls</h2><div class="mut sm">What people can do on every map in the platform: staff pages, the customer app and public tracking.</div>
    <div class="ms-checks"><?php foreach ($d['controls'] as $k => $l): ?><label class="ms-check"><input type="checkbox" name="ctl_<?= h($k) ?>" value="1" data-ms="ctl_<?= h($k) ?>"<?= !empty($c['controls'][$k]) ? ' checked' : '' ?>><span><b><?= h($l[0]) ?></b><?= $l[1] !== '' ? '<small>' . h($l[1]) . '</small>' : '' ?></span></label><?php endforeach; ?></div>
    <div class="grid cols3" style="gap:12px">
      <label class="sl-field"><span class="sl-lab">Farthest zoom out</span><input class="sl-in mono" type="number" min="2" max="21" name="min_zoom" value="<?= (int) $c['minZoom'] ?>" data-ms="min_zoom"><span class="sl-note">2 = whole world</span></label>
      <label class="sl-field"><span class="sl-lab">Closest zoom in</span><input class="sl-in mono" type="number" min="2" max="21" name="max_zoom" value="<?= (int) $c['maxZoom'] ?>" data-ms="max_zoom"><span class="sl-note">18 = street, 21 = building</span></label>
      <label class="sl-field"><span class="sl-lab">Keep maps within (km)</span><input class="sl-in mono" type="number" min="0" max="5000" name="bounds_km" value="<?= (int) $c['boundsKm'] ?>" data-ms="bounds_km"><span class="sl-note">Of the opening point below. 0 = no limit</span></label>
    </div>
  </section>

  <section class="sl-card col g12"><h2 class="sl-ct">Where maps open</h2><div class="mut sm">Used when a map has nothing of its own to show. Move the preview and press "Use preview" to copy its view.</div>
    <div class="grid cols3" style="gap:12px">
      <label class="sl-field"><span class="sl-lab">Latitude</span><input class="sl-in mono" name="center_lat" value="<?= h((string) $c['lat']) ?>" data-ms="center_lat" inputmode="decimal" required></label>
      <label class="sl-field"><span class="sl-lab">Longitude</span><input class="sl-in mono" name="center_lng" value="<?= h((string) $c['lng']) ?>" data-ms="center_lng" inputmode="decimal" required></label>
      <label class="sl-field"><span class="sl-lab">Zoom (2 world – 18 street)</span><input class="sl-in mono" type="number" min="2" max="18" name="zoom" value="<?= (int) $c['zoom'] ?>" data-ms="zoom" required></label>
    </div>
    <div><button type="button" class="sl-btn ghost sm" id="ms-use-view"><i class="ic ic-sm i-pin" aria-hidden="true"></i>Use preview</button></div>
  </section>

  <section class="sl-card col g12"><h2 class="sl-ct">Addresses</h2><div class="mut sm">Address fields suggest real places as you type and fill in the city, region, country and map position.</div>
    <div class="grid cols2" style="gap:12px">
      <label class="sl-field"><span class="sl-lab">Suggestions from</span><?= $sel('address_provider', $ch['address_provider'], $c['addressProviderSet']) ?></label>
      <label class="sl-field"><span class="sl-lab">Limit suggestions to country</span><input class="sl-in mono" name="address_country" maxlength="2" value="<?= h($d['country']) ?>" placeholder="GH" style="text-transform:uppercase"><span class="sl-note">Two-letter code, e.g. GH. Empty: worldwide.</span></label>
    </div>
    <label class="sl-field"><span class="sl-lab">Try it</span><input class="sl-in" data-sl-address id="ms-addr-try" placeholder="Type an address, e.g. Kotoka Airport"><span class="sl-note mono" id="ms-addr-out"></span></label>
  </section>

  <section class="sl-card col g12"><h2 class="sl-ct">Tracking</h2>
    <label class="row g8"><input type="checkbox" name="tracking_real" value="1"<?= $c['trackingReal'] ? ' checked' : '' ?>> Show shipments on the real map in the live tracking console and on consolidation routes</label>
    <div class="mut sm">Shipment tracking pages, the public tracking page, route planning and rider routes always use the map chosen above. Delivery requests always use Google Maps, because delivery prices are worked out from Google-verified addresses.</div>
  </section>
  <div class="row g8"><button class="sl-btn" type="submit"><i class="ic ic-sm i-check" aria-hidden="true"></i>Save map settings</button></div>
</div>

<aside class="ms-side col g12"><section class="sl-card col g12 ms-prev-card"><div class="row between"><h2 class="sl-ct">Preview</h2><span class="mut sm" id="ms-prev-what"></span></div>
  <div id="ms-preview" class="ms-preview" aria-label="Map preview"></div>
  <div class="mut sm" id="ms-prev-note">Changes show here before you save. A new Google key is used after saving.</div></section></aside>
</div>
</form>
<script type="application/json" id="ms-data"><?= json_encode(['key' => $c['browserKey'], 'tiles' => array_map(fn($t) => ['url' => $t[0], 'attr' => $t[1], 'max' => $t[2], 'sub' => $t[3]], $d['tiles']), 'styles' => $d['styles'], 'layerRules' => array_map(fn($l) => $l[3], $d['layers']), 'sat' => ['url' => $d['tiles']['satellite'][0], 'attr' => $d['tiles']['satellite'][1], 'max' => $d['tiles']['satellite'][2], 'sub' => $d['tiles']['satellite'][3]]], JSON_HEX_TAG | JSON_UNESCAPED_SLASHES) ?></script>
