<?php
/** M-RVehicle: the rider's own vehicle on a phone. The content is shared with the computer page (views/sl/pages/RiderVehicle.php). */
$GLOBALS['slRmPhone'] = true;
$slPhone['cls'] = 'rs-r';
$slPhone['tab'] = 'Menu';
$slPhone['scripts'][] = 'dataJs/sl/rider_app.js';
echo '<link rel="stylesheet" href="' . h(cdp_asset('assets/swiftlane/pwa/phone-rider-v2.css')) . '">';
include CDP_ROOT . '/views/sl/pages/RiderVehicle.php';
