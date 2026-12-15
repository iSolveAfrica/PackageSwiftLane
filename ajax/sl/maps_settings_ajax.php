<?php
/**
 * Settings > Maps & addresses (maps_settings.php). POST + CSRF (require_login), permission view_tools.
 *   op=save   provider, google_browser_key, google_server_key ("-" clears a key, empty keeps it), google_type,
 *             google_theme, google_traffic, osm_style, center_lat, center_lng, zoom, address_provider,
 *             address_country, tracking_real
 *   op=test   checks the server key against the Google Geocoding API (the browser key is tested by the
 *             live preview in the page, as browser keys are restricted to your web addresses)
 * Every save is written to cdb_activity_log; keys are never logged or returned.
 */
require_once __DIR__ . '/../../loader.php';
require_once __DIR__ . '/../../helpers/ajax_guard.php';
require_once __DIR__ . '/../../helpers/sl_view.php';
require_once __DIR__ . '/../../helpers/activity_log.php';
require_once __DIR__ . '/../../helpers/sl_maps.php';
require_login();
require_permission('view_tools');
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    sl_json(['success' => false, 'message' => 'POST required'], 405);
}
$op = (string) ($_POST['op'] ?? 'save');
if ($op === 'test') {
    $GLOBALS['cdp_activity_logged'] = true;
    $key = sl_mapsConfig()['serverKey'];
    if ($key === '') {
        sl_json(['success' => false, 'message' => 'No server key saved yet']);
    }
    $ch = curl_init('https://maps.googleapis.com/maps/api/geocode/json?' . http_build_query(['address' => 'Independence Square, Accra', 'key' => $key]));
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 5, CURLOPT_TIMEOUT => 10]);
    $raw = curl_exec($ch);
    $err = curl_error($ch);
    curl_close($ch);
    $j = json_decode((string) $raw, true) ?: [];
    if (($j['status'] ?? '') === 'OK') {
        $p = $j['results'][0]['geometry']['location'] ?? [];
        sl_json(['success' => true, 'message' => 'Server key works: Geocoding found Independence Square, Accra (' . round((float) ($p['lat'] ?? 0), 4) . ', ' . round((float) ($p['lng'] ?? 0), 4) . ')']);
    }
    $why = $j['error_message'] ?? ($err ?: ($j['status'] ?? 'no answer'));
    sl_json(['success' => false, 'message' => 'Google refused the server key: ' . mb_substr((string) $why, 0, 200) . '. Enable the Geocoding API and Routes API for it, and do not restrict it to web addresses (restrict it by IP instead).']);
}
if (defined('CDP_APP_MODE_DEMO') && CDP_APP_MODE_DEMO === true) {
    sl_json(['success' => false, 'message' => 'Demo mode: changes are disabled'], 403);
}
$in = array_map(fn($v) => is_string($v) ? $v : '', $_POST);
$before = sl_mapsConfig();
[$ok, $errors] = sl_mapsSave($in, (int) $_SESSION['userid']);
if (!$ok) {
    sl_json(['success' => false, 'message' => 'Please check the form', 'errors' => $errors], 422);
}
$GLOBALS['cdp_activity_logged'] = true;
$keysChanged = array_filter(['browser key' => trim((string) ($in['google_browser_key'] ?? '')) !== '', 'server key' => trim((string) ($in['google_server_key'] ?? '')) !== '']);
cdp_activityLog(['module' => 'settings', 'verb' => 'update', 'action' => 'settings.maps', 'action_label' => 'Maps & addresses', 'outcome' => 'ok', 'entity_type' => 'settings', 'entity_label' => 'Maps & addresses',
    'summary' => 'maps set to ' . ($in['provider'] === 'google' ? 'Google Maps (' . $in['google_type'] . ', ' . $in['google_theme'] . ')' : 'OpenStreetMap (' . $in['osm_style'] . ')') . ', addresses ' . $in['address_provider']
        . ($keysChanged ? '; changed Google ' . implode(' and ', array_keys($keysChanged)) : '')]);
sl_json(['success' => true, 'message' => 'Map settings saved: every map uses them from now on', 'reload' => true]);
