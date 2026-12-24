<?php
/**
 * Attendance: ZKTeco ADMS devices, staff mapping, phone check-in inside the office radius,
 * shifts and rules, and the consolidated daily record (first in, last out, late, early exit,
 * half day, absent, hours variance).
 *
 * Pure functions first (att_parse*, att_consolidate, att_window …: no database, unit-tested in
 * tests/attendance_test.php), then the database service. Tables: migrations/2026_12_03_attendance.sql
 * (installed on first use). Office locations come from HR (cdb_hr_branch_geo, helpers/hr_access.php).
 */

/* ======================================================================= pure */

/** "08:30" / "08:30:00" → minutes after midnight. */
function att_minutes(string $hhmm): int
{
    $p = array_map('intval', explode(':', $hhmm) + [0, 0]);
    return $p[0] * 60 + $p[1];
}

/** 125 → "2h 05m"; negative keeps the sign. */
function att_fmtMin(int $min): string
{
    $s = $min < 0 ? '−' : '';
    $m = abs($min);
    return $s . intdiv($m, 60) . 'h ' . str_pad((string) ($m % 60), 2, '0', STR_PAD_LEFT) . 'm';
}

/** ISO weekday (1 Mon … 7 Sun) of Y-m-d is in the shift's workdays. */
function att_isWorkday(array $shift, string $date): bool
{
    $days = array_map('intval', array_filter(explode(',', (string) ($shift['workdays'] ?? '1,2,3,4,5'))));
    return in_array((int) date('N', strtotime($date)), $days, true);
}

/** Shift start / end as timestamps for a work date (an end before the start runs past midnight). */
function att_shiftBounds(array $shift, string $date): array
{
    $start = strtotime($date . ' ' . substr((string) $shift['start_time'], 0, 5));
    $end = strtotime($date . ' ' . substr((string) $shift['end_time'], 0, 5));
    if ($end <= $start) $end += 86400;
    return [$start, $end];
}

/** Punch window that belongs to a work date: 4 h before the shift until 8 h after it ends (overnight shifts fit). */
function att_window(array $shift, string $date): array
{
    [$s, $e] = att_shiftBounds($shift, $date);
    return [date('Y-m-d H:i:s', $s - 4 * 3600), date('Y-m-d H:i:s', min($e + 8 * 3600, $s + 20 * 3600))];
}

/**
 * Consolidate one person's punches for one work date.
 * $times: punch datetimes (any order). $shift: start_time, end_time, break_min, grace_late_min,
 * grace_early_min, half_day_pct, workdays. $now: current datetime (for "still working" / absent).
 * Statuses: present, late flag & early flag separate; half_day; out (left before the end of a running day); incomplete (in but no out after the day);
 * working (in, day not over); absent; leave; off; extra (worked a day off); pending (day not started).
 */
function att_consolidate(array $times, array $shift, string $date, bool $onLeave = false, ?string $now = null, int $minGapMin = 2): array
{
    $now = strtotime($now ?? date('Y-m-d H:i:s'));
    $ts = array_values(array_unique(array_map('strtotime', $times)));
    sort($ts);
    [$start, $end] = att_shiftBounds($shift, $date);
    $workday = att_isWorkday($shift, $date);
    $break = max(0, (int) ($shift['break_min'] ?? 0));
    $expected = $workday ? max(0, intdiv($end - $start, 60) - $break) : 0;
    $out = ['first_in' => null, 'last_out' => null, 'punches' => count($ts), 'worked_min' => 0, 'expected_min' => $expected,
        'late_min' => 0, 'early_min' => 0, 'variance_min' => 0, 'is_late' => 0, 'is_early' => 0, 'status' => 'absent'];
    $dayOver = $now >= $end + 60 * (int) ($shift['grace_early_min'] ?? 0);
    if (!$ts) {
        if ($onLeave) $out['status'] = 'leave';
        elseif (!$workday) $out['status'] = 'off';
        elseif ($now < $start + 60 * (int) ($shift['grace_late_min'] ?? 0)) $out['status'] = 'pending';
        else $out['status'] = 'absent';
        $out['variance_min'] = $onLeave || !$workday || $out['status'] === 'pending' ? 0 : -$expected;
        return $out;
    }
    $first = $ts[0];
    $last = count($ts) > 1 && ($ts[count($ts) - 1] - $first) >= $minGapMin * 60 ? $ts[count($ts) - 1] : null;
    $out['first_in'] = date('Y-m-d H:i:s', $first);
    $out['last_out'] = $last ? date('Y-m-d H:i:s', $last) : null;
    if ($workday) {
        $out['late_min'] = max(0, intdiv($first - $start, 60));
        $out['is_late'] = $out['late_min'] > (int) ($shift['grace_late_min'] ?? 0) ? 1 : 0;
    }
    if ($last) {
        $span = intdiv($last - $first, 60);
        // the unpaid break only comes off a day long enough to have taken it
        $out['worked_min'] = max(0, $span - ($span >= max(240, $break * 2) ? $break : 0));
        if ($workday) {
            $out['early_min'] = max(0, intdiv($end - $last, 60));
            $out['is_early'] = $out['early_min'] > (int) ($shift['grace_early_min'] ?? 0) ? 1 : 0;
        }
    }
    if (!$last) {
        $out['status'] = $dayOver ? 'incomplete' : 'working';
        $out['variance_min'] = 0;
        return $out;
    }
    $out['variance_min'] = $out['worked_min'] - $expected;
    if (!$workday) $out['status'] = 'extra';
    elseif ($out['worked_min'] < $expected * max(1, (int) ($shift['half_day_pct'] ?? 50)) / 100) $out['status'] = $dayOver ? 'half_day' : 'out';
    else $out['status'] = 'present';
    return $out;
}

