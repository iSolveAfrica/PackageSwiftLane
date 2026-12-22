<?php
/**
 * Accounting on a phone (accounting.php and the accounting_*.php front doors, which set $accView and include it).
 * Four design screens share this template, by $d['view']:
 *   dashboard → M-Acct "Accounting"; banking / reconcile / rules / transfers → M-AcctBank "Banking";
 *   expenses / bills → M-AcctExpenses "Expenses & bills"; reports → M-AcctReports "Financial reports".
 * Other pages (transactions, journals, register, checks, accounts, budgets, settings) get a compact page list; their
 * forms stay on the web view. Daily work (expense, bill, payment, transfer, bank line, statement, rule) is done here in sheets
 * that post the same fields to accounting.php as the web forms. Data: $d from accounting.php (service, dashboard, from, to, report, can…) read through
 * views/sl/data/phone_accounting.php. Amounts are GHS minor units.
 */
require_once CDP_ROOT . '/views/sl/data/phone_accounting.php';
require_once __DIR__ . '/_g.php';
$slPhone['scripts'][] = 'dataJs/sl/accounting.js';
$s = $d['service'];
$view = (string) ($d['view'] ?? 'dashboard');
$dash = (array) ($d['dashboard'] ?? []);
$from = (string) ($d['from'] ?? date('Y-01-01'));
$to = (string) ($d['to'] ?? date('Y-m-d'));
$can = (array) ($d['can'] ?? []);
$pages = (array) ($d['pages'] ?? []);
$spark = function (array $bars): string {
    if (!$bars) return '';
    $h = '<div class="mx-sp" aria-hidden="true">';
    foreach ($bars as $b) $h .= '<i class="' . h($b['c']) . '" style="' . h($b['h']) . '"></i>';
    return $h . '</div>';
};
$kpi = function (string $icon, string $label, string $value, string $note, string $tone = '', array $sp = []) use ($spark): string {
    return '<div class="mx-kt"><div class="mx-kh"><span class="mx-kb"><i class="ic ic-sm i-' . h($icon) . '" aria-hidden="true"></i></span><small>' . h($label) . '</small></div><b>' . h($value) . '</b><em class="' . h($tone) . '">' . h($note) . '</em>' . $spark($sp) . '</div>';
};
$trk = function (string $label, string $value, int $pct, string $cls = ''): string {
    return '<div class="mx-mt"><div><span>' . h($label) . '</span><b>' . h($value) . '</b></div><span class="mx-trk"><i class="' . h($cls) . '" style="width:' . max(0, min(100, $pct)) . '%"></i></span></div>';
};
$kv = function (string $icon, string $label, string $value): string {
    return '<div><span><i class="ic ic-sm i-' . h($icon) . '" aria-hidden="true"></i>' . h($label) . '</span><b>' . h($value) . '</b></div>';
};
$seg = function (array $tabs, string $on): string {
    $o = '<div class="mx-seg" role="navigation" aria-label="Sections">';
    foreach ($tabs as [$k, $l, $href]) $o .= '<a class="' . ($k === $on ? 'on' : '') . '" href="' . h($href) . '"' . ($k === $on ? ' aria-current="page"' : '') . '>' . h($l) . '</a>';
    return $o . '</div>';
};
$range = fn(string $v, string $f = '', string $t = '', string $extra = '') => 'accounting.php?view=' . $v . ($f !== '' ? '&from=' . $f . '&to=' . $t : '') . $extra;
$fin = '<a class="nc-fin" href="module_controller.php"><i class="ic ic-sm i-sliders" aria-hidden="true"></i><span>Finance module · can be switched off in <b>Settings › Modules</b></span><i class="ic ic-sm i-right" aria-hidden="true"></i></a>';
$moreRows = [
    ['icon' => 'receipt', 'label' => 'Expenses and bills', 'href' => 'expenses_bills.php'],
    ['icon' => 'chart', 'label' => 'Financial reports', 'href' => 'accounting_reports.php'],
    ['icon' => 'activity', 'label' => 'Shipment transactions', 'href' => sl_route('Transactions')],
    ['icon' => 'book', 'label' => 'All accounting pages', 'href' => 'accounting.php?view=accounts'],
];
/* sheets with the web forms' fields: accounting.php checks the permission again and answers on the page */
$bankOpt = []; $costOpt = []; $anyOpt = []; $cost = [];
foreach ((array) $d['accounts'] as $a) {
    if (!$a['active']) continue;
    $t = $a['code'] . ' · ' . $a['name']; $anyOpt[$a['id']] = $t;
    if (in_array($a['detail_type'], ['bank', 'cash'], true)) $bankOpt[$a['id']] = $t;
    if (in_array($a['type'], ['expense', 'asset'], true)) { $costOpt[$a['id']] = $t; $cost[$a['id']] = $a['type'] === 'expense' ? 1 : 0; }
}
uksort($costOpt, fn($a, $b) => ($cost[$b] ?? 0) <=> ($cost[$a] ?? 0));
$today = date('Y-m-d');
$form = function (string $id, string $title, string $action, string $fields, string $button, string $to, int $row = 0, string $cls = '') use ($d): void {
    sl_phoneSheet($id, $title, '<form class="v2-shb" method="post" action="accounting.php?view=' . h($to) . '"><input type="hidden" name="' . h(cdp_csrf_param()) . '" value="' . h(cdp_csrf_token()) . '"><input type="hidden" name="action" value="' . h($action) . '"><input type="hidden" name="id" value="' . $row . '"><input type="hidden" name="request_key" value="' . h((string) $d['request_key']) . '">'
        . $fields . '<div class="mx-btns"><button type="submit" class="mx-btn' . $cls . '">' . h($button) . '</button></div></form>');
};
$amount = fn(string $l = 'Amount in GH₵', string $v = '', string $min = 'min="0.01"') => sl_gIn($l, 'amount', 'number', $v, 'required step="0.01" inputmode="decimal" ' . $min);
$docFields = fn(string $kind) => '<input type="hidden" name="kind" value="' . $kind . '">' . sl_gIn($kind === 'bill' ? 'Supplier' : 'Paid to', 'party', 'text', '', 'required maxlength="160"') . sl_gIn('What it is for', 'description', 'text', '', 'required maxlength="500"')
    . '<div class="mx-two">' . $amount('Amount') . sl_gSel('Currency', 'currency', ['GHS' => 'GH₵', 'USD' => 'US$'], 'GHS') . '</div><div class="mx-two">' . sl_gIn('Date', 'date', 'date', $today) . sl_gIn($kind === 'bill' ? 'Due' : 'Due or paid', 'due', 'date', $today) . '</div>'
    . sl_gSel('Expense account', 'account', $costOpt, '', 'Choose') . ($kind === 'expense' ? sl_gSel('Paid from', 'bank', $bankOpt, '', 'Choose') : '<input type="hidden" name="bank" value="0">');
