<?php
// *************************************************************************
// * Swiftlane - Integrated Web Shipping System                            *
// * Copyright (c) iSolveAfrica Ltd. All rights reserved.                  *
// *************************************************************************
// New shipment (Swift Lane UI: views/sl/pages/NewShipment.php). The form posts
// to the legacy add endpoint, which keeps pricing, numbering and notifications.
require_once("loader.php");
$user = new User();
$core = new Core();
require_once 'helpers/sl_view.php';
sl_gate('courier_add_client');
require_once 'views/sl/data/shipments.php';
$d = sl_newShipmentData($user, $core, true);
if (!empty($_GET['done'])) {
    // M-CShipDone: the success screen after a shipment is created (views/sl/pages/ShipmentDone.php, phone ShipmentDone.php).
    require_once 'helpers/sl_mx.php';
    require_once 'views/sl/data/shipment_done.php';
    $done = sl_shipmentDoneData($user, $core, (int) $_GET['done']);
    if (!empty($done['missing'])) { http_response_code(404); }
    sl_render('ShipmentDone', sl_mxPage(['id' => 'new', 'title' => 'Shipment created', 'board' => 'NewShipment']), $done);
    exit;
}
if (!empty($_GET['saved'])) {
    $_SESSION['sl_flash'] = ['type' => 'ok', 'text' => 'Shipment saved. Ready for the next one.'];
}
sl_render('NewShipment', ['id' => 'new', 'title' => 'New Shipment', 'board' => 'NewShipment', 'scripts' => ['dataJs/sl/new_shipment.js'], 'primary' => ['href' => sl_route('AirShipments'), 'label' => 'All shipments']], $d);
