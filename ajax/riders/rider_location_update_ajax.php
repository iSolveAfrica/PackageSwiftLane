<?php
// *************************************************************************
// *                                                                       *
// * Swiftlane - Integrated Web Shipping System                            *
// * Copyright (c) iSolveAfrica Ltd. All rights reserved.                  *
// *                                                                       *
// *************************************************************************
//
// Rider position beacon. A logged-in rider (userlevel 3) POSTs their own GPS
// fix; the fix is stored against their own user id only.

require_once("../../loader.php");
require_once(__DIR__ . '/../../helpers/ajax_guard.php');
require_once(__DIR__ . '/../../helpers/rider_tracking.php');

require_login();

header('Content-Type: application/json; charset=utf-8');

$userData = $user->cdp_getUserData();

if ((int) $userData->userlevel !== 3) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Only riders can publish a position.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'POST required.']);
    exit;
}

$lat = isset($_POST['lat']) ? (float) $_POST['lat'] : null;
$lng = isset($_POST['lng']) ? (float) $_POST['lng'] : null;
$isOnline = isset($_POST['online']) ? (int) $_POST['online'] : 1;

// Going offline needs no coordinates - keep the last known position.
if ($isOnline === 0 && ($lat === null || $lng === null)) {
    $db = new Conexion;
    cdp_riderTrackingEnsureSchema();
    $db->cdp_query("UPDATE cdb_rider_locations SET is_online = 0, updated = NOW() WHERE driver_id = :driver_id");
    $db->bind(':driver_id', $userData->id);
    $db->cdp_execute();
    echo json_encode(['success' => true, 'online' => false]);
    exit;
}

if ($lat === null || $lng === null || $lat < -90 || $lat > 90 || $lng < -180 || $lng > 180 || ($lat == 0 && $lng == 0)) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Invalid coordinates.']);
    exit;
}

$accuracy = isset($_POST['accuracy']) && is_numeric($_POST['accuracy']) ? min((float) $_POST['accuracy'], 999999) : null;
$speedKmh = isset($_POST['speed']) && is_numeric($_POST['speed']) ? max(0, min((float) $_POST['speed'], 9999)) : null;
$heading  = isset($_POST['heading']) && is_numeric($_POST['heading']) ? fmod((float) $_POST['heading'], 360) : null;
$battery  = isset($_POST['battery']) && is_numeric($_POST['battery']) ? max(0, min((int) $_POST['battery'], 100)) : null;

$ok = cdp_riderSaveLocation($userData->id, $lat, $lng, $accuracy, $speedKmh, $heading, $battery, $isOnline === 1);

echo json_encode(['success' => (bool) $ok, 'online' => $isOnline === 1, 'ts' => date('c')]);
