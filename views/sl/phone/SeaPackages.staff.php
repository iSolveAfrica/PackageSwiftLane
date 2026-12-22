<?php
/**
 * M-Sea: Sea packages on a staff phone. $d = views/sl/data/packages.php sl_seaPackagesData() (GET q, filter, status, container, page).
 * Select several posts the web list's bulk actions: ajax/sl/package_ajax.php op=bulk_status | bulk_driver.
 */
require_once __DIR__ . '/_e.php';
$slPhone['tab'] = 'Menu';
$slPhone['scripts'][] = 'dataJs/sl/phone/pick_cards.js';
$scope = sl_opsScope('a');
$k = array_column($d['kpi'], 'n', 'f');
$next = sl_row("SELECT CONCAT(c_prefix, c_no) AS code, estimated_eta FROM cdb_consolidate_packages WHERE status_courier NOT IN (8,15,21) AND estimated_eta >= CURDATE() ORDER BY estimated_eta");
$monthW = (float) sl_scalar("SELECT COALESCE(SUM(a.total_weight),0) FROM cdb_customers_packages a WHERE a.order_date >= DATE_FORMAT(CURDATE(), '%Y-%m-01') $scope");
$url = fn(string $f) => sl_route('SeaPackages', array_filter(['q' => $d['q'], 'status' => $d['status'] ?: null, 'container' => $d['container'] ?: null, 'filter' => $f !== 'all' ? $f : null]));
$tabs = [];
foreach ([['all', 'All', $d['total']], ['warehouse', 'At warehouse', $k['warehouse'] ?? 0], ['transit', 'On water', $k['transit'] ?? 0], ['ready', 'Ready', $k['ready'] ?? 0], ['done', 'Handed over', null], ['open', 'Open', $d['open']], ['unpaid', 'Unpaid', null]] as [$f, $l, $c])
    $tabs[] = [$l . ($c !== null ? ' ' . sl_num($c) : ''), $url($f), $d['filter'] === $f || ($f === 'done' && $d['filter'] === 'delivered')];
$can = $d['can'];
$pickable = ($can['bulkStatus'] || $can['driver']) && $can['bulk'] && array_filter($d['rows'], fn($r) => !$r['done'] && !$r['cancelled']);
$admin = sl_userIs('admin') || sl_userIs('superadmin');
$rows = [];
if ($user->cdp_hasPermission('view_package_list')) $rows[] = ['icon' => 'activity', 'label' => 'Sea control tower', 'href' => sl_route('SeaPackages', ['panel' => 'tower'])];
?>
<?= sl_eTop('Sea packages', '', 'menu.php', $rows) ?>
<main class="mx-body">
<section class="mx-k c2">
<?= sl_eKpi('ship', 'On water', sl_num($k['transit'] ?? 0), ['note' => $next ? $next->code . ' due ' . sl_date($next->estimated_eta, 'M j') : 'no arrival date set', 'href' => $url('transit'), 'spark' => sl_eDays("cdb_customers_packages a WHERE a.status_courier IN (3,5,7,13) $scope", 'a.order_date')]) ?>
<?= sl_eKpi('box', 'This month', sl_weight($monthW, 0), ['spark' => sl_eDays("cdb_customers_packages a WHERE 1 = 1 $scope", 'a.order_date', 'SUM(a.total_weight)')]) ?>
</section>
<?php if ($admin): ?><div class="mx-ban info"><i class="ic ic-sm i-ship" aria-hidden="true"></i><span>Sea is optional. Turn it off in Settings › Modules if you only ship by air.</span></div><?php endif; ?>
<form method="get" action="<?= h(sl_route('SeaPackages')) ?>" role="search" class="mx-srch"><?php if ($d['filter'] !== 'all'): ?><input type="hidden" name="filter" value="<?= h($d['filter']) ?>"><?php endif; ?><label><i class="ic i-search" aria-hidden="true"></i><input type="search" name="q" value="<?= h($d['q']) ?>" aria-label="Package, store tracking or customer" placeholder="Package, tracking or customer" autocomplete="off" enterkeyhint="search"></label><?php if ($user->cdp_hasPermission(['package_intake', 'add_package'])): ?><a class="mx-ib" href="<?= h(sl_route('PackageIntake')) ?>" aria-label="Scan"><i class="ic i-scan" aria-hidden="true"></i></a><?php endif; ?></form>
<?= sl_eSeg($tabs) ?>
<?php if ($d['rows']): ?>
<section class="sh-list" id="e-cards"<?= $pickable ? ' data-pick-cards' : '' ?>>
<?php foreach ($d['rows'] as $r) echo sl_eCard(['href' => sl_route('PackageDetail', ['id' => $r['id']]), 'icon' => 'ship', 'trk' => $r['trk'], 'name' => $r['name'], 'st' => sl_eSt($r['st']), 'cls' => $r['stCls'],
    'meta' => [['tag', $r['box'] !== '—' ? 'Container ' . $r['box'] : $r['supplier']], ['box', $r['items'] . ' item' . ($r['items'] === 1 ? '' : 's') . ($r['w'] !== '—' ? ' · ' . $r['w'] : '')], ['key', $r['locker'] !== '' ? 'Locker ' . $r['locker'] : '', 1], $r['unpaid'] ? ['receipt', $r['pay']] : ['', '']],
    'attrs' => !$r['done'] && !$r['cancelled'] ? 'data-pick="' . $r['id'] . '"' : null]); ?>
