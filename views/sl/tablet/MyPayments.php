<?php
/**
 * Payments the customer made (my_payments.php) and the receipt of the chosen one. $d = sl_cmPaymentsData() (GET range, q, gateway, type).
 */
include __DIR__ . '/_cust.php';
require_once CDP_ROOT . '/views/sl/data/customer_money.php';
global $core;
$slPhone['tab'] = 'Bills';
$rows = (array) $d['rows'];
$of = function (array $r): string { parse_str((string) parse_url($r['href'], PHP_URL_QUERY), $x); return is_string($x['receipt'] ?? null) ? $x['receipt'] : ''; };
$sel = preg_match('/^(order|consol):\d+$/', (string) ($_GET['sel'] ?? '')) ? (string) $_GET['sel'] : '';
if ($sel === '') foreach ($rows as $r) if ($of($r) !== '') { $sel = $of($r); break; }
$rc = $sel !== '' ? sl_cmReceiptData((int) $_SESSION['userid'], $sel, $core) : null;
$what = sl_cuWhat(array_values(array_filter(array_map(fn($r) => str_starts_with($of($r), 'order:') ? 'a' . substr($of($r), 6) : '', $rows))));
$sg = '<nav class="cu-sg" aria-label="Bills and payments"><a href="' . h(sl_route('MyBills')) . '">To pay</a><a href="' . h(sl_route('MyBills', ['filter' => 'settled'])) . '">Paid</a><a href="' . h(sl_route('MyBills', ['filter' => 'all'])) . '">All</a><a class="on" aria-current="page" href="my_payments.php">Payments</a></nav>';
$opt = function (string $name, string $label, string $any, array $o, string $v): string { $h = '<select class="cu-sel" name="' . $name . '" aria-label="' . $label . '"><option value="">' . $any . '</option>'; foreach ($o as $k => $l) $h .= '<option value="' . h((string) $k) . '"' . ((string) $k === $v ? ' selected' : '') . '>' . h($l) . '</option>'; return $h . '</select>'; };
?>
<?= sl_tabletTop('Bills', $d['paid'] . ' paid in ' . ($d['range'] === '1y' ? 'a year' : strtolower($d['rangeLabel'])), $sg . sl_tabletIcon('download', 'Download as CSV', sl_url(['export' => 'csv', 'sel' => null]))) ?>
<main class="tc fit"><div class="cu-pay2">
<section class="pn tl" data-tb-part="list" aria-label="Payments"><form class="top" method="get" action="my_payments.php" role="search" data-tb-swap><input type="hidden" name="range" value="<?= h($d['range']) ?>"><label class="srch"><i class="ic i-search" aria-hidden="true"></i><input type="search" name="q" value="<?= h($d['q']) ?>" aria-label="Reference, bill or tracking" placeholder="Reference, bill or tracking" autocomplete="off" enterkeyhint="search"></label><div class="rowx"><?= $opt('gateway', 'Paid with', 'Any way to pay', array_combine($d['gateways'], array_map('ucfirst', $d['gateways'])), (string) $d['gateway']) . $opt('type', 'What for', 'Air and sea', $d['types'], (string) $d['type']) ?></div><nav class="chips" aria-label="Period"><?php foreach ($d['ranges'] as [$k, $l]): ?><a class="<?= $d['range'] === $k ? 'on' : '' ?>"<?= $d['range'] === $k ? ' aria-current="true"' : '' ?> href="<?= h(sl_url(['range' => $k, 'sel' => null])) ?>" data-tb-swap><?= h($l) ?></a><?php endforeach; ?></nav></form>
<div class="cu-in2" data-tb-part="rows"><div class="rows" data-tb-scroll="pays"><?php foreach ($rows as $r): $o = $of($r); $on = $o !== '' && $o === $sel; $t = $what[str_replace('order:', 'a', $o)] ?? ($r['inv'] !== '' ? $r['inv'] : $r['ref']); $tag = $o !== '' ? 'a' : 'div'; ?>
<<?= $tag ?> class="lr<?= $on ? ' on' : '' ?>"<?= $o !== '' ? ' href="' . h(sl_url(['sel' => $o])) . '" data-tb-swap' : ' style="cursor:default"' ?><?= $on ? ' aria-current="true"' : '' ?>><?= sl_cuArt($t) ?><span class="tx"><b><?= h($t) ?></b><small><?= h($r['at'] . ' · ' . $r['method'] . ($r['ref'] !== $t ? ' · ' . $r['ref'] : '')) ?></small></span><span class="rt"><b class="cu-am"><?= h($r['amt']) ?></b><span class="sl-pill <?= h($r['cls'] === 'paid' ? 'paid' : ($r['cls'] === 'refunded' ? 'pending' : $r['cls'])) ?>"><?= h($r['st']) ?></span></span></<?= $tag ?>>
<?php endforeach; if (!$rows): ?><div class="none"><i class="ic i-receipt" aria-hidden="true"></i><b><?= $d['q'] !== '' ? 'No payment like that' : 'No payments in this period' ?></b></div><?php endif; ?></div>
<div class="foot" style="justify-content:space-between;align-items:center"><span class="cu-mu"><?= sl_num($d['paidN']) ?> payment<?= $d['paidN'] === 1 ? '' : 's' ?><?= $d['refundedN'] ? ', ' . h($d['refunded']) . ' given back' : '' ?></span><b style="font-size:19px;font-weight:600"><?= h($d['paid']) ?></b></div></div></section>
<?php $part = 'detail'; include __DIR__ . '/_cust_bill.php'; ?>
</div></main>
