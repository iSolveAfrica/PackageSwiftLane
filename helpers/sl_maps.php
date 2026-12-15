<?php
/**
 * One mapping system for every map and address field.
 *
 * Settings (cdb_sl_settings, edited on maps_settings.php "Maps & addresses"):
 *   maps_provider            google | osm          which map every page shows
 *   maps_google_browser_key  Maps JavaScript + Places key (sent to browsers; restrict it to your domains)
 *   maps_google_server_key   Geocoding / Routes key used only on the server (never sent to browsers)
 *   maps_google_type         roadmap | satellite | hybrid | terrain
 *   maps_google_theme        default | light | dark | clean
 *   maps_google_traffic      1 | 0                  live traffic layer
 *   maps_osm_style           standard | light | dark | topo | satellite
 *   maps_center_lat / _lng / maps_zoom             where maps open when there is nothing to show
 *   maps_address_provider    auto | google | osm   address suggestions (auto: Google when a key is set)
 *   maps_address_country     ISO country code that address suggestions are limited to ('' = any)
 *   maps_tracking_real       1 | 0                  real map in the live tracking console
 *
 * Older key stores stay in sync (saving writes them too): cdb_settings.apikey / latitude / longitude
 * (legacy Google settings) and cdb_delivery_config.browser_key / server_key (delivery pricing). Reading
 * order for a key: environment variable, this store, the delivery store, the legacy store.
 */
if (!defined('CDP_ROOT')) {
    http_response_code(403);
    exit;
}
require_once CDP_ROOT . '/helpers/sl_view.php';
require_once CDP_ROOT . '/helpers/sl_auth.php';

/** Choices offered on the settings page (value => label). */
function sl_mapsChoices(): array
{
    return [
        'provider' => ['google' => 'Google Maps', 'osm' => 'OpenStreetMap'],
        'google_type' => ['roadmap' => 'Road map', 'satellite' => 'Satellite', 'hybrid' => 'Satellite with labels', 'terrain' => 'Terrain'],
        'google_theme' => ['default' => 'Google default', 'light' => 'Light (soft grey)', 'dark' => 'Dark', 'clean' => 'Clean (no shops or points of interest)'],
        'osm_style' => ['standard' => 'OpenStreetMap standard', 'light' => 'Light (CARTO Positron)', 'dark' => 'Dark (CARTO Dark Matter)', 'topo' => 'Topographic (OpenTopoMap)', 'satellite' => 'Satellite (Esri World Imagery)'],
        'address_provider' => ['auto' => 'Automatic (Google when a key is set)', 'google' => 'Google Places', 'osm' => 'OpenStreetMap (Nominatim)'],
    ];
}

/** Keyless tile servers for OpenStreetMap styles: url, attribution, max zoom, subdomains. */
function sl_mapsOsmTiles(): array
{
    return [
        'standard' => ['https://tile.openstreetmap.org/{z}/{x}/{y}.png', '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors', 19, ''],
        'light' => ['https://{s}.basemaps.cartocdn.com/light_all/{z}/{x}/{y}{r}.png', '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors &copy; <a href="https://carto.com/attributions">CARTO</a>', 20, 'abcd'],
        'dark' => ['https://{s}.basemaps.cartocdn.com/dark_all/{z}/{x}/{y}{r}.png', '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors &copy; <a href="https://carto.com/attributions">CARTO</a>', 20, 'abcd'],
        'topo' => ['https://{s}.tile.opentopomap.org/{z}/{x}/{y}.png', 'Map data &copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors, SRTM | Style &copy; <a href="https://opentopomap.org">OpenTopoMap</a> (CC-BY-SA)', 17, 'abc'],
        'satellite' => ['https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', 'Tiles &copy; Esri &mdash; Source: Esri, Maxar, Earthstar Geographics and the GIS User Community', 19, ''],
    ];
}

