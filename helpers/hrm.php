<?php
// *************************************************************************
// *                                                                       *
// * Swiftlane - Integrated Web Shipping System                            *
// * Copyright (c) iSolveAfrica Ltd. All rights reserved.                  *
// *                                                                       *
// *************************************************************************

/**
 * HR & Payroll (Ghana) — HR side: schema, settings, sensitive data, employees,
 * second-person approvals, bulk salary changes, branch hourly rates,
 * timesheets, leave and loans. Payroll runs, payslips, reports and the
 * dashboard live in helpers/payroll.php; the calculation itself in
 * helpers/payroll_engine.php (pure, unit tested).
 *
 * INTEGRATION (nothing is duplicated):
 *   staff accounts   cdb_users (one cdb_hr_employees row per staff user_id)
 *   roles/permissions cdb_user_module_actions + role grants (HRM_PAYROLL module)
 *   branches/offices cdb_staff_branches + cdb_staff_countries (helpers/staffops.php)
 *   departments      cdb_departments
 *   shifts / clock   cdb_staff_shifts (check-in / check-out feed timesheets)
 *   staff profile    cdb_staff_profiles (employee no, hire date, home branch on backfill)
 *   audit trail      cdb_activity_log (cdp_activityLog)
 *   settings         cdb_ops_settings, namespace "hrm"
 *
 * MONEY: integer pesewas everywhere. Sensitive numbers (Ghana Card, SSNIT,
 * bank account, MoMo wallet) are AES-256-GCM encrypted at rest; lists show
 * only the last 4 characters, and the full value is returned only to users
 * with salary_view_sensitive — every reveal is written to the audit trail.
 */

require_once __DIR__ . '/ops_db.php';
require_once __DIR__ . '/rbac.php';
require_once __DIR__ . '/staffops.php';
require_once __DIR__ . '/payroll_engine.php';

if (!defined('CDP_HRM_MIGRATION')) {
    define('CDP_HRM_MIGRATION', '2026_11_30_hrm_payroll');
}

// ---------------------------------------------------------------------------
// Schema
// ---------------------------------------------------------------------------

if (!function_exists('hr_ready')) {

    /** HR migrations, in order. Each is applied once (the same SQL operators can run by hand). */
    function hr_migrations()
    {
        return ['2026_11_30_hrm_payroll', '2026_12_01_hrm_people_ops'];
    }

    function hr_ready()
    {
        static $ready = null;
        if ($ready !== null) {
            return $ready;
        }
        cdp_staffEnsureTables();
        $ok = true;
        foreach (hr_migrations() as $name) {
            if (cdp_opsTableExists('cdb_schema_migrations') && (int) cdp_opsVal("SELECT COUNT(*) FROM cdb_schema_migrations WHERE name = :n", [':n' => $name]) > 0) {
                continue;
            }
            $file = dirname(__DIR__) . '/migrations/' . $name . '.sql';
            if (!is_file($file)) {
                $ok = false;
                continue;
            }
            $sql = preg_replace('/^\s*--.*$/m', '', (string) file_get_contents($file));
            $stmts = array_filter(array_map('trim', preg_split('/;\s*\n/', $sql)), function ($s) { return $s !== ''; });
            $ok = cdp_opsDdl(array_values($stmts)) && $ok;
        }
        return $ready = $ok && cdp_opsTableExists('cdb_hr_employees');
    }

    function hr_now()
    {
        return cdp_opsNow();
    }

    function hr_today()
    {
        return date('Y-m-d');
    }
}

// ---------------------------------------------------------------------------
// Settings (comprehensive; grouped for the Settings tab)
// ---------------------------------------------------------------------------

if (!function_exists('hr_settingSchema')) {

    /** key => [group, label, type, default, help] ; type: text|number|money|pct|bool|select:a,b|textarea */
    function hr_settingSchema()
    {
        return [
            // Company & employer
            'employer_name' => ['company', 'Employer name on payslips and returns', 'text', '', ''],
            'employer_tin' => ['company', 'Employer TIN', 'text', '', 'Used in the GRA PAYE return'],
            'employer_ssnit_no' => ['company', 'Employer SSNIT number', 'text', '', 'Used in the SSNIT contribution report'],
            'employer_address' => ['company', 'Employer address', 'textarea', '', ''],
            'default_trustee' => ['company', 'Default Tier 2 trustee', 'text', '', 'Used when an employee has none'],
            'employee_no_prefix' => ['company', 'Employee number prefix', 'text', 'EMP-', ''],
            'employee_no_digits' => ['company', 'Employee number digits', 'number', '4', ''],
            'default_pay_group' => ['company', 'Default pay group', 'paygroup', '1', 'For employees without a pay group'],
            // Pay calendar & currency
            'working_days_mode' => ['calendar', 'Working days per month', 'select:actual,fixed', 'actual', 'actual = Mon-Fri less public holidays'],
            'fixed_working_days' => ['calendar', 'Fixed working days (if fixed)', 'number', '22', ''],
            'hours_per_day' => ['calendar', 'Standard hours per day', 'number', '8', 'Used for hourly equivalents and overtime'],
            'usd_rate' => ['calendar', 'Default USD rate (GHS per USD 1)', 'money', '15.50', 'Stored on each run; can be changed per run'],
            'prorate_joiners' => ['calendar', 'Prorate joiners and leavers', 'bool', '1', ''],
            'prorate_unpaid_leave' => ['calendar', 'Deduct unpaid leave from basic', 'bool', '1', ''],
            // Time & hourly pay
            'hours_source' => ['time', 'Hours for hourly staff come from', 'select:both,shifts,timesheets', 'both', 'shifts = clock-in / clock-out in Staff & Branches'],
            'auto_approve_shift_hours' => ['time', 'Approve clocked shift hours automatically', 'bool', '1', ''],
            'overtime_after_hours' => ['time', 'Overtime after hours per day', 'number', '8', ''],
            'default_ot_multiplier' => ['time', 'Default overtime multiplier', 'number', '1.5', ''],
            'weekend_multiplier' => ['time', 'Weekend multiplier', 'number', '1.0', ''],
            'rate_precedence' => ['time', 'Hourly rate precedence', 'select:branch_first,personal_first', 'branch_first', 'Branch assignment rate or the personal rate first'],
            // Payroll controls
            'net_floor' => ['controls', 'Minimum net pay (floor)', 'money', '0', 'Other deductions stop before net drops below this'],
            'deduction_cap_pct' => ['controls', 'Cap on non-statutory deductions (% of gross)', 'pct', '50', '0 = no cap'],
            'variance_pct' => ['controls', 'Variance flag threshold (% vs last month)', 'pct', '15', ''],
            'block_on_flags' => ['controls', 'Block approval while runs have critical flags', 'bool', '1', 'Zero / negative net, below minimum wage'],
            'salary_two_person' => ['controls', 'Salary changes need a second person', 'bool', '1', 'Strongly recommended'],
            'payment_two_person' => ['controls', 'Bank / MoMo changes need a second person', 'bool', '1', 'Strongly recommended'],
            'two_factor_roles' => ['controls', 'Require 2FA for payroll approvers', 'bool', '1', 'Uses Account Security (OTP / passkeys)'],
            // Leave
            'leave_workflow' => ['leave', 'Leave approval route', 'select:manager_hr,manager,hr', 'manager_hr', 'employee -> line manager -> HR'],
            'leave_allow_negative' => ['leave', 'Allow negative leave balance', 'bool', '0', ''],
            'leave_year_start' => ['leave', 'Leave year starts (month)', 'number', '1', ''],
            'leave_notify' => ['leave', 'Notify at each step (e-mail)', 'bool', '1', ''],
            // Loans & advances
            'loan_max_months' => ['loans', 'Longest loan (months)', 'number', '24', ''],
            'loan_max_multiple' => ['loans', 'Largest loan (x monthly basic)', 'number', '3', ''],
            'loan_default_interest' => ['loans', 'Default interest (% per year)', 'pct', '0', ''],
            'advance_max_pct' => ['loans', 'Largest salary advance (% of basic)', 'pct', '50', ''],
            // Alerts
            'probation_months' => ['alerts', 'Probation length (months)', 'number', '6', ''],
            'contract_alert_days' => ['alerts', 'Warn before contract end (days)', 'number', '30', ''],
            'document_alert_days' => ['alerts', 'Warn before document expiry (days)', 'number', '30', ''],
            // Payslips & payments
            'payslip_footer' => ['payslip', 'Payslip footer', 'textarea', 'This payslip is confidential.', ''],
            'payslip_show_employer' => ['payslip', 'Show employer contributions on payslips', 'bool', '1', ''],
            'payslip_show_leave' => ['payslip', 'Show leave balance on payslips', 'bool', '1', ''],
            'payslip_password' => ['payslip', 'PDF password', 'select:employee_no,dob,none', 'employee_no', 'Password-protected PDFs'],
            'bank_file_format' => ['payslip', 'Bank file format', 'select:ghipss_csv,generic_csv', 'ghipss_csv', ''],
            'debit_account' => ['payslip', 'Company debit account (bank file)', 'text', '', ''],
            // GL mapping
            'gl_salary_expense' => ['gl', 'Salary expense account', 'text', '6100', ''],
            'gl_employer_ssnit' => ['gl', 'Employer SSNIT expense account', 'text', '6110', ''],
            'gl_paye_payable' => ['gl', 'PAYE payable account', 'text', '2210', ''],
            'gl_ssnit_payable' => ['gl', 'SSNIT (Tier 1) payable account', 'text', '2220', ''],
            'gl_tier2_payable' => ['gl', 'Tier 2 payable account', 'text', '2221', ''],
            'gl_tier3_payable' => ['gl', 'Tier 3 payable account', 'text', '2222', ''],
            'gl_deductions_payable' => ['gl', 'Other deductions payable account', 'text', '2230', ''],
            'gl_net_payable' => ['gl', 'Net pay payable account', 'text', '2240', ''],
            // Work sign-in & security (helpers/hr_access.php). Administrators and super administrators are never affected.
            'geo_login' => ['signin', 'Staff must sign in for work at their office', 'bool', '1', 'Location checked against the office of the branches they are assigned to'],
            'geo_radius_m' => ['signin', 'Office radius (metres)', 'number', '50', 'Default for offices without their own radius'],
            'geo_max_accuracy_m' => ['signin', 'Reject locations less precise than (metres)', 'number', '100', 'Stops sign-in from a rough Wi-Fi / IP location'],
            'geo_scope' => ['signin', 'Offices a person may sign in at', 'select:any_assigned,home', 'any_assigned', 'any_assigned = HR branch or any branch they have access to'],
            'geo_unassigned' => ['signin', 'Staff with no office location set', 'select:allow,block', 'allow', 'allow = let them in (recorded); block = refuse until HR assigns an office'],
            'geo_drivers' => ['signin', 'Apply to drivers / riders too', 'bool', '0', 'Riders usually work on the road'],
            'work_start' => ['signin', 'Work starts at (HH:MM)', 'text', '08:00', 'Sign-ins after this time plus the grace minutes count as late on staff profiles'],
            'late_grace_minutes' => ['signin', 'Grace minutes before a sign-in is late', 'number', '15', ''],
            'idle_logout' => ['signin', 'Sign staff out after inactivity', 'bool', '1', ''],
            'idle_minutes' => ['signin', 'Minutes without activity', 'number', '10', ''],
            'idle_warning_seconds' => ['signin', 'Warn this many seconds before', 'number', '60', '0 = no warning'],
            'attendance_to_timesheets' => ['signin', 'Turn office sessions into timesheet hours', 'bool', '1', 'Hourly staff are paid from these hours'],
            // Performance
            'rating_bands' => ['performance', 'Rating bands (min score:label)', 'text', '4.5:Outstanding,3.5:Exceeds expectations,2.5:Meets expectations,1.5:Below expectations,0:Unsatisfactory', 'Scores are 1 to 5'],
            'increment_by_rating' => ['performance', 'Suggested increment % by rating', 'text', 'Outstanding:10,Exceeds expectations:7,Meets expectations:4,Below expectations:0,Unsatisfactory:0', 'Pre-fills the increment on a final review'],
            // Exits
            'notice_days' => ['exits', 'Default notice period (days)', 'number', '30', ''],
            'leave_pay_on_exit' => ['exits', 'Pay unused annual leave on exit', 'bool', '1', ''],
            'gratuity_days_per_year' => ['exits', 'Gratuity (days of basic per year of service)', 'number', '0', '0 = no gratuity'],
            'redundancy_weeks_per_year' => ['exits', 'Redundancy pay (weeks of basic per year of service)', 'number', '2', 'Used for exit type "redundancy"'],
            'recover_loans_on_exit' => ['exits', 'Recover outstanding loans from the final pay', 'bool', '1', ''],
            'deactivate_on_exit' => ['exits', 'Switch off the app login when the exit is completed', 'bool', '1', ''],
            // Productivity
            'productivity_target' => ['productivity', 'Target packages per active hour', 'number', '6', 'Drives the productivity score'],
            'productivity_days' => ['productivity', 'Productivity window (days)', 'number', '30', ''],
        ];
    }

    function hr_setting($key)
    {
        $s = hr_settingSchema();
        return cdp_opsSetting('hrm', $key, isset($s[$key]) ? $s[$key][3] : '');
    }

    function hr_settingsAll()
    {
        $out = [];
        foreach (hr_settingSchema() as $k => $m) {
            $out[$k] = hr_setting($k);
        }
        return $out;
    }

    function hr_settingsSave(array $in)
    {
        $schema = hr_settingSchema();
        $changed = [];
        foreach ($in as $k => $v) {
            if (!isset($schema[$k])) {
                continue;
            }
            $type = $schema[$k][2];
            $v = trim((string) $v);
            if ($type === 'bool') {
                $v = in_array($v, ['1', 'true', 'on', 'yes'], true) ? '1' : '0';
            } elseif (in_array($type, ['number', 'money', 'pct'], true)) {
                if ($v !== '' && !preg_match('/^-?\d+(\.\d+)?$/', $v)) {
                    return ['ok' => false, 'error' => $schema[$k][1] . ' must be a number.'];
                }
            } elseif (strpos($type, 'select:') === 0) {
                if (!in_array($v, explode(',', substr($type, 7)), true)) {
                    continue;
                }
            } else {
                $v = mb_substr($v, 0, 1000);
            }
            $old = hr_setting($k);
            if ($old !== $v) {
                cdp_opsSettingSet('hrm', $k, $v);
                $changed[$k] = ['old' => $old, 'new' => $v];
            }
        }
        if ($changed) {
            unset($_SESSION['hr_access_cfg']);   // sign-in / idle settings apply at once for this session
            hr_audit('settings', 'update', 'HR & Payroll settings changed', 'hr_settings', 'hrm', $changed);
        }
        return ['ok' => true, 'changed' => count($changed)];
    }
}

