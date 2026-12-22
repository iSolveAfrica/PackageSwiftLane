<?php
// Rider app (design: M-RSync): what the server has confirmed today and what it has not.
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
    header('Location: ' . sl_route('RiderHome'));
    exit;
}
sl_render('RiderSync', sl_mxPage(['id' => 'drvapp', 'title' => 'Waiting to send', 'board' => 'RiderOps', 'plain' => true]), rk_syncData($user, $core));
