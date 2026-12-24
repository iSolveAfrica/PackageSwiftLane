<?php
/**
 * HR & Payroll — end-to-end run on a DISPOSABLE database.
 *
 *   HRM_TEST_DB=swl_test php tests/hrm/hrm_db_test.php
 *
 * The database must hold database/fresh_install_schema.sql, migrations/*.sql
 * and at least a few staff accounts (the test creates its own if missing).
 * It writes HR rows, runs payroll and checks: backfill without data loss,
 * second-person approvals, bulk salary, branch hourly rates (incl. a USD
 * office), leave, loans, a full run (compute -> variance -> approve -> lock ->
 * payment files -> PAYE / SSNIT returns -> GL), reversal and retro arrears,
 * and that users without the permissions are refused.
 *
 * Env: HRM_TEST_HOST (127.0.0.1), HRM_TEST_USER (root), HRM_TEST_PASS ('').
 */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }

$root = dirname(__DIR__, 2);
$dbName = getenv('HRM_TEST_DB') ?: '';
if ($dbName === '' || !preg_match('/test|audit/i', $dbName)) {
    fwrite(STDERR, "Set HRM_TEST_DB to a disposable database whose name contains 'test'.\n");
    exit(2);
}
define('CDP_DB_HOST', getenv('HRM_TEST_HOST') ?: '127.0.0.1');
define('CDP_DB_NAME', $dbName);
define('CDP_DB_USER', getenv('HRM_TEST_USER') ?: 'root');
define('CDP_DB_PASS', getenv('HRM_TEST_PASS') ?: '');
define('CDP_ROOT', $root);
define('CDP_FINANCE_ENABLED', true);
define('CDP_HRM_KEY', 'test-key-only');
date_default_timezone_set('UTC');
require_once $root . '/lib/Conexion.php';

/** Session user double with an explicit permission list. */
class User
{
    public $logged_in = true;
    public $userlevel;
    public $uid;
    public $username = 'test';
    public $perms;
    public function __construct($level, $uid, array $perms = ['*']) { $this->userlevel = $level; $this->uid = $uid; $this->perms = $perms; }
    public function cdp_hasPermission(...$p)
    {
        $p = (count($p) === 1 && is_array($p[0])) ? $p[0] : $p;
        return in_array('*', $this->perms, true) || (bool) array_intersect($p, $this->perms);
    }
    public function cdp_getUserPermissions() { return $this->perms; }
}

$fails = 0;
$passes = 0;
function check($cond, $label)
{
    global $fails, $passes;
    if ($cond) {
        $passes++;
        echo "  ok   $label\n";
    } else {
        $fails++;
        echo "  FAIL $label\n";
    }
}
function q($sql, $b = []) { return cdp_opsQ($sql, $b); }
function v($sql, $b = []) { return cdp_opsVal($sql, $b); }

require_once $root . '/helpers/hr_people.php';
$_SESSION = [];

$ids = array_map(function ($r) { return (int) $r->id; }, cdp_opsQ("SELECT id FROM cdb_users WHERE userlevel IN (2,4,9) ORDER BY id"));
if (count($ids) < 4) {
    fwrite(STDERR, "Need at least 4 staff accounts (roles 2, 4 or 9) in the test database.\n");
    exit(2);
}
[$hrA, $hrB, $empX, $empY] = $ids;
$empZ = $ids[4] ?? $empY;
$user = new User(9, $hrA);

echo "Schema and backfill\n";
// Start clean: drop the module's tables with the shipped rollback, then let hr_ready() apply the migration again.
$rb = preg_replace('/^\s*--.*$/m', '', file_get_contents($root . '/database/rollback_2026_11_30_hrm_payroll.sql'));
check(cdp_opsDdl(array_values(array_filter(array_map('trim', preg_split('/;\s*\n/', $rb))))), 'rollback runs cleanly');
cdp_opsX("DELETE FROM cdb_staff_shifts WHERE shift_date BETWEEN '2026-11-01' AND '2026-12-31'");
cdp_opsX("DELETE FROM cdb_activity_log WHERE module = 'hrm'");
check(hr_ready(), 'migration applied');
$usersBefore = (int) v("SELECT COUNT(*) FROM cdb_users");
$staffBefore = (int) v("SELECT COUNT(*) FROM cdb_users WHERE userlevel IN (" . implode(',', hr_staffRoleIds()) . ")");
$b = hr_backfill();
check((int) v("SELECT COUNT(*) FROM cdb_hr_employees") >= $staffBefore, "every staff account is in HR ({$b['added']} added)");
check((int) v("SELECT COUNT(*) FROM cdb_users") === $usersBefore, 'no user rows created or removed');
check(hr_backfill()['added'] === 0, 'backfill is idempotent');
check((int) v("SELECT COUNT(*) FROM cdb_hr_employees e JOIN cdb_users u ON u.id = e.user_id WHERE u.userlevel = 1") === 0, 'customers are not employees');

