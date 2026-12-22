<?php
/**
 * M-LoadPlan: the load plan of one air or sea consolidation on a staff phone (consolidate_view.php?id=&type=&plan=1).
 * Same $d as the consolidation page (views/sl/data/consolidations.php sl_consolidationDetailData): rows with real
 * weights, pieces and customers; cargo positions (bay-row-tier) from cdb_consolidation_load_plans, saved through
 * ajax/sl/consolidation_load_plan.php like the web load plan (dataJs/sl/consolidation_load_plan.js).
 */
require_once CDP_ROOT . '/helpers/sl_mx.php';
require_once CDP_ROOT . '/views/sl/data/phone_towers.php';
require_once __DIR__ . '/_nb.php';
require_once __DIR__ . '/_e.php';
$slPhone['tab'] = 'Menu';
$sea = !empty($d['sea']);
$can = $d['can'];
$rows = $d['rows'];
$unit = (string) ($core->weight_p ?? 'lbs');
$fmtW = fn($v) => rtrim(rtrim(number_format((float) $v, 1), '0'), '.') . ' ' . $unit;
$info = [];
foreach ($d['info'] as [$k, $v]) $info[$k] = $v;
$map = $d['map'] ?? [];
$lane = $map['lane'] ?? ['from' => ['code' => '', 'city' => ''], 'to' => ['code' => '', 'city' => '']];
$stageNow = 0;
foreach ($d['steps'] as $si => $st) { if ($st['cls'] === 'now') $stageNow = $si + 1; elseif ($st['cls'] === 'done') $stageNow = max($stageNow, $si + 2); }
$pct = $stageNow < 3 && empty($map['arrived']) ? 0 : (int) ($map['pct'] ?? 0);
$arrived = !empty($map['arrived']);
$stored = sl_tableExists('cdb_consolidation_load_plans') ? sl_row('SELECT revision, positions_json FROM cdb_consolidation_load_plans WHERE mode = :m AND consolidation_id = :id', [':m' => $d['type'], ':id' => $d['cid']]) : null;
$positions = json_decode($stored->positions_json ?? '[]', true) ?: [];
$posMap = []; $bays = [];
foreach ($positions as $p) { $posMap[(int) $p['id']] = $p; $b = (int) ($p['bay'] ?? 0); if ($b > 0) $bays[$b] = ($bays[$b] ?? 0) + 1; }
$editable = !empty($d['canEdit']) && sl_tableExists('cdb_consolidation_load_plans');
$tag = $editable ? 'div' : 'a';
$actual = 0.0; $vol = 0.0; $heavy = null; $groups = [];
foreach ($rows as $r) {
    $actual += (float) $r['weightKg']; $vol += (float) $r['vn'];
    if (!$heavy || (float) $r['weightKg'] > (float) $heavy['weightKg']) $heavy = $r;
    $k = $r['name'] . '|' . $r['lock'];
    $groups[$k] ??= ['name' => $r['name'], 'lock' => $r['lock'], 'ini' => $r['ini'], 'w' => 0.0, 'rows' => []];
    $groups[$k]['w'] += (float) $r['weightKg'];
    $groups[$k]['rows'][] = $r;
}
uasort($groups, fn($a, $b) => strcasecmp($a['name'], $b['name']));
$charge = max($actual, $vol);
$peakW = max($actual, $vol, 0.001);
$ref = $sea ? ($info['Bill of lading'] ?? 'Not set') : ($info['Master air waybill'] ?? 'Not set');
$seal = $sea ? ($info['Seal'] ?? '—') : ($info['Seals / ULD'] ?? '—');
$carrier = $sea ? ($info['Shipping line'] ?? '—') : ($info['Carrier'] ?? '—');
$departs = $sea ? explode(' · ', (string) ($info['Sailed · ETA'] ?? '—'))[0] : ($info['Departs'] ?? '—');
$view = ($_GET['craft'] ?? '') === 'ship' ? 'sea' : (($_GET['craft'] ?? '') === 'aircraft' ? 'air' : $d['type']);
$firstBay = $bays ? (int) array_key_first($bays) : 0;
$slPhone['scripts'] = array_merge((array) $slPhone['scripts'], ['dataJs/sl/phone_nb.js']);
$back = sl_route('ConsolidationDetail', ['id' => $d['cid'], 'type' => $d['type']]);
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-nb.css')) ?>">
<?= sl_eCss() ?>
<?= sl_phoneTop($d['code'] . ' load plan', ($sea ? 'Sea' : 'Air') . ' · ' . $carrier, ['back' => $back], sl_phoneMore(sl_eMoreRows($d['code'] . ' load plan'))) ?>
<main class="mx-body">
<section class="mx-card nb-fl">
<div class="nb-flh"><span class="mx-li"><i class="ic <?= $sea ? 'i-ship' : 'i-plane' ?>" aria-hidden="true"></i></span><span class="mx-rm"><b><?= $sea ? 'Shipped via ' : 'Flying with ' ?><?= h($carrier) ?></b><small><?= $sea ? 'Bill of lading' : 'Master air waybill' ?> <span class="mono"><?= h($ref) ?></span><?= $seal !== '—' && $seal !== '' ? ' · ' . ($sea ? 'Seal ' : 'ULD ') . h($seal) : '' ?></small></span><span class="sl-pill <?= h($d['stCls']) ?>"><?= h(sl_eSt($d['st'])) ?></span></div>
<div class="nb-rt">
<div class="nb-end"><b><?= h($lane['from']['code']) ?></b><span><?= h($lane['from']['city']) ?></span><small><?= $stageNow < 3 ? 'Packing since' : ($sea ? 'Sailed' : 'Departed') ?> · <?= h($departs) ?></small></div>
<div class="nb-trk" role="img" aria-label="<?= $arrived ? 'Arrived' : h($pct . '% of the way') ?>"><span class="nb-line"><i style="width:<?= $pct ?>%"></i></span><span class="nb-cr" style="left:<?= $pct ?>%"><i class="ic ic-sm <?= $sea ? 'i-ship' : 'i-plane' ?>" aria-hidden="true"></i></span><small><?= $arrived ? 'Arrived' : ($pct > 0 ? h($pct . '% of the way' . (($map['onway'] ?? '') !== 'Not departed' ? ' · ' . ($map['onway'] ?? '') . ' on the way' : '')) : 'Not departed') ?></small></div>
<div class="nb-end r"><b><?= h($lane['to']['code']) ?></b><span><?= h($lane['to']['city']) ?></span><small class="<?= !empty($map['late']) ? 'bad' : '' ?>">ETA · <?= h($map['eta'] ?? 'Not set') ?><?= !empty($map['late']) ? ' · late' : '' ?></small></div></div>
</section>
<section class="mx-card nb-bay" data-unit="<?= h($unit) ?>">
<div class="nb-trh"><b><?= $view === 'sea' ? 'Container bays' : 'Main deck · cargo positions' ?></b><nav class="mx-seg" role="tablist" aria-label="Figure"><a role="tab" aria-selected="<?= $view === 'air' ? 'true' : 'false' ?>" class="<?= $view === 'air' ? 'on' : '' ?>" href="<?= h(sl_url(['craft' => 'aircraft'])) ?>#positions">Aircraft</a><a role="tab" aria-selected="<?= $view === 'sea' ? 'true' : 'false' ?>" class="<?= $view === 'sea' ? 'on' : '' ?>" href="<?= h(sl_url(['craft' => 'ship'])) ?>#positions">Ship</a></nav></div>
<span id="positions"></span>
<?= sl_nbCraft($view, $bays, $firstBay, ($view === 'sea' ? 'Container ship' : 'Cargo aircraft main deck') . ': ' . count($positions) . ' of ' . count($rows) . ' packages placed') ?>
<div class="nb-bayk"><span><i class="f"></i>Loaded</span><span><i class="s"></i>Selected</span><span><i class="e"></i>Empty</span><small><?= $bays ? 'Tap a position to list its packages' : 'No positions recorded yet' ?></small></div>
<div class="nb-bays" data-nb-bays><?php if ($firstBay): $ids = []; $w = 0; foreach ($rows as $r) if ((int) ($posMap[$r['oid']]['bay'] ?? 0) === $firstBay) { $ids[] = $r['id']; $w += (float) $r['weightKg']; } ?><b>Position <?= $firstBay ?></b><small><?= count($ids) ?> package<?= count($ids) === 1 ? '' : 's' ?> · <?= h($fmtW($w)) ?> · <?= h(implode(', ', $ids)) ?></small><?php else: ?><b>Nothing placed</b><small><?= $editable ? 'Record bay, row and tier for each package below, then save.' : 'Cargo positions are recorded by the people who edit this consolidation.' ?></small><?php endif; ?></div>
<div data-nb-baylist hidden><?php foreach ($rows as $r): $p = $posMap[$r['oid']] ?? null; ?><span data-bay="<?= (int) ($p['bay'] ?? 0) ?>" data-id="<?= h($r['id']) ?>" data-w="<?= h((string) $r['weightKg']) ?>"></span><?php endforeach; ?></div>
</section>
<?= sl_mxSec('Weight on board') ?>
<section class="mx-card nb-wt">
<div class="nb-wtg"><div><small><i class="ic ic-sm i-box" aria-hidden="true"></i> Packages</small><b><?= count($rows) ?></b></div><div><small><i class="ic ic-sm i-users" aria-hidden="true"></i> Customers</small><b><?= (int) $d['custN'] ?></b></div><div><small><i class="ic ic-sm i-layers" aria-hidden="true"></i> Pieces</small><b><?= (int) $d['pcsN'] ?></b></div><div><small><i class="ic ic-sm i-gauge" aria-hidden="true"></i> Actual weight</small><b><?= h($fmtW($actual)) ?></b></div><div><small><i class="ic ic-sm i-grid" aria-hidden="true"></i> <?= $sea ? 'Volume' : 'Volumetric' ?></small><b><?= h($fmtW($vol)) ?></b></div><div><small><i class="ic ic-sm i-tag" aria-hidden="true"></i> Chargeable</small><b><?= h($fmtW($charge)) ?></b></div></div>
<div class="nb-wtm"><div><span>Actual</span><b><?= h($fmtW($actual)) ?></b></div><span class="mx-trk"><i class="or" style="width:<?= (int) round($actual / $peakW * 100) ?>%"></i></span><div><span><?= $sea ? 'Volume' : 'Volumetric' ?></span><b><?= h($fmtW($vol)) ?></b></div><span class="mx-trk"><i style="width:<?= (int) round($vol / $peakW * 100) ?>%"></i></span></div>
<p class="nb-wtn"><i class="ic ic-sm i-info" aria-hidden="true"></i><span><?php if ($heavy): ?>Heaviest package: <a class="mono" href="<?= h($heavy['href']) ?>"><?= h($heavy['id']) ?></a> · <?= h($heavy['w']) ?> (<?= h($heavy['name']) ?>). <?php endif; ?>No weight limit is applied to this <?= $sea ? 'container' : 'consolidation' ?>.</span></p>
</section>
<?= sl_mxSec('Packages on board', $can['packing'] !== '' ? 'Packing list' : '', $can['packing']) ?>
<p class="mx-note"><?= count($rows) ?> package<?= count($rows) === 1 ? '' : 's' ?> · <?= count($groups) ?> customer<?= count($groups) === 1 ? '' : 's' ?> · <?= h($fmtW($actual)) ?>, grouped by customer. Position = bay-row-tier.</p>
<?php if ($rows): ?>
<div class="mx-srch"><label><i class="ic i-search" aria-hidden="true"></i><input type="search" data-nb-search="#nb-groups" aria-label="Customer, locker, tracking or contents" placeholder="Customer, locker, tracking or contents" autocomplete="off"></label></div>
<form id="nb-groups" data-nb-positions="<?= $editable ? 'ajax/sl/consolidation_load_plan.php' : '' ?>" data-id="<?= (int) $d['cid'] ?>" data-type="<?= h($d['type']) ?>" data-revision="<?= (int) ($stored->revision ?? 0) ?>">
<?php foreach ($groups as $g): ?>
<section class="mx-card nb-grp" data-nb-group>
<header><span class="mx-ava"><?= h($g['ini']) ?></span><span class="mx-rm"><b><?= h($g['name']) ?></b><?php if ($g['lock'] !== ''): ?><small class="mono"><?= h($g['lock']) ?></small><?php endif; ?></span><small><?= count($g['rows']) ?> package<?= count($g['rows']) === 1 ? '' : 's' ?> · <?= h($fmtW($g['w'])) ?></small></header>
<?php foreach ($g['rows'] as $r): $p = $posMap[$r['oid']] ?? null; $posL = $p ? $p['bay'] . '-' . $p['row'] . '-' . $p['tier'] : ''; ?>
<<?= $tag ?> class="nb-pk <?= h($r['cls']) ?>"<?= $editable ? '' : ' href="' . h($r['href']) . '"' ?> data-nb-text="<?= h(mb_strtolower($g['name'] . ' ' . $g['lock'] . ' ' . $r['id'] . ' ' . $r['post'] . ' ' . $r['what'])) ?>"><span class="nb-pki"><b class="mono"><?= $editable ? '<a href="' . h($r['href']) . '">' . h($r['id']) . '</a>' : h($r['id']) ?></b><small><?= h($r['what'] === '—' ? 'Contents not given' : $r['what']) ?><?= $r['pcs'] > 1 ? ' · ' . (int) $r['pcs'] . ' pcs' : '' ?></small></span><span class="nb-pkr"><b class="mono"><?= h($r['w']) ?></b><span class="sl-pill <?= h($r['stC']) ?>"><?= h(sl_eSt($r['stL'])) ?></span></span><?php if ($editable): ?><input class="nb-pos nb-posin<?= $posL === '' ? ' un' : '' ?>" name="pos[<?= (int) $r['oid'] ?>]" value="<?= h($posL) ?>" placeholder="Position" pattern="\d{1,3}-\d{1,2}-\d{1,2}" inputmode="numeric" aria-label="Position of <?= h($r['id']) ?>"><?php else: ?><span class="nb-pos<?= $posL === '' ? ' un' : '' ?>"><?= $posL !== '' ? h($posL) : 'Unplaced' ?></span><?php endif; ?></<?= $tag ?>>
<?php endforeach; ?>
</section>
<?php endforeach; ?>
<?php if ($editable): ?><p class="mx-note" data-nb-posmsg role="status">Type each position as bay-row-tier (for example 3-1-1), then save.</p><?php endif; ?>
</form>
<?php else: ?>
<?= sl_mxEmpty($sea ? 'ship' : 'plane', 'No packages on board yet', !empty($d['canEdit']) ? 'Add waiting parcels from the consolidation page.' : 'Packages appear here as they are added.', !empty($d['canEdit']) ? 'Add packages' : '', $back . '&add=1#packages') ?>
<?php endif; ?>
<?= sl_mxSec('Progress') ?>
<section class="mx-card"><ol class="mx-tl"><?php foreach ($d['steps'] as $st): ?><li class="<?= $st['cls'] === 'now' ? 'cur' : h($st['cls']) ?>"><span class="mx-td"><i class="ic ic-sm <?= $st['cls'] === 'done' ? 'i-check' : ($st['cls'] === 'now' ? ($sea ? 'i-ship' : 'i-plane') : 'i-clock') ?>" aria-hidden="true"></i></span><div><b><?= h($st['t']) ?></b><small><?= h($st['d'] ?: ($st['cls'] === '' ? 'Not yet' : '—')) ?></small></div></li><?php endforeach; ?></ol></section>
<?php if ($can['print'] !== '' || ($can['packingX'] !== '' && cdp_canExportData()) || $d['files']): ?>
<?= sl_mxSec('Documents') ?>
<section class="mx-card mx-list">
<?php if ($can['print'] !== ''): ?><a class="mx-row" href="<?= h($can['print']) ?>" target="_blank"><span class="mx-li"><i class="ic i-file" aria-hidden="true"></i></span><span class="mx-rm"><b><?= $sea ? 'Bill of lading / manifest' : 'Master air waybill / manifest' ?></b><small>PDF</small></span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></a><?php endif; ?>
<?php if ($can['packingX'] !== '' && cdp_canExportData()): ?><a class="mx-row" href="<?= h($can['packingX']) ?>"><span class="mx-li"><i class="ic i-file" aria-hidden="true"></i></span><span class="mx-rm"><b>Packing list · <?= count($rows) ?> packages</b><small>Excel</small></span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></a><?php endif; ?>
<?php foreach ($d['files'] as $f): ?><a class="mx-row" href="<?= h($f['url']) ?>" target="_blank"><span class="mx-li"><i class="ic i-paperclip" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($f['name']) ?></b><small>File</small></span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></a><?php endforeach; ?>
</section>
<?php endif; ?>
<div class="mx-btns"><?php if ($editable && $rows): ?><button type="submit" class="mx-btn" form="nb-groups">Save positions</button><?php endif; ?><?php if (!empty($d['canEdit'])): ?><a class="mx-btn sec" href="<?= h($back) ?>&add=1#packages">Add packages</a><?php endif; ?></div>
</main>
