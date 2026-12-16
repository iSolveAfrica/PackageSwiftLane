<?php
/**
 * Settings > Maps & addresses: one place for every map and address field. Provider (Google Maps or
 * OpenStreetMap), Google keys, how maps look, where they open, address suggestions and the tracking map.
 * View: views/sl/pages/MapsSettings.php · logic: helpers/sl_maps.php · writes: ajax/sl/maps_settings_ajax.php.
 */
require_once 'loader.php';
$user = new User();
$core = new Core();
require_once 'helpers/sl_view.php';
sl_gate('view_tools');
require_once 'helpers/sl_maps.php';
$c = sl_mapsConfig();
$d = ['c' => $c, 'choices' => sl_mapsChoices(), 'tiles' => sl_mapsOsmTiles(), 'styles' => array_map('sl_mapsGoogleStyles', array_combine(array_keys(sl_mapsChoices()['google_theme']), array_keys(sl_mapsChoices()['google_theme']))),
    'browserMask' => sl_mapsMask($c['browserKey']), 'serverMask' => sl_mapsMask($c['serverKey']), 'envBrowser' => (bool) getenv('CDP_GOOGLE_MAPS_BROWSER_KEY'), 'envServer' => (bool) getenv('CDP_GOOGLE_MAPS_SERVER_KEY'),
    'country' => sl_setting('maps_address_country', 'GH'), 'layers' => sl_mapsLayers(), 'controls' => sl_mapsControls()];
sl_render('MapsSettings', ['id' => 'maps', 'title' => 'Maps & addresses', 'board' => 'MapsSettings', 'scripts' => ['dataJs/sl/maps_settings.js']], $d);