// ---------------------------------------------------------------------------
// Access, audit, sensitive data
// ---------------------------------------------------------------------------

if (!function_exists('hr_can')) {

    function hr_can($perm)
    {
        global $user;
        if (!($user instanceof User) || empty($user->logged_in)) {
            return false;
        }
        return (bool) $user->cdp_hasPermission((array) $perm);
    }

    /** Signed-in staff member (rank 1+: staff, drivers; administrators). */
    function hr_isMember()
    {
        return cdp_opsRank() >= 1;
    }

    function hr_uid()
    {
        return cdp_opsUid();
    }

    function hr_audit($module, $verb, $summary, $entityType = null, $entityId = null, $changes = null)
    {
        require_once __DIR__ . '/activity_log.php';
        if (function_exists('cdp_activityLog')) {
            cdp_activityLog(['module' => 'hrm', 'action' => 'hrm.' . $module . '.' . $verb, 'verb' => $verb, 'label' => 'HR & Payroll · ' . $module,
                'summary' => mb_substr($summary, 0, 480), 'entity_type' => $entityType, 'entity_id' => $entityId === null ? null : (string) $entityId,
                'changes' => $changes, 'outcome' => 'success']);
        }
    }

    function hr_key()
    {
        static $k = null;
        if ($k === null) {
            $base = defined('CDP_HRM_KEY') && CDP_HRM_KEY ? (string) CDP_HRM_KEY : cdp_opsSecret() . '|hrm-v1';
            $k = hash('sha256', $base, true);
        }
        return $k;
    }

    function hr_encrypt($plain)
    {
        $plain = (string) $plain;
        if ($plain === '') {
            return null;
        }
        $iv = random_bytes(12);
        $tag = '';
        $ct = openssl_encrypt($plain, 'aes-256-gcm', hr_key(), OPENSSL_RAW_DATA, $iv, $tag);
        return 'v1:' . base64_encode($iv . $tag . $ct);
    }

    function hr_decrypt($enc)
    {
        if ($enc === null || $enc === '' || strpos((string) $enc, 'v1:') !== 0) {
            return '';
        }
        $raw = base64_decode(substr((string) $enc, 3), true);
        if ($raw === false || strlen($raw) < 29) {
            return '';
        }
        $out = openssl_decrypt(substr($raw, 28), 'aes-256-gcm', hr_key(), OPENSSL_RAW_DATA, substr($raw, 0, 12), substr($raw, 12, 16));
        return $out === false ? '' : $out;
    }

    function hr_last4($v)
    {
        $v = preg_replace('/\s+/', '', (string) $v);
        return $v === '' ? null : mb_substr($v, -4);
    }

    function hr_mask($last4)
    {
        return $last4 ? '•••• ' . $last4 : '';
    }

    function hr_money($p, $currency = 'GHS')
    {
        $p = (int) $p;
        $s = number_format(abs($p) / 100, 2);   // display only
        return ($p < 0 ? '-' : '') . ($currency === 'USD' ? 'USD ' : 'GHS ') . $s;
    }
}

// ---------------------------------------------------------------------------
// Lookups
// ---------------------------------------------------------------------------

if (!function_exists('hr_lookups')) {

    function hr_contractTypes()
    {
        return ['permanent' => 'Permanent', 'fixed_term' => 'Fixed-term', 'casual' => 'Casual', 'intern' => 'Intern', 'national_service' => 'National service'];
    }

    function hr_lookups()
    {
        $depts = cdp_opsTableExists('cdb_departments') ? cdp_opsQ("SELECT id, name FROM cdb_departments ORDER BY name") : [];
        $branches = array_map(function ($b) {
            return ['id' => (int) $b->id, 'name' => $b->name, 'code' => $b->code, 'country' => $b->country_name, 'currency' => $b->currency ?: 'GHS', 'type' => $b->type];
        }, cdp_staffBranches(false));
        return [
            'departments' => $depts,
            'branches' => $branches,
            'pay_groups' => cdp_opsQ("SELECT id, name, frequency, currency FROM cdb_hr_pay_groups WHERE active = 1 ORDER BY id"),
            'positions' => cdp_opsQ("SELECT id, title, department_id, headcount FROM cdb_hr_positions WHERE active = 1 ORDER BY title"),
            'contract_types' => hr_contractTypes(),
            'leave_types' => cdp_opsQ("SELECT id, code, name, paid, gender FROM cdb_hr_leave_types WHERE active = 1 ORDER BY id"),
            'elements' => cdp_opsQ("SELECT id, code, name, kind, category, calc, recurring FROM cdb_hr_pay_elements WHERE active = 1 ORDER BY kind, priority"),
            'staff' => array_map(function ($r) { return ['id' => (int) $r->user_id, 'name' => $r->name]; },
                cdp_opsQ("SELECT e.user_id, TRIM(CONCAT(COALESCE(u.fname,''),' ',COALESCE(u.lname,''))) name FROM cdb_hr_employees e JOIN cdb_users u ON u.id = e.user_id WHERE e.status <> 'exited' ORDER BY u.fname")),
            'momo_providers' => ['mtn' => 'MTN MoMo', 'telecel' => 'Telecel Cash', 'at' => 'AT Money'],
        ];
    }
}

// ---------------------------------------------------------------------------
// Employees
// ---------------------------------------------------------------------------

