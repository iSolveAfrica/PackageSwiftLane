<?php
// *************************************************************************
// * Swiftlane - Integrated Web Shipping System                            *
// * Copyright (c) iSolveAfrica Ltd. All rights reserved.                  *
// *************************************************************************
// Edit a client account (Swift Lane design: views/sl/pages/CustomerEdit.php). ?user=<id> (or ?id=<id>)
require_once 'loader.php';
$user = new User();
$core = new Core();
require_once 'helpers/sl_view.php';
require_once 'helpers/sl_form.php';
sl_gate('edit_client');
// The Customers role holds edit_client for its own account only: a signed-in customer goes to their own details page.
if (sl_userIs('client')) {
    header('Location: customers_profile_edit.php?edit=1');
    exit;
}
require_once 'views/sl/data/account_edit.php';
$d = sl_customerEditData($user, (int) ($_GET['user'] ?? $_GET['id'] ?? 0));
if (!$d) {
    header('Location: users_list.php');
    exit;
}
if (!empty($d['notClient'])) {
    header('Location: ' . sl_route('Customers'));
    exit;
}
// Agency and driver accounts (rank below staff) only open customers of their own agency.
require_once 'helpers/ajax_guard.php';
if (cdp_roleRankById((int) $user->userlevel) < 2 && !cdp_ajaxRowInAgencyScope((object) ['agency' => (int) ($d['row']->agency_id ?? 0)])) {
    header('Location: ' . sl_route('Customers'));
    exit;
}
sl_render('CustomerEdit', ['id' => 'cust', 'title' => 'Edit ' . $d['name'], 'board' => 'AddCustomer'], $d);