echo "Branches (Accra + US office)\n";
cdp_staffEnsureTables();
cdp_opsX("INSERT IGNORE INTO cdb_staff_countries (name, iso2, currency, timezone, created_at) VALUES ('Ghana','GH','GHS','Africa/Accra',NOW()), ('United States','US','USD','America/New_York',NOW())");
$gh = (int) v("SELECT id FROM cdb_staff_countries WHERE iso2 = 'GH'");
$us = (int) v("SELECT id FROM cdb_staff_countries WHERE iso2 = 'US'");
cdp_opsX("INSERT IGNORE INTO cdb_staff_branches (code, name, type, country_id, city, created_at, updated_at) VALUES ('ACC-HQ','Accra HQ','office',:g,'Accra',NOW(),NOW()), ('US-NJ','US Office','office',:u,'Newark',NOW(),NOW())",
    [':g' => $gh, ':u' => $us]);
$acc = (int) v("SELECT id FROM cdb_staff_branches WHERE code = 'ACC-HQ'");
$usb = (int) v("SELECT id FROM cdb_staff_branches WHERE code = 'US-NJ'");
check($acc > 0 && $usb > 0, 'branches exist (reused from Staff & Branches)');

echo "Employee profile, encryption, masking\n";
$r = hr_employeeSave($empX, ['job_title' => 'Warehouse Officer', 'branch_id' => $acc, 'contract_type' => 'permanent', 'gender' => 'female', 'marital_status' => 'married', 'children' => 2,
    'ghana_card' => 'GHA-123456789-0', 'ssnit_no' => 'C123456789012', 'hire_date' => '2024-02-01', 'is_junior' => 1, 'line_manager_id' => $hrB]);
check($r['ok'], 'profile saved');
$raw = cdp_opsOne("SELECT ghana_card_enc, ghana_card_last4 FROM cdb_hr_employees WHERE user_id = :u", [':u' => $empX]);
check(strpos((string) $raw->ghana_card_enc, '123456789') === false && $raw->ghana_card_last4 === '89-0', 'Ghana Card encrypted at rest, last 4 kept');
check(hr_decrypt($raw->ghana_card_enc) === 'GHA-123456789-0', 'decrypts with the key');
check(strpos(hr_employee($empX, false)['ghana_card'], '••••') === 0, 'masked by default');
check(hr_employee($empX, true)['ghana_card'] === 'GHA-123456789-0', 'revealed with salary_view_sensitive');
$user = new User(4, $empY, ['hr_view']);
check(strpos(hr_employee($empX, true)['ghana_card'], '••••') === 0, 'not revealed without salary_view_sensitive');
check(hr_employee($empX, false)['basic_salary'] === null, 'salary hidden from hr_view-only users');
$user = new User(9, $hrA);
check(!hr_employeeSave($empX, ['line_manager_id' => $empX])['ok'], 'cannot be own line manager');
check(!hr_employeeSave($empX, ['ghana_card' => '12345'])['ok'], 'Ghana Card format validated');

echo "Salary changes need a second person\n";
cdp_opsSettingSet('hrm', 'salary_two_person', '1');
$r = hr_proposeSalary($empX, ['basic_salary' => '5000.00'], '2026-01-01', 'Annual review');
check(!empty($r['pending']), 'change is pending');
check((int) v("SELECT basic_salary FROM cdb_hr_employees WHERE user_id = :u", [':u' => $empX]) === 0, 'not applied before approval');
check(!hr_decideChange($r['id'], true)['ok'], 'proposer cannot approve own change');
$user = new User(2, $hrB);
check(hr_decideChange($r['id'], true)['ok'], 'second person approves');
check((int) v("SELECT basic_salary FROM cdb_hr_employees WHERE user_id = :u", [':u' => $empX]) === 500000, 'basic now GHS 5,000.00');
check((int) v("SELECT COUNT(*) FROM cdb_hr_history WHERE user_id = :u AND kind = 'salary'", [':u' => $empX]) === 1, 'salary history recorded');
check((int) v("SELECT COUNT(*) FROM cdb_activity_log WHERE module = 'hrm'") > 0, 'audit trail written');

