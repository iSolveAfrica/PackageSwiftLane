<?php
/** Support records (M-SupRecords): calls, follow-ups and linked parcels. ?ticket=ID, ?customer=ID, or everybody. Support staff only. */
require_once 'loader.php';
$user = new User();
$core = new Core();
require_once 'helpers/sl_view.php';
require_once 'helpers/sl_phone.php';
require_once 'helpers/support_king.php';
sl_gate();
if (!cdp_csIsAgent($user)) {
    header('Location: error403.php');
    exit;
}
$ticket = max(0, (int) ($_GET['ticket'] ?? 0));
$customer = $ticket ? 0 : max(0, (int) ($_GET['customer'] ?? 0));
if (!sl_isPhone()) {
    header('Location: ' . ($ticket ? sl_route('CsTicket', ['id' => $ticket]) : ($customer ? sl_route('CsCustomer', ['id' => $customer]) : sl_route('CsInbox'))));
    exit;
}
require_once 'views/sl/data/support_phone.php';
sl_render('SupRecords', ['id' => 'tickets', 'title' => 'Support records', 'board' => ''], ['r' => sl_csRecordsData($user, $ticket, $customer)]);
