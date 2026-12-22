<?php
/**
 * Expenses and bills on a phone (M-ExpBills): one list of drafts, bills to pay, paid and voided documents.
 * Accounting's own page does the work (accounting.php: permissions, CSRF, actions); only the screen and the way back differ.
 */
require_once 'loader.php';
$user = new User(); $core = new Core();
require_once 'helpers/sl_view.php';
require_once 'helpers/sl_device.php';
require_once 'helpers/finance_switch.php';
require_once 'helpers/accounting.php';
require_once 'helpers/protected_area.php';
require_once 'helpers/export_guard.php';
sl_gate();
cdp_financeGuardPage();
if (!acc_allowed($user)) { header('Location: error403.php'); exit; }
if (!sl_isPhone()) { header('Location: accounting_expenses.php'); exit; }
sl_protectedGuard('finance', 'Expenses and bills');   // the same password question as every accounting page
require_once 'views/sl/data/expenses_bills.php';
if (($_GET['export'] ?? '') === 'csv') { if (!cdp_canExportData()) cdp_exportDeny(); sl_expBillsCsv((new Conexion())->dbh); exit; }
$accView = 'expenses';
$accBack = 'expenses_bills.php' . (in_array($_GET['tab'] ?? '', ['draft', 'pay', 'void'], true) ? '?tab=' . $_GET['tab'] : '');
$accRender = 'ExpBills';
require __DIR__ . '/accounting.php';
