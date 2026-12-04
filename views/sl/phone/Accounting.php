<?php
/**
 * Accounting on a phone (accounting.php and the accounting_*.php front doors, which set $accView and include it).
 * Four design screens share this template, by $d['view']:
 *   dashboard → M-Acct "Accounting"; banking / reconcile / rules / transfers → M-AcctBank "Banking";
 *   expenses / bills → M-AcctExpenses "Expenses & bills"; reports → M-AcctReports "Financial reports".
 * Other pages (transactions, journals, register, checks, accounts, budgets, settings) get a compact page list; their
 * forms stay on the web view. Data: $d from accounting.php (service, dashboard, from, to, report, can…) read through
 * views/sl/data/phone_accounting.php. Amounts are GHS minor units.
 */
require_once CDP_ROOT . '/views/sl/data/phone_accounting.php';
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
$more = sl_phoneIcon('more', 'More actions', sl_route('ControlPanels'));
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
<?= sl_phoneTop('Accounting', 'Finance & Accounting · GH₵', ['back' => sl_route('BillingHub')], $more) ?>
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
<p class="mx-note">Ledger in GH₵ (GHS). USD amounts keep their original currency and the rate saved when entered.</p>
</main>
<?php /* ================================================================ M-AcctBank · banking family */ elseif (in_array($view, ['banking', 'reconcile', 'rules', 'transfers'], true)):
    $b = sl_phoneAccBanking($s, $dash, $to);
    $bankIcon = fn(array $x) => $x['cash'] ? 'dollar' : ($x['usd'] ? 'globe' : ($x['momo'] ? 'phone' : 'warehouse'));
    $stmt = $b['stmt'];
    $pct = $b['stmtTotal'] > 0 ? (int) round($b['stmtMatched'] / $b['stmtTotal'] * 100) : 0;
?>
<?= sl_phoneTop((string) ($pages[$view] ?? 'Banking'), 'Banking · Reconcile', ['back' => 'accounting.php'], $more) ?>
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
<?php if (!$b['rules']): ?><?= sl_mxEmpty('bolt', 'No banking rules yet', 'A rule files bank lines whose description contains a word into an account automatically.', $can['bank'] ?? false ? 'Add a rule' : '', 'accounting.php?view=rules') ?>
<?php else: foreach ($b['rules'] as $r): ?>
<?= sl_mxRow('bolt', '“' . $r['contains_text'] . '” → ' . $r['account'], ($r['direction'] === 'in' ? 'Money in' : ($r['direction'] === 'out' ? 'Money out' : 'Either direction')) . ' · priority ' . (int) $r['priority'], '', 'accounting.php?view=rules') ?>
<?php endforeach; endif; ?>
</section>
<?php elseif ($view === 'transfers'): ?>
<?= sl_mxSec('Transfers between accounts') ?>
<section class="mx-card mx-list">
<?php if (!$b['transfers']): ?><?= sl_mxEmpty('refresh', 'No transfers yet', 'Moving money between bank, MoMo and cash accounts is recorded here.', $can['post'] ?? false ? 'Transfer money' : '', 'accounting.php?view=transfers') ?>
<?php else: foreach ($b['transfers'] as $t): ?>
<?= sl_mxRow('refresh', (string) $t['description'], sl_date($t['entry_date'], 'j M Y'), '<b>' . h(sl_phAcc((int) $t['amount'])) . '</b>', 'accounting.php?view=journals') ?>
<?php endforeach; endif; ?>
</section>
<?php else: ?>
<?= sl_mxSec('Bank accounts · balances through ' . sl_date($to, 'j M')) ?>
<section class="mx-card mx-list">
<?php if (!$b['banks']): ?><?= sl_mxEmpty('layers', 'No bank or cash account yet', 'Add your bank, MoMo and petty-cash accounts to start matching statements.', $can['bank'] ?? false ? 'Add account' : '', 'accounting.php?view=banking') ?>
<?php else: foreach ($b['banks'] as $x): ?>
<?= sl_mxRow($bankIcon($x), $x['name'], $x['code'] . ' · ' . ($x['cash'] ? 'cash' : ($x['momo'] ? 'mobile money' : 'bank')), ($x['verified'] ? sl_pill('Verified', 'delivered') : sl_pill('Pending', 'pending')) . '<b>' . h(sl_phAcc($x['closing'])) . '</b>', 'accounting.php?view=banking', false) ?>
<?php endforeach; endif; ?>
</section>
<?= sl_mxSec('Reconcile statement') ?>
<?php if (!$stmt): ?>
<section class="mx-card"><?= sl_mxEmpty('check', 'No statement to reconcile', 'Import a bank statement (CSV) or enter its opening and closing balances to start.', $can['bank'] ?? false ? 'Import a statement' : '', 'accounting.php?view=banking') ?></section>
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
<?= sl_mxRow(!empty($u['rule_text']) ? 'bolt' : (!empty($u['suggested_name']) ? 'spark' : 'help'), (string) ($u['description'] ?: $u['reference'] ?: 'Bank line'), sl_date($u['value_date'], 'j M') . ' · ' . (!empty($u['rule_text']) ? 'rule: “' . $u['rule_text'] . '” → ' . $u['suggested_name'] : (!empty($u['suggested_name']) ? 'Suggested: ' . $u['suggested_name'] : ((int) $u['amount'] > 0 ? 'Ask the customer for a reference' : 'Categorize and post'))), '<b>' . h(sl_phAcc((int) $u['amount'])) . '</b>', 'accounting.php?view=banking') ?>
<?php endforeach; endif; ?>
</section>
<?php endif; ?>
<?= sl_mxSec('More') ?>
<section class="mx-card mx-list">
<?php if ($can['bank'] ?? false): ?>
<?= sl_mxRow('upload', 'Import a statement', 'CSV from GCB, Ecobank, Stanbic or MoMo', '<i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i>', 'accounting.php?view=banking') ?>
<?= sl_mxRow('plus', 'Add bank transaction', 'Deposit or withdrawal', '<i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i>', 'accounting.php?view=register') ?>
<?php endif; ?>
<?php if ($can['post'] ?? false): ?><?= sl_mxRow('refresh', 'Transfer money', 'Between bank and cash accounts', '<i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i>', 'accounting.php?view=transfers') ?><?php endif; ?>
<?= sl_mxRow('activity', 'Transactions', 'Shipment payments from the app', '<i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i>', 'accounting.php?view=transactions') ?>
</section>
<?php if ($can['bank'] ?? false): ?>
<div class="mx-btns"><a class="mx-btn" href="accounting.php?view=reconcile"><i class="ic ic-sm i-check" aria-hidden="true"></i><?= $stmt && $stmt['status'] !== 'completed' ? 'Complete reconciliation' : 'Reconcile a statement' ?></a><a class="mx-btn sec" href="accounting.php?view=banking">Import CSV statement</a></div>
<?php endif; ?>
<p class="mx-note">Matching, importing and completing a reconciliation use the forms on the web Banking pages; this screen shows where each account stands.</p>
</main>
<?php /* ================================================================ M-AcctExpenses · expenses & bills */ elseif ($view === 'expenses' || $view === 'bills'):
    $e = sl_phoneAccExpenses($s, $dash, $from, $to);
    $periodLabel = substr($from, 0, 7) === substr($to, 0, 7) ? date('M', strtotime($to)) : $e['period'];