echo "Bulk salary\n";
$user = new User(9, $hrA);
hr_employeeSave($empY, ['branch_id' => $acc, 'job_title' => 'Clerk']);
cdp_opsX("UPDATE cdb_hr_employees SET basic_salary = 300000 WHERE user_id = :u", [':u' => $empY]);
$p = hr_bulkSalary(['branch_id' => $acc], 'pct', '10', 'basic_salary', '2026-11-01', 'Cost of living', true);
check($p['ok'] && $p['count'] >= 2, 'preview lists the branch staff');
$rowY = array_values(array_filter($p['rows'], function ($x) use ($empY) { return $x['user_id'] === $empY; }))[0];
check($rowY['new'] === '3300.00', 'preview: 3,000 + 10% = 3,300');
check((int) v("SELECT basic_salary FROM cdb_hr_employees WHERE user_id = :u", [':u' => $empY]) === 300000, 'preview saves nothing');
$c = hr_bulkSalary(['branch_id' => $acc], 'pct', '10', 'basic_salary', '2026-11-01', 'Cost of living', false);
check($c['pending'] && $c['count'] >= 2, "bulk change sent for approval ({$c['batch']})");
$user = new User(2, $hrB);
$d = hr_decideBatch($c['batch'], true);
check($d['count'] >= 2, 'batch approved by second person');
check((int) v("SELECT basic_salary FROM cdb_hr_employees WHERE user_id = :u", [':u' => $empY]) === 330000, 'bulk applied');
$user = new User(9, $hrA);

echo "Payment details (approval)\n";
check(!hr_proposePayment($empX, ['pay_method' => 'momo', 'momo_provider' => 'mtn', 'momo_no' => '12'])['ok'], 'bad wallet refused');
cdp_opsSettingSet('hrm', 'payment_two_person', '1');
hr_proposePayment($empX, ['pay_method' => 'bank', 'bank_name' => 'GCB Bank', 'bank_sort_code' => '040101', 'account_no' => '1234567890123']);
$pending = cdp_opsOne("SELECT * FROM cdb_hr_change_requests WHERE user_id = :u AND kind = 'payment' AND status = 'pending'", [':u' => $empX]);
check($pending && strpos($pending->payload, '1234567890123') === false, 'pending bank change stored encrypted');
$user = new User(2, $hrB);
hr_decideChange($pending->id, true);
check(hr_decrypt(v("SELECT account_no_enc FROM cdb_hr_employees WHERE user_id = :u", [':u' => $empX])) === '1234567890123', 'bank details applied after approval');
$user = new User(9, $hrA);
cdp_opsSettingSet('hrm', 'payment_two_person', '0');
hr_proposePayment($empY, ['pay_method' => 'momo', 'momo_provider' => 'mtn', 'momo_no' => '0244123456']);

echo "Branch hourly rates (US office in USD)\n";
hr_employeeSave($empZ, ['pay_type' => 'hourly', 'branch_id' => $usb, 'job_title' => 'Packer']);
check(hr_saveBranchRate(['branch_id' => $acc, 'user_id' => 0, 'hourly_rate' => '25.00', 'currency' => 'GHS', 'effective_from' => '2026-01-01'])['ok'], 'Accra rate for all staff');
check(hr_saveBranchRate(['branch_id' => $usb, 'user_id' => $empZ, 'hourly_rate' => '18.00', 'currency' => 'USD', 'effective_from' => '2026-01-01'])['ok'], 'US office personal rate in USD');
$rt = hr_rateFor($empZ, $usb, '2026-11-15');
check($rt[0] === 1800 && $rt[1] === 'USD' && $rt[3] === 'branch_personal', 'rate lookup prefers the personal branch rate');
check(hr_rateFor($empZ, $acc, '2026-11-15')[0] === 2500, 'falls back to the branch-wide rate');
check((int) v("SELECT COUNT(*) FROM cdb_staff_branch_access WHERE user_id = :u AND branch_id = :b", [':u' => $empZ, ':b' => $usb]) === 1, 'rate assignment grants branch access');
hr_saveTimesheet(['user_id' => $empZ, 'branch_id' => $usb, 'work_date' => '2026-11-03', 'hours' => '8', 'overtime_hours' => '2']);
hr_saveTimesheet(['user_id' => $empZ, 'branch_id' => $acc, 'work_date' => '2026-11-04', 'hours' => '6']);
// a clocked shift flows in automatically
cdp_opsX("INSERT INTO cdb_staff_shifts (user_id, branch_id, shift_date, start_time, end_time, status, check_in_at, check_out_at, created_at) VALUES (:u, :b, '2026-11-05', '08:00', '17:00', 'completed', '2026-11-05 08:00:00', '2026-11-05 17:30:00', NOW())",
    [':u' => $empZ, ':b' => $usb]);
