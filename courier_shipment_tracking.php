<?php
// *************************************************************************
// * Swiftlane - Integrated Web Shipping System                            *
// * Copyright (c) iSolveAfrica Ltd. All rights reserved.                  *
// *************************************************************************
// Shipment tracking (Swift Lane UI: views/sl/pages/ShipmentTracking.php).
require_once("loader.php");
$user = new User();
$core = new Core();
require_once 'helpers/sl_view.php';
sl_gate('track_shipment');
// Shipment tracking and live tracking are one place now: without a shipment, open Live Tracking
if ((int) ($_GET['id'] ?? 0) <= 0) {
    $q = trim((string) ($_GET['q'] ?? ''));
    header('Location: live_tracking.php' . ($q !== '' ? '?q=' . rawurlencode($q) : ''), true, 302);
    exit;
}
require_once 'views/sl/data/shipments.php';
$d = sl_shipmentTrackingData($user, $core, (int) ($_GET['id'] ?? 0), trim((string) ($_GET['q'] ?? '')));
sl_render('ShipmentTracking', ['id' => 'livetrack', 'title' => 'Shipment tracking', 'board' => 'ShipmentTracking', 'wide' => true], $d);
