<?php
// My queue (bottom bar of the staff app): the signed-in person's own work. Phone screen views/sl/phone/MyQueue.php.
require_once 'loader.php';
$user = new User();
$core = new Core();
require_once 'helpers/sl_view.php';
sl_gate();
require_once 'views/sl/data/wh_phone.php';
sl_wpStaffOnly();
sl_wpPhoneOnly(sl_route('Workspace'));
sl_render('MyQueue', ['title' => 'My queue', 'board' => ''], sl_wpQueue($user, $userData));
