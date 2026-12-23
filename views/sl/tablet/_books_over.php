<?php
/** Books, overview: income, costs, profit and cash of the period, months as squares, what has to be done. */
$o = sl_phoneAccOverview($s, $dash, $from, $to);
$today = date('Y-m-d');
$spans = ['month' => [date('Y-m-01'), 'Month'], 'quarter' => [date('Y-m-01', mktime(0, 0, 0, (int) (floor((date('n') - 1) / 3) * 3 + 1), 1)), 'Quarter'], 'year' => [date('Y-01-01'), 'Year']];
$trend = array_values((array) $dash['trend']);
$tone = fn(string $x, bool $good = true) => str_starts_with($x, '+') ? ($good ? 'up' : 'wn') : (str_starts_with($x, '-') ? ($good ? 'dn' : 'up') : '');
$col = fn(string $k) => array_map(fn($t) => (int) $t[$k] / 100, $trend);
$todo = '';
if ($o['pendingSync']) $todo .= sl_tmRow('refresh', sl_num($o['pendingSync']) . ' shipment changes to post', 'Bills and payments of the app', '<i class="ic ic-sm i-right" aria-hidden="true"></i>', 'accounting.php?view=transactions');
if ($o['unmatched']) $todo .= sl_tmRow('link', sl_num($o['unmatched']) . ($o['unmatched'] === 1 ? ' bank line to match' : ' bank lines to match'), (string) ($o['unmatchedBank']['name'] ?? ''), '<i class="ic ic-sm i-right" aria-hidden="true"></i>', 'accounting_banking.php');
if ($o['overdueBills']['n']) $todo .= sl_tmRow('file', sl_num($o['overdueBills']['n']) . ($o['overdueBills']['n'] == 1 ? ' supplier bill is late' : ' supplier bills are late'), $o['overdueBills']['party'] . ', ' . sl_phAcc((int) $o['overdueBills']['v']), '<i class="ic ic-sm i-right" aria-hidden="true"></i>', 'accounting_bills.php?show=pay', 'red');
if ($o['drafts']) $todo .= sl_tmRow('book', sl_num($o['drafts']) . ($o['drafts'] === 1 ? ' draft journal to post' : ' draft journals to post'), $o['draftText'], '<i class="ic ic-sm i-right" aria-hidden="true"></i>', 'accounting.php?view=journals');
$isMonth = $from === date('Y-m-01') && $to === $today;
$span = sl_date($from, 'j M') . ' to ' . sl_date($to, 'j M Y');
$delta = fn(string $x) => $isMonth ? (str_starts_with($x, 'first') ? '' : $x) : $span; // the change is against the month before, so it belongs to a month only
$cats = array_slice(array_values(array_filter((array) $dash['categories'], fn($c) => (int) $c['amount'] > 0)), 0, 6);
?>
<main class="tc"><?= $flash ?>
<?= sl_tabletTiles([
    ['dollar', 'Income', sl_phAcc($o['income'], true), 'note' => $delta($o['incomeDelta']), 'tone' => $isMonth ? $tone($o['incomeDelta']) : '', 'spark' => $col('income')],
    ['receipt', 'Expenses', sl_phAcc($o['expense'], true), 'note' => $delta($o['expenseDelta']), 'tone' => $isMonth ? $tone($o['expenseDelta'], false) : '', 'spark' => $col('expense')],
    ['chart', 'Profit', sl_phAcc($o['profit'], true), 'note' => $o['income'] > 0 ? str_replace('-', '−', (string) $o['margin']) . '% margin' : 'No income posted', 'tone' => $o['profit'] < 0 ? 'dn' : 'up'],
    ['database', 'Cash and banks', sl_phAcc($o['cash'], true), 'note' => count($o['banks']) . (count($o['banks']) === 1 ? ' account' : ' accounts'), 'href' => 'accounting_banking.php'],
]) ?>
<div class="g">
<section class="pn pad s8" aria-label="Month by month"><div class="ph"><h2>Month by month</h2><nav class="chips" aria-label="Period"><?php foreach ($spans as [$f, $l]): $on = $from === $f && $to === $today; ?><a href="accounting.php?from=<?= h($f) ?>&amp;to=<?= $today ?>"<?= $on ? ' class="on" aria-current="true"' : '' ?>><?= $l ?></a><?php endforeach; ?></nav></div>
<?php if ($o['income'] || $o['expense']): ?><?= sl_phoneSquareTable(['x' => array_map(fn($t) => date('M', strtotime($t['month'] . '-01')), $trend), 'pre' => 'GH₵', 'title' => 'Income and expenses by month', 'note' => $span, 'series' => [['Income', 3, $col('income')], ['Expenses', 5, $col('expense')]]]) ?><?php else: ?><div class="none"><i class="ic i-chart" aria-hidden="true"></i><b>Nothing posted in this period</b></div><?php endif; ?>
<div class="kv"><div><small>Customers owe</small><b><?= h(sl_phAcc((int) round(100 * (float) sl_scalar('SELECT COALESCE(SUM(GREATEST(0, amount_ghs - COALESCE(discount_ghs, 0) - COALESCE(paid_ghs, 0))), 0) FROM cdb_consolidate_customer_billing')))) ?></b></div><div><small>You owe suppliers</small><b class="<?= $o['payable'] > 0 ? 'wn' : '' ?>"><?= h(sl_phAcc($o['payable'])) ?></b></div></div></section>
<section class="pn pad s4" aria-label="To do"><div class="ph"><h2>To do</h2></div><?php if ($todo !== ''): ?><div class="tm-ls"><?= $todo ?></div><?php else: ?><div class="none"><i class="ic i-check" aria-hidden="true"></i><b>The books are up to date</b></div><?php endif; ?></section>
<section class="pn pad s5 p6" aria-label="Cash and banks"><div class="ph"><h2>Cash and banks</h2><a class="lk" href="accounting_banking.php">Bank</a></div><div class="tm-ls"><?php foreach ($o['banks'] as $b) echo sl_tmRow($b['momo'] ? 'phone' : ($b['cash'] ? 'dollar' : 'database'), $b['name'], $b['verified'] ? 'Checked ' . sl_date($b['verifiedAt'], 'j M') : ($b['cash'] ? 'Not counted yet' : 'Not checked yet'), '<b>' . h(sl_phAcc($b['closing'])) . '</b>', 'accounting_banking.php?acct=' . $b['id'], $b['closing'] < 0 ? 'red' : 'plain'); ?></div></section>
<section class="pn pad s7 p6" aria-label="Where it went"><div class="ph"><h2>Where it went</h2><a class="lk" href="accounting_expenses.php">Expenses</a></div><?php if ($cats): ?><div class="pc"><?= sl_phoneSquareRows(array_map(fn($c) => [$c['name'], max(0, (int) $c['amount']), '', 1, sl_phAcc((int) $c['amount'])], $cats)) ?></div><?php else: ?><div class="none"><i class="ic i-receipt" aria-hidden="true"></i><b>No expense in this period</b></div><?php endif; ?></section>
</div></main>