/** Google map styles per theme (JSON style arrays for the Maps JavaScript API). */
function sl_mapsGoogleStyles(string $theme): array
{
    $dark = [['elementType' => 'geometry', 'stylers' => [['color' => '#1f2328']]], ['elementType' => 'labels.text.stroke', 'stylers' => [['color' => '#1f2328']]],
        ['elementType' => 'labels.text.fill', 'stylers' => [['color' => '#9aa3ad']]], ['featureType' => 'road', 'elementType' => 'geometry', 'stylers' => [['color' => '#353b43']]],
        ['featureType' => 'road.highway', 'elementType' => 'geometry', 'stylers' => [['color' => '#4a515a']]], ['featureType' => 'water', 'elementType' => 'geometry', 'stylers' => [['color' => '#0e1a26']]],
        ['featureType' => 'poi', 'elementType' => 'geometry', 'stylers' => [['color' => '#262b31']]], ['featureType' => 'transit', 'stylers' => [['visibility' => 'off']]]];
    $light = [['elementType' => 'geometry', 'stylers' => [['color' => '#f4f4f2']]], ['elementType' => 'labels.text.fill', 'stylers' => [['color' => '#5f6368']]],
        ['featureType' => 'road', 'elementType' => 'geometry', 'stylers' => [['color' => '#ffffff']]], ['featureType' => 'road.highway', 'elementType' => 'geometry', 'stylers' => [['color' => '#e6e3dc']]],
        ['featureType' => 'water', 'elementType' => 'geometry', 'stylers' => [['color' => '#cfe0ea']]], ['featureType' => 'poi.park', 'elementType' => 'geometry', 'stylers' => [['color' => '#e3eedc']]]];
    $clean = [['featureType' => 'poi', 'stylers' => [['visibility' => 'off']]], ['featureType' => 'poi.park', 'stylers' => [['visibility' => 'on']]], ['featureType' => 'transit', 'stylers' => [['visibility' => 'off']]]];
    return ['dark' => $dark, 'light' => $light, 'clean' => $clean][$theme] ?? [];
}

/** First non-empty Google key from the old stores (delivery config, then legacy core settings). */
function sl_mapsLegacyKey(string $which): string
{
    $k = '';
    try {
        if (sl_tableExists('cdb_delivery_config')) {
            $j = json_decode((string) sl_scalar('SELECT config_json FROM cdb_delivery_config WHERE id = 1', [], ''), true) ?: [];
            $k = (string) ($j[$which === 'server' ? 'server_key' : 'browser_key'] ?? '');
        }
        if ($k === '' && sl_columnExists('cdb_settings', 'apikey')) {
            $k = (string) sl_scalar('SELECT apikey FROM cdb_settings LIMIT 1', [], '');
        }
    } catch (Throwable $e) {
        $k = '';
    }
    return trim($k);
}

