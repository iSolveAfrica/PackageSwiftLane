<?php
/**
 * T-CHome (index.php, customer): the next step, what there is to pay, counts, places to go, parcels on the map, the address to ship to.
 * $d = sl_clientDashboardData(); what is ready and what needs the customer: views/sl/phone/_chome.php, the same as on the phone.
 */
include __DIR__ . '/_cust.php';
include CDP_ROOT . '/views/sl/phone/_chome.php';
require_once CDP_ROOT . '/views/sl/phone/_charts.php';
require_once CDP_ROOT . '/views/sl/data/phone_charts.php';
require_once CDP_ROOT . '/views/sl/inc/promo.php';
$slPhone['tab'] = 'Home';
$slPhone['scripts'][] = 'dataJs/sl/phone/charts.js';
$promo = sl_promoShow();
if (!empty($d['canBills'])) { // the same bills as the Bills screen: shipped-together bills are in cedis, the others in the money of the site
    require_once CDP_ROOT . '/helpers/customer_bill_records.php';
    $owe = array_filter(sl_customerBillRecords($uid, $GLOBALS['core']), fn($b) => !$b['settled']);
    $d['dueN'] = count($owe);
    $usd = array_sum(array_map(fn($b) => $b['ghs'] ? 0 : $b['balance'], $owe));
    $ghs = array_sum(array_map(fn($b) => $b['ghs'] ? $b['balance'] : 0, $owe));
    $d['dueMoney'] = $usd > 0 || !$ghs ? sl_moneyDue($usd) : 'GH₵' . number_format($ghs, 2);
    $also = $usd > 0 && $ghs > 0 ? 'and GH₵' . number_format($ghs, 2) : '';
}
$due = !empty($d['canBills']) && (int) $d['dueN'] > 0;
$card = $ready ?: ($first ? null : $ship);
$what = sl_cuWhat($card ? [$card['key']] : []);
$inside = $card ? ($what[$card['key']] ?? '') : '';

// Parcels on their way, for the map: the chosen one and the first three. Consolidations are left out: these are their own parcels.
$moving = array_values(array_filter((array) ($d['tracking']['items'] ?? []), fn($i) => $i['kind'] !== 'consolidation'));
$moving = array_values(array_filter($moving, fn($i) => $i['pct'] < 100)) ?: $moving;
usort($moving, fn($a, $b) => [$a['arrived'], -$a['pct']] <=> [$b['arrived'], -$b['pct']]);
$mv = null;
foreach ($moving as $i) if ($i['key'] === (string) ($_GET['mv'] ?? '')) $mv = $i;
$mv = $mv ?: ($moving[0] ?? null);
$three = array_slice($moving, 0, 3);
$mk = fn(array $i) => ($i['kind'] === 'package' ? 'p' : 'a') . (int) $i['id'];
$mw = sl_cuWhat(array_map($mk, $moving));

// Parcels registered for them, a year of days.
$from = date('Y-m-d', strtotime('-' . (sl_phoneDayGridDays() - 1) . ' days'));
$days = ['air' => [], 'sea' => []];
for ($i = sl_phoneDayGridDays() - 1; $i >= 0; $i--) $days['air'][date('Y-m-d', strtotime("-$i days"))] = 0;
$days['sea'] = $days['air'];
foreach (['air' => 'cdb_add_order WHERE is_deleted = 0 AND is_pickup = 0 AND', 'sea' => 'cdb_customers_packages WHERE'] as $k => $t) {
    foreach (sl_rows("SELECT DATE(order_date) AS k, COUNT(*) AS n FROM $t sender_id = :u AND order_date >= :s GROUP BY DATE(order_date)", [':u' => $uid, ':s' => $from]) as $r) if (isset($days[$k][$r->k])) $days[$k][$r->k] = (int) $r->n;
}
$any = array_sum($days['air']) + array_sum($days['sea']) > 0;
$grid = ['title' => 'Your parcels', 'icon' => 'box', 'type' => 'grid', 'big' => 1, 'series' => array_values(array_filter([['Air', 1, array_values($days['air'])], ['Sea', 2, array_values($days['sea'])]], fn($s) => array_sum($s[2]) > 0))];

