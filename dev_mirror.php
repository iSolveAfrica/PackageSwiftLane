<?php
/**
 * Developer console › Live mirror: until staging becomes the live site, staging's business data follows
 * live's database every 15 minutes (helpers/live_mirror.php). Writes: ajax/sl/dev_mirror_ajax.php.
 * Gate: the database tools' ("deployments" AND "database"); changes need the console owner.
 */
require_once 'loader.php';
$user = new User();
$core = new Core();
require_once 'helpers/sl_view.php';
sl_gate('view_developer');
require_once 'helpers/dev_github.php';
sl_ghPageGate($user, 'database');
sl_ghPageGate($user, 'deployments');
require_once 'helpers/dev_access.php';
require_once 'helpers/live_mirror.php';
require_once 'views/sl/data/dev_deploy.php';
$d = sl_lmPageData() + ['owner' => cdp_devIsOwner($user), 'demo' => defined('CDP_APP_MODE_DEMO') && CDP_APP_MODE_DEMO === true];
sl_render('DevMirror', ['id' => 'devmirror', 'title' => 'Live mirror', 'board' => 'DevMirror', 'theme' => 'dk dvx',
    'styles' => array_merge(sl_dplStyles(), ['assets/swiftlane/pages/DevDeployments.css']), 'scripts' => ['dataJs/sl/dev_deploy.js']], $d);
