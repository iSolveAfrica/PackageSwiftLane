<?php
// *************************************************************************
// * HR & Payroll — endpoint (helpers/hrm.php, helpers/payroll.php).       *
// * ?action=…  GET reads, POST writes (CSRF checked by require_login()).  *
// *                                                                       *
// * Every action names the permission it needs (HRM_PAYROLL module in the *
// * existing roles & permissions). "my_*" actions are self-service: any   *
// * signed-in staff member, limited to their own records. Line managers   *
// * see and decide their own team's leave.                                *
// *************************************************************************

require_once("../../loader.php");
require_once(__DIR__ . '/../../helpers/ajax_guard.php');
require_once(__DIR__ . '/../../helpers/hr_people.php');
require_login();

if (!hr_ready()) {
    cdp_opsOut(['ok' => false, 'error' => 'The HR & Payroll tables could not be created. Run migrations/2026_11_30_hrm_payroll.sql.'], 500);
}
$user->cdp_getUserPermissions();
if (!hr_isMember()) {
    cdp_opsOut(['ok' => false, 'error' => 'Staff only.'], 403);
}

$action = (string) ($_REQUEST['action'] ?? '');
$isPost = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
$P = function ($k, $d = '') { return $_POST[$k] ?? $d; };
$G = function ($k, $d = '') { return $_GET[$k] ?? $_POST[$k] ?? $d; };
$me = hr_uid();
$deny = function ($msg = 'You do not have permission for this.') { cdp_opsOut(['ok' => false, 'error' => $msg], 403); };
$need = function ($perm) use ($deny) { if (!hr_can($perm)) { $deny(); } };
$demo = defined('CDP_APP_MODE_DEMO') && CDP_APP_MODE_DEMO === true;

$reads = ['meta', 'dashboard', 'employees', 'employee', 'org', 'changes', 'leave_requests', 'leave_balances', 'leave_calendar', 'holidays', 'leave_types', 'rates',
    'timesheets', 'runs', 'run', 'payslip', 'payslip_pdf', 'elements', 'pay_groups', 'statutory', 'bands', 'settings', 'loans', 'my', 'export', 'import_template',
    'doc_download', 'positions', 'productivity', 'rates_preview', 'attendance', 'branch_geo', 'cycles', 'appraisals', 'trainings', 'cases', 'exits', 'insights'];
if (!in_array($action, $reads, true)) {
    if (!$isPost) {
        cdp_opsOut(['ok' => false, 'error' => 'Use POST.'], 405);
    }
    if ($demo) {
        cdp_opsOut(['ok' => false, 'error' => 'Demo mode: changes are disabled.'], 403);
    }
}

$canPay = function () { return hr_can(['payroll_view', 'payroll_prepare', 'payroll_approve', 'payroll_lock']); };