/** Status label and SL pill class. */
function att_statusLabel(string $st): array
{
    return [
        'present' => ['Present', 'delivered'], 'working' => ['At work', 'transit'], 'out' => ['Checked out', 'plain'], 'half_day' => ['Half day', 'onway'],
        'incomplete' => ['No check-out', 'onway'], 'absent' => ['Absent', 'overdue'], 'leave' => ['On leave', 'sorting'],
        'off' => ['Day off', 'plain'], 'extra' => ['Worked day off', 'transit'], 'pending' => ['Not started', 'plain'],
    ][$st] ?? [ucfirst($st), 'plain'];
}

/**
 * ADMS ATTLOG body → [[pin, 'Y-m-d H:i:s', status, verify], …]. Lines are tab separated:
 * PIN, time, status (0 in, 1 out, 2 break out, 3 break in, 4 OT in, 5 OT out), verify, workcode …
 */
function att_parseAttlog(string $body): array
{
    $out = [];
    foreach (preg_split('/\r\n|\r|\n/', $body) as $line) {
        $line = trim($line);
        if ($line === '') continue;
        $f = preg_split('/\t+/', $line);
        if (count($f) < 2) $f = preg_split('/\s{2,}|\s(?=\d{4}-)/', $line);
        $pin = trim((string) ($f[0] ?? ''));
        $time = trim((string) ($f[1] ?? ''));
        if ($pin === '' || !preg_match('/^[A-Za-z0-9_-]{1,32}$/', $pin) || !preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}(:\d{2})?$/', $time)) continue;
        if (strlen($time) === 16) $time .= ':00';
        $out[] = [$pin, $time, (int) ($f[2] ?? 0), (string) ($f[3] ?? '')];
    }
    return $out;
}

/** ADMS USER lines (in OPERLOG / USERINFO) → [[pin, name, privilege, card], …]. */
function att_parseUsers(string $body): array
{
    $out = [];
    foreach (preg_split('/\r\n|\r|\n/', $body) as $line) {
        $line = trim($line);
        if (!preg_match('/^USER\s+(.*)$/', $line, $m)) continue;
        $kv = [];
        foreach (preg_split('/\t+/', $m[1]) as $pair) {
            $eq = strpos($pair, '=');
            if ($eq !== false) $kv[trim(substr($pair, 0, $eq))] = trim(substr($pair, $eq + 1));
        }
        $pin = (string) ($kv['PIN'] ?? '');
        if ($pin === '' || !preg_match('/^[A-Za-z0-9_-]{1,32}$/', $pin)) continue;
        $out[] = [$pin, mb_substr((string) ($kv['Name'] ?? ''), 0, 120), (int) ($kv['Pri'] ?? 0), (string) ($kv['Card'] ?? '')];
    }
    return $out;
}

/** The ADMS command that writes one person to a device. */
function att_userCommand(int $id, string $pin, string $name): string
{
    $name = trim(preg_replace('/[\t\r\n=]+/', ' ', $name));
    return 'C:' . $id . ':DATA UPDATE USERINFO PIN=' . $pin . "\tName=" . mb_substr($name, 0, 24) . "\tPri=0\tPasswd=\tCard=\tGrp=1\tTZ=0000000100000000\tVerify=0";
}

