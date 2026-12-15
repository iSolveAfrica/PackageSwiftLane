<?php
/**
 * Log Center — the "staff" source and the Staff Productivity analytics.
 *
 * Built on the productivity engine (helpers/staff_activity.php: check-in, active and
 * idle time per staff member per day) and the audit trail (cdb_activity_log: what was
 * done, where, how often it failed, at what hour), it adds:
 *
 *   · li_staffDayRows()      one queryable row per staff member per day (the "staff" LQL source)
 *   · li_staffScorecards()   a composite productivity score per person, ranked against peers,
 *                            with the components that make it up, the change against the
 *                            previous period and plain-language flags
 *   · li_staffHeatmap()      actions by weekday × hour (team or one person)
 *   · li_staffModuleMix()    where each person spends their actions
 *   · li_staffPerson()       one person's full profile (daily series, hours, sessions, failures)
 *
 * THE SCORE (0–100) is a weighted average of percentile ranks among the staff in view:
 *   output 30%       packages created+edited and actions per active hour
 *   engagement 25%   utilisation (active ÷ time on shift) — only on days where idle is reliable
 *   quality 20%      share of actions that did not fail or get denied
 *   consistency 15%  steadiness of daily active time (1 − coefficient of variation)
 *   attendance 10%   days worked ÷ working days in the period
 * Percentiles make the score relative: it says who is ahead of their peers, not whether the
 * team as a whole is good. Small teams and short periods make it noisy — the page says so.
 * Days built from the old package history only ('history' coverage) have no reliable idle
 * figure and are left out of engagement, exactly as the productivity report does.
 */

require_once __DIR__ . '/log_intel.php';
require_once __DIR__ . '/staff_activity.php';

/** Staff ids the signed-in viewer may see (themselves and lower ranks); everyone in CLI. */
function li_staffIds(): array
{
    static $ids = null;
    if ($ids !== null) {
        return $ids;
    }
    $all = array_keys(cdp_spStaffUsers());
    $user = $GLOBALS['user'] ?? null;
    if (PHP_SAPI === 'cli' || !$user || empty($_SESSION['userid'])) {
        return $ids = $all;
    }
    $file = CDP_ROOT . '/views/sl/data/staff_activity.php';
    if (is_file($file)) {
        require_once $file;
        if (function_exists('sl_saPeople')) {
            try {
                return $ids = array_map('intval', array_keys(sl_saPeople($user)));
            } catch (Throwable $e) {
            }
        }
    }
    return $ids = $all;
}

/** Built days for the viewer's staff, cached per request. */
function li_staffDays(int $since, int $until): array
{
    static $cache = [];
    $k = date('Y-m-d', $since) . '|' . date('Y-m-d', $until);
    if (!isset($cache[$k])) {
        $ids = li_staffIds();
        $cache[$k] = $ids ? cdp_spBuildDays(date('Y-m-d', $since), date('Y-m-d', $until), $ids) : [];
    }
    return $cache[$k];
}

/** One row per staff member per day. */
function li_staffDayRows(int $since, int $until): array
{
    $staff = cdp_spStaffUsers();
    $rows = [];
    foreach (li_staffDays($since, $until) as $uid => $days) {
        $u = $staff[$uid] ?? null;
        foreach ($days as $day => $d) {
            $ts = strtotime($day . ' 00:00:00');
            $act = round($d['active_seconds'] / 60, 1);
            $rel = !empty($d['idle_reliable']);
            $rows[] = [
                'id' => $uid . ':' . $day, '_ts' => $ts, 'time' => $day, 'day' => $day,
                'user' => $u ? $u->display_name : 'User #' . $uid, 'user_id' => (int) $uid, 'role' => $u ? (string) $u->role_name : '',
                'active' => $act, 'idle' => $rel ? round($d['idle_seconds'] / 60, 1) : null, 'window' => $rel ? round($d['window_seconds'] / 60, 1) : null,
                'utilisation' => $rel ? (float) $d['utilisation'] : null,
                'events' => (int) $d['events'], 'created' => (int) $d['created_count'], 'edited' => (int) $d['edited_count'], 'deletions' => (int) $d['deletions'],
                'consolidations' => (int) $d['consolidations'], 'pickups' => (int) $d['pickups'], 'logins' => (int) $d['logins'], 'blocks' => (int) $d['blocks'],
                'per_hour' => $d['active_seconds'] > 0 ? round($d['created_count'] / ($d['active_seconds'] / 3600), 2) : 0,
                'first_in' => (string) $d['check_in_time'], 'last_out' => (string) $d['check_out_time'],
                'start_hour' => round((int) date('G', $d['check_in']) + (int) date('i', $d['check_in']) / 60, 2),
                'coverage' => (string) $d['coverage'], 'dow' => (int) date('w', $ts) + 1,
            ];
        }
    }
    usort($rows, fn($a, $b) => [$b['_ts'], $a['user']] <=> [$a['_ts'], $b['user']]);
    return $rows;
}

