<?php
/**
 * T-BillingHub: billing at a glance (financial_sheet.php). $d = views/sl/data/finance.php sl_billingHubData().
 * While finance is off only the switch is shown, as on the phone; it saves through ajax/sl/finance_switch_ajax.php.
 */
require_once __DIR__ . '/_money.php';
require_once CDP_ROOT . '/helpers/sl_mx.php';
require_once CDP_ROOT . '/views/sl/data/phone_people.php';
$slPhone['nav'] = 'staff';
$on = !empty($d['on']);
$may = fn(string $u, $perm = null) => ($perm === null || $user->cdp_hasPermission($perm)) && sl_phoneMayOpen($u);
$switch = $d['canSwitch'] ? sl_mxToggle('Finance module', $d['mNote'], $on, 'ajax/sl/finance_switch_ajax.php', 'finance_enabled') : '<div class="kv"><div><small>Finance module</small><b>' . ($on ? 'On' : 'Off') . '</b></div></div><p class="tm-m">' . h($d['mNote']) . '</p>';
echo sl_tmCss();
if (!$on) {
    echo sl_tabletTop('Billing') . '<main class="tc"><section class="pn pad tm-off"><div class="none"><i class="ic i-lock" aria-hidden="true"></i><b>Money tools are switched off</b><small>Parcels and hand-outs keep working</small></div>' . $switch . '</section></main>';
    return;
}
$k = $d['kpis'];
$billed = sl_ppDays('cdb_add_order o WHERE o.is_deleted = 0', 'o.order_date', 'COALESCE(SUM(o.total_order),0)');
$paid = sl_ppDays('(SELECT q.at AS day_at, q.usd FROM ' . sl_finPaymentsSql() . " q WHERE q.status IN ('success','manual','completed','approved','paid')) x WHERE 1 = 1", 'x.day_at', 'COALESCE(SUM(x.usd),0)');
$ar = sl_route('AccountsReceivable');
$arOk = $may($ar, 'view_receivable_accounts');
sl_phoneSheet('module', 'Finance module', '<div class="v2-shb">' . $switch . '</div>');
$build = $may(sl_route('InvoiceBuilder')) && $user->cdp_hasPermission(['view_financial_overview', 'manage_finance_switch']) ? 'invoice_builder.php?view=build' : '';
$tools = array_filter([
    ['receipt', 'Price and bill a load', 'Prices, payments and clearing', 'financial_sheet_consolidation.php', null],
    ['send', 'Send prices', 'To customers by message', sl_route('SendPrices'), ['send_prices', 'push_notifications']],
    ['activity', 'Payments', 'Received, refunds and proofs', sl_route('Transactions'), 'view_transactions'],
    ['tag', 'Rates', 'What you charge', sl_route('Tariffs'), null],
    ['gauge', 'Running costs', 'What it costs you', sl_route('CostSettings'), null],
    ['card', 'Ways to pay', 'MoMo, card and cash', 'payment_mode_list.php', null],
], fn($t) => $may($t[3], $t[4]));
$record = $may(sl_route('RecordPayment')) ? sl_route('RecordPayment') : '';
$more = array_filter([
    $record !== '' ? ['icon' => 'plus', 'label' => 'Record payment', 'href' => $record, 'attrs' => 'data-tb-pane'] : null,
    $may(sl_route('FinancialOverview'), 'view_financial_overview') ? ['icon' => 'chart', 'label' => 'Finance', 'href' => sl_route('FinancialOverview')] : null,
    $may(sl_route('Payments')) ? ['icon' => 'card', 'label' => 'All payments', 'href' => sl_route('Payments')] : null,
    ['icon' => 'sliders', 'label' => 'Finance module', 'sub' => 'On', 'attrs' => 'data-sheet="module" aria-haspopup="dialog"'],
]);
sl_phoneSheet('more', 'More actions', implode('', array_map('sl_phoneSheetRow', $more)));
$rate = sl_finRate();
echo sl_tabletTop('Billing', $rate > 0 ? '$1 is GH₵' . number_format($rate, 2) . ' today' : '', ($build !== '' ? '<a class="tbtn" href="invoice_builder.php?view=built"><i class="ic i-file" aria-hidden="true"></i>Invoices</a>' : '') . sl_tabletIcon('more', 'More actions', '', 'data-sheet="more" aria-haspopup="dialog"') . ($build !== '' ? '<a class="tbtn pri" href="' . $build . '"><i class="ic i-plus" aria-hidden="true"></i>New invoice</a>' : ''));
?>
<main class="tc">
<?= sl_tabletTiles([
    ['receipt', $k[0]['l'], $k[0]['v'], 'note' => $k[0]['s'], 'spark' => $billed],
    ['dollar', $k[1]['l'], $k[1]['v'], 'note' => $k[1]['s'], 'tone' => 'up', 'spark' => $paid],
    ['clock', $k[2]['l'], $k[2]['v'], 'note' => $k[2]['s'], 'href' => $arOk ? $ar : ''],
    ['alert', $k[3]['l'], $k[3]['v'], 'note' => $k[3]['s'], 'tone' => 'dn', 'href' => $arOk ? sl_route('AccountsReceivable', ['filter' => 'overdue']) : ''],
]) ?>
<div class="g">
<section class="pn pad s8" aria-label="Who owes most"><div class="ph"><h2>Who owes most</h2><?php if ($arOk): ?><a class="lk" href="<?= h($ar) ?>">All</a><?php endif; ?></div>
<?php if ($d['accts']): ?><div class="tm-ls"><?php foreach ($d['accts'] as $a):
    $u = $a['btn'] === 'Statement' ? sl_route('CustomerProfile', ['id' => $a['id']]) : sl_route('RecordPayment', ['customer' => $a['id']]); $late = strpos($a['note'], 'overdue') !== false; $may1 = sl_phoneMayOpen($u); ?>