hr_syncShifts('2026-11-01', '2026-11-30');
$h = hr_hoursFor($empZ, '2026-11-01', '2026-11-30');
check(($h[$usb][0] ?? 0) === 1600 && ($h[$usb][1] ?? 0) === 350, 'US hours 8 + 8 (shift) with 2 + 1.5 overtime');
check(($h[$acc][0] ?? 0) === 600, 'Accra hours 6');

echo "Leave\n";
$annual = (int) v("SELECT id FROM cdb_hr_leave_types WHERE code = 'ANNUAL'");
$unpaid = (int) v("SELECT id FROM cdb_hr_leave_types WHERE code = 'UNPAID'");
$mat = (int) v("SELECT id FROM cdb_hr_leave_types WHERE code = 'MATERNITY'");
cdp_opsSettingSet('hrm', 'leave_allow_negative', '1');
$l = hr_leaveApply($empX, ['leave_type_id' => $unpaid, 'start_date' => '2026-11-16', 'end_date' => '2026-11-17', 'reason' => 'Personal']);
check($l['ok'] && $l['days'] == 2, 'unpaid leave 2 working days');
check(!hr_leaveApply($empX, ['leave_type_id' => $annual, 'start_date' => '2026-11-17', 'end_date' => '2026-11-18'])['ok'], 'overlap refused');
check(hr_leaveDays('2026-12-24', '2026-12-28') === 2, 'Christmas and Boxing Day excluded');
$user = new User(4, $empY, []);
check(!hr_leaveDecide($l['id'], true)['ok'], 'a colleague who is not the manager cannot approve');
$user = new User(2, $hrB, []);
$x = hr_leaveDecide($l['id'], true);
check($x['status'] === 'pending_hr', 'line manager approves -> HR');
$user = new User(9, $hrA);
check(hr_leaveDecide($l['id'], true)['status'] === 'approved', 'HR approves');
check(hr_unpaidDays($empX, '2026-11-01', '2026-11-30') === 2, 'unpaid days feed payroll');
$bal = array_values(array_filter(hr_leaveBalances($empX, 2026), function ($b) use ($mat) { return $b['type_id'] === $mat; }))[0];
check($bal['eligible'] === true, 'maternity eligible for a female employee');
cdp_opsX("UPDATE cdb_hr_employees SET gender = 'male' WHERE user_id = :u", [':u' => $empY]);
check(!hr_leaveApply($empY, ['leave_type_id' => $mat, 'start_date' => '2026-12-01', 'end_date' => '2026-12-10'])['ok'], 'maternity not available to a male employee');

echo "Loans\n";
$ln = hr_loanApply($empY, ['kind' => 'loan', 'principal' => '1200', 'months' => 6, 'start_period' => '2026-11']);
check($ln['ok'] && count($ln['schedule']) === 6, 'loan with 6 instalments');
check(!hr_loanApply($empY, ['kind' => 'loan', 'principal' => '99999', 'months' => 6])['ok'], 'loan above the multiple of basic refused');
$user = new User(4, $empY, ['loan_approve']);
check(!hr_loanDecide($ln['id'], 'approve')['ok'], 'borrower cannot approve own loan');
$user = new User(2, $hrB);
hr_loanDecide($ln['id'], 'approve');
hr_loanDecide($ln['id'], 'disburse');
check(v("SELECT status FROM cdb_hr_loans WHERE id = :i", [':i' => $ln['id']]) === 'active', 'loan active');