/** Stable key of a punch so a re-sent log never creates a second punch. */
function att_punchKey(string $source, string $who, string $time, string $extra = ''): string
{
    return sha1($source . '|' . $who . '|' . $time . '|' . $extra);
}

/* =================================================================== database */

function att_db(): PDO
{
    static $db = null;
    if ($db) return $db;
    $db = (new Conexion())->dbh;
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    try {
        $db->query('SELECT 1 FROM cdb_att_settings LIMIT 1');
    } catch (Throwable $e) {
        $db->exec(file_get_contents(__DIR__ . '/../migrations/2026_12_03_attendance.sql'));
        try { att_registerPermissions($db); } catch (Throwable $e2) { error_log('Attendance permissions: ' . $e2->getMessage()); }
    }
    return $db;
}

/** attendance_manage in the role editor, granted to Administrator (2) and Super admin (9). attendance_view exists (HR). */
function att_registerPermissions(PDO $db): void
{
    $mod = $db->query("SELECT id FROM cdb_user_module_permissions WHERE module_name='HRM_PAYROLL' LIMIT 1")->fetchColumn();
    if (!$mod) {
        $db->exec("INSERT INTO cdb_user_module_permissions(module_name,description) VALUES('HRM_PAYROLL','HR, leave and payroll')");
        $mod = $db->lastInsertId();
    }
    $q = $db->prepare("INSERT INTO cdb_user_module_actions(module_id,action_name,description_module) SELECT ?, ?, ? FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM cdb_user_module_actions WHERE action_name=?)");
    $q->execute([$mod, 'attendance_manage', 'Attendance: devices, staff mapping, shifts, rules and corrections', 'attendance_manage']);
    $db->exec("INSERT INTO cdb_user_role_permissions(role_id,module_action_id,permitted,created_at) SELECT r.role_id, a.id, 1, NOW() FROM cdb_user_module_actions a JOIN cdb_user_roles r ON r.role_id IN (2,9) WHERE a.action_name='attendance_manage' AND NOT EXISTS (SELECT 1 FROM cdb_user_role_permissions p WHERE p.role_id=r.role_id AND p.module_action_id=a.id)");
}

function att_q(string $sql, array $a = []): PDOStatement
{
    $q = att_db()->prepare($sql);
    $q->execute($a);
    return $q;
}

function att_rows(string $sql, array $a = []): array { return att_q($sql, $a)->fetchAll(PDO::FETCH_ASSOC); }
function att_val(string $sql, array $a = []) { return att_q($sql, $a)->fetchColumn(); }

function att_setting(string $k, string $default = ''): string
{
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        try { foreach (att_rows('SELECT k, v FROM cdb_att_settings') as $r) $cache[$r['k']] = $r['v']; } catch (Throwable $e) {}
    }
    return array_key_exists($k, $cache) ? (string) $cache[$k] : $default;
}

function att_settingSet(string $k, string $v, int $by): void
{
    att_q('INSERT INTO cdb_att_settings(k,v,updated_by,updated_at) VALUES(?,?,?,NOW()) ON DUPLICATE KEY UPDATE v=VALUES(v),updated_by=VALUES(updated_by),updated_at=NOW()', [$k, $v, $by]);
}

function att_audit(int $actor, string $action, string $entity, $id, array $detail = []): void
{
    att_q('INSERT INTO cdb_att_audit(actor,action,entity,entity_id,detail,created_at) VALUES(?,?,?,?,?,NOW())', [$actor ?: null, $action, $entity, (string) $id, json_encode($detail, JSON_UNESCAPED_UNICODE)]);
}

/**
 * Is $ip in a device's list of addresses ("41.66.10.5, 41.66.10.0/24")? An empty list allows every address.
 * Works for IPv4 and IPv6; an entry without /n is one address.
 */