?>
<?= sl_phoneTop('Expenses & bills', '', ['back' => 'accounting.php'], $more) ?>
<main class="mx-body">
<?= $flash ?>
<section class="mx-k c2">
<?= $kpi('receipt', 'Expenses · ' . $periodLabel, sl_phAcc($e['expense'], true), $e['expenseDelta'], '', $e['sparkExpense']) ?>
<?= $kpi('file', 'You owe', sl_phAcc($e['billV'], true), $e['billN'] . ' supplier bill' . ($e['billN'] === 1 ? '' : 's'), $e['billN'] ? 'warn' : '') ?>
<?= $kpi('alert', 'Overdue bills', sl_phAcc((int) $e['overdueBills']['v'], true), $e['overdueBills']['n'] . ' bill' . ((int) $e['overdueBills']['n'] === 1 ? '' : 's'), $e['overdueBills']['n'] ? 'down' : '') ?>
<?= $kpi('reply', 'Ready to bill', sl_phAcc($e['billableSum'], true), count($e['billable']) . ' billable expense' . (count($e['billable']) === 1 ? '' : 's'), $e['billable'] ? 'up' : '') ?>
</section>
<?= $fin ?>
<?= $seg([['expenses', 'Expenses', 'accounting_expenses.php'], ['bills', 'Supplier bills', 'accounting_bills.php'], ['billable', 'Billable', 'accounting_expenses.php#billable']], $view) ?>
<?php if ($view === 'expenses'): ?>
<?= sl_mxSec('Expense register', $can['prepare'] ?? false ? 'Import' : '', 'accounting.php?view=expenses') ?>
<section class="mx-card mx-list">
<?php if (!$e['expenses']): ?><?= sl_mxEmpty('receipt', 'No expenses recorded yet', 'Fuel, utilities, customs and office costs entered under Expenses show here.', $can['prepare'] ?? false ? 'New expense' : '', 'accounting.php?view=expenses') ?>
<?php else: foreach ($e['expenses'] as $x): $billable = in_array((int) $x['id'], $e['billableIds'], true); ?>
<?= sl_mxRow($docIcon($x), (string) ($x['party'] !== '' ? $x['party'] : $x['description']), ($x['party'] !== '' && $x['description'] !== '' ? $x['description'] . ' · ' : '') . $x['account'] . ($billable ? ' · billable' : ''), ($billable ? sl_pill('Billable', 'transit') : $docPill($x)) . '<b>' . h(sl_phAcc((int) $x['amount'])) . '</b>', 'accounting.php?view=expenses') ?>
<?php endforeach; endif; ?>
</section>
<?php endif; ?>
<?= sl_mxSec('Supplier bills · approve, schedule, pay') ?>
<section class="mx-card mx-list">
<?php if (!$e['bills']): ?><?= sl_mxEmpty('file', 'No supplier bills yet', 'Airline, rent and telecom bills entered under Bills are approved and paid from here.', $can['prepare'] ?? false ? 'New bill' : '', 'accounting.php?view=bills') ?>
<?php else: foreach ($e['bills'] as $x):
    $paid = (int) $x['paid'] >= (int) $x['amount'] && $x['status'] === 'posted';
    $late = !$paid && $x['status'] === 'posted' && !empty($x['due_date']) && $x['due_date'] < date('Y-m-d') ? (int) ((strtotime(date('Y-m-d')) - strtotime($x['due_date'])) / 86400) : 0;
    $sub = $x['description'] !== '' ? $x['description'] . ' · ' : '';
    $sub .= $paid ? 'Paid' : (!empty($x['due_date']) ? ($late ? 'Due ' . sl_date($x['due_date'], 'j M') . ' · ' . $late . ' day' . ($late === 1 ? '' : 's') . ' late' : 'due ' . sl_date($x['due_date'], 'j M')) : sl_date($x['document_date'], 'j M'));
