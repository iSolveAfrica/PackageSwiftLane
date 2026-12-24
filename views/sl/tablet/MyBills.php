<?php
/**
 * T-CBills (my_bills.php): what there is to pay or was paid, and the chosen bill as a receipt (sel = order:ID or consol:ID).
 * $d = sl_billsData() (GET filter, period). Payments have their own page, my_payments.php.
 */
include __DIR__ . '/_cust.php';
require_once CDP_ROOT . '/views/sl/data/customer_money.php';
require_once CDP_ROOT . '/views/sl/phone/_charts.php';
global $core;
$slPhone['tab'] = 'Bills';
$slPhone['scripts'][] = 'dataJs/sl/phone/charts.js';
$f = (string) $d['filter'];
$per = (string) $d['period'];
$online = !empty($d['canPay']) && !empty($d['gateway']) && !empty($d['consolidated']);
$bills = (array) $d['bills'];
$ref = fn(array $b) => $b['kind'] === 'consol' ? 'consol:' . (int) $b['cid'] : 'order:' . (int) $b['oid'];
$sel = preg_match('/^(order|consol):\d+$/', (string) ($_GET['sel'] ?? '')) ? (string) $_GET['sel'] : ($bills ? $ref($bills[0]) : '');
$rc = $sel !== '' ? sl_cmReceiptData((int) $_SESSION['userid'], $sel, $core) : null;
$what = sl_cuWhat(array_map(fn($b) => 'a' . (int) ($b['oid'] ?? 0), array_filter($bills, fn($b) => $b['kind'] === 'order')));
// The list has "Jan 6" without its year, so late or not comes from the bill itself.
$late = [];
foreach (sl_rows('SELECT order_id FROM cdb_add_order WHERE sender_id = :u AND is_deleted = 0 AND due_date < CURDATE()', [':u' => (int) $_SESSION['userid']]) as $r) $late[(int) $r->order_id] = true;
$ghs = fn(string $m) => preg_replace('/^GHS /', 'GH₵', $m);
$n = (int) $d['owingN'];
// shipped-together bills are in cedis and the others in the money of the site: both are named, never added up
$sum = implode(' and ', array_filter([$d['owingGhs'] > 0 ? 'GH₵' . number_format((float) $d['owingGhs'], 2) : '', $d['owing'] !== sl_moneyDue(0) ? $d['owing'] : '']));
sl_phoneSheet('more', 'More actions', implode('', array_map('sl_phoneSheetRow', [['icon' => 'activity', 'label' => 'Payments made', 'href' => 'my_payments.php'], ['icon' => 'tag', 'label' => 'Check prices', 'href' => sl_route('QuoteCalculator')], ['icon' => 'flag', 'label' => 'Question a charge', 'href' => 'support.php'], ['icon' => 'pin', 'label' => 'My addresses', 'href' => sl_route('MyAccount')]])));
$rows = [];
foreach (array_reverse((array) $d['bars']) as $b) if ((float) $b['h'] > 0) $rows[] = [$b['l'], (float) $b['h'], '', $b['now'] ? 1 : 3, $b['v']];
$tabs = ['owing' => 'To pay', 'settled' => 'Paid', 'all' => 'All'];
$sg = '<nav class="cu-sg" aria-label="Which bills">';
foreach ($tabs as $k => $l) $sg .= '<a class="' . ($k === $f ? 'on' : '') . '"' . ($k === $f ? ' aria-current="true"' : '') . ' href="' . h(sl_url(['filter' => $k, 'sel' => null])) . '" data-tb-swap>' . $l . ($k === 'owing' && $n ? ' <em>' . $n . '</em>' : '') . '</a>';
$sg .= '<a href="my_payments.php">Payments</a></nav>';
?>
<?= sl_tabletTop('Bills', $n ? $sum . ' to pay' . (($d['dueDate'] ?? '') !== '' ? ', next due ' . $d['dueDate'] : '') : 'All paid', $sg . sl_tabletIcon('more', 'More actions', '', 'data-sheet="more" aria-haspopup="dialog"')) ?>
<main class="tc fit"><div class="cu-pay2">
<div class="cu-bl" data-tb-part="list">
<section class="pn tl"><div class="ph in"><h2><?= ['owing' => 'Choose a bill', 'settled' => 'Paid bills', 'all' => 'All bills'][$f] ?></h2><?php if ($online && $d['owingGhs'] > 0): ?><a class="tbtn gold" style="min-height:44px" href="<?= h(sl_route('PayCheckout')) ?>">Pay GH₵<?= h(number_format((float) $d['owingGhs'], 2)) ?></a><?php else: ?><span class="cu-mu"><?= sl_num(count($bills)) ?></span><?php endif; ?></div><div class="rows" data-tb-scroll="bills">
<?php foreach ($bills as $b): $r = $ref($b); $on = $r === $sel; $t = $what['a' . (int) ($b['oid'] ?? 0)] ?? $b['no']; $due = (string) ($b['due'] ?? ''); $isLate = empty($b['settled']) && $b['kind'] === 'order' && $due !== '' && isset($late[(int) $b['oid']]); ?>
<a class="lr<?= $on ? ' on' : '' ?>"<?= $on ? ' aria-current="true"' : '' ?> href="<?= h(sl_url(['sel' => $r])) ?>" data-tb-swap><?= sl_cuArt($t) ?><span class="tx"><b><?= h($t) ?></b><small><?= h(($t !== $b['no'] ? $b['no'] . ' · ' : '') . $b['sub']) ?></small></span><span class="rt"><b class="cu-am"><?= h($ghs($b['settled'] ? $b['money'] : $b['balMoney'])) ?></b><span class="sl-pill <?= $b['settled'] ? 'paid' : ($isLate ? 'overdue' : 'pending') ?>"><?= $b['settled'] ? 'Paid' : ($due !== '' ? ($isLate ? 'Late, ' : 'Due ') . h($due) : 'To pay') ?></span></span></a>
<?php endforeach; ?>
<?php if (!$bills): ?><div class="none"><i class="ic i-check" aria-hidden="true"></i><b><?= $f === 'settled' ? 'No paid bills yet' : ($f === 'owing' ? 'You owe nothing' : 'No bills yet') ?></b></div><?php endif; ?>
</div></section>
<section class="pn cu-yr"><div class="ph in"><h2><?= $per === 'month' ? 'This month' : 'This year' ?></h2><nav class="cu-sg" aria-label="Period"><?php foreach (['month' => 'Month', 'year' => 'Year'] as $k => $l): ?><a class="<?= $per === $k ? 'on' : '' ?>"<?= $per === $k ? ' aria-current="true"' : '' ?> href="<?= h(sl_url(['period' => $k])) ?>" data-tb-swap><?= $l ?></a><?php endforeach; ?></nav></div><div class="kv" style="padding:0 20px 16px;grid-template-columns:repeat(3,minmax(0,1fr))"><div><small>Billed</small><b><?= h($d['billedY']) ?></b></div><div><small>Paid</small><b><?= h($d['paidY']) ?>, <?= (int) $d['paidPct'] ?>%</b></div><div><small>Average month</small><b><?= h($d['avg']) ?></b></div></div><?php if ($rows): ?><div class="pc-card cu-mo cu-pt" style="padding:0 20px 18px"><?= sl_phoneChartCss() . sl_phoneSquareRows(array_slice($rows, 0, 5)) ?></div><?php endif; ?></section>
</div>
<?php $part = 'detail'; include __DIR__ . '/_cust_bill.php'; ?>
</div></main>
