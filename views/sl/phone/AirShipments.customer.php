<?php
/**
 * M-CShipments "My Shipments" (courier_list.php for a customer, view AirShipments).
 * $d = views/sl/data/shipments.php sl_airShipmentsData() scoped to the signed-in customer (GET q, filter, period, page).
 * Insight line, four tiles (open, delivered, unpaid, consolidations), search, status tabs, period chips, parcel cards, pages.
 */
require_once CDP_ROOT . '/helpers/sl_mx.php';
$slPhone['nav'] = 'customer';
$slPhone['tab'] = 'Parcels';
$m = array_column($d['metrics'], 'v', 'label');
$fin = cdp_financeEnabled(); // paid or not is money: gone when finance is switched off
if (!$fin) { foreach ($d['rows'] as &$r) { $r['pay'] = ''; $r['acts'] = array_filter($r['acts'], fn($a) => $a['label'] !== 'Pay now'); } unset($r); }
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
    ['unpaid', 'i-receipt', 'Unpaid', $unpaid, 'Awaiting payment', $due > 0 ? ['b1-dn', 'i-alert', sl_money($due) . ' due'] : null, $unpaid > 0 ? sl_route('AirShipments', ['filter' => 'unpaid']) : sl_route('MyBills')],
    ['consol', 'i-layers', 'Groups', $consol, 'In consolidations', $lastCon ? ['', 'i-box', $lastCon->c_prefix . $lastCon->c_no] : null, sl_route('AirShipments', ['filter' => 'consol'])],
];
if (!$fin) unset($tiles[2]);
$periods = [['all', 'All time'], ['30d', '30 days'], ['7d', '7 days'], ['today', 'Today']];
// Words and progress of the customer journey (helpers/sl_auth.php), not the staff status names.
$isDone = fn(array $r): bool => in_array((int) $r['stId'], [8, 15], true);
$isReady = fn(array $r): bool => in_array((int) $r['stId'], [6, 32], true);
$isNew = fn(array $r): bool => in_array('Awaiting acceptance', $r['badges'], true) && in_array((int) $r['stId'], [1, 11, 14], true);
$stCls = function (array $r) use ($isDone, $isReady, $isNew): string {
    if (in_array((int) $r['stId'], [12, 16, 21, 25, 28, 29], true) || ($r['pay'] === 'Unpaid' && !$isDone($r))) return 'bad';
    if ($isDone($r) || $isReady($r)) return 'ok';
    return $isNew($r) || in_array($r['stCls'], ['pending', 'sorting'], true) ? 'gr' : '';
};
?>
<?php require_once __DIR__ . '/_ca_more.php'; ?>
<?= sl_caCss() ?>
<?= sl_phoneTop('My Shipments', '', ['back' => sl_route('MyParcels')], sl_phoneIcon('help', 'Get help', 'support.php')) ?>
<main class="mx-body">
<div class="b1-ins"><span><i class="ic ic-sm i-spark" aria-hidden="true"></i></span><span><b><?= (int) $d['month'] ?> registered this month</b><?= !$fin ? '' : ($unpaid > 0 ? ' · ' . $unpaid . ' unpaid' : ' · nothing unpaid') ?></span></div>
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
<?php foreach ($d['rows'] as $r): $done = $isDone($r); $rdy = $isReady($r); $p = sl_customerProgress((int) $r['stId']); $cls = $stCls($r); $booking = $isNew($r); $r['st'] = sl_customerStatus((int) $r['stId'], $r['st'])['label'];
    $tags = $booking ? $r['badges'] : array_filter($r['badges'], fn($b) => $b !== 'Awaiting acceptance');
    $view = sl_route('ShipmentDetail', ['id' => $r['id']]); $journey = $view . '&journey=1';
    $payHref = ''; foreach ($r['acts'] as $a) { if ($a['label'] === 'Pay now') $payHref = $a['href']; } ?>
