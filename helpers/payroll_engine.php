<?php
// *************************************************************************
// *                                                                       *
// * Swiftlane - Integrated Web Shipping System                            *
// * Copyright (c) iSolveAfrica Ltd. All rights reserved.                  *
// *                                                                       *
// *************************************************************************

/**
 * Ghana payroll calculation engine (pure: no database, no session).
 *
 * MONEY: every amount is an integer number of pesewas (GHS 1.00 = 100).
 * Percentages are basis points (5.5 % = 550, 17.5 % = 1750). Floats are
 * used nowhere in the money path. Rounding is defined once, hr_pctOf():
 * half-up to the nearest pesewa, per component.
 *
 * RATES are passed in by the caller (helpers/payroll.php reads the rows that
 * are effective for the pay period's date from cdb_hr_tax_bands and
 * cdb_hr_statutory_rates). Nothing statutory is hard-coded here: the engine
 * only knows the ORDER of the calculation.
 *
 * Calculation order (per employee, per period):
 *   1  Gross = basic (or hours x rate, or days x rate) prorated
 *            + allowances + overtime + bonus + other earnings
 *   2  Employee SSNIT 5.5 % of pensionable pay, held between the minimum
 *      and maximum insurable earnings
 *   3  Employer 13 %; of the 18.5 % total, 13.5 % Tier 1 (SSNIT), rest Tier 2
 *   4  Tier 3 voluntary (employee / employer); relief capped
 *   5  Chargeable = taxable earnings - employee SSNIT - allowable Tier 3 - reliefs
 *   6  PAYE on the graduated bands
 *   7  Overtime tax (qualifying junior staff), bonus tax, non-resident flat
 *      rate, casual worker treatment
 *   8  Other deductions in priority order, limited by the deductions cap and
 *      the net pay floor (anything not taken is reported as a shortfall)
 *   9  Net = gross - SSNIT - Tier 3 (ee) - PAYE - special taxes - deductions
 *  10  Flags: net below floor, zero/negative net, below minimum wage
 */

