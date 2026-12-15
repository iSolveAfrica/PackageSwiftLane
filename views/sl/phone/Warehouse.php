<?php
/**
 * M-Warehouse: the hand-over figures, then the parcels ready to hand over (tap one for its details), then the counter actions. Same $d as the web page
 * (views/sl/data/warehouse.php sl_warehouseData). Receive posts to ajax/sl/warehouse_ajax.php (op=receive, tracking, bay),
 * like the web scan box. The design's per-office tabs are left out: bays are not recorded per office.
 */
require_once CDP_ROOT . '/helpers/sl_mx.php';
$slPhone['nav'] = 'staff';
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-ph-wh.css')) ?>">
<?= sl_phoneTop('Warehouse', $d['lede'], ['back' => 'menu.php'], sl_phoneIcon('search', 'Locker search', sl_route('LockerSearch'))) ?>
<main class="mx-body">
<?php $S = $d['stats']; ?>
<section class="mx-k c2">
<?= sl_mxKpi('box', 'Ready to hand over', sl_num($S['ready']), sl_num($S['customers']) . ' customers') ?>
<?= sl_mxKpi('clock', 'Past waiting period', sl_num($S['past']), 'over ' . (int) $S['waitDays'] . ' days', $S['past'] ? 'down' : '') ?>
<?= sl_mxKpi('hourglass', 'Waiting 7–' . (int) $S['waitDays'] . ' days', sl_num($S['week']), $S['week'] ? 'remind soon' : '', $S['week'] ? 'warn' : '') ?>
<?= sl_mxKpi('receipt', 'Awaiting clearance', sl_num($S['clearance']), 'not paid yet') ?>
</section>
<?= sl_mxSec('Ready for hand over', $d['count'] > 0 && $d['canHand'] ? 'Hand out' : '', sl_route('WarehouseDelivery')) ?>
<form method="get" class="mx-srch" role="search"><label><i class="ic i-search" aria-hidden="true"></i><input type="search" name="q" value="<?= h($d['q']) ?>" aria-label="Find a parcel" placeholder="Name, locker, phone or tracking" enterkeyhint="search"></label></form>
<?php if ($d['rows']): ?>
<section class="mx-card mx-list">
<?php foreach ($d['rows'] as $r): ?>
<a class="mx-row" href="<?= h($r['href']) ?>"><span class="mx-ava"><?= h($r['ini']) ?></span><span class="mx-rm"><b><?= h($r['cust']) ?></b><small><?= h($r['id']) ?> · bay <?= h($r['bay']) ?> · <?= h($r['days']) ?></small></span><span class="mx-rr"><span class="sl-pill <?= !$r['cleared'] ? 'pending' : ($r['verified'] ? 'delivered' : ($r['dn'] >= 7 ? 'overdue' : 'sorting')) ?>"><?= h(!$r['cleared'] ? 'Awaiting clearance' : ($r['verified'] ? 'Verified' : $r['code'])) ?></span></span></a>
<?php endforeach; ?>
</section>
<?php if ($d['count'] > $d['per']): $pages = (int) ceil($d['count'] / $d['per']); ?><nav class="wh-pg" aria-label="Pages"><?php if ($d['page'] > 1): ?><a href="<?= h(sl_url(['page' => $d['page'] - 1])) ?>">Previous</a><?php else: ?><span></span><?php endif; ?><span>Page <?= (int) $d['page'] ?> of <?= $pages ?></span><?php if ($d['page'] < $pages): ?><a href="<?= h(sl_url(['page' => $d['page'] + 1])) ?>">Next</a><?php else: ?><span></span><?php endif; ?></nav><?php endif; ?>
<?php else: ?>
<?= sl_mxEmpty('box', $d['q'] !== '' ? 'No parcel matches' : 'Nothing is waiting', $d['q'] !== '' ? '' : 'Parcels ready for pickup show here.') ?>
<?php endif; ?>
</main>