$rowBtn = fn(string $sheet, string $icon, string $label, string $sub, string $right = '', string $ch = '<i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i>') => '<button type="button" class="mx-row" data-sheet="' . h($sheet) . '" aria-haspopup="dialog"><span class="mx-li"><i class="ic i-' . h($icon) . '" aria-hidden="true"></i></span><span class="mx-rm"><b>' . h($label) . '</b>' . ($sub !== '' ? '<small>' . h($sub) . '</small>' : '') . '</span>' . ($right !== '' ? '<span class="mx-rr">' . $right . '</span>' : $ch) . '</button>';
$ai = function () use ($d, $view, $from, $to): string {
    require_once CDP_ROOT . '/helpers/ai_assistant.php';
    require_once CDP_ROOT . '/helpers/ai_assistant_llm.php';
    if (!function_exists('cdp_aiConfigured') || !cdp_aiConfigured()) return '';
    return '<section class="mx-card nc-ai" data-acc-ai data-view="' . h($view) . '" data-from="' . h($from) . '" data-to="' . h($to) . '" data-report="' . h((string) ($d['report'] ?? '')) . '" data-account="' . (int) ($d['account'] ?? 0) . '" data-csrf="' . h(cdp_csrf_token()) . '"><div class="nc-aih"><span class="mx-li"><i class="ic i-spark" aria-hidden="true"></i></span><span class="mx-rm"><b>AI insights</b><small>Explains this page’s figures for ' . h(sl_date($from, 'j M') . ' – ' . sl_date($to, 'j M Y')) . '. It never changes the books.</small></span></div><div data-acc-ai-out aria-live="polite" hidden></div><button type="button" class="mx-btn sec" data-acc-ai-go>Get insights</button><form class="mx-in" data-acc-ai-ask><input type="text" name="question" maxlength="1000" placeholder="Why did expenses rise?" aria-label="Ask a question about the accounts"><button type="submit" class="mx-lnk">Ask</button></form></section>';
};
$flash = '';
if (!empty($d['error'])) $flash .= '<div class="mx-ban bad"><i class="ic ic-sm i-alert" aria-hidden="true"></i><span>' . h((string) $d['error']) . '</span></div>';
if (!empty($d['notice'])) $flash .= '<div class="mx-ban ok"><i class="ic ic-sm i-check" aria-hidden="true"></i><span>' . h((string) $d['notice']) . '</span></div>';
$docIcon = function (array $doc): string {
    $t = strtolower((string) $doc['party'] . ' ' . $doc['description'] . ' ' . $doc['account']);
    foreach (['fuel|shell|goil|total|vehicle' => 'truck', 'ecg|power|electric|water|rent|landlord' => 'bolt', 'customs|broker|clearance|duty' => 'shield', 'airline|freight|cargo|awb|emirates|airway' => 'plane', 'mtn|telecel|airtel|phone|internet|data' => 'phone', 'tape|carton|packing|office|stationery' => 'box', 'bank|charge|fee' => 'dollar'] as $re => $ic) if (preg_match('/' . $re . '/', $t)) return $ic;
    return $doc['kind'] === 'bill' ? 'file' : 'receipt';
};
$docPill = function (array $doc): string {
    $st = (string) $doc['status'];
    if ($doc['kind'] === 'bill' && $st === 'posted') {
        if ((int) $doc['paid'] >= (int) $doc['amount']) return sl_pill('Paid', 'paid');
        if (!empty($doc['due_date']) && $doc['due_date'] < date('Y-m-d')) return sl_pill('Overdue', 'overdue');
        return sl_pill('Approved', 'sorting');
    }
    return ['posted' => sl_pill('Posted', 'delivered'), 'draft' => sl_pill($doc['kind'] === 'bill' ? 'Waiting' : 'Draft', 'pending'), 'cancelled' => sl_pill('Cancelled', 'plain'), 'void' => sl_pill('Void', 'plain')][$st] ?? sl_pill(ucfirst($st), 'plain');
};
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-hrm.css')) ?>">
<?php /* ================================================================ M-Acct · overview */ if ($view === 'dashboard'):
    $o = sl_phoneAccOverview($s, $dash, $from, $to);
    $monthFrom = date('Y-m-01'); $qFrom = date('Y-m-01', mktime(0, 0, 0, (int) (floor((date('n') - 1) / 3) * 3 + 1), 1)); $yFrom = date('Y-01-01'); $today = date('Y-m-d');
    $on = $from === $monthFrom && $to === $today ? 'month' : ($from === $qFrom && $to === $today ? 'quarter' : ($from === $yFrom && $to === $today ? 'ytd' : 'custom'));
    $bankIcon = fn(array $b) => $b['cash'] ? 'dollar' : ($b['usd'] ? 'globe' : ($b['momo'] ? 'phone' : 'warehouse'));
