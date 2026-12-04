<?php
// *************************************************************************
// *                                                                       *
// * Swiftlane - Integrated Web Shipping System                            *
// * Copyright (c) iSolveAfrica Ltd. All rights reserved.                  *
// *                                                                       *
// *************************************************************************
//
// A rider advances one of THEIR OWN shipments through the delivery flow:
// Rider Assigned -> Rider Package Pickup -> Rider On The Move -> Rider Delivered.

require_once("../../loader.php");
require_once(__DIR__ . '/../../helpers/ajax_guard.php');
require_once(__DIR__ . '/../../helpers/rider_tracking.php');

require_login();

header('Content-Type: application/json; charset=utf-8');

$userData = $user->cdp_getUserData();

if ((int) $userData->userlevel !== 3) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Rider account required.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'POST required.']);
    exit;
}

$orderId = isset($_POST['order_id']) ? (int) $_POST['order_id'] : 0;
if ($orderId <= 0) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Shipment required.']);
    exit;
}

// The order must belong to this rider.
$db = new Conexion;
$db->cdp_query("SELECT a.order_id, CONCAT(a.order_prefix, a.order_no) AS order_track,
                       s.mod_style AS status_label
                FROM cdb_add_order a
                INNER JOIN cdb_styles s ON a.status_courier = s.id
                WHERE a.order_id = :order_id AND a.driver_id = :driver_id");
$db->bind(':order_id', $orderId);
$db->bind(':driver_id', $userData->id);
$order = $db->cdp_registro();

if (!$order) {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'Shipment not found or not assigned to you.']);
    exit;
}

$next = cdp_riderNextStatus($order->status_label);
if ($next === null) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'This shipment cannot be advanced from "' . $order->status_label . '".']);
    exit;
}

// Door delivery is confirmed with the recipient's delivery code.
if ($next === 'Rider Delivered') {
    $db->cdp_query("SELECT delivery_code FROM cdb_rider_dispatch WHERE order_id = :order_id");
    $db->bind(':order_id', $orderId);
    $disp = $db->cdp_registro();
    if ($disp && $disp->delivery_code !== null && $disp->delivery_code !== '') {
        $given = isset($_POST['code']) ? preg_replace('/\D+/', '', (string) $_POST['code']) : '';
        if ($given === '') {
            http_response_code(422);
            echo json_encode(['success' => false, 'needs_code' => true,
                'message' => 'Ask the recipient for their delivery code to confirm the drop.']);
            exit;
        }
        if (!hash_equals($disp->delivery_code, $given)) {
            http_response_code(422);
            echo json_encode(['success' => false, 'needs_code' => true,
                'message' => 'Wrong delivery code. Please check with the recipient.']);
            exit;
        }
    }
}

$ok = cdp_riderSetOrderStatus($orderId, $order->order_track, $next, $userData->id,
    $next . ' - updated by rider ' . trim($userData->fname . ' ' . $userData->lname));

echo json_encode([
    'success'    => (bool) $ok,
    'new_status' => $next,
    'track'      => $order->order_track,
    'message'    => $ok ? $order->order_track . ' -> ' . $next : 'Could not update status.',
]);
