<?php
/** Signed-in devices (M-Sessions): where the person's own account is open, with sign-out for the others. Every signed-in person. */
require_once 'loader.php';
$user = new User(); $core = new Core();
require_once 'helpers/sl_view.php';
require_once 'views/sl/data/phone_personal.php';
sl_gate();
require_once 'helpers/user_sessions.php';
sl_ppPhoneOnly(sl_route('AccountSecurity'));
$uid = (int) $_SESSION['userid'];
sl_render('Sessions', ['title' => 'Signed-in devices', 'board' => ''], ['list' => us_list($uid), 'viewing' => us_viewingAs(), 'ended' => isset($_GET['ended']) ? max(0, (int) $_GET['ended']) : null]);
