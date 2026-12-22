<?php
/**
 * Phone-only data for the HR & Payroll screens (M-HrHub, M-Payroll, M-Leave) of views/sl/phone/HrmHub.php.
 * The web page hrm.php is filled by JavaScript (dataJs/hrm_hub.js ← ajax/hrm/hrm_ajax.php); the phone screens
 * are server-rendered from the same helpers (helpers/hrm.php, helpers/payroll.php), with the same permission checks.
 * Money comes out of the tables in pesewas.
 */
require_once CDP_ROOT . '/helpers/hr_people.php';

/** GH₵ amount from pesewas: "GH₵1,234.56", or compact "GH₵108.5k" / "GH₵1.2M" for KPI tiles. */
function sl_phGhs($pesewas, bool $compact = false): string
{
    $v = (int) $pesewas;
    $neg = $v < 0 ? '−' : '';
    $a = abs($v) / 100;
    if ($compact && $a >= 1000000) return $neg . 'GH₵' . rtrim(rtrim(number_format($a / 1000000, 2), '0'), '.') . 'M';
    if ($compact && $a >= 10000) return $neg . 'GH₵' . rtrim(rtrim(number_format($a / 1000, 1), '0'), '.') . 'k';
    return $neg . 'GH₵' . number_format($a, $compact ? 0 : 2);
}

/** "15 → 19 Dec" style date span. */
function sl_phSpan(string $from, string $to): string
{
    if ($from === $to) return sl_date($from, 'j M');
    $sameMonth = substr($from, 0, 7) === substr($to, 0, 7);
    return ($sameMonth ? date('j', strtotime($from)) : sl_date($from, 'j M')) . ' → ' . sl_date($to, 'j M');
}

/** 12 tiny sparkline bars from a numeric series (the design's .mx-sp). */
function sl_phSpark(array $series, string $cls = ''): array
{
    $series = array_values(array_map('floatval', $series));
    $series = array_slice(array_pad($series, -12, 0), -12);
    $max = max(1e-9, max(array_map('abs', $series)));
    $out = [];
    foreach ($series as $v) $out[] = ['c' => $cls, 'h' => 'height:' . max(8, (int) round(abs($v) / $max * 100)) . '%'];
    return $out;
}

