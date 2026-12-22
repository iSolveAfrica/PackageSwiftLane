<?php
/** Developer console, release evidence: the running commit, recorded deployments and checks. Only what this server can read; nothing is assumed. Phone screen (DevRelease). Computers go to dev_deployments.php. */
require_once 'loader.php';
$user = new User();
$core = new Core();
require_once 'helpers/sl_view.php';
require_once 'views/sl/data/dev_observe.php';
require_once 'views/sl/data/dev_phone_more.php';
sl_dvxGate($user, 'deployments');
require_once 'helpers/protected_area.php';
require_once 'helpers/sl_device.php';
sl_protectedGuard('developer', 'Release evidence');
if (!sl_isPhone()) {
    header('Location: dev_deployments.php');
    exit;
}
sl_render('DevRelease', ['id' => 'devrelease', 'title' => 'Release evidence', 'board' => '', 'theme' => 'dk dvx', 'styles' => ['assets/swiftlane/dev_theme.css']], sl_phdReleaseData($user));
