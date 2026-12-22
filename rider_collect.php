<?php
// Rider app (design: M-RCustody): tick the parcels at the desk, then take them over.
require_once 'loader.php';
$user = new User();
$core = new Core();
require_once 'helpers/sl_mx.php';
sl_gate();
if (!sl_userIs('driver') && !$user->cdp_hasPermission('view_user_list')) {
    header('Location: error403.php');
    exit;
}
if (!sl_moduleEnabled('drivers')) sl_moduleOffPage('drivers');
header('Cache-Control: private, no-store');
require_once 'helpers/sl_device.php';
require_once 'views/sl/data/rider_stop_screens.php';
if (!sl_isPhone()) { // computers keep the existing page
    header('Location: ' . sl_route('RiderScan'));
    exit;
}
sl_render('RiderCollect', sl_mxPage(['id' => 'drvapp', 'title' => 'Collect at hub', 'board' => 'RiderOps', 'plain' => true]), rk_collectData($user, $core));
