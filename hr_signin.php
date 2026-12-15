<?php
// Sign in for work: staff confirm they are at (within the radius of) an office
// they are assigned to before the app opens (helpers/hr_access.php). Shown
// only when the setting is on and the person is not an administrator.
require_once 'loader.php';
$user = new User();
$core = new Core();
require_once 'helpers/sl_view.php';
sl_gate();
require_once 'helpers/hr_access.php';
[$rank, $agency] = hr_accessRank();
$cfg = hr_accessConfig(true);
if (!$cfg['geo'] || !hr_accessApplies($rank, $agency, $cfg) || !empty($_SESSION['hr_geo_ok'])) {
    header('Location: index.php');
    exit;
}
$offices = hr_accessOffices((int) $_SESSION['userid'], $cfg);
sl_render('HrSignin', ['id' => '', 'title' => 'Sign in for work', 'board' => 'HrSignin', 'plain' => true, 'scripts' => ['dataJs/hr_signin.js']],
    ['name' => trim(($user->name ?? '') ?: ($_SESSION['name'] ?? $_SESSION['username'] ?? '')), 'offices' => $offices, 'radius' => $cfg['radius_m']]);
