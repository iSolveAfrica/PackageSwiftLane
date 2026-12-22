<?php
/**
 * M-Balance: one customer's bills (report_customers_balance_detail.php?customer=&fecha_inicio=&fecha_fin=), opened from the customer
 * balance report. Same $d and rows as the web page (sl_balanceDetailData). The bills are kept in Ghana cedis, so the
 * amounts are written in cedis here. A bill opens its price list only for people who may open it.
 */
require_once __DIR__ . '/_r3.php';
$slPhone['nav'] = 'staff';
$slPhone['scripts'][] = 'dataJs/sl/phone/r3.js';
$ghs = fn($v): string => '₵' . number_format((float) $v, 2);
$iso = fn(string $v): string => preg_match('#^\d{4}/\d{2}/\d{2}$#', $v) ? str_replace('/', '-', $v) : '';
$from = $iso($d['from']);
$to = $iso($d['to']);
$range = $from !== '' && $to !== '' ? sl_date($from, 'j M Y') . ' to ' . sl_date($to, 'j M Y') : 'All dates';
$sheet = $user->cdp_hasPermission('financial_sheet');
$one = $d['customerId'] > 0;
$profile = $one && $user->cdp_hasPermission(['view_client_list', 'edit_client']) ? sl_route('CustomerProfile', ['id' => $d['customerId']]) : '';
$n = count($d['rows']);
$open = count(array_filter($d['rows'], fn($r) => $r['balance'] > 0.005));
$url = fn(string $f, string $t): string => 'report_customers_balance_detail.php?' . http_build_query(array_filter(['customer' => $d['customerId'] ?: '', 'fecha_inicio' => $f, 'fecha_fin' => $t], fn($v) => $v !== ''));
$quick = [['All dates', '', ''], ['This month', date('Y-m-01'), date('Y-m-d')], ['Last month', date('Y-m-01', strtotime('first day of last month')), date('Y-m-t', strtotime('first day of last month'))], ['This year', date('Y-01-01'), date('Y-m-d')]];
$known = false;
foreach ($quick as $q) if ($q[1] === $from && $q[2] === $to) $known = true;
sl_phoneSheet('bd-range', 'Bills between two dates', '<form class="v2-shb" method="get" action="report_customers_balance_detail.php">' . ($one ? '<input type="hidden" name="customer" value="' . (int) $d['customerId'] . '">' : '') . sl_gIn('From', 'fecha_inicio', 'date', $from) . sl_gIn('To', 'fecha_fin', 'date', $to) . '<div class="mx-btns"><button type="submit" class="mx-btn">Show these bills</button></div></form>');
?>
<?= sl_gTop('Customer balance', $d['customer'], 'report_view.php?r=report_customers_balance_list', [
    $profile !== '' ? ['icon' => 'user', 'label' => 'Open the customer', 'href' => $profile] : null,
    ['icon' => 'print', 'label' => 'Print or save as PDF', 'attrs' => 'data-sl-print data-sheet-close'],
    ['icon' => 'chart', 'label' => 'All customer balances', 'href' => 'report_view.php?r=report_customers_balance_list'],
]) ?>
<main class="mx-body">
<section class="mx-hero<?= $d['sum']['balance'] > 0.005 ? '' : ' lt' ?>"><div class="mx-hk"><span><?= $d['locker'] ? 'Locker ' . h($d['locker']) : ($one ? 'Balance' : 'All customers') ?></span><span class="mx-tag"><?= $n === 0 ? 'No bills' : ($open ? $open . ' to pay' : 'All paid') ?></span></div><div class="mx-hv"><?= h($ghs($d['sum']['balance'])) ?></div><small>still to pay · <?= h($range) ?></small></section>
<nav class="mx-seg" aria-label="Dates"><?php foreach ($quick as $q): $on = $q[1] === $from && $q[2] === $to; ?><a class="<?= $on ? 'on' : '' ?>" href="<?= h($url($q[1], $q[2])) ?>"<?= $on ? ' aria-current="page"' : '' ?>><?= h($q[0]) ?></a><?php endforeach; ?><button type="button" class="<?= $known ? '' : 'on' ?>" data-sheet="bd-range" aria-haspopup="dialog">Dates</button></nav>
<div class="mx-k c2">
<?= sl_gKpi('receipt', 'Billed', $ghs($d['sum']['total']), ['note' => $n . ($n === 1 ? ' bill' : ' bills')]) ?>
<?= sl_gKpi('check', 'Paid', $ghs($d['sum']['paid']), ['note' => sl_pct($d['sum']['paid'], $d['sum']['total']) . '% of what was billed', 'tone' => 'up']) ?>
</div>
<?= sl_gSec('Bills', $n ? 'Newest first' : '') ?>
<?php if (!$n): ?><section class="mx-card"><?= sl_mxEmpty('receipt', 'No bills in this period', $range === 'All dates' ? 'This customer has not been billed yet.' : 'Choose other dates to see more.', $range === 'All dates' ? 'All customer balances' : 'Show all dates', $range === 'All dates' ? 'report_view.php?r=report_customers_balance_list' : $url('', '')) ?></section>
<?php else: ?>
<?php if ($n > 10): ?><div class="mx-srch"><label><i class="ic i-search" aria-hidden="true"></i><input type="search" placeholder="Find a bill by consolidation or status" aria-label="Find a bill by consolidation or status" data-r3-q="#bd-list"></label></div><?php endif; ?>
<section class="mx-card mx-list r3-wrap" id="bd-list" data-r3-list><?php foreach ($d['rows'] as $r): $tag = $sheet ? 'a' : 'div'; $paid = $r['balance'] <= 0.005; ?>
<<?= $tag ?> class="mx-row r3-bill" data-r3-item="<?= h($r['ref'] . ' ' . $r['date'] . ' ' . $r['status']) ?>"<?= $sheet ? ' href="' . h('financial_sheet_consolidation.php?id=' . (int) $r['id'] . ($one ? '&sid=' . (int) $d['customerId'] : '')) . '"' : '' ?>><span class="mx-li"><i class="ic i-receipt" aria-hidden="true"></i></span><span class="mx-rm"><b class="mono"><?= h($r['ref']) ?></b><small><?= h(sl_date($r['date'], 'j M Y')) ?> · billed <?= h($ghs($r['amount'])) ?></small><?php if ($r['paid'] > 0 || $r['discount'] > 0): ?><small><?= h(implode(' · ', array_filter([$r['discount'] > 0 ? 'discount ' . $ghs($r['discount']) : '', $r['paid'] > 0 ? 'paid ' . $ghs($r['paid']) : '']))) ?></small><?php endif; ?></span><span class="mx-rr"><b><?= h($paid ? $ghs(0) : $ghs($r['balance'])) ?></b><?= sl_pill($r['status'] === 'Outstanding' ? 'To pay' : ($r['status'] === 'Part Paid' ? 'Part paid' : $r['status']), $r['cls']) ?></span></<?= $tag ?>>
<?php endforeach; ?><p class="mx-note r3-none" data-r3-none hidden>Nothing matches your search.</p><button type="button" class="r3-more" data-r3-more hidden>Show more</button></section>
<?php endif; ?>
</main>
