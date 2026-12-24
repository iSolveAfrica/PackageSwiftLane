<?php
/** M-CBills: the customer's bills (sl_billsData() in views/sl/data/portal.php), as the design's phone screen. */
require_once CDP_ROOT . '/helpers/sl_mx.php';
$me = sl_phoneMe();
$slPhone['tab'] = 'Bills';
$f = (string) ($d['filter'] ?? 'owing');
$canOnline = !empty($d['canPay']) && !empty($d['gateway']) && !empty($d['consolidated']);
$bills = (array) ($d['bills'] ?? []);
require_once __DIR__ . '/_ca_more.php';
require_once __DIR__ . '/_charts.php';
// Dollars and cedis are two bills: they stand on their own lines and are never added together.
$all = $f === 'all' ? $bills : sl_customerBillRecords((int) $_SESSION['userid'], $core);
$owe = ['usd' => 0.0, 'ghs' => 0.0];
$paid = $owe;
$owingN = $settledN = 0;
foreach ($all as $b) {
    $c = $b['ghs'] ? 'ghs' : 'usd';
    if ($b['settled']) $settledN++; else { $owingN++; $owe[$c] += (float) $b['balance']; }
    if (substr((string) $b['date'], 0, 4) === date('Y')) $paid[$c] += (float) $b['amount'] - (float) $b['balance'];
}
$ghs = fn(float $v): string => sl_moneyFmt($v, 'GHS', 2);
$two = fn(array $v): string => '<b>' . h($v['usd'] > 0 || $v['ghs'] <= 0 ? sl_moneyDue($v['usd']) : $ghs($v['ghs'])) . '</b>' . ($v['usd'] > 0 && $v['ghs'] > 0 ? '<em>+ ' . h($ghs($v['ghs'])) . '</em>' : '');
// The due date of each open bill, soonest first; a bill without one comes after them.
$due = [];
$ids = array_map(fn($b) => (int) $b['oid'], array_filter($bills, fn($b) => $b['kind'] === 'order' && !$b['settled']));
if ($ids) foreach (sl_rows('SELECT order_id, due_date FROM cdb_add_order WHERE sender_id = :u AND order_id IN (' . implode(',', $ids) . ')', [':u' => (int) $_SESSION['userid']]) as $r) if (!empty($r->due_date) && strtotime((string) $r->due_date) > 0) $due[(int) $r->order_id] = substr((string) $r->due_date, 0, 10);
foreach ($bills as &$b) $b['dueOn'] = $b['kind'] === 'order' && !$b['settled'] ? $due[(int) $b['oid']] ?? '' : '';
unset($b);
usort($bills, fn($a, $b) => [$a['settled'], $a['dueOn'] === '', $a['dueOn'], $b['date']] <=> [$b['settled'], $b['dueOn'] === '', $b['dueOn'], $a['date']]);
$bars = (array) ($d['bars'] ?? []);
$year = array_map(fn($b) => sl_caNum($b['v']), $bars);
?>
<?php require_once __DIR__ . '/_ca_more.php'; ?>
<?= sl_caCss() ?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-ph-cust.css')) ?>">
<?= sl_phoneTop('My bills', '', ['avatar' => $me['ini'], 'href' => sl_route('MyAccount'), 'online' => true], sl_phoneIcon('search', 'Search', sl_route('LiveTracking')) . sl_phoneIcon('bell', 'Notifications', sl_route('MyNotifications'))) ?>
<main class="mx-body">
<section class="mb-t">
<a href="<?= h(sl_route('MyBills', ['filter' => 'owing'])) ?>"<?= $owingN ? ' class="ow"' : '' ?>><span class="mx-li"><i class="ic i-receipt" aria-hidden="true"></i></span><small>To pay</small><?= $two($owe) ?><span><?= $owingN ?> bill<?= $owingN === 1 ? '' : 's' ?></span></a>
<a href="<?= h(sl_route('MyBills', ['filter' => 'settled'])) ?>"><span class="mx-li"><i class="ic i-check" aria-hidden="true"></i></span><small>Paid this year</small><?= $two($paid) ?><span><?= h(date('Y')) ?></span></a>
</section>
<?php if ($owingN > 0): ?><a class="mx-btn or pay" href="<?= h(sl_route('PayCheckout')) ?>"><i class="ic ic-sm i-card" aria-hidden="true"></i><?= $canOnline && $owe['ghs'] > 0 ? 'Pay' : 'Pay at the office' ?></a><?php endif; ?>
<form method="get" action="<?= h(sl_route('MyBills')) ?>"><div class="mx-seg"><?php foreach (['all' => 'All', 'owing' => 'To pay', 'settled' => 'Paid'] as $k => $l): ?><button type="submit" name="filter" value="<?= h($k) ?>" aria-pressed="<?= $f === $k ? 'true' : 'false' ?>" class="<?= $f === $k ? 'on' : '' ?>"><?= h($l) ?><?= $k === 'owing' && $owingN ? ' ' . $owingN : ($k === 'settled' && $settledN ? ' ' . $settledN : '') ?></button><?php endforeach; ?></div></form>
<?php if ($bills): ?>
<section class="mx-card mx-list">
<?php foreach ($bills as $b):
    $late = $b['dueOn'] !== '' && $b['dueOn'] < date('Y-m-d');
    $href = $b['kind'] === 'order' ? sl_route('ShipmentDetail', ['id' => $b['oid']]) : ($b['settled'] ? sl_route('MyBills') . '?receipt=consol:' . (int) $b['cid'] : sl_route('PayCheckout', ['cid' => $b['cid']]));
    $sum = $b['settled'] ? $b['amount'] : $b['balance'];
