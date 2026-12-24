<?php
/**
 * HR & Payroll demo data for a LOCAL / DEV database only.
 *
 *   php scripts/hrm_demo_seed.php --i-know-this-is-a-dev-database
 *
 * Uses config/config.php. Gives the existing staff accounts departments,
 * jobs, salaries, branches (Accra, Kumasi, a US office), bank / MoMo details,
 * six months of locked payroll runs, approved hours (incl. hourly staff at
 * branch rates), and some leave, so the dashboard and reports have content.
 * Refuses to run when the database name does not contain "test", "dev",
 * "demo" or "local".
 */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
if (!in_array('--i-know-this-is-a-dev-database', $argv, true)) {
    fwrite(STDERR, "Dev databases only. Re-run with --i-know-this-is-a-dev-database\n");
    exit(2);
}
$root = dirname(__DIR__);
require_once $root . '/config/config.php';
if (!preg_match('/test|dev|demo|local/i', CDP_DB_NAME)) {
    fwrite(STDERR, "Refusing: database '" . CDP_DB_NAME . "' does not look like a dev database.\n");
    exit(2);
}
defined('CDP_ROOT') || define('CDP_ROOT', $root);
date_default_timezone_set('Africa/Accra');
require_once $root . '/lib/Conexion.php';

class User
{
    public $logged_in = true;
    public $userlevel = 9;
    public $uid;
    public $username = 'seed';
    public function __construct($uid) { $this->uid = $uid; }
    public function cdp_hasPermission(...$p) { return true; }
    public function cdp_getUserPermissions() { return ['*']; }
}
require_once $root . '/helpers/hr_people.php';
$_SESSION = [];
mt_srand(42);

$admins = array_map(function ($r) { return (int) $r->id; }, cdp_opsQ("SELECT id FROM cdb_users WHERE userlevel IN (9,2) ORDER BY id"));
if (count($admins) < 2) {
    fwrite(STDERR, "Need two administrator accounts (one prepares, one approves).\n");
    exit(2);
}
$user = new User($admins[0]);
hr_ready();
hr_backfill();

// departments (existing table), branches (Staff & Branches tables)
foreach ([['Operations', 4], ['Finance', 4], ['Customer Service', 4], ['Warehouse', 4], ['Dispatch', 3], ['Management', 2]] as $d) {
    cdp_opsX("INSERT IGNORE INTO cdb_departments (name, description, base_role_id) VALUES (:n, '', :r)", [':n' => $d[0], ':r' => $d[1]]);
}
$dept = [];
foreach (cdp_opsQ("SELECT id, name FROM cdb_departments") as $r) {
    $dept[$r->name] = (int) $r->id;
}
cdp_staffEnsureTables();
cdp_opsX("INSERT IGNORE INTO cdb_staff_countries (name, iso2, currency, timezone, created_at) VALUES ('Ghana','GH','GHS','Africa/Accra',NOW()), ('United States','US','USD','America/New_York',NOW())");
$gh = (int) cdp_opsVal("SELECT id FROM cdb_staff_countries WHERE iso2='GH'");
$us = (int) cdp_opsVal("SELECT id FROM cdb_staff_countries WHERE iso2='US'");
foreach ([['ACC-HQ', 'Accra HQ', $gh, 'Accra'], ['KSI-WH', 'Kumasi Warehouse', $gh, 'Kumasi'], ['US-NJ', 'US Office', $us, 'Newark']] as $b) {
    cdp_opsX("INSERT IGNORE INTO cdb_staff_branches (code, name, type, country_id, city, created_at, updated_at) VALUES (:c, :n, 'office', :co, :ci, NOW(), NOW())", [':c' => $b[0], ':n' => $b[1], ':co' => $b[2], ':ci' => $b[3]]);
}
$br = [];
foreach (cdp_opsQ("SELECT id, code FROM cdb_staff_branches") as $r) {
    $br[$r->code] = (int) $r->id;
}
hr_saveBranchRate(['branch_id' => $br['ACC-HQ'], 'user_id' => 0, 'hourly_rate' => '28.00', 'currency' => 'GHS', 'effective_from' => '2026-01-01']);
hr_saveBranchRate(['branch_id' => $br['KSI-WH'], 'user_id' => 0, 'hourly_rate' => '24.00', 'currency' => 'GHS', 'effective_from' => '2026-01-01']);
hr_saveBranchRate(['branch_id' => $br['US-NJ'], 'user_id' => 0, 'hourly_rate' => '17.50', 'currency' => 'USD', 'effective_from' => '2026-01-01']);

