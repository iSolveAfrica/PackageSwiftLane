<?php
// *************************************************************************
// *                                                                       *
// * Swiftlane - Integrated Web Shipping System                            *
// * Copyright (c) iSolveAfrica Ltd. All rights reserved.                  *
// *                                                                       *
// *************************************************************************
//
// Breadcrumb trail for one rider (staff view): recent GPS history points,
// drawn as a polyline on the live tracking map.

require_once("../../loader.php");
require_once(__DIR__ . '/../../helpers/ajax_guard.php');
require_once(__DIR__ . '/../../helpers/rider_tracking.php');

require_login();
require_permission('view_dashboard');

header('Content-Type: application/json; charset=utf-8');

cdp_riderTrackingEnsureSchema();

$driverId = isset($_REQUEST['driver_id']) ? (int) $_REQUEST['driver_id'] : 0;
$hours = isset($_REQUEST['hours']) ? max(1, min((int) $_REQUEST['hours'], 24)) : 3;

if ($driverId <= 0) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'driver_id required.']);
    exit;
}

$db = new Conexion;
$db->cdp_query("SELECT lat, lng, speed_kmh, recorded
                FROM cdb_rider_location_history
                WHERE driver_id = :driver_id AND recorded > DATE_SUB(NOW(), INTERVAL $hours HOUR)
                ORDER BY recorded ASC
                LIMIT 1000");
$db->bind(':driver_id', $driverId);

$points = [];
foreach ($db->cdp_registros() ?: [] as $p) {
    $points[] = [(float) $p->lat, (float) $p->lng];
}

echo json_encode(['success' => true, 'driver_id' => $driverId, 'hours' => $hours, 'points' => $points]);
