<?php
/**
 * T-CParcels (my_parcels.php): the customer's parcels and the chosen one beside them (sel = 'a' or 'p' and the order id).
 * $d from my_parcels.php (GET q, filter, page).
 */
include __DIR__ . '/_cust.php';
global $user, $core;
$slPhone['tab'] = 'Parcels';
$uid = (int) $_SESSION['userid'];
$q = (string) $d['q'];
$filter = (string) $d['filter'];
$tabs = ['active' => 'On the way', 'ready' => 'Ready', 'delivered' => 'Delivered', 'all' => 'All'];
$n = [];
foreach ($tabs as $k => $l) $n[$k] = $k === $filter ? (int) $d['count'] : sl_portalCount($uid, $q, $k);
$key = preg_match('/^[ap]\d+$/', (string) ($_GET['sel'] ?? '')) ? (string) $_GET['sel'] : (string) ($d['rows'][0]['key'] ?? '');
$what = sl_cuWhat(array_column($d['rows'], 'key'));
$canShip = $user->cdp_hasPermission('courier_add_client');
$pill = fn(array $r) => stripos($r['st'], 'ready') !== false || in_array($r['st'], ['Delivered', 'Picked up'], true) ? 'delivered' : ($r['cls'] === 'overdue' || stripos($r['st'], 'payment') !== false ? 'overdue' : (in_array($r['cls'], ['sorting', 'pending'], true) ? 'pending' : 'transit'));
$rows = [['icon' => 'plane', 'label' => 'Air only', 'href' => sl_route('AirShipments')], ['icon' => 'ship', 'label' => 'Sea only', 'href' => sl_route('SeaPackages')], ['icon' => 'truck', 'label' => 'Bring parcels to my door', 'href' => sl_route('DeliveryRequest')], ['icon' => 'search', 'label' => 'Track any number', 'href' => sl_route('PublicTracking')], ['icon' => 'image', 'label' => 'Delivery history and proof', 'href' => sl_route('DeliveryDone')]];
sl_phoneSheet('more', 'More actions', implode('', array_map('sl_phoneSheetRow', $rows)));
$sub = array_filter([$n['active'] ? sl_num($n['active']) . ' on the way' : '', $n['ready'] ? sl_num($n['ready']) . ' ready' : '']);
?>
<?= sl_tabletTop('Parcels', $q === '' ? sl_num($n['all']) . ' parcel' . ($n['all'] === 1 ? '' : 's') . ($sub ? ' · ' . implode(', ', $sub) : '') : 'Found for “' . $q . '”', sl_tabletIcon('more', 'More actions', '', 'data-sheet="more" aria-haspopup="dialog"') . ($canShip ? '<a class="tbtn pri" href="courier_add_client.php"><i class="ic i-plus" aria-hidden="true"></i>Ship a parcel</a>' : '')) ?>
<main class="tc fit"><div class="sp2">
<section class="pn tl" aria-label="My parcels" data-tb-part="list"><div class="top"><form method="get" action="my_parcels.php" role="search" data-tb-swap><input type="hidden" name="filter" value="<?= $q === '' && $filter === 'active' ? 'all' : h($filter) ?>"><label class="srch"><i class="ic i-search" aria-hidden="true"></i><input type="search" name="q" value="<?= h($q) ?>" aria-label="Tracking number or shop" placeholder="Tracking number or shop" autocomplete="off" enterkeyhint="search"></label></form>
<nav class="chips" aria-label="Which parcels" data-tb-part="chips"><?php foreach ($tabs as $k => $l): ?><a class="<?= $k === $filter ? 'on' : '' ?>"<?= $k === $filter ? ' aria-current="true"' : '' ?> href="<?= h(sl_url(['filter' => $k, 'page' => null, 'sel' => null], 'my_parcels.php')) ?>" data-tb-swap><?= $l ?><em><?= sl_num($n[$k]) ?></em></a><?php endforeach; ?></nav></div>
<div class="cu-in2" data-tb-part="rows"><div class="rows" data-tb-scroll="rows">
<?php foreach ($d['rows'] as $r): $on = $r['key'] === $key; $t = $what[$r['key']] ?? $r['id']; $s = $r['from'] !== '—' ? $r['from'] : $r['date']; ?>
<a class="lr<?= $on ? ' on' : '' ?>"<?= $on ? ' aria-current="true"' : '' ?> href="<?= h(sl_url(['sel' => $r['key']], 'my_parcels.php')) ?>" data-tb-swap><?= sl_cuArt($t) ?><span class="tx"><b><?= h($t) ?></b><small><?= $t !== $r['id'] ? '<span class="mono">' . h($r['id']) . '</span>' : h($s) ?></small><?php if ($r['postal'] !== ''): ?><small class="mono" style="white-space:normal;overflow-wrap:anywhere">Postal <?= h($r['postal']) ?></small><?php endif; ?><span class="rowx cu-nar"><span class="sl-pill <?= $pill($r) ?>"><?= h($r['st']) ?></span><small><?= h($r['w']) ?></small></span></span><span class="rt cu-wid"><span class="sl-pill <?= $pill($r) ?>"><?= h($r['st']) ?></span><?= $r['w'] !== '—' ? h($r['w']) : h($r['date']) ?></span></a>
<?php endforeach; ?>
<?php if (!$d['rows']): ?><div class="none"><i class="ic i-search" aria-hidden="true"></i><b><?= $q !== '' ? 'No parcel like that' : ($filter === 'all' ? 'No parcels yet' : 'Nothing here now') ?></b><span><?= $q !== '' ? 'Try the shop or the whole number' : '' ?></span><a class="tbtn" href="<?= h($q !== '' ? sl_route('PublicTracking') : ($filter === 'all' ? sl_route('MyAccount') . '#addresses' : 'my_parcels.php?filter=all')) ?>"><?= $q !== '' ? 'Track another number' : ($filter === 'all' ? 'My shipping address' : 'Show all') ?></a></div><?php endif; ?>
</div>
<?= str_replace('"' . sl_self() . '?', '"my_parcels.php?', sl_tabletPager((int) $d['count'], (int) $d['per'], (int) $d['page'])) ?></div>
</section>
<?php include __DIR__ . '/_cust_parcel.php'; ?>
</div></main>