<<?= $may1 ? 'a href="' . h($u) . '" data-tb-pane' : 'div' ?> class="lr<?= $may1 ? '' : ' still' ?>"><span class="av" aria-hidden="true"><?= h(sl_initials($a['n'])) ?></span><span class="tx"><b><?= h($a['n']) ?></b><small><?= h($a['type'] . ', ' . $a['lim']) ?></small></span><span class="rt"><b><?= h($a['bal']) ?></b><span class="<?= $late ? 'dn' : '' ?>"><?= h($late ? str_replace('overdue', 'late', $a['note']) : 'In time') ?></span></span></<?= $may1 ? 'a' : 'div' ?>><?php endforeach; ?></div>
<?php else: ?><div class="none"><i class="ic i-check" aria-hidden="true"></i><b>Nobody owes anything</b></div><?php endif; ?></section>
<div class="s4 tm-side">
<section class="pn pad" aria-label="Received today"><div class="ph"><h2>Received today</h2></div><div class="tm-ls"><?php foreach ([['dollar', 'Cash and manual', $d['rec'][0]['v']], ['card', 'Online', $d['rec'][1]['v']], ['clock', 'Waiting for confirmation', $d['rec'][2]['v']]] as [$i, $t, $v]) echo sl_tmRow($i, $t, '', '<b>' . h($v) . '</b>', '', 'plain'); ?></div></section>
<?php if ((int) str_replace([',', '.'], '', $k[4]['v']) > 0): ?><section class="pn pad" aria-label="Waiting for a price"><div class="ph"><h2>Waiting for a price</h2><b class="tm-fig" style="font-size:24px"><?= h($k[4]['v']) ?></b></div><small class="tm-m">Packages without a price yet</small><?php if ($may('financial_sheet_consolidation.php')): ?><a class="tbtn wide" href="financial_sheet_consolidation.php"><i class="ic i-receipt" aria-hidden="true"></i>Set prices</a><?php endif; ?></section><?php endif; ?>
</div>
<section class="s12 tm-tools" aria-label="Billing tools"><?php foreach ($tools as [$i, $t, $s, $u]): ?><a class="pn tm-tool" href="<?= h($u) ?>"><span class="gi"><i class="ic i-<?= $i ?>" aria-hidden="true"></i></span><span class="tx"><b><?= h($t) ?></b><small><?= h($s) ?></small></span></a><?php endforeach; ?></section>
</div></main>