?>
<?= sl_mxRow($docIcon($x), (string) $x['party'], $sub, $docPill($x) . '<b>' . h(sl_phAcc((int) $x['amount'])) . '</b>', 'accounting.php?view=bills') ?>
<?php endforeach; endif; ?>
</section>
<?php if ($view === 'expenses'): ?>
<div id="billable"></div>
<?= sl_mxSec('Billable to customers · ready to bill') ?>
<section class="mx-card mx-list">
<?php if (!$e['billable']): ?><?= sl_mxEmpty('reply', 'Nothing waiting to be billed', 'Mark an expense as billable to a customer and it appears here until the billing run.') ?>
<?php else: foreach ($e['billable'] as $r): $cust = trim((string) ($r['customer'] ?? '')) ?: (string) $r['party']; ?>
<?= sl_mxRow(sl_initials($cust), $cust, (string) $r['description'] . (!empty($r['locker']) ? ' · ' . $r['locker'] : ''), '<b>' . h(sl_phAcc((int) $r['amount'])) . '</b>', !empty($r['customer_id']) ? sl_route('CustomerProfile') . '?id=' . (int) $r['customer_id'] : 'accounting.php?view=expenses', true) ?>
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
<?php if ($can['prepare'] ?? false): ?><a class="mx-btn<?= $e['billable'] && ($can['post'] ?? false) ? ' sec' : '' ?>" href="accounting.php?view=<?= $view === 'bills' ? 'bills' : 'expenses' ?>"><?= $view === 'bills' ? 'New bill' : 'New expense' ?></a><?php endif; ?>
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
<?= sl_phoneTop('Financial reports', '', ['back' => 'accounting.php'], $more) ?>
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
<?php foreach ($r['incomeLines'] as $l): ?><?= $kv('info', $l['name'], sl_phAcc($l['v'])) ?><?php endforeach; ?>
<?= $kv('dollar', 'Total income', sl_phAcc($r['income'])) ?>
<?php foreach ($r['expenseLines'] as $l): ?><?= $kv('dollar', $l['name'], sl_phAcc(-$l['v'])) ?><?php endforeach; ?>
<?php $other = $r['expense'] - array_sum(array_column($r['expenseLines'], 'v')); if ($other): ?><?= $kv('info', 'Other expenses', sl_phAcc(-$other)) ?><?php endif; ?>
<?= $kv('info', 'Net profit', sl_phAcc($r['profit'])) ?>
<?php endif; ?>
</section>
<?php elseif ($tab === 'bs'): ?>
<?= sl_mxSec('Balance sheet · ' . sl_date($to, 'j M Y')) ?>
<section class="mx-card mx-kv"><?= $kv('info', 'Assets', sl_phAcc($r['assets'])) ?><?= $kv('info', 'Liabilities', sl_phAcc($r['liabilities'])) ?><?= $kv('info', 'Equity', sl_phAcc($r['equity'])) ?></section>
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
<?php else: foreach ($r['tax'] as $t): ?><?= $kv('info', $t['account'] . ' · charged', sl_phAcc((int) round($t['charged'] * 100))) ?><?= $kv('info', $t['account'] . ' · paid / adjusted', sl_phAcc(-(int) round($t['paid'] * 100))) ?><?php endforeach; ?><?= $kv('info', 'Due to GRA', sl_phAcc($r['taxDue'])) ?><?php endif; ?>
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
<div class="mx-btns"><a class="mx-btn" href="<?= h($rep($report) . '&export=1') ?>"><i class="ic ic-sm i-download" aria-hidden="true"></i>Export CSV</a><a class="mx-btn sec" href="<?= h($rep($report)) ?>" onclick="window.print();return false;">Print</a></div>
<p class="mx-note">The segments show the report for <?= h($periodLabel) ?>. The full tables with every account are on the web Reports page.</p>
</main>
<?php /* ================================================================ other pages: compact list */ else: ?>
<?= sl_phoneTop((string) ($pages[$view] ?? 'Accounting'), 'Accounting', ['back' => 'accounting.php'], $more) ?>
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