?>
<?= sl_gTop('Accounting', 'Finance & Accounting · GH₵', sl_route('BillingHub'), $moreRows) ?>
<main class="mx-body">
<?= $flash ?>
<section class="mx-k c2">
<?= $kpi('dollar', 'Income', sl_phAcc($o['income'], true), $o['incomeDelta'], str_starts_with($o['incomeDelta'], '+') ? 'up' : '', $o['sparkIncome']) ?>
<?= $kpi('receipt', 'Expenses', sl_phAcc($o['expense'], true), $o['expenseDelta'], '', $o['sparkExpense']) ?>
<?= $kpi('chart', 'Net profit', sl_phAcc($o['profit'], true), $o['income'] > 0 ? $o['margin'] . '% margin' : 'no income posted yet', $o['profit'] >= 0 ? 'up' : 'down') ?>
<?= $kpi('layers', 'Cash & banks', sl_phAcc($o['cash'], true), count($o['banks']) . ' account' . (count($o['banks']) === 1 ? '' : 's'), '', $o['sparkCash']) ?>
<?= $kpi('users', 'Owed to you', sl_phAcc($o['owed'], true), $o['owed'] > 0 ? 'shipping balances due' : 'nothing outstanding', $o['owed'] > 0 ? 'warn' : '') ?>
<?= $kpi('file', 'You owe', sl_phAcc($o['payable'], true), $o['payable'] > 0 ? 'unpaid bills' : 'no unpaid bills') ?>
</section>
<?= $fin ?>
<?= $seg([['month', 'This month', $range('dashboard', $monthFrom, $today)], ['quarter', 'This quarter', $range('dashboard', $qFrom, $today)], ['ytd', 'Year to date', $range('dashboard', $yFrom, $today)]], $on) ?>
<?php if ($on === 'custom'): ?><p class="mx-note">Showing <?= h($o['period']) ?>.</p><?php endif; ?>
<?= $ai() ?>
<section class="mx-card mx-bars"><div class="mx-bh"><b>Profit &amp; loss by month</b><small>Net profit · <?= h($o['period']) ?></small></div>
<?php if ($o['bars'] && ($o['income'] || $o['expense'])): ?><div class="mx-bc"><?php foreach ($o['bars'] as $b): ?><span class="<?= h($b['c']) ?>"><i style="height:<?= $b['h'] ?>%"></i><small><?= h($b['l']) ?></small></span><?php endforeach; ?></div>
<?php else: ?><p class="mx-note">No posted activity in this period yet.</p><?php endif; ?></section>
<?= sl_mxSec('Cash & banks', 'Banking', 'accounting_banking.php') ?>
<section class="mx-card mx-list">
<?php if (!$o['banks']): ?><?= sl_mxEmpty('layers', 'No bank or cash account yet', 'Add your bank, MoMo and petty-cash accounts under Banking.', $can['bank'] ?? false ? 'Banking' : '', 'accounting_banking.php') ?>
<?php else: foreach ($o['banks'] as $b): ?>
<?= sl_mxRow($bankIcon($b), $b['name'], $b['verified'] ? 'Verified · ' . sl_date($b['verifiedAt'], 'j M') : ($b['cash'] ? 'Pending count' : 'Not yet verified'), '<b>' . h(sl_phAcc($b['closing'])) . '</b>', 'accounting_banking.php') ?>
<?php endforeach; endif; ?>
</section>
<?= sl_mxSec('Keep the books up to date') ?>
<section class="mx-card mx-list">
<?php $todo = 0; ?>
<?php if ($o['pendingSync']): $todo++; ?><?= sl_mxRow('refresh', 'Shipment changes to post', 'Invoices and payments from the app', sl_pill((string) $o['pendingSync'], 'pending'), 'accounting.php?view=transactions') ?><?php endif; ?>
<?php if ($o['unmatched']): $todo++; ?><?= sl_mxRow('link', 'Bank lines to match', $o['unmatchedBank'] ? $o['unmatchedBank']['name'] . ' · ' . $o['unmatchedBank']['n'] . ' line' . ($o['unmatchedBank']['n'] == 1 ? '' : 's') : 'Bank statement lines', sl_pill((string) $o['unmatched'], 'pending'), 'accounting_banking.php') ?><?php endif; ?>
<?php if ($o['overdueBills']['n']): $todo++; ?><?= sl_mxRow('file', 'Overdue supplier bills', (string) $o['overdueBills']['party'] . ' · ' . sl_phAcc((int) $o['overdueBills']['v']), sl_pill((string) $o['overdueBills']['n'], 'overdue'), 'accounting_bills.php') ?><?php endif; ?>
<?php if ($o['drafts']): $todo++; ?><?= sl_mxRow('book', 'Draft journals to post', $o['draftText'] !== '' ? $o['draftText'] : 'Review and post', sl_pill((string) $o['drafts'], 'sorting'), 'accounting.php?view=journals') ?><?php endif; ?>
<?php if (!$todo): ?><?= sl_mxEmpty('check', 'Books are up to date', 'Nothing waiting to be posted, matched or paid.') ?><?php endif; ?>
</section>
<section class="mx-act c4">
<a href="accounting_banking.php"><span><i class="ic i-link" aria-hidden="true"></i></span><small>Banking</small></a>
<a href="accounting_expenses.php"><span><i class="ic i-receipt" aria-hidden="true"></i></span><small>Expenses</small></a>
<a href="accounting_reports.php"><span><i class="ic i-chart" aria-hidden="true"></i></span><small>Reports</small></a>
<a href="<?= h(sl_route('InvoiceBuilder')) ?>"><span><i class="ic i-file" aria-hidden="true"></i></span><small>Invoices</small></a>
<a href="<?= h(sl_route('CostManagement')) ?>"><span><i class="ic i-gauge" aria-hidden="true"></i></span><small>Budgets</small></a>
<a href="<?= h(sl_route('AccountsReceivable')) ?>"><span><i class="ic i-users" aria-hidden="true"></i></span><small>Receivable</small></a>
<a href="accounting.php?view=transactions"><span><i class="ic i-activity" aria-hidden="true"></i></span><small>Transactions</small></a>
<a href="<?= h(sl_route('FinancialOverview')) ?>"><span><i class="ic i-dollar" aria-hidden="true"></i></span><small>Overview</small></a>
</section>
<p class="mx-note"><i class="ic ic-sm i-lock" aria-hidden="true"></i> Finance asks for your password again every 15 minutes.</p>
<p class="mx-note">Ledger in GH₵ (GHS). USD amounts keep their original currency and the rate saved when entered.</p>
</main>
<?php /* ================================================================ M-AcctBank · banking family */ elseif (in_array($view, ['banking', 'reconcile', 'rules', 'transfers'], true)):
    $b = sl_phoneAccBanking($s, $dash, $to);
    $bankIcon = fn(array $x) => $x['cash'] ? 'dollar' : ($x['usd'] ? 'globe' : ($x['momo'] ? 'phone' : 'warehouse'));
    $stmt = $b['stmt'];
    if (($can['bank'] ?? false) && $bankOpt) {
        $form('bk-csv', 'Import a statement', 'bank_import', sl_gSel('Bank account', 'bank', $bankOpt) . '<label class="mx-f"><small>CSV file</small><div class="mx-in"><input type="file" accept=".csv,text/csv" data-bank-csv></div></label>' . sl_gIn('CSV lines', 'csv', 'area', '', 'required placeholder="date,reference,description,amount"') . '<p class="mx-note">First line: date,reference,description,amount. Money in is positive, money out negative. A line with a reference you already have is not added twice.</p>', 'Import the lines', 'banking');
        $form('bk-add', 'Add bank transaction', 'bank_add', sl_gSel('Bank account', 'bank', $bankOpt) . '<div class="mx-two">' . sl_gIn('Date', 'date', 'date', $today) . $amount('Amount in GH₵', '', '') . '</div>' . sl_gIn('Bank reference', 'reference', 'text', '', 'required maxlength="160"') . sl_gIn('Description', 'description', 'text', '', 'required maxlength="500"') . '<p class="mx-note">Use a minus sign for money that left the account.</p>', 'Add the transaction', 'banking');
        $form('bk-stmt', 'New statement', 'statement', sl_gSel('Bank account', 'bank', $bankOpt) . '<div class="mx-two">' . sl_gIn('Start', 'start', 'date', date('Y-m-01')) . sl_gIn('End', 'end', 'date', $today) . '</div><div class="mx-two">' . sl_gIn('Opening GH₵', 'opening', 'number', '', 'required step="0.01" inputmode="decimal"') . sl_gIn('Closing GH₵', 'closing', 'number', '', 'required step="0.01" inputmode="decimal"') . '</div>', 'Save the statement', 'reconcile');
        $form('bk-rule', 'New banking rule', 'rule', sl_gIn('Description contains', 'contains_text', 'text', '', 'required maxlength="160"') . sl_gSel('Direction', 'direction', ['deposit' => 'Money in', 'withdraw' => 'Money out']) . sl_gSel('File it under', 'account', $anyOpt, '', 'Choose') . sl_gIn('Priority, lower runs first', 'priority', 'number', '100', 'required min="0" step="1" inputmode="numeric"'), 'Save the rule', 'rules');
        if ($stmt && $stmt['status'] !== 'completed') $form('bk-rec', 'Complete reconciliation?', 'reconcile', '<p class="mx-note">' . h($stmt['name'] . ', ' . sl_date($stmt['start_date'], 'j M') . ' – ' . sl_date($stmt['end_date'], 'j M Y')) . '. The opening balance plus the matched lines must equal the closing balance; a completed statement can no longer be changed.</p>', 'Complete reconciliation', 'reconcile', (int) $stmt['id']);
    }
    if (($can['post'] ?? false) && count($bankOpt) > 1) $form('bk-move', 'Transfer money', 'transfer', sl_gSel('From', 'bank', $bankOpt, '', 'Choose') . sl_gSel('To', 'account', $bankOpt, '', 'Choose') . '<div class="mx-two">' . $amount() . sl_gIn('Date', 'date', 'date', $today) . '</div>' . sl_gIn('Note or reference', 'description', 'text', '', 'required maxlength="500"'), 'Post the transfer', 'transfers');
    $canBank = ($can['bank'] ?? false) && $bankOpt; $canMove = ($can['post'] ?? false) && count($bankOpt) > 1;
    $pct = $b['stmtTotal'] > 0 ? (int) round($b['stmtMatched'] / $b['stmtTotal'] * 100) : 0;
