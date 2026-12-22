<?php
/**
 * M-Billing: Billing & finance hub on a phone (financial_sheet.php). Same $d as the web page
 * (views/sl/data/finance.php sl_billingHubData). The finance switch saves through ajax/sl/finance_switch_ajax.php
 * like the web switch; while finance is off only the switch shows (as on the web page).
 */
require_once CDP_ROOT . '/views/sl/data/phone_people.php';
require_once __DIR__ . '/_g.php';
$slPhone['nav'] = 'staff';
$k = $d['kpis'] ?? [];
$sp = !empty($d['on']) ? sl_ppDays('(SELECT q.at AS day_at, q.usd FROM ' . sl_finPaymentsSql() . " q WHERE q.status IN ('success','manual','completed','approved','paid')) x WHERE 1 = 1", 'x.day_at', 'COALESCE(SUM(x.usd),0)') : [];
$billed = !empty($d['on']) ? sl_ppDays('cdb_add_order o WHERE o.is_deleted = 0', 'o.order_date', 'COALESCE(SUM(o.total_order),0)') : [];
$tiles = [[$billed, ''], [$sp, 'up'], [[], ''], [[], 'warn']];
$links = [
    ['Transactions', 'activity', sl_route('Transactions'), 'view_transactions'],
    ['Receivable', 'receipt', sl_route('AccountsReceivable'), 'view_receivable_accounts'],
    ['Send prices', 'send', sl_route('SendPrices'), ['send_prices', 'push_notifications']],
    ['Record pay', 'plus', sl_route('RecordPayment'), null],
    ['Overview', 'chart', sl_route('FinancialOverview'), 'view_financial_overview'],
    ['Rates', 'tag', sl_route('Tariffs'), null],
    ['Costs', 'dollar', sl_route('CostSettings'), null],
    ['Gateways', 'card', 'payment_mode_list.php', null],
];
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-ph-people.css')) ?>">
<?= sl_gTop('Billing & finance', '', 'menu.php', $d['on'] ? [['icon' => 'receipt', 'label' => 'Financial sheet', 'sub' => 'Price, bill and clear parcels', 'href' => 'financial_sheet_consolidation.php'], ['icon' => 'card', 'label' => 'All payments', 'href' => sl_route('Payments')]] : []) ?>
<main class="mx-body">
<?php if (!$d['on'] && !$d['canSwitch']): ?>
<section class="v2-wall"><span><i class="ic i-lock" aria-hidden="true"></i></span><b>Money tools are switched off</b><p>Finance is turned off for this workspace. Parcels and hand-outs keep working.</p><a class="mx-btn" href="<?= h(sl_route('Main')) ?>">Back to home</a></section>
<?php endif; ?>
<section class="mx-card mx-tgs pp-wrap">
<?php if ($d['canSwitch']): ?>
  <?= sl_mxToggle('Finance module', $d['mNote'], (bool) $d['on'], 'ajax/sl/finance_switch_ajax.php', 'finance_enabled', [], empty($d['canSwitch'])) ?>
<?php else: ?>
  <div class="mx-tg"><span class="mx-rm"><b>Finance module</b><small><?= h($d['mNote']) ?></small></span><span class="sl-pill <?= $d['on'] ? 'delivered' : 'plain' ?>"><?= $d['on'] ? 'On' : 'Off' ?></span></div>
<?php endif; ?>
</section>
<?php if ($d['on']): ?>
<?php if (sl_finRate() > 0): ?><div class="mx-fx"><i class="ic ic-sm i-globe" aria-hidden="true"></i><span>USD <b><?= number_format(sl_finRate(), 2) ?></b></span><small>GH₵ · rate in use</small></div><?php endif; ?>
<section class="mx-k c2">
<?php foreach (array_slice($k, 0, 4) as $i => $t) echo sl_gKpi(preg_replace('/^i-/', '', $t['icon']), $t['l'], $t['v'], ['note' => $t['s'], 'tone' => $tiles[$i][1], 'spark' => $tiles[$i][0]]); ?>
</section>
<section class="mx-act c4">
<?php foreach ($links as [$label, $icon, $href, $perm]): if ($perm !== null && !$user->cdp_hasPermission($perm)) continue; ?>
  <a href="<?= h($href) ?>"><span><i class="ic i-<?= h($icon) ?>" aria-hidden="true"></i></span><small><?= h($label) ?></small></a>
<?php endforeach; ?>
</section>
<?php if ($d['accts']): ?>
<div class="mx-sec"><h2>Customer accounts</h2><a href="<?= h(sl_route('Customers', ['filter' => 'due'])) ?>">Balances</a></div>
<section class="mx-card mx-list">
<?php foreach ($d['accts'] as $a): ?>
  <a class="mx-row" href="<?= h($a['btn'] === 'Statement' ? sl_route('CustomerProfile', ['id' => $a['id']]) : sl_route('RecordPayment', ['customer' => $a['id']])) ?>"><span class="mx-ava"><?= h(sl_initials($a['n'])) ?></span><span class="mx-rm"><b><?= h($a['n']) ?></b><small><?= h($a['type']) ?> · <?= h($a['lim']) ?></small></span><span class="mx-rr"><b><?= h($a['bal']) ?></b><small><?= h($a['note']) ?></small></span></a>
<?php endforeach; ?>
</section>
<?php endif; ?>
<?php endif; ?>
</main>
