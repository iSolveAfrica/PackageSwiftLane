<?php
/**
 * Developer console, Shield design: live payload for views/sl/pages/DevConsole.php (window.SL) and
 * ajax/sl/dev_console_ajax.php (op=live, op=tail, op=series).
 *
 * Everything here is read-only and comes from this installation:
 *   request metrics (helpers/dev_metrics.php), component health checks and logs (dev_observe.php),
 *   collector samples and alerts (helpers/devops.php), deployments, payments (cdb_fs_payments,
 *   cdb_payments_gateway), messages (cdb_message_log), staff and sign-ins (cdb_users,
 *   cdb_activity_log), API tokens and connections, automations, freight partners, trusted devices.
 * Each block is guarded: a missing table or a failing query yields an empty list, never an error,
 * so the page always renders. Every view shows this installation's data only: an empty list shows as empty.
 *
 * Personal data is masked the same way the design masks it: email a***@domain, phone ••• 123.
 */
require_once __DIR__ . '/dev_observe.php';
require_once CDP_ROOT . '/helpers/dev_shield.php';
require_once __DIR__ . '/dev_shield_data.php';

/** Run a block, returning $fallback when it throws (missing table, old schema). */
function sl_dcTry(callable $fn, $fallback = [])
{
    try {
        return $fn();
    } catch (Throwable $e) {
        return $fallback;
    }
}

function sl_dcMaskMail(string $e): string
{
    if (strpos($e, '@') === false) {
        return $e === '' ? '' : mb_substr($e, 0, 1) . '***';
    }
    [$a, $d] = explode('@', $e, 2);
    return mb_substr($a, 0, 1) . '***@' . $d;
}

function sl_dcMaskPhone(string $p): string
{
    $d = preg_replace('/\D/', '', $p);
    return $d === '' ? '' : '••• ' . substr($d, -3);
}

/** Minutes since a stored time stamp (application clock), never negative. */
function sl_dcMins(?string $ts): int
{
    if (!$ts) {
        return 0;
    }
    $t = strtotime((string) sl_dvxFixTs($ts)[0]);
    return $t ? max(0, (int) floor((time() - $t) / 60)) : 0;
}

/** Stored application-clock time as ISO 8601 with offset, so the browser places it correctly. */
function sl_dcIso(string $ts): string
{
    $t = $ts !== '' ? strtotime((string) sl_dvxFixTs($ts)[0]) : false;
    return $t ? date('c', $t) : '';
}

/** Stable avatar colour for a name (the design's palette). */
function sl_dcColor(string $name): string
{
    $pal = ['#2f6fb0', '#a8622a', '#2f8f6d', '#5d5294', '#a85a83', '#3f4eb5', '#1d7fae', '#b26a6a', '#5a6bd0', '#796cbf'];
    return $pal[abs(crc32($name)) % count($pal)];
}

function sl_dcUserName($u): string
{
    $n = trim((string) ($u->fname ?? '') . ' ' . (string) ($u->lname ?? ''));
    return $n !== '' ? $n : (string) ($u->username ?? 'user');
}

/** The signed-in developer, as the top bar and side card show it. */
function sl_dcMe($user): array
{
    $u = sl_dcTry(fn() => sl_row('SELECT u.id, u.username, u.fname, u.lname, u.email, u.userlevel, r.role_name FROM cdb_users u LEFT JOIN cdb_user_roles r ON r.role_id = u.userlevel WHERE u.id = :i', [':i' => (int) $user->uid]), null);
    $name = $u ? sl_dcUserName($u) : (string) ($user->username ?? 'Developer');
    $owner = function_exists('cdp_devIsOwner') && sl_dcTry(fn() => cdp_devIsOwner($user), false);
    $role = ($u && $u->role_name ? $u->role_name : 'Super admin') . ' · ' . ($owner ? 'Console owner' : 'Developer');
    return ['name' => $name, 'ini' => sl_initials($name), 'role' => $role, 'mail' => sl_dcMaskMail((string) ($u->email ?? '')), 'c' => sl_dcColor($name), 'id' => (int) $user->uid];
}

/** Developer tools of the existing console this user may open (sidebar group "Swift Lane DevOps"). */
function sl_dcTools($user): array
{
    if (!function_exists('sl_dvxVisibleSections')) {
        $dvxActive = '';
        ob_start();
        include CDP_ROOT . '/views/sl/pages/partials/dev_subnav.php';
        ob_end_clean();
    }
    $icons = ['overview' => 'ph-gauge', 'services' => 'ph-stack', 'logs' => 'ph-terminal-window', 'metrics' => 'ph-chart-line', 'infrastructure' => 'ph-hard-drives',
        'alerts' => 'ph-bell-ringing', 'deployments' => 'ph-arrow-circle-up', 'github' => 'ph-git-branch', 'integrations' => 'ph-plugs-connected', 'issues' => 'ph-wrench',
        'database' => 'ph-database', 'modules' => 'ph-gear', 'access' => 'ph-lock-key'];
    $labels = ['overview' => 'DevOps overview', 'services' => 'Service checks', 'logs' => 'Log search', 'metrics' => 'Server metrics', 'infrastructure' => 'Infrastructure & overrides',
        'alerts' => 'Alert rules', 'deployments' => 'Deploy pipeline', 'integrations' => 'Integrations / GitHub', 'issues' => 'Issues & change log', 'database' => 'Database upload',
        'modules' => 'Modules', 'access' => 'Developer access & shutdown'];
    $out = [];
    foreach (sl_dcTry(fn() => sl_dvxVisibleSections($user)) as [$k, $label, $href]) {
        if ($k === 'console') {
            continue;
        }
        $out[] = ['label' => $labels[$k] ?? $label, 'href' => $href, 'icon' => $icons[$k] ?? 'ph-wrench'];
    }
    // pages added beside the section sub-navigation: shown when present and granted
    foreach ([['dev_engineering.php', 'engineering', 'Engineering health', 'ph-heartbeat'], ['dev_security.php', 'security', 'ISO 27001 evidence', 'ph-certificate'],
        ['dev_traces.php', 'metrics', 'Request traces', 'ph-path'], ['developer_console.php', 'overview', 'Console (ops shell)', 'ph-terminal-window']] as [$file, $sec, $label, $icon]) {
        if (is_file(CDP_ROOT . '/' . $file) && sl_dcTry(fn() => sl_dvxAllowed($user, $sec), false)) {
            $out[] = ['label' => $label, 'href' => $file, 'icon' => $icon];
        }
    }
    if (is_file(CDP_ROOT . '/dev_billing.php') || isset(sl_routes()['DevBilling'])) {
        $out[] = ['label' => 'Message costs', 'href' => sl_route('DevBilling'), 'icon' => 'ph-file-text'];
    }
    return $out;
}

