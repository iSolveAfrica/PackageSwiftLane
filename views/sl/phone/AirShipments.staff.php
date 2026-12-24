<?php
/**
 * M-Air: Air shipments on a staff phone. $d = views/sl/data/shipments.php sl_airShipmentsData() (GET q, filter, status, page).
 * Tap and hold a card (or "Select several") picks shipments for one status change or one rider:
 * ajax/sl/shipment_action_ajax.php op=status_bulk | driver, the web list's own bulk forms.
 */
require_once __DIR__ . '/_e.php';
require_once CDP_ROOT . '/views/sl/data/track_console.php';
$slPhone['tab'] = 'Queue';
$slPhone['scripts'][] = 'dataJs/sl/phone/pick_cards.js';
$scope = sl_opsScope('a');
$base = "cdb_add_order a WHERE a.is_deleted = 0 AND a.status_courier <> 14 $scope";
$n = sl_row("SELECT SUM(a.status_courier IN (1,2,4,10)) AS warehouse, SUM(a.status_courier IN (3,5,7,13,28,29,30)) AS transit, SUM(a.status_courier IN (6,32)) AS ready FROM $base");
// Parcels inside consolidations due in Accra today (their estimated arrival date).
$land = sl_rows("SELECT CONCAT(c.c_prefix, c.c_no) AS code, COUNT(*) AS n FROM cdb_consolidate c JOIN cdb_consolidate_detail x ON x.consolidate_id = c.consolidate_id JOIN cdb_add_order a ON a.order_id = x.order_id WHERE a.is_deleted = 0 AND c.estimated_eta = CURDATE() AND c.status_courier NOT IN (8,15,21) $scope GROUP BY c.consolidate_id, c.c_prefix, c.c_no");
$landN = array_sum(array_map(fn($r) => (int) $r->n, $land));
$money = cdp_financeEnabled() && (!function_exists('cdp_canViewMoney') || cdp_canViewMoney($user, 'dashboard'));
$due = $money ? (float) sl_scalar("SELECT COALESCE(SUM(a.total_order),0) FROM $base AND a.status_invoice IN (2,23) AND a.status_courier <> 21") : 0;
$m = array_column($d['metrics'], 'v', 'label');
$url = fn(string $f) => sl_route('AirShipments', array_filter(['q' => $d['q'], 'status' => $d['status'] ?: null, 'period' => $d['period'] !== 'all' ? $d['period'] : null, 'driver' => $d['driver'] ?: null, 'goods' => $d['goods'] ?: null, 'filter' => $f !== 'all' ? $f : null]));
// One row for the stages of a parcel; the other lists wait behind the filter button.
$tabs = $lists = [];
foreach ([['all', 'All', $d['all']], ['warehouse', 'At warehouse', $n->warehouse ?? 0], ['transit', 'In flight', $n->transit ?? 0], ['customs', 'Customs', $d['customs']], ['ready', 'Ready', $n->ready ?? 0], ['delivered', 'Delivered', null],
    ['open', 'Open', $m['Open / in progress'] ?? 0], ['unpaid', 'Unpaid', $d['unpaid']], ['consol', 'Consolidated', $m['In consolidations'] ?? 0], ['pickup', 'Pick-ups', null], ['nocarrier', 'No carrier number', $d['noCarrier']]] as [$f, $l, $c]) {
    if ($f === 'unpaid' && !cdp_financeEnabled()) continue;
    if ($f === 'nocarrier' && !$c && $d['filter'] !== $f) continue;
    $lists[$f === 'all' ? '' : $f] = $l . ($c !== null ? ' (' . sl_num($c) . ')' : '');
    if (in_array($f, ['all', 'warehouse', 'transit', 'customs', 'ready', 'delivered'], true)) $tabs[] = [$l . ($c !== null ? ' ' . sl_num($c) : ''), $url($f), $d['filter'] === $f];
}
$on = (int) ($d['goods'] !== '') + (int) ($d['status'] > 0) + (int) ($d['driver'] > 0) + (int) ($d['period'] !== 'all') + (int) !in_array($d['filter'], ['all', 'warehouse', 'transit', 'customs', 'ready', 'delivered'], true);
sl_spFilterSheet('air-flt', 'Filter the shipments', sl_route('AirShipments'), ['q' => $d['q']],
    sl_spChoice('Show', 'filter', $lists, $d['filter'] === 'all' ? '' : $d['filter'])
    . sl_spChoice('Status', 'status', ['' => 'Every status'] + array_column(array_map(fn($s) => [(int) $s->id, sl_eSt((string) $s->mod_style)], $d['statuses']), 1, 0), $d['status'] ? (string) $d['status'] : '')
    . sl_spChoice('Rider', 'driver', ['' => 'Every rider'] + array_column(array_map(fn($r) => [(int) $r->id, trim($r->fname . ' ' . $r->lname)], $d['drivers']), 1, 0), $d['driver'] ? (string) $d['driver'] : '')
    . sl_spChoice('Goods', 'goods', $d['goodsTabs'], $d['goods']), sl_route('AirShipments', array_filter(['q' => $d['q']])));
