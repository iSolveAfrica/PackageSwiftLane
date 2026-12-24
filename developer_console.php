<?php
/**
 * Developer Console — one place for the whole developer side, in the
 * operations-console shell (views/console/shell.php + dataJs/ops_console.js).
 * Live sections (overview, metrics, logs, alerts, deployments) are served by
 * ajax/console/dev_ajax.php from the observe data layer; the classic dev_*
 * pages stay linked from the sidebar for deep dives and for acting.
 */
require_once 'loader.php';
$user = new User();
$core = new Core();
require_once 'helpers/sl_view.php';
require_once 'views/sl/data/dev_observe.php';
sl_dvxGate($user, 'overview');
require_once 'helpers/protected_area.php';
sl_protectedGuard('developer', 'Developer Console');

$ok = [];
foreach (['services', 'logs', 'metrics', 'alerts', 'deployments', 'issues'] as $k) {
    $ok[$k] = sl_dvxAllowed($user, $k);
}

$deep = [];
if ($ok['metrics']) { $deep[] = ['x_metrics', 'Metrics & traces', 'ph-chart-line-up', sl_route('DevMetrics')]; }
if ($ok['services']) { $deep[] = ['x_services', 'Services', 'ph-stack', sl_route('DevServices')]; }
if ($ok['logs']) { $deep[] = ['x_logs', 'Log explorer', 'ph-terminal-window', sl_route('DevLogs')]; }
$deep[] = ['x_infra', 'Infrastructure', 'ph-hard-drives', sl_route('DevInfrastructure')];
if ($ok['issues']) { $deep[] = ['x_issues', 'Issues', 'ph-bug', sl_route('DevIssues')]; }
$deep[] = ['x_integrations', 'Integrations', 'ph-plugs-connected', sl_route('DevIntegrations')];

$cs = [
    'title' => 'Developer Console',
    'sub' => 'Platform engineering',
    'icon' => 'ph-bird',
    'endpoint' => 'ajax/console/dev_ajax.php',
    'can_act' => false,
    'links' => [
        [sl_route('DevOverview'), 'Classic overview', 'ph-layout'],
        ['index.php', 'Admin', 'ph-house'],
    ],
    'nav' => [
        ['Monitor', [
            ['overview', 'Overview', 'ph-gauge'],
            ['metrics', 'Metrics', 'ph-chart-line-up'],
            ['logs', 'Logs', 'ph-terminal-window'],
        ]],
        ['Respond', [
            ['alerts', 'Alerts', 'ph-bell-ringing'],
            ['deployments', 'Deployments', 'ph-rocket-launch'],
        ]],
        ['Deep dives', $deep],
        ['Control', [
            ['x_access', 'Console access', 'ph-users-three', sl_route('DevAccess')],
            ['x_security', 'Security Center', 'ph-shield-check', 'security_center.php'],
        ]],
    ],
];
include 'views/console/shell.php';
