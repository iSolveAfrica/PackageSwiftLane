<?php
/**
 * Data for the developer phone screens that have no web twin: the tool menu, Shield overview, voice engines,
 * release evidence, performance targets and ISO readiness (views/sl/phone/DevMore, DevShield, DevVoice, DevRelease,
 * DevPerf, IsoReady). Everything is read from what the console already keeps; what nobody recorded says so.
 * Loaded after views/sl/data/dev_observe.php and the page's own gate.
 */
require_once CDP_ROOT . '/helpers/sl_view.php';
require_once CDP_ROOT . '/helpers/secops.php';
require_once CDP_ROOT . '/helpers/devops.php';

/** The console's menu opens for anyone who may open at least one of its sections; everyone else is refused. */
function sl_phdAnyGate($user): void
{
    sl_gate('view_developer');
    foreach (array_keys(cdp_devSections()) as $s) {
        if (sl_dvxAllowed($user, $s)) {
            cdp_devRequireSection($s, false);
            return;
        }
    }
    cdp_devRequireSection('overview', false); // locked console: the way to unlock it; otherwise "no access"
    header('Location: error403.php');
    exit;
}

function sl_phdTry(callable $fn, $else = null)
{
    try {
        return $fn();
    } catch (Throwable $e) {
        error_log('[dev phone] ' . $e->getMessage());
        return $else;
    }
}

/* ------------------------------------------------------------------ menu */

/** Groups of pages this person may open, with live notes where a count exists. */
function sl_phdMoreData($user): array
{
    $dev = fn(string $s) => sl_dvxAllowed($user, $s);
    $note = [];
    if ($dev('logs') && $dev('metrics') && function_exists('cdp_reqmWindow')) {
        $w = sl_phdTry(fn() => cdp_reqmWindow(strtotime('today'), time() + 1), []);
        if (!empty($w['samples'])) $note['logs'] = (int) $w['err5'] ? sl_num($w['err5']) . ((int) $w['err5'] === 1 ? ' server error today' : ' server errors today') : 'No server errors recorded today';
    }
    if ($dev('alerts') && sl_tableExists('cdb_dev_alerts')) {
        $n = (int) sl_scalar("SELECT COUNT(*) FROM cdb_dev_alerts WHERE status = 'active'");
        $note['alerts'] = $n ? sl_num($n) . ' open' : 'None open';
    }
    if ($dev('issues') && sl_tableExists('cdb_dev_issues')) {
        $n = (int) sl_scalar("SELECT COUNT(*) FROM cdb_dev_issues WHERE status IN ('open','in_progress')");
        $note['issues'] = $n ? sl_num($n) . ' open' : 'None open';
    }
    if ($dev('integrations')) $note['integrations'] = 'Keys hidden';
    $words = ['logs' => 'errors php cron tail', 'metrics' => 'cpu memory latency speed', 'traces' => 'slow requests', 'api' => 'keys calls', 'mirror' => 'staging live copy sync',
        'postal' => 'courier tracking numbers', 'database' => 'mysql import migration backup', 'infrastructure' => 'server disk cron', 'integrations' => 'github', 'access' => 'grant people sections',
        'deployments' => 'release git rollback', 'shield' => 'security posture', 'security' => 'posture checks', 'iso' => 'annex evidence'];
    $own = [
        'Observe' => [['performance', 'Performance targets', 'dev_performance.php', 'gauge', $dev('metrics'), 'Phone targets and measured answer times', 'speed fast slow']],
        'Ship' => [['release', 'Release evidence', 'dev_release.php', 'rocket', $dev('deployments'), 'What is running and what was checked', 'build version commit app']],
        'Secure' => [['isoready', 'ISO readiness', 'iso_readiness.php', 'file', $dev('overview'), 'What auditors will ask for', 'iso 27001 certificate policy evidence audit']],
        'Settings' => [['voice', 'Voice engines', 'dev_voice.php', 'phone', $dev('overview') && $user->cdp_hasPermission('ai:manage'), 'Who speaks for the assistant', 'elevenlabs openai speech accent']],
    ];
    $groups = [];
    $seen = [];
    foreach (sl_secopsMenu($user) as [$g, $items]) {
        foreach ($items as [$key, $label, $board, $icon, , $hint]) {
            $href = $board === 'DevConsole' ? 'dev_console.php' : sl_route($board);
            if (isset($seen[$href])) continue;
            $seen[$href] = 1;
            $groups[$g][] = ['k' => $key, 't' => $board === 'DevConsole' ? 'Shield' : $label, 'href' => $href, 'icon' => preg_replace('/^i-/', '', $icon),
                's' => $board === 'DevConsole' ? 'Security posture and what to fix' : ($note[$key] ?? $hint), 'w' => trim($hint . ' ' . ($words[$key] ?? ''))];
        }
        foreach ($own[$g] ?? [] as [$key, $label, $href, $icon, $ok, $hint, $w]) {
            if ($ok) $groups[$g][] = ['k' => $key, 't' => $label, 'href' => $href, 'icon' => $icon, 's' => $hint, 'w' => $hint . ' ' . $w];
        }
        unset($own[$g]);
    }
    foreach ($own as $g => $rows) {
        foreach ($rows as [$key, $label, $href, $icon, $ok, $hint, $w]) if ($ok) $groups[$g][] = ['k' => $key, 't' => $label, 'href' => $href, 'icon' => $icon, 's' => $hint, 'w' => $hint . ' ' . $w];
    }
    return ['groups' => $groups, 'uid' => (int) $user->uid];
}