switch ($action) {

    // ------------------------------------------------------------ meta
    case 'meta':
        $perms = [];
        foreach (['hr_view', 'hr_employee_edit', 'salary_view_sensitive', 'salary_change', 'salary_approve', 'payroll_view', 'payroll_prepare', 'payroll_approve', 'payroll_lock',
                     'leave_approve', 'loan_approve', 'timesheet_approve', 'hr_settings', 'hr_reports', 'attendance_view', 'performance_manage', 'training_manage', 'cases_manage', 'exit_manage'] as $p) {
            $perms[$p] = hr_can($p);
        }
        $mine = hr_employeeRow($me);
        $isManager = (int) cdp_opsVal("SELECT COUNT(*) FROM cdb_hr_employees WHERE line_manager_id = :u AND status = 'active'", [':u' => $me]) > 0;
        cdp_opsOut(['ok' => true, 'me' => $me, 'perms' => $perms, 'is_employee' => (bool) $mine, 'is_manager' => $isManager, 'lookups' => hr_lookups(),
            'settings_schema' => hr_can('hr_settings') ? hr_settingSchema() : null, 'today' => hr_today(), 'period' => date('Y-m'),
            'usd_rate' => hr_setting('usd_rate')]);

    case 'dashboard':
        hr_can(['hr_view', 'payroll_view']) || $deny();
        cdp_opsOut(['ok' => true] + hr_dashboard());

    case 'productivity':
        $need('hr_view');
        cdp_opsOut(['ok' => true, 'productivity' => hr_productivity()]);

    // ------------------------------------------------------------ employees
    case 'employees':
        $need('hr_view');
        cdp_opsOut(['ok' => true, 'rows' => hr_employees(['q' => trim((string) $G('q')), 'department_id' => $G('department_id'), 'branch_id' => $G('branch_id'),
            'status' => $G('status', 'active') === 'all' ? '' : $G('status', 'active'), 'pay_type' => $G('pay_type'), 'contract_type' => $G('contract_type')])]);

    case 'employee':
        $uid = (int) $G('user_id');
        ($uid === $me || hr_can('hr_view')) || $deny();
        $e = hr_employee($uid, $G('reveal') === '1');
        $e || cdp_opsOut(['ok' => false, 'error' => 'Not found.'], 404);
        cdp_opsOut(['ok' => true, 'employee' => $e, 'leave' => hr_leaveBalances($uid)]);

    case 'org':
        $need('hr_view');
        cdp_opsOut(['ok' => true, 'rows' => hr_orgChart(), 'positions' => cdp_opsQ("SELECT p.*, d.name department_name, (SELECT COUNT(*) FROM cdb_hr_employees e WHERE e.position_id = p.id AND e.status = 'active') filled
                                                                                  FROM cdb_hr_positions p LEFT JOIN cdb_departments d ON d.id = p.department_id WHERE p.active = 1 ORDER BY p.title")]);

    case 'positions':
        $need('hr_view');
        cdp_opsOut(['ok' => true, 'rows' => cdp_opsQ("SELECT * FROM cdb_hr_positions ORDER BY title")]);

    case 'save_position':
        $need('hr_employee_edit');
        $t = trim((string) $P('title'));
        $t !== '' || cdp_opsOut(['ok' => false, 'errors' => ['title' => 'Enter the position title.']], 422);
        $id = (int) $P('id');
        $b = [':t' => mb_substr($t, 0, 120), ':d' => (int) $P('department_id') ?: null, ':b' => (int) $P('branch_id') ?: null, ':g' => mb_substr((string) $P('grade'), 0, 20) ?: null,
            ':h' => max(0, (int) $P('headcount', 1)), ':a' => (int) $P('active', 1)];
        if ($id) {
            $b[':id'] = $id;
            $r = cdp_opsX("UPDATE cdb_hr_positions SET title=:t, department_id=:d, branch_id=:b, grade=:g, headcount=:h, active=:a WHERE id=:id", $b);
        } else {
            $b[':n'] = hr_now();
            $r = cdp_opsX("INSERT INTO cdb_hr_positions (title, department_id, branch_id, grade, headcount, active, created_at) VALUES (:t,:d,:b,:g,:h,:a,:n)", $b);
        }
        hr_audit('org', $id ? 'update' : 'create', "Position {$t} (headcount {$b[':h']})", 'hr_position', $id ?: $r['id']);
        cdp_opsOut(['ok' => $r['ok'], 'message' => 'Position saved.']);

    case 'backfill':
        $need('hr_employee_edit');
        cdp_opsOut(hr_backfill());

    case 'save_employee':
        $need('hr_employee_edit');
        $in = $_POST;
        unset($in['basic_salary'], $in['hourly_rate'], $in['daily_rate'], $in['account_no'], $in['momo_no']);
        $r = hr_employeeSave((int) $P('user_id'), $in);
        cdp_opsOut($r, !empty($r['errors']) ? 422 : 200);

    case 'propose_salary':
        $need('salary_change');
        $r = hr_proposeSalary((int) $P('user_id'), ['basic_salary' => $P('basic_salary', null), 'hourly_rate' => $P('hourly_rate', null), 'daily_rate' => $P('daily_rate', null),
            'pay_type' => $P('pay_type', null), 'salary_currency' => $P('salary_currency', null)], $P('effective_date'), (string) $P('reason'));
        cdp_opsOut($r);

    case 'bulk_salary_preview':
    case 'bulk_salary':
        $need('salary_change');
        hr_can('salary_view_sensitive') || $deny('Bulk salary changes need permission to see salaries.');
        $filter = ['department_id' => $P('department_id'), 'branch_id' => $P('branch_id'), 'pay_group_id' => $P('pay_group_id'), 'pay_type' => $P('pay_type'), 'grade' => $P('grade'),
            'user_ids' => array_filter(array_map('intval', (array) ($_POST['user_ids'] ?? [])))];
        cdp_opsOut(hr_bulkSalary($filter, (string) $P('mode'), (string) $P('value'), (string) $P('target', 'basic_salary'), $P('effective_date'), (string) $P('reason'),
            $action === 'bulk_salary_preview', (string) $P('round_to', '0')));

    case 'propose_payment':
        $uid = (int) $P('user_id');
        ($uid === $me || hr_can('salary_change')) || $deny();
        $r = hr_proposePayment($uid, $_POST);
        cdp_opsOut($r, !empty($r['errors']) ? 422 : 200);

    case 'changes':
        hr_can(['salary_change', 'salary_approve', 'hr_employee_edit']) || $deny();
        cdp_opsOut(['ok' => true, 'rows' => hr_changeRequests((string) $G('status', 'pending'), (string) $G('kind'))]);

    case 'decide_change':
        $kind = (string) cdp_opsVal("SELECT kind FROM cdb_hr_change_requests WHERE id = :id", [':id' => (int) $P('id')], '');
        $need($kind === 'profile' ? 'hr_employee_edit' : 'salary_approve');
        cdp_opsOut(hr_decideChange((int) $P('id'), $P('decision') === 'approve', (string) $P('note')));

    case 'decide_batch':
        $need('salary_approve');
        cdp_opsOut(hr_decideBatch((string) $P('batch'), $P('decision') === 'approve', (string) $P('note')));

    case 'import_template':
        $need('hr_employee_edit');
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="hr-import-template.csv"');
        $rows = [];
        foreach (hr_employees(['status' => 'active']) as $e) {
            $rows[] = [$e['employee_no'], $e['email'], $e['job_title'], $e['department_name'], $e['branch_code'], $e['contract_type'], $e['hire_date'], $e['date_of_birth'], $e['gender'],
                $e['marital_status'], $e['children'], $e['residency'], $e['pay_type'], '', '', '', $e['salary_currency'], '', '', $e['tier2_trustee'], $e['cost_centre'], $e['grade']];
        }
        echo cdp_opsCsv(hr_importColumns(), $rows);
        exit;

    case 'import':
        $need('hr_employee_edit');
        $f = $_FILES['file'] ?? null;
        if (!$f || $f['error'] !== UPLOAD_ERR_OK || $f['size'] > 5 * 1024 * 1024) {
            cdp_opsOut(['ok' => false, 'error' => 'Choose a CSV file (max 5 MB).'], 422);
        }
        $ext = strtolower(pathinfo((string) $f['name'], PATHINFO_EXTENSION));
        $ext === 'csv' || cdp_opsOut(['ok' => false, 'error' => 'Save the sheet as CSV (File > Save as > CSV) and upload that.'], 422);
        $rows = hr_parseCsv($f['tmp_name']);
        $rows || cdp_opsOut(['ok' => false, 'error' => 'The file has no rows.'], 422);
        (!empty($_POST['commit']) && !hr_can('salary_change')) && array_walk($rows, function (&$r) { unset($r['basic_salary'], $r['hourly_rate'], $r['daily_rate']); });
        cdp_opsOut(hr_import($rows, !empty($_POST['commit'])));

    // ------------------------------------------------------------ documents
    case 'save_document':
        $uid = (int) $P('user_id');
        hr_can('hr_employee_edit') || $deny();
        $title = trim((string) $P('title'));
        $title !== '' || cdp_opsOut(['ok' => false, 'errors' => ['title' => 'Name the document.']], 422);
        $path = null;
        $f = $_FILES['file'] ?? null;
        if ($f && $f['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo((string) $f['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, ['pdf', 'jpg', 'jpeg', 'png', 'webp', 'doc', 'docx'], true) || $f['size'] > 10 * 1024 * 1024) {
                cdp_opsOut(['ok' => false, 'error' => 'PDF, image or Word file up to 10 MB.'], 422);
            }
            $dir = CDP_ROOT . '/hr_files/' . $uid;
            is_dir($dir) || mkdir($dir, 0750, true);
            $name = bin2hex(random_bytes(12)) . '.' . $ext;
            move_uploaded_file($f['tmp_name'], $dir . '/' . $name) || cdp_opsOut(['ok' => false, 'error' => 'Upload failed.'], 500);
            $path = $uid . '/' . $name;
        }
        $r = cdp_opsX("INSERT INTO cdb_hr_documents (user_id, doc_type, title, file_path, issue_date, expiry_date, reminder_days, uploaded_by, created_at) VALUES (:u,:t,:ti,:p,:i,:e,:r,:by,:n)",
            [':u' => $uid, ':t' => mb_substr((string) $P('doc_type', 'other'), 0, 30), ':ti' => mb_substr($title, 0, 160), ':p' => $path, ':i' => hr_date($P('issue_date')),
                ':e' => hr_date($P('expiry_date')), ':r' => (int) $P('reminder_days', 30), ':by' => $me, ':n' => hr_now()]);
        hr_audit('documents', 'create', "Document {$title} added for " . cdp_opsUserName($uid), 'hr_document', $r['id']);
        cdp_opsOut(['ok' => $r['ok'], 'message' => 'Document saved.']);

    case 'delete_document':
        $need('hr_employee_edit');
        $d = cdp_opsOne("SELECT * FROM cdb_hr_documents WHERE id = :id", [':id' => (int) $P('id')]);
        $d || cdp_opsOut(['ok' => false, 'error' => 'Not found.'], 404);
        if ($d->file_path && is_file(CDP_ROOT . '/hr_files/' . $d->file_path)) {
            @unlink(CDP_ROOT . '/hr_files/' . $d->file_path);
        }
        cdp_opsX("DELETE FROM cdb_hr_documents WHERE id = :id", [':id' => $d->id]);
        hr_audit('documents', 'delete', "Document {$d->title} removed", 'hr_document', $d->id);
        cdp_opsOut(['ok' => true, 'message' => 'Removed.']);

    case 'doc_download':
        $d = cdp_opsOne("SELECT * FROM cdb_hr_documents WHERE id = :id", [':id' => (int) $G('id')]);
        ($d && ((int) $d->user_id === $me || hr_can('hr_view'))) || $deny();
        $file = CDP_ROOT . '/hr_files/' . $d->file_path;
        (!$d->file_path || !is_file($file) || strpos(realpath($file), realpath(CDP_ROOT . '/hr_files')) !== 0) && cdp_opsOut(['ok' => false, 'error' => 'No file.'], 404);
        hr_audit('documents', 'view', "Document {$d->title} opened", 'hr_document', $d->id);
        header('Content-Type: ' . (mime_content_type($file) ?: 'application/octet-stream'));
        header('Content-Disposition: inline; filename="' . preg_replace('/[^A-Za-z0-9._-]+/', '-', $d->title) . '.' . pathinfo($file, PATHINFO_EXTENSION) . '"');
        header('X-Content-Type-Options: nosniff');
        readfile($file);
        exit;

    // ------------------------------------------------------------ recurring pay elements per employee
    case 'save_assignment':
        $need('salary_change');
        $el = cdp_opsOne("SELECT * FROM cdb_hr_pay_elements WHERE id = :id", [':id' => (int) $P('element_id')]);
        ($el && (int) $P('user_id')) || cdp_opsOut(['ok' => false, 'error' => 'Choose the employee and element.'], 422);
        $r = cdp_opsX("INSERT INTO cdb_hr_employee_elements (user_id, element_id, amount, pct_bp, effective_from, effective_to, note, created_by, created_at) VALUES (:u,:e,:a,:p,:f,:t,:note,:by,:n)",
            [':u' => (int) $P('user_id'), ':e' => $el->id, ':a' => hr_toPesewas($P('amount', '0')), ':p' => hr_pctToBp($P('pct', '0')), ':f' => hr_date($P('effective_from')) ?: date('Y-m-01'),
                ':t' => hr_date($P('effective_to')), ':note' => mb_substr((string) $P('note'), 0, 190), ':by' => $me, ':n' => hr_now()]);
        hr_audit('salary', 'update', "{$el->name} " . $P('amount') . ' assigned to ' . cdp_opsUserName((int) $P('user_id')), 'hr_employee', (int) $P('user_id'));
        cdp_opsOut(['ok' => $r['ok'], 'message' => $el->name . ' assigned.']);

    case 'end_assignment':
        $need('salary_change');
        $r = cdp_opsX("UPDATE cdb_hr_employee_elements SET effective_to = :d WHERE id = :id", [':d' => hr_date($P('effective_to')) ?: hr_today(), ':id' => (int) $P('id')]);
        hr_audit('salary', 'update', 'Recurring pay element #' . (int) $P('id') . ' ended', 'hr_element_assignment', (int) $P('id'));
        cdp_opsOut(['ok' => $r['ok'], 'message' => 'Ended.']);

    // ------------------------------------------------------------ leave
    case 'leave_types':
        cdp_opsOut(['ok' => true, 'rows' => cdp_opsQ("SELECT * FROM cdb_hr_leave_types ORDER BY id")]);

    case 'save_leave_type':
        $need('hr_settings');
        $code = strtoupper(preg_replace('/[^A-Za-z0-9_]/', '', (string) $P('code')));
        ($code !== '' && trim((string) $P('name')) !== '') || cdp_opsOut(['ok' => false, 'error' => 'Code and name are required.'], 422);
        $b = [':c' => $code, ':n' => mb_substr(trim($P('name')), 0, 80), ':d' => (float) $P('days_per_year'), ':a' => in_array($P('accrual'), ['yearly', 'monthly', 'none'], true) ? $P('accrual') : 'yearly',
            ':cf' => (float) $P('carry_forward_max'), ':ce' => (int) $P('carry_expiry_months', 3), ':p' => (int) !empty($P('paid')), ':g' => in_array($P('gender'), ['any', 'female', 'male'], true) ? $P('gender') : 'any',
            ':ct' => implode(',', array_intersect((array) ($_POST['contract_types'] ?? []), array_keys(hr_contractTypes()))) ?: 'permanent', ':cal' => (int) !empty($P('calendar_days')),
            ':doc' => (int) !empty($P('needs_document')), ':act' => (int) $P('active', 1)];
        $id = (int) $P('id');
        if ($id) {
            $b[':id'] = $id;
            $r = cdp_opsX("UPDATE cdb_hr_leave_types SET code=:c, name=:n, days_per_year=:d, accrual=:a, carry_forward_max=:cf, carry_expiry_months=:ce, paid=:p, gender=:g, contract_types=:ct,
                           calendar_days=:cal, needs_document=:doc, active=:act WHERE id=:id", $b);
        } else {
            $b[':now'] = hr_now();
            $r = cdp_opsX("INSERT INTO cdb_hr_leave_types (code, name, days_per_year, accrual, carry_forward_max, carry_expiry_months, paid, gender, contract_types, calendar_days, needs_document, active, created_at)
                           VALUES (:c,:n,:d,:a,:cf,:ce,:p,:g,:ct,:cal,:doc,:act,:now)", $b);
        }
        hr_audit('leave', 'update', "Leave type {$code} saved", 'hr_leave_type', $code);
        cdp_opsOut(['ok' => $r['ok'], 'message' => 'Leave type saved.', 'error' => $r['error']]);

    case 'holidays':
        cdp_opsOut(['ok' => true, 'rows' => cdp_opsQ("SELECT * FROM cdb_hr_holidays WHERE YEAR(holiday_date) BETWEEN :a AND :b ORDER BY holiday_date",
            [':a' => (int) $G('year', date('Y')) - 1, ':b' => (int) $G('year', date('Y')) + 1])]);

    case 'save_holiday':
        $need('hr_settings');
        $d = hr_date($P('holiday_date'));
        ($d && trim((string) $P('name')) !== '') || cdp_opsOut(['ok' => false, 'error' => 'Date and name are required.'], 422);
        $r = cdp_opsX("INSERT INTO cdb_hr_holidays (holiday_date, name, created_at) VALUES (:d, :n, :t) ON DUPLICATE KEY UPDATE name = VALUES(name)", [':d' => $d, ':n' => mb_substr(trim($P('name')), 0, 120), ':t' => hr_now()]);
        hr_audit('leave', 'update', "Public holiday {$d} " . $P('name'), 'hr_holiday', $d);
        cdp_opsOut(['ok' => $r['ok'], 'message' => 'Holiday saved.']);

    case 'delete_holiday':
        $need('hr_settings');
        cdp_opsX("DELETE FROM cdb_hr_holidays WHERE id = :id", [':id' => (int) $P('id')]);
        hr_audit('leave', 'delete', 'Public holiday #' . (int) $P('id') . ' removed', 'hr_holiday', (int) $P('id'));
        cdp_opsOut(['ok' => true, 'message' => 'Removed.']);

    case 'leave_requests':
        $scope = (string) $G('scope', 'all');
        $f = ['status' => (string) $G('status'), 'from' => hr_date($G('from')), 'to' => hr_date($G('to'))];
        if ($scope === 'mine') {
            $f['user_id'] = $me;
        } elseif ($scope === 'team') {
            $f['manager_id'] = $me;
        } else {
            hr_can(['leave_approve', 'hr_view']) || $deny();
        }
        cdp_opsOut(['ok' => true, 'rows' => hr_leaveRequests($f)]);

    case 'leave_calendar':
        $month = preg_match('/^\d{4}-\d{2}$/', (string) $G('month')) ? $G('month') : date('Y-m');
        $from = $month . '-01';
        $to = date('Y-m-t', strtotime($from));
        $f = ['from' => $from, 'to' => $to, 'status' => 'approved'];
        if (!hr_can(['leave_approve', 'hr_view'])) {
            $f['manager_id'] = $me;
        }
        $rows = hr_leaveRequests($f);
        if (!hr_can(['leave_approve', 'hr_view'])) {
            $rows = array_merge($rows, hr_leaveRequests(['from' => $from, 'to' => $to, 'status' => 'approved', 'user_id' => $me]));
        }
        cdp_opsOut(['ok' => true, 'month' => $month, 'rows' => $rows, 'holidays' => cdp_opsQ("SELECT holiday_date, name FROM cdb_hr_holidays WHERE holiday_date BETWEEN :f AND :t", [':f' => $from, ':t' => $to])]);

    case 'leave_balances':
        $uid = (int) $G('user_id', $me);
        ($uid === $me || hr_can(['leave_approve', 'hr_view'])) || $deny();
        cdp_opsOut(['ok' => true, 'rows' => hr_leaveBalances($uid, (int) $G('year', date('Y')))]);

    case 'leave_apply':
        $uid = (int) $P('user_id', $me);
        ($uid === $me || hr_can('leave_approve')) || $deny();
        $r = hr_leaveApply($uid, $_POST);
        cdp_opsOut($r, !empty($r['errors']) ? 422 : 200);

    case 'leave_decide':
        cdp_opsOut(hr_leaveDecide((int) $P('id'), $P('decision') === 'approve', (string) $P('comment')));

    case 'leave_cancel':
        cdp_opsOut(hr_leaveCancel((int) $P('id')));

    case 'leave_adjust':
        $need('leave_approve');
        $r = cdp_opsX("INSERT INTO cdb_hr_leave_adjustments (user_id, leave_type_id, leave_year, days, reason, created_by, created_at) VALUES (:u,:t,:y,:d,:r,:by,:n)",
            [':u' => (int) $P('user_id'), ':t' => (int) $P('leave_type_id'), ':y' => (int) $P('leave_year', date('Y')), ':d' => (float) $P('days'), ':r' => mb_substr((string) $P('reason'), 0, 190), ':by' => $me, ':n' => hr_now()]);
        hr_audit('leave', 'adjust', 'Leave balance adjusted by ' . (float) $P('days') . ' days for ' . cdp_opsUserName((int) $P('user_id')), 'hr_leave_adjustment', $r['id']);
        cdp_opsOut(['ok' => $r['ok'], 'message' => 'Balance adjusted.']);

    // ------------------------------------------------------------ branch rates and time
    case 'rates':
        hr_can(['timesheet_approve', 'salary_view_sensitive']) || $deny();
        cdp_opsOut(['ok' => true, 'rows' => hr_branchRates(), 'branches' => hr_lookups()['branches']]);

    case 'save_branch_rate':
        $need('timesheet_approve');
        hr_can(['salary_change', 'salary_view_sensitive']) || $deny('Assigning pay rates needs the salary permission.');
        $r = hr_saveBranchRate($_POST);
        cdp_opsOut($r, !empty($r['errors']) ? 422 : 200);

    case 'rates_preview':
        hr_can(['timesheet_approve', 'salary_view_sensitive']) || $deny();
        $rt = hr_rateFor((int) $G('user_id'), (int) $G('branch_id'), hr_date($G('date')) ?: hr_today());
        cdp_opsOut(['ok' => true, 'rate' => hr_fromPesewas($rt[0]), 'currency' => $rt[1], 'source' => $rt[3]]);

    case 'timesheets':
        $scope = (string) $G('scope', 'all');
        $f = ['from' => $G('from'), 'to' => $G('to'), 'branch_id' => $G('branch_id'), 'status' => $G('status'), 'user_id' => $G('user_id')];
        if ($scope === 'mine' || !hr_can(['timesheet_approve', 'hr_view'])) {
            $f['user_id'] = $me;
        }
        cdp_opsOut(['ok' => true, 'rows' => hr_timesheets($f)]);

    case 'save_timesheet':
        $self = !hr_can('timesheet_approve') || (int) $P('user_id', $me) === $me;
        $r = hr_saveTimesheet($_POST, $self);
        cdp_opsOut($r, !empty($r['errors']) ? 422 : 200);

    case 'decide_timesheets':
        $need('timesheet_approve');
        cdp_opsOut(hr_decideTimesheets((array) ($_POST['ids'] ?? []), $P('decision') === 'approve'));

    // ------------------------------------------------------------ payroll
    case 'runs':
        $canPay() || $deny();
        cdp_opsOut(['ok' => true, 'rows' => hr_runs()]);

    case 'run':
        $canPay() || $deny();
        $run = hr_run((int) $G('id'));
        $run || cdp_opsOut(['ok' => false, 'error' => 'Run not found.'], 404);
        cdp_opsOut(['ok' => true, 'run' => $run, 'payslips' => hr_payslips($run->id), 'variance' => hr_variance($run->id),
            'inputs' => cdp_opsQ("SELECT i.*, TRIM(CONCAT(COALESCE(u.fname,''),' ',COALESCE(u.lname,''))) emp_name FROM cdb_hr_run_inputs i JOIN cdb_users u ON u.id = i.user_id WHERE i.run_id = :r ORDER BY i.id DESC", [':r' => $run->id]),
            'can_approve' => hr_can('payroll_approve') && (int) $run->prepared_by !== $me, 'mine' => (int) $run->prepared_by === $me]);

    case 'run_create':
        $need('payroll_prepare');
        cdp_opsOut(hr_runCreate($_POST));

    case 'run_compute':
        $need('payroll_prepare');
        cdp_opsOut(hr_runCompute((int) $P('id')));

    case 'run_input':
        $need('payroll_prepare');
        cdp_opsOut(hr_runInputSave((int) $P('run_id'), $_POST));

    case 'run_input_delete':
        $need('payroll_prepare');
        cdp_opsOut(hr_runInputDelete((int) $P('id')));

    case 'run_decide':
        $need('payroll_approve');
        $r = hr_runDecide((int) $P('id'), $P('decision') === 'approve', (string) $P('note'));
        cdp_opsOut($r, !empty($r['errors']) ? 422 : 200);

    case 'run_lock':
        $need('payroll_lock');
        cdp_opsOut(hr_runLock((int) $P('id')));

    case 'run_reverse':
        $need('payroll_lock');
        $r = hr_runReverse((int) $P('id'), (string) $P('reason'));
        cdp_opsOut($r, !empty($r['errors']) ? 422 : 200);

    case 'run_retro':
        $need('payroll_prepare');
        cdp_opsOut(hr_retro((int) $P('run_id'), (int) $P('user_id'), (string) $P('from_period')));

    case 'payment_status':
        $need('payroll_lock');
        cdp_opsOut(hr_setPaymentStatus((int) $P('run_id'), (array) ($_POST['ids'] ?? []), (string) $P('status')));

    case 'email_payslips':
        $need('payroll_lock');
        cdp_opsOut(hr_emailPayslips((int) $P('id')));

    case 'payslip':
    case 'payslip_pdf':
        $s = hr_payslip((int) $G('id'));
        $s || cdp_opsOut(['ok' => false, 'error' => 'Not found.'], 404);
        $own = (int) $s->user_id === $me;
        ($own ? $s->run_status === 'locked' : $canPay()) || $deny($own ? 'Your payslip is available once the run is locked.' : 'You do not have permission for this.');
        if (!$own) {
            hr_audit('payroll', 'view', 'Payslip of ' . $s->employee_name . ' for ' . $s->period . ' viewed', 'hr_payslip', $s->id);
        }
        if ($action === 'payslip_pdf') {
            $pdf = hr_payslipPdf($s);
            if ($pdf !== '') {
                header('Content-Type: application/pdf');
                header('Content-Disposition: attachment; filename="payslip-' . $s->period . '-' . preg_replace('/[^A-Za-z0-9-]/', '', (string) $s->employee_no) . '.pdf"');
                echo $pdf;
                exit;
            }
        }
        if ($G('format') === 'html' || $action === 'payslip_pdf') {
            header('Content-Type: text/html; charset=utf-8');
            echo '<!DOCTYPE html><html><head><meta charset="utf-8"><title>Payslip</title><meta name="viewport" content="width=device-width,initial-scale=1"></head><body style="margin:0;background:#fff">'
                . hr_payslipHtml($s) . '<script>if(location.search.indexOf("print=1")>-1)window.print()</script></body></html>';
            exit;
        }
        cdp_opsOut(['ok' => true, 'html' => hr_payslipHtml($s)]);

    case 'export':
        $kind = (string) $G('kind');
        $isOwnP9 = $kind === 'p9' && (int) $G('user_id') === $me;
        $isOwnP9 || hr_can('hr_reports') || $deny();
        if (in_array($kind, ['bank', 'momo'], true)) {
            $need('payroll_lock');
            $run = hr_run((int) $G('run_id'));
            ($run && $run->status === 'locked') || $deny('Payment files are available once the run is locked.');
        }
        $rep = hr_report($kind, $_GET);
        $rep || cdp_opsOut(['ok' => false, 'error' => 'Choose a payroll run for this report.'], 422);
        if ($G('format') === 'json') {
            cdp_opsOut(['ok' => true, 'title' => $rep[0], 'sections' => $rep[1]]);
        }
        hr_sendSections(in_array($G('format'), ['csv', 'xlsx', 'pdf'], true) ? $G('format') : 'csv', strtolower(str_replace(' ', '-', $rep[0])), $rep[0], $rep[1]);

    // ------------------------------------------------------------ settings
    case 'settings':
        $need('hr_settings');
        cdp_opsOut(['ok' => true, 'values' => hr_settingsAll(), 'schema' => hr_settingSchema()]);

    case 'save_settings':
        $need('hr_settings');
        cdp_opsOut(hr_settingsSave(cdp_opsDecode($P('values'), [])));

    case 'statutory':
        hr_can(['hr_settings', 'payroll_view']) || $deny();
        $date = hr_date($G('date')) ?: hr_today();
        cdp_opsOut(['ok' => true, 'rows' => hr_statutoryRates(), 'effective' => hr_rateValues($date), 'date' => $date]);

    case 'save_rate':
        $need('hr_settings');
        cdp_opsOut(hr_saveStatutoryRate($_POST));

    case 'bands':
        hr_can(['hr_settings', 'payroll_view']) || $deny();
        cdp_opsOut(['ok' => true, 'tables' => hr_bandTables()]);

    case 'save_bands':
        $need('hr_settings');
        cdp_opsOut(hr_saveBandTable($_POST));

    case 'elements':
        cdp_opsOut(['ok' => true, 'rows' => cdp_opsQ("SELECT * FROM cdb_hr_pay_elements ORDER BY kind, priority, name")]);

    case 'save_element':
        $need('hr_settings');
        $code = strtoupper(preg_replace('/[^A-Za-z0-9_]/', '', (string) $P('code')));
        ($code !== '' && trim((string) $P('name')) !== '') || cdp_opsOut(['ok' => false, 'error' => 'Code and name are required.'], 422);
        $b = [':c' => $code, ':n' => mb_substr(trim($P('name')), 0, 80), ':k' => $P('kind') === 'deduction' ? 'deduction' : 'earning',
            ':cat' => preg_replace('/[^a-z]/', '', (string) $P('category', 'allowance')) ?: 'allowance', ':calc' => in_array($P('calc'), ['fixed', 'variable', 'pct_basic'], true) ? $P('calc') : 'fixed',
            ':t' => max(0, min(10000, hr_pctToBp($P('taxable_pct', '100')))), ':p' => (int) !empty($P('pensionable')), ':r' => (int) !empty($P('recurring')), ':s' => (int) $P('on_payslip', 1),
            ':pr' => (int) $P('priority', 100), ':gl' => mb_substr((string) $P('gl_account'), 0, 30) ?: null, ':a' => (int) $P('active', 1)];
        $id = (int) $P('id');
        if ($id) {
            $b[':id'] = $id;
            $r = cdp_opsX("UPDATE cdb_hr_pay_elements SET code=:c, name=:n, kind=:k, category=:cat, calc=:calc, taxable_bp=:t, pensionable=:p, recurring=:r, on_payslip=:s, priority=:pr, gl_account=:gl, active=:a
                           WHERE id=:id AND (is_system = 0 OR code = :c)", $b);
        } else {
            $b[':now'] = hr_now();
            $r = cdp_opsX("INSERT INTO cdb_hr_pay_elements (code, name, kind, category, calc, taxable_bp, pensionable, recurring, on_payslip, priority, gl_account, active, created_at)
                           VALUES (:c,:n,:k,:cat,:calc,:t,:p,:r,:s,:pr,:gl,:a,:now)", $b);
        }
        hr_audit('settings', 'update', "Pay element {$code} saved", 'hr_pay_element', $code);
        cdp_opsOut(['ok' => $r['ok'], 'message' => 'Pay element saved.', 'error' => $r['error']]);

    case 'pay_groups':
        cdp_opsOut(['ok' => true, 'rows' => cdp_opsQ("SELECT g.*, (SELECT COUNT(*) FROM cdb_hr_employees e WHERE e.pay_group_id = g.id AND e.status = 'active') members FROM cdb_hr_pay_groups g ORDER BY id")]);

    case 'save_pay_group':
        $need('hr_settings');
        $name = trim((string) $P('name'));
        $name !== '' || cdp_opsOut(['ok' => false, 'error' => 'Name the pay group.'], 422);
        $b = [':n' => mb_substr($name, 0, 80), ':f' => in_array($P('frequency'), ['monthly', 'weekly', 'daily'], true) ? $P('frequency') : 'monthly',
            ':c' => $P('currency') === 'USD' ? 'USD' : 'GHS', ':d' => max(1, min(31, (int) $P('pay_day', 25))), ':a' => (int) $P('active', 1)];
        $id = (int) $P('id');
        if ($id) {
            $b[':id'] = $id;
            $r = cdp_opsX("UPDATE cdb_hr_pay_groups SET name=:n, frequency=:f, currency=:c, pay_day=:d, active=:a WHERE id=:id", $b);
        } else {
            $b[':now'] = hr_now();
            $r = cdp_opsX("INSERT INTO cdb_hr_pay_groups (name, frequency, currency, pay_day, active, created_at) VALUES (:n,:f,:c,:d,:a,:now)", $b);
        }
        hr_audit('settings', 'update', "Pay group {$name} saved", 'hr_pay_group', $id ?: $r['id']);
        cdp_opsOut(['ok' => $r['ok'], 'message' => 'Pay group saved.', 'error' => $r['error']]);

    // ------------------------------------------------------------ loans
    case 'loans':
        $scope = (string) $G('scope', 'all');
        $f = ['status' => (string) $G('status')];
        if ($scope === 'mine' || !hr_can(['loan_approve', 'payroll_view'])) {
            $f['user_id'] = $me;
        }
        cdp_opsOut(['ok' => true, 'rows' => hr_loans($f)]);

    case 'loan_apply':
        $uid = (int) $P('user_id', $me);
        ($uid === $me || hr_can('loan_approve')) || $deny();
        $r = hr_loanApply($uid, $_POST);
        cdp_opsOut($r, !empty($r['errors']) ? 422 : 200);

    case 'loan_decide':
        $need('loan_approve');
        cdp_opsOut(hr_loanDecide((int) $P('id'), (string) $P('decision'), (string) $P('note')));

    // ------------------------------------------------------------ attendance and office locations
    case 'attendance':
        $f = ['from' => $G('from'), 'to' => $G('to'), 'branch_id' => $G('branch_id'), 'status' => $G('status'), 'user_id' => $G('user_id')];
        if (!hr_can(['attendance_view', 'hr_view'])) {
            $f['user_id'] = $me;
        }
        cdp_opsOut(['ok' => true] + hr_attendance($f));

    case 'branch_geo':
        hr_can(['hr_settings', 'attendance_view']) || $deny();
        cdp_opsOut(['ok' => true, 'rows' => hr_branchGeoList()]);

    case 'save_branch_geo':
        $need('hr_settings');
        $r = hr_branchGeoSave($_POST);
        cdp_opsOut($r, !empty($r['errors']) ? 422 : 200);

    // ------------------------------------------------------------ performance
    case 'cycles':
        cdp_opsOut(['ok' => true, 'rows' => hr_cycles(), 'default_kpis' => hr_defaultKpis()]);

    case 'cycle_create':
        $need('performance_manage');
        cdp_opsOut(hr_cycleCreate($_POST));

    case 'cycle_close':
        $need('performance_manage');
        cdp_opsOut(hr_cycleClose((int) $P('id')));

    case 'appraisals':
        $scope = (string) $G('scope', 'all');
        $cid = (int) $G('cycle_id');
        if ($scope === 'mine') {
            cdp_opsOut(['ok' => true, 'rows' => hr_appraisals($cid, 0, $me)]);
        }
        if ($scope === 'team' || !hr_can('performance_manage')) {
            cdp_opsOut(['ok' => true, 'rows' => hr_appraisals($cid, $me)]);
        }
        cdp_opsOut(['ok' => true, 'rows' => hr_appraisals($cid)]);

    case 'appraisal_save':
        $r = hr_appraisalSave((int) $P('id'), $_POST, (string) $P('mode', 'review'));
        cdp_opsOut($r, $r['ok'] ? 200 : 422);

    // ------------------------------------------------------------ training
    case 'trainings':
        hr_can(['training_manage', 'hr_view']) || $deny();
        cdp_opsOut(['ok' => true, 'rows' => hr_trainings()]);

    case 'training_save':
        $need('training_manage');
        $r = hr_trainingSave($_POST);
        cdp_opsOut($r, !empty($r['errors']) ? 422 : 200);

    case 'training_mark':
        $need('training_manage');
        cdp_opsOut(hr_trainingMark((int) $P('training_id'), (int) $P('user_id'), (string) $P('status')));

    // ------------------------------------------------------------ cases
    case 'cases':
        $need('cases_manage');
        cdp_opsOut(['ok' => true, 'rows' => hr_cases(['status' => (string) $G('status', 'open')])]);

    case 'case_save':
        $need('cases_manage');
        $r = hr_caseSave($_POST);
        cdp_opsOut($r, !empty($r['errors']) ? 422 : 200);

    // ------------------------------------------------------------ exits
    case 'exits':
        $need('exit_manage');
        cdp_opsOut(['ok' => true, 'rows' => hr_exits((string) $G('status')), 'clearance_items' => hr_clearanceItems(),
            'runs' => cdp_opsQ("SELECT id, ref, period FROM cdb_hr_payroll_runs WHERE status IN ('draft','rejected') ORDER BY period DESC")]);

    case 'exit_start':
        $need('exit_manage');
        cdp_opsOut(hr_exitStart($_POST));

    case 'exit_update':
        $need('exit_manage');
        cdp_opsOut(hr_exitUpdate((int) $P('id'), ['clearance' => cdp_opsDecode($P('clearance'), []), 'interview' => cdp_opsDecode($P('interview'), []), 'last_day' => $P('last_day')]));

    case 'exit_settlement':
        $need('exit_manage');
        cdp_opsOut(hr_exitSettlement((int) $P('id')));

    case 'exit_to_run':
        $need('exit_manage');
        $need('payroll_prepare');
        cdp_opsOut(hr_exitToRun((int) $P('id'), (int) $P('run_id')));

    case 'exit_complete':
        $need('exit_manage');
        cdp_opsOut(hr_exitComplete((int) $P('id')));

    case 'exit_cancel':
        $need('exit_manage');
        cdp_opsOut(hr_exitCancel((int) $P('id')));

    // ------------------------------------------------------------ insights
    case 'insights':
        hr_can(['hr_view', 'payroll_view']) || $deny();
        cdp_opsOut(['ok' => true] + hr_insights());

    // ------------------------------------------------------------ self-service
    case 'my':
        $e = hr_employee($me, false);
        $slips = cdp_opsQ("SELECT s.id, r.period, s.gross, s.net, s.paye + s.overtime_tax + s.bonus_tax tax, s.ssnit_employee, s.tier1, s.tier2, s.payment_status FROM cdb_hr_payslips s
                           JOIN cdb_hr_payroll_runs r ON r.id = s.run_id WHERE s.user_id = :u AND r.status = 'locked' ORDER BY r.period DESC LIMIT 36", [':u' => $me]);
        foreach ($slips as $s) {
            foreach (['gross', 'net', 'tax', 'ssnit_employee', 'tier1', 'tier2'] as $k) {
                $s->$k = hr_fromPesewas($s->$k);
            }
        }
        cdp_opsOut(['ok' => true, 'employee' => $e, 'leave' => $e ? hr_leaveBalances($me) : [], 'payslips' => $slips,
            'requests' => hr_leaveRequests(['user_id' => $me]), 'loans' => hr_loans(['user_id' => $me]),
            'team_pending' => hr_leaveRequests(['manager_id' => $me, 'status' => 'pending_manager']),
            'hours' => hr_timesheets(['user_id' => $me, 'from' => date('Y-m-01'), 'to' => date('Y-m-t')]),
            'appraisals' => cdp_opsQ("SELECT a.id, a.status, a.score, a.rating, c.name cycle_name, c.status cycle_status FROM cdb_hr_appraisals a JOIN cdb_hr_appraisal_cycles c ON c.id = a.cycle_id WHERE a.user_id = :u ORDER BY c.period_end DESC", [':u' => $me]),
            'team_reviews' => (int) cdp_opsVal("SELECT COUNT(*) FROM cdb_hr_appraisals a JOIN cdb_hr_appraisal_cycles c ON c.id = a.cycle_id WHERE a.reviewer_id = :u AND a.status <> 'final' AND c.status = 'open'", [':u' => $me]),
            'trainings' => cdp_opsQ("SELECT t.title, t.start_date, t.end_date, a.status, a.certificate_expiry, a.bond_end FROM cdb_hr_training_attendees a JOIN cdb_hr_trainings t ON t.id = a.training_id WHERE a.user_id = :u ORDER BY t.start_date DESC", [':u' => $me]),
            'attendance' => cdp_opsQ("SELECT work_date, status, sign_in_at, sign_out_at, sign_out_reason, minutes, distance_m FROM cdb_hr_attendance WHERE user_id = :u ORDER BY sign_in_at DESC LIMIT 15", [':u' => $me])]);

    case 'my_profile_request':
        // employees ask HR to update personal details; HR applies after review
        $allowed = array_intersect_key($_POST, array_flip(['marital_status', 'children', 'dependants', 'aged_dependants', 'next_of_kin', 'emergency_contact', 'beneficiaries', 'date_of_birth']));
        $allowed || cdp_opsOut(['ok' => false, 'error' => 'Nothing to update.'], 422);
        $r = cdp_opsX("INSERT INTO cdb_hr_change_requests (kind, user_id, payload, summary, requested_by, created_at) VALUES ('profile', :u, :p, :s, :u, :n)",
            [':u' => $me, ':p' => cdp_opsJson($allowed), ':s' => cdp_opsUserName($me) . ' — profile update: ' . implode(', ', array_keys($allowed)), ':n' => hr_now()]);
        hr_audit('employees', 'request', 'Profile update requested by ' . cdp_opsUserName($me), 'hr_change', $r['id']);
        cdp_opsOut(['ok' => $r['ok'], 'message' => 'Sent to HR for approval.']);
}

cdp_opsOut(['ok' => false, 'error' => 'Unknown action.'], 400);