$quick = array_values(array_filter([
    !empty($d['canShip']) ? ['plane', 'Ship a parcel', 'courier_add_client.php'] : null,
    !empty($d['canPrealert']) ? ['inbox', 'Pre-alert', 'prealert_add.php'] : null,
    ['truck', 'Door delivery', sl_route('DeliveryRequest')], ['key', 'Pickup codes', sl_route('PickupCodes')], ['dollar', 'Get a quote', sl_route('QuoteCalculator')], ['help', 'Get help', 'support.php'],
]));
$waits = array_slice($todo, 0, 4);
$find = '<form method="get" action="' . h(sl_route('LiveTracking')) . '" role="search" class="cu-ls"><label class="srch" style="width:300px"><i class="ic i-search" aria-hidden="true"></i><input type="search" name="q" aria-label="Where is your parcel?" placeholder="Where is your parcel?" autocomplete="off" enterkeyhint="search"></label></form><span class="cu-pt">' . sl_tabletIcon('search', 'Where is your parcel?', sl_route('LiveTracking')) . '</span>';
?>
<header class="tt"><a class="av me" style="width:52px;height:52px" href="<?= h(sl_route('MyAccount')) ?>" aria-label="My account"><?= h($d['ini'] ?? '?') ?></a><div class="ttl"><h1><?= h($greet . ($cuteFirst !== 'there' ? ', ' . $cuteFirst : '')) ?></h1><small><?= date('l j F') ?><?= ($d['locker'] ?? '') !== '' ? ' · Locker ' . h($d['locker']) : '' ?></small></div><?= $find ?><?= sl_tabletIcon('bell', 'Alerts', sl_route('MyNotifications'), '', $unread) ?></header>
<main class="tc cu-home">
<section class="g">
<div class="hero cu-hero<?= $due || $promo ? ' s8' : '' ?>">
<?php if ($card): [$steps, $at] = $where($card); $ic = ['i-check', 'i-check', $ready ? 'i-box' : 'i-plane', 'i-home']; ?>
<div><small><?= h($card['mode']) ?> parcel · <span class="mono"><?= h($card['id']) ?></span></small><h2 style="margin:6px 0 8px"><?= h($ready ? ($readyN === 1 ? 'Your parcel is ready' : 'Your ' . sl_num($readyN) . ' parcels are ready') : ($inside !== '' ? $inside : 'Your newest parcel')) ?></h2><small style="font-size:15.5px;line-height:1.5;display:block"><?= $ready ? ($inside !== '' ? h($inside) . ($readyN > 1 ? ' first. ' : '. ') : '') . 'Bring your ID and the pickup code.' : h($card['st']) . ($card['w'] !== '—' ? ' · ' . h($card['w']) : '') ?><br>Registered <?= h($card['date']) ?></small>
<div class="rowx wrapx" style="margin-top:18px"><?php if ($ready): ?><a class="tbtn gold" href="get_parcel.php?id=<?= (int) $card['oid'] ?>&amp;t=<?= $card['src'] === 'air' ? 'air' : 'sea' ?>">Get my parcel</a><a class="tbtn cu-dk" href="<?= h(sl_route('PickupCodes')) ?>"><i class="ic i-key" aria-hidden="true"></i>Show code</a><?php else: ?><a class="tbtn gold" href="<?= h(sl_route('LiveTracking') . '?q=' . rawurlencode($card['id'])) ?>">Track live</a><a class="tbtn cu-dk" href="<?= h(sl_route('MyParcels') . '?filter=all&q=' . rawurlencode($card['id'])) ?>">See parcel</a><?php endif; ?></div></div>
<?= sl_cuArt($readyN > 1 && $ready ? 'boxes' : $inside) ?>
<div class="cu-pg" style="--n:<?= count($steps) ?>;--at:<?= min($at, count($steps) - 1) ?>" role="img" aria-label="Step <?= $at + 1 ?> of <?= count($steps) ?>: <?= h($steps[$at] ?? '') ?>"><?php foreach ($steps as $i => $s): ?><div class="<?= $i === $at ? 'n' : ($i > $at ? 'w' : '') ?>"><i class="o"><i class="ic ic-sm <?= $i < $at ? 'i-check' : ($i === count($steps) - 1 ? 'i-home' : ($i === $at && !$ready && $card['mode'] === 'Air' ? 'i-plane' : 'i-box')) ?>" aria-hidden="true"></i></i><?= h($s) ?></div><?php endforeach; ?></div>
<?php elseif ($first): ?>
<div><small>Needs you today</small><h2 style="margin:6px 0 8px"><?= h($first['title']) ?></h2><small style="font-size:15.5px;line-height:1.5;display:block"><?= h($first['detail']) ?></small><div class="rowx wrapx" style="margin-top:18px"><a class="tbtn gold" href="<?= h($first['href']) ?>"><?= h($first['label']) ?></a></div></div><?= sl_cuArt('') ?>
<?php else: ?>
<div><small><?= h($d['site'] ?? 'Your parcels') ?></small><h2 style="margin:6px 0 8px"><?= (int) ($d['year'] ?? 0) > 0 ? 'All caught up' : 'Ship your first parcel' ?></h2><small style="font-size:15.5px;line-height:1.5;display:block">Shop online and send it to your address below.</small><div class="rowx wrapx" style="margin-top:18px"><?php if (!empty($d['canPrealert'])): ?><a class="tbtn gold" href="prealert_add.php">Tell us what is coming</a><?php endif; ?></div></div><?= sl_cuArt('') ?>
<?php endif; ?>
</div>
<?php if ($due || $promo): ?><div class="s4"><div class="g" style="height:100%;grid-auto-rows:<?= $due && $promo ? '1fr auto' : '1fr' ?>">
<?php if ($due): ?><article class="pn pad cu-pay<?= $promo ? ' p6' : '' ?>"><div class="rowx"><span class="gi"><i class="ic i-receipt" aria-hidden="true"></i></span><span class="tx"><b><?= sl_num($d['dueN']) ?> bill<?= (int) $d['dueN'] === 1 ? '' : 's' ?> to pay</b></span><?php if (($d['dueDate'] ?? '') !== ''): ?><span class="sl-pill pending">Due <?= h($d['dueDate']) ?></span><?php endif; ?></div><b class="cu-big"><?= h($d['dueMoney']) ?><?php if ($also !== ''): ?><small><?= h($also) ?></small><?php endif; ?></b><a class="tbtn gold wide" href="<?= h(sl_route('MyBills')) ?>">See what to pay</a></article><?php endif; ?>
<?php if ($promo): ?><a class="cu-offer<?= $due ? ' p6' : '' ?>" href="<?= h(sl_route('QuoteCalculator')) ?>"><i class="o"><i class="ic i-tag" aria-hidden="true"></i></i><span style="flex:1;min-width:0"><b><?= h($promo['offer']) ?></b><small><?= h($promo['headline']) ?></small><small>Until <?= h(date('j F', (int) ($promo['endsTs'] / 1000))) ?><?= $promo['code'] !== '' ? ' · code ' . h($promo['code']) : '' ?></small></span><i class="ic ic-sm i-right" aria-hidden="true"></i></a><?php endif; ?>
</div></div><?php endif; ?>
</section>
<section class="cks" aria-label="Your parcels and bills"><a class="ck1" href="<?= h(sl_route('LiveTracking')) ?>"><i class="ci"><i class="ic i-plane" aria-hidden="true"></i></i><b><?= sl_num($d['onWay'] ?? 0) ?></b><span>On the way</span><small><?= sl_num($d['active'] ?? 0) ?> open in all</small></a><a class="ck1" href="<?= h(sl_route('MyParcels')) ?>"><i class="ci"><i class="ic i-warehouse" aria-hidden="true"></i></i><b><?= sl_num($d['atWh'] ?? 0) ?></b><span>At warehouse</span><small>Being packed</small></a><a class="ck1<?= $readyN ? ' gn' : '' ?>" href="<?= h(sl_route('PickupCodes')) ?>"><i class="ci"><i class="ic i-key" aria-hidden="true"></i></i><b><?= sl_num($readyN) ?></b><span>Ready</span><small><?= $readyN ? 'Bring your ID' : 'Nothing yet' ?></small></a><?php if (!empty($d['canBills'])): ?><a class="ck1<?= $due ? ' ow' : '' ?>" href="<?= h(sl_route('MyBills')) ?>"><i class="ci"><i class="ic i-receipt" aria-hidden="true"></i></i><b><?= h($d['dueMoney']) ?></b><span>Balance due</span><small><?= $due ? h($also !== '' ? $also : sl_num($d['dueN']) . ' bill' . ((int) $d['dueN'] === 1 ? '' : 's')) : 'Nothing to pay' ?></small></a><?php else: ?><a class="ck1" href="<?= h(sl_route('MyParcels') . '?filter=all') ?>"><i class="ci"><i class="ic i-box" aria-hidden="true"></i></i><b><?= sl_num($d['year'] ?? 0) ?></b><span>This year</span><small>Parcels</small></a><?php endif; ?></section>
<section class="til cu-qa" style="grid-template-columns:repeat(<?= count($quick) ?>,minmax(0,1fr))"><?php foreach ($quick as $a): ?><a href="<?= h($a[2]) ?>"><span class="gi"><i class="ic i-<?= $a[0] ?>" aria-hidden="true"></i></span><?= h($a[1]) ?></a><?php endforeach; ?></section>
<section class="g">
<?php if ($mv): $mt = $mw[$mk($mv)] ?? $mv['code']; ?>
<article class="pn clip s7" data-tb-part="move"><?= sl_cuMap($mv['mode'], $mv['pct'] / 100, ['wd' => [690, 264, [56, 130, 60, 130]], 'up' => [830, 330, [60, 170, 60, 170]]], $mt . ', ' . $mv['where'], 'cu-mapb') ?><div class="ph in" style="min-height:58px;padding-bottom:0"><h2><?= h($mt) ?></h2><a class="lk" href="<?= h(sl_route('LiveTracking') . '?sel=' . rawurlencode($mv['key'])) ?>">Open map</a></div><div class="cu-mu" style="padding:0 20px"><?= h(sl_eSt($mv['st']) . ' · ' . $mv['where'] . ($mv['eta'] !== 'Not set' ? ' · expected ' . $mv['eta'] : '')) ?></div><div class="cu-3"><?php foreach ($three as $i): $on = $i['key'] === $mv['key']; $t = $mw[$mk($i)] ?? $i['code']; ?><a class="cu-ch<?= $on ? ' on' : '' ?>"<?= $on ? ' aria-current="true"' : '' ?> href="<?= h(sl_url(['mv' => $i['key']])) ?>" data-tb-swap><?= sl_cuArt($t) ?><span class="tx"><b><?= h($t) ?></b><small><?= h(sl_eSt($i['st'])) ?></small></span></a><?php endforeach; ?></div></article>
<?php endif; ?>
<?php if ($addr): ?>
<article class="pn<?= $mv ? ' s5' : ' s7' ?> p6" id="addresses"><div class="ph in"><h2>Your <?= h($addr['label']) ?> address</h2><?php if (count($addrs) > 1): ?><a class="lk" href="client_virtual_mail_box_addresses.php"><?= count($addrs) - 1 ?> more</a><?php endif; ?></div><div style="padding:0 20px 18px;flex:1;display:flex;flex-direction:column;justify-content:space-between"><div><?php foreach ($fields as $l => $v): ?><div class="cu-ad"><span style="flex:1;min-width:0"><small><?= h($l) ?></small><b><?= h($v) ?></b></span><button type="button" class="mx-ib" data-sl-copy="<?= h($v) ?>" aria-label="Copy <?= h(mb_strtolower($l)) ?>"><i class="ic i-copy" aria-hidden="true"></i></button></div><?php endforeach; ?></div><button type="button" class="tbtn pri wide" style="margin-top:12px" data-sl-copy="<?= h($addr['full']) ?>"><i class="ic i-copy" aria-hidden="true"></i>Copy full address</button></div></article>
<?php endif; ?>
<?php if ($waits): ?>
<article class="pn s4 p6"><div class="ph in"><h2>Waiting for you</h2></div><div style="padding:0 8px 10px"><?php foreach ($waits as $a): ?><a class="lr" href="<?= h($a['href']) ?>"><span class="gi"><i class="ic i-<?= h($a['icon']) ?>" aria-hidden="true"></i></span><span class="tx wr"><b><?= h($a['title']) ?></b><small><?= h($a['label']) ?></small></span></a><?php endforeach; ?></div></article>
<?php endif; ?>
<?php if ($any): ?><div class="<?= $waits ? 's8' : '' ?>"><article class="pn pad pc-card" style="height:100%"><?= sl_phoneChartCss() . sl_phoneChartHead($grid) . sl_phoneDayGrid($grid, false, true) ?></article></div><?php endif; ?>
</section>
<?php if (!empty($d['nextActions']['unavailable'])): ?><p class="cu-mu" role="status"><?= h(implode(', ', $d['nextActions']['unavailable'])) ?> could not be checked. Open this page again to retry.</p><?php endif; ?>
<section class="til" style="grid-template-columns:repeat(auto-fit,minmax(170px,1fr))"><a href="<?= h(sl_route('MyParcels') . '?filter=delivered') ?>"><span class="rowx"><span class="gi green"><i class="ic i-check" aria-hidden="true"></i></span><span class="tx"><b><?= sl_num($d['deliveredYear'] ?? 0) ?> delivered</b><small>This year</small></span></span></a><?php if ($rate > 0): ?><a href="<?= h(sl_route('QuoteCalculator')) ?>"><span class="rowx"><span class="gi"><i class="ic i-globe" aria-hidden="true"></i></span><span class="tx"><b>$1 is GH₵<?= h(number_format($rate, 2)) ?></b><small>Used for our prices</small></span></span></a><?php endif; ?><a href="terms.php"><span class="rowx"><span class="gi"><i class="ic i-ban" aria-hidden="true"></i></span><span class="tx"><b>What can I ship?</b><small>Terms</small></span></span></a><a href="support.php?view=help"><span class="rowx"><span class="gi"><i class="ic i-clock" aria-hidden="true"></i></span><span class="tx"><b>Pickup hours</b><small>Help and answers</small></span></span></a></section>
</main>