/** Everything the HR hub screen shows (hr_view or payroll_view). */
function sl_phoneHrmHub(): array
{
    $dash = hr_dashboard();
    $k = $dash['kpi'];
    $money = !empty($dash['can_see_money']);
    $trend = (array) ($dash['payroll_trend'] ?? []);
    $lastRun = $trend ? end($trend) : null;

    // At work now: attendance module (cdb_att_daily, status 'working') when it exists, else today's office sign-ins.
    $atWork = 0; $dueToday = (int) $k['headcount'] - (int) $k['on_leave'];
    if (sl_tableExists('cdb_att_daily')) {
        $atWork = (int) sl_scalar("SELECT COUNT(*) FROM cdb_att_daily WHERE work_date = CURDATE() AND status = 'working'");
    } elseif (sl_tableExists('cdb_hr_attendance')) {
        $atWork = (int) sl_scalar("SELECT COUNT(*) FROM cdb_hr_attendance WHERE work_date = CURDATE() AND status = 'open'");
    }

    $waiting = ['leave' => (int) $k['pending_leave'], 'pay' => (int) $k['pending_changes'], 'loan' => (int) $k['pending_loans'], 'hours' => (int) $k['pending_time']];
    $waitBits = [];
    foreach ($waiting as $kk => $n) if ($n > 0) $waitBits[] = $n . ' ' . $kk;

    // Approvals (second person): draft payroll runs, pending leave, pending changes, pending loans.
    $approvals = [];
    if (hr_can(['payroll_view', 'payroll_approve'])) {
        foreach (hr_runs(6) as $r) if (in_array($r->status, ['draft', 'approved'], true)) {
            $approvals[] = ['kind' => 'run', 'ini' => '', 'icon' => 'dollar', 'title' => 'Payroll ' . sl_date($r->period . '-01', 'M Y'), 'href' => 'hrm.php?view=payroll&run=' . (int) $r->id,
                'sub' => ($r->status === 'draft' ? 'Computed by ' . ($r->prepared_name ?: 'HR') . ' · needs a second person' : 'Approved · waiting to be locked'), 'pill' => $r->status === 'draft' ? ['Draft', 'pending'] : ['Approved', 'delivered']];
        }
    }
    if (hr_can(['leave_approve', 'hr_view'])) {
        foreach (array_slice(array_merge(hr_leaveRequests(['status' => 'pending_manager']), hr_leaveRequests(['status' => 'pending_hr'])), 0, 4) as $r) {
            $approvals[] = ['kind' => 'leave', 'ini' => sl_initials($r->name), 'icon' => '', 'title' => $r->name . ' · ' . $r->type_name, 'href' => 'hrm.php?view=leave',
                'sub' => sl_phSpan($r->start_date, $r->end_date) . ' · ' . rtrim(rtrim((string) $r->days, '0'), '.') . ' working day' . ((float) $r->days == 1 ? '' : 's'), 'pill' => ['Pending', 'pending']];
        }
    }
    if (hr_can(['salary_change', 'salary_approve', 'hr_employee_edit'])) {
        foreach (array_slice(hr_changeRequests('pending'), 0, 4) as $c) {
            $name = cdp_opsUserName((int) $c->user_id);
            $approvals[] = ['kind' => 'change', 'ini' => sl_initials($name), 'icon' => '', 'title' => $name . ' · ' . ['salary' => 'salary change', 'payment' => 'bank / MoMo change', 'profile' => 'profile change'][$c->kind] ?? $c->kind,
                'href' => 'hrm.php?view=approvals', 'sub' => (string) ($c->summary ?: 'Requested by ' . $c->requested_name), 'pill' => [$c->kind === 'profile' ? 'Profile' : 'Pay change', 'sorting']];
        }
    }
    $loans = [];
    if (hr_can(['loan_approve', 'payroll_view'])) {
        foreach (hr_loans(['status' => 'pending']) as $l) {
            $approvals[] = ['kind' => 'loan', 'ini' => sl_initials($l->name), 'icon' => '', 'title' => $l->name . ' · ' . ($l->kind === 'advance' ? 'Salary advance' : 'Staff loan'), 'href' => 'hrm.php?view=loans',
                'sub' => sl_phGhs($l->principal) . ' · repay over ' . (int) $l->months . ' month' . ((int) $l->months === 1 ? '' : 's'), 'pill' => ['Loan', 'sorting']];
        }
        foreach (array_slice(hr_loans(), 0, 5) as $l) {
            $state = ['pending' => ['Waiting for approval', 'requested', (int) $l->principal], 'approved' => ['Approved · not yet disbursed', 'approved', (int) $l->principal],
                'active' => [sl_phGhs($l->principal) . ' · ' . sl_phGhs($l->instalment) . ' a month', 'outstanding', (int) $l->balance],
                'settled' => ['Recovered through payroll', 'repaid', 0], 'rejected' => ['Rejected', 'declined', (int) $l->principal]][$l->status] ?? [ucfirst((string) $l->status), '', (int) $l->balance];
            $loans[] = ['ini' => sl_initials($l->name), 'title' => $l->name . ' · ' . ($l->kind === 'advance' ? 'Salary advance' : 'Staff loan'), 'sub' => $state[0], 'amount' => sl_phGhs($state[2], true), 'note' => $state[1]];
        }
    }

    // Ghana statutory rates in force today.
    $rv = hr_rateValues(hr_today());
    $pct = fn($k, $d) => rtrim(rtrim((string) ($rv[$k] ?? $d), '0'), '.') . '%';
    $rates = [
        ['user', 'Employee SSNIT', $pct('ssnit_employee', '5.5') . ' of basic'], ['warehouse', 'Employer SSNIT', $pct('ssnit_employer', '13')],
        ['shield', 'Tier 1 → SSNIT', $pct('ssnit_tier1', '13.5') . ' of ' . rtrim(rtrim(number_format((float) ($rv['ssnit_employee'] ?? 5.5) + (float) ($rv['ssnit_employer'] ?? 13), 2), '0'), '.') . '%'],
        ['layers', 'Tier 2 → trustee', rtrim(rtrim(number_format(max(0, (float) ($rv['ssnit_employee'] ?? 5.5) + (float) ($rv['ssnit_employer'] ?? 13) - (float) ($rv['ssnit_tier1'] ?? 13.5)), 2), '0'), '.') . '%'],
        ['card', 'PAYE', 'GRA graduated bands · 0–' . $pct('nonresident_rate', '35')], ['card', 'PAYE + SSNIT due', 'by the 15th'],
    ];

    // Needs attention.
    $alerts = (array) ($dash['alerts'] ?? []);
    $contract = array_values(array_filter($alerts, fn($a) => in_array($a['kind'], ['contract', 'probation'], true)));
    $docsA = array_values(array_filter($alerts, fn($a) => $a['kind'] === 'document'));
    $missing = (int) $k['missing_payment'];
    $missingWho = $missing ? (string) sl_scalar("SELECT TRIM(CONCAT(COALESCE(u.fname,''),' ',COALESCE(u.lname,''))) FROM cdb_hr_employees e JOIN cdb_users u ON u.id = e.user_id WHERE e.status = 'active' AND ((e.pay_method = 'bank' AND e.account_last4 IS NULL) OR (e.pay_method = 'momo' AND e.momo_last4 IS NULL)) LIMIT 1", [], '') : '';
    $anomalies = 0;
    try { foreach (hr_insights() as $list) $anomalies += count((array) $list); } catch (Throwable $e) { $anomalies = 0; }

    // Headcount by department, with the biggest first (bars are relative to the biggest).
    $depts = array_map(fn($r) => ['label' => $r->label, 'n' => (int) $r->value], (array) $dash['by_department']);
    $maxDept = max(1, ...array_merge([0], array_column($depts, 'n')));

    return [
        'headcount' => (int) $k['headcount'], 'joiners' => (int) $k['joiners_90'], 'leavers' => (int) $k['leavers_90'],
        'money' => $money, 'cost' => $lastRun ? (float) str_replace(',', '', $lastRun['employer']) * 100 : null,
        'costLabel' => $lastRun ? sl_date($lastRun['label'] . '-01', 'M') . ' · employer cost' : 'no payroll run yet',
        'sparkCost' => sl_phSpark(array_map(fn($t) => (float) str_replace(',', '', $t['gross']), $trend)),
        'sparkHead' => sl_phSpark(array_map(fn($t) => (int) $t['headcount'], $trend)),
        'atWork' => $atWork, 'dueToday' => max(0, $dueToday), 'onLeave' => (int) $k['on_leave'],
        'waiting' => array_sum($waiting), 'waitingText' => $waitBits ? implode(' · ', $waitBits) : 'nothing waiting',
        'depts' => $depts, 'maxDept' => $maxDept, 'approvals' => array_slice($approvals, 0, 6), 'loans' => $loans, 'rates' => $rates,
        'missing' => $missing, 'missingWho' => $missingWho, 'contract' => $contract, 'docsA' => $docsA, 'anomalies' => $anomalies,
        'badges' => ['leave' => (int) $k['pending_leave'], 'payroll' => count(array_filter($approvals, fn($a) => $a['kind'] === 'run'))],
    ];
}

