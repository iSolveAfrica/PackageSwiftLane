<?php
/**
 * Developer Console endpoint. Answers GET ?section=key with
 * { ok, title, sub, widgets:[…], badges:{…} } for dataJs/ops_console.js
 * (views/console/shell.php, page developer_console.php). Read-only: every
 * figure comes from the observe data layer in views/sl/data/dev_observe.php
 * (request recorder, live snapshot, components, alerts, deployments, logs),
 * the same sources as the classic dev_* pages, which stay the place to act.
 */
require_once dirname(__DIR__, 2) . '/loader.php';
require_once CDP_ROOT . '/helpers/sl_view.php';

header('Content-Type: application/json; charset=utf-8');
$user = new User();
$core = new Core();
if (!$user->cdp_loginCheck()) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'message' => 'Your session has ended. Sign in again.']);
    exit;
}
$permissions = $user->cdp_getUserPermissions();
$userData = $user->cdp_getUserData();
require_once CDP_ROOT . '/views/sl/data/dev_observe.php';
if (!$user->cdp_hasPermission('view_developer') || !sl_dvxAllowed($user, 'overview')) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'message' => 'Your role cannot open the Developer Console.']);
    exit;
}

require_once CDP_ROOT . '/helpers/ajax_guard.php';
require_protected('developer');

$section = (string) ($_GET['section'] ?? 'overview');
$range = in_array($_GET['range'] ?? '24h', ['24h', '7d', '30d'], true) ? (string) $_GET['range'] : '24h';
$w = [];
$title = 'Overview';
$sub = '';
$badges = [];

/** 'operational' | 'degraded' | 'down' | other → console tone. */
function dvc_tone(string $status): string
{
    return ['operational' => 'ok', 'degraded' => 'warn', 'down' => 'bad'][$status] ?? 'info';
}

/** Components with a safe fallback. */
function dvc_components(): array
{
    try { return sl_dvxComponents(); } catch (Throwable $e) { return []; }
}

/** Alert rows mapped for a list widget. */
function dvc_alerts(int $limit): array
{
    $rows = function_exists('cdp_devAlerts') ? cdp_devAlerts('open', $limit) : [];
    return array_map(fn($a) => ['title' => (string) $a['title'],
        'sub' => trim((string) ($a['service'] ?? '') . ' · ' . (string) ($a['detail'] ?? ''), ' ·') . ' · ' . sl_dvxAgo((string) ($a['first_seen'] ?? '')),
        'pill' => ucfirst((string) ($a['severity'] ?? 'warning')) . ((string) ($a['status'] ?? '') === 'acknowledged' ? ' · ack' : ''),
        'tone' => (string) ($a['severity'] ?? '') === 'critical' ? 'bad' : 'warn'], $rows);
}

try {
    $alertsOpen = function_exists('cdp_devAlerts') ? count(cdp_devAlerts('open', 200)) : 0;
} catch (Throwable $e) {
    $alertsOpen = 0;
}
$badges['alerts'] = $alertsOpen ?: null;

/** The two request charts of a range as console chart widgets. */
function dvc_charts(string $range): array
{
    $series = cdp_reqmSeries($range);
    $pts = $series['points'];
    $labels = array_map(fn($p) => (string) ($p['label'] ?? ''), $pts);
    $pick = fn(string $k) => array_map(fn($p) => isset($p[$k]) && $p[$k] !== null ? round((float) $p[$k], 2) : null, $pts);
    $sum = fn(array $v) => array_sum(array_map(fn($x) => $x === null ? 0 : $x, $v));
    $out = [];
    $out[] = ['type' => 'chart', 'kind' => 'line', 'title' => 'Response time', 'icon' => 'ph-timer', 'span' => 6, 'fmt' => 'ms',
        'sub' => 'Average and 95th percentile of recorded requests · ' . $range,
        'labels' => $labels, 'series' => [['name' => 'avg', 'values' => $pick('avg')], ['name' => 'p95', 'values' => $pick('p95')]],
        'empty' => 'No requests recorded in this range yet.'];
    $out[] = ['type' => 'chart', 'kind' => 'area', 'title' => 'Error rate', 'icon' => 'ph-warning', 'span' => 6, 'fmt' => 'pct',
        'sub' => 'Share of requests answered with a 5xx or a PHP fatal error · ' . $range,
        'labels' => $labels, 'series' => [['name' => '5xx', 'values' => $pick('err')]],
        'empty' => 'No requests recorded in this range yet.'];
    $out[] = ['type' => 'chart', 'kind' => 'bar', 'title' => 'Throughput', 'icon' => 'ph-lightning', 'span' => 12, 'fmt' => 'dec',
        'sub' => 'Requests per minute · ' . $range . ($sum($pick('n')) ? '' : ' · the recorder fills this in as the site is used'),
        'labels' => $labels, 'series' => [['name' => 'req/min', 'values' => $pick('rpm')]],
        'empty' => 'No requests recorded in this range yet.'];
    return $out;
}