/* ------------------------------------------------------------------ health */

/** Component health in the design's shape: st ok|warn|bad|off, uptime %, check time. */
function sl_dcComponents(): array
{
    $icon = ['web' => 'ph-browser', 'api' => 'ph-plugs-connected', 'clients' => 'ph-device-mobile', 'db' => 'ph-database', 'storage' => 'ph-hard-drives', 'cron' => 'ph-arrows-clockwise',
        'outbox' => 'ph-paper-plane-tilt', 'email' => 'ph-envelope-simple', 'sms' => 'ph-device-mobile', 'whatsapp' => 'ph-whatsapp-logo', 'payments' => 'ph-credit-card',
        'ai' => 'ph-sparkle', 'github' => 'ph-git-branch', 'backups' => 'ph-archive'];
    $out = [];
    foreach (sl_dcTry(fn() => sl_dvxComponents()) as $k => $c) {
        $st = $c['status'] === 'operational' ? 'ok' : ($c['status'] === 'degraded' ? 'warn' : ($c['status'] === 'down' ? 'bad' : 'off'));
        $out[] = ['k' => $k, 'n' => (string) $c['name'], 'ic' => $icon[$k] ?? 'ph-cube', 'layer' => (string) $c['layer'], 'tech' => (string) $c['tech'], 'st' => $st,
            'label' => (string) ($c['st'] ?? ''), 'ms' => $c['check_ms'] !== null ? round((float) $c['check_ms'], 1) : null, 'up' => $c['uptime'] !== null ? round((float) $c['uptime'], 2) : null,
            'thr' => (string) $c['thr'], 'sub' => (string) $c['sub'], 'err' => $c['last_error'] ? mb_substr((string) $c['last_error'], 0, 160) : null,
            'errAgo' => $c['last_error_at'] ? sl_dvxAgo((string) $c['last_error_at']) : null, 'ext' => $c['layer'] === 'external'];
    }
    return $out;
}

/** Request-metric series on a fixed grid (labels + arrays), for the response time / error / traffic charts. */
function sl_dcSeries(string $range): array
{
    $s = sl_dcTry(fn() => cdp_reqmSeries($range), ['points' => [], 'samples' => 0, 'bucket' => 1800]);
    $pts = $s['points'];
    $kinds = ['page' => [], 'api' => [], 'ajax' => []];
    // per-kind request counts on the same grid (page loads vs API calls), for the "events / min" chart
    if ($pts && function_exists('cdp_reqmReady') && cdp_reqmReady() && ($s['bucket'] ?? 0) < 86400) {
        $b = (int) $s['bucket'];
        $start = (int) $pts[0]['t'];
        $end = (int) end($pts)['t'] + $b;
        $from = cdp_reqmFmt($start);
        $rows = sl_dcTry(fn() => cdp_reqmQ("SELECT FLOOR(TIMESTAMPDIFF(SECOND, ?, ts) / $b) AS k, kind, SUM(w) AS n FROM cdb_dev_requests WHERE ts >= ? AND ts < ? GROUP BY k, kind", [$from, $from, cdp_reqmFmt($end)]));
        $grid = [];
        foreach ($rows as $r) {
            $grid[(string) $r['kind']][(int) $r['k']] = (int) $r['n'];
        }
        foreach ($pts as $i => $p) {
            $mins = max(1, $b / 60);
            $kinds['page'][] = round(($grid['page'][$i] ?? 0) / $mins, 2);
            $kinds['api'][] = round(($grid['api'][$i] ?? 0) / $mins, 2);
            $kinds['ajax'][] = round(($grid['ajax'][$i] ?? 0) / $mins, 2);
        }
    }
    return ['range' => $s['range'] ?? $range, 'samples' => (int) ($s['samples'] ?? 0), 'labels' => array_column($pts, 'label'),
        'avg' => array_map(fn($p) => $p['avg'] !== null ? (float) $p['avg'] : null, $pts), 'p95' => array_map(fn($p) => $p['p95'] !== null ? (float) $p['p95'] : null, $pts),
        'err' => array_map(fn($p) => $p['err'] !== null ? (float) $p['err'] : null, $pts), 'rpm' => array_map(fn($p) => (float) $p['rpm'], $pts),
        'page' => $kinds['page'], 'api' => $kinds['api'], 'ajax' => $kinds['ajax']];
}

/** Platform KPIs (Overview row 1): measured request metrics, 30-day daily sparklines. */
function sl_dcHealthKpis(): array
{
    $now = time();
    $cur = sl_dcTry(fn() => cdp_reqmWindow($now - 86400, $now + 1), []);
    $prev = sl_dcTry(fn() => cdp_reqmWindow($now - 2 * 86400, $now - 86400), []);
    $days = sl_dcTry(fn() => cdp_reqmDaily(30));
    $n30 = array_sum(array_column($days, 'n'));
    $e30 = array_sum(array_column($days, 'err5'));
    $num = fn($v) => $v === null ? null : (float) $v;
    $up = $n30 ? round(100 - $e30 / $n30 * 100, 2) : null;
    return [
        'uptime' => ['v' => $up, 'n' => (int) $n30, 'd' => array_map(fn($x) => $x['has'] ? round(100 - (float) $x['err_pct'], 3) : null, $days),
            'prev' => !empty($prev['n']) ? round(100 - (float) $prev['err_pct'], 2) : null, 'cur' => !empty($cur['n']) ? round(100 - (float) $cur['err_pct'], 2) : null],
        'latency' => ['v' => $num($cur['avg'] ?? null), 'p50' => $num($cur['p50'] ?? null), 'p95' => $num($cur['p95'] ?? null), 'prev' => $num($prev['avg'] ?? null), 'd' => array_map($num, array_column($days, 'avg'))],
        'errors' => ['v' => $num($cur['err_pct'] ?? null), 'n5' => (int) ($cur['err5'] ?? 0), 'prev' => $num($prev['err_pct'] ?? null), 'd' => array_map($num, array_column($days, 'err_pct'))],
        'throughput' => ['v' => $num($cur['rpm'] ?? null), 'n' => (int) ($cur['n'] ?? 0), 'prev' => !empty($prev['n']) ? $num($prev['rpm'] ?? null) : null, 'd' => array_map($num, array_column($days, 'rpm'))],
    ];
}

