<?php
// Rider app · My vehicle (views/sl/pages/RiderVehicle.php, data: views/sl/data/rider_vehicle.php).
require_once 'loader.php';
$user = new User();
$core = new Core();
require_once 'helpers/sl_view.php';
sl_gate();
if (!sl_userIs('driver')) { // the office has the same page of every rider in Smart Routing
    header('Location: ' . ($user->cdp_hasPermission('dispatch_riders') || $user->cdp_hasPermission('assign_drivers') ? 'smart_routing.php?view=riders' : 'error403.php'));
    exit;
}
require_once 'views/sl/data/rider_vehicle.php';
sl_render('RiderVehicle', sl_mxPage(['id' => 'raccount', 'title' => 'My vehicle', 'board' => 'RiderMoney', 'plain' => true, 'scripts' => ['dataJs/sl/rider_app.js']]), sl_riderVehicleData());