if (!function_exists('hr_backfill')) {

    /** Staff role ids: every active role ranked staff/driver or above, agencies excluded. */
    function hr_staffRoleIds()
    {
        $ids = [];
        foreach (cdp_roleFlagsMap() as $id => $r) {
            if (!empty($r->is_agency)) {
                continue;
            }
            if (cdp_roleRankById($id) >= 1 && (int) $id !== 6) {
                $ids[] = (int) $id;
            }
        }
        if (!$ids) {
            $ids = [9, 2, 4, 3];
        }
        return $ids;
    }

    function hr_nextEmployeeNo()
    {
        $prefix = hr_setting('employee_no_prefix');
        $digits = max(3, (int) hr_setting('employee_no_digits'));
        $n = (int) cdp_opsVal("SELECT COUNT(*) FROM cdb_hr_employees") + 1;
        do {
            $no = $prefix . str_pad((string) $n, $digits, '0', STR_PAD_LEFT);
            $n++;
        } while ((int) cdp_opsVal("SELECT COUNT(*) FROM cdb_hr_employees WHERE employee_no = :n", [':n' => $no]) > 0);
        return $no;
    }

    /**
     * Brings every existing staff account into HR. Idempotent: only accounts
     * without an HR row are added; existing rows are never overwritten.
     * Employee number, hire date and home branch come from the Staff &
     * Branches profile when there is one.
     */
    function hr_backfill()
    {
        $ids = implode(',', array_map('intval', hr_staffRoleIds()));
        $hasProfiles = cdp_opsTableExists('cdb_staff_profiles');
        $rows = cdp_opsQ("SELECT u.id, u.gender, u.created, u.active" . ($hasProfiles ? ", p.employee_no, p.hire_date, p.home_branch_id, p.status pstatus" : '') . "
                          FROM cdb_users u " . ($hasProfiles ? "LEFT JOIN cdb_staff_profiles p ON p.user_id = u.id" : '') . "
                          WHERE u.userlevel IN ($ids) AND NOT EXISTS (SELECT 1 FROM cdb_hr_employees e WHERE e.user_id = u.id)");
        $added = 0;
        $defaultGroup = (int) hr_setting('default_pay_group') ?: null;
        foreach ($rows as $r) {
            $no = !empty($r->employee_no) && (int) cdp_opsVal("SELECT COUNT(*) FROM cdb_hr_employees WHERE employee_no = :n", [':n' => $r->employee_no]) === 0
                ? (string) $r->employee_no : hr_nextEmployeeNo();
            $dept = cdp_opsTableExists('cdb_department_members') ? (int) cdp_opsVal("SELECT department_id FROM cdb_department_members WHERE user_id = :u ORDER BY id LIMIT 1", [':u' => $r->id]) : 0;
            $g = strtolower((string) $r->gender);
            $res = cdp_opsX("INSERT IGNORE INTO cdb_hr_employees (user_id, employee_no, gender, hire_date, branch_id, department_id, pay_group_id, status, created_at, updated_at)
                             VALUES (:u, :no, :g, :h, :b, :d, :pg, :s, :n, :n)", [
                ':u' => (int) $r->id, ':no' => $no, ':g' => in_array($g, ['male', 'female'], true) ? $g : null,
                ':h' => !empty($r->hire_date) ? $r->hire_date : ($r->created ? substr((string) $r->created, 0, 10) : null),
                ':b' => !empty($r->home_branch_id) ? (int) $r->home_branch_id : null, ':d' => $dept ?: null, ':pg' => $defaultGroup,
                ':s' => ((int) $r->active === 1 && ($r->pstatus ?? 'active') !== 'inactive') ? 'active' : 'suspended', ':n' => hr_now()]);
            if ($res['ok'] && $res['rows'] > 0) {
                $added++;
                cdp_opsX("INSERT INTO cdb_hr_history (user_id, kind, effective_date, new_value, note, created_by, created_at) VALUES (:u, 'hire', :d, NULL, 'Brought into HR from the existing staff account', :by, :n)",
                    [':u' => (int) $r->id, ':d' => !empty($r->hire_date) ? $r->hire_date : hr_today(), ':by' => hr_uid() ?: null, ':n' => hr_now()]);
            }
        }
        if ($added) {
            hr_audit('employees', 'create', "Backfill: {$added} existing staff accounts added to HR", 'hr_employee', null);
        }
        return ['ok' => true, 'added' => $added];
    }

    function hr_employeeSql()
    {
        return "SELECT e.*, u.username, u.email, u.phone, u.fname, u.lname, u.avatar, u.userlevel, u.active account_active,
                       TRIM(CONCAT(COALESCE(u.fname,''),' ',COALESCE(u.lname,''))) name,
                       d.name department_name, b.name branch_name, b.code branch_code, c.name country_name, c.currency branch_currency,
                       TRIM(CONCAT(COALESCE(m.fname,''),' ',COALESCE(m.lname,''))) manager_name, pg.name pay_group_name, r.role_name
                FROM cdb_hr_employees e JOIN cdb_users u ON u.id = e.user_id
                LEFT JOIN cdb_departments d ON d.id = e.department_id
                LEFT JOIN cdb_staff_branches b ON b.id = e.branch_id LEFT JOIN cdb_staff_countries c ON c.id = b.country_id
                LEFT JOIN cdb_users m ON m.id = e.line_manager_id LEFT JOIN cdb_hr_pay_groups pg ON pg.id = e.pay_group_id
                LEFT JOIN cdb_user_roles r ON r.role_id = u.userlevel";
    }

    /** Public view of an employee row; sensitive values masked unless $reveal. */
    function hr_present($e, $reveal = false)
    {
        $a = (array) $e;
        $sens = hr_can('salary_view_sensitive');
        $own = (int) $a['user_id'] === hr_uid();
        foreach (['ghana_card' => 'ghana_card_last4', 'ssnit_no' => 'ssnit_last4', 'account_no' => 'account_last4', 'momo_no' => 'momo_last4'] as $f => $l4) {
            $a[$f] = ($reveal && $sens) ? hr_decrypt($a[$f . '_enc'] ?? '') : hr_mask($a[$l4] ?? '');
            unset($a[$f . '_enc']);
        }
        $showPay = $sens || $own;
        foreach (['basic_salary', 'hourly_rate', 'daily_rate'] as $f) {
            $a[$f . '_display'] = $showPay ? hr_fromPesewas($a[$f] ?? 0) : null;
            if (!$showPay) {
                $a[$f] = null;
            }
        }
        foreach (['next_of_kin', 'emergency_contact', 'beneficiaries'] as $f) {
            $a[$f] = cdp_opsDecode($a[$f] ?? '', []);
        }
        $a['can_see_pay'] = $showPay;
        return $a;
    }

    function hr_employees(array $f = [])
    {
        $w = ['1=1'];
        $b = [];
        if (!empty($f['q'])) {
            $w[] = "(u.fname LIKE :q OR u.lname LIKE :q OR u.email LIKE :q OR e.employee_no LIKE :q OR e.job_title LIKE :q)";
            $b[':q'] = '%' . $f['q'] . '%';
        }
        foreach (['department_id', 'branch_id', 'pay_group_id', 'line_manager_id'] as $k) {
            if (!empty($f[$k])) {
                $w[] = "e.$k = :$k";
                $b[":$k"] = (int) $f[$k];
            }
        }
        foreach (['status', 'pay_type', 'contract_type'] as $k) {
            if (!empty($f[$k])) {
                $w[] = "e.$k = :$k";
                $b[":$k"] = (string) $f[$k];
            }
        }
        $rows = cdp_opsQ(hr_employeeSql() . ' WHERE ' . implode(' AND ', $w) . ' ORDER BY u.fname, u.lname', $b);
        return array_map(function ($r) { return hr_present($r, false); }, $rows);
    }

    function hr_employeeRow($userId)
    {
        return cdp_opsOne(hr_employeeSql() . ' WHERE e.user_id = :u', [':u' => (int) $userId]);
    }

    function hr_employee($userId, $reveal = false)
    {
        $r = hr_employeeRow($userId);
        if (!$r) {
            return null;
        }
        if ($reveal && hr_can('salary_view_sensitive')) {
            hr_audit('employees', 'view', 'Viewed sensitive details of ' . $r->name, 'hr_employee', $userId);
        }
        $a = hr_present($r, $reveal);
        $a['elements'] = cdp_opsQ("SELECT ee.*, el.code, el.name, el.kind FROM cdb_hr_employee_elements ee JOIN cdb_hr_pay_elements el ON el.id = ee.element_id
                                   WHERE ee.user_id = :u AND (ee.effective_to IS NULL OR ee.effective_to >= CURDATE()) ORDER BY el.kind, el.priority", [':u' => (int) $userId]);
        if (!$a['can_see_pay']) {
            foreach ($a['elements'] as $el) {
                $el->amount = null;
            }
        }
        $a['history'] = cdp_opsQ("SELECT h.*, TRIM(CONCAT(COALESCE(u.fname,''),' ',COALESCE(u.lname,''))) by_name FROM cdb_hr_history h LEFT JOIN cdb_users u ON u.id = h.created_by
                                  WHERE h.user_id = :u ORDER BY h.effective_date DESC, h.id DESC LIMIT 100", [':u' => (int) $userId]);
        if (!$a['can_see_pay']) {
            foreach ($a['history'] as $h) {
                if (in_array($h->kind, ['salary', 'rate'], true)) {
                    $h->old_value = $h->new_value = null;
                }
            }
        }
        $a['documents'] = cdp_opsQ("SELECT * FROM cdb_hr_documents WHERE user_id = :u ORDER BY created_at DESC", [':u' => (int) $userId]);
        $a['pending_changes'] = cdp_opsQ("SELECT id, kind, summary, status, created_at FROM cdb_hr_change_requests WHERE user_id = :u AND status = 'pending'", [':u' => (int) $userId]);
        return $a;
    }

    function hr_date($v)
    {
        $v = trim((string) $v);
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? $v : null;
    }

    function hr_history($userId, $kind, $date, $old, $new, $note = '')
    {
        cdp_opsX("INSERT INTO cdb_hr_history (user_id, kind, effective_date, old_value, new_value, note, created_by, created_at) VALUES (:u, :k, :d, :o, :nv, :note, :by, :n)", [
            ':u' => (int) $userId, ':k' => $kind, ':d' => $date ?: hr_today(), ':o' => $old === null ? null : cdp_opsJson($old), ':nv' => $new === null ? null : cdp_opsJson($new),
            ':note' => mb_substr((string) $note, 0, 255), ':by' => hr_uid() ?: null, ':n' => hr_now()]);
    }

    /**
     * Saves the non-sensitive profile. Salary and payment fields go through
     * hr_proposeSalary() / hr_proposePayment() so a second person approves.
     */
    function hr_employeeSave($userId, array $in)
    {
        $userId = (int) $userId;
        $cur = hr_employeeRow($userId);
        if (!$cur) {
            return ['ok' => false, 'error' => 'Employee not found.'];
        }
        $map = [
            'employee_no' => 's30', 'tier2_trustee' => 's120', 'date_of_birth' => 'date', 'gender' => 'enum:male,female,',
            'marital_status' => 'enum:single,married,divorced,widowed,', 'dependants' => 'int', 'children' => 'int', 'aged_dependants' => 'int', 'disabled' => 'bool',
            'hire_date' => 'date', 'confirmation_date' => 'date', 'probation_end' => 'date', 'contract_type' => 'enum:' . implode(',', array_keys(hr_contractTypes())),
            'contract_end' => 'date', 'grade' => 's20', 'step' => 's10', 'job_title' => 's120', 'position_id' => 'id', 'department_id' => 'id', 'branch_id' => 'id',
            'cost_centre' => 's40', 'line_manager_id' => 'id', 'work_location' => 's120', 'residency' => 'enum:resident,non_resident', 'is_junior' => 'bool',
            'ssnit_exempt' => 'bool', 'pay_group_id' => 'id', 'pay_type' => 'enum:salary,hourly,daily', 'salary_currency' => 'enum:GHS,USD',
            'tier3_employee_bp' => 'pct', 'tier3_employer_bp' => 'pct', 'status' => 'enum:active,suspended,exited', 'exit_date' => 'date', 'exit_reason' => 's190',
        ];
        $set = [];
        $bind = [':u' => $userId];
        $changes = [];
        foreach ($map as $k => $type) {
            if (!array_key_exists($k, $in)) {
                continue;
            }
            $v = $in[$k];
            if ($type === 'date') {
                $v = hr_date($v);
            } elseif ($type === 'int') {
                $v = max(0, (int) $v);
            } elseif ($type === 'bool') {
                $v = in_array((string) $v, ['1', 'true', 'on'], true) ? 1 : 0;
            } elseif ($type === 'id') {
                $v = (int) $v ?: null;
            } elseif ($type === 'pct') {
                $v = max(0, min(10000, hr_pctToBp($v)));
            } elseif (strpos($type, 'enum:') === 0) {
                $v = (string) $v;
                if (!in_array($v, explode(',', substr($type, 5)), true)) {
                    continue;
                }
                $v = $v === '' ? null : $v;
            } else {
                $v = trim((string) $v);
                $v = $v === '' ? null : mb_substr($v, 0, (int) substr($type, 1));
            }
            if ($k === 'line_manager_id' && $v === $userId) {
                return ['ok' => false, 'errors' => ['line_manager_id' => 'An employee cannot be their own line manager.']];
            }
            if ($k === 'employee_no' && $v !== null && (int) cdp_opsVal("SELECT COUNT(*) FROM cdb_hr_employees WHERE employee_no = :n AND user_id <> :u", [':n' => $v, ':u' => $userId]) > 0) {
                return ['ok' => false, 'errors' => ['employee_no' => 'This employee number is already used.']];
            }
            if ((string) $cur->$k !== (string) $v) {
                $changes[$k] = ['old' => $cur->$k, 'new' => $v];
                $set[] = "$k = :$k";
                $bind[":$k"] = $v;
            }
        }
        foreach (['next_of_kin', 'emergency_contact', 'beneficiaries'] as $k) {
            if (array_key_exists($k, $in)) {
                $val = is_array($in[$k]) ? $in[$k] : cdp_opsDecode($in[$k], []);
                $set[] = "$k = :$k";
                $bind[":$k"] = cdp_opsJson($val);
            }
        }
        // Ghana Card / SSNIT numbers: encrypted, saved directly (identity, not money)
        foreach (['ghana_card' => 'ghana_card_last4', 'ssnit_no' => 'ssnit_last4'] as $f => $l4) {
            if (isset($in[$f]) && trim((string) $in[$f]) !== '' && strpos((string) $in[$f], '••••') === false) {
                $v = strtoupper(preg_replace('/\s+/', '', (string) $in[$f]));
                if ($f === 'ghana_card' && !preg_match('/^GHA-?\d{9}-?\d$/', $v)) {
                    return ['ok' => false, 'errors' => ['ghana_card' => 'Ghana Card PIN looks like GHA-123456789-0.']];
                }
                $set[] = "{$f}_enc = :{$f}_enc";
                $set[] = "$l4 = :$l4";
                $bind[":{$f}_enc"] = hr_encrypt($v);
                $bind[":$l4"] = hr_last4($v);
                $changes[$f] = ['old' => '••••', 'new' => '•••• ' . hr_last4($v)];
            }
        }
        if (!$set) {
            return ['ok' => true, 'message' => 'No changes.'];
        }
        $set[] = 'updated_at = :n';
        $set[] = 'updated_by = :by';
        $bind[':n'] = hr_now();
        $bind[':by'] = hr_uid() ?: null;
        $r = cdp_opsX('UPDATE cdb_hr_employees SET ' . implode(', ', $set) . ' WHERE user_id = :u', $bind);
        if (!$r['ok']) {
            return ['ok' => false, 'error' => 'Not saved: ' . $r['error']];
        }
        $eff = hr_date($in['effective_date'] ?? '') ?: hr_today();
        if (isset($changes['branch_id']) || isset($changes['department_id'])) {
            hr_history($userId, 'transfer', $eff, ['branch_id' => $cur->branch_id, 'department_id' => $cur->department_id],
                ['branch_id' => $in['branch_id'] ?? $cur->branch_id, 'department_id' => $in['department_id'] ?? $cur->department_id], (string) ($in['history_note'] ?? ''));
            // keep the Staff & Branches home branch in step
            if (isset($changes['branch_id']) && cdp_opsTableExists('cdb_staff_profiles')) {
                cdp_opsX("UPDATE cdb_staff_profiles SET home_branch_id = :b WHERE user_id = :u", [':b' => $changes['branch_id']['new'], ':u' => $userId]);
            }
        }
        if (isset($changes['job_title']) || isset($changes['grade'])) {
            hr_history($userId, !empty($in['acting']) ? 'acting' : 'promotion', $eff, ['job_title' => $cur->job_title, 'grade' => $cur->grade],
                ['job_title' => $in['job_title'] ?? $cur->job_title, 'grade' => $in['grade'] ?? $cur->grade], (string) ($in['history_note'] ?? ''));
        }
        if (isset($changes['status'])) {
            hr_history($userId, $changes['status']['new'] === 'exited' ? 'exit' : 'status', $eff, $changes['status']['old'], $changes['status']['new'], (string) ($in['exit_reason'] ?? ''));
        }
        hr_audit('employees', 'update', 'Updated HR profile of ' . $cur->name, 'hr_employee', $userId, $changes);
        return ['ok' => true, 'message' => 'Saved.', 'changed' => array_keys($changes)];
    }
}

// ---------------------------------------------------------------------------
// Second-person approvals: salary (single and bulk), payment details
// ---------------------------------------------------------------------------

if (!function_exists('hr_proposeSalary')) {

    /** $new: basic_salary, hourly_rate, daily_rate (decimal strings) and/or pay_type, salary_currency. */
    function hr_proposeSalary($userId, array $new, $effective, $reason = '', $batch = null)
    {
        $e = hr_employeeRow($userId);
        if (!$e) {
            return ['ok' => false, 'error' => 'Employee not found.'];
        }
        $payload = [];
        foreach (['basic_salary', 'hourly_rate', 'daily_rate'] as $k) {
            if (isset($new[$k]) && $new[$k] !== '' && $new[$k] !== null) {
                $p = is_int($new[$k]) ? $new[$k] : hr_toPesewas($new[$k]);
                if ($p < 0) {
                    return ['ok' => false, 'error' => 'Amounts cannot be negative.'];
                }
                if ($p !== (int) $e->$k) {
                    $payload[$k] = ['old' => (int) $e->$k, 'new' => $p];
                }
            }
        }
        foreach (['pay_type', 'salary_currency'] as $k) {
            if (!empty($new[$k]) && $new[$k] !== $e->$k) {
                $payload[$k] = ['old' => $e->$k, 'new' => (string) $new[$k]];
            }
        }
        if (!$payload) {
            return ['ok' => true, 'skipped' => true, 'message' => 'No change.'];
        }
        $effective = hr_date($effective) ?: hr_today();
        $parts = [];
        foreach ($payload as $k => $v) {
            $parts[] = str_replace('_', ' ', $k) . ': ' . (is_int($v['new']) ? hr_fromPesewas($v['old']) . ' → ' . hr_fromPesewas($v['new']) : $v['old'] . ' → ' . $v['new']);
        }
        $summary = mb_substr($e->name . ' — ' . implode('; ', $parts), 0, 255);
        if (hr_setting('salary_two_person') !== '1') {
            return hr_applySalary($userId, $payload, $effective, $reason, 'direct');
        }
        $r = cdp_opsX("INSERT INTO cdb_hr_change_requests (kind, user_id, batch_ref, payload, summary, effective_date, requested_by, created_at)
                       VALUES ('salary', :u, :b, :p, :s, :e, :by, :n)",
            [':u' => (int) $userId, ':b' => $batch, ':p' => cdp_opsJson(['changes' => $payload, 'reason' => $reason]), ':s' => $summary, ':e' => $effective, ':by' => hr_uid(), ':n' => hr_now()]);
        if ($r['ok'] && !$batch) {
            hr_audit('salary', 'request', 'Salary change proposed: ' . $summary, 'hr_change', $r['id']);
        }
        return ['ok' => $r['ok'], 'pending' => true, 'id' => $r['id'], 'message' => 'Sent for approval by a second person.'];
    }

    function hr_applySalary($userId, array $payload, $effective, $reason, $via)
    {
        $set = [];
        $bind = [':u' => (int) $userId, ':n' => hr_now()];
        $old = [];
        $new = [];
        foreach ($payload as $k => $v) {
            $set[] = "$k = :$k";
            $bind[":$k"] = $v['new'];
            $old[$k] = $v['old'];
            $new[$k] = $v['new'];
        }
        $r = cdp_opsX('UPDATE cdb_hr_employees SET ' . implode(', ', $set) . ', updated_at = :n WHERE user_id = :u', $bind);
        if ($r['ok']) {
            hr_history($userId, 'salary', $effective, $old, $new, $reason);
            hr_audit('salary', 'update', 'Salary changed for ' . cdp_opsUserName($userId) . " ($via)", 'hr_employee', $userId, $payload);
        }
        return ['ok' => $r['ok'], 'message' => 'Salary updated.'];
    }

    /**
     * Bulk salary change for a filtered group. $mode: pct (e.g. 10 = +10%),
     * amount (add GHS), set (new basic). $target: basic_salary|hourly_rate|daily_rate.
     * $preview true returns the table without saving.
     */
    function hr_bulkSalary(array $filter, $mode, $value, $target, $effective, $reason, $preview = true, $roundTo = 0)
    {
        if (!in_array($target, ['basic_salary', 'hourly_rate', 'daily_rate'], true) || !in_array($mode, ['pct', 'amount', 'set'], true)) {
            return ['ok' => false, 'error' => 'Choose what to change and how.'];
        }
        $filter['status'] = $filter['status'] ?? 'active';
        $rows = cdp_opsQ(hr_employeeSql() . ' WHERE e.status = :st' .
            (!empty($filter['department_id']) ? ' AND e.department_id = ' . (int) $filter['department_id'] : '') .
            (!empty($filter['branch_id']) ? ' AND e.branch_id = ' . (int) $filter['branch_id'] : '') .
            (!empty($filter['pay_group_id']) ? ' AND e.pay_group_id = ' . (int) $filter['pay_group_id'] : '') .
            (!empty($filter['pay_type']) ? ' AND e.pay_type = ' . cdp_opsEscSql($filter['pay_type']) : '') .
            (!empty($filter['grade']) ? ' AND e.grade = ' . cdp_opsEscSql($filter['grade']) : '') .
            (!empty($filter['user_ids']) ? ' AND e.user_id IN (' . implode(',', array_map('intval', (array) $filter['user_ids'])) . ')' : '') .
            ' ORDER BY u.fname', [':st' => $filter['status']]);
        $out = [];
        $totalOld = $totalNew = 0;
        foreach ($rows as $e) {
            $old = (int) $e->$target;
            if ($old === 0 && $mode !== 'set') {
                continue;   // e.g. hourly staff paid by branch rates have no basic to raise
            }
            if ($mode === 'pct') {
                $new = $old + hr_pctOf($old, hr_pctToBp($value));
            } elseif ($mode === 'amount') {
                $new = $old + hr_toPesewas($value);
            } else {
                $new = hr_toPesewas($value);
            }
            $roundP = hr_toPesewas($roundTo);
            if ($roundP > 0) {
                $new = (int) (intdiv($new + intdiv($roundP, 2), $roundP) * $roundP);
            }
            $new = max(0, $new);
            $totalOld += $old;
            $totalNew += $new;
            $out[] = ['user_id' => (int) $e->user_id, 'name' => $e->name, 'employee_no' => $e->employee_no, 'department' => $e->department_name, 'branch' => $e->branch_name,
                'old' => hr_fromPesewas($old), 'new' => hr_fromPesewas($new), 'diff' => hr_fromPesewas($new - $old), 'currency' => $e->salary_currency];
        }
        if ($preview) {
            return ['ok' => true, 'rows' => $out, 'count' => count($out), 'total_old' => hr_fromPesewas($totalOld), 'total_new' => hr_fromPesewas($totalNew),
                'monthly_impact' => hr_fromPesewas($totalNew - $totalOld)];
        }
        $batch = 'BULK-' . date('ymdHis');
        $n = 0;
        foreach ($out as $o) {
            if ($o['old'] === $o['new']) {
                continue;
            }
            $r = hr_proposeSalary($o['user_id'], [$target => $o['new']], $effective, $reason, $batch);
            if (!empty($r['ok']) && empty($r['skipped'])) {
                $n++;
            }
        }
        hr_audit('salary', 'request', "Bulk salary change {$batch}: {$n} employees ({$mode} {$value} on {$target})", 'hr_change_batch', $batch);
        return ['ok' => true, 'batch' => $batch, 'count' => $n, 'pending' => hr_setting('salary_two_person') === '1',
            'message' => hr_setting('salary_two_person') === '1' ? "{$n} changes sent for approval (batch {$batch})." : "{$n} salaries updated."];
    }

    function cdp_opsEscSql($v)
    {
        return "'" . str_replace(["\\", "'"], ["\\\\", "''"], (string) $v) . "'";
    }

    function hr_proposePayment($userId, array $in)
    {
        $e = hr_employeeRow($userId);
        if (!$e) {
            return ['ok' => false, 'error' => 'Employee not found.'];
        }
        $method = (string) ($in['pay_method'] ?? $e->pay_method);
        if (!in_array($method, ['bank', 'momo', 'cash'], true)) {
            return ['ok' => false, 'errors' => ['pay_method' => 'Choose bank, mobile money or cash.']];
        }
        $p = ['pay_method' => $method];
        if ($method === 'bank') {
            $acct = preg_replace('/\s+/', '', (string) ($in['account_no'] ?? ''));
            if ($acct === '' || !preg_match('/^\d{6,20}$/', $acct)) {
                return ['ok' => false, 'errors' => ['account_no' => 'Enter the account number (digits only).']];
            }
            if (trim((string) ($in['bank_name'] ?? '')) === '') {
                return ['ok' => false, 'errors' => ['bank_name' => 'Enter the bank.']];
            }
            $p += ['bank_name' => mb_substr(trim($in['bank_name']), 0, 80), 'bank_branch' => mb_substr(trim((string) ($in['bank_branch'] ?? '')), 0, 80),
                'bank_sort_code' => mb_substr(trim((string) ($in['bank_sort_code'] ?? '')), 0, 20), 'account_name' => mb_substr(trim((string) ($in['account_name'] ?? $e->name)), 0, 120),
                'account_no' => $acct];
        } elseif ($method === 'momo') {
            $w = preg_replace('/\D+/', '', (string) ($in['momo_no'] ?? ''));
            if (!preg_match('/^0\d{9}$|^233\d{9}$/', $w)) {
                return ['ok' => false, 'errors' => ['momo_no' => 'Enter a Ghana mobile number, e.g. 0244123456.']];
            }
            if (!in_array((string) ($in['momo_provider'] ?? ''), ['mtn', 'telecel', 'at'], true)) {
                return ['ok' => false, 'errors' => ['momo_provider' => 'Choose the provider.']];
            }
            $p += ['momo_provider' => $in['momo_provider'], 'momo_no' => $w, 'account_name' => mb_substr(trim((string) ($in['account_name'] ?? $e->name)), 0, 120)];
        }
        $summary = $e->name . ' — ' . ($method === 'bank' ? $p['bank_name'] . ' •••• ' . hr_last4($p['account_no']) : ($method === 'momo' ? strtoupper($p['momo_provider']) . ' •••• ' . hr_last4($p['momo_no']) : 'cash'));
        if (hr_setting('payment_two_person') !== '1') {
            return hr_applyPayment($userId, $p, 'direct');
        }
        cdp_opsX("UPDATE cdb_hr_change_requests SET status = 'superseded' WHERE user_id = :u AND kind = 'payment' AND status = 'pending'", [':u' => (int) $userId]);
        $r = cdp_opsX("INSERT INTO cdb_hr_change_requests (kind, user_id, payload, summary, requested_by, created_at) VALUES ('payment', :u, :p, :s, :by, :n)",
            [':u' => (int) $userId, ':p' => hr_encrypt(cdp_opsJson($p)), ':s' => mb_substr($summary, 0, 255), ':by' => hr_uid(), ':n' => hr_now()]);
        hr_audit('payment', 'request', 'Payment details change proposed: ' . $summary, 'hr_change', $r['id']);
        return ['ok' => $r['ok'], 'pending' => true, 'message' => 'Payment details sent for approval by a second person.'];
    }

    function hr_applyPayment($userId, array $p, $via)
    {
        $set = ['pay_method = :m'];
        $b = [':u' => (int) $userId, ':m' => $p['pay_method'], ':n' => hr_now()];
        foreach (['bank_name', 'bank_branch', 'bank_sort_code', 'account_name', 'momo_provider'] as $k) {
            if (array_key_exists($k, $p)) {
                $set[] = "$k = :$k";
                $b[":$k"] = $p[$k];
            }
        }
        if (!empty($p['account_no'])) {
            $set[] = 'account_no_enc = :a, account_last4 = :a4';
            $b[':a'] = hr_encrypt($p['account_no']);
            $b[':a4'] = hr_last4($p['account_no']);
        }
        if (!empty($p['momo_no'])) {
            $set[] = 'momo_no_enc = :w, momo_last4 = :w4';
            $b[':w'] = hr_encrypt($p['momo_no']);
            $b[':w4'] = hr_last4($p['momo_no']);
        }
        $r = cdp_opsX('UPDATE cdb_hr_employees SET ' . implode(', ', $set) . ', updated_at = :n WHERE user_id = :u', $b);
        hr_audit('payment', 'update', 'Payment details changed for ' . cdp_opsUserName($userId) . " ($via)", 'hr_employee', $userId,
            ['pay_method' => $p['pay_method'], 'account' => isset($p['account_no']) ? '•••• ' . hr_last4($p['account_no']) : (isset($p['momo_no']) ? '•••• ' . hr_last4($p['momo_no']) : '')]);
        return ['ok' => $r['ok'], 'message' => 'Payment details updated.'];
    }

    function hr_changeRequests($status = 'pending', $kind = '')
    {
        $rows = cdp_opsQ("SELECT c.id, c.kind, c.user_id, c.batch_ref, c.summary, c.effective_date, c.status, c.requested_by, c.decided_by, c.decided_at, c.decision_note, c.created_at,
                                 TRIM(CONCAT(COALESCE(r.fname,''),' ',COALESCE(r.lname,''))) requested_name, TRIM(CONCAT(COALESCE(d.fname,''),' ',COALESCE(d.lname,''))) decided_name
                          FROM cdb_hr_change_requests c LEFT JOIN cdb_users r ON r.id = c.requested_by LEFT JOIN cdb_users d ON d.id = c.decided_by
                          WHERE (:s = '' OR c.status = :s) AND (:k = '' OR c.kind = :k) ORDER BY c.created_at DESC LIMIT 300", [':s' => $status, ':k' => $kind]);
        $sens = hr_can('salary_view_sensitive');
        foreach ($rows as $r) {
            $r->mine = (int) $r->requested_by === hr_uid();
            if (!$sens && $r->kind === 'salary') {
                $r->summary = cdp_opsUserName($r->user_id) . ' — salary change';
            }
        }
        return $rows;
    }

    function hr_decideChange($id, $approve, $note = '')
    {
        $c = cdp_opsOne("SELECT * FROM cdb_hr_change_requests WHERE id = :id", [':id' => (int) $id]);
        if (!$c || $c->status !== 'pending') {
            return ['ok' => false, 'error' => 'This request is no longer pending.'];
        }
        if ((int) $c->requested_by === hr_uid()) {
            return ['ok' => false, 'error' => 'A second person must approve: you proposed this change.'];
        }
        $status = $approve ? 'approved' : 'rejected';
        $u = cdp_opsX("UPDATE cdb_hr_change_requests SET status = :s, decided_by = :by, decided_at = :n, decision_note = :note WHERE id = :id AND status = 'pending'",
            [':s' => $status, ':by' => hr_uid(), ':n' => hr_now(), ':note' => mb_substr((string) $note, 0, 255), ':id' => (int) $id]);
        if (!$u['ok'] || $u['rows'] === 0) {
            return ['ok' => false, 'error' => 'Already decided.'];
        }
        if ($approve) {
            if ($c->kind === 'salary') {
                $p = cdp_opsDecode($c->payload, []);
                hr_applySalary($c->user_id, (array) ($p['changes'] ?? []), $c->effective_date, (string) ($p['reason'] ?? ''), 'approved #' . $c->id);
            } elseif ($c->kind === 'payment') {
                hr_applyPayment($c->user_id, cdp_opsDecode(hr_decrypt($c->payload), []), 'approved #' . $c->id);
            } elseif ($c->kind === 'profile') {
                $p = cdp_opsDecode($c->payload, []);
                hr_employeeSave($c->user_id, $p);
            }
        }
        hr_audit($c->kind, $approve ? 'approve' : 'reject', ucfirst($c->kind) . " change #{$c->id} {$status}: " . $c->summary, 'hr_change', $c->id);
        return ['ok' => true, 'message' => $approve ? 'Approved and applied.' : 'Rejected.'];
    }

    function hr_decideBatch($batch, $approve, $note = '')
    {
        $ids = cdp_opsQ("SELECT id FROM cdb_hr_change_requests WHERE batch_ref = :b AND status = 'pending'", [':b' => (string) $batch]);
        $ok = 0;
        $err = '';
        foreach ($ids as $r) {
            $x = hr_decideChange($r->id, $approve, $note);
            $x['ok'] ? $ok++ : ($err = $x['error']);
        }
        return ['ok' => $ok > 0, 'count' => $ok, 'error' => $err ?: 'Nothing to decide.', 'message' => "{$ok} changes " . ($approve ? 'approved' : 'rejected') . '.'];
    }
}

// ---------------------------------------------------------------------------
// Bulk import (CSV / XLSX rows as arrays)
// ---------------------------------------------------------------------------

if (!function_exists('hr_import')) {

    function hr_importColumns()
    {
        return ['employee_no', 'email', 'job_title', 'department', 'branch_code', 'contract_type', 'hire_date', 'date_of_birth', 'gender', 'marital_status',
            'children', 'residency', 'pay_type', 'basic_salary', 'hourly_rate', 'daily_rate', 'salary_currency', 'ghana_card', 'ssnit_no', 'tier2_trustee', 'cost_centre', 'grade'];
    }

    /** Parse an uploaded CSV into rows of assoc arrays using the header line. */
    function hr_parseCsv($path)
    {
        $fh = fopen($path, 'r');
        if (!$fh) {
            return [];
        }
        $head = null;
        $rows = [];
        while (($line = fgetcsv($fh)) !== false) {
            if ($head === null) {
                $head = array_map(function ($h) { return strtolower(trim(preg_replace('/^\xEF\xBB\xBF/', '', (string) $h))); }, $line);
                continue;
            }
            if (count(array_filter($line, function ($x) { return trim((string) $x) !== ''; })) === 0) {
                continue;
            }
            $rows[] = array_combine($head, array_pad(array_slice($line, 0, count($head)), count($head), ''));
        }
        fclose($fh);
        return $rows;
    }

    /** Validates every row first; with $commit only error-free rows are saved. Salary fields become approval requests. */
    function hr_import(array $rows, $commit = false)
    {
        $depts = [];
        foreach (cdp_opsQ("SELECT id, name FROM cdb_departments") as $d) {
            $depts[strtolower($d->name)] = (int) $d->id;
        }
        $branches = [];
        foreach (cdp_opsQ("SELECT id, code FROM cdb_staff_branches") as $b) {
            $branches[strtoupper($b->code)] = (int) $b->id;
        }
        $report = [];
        $saved = 0;
        $batch = 'IMPORT-' . date('ymdHis');
        foreach ($rows as $i => $row) {
            $line = $i + 2;
            $errs = [];
            $uid = 0;
            if (!empty($row['employee_no'])) {
                $uid = (int) cdp_opsVal("SELECT user_id FROM cdb_hr_employees WHERE employee_no = :n", [':n' => trim($row['employee_no'])]);
            }
            if (!$uid && !empty($row['email'])) {
                $uid = (int) cdp_opsVal("SELECT e.user_id FROM cdb_hr_employees e JOIN cdb_users u ON u.id = e.user_id WHERE u.email = :m", [':m' => trim($row['email'])]);
            }
            if (!$uid) {
                $errs[] = 'No HR employee with this employee_no or email (add the staff account first).';
            }
            $upd = [];
            foreach (['job_title', 'contract_type', 'gender', 'marital_status', 'residency', 'pay_type', 'tier2_trustee', 'cost_centre', 'grade', 'ghana_card', 'ssnit_no'] as $k) {
                if (isset($row[$k]) && trim($row[$k]) !== '') {
                    $upd[$k] = strtolower(trim($row[$k]));
                    if (in_array($k, ['job_title', 'tier2_trustee', 'cost_centre', 'grade', 'ghana_card', 'ssnit_no'], true)) {
                        $upd[$k] = trim($row[$k]);
                    }
                }
            }
            if (isset($upd['contract_type']) && !isset(hr_contractTypes()[$upd['contract_type']])) {
                $errs[] = 'contract_type must be one of ' . implode(', ', array_keys(hr_contractTypes()));
            }
            if (isset($upd['pay_type']) && !in_array($upd['pay_type'], ['salary', 'hourly', 'daily'], true)) {
                $errs[] = 'pay_type must be salary, hourly or daily';
            }
            if (isset($upd['residency']) && !in_array($upd['residency'], ['resident', 'non_resident'], true)) {
                $errs[] = 'residency must be resident or non_resident';
            }
            foreach (['hire_date', 'date_of_birth'] as $k) {
                if (!empty($row[$k])) {
                    $d = hr_date($row[$k]);
                    $d ? $upd[$k] = $d : $errs[] = "$k must be YYYY-MM-DD";
                }
            }
            if (isset($row['children']) && $row['children'] !== '') {
                ctype_digit(trim($row['children'])) ? $upd['children'] = (int) $row['children'] : $errs[] = 'children must be a whole number';
            }
            if (!empty($row['department'])) {
                isset($depts[strtolower(trim($row['department']))]) ? $upd['department_id'] = $depts[strtolower(trim($row['department']))] : $errs[] = 'Unknown department "' . $row['department'] . '"';
            }
            if (!empty($row['branch_code'])) {
                isset($branches[strtoupper(trim($row['branch_code']))]) ? $upd['branch_id'] = $branches[strtoupper(trim($row['branch_code']))] : $errs[] = 'Unknown branch code "' . $row['branch_code'] . '"';
            }
            $sal = [];
            foreach (['basic_salary', 'hourly_rate', 'daily_rate'] as $k) {
                if (isset($row[$k]) && trim($row[$k]) !== '') {
                    preg_match('/^\d+(\.\d{1,2})?$/', str_replace(',', '', trim($row[$k]))) ? $sal[$k] = str_replace(',', '', trim($row[$k])) : $errs[] = "$k must be an amount like 2500.00";
                }
            }
            if (!empty($row['salary_currency'])) {
                in_array(strtoupper($row['salary_currency']), ['GHS', 'USD'], true) ? $sal['salary_currency'] = strtoupper($row['salary_currency']) : $errs[] = 'salary_currency must be GHS or USD';
            }
            if ($commit && !$errs) {
                if ($upd) {
                    $res = hr_employeeSave($uid, $upd);
                    if (empty($res['ok'])) {
                        $errs[] = $res['error'] ?? implode('; ', (array) ($res['errors'] ?? []));
                    }
                }
                if (!$errs && $sal) {
                    hr_proposeSalary($uid, $sal, hr_today(), 'Bulk import', $batch);
                }
                if (!$errs) {
                    $saved++;
                }
            }
            $report[] = ['line' => $line, 'employee' => $uid ? cdp_opsUserName($uid) : ($row['employee_no'] ?? $row['email'] ?? ''), 'ok' => !$errs, 'errors' => $errs,
                'fields' => array_keys($upd + $sal)];
        }
        if ($commit) {
            hr_audit('employees', 'import', "Bulk HR import: {$saved} of " . count($rows) . ' rows saved', 'hr_import', $batch);
        }
        return ['ok' => true, 'rows' => $report, 'valid' => count(array_filter($report, function ($r) { return $r['ok']; })), 'total' => count($report), 'saved' => $saved, 'batch' => $batch];
    }
}

// ---------------------------------------------------------------------------
// Branch hourly rates and timesheets
// ---------------------------------------------------------------------------

if (!function_exists('hr_branchRates')) {

    function hr_branchRates()
    {
        return cdp_opsQ("SELECT r.*, b.name branch_name, b.code branch_code, c.name country_name,
                                CASE WHEN r.user_id = 0 THEN 'All staff at branch' ELSE TRIM(CONCAT(COALESCE(u.fname,''),' ',COALESCE(u.lname,''))) END staff_name
                         FROM cdb_hr_branch_rates r JOIN cdb_staff_branches b ON b.id = r.branch_id LEFT JOIN cdb_staff_countries c ON c.id = b.country_id
                         LEFT JOIN cdb_users u ON u.id = r.user_id ORDER BY b.name, r.user_id, r.effective_from DESC");
    }

    function hr_saveBranchRate(array $in)
    {
        $branch = (int) ($in['branch_id'] ?? 0);
        $rate = hr_toPesewas($in['hourly_rate'] ?? '');
        $from = hr_date($in['effective_from'] ?? '') ?: hr_today();
        if ($branch <= 0 || !cdp_opsOne("SELECT id FROM cdb_staff_branches WHERE id = :b", [':b' => $branch])) {
            return ['ok' => false, 'errors' => ['branch_id' => 'Choose the branch or office.']];
        }
        if ($rate <= 0) {
            return ['ok' => false, 'errors' => ['hourly_rate' => 'Enter the rate per hour.']];
        }
        $uid = (int) ($in['user_id'] ?? 0);
        $cur = strtoupper((string) ($in['currency'] ?? 'GHS'));
        $cur = in_array($cur, ['GHS', 'USD'], true) ? $cur : 'GHS';
        $mult = hr_pctToBp(($in['overtime_multiplier'] ?? '') !== '' ? $in['overtime_multiplier'] : hr_setting('default_ot_multiplier')) * 100;
        $wk = hr_pctToBp(($in['weekend_multiplier'] ?? '') !== '' ? $in['weekend_multiplier'] : hr_setting('weekend_multiplier')) * 100;
        $id = (int) ($in['id'] ?? 0);
        $b = [':b' => $branch, ':u' => $uid, ':j' => mb_substr(trim((string) ($in['job_title'] ?? '')), 0, 120) ?: null, ':r' => $rate, ':c' => $cur, ':m' => $mult, ':w' => $wk,
            ':f' => $from, ':t' => hr_date($in['effective_to'] ?? ''), ':a' => isset($in['active']) ? (int) !empty($in['active']) : 1, ':note' => mb_substr((string) ($in['note'] ?? ''), 0, 190)];
        if ($id) {
            $old = cdp_opsOne("SELECT * FROM cdb_hr_branch_rates WHERE id = :id", [':id' => $id]);
            $b[':id'] = $id;
            $r = cdp_opsX("UPDATE cdb_hr_branch_rates SET branch_id=:b, user_id=:u, job_title=:j, hourly_rate=:r, currency=:c, overtime_multiplier_bp=:m, weekend_multiplier_bp=:w,
                           effective_from=:f, effective_to=:t, active=:a, note=:note WHERE id=:id", $b);
        } else {
            // close the previous open rate for the same branch / person
            cdp_opsX("UPDATE cdb_hr_branch_rates SET effective_to = DATE_SUB(:f, INTERVAL 1 DAY) WHERE branch_id = :b AND user_id = :u AND effective_to IS NULL AND effective_from < :f",
                [':f' => $from, ':b' => $branch, ':u' => $uid]);
            $b[':by'] = hr_uid();
            $b[':n'] = hr_now();
            $r = cdp_opsX("INSERT INTO cdb_hr_branch_rates (branch_id, user_id, job_title, hourly_rate, currency, overtime_multiplier_bp, weekend_multiplier_bp, effective_from, effective_to, active, note, created_by, created_at)
                           VALUES (:b,:u,:j,:r,:c,:m,:w,:f,:t,:a,:note,:by,:n)", $b);
            $id = $r['id'];
            $old = null;
        }
        if ($uid) {
            hr_history($uid, 'rate', $from, $old ? ['hourly_rate' => (int) $old->hourly_rate, 'branch_id' => (int) $old->branch_id] : null,
                ['hourly_rate' => $rate, 'currency' => $cur, 'branch_id' => $branch], 'Branch hourly rate');
            // assigning a person to a branch rate also gives them branch access in Staff & Branches
            cdp_opsX("INSERT IGNORE INTO cdb_staff_branch_access (user_id, branch_id) VALUES (:u, :b)", [':u' => $uid, ':b' => $branch]);
        }
        hr_audit('rates', $old ? 'update' : 'create', 'Hourly rate ' . hr_fromPesewas($rate) . " $cur/h at branch #{$branch}" . ($uid ? ' for ' . cdp_opsUserName($uid) : ' (all staff)'), 'hr_branch_rate', $id,
            ['hourly_rate' => ['old' => $old ? (int) $old->hourly_rate : null, 'new' => $rate]]);
        return ['ok' => $r['ok'], 'id' => $id, 'message' => 'Rate saved.'];
    }

    /** Rate for a person at a branch on a date: [rate pesewas, currency, ot bp, source]. */
    function hr_rateFor($userId, $branchId, $date, $emp = null)
    {
        $emp = $emp ?: hr_employeeRow($userId);
        $pick = function ($uid) use ($branchId, $date) {
            return cdp_opsOne("SELECT * FROM cdb_hr_branch_rates WHERE branch_id = :b AND user_id = :u AND active = 1 AND effective_from <= :d
                               AND (effective_to IS NULL OR effective_to >= :d) ORDER BY effective_from DESC LIMIT 1", [':b' => (int) $branchId, ':u' => (int) $uid, ':d' => $date]);
        };
        $personal = $emp && (int) $emp->hourly_rate > 0 ? [(int) $emp->hourly_rate, $emp->salary_currency, hr_pctToBp(hr_setting('default_ot_multiplier')) * 100, 'personal'] : null;
        if (hr_setting('rate_precedence') === 'personal_first' && $personal) {
            return $personal;
        }
        $r = $branchId ? ($pick($userId) ?: $pick(0)) : null;
        if ($r) {
            return [(int) $r->hourly_rate, $r->currency, (int) $r->overtime_multiplier_bp, (int) $r->user_id ? 'branch_personal' : 'branch'];
        }
        return $personal ?: [0, 'GHS', 15000, 'none'];
    }

    /** Copies clocked shifts (check-in and check-out) into timesheets once. */
    function hr_syncShifts($from, $to)
    {
        if (!cdp_opsTableExists('cdb_staff_shifts') || hr_setting('hours_source') === 'timesheets') {
            return 0;
        }
        $limit = (int) round((float) hr_setting('overtime_after_hours') * 100);
        $status = hr_setting('auto_approve_shift_hours') === '1' ? 'approved' : 'pending';
        $rows = cdp_opsQ("SELECT s.* FROM cdb_staff_shifts s WHERE s.check_in_at IS NOT NULL AND s.check_out_at IS NOT NULL AND s.shift_date BETWEEN :f AND :t
                          AND NOT EXISTS (SELECT 1 FROM cdb_hr_timesheets t WHERE t.shift_id = s.id)", [':f' => $from, ':t' => $to]);
        $n = 0;
        foreach ($rows as $s) {
            $mins = max(0, (int) floor((strtotime($s->check_out_at) - strtotime($s->check_in_at)) / 60));
            $hrs = intdiv($mins * 100 + 30, 60);
            $ot = $limit > 0 ? max(0, $hrs - $limit) : 0;
            $r = cdp_opsX("INSERT IGNORE INTO cdb_hr_timesheets (user_id, branch_id, work_date, hours, overtime_hours, source, shift_id, status, approved_at, created_at)
                           VALUES (:u, :b, :d, :h, :o, 'shift', :s, :st, :ap, :n)", [':u' => $s->user_id, ':b' => $s->branch_id, ':d' => $s->shift_date, ':h' => $hrs - $ot, ':o' => $ot,
                ':s' => $s->id, ':st' => $status, ':ap' => $status === 'approved' ? hr_now() : null, ':n' => hr_now()]);
            $n += $r['rows'];
        }
        return $n;
    }

    function hr_timesheets(array $f)
    {
        $from = hr_date($f['from'] ?? '') ?: date('Y-m-01');
        $to = hr_date($f['to'] ?? '') ?: date('Y-m-t');
        hr_syncShifts($from, $to);
        $w = 't.work_date BETWEEN :f AND :t';
        $b = [':f' => $from, ':t' => $to];
        if (!empty($f['user_id'])) {
            $w .= ' AND t.user_id = :u';
            $b[':u'] = (int) $f['user_id'];
        }
        if (!empty($f['branch_id'])) {
            $w .= ' AND t.branch_id = :b';
            $b[':b'] = (int) $f['branch_id'];
        }
        if (!empty($f['status'])) {
            $w .= ' AND t.status = :s';
            $b[':s'] = (string) $f['status'];
        }
        return cdp_opsQ("SELECT t.*, TRIM(CONCAT(COALESCE(u.fname,''),' ',COALESCE(u.lname,''))) name, br.name branch_name
                         FROM cdb_hr_timesheets t JOIN cdb_users u ON u.id = t.user_id LEFT JOIN cdb_staff_branches br ON br.id = t.branch_id
                         WHERE $w ORDER BY t.work_date DESC, u.fname LIMIT 1000", $b);
    }

    function hr_saveTimesheet(array $in, $self = false)
    {
        $uid = $self ? hr_uid() : (int) ($in['user_id'] ?? 0);
        $d = hr_date($in['work_date'] ?? '');
        $h = hr_toPesewas($in['hours'] ?? '0');
        $o = hr_toPesewas($in['overtime_hours'] ?? '0');
        if (!$uid || !$d) {
            return ['ok' => false, 'error' => 'Choose the person and the date.'];
        }
        if ($h < 0 || $o < 0 || $h + $o > 2400) {
            return ['ok' => false, 'errors' => ['hours' => 'Hours must be between 0 and 24 a day.']];
        }
        $status = (!$self && hr_can('timesheet_approve')) ? 'approved' : 'pending';
        $r = cdp_opsX("INSERT INTO cdb_hr_timesheets (user_id, branch_id, work_date, hours, overtime_hours, source, status, note, approved_by, approved_at, created_by, created_at)
                       VALUES (:u, :b, :d, :h, :o, 'manual', :s, :note, :ab, :aa, :by, :n)", [':u' => $uid, ':b' => (int) ($in['branch_id'] ?? 0) ?: null, ':d' => $d, ':h' => $h, ':o' => $o,
            ':s' => $status, ':note' => mb_substr((string) ($in['note'] ?? ''), 0, 190), ':ab' => $status === 'approved' ? hr_uid() : null, ':aa' => $status === 'approved' ? hr_now() : null,
            ':by' => hr_uid(), ':n' => hr_now()]);
        hr_audit('time', 'create', 'Timesheet ' . hr_fromPesewas($h) . ' h on ' . $d . ' for ' . cdp_opsUserName($uid), 'hr_timesheet', $r['id']);
        return ['ok' => $r['ok'], 'message' => $status === 'approved' ? 'Hours saved.' : 'Hours sent for approval.'];
    }

    function hr_decideTimesheets(array $ids, $approve)
    {
        $ids = array_filter(array_map('intval', $ids));
        if (!$ids) {
            return ['ok' => false, 'error' => 'Choose timesheets.'];
        }
        $r = cdp_opsX("UPDATE cdb_hr_timesheets SET status = :s, approved_by = :by, approved_at = :n WHERE id IN (" . implode(',', $ids) . ") AND status = 'pending' AND user_id <> :me",
            [':s' => $approve ? 'approved' : 'rejected', ':by' => hr_uid(), ':n' => hr_now(), ':me' => hr_uid()]);
        hr_audit('time', $approve ? 'approve' : 'reject', $r['rows'] . ' timesheets ' . ($approve ? 'approved' : 'rejected'), 'hr_timesheet', implode(',', $ids));
        return ['ok' => true, 'count' => $r['rows'], 'message' => $r['rows'] . ' updated (your own hours need another approver).'];
    }

    /** Approved hours per branch for a person in a period: [branch_id => [hours, ot]]. */
    function hr_hoursFor($userId, $from, $to)
    {
        $src = hr_setting('hours_source');
        $cond = $src === 'shifts' ? "AND source = 'shift'" : ($src === 'timesheets' ? "AND source <> 'shift'" : '');
        $out = [];
        foreach (cdp_opsQ("SELECT COALESCE(branch_id,0) b, SUM(hours) h, SUM(overtime_hours) o FROM cdb_hr_timesheets WHERE user_id = :u AND status = 'approved'
                           AND work_date BETWEEN :f AND :t $cond GROUP BY COALESCE(branch_id,0)", [':u' => (int) $userId, ':f' => $from, ':t' => $to]) as $r) {
            $out[(int) $r->b] = [(int) $r->h, (int) $r->o];
        }
        return $out;
    }
}

// ---------------------------------------------------------------------------
// Leave
// ---------------------------------------------------------------------------

if (!function_exists('hr_holidays')) {

    function hr_holidays($from = null, $to = null)
    {
        $rows = cdp_opsQ("SELECT holiday_date FROM cdb_hr_holidays WHERE (:f IS NULL OR holiday_date >= :f) AND (:t IS NULL OR holiday_date <= :t)", [':f' => $from, ':t' => $to]);
        return array_map(function ($r) { return $r->holiday_date; }, $rows);
    }

    function hr_leaveDays($start, $end, $calendarDays = false)
    {
        if ($calendarDays) {
            return (int) ((strtotime($end) - strtotime($start)) / 86400) + 1;
        }
        return hr_workingDays($start, $end, hr_holidays($start, $end));
    }

    /** Balances per leave type for a person and year (days, 2 decimals). */
    function hr_leaveBalances($userId, $year = null)
    {
        $year = (int) ($year ?: date('Y'));
        $e = hr_employeeRow($userId);
        if (!$e) {
            return [];
        }
        $out = [];
        $yStart = "$year-01-01";
        $yEnd = "$year-12-31";
        $today = hr_today();
        foreach (cdp_opsQ("SELECT * FROM cdb_hr_leave_types WHERE active = 1 ORDER BY id") as $t) {
            $eligible = hr_leaveEligible($t, $e);
            $ent = (float) $t->days_per_year;
            // pro-rate for joiners within the year
            if ($e->hire_date && $e->hire_date > $yStart && $e->hire_date <= $yEnd && $t->accrual !== 'none') {
                $monthsLeft = 12 - (int) date('n', strtotime($e->hire_date)) + 1;
                $ent = round($ent * $monthsLeft / 12, 2);
            }
            if ($t->accrual === 'monthly' && $year === (int) date('Y')) {
                $startM = ($e->hire_date && $e->hire_date > $yStart) ? (int) date('n', strtotime($e->hire_date)) : 1;
                $months = max(0, (int) date('n') - $startM + 1);
                $earned = round((float) $t->days_per_year / 12 * $months, 2);
                $ent = min($ent, $earned);
            }
            $adj = (float) cdp_opsVal("SELECT COALESCE(SUM(days),0) FROM cdb_hr_leave_adjustments WHERE user_id = :u AND leave_type_id = :t AND leave_year = :y",
                [':u' => (int) $userId, ':t' => $t->id, ':y' => $year], 0);
            $taken = (float) cdp_opsVal("SELECT COALESCE(SUM(days),0) FROM cdb_hr_leave_requests WHERE user_id = :u AND leave_type_id = :t AND status = 'approved' AND start_date BETWEEN :a AND :b",
                [':u' => (int) $userId, ':t' => $t->id, ':a' => $yStart, ':b' => $yEnd], 0);
            $pending = (float) cdp_opsVal("SELECT COALESCE(SUM(days),0) FROM cdb_hr_leave_requests WHERE user_id = :u AND leave_type_id = :t AND status IN ('pending_manager','pending_hr') AND start_date BETWEEN :a AND :b",
                [':u' => (int) $userId, ':t' => $t->id, ':a' => $yStart, ':b' => $yEnd], 0);
            $out[] = ['type_id' => (int) $t->id, 'code' => $t->code, 'name' => $t->name, 'paid' => (int) $t->paid, 'eligible' => $eligible,
                'entitlement' => $eligible ? $ent : 0, 'adjustments' => $adj, 'taken' => $taken, 'pending' => $pending,
                'balance' => $eligible ? round($ent + $adj - $taken - $pending, 2) : 0, 'annual' => (float) $t->days_per_year];
        }
        return $out;
    }

    function hr_leaveEligible($t, $e)
    {
        if ($t->gender !== 'any' && strtolower((string) $e->gender) !== $t->gender) {
            return false;
        }
        return in_array($e->contract_type, array_map('trim', explode(',', (string) $t->contract_types)), true);
    }

    function hr_leaveApply($userId, array $in)
    {
        $t = cdp_opsOne("SELECT * FROM cdb_hr_leave_types WHERE id = :id AND active = 1", [':id' => (int) ($in['leave_type_id'] ?? 0)]);
        $e = hr_employeeRow($userId);
        $s = hr_date($in['start_date'] ?? '');
        $en = hr_date($in['end_date'] ?? '');
        if (!$t || !$e) {
            return ['ok' => false, 'errors' => ['leave_type_id' => 'Choose the leave type.']];
        }
        if (!$s || !$en || $en < $s) {
            return ['ok' => false, 'errors' => ['end_date' => 'Choose a start and an end date (end on or after start).']];
        }
        if (!hr_leaveEligible($t, $e)) {
            return ['ok' => false, 'error' => $t->name . ' is not available for this contract type / employee.'];
        }
        $days = hr_leaveDays($s, $en, (bool) $t->calendar_days);
        if ($days <= 0) {
            return ['ok' => false, 'error' => 'Those dates are weekends or public holidays only.'];
        }
        $overlap = (int) cdp_opsVal("SELECT COUNT(*) FROM cdb_hr_leave_requests WHERE user_id = :u AND status IN ('pending_manager','pending_hr','approved') AND start_date <= :e AND end_date >= :s",
            [':u' => (int) $userId, ':s' => $s, ':e' => $en]);
        if ($overlap) {
            return ['ok' => false, 'error' => 'These dates overlap another leave request.'];
        }
        if ((int) $t->paid === 1 && hr_setting('leave_allow_negative') !== '1') {
            foreach (hr_leaveBalances($userId, (int) substr($s, 0, 4)) as $bal) {
                if ($bal['type_id'] === (int) $t->id && $bal['balance'] < $days) {
                    return ['ok' => false, 'error' => 'Not enough ' . $t->name . ': ' . $bal['balance'] . ' days left, ' . $days . ' requested.'];
                }
            }
        }
        $flow = hr_setting('leave_workflow');
        $status = ($flow === 'hr' || !$e->line_manager_id) ? 'pending_hr' : 'pending_manager';
        $r = cdp_opsX("INSERT INTO cdb_hr_leave_requests (user_id, leave_type_id, start_date, end_date, days, reason, status, created_at) VALUES (:u, :t, :s, :e, :d, :r, :st, :n)",
            [':u' => (int) $userId, ':t' => $t->id, ':s' => $s, ':e' => $en, ':d' => $days, ':r' => mb_substr((string) ($in['reason'] ?? ''), 0, 255), ':st' => $status, ':n' => hr_now()]);
        hr_audit('leave', 'request', $e->name . " applied for {$days} days {$t->name} ({$s} to {$en})", 'hr_leave', $r['id']);
        hr_notify($status === 'pending_manager' ? (int) $e->line_manager_id : 0, 'Leave request from ' . $e->name, $e->name . " asked for {$days} days of {$t->name} from {$s} to {$en}.");
        return ['ok' => $r['ok'], 'id' => $r['id'], 'days' => $days, 'message' => "Leave request sent ({$days} working days)."];
    }

    function hr_leaveRequests(array $f)
    {
        $w = ['1=1'];
        $b = [];
        if (!empty($f['user_id'])) {
            $w[] = 'r.user_id = :u';
            $b[':u'] = (int) $f['user_id'];
        }
        if (!empty($f['manager_id'])) {
            $w[] = 'e.line_manager_id = :m';
            $b[':m'] = (int) $f['manager_id'];
        }
        if (!empty($f['status'])) {
            $w[] = 'r.status = :s';
            $b[':s'] = $f['status'];
        }
        if (!empty($f['from'])) {
            $w[] = 'r.end_date >= :f';
            $b[':f'] = $f['from'];
        }
        if (!empty($f['to'])) {
            $w[] = 'r.start_date <= :t';
            $b[':t'] = $f['to'];
        }
        return cdp_opsQ("SELECT r.*, t.name type_name, t.code type_code, t.paid, TRIM(CONCAT(COALESCE(u.fname,''),' ',COALESCE(u.lname,''))) name, e.line_manager_id, d.name department_name
                         FROM cdb_hr_leave_requests r JOIN cdb_hr_leave_types t ON t.id = r.leave_type_id JOIN cdb_users u ON u.id = r.user_id
                         LEFT JOIN cdb_hr_employees e ON e.user_id = r.user_id LEFT JOIN cdb_departments d ON d.id = e.department_id
                         WHERE " . implode(' AND ', $w) . " ORDER BY r.start_date DESC LIMIT 500", $b);
    }

    function hr_leaveDecide($id, $approve, $comment = '')
    {
        $r = cdp_opsOne("SELECT r.*, e.line_manager_id, t.name type_name FROM cdb_hr_leave_requests r JOIN cdb_hr_employees e ON e.user_id = r.user_id
                         JOIN cdb_hr_leave_types t ON t.id = r.leave_type_id WHERE r.id = :id", [':id' => (int) $id]);
        if (!$r || !in_array($r->status, ['pending_manager', 'pending_hr'], true)) {
            return ['ok' => false, 'error' => 'This request is no longer pending.'];
        }
        $me = hr_uid();
        if ((int) $r->user_id === $me) {
            return ['ok' => false, 'error' => 'You cannot approve your own leave.'];
        }
        $isMgr = (int) $r->line_manager_id === $me;
        $isHr = hr_can('leave_approve');
        $flow = hr_setting('leave_workflow');
        if ($r->status === 'pending_manager' && !$isMgr && !$isHr) {
            return ['ok' => false, 'error' => 'Only the line manager or HR can decide this.'];
        }
        if ($r->status === 'pending_hr' && !$isHr) {
            return ['ok' => false, 'error' => 'Waiting for HR.'];
        }
        if (!$approve) {
            $next = 'rejected';
        } elseif ($r->status === 'pending_manager' && $flow === 'manager_hr' && !$isHr) {
            $next = 'pending_hr';
        } else {
            $next = 'approved';
        }
        $col = $r->status === 'pending_manager' ? 'manager' : 'hr';
        cdp_opsX("UPDATE cdb_hr_leave_requests SET status = :s, {$col}_id = :me, {$col}_at = :n, comment = :c WHERE id = :id",
            [':s' => $next, ':me' => $me, ':n' => hr_now(), ':c' => mb_substr((string) $comment, 0, 255), ':id' => (int) $id]);
        hr_audit('leave', $approve ? 'approve' : 'reject', "Leave #{$id} ({$r->type_name}, " . cdp_opsUserName($r->user_id) . ") → {$next}", 'hr_leave', $id);
        hr_notify((int) $r->user_id, 'Your leave request', "Your {$r->type_name} request from {$r->start_date} to {$r->end_date} is now: " . str_replace('_', ' ', $next) . '.');
        return ['ok' => true, 'status' => $next, 'message' => 'Leave ' . str_replace('_', ' ', $next) . '.'];
    }

    function hr_leaveCancel($id)
    {
        $r = cdp_opsX("UPDATE cdb_hr_leave_requests SET status = 'cancelled' WHERE id = :id AND user_id = :u AND status IN ('pending_manager','pending_hr')",
            [':id' => (int) $id, ':u' => hr_uid()]);
        return ['ok' => $r['rows'] > 0, 'error' => 'Only your own pending requests can be cancelled.', 'message' => 'Cancelled.'];
    }

    /** Unpaid leave working days of a person inside a period (feeds payroll proration). */
    function hr_unpaidDays($userId, $from, $to)
    {
        $n = 0;
        $hol = hr_holidays($from, $to);
        foreach (cdp_opsQ("SELECT r.start_date, r.end_date FROM cdb_hr_leave_requests r JOIN cdb_hr_leave_types t ON t.id = r.leave_type_id
                           WHERE r.user_id = :u AND r.status = 'approved' AND t.paid = 0 AND r.start_date <= :t AND r.end_date >= :f", [':u' => (int) $userId, ':f' => $from, ':t' => $to]) as $r) {
            $n += hr_workingDays(max($from, $r->start_date), min($to, $r->end_date), $hol);
        }
        return $n;
    }

    /** Best-effort e-mail through the app's mailer; never blocks the request. */
    function hr_notify($userId, $subject, $body)
    {
        if ($userId <= 0 || hr_setting('leave_notify') !== '1') {
            return;
        }
        try {
            $u = cdp_opsOne("SELECT id, email, fname, lname FROM cdb_users WHERE id = :u", [':u' => (int) $userId]);
            if (!$u || !filter_var((string) $u->email, FILTER_VALIDATE_EMAIL)) {
                return;
            }
            require_once __DIR__ . '/comms.php';
            if (function_exists('cdp_commSendEmail')) {
                cdp_commSendEmail($u, $subject, $body);
            }
        } catch (Throwable $e) {
            error_log('HR_NOTIFY ' . $e->getMessage());
        }
    }
}

// ---------------------------------------------------------------------------
// Loans and salary advances
// ---------------------------------------------------------------------------

if (!function_exists('hr_loanApply')) {

    function hr_loanApply($userId, array $in)
    {
        $e = hr_employeeRow($userId);
        if (!$e) {
            return ['ok' => false, 'error' => 'Employee not found.'];
        }
        $kind = ($in['kind'] ?? 'loan') === 'advance' ? 'advance' : 'loan';
        $p = hr_toPesewas($in['principal'] ?? '0');
        $months = $kind === 'advance' ? max(1, min(3, (int) ($in['months'] ?? 1))) : max(1, (int) ($in['months'] ?? 1));
        $maxMonths = (int) hr_setting('loan_max_months');
        if ($p <= 0) {
            return ['ok' => false, 'errors' => ['principal' => 'Enter the amount.']];
        }
        if ($kind === 'loan' && $months > $maxMonths) {
            return ['ok' => false, 'errors' => ['months' => "The longest loan is {$maxMonths} months."]];
        }
        $basic = (int) $e->basic_salary;
        if ($kind === 'advance' && $basic > 0 && $p > hr_pctOf($basic, hr_pctToBp(hr_setting('advance_max_pct')))) {
            return ['ok' => false, 'errors' => ['principal' => 'An advance can be at most ' . hr_setting('advance_max_pct') . '% of basic salary.']];
        }
        if ($kind === 'loan' && $basic > 0 && $p > $basic * (int) hr_setting('loan_max_multiple')) {
            return ['ok' => false, 'errors' => ['principal' => 'A loan can be at most ' . hr_setting('loan_max_multiple') . ' x monthly basic.']];
        }
        $rate = $kind === 'advance' ? 0 : hr_pctToBp(($in['interest'] ?? '') !== '' ? $in['interest'] : hr_setting('loan_default_interest'));
        $sched = hr_loanSchedule($p, $months, $rate);
        $total = array_sum(array_column($sched, 'amount'));
        $r = cdp_opsX("INSERT INTO cdb_hr_loans (user_id, kind, principal, interest_bp, months, instalment, total_repayable, balance, start_period, reason, status, requested_by, created_at)
                       VALUES (:u, :k, :p, :r, :m, :i, :t, :t, :sp, :why, 'pending', :by, :n)", [':u' => (int) $userId, ':k' => $kind, ':p' => $p, ':r' => $rate, ':m' => $months,
            ':i' => $sched[0]['amount'], ':t' => $total, ':sp' => preg_match('/^\d{4}-\d{2}$/', (string) ($in['start_period'] ?? '')) ? $in['start_period'] : date('Y-m', strtotime('first day of next month')),
            ':why' => mb_substr((string) ($in['reason'] ?? ''), 0, 255), ':by' => hr_uid(), ':n' => hr_now()]);
        hr_audit('loans', 'request', ucfirst($kind) . ' of ' . hr_fromPesewas($p) . " over {$months} months for " . $e->name, 'hr_loan', $r['id']);
        return ['ok' => $r['ok'], 'id' => $r['id'], 'schedule' => $sched, 'message' => ucfirst($kind) . ' request sent for approval.'];
    }

    function hr_loans(array $f = [])
    {
        $w = '1=1';
        $b = [];
        if (!empty($f['user_id'])) {
            $w .= ' AND l.user_id = :u';
            $b[':u'] = (int) $f['user_id'];
        }
        if (!empty($f['status'])) {
            $w .= ' AND l.status = :s';
            $b[':s'] = $f['status'];
        }
        return cdp_opsQ("SELECT l.*, TRIM(CONCAT(COALESCE(u.fname,''),' ',COALESCE(u.lname,''))) name,
                                (SELECT COALESCE(SUM(amount),0) FROM cdb_hr_loan_repayments x WHERE x.loan_id = l.id) repaid
                         FROM cdb_hr_loans l JOIN cdb_users u ON u.id = l.user_id WHERE $w ORDER BY l.created_at DESC LIMIT 500", $b);
    }

    function hr_loanDecide($id, $action, $note = '')
    {
        $l = cdp_opsOne("SELECT * FROM cdb_hr_loans WHERE id = :id", [':id' => (int) $id]);
        if (!$l) {
            return ['ok' => false, 'error' => 'Loan not found.'];
        }
        $me = hr_uid();
        if ($action === 'approve' || $action === 'reject') {
            if ($l->status !== 'pending') {
                return ['ok' => false, 'error' => 'Already decided.'];
            }
            if ((int) $l->requested_by === $me || (int) $l->user_id === $me) {
                return ['ok' => false, 'error' => 'A second person must approve this loan.'];
            }
            cdp_opsX("UPDATE cdb_hr_loans SET status = :s, approved_by = :me, approved_at = :n WHERE id = :id",
                [':s' => $action === 'approve' ? 'approved' : 'rejected', ':me' => $me, ':n' => hr_now(), ':id' => $l->id]);
        } elseif ($action === 'disburse') {
            if ($l->status !== 'approved') {
                return ['ok' => false, 'error' => 'Approve the loan first.'];
            }
            cdp_opsX("UPDATE cdb_hr_loans SET status = 'active', disbursed_at = :n WHERE id = :id", [':n' => hr_now(), ':id' => $l->id]);
        } elseif ($action === 'settle') {
            if ($l->status !== 'active') {
                return ['ok' => false, 'error' => 'Only active loans can be settled.'];
            }
            cdp_opsX("INSERT INTO cdb_hr_loan_repayments (loan_id, period, amount, method, created_by, created_at) VALUES (:l, :p, :a, 'manual', :by, :n)",
                [':l' => $l->id, ':p' => date('Y-m'), ':a' => (int) $l->balance, ':by' => $me, ':n' => hr_now()]);
            cdp_opsX("UPDATE cdb_hr_loans SET balance = 0, status = 'settled', settled_at = :n WHERE id = :id", [':n' => hr_now(), ':id' => $l->id]);
        } else {
            return ['ok' => false, 'error' => 'Unknown action.'];
        }
        hr_audit('loans', $action, "Loan #{$l->id} ({$l->kind}, " . cdp_opsUserName($l->user_id) . ") {$action}", 'hr_loan', $l->id);
        return ['ok' => true, 'message' => 'Loan ' . $action . 'd.'];
    }
}
