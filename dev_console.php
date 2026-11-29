<?php
/**
 * Developer console, Shield design: the whole console on one page (overview, money movement,
 * gateways, incidents, logs, identity, compliance, services, infrastructure, metrics, deploys,
 * API keys, settings and the command centers), live from this installation.
 * View: views/sl/pages/DevConsole.php · data: views/sl/data/dev_console.php · live refresh:
 * ajax/sl/dev_console_ajax.php · assets: assets/swiftlane/devconsole/.
 * Gate: same as the DevOps overview (view_developer, assigned super admin, unlocked console,
 * "overview" section). The older per-section pages stay available from the sidebar.
 */
require_once 'loader.php';
$user = new User();
$core = new Core();
require_once 'helpers/sl_view.php';
require_once 'views/sl/data/dev_console.php';
sl_dvxGate($user, 'overview');
header('Cache-Control: no-store');
header('X-Frame-Options: SAMEORIGIN');

$sl_dcMe = sl_dcMe($user);
$sl_dcCompany = trim((string) ($core->site_name ?? '')) ?: 'Swift Lane';
$sl_dcBrand = 'Swift Lane Shield';
$sl_dcEnv = (defined('CDP_DISPLAY_ERRORS') && CDP_DISPLAY_ERRORS) ? 'Development' : 'Production';
$sl_dcTools = sl_dcTools($user);
$sl_dcLive = sl_dcLive($user);
$sl_dcLive['me'] = $sl_dcMe;
$sl_dcLive['env'] = $sl_dcEnv;
$sl_dcLive['company'] = $sl_dcCompany;
$sl_dcAjax = 'ajax/sl/dev_console_ajax.php';
$sl_dcVer = (string) max(@filemtime(CDP_ROOT . '/assets/swiftlane/devconsole/shield.js'), @filemtime(CDP_ROOT . '/assets/swiftlane/devconsole/live.js'), @filemtime(CDP_ROOT . '/assets/swiftlane/devconsole/live.css'));
require CDP_ROOT . '/views/sl/pages/DevConsole.php';