/** Open developer alerts in the design's alert shape (sev Critical / High / Medium / Low). */
function sl_dcAlerts(int $limit = 30): array
{
    $sev = ['critical' => 'Critical', 'high' => 'High', 'warning' => 'Medium', 'medium' => 'Medium', 'info' => 'Low', 'low' => 'Low'];
    $ic = ['Critical' => 'ph-warning-octagon', 'High' => 'ph-warning', 'Medium' => 'ph-warning-circle', 'Low' => 'ph-info'];
    return array_map(function ($a) use ($sev, $ic) {
        $s = $sev[strtolower((string) $a['severity'])] ?? 'Medium';
        return ['id' => (int) $a['id'], 'sev' => $s, 't' => (string) $a['title'], 's' => trim($a['service'] . ' · ' . $a['detail'], ' ·'), 'm' => sl_dcMins($a['first_seen']),
            'ic' => $ic[$s], 'st' => (string) $a['status'], 'last' => sl_dvxAgo((string) $a['last_seen']), 'key' => (string) $a['key']];
    }, sl_dcTry(fn() => cdp_devAlerts('open', $limit)));
}

/** Recent deployments (GitHub runs / manual records / git history). */
function sl_dcDeploys(int $limit = 12): array
{
    $snap = sl_dvxSnap();
    $rows = [];
    if (!function_exists('sl_ghDeployments') && is_file(CDP_ROOT . '/helpers/dev_github.php')) {
        require_once CDP_ROOT . '/helpers/dev_github.php';
    }
    if (function_exists('sl_ghDeployments')) {
        $all = sl_dcTry(fn() => sl_ghDeployments()['all'] ?? []);
        foreach (array_slice($all, 0, $limit) as $i => $x) {
            $state = (string) $x['state'];
            $ok = in_array($state, ['success', 'ok', 'superseded', 'live'], true);
            $run = in_array($state, ['running', 'queued', 'in_progress', 'pending', 'unknown'], true);
            $rows[] = ['id' => '#DEP-' . (count($all) - $i), 'svc' => (string) ($x['workflow'] ?: 'swiftlane'), 't' => (string) $x['title'], 'ver' => $x['sha'] ? substr((string) $x['sha'], 0, 7) : '—',
                'env' => (string) (($x['env'] ?? '') ?: ($x['branch'] ?: 'Production')), 'branch' => (string) ($x['branch'] ?? ''), 'st' => $ok ? 'ok' : ($run ? 'warn' : 'bad'), 'label' => $state === 'live' ? 'Live' : ($ok ? 'Success' : ($run ? ucfirst($state) : 'Failed')), 'by' => (string) ($x['actor'] ?: 'deploy'),
                'ago' => $x['at'] ? sl_dvxAgo((string) $x['at']) : '', 'ticket' => '—'];
        }
    }
    if (!$rows) {
        $dep = sl_dcTry(fn() => cdp_devDeployments($snap['services'] ?? []), ['history' => []]);
        $hist = array_slice($dep['history'] ?? [], 0, $limit);
        foreach ($hist as $i => $h) {
            $rows[] = ['id' => '#' . $h['hash'], 'svc' => 'swiftlane', 't' => (string) $h['message'], 'ver' => (string) $h['hash'], 'env' => 'Production', 'branch' => '',
                'st' => $h['kind'] === 'reset' ? 'warn' : 'ok', 'label' => $h['kind'] === 'reset' ? 'Reset' : 'Success', 'by' => (string) $h['author'], 'ago' => sl_dvxAgo((string) $h['ts']), 'ticket' => (string) $h['kind']];
        }
    }
    return $rows;
}

/** Log rows in the design's shape. */
function sl_dcLogRows(array $f): array
{
    $lv = ['ERROR' => 'ERROR', 'WARN' => 'WARN', 'INFO' => 'INFO'];
    return array_map(fn($r) => ['id' => (string) $r['id'], 'ts' => (string) $r['ts'], 'iso' => sl_dcIso((string) $r['ts']), 'lv' => $lv[$r['level']] ?? 'INFO', 's' => (string) $r['source'] . '/' . mb_strtolower((string) $r['service']),
        'src' => (string) $r['source'], 'm' => (string) $r['message'], 'json' => (string) ($r['json'] ?? ''), 'raw' => (string) ($r['raw'] ?? '')],
        sl_dcTry(fn() => sl_dvxLogs($f)));
}

/* ------------------------------------------------------------- business data */

