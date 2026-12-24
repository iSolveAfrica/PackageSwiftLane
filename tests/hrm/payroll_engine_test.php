<?php
/**
 * Ghana payroll engine — worked examples (no database).
 *
 *   php tests/hrm/payroll_engine_test.php
 *
 * Every expected figure below was worked by hand from the band tables and
 * rates in the fixture (the same values the migration seeds). Amounts are in
 * pesewas: 91075 = GHS 910.75.
 */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }

require_once dirname(__DIR__, 2) . '/helpers/payroll_engine.php';

$pass = 0;
$fail = 0;
function eq($label, $expected, $actual)
{
    global $pass, $fail;
    if ($expected === $actual) {
        $pass++;
        return;
    }
    $fail++;
    fwrite(STDERR, "FAIL {$label}: expected " . var_export($expected, true) . ', got ' . var_export($actual, true) . "\n");
}
function has($label, $flag, array $r, $want = true)
{
    eq($label . ' flag ' . $flag, $want, in_array($flag, $r['flags'], true));
}

// ---- fixture: band rows as stored in cdb_hr_tax_bands ----------------------
$bandRows = [];
$old = [[49000, 0], [11000, 500], [13000, 1000], [316667, 1750], [1600000, 2500], [3052000, 3000], [null, 3500]];
$new = [[58800, 0], [8000, 500], [10000, 1000], [290000, 1750], [1600000, 2500], [3033200, 3000], [null, 3500]];
foreach ($old as $i => $b) {
    $bandRows[] = ['effective_from' => '2026-01-01', 'effective_to' => '2026-08-31', 'seq' => $i + 1, 'band_width' => $b[0], 'rate_bp' => $b[1]];
}
foreach ($new as $i => $b) {
    $bandRows[] = ['effective_from' => '2026-09-01', 'effective_to' => null, 'seq' => $i + 1, 'band_width' => $b[0], 'rate_bp' => $b[1]];
}
$rates = function ($date, array $over = []) use ($bandRows) {
    return array_merge([
        'bands' => hr_bandsFor($bandRows, $date),
        'ssnit_employee_bp' => 550, 'ssnit_employer_bp' => 1300, 'ssnit_tier1_bp' => 1350,
        'ssnit_max_insurable' => 6900000, 'ssnit_min_insurable' => 58778,
        'tier3_relief_cap_bp' => 1650, 'nonresident_bp' => 2500,
        'overtime_threshold_bp' => 5000, 'overtime_low_bp' => 500, 'overtime_high_bp' => 1000, 'overtime_junior_annual_cap' => 1800000,
        'bonus_threshold_bp' => 1500, 'bonus_bp' => 500,
    ], $over);
};
$sep = $rates('2026-09-30');

// ---- money helpers -----------------------------------------------------------
eq('toPesewas 1,234.56', 123456, hr_toPesewas('1,234.56'));
eq('toPesewas 0.005 rounds up', 1, hr_toPesewas('0.005'));
eq('toPesewas int', 500, hr_toPesewas(5));
eq('fromPesewas', '-12.05', hr_fromPesewas(-1205));
eq('pct 17.5 -> bp', 1750, hr_pctToBp('17.5'));
eq('pctOf half-up', 3233, hr_pctOf(58778, 550));   // 32.3279 -> 32.33

// ---- band selection across the 31 Aug / 1 Sep 2026 change -------------------
eq('bands 31 Aug first width', 49000, hr_bandsFor($bandRows, '2026-08-31')[0][0]);
eq('bands 1 Sep first width', 58800, hr_bandsFor($bandRows, '2026-09-01')[0][0]);
eq('bands before any table', [], hr_bandsFor($bandRows, '2025-12-31'));
eq('PAYE on 5,000 (old table, Aug)', 84850, hr_bandTax(500000, hr_bandsFor($bandRows, '2026-08-15'))['tax']);
eq('PAYE on 5,000 (new table, Sep)', 85450, hr_bandTax(500000, hr_bandsFor($bandRows, '2026-09-15'))['tax']);