?>
<?= sl_gTop((string) ($pages[$view] ?? 'Banking'), 'Banking · Reconcile', 'accounting.php', $moreRows) ?>
<main class="mx-body">
<?= $flash ?>
<section class="mx-k c2">
<?= $kpi('layers', 'Cash & banks', sl_phAcc($b['cash'], true), count($b['banks']) . ' account' . (count($b['banks']) === 1 ? '' : 's'), '', $b['sparkCash']) ?>
<?= $kpi('link', 'To match', $b['unmatched'] . ' line' . ($b['unmatched'] === 1 ? '' : 's'), $b['unmatched'] ? sl_phAcc($b['unmatchedSum']) . ' unmatched' : 'all lines matched', $b['unmatched'] ? 'warn' : 'up') ?>
</section>
<?= $fin ?>
<?= $seg([['banking', 'Accounts', 'accounting_banking.php'], ['reconcile', 'Reconcile', 'accounting.php?view=reconcile'], ['rules', 'Rules', 'accounting.php?view=rules'], ['transfers', 'Transfers', 'accounting.php?view=transfers']], $view) ?>
<?php if ($view === 'rules'): ?>
<?= sl_mxSec('Banking rules · ' . count($b['rules']) . ' active') ?>
<section class="mx-card mx-list">
<?php if (!$b['rules']): ?><?= sl_mxEmpty('bolt', 'No banking rules yet', 'A rule files bank lines whose description contains a word into an account automatically.') ?>
<?php else: foreach ($b['rules'] as $r): ?>
<?= sl_mxRow('bolt', '“' . $r['contains_text'] . '” → ' . $r['account'], (in_array($r['direction'], ['in', 'deposit'], true) ? 'Money in' : (in_array($r['direction'], ['out', 'withdraw'], true) ? 'Money out' : 'Either direction')) . ' · priority ' . (int) $r['priority']) ?>
<?php endforeach; endif; ?>
</section>
<?php if ($canBank): ?><div class="mx-btns"><button type="button" class="mx-btn" data-sheet="bk-rule" aria-haspopup="dialog"><i class="ic ic-sm i-plus" aria-hidden="true"></i>Add a rule</button></div><?php endif; ?>
<?php elseif ($view === 'transfers'): ?>
<?= sl_mxSec('Transfers between accounts') ?>
<section class="mx-card mx-list">
<?php if (!$b['transfers']): ?><?= sl_mxEmpty('refresh', 'No transfers yet', 'Moving money between bank, MoMo and cash accounts is recorded here.') ?>
<?php else: foreach ($b['transfers'] as $t): ?>
<?= sl_mxRow('refresh', (string) $t['description'], sl_date($t['entry_date'], 'j M Y'), '<b>' . h(sl_phAcc((int) $t['amount'])) . '</b>') ?>
<?php endforeach; endif; ?>
</section>
<?php if ($canMove): ?><div class="mx-btns"><button type="button" class="mx-btn" data-sheet="bk-move" aria-haspopup="dialog"><i class="ic ic-sm i-refresh" aria-hidden="true"></i>Transfer money</button></div><?php endif; ?>
<?php else: ?>
<?= sl_mxSec('Bank accounts · balances through ' . sl_date($to, 'j M')) ?>
<section class="mx-card mx-list">
<?php if (!$b['banks']): ?><?= sl_mxEmpty('layers', 'No bank or cash account yet', 'Add your bank, MoMo and petty-cash accounts to start matching statements.') ?>
<?php else: foreach ($b['banks'] as $x): ?>
<?= sl_mxRow($bankIcon($x), $x['name'], $x['code'] . ' · ' . ($x['cash'] ? 'cash' : ($x['momo'] ? 'mobile money' : 'bank')), ($x['verified'] ? sl_pill('Verified', 'delivered') : sl_pill('Pending', 'pending')) . '<b>' . h(sl_phAcc($x['closing'])) . '</b>') ?>
<?php endforeach; endif; ?>
</section>
<?= sl_mxSec('Reconcile statement') ?>
<?php if (!$stmt): ?>
<section class="mx-card"><?= sl_mxEmpty('check', 'No statement to reconcile', 'Import a bank statement (CSV) or enter its opening and closing balances to start.') ?></section>
<?php else: ?>
<section class="mx-card nc-rec">
<div class="nc-rech"><span class="mx-rm"><b><?= h($stmt['name']) ?> · <?= h(sl_date($stmt['start_date'], 'j M') . ' – ' . sl_date($stmt['end_date'], 'j M Y')) ?></b><small>Statement · GHS · <?= $b['stmtTotal'] ?> line<?= $b['stmtTotal'] === 1 ? '' : 's' ?></small></span><?= $stmt['status'] === 'completed' ? sl_pill('Completed', 'delivered') : sl_pill('In progress', 'pending') ?></div>
<div class="nc-3"><span><small>Opening</small><b><?= h(sl_phAcc((int) $stmt['opening'], true)) ?></b></span><span><small>Closing</small><b><?= h(sl_phAcc((int) $stmt['closing'], true)) ?></b></span><span><small>Difference</small><b><?= h(sl_phAcc($b['stmtDiff'], true)) ?></b></span></div>
<?= $trk($b['stmtMatched'] . ' of ' . $b['stmtTotal'] . ' lines matched', $pct . '%', $pct, 'ok') ?>
</section>
<?php endif; ?>
<?php if ($b['lines']): ?>
<section class="mx-card nc-mts">
<?php foreach ($b['lines'] as $l): $matched = !empty($l['matched_line']); ?>
<div class="nc-mr">
<div><small>Bank line</small><b><?= h(sl_date($l['value_date'], 'j M') . ' · ' . ($l['reference'] !== '' && $l['reference'] !== null ? $l['reference'] : mb_strimwidth((string) $l['description'], 0, 26, '…'))) ?></b><span><?= h($l['bank']) ?></span></div>
<span class="nc-mi"><i class="ic ic-sm i-link" aria-hidden="true"></i></span>
<div><small>Ledger</small><?php if ($matched): ?><b><?= h($l['ledger_desc'] ?: $l['ledger_account']) ?></b><span><?= h(($l['ledger_account'] ?? '') . ($l['ledger_code'] ? ' · ' . $l['ledger_code'] : '')) ?></span><?php elseif (!empty($l['suggested_name'])): ?><b><?= h($l['suggested_name']) ?></b><span>Suggested by a rule</span><?php else: ?><b>No ledger line yet</b><span>Categorize and post</span><?php endif; ?></div>
<div class="nc-mf"><b><?= h(sl_phAcc((int) $l['amount'])) ?></b><?= $matched ? sl_pill('Matched', 'delivered') : (!empty($l['suggested_name']) ? sl_pill('Suggested', 'sorting') : sl_pill('Unmatched', 'overdue')) ?></div>
</div>
<?php endforeach; ?>
</section>
<?php endif; ?>
<?= sl_mxSec('Unmatched · ' . $b['unmatched'] . ' line' . ($b['unmatched'] === 1 ? '' : 's'), 'Rules', 'accounting.php?view=rules') ?>
<section class="mx-card mx-list">
<?php if (!$b['unmatchedLines']): ?><?= sl_mxEmpty('check', 'Every bank line is matched', 'New statement lines appear here until they are matched or categorized.') ?>
<?php else: foreach ($b['unmatchedLines'] as $u): ?>
<?= sl_mxRow(!empty($u['rule_text']) ? 'bolt' : (!empty($u['suggested_name']) ? 'spark' : 'help'), (string) ($u['description'] ?: $u['reference'] ?: 'Bank line'), sl_date($u['value_date'], 'j M') . ' · ' . (!empty($u['rule_text']) ? 'rule: “' . $u['rule_text'] . '” → ' . $u['suggested_name'] : (!empty($u['suggested_name']) ? 'Suggested: ' . $u['suggested_name'] : ((int) $u['amount'] > 0 ? 'Ask the customer for a reference' : 'Categorize and post'))), '<b>' . h(sl_phAcc((int) $u['amount'])) . '</b>') ?>
<?php endforeach; endif; ?>
</section>
<?php endif; ?>
<?= sl_mxSec('More') ?>
<section class="mx-card mx-list">
<?php if ($canBank): ?><?= $rowBtn('bk-csv', 'upload', 'Import a statement', 'CSV from GCB, Ecobank, Stanbic or MoMo') ?><?= $rowBtn('bk-add', 'plus', 'Add bank transaction', 'Deposit or withdrawal') ?><?php endif; ?>
<?php if ($canMove): ?><?= $rowBtn('bk-move', 'refresh', 'Transfer money', 'Between bank and cash accounts') ?><?php endif; ?>
<?= sl_mxRow('activity', 'Transactions', 'Shipment payments from the app', '<i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i>', 'accounting.php?view=transactions') ?>
</section>
<?php if ($canBank): $openStmt = $stmt && $stmt['status'] !== 'completed'; ?>
<div class="mx-btns"><button type="button" class="mx-btn" data-sheet="<?= $openStmt ? 'bk-rec' : 'bk-stmt' ?>" aria-haspopup="dialog"><i class="ic ic-sm i-check" aria-hidden="true"></i><?= $openStmt ? 'Complete reconciliation' : 'Start a statement' ?></button><button type="button" class="mx-btn sec" data-sheet="bk-csv" aria-haspopup="dialog">Import CSV statement</button></div>
<?php endif; ?>
<p class="mx-note">Matching a bank line to one ledger line by hand is done on a computer, under Banking.</p>
</main>
<?php /* ================================================================ M-AcctExpenses · expenses & bills */ elseif ($view === 'expenses' || $view === 'bills'):
    $e = sl_phoneAccExpenses($s, $dash, $from, $to);
    $showB = $view === 'expenses' && ($_GET['show'] ?? '') === 'billable';
    $canPrep = ($can['prepare'] ?? false) && $costOpt && $bankOpt;
    if ($canPrep) {
        $form('ex-new', 'New expense', 'document', $docFields('expense'), 'Save for approval', 'expenses');
        $form('bl-new', 'New bill', 'document', $docFields('bill'), 'Save for approval', 'bills');
        $form('ex-csv', 'Import expenses', 'expenses_import', '<label class="mx-f"><small>CSV file</small><div class="mx-in"><input type="file" accept=".csv,text/csv" data-bank-csv></div></label>' . sl_gIn('CSV lines', 'csv', 'area', '', 'required placeholder="reference,payee,date,due_date,…"') . '<p class="mx-note g-ell">First line: reference,payee,date,due_date, description,amount,currency, account_code,bank_code. Every line needs its own reference.</p>', 'Import the expenses', 'expenses');
    }
    /* what can be done with one document: approve a draft, pay an approved bill */
    $docAct = function (array $x, string $to) use ($can, $form, $bankOpt, $amount, $today): string {
        if (!($can['post'] ?? false)) return '';
        $what = '<p class="mx-note">' . h(($x['party'] !== '' ? $x['party'] . ' · ' : '') . $x['description'] . ' · ' . sl_phAcc((int) $x['amount'])) . '</p>';
        if ($x['status'] === 'draft') { $form('doc-' . (int) $x['id'], $x['kind'] === 'bill' ? 'Approve this bill?' : 'Approve this expense?', 'approve', $what . '<p class="mx-note">It is posted to the books in ' . h($x['account']) . '.</p>', 'Approve and post', $to, (int) $x['id']); return 'doc-' . (int) $x['id']; }
        if ($x['kind'] === 'bill' && $x['status'] === 'posted' && (int) $x['paid'] < (int) $x['amount'] && $bankOpt) { $form('doc-' . (int) $x['id'], 'Pay this bill', 'pay', $what . sl_gSel('Pay from', 'bank', $bankOpt, '', 'Choose') . '<div class="mx-two">' . $amount('Amount in GH₵', number_format(((int) $x['amount'] - (int) $x['paid']) / 100, 2, '.', '')) . sl_gIn('Date', 'date', 'date', $today) . '</div>', 'Record the payment', $to, (int) $x['id']); return 'doc-' . (int) $x['id']; }
        return '';
    };
    $docRow = function (array $x, string $title, string $sub, string $right, string $to) use ($docAct, $docIcon, $rowBtn): string {
        $id = $docAct($x, $to);
        return $id !== '' ? $rowBtn($id, $docIcon($x), $title, $sub, $right) : sl_mxRow($docIcon($x), $title, $sub, $right);
    };
    $periodLabel = substr($from, 0, 7) === substr($to, 0, 7) ? date('M', strtotime($to)) : $e['period'];