echo "Payroll run: November 2026\n";
$user = new User(9, $hrA);
cdp_opsX("UPDATE cdb_hr_payroll_runs SET status = 'reversed' WHERE period = '2026-11'");
cdp_opsSettingSet('hrm', 'block_on_flags', '0');
$run = hr_runCreate(['period' => '2026-11', 'pay_group_id' => 0, 'fx_usd' => '15.00']);
check($run['ok'], $run['message'] ?? ($run['error'] ?? 'run'));
$rid = $run['id'];
$bonus = (int) v("SELECT id FROM cdb_hr_pay_elements WHERE code = 'BONUS'");
check(hr_runInputSave($rid, ['user_id' => $empY, 'element_id' => $bonus, 'amount' => '1000'])['ok'], 'one-off bonus entered');
$sx = cdp_opsOne("SELECT * FROM cdb_hr_payslips WHERE run_id = :r AND user_id = :u", [':r' => $rid, ':u' => $empX]);
// 21 working days in Nov 2026, 2 unpaid; basic is 5,500 after the bulk +10% from 1 Nov -> 19/21 x 5,500
check((int) $sx->basic === 497619, 'unpaid leave prorates basic (19/21 x 5,500 = 4,976.19)');
check(strpos((string) $sx->flags, 'prorated') !== false, 'prorated flag');
$sz = cdp_opsOne("SELECT * FROM cdb_hr_payslips WHERE run_id = :r AND user_id = :u", [':r' => $rid, ':u' => $empZ]);
// US: 16 h x (18 x 15.00 = 270) = 4,320 ; Accra: 6 h x 25 = 150 ; OT 3.5 h x 270 x 1.5 = 1,417.50
check((int) $sz->basic === 432000 + 15000, 'hourly pay: US 16 h at USD 18 (GHS 270) + Accra 6 h at GHS 25');
check((int) $sz->overtime === 141750, 'US overtime at 1.5x');
$sy = cdp_opsOne("SELECT * FROM cdb_hr_payslips WHERE run_id = :r AND user_id = :u", [':r' => $rid, ':u' => $empY]);
check((int) $sy->bonus === 100000 && (int) $sy->other_deductions === 20000, 'bonus paid and loan instalment deducted');
check((int) $sy->net === (int) $sy->gross - (int) $sy->ssnit_employee - (int) $sy->tier3_employee - (int) $sy->paye - (int) $sy->overtime_tax - (int) $sy->bonus_tax - (int) $sy->other_deductions, 'net = gross - deductions');
$var = hr_variance($rid);
check(count($var) >= 3, 'variance report built');
check(!hr_runDecide($rid, true)['ok'], 'preparer cannot approve own run');
$user = new User(2, $hrB);
check(!hr_runDecide($rid, false, '')['ok'], 'rejection needs a reason');
check(hr_runDecide($rid, true)['ok'], 'different person approves');
check(hr_runLock($rid)['ok'], 'run locked');
check(!hr_runCompute($rid)['ok'], 'locked run cannot be recomputed');
check((int) v("SELECT balance FROM cdb_hr_loans WHERE id = :i", [':i' => $ln['id']]) === 100000, 'loan balance reduced on lock');

echo "Outputs\n";
$bank = hr_report('bank', ['run_id' => $rid]);
check(count($bank[1]['Bank']['rows']) >= 1 && in_array('1234567890123', $bank[1]['Bank']['rows'][0], true), 'bank file has the decrypted account');
$momo = hr_report('momo', ['run_id' => $rid]);
check(count($momo[1]['MoMo']['rows']) === 1 && $momo[1]['MoMo']['rows'][0][1] === '0244123456', 'MoMo payout file');
$paye = hr_report('paye', ['run_id' => $rid]);
check(count($paye[1]['PAYE']['rows']) >= 3, 'GRA PAYE return rows');
$ssnit = hr_report('ssnit', ['run_id' => $rid]);
check(count($ssnit[1]['SSNIT']['rows']) >= 3, 'SSNIT report rows');
$gl = hr_glJournal(hr_run($rid));
check(strpos(end($gl)[2], 'balanced: yes') !== false, 'GL journal balances');
foreach (['register', 'summary', 'deductions', 'variance', 'tier2'] as $k) {
    check(is_array(hr_report($k, ['run_id' => $rid])), "report: $k");
}
foreach (['headcount', 'movement', 'leave_liability', 'contracts', 'demographics'] as $k) {
    check(is_array(hr_report($k, [])), "HR report: $k");
}
$slip = hr_payslip((int) $sx->id);
check(strpos(hr_payslipHtml($slip), 'Net pay') !== false, 'payslip renders');
check(strlen(hr_payslipPdf($slip)) > 1000 || !class_exists('Spipu\Html2Pdf\Html2Pdf'), 'payslip PDF (password-protected) builds');
check(count(hr_p9Rows($empX, 2026)) >= 2, 'P9 annual certificate rows');
$dash = hr_dashboard();
check($dash['kpi']['headcount'] > 0 && !empty($dash['payroll_trend']), 'dashboard figures');

