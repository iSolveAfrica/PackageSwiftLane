<?php
/** Payments to check (M-PayVerify): invoices with a proof of payment waiting for a second person. Finance module only. */
require_once 'loader.php';
require_once 'helpers/finance_switch.php';
$user = new User(); $core = new Core();
require_once 'helpers/sl_view.php';
require_once 'helpers/sl_device.php';
sl_gate();
cdp_financeGuardPage();
require_once 'views/sl/data/pay_verify.php';
if (!sl_pvAllowed($user)) { header('Location: error403.php'); exit; }
if (!sl_isPhone()) { header('Location: ' . ($user->cdp_hasPermission(['view_global_payments', 'view_payment_shipment_list', 'view_payment_list']) ? sl_route('Payments') : 'courier_list.php')); exit; }
sl_render('PayVerify', ['id' => 'fin', 'title' => 'Payments to check', 'board' => ''], sl_payVerifyData($user, $core));
