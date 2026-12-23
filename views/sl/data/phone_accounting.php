<?php
/**
 * Phone-only data for the Accounting screens (views/sl/phone/Accounting.php): M-Acct, M-AcctBank, M-AcctExpenses,
 * M-AcctReports. Reads through the same SwiftAccounting service ($d['service']) and helpers/accounting_reports.php
 * the web page uses; amounts are ledger minor units (pesewas), GHS.
 */

/** "GH₵1,234.56" from minor units; compact "GH₵412.8k" for KPI tiles. Negative amounts keep a leading minus. */
function sl_phAcc($minor, bool $compact = false): string
{
    $v = (int) $minor;
    $neg = $v < 0 ? '−' : '';
    $a = abs($v) / 100;
    if ($compact && $a >= 1000000) return $neg . 'GH₵' . rtrim(rtrim(number_format($a / 1000000, 2), '0'), '.') . 'M';
    if ($compact && $a >= 10000) return $neg . 'GH₵' . rtrim(rtrim(number_format($a / 1000, 1), '0'), '.') . 'k';
    return $neg . 'GH₵' . number_format($a, $compact ? 0 : 2);
}

/** Percent change text between two minor amounts: "+11% vs Oct" or ''. $first: nothing was posted before this month. */
function sl_phAccDelta(int $now, int $before, string $label, bool $first = false): string
{
    if ($before === 0) return $now && $first ? 'first month with figures' : '';
    $pct = (int) round(($now - $before) / abs($before) * 100);
    return ($pct >= 0 ? '+' : '') . $pct . '% vs ' . $label;
}

