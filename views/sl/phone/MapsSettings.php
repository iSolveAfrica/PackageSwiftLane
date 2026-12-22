<?php
/**
 * M-MapsSet: Settings › Maps & addresses. Same $d as the web MapsSettings (maps_settings.php, helpers/sl_maps.php)
 * and the same form: field names and op=save to ajax/sl/maps_settings_ajax.php; "Test server key" is the web
 * page's op=test action; the preview is the real map (dataJs/sl/maps_settings.js over assets/swiftlane/slmaps.js).
 */
require_once CDP_ROOT . '/views/sl/data/dev_phone.php';
$slPhone['nav'] = 'staff';
$slPhone['tab'] = 'Menu';
$slPhone['scripts'][] = 'dataJs/sl/maps_settings.js';
$c = $d['c']; $ch = $d['choices'];
$sel = function (string $name, array $opts, string $cur): string {
    $o = '';
    foreach ($opts as $k => $l) $o .= '<option value="' . h($k) . '"' . ($k === $cur ? ' selected' : '') . '>' . h($l) . '</option>';
    return '<select class="mx-in" name="' . h($name) . '" data-ms="' . h($name) . '">' . $o . '</select>';
};
$blurb = ['google' => 'Road, satellite and terrain maps, live traffic. Needs an API key (billed by Google above the free monthly credit).', 'osm' => 'Free community maps, no key. Several styles. Fair-use limits apply to the public tile servers.'];
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-nd-dev.css')) ?>">
<?= sl_phoneTop('Maps & addresses', '', ['back' => sl_route('SettingsHub')], sl_phSetMore()) ?>
<form class="ms" data-sl-form data-sl-reload action="ajax/sl/maps_settings_ajax.php" method="post" autocomplete="off" id="ms-form" style="display:contents">
<input type="hidden" name="op" value="save">
<main class="mx-body ndp">
<p class="mx-note">One mapping system for the whole platform. Route planning, rider routes, tracking, deliveries and address fields all follow these settings.</p>
<?php if ($c['providerSet'] === 'google' && $c['browserKey'] === '' && !$d['envBrowser']): ?><div class="mx-ban warn"><i class="ic ic-sm i-alert" aria-hidden="true"></i><span>Google Maps is chosen but no browser key is saved. Maps show OpenStreetMap until you add one.</span></div><?php endif; ?>
<?= sl_mxSec('Map provider') ?>
<section class="nd-opts" role="radiogroup" aria-label="Map provider">
<?php foreach ($ch['provider'] as $k => $l): $on = $c['providerSet'] === $k; ?>
<label class="nd-opt<?= $on ? ' on' : '' ?>"><input type="radio" name="provider" value="<?= h($k) ?>" data-ms="provider"<?= $on ? ' checked' : '' ?>><i class="nd-rad" aria-hidden="true"></i><span class="mx-rm"><b><?= h($l) ?></b><small><?= h($blurb[$k] ?? '') ?></small></span></label>
<?php endforeach; ?>
</section>
<section class="mx-card" style="overflow:hidden"><div class="nd-map"><div id="ms-preview" aria-label="Map preview"></div></div><div class="nd-pad" style="padding-top:10px"><div class="nd-ch"><b style="font-size:13px">Preview</b><small id="ms-prev-what"></small></div><p class="nd-cs" id="ms-prev-note">Changes show here before you save. A new Google key is used after saving.</p></div></section>
<div data-ms-when="google">
<?= sl_mxSec('Google API keys', 'Cloud console', 'https://console.cloud.google.com/google/maps-apis/credentials') ?>
<section class="mx-card mx-form">
<label class="mx-f"><small>Browser key<?= $d['browserMask'] ? ' · saved ' . h($d['browserMask']) : '' ?></small><input class="mx-in mono" type="password" name="google_browser_key" placeholder="<?= $d['envBrowser'] ? 'Set by the server (environment)' : ($d['browserMask'] ? 'Leave empty to keep the saved key' : 'AIza…') ?>"<?= $d['envBrowser'] ? ' disabled' : '' ?>><small class="mx-fh">Maps JavaScript + Places. Restrict it to your web addresses. Type - to remove it.</small></label>
<label class="mx-f"><small>Server key<?= $d['serverMask'] ? ' · saved ' . h($d['serverMask']) : '' ?></small><input class="mx-in mono" type="password" name="google_server_key" placeholder="<?= $d['envServer'] ? 'Set by the server (environment)' : ($d['serverMask'] ? 'Leave empty to keep the saved key' : 'AIza…') ?>"<?= $d['envServer'] ? ' disabled' : '' ?>><small class="mx-fh">Geocoding + Routes, server only (delivery prices, route planning).</small></label>
<button type="button" class="mx-btn sec" data-sl-action="ajax/sl/maps_settings_ajax.php" data-p-op="test" style="cursor:pointer;font-family:inherit"><i class="ic ic-sm i-check" aria-hidden="true"></i>Test server key</button>
</section>
</div>
<?= sl_mxSec('How maps look') ?>
<section class="mx-card mx-form">
<div class="mx-two" data-ms-when="google"><label class="mx-f"><small>Google map type</small><?= $sel('google_type', $ch['google_type'], $c['googleType']) ?></label><label class="mx-f"><small>Google theme</small><?= $sel('google_theme', $ch['google_theme'], $c['googleTheme']) ?></label></div>
<div data-ms-when="osm"><label class="mx-f"><small>OpenStreetMap style</small><?= $sel('osm_style', $ch['osm_style'], $c['osmStyle']) ?></label></div>
</section>
<section class="mx-card mx-tgs" data-ms-when="google"><div class="mx-tg"><span class="mx-rm"><b>Show live traffic</b><small>Google Maps only</small></span><button type="button" class="mx-sw<?= $c['traffic'] ? ' on' : '' ?>" role="switch" aria-checked="<?= $c['traffic'] ? 'true' : 'false' ?>" aria-label="Show live traffic" data-input="#ms-traffic"></button><input type="hidden" name="google_traffic" id="ms-traffic" value="<?= $c['traffic'] ? '1' : '0' ?>" data-ms="google_traffic"></div></section>
<?= sl_mxSec('Where maps open') ?>
<section class="mx-card mx-form">
<div class="mx-two"><label class="mx-f"><small>Latitude</small><input class="mx-in mono" name="center_lat" value="<?= h((string) $c['lat']) ?>" data-ms="center_lat" inputmode="decimal" required></label><label class="mx-f"><small>Longitude</small><input class="mx-in mono" name="center_lng" value="<?= h((string) $c['lng']) ?>" data-ms="center_lng" inputmode="decimal" required></label></div>
<label class="mx-f"><small>Zoom (2 world – 18 street)</small><input class="mx-in mono" type="number" min="2" max="18" name="zoom" value="<?= (int) $c['zoom'] ?>" data-ms="zoom" inputmode="numeric" required></label>
<button type="button" class="mx-btn sec" id="ms-use-view" style="cursor:pointer;font-family:inherit"><i class="ic ic-sm i-pin" aria-hidden="true"></i>Use preview</button>
</section>
<?= sl_mxSec('Addresses') ?>
<section class="mx-card mx-form">
<label class="mx-f"><small>Suggestions from</small><?= $sel('address_provider', $ch['address_provider'], $c['addressProviderSet']) ?></label>
<label class="mx-f"><small>Limit suggestions to country</small><input class="mx-in mono" name="address_country" maxlength="2" value="<?= h($d['country']) ?>" placeholder="GH" style="text-transform:uppercase" autocapitalize="characters"><small class="mx-fh">Two-letter code. Empty: worldwide.</small></label>
<label class="mx-f"><small>Try it</small><input class="mx-in" data-sl-address id="ms-addr-try" placeholder="Type an address, e.g. Kotoka Airport"><small class="mx-fh mono" id="ms-addr-out"></small></label>
</section>
<?= sl_mxSec('Tracking') ?>
<section class="mx-card mx-tgs"><div class="mx-tg"><span class="mx-rm"><b>Real map in live tracking</b><small>Live tracking console and consolidation routes</small></span><button type="button" class="mx-sw<?= $c['trackingReal'] ? ' on' : '' ?>" role="switch" aria-checked="<?= $c['trackingReal'] ? 'true' : 'false' ?>" aria-label="Real map in live tracking" data-input="#ms-track"></button><input type="hidden" name="tracking_real" id="ms-track" value="<?= $c['trackingReal'] ? '1' : '0' ?>"></div></section>
<p class="mx-note">Delivery requests always use Google Maps, because delivery prices are worked out from Google-verified addresses.</p>
<div class="mx-btns"><button class="mx-btn" type="submit" style="border:0;cursor:pointer;font-family:inherit"><i class="ic ic-sm i-check" aria-hidden="true"></i>Save map settings</button></div>
</main>
</form>
<script type="application/json" id="ms-data"><?= json_encode(['key' => $c['browserKey'], 'tiles' => array_map(fn($t) => ['url' => $t[0], 'attr' => $t[1], 'max' => $t[2], 'sub' => $t[3]], $d['tiles']), 'styles' => $d['styles']], JSON_HEX_TAG | JSON_UNESCAPED_SLASHES) ?></script>
<script>
// the design's radio cards: mark the chosen provider; the switches write 0/1 to their hidden inputs (mx.js)
document.querySelectorAll('.nd-opt input[name=provider]').forEach(function (r) { r.addEventListener('change', function () { document.querySelectorAll('.nd-opt').forEach(function (o) { o.classList.toggle('on', o.contains(r)); }); }); });
document.addEventListener('mx:switch', function (e) { var i = e.target.getAttribute('data-input'); if (i) { var el = document.querySelector(i); if (el) el.dispatchEvent(new Event('change', { bubbles: true })); } });
</script>
