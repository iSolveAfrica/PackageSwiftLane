<?php
/** Accounts Receivable (AccountsReceivable.dc.html): aging of unpaid invoices (status_invoice 23, due_date). */
require_once 'loader.php';
require_once 'helpers/finance_switch.php';
$user = new User();
$core = new Core();
require_once 'helpers/sl_view.php';
sl_gate('view_receivable_accounts');
cdp_financeGuardPage();
require_once 'views/sl/data/finance.php';
$csv = ($_GET['export'] ?? '') === 'csv';
if ($csv) require_once 'helpers/protected_area.php';
if ($csv && ($area = sl_protectedAreaOf('AccountsReceivable')) !== '') sl_protectedGuard($area, 'Accounts Receivable'); // the file asks for the password like the page
$d = sl_arData($user, $core, $csv); // the file holds every matching row, not only the page shown
if ($csv) {
    $money = sl_userIs('client') || cdp_canViewMoney($user, 'finance');
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="receivables-' . date('Ymd') . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Invoice', 'Type', 'Customer', 'Issued', 'Due', 'Amount', 'Balance', 'Status']);
    foreach ($d['rows'] as $r) fputcsv($out, [$r['inv'], $r['kind'], $r['name'], $r['issued'], $r['due'], $money ? $r['amt'] : '', $money ? $r['bal'] : '', $r['st']]);
    fclose($out);
    exit;
}
sl_render('AccountsReceivable', ['id' => 'ar', 'title' => 'Accounts Receivable', 'board' => 'AccountsReceivable'], $d);
