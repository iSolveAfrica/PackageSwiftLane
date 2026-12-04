<?php
// *************************************************************************
// *                                                                       *
// * Swiftlane - Integrated Web Shipping System                            *
// * Copyright (c) iSolveAfrica Ltd. All rights reserved.                  *
// *                                                                       *
// *************************************************************************
//
// Dispatch board feed: unassigned shipments that are ready for pickup,
// available riders, and the delivery zone price list.

require_once("../../loader.php");
require_once(__DIR__ . '/../../helpers/ajax_guard.php');
require_once(__DIR__ . '/../../helpers/rider_tracking.php');

require_login();
require_permission('view_dashboard');

header('Content-Type: application/json; charset=utf-8');

cdp_riderTrackingEnsureSchema();

$db = new Conexion;
$search = isset($_REQUEST['search']) ? cdp_sanitize($_REQUEST['search']) : '';

$sWhere = "(a.driver_id IS NULL OR a.driver_id = 0)";
if ($search !== '') {
    $sWhere .= " AND (CONCAT(a.order_prefix, a.order_no) LIKE :search
                 OR ad.recipient_address LIKE :search
                 OR ad.recipient_city LIKE :search)";
}

$db->cdp_query("SELECT
        a.order_id, CONCAT(a.order_prefix, a.order_no) AS order_track,
        a.order_date, a.order_datetime, a.total_order, a.status_courier,
        s.mod_style AS status_label, s.color AS status_color,
        ad.sender_address, ad.sender_city, ad.recipient_address, ad.recipient_city
    FROM cdb_add_order a
    INNER JOIN cdb_styles s ON a.status_courier = s.id
    LEFT JOIN cdb_address_shipments ad ON ad.order_id = a.order_id
    WHERE $sWhere
    ORDER BY a.order_id DESC
    LIMIT 150");
if ($search !== '') {
    $db->bind(':search', '%' . $search . '%');
}

$orders = [];
foreach ($db->cdp_registros() ?: [] as $o) {
    $state = cdp_riderShipmentState($o->status_label, $o->order_datetime);
    if ($state === 'delivered' || $state === 'cancelled') continue;

    $destCity = trim(($o->recipient_city ?: '') !== '' ? $o->recipient_city : (string) $o->recipient_address);
    $zone = cdp_riderZoneMatch($destCity !== '' ? $destCity : (string) $o->recipient_address);

    $orders[] = [
        'order_id'         => (int) $o->order_id,
        'track'            => $o->order_track,
        'state'            => $state,
        'status_label'     => $o->status_label,
        'status_color'     => $o->status_color,
        'origin'           => trim(($o->sender_city ?: '') !== '' ? $o->sender_city : (string) $o->sender_address),
        'destination'      => $destCity,
        'destination_full' => $o->recipient_address,
        'order_date'       => $o->order_date,
        'zone_id'          => $zone ? (int) $zone->id : null,
        'zone_name'        => $zone ? $zone->zone_name : null,
        'zone_price'       => $zone ? (float) $zone->price : null,
        'in_zone'          => $zone !== null,
    ];
}

// Riders with live status + open workload.
$db->cdp_query("SELECT
        u.id, CONCAT(u.fname, ' ', u.lname) AS name, u.enrollment, u.vehiclecode,
        l.is_online, l.updated, TIMESTAMPDIFF(SECOND, l.updated, NOW()) AS age_s,
        (SELECT COUNT(*) FROM cdb_add_order o
            INNER JOIN cdb_styles st ON o.status_courier = st.id
            WHERE o.driver_id = u.id
              AND LOWER(st.mod_style) NOT LIKE '%deliver%'
              AND LOWER(st.mod_style) NOT LIKE '%cancel%') AS open_jobs
    FROM cdb_users u
    LEFT JOIN cdb_rider_locations l ON l.driver_id = u.id
    WHERE u.userlevel = 3 AND u.active = 1
    ORDER BY open_jobs ASC, u.fname ASC");

$riders = [];
foreach ($db->cdp_registros() ?: [] as $r) {
    $live = ($r->is_online == 1 && $r->age_s !== null && (int) $r->age_s < 300);
    // Smart dispatch score (lower is better): live riders first, then the
    // lightest workload, then the freshest GPS signal.
    $ageMin = $r->age_s !== null ? min((int) $r->age_s / 60, 120) : 120;
    $score = ($live ? 0 : 500) + ((int) $r->open_jobs * 25) + $ageMin;
    $riders[] = [
        'id'        => (int) $r->id,
        'name'      => $r->name,
        'vehicle'   => $r->enrollment,
        'vehicle_code' => $r->vehiclecode,
        'live'      => $live,
        'open_jobs' => (int) $r->open_jobs,
        'score'     => round($score, 1),
    ];
}
usort($riders, function ($a, $b) { return $a['score'] <=> $b['score']; });
if ($riders) $riders[0]['suggested'] = true;

// Zone price list.
$db->cdp_query("SELECT id, zone_name, price, active FROM cdb_rider_zone_prices ORDER BY zone_name ASC");
$zones = [];
foreach ($db->cdp_registros() ?: [] as $z) {
    $zones[] = [
        'id'     => (int) $z->id,
        'name'   => $z->zone_name,
        'price'  => (float) $z->price,
        'active' => (int) $z->active === 1,
    ];
}

echo json_encode([
    'success' => true,
    'now'     => date('c'),
    'orders'  => $orders,
    'riders'  => $riders,
    'zones'   => $zones,
]);
