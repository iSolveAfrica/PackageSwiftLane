<?php
/**
 * Log Center — the "system" source: one stream of log lines built from
 *   php    the PHP error log (CDP_ERROR_LOG / ini error_log / logs/php-error.log), stack traces attached
 *   audit  audit-trail failures, denials, sign-ins, access and system changes (cdb_activity_log)
 *   login  failed sign-in attempts (cdb_login_attempts)
 *   cron   cron job runs (cdb_cron_runs)
 *   api    REST API requests (cdb_api_request_log)
 * Every line gets an error-group signature so repeats can be counted together.
 */

require_once __DIR__ . '/log_intel.php';
require_once CDP_ROOT . '/views/sl/data/system_logs.php';

/** Normalise a message into a stable group signature (numbers, ids, quoted values and paths removed). */
function li_sysSignature(string $kind, string $source, string $msg): string
{
    $m = mb_substr($msg, 0, 160);
    $m = preg_replace('/0x[0-9a-f]+|\b[0-9a-f]{12,}\b/i', '#', $m);
    $m = preg_replace('/"[^"]{0,80}"|\'[^\']{0,80}\'/', '…', $m);
    $m = preg_replace('/\d+(\.\d+)?/', '#', $m);
    $m = preg_replace('/\s+/', ' ', $m);
    return $kind . ' · ' . preg_replace('/:\d+$/', '', $source) . ' · ' . trim($m);
}

/** Parse the PHP error log into rows (newest last), stack traces folded into the line they belong to. */
function li_sysPhpRows(int $since, int $until): array
{
    $file = sl_sysLogFile();
    if ($file === '') {
        return [];
    }
    $rows = [];
    $prev = null;
    foreach (sl_sysTail($file, 8000) as $i => $ln) {
        $e = sl_sysParse($ln);
        if ($e === null) {
            if (preg_match('/^\[[^\]]{10,40}\]/', $ln)) {
                $prev = null; // a dated line the parser ignores (web server noise): not a continuation
                continue;
            }
            // Continuation lines: "Stack trace:", "#0 /path…", "thrown in …".
            if ($prev !== null && trim($ln) !== '' && count($rows)) {
                $k = count($rows) - 1;
                if (mb_strlen($rows[$k]['trace']) < 4000) {
                    $rows[$k]['trace'] .= ($rows[$k]['trace'] === '' ? '' : "\n") . str_replace(CDP_ROOT . '/', '', trim($ln));
                }
            }
            continue;
        }
        $prev = $e;
        if ($e['ts'] < $since || $e['ts'] > $until) {
            $prev = null;
            continue;
        }
        $where = '';
        $src = $e['src'];
        if (preg_match('/^(.+\.php):(\d+)$/', $src, $m)) {
            $where = $src;
            $src = preg_replace('#^.*/#', '', $m[1]);
        }
        $msg = str_replace(CDP_ROOT . '/', '', (string) $e['msg']);
        // "Uncaught …" fatals carry the place as "in path/file.php:123" at the end of the message.
        if ($where === '' && preg_match('/ in (\S+\.php)(?::| on line )(\d+)\s*$/', $msg, $fm)) {
            $where = $fm[1] . ':' . $fm[2];
            $src = preg_replace('#^.*/#', '', $fm[1]);
            $msg = trim(substr($msg, 0, -strlen($fm[0])));
        }
        $rows[] = [
            'id' => 'php:' . $i, '_ts' => $e['ts'], 'time' => date('Y-m-d H:i:s', $e['ts']),
            'level' => $e['lv'], 'kind' => $e['src'] === 'web server' ? 'web' : ($e['src'] === 'rbac' ? 'audit' : 'php'),
            'source' => $src, 'file' => $where, 'message' => $msg, 'user' => '', 'ip' => '', 'status' => null, 'duration' => null, 'job' => '', 'trace' => '',
        ];
    }
    return $rows;
}

