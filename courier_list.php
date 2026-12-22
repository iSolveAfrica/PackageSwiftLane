<?php
// *************************************************************************
// * Swiftlane - Integrated Web Shipping System                            *
// * Copyright (c) iSolveAfrica Ltd. All rights reserved.                  *
// *************************************************************************
// Air shipments list (Swift Lane UI: views/sl/pages/AirShipments.php).
require_once("loader.php");
$user = new User();
$core = new Core();
require_once 'helpers/sl_view.php';
// Customers see their own shipments only (scoped in the data provider).
sl_gate(sl_userIs('client') ? null : 'view_shipment_list');
require_once 'helpers/sl_device.php';
if (sl_isPhone() && sl_userIs('driver')) { // The rider app has its own list of jobs.
    header('Location: rider_jobs.php');
    exit;
}
require_once 'views/sl/data/shipments.php';
if (($_GET['export'] ?? '') === 'csv') {
    // Exports are for administrators and super administrators only.
    if (!(sl_userIs('admin') || sl_userIs('superadmin'))) {
        http_response_code(403);
        exit('Export is for administrators only.');
    }
    require 'views/sl/export/shipments_csv.php';
    exit;
}
$d = sl_airShipmentsData($user, $core);
if (in_array($_GET['panel'] ?? '', ['tower', 'tracking'], true) && !sl_userIs('client')) {
    // Air control tower (same design as the sea tower): analytics, tracking, live transit, ops overview.
    require_once 'views/sl/data/air_tower.php';
    require_once 'helpers/sl_nav.php';
    $d['tower'] = sl_airTowerData($user, $core, $d);
    $vector = 'assets/template/assets/extra-libs/jvector/';
    sl_render('AirTower', [
        'id' => 'air', 'title' => 'Air shipping control tower', 'board' => 'AirShipments',
        'styles' => ['assets/swiftlane/pages/SeaTower.css', $vector . 'jquery-jvectormap-2.0.2.css'],
        'scripts' => ['assets/js/jquery.min.js', $vector . 'jquery-jvectormap-2.0.2.min.js',
            $vector . 'jquery-jvectormap-world-mill-en.js', 'dataJs/sl/sea_tower.js'],
    ], $d);
    return;
}
sl_render('AirShipments', ['id' => 'air', 'title' => sl_userIs('client') ? 'My air shipments' : 'Air Shipments', 'board' => 'AirShipments', 'wide' => true], $d);