$jobs = [['Operations Manager', 'Management', 'ACC-HQ', 'salary', 14500], ['Finance Officer', 'Finance', 'ACC-HQ', 'salary', 7800], ['Customer Service Lead', 'Customer Service', 'ACC-HQ', 'salary', 5200],
    ['Warehouse Supervisor', 'Warehouse', 'KSI-WH', 'salary', 4600], ['Dispatch Officer', 'Dispatch', 'ACC-HQ', 'salary', 3900], ['Warehouse Packer', 'Warehouse', 'KSI-WH', 'hourly', 0],
    ['US Receiving Clerk', 'Operations', 'US-NJ', 'hourly', 0], ['Customer Service Agent', 'Customer Service', 'ACC-HQ', 'salary', 3300], ['Rider', 'Dispatch', 'ACC-HQ', 'daily', 0]];
$emps = cdp_opsQ("SELECT e.user_id, u.gender FROM cdb_hr_employees e JOIN cdb_users u ON u.id = e.user_id ORDER BY e.user_id");
cdp_opsSettingSet('hrm', 'salary_two_person', '0');
cdp_opsSettingSet('hrm', 'payment_two_person', '0');
cdp_opsSettingSet('hrm', 'employer_name', 'Swift Lane Logistics Ltd');
$manager = (int) $emps[0]->user_id;
foreach ($emps as $i => $e) {
    $j = $jobs[$i % count($jobs)];
    $uid = (int) $e->user_id;
    hr_employeeSave($uid, ['job_title' => $j[0], 'department_id' => $dept[$j[1]], 'branch_id' => $br[$j[2]], 'contract_type' => $j[3] === 'daily' ? 'casual' : 'permanent',
        'hire_date' => date('Y-m-d', strtotime('-' . (60 + $i * 97) . ' days')), 'date_of_birth' => (1975 + $i * 3) . '-0' . (1 + $i % 9) . '-1' . ($i % 9), 'gender' => strtolower((string) $e->gender) ?: ($i % 2 ? 'female' : 'male'),
        'marital_status' => $i % 3 ? 'married' : 'single', 'children' => $i % 4, 'is_junior' => $j[4] && $j[4] < 5000 ? 1 : 0, 'line_manager_id' => $uid === $manager ? '' : $manager,
        'ghana_card' => sprintf('GHA-%09d-%d', 700000000 + $i * 1111, $i % 10), 'ssnit_no' => sprintf('C%012d', 100000000000 + $i * 7), 'tier2_trustee' => ['Petra Trust', 'Axis Pensions', 'Enterprise Trustees'][$i % 3],
        'probation_end' => $i === 1 ? date('Y-m-d', strtotime('+12 days')) : '', 'contract_end' => $i === 2 ? date('Y-m-d', strtotime('+20 days')) : '']);
    hr_proposeSalary($uid, ['pay_type' => $j[3], 'basic_salary' => (string) $j[4], 'hourly_rate' => $j[3] === 'hourly' ? '0' : '', 'daily_rate' => $j[3] === 'daily' ? '95' : ''], '2026-01-01', 'Demo seed');
    if ($i % 3 === 2) {
        hr_proposePayment($uid, ['pay_method' => 'momo', 'momo_provider' => ['mtn', 'telecel', 'at'][$i % 3], 'momo_no' => '024' . str_pad((string) (4000000 + $i), 7, '0', STR_PAD_LEFT)]);
    } else {
        hr_proposePayment($uid, ['pay_method' => 'bank', 'bank_name' => ['GCB Bank', 'Ecobank Ghana', 'Stanbic Bank'][$i % 3], 'bank_sort_code' => '0401' . $i, 'account_no' => '10' . str_pad((string) (1234567 + $i * 31), 11, '0', STR_PAD_LEFT)]);
    }
    if ($j[0] === 'Operations Manager') {
        $el = (int) cdp_opsVal("SELECT id FROM cdb_hr_pay_elements WHERE code = 'HOUSING'");
        cdp_opsX("INSERT INTO cdb_hr_employee_elements (user_id, element_id, amount, effective_from, created_at) VALUES (:u, :e, 150000, '2026-01-01', NOW())", [':u' => $uid, ':e' => $el]);
    }
    $el = (int) cdp_opsVal("SELECT id FROM cdb_hr_pay_elements WHERE code = 'TRANSPORT'");
    if ($j[3] === 'salary') {
        cdp_opsX("INSERT INTO cdb_hr_employee_elements (user_id, element_id, amount, effective_from, created_at) VALUES (:u, :e, 40000, '2026-01-01', NOW())", [':u' => $uid, ':e' => $el]);
    }
}
cdp_opsSettingSet('hrm', 'salary_two_person', '1');
cdp_opsSettingSet('hrm', 'payment_two_person', '1');