/** The overview screen: KPIs, trend bars, bank accounts, to-do counts. $dash = acc_dashboard(). */
function sl_phoneAccOverview(SwiftAccounting $s, array $dash, string $from, string $to): array
{
    $trend = (array) $dash['trend'];
    $n = count($trend);
    $cur = $n ? $trend[$n - 1] : ['income' => 0, 'expense' => 0];
    $prev = $n > 1 ? $trend[$n - 2] : ['income' => 0, 'expense' => 0, 'month' => ''];
    $prevLabel = $n > 1 ? date('M', strtotime($prev['month'] . '-01')) : 'last month';
    // figures posted before the latest month, also outside the chosen period
    $old = $s->query("SELECT COALESCE(SUM(a.type='income'),0) income, COALESCE(SUM(a.type='expense'),0) expense FROM cdb_acc_journals j JOIN cdb_acc_lines l ON l.journal_id=j.id JOIN cdb_acc_accounts a ON a.id=l.account_id WHERE j.status='posted' AND j.entry_date<?", [($cur['month'] ?? substr($to, 0, 7)) . '-01'])->fetch(PDO::FETCH_ASSOC);
    $profit = (int) $dash['income'] - (int) $dash['expense'];
    $margin = (int) $dash['income'] > 0 ? (int) round($profit / (int) $dash['income'] * 100) : 0;
    $bars = [];
    $max = 1;
    foreach ($trend as $t) $max = max($max, abs((int) $t['income'] - (int) $t['expense']));
    foreach (array_slice($trend, -6) as $t) {
        $p = (int) $t['income'] - (int) $t['expense'];
        $bars[] = ['l' => date('M', strtotime($t['month'] . '-01')), 'h' => max(4, (int) round(abs($p) / $max * 100)), 'c' => $p < 0 ? 'bad' : '', 'n' => $p, 'm' => $t['month']];
    }
    $spark = function (string $k) use ($trend): array {
        $vals = array_map(fn($t) => (int) $t[$k], array_slice($trend, -12));
        $m = max(1, ...array_merge([0], array_map('abs', $vals)));
        return array_map(fn($v) => ['c' => '', 'h' => 'height:' . max(8, (int) round(abs($v) / $m * 100)) . '%'], $vals);
    };
    $banks = [];
    foreach ((array) $dash['banks'] as $b) {
        $banks[] = ['id' => (int) $b['id'], 'name' => $b['name'], 'code' => $b['code'], 'cash' => $b['detail_type'] === 'cash', 'usd' => stripos((string) $b['name'], 'usd') !== false,
            'momo' => (bool) preg_match('/momo|mobile money|mtn|telecel|airteltigo|hubtel/i', (string) $b['name']), 'verified' => !empty($b['verified_at']), 'verifiedAt' => $b['verified_at'] ?? null, 'closing' => (int) $b['closing']];
    }
    $overdueBills = $s->query("SELECT COUNT(*) n, COALESCE(SUM(amount-paid),0) v, MIN(party) party FROM cdb_acc_documents WHERE kind='bill' AND status='posted' AND amount>paid AND due_date<CURDATE()")->fetch(PDO::FETCH_ASSOC);
    $unmatchedBank = $s->query("SELECT a.name, COUNT(*) n FROM cdb_acc_bank_lines b JOIN cdb_acc_accounts a ON a.id=b.account_id WHERE b.state='unmatched' GROUP BY a.id ORDER BY n DESC LIMIT 1")->fetch(PDO::FETCH_ASSOC);
    $draftJ = $s->query("SELECT description FROM cdb_acc_journals WHERE status='draft' ORDER BY id DESC LIMIT 1")->fetchColumn();
    return ['income' => (int) $dash['income'], 'expense' => (int) $dash['expense'], 'profit' => $profit, 'margin' => $margin,
        'incomeDelta' => sl_phAccDelta((int) $cur['income'], (int) $prev['income'], $prevLabel, !(int) $old['income']), 'expenseDelta' => sl_phAccDelta((int) $cur['expense'], (int) $prev['expense'], $prevLabel, !(int) $old['expense']),
        'cash' => (int) $dash['cash'], 'banks' => $banks, 'owed' => acc_minor($dash['live']['owing'] ?? 0), 'payable' => (int) $dash['payable'],
        'bars' => $bars, 'sparkIncome' => $spark('income'), 'sparkExpense' => $spark('expense'), 'sparkCash' => $spark('cash_in'),
        'pendingSync' => (int) $s->query('SELECT COUNT(*) FROM cdb_acc_sync_queue')->fetchColumn(), 'unmatched' => (int) $dash['unmatched'], 'unmatchedBank' => $unmatchedBank ?: null,
        'overdueBills' => $overdueBills ?: ['n' => 0, 'v' => 0, 'party' => ''], 'drafts' => (int) $dash['drafts'], 'draftText' => (string) ($draftJ ?: ''),
        'period' => sl_date($from, substr($from, 0, 7) === substr($to, 0, 7) ? 'j' : (substr($from, 0, 4) === substr($to, 0, 4) ? 'j M' : 'j M Y')) . '–' . sl_date($to, 'j M Y')];
}

