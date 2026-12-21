<?php
/**
 * Developer console › Postal recovery: postal (courier) tracking numbers that temp/staging is missing, read from
 * main and matched by Swift number + order date (helpers/postal_sync.php). Writes: ajax/sl/dev_postal_sync_ajax.php.
 * Gate: the same as that endpoint and Deployments › Database deploy: "deployments" AND "database".
 */
require_once 'loader.php';
$user = new User();
$core = new Core();
require_once 'helpers/sl_view.php';
sl_gate('view_developer');
require_once 'helpers/dev_github.php';
sl_ghPageGate($user, 'database');
sl_ghPageGate($user, 'deployments');
require_once 'views/sl/data/dev_deploy.php';
sl_render('DevPostal', ['id' => 'devpostal', 'title' => 'Postal recovery', 'board' => 'DevPostal', 'theme' => 'dk dvx', 'styles' => array_merge(sl_dplStyles(), ['assets/swiftlane/pages/DevDeployments.css']), 'scripts' => ['dataJs/sl/dev_deploy.js']],
    sl_dplPostalData() + ['demo' => defined('CDP_APP_MODE_DEMO') && CDP_APP_MODE_DEMO === true]);
