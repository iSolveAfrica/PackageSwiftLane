<?php
/** Developer console, performance targets: the phone targets, and the answer times this server recorded itself (helpers/dev_metrics.php). Phone screen (DevPerf). Computers go to dev_metrics.php. */
require_once 'loader.php';
$user = new User();
$core = new Core();
require_once 'helpers/sl_view.php';
require_once 'views/sl/data/dev_observe.php';
require_once 'views/sl/data/dev_phone_more.php';
sl_dvxGate($user, 'metrics');
require_once 'helpers/protected_area.php';
require_once 'helpers/sl_device.php';
sl_protectedGuard('developer', 'Performance targets');
if (!sl_isPhone()) {
    header('Location: dev_metrics.php');
    exit;
}
sl_render('DevPerf', ['id' => 'devperf', 'title' => 'Performance targets', 'board' => '', 'theme' => 'dk dvx', 'styles' => ['assets/swiftlane/dev_theme.css']], sl_phdPerfData());
