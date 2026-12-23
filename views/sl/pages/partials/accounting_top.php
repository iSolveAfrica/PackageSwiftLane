<?php
/**
 * Figures and charts at the top of each accounting page (not the dashboard, which has its own).
 * Uses $view, $s (SwiftAccounting), $d. Read-only queries; any failure hides the strip.
 */
$q = function (string $sql, array $a = []) use ($s) {
    try { return $s->query($sql, $a)->fetchAll(PDO::FETCH_ASSOC); } catch (Throwable $e) { return []; }
};
$one = function (string $sql, array $a = []) use ($s) {
    try { return $s->query($sql, $a)->fetchColumn(); } catch (Throwable $e) { return 0; }
};
$from = $d['from']; $to = $d['to'];
$monthLabels = function (string $from, string $to): array {
    $out = [];
    for ($m = new DateTimeImmutable(substr($from, 0, 7) . '-01'); $m->format('Y-m') <= substr($to, 0, 7) && count($out) < 36; $m = $m->modify('+1 month')) $out[$m->format('Y-m')] = $m->format('M y');
    return $out;
};
$tiles = []; $charts = [];

switch ($view) {
    case 'banking':
        $banks = array_values(array_filter(acc_financials($s, $from, $to), fn($a) => in_array($a['detail_type'], ['bank', 'cash'], true)));
        $total = array_sum(array_map(fn($a) => (int) $a['closing'], $banks));
        $st = array_column($q('SELECT state, COUNT(*) n, COALESCE(SUM(ABS(amount)),0) amt FROM cdb_acc_bank_lines GROUP BY state'), null, 'state');
        $un = (int) ($st['unmatched']['n'] ?? 0); $mt = (int) ($st['matched']['n'] ?? 0) + (int) ($st['categorized']['n'] ?? 0);
        $all = array_sum(array_map(fn($r) => (int) $r['n'], $st));
        $tiles[] = acc_kpi('dollar', 'blue', 'Cash & bank balance', acc_money($total), count($banks) . ' account' . (count($banks) === 1 ? '' : 's'));
        $tiles[] = acc_kpi('alert', $un ? 'orange' : 'green', 'To match', (string) $un, $un ? 'bank lines waiting' : 'everything matched');
        $tiles[] = acc_kpi('check', 'green', 'Matched', $all ? round(100 * $mt / $all) . '%' : '—', $mt . ' of ' . $all . ' lines');
        $tiles[] = acc_kpi('calendar', 'violet', 'Last import', (string) ($one('SELECT DATE_FORMAT(MAX(created_at),"%e %b %Y") FROM cdb_acc_bank_lines') ?: '—'), 'statement lines');
        $cards = '<div class="acx-banks">';
        foreach ($banks as $i => $b) {
            $cards .= '<a class="acx-bank" href="accounting_reports.php?report=account_history&amp;account=' . (int) $b['id'] . '"><span class="acx-bank-ic"><i class="ic i-' . ($b['detail_type'] === 'cash' ? 'dollar' : 'layers') . '" aria-hidden="true"></i></span><span class="acx-bank-n"><b>' . h($b['name']) . '</b><small>' . h(trim(($b['bank_name'] ?? '') . ' ' . ($b['bank_number'] ? '· ' . substr((string) $b['bank_number'], -4) : '')) ?: ucfirst($b['detail_type'])) . '</small></span><span class="acx-bank-v">' . h(acc_money((int) $b['closing'])) . (!empty($b['verified_at']) ? '<small class="ok"><i class="ic ic-sm i-check" aria-hidden="true"></i> verified</small>' : '<small>not verified</small>') . '</span></a>';
        }
        $cards .= $banks ? '</div>' : '</div>' . acc_noData('No bank or cash accounts yet. Add one below.');
        $charts[] = ['Bank accounts', 'Posted balances through ' . sl_date($to, 'j M Y'), 'layers', $cards, 'wide'];
        $charts[] = ['Feed status', 'Every imported statement line', 'activity', acc_svgDonut([['Matched / posted', $mt, 'var(--ch-1)'], ['To match', $un, 'var(--ch-3)'], ['Ignored', (int) ($st['ignored']['n'] ?? 0), 'var(--muted)']], 'lines', 'Feed status', true)];
        $months = $monthLabels($from, $to);
        $rows = array_column($q("SELECT DATE_FORMAT(value_date,'%Y-%m') m, SUM(GREATEST(amount,0)) dep, SUM(GREATEST(-amount,0)) wd FROM cdb_acc_bank_lines WHERE value_date BETWEEN ? AND ? AND state<>'ignored' GROUP BY m", [$from, $to]), null, 'm');
        $charts[] = ['Deposits and withdrawals', 'Imported bank lines by month', 'chart', acc_svgCombo(array_values($months), [['Deposits', array_map(fn($k) => (int) ($rows[$k]['dep'] ?? 0), array_keys($months)), 'var(--ch-1)'], ['Withdrawals', array_map(fn($k) => (int) ($rows[$k]['wd'] ?? 0), array_keys($months)), 'var(--ch-5)']], null, 'Deposits and withdrawals', false, 220), 'full'];
        break;

    case 'accounts':
        $fin = acc_financials($s, $from, $to);
        $by = ['asset' => 0, 'liability' => 0, 'equity' => 0, 'income' => 0, 'expense' => 0];
        foreach ($fin as $a) $by[$a['type']] = ($by[$a['type']] ?? 0) + abs((int) $a['closing']);
        $n = array_count_values(array_column($fin, 'type'));
        $tiles[] = acc_kpi('layers', 'blue', 'Accounts', (string) count($fin), count(array_filter($fin, fn($a) => (int) $a['active'])) . ' active');
        $tiles[] = acc_kpi('dollar', 'green', 'Assets', acc_money($by['asset']), ($n['asset'] ?? 0) . ' accounts');
        $tiles[] = acc_kpi('receipt', 'orange', 'Liabilities', acc_money($by['liability']), ($n['liability'] ?? 0) . ' accounts');
        $tiles[] = acc_kpi('chart', 'violet', 'Equity', acc_money($by['equity']), ($n['equity'] ?? 0) . ' accounts');
        $charts[] = ['Balance by account type', 'Absolute closing balances', 'layers', acc_svgDonut([['Assets', $by['asset'], 'var(--ch-2)'], ['Liabilities', $by['liability'], 'var(--ch-5)'], ['Equity', $by['equity'], 'var(--ch-4)'], ['Income', $by['income'], 'var(--ch-1)'], ['Expenses', $by['expense'], 'var(--ch-3)']], 'balance')];
        $top = $fin; usort($top, fn($a, $b) => abs((int) $b['closing']) <=> abs((int) $a['closing']));
        $charts[] = ['Largest balances', 'Top accounts by size', 'chart', acc_hbars(array_map(fn($a) => [$a['code'] . ' ' . $a['name'], abs((int) $a['closing']), 'accounting_reports.php?report=account_history&account=' . (int) $a['id']], $top), 'var(--ch-2)', 8), 'wide'];
        break;

    case 'bills':
    case 'expenses':
        break; /* these pages draw their own stats (partials/accounting_docs.php) */
        $kind = $view === 'bills' ? 'bill' : 'expense';
        $st = array_column($q('SELECT status, COUNT(*) n, COALESCE(SUM(amount),0) amt, COALESCE(SUM(amount-paid),0) open FROM cdb_acc_documents WHERE kind=? GROUP BY status', [$kind]), null, 'status');
        $over = $q("SELECT COUNT(*) n, COALESCE(SUM(amount-paid),0) amt FROM cdb_acc_documents WHERE kind=? AND status='posted' AND amount>paid AND due_date<CURDATE()", [$kind])[0] ?? ['n' => 0, 'amt' => 0];
        $week = $q("SELECT COUNT(*) n, COALESCE(SUM(amount-paid),0) amt FROM cdb_acc_documents WHERE kind=? AND status='posted' AND amount>paid AND due_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)", [$kind])[0] ?? ['n' => 0, 'amt' => 0];
        $tiles[] = acc_kpi('file', 'amber', 'Drafts to approve', (string) (int) ($st['draft']['n'] ?? 0), acc_money((int) ($st['draft']['amt'] ?? 0)));
        if ($kind === 'bill') {
            $tiles[] = acc_kpi('receipt', 'blue', 'Unpaid bills', acc_money((int) ($st['posted']['open'] ?? 0)), (int) ($st['posted']['n'] ?? 0) . ' posted');
            $tiles[] = acc_kpi('alert', (int) $over['n'] ? 'pink' : 'green', 'Overdue', acc_money((int) $over['amt']), (int) $over['n'] . ' bill' . ((int) $over['n'] === 1 ? '' : 's'));
            $tiles[] = acc_kpi('calendar', 'violet', 'Due in 7 days', acc_money((int) $week['amt']), (int) $week['n'] . ' bill' . ((int) $week['n'] === 1 ? '' : 's'));
        } else {
            $tiles[] = acc_kpi('receipt', 'blue', 'Recorded expenses', acc_money((int) ($st['posted']['amt'] ?? 0)), (int) ($st['posted']['n'] ?? 0) . ' posted');
            $rb = $q("SELECT r.status, COUNT(*) n, COALESCE(SUM(d.amount),0) amt FROM cdb_acc_rebill r JOIN cdb_acc_documents d ON d.id=r.document_id WHERE r.status='billed' OR d.status='posted' GROUP BY r.status");
            $rb = array_column($rb, null, 'status');
            $tiles[] = acc_kpi('send', 'green', 'Ready to rebill', acc_money((int) ($rb['eligible']['amt'] ?? 0)), (int) ($rb['eligible']['n'] ?? 0) . ' to customers');
            $tiles[] = acc_kpi('check', 'violet', 'Rebilled', acc_money((int) ($rb['billed']['amt'] ?? 0)), (int) ($rb['billed']['n'] ?? 0) . ' expenses');
        }
        $payees = $q('SELECT party, SUM(amount) amt FROM cdb_acc_documents WHERE kind=? AND status<>? AND document_date BETWEEN ? AND ? GROUP BY party ORDER BY amt DESC LIMIT 8', [$kind, 'cancelled', $from, $to]);
        $charts[] = [$kind === 'bill' ? 'Top suppliers' : 'Top payees', sl_date($from, 'j M') . ' – ' . sl_date($to, 'j M Y'), 'users', acc_hbars(array_map(fn($r) => [$r['party'], (int) $r['amt']], $payees), $kind === 'bill' ? 'var(--ch-5)' : 'var(--ch-3)'), 'wide'];
        $cats = $q('SELECT a.name, SUM(d.amount) amt FROM cdb_acc_documents d JOIN cdb_acc_accounts a ON a.id=d.expense_account WHERE d.kind=? AND d.status<>? AND d.document_date BETWEEN ? AND ? GROUP BY a.id ORDER BY amt DESC LIMIT 6', [$kind, 'cancelled', $from, $to]);
        $charts[] = ['By account', 'Where the money goes', 'chart', acc_svgDonut(array_map(fn($r) => [$r['name'], (int) $r['amt']], $cats), 'spent')];
        if ($kind === 'bill') {
            $ap = acc_ageingTotals(acc_report($s, 'ap_summary', $from, $to));
            $charts[] = ['Payables ageing', 'Unpaid bills by days past due', 'clock', acc_ageing($ap), 'wide'];
        }
        break;

    case 'journals':
        $st = array_column($q("SELECT status, COUNT(*) n FROM cdb_acc_journals WHERE entry_date BETWEEN ? AND ? GROUP BY status", [$from, $to]), 'n', 'status');
        $rev = (int) $one("SELECT COUNT(*) FROM cdb_acc_journals WHERE reversal_of IS NOT NULL AND entry_date BETWEEN ? AND ?", [$from, $to]);
        $man = (int) $one("SELECT COUNT(*) FROM cdb_acc_journals WHERE source_key LIKE 'manual:%' AND entry_date BETWEEN ? AND ?", [$from, $to]);
        $tiles[] = acc_kpi('book', 'blue', 'Posted', (string) (int) ($st['posted'] ?? 0), 'journals in period');
        $tiles[] = acc_kpi('file', (int) ($st['draft'] ?? 0) ? 'amber' : 'green', 'Drafts', (string) (int) ($st['draft'] ?? 0), 'waiting to post', null, true, [], '#drafts');
        $tiles[] = acc_kpi('edit', 'violet', 'Manual entries', (string) $man, 'entered by hand');
        $tiles[] = acc_kpi('refresh', 'orange', 'Reversals', (string) $rev, 'correcting journals');
        $months = $monthLabels($from, $to);
        $rows = array_column($q("SELECT DATE_FORMAT(j.entry_date,'%Y-%m') m, COUNT(DISTINCT j.id) n, SUM(l.debit) amt FROM cdb_acc_journals j JOIN cdb_acc_lines l ON l.journal_id=j.id WHERE j.status='posted' AND j.entry_date BETWEEN ? AND ? GROUP BY m", [$from, $to]), null, 'm');
        $charts[] = ['Posted value by month', 'Total debits of posted journals', 'chart', acc_svgCombo(array_values($months), [['Posted debits', array_map(fn($k) => (int) ($rows[$k]['amt'] ?? 0), array_keys($months)), 'var(--ch-4)']], null, 'Posted value by month', false, 210), 'full'];
        break;

    case 'register':
    case 'transfers':
    case 'checks':
        $pred = ['register' => '1=1', 'transfers' => "NOT EXISTS (SELECT 1 FROM cdb_acc_lines x JOIN cdb_acc_accounts y ON y.id=x.account_id WHERE x.journal_id=j.id AND y.detail_type NOT IN('bank','cash'))", 'checks' => "j.source_key LIKE 'check:%'"][$view];
        $rows = $q("SELECT DATE_FORMAT(j.entry_date,'%Y-%m') m, COUNT(DISTINCT j.id) n, SUM(CASE WHEN a.detail_type IN('bank','cash') THEN l.debit ELSE 0 END) inn, SUM(CASE WHEN a.detail_type IN('bank','cash') THEN l.credit ELSE 0 END) outt FROM cdb_acc_journals j JOIN cdb_acc_lines l ON l.journal_id=j.id JOIN cdb_acc_accounts a ON a.id=l.account_id WHERE j.status='posted' AND j.entry_date BETWEEN ? AND ? AND $pred GROUP BY m", [$from, $to]);
        $cnt = array_sum(array_column($rows, 'n')); $in = array_sum(array_column($rows, 'inn')); $out = array_sum(array_column($rows, 'outt'));
        $icon = ['register' => 'book', 'transfers' => 'refresh', 'checks' => 'file'][$view];
        $tiles[] = acc_kpi($icon, 'blue', $view === 'checks' ? 'Checks written' : ($view === 'transfers' ? 'Transfers' : 'Entries'), (string) $cnt, 'in this period');
        if ($view === 'transfers') $tiles[] = acc_kpi('dollar', 'violet', 'Amount moved', acc_money((int) $in), 'between your accounts');
        else {
            if ($view === 'register') $tiles[] = acc_kpi('download', 'green', 'Money received', acc_money((int) $in), 'into bank and cash');
            $tiles[] = acc_kpi('send', 'orange', 'Money paid', acc_money((int) $out), 'out of bank and cash');
        }
        if ($view === 'checks') $tiles[] = acc_kpi('alert', 'pink', 'Voided', (string) (int) $one("SELECT COUNT(*) FROM cdb_acc_journals WHERE source_key LIKE 'check-void:%'"), 'checks');
        $months = $monthLabels($from, $to); $byM = array_column($rows, null, 'm');
        $series = $view === 'transfers' ? [['Moved', array_map(fn($k) => (int) ($byM[$k]['inn'] ?? 0), array_keys($months)), 'var(--ch-4)']]
            : array_values(array_filter([$view === 'register' ? ['Received', array_map(fn($k) => (int) ($byM[$k]['inn'] ?? 0), array_keys($months)), 'var(--ch-1)'] : null, ['Paid', array_map(fn($k) => (int) ($byM[$k]['outt'] ?? 0), array_keys($months)), 'var(--ch-5)']]));
        $charts[] = ['By month', 'Posted ' . strtolower($d['pages'][$view]), 'chart', acc_svgCombo(array_values($months), $series, null, $d['pages'][$view] . ' by month', false, 210), 'full'];
        break;

    case 'reconcile':
        $stm = $q('SELECT s.*, a.name FROM cdb_acc_statements s JOIN cdb_acc_accounts a ON a.id=s.account_id ORDER BY s.end_date DESC LIMIT 6');
        $done = count(array_filter($stm, fn($r) => $r['status'] === 'completed'));
        $un = (int) $one("SELECT COUNT(*) FROM cdb_acc_bank_lines WHERE state='unmatched'");
        $tiles[] = acc_kpi('check', 'green', 'Reconciled statements', (string) $done, 'of the latest ' . count($stm));
        $tiles[] = acc_kpi('alert', $un ? 'orange' : 'green', 'Lines to match', (string) $un, 'before completing', null, true, [], 'accounting_banking.php');
        $tiles[] = acc_kpi('calendar', 'violet', 'Reconciled through', (string) ($one("SELECT DATE_FORMAT(MAX(end_date),'%e %b %Y') FROM cdb_acc_statements WHERE status='completed'") ?: '—'), 'latest completed');
        $prog = '<div class="acx-recon">';
        foreach ($stm as $r) {
            $lines = $q('SELECT state, COUNT(*) n, COALESCE(SUM(amount),0) amt FROM cdb_acc_bank_lines WHERE account_id=? AND value_date BETWEEN ? AND ? GROUP BY state', [$r['account_id'], $r['start_date'], $r['end_date']]);
            $tot = array_sum(array_column($lines, 'n')); $ok = 0; $moved = 0;
            foreach ($lines as $l) { if ($l['state'] !== 'unmatched') $ok += (int) $l['n']; if ($l['state'] === 'matched' || $l['state'] === 'categorized') $moved += (int) $l['amt']; }
            $pct = $tot ? round(100 * $ok / $tot) : 0;
            $diff = (int) $r['closing'] - ((int) $r['opening'] + $moved);
            $prog .= '<div class="acx-rc"><div class="acx-rc-h"><b>' . h($r['name']) . '</b><span>' . h(sl_date($r['start_date'], 'j M') . ' – ' . sl_date($r['end_date'], 'j M Y')) . '</span>' . ($r['status'] === 'completed' ? sl_pill('Reconciled', 'delivered') : sl_pill($diff === 0 && $pct === 100 ? 'Ready to complete' : 'In progress', $diff === 0 && $pct === 100 ? 'onway' : 'pending')) . '</div><div class="acx-rc-bar"><i style="width:' . $pct . '%"></i></div><div class="acx-rc-f"><span>' . $ok . ' of ' . $tot . ' lines cleared</span><span>Difference <b class="' . ($diff ? 'bad' : 'ok') . '">' . h(acc_money($diff)) . '</b></span></div></div>';
        }
        $prog .= $stm ? '</div>' : '</div>' . acc_noData('No statements yet. Start one below.');
        $charts[] = ['Statements', 'Matched lines and the remaining difference', 'check', $prog, 'full'];
        break;

    case 'budgets':
        $year = (int) date('Y');
        $bud = array_column($q("SELECT b.month, SUM(b.amount) amt FROM cdb_acc_budgets b JOIN cdb_acc_accounts a ON a.id=b.account_id WHERE b.year=? AND a.type='expense' GROUP BY b.month", [$year]), 'amt', 'month');
        $act = array_column($q("SELECT MONTH(j.entry_date) m, SUM(l.debit-l.credit) amt FROM cdb_acc_journals j JOIN cdb_acc_lines l ON l.journal_id=j.id JOIN cdb_acc_accounts a ON a.id=l.account_id WHERE j.status='posted' AND a.type='expense' AND YEAR(j.entry_date)=? GROUP BY m", [$year]), 'amt', 'm');
        $ib = array_column($q("SELECT b.month, SUM(b.amount) amt FROM cdb_acc_budgets b JOIN cdb_acc_accounts a ON a.id=b.account_id WHERE b.year=? AND a.type='income' GROUP BY b.month", [$year]), 'amt', 'month');
        $labels = []; $bv = []; $av = [];
        for ($m = 1; $m <= 12; $m++) { $labels[] = date('M', mktime(0, 0, 0, $m, 1)); $bv[] = (int) ($bud[$m] ?? 0); $av[] = (int) ($act[$m] ?? 0); }
        $ytdB = array_sum(array_slice($bv, 0, (int) date('n'))); $ytdA = array_sum(array_slice($av, 0, (int) date('n')));
        $tiles[] = acc_kpi('calendar', 'blue', 'Expense budget ' . $year, acc_money(array_sum($bv)), 'full year');
        $tiles[] = acc_kpi('receipt', 'orange', 'Spent to date', acc_money($ytdA), 'vs ' . acc_money($ytdB) . ' budgeted');
        $tiles[] = acc_kpi($ytdA > $ytdB ? 'alert' : 'check', $ytdA > $ytdB ? 'pink' : 'green', $ytdA > $ytdB ? 'Over budget' : 'Under budget', acc_money(abs($ytdB - $ytdA)), $ytdB ? round(100 * $ytdA / $ytdB) . '% of year-to-date budget used' : 'no budget set');
        $tiles[] = acc_kpi('dollar', 'green', 'Income budget ' . $year, acc_money(array_sum(array_map('intval', $ib))), 'full year');
        $charts[] = ['Expense budget vs actual', $year . ' · bars are budget, line is actual spend', 'chart', acc_svgCombo($labels, [['Budget', $bv, 'color-mix(in srgb,var(--ch-2) 45%,transparent)']], ['Actual', $av, 'var(--ch-5)'], 'Expense budget vs actual', false, 240), 'full'];
        break;

    case 'rules':
        $r = $q('SELECT r.active, COALESCE(x.enabled,0) auto FROM cdb_acc_rules r LEFT JOIN cdb_acc_rule_automation x ON x.rule_id=r.id');
        $sug = (int) $one("SELECT COUNT(*) FROM cdb_acc_bank_lines WHERE state='unmatched' AND suggested_account IS NOT NULL");
        $tiles[] = acc_kpi('filter', 'blue', 'Rules', (string) count($r), count(array_filter($r, fn($x) => $x['active'])) . ' active');
        $tiles[] = acc_kpi('bolt', 'violet', 'Automatic', (string) count(array_filter($r, fn($x) => $x['auto'])), 'post without review');
        $tiles[] = acc_kpi('spark', 'green', 'Suggestions waiting', (string) $sug, 'bank lines with a category', null, true, [], 'accounting_banking.php');
        break;

    case 'transactions':
        $qn = (int) $one('SELECT COUNT(*) FROM cdb_acc_sync_queue');
        $err = (int) $one('SELECT COUNT(*) FROM cdb_acc_sync_queue WHERE last_error IS NOT NULL AND last_error<>""');
        $src = (int) $one('SELECT COUNT(*) FROM cdb_acc_source_state');
        $tiles[] = acc_kpi('refresh', $qn ? 'amber' : 'green', 'Waiting to post', (string) $qn, 'shipment invoices and payments');
        $tiles[] = acc_kpi('alert', $err ? 'pink' : 'green', 'Need attention', (string) $err, $err ? 'failed to post' : 'no errors');
        $tiles[] = acc_kpi('link', 'blue', 'Mapped sources', (string) $src, 'linked to the ledger');
        $tiles[] = acc_kpi('clock', 'violet', 'Last sync', (string) ($one("SELECT DATE_FORMAT(MAX(updated_at),'%e %b, %H:%i') FROM cdb_acc_source_state") ?: '—'), 'shipping revenue');
        break;

    case 'settings':
        $closed = (string) $one('SELECT closed_through FROM cdb_acc_settings WHERE id=1');
        $tiles[] = acc_kpi('lock', 'violet', 'Books closed through', $closed ? sl_date($closed, 'j M Y') : 'Open', 'no posting before this date');
        $tiles[] = acc_kpi('calendar', 'blue', 'Financial year starts', date('F', mktime(0, 0, 0, max(1, (int) $one('SELECT fiscal_month FROM cdb_acc_settings WHERE id=1')), 1)), 'fiscal month');
        $tiles[] = acc_kpi('layers', 'green', 'Detail types', (string) (int) $one('SELECT COUNT(*) FROM cdb_acc_detail_types'), 'for new accounts');
        $tiles[] = acc_kpi('file', 'orange', 'Audit entries', (string) (int) $one('SELECT COUNT(*) FROM cdb_acc_audit'), 'every change recorded');
        break;
}

if ($tiles): ?>
<div class="acx-kpis" style="--n:<?= count($tiles) ?>"><?= implode('', $tiles) ?></div>
<?php endif;
if ($charts): ?>
<div class="acx-charts">
<?php foreach ($charts as $c): ?>
  <section class="acx-card <?= h($c[4] ?? '') ?>"><header class="acx-card-h"><span class="acx-card-ic"><i class="ic ic-sm i-<?= h($c[2]) ?>" aria-hidden="true"></i></span><div><h2><?= h($c[0]) ?></h2><p><?= h($c[1]) ?></p></div></header><?= $c[3] ?></section>
<?php endforeach; ?>
</div>
<?php endif;
