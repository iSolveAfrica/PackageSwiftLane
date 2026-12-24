<?php
/**
 * T-Sea: sea packages on a staff tablet: the table and the chosen package beside it.
 * $d = views/sl/data/packages.php sl_seaPackagesData() (GET q, filter, status, container, page) and sel = package id.
 * What a person may do with it comes from views/sl/phone/_pkg_detail.php, the same as on the phone. Choosing several
 * posts to ajax/sl/package_ajax.php op=bulk_status | bulk_driver.
 */
require_once CDP_ROOT . '/views/sl/phone/_e.php';
$slPhone['scripts'][] = 'dataJs/sl/tablet/ship.js';
$l = $d;
$scope = sl_opsScope('a');
$k = array_column($l['kpi'], 'n', 'f');
$next = sl_row("SELECT CONCAT(c_prefix, c_no) AS code, estimated_eta FROM cdb_consolidate_packages a WHERE a.status_courier NOT IN (8,15,21) AND a.estimated_eta >= CURDATE()" . sl_navAgencyWhere('a') . " ORDER BY estimated_eta");
$unpaid = (int) sl_scalar("SELECT COUNT(*) FROM cdb_customers_packages a WHERE a.status_invoice <> 1 $scope");
$verify = (int) sl_scalar("SELECT COUNT(*) FROM cdb_customers_packages a WHERE a.status_invoice = 3 $scope");
$month = (int) sl_scalar("SELECT COUNT(DISTINCT t.order_track) FROM cdb_courier_track t JOIN cdb_customers_packages a ON t.order_track = CONCAT(a.order_prefix, a.order_no) WHERE t.status_courier IN (8,15) AND t.t_date >= :m $scope", [':m' => date('Y-m-01')], 0);
$fin = cdp_financeEnabled(); // paid or not is money: gone when finance is switched off
$some = fn(array $o) => array_filter($o, fn($x, $i) => $x[1] > 0 || $i === $l['filter'] || $i === array_key_first($o), ARRAY_FILTER_USE_BOTH); // a choice with nothing in it is left out
$tiles = sl_tabletFilters([
    ['ship', 'Packages', $some(['all' => ['All', $l['total'], 'Packages', $l['open'] ? ['box', sl_num($l['open']) . ' open'] : null], 'open' => ['Open', $l['open'], 'Open'], 'warehouse' => ['At warehouse', $k['warehouse'] ?? 0, 'At warehouse'], 'transit' => ['On water', $k['transit'] ?? 0, 'On water']])],
    ['key', 'Ready to collect', ['ready' => ['Ready', $k['ready'] ?? 0, 'Ready to collect']]],
    ['receipt', 'Not paid', $fin ? ['unpaid' => ['Unpaid', $unpaid, 'Not paid', $verify ? ['alert', sl_num($verify) . ' to confirm', 'wn'] : null]] : []],
    ['check', 'Handed over', ['done' => ['Handed over', $k['done'] ?? 0, 'Handed over', $month ? ['up', sl_num($month) . ' this month', 'up'] : null]]],
], 'filter', $l['filter'] === 'delivered' ? 'done' : $l['filter']);
$sel = (int) ($_GET['sel'] ?? 0) ?: (int) ($l['rows'][0]['id'] ?? 0);
$can = $l['can'];
$pick = ($can['bulkStatus'] || $can['driver']) && $can['bulk'];
$money = $fin && cdp_canViewMoney($user, 'dashboard');
$more = [];
if ($user->cdp_hasPermission(['package_intake', 'add_package'])) $more[] = ['icon' => 'scan', 'label' => 'Scan parcels in', 'href' => sl_route('PackageIntake')];
if ($l['canAdd']) $more[] = ['icon' => 'upload', 'label' => 'Add many at once', 'href' => 'customer_packages_multiple.php'];
if ($user->cdp_hasPermission('view_package_list')) $more[] = ['icon' => 'activity', 'label' => 'Sea control tower', 'href' => sl_route('SeaPackages', ['panel' => 'tower'])];
if ($l['containers']) $more[] = ['icon' => 'layers', 'label' => 'One container', 'attrs' => 'data-sheet="cont"'];
sl_phoneSheet('more', 'More actions', implode('', array_map('sl_phoneSheetRow', $more)));
if ($l['containers']) sl_phoneSheet('cont', 'Show one container', implode('', array_map(fn($c) => sl_phoneSheetRow(['icon' => (int) $c->consolidate_id === $l['container'] ? 'check' : 'ship', 'label' => $c->c_prefix . $c->c_no, 'href' => sl_route('SeaPackages', ['container' => (int) $c->consolidate_id])]), array_slice($l['containers'], 0, 30))));
$loads = $user->cdp_hasPermission('view_consolidate_package') || sl_phoneMayOpen('consolidate_package_list.php') ? '<a class="tbtn" href="' . h(sl_route('Consolidations', ['mode' => 'sea'])) . '"><i class="ic i-grid" aria-hidden="true"></i>Loads</a>' : '';
$shown = $l['filter'] !== 'all' || $l['q'] !== '' || $l['status'] || $l['container'];
if ($pick) {
    $form = '';
    if ($can['bulkStatus']) $form .= '<form class="ts-col" data-sl-form data-sl-reload action="ajax/sl/package_ajax.php" method="post"><input type="hidden" name="op" value="bulk_status"><input type="hidden" name="ids" data-pick-ids><label class="fld">New status<select name="status" required><option value="">Choose</option>' . sl_eOpts(array_filter($l['statuses'], fn($s) => !cdp_isHandedOver($s->id)), 'mod_style') . '</select></label><label class="fld">Where<input name="city" placeholder="Where they are now" autocomplete="off"></label><label class="fld">Note for the customers<input name="comment" maxlength="250" autocomplete="off"></label><button type="submit" class="tbtn pri wide">Update status</button></form>';
    if ($can['driver']) $form .= '<form class="ts-col" data-sl-form data-sl-reload action="ajax/sl/package_ajax.php" method="post"><input type="hidden" name="op" value="bulk_driver"><input type="hidden" name="ids" data-pick-ids><label class="fld">Rider<select name="driver_id" required><option value="">Choose</option>' . implode('', array_map(fn($r) => '<option value="' . (int) $r->id . '">' . h(trim($r->fname . ' ' . $r->lname)) . '</option>', $l['drivers'])) . '</select></label><button type="submit" class="tbtn wide">Assign rider</button></form>';
    sl_phoneSheet('pick', 'Update chosen packages', '<div class="ts-col ts-sh" style="gap:26px">' . $form . '</div>');
}
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-e.css')) ?>"><link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/tablet/ship.css')) ?>">
<?= sl_tabletTop('Sea packages', $next ? 'Next arrival ' . $next->code . ', ' . sl_date($next->estimated_eta, 'D j M') : '', ($more ? sl_tabletIcon('more', 'More actions', '', 'data-sheet="more" aria-haspopup="dialog"') : '') . $loads . ($l['canAdd'] ? '<a class="tbtn pri" href="' . h(sl_route('NewPackage')) . '"><i class="ic i-plus" aria-hidden="true"></i>New package</a>' : '')) ?>
<main class="tc fit"><?= $tiles ?><div class="sp2 ts-tab">
<section class="pn tl" aria-label="Sea packages" data-tb-part="list">
<div class="top ts-top"><form method="get" action="<?= h(sl_route('SeaPackages')) ?>" role="search" data-tb-swap><?php foreach (['filter' => $l['filter'] !== 'all' ? $l['filter'] : '', 'status' => $l['status'] ?: '', 'container' => $l['container'] ?: ''] as $i => $v) if ($v !== '') echo '<input type="hidden" name="' . $i . '" value="' . h((string) $v) . '">'; ?><label class="srch"><i class="ic i-search" aria-hidden="true"></i><input type="search" name="q" value="<?= h($l['q']) ?>" aria-label="Package, store tracking or customer" placeholder="Package or customer" autocomplete="off" enterkeyhint="search"></label></form><span class="ts-n"><?= sl_num($l['count']) ?> shown</span><?php if ($shown): ?><a class="lk-all" href="<?= h(sl_route('SeaPackages')) ?>">Show all</a><?php endif; ?><?php if ($pick && $l['rows']): ?><button type="button" class="tbtn" data-pk-start>Select</button><?php endif; ?></div>
<div class="ts-hd ts-gs<?= $fin ? '' : ' nf' ?>" aria-hidden="true"><span>Customer</span><span>What</span><span class="r">Weight</span><span>Container</span><span>Stage</span><?php if ($fin): ?><span class="r">To pay</span><?php endif; ?></div>
<div class="rows" data-tb-scroll="rows">
<?php foreach ($l['rows'] as $r): $on = $r['id'] === $sel; ?>
<a class="lr ts-gs<?= $fin ? '' : ' nf' ?><?= $on ? ' on' : '' ?>"<?= $on ? ' aria-current="true"' : '' ?> href="<?= h(sl_url(['sel' => $r['id']])) ?>" data-tb-swap<?= $pick && !$r['done'] && !$r['cancelled'] ? ' data-pk="' . (int) $r['id'] . '"' : '' ?>><span class="tx"><b><?= h($r['name']) ?></b><small class="mono"><?= h($r['trk']) ?></small></span><span class="w"><?= h($r['what'] !== '—' ? $r['what'] : '') ?></span><span class="r num"><?= h($r['w'] !== '—' ? $r['w'] : '') ?></span><span><?= $r['box'] !== '—' ? h($r['box']) : '<i class="mt">Not loaded</i>' ?></span><span class="p"><span class="sl-pill <?= h($r['stCls']) ?>"><?= h(sl_eSt($r['st'])) ?></span></span><?php if ($fin): ?><span class="r <?= $r['paid'] ? 'up' : 'wn' ?>"><?= $r['paid'] ? 'Paid' : h($money ? $r['amt'] : $r['pay']) ?></span><?php endif; ?></a>
<?php endforeach; ?>
<?php if (!$l['rows']): ?><div class="none"><i class="ic i-ship" aria-hidden="true"></i><b>Nothing matches</b><?php if ($shown): ?><a class="tbtn" href="<?= h(sl_route('SeaPackages')) ?>">Show all</a><?php endif; ?></div><?php endif; ?>
</div>
<?= sl_tabletPager((int) $l['count'], (int) $l['per'], (int) $l['page']) ?>
<?php if ($pick): ?><div class="ts-pbar" data-pk-bar hidden><b aria-live="polite" data-pk-n>0 chosen</b><button type="button" class="tbtn push" data-pk-stop>Cancel</button><button type="button" class="tbtn pri" data-sheet="pick" aria-haspopup="dialog" data-pk-go disabled>Update</button></div><?php endif; ?>
</section>
<?php
require_once CDP_ROOT . '/views/sl/data/packages.php';
$d = $sel ? sl_packageDetailData($user, $core, $sel) : null;
if (!$d): ?>
<section class="pn scr" data-tb-part="detail"><div class="none" style="flex:1"><i class="ic i-ship" aria-hidden="true"></i><b><?= $sel ? 'Package not found' : 'No package chosen' ?></b></div></section>
</div></main>
<?php return; endif;
include CDP_ROOT . '/views/sl/phone/_pkg_detail.php';
if (!$fin) $canVerify = false;
$main = $next ? '<' . (isset($next['href']) ? 'a href="' . h($next['href']) . '"' : 'button type="button"') . ' class="tbtn ' . ($next['red'] ? 'red' : 'pri') . ' wide" ' . ($next['attrs'] ?? '') . '><i class="ic i-' . h($next['icon']) . '" aria-hidden="true"></i>' . h($next['label']) . '</' . (isset($next['href']) ? 'a' : 'button') . '>' : '';
if ($canVerify) $rows = array_merge([['icon' => 'check', 'label' => 'Confirm payment', 'attrs' => 'data-sheet="paid"']], $rows);
elseif ($canPay) $rows = array_merge([['icon' => 'card', 'label' => 'Record payment', 'href' => sl_route('Payments', ['q' => $d['trk']])]], $rows);
$dim = array_values(array_filter(array_map(function ($b) { $x = array_map('floatval', preg_split('/\s*×\s*/u', $b['dims'])); return count($x) === 3 && min($x) > 0 ? $x + ['n' => $b['n']] : null; }, $d['boxes'])));
$big = $dim ? max(array_map(fn($x) => max($x[0], $x[2]), $dim)) : 0;
$lb = trim((string) sl_statusLabel($d['raw']));
?>
<section class="pn ts-form" aria-label="Package" data-tb-part="detail"><div class="ph in" style="padding-top:18px"><button type="button" class="mx-ib tb-up" data-tb-list aria-label="Back to the list"><i class="ic i-left" aria-hidden="true"></i></button><div style="flex:1;min-width:0"><h2 class="mono" style="font-size:19px"><button type="button" class="ts-cp" data-sl-copy="<?= h($d['trk']) ?>" aria-label="Copy <?= h($d['trk']) ?>"><?= h($d['trk']) ?><i class="ic i-copy" aria-hidden="true"></i></button></h2><small style="color:var(--muted);font-size:14px"><?= h($d['owner']['name'] . ($d['owner']['locker'] !== '' ? ' · ' . $d['owner']['locker'] : '')) ?></small></div><?= sl_pill($d['done'] ? $d['handLabel'] : sl_eSt($d['st']), $d['stCls']) ?><button type="button" class="mx-ib" data-sheet="acts" aria-haspopup="dialog" aria-label="More for this package"><i class="ic i-more" aria-hidden="true"></i></button></div>
<div class="ts-fb">
<?php if ($dim): ?><div class="ts-bx" aria-hidden="true"><?php foreach (array_slice($dim, 0, 4) as $x): ?><i style="width:<?= max(26, round($x[0] / $big * 84)) ?>px;height:<?= max(22, round($x[2] / $big * 84)) ?>px"><?= (int) $x['n'] ?></i><?php endforeach; ?></div><?php endif; ?>
<?php if ($d['boxes']): ?><div><?php foreach (array_slice($d['boxes'], 0, 8) as $b): ?><div class="rowx ts-ln"><span class="tx"><b><?= h($b['what'] ?: 'Box ' . $b['n']) ?></b><small><?= h(($b['qty'] > 1 ? $b['qty'] . ' pieces, ' : '') . (str_starts_with($b['dims'], '0 ×') ? 'Not measured' : $b['dims'])) ?></small></span><span class="push" style="color:var(--muted);font-size:14px"><?= h($b['w']) ?></span></div><?php endforeach; ?></div><?php endif; ?>
<?= sl_postalRow((string) $d['postal']) ?><div class="kv"><div><small>Container</small><b><?php if ($d['con']): ?><a href="<?= h(sl_route('ConsolidationDetail', ['id' => $d['con']['id'], 'type' => 'sea'])) ?>" data-tb-pane style="text-decoration:underline"><?= h($d['con']['code']) ?></a><?php else: ?>Not loaded<?php endif; ?></b></div><div><small>Weight</small><b><?= h($d['weight']) ?></b></div><div><small>Office</small><b><?= h($d['office'] !== '—' ? $d['office'] : 'Not set') ?></b></div><div><small>Expected</small><b><?= h($d['eta']) ?></b></div><?php if ($money): ?><div><small>Charge</small><b><?= h((float) preg_replace('/[^0-9.]/', '', (string) $d['total']) > 0 ? $d['total'] : 'No price yet') ?></b></div><?php endif; ?><?php if ($fin): ?><div><small>Payment</small><b class="<?= $d['payCls'] === 'paid' ? 'up' : 'wn' ?>"><?= h($d['pay']) ?></b></div><?php endif; ?><div><small>Phone</small><b><?php if ($d['owner']['phone'] !== ''): ?><a href="tel:<?= h($d['owner']['phone']) ?>"><?= h($d['owner']['phone']) ?></a><?php else: ?>None<?php endif; ?></b></div><div><small>Registered</small><b><?= h($d['registered']) ?></b></div><?php if ($d['supplier'] !== '—'): ?><div><small>Shop</small><b><?= h($d['supplier'] . ($d['postal'] !== '—' ? ', ' . $d['postal'] : '')) ?></b></div><?php endif; ?><?php if ($d['courier'] !== '—'): ?><div><small>Courier</small><b><?= h($d['courier']) ?></b></div><?php endif; ?></div>
<?php if ($d['events'] || (!$d['done'] && $d['stage'] < 5)): ?><div class="stp"><?php if (!$d['done'] && $d['stage'] < 5): ?><div><i><i class="ic ic-sm i-<?= $d['stage'] < 3 ? 'ship' : 'warehouse' ?>" aria-hidden="true"></i></i><div><b><?= h($d['steps'][$d['stage']]) ?></b><small>Next<?= $d['eta'] !== 'Not set' ? ', due ' . h($d['eta']) : '' ?></small></div></div><?php endif; ?>
<?php foreach ($d['events'] as $i => $e): $ic = sl_eEvIcon($e['t']); ?><div class="<?= $i === 0 && !$d['done'] ? 'now' : 'ok' ?>"><i><i class="ic ic-sm i-<?= $i === 0 && !$d['done'] ? ($ic === 'plane' ? 'ship' : $ic) : 'check' ?>" aria-hidden="true"></i></i><div><b><?= h(sl_eSt($e['t'])) ?></b><small><?= h($e['s']) ?></small></div></div><?php endforeach; ?></div><?php endif; ?>
<?php if ($d['files']): ?><div class="pics"><?php foreach (array_slice($d['files'], 0, 8) as $f): ?><a href="<?= h(preg_match('#^(?:https?:|/)#i', $f['url']) ? $f['url'] : cdp_asset($f['url'])) ?>" target="_blank" rel="noopener" aria-label="<?= h($f['name']) ?>"><?php if (preg_match('/\.(jpe?g|png|gif|webp)$/i', (string) $f['url'])): ?><img src="<?= h(preg_match('#^(?:https?:|/)#i', $f['url']) ? $f['url'] : cdp_asset($f['url'])) ?>" alt="" loading="lazy"><?php else: ?><i class="ic i-file" aria-hidden="true"></i><?php endif; ?></a><?php endforeach; ?></div><?php endif; ?>
<?php if ($d['deliverTo'] !== '—' && $d['deliverTo'] !== ''): ?><div class="note info"><i class="ic i-pin" aria-hidden="true"></i><span><?= h($d['deliverTo']) ?></span></div><?php endif; ?>
</div><?php if ($main !== ''): ?><div class="foot"><?= $main ?></div><?php endif; ?></section>
</div></main>
<?php
$pane = fn($r) => isset($r['href']) && strpos($r['attrs'] ?? '', 'target=') === false && !in_array($r['label'], ['Edit package', 'Deliver package', 'Record payment'], true) ? ['attrs' => trim(($r['attrs'] ?? '') . ' data-tb-pane')] + $r : $r;
sl_phoneSheet('acts', $d['trk'], implode('', array_map(fn($r) => sl_phoneSheetRow($pane($r)), $rows)));
include CDP_ROOT . '/views/sl/phone/_pkg_sheets.php';
