<?php
/**
 * Developer console (Shield design) live data, read-only, GET only, so no CSRF token is needed.
 *
 *   op=live   [light=1]                       payload of views/sl/data/dev_console.php sl_dcLive()
 *   op=tail   since=Y-m-d H:i:s               log rows newer than since (merged sources)
 *   op=series range=24h|7d|30d                request-metric series for the charts
 *
 * Gate: signed in, view_developer, then the developer access package (assigned super admin,
 * unlocked console, "overview" section; JSON 401 / 403 / 423). Polls are left out of the request
 * metrics and of the activity log, like ajax/sl/dev_observe_ajax.php.
 */
require_once __DIR__ . '/../../loader.php';
require_once __DIR__ . '/../../helpers/ajax_guard.php';
require_once __DIR__ . '/../../helpers/sl_view.php';
require_login();
require_permission('view_developer');
require_protected('developer', ($_GET['op'] ?? '') === 'series'); // live and tail are the page's own polls
$core = new Core();
define('SL_DVX_AJAX', true);
require_once CDP_ROOT . '/views/sl/data/dev_console.php';

function sl_dcJson(array $data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

if (function_exists('cdp_reqmSkip')) {
    cdp_reqmSkip();
}
$GLOBALS['cdp_activity_logged'] = true;
header('Cache-Control: no-store');
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    sl_dcJson(['success' => false, 'message' => 'GET only'], 405);
}
if (function_exists('cdp_devRequireSection')) {
    cdp_devRequireSection('overview', true);
}
if (!sl_dvxAllowed($user, 'overview')) {
    sl_dcJson(['success' => false, 'message' => 'This developer section is not available to you'], 403);
}
if (session_status() === PHP_SESSION_ACTIVE) {
    session_write_close();
}

switch ((string) ($_GET['op'] ?? '')) {
    case 'live':
        sl_dcJson(['success' => true, 'data' => sl_dcLive($user, !empty($_GET['light']))]);
        break;
    case 'tail':
        $since = (string) ($_GET['since'] ?? '');
        if (!preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $since) || strtotime($since) < time() - 86400 || strtotime($since) > time()) {
            $since = date('Y-m-d H:i:s', time() - 60);
        }
        $since = date('Y-m-d H:i:s', strtotime($since) - 1);
        $rows = array_values(array_filter(sl_dcLogRows(['since' => $since, 'limit' => 100]), fn($r) => $r['ts'] >= $since));
        sl_dcJson(['success' => true, 'rows' => $rows, 'at' => date('H:i:s'), 'now' => date('Y-m-d H:i:s')]);
        break;
    case 'series':
        $range = in_array($_GET['range'] ?? '', ['24h', '7d', '30d'], true) ? (string) $_GET['range'] : '24h';
        sl_dcJson(['success' => true, 'series' => sl_dcSeries($range)]);
        break;
    default:
        sl_dcJson(['success' => false, 'message' => 'Unknown request'], 400);
}