function att_ipAllowed(string $ip, ?string $list): bool
{
    $list = preg_split('/[\s,;]+/', (string) $list, -1, PREG_SPLIT_NO_EMPTY);
    if (!$list) return true;
    $bin = @inet_pton($ip);
    if ($bin === false) return false;
    foreach ($list as $e) {
        [$net, $bits] = explode('/', $e, 2) + [1 => null];
        $n = @inet_pton($net);
        if ($n === false || strlen($n) !== strlen($bin)) continue;
        $bits = $bits === null ? strlen($n) * 8 : (int) $bits;
        $whole = intdiv($bits, 8);
        if (strncmp($bin, $n, $whole) !== 0) continue;
        $rest = $bits % 8;
        if ($rest === 0 || (ord($bin[$whole]) >> (8 - $rest)) === (ord($n[$whole]) >> (8 - $rest))) return true;
    }
    return false;
}

/** The cleaned list for saving, or an exception that says which entry is wrong. */
function att_ipListClean(string $list): string
{
    $out = [];
    foreach (preg_split('/[\s,;]+/', $list, -1, PREG_SPLIT_NO_EMPTY) as $e) {
        [$net, $bits] = explode('/', $e, 2) + [1 => null];
        $n = @inet_pton($net);
        if ($n === false || ($bits !== null && (!ctype_digit($bits) || (int) $bits < 8 || (int) $bits > strlen($n) * 8))) {
            throw new DomainException('"' . $e . '" is not an address. Write one like 41.66.10.5, or a network like 41.66.10.0/24.');
        }
        $out[] = $e;
    }
    $s = implode(', ', array_unique($out));
    if (strlen($s) > 255) throw new DomainException('That is too many addresses. Use a network like 41.66.10.0/24 instead.');
    return $s;
}

/** 'view' (reports, everyone's attendance) or 'manage' (devices, mapping, shifts, corrections). */
function att_can($user, string $what = 'view'): bool
{
    if (!$user || empty($user->logged_in)) return false;
    $admin = function_exists('sl_userIs') && (sl_userIs('admin') || sl_userIs('superadmin'));
    if ($what === 'manage') return $admin || $user->cdp_hasPermission('attendance_manage');
    return $admin || $user->cdp_hasPermission(['attendance_view', 'attendance_manage', 'hr_view']);
}

