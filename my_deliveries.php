<?php
/**
 * My deliveries (design: M-CDeliveries) and one finished delivery (M-CDelivView): a customer's door-delivery requests.
 * ?id=N opens one request; an active request (quoted, pending, assigned, on route, failed) goes to its live screen
 * (delivery_request.php / delivery_done.php), a delivered or cancelled one gets the detail here.
 */
require_once 'loader.php';
$user = new User(); $core = new Core();
require_once 'helpers/sl_view.php';
sl_gate();
if (!sl_userIs('client')) { header('Location: error403.php?from=my_deliveries'); exit; }
header('Cache-Control: private, no-store');
require_once 'helpers/sl_mx.php';
require_once 'views/sl/data/my_deliveries.php';
$id = (int) ($_GET['id'] ?? 0);
if ($id > 0) {
    $d = sl_deliveryViewData((int) $_SESSION['userid'], $id);
    $r = $d['request'];
    if ($r && in_array($r->state, ['awaiting_price', 'quoted'], true)) { header('Location: ' . sl_route('DeliveryRequest', ['id' => $id])); exit; }
    if ($r && in_array($r->state, ['pending', 'assigned', 'onroute', 'failed'], true)) { header('Location: ' . sl_route('DeliveryDone', ['id' => $id])); exit; }
    if (!$r) { http_response_code(404); }
    sl_render('DeliveryView', sl_mxPage(['id' => 'deliveries', 'title' => $r ? 'Delivery DL-' . (int) $r->id : 'Delivery', 'board' => 'CustomerApp']), $d);
    exit;
}
sl_render('MyDeliveries', sl_mxPage(['id' => 'deliveries', 'title' => 'My deliveries', 'board' => 'CustomerApp']), sl_myDeliveriesData((int) $_SESSION['userid'], (string) ($_GET['filter'] ?? 'all')));
