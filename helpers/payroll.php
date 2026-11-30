<?php
// *************************************************************************
// *                                                                       *
// * Swiftlane - Integrated Web Shipping System                            *
// * Copyright (c) iSolveAfrica Ltd. All rights reserved.                  *
// *                                                                       *
// *************************************************************************

/**
 * HR & Payroll — payroll side: effective-dated rates, runs (compute ->
 * variance -> approve by a different person -> lock -> reverse), retro
 * arrears, payslips, bank / MoMo payment files, statutory returns (GRA PAYE,
 * SSNIT, Tier 2), GL journal, HR reports and the dashboard figures.
 * The arithmetic is in helpers/payroll_engine.php.
 */

require_once __DIR__ . '/hrm.php';

// ---------------------------------------------------------------------------
// Rates for a date
// ---------------------------------------------------------------------------

if (!function_exists('hr_ratesFor')) {

    /** Raw statutory values valid on $date: rate_key => value (string). */
    function hr_rateValues($date)
    {
        $rows = cdp_opsQ("SELECT rate_key, value, effective_from, effective_to FROM cdb_hr_statutory_rates");
        $out = [];
        foreach (hr_pickEffective(array_map(function ($r) { return (array) $r; }, $rows), $date, 'rate_key') as $r) {
            $out[$r['rate_key']] = (string) $r['value'];
        }
        return $out;
    }

    /** Engine rate array for a period date. */
    function hr_ratesFor($date)
    {
        $v = hr_rateValues($date);
        $pct = function ($k, $d = '0') use ($v) { return hr_pctToBp($v[$k] ?? $d); };
        $money = function ($k, $d = '0') use ($v) { return hr_toPesewas($v[$k] ?? $d); };
        $bands = hr_bandsFor(array_map(function ($r) { return (array) $r; }, cdp_opsQ("SELECT effective_from, effective_to, seq, band_width, rate_bp FROM cdb_hr_tax_bands")), $date);
        $minWageDaily = $money('min_wage_daily');
        $days = (int) hr_setting('fixed_working_days') ?: 22;
        return [
            'bands' => $bands,
            'ssnit_employee_bp' => $pct('ssnit_employee', '5.5'), 'ssnit_employer_bp' => $pct('ssnit_employer', '13'), 'ssnit_tier1_bp' => $pct('ssnit_tier1', '13.5'),
            'ssnit_max_insurable' => $money('ssnit_max_insurable'), 'ssnit_min_insurable' => $money('ssnit_min_insurable'),
            'tier3_relief_cap_bp' => $pct('tier3_relief_cap', '16.5'), 'nonresident_bp' => $pct('nonresident_rate', '25'),
            'overtime_threshold_bp' => $pct('overtime_threshold', '50'), 'overtime_low_bp' => $pct('overtime_low_rate', '5'), 'overtime_high_bp' => $pct('overtime_high_rate', '10'),
            'overtime_junior_annual_cap' => $money('overtime_junior_cap'),
            'bonus_threshold_bp' => $pct('bonus_threshold', '15'), 'bonus_bp' => $pct('bonus_rate', '5'),
            'casual_mode' => $v['casual_mode'] ?? 'paye', 'casual_bp' => $pct('casual_rate'),
            'net_floor' => hr_toPesewas(hr_setting('net_floor')), 'deduction_cap_bp' => hr_pctToBp(hr_setting('deduction_cap_pct')),
            'min_wage_monthly' => $minWageDaily * $days,
            '_relief_cfg' => [
                'marriage' => $money('relief_marriage'), 'child_education' => $money('relief_child'), 'child_max' => (int) ($v['relief_child_max'] ?? 3),
                'aged_dependant' => $money('relief_aged'), 'aged_max' => (int) ($v['relief_aged_max'] ?? 2), 'old_age' => $money('relief_old_age'),
                'disability_bp' => $pct('relief_disability'),
            ],
        ];
    }

    function hr_statutoryRates()
    {
        return cdp_opsQ("SELECT * FROM cdb_hr_statutory_rates ORDER BY rate_key, effective_from DESC");
    }

    function hr_saveStatutoryRate(array $in)
    {
        $key = preg_replace('/[^a-z0-9_]/', '', (string) ($in['rate_key'] ?? ''));
        $from = hr_date($in['effective_from'] ?? '');
        $val = trim((string) ($in['value'] ?? ''));
        if ($key === '' || !$from || $val === '') {
            return ['ok' => false, 'error' => 'Key, value and effective date are required.'];
        }
        $existing = cdp_opsOne("SELECT * FROM cdb_hr_statutory_rates WHERE rate_key = :k ORDER BY effective_from DESC LIMIT 1", [':k' => $key]);
        $unit = (string) ($in['unit'] ?? ($existing->unit ?? 'pct'));
        if ($unit !== 'text' && !preg_match('/^\d+(\.\d+)?$/', $val)) {
            return ['ok' => false, 'error' => 'Value must be a number.'];
        }
        $label = trim((string) ($in['label'] ?? '')) ?: ($existing->label ?? $key);
        $same = cdp_opsOne("SELECT * FROM cdb_hr_statutory_rates WHERE rate_key = :k AND effective_from = :f", [':k' => $key, ':f' => $from]);
        if ($same) {
            $r = cdp_opsX("UPDATE cdb_hr_statutory_rates SET value = :v, label = :l, note = :n, updated_by = :by, updated_at = :t WHERE id = :id",
                [':v' => $val, ':l' => $label, ':n' => mb_substr((string) ($in['note'] ?? $same->note), 0, 190), ':by' => hr_uid(), ':t' => hr_now(), ':id' => $same->id]);
        } else {
            // a new effective-dated row closes the previous open row the day before
            cdp_opsX("UPDATE cdb_hr_statutory_rates SET effective_to = DATE_SUB(:f, INTERVAL 1 DAY) WHERE rate_key = :k AND effective_from < :f AND (effective_to IS NULL OR effective_to >= :f)",
                [':k' => $key, ':f' => $from]);
            $r = cdp_opsX("INSERT INTO cdb_hr_statutory_rates (rate_key, label, value, unit, effective_from, effective_to, note, updated_by, updated_at) VALUES (:k, :l, :v, :u, :f, NULL, :n, :by, :t)",
                [':k' => $key, ':l' => $label, ':v' => $val, ':u' => $unit, ':f' => $from, ':n' => mb_substr((string) ($in['note'] ?? ''), 0, 190), ':by' => hr_uid(), ':t' => hr_now()]);
        }
        hr_audit('rates', 'update', "Statutory rate {$key} = {$val} from {$from}", 'hr_rate', $key, ['old' => $existing ? $existing->value : null, 'new' => $val, 'from' => $from]);
        return ['ok' => $r['ok'], 'message' => 'Rate saved.'];
    }

    function hr_bandTables()
    {
        $out = [];
        foreach (cdp_opsQ("SELECT * FROM cdb_hr_tax_bands ORDER BY effective_from DESC, seq") as $b) {
            $k = $b->table_code;
            if (!isset($out[$k])) {
                $out[$k] = ['table_code' => $k, 'effective_from' => $b->effective_from, 'effective_to' => $b->effective_to, 'note' => $b->note, 'bands' => []];
            }
            $out[$k]['bands'][] = ['seq' => (int) $b->seq, 'width' => $b->band_width === null ? null : hr_fromPesewas($b->band_width), 'rate' => hr_fromPesewas($b->rate_bp)];
        }
        return array_values($out);
    }

    /** Replace / create a whole band table. $bands: [[width|'' (rest), rate%], ...] */
    function hr_saveBandTable(array $in)
    {
        $code = strtoupper(preg_replace('/[^A-Za-z0-9_]/', '', (string) ($in['table_code'] ?? '')));
        $from = hr_date($in['effective_from'] ?? '');
        $to = hr_date($in['effective_to'] ?? '');
        $bands = is_array($in['bands'] ?? null) ? $in['bands'] : cdp_opsDecode($in['bands'] ?? '', []);
        if ($code === '' || !$from || !$bands) {
            return ['ok' => false, 'error' => 'Table code, effective date and at least one band are required.'];
        }
        $rows = [];
        foreach (array_values($bands) as $i => $b) {
            $w = trim((string) ($b['width'] ?? $b[0] ?? ''));
            $rate = trim((string) ($b['rate'] ?? $b[1] ?? ''));
            if (!preg_match('/^\d+(\.\d+)?$/', $rate)) {
                return ['ok' => false, 'error' => 'Band ' . ($i + 1) . ': rate must be a number.'];
            }
            if ($w === '' && $i !== count($bands) - 1) {
                return ['ok' => false, 'error' => 'Only the last band can be "the rest".'];
            }
            $rows[] = [$i + 1, $w === '' ? null : hr_toPesewas($w), hr_pctToBp($rate)];
        }
        $old = cdp_opsQ("SELECT seq, band_width, rate_bp FROM cdb_hr_tax_bands WHERE table_code = :c ORDER BY seq", [':c' => $code]);
        cdp_opsX("DELETE FROM cdb_hr_tax_bands WHERE table_code = :c", [':c' => $code]);
        foreach ($rows as $r) {
            cdp_opsX("INSERT INTO cdb_hr_tax_bands (table_code, effective_from, effective_to, seq, band_width, rate_bp, note, updated_by, updated_at) VALUES (:c, :f, :t, :s, :w, :r, :n, :by, :now)",
                [':c' => $code, ':f' => $from, ':t' => $to, ':s' => $r[0], ':w' => $r[1], ':r' => $r[2], ':n' => mb_substr((string) ($in['note'] ?? ''), 0, 190), ':by' => hr_uid(), ':now' => hr_now()]);
        }
        hr_audit('rates', 'update', "PAYE band table {$code} saved (from {$from})", 'hr_tax_bands', $code, ['old' => $old, 'new' => $rows]);
        return ['ok' => true, 'message' => 'Band table saved.'];
    }

    function hr_basicOn($userId, $date, $emp)
    {
        // latest salary history on or before $date; the current value applies otherwise
        $h = cdp_opsOne("SELECT new_value FROM cdb_hr_history WHERE user_id = :u AND kind = 'salary' AND effective_date <= :d ORDER BY effective_date DESC, id DESC LIMIT 1",
            [':u' => (int) $userId, ':d' => $date]);
        $later = cdp_opsOne("SELECT old_value FROM cdb_hr_history WHERE user_id = :u AND kind = 'salary' AND effective_date > :d ORDER BY effective_date ASC, id ASC LIMIT 1",
            [':u' => (int) $userId, ':d' => $date]);
        $v = ['basic_salary' => (int) $emp->basic_salary, 'hourly_rate' => (int) $emp->hourly_rate, 'daily_rate' => (int) $emp->daily_rate];
        if ($later) {
            foreach (cdp_opsDecode($later->old_value, []) as $k => $x) {
                if (isset($v[$k])) {
                    $v[$k] = (int) $x;
                }
            }
        } elseif ($h) {
            foreach (cdp_opsDecode($h->new_value, []) as $k => $x) {
                if (isset($v[$k])) {
                    $v[$k] = (int) $x;
                }
            }
        }
        return $v;
    }
}

// ---------------------------------------------------------------------------
// Runs
// ---------------------------------------------------------------------------