/** Percentile rank (0–100) of each value in a list; ties share a rank. */
function li_percentiles(array $vals): array
{
    $clean = array_filter($vals, fn($v) => $v !== null);
    $n = count($clean);
    $out = [];
    if ($n === 0) {
        return array_map(fn() => null, $vals);
    }
    $sorted = array_values($clean);
    sort($sorted);
    foreach ($vals as $k => $v) {
        if ($v === null) {
            $out[$k] = null;
            continue;
        }
        if ($n === 1) {
            $out[$k] = 50.0;
            continue;
        }
        $below = 0;
        $equal = 0;
        foreach ($sorted as $s) {
            if ($s < $v) $below++;
            elseif ($s == $v) $equal++;
        }
        $out[$k] = round(($below + 0.5 * ($equal - 1)) / ($n - 1) * 100, 1);
    }
    return $out;
}

/** Working days (Mon–Sat) between two times. */
function li_workingDays(int $since, int $until): int
{
    $n = 0;
    for ($t = strtotime(date('Y-m-d', $since)); $t <= $until && $n < 400; $t = strtotime('+1 day', $t)) {
        if ((int) date('w', $t) !== 0) $n++;
    }
    return max(1, $n);
}

/** Per-person audit-trail figures for a window: actions, failures, modules, after-hours, switches, records touched, messages sent. */
function li_staffAuditStats(int $since, int $until, array $ids): array
{
    $out = [];
    if (!$ids || !sl_tableExists('cdb_activity_log')) {
        return $out;
    }
    $in = implode(',', array_map('intval', $ids));
    $w = [':a' => date('Y-m-d H:i:s', $since), ':b' => date('Y-m-d H:i:s', $until)];
    foreach (sl_rows("SELECT user_id, COUNT(*) AS n, SUM(outcome IN ('failure','denied')) AS fails, COUNT(DISTINCT module) AS mods,
        SUM(HOUR(created_at) < 7 OR HOUR(created_at) >= 19) AS after_hours, SUM(DAYOFWEEK(created_at) IN (1,7)) AS weekend,
        COUNT(DISTINCT entity_id) AS records, SUM(verb = 'delete') AS deletes, SUM(verb = 'status') AS statuses, SUM(verb = 'payment') AS payments,
        COUNT(DISTINCT ip) AS ips
        FROM cdb_activity_log WHERE user_id IN ($in) AND verb NOT IN ('view','login','logout') AND created_at BETWEEN :a AND :b GROUP BY user_id", $w) as $r) {
        $out[(int) $r->user_id] = ['actions' => (int) $r->n, 'fails' => (int) $r->fails, 'modules' => (int) $r->mods, 'after_hours' => (int) $r->after_hours,
            'weekend' => (int) $r->weekend, 'records' => (int) $r->records, 'deletes' => (int) $r->deletes, 'statuses' => (int) $r->statuses, 'payments' => (int) $r->payments,
            'ips' => (int) $r->ips, 'switches' => 0, 'messages' => 0];
    }
    // Context switches: how often the next action is in a different module (same person, within 30 minutes).
    $last = [];
    foreach (sl_rows("SELECT user_id, created_at, module FROM cdb_activity_log WHERE user_id IN ($in) AND verb NOT IN ('view','login','logout') AND module IS NOT NULL
        AND created_at BETWEEN :a AND :b ORDER BY user_id, created_at LIMIT 60000", $w) as $r) {
        $u = (int) $r->user_id;
        $t = strtotime($r->created_at);
        if (isset($last[$u]) && $last[$u][1] !== $r->module && $t - $last[$u][0] <= 1800 && isset($out[$u])) {
            $out[$u]['switches']++;
        }
        $last[$u] = [$t, $r->module];
    }
    if (sl_tableExists('cdb_message_log')) {
        foreach (sl_rows("SELECT sent_by, COUNT(*) AS n FROM cdb_message_log WHERE sent_by IN ($in) AND created_at BETWEEN :a AND :b GROUP BY sent_by", $w) as $r) {
            if (isset($out[(int) $r->sent_by])) $out[(int) $r->sent_by]['messages'] = (int) $r->n;
        }
    }
    return $out;
}

/** Aggregate built days per person. */
function li_staffAggregate(array $days): array
{
    $out = [];
    foreach ($days as $uid => $list) {
        $a = ['days' => 0, 'active' => 0, 'rel_active' => 0, 'rel_window' => 0, 'created' => 0, 'edited' => 0, 'events' => 0, 'deletions' => 0, 'daily' => [], 'checkins' => [], 'weekend_days' => 0, 'coverage' => []];
        foreach ($list as $day => $d) {
            $a['days']++;
            $a['active'] += $d['active_seconds'];
            if (!empty($d['idle_reliable'])) {
                $a['rel_active'] += $d['active_seconds'];
                $a['rel_window'] += $d['window_seconds'];
            }
            $a['created'] += $d['created_count'];
            $a['edited'] += $d['edited_count'];
            $a['events'] += $d['events'];
            $a['deletions'] += $d['deletions'];
            $a['daily'][$day] = $d['active_seconds'] / 3600;
            $a['checkins'][] = (int) date('G', $d['check_in']) * 60 + (int) date('i', $d['check_in']);
            if (in_array((int) date('w', strtotime($day)), [0, 6], true)) $a['weekend_days']++;
            $a['coverage'][$d['coverage']] = ($a['coverage'][$d['coverage']] ?? 0) + 1;
        }
        $out[(int) $uid] = $a;
    }
    return $out;
}

function li_stdev(array $v): float
{
    $n = count($v);
    if ($n < 2) return 0.0;
    $m = array_sum($v) / $n;
    $s = 0;
    foreach ($v as $x) $s += ($x - $m) ** 2;
    return sqrt($s / ($n - 1));
}

function li_minToClock(?float $m): string
{
    if ($m === null) return '—';
    $m = (int) round($m);
    return sprintf('%02d:%02d', intdiv($m, 60), $m % 60);
}

/**
 * Scorecards for every staff member with activity in the window.
 * @return array{rows:array,team:array,weights:array,note:string}
 */
function li_staffScorecards(int $since, int $until): array
{
    $staff = cdp_spStaffUsers();
    $days = li_staffDays($since, $until);
    $agg = li_staffAggregate($days);
    $ids = array_keys($agg);
    $audit = li_staffAuditStats($since, $until, $ids);
    // Previous period of the same length, for the trend.
    $len = max(86400, $until - $since);
    $prevAgg = li_staffAggregate(li_staffDays($since - $len, $since - 1));
    $prevAudit = li_staffAuditStats($since - $len, $since - 1, $ids);
    $workDays = li_workingDays($since, $until);

    $raw = [];
    foreach ($agg as $uid => $a) {
        $au = $audit[$uid] ?? ['actions' => 0, 'fails' => 0, 'modules' => 0, 'after_hours' => 0, 'weekend' => 0, 'records' => 0, 'deletes' => 0, 'statuses' => 0, 'payments' => 0, 'ips' => 0, 'switches' => 0, 'messages' => 0];
        $hrs = $a['active'] / 3600;
        $util = $a['rel_window'] > 0 ? $a['rel_active'] / $a['rel_window'] * 100 : null;
        $daily = array_values($a['daily']);
        $mean = $daily ? array_sum($daily) / count($daily) : 0;
        $cv = $mean > 0 ? li_stdev($daily) / $mean : null;
        $actions = max($au['actions'], $a['events']);
        $raw[$uid] = [
            'hours' => $hrs,
            'output' => $hrs > 0.25 ? (($a['created'] + $a['edited']) * 2 + $actions) / $hrs : null,
            'util' => $util,
            'quality' => $actions > 0 ? 1 - $au['fails'] / $actions : null,
            'consistency' => count($daily) >= 2 && $cv !== null ? max(0, 1 - $cv) : null,
            'attendance' => min(1, $a['days'] / $workDays),
            'actions' => $actions, 'au' => $au, 'a' => $a, 'cv' => $cv, 'mean' => $mean,
        ];
    }
    $pct = [];
    foreach (['output', 'util', 'quality', 'consistency', 'attendance'] as $k) {
        $pct[$k] = li_percentiles(array_map(fn($r) => $r[$k], $raw));
    }
    $weights = ['output' => 30, 'util' => 25, 'quality' => 20, 'consistency' => 15, 'attendance' => 10];
    $rows = [];
    foreach ($raw as $uid => $r) {
        $sum = 0;
        $wt = 0;
        $comp = [];
        foreach ($weights as $k => $w) {
            $p = $pct[$k][$uid];
            $comp[$k] = $p;
            if ($p !== null) {
                $sum += $p * $w;
                $wt += $w;
            }
        }
        $score = $wt ? round($sum / $wt) : null;
        $a = $r['a'];
        $au = $r['au'];
        $pa = $prevAgg[$uid] ?? null;
        $prevHours = $pa ? $pa['active'] / 3600 : 0;
        $prevOut = $pa ? $pa['created'] + $pa['edited'] : 0;
        $prevActions = $prevAudit[$uid]['actions'] ?? 0;
        $checkAvg = $a['checkins'] ? array_sum($a['checkins']) / count($a['checkins']) : null;
        $checkSd = count($a['checkins']) >= 2 ? li_stdev($a['checkins']) : 0;
        $u = $staff[$uid] ?? null;
        $flags = [];
        if ($r['util'] !== null && $r['util'] < 50 && $a['rel_window'] > 4 * 3600) $flags[] = ['warn', 'Low utilisation (' . round($r['util']) . '%)'];
        if ($r['actions'] >= 20 && $au['fails'] / max(1, $r['actions']) >= 0.05) $flags[] = ['warn', round($au['fails'] / max(1, $r['actions']) * 100) . '% of actions failed or were denied'];
        if ($au['deletes'] >= 10) $flags[] = ['warn', $au['deletes'] . ' deletions'];
        if ($r['actions'] >= 20 && $au['after_hours'] / max(1, $r['actions']) >= 0.2) $flags[] = ['info', round($au['after_hours'] / max(1, $r['actions']) * 100) . '% of work outside 07:00–19:00'];
        if ($a['weekend_days'] >= 2) $flags[] = ['info', 'Worked ' . $a['weekend_days'] . ' weekend days'];
        if ($prevHours >= 4 && $r['hours'] < $prevHours * 0.6) $flags[] = ['warn', 'Active time down ' . round((1 - $r['hours'] / $prevHours) * 100) . '% on the previous period'];
        if ($prevOut >= 10 && ($a['created'] + $a['edited']) < $prevOut * 0.6) $flags[] = ['warn', 'Package output down ' . round((1 - ($a['created'] + $a['edited']) / $prevOut) * 100) . '%'];
        if ($checkSd >= 75 && count($a['checkins']) >= 3) $flags[] = ['info', 'Irregular start times (±' . round($checkSd) . ' min)'];
        if ($score !== null && $score >= 80) $flags[] = ['good', 'Top performer this period'];
        $rows[] = [
            'user_id' => $uid, 'name' => $u ? $u->display_name : 'User #' . $uid, 'ini' => sl_initials($u ? $u->display_name : '?'), 'role' => $u ? (string) $u->role_name : '',
            'score' => $score, 'grade' => $score === null ? '—' : ($score >= 80 ? 'A' : ($score >= 65 ? 'B' : ($score >= 45 ? 'C' : ($score >= 30 ? 'D' : 'E')))),
            'components' => $comp,
            'days' => $a['days'], 'hours' => round($r['hours'], 1), 'avg_day' => round($r['mean'], 1),
            'util' => $r['util'] !== null ? round($r['util'], 1) : null,
            'created' => $a['created'], 'edited' => $a['edited'], 'actions' => $r['actions'],
            'per_hour' => $r['hours'] > 0 ? round(($a['created']) / $r['hours'], 1) : 0,
            'actions_hour' => $r['hours'] > 0 ? round($r['actions'] / $r['hours'], 1) : 0,
            'fail_rate' => $r['actions'] ? round($au['fails'] / $r['actions'] * 100, 1) : 0,
            'fails' => $au['fails'], 'deletes' => $au['deletes'], 'modules' => $au['modules'], 'records' => $au['records'], 'messages' => $au['messages'],
            'payments' => $au['payments'], 'statuses' => $au['statuses'], 'switches' => $au['switches'], 'ips' => $au['ips'],
            'after_hours_pct' => $r['actions'] ? round($au['after_hours'] / $r['actions'] * 100) : 0,
            'weekend_days' => $a['weekend_days'],
            'checkin_avg' => li_minToClock($checkAvg), 'checkin_sd' => (int) round($checkSd),
            'consistency' => $r['consistency'] !== null ? round($r['consistency'] * 100) : null,
            'trend_hours' => $prevHours > 0 ? round(($r['hours'] - $prevHours) / $prevHours * 100) : null,
            'trend_output' => $prevOut > 0 ? round((($a['created'] + $a['edited']) - $prevOut) / $prevOut * 100) : null,
            'trend_actions' => $prevActions > 0 ? round(($r['actions'] - $prevActions) / $prevActions * 100) : null,
            'coverage' => $a['coverage'],
            'flags' => $flags,
        ];
    }
    // Context switching is only worth a flag when it stands out against the team.
    $ratios = array_map(fn($r) => $r['actions'] >= 30 ? $r['switches'] / $r['actions'] : null, $rows);
    $vals = array_values(array_filter($ratios, fn($v) => $v !== null));
    sort($vals);
    $med = $vals ? $vals[(int) floor(count($vals) / 2)] : 0;
    foreach ($rows as $i => &$r) {
        if ($ratios[$i] !== null && count($vals) >= 3 && $ratios[$i] >= max(0.3, $med * 1.4)) {
            $r['flags'][] = ['info', 'Switches between areas ' . round($ratios[$i] / max(0.01, $med), 1) . '× more than the team'];
        }
    }
    unset($r);
    usort($rows, fn($x, $y) => ($y['score'] ?? -1) <=> ($x['score'] ?? -1));
    foreach ($rows as $i => &$r) {
        $r['rank'] = $i + 1;
    }
    unset($r);
    $team = [
        'people' => count($rows),
        'hours' => round(array_sum(array_column($rows, 'hours')), 1),
        'created' => array_sum(array_column($rows, 'created')),
        'edited' => array_sum(array_column($rows, 'edited')),
        'actions' => array_sum(array_column($rows, 'actions')),
        'avg_score' => $rows ? round(array_sum(array_map(fn($r) => (float) $r['score'], $rows)) / count($rows)) : 0,
        'util' => (function () use ($agg) {
            $a = 0; $w = 0;
            foreach ($agg as $x) { $a += $x['rel_active']; $w += $x['rel_window']; }
            return $w > 0 ? round($a / $w * 100, 1) : null;
        })(),
        'flags' => array_sum(array_map(fn($r) => count(array_filter($r['flags'], fn($f) => $f[0] === 'warn')), $rows)),
        'work_days' => $workDays,
    ];
    $note = count($rows) < 4 ? 'Scores are percentile ranks among ' . count($rows) . ' people — with so few, small differences move the score a lot.' : '';
    return ['rows' => $rows, 'team' => $team, 'weights' => $weights, 'note' => $note];
}

/** Actions by weekday (Mon..Sun) × hour, team or one person. */
function li_staffHeatmap(int $since, int $until, int $uid = 0): array
{
    $grid = array_fill(0, 7, array_fill(0, 24, 0));
    if (!sl_tableExists('cdb_activity_log')) {
        return ['grid' => $grid, 'max' => 0];
    }
    $ids = $uid ? [$uid] : li_staffIds();
    if (!$ids) {
        return ['grid' => $grid, 'max' => 0];
    }
    $in = implode(',', array_map('intval', $ids));
    foreach (sl_rows("SELECT WEEKDAY(created_at) AS d, HOUR(created_at) AS h, COUNT(*) AS n FROM cdb_activity_log
        WHERE user_id IN ($in) AND verb NOT IN ('view') AND created_at BETWEEN :a AND :b GROUP BY d, h", [':a' => date('Y-m-d H:i:s', $since), ':b' => date('Y-m-d H:i:s', $until)]) as $r) {
        $grid[(int) $r->d][(int) $r->h] = (int) $r->n;
    }
    $max = 0;
    foreach ($grid as $row) $max = max($max, max($row));
    return ['grid' => $grid, 'max' => $max];
}

/** Each person's actions by module (top modules overall as columns). */
function li_staffModuleMix(int $since, int $until): array
{
    $ids = li_staffIds();
    if (!$ids || !sl_tableExists('cdb_activity_log')) {
        return ['modules' => [], 'rows' => []];
    }
    $in = implode(',', array_map('intval', $ids));
    $rows = sl_rows("SELECT user_id, MAX(COALESCE(NULLIF(actor_name,''), actor_username)) AS who, module, COUNT(*) AS n FROM cdb_activity_log
        WHERE user_id IN ($in) AND verb NOT IN ('view','login','logout') AND module IS NOT NULL AND created_at BETWEEN :a AND :b GROUP BY user_id, module", [':a' => date('Y-m-d H:i:s', $since), ':b' => date('Y-m-d H:i:s', $until)]);
    $tot = [];
    $people = [];
    foreach ($rows as $r) {
        $tot[$r->module] = ($tot[$r->module] ?? 0) + (int) $r->n;
        $people[(int) $r->user_id]['name'] = $r->who;
        $people[(int) $r->user_id]['mods'][$r->module] = (int) $r->n;
    }
    arsort($tot);
    $mods = array_slice(array_keys($tot), 0, 7);
    $out = [];
    foreach ($people as $uid => $p) {
        $sum = array_sum($p['mods']);
        $parts = [];
        $other = $sum;
        foreach ($mods as $m) {
            $v = $p['mods'][$m] ?? 0;
            $other -= $v;
            $parts[] = ['m' => $m, 'n' => $v, 'pct' => $sum ? round($v / $sum * 100, 1) : 0];
        }
        if ($other > 0) $parts[] = ['m' => 'other', 'n' => $other, 'pct' => round($other / $sum * 100, 1)];
        $out[] = ['user_id' => $uid, 'name' => $p['name'], 'total' => $sum, 'parts' => $parts];
    }
    usort($out, fn($a, $b) => $b['total'] <=> $a['total']);
    return ['modules' => array_map(fn($m) => ['key' => $m, 'label' => cdp_activityModuleLabel($m)], $mods), 'rows' => array_slice($out, 0, 40)];
}

/** One person's profile for the drill-down drawer. */
function li_staffPerson(int $uid, int $since, int $until): array
{
    if (!in_array($uid, li_staffIds(), true)) {
        return ['ok' => false, 'error' => 'You cannot view this person.'];
    }
    $staff = cdp_spStaffUsers();
    $u = $staff[$uid] ?? null;
    $days = li_staffDays($since, $until)[$uid] ?? [];
    $daily = [];
    foreach (li_bucketRange($since, $until, 86400) as $b) {
        $day = substr($b, 0, 10);
        $d = $days[$day] ?? null;
        $daily[] = ['day' => $day, 'active' => $d ? round($d['active_seconds'] / 3600, 2) : 0, 'idle' => $d && !empty($d['idle_reliable']) ? round($d['idle_seconds'] / 3600, 2) : 0,
            'created' => $d ? (int) $d['created_count'] : 0, 'edited' => $d ? (int) $d['edited_count'] : 0, 'in' => $d ? $d['check_in_time'] : '', 'out' => $d ? $d['check_out_time'] : '', 'coverage' => $d ? $d['coverage'] : ''];
    }
    $hours = array_fill(0, 24, 0);
    foreach ($days as $d) {
        foreach ($d['hour_seconds'] as $h => $s) $hours[$h] += round($s / 60);
    }
    $card = null;
    foreach (li_staffScorecards($since, $until)['rows'] as $r) {
        if ($r['user_id'] === $uid) {
            $card = $r;
            break;
        }
    }
    $w = [':u' => $uid, ':a' => date('Y-m-d H:i:s', $since), ':b' => date('Y-m-d H:i:s', $until)];
    $topActions = [];
    $failures = [];
    if (sl_tableExists('cdb_activity_log')) {
        foreach (sl_rows("SELECT COALESCE(NULLIF(action_label,''), verb) AS a, module, COUNT(*) AS n FROM cdb_activity_log WHERE user_id = :u AND verb NOT IN ('view') AND created_at BETWEEN :a AND :b GROUP BY a, module ORDER BY n DESC LIMIT 12", $w) as $r) {
            $topActions[] = ['action' => $r->a, 'module' => cdp_activityModuleLabel($r->module), 'n' => (int) $r->n];
        }
        foreach (sl_rows("SELECT id, created_at, action_label, summary, outcome, endpoint FROM cdb_activity_log WHERE user_id = :u AND outcome IN ('failure','denied') AND created_at BETWEEN :a AND :b ORDER BY id DESC LIMIT 10", $w) as $r) {
            $failures[] = ['id' => (int) $r->id, 'time' => $r->created_at, 'what' => $r->action_label ?: $r->summary, 'outcome' => $r->outcome, 'page' => $r->endpoint];
        }
    }
    $sessions = li_run('activity', 'user_id:' . $uid . ' | sessions gap=30m', ['range' => 'custom', 'from' => date('Y-m-d H:i:s', $since), 'to' => date('Y-m-d H:i:s', $until), 'per' => 30]);
    return [
        'ok' => true, 'user_id' => $uid, 'name' => $u ? $u->display_name : 'User #' . $uid, 'role' => $u ? $u->role_name : '', 'username' => $u ? $u->username : '',
        'last_login' => $u && $u->lastlogin ? sl_ago($u->lastlogin) : '—',
        'card' => $card, 'daily' => $daily, 'hours' => $hours, 'heat' => li_staffHeatmap($since, $until, $uid),
        'top_actions' => $topActions, 'failures' => $failures, 'sessions' => $sessions['rows'] ?? [],
    ];
}

/** Findings for the anomalies panel on the staff tab. */
function li_anomaliesStaff(int $since, int $until, callable $add): void
{
    $sc = li_staffScorecards($since, $until);
    foreach ($sc['rows'] as $r) {
        foreach ($r['flags'] as $f) {
            if ($f[0] !== 'warn') continue;
            $add(strpos($f[1], 'failed') !== false || strpos($f[1], 'deletions') !== false ? 'med' : 'low', $r['name'] . ': ' . $f[1],
                'Score ' . ($r['score'] ?? '—') . ' (rank ' . $r['rank'] . ' of ' . count($sc['rows']) . ') · ' . $r['hours'] . ' active hours · ' . $r['created'] . ' created',
                'user_id:' . $r['user_id'], null);
        }
    }
    // Team-level: a day with far less active time than the team's usual day.
    $byDay = [];
    foreach (li_staffDayRows($since, $until) as $d) {
        $byDay[$d['day']] = ($byDay[$d['day']] ?? 0) + $d['active'];
    }
    if (count($byDay) >= 5) {
        $vals = array_values($byDay);
        sort($vals);
        $med = $vals[(int) floor(count($vals) / 2)];
        foreach ($byDay as $day => $m) {
            if ($med > 120 && $m < $med * 0.4 && (int) date('w', strtotime($day)) !== 0) {
                $add('low', 'Quiet day: ' . sl_date($day, 'D M j'), 'Team active time ' . round($m / 60, 1) . ' h against a typical ' . round($med / 60, 1) . ' h', 'on:' . $day, (int) $m);
            }
        }
    }
}
