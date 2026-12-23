<?php
/**
 * T-Books: the accounts on a tablet (accounting.php and its front doors). One frame, five places by $d['view']:
 * overview, bank (banking, reconcile, rules, transfers), expenses (expenses, bills), ledger (journals, accounts and the lists), reports.
 * $d = accounting.php (service, dashboard, from, to, can, report_rows ...); figures through views/sl/data/phone_accounting.php; every form posts
 * accounting.php's own actions, which check the permission again. Amounts are pesewas.
 */
require_once CDP_ROOT . '/views/sl/data/phone_accounting.php';
require_once CDP_ROOT . '/views/sl/phone/_g.php';
require_once __DIR__ . '/_money.php';
$slPhone['nav'] = 'staff';
$slPhone['scripts'][] = 'dataJs/sl/accounting.js';
$slPhone['scripts'][] = 'dataJs/sl/phone/charts.js';
$s = $d['service'];
$view = (string) ($d['view'] ?? 'dashboard');
$dash = (array) ($d['dashboard'] ?? []);
$from = (string) $d['from'];
$to = (string) $d['to'];
$can = (array) ($d['can'] ?? []);
$bookPages = (array) ($d['pages'] ?? []);
$place = ['dashboard' => 'over', 'banking' => 'bank', 'reconcile' => 'bank', 'rules' => 'bank', 'transfers' => 'bank', 'expenses' => 'cost', 'bills' => 'cost', 'reports' => 'reports'][$view] ?? 'ledger';
require CDP_ROOT . '/views/sl/phone/_acc_forms.php';
$canBank = !empty($can['bank']) && $bankOpt;
$canMove = !empty($can['post']) && count($bankOpt) > 1;
$canPrep = !empty($can['prepare']) && $costOpt && $bankOpt;
/* a form of one button, inside a panel */
$press = fn(string $action, int $id, string $label, string $icon, string $cls = '', string $fields = '') => '<form method="post" action="accounting.php?view=' . h($view) . '" class="tm-press"><input type="hidden" name="' . h(cdp_csrf_param()) . '" value="' . h(cdp_csrf_token()) . '"><input type="hidden" name="action" value="' . h($action) . '"><input type="hidden" name="id" value="' . $id . '"><input type="hidden" name="request_key" value="' . h((string) $d['request_key']) . '">' . $fields . '<button type="submit" class="tbtn wide ' . h($cls) . '"><i class="ic i-' . h($icon) . '" aria-hidden="true"></i>' . h($label) . '</button></form>';
$up = '<button type="button" class="mx-ib tb-up" data-tb-list aria-label="Back to the list"><i class="ic i-left" aria-hidden="true"></i></button>';
$stmt = null;
if ($place === 'bank' || $place === 'over') {
    $acct = (int) ($_GET['acct'] ?? 0);
    $stmt = $s->query("SELECT st.*, a.name FROM cdb_acc_statements st JOIN cdb_acc_accounts a ON a.id = st.account_id" . ($acct ? ' WHERE st.account_id = ' . $acct : '') . " ORDER BY st.status = 'draft' DESC, st.end_date DESC LIMIT 1")->fetch(PDO::FETCH_ASSOC) ?: null;
}
$bankForms($stmt);
if ($canPrep) $docForms();
$add = array_filter([
    $canPrep ? ['icon' => 'receipt', 'label' => 'Expense', 'sub' => 'Money already spent', 'attrs' => 'data-sheet="ex-new" aria-haspopup="dialog"'] : null,
    $canPrep ? ['icon' => 'file', 'label' => 'Supplier bill', 'sub' => 'Something to pay later', 'attrs' => 'data-sheet="bl-new" aria-haspopup="dialog"'] : null,
    $canMove ? ['icon' => 'refresh', 'label' => 'Transfer', 'sub' => 'Between bank and cash', 'attrs' => 'data-sheet="bk-move" aria-haspopup="dialog"'] : null,
    $canBank ? ['icon' => 'upload', 'label' => 'Bank statement file', 'sub' => 'CSV from the bank or MoMo', 'attrs' => 'data-sheet="bk-csv" aria-haspopup="dialog"'] : null,
    $canBank ? ['icon' => 'plus', 'label' => 'One bank line', 'sub' => 'Deposit or withdrawal', 'attrs' => 'data-sheet="bk-add" aria-haspopup="dialog"'] : null,
    $canBank ? ['icon' => 'calendar', 'label' => 'Statement period', 'sub' => 'Opening and closing balance', 'attrs' => 'data-sheet="bk-stmt" aria-haspopup="dialog"'] : null,
    $canBank ? ['icon' => 'bolt', 'label' => 'Rule', 'sub' => 'File bank lines by a word in them', 'attrs' => 'data-sheet="bk-rule" aria-haspopup="dialog"'] : null,
]);
if ($add) sl_phoneSheet('add', 'What are you adding?', implode('', array_map('sl_phoneSheetRow', $add)));
$more = [
    $canPrep ? ['icon' => 'upload', 'label' => 'Expenses from a file', 'attrs' => 'data-sheet="ex-csv" aria-haspopup="dialog"'] : null,
    sl_phoneMayOpen(sl_route('Transactions')) ? ['icon' => 'activity', 'label' => 'Payments', 'href' => sl_route('Transactions')] : null,
    sl_phoneMayOpen(sl_route('InvoiceBuilder')) ? ['icon' => 'file', 'label' => 'Invoices', 'href' => sl_route('InvoiceBuilder')] : null,
    sl_phoneMayOpen(sl_route('CostManagement')) ? ['icon' => 'gauge', 'label' => 'Costs and budgets', 'href' => sl_route('CostManagement')] : null,
    sl_phoneMayOpen('hrm.php?view=payroll') ? ['icon' => 'users', 'label' => 'Payroll journal', 'href' => 'hrm.php?view=payroll'] : null,
    sl_phoneMayOpen('module_controller.php') ? ['icon' => 'sliders', 'label' => 'Finance module', 'sub' => 'Switch it on or off', 'href' => 'module_controller.php'] : null,
];
require_once CDP_ROOT . '/helpers/ai_assistant.php';
require_once CDP_ROOT . '/helpers/ai_assistant_llm.php';
if (function_exists('cdp_aiConfigured') && cdp_aiConfigured()) {
    array_unshift($more, ['icon' => 'ai', 'label' => cdp_kingName() . ' on these figures', 'attrs' => 'data-sheet="gee" aria-haspopup="dialog"']);
    sl_phoneSheet('gee', cdp_kingName() . ' on these figures', '<div class="v2-shb" data-acc-ai data-view="' . h($view) . '" data-from="' . h($from) . '" data-to="' . h($to) . '" data-report="' . h((string) $d['report']) . '" data-account="' . (int) $d['account'] . '" data-csrf="' . h(cdp_csrf_token()) . '"><div data-acc-ai-out aria-live="polite" hidden></div><button type="button" class="tbtn pri wide" data-acc-ai-go>Explain the figures</button><form class="srch" data-acc-ai-ask><input type="text" name="question" maxlength="1000" placeholder="Why did expenses rise?" aria-label="Ask about the accounts"><button type="submit" class="mx-ib" aria-label="Ask"><i class="ic i-send" aria-hidden="true"></i></button></form></div>');
}
sl_phoneSheet('more', 'More actions', implode('', array_map('sl_phoneSheetRow', array_filter($more))));
$tabs = '<nav class="chips tm-per tm-tabs" aria-label="Books">';
foreach ([['over', 'Overview', 'accounting.php'], ['bank', 'Bank', 'accounting_banking.php'], ['cost', 'Expenses', 'accounting_expenses.php'], ['ledger', 'Ledger', 'accounting.php?view=journals'], ['reports', 'Reports', 'accounting_reports.php']] as [$k, $l, $x]) $tabs .= '<a href="' . $x . '"' . ($k === $place ? ' class="on" aria-current="page"' : '') . '>' . $l . '</a>';
echo sl_tmCss() . sl_tabletTop('Books', '', $tabs . '</nav>' . sl_tabletIcon('more', 'More actions', '', 'data-sheet="more" aria-haspopup="dialog"') . ($add ? '<button type="button" class="tbtn pri" data-sheet="add" aria-haspopup="dialog"><i class="ic i-plus" aria-hidden="true"></i>Add</button>' : ''));
$flash = (!empty($d['error']) ? '<div class="note bad" role="alert"><i class="ic i-alert" aria-hidden="true"></i><span>' . h((string) $d['error']) . '</span></div>' : '') . (!empty($d['notice']) ? '<div class="note ok" role="status"><i class="ic i-check" aria-hidden="true"></i><span>' . h((string) $d['notice']) . '</span></div>' : '');
include __DIR__ . '/_books_' . $place . '.php';