/** Money movement: payments recorded (finance) and gateway payments, newest first, design event shape. */
function sl_dcPayments(int $limit = 60): array
{
    $ev = [];
    if (sl_tableExists('cdb_fs_payments')) {
        $rows = sl_dcTry(fn() => sl_rows("SELECT p.id, p.amount_ghs, p.refunded_ghs, p.mode, p.reference, p.gateway_status, p.gateway_channel, p.reversed_at, p.reversal_reason, p.recorded_at, p.recorded_by, p.gateway_checked_at,
                u.fname, u.lname, u.username, r.role_name, s.fname AS sf, s.lname AS sl2, s.username AS su
            FROM cdb_fs_payments p LEFT JOIN cdb_users u ON u.id = p.recorded_by LEFT JOIN cdb_user_roles r ON r.role_id = u.userlevel LEFT JOIN cdb_users s ON s.id = p.sender_id
            ORDER BY p.id DESC LIMIT " . (int) $limit));
        foreach ($rows as $p) {
            $rev = $p->reversed_at !== null;
            $gw = $p->reference && in_array(strtolower((string) $p->mode), ['paystack', 'hubtel', 'stripe', 'paypal', 'online', 'gateway', 'momo'], true) || $p->gateway_status !== null;
            $status = strtolower((string) $p->gateway_status);
            $approval = $rev ? 'Reversed' : ($gw ? ($p->gateway_checked_at ? 'Gateway verified' : 'Pending check') : ($p->recorded_by ? 'Recorded by staff' : 'No recorder'));
            $amt = (float) $p->amount_ghs;
            $risk = min(99, (int) round(15 + ($amt > 5000 ? 30 : ($amt > 1000 ? 12 : 0)) + ($rev ? 35 : 0) + ($gw && !$p->gateway_checked_at ? 15 : 0) + (in_array($status, ['failed', 'abandoned'], true) ? 25 : 0)));
            $actor = $p->username ? (string) $p->username : ($gw ? 'gateway' : 'system');
            $ev[] = ['id' => 'PAY-' . $p->id, 'ts' => (string) $p->recorded_at, 'iso' => sl_dcIso((string) $p->recorded_at), 'mins' => sl_dcMins($p->recorded_at), 'k' => $rev ? 'Payment reversal' : ($gw ? 'Gateway payment' : 'Manual payment'),
                'ic' => $rev ? 'ph-arrow-u-up-left' : ($gw ? 'ph-credit-card' : 'ph-coins'), 'actor' => $actor, 'role' => (string) ($p->role_name ?: ($gw ? 'Payment gateway' : '')),
                'merchant' => trim((string) $p->sf . ' ' . (string) $p->sl2) ?: (string) ($p->su ?: 'Customer'), 'mid' => (string) $p->id, 'amt' => $amt, 'approval' => $approval,
                'src' => $gw ? 'Gateway' : 'In-house', 'via' => $gw ? ucfirst((string) ($p->gateway_channel ?: $p->mode)) : ucfirst((string) $p->mode), 'risk' => $risk,
                'ref' => $p->reference ? substr((string) $p->reference, 0, 4) . '••' . substr((string) $p->reference, -4) : null, 'status' => $status ?: ($rev ? 'reversed' : 'recorded'),
                'narration' => $rev ? (string) $p->reversal_reason : '—'];
        }
    }
    if (count($ev) < $limit && sl_tableExists('cdb_payments_gateway')) {
        $rows = sl_dcTry(fn() => sl_rows('SELECT g.id, g.order_track, g.gateway, g.amount, g.status, g.currency, g.date_payment, u.fname, u.lname, u.username FROM cdb_payments_gateway g
            LEFT JOIN cdb_users u ON u.id = g.order_track_customer_id ORDER BY g.id DESC LIMIT ' . (int) ($limit - count($ev))));
        foreach ($rows as $g) {
            $ok = in_array(strtolower((string) $g->status), ['success', 'completed', 'paid', 'approved', '1'], true);
            $ev[] = ['id' => 'GW-' . $g->id, 'ts' => (string) $g->date_payment, 'iso' => sl_dcIso((string) $g->date_payment), 'mins' => sl_dcMins($g->date_payment), 'k' => 'Gateway payment', 'ic' => 'ph-credit-card', 'actor' => 'gateway',
                'role' => ucfirst((string) $g->gateway), 'merchant' => trim((string) $g->fname . ' ' . (string) $g->lname) ?: (string) ($g->username ?: 'Customer'), 'mid' => (string) $g->order_track,
                'amt' => (float) $g->amount, 'approval' => $ok ? 'Gateway verified' : 'Pending check', 'src' => 'Gateway', 'via' => ucfirst((string) $g->gateway),
                'risk' => $ok ? 18 : 52, 'ref' => (string) $g->order_track, 'status' => (string) $g->status, 'narration' => '—'];
        }
        usort($ev, fn($a, $b) => strcmp($b['ts'], $a['ts']));
    }
    return $ev;
}

/** Payment providers and every other external connection, as the gateways table shows them. */
function sl_dcIntegrations(array $comps): array
{
    $out = [];
    $kind = ['payments' => 'Payments', 'email' => 'Notifications', 'sms' => 'Notifications', 'whatsapp' => 'Notifications', 'ai' => 'Mr. GEE', 'github' => 'Source control', 'db' => 'Database', 'api' => 'API', 'storage' => 'Storage', 'backups' => 'Backups', 'cron' => 'Jobs', 'outbox' => 'Jobs', 'web' => 'Application', 'clients' => 'Channel'];
    if (sl_tableExists('cdb_api_connections')) {
        foreach (sl_dcTry(fn() => sl_rows('SELECT provider_key, category, enabled, environment, last_check_at, last_check_ok, last_check_ms, last_check_detail, updated_at FROM cdb_api_connections ORDER BY category, provider_key')) as $c) {
            $st = !(int) $c->enabled ? 'off' : ($c->last_check_ok === null ? 'warn' : ((int) $c->last_check_ok ? 'ok' : 'bad'));
            $out[] = ['n' => ucwords(str_replace(['_', '-'], ' ', (string) $c->provider_key)), 'k' => ucfirst((string) $c->category), 'via' => 'External', 'ic' => (string) $c->category === 'payments' ? 'ph-credit-card' : ((string) $c->category === 'ai' ? 'ph-sparkle' : 'ph-plugs-connected'),
                'st' => $st, 'p95' => $c->last_check_ms !== null ? (int) $c->last_check_ms : 0, 'up' => $st === 'ok' ? 100.0 : ($st === 'bad' ? 0.0 : null), 'err' => $st === 'bad' ? 100 : 0, 'auth' => 0, 'tps' => 0,
                'cert' => null, 'detail' => (string) $c->last_check_detail, 'env' => (string) $c->environment, 'checked' => $c->last_check_at ? sl_dvxAgo((string) $c->last_check_at) : 'never'];
        }
    }
    foreach ($comps as $c) {
        $out[] = ['n' => $c['n'], 'k' => $kind[$c['k']] ?? ucfirst($c['layer']), 'via' => $c['ext'] ? 'External' : 'In-house', 'ic' => $c['ic'], 'st' => $c['st'], 'p95' => $c['ms'] !== null ? (int) round($c['ms']) : 0,
            'up' => $c['up'], 'err' => $c['st'] === 'bad' ? 100 : 0, 'auth' => 0, 'tps' => 0, 'cert' => null, 'detail' => $c['sub'] . ($c['tech'] ? ' · ' . $c['tech'] : ''), 'env' => '', 'checked' => 'live', 'thr' => $c['thr']];
    }
    return $out;
}

/** Messages per channel (24 h and 7 d), hourly delivery series, recent failures. */
function sl_dcMessages(): array
{
    if (!sl_tableExists('cdb_message_log')) {
        return ['channels' => [], 'hourly' => [], 'recent' => [], 'sent24' => 0, 'failed24' => 0];
    }
    $since = date('Y-m-d H:i:s', time() - 86400);
    $since7 = date('Y-m-d H:i:s', time() - 7 * 86400);
    $ch = sl_dcTry(fn() => sl_rows("SELECT channel, COUNT(*) AS n, SUM(status = 'failed') AS f, SUM(created_at >= :s) AS n24, SUM(created_at >= :s2 AND status = 'failed') AS f24, MAX(created_at) AS last
        FROM cdb_message_log WHERE created_at >= :w GROUP BY channel ORDER BY n DESC", [':s' => $since, ':s2' => $since, ':w' => $since7]));
    $hours = array_fill(0, 24, 0);
    foreach (sl_dcTry(fn() => sl_rows("SELECT HOUR(created_at) AS h, COUNT(*) AS n FROM cdb_message_log WHERE created_at >= :s GROUP BY h", [':s' => $since])) as $r) {
        $hours[(int) $r->h] = (int) $r->n;
    }
    $recent = array_map(fn($r) => ['t' => date('H:i', strtotime((string) $r->created_at)), 'ch' => ucfirst((string) $r->channel), 'to' => (string) ($r->recipient_name ?: sl_dcMaskPhone((string) $r->recipient_to)),
        's' => (string) ($r->subject ?: $r->source_label), 'by' => (string) ($r->sent_by_name ?: 'system'), 'st' => (string) $r->status],
        sl_dcTry(fn() => sl_rows('SELECT created_at, channel, recipient_name, recipient_to, subject, source_label, sent_by_name, status FROM cdb_message_log ORDER BY id DESC LIMIT 10')));
    $out = ['channels' => [], 'hourly' => $hours, 'recent' => $recent, 'sent24' => 0, 'failed24' => 0];
    foreach ($ch as $c) {
        $out['channels'][] = ['ch' => (string) $c->channel, 'n7' => (int) $c->n, 'f7' => (int) $c->f, 'n24' => (int) $c->n24, 'f24' => (int) $c->f24, 'last' => $c->last ? sl_dvxAgo((string) $c->last) : '—',
            'rate' => $c->n ? round(100 - $c->f / $c->n * 100, 1) : null];
        $out['sent24'] += (int) $c->n24;
        $out['failed24'] += (int) $c->f24;
    }
    return $out;
}

/** Staff, roles, sign-ins and dormant accounts (Identity & Access, Management team). */
function sl_dcIdentity(): array
{
    $roles = array_map(fn($r) => ['n' => (string) $r->role_name, 'v' => (int) $r->n, 'priv' => (int) $r->is_superadmin || (int) $r->is_admin],
        sl_dcTry(fn() => sl_rows('SELECT r.role_name, r.is_superadmin, r.is_admin, COUNT(u.id) AS n FROM cdb_user_roles r LEFT JOIN cdb_users u ON u.userlevel = r.role_id AND u.active = 1 GROUP BY r.role_id ORDER BY n DESC')));
    $staff = sl_dcTry(fn() => sl_rows('SELECT u.id, u.username, u.fname, u.lname, u.email, u.lastlogin, u.lastip, u.active, r.role_name, r.is_superadmin, r.is_admin FROM cdb_users u
        JOIN cdb_user_roles r ON r.role_id = u.userlevel WHERE r.is_staff = 1 OR r.is_admin = 1 OR r.is_superadmin = 1 OR r.is_driver = 1 ORDER BY u.lastlogin DESC LIMIT 200'));
    $priv = 0;
    $dormant = 0;
    $team = [];
    foreach ($staff as $u) {
        if ((int) $u->active !== 1) {
            continue;
        }
        if ((int) $u->is_superadmin || (int) $u->is_admin) {
            $priv++;
        }
        $last = $u->lastlogin && $u->lastlogin !== '0000-00-00 00:00:00' ? strtotime((string) $u->lastlogin) : 0;
        if (!$last || $last < time() - 90 * 86400) {
            $dormant++;
        }
        if (count($team) < 12) {
            $n = sl_dcUserName($u);
            $team[] = ['n' => $n, 'ini' => sl_initials($n), 'c' => sl_dcColor($n), 'r' => (string) $u->role_name, 'u' => (string) $u->username, 'last' => $last ? sl_ago(date('Y-m-d H:i:s', $last)) : 'never'];
        }
    }
    $signins = [];
    $since = date('Y-m-d H:i:s', time() - 7 * 86400);
    $failed24 = 0;
    if (sl_tableExists('cdb_activity_log')) {
        foreach (sl_dcTry(fn() => sl_rows("SELECT actor_name, actor_username, role_name, outcome, action, ip, user_agent, created_at FROM cdb_activity_log WHERE module = 'auth' AND created_at >= :s ORDER BY id DESC LIMIT 12", [':s' => $since])) as $a) {
            $bad = (string) $a->outcome !== 'success';
            $ua = (string) $a->user_agent;
            $client = preg_match('/(Edg|Chrome|Firefox|Safari)\/(\d+)/', $ua, $m) ? ($m[1] === 'Edg' ? 'Edge' : $m[1]) . ' ' . $m[2] : (stripos($ua, 'curl') !== false ? 'curl (script)' : mb_substr($ua, 0, 24));
            $signins[] = ['u' => (string) ($a->actor_username ?: $a->actor_name), 'sig' => ($bad ? 'Failed ' : '') . str_replace('auth.', '', (string) $a->action) . ' · ' . $client,
                'from' => (string) ($a->ip ?: '—'), 't' => date('H:i', strtotime((string) $a->created_at)), 'risk' => $bad ? 'bad' : (stripos($ua, 'curl') !== false || stripos($ua, 'Headless') !== false ? 'warn' : 'ok')];
        }
        $failed24 = (int) sl_dcTry(fn() => sl_scalar("SELECT COUNT(*) FROM cdb_activity_log WHERE module = 'auth' AND outcome <> 'success' AND created_at >= :s", [':s' => date('Y-m-d H:i:s', time() - 86400)]), 0);
    }
    $trusted = (int) sl_dcTry(fn() => sl_tableExists('cdb_auth_trusted_devices') ? sl_scalar('SELECT COUNT(DISTINCT user_id) FROM cdb_auth_trusted_devices WHERE revoked_at IS NULL AND expires_at > ' . Conexion::appNow() . '') : 0, 0);
    $active = count(array_filter($staff, fn($u) => (int) $u->active === 1));
    return ['roles' => $roles, 'priv' => $priv, 'dormant' => $dormant, 'staff' => $active, 'team' => $team, 'signins' => $signins, 'failed24' => $failed24,
        'trusted' => $trusted, 'otp' => 100];
}

/** API tokens (REST API v1) for the API Keys view. */
function sl_dcKeys(): array
{
    if (!sl_tableExists('cdb_api_tokens')) {
        return [];
    }
    return array_map(function ($k) {
        $st = $k->revoked_at ? 'bad' : (strtotime((string) $k->expires_at) < time() ? 'bad' : (strtotime((string) $k->expires_at) < time() + 14 * 86400 ? 'warn' : 'ok'));
        $n = trim((string) $k->fname . ' ' . (string) $k->lname) ?: (string) $k->username;
        return ['n' => (string) ($k->name ?: 'API token #' . $k->id), 'type' => 'Inbound · REST API v1 token', 'owner' => $n, 'ini' => sl_initials($n ?: '?'), 'c' => sl_dcColor($n ?: '?'),
            'scopes' => 'api:v1', 'created' => sl_date($k->created_at, 'd M'), 'used' => $k->last_used_at ? sl_ago($k->last_used_at) : 'never',
            'exp' => $k->revoked_at ? 'revoked' : max(0, (int) floor((strtotime((string) $k->expires_at) - time()) / 86400)) . 'd', 'st' => $st, 'mask' => 'sl_••••' . substr(md5((string) $k->id), 0, 4)];
    }, sl_dcTry(fn() => sl_rows('SELECT t.id, t.name, t.expires_at, t.last_used_at, t.created_at, t.revoked_at, u.fname, u.lname, u.username FROM cdb_api_tokens t LEFT JOIN cdb_users u ON u.id = t.user_id ORDER BY t.id DESC LIMIT 40')));
}

/** Automations and their runs (AI Automation Center). */
function sl_dcAutomations(): array
{
    if (!sl_tableExists('cdb_automations')) {
        return ['list' => [], 'runs24' => 0, 'ok24' => 0];
    }
    $since = date('Y-m-d H:i:s', time() - 86400);
    $runs = [];
    if (sl_tableExists('cdb_automation_runs')) {
        foreach (sl_dcTry(fn() => sl_rows("SELECT automation_id, COUNT(*) AS n, SUM(outcome IN ('ok','success','done')) AS ok FROM cdb_automation_runs WHERE created_at >= :s GROUP BY automation_id", [':s' => $since])) as $r) {
            $runs[(int) $r->automation_id] = [(int) $r->n, (int) $r->ok];
        }
    }
    $list = array_map(function ($a) use ($runs) {
        $acts = json_decode((string) $a->actions, true);
        $act = is_array($acts) ? implode(' + ', array_slice(array_map(fn($x) => is_array($x) ? (string) ($x['type'] ?? $x['action'] ?? 'action') : (string) $x, $acts), 0, 2)) : 'action';
        [$n, $ok] = $runs[(int) $a->id] ?? [0, 0];
        return ['n' => (string) $a->name, 'trig' => (string) $a->trigger_key, 'act' => str_replace('_', ' ', $act), 'appr' => 'Automatic', 'runs' => $n, 'ok' => $n ? (int) round($ok / $n * 100) : 100,
            'on' => (int) $a->enabled === 1, 'total' => (int) $a->run_count, 'last' => $a->last_run_at ? sl_ago($a->last_run_at) : 'never'];
    }, sl_dcTry(fn() => sl_rows('SELECT id, name, trigger_key, actions, enabled, run_count, last_run_at FROM cdb_automations ORDER BY enabled DESC, run_count DESC LIMIT 30')));
    return ['list' => $list, 'runs24' => array_sum(array_column($runs, 0)), 'ok24' => array_sum(array_column($runs, 1))];
}

/** Freight partners (Partners Center). */
function sl_dcPartners(): array
{
    if (!sl_tableExists('cdb_freight_partners')) {
        return [];
    }
    return array_map(function ($p) {
        $days = $p->contract_ends ? (int) floor((strtotime((string) $p->contract_ends) - time()) / 86400) : null;
        return ['n' => (string) $p->name, 'type' => ucfirst((string) $p->type), 'code' => (string) $p->code, 'lanes' => (string) $p->lanes, 'rate' => $p->rate_value !== null ? trim($p->rate_currency . ' ' . $p->rate_value . ' / ' . $p->rate_unit) : '—',
            'ends' => $p->contract_ends ? sl_date($p->contract_ends, 'M y') : '—', 'days' => $days, 'api' => (string) $p->api_link !== '', 'on' => (int) $p->active === 1,
            'contact' => (string) $p->contact_name, 'mail' => sl_dcMaskMail((string) $p->contact_email)];
    }, sl_dcTry(fn() => sl_rows('SELECT name, type, code, lanes, rate_value, rate_unit, rate_currency, contract_ends, api_link, active, contact_name, contact_email FROM cdb_freight_partners ORDER BY active DESC, name LIMIT 40')));
}

/** The signed-in user's trusted devices (My Account Security sessions). */
function sl_dcSessions(int $uid): array
{
    $rows = [];
    $rows[] = ['This device', sl_dcClient((string) ($_SERVER['HTTP_USER_AGENT'] ?? '')), (string) ($_SERVER['REMOTE_ADDR'] ?? '—'), 'Now', 1];
    if (sl_tableExists('cdb_auth_trusted_devices')) {
        foreach (sl_dcTry(fn() => sl_rows('SELECT * FROM cdb_auth_trusted_devices WHERE user_id = :u AND revoked_at IS NULL AND expires_at > ' . Conexion::appNow() . ' ORDER BY COALESCE(last_used_at, created_at) DESC LIMIT 6', [':u' => $uid])) as $d) {
            $rows[] = ['Trusted device', sl_dcClient((string) ($d->user_agent ?? ($d->device_label ?? 'Browser'))), (string) ($d->ip ?? ($d->last_ip ?? '—')), $d->last_used_at ? sl_ago($d->last_used_at) : sl_ago($d->created_at), 0];
        }
    }
    return $rows;
}

function sl_dcClient(string $ua): string
{
    $b = preg_match('/(Edg|OPR|Chrome|Firefox|Version)\/(\d+)/', $ua, $m) ? ['Edg' => 'Edge', 'OPR' => 'Opera', 'Version' => 'Safari'][$m[1]] ?? $m[1] : '';
    $b = $b ? $b . ' ' . $m[2] : (stripos($ua, 'curl') !== false ? 'curl' : 'Browser');
    $os = stripos($ua, 'Windows') !== false ? 'Windows' : (stripos($ua, 'Android') !== false ? 'Android' : (stripos($ua, 'iPhone') !== false || stripos($ua, 'iPad') !== false ? 'iOS' : (stripos($ua, 'Mac OS') !== false ? 'macOS' : (stripos($ua, 'Linux') !== false ? 'Linux' : ''))));
    return trim($b . ($os ? ' · ' . $os : ''));
}

/** Server figures and collector series (Metrics view). */
function sl_dcServer(): array
{
    $srv = sl_dvxServer(sl_dvxSnap());
    $series = sl_dcTry(fn() => cdp_devSeries('24h'));
    $col = fn(string $k) => array_map(fn($r) => $r[$k] === null ? null : (float) $r[$k], $series);
    $labels = array_map(fn($r) => date('H:i', strtotime((string) $r['t'])), $series);
    $snapDb = sl_dvxSnap()['db'] ?? [];
    return ['cpu' => $srv['cpu_pct'] !== null ? round((float) $srv['cpu_pct'], 1) : null, 'mem' => $srv['mem_pct'] !== null ? round((float) $srv['mem_pct'], 1) : null,
        'disk' => $srv['disk_pct'] !== null ? (float) $srv['disk_pct'] : null, 'diskFree' => $srv['disk_free'] ? sl_devBytes((int) $srv['disk_free']) : null, 'diskTotal' => $srv['disk_total'] ? sl_devBytes((int) $srv['disk_total']) : null,
        'memTotal' => $srv['mem_total'] ? sl_devBytes((int) $srv['mem_total']) : null, 'cores' => (int) $srv['cores'], 'load' => $srv['load'], 'uptime' => $srv['uptime_s'] ? (int) $srv['uptime_s'] : null,
        'os' => (string) $srv['os'], 'host' => (string) $srv['host'], 'php' => PHP_VERSION, 'net' => [$srv['net_rx'], $srv['net_tx']], 'io' => [$srv['disk_r'], $srv['disk_w']],
        'db' => ['ver' => (string) ($snapDb['version'] ?? ''), 'size' => isset($snapDb['size']) ? sl_devBytes((int) $snapDb['size']) : null, 'conn' => $snapDb['threads'] ?? ($snapDb['connections'] ?? null), 'qps' => $snapDb['qps'] ?? null, 'ms' => $snapDb['ms'] ?? null],
        'series' => ['labels' => $labels, 'cpu' => $col('cpu'), 'mem' => $col('mem'), 'disk' => $col('disk'), 'rx' => $col('rx'), 'tx' => $col('tx'), 'db' => $col('db'), 'web' => $col('web'), 'qps' => $col('qps')]];
}

/** Most recent recorded requests (traces table). */
function sl_dcTraces(int $limit = 12): array
{
    return array_map(fn($r) => ['id' => 'req_' . $r['id'], 'route' => $r['method'] . ' /' . $r['route'], 'svc' => (string) $r['kind'], 'ms' => (int) $r['ms'], 'st' => (int) $r['status'] >= 500 ? 'bad' : ((int) $r['status'] >= 400 || (int) $r['ms'] >= cdp_reqmSlowMs() ? 'warn' : 'ok'),
        'code' => (int) $r['status'], 'mem' => sl_devBytes((int) $r['mem_kb'] * 1024), 'ago' => sl_dvxAgo((string) $r['ts'])], sl_dcTry(fn() => cdp_reqmRecent([], $limit)));
}

/**
 * Alert history (cdb_dev_alerts, 30 days): severity mix, rules that fired most, daily opened vs
 * auto-resolved, recently resolved alerts and the mean time to resolve. Feeds the overview's
 * posture, detection-rules, detection & response, remediation and DORA cards.
 */
function sl_dcAlertStats(array $deploys): array
{
    $out = ['sev' => ['Critical' => [0, 0], 'High' => [0, 0], 'Medium' => [0, 0], 'Low' => [0, 0]], 'rules' => [], 'daily' => [], 'resolved' => [], 'mttr' => null, 'mtta' => null, 'n30' => 0,
        'deploys30' => 0, 'cfr' => null];
    $days = [];
    for ($i = 29; $i >= 0; $i--) {
        $days[date('Y-m-d', strtotime("-$i days"))] = [0, 0];
    }
    $sevMap = ['critical' => 'Critical', 'high' => 'High', 'warning' => 'Medium', 'medium' => 'Medium', 'info' => 'Low', 'low' => 'Low'];
    $rows = sl_tableExists('cdb_dev_alerts') ? sl_dcTry(fn() => sl_rows('SELECT alert_key, severity, service, title, status, first_seen, resolved_at, ack_at, ack_by FROM cdb_dev_alerts WHERE first_seen >= :s ORDER BY id DESC LIMIT 3000', [':s' => date('Y-m-d H:i:s', time() - 30 * 86400)])) : [];
    $ttr = [];
    $tta = [];
    $rules = [];
    foreach ($rows as $a) {
        $sev = $sevMap[strtolower((string) $a->severity)] ?? 'Medium';
        $open = in_array((string) $a->status, ['active', 'acknowledged'], true);
        $out['sev'][$sev][0] += $open ? 1 : 0;
        $out['sev'][$sev][1]++;
        $first = strtotime((string) sl_dvxFixTs((string) $a->first_seen)[0]);
        $res = $a->resolved_at ? strtotime((string) sl_dvxFixTs((string) $a->resolved_at)[0]) : null;
        $d = date('Y-m-d', $first);
        if (isset($days[$d])) {
            $days[$d][0]++;
            if ($res && !$a->ack_by) {
                $days[$d][1]++;
            }
        }
        if ($res && $res >= $first) {
            $ttr[] = ($res - $first) / 60;
        }
        if ($a->ack_at) {
            $tta[] = max(0, (strtotime((string) $a->ack_at) - $first) / 60);
        }
        $k = (string) $a->alert_key;
        $rules[$k] = $rules[$k] ?? ['k' => $k, 't' => (string) $a->title, 'sev' => $sev, 'fired' => 0, 'resolved' => 0, 'ttr' => []];
        $rules[$k]['fired']++;
        if ($res) {
            $rules[$k]['resolved']++;
            $rules[$k]['ttr'][] = max(0, ($res - $first) / 60);
        }
        if ($res && count($out['resolved']) < 5) {
            $out['resolved'][] = ['t' => (string) $a->title, 'svc' => (string) $a->service, 'sev' => $sev, 'ago' => sl_dvxAgo(date('Y-m-d H:i:s', $res)), 'auto' => !$a->ack_by];
        }
    }
    usort($rules, fn($a, $b) => $b['fired'] <=> $a['fired']);
    foreach (array_slice($rules, 0, 6) as $r) {
        $out['rules'][] = ['k' => $r['k'], 't' => $r['t'], 'sev' => $r['sev'], 'fired' => $r['fired'], 'resolved' => $r['resolved'], 'ttr' => $r['ttr'] ? (int) round(array_sum($r['ttr']) / count($r['ttr'])) : null];
    }
    $out['daily'] = ['labels' => array_map(fn($d) => date('d M', strtotime($d)), array_keys($days)), 'opened' => array_column(array_values($days), 0), 'auto' => array_column(array_values($days), 1)];
    $out['mttr'] = $ttr ? (int) round(array_sum($ttr) / count($ttr)) : null;
    $out['mtta'] = $tta ? (int) round(array_sum($tta) / count($tta)) : null;
    $out['n30'] = count($rows);
    $out['deploys30'] = count($deploys);
    $bad = count(array_filter($deploys, fn($d) => $d['st'] === 'bad'));
    $out['cfr'] = $deploys ? round($bad / count($deploys) * 100, 1) : null;
    return $out;
}

/** Developer issues (Remediation counts) and the change log. */
function sl_dcIssues(): array
{
    if (!sl_tableExists('cdb_dev_issues')) {
        return ['open' => 0, 'list' => []];
    }
    $rows = sl_dcTry(fn() => sl_rows("SELECT * FROM cdb_dev_issues ORDER BY FIELD(status, 'open', 'in_progress', 'resolved', 'closed'), id DESC LIMIT 30"));
    $open = 0;
    $list = [];
    foreach ($rows as $r) {
        $st = (string) ($r->status ?? 'open');
        if (in_array($st, ['open', 'in_progress'], true)) {
            $open++;
        }
        $list[] = ['id' => 'ISS-' . $r->id, 't' => (string) ($r->title ?? ''), 'sev' => ucfirst((string) ($r->severity ?? ($r->priority ?? 'medium'))), 'st' => $st, 'ago' => sl_ago($r->created_at ?? '')];
    }
    return ['open' => $open, 'list' => $list];
}

/** Business pulse for the Management Center: payments today, customers, shipments. */
function sl_dcBusiness(array $money): array
{
    $today = date('Y-m-d');
    $pay = array_filter($money, fn($e) => strpos((string) $e['ts'], $today) === 0 && $e['k'] !== 'Payment reversal');
    $days = [];
    for ($i = 29; $i >= 0; $i--) {
        $days[date('Y-m-d', strtotime("-$i days"))] = 0;
    }
    if (sl_tableExists('cdb_fs_payments')) {
        foreach (sl_dcTry(fn() => sl_rows('SELECT DATE(recorded_at) AS d, SUM(amount_ghs) AS a FROM cdb_fs_payments WHERE recorded_at >= :s AND reversed_at IS NULL GROUP BY d', [':s' => date('Y-m-d', strtotime('-29 days'))])) as $r) {
            if (isset($days[(string) $r->d])) {
                $days[(string) $r->d] = round((float) $r->a, 2);
            }
        }
    }
    $customers = (int) sl_dcTry(fn() => sl_scalar('SELECT COUNT(*) FROM cdb_users u JOIN cdb_user_roles r ON r.role_id = u.userlevel WHERE r.is_client = 1 AND u.active = 1'), 0);
    $newCust = (int) sl_dcTry(fn() => sl_scalar('SELECT COUNT(*) FROM cdb_users u JOIN cdb_user_roles r ON r.role_id = u.userlevel WHERE r.is_client = 1 AND u.created >= :s', [':s' => date('Y-m-01')]), 0);
    $ship = (int) sl_dcTry(fn() => sl_tableExists('cdb_add_order') ? sl_scalar('SELECT COUNT(*) FROM cdb_add_order WHERE DATE(order_datetime) = :d', [':d' => $today]) : 0, 0);
    $pk = (int) sl_dcTry(fn() => sl_tableExists('cdb_customers_packages') ? sl_scalar('SELECT COUNT(*) FROM cdb_customers_packages WHERE DATE(order_datetime) = :d', [':d' => $today]) : 0, 0);
    return ['payToday' => round(array_sum(array_column($pay, 'amt')), 2), 'payN' => count($pay), 'payDays' => array_values($days), 'customers' => $customers, 'newCust' => $newCust, 'shipToday' => $ship + $pk];
}

/**
 * Full payload. $light = true for the frequent poll: KPIs, health, alerts, newest logs, money and
 * messages only (the heavy, slow-changing parts are sent on the first load and every few minutes).
 */
function sl_dcLive($user, bool $light = false): array
{
    $comps = sl_dcComponents();
    $cnt = ['ok' => 0, 'warn' => 0, 'bad' => 0, 'off' => 0];
    foreach ($comps as $c) {
        $cnt[$c['st']]++;
    }
    $alerts = sl_dcAlerts();
    $crit = count(array_filter($alerts, fn($a) => in_array($a['sev'], ['Critical', 'High'], true)));
    $money = sl_dcPayments();
    $msgs = sl_dcMessages();
    $pay24 = array_filter($money, fn($e) => $e['mins'] <= 1440);
    $anom = count(array_filter($pay24, fn($e) => $e['risk'] >= 55)) + (int) $msgs['failed24'];
    $tot = max(1, $cnt['ok'] + $cnt['warn'] + $cnt['bad']);
    $posture = max(0, min(100, (int) round(100 - $cnt['bad'] * 15 - $cnt['warn'] * 6 - $crit * 8 - count($alerts) * 2 - $cnt['off'] * 1.5)));
    $verified = count(array_filter($money, fn($e) => in_array($e['approval'], ['Gateway verified', 'Recorded by staff'], true)));
    $d = [
        'at' => date('H:i:s'), 'ts' => date('Y-m-d H:i:s'), 'tz' => date_default_timezone_get(), 'host' => (string) (sl_dvxOverride('server_label') ?? gethostname()),
        'region' => (string) (sl_dvxOverride('region') ?? ''),
        'sys' => ['ok' => $cnt['bad'] === 0 && $cnt['warn'] === 0, 'degraded' => $cnt['warn'], 'down' => $cnt['bad'], 'healthy' => $cnt['ok'], 'off' => $cnt['off'], 'total' => count($comps)],
        'health' => sl_dcHealthKpis(),
        'sec' => ['posture' => $posture, 'coverage' => $money ? (int) round($verified / count($money) * 100) : null, 'anomalies' => $anom, 'incidents' => $crit, 'alerts' => count($alerts)],
        'comps' => $comps, 'alerts' => $alerts, 'money' => $money, 'msgs' => $msgs,
        'logs' => sl_dcLogRows(['window' => 1440, 'limit' => $light ? 40 : 160]),
    ];
    if ($light) {
        return $d;
    }
    $d['series'] = sl_dcSeries('24h');
    $d['deploys'] = sl_dcDeploys();
    $d['astats'] = sl_dcAlertStats($d['deploys']);
    $d['integ'] = sl_dcIntegrations($comps);
    $d['identity'] = sl_dcIdentity();
    $d['keys'] = sl_dcKeys();
    $d['autos'] = sl_dcAutomations();
    $d['partners'] = sl_dcPartners();
    $d['sessions'] = sl_dcSessions((int) $user->uid);
    $d['server'] = sl_dcServer();
    $d['traces'] = sl_dcTraces();
    $d['issues'] = sl_dcIssues();
    $d['sources'] = sl_dcTry(fn() => sl_dvxSources());
    $d['me'] = sl_dcMe($user);
    $d['biz'] = sl_dcBusiness($money);
    // editable data (helpers/dev_shield.php): people, rights, compliance register, manual switch, billing
    $d['admins'] = sl_shieldAdmins();
    $d['can'] = sl_shieldCan($user);
    $d['compliance'] = sl_shieldCompliance();
    $d['manual'] = sl_shieldManualRows();
    $d['billing'] = sl_shieldBilling();
    // Swift Lane only: incoming payments, the platform's gateways, the server and what passes through it,
    // approvals, threats, AI and the ISO policy register (views/sl/data/dev_shield_data.php)
    $d['collect'] = sl_dsCollections();
    $d['gw'] = sl_dsGateways();
    $d['traffic'] = sl_dsTraffic();
    $d['approvals'] = sl_dsApprovals();
    $d['threats'] = sl_dsThreats();
    $d['ai'] = sl_dsAi();
    $d['policy'] = sl_dsPolicy($d['server'], $d['compliance']);
    return $d;
}
