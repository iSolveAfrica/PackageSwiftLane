<?php
/**
 * Developer console (Shield design): editable data behind dev_console.php.
 *
 *   Compliance register   cdb_shield_controls / _evidence / _issues / _meta (migrations/2026_11_29_shield_console.sql,
 *                         also created here on first use). ISO evidence links are mirrored into the team's
 *                         append-only cdb_dev_evidence (kind "control"), so the ISO 27001 evidence page sees them.
 *   Manual data           the infrastructure overrides store (helpers/dev_infra.php, cdb_dev_overrides): one
 *                         switch per figure, Auto (measured) or Manual (override). Component overrides are applied
 *                         in sl_dvxComponents(), so every developer page shows the same status.
 *   Billing & pricing     message prices = cdb_message_cost_rates (Message costs page), fixed resources =
 *                         cdb_operating_costs category "infra" (Operating costs page). Spend uses real usage.
 *
 * Access (Developer access page): everyone who may open the console sees everything read-only;
 * "shield_edit" edits the compliance register, "overrides" the manual data, "billing" the prices.
 * Writes: ajax/sl/dev_shield_ajax.php (POST, CSRF) and, for overrides, ajax/sl/dev_infra_ajax.php.
 */
if (!defined('CDP_ROOT')) {
    http_response_code(403);
    exit;
}
require_once CDP_ROOT . '/helpers/sl_view.php';
require_once CDP_ROOT . '/helpers/devops.php';
if (is_file(CDP_ROOT . '/helpers/dev_infra.php')) {
    require_once CDP_ROOT . '/helpers/dev_infra.php';
}

const SL_SHIELD_FW = ['iso', 'soc2'];
const SL_SHIELD_ISSUE_TYPES = ['nc_major' => 'Major NC', 'nc_minor' => 'Minor NC', 'ofi' => 'OFI', 'exception' => 'Exception', 'request' => 'Auditor request', 'issue' => 'Issue'];
// Policy register statuses: how far Swift Lane has put each control in place (no audit result is implied).
const SL_SHIELD_ISO_STATUS = ['conforming' => 'Implemented', 'partial' => 'Partly implemented', 'planned' => 'Planned', 'gap' => 'Not implemented', 'minor_nc' => 'Needs correction', 'ofi' => 'Improvement noted', 'not_applicable' => 'Not applicable'];
const SL_SHIELD_SOC_STATUS = ['no_exceptions' => 'No exceptions', 'exception' => 'Exception', 'in_testing' => 'In testing', 'not_tested' => 'Not yet tested'];
const SL_SHIELD_UPLOAD_EXT = ['pdf', 'png', 'jpg', 'jpeg', 'webp', 'txt', 'csv', 'xlsx', 'docx', 'zip', 'json', 'log'];

function sl_shieldTry(callable $fn, $fallback = null)
{
    try {
        return $fn();
    } catch (Throwable $e) {
        return $fallback;
    }
}

/** Create the register tables when missing (same statements as the migration). */
function sl_shieldEnsure(): bool
{
    static $ok = null;
    if ($ok !== null) {
        return $ok;
    }
    if (sl_tableExists('cdb_shield_controls') && sl_tableExists('cdb_shield_evidence') && sl_tableExists('cdb_shield_issues') && sl_tableExists('cdb_shield_meta')) {
        return $ok = true;
    }
    $sql = (string) @file_get_contents(CDP_ROOT . '/migrations/2026_11_29_shield_console.sql');
    $sql = preg_replace('/^\s*--.*$/m', '', $sql);
    foreach (array_filter(array_map('trim', explode(';', $sql))) as $stmt) {
        if (stripos($stmt, 'CREATE TABLE IF NOT EXISTS cdb_shield_') === 0) {
            sl_shieldTry(fn() => cdp_devX($stmt));
        }
    }
    return $ok = (bool) sl_shieldTry(fn() => cdp_devOne("SELECT COUNT(*) AS n FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME LIKE 'cdb_shield_%' HAVING n >= 4"), false);
}

/* ================================================================ people */

/**
 * The console's people: Henry and Samson, the two administrators of this Swift Lane system.
 * Matched by name among active administrators; any other active administrators follow so the
 * console never shows a person who is not on this system.
 */