/** The whole configuration (server side; contains the server key). */
function sl_mapsConfig(): array
{
    static $c = null;
    if ($c !== null) {
        return $c;
    }
    $ch = sl_mapsChoices();
    $pick = fn(string $k, string $set, string $def) => isset($ch[$set][$v = sl_setting('maps_' . $k, $def)]) ? $v : $def;
    $browser = (string) (getenv('CDP_GOOGLE_MAPS_BROWSER_KEY') ?: sl_setting('maps_google_browser_key', '') ?: sl_mapsLegacyKey('browser'));
    $server = (string) (getenv('CDP_GOOGLE_MAPS_SERVER_KEY') ?: sl_setting('maps_google_server_key', '') ?: sl_mapsLegacyKey('server'));
    $lat = sl_setting('maps_center_lat', '');
    $lng = sl_setting('maps_center_lng', '');
    if (($lat === '' || $lng === '') && sl_columnExists('cdb_settings', 'latitude') && sl_columnExists('cdb_settings', 'longitude')) {
        $row = sl_row('SELECT latitude, longitude FROM cdb_settings LIMIT 1');
        $lat = $lat !== '' ? $lat : (string) ($row->latitude ?? '');
        $lng = $lng !== '' ? $lng : (string) ($row->longitude ?? '');
    }
    $lat = is_numeric($lat) && abs((float) $lat) <= 90 ? (float) $lat : 7.9465;     // Ghana
    $lng = is_numeric($lng) && abs((float) $lng) <= 180 ? (float) $lng : -1.0232;
    $provider = $pick('provider', 'provider', $browser !== '' ? 'google' : 'osm');
    $addr = $pick('address_provider', 'address_provider', 'auto');
    $addrUse = $addr === 'auto' ? ($browser !== '' ? 'google' : 'osm') : $addr;
    return $c = [
        'provider' => $provider === 'google' && $browser === '' ? 'osm' : $provider,   // no key: fall back so maps still show
        'providerSet' => $provider, 'browserKey' => $browser, 'serverKey' => $server,
        'keySource' => getenv('CDP_GOOGLE_MAPS_BROWSER_KEY') ? 'environment' : (sl_setting('maps_google_browser_key', '') !== '' ? 'settings' : ($browser !== '' ? 'older settings' : '')),
        'googleType' => $pick('google_type', 'google_type', 'roadmap'), 'googleTheme' => $pick('google_theme', 'google_theme', 'default'),
        'traffic' => sl_setting('maps_google_traffic', '0') === '1', 'osmStyle' => $pick('osm_style', 'osm_style', 'standard'),
        'lat' => $lat, 'lng' => $lng, 'zoom' => max(2, min(18, (int) sl_setting('maps_zoom', '7'))),
        'addressProviderSet' => $addr, 'addressProvider' => $addrUse === 'google' && $browser === '' ? 'osm' : $addrUse,
        'country' => strtoupper(preg_replace('/[^A-Za-z]/', '', sl_setting('maps_address_country', 'GH'))),
        'trackingReal' => sl_setting('maps_tracking_real', '1') === '1',
    ];
}

/** What browsers get (window.SL_MAPS): no server key. */
function sl_mapsPublic(): array
{
    $c = sl_mapsConfig();
    $t = sl_mapsOsmTiles()[$c['osmStyle']];
    return ['provider' => $c['provider'], 'key' => $c['provider'] === 'google' || $c['addressProvider'] === 'google' ? $c['browserKey'] : '',
        'type' => $c['googleType'], 'styles' => sl_mapsGoogleStyles($c['googleTheme']), 'theme' => $c['googleTheme'], 'traffic' => $c['traffic'],
        'tiles' => ['url' => $t[0], 'attr' => $t[1], 'max' => $t[2], 'sub' => $t[3], 'style' => $c['osmStyle']],
        'center' => [$c['lat'], $c['lng']], 'zoom' => $c['zoom'], 'address' => $c['addressProvider'], 'country' => $c['country'], 'trackingReal' => $c['trackingReal'],
        'lib' => ['leafletJs' => cdp_asset('assets/vendor/libs/leaflet/leaflet.js'), 'leafletCss' => cdp_asset('assets/vendor/libs/leaflet/leaflet.css'),
            'mutantJs' => cdp_asset('assets/vendor/libs/leaflet-googlemutant/Leaflet.GoogleMutant.js')]];
}

