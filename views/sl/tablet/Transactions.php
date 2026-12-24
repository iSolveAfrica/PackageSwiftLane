<?php
/**
 * T-Payments: every payment, the chosen one, and the form to record one (transactions.php, finance on).
 * $d = views/sl/data/finance.php sl_transactionsData() (GET range, by, q, page) and sel = source:reference; by=check lists the
 * proofs of payment waiting for a second person (views/sl/data/pay_verify.php) for people who may check them.
 */
require_once __DIR__ . '/_money.php';
require_once __DIR__ . '/_pay_check.php';
require_once CDP_ROOT . '/views/sl/data/pay_verify.php';
$slPhone['nav'] = 'staff';
$slPhone['scripts'][] = 'dataJs/sl/phone/n.js';
$range = (string) ($_GET['range'] ?? '30d');
$pv = sl_pvAllowed($user) ? sl_payVerifyData($user, $core) : null;
$items = $pv ? sl_tmCheckItems($pv) : [];
$check = $pv && ($_GET['by'] ?? '') === 'check';
$now = $check ? 'check' : $d['by'];
$u = sl_finPaymentsSql();
[$from] = sl_finRange($range);
$sum = 'COUNT(*) AS n_all';
foreach (sl_finBySql() as $k => $w) $sum .= ", COALESCE(SUM($w),0) AS n_$k";
$n = sl_row("SELECT $sum FROM $u x WHERE x.at >= :f", [':f' => $from]);
$pick = fn(array $o) => array_filter($o, fn($x, $k) => $x[1] > 0 || $k === $now, ARRAY_FILTER_USE_BOTH);
$tiles = sl_tabletFilters([
    ['activity', 'All payments', ['' => ['All payments', $n->n_all, 'Payments', ['calendar', $d['rangeLabel']]]]],
    ['check', 'Payments to check', $pv ? ['check' => ['To check', count($items), 'To check', $pv['done']['n'] ? ['check', sl_num($pv['done']['n']) . ' checked today', 'up'] : null]] : []],
    ['phone', 'Mobile money, card and online', $pick(['momo' => ['MoMo', $n->n_momo, 'MoMo'], 'online' => ['Card and online', $n->n_online, 'Card and online']])],
    ['dollar', 'Cash and bank', $pick(['cash' => ['Cash', $n->n_cash, 'Cash'], 'bank' => ['Bank', $n->n_bank, 'Bank']])],
], 'by', $now);
$record = sl_phoneMayOpen(sl_route('RecordPayment')) ? sl_route('RecordPayment') : '';
$all = $user->cdp_hasPermission(['view_global_payments', 'view_payment_shipment_list', 'view_payment_list']);
$more = array_values(array_filter([
    ['icon' => 'chart', 'label' => 'Totals', 'sub' => $d['rangeLabel'], 'attrs' => 'data-sheet="totals" aria-haspopup="dialog"'],
    ['icon' => 'download', 'label' => 'Download this list', 'href' => sl_url(['export' => 'csv', 'sel' => null, 'by' => $d['by'] ?: null]), 'attrs' => 'download'],
    $all ? ['icon' => 'card', 'label' => 'Payment gateways', 'href' => sl_route('Payments')] : null,
]));
sl_phoneSheet('more', 'More actions', implode('', array_map('sl_phoneSheetRow', $more)));
sl_phoneSheet('totals', 'Totals', '<div class="v2-shb"><div class="kv c1">' . implode('', array_map(fn($x) => '<div class="rowx"><small style="flex:1">' . h($x[0]) . '</small><b style="margin:0;font-weight:600">' . h($x[1]) . '</b></div>', [
    ['Today', $d['chartValues'] ? end($d['chartValues']) : sl_money(0)], ['Money in, ' . strtolower($d['rangeLabel']), $d['in']['v']], ['Refunds and reversals', $d['refunds']['v']], ['Not settled by the gateways', $d['unsettled']['v']], ['A usual day', $d['avg']]])) . '</div></div>');
$icon = fn(string $m) => preg_match('/momo|mobile|hubtel/i', $m) ? 'phone' : (stripos($m, 'cash') !== false ? 'dollar' : (preg_match('/card|paystack|stripe|paypal/i', $m) ? 'card' : (preg_match('/bank|wire|transfer|cheque/i', $m) ? 'database' : 'receipt')));
$sub = array_filter([$d['in']['v'] . ' in, ' . strtolower($d['rangeLabel']), $pv && $pv['rows'] ? sl_money($pv['sum']) . ' to check' : '']);
echo sl_tmCss() . sl_tabletTop('Payments', implode(' · ', $sub), sl_tmPeriods(['today' => 'Today', '7d' => 'Week', '30d' => 'Month', '90d' => 'Quarter'], 'range', $range) . sl_tabletIcon('more', 'More actions', '', 'data-sheet="more" aria-haspopup="dialog"')
    . ($record !== '' ? '<a class="tbtn pri tm-recb" href="' . h($record) . '" data-tb-pane><i class="ic i-plus" aria-hidden="true"></i>Record payment</a>' : ''));
