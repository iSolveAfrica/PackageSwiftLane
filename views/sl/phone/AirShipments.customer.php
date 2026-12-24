<?php
/**
 * M-CShipments "Air parcels" (courier_list.php for a customer, view AirShipments).
 * $d = views/sl/data/shipments.php sl_airShipmentsData() scoped to the signed-in customer (GET q, filter, period, page).
 * Insight line, four tiles (open, delivered, unpaid, consolidations), search, status tabs, period chips, parcel cards, pages.
 */
require_once CDP_ROOT . '/helpers/sl_mx.php';
require_once __DIR__ . '/_pcard.php';
$slPhone['nav'] = 'customer';
$slPhone['tab'] = 'Parcels';
$m = array_column($d['metrics'], 'v', 'label');
$fin = cdp_financeEnabled(); // paid or not is money: gone when finance is switched off
$open = (int) ($m['Open / in progress'] ?? 0);
$delivered = (int) ($m['Delivered'] ?? 0);
$unpaid = (int) ($d['unpaid'] ?? 0);
$consol = (int) ($m['In consolidations'] ?? 0);
$cnt = ['all' => (int) $d['all'], 'open' => $open, 'delivered' => $delivered, 'unpaid' => $unpaid, 'consol' => $consol];
$pages = max(1, (int) ceil($d['count'] / max(1, $d['per'])));
$keep = array_filter(['q' => $d['q'], 'period' => $d['period'] !== 'all' ? $d['period'] : null, 'filter' => $d['filter'] !== 'all' ? $d['filter'] : null]);
$uid = (int) $_SESSION['userid'];
// Honest figures for the tile footers: next landing, delivered this month, money due, the latest consolidation code.
$nextEta = sl_row('SELECT a.order_id, a.order_no, a.order_deli_time, a.is_consolidate FROM cdb_add_order a WHERE a.sender_id = :u AND a.is_deleted = 0 AND a.status_courier NOT IN (8,15,16,21,12) ORDER BY a.order_id DESC', [':u' => $uid]);
$eta = $nextEta ? cdp_getEffectiveEta((int) $nextEta->order_id, $nextEta->order_no, $nextEta->order_deli_time, $nextEta->is_consolidate) : '';
$etaTxt = $eta && $eta !== 'N/A' && strtotime($eta) ? 'Next lands ' . sl_date($eta, 'D j M') : '';
$delMonth = (int) sl_scalar("SELECT COUNT(*) FROM cdb_add_order WHERE sender_id = :u AND is_deleted = 0 AND status_courier IN (8,15) AND order_date >= DATE_FORMAT(CURDATE(), '%Y-%m-01')", [':u' => $uid]);
$due = (float) sl_scalar('SELECT COALESCE(SUM(total_order), 0) FROM cdb_add_order WHERE sender_id = :u AND is_deleted = 0 AND status_invoice IN (2,23) AND status_courier <> 21', [':u' => $uid]);
$lastCon = $consol > 0 ? sl_row('SELECT c.c_prefix, c.c_no FROM cdb_consolidate c INNER JOIN cdb_consolidate_detail x ON x.consolidate_id = c.consolidate_id INNER JOIN cdb_add_order a ON a.order_id = x.order_id WHERE a.sender_id = :u ORDER BY c.consolidate_id DESC', [':u' => $uid]) : null;
$tiles = [
    ['open', 'i-plane', 'Open', $open, 'Open / in progress', $etaTxt !== '' ? ['b1-wn', 'i-clock', $etaTxt] : null, sl_route('AirShipments', ['filter' => 'open'])],
    ['delivered', 'i-check', 'All time', $delivered, 'Delivered', $delMonth > 0 ? ['b1-up', 'i-up', $delMonth . ' this month'] : null, sl_route('AirShipments', ['filter' => 'delivered'])],
    ['unpaid', 'i-receipt', 'Unpaid', $unpaid, 'To pay', $due > 0 ? ['b1-dn', 'i-alert', sl_moneyDue($due)] : null, $unpaid > 0 ? sl_route('AirShipments', ['filter' => 'unpaid']) : sl_route('MyBills')],
    ['consol', 'i-layers', 'Groups', $consol, 'In consolidations', $lastCon ? ['', 'i-box', $lastCon->c_prefix . $lastCon->c_no] : null, sl_route('AirShipments', ['filter' => 'consol'])],
];
if (!$fin) unset($tiles[2]);
$periods = [['all', 'All time'], ['30d', '30 days'], ['7d', '7 days'], ['today', 'Today']];
?>
<?php require_once __DIR__ . '/_ca_more.php'; ?>
<?= sl_caCss() ?>
<?= sl_phoneTop('Air parcels', '', ['back' => sl_route('MyParcels')], sl_phoneIcon('help', 'Get help', 'support.php')) ?>
<main class="mx-body<?= !empty($d['canAdd']) ? ' fabend' : '' ?>">
<div class="b1-ins"><span><i class="ic ic-sm i-plane" aria-hidden="true"></i></span><span><b><?= (int) $d['month'] ?> registered this month</b><?= !$fin ? '' : ($unpaid > 0 ? ' · ' . $unpaid . ' unpaid' : ' · nothing unpaid') ?></span></div>
<section class="b1-tiles">
<?php foreach ($tiles as [$f, $ic, $em, $n, $label, $foot, $href]): ?>
<a class="b1-tile<?= $d['filter'] === $f ? ' on' : '' ?>" href="<?= h($href) ?>"><div class="b1-th"><span><i class="ic <?= h($ic) ?>" aria-hidden="true"></i></span><em><?= h($em) ?><i class="ic ic-sm i-down" aria-hidden="true"></i></em></div><b><?= h(sl_num($n)) ?></b><small><?= h($label) ?></small><div class="b1-tf"><?php if ($foot): ?><span class="<?= h($foot[0]) ?>"><i class="ic ic-sm <?= h($foot[1]) ?>" aria-hidden="true"></i> <?= h($foot[2]) ?></span><?php else: ?><span></span><?php endif; ?><i><i class="ic ic-sm i-right" aria-hidden="true"></i></i></div></a>
<?php endforeach; ?>
</section>
<form method="get" action="<?= h(sl_route('AirShipments')) ?>" role="search" class="mx-formcontents">
<?php if ($d['filter'] !== 'all'): ?><input type="hidden" name="filter" value="<?= h($d['filter']) ?>"><?php endif; ?>
<?php if ($d['period'] !== 'all'): ?><input type="hidden" name="period" value="<?= h($d['period']) ?>"><?php endif; ?>
<div class="mx-srch"><label><i class="ic i-search" aria-hidden="true"></i><input type="search" name="q" value="<?= h($d['q']) ?>" aria-label="Tracking, recipient or sender" placeholder="Tracking, recipient or sender" autocomplete="off" enterkeyhint="search"></label></div>
</form>
<nav class="mx-seg" aria-label="Status"><?php foreach ($d['filters'] as $f): $on = $d['filter'] === $f['f']; ?><a class="<?= $on ? 'on' : '' ?>" href="<?= h(sl_route('AirShipments', array_filter($keep + ['filter' => $f['f'] === 'all' ? null : $f['f']], fn($v) => $v !== null))) ?>"<?= $on ? ' aria-current="page"' : '' ?>><?= h($f['label']) ?><?= isset($cnt[$f['f']]) ? ' ' . sl_num($cnt[$f['f']]) : '' ?></a><?php endforeach; ?></nav>
<nav class="b1-chips" aria-label="Period"><?php foreach ($periods as [$pv, $pl]): $on = $d['period'] === $pv; ?><a class="<?= $on ? 'on' : '' ?>" href="<?= h(sl_route('AirShipments', array_filter($keep + ['period' => $pv === 'all' ? null : $pv], fn($v) => $v !== null))) ?>"<?= $on ? ' aria-current="page"' : '' ?>><?= h($pl) ?></a><?php endforeach; ?></nav>
<?php foreach (sl_custParcels(array_map(fn($r) => 'a' . (int) $r['id'], $d['rows'])) as $r) echo sl_custParcel($r); ?>
<?php if (!$d['rows']): ?>
<?= sl_mxEmpty('plane', $d['q'] !== '' ? 'No matching parcels' : 'No air parcels yet', $d['q'] !== '' ? 'Try another tracking number, recipient or sender.' : 'Your air parcels appear here as soon as one is registered for you.', !empty($d['canAdd']) ? 'New shipment' : '', 'courier_add_client.php') ?>
<?php else: ?>
<div class="b1-pg"><span><?= h(sl_num($d['count'])) ?> parcel<?= (int) $d['count'] === 1 ? '' : 's' ?> · <?= (int) $d['per'] ?> per page</span><div><?php for ($pg = max(1, $d['page'] - 2); $pg <= min($pages, $d['page'] + 2); $pg++): ?><a class="<?= $pg === (int) $d['page'] ? 'on' : '' ?>" href="<?= h(sl_url(['page' => $pg])) ?>" aria-label="Page <?= $pg ?>"<?= $pg === (int) $d['page'] ? ' aria-current="page"' : '' ?>><?= $pg ?></a><?php endfor; ?></div></div>
<?php endif; ?>
</main>
<?php if (!empty($d['canAdd'])): ?><a class="mx-fab" href="courier_add_client.php" aria-label="New shipment"><i class="ic i-plus" aria-hidden="true"></i></a><?php endif; ?>