?>
<?= sl_gTop('Expenses & bills', '', 'accounting.php', $moreRows) ?>
<main class="mx-body">
<?= $flash ?>
<section class="mx-k c2">
<?= $kpi('receipt', 'Expenses · ' . $periodLabel, sl_phAcc($e['expense'], true), $e['expenseDelta'], '', $e['sparkExpense']) ?>
<?= $kpi('file', 'You owe', sl_phAcc($e['billV'], true), $e['billN'] . ' supplier bill' . ($e['billN'] === 1 ? '' : 's'), $e['billN'] ? 'warn' : '') ?>
<?= $kpi('alert', 'Overdue bills', sl_phAcc((int) $e['overdueBills']['v'], true), $e['overdueBills']['n'] . ' bill' . ((int) $e['overdueBills']['n'] === 1 ? '' : 's'), $e['overdueBills']['n'] ? 'down' : '') ?>
<?= $kpi('reply', 'Ready to bill', sl_phAcc($e['billableSum'], true), count($e['billable']) . ' billable expense' . (count($e['billable']) === 1 ? '' : 's'), $e['billable'] ? 'up' : '') ?>
</section>
<?= $fin ?>
<?= $seg([['expenses', 'Expenses', 'accounting_expenses.php'], ['bills', 'Supplier bills', 'accounting_bills.php'], ['billable', 'Billable', 'accounting_expenses.php?show=billable']], $showB ? 'billable' : $view) ?>
<?php if ($view === 'expenses' && !$showB): ?>
<div class="mx-sec"><h2>Expense register</h2><?php if ($canPrep): ?><button type="button" class="mx-lnk" data-sheet="ex-csv" aria-haspopup="dialog" aria-label="Import expenses">Import</button><?php endif; ?></div>
<section class="mx-card mx-list">
<?php if (!$e['expenses']): ?><?= sl_mxEmpty('receipt', 'No expenses recorded yet', 'Fuel, utilities, customs and office costs show here.') ?>
<?php else: foreach ($e['expenses'] as $x): $billable = in_array((int) $x['id'], $e['billableIds'], true); ?>
<?= $docRow($x, (string) ($x['party'] !== '' ? $x['party'] : $x['description']), ($x['party'] !== '' && $x['description'] !== '' ? $x['description'] . ' · ' : '') . $x['account'] . ($billable ? ' · billable' : ''), ($billable ? sl_pill('Billable', 'transit') : $docPill($x)) . '<b>' . h(sl_phAcc((int) $x['amount'])) . '</b>', 'expenses') ?>
<?php endforeach; endif; ?>
</section>
<?php endif; ?>
<?php if (!$showB): ?>
<?= sl_mxSec('Supplier bills · approve, schedule, pay') ?>
<section class="mx-card mx-list">
<?php if (!$e['bills']): ?><?= sl_mxEmpty('file', 'No supplier bills yet', 'Airline, rent and telecom bills are approved and paid from here.') ?>
<?php else: foreach ($e['bills'] as $x):
    $paid = (int) $x['paid'] >= (int) $x['amount'] && $x['status'] === 'posted';
    $late = !$paid && $x['status'] === 'posted' && !empty($x['due_date']) && $x['due_date'] < date('Y-m-d') ? (int) ((strtotime(date('Y-m-d')) - strtotime($x['due_date'])) / 86400) : 0;
    $sub = $x['description'] !== '' ? $x['description'] . ' · ' : '';
    $sub .= $paid ? 'Paid' : (!empty($x['due_date']) ? ($late ? 'Due ' . sl_date($x['due_date'], 'j M') . ' · ' . $late . ' day' . ($late === 1 ? '' : 's') . ' late' : 'due ' . sl_date($x['due_date'], 'j M')) : sl_date($x['document_date'], 'j M'));
