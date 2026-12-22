<?php
/**
 * My HR on a phone (M-MyWeek): the signed-in person's own shift, hours, leave and payslips.
 * There is no id in the address: every figure is read for the session's own user.
 */
require_once 'loader.php';
$user = new User(); $core = new Core();
require_once 'helpers/sl_view.php';
require_once 'helpers/sl_device.php';
sl_gate();
require_once 'helpers/hr_people.php';
if (sl_userIs('client') || cdp_opsRank($user) < 1) { header('Location: error403.php'); exit; }
if (!sl_isPhone()) { header('Location: hrm.php?view=my'); exit; }
$user->cdp_getUserPermissions();
require_once 'views/sl/data/my_hr.php';
sl_render('MyWeek', ['id' => 'my_hr', 'title' => 'My HR', 'board' => ''], sl_myHr((int) $_SESSION['userid']));
