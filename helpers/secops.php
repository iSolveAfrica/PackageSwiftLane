<?php
/**
 * Dev & Sec module: one place for every developer, security and operations page.
 *
 *   sl_secopsMenu($user)    grouped menu (Observe / Respond / Ship / Secure / Settings) of the pages this user may open
 *   sl_secopsBoards()       boards that belong to the module: the shell shows the module bar on them
 *   sl_secopsPulse($user)   live figures for the status strip (uptime, latency, errors, alerts, issues, failed
 *                           sign-ins, people online, security score), cached for 60 s in the session
 *
 * The bar itself: views/sl/inc/secops_bar.php · styles assets/swiftlane/secops.css · behaviour dataJs/sl/secops.js
 * (menus, Ctrl+K jump box that also searches logs, shipments and people).
 */

function sl_secopsDevAllowed($user, string $section): bool
{
    static $loaded = false;
    if (!$loaded) {
        $loaded = true;
        foreach (['helpers/devops.php', 'helpers/dev_access.php'] as $f) if (is_file(CDP_ROOT . '/' . $f)) require_once CDP_ROOT . '/' . $f;
    }
    if (!is_object($user) || !$user->cdp_hasPermission('view_developer')) return false;
    if (function_exists('cdp_devCanUse') && !cdp_devCanUse($user)) return false;
    if (function_exists('cdp_devSectionAllowed') && !cdp_devSectionAllowed($user, $section)) return false;
    return true;
}

/** [group label, [[key, label, board, icon, allowed, hint], …]] */
function sl_secopsMenu($user): array
{
    $all = $user === true; // sl_secopsMenu(true): every entry, unfiltered (used to map boards to Shield views)
    $dev = fn(string $s) => $all || sl_secopsDevAllowed($user, $s);
    $p = fn($perm) => $all || (is_object($user) && $user->cdp_hasPermission($perm));
    $g = [
        ['Observe', [
            ['overview', 'Overview', 'DevOverview', 'i-grid', $dev('overview'), 'Uptime, response time, errors, architecture, live logs'],
            ['services', 'Services', 'DevServices', 'i-server', $dev('services'), 'Every part of the platform and its health'],
            ['logs', 'Logs', 'DevLogs', 'i-terminal', $dev('logs'), 'Log explorer with live tail'],
            ['metrics', 'Metrics', 'DevMetrics', 'i-activity', $dev('metrics'), 'Latency, traffic and error charts'],
            ['traces', 'Traces', 'DevTraces', 'i-route', $dev('metrics'), 'Slowest requests and where time went'],
            ['api', 'API monitor', 'ApiMonitor', 'i-link', $p(['view_api_access', 'view_developer', 'view_system_logs']), 'API calls, keys and failures'],
        ]],
        ['Respond', [
            ['alerts', 'Alerts', 'DevAlerts', 'i-bell', $dev('alerts'), 'Open alerts and alert rules'],
            ['issues', 'Issues & change log', 'DevIssues', 'i-bug', $dev('issues'), 'Bugs, incidents and what changed'],
            ['activity', 'Activity monitor', 'Monitor', 'i-eye', $p('view_system_logs'), 'Who is online, replays and heatmaps'],
            ['syslogs', 'System logs', 'SystemLogs', 'i-file', $p('view_system_logs'), 'Audit trail of every action'],
        ]],
        ['Ship', [
            ['deployments', 'Deployments', 'DevDeployments', 'i-rocket', $dev('deployments'), 'Releases, pipeline and rollbacks'],
            ['infrastructure', 'Infrastructure', 'DevInfrastructure', 'i-cloud', $dev('infrastructure'), 'Server, database, disk, cron and queues'],
            ['database', 'Database', 'DevDatabase', 'i-database', $dev('database'), 'Tables, migrations and backups'],
            ['postal', 'Postal recovery', 'DevPostal', 'i-database', $dev('database') && $dev('deployments'), 'Postal tracking numbers from main'],
            ['mirror', 'Live mirror', 'DevMirror', 'i-cloud', $dev('database') && $dev('deployments'), 'Staging follows live\'s data until the move'],
            ['integrations', 'Integrations', 'DevIntegrations', 'i-puzzle', $dev('integrations'), 'GitHub, gateways and partner APIs'],
            ['engineering', 'Engineering health', 'DevEngineering', 'i-chart', $dev('overview'), 'Code, tests and quality signals'],
        ]],
        ['Secure', [
            ['security', 'Security Center', 'SecurityCenter', 'i-shield', $p('view_system_logs'), 'Security score, checks, devices and sign-ins'],
            ['iso', 'ISO 27001', 'DevSecurity', 'i-lock', $dev('overview'), 'Controls, policies and evidence'],
            ['shield', 'Shield console', 'DevConsole', 'i-shield', $dev('overview'), 'Threats, identity and the full console'],
            ['access', 'Developer access', 'DevAccess', 'i-users', $dev('access'), 'Who may open each section'],
        ]],
        ['Settings', [
            ['modules', 'Modules', 'ModuleController', 'i-sliders', $p('view_developer'), 'Switch platform modules on and off'],
            ['ai', 'AI centre', 'AiCenter', 'i-ai', $p('ai:manage'), 'AI provider, model, voice and usage'],
        ]],
    ];
    $out = [];
    foreach ($g as [$label, $items]) {
        $items = array_values(array_filter($items, fn($i) => $i[4]));
        if ($items) $out[] = [$label, $items];
    }
    return $out;
}

