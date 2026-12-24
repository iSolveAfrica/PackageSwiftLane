<?php
/**
 * T-Air: air shipments on a staff tablet: the list, the chosen shipment, its customer and charges.
 * $d = views/sl/data/shipments.php sl_airShipmentsData() (GET q, filter, status, goods, page) and sel = order id.
 * What a person may do with the shipment comes from views/sl/phone/_ship_detail.php, the same as on the phone.
 */
require_once CDP_ROOT . '/views/sl/phone/_e.php';
require_once CDP_ROOT . '/views/sl/data/track_console.php';
$slPhone['scripts'][] = 'dataJs/sl/phone/pick_cards.js';
$l = $d;
$scope = sl_opsScope('a');
$n = sl_row("SELECT SUM(a.status_courier IN (1,2,4,10)) AS warehouse, SUM(a.status_courier IN (3,5,7,13,28,29,30)) AS transit, SUM(a.status_courier IN (6,32)) AS ready FROM cdb_add_order a WHERE a.is_deleted = 0 AND a.status_courier <> 14 $scope");
$m = array_column($l['metrics'], 'v', 'label');
$fin = cdp_financeEnabled(); // paid or not is money: gone when finance is switched off
$money = $fin && cdp_canViewMoney($user, 'dashboard');
$url = fn(string $f) => sl_url(['filter' => $f !== 'all' ? $f : null, 'page' => null, 'sel' => null]);
$sel = (int) ($_GET['sel'] ?? 0) ?: (int) ($l['rows'][0]['id'] ?? 0);
$month = (int) sl_scalar("SELECT COUNT(DISTINCT t.order_track) FROM cdb_courier_track t JOIN cdb_add_order a ON t.order_track = CONCAT(a.order_prefix, a.order_no) WHERE a.is_deleted = 0 AND t.status_courier IN (8,15) AND t.t_date >= :m $scope", [':m' => date('Y-m-01')], 0);
$some = fn(array $o) => array_filter($o, fn($x, $k) => $x[1] > 0 || $k === $l['filter'] || $k === array_key_first($o), ARRAY_FILTER_USE_BOTH); // a choice with nothing in it is left out
$tiles = sl_tabletFilters([
    ['plane', 'Open shipments', $some(['open' => ['Open', $m['Open / in progress'] ?? 0, 'Open', ($n->warehouse ?? 0) ? ['warehouse', sl_num($n->warehouse) . ' at the warehouse'] : null], 'transit' => ['In flight', $n->transit ?? 0, 'In flight'], 'warehouse' => ['At warehouse', $n->warehouse ?? 0, 'At warehouse'], 'customs' => ['Customs', $l['customs'], 'With customs'], 'ready' => ['Ready', $n->ready ?? 0, 'Ready']])],
    ['check', 'Delivered shipments', ['delivered' => ['Delivered', $m['Delivered'] ?? 0, 'Delivered', $month ? ['up', sl_num($month) . ' this month', 'up'] : null]]],
    ['receipt', 'Not paid', $fin ? ['unpaid' => ['Unpaid', $l['unpaid'], 'Not paid']] : []],
    ['layers', 'Loads and carriers', $some(['consol' => ['In a load', $m['In consolidations'] ?? 0, 'In a load'], 'nocarrier' => ['No carrier number', $l['noCarrier'], 'No number']])],
], 'filter', $l['filter']);
$sub = array_filter([($n->transit ?? 0) ? sl_num($n->transit) . ' in flight' : '', $fin && $l['unpaid'] ? sl_num($l['unpaid']) . ' not paid' : '']);
$more = [];
if ($user->cdp_hasPermission(['package_intake', 'add_package'])) $more[] = ['icon' => 'scan', 'label' => 'Scan parcels in', 'href' => sl_route('PackageIntake')];
if ($user->cdp_hasPermission('add_consolidate_shipment')) $more[] = ['icon' => 'layers', 'label' => 'Put parcels in a load', 'href' => sl_route('NewConsolidation')];
if ($l['canImport']) $more[] = ['icon' => 'upload', 'label' => 'Add many at once', 'href' => 'courier_add_multiple.php'];
if ($l['canExport']) $more[] = ['icon' => 'download', 'label' => 'Download this list', 'href' => sl_url(['export' => 'csv', 'sel' => null, 'page' => null])];
$more = array_values(array_filter($more, fn($r) => !preg_match('/^[a-z_]+\.php$/', strtok($r['href'], '?')) || is_file(CDP_ROOT . '/' . strtok($r['href'], '?'))));
$goods = '';
foreach ($l['goodsTabs'] as $g => $gl) $goods .= sl_phoneSheetRow(['icon' => $g === 'dg' ? 'alert' : ($g === $l['goods'] ? 'check' : 'box'), 'label' => $gl, 'href' => sl_url(['goods' => $g ?: null, 'page' => null, 'sel' => null])]);
sl_phoneSheet('more', 'More actions', implode('', array_map('sl_phoneSheetRow', $more)) . $goods);
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/tablet/ship.css')) ?>">
<?= sl_tabletTop('Air shipments', implode(' · ', $sub), sl_tabletIcon('more', 'More actions', '', 'data-sheet="more" aria-haspopup="dialog"') . ($l['canAdd'] ? '<a class="tbtn pri" href="' . h(sl_route('NewShipment')) . '"><i class="ic i-plus" aria-hidden="true"></i>New shipment</a>' : '')) ?>
<main class="tc fit"><?= $tiles ?><div class="sp3 ts-air">
<section class="pn tl" aria-label="Shipments" data-tb-part="list">
<div class="top"><form method="get" action="<?= h(sl_route('AirShipments')) ?>" role="search" data-tb-swap><?php foreach (['filter' => $l['filter'] !== 'all' ? $l['filter'] : '', 'goods' => $l['goods'], 'status' => $l['status'] ?: '', 'driver' => $l['driver'] ?: '', 'period' => $l['period'] !== 'all' ? $l['period'] : ''] as $k => $v) if ($v !== '') echo '<input type="hidden" name="' . $k . '" value="' . h((string) $v) . '">'; ?><label class="srch"><i class="ic i-search" aria-hidden="true"></i><input type="search" name="q" value="<?= h($l['q']) ?>" aria-label="Tracking, name or locker" placeholder="Tracking, name or locker" autocomplete="off" enterkeyhint="search"></label></form>
<div class="rowx" style="min-height:44px;padding:0 4px"><span style="color:var(--muted);font-size:14.5px"><?= sl_num($l['count']) ?> shown</span><?php if ($l['filter'] !== 'all' || $l['q'] !== '' || $l['goods'] !== '' || $l['status']): ?><a class="push lk-all" href="<?= h(sl_route('AirShipments')) ?>">Show all</a><?php endif; ?></div></div>
<div class="rows" data-tb-scroll="rows">
<?php foreach ($l['rows'] as $r): $on = $r['id'] === $sel; ?>
<a class="lr<?= $on ? ' on' : '' ?>"<?= $on ? ' aria-current="true"' : '' ?> href="<?= h(sl_url(['sel' => $r['id']])) ?>" data-tb-swap><span class="av" aria-hidden="true"><?= h($r['ini']) ?></span><span class="tx"><b><?= h($r['name']) ?></b><small class="mono"><?= h($r['track']) ?></small><?php if ($r['orig'] !== ''): ?><small class="mono" style="display:flex;gap:5px;white-space:normal"><i class="ic i-track" style="width:14px;height:14px;flex:none;margin-top:3px" aria-hidden="true"></i><span style="overflow-wrap:anywhere"><?= h($r['orig']) ?></span></small><?php endif; ?></span><span class="rt"><span class="sl-pill <?= h($r['stCls']) ?>"><?= h(sl_eSt($r['st'])) ?></span><?= $r['dg'] ? '<span class="dn">Dangerous goods</span>' : h($r['kg']) ?></span></a>
<?php endforeach; ?>
<?php if (!$l['rows']): ?><div class="none"><i class="ic i-search" aria-hidden="true"></i><b>Nothing matches</b><span><?= $l['q'] !== '' ? 'Try another name or number' : 'Nothing is at this stage now' ?></span><?php if ($l['q'] !== '' || $l['filter'] !== 'all'): ?><a class="tbtn" href="<?= h(sl_route('AirShipments')) ?>">Show all</a><?php endif; ?></div><?php endif; ?>
</div>
<?= sl_tabletPager((int) $l['count'], (int) $l['per'], (int) $l['page']) ?>
</section>
<?php
$d = $sel ? sl_shipmentDetailData($user, $core, $sel) : ['missing' => true];
if (!empty($d['missing'])): ?>
<section class="pn scr" data-tb-part="detail"><div class="none" style="flex:1"><i class="ic i-plane" aria-hidden="true"></i><b><?= $sel ? 'Shipment not found' : 'No shipment chosen' ?></b><span><?= $sel ? 'It was removed, or it is in a branch you cannot see' : '' ?></span></div></section>
<section class="pn scr" data-tb-part="side"><i class="ts-no"></i></section>
</div></main>
<?php return; endif;
if (!$fin) $d['canVerify'] = false;
include CDP_ROOT . '/views/sl/phone/_ship_detail.php';
$city = fn(string $x) => in_array($c = trim(explode(',', $x)[0]), ['', '—'], true) ? 'Not set' : $c;
$from = $city($d['from']); $to = $city($d['to']);
$pay = in_array($d['payCls'], ['pending', 'overdue'], true) ? 'wn' : 'up';
$stop = in_array((int) $d['statusId'], [12, 21], true); // cancelled or refused: nothing comes next, nothing to hand out
if (($from === 'Not set' || $to === 'Not set') && $d['consol'] && sl_tableExists('cdb_freight_schedules')) { // the flight its load is on
    $fl = sl_row("SELECT origin, destination FROM cdb_freight_schedules WHERE mode = 'air' AND status <> 'cancelled' AND FIND_IN_SET(:c, REPLACE(consolidation_ids, ' ', '')) ORDER BY departs_at DESC LIMIT 1", [':c' => (int) $d['consol']['id']]);
    if ($fl) { if ($from === 'Not set') $from = $city((string) $fl->origin); if ($to === 'Not set') $to = $city((string) $fl->destination); }
}
$main = $next ? '<a class="tbtn ' . ($next['red'] ? 'red' : 'pri') . ' wide" href="' . h($next['href'] ?? '#') . '" ' . ($next['attrs'] ?? '') . '><i class="ic i-' . h($next['icon']) . '" aria-hidden="true"></i>' . h($next['label']) . '</a>' : '';
?>
<section class="pn scr" aria-label="Shipment" data-tb-part="detail"><div class="ph in" style="padding-top:20px"><button type="button" class="mx-ib tb-up" data-tb-list aria-label="Back to the list"><i class="ic i-left" aria-hidden="true"></i></button><div style="flex:1;min-width:0"><h2 class="mono" style="font-size:21px"><button type="button" class="ts-cp" data-sl-copy="<?= h($d['track']) ?>" aria-label="Copy <?= h($d['track']) ?>"><?= h($d['track']) ?><i class="ic i-copy" aria-hidden="true"></i></button></h2><?php if ($items !== ''): ?><small style="color:var(--muted);font-size:14px"><?= h(mb_strimwidth($items, 0, 90, '…')) ?></small><?php endif; ?></div><?= sl_pill(sl_eSt($d['status']), $d['stCls']) ?></div>
<div style="padding:8px 20px 20px;display:flex;flex-direction:column;gap:20px">
<?= sl_postalRow($d['postal'], $d['canEdit'] ? 'courier_edit.php?id=' . $d['id'] : '') ?>
<div class="hero"><?php if ($from === 'Not set' || $to === 'Not set'): ?><h2><?= h(sl_eSt($d['status'])) ?></h2><?php else: ?><div class="rowx" style="justify-content:space-between"><div style="min-width:0"><small>From</small><h2><?= h($from) ?></h2></div><i class="ic i-plane" style="width:28px;height:28px;color:#F6AD00;flex:none" aria-hidden="true"></i><div style="text-align:right;min-width:0"><small>To</small><h2><?= h($to) ?></h2></div></div><?php endif; ?><div class="bar" style="background:#3A3935;margin-top:6px" role="img" aria-label="Step <?= (int) $d['step'] ?> of <?= $steps ?>"><i style="width:<?= max(4, $pct) ?>%"></i></div><small><?= h(implode(' · ', $meta)) ?></small></div>
<?php if ($d['dangerous']): ?><div class="note"><i class="ic i-alert" aria-hidden="true"></i><span>Dangerous goods: handle and declare accordingly.</span></div><?php if (($d['dgTags'] ?? '') !== ''): ?><div class="sl-dgbs"><?= cdp_dgBadges($d['dgTags']) ?></div><?php endif; endif; ?>
<?php if ($d['events'] || (!$done && !$stop)): ?><div class="stp">
<?php if (!$done && !$stop && $d['step'] < $steps): ?><div><i><i class="ic ic-sm i-<?= h(sl_eEvIcon($d['steps'][$d['step']])) ?>" aria-hidden="true"></i></i><div><b><?= h($d['steps'][$d['step']]) ?></b><small><?= h($d['eta'] !== 'Not set' ? 'Next · due ' . $d['eta'] : 'Next step') ?></small></div></div><?php endif; ?>
<?php foreach ($d['events'] as $i => $e): ?><div class="<?= $i === 0 && !$done ? 'now' : 'ok' ?>"><i><i class="ic ic-sm i-<?= $i === 0 && !$done ? h(sl_eEvIcon($e['t'])) : 'check' ?>" aria-hidden="true"></i></i><div><b><?= h(sl_eSt($e['t'])) ?></b><small><?= h($e['s']) ?></small></div></div><?php endforeach; ?>
</div><?php endif; ?>
<?php if ($d['files']): ?><div class="ph" style="min-height:28px"><h2>Photos and files</h2></div><div class="pics"><?php foreach (array_slice($d['files'], 0, 8) as $f): ?><a href="<?= h(preg_match('#^(?:https?:|/)#i', $f['url']) ? $f['url'] : cdp_asset($f['url'])) ?>" target="_blank" rel="noopener" aria-label="<?= h($f['name']) ?>"><?php if ($f['img']): ?><img src="<?= h(preg_match('#^(?:https?:|/)#i', $f['url']) ? $f['url'] : cdp_asset($f['url'])) ?>" alt="" loading="lazy"><?php else: ?><i class="ic i-file" aria-hidden="true"></i><?php endif; ?></a><?php endforeach; ?></div><?php endif; ?>
</div></section>
<section class="pn clip" aria-label="Customer and charges" data-tb-part="side"><div class="in-scr"><div class="ph in"><h2>Customer</h2><?php if ($d['sender']['id'] && $user->cdp_hasPermission('view_client_list')): ?><a class="lk" href="<?= h(sl_route('CustomerProfile', ['id' => $d['sender']['id']])) ?>" data-tb-pane>Open</a><?php endif; ?></div>
<div style="padding:0 20px 18px;display:flex;flex-direction:column;gap:14px"><div class="rowx"><span class="av" aria-hidden="true"><?= h($d['sender']['ini']) ?></span><span class="tx"><b><?= h($d['sender']['name']) ?></b><small><?= h($d['sender']['locker'] !== '' ? 'Locker ' . $d['sender']['locker'] : ($d['sender']['phone'] !== '—' ? $d['sender']['phone'] : '')) ?></small></span><?= $phone !== '' ? sl_tabletIcon('whatsapp', 'WhatsApp', 'https://wa.me/' . $phone, 'target="_blank" rel="noopener"') : '' ?></div>
<div class="kv"><div><small>For</small><b><?= h($d['recip']['name']) ?></b></div><div><small>Weight</small><b><?= h($d['kg']) ?></b></div><div><small>Load</small><b><?php if ($d['consol']): ?><a href="<?= h(sl_route('ConsolidationDetail', ['id' => $d['consol']['id']])) ?>" data-tb-pane style="text-decoration:underline"><?= h($d['consol']['code']) ?></a><?php else: ?>Not loaded<?php endif; ?></b></div><div><small>Rider</small><b><?= h($d['driver']['name'] ?? 'None yet') ?></b></div><?php if ($money): ?><div><small>Charge</small><b><?= h((float) preg_replace('/[^0-9.]/', '', (string) $d['total']) > 0 ? $d['total'] : 'No price yet') ?></b></div><?php endif; ?><?php if ($fin): ?><div><small>Payment</small><b class="<?= $pay ?>"><?= h($d['pay']) ?></b></div><?php endif; ?></div>
<?php if ($d['notes'] !== ''): ?><div class="note info"><i class="ic i-file" aria-hidden="true"></i><span><?= h($d['notes']) ?></span></div><?php endif; ?>
</div></div><div class="foot wr"><?= $main ?><?php if ($d['canLabel']): ?><a class="tbtn" href="<?= h(sl_route('Label4x6', ['id' => $id])) ?>" target="_blank" rel="noopener"><i class="ic i-print" aria-hidden="true"></i>Label</a><?php endif; ?><button type="button" class="tbtn" data-sheet="acts" aria-haspopup="dialog"><i class="ic i-more" aria-hidden="true"></i>More</button></div></section>
</div></main>
<?php
$pane = fn($r) => isset($r['href']) && strpos($r['attrs'] ?? '', 'target=') === false && !in_array($r['label'], ['Edit shipment', 'Deliver package'], true) ? ['attrs' => trim(($r['attrs'] ?? '') . ' data-tb-pane')] + $r : $r;
sl_phoneSheet('acts', $d['track'], implode('', array_map(fn($r) => sl_phoneSheetRow($pane($r)), $rows)));
include CDP_ROOT . '/views/sl/phone/_ship_sheets.php';
