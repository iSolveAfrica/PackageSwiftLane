<?php
// One cargo exception (?id=): what is held, since when, by whom, and the parcels behind it.
// Phone screen views/sl/phone/ExceptionDetail.php; changes go to ajax/sl/cargo_exception_ajax.php (manage_freight).
require_once 'loader.php';
$user = new User();
$core = new Core();
require_once 'helpers/sl_view.php';
sl_gate('view_freight');
require_once 'views/sl/data/wh_phone.php';
sl_wpStaffOnly();
sl_wpModule('cargo_exceptions.php');
$slId = is_scalar($_GET['id'] ?? null) ? (int) $_GET['id'] : 0;
$slX = sl_wpException($user, $slId);
sl_wpPhoneOnly(sl_route('CargoExceptions', $slX ? ['id' => $slId, 'filter' => 'all'] : []));
if (!$slX) http_response_code(404);
sl_render('ExceptionDetail', ['title' => 'Exception', 'board' => ''], ['x' => $slX]);