?>
<?= $docRow($x, (string) $x['party'], $sub, $docPill($x) . '<b>' . h(sl_phAcc((int) $x['amount'])) . '</b>', 'bills') ?>
<?php endforeach; endif; ?>
</section>
<?php endif; ?>
<?php if ($view === 'expenses'): ?>
<?= sl_mxSec('Billable to customers · ready to bill') ?>
<section class="mx-card mx-list">
<?php if (!$e['billable']): ?><?= sl_mxEmpty('reply', 'Nothing waiting to be billed', 'Mark an expense as billable to a customer and it appears here until the billing run.') ?>
<?php else: foreach ($e['billable'] as $r): $cust = trim((string) ($r['customer'] ?? '')) ?: (string) $r['party']; ?>
<?= sl_mxRow(sl_initials($cust), $cust, (string) $r['description'] . (!empty($r['locker']) ? ' · ' . $r['locker'] : ''), '<b>' . h(sl_phAcc((int) $r['amount'])) . '</b>', !empty($r['customer_id']) ? sl_route('CustomerProfile') . '?user=' . (int) $r['customer_id'] : '', true) ?>
<?php endforeach; endif; ?>
</section>
<?php endif; ?>
<?= sl_mxSec('Where money goes · ' . $periodLabel) ?>
<section class="mx-card mx-mts">
<?php if (!$e['cats']): ?><?= sl_mxEmpty('chart', 'No posted expenses in this period', '') ?>
<?php else: foreach ($e['cats'] as $i => $c): ?><?= $trk((string) $c['name'], sl_phAcc((int) $c['amount'], true), $e['expense'] > 0 ? (int) round((int) $c['amount'] / $e['expense'] * 100) : 0, $i === 0 ? 'or' : '') ?><?php endforeach; endif; ?>
</section>
<div class="mx-btns">
<?php if ($e['billable'] && ($can['post'] ?? false)): ?>
<form method="post" action="accounting.php?view=expenses" style="display:contents"><input type="hidden" name="<?= h(cdp_csrf_param()) ?>" value="<?= h(cdp_csrf_token()) ?>"><input type="hidden" name="action" value="rebill_run"><input type="hidden" name="request_key" value="<?= h((string) ($d['request_key'] ?? '')) ?>"><input type="hidden" name="date" value="<?= h(date('Y-m-d')) ?>"><button type="submit" class="mx-btn"><i class="ic ic-sm i-send" aria-hidden="true"></i>Bill customers now · <?= h(sl_phAcc($e['billableSum'], true)) ?></button></form>
<?php endif; ?>
<?php if ($canPrep): ?><button type="button" class="mx-btn<?= $e['billable'] && ($can['post'] ?? false) ? ' sec' : '' ?>" data-sheet="<?= $view === 'bills' ? 'bl-new' : 'ex-new' ?>" aria-haspopup="dialog"><?= $view === 'bills' ? 'New bill' : 'New expense' ?></button>
<button type="button" class="mx-btn sec" data-sheet="<?= $view === 'bills' ? 'ex-new' : 'bl-new' ?>" aria-haspopup="dialog"><?= $view === 'bills' ? 'New expense' : 'New bill' ?></button><?php endif; ?>
</div>
</main>
<?php /* ================================================================ M-AcctReports · financial reports */ elseif ($view === 'reports'):
    $r = sl_phoneAccReports($s, $from, $to);
    $report = (string) ($d['report'] ?? 'profit_loss');
    $tab = ['profit_loss' => 'pl', 'profit_ytd' => 'pl', 'profit_monthly' => 'pl', 'profit_detail' => 'pl', 'balance_sheet' => 'bs', 'balance_detail' => 'bs', 'cash_flows' => 'cf', 'tax_liability' => 'vat', 'tax_detail' => 'vat'][$report] ?? 'pl';
    $catalogue = acc_reports();
    $periodLabel = sl_date($from, 'j M') . ' – ' . sl_date($to, 'j M Y');
    $rep = fn(string $key) => $range('reports', $from, $to, '&report=' . $key);
