<?php
// *************************************************************************
// *                                                                       *
// * Swiftlane - Integrated Web Shipping System                            *
// * Copyright (c) iSolveAfrica Ltd. All rights reserved.                  *
// *                                                                       *
// *************************************************************************
//
// Assign a rider to a shipment from the dispatch board, with a delivery
// price that comes from the matched zone or is entered manually when the
// destination is out of zone.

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

$userData = $user->cdp_getUserData();

$orderId  = isset($_POST['order_id']) ? (int) $_POST['order_id'] : 0;
$driverId = isset($_POST['driver_id']) ? (int) $_POST['driver_id'] : 0;
$price    = isset($_POST['price']) && is_numeric($_POST['price']) ? round((float) $_POST['price'], 2) : null;
$zoneId   = isset($_POST['zone_id']) && $_POST['zone_id'] !== '' ? (int) $_POST['zone_id'] : null;

if ($orderId <= 0 || $driverId <= 0) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Shipment and rider are required.']);
    exit;
}

// Order must exist and be unassigned.
$db = new Conexion;
$db->cdp_query("SELECT order_id, CONCAT(order_prefix, order_no) AS order_track, driver_id
                FROM cdb_add_order WHERE order_id = :order_id");
$db->bind(':order_id', $orderId);
$order = $db->cdp_registro();
if (!$order) {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'Shipment not found.']);
    exit;
}

// Rider must be an active driver account.
$db->cdp_query("SELECT id FROM cdb_users WHERE id = :id AND userlevel = 3 AND active = 1");
$db->bind(':id', $driverId);
if (!$db->cdp_registro()) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Selected rider is not an active rider account.']);
    exit;
}

// Resolve price: zone price when a valid zone is chosen, otherwise the
// manually entered price is mandatory (out-of-zone flow).
$zoneName = null;
$priceSource = 'manual';
if ($zoneId !== null) {
    $db->cdp_query("SELECT id, zone_name, price FROM cdb_rider_zone_prices WHERE id = :id AND active = 1");
    $db->bind(':id', $zoneId);
    $zone = $db->cdp_registro();
    if (!$zone) {
        http_response_code(422);
        echo json_encode(['success' => false, 'message' => 'Zone no longer exists. Enter the price manually.']);
        exit;
    }
    $zoneName = $zone->zone_name;
    $priceSource = 'zone';
    // Staff may override a zone price; fall back to the zone rate if blank.
    if ($price === null) $price = (float) $zone->price;
}

if ($price === null || $price < 0) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Destination is out of zone - a delivery price must be entered manually.', 'needs_price' => true]);
    exit;
}

// Persist: driver on the order, plus the dispatch record (price + zone).
$db->cdp_query("UPDATE cdb_add_order SET driver_id = :driver_id WHERE order_id = :order_id");
$db->bind(':driver_id', $driverId);
$db->bind(':order_id', $orderId);
if (!$db->cdp_execute()) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Could not assign the rider.']);
    exit;
}

// Door-delivery confirmation code: the recipient reads it to the rider at
// the door, and "Rider Delivered" is only accepted with the right code.
$deliveryCode = (string) random_int(1000, 9999);

$db->cdp_query("INSERT INTO cdb_rider_dispatch
        (order_id, order_track, driver_id, delivery_price, zone_id, zone_name, price_source, delivery_code, assigned_by, assigned_at)
    VALUES
        (:order_id, :order_track, :driver_id, :delivery_price, :zone_id, :zone_name, :price_source, :delivery_code, :assigned_by, NOW())
    ON DUPLICATE KEY UPDATE
        driver_id = VALUES(driver_id),
        delivery_price = VALUES(delivery_price),
        zone_id = VALUES(zone_id),
        zone_name = VALUES(zone_name),
        price_source = VALUES(price_source),
        delivery_code = COALESCE(delivery_code, VALUES(delivery_code)),
        assigned_by = VALUES(assigned_by),
        assigned_at = NOW(),
        picked_at = NULL, moving_at = NULL, delivered_at = NULL");
$db->bind(':order_id', $orderId);
$db->bind(':order_track', $order->order_track);
$db->bind(':driver_id', $driverId);
$db->bind(':delivery_price', $price);
$db->bind(':zone_id', $zoneId);
$db->bind(':zone_name', $zoneName);
$db->bind(':price_source', $priceSource);
$db->bind(':delivery_code', $deliveryCode);
$db->bind(':assigned_by', $userData->id);
$db->cdp_execute();

// Move the shipment into the rider delivery flow.
cdp_riderSetOrderStatus($orderId, $order->order_track, 'Rider Assigned', $userData->id,
    'Rider assigned for door delivery' . ($zoneName ? ' (zone: ' . $zoneName . ')' : ' (out of zone)'));

// Read back the effective code (an earlier one is kept on re-assignment).
$db->cdp_query("SELECT delivery_code FROM cdb_rider_dispatch WHERE order_id = :order_id");
$db->bind(':order_id', $orderId);
$codeRow = $db->cdp_registro();

echo json_encode([
    'success'       => true,
    'message'       => 'Rider assigned to ' . $order->order_track . ' (' . ($zoneName ? 'zone: ' . $zoneName : 'out of zone, manual price') . ').',
    'price'         => $price,
    'source'        => $priceSource,
    'delivery_code' => $codeRow ? $codeRow->delivery_code : $deliveryCode,
]);
