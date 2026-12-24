<?php
/**
 * Swift Lane Shield (developer console): the views that describe this platform only.
 *
 *   sl_dsCollections()  money coming in on the platform (cdb_fs_payments, intents, gateway events)
 *   sl_dsGateways()     the platform's own payment methods (Settings > Payment methods, cdb_met_payment)
 *   sl_dsTraffic()      the application server and what passes through it (requests, payments, messages,
 *                       API calls, sign-ins, cron runs, AI calls), per channel and per hour
 *   sl_dsApprovals()    work waiting for a decision (staff approvals, leave, rider payouts, budgets)
 *   sl_dsThreats()      failed sign-ins, refused API calls, server errors
 *   sl_dsAi()           the AI assistant's set-up and usage (never the keys)
 *   sl_dsPolicy()       ISO/IEC 27001:2022 Annex A policy register: how Swift Lane meets each control,
 *                       what the system shows as evidence, and the certification status (not certified
 *                       until an administrator records a certificate)
 *
 * Read-only; each block is guarded with sl_dcTry() so a missing table returns an empty block.
 * Loaded by views/sl/data/dev_console.php (sl_dcLive()).
 */

/** 30 day labels and keys ending today. */
function sl_dsDays(int $n = 30): array
{
    $keys = [];
    for ($i = $n - 1; $i >= 0; $i--) {
        $keys[] = date('Y-m-d', strtotime("-$i days"));
    }
    return [$keys, array_map(fn($k) => date('d M', strtotime($k)), $keys)];
}

/** A payment mode as the platform names it. */
function sl_dsModeName(string $m): string
{
    $m = strtolower(trim($m));
    $map = ['cash' => 'Cash', 'cash_payment' => 'Cash', 'paystack' => 'Paystack', 'hubtel' => 'Hubtel', 'stripe' => 'Stripe', 'paypal' => 'PayPal', 'momo' => 'Mobile money',
        'bank' => 'Bank transfer', 'wire' => 'Wire transfer', 'wire transfer' => 'Wire transfer', 'transfer' => 'Bank transfer', 'cheque' => 'Cheque', 'card' => 'Card', 'online' => 'Online'];
    return $map[$m] ?? ($m === '' ? 'Not recorded' : ucwords(str_replace(['_', '-'], ' ', $m)));
}