if ($check) {
    $sel = isset($items[$_GET['sel'] ?? '']) ? (string) $_GET['sel'] : (string) array_key_first($items);
} else {
    $sel = (string) ($_GET['sel'] ?? '');
    if ($sel === '' && $d['rows']) $sel = $d['rows'][0]['src'] . ':' . $d['rows'][0]['ref'];
}
?>
<main class="tc fit"><?= $tiles ?><div class="<?= $record !== '' ? 'sp3 tm-pay' : 'sp2' ?>">
<section class="pn tl" aria-label="Payments">
<div class="top"><form method="get" action="<?= h(sl_route('Transactions')) ?>" role="search" data-tb-swap><span data-tb-part="lform" hidden><?php foreach (['range' => $range !== '30d' ? $range : '', 'by' => $d['by']] as $k => $v) if ($v !== '') echo '<input type="hidden" name="' . $k . '" value="' . h($v) . '">'; ?></span><label class="srch"><i class="ic i-search" aria-hidden="true"></i><input type="search" name="q" value="<?= h($d['q']) ?>" aria-label="Name, receipt or reference" placeholder="Name, receipt or reference" autocomplete="off" enterkeyhint="search"></label></form><div class="tm-pt" data-tb-part="lhead"><?php if ($check): ?><span class="tm-nos" hidden></span><?php endif; ?><div class="rowx" style="min-height:44px;padding:0 4px"><span class="tm-m"><?= sl_num($check ? count($items) : $d['count']) ?> shown</span><?php if ($now !== '' || $d['q'] !== ''): ?><a class="push lk-all" href="<?= h(sl_url(['by' => null, 'q' => null, 'sel' => null, 'page' => null])) ?>">Show all</a><?php endif; ?></div></div></div>
<div class="rows" data-tb-part="list">
<?php if ($check): ?><?= sl_tmCheckRows($items, $sel) ?><?php if (!$items): ?><div class="none"><i class="ic i-check" aria-hidden="true"></i><b>Every payment is checked</b></div><?php endif; ?>
<?php else: foreach ($d['rows'] as $r): $key = $r['src'] . ':' . $r['ref']; $on = $key === $sel; ?>
<a class="lr<?= $on ? ' on' : '' ?>"<?= $on ? ' aria-current="true"' : '' ?> href="<?= h(sl_url(['sel' => $key])) ?>" data-tb-swap><span class="gi plain"><i class="ic i-<?= $r['neg'] ? 'reply' : $icon($r['method']) ?>" aria-hidden="true"></i></span><span class="tx"><b><?= h($r['name']) ?></b><small><?= h($r['method'] . ' · ' . $r['at']) ?></small></span><span class="rt"><b><?= h($r['amt']) ?></b><span class="<?= $r['pill'] === 'ok' ? 'up' : ($r['pill'] === 'bad' ? 'dn' : 'wn') ?>"><?= h($r['word'] ?: $r['st']) ?></span></span></a>
<?php endforeach; if (!$d['rows']): ?><div class="none"><i class="ic i-activity" aria-hidden="true"></i><b><?= $d['q'] !== '' ? 'Nothing matches' : 'No payment ' . h(($rl = strtolower($d['rangeLabel'])) === 'today' ? 'today' : 'in the ' . $rl) ?></b></div><?php endif; endif; ?>
</div>
<?= $check ? '' : sl_tabletPager((int) $d['count'], (int) $d['per'], (int) $d['page']) ?>
</section>
<section class="pn tm-pn" aria-label="Payment" data-tb-part="detail">
<?php if ($check): ?><?= sl_tmCheckDetail($pv, $items[$sel] ?? null) ?>
<?php else:
    [$src, $ref] = array_pad(explode(':', $sel, 2), 2, '');
    $p = $ref !== '' ? sl_row("SELECT x.*, u.fname, u.lname, u.locker FROM $u x LEFT JOIN cdb_users u ON u.id = x.sender_id WHERE x.src = :s AND x.ref = :r LIMIT 1", [':s' => $src, ':r' => $ref]) : null;
    if (!$p): ?><div class="none" style="flex:1"><i class="ic i-card" aria-hidden="true"></i><b><?= $sel !== '' ? 'Payment not found' : 'No payment chosen' ?></b></div>
