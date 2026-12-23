<?php
/** T-Gateways: what each way of paying brought in and the payments themselves (payments.php). $d = views/sl/data/finance.php sl_paymentsData(); GET range, q, filter, page. */
require_once __DIR__ . '/_money.php';
require_once CDP_ROOT . '/helpers/sl_mx.php';
require_once CDP_ROOT . '/views/sl/phone/_desk.php';
$slPhone['nav'] = sl_userIs('client') ? 'customer' : 'staff';
$k = array_column($d['kpi'], null, 'label');
$gw = '';
if ($user->cdp_hasPermission('manage_api_settings')) {
    require_once CDP_ROOT . '/views/sl/data/api_connections.php';
    foreach (sl_apiProviders() as $pk => $pv) if ($pv['cat'] === 'Payments' && $pv['on']) $gw .= sl_mxToggle($pv['name'], $pv['use'], sl_apiRead($pk, $pv['on']) === '1', 'ajax/sl/api_connections_ajax.php', $pk, ['op' => 'toggle', 'provider' => $pk]);
}
if ($gw !== '') sl_phoneSheet('gw', 'Switch on or off', '<div class="v2-shb">' . $gw . '</div>');
$own = sl_userIs('client'); // the totals are the company's: a customer sees only their own payments
$money = !$own && cdp_canViewMoney($user, 'finance');
$per = [];
$now = '';
$words = ['7d' => 'Week', '30d' => 'Month', '90d' => 'Quarter'];
foreach ($d['ranges'] as $r) { $per[$r['f']] = $words[$r['f']] ?? $r['label']; if ($r['cls'] === 'on') $now = $r['f']; }
echo sl_tmCss() . sl_tabletTop($own ? 'Your payments' : 'Ways to pay', $d['rangeLabel'], sl_tmPeriods($per, 'range', $now) . ($gw !== '' ? sl_tabletIcon('sliders', 'Switch ways to pay on or off', '', 'data-sheet="gw" aria-haspopup="dialog"') : '') . ($d['canRecord'] && !$own ? '<a class="tbtn red" data-tb-pane href="' . h(sl_route('RecordPayment')) . '"><i class="ic i-plus" aria-hidden="true"></i>Record payment</a>' : ''));
$tiles = [];
foreach (['Collected' => 'dollar', 'Gateway fees' => 'receipt', 'Net to bank' => 'card', 'Failed' => 'alert'] as $l => $i) if ($money && isset($k[$l])) $tiles[] = [$i, $l === 'Net to bank' ? 'After fees' : $l, $k[$l]['value']];
$setup = sl_deskPage('apis');
?>
<main class="tc fit"><?= sl_tabletTiles($tiles) ?><div class="<?= $money ? 'sp2 tm-gws' : 'tm-one' ?>">
<section class="pn tl" aria-label="Payments"><div class="top"><form method="get" action="<?= h(sl_self()) ?>" role="search" data-tb-swap><span data-tb-part="lform" hidden><input type="hidden" name="range" value="<?= h($now) ?>"><input type="hidden" name="filter" value="<?= h($d['filter']) ?>"></span><label class="srch"><i class="ic i-search" aria-hidden="true"></i><input type="search" name="q" value="<?= h($d['q']) ?>" aria-label="<?= $own ? 'Reference or package' : 'Reference, customer or package' ?>" placeholder="<?= $own ? 'Reference or package' : 'Reference, customer or package' ?>" autocomplete="off" enterkeyhint="search"></label></form></div>
<div class="rows" data-tb-part="list"><?php foreach ($d['rows'] as $r): $u = $own ? '' : ($r['sender'] ? sl_route('CustomerProfile', ['id' => $r['sender']]) : $r['pkgHref']); $u = $u !== '' && sl_phoneMayOpen($u) ? $u : ''; ?><<?= $u !== '' ? 'a class="lr" data-tb-pane href="' . h($u) . '"' : 'div class="lr still"' ?>><span class="av" aria-hidden="true"><?= h($r['ini']) ?></span><span class="tx"><b><?= h($r['name']) ?></b><small><?= h(implode(', ', array_filter([$r['pkg'], $r['method'], $r['at']], fn($x) => !in_array((string) $x, ['', '—'], true)))) ?></small></span><span class="rt"><?php if ($money || $own): ?><b><?= h($r['amt']) ?></b><?php endif; ?><span class="sl-pill <?= h($r['cls']) ?>"><?= h($r['st']) ?></span></span></<?= $u !== '' ? 'a' : 'div' ?>><?php endforeach; ?><?php if (!$d['rows']): ?><div class="none"><i class="ic i-receipt" aria-hidden="true"></i><b><?= $d['q'] !== '' ? 'Nothing matches' : 'No payment in this period' ?></b></div><?php endif; ?></div><div class="tm-pt" data-tb-part="lpage"><?= sl_tabletPager((int) $d['count'], (int) $d['per'], (int) $d['page'], 'page') ?></div></section>
<?php if ($money): ?><section class="pn tm-pn" aria-label="By way of paying" data-tb-part="side"><div class="ph in"><h2>What each brought in</h2><?php if ($setup !== ''): ?><a class="lk" href="<?= h($setup) ?>">Set up</a><?php endif; ?></div><div class="tm-d"><?php if ($d['gateways']): ?><div class="tm-ls"><?php foreach ($d['gateways'] as $g) echo sl_tmRow('card', $g['name'], preg_replace('/^1 payments/', '1 payment', str_replace(' · ', ', ', $g['sub'])) . ($g['fees'] === 'Fees —' ? '' : ', ' . lcfirst($g['fees'])), '<b>' . h($g['amt']) . '</b>', '', 'plain'); ?></div><?php else: ?><div class="none"><i class="ic i-card" aria-hidden="true"></i><b>Nothing received yet</b></div><?php endif; ?><?php if ($d['settlements']): ?><div><div class="ph"><h2>Paid into the bank</h2></div><div class="tm-ls"><?php foreach (array_slice($d['settlements'], 0, 5) as $x) echo sl_tmRow('card', $x['date'], '', '<b>' . h($x['net']) . '</b>', '', 'plain'); ?></div></div><?php endif; ?></div></section><?php endif; ?>
</div></main>