echo "Retro arrears across a backdated increase\n";
$user = new User(9, $hrA);
cdp_opsX("UPDATE cdb_hr_payroll_runs SET status = 'reversed' WHERE period = '2026-12'");
$dec = hr_runCreate(['period' => '2026-12', 'pay_group_id' => 0, 'fx_usd' => '15.00']);
cdp_opsSettingSet('hrm', 'salary_two_person', '0');
hr_proposeSalary($empX, ['basic_salary' => '6000.00'], '2026-11-01', 'Backdated promotion');
$ret = hr_retro($dec['id'], $empX, '2026-11');
check($ret['ok'] && ($ret['amount'] ?? '') === '452.38', 'arrears = 19/21 x 500 = 452.38 for November');
check((int) v("SELECT COUNT(*) FROM cdb_hr_run_inputs WHERE run_id = :r AND code = 'ARREARS'", [':r' => $dec['id']]) === 1, 'arrears line added to the December run');
cdp_opsSettingSet('hrm', 'salary_two_person', '1');
check(hr_runReverse($dec['id'], 'Test clean-up')['ok'], 'run reversed with a reason');


echo "Office sign-in and attendance\n";
$user = new User(9, $hrA);
check(cdp_opsTableExists('cdb_hr_attendance') && cdp_opsTableExists('cdb_hr_exits'), 'part 2 tables applied by hr_ready()');
check(hr_branchGeoSave(['branch_id' => $acc, 'lat' => '5.6037', 'lng' => '-0.1870'])['ok'], 'Accra office location saved');
check(!hr_branchGeoSave(['branch_id' => $acc, 'lat' => '95', 'lng' => '0'])['ok'], 'impossible latitude refused');
hr_branchGeoSave(['branch_id' => $usb, 'lat' => '40.7357', 'lng' => '-74.1724', 'radius_m' => 80]);
$cfgA = hr_accessConfig(true);
$offX = hr_accessOffices($empX, $cfgA);
check(count($offX) === 1 && $offX[0]['branch_id'] === $acc, 'employee X may sign in at Accra');
$offZ = hr_accessOffices($empZ, $cfgA);
check(count($offZ) === 1 && $offZ[0]['branch_id'] === $usb, 'hourly employee Z: US office only');
hr_saveBranchRate(['branch_id' => $acc, 'user_id' => $empZ, 'hourly_rate' => '26.00', 'currency' => 'GHS', 'effective_from' => '2026-12-01']);
check(count(hr_accessOffices($empZ, $cfgA)) === 2, 'a personal rate at Accra lets Z sign in there too');
$dec = hr_geoDecide($offX, 5.6039, -0.1870, 10, $cfgA);
check($dec['ok'] && $dec['branch_id'] === $acc, 'X inside Accra radius');
check(!hr_geoDecide($offX, 5.6100, -0.1870, 10, $cfgA)['ok'], 'X 700 m away refused');
$_SESSION = ['userid' => $empX, 'userlevel' => 4];
$attId = hr_accessOpen(['branch_id' => $acc, 'lat' => 5.6039, 'lng' => -0.187, 'accuracy_m' => 10, 'distance_m' => 22]);
cdp_opsX("UPDATE cdb_hr_attendance SET sign_in_at = DATE_SUB(NOW(), INTERVAL 125 MINUTE), work_date = CURDATE() WHERE id = :id", [':id' => $attId]);
hr_accessEnd('logout');
$att = cdp_opsOne("SELECT * FROM cdb_hr_attendance WHERE id = :id", [':id' => $attId]);
check($att->sign_out_reason === 'logout' && (int) $att->minutes >= 124, 'logout closes the work session (125 min)');
check($att->timesheet_id && (int) v("SELECT hours FROM cdb_hr_timesheets WHERE id = :t", [':t' => $att->timesheet_id]) === 208, 'session became 2.08 timesheet hours');
$_SESSION = ['userid' => $empX, 'userlevel' => 4];
$a2 = hr_accessOpen(['branch_id' => $acc]);
cdp_opsX("UPDATE cdb_hr_attendance SET sign_in_at = DATE_SUB(NOW(), INTERVAL 40 MINUTE), last_seen_at = DATE_SUB(NOW(), INTERVAL 15 MINUTE) WHERE id = :id", [':id' => $a2]);
hr_accessEnd('idle', time() - 900);
check(v("SELECT sign_out_reason FROM cdb_hr_attendance WHERE id = :id", [':id' => $a2]) === 'idle', 'idle logout recorded');
check((int) v("SELECT minutes FROM cdb_hr_attendance WHERE id = :id", [':id' => $a2]) === 25, 'idle session ends at the last activity (25 min)');
check(empty($_SESSION), 'idle logout clears the session');
$_SESSION = ['userid' => $empX, 'userlevel' => 4];
$a3 = hr_accessOpen(['branch_id' => $acc]);
$a4 = hr_accessOpen(['branch_id' => $acc]);
check(v("SELECT sign_out_reason FROM cdb_hr_attendance WHERE id = :id", [':id' => $a3]) === 'next_login', 'a session left open is closed by the next sign-in');
$_SESSION = [];
$user = new User(9, $hrA);
$atv = hr_attendance(['from' => date('Y-m-d', strtotime('-1 day')), 'to' => date('Y-m-d')]);
check(count($atv['rows']) >= 4 && isset($atv['config']['geo']), 'attendance report');