/** Active staff (no customers, drivers by role rank rules as Chat) with mapping and shift. */
function att_staff(): array
{
    require_once __DIR__ . '/internal_chat.php';
    $roles = ic_roleIds() ?: [0];
    $rows = att_rows("SELECT u.id, u.fname, u.lname, u.avatar, u.userlevel, IF(r.is_driver = 1, 'Rider', r.role_name) role, m.pin, a.shift_id
        FROM cdb_users u LEFT JOIN cdb_user_roles r ON r.role_id=u.userlevel LEFT JOIN cdb_att_staff_map m ON m.user_id=u.id LEFT JOIN cdb_att_shift_assign a ON a.user_id=u.id
        WHERE u.active=1 AND u.userlevel IN (" . implode(',', array_map('intval', $roles)) . ") ORDER BY u.fname, u.lname");
    foreach ($rows as &$r) {
        $r['name'] = trim($r['fname'] . ' ' . $r['lname']);
        $r['avatar'] = function_exists('ic_avatar') ? ic_avatar($r['avatar'] ?? '') : '';
    }
    return $rows;
}

function att_shifts(): array
{
    return array_column(att_rows('SELECT * FROM cdb_att_shifts ORDER BY is_default DESC, name'), null, 'id');
}

function att_defaultShift(array $shifts): array
{
    foreach ($shifts as $s) if ((int) $s['is_default']) return $s;
    return $shifts ? reset($shifts) : ['id' => null, 'start_time' => '08:00:00', 'end_time' => '17:00:00', 'break_min' => 60, 'grace_late_min' => 10, 'grace_early_min' => 10, 'half_day_pct' => 50, 'workdays' => '1,2,3,4,5'];
}

/** user_id => true for anyone on approved leave that date. */
function att_onLeave(string $date): array
{
    try {
        $ids = array_column(att_rows("SELECT DISTINCT user_id FROM cdb_hr_leave_requests WHERE status='approved' AND ? BETWEEN start_date AND end_date", [$date]), 'user_id');
        return array_fill_keys(array_map('intval', $ids), true);
    } catch (Throwable $e) {
        return [];
    }
}

/** Recompute and store the daily record of one person for one date. */
function att_recomputeDay(int $userId, string $date, ?array $shifts = null, ?array $leave = null, ?array $bulk = null): array
{
    $shifts = $shifts ?? att_shifts();
    $sid = $bulk ? (int) ($bulk['shift'][$userId] ?? 0) : (int) att_val('SELECT shift_id FROM cdb_att_shift_assign WHERE user_id=?', [$userId]);
    $shift = $shifts[$sid] ?? att_defaultShift($shifts);
    [$wf, $wt] = att_window($shift, $date);
    $p = $bulk ? array_values(array_filter($bulk['punches'][$userId] ?? [], fn($x) => $x['punched_at'] >= $wf && $x['punched_at'] <= $wt))
        : att_rows('SELECT punched_at, source FROM cdb_att_punches WHERE user_id=? AND voided=0 AND punched_at BETWEEN ? AND ? ORDER BY punched_at', [$userId, $wf, $wt]);
    $leave = $leave ?? att_onLeave($date);
    $c = att_consolidate(array_column($p, 'punched_at'), $shift, $date, isset($leave[$userId]), null, (int) att_setting('min_gap_min', '2'));
    $sources = implode(',', array_values(array_unique(array_column($p, 'source'))));
    // opening the page must not rewrite rows that say the same already
    $now = ['shift_id' => $shift['id'] ?? null, 'sources' => $sources] + array_intersect_key($c, array_flip(['first_in', 'last_out', 'punches', 'worked_min', 'expected_min', 'late_min', 'early_min', 'variance_min', 'status', 'is_late', 'is_early']));
    $was = $bulk['daily'][$userId][$date] ?? null;
    $text = fn($v) => is_bool($v) ? (string) (int) $v : ($v === null ? null : (string) $v);
    if ($was && !array_filter(array_keys($now), fn($k) => $text($now[$k]) !== $text($was[$k]))) return $c + ['shift' => $shift['name'] ?? '', 'sources' => $sources];
    att_q('INSERT INTO cdb_att_daily(user_id,work_date,shift_id,first_in,last_out,punches,worked_min,expected_min,late_min,early_min,variance_min,status,is_late,is_early,sources,computed_at)
        VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,NOW()) ON DUPLICATE KEY UPDATE shift_id=VALUES(shift_id),first_in=VALUES(first_in),last_out=VALUES(last_out),punches=VALUES(punches),worked_min=VALUES(worked_min),
        expected_min=VALUES(expected_min),late_min=VALUES(late_min),early_min=VALUES(early_min),variance_min=VALUES(variance_min),status=VALUES(status),is_late=VALUES(is_late),is_early=VALUES(is_early),sources=VALUES(sources),computed_at=NOW()',
        [$userId, $date, $shift['id'] ?? null, $c['first_in'], $c['last_out'], $c['punches'], $c['worked_min'], $c['expected_min'], $c['late_min'], $c['early_min'], $c['variance_min'], $c['status'], $c['is_late'], $c['is_early'], $sources]);
    return $c + ['shift' => $shift['name'] ?? '', 'sources' => $sources];
}

/** Recompute every active staff member for every date in a range (at most 93 days). */
function att_recomputeRange(string $from, string $to, ?array $userIds = null): int
{
    $shifts = att_shifts();
    $ids = $userIds ?? array_map('intval', array_column(att_staff(), 'id'));
    $n = 0;
    $d = new DateTimeImmutable($from);
    $end = new DateTimeImmutable(min($to, date('Y-m-d')));
    if (!$ids) return 0;
    // shifts, punches and saved days of everybody in three queries instead of three per person and day
    $in = implode(',', array_map('intval', $ids));
    $bulk = ['shift' => array_column(att_rows("SELECT user_id, shift_id FROM cdb_att_shift_assign WHERE user_id IN ($in)"), 'shift_id', 'user_id'), 'punches' => [], 'daily' => []];
    foreach (att_rows("SELECT user_id, punched_at, source FROM cdb_att_punches WHERE user_id IN ($in) AND voided=0 AND punched_at BETWEEN ? AND ? ORDER BY punched_at", [$d->modify('-2 days')->format('Y-m-d 00:00:00'), $end->modify('+2 days')->format('Y-m-d 23:59:59')]) as $x) $bulk['punches'][(int) $x['user_id']][] = $x;
    foreach (att_rows("SELECT * FROM cdb_att_daily WHERE user_id IN ($in) AND work_date BETWEEN ? AND ?", [$d->format('Y-m-d'), $end->format('Y-m-d')]) as $x) $bulk['daily'][(int) $x['user_id']][$x['work_date']] = $x;
    for ($i = 0; $d <= $end && $i < 93; $d = $d->modify('+1 day'), $i++) {
        $date = $d->format('Y-m-d');
        $leave = att_onLeave($date);
        foreach ($ids as $uid) { att_recomputeDay((int) $uid, $date, $shifts, $leave, $bulk); $n++; }
    }
    return $n;
}