$lane = sl_tcLanes()['air'];
$sum = fn($t) => (float) preg_replace('/[^0-9.]/', '', (string) $t); // money is always printed 1,234.56
$canPick = $d['canSelect'] && ($d['canStatus'] || $d['canAssign']);
$pickable = $canPick && array_filter($d['rows'], fn($r) => $r['selectable']);
?>
<?= sl_eCss() . sl_phoneTop('Air shipments', '', null, ($d['canAdd'] ? sl_phoneIcon('plus', 'New shipment', sl_route('NewShipment')) : '') . sl_phoneIcon('bell', 'Notifications', sl_route('Notifications'), (int) sl_scalar('SELECT COUNT(*) FROM cdb_notifications_users JOIN cdb_notifications USING (notification_id) WHERE cdb_notifications_users.user_id = :u AND notification_read = 0', [':u' => (int) $_SESSION['userid']]))) ?>
<main class="mx-body">
<section class="mx-k c2">
<?= sl_eKpi('plane', 'Lands today', sl_num($landN), ['note' => $land ? $land[0]->code . (count($land) > 1 ? ' and ' . (count($land) - 1) . ' more' : '') : 'no consolidation due', 'href' => sl_route('Consolidations', ['mode' => 'air'])]) ?>
<?php if (cdp_financeEnabled()): ?><?= sl_eKpi('receipt', 'Unpaid', sl_num($d['unpaid']), ['note' => $money && $due > 0 ? sl_money($due) : 'awaiting payment', 'tone' => $d['unpaid'] ? 'warn' : '', 'href' => sl_route('AirShipments', ['filter' => 'unpaid']), 'spark' => sl_eDays("$base AND a.status_invoice IN (2,23) AND a.status_courier <> 21", 'a.order_date')]) ?><?php endif; ?>
</section>
<form method="get" action="<?= h(sl_route('AirShipments')) ?>" role="search" class="mx-srch"><?php if ($d['filter'] !== 'all'): ?><input type="hidden" name="filter" value="<?= h($d['filter']) ?>"><?php endif; ?><?php foreach (['goods', 'status', 'driver', 'period'] as $k) if (!in_array($d[$k], ['', 0, 'all'], true)): ?><input type="hidden" name="<?= $k ?>" value="<?= h((string) $d[$k]) ?>"><?php endif; ?><label><i class="ic i-search" aria-hidden="true"></i><input type="search" name="q" value="<?= h($d['q']) ?>" aria-label="Tracking, AWB, name or locker" placeholder="Tracking or name" autocomplete="off" enterkeyhint="search"></label><?php if ($user->cdp_hasPermission(['package_intake', 'add_package'])): ?><a class="mx-ib" href="<?= h(sl_route('PackageIntake')) ?>" aria-label="Scan"><i class="ic i-scan" aria-hidden="true"></i></a><?php endif; ?><?= sl_spFilter('air-flt', $on) ?></form>
<?= sl_eSeg($tabs) ?>
<?php if ($d['rows']): ?>
<section class="sh-list" id="e-cards"<?= $pickable ? ' data-pick-cards' : '' ?>>
<?php foreach ($d['rows'] as $r):
    $st = (int) $r['stId'];
    echo sl_eCard(['href' => sl_route('ShipmentDetail', ['id' => $r['id']]), 'icon' => 'plane', 'trk' => $r['track'], 'name' => $r['name'], 'st' => sl_eSt($r['st']), 'cls' => $r['stCls'],
        'pct' => in_array($st, [12, 21], true) ? null : (int) round(sl_tcProgress($st, $r['day'], null) * 100), 'lane' => $lane,
        'meta' => [$r['dg'] ? ['alert', 'Dangerous goods'] : ['', ''], ['box', $r['kg']], ['pin', $r['dest']], $r['orig'] !== '' ? ['track', 'Postal ' . $r['orig'], 1] : ['key', $r['from'] !== '' ? 'Locker ' . $r['from'] : '', 1], cdp_financeEnabled() && in_array($r['payCls'], ['pending', 'overdue'], true) ? ['receipt', $sum($r['total']) > 0 ? $r['pay'] . ($money ? ' · ' . $r['total'] : '') : 'No price yet'] : ['', '']],
        'attrs' => trim(($r['selectable'] ? 'data-pick="' . $r['id'] . '"' : '') . ($r['dg'] ? ' data-isdg' : '')) ?: null]);