/** Every system log line between two times. */
function li_systemRows(int $since, int $until): array
{
    $rows = li_sysPhpRows($since, $until);
    $a = date('Y-m-d H:i:s', $since);
    $b = date('Y-m-d H:i:s', $until);
    $w = [':a' => $a, ':b' => $b];
    if (sl_tableExists('cdb_activity_log')) {
        foreach (sl_rows("SELECT id, created_at, module, verb, outcome, summary, action_label, COALESCE(NULLIF(actor_name,''), actor_username, '') AS who, endpoint, ip
            FROM cdb_activity_log WHERE created_at BETWEEN :a AND :b
            AND (outcome IN ('denied','failure') OR verb IN ('login','logout','impersonate') OR module IN ('auth','system','access'))
            ORDER BY id DESC LIMIT 6000", $w) as $r) {
            $lv = $r->outcome === 'failure' ? 'err' : ($r->outcome === 'denied' || ($r->verb === 'login' && !in_array($r->outcome, ['ok', 'success'], true)) ? 'warn' : 'info');
            $ts = strtotime($r->created_at);
            $rows[] = ['id' => 'audit:' . $r->id, '_ts' => $ts, 'time' => $r->created_at, 'level' => $lv, 'kind' => 'audit',
                'source' => $r->endpoint ?: ($r->module ?: 'app'), 'file' => (string) $r->endpoint,
                'message' => trim(($r->who ? $r->who . ' · ' : '') . ($r->summary ?: ($r->action_label ?: $r->verb))), 'user' => (string) $r->who, 'ip' => (string) $r->ip,
                'status' => null, 'duration' => null, 'job' => '', 'trace' => '', 'ref' => (int) $r->id,
                'sig' => $r->outcome . ' ' . ($r->action_label ?: $r->verb)];
        }
    }
    if (sl_tableExists('cdb_login_attempts')) {
        foreach (sl_rows('SELECT id, username, ip, created_at FROM cdb_login_attempts WHERE created_at BETWEEN :a AND :b ORDER BY id DESC LIMIT 3000', $w) as $r) {
            $rows[] = ['id' => 'login:' . $r->id, '_ts' => strtotime($r->created_at), 'time' => $r->created_at, 'level' => 'warn', 'kind' => 'login',
                'source' => 'sign-in', 'file' => 'login.php', 'message' => 'Failed sign-in for ' . $r->username . ($r->ip ? ' from ' . $r->ip : ''), 'user' => (string) $r->username, 'ip' => (string) $r->ip,
                'status' => null, 'duration' => null, 'job' => '', 'trace' => '', 'sig' => 'Failed sign-in'];
        }
    }
    if (sl_tableExists('cdb_cron_runs')) {
        foreach (sl_rows('SELECT id, job, started_at, finished_at, status, duration_ms, message, host FROM cdb_cron_runs WHERE started_at BETWEEN :a AND :b ORDER BY id DESC LIMIT 5000', $w) as $r) {
            $stale = $r->status === 'running' && strtotime($r->started_at) < time() - 3600;
            $lv = $r->status === 'failed' ? 'err' : ($stale ? 'warn' : 'info');
            $rows[] = ['id' => 'cron:' . $r->id, '_ts' => strtotime($r->started_at), 'time' => $r->started_at, 'level' => $lv, 'kind' => 'cron',
                'source' => 'cron/' . $r->job, 'file' => 'cron/' . $r->job . '.php', 'job' => (string) $r->job,
                'message' => $r->job . ' ' . ($stale ? 'still running after an hour' : $r->status) . ($r->duration_ms !== null ? ' in ' . number_format($r->duration_ms) . ' ms' : '') . ($r->message ? ' — ' . $r->message : ''),
                'user' => '', 'ip' => (string) $r->host, 'status' => null, 'duration' => $r->duration_ms !== null ? (int) $r->duration_ms : null, 'trace' => '',
                'sig' => $r->job . ' ' . ($stale ? 'stale' : $r->status) . ' ' . (string) $r->message];
        }
    }
    if (sl_tableExists('cdb_api_request_log')) {
        foreach (sl_rows('SELECT id, created_at, direction, method, path, status, duration_ms, user_id, ip, error FROM cdb_api_request_log WHERE created_at BETWEEN :a AND :b ORDER BY id DESC LIMIT 6000', $w) as $r) {
            $st = (int) $r->status;
            $lv = $st >= 500 || $st === 0 ? 'err' : ($st >= 400 || (int) $r->duration_ms > 5000 ? 'warn' : 'info');
            $rows[] = ['id' => 'api:' . $r->id, '_ts' => strtotime($r->created_at), 'time' => $r->created_at, 'level' => $lv, 'kind' => 'api',
                'source' => ($r->direction === 'out' ? 'outbound ' : '') . preg_replace('#/\d+#', '/#', (string) $r->path), 'file' => (string) $r->path,
                'message' => $r->method . ' ' . $r->path . ' → ' . $st . ' (' . number_format((int) $r->duration_ms) . ' ms)' . ($r->error ? ' — ' . $r->error : ''),
                'user' => $r->user_id ? 'user #' . (int) $r->user_id : '', 'ip' => (string) $r->ip, 'status' => $st, 'duration' => (int) $r->duration_ms, 'job' => '', 'trace' => '',
                'sig' => $r->method . ' ' . ($lv === 'warn' && $st < 400 ? 'slow' : (string) $st) . ' ' . (string) $r->error];
        }
    }
    foreach ($rows as &$r) {
        $r['group'] = $r['level'] === 'info' ? '' : li_sysSignature($r['kind'], (string) $r['source'], (string) ($r['sig'] ?? $r['message']));
        unset($r['sig']);
    }
    unset($r);
    usort($rows, fn($x, $y) => $y['_ts'] <=> $x['_ts']);
    return array_slice($rows, 0, LI_MAX_MEM_ROWS);
}

/** One system line in full (stack trace included). */
function li_systemDetail(string $id, int $since, int $until): ?array
{
    foreach (li_systemRows($since, $until) as $r) {
        if ((string) $r['id'] === $id) {
            $same = 0;
            $first = $r['_ts'];
            $last = $r['_ts'];
            if ($r['group'] !== '') {
                foreach (li_systemRows($since, $until) as $x) {
                    if ($x['group'] === $r['group']) {
                        $same++;
                        $first = min($first, $x['_ts']);
                        $last = max($last, $x['_ts']);
                    }
                }
            }
            $r['occurrences'] = $same;
            $r['first_seen'] = date('Y-m-d H:i:s', $first);
            $r['last_seen'] = date('Y-m-d H:i:s', $last);
            unset($r['_ts']);
            return $r;
        }
    }
    return null;
}

/** Error groups with first/last seen and a daily sparkline. */
function li_systemGroups(int $since, int $until, int $limit = 25): array
{
    // Look back 7 extra days so "new" means new.
    $rows = li_systemRows($since - 7 * 86400, $until);
    $groups = [];
    $days = max(1, min(30, (int) ceil(($until - $since) / 86400)));
    foreach ($rows as $r) {
        if ($r['group'] === '') continue;
        $g = &$groups[$r['group']];
        if ($g === null) {
            $g = ['group' => $r['group'], 'level' => $r['level'], 'kind' => $r['kind'], 'source' => $r['source'], 'file' => $r['file'], 'sample' => $r['message'], 'id' => $r['id'], 'n' => 0, 'before' => 0, 'first' => $r['_ts'], 'last' => $r['_ts'], 'spark' => array_fill(0, $days, 0)];
        }
        if ($r['_ts'] < $since) {
            $g['before']++;
        } else {
            $g['n']++;
            $idx = (int) floor(($r['_ts'] - $since) / max(1, ($until - $since) / $days));
            $g['spark'][max(0, min($days - 1, $idx))]++;
        }
        if ($r['level'] === 'err') $g['level'] = 'err';
        $g['first'] = min($g['first'], $r['_ts']);
        $g['last'] = max($g['last'], $r['_ts']);
        unset($g);
    }
    $groups = array_values(array_filter($groups, fn($g) => $g['n'] > 0));
    usort($groups, fn($a, $b) => [$a['level'] === 'err' ? 0 : 1, -$a['n']] <=> [$b['level'] === 'err' ? 0 : 1, -$b['n']]);
    return array_map(function ($g) use ($since) {
        $g['is_new'] = $g['before'] === 0 && $g['first'] >= $since;
        $g['trend'] = $g['before'] > 0 ? round(($g['n'] - $g['before']) / $g['before'] * 100) : null;
        $g['first'] = date('Y-m-d H:i', $g['first']);
        $g['last_ago'] = sl_ago(date('Y-m-d H:i:s', $g['last']));
        $g['last'] = date('Y-m-d H:i', $g['last']);
        return $g;
    }, array_slice($groups, 0, $limit));
}

/** Cron health: each job's last run, failure count, average duration and whether it is overdue. */
function li_systemCron(int $since, int $until): array
{
    $out = [];
    if (sl_tableExists('cdb_cron_runs')) {
        foreach (sl_rows("SELECT job, COUNT(*) AS runs, SUM(status = 'failed') AS fails, ROUND(AVG(duration_ms)) AS avg_ms, MAX(duration_ms) AS max_ms, MAX(started_at) AS last
            FROM cdb_cron_runs WHERE started_at BETWEEN :a AND :b GROUP BY job ORDER BY job", [':a' => date('Y-m-d H:i:s', $since), ':b' => date('Y-m-d H:i:s', $until)]) as $r) {
            $lastRow = sl_row('SELECT status, message, started_at FROM cdb_cron_runs WHERE job = :j ORDER BY id DESC', [':j' => $r->job]);
            $gaps = sl_rows('SELECT started_at FROM cdb_cron_runs WHERE job = :j ORDER BY id DESC LIMIT 20', [':j' => $r->job]);
            $iv = [];
            for ($i = 1; $i < count($gaps); $i++) {
                $iv[] = strtotime($gaps[$i - 1]->started_at) - strtotime($gaps[$i]->started_at);
            }
            sort($iv);
            $typical = $iv ? $iv[(int) floor(count($iv) / 2)] : 0;
            $since_last = time() - strtotime((string) $r->last);
            $overdue = $typical > 0 && $since_last > max(600, $typical * 3);
            $out[] = ['job' => $r->job, 'runs' => (int) $r->runs, 'fails' => (int) $r->fails, 'avg_ms' => (int) $r->avg_ms, 'max_ms' => (int) $r->max_ms,
                'last' => $r->last, 'last_ago' => sl_ago($r->last), 'last_status' => $lastRow->status ?? '', 'last_message' => $lastRow->message ?? '',
                'every' => $typical ? li_humanSeconds($typical) : '—', 'overdue' => $overdue,
                'health' => $r->runs ? (int) round(100 - $r->fails / $r->runs * 100) : 0];
        }
    }
    // Scripts in cron/ that never recorded a run.
    $known = array_column($out, 'job');
    foreach (glob(CDP_ROOT . '/cron/*.php') ?: [] as $cf) {
        $j = basename($cf, '.php');
        if (!in_array($j, $known, true) && $j !== 'index') {
            $out[] = ['job' => $j, 'runs' => 0, 'fails' => 0, 'avg_ms' => 0, 'max_ms' => 0, 'last' => '', 'last_ago' => 'no run recorded', 'last_status' => '', 'last_message' => '', 'every' => '—', 'overdue' => false, 'health' => null];
        }
    }
    return $out;
}

function li_humanSeconds(int $s): string
{
    if ($s < 90) return $s . 's';
    if ($s < 5400) return round($s / 60) . 'm';
    if ($s < 129600) return round($s / 3600, 1) . 'h';
    return round($s / 86400, 1) . 'd';
}

function li_anomaliesSystem(int $since, int $until, callable $add): void
{
    $rows = li_systemRows($since, $until);
    $len = max(3600, $until - $since);
    // 1. New error groups.
    foreach (li_systemGroups($since, $until, 40) as $g) {
        $noisy = in_array($g['kind'], ['audit', 'login'], true);
        if ($g['is_new'] && $g['level'] === 'err' && (!$noisy || $g['n'] >= 10)) {
            $add($g['n'] >= 20 ? 'high' : 'med', 'New error: ' . mb_substr($g['sample'], 0, 80), sl_num($g['n']) . ' times since ' . $g['first'] . ' in ' . ($g['file'] ?: $g['source']), 'group:' . li_q($g['group']), $g['n']);
        } elseif ($g['trend'] !== null && $g['trend'] >= 200 && $g['n'] >= 10) {
            $add('med', 'Error getting worse: ' . mb_substr($g['sample'], 0, 70), sl_num($g['n']) . ' times, up ' . $g['trend'] . '% on the week before', 'group:' . li_q($g['group']), $g['n']);
        }
    }
    // 2. Error spike by hour vs the median hour.
    $hours = [];
    foreach ($rows as $r) {
        if ($r['level'] !== 'err') continue;
        $h = date('Y-m-d H:00', $r['_ts']);
        $hours[$h] = ($hours[$h] ?? 0) + 1;
    }
    if (count($hours) >= 3) {
        $vals = array_values($hours);
        sort($vals);
        $med = max(1, $vals[(int) floor(count($vals) / 2)]);
        arsort($hours);
        foreach (array_slice($hours, 0, 3, true) as $h => $n) {
            if ($n >= max(10, $med * 5)) {
                $add($n >= $med * 15 ? 'high' : 'med', 'Error spike at ' . $h, sl_num($n) . ' errors in one hour (typical hour: ' . $med . ')', 'level:err from:"' . $h . '" to:"' . date('Y-m-d H:i', strtotime($h) + 3599) . '" | top 10 group', $n);
            }
        }
    }
    // 3. Cron.
    foreach (li_systemCron($since, $until) as $c) {
        if ($c['fails'] > 0) {
            $add($c['last_status'] === 'failed' ? 'high' : 'med', 'Cron job failing: ' . $c['job'], $c['fails'] . ' of ' . $c['runs'] . ' runs failed' . ($c['last_message'] ? ' — last: ' . mb_substr($c['last_message'], 0, 80) : ''), 'kind:cron job:' . li_q($c['job']), $c['fails']);
        }
        if ($c['overdue']) {
            $add('high', 'Cron job overdue: ' . $c['job'], 'Usually runs every ' . $c['every'] . '; last run ' . $c['last_ago'] . '. Check the crontab / scheduler.', 'kind:cron job:' . li_q($c['job']), 0);
        }
    }
    // 4. API.
    $api = array_filter($rows, fn($r) => $r['kind'] === 'api');
    if (count($api) >= 20) {
        $e5 = count(array_filter($api, fn($r) => (int) $r['status'] >= 500 || (int) $r['status'] === 0));
        if ($e5 / count($api) >= 0.02 && $e5 >= 5) {
            $add($e5 / count($api) >= 0.1 ? 'high' : 'med', 'API server errors ' . round($e5 / count($api) * 100, 1) . '%', sl_num($e5) . ' of ' . sl_num(count($api)) . ' API calls returned 5xx', 'kind:api status>=500 | top 10 source', $e5);
        }
        $d = array_map(fn($r) => (int) $r['duration'], $api);
        sort($d);
        $p95 = $d[(int) floor(0.95 * (count($d) - 1))];
        if ($p95 >= 2000) {
            $add('med', 'Slow API (p95 ' . number_format($p95) . ' ms)', '5% of API calls took longer than ' . number_format($p95) . ' ms', 'kind:api duration>=' . $p95 . ' | top 10 source', $p95);
        }
    }
    // 5. Password guessing.
    $byIp = [];
    $byUser = [];
    foreach ($rows as $r) {
        if ($r['kind'] !== 'login') continue;
        if ($r['ip'] !== '') $byIp[$r['ip']][$r['user']] = true;
        if ($r['user'] !== '') $byUser[$r['user']] = ($byUser[$r['user']] ?? 0) + 1;
    }
    foreach ($byIp as $ip => $users) {
        $n = count(array_filter($rows, fn($r) => $r['kind'] === 'login' && $r['ip'] === $ip));
        if ($n >= 10 || count($users) >= 4) {
            $add('high', 'Password guessing from ' . $ip, sl_num($n) . ' failed sign-ins for ' . count($users) . ' account(s). Consider blocking the IP.', 'kind:login ip:' . li_q($ip), $n);
        }
    }
    foreach ($byUser as $u => $n) {
        if ($n >= 8) {
            $add('med', 'Account under attack: ' . $u, sl_num($n) . ' failed sign-ins for this username', 'kind:login user:' . li_q($u) . ' | top 10 ip', $n);
        }
    }
    // 6. PHP fatal errors.
    $fatal = array_filter($rows, fn($r) => $r['kind'] === 'php' && $r['level'] === 'err');
    if (count($fatal) >= 1) {
        $files = array_count_values(array_map(fn($r) => $r['file'] ?: $r['source'], $fatal));
        arsort($files);
        $top = array_key_first($files);
        $add(count($fatal) >= 50 ? 'high' : 'med', sl_num(count($fatal)) . ' PHP errors', 'Most in ' . $top . ' (' . $files[$top] . ')', 'kind:php level:err | top 15 file', count($fatal));
    }
    unset($len);
}
