<?php
/**
 * T-Finance: money in, costs and profit of a period, cash and banks, and what waits (financial_overview.php, finance on).
 * $d = views/sl/data/finance.php sl_financialOverviewData(). FinancialOverviewRestricted.php includes this file for people
 * without money rights: $d carries no amount then, and the invoices to follow up are shown in place of the charts.
 */
require_once __DIR__ . '/_money.php';
require_once __DIR__ . '/_pay_check.php';
require_once CDP_ROOT . '/views/sl/data/pay_verify.php';
$slPhone['nav'] = 'staff';
$slPhone['scripts'][] = 'dataJs/sl/phone/charts.js';
$money = !empty($d['money']);
$num = $d['num'] ?? [];
$range = (string) ($_GET['range'] ?? '30d');
$go = fn(string $v, array $p = []) => sl_phoneMayOpen($u = sl_route($v, $p)) ? $u : '';
$canPay = $user->cdp_hasPermission('add_payment_gateway');
$record = $go('RecordPayment');
$all = sl_navAgencyWhere('a') === '';
$one = fn(string $k) => $d['kpi'][$k];
$tone = fn(string $s) => strpos($s, '+') === 0 ? 'up' : (strpos($s, '−') === 0 ? 'dn' : '');
$more = array_filter([
    $go('Transactions') !== '' ? ['icon' => 'activity', 'label' => 'Transactions', 'href' => $go('Transactions')] : null,
    $go('BillingHub') !== '' ? ['icon' => 'receipt', 'label' => 'Billing', 'href' => $go('BillingHub')] : null,
    $go('Reports') !== '' ? ['icon' => 'chart', 'label' => 'Reports', 'href' => $go('Reports')] : null,
]);
sl_phoneSheet('more', 'More actions', implode('', array_map('sl_phoneSheetRow', $more)));
echo sl_tmCss();
echo sl_tabletTop('Finance', $d['rangeLabel'], sl_tmPeriods(['7d' => 'Week', '30d' => 'Month', '90d' => 'Quarter', '1y' => 'Year'], 'range', $range)
    . ($more ? sl_tabletIcon('more', 'More actions', '', 'data-sheet="more" aria-haspopup="dialog"') : '')
    . ($record !== '' ? '<a class="tbtn pri" href="' . h($record) . '" data-tb-pane><i class="ic i-plus" aria-hidden="true"></i><span>Record payment</span></a>' : ''));

/* waiting on you */
$wait = [];
if ($go('AccountsReceivable') !== '') {
    $ar = sl_arData($user, $core);
    $late = $ar['buckets'][1]['n'] + $ar['buckets'][2]['n'] + $ar['buckets'][3]['n'];
    // the same bills as on Owed: air, sea and loads, without cancelled parcels
    $d['counts'][2] = ['l' => 'Open bills', 'v' => sl_num($ar['n'])];
    $d['counts'][3] = ['l' => 'Late bills', 'v' => sl_num($late)];
    if ($late) $wait[] = ['hourglass', sl_num($ar['overdueCustomers']) . ($ar['overdueCustomers'] === 1 ? ' customer is late' : ' customers are late'), sl_num($late) . ($late === 1 ? ' bill' : ' bills') . ' past the date' , $go('AccountsReceivable', ['filter' => 'overdue']), 'red'];
}
if (sl_pvAllowed($user)) {
    $pv = sl_payVerifyData($user, $core);
    if ($n = count(sl_tmCheckItems($pv))) $wait[] = ['check', sl_num($n) . ($n === 1 ? ' payment to check' : ' payments to check'), $pv['rows'] ? ($money ? sl_money($pv['sum']) . ' sent as proof' : 'Proof of payment sent') : 'Paid online, no answer yet', sl_phoneMayOpen(sl_route('Transactions')) ? sl_route('Transactions', ['by' => 'check']) : 'payments_verify.php', ''];
}
$books = $money ? sl_tmBanks($user) : [];
if (!empty($books['unmatched'])) $wait[] = ['link', sl_num($books['unmatched']) . ($books['unmatched'] == 1 ? ' bank line to match' : ' bank lines to match'), (string) ($books['unmatchedBank']['name'] ?? ''), 'accounting_banking.php', ''];
if (!empty($books['overdueBills']['n'])) $wait[] = ['file', sl_num($books['overdueBills']['n']) . ($books['overdueBills']['n'] == 1 ? ' supplier bill is late' : ' supplier bills are late'), sl_phAcc((int) $books['overdueBills']['v']), 'accounting_bills.php', 'red'];

