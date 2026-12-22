<?php
/**
 * Get my parcel (board M-CChoose): collect a ready parcel with its code, or have it delivered. The customer's own
 * parcels only: ?id=ID&t=air|sea. Computers get the parcel's own page, which has the same two ways.
 */
require_once 'loader.php';
$user = new User();
$core = new Core();
require_once 'helpers/sl_view.php';
require_once 'helpers/sl_device.php';
sl_gate();
if (!sl_userIs('client')) { header('Location: error403.php'); exit; }
header('Cache-Control: private, no-store');
require_once 'views/sl/data/get_parcel.php';
$d = sl_getParcelData((int) $_SESSION['userid'], (int) ($_GET['id'] ?? 0), (is_string($_GET['t'] ?? null) ? $_GET['t'] : 'air'));
if (!sl_isPhone()) { header('Location: ' . (empty($d['missing']) ? $d['p']['href'] : sl_route('PickupCodes'))); exit; }
if (!empty($d['missing'])) http_response_code(404);
sl_render('GetParcel', ['id' => 'codes', 'title' => 'Get my parcel', 'board' => ''], $d);
