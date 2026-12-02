<?php
/**
 * Data for the staff profile (staff_profile.php?user=<id>, views/sl/pages/StaffProfile.php):
 * everything about one employee on one page: account, employment, badge and access,
 * 30-day activity and productivity, attendance, leave, pay, documents, training,
 * cases, appraisals and history. Each HR block only appears when HR is installed and
 * the viewer may see it (own profile, or the HR / payroll permissions).
 */
require_once CDP_ROOT . '/helpers/sl_view.php';
require_once CDP_ROOT . '/helpers/sl_charts.php';
require_once CDP_ROOT . '/helpers/sl_people.php';
require_once CDP_ROOT . '/helpers/activity_log.php';
require_once CDP_ROOT . '/helpers/staff_activity.php';
require_once CDP_ROOT . '/helpers/staff_profile.php';
require_once CDP_ROOT . '/helpers/hr_people.php';
require_once CDP_ROOT . '/views/sl/data/account_edit.php';

function sl_spDur(int $s): string
{
    if ($s <= 0) return '0m';
    $h = intdiv($s, 3600); $m = intdiv($s % 3600, 60);
    return $h ? $h . 'h ' . str_pad((string) $m, 2, '0', STR_PAD_LEFT) . 'm' : $m . 'm';
}

function sl_spTenure(?string $from): string
{
    if (!$from || substr($from, 0, 4) === '0000') return '';
    $a = new DateTime(substr($from, 0, 10)); $b = new DateTime('today');
    if ($a > $b) return 'starts ' . $a->format('M j, Y');
    $i = $a->diff($b);
    $p = [];
    if ($i->y) $p[] = $i->y . ' yr' . ($i->y > 1 ? 's' : '');
    if ($i->m) $p[] = $i->m . ' mo';
    if (!$p) $p[] = $i->d . ' day' . ($i->d === 1 ? '' : 's');
    return implode(' ', $p);
}