/** Boards that show the module bar (every board the menu can list). */
function sl_secopsBoards(): array
{
    return ['DevOverview', 'DevServices', 'DevLogs', 'DevMetrics', 'DevTraces', 'ApiMonitor', 'DevAlerts', 'DevIssues', 'Monitor', 'SystemLogs',
        'DevDeployments', 'DevInfrastructure', 'DevDatabase', 'DevPostal', 'DevMirror', 'DevIntegrations', 'DevEngineering', 'SecurityCenter', 'DevSecurity', 'DevAccess',
        'ModuleController'];   // Message costs lives under Notifications & Messages, not here
}

/** Live figures for the strip; each links to the page that explains it. */
function sl_secopsPulse($user, bool $fresh = false): array
{
    $c = $_SESSION['sl_secops_pulse'] ?? null;
    if (!$fresh && is_array($c) && ($c['at'] ?? 0) > time() - 60) return $c['items'];
    $it = [];
    $dev = sl_secopsDevAllowed($user, 'metrics');
    if ($dev && is_file(CDP_ROOT . '/helpers/dev_metrics.php')) {
        require_once CDP_ROOT . '/helpers/dev_metrics.php';
        try {
            $now = time();
            $w = function_exists('cdp_reqmWindow') ? cdp_reqmWindow($now - 86400, $now + 1) : [];
            $n = (int) ($w['n'] ?? 0);
            $err = $w['err_pct'] ?? null;
            $it[] = ['k' => 'uptime', 'l' => 'Uptime 24h', 'v' => $n && $err !== null ? number_format(100 - (float) $err, 2) . '%' : '—', 'tone' => $n && $err !== null && $err > 1 ? 'warn' : 'ok', 'href' => sl_route('DevMetrics') . '#errors'];
            $it[] = ['k' => 'p95', 'l' => 'p95', 'v' => isset($w['p95']) && $w['p95'] !== null ? number_format((float) $w['p95']) . ' ms' : '—', 'tone' => ($w['p95'] ?? 0) > 1500 ? 'warn' : 'ok', 'href' => sl_route('DevTraces')];
            $it[] = ['k' => 'errors', 'l' => 'Errors', 'v' => $err !== null ? number_format((float) $err, 2) . '%' : '—', 'tone' => $err !== null && $err >= 1 ? 'bad' : 'ok', 'href' => sl_route('DevLogs', ['level' => 'ERROR', 'window' => 1440])];
        } catch (Throwable $e) {}
    }
    if (sl_secopsDevAllowed($user, 'alerts')) {
        $a = sl_tableExists('cdb_dev_alerts') ? (int) sl_scalar("SELECT COUNT(*) FROM cdb_dev_alerts WHERE status = 'active'") : 0;
        $it[] = ['k' => 'alerts', 'l' => 'Alerts', 'v' => (string) $a, 'tone' => $a ? 'bad' : 'ok', 'href' => sl_route('DevAlerts')];
    }
    if (sl_secopsDevAllowed($user, 'issues')) {
        $i = sl_tableExists('cdb_dev_issues') ? (int) sl_scalar("SELECT COUNT(*) FROM cdb_dev_issues WHERE status IN ('open','in_progress')") : 0;
        $it[] = ['k' => 'issues', 'l' => 'Open issues', 'v' => (string) $i, 'tone' => $i ? 'warn' : 'ok', 'href' => sl_route('DevIssues')];
    }
    if (is_object($user) && $user->cdp_hasPermission('view_system_logs')) {
        if (sl_tableExists('cdb_activity_log')) {
            $f = (int) sl_scalar("SELECT COUNT(*) FROM cdb_activity_log WHERE module = 'auth' AND verb = 'login' AND outcome IN ('failure','denied') AND created_at >= :c", [':c' => date('Y-m-d H:i:s', time() - 86400)]);
            $it[] = ['k' => 'signins', 'l' => 'Failed sign-ins', 'v' => (string) $f, 'tone' => $f >= 20 ? 'bad' : ($f ? 'warn' : 'ok'), 'href' => 'security_center.php#signins'];
        }
        if (sl_tableExists('cdb_hm_sessions')) {
            $on = (int) sl_scalar("SELECT COUNT(*) FROM cdb_hm_sessions WHERE ended_at IS NULL AND last_seen_at >= :c", [':c' => gmdate('Y-m-d H:i:s', time() - 60)]);
            $it[] = ['k' => 'online', 'l' => 'Online now', 'v' => (string) $on, 'tone' => 'info', 'href' => sl_route('Monitor')];
        }
        $s = $_SESSION['sl_secops_score'] ?? null;
        $it[] = ['k' => 'score', 'l' => 'Security', 'v' => is_array($s) ? $s['pass'] . '/' . $s['total'] : 'check', 'tone' => is_array($s) ? ($s['bad'] ? 'bad' : ($s['pass'] < $s['total'] ? 'warn' : 'ok')) : 'info', 'href' => 'security_center.php'];
    }
    $_SESSION['sl_secops_pulse'] = ['at' => time(), 'items' => $it];
    return $it;
}

