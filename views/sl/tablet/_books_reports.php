<?php
/** Books, reports: every report of the books, the chosen one with its figures and its table. GET report, from, to. */
require_once __DIR__ . '/_books_table.php';
require_once CDP_ROOT . '/helpers/export_guard.php';
$report = (string) $d['report'];
$cat = acc_reports();
$g = sl_phoneAccReports($s, $from, $to);
$link = fn(string $k) => 'accounting_reports.php?' . http_build_query(['from' => $from, 'to' => $to, 'report' => $k]);
$groups = [];
foreach ($cat as $k => $c) $groups[$c[1]][$k] = $c[0];
$name = $cat[$report][0] ?? 'Report';
$fam = ['profit' => 'pl', 'profit_percent' => 'pl', 'profit_comparison' => 'pl', 'profit_detail' => 'pl', 'profit_monthly' => 'pl', 'profit_ytd' => 'pl', 'balance' => 'bs', 'balance_comparison' => 'bs', 'balance_detail' => 'bs', 'balance_summary' => 'bs', 'tax' => 'tax', 'tax_detail' => 'tax', 'tax_summary' => 'tax'][$cat[$report][2] ?? ''] ?? '';
$facts = $fam === 'pl' ? [['Income', $g['income'], ''], ['Expenses', $g['expense'], ''], ['Profit', $g['profit'], $g['profit'] < 0 ? 'dn' : 'up']] : ($fam === 'bs' ? [['Assets', $g['assets'], ''], ['Liabilities', $g['liabilities'], ''], ['Equity', $g['equity'], '']] : ($fam === 'tax' ? [['Tax due', $g['taxDue'], $g['taxDue'] > 0 ? 'wn' : '']] : []));
$ic = ['Business overview' => 'chart', 'Banking' => 'database', 'Bookkeeping' => 'book', 'Sales tax' => 'receipt', 'Sales and customers' => 'users', 'Expenses and suppliers' => 'file', 'Budgets' => 'gauge', 'Receivables' => 'owed', 'Payables' => 'clock'];
$filter = '<form method="get" action="accounting_reports.php" class="rowx tm-dates" data-tb-swap><input type="hidden" name="report" value="' . h($report) . '"><label class="tm-date"><span>From</span><input type="date" name="from" value="' . h($from) . '" max="' . h(date('Y-m-d')) . '"></label><label class="tm-date"><span>To</span><input type="date" name="to" value="' . h($to) . '" max="' . h(date('Y-m-d')) . '"></label></form>';
?>
<main class="tc fit"><?= $flash ?><div class="sp2 tm-rps">
<section class="pn tl" aria-label="Reports" data-tb-part="list"><div class="rows" data-tb-scroll="rows" style="padding-top:8px"><?php foreach ($groups as $t => $items): ?><h2 class="tm-gh"><?= h($t) ?></h2><?php foreach ($items as $k => $l): $on = $k === $report; ?><a class="lr sm<?= $on ? ' on' : '' ?>"<?= $on ? ' aria-current="true"' : '' ?> href="<?= h($link($k)) ?>" data-tb-swap><i class="ic i-<?= $ic[$t] ?? 'chart' ?>" aria-hidden="true"></i><span class="tx"><b><?= h($l) ?></b></span></a><?php endforeach; endforeach; ?></div></section>
<section class="pn clip tm-rep" aria-label="Report" data-tb-part="detail"><div class="ph in"><?= $up ?><h2><?= h($name) ?></h2><?php if (cdp_canExportData()): ?><?= sl_tabletIcon('download', 'Download as a spreadsheet', $link($report) . '&export=1', 'download') ?><?php endif; ?><?= sl_tabletIcon('print', 'Print', '', 'onclick="window.print()"') ?></div>
<div class="tm-rh"><?= $filter ?></div>
<?php if ($facts): ?><div class="tm-big" style="padding:0 20px 16px"><?php foreach ($facts as $f): ?><div><small><?= $f[0] ?></small><b class="<?= $f[2] ?>" style="font-size:26px"><?= h(sl_phAcc($f[1])) ?></b></div><?php endforeach; ?></div><?php endif; ?>
<?= sl_tmTable((array) $d['report_rows']) ?></section>
</div></main>