if (!function_exists('hr_runs')) {

    function hr_runs($limit = 36)
    {
        return cdp_opsQ("SELECT r.*, g.name pay_group_name, TRIM(CONCAT(COALESCE(p.fname,''),' ',COALESCE(p.lname,''))) prepared_name,
                                TRIM(CONCAT(COALESCE(a.fname,''),' ',COALESCE(a.lname,''))) approved_name
                         FROM cdb_hr_payroll_runs r LEFT JOIN cdb_hr_pay_groups g ON g.id = r.pay_group_id
                         LEFT JOIN cdb_users p ON p.id = r.prepared_by LEFT JOIN cdb_users a ON a.id = r.approved_by
                         ORDER BY r.period DESC, r.id DESC LIMIT " . (int) $limit);
    }

    function hr_run($id)
    {
        return cdp_opsOne("SELECT r.*, g.name pay_group_name FROM cdb_hr_payroll_runs r LEFT JOIN cdb_hr_pay_groups g ON g.id = r.pay_group_id WHERE r.id = :id", [':id' => (int) $id]);
    }

    function hr_runCreate(array $in)
    {
        $period = (string) ($in['period'] ?? '');
        if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $period)) {
            return ['ok' => false, 'errors' => ['period' => 'Choose the month (YYYY-MM).']];
        }
        $group = (int) ($in['pay_group_id'] ?? 0) ?: null;
        if ((int) cdp_opsVal("SELECT COUNT(*) FROM cdb_hr_payroll_runs WHERE period = :p AND COALESCE(pay_group_id,0) = :g AND status <> 'reversed'", [':p' => $period, ':g' => (int) $group]) > 0) {
            return ['ok' => false, 'error' => 'A run for this month and pay group already exists. Open it, or reverse it first.'];
        }
        $start = $period . '-01';
        $end = date('Y-m-t', strtotime($start));
        $fx = hr_toPesewas(($in['fx_usd'] ?? '') !== '' ? $in['fx_usd'] : hr_setting('usd_rate'));
        $ref = 'PR-' . str_replace('-', '', $period) . '-' . ($group ?: 'ALL') . '-' . substr(bin2hex(random_bytes(2)), 0, 3);
        $r = cdp_opsX("INSERT INTO cdb_hr_payroll_runs (ref, period, period_start, period_end, pay_group_id, status, fx_usd, notes, prepared_by, prepared_at, created_at)
                       VALUES (:ref, :p, :s, :e, :g, 'draft', :fx, :notes, :by, :n, :n)",
            [':ref' => strtoupper($ref), ':p' => $period, ':s' => $start, ':e' => $end, ':g' => $group, ':fx' => $fx, ':notes' => mb_substr((string) ($in['notes'] ?? ''), 0, 255), ':by' => hr_uid(), ':n' => hr_now()]);
        if (!$r['ok']) {
            return ['ok' => false, 'error' => 'Run not created: ' . $r['error']];
        }
        hr_audit('payroll', 'create', "Payroll run {$ref} created for {$period}", 'hr_run', $r['id']);
        $c = hr_runCompute($r['id']);
        return ['ok' => true, 'id' => $r['id'], 'message' => 'Run created and computed: ' . ($c['headcount'] ?? 0) . ' employees.'];
    }

    /** Employees in a run (pay group match; default group for those without one). */
    function hr_runEmployees($run)
    {
        $defaultGroup = (int) hr_setting('default_pay_group');
        $rows = cdp_opsQ(hr_employeeSql() . " WHERE (e.status = 'active' OR (e.status = 'exited' AND e.exit_date >= :s)) AND (e.hire_date IS NULL OR e.hire_date <= :e) ORDER BY u.fname",
            [':s' => $run->period_start, ':e' => $run->period_end]);
        if (!$run->pay_group_id) {
            return $rows;
        }
        return array_values(array_filter($rows, function ($e) use ($run, $defaultGroup) {
            return (int) ($e->pay_group_id ?: $defaultGroup) === (int) $run->pay_group_id;
        }));
    }

    /** Builds the engine input for one employee in a run. */
    function hr_buildInput($e, $run, array $rates)
    {
        $from = $run->period_start;
        $to = $run->period_end;
        $fx = (int) $run->fx_usd ?: hr_toPesewas(hr_setting('usd_rate'));
        $conv = function ($amount, $cur) use ($fx) { return $cur === 'USD' ? hr_ratio($amount, $fx, 100) : (int) $amount; };
        $pay = hr_basicOn($e->user_id, $to, $e);
        $cur = $e->salary_currency ?: 'GHS';
        $hol = hr_holidays($from, $to);
        $sched = hr_setting('working_days_mode') === 'fixed' ? max(1, (int) hr_setting('fixed_working_days')) : hr_workingDays($from, $to, $hol);
        $in = ['pay_type' => $e->pay_type, 'resident' => $e->residency !== 'non_resident', 'junior' => (bool) $e->is_junior, 'ssnit_exempt' => (bool) $e->ssnit_exempt,
            'casual' => $e->contract_type === 'casual', 'tier3_employee_bp' => (int) $e->tier3_employee_bp, 'tier3_employer_bp' => (int) $e->tier3_employer_bp,
            'earnings' => [], 'deductions' => [], 'has_payment_details' => $e->pay_method === 'cash' || ($e->pay_method === 'bank' ? !empty($e->account_last4) : !empty($e->momo_last4))];
        $basic = $conv($pay['basic_salary'], $cur);
        $in['basic'] = $basic;
        $in['annual_basic'] = $basic * 12;

        // proration: joiners, leavers, unpaid leave
        if ($e->pay_type === 'salary') {
            $startW = $from;
            $endW = $to;
            if (hr_setting('prorate_joiners') === '1') {
                if ($e->hire_date && $e->hire_date > $from) {
                    $startW = $e->hire_date;
                }
                if ($e->exit_date && $e->exit_date < $to) {
                    $endW = $e->exit_date;
                }
            }
            $worked = ($startW !== $from || $endW !== $to) ? hr_workingDays($startW, $endW, $hol) : $sched;
            if (hr_setting('prorate_unpaid_leave') === '1') {
                $worked -= hr_unpaidDays($e->user_id, $startW, $endW);
            }
            if ($worked < $sched) {
                $in['prorate_num'] = max(0, $worked);
                $in['prorate_den'] = $sched;
            }
        }
        // hours (hourly) / days (daily)
        $hoursTotal = 0;
        $otTotal = 0;
        $rateShown = 0;
        if ($e->pay_type === 'hourly') {
            $lines = [];
            foreach (hr_hoursFor($e->user_id, $from, $to) as $branch => $h) {
                $rt = hr_rateFor($e->user_id, $branch ?: (int) $e->branch_id, $to, $e);
                $rate = $conv($rt[0], $rt[1]);
                $label = $branch ? (string) cdp_opsVal("SELECT name FROM cdb_staff_branches WHERE id = :b", [':b' => $branch], 'Branch') : 'Hours';
                $lines[] = [$label . ($rt[1] === 'USD' ? ' (USD ' . hr_fromPesewas($rt[0]) . '/h)' : ''), $h[0], $rate, $h[1], $rt[2]];
                $hoursTotal += $h[0];
                $otTotal += $h[1];
                $rateShown = $rate;
            }
            if (!$lines) {
                $lines[] = ['No approved hours', 0, $conv($pay['hourly_rate'], $cur), 0, 15000];
            }
            $in['hour_lines'] = $lines;
            $in['hourly_rate'] = $rateShown ?: $conv($pay['hourly_rate'], $cur);
        } elseif ($e->pay_type === 'daily') {
            $in['daily_rate'] = $conv($pay['daily_rate'], $cur);
            $days = (int) cdp_opsVal("SELECT COUNT(DISTINCT work_date) FROM cdb_hr_timesheets WHERE user_id = :u AND status = 'approved' AND work_date BETWEEN :f AND :t AND hours > 0",
                [':u' => $e->user_id, ':f' => $from, ':t' => $to]);
            $in['days'] = $days;
        } else {
            $hpd = max(1, (int) hr_setting('hours_per_day'));
            $in['hourly_rate'] = hr_ratio($basic, 1, max(1, $sched) * $hpd);
            // approved overtime timesheets of salaried staff
            $ot = (int) cdp_opsVal("SELECT COALESCE(SUM(overtime_hours),0) FROM cdb_hr_timesheets WHERE user_id = :u AND status = 'approved' AND work_date BETWEEN :f AND :t",
                [':u' => $e->user_id, ':f' => $from, ':t' => $to]);
            if ($ot > 0) {
                $in['overtime_hours'] = $ot;
                $in['overtime_multiplier_bp'] = hr_pctToBp(hr_setting('default_ot_multiplier')) * 100;
                $otTotal = $ot;
            }
        }
        // recurring elements effective in the period
        foreach (cdp_opsQ("SELECT ee.amount, ee.pct_bp, el.* FROM cdb_hr_employee_elements ee JOIN cdb_hr_pay_elements el ON el.id = ee.element_id
                           WHERE ee.user_id = :u AND el.active = 1 AND ee.effective_from <= :t AND (ee.effective_to IS NULL OR ee.effective_to >= :f)", [':u' => $e->user_id, ':f' => $from, ':t' => $to]) as $x) {
            $amt = $x->calc === 'pct_basic' ? hr_pctOf($basic, (int) $x->pct_bp) : $conv((int) $x->amount, $cur);
            if ($x->kind === 'earning') {
                $in['earnings'][] = [$x->code, $x->name, $amt, (int) $x->taxable_bp, (bool) $x->pensionable, $x->category];
            } else {
                $in['deductions'][] = [$x->code, $x->name, $amt, (int) $x->priority];
            }
        }
        // one-off inputs for this run
        foreach (cdp_opsQ("SELECT i.*, el.taxable_bp, el.pensionable, el.priority FROM cdb_hr_run_inputs i LEFT JOIN cdb_hr_pay_elements el ON el.id = i.element_id
                           WHERE i.run_id = :r AND i.user_id = :u", [':r' => $run->id, ':u' => $e->user_id]) as $x) {
            if ($x->kind === 'earning') {
                if ($x->category === 'overtime' && (int) $x->hours > 0 && (int) $x->amount === 0) {
                    $x->amount = hr_ratio(hr_pctOf((int) ($in['hourly_rate'] ?? 0), hr_pctToBp(hr_setting('default_ot_multiplier')) * 100), (int) $x->hours, 100);
                    $otTotal += (int) $x->hours;
                }
                $in['earnings'][] = [$x->code, $x->name . ($x->note ? ' — ' . $x->note : ''), (int) $x->amount, $x->taxable_bp === null ? 10000 : (int) $x->taxable_bp, (bool) $x->pensionable, $x->category];
            } else {
                $in['deductions'][] = [$x->code, $x->name, (int) $x->amount, $x->priority === null ? 30 : (int) $x->priority];
            }
        }
        // loans and advances
        foreach (cdp_opsQ("SELECT * FROM cdb_hr_loans WHERE user_id = :u AND status = 'active' AND balance > 0 AND (start_period IS NULL OR start_period <= :p)", [':u' => $e->user_id, ':p' => $run->period]) as $l) {
            $in['deductions'][] = [$l->kind === 'advance' ? 'ADV_RECOVERY' : 'LOAN', ($l->kind === 'advance' ? 'Salary advance' : 'Loan') . ' #' . $l->id, min((int) $l->instalment, (int) $l->balance), $l->kind === 'advance' ? 10 : 20, $l->id];
        }
        // reliefs
        $age = $e->date_of_birth ? (int) date_diff(date_create($e->date_of_birth), date_create($to))->y : 0;
        $annual = hr_annualReliefs($rates['_relief_cfg'], ['married' => $e->marital_status === 'married', 'has_responsibility' => (int) $e->dependants > 0,
            'children' => (int) $e->children, 'aged_dependants' => (int) $e->aged_dependants, 'age' => $age, 'disabled' => (bool) $e->disabled, 'annual_assessable' => $basic * 12]);
        $in['reliefs_monthly'] = intdiv($annual, 12);
        // bonus already paid this year (for the 15 % threshold)
        $in['bonus_ytd'] = (int) cdp_opsVal("SELECT COALESCE(SUM(s.bonus),0) FROM cdb_hr_payslips s JOIN cdb_hr_payroll_runs r ON r.id = s.run_id
                                             WHERE s.user_id = :u AND r.status = 'locked' AND r.period LIKE :y AND r.period < :p", [':u' => $e->user_id, ':y' => substr($run->period, 0, 4) . '%', ':p' => $run->period]);
        $in['annual_income_estimate'] = $basic * 12;
        $in['_meta'] = ['hours' => $hoursTotal, 'ot_hours' => $otTotal, 'hourly_rate' => (int) ($in['hourly_rate'] ?? 0)];
        return $in;
    }

    function hr_runCompute($runId)
    {
        $run = hr_run($runId);
        if (!$run || !in_array($run->status, ['draft', 'rejected'], true)) {
            return ['ok' => false, 'error' => 'Only draft or rejected runs can be computed. Locked runs are read-only.'];
        }
        hr_syncShifts($run->period_start, $run->period_end);
        $rates = hr_ratesFor($run->period_end);
        if (!$rates['bands']) {
            return ['ok' => false, 'error' => 'No PAYE band table is effective for ' . $run->period_end . ' (Settings > Tax bands).'];
        }
        cdp_opsX("DELETE FROM cdb_hr_payslips WHERE run_id = :r", [':r' => $run->id]);
        $tot = ['n' => 0, 'gross' => 0, 'net' => 0, 'paye' => 0, 'ssnit' => 0, 'er' => 0, 'flag' => 0];
        $critical = ['zero_or_negative_net', 'below_minimum_wage', 'below_net_floor'];
        foreach (hr_runEmployees($run) as $e) {
            $in = hr_buildInput($e, $run, $rates);
            $meta = $in['_meta'];
            unset($in['_meta']);
            $loanMap = [];
            foreach ($in['deductions'] as $i => $d) {
                if (isset($d[4])) {
                    $loanMap[$d[1]] = $d[4];
                    unset($in['deductions'][$i][4]);
                }
            }
            $c = hr_calculate($in, $rates);
            $c['loans'] = $loanMap;
            $flags = $c['flags'];
            if (array_intersect($flags, $critical)) {
                $tot['flag']++;
            }
            cdp_opsX("INSERT INTO cdb_hr_payslips (run_id, user_id, employee_no, employee_name, department_id, branch_id, cost_centre, pay_type, currency, hours, overtime_hours, hourly_rate,
                        basic, allowances, overtime, bonus, gross, ssnit_base, ssnit_employee, ssnit_employer, tier1, tier2, tier3_employee, tier3_employer, taxable, reliefs, chargeable, paye, overtime_tax,
                        bonus_tax, other_deductions, net, employer_cost, detail, flags, pay_method, created_at)
                      VALUES (:r,:u,:no,:nm,:d,:b,:cc,:pt,'GHS',:h,:oh,:hr,:basic,:al,:ot,:bo,:g,:sb,:se,:ser,:t1,:t2,:t3e,:t3r,:tx,:rl,:ch,:paye,:ott,:bt,:od,:net,:ec,:det,:fl,:pm,:n)", [
                ':r' => $run->id, ':u' => $e->user_id, ':no' => $e->employee_no, ':nm' => $e->name, ':d' => $e->department_id, ':b' => $e->branch_id, ':cc' => $e->cost_centre,
                ':pt' => $e->pay_type, ':h' => $meta['hours'], ':oh' => $meta['ot_hours'], ':hr' => $meta['hourly_rate'],
                ':basic' => $c['basic'], ':al' => $c['allowances'], ':ot' => $c['overtime'], ':bo' => $c['bonus'], ':g' => $c['gross'], ':sb' => $c['ssnit_base'], ':se' => $c['ssnit_employee'], ':ser' => $c['ssnit_employer'],
                ':t1' => $c['tier1'], ':t2' => $c['tier2'], ':t3e' => $c['tier3_employee'], ':t3r' => $c['tier3_employer'], ':tx' => $c['taxable'], ':rl' => $c['reliefs'], ':ch' => $c['chargeable'],
                ':paye' => $c['paye'], ':ott' => $c['overtime_tax'], ':bt' => $c['bonus_tax'], ':od' => $c['other_deductions'], ':net' => $c['net'], ':ec' => $c['employer_cost'],
                ':det' => cdp_opsJson(['lines' => $c['lines'], 'bands' => $c['band_lines'], 'shortfall' => $c['shortfall'], 'loans' => $loanMap, 'input' => ['prorate' => [$in['prorate_num'] ?? null, $in['prorate_den'] ?? null]]]),
                ':fl' => implode(',', $flags), ':pm' => $e->pay_method, ':n' => hr_now()]);
            $tot['n']++;
            $tot['gross'] += $c['gross'];
            $tot['net'] += $c['net'];
            $tot['paye'] += $c['total_tax'];
            $tot['ssnit'] += $c['ssnit_employee'] + $c['ssnit_employer'];
            $tot['er'] += $c['employer_cost'];
        }
        cdp_opsX("UPDATE cdb_hr_payroll_runs SET status = 'draft', headcount = :n, total_gross = :g, total_net = :net, total_paye = :p, total_ssnit = :s, total_employer = :er, flagged = :f,
                  prepared_by = :by, prepared_at = :t, approved_by = NULL, approved_at = NULL WHERE id = :id",
            [':n' => $tot['n'], ':g' => $tot['gross'], ':net' => $tot['net'], ':p' => $tot['paye'], ':s' => $tot['ssnit'], ':er' => $tot['er'], ':f' => $tot['flag'], ':by' => hr_uid(), ':t' => hr_now(), ':id' => $run->id]);
        hr_audit('payroll', 'compute', "Payroll run {$run->ref} computed: {$tot['n']} employees, gross " . hr_fromPesewas($tot['gross']), 'hr_run', $run->id);
        return ['ok' => true, 'headcount' => $tot['n'], 'message' => "Computed {$tot['n']} payslips."];
    }

    function hr_runInputSave($runId, array $in)
    {
        $run = hr_run($runId);
        if (!$run || !in_array($run->status, ['draft', 'rejected'], true)) {
            return ['ok' => false, 'error' => 'Variable pay can only be entered on a draft run.'];
        }
        $el = cdp_opsOne("SELECT * FROM cdb_hr_pay_elements WHERE id = :id AND active = 1", [':id' => (int) ($in['element_id'] ?? 0)]);
        $uid = (int) ($in['user_id'] ?? 0);
        if (!$el || !$uid) {
            return ['ok' => false, 'error' => 'Choose the employee and the pay element.'];
        }
        $amount = hr_toPesewas($in['amount'] ?? '0');
        $hours = hr_toPesewas($in['hours'] ?? '0');
        if ($amount <= 0 && $hours <= 0) {
            return ['ok' => false, 'errors' => ['amount' => 'Enter an amount (or hours for overtime).']];
        }
        $r = cdp_opsX("INSERT INTO cdb_hr_run_inputs (run_id, user_id, element_id, code, name, kind, category, amount, hours, note, created_by, created_at)
                       VALUES (:r, :u, :e, :c, :n, :k, :cat, :a, :h, :note, :by, :t)", [':r' => $run->id, ':u' => $uid, ':e' => $el->id, ':c' => $el->code, ':n' => $el->name,
            ':k' => $el->kind, ':cat' => $el->category, ':a' => $amount, ':h' => $hours, ':note' => mb_substr((string) ($in['note'] ?? ''), 0, 190), ':by' => hr_uid(), ':t' => hr_now()]);
        hr_audit('payroll', 'input', "{$el->name} " . hr_fromPesewas($amount) . ' for ' . cdp_opsUserName($uid) . " on run {$run->ref}", 'hr_run', $run->id);
        hr_runCompute($run->id);
        return ['ok' => $r['ok'], 'message' => 'Added and recomputed.'];
    }

    function hr_runInputDelete($id)
    {
        $x = cdp_opsOne("SELECT i.*, r.status FROM cdb_hr_run_inputs i JOIN cdb_hr_payroll_runs r ON r.id = i.run_id WHERE i.id = :id", [':id' => (int) $id]);
        if (!$x || !in_array($x->status, ['draft', 'rejected'], true)) {
            return ['ok' => false, 'error' => 'Not removable.'];
        }
        cdp_opsX("DELETE FROM cdb_hr_run_inputs WHERE id = :id", [':id' => (int) $id]);
        hr_runCompute($x->run_id);
        return ['ok' => true, 'message' => 'Removed and recomputed.'];
    }

    /** Variance vs the previous locked run for the same pay group. */
    function hr_variance($runId)
    {
        $run = hr_run($runId);
        if (!$run) {
            return [];
        }
        $prev = cdp_opsOne("SELECT id FROM cdb_hr_payroll_runs WHERE COALESCE(pay_group_id,0) = :g AND period < :p AND status = 'locked' ORDER BY period DESC LIMIT 1",
            [':g' => (int) $run->pay_group_id, ':p' => $run->period]);
        $prevMap = [];
        if ($prev) {
            foreach (cdp_opsQ("SELECT user_id, gross, net FROM cdb_hr_payslips WHERE run_id = :r", [':r' => $prev->id]) as $p) {
                $prevMap[(int) $p->user_id] = $p;
            }
        }
        $limit = hr_pctToBp(hr_setting('variance_pct'));
        $out = [];
        $seen = [];
        foreach (cdp_opsQ("SELECT s.*, e.hire_date, e.exit_date FROM cdb_hr_payslips s LEFT JOIN cdb_hr_employees e ON e.user_id = s.user_id WHERE s.run_id = :r ORDER BY s.employee_name", [':r' => $run->id]) as $s) {
            $seen[(int) $s->user_id] = true;
            $p = $prevMap[(int) $s->user_id] ?? null;
            $reasons = array_filter(explode(',', (string) $s->flags));
            $pct = null;
            if ($p) {
                $diff = (int) $s->net - (int) $p->net;
                $pct = (int) $p->net !== 0 ? round($diff * 100 / (int) $p->net, 1) : null;
                if ($pct !== null && abs($diff) * 10000 > abs((int) $p->net) * $limit) {
                    $reasons[] = 'variance';
                }
            } elseif ($prev) {
                $reasons[] = 'new_joiner';
            }
            if ($s->exit_date && $s->exit_date <= $run->period_end) {
                $reasons[] = 'leaver';
            }
            $out[] = ['user_id' => (int) $s->user_id, 'name' => $s->employee_name, 'employee_no' => $s->employee_no, 'net' => hr_fromPesewas($s->net), 'gross' => hr_fromPesewas($s->gross),
                'prev_net' => $p ? hr_fromPesewas($p->net) : null, 'change_pct' => $pct, 'reasons' => array_values(array_unique($reasons))];
        }
        foreach ($prevMap as $uid => $p) {
            if (!isset($seen[$uid])) {
                $out[] = ['user_id' => $uid, 'name' => cdp_opsUserName($uid), 'employee_no' => '', 'net' => '0.00', 'gross' => '0.00', 'prev_net' => hr_fromPesewas($p->net), 'change_pct' => -100, 'reasons' => ['missing_this_month']];
            }
        }
        return $out;
    }

    function hr_runDecide($runId, $approve, $note = '')
    {
        $run = hr_run($runId);
        if (!$run || $run->status !== 'draft') {
            return ['ok' => false, 'error' => 'Only a computed draft run can be approved or rejected.'];
        }
        if ((int) $run->prepared_by === hr_uid()) {
            return ['ok' => false, 'error' => 'A different person must approve: you prepared this run.'];
        }
        if ($approve && hr_setting('block_on_flags') === '1' && (int) $run->flagged > 0) {
            return ['ok' => false, 'error' => $run->flagged . ' payslips have critical flags (zero / negative net, below minimum wage or net floor). Fix them, or switch off the block in Settings.'];
        }
        if (!$approve && trim((string) $note) === '') {
            return ['ok' => false, 'errors' => ['note' => 'Say why the run is rejected.']];
        }
        cdp_opsX("UPDATE cdb_hr_payroll_runs SET status = :s, approved_by = :by, approved_at = :n, decision_note = :note WHERE id = :id AND status = 'draft'",
            [':s' => $approve ? 'approved' : 'rejected', ':by' => hr_uid(), ':n' => hr_now(), ':note' => mb_substr((string) $note, 0, 255), ':id' => $run->id]);
        hr_audit('payroll', $approve ? 'approve' : 'reject', "Payroll run {$run->ref} " . ($approve ? 'approved' : 'rejected') . ($note ? ": $note" : ''), 'hr_run', $run->id);
        return ['ok' => true, 'message' => $approve ? 'Run approved. Lock it to finalise.' : 'Run rejected and returned to the preparer.'];
    }

    function hr_runLock($runId)
    {
        $run = hr_run($runId);
        if (!$run || $run->status !== 'approved') {
            return ['ok' => false, 'error' => 'Approve the run before locking it.'];
        }
        // post loan / advance repayments
        foreach (cdp_opsQ("SELECT user_id, detail FROM cdb_hr_payslips WHERE run_id = :r", [':r' => $run->id]) as $s) {
            $d = cdp_opsDecode($s->detail, []);
            $loans = (array) ($d['loans'] ?? []);
            foreach ((array) ($d['lines'] ?? []) as $l) {
                if (($l['type'] ?? '') === 'deduction' && isset($loans[$l['name']])) {
                    $lid = (int) $loans[$l['name']];
                    $amt = (int) $l['amount'];
                    $ins = cdp_opsX("INSERT IGNORE INTO cdb_hr_loan_repayments (loan_id, run_id, period, amount, method, created_by, created_at) VALUES (:l, :r, :p, :a, 'payroll', :by, :n)",
                        [':l' => $lid, ':r' => $run->id, ':p' => $run->period, ':a' => $amt, ':by' => hr_uid(), ':n' => hr_now()]);
                    if ($ins['rows'] > 0) {
                        cdp_opsX("UPDATE cdb_hr_loans SET balance = GREATEST(0, balance - :a), status = IF(balance - :a <= 0, 'settled', status), settled_at = IF(balance - :a <= 0, :n, settled_at) WHERE id = :l",
                            [':a' => $amt, ':n' => hr_now(), ':l' => $lid]);
                    }
                }
            }
        }
        cdp_opsX("UPDATE cdb_hr_payroll_runs SET status = 'locked', locked_by = :by, locked_at = :n WHERE id = :id AND status = 'approved'", [':by' => hr_uid(), ':n' => hr_now(), ':id' => $run->id]);
        hr_audit('payroll', 'lock', "Payroll run {$run->ref} locked (net " . hr_fromPesewas($run->total_net) . ')', 'hr_run', $run->id);
        return ['ok' => true, 'message' => 'Run locked. Payslips, payment files and returns are now final.'];
    }

    function hr_runReverse($runId, $reason)
    {
        $run = hr_run($runId);
        if (!$run || !in_array($run->status, ['locked', 'approved', 'draft', 'rejected'], true)) {
            return ['ok' => false, 'error' => 'This run cannot be reversed.'];
        }
        if (trim((string) $reason) === '') {
            return ['ok' => false, 'errors' => ['reason' => 'A reason is required for a reversal.']];
        }
        foreach (cdp_opsQ("SELECT * FROM cdb_hr_loan_repayments WHERE run_id = :r", [':r' => $run->id]) as $rep) {
            cdp_opsX("UPDATE cdb_hr_loans SET balance = balance + :a, status = 'active', settled_at = NULL WHERE id = :l", [':a' => $rep->amount, ':l' => $rep->loan_id]);
        }
        cdp_opsX("DELETE FROM cdb_hr_loan_repayments WHERE run_id = :r", [':r' => $run->id]);
        cdp_opsX("UPDATE cdb_hr_payroll_runs SET status = 'reversed', reversal_reason = :w WHERE id = :id", [':w' => mb_substr($reason, 0, 255), ':id' => $run->id]);
        hr_audit('payroll', 'reverse', "Payroll run {$run->ref} reversed: {$reason}", 'hr_run', $run->id);
        return ['ok' => true, 'message' => 'Run reversed. Create a new run for the month.'];
    }

    /**
     * Retro / arrears: recompute the employee's locked months from $fromPeriod
     * with the salary and rates effective for each of those months and add the
     * gross difference to this (draft) run as Salary Arrears.
     */
    function hr_retro($runId, $userId, $fromPeriod)
    {
        $run = hr_run($runId);
        if (!$run || !in_array($run->status, ['draft', 'rejected'], true)) {
            return ['ok' => false, 'error' => 'Open a draft run to pay arrears into.'];
        }
        $e = hr_employeeRow($userId);
        if (!$e) {
            return ['ok' => false, 'error' => 'Employee not found.'];
        }
        $diffGross = 0;
        $rows = [];
        foreach (cdp_opsQ("SELECT s.*, r.period, r.period_start, r.period_end, r.fx_usd, r.id rid, r.pay_group_id FROM cdb_hr_payslips s JOIN cdb_hr_payroll_runs r ON r.id = s.run_id
                           WHERE s.user_id = :u AND r.status = 'locked' AND r.period >= :f AND r.period < :p ORDER BY r.period", [':u' => (int) $userId, ':f' => $fromPeriod, ':p' => $run->period]) as $s) {
            $pastRun = (object) ['id' => -1, 'period' => $s->period, 'period_start' => $s->period_start, 'period_end' => $s->period_end, 'fx_usd' => $s->fx_usd, 'pay_group_id' => $s->pay_group_id];
            $rates = hr_ratesFor($s->period_end);
            $in = hr_buildInput($e, $pastRun, $rates);
            unset($in['_meta']);
            $in['deductions'] = [];
            // keep that month's one-off earnings as they were paid
            foreach (cdp_opsQ("SELECT * FROM cdb_hr_run_inputs WHERE run_id = :r AND user_id = :u AND kind = 'earning'", [':r' => $s->rid, ':u' => (int) $userId]) as $x) {
                $in['earnings'][] = [$x->code, $x->name, (int) $x->amount, 10000, false, $x->category];
            }
            $c = hr_calculate($in, $rates);
            $d = $c['gross'] - (int) $s->gross;
            $rows[] = ['period' => $s->period, 'paid_gross' => hr_fromPesewas($s->gross), 'due_gross' => hr_fromPesewas($c['gross']), 'difference' => hr_fromPesewas($d)];
            $diffGross += $d;
        }
        if ($diffGross === 0) {
            return ['ok' => true, 'rows' => $rows, 'message' => 'No arrears: the locked months already match.'];
        }
        $el = cdp_opsOne("SELECT * FROM cdb_hr_pay_elements WHERE code = 'ARREARS'");
        cdp_opsX("INSERT INTO cdb_hr_run_inputs (run_id, user_id, element_id, code, name, kind, category, amount, note, created_by, created_at) VALUES (:r, :u, :e, 'ARREARS', 'Salary Arrears', :k, 'other', :a, :note, :by, :n)",
            [':r' => $run->id, ':u' => (int) $userId, ':e' => $el ? $el->id : null, ':k' => $diffGross > 0 ? 'earning' : 'deduction', ':a' => abs($diffGross), ':note' => 'Retro from ' . $fromPeriod, ':by' => hr_uid(), ':n' => hr_now()]);
        hr_audit('payroll', 'retro', 'Arrears ' . hr_fromPesewas($diffGross) . ' for ' . $e->name . " from {$fromPeriod} added to {$run->ref}", 'hr_run', $run->id, $rows);
        hr_runCompute($run->id);
        return ['ok' => true, 'rows' => $rows, 'amount' => hr_fromPesewas($diffGross), 'message' => 'Arrears of ' . hr_fromPesewas($diffGross) . ' added to this run.'];
    }

    function hr_payslips($runId)
    {
        $rows = cdp_opsQ("SELECT s.*, d.name department_name, b.name branch_name FROM cdb_hr_payslips s LEFT JOIN cdb_departments d ON d.id = s.department_id
                          LEFT JOIN cdb_staff_branches b ON b.id = s.branch_id WHERE s.run_id = :r ORDER BY s.employee_name", [':r' => (int) $runId]);
        foreach ($rows as $r) {
            unset($r->detail);
        }
        return $rows;
    }

    function hr_payslip($id)
    {
        $s = cdp_opsOne("SELECT s.*, r.period, r.ref, r.status run_status, r.period_start, r.period_end, d.name department_name, b.name branch_name
                         FROM cdb_hr_payslips s JOIN cdb_hr_payroll_runs r ON r.id = s.run_id LEFT JOIN cdb_departments d ON d.id = s.department_id
                         LEFT JOIN cdb_staff_branches b ON b.id = s.branch_id WHERE s.id = :id", [':id' => (int) $id]);
        if (!$s) {
            return null;
        }
        $s->detail = cdp_opsDecode($s->detail, []);
        $y = substr($s->period, 0, 4) . '%';
        $s->ytd = cdp_opsOne("SELECT COALESCE(SUM(x.gross),0) gross, COALESCE(SUM(x.paye + x.overtime_tax + x.bonus_tax),0) tax, COALESCE(SUM(x.ssnit_employee),0) ssnit, COALESCE(SUM(x.net),0) net
                              FROM cdb_hr_payslips x JOIN cdb_hr_payroll_runs r ON r.id = x.run_id WHERE x.user_id = :u AND r.period LIKE :y AND r.period <= :p
                              AND (r.status = 'locked' OR r.id = :rid)", [':u' => $s->user_id, ':y' => $y, ':p' => $s->period, ':rid' => $s->run_id]);
        return $s;
    }

    /** Printable payslip HTML (also the PDF source). */
    function hr_payslipHtml($s)
    {
        $esc = 'cdp_opsEsc';
        $m = function ($p) { return number_format((int) $p / 100, 2); };
        $emp = hr_employeeRow($s->user_id);
        $co = hr_setting('employer_name') ?: (function_exists('cdp_getSettingsCourier') ? (string) (cdp_getSettingsCourier()->site_name ?? 'Company') : 'Company');
        $earn = $ded = $er = '';
        foreach ((array) ($s->detail['lines'] ?? []) as $l) {
            $row = '<tr><td>' . $esc($l['name']) . '</td><td style="text-align:right">' . $m($l['amount']) . '</td></tr>';
            if ($l['type'] === 'earning') {
                $earn .= $row;
            } elseif ($l['type'] === 'employer') {
                $er .= $row;
            } else {
                $ded .= $row;
            }
        }
        $leave = '';
        if (hr_setting('payslip_show_leave') === '1') {
            foreach (hr_leaveBalances($s->user_id, (int) substr($s->period, 0, 4)) as $b) {
                if ($b['code'] === 'ANNUAL') {
                    $leave = 'Annual leave balance: ' . $b['balance'] . ' days';
                }
            }
        }
        $flags = $s->run_status === 'locked' ? '' : '<div style="color:#b45309;font-weight:bold;margin-bottom:6px">DRAFT — run not locked</div>';
        $th = 'style="text-align:left;border-bottom:1px solid #999;padding:4px 0"';
        return '<div style="font-family:helvetica,Arial,sans-serif;font-size:10pt;color:#111;padding:24px">' . $flags
            . '<table style="width:100%"><tr><td><div style="font-size:15pt;font-weight:bold">' . $esc($co) . '</div><div style="color:#555">' . nl2br($esc(hr_setting('employer_address'))) . '</div></td>'
            . '<td style="text-align:right"><div style="font-size:13pt;font-weight:bold">PAYSLIP</div><div>' . $esc(date('F Y', strtotime($s->period . '-01'))) . '</div><div style="color:#555">' . $esc($s->ref) . '</div></td></tr></table><hr>'
            . '<table style="width:100%;margin:8px 0"><tr><td><b>' . $esc($s->employee_name) . '</b><br>No: ' . $esc($s->employee_no) . '<br>' . $esc($emp->job_title ?? '') . '</td>'
            . '<td>Department: ' . $esc($s->department_name) . '<br>Branch: ' . $esc($s->branch_name) . '<br>Pay: ' . $esc($s->pay_type) . ($s->hours ? ' · ' . hr_fromPesewas($s->hours) . ' h' : '') . '</td>'
            . '<td>Ghana Card: ' . $esc(hr_mask($emp->ghana_card_last4 ?? '')) . '<br>SSNIT: ' . $esc(hr_mask($emp->ssnit_last4 ?? '')) . '<br>Paid by: ' . $esc($s->pay_method) . ' ' . $esc(hr_mask($emp ? ($emp->pay_method === 'momo' ? $emp->momo_last4 : $emp->account_last4) : '')) . '</td></tr></table>'
            . '<table style="width:100%"><tr><td style="width:50%;vertical-align:top;padding-right:12px"><table style="width:100%"><tr><th ' . $th . '>Earnings</th><th ' . $th . '>GHS</th></tr>' . $earn
            . '<tr><td><b>Gross pay</b></td><td style="text-align:right"><b>' . $m($s->gross) . '</b></td></tr></table></td>'
            . '<td style="width:50%;vertical-align:top"><table style="width:100%"><tr><th ' . $th . '>Deductions</th><th ' . $th . '>GHS</th></tr>' . $ded
            . '<tr><td><b>Total deductions</b></td><td style="text-align:right"><b>' . $m((int) $s->gross - (int) $s->net) . '</b></td></tr></table></td></tr></table>'
            . '<div style="margin:14px 0;padding:10px;background:#f1f5f9;font-size:13pt"><b>Net pay: GHS ' . $m($s->net) . '</b></div>'
            . (hr_setting('payslip_show_employer') === '1' && $er ? '<table style="width:50%"><tr><th ' . $th . '>Employer contributions</th><th ' . $th . '>GHS</th></tr>' . $er . '</table>' : '')
            . '<table style="width:100%;margin-top:10px;color:#333"><tr><td>Taxable: ' . $m($s->taxable) . '</td><td>Reliefs: ' . $m($s->reliefs) . '</td><td>Chargeable: ' . $m($s->chargeable) . '</td><td>Tier 1: ' . $m($s->tier1) . ' · Tier 2: ' . $m($s->tier2) . '</td></tr>'
            . '<tr><td>YTD gross: ' . $m($s->ytd->gross ?? 0) . '</td><td>YTD tax: ' . $m($s->ytd->tax ?? 0) . '</td><td>YTD SSNIT: ' . $m($s->ytd->ssnit ?? 0) . '</td><td>YTD net: ' . $m($s->ytd->net ?? 0) . '</td></tr></table>'
            . ($leave ? '<p>' . $esc($leave) . '</p>' : '') . '<p style="color:#666;font-size:8.5pt;margin-top:16px">' . nl2br($esc(hr_setting('payslip_footer'))) . '</p></div>';
    }

    function hr_payslipPassword($s)
    {
        $mode = hr_setting('payslip_password');
        if ($mode === 'none') {
            return '';
        }
        if ($mode === 'dob') {
            $d = (string) cdp_opsVal("SELECT date_of_birth FROM cdb_hr_employees WHERE user_id = :u", [':u' => $s->user_id], '');
            return $d ? date('dmY', strtotime($d)) : (string) $s->employee_no;
        }
        return (string) $s->employee_no;
    }

    function hr_payslipPdf($s)
    {
        require_once CDP_ROOT . '/helpers/pdf.php';
        if (!class_exists('Spipu\Html2Pdf\Html2Pdf')) {
            return '';
        }
        try {
            $pdf = new \Spipu\Html2Pdf\Html2Pdf('P', 'A4', 'en', true, 'UTF-8', [0, 0, 0, 0], false);
            $pw = hr_payslipPassword($s);
            if ($pw !== '') {
                $pdf->pdf->SetProtection(['print', 'copy'], $pw, null, 0, null);
            }
            $pdf->writeHTML(hr_payslipHtml($s));
            return $pdf->output('', 'S');
        } catch (Throwable $e) {
            error_log('HR_PAYSLIP_PDF ' . $e->getMessage());
            return '';
        }
    }

    /** E-mails each payslip of a locked run as a password-protected PDF. */
    function hr_emailPayslips($runId)
    {
        $run = hr_run($runId);
        if (!$run || $run->status !== 'locked') {
            return ['ok' => false, 'error' => 'Lock the run before sending payslips.'];
        }
        require_once __DIR__ . '/comms.php';
        $settings = function_exists('cdp_getSettingsCourier') ? cdp_getSettingsCourier() : null;
        if (!$settings || !filter_var((string) ($settings->email_address ?? ''), FILTER_VALIDATE_EMAIL)) {
            return ['ok' => false, 'error' => 'No sender e-mail is configured (Settings > E-mail).'];
        }
        require_once __DIR__ . '/phpmailer/class.phpmailer.php';
        require_once __DIR__ . '/phpmailer/class.smtp.php';
        $sent = $failed = 0;
        foreach (cdp_opsQ("SELECT id FROM cdb_hr_payslips WHERE run_id = :r", [':r' => $run->id]) as $row) {
            $s = hr_payslip($row->id);
            $to = (string) cdp_opsVal("SELECT email FROM cdb_users WHERE id = :u", [':u' => $s->user_id], '');
            if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
                $failed++;
                continue;
            }
            try {
                $mail = new PHPMailer(true);
                if (($settings->mailer ?? '') !== 'PHP') {
                    $mail->isSMTP();
                    $mail->Host = $settings->smtp_host;
                    $mail->SMTPAuth = true;
                    $mail->Username = $settings->smtp_user;
                    $mail->Password = $settings->smtp_password;
                    $sec = strtolower(trim((string) ($settings->smtp_secure ?? '')));
                    $mail->SMTPSecure = in_array($sec, ['tls', 'ssl'], true) ? $sec : 'tls';
                    $mail->Port = (int) ($settings->smtp_port ?? 0) ?: ($mail->SMTPSecure === 'ssl' ? 465 : 587);
                    $mail->Timeout = 15;
                }
                $mail->setFrom($settings->email_address, $settings->smtp_names ?? '');
                $mail->addAddress($to);
                $mail->isHTML(true);
                $mail->CharSet = 'UTF-8';
                $mail->Subject = 'Your payslip for ' . date('F Y', strtotime($s->period . '-01'));
                $pw = hr_payslipPassword($s);
                $mail->Body = '<p>Dear ' . cdp_opsEsc($s->employee_name) . ',</p><p>Your payslip is attached.' . ($pw ? ' Open it with your ' . (hr_setting('payslip_password') === 'dob' ? 'date of birth (DDMMYYYY)' : 'employee number') . '.' : '') . '</p>';
                $pdf = hr_payslipPdf($s);
                if ($pdf !== '') {
                    $mail->addStringAttachment($pdf, 'payslip-' . $s->period . '.pdf', 'base64', 'application/pdf');
                } else {
                    $mail->Body .= hr_payslipHtml($s);
                }
                $mail->send();
                $sent++;
            } catch (Throwable $e) {
                error_log('HR_PAYSLIP_MAIL ' . $e->getMessage());
                $failed++;
            }
        }
        hr_audit('payroll', 'send', "Payslips of {$run->ref} e-mailed: {$sent} sent, {$failed} failed", 'hr_run', $run->id);
        return ['ok' => true, 'message' => "{$sent} payslips sent, {$failed} failed."];
    }

    function hr_setPaymentStatus($runId, array $ids, $status)
    {
        if (!in_array($status, ['paid', 'failed', 'pending'], true)) {
            return ['ok' => false, 'error' => 'Unknown status.'];
        }
        $ids = array_filter(array_map('intval', $ids));
        if (!$ids) {
            return ['ok' => false, 'error' => 'Choose payslips.'];
        }
        $r = cdp_opsX("UPDATE cdb_hr_payslips SET payment_status = :s WHERE run_id = :r AND id IN (" . implode(',', $ids) . ")", [':s' => $status, ':r' => (int) $runId]);
        hr_audit('payroll', 'payment', $r['rows'] . " payslips marked {$status}", 'hr_run', $runId);
        return ['ok' => true, 'message' => $r['rows'] . ' updated.'];
    }
}

// ---------------------------------------------------------------------------
// Exports: payment files, statutory returns, GL, registers
// ---------------------------------------------------------------------------

if (!function_exists('hr_export')) {

    function hr_sendSections($format, $basename, $title, array $sections)
    {
        $basename = preg_replace('/[^A-Za-z0-9_\-]+/', '-', $basename);
        hr_audit('reports', 'export', "Exported {$title} ({$format})", 'hr_report', $basename);
        if ($format === 'xlsx') {
            $data = cdp_opsXlsx($sections);
            if ($data !== '') {
                header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
                header('Content-Disposition: attachment; filename="' . $basename . '.xlsx"');
                echo $data;
                exit;
            }
        }
        if ($format === 'pdf') {
            $data = cdp_opsPdf($title, $sections, hr_setting('employer_name'));
            if ($data !== '') {
                header('Content-Type: application/pdf');
                header('Content-Disposition: attachment; filename="' . $basename . '.pdf"');
                echo $data;
                exit;
            }
        }
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $basename . '.csv"');
        $first = true;
        foreach ($sections as $name => $s) {
            if (!$first) {
                echo "\r\n";
            }
            $csv = cdp_opsCsv((array) $s['head'], (array) $s['rows']);
            echo $first ? $csv : substr($csv, 3);
            $first = false;
        }
        exit;
    }

    function hr_slipRows($runId)
    {
        return cdp_opsQ("SELECT s.*, e.ghana_card_enc, e.ssnit_no_enc, e.tier2_trustee, e.job_title, e.residency, e.bank_name, e.bank_branch, e.bank_sort_code, e.account_name,
                                e.account_no_enc, e.momo_provider, e.momo_no_enc, d.name department_name, b.name branch_name
                         FROM cdb_hr_payslips s LEFT JOIN cdb_hr_employees e ON e.user_id = s.user_id LEFT JOIN cdb_departments d ON d.id = s.department_id
                         LEFT JOIN cdb_staff_branches b ON b.id = s.branch_id WHERE s.run_id = :r ORDER BY s.employee_name", [':r' => (int) $runId]);
    }

    /** Builds one report's sections. Returns [title, sections] or null. */
    function hr_report($kind, array $p)
    {
        $m = 'hr_fromPesewas';
        $run = !empty($p['run_id']) ? hr_run($p['run_id']) : null;
        $needRun = ['register', 'bank', 'momo', 'paye', 'ssnit', 'tier2', 'gl', 'summary', 'deductions', 'variance'];
        if (in_array($kind, $needRun, true) && !$run) {
            return null;
        }
        $slips = $run ? hr_slipRows($run->id) : [];
        switch ($kind) {
            case 'register':
                return ['Payroll register ' . $run->period, ['Register' => ['head' => ['Employee no', 'Name', 'Department', 'Branch', 'Pay type', 'Hours', 'Basic', 'Allowances', 'Overtime', 'Bonus', 'Gross',
                    'SSNIT 5.5%', 'Tier 3', 'Taxable', 'Reliefs', 'Chargeable', 'PAYE', 'OT tax', 'Bonus tax', 'Other deductions', 'Net', 'Employer SSNIT 13%', 'Employer cost', 'Flags'],
                    'rows' => array_map(function ($s) use ($m) {
                        return [$s->employee_no, $s->employee_name, $s->department_name, $s->branch_name, $s->pay_type, $m($s->hours), $m($s->basic), $m($s->allowances), $m($s->overtime), $m($s->bonus),
                            $m($s->gross), $m($s->ssnit_employee), $m($s->tier3_employee), $m($s->taxable), $m($s->reliefs), $m($s->chargeable), $m($s->paye), $m($s->overtime_tax), $m($s->bonus_tax),
                            $m($s->other_deductions), $m($s->net), $m($s->ssnit_employer), $m($s->employer_cost), $s->flags];
                    }, $slips)]]];
            case 'bank':
                $rows = [];
                foreach ($slips as $s) {
                    if ($s->pay_method !== 'bank' || (int) $s->net <= 0) {
                        continue;
                    }
                    $rows[] = hr_setting('bank_file_format') === 'ghipss_csv'
                        ? [hr_setting('debit_account'), $s->account_name ?: $s->employee_name, hr_decrypt($s->account_no_enc), $s->bank_sort_code, $s->bank_name, $m($s->net), 'SALARY ' . $run->period, $s->employee_no]
                        : [$s->employee_name, $s->bank_name, $s->bank_branch, hr_decrypt($s->account_no_enc), $m($s->net), $run->ref];
                }
                $head = hr_setting('bank_file_format') === 'ghipss_csv'
                    ? ['Debit account', 'Beneficiary name', 'Beneficiary account', 'Sort code', 'Bank', 'Amount', 'Narration', 'Reference']
                    : ['Name', 'Bank', 'Branch', 'Account', 'Amount', 'Reference'];
                return ['Bank payment file ' . $run->period, ['Bank' => ['head' => $head, 'rows' => $rows]]];
            case 'momo':
                $rows = [];
                foreach ($slips as $s) {
                    if ($s->pay_method === 'momo' && (int) $s->net > 0) {
                        $rows[] = [strtoupper((string) $s->momo_provider), hr_decrypt($s->momo_no_enc), $s->account_name ?: $s->employee_name, $m($s->net), 'SALARY-' . $run->period . '-' . $s->employee_no];
                    }
                }
                return ['Mobile money payout ' . $run->period, ['MoMo' => ['head' => ['Provider', 'Wallet', 'Name', 'Amount', 'Reference'], 'rows' => $rows]]];
            case 'paye':
                // GRA monthly PAYE schedule (map columns to the current GRA upload template before filing)
                return ['GRA PAYE return ' . $run->period, ['PAYE' => ['head' => ['TIN / Ghana Card', 'Employee name', 'Position', 'Resident', 'Basic salary', 'Cash allowances', 'Bonus', 'Overtime',
                    'Total cash emolument', 'SSNIT (employee)', 'Tier 3 relief', 'Reliefs', 'Chargeable income', 'PAYE', 'Overtime tax', 'Bonus tax', 'Total tax'],
                    'rows' => array_map(function ($s) use ($m) {
                        return [hr_decrypt($s->ghana_card_enc), $s->employee_name, $s->job_title, $s->residency === 'non_resident' ? 'N' : 'Y', $m($s->basic), $m($s->allowances), $m($s->bonus), $m($s->overtime),
                            $m($s->gross), $m($s->ssnit_employee), $m($s->tier3_employee), $m($s->reliefs), $m($s->chargeable), $m($s->paye), $m($s->overtime_tax), $m($s->bonus_tax),
                            $m((int) $s->paye + (int) $s->overtime_tax + (int) $s->bonus_tax)];
                    }, $slips)], 'Employer' => ['head' => ['Employer', 'TIN', 'Period', 'Due by'], 'rows' => [[hr_setting('employer_name'), hr_setting('employer_tin'), $run->period,
                    date('Y-m-15', strtotime($run->period_end . ' +1 day'))]]]]];
            case 'ssnit':
                return ['SSNIT contribution report ' . $run->period, ['SSNIT' => ['head' => ['SSNIT number', 'Ghana Card', 'Employee name', 'Basic salary', 'Insurable earnings', 'Employee 5.5%', 'Employer 13%',
                    'Total 18.5%', 'Tier 1 13.5%', 'Tier 2 5%'],
                    'rows' => array_map(function ($s) use ($m) {
                        return [hr_decrypt($s->ssnit_no_enc), hr_decrypt($s->ghana_card_enc), $s->employee_name, $m($s->basic), $m($s->ssnit_base), $m($s->ssnit_employee), $m($s->ssnit_employer),
                            $m((int) $s->ssnit_employee + (int) $s->ssnit_employer), $m($s->tier1), $m($s->tier2)];
                    }, $slips)], 'Employer' => ['head' => ['Employer', 'SSNIT employer no', 'Period'], 'rows' => [[hr_setting('employer_name'), hr_setting('employer_ssnit_no'), $run->period]]]]];
            case 'tier2':
                $by = [];
                foreach ($slips as $s) {
                    $t = $s->tier2_trustee ?: (hr_setting('default_trustee') ?: 'Unassigned');
                    $by[$t][] = [$t, hr_decrypt($s->ssnit_no_enc), $s->employee_name, $m($s->basic), $m($s->tier2), $m($s->tier3_employee), $m($s->tier3_employer)];
                }
                $rows = [];
                foreach ($by as $t => $list) {
                    foreach ($list as $r) {
                        $rows[] = $r;
                    }
                }
                return ['Tier 2 / Tier 3 schedules ' . $run->period, ['Trustees' => ['head' => ['Trustee', 'SSNIT number', 'Employee', 'Basic', 'Tier 2 (5%)', 'Tier 3 employee', 'Tier 3 employer'], 'rows' => $rows]]];
            case 'summary':
                $group = in_array($p['by'] ?? '', ['department_name', 'branch_name', 'cost_centre'], true) ? $p['by'] : 'department_name';
                $agg = [];
                foreach ($slips as $s) {
                    $k = $s->$group ?: '—';
                    $agg[$k] = $agg[$k] ?? [0, 0, 0, 0, 0, 0];
                    $agg[$k][0]++;
                    $agg[$k][1] += $s->gross;
                    $agg[$k][2] += $s->ssnit_employee;
                    $agg[$k][3] += (int) $s->paye + (int) $s->overtime_tax + (int) $s->bonus_tax;
                    $agg[$k][4] += $s->net;
                    $agg[$k][5] += $s->employer_cost;
                }
                $rows = [];
                foreach ($agg as $k => $a) {
                    $rows[] = [$k, $a[0], $m($a[1]), $m($a[2]), $m($a[3]), $m($a[4]), $m($a[5])];
                }
                return ['Payroll summary by ' . str_replace('_name', '', $group) . ' ' . $run->period, ['Summary' => ['head' => ['Group', 'Headcount', 'Gross', 'SSNIT', 'Tax', 'Net', 'Employer cost'], 'rows' => $rows]]];
            case 'deductions':
                $rows = [];
                foreach (cdp_opsQ("SELECT employee_name, employee_no, detail FROM cdb_hr_payslips WHERE run_id = :r", [':r' => $run->id]) as $s) {
                    foreach ((array) (cdp_opsDecode($s->detail, [])['lines'] ?? []) as $l) {
                        if ($l['type'] === 'deduction') {
                            $rows[] = [$l['code'], $l['name'], $s->employee_no, $s->employee_name, $m($l['amount'])];
                        }
                    }
                }
                usort($rows, function ($a, $b) { return strcmp($a[0], $b[0]); });
                return ['Deductions remittance ' . $run->period, ['Deductions' => ['head' => ['Code', 'Deduction', 'Employee no', 'Employee', 'Amount'], 'rows' => $rows]]];
            case 'variance':
                return ['Variance report ' . $run->period, ['Variance' => ['head' => ['Employee no', 'Name', 'Net', 'Previous net', 'Change %', 'Flags'],
                    'rows' => array_map(function ($v) { return [$v['employee_no'], $v['name'], $v['net'], $v['prev_net'], $v['change_pct'], implode(', ', $v['reasons'])]; }, hr_variance($run->id))]]];
            case 'gl':
                return ['GL journal ' . $run->period, ['Journal' => ['head' => ['Date', 'Account', 'Description', 'Debit', 'Credit'], 'rows' => hr_glJournal($run)]]];
            case 'headcount':
                $rows = [];
                foreach (cdp_opsQ("SELECT COALESCE(d.name,'—') dept, COALESCE(b.name,'—') branch, e.contract_type, e.gender, COUNT(*) n FROM cdb_hr_employees e
                                   LEFT JOIN cdb_departments d ON d.id = e.department_id LEFT JOIN cdb_staff_branches b ON b.id = e.branch_id WHERE e.status = 'active'
                                   GROUP BY dept, branch, e.contract_type, e.gender ORDER BY dept, branch") as $r) {
                    $rows[] = [$r->dept, $r->branch, $r->contract_type, $r->gender ?: '—', (int) $r->n];
                }
                return ['Headcount', ['Headcount' => ['head' => ['Department', 'Branch', 'Contract', 'Gender', 'Headcount'], 'rows' => $rows]]];
            case 'movement':
                $from = hr_date($p['from'] ?? '') ?: date('Y-01-01');
                $to = hr_date($p['to'] ?? '') ?: hr_today();
                $rows = [];
                foreach (cdp_opsQ("SELECT h.kind, h.effective_date, h.note, TRIM(CONCAT(COALESCE(u.fname,''),' ',COALESCE(u.lname,''))) name FROM cdb_hr_history h JOIN cdb_users u ON u.id = h.user_id
                                   WHERE h.kind IN ('hire','exit','transfer','promotion') AND h.effective_date BETWEEN :f AND :t ORDER BY h.effective_date", [':f' => $from, ':t' => $to]) as $r) {
                    $rows[] = [$r->effective_date, $r->kind, $r->name, $r->note];
                }
                $avg = max(1, (int) cdp_opsVal("SELECT COUNT(*) FROM cdb_hr_employees WHERE status = 'active'"));
                $leavers = count(array_filter($rows, function ($r) { return $r[1] === 'exit'; }));
                return ['Joiners, leavers and movements', ['Movements' => ['head' => ['Date', 'Kind', 'Employee', 'Note'], 'rows' => $rows],
                    'Turnover' => ['head' => ['From', 'To', 'Leavers', 'Average headcount', 'Turnover %'], 'rows' => [[$from, $to, $leavers, $avg, round($leavers * 100 / $avg, 1)]]]]];
            case 'leave_liability':
                $rows = [];
                $tot = 0;
                foreach (cdp_opsQ(hr_employeeSql() . " WHERE e.status = 'active' ORDER BY u.fname") as $e) {
                    foreach (hr_leaveBalances($e->user_id) as $b) {
                        if ($b['code'] === 'ANNUAL') {
                            $daily = hr_ratio((int) $e->basic_salary, 1, max(1, (int) hr_setting('fixed_working_days')));
                            $val = (int) round($daily * max(0, $b['balance']));
                            $tot += $val;
                            $rows[] = [$e->employee_no, $e->name, $e->department_name, $b['balance'], $m($daily), $m($val)];
                        }
                    }
                }
                $rows[] = ['', 'Total', '', '', '', $m($tot)];
                return ['Leave liability', ['Leave' => ['head' => ['Employee no', 'Name', 'Department', 'Annual leave days left', 'Daily rate', 'Liability'], 'rows' => $rows]]];
            case 'contracts':
                $rows = [];
                foreach (cdp_opsQ(hr_employeeSql() . " WHERE e.status = 'active' AND (e.contract_end IS NOT NULL OR e.probation_end IS NOT NULL) ORDER BY COALESCE(e.contract_end, e.probation_end)") as $e) {
                    $rows[] = [$e->employee_no, $e->name, $e->contract_type, $e->contract_end, $e->probation_end, $e->department_name];
                }
                return ['Contract and probation expiry', ['Contracts' => ['head' => ['Employee no', 'Name', 'Contract', 'Contract end', 'Probation end', 'Department'], 'rows' => $rows]]];
            case 'demographics':
                $rows = [];
                foreach (cdp_opsQ("SELECT CASE WHEN date_of_birth IS NULL THEN 'Unknown' WHEN TIMESTAMPDIFF(YEAR, date_of_birth, CURDATE()) < 25 THEN 'Under 25'
                                   WHEN TIMESTAMPDIFF(YEAR, date_of_birth, CURDATE()) < 35 THEN '25-34' WHEN TIMESTAMPDIFF(YEAR, date_of_birth, CURDATE()) < 45 THEN '35-44'
                                   WHEN TIMESTAMPDIFF(YEAR, date_of_birth, CURDATE()) < 55 THEN '45-54' ELSE '55+' END band, COALESCE(gender,'unknown') g, COUNT(*) n
                                   FROM cdb_hr_employees WHERE status = 'active' GROUP BY band, g ORDER BY band") as $r) {
                    $rows[] = [$r->band, $r->g, (int) $r->n];
                }
                return ['Age and gender distribution', ['Demographics' => ['head' => ['Age band', 'Gender', 'Headcount'], 'rows' => $rows]]];
            case 'p9':
                $uid = (int) ($p['user_id'] ?? 0);
                $year = (int) ($p['year'] ?? date('Y'));
                return ['P9 annual tax certificate ' . $year . ' — ' . cdp_opsUserName($uid), ['P9' => ['head' => ['Month', 'Gross', 'SSNIT', 'Reliefs', 'Chargeable', 'Tax deducted', 'Net'], 'rows' => hr_p9Rows($uid, $year)]]];
        }
        return null;
    }

    function hr_p9Rows($uid, $year)
    {
        $rows = [];
        $t = [0, 0, 0, 0, 0, 0];
        foreach (cdp_opsQ("SELECT r.period, s.gross, s.ssnit_employee, s.reliefs, s.chargeable, (s.paye + s.overtime_tax + s.bonus_tax) tax, s.net FROM cdb_hr_payslips s
                           JOIN cdb_hr_payroll_runs r ON r.id = s.run_id WHERE s.user_id = :u AND r.status = 'locked' AND r.period LIKE :y ORDER BY r.period", [':u' => (int) $uid, ':y' => $year . '%']) as $s) {
            $rows[] = [$s->period, hr_fromPesewas($s->gross), hr_fromPesewas($s->ssnit_employee), hr_fromPesewas($s->reliefs), hr_fromPesewas($s->chargeable), hr_fromPesewas($s->tax), hr_fromPesewas($s->net)];
            foreach ([$s->gross, $s->ssnit_employee, $s->reliefs, $s->chargeable, $s->tax, $s->net] as $i => $v) {
                $t[$i] += (int) $v;
            }
        }
        $rows[] = array_merge(['Total'], array_map('hr_fromPesewas', $t));
        return $rows;
    }

    function hr_glJournal($run)
    {
        $s = cdp_opsOne("SELECT SUM(gross) gross, SUM(ssnit_employee) see, SUM(ssnit_employer) ser, SUM(tier1) t1, SUM(tier2) t2, SUM(tier3_employee) t3e, SUM(tier3_employer) t3r,
                                SUM(paye + overtime_tax + bonus_tax) tax, SUM(other_deductions) od, SUM(net) net FROM cdb_hr_payslips WHERE run_id = :r", [':r' => $run->id]);
        $d = $run->period_end;
        $m = 'hr_fromPesewas';
        $lines = [
            [$d, hr_setting('gl_salary_expense'), 'Salaries and wages ' . $run->period, $m($s->gross), ''],
            [$d, hr_setting('gl_employer_ssnit'), 'Employer SSNIT 13% + Tier 3', $m((int) $s->ser + (int) $s->t3r), ''],
            [$d, hr_setting('gl_paye_payable'), 'PAYE payable (GRA)', '', $m($s->tax)],
            [$d, hr_setting('gl_ssnit_payable'), 'SSNIT Tier 1 payable', '', $m($s->t1)],
            [$d, hr_setting('gl_tier2_payable'), 'Tier 2 payable', '', $m($s->t2)],
            [$d, hr_setting('gl_tier3_payable'), 'Tier 3 payable', '', $m((int) $s->t3e + (int) $s->t3r)],
            [$d, hr_setting('gl_deductions_payable'), 'Other deductions payable', '', $m($s->od)],
            [$d, hr_setting('gl_net_payable'), 'Net pay payable', '', $m($s->net)],
        ];
        $dr = (int) $s->gross + (int) $s->ser + (int) $s->t3r;
        $cr = (int) $s->tax + (int) $s->t1 + (int) $s->t2 + (int) $s->t3e + (int) $s->t3r + (int) $s->od + (int) $s->net;
        $lines[] = ['', '', 'Totals (balanced: ' . ($dr === $cr ? 'yes' : 'NO') . ')', $m($dr), $m($cr)];
        return $lines;
    }
}

// ---------------------------------------------------------------------------
// Dashboard and productivity
// ---------------------------------------------------------------------------

if (!function_exists('hr_dashboard')) {

    function hr_dashboard()
    {
        $sens = hr_can('salary_view_sensitive') || hr_can('payroll_view');
        $count = function ($sql, $b = []) { return (int) cdp_opsVal($sql, $b); };
        $active = $count("SELECT COUNT(*) FROM cdb_hr_employees WHERE status = 'active'");
        $today = hr_today();
        $d = [
            'kpi' => [
                'headcount' => $active,
                'joiners_90' => $count("SELECT COUNT(*) FROM cdb_hr_employees WHERE hire_date >= DATE_SUB(CURDATE(), INTERVAL 90 DAY)"),
                'leavers_90' => $count("SELECT COUNT(*) FROM cdb_hr_employees WHERE exit_date >= DATE_SUB(CURDATE(), INTERVAL 90 DAY)"),
                'on_leave' => $count("SELECT COUNT(DISTINCT user_id) FROM cdb_hr_leave_requests WHERE status = 'approved' AND :d BETWEEN start_date AND end_date", [':d' => $today]),
                'pending_leave' => $count("SELECT COUNT(*) FROM cdb_hr_leave_requests WHERE status IN ('pending_manager','pending_hr')"),
                'pending_changes' => $count("SELECT COUNT(*) FROM cdb_hr_change_requests WHERE status = 'pending'"),
                'pending_loans' => $count("SELECT COUNT(*) FROM cdb_hr_loans WHERE status = 'pending'"),
                'pending_time' => $count("SELECT COUNT(*) FROM cdb_hr_timesheets WHERE status = 'pending'"),
                'hourly_staff' => $count("SELECT COUNT(*) FROM cdb_hr_employees WHERE status = 'active' AND pay_type = 'hourly'"),
                'missing_payment' => $count("SELECT COUNT(*) FROM cdb_hr_employees WHERE status = 'active' AND ((pay_method = 'bank' AND account_last4 IS NULL) OR (pay_method = 'momo' AND momo_last4 IS NULL))"),
                'branches' => $count("SELECT COUNT(DISTINCT branch_id) FROM cdb_hr_employees WHERE status = 'active' AND branch_id IS NOT NULL"),
            ],
            'by_department' => cdp_opsQ("SELECT COALESCE(d.name,'Unassigned') label, COUNT(*) value FROM cdb_hr_employees e LEFT JOIN cdb_departments d ON d.id = e.department_id WHERE e.status = 'active' GROUP BY label ORDER BY value DESC"),
            'by_branch' => cdp_opsQ("SELECT COALESCE(CONCAT(b.name, IF(c.name IS NULL, '', CONCAT(' · ', c.name))),'Unassigned') label, COUNT(*) value FROM cdb_hr_employees e LEFT JOIN cdb_staff_branches b ON b.id = e.branch_id
                                     LEFT JOIN cdb_staff_countries c ON c.id = b.country_id WHERE e.status = 'active' GROUP BY label ORDER BY value DESC"),
            'by_gender' => cdp_opsQ("SELECT COALESCE(gender,'unknown') label, COUNT(*) value FROM cdb_hr_employees WHERE status = 'active' GROUP BY label"),
            'by_contract' => cdp_opsQ("SELECT contract_type label, COUNT(*) value FROM cdb_hr_employees WHERE status = 'active' GROUP BY label ORDER BY value DESC"),
            'by_paytype' => cdp_opsQ("SELECT pay_type label, COUNT(*) value FROM cdb_hr_employees WHERE status = 'active' GROUP BY label"),
            'leave_by_type' => cdp_opsQ("SELECT t.name label, COALESCE(SUM(r.days),0) value FROM cdb_hr_leave_types t LEFT JOIN cdb_hr_leave_requests r ON r.leave_type_id = t.id AND r.status = 'approved'
                                         AND YEAR(r.start_date) = YEAR(CURDATE()) GROUP BY t.id, t.name HAVING value > 0 ORDER BY value DESC"),
            'hours_daily' => cdp_opsQ("SELECT work_date label, ROUND(SUM(hours + overtime_hours)/100, 1) value, ROUND(SUM(overtime_hours)/100,1) ot FROM cdb_hr_timesheets
                                       WHERE status = 'approved' AND work_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY) GROUP BY work_date ORDER BY work_date"),
            'hours_by_branch' => cdp_opsQ("SELECT COALESCE(b.name,'No branch') label, ROUND(SUM(t.hours + t.overtime_hours)/100, 1) value FROM cdb_hr_timesheets t LEFT JOIN cdb_staff_branches b ON b.id = t.branch_id
                                          WHERE t.status = 'approved' AND t.work_date >= DATE_FORMAT(CURDATE(), '%Y-%m-01') GROUP BY label ORDER BY value DESC"),
            'can_see_money' => $sens,
            'alerts' => hr_alerts(),
        ];
        if ($sens) {
            $d['payroll_trend'] = array_map(function ($r) {
                return ['label' => $r->period, 'gross' => hr_fromPesewas($r->g), 'net' => hr_fromPesewas($r->n), 'tax' => hr_fromPesewas($r->t), 'ssnit' => hr_fromPesewas($r->s), 'employer' => hr_fromPesewas($r->e), 'headcount' => (int) $r->h];
            }, cdp_opsQ("SELECT period, SUM(total_gross) g, SUM(total_net) n, SUM(total_paye) t, SUM(total_ssnit) s, SUM(total_employer) e, SUM(headcount) h FROM cdb_hr_payroll_runs
                         WHERE status IN ('locked','approved','draft') GROUP BY period ORDER BY period DESC LIMIT 12"));
            $d['payroll_trend'] = array_reverse($d['payroll_trend']);
            $last = end($d['payroll_trend']) ?: null;
            $d['kpi']['last_gross'] = $last ? $last['gross'] : null;
            $d['kpi']['last_net'] = $last ? $last['net'] : null;
            $d['kpi']['last_employer'] = $last ? $last['employer'] : null;
            $d['kpi']['monthly_basic'] = hr_fromPesewas((int) cdp_opsVal("SELECT COALESCE(SUM(basic_salary),0) FROM cdb_hr_employees WHERE status = 'active' AND pay_type = 'salary' AND salary_currency = 'GHS'"));
            $d['cost_by_department'] = array_map(function ($r) { return ['label' => $r->label, 'value' => hr_fromPesewas($r->v)]; },
                cdp_opsQ("SELECT COALESCE(d.name,'Unassigned') label, SUM(s.employer_cost) v FROM cdb_hr_payslips s JOIN cdb_hr_payroll_runs r ON r.id = s.run_id
                          LEFT JOIN cdb_departments d ON d.id = s.department_id WHERE r.id = (SELECT id FROM cdb_hr_payroll_runs WHERE status <> 'reversed' ORDER BY period DESC, id DESC LIMIT 1)
                          GROUP BY label ORDER BY v DESC"));
        }
        $d['productivity'] = hr_productivity();
        return $d;
    }

    /** Productivity per staff member: activity engine (helpers/staff_activity.php) + paid hours. */
    function hr_productivity()
    {
        $days = max(7, min(90, (int) hr_setting('productivity_days')));
        $from = date('Y-m-d', strtotime("-{$days} days"));
        $to = hr_today();
        $target = max(0.1, (float) hr_setting('productivity_target'));
        $out = ['from' => $from, 'to' => $to, 'rows' => [], 'by_day' => [], 'by_hour' => [], 'target' => $target];
        $paid = [];
        foreach (cdp_opsQ("SELECT user_id, SUM(hours + overtime_hours) h FROM cdb_hr_timesheets WHERE status = 'approved' AND work_date BETWEEN :f AND :t GROUP BY user_id", [':f' => $from, ':t' => $to]) as $r) {
            $paid[(int) $r->user_id] = (int) $r->h;
        }
        $sum = null;
        try {
            require_once __DIR__ . '/staff_activity.php';
            if (function_exists('cdp_spSummary')) {
                $sum = cdp_spSummary($from, $to, []);
            }
        } catch (Throwable $e) {
            error_log('HR_PRODUCTIVITY ' . $e->getMessage());
        }
        $names = [];
        foreach (cdp_opsQ("SELECT e.user_id, TRIM(CONCAT(COALESCE(u.fname,''),' ',COALESCE(u.lname,''))) name, d.name dept FROM cdb_hr_employees e JOIN cdb_users u ON u.id = e.user_id
                           LEFT JOIN cdb_departments d ON d.id = e.department_id WHERE e.status = 'active'") as $r) {
            $names[(int) $r->user_id] = [$r->name, $r->dept];
        }
        $rows = [];
        foreach ((array) ($sum['rows'] ?? []) as $r) {
            $r = (array) $r;
            $uid = (int) ($r['user_id'] ?? $r['id'] ?? 0);
            if (!$uid) {
                continue;
            }
            $activeH = round(((int) ($r['active_seconds'] ?? $r['active'] ?? 0)) / 3600, 1);
            $pk = (int) ($r['packages_added'] ?? 0) + (int) ($r['packages_edited'] ?? 0) + (int) ($r['consolidations'] ?? 0) + (int) ($r['pickups'] ?? 0);
            $events = (int) ($r['events'] ?? 0);
            $ph = $activeH > 0 ? round($pk / $activeH, 2) : 0;
            $rows[$uid] = ['user_id' => $uid, 'name' => $names[$uid][0] ?? ($r['name'] ?? cdp_opsUserName($uid)), 'department' => $names[$uid][1] ?? '',
                'active_hours' => $activeH, 'paid_hours' => round(($paid[$uid] ?? 0) / 100, 1), 'packages' => $pk, 'actions' => $events, 'per_hour' => $ph,
                'score' => (int) min(100, round($ph / $target * 100)), 'utilisation' => ($paid[$uid] ?? 0) > 0 ? (int) min(100, round($activeH * 100 / (($paid[$uid] ?? 0) / 100))) : null];
        }
        foreach ($paid as $uid => $h) {
            if (!isset($rows[$uid]) && isset($names[$uid])) {
                $rows[$uid] = ['user_id' => $uid, 'name' => $names[$uid][0], 'department' => $names[$uid][1], 'active_hours' => 0, 'paid_hours' => round($h / 100, 1), 'packages' => 0,
                    'actions' => 0, 'per_hour' => 0, 'score' => 0, 'utilisation' => 0];
            }
        }
        usort($rows, function ($a, $b) { return $b['score'] <=> $a['score'] ?: $b['packages'] <=> $a['packages']; });
        $out['rows'] = array_values($rows);
        foreach ((array) ($sum['by_day'] ?? []) as $day => $v) {
            $v = (array) $v;
            $out['by_day'][] = ['label' => $day, 'hours' => round(($v['seconds'] ?? 0) / 3600, 1), 'packages' => (int) ($v['packages'] ?? 0), 'actions' => (int) ($v['events'] ?? 0)];
        }
        usort($out['by_day'], function ($a, $b) { return strcmp($a['label'], $b['label']); });
        foreach ((array) ($sum['by_hour'] ?? []) as $h => $v) {
            $v = (array) $v;
            $out['by_hour'][] = ['label' => sprintf('%02d', $h), 'value' => round(($v['seconds'] ?? 0) / 3600, 1)];
        }
        $t = (array) ($sum['totals'] ?? []);
        $out['totals'] = ['active_hours' => (float) ($t['active_hours'] ?? 0), 'packages' => (int) ($t['packages_added'] ?? 0), 'per_hour' => (float) ($t['per_hour'] ?? 0),
            'paid_hours' => round(array_sum($paid) / 100, 1), 'staff' => count($rows),
            'avg_score' => $rows ? (int) round(array_sum(array_column($rows, 'score')) / count($rows)) : 0];
        return $out;
    }

    function hr_alerts()
    {
        $alerts = [];
        $cd = (int) hr_setting('contract_alert_days');
        foreach (cdp_opsQ("SELECT e.user_id, e.contract_end d, TRIM(CONCAT(u.fname,' ',u.lname)) name FROM cdb_hr_employees e JOIN cdb_users u ON u.id = e.user_id
                           WHERE e.status = 'active' AND e.contract_end BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL :n DAY)", [':n' => $cd]) as $r) {
            $alerts[] = ['kind' => 'contract', 'tone' => 'warn', 'text' => "{$r->name}: contract ends {$r->d}", 'user_id' => (int) $r->user_id, 'date' => $r->d];
        }
        foreach (cdp_opsQ("SELECT e.user_id, e.probation_end d, TRIM(CONCAT(u.fname,' ',u.lname)) name FROM cdb_hr_employees e JOIN cdb_users u ON u.id = e.user_id
                           WHERE e.status = 'active' AND e.confirmation_date IS NULL AND e.probation_end BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)") as $r) {
            $alerts[] = ['kind' => 'probation', 'tone' => 'info', 'text' => "{$r->name}: probation ends {$r->d}", 'user_id' => (int) $r->user_id, 'date' => $r->d];
        }
        foreach (cdp_opsQ("SELECT d.user_id, d.title, d.expiry_date dt, TRIM(CONCAT(u.fname,' ',u.lname)) name FROM cdb_hr_documents d JOIN cdb_users u ON u.id = d.user_id
                           WHERE d.expiry_date IS NOT NULL AND d.expiry_date <= DATE_ADD(CURDATE(), INTERVAL :n DAY) ORDER BY d.expiry_date", [':n' => (int) hr_setting('document_alert_days')]) as $r) {
            $alerts[] = ['kind' => 'document', 'tone' => $r->dt < hr_today() ? 'bad' : 'warn', 'text' => "{$r->name}: {$r->title} " . ($r->dt < hr_today() ? 'expired' : 'expires') . " {$r->dt}", 'user_id' => (int) $r->user_id, 'date' => $r->dt];
        }
        foreach (cdp_opsQ("SELECT e.user_id, e.date_of_birth d, TRIM(CONCAT(u.fname,' ',u.lname)) name FROM cdb_hr_employees e JOIN cdb_users u ON u.id = e.user_id
                           WHERE e.status = 'active' AND e.date_of_birth IS NOT NULL AND DATE_FORMAT(e.date_of_birth, '%m-%d') BETWEEN DATE_FORMAT(CURDATE(), '%m-%d') AND DATE_FORMAT(DATE_ADD(CURDATE(), INTERVAL 7 DAY), '%m-%d')") as $r) {
            $alerts[] = ['kind' => 'birthday', 'tone' => 'ok', 'text' => "{$r->name}: birthday " . date('j M', strtotime($r->d)), 'user_id' => (int) $r->user_id, 'date' => $r->d];
        }
        foreach (cdp_opsQ("SELECT e.user_id, e.hire_date d, TRIM(CONCAT(u.fname,' ',u.lname)) name, TIMESTAMPDIFF(YEAR, e.hire_date, DATE_ADD(CURDATE(), INTERVAL 7 DAY)) y FROM cdb_hr_employees e JOIN cdb_users u ON u.id = e.user_id
                           WHERE e.status = 'active' AND e.hire_date < DATE_SUB(CURDATE(), INTERVAL 300 DAY) AND DATE_FORMAT(e.hire_date, '%m-%d') BETWEEN DATE_FORMAT(CURDATE(), '%m-%d') AND DATE_FORMAT(DATE_ADD(CURDATE(), INTERVAL 7 DAY), '%m-%d')") as $r) {
            $alerts[] = ['kind' => 'anniversary', 'tone' => 'ok', 'text' => "{$r->name}: {$r->y} years on " . date('j M', strtotime($r->d)), 'user_id' => (int) $r->user_id, 'date' => $r->d];
        }
        return $alerts;
    }

    /** Org chart tree from line managers. */
    function hr_orgChart()
    {
        $rows = cdp_opsQ("SELECT e.user_id id, e.line_manager_id parent, TRIM(CONCAT(COALESCE(u.fname,''),' ',COALESCE(u.lname,''))) name, e.job_title title, d.name dept, b.name branch
                          FROM cdb_hr_employees e JOIN cdb_users u ON u.id = e.user_id LEFT JOIN cdb_departments d ON d.id = e.department_id LEFT JOIN cdb_staff_branches b ON b.id = e.branch_id
                          WHERE e.status = 'active' ORDER BY u.fname");
        $ids = array_flip(array_map(function ($r) { return (int) $r->id; }, $rows));
        foreach ($rows as $r) {
            if (!$r->parent || !isset($ids[(int) $r->parent]) || (int) $r->parent === (int) $r->id) {
                $r->parent = null;
            }
        }
        return $rows;
    }
}