/** The work date a punch time belongs to (the shift that has it in its window, else its calendar date). */
function att_workDateFor(int $userId, string $time): string
{
    $shifts = att_shifts();
    $sid = (int) att_val('SELECT shift_id FROM cdb_att_shift_assign WHERE user_id=?', [$userId]);
    $shift = $shifts[$sid] ?? att_defaultShift($shifts);
    $prev = date('Y-m-d', strtotime($time) - 86400);
    [$pf, $pt] = att_window($shift, $prev);
    $date = date('Y-m-d', strtotime($time));
    [$df] = att_window($shift, $date);
    return ($time >= $pf && $time <= $pt && $time < $df) ? $prev : $date;
}

/**
 * Store one punch (idempotent by source key) and refresh that person's day.
 * $p: source device|app|manual, key, device_id, pin, user_id, time, verify, lat, lng, accuracy_m, distance_m, branch_id, note, by.
 */
function att_recordPunch(array $p): int
{
    $uid = $p['user_id'] ?? null;
    if (!$uid && !empty($p['pin'])) $uid = (int) att_val('SELECT user_id FROM cdb_att_staff_map WHERE pin=?', [$p['pin']]) ?: null;
    $q = att_q('INSERT IGNORE INTO cdb_att_punches(source,source_key,device_id,pin,user_id,punched_at,direction,verify,lat,lng,accuracy_m,distance_m,branch_id,note,created_by,created_at)
        VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,NOW())', [$p['source'], $p['key'], $p['device_id'] ?? null, $p['pin'] ?? null, $uid, $p['time'], $p['direction'] ?? 'auto', $p['verify'] ?? null,
        $p['lat'] ?? null, $p['lng'] ?? null, $p['accuracy_m'] ?? null, $p['distance_m'] ?? null, $p['branch_id'] ?? null, $p['note'] ?? null, $p['by'] ?? null]);
    $id = $q->rowCount() ? (int) att_db()->lastInsertId() : 0;
    if ($id && $uid) att_recomputeDay((int) $uid, att_workDateFor((int) $uid, $p['time']));
    return $id;
}

/** Re-link stored punches of a PIN to its newly mapped staff member and recompute the affected days. */
function att_relinkPin(string $pin, int $userId): int
{
    $days = array_column(att_rows('SELECT DISTINCT DATE(punched_at) d FROM cdb_att_punches WHERE pin=? AND (user_id IS NULL OR user_id<>?)', [$pin, $userId]), 'd');
    att_q('UPDATE cdb_att_punches SET user_id=? WHERE pin=?', [$userId, $pin]);
    foreach ($days as $d) att_recomputeDay($userId, $d);
    return count($days);
}

/** Today's daily records for every active staff member (recomputed now). */
function att_today(?string $date = null): array
{
    $date = $date ?? date('Y-m-d');
    $staff = att_staff();
    att_recomputeRange($date, $date, array_map('intval', array_column($staff, 'id')));
    $daily = array_column(att_rows('SELECT * FROM cdb_att_daily WHERE work_date=?', [$date]), null, 'user_id');
    foreach ($staff as &$s) $s['day'] = $daily[$s['id']] ?? null;
    return $staff;
}

/** Per-staff totals of daily rows (reports). Pure: rows need user_id, name, status, is_late, is_early, worked_min, expected_min, variance_min. */
function att_summarise(array $rows): array
{
    $out = [];
    foreach ($rows as $r) {
        $k = (int) $r['user_id'];
        $o = &$out[$k];
        $o = ($o ?? []) + ['user_id' => $k, 'name' => $r['name'] ?? '', 'avatar' => $r['avatar'] ?? '', 'days' => 0, 'present' => 0, 'late' => 0, 'early' => 0, 'half_day' => 0, 'absent' => 0, 'leave' => 0, 'incomplete' => 0, 'off' => 0, 'worked' => 0, 'expected' => 0, 'variance' => 0, 'late_min' => 0];
        $o['days']++;
        $st = (string) $r['status'];
        if (in_array($st, ['present', 'working', 'extra', 'out'], true)) $o['present']++;
        if (isset($o[$st]) && !in_array($st, ['present'], true)) $o[$st]++;
        if ((int) $r['is_late']) { $o['late']++; $o['late_min'] += (int) $r['late_min']; }
        if ((int) $r['is_early']) $o['early']++;
        $o['worked'] += (int) $r['worked_min'];
        $o['expected'] += (int) $r['expected_min'];
        $o['variance'] += (int) $r['variance_min'];
        unset($o);
    }
    foreach ($out as &$o) {
        $due = $o['present'] + $o['half_day'] + $o['absent'] + $o['incomplete'];
        $o['rate'] = $due ? round(100 * ($o['present'] + $o['half_day'] * 0.5 + $o['incomplete'] * 0.5) / $due, 1) : null;
    }
    unset($o);
    usort($out, fn($a, $b) => strcmp($a['name'], $b['name']));
    return $out;
}

