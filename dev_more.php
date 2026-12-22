<?php
/** Developer console, the Menu of its bottom bar: every developer page this person may open, with search, pins and recent pages. Phone screen (views/sl/phone/DevMore.php). Computers go to dev_console.php. */
require_once 'loader.php';
$user = new User();
$core = new Core();
require_once 'helpers/sl_view.php';
require_once 'views/sl/data/dev_observe.php';
require_once 'views/sl/data/dev_phone_more.php';
sl_phdAnyGate($user);
require_once 'helpers/protected_area.php';
require_once 'helpers/sl_device.php';
sl_protectedGuard('developer', 'Developer tools');
if (!sl_isPhone()) {
    header('Location: dev_console.php');
    exit;
}
sl_render('DevMore', ['id' => 'devmore', 'title' => 'Developer tools', 'board' => '', 'theme' => 'dk dvx', 'styles' => ['assets/swiftlane/dev_theme.css']], sl_phdMoreData($user));
