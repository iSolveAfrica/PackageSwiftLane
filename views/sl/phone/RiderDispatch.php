<?php
/**
 * M-Dispatch: packages waiting for a rider and riders with room. Same $d as the web page
 * (views/sl/data/riders.php sl_riderDispatchData; GET q, kind, page). Writes: the existing
 * ajax/sl/rider_ajax.php (op assign | unassign, id, driver_id), as the web page's rider chips.
 */
require_once CDP_ROOT . '/helpers/sl_mx.php';
require_once CDP_ROOT . '/views/sl/phone/_desk.php';
require_once CDP_ROOT . '/helpers/delivery_service.php';
$slPhone['nav'] = 'staff';
$slPhone['tab'] = 'Menu';
$t = $d['tot'];
$best = $d['riders'][0] ?? null; // riders are sorted by open jobs, fewest first
$first = fn(string $n) => strtok($n, ' ') ?: $n;
$unit = (string) (($core->weight_p ?? '') ?: 'lbs'); // the weights are stored in this unit
$canPlan = $user->cdp_hasPermission(['dispatch_riders', 'assign_drivers']) && is_file(CDP_ROOT . '/route_planner.php');
$rows = [['icon' => 'route', 'label' => 'Live tracking', 'href' => sl_route('DeliveryTracking')]];
if ($canPlan) $rows[] = ['icon' => 'pin', 'label' => 'Route planner', 'href' => 'route_planner.php'];
if (dl_manager($user)) $rows[] = ['icon' => 'truck', 'label' => 'Delivery requests', 'href' => sl_route('DeliveryDispatch')];
if (sl_moduleEnabled('delivery')) array_unshift($rows, ['icon' => 'layers', 'label' => 'Dispatch queues', 'href' => 'dispatch_queues.php'], ['icon' => 'clock', 'label' => 'Running late', 'href' => 'rider_sla.php']); // same permission as this board
$acts = sl_deskMore($rows);
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-centres.css')) ?>">
<?= sl_phoneTop('Dispatch board', 'Live · ' . date('H:i'), ['back' => sl_phoneMayOpen(sl_route('Drivers')) ? sl_route('Drivers') : 'menu.php'], $acts) ?>
<main class="mx-body" data-mx-scope>
<div class="mx-seg" role="group" data-mx-seg aria-label="Show">
  <button type="button" aria-pressed="true" class="on" data-mx-panel="wait">Unassigned <?= (int) $d['count'] ?></button>
  <button type="button" aria-pressed="false" data-mx-panel="riders">Assigned <?= (int) $t['n'] ?></button>
  <a href="<?= h(sl_route('DeliveryTracking')) ?>">On route</a>
