<?php
/**
 * Cost Management: budget planning with versions, approvals and alerts.
 *   ?view=dashboard (default) | planning | plan&id= | new | edit&id= | reports&report= | settings&group=
 * Read: accounting_view or admin. Manage (create, edit, submit, adjust, close, settings): accounting_budget or admin.
 * Approve/reject: the approver named on the waiting step (user or role); open steps need manage rights.
 * Logic: helpers/cost_management.php. View: views/sl/pages/CostManagement.php.
 */
require_once 'loader.php';
$user = new User();
$core = new Core();
require_once 'helpers/sl_view.php';
require_once 'helpers/cost_management.php';
sl_gate();

if (!cm_canView($user)) { header('Location: error403.php'); exit; }
$manage = cm_canManage($user);
$uid = cm_uid();
header('Cache-Control: private, no-store');

try {
    cm_db();
} catch (Throwable $e) {
    error_log('Cost management install failed: ' . $e->getMessage());
    sl_render('CostManagement', ['id' => 'costmanagement', 'title' => 'Cost Management', 'board' => 'CostManagement'], ['view' => 'unavailable', 'manage' => false]);
    exit;
}

$view = (string) ($_GET['view'] ?? 'dashboard');
if (!in_array($view, ['dashboard', 'planning', 'plan', 'new', 'edit', 'reports', 'settings'], true)) $view = 'dashboard';
if (in_array($view, ['new', 'edit', 'settings'], true) && !$manage) { header('Location: error403.php'); exit; }

$error = '';
$errors = [];
$flashes = ['created' => 'Budget saved as a draft. Send it for approval when the allocation is ready.', 'saved' => 'Budget saved.', 'submitted' => 'Sent for approval.',
    'approved' => 'Decision recorded.', 'rejected' => 'Budget version rejected. The preparer can revise it and send it again.', 'adjust' => 'Adjustment started: a new draft version was created from the approved one. Edit it, then send it for approval.',
    'discarded' => 'The draft version was discarded. The approved baseline is unchanged.', 'deleted' => 'Draft budget deleted.', 'closed' => 'Budget closed.', 'settings' => ''];
$flash = $flashes[$_GET['done'] ?? ''] ?? '';
if (($_GET['done'] ?? '') === 'settings') $flash = (string) ($_SESSION['cm_flash'] ?? 'Saved.');
unset($_SESSION['cm_flash']);

// ---- writes ---------------------------------------------------------------------------------------------
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $op = (string) ($_POST['op'] ?? '');
    $id = (int) ($_POST['id'] ?? 0);
    $decide = in_array($op, ['approve', 'reject'], true);
    if (!$manage && !$decide) { header('Location: error403.php'); exit; }
    if (!cdp_csrf_validate_request()) {
        $error = 'Your session expired. Reload the page and try again.';
    } else {
        try {
            switch ($op) {
                case 'save_budget':
                    $new = $id === 0;
                    $id = cm_saveBudget($_POST, $uid, $new ? null : $id);
                    if (!empty($_POST['and_submit'])) { cm_submit($id, $uid); $done = 'submitted'; } else $done = $new ? 'created' : 'saved';
                    header('Location: cost_management.php?view=plan&id=' . $id . '&done=' . $done);
                    exit;
                case 'submit':
                    cm_submit($id, $uid);
                    header('Location: cost_management.php?view=plan&id=' . $id . '&done=submitted');
                    exit;
                case 'approve':
                case 'reject':
                    cm_decide($id, $uid, cm_roleId(), sl_userIs('admin'), $op === 'approve' ? 'approved' : 'rejected', (string) ($_POST['note'] ?? ''), $manage);
                    header('Location: cost_management.php?view=plan&id=' . $id . '&done=' . ($op === 'approve' ? 'approved' : 'rejected'));
                    exit;
                case 'adjust':
                    cm_adjust($id, $uid, (string) ($_POST['reason'] ?? ''));
                    header('Location: cost_management.php?view=edit&id=' . $id . '&done=adjust');
                    exit;
                case 'discard':
                    $r = cm_discard($id, $uid, (string) ($_POST['reason'] ?? ''));
                    header('Location: ' . ($r === 'deleted' ? 'cost_management.php?view=planning&done=deleted' : 'cost_management.php?view=plan&id=' . $id . '&done=discarded'));
                    exit;
                case 'close':
                    cm_close($id, $uid, (string) ($_POST['reason'] ?? ''));
                    header('Location: cost_management.php?view=plan&id=' . $id . '&done=closed');
                    exit;
                case 'settings':
                    $group = (string) ($_GET['group'] ?? 'general');
                    $_SESSION['cm_flash'] = cm_settingsSave($group, $_POST, $uid);
                    header('Location: cost_management.php?view=settings&group=' . urlencode($group) . '&done=settings');
                    exit;
                default:
                    $error = 'Unknown action.';
            }
        } catch (CmValidation $e) {
            $errors = $e->errors;
            $error = 'Please fix the highlighted fields: ' . $e->getMessage();
        } catch (DomainException $e) {
            $error = $e->getMessage();
        } catch (Throwable $e) {
            error_log('Cost management write failed: ' . $e->getMessage());
            $error = 'That change could not be saved. Nothing was changed. Please try again.';
        }
    }
}

