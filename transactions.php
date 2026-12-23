<?php
/** Transactions (Transactions.dc.html): every payment in and refund out, all sources. */
require_once 'loader.php';
require_once 'helpers/finance_switch.php';
$user = new User();
$core = new Core();
require_once 'helpers/sl_view.php';
sl_gate('view_transactions');
cdp_financeGuardPage();
require_once 'views/sl/data/finance.php';
$csv = ($_GET['export'] ?? '') === 'csv';
if ($csv) require_once 'helpers/protected_area.php';
if ($csv && ($area = sl_protectedAreaOf('Transactions')) !== '') sl_protectedGuard($area, 'Transactions'); // the file asks for the password like the page
$d = sl_transactionsData($user, $core, $csv); // the file holds every matching row, not only the page shown
if ($csv) {
    $money = cdp_canViewMoney($user, 'finance');
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="transactions-' . date('Ymd') . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Reference', 'Date', 'Customer', 'Invoice', 'Method', 'Amount', 'Status']);
    foreach ($d['rows'] as $r) fputcsv($out, [$r['ref'], $r['at'], $r['name'], $r['inv'], $r['method'], $money ? $r['amt'] : '', $r['st']]);
    fclose($out);
    exit;
}
sl_render('Transactions', ['id' => 'fin', 'title' => 'Transactions', 'board' => 'Transactions'], $d);