</section>
<?= sl_ePager((int) $d['count'], (int) $d['per'], (int) $d['page']) ?>
<?php if ($pickable): ?><p class="mx-note">Tap and hold a card to select several and update them in one go.</p><div class="mx-btns"><button type="button" class="mx-btn sec" data-pick-start>Select several</button></div><?php endif; ?>
<?php else: ?>
<?= sl_phoneState('ship', 'No packages here', $d['q'] !== '' ? 'Nothing matches “' . $d['q'] . '”.' : 'Nothing is at this stage right now.', [['Show all packages', sl_route('SeaPackages'), 1]]) ?>
<?php endif; ?>
<?php if ($d['canAdd']): ?>
<?= sl_mxSec('More than one?') ?>
<section class="mx-card mx-list"><?= sl_eGo('layers', 'Add many at once', 'One customer, several packages', 'customer_packages_multiple.php') ?></section>
<?php endif; ?>
</main>
<?php if ($d['canAdd']): ?><a class="mx-fab" href="<?= h(sl_route('NewPackage')) ?>" aria-label="New package"><i class="ic i-plus" aria-hidden="true"></i></a><?php endif; ?>
<?php if ($pickable): ?>
<div class="e-pick" id="e-pick" hidden><b aria-live="polite" data-pick-count>0 selected</b><button type="button" class="mx-btn sec" data-pick-stop>Cancel</button><button type="button" class="mx-btn" data-sheet="pick" aria-haspopup="dialog">Update</button></div>
<?php
$form = '<div class="v2-shb">';
if ($can['bulkStatus']) $form .= '<form class="e-form" data-sl-form data-sl-reload action="ajax/sl/package_ajax.php" method="post"><input type="hidden" name="op" value="bulk_status"><input type="hidden" name="ids" data-pick-ids>'
    . sl_eSel('New status', 'status', '<option value="">Choose a status</option>' . sl_eOpts(array_filter($d['statuses'], fn($s) => !cdp_isHandedOver($s->id)), 'mod_style'), true) . '<label class="mx-f"><small>Location</small><input class="mx-in" name="city" placeholder="Where the packages are now"></label><label class="mx-f"><small>Note for the customer</small><input class="mx-in" name="comment" maxlength="250" placeholder="Optional"></label><p class="mx-note">Each customer is told once.</p><button type="submit" class="mx-btn">Update status</button></form>';
if ($can['driver']) $form .= '<form class="e-form" data-sl-form data-sl-reload action="ajax/sl/package_ajax.php" method="post"><input type="hidden" name="op" value="bulk_driver"><input type="hidden" name="ids" data-pick-ids>'
    . sl_eSel('Rider', 'driver_id', '<option value="">Choose a rider</option>' . implode('', array_map(fn($r) => '<option value="' . (int) $r->id . '">' . h(trim($r->fname . ' ' . $r->lname)) . '</option>', $d['drivers'])), true) . '<button type="submit" class="mx-btn sec">Assign rider</button></form>';
sl_phoneSheet('pick', 'Update selected', $form . '</div>');
endif; ?>
