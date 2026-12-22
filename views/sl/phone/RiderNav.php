<?php
/** Phone screen of the rider app. The markup lives in views/sl/pages/RiderNav.php, which prints the design's phone frame parts when $roPhone is set. */
require_once CDP_ROOT . '/helpers/sl_mx.php';
$roPhone = true;
$slPhone['cls'] = 'rs-r';
$slPhone['scripts'] = array_merge((array) ($slPhone['scripts'] ?? []), ['assets/swiftlane/route-map.js', 'dataJs/sl/rider_stop_map.js']);
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/route-map.css')) ?>">
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-rider-flow.css')) ?>">
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-rider-v2.css')) ?>">
<?php include CDP_ROOT . '/views/sl/pages/RiderNav.php';
