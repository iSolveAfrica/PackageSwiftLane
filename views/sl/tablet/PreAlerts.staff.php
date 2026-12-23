<?php
/**
 * T-PreAlerts: pre-alerts on a staff tablet: the list, the chosen one ready to edit, and the parcels it can be matched to.
 * $d = views/sl/data/prealerts.php sl_preAlertsData() (GET q, filter, page, open, new) and sel = pre-alert id.
 * Everything posts to ajax/sl/prealert_ajax.php: op create, update, link, close, reopen.
 */
require_once CDP_ROOT . '/views/sl/phone/_e.php';
$slPhone['tab'] = 'Menu';
$slPhone['scripts'][] = 'dataJs/sl/tablet/ship.js';
$canIntake = $user->cdp_hasPermission(['package_intake', 'add_package']);
$st = $d['stats'];
$num = ['open' => $d['openN'], 'week' => $st['week'] ?? null, 'overdue' => $st['overdue'] ?? null];
if ($d['q'] === '') $num[$d['filter']] = $d['count'];
$label = ['open' => 'To match', 'matched' => 'Matched', 'week' => 'This week', 'overdue' => 'Late'];
$sel = (int) ($_GET['sel'] ?? $d['openId']);
$r = null;
foreach ($d['rows'] as $x) if ($x['id'] === $sel) $r = $x;
$r ??= $d['rows'][0] ?? null;
$sel = $r['id'] ?? 0;
$pill = fn($r) => $r['open'] ? ($r['matches'] ? ['Arrived', 'pending'] : ($r['lateBy'] ? [$r['lateBy'] . ($r['lateBy'] === 1 ? ' day late' : ' days late'), 'overdue'] : ['Expected', 'transit'])) : ($r['edit']['state'] === 1 ? ['Matched', 'delivered'] : ['Closed', 'plain']);
$pick = fn(int $on, string $dis = '') => '<select name="courier" required' . $dis . '>' . implode('', array_map(fn($c) => '<option value="' . (int) $c->id . '"' . ((int) $c->id === $on ? ' selected' : '') . '>' . h($c->name_com) . '</option>', $d['couriers'])) . '</select>';
$actions = ($canIntake ? '<a class="tbtn" href="' . h(sl_route('PackageIntake')) . '"><i class="ic i-scan" aria-hidden="true"></i>Scan arrivals</a>' : '') . ($d['canAdd'] ? '<button type="button" class="tbtn pri" data-sheet="new" aria-haspopup="dialog"><i class="ic i-plus" aria-hidden="true"></i>Add pre-alert</button>' : '');
if ($d['canAdd']) {
    ob_start(); ?>
<form class="ts-col ts-sh" data-sl-form data-sl-reload action="ajax/sl/prealert_ajax.php" method="post" enctype="multipart/form-data"><input type="hidden" name="op" value="create">
<label class="fld">Customer<select name="customer_id" required><option value="">Choose</option><?php foreach ($d['customers'] as $c): ?><option value="<?= (int) $c->id ?>"><?= h(trim($c->fname . ' ' . $c->lname) . ($c->locker ? ', ' . $c->locker : '')) ?></option><?php endforeach; ?></select></label>
<label class="fld">Shop tracking number<input name="tracking" class="mono" required autocomplete="off" autocapitalize="characters"></label>
<div class="ts-2"><label class="fld">Carrier<?= $pick((int) ($d['couriers'][0]->id ?? 0)) ?></label><label class="fld">Shop<input name="provider" autocomplete="off"></label></div>
<label class="fld">What is in it<input name="description" required autocomplete="off"></label>
<div class="ts-2"><label class="fld">Price paid<input name="price" type="number" step="0.01" min="0.01" inputmode="decimal" required></label><label class="fld">Expected<input name="date" type="date" value="<?= h(date('Y-m-d', strtotime('+5 days'))) ?>" required></label></div>
<div class="rowx ts-inv"><span class="gi"><i class="ic i-file" aria-hidden="true"></i></span><span class="tx"><b data-ts-file>Invoice, if there is one</b></span><label class="tbtn push">Add<input type="file" name="file_invoice" accept=".pdf,image/*" class="ts-hid" aria-label="Invoice"></label></div>
<button type="submit" class="tbtn red wide">Add pre-alert</button></form>
<?php sl_phoneSheet('new', 'New pre-alert', (string) ob_get_clean());
}
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/tablet/ship.css')) ?>">
<?= sl_tabletTop('Pre-alerts', sl_num($d['openN']) . ' to match' . (!empty($st['overdue']) ? ' · ' . sl_num($st['overdue']) . ' late' : ''), $actions) ?>
<main class="tc fit"><div class="sp3 ts-pre">
<section class="pn tl" aria-label="Pre-alerts" data-tb-part="list">
<div class="top"><form method="get" action="<?= h(sl_route('PreAlerts')) ?>" role="search" data-tb-swap><input type="hidden" name="filter" value="<?= h($d['filter']) ?>"><label class="srch"><i class="ic i-search" aria-hidden="true"></i><input type="search" name="q" value="<?= h($d['q']) ?>" aria-label="Customer, shop or tracking" placeholder="Customer, shop or tracking" autocomplete="off" enterkeyhint="search"></label></form>
<nav class="chips" aria-label="Show"><?php foreach ($d['filters'] as $f): $on = $f['f'] === $d['filter']; ?><a class="<?= $on ? 'on' : '' ?>"<?= $on ? ' aria-current="true"' : '' ?> href="<?= h(sl_url(['filter' => $f['f'], 'page' => null, 'sel' => null, 'open' => null, 'new' => null])) ?>" data-tb-swap><?= h($label[$f['f']] ?? $f['label']) ?><?= isset($num[$f['f']]) ? '<b>' . sl_num($num[$f['f']]) . '</b>' : '' ?></a><?php endforeach; ?></nav></div>
<div class="rows" data-tb-scroll="rows">
<?php foreach ($d['rows'] as $x): $on = $x['id'] === $sel; $p = $pill($x); ?>
<a class="lr<?= $on ? ' on' : '' ?>"<?= $on ? ' aria-current="true"' : '' ?> href="<?= h(sl_url(['sel' => $x['id'], 'new' => null])) ?>" data-tb-swap><span class="av" aria-hidden="true"><?= h($x['ini']) ?></span><span class="tx"><b><?= h($x['what'] !== '' ? $x['what'] : 'Contents not given') ?></b><small><?= h(implode(' · ', array_filter([$x['name'], $x['sup']]))) ?></small></span><span class="rt"><span class="sl-pill <?= h($p[1]) ?>"><?= h($p[0]) ?></span><?= $x['edit']['date'] !== '' ? h(sl_date($x['edit']['date'], 'j M')) : '' ?></span></a>
<?php endforeach; ?>
<?php if (!$d['rows']): ?><div class="none"><i class="ic i-inbox" aria-hidden="true"></i><b><?= $d['q'] !== '' ? 'Nothing matches' : 'Nothing here now' ?></b><a class="tbtn" href="<?= h(sl_route('PreAlerts', ['filter' => 'all'])) ?>" data-tb-swap>Show all</a></div><?php endif; ?>
</div>
<?= sl_tabletPager((int) $d['count'], (int) $d['per'], (int) $d['page']) ?>
</section>
<?php if (!$r): ?>
<section class="pn scr" data-tb-part="detail"><div class="none" style="flex:1"><i class="ic i-inbox" aria-hidden="true"></i><b>No pre-alert chosen</b></div></section><section class="pn scr" data-tb-part="side"><i class="ts-no"></i></section>
</div></main>
<?php else:
$e = $r['edit'];
$p = $pill($r);
$lock = $r['canEdit'] ? '' : ' disabled';
$staff = $d['canStaffEdit'];
// this customer's parcels registered since the pre-alert was sent, that no pre-alert knows yet
$near = [];
if ($r['open'] && $staff) {
    $scope = sl_opsScope('a');
    foreach ([['package', 'cdb_customers_packages', ''], ['air', 'cdb_add_order', ' AND a.is_deleted = 0 AND a.is_pickup = 0']] as [$m, $t, $w])
        foreach (sl_rows("SELECT a.order_id, CONCAT(a.order_prefix, a.order_no) AS ref, a.order_date, a.total_weight, a.tracking_purchase, a.provider_purchase FROM $t a WHERE a.sender_id = :c AND a.order_date >= :f AND a.status_courier <> 21$w $scope AND NOT EXISTS (SELECT 1 FROM cdb_pre_alert p WHERE p.package_module = '$m' AND p.package_id = a.order_id) ORDER BY a.order_id DESC LIMIT 6", [':c' => $e['customer_id'], ':f' => date('Y-m-d', (strtotime($e['sent']) ?: time()) - 172800)]) as $o)
            $near[$m . $o->order_id] = ['module' => $m, 'id' => (int) $o->order_id, 'ref' => $o->ref, 'sub' => implode(' · ', array_filter([(float) $o->total_weight > 0 ? sl_weight($o->total_weight) : '', sl_date($o->order_date, 'j M')])), 'why' => array_filter([trim((string) $o->provider_purchase) !== '' && mb_strtolower(trim($o->provider_purchase)) === mb_strtolower(trim($e['provider'])) ? 'Same shop' : ''])];
}
$hits = [];
foreach ($r['matches'] as $x) { $k = $x['module'] . $x['id']; $hits[$k] = ($near[$k] ?? ['module' => $x['module'], 'id' => $x['id'], 'ref' => $x['ref'], 'sub' => $x['module'] === 'air' ? 'Air shipment' : 'Sea package', 'why' => []]); array_unshift($hits[$k]['why'], 'Same tracking number'); $hits[$k]['best'] = true; }
$hits += $near;
$first = explode(' ', trim($r['name']))[0];
?>
<section class="pn ts-form" aria-label="Pre-alert" data-tb-part="detail">
<form data-sl-form data-ts-pre method="post" action="ajax/sl/prealert_ajax.php" enctype="multipart/form-data"><input type="hidden" name="op" value="update"><input type="hidden" name="id" value="<?= $sel ?>">
<div class="ph in" style="padding-top:16px"><button type="button" class="mx-ib tb-up" data-tb-list aria-label="Back to the list"><i class="ic i-left" aria-hidden="true"></i></button><span class="av" aria-hidden="true"><?= h($r['ini']) ?></span><div style="flex:1;min-width:0"><h2><?= h($e['description'] !== '' ? $e['description'] : 'Contents not given') ?></h2><small style="color:var(--muted);font-size:14px"><?= h(implode(' · ', array_filter([$r['name'], $r['locker'], 'PA-' . $sel]))) ?></small></div><span class="sl-pill <?= h($p[1]) ?>"><?= h($p[0]) ?></span></div>
<div class="ts-fb" style="padding-top:8px">
<?php if ($e['refHref'] !== ''): ?><a class="note ok" href="<?= h($e['refHref']) ?>"><i class="ic i-check" aria-hidden="true"></i><span>Matched to <?= h($e['ref']) ?></span></a><?php elseif ($e['state'] === 2): ?><div class="note"><i class="ic i-x" aria-hidden="true"></i><span>Closed<?= h(($e['closedAt'] !== '' ? ' ' . $e['closedAt'] : '') . ($e['closedWhy'] !== '' ? ': ' . $e['closedWhy'] : '')) ?></span></div><?php endif; ?>
<label class="fld">Shop tracking number<input class="mono" name="tracking" required autocomplete="off" autocapitalize="characters" value="<?= h($e['tracking']) ?>"<?= $lock ?>></label>
<div class="ts-2"><label class="fld">Carrier<?= $pick($e['courier'], $lock) ?></label><label class="fld">Shop<input name="provider" autocomplete="off" value="<?= h($e['provider']) ?>"<?= $lock ?>></label></div>
<label class="fld">What is in it<input name="description" required autocomplete="off" value="<?= h($e['description']) ?>"<?= $lock ?>></label>
<div class="ts-2"><label class="fld">Price paid<input name="price" type="number" step="0.01" min="0" inputmode="decimal" value="<?= h($e['price'] > 0 ? number_format($e['price'], 2, '.', '') : '') ?>"<?= $lock ?>></label><label class="fld">Expected<input name="date" type="date" required value="<?= h($e['date']) ?>"<?= $lock ?>></label></div>
<div class="rowx ts-inv"><span class="gi<?= $r['invoice'] ? '' : ' red' ?>"><i class="ic i-file" aria-hidden="true"></i></span><span class="tx"><b data-ts-file><?= $r['invoice'] ? 'Invoice attached' : 'No invoice yet' ?></b></span><?php if ($e['invoice'] !== ''): ?><a class="tbtn push" href="<?= h($e['invoice']) ?>" target="_blank" rel="noopener">Open</a><?php endif; ?><?php if ($r['canEdit']): ?><label class="tbtn<?= $e['invoice'] !== '' ? '' : ' push' ?>"><?= $r['invoice'] ? 'Replace' : 'Add' ?><input type="file" name="file_invoice" accept=".pdf,image/*" class="ts-hid"></label><?php endif; ?></div>
<?php if ($staff && $e['state'] !== 1): ?><div class="rowx"><span>This pre-alert is</span><div class="ts-seg push" role="group" aria-label="Open or closed"><button type="button" class="<?= $r['open'] ? 'on' : '' ?>" aria-pressed="<?= $r['open'] ? 'true' : 'false' ?>"<?= $r['open'] ? '' : ' data-sl-action="ajax/sl/prealert_ajax.php" data-p-op="reopen" data-p-id="' . $sel . '" data-sl-reload' ?>>Open</button><button type="button" class="<?= $r['open'] ? '' : 'on' ?>" aria-pressed="<?= $r['open'] ? 'false' : 'true' ?>"<?= $r['open'] ? ' data-sl-action="ajax/sl/prealert_ajax.php" data-p-op="close" data-p-id="' . $sel . '" data-sl-confirm="' . h('Close pre-alert ' . $e['tracking'] . '? We stop expecting this parcel.') . '" data-sl-reload' : '' ?>>Closed</button></div></div><?php endif; ?>
<div class="kv"><div><small>Sent</small><b><?= h($e['sent']) ?></b></div><div><small><?= $e['updated'] !== '' ? 'Changed' : 'Goes to' ?></small><b><?= h($e['updated'] !== '' ? $e['updated'] : ($r['locker'] !== '' ? 'Locker ' . $r['locker'] : 'Not set')) ?></b></div></div>
</div>
<div class="foot"><?php if ($user->cdp_hasPermission('view_client_list')): ?><a class="tbtn" href="<?= h(sl_route('CustomerProfile', ['id' => $e['customer_id']])) ?>" data-tb-pane><i class="ic i-user" aria-hidden="true"></i>Customer</a><?php endif; ?><?php if ($r['canEdit']): ?><button type="submit" class="tbtn pri wide">Save changes</button><?php elseif ($e['refHref'] !== ''): ?><a class="tbtn pri wide" href="<?= h($e['refHref']) ?>">Open <?= h($e['ref']) ?></a><?php endif; ?></div>
</form></section>
<section class="pn scr" aria-label="Match" data-tb-part="side"><?= $r['open'] && ($staff || $d['canShipment'] || $d['canPackage']) ? '' : '<i class="ts-no"></i>' ?>
<?php if ($r['open'] && $staff): ?><div class="ph in"><h2><?= $hits ? 'Parcels of ' . h($first) : 'Match it' ?></h2><?php if ($hits): ?><span style="color:var(--muted)"><?= count($hits) ?></span><?php endif; ?></div>
<div class="ts-col" style="padding:4px 20px 18px;gap:12px">
<?php foreach ($hits as $x): $best = !empty($x['best']); ?><div class="ts-hit<?= $best ? ' best' : '' ?>"><div class="rowx"><span class="gi plain"><i class="ic i-<?= $x['module'] === 'air' ? 'plane' : 'ship' ?>" aria-hidden="true"></i></span><span class="tx"><b class="mono"><?= h($x['ref']) ?></b><small><?= h($x['sub']) ?></small></span><?php ob_start(); ?><button type="button" class="tbtn<?= $best ? ' pri wide' : '' ?>" data-sl-action="ajax/sl/prealert_ajax.php" data-p-op="link" data-p-id="<?= $sel ?>" data-p-module="<?= h($x['module']) ?>" data-p-order_id="<?= (int) $x['id'] ?>"<?= $best ? '' : ' data-sl-confirm="' . h('Match this pre-alert to ' . $x['ref'] . '?') . '"' ?> data-sl-reload>Match</button><?php $go = ob_get_clean(); if (!$best) echo $go; ?></div><?php if ($x['why']): ?><div class="ts-why"><?php foreach ($x['why'] as $w): ?><span><i class="ic ic-sm i-check" aria-hidden="true"></i><?= h($w) ?></span><?php endforeach; ?></div><?php endif; ?><?= $best ? $go : '' ?></div><?php endforeach; ?>
<form class="ts-col" style="gap:10px" data-sl-form data-sl-reload method="post" action="ajax/sl/prealert_ajax.php"><input type="hidden" name="op" value="link"><input type="hidden" name="id" value="<?= $sel ?>"><label class="fld">Parcel number<input class="mono" name="ref" required autocomplete="off" autocapitalize="characters"></label><button type="submit" class="tbtn wide">Match by number</button></form></div><?php endif; ?>
<?php if ($r['open'] && ($d['canShipment'] || $d['canPackage'])): ?><div class="ph in"><h2>Register it now</h2></div><div class="ts-2" style="padding:4px 20px 20px"><?php if ($d['canShipment']): ?><a class="tbtn" href="courier_add.php?prealert_id=<?= $sel ?>"><i class="ic i-plane" aria-hidden="true"></i>By air</a><?php endif; ?><?php if ($d['canPackage']): ?><a class="tbtn" href="<?= h(sl_route('NewPackage', ['prealert_id' => $sel])) ?>"><i class="ic i-ship" aria-hidden="true"></i>By sea</a><?php endif; ?></div><?php endif; ?>
</section>
</div></main>
<?php endif; ?>
<?php if ($d['canAdd'] && $d['openForm']): ?><script>document.addEventListener('DOMContentLoaded', function () { SL.sheet('new'); });</script><?php endif; ?>