function sl_staffProfileData($user, $core, int $uid): ?array
{
    $u = sl_row('SELECT * FROM cdb_users WHERE id = :id', [':id' => $uid]);
    if (!$u || cdp_roleIsClient((int) $u->userlevel)) return null;
    $self = (int) $u->id === (int) $_SESSION['userid'];
    $rid = (int) $u->userlevel;
    $managed = cdp_canManageUser($user, $rid);
    if (!$self && (!$managed || !$user->cdp_hasPermission(['view_user_list', 'view_role_assignment', 'edit_user', 'hr_view']))) return ['denied' => true];

    $roles = cdp_roleFlagsMap();
    $roleName = isset($roles[$rid]) ? sl_roleDisplayName($roles[$rid]) : 'Role #' . $rid;
    $name = trim($u->fname . ' ' . $u->lname) ?: $u->username;
    $perms = sl_userPerms($uid, $rid);
    $depts = sl_userDepts($uid);
    $badge = sl_badgeResolve($uid, $rid, $roleName, $depts, $perms);
    $hasLog = cdp_activityTableReady();
    $noise = $hasLog ? cdp_activityNoiseSql() : '1=1';
    $from = date('Y-m-d', strtotime('-29 day'));
    $to = date('Y-m-d');
    $canMoneyView = function_exists('cdp_canViewMoney') ? cdp_canViewMoney($user, 'hr') : true;

    // ---------- presence ----------
    $last = $hasLog ? sl_row('SELECT created_at, endpoint, user_agent, ip FROM cdb_activity_log WHERE user_id = :u ORDER BY id DESC', [':u' => $uid]) : null;
    $lastTs = max((int) strtotime((string) ($last->created_at ?? '')), (int) strtotime((string) $u->lastlogin));
    $online = $lastTs >= time() - 900;
    $never = !$u->lastlogin || substr((string) $u->lastlogin, 0, 4) === '0000';
    $status = !(int) $u->active ? ['Suspended', 'pending'] : (($never && !$lastTs) ? ['Invited', 'onway'] : ['Active', 'delivered']);

    // ---------- HR record ----------
    $hrReady = function_exists('hr_ready') && hr_ready();
    $hrSee = $hrReady && ($self || hr_can(['hr_view', 'hr_employee_edit']));
    $emp = $hrReady ? hr_employeeRow($uid) : null;
    $empP = $emp ? hr_present($emp, false) : null;
    $empInfo = [];
    if ($empP && $hrSee) {
        $kv = fn($l, $v) => $v !== null && $v !== '' && $v !== '0000-00-00' ? ['l' => $l, 'v' => (string) $v] : null;
        $empInfo = array_values(array_filter([
            $kv('Employee no.', $empP['employee_no'] ?? ''), $kv('Job title', $empP['job_title'] ?? ''), $kv('Department', $empP['department_name'] ?? ''),
            $kv('Branch / office', $empP['branch_name'] ?? ''), $kv('Line manager', trim((string) ($empP['manager_name'] ?? ''))), $kv('Contract', ucfirst((string) ($empP['contract_type'] ?? ''))),
            $kv('Grade', trim(($empP['grade'] ?? '') . ' ' . ($empP['step'] ?? ''))), $kv('Hired', $empP['hire_date'] ? sl_date($empP['hire_date'], 'M j, Y') : ''),
            $kv('Probation ends', $empP['probation_end'] ? sl_date($empP['probation_end'], 'M j, Y') : ''), $kv('Contract ends', $empP['contract_end'] ? sl_date($empP['contract_end'], 'M j, Y') : ''),
            $kv('Work location', $empP['work_location'] ?? ''), $kv('Cost centre', $empP['cost_centre'] ?? ''), $kv('Pay group', $empP['pay_group_name'] ?? ''),
            $kv('Pay', ucfirst((string) ($empP['pay_type'] ?? '')) . ' · ' . strtoupper((string) ($empP['pay_method'] ?? ''))),
            $kv('Bank', trim(($empP['bank_name'] ?? '') . ' ' . ($empP['account_no'] ?? ''))), $kv('Mobile money', trim(($empP['momo_provider'] ?? '') . ' ' . ($empP['momo_no'] ?? ''))),
            $kv('Ghana Card', $empP['ghana_card'] ?? ''), $kv('SSNIT', $empP['ssnit_no'] ?? ''), $kv('Date of birth', $empP['date_of_birth'] ? sl_date($empP['date_of_birth'], 'M j, Y') : ''),
            $kv('Marital status', ucfirst((string) ($empP['marital_status'] ?? ''))), $kv('Employment status', ucfirst((string) ($empP['status'] ?? ''))),
        ]));
    }
    $salary = null;
    if ($empP && !empty($empP['can_see_pay']) && $canMoneyView) {
        $cur = (string) ($empP['salary_currency'] ?: 'GHS');
        $salary = ['type' => ucfirst((string) $empP['pay_type']), 'basic' => $empP['basic_salary'] ? hr_money((int) $empP['basic_salary'], $cur) : '—', 'hourly' => $empP['hourly_rate'] ? hr_money((int) $empP['hourly_rate'], $cur) : '—', 'daily' => $empP['daily_rate'] ? hr_money((int) $empP['daily_rate'], $cur) : '—'];
    }

    // ---------- activity (30 days) ----------
    $daily = []; $byHour = array_fill(0, 24, 0); $mods = []; $verbs = ['create' => 0, 'update' => 0, 'delete' => 0, 'other' => 0]; $recent = []; $actTotal = 0;
    for ($t = strtotime($from); $t <= strtotime($to); $t += 86400) $daily[date('Y-m-d', $t)] = 0;
    if ($hasLog) {
        $w = "user_id = :u AND verb <> 'view' AND created_at >= :a AND $noise";
        $b = [':u' => $uid, ':a' => $from . ' 00:00:00'];
        foreach (sl_rows("SELECT DATE(created_at) d, COUNT(*) n FROM cdb_activity_log WHERE $w GROUP BY d", $b) as $r) { $daily[$r->d] = (int) $r->n; $actTotal += (int) $r->n; }
        foreach (sl_rows("SELECT HOUR(created_at) h, COUNT(*) n FROM cdb_activity_log WHERE $w GROUP BY h", $b) as $r) $byHour[(int) $r->h] = (int) $r->n;
        foreach (sl_rows("SELECT module, verb, COUNT(*) n FROM cdb_activity_log WHERE $w GROUP BY module, verb", $b) as $r) {
            $mods[$r->module] = ($mods[$r->module] ?? 0) + (int) $r->n;
            $verbs[isset($verbs[$r->verb]) ? $r->verb : 'other'] += (int) $r->n;
        }
        foreach (sl_rows("SELECT * FROM cdb_activity_log WHERE user_id = :u AND verb <> 'view' AND $noise ORDER BY id DESC LIMIT 40", [':u' => $uid]) as $r) {
            $recent[] = ['at' => sl_date($r->created_at, 'M j · H:i'), 'ago' => sl_ago($r->created_at), 'verb' => in_array($r->verb, ['create', 'update', 'delete'], true) ? $r->verb : 'other',
                'text' => ucfirst(cdp_activityReadable(trim((string) $r->summary) !== '' ? (string) $r->summary : (string) $r->action_label)), 'mod' => cdp_activityModuleLabel((string) $r->module), 'ref' => (string) ($r->entity_label ?? ''), 'ok' => ($r->outcome ?? 'ok') !== 'failure'];
        }
    }
    arsort($mods);
    $modMax = max(1, (int) (reset($mods) ?: 1));
    $modList = [];
    foreach (array_slice($mods, 0, 8, true) as $k => $n) $modList[] = ['n' => cdp_activityModuleLabel((string) $k), 'c' => $n, 'w' => sl_pct($n, $modMax)];

    // productivity (the same engine as Staff productivity) + team comparison
    $sum = cdp_spSummary($from, $to, []);
    $me = null; $team = $sum['rows'] ?? [];
    foreach ($team as $r) if ((int) $r['user_id'] === $uid) $me = $r;
    $rank = fn(string $k) => $me ? 1 + count(array_filter($team, fn($r) => ($r[$k] ?? 0) > ($me[$k] ?? 0))) : 0;
    $avg = fn(string $k) => $team ? array_sum(array_column($team, $k)) / count($team) : 0;
    $days = cdp_spBuildDays($from, $to, [$uid])[$uid] ?? [];
    $activeDaily = [];
    foreach (array_keys($daily) as $dd) $activeDaily[] = round(($days[$dd]['active_seconds'] ?? 0) / 3600, 2);
    $checkIns = [];
    foreach ($days as $dd => $dy) if (!empty($dy['check_in_time'])) $checkIns[] = (int) date('G', (int) $dy['check_in']) * 60 + (int) date('i', (int) $dy['check_in']);
    $avgIn = $checkIns ? (int) round(array_sum($checkIns) / count($checkIns)) : null;

    // daily chart geometry (SVG 600 x 160)
    $dv = array_values($daily); $dmax = max(1, max($dv)); $n = count($dv); $bw = 600 / max(1, $n);
    $bars = [];
    foreach ($dv as $i => $v) { $h = $v / $dmax * 130; $bars[] = ['x' => round($i * $bw + $bw * .18, 1), 'w' => round($bw * .64, 1), 'y' => round(140 - $h, 1), 'h' => round(max($v ? 2 : 0, $h), 1), 't' => sl_date(array_keys($daily)[$i], 'D M j') . ': ' . $v . ' actions · ' . $activeDaily[$i] . ' h active', 'wk' => in_array(date('N', strtotime(array_keys($daily)[$i])), ['6', '7'], true)]; }
    $amax = max(1, max($activeDaily ?: [0]));
    $line = sl_svgPoints($activeDaily, 600, 130, 10, $amax, $bw / 2);
    $hmax = max(1, max($byHour));
    $hours = [];
    for ($h = 0; $h < 24; $h++) $hours[] = ['h' => sprintf('%02d', $h), 'n' => $byHour[$h], 'p' => sl_pct($byHour[$h], $hmax), 'c' => sl_heatLevel($byHour[$h], $hmax)];
    $vsum = max(1, array_sum($verbs));
    $donut = array_sum($verbs) ? sl_conic([['#16a34a', $verbs['create']], ['#2563eb', $verbs['update']], ['#dc2626', $verbs['delete']], ['#a3a3a3', $verbs['other']]]) : 'conic-gradient(var(--line) 0 100%)';

    // ---------- driver work ----------
    $isDriver = cdp_roleHasFlag($rid, 'is_driver');
    $drv = null;
    if ($isDriver) {
        $drv = ['assigned' => (int) sl_scalar('SELECT COUNT(*) FROM cdb_add_order WHERE is_deleted = 0 AND driver_id = :u', [':u' => $uid]),
            'onroute' => (int) sl_scalar('SELECT COUNT(*) FROM cdb_add_order WHERE is_deleted = 0 AND driver_id = :u AND status_courier IN (7,14)', [':u' => $uid]),
            'month' => (int) sl_scalar('SELECT COUNT(*) FROM cdb_add_order WHERE is_deleted = 0 AND driver_id = :u AND order_date >= :a', [':u' => $uid, ':a' => date('Y-m-01')])];
    }

    // ---------- attendance (office sign-in) ----------
    $att = []; $attSum = ['days' => 0, 'mins' => 0, 'late' => 0, 'avgDist' => 0];
    if ($hrReady && sl_tableExists('cdb_hr_attendance') && ($hrSee || hr_can('attendance_view'))) {
        $late = (string) (function_exists('hr_setting') ? (hr_setting('work_start') ?: '08:00') : '08:00');
        $grace = (int) (function_exists('hr_setting') ? (hr_setting('late_grace_minutes') ?: 15) : 15);
        $dist = [];
        foreach (sl_rows("SELECT a.*, b.name AS branch FROM cdb_hr_attendance a LEFT JOIN cdb_staff_branches b ON b.id = a.branch_id WHERE a.user_id = :u ORDER BY a.work_date DESC, a.id DESC LIMIT 60", [':u' => $uid]) as $r) {
            $in = $r->sign_in_at ? strtotime($r->sign_in_at) : 0;
            $isLate = $in && date('H:i', $in) > date('H:i', strtotime($late) + $grace * 60);
            if ($r->work_date >= $from) { $attSum['days']++; $attSum['mins'] += (int) $r->minutes; if ($isLate) $attSum['late']++; if ($r->distance_m !== null) $dist[] = (int) $r->distance_m; }
            if (count($att) < 14) $att[] = ['date' => sl_date($r->work_date, 'D M j'), 'in' => $in ? date('H:i', $in) : '—', 'out' => $r->sign_out_at ? date('H:i', strtotime($r->sign_out_at)) : ($r->status === 'open' ? 'on duty' : '—'),
                'why' => $r->sign_out_reason ? ucfirst(str_replace('_', ' ', $r->sign_out_reason)) : '', 'mins' => $r->minutes ? sl_spDur((int) $r->minutes * 60) : '—', 'dist' => $r->distance_m !== null ? (int) $r->distance_m . ' m' : '—',
                'branch' => $r->branch ?: '—', 'late' => $isLate, 'status' => ucfirst((string) $r->status)];
        }
        $attSum['avgDist'] = $dist ? (int) round(array_sum($dist) / count($dist)) : 0;
        $attSum['onTime'] = $attSum['days'] ? (int) round(($attSum['days'] - $attSum['late']) / $attSum['days'] * 100) : 0;
    }

    // ---------- leave ----------
    $leave = []; $leaveReq = [];
    if ($hrSee && $emp) {
        foreach (hr_leaveBalances($uid) as $l) if ($l['eligible']) $leave[] = $l + ['pct' => $l['entitlement'] > 0 ? sl_pct(max(0, $l['taken'] + $l['pending']), $l['entitlement'] + $l['adjustments']) : 0];
        foreach (sl_rows('SELECT r.*, t.name AS tname FROM cdb_hr_leave_requests r LEFT JOIN cdb_hr_leave_types t ON t.id = r.leave_type_id WHERE r.user_id = :u ORDER BY r.start_date DESC LIMIT 8', [':u' => $uid]) as $r)
            $leaveReq[] = ['type' => $r->tname ?: 'Leave', 'when' => sl_date($r->start_date, 'M j') . ($r->end_date !== $r->start_date ? ' – ' . sl_date($r->end_date, 'M j') : ''), 'days' => rtrim(rtrim((string) $r->days, '0'), '.'), 'status' => ucfirst(str_replace('_', ' ', (string) $r->status)), 'cls' => $r->status === 'approved' ? 'delivered' : (str_starts_with((string) $r->status, 'pending') ? 'onway' : 'pending'), 'reason' => (string) $r->reason];
    }

    // ---------- pay ----------
    $slips = []; $netTrend = [];
    $paySee = $hrReady && $canMoneyView && ($self || hr_can(['payroll_view', 'salary_view_sensitive']));
    if ($paySee && sl_tableExists('cdb_hr_payslips')) {
        foreach (sl_rows('SELECT p.*, r.period, r.ref, r.status AS run_status, r.period_end FROM cdb_hr_payslips p JOIN cdb_hr_payroll_runs r ON r.id = p.run_id WHERE p.user_id = :u ORDER BY r.period_end DESC LIMIT 12', [':u' => $uid]) as $s) {
            $c = (string) ($s->currency ?: 'GHS');
            $slips[] = ['id' => (int) $s->id, 'period' => $s->period ?: sl_date($s->period_end, 'M Y'), 'gross' => hr_money((int) $s->gross, $c), 'paye' => hr_money((int) $s->paye, $c), 'ssnit' => hr_money((int) $s->ssnit_employee, $c), 'ded' => hr_money((int) $s->other_deductions, $c), 'net' => hr_money((int) $s->net, $c), 'hours' => (int) $s->hours ? (0 + round((int) $s->hours / 100, 1)) . ' h' : '', 'rate' => (int) $s->hourly_rate ? hr_money((int) $s->hourly_rate, $c) : '', 'run' => ucfirst((string) $s->run_status), 'paid' => ucfirst((string) ($s->payment_status ?: 'pending'))];
            $netTrend[] = (int) $s->net / 100;
        }
        $netTrend = array_reverse($netTrend);
    }
    if ($salary && $salary['hourly'] === '—' && $slips && $slips[0]['rate'] !== '') $salary['hourly'] = $slips[0]['rate'] . ' (branch rate, last run)';
    $loans = $paySee && sl_tableExists('cdb_hr_loans') ? sl_rows('SELECT * FROM cdb_hr_loans WHERE user_id = :u ORDER BY id DESC LIMIT 5', [':u' => $uid]) : [];

    // ---------- records ----------
    $docs = $hrSee && sl_tableExists('cdb_hr_documents') ? array_map(fn($r) => ['type' => ucfirst(str_replace('_', ' ', (string) $r->doc_type)), 'title' => $r->title, 'exp' => $r->expiry_date ? sl_date($r->expiry_date, 'M j, Y') : '—', 'cls' => $r->expiry_date && $r->expiry_date < date('Y-m-d') ? 'pending' : ($r->expiry_date && $r->expiry_date < date('Y-m-d', strtotime('+60 day')) ? 'onway' : 'delivered'), 'state' => $r->expiry_date ? ($r->expiry_date < date('Y-m-d') ? 'Expired' : ($r->expiry_date < date('Y-m-d', strtotime('+60 day')) ? 'Expiring' : 'Valid')) : 'No expiry'], sl_rows('SELECT * FROM cdb_hr_documents WHERE user_id = :u ORDER BY created_at DESC LIMIT 12', [':u' => $uid])) : [];
    $training = $hrSee && sl_tableExists('cdb_hr_training_attendees') ? array_map(fn($r) => ['title' => $r->title, 'when' => $r->start_date ? sl_date($r->start_date, 'M j, Y') : '', 'status' => ucfirst((string) $r->status), 'cert' => $r->certificate_expiry ? sl_date($r->certificate_expiry, 'M Y') : ''], sl_rows('SELECT t.title, t.start_date, a.status, a.certificate_expiry FROM cdb_hr_training_attendees a JOIN cdb_hr_trainings t ON t.id = a.training_id WHERE a.user_id = :u ORDER BY t.start_date DESC LIMIT 10', [':u' => $uid])) : [];
    $appraisals = $hrReady && ($self || hr_can(['hr_view', 'performance_manage'])) && sl_tableExists('cdb_hr_appraisals') ? array_map(fn($r) => ['cycle' => $r->cname ?: 'Cycle', 'score' => $r->score !== null ? (float) $r->score : null, 'rating' => ucfirst((string) $r->rating), 'status' => ucfirst((string) $r->status), 'inc' => $r->increment_pct ? rtrim(rtrim((string) $r->increment_pct, '0'), '.') . '%' : ''], sl_rows('SELECT a.*, c.name AS cname FROM cdb_hr_appraisals a LEFT JOIN cdb_hr_appraisal_cycles c ON c.id = a.cycle_id WHERE a.user_id = :u ORDER BY a.id DESC LIMIT 6', [':u' => $uid])) : [];
    $cases = $hrReady && hr_can('hr_view') && !$self && sl_tableExists('cdb_hr_cases') ? array_map(fn($r) => ['title' => $r->title, 'kind' => ucfirst((string) $r->kind), 'sev' => ucfirst((string) $r->severity), 'status' => ucfirst((string) $r->status), 'when' => sl_date($r->opened_at, 'M j, Y')], sl_rows('SELECT * FROM cdb_hr_cases WHERE user_id = :u ORDER BY opened_at DESC LIMIT 6', [':u' => $uid])) : [];
    $history = $hrSee && sl_tableExists('cdb_hr_history') ? array_map(fn($r) => ['kind' => ucfirst(str_replace('_', ' ', (string) $r->kind)), 'when' => sl_date($r->effective_date ?: $r->created_at, 'M j, Y'), 'note' => trim((string) $r->note), 'change' => sl_spHistVal($r->old_value, $paySee) . ' → ' . sl_spHistVal($r->new_value, $paySee)], sl_rows('SELECT * FROM cdb_hr_history WHERE user_id = :u ORDER BY id DESC LIMIT 12', [':u' => $uid])) : [];

    // ---------- access ----------
    $wild = in_array('*', $perms, true);
    $totalActions = (int) sl_scalar('SELECT COUNT(*) FROM cdb_user_module_actions');
    $overrides = array_map(fn($r) => ['name' => $r->description_module ?: $r->action_name, 'code' => $r->action_name, 'on' => (int) $r->permitted === 1], sl_rows('SELECT a.action_name, a.description_module, o.permitted FROM cdb_user_permission_overrides o JOIN cdb_user_module_actions a ON a.id = o.module_action_id WHERE o.user_id = :u ORDER BY o.permitted DESC, a.action_name', [':u' => $uid]));
    $byModule = [];
    foreach (sl_rows('SELECT m.module_name, a.action_name FROM cdb_user_module_actions a JOIN cdb_user_module_permissions m ON m.id = a.module_id') as $r) {
        $k = (string) $r->module_name;
        $byModule[$k] = $byModule[$k] ?? ['n' => $k, 'on' => 0, 'all' => 0];
        $byModule[$k]['all']++;
        if ($wild || in_array($r->action_name, $perms, true)) $byModule[$k]['on']++;
    }
    usort($byModule, fn($a, $b) => strcmp(sl_permModuleInfo($a['n'])[0], sl_permModuleInfo($b['n'])[0]));
    $devices = sl_tableExists('cdb_auth_trusted_devices') ? sl_rows('SELECT * FROM cdb_auth_trusted_devices WHERE user_id = :u AND revoked_at IS NULL AND expires_at > NOW() ORDER BY id DESC LIMIT 5', [':u' => $uid]) : [];
    $logins = $hasLog ? array_map(fn($r) => ['at' => sl_date($r->created_at, 'M j · H:i'), 'ok' => $r->outcome !== 'failure', 'ip' => (string) $r->ip, 'dev' => stripos((string) $r->user_agent, 'mobile') !== false ? 'Phone' : 'Computer'], sl_rows("SELECT created_at, outcome, ip, user_agent FROM cdb_activity_log WHERE user_id = :u AND module = 'auth' ORDER BY id DESC LIMIT 8", [':u' => $uid])) : [];

    $canEdit = $user->cdp_hasPermission('edit_user') && ($managed || $self);
    $canAccess = !$self && $managed && $user->cdp_hasPermission(['view_role_assignment', 'edit_user']);
    $ann = $leave ? array_values(array_filter($leave, fn($l) => stripos($l['name'], 'annual') !== false))[0] ?? $leave[0] : null;

    $kpis = [
        ['i' => 'i-activity', 'l' => 'Actions', 'v' => sl_num($actTotal), 's' => 'last 30 days · ' . sl_num($me['events'] ?? $actTotal) . ' recorded'],
        ['i' => 'i-clock', 'l' => 'Active time', 'v' => sl_spDur((int) ($me['active_seconds'] ?? 0)), 's' => ($me ? number_format((float) $me['avg_hours_day'], 1) : '0') . ' h a day on average'],
        ['i' => 'i-calendar', 'l' => 'Days worked', 'v' => (int) ($me['days_worked'] ?? 0), 's' => $avgIn !== null ? 'usually starts ' . sprintf('%02d:%02d', intdiv($avgIn, 60), $avgIn % 60) : 'no check-ins yet'],
        ['i' => 'i-chart', 'l' => 'Utilisation', 'v' => ($me['utilisation'] ?? 0) . '%', 's' => 'team average ' . round($avg('utilisation'), 1) . '%', 'ring' => (float) ($me['utilisation'] ?? 0)],
        ['i' => 'i-box', 'l' => 'Packages created', 'v' => sl_num($me['packages_added'] ?? 0), 's' => $me ? '#' . $rank('packages_added') . ' of ' . count($team) . ' staff' : 'none yet'],
        ['i' => 'i-edit', 'l' => 'Packages edited', 'v' => sl_num($me['packages_edited'] ?? 0), 's' => number_format((float) ($me['per_hour'] ?? 0), 1) . ' created per active hour'],
    ];
    if ($attSum['days'] || $hrSee) $kpis[] = ['i' => 'i-pin', 'l' => 'Office sign-ins', 'v' => $attSum['days'], 's' => ($attSum['onTime'] ?? 0) . '% on time · ' . sl_spDur($attSum['mins'] * 60)];
    if ($ann) $kpis[] = ['i' => 'i-sun', 'l' => $ann['name'] . ' left', 'v' => rtrim(rtrim(number_format((float) $ann['balance'], 1), '0'), '.') . ' d', 's' => (0 + (float) $ann['taken']) . ' taken · ' . (0 + (float) $ann['pending']) . ' pending · of ' . (0 + (float) ($ann['entitlement'] + $ann['adjustments']))];
    if ($drv) $kpis[] = ['i' => 'i-truck', 'l' => 'Deliveries', 'v' => sl_num($drv['month']), 's' => 'this month · ' . $drv['onroute'] . ' on route now'];

    // performance insights in plain words
    $ins = [];
    if ($me) {
        $ins[] = ['i' => 'i-star', 't' => 'Ranks #' . $rank('active_seconds') . ' of ' . count($team) . ' for active time', 'd' => sl_spDur((int) $me['active_seconds']) . ' vs team average ' . sl_spDur((int) $avg('active_seconds'))];
        $peak = array_search(max($byHour), $byHour, true);
        if (max($byHour) > 0) $ins[] = ['i' => 'i-clock', 't' => 'Busiest hour ' . sprintf('%02d:00–%02d:00', $peak, $peak + 1), 'd' => $byHour[$peak] . ' actions in that hour over 30 days'];
        $topMod = array_key_first($mods);
        if ($topMod !== null) $ins[] = ['i' => 'i-layers', 't' => 'Works mostly in ' . cdp_activityModuleLabel((string) $topMod), 'd' => sl_pct($mods[$topMod], max(1, $actTotal)) . '% of all actions'];
        $wk = array_slice($dv, -7); $pw = array_slice($dv, -14, 7);
        $a1 = array_sum($wk); $a0 = array_sum($pw);
        $ins[] = ['i' => $a1 >= $a0 ? 'i-trendup' : 'i-trend', 't' => 'This week ' . ($a0 ? ($a1 >= $a0 ? '+' : '') . round(($a1 - $a0) / $a0 * 100) . '% vs last week' : $a1 . ' actions'), 'd' => $a1 . ' actions in the last 7 days, ' . $a0 . ' the week before'];
    } else {
        $ins[] = ['i' => 'i-info', 't' => 'No activity in the last 30 days', 'd' => 'Figures fill in once ' . ($u->fname ?: 'this person') . ' starts working in the system'];
    }
    if (($attSum['late'] ?? 0) > 0) $ins[] = ['i' => 'i-alert', 't' => $attSum['late'] . ' late sign-in' . ($attSum['late'] > 1 ? 's' : '') . ' this month', 'd' => 'After the start time plus the grace minutes in HR settings'];
    foreach ($docs as $dc) if ($dc['state'] !== 'Valid' && $dc['state'] !== 'No expiry') { $ins[] = ['i' => 'i-file', 't' => $dc['title'] . ' ' . strtolower($dc['state']), 'd' => 'Expiry ' . $dc['exp']]; break; }

    return [
        'id' => $uid, 'self' => $self, 'managed' => $managed, 'name' => $name, 'first' => $u->fname ?: $name, 'ini' => sl_initials($name), 'avatar' => sl_avatarSrc($u->avatar),
        'username' => $u->username, 'email' => $u->email, 'phone' => (string) $u->phone, 'gender' => ucfirst((string) $u->gender), 'notes' => trim((string) $u->notes),
        'role' => $roleName, 'rid' => $rid, 'badge' => $badge, 'badgeCat' => sl_badgeCatalog(), 'badgeMine' => sl_badgeMap()['user:' . $uid] ?? '', 'depts' => $depts,
        'branch' => $u->name_off ?: ($empP['branch_name'] ?? '') ?: '—', 'status' => $status, 'active' => (int) $u->active, 'online' => $online,
        'seen' => $online ? 'Online now' : ($lastTs ? 'Last seen ' . sl_ago(date('Y-m-d H:i:s', $lastTs)) : 'Never signed in'),
        'where' => $last ? cdp_activityHumanPage(basename((string) $last->endpoint, '.php')) : '', 'joined' => $u->created ? sl_date($u->created, 'M j, Y') : '—', 'tenure' => sl_spTenure($empP['hire_date'] ?? $u->created),
        'lastLogin' => $never ? 'Never' : sl_date($u->lastlogin, 'M j, H:i'), 'lastIp' => (string) $u->lastip, 'pwChanged' => $u->password_changed_at ? sl_ago($u->password_changed_at) : 'never',
        'title' => $empP['job_title'] ?? '', 'empNo' => $empP['employee_no'] ?? '', 'empInfo' => $empInfo, 'salary' => $salary, 'hrReady' => $hrReady, 'hrSee' => $hrSee, 'hasEmp' => (bool) $emp,
        'kpis' => $kpis, 'ins' => $ins, 'bars' => $bars, 'line' => $line, 'dmax' => $dmax, 'amax' => $amax, 'x0' => sl_date($from, 'M j'), 'x1' => sl_date($to, 'M j'), 'hours' => $hours,
        'mods' => $modList, 'verbs' => $verbs, 'vsum' => $vsum, 'donut' => $donut, 'recent' => $recent, 'actTotal' => $actTotal, 'me' => $me, 'teamN' => count($team),
        'compare' => $me ? [
            ['l' => 'Active hours', 'me' => round($me['active_seconds'] / 3600, 1), 'avg' => round($avg('active_seconds') / 3600, 1), 'u' => ' h'],
            ['l' => 'Packages created', 'me' => (int) $me['packages_added'], 'avg' => round($avg('packages_added'), 1), 'u' => ''],
            ['l' => 'Packages edited', 'me' => (int) $me['packages_edited'], 'avg' => round($avg('packages_edited'), 1), 'u' => ''],
            ['l' => 'Days worked', 'me' => (int) $me['days_worked'], 'avg' => round($avg('days_worked'), 1), 'u' => ''],
            ['l' => 'Utilisation', 'me' => (float) $me['utilisation'], 'avg' => round($avg('utilisation'), 1), 'u' => '%'],
            ['l' => 'Created per hour', 'me' => (float) $me['per_hour'], 'avg' => round($avg('per_hour'), 2), 'u' => ''],
        ] : [],
        'drv' => $drv, 'att' => $att, 'attSum' => $attSum, 'leave' => $leave, 'leaveReq' => $leaveReq, 'paySee' => $paySee, 'slips' => $slips,
        'netLine' => count($netTrend) > 1 ? sl_svgPoints($netTrend, 300, 70, 6, max($netTrend) ?: 1) : '', 'loans' => $loans,
        'docs' => $docs, 'training' => $training, 'appraisals' => $appraisals, 'cases' => $cases, 'history' => $history,
        'wild' => $wild, 'permCount' => $wild ? $totalActions : count(array_unique($perms)), 'permTotal' => $totalActions, 'overrides' => $overrides, 'byModule' => array_values($byModule),
        'money' => sl_userSeesMoney($uid, $rid), 'devices' => count($devices), 'logins' => $logins,
        'canEdit' => $canEdit, 'canAccess' => $canAccess, 'canPerms' => $canAccess && $user->cdp_hasPermission('view_role_assignment'), 'canDelete' => !$self && $managed && $user->cdp_hasPermission('delete_user'),
        'canViewAs' => function_exists('cdp_canViewAs') && !$self && $user->cdp_hasPermission('view_as_user') && cdp_canViewAs((int) ($_SESSION['userlevel'] ?? 0), $rid),
        'invited' => $status[0] === 'Invited', 'isDriver' => $isDriver, 'hasLog' => $hasLog,
        'canHr' => $hrReady && hr_can(['hr_view', 'hr_employee_edit']),
    ];
}

/** History values are JSON blobs: show them short; hide money unless allowed. */
function sl_spHistVal($v, bool $money): string
{
    $v = trim((string) $v);
    if ($v === '' || $v === 'null') return '—';
    $j = json_decode($v, true);
    if (!is_array($j)) return mb_strimwidth($v, 0, 40, '…');
    $out = [];
    foreach ($j as $k => $x) {
        if (is_array($x)) continue;
        if (!$money && preg_match('/salary|rate|basic|amount|pay/i', (string) $k)) { $out[] = str_replace('_', ' ', (string) $k) . ' ••••'; continue; }
        if (preg_match('/salary|rate|basic/i', (string) $k) && is_numeric($x)) $x = hr_money((int) $x);
        $out[] = str_replace('_', ' ', (string) $k) . ' ' . $x;
    }
    return mb_strimwidth(implode(', ', $out) ?: '—', 0, 70, '…');
}
