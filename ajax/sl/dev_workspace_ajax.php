<?php
/** Section-gated snapshots; uses the existing read-only collector mode and suppresses audit noise. */
require_once __DIR__ . '/../../loader.php';
require_once CDP_ROOT . '/helpers/ajax_guard.php';
require_once CDP_ROOT . '/helpers/sl_view.php';
require_login();
require_permission('view_developer');
require_protected('developer');
$core = new Core();
define('SL_DVX_AJAX', true);
require_once CDP_ROOT . '/views/sl/data/dev_observe.php';
header('Cache-Control: no-store');
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') sl_json(['success' => false], 405);
$map = [
    'dev_overview.php' => ['overview', 'DevOverview', 'sl_dvxOverviewData', 'dev_observe'],
    'dev_services.php' => ['services', 'DevServices', 'sl_dvxServicesData', 'dev_observe'],
    'dev_traces.php' => ['metrics', 'DevTraces', 'sl_engTracesData', 'dev_engineering'],
    'dev_metrics.php' => ['metrics', 'DevMetrics', 'sl_dvxMetricsData', 'dev_observe'],
    'dev_infrastructure.php' => ['infrastructure', 'DevInfrastructure', 'sl_dinfInfraData', 'dev_infra'],
    'dev_alerts.php' => ['alerts', 'DevAlerts', 'sl_dinfAlertsData', 'dev_infra'],
    'dev_deployments.php' => ['deployments', 'DevDeployments', 'sl_dplDeploymentsData', 'dev_deploy'],
    'dev_engineering.php' => ['engineering', 'DevEngineering', 'sl_engData', 'dev_engineering'],
    'dev_security.php' => ['security', 'DevSecurity', 'sl_engSecurityData', 'dev_engineering'],
];
foreach ($_GET as $value) { if (!is_string($value)) sl_json(['success'=>false,'message'=>'Invalid query parameter'],400); }
$file = is_string($_GET['page'] ?? null) ? $_GET['page'] : '';
if (!isset($map[$file])) sl_json(['success' => false], 400);
[$section, $view, $builder, $dataFile] = $map[$file];
if (function_exists('cdp_devRequireSection')) cdp_devRequireSection($section, true);
if (!sl_dvxAllowed($user, $section)) sl_json(['success' => false], 403);
if (function_exists('cdp_reqmSkip')) cdp_reqmSkip();
$GLOBALS['cdp_activity_logged'] = true;
if (session_status() === PHP_SESSION_ACTIVE) session_write_close();
// Render canonical page links, never links back to this endpoint.
$_SERVER['SCRIPT_NAME'] = rtrim(dirname(dirname(dirname($_SERVER['SCRIPT_NAME']))), '/') . '/' . $file;
$_SERVER['PHP_SELF'] = $_SERVER['SCRIPT_NAME'];
unset($_GET['page']);
$_SERVER['REQUEST_URI'] = $_SERVER['SCRIPT_NAME'] . ($_GET ? '?' . http_build_query($_GET) : '');
require_once CDP_ROOT . '/views/sl/data/' . $dataFile . '.php';
$bufferLevel = ob_get_level();
try {
    $d = $builder($user, $core);
    ob_start();
    include CDP_ROOT . '/views/sl/pages/' . $view . '.php';
    $html = ob_get_clean();
    sl_json(['success' => true, 'html' => $html, 'at' => date(DATE_ATOM)]);
} catch (Throwable $e) {
    while (ob_get_level() > $bufferLevel) ob_end_clean();
    error_log('Developer snapshot: ' . $e->getMessage());
    sl_json(['success' => false, 'message' => 'Snapshot unavailable'], 503);
}