// Backdated: an August payslip recalculated after the September change keeps the August table.
$aug = hr_calculate(['basic' => 600000], $rates('2026-08-31'));
$sepSame = hr_calculate(['basic' => 600000], $rates('2026-09-01'));
eq('Aug 6,000 chargeable', 567000, $aug['chargeable']);
// old: 5.5+13+554.17 = 572.67 on 3,896.67; (5,670-3,896.67)=1,773.33 x25% = 443.33 -> 1,016.00
eq('Aug 6,000 PAYE', 101600, $aug['paye']);
// new: 4+10+507.5 = 521.5 on 3,668; 2,002 x25% = 500.50 -> 1,022.00
eq('Sep 6,000 PAYE', 102200, $sepSame['paye']);

// ---- effective-dated statutory rate rows -----------------------------------
$rateRows = [
    ['rate_key' => 'ssnit_max', 'value' => '61000', 'effective_from' => '2025-01-01', 'effective_to' => '2025-12-31'],
    ['rate_key' => 'ssnit_max', 'value' => '69000', 'effective_from' => '2026-01-01', 'effective_to' => null],
    ['rate_key' => 'nonres', 'value' => '25', 'effective_from' => '2020-01-01', 'effective_to' => null],
];
$p = hr_pickEffective($rateRows, '2026-03-01');
eq('rate rows picked', 2, count($p));
eq('ssnit max 2026', '69000', array_values(array_filter($p, function ($x) { return $x['rate_key'] === 'ssnit_max'; }))[0]['value']);
$p = hr_pickEffective($rateRows, '2025-06-01');
eq('ssnit max 2025', '61000', array_values(array_filter($p, function ($x) { return $x['rate_key'] === 'ssnit_max'; }))[0]['value']);

// ---- 1. below the tax-free threshold + minimum contribution -----------------
$r = hr_calculate(['basic' => 50000], $sep);
eq('low: SSNIT base held at minimum', 58778, $r['ssnit_base']);
eq('low: employee SSNIT', 3233, $r['ssnit_employee']);
eq('low: Tier 1 = GHS 79.35 minimum', 7935, $r['tier1']);
eq('low: employer', 7641, $r['ssnit_employer']);
eq('low: Tier 2 = rest of 18.5%', 3233 + 7641 - 7935, $r['tier2']);
eq('low: PAYE nil', 0, $r['paye']);
eq('low: net', 46767, $r['net']);
has('low', 'ssnit_minimum', $r);

// ---- 2. mid-band earner -----------------------------------------------------
$r = hr_calculate(['basic' => 500000, 'earnings' => [['TRANSPORT', 'Transport', 50000, 10000, false, 'allowance']]], $sep);
eq('mid: gross', 550000, $r['gross']);
eq('mid: SSNIT on basic only', 27500, $r['ssnit_employee']);
eq('mid: chargeable', 522500, $r['chargeable']);
eq('mid: PAYE', 91075, $r['paye']);
eq('mid: net', 431425, $r['net']);
eq('mid: employer cost', 550000 + 65000, $r['employer_cost']);

// ---- 3. top band + above the SSNIT maximum insurable earnings ---------------
$r = hr_calculate(['basic' => 8000000], $sep);
eq('top: SSNIT base capped at 69,000', 6900000, $r['ssnit_base']);
eq('top: employee SSNIT', 379500, $r['ssnit_employee']);
eq('top: Tier 1 = GHS 9,315 maximum', 931500, $r['tier1']);
eq('top: Tier 2', 345000, $r['tier2']);
eq('top: PAYE', 2279285, $r['paye']);
eq('top: net', 5341215, $r['net']);
has('top', 'ssnit_capped', $r);

// ---- 4. overtime tax for qualifying junior staff ----------------------------
$r = hr_calculate(['basic' => 150000, 'junior' => true, 'earnings' => [['OT', 'Overtime', 100000, 10000, false, 'overtime']]], $sep);
eq('ot: overtime tax 5% to half basic, 10% above', 6250, $r['overtime_tax']);
eq('ot: overtime outside chargeable', 141750, $r['chargeable']);
eq('ot: PAYE', 12766, $r['paye']);
eq('ot: net', 222734, $r['net']);
// Senior (not junior): overtime is ordinary taxable pay.
$r2 = hr_calculate(['basic' => 150000, 'junior' => false, 'earnings' => [['OT', 'Overtime', 100000, 10000, false, 'overtime']]], $sep);
eq('ot senior: no overtime tax', 0, $r2['overtime_tax']);
eq('ot senior: overtime in chargeable', 241750, $r2['chargeable']);
// Junior above the annual income cap does not qualify.
$r3 = hr_calculate(['basic' => 200000, 'junior' => true, 'earnings' => [['OT', 'Overtime', 50000, 10000, false, 'overtime']]], $sep);
eq('ot over cap: ordinary tax', 0, $r3['overtime_tax']);