/* ---------------------------------------------------------------- Shield */

/** Security posture: the Security Centre's own checks (they need its permission) and the ISO register's totals. */
function sl_phdShieldData($user, $core): array
{
    $out = ['can' => $user->cdp_hasPermission('view_system_logs'), 'chk' => [], 'pass' => 0, 'bad' => 0, 'iso' => sl_phdIsoCounts()];
    if ($out['can']) {
        require_once CDP_ROOT . '/views/sl/data/security.php';
        $out['chk'] = array_values((array) (sl_phdTry(fn() => sl_securityData($user, $core), [])['chk'] ?? []));
        $out['pass'] = count(array_filter($out['chk'], fn($c) => $c['d'] === ''));
        $out['bad'] = count(array_filter($out['chk'], fn($c) => $c['d'] === 'e'));
        usort($out['chk'], fn($a, $b) => array_search($a['d'], ['e', 'w', '']) <=> array_search($b['d'], ['e', 'w', '']));
    }
    return $out;
}

/* ------------------------------------------------------------------- ISO */

/** The register with the Annex A list, once per request. */
function sl_phdIsoRegister(): array
{
    static $r = null;
    if ($r !== null) return $r;
    require_once CDP_ROOT . '/views/sl/data/dev_console.php';
    require_once CDP_ROOT . '/helpers/dev_shield.php';
    $c = sl_shieldCompliance();
    return $r = ['policy' => sl_dsPolicy([], $c)] + ($c['iso'] ?? []) + ['controls' => [], 'evidence' => [], 'issues' => [], 'meta' => [], 'ledger' => []];
}

/** Same sums as the Shield's own policy register: implemented (or improvement noted) out of the controls that apply. */
function sl_phdIsoCounts(): array
{
    $r = sl_phdIsoRegister();
    $today = date('Y-m-d');
    $o = ['total' => count($r['policy']['annex']), 'na' => 0, 'ready' => 0, 'assessed' => 0, 'gaps' => 0, 'high' => 0, 'ev' => 0, 'evWeek' => 0, 'overdue' => 0, 'themes' => []];
    foreach ($r['policy']['annex'] as $a) {
        $c = $r['controls'][$a['id']] ?? null;
        $th = strtok((string) $a['id'], '.');
        $t = &$o['themes'][$th];
        $t ??= ['name' => (string) $a['theme'], 'total' => 0, 'na' => 0, 'ready' => 0];
        $t['total']++;
        if ($c) {
            $o['assessed']++;
            if ($c['st'] === 'not_applicable') { $o['na']++; $t['na']++; }
            if (in_array($c['st'], ['conforming', 'ofi'], true)) { $o['ready']++; $t['ready']++; }
            if (in_array($c['st'], ['gap', 'minor_nc'], true)) $o['gaps']++;
            if ($c['review'] !== '' && $c['review'] < $today) $o['overdue']++;
        }
        unset($t);
    }
    foreach ($r['issues'] as $i) {
        if ($i['st'] === 'closed') continue;
        $o['gaps']++;
        if (in_array($i['sev'], ['high', 'critical'], true)) $o['high']++;
    }
    foreach ($r['evidence'] as $list) foreach ($list as $e) {
        $o['ev']++;
        if (strtotime($e['date']) >= strtotime('-6 days midnight')) $o['evWeek']++;
    }
    $o['applies'] = max(0, $o['total'] - $o['na']);
    $o['pct'] = $o['applies'] ? (int) floor($o['ready'] / $o['applies'] * 100) : 0;
    return $o;
}

