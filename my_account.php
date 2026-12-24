<?php
/**
 * My account (M-CMyAccount): the customer's own overview. On the web the page keeps the account hub board
 * (views/sl/pages/MyAccount.php); on a phone views/sl/phone/MyAccount.php renders the design's overview from
 * sl_userHomeData() (views/sl/data/portal.php) under $d['home']. The full menu (M-CAccount) is customer_menu.php.
 */
require_once 'loader.php';
$user = new User(); $core = new Core();
require_once 'helpers/sl_view.php';
sl_gate();
if (!sl_userIs('client')) { header('Location: error403.php?from=my_account'); exit; }
require_once 'helpers/sl_mx.php';
require_once 'helpers/sl_phone.php';
require_once 'views/sl/data/customer_app.php';
$d = sl_caAccountData($user, $core, $userData);
if (sl_phoneView('MyAccount') !== '') {
    require_once 'views/sl/data/portal.php';
    $uid = (int) $_SESSION['userid'];
    $home = sl_userHomeData($user, $core, $userData);
    // Money this year (own bills and payments only), as numbers for the bar.
    $home['billedYear'] = $home['finance'] ? (float) sl_scalar("SELECT COALESCE(SUM(total_order),0) FROM cdb_add_order WHERE sender_id = :u AND is_deleted = 0 AND status_courier <> 21 AND YEAR(order_date) = YEAR(CURDATE())", [':u' => $uid]) : 0.0;
    $home['paidYear'] = $home['finance'] ? (float) sl_scalar("SELECT COALESCE(SUM(total_order),0) FROM cdb_add_order WHERE sender_id = :u AND is_deleted = 0 AND status_invoice IN (1,19) AND YEAR(order_date) = YEAR(CURDATE())", [':u' => $uid]) : 0.0;
    $home['owedYear'] = $home['finance'] ? (float) sl_scalar("SELECT COALESCE(SUM(total_order),0) FROM cdb_add_order WHERE sender_id = :u AND is_deleted = 0 AND status_courier <> 21 AND status_invoice IN (2,23) AND YEAR(order_date) = YEAR(CURDATE())", [':u' => $uid]) : 0.0;
    // Favourite route and average parcel (air vs sea, by count).
    $fav = sl_row("SELECT CASE WHEN order_item_category = 27 THEN 'sea' ELSE 'air' END AS mode, COUNT(*) AS n FROM cdb_add_order WHERE sender_id = :u AND is_deleted = 0 GROUP BY mode ORDER BY n DESC", [':u' => $uid]);
    $home['favMode'] = $fav ? (string) $fav->mode : '';
    $home['favN'] = $fav ? (int) $fav->n : 0;
    $avg = sl_row("SELECT COUNT(*) AS n, COALESCE(AVG(total_weight),0) AS kg, COALESCE(AVG(total_order),0) AS amt FROM cdb_add_order WHERE sender_id = :u AND is_deleted = 0 AND status_courier <> 21", [':u' => $uid]);
    $home['allN'] = $avg ? (int) $avg->n : 0;
    $home['avgKg'] = $avg ? (float) $avg->kg : 0.0;
    $home['avgAmt'] = $avg ? (float) $avg->amt : 0.0;
    // Open support requests (M-CTickets).
    $home['openReq'] = 0; $home['waitReq'] = null;
    if (sl_tableExists('cdb_cs_tickets')) {
        $home['openReq'] = (int) sl_scalar("SELECT COUNT(*) FROM cdb_cs_tickets WHERE customer_id = :u AND is_internal = 0 AND merged_into IS NULL AND status NOT IN ('resolved','closed')", [':u' => $uid]);
        $w = sl_row("SELECT public_ref FROM cdb_cs_tickets WHERE customer_id = :u AND is_internal = 0 AND merged_into IS NULL AND status = 'pending_customer' ORDER BY last_activity_at DESC", [':u' => $uid]);
        $home['waitReq'] = $w ? (string) $w->public_ref : null;
    }
    $home['nextPickup'] = sl_tableExists('cdb_delivery_requests') ? sl_row("SELECT created_at FROM cdb_delivery_requests WHERE customer_id = :u AND state IN ('pending','assigned') ORDER BY id DESC", [':u' => $uid]) : null;
    $d['home'] = $home;
}
sl_render('MyAccount', sl_mxPage(['id' => 'account', 'title' => 'My account', 'board' => 'CustomerApp', 'scripts' => ['dataJs/sl/customer_app.js']]), $d);
