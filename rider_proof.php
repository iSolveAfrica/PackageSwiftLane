<?php
// Rider app (design: M-RProof, bottom bar Proof): the next proof step and my recent proofs.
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
    header('Location: ' . sl_route('RiderQueue'));
    exit;
}
sl_render('RiderProof', sl_mxPage(['id' => 'drvapp', 'title' => 'Proof of delivery', 'board' => 'RiderOps', 'plain' => true]), rk_proofData($user, $core));