<?php else:
    $name = trim(($p->fname ?? '') . ' ' . ($p->lname ?? '')) ?: 'Customer';
    [$st, , $bk] = sl_finStatus($p->src, $p->status, (float) $p->refunded);
    $what = is_array($j = json_decode((string) $p->pkgs, true)) ? 'Consolidation #' . (int) $p->entity_id : (string) $p->pkgs;
    $kind = ['shipment' => ['ShipmentDetail', 'cdb_add_order', 'order_id', 'order_prefix', 'order_no'], 'package' => ['PackageDetail', 'cdb_customers_packages', 'order_id', 'order_prefix', 'order_no'], 'consolidation' => ['ConsolidationDetail', 'cdb_consolidate', 'consolidate_id', 'c_prefix', 'c_no']][$p->entity];
    $eid = (int) $p->entity_id ?: ($what !== '' && strpos($what, ',') === false ? (int) sl_scalar("SELECT {$kind[2]} FROM {$kind[1]} WHERE CONCAT({$kind[3]}, {$kind[4]}) = :t LIMIT 1", [':t' => $what], 0) : 0);
    $open = $eid && sl_phoneMayOpen($x = sl_route($kind[0], ['id' => $eid])) ? $x : '';
    $who = $p->sender_id && sl_phoneMayOpen($x = sl_route('CustomerProfile', ['id' => (int) $p->sender_id])) ? $x : '';
    $raw = $p->currency !== strtoupper((string) ($core->currency ?? 'USD')) ? ($p->currency === 'GHS' ? 'GH₵' : $p->currency . ' ') . number_format((float) $p->amount_raw, 2) : '';
    $other = $p->sender_id ? sl_rows("SELECT x.ref, x.src, x.at, x.usd, x.gateway, x.method, x.status, x.refunded FROM $u x WHERE x.sender_id = :c AND NOT (x.src = :s AND x.ref = :r) ORDER BY x.at DESC LIMIT 5", [':c' => (int) $p->sender_id, ':s' => $src, ':r' => $ref]) : [];
    $kv = array_filter(['Paid with' => ucfirst((string) $p->gateway) . ($p->method && strcasecmp((string) $p->method, (string) $p->gateway) ? ' · ' . $p->method : ''), 'When' => sl_date($p->at, 'j M Y, H:i'), 'Receipt' => $p->ref, 'Gateway reference' => $p->gw_ref !== $p->ref ? (string) $p->gw_ref : '', 'Paid in' => $raw, 'Gateway fee' => (float) $p->fee_usd > 0 ? sl_money($p->fee_usd) : '', 'Refunded' => (float) $p->refunded > 0 ? 'GH₵' . number_format((float) $p->refunded, 2) : '']);
?>
<div class="ph in"><button type="button" class="mx-ib tb-up" data-tb-list aria-label="Back to the list"><i class="ic i-left" aria-hidden="true"></i></button><span class="av" aria-hidden="true"><?= h(sl_initials($name)) ?></span><div class="tx"><b style="font-size:17px"><?= h($name) ?></b><?php if ($p->locker): ?><small>Locker <?= h($p->locker) ?></small><?php endif; ?></div><span class="sl-pill <?= $bk === 'paid' ? 'delivered' : ($bk === 'pending' ? 'pending' : 'overdue') ?>"><?= h($st) ?></span></div>
<div class="tm-d">
<div><div class="tm-fig"><?= h(sl_moneyExact(abs((float) $p->usd))) ?></div><?php if ($what !== ''): ?><small class="tm-m">For <span class="mono"><?= h($what) ?></span></small><?php endif; ?></div>
<div class="kv"><?php foreach ($kv as $l => $v): ?><div><small><?= h($l) ?></small><b<?= in_array($l, ['Receipt', 'Gateway reference'], true) ? ' class="mono"' : '' ?> style="overflow-wrap:anywhere"><?= h($v) ?></b></div><?php endforeach; ?></div>
<?php if ($open !== '' || $who !== ''): ?><div class="rowx wrapx"><?php if ($open !== ''): ?><a class="tbtn" href="<?= h($open) ?>" data-tb-pane><i class="ic i-box" aria-hidden="true"></i><?= h(['shipment' => 'Shipment', 'package' => 'Package', 'consolidation' => 'Load'][$p->entity]) ?></a><?php endif; ?><?php if ($who !== ''): ?><a class="tbtn" href="<?= h($who) ?>" data-tb-pane><i class="ic i-user" aria-hidden="true"></i>Customer</a><?php endif; ?></div><?php endif; ?>
<?php if ($other): ?><div><div class="ph"><h2>Paid before</h2></div><div class="tm-ls"><?php foreach ($other as $o) echo sl_tmRow($icon($o->gateway . ' ' . $o->method), ucfirst((string) $o->gateway), sl_date($o->at, 'j M Y'), '<b>' . h(sl_money($o->usd)) . '</b>', sl_url(['sel' => $o->src . ':' . $o->ref]), 'plain', 'data-tb-swap'); ?></div></div><?php endif; ?>
</div>
<?php endif; endif; ?>
</section>
<?php if ($record !== ''): ?><section class="pn clip tm-rec" aria-label="Record a payment"><?= sl_tabletFrame('record', $record, 'Record a payment') ?></section><?php endif; ?>
</div></main>
