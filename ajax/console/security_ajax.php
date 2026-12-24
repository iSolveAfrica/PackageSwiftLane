<?php
/**
 * Security Center console endpoint. Answers GET ?section=key with
 * { ok, title, sub, widgets:[…], badges:{…} } for dataJs/ops_console.js
 * (views/console/shell.php). Read-only: every figure comes from
 * sl_securityData() in views/sl/data/security.php, the same live checks the
 * classic page uses. Writes (forget a device, force a reset) stay on
 * ajax/sl/security_ajax.php, reached from the classic page.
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
if (!$user->cdp_hasPermission('view_system_logs')) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'message' => 'Your role cannot open the Security Center.']);
    exit;
}

require_once CDP_ROOT . '/helpers/ajax_guard.php';
require_protected('developer');

require_once CDP_ROOT . '/views/sl/data/security.php';

/** Map the SL pill class of the classic page to a console tone. */
function sc_tone(string $pc): string
{
    return ['delivered' => 'ok', 'pending' => 'bad', 'onway' => 'warn'][$pc] ?? 'info';
}

/** Tone and label of a check state ('' ok, 'w' warn, 'e' problem). */
function sc_state(string $d): array
{
    return $d === 'e' ? ['bad', 'Problem'] : ($d === 'w' ? ['warn', 'Look at this'] : ['ok', 'Passing']);
}

try {
    $d = sl_securityData($user, $core);
} catch (Throwable $ex) {
    echo json_encode(['ok' => false, 'message' => 'The security checks could not run: ' . $ex->getMessage()]);
    exit;
}

$section = (string) ($_GET['section'] ?? 'overview');
$badges = [
    'checks' => (int) ($d['warnN'] ?? 0) ?: null,
    'people' => (int) ($d['peopleSum']['reset'] ?? 0) ?: null,
];
$w = [];
$title = 'Overview';
$sub = '';

$checks = (array) ($d['chk'] ?? []);
$people = (array) ($d['people'] ?? []);
$sum = (array) ($d['peopleSum'] ?? []);

