<?php
/**
 * M-Trans: transactions on a phone (transactions.php, finance on). Same $d as the web page
 * (views/sl/data/finance.php sl_transactionsData): range, q, page.
 */
require_once CDP_ROOT . '/views/sl/data/phone_people.php';
require_once __DIR__ . '/_g.php';
$slPhone['nav'] = 'staff';
$range = (string) ($_GET['range'] ?? '30d');
$pick = '';
foreach ($d['ranges'] as $r) $pick .= '<a class="mx-row" href="' . h(sl_url(['range' => $r['f'], 'page' => null])) . '"' . ($r['cls'] === 'on' ? ' aria-current="true"' : '') . '><span class="mx-li"><i class="ic i-calendar" aria-hidden="true"></i></span><span class="mx-rm"><b>' . h(['today' => 'Today', '7d' => 'Last 7 days', '30d' => 'Last 30 days', '90d' => 'Last 90 days'][$r['f']] ?? $r['label']) . '</b></span>' . ($r['cls'] === 'on' ? '<i class="ic ic-sm i-check" aria-hidden="true"></i>' : '') . '</a>';
sl_phoneSheet('period', 'Period', $pick);
$today = $d['chartValues'] ? end($d['chartValues']) : sl_money(0);
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-ph-people.css')) ?>">
<?= sl_gTop('Transactions', $d['rangeLabel'] ?? '', sl_route('BillingHub'), [['icon' => 'calendar', 'label' => 'Change the period', 'sub' => $d['rangeLabel'] ?? '', 'attrs' => 'data-sheet="period" aria-haspopup="dialog"'], ['icon' => 'download', 'label' => 'Export transactions', 'sub' => 'CSV file of this list', 'href' => sl_url(['export' => 'csv']), 'attrs' => 'download']]) ?>
<main class="mx-body">
<form class="mx-srch" method="get" role="search">
  <input type="hidden" name="range" value="<?= h($range) ?>"><?php if ($d['by'] !== ''): ?><input type="hidden" name="by" value="<?= h($d['by']) ?>"><?php endif; ?>
  <label><i class="ic i-search" aria-hidden="true"></i><input type="search" name="q" value="<?= h($d['q']) ?>" aria-label="Receipt, customer or reference" placeholder="Receipt, customer or reference" autocomplete="off" enterkeyhint="search"></label>
</form>
<nav class="mx-seg" aria-label="Payment method">
<?php foreach (['' => 'All', 'momo' => 'MoMo', 'online' => 'Card & online', 'cash' => 'Cash', 'bank' => 'Bank'] as $k => $l): ?>
  <a class="<?= $k === $d['by'] ? 'on' : '' ?>" href="<?= h(sl_url(['by' => $k === '' ? null : $k, 'page' => null])) ?>"<?= $k === $d['by'] ? ' aria-current="true"' : '' ?>><?= h($l) ?></a>
<?php endforeach; ?>
</nav>
<?php if ($d['rows']): ?>
<section class="mx-card mx-list">
<?php foreach ($d['rows'] as $r): ?>
  <div class="mx-row"><?php if ($r['neg']): ?><span class="mx-li"><i class="ic i-reply" aria-hidden="true"></i></span><?php else: ?><span class="mx-ava"><?= h(sl_initials($r['name'])) ?></span><?php endif; ?><span class="mx-rm"><b><?= h($r['neg'] ? 'Refund · ' . $r['name'] : $r['name']) ?></b><small><?= h($r['method']) ?><?= $r['inv'] !== '' ? ' · ' . h($r['inv']) : '' ?></small></span><span class="mx-rr"><b><?= h($r['amt']) ?></b><small><?= h($r['at']) ?></small><?php if ($r['st'] !== 'Settled'): ?><span class="sl-pill <?= $r['pill'] === 'bad' ? 'overdue' : 'pending' ?>"><?= h($r['st']) ?></span><?php endif; ?></span></div>
<?php endforeach; ?>
</section>
<?= sl_ppPager((int) $d['page'], (int) $d['per'], (int) $d['count']) ?>
<?php else: ?>
<?= sl_mxEmpty('activity', 'No transactions', $d['q'] !== '' ? 'Nothing found for “' . $d['q'] . '”.' : 'No payment in ' . strtolower($d['rangeLabel']) . '.') ?>
<?php endif; ?>
<section class="mx-card mx-kv">
  <div><span><i class="ic ic-sm i-calendar" aria-hidden="true"></i>Today</span><b><?= h($today) ?></b></div>
  <div><span><i class="ic ic-sm i-dollar" aria-hidden="true"></i>Money in</span><b><?= h($d['in']['v']) ?></b></div>
  <div><span><i class="ic ic-sm i-reply" aria-hidden="true"></i>Refunds and reversals</span><b><?= h($d['refunds']['v']) ?></b></div>
  <div><span><i class="ic ic-sm i-clock" aria-hidden="true"></i>Unsettled with gateways</span><b><?= h($d['unsettled']['v']) ?></b></div>
  <div><span><i class="ic ic-sm i-chart" aria-hidden="true"></i>Average per day</span><b><?= h($d['avg']) ?></b></div>
</section>
<?php require_once CDP_ROOT . '/views/sl/data/pay_verify.php';
$chk = (bool) sl_pvAllowed($user); $all = $user->cdp_hasPermission(['view_global_payments', 'view_payment_shipment_list', 'view_payment_list']);
if ($chk || $all): ?>
<?= sl_mxSec('Needs checking') ?>
<section class="mx-card mx-list"><?= $chk ? sl_gGo('check', 'Payments to check', 'Proofs of payment waiting for a second person', 'payments_verify.php') : '' ?><?= $all ? sl_gGo('card', 'All payments', 'Every payment with its status', sl_route('Payments')) : '' ?></section>
<?php endif; ?>
</main>
