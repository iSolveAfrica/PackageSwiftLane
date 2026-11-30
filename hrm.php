<?php
// HR & Payroll (Swift Lane UI): employees, leave, time & branch hourly rates,
// payroll runs, loans, approvals, reports, settings and "My HR" self-service.
// Panes are filled by dataJs/hrm_hub.js from ajax/hrm/hrm_ajax.php; every
// action there checks the HRM_PAYROLL permissions (helpers/hrm.php).
require_once 'loader.php';
$user = new User();
$core = new Core();
require_once 'helpers/sl_view.php';
sl_gate();
require_once 'helpers/payroll.php';
if (cdp_opsRank($user) < 1) {
    header('Location: error403.php');
    exit;
}
$user->cdp_getUserPermissions();
$ready = hr_ready();
if ($ready && hr_can('hr_employee_edit') && (int) cdp_opsVal("SELECT COUNT(*) FROM cdb_hr_employees") === 0) {
    hr_backfill();   // first visit by HR: bring the existing staff accounts in
}
$can = function ($p) { return hr_can($p); };
$tabs = [];
if ($can(['hr_view', 'payroll_view'])) $tabs['dashboard'] = 'Dashboard';
if ($can('hr_view')) $tabs['employees'] = 'Employees';
$tabs['leave'] = 'Leave';
if ($can(['timesheet_approve', 'salary_view_sensitive'])) $tabs['time'] = 'Time & hourly rates';
if ($can(['payroll_view', 'payroll_prepare', 'payroll_approve', 'payroll_lock'])) $tabs['payroll'] = 'Payroll';
if ($can(['salary_change', 'salary_approve', 'hr_employee_edit', 'loan_approve'])) $tabs['approvals'] = 'Approvals';
if ($can(['loan_approve', 'payroll_view'])) $tabs['loans'] = 'Loans & advances';
if ($can('hr_reports')) $tabs['reports'] = 'Reports';
if ($can('hr_settings')) $tabs['settings'] = 'Settings';
$tabs['my'] = 'My HR';
sl_render('HrmHub', ['id' => 'hrm', 'title' => 'HR & Payroll', 'board' => 'HrmHub', 'wide' => true,
    'styles' => ['assets/swiftlane/ops.css', 'assets/swiftlane/hrm.css'],
    'scripts' => ['assets/template/assets/libs/jquery/dist/jquery.min.js', 'dataJs/ops_common.js', 'dataJs/hrm_charts.js', 'dataJs/hrm_hub.js']],
    ['ready' => $ready, 'tabs' => $tabs]);