// ---- 5. bonus above 15% of annual basic --------------------------------------
$r = hr_calculate(['basic' => 400000, 'annual_basic' => 4800000, 'earnings' => [['BONUS', 'Bonus', 1000000, 10000, false, 'bonus']]], $sep);
eq('bonus: 5% on the first 7,200', 36000, $r['bonus_tax']);
eq('bonus: excess 2,800 chargeable', 658000, $r['chargeable']);
eq('bonus: PAYE', 124950, $r['paye']);
eq('bonus: net', 1217050, $r['net']);
// Bonus already paid this year uses up the threshold.
$r = hr_calculate(['basic' => 400000, 'annual_basic' => 4800000, 'bonus_ytd' => 720000, 'earnings' => [['BONUS', 'Bonus', 100000, 10000, false, 'bonus']]], $sep);
eq('bonus ytd: no 5% room left', 0, $r['bonus_tax']);
eq('bonus ytd: all chargeable', 478000, $r['chargeable']);

// ---- 6. non-resident --------------------------------------------------------
$r = hr_calculate(['basic' => 1000000, 'resident' => false, 'reliefs_monthly' => 10000], $sep);
eq('nonres: flat 25%, no reliefs', 236250, $r['paye']);
eq('nonres: net', 708750, $r['net']);
has('nonres', 'non_resident', $r);

// ---- 7. joiner mid-month and unpaid leave proration --------------------------
$r = hr_calculate(['basic' => 300000, 'prorate_num' => 11, 'prorate_den' => 22], $sep);
eq('joiner: basic prorated 11/22', 150000, $r['basic']);
has('joiner', 'prorated', $r);
$r = hr_calculate(['basic' => 440000, 'prorate_num' => 20, 'prorate_den' => 22], $sep);
eq('unpaid leave: 2 of 22 days unpaid', 400000, $r['basic']);
eq('unpaid leave: SSNIT on prorated basic', 22000, $r['ssnit_employee']);

// ---- 8. hourly staff (branch / US office rate) ------------------------------
$r = hr_calculate(['pay_type' => 'hourly', 'hours' => 16000, 'hourly_rate' => 2500, 'overtime_hours' => 1000, 'overtime_multiplier_bp' => 15000], $sep);
eq('hourly: 160 h x 25.00', 400000, $r['basic']);
eq('hourly: 10 OT h x 37.50', 37500, $r['overtime']);
eq('hourly: gross', 437500, $r['gross']);
// Two branches in one month: Accra at GHS 25/h, US office at a USD rate already converted (GHS 200/h).
$r = hr_calculate(['pay_type' => 'hourly', 'hour_lines' => [['Accra HQ', 10000, 2500, 500, 15000], ['US office', 2000, 20000, 0, 15000]]], $sep);
eq('multi-branch: basic 100h x 25 + 20h x 200', 250000 + 400000, $r['basic']);
eq('multi-branch: OT 5h x 37.50', 18750, $r['overtime']);
eq('multi-branch: gross', 668750, $r['gross']);
eq('multi-branch: earnings lines add up to gross', 668750, array_sum(array_map(function ($l) { return $l['amount']; }, array_filter($r['lines'], function ($l) { return $l['type'] === 'earning'; }))));
$r = hr_calculate(['pay_type' => 'daily', 'days' => 20, 'daily_rate' => 3000, 'casual' => true], $rates('2026-09-30', ['casual_mode' => 'flat', 'casual_bp' => 500]));
eq('casual daily: 20 x 30.00', 60000, $r['gross']);
eq('casual flat 5%', 3000, $r['paye']);

