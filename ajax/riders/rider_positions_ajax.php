<?php
// *************************************************************************
// *                                                                       *
// * Swiftlane - Integrated Web Shipping System                            *
// * Copyright (c) iSolveAfrica Ltd. All rights reserved.                  *
// *                                                                       *
// *************************************************************************
//
// Staff feed for the live tracking board: every rider's latest position,
// their active shipments, and the KPI counters. Polled by rider_tracking.php.

require_once("../../loader.php");
require_once(__DIR__ . '/../../helpers/ajax_guard.php');
require_once(__DIR__ . '/../../helpers/rider_tracking.php');

require_login();
require_permission('view_dashboard');

header('Content-Type: application/json; charset=utf-8');

cdp_riderTrackingEnsureSchema();

$db = new Conexion;

// ---- Riders (userlevel 3) + latest fix -------------------------------------
$db->cdp_query("SELECT
        u.id, CONCAT(u.fname, ' ', u.lname) AS name,
        u.email, u.phone, u.enrollment, u.vehiclecode, u.active,
        l.lat, l.lng, l.accuracy_m, l.speed_kmh, l.heading_deg, l.battery_pct,
        l.is_online, l.updated,
        TIMESTAMPDIFF(SECOND, l.updated, NOW()) AS age_s
    FROM cdb_users u
    LEFT JOIN cdb_rider_locations l ON l.driver_id = u.id
    WHERE u.userlevel = 3 AND u.active = 1
    ORDER BY (l.updated IS NULL), l.updated DESC");
$riderRows = $db->cdp_registros() ?: [];

$riders = [];
foreach ($riderRows as $r) {
    $live = ($r->lat !== null && $r->is_online == 1 && $r->age_s !== null && (int) $r->age_s < 300);
    $riders[(int) $r->id] = [
        'id'        => (int) $r->id,
        'name'      => $r->name,
        'phone'     => $r->phone,
        'email'     => $r->email,
        'vehicle'   => $r->enrollment,
        'vehicle_code' => $r->vehiclecode,
        'lat'       => $r->lat !== null ? (float) $r->lat : null,
        'lng'       => $r->lng !== null ? (float) $r->lng : null,
        'speed_kmh' => $r->speed_kmh !== null ? round((float) $r->speed_kmh) : null,
        'heading'   => $r->heading_deg !== null ? (float) $r->heading_deg : null,
        'battery'   => $r->battery_pct !== null ? (int) $r->battery_pct : null,
        'live'      => $live,
        'last_seen' => $r->updated,
        'age_s'     => $r->age_s !== null ? (int) $r->age_s : null,
        'shipments' => [],
    ];
}

// ---- Shipments assigned to riders ------------------------------------------
$shipments = [];
$k = ['on_route' => 0, 'delayed' => 0, 'loading' => 0, 'delivered_today' => 0];
$today = date('Y-m-d');

// Dispatch rows (stage timestamps + price) keyed by order_id.
$db->cdp_query("SELECT order_id, delivery_price, zone_name, assigned_at, picked_at, moving_at, delivered_at FROM cdb_rider_dispatch");
$dispatchMap = [];
foreach ($db->cdp_registros() ?: [] as $d) $dispatchMap[(int) $d->order_id] = $d;

foreach (cdp_riderActiveShipments(null, 200) as $s) {
    $state = cdp_riderShipmentState($s->status_label, $s->order_datetime);

    // Smart delay detection: a shipment that has sat in its rider stage past
    // the stage SLA is flagged delayed, whatever its nominal status says.
    $disp = $dispatchMap[(int) $s->order_id] ?? null;
    list($stageStart, $stageMins, $overdue) = cdp_riderStageTiming($s->status_label, $disp);
    if ($overdue && $state !== 'delivered' && $state !== 'cancelled') $state = 'delayed';

    if ($state === 'delivered') {
        if ($s->order_deli_time && substr($s->order_deli_time, 0, 10) === $today) $k['delivered_today']++;
    } elseif ($state !== 'cancelled') {
        $k[$state]++;
    }

    $row = [
        'track'        => $s->order_track,
        'order_id'     => (int) $s->order_id,
        'driver_id'    => (int) $s->driver_id,
        'driver_name'  => $s->driver_name,
        'state'        => $state,
        'status_label' => $s->status_label,
        'status_color' => $s->status_color,
        'origin'       => trim(($s->sender_city ?: '') !== '' ? $s->sender_city : (string) $s->sender_address),
        'destination'  => trim(($s->recipient_city ?: '') !== '' ? $s->recipient_city : (string) $s->recipient_address),
        'origin_full'      => $s->sender_address,
        'destination_full' => $s->recipient_address,
        'order_date'   => $s->order_date,
        'delivered_at' => $s->order_deli_time,
        'price'        => $disp ? (float) $disp->delivery_price : null,
        'zone'         => $disp ? $disp->zone_name : null,
        'stage_mins'   => $stageMins,
        'overdue'      => $overdue,
    ];

    // Keep the board focused: active work + today's deliveries.
    $isRecentDelivered = ($state === 'delivered' && $s->order_deli_time && substr($s->order_deli_time, 0, 10) === $today);
    if ($state === 'cancelled' || ($state === 'delivered' && !$isRecentDelivered)) continue;

    $shipments[] = $row;
    if (isset($riders[(int) $s->driver_id]) && $state !== 'delivered' && count($riders[(int) $s->driver_id]['shipments']) < 5) {
        $riders[(int) $s->driver_id]['shipments'][] = $row['track'];
    }
}

$online = 0;
foreach ($riders as $r) if ($r['live']) $online++;

echo json_encode([
    'success'  => true,
    'now'      => date('c'),
    'kpis'     => [
        'riders_total'    => count($riders),
        'riders_online'   => $online,
        'on_route'        => $k['on_route'],
        'delayed'         => $k['delayed'],
        'loading'         => $k['loading'],
        'delivered_today' => $k['delivered_today'],
    ],
    'riders'    => array_values($riders),
    'shipments' => $shipments,
]);
