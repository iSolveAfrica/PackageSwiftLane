<?php
/**
 * This bill changed (board M-CBillChange): what one parcel cost before and what it costs now. The customer's own
 * parcels only: ?id=ID&t=air|sea. Computers get the parcel's own page, which shows the price.
 */
require_once 'loader.php';
require_once 'helpers/finance_switch.php';
$user = new User();
$core = new Core();
require_once 'helpers/sl_view.php';
require_once 'helpers/sl_device.php';
sl_gate();
if (!sl_userIs('client')) { header('Location: error403.php'); exit; }
header('Cache-Control: private, no-store');
if (!cdp_financeEnabled()) {
    if (!sl_isPhone()) { header('Location: ' . sl_route('MyParcels')); exit; }
    $d = ['off' => true];
} else {
    require_once 'views/sl/data/bill_change.php';
    $d = sl_billChangeData((int) $_SESSION['userid'], (int) ($_GET['id'] ?? 0), (is_string($_GET['t'] ?? null) ? $_GET['t'] : 'air'));
    if (!sl_isPhone()) { header('Location: ' . (empty($d['missing']) ? $d['p']['href'] : sl_route('MyBills'))); exit; }
    if (!empty($d['missing'])) http_response_code(404);
}
sl_render('BillChange', ['id' => 'mybills', 'title' => 'Bill change', 'board' => ''], $d);
