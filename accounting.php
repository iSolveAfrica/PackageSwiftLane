<?php
require_once __DIR__ . '/loader.php';
$user = new User();
$core = new Core();
require_once __DIR__ . '/helpers/sl_view.php';
require_once __DIR__ . '/helpers/finance_switch.php';
require_once __DIR__ . '/helpers/rbac.php';
require_once __DIR__ . '/helpers/accounting_currency.php';
sl_gate('view_financial_overview');
cdp_financeGuardPage();
if (!cdp_canViewMoney($user, 'finance')) {
    header('Location: error403.php');
    exit;
}
$today = date('Y-m-d');
$date = is_string($_GET['date'] ?? null) ? $_GET['date'] : $today;
$amount = is_string($_GET['amount'] ?? null) ? $_GET['amount'] : '100.00';
$d = ['date' => $date, 'amount' => $amount, 'error' => '', 'conversion' => null];
try {
    sl_accountingDate($date);
    if ($date > $today) {
        throw new InvalidArgumentException('Choose today or an earlier date.');
    }
    $instant = new DateTimeImmutable($date === $today ? 'now' : $date . ' 23:59:59');
    $rate = sl_accountingRate((new Conexion())->dbh, $instant);
    $rate['usd_minor'] = sl_accountingMinor($amount);
    $rate['ghs_minor'] = sl_accountingConvert($rate['usd_minor'], $rate['rate']);
    $d['conversion'] = $rate;
} catch (InvalidArgumentException | DomainException $e) {
    $d['error'] = $e->getMessage();
} catch (Throwable $e) {
    error_log('Accounting currency preview: ' . $e->getMessage());
    $d['error'] = 'Exchange rate history is unavailable. Please contact your administrator.';
}
header('Cache-Control: private, no-store');
sl_render('AccountingCurrency', ['id' => 'accounting', 'title' => 'Accounting',
    'board' => 'AccountingCurrency'], $d);