switch ($section) {
    default:
    case 'overview':
        $title = 'Security overview';
        $sub = 'Checked at ' . (string) ($d['ran'] ?? date('H:i')) . ' · ' . (int) ($d['passN'] ?? 0) . ' passing · ' . (int) ($d['warnN'] ?? 0) . ' to look at';
        $warn = array_values(array_filter($checks, fn($c) => $c['d'] !== ''));
        $w[] = ['type' => 'score', 'title' => 'Security score', 'icon' => 'ph-shield-check', 'span' => 4,
            'value' => (int) ($d['passN'] ?? 0), 'of' => max(1, count($checks)),
            'text' => 'Checks passing right now, measured live on this installation.',
            'chips' => array_values(array_filter([
                (int) ($d['warnN'] ?? 0) ? [(int) $d['warnN'] . ' to look at', 'warn'] : null,
                (int) ($sum['reset'] ?? 0) ? [(int) $sum['reset'] . ' must reset password', 'bad'] : null,
            ]))];
        $w[] = ['type' => 'kpis', 'span' => 8, 'items' => array_map(function ($k) {
            return ['label' => (string) $k['l'], 'value' => (string) $k['v'], 'foot' => (string) ($k['s'] ?? ''),
                'tone' => !empty($k['filter']) && $k['filter'] !== 'all' ? 'warn' : 'accent', 'href' => (string) ($k['href'] ?? '') ?: null];
        }, (array) ($d['kpis'] ?? []))];
        if ($warn) {
            $w[] = ['type' => 'list', 'title' => 'Needs attention', 'icon' => 'ph-warning-circle', 'sub' => 'Every check that is not passing, with what to do',
                'items' => array_map(function ($c) { [$tone, $lbl] = sc_state($c['d']);
                    return ['title' => $c['t'] . ' — ' . $c['s'], 'sub' => 'Fix: ' . (string) ($c['fix'] ?? ''), 'pill' => $lbl, 'tone' => $tone]; }, $warn),
            ];
        } else {
            $w[] = ['type' => 'callout', 'tone' => 'ok', 'title' => 'All checks passing', 'text' => 'Every security and reliability check is green right now.'];
        }
        $w[] = ['type' => 'list', 'title' => 'Latest sign-ins', 'icon' => 'ph-sign-in', 'span' => 7, 'empty' => 'No sign-ins logged.',
            'items' => array_map(fn($r) => ['title' => (string) $r['t'], 'sub' => implode(' · ', array_filter([(string) $r['dev'], (string) $r['ip'], (string) $r['why'], (string) $r['ago']])),
                'pill' => $r['ok'] ? 'Signed in' : 'Failed', 'tone' => $r['ok'] ? 'ok' : 'bad'], (array) ($d['recent'] ?? []))];
        $w[] = ['type' => 'hbar', 'title' => 'Failed sign-ins by address', 'icon' => 'ph-globe-hemisphere-west', 'sub' => 'Last 7 days', 'span' => 5,
            'empty' => 'No failed sign-ins in the last 7 days.',
            'items' => array_map(fn($b) => ['label' => (string) $b['ip'], 'value' => (int) $b['n'], 'sub' => 'Tried: ' . (string) $b['who']], (array) ($d['burst'] ?? []))];
        break;

    case 'checks':
        $title = 'Security checks';
        $sub = (int) ($d['passN'] ?? 0) . ' passing · ' . (int) ($d['warnN'] ?? 0) . ' to look at · checked at ' . (string) ($d['ran'] ?? '');
        $rows = array_map(function ($c) { [$tone, $lbl] = sc_state($c['d']);
            return [
                'check' => ['v' => (string) $c['t'], 'sub' => (string) ($c['what'] ?? '')],
                'state' => ['v' => $lbl, 'pill' => $tone],
                'now' => (string) $c['s'],
                'fix' => $c['d'] === '' ? '—' : (string) ($c['fix'] ?? ''),
            ]; }, $checks);
        $w[] = ['type' => 'table', 'title' => 'Every check, live', 'icon' => 'ph-list-checks',
            'sub' => 'Sign-in, permissions, tokens, backups, versions, headers, cron and queues — measured on this installation just now',
            'cols' => [
                ['key' => 'check', 'label' => 'Check'],
                ['key' => 'state', 'label' => 'Status'],
                ['key' => 'now', 'label' => 'Right now'],
                ['key' => 'fix', 'label' => 'How to fix'],
            ], 'rows' => $rows, 'empty' => 'No checks ran.',
            'buttons' => [['label' => 'Full detail (classic view)', 'icon' => 'ph-arrow-square-out', 'href' => 'security_center.php?view=classic#sc-checks']]];
        break;

    case 'people':
        $title = 'Devices and log-ins';
        $sub = (int) ($sum['staff'] ?? 0) . ' staff · ' . (int) ($sum['devices'] ?? 0) . ' remembered devices · ' . (int) ($sum['today'] ?? 0) . ' signed in today';
        $w[] = ['type' => 'kpis', 'items' => [
            ['label' => 'Staff accounts', 'value' => (int) ($sum['staff'] ?? 0), 'icon' => 'ph-users-three'],
            ['label' => 'Remembered devices', 'value' => (int) ($sum['devices'] ?? 0), 'icon' => 'ph-devices'],
            ['label' => 'Signed in today', 'value' => (int) ($sum['today'] ?? 0), 'icon' => 'ph-sign-in', 'tone' => 'ok'],
            ['label' => 'Must reset password', 'value' => (int) ($sum['reset'] ?? 0), 'icon' => 'ph-password', 'tone' => !empty($sum['reset']) ? 'warn' : 'ok'],
            ['label' => 'Idle 30+ days', 'value' => (int) ($sum['idle'] ?? 0), 'icon' => 'ph-moon', 'tone' => !empty($sum['idle']) ? 'warn' : 'ok'],
        ]];
        $w[] = ['type' => 'table', 'title' => 'Every active staff account', 'icon' => 'ph-identification-card',
            'sub' => 'Open a person on the classic view to see each device and sign-in, forget devices or ask for a new password',
            'cols' => [
                ['key' => 'who', 'label' => 'Person'],
                ['key' => 'devs', 'label' => 'Devices'],
                ['key' => 'pk', 'label' => 'Passkeys'],
                ['key' => 'last', 'label' => 'Last sign-in'],
                ['key' => 'f30', 'label' => 'Failed 30 d'],
                ['key' => 'st', 'label' => 'Status'],
            ],
            'rows' => array_map(fn($p) => [
                'who' => ['v' => (string) $p['name'], 'sub' => (string) $p['role'] . ' · ' . (string) $p['user'], 'href' => 'security_center.php?view=classic#user-' . (int) $p['id']],
                'devs' => (int) $p['devs'],
                'pk' => (int) $p['pk'],
                'last' => ['v' => (string) $p['at'], 'sub' => implode(' · ', array_filter([(string) $p['dev'], (string) $p['ip']]))],
                'f30' => ['v' => (int) $p['f30'], 'tone' => (int) $p['f30'] >= 5 ? 'bad' : null],
                'st' => ['v' => (string) $p['st'], 'pill' => sc_tone((string) $p['pc'])],
            ], $people), 'empty' => 'No active staff accounts.'];
        break;

    case 'signins':
        $title = 'Sign-ins';
        $sub = 'The latest staff sign-ins and the addresses that keep failing';
        $w[] = ['type' => 'list', 'title' => 'Latest sign-ins', 'icon' => 'ph-sign-in', 'span' => 7, 'empty' => 'No sign-ins logged.',
            'items' => array_map(fn($r) => ['title' => (string) $r['t'], 'sub' => implode(' · ', array_filter([(string) $r['dev'], (string) $r['ip'], (string) $r['why'], (string) $r['ago']])),
                'pill' => $r['ok'] ? 'Signed in' : 'Failed', 'tone' => $r['ok'] ? 'ok' : 'bad'], (array) ($d['recent'] ?? []))];
        $w[] = ['type' => 'hbar', 'title' => 'Failed sign-ins by address', 'icon' => 'ph-globe-hemisphere-west', 'sub' => 'Last 7 days', 'span' => 5,
            'empty' => 'No failed sign-ins in the last 7 days.',
            'items' => array_map(fn($b) => ['label' => (string) $b['ip'], 'value' => (int) $b['n'], 'sub' => 'Tried: ' . (string) $b['who'] . ' · last ' . (string) $b['last']], (array) ($d['burst'] ?? []))];
        break;

    case 'policy':
        $title = 'Sign-in policy';
        $sub = 'Read from the live settings';
        $w[] = ['type' => 'list', 'title' => 'Policies in force', 'icon' => 'ph-gavel',
            'items' => array_map(fn($p) => ['title' => (string) $p['t'], 'sub' => (string) $p['d'],
                'pill' => $p['on'] ? 'On' : 'Off', 'tone' => $p['on'] ? 'ok' : 'warn'], (array) ($d['policy'] ?? []))];
        $w[] = ['type' => 'tiles', 'title' => 'Security features and where they live', 'icon' => 'ph-compass',
            'items' => array_map(function ($c) {
                $href = in_array($c['kind'], ['page', 'here'], true) ? (string) $c['target'] : null;
                return ['label' => (string) $c['t'], 'sub' => (string) $c['where'] . ($c['kind'] === 'locked' ? ' · needs ' . (string) $c['needs'] : ''),
                    'icon' => $c['kind'] === 'locked' ? 'ph-lock' : 'ph-shield-check',
                    'tone' => $c['st'] !== '' ? sc_tone((string) $c['pc']) : null, 'href' => $href];
            }, (array) ($d['cov'] ?? []))];
        break;
}

echo json_encode(['ok' => true, 'title' => $title, 'sub' => $sub, 'widgets' => $w, 'badges' => (object) array_filter($badges)],
    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