$d = ['view' => $view, 'manage' => $manage, 'flash' => $flash, 'error' => $error, 'errors' => $errors, 'post' => $error !== '' ? $_POST : [],
    'settings' => cm_settings(), 'types' => cm_types(), 'depts' => cm_departments(), 'ledger' => cm_ledgerReady(), 'uid' => $uid];
$dateOrEmpty = fn($k) => cm_validDate($_GET[$k] ?? '') ? $_GET[$k] : '';

switch ($view) {
    case 'planning':
        $f = ['type' => (int) ($_GET['type'] ?? 0), 'status' => in_array($_GET['status'] ?? '', ['draft', 'pending', 'approved', 'closed'], true) ? $_GET['status'] : '',
            'role' => (int) ($_GET['role'] ?? 0), 'q' => trim((string) ($_GET['q'] ?? ''))];
        $rows = cm_budgets($f);
        if (($_GET['export'] ?? '') === 'csv') {
            $rep = ['cols' => ['number' => ['#', 'text'], 'name' => ['Name', 'text'], 'type' => ['Type', 'text'], 'dept' => ['Department', 'text'], 'start' => ['Start', 'date'], 'end' => ['End', 'date'],
                'status' => ['Status', 'text'], 'version' => ['Version', 'text'], 'ccy' => ['Currency', 'text'], 'budget' => ['Budget', 'money'], 'actual' => ['Actual', 'money'], 'commitments' => ['Commitments', 'money'], 'pct' => ['Used %', 'pct']], 'rows' => [], 'totals' => null];
            foreach ($rows as $r) $rep['rows'][] = ['number' => $r['number'], 'name' => $r['name'], 'type' => $r['type_name'], 'dept' => $r['dept_name'], 'start' => $r['start_date'], 'end' => $r['end_date'],
                'status' => cm_statusPill($r['status'])[0], 'version' => 'v' . $r['current_version'], 'ccy' => $r['currency'], 'budget' => $r['fig']['budget'], 'actual' => $r['fig']['actual'], 'commitments' => $r['fig']['commitments'], 'pct' => $r['fig']['pct']];
            cm_csv('budgets-' . date('Y-m-d') . '.csv', $rep);
        }
        $d += ['rows' => $rows, 'f' => $f];
        break;

    case 'plan':
        $b = cm_budget((int) ($_GET['id'] ?? 0));
        if (!$b) { header('Location: cost_management.php?view=planning'); exit; }
        $versions = cm_all('SELECT * FROM cm_budget_version WHERE budget_id=? ORDER BY version_no DESC', [(int) $b['id']]);
        $show = (int) ($_GET['v'] ?? 0) ?: (int) ($b['approved_version'] ?: $b['current_version']);
        $shown = null;
        foreach ($versions as &$v) {
            $fig = cm_figures($b, $v);
            $v['var'] = cm_versionVariance($v, $fig['actual']);
            if ((int) $v['version_no'] === $show) { $shown = $v; $shown['fig'] = $fig; }
        }
        unset($v);
        if (!$shown) { header('Location: cost_management.php?view=plan&id=' . (int) $b['id']); exit; }
        if ($b['status'] === 'approved') { try { cm_checkAlerts($b); } catch (Throwable $e) { error_log('Budget alert check failed: ' . $e->getMessage()); } }
        $current = cm_version((int) $b['id'], (int) $b['current_version']);
        $state = $current && $current['status'] === 'pending' ? cm_approvalState($current) : null;
        $canDecide = false;
        if ($state && $state['next']['state'] === 'pending') {
            $st = $state['next']['step'];
            $open = empty($st['approver_user_id']) && empty($st['approver_role_id']);
            $canDecide = cm_canApproveStep($st, $uid, cm_roleId(), sl_userIs('admin')) && (!$open || $manage) && (sl_userIs('admin') || (int) $current['created_by'] !== $uid);
        }
        $d += ['b' => $b + ['dept_name' => $d['depts'][(int) $b['role_id']] ?? ''], 'versions' => $versions, 'shown' => $shown, 'current' => $current, 'state' => $state, 'canDecide' => $canDecide,
            'monthly' => cm_monthly($b, $shown['fig']), 'staff' => cm_staff(),
            'history' => cm_all('SELECT a.*, v.version_no FROM cm_approval a JOIN cm_budget_version v ON v.id=a.version_id WHERE a.budget_id=? ORDER BY a.decided_at DESC, a.id DESC', [(int) $b['id']]),
            'audit' => cm_all("SELECT * FROM cm_audit WHERE entity='budget' AND entity_id=? ORDER BY id DESC LIMIT 50", [(int) $b['id']]),
            'alerts' => cm_all('SELECT s.*, l.name level_name, l.percent FROM cm_alert_sent s JOIN cm_alert_level l ON l.id=s.level_id WHERE s.budget_id=? ORDER BY s.sent_at DESC', [(int) $b['id']]),
            'levels' => cm_levels()];
        break;

    case 'new':
    case 'edit':
        $ctx = cm_formContext();
        $d += ['ctx' => $ctx, 'currencies' => cm_currencies()];
        if ($view === 'edit') {
            $b = cm_budget((int) ($_GET['id'] ?? 0));
            if (!$b) { header('Location: cost_management.php?view=planning'); exit; }
            $cur = cm_version((int) $b['id'], (int) $b['current_version']);
            if (!$cur || !in_array($cur['status'], ['draft', 'rejected'], true) || $b['status'] === 'closed') {
                header('Location: cost_management.php?view=plan&id=' . (int) $b['id']);
                exit;
            }
            $d['b'] = $b;
            $d['cur'] = $cur;
            $d['form'] = $d['post'] ?: ['code' => $b['number'], 'name' => $b['name'], 'type_id' => $b['type_id'], 'role_id' => $b['role_id'], 'start_date' => $b['start_date'], 'end_date' => $b['end_date'],
                'currency' => $b['currency'], 'total' => cm_decimal((int) $cur['total']), 'description' => $b['description'],
                'lines' => array_map(fn($l) => ['category_id' => $l['category_id'], 'account_id' => $l['account_id'], 'amount' => cm_decimal((int) $l['amount']), 'note' => $l['note']], cm_versionLines((int) $cur['id']))];
        } else {
            $y = (int) date('Y') + ((int) date('n') >= 11 ? 1 : 0);
            $d['form'] = $d['post'] ?: ['code' => '', 'name' => '', 'type_id' => array_key_first($ctx['types']), 'role_id' => '', 'start_date' => "$y-01-01", 'end_date' => "$y-12-31",
                'currency' => $d['settings']['base_currency'], 'total' => '', 'description' => '', 'lines' => []];
            $d['nextNumber'] = cm_formatNumber((string) $d['settings']['prefix'], (int) $d['settings']['next_number'], (string) $d['settings']['number_format'], $d['form']['start_date']);
        }
        if ($d['post']) $d['form']['lines'] = cm_postLines($d['post']);
        break;

    case 'reports':
        $report = (string) ($_GET['report'] ?? 'bva');
        if (!isset(cm_reportList()[$report])) $report = 'bva';
        $f = ['type' => (int) ($_GET['type'] ?? 0), 'status' => in_array($_GET['status'] ?? '', ['draft', 'pending', 'approved', 'closed'], true) ? $_GET['status'] : '',
            'role' => (int) ($_GET['role'] ?? 0), 'from' => $dateOrEmpty('from'), 'to' => $dateOrEmpty('to'), 'id' => (int) ($_GET['budget'] ?? 0), 'account' => (int) ($_GET['account'] ?? 0)];
        $rep = cm_report($report, $f);
        if (($_GET['export'] ?? '') === 'csv') cm_csv('budget-' . $report . '-' . date('Y-m-d') . '.csv', $rep);
        $d += ['report' => $report, 'rep' => $rep, 'f' => $f, 'budgetsAll' => cm_all('SELECT id,number,name FROM cm_budget ORDER BY id DESC LIMIT 500'), 'accounts' => cm_expenseAccounts()];
        break;

    case 'settings':
        $group = (string) ($_GET['group'] ?? 'general');
        if (!isset(cm_settingsGroups()[$group])) $group = 'general';
        $d += ['group' => $group, 'editId' => (int) ($_GET['edit'] ?? 0), 'staff' => cm_staff(), 'accounts' => cm_expenseAccounts()];
        if ($group === 'categories') $d['cats'] = cm_categories();
        if ($group === 'approval') $d['steps'] = cm_all('SELECT * FROM cm_approval_step ORDER BY step_order,id');
        if ($group === 'rates') { $d['rates'] = cm_all('SELECT * FROM cm_rate ORDER BY from_ccy,to_ccy'); $d['rateLog'] = cm_all('SELECT * FROM cm_rate_log ORDER BY id DESC LIMIT 50'); }
        if ($group === 'alerts') $d['levels'] = cm_levels();
        if ($group === 'general') $d['audit'] = cm_all("SELECT * FROM cm_audit ORDER BY id DESC LIMIT 30");
        break;

    default:
        $f = ['type' => (int) ($_GET['type'] ?? 0), 'role' => (int) ($_GET['role'] ?? 0)];
        $d += ['dash' => cm_dashboard($f), 'f' => $f];
        require_once 'helpers/ai_assistant.php';
        $d['ai'] = function_exists('cdp_aiConfigured') && cdp_aiConfigured() && (!function_exists('cdp_aiCanUse') || cdp_aiCanUse($user));
}

$titles = ['dashboard' => 'Cost Management', 'planning' => 'Budget Planning', 'plan' => 'Budget', 'new' => 'New budget', 'edit' => 'Edit budget', 'reports' => 'Budget reports', 'settings' => 'Cost Management settings'];
sl_render('CostManagement', ['id' => 'costmanagement', 'title' => $titles[$view] ?? 'Cost Management', 'board' => 'CostManagement'], $d);
