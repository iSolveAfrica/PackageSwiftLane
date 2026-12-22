<?php
/** Riders running late (M-RiderSla). The phone screen; a computer gets the live riders page. */
require_once 'loader.php';
$user = new User();
$core = new Core();
require_once 'helpers/sl_view.php';
sl_gate();
require_once 'helpers/sl_device.php';
require_once 'views/sl/data/dispatch_screens.php';
ds_gate($user->cdp_hasPermission(['dispatch_riders', 'assign_drivers', 'assign_driver_pickup']));
if (!sl_isPhone()) {
    header('Location: ' . (sl_route('RiderTracking')));
    exit;
}
sl_render('RiderSla', sl_mxPage(['id' => 'ridertrack', 'title' => 'Running late', 'board' => '', 'plain' => true]), ds_slaData($user));
