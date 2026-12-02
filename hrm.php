<?php
// HR & Payroll (Swift Lane UI) — its own section of the app: hrm.php?view=dashboard|employees|attendance|leave|time|
// payroll|approvals|loans|performance|training|cases|exits|insights|reports|settings|my. Each view is filled by
// dataJs/hrm_hub.js from ajax/hrm/hrm_ajax.php; every action there checks the HRM_PAYROLL permissions.
require_once 'loader.php';
$user = new User();
$core = new Core();
require_once 'helpers/sl_view.php';
sl_gate();
require_once 'helpers/hr_people.php';
if (cdp_opsRank($user) < 1) {
    header('Location: error403.php');
    exit;
}
$user->cdp_getUserPermissions();
$ready = hr_ready();
if ($ready && hr_can('hr_employee_edit') && (int) cdp_opsVal("SELECT COUNT(*) FROM cdb_hr_employees") === 0) {
    hr_backfill();   // first visit by HR: bring the existing staff accounts in
}
$views = [
    'dashboard' => ['Dashboard', ['hr_view', 'payroll_view'], 'Headcount, payroll cost, hours and productivity at a glance'],
    'employees' => ['Employees', ['hr_view'], 'Profiles, employment, pay, bank / MoMo, documents and history'],
    'attendance' => ['Attendance & sign-in', ['attendance_view', 'hr_view'], 'Who signed in for work at the office, when, and from how far'],
    'leave' => ['Leave', ['leave_approve', 'hr_view'], 'Requests, team calendar, balances and liability'],
    'time' => ['Time & hourly rates', ['timesheet_approve', 'salary_view_sensitive'], 'Hourly pay per branch / office and approved hours'],
    'payroll' => ['Payroll', ['payroll_view', 'payroll_prepare', 'payroll_approve', 'payroll_lock'], 'Runs, variance, approval, payslips and payment files'],
    'approvals' => ['Approvals', ['salary_change', 'salary_approve', 'hr_employee_edit', 'loan_approve'], 'Salary, bank / MoMo, profile changes and loans (second person)'],
    'loans' => ['Loans & advances', ['loan_approve', 'payroll_view'], 'Staff loans and salary advances recovered through payroll'],
    'performance' => ['Performance', null, 'Appraisal cycles, KPIs, scores and increments'],
    'training' => ['Training', ['training_manage', 'hr_view'], 'Courses, attendance, certificates and training bonds'],
    'cases' => ['Discipline & grievance', ['cases_manage'], 'Case log with a full trail'],
    'exits' => ['Exits & final settlement', ['exit_manage'], 'Notice, clearance, exit interview, final pay and access removal'],
    'insights' => ['Insights & anomalies', ['hr_view', 'payroll_view'], 'Ghost workers, duplicate accounts, pay jumps, pay after exit and attrition risk'],
    'reports' => ['Reports & returns', ['hr_reports'], 'GRA PAYE, SSNIT, Tier 2/3, GL journal and HR reports'],
    'settings' => ['HR settings', ['hr_settings'], 'Everything HR & Payroll does, including office sign-in and idle logout'],
    'my' => ['My HR', null, 'Your payslips, leave, hours, loans, reviews and training'],
];
$allowed = array_keys(array_filter($views, function ($v) { return $v[1] === null || hr_can($v[1]); }));
$view = (string) ($_GET['view'] ?? '');
if (!in_array($view, $allowed, true)) {
    $view = in_array('dashboard', $allowed, true) && $view === '' ? 'dashboard' : 'my';
}
$hrBadges = [];
try {
    $hrDb = (new Conexion())->dbh;
    $hrCount = function (string $sql) use ($hrDb) { try { return (int) $hrDb->query($sql)->fetchColumn(); } catch (Throwable $e) { return 0; } };
    if (in_array('leave', $allowed, true)) $hrBadges['leave'] = $hrCount("SELECT COUNT(*) FROM cdb_hr_leave_requests WHERE status IN ('pending_manager','pending_hr')");
    if (in_array('approvals', $allowed, true)) $hrBadges['approvals'] = $hrCount("SELECT COUNT(*) FROM cdb_hr_change_requests WHERE status = 'pending'");
    if (in_array('payroll', $allowed, true)) $hrBadges['payroll'] = $hrCount("SELECT COUNT(*) FROM cdb_hr_payroll_runs WHERE status IN ('draft','approved')");
} catch (Throwable $e) {
}
sl_render('HrmHub', ['id' => 'hrm_' . $view, 'title' => $views[$view][0] . ' · HR & Payroll', 'board' => 'HrmHub', 'wide' => true, 'navCollapsed' => true,
    'styles' => ['assets/swiftlane/ops.css', 'assets/swiftlane/hrm.css'],
    'scripts' => ['assets/template/assets/libs/jquery/dist/jquery.min.js', 'dataJs/ops_common.js', 'dataJs/hrm_charts.js', 'dataJs/hrm_hub.js', 'dataJs/hrm_people.js']],
    ['ready' => $ready, 'view' => $view, 'label' => $views[$view][0], 'lede' => $views[$view][2],
        'sections' => array_map(fn($k) => ['key' => $k, 'label' => $views[$k][0], 'lede' => $views[$k][2]], $allowed), 'badges' => $hrBadges]);
