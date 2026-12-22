<?php
/** Swift Lane Shield, ISO readiness: the ISO/IEC 27001 policy register (helpers/dev_shield.php). A readiness view, never a claim of certification. ?control=5.30 opens one control. Writes: ajax/sl/dev_shield_ajax.php. Phone screen (IsoReady). Computers go to dev_console.php#iso. */
require_once 'loader.php';
$user = new User();
$core = new Core();
require_once 'helpers/sl_view.php';
require_once 'views/sl/data/dev_observe.php';
require_once 'views/sl/data/dev_phone_more.php';
sl_dvxGate($user, 'overview');
require_once 'helpers/protected_area.php';
require_once 'helpers/sl_device.php';
sl_protectedGuard('developer', 'ISO readiness');
if (!sl_isPhone()) {
    header('Location: dev_console.php#iso');
    exit;
}
sl_render('IsoReady', ['id' => 'isoready', 'title' => 'ISO readiness', 'board' => '', 'theme' => 'dk dvx', 'styles' => ['assets/swiftlane/dev_theme.css']], sl_phdIsoData($user));