/** Offices with their map position (HR › Settings › offices; cdb_hr_branch_geo). */
function att_branches(): array
{
    try {
        return att_rows('SELECT b.id, b.name, g.lat, g.lng, g.radius_m FROM cdb_staff_branches b LEFT JOIN cdb_hr_branch_geo g ON g.branch_id=b.id WHERE b.active=1 ORDER BY b.name');
    } catch (Throwable $e) {
        return [];
    }
}

/**
 * Offices a person may check in at: their HR home office and branches they can access;
 * every located office when none is assigned and the setting allows it.
 */
function att_officesFor(int $userId): array
{
    $list = [];
    if (function_exists('hr_accessOffices')) {
        try { $list = hr_accessOffices($userId, ['scope' => 'any_assigned']); } catch (Throwable $e) { $list = []; }
    }
    if (!$list && att_setting('allow_unassigned_office', '0') === '1') {
        foreach (att_branches() as $b) if ($b['lat'] !== null) $list[] = ['branch_id' => (int) $b['id'], 'name' => $b['name'], 'lat' => (float) $b['lat'], 'lng' => (float) $b['lng'], 'radius_m' => null];
    }
    return $list;
}

/**
 * Decide a phone check-in. Pure. $offices from att_officesFor; radius = the Attendance setting
 * (an office's own HR radius is ignored here so one company rule applies). Returns
 * ['ok'=>bool, 'office'=>…, 'distance_m'=>int|null, 'reason'=>string].
 */
function att_geoDecide(array $offices, ?float $lat, ?float $lng, ?float $accuracy, int $radius, int $maxAccuracy): array
{
    if ($lat === null || $lng === null || abs($lat) > 90 || abs($lng) > 180) return ['ok' => false, 'office' => null, 'distance_m' => null, 'reason' => 'Your location could not be read. Allow location access and try again.'];
    if (!$offices) return ['ok' => false, 'office' => null, 'distance_m' => null, 'reason' => 'You are not assigned to an office with a map location. Ask HR to set your office.'];
    $acc = max(0.0, (float) ($accuracy ?? 0));
    if ($acc > $maxAccuracy) return ['ok' => false, 'office' => null, 'distance_m' => null, 'reason' => 'Your location is only accurate to ' . round($acc) . ' m (needs ' . $maxAccuracy . ' m or better). Step outside or turn on precise location, then try again.'];
    $best = null;
    foreach ($offices as $o) {
        $dist = att_distance($lat, $lng, (float) $o['lat'], (float) $o['lng']);
        if ($best === null || $dist < $best[1]) $best = [$o, $dist];
    }
    [$o, $dist] = $best;
    $slack = min($acc, $radius / 2);
    if ($dist <= $radius + $slack) return ['ok' => true, 'office' => $o, 'distance_m' => (int) round($dist), 'reason' => ''];
    return ['ok' => false, 'office' => $o, 'distance_m' => (int) round($dist), 'reason' => 'You are ' . number_format($dist) . ' m from ' . $o['name'] . '. Check-in works within ' . $radius . ' m of the office.'];
}

/** Great-circle distance in metres. Pure. */
function att_distance(float $lat1, float $lng1, float $lat2, float $lng2): float
{
    $r = 6371000.0;
    $p1 = deg2rad($lat1); $p2 = deg2rad($lat2); $dp = deg2rad($lat2 - $lat1); $dl = deg2rad($lng2 - $lng1);
    $a = sin($dp / 2) ** 2 + cos($p1) * cos($p2) * sin($dl / 2) ** 2;
    return 2 * $r * asin(min(1, sqrt($a)));
}
