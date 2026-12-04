<?php
/**
 * Delivery time link (design: M-CSlot). Online booking of a delivery window is retired (comms schema 2; helpers/comms.php
 * keeps cdb_comm_delivery_slots for history only), so this page is the design's "link closed" state: the parcel the
 * link was sent for (?t= signed token), the hub's phone and a way to track or sign in. HTTP 410 as before.
 * The "choose a day and window" state has no backend to book into and is not shown.
 */
require_once 'loader.php';
require_once 'helpers/ops_db.php';
$user = new User();
$core = new Core();
require_once 'helpers/sl_view.php';
require_once 'helpers/sl_mx.php';
http_response_code(410);
header('Cache-Control: no-store');
$id = cdp_opsVerify('slot', (string) ($_GET['t'] ?? ''));
$slot = null;
if ($id > 0 && sl_tableExists('cdb_comm_delivery_slots')) {
    $slot = sl_row('SELECT entity_ref, slot_date, slot_window, status FROM cdb_comm_delivery_slots WHERE id = :id', [':id' => $id]);
}
$d = [
    'ref' => (string) ($slot->entity_ref ?? ''),
    'booked' => $slot && $slot->slot_date ? sl_date($slot->slot_date, 'D j M') . ($slot->slot_window ? ', ' . $slot->slot_window : '') : '',
    'phone' => trim((string) ($core->c_phone ?? '')), 'email' => trim((string) ($core->site_email ?? '')),
    'signedIn' => $user->cdp_loginCheck(), 'site' => (string) ($core->site_name ?? 'Swift Lane'),
];
sl_render('DeliverySlot', sl_mxPage(['id' => 'slot', 'title' => 'Delivery link', 'board' => 'DeliverySlot', 'plain' => true]), $d);
