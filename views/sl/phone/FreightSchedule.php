<?php
/**
 * M-FrSched: departures and arrivals on a phone. Same $d as the web page (sl_freightScheduleData); the segments
 * are the web page's ?mode=air|sea, a row opens ?id= (the departure's details, as on the web page).
 */
require_once __DIR__ . '/_e.php';
$slPhone['nav'] = 'staff'; $slPhone['tab'] = 'Menu';
$sel = (int) ($_GET['id'] ?? 0);
$cur = $sel ? ($d['d'] ?? null) : null;
$grp = ['arr' => [], 'dep' => [], 'sea' => []];
foreach ((array) ($d['rows'] ?? []) as $r) {
    if ($r['status'] === 'cancelled') continue;
    $grp[$r['mode'] === 'sea' ? 'sea' : (in_array($r['status'], ['in_transit', 'arrived'], true) || ($r['status'] === 'delayed' && $r['left']) ? 'arr' : 'dep')][] = $r;
}
if (!sl_moduleEnabled('sea')) unset($grp['sea']);
$show = isset($grp[$_GET['show'] ?? '']) ? (string) $_GET['show'] : (!$grp['arr'] && $grp['dep'] ? 'dep' : 'arr');
$awb = [];
if (!empty($d['ready']) && sl_tableExists('cdb_waybills')) foreach (sl_rows("SELECT schedule_id, waybill_no FROM cdb_waybills WHERE kind = 'master' AND schedule_id > 0 ORDER BY id") as $w) $awb[(int) $w->schedule_id] = $w->waybill_no;
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-ph-desk.css')) ?>">
<?= sl_eTop($cur ? $cur['n'] : 'Departures & arrivals', '', $cur ? sl_url(['id' => null]) : sl_route('FreightHub'), [['icon' => 'file', 'label' => 'Waybills and manifests', 'href' => sl_route('Waybills')], ['icon' => 'users', 'label' => 'Freight partners', 'href' => sl_route('FreightPartners')]]) ?>
<main class="mx-body">
<?php if (empty($d['ready'])): ?>
<?= sl_phoneState('calendar', 'The schedule is not set up', 'Ask an administrator to switch it on.') ?>
<?php elseif ($cur): ?>
<section class="mx-hero"><div class="mx-hk"><?= h($cur['route']) ?><span class="mx-tag"><?= h($cur['st']) ?></span></div><b class="mx-hv"><?= h($cur['eta']) ?></b><small>Predicted arrival · carrier said <?= h($cur['eta0']) ?></small></section>
<section class="mx-card mx-kv"><div><span><i class="ic ic-sm i-plane" aria-hidden="true"></i>Departs</span><b><?= h($cur['dep']) ?></b></div><div><span><i class="ic ic-sm i-clock" aria-hidden="true"></i>Cut-off</span><b><?= h($cur['cut']) ?></b></div><div><span><i class="ic ic-sm i-box" aria-hidden="true"></i>Space booked</span><b><?= h($cur['fill']) ?></b></div><div><span><i class="ic ic-sm i-layers" aria-hidden="true"></i>Consolidations</span><b><?= h($cur['cons']) ?></b></div></section>
<div class="mx-ban info"><i class="ic ic-sm i-ai" aria-hidden="true"></i><span><?= h($cur['hist']) ?></span></div>
<?php if ($cur['notes'] !== ''): ?><section class="mx-card mx-form"><p class="pd-note" style="margin:0;white-space:pre-line"><?= h($cur['notes']) ?></p></section><?php endif; ?>
<div class="mx-btns"><a class="mx-btn" href="<?= h($cur['consHref']) ?>">Open consolidations</a><a class="mx-btn sec" href="<?= h(sl_route('Waybills', ['schedule' => $cur['id']])) ?>">Waybills for this departure</a></div>
<?php else: ?>
<?= sl_eSeg(array_map(fn($k) => [['arr' => 'Arrivals', 'dep' => 'Departures', 'sea' => 'Sea'][$k] . ' ' . count($grp[$k]), sl_url(['show' => $k, 'mode' => null]), $show === $k], array_keys($grp))) ?>
<?php if ($grp[$show]): ?>
<section class="mx-card mx-list"><?php foreach ($grp[$show] as $r): ?><a class="mx-row" href="<?= h($r['href']) ?>"><span class="mx-li"><i class="ic <?= h($r['icon']) ?>" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($r['n'] . ' · ' . $r['route']) ?></b><small><?= $show === 'dep' ? 'Leaves ' . h($r['dep']) . ' · cut-off ' . h($r['cut']) : ($r['status'] === 'arrived' ? 'Landed ' : 'Lands ') . h($r['eta']) ?></small><small<?= isset($awb[$r['id']]) ? ' class="mono"' : '' ?>><?= h(isset($awb[$r['id']]) ? 'AWB ' . $awb[$r['id']] : $r['fill'] . ' booked') ?></small></span><span class="mx-rr"><span class="sl-pill <?= h($r['pc']) ?>"><?= h($r['st']) ?></span></span></a><?php endforeach; ?></section>
<?php else: ?><?= sl_phoneState($show === 'sea' ? 'ship' : 'plane', ['arr' => 'Nothing is landing', 'dep' => 'Nothing is leaving', 'sea' => 'Nothing at sea'][$show], 'Flights and sailings on the schedule show up here.', [['Open the freight hub', sl_route('FreightHub'), 1]]) ?><?php endif; ?>
<div class="mx-ban info"><i class="ic ic-sm i-ai" aria-hidden="true"></i><span>Arrival times are predicted from the carrier's ETA and how late this route has been on its last trips.</span></div>
<?php endif; ?>
</main>