/** Remember the latest security score (Security Center and the DevOps overview compute it). */
function sl_secopsRememberScore(array $chk): void
{
    $bad = count(array_filter($chk, fn($c) => ($c['d'] ?? '') === 'e'));
    $warn = count(array_filter($chk, fn($c) => ($c['d'] ?? '') !== ''));
    $_SESSION['sl_secops_score'] = ['pass' => count($chk) - $warn, 'total' => count($chk), 'bad' => $bad, 'at' => time()];
    unset($_SESSION['sl_secops_pulse']);
}

/**
 * Security & people for the DevOps overview: score, sign-ins (24 h and a 14-day trend), blocked IPs,
 * protected-area unlocks and who is online now. Every figure links to the page that explains it.
 */
function sl_secopsPosture($user): ?array
{
    if (!is_object($user) || !$user->cdp_hasPermission('view_system_logs')) return null;
    $s = $_SESSION['sl_secops_score'] ?? null;
    if (!is_array($s) || ($s['at'] ?? 0) < time() - 600) {
        try {
            if (is_file(CDP_ROOT . '/views/sl/data/security.php')) {
                require_once CDP_ROOT . '/views/sl/data/security.php';
                if (function_exists('sl_securityData')) sl_securityData($user, $GLOBALS['core'] ?? null); // stores the score (sl_secopsRememberScore)
            }
        } catch (Throwable $e) {}
        $s = $_SESSION['sl_secops_score'] ?? null;
    }
    $c24 = date('Y-m-d H:i:s', time() - 86400);
    $o = ['score' => $s, 'fail24' => 0, 'ok24' => 0, 'denied24' => 0, 'ips' => [], 'unlocks' => 0, 'unlockFail' => 0, 'trend' => [], 'online' => ['staff' => 0, 'customer' => 0, 'visitor' => 0]];
    if (sl_tableExists('cdb_activity_log')) {
        $login = "module = 'auth' AND verb = 'login'";
        $o['fail24'] = (int) sl_scalar("SELECT COUNT(*) FROM cdb_activity_log WHERE $login AND outcome IN ('failure','denied') AND created_at >= :c", [':c' => $c24]);
        $o['ok24'] = (int) sl_scalar("SELECT COUNT(*) FROM cdb_activity_log WHERE $login AND outcome = 'success' AND created_at >= :c", [':c' => $c24]);
        $o['denied24'] = (int) sl_scalar("SELECT COUNT(*) FROM cdb_activity_log WHERE outcome = 'denied' AND created_at >= :c", [':c' => $c24]);
        foreach (sl_rows("SELECT ip, COUNT(*) n FROM cdb_activity_log WHERE $login AND outcome IN ('failure','denied') AND created_at >= :c AND ip <> '' GROUP BY ip ORDER BY n DESC LIMIT 4", [':c' => $c24]) as $r) $o['ips'][] = [(string) $r->ip, (int) $r->n];
        $o['unlocks'] = (int) sl_scalar("SELECT COUNT(*) FROM cdb_activity_log WHERE action = 'protected.unlock' AND outcome IN ('ok','success') AND created_at >= :c", [':c' => $c24]);
        $o['unlockFail'] = (int) sl_scalar("SELECT COUNT(*) FROM cdb_activity_log WHERE action = 'protected.unlock' AND outcome NOT IN ('ok','success') AND created_at >= :c", [':c' => $c24]);
        $map = [];
        foreach (sl_rows("SELECT DATE(created_at) d, SUM(outcome = 'success') ok, SUM(outcome IN ('failure','denied')) bad FROM cdb_activity_log WHERE $login AND created_at >= :c GROUP BY d", [':c' => date('Y-m-d', strtotime('-13 days'))]) as $r) $map[$r->d] = [(int) $r->ok, (int) $r->bad];
        for ($i = 13; $i >= 0; $i--) { $k = date('Y-m-d', strtotime("-$i days")); $o['trend'][] = [date('M j', strtotime($k)), $map[$k][0] ?? 0, $map[$k][1] ?? 0]; }
    }
    if (sl_tableExists('cdb_hm_sessions')) {
        foreach (sl_rows("SELECT role, COUNT(*) n FROM cdb_hm_sessions WHERE ended_at IS NULL AND last_seen_at >= :c GROUP BY role", [':c' => gmdate('Y-m-d H:i:s', time() - 60)]) as $r) {
            $k = in_array($r->role, ['staff', 'customer'], true) ? $r->role : ($r->role === 'driver' ? 'staff' : 'visitor');
            $o['online'][$k] += (int) $r->n;
        }
    }
    return $o;
}