if (!function_exists('hr_pctOf')) {

    /** amount x bp / 10000, rounded half-up to a pesewa (the one rounding rule). */
    function hr_pctOf($amount, $bp)
    {
        $amount = (int) $amount;
        $bp = (int) $bp;
        $num = $amount * $bp;
        if ($num >= 0) {
            return intdiv($num + 5000, 10000);
        }
        return -intdiv(-$num + 5000, 10000);
    }

    /** a x num / den rounded half-up (proration). */
    function hr_ratio($amount, $num, $den)
    {
        $den = (int) $den;
        if ($den <= 0) {
            return 0;
        }
        $x = (int) $amount * (int) $num;
        return $x >= 0 ? intdiv(2 * $x + $den, 2 * $den) : -intdiv(-2 * $x + $den, 2 * $den);
    }

    /** "1,234.56" / "1234.5" / 1234 -> pesewas. Never goes through a float. */
    function hr_toPesewas($v)
    {
        if (is_int($v)) {
            return $v * 100;
        }
        $s = str_replace([',', ' ', 'GHS', 'GH¢', '$'], '', trim((string) $v));
        if ($s === '' || !preg_match('/^-?\d*(\.\d*)?$/', $s)) {
            return 0;
        }
        $neg = $s[0] === '-';
        $s = ltrim($s, '-');
        $parts = explode('.', $s, 2);
        $whole = (int) ($parts[0] === '' ? 0 : $parts[0]);
        $frac = isset($parts[1]) ? $parts[1] : '';
        $cents = (int) str_pad(substr($frac, 0, 2), 2, '0');
        if (strlen($frac) > 2 && (int) $frac[2] >= 5) {
            $cents++;
        }
        $p = $whole * 100 + $cents;
        return $neg ? -$p : $p;
    }

    /** pesewas -> "1234.56" (no grouping; for storage/exports). */
    function hr_fromPesewas($p)
    {
        $p = (int) $p;
        $neg = $p < 0;
        $p = abs($p);
        return ($neg ? '-' : '') . intdiv($p, 100) . '.' . str_pad((string) ($p % 100), 2, '0', STR_PAD_LEFT);
    }

    /** "17.5" (percent) -> 1750 bp, no float. */
    function hr_pctToBp($v)
    {
        return hr_toPesewas($v);
    }

    /**
     * Graduated tax. $bands = [[width_pesewas|null, rate_bp], ...] in order;
     * null width = everything above. Returns ['tax' => int, 'lines' => [...]].
     */
    function hr_bandTax($chargeable, array $bands)
    {
        $left = max(0, (int) $chargeable);
        $tax = 0;
        $lines = [];
        foreach ($bands as $b) {
            if ($left <= 0) {
                break;
            }
            $width = $b[0] === null ? $left : min($left, (int) $b[0]);
            $t = hr_pctOf($width, (int) $b[1]);
            $lines[] = ['amount' => $width, 'rate_bp' => (int) $b[1], 'tax' => $t];
            $tax += $t;
            $left -= $width;
        }
        return ['tax' => $tax, 'lines' => $lines];
    }

    /**
     * Effective-dated selection. $rows: arrays/objects with effective_from (Y-m-d)
     * and effective_to (Y-m-d|null) plus a grouping key. Returns the rows valid
     * on $date; when several sets of the same key overlap, the latest
     * effective_from wins (so a correction row supersedes an older one).
     */
    function hr_pickEffective(array $rows, $date, $groupKey = 'rate_key')
    {
        $best = [];
        foreach ($rows as $row) {
            $row = (array) $row;
            $from = (string) ($row['effective_from'] ?? '0000-00-00');
            $to = $row['effective_to'] ?? null;
            if ($from > $date || ($to !== null && $to !== '' && $to < $date)) {
                continue;
            }
            $k = (string) ($row[$groupKey] ?? '');
            if (!isset($best[$k]) || $from > $best[$k]['from']) {
                $best[$k] = ['from' => $from, 'rows' => [$row]];
            } elseif ($from === $best[$k]['from']) {
                $best[$k]['rows'][] = $row;
            }
        }
        $out = [];
        foreach ($best as $k => $b) {
            foreach ($b['rows'] as $row) {
                $out[] = $row;
            }
        }
        return $out;
    }

    /** Band rows (table_code, effective_from, effective_to, seq, band_width|null, rate_bp) -> engine bands for $date. */
    function hr_bandsFor(array $rows, $date)
    {
        $tables = [];
        foreach ($rows as $row) {
            $row = (array) $row;
            $from = (string) $row['effective_from'];
            $to = $row['effective_to'] ?? null;
            if ($from > $date || ($to !== null && $to !== '' && $to < $date)) {
                continue;
            }
            $tables[$from][] = $row;
        }
        if (!$tables) {
            return [];
        }
        krsort($tables);
        $set = reset($tables);
        usort($set, function ($a, $b) { return (int) $a['seq'] <=> (int) $b['seq']; });
        return array_map(function ($x) {
            return [$x['band_width'] === null || $x['band_width'] === '' ? null : (int) $x['band_width'], (int) $x['rate_bp']];
        }, $set);
    }

    /** Default rate set (callers override with the effective-dated rows). */
    function hr_engineDefaults()
    {
        return [
            'bands' => [],
            'ssnit_employee_bp' => 550, 'ssnit_employer_bp' => 1300, 'ssnit_tier1_bp' => 1350,
            'ssnit_max_insurable' => 0, 'ssnit_min_insurable' => 0,
            'tier3_relief_cap_bp' => 1650,
            'nonresident_bp' => 2500,
            'overtime_threshold_bp' => 5000, 'overtime_low_bp' => 500, 'overtime_high_bp' => 1000, 'overtime_junior_annual_cap' => 0,
            'bonus_threshold_bp' => 1500, 'bonus_bp' => 500,
            'casual_mode' => 'paye', 'casual_bp' => 0,
            'net_floor' => 0, 'min_wage_monthly' => 0,
            'deduction_cap_bp' => 0,
        ];
    }

    /**
     * Compute one payslip.
     *
     * $e keys (all money in pesewas):
     *   pay_type        salary | hourly | daily
     *   basic           monthly basic (salary) – before proration
     *   prorate_num/den worked / scheduled days (joiner, leaver, unpaid leave). den 0 = no proration
     *   hours, hourly_rate, overtime_hours, overtime_multiplier_bp (15000 = 1.5x)
     *   days, daily_rate
     *   earnings        [[code, name, amount, taxable_bp (10000 = fully taxable), pensionable bool, kind]]
     *                   kind: allowance | overtime | bonus | other
     *   deductions      [[code, name, amount, priority]]
     *   resident, junior, casual, ssnit_exempt (bool)
     *   tier3_employee_bp, tier3_employer_bp
     *   reliefs_monthly (pesewas)
     *   annual_basic, bonus_ytd (bonus already paid this year, for the 15 % threshold)
     *   annual_income_estimate (for the junior overtime cap)
     *   has_payment_details (bool)
     */
    function hr_calculate(array $e, array $rates)
    {
        $r = array_merge(hr_engineDefaults(), $rates);
        $g = function ($k, $d = 0) use ($e) { return array_key_exists($k, $e) && $e[$k] !== null ? $e[$k] : $d; };
        $flags = [];
        $lines = [];

        // ---- 1. earnings ------------------------------------------------
        $payType = (string) $g('pay_type', 'salary');
        $hourlyRate = (int) $g('hourly_rate');
        $hourLines = (array) $g('hour_lines', []);
        if ($payType === 'hourly' && $hourLines) {
            // One line per branch / office: [label, hours (hundredths), rate, overtime hours, overtime multiplier bp]
            $basic = 0;
            $otFromLines = 0;
            foreach ($hourLines as $hl) {
                $amt = hr_ratio((int) $hl[2], (int) $hl[1], 100);
                $basic += $amt;
                $lines[] = ['type' => 'earning', 'code' => 'HOURS', 'name' => (string) $hl[0] . ' (' . hr_fromPesewas((int) $hl[1]) . ' h @ ' . hr_fromPesewas((int) $hl[2]) . ')', 'amount' => $amt, 'detail' => true];
                if (!empty($hl[3])) {
                    $ot = hr_ratio(hr_pctOf((int) $hl[2], (int) ($hl[4] ?? 15000)), (int) $hl[3], 100);
                    $otFromLines += $ot;
                    $lines[] = ['type' => 'earning', 'code' => 'OVERTIME', 'name' => (string) $hl[0] . ' overtime (' . hr_fromPesewas((int) $hl[3]) . ' h)', 'amount' => $ot];
                }
            }
            $basicLabel = 'Hourly pay (' . hr_fromPesewas(array_sum(array_map(function ($x) { return (int) $x[1]; }, $hourLines))) . ' h)';
        } elseif ($payType === 'hourly') {
            // hours are stored in hundredths (7.5 h = 750)
            $basic = hr_ratio($hourlyRate, (int) $g('hours'), 100);
            $basicLabel = 'Hourly pay (' . hr_fromPesewas((int) $g('hours')) . ' h)';
        } elseif ($payType === 'daily') {
            $basic = (int) $g('daily_rate') * (int) $g('days');
            $basicLabel = 'Daily pay (' . (int) $g('days') . ' days)';
        } else {
            $basic = (int) $g('basic');
            $num = (int) $g('prorate_num');
            $den = (int) $g('prorate_den');
            if ($den > 0 && $num < $den) {
                $basic = hr_ratio($basic, max(0, $num), $den);
                $flags[] = 'prorated';
            }
            $basicLabel = 'Basic salary';
        }
        if (!($payType === 'hourly' && $hourLines)) {
            $lines[] = ['type' => 'earning', 'code' => 'BASIC', 'name' => $basicLabel, 'amount' => $basic];
        } else {
            // per-branch lines already carry the hours; put them first, before allowances
            $lines = array_merge(array_values(array_filter($lines, function ($l) { return $l['code'] === 'HOURS'; })), array_values(array_filter($lines, function ($l) { return $l['code'] !== 'HOURS'; })));
        }

        $allowTaxable = 0;
        $pensionableExtra = 0;
        $overtime = 0;
        $bonus = 0;
        $otherEarn = 0;
        $exemptEarn = 0;
        if (!empty($otFromLines)) {
            $overtime += $otFromLines;
        }

        $otHours = (int) $g('overtime_hours');
        if ($otHours > 0 && $hourlyRate > 0) {
            $mult = (int) $g('overtime_multiplier_bp', 15000);
            $otPay = hr_ratio(hr_pctOf($hourlyRate, $mult), $otHours, 100);
            $overtime += $otPay;
            $lines[] = ['type' => 'earning', 'code' => 'OVERTIME', 'name' => 'Overtime (' . hr_fromPesewas($otHours) . ' h)', 'amount' => $otPay];
        }

        foreach ((array) $g('earnings', []) as $x) {
            $amt = (int) ($x[2] ?? 0);
            if ($amt === 0) {
                continue;
            }
            $kind = (string) ($x[5] ?? 'allowance');
            $lines[] = ['type' => 'earning', 'code' => (string) $x[0], 'name' => (string) $x[1], 'amount' => $amt];
            if ($kind === 'overtime') {
                $overtime += $amt;
                continue;
            }
            if ($kind === 'bonus') {
                $bonus += $amt;
                continue;
            }
            $tbp = isset($x[3]) ? (int) $x[3] : 10000;
            $taxablePart = $tbp >= 10000 ? $amt : hr_pctOf($amt, $tbp);
            $allowTaxable += $taxablePart;
            $exemptEarn += $amt - $taxablePart;
            $otherEarn += $amt;
            if (!empty($x[4])) {
                $pensionableExtra += $amt;
            }
        }
        $gross = $basic + $otherEarn + $overtime + $bonus;

        // ---- 2/3. SSNIT ----------------------------------------------------
        $pensionable = $basic + $pensionableExtra;
        $ssnitBase = 0;
        $ssnitEe = $ssnitEr = $tier1 = $tier2 = 0;
        if (empty($e['ssnit_exempt']) && $pensionable > 0) {
            $ssnitBase = $pensionable;
            $max = (int) $r['ssnit_max_insurable'];
            $min = (int) $r['ssnit_min_insurable'];
            if ($max > 0 && $ssnitBase > $max) {
                $ssnitBase = $max;
                $flags[] = 'ssnit_capped';
            }
            if ($min > 0 && $ssnitBase < $min) {
                $ssnitBase = $min;
                $flags[] = 'ssnit_minimum';
            }
            $ssnitEe = hr_pctOf($ssnitBase, (int) $r['ssnit_employee_bp']);
            $ssnitEr = hr_pctOf($ssnitBase, (int) $r['ssnit_employer_bp']);
            $tier1 = hr_pctOf($ssnitBase, (int) $r['ssnit_tier1_bp']);
            $tier2 = $ssnitEe + $ssnitEr - $tier1;   // the rest of the 18.5 % goes to the Tier 2 trustee
        }

        // ---- 4. Tier 3 -------------------------------------------------------
        $t3Ee = hr_pctOf($basic, (int) $g('tier3_employee_bp'));
        $t3Er = hr_pctOf($basic, (int) $g('tier3_employer_bp'));
        $t3Cap = hr_pctOf($basic, (int) $r['tier3_relief_cap_bp']);
        $t3Allow = min($t3Ee, $t3Cap);
        $t3ErTaxable = max(0, $t3Er - max(0, $t3Cap - $t3Ee));   // employer Tier 3 above the remaining cap is a taxable benefit

        // ---- 7a. overtime / bonus split -------------------------------------
        $resident = !array_key_exists('resident', $e) || !empty($e['resident']);
        $casual = !empty($e['casual']);
        $otTax = 0;
        $otTaxable = $overtime;
        $annualCap = (int) $r['overtime_junior_annual_cap'];
        $qualifiesOt = $resident && !empty($e['junior']) && $overtime > 0
            && ($annualCap <= 0 || (int) $g('annual_income_estimate', $basic * 12) <= $annualCap);
        if ($qualifiesOt) {
            $limit = hr_pctOf($basic, (int) $r['overtime_threshold_bp']);
            $low = min($overtime, $limit);
            $high = $overtime - $low;
            $otTax = hr_pctOf($low, (int) $r['overtime_low_bp']) + hr_pctOf($high, (int) $r['overtime_high_bp']);
            $otTaxable = 0;
        }

        $bonusTax = 0;
        $bonusTaxable = $bonus;
        if ($resident && $bonus > 0) {
            $annualBasic = (int) $g('annual_basic', $basic * 12);
            $room = max(0, hr_pctOf($annualBasic, (int) $r['bonus_threshold_bp']) - (int) $g('bonus_ytd'));
            $within = min($bonus, $room);
            $bonusTax = hr_pctOf($within, (int) $r['bonus_bp']);
            $bonusTaxable = $bonus - $within;   // excess joins chargeable income
        }

        // ---- 5. chargeable ---------------------------------------------------
        $taxable = $basic + $allowTaxable + $otTaxable + $bonusTaxable + $t3ErTaxable;
        $reliefs = $resident ? (int) $g('reliefs_monthly') : 0;
        $chargeable = max(0, $taxable - $ssnitEe - $t3Allow - $reliefs);

        // ---- 6/7. PAYE -------------------------------------------------------
        $bandLines = [];
        if (!$resident) {
            // Non-resident: flat rate on employment income, no reliefs, no bands.
            $chargeable = max(0, $taxable - $ssnitEe);
            $paye = hr_pctOf($chargeable, (int) $r['nonresident_bp']);
            $flags[] = 'non_resident';
        } elseif ($casual && $r['casual_mode'] === 'flat') {
            $paye = hr_pctOf($gross, (int) $r['casual_bp']);
            $flags[] = 'casual_flat';
        } elseif ($casual && $r['casual_mode'] === 'exempt') {
            $paye = 0;
        } else {
            $bt = hr_bandTax($chargeable, (array) $r['bands']);
            $paye = $bt['tax'];
            $bandLines = $bt['lines'];
        }

        // ---- 8. other deductions --------------------------------------------
        $statutory = $ssnitEe + $t3Ee + $paye + $otTax + $bonusTax;
        $afterStatutory = $gross - $statutory;
        $floor = (int) $r['net_floor'];
        $capBp = (int) $r['deduction_cap_bp'];
        $capAmount = $capBp > 0 ? hr_pctOf($gross, $capBp) : PHP_INT_MAX;
        $deds = (array) $g('deductions', []);
        usort($deds, function ($a, $b) { return ((int) ($a[3] ?? 100)) <=> ((int) ($b[3] ?? 100)); });
        $taken = 0;
        $applied = [];
        $shortfall = [];
        foreach ($deds as $d) {
            $want = max(0, (int) ($d[2] ?? 0));
            if ($want === 0) {
                continue;
            }
            $room = min($afterStatutory - $taken - $floor, $capAmount - $taken);
            $take = max(0, min($want, $room));
            if ($take > 0) {
                $applied[] = ['type' => 'deduction', 'code' => (string) $d[0], 'name' => (string) $d[1], 'amount' => $take];
                $taken += $take;
            }
            if ($take < $want) {
                $shortfall[] = ['code' => (string) $d[0], 'name' => (string) $d[1], 'wanted' => $want, 'taken' => $take];
            }
        }
        if ($shortfall) {
            $flags[] = 'deduction_shortfall';
        }

        // ---- 9. net ---------------------------------------------------------
        $net = $afterStatutory - $taken;

        if ($ssnitEe) {
            $lines[] = ['type' => 'statutory', 'code' => 'SSNIT_EE', 'name' => 'SSNIT (employee)', 'amount' => $ssnitEe];
        }
        if ($t3Ee) {
            $lines[] = ['type' => 'statutory', 'code' => 'TIER3_EE', 'name' => 'Tier 3 (employee)', 'amount' => $t3Ee];
        }
        $lines[] = ['type' => 'statutory', 'code' => 'PAYE', 'name' => $resident ? 'PAYE income tax' : 'Income tax (non-resident)', 'amount' => $paye];
        if ($otTax) {
            $lines[] = ['type' => 'statutory', 'code' => 'OT_TAX', 'name' => 'Overtime tax', 'amount' => $otTax];
        }
        if ($bonusTax) {
            $lines[] = ['type' => 'statutory', 'code' => 'BONUS_TAX', 'name' => 'Bonus tax', 'amount' => $bonusTax];
        }
        foreach ($applied as $a) {
            $lines[] = $a;
        }
        if ($ssnitEr) {
            $lines[] = ['type' => 'employer', 'code' => 'SSNIT_ER', 'name' => 'SSNIT (employer 13%)', 'amount' => $ssnitEr];
        }
        if ($t3Er) {
            $lines[] = ['type' => 'employer', 'code' => 'TIER3_ER', 'name' => 'Tier 3 (employer)', 'amount' => $t3Er];
        }

        // ---- 10. safeguards -------------------------------------------------
        if ($net <= 0) {
            $flags[] = 'zero_or_negative_net';
        } elseif ($floor > 0 && $net < $floor) {
            $flags[] = 'below_net_floor';
        }
        $minWage = (int) $r['min_wage_monthly'];
        if ($minWage > 0 && $payType === 'salary' && (int) $g('prorate_den') === 0 && $basic < $minWage) {
            $flags[] = 'below_minimum_wage';
        }
        if (array_key_exists('has_payment_details', $e) && empty($e['has_payment_details'])) {
            $flags[] = 'missing_payment_details';
        }

        return [
            'basic' => $basic, 'gross' => $gross, 'overtime' => $overtime, 'bonus' => $bonus, 'allowances' => $otherEarn,
            'exempt_earnings' => $exemptEarn, 'pensionable' => $pensionable, 'ssnit_base' => $ssnitBase,
            'ssnit_employee' => $ssnitEe, 'ssnit_employer' => $ssnitEr, 'tier1' => $tier1, 'tier2' => $tier2,
            'tier3_employee' => $t3Ee, 'tier3_employer' => $t3Er, 'tier3_allowable' => $t3Allow,
            'taxable' => $taxable, 'reliefs' => $reliefs, 'chargeable' => $chargeable,
            'paye' => $paye, 'overtime_tax' => $otTax, 'bonus_tax' => $bonusTax, 'total_tax' => $paye + $otTax + $bonusTax,
            'other_deductions' => $taken, 'total_deductions' => $statutory + $taken, 'net' => $net,
            'employer_cost' => $gross + $ssnitEr + $t3Er,
            'band_lines' => $bandLines, 'lines' => $lines, 'shortfall' => $shortfall, 'flags' => array_values(array_unique($flags)),
        ];
    }

    /**
     * Annual personal reliefs in pesewas from configurable amounts.
     * $cfg: marriage, child_education (per child), child_max, aged_dependant (per person), aged_max,
     *       old_age, disability_bp (share of assessable income)
     * $p:   married|has_responsibility, children, aged_dependants, age, disabled, annual_assessable
     */
    function hr_annualReliefs(array $cfg, array $p)
    {
        $t = 0;
        if (!empty($p['married']) || !empty($p['has_responsibility'])) {
            $t += (int) ($cfg['marriage'] ?? 0);
        }
        $t += (int) ($cfg['child_education'] ?? 0) * min((int) ($p['children'] ?? 0), (int) ($cfg['child_max'] ?? 3));
        $t += (int) ($cfg['aged_dependant'] ?? 0) * min((int) ($p['aged_dependants'] ?? 0), (int) ($cfg['aged_max'] ?? 2));
        if ((int) ($p['age'] ?? 0) >= 60) {
            $t += (int) ($cfg['old_age'] ?? 0);
        }
        if (!empty($p['disabled'])) {
            $t += hr_pctOf((int) ($p['annual_assessable'] ?? 0), (int) ($cfg['disability_bp'] ?? 0));
        }
        return $t;
    }

    /** Working days (Mon-Fri) between two Y-m-d dates inclusive, excluding the given holiday dates. */
    function hr_workingDays($from, $to, array $holidays = [])
    {
        $a = strtotime($from . ' 12:00:00');
        $b = strtotime($to . ' 12:00:00');
        if (!$a || !$b || $b < $a) {
            return 0;
        }
        $h = array_flip($holidays);
        $n = 0;
        for ($t = $a; $t <= $b; $t += 86400) {
            $dow = (int) date('N', $t);
            if ($dow <= 5 && !isset($h[date('Y-m-d', $t)])) {
                $n++;
            }
        }
        return $n;
    }

    /**
     * Final settlement on exit (pure). Amounts in pesewas.
     * $p: basic (monthly), days_month (for the daily rate), leave_days (unused annual leave, may be fractional string/float),
     *     service_days, gratuity_days_per_year, redundancy_weeks_per_year, exit_type, loan_balance, recover_loans, leave_pay
     * Returns ['lines' => [[code, name, kind earning|deduction, amount]], 'earnings', 'deductions', 'daily_rate'].
     * The prorated salary of the last month is paid by the normal payroll run (exit date proration).
     */
    function hr_settlement(array $p)
    {
        $basic = (int) ($p['basic'] ?? 0);
        $daily = hr_ratio($basic, 1, max(1, (int) ($p['days_month'] ?? 22)));
        $lines = [];
        $leaveCenti = (int) round(((float) ($p['leave_days'] ?? 0)) * 100);   // hundredths of a day
        if (!empty($p['leave_pay']) && $leaveCenti > 0) {
            $lines[] = ['LEAVE_PAY', 'Unused annual leave (' . rtrim(rtrim(number_format($leaveCenti / 100, 2, '.', ''), '0'), '.') . ' days)', 'earning', hr_ratio($daily, $leaveCenti, 100)];
        }
        $svc = max(0, (int) ($p['service_days'] ?? 0));
        $gd = (int) round(((float) ($p['gratuity_days_per_year'] ?? 0)) * 100);
        if ($gd > 0 && $svc > 0) {
            $lines[] = ['GRATUITY', 'Gratuity / end of service', 'earning', hr_ratio($daily * $gd, $svc, 36500)];
        }
        $rw = (int) round(((float) ($p['redundancy_weeks_per_year'] ?? 0)) * 100);
        if (($p['exit_type'] ?? '') === 'redundancy' && $rw > 0 && $svc > 0) {
            $weekly = hr_ratio($basic * 12, 1, 52);
            $lines[] = ['REDUNDANCY', 'Redundancy pay', 'earning', hr_ratio($weekly * $rw, $svc, 36500)];
        }
        $loan = max(0, (int) ($p['loan_balance'] ?? 0));
        if (!empty($p['recover_loans']) && $loan > 0) {
            $lines[] = ['LOAN_RECOVERY', 'Outstanding loans and advances', 'deduction', $loan];
        }
        $e = 0;
        $d = 0;
        foreach ($lines as $l) {
            $l[2] === 'earning' ? $e += $l[3] : $d += $l[3];
        }
        return ['lines' => $lines, 'earnings' => $e, 'deductions' => $d, 'daily_rate' => $daily];
    }

    /** Equal instalment for a loan (flat interest on principal, per month). */
    function hr_loanSchedule($principal, $months, $annualRateBp = 0, $method = 'flat')
    {
        $principal = (int) $principal;
        $months = max(1, (int) $months);
        if ($method === 'reducing' && $annualRateBp > 0) {
            // reducing balance, computed in exact integer steps
            $rows = [];
            $bal = $principal;
            $monthlyBp = $annualRateBp / 12;
            $r = $monthlyBp / 10000;
            $inst = (int) round($principal * $r / (1 - pow(1 + $r, -$months)));
            for ($i = 1; $i <= $months; $i++) {
                $int = (int) round($bal * $r);
                $prin = $i === $months ? $bal : min($bal, $inst - $int);
                $bal -= $prin;
                $rows[] = ['n' => $i, 'principal' => $prin, 'interest' => $int, 'amount' => $prin + $int, 'balance' => $bal];
            }
            return $rows;
        }
        $interestTotal = hr_ratio(hr_pctOf($principal, (int) $annualRateBp), $months, 12);
        $total = $principal + $interestTotal;
        $base = intdiv($total, $months);
        $rows = [];
        $paid = 0;
        $prinPaid = 0;
        for ($i = 1; $i <= $months; $i++) {
            $amt = $i === $months ? $total - $paid : $base;
            $prin = $i === $months ? $principal - $prinPaid : hr_ratio($amt, $principal, max(1, $total));
            $paid += $amt;
            $prinPaid += $prin;
            $rows[] = ['n' => $i, 'principal' => $prin, 'interest' => $amt - $prin, 'amount' => $amt, 'balance' => $total - $paid];
        }
        return $rows;
    }
}