/** Banking: accounts, the latest statement with its matching progress, suggested / unmatched lines, rules. */
function sl_phoneAccBanking(SwiftAccounting $s, array $dash, string $to): array
{
    $ov = sl_phoneAccOverview($s, $dash, $dash['from'], $to);
    $stmt = $s->query('SELECT st.*, a.name, a.code FROM cdb_acc_statements st JOIN cdb_acc_accounts a ON a.id=st.account_id ORDER BY st.status=\'draft\' DESC, st.end_date DESC LIMIT 1')->fetch(PDO::FETCH_ASSOC) ?: null;
    $stmtLines = $stmt ? $s->query('SELECT COUNT(*) total, SUM(state<>\'unmatched\') matched, COALESCE(SUM(CASE WHEN state=\'unmatched\' THEN amount ELSE 0 END),0) diff FROM cdb_acc_bank_lines WHERE account_id=? AND value_date BETWEEN ? AND ?', [$stmt['account_id'], $stmt['start_date'], $stmt['end_date']])->fetch(PDO::FETCH_ASSOC) : ['total' => 0, 'matched' => 0, 'diff' => 0];
    $unmatchedSum = (int) $s->query("SELECT COALESCE(SUM(amount),0) FROM cdb_acc_bank_lines WHERE state='unmatched'")->fetchColumn();
    $lines = $s->query("SELECT b.*, a.name bank, sa.name suggested_name, COALESCE(NULLIF(l.memo,''), j.description) ledger_desc, la.name ledger_account, la.code ledger_code
        FROM cdb_acc_bank_lines b JOIN cdb_acc_accounts a ON a.id=b.account_id LEFT JOIN cdb_acc_accounts sa ON sa.id=b.suggested_account
        LEFT JOIN cdb_acc_lines l ON l.id=b.matched_line LEFT JOIN cdb_acc_journals j ON j.id=l.journal_id LEFT JOIN cdb_acc_accounts la ON la.id=l.account_id
        ORDER BY b.state='unmatched' DESC, b.value_date DESC, b.id DESC LIMIT 6")->fetchAll(PDO::FETCH_ASSOC);
    $unmatched = $s->query("SELECT b.*, a.name bank, sa.name suggested_name, r.contains_text rule_text FROM cdb_acc_bank_lines b JOIN cdb_acc_accounts a ON a.id=b.account_id
        LEFT JOIN cdb_acc_accounts sa ON sa.id=b.suggested_account LEFT JOIN cdb_acc_rules r ON r.account_id=b.suggested_account AND r.active=1 AND b.description LIKE CONCAT('%', r.contains_text, '%')
        WHERE b.state='unmatched' ORDER BY b.value_date DESC LIMIT 8")->fetchAll(PDO::FETCH_ASSOC);
    $rules = $s->query('SELECT r.*, a.name account FROM cdb_acc_rules r JOIN cdb_acc_accounts a ON a.id=r.account_id WHERE r.active=1 ORDER BY r.priority, r.id LIMIT 12')->fetchAll(PDO::FETCH_ASSOC);
    $transfers = $s->query("SELECT j.id, j.entry_date, j.description, SUM(l.debit) amount FROM cdb_acc_journals j JOIN cdb_acc_lines l ON l.journal_id=j.id WHERE j.status='posted' AND j.source_key LIKE 'manual:%' AND NOT EXISTS (SELECT 1 FROM cdb_acc_lines x JOIN cdb_acc_accounts xa ON xa.id=x.account_id WHERE x.journal_id=j.id AND xa.detail_type NOT IN ('bank','cash')) GROUP BY j.id ORDER BY j.entry_date DESC, j.id DESC LIMIT 8")->fetchAll(PDO::FETCH_ASSOC);
    return $ov + ['stmt' => $stmt, 'stmtTotal' => (int) ($stmtLines['total'] ?? 0), 'stmtMatched' => (int) ($stmtLines['matched'] ?? 0), 'stmtDiff' => (int) ($stmtLines['diff'] ?? 0), 'unmatchedSum' => $unmatchedSum, 'lines' => $lines, 'unmatchedLines' => $unmatched, 'rules' => $rules, 'transfers' => $transfers];
}

/** Expenses & bills: register, supplier bills, billable expenses, where money goes. */
function sl_phoneAccExpenses(SwiftAccounting $s, array $dash, string $from, string $to): array
{
    $ov = sl_phoneAccOverview($s, $dash, $from, $to);
    $docs = fn(string $kind, int $limit) => $s->query('SELECT d.*, a.name account FROM cdb_acc_documents d JOIN cdb_acc_accounts a ON a.id=d.expense_account WHERE d.kind=? ORDER BY d.document_date DESC, d.id DESC LIMIT ' . $limit, [$kind])->fetchAll(PDO::FETCH_ASSOC);
    $expenses = $docs('expense', 8);
    $bills = $docs('bill', 8);
    $billable = $s->query("SELECT r.*, d.description, d.amount, d.party, CONCAT(u.fname,' ',u.lname) customer, u.locker FROM cdb_acc_rebill r JOIN cdb_acc_documents d ON d.id=r.document_id LEFT JOIN cdb_users u ON u.id=r.customer_id WHERE r.status='eligible' AND d.status='posted' ORDER BY r.marked_at DESC LIMIT 8")->fetchAll(PDO::FETCH_ASSOC);
    $billableIds = array_map(fn($r) => (int) $r['document_id'], $billable);
    $bill = $s->query("SELECT COUNT(*) n, COALESCE(SUM(amount-paid),0) v FROM cdb_acc_documents WHERE kind='bill' AND status='posted' AND amount>paid")->fetch(PDO::FETCH_ASSOC);
    $cats = array_slice((array) $dash['categories'], 0, 5);
    $catMax = max(1, ...array_merge([0], array_map(fn($c) => (int) $c['amount'], $cats)));
    return $ov + ['expenses' => $expenses, 'bills' => $bills, 'billable' => $billable, 'billableIds' => $billableIds, 'billableSum' => array_sum(array_map(fn($r) => (int) $r['amount'], $billable)),
        'billN' => (int) ($bill['n'] ?? 0), 'billV' => (int) ($bill['v'] ?? 0), 'cats' => $cats, 'catMax' => $catMax];
}

/** Reports: P&L lines, balance sheet totals, cash-flow activities and tax liability for the chosen range. */
function sl_phoneAccReports(SwiftAccounting $s, string $from, string $to): array
{
    $accounts = acc_financials($s, $from, $to);
    $incomeLines = []; $expenseLines = []; $income = 0; $expense = 0; $assets = 0; $liabilities = 0; $equity = 0;
    foreach ($accounts as $a) {
        $net = (int) $a['debit'] - (int) $a['credit'];
        if ($a['type'] === 'income' && $net !== 0) { $incomeLines[] = ['name' => $a['name'], 'v' => -$net]; $income -= $net; }
        if ($a['type'] === 'expense' && $net !== 0) { $expenseLines[] = ['name' => $a['name'], 'v' => $net]; $expense += $net; }
        if ($a['type'] === 'asset') $assets += (int) $a['closing'];
        if ($a['type'] === 'liability') $liabilities -= (int) $a['closing'];
        if ($a['type'] === 'equity') $equity -= (int) $a['closing'];
    }
    usort($incomeLines, fn($x, $y) => $y['v'] <=> $x['v']);
    usort($expenseLines, fn($x, $y) => $y['v'] <=> $x['v']);
    $profit = $income - $expense;
    $equity += $profit; // current-period result closes to equity
    $cash = [];
    try { foreach (acc_report($s, 'cash_flows', $from, $to) as $r) $cash[] = ['activity' => ucfirst((string) ($r['Activity'] ?: 'operating')), 'net' => acc_parseMoney($r['Net']), 'in' => acc_parseMoney($r['Receipts']), 'out' => acc_parseMoney($r['Payments'])]; } catch (Throwable $e) { $cash = []; }
    $cashMax = max(1, ...array_merge([0], array_map(fn($c) => abs((int) round($c['net'] * 100)), $cash)));
    $tax = [];
    try { foreach (acc_report($s, 'tax_liability', $from, $to) as $r) $tax[] = ['account' => (string) ($r['Account'] ?? $r['Tax box'] ?? ''), 'charged' => acc_parseMoney($r['Charged']), 'paid' => acc_parseMoney($r['Paid / adjusted']), 'due' => acc_parseMoney($r['Liability'])]; } catch (Throwable $e) { $tax = []; }
    $taxDue = array_sum(array_map(fn($t) => $t['due'], $tax));
    return ['incomeLines' => array_slice($incomeLines, 0, 4), 'expenseLines' => array_slice($expenseLines, 0, 4), 'income' => $income, 'expense' => $expense, 'profit' => $profit,
        'margin' => $income > 0 ? (int) round($profit / $income * 100) : 0, 'assets' => $assets, 'liabilities' => $liabilities, 'equity' => $equity, 'cash' => $cash, 'cashMax' => $cashMax, 'tax' => $tax, 'taxDue' => (int) round($taxDue * 100)];
}
