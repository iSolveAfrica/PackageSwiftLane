<?php
require_once 'loader.php';
$user = new User(); $core = new Core();
require_once 'helpers/sl_view.php';
sl_gate();
if (!sl_userIs('client')) { header('Location: error403.php'); exit; }
// Codes are credentials for handover: never cache them or accept an owner from the URL.
header('Cache-Control: private, no-store');
header('Referrer-Policy: same-origin');
require_once 'views/sl/data/pickup_codes.php';
// ?code=ID on a phone: one of the customer's own live codes, hidden until they ask (board M-CCodeView). Computers get the list.
if (isset($_GET['code'])) {
    require_once 'helpers/sl_device.php';
    if (!sl_isPhone()) { header('Location: ' . sl_route('PickupCodes')); exit; }
    require_once 'views/sl/data/get_parcel.php';
    $view = sl_pickupCodeView((int) $_SESSION['userid'], (int) $_GET['code']);
    if (!$view) http_response_code(404);
    sl_render('PickupCodeView', ['id' => 'codes', 'title' => 'Pickup code', 'board' => ''], ['view' => $view]);
    exit;
}
sl_render('PickupCodes', ['id' => 'codes', 'title' => 'My pickup codes', 'board' => 'PickupCodes'], sl_pickupCodesData((int) $_SESSION['userid']));