// hours: weekdays from June, for everyone (salaried overtime now and then)
$hourly = cdp_opsQ("SELECT user_id, pay_type, branch_id FROM cdb_hr_employees WHERE status = 'active'");
for ($t = strtotime('2026-06-01'); $t <= time(); $t += 86400) {
    if ((int) date('N', $t) > 5) {
        continue;
    }
    foreach ($hourly as $e) {
        if (mt_rand(1, 100) <= 8) {
            continue;
        }
        $h = $e->pay_type === 'salary' ? 800 : mt_rand(600, 900);
        $ot = mt_rand(1, 100) <= ($e->pay_type === 'salary' ? 6 : 20) ? mt_rand(50, 250) : 0;
        cdp_opsX("INSERT INTO cdb_hr_timesheets (user_id, branch_id, work_date, hours, overtime_hours, source, status, approved_by, approved_at, created_by, created_at)
                  SELECT :u, :b, :d, :h, :o, 'manual', 'approved', :a, NOW(), :a, NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM cdb_hr_timesheets WHERE user_id = :u AND work_date = :d)",
            [':u' => $e->user_id, ':b' => $e->branch_id, ':d' => date('Y-m-d', $t), ':h' => $h, ':o' => $ot, ':a' => $admins[1]]);
    }
}
// a few leave requests
$types = [];
foreach (cdp_opsQ("SELECT id, code FROM cdb_hr_leave_types") as $r) {
    $types[$r->code] = (int) $r->id;
}
cdp_opsSettingSet('hrm', 'leave_allow_negative', '1');
foreach ($emps as $i => $e) {
    if ($i % 2) {
        $s = date('Y-m-d', strtotime('2026-0' . (6 + $i % 4) . '-1' . $i));
        $r = hr_leaveApply((int) $e->user_id, ['leave_type_id' => $types[$i % 4 ? 'ANNUAL' : 'SICK'], 'start_date' => $s, 'end_date' => date('Y-m-d', strtotime($s . ' +' . (1 + $i % 4) . ' days')), 'reason' => 'Demo']);
        if (!empty($r['id'])) {
            cdp_opsX("UPDATE cdb_hr_leave_requests SET status = 'approved', hr_id = :a, hr_at = NOW() WHERE id = :id", [':a' => $admins[1], ':id' => $r['id']]);
        }
    }
}
$today = hr_leaveApply((int) $emps[3]->user_id, ['leave_type_id' => $types['ANNUAL'], 'start_date' => date('Y-m-d', strtotime('+3 days')), 'end_date' => date('Y-m-d', strtotime('+7 days')), 'reason' => 'Family visit']);
cdp_opsSettingSet('hrm', 'leave_allow_negative', '0');

// six months of payroll, prepared by one admin and approved by another
cdp_opsSettingSet('hrm', 'block_on_flags', '0');
foreach (['2026-06', '2026-07', '2026-08', '2026-09', '2026-10', '2026-11'] as $p) {
    cdp_opsX("UPDATE cdb_hr_payroll_runs SET status = 'reversed', reversal_reason = 'Demo reseed' WHERE period = :p AND status <> 'reversed'", [':p' => $p]);
    $user = new User($admins[0]);
    $r = hr_runCreate(['period' => $p, 'pay_group_id' => 0, 'fx_usd' => (string) (14.6 + mt_rand(0, 12) / 10)]);
    if ($p === '2026-11' || $p === '2026-08') {
        $bonus = (int) cdp_opsVal("SELECT id FROM cdb_hr_pay_elements WHERE code = 'BONUS'");
        hr_runInputSave($r['id'], ['user_id' => $emps[1]->user_id, 'element_id' => $bonus, 'amount' => '2500']);
    }
    if ($p === '2026-11') {
        echo "  {$p}: left as a draft for you to approve\n";
        continue;
    }
    $user = new User($admins[1]);
    hr_runDecide($r['id'], true, 'Checked');
    hr_runLock($r['id']);
    echo "  {$p}: locked\n";
}
cdp_opsSettingSet('hrm', 'block_on_flags', '1');