</div>
<div class="pc-panel" data-mx-panel-of="wait">
<form method="get"><input type="hidden" name="kind" value="<?= h($d['kind']) ?>"><div class="mx-srch"><label><i class="ic i-search" aria-hidden="true"></i><input type="search" name="q" value="<?= h($d['q']) ?>" aria-label="Search packages" placeholder="Tracking or customer" autocomplete="off"></label></div></form>
<div class="mx-chips"><?php foreach (['all' => 'All', 'pickup' => 'Pickups', 'delivery' => 'Deliveries'] as $k => $l): ?><a class="<?= $k === $d['kind'] ? 'on' : '' ?>" href="<?= h(sl_url(['kind' => $k, 'page' => null])) ?>"<?= $k === $d['kind'] ? ' aria-current="true"' : '' ?>><?= h($l) ?></a><?php endforeach; ?></div>
<?= sl_mxSec('Waiting for a rider') ?>
<?php if ($d['waiting']): ?>
<section class="mx-card mx-list">
<?php foreach ($d['waiting'] as $p): ?>
<div class="mx-row"><span class="mx-li"><i class="ic i-<?= $p['pickup'] ? 'download' : 'box' ?>" aria-hidden="true"></i></span><a class="mx-rm pc-rml" href="<?= h($p['pickup'] ? 'pickup_list.php?q=' . urlencode($p['trk']) : sl_route('ShipmentDetail', ['id' => $p['id']])) ?>" style="color:inherit"><b><?= h($p['cust']) ?><?= $p['area'] !== '—' ? ' · ' . h(strtok((string) $p['area'], ',')) : '' ?></b><small><?= $p['pickup'] ? 'Pickup · ' : '' ?><?= h(preg_replace('/ (kg|lbs?)$/', '', $p['w']) . ' ' . $unit) ?><?= cdp_financeEnabled() ? ' · ' . h($p['fee']) : '' ?> · <span class="mono"><?= h($p['trk']) ?></span></small></a><span class="mx-rr"><?php if ($d['canAssign'] && $best): ?><button type="button" class="pc-btn pc-pb" data-sl-action="ajax/sl/rider_ajax.php" data-p-op="assign" data-p-id="<?= (int) $p['id'] ?>" data-p-driver_id="<?= (int) $best['id'] ?>" data-sl-confirm="Give <?= h($p['trk']) ?> to <?= h($best['name']) ?>?" data-sl-yes="Give the parcel" data-sl-reload aria-label="Give to <?= h($first($best['name'])) ?>"><span class="mx-ava"><?= h(sl_initials($best['name'])) ?><em><i class="ic i-plus" aria-hidden="true"></i></em></span></button><?php else: ?><small><?= h($p['age']) ?></small><?php endif; ?></span></div>
<?php endforeach; ?>
</section>
<?php if ($d['count'] > $d['page'] * $d['per']): ?><div class="pc-more"><a href="<?= h(sl_url(['page' => $d['page'] + 1])) ?>">Show more packages</a></div><?php endif; ?>
<div class="mx-btns"><?php if ($d['canAssign'] && $d['riders']): ?><button type="button" class="mx-btn" data-sheet="hand" aria-haspopup="dialog">Assign by hand</button><?php endif; ?><?php if ($canPlan): ?><a class="mx-btn sec" href="route_planner.php">Open the route planner</a><?php endif; ?></div>
<?php if ($d['canAssign'] && $d['riders']) {
    $po = $ro = '';
    foreach ($d['waiting'] as $p) $po .= '<option value="' . (int) $p['id'] . '">' . h($p['trk'] . ' · ' . $p['cust']) . '</option>';
    foreach ($d['riders'] as $r) $ro .= '<option value="' . (int) $r['id'] . '">' . h($r['name'] . ' · ' . $r['n'] . ' open') . '</option>';
    sl_phoneSheet('hand', 'Assign by hand', '<form class="v2-shb pc-shf" data-sl-form data-sl-reload action="ajax/sl/rider_ajax.php" method="post"><input type="hidden" name="op" value="assign"><label class="mx-f"><small>Package</small><select class="mx-in" name="id" required>' . $po . '</select></label><label class="mx-f"><small>Rider</small><select class="mx-in" name="driver_id" required>' . $ro . '</select></label><button class="mx-btn" type="submit">Assign the package</button></form>');
} ?>
<?php else: ?>
<?= sl_mxEmpty('check', 'All packages are assigned', $d['q'] !== '' ? 'Nothing matches “' . $d['q'] . '”.' : 'New pickups and deliveries appear here.') ?>
<?php endif; ?>
<?php if ($d['riders'] && $d['waiting']): ?>
<?= sl_mxSec('Riders with room') ?>
<section class="mx-card mx-list"><?php foreach (array_slice($d['riders'], 0, 4) as $r): ?><<?= sl_phoneTag(sl_route('RiderDetail', ['id' => $r['id']])) ?> class="mx-row"><span class="mx-ava"><?= h($r['ini']) ?></span><span class="mx-rm"><b><?= h($r['name']) ?></b><small><?= $r['n'] ? (int) $r['n'] . ' stops left' : 'Free now' ?><?= $r['zone'] ? ' · ' . h($r['zone']) : '' ?></small></span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></<?= sl_phoneTagEnd(sl_route('RiderDetail', ['id' => $r['id']])) ?>><?php endforeach; ?></section>
<?php endif; ?>
<section class="mx-card mx-list"><?php if ($user->cdp_hasPermission('view_pickup_list')): ?><?= sl_mxRow('alert', 'Running late', 'Parcels out with no scan for hours', '<i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i>', 'last_mile.php') ?><?php endif; ?><?php if (dl_manager($user)): ?><?= sl_mxRow('truck', 'Delivery requests', 'Home deliveries customers asked for', '<i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i>', sl_route('DeliveryDispatch')) ?><?php endif; ?></section>
</div>
<div class="pc-panel" data-mx-panel-of="riders" hidden>
<?= sl_mxSec('Riders and their jobs') ?>
<?php if ($d['riders']): ?>
<section class="mx-card mx-list">
<?php foreach ($d['riders'] as $r): ?>
<<?= sl_phoneTag(sl_route('RiderDetail', ['id' => $r['id']])) ?> class="mx-row"><span class="mx-ava"><?= h($r['ini']) ?></span><span class="mx-rm"><b><?= h($r['name']) ?></b><small><?= $r['n'] ? (int) $r['n'] . ' stops left' : 'Free now' ?><?= $r['zone'] ? ' · ' . h($r['zone']) : '' ?> · <?= (int) $r['done'] ?> done today</small></span><span class="mx-rr"><b><?= h($r['fees']) ?></b><small>open fees</small></span></<?= sl_phoneTagEnd(sl_route('RiderDetail', ['id' => $r['id']])) ?>>
<?php endforeach; ?>
</section>
<?php else: ?>
<?= sl_mxEmpty('users', 'No active riders', 'Add one from Staff & Roles.') ?>
<?php endif; ?>
<section class="mx-card mx-kv">
  <div><span>Fees on open packages</span><b><?= h(sl_money($t['fees'])) ?></b></div>
  <div><span>Riders get · <?= (int) $d['pct'] ?>%</span><b><?= h(sl_money($t['rid'])) ?></b></div>
  <div><span>We keep · <?= 100 - (int) $d['pct'] ?>%</span><b><?= h(sl_money($t['sw'])) ?></b></div>
</section>
</div>
</main>
