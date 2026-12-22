<?php
/**
 * Photo and name on a phone (boards M-CPhoto for customers, M-MyPhoto for staff): the signed-in person's own photo,
 * icon and name. Same data and the same self-only endpoints as the web page ai_studio.php, which computers get.
 */
require_once 'loader.php';
$user = new User();
$core = new Core();
require_once 'helpers/sl_view.php';
require_once 'helpers/sl_device.php';
sl_gate();
if (!sl_isPhone()) { header('Location: ' . sl_route('AiStudio')); exit; }
require_once 'views/sl/data/portal.php';
sl_render('MyPhoto', ['id' => 'profile', 'title' => 'Photo and name', 'board' => ''], sl_profileStudioData($user, $core, $userData));