// ---- 9. Tier 3 relief cap ----------------------------------------------------
$r = hr_calculate(['basic' => 500000, 'tier3_employee_bp' => 500, 'tier3_employer_bp' => 500], $sep);
eq('tier3: employee 5%', 25000, $r['tier3_employee']);
eq('tier3: allowable', 25000, $r['tier3_allowable']);
eq('tier3: chargeable', 500000 - 27500 - 25000, $r['chargeable']);
$r = hr_calculate(['basic' => 500000, 'tier3_employee_bp' => 2000], $sep);
eq('tier3: relief held at 16.5%', 82500, $r['tier3_allowable']);

// ---- 10. deductions priority, cap and net floor ------------------------------
$r = hr_calculate(['basic' => 100000, 'deductions' => [['WELFARE', 'Welfare', 5000, 50], ['LOAN', 'Loan', 90000, 10]]],
    $rates('2026-09-30', ['net_floor' => 20000]));
eq('ded: loan first, limited by floor', 20000, $r['net']);
has('ded', 'deduction_shortfall', $r);
eq('ded: welfare not taken', 0, $r['shortfall'][1]['taken']);
$r = hr_calculate(['basic' => 100000, 'deductions' => [['LOAN', 'Loan', 90000, 10]]], $rates('2026-09-30', ['deduction_cap_bp' => 3000]));
eq('ded: cap 30% of gross', 30000, $r['other_deductions']);

// ---- 11. safeguards -----------------------------------------------------------
$r = hr_calculate(['basic' => 50000, 'has_payment_details' => false], $rates('2026-09-30', ['min_wage_monthly' => 54000]));
has('safe', 'below_minimum_wage', $r);
has('safe', 'missing_payment_details', $r);
$r = hr_calculate(['basic' => 10000, 'deductions' => []], $rates('2026-09-30', ['net_floor' => 20000]));
has('safe', 'below_net_floor', $r);

// ---- reliefs and calendar -----------------------------------------------------
$cfg = ['marriage' => 120000, 'child_education' => 60000, 'child_max' => 3, 'aged_dependant' => 100000, 'aged_max' => 2, 'old_age' => 150000, 'disability_bp' => 2500];
eq('reliefs: married, 4 children (3 count), 1 aged', 120000 + 180000 + 100000, hr_annualReliefs($cfg, ['married' => true, 'children' => 4, 'aged_dependants' => 1]));
eq('reliefs: disability 25%', 150000 + 250000, hr_annualReliefs($cfg, ['age' => 61, 'disabled' => true, 'annual_assessable' => 1000000]));
eq('working days Sep 2026', 22, hr_workingDays('2026-09-01', '2026-09-30'));
eq('working days with holiday', 21, hr_workingDays('2026-09-01', '2026-09-30', ['2026-09-21']));

// ---- final settlement on exit ----------------------------------------------------
$st = hr_settlement(['basic' => 440000, 'days_month' => 22, 'leave_days' => '7.5', 'leave_pay' => true, 'service_days' => 730, 'gratuity_days_per_year' => 10,
    'exit_type' => 'resignation', 'loan_balance' => 50000, 'recover_loans' => true]);
eq('settlement: daily rate 4,400/22', 20000, $st['daily_rate']);
eq('settlement: leave pay 7.5 days', 150000, $st['lines'][0][3]);
eq('settlement: gratuity 10 days x 2 years', 400000, $st['lines'][1][3]);
eq('settlement: loan recovered', 50000, $st['deductions']);
eq('settlement: no redundancy for a resignation', 2, count(array_filter($st['lines'], function ($l) { return $l[2] === 'earning'; })));
$st = hr_settlement(['basic' => 520000, 'service_days' => 1095, 'redundancy_weeks_per_year' => 2, 'exit_type' => 'redundancy']);
eq('settlement: redundancy 2 weeks x 3 years', 720000, $st['earnings']);

// ---- loans --------------------------------------------------------------------
$s = hr_loanSchedule(100000, 3, 0);
eq('loan 3 instalments', 3, count($s));
eq('loan sums to principal', 100000, array_sum(array_column($s, 'amount')));
eq('loan last balance 0', 0, end($s)['balance']);
$s = hr_loanSchedule(120000, 12, 1200);
eq('loan flat 12% over 12 months', 134400, array_sum(array_column($s, 'amount')));
eq('loan principal repaid', 120000, array_sum(array_column($s, 'principal')));

echo "payroll engine: {$pass} passed, {$fail} failed\n";
exit($fail ? 1 : 0);
