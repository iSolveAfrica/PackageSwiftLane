<?php
// *************************************************************************
// * Swiftlane - Integrated Web Shipping System                            *
// * Copyright (c) iSolveAfrica Ltd. All rights reserved.                  *
// *************************************************************************
// Rider live tracking (Swift Lane UI: views/sl/pages/RiderTracking.php).
// Staff see every record assigned to a rider, across all riders, with a rider filter;
// riders see the jobs assigned to them (sl_opsScope limits rows to driver_id).
require_once("loader.php");
$user = new User();
$core = new Core();
require_once 'helpers/sl_view.php';
sl_gate();
require_once 'views/sl/data/track_console.php';
if (sl_userIs('client')) {
    header('Location: live_tracking.php');
    exit;
}
$rider = sl_userIs('driver');
if (!sl_tcKinds($user, 'all')) {
    header('Location: error403.php');
    exit;
}
$q = mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 100);
$filter = (string) ($_GET['f'] ?? 'all');
$riderSel = $rider ? 0 : (int) ($_GET['rider'] ?? 0);
$opt = ['q' => $q, 'filter' => $filter, 'riders' => true];
if ($riderSel) $opt['driver'] = $riderSel;
$tc = sl_trackConsoleData($user, $core, 'all', 60, $opt);
$d = ['tc' => $tc, 'client' => false, 'rider' => $rider, 'q' => $q, 'filter' => $tc['filter'],
    'riders' => $rider ? [] : sl_tcRiders($user), 'riderSel' => $riderSel];
sl_render('RiderTracking', ['id' => 'ridertrack', 'title' => $rider ? 'My route' : 'Rider live tracking', 'board' => 'RiderTracking', 'wide' => true], $d);