/** One payroll run (M-Payroll), or the list of runs when $runId is 0 / unknown. */
function sl_phoneHrmPayroll(int $runId): array
{
    $runs = hr_runs(24);
    $series = fn(string $col) => sl_phSpark(array_reverse(array_map(fn($r) => (int) $r->$col, array_slice($runs, 0, 12))));
    if ($runId <= 0 && $runs) {
        foreach ($runs as $r) if (in_array($r->status, ['draft', 'approved'], true)) { $runId = (int) $r->id; break; }
        if ($runId <= 0) $runId = (int) $runs[0]->id;
    }
    $run = $runId > 0 ? hr_run($runId) : null;
    $out = ['runs' => $runs, 'run' => $run, 'me' => hr_uid()];
    if (!$run) return $out;
    $slips = hr_payslips($run->id);
    $gross = (int) $run->total_gross; $net = (int) $run->total_net; $paye = (int) $run->total_paye; $ssnit = (int) $run->total_ssnit; $employer = max(0, (int) $run->total_employer - $gross); // total_employer is the whole cost: gross plus contributions
    $empSsnit = 0; $erSsnit = 0; $tier1 = 0; $tier2 = 0; $otherDed = 0; $byMethod = [];
    foreach ($slips as $s) {
        $empSsnit += (int) $s->ssnit_employee; $erSsnit += (int) $s->ssnit_employer; $tier1 += (int) $s->tier1; $tier2 += (int) $s->tier2; $otherDed += (int) $s->other_deductions;
        $byMethod[(string) ($s->pay_method ?: 'cash')] = true;
    }
    $totalCost = $gross + $employer;
    $prev = null;
    foreach ($runs as $r) if ($r->period < $run->period && $r->status === 'locked') { $prev = $r; break; }
    $variance = array_values(array_filter(hr_variance($run->id), fn($v) => !empty($v['reasons'])));
    $reasonText = ['variance' => 'Pay jump', 'new_joiner' => 'New joiner', 'leaver' => 'Leaver', 'missing_this_month' => 'Missing', 'missing_payment' => 'Missing', 'no_payment' => 'Missing', 'negative_net' => 'Net below floor', 'min_wage' => 'Below minimum wage'];
    $flagged = [];
    foreach ($variance as $v) {
        $r0 = (string) ($v['reasons'][0] ?? '');
        $why = [];
        if ($v['change_pct'] !== null && in_array('variance', $v['reasons'], true)) $why[] = 'Net ' . ($v['change_pct'] >= 0 ? 'up ' : 'down ') . abs((float) $v['change_pct']) . '%';
        foreach ($v['reasons'] as $rs) if ($rs !== 'variance') $why[] = str_replace('_', ' ', ucfirst($rs));
        $flagged[] = ['ini' => sl_initials((string) $v['name']), 'name' => (string) $v['name'], 'sub' => implode(' · ', $why) ?: 'Needs a look', 'net' => sl_phGhs((int) round((float) str_replace(',', '', $v['net']) * 100), true),
            'pill' => [$reasonText[$r0] ?? ucfirst(str_replace('_', ' ', $r0)), str_contains($r0, 'missing') || $r0 === 'negative_net' ? 'overdue' : 'pending']];
    }
    $dueDay = date('15 M Y', strtotime(date('Y-m-01', strtotime($run->period_end)) . ' +1 month'));
    $preparedBy = $run->prepared_by ? cdp_opsUserName((int) $run->prepared_by) : '';
    $methods = array_keys($byMethod);
    sort($methods);
    $out += ['slips' => $slips, 'gross' => $gross, 'net' => $net, 'paye' => $paye, 'ssnit' => $ssnit, 'employer' => $employer, 'empSsnit' => $empSsnit, 'erSsnit' => $erSsnit, 'tier1' => $tier1, 'tier2' => $tier2, 'otherDed' => $otherDed,
        'totalCost' => $totalCost, 'flagged' => $flagged, 'dueDay' => $dueDay, 'preparedBy' => $preparedBy, 'methods' => $methods,
        'canApprove' => hr_can('payroll_approve') && (int) $run->prepared_by !== hr_uid() && $run->status === 'draft',
        'canLock' => hr_can('payroll_lock') && $run->status === 'approved', 'canPrepare' => hr_can('payroll_prepare'),
        'fx' => $run->fx_usd ? hr_fromPesewas($run->fx_usd) : '', 'sparkNet' => $series('total_net'), 'sparkGross' => $series('total_gross'), 'sparkPaye' => $series('total_paye'), 'sparkSsnit' => $series('total_ssnit')];
    return $out;
}