?>
<?= sl_gTop('Financial reports', '', 'accounting.php', $moreRows) ?>
<main class="mx-body">
<?= $flash ?>
<section class="mx-k c2">
<?= $kpi('chart', 'Net profit', sl_phAcc($r['profit'], true), $r['income'] > 0 ? $r['margin'] . '% of income' : 'no income in this range', $r['profit'] >= 0 ? 'up' : 'down') ?>
<?= $kpi('receipt', 'Tax due to GRA', sl_phAcc($r['taxDue'], true), $r['tax'] ? count($r['tax']) . ' tax account' . (count($r['tax']) === 1 ? '' : 's') : 'no tax accounts', $r['taxDue'] > 0 ? 'warn' : '') ?>
</section>
<?= $fin ?>
<form method="get" action="accounting_reports.php" class="mx-card mx-form">
<input type="hidden" name="report" value="<?= h($report) ?>">
<div class="mx-two"><label class="mx-f"><small>From</small><div class="mx-in"><input type="date" name="from" value="<?= h($from) ?>" max="<?= h($to) ?>"></div></label><label class="mx-f"><small>To</small><div class="mx-in"><input type="date" name="to" value="<?= h($to) ?>" max="<?= h(date('Y-m-d')) ?>"></div></label></div>
<div class="mx-btns" style="margin-top:10px"><button type="submit" class="mx-btn sec">Update range</button></div>
</form>
<?= $seg([['pl', 'P&L', $rep('profit_loss')], ['bs', 'Balance sheet', $rep('balance_sheet')], ['cf', 'Cash flow', $rep('cash_flows')], ['vat', 'VAT', $rep('tax_liability')]], $tab) ?>
<?php if ($tab === 'pl'): ?>
<?= sl_mxSec('Profit and loss · ' . $periodLabel) ?>
<section class="mx-card mx-kv">
<?php if (!$r['incomeLines'] && !$r['expenseLines']): ?><?= sl_mxEmpty('chart', 'Nothing posted in this range', 'Post journals or sync shipment transactions and the P&L fills in.') ?>
<?php else: ?>
<?php foreach ($r['incomeLines'] as $l): ?><?= $kv('receipt', $l['name'], sl_phAcc($l['v'])) ?><?php endforeach; ?>
<?= $kv('dollar', 'Total income', sl_phAcc($r['income'])) ?>
<?php foreach ($r['expenseLines'] as $l): ?><?= $kv('dollar', $l['name'], sl_phAcc(-$l['v'])) ?><?php endforeach; ?>
<?php $other = $r['expense'] - array_sum(array_column($r['expenseLines'], 'v')); if ($other): ?><?= $kv('dollar', 'Other expenses', sl_phAcc(-$other)) ?><?php endif; ?>
<?= $kv('chart', 'Net profit', sl_phAcc($r['profit'])) ?>
<?php endif; ?>
</section>
<?php elseif ($tab === 'bs'): ?>
<?= sl_mxSec('Balance sheet · ' . sl_date($to, 'j M Y')) ?>
<section class="mx-card mx-kv"><?= $kv('layers', 'Assets', sl_phAcc($r['assets'])) ?><?= $kv('file', 'Liabilities', sl_phAcc($r['liabilities'])) ?><?= $kv('shield', 'Equity', sl_phAcc($r['equity'])) ?></section>
<?php elseif ($tab === 'cf'): ?>
<?= sl_mxSec('Statement of cash flows · ' . $periodLabel) ?>
<section class="mx-card mx-mts">
<?php if (!$r['cash']): ?><?= sl_mxEmpty('activity', 'No cash movement in this range', '') ?>
<?php else: foreach ($r['cash'] as $c): $net = (int) round($c['net'] * 100); ?><?= $trk($c['activity'], ($net >= 0 ? '+' : '') . sl_phAcc($net, true), (int) round(abs($net) / $r['cashMax'] * 100), $net >= 0 ? 'ok' : 'warn') ?><?php endforeach; endif; ?>
</section>
<?php else: ?>
<?= sl_mxSec('Tax summary · ' . $periodLabel) ?>
<section class="mx-card mx-kv">
<?php if (!$r['tax']): ?><?= sl_mxEmpty('receipt', 'No tax accounts', 'Give an account the detail type “tax” in the chart of accounts to track VAT, NHIL and GETFund.') ?>
<?php else: foreach ($r['tax'] as $t): ?><?= $kv('receipt', $t['account'] . ' · charged', sl_phAcc((int) round($t['charged'] * 100))) ?><?= $kv('check', $t['account'] . ' · paid / adjusted', sl_phAcc(-(int) round($t['paid'] * 100))) ?><?php endforeach; ?><?= $kv('warehouse', 'Due to GRA', sl_phAcc($r['taxDue'])) ?><?php endif; ?>
</section>
<?php endif; ?>
<?= sl_mxSec('More reports') ?>
<section class="mx-card mx-list">
<?php foreach (['profit_monthly', 'balance_detail', 'profit_detail', 'tax_detail'] as $k): if (!isset($catalogue[$k])) continue; ?>
<?= sl_mxRow($k === 'tax_detail' ? 'receipt' : 'chart', $catalogue[$k][0], $catalogue[$k][1], '<i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i>', $rep($k)) ?>
<?php endforeach; ?>
<?= sl_mxRow('users', 'Customer balances', 'Who owes you', '<i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i>', sl_route('AccountsReceivable')) ?>
<?= sl_mxRow('book', 'Payroll GL journal', 'From the locked run', '<i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i>', 'hrm.php?view=payroll') ?>
<?= sl_mxRow('dollar', 'Financial overview', 'Revenue by service', '<i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i>', sl_route('FinancialOverview')) ?>
</section>
<div class="mx-btns"><?php if (cdp_canExportData()): ?><a class="mx-btn" href="<?= h($rep($report) . '&export=1') ?>"><i class="ic ic-sm i-download" aria-hidden="true"></i>Export CSV</a><?php endif; ?><button type="button" class="mx-btn sec" data-accounting-print>Print</button></div>
<p class="mx-note">The segments show the report for <?= h($periodLabel) ?>. The full tables with every account are on the web Reports page.</p>
</main>
<?php /* ================================================================ other pages: compact list */ else: ?>
<?= sl_gTop((string) ($pages[$view] ?? 'Accounting'), 'Accounting', 'accounting.php', $moreRows) ?>
<main class="mx-body">
<?= $flash ?>
<?= $fin ?>
<div class="mx-ban info"><i class="ic ic-sm i-info" aria-hidden="true"></i><span>This page’s tables and forms are built for a larger screen. The accounting pages you can open are below.</span></div>
<?= sl_mxSec('Accounting pages') ?>
<section class="mx-card mx-list">
<?php $icons = ['dashboard' => 'grid', 'banking' => 'link', 'transactions' => 'activity', 'bills' => 'file', 'checks' => 'edit', 'register' => 'book', 'rules' => 'bolt', 'journals' => 'book', 'transfers' => 'refresh', 'accounts' => 'layers', 'reconcile' => 'check', 'budgets' => 'gauge', 'reports' => 'chart', 'expenses' => 'receipt', 'settings' => 'sliders'];
foreach ($pages as $k => $label): ?>
<?= sl_mxRow($icons[$k] ?? 'grid', $label, '', '<i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i>', 'accounting.php?view=' . $k, false, $k === $view ? 'on' : '') ?>
<?php endforeach; ?>
</section>
</main>
<?php endif; ?>
