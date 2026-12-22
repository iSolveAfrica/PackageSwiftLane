<?php
// Rider app (design: M-RIssue): report why one of my own stops could not be done.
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
    header('Location: ' . rk_jobUrl((is_string($_GET['id'] ?? null) ? $_GET['id'] : '')));
    exit;
}
sl_render('RiderIssue', sl_mxPage(['id' => 'drvapp', 'title' => 'Report a stop problem', 'board' => 'RiderOps', 'plain' => true]), rk_issueData($user, $core));