/** Money coming in on the platform: totals, per method, per day, reversals and open checkouts. */
function sl_dsCollections(): array
{
    [$keys, $labels] = sl_dsDays(30);
    $o = ['cur' => 'GHS', 'today' => 0.0, 'nToday' => 0, 'd7' => 0.0, 'd30' => 0.0, 'n30' => 0, 'prev30' => 0.0, 'avg' => 0.0, 'rev30' => 0.0, 'revN' => 0, 'refunded30' => 0.0,
        'unchecked' => 0, 'byMode' => [], 'labels' => $labels, 'days' => array_fill(0, 30, 0.0), 'daysN' => array_fill(0, 30, 0), 'hours' => array_fill(0, 24, 0.0),
        'intents' => ['open' => 0, 'paid' => 0, 'failed' => 0, 'total' => 0], 'events7' => 0, 'ready' => sl_tableExists('cdb_fs_payments')];
    if (!$o['ready']) {
        return $o;
    }
    $since = $keys[0] . ' 00:00:00';
    $pos = array_flip($keys);
    $net = 'p.amount_ghs - COALESCE(p.refunded_ghs, 0)';
    foreach (sl_dcTry(fn() => sl_rows("SELECT DATE(p.recorded_at) AS d, SUM($net) AS a, COUNT(*) AS n FROM cdb_fs_payments p WHERE p.reversed_at IS NULL AND p.recorded_at >= :s GROUP BY DATE(p.recorded_at)", [':s' => $since])) as $r) {
        if (isset($pos[$r->d])) {
            $o['days'][$pos[$r->d]] = round((float) $r->a, 2);
            $o['daysN'][$pos[$r->d]] = (int) $r->n;
        }
    }
    $o['today'] = $o['days'][29];
    $o['nToday'] = $o['daysN'][29];
    $o['d7'] = round(array_sum(array_slice($o['days'], -7)), 2);
    $o['d30'] = round(array_sum($o['days']), 2);
    $o['n30'] = array_sum($o['daysN']);
    $o['avg'] = $o['n30'] ? round($o['d30'] / $o['n30'], 2) : 0.0;
    $o['prev30'] = (float) sl_dcTry(fn() => sl_scalar("SELECT COALESCE(SUM($net), 0) FROM cdb_fs_payments p WHERE p.reversed_at IS NULL AND p.recorded_at >= :a AND p.recorded_at < :b",
        [':a' => date('Y-m-d 00:00:00', strtotime('-60 days')), ':b' => $since]), 0);
    foreach (sl_dcTry(fn() => sl_rows("SELECT HOUR(p.recorded_at) AS h, SUM($net) AS a FROM cdb_fs_payments p WHERE p.reversed_at IS NULL AND p.recorded_at >= :s GROUP BY HOUR(p.recorded_at)", [':s' => date('Y-m-d H:i:s', time() - 7 * 86400)])) as $r) {
        $o['hours'][(int) $r->h] = round((float) $r->a, 2);
    }
    foreach (sl_dcTry(fn() => sl_rows("SELECT LOWER(COALESCE(NULLIF(p.mode, ''), 'cash')) AS m, COUNT(*) AS n, SUM($net) AS a, MAX(p.recorded_at) AS last FROM cdb_fs_payments p
            WHERE p.reversed_at IS NULL AND p.recorded_at >= :s GROUP BY m ORDER BY a DESC", [':s' => $since])) as $r) {
        $o['byMode'][] = ['k' => (string) $r->m, 'n' => sl_dsModeName((string) $r->m), 'cnt' => (int) $r->n, 'amt' => round((float) $r->a, 2), 'last' => $r->last ? sl_ago((string) $r->last) : '—'];
    }
    $rev = sl_dcTry(fn() => sl_row('SELECT COUNT(*) AS n, COALESCE(SUM(amount_ghs), 0) AS a FROM cdb_fs_payments WHERE reversed_at >= :s', [':s' => $since]), null);
    if ($rev) {
        $o['revN'] = (int) $rev->n;
        $o['rev30'] = round((float) $rev->a, 2);
    }
    $o['refunded30'] = round((float) sl_dcTry(fn() => sl_scalar('SELECT COALESCE(SUM(refunded_ghs), 0) FROM cdb_fs_payments WHERE recorded_at >= :s', [':s' => $since]), 0), 2);
    if (sl_columnExists('cdb_fs_payments', 'gateway_checked_at')) {
        $o['unchecked'] = (int) sl_dcTry(fn() => sl_scalar("SELECT COUNT(*) FROM cdb_fs_payments WHERE reversed_at IS NULL AND gateway_checked_at IS NULL AND LOWER(mode) IN ('paystack', 'hubtel', 'stripe', 'paypal', 'momo', 'online')"), 0);
    }
    if (sl_tableExists('cdb_fs_payment_intents')) {
        foreach (sl_dcTry(fn() => sl_rows('SELECT LOWER(status) AS s, COUNT(*) AS n FROM cdb_fs_payment_intents WHERE created_at >= :s GROUP BY LOWER(status)', [':s' => $since])) as $r) {
            $k = in_array($r->s, ['paid', 'success', 'completed'], true) ? 'paid' : (in_array($r->s, ['failed', 'abandoned', 'cancelled', 'expired'], true) ? 'failed' : 'open');
            $o['intents'][$k] += (int) $r->n;
            $o['intents']['total'] += (int) $r->n;
        }
    }
    if (sl_tableExists('cdb_fs_payment_events')) {
        $o['events7'] = (int) sl_dcTry(fn() => sl_scalar('SELECT COUNT(*) FROM cdb_fs_payment_events WHERE created_at >= :s', [':s' => date('Y-m-d H:i:s', time() - 7 * 86400)]), 0);
    }
    return $o;
}

/** The payment methods set up on the platform (Settings > Payment methods) and how each one is used. */
function sl_dsGateways(): array
{
    $out = [];
    if (!sl_tableExists('cdb_met_payment')) {
        return $out;
    }
    if (is_file(CDP_ROOT . '/helpers/fs_gateways.php')) {
        require_once CDP_ROOT . '/helpers/fs_gateways.php';
    }
    $keyOk = fn($v) => function_exists('cdp_fsKeyOk') ? cdp_fsKeyOk($v) : (trim((string) $v) !== '' && strcasecmp(trim((string) $v), 'NONE') !== 0);
    $since = date('Y-m-d 00:00:00', strtotime('-29 days'));
    foreach (sl_dcTry(fn() => sl_rows('SELECT id, name_pay, detail_pay, is_active, public_key, secret_key, paypal_client_id FROM cdb_met_payment ORDER BY id')) as $g) {
        $raw = strtolower(trim((string) $g->name_pay));
        $key = str_contains($raw, 'paystack') ? 'paystack' : (str_contains($raw, 'hubtel') ? 'hubtel' : (str_contains($raw, 'stripe') ? 'stripe' : (str_contains($raw, 'paypal') ? 'paypal'
            : (str_contains($raw, 'wire') || str_contains($raw, 'bank') ? 'wire' : (str_contains($raw, 'cash') ? 'cash' : preg_replace('/[^a-z]/', '', $raw))))));
        $manual = in_array($key, ['cash', 'wire'], true);
        $keys = $manual ? null : ($key === 'paypal' ? $keyOk($g->paypal_client_id) && $keyOk($g->secret_key) : ($key === 'hubtel' ? $keyOk($g->public_key) && $keyOk($g->secret_key) && $keyOk($g->paypal_client_id) : $keyOk($g->secret_key)));
        $active = (int) $g->is_active === 1;
        $checkout = in_array($key, ['paystack', 'hubtel'], true) && function_exists('cdp_fsGatewayConfigured') ? (bool) sl_dcTry(fn() => cdp_fsGatewayConfigured($key), false) : null;
        $modes = $key === 'cash' ? ['cash', 'cash_payment'] : ($key === 'wire' ? ['wire', 'bank', 'transfer', 'wire transfer'] : [$key]);
        $in = implode(',', array_map(fn($m) => "'" . str_replace("'", '', $m) . "'", $modes));
        $vol = sl_tableExists('cdb_fs_payments') ? sl_dcTry(fn() => sl_row("SELECT COUNT(*) AS n, COALESCE(SUM(amount_ghs - COALESCE(refunded_ghs, 0)), 0) AS a, MAX(recorded_at) AS last,
                SUM(reversed_at IS NOT NULL) AS rev FROM cdb_fs_payments WHERE LOWER(mode) IN ($in) AND recorded_at >= :s", [':s' => $since]), null) : null;
        $int = sl_tableExists('cdb_fs_payment_intents') && !$manual ? sl_dcTry(fn() => sl_row("SELECT COUNT(*) AS n, SUM(LOWER(status) IN ('paid', 'success', 'completed')) AS ok,
                SUM(LOWER(status) IN ('failed', 'abandoned', 'cancelled', 'expired')) AS bad, MAX(created_at) AS last FROM cdb_fs_payment_intents WHERE LOWER(mode) IN ($in) AND created_at >= :s", [':s' => $since]), null) : null;
        $ev = sl_tableExists('cdb_fs_payment_events') && !$manual ? sl_dcTry(fn() => sl_row('SELECT COUNT(*) AS n, MAX(created_at) AS last FROM cdb_fs_payment_events WHERE LOWER(source) LIKE :k AND created_at >= :s',
                [':k' => '%' . $key . '%', ':s' => $since]), null) : null;
        // what each method is on Swift Lane (the vendor's own description text is not shown)
        $desc = ['cash' => 'Cash taken at the office, recorded by staff on the financial sheet', 'wire' => 'Bank transfer, recorded by staff when the money arrives',
            'paystack' => 'Card and mobile money checkout (Ghana), used by the financial sheet and customer bills', 'hubtel' => 'Mobile money and card checkout (Ghana), used by the financial sheet and customer bills',
            'stripe' => 'International card payments: listed in Payment methods, not connected to the platform checkout', 'paypal' => 'PayPal checkout in US dollars for customers paying from the US, used by customer bills'][$key] ?? 'Payment method set up in Settings';
        $wired = $manual || in_array($key, ['paystack', 'hubtel', 'paypal'], true);
        $st = !$active ? 'off' : ($manual ? 'ok' : (!$wired ? 'warn' : ($keys ? ($int && (int) $int->n > 0 && (int) $int->bad / max(1, (int) $int->n) > 0.5 ? 'warn' : 'ok') : 'bad')));
        $out[] = ['id' => (int) $g->id, 'key' => $key, 'n' => ucwords(str_replace('_', ' ', (string) $g->name_pay)), 'kind' => $manual ? 'Recorded by staff' : 'Online checkout',
            'active' => $active, 'keys' => $keys, 'checkout' => $checkout, 'st' => $st,
            'stLabel' => !$active ? 'Switched off' : ($manual ? 'In use' : (!$wired ? 'No checkout' : ($keys ? 'Ready' : 'Keys missing'))), 'wired' => $wired,
            'cnt' => $vol ? (int) $vol->n : 0, 'amt' => $vol ? round((float) $vol->a, 2) : 0.0, 'rev' => $vol ? (int) $vol->rev : 0, 'last' => $vol && $vol->last ? sl_ago((string) $vol->last) : 'never',
            'tries' => $int ? (int) $int->n : null, 'okRate' => $int && (int) $int->n ? round((int) $int->ok / (int) $int->n * 100, 1) : null, 'failed' => $int ? (int) $int->bad : null,
            'events' => $ev ? (int) $ev->n : null, 'eventLast' => $ev && $ev->last ? sl_ago((string) $ev->last) : null,
            'detail' => $desc];
    }
    return $out;
}

/** The application server and everything that passes through it in the last 24 hours. */
function sl_dsTraffic(): array
{
    $since = date('Y-m-d H:i:s', time() - 86400);
    $o = ['areas' => [], 'hours' => array_fill(0, 24, 0), 'errHours' => array_fill(0, 24, 0), 'routes' => [], 'req' => 0, 'err5' => 0, 'avgMs' => null, 'flows' => [], 'sampled' => false];
    if (sl_tableExists('cdb_dev_requests')) {
        $area = "CASE WHEN route LIKE 'api%' THEN 'api' WHEN route LIKE 'apps/customer%' THEN 'customer' WHEN route LIKE 'apps/rider%' OR route LIKE 'driver_app%' OR route LIKE 'rider_%' THEN 'rider'
            WHEN route LIKE 'apps/staff%' THEN 'staff_app' WHEN kind = 'ajax' OR route LIKE 'ajax%' THEN 'ajax' WHEN route LIKE 'cron%' THEN 'cron' ELSE 'web' END";
        $names = ['web' => 'Website pages', 'ajax' => 'In-page actions (AJAX)', 'staff_app' => 'Staff phone app', 'customer' => 'Customer phone app', 'rider' => 'Rider app', 'api' => 'REST API (partners)', 'cron' => 'Scheduled jobs'];
        foreach (sl_dcTry(fn() => sl_rows("SELECT $area AS a, SUM(w) AS n, SUM(CASE WHEN status >= 500 THEN w ELSE 0 END) AS e, AVG(ms) AS ms FROM cdb_dev_requests WHERE ts >= :s GROUP BY a ORDER BY n DESC", [':s' => $since])) as $r) {
            $o['areas'][] = ['k' => (string) $r->a, 'n' => $names[$r->a] ?? ucfirst((string) $r->a), 'req' => (int) $r->n, 'err' => (int) $r->e, 'ms' => $r->ms !== null ? (int) round((float) $r->ms) : null];
            $o['req'] += (int) $r->n;
            $o['err5'] += (int) $r->e;
        }
        foreach (sl_dcTry(fn() => sl_rows('SELECT HOUR(ts) AS h, SUM(w) AS n, SUM(CASE WHEN status >= 500 THEN w ELSE 0 END) AS e FROM cdb_dev_requests WHERE ts >= :s GROUP BY HOUR(ts)', [':s' => $since])) as $r) {
            $o['hours'][(int) $r->h] = (int) $r->n;
            $o['errHours'][(int) $r->h] = (int) $r->e;
        }
        $o['avgMs'] = sl_dcTry(fn() => ($v = sl_scalar('SELECT AVG(ms) FROM cdb_dev_requests WHERE ts >= :s', [':s' => $since])) !== null ? (int) round((float) $v) : null, null);
        $o['routes'] = array_map(fn($r) => ['r' => (string) $r->route, 'n' => (int) $r->n, 'ms' => (int) round((float) $r->ms), 'e' => (int) $r->e],
            sl_dcTry(fn() => sl_rows('SELECT route, SUM(w) AS n, AVG(ms) AS ms, SUM(CASE WHEN status >= 500 THEN w ELSE 0 END) AS e FROM cdb_dev_requests WHERE ts >= :s GROUP BY route ORDER BY n DESC LIMIT 12', [':s' => $since])));
        $o['sampled'] = (int) sl_dcTry(fn() => sl_scalar('SELECT COUNT(*) FROM cdb_dev_requests WHERE ts >= :s AND w > 1', [':s' => $since]), 0) > 0;
    }
    $c = fn(string $t, string $where, array $b = [], string $col = 'created_at') => sl_tableExists($t) ? (int) sl_dcTry(fn() => sl_scalar("SELECT COUNT(*) FROM $t WHERE $col >= :s" . ($where ? " AND $where" : ''), [':s' => $since] + $b), 0) : null;
    // what the server exchanges with each connected system
    $o['flows'] = [
        ['k' => 'payments', 'n' => 'Payments recorded', 'v' => $c('cdb_fs_payments', '', [], 'recorded_at'), 'to' => 'db', 'ic' => 'ph-coins'],
        ['k' => 'checkouts', 'n' => 'Online checkouts started', 'v' => $c('cdb_fs_payment_intents', ''), 'to' => 'payments', 'ic' => 'ph-credit-card'],
        ['k' => 'gwevents', 'n' => 'Gateway callbacks', 'v' => $c('cdb_fs_payment_events', ''), 'to' => 'payments', 'ic' => 'ph-arrows-left-right'],
        ['k' => 'messages', 'n' => 'Messages sent', 'v' => $c('cdb_message_log', ''), 'to' => 'messaging', 'ic' => 'ph-envelope-simple'],
        ['k' => 'apiin', 'n' => 'API calls in', 'v' => $c('cdb_api_request_log', "direction = 'in'"), 'to' => 'api', 'ic' => 'ph-plugs'],
        ['k' => 'apiout', 'n' => 'API calls out', 'v' => $c('cdb_api_request_log', "direction = 'out'"), 'to' => 'external', 'ic' => 'ph-link'],
        ['k' => 'logins', 'n' => 'Sign-ins', 'v' => $c('cdb_activity_log', "verb = 'login'"), 'to' => 'web', 'ic' => 'ph-user-check'],
        ['k' => 'badlogins', 'n' => 'Failed sign-ins', 'v' => $c('cdb_login_attempts', ''), 'to' => 'web', 'ic' => 'ph-lock-key'],
        ['k' => 'cron', 'n' => 'Scheduled job runs', 'v' => $c('cdb_cron_runs', '', [], 'started_at'), 'to' => 'jobs', 'ic' => 'ph-clock-countdown'],
        ['k' => 'ai', 'n' => 'Mr. GEE calls', 'v' => $c('cdb_cs_ai_runs', ''), 'to' => 'ai', 'ic' => 'ph-sparkle'],
        ['k' => 'shipments', 'n' => 'Air shipments registered', 'v' => sl_tableExists('cdb_add_order') ? (int) sl_dcTry(fn() => sl_scalar('SELECT COUNT(*) FROM cdb_add_order WHERE is_deleted = 0 AND order_date >= :d', [':d' => date('Y-m-d', time() - 86400)]), 0) : null, 'to' => 'db', 'ic' => 'ph-cloud'],
        ['k' => 'packages', 'n' => 'Sea packages registered', 'v' => sl_tableExists('cdb_customers_packages') ? (int) sl_dcTry(fn() => sl_scalar('SELECT COUNT(*) FROM cdb_customers_packages WHERE order_date >= :d', [':d' => date('Y-m-d', time() - 86400)]), 0) : null, 'to' => 'db', 'ic' => 'ph-cube'],
    ];
    $o['cronFail'] = $c('cdb_cron_runs', "status NOT IN ('ok', 'success', 'done')", [], 'started_at');
    $o['cronJobs'] = sl_tableExists('cdb_cron_runs') ? array_map(fn($r) => ['j' => (string) $r->job, 'n' => (int) $r->n, 'last' => sl_ago((string) $r->last), 'st' => (string) $r->st],
        sl_dcTry(fn() => sl_rows('SELECT job, COUNT(*) AS n, MAX(started_at) AS last, SUBSTRING_INDEX(GROUP_CONCAT(status ORDER BY started_at DESC), \',\', 1) AS st FROM cdb_cron_runs WHERE started_at >= :s GROUP BY job ORDER BY last DESC LIMIT 12',
            [':s' => date('Y-m-d H:i:s', time() - 7 * 86400)]))) : [];
    $o['https'] = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    $o['software'] = trim((string) ($_SERVER['SERVER_SOFTWARE'] ?? '')) ?: (PHP_SAPI === 'cli-server' ? 'PHP built-in server' : PHP_SAPI);
    $o['url'] = defined('CDP_APP_URL') ? (string) CDP_APP_URL : '';
    $o['docroot'] = basename(CDP_ROOT);
    return $o;
}

/** Decisions waiting on someone: staff approvals, leave, rider payouts, budgets. */
function sl_dsApprovals(): array
{
    $items = [];
    $add = function (string $kind, string $href, string $sql) use (&$items) {
        foreach (sl_dcTry(fn() => sl_rows($sql)) as $r) {
            $items[] = ['kind' => $kind, 't' => (string) $r->t, 'who' => trim((string) ($r->who ?? '')), 'amt' => isset($r->amt) && $r->amt !== null ? (float) $r->amt : null,
                'at' => sl_ago((string) $r->at), 'ts' => (string) $r->at, 'href' => $href];
        }
    };
    $pending = "('pending', 'requested', 'submitted', 'awaiting', 'new', 'open')";
    if (sl_tableExists('cdb_staff_approvals')) {
        $add('Staff approval', 'workspace.php', "SELECT a.title AS t, TRIM(CONCAT(COALESCE(u.fname, ''), ' ', COALESCE(u.lname, ''))) AS who, a.amount AS amt, a.created_at AS at
            FROM cdb_staff_approvals a LEFT JOIN cdb_users u ON u.id = a.requested_by WHERE LOWER(a.status) IN $pending ORDER BY a.id DESC LIMIT 15");
    }
    if (sl_tableExists('cdb_hr_leave_requests')) {
        $add('Leave request', 'hrm.php?view=leave', "SELECT CONCAT(l.days, ' day(s) from ', DATE_FORMAT(l.start_date, '%d %b')) AS t, TRIM(CONCAT(COALESCE(u.fname, ''), ' ', COALESCE(u.lname, ''))) AS who, NULL AS amt, l.created_at AS at
            FROM cdb_hr_leave_requests l LEFT JOIN cdb_users u ON u.id = l.user_id WHERE LOWER(l.status) IN $pending ORDER BY l.id DESC LIMIT 15");
    }
    if (sl_tableExists('cdb_rider_payout_requests')) {
        $add('Rider payout', 'rider_settings.php', "SELECT 'Payout request' AS t, TRIM(CONCAT(COALESCE(u.fname, ''), ' ', COALESCE(u.lname, ''))) AS who, p.amount AS amt, p.created_at AS at
            FROM cdb_rider_payout_requests p LEFT JOIN cdb_users u ON u.id = p.rider_id WHERE LOWER(p.status) IN $pending ORDER BY p.id DESC LIMIT 15");
    }
    if (sl_tableExists('cm_budget') && sl_columnExists('cm_budget', 'status')) {
        $add('Budget', 'cost_management.php', "SELECT COALESCE(NULLIF(b.name, ''), CONCAT('Budget #', b.id)) AS t, '' AS who, NULL AS amt, COALESCE(b.updated_at, b.created_at) AS at
            FROM cm_budget b WHERE LOWER(b.status) IN ('pending', 'submitted', 'in_review', 'awaiting_approval') ORDER BY b.id DESC LIMIT 15");
    }
    usort($items, fn($a, $b) => strcmp($b['ts'], $a['ts']));
    $by = [];
    foreach ($items as $i) {
        $by[$i['kind']] = ($by[$i['kind']] ?? 0) + 1;
    }
    return ['n' => count($items), 'by' => $by, 'list' => array_slice($items, 0, 30)];
}

/** Failed sign-ins, refused API calls and server errors. */
function sl_dsThreats(): array
{
    $s24 = date('Y-m-d H:i:s', time() - 86400);
    $s7 = date('Y-m-d H:i:s', time() - 7 * 86400);
    $mask = fn(string $ip) => preg_replace('/\.\d+$/', '.•••', preg_replace('/:[0-9a-f]+$/i', ':••••', $ip));
    $o = ['bad24' => 0, 'bad7' => 0, 'users' => [], 'ips' => [], 'api401' => 0, 'err5' => 0, 'days' => array_fill(0, 14, 0), 'labels' => []];
    [$keys, $labels] = sl_dsDays(14);
    $o['labels'] = $labels;
    if (sl_tableExists('cdb_login_attempts')) {
        $o['bad24'] = (int) sl_dcTry(fn() => sl_scalar('SELECT COUNT(*) FROM cdb_login_attempts WHERE created_at >= :s', [':s' => $s24]), 0);
        $o['bad7'] = (int) sl_dcTry(fn() => sl_scalar('SELECT COUNT(*) FROM cdb_login_attempts WHERE created_at >= :s', [':s' => $s7]), 0);
        $o['users'] = array_map(fn($r) => ['u' => (string) $r->username, 'n' => (int) $r->n, 'last' => sl_ago((string) $r->last)],
            sl_dcTry(fn() => sl_rows('SELECT username, COUNT(*) AS n, MAX(created_at) AS last FROM cdb_login_attempts WHERE created_at >= :s GROUP BY username ORDER BY n DESC LIMIT 8', [':s' => $s7])));
        $o['ips'] = array_map(fn($r) => ['ip' => $mask((string) $r->ip), 'n' => (int) $r->n, 'users' => (int) $r->u, 'last' => sl_ago((string) $r->last)],
            sl_dcTry(fn() => sl_rows('SELECT ip, COUNT(*) AS n, COUNT(DISTINCT username) AS u, MAX(created_at) AS last FROM cdb_login_attempts WHERE created_at >= :s GROUP BY ip ORDER BY n DESC LIMIT 8', [':s' => $s7])));
        $pos = array_flip($keys);
        foreach (sl_dcTry(fn() => sl_rows('SELECT DATE(created_at) AS d, COUNT(*) AS n FROM cdb_login_attempts WHERE created_at >= :s GROUP BY DATE(created_at)', [':s' => $keys[0]])) as $r) {
            if (isset($pos[$r->d])) {
                $o['days'][$pos[$r->d]] = (int) $r->n;
            }
        }
    }
    if (sl_tableExists('cdb_api_request_log')) {
        $o['api401'] = (int) sl_dcTry(fn() => sl_scalar("SELECT COUNT(*) FROM cdb_api_request_log WHERE direction = 'in' AND status IN (401, 403) AND created_at >= :s", [':s' => $s24]), 0);
    }
    if (sl_tableExists('cdb_dev_requests')) {
        $o['err5'] = (int) sl_dcTry(fn() => sl_scalar('SELECT COALESCE(SUM(w), 0) FROM cdb_dev_requests WHERE status >= 500 AND ts >= :s', [':s' => $s24]), 0);
    }
    return $o;
}

/** The AI assistant: set-up (never the keys) and usage. */
function sl_dsAi(): array
{
    $o = ['enabled' => false, 'provider' => '', 'model' => '', 'audience' => '', 'keySet' => false, 'msgs30' => 0, 'convs30' => 0, 'runs30' => 0, 'tokens30' => 0, 'ms' => null, 'questions' => 0, 'ideas' => 0, 'byKind' => []];
    if (is_file(CDP_ROOT . '/helpers/ai_assistant.php')) {
        require_once CDP_ROOT . '/helpers/ai_assistant.php';
        $s = sl_dcTry(fn() => function_exists('cdp_aiSettings') ? cdp_aiSettings() : [], []);
        $o['enabled'] = ($s['enabled'] ?? '0') === '1';
        $o['provider'] = (string) ($s['provider'] ?? '');
        $o['model'] = (string) ($s['model'] ?? '');
        $o['audience'] = (string) ($s['audience'] ?? '');
        $o['keySet'] = trim((string) ($s['key_' . $o['provider']] ?? '')) !== '';
    }
    $s30 = date('Y-m-d H:i:s', time() - 30 * 86400);
    if (sl_tableExists('cdb_ai_messages')) {
        $o['msgs30'] = (int) sl_dcTry(fn() => sl_scalar('SELECT COUNT(*) FROM cdb_ai_messages WHERE created_at >= :s', [':s' => $s30]), 0);
    }
    if (sl_tableExists('cdb_ai_conversations')) {
        $o['convs30'] = (int) sl_dcTry(fn() => sl_scalar('SELECT COUNT(*) FROM cdb_ai_conversations WHERE created_at >= :s', [':s' => $s30]), 0);
    }
    if (sl_tableExists('cdb_cs_ai_runs')) {
        $r = sl_dcTry(fn() => sl_row('SELECT COUNT(*) AS n, COALESCE(SUM(tokens_in + tokens_out), 0) AS t, AVG(latency_ms) AS ms FROM cdb_cs_ai_runs WHERE created_at >= :s', [':s' => $s30]), null);
        if ($r) {
            $o['runs30'] = (int) $r->n;
            $o['tokens30'] = (int) $r->t;
            $o['ms'] = $r->ms !== null ? (int) round((float) $r->ms) : null;
        }
        $o['byKind'] = array_map(fn($r) => ['k' => ucfirst(str_replace('_', ' ', (string) $r->kind)), 'n' => (int) $r->n],
            sl_dcTry(fn() => sl_rows('SELECT kind, COUNT(*) AS n FROM cdb_cs_ai_runs WHERE created_at >= :s GROUP BY kind ORDER BY n DESC LIMIT 6', [':s' => $s30])));
    }
    if (sl_tableExists('cdb_ai_questions')) {
        $o['questions'] = (int) sl_dcTry(fn() => sl_scalar('SELECT COUNT(*) FROM cdb_ai_questions'), 0);
    }
    if (sl_tableExists('cdb_ai_page_ideas')) {
        $o['ideas'] = (int) sl_dcTry(fn() => sl_scalar('SELECT COUNT(*) FROM cdb_ai_page_ideas'), 0);
    }
    return $o;
}

/**
 * ISO/IEC 27001:2022 Annex A, and how Swift Lane meets each control. 'how' says where the platform does it,
 * 'pages' links the screens an auditor can open as evidence, 'sig' names a live system check (sl_dsSignals()).
 * Controls with no platform feature have an empty 'how': they are met by policy and procedure, recorded with
 * uploaded evidence.
 */
function sl_dsAnnex(): array
{
    $t = ['5' => 'Organizational', '6' => 'People', '7' => 'Physical', '8' => 'Technological'];
    $c = [
        '5.1' => ['Policies for information security', 'Security policies are kept in this register: one entry per control with owner, review date and evidence.', [], ''],
        '5.2' => ['Information security roles and responsibilities', 'Every control has a named owner; Developer access sets who runs the console and who may edit this register.', [['Developer access', 'dev_access.php']], ''],
        '5.3' => ['Segregation of duties', 'Roles and permissions separate who records payments, approves budgets and changes prices; sensitive pages are closed to customer and rider accounts.', [['Roles & permissions', 'manage_permissions.php']], ''],
        '5.4' => ['Management responsibilities', '', [], ''],
        '5.5' => ['Contact with authorities', '', [], ''],
        '5.6' => ['Contact with special interest groups', '', [], ''],
        '5.7' => ['Threat intelligence', 'Failed sign-ins, refused API calls and server errors are shown under Threats & incidents.', [], ''],
        '5.8' => ['Information security in project management', '', [], ''],
        '5.9' => ['Inventory of information and other associated assets', 'The platform architecture and Server & transactions views list the application, database, file storage, backups and every connected service.', [], ''],
        '5.10' => ['Acceptable use of information and other associated assets', '', [], ''],
        '5.11' => ['Return of assets', '', [], ''],
        '5.12' => ['Classification of information', 'Personal data is masked in the console (email a***@domain, phone ••• 123); exports are for administrators only.', [], 'exports'],
        '5.13' => ['Labelling of information', '', [], ''],
        '5.14' => ['Information transfer', 'All traffic is served over HTTPS; partner access goes through the REST API with tokens.', [['API connections', 'api_connections.php']], 'https'],
        '5.15' => ['Access control', 'Role-based permissions on every page and action; customers only see their own records.', [['Roles & permissions', 'manage_permissions.php']], ''],
        '5.16' => ['Identity management', 'Staff accounts are created by administrators; customer accounts are approved before use.', [['Staff', 'users_list.php'], ['Customers', 'customers_list.php']], ''],
        '5.17' => ['Authentication information', 'Passwords are stored hashed; one-time codes at sign-in, passkeys and password rotation are available.', [['Security center', 'security_center.php']], 'otp'],
        '5.18' => ['Access rights', 'Role grants and per-user overrides are kept with who changed them; the Identity & access view lists privileged and dormant accounts.', [['Roles & permissions', 'manage_permissions.php']], ''],
        '5.19' => ['Information security in supplier relationships', 'Payment gateways, messaging providers and freight partners are listed with their status.', [['API connections', 'api_connections.php'], ['Freight partners', 'freight_partners.php']], ''],
        '5.20' => ['Addressing information security within supplier agreements', '', [], ''],
        '5.21' => ['Managing information security in the ICT supply chain', '', [], ''],
        '5.22' => ['Monitoring, review and change management of supplier services', 'Each connected service is checked and its last result shown (Services, Payment gateways).', [['API connections', 'api_connections.php']], ''],
        '5.23' => ['Information security for use of cloud services', 'The hosting server is shown under Server & transactions (host, software, capacity).', [], ''],
        '5.24' => ['Information security incident management planning and preparation', '', [], ''],
        '5.25' => ['Assessment and decision on information security events', 'Alerts are raised by the collector and shown with severity under Threats & incidents.', [['Alerts', 'dev_alerts.php']], ''],
        '5.26' => ['Response to information security incidents', 'Issues are recorded in this register with owner, due date and action.', [['Issues', 'dev_issues.php']], ''],
        '5.27' => ['Learning from information security incidents', '', [], ''],
        '5.28' => ['Collection of evidence', 'Evidence is uploaded against each control here; the activity log keeps who did what and when.', [['Activity log', 'activity_logs.php']], 'activity'],
        '5.29' => ['Information security during disruption', '', [], ''],
        '5.30' => ['ICT readiness for business continuity', 'Database backups are taken and listed with their date and size.', [['Backups', 'backup.php']], 'backups'],
        '5.31' => ['Legal, statutory, regulatory and contractual requirements', 'Customer terms and notification consent are recorded (consent log on notification preferences).', [['Terms', 'terms.php']], ''],
        '5.32' => ['Intellectual property rights', '', [], ''],
        '5.33' => ['Protection of records', 'Payments, shipment history and the activity log are kept and cannot be edited from the screens; reversals are recorded, not deleted.', [['Activity log', 'activity_logs.php']], 'activity'],
        '5.34' => ['Privacy and protection of PII', 'Customers see only their own data; personal data is masked in the console; customers can change what messages they receive.', [], ''],
        '5.35' => ['Independent review of information security', '', [], ''],
        '5.36' => ['Compliance with policies, rules and standards for information security', 'This register records the status, owner, review date and evidence of every control.', [], ''],
        '5.37' => ['Documented operating procedures', 'Operating procedures are kept with the code (docs/) and in the help centre.', [], ''],
        '6.1' => ['Screening', '', [], ''],
        '6.2' => ['Terms and conditions of employment', 'Staff records and contracts are kept in HR & Payroll.', [['HR & Payroll', 'hrm.php']], ''],
        '6.3' => ['Information security awareness, education and training', 'Training records are kept in HR & Payroll.', [['HR & Payroll', 'hrm.php']], ''],
        '6.4' => ['Disciplinary process', 'Cases are recorded in HR & Payroll.', [['HR & Payroll', 'hrm.php']], ''],
        '6.5' => ['Responsibilities after termination or change of employment', 'Exits are recorded in HR & Payroll and the staff account is switched off.', [['HR & Payroll', 'hrm.php']], ''],
        '6.6' => ['Confidentiality or non-disclosure agreements', '', [], ''],
        '6.7' => ['Remote working', 'Staff sign in with one-time codes; idle sessions are signed out.', [], 'otp'],
        '6.8' => ['Information security event reporting', 'Staff raise issues in the developer console; customers use the help centre.', [['Issues', 'dev_issues.php']], ''],
        '7.1' => ['Physical security perimeters', '', [], ''], '7.2' => ['Physical entry', 'Office sign-in and attendance are recorded (Attendance).', [['Attendance', 'attendance.php']], ''],
        '7.3' => ['Securing offices, rooms and facilities', '', [], ''], '7.4' => ['Physical security monitoring', '', [], ''], '7.5' => ['Protecting against physical and environmental threats', '', [], ''],
        '7.6' => ['Working in secure areas', '', [], ''], '7.7' => ['Clear desk and clear screen', 'Idle staff sessions are signed out automatically.', [], ''], '7.8' => ['Equipment siting and protection', '', [], ''],
        '7.9' => ['Security of assets off-premises', '', [], ''], '7.10' => ['Storage media', '', [], ''], '7.11' => ['Supporting utilities', '', [], ''], '7.12' => ['Cabling security', '', [], ''],
        '7.13' => ['Equipment maintenance', '', [], ''], '7.14' => ['Secure disposal or re-use of equipment', '', [], ''],
        '8.1' => ['User endpoint devices', 'Trusted devices are recorded per user and can be signed out.', [['Account security', 'account_security.php']], ''],
        '8.2' => ['Privileged access rights', 'Administrator and super administrator accounts are counted and listed under Identity & access; developer sections are granted per person.', [['Developer access', 'dev_access.php']], ''],
        '8.3' => ['Information access restriction', 'Customers and riders see only their own records; staff tools refuse their accounts; finance figures need the finance permission.', [], ''],
        '8.4' => ['Access to source code', 'The code is held in a private GitHub repository; deployments are listed under Change & deploys.', [], ''],
        '8.5' => ['Secure authentication', 'One-time codes at sign-in, passkeys, sign-in throttling after repeated failures, and failed sign-ins logged.', [['Security center', 'security_center.php']], 'otp'],
        '8.6' => ['Capacity management', 'Disk, memory, database size and load are measured on the server (Server & transactions).', [], 'disk'],
        '8.7' => ['Protection against malware', 'Uploads are limited by type and size and stored outside the web folder where possible.', [], ''],
        '8.8' => ['Management of technical vulnerabilities', 'The Security center reports headers, session cookie flags and configuration findings.', [['Security center', 'security_center.php']], ''],
        '8.9' => ['Configuration management', 'Configuration changes are recorded: manual figures, module switches and settings, each with who and when.', [['Module controller', 'module_controller.php']], ''],
        '8.10' => ['Information deletion', 'Customers can ask to close their account; records are soft-deleted so the audit trail stays complete.', [], ''],
        '8.11' => ['Data masking', 'The console masks email addresses, phone numbers and references.', [], ''],
        '8.12' => ['Data leakage prevention', 'Data exports (CSV / Excel) are refused for anyone but administrators.', [], 'exports'],
        '8.13' => ['Information backup', 'Database backups are taken and listed with date and size.', [['Backups', 'backup.php']], 'backups'],
        '8.14' => ['Redundancy of information processing facilities', '', [], ''],
        '8.15' => ['Logging', 'The activity log records sign-ins and changes; request metrics, PHP errors and message logs are kept.', [['Activity log', 'activity_logs.php'], ['System logs', 'system_logs.php']], 'activity'],
        '8.16' => ['Monitoring activities', 'This console: component checks, alerts, request metrics and payment monitoring.', [['Alerts', 'dev_alerts.php']], 'cron'],
        '8.17' => ['Clock synchronization', 'All records use the server clock in one time zone.', [], 'clock'],
        '8.18' => ['Use of privileged utility programs', 'The database upload and developer tools are limited to named people on Developer access.', [['Developer access', 'dev_access.php']], ''],
        '8.19' => ['Installation of software on operational systems', 'Code reaches the server only through deployments from the repository.', [], ''],
        '8.20' => ['Networks security', 'HTTPS with HSTS, secure session cookies and security headers on every response.', [['Security center', 'security_center.php']], 'https'],
        '8.21' => ['Security of network services', 'Connected services use HTTPS with API keys held on the server only.', [['API connections', 'api_connections.php']], ''],
        '8.22' => ['Segregation of networks', '', [], ''], '8.23' => ['Web filtering', '', [], ''],
        '8.24' => ['Use of cryptography', 'HTTPS in transit, hashed passwords, signed links in messages and CSRF tokens on every form.', [], 'https'],
        '8.25' => ['Secure development life cycle', 'Changes are made in branches, reviewed and deployed from the repository.', [], ''],
        '8.26' => ['Application security requirements', '', [], ''],
        '8.27' => ['Secure system architecture and engineering principles', 'The platform architecture is shown on the Shield overview with its trust boundaries.', [], ''],
        '8.28' => ['Secure coding', 'Parameterised database queries, output escaping and CSRF checks are used across the application.', [], ''],
        '8.29' => ['Security testing in development and acceptance', 'Automated checks in scripts/ are run before release.', [], ''],
        '8.30' => ['Outsourced development', '', [], ''],
        '8.31' => ['Separation of development, test and production environments', 'The console shows which environment this server is.', [], ''],
        '8.32' => ['Change management', 'Deployments are listed with version, branch and time under Change & deploys.', [['Deployments', 'dev_deployments.php']], ''],
        '8.33' => ['Test information', '', [], ''],
        '8.34' => ['Protection of information systems during audit testing', 'Auditors get read-only access to this console.', [], ''],
    ];
    $out = [];
    foreach ($c as $id => [$title, $how, $pages, $sig]) {
        $out[] = ['id' => $id, 't' => $title, 'theme' => $t[strtok($id, '.')], 'how' => $how, 'pages' => array_map(fn($p) => ['l' => $p[0], 'href' => $p[1]], $pages), 'sig' => $sig];
    }
    return $out;
}

/** Live checks the register shows beside a control. */
function sl_dsSignals(array $server): array
{
    $sig = [];
    $otp = sl_dcTry(function () {
        if (is_file(CDP_ROOT . '/helpers/otp_settings.php')) {
            require_once CDP_ROOT . '/helpers/otp_settings.php';
        }
        return function_exists('cdp_otpEnabled') ? cdp_otpEnabled() : null;
    }, null);
    $sig['otp'] = $otp === null ? ['st' => 'off', 'l' => 'One-time codes: setting not found'] : ($otp ? ['st' => 'ok', 'l' => 'One-time codes at sign-in are on'] : ['st' => 'warn', 'l' => 'One-time codes at sign-in are off']);
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https') || (defined('CDP_APP_URL') && str_starts_with((string) CDP_APP_URL, 'https://'));
    $sig['https'] = $https ? ['st' => 'ok', 'l' => 'Served over HTTPS'] : ['st' => 'warn', 'l' => 'This request did not arrive over HTTPS'];
    $sig['exports'] = is_file(CDP_ROOT . '/helpers/export_guard.php') ? ['st' => 'ok', 'l' => 'Exports limited to administrators'] : ['st' => 'warn', 'l' => 'Export guard missing'];
    $act = sl_tableExists('cdb_activity_log') ? (int) sl_dcTry(fn() => sl_scalar('SELECT COUNT(*) FROM cdb_activity_log WHERE created_at >= :s', [':s' => date('Y-m-d H:i:s', time() - 7 * 86400)]), 0) : null;
    $sig['activity'] = $act === null ? ['st' => 'bad', 'l' => 'Activity log table missing'] : ($act > 0 ? ['st' => 'ok', 'l' => number_format($act) . ' activity log entries in 7 days'] : ['st' => 'warn', 'l' => 'No activity logged in 7 days']);
    $bk = glob(CDP_ROOT . '/backups/*.{sql,gz,zip}', GLOB_BRACE) ?: [];
    $newest = $bk ? max(array_map('filemtime', $bk)) : 0;
    $sig['backups'] = !$bk ? ['st' => 'bad', 'l' => 'No database backup found on the server'] : (time() - $newest > 7 * 86400 ? ['st' => 'warn', 'l' => 'Newest backup is ' . sl_ago(date('Y-m-d H:i:s', $newest))] : ['st' => 'ok', 'l' => count($bk) . ' backups · newest ' . sl_ago(date('Y-m-d H:i:s', $newest))]);
    $cron = sl_tableExists('cdb_cron_runs') ? sl_dcTry(fn() => sl_scalar('SELECT MAX(started_at) FROM cdb_cron_runs'), null) : null;
    $sig['cron'] = $cron ? (time() - strtotime((string) $cron) < 3 * 3600 ? ['st' => 'ok', 'l' => 'Scheduled jobs ran ' . sl_ago((string) $cron)] : ['st' => 'warn', 'l' => 'Scheduled jobs last ran ' . sl_ago((string) $cron)]) : ['st' => 'warn', 'l' => 'No scheduled job has run yet'];
    $disk = (int) ($server['disk'] ?? 0);
    $sig['disk'] = $disk ? ($disk < 85 ? ['st' => 'ok', 'l' => "Disk $disk% used"] : ['st' => 'warn', 'l' => "Disk $disk% used"]) : ['st' => 'off', 'l' => 'Disk use not measured'];
    $sig['clock'] = ['st' => 'ok', 'l' => 'Server clock ' . date('H:i') . ' · ' . date_default_timezone_get()];
    return $sig;
}

/** The ISO policy register: certification status, Annex A with Swift Lane's implementation and live checks. */
function sl_dsPolicy(array $server, array $compliance): array
{
    $meta = [];
    foreach (($compliance['iso']['meta'] ?? []) as [$k, $v]) {
        $meta[strtolower(trim((string) $k))] = (string) $v;
    }
    $certified = in_array(strtolower($meta['certified'] ?? ''), ['yes', 'true', '1', 'certified'], true) && ($meta['certificate number'] ?? $meta['certificate'] ?? '') !== '';
    return [
        'certified' => $certified,
        'status' => $certified ? 'Certified' : 'Not certified',
        'statement' => $certified
            ? 'ISO/IEC 27001:2022 certificate recorded by an administrator. Details below.'
            : 'Swift Lane is not ISO/IEC 27001 certified. The platform is run according to ISO/IEC 27001:2022 policies: this register records how each Annex A control is met, who owns it and the evidence.',
        'meta' => $meta,
        'annex' => sl_dsAnnex(),
        'signals' => sl_dsSignals($server),
    ];
}