// office locations (sign-in geofence), attendance for the last 3 weeks, a review cycle, training and a case
hr_branchGeoSave(['branch_id' => $br['ACC-HQ'], 'lat' => '5.6037', 'lng' => '-0.1870']);
hr_branchGeoSave(['branch_id' => $br['KSI-WH'], 'lat' => '6.6885', 'lng' => '-1.6244', 'radius_m' => 80]);
hr_branchGeoSave(['branch_id' => $br['US-NJ'], 'lat' => '40.7357', 'lng' => '-74.1724']);
$geo = [];
foreach (cdp_opsQ("SELECT branch_id, lat, lng FROM cdb_hr_branch_geo") as $g) {
    $geo[(int) $g->branch_id] = $g;
}
cdp_opsX("DELETE FROM cdb_hr_attendance");
for ($t = strtotime('-21 days'); $t <= time(); $t += 86400) {
    if ((int) date('N', $t) > 5) {
        continue;
    }
    foreach (cdp_opsQ("SELECT user_id, branch_id FROM cdb_hr_employees WHERE status = 'active' AND user_id <> :a", [':a' => $admins[0]]) as $e) {
        if (mt_rand(1, 100) <= 7 || empty($geo[(int) $e->branch_id])) {
            continue;
        }
        $g = $geo[(int) $e->branch_id];
        $in = date('Y-m-d', $t) . sprintf(' %02d:%02d:00', 7 + mt_rand(0, 1), mt_rand(0, 59));
        $mins = mt_rand(420, 560);
        if (mt_rand(1, 100) <= 6) {
            cdp_opsX("INSERT INTO cdb_hr_attendance (user_id, branch_id, work_date, status, sign_in_at, lat, lng, accuracy_m, distance_m, note, created_at) VALUES (:u, :b, :d, 'denied', :i, :lat, :lng, 12, :dist, 'outside', NOW())",
                [':u' => $e->user_id, ':b' => $e->branch_id, ':d' => date('Y-m-d', $t), ':i' => $in, ':lat' => $g->lat + 0.004, ':lng' => $g->lng, ':dist' => mt_rand(300, 900)]);
        }
        $out = date('Y-m-d H:i:s', strtotime($in) + $mins * 60);
        $today = date('Y-m-d', $t) === date('Y-m-d');
        cdp_opsX("INSERT INTO cdb_hr_attendance (user_id, branch_id, work_date, status, sign_in_at, sign_out_at, last_seen_at, sign_out_reason, lat, lng, accuracy_m, distance_m, minutes, created_at)
                  VALUES (:u, :b, :d, 'ok', :i, :o, :o, :r, :lat, :lng, :acc, :dist, :m, NOW())", [':u' => $e->user_id, ':b' => $e->branch_id, ':d' => date('Y-m-d', $t), ':i' => $in,
            ':o' => $today ? null : $out, ':r' => $today ? null : (mt_rand(1, 100) <= 25 ? 'idle' : 'logout'), ':lat' => $g->lat + mt_rand(-20, 20) / 100000, ':lng' => $g->lng + mt_rand(-20, 20) / 100000,
            ':acc' => mt_rand(5, 30), ':dist' => mt_rand(3, 45), ':m' => $today ? null : $mins]);
    }
}
$cy = hr_cycleCreate(['name' => '2026 annual review', 'period_start' => '2026-01-01', 'period_end' => '2026-12-31']);
foreach (cdp_opsQ("SELECT id, user_id, reviewer_id FROM cdb_hr_appraisals WHERE cycle_id = :c", [':c' => $cy['id']]) as $i => $a) {
    if ($i % 3 === 2 || !$a->reviewer_id) {
        continue;
    }
    $user = new User((int) $a->reviewer_id);
    hr_appraisalSave($a->id, ['kpis' => array_map(function () { return ['score' => mt_rand(25, 50) / 10]; }, range(1, 5)), 'reviewer_comment' => 'Demo review'], 'final');
}
$user = new User($admins[0]);
$tr = hr_trainingSave(['title' => 'Dangerous goods handling (IATA)', 'provider' => 'GCAA Training School', 'start_date' => date('Y-m-d', strtotime('-20 days')), 'end_date' => date('Y-m-d', strtotime('-18 days')),
    'cost' => '4800', 'bond_months' => 12, 'certificate_months' => 24, 'status' => 'done', 'user_ids' => array_slice(array_map(function ($e) { return (int) $e->user_id; }, $emps), 1, 4)]);
foreach (array_slice($emps, 1, 4) as $i => $e) {
    hr_trainingMark($tr['id'], (int) $e->user_id, $i === 3 ? 'failed' : 'passed');
}
hr_trainingSave(['title' => 'Customer service excellence', 'provider' => 'In-house', 'start_date' => date('Y-m-d', strtotime('+10 days')), 'cost' => '1200', 'user_ids' => [(int) $emps[2]->user_id, (int) $emps[7]->user_id]]);
hr_caseSave(['user_id' => (int) $emps[4]->user_id, 'kind' => 'discipline', 'category' => 'Lateness', 'title' => 'Late sign-ins in November', 'severity' => 'low', 'details' => 'Five late sign-ins this month.']);
echo "HR demo data ready.\n";
