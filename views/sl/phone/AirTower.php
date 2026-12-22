<?php
/**
 * M-AirTower: the air control tower on a staff phone (courier_list.php?panel=tower|tracking).
 * $d = sl_airShipmentsData() + $d['tower'] = sl_airTowerData() (views/sl/data/air_tower.php), the same data
 * as the web page views/sl/pages/AirTower.php; the daily intake heat-map and the cargo positions of the selected
 * shipment's consolidation come from views/sl/data/phone_towers.php.
 */
require_once CDP_ROOT . '/helpers/sl_mx.php';
require_once CDP_ROOT . '/views/sl/data/phone_towers.php';
require_once __DIR__ . '/_nb.php';
require_once __DIR__ . '/_e.php';
$slPhone['tab'] = 'Menu';
$t = $d['tower'];
$ops = $t['ops'] ?? [];
$air = $ops['air'] ?? null;
$sea = $ops['sea'] ?? null;
$v = $t['detail'];
$place = $t['place'];
$city = trim(implode(', ', array_filter([$place->city ?? '', $place->country ?? ''])));
$tracking = ($_GET['panel'] ?? '') === 'tracking';
$kp = [];
foreach ($t['kpis'] as $k) $kp[$k['label']] = $k;
$money = $kp['Revenue (month)'] ?? null;
$wh = $kp['At warehouse'] ?? null;
$attn = $kp['Requires attention'] ?? null;
$charts = $t['charts'];
$reg = $charts[0]['series'][0]['values'] ?? [];
$del = $charts[0]['series'][1]['values'] ?? [];
$trend = fn(string $s) => strpos($s, '↑') === 0 ? 'up' : (strpos($s, '↓') === 0 ? 'down' : '');
$intake = sl_phoneIntakeGrid('cdb_add_order', 'AND a.is_deleted = 0 AND a.status_courier <> 14');
$baysOf = $v && !empty($v['consol']['id']) ? sl_phoneBaysOf('air', (int) $v['consol']['id'], (int) $v['id']) : ['bays' => [], 'sel' => 0];
$shown = array_slice($d['rows'], 0, $tracking ? 25 : 6);
$seg = [['Control tower', sl_url(['panel' => 'tower', 'page' => null]), !$tracking], ['Track shipments', sl_url(['panel' => 'tracking', 'page' => null]), $tracking], ['Shipment register', sl_url(['panel' => null, 'cargo' => null]), false]];
if ($user->cdp_hasPermission('view_consolidate_list')) $seg[] = ['Consolidations', sl_route('Consolidations'), false];
$slPhone['scripts'] = array_merge((array) $slPhone['scripts'], ['dataJs/sl/phone_nb.js']);
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-nb.css')) ?>">
<?= sl_eCss() ?>
<?= sl_phoneTop($tracking ? 'Air shipment tracking' : 'Air control tower', '', ['back' => sl_route('ControlPanels')], sl_phoneMore(sl_eMoreRows('Air control tower'))) ?>
<main class="mx-body">
<section class="mx-k c2">
<?php if (isset($kp['Active shipments'])): $k = $kp['Active shipments']; ?><a class="mx-kt" href="<?= h($k['href']) ?>"><div class="mx-kh"><span class="mx-kb"><i class="ic ic-sm i-plane" aria-hidden="true"></i></span><small>Active shipments</small></div><b><?= h($k['v']) ?></b><em><?= h($k['s']) ?></em><div class="mx-sp" aria-hidden="true"><?= sl_nbSpark($reg) ?></div></a><?php endif; ?>
<?php if (isset($kp['Registered (month)'])): $k = $kp['Registered (month)']; ?><a class="mx-kt" href="<?= h($k['href']) ?>"><div class="mx-kh"><span class="mx-kb"><i class="ic ic-sm i-box" aria-hidden="true"></i></span><small>Registered (month)</small></div><b><?= h($k['v']) ?></b><em class="<?= $trend($k['s']) ?>"><?= h($k['s']) ?></em><div class="mx-sp" aria-hidden="true"><?= sl_nbSpark($reg) ?></div></a><?php endif; ?>
<?php if (isset($kp['Delivered (month)'])): $k = $kp['Delivered (month)']; ?><a class="mx-kt" href="<?= h($k['href']) ?>"><div class="mx-kh"><span class="mx-kb"><i class="ic ic-sm i-check" aria-hidden="true"></i></span><small>Delivered (month)</small></div><b><?= h($k['v']) ?></b><em class="up"><?= h($k['s']) ?></em><div class="mx-sp" aria-hidden="true"><?= sl_nbSpark($del) ?></div></a><?php endif; ?>
<?php if ($attn): ?><a class="mx-kt" href="<?= h($attn['href']) ?>"><div class="mx-kh"><span class="mx-kb"><i class="ic ic-sm i-alert" aria-hidden="true"></i></span><small>Requires attention</small></div><b><?= $attn['cls'] === 'bad' ? '<span class="nb-r">' . h($attn['v']) . '</span>' : h($attn['v']) ?></b><em class="<?= $attn['cls'] === 'bad' ? 'down' : '' ?>"><?= h($attn['s']) ?></em></a><?php endif; ?>
</section>
<nav class="mx-seg" role="tablist" aria-label="Air freight views"><?php foreach ($seg as [$l, $href, $on]): ?><a role="tab" aria-selected="<?= $on ? 'true' : 'false' ?>" class="<?= $on ? 'on' : '' ?>" href="<?= h($href) ?>"><?= h($l) ?></a><?php endforeach; ?></nav>
<?php if (!$tracking): ?>
<?php if ($money || $wh): ?><div class="mx-ban info"><i class="ic ic-sm i-<?= $money ? 'dollar' : 'warehouse' ?>" aria-hidden="true"></i><span><?= $money ? 'Revenue (month) ' . h($money['v']) . ' · ' . h($money['s']) . '. ' : '' ?><?= $wh ? 'At warehouse ' . h($wh['v']) . ', ' . h(lcfirst($wh['s'])) . '.' : '' ?></span></div><?php endif; ?>
<?= sl_mxSec('Parcels by stage') ?>
<?php if ($air): ?>
<section class="mx-card mx-mts">
<?php foreach ($air['pipe'] as $p): ?><a class="mx-mt" href="<?= h($air['href'] . '?filter=' . $p['f']) ?>"><div><span><?= h($p['label']) ?></span><b><?= sl_num($p['n']) ?></b></div><span class="mx-trk"><i class="<?= in_array($p['f'], ['ready', 'delivered'], true) ? 'ok' : 'or' ?>" style="width:<?= max(2, (int) $p['pct']) ?>%"></i></span></a><?php endforeach; ?>
</section>
<?php else: ?>
<?= sl_mxEmpty('plane', 'No air pipeline to show', 'You need the shipment list permission to see the stages.') ?>
<?php endif; ?>
<section class="mx-card nb-ig">
<div class="nb-igh"><b>Daily intake</b><small>Shipments registered per day<?= $intake['peak'] ? ' · peak ' . sl_num($intake['peak']) . ' a day' : '' ?></small></div>
<?php if ($intake['total'] > 0): ?>
<div class="nb-igc">
<div class="nb-igm"><span></span><?php foreach ($intake['labels'] as $m): if ($m['span'] < 2) continue; ?><small style="grid-column:<?= (int) $m['from'] + 1 ?> / span <?= (int) $m['span'] ?>"><?= h($m['m']) ?></small><?php endforeach; ?></div>
<div class="nb-igg" role="img" aria-label="Shipments registered per day, last <?= (int) $intake['weeks'] ?> weeks"><small>Mon</small><small></small><small>Wed</small><small></small><small>Fri</small><small></small><small></small><?php foreach ($intake['cells'] as $c): ?><i class="<?= h($c['cls']) ?>"<?= $c['tip'] !== '' ? ' title="' . h($c['tip']) . '"' : '' ?>></i><?php endforeach; ?></div>
</div>
<div class="nb-igf"><span>Quiet</span><i class="h0"></i><i class="h1"></i><i class="h2"></i><i class="h3"></i><i class="h4"></i><span>Busy</span><em>Outlined square = today</em></div>
<p class="nb-igs">Busiest day: <b><?= h($intake['busiest']) ?></b> · <?= sl_num($intake['busiestAvg']) ?> a day on those days · <?= sl_num($intake['avg']) ?> a day on days with intake</p>
<?php else: ?>
<p class="nb-igs">No shipments registered in the last <?= (int) $intake['weeks'] ?> weeks.</p>
<?php endif; ?>
</section>
<?php foreach ($charts as $ci => $chart): if ($ci === 0): $peak = max(1, ...array_merge(...array_column($chart['series'], 'values'))); $s0 = $chart['series'][0]; ?>
<section class="mx-card mx-bars"><div class="mx-bh"><b><?= h($chart['title']) ?></b><small><?= (int) $t['months'] ?> months · registered per month</small></div><div class="mx-bc"><?php foreach ($s0['values'] as $i => $val): ?><span class="<?= $i === count($s0['values']) - 1 ? 'now' : '' ?>" title="<?= h($t['labels'][$i] . ': ' . sl_num($val) . ' registered' . (isset($chart['series'][1]) ? ', ' . sl_num($chart['series'][1]['values'][$i]) . ' delivered' : '')) ?>"><i style="height:<?= max(6, (int) round($val / $peak * 100)) ?>%"></i><small><?= h(substr($t['labels'][$i], 0, 3)) ?></small></span><?php endforeach; ?></div></section>
<?php else: $mx = 0; foreach ($chart['series'] as $s) $mx = max($mx, (int) end($s['values'])); ?>
<?= sl_mxSec($chart['title'] . ' · this month') ?>
<section class="mx-card mx-mts">
<?php foreach ($chart['series'] as $si => $s): $n = (int) end($s['values']); ?><div class="mx-mt"><div><span><?= h($s['name']) ?></span><b><?= sl_num($n) ?></b></div><span class="mx-trk"><i class="<?= $si === 0 ? 'or' : '' ?>" style="width:<?= $mx > 0 ? max(2, (int) round($n / $mx * 100)) : 2 ?>%"></i></span></div><?php endforeach; ?>
</section>
<?php endif; endforeach; ?>
<?php endif; ?>
<?= sl_mxSec('Shipment tracking', $tracking ? 'Register' : 'Track all', $tracking ? sl_url(['panel' => null, 'cargo' => null]) : sl_url(['panel' => 'tracking', 'page' => null])) ?>
<form method="get" class="mx-srch" role="search"><input type="hidden" name="panel" value="<?= $tracking ? 'tracking' : 'tower' ?>"><label><i class="ic i-search" aria-hidden="true"></i><input type="search" name="q" value="<?= h($d['q']) ?>" aria-label="Tracking number or customer" placeholder="Tracking number or customer" enterkeyhint="search"></label></form>
<?php if ($shown): ?>
<section class="nb-tks">
<?php foreach ($shown as $r): ?>
<a class="nb-tk<?= (int) $r['id'] === (int) $t['selected'] ? ' on' : '' ?>" href="<?= h(sl_url(['cargo' => $r['id']])) ?>#transit"><span class="nb-tkh"><b class="mono"><?= h($r['track']) ?></b><span class="sl-pill <?= h($r['stCls']) ?>"><?= h(ucfirst(strtolower($r['st']))) ?></span></span><span class="nb-lane"><i class="ic ic-sm i-plane" aria-hidden="true"></i></span><span class="nb-tkm"><span><?= h($r['name']) ?></span><span><?= h($r['dest'] !== '—' ? $r['dest'] : ($r['from'] !== '' ? 'Locker ' . $r['from'] : '')) ?></span></span><small><?= h(implode(' · ', array_filter([$r['date'], $r['kg'] !== '—' ? $r['kg'] : '']))) ?></small></a>
<?php endforeach; ?>
</section>
<?php if ($d['count'] > count($shown)): ?><p class="mx-note">Newest <?= count($shown) ?> of <?= sl_num($d['count']) ?>. <a href="<?= h(sl_url(['panel' => 'tracking', 'page' => null])) ?>">Track all</a> or search to narrow.</p><?php endif; ?>
<?php else: ?>
<?= sl_mxEmpty('plane', $d['q'] !== '' ? 'Nothing matches' : 'No shipments here yet', $d['q'] !== '' ? 'Try another tracking number or customer.' : '', $d['q'] !== '' ? 'Clear search' : '', sl_url(['q' => null])) ?>
<?php endif; ?>
<section class="mx-card nb-tr" id="transit">
<div class="nb-trh"><b>Live transit</b><span class="nb-badge"><i class="ic ic-sm i-plane" aria-hidden="true"></i> Air freight</span></div>
<?php if ($v): ?>
<figure class="nb-fig"><?= sl_nbCraft('air', $baysOf['bays'], (int) $baysOf['sel'], $baysOf['bays'] ? 'Cargo aircraft main deck: ' . array_sum($baysOf['bays']) . ' packages placed' : 'Cargo aircraft main deck with 10 positions') ?><figcaption><span class="nb-dot"></span><?= h($v['status']) ?></figcaption></figure>
<div class="nb-trid"><span class="mx-rm"><b class="mono"><?= h($v['track']) ?></b><small><?= h(trim(($v['carrier'] ?: 'Carrier not set') . (($v['carrierNo'] ?? '') !== '' ? ' · ' . $v['carrierNo'] : ''))) ?></small></span><a class="nb-sb" href="<?= h(sl_route('ShipmentDetail', ['id' => (int) $v['id']])) ?>">Open shipment</a></div>
<div class="nb-ports"><div><small>From</small><b><?= h($v['from']) ?></b><small>Sender <?= h($v['sender']['name'] ?? '—') ?></small></div><div><small>Deliver to</small><b><?= h($city ?: $v['to']) ?></b><small>ETA <?= h($v['eta']) ?></small></div></div>
<div class="nb-stg"><div class="nb-stgh"><b><?= h($v['status']) ?></b><small>Shipment progress</small></div>
<div class="nb-stgb"><?php foreach ($v['steps'] as $i => $step): ?><span class="<?= $i < (int) $v['step'] ? 'done' : ($i === (int) $v['step'] ? 'now' : '') ?>" title="<?= h($step) ?>"></span><?php endforeach; ?></div>
<?php $few = count($v['steps']) > 6; $last = count($v['steps']) - 1; $cur = min($last, max(0, (int) $v['step'])); ?><div class="nb-stgl<?= $few ? ' few' : '' ?>" style="--n:<?= count($v['steps']) ?>"><?php foreach ($v['steps'] as $i => $step): if ($few && $i !== 0 && $i !== $last && $i !== $cur) continue; ?><small class="<?= $i === $cur ? 'on' : '' ?>"><?= h($step) ?></small><?php endforeach; ?></div></div>
<?php if ($v['events']): ?><div class="nb-ev"><?php foreach (array_slice($v['events'], 0, 4) as $e): ?><div><b><?= h($e['t']) ?></b><small><?= h($e['s']) ?></small></div><?php endforeach; ?></div><?php else: ?><p class="mx-note">Awaiting the first tracking scan.</p><?php endif; ?>
<?php if (!empty($v['consol'])): ?><a class="nb-lnk" href="<?= h(sl_route('ConsolidationDetail', ['id' => (int) $v['consol']['id'], 'type' => 'air', 'plan' => 1])) ?>">Load plan of <?= h($v['consol']['code']) ?><i class="ic ic-sm i-right" aria-hidden="true"></i></a><?php endif; ?>
<?php if ($user->cdp_hasPermission('view_tools')): ?><a class="nb-lnk" href="<?= h(sl_route('StatusPictures')) ?>">Status pictures for each stage<i class="ic ic-sm i-right" aria-hidden="true"></i></a><?php endif; ?>
<?php else: ?>
<p class="mx-note"><?= $d['rows'] ? 'Select a shipment above to see its transit history.' : 'No shipments match this view yet.' ?></p>
<?php endif; ?>
</section>
<?php if ($ops): ?>
<?= sl_mxSec('Operations · air and sea') ?>
<p class="mx-note">The live pipeline for both modes, side by side.</p>
<?php foreach ($ops as $key => $o): ?>
<section class="mx-card nb-mode">
<header><span class="mx-li"><i class="ic <?= h($o['icon']) ?>" aria-hidden="true"></i></span><b><?= h($o['label']) ?></b><?= $key === 'air' ? '<span class="sl-pill plain">This tower</span>' : '<a class="nb-lnk" href="' . h($o['tower']) . '">Control tower<i class="ic ic-sm i-right" aria-hidden="true"></i></a>' ?></header>
<div class="nb-mst"><div><small>Open now</small><b><?= sl_num($o['open']) ?></b></div><div><small>This month</small><b><?= sl_num($o['month']) ?></b></div><div><small>Awaiting payment</small><b><?= $o['attn'] ? '<span class="nb-r">' . sl_num($o['attn']) . '</span>' : '0' ?></b></div><?php if ($o['revenue'] !== ''): ?><div><small>Revenue (month)</small><b><?= h($o['revenue']) ?></b></div><?php endif; ?></div>
<div class="nb-pipes"><?php foreach ($o['pipe'] as $p): ?><a class="nb-pipe" href="<?= h($o['href'] . '?filter=' . $p['f']) ?>"><span><?= h($p['label']) ?></span><span class="mx-trk"><i class="<?= $key === 'air' ? 'or' : '' ?>" style="width:<?= max(2, (int) $p['pct']) ?>%"></i></span><b><?= sl_num($p['n']) ?></b></a><?php endforeach; ?></div>
<?php if ($o['statuses']): ?><div class="nb-chs"><?php foreach ($o['statuses'] as $s): ?><span class="sl-pill plain"><?= h(ucfirst($s['label'])) ?> · <?= sl_num($s['n']) ?></span><?php endforeach; ?></div><?php endif; ?>
</section>
<?php endforeach; ?>
<?php endif; ?>
<div class="mx-btns"><?php if ($d['canAdd']): ?><a class="mx-btn" href="<?= h(sl_route('NewShipment')) ?>">New shipment</a><?php endif; ?><?php if ($d['canExport']): ?><a class="mx-btn sec" href="<?= h(sl_url(['export' => 'csv'])) ?>">Export CSV</a><?php endif; ?></div>
</main>