?>
<a class="mx-row" href="<?= h($href) ?>"><span class="mx-li"><i class="ic i-receipt" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($b['no']) ?></b><small><?= $b['dueOn'] !== '' ? 'Due ' . h(sl_date($b['dueOn'], 'j M')) : h($b['settled'] ? 'Billed ' . sl_date($b['date'], 'j M Y') : 'Billed ' . sl_date($b['date'], 'j M')) ?></small></span><span class="mx-rr"><b><?= h($b['ghs'] ? $ghs((float) $sum) : sl_moneyDue($sum)) ?></b><?php if ($late): ?><span class="b1-st sm bad">Late</span><?php elseif ($b['settled'] && $f === 'all'): ?><span class="b1-st sm ok">Paid</span><?php endif; ?></span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></a>
<?php endforeach; ?>
</section>
<?php else: ?>
<section class="mx-card"><?= sl_mxEmpty('receipt', $f === 'settled' ? 'No paid bills yet' : ($f === 'owing' ? 'You owe nothing' : 'No bills yet'), $f === 'owing' ? 'New bills show up here.' : '') ?></section>
<?php endif; ?>
<?php if (array_sum($year) > 0): ?><section class="mx-card pc"><div class="mx-sec"><h2>Billed, last 12 months</h2></div><?= sl_phoneSquareTable(['x' => array_column($bars, 'l'), 'series' => [['Billed', 1, $year]], 'pre' => preg_replace('/[\d.,\s-]+$/u', '', (string) end($bars)['v']), 'title' => 'Billed by month', 'last' => true]) ?></section><?php endif; ?>
<a class="mx-card mx-row" href="support.php"><span class="mx-li"><i class="ic i-help" aria-hidden="true"></i></span><span class="mx-rm"><b>Question a charge</b><small>Wrong weight or price? Ask us</small></span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></a>
<a class="mx-card mx-row" href="<?= h(sl_route('QuoteCalculator')) ?>"><span class="mx-li"><i class="ic i-tag" aria-hidden="true"></i></span><span class="mx-rm"><b>Check prices before you ship</b><small>By weight</small></span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></a>
<a class="mx-card mx-row" href="<?= h('my_payments.php') ?>"><span class="mx-li"><i class="ic i-activity" aria-hidden="true"></i></span><span class="mx-rm"><b>Payment history</b><small>What you paid, with receipts</small></span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></a>
</main>
