<?php
/**
 * M-ConsolDetail: one air or sea consolidation (consolidate_view.php?id=&type=). Same $d as the web page
 * (views/sl/data/consolidations.php sl_consolidationDetailData); actions are the web page's links, gated by $d['can'].
 */
require_once __DIR__ . '/_e.php';
$slPhone['nav'] = 'staff'; $slPhone['tab'] = 'Menu';
$can = $d['can'];
$info = [];
foreach ($d['info'] as [$k, $v]) $info[$k] = $v;
$route = $info['Route'] ?? '';
$ref = $d['sea'] ? ($info['Bill of lading'] ?? '') : ($info['Master air waybill'] ?? '');
$eta = $d['map']['eta'] ?? 'Not set';
$pct = (int) preg_replace('/\D/', '', $d['capS']);
$list = $d['rows'];
$show = array_slice($list, 0, 25);
?>
<?php
$add = sl_route('ConsolidationDetail', ['id' => $d['cid'], 'type' => $d['type'], 'add' => 1]) . '#packages';
$plan = sl_route('ConsolidationDetail', ['id' => $d['cid'], 'type' => $d['type'], 'plan' => 1]);
$blank = 'target="_blank" rel="noopener"';
$staffRow = sl_userIs('staff'); // the scanning screens are for staff; customers open their own consolidation here
$rows = array_filter([
    $can['edit'] !== '' ? ['icon' => 'edit', 'label' => 'Edit consolidation', 'href' => $can['edit']] : null,
    !empty($d['canEdit']) ? ['icon' => 'plus', 'label' => 'Add or remove parcels', 'href' => $add] : null,
    ['icon' => 'layers', 'label' => 'Load plan', 'href' => $plan],
    $staffRow ? ['icon' => 'scan', 'label' => 'Load check', 'sub' => 'Scan parcels on', 'href' => 'load_check.php?id=' . (int) $d['cid'] . '&t=' . $d['type']] : null,
    $staffRow ? ['icon' => 'download', 'label' => 'Unload', 'sub' => 'Count parcels off', 'href' => 'unload.php?id=' . (int) $d['cid'] . '&t=' . $d['type']] : null,
    $staffRow ? ['icon' => 'image', 'label' => 'Status pictures', 'href' => 'status_pictures.php?id=' . (int) $d['cid'] . '&t=' . $d['type']] : null,
    $can['track'] !== '' ? ['icon' => 'sliders', 'label' => 'Update status', 'href' => $can['track']] : null,
    $can['label'] !== '' ? ['icon' => 'tag', 'label' => 'Print labels', 'href' => $can['label'], 'attrs' => $blank] : null,
    $can['packing'] !== '' ? ['icon' => 'print', 'label' => 'Packing list', 'href' => $can['packing'], 'attrs' => $blank] : null,
    $can['print'] !== '' ? ['icon' => 'file', 'label' => 'Manifest', 'href' => $can['print'], 'attrs' => $blank] : null,
    $can['deliver'] !== '' ? ['icon' => 'check', 'label' => 'Hand over', 'href' => $can['deliver']] : null,
    !empty($d['other']) ? ['icon' => $d['other']['type'] === 'sea' ? 'ship' : 'plane', 'label' => 'Switch to ' . ($d['other']['type'] === 'sea' ? 'sea' : 'air') . ' version', 'href' => sl_route('ConsolidationDetail', ['id' => $d['other']['id'], 'type' => $d['other']['type']])] : null,
]);
$icons = ['route' => 'route', 'waybill' => 'file', 'lading' => 'file', 'airline' => 'plane', 'line' => 'ship', 'carrier' => 'truck', 'seal' => 'lock', 'arriv' => 'calendar', 'date' => 'calendar', 'depart' => 'calendar', 'weight' => 'box', 'office' => 'warehouse', 'flight' => 'plane', 'vessel' => 'ship', 'container' => 'box', 'customer' => 'users', 'total' => 'dollar', 'charge' => 'dollar', 'pay' => 'card'];
?>
<?= sl_eTop($d['code'] . ' · ' . ($d['sea'] ? 'Sea' : 'Air'), '', sl_route('Consolidations', ['mode' => $d['type']]), $rows) ?>
<main class="mx-body">
<?php if ($d['flash'] !== ''): ?><div class="mx-ban ok" role="status"><i class="ic ic-sm i-check" aria-hidden="true"></i><span><?= h($d['flash']) ?></span></div><?php endif; ?>
<section class="mx-hero <?= $d['pkN'] && !empty($d['map']['arrived']) ? 'h-ok' : '' ?>">
<div class="mx-hk"><?= h($route) ?><?= $ref !== '' && $ref !== 'Not set' ? ' · ' . ($d['sea'] ? 'B/L ' : 'AWB ') . h($ref) : '' ?><span class="mx-tag"><?= h(sl_eSt($d['st'])) ?></span></div>
<b class="mx-hv"><?= h($d['wt']) ?></b>
<small><?= sl_num($d['pkN']) ?> parcel<?= $d['pkN'] === 1 ? '' : 's' ?> · <?= sl_num($d['custN']) ?> customer<?= $d['custN'] === 1 ? '' : 's' ?><?= in_array($eta, ['Not set', '', '—'], true) ? '' : ' · due ' . h($eta) ?> · <?= h($d['capS']) ?></small>
<div class="mx-prog" role="img" aria-label="<?= h($d['capS']) ?>"><i style="width:<?= min(100, $pct) ?>%"></i></div>
</section>
<?php
$acts = [];
if (!empty($d['canEdit'])) $acts[] = [$add, 'scan', 'Add parcel'];
elseif ($can['edit'] !== '') $acts[] = [$can['edit'], 'edit', 'Edit'];
if ($can['packing'] !== '') $acts[] = [$can['packing'], 'print', 'Packing list'];
if ($can['print'] !== '') $acts[] = [$can['print'], 'file', 'Manifest'];
if ($can['notify']) $acts[] = [sl_route('Broadcast', ['consolidation' => $d['code']]), 'send', 'Notify all'];
if (count($acts) < 4) $acts[] = [$plan, 'layers', 'Load plan']; // M-LoadPlan
if ($can['label'] !== '' && count($acts) < 4) $acts[] = [$can['label'], 'tag', 'Labels'];
?>
<?php if ($acts): ?>
<section class="mx-act c<?= count($acts) >= 4 ? 4 : max(3, count($acts)) ?>"><?php foreach (array_slice($acts, 0, 4) as [$u, $ic, $l]): ?><a href="<?= h($u) ?>"<?= in_array($ic, ['print', 'file', 'tag'], true) ? ' target="_blank" rel="noopener"' : '' ?>><span><i class="ic i-<?= h($ic) ?>" aria-hidden="true"></i></span><small><?= h($l) ?></small></a><?php endforeach; ?></section>
<?php endif; ?>
<?= sl_mxSec('Packing list', $can['packing'] !== '' && $d['pkN'] > 0 ? 'All ' . $d['pkN'] : '', $can['packing']) ?>
<?php if ($show): ?>
<section class="mx-card mx-list">
<?php foreach ($show as $r): ?>
<a class="mx-row<?= $r['cls'] === 'mut' ? ' mut' : '' ?>" href="<?= h($r['href']) ?>"><span class="mx-rm"><b><?= h($r['name']) ?></b><small><?= h($r['id'] . (in_array($r['what'], ['—', ''], true) ? '' : ' · ' . $r['what'])) ?></small><?php if ($r['post'] !== '—'): ?><small class="mono"><?= h($r['post']) ?></small><?php endif; ?></span><span class="mx-rr"><b><?= h($r['w']) ?></b><small><?= h(sl_eSt($r['stL'])) ?></small></span></a>
<?php endforeach; ?>
</section>
<?php if (count($list) > count($show)): ?><p class="mx-note">Showing <?= count($show) ?> of <?= count($list) ?> parcels. Open the packing list for all of them.</p><?php endif; ?>
<?php else: ?>
<?= sl_phoneState('box', 'No parcels yet', 'Parcels added to this load show here.', !empty($d['canEdit']) ? [['Add parcels', $add]] : []) ?>
<?php endif; ?>
<?= sl_mxSec('Details') ?>
<section class="mx-card mx-kv">
<?php foreach ($d['info'] as [$k, $v]): if (in_array($v, ['—', 'Not set', ''], true)) continue; $ic = 'info'; foreach ($icons as $w => $i) if (stripos($k, $w) !== false) { $ic = $i; break; } ?><?= sl_eKv($ic, $k, h($v)) ?><?php endforeach; ?>
</section>
<div class="mx-btns">
<?php if ($can['track'] !== '' && !in_array(sl_eSt($d['st']), ['Delivered', 'Picked up'], true)): ?><a class="mx-btn" href="<?= h($can['track']) ?>">Update status</a><?php endif; ?>
<?php if ($can['deliver'] !== ''): ?><a class="mx-btn sec" href="<?= h($can['deliver']) ?>">Hand over</a><?php endif; ?>
</div>
<?php if ($user->cdp_hasPermission('view_tools')): ?><section class="mx-card mx-list"><?= sl_eGo('image', 'Status pictures', 'A picture for each stage', sl_route('StatusPictures')) ?></section><?php endif; ?>
<?php if (!empty($d['adding'])): // ?add=1: add waiting parcels, take parcels off (the web page's own panel)
$sea = $d['sea'];
$self = sl_route('ConsolidationDetail', ['id' => $d['cid'], 'type' => $d['type']]);
if (!cdp_canExportData()) $can['packingX'] = $d['can']['packingX'] = ''; // the Excel file is an export: administrators only
include CDP_ROOT . '/views/sl/pages/partials/con_load_plan.php';
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pages/ConLoadPlan.css')) ?>">
<script defer src="<?= h(cdp_asset('dataJs/sl/consolidation_load_plan.js')) ?>"></script>
<?php endif; ?>
</main>
