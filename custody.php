<?php
// Custody trail: who held one parcel, from its tracking events, warehouse scans and the hand-out log (?id=&t=air|sea).
// Phone screen views/sl/phone/Custody.php.
require_once 'loader.php';
$user = new User();
$core = new Core();
require_once 'helpers/sl_view.php';
$slT = ($_GET['t'] ?? '') === 'sea' ? 'sea' : 'air';
$slId = is_scalar($_GET['id'] ?? null) ? (int) $_GET['id'] : 0;
require_once 'views/sl/data/wh_phone.php';
sl_gate(SL_WP_SEE[$slT]);
sl_wpStaffOnly();
sl_wpModule($slT === 'sea' ? 'customer_packages_list.php' : 'courier_list.php');
$slC = sl_wpCustody($slT, $slId);
sl_wpPhoneOnly($slC && $slC['href'] !== '' ? $slC['href'] : sl_route('LockerSearch'));
if (!$slC) http_response_code(404);
sl_render('Custody', ['title' => 'Custody trail', 'board' => ''], ['c' => $slC]);