<div class="b1-pc<?= $r['dg'] ? ' is-dg' : '' ?>"><a class="b1-pch" href="<?= h($view) ?>"><span class="b1-pi"><i class="ic <?= $done ? 'i-check' : ($p >= 60 ? 'i-plane' : 'i-box') ?>" aria-hidden="true"></i></span><div><b><?= h($r['track']) ?><?= $r['name'] !== '' && !str_ends_with($r['name'], '(self)') ? ' · ' . h($r['name']) : '' ?></b><small class="mono"><?= $r['orig'] !== '' ? 'Postal ' . h($r['orig']) . ' · ' : ($booking ? 'Booked by you · ' : '') ?><?= h($r['date']) ?></small><small><?= h(implode(' · ', array_filter([$r['kg'] !== '—' ? $r['kg'] : '', $booking ? 'waiting for us to accept' : ($r['dest'] !== '—' ? 'to ' . $r['dest'] : '')]))) ?></small></div><span class="b1-st <?= h($cls) ?>"><?= h($r['pay'] === 'Unpaid' && !$done ? 'Unpaid' : ($booking ? 'New' : ucfirst(strtolower($r['st'])))) ?></span></a>
<div class="b1-tags"><span class="b1-tag air">Air</span><?php foreach ($tags as $b): ?><span class="b1-tag <?= $b === 'Awaiting acceptance' ? 'warn' : ($b === 'Dangerous goods' ? 'bad' : '') ?>"><?= h(str_starts_with($b, 'Consolidated ') ? 'In ' . substr($b, 13) : $b) ?></span><?php endforeach; ?></div>
<div class="b1-pbar" role="img" aria-label="<?= $p ?>% of the way"><i class="<?= $done ? 'ok' : ($cls === 'bad' ? 'amb' : '') ?>" style="width:<?= $p ?>%"></i></div>
<div class="b1-pf"><span><?= h($r['pay'] === 'Unpaid' && !$done ? $r['total'] . ' to pay' : ($booking ? 'We confirm within 1 working day' : ($done ? 'Delivered' : ($r['pay'] === 'Paid' ? 'Paid ' . $r['total'] : $r['pay'])))) ?></span><?php if ($payHref !== ''): ?><a class="amb" href="<?= h($payHref) ?>">Pay now<i class="ic ic-sm i-right" aria-hidden="true"></i></a><?php elseif ($rdy): ?><a href="<?= h(sl_route('PickupCodes')) ?>">Pickup code<i class="ic ic-sm i-right" aria-hidden="true"></i></a><?php elseif ($booking): ?><a href="<?= h($view) ?>">View<i class="ic ic-sm i-right" aria-hidden="true"></i></a><?php else: ?><a href="<?= h($journey) ?>">View journey<i class="ic ic-sm i-right" aria-hidden="true"></i></a><?php endif; ?></div></div>
<?php endforeach; ?>
<?php if (!$d['rows']): ?>
<?= sl_mxEmpty('plane', $d['q'] !== '' ? 'No matching shipments' : 'No air shipments yet', $d['q'] !== '' ? 'Try another tracking number, recipient or sender.' : 'Your air shipments appear here as soon as one is registered for you.', !empty($d['canAdd']) ? 'New shipment' : '', 'courier_add_client.php') ?>
<?php else: ?>
<div class="b1-pg"><span><?= h(sl_num($d['count'])) ?> shipment<?= (int) $d['count'] === 1 ? '' : 's' ?> · <?= (int) $d['per'] ?> per page</span><div><?php for ($pg = max(1, $d['page'] - 2); $pg <= min($pages, $d['page'] + 2); $pg++): ?><a class="<?= $pg === (int) $d['page'] ? 'on' : '' ?>" href="<?= h(sl_url(['page' => $pg])) ?>" aria-label="Page <?= $pg ?>"<?= $pg === (int) $d['page'] ? ' aria-current="page"' : '' ?>><?= $pg ?></a><?php endfor; ?></div></div>
<?php endif; ?>
</main>
<?php if (!empty($d['canAdd'])): ?><a class="mx-fab" href="courier_add_client.php" aria-label="New shipment"><i class="ic i-plus" aria-hidden="true"></i></a><?php endif; ?>
