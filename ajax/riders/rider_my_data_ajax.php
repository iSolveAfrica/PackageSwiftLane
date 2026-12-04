<?php
// *************************************************************************
// *                                                                       *
// * Swiftlane - Integrated Web Shipping System                            *
// * Copyright (c) iSolveAfrica Ltd. All rights reserved.                  *
// *                                                                       *
// *************************************************************************
//
// Feed for the rider's own tracking screen (rider_my_tracking.php):
// their assigned shipments, today's stats and last stored position.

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

cdp_riderTrackingEnsureSchema();

$driverId = (int) $userData->id;
$today = date('Y-m-d');

$active = [];
$deliveredToday = 0;
$earningsToday = 0.0;

// Dispatch prices for this rider's orders (keyed by order_id).
$db = new Conexion;
$db->cdp_query("SELECT order_id, delivery_price, zone_name, delivery_code, assigned_at, picked_at, moving_at, delivered_at
                FROM cdb_rider_dispatch WHERE driver_id = :driver_id");
$db->bind(':driver_id', $driverId);
$dispatch = [];
foreach ($db->cdp_registros() ?: [] as $d) {
    $dispatch[(int) $d->order_id] = $d;
}

foreach (cdp_riderActiveShipments($driverId, 150) as $s) {
    $state = cdp_riderShipmentState($s->status_label, $s->order_datetime);
    if ($state === 'cancelled') continue;

    $disp = $dispatch[(int) $s->order_id] ?? null;

    if ($state === 'delivered') {
        if ($s->order_deli_time && substr($s->order_deli_time, 0, 10) === $today) {
            $deliveredToday++;
            if ($disp) $earningsToday += (float) $disp->delivery_price;
        }
        continue;
    }

    $active[] = [
        'track'            => $s->order_track,
        'order_id'         => (int) $s->order_id,
        'state'            => $state,
        'status_label'     => $s->status_label,
        'status_color'     => $s->status_color,
        'origin'           => trim(($s->sender_city ?: '') !== '' ? $s->sender_city : (string) $s->sender_address),
        'destination'      => trim(($s->recipient_city ?: '') !== '' ? $s->recipient_city : (string) $s->recipient_address),
        'origin_full'      => $s->sender_address,
        'destination_full' => $s->recipient_address,
        'order_date'       => $s->order_date,
        'delivery_price'   => $disp ? (float) $disp->delivery_price : null,
        'zone'             => $disp ? $disp->zone_name : null,
        'next_action'      => cdp_riderNextStatus($s->status_label),
        'needs_code'       => $disp && $disp->delivery_code !== null && $disp->delivery_code !== '',
        'timeline'         => $disp ? [
            'assigned_at' => $disp->assigned_at,
            'picked_at'   => $disp->picked_at,
            'moving_at'   => $disp->moving_at,
        ] : null,
        'stage_mins'       => ($t = cdp_riderStageTiming($s->status_label, $disp)) ? $t[1] : null,
        'overdue'          => $t ? $t[2] : false,
    ];
}

// Last stored fix.
$db->cdp_query("SELECT lat, lng, speed_kmh, is_online, updated FROM cdb_rider_locations WHERE driver_id = :driver_id");
$db->bind(':driver_id', $driverId);
$loc = $db->cdp_registro();

echo json_encode([
    'success' => true,
    'now'     => date('c'),
    'rider'   => [
        'id'      => $driverId,
        'name'    => trim($userData->fname . ' ' . $userData->lname),
        'vehicle' => $userData->enrollment ?? null,
        'vehicle_code' => $userData->vehiclecode ?? null,
    ],
    'stats' => [
        'active'          => count($active),
        'delivered_today' => $deliveredToday,
        'earnings_today'  => round($earningsToday, 2),
    ],
    'location' => $loc ? [
        'lat'       => (float) $loc->lat,
        'lng'       => (float) $loc->lng,
        'speed_kmh' => $loc->speed_kmh !== null ? round((float) $loc->speed_kmh) : null,
        'is_online' => (int) $loc->is_online === 1,
        'updated'   => $loc->updated,
    ] : null,
    'shipments' => $active,
]);
