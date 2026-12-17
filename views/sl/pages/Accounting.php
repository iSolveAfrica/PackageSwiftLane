<?php
/** Shared accounting workspace, with source-linked books and explicit posting actions. */
$view=$d['view'];$dash=$d['dashboard'];$can=$d['can'];$s=$d['service'];
$GLOBALS['accViewData']=$d;
function acc_form(string $action,string $label,int $id=0): void {
    global $accViewData;
    $d=$accViewData;
    echo '<form method="post" class="ac-form"><input type="hidden" name="_csrf_token" value="'.h(cdp_csrf_token()).'"><input type="hidden" name="action" value="'.h($action).'"><input type="hidden" name="id" value="'.$id.'"><input type="hidden" name="request_key" value="'.h($d['request_key']).'">';
    if ($label!=='') echo '<h3>'.h($label).'</h3>';
}
function acc_field(string $name,string $label,string $type='text',string $value='',bool $required=true): void {
    echo '<label>'.h($label).'<input name="'.h($name).'" type="'.h($type).'" value="'.h($value).'"'.($required?' required':'').($type==='number'?' step="0.01"':'').'></label>';
}
function acc_select(string $name,string $label,array $options,string $selected=''): void {
    echo '<label>'.h($label).'<select name="'.h($name).'">';
    foreach ($options as $value=>$text) echo '<option value="'.h((string)$value).'"'.((string)$value===$selected?' selected':'').'>'.h($text).'</option>';
    echo '</select></label>';
}
function acc_accountSelect(string $name,string $label,string $filter='',string $selected=''): void {
    global $accViewData;
    $d=$accViewData;
    $options=[];
    foreach ($d['accounts'] as $a) {
        if (!$a['active']) continue;
        if ($filter==='bank' && !in_array($a['detail_type'],['bank','cash'],true)) continue;
        if ($filter==='cost' && !in_array($a['type'],['expense','asset'],true)) continue;
        if ($filter==='budget' && !in_array($a['type'],['income','expense'],true)) continue;
        $options[$a['id']]=$a['code'].' · '.$a['name'];
    }
    acc_select($name,$label,$options,$selected);
}
function acc_end(string $button): void {
    echo '<div class="ac-form-actions"><button class="ac-button" type="submit">'.h($button).'</button></div></form>';
}
function acc_import(string $action,string $title,string $header): void {
    echo '<details class="ac-panel"><summary>'.h($title).'</summary>';
    acc_form($action,'');
    echo '<label>CSV file<input type="file" accept=".csv,text/csv" data-bank-csv></label><label>CSV data<textarea name="csv" rows="6" required placeholder="'.h($header).'">'.h($header).'
</textarea></label><p class="ac-note">Use the headers shown above and at most 2,000 rows. The entire import is rolled back if a row fails validation.</p>';
    acc_end('Import CSV');echo '</details>';
}
function acc_table(array $rows,string $empty='No records for this selection.'): void {
    if (!$rows) {echo '<div class="ac-empty"><span aria-hidden="true">—</span><p>'.h($empty).'</p></div>';return;}
    $headers=[];foreach ($rows as $r) $headers=array_values(array_unique(array_merge($headers,array_keys($r))));
    echo '<div class="ac-table-wrap"><table class="ac-table"><thead><tr>';
    foreach ($headers as $header) echo '<th scope="col">'.h($header).'</th>';
    echo '</tr></thead><tbody>';
    foreach ($rows as $r) {echo '<tr>';foreach ($headers as $header) echo '<td>'.h((string)($r[$header]??'')).'</td>';echo '</tr>';}
    echo '</tbody></table></div>';
}
$today=date('Y-m-d');
?>
<?php
require_once CDP_ROOT . '/helpers/accounting_charts.php';
$acxMeta = [
    'dashboard' => ['grid', 'Your money at a glance: profit, cash, what customers owe and what you owe.'],
    'banking' => ['layers', 'Bank and cash accounts, statement imports and matching.'],
    'transactions' => ['refresh', 'Shipment invoices and payments flowing into the ledger.'],
    'register' => ['book', 'Quickly record money received from customers and paid to suppliers.'],
    'bills' => ['receipt', 'Supplier bills: approve, schedule and pay.'],
    'checks' => ['file', 'Checks written from your bank accounts.'],
    'expenses' => ['receipt', 'Day-to-day spending, receipts and costs to rebill to customers.'],
    'rules' => ['filter', 'Rules that categorise bank lines automatically.'],
    'journals' => ['book', 'Record adjustments directly in the general ledger.'],
    'transfers' => ['refresh', 'Move money between your bank and cash accounts.'],
    'accounts' => ['layers', 'Your chart of accounts: assets, liabilities, equity, income and expenses.'],
    'reconcile' => ['check', 'Match your books to bank statements, line by line.'],
    'budgets' => ['calendar', 'Plan income and spending and track it month by month.'],
    'reports' => ['chart', 'Business overview, bookkeeping, tax, receivables, payables and budget reports.'],
    'settings' => ['cog', 'Financial year, period closing, mappings and account set-up.'],
];
$acxGroups = ['Overview' => ['dashboard', 'reports'], 'Money in & out' => ['banking', 'register', 'transfers', 'reconcile', 'rules'], 'Payables' => ['bills', 'checks', 'expenses'],
    'Ledger' => ['journals', 'accounts', 'transactions'], 'Plan' => ['budgets'], 'Setup' => ['settings']];
$acxHref = fn(string $k) => $k === 'dashboard' ? 'accounting.php' : 'accounting_' . $k . '.php';
$acxSelf = $acxHref($view);
$acxQ = function (array $p) use ($d, $acxSelf, $view) {
    $base = ['from' => $d['from'], 'to' => $d['to']];
    if ($view === 'reports') { $base['report'] = $d['report']; if ($d['account']) $base['account'] = $d['account']; }
    return $acxSelf . '?' . http_build_query(array_merge($base, $p));
};
$t = new DateTimeImmutable('today');
$acxPresets = [
    'This month' => [$t->format('Y-m-01'), $t->format('Y-m-d')],
    'Last month' => [$t->modify('first day of last month')->format('Y-m-d'), $t->modify('last day of last month')->format('Y-m-d')],
    'This quarter' => [$t->format('Y') . '-' . sprintf('%02d', 3 * intdiv((int) $t->format('n') - 1, 3) + 1) . '-01', $t->format('Y-m-d')],
    'Year to date' => [$t->format('Y-01-01'), $t->format('Y-m-d')],
    'Last 12 months' => [$t->modify('-11 months')->format('Y-m-01'), $t->format('Y-m-d')],
    'Last year' => [($t->format('Y') - 1) . '-01-01', ($t->format('Y') - 1) . '-12-31'],
];
?>
<div class="ac-workspace acx acx-framed">
<aside class="acx-side" aria-label="Finance menu">
    <div class="acx-side-top">
        <button type="button" class="acx-back" data-acx-main aria-controls="sl-navigation"><i class="ic ic-sm i-left" aria-hidden="true"></i><span>Main menu</span></button>
        <div class="acx-side-h"><span class="acx-side-ic"><i class="ic ic-sm i-dollar" aria-hidden="true"></i></span><div><b>Finance</b><small>&amp; Accounting</small></div></div>
    </div>
    <nav class="acx-nav" aria-label="Accounting sections">
        <?php foreach ($acxGroups as $g => $keys): ?>
        <div class="acx-nav-g"><span><?= h($g) ?></span><div>
            <?php foreach ($keys as $key): if (!isset($d['pages'][$key])) continue; ?>
            <a href="<?= h($acxHref($key)) ?>"<?= $view === $key ? ' aria-current="page" class="on"' : '' ?>><i class="ic ic-sm i-<?= h($acxMeta[$key][0] ?? 'grid') ?>" aria-hidden="true"></i><span><?= h($d['pages'][$key]) ?></span></a>
            <?php endforeach; ?>
        </div></div>
        <?php endforeach; ?>
        <div class="acx-nav-g"><span>More</span><div><a href="financial_sheet.php"><i class="ic ic-sm i-file" aria-hidden="true"></i><span>Financial sheet</span></a></div></div>
    </nav>
