<?php
/**
 * The signed-in rider's own vehicle, papers, last routes and time: only their own record, nothing can be changed here.
 * The office keeps it in Smart Routing (Riders and vehicles). GET range: w, m, 6m, y.
 */
require_once __DIR__ . '/rider_money.php';
require_once __DIR__ . '/smart_routing.php';

function sl_riderVehicleData(): array
{
    $d = sl_rmCtx();
    if (!$d['isRider']) return $d;
    $range = in_array($_GET['range'] ?? '', ['w', 'm', '6m', 'y'], true) ? (string) $_GET['range'] : 'w';
    $d['ready'] = false;
    try {
        rp_ensureSchema();
        $d += ['vehicle' => srv_vehicle(rp_vehicle($d['id'])), 'earlier' => srv_earlier($d['id'], 0, 5), 'stats' => srv_stats($d['id'], $range)];
        $d['ready'] = true;
    } catch (Throwable $e) {
        error_log('[rider_vehicle] ' . $e->getMessage());
    }
    $d['ranges'] = [];
    foreach (['w' => 'Last 7 days', 'm' => 'Last 30 days', '6m' => 'Last 6 months', 'y' => 'Last 12 months'] as $k => $t) $d['ranges'][] = [strtoupper($k), sl_route('RiderVehicle', $k === 'w' ? [] : ['range' => $k]), $k === $range, $t];
    return $d;
}