echo "Performance\n";
$cy = hr_cycleCreate(['name' => '2026 review', 'period_start' => '2026-01-01', 'period_end' => '2026-12-31']);
check($cy['ok'], $cy['message'] ?? 'cycle');
$apX = cdp_opsOne("SELECT id FROM cdb_hr_appraisals WHERE cycle_id = :c AND user_id = :u", [':c' => $cy['id'], ':u' => $empX]);
check($apX && (int) v("SELECT reviewer_id FROM cdb_hr_appraisals WHERE id = :i", [':i' => $apX->id]) === $hrB, 'reviewer is the line manager');
$user = new User(4, $empX, []);
check(hr_appraisalSave($apX->id, ['kpis' => [['self' => 4], ['self' => 4], ['self' => 5], ['self' => 4], ['self' => 3]], 'self_comment' => 'Good year'], 'self')['ok'], 'employee saves self-review');
check(!hr_appraisalSave($apX->id, ['kpis' => [['score' => 5]]], 'final')['ok'], 'employee cannot score own review');
$user = new User(2, $hrB, []);
$fin = hr_appraisalSave($apX->id, ['kpis' => [['score' => 4], ['score' => 4], ['score' => 5], ['score' => 4], ['score' => 3]], 'propose_increment' => 1], 'final');
check($fin['ok'] && $fin['score'] == 4.05 && $fin['rating'] === 'Exceeds expectations', 'manager finalises: 4.05, Exceeds expectations');
check((float) v("SELECT increment_pct FROM cdb_hr_appraisals WHERE id = :i", [':i' => $apX->id]) === 7.0, 'increment 7% from the rating');
check((int) v("SELECT COUNT(*) FROM cdb_hr_change_requests WHERE user_id = :u AND status = 'pending' AND kind = 'salary'", [':u' => $empX]) >= 1, 'increment proposed as a salary change (needs approval)');

echo "Training\n";
$user = new User(9, $hrA);
$tr = hr_trainingSave(['title' => 'Forklift safety', 'start_date' => '2026-11-02', 'end_date' => '2026-11-03', 'cost' => '1500', 'bond_months' => 12, 'certificate_months' => 24, 'user_ids' => [$empY, $empZ]]);
check($tr['ok'], 'training planned with two invitees');
hr_trainingMark($tr['id'], $empY, 'passed');
$ta = cdp_opsOne("SELECT * FROM cdb_hr_training_attendees WHERE training_id = :t AND user_id = :u", [':t' => $tr['id'], ':u' => $empY]);
check($ta->certificate_expiry === '2028-11-03' && $ta->bond_end === '2027-11-03', 'pass sets certificate expiry and bond end');
check((int) v("SELECT COUNT(*) FROM cdb_hr_documents WHERE user_id = :u AND doc_type = 'certificate'", [':u' => $empY]) === 1, 'certificate added to the document vault (expiry alerts)');

