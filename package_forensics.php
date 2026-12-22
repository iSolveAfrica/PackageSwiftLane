<?php
// *************************************************************************
// * Swiftlane - Package Input Forensic Audit (read-only)                  *
// * Copyright (c) iSolveAfrica Ltd. All rights reserved.                  *
// *************************************************************************

require_once("loader.php");
require_once(__DIR__ . "/helpers/rbac.php");
require_once(__DIR__ . "/helpers/package_forensics.php");

$user = new User();
$core = new Core();

if ($user->cdp_loginCheck() == true) {

    // Admin / Super Admin with the activity-log permission: this page shows
    // every employee's actions.
    $roleId = (int) $user->userlevel;
    $isAdmin = cdp_roleHasFlag($roleId, 'is_admin') || cdp_roleHasFlag($roleId, 'is_superadmin');
    if (!$isAdmin || !$user->cdp_hasPermission('view_activity_logs')) {
        header("location: error403.php");
        exit;
    }

    $pf_from = cdp_pfDate($_GET['from'] ?? '', date('Y-m-d', strtotime('monday last week')));
    $pf_to   = cdp_pfDate($_GET['to'] ?? '', date('Y-m-d'));
    if ($pf_from > $pf_to) {
        list($pf_from, $pf_to) = array($pf_to, $pf_from);
    }
    $pf_q = trim((string) ($_GET['q'] ?? ''));

    $pf_records  = cdp_pfRecords($pf_from, $pf_to);
    $pf_attempts = cdp_pfRejectedAttempts($pf_from, $pf_to);
    $pf_ghosts   = cdp_pfGhostNumbers($pf_from, $pf_to, $pf_records, $pf_attempts);
    $pf_removals = cdp_pfRemovals($pf_from, $pf_to);
    $pf_prints   = cdp_pfOrphanPrints($pf_from, $pf_to);
    $pf_dupes    = cdp_pfDuplicates();
    $pf_lookup   = $pf_q !== '' ? cdp_pfLookup($pf_q) : null;

    if (($_GET['export'] ?? '') === 'csv') {
        $pf_timeline = cdp_pfTimeline($pf_from, $pf_to, 100000);
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="package_forensic_audit_' . $pf_from . '_to_' . $pf_to . '.csv"');
        $fh = fopen('php://output', 'w');
        fwrite($fh, "\xEF\xBB\xBF");
        fputcsv($fh, ['Package input forensic audit', $pf_from . ' to ' . $pf_to, 'generated ' . date('Y-m-d H:i:s')]);
        $sum = [];
        foreach (cdp_pfByDay($pf_records) as $day => $rows) {
            $c = ['day' => $day, 'weekday' => date('l', strtotime($day)), 'total' => count($rows), 'Shipment' => 0, 'Pickup' => 0, 'Package' => 0];
            foreach ($rows as $r) { $c[$r['type']]++; }
            $sum[] = $c;
        }
        cdp_pfCsvSection($fh, 'Summary by day', $sum);
        cdp_pfCsvSection($fh, 'Ghost numbers (handed out, never saved)', $pf_ghosts);
        cdp_pfCsvSection($fh, 'Refused / failed save attempts', $pf_attempts);
        cdp_pfCsvSection($fh, 'All records entered', $pf_records);
        cdp_pfCsvSection($fh, 'Deletions and cancellations', $pf_removals);
        cdp_pfCsvSection($fh, 'Prints of records that no longer exist', $pf_prints);
        cdp_pfCsvSection($fh, 'Duplicate numbers (all time)', $pf_dupes);
        cdp_pfCsvSection($fh, 'Full package-input activity timeline', $pf_timeline);
        fclose($fh);
        exit;
    }

    require_once 'helpers/sl_view.php';
    require_once 'helpers/sl_phone.php';
    if (sl_phoneView('PackageForensics') !== '') {
        require_once 'views/sl/data/phone_admin.php';
        sl_render('PackageForensics', ['title' => 'Package trace', 'board' => ''], pa_packageTrace($user, $pf_q, $pf_lookup) + ['from' => $pf_from, 'to' => $pf_to, 'records' => count($pf_records), 'ghosts' => $pf_ghosts, 'attempts' => $pf_attempts, 'removals' => $pf_removals, 'prints' => $pf_prints, 'dupes' => $pf_dupes]);
        exit;
    }

    $pf_timeline = cdp_pfTimeline($pf_from, $pf_to, 2000);
    include('views/reports/package_forensics/package_forensics.php');

} else {
    header("location: login.php");
    exit;
}
