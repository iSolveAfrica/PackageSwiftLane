<?php
/**
 * M-Warehouse: what is ready, the counts, where parcels stand (by bay), the counter actions, then the ready list.
 * Same $d as the web page (views/sl/data/warehouse.php sl_warehouseData); bays are counted from the same module's
 * sl_whReady(). The design's per-office tabs and "space used" are left out: bays have no office and no capacity.
 */
require_once __DIR__ . '/_e.php';
$slPhone['nav'] = 'staff'; $slPhone['tab'] = 'Menu';
$S = $d['stats'];
$bays = [];
foreach (sl_whRowsOut(sl_whReady('', [], 500)) as $r) { $b = $r['bay'] === '—' ? 'No bay yet' : 'Bay ' . $r['bay']; $bays[$b] = ($bays[$b] ?? 0) + 1; }
arsort($bays);
$inBays = max(1, array_sum($bays));
$acts = array_filter([
    $user->cdp_hasPermission(['package_intake', 'add_package']) ? ['scan', 'Receive', sl_route('PackageIntake')] : null,
    $d['canHand'] ? ['key', 'Hand out', sl_route('WarehouseDelivery')] : null,
    $user->cdp_hasPermission(['view_warehouse_pickups', 'view_warehouse_delivery']) ? ['truck', 'Pickups', sl_route('WarehousePickups')] : null,
    $user->cdp_hasPermission('print_label') ? ['print', 'Labels', sl_route('LabelStudio')] : null,
]);
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-ph-wh.css')) ?>">
<?= sl_eTop('Warehouse', '', 'menu.php', array_filter([['icon' => 'scan', 'label' => 'Scan', 'href' => 'scan.php'], ['icon' => 'check', 'label' => 'Ready to hand over', 'href' => 'handover_ready.php'],
    $user->cdp_hasPermission(['print_label', 'print_package']) ? ['icon' => 'print', 'label' => 'Print jobs', 'href' => 'print_jobs.php'] : null, ['icon' => 'key', 'label' => 'Locker search', 'href' => sl_route('LockerSearch')]])) ?>
<main class="mx-body">
<a class="mx-card mx-row" href="<?= $d['canHand'] ? h(sl_route('WarehouseDelivery')) : '#ready' ?>"><span class="mx-li"><i class="ic i-key" aria-hidden="true"></i></span><span class="mx-rm"><b>Ready to hand over</b><small><?= sl_num(max(0, $S['ready'] - $S['clearance'])) ?> cleared to go · <?= sl_num($S['past']) ?> past the waiting period</small></span><i class="ic ic-sm i-right mx-ch" aria-hidden="true"></i></a>
<section class="mx-k c2">
<?= sl_eKpi('warehouse', 'On shelves', sl_num($S['ready']), ['note' => sl_num($S['customers']) . ' customer' . ((int) $S['customers'] === 1 ? '' : 's')]) ?>
<?= sl_eKpi('clock', 'Over ' . (int) $S['waitDays'] . ' days', sl_num($S['past']), ['note' => 'past the waiting period', 'tone' => $S['past'] ? 'down' : '']) ?>
<?= sl_eKpi('hourglass', '7 to ' . (int) $S['waitDays'] . ' days', sl_num($S['week']), ['note' => $S['week'] ? 'remind soon' : 'nobody to remind', 'tone' => $S['week'] ? 'warn' : '']) ?>
<?= sl_eKpi('receipt', 'Not cleared', sl_num($S['clearance']), ['note' => 'waiting for payment', 'tone' => $S['clearance'] ? 'warn' : '']) ?>
</section>
<?php if ($bays): ?>
<?= sl_mxSec('Parcels by bay') ?>
<section class="mx-card mx-mts"><?php foreach (array_slice($bays, 0, 6, true) as $b => $n): $p = (int) round($n / $inBays * 100); ?><div class="mx-mt"><div><span><?= h($b) ?></span><b><?= sl_num($n) ?> · <?= $p ?>%</b></div><span class="mx-trk"><i class="<?= $b === 'No bay yet' ? 'warn' : '' ?>" style="width:<?= max(2, $p) ?>%"></i></span></div><?php endforeach; ?></section>
<?php endif; ?>
<?php if ($acts): ?><section class="mx-act c<?= max(3, count($acts)) ?>"><?php foreach ($acts as [$i, $l, $u]): ?><a href="<?= h($u) ?>"><span><i class="ic i-<?= $i ?>" aria-hidden="true"></i></span><small><?= $l ?></small></a><?php endforeach; ?></section><?php endif; ?>
<div id="ready"></div>
<?= sl_mxSec('Ready for hand over', $d['count'] > 0 && $d['canHand'] ? 'Hand out' : '', sl_route('WarehouseDelivery')) ?>
<form method="get" class="mx-srch" role="search"><label><i class="ic i-search" aria-hidden="true"></i><input type="search" name="q" value="<?= h($d['q']) ?>" aria-label="Find a parcel" placeholder="Name, locker, phone or tracking" enterkeyhint="search"></label></form>
<?php if ($d['rows']): ?>
<section class="mx-card mx-list">
<?php foreach ($d['rows'] as $r): ?>
<a class="mx-row" href="<?= h($r['href']) ?>"><span class="mx-ava"><?= h($r['ini']) ?></span><span class="mx-rm"><b><?= h($r['cust']) ?></b><small><?= h($r['id']) ?><?= $r['bay'] === '—' ? '' : ' · bay ' . h($r['bay']) ?> · <?= h($r['days']) ?></small></span><span class="mx-rr"><span class="sl-pill <?= !$r['cleared'] ? 'pending' : ($r['verified'] ? 'delivered' : ($r['dn'] >= 7 ? 'overdue' : 'sorting')) ?>"><?= h(!$r['cleared'] ? 'Awaiting clearance' : ($r['verified'] ? 'Verified' : $r['code'])) ?></span></span></a>
<?php endforeach; ?>
</section>
<?= sl_ePager((int) $d['count'], (int) $d['per'], (int) $d['page']) ?>
<?php else: ?>
<?= sl_phoneState('box', $d['q'] !== '' ? 'No parcel matches' : 'Nothing is waiting', $d['q'] !== '' ? 'Try a locker number, phone or tracking number.' : 'Parcels ready for pickup show here.', $d['q'] !== '' ? [['Show all', sl_route('Warehouse'), 1]] : []) ?>
<?php endif; ?>
</main>