/** [word, pill class] of a control. */
function sl_phdIsoState(?array $c): array
{
    if (!$c) return ['Not assessed', 'plain'];
    if ($c['review'] !== '' && $c['review'] < date('Y-m-d')) return ['Review overdue', 'overdue'];
    return [SL_SHIELD_ISO_STATUS[$c['st']] ?? $c['st'], ['conforming' => 'delivered', 'ofi' => 'delivered', 'partial' => 'pending', 'planned' => 'pending', 'gap' => 'overdue', 'minor_nc' => 'overdue'][$c['st']] ?? 'plain'];
}

function sl_phdIsoData($user): array
{
    $r = sl_phdIsoRegister();
    $annex = [];
    foreach ($r['policy']['annex'] as $a) $annex[(string) $a['id']] = $a;
    $want = is_string($_GET['control'] ?? null) ? preg_replace('/^A\./i', '', trim($_GET['control'])) : '';
    $rank = ['gap' => 0, 'minor_nc' => 0, 'partial' => 1, 'planned' => 2];
    $attention = [];
    foreach ($r['controls'] as $id => $c) {
        if (!isset($annex[$id])) continue;
        $late = $c['review'] !== '' && $c['review'] < date('Y-m-d');
        if ($late || isset($rank[$c['st']])) $attention[$id] = $late ? -1 : $rank[$c['st']];
    }
    asort($attention);
    $can = sl_shieldCan($user);
    return $r + ['annex' => $annex, 'counts' => sl_phdIsoCounts(), 'one' => isset($annex[$want]) ? $want : '', 'missing' => $want !== '' && !isset($annex[$want]), 'attention' => array_keys($attention),
        'can' => $can, 'admins' => sl_shieldAdmins(), 'billing' => sl_phdTry(fn() => sl_shieldBilling(), ['channels' => [], 'fixed' => [], 'totals' => [], 'currency' => '', 'ready' => false]),
        'demo' => defined('CDP_APP_MODE_DEMO') && CDP_APP_MODE_DEMO === true];
}

/* ----------------------------------------------------------------- voice */

/** Engine choice, which keys are saved (yes or no, never the key), voices and the default. */
function sl_phdVoiceData(): array
{
    require_once CDP_ROOT . '/helpers/voice_engine.php';
    $tts = (string) cdp_aiSetting('voice_tts', 'auto');
    $def = (string) cdp_aiSetting('voice_name', 'gh_man');
    $tone = (string) cdp_aiSetting('voice_tone', 'warm');
    $pre = sl_voicePresets();
    $tones = sl_voiceTones();
    return ['tts' => in_array($tts, ['auto', 'elevenlabs', 'openai', 'browser'], true) ? $tts : 'auto',
        'keys' => ['elevenlabs' => sl_voiceKey('elevenlabs') !== '', 'openai' => sl_voiceKey('openai') !== ''],
        'speaks' => sl_voiceTtsEngine(), 'listens' => sl_voiceSttEngine(), 'mode' => sl_voiceSttMode(),
        'voices' => $pre, 'voice' => isset($pre[$def]) ? $def : 'gh_man', 'tones' => $tones, 'tone' => isset($tones[$tone]) ? $tone : 'warm',
        'demo' => defined('CDP_APP_MODE_DEMO') && CDP_APP_MODE_DEMO === true];
}

/* --------------------------------------------------------------- release */

