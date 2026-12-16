<?php
// *************************************************************************
// *                                                                       *
// * Swiftlane - Integrated Web Shipping System                            *
// * Copyright (c) iSolveAfrica Ltd. All rights reserved.                  *
// *                                                                       *
// *************************************************************************

// Numbers issued per person on the add forms (see helpers/unique_ids.php).
//   action=new    scope=order_no|package_no   issue a brand-new number to me
//   action=status scope=...  value=...        what the system knows about it
//   action=unsaved scope=...                  my numbers that are NOT saved

require_once("../loader.php");
require_once(__DIR__ . "/../helpers/unique_ids.php");
require_once(__DIR__ . "/../helpers/ajax_guard.php");
require_login();

header('Content-Type: application/json');

$scope  = $_REQUEST['scope'] ?? '';
$action = $_REQUEST['action'] ?? '';
$userId = (int) ($_SESSION['userid'] ?? 0);

if (!in_array($scope, ['order_no', 'package_no'], true) || $userId <= 0) {
    echo json_encode(['ok' => false, 'error' => 'Invalid request']);
    exit;
}

switch ($action) {
    case 'new':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['ok' => false, 'error' => 'POST required']);
            exit;
        }
        echo json_encode(['ok' => true, 'order_no' => cdp_uidHoldNew($scope, $userId)]);
        break;

    case 'status':
        $prefix = cdp_sanitize($_REQUEST['prefix'] ?? '');
        $value  = cdp_sanitize($_REQUEST['value'] ?? '');
        $st = cdp_uidStatus($scope, $value, $prefix);
        echo json_encode(['ok' => true, 'state' => $st['state'], 'message' => $st['message'],
                          'mine' => $st['held_by'] === $userId]);
        break;

    case 'unsaved':
        $out = [];
        foreach (cdp_uidUnsavedFor($scope, $userId, 50) as $r) {
            $out[] = ['order_no' => $r->value, 'issued_at' => $r->created_at];
        }
        echo json_encode(['ok' => true, 'unsaved' => $out]);
        break;

    default:
        echo json_encode(['ok' => false, 'error' => 'Unknown action']);
}