function sl_shieldAdmins(): array
{
    static $memo = null;
    if ($memo !== null) {
        return $memo;
    }
    $rows = sl_shieldTry(fn() => sl_rows('SELECT u.id, u.username, u.fname, u.lname, u.email, r.role_name FROM cdb_users u JOIN cdb_user_roles r ON r.role_id = u.userlevel
        WHERE u.active = 1 AND (r.is_superadmin = 1 OR r.is_admin = 1) ORDER BY r.is_superadmin DESC, u.id ASC LIMIT 50'), []);
    $score = function ($u): int {
        $n = strtolower(($u->fname ?? '') . ' ' . ($u->lname ?? '') . ' ' . ($u->username ?? ''));
        if (preg_match('/henry|cobblah/', $n)) {
            return 1;
        }
        if (preg_match('/sam(p)?son/', $n)) {
            return 2;
        }
        return 9;
    };
    usort($rows, fn($a, $b) => $score($a) <=> $score($b));
    $memo = [];
    foreach ($rows as $i => $u) {
        $name = trim((string) $u->fname . ' ' . (string) $u->lname) ?: (string) $u->username;
        $s = $score($u);
        $memo[] = ['id' => (int) $u->id, 'n' => $name, 'u' => (string) $u->username, 'ini' => sl_initials($name), 'c' => ['#2f6fb0', '#2f8f6d', '#5d5294', '#a8622a'][$i % 4],
            'r' => $s === 1 ? 'CTO & ISMS Lead · Commander' : ($s === 2 ? 'Head of Dev Team' : (string) $u->role_name), 'role' => (string) $u->role_name, 'key' => $s === 1 ? 'henry' : ($s === 2 ? 'samson' : 'u' . $u->id)];
    }
    return $memo;
}

function sl_shieldAdminName(int $id): string
{
    foreach (sl_shieldAdmins() as $a) {
        if ($a['id'] === $id) {
            return $a['n'];
        }
    }
    return '';
}

/* ================================================================ access */

/** What this user may change in the console (view is the console gate itself). */
function sl_shieldCan($user): array
{
    $ok = fn(string $s) => (bool) sl_shieldTry(fn() => function_exists('sl_dvxAllowed') ? sl_dvxAllowed($user, $s) : false, false);
    return ['compliance' => $ok('shield_edit'), 'overrides' => $ok('overrides'), 'billing' => $ok('billing')];
}

/* ============================================================ compliance */

function sl_shieldCompliance(): array
{
    $out = [];
    foreach (SL_SHIELD_FW as $fw) {
        $out[$fw] = ['controls' => [], 'evidence' => [], 'issues' => [], 'meta' => []];
    }
    if (!sl_shieldEnsure()) {
        return $out;
    }
    foreach (sl_shieldTry(fn() => sl_rows('SELECT * FROM cdb_shield_controls'), []) as $r) {
        $out[$r->framework]['controls'][$r->control_id] = ['st' => (string) $r->status, 'own' => (int) $r->owner_id, 'ownName' => (string) $r->owner_name, 'notes' => (string) $r->notes,
            'review' => (string) $r->review_on, 'by' => (string) $r->updated_by_name, 'at' => sl_ago($r->updated_at)];
    }
    foreach (sl_shieldTry(fn() => sl_rows('SELECT * FROM cdb_shield_evidence WHERE deleted_at IS NULL ORDER BY id DESC LIMIT 2000'), []) as $r) {
        $out[$r->framework]['evidence'][$r->control_id][] = ['id' => (int) $r->id, 't' => (string) $r->title, 'url' => (string) $r->url, 'file' => (string) $r->file_name,
            'size' => (int) $r->file_size, 'note' => (string) $r->note, 'by' => (string) $r->added_by_name, 'at' => sl_ago($r->added_at), 'date' => sl_date($r->added_at, 'd M Y')];
    }
    foreach (sl_shieldTry(fn() => sl_rows('SELECT * FROM cdb_shield_issues ORDER BY FIELD(status, \'open\', \'in_progress\', \'closed\'), id DESC LIMIT 1000'), []) as $r) {
        $out[$r->framework]['issues'][] = ['id' => (int) $r->id, 'ref' => strtoupper($r->framework === 'iso' ? 'ISO' : 'SOC') . '-' . str_pad((string) $r->id, 3, '0', STR_PAD_LEFT),
            'ctl' => (string) $r->control_id, 'type' => (string) $r->type, 'typeLabel' => SL_SHIELD_ISSUE_TYPES[$r->type] ?? $r->type, 't' => (string) $r->title, 'detail' => (string) $r->detail,
            'cause' => (string) $r->root_cause, 'action' => (string) $r->action, 'sev' => (string) $r->severity, 'own' => (int) $r->owner_id, 'ownName' => (string) $r->owner_name,
            'due' => (string) $r->due_on, 'st' => (string) $r->status, 'by' => (string) $r->created_by_name, 'at' => sl_ago($r->created_at), 'closed' => $r->closed_at ? sl_date($r->closed_at, 'd M') : '',
            'cd' => substr((string) $r->created_at, 0, 10), 'xd' => $r->closed_at ? substr((string) $r->closed_at, 0, 10) : ''];
    }
    foreach (sl_shieldTry(fn() => sl_rows('SELECT framework, k, v FROM cdb_shield_meta ORDER BY sort, k'), []) as $r) {
        $out[$r->framework]['meta'][] = [(string) $r->k, (string) $r->v];
    }
    // the team's ISO evidence ledger (latest revision per Annex A control), shown with the Shield evidence
    if (function_exists('sl_engRecords') || is_file(CDP_ROOT . '/helpers/dev_evidence.php')) {
        require_once CDP_ROOT . '/helpers/dev_evidence.php';
        foreach (sl_shieldTry(fn() => sl_engRecords('control'), []) as $r) {
            $id = preg_replace('/^A\./', '', (string) $r->record_key);
            $out['iso']['ledger'][$id] = ['st' => (string) $r->status, 'owner' => (string) $r->owner, 'url' => (string) $r->evidence_url, 'notes' => (string) $r->notes,
                'review' => (string) $r->review_on, 'at' => sl_ago($r->recorded_at)];
        }
    }
    return $out;
}

/** Map a Shield ISO status onto the evidence ledger's status set. */
function sl_shieldLedgerStatus(string $st): string
{
    return ['conforming' => 'verified', 'partial' => 'in_progress', 'planned' => 'open', 'gap' => 'open', 'minor_nc' => 'failed', 'ofi' => 'in_progress', 'not_applicable' => 'not_applicable'][$st] ?? 'open';
}

/** Append a revision to cdb_dev_evidence for an ISO control (only with an HTTPS link, as that ledger requires). */
function sl_shieldMirrorLedger(string $controlId, string $title, string $url, array $ctl, int $uid): void
{
    if (!sl_tableExists('cdb_dev_evidence') || !preg_match('#^https://#i', $url)) {
        return;
    }
    require_once CDP_ROOT . '/helpers/dev_evidence.php';
    $key = 'A.' . $controlId;
    if (!isset(sl_engControls()[$key])) {
        return;
    }
    sl_shieldTry(fn() => cdp_devX('INSERT INTO cdb_dev_evidence (kind, record_key, title, status, severity, owner, evidence_url, notes, measurements, observed_at, review_on, actor_id, recorded_at)
        VALUES (\'control\', :k, :t, :s, \'low\', :o, :u, :n, \'{}\', :ob, :r, :a, :at)', [':k' => $key, ':t' => mb_substr($title, 0, 190), ':s' => sl_shieldLedgerStatus((string) ($ctl['st'] ?? 'planned')),
        ':o' => mb_substr((string) ($ctl['ownName'] ?? '') ?: 'ISMS owner', 0, 120), ':u' => $url, ':n' => 'Added in the Shield console: ' . mb_substr($title, 0, 300),
        ':ob' => cdp_devNow(), ':r' => ($ctl['review'] ?? '') ?: date('Y-m-d', strtotime('+1 year')), ':a' => $uid, ':at' => cdp_devNow()]));
}

/* ============================================================ manual data */

/** Extra figures for the manual switch: per-component status and uptime, console labels. */
function sl_shieldComponentKeys(): array
{
    return ['web' => 'Web application', 'api' => 'REST API v1', 'clients' => 'Browsers & apps', 'db' => 'Database', 'storage' => 'File storage', 'cron' => 'Cron worker',
        'outbox' => 'Notification outbox', 'email' => 'E-mail', 'sms' => 'SMS', 'whatsapp' => 'WhatsApp', 'payments' => 'Payment gateways', 'ai' => 'AI provider',
        'github' => 'GitHub', 'backups' => 'Database backups'];
}

/** Rows of the Manual data view: every override-able figure, its measured value and its switch state. */
function sl_shieldManualRows(): array
{
    if (!function_exists('sl_dinfCatalog')) {
        return [];
    }
    $measured = sl_shieldTry(fn() => sl_dinfMeasured(), []);
    $comps = [];
    foreach (sl_shieldTry(fn() => sl_dvxComponents(), []) as $k => $c) {
        $comps[$k] = $c;
    }
    $rows = [];
    foreach (sl_dinfCatalog() as $k => $c) {
        $meta = cdp_devOverrideMeta($k);
        $auto = $measured[$k]['text'] ?? null;
        if (preg_match('/^comp_(\w+?)_(status|uptime)$/', $k, $m)) {
            $cc = $comps[$m[1]] ?? null;
            $auto = $cc ? ($m[2] === 'status' ? (string) ($cc['measured_status'] ?? $cc['status']) : (($cc['measured_uptime'] ?? $cc['uptime']) !== null ? sl_dvxPct($cc['measured_uptime'] ?? $cc['uptime'], 2) : 'not measured')) : 'not measured';
        } elseif ($k === 'env_name') {
            $auto = (defined('CDP_DISPLAY_ERRORS') && CDP_DISPLAY_ERRORS) ? 'Development' : 'Production';
        } elseif ($k === 'server_label') {
            $auto = (string) gethostname();
        }
        $rows[] = ['k' => $k, 'label' => $c['label'], 'group' => $c['group'], 'type' => $c['type'], 'unit' => $c['unit'], 'opts' => $c['opts'] ?? [], 'hint' => $c['hint'] ?? '',
            'auto' => $auto ?? 'not measured', 'manual' => $meta ? (string) $meta['v'] : null, 'by' => $meta['by'] ?? '', 'at' => $meta ? sl_date($meta['at'], 'M j, Y H:i') : '', 'note' => $meta['note'] ?? ''];
    }
    return $rows;
}

/* ============================================================ billing */

/** Default billable resources (operating cost lines, category infra) offered when none exist yet. */
function sl_shieldResourceTemplates(): array
{
    return ['Production server', 'Backup server', 'Staging server', 'Domain & SSL', 'Off-site backup storage', 'AI provider plan', 'E-mail service plan', 'Monitoring'];
}

/**
 * Billing & pricing: per-message prices with this month's usage, fixed resources from operating costs,
 * daily spend for 30 days. Amounts are kept per currency (no conversion).
 */
function sl_shieldBilling(): array
{
    $out = ['currency' => 'USD', 'channels' => [], 'fixed' => [], 'daily' => [], 'labels' => [], 'totals' => [], 'templates' => sl_shieldResourceTemplates(), 'ready' => sl_tableExists('cdb_operating_costs')];
    if (is_file(CDP_ROOT . '/helpers/message_cost.php')) {
        require_once CDP_ROOT . '/helpers/message_cost.php';
    }
    $rates = function_exists('cdp_mcRates') ? sl_shieldTry(fn() => cdp_mcRates(), []) : [];
    $current = function_exists('cdp_mcCurrentRates') ? sl_shieldTry(fn() => cdp_mcCurrentRates($rates), []) : [];
    $settings = function_exists('cdp_mcSettings') ? sl_shieldTry(fn() => cdp_mcSettings(), []) : [];
    $cur = strtoupper((string) ($settings['currency'] ?? 'USD')) ?: 'USD';
    $out['currency'] = $cur;
    $parts = !empty($settings['sms_parts']);
    $units = $parts ? "CASE WHEN channel = 'sms' AND CHAR_LENGTH(body) > 160 THEN CEIL(CHAR_LENGTH(body) / 153) ELSE 1 END" : '1';
    $monthStart = date('Y-m-01');
    $since30 = date('Y-m-d', strtotime('-29 days'));
    $days = [];
    for ($i = 29; $i >= 0; $i--) {
        $days[date('Y-m-d', strtotime("-$i days"))] = [];
    }
    $use = [];
    if (sl_tableExists('cdb_message_log')) {
        foreach (sl_shieldTry(fn() => sl_rows("SELECT DATE(created_at) AS d, channel, COUNT(*) AS n, SUM($units) AS u FROM cdb_message_log WHERE created_at >= :s AND status <> 'failed' GROUP BY d, channel", [':s' => min($monthStart, $since30) . ' 00:00:00']), []) as $r) {
            $ch = strtolower((string) $r->channel);
            $rate = function_exists('cdp_mcRateOn') ? cdp_mcRateOn($rates[$ch] ?? [], (string) $r->d) : 0.0;
            $cost = (float) $r->u * $rate;
            if ((string) $r->d >= $monthStart) {
                $use[$ch]['n'] = ($use[$ch]['n'] ?? 0) + (int) $r->n;
                $use[$ch]['u'] = ($use[$ch]['u'] ?? 0) + (int) $r->u;
                $use[$ch]['cost'] = ($use[$ch]['cost'] ?? 0) + $cost;
            }
            if (isset($days[(string) $r->d])) {
                $days[(string) $r->d][$ch] = ($days[(string) $r->d][$ch] ?? 0) + $cost;
            }
        }
    }
    $label = ['sms' => 'SMS', 'whatsapp' => 'WhatsApp', 'email' => 'E-mail'];
    $dayOfMonth = (int) date('j');
    $daysInMonth = (int) date('t');
    foreach (function_exists('cdp_mcChannels') ? cdp_mcChannels() : ['sms', 'whatsapp', 'email'] as $ch) {
        $u = $use[$ch] ?? ['n' => 0, 'u' => 0, 'cost' => 0.0];
        $hist = array_map(fn($r) => ['rate' => (float) $r['unit_cost'], 'from' => (string) $r['effective_from']], array_reverse($rates[$ch] ?? []));
        $out['channels'][] = ['ch' => $ch, 'n' => $label[$ch] ?? ucfirst($ch), 'rate' => (float) ($current[$ch] ?? 0), 'sent' => (int) $u['n'], 'units' => (int) $u['u'], 'spend' => round((float) $u['cost'], 4),
            'proj' => $dayOfMonth ? round((float) $u['cost'] / $dayOfMonth * $daysInMonth, 2) : 0, 'cur' => $cur, 'hist' => array_slice($hist, 0, 5), 'unit' => $ch === 'sms' && $parts ? 'per SMS part' : 'per message'];
        $out['totals'][$cur] = ($out['totals'][$cur] ?? 0) + (float) $u['cost'];
    }
    if ($out['ready']) {
        if (!function_exists('sl_costMonthly')) {
            require_once CDP_ROOT . '/views/sl/data/costs.php';
        }
        foreach (sl_shieldTry(fn() => sl_rows("SELECT id, name, amount, currency, frequency, applies_from, updated_at FROM cdb_operating_costs WHERE is_active = 1 AND category = 'infra' ORDER BY amount DESC"), []) as $r) {
            $m = sl_costMonthly($r->amount, (string) $r->frequency, $r->applies_from);
            $c = strtoupper((string) $r->currency) ?: 'GHS';
            $mtd = $r->frequency === 'once' ? $m : $m / $daysInMonth * $dayOfMonth;
            $out['fixed'][] = ['id' => (int) $r->id, 'n' => (string) $r->name, 'amt' => (float) $r->amount, 'cur' => $c, 'freq' => (string) $r->frequency, 'monthly' => round($m, 2), 'mtd' => round($mtd, 2),
                'updated' => $r->updated_at ? sl_ago($r->updated_at) : ''];
            $out['totals'][$c] = ($out['totals'][$c] ?? 0) + $mtd;
            foreach ($days as $d => $v) {
                if ($r->frequency !== 'once') {
                    $days[$d]['fixed:' . $c] = ($days[$d]['fixed:' . $c] ?? 0) + $m / $daysInMonth;
                }
            }
        }
    }
    // the infrastructure override "Monthly server cost" replaces the server lines on the developer pages
    $ovr = function_exists('cdp_devOverride') ? cdp_devOverride('server_cost_month') : null;
    if ($ovr !== null) {
        $c = (string) (cdp_devOverride('server_cost_currency') ?: 'USD');
        $out['serverOverride'] = ['amt' => (float) $ovr, 'cur' => $c];
    }
    $out['labels'] = array_map(fn($d) => date('d M', strtotime($d)), array_keys($days));
    foreach (['sms', 'whatsapp', 'email'] as $ch) {
        $out['daily'][$ch] = array_map(fn($v) => round((float) ($v[$ch] ?? 0), 4), array_values($days));
    }
    $out['daily']['fixed'] = array_map(fn($v) => round(array_sum(array_filter($v, fn($k) => strpos((string) $k, 'fixed:' . $cur) === 0, ARRAY_FILTER_USE_KEY)), 2), array_values($days));
    $out['totals'] = array_map(fn($v) => round($v, 2), $out['totals']);
    return $out;
}