/** What is running, what was recorded and what the server can see for itself. */
function sl_phdReleaseData($user): array
{
    require_once CDP_ROOT . '/helpers/dev_console.php';
    require_once CDP_ROOT . '/helpers/dev_evidence.php';
    $root = CDP_ROOT;
    $dep = sl_phdTry(fn() => cdp_devDeployments(), ['head' => null, 'history' => [], 'pipeline' => [], 'stats' => []]);
    $native = array_values(array_filter(['app.json', 'eas.json', 'app.config.js', 'mobile/app.json', 'mobile/eas.json'], fn($f) => is_file($root . '/' . $f)));
    $apps = [];
    foreach (['customer' => 'Customer app', 'rider' => 'Rider app', 'staff' => 'Staff app'] as $k => $label) {
        $need = ["apps/$k/manifest.php", "apps/$k/sw.js", "apps/$k/offline.html", "assets/swiftlane/pwa/$k-192.png", "assets/swiftlane/pwa/$k-512.png", "assets/swiftlane/pwa/$k-maskable.png"];
        $miss = array_values(array_filter($need, fn($f) => !is_file($root . '/' . $f)));
        $apps[] = ['t' => $label, 'miss' => array_map('basename', $miss)];
    }
    $url = defined('CDP_APP_URL') ? (string) CDP_APP_URL : '';
    $rec = sl_phdTry(fn() => sl_engRecords(), []);
    $has = function (string $re, array $kinds) use ($rec) {
        foreach ($rec as $r) if (in_array($r->kind, $kinds, true) && preg_match($re, $r->record_key . ' ' . $r->title)) return $r;
        return null;
    };
    $latest = fn(string $kind) => array_values(array_filter($rec, fn($r) => $r->kind === $kind))[0] ?? null;
    $deploys = cdp_devTableExists('cdb_dev_deploy_records') ? sl_phdTry(fn() => sl_rows('SELECT * FROM cdb_dev_deploy_records ORDER BY deployed_at DESC LIMIT 5'), []) : [];
    $runs = cdp_devTableExists('cdb_dev_gh_runs') ? sl_phdTry(fn() => sl_rows('SELECT * FROM cdb_dev_gh_runs ORDER BY created_at DESC LIMIT 3'), []) : [];
    $mig = sl_tableExists('cdb_schema_migrations') ? sl_phdTry(fn() => sl_row('SELECT COUNT(*) AS n, MAX(applied_at) AS at FROM cdb_schema_migrations'), null) : null;
    return ['dep' => $dep, 'native' => $native, 'apps' => $apps, 'host' => $url !== '' ? (string) parse_url($url, PHP_URL_HOST) : '', 'https' => str_starts_with($url, 'https://') || (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https',
        'version' => sl_devVersion(), 'install' => $has('/install|upgrade/i', ['test', 'deployment']), 'rollback' => $has('/roll ?back|revert/i', ['test', 'deployment']), 'privacy' => $has('/privacy|store answers/i', ['test', 'deployment', 'control']),
        'test' => $latest('test'), 'deploys' => $deploys, 'runs' => $runs, 'mig' => $mig, 'eng' => sl_dvxAllowed($user, 'overview')];
}

/* ----------------------------------------------------------- performance */

/** Answer times this server recorded in the last 7 days. */
function sl_phdPerfData(): array
{
    require_once CDP_ROOT . '/helpers/dev_metrics.php';
    $to = time() + 1;
    $from = $to - 7 * 86400;
    return ['cov' => cdp_reqmCoverage(), 'page' => cdp_reqmWindow($from, $to, null, 'page'), 'ajax' => cdp_reqmWindow($from, $to, null, 'ajax'),
        'slow' => array_slice(array_values(array_filter(cdp_reqmRoutes($from, $to, 'slow', 40), fn($r) => $r['kind'] === 'page')), 0, 5), 'mark' => cdp_reqmSlowMs(), 'days' => cdp_reqmDaily(14)];
}

/* --------------------------------------------------------- small markup */

/** One line of a check list (.v2-chk). $cls: 'add' (in place) | 'del' (missing) | '' (open or unknown). */
function sl_phdChk(string $icon, string $cls, string $title, string $sub, string $word = ''): string
{
    return '<div class="v2-chk"><span class="v2-dm ' . h($cls) . '"><i class="ic ic-sm i-' . h($icon) . '" aria-hidden="true"></i></span><span style="min-width:0;flex:1"><b>' . h($title) . '</b><small>' . h($sub) . '</small></span>'
        . ($word !== '' ? '<span class="sl-pill ' . ($cls === 'add' ? 'delivered' : ($cls === 'del' ? 'overdue' : 'plain')) . '">' . h($word) . '</span>' : '') . '</div>';
}

/** Rows of a .mx-kv card: [[icon, label, value], …]. */
function sl_phdKv(array $rows): string
{
    $o = '<section class="mx-card mx-kv ph-kv">';
    foreach ($rows as [$icon, $k, $v]) $o .= '<div><span><i class="ic ic-sm i-' . h($icon) . '" aria-hidden="true"></i>' . h($k) . '</span><b>' . h($v) . '</b></div>';
    return $o . '</section>';
}

/** Password field of the forms that ask for it again. */
function sl_phdPw(): string
{
    return '<label class="mx-f"><small>Your password</small><input class="mx-in" type="password" name="password" autocomplete="current-password" required></label>';
}