/* ----------------------------------------------------------------------------------------------
 * Swift Lane Shield (dev_console.php) holds every Dev & Sec page as one of its views. A page opened
 * inside the Shield renders without the app's menu and top bar ("embedded"); the same page opened on
 * its own address, by someone who may open the Shield, is sent to the Shield on that view. The menu
 * group "Dev & Sec" then becomes one link to the Shield (helpers/sl_nav.php).
 * -------------------------------------------------------------------------------------------- */

/** Can this person open the Shield (gated like the DevOps overview)? */
function sl_shieldOpenable($user): bool
{
    static $memo = [];
    $k = is_object($user) ? spl_object_id($user) : 0;
    return $memo[$k] ??= sl_secopsDevAllowed($user, 'overview');
}

/** Boards that live inside the Shield (every page of the Dev & Sec module but the Shield itself). */
function sl_shieldBoards(): array
{
    $b = [];
    foreach (sl_secopsMenu(true) as [$group, $items]) foreach ($items as $it) if ($it[2] !== 'DevConsole') $b[] = $it[2];
    return $b;
}

/**
 * The Shield view id of a board ('p-' + its menu key), or '' when the board is not in the Shield.
 * On a phone always '': the Shield is a computer page, so there every developer page opens as its own phone
 * screen (sl_render still asks for the password of the protected area).
 */
function sl_shieldViewOf(string $board): string
{
    static $map = null;
    require_once __DIR__ . '/sl_device.php';
    if (sl_isPhone()) return '';
    if ($map === null) {
        $map = [];
        foreach (sl_secopsMenu(true) as [$group, $items]) foreach ($items as $it) if ($it[2] !== 'DevConsole') $map[$it[2]] = 'p-' . $it[0];
    }
    return $map[$board] ?? '';
}

/** Pages of the Shield this person may open, grouped: [group, [[id, label, board, href, icon, hint], …]]. */
function sl_shieldPages($user): array
{
    $ph = ['i-grid' => 'ph-squares-four', 'i-server' => 'ph-hard-drives', 'i-terminal' => 'ph-terminal-window', 'i-activity' => 'ph-pulse', 'i-route' => 'ph-path',
        'i-link' => 'ph-plugs-connected', 'i-bell' => 'ph-bell-ringing', 'i-bug' => 'ph-wrench', 'i-eye' => 'ph-eye', 'i-file' => 'ph-file-text', 'i-rocket' => 'ph-arrow-circle-up',
        'i-cloud' => 'ph-cloud', 'i-database' => 'ph-database', 'i-puzzle' => 'ph-plugs-connected', 'i-chart' => 'ph-heartbeat', 'i-shield' => 'ph-shield-check',
        'i-lock' => 'ph-certificate', 'i-users' => 'ph-lock-key', 'i-sliders' => 'ph-gear', 'i-ai' => 'ph-sparkle'];
    if (!function_exists('sl_route')) require_once CDP_ROOT . '/helpers/sl_routes.php';
    $out = [];
    foreach (sl_secopsMenu($user) as [$group, $items]) {
        $rows = [];
        foreach ($items as [$key, $label, $board, $icon, $ok, $hint]) {
            if ($board === 'DevConsole') continue;
            $rows[] = ['p-' . $key, $label, $board, sl_route($board), $ph[$icon] ?? 'ph-squares-four', $hint];
        }
        if ($rows) $out[] = [$group, $rows];
    }
    return $out;
}

/** The menu icon (app icon class, e.g. 'i-shield') of a board in the Shield, or '' (the Shield watermark, views/sl/inc/shell_frame.php). */
function sl_shieldIconOf(string $board): string
{
    static $map = null;
    if ($map === null) {
        $map = [];
        foreach (sl_secopsMenu(true) as [$group, $items]) foreach ($items as $it) $map[$it[2]] = (string) $it[3];
    }
    return $map[$board] ?? '';
}