/** The leave screen (M-Leave): waiting requests, who is off today, balances, types and holidays. */
function sl_phoneHrmLeave(bool $canDecide): array
{
    $me = hr_uid();
    $today = hr_today();
    $pending = [];
    if ($canDecide) {
        $pending = array_merge(hr_leaveRequests(['status' => 'pending_manager']), hr_leaveRequests(['status' => 'pending_hr']));
    } else {
        $pending = array_merge(hr_leaveRequests(['status' => 'pending_manager', 'manager_id' => $me]), hr_leaveRequests(['status' => 'pending_hr', 'manager_id' => $me]));
    }
    usort($pending, fn($a, $b) => strcmp($a->start_date, $b->start_date));
    $balanceCache = [];
    $leftAfter = function (int $uid, int $typeId, float $days) use (&$balanceCache): string {
        if (!isset($balanceCache[$uid])) $balanceCache[$uid] = hr_leaveBalances($uid);
        foreach ($balanceCache[$uid] as $b) if ($b['type_id'] === $typeId) {
            // pending requests are already deducted from the balance; show what stays after this one is approved
            return rtrim(rtrim(number_format((float) $b['balance'], 1), '0'), '.') . ' of ' . rtrim(rtrim(number_format((float) $b['entitlement'] + (float) $b['adjustments'], 1), '0'), '.');
        }
        return '—';
    };
    $requests = [];
    foreach (array_slice($pending, 0, 12) as $r) {
        $docs = sl_tableExists('cdb_hr_documents') ? sl_rows("SELECT id, title FROM cdb_hr_documents WHERE user_id = :u AND doc_type IN ('medical','sick_note','leave') ORDER BY id DESC LIMIT 1", [':u' => (int) $r->user_id]) : [];
        $requests[] = ['id' => (int) $r->id, 'ini' => sl_initials($r->name), 'name' => $r->name, 'dept' => (string) ($r->department_name ?: ''), 'type' => $r->type_name, 'paid' => (int) $r->paid,
            'status' => $r->status === 'pending_hr' ? 'Pending HR' : 'Pending manager', 'dates' => sl_phSpan($r->start_date, $r->end_date), 'days' => rtrim(rtrim((string) $r->days, '0'), '.'),
            'left' => $leftAfter((int) $r->user_id, (int) $r->leave_type_id, (float) $r->days), 'reason' => trim((string) $r->reason), 'doc' => $docs ? ['id' => (int) $docs[0]->id, 'title' => $docs[0]->title] : null,
            'uid' => (int) $r->user_id, 'mine' => (int) $r->user_id === $me];
    }
    $onToday = hr_leaveRequests(['status' => 'approved', 'from' => $today, 'to' => $today]);
    $takenYear = (float) sl_scalar("SELECT COALESCE(SUM(days),0) FROM cdb_hr_leave_requests WHERE status = 'approved' AND YEAR(start_date) = YEAR(CURDATE())");

    // Annual leave balances per active employee, and the liability (unused annual days × daily basic pay).
    $annualType = sl_row("SELECT * FROM cdb_hr_leave_types WHERE active = 1 AND (code = 'ANNUAL' OR name LIKE '%annual%') ORDER BY id LIMIT 1");
    $balances = []; $liability = 0; $canSeeMoney = hr_can(['salary_view_sensitive', 'payroll_view']);
    if ($annualType && $canDecide) {
        $days = max(1, (int) hr_setting('fixed_working_days') ?: 22);
        foreach (sl_rows("SELECT e.user_id, e.basic_salary, e.salary_currency, e.pay_type, TRIM(CONCAT(COALESCE(u.fname,''),' ',COALESCE(u.lname,''))) name FROM cdb_hr_employees e JOIN cdb_users u ON u.id = e.user_id WHERE e.status = 'active' ORDER BY u.fname LIMIT 60") as $e) {
            foreach (hr_leaveBalances((int) $e->user_id) as $b) if ($b['type_id'] === (int) $annualType->id && $b['eligible']) {
                $ent = (float) $b['entitlement'] + (float) $b['adjustments'];
                $balances[] = ['name' => $e->name, 'left' => (float) $b['balance'], 'of' => $ent, 'pct' => $ent > 0 ? (int) round(max(0, (float) $b['balance']) / $ent * 100) : 0];
                if ($e->pay_type === 'salary' && ($e->salary_currency ?: 'GHS') === 'GHS') $liability += (int) round((int) $e->basic_salary / $days * max(0, (float) $b['balance']));
            }
        }
        usort($balances, fn($a, $b) => $a['pct'] <=> $b['pct']);
    }
    $types = sl_rows("SELECT * FROM cdb_hr_leave_types WHERE active = 1 ORDER BY id");
    $holidays = sl_rows("SELECT * FROM cdb_hr_holidays WHERE holiday_date >= CURDATE() ORDER BY holiday_date LIMIT 5");
    $myBalances = hr_employeeRow($me) ? hr_leaveBalances($me) : [];
    return ['requests' => $requests, 'pendingN' => count($pending), 'onToday' => count($onToday), 'onTodayNames' => array_map(fn($r) => $r->name, array_slice($onToday, 0, 3)),
        'liability' => $liability, 'canSeeMoney' => $canSeeMoney && $canDecide, 'takenYear' => $takenYear, 'balances' => $balances, 'types' => $types, 'holidays' => $holidays, 'myBalances' => $myBalances,
        'canDecide' => $canDecide, 'me' => $me];
}
