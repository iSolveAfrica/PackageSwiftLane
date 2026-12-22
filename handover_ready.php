<?php
// Ready to hand over: parcels waiting at the counter or for a rider, longest first. ?show=ready|past|week|pay|bay|rider &q=
// Phone screen views/sl/phone/HandoverReady.php; bays move with ajax/sl/warehouse_ajax.php op=move.
require_once 'loader.php';
$user = new User();
$core = new Core();
require_once 'helpers/sl_view.php';
sl_gate(['warehouse_view', 'view_warehouse_delivery']);
require_once 'views/sl/data/wh_phone.php';
sl_wpStaffOnly();
sl_wpModule('warehouse.php');
sl_wpPhoneOnly($user->cdp_hasPermission('warehouse_view') ? sl_route('Warehouse') : sl_route('WarehouseDelivery'));
sl_render('HandoverReady', ['title' => 'Ready to hand over', 'board' => ''], sl_wpReady($user, (string) (is_string($_GET['show'] ?? null) ? $_GET['show'] : 'ready'), mb_substr(trim(is_string($_GET['q'] ?? null) ? $_GET['q'] : ''), 0, 80)));
