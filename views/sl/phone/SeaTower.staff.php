<?php
/**
 * M-SeaTower: the sea control tower on a staff phone (customer_packages_list.php?panel=tower|tracking).
 * $d = sl_seaPackagesData() + $d['tower'] = sl_seaTowerData() (views/sl/data/sea_tower.php), the same data as
 * views/sl/pages/SeaTower.php; containers and the ship figure's bay counts come from views/sl/data/phone_towers.php.
 * The ship tracking map draws the latest container at sea on the project's lane geometry (track_console.php).
 */
require_once CDP_ROOT . '/helpers/sl_mx.php';
require_once CDP_ROOT . '/views/sl/data/phone_towers.php';
require_once CDP_ROOT . '/views/sl/data/track_console.php';
require_once __DIR__ . '/_nb.php';
$slPhone['tab'] = 'Shipments';
$t = $d['tower'];
$ops = $t['ops'] ?? [];
$v = $t['detail'];
$place = $t['place'];
$city = trim(implode(', ', array_filter([$place->city ?? '', $place->country ?? ''])));
$tracking = ($_GET['panel'] ?? '') === 'tracking';
$charts = $t['charts'];
$reg = $charts[0]['series'][0]['values'] ?? [];
$alerted = $charts[0]['series'][1]['values'] ?? [];
$regSum = array_sum($reg); $alSum = array_sum($alerted);
$prealertPct = $regSum > 0 ? (int) round($alSum / $regSum * 100) : null;
$lastReg = (int) end($reg); $lastAl = (int) end($alerted);
$prevReg = count($reg) > 1 ? (int) $reg[count($reg) - 2] : 0; $prevAl = count($alerted) > 1 ? (int) $alerted[count($alerted) - 2] : 0;
$ptsNow = $lastReg > 0 ? round($lastAl / $lastReg * 100) : null; $ptsPrev = $prevReg > 0 ? round($prevAl / $prevReg * 100) : null;
$kpi = [];
foreach ($d['kpi'] as $k) $kpi[$k['f']] = $k;
$cons = sl_phoneSeaContainers($user);
$atSea = null;
foreach ($cons['rows'] as $c) if ($c['stage'] === 3) { $atSea = $c; break; }
$lane = sl_tcLanes()['sea'];
$geo = $atSea ? sl_tcGeometry($lane, $p = sl_tcProgress($atSea['status'], $atSea['rawDate'], $atSea['rawEta'] ?: null)) : null;
$baysOf = $v && !empty($v['con']['id']) ? sl_phoneBaysOf('sea', (int) $v['con']['id'], (int) $v['id']) : ['bays' => [], 'sel' => 0];
$shown = array_slice($d['rows'], 0, $tracking ? 25 : 6);
$seg = [['Control tower', sl_url(['panel' => 'tower', 'page' => null]), !$tracking], ['Track shipments', sl_url(['panel' => 'tracking', 'page' => null]), $tracking], ['Package register', sl_url(['panel' => null, 'cargo' => null]), false]];
if (!$cons['none']) $seg[] = ['Containers', sl_route('ConsolidationsSea'), false];
$slPhone['scripts'] = array_merge((array) $slPhone['scripts'], ['dataJs/sl/phone_nb.js']);
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-nb.css')) ?>">
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-ph-wh.css')) ?>">
<?= sl_phoneTop($tracking ? 'Sea shipment tracking' : 'Sea control tower', '', ['back' => sl_route('ControlPanels')], '<a class="mx-ib" href="#more" aria-label="More actions"><i class="ic i-more" aria-hidden="true"></i></a>') ?>
<main class="mx-body">
<section class="mx-k c2">
<a class="mx-kt" href="<?= h(sl_url(['filter' => 'all', 'page' => null, 'panel' => null])) ?>"><div class="mx-kh"><span class="mx-kb"><i class="ic ic-sm i-ship" aria-hidden="true"></i></span><small>Registered</small></div><b><?= sl_num($d['total']) ?></b><em>sea packages, all time</em><div class="mx-sp" aria-hidden="true"><?= sl_nbSpark($reg) ?></div></a>
<a class="mx-kt" href="<?= h(sl_url(['filter' => 'open', 'page' => null, 'panel' => null])) ?>"><div class="mx-kh"><span class="mx-kb"><i class="ic ic-sm i-box" aria-hidden="true"></i></span><small>Open packages</small></div><b><?= sl_num($d['open']) ?></b><em><?= isset($kpi['transit']) ? sl_num($kpi['transit']['n']) . ' on the vessel' : '' ?></em></a>
<?php if (!$cons['none']): ?><a class="mx-kt" href="<?= h(sl_route('ConsolidationsSea')) ?>"><div class="mx-kh"><span class="mx-kb"><i class="ic ic-sm i-layers" aria-hidden="true"></i></span><small>Containers</small></div><b><?= sl_num($cons['open']) ?></b><em><?= h(implode(' · ', array_filter([$cons['sea'] ? $cons['sea'] . ' at sea' : '', $cons['packing'] ? $cons['packing'] . ' packing' : '']))) ?: 'open now' ?></em></a><?php endif; ?>
<div class="mx-kt"><div class="mx-kh"><span class="mx-kb"><i class="ic ic-sm i-bell" aria-hidden="true"></i></span><small>With pre-alert</small></div><b><?= $prealertPct === null ? '—' : $prealertPct . '%' ?></b><em class="<?= $ptsNow !== null && $ptsPrev !== null ? ($ptsNow >= $ptsPrev ? 'up' : 'down') : '' ?>"><?= $ptsNow !== null && $ptsPrev !== null ? ($ptsNow - $ptsPrev >= 0 ? '+' : '') . ($ptsNow - $ptsPrev) . ' pts vs last month' : (int) $t['months'] . ' months' ?></em><div class="mx-sp" aria-hidden="true"><?= sl_nbSpark($alerted) ?></div></div>
</section>
<nav class="mx-seg" role="tablist" aria-label="Sea freight views"><?php foreach ($seg as [$l, $href, $on]): ?><a role="tab" aria-selected="<?= $on ? 'true' : 'false' ?>" class="<?= $on ? 'on' : '' ?>" href="<?= h($href) ?>"><?= h($l) ?></a><?php endforeach; ?></nav>
<?php if (!$tracking): ?>
<?= sl_mxSec('Ship tracking') ?>
<?php if ($geo): [$vx, $vy] = $geo['veh']; ?>
<section class="mx-dmap nb-map" aria-label="Ship tracking map: <?= h($atSea['code']) ?> from <?= h($lane['from']['city']) ?> to <?= h($lane['to']['city']) ?>, <?= (int) round($p * 100) ?> percent of the way">
<div class="wh-lane" style="height:230px"><svg viewBox="250 70 440 300" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
<path d="<?= h($geo['path']) ?>" fill="none" stroke="#161615" stroke-width="2.5" stroke-dasharray="5 7" opacity=".55"/><path d="<?= h($geo['done']) ?>" fill="none" stroke="#D9792B" stroke-width="3.5" stroke-linecap="round"/>
<?php foreach (['from', 'to'] as $e): [$x, $y] = sl_tcXY($lane[$e]['lat'], $lane[$e]['lon']); ?><circle cx="<?= $x ?>" cy="<?= $y ?>" r="5" fill="#161615" stroke="#fff" stroke-width="2"/><text x="<?= $x + 9 ?>" y="<?= $y + 4 ?>" font-size="13" font-weight="600" fill="#161615"><?= h($lane[$e]['city']) ?></text><?php endforeach; ?>
<circle cx="<?= h($vx) ?>" cy="<?= h($vy) ?>" r="16" fill="#D9792B" opacity=".18" class="nb-ping"/><circle cx="<?= h($vx) ?>" cy="<?= h($vy) ?>" r="9" fill="#D9792B" stroke="#fff" stroke-width="3"/>
</svg></div>
<div class="nb-eta"><span class="mx-rm"><small>ETA <?= h($lane['to']['city']) ?></small><b><?= h($atSea['eta'] ?: 'Not set') ?><?= $atSea['line'] !== '' ? ' · ' . h($atSea['line']) : '' ?></b></span><a class="sl-pill <?= h($atSea['cls']) ?>" href="<?= h(sl_route('ConsolidationDetail', ['id' => $atSea['id'], 'type' => 'sea'])) ?>"><?= h($atSea['st']) ?></a></div>
</section>
<p class="mx-note">Position estimated from the sailing date and ETA of <?= h($atSea['code']) ?> (no live vessel feed).</p>
<?php else: ?>
<?= sl_mxEmpty('ship', 'No container at sea right now', $cons['none'] ? 'Containers need the sea consolidation permission.' : 'The map follows a container once its status is at sea.') ?>
<?php endif; ?>
<?php $vol = $charts[1] ?? null; if ($vol): $s0 = $vol['series'][0]; $tots = []; foreach ($s0['values'] as $i => $x) { $tots[$i] = 0; foreach ($vol['series'] as $s) $tots[$i] += (int) $s['values'][$i]; } $peak = max(1, ...$tots); ?>
<section class="mx-card mx-bars"><div class="mx-bh"><b><?= h($vol['title']) ?></b><small>Sea only: <?= h(strtolower(implode(', ', array_column($vol['series'], 'name')))) ?></small></div><div class="mx-bc"><?php foreach ($s0['values'] as $i => $val): ?><span class="<?= $i === count($s0['values']) - 1 ? 'now' : '' ?>" title="<?= h($t['labels'][$i] . ': ' . sl_num($tots[$i])) ?>"><i style="height:<?= max(6, (int) round($tots[$i] / $peak * 100)) ?>%"></i><small><?= h(substr($t['labels'][$i], 0, 3)) ?></small></span><?php endforeach; ?></div></section>
<?= sl_mxSec('This month by type') ?>
<section class="mx-card mx-mts">
<?php $mx = 0; foreach ($vol['series'] as $s) $mx = max($mx, (int) end($s['values'])); foreach ($vol['series'] as $si => $s): $n = (int) end($s['values']); ?><div class="mx-mt"><div><span><?= h($s['name'] === 'Containers' ? 'Containers opened' : $s['name']) ?></span><b><?= sl_num($n) ?></b></div><span class="mx-trk"><i class="<?= $si === 0 ? 'or' : '' ?>" style="width:<?= $mx > 0 ? max(2, (int) round($n / $mx * 100)) : 2 ?>%"></i></span></div><?php endforeach; ?>
</section>
<?php endif; ?>
<?php if (!$cons['none']): ?>
<?= sl_mxSec('Containers', 'All', sl_route('ConsolidationsSea')) ?>
<?php if ($cons['rows']): ?>
<section class="mx-card mx-list">
<?php foreach ($cons['rows'] as $c): ?>
<a class="mx-row" href="<?= h(sl_route('ConsolidationDetail', ['id' => $c['id'], 'type' => 'sea'] + ($c['stage'] <= 2 ? ['plan' => 1] : []))) ?>"><span class="mx-li"><i class="ic i-<?= h($c['icon']) ?>" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($c['code']) ?><?= $c['line'] !== '' ? ' · ' . h($c['line']) : '' ?></b><small><?= h(implode(' · ', array_filter([$lane['from']['city'] . ' → ' . $lane['to']['city'], $c['n'] . ' package' . ($c['n'] === 1 ? '' : 's'), $c['w'], $c['eta'] !== '' ? 'ETA ' . $c['eta'] : 'opened ' . $c['date']]))) ?></small></span><span class="mx-rr"><span class="sl-pill <?= h($c['cls']) ?>"><?= h($c['st']) ?></span></span></a>
<?php endforeach; ?>
</section>
<?php else: ?>
<?= sl_mxEmpty('layers', 'No containers yet', 'Sea consolidations appear here as they are opened.') ?>
<?php endif; ?>
<?php endif; ?>
<?php endif; ?>
<?= sl_mxSec('Shipment tracking', $tracking ? 'Register' : 'Track all', $tracking ? sl_url(['panel' => null, 'cargo' => null]) : sl_url(['panel' => 'tracking', 'page' => null])) ?>
<form method="get" class="mx-srch" role="search"><input type="hidden" name="panel" value="<?= $tracking ? 'tracking' : 'tower' ?>"><label><i class="ic i-search" aria-hidden="true"></i><input type="search" name="q" value="<?= h($d['q']) ?>" aria-label="Tracking number or customer" placeholder="Tracking number or customer" enterkeyhint="search"></label></form>
<?php if ($shown): ?>
<section class="nb-tks">
<?php foreach ($shown as $r): ?>
<a class="nb-tk<?= (int) $r['id'] === (int) $t['selected'] ? ' on' : '' ?>" href="<?= h(sl_url(['cargo' => $r['id']])) ?>#transit"><span class="nb-tkh"><b class="mono"><?= h($r['trk']) ?></b><span class="sl-pill <?= h($r['stCls']) ?>"><?= h($r['st']) ?></span></span><span class="nb-lane"><i class="ic ic-sm i-ship" aria-hidden="true"></i></span><span class="nb-tkm"><span><?= h($r['name']) ?></span><span><?= h($r['box'] !== '—' ? $r['box'] : ($r['locker'] !== '' ? 'Locker ' . $r['locker'] : '')) ?></span></span><small><?= h(implode(' · ', array_filter([$r['date'], $r['items'] > 1 ? $r['items'] . ' boxes' : ($r['what'] !== '—' ? mb_strimwidth($r['what'], 0, 24, '…') : '')]))) ?></small></a>
<?php endforeach; ?>
</section>
<?php if ($d['count'] > count($shown)): ?><p class="mx-note">Newest <?= count($shown) ?> of <?= sl_num($d['count']) ?>. <a href="<?= h(sl_url(['panel' => 'tracking', 'page' => null])) ?>">Track all</a> or search to narrow.</p><?php endif; ?>
<?php else: ?>
<?= sl_mxEmpty('ship', $d['q'] !== '' ? 'Nothing matches' : 'No sea packages here yet', $d['q'] !== '' ? 'Try another tracking number or customer.' : '', $d['q'] !== '' ? 'Clear search' : '', sl_url(['q' => null])) ?>
<?php endif; ?>
<section class="mx-card nb-tr" id="transit">
<div class="nb-trh"><b>Live transit</b><span class="nb-badge"><i class="ic ic-sm i-ship" aria-hidden="true"></i> Sea freight</span></div>
<?php if ($v): ?>
<figure class="nb-fig sea"><?= sl_nbCraft('sea', $baysOf['bays'], (int) $baysOf['sel'], $baysOf['bays'] ? 'Container ship: ' . array_sum($baysOf['bays']) . ' packages placed in bays' : 'Container ship with 12 bays') ?><figcaption><span class="nb-dot"></span><?= h($v['st']) ?></figcaption></figure>
<div class="nb-trid"><span class="mx-rm"><b class="mono"><?= h($v['trk']) ?></b><small><?= h($v['courier']) ?><?= !empty($v['con']) ? ' · container ' . h($v['con']['code']) : '' ?></small></span><a class="nb-sb" href="<?= h(sl_route('PackageDetail', ['id' => (int) $v['id']])) ?>">Open shipment</a></div>
<div class="nb-ports"><div><small>Origin office</small><b><?= h($v['office']) ?></b><small>Registered <?= h($v['registered']) ?></small></div><div><small>Destination</small><b><?= h($city ?: 'Not recorded') ?></b><small>ETA <?= h($v['eta']) ?></small></div></div>
<div class="nb-stg"><div class="nb-stgh"><b><?= h($v['st']) ?></b><small>Shipment progress</small></div>
<div class="nb-stgb"><?php foreach ($v['steps'] as $i => $step): ?><span class="<?= $i + 1 < (int) $v['stage'] ? 'done' : ($i + 1 === (int) $v['stage'] ? 'now' : '') ?>" title="<?= h($step) ?>"></span><?php endforeach; ?></div>
<div class="nb-stgl" style="--n:<?= count($v['steps']) ?>"><?php foreach ($v['steps'] as $i => $step): ?><small class="<?= $i + 1 === (int) $v['stage'] ? 'on' : '' ?>"><?= h($step) ?></small><?php endforeach; ?></div></div>
<?php if ($v['events']): ?><div class="nb-ev"><?php foreach (array_slice($v['events'], 0, 4) as $e): ?><div><b><?= h($e['t']) ?></b><small><?= h($e['s']) ?></small></div><?php endforeach; ?></div><?php else: ?><p class="mx-note">Awaiting the first tracking scan.</p><?php endif; ?>
<?php if (!empty($v['con'])): ?><a class="nb-lnk" href="<?= h(sl_route('ConsolidationDetail', ['id' => (int) $v['con']['id'], 'type' => 'sea', 'plan' => 1])) ?>">Load plan of <?= h($v['con']['code']) ?><i class="ic ic-sm i-right" aria-hidden="true"></i></a><?php endif; ?>
<?php else: ?>
<p class="mx-note"><?= $d['rows'] ? ($d['can']['view'] ? 'Select a shipment above to see its transit history.' : 'Shipment details require package-detail access.') : 'No packages match this view yet.' ?></p>
<?php endif; ?>
</section>
<?php if ($ops): ?>
<?= sl_mxSec('Operations · air and sea') ?>
<p class="mx-note">The live pipeline for both modes, side by side.</p>
<?php foreach ($ops as $key => $o): ?>
<section class="mx-card nb-mode">
<header><span class="mx-li"><i class="ic <?= h($o['icon']) ?>" aria-hidden="true"></i></span><b><?= h($o['label']) ?></b><?= $key === 'sea' ? '<span class="sl-pill plain">This tower</span>' : '<a class="nb-lnk" href="' . h($o['tower']) . '">Control tower<i class="ic ic-sm i-right" aria-hidden="true"></i></a>' ?></header>
<div class="nb-mst"><div><small>Open now</small><b><?= sl_num($o['open']) ?></b></div><div><small>This month</small><b><?= sl_num($o['month']) ?></b></div><div><small>Awaiting payment</small><b><?= $o['attn'] ? '<span class="nb-r">' . sl_num($o['attn']) . '</span>' : '0' ?></b></div><?php if ($o['revenue'] !== ''): ?><div><small>Revenue (month)</small><b><?= h($o['revenue']) ?></b></div><?php endif; ?></div>
<div class="nb-pipes"><?php foreach ($o['pipe'] as $p2): ?><a class="nb-pipe" href="<?= h($o['href'] . '?filter=' . $p2['f']) ?>"><span><?= h($p2['label']) ?></span><span class="mx-trk"><i class="<?= $key === 'sea' ? 'or' : '' ?>" style="width:<?= max(2, (int) $p2['pct']) ?>%"></i></span><b><?= sl_num($p2['n']) ?></b></a><?php endforeach; ?></div>
<?php if ($o['statuses']): ?><div class="nb-chs"><?php foreach ($o['statuses'] as $s): ?><span class="sl-pill plain"><?= h(ucfirst($s['label'])) ?> · <?= sl_num($s['n']) ?></span><?php endforeach; ?></div><?php endif; ?>
</section>
<?php endforeach; ?>
<?php endif; ?>
<div class="mx-btns"><?php if ($d['canAdd']): ?><a class="mx-btn" href="<?= h(sl_route('NewPackage')) ?>">New package</a><?php endif; ?><a class="mx-btn sec" href="<?= h(sl_url(['export' => 'csv'])) ?>">Export CSV</a></div>
<?= sl_nbMore('Sea control tower') ?>
</main>
