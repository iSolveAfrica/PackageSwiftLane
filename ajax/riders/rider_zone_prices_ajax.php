<?php
// *************************************************************************
// *                                                                       *
// * Swiftlane - Integrated Web Shipping System                            *
// * Copyright (c) iSolveAfrica Ltd. All rights reserved.                  *
// *                                                                       *
// *************************************************************************
//
// Manage the delivery zone price list used by the dispatch board.
// Actions: save (insert/update), toggle, delete.

require_once("../../loader.php");
require_once(__DIR__ . '/../../helpers/ajax_guard.php');
require_once(__DIR__ . '/../../helpers/rider_tracking.php');

require_login();
require_permission('view_dashboard');

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'POST required.']);
    exit;
}

cdp_riderTrackingEnsureSchema();

$action = isset($_POST['action']) ? cdp_sanitize($_POST['action']) : 'save';
$db = new Conexion;

if ($action === 'delete') {
    $id = (int) ($_POST['id'] ?? 0);
    if ($id <= 0) { http_response_code(422); echo json_encode(['success' => false, 'message' => 'Zone id required.']); exit; }
    $db->cdp_query("DELETE FROM cdb_rider_zone_prices WHERE id = :id");
    $db->bind(':id', $id);
    echo json_encode(['success' => (bool) $db->cdp_execute()]);
    exit;
}

if ($action === 'toggle') {
    $id = (int) ($_POST['id'] ?? 0);
    if ($id <= 0) { http_response_code(422); echo json_encode(['success' => false, 'message' => 'Zone id required.']); exit; }
    $db->cdp_query("UPDATE cdb_rider_zone_prices SET active = 1 - active WHERE id = :id");
    $db->bind(':id', $id);
    echo json_encode(['success' => (bool) $db->cdp_execute()]);
    exit;
}

// save (insert or update)
$id    = isset($_POST['id']) && $_POST['id'] !== '' ? (int) $_POST['id'] : null;
$name  = trim(cdp_sanitize($_POST['zone_name'] ?? ''));
$price = isset($_POST['price']) && is_numeric($_POST['price']) ? round((float) $_POST['price'], 2) : null;

if ($name === '' || $price === null || $price < 0) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Zone name and a valid price are required.']);
    exit;
}

if ($id) {
    $db->cdp_query("UPDATE cdb_rider_zone_prices SET zone_name = :zone_name, price = :price WHERE id = :id");
    $db->bind(':id', $id);
} else {
    $db->cdp_query("INSERT INTO cdb_rider_zone_prices (zone_name, price, active, created)
                    VALUES (:zone_name, :price, 1, NOW())
                    ON DUPLICATE KEY UPDATE price = VALUES(price), active = 1");
}
$db->bind(':zone_name', $name);
$db->bind(':price', $price);

echo json_encode(['success' => (bool) $db->cdp_execute()]);