endforeach; ?>
</section>
<?= sl_ePager((int) $d['count'], (int) $d['per'], (int) $d['page']) ?>
<?php if ($pickable): ?><div class="mx-btns"><button type="button" class="mx-btn sec" data-pick-start>Select several</button></div><?php endif; ?>
<?php else: ?>
<?= sl_phoneState('plane', 'No shipments here', $d['q'] !== '' ? 'Nothing matches “' . $d['q'] . '”.' : 'Nothing is at this stage right now.', [['Show all shipments', sl_route('AirShipments'), 1]]) ?>
<?php endif; ?>
</main>

<?php if ($pickable): ?>
<div class="e-pick" id="e-pick" hidden><b aria-live="polite" data-pick-count>0 selected</b><button type="button" class="mx-btn sec" data-pick-stop>Cancel</button><button type="button" class="mx-btn" data-sheet="pick" aria-haspopup="dialog">Update</button></div>
<?php
$form = '<div class="v2-shb">';
if ($d['canStatus']) $form .= '<form class="e-form" data-sl-form data-sl-reload action="ajax/sl/shipment_action_ajax.php" method="post"><input type="hidden" name="op" value="status_bulk"><input type="hidden" name="ids" data-pick-ids>'
    . sl_eSel('New status', 'status_courier', '<option value="">Choose a status</option>' . sl_eOpts(array_filter($d['statuses'], fn($s) => !cdp_isHandedOver($s->id)), 'mod_style'), true) . '<label class="mx-f"><small>Note for the customer</small><input class="mx-in" name="comments" maxlength="250" placeholder="Optional"></label><button type="submit" class="mx-btn">Update status</button></form>';
if ($d['canAssign']) $form .= '<form class="e-form" data-sl-form data-sl-reload action="ajax/sl/shipment_action_ajax.php" method="post"><input type="hidden" name="op" value="driver"><input type="hidden" name="ids" data-pick-ids>'
    . sl_eSel('Rider', 'driver_id', '<option value="">Choose a rider</option>' . implode('', array_map(fn($r) => '<option value="' . (int) $r->id . '">' . h(trim($r->fname . ' ' . $r->lname)) . '</option>', $d['drivers'])), true) . '<button type="submit" class="mx-btn sec">Assign rider</button></form>';
sl_phoneSheet('pick', 'Update selected', $form . '</div>');
endif; ?>