/** Save the settings page and keep the older key stores in sync. Returns [ok, errors]. */
function sl_mapsSave(array $in, int $uid): array
{
    $ch = sl_mapsChoices();
    $e = [];
    $one = fn(string $k) => trim((string) ($in[$k] ?? ''));
    foreach (['provider' => 'provider', 'google_type' => 'google_type', 'google_theme' => 'google_theme', 'osm_style' => 'osm_style', 'address_provider' => 'address_provider'] as $k => $set) {
        if (!isset($ch[$set][$one($k)])) {
            $e[$k] = 'Choose one of the options';
        }
    }
    $keys = [];
    foreach (['google_browser_key', 'google_server_key'] as $k) {
        $v = $one($k);
        if ($v === '') {
            continue;                       // empty field = keep the stored key
        }
        if ($v === '-') {
            $keys[$k] = '';                 // "-" clears it
            continue;
        }
        if (!preg_match('/^[A-Za-z0-9_\-]{20,200}$/', $v)) {
            $e[$k] = 'That does not look like a Google API key';
        }
        $keys[$k] = $v;
    }
    $lat = $one('center_lat');
    $lng = $one('center_lng');
    if (!is_numeric($lat) || abs((float) $lat) > 90) {
        $e['center_lat'] = 'Latitude between -90 and 90';
    }
    if (!is_numeric($lng) || abs((float) $lng) > 180) {
        $e['center_lng'] = 'Longitude between -180 and 180';
    }
    $zoom = (int) $one('zoom');
    if ($zoom < 2 || $zoom > 18) {
        $e['zoom'] = 'Zoom from 2 to 18';
    }
    $country = strtoupper($one('address_country'));
    if ($country !== '' && !preg_match('/^[A-Z]{2}$/', $country)) {
        $e['address_country'] = 'Two-letter country code, e.g. GH';
    }
    $browserAfter = array_key_exists('google_browser_key', $keys) ? $keys['google_browser_key'] : sl_mapsConfig()['browserKey'];
    if ($one('provider') === 'google' && $browserAfter === '' && !getenv('CDP_GOOGLE_MAPS_BROWSER_KEY')) {
        $e['google_browser_key'] = 'Google Maps needs a browser key';
    }
    if ($e) {
        return [false, $e];
    }
    foreach (['provider', 'google_type', 'google_theme', 'osm_style', 'address_provider'] as $k) {
        sl_settingSet('maps_' . $k, $one($k), $uid);
    }
    sl_settingSet('maps_google_traffic', !empty($in['google_traffic']) ? '1' : '0', $uid);
    sl_settingSet('maps_tracking_real', !empty($in['tracking_real']) ? '1' : '0', $uid);
    sl_settingSet('maps_center_lat', (string) round((float) $lat, 6), $uid);
    sl_settingSet('maps_center_lng', (string) round((float) $lng, 6), $uid);
    sl_settingSet('maps_zoom', (string) $zoom, $uid);
    sl_settingSet('maps_address_country', $country, $uid);
    foreach ($keys as $k => $v) {
        sl_settingSet('maps_' . $k, $v, $uid);
    }
    // keep the older stores in step, so every page that still reads them gets the same values
    try {
        $db = new Conexion();
        // older installations have these legacy columns, newer ones may not: set the ones that exist
        $legacy = [];
        if (sl_columnExists('cdb_settings', 'latitude') && sl_columnExists('cdb_settings', 'longitude')) {
            $legacy['latitude'] = (string) round((float) $lat, 6);
            $legacy['longitude'] = (string) round((float) $lng, 6);
        }
        if (sl_columnExists('cdb_settings', 'apikey') && array_key_exists('google_browser_key', $keys)) {
            $legacy['apikey'] = $keys['google_browser_key'];
        }
        if ($legacy) {
            $db->cdp_query('UPDATE cdb_settings SET ' . implode(', ', array_map(fn($k) => "$k = :$k", array_keys($legacy))));
            foreach ($legacy as $k => $v) {
                $db->bind(':' . $k, $v);
            }
            $db->cdp_execute();
        }
        if (sl_tableExists('cdb_delivery_config') && $keys && sl_row('SELECT id FROM cdb_delivery_config WHERE id = 1')) {
            $j = json_decode((string) sl_scalar('SELECT config_json FROM cdb_delivery_config WHERE id = 1', [], ''), true) ?: [];
            if (array_key_exists('google_browser_key', $keys)) {
                $j['browser_key'] = $keys['google_browser_key'];
            }
            if (array_key_exists('google_server_key', $keys)) {
                $j['server_key'] = $keys['google_server_key'];
            }
            $db->cdp_query('UPDATE cdb_delivery_config SET config_json = :j WHERE id = 1');
            $db->bind(':j', json_encode($j, JSON_UNESCAPED_SLASHES));
            $db->cdp_execute();
        }
    } catch (Throwable $ex) {
        // the new store is saved; older stores are best effort
    }
    return [true, []];
}

/** Masked key for display: first 6 and last 4 characters. */
function sl_mapsMask(string $k): string
{
    return $k === '' ? '' : substr($k, 0, 6) . str_repeat('•', 6) . substr($k, -4);
}
