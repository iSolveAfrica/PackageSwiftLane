<?php
/** Menu (M-CAccount): the customer's full menu, one row for every customer screen. Data: sl_caAccountData(). */
require_once 'loader.php';
$user = new User(); $core = new Core();
require_once 'helpers/sl_view.php';
sl_gate();
if (!sl_userIs('client')) { header('Location: error403.php'); exit; }
require_once 'helpers/sl_mx.php';
require_once 'views/sl/data/customer_app.php';
sl_render('CustomerMenu', sl_mxPage(['id' => 'account', 'title' => 'Menu', 'board' => 'CustomerApp', 'scripts' => ['dataJs/sl/customer_app.js']]), sl_caAccountData($user, $core, $userData));
