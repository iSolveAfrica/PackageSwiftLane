<?php
/** Dispatch queues (M-DispatchQ). The phone screen; a computer gets the dispatch board or the delivery requests. */
require_once 'loader.php';
$user = new User();
$core = new Core();
require_once 'helpers/sl_view.php';
sl_gate();
require_once 'helpers/sl_device.php';
require_once 'views/sl/data/dispatch_screens.php';
ds_gate(dl_manager($user) || $user->cdp_hasPermission(['dispatch_riders', 'assign_drivers', 'assign_driver_pickup']));
if (!sl_isPhone()) {
    header('Location: ' . ($user->cdp_hasPermission(['dispatch_riders', 'assign_drivers', 'assign_driver_pickup']) ? sl_route('RiderDispatch') : 'delivery_dispatch.php'));
    exit;
}
sl_render('DispatchQueues', sl_mxPage(['id' => 'dispatch', 'title' => 'Dispatch queues', 'board' => '', 'plain' => true]), ds_queuesData($user, $core));