try {
    switch ($section) {
        default:
        case 'overview': {
            $title = 'DevOps overview';
            $comp = dvc_components();
            $cnt = ['operational' => 0, 'degraded' => 0, 'down' => 0, 'other' => 0];
            foreach ($comp as $x) { $cnt[isset($cnt[$x['status']]) ? $x['status'] : 'other']++; }
            $sub = gethostname() . ' · PHP ' . PHP_VERSION . ' · ' . $cnt['operational'] . ' healthy · ' . $cnt['degraded'] . ' degraded · ' . $cnt['down'] . ' down';
            $cov = cdp_reqmCoverage();
            $w[] = ['type' => 'kpis', 'items' => array_map(function ($k) {
                $dc = (array) ($k['delta'] ?? []);
                return ['label' => (string) $k['t'], 'value' => (string) $k['v'] . ((string) $k['u'] !== '' ? ' ' . $k['u'] : ''),
                    'icon' => ['uptime' => 'ph-pulse', 'latency' => 'ph-timer', 'errors' => 'ph-warning', 'throughput' => 'ph-lightning'][$k['k']] ?? 'ph-gauge',
                    'tone' => ['uptime' => 'ok', 'latency' => 'info', 'errors' => 'bad', 'throughput' => 'accent'][$k['k']] ?? 'info',
                    'foot' => trim((string) ($dc['t'] ?? '') . ' · ' . (string) $k['sub'], ' ·')];
            }, sl_dvxKpis($cov))];
            if (empty($cov['rows'])) {
                $w[] = ['type' => 'callout', 'tone' => 'info', 'title' => 'Request metrics are starting.',
                    'text' => 'The recorder in helpers/dev_metrics.php keeps a sample of every request from now on, so uptime, response time, error rate and throughput fill in as the site is used.'];
            }
            $w[] = ['type' => 'donut', 'title' => 'Component health', 'icon' => 'ph-heartbeat', 'span' => 4, 'fmt' => 'num',
                'sub' => 'Every part of this installation, from its live checks',
                'items' => array_values(array_filter([
                    ['label' => 'Healthy', 'value' => $cnt['operational'], 'tone' => 'ok'],
                    ['label' => 'Degraded', 'value' => $cnt['degraded'], 'tone' => 'warn'],
                    ['label' => 'Down', 'value' => $cnt['down'], 'tone' => 'bad'],
                    ['label' => 'Not set up', 'value' => $cnt['other'], 'tone' => 'info'],
                ], fn($i) => $i['value'] > 0)),
                'center' => ['value' => (string) count($comp), 'label' => 'components']];
            $w[] = ['type' => 'list', 'title' => 'System status', 'icon' => 'ph-stack', 'span' => 8, 'empty' => 'No components measured.',
                'items' => array_map(fn($s) => ['title' => (string) $s['name'],
                    'sub' => (string) ($s['sub'] ?? '') . (isset($s['uptime']) && $s['uptime'] !== null ? ' · ' . sl_dvxPct($s['uptime'], 2) . ' over 24 h' : ''),
                    'pill' => (string) $s['st'], 'tone' => dvc_tone((string) $s['status'])], array_values($comp))];
            $w[] = ['type' => 'list', 'title' => 'Active alerts', 'icon' => 'ph-bell-ringing', 'span' => 6,
                'empty' => 'No open alerts.', 'items' => dvc_alerts(6),
                'buttons' => [['label' => 'Manage alerts', 'icon' => 'ph-arrow-square-out', 'href' => 'dev_alerts.php']]];
            $snap = sl_dvxSnap();
            $w[] = ['type' => 'list', 'title' => 'Recent deployments', 'icon' => 'ph-rocket-launch', 'span' => 6,
                'empty' => 'No deployment recorded: this checkout has no git history.',
                'items' => array_map(fn($dp) => ['title' => (string) $dp['t'], 'sub' => (string) $dp['s'] . ' · ' . (string) $dp['at'],
                    'pill' => $dp['state'] === 'ok' ? 'OK' : ($dp['state'] === 'failed' ? 'Failed' : 'Running'),
                    'tone' => $dp['state'] === 'ok' ? 'ok' : ($dp['state'] === 'failed' ? 'bad' : 'warn')], sl_dvxDeploys(6, $snap)),
                'buttons' => [['label' => 'All deployments', 'icon' => 'ph-arrow-square-out', 'href' => 'dev_deployments.php']]];
            break;
        }

        case 'metrics': {
            $title = 'Metrics';
            $sub = 'Measured by the request recorder on this installation · range ' . $range;
            $w[] = ['type' => 'filters', 'fields' => [['name' => 'range', 'label' => 'Range', 'type' => 'select',
                'options' => [['24h', 'Last 24 hours'], ['7d', 'Last 7 days'], ['30d', 'Last 30 days']], 'value' => $range]]];
            foreach (dvc_charts($range) as $c) { $w[] = $c; }
            $w[] = ['type' => 'actions', 'title' => 'Deep dives', 'icon' => 'ph-magnifying-glass',
                'text' => 'Traces, slow pages and per-route figures live on the classic metrics page.',
                'buttons' => [['label' => 'Open metrics & traces', 'icon' => 'ph-arrow-square-out', 'href' => 'dev_metrics.php']]];
            break;
        }

        case 'logs': {
            $title = 'Logs';
            $rows = sl_dvxLogsPublic(sl_dvxLogs(['window' => 1440, 'limit' => 80]));
            $sub = 'All sources, newest first · last 24 hours';
            $w[] = ['type' => 'table', 'title' => 'Latest log lines', 'icon' => 'ph-terminal-window',
                'sub' => 'PHP errors, activity, messages, cron runs, Mr. GEE runs and alerts, merged',
                'cols' => [
                    ['key' => 'time', 'label' => 'Time'],
                    ['key' => 'level', 'label' => 'Level'],
                    ['key' => 'service', 'label' => 'Service'],
                    ['key' => 'message', 'label' => 'Message'],
                ],
                'rows' => array_map(fn($l) => [
                    'time' => (string) $l['time'],
                    'level' => ['v' => (string) $l['level'], 'pill' => in_array($l['lc'] ?? '', ['bad', 'err', 'error'], true) ? 'bad' : (($l['lc'] ?? '') === 'warn' ? 'warn' : 'info')],
                    'service' => (string) $l['service'],
                    'message' => (string) $l['message'],
                ], $rows), 'empty' => 'No log line in the last 24 hours.',
                'buttons' => [['label' => 'Open log explorer', 'icon' => 'ph-arrow-square-out', 'href' => 'dev_logs.php']]];
            break;
        }

        case 'alerts': {
            $title = 'Alerts';
            $sub = $alertsOpen . ' open';
            $w[] = ['type' => 'list', 'title' => 'Open alerts', 'icon' => 'ph-bell-ringing', 'empty' => 'No open alerts.',
                'items' => dvc_alerts(50),
                'buttons' => [['label' => 'Manage alerts', 'icon' => 'ph-arrow-square-out', 'href' => 'dev_alerts.php']]];
            break;
        }

        case 'deployments': {
            $title = 'Deployments';
            $snap = sl_dvxSnap();
            $deps = sl_dvxDeploys(20, $snap);
            $sub = count($deps) . ' recent';
            $w[] = ['type' => 'table', 'title' => 'Recent deployments', 'icon' => 'ph-rocket-launch',
                'sub' => 'GitHub Actions runs, GitHub deployments, manual records and this checkout',
                'cols' => [
                    ['key' => 't', 'label' => 'Deployment'],
                    ['key' => 's', 'label' => 'Detail'],
                    ['key' => 'state', 'label' => 'State'],
                    ['key' => 'at', 'label' => 'When'],
                ],
                'rows' => array_map(fn($dp) => [
                    't' => (string) $dp['t'], 's' => (string) $dp['s'],
                    'state' => ['v' => $dp['state'] === 'ok' ? 'OK' : ($dp['state'] === 'failed' ? 'Failed' : 'Running'),
                        'pill' => $dp['state'] === 'ok' ? 'ok' : ($dp['state'] === 'failed' ? 'bad' : 'warn')],
                    'at' => (string) $dp['at'],
                ], $deps), 'empty' => 'No deployment recorded: this checkout has no git history.',
                'buttons' => [['label' => 'All deployments', 'icon' => 'ph-arrow-square-out', 'href' => 'dev_deployments.php']]];
            break;
        }
    }
} catch (Throwable $ex) {
    echo json_encode(['ok' => false, 'message' => 'This section could not be measured: ' . $ex->getMessage()]);
    exit;
}

echo json_encode(['ok' => true, 'title' => $title, 'sub' => $sub, 'widgets' => $w, 'badges' => (object) array_filter($badges)],
    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
