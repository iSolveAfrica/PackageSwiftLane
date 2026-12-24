<?php
/** My payments (M-CPayments): the customer's own payment history, every source (views/sl/data/customer_money.php). */
require_once 'loader.php';
require_once 'helpers/finance_switch.php';
cdp_financeGuardPage();
$user = new User();
$core = new Core();
require_once 'helpers/sl_view.php';
sl_gate();
if (!sl_userIs('client')) { header('Location: error403.php?from=my_payments'); exit; }
sl_gate('view_my_bills');
require_once 'views/sl/data/customer_money.php';
$d = sl_cmPaymentsData($user, $core);
if (($_GET['export'] ?? '') === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="my-payments-' . date('Ymd') . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Reference', 'Date', 'Bill', 'Method', 'Amount', 'Status']);
    foreach ($d['rows'] as $r) fputcsv($out, [$r['ref'], $r['date'], $r['inv'], $r['method'], $r['amt'], $r['st']]);
    fclose($out);
    exit;
}
sl_render('MyPayments', ['id' => 'mybills', 'title' => 'Payments', 'board' => 'MyBills'], $d);