echo "Cases\n";
$cs = hr_caseSave(['user_id' => $empY, 'kind' => 'discipline', 'title' => 'Repeated lateness', 'severity' => 'low']);
check($cs['ok'], 'case opened');
check(!hr_caseSave(['id' => $cs['id'], 'status' => 'closed'])['ok'], 'cannot close without an outcome');
check(hr_caseSave(['id' => $cs['id'], 'status' => 'closed', 'outcome' => 'Verbal warning given', 'sanction' => 'verbal_warning', 'note' => 'Met on Monday'])['ok'], 'case closed with outcome');
check(count(hr_cases(['status' => 'closed'])[0]->notes) >= 3, 'case trail kept');

echo "Exit and final settlement\n";
cdp_opsX("UPDATE cdb_hr_employees SET hire_date = '2024-12-01' WHERE user_id = :u", [':u' => $empY]);
cdp_opsSettingSet('hrm', 'gratuity_days_per_year', '10');
$ex = hr_exitStart(['user_id' => $empY, 'exit_type' => 'resignation', 'notice_date' => '2026-11-01', 'last_day' => '2026-11-30']);
check($ex['ok'], 'exit started');
check(!hr_exitStart(['user_id' => $empY, 'exit_type' => 'resignation'])['ok'], 'one exit at a time');
$st = hr_exitSettlement($ex['id']);
check($st['ok'] && count($st['settlement']['lines']) >= 2, 'settlement computed (leave pay, gratuity, loan recovery)');
check(!hr_exitComplete($ex['id'])['ok'], 'cannot complete with open clearance items');
$all = [];
foreach (hr_clearanceItems() as $k => $l) { $all[$k] = '1'; }
hr_exitUpdate($ex['id'], ['clearance' => $all, 'interview' => ['reason_for_leaving' => 'Further studies']]);
check(!hr_exitComplete($ex['id'])['ok'], 'the person who started the exit cannot complete it');
$user = new User(2, $hrB);
$cpl = hr_exitComplete($ex['id']);
check($cpl['ok'], 'second person completes the exit');
check(v("SELECT status FROM cdb_hr_employees WHERE user_id = :u", [':u' => $empY]) === 'exited', 'employee is exited');
check((int) v("SELECT active FROM cdb_users WHERE id = :u", [':u' => $empY]) === 0, 'app login switched off');
check((int) v("SELECT COUNT(*) FROM cdb_hr_loans WHERE user_id = :u AND status = 'active'", [':u' => $empY]) === 0, 'outstanding loans closed');
cdp_opsX("UPDATE cdb_users SET active = 1 WHERE id = :u", [':u' => $empY]);

echo "Insights\n";
$user = new User(9, $hrA);
cdp_opsSettingSet('hrm', 'payment_two_person', '0');
hr_proposePayment($empX, ['pay_method' => 'momo', 'momo_provider' => 'mtn', 'momo_no' => '0244999888']);
hr_proposePayment($empZ, ['pay_method' => 'momo', 'momo_provider' => 'mtn', 'momo_no' => '233244999888']);
$ins = hr_insights();
check(count($ins['duplicates']) === 1 && count($ins['duplicates'][0]['people']) === 2, 'shared MoMo wallet found (0244… and 233244… are the same)');
check(count($ins['after_exit']) === 0 || $ins['after_exit'][0]['period'] > '2026-11', 'paid-after-exit check runs');
check(is_array($ins['risk']) && is_array($ins['ghost']), 'attrition and ghost-worker checks run');

echo "Permissions\n";
$user = new User(4, $empY, []);
check(!hr_can('payroll_view') && !hr_can('hr_view') && !hr_can('salary_view_sensitive'), 'plain employee has no HR permissions');
check(hr_isMember(), 'but can use self-service');
$user = new User(4, $empY, ['payroll_prepare']);
check(hr_can('payroll_prepare') && !hr_can('payroll_approve'), 'preparer cannot approve');
check((int) v("SELECT COUNT(*) FROM cdb_user_role_permissions p JOIN cdb_user_module_actions a ON a.id = p.module_action_id WHERE a.action_name = 'payroll_approve' AND p.role_id = 4") === 0,
    'Employee role is not granted payroll approval by the migration');

echo "\nhrm db test: {$passes} passed, {$fails} failed\n";
exit($fails ? 1 : 0);
