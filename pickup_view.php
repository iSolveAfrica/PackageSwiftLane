<?php
/**
 * One pickup request (design: M-CPickupView): the customer's own home pickup (cdb_add_order with is_pickup = 1).
 * Staff with view_pickup_list may open any pickup in their scope. Cancelling posts to ajax/sl/pickup_ajax.php op=cancel.
 */
require_once 'loader.php';
$user = new User(); $core = new Core();
require_once 'helpers/sl_view.php';
sl_gate(sl_userIs('client') ? null : 'view_pickup_list');
require_once 'helpers/sl_mx.php';
require_once 'views/sl/data/pickup_view.php';
$d = sl_pickupViewData($user, $core, (int) ($_GET['id'] ?? 0));
if (!empty($d['missing'])) { http_response_code(404); }
sl_render('PickupView', sl_mxPage(['id' => 'pickup', 'title' => !empty($d['trk']) ? 'Pickup ' . $d['trk'] : 'Pickup', 'board' => 'Pickups']), $d);