</aside>
<div class="acx-main">
    <header class="acx-hero">
        <span class="acx-hero-ic"><i class="ic i-<?= h($acxMeta[$view][0] ?? 'dollar') ?>" aria-hidden="true"></i></span>
        <div class="acx-hero-t"><p class="acx-eyebrow">Finance &amp; Accounting · GH₵</p><h1><?= h($d['pages'][$view]) ?></h1><p><?= h($acxMeta[$view][1] ?? '') ?></p></div>
        <div class="acx-hero-a">
            <?php if ($can['prepare'] && $view !== 'journals'): ?><a class="sl-btn ghost" href="accounting_journals.php"><i class="ic ic-sm i-plus" aria-hidden="true"></i>Journal entry</a><?php endif; ?>
            <a class="sl-btn ghost" href="financial_sheet.php"><i class="ic ic-sm i-file" aria-hidden="true"></i>Financial sheet</a>
            <?php if ($view !== 'reports'): ?><a class="sl-btn" href="accounting_reports.php"><i class="ic ic-sm i-chart" aria-hidden="true"></i>Reports</a><?php endif; ?>
        </div>
    </header>
    <?php if($d['pending_sync']): ?><div class="acx-alert info" role="status"><i class="ic i-refresh" aria-hidden="true"></i><span><b><?= (int) $d['pending_sync'] ?> shipment changes</b> are waiting to post to the ledger.</span><a class="sl-btn ghost sm" href="accounting_transactions.php">Review</a></div><?php endif; ?>
    <?php if ($d['error']): ?><div class="acx-alert bad" role="alert"><i class="ic i-alert" aria-hidden="true"></i><span><?= h($d['error']) ?></span></div><?php endif; ?>
    <?php if ($d['notice']): ?><div class="acx-alert ok" role="status"><i class="ic i-check" aria-hidden="true"></i><span><?= h($d['notice']) ?></span></div><?php endif; ?>

    <?php if (!in_array($view, ['settings', 'rules'], true)): ?>
    <form method="get" class="acx-period" action="<?= h($acxSelf) ?>">
        <div class="acx-presets" role="group" aria-label="Period">
            <?php foreach ($acxPresets as $label => [$pf, $pt]): ?><a href="<?= h($acxQ(['from' => $pf, 'to' => $pt])) ?>" class="<?= $pf === $d['from'] && $pt === $d['to'] ? 'on' : '' ?>"><?= h($label) ?></a><?php endforeach; ?>
        </div>
        <div class="acx-range">
            <label><span>From</span><input type="date" name="from" value="<?= h($d['from']) ?>"></label>
            <label><span>To</span><input type="date" name="to" value="<?= h($d['to']) ?>"></label>
            <?php if ($view === 'reports'): ?>
            <label><span>Report</span><select name="report"><?php foreach (acc_reports() as $rk => $rv): ?><option value="<?= h($rk) ?>"<?= $rk === $d['report'] ? ' selected' : '' ?>><?= h($rv[0]) ?></option><?php endforeach; ?></select></label>
            <label><span>Account</span><select name="account"><option value="0">All accounts</option><?php foreach ($d['accounts'] as $ac): ?><option value="<?= (int) $ac['id'] ?>"<?= (int) $ac['id'] === (int) $d['account'] ? ' selected' : '' ?>><?= h($ac['code'] . ' · ' . $ac['name']) ?></option><?php endforeach; ?></select></label>
            <?php endif; ?>
            <button class="sl-btn ghost" type="submit"><i class="ic ic-sm i-filter" aria-hidden="true"></i>Apply</button>
        </div>
    </form>
    <?php endif; ?>

    <section class="ac-ai" data-acc-ai data-view="<?= h($view) ?>" data-from="<?= h($d['from']) ?>" data-to="<?= h($d['to']) ?>" data-report="<?= h($d['report']) ?>" data-account="<?= (int) $d['account'] ?>" data-csrf="<?= h(cdp_csrf_token()) ?>">
        <div class="ac-ai-head"><span class="ac-ai-mark" aria-hidden="true">✨</span><div><h2>AI insights</h2><p>Explains this page's figures for <?= h(sl_date($d['from'],'j M Y')) ?> – <?= h(sl_date($d['to'],'j M Y')) ?>. It never changes the books.</p></div>
            <button type="button" class="sl-btn" data-acc-ai-go><i class="ic ic-sm i-spark" aria-hidden="true"></i>Get insights</button></div>
        <form class="ac-ai-ask" data-acc-ai-ask><input type="text" name="question" maxlength="1000" placeholder="Ask about the accounts, e.g. Why did expenses rise in October? Who owes us the most?" aria-label="Ask a question about the accounts"><button type="submit" class="sl-btn ghost">Ask</button></form>
        <div class="ac-ai-out" data-acc-ai-out aria-live="polite" hidden></div>
    </section>

    <?php if ($view !== 'dashboard') include __DIR__ . '/partials/accounting_top.php'; ?>

    <?php if ($view==='dashboard'):
        $days = (int) (new DateTimeImmutable($d['from']))->diff(new DateTimeImmutable($d['to']))->days;
        $pTo = (new DateTimeImmutable($d['from']))->modify('-1 day');
        $pFrom = $pTo->modify('-' . $days . ' days');
        try { $prev = acc_dashboard($s, $pFrom->format('Y-m-d'), $pTo->format('Y-m-d')); } catch (Throwable $e) { $prev = ['income' => 0, 'expense' => 0, 'profit' => 0, 'cash' => 0]; }
        $tr = $dash['trend'];
        $labels = array_map(fn($r) => date('M y', strtotime($r['month'] . '-01')), $tr);
        $inc = array_map(fn($r) => (int) $r['income'], $tr); $exp = array_map(fn($r) => (int) $r['expense'], $tr);
        $net = array_map(fn($a, $b) => $a - $b, $inc, $exp);
        $cin = array_map(fn($r) => (int) $r['cash_in'], $tr); $cout = array_map(fn($r) => (int) $r['cash_out'], $tr);
        $run = 0; $cashLine = array_map(function ($a, $b) use (&$run) { $run += $a - $b; return $run; }, $cin, $cout);
        $owing = acc_minor($dash['live']['owing'] ?? 0);
        $margin = $dash['income'] ? round(100 * $dash['profit'] / $dash['income'], 1) : null;
        $ar = acc_ageingTotals(acc_report($s, 'ar_summary', $d['from'], $d['to']));
        $ap = acc_ageingTotals(acc_report($s, 'ap_summary', $d['from'], $d['to']));
        $bs = ['asset' => 0, 'liability' => 0, 'equity' => 0];
        foreach (acc_financials($s, $d['from'], $d['to']) as $fa) if (isset($bs[$fa['type']])) $bs[$fa['type']] += $fa['type'] === 'asset' ? (int) $fa['closing'] : -(int) $fa['closing'];
        $bs['equity'] += $dash['profit'];
        $cmp = 'vs ' . $pFrom->format('j M') . ' – ' . $pTo->format('j M Y');
    ?>
    <div class="acx-kpis" style="--n:6">
        <?= acc_kpi('dollar', 'green', 'Income', acc_money($dash['income']), $cmp, acc_delta($dash['income'], (int) $prev['income']), true, $inc, 'accounting_reports.php?report=profit_loss') ?>
        <?= acc_kpi('receipt', 'orange', 'Expenses', acc_money($dash['expense']), $cmp, acc_delta($dash['expense'], (int) $prev['expense']), false, $exp, 'accounting_reports.php?report=profit_detail') ?>
        <?= acc_kpi('chart', $dash['profit'] >= 0 ? 'blue' : 'pink', $dash['profit'] >= 0 ? 'Net profit' : 'Net loss', acc_money($dash['profit']), $cmp, acc_delta($dash['profit'], (int) $prev['profit']), true, $net, 'accounting_reports.php?report=profit_monthly') ?>
        <?= acc_kpi('layers', 'violet', 'Cash & banks', acc_money($dash['cash']), count($dash['banks']) . ' accounts · closing balance', null, true, $cashLine, 'accounting_banking.php') ?>
        <?= acc_kpi('users', 'amber', 'Owed to you', acc_money($owing), 'shipping balances due', null, true, [], 'accounting_reports.php?report=ar_summary') ?>
        <?= acc_kpi('file', 'pink', 'You owe', acc_money((int) $dash['payable']), 'unpaid bills', null, false, [], 'accounting_bills.php') ?>
    </div>

    <div class="acx-charts">
        <section class="acx-card wide"><header class="acx-card-h"><span class="acx-card-ic"><i class="ic ic-sm i-chart" aria-hidden="true"></i></span><div><h2>Profit &amp; loss</h2><p>Income and expenses by month, with net profit</p></div><a class="acx-more" href="accounting_reports.php?report=profit_monthly">Report <i class="ic ic-sm i-right" aria-hidden="true"></i></a></header>
            <?= acc_svgCombo($labels, [['Income', $inc, 'var(--ch-1)'], ['Expenses', $exp, 'var(--ch-5)']], ['Net profit', $net, 'var(--ch-4)'], 'Profit and loss by month') ?>
            <details class="acx-figs"><summary>Show the figures</summary><?php acc_table(acc_report($s,'profit_monthly',$d['from'],$d['to'])); ?></details>
        </section>
        <section class="acx-card"><header class="acx-card-h"><span class="acx-card-ic"><i class="ic ic-sm i-activity" aria-hidden="true"></i></span><div><h2>Profit margin</h2><p>Net profit as a share of income</p></div></header>
            <?= acc_gauge($margin, 'margin', $dash['income'] ? 'For every GH₵ 100 earned, GH₵ ' . number_format(max(0, $margin ?? 0), 0) . ' is profit.' : 'No income posted in this period.') ?>
            <dl class="acx-ratios">
                <div><dt>Expense ratio</dt><dd><?= $dash['income'] ? h(number_format(100 * $dash['expense'] / $dash['income'], 1)) . '%' : '—' ?></dd></div>
                <div><dt>Months of cash</dt><dd><?php $avgOut = count($cout) ? array_sum($cout) / count($cout) : 0; echo $avgOut > 0 ? h(number_format($dash['cash'] / $avgOut, 1)) : '—'; ?></dd></div>
                <div><dt>Collected vs billed</dt><dd><?php $billed = (float) ($dash['live']['billed'] ?? 0); echo $billed > 0 ? h(number_format(100 * (float) ($dash['live']['received'] ?? 0) / $billed, 0)) . '%' : '—'; ?></dd></div>
            </dl>
        </section>
        <section class="acx-card wide"><header class="acx-card-h"><span class="acx-card-ic"><i class="ic ic-sm i-activity" aria-hidden="true"></i></span><div><h2>Cash flow</h2><p>Money in and out of bank and cash accounts</p></div><a class="acx-more" href="accounting_reports.php?report=cash_flows">Statement <i class="ic ic-sm i-right" aria-hidden="true"></i></a></header>
            <?= acc_svgFlow($labels, $cin, $cout) ?>
        </section>
        <section class="acx-card"><header class="acx-card-h"><span class="acx-card-ic"><i class="ic ic-sm i-receipt" aria-hidden="true"></i></span><div><h2>Where money goes</h2><p>Expenses by account</p></div></header>
            <?php $topCats = array_slice($dash['categories'], 0, 5); $otherCats = array_sum(array_map(fn($r) => (int) $r['amount'], array_slice($dash['categories'], 5))); ?>
            <?= acc_svgDonut(array_merge(array_map(fn($r) => [$r['name'], (int) $r['amount']], $topCats), $otherCats > 0 ? [['Other', $otherCats, 'var(--muted)']] : []), 'expenses', 'Expenses by account') ?>
        </section>
        <section class="acx-card"><header class="acx-card-h"><span class="acx-card-ic"><i class="ic ic-sm i-users" aria-hidden="true"></i></span><div><h2>Who owes you</h2><p>Receivables by days past due</p></div><a class="acx-more" href="accounting_reports.php?report=ar_detail">Detail <i class="ic ic-sm i-right" aria-hidden="true"></i></a></header>
            <?= acc_ageing($ar) ?>
        </section>
        <section class="acx-card"><header class="acx-card-h"><span class="acx-card-ic"><i class="ic ic-sm i-file" aria-hidden="true"></i></span><div><h2>What you owe</h2><p>Payables by days past due</p></div><a class="acx-more" href="accounting_reports.php?report=ap_detail">Detail <i class="ic ic-sm i-right" aria-hidden="true"></i></a></header>
            <?= acc_ageing($ap) ?>
        </section>
        <section class="acx-card"><header class="acx-card-h"><span class="acx-card-ic"><i class="ic ic-sm i-layers" aria-hidden="true"></i></span><div><h2>Balance sheet</h2><p>What you own, owe and invested</p></div><a class="acx-more" href="accounting_reports.php?report=balance_sheet">Report <i class="ic ic-sm i-right" aria-hidden="true"></i></a></header>
            <?= acc_svgDonut([['Assets', max(0, $bs['asset']), 'var(--ch-2)'], ['Liabilities', max(0, $bs['liability']), 'var(--ch-5)'], ['Equity', max(0, $bs['equity']), 'var(--ch-4)']], 'assets', 'Balance sheet') ?>
        </section>
        <section class="acx-card"><header class="acx-card-h"><span class="acx-card-ic"><i class="ic ic-sm i-dollar" aria-hidden="true"></i></span><div><h2>Bank accounts</h2><p>Closing balances</p></div><a class="acx-more" href="accounting_banking.php">Banking <i class="ic ic-sm i-right" aria-hidden="true"></i></a></header>
            <div class="acx-banklist"><?php foreach ($dash['banks'] as $bank): ?><a href="accounting_reports.php?report=account_history&amp;account=<?= (int) $bank['id'] ?>"><span class="acx-bank-ic sm"><i class="ic ic-sm i-<?= $bank['detail_type'] === 'cash' ? 'dollar' : 'layers' ?>" aria-hidden="true"></i></span><span class="grow"><b><?= h($bank['name']) ?></b><small><?= h($bank['code']) ?><?= !empty($bank['verified_at']) ? ' · verified' : '' ?></small></span><strong class="<?= (int) $bank['closing'] < 0 ? 'neg' : '' ?>"><?= h(acc_money((int) $bank['closing'])) ?></strong></a><?php endforeach; ?>
            <?php if (!$dash['banks']): ?><?= acc_noData('No bank accounts yet.') ?><?php endif; ?></div>
        </section>
        <section class="acx-card wide"><header class="acx-card-h"><span class="acx-card-ic"><i class="ic ic-sm i-alert" aria-hidden="true"></i></span><div><h2>Needs attention</h2><p>Keep the books up to date</p></div></header>
            <div class="acx-todo">
                <a href="accounting_banking.php" class="<?= $dash['unmatched'] ? 'warn' : 'ok' ?>"><i class="ic ic-sm i-<?= $dash['unmatched'] ? 'alert' : 'check' ?>" aria-hidden="true"></i><span>Bank lines to match</span><b><?= (int) $dash['unmatched'] ?></b></a>
                <a href="accounting_journals.php" class="<?= $dash['drafts'] ? 'warn' : 'ok' ?>"><i class="ic ic-sm i-<?= $dash['drafts'] ? 'file' : 'check' ?>" aria-hidden="true"></i><span>Draft journals to post</span><b><?= (int) $dash['drafts'] ?></b></a>
                <a href="accounting_transactions.php" class="<?= $d['pending_sync'] ? 'warn' : 'ok' ?>"><i class="ic ic-sm i-refresh" aria-hidden="true"></i><span>Shipment changes to post</span><b><?= (int) $d['pending_sync'] ?></b></a>
                <a href="accounting_bills.php" class="<?= $ap['1–30'] + $ap['31–60'] + $ap['61–90'] + $ap['90+'] ? 'warn' : 'ok' ?>"><i class="ic ic-sm i-calendar" aria-hidden="true"></i><span>Overdue supplier bills</span><b><?= h(acc_short($ap['1–30'] + $ap['31–60'] + $ap['61–90'] + $ap['90+'])) ?></b></a>
                <a href="accounting_reports.php?report=ar_summary" class="<?= $ar['90+'] ? 'warn' : 'ok' ?>"><i class="ic ic-sm i-users" aria-hidden="true"></i><span>Customer balances over 90 days</span><b><?= h(acc_short($ar['90+'])) ?></b></a>
            </div>
        </section>
    </div>

    <?php elseif ($view==='reports'):
        $rk = $d['report']; $rows = $d['report_rows']; $rchart = '';
        if (str_ends_with($rk, '_summary') && (str_starts_with($rk, 'ar_') || str_starts_with($rk, 'ap_'))) {
            $rchart = acc_ageing(acc_ageingTotals($rows));
        } elseif ($rows && isset($rows[0]['Month'], $rows[0]['Income'])) {
            $rchart = acc_svgCombo(array_map(fn($r) => date('M y', strtotime($r['Month'] . '-01')), $rows), [['Income', array_map(fn($r) => acc_parseMoney($r['Income']), $rows), 'var(--ch-1)'], ['Expenses', array_map(fn($r) => acc_parseMoney($r['Expenses'] ?? 0), $rows), 'var(--ch-5)']], isset($rows[0]['Profit']) ? ['Net profit', array_map(fn($r) => acc_parseMoney($r['Profit']), $rows), 'var(--ch-4)'] : null, acc_reports()[$rk][0]);
        } elseif ($rows && isset($rows[0]['Customer'], $rows[0]['Income'])) {
            $items = array_map(fn($r) => [(string) $r['Customer'], acc_parseMoney($r['Income'])], $rows); usort($items, fn($x, $y) => $y[1] <=> $x[1]);
            $rchart = acc_hbars($items, 'var(--ch-1)', 10);
        } elseif ($rows && isset($rows[0]['Amount'], $rows[0]['Account'])) {
            $items = array_values(array_filter(array_map(fn($r) => [trim(($r['Code'] ?? '') . ' ' . $r['Account']), abs(acc_parseMoney($r['Amount'])), ($r['Type'] ?? '')], $rows), fn($i) => $i[2] !== 'result' && $i[1] > 0));
            usort($items, fn($x, $y) => $y[1] <=> $x[1]);
            $rchart = acc_hbars(array_map(fn($i) => [$i[0], $i[1]], $items), str_starts_with($rk, 'balance') ? 'var(--ch-2)' : 'var(--ch-4)', 10);
        }
        $rIcons = ['Business overview' => 'chart', 'Banking' => 'layers', 'Bookkeeping' => 'book', 'Sales tax' => 'receipt', 'Sales and customers' => 'users', 'Expenses and suppliers' => 'file', 'Budgets' => 'calendar', 'Receivables' => 'users', 'Payables' => 'file'];
    ?>
    <section class="acx-card full acx-report">
        <header class="acx-card-h"><span class="acx-card-ic"><i class="ic ic-sm i-<?= h($rIcons[acc_reports()[$rk][1]] ?? 'chart') ?>" aria-hidden="true"></i></span><div><h2><?= h(acc_reports()[$rk][0]) ?></h2><p><?= h(acc_reports()[$rk][1]) ?> · GH₵ · <?= h(sl_date($d['from'], 'j M Y') . ' – ' . sl_date($d['to'], 'j M Y')) ?> · <?= count($rows) ?> rows</p></div>
            <div class="acx-hero-a"><a class="sl-btn ghost sm" href="<?= h('accounting_reports.php?'.http_build_query(['report'=>$rk,'from'=>$d['from'],'to'=>$d['to'],'account'=>$d['account'],'export'=>1])) ?>"><i class="ic ic-sm i-download" aria-hidden="true"></i>Export CSV</a><button type="button" class="sl-btn ghost sm" data-accounting-print><i class="ic ic-sm i-print" aria-hidden="true"></i>Print</button></div></header>
        <?php if ($rchart !== ''): ?><div class="acx-report-chart"><?= $rchart ?></div><?php endif; ?>
        <?php if (str_starts_with($rk,'ar_') || str_starts_with($rk,'ap_')): ?><p class="ac-note">Source-linked balances posted through the selected end date. Shipment bills are due on their billing date; unallocated entries remain in the general ledger.</p><?php endif; ?>
        <?php acc_table($rows); ?>
    </section>
    <h2 class="acx-sub">All reports</h2>
    <div class="acx-gallery">
    <?php $groups=[];foreach(acc_reports() as $key=>$r)$groups[$r[1]][$key]=$r[0];foreach($groups as $group=>$reports): ?>
        <section class="acx-gal"><header><span class="acx-card-ic"><i class="ic ic-sm i-<?= h($rIcons[$group] ?? 'chart') ?>" aria-hidden="true"></i></span><h3><?= h($group) ?></h3><em><?= count($reports) ?></em></header>
        <?php foreach($reports as $key=>$label): ?><a href="<?= h($acxQ(['report' => $key, 'account' => 0])) ?>"<?= $key === $rk ? ' class="on" aria-current="true"' : '' ?>><span><?= h($label) ?></span><i class="ic ic-sm i-right" aria-hidden="true"></i></a><?php endforeach; ?></section>
    <?php endforeach; ?>
    </div>

    <?php elseif ($view==='accounts' || $view==='banking'): ?>
    <section class="ac-panel">
        <div class="ac-panel-head"><div><h2><?= $view==='banking'?'Bank accounts':'Account balances' ?></h2><p>Balances through <?= h($d['to']) ?></p></div></div>
        <?php $rows=[];foreach(acc_financials($s,$d['from'],$d['to']) as $a) {if($view==='banking'&&!in_array($a['detail_type'],['bank','cash'],true))continue;$rows[]=['ID'=>$a['id'],'Code'=>$a['code'],'Name'=>$a['name'],'Type'=>$a['type'],'Detail'=>$a['detail_type'],'Balance'=>acc_money((int)$a['closing']),'Verified'=>$a['verified_at']??'Pending'];}acc_table($rows); ?>
    </section>
    <?php if($can['settings']): ?><details class="ac-panel"><summary>Add <?= $view==='banking'?'bank account':'account' ?></summary>
    <datalist id="acc-detail-types"><?php foreach (acc_detailTypes($s) as $dtType=>$dtNames) foreach ($dtNames as $dtName): ?><option value="<?= h($dtName) ?>"><?= h(ucfirst($dtType)) ?></option><?php endforeach; ?></datalist>
    <?php acc_form('account','');acc_field('code','Account code');acc_field('name','Account name');acc_select('type','Account type',['asset'=>'Asset','liability'=>'Liability','equity'=>'Equity','income'=>'Income','expense'=>'Expense']);acc_field('detail_type','Detail type','text',$view==='banking'?'bank':'general');acc_field('bank_name','Bank name','text','',false);acc_field('bank_number','Account number / reference','text','',false);acc_end('Create account'); ?>
    </details><?php endif; ?>
    <?php if($can['settings']): ?><details class="ac-panel"><summary>Edit account</summary><?php acc_form('account_edit','');acc_accountSelect('id','Account');acc_field('name','Account name');acc_field('bank_name','Bank name','text','',false);acc_field('bank_number','Account number / reference','text','',false);acc_select('active','Status',['1'=>'Active','0'=>'Inactive']);acc_end('Save account'); ?></details><?php endif; ?>
    <?php if($view==='accounts'&&$can['settings'])acc_import('accounts_import','Import chart of accounts','code,name,type,detail_type,bank_name,bank_number'); ?>
    <?php if($view==='banking'): ?>
    <section class="ac-panel"><div class="ac-panel-head"><div><h2>Banking feeds</h2><p>Manual statements · Ghana · GHS</p></div><a href="accounting_reports.php?report=bank_feed&amp;export=1">Download transactions ↗</a></div>
        <?php $rows=[];foreach($s->query('SELECT b.*,a.name FROM cdb_acc_bank_lines b JOIN cdb_acc_accounts a ON a.id=b.account_id ORDER BY b.value_date DESC,b.id DESC LIMIT 250')->fetchAll(PDO::FETCH_ASSOC) as $b)$rows[]=['ID'=>$b['id'],'Account'=>$b['name'],'Date'=>$b['value_date'],'Reference'=>$b['reference'],'Description'=>$b['description'],'Amount'=>acc_money((int)$b['amount']),'Status'=>$b['state'],'Suggested account'=>$b['suggested_account']??'','Ledger line'=>$b['matched_line']??''];acc_table($rows,'Import a statement or add a bank transaction to begin.'); ?>
        <p class="ac-note">Latest 250 transactions. Download the reconciliation detail report for the full selected period.</p>
    </section>
    <?php if($can['bank']): ?>
    <div class="ac-form-grid">
    <details class="ac-panel"><summary>Add bank transaction</summary><?php acc_form('bank_add','');acc_accountSelect('bank','Bank account','bank');acc_field('date','Date','date',$today);acc_field('reference','Bank reference');acc_field('description','Description');acc_field('amount','Amount GHS (negative for withdrawal)','number');acc_end('Add transaction'); ?></details>
    <details class="ac-panel"><summary>Import transactions</summary>
        <?php acc_form('bank_import','');acc_accountSelect('bank','Bank account','bank'); ?>
        <label>CSV statement <input type="file" accept=".csv,text/csv" data-bank-csv></label>
        <label>CSV data<textarea name="csv" rows="7" required placeholder="date,reference,description,amount&#10;2026-12-01,GCB-001,Customer deposit,250.00&#10;2026-12-01,GCB-002,Bank fee,-5.00"></textarea></label>
        <p class="ac-note">Use one unique bank reference per line. Deposits are positive and withdrawals negative. Reimporting identical references is safe.</p>
        <?php acc_end('Import transactions'); ?>
    </details>
    <details class="ac-panel"><summary>Match a transaction</summary><?php acc_form('bank_match','');acc_field('id','Bank transaction ID','number');acc_field('line','Ledger line ID','number');acc_end('Match transaction'); ?>
        <p class="ac-note">Use the register below to identify an equal bank ledger amount.</p>
    <?php acc_form('bank_unmatch','');acc_field('id','Matched transaction ID','number');acc_end('Remove match'); ?>
    </details>
    <details class="ac-panel"><summary>Edit / ignore / delete a feed line</summary><?php acc_form('bank_edit','');acc_field('id','Bank transaction ID','number');acc_field('date','Corrected date','date',$today);acc_field('reference','Corrected reference');acc_field('amount','Corrected amount GHS','number');acc_field('description','Corrected description');acc_end('Save transaction'); ?>
        <?php acc_form('bank_ignore','');acc_field('id','Bank transaction ID','number');acc_end('Ignore / restore line'); ?>
        <?php acc_form('bank_delete','');acc_field('id','Bank transaction ID','number');acc_end('Delete unmatched line'); ?>
    </details>
    <details class="ac-panel"><summary>Verify account manually</summary><?php acc_form('bank_verify','');acc_accountSelect('id','Bank account','bank');acc_field('reason','Statement or bank evidence checked');acc_end('Record verification'); ?></details>
    </div>
    <?php endif; ?>
    <?php if($can['post']&&$can['bank']): ?><details class="ac-panel"><summary>Categorize and post bank transaction</summary><?php acc_form('bank_map','');acc_field('id','Bank transaction ID','number');acc_accountSelect('account','Category account');acc_end('Post and match'); ?></details><details class="ac-panel"><summary>Correct a category posting</summary><?php acc_form('bank_void','');acc_field('id','Bank transaction ID','number');acc_field('date','Correction date','date',$today);acc_field('reason','Reason');acc_end('Void category posting'); ?></details><?php endif; ?>
    <section class="ac-panel"><h2>Bank ledger lines available for matching</h2><?php
    $rows=[];foreach($s->query("SELECT l.id,j.entry_date,a.name,j.description,l.debit,l.credit FROM cdb_acc_lines l JOIN cdb_acc_journals j ON j.id=l.journal_id JOIN cdb_acc_accounts a ON a.id=l.account_id LEFT JOIN cdb_acc_bank_lines b ON b.matched_line=l.id WHERE j.status='posted' AND a.detail_type IN('bank','cash') AND b.id IS NULL ORDER BY j.entry_date DESC LIMIT 250")->fetchAll(PDO::FETCH_ASSOC) as $r)$rows[]=['Line ID'=>$r['id'],'Date'=>$r['entry_date'],'Bank'=>$r['name'],'Description'=>$r['description'],'Amount'=>acc_money((int)$r['debit']-(int)$r['credit'])];acc_table($rows); ?></section>
    <?php endif; ?>

    <?php elseif($view==='transactions'): ?>
    <section class="ac-panel"><div class="ac-panel-head"><div><h2>Source transactions</h2><p>Financial sheet bills and confirmed payments retain their GHS amounts. Later changes create linked adjustment journals.</p></div></div>
    <?php if($can['post']): acc_form('sync','');acc_end('Synchronize shipment invoices and payments');endif; ?>
    <?php $autoSync=(int)$s->query('SELECT auto_sync FROM cdb_acc_settings WHERE id=1')->fetchColumn(); ?><p class="ac-note"><?= $autoSync?'Automatic synchronization is enabled. Source changes are processed after saving; failed events remain below for review.':'Automatic posting is disabled. Synchronize all sources to initialize the books and enable posting of later shipment changes.' ?></p>
    <?php acc_table($s->query('SELECT consolidate_id Shipment,sender_id Customer,updated_at Updated,last_error Error FROM cdb_acc_sync_queue ORDER BY updated_at')->fetchAll(PDO::FETCH_ASSOC),'No source changes waiting to post.'); ?>
    <?php acc_table($s->query("SELECT source_key AS Source,revision AS Revision,last_journal AS Journal,updated_at AS Updated FROM cdb_acc_source_state ORDER BY updated_at DESC LIMIT 250")->fetchAll(PDO::FETCH_ASSOC),'Shipment sources are ready to be mapped. Synchronize to post their dated GHS snapshots.'); ?>
    </section>
    <div class="ac-shortcuts"><a href="accounting_banking.php">Map bank statements →</a><a href="accounting_expenses.php">Map expenses →</a><a href="financial_sheet.php">Open shipment invoices →</a><a href="transactions.php">Payment source records →</a></div>

    <?php elseif($view==='expenses'||$view==='bills'): $kind=$view==='expenses'?'expense':'bill'; ?>
    <section class="ac-panel"><div class="ac-panel-head"><div><h2><?= $kind==='bill'?'Supplier bills':'Expense register' ?></h2><p>GHS amounts with original currency and saved entry-time rates</p></div></div>
    <?php $rows=[];foreach($s->query('SELECT d.*,a.name account FROM cdb_acc_documents d JOIN cdb_acc_accounts a ON a.id=d.expense_account WHERE kind=? ORDER BY document_date DESC,id DESC LIMIT 250',[$kind])->fetchAll(PDO::FETCH_ASSOC) as $r)$rows[]=['ID'=>$r['id'],'Payee'=>$r['party'],'Date'=>$r['document_date'],'Due'=>$r['due_date'],'Description'=>$r['description'],'Account'=>$r['account'],'Amount'=>acc_money((int)$r['amount']),'Paid'=>acc_money((int)$r['paid']),'Outstanding'=>acc_money((int)$r['amount']-(int)$r['paid']),'Source'=>$r['currency'].' '.number_format($r['source_minor']/100,2),'Rate'=>$r['exchange_rate'],'Status'=>$r['status']];acc_table($rows); ?>
    </section>
    <div class="ac-form-grid">
    <?php if($can['prepare']): ?><details class="ac-panel"><summary>New <?= h($kind) ?></summary><?php acc_form('document',''); ?><input type="hidden" name="kind" value="<?= h($kind) ?>">
    <?php acc_field('party','Supplier / payee');acc_field('description','Description');acc_field('date','Document date','date',$today);acc_field('due','Due date','date',$today);acc_field('amount','Amount','number');acc_select('currency','Source currency',['GHS'=>'GHS','USD'=>'USD']);acc_accountSelect('account','Expense / asset account','cost');if($kind==='expense')acc_accountSelect('bank','Paid from','bank');acc_end('Save for approval'); ?></details><?php endif; ?>
    <?php if($can['prepare']): ?><details class="ac-panel"><summary>Edit draft <?= h($kind) ?></summary><?php acc_form('document_edit',''); ?><input type="hidden" name="kind" value="<?= h($kind) ?>"><?php acc_field('id','Draft document ID','number');acc_field('party','Supplier / payee');acc_field('description','Description');acc_field('date','Document date','date',$today);acc_field('due','Due date','date',$today);acc_field('amount','Amount','number');acc_select('currency','Source currency',['GHS'=>'GHS','USD'=>'USD']);acc_accountSelect('account','Expense / asset account','cost');if($kind==='expense')acc_accountSelect('bank','Paid from','bank');acc_end('Save draft changes'); ?></details>
    <details class="ac-panel"><summary>Cancel draft</summary><?php acc_form('document_cancel','');acc_field('id','Draft document ID','number');acc_field('reason','Reason');acc_end('Cancel draft'); ?></details><?php endif; ?>
    <?php if($can['post']): ?><details class="ac-panel"><summary>Void posted <?= h($kind) ?></summary><?php acc_form('document_void','');acc_field('id','Document ID','number');acc_field('date','Correction date','date',$today);acc_field('reason','Reason');acc_end('Void document'); ?></details><?php endif; ?>
    <?php if($can['post']): ?><details class="ac-panel"><summary>Approve and post</summary><?php acc_form('approve','');acc_field('id','Document ID','number');acc_end('Approve and post'); ?></details>
    <?php if($kind==='bill'): ?><details class="ac-panel"><summary>Pay supplier bill</summary><?php acc_form('pay','');acc_field('id','Bill ID','number');acc_accountSelect('bank','Pay from','bank');acc_field('amount','Payment in GHS','number');acc_field('date','Payment date','date',$today);acc_end('Record payment'); ?></details><?php endif;endif; ?>
    </div>

    <?php if($kind==='expense'&&$can['prepare'])acc_import('expenses_import','Import expenses','reference,payee,date,due_date,description,amount,currency,account_code,bank_code'); ?>
    <?php if($kind==='expense'): $rb=$s->query("SELECT r.*,d.description,d.amount,d.party,CONCAT(u.fname,' ',u.lname) customer,u.locker FROM cdb_acc_rebill r JOIN cdb_acc_documents d ON d.id=r.document_id LEFT JOIN cdb_users u ON u.id=r.customer_id ORDER BY r.status='eligible' DESC,r.marked_at DESC LIMIT 200")->fetchAll(PDO::FETCH_ASSOC); $rbDue=array_sum(array_map(fn($r)=>$r['status']==='eligible'?(int)$r['amount']:0,$rb)); ?>
    <section class="ac-panel"><div class="ac-panel-head"><div><h2>Billable to customers</h2><p>Expenses paid on a customer's behalf. A billing run posts each one once to receivables; billed lines never bill again.</p></div><strong><?= h(acc_money($rbDue)) ?> to bill</strong></div>
        <?php acc_table(array_map(fn($r)=>['Expense'=>'#'.$r['document_id'],'Description'=>$r['description'],'Paid to'=>$r['party'],'Customer'=>trim(($r['customer']??'').($r['locker']?' · '.$r['locker']:'')),'Amount'=>acc_money((int)$r['amount']),'Status'=>$r['status']==='billed'?'Billed ('.$r['billed_run'].')':'Ready to bill','Journal'=>$r['journal_id']?:'—'],$rb),'No expense is marked billable yet.'); ?>
        <div class="ac-form-grid">
        <?php if($can['prepare']): ?><details class="ac-panel"><summary>Mark an expense billable</summary><?php acc_form('rebill_mark','');acc_field('id','Approved expense ID','number'); ?><label>Customer<select name="customer" required><option value="">Choose…</option><?php foreach($s->query("SELECT id,fname,lname,locker FROM cdb_users WHERE userlevel=1 AND active=1 ORDER BY fname,lname LIMIT 3000")->fetchAll(PDO::FETCH_ASSOC) as $c): ?><option value="<?= (int)$c['id'] ?>"><?= h(trim($c['fname'].' '.$c['lname']).($c['locker']?' · '.$c['locker']:'')) ?></option><?php endforeach; ?></select></label><?php acc_end('Mark billable'); ?></details>
        <details class="ac-panel"><summary>Remove billable mark</summary><?php acc_form('rebill_unmark','');acc_field('id','Expense ID','number');acc_end('Remove'); ?></details><?php endif; ?>
        <?php if($can['post']): ?><details class="ac-panel"><summary>Run billing</summary><?php acc_form('rebill_run','');acc_field('date','Billing date','date',$today); ?><p class="ac-note">Posts Dr Customer receivables / Cr the expense account for every line ready to bill.</p><?php acc_end('Bill customers now'); ?></details><?php endif; ?>
        </div>
    </section>
    <?php endif; ?>
    <?php if($kind==='bill'): ?><section class="ac-panel"><h2>Bill payment history</h2><?php $paymentRows=[];foreach($s->query("SELECT p.*,d.party,a.name bank,v.id void_journal FROM cdb_acc_document_payments p JOIN cdb_acc_documents d ON d.id=p.document_id JOIN cdb_acc_lines l ON l.journal_id=p.journal_id AND l.credit>0 JOIN cdb_acc_accounts a ON a.id=l.account_id LEFT JOIN cdb_acc_journals v ON v.source_key=CONCAT('bill-payment-void:',p.journal_id) ORDER BY p.paid_date DESC,p.journal_id DESC LIMIT 250")->fetchAll(PDO::FETCH_ASSOC) as $p)$paymentRows[]=['Payment journal'=>$p['journal_id'],'Bill'=>$p['document_id'],'Supplier'=>$p['party'],'Date'=>$p['paid_date'],'Bank'=>$p['bank'],'Amount'=>acc_money((int)$p['amount']),'Status'=>$p['void_journal']?'Void':'Posted'];acc_table($paymentRows); ?></section>
    <?php if($can['post']): ?><details class="ac-panel"><summary>Void bill payment</summary><?php acc_form('bill_payment_void','');acc_field('id','Payment journal ID','number');acc_field('date','Correction date','date',$today);acc_field('reason','Reason');acc_end('Void bill payment'); ?></details><?php endif;endif; ?>

    <?php elseif(in_array($view,['register','transfers','checks'],true)): ?>
    <section class="ac-panel"><h2><?= h($d['pages'][$view]) ?></h2>
    <?php if($view==='checks')acc_table(acc_report($s,'cheques',$d['from'],$d['to']));else acc_table(acc_ledger_rows($s,$d['from'],$d['to'],0,"a.detail_type IN('bank','cash')")); ?>
    </section>
    <?php if($can['post']): ?><details class="ac-panel" open><summary><?= $view==='transfers'?'Transfer money':($view==='checks'?'Write a check':'Record money received or paid') ?></summary>
    <?php acc_form($view==='transfers'?'transfer':($view==='checks'?'check':'register'),'');
    acc_accountSelect('bank',$view==='transfers'?'From bank':'Bank / cash account','bank');
    acc_accountSelect('account',$view==='transfers'?'To bank':'Counterpart account',$view==='transfers'?'bank':'');
    if($view==='register')acc_select('direction','Direction',['receive'=>'Money received','pay'=>'Money paid']);
    if($view==='checks'){acc_field('number','Check number');acc_field('payee','Pay to');}
    acc_field('amount','Amount in GHS','number');acc_field('date','Transaction date','date',$today);acc_field('description','Memo / reference');acc_end($view==='checks'?'Issue check':'Post transaction'); ?>
    </details><?php endif; ?>
    <?php if($view==='checks' && $can['post']): ?><details class="ac-panel"><summary>Void check</summary><?php acc_form('check_void','');acc_field('id','Check ID','number');acc_field('date','Correction date','date',$today);acc_field('reason','Reason');acc_end('Void check'); ?></details><?php endif; ?>
    <?php if($view==='checks'): ?><button class="ac-button secondary" type="button" data-accounting-print>Print / reprint check register</button><?php endif; ?>

    <?php elseif($view==='journals'): ?>
    <section class="ac-panel"><h2>Journal entries</h2><?php
    $rows=[];foreach($s->query('SELECT j.*,SUM(l.debit) total FROM cdb_acc_journals j JOIN cdb_acc_lines l ON l.journal_id=j.id WHERE j.entry_date BETWEEN ? AND ? GROUP BY j.id ORDER BY j.entry_date DESC,j.id DESC LIMIT 250',[$d['from'],$d['to']])->fetchAll(PDO::FETCH_ASSOC) as $r)$rows[]=['ID'=>$r['id'],'Date'=>$r['entry_date'],'Description'=>$r['description'],'Amount'=>acc_money((int)$r['total']),'Status'=>$r['status'],'Source'=>$r['source_key'],'Original currency'=>$r['currency'],'Rate'=>$r['exchange_rate'],'Reverses'=>$r['reversal_of']??''];acc_table($rows); ?></section>
    <?php if($can['prepare']): ?><details class="ac-panel" open><summary>New journal entry</summary>
    <?php acc_form('journal','');acc_field('date','Posting date','date',$today);acc_field('description','Description');acc_select('currency','Line currency',['GHS'=>'GHS','USD'=>'USD']);acc_field('party_id','Customer ID (optional)','number','',false);acc_field('tax_code','Tax box / code (optional)','text','',false);acc_select('activity','Cash flow activity',['operating'=>'Operating','investing'=>'Investing','financing'=>'Financing']); ?>
    <div class="ac-journal-lines" data-journal-lines>
    <?php for($i=0;$i<4;$i++): ?><div class="ac-journal-row"><?php acc_accountSelect('account[]','Account');acc_field('debit[]','Debit','number','0');acc_field('credit[]','Credit','number','0'); ?></div><?php endfor; ?>
    </div><button type="button" class="ac-button secondary" data-add-journal-line>Add line</button>
    <?php acc_end('Save balanced draft'); ?></details><?php endif; ?>
    <?php if($can['prepare']): ?><details class="ac-panel"><summary>Cancel draft journal</summary><?php acc_form('journal_cancel','');acc_field('id','Draft journal ID','number');acc_field('reason','Reason');acc_end('Cancel draft'); ?></details><?php endif; ?>
    <?php if($can['post']): ?><div class="ac-form-grid"><details class="ac-panel"><summary>Post a draft</summary><?php acc_form('post','');acc_field('id','Journal ID','number');acc_end('Post journal'); ?></details>
    <details class="ac-panel"><summary>Reverse a manual journal</summary><?php acc_form('reverse','');acc_field('id','Original journal ID','number');acc_field('date','Reversal date','date',$today);acc_field('reason','Reason');acc_end('Post reversing journal'); ?></details></div><?php endif; ?>

    <?php elseif($view==='rules'): ?>
    <section class="ac-panel"><h2>Automatic category suggestions</h2><p>Rules match transaction descriptions during import. Suggestions require review unless an authorized poster enables automatic categorization and posting.</p>
    <?php acc_table($s->query('SELECT r.id ID,r.contains_text Text,r.direction Direction,a.name Account,r.priority Priority,r.active Active,COALESCE(x.enabled,0) Automatic FROM cdb_acc_rules r JOIN cdb_acc_accounts a ON a.id=r.account_id LEFT JOIN cdb_acc_rule_automation x ON x.rule_id=r.id ORDER BY priority,r.id')->fetchAll(PDO::FETCH_ASSOC)); ?></section>
    <?php if($can['bank']): ?><details class="ac-panel" open><summary>Add banking rule</summary><?php acc_form('rule','');acc_field('contains_text','Description contains');acc_select('direction','Direction',['deposit'=>'Deposit','withdraw'=>'Withdrawal']);acc_accountSelect('account','Suggested category');acc_field('priority','Priority (lower runs first)','number','100');acc_end('Save rule'); ?></details><details class="ac-panel"><summary>Enable or disable rule</summary><?php acc_form('rule_toggle','');acc_field('id','Rule ID','number');acc_end('Toggle rule'); ?></details><?php endif; ?>

    <?php if($can['bank']&&$can['post']): ?><details class="ac-panel"><summary>Automatic categorization</summary><p>When enabled, matching imports create balanced ledger entries and bank matches automatically. Closed accounting periods still prevent posting.</p><?php acc_form('rule_auto','');acc_field('id','Rule ID','number');acc_select('enabled','Posting mode',['0'=>'Suggest category for review','1'=>'Categorize, post and match automatically']);acc_end('Save automation'); ?></details><?php endif; ?>

    <?php elseif($view==='reconcile'): ?>
    <section class="ac-panel"><h2>Bank statements</h2><?php $rows=[];foreach($s->query('SELECT s.*,a.name FROM cdb_acc_statements s JOIN cdb_acc_accounts a ON a.id=s.account_id ORDER BY end_date DESC')->fetchAll(PDO::FETCH_ASSOC) as $r)$rows[]=['ID'=>$r['id'],'Bank'=>$r['name'],'Start'=>$r['start_date'],'End'=>$r['end_date'],'Opening'=>acc_money((int)$r['opening']),'Closing'=>acc_money((int)$r['closing']),'Status'=>$r['status'],'Completed'=>$r['completed_at']??''];acc_table($rows); ?></section>
    <?php if($can['bank']): ?><div class="ac-form-grid"><details class="ac-panel" open><summary>New statement</summary><?php acc_form('statement','');acc_accountSelect('bank','Account','bank');acc_field('start','Start date','date',date('Y-m-01'));acc_field('end','End date','date',$today);acc_field('opening','Opening balance GHS','number','0');acc_field('closing','Closing balance GHS','number','0');acc_end('Save statement'); ?></details>
    <details class="ac-panel" open><summary>Complete reconciliation</summary><p>Match the statement lines in Banking. The opening balance plus matched movements must equal the closing balance.</p><?php acc_form('reconcile','');acc_field('id','Statement ID','number');acc_end('Reconcile statement'); ?></details></div><?php endif; ?>

    <?php elseif($view==='budgets'): ?>
    <section class="ac-panel"><div class="ac-panel-head"><div><h2>Budget vs actual</h2><p><?= date('Y') ?> · GHS · posted income and expenses</p></div><a href="accounting_reports.php?report=budget_performance">Performance report ↗</a></div><?php acc_table(acc_report($s,'budget_actual',date('Y-01-01'),$today)); ?></section>
    <?php if($can['prepare']): ?><details class="ac-panel" open><summary>Set monthly budget</summary><?php acc_form('budget','');acc_accountSelect('account','Account','budget');acc_field('year','Year','number',date('Y'));acc_select('month','Month',array_combine(range(1,12),array_map(fn($m)=>date('F',mktime(0,0,0,$m,1)),range(1,12))),date('n'));acc_field('amount','Budget in GHS','number','0'); ?><label class="ac-checkbox"><input type="checkbox" name="use_history" value="1">Use the same month’s posted amount from last year</label><?php acc_end('Save budget'); ?></details><?php endif; ?>

    <?php if($can['prepare'])acc_import('budget_import','Import monthly budgets','account_code,year,month,amount'); ?>

    <?php elseif($view==='settings'): $settings=$s->query('SELECT * FROM cdb_acc_settings WHERE id=1')->fetch(PDO::FETCH_ASSOC); ?>
    <div class="ac-grid">
    <section class="ac-panel"><h2>General</h2><dl class="ac-definition"><dt>Accounting currency</dt><dd>GHS</dd><dt>Operational source currency</dt><dd>USD</dd><dt>Accounting basis</dt><dd>Accrual</dd><dt>Banking</dt><dd>Manual Ghana bank statements</dd><dt>Closed through</dt><dd><?= h($settings['closed_through']??'No closed period') ?></dd></dl></section>
    <section class="ac-panel"><h2>Currency rates</h2><p>USD entries save the rate effective when the value is entered. GHS source bills use their recorded amount.</p>
        <?php $rates=$s->query('SELECT changed_at AS Effective,new_rate AS "GHS per USD",changed_by AS "Changed by" FROM cdb_exchange_rate_log ORDER BY changed_at DESC,id DESC LIMIT 12')->fetchAll(PDO::FETCH_ASSOC);acc_table($rates,'Record a USD/GHS rate in company settings before entering USD amounts.'); ?>
        <a href="tools.php">Company currency settings →</a>
    </section>
    <?php $dts=acc_detailTypes($s); $isMods=$s->query('SELECT m.*,a.code,a.name,a.type FROM cdb_acc_is_mods m JOIN cdb_acc_accounts a ON a.id=m.account_id ORDER BY m.sort,a.code')->fetchAll(PDO::FETCH_ASSOC); ?>
    <section class="ac-panel"><h2>Account detail types</h2><p>The detail types offered when you add an account. A type in use by an account cannot be deleted.</p>
        <?php $dtRows=[];foreach($s->query('SELECT d.id,d.type,d.name,(SELECT COUNT(*) FROM cdb_acc_accounts a WHERE a.type=d.type AND a.detail_type=d.name) used FROM cdb_acc_detail_types d ORDER BY d.type,d.name')->fetchAll(PDO::FETCH_ASSOC) as $r)$dtRows[]=['ID'=>$r['id'],'Account type'=>ucfirst($r['type']),'Detail type'=>$r['name'],'Accounts using it'=>$r['used']];acc_table($dtRows,'No detail types yet.'); ?>
        <?php if($can['settings']): ?><details class="ac-panel"><summary>Add detail type</summary><?php acc_form('detail_type_add','');acc_select('type','Account type',['asset'=>'Asset','liability'=>'Liability','equity'=>'Equity','income'=>'Income','expense'=>'Expense']);acc_field('name','Detail type name');acc_end('Add detail type'); ?></details>
        <details class="ac-panel"><summary>Delete detail type</summary><?php acc_form('detail_type_delete','');acc_field('id','Detail type ID','number');acc_end('Delete detail type'); ?></details><?php endif; ?>
    </section>
    <section class="ac-panel"><h2>Income statement modification</h2><p>Rename, group and order income and expense lines on every profit and loss report. Amounts and totals never change.</p>
        <?php acc_table(array_map(fn($r)=>['Code'=>$r['code'],'Account'=>$r['name'],'Shown as'=>$r['label']?:'—','Group'=>$r['grp']?:ucfirst($r['type']),'Order'=>$r['sort'],'Active'=>$r['active']?'Yes':'No'],$isMods),'No changes: reports use the chart of accounts names.'); ?>
        <?php if($can['settings']): ?><details class="ac-panel"><summary>Add or edit a line</summary><?php acc_form('is_mod','');acc_accountSelect('account','Income or expense account');acc_field('label','Show as (leave empty to keep the name)','text','',false);acc_field('grp','Group (e.g. Shipping revenue, Staff costs)','text','',false);acc_field('sort','Order','number','0',false); ?><label class="ac-check"><input type="checkbox" name="active" value="1" checked> Active</label><?php acc_end('Save line'); ?></details>
        <details class="ac-panel"><summary>Reset income statement modification</summary><?php acc_form('is_mod_reset','');acc_field('reason','Reason');acc_end('Reset all lines'); ?></details><?php endif; ?>
    </section>
    </div>
    <?php if($can['settings']): ?><details class="ac-panel" open><summary>Financial year and period closing</summary><?php acc_form('settings','');acc_select('fiscal_month','First month of fiscal year',array_combine(range(1,12),array_map(fn($m)=>date('F',mktime(0,0,0,$m,1)),range(1,12))),(string)$settings['fiscal_month']);acc_field('closed_through','Close through (blank reopens all periods)','date',$settings['closed_through']??'',false);acc_field('reason','Reason for change');acc_end('Save settings'); ?></details><?php endif; ?>
    <section class="ac-panel"><h2>Source posting mappings</h2><p>Connect shipment invoices, discounts and payments to your chart of accounts. Mapping changes create adjustments on the next full synchronization.</p><?php acc_table($s->query('SELECT m.source_code Source,a.code Code,a.name Account,a.type Type FROM cdb_acc_posting_maps m JOIN cdb_acc_accounts a ON a.id=m.account_id ORDER BY m.source_code')->fetchAll(PDO::FETCH_ASSOC)); ?>
    <?php if($can['settings']): acc_form('mapping','');acc_select('source_code','Source',['1000'=>'Cash receipts','1010'=>'Gateway receipts / bank clearing','1100'=>'Shipment receivables','4000'=>'Shipment revenue','4010'=>'Handling income','4090'=>'Shipment discounts']);acc_accountSelect('account','Ledger account');acc_field('reason','Reason');acc_end('Save mapping');endif; ?></section>
    <section class="ac-panel"><h2>Accounting audit trail</h2><?php acc_table($s->query('SELECT created_at Time,actor Actor,action Action,entity Entity,entity_id Reference,detail Details FROM cdb_acc_audit ORDER BY id DESC LIMIT 100')->fetchAll(PDO::FETCH_ASSOC)); ?></section>
    <?php endif; ?>
</div>
</div>
<script>
/* Finance has its own menu: the main menu stays folded; this button brings it back (and hides it again) */
(function () {
    var b = document.querySelector('[data-acx-main]'), tg = document.getElementById('navtg');
    if (!b || !tg) return;
    var mob = matchMedia('(max-width: 900px)');
    function label() { var open = mob.matches ? tg.checked : !tg.checked; b.querySelector('span').textContent = open ? 'Hide main menu' : 'Main menu'; b.setAttribute('aria-expanded', String(open)); }
    b.addEventListener('click', function () { tg.checked = !tg.checked; tg.dispatchEvent(new Event('change')); label(); });
    tg.addEventListener('change', label); label();
})();
</script>