/* billed and received, a square a day */
$grid = null;
if ($money) {
    $days = sl_phoneDayGridDays();
    $day = fn(string $sql) => array_values(sl_phHomeDaily($sql, $days));
    $air = $day('SELECT DATE(a.order_date) d, SUM(a.total_order) n FROM cdb_add_order a WHERE a.is_deleted = 0 AND a.status_courier <> 21 AND a.order_date >= :from ' . sl_navAgencyWhere('a') . ' GROUP BY DATE(a.order_date)');
    $sea = $all ? $day('SELECT DATE(a.order_date) d, SUM(a.total_order) n FROM cdb_customers_packages a WHERE a.order_date >= :from GROUP BY DATE(a.order_date)') : [];
    $loads = $all ? $day('SELECT DATE(a.c_date) d, SUM(a.total_order) n FROM cdb_consolidate a WHERE a.c_date >= :from GROUP BY DATE(a.c_date)') : [];
    $series = [['Billed', 1, array_map(fn($i) => round($air[$i] + ($sea[$i] ?? 0) + ($loads[$i] ?? 0), 2), array_keys($air))]];
    if ($all) $series[] = ['Paid', 3, array_map(fn($v) => round($v, 2), $day("SELECT DATE(x.at) d, SUM(x.usd) n FROM " . sl_finPaymentsSql() . " x WHERE x.at >= :from AND x.status IN ('success','manual','completed','approved','paid') GROUP BY DATE(x.at)"))];
    $grid = ['icon' => 'dollar', 'title' => 'Billed and paid', 'type' => 'grid', 'pre' => sl_tmSign(), 'all' => false, 'series' => $series];
}
$waiting = '';
if ($wait) {
    foreach ($wait as $w) $waiting .= sl_tmRow($w[0], $w[1], $w[2], '<i class="ic ic-sm i-right" aria-hidden="true"></i>', $w[3], $w[4]);
    $waiting = '<section class="pn pad" aria-label="Waiting on you"><div class="ph"><h2>Waiting on you</h2></div><div class="tm-ls">' . $waiting . '</div></section>';
}
?>
<main class="tc"><div class="g">
<?php if ($money): $m = $one('margin'); $r = $one('revenue'); ?>
<section class="pn pad <?= $books ? 's8' : 's9' ?> tm-main" aria-label="Money of the period">
<div class="tm-big"><div><small>Billed</small><b><?= h($r['v']) ?></b><em class="<?= $tone($r['foot']) ?>"><?= h($r['foot']) ?></em></div><div><small>Costs</small><b><?= h($one('cost')['v']) ?></b><em><?= h(trim($one('cost')['sub'], '()')) ?></em></div><div><small>Profit</small><b class="<?= $num['revenue'] >= $num['cost'] ? 'up' : 'dn' ?>"><?= h($m['v']) ?></b><em><?= h(trim($m['sub'], '()') . ' margin') ?></em></div></div>
<?= sl_phoneDayGrid($grid) ?>
<div class="tm-cnt"><?php foreach ($d['counts'] as $c): ?><div><small><?= h($c['l']) ?></small><b><?= h($c['v']) ?></b></div><?php endforeach; ?></div>
</section>
<div class="tm-side <?= $books ? 's4' : 's3' ?>">
<?php if ($books): ?>
<section class="pn pad" aria-label="Cash and banks"><div class="ph"><h2>Cash and banks</h2><a class="lk" href="accounting_banking.php"><?= $books['unmatched'] ? 'Match bank' : 'Books' ?></a></div>
<div class="tm-fig"><?= h(sl_phAcc($books['cash'])) ?></div>
<div class="tm-ls"><?php foreach (array_slice($books['banks'], 0, 5) as $b) echo sl_tmRow($b['momo'] ? 'phone' : ($b['cash'] ? 'dollar' : 'database'), $b['name'], $b['verified'] ? 'Checked ' . sl_date($b['verifiedAt'], 'j M') : ($b['cash'] ? 'Not counted yet' : 'Not checked yet'), '<b>' . h(sl_phAcc($b['closing'])) . '</b>', 'accounting_banking.php', $b['closing'] < 0 ? 'red' : 'plain'); ?></div>
<?php if (!$books['banks']): ?><div class="none"><i class="ic i-database" aria-hidden="true"></i><b>No bank or cash account yet</b><a class="tbtn" href="accounting_banking.php">Open the books</a></div><?php endif; ?>
</section>
<?php endif; ?>
<?= $waiting ?>
</div>
<section class="pn pad s4 p6" aria-label="From income to profit"><div class="ph"><h2>From income to profit</h2><?php if ($go('CostManagement') !== ''): ?><a class="lk" href="<?= h($go('CostManagement')) ?>">Costs</a><?php endif; ?></div>
<?= '<div class="pc">' . sl_phoneSquareRows(array_values(array_filter([['Billed', $num['revenue'], '', 1, $r['v']], ['Air buying price', $num['air'], '', 5, '−' . sl_money($num['air'])], ['Sea buying price', $num['sea'], '', 5, '−' . sl_money($num['sea'])], ['Running costs', $num['running'], '', 5, '−' . sl_money($num['running'])], ['Profit', max(0, $num['revenue'] - $num['cost']), '', 3, $m['v']]], fn($x) => $x[1] > 0 || in_array($x[0], ['Billed', 'Profit'], true)))) . '</div>' ?>
</section>
<section class="pn pad s4 p6" aria-label="Income by service"><div class="ph"><h2>Income by service</h2></div>
<?php $rows = []; foreach (array_values($d['svc']) as $i => $s) if ($num['svc'][$i] > 0) $rows[] = [$s['n'], [1, 2, 4][$i], round($num['svc'][$i]), $i === 0 ? $go('AirShipments') : ($i === 2 ? $go('Consolidations') : $go('SeaPackages'))]; ?>
<?php if ($rows): ?><div class="pc"><?= sl_phoneSquares(['rows' => $rows, 'total' => round($num['revenue']), 'unit' => 'billed', 'pre' => sl_tmSign()]) ?></div><?php else: ?><div class="none"><i class="ic i-chart" aria-hidden="true"></i><b>Nothing billed in this period</b></div><?php endif; ?>
</section>
<?php else: ?>
<div class="note info"><i class="ic i-lock" aria-hidden="true"></i><span>Amounts are hidden for your role (<?= h($d['roleName']) ?>).</span></div>
<section class="pn" aria-label="Bills to follow up"><div class="ph in"><h2>Bills to follow up</h2><nav class="chips" aria-label="Which bills"><?php foreach ($d['invF'] as $x): ?><a class="<?= h($x['cls']) ?>" href="<?= h(sl_url(['inv' => $x['f']])) ?>"><?= h($x['label']) ?></a><?php endforeach; ?></nav></div>
<?php if ($d['invs']): ?><div style="padding:0 8px 10px"><?php foreach ($d['invs'] as $r): ?><div class="lr still"><span class="av" aria-hidden="true"><?= h($r['ini']) ?></span><span class="tx"><b><?= h($r['name']) ?></b><small><?= h($r['inv'] . ' · ' . $r['days'] . ' open') ?></small></span><span class="sl-pill <?= h($r['pc']) ?>"><?= h($r['st']) ?></span><?php if ($user->cdp_hasPermission('view_receivable_accounts')): ?><button type="button" class="tbtn" data-sl-action="ajax/sl/ar_remind_ajax.php" data-p-op="one" data-p-kind="shipment" data-p-id="<?= (int) $r['id'] ?>" data-sl-confirm="Send <?= h($r['name']) ?> a payment reminder?">Remind</button><?php endif; ?></div><?php endforeach; ?></div>
<?php else: ?><div class="none"><i class="ic i-check" aria-hidden="true"></i><b>No bills to follow up</b></div><?php endif; ?></section>
<?php endif; ?>
<?php if (!$money): ?><section class="pn pad s4 p6" aria-label="In this period"><div class="ph"><h2>In this period</h2></div><div class="kv c1"><?php foreach ($d['counts'] as $c): ?><div class="rowx"><small style="flex:1"><?= h($c['l']) ?></small><b style="font-weight:600;margin:0"><?= h($c['v']) ?></b></div><?php endforeach; ?></div></section><?php if ($waiting !== ''): ?><div class="tm-side s4 p6"><?= $waiting ?></div><?php endif; ?><?php endif; ?>
<section class="pn pad s4" aria-label="Last payments"><div class="ph"><h2><?= $money ? 'Last payments' : 'Who paid last' ?></h2><?php if ($go('Transactions') !== ''): ?><a class="lk" href="<?= h($go('Transactions')) ?>">All</a><?php endif; ?></div>
<?php if ($d['feed']): ?><div class="tm-ls"><?php foreach (array_slice($d['feed'], 0, 4) as $f): ?><div class="lr still"><span class="av" aria-hidden="true"><?= h($f['ini']) ?></span><span class="tx"><b><?= h($f['name']) ?></b><small><?= h($f['how'] . ' · ' . $f['at']) ?></small></span><?php if ($money): ?><span class="rt"><b><?= h($f['amt']) ?></b></span><?php endif; ?></div><?php endforeach; ?></div><?php else: ?><div class="none"><i class="ic i-dollar" aria-hidden="true"></i><b>No payment yet</b></div><?php endif; ?></section>
</div></main>
