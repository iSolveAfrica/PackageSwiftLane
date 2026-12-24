<?php
/**
 * T-LoadPlan: one load on a tablet (consolidate_view.php?id=&type=&plan=1): the parcels that wait, the parcels on board
 * and where each stands. $d = views/sl/data/consolidations.php sl_consolidationDetailData().
 * Putting on and taking off post to ajax/sl/consolidation_ajax.php (add_items, remove_items); the places (bay-row-tier)
 * are saved together through ajax/sl/consolidation_load_plan.php by dataJs/sl/phone_nb.js, as on the phone.
 */
require_once CDP_ROOT . '/views/sl/phone/_e.php';
$slPhone['tab'] = 'Menu';
$slPhone['scripts'][] = 'dataJs/sl/phone_nb.js';
$slPhone['scripts'][] = 'dataJs/sl/tablet/ship.js';
$sea = $d['sea']; $can = $d['can']; $rows = $d['rows']; $id = (int) $d['cid'];
$unit = sl_unitWord((string) ($core->weight_p ?? 'lb'));
$num = fn($v) => rtrim(rtrim(number_format((float) $v, 1), '0'), '.');
$info = array_column($d['info'], 1, 0);
$stored = sl_tableExists('cdb_consolidation_load_plans') ? sl_row('SELECT revision, positions_json FROM cdb_consolidation_load_plans WHERE mode = :m AND consolidation_id = :id', [':m' => $d['type'], ':id' => $id]) : null;
$pos = [];
foreach (json_decode($stored->positions_json ?? '[]', true) ?: [] as $p) $pos[(int) $p['id']] = $p;
$edit = $d['canEdit'];
$plan = $edit && sl_tableExists('cdb_consolidation_load_plans');
$staff = sl_userIs('staff');
$act = array_sum(array_column($rows, 'weightKg')); $vol = array_sum(array_column($rows, 'vn'));
$placed = count(array_filter($rows, fn($r) => isset($pos[$r['oid']])));
$bays = $sea ? 12 : 10;
foreach ($pos as $p) $bays = max($bays, min(100, (int) $p['bay']));
$carrier = $sea ? ($info['Shipping line'] ?? '—') : ($info['Carrier'] ?? '—');
$eta = $d['map']['eta'];
$wait = $edit ? $d['avail'] : [];
$q = fn(array $p) => http_build_query(['id' => $id, 'type' => $d['type']] + $p);
$blank = 'target="_blank" rel="noopener"';
$menu = array_filter([
    ['icon' => 'file', 'label' => 'All about this load', 'href' => sl_route('ConsolidationDetail', ['id' => $id, 'type' => $d['type']]), 'attrs' => 'data-tb-pane'],
    $can['edit'] !== '' ? ['icon' => 'edit', 'label' => 'Edit load', 'href' => $can['edit']] : null,
    $can['track'] !== '' ? ['icon' => 'route', 'label' => 'Update status', 'href' => $can['track'], 'attrs' => 'data-tb-pane'] : null,
    $can['packing'] !== '' ? ['icon' => 'print', 'label' => 'Packing list', 'href' => $can['packing'], 'attrs' => $blank] : null,
    $can['print'] !== '' ? ['icon' => 'file', 'label' => 'Manifest', 'href' => $can['print'], 'attrs' => $blank] : null,
    $can['packingX'] !== '' && cdp_canExportData() ? ['icon' => 'download', 'label' => 'Packing list for Excel', 'href' => $can['packingX']] : null,
    $can['label'] !== '' ? ['icon' => 'tag', 'label' => 'Print labels', 'href' => $can['label'], 'attrs' => $blank] : null,
    $staff ? ['icon' => 'image', 'label' => 'Status pictures', 'href' => 'status_pictures.php?id=' . $id . '&t=' . $d['type'], 'attrs' => 'data-tb-pane'] : null,
    $can['deliver'] !== '' ? ['icon' => 'check', 'label' => 'Hand over', 'href' => $can['deliver']] : null,
]);
foreach ($d['files'] as $f) $menu[] = ['icon' => 'file', 'label' => $f['name'], 'href' => $f['url'], 'attrs' => $blank];
$steps = '<div class="stp" style="padding:18px 24px 20px">';
foreach ($d['steps'] as $s) $steps .= '<div class="' . ($s['cls'] === 'now' ? 'now' : ($s['cls'] === 'done' ? 'ok' : '')) . '"><i><i class="ic ic-sm i-' . ($s['cls'] === 'done' ? 'check' : ($s['cls'] === 'now' ? ($sea ? 'ship' : 'plane') : 'clock')) . '" aria-hidden="true"></i></i><div><b>' . h($s['t']) . '</b><small>' . h($s['d'] ?: 'Not yet') . '</small></div></div>';
sl_phoneSheet('more', $d['code'], implode('', array_map('sl_phoneSheetRow', $menu)) . $steps . '</div>');
if ($edit) sl_phoneSheet('off', 'Take off', '<form class="ts-col ts-sh" data-sl-form data-sl-reload action="ajax/sl/consolidation_ajax.php" method="post"><input type="hidden" name="op" value="remove_items"><input type="hidden" name="id" value="' . $id . '"><input type="hidden" name="type" value="' . h($d['type']) . '"><input type="hidden" name="ids" data-lp-off><label class="fld">Goes back as<select name="status_courier" required>' . sl_eOpts($d['poolStatuses'], 'mod_style', 4) . '</select></label><label class="fld">Note in tracking<input name="comments" maxlength="200" autocomplete="off"></label><button type="submit" class="tbtn bad wide">Take off</button></form>');
$tabs = $staff ? '<nav class="ts-seg" aria-label="This load"><a class="on" aria-current="page" href="' . h(sl_url([])) . '">Plan</a><a href="load_check.php?id=' . $id . '&amp;t=' . h($d['type']) . '">Check</a><a href="unload.php?id=' . $id . '&amp;t=' . h($d['type']) . '">Unload</a></nav>' : '';
$box = function (array $r, string $attrs, string $corner = '') use ($num, $unit): string {
    return '<button type="button" class="ts-pb" aria-pressed="false" ' . $attrs . ' data-nb-text="' . h(mb_strtolower($r['name'] . ' ' . $r['lock'] . ' ' . $r['id'] . ' ' . $r['post'] . ' ' . $r['what'])) . '"><span class="ts-kg">' . h($num($r['weightKg'] ?? $r['wn'])) . '<small>' . h($unit) . '</small>' . $corner . '</span><b>' . h($r['name']) . '</b><small>' . h($r['id']) . '</small></button>';
};
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/tablet/ship.css')) ?>">
<?= sl_tabletTop($d['code'], implode(' · ', array_filter([stripos($d['st'], 'consolid') === 0 ? 'Loading' : sl_eSt($d['st']), $carrier !== '—' ? $carrier : '', $eta !== 'Not set' && !$d['map']['arrived'] ? 'due ' . $eta : ''])), $tabs . sl_tabletIcon('more', 'More for this load', '', 'data-sheet="more" aria-haspopup="dialog"') . ($plan && $rows ? '<button type="submit" form="ts-plan" class="tbtn pri">Save plan</button>' : ''), sl_route('Consolidations', ['mode' => $d['type']])) ?>
<main class="tc fit">
<section class="pn ts-lh" aria-label="This load"><div class="ts-lw"><div class="rowx"><b><?= h($num($act)) ?> <?= h($unit) ?></b><span class="push<?= $rows && $placed === count($rows) ? ' up' : '' ?>" data-lp-count<?= $rows ? '' : ' hidden' ?>><?= $placed ?> of <?= count($rows) ?> placed</span></div><div class="bar"><i data-lp-bar style="width:<?= $rows ? round($placed / count($rows) * 100) : 0 ?>%"></i></div></div>
<dl><div><dt>Parcels</dt><dd><?= count($rows) ?></dd></div><div><dt>Customers</dt><dd><?= (int) $d['custN'] ?></dd></div><div><dt>By size</dt><dd><?= h($num($vol) . ' ' . $unit) ?></dd></div><div><dt>Charged for</dt><dd><?= h($num(max($act, $vol)) . ' ' . $unit) ?></dd></div><div><dt><?= $sea ? 'Bill of lading' : 'Air waybill' ?></dt><dd><?= h($sea ? ($info['Bill of lading'] ?? 'Not set') : ($info['Master air waybill'] ?? 'Not set')) ?></dd></div></dl></section>
<div class="ts-lp<?= $edit ? '' : ' one' ?>">
<?php if ($edit): ?><section class="pn ts-form" aria-label="Waiting"><form data-sl-form data-sl-reload method="post" action="ajax/sl/consolidation_ajax.php" data-lp-add><input type="hidden" name="op" value="add_items"><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="type" value="<?= h($d['type']) ?>"><input type="hidden" name="ids">
<div class="ph in"><h2>Waiting</h2><span class="ts-n"><?= count($wait) ?></span><?php if ($wait): ?><button type="button" class="tbtn" data-lp-all>Choose all</button><?php endif; ?></div>
<div style="padding:0 16px 10px"><label class="srch" style="max-width:none"><i class="ic i-search" aria-hidden="true"></i><input type="search" data-nb-search="#ts-wait" aria-label="Customer or parcel" placeholder="Customer or parcel" autocomplete="off"></label></div>
<div class="ts-bs" id="ts-wait"><?php foreach ($wait as $r) echo $box($r, 'data-lp-w="' . (int) $r['oid'] . '"', $r['dg'] ? '<em>Dangerous</em>' : ''); ?></div><?php if (!$wait): ?><div class="none"><i class="ic i-box" aria-hidden="true"></i><b><?= $d['q'] !== '' ? 'Nothing matches' : 'Nothing is waiting' ?></b></div><?php endif; ?>
<div class="ts-pbar" data-lp-addbar hidden><b data-lp-addn></b><button type="submit" class="tbtn pri push">Put on board</button></div></form></section><?php endif; ?>
<section class="pn ts-form" aria-label="On board"><form id="ts-plan" data-nb-positions="<?= $plan ? 'ajax/sl/consolidation_load_plan.php' : '' ?>" data-id="<?= $id ?>" data-type="<?= h($d['type']) ?>" data-revision="<?= (int) ($stored->revision ?? 0) ?>" data-unit="<?= h($unit) ?>">
<div class="ph in"><h2>On board</h2><span class="ts-n"><?= count($rows) ?></span></div>
<?php if ($rows): ?><div class="ts-bay<?= $sea ? ' sea' : '' ?>" role="group" aria-label="Places"><?php for ($b = 1; $b <= $bays; $b++): ?><button type="button" data-lp-bay="<?= $b ?>"><i></i><b><?= $b ?></b><small></small></button><?php endfor; ?></div><?php endif; ?>
<div class="ts-bs" id="ts-on"><?php foreach ($rows as $r): $p = $pos[$r['oid']] ?? null; $v = $p ? $p['bay'] . '-' . $p['row'] . '-' . $p['tier'] : ''; ?><?= $box($r, 'data-lp-o="' . (int) $r['oid'] . '" data-w="' . h((string) $r['weightKg']) . '" data-href="' . h($r['href']) . '"' . ($r['canDel'] ? ' data-del' : ''), '<em data-lp-at>' . ($p ? (int) $p['bay'] : '') . '</em>') ?><input type="hidden" name="pos[<?= (int) $r['oid'] ?>]" value="<?= h($v) ?>" aria-label="Position of <?= h($r['id']) ?>"><?php endforeach; ?></div>
<?php if (!$rows): ?><div class="none"><i class="ic i-<?= $sea ? 'ship' : 'plane' ?>" aria-hidden="true"></i><b>Nothing on board</b></div><?php endif; ?>
<div class="ts-pbar" data-lp-bar2 hidden><b data-lp-n></b><?php if ($plan): ?><label class="ts-ps" data-lp-one>Place<input data-lp-pos class="mono" placeholder="1-1-1" pattern="\d{1,3}-\d{1,2}-\d{1,2}" inputmode="numeric" autocomplete="off" aria-label="Bay, row and tier"></label><?php endif; ?><a class="tbtn push" data-lp-open data-tb-pane href="#">Open</a><?php if ($edit): ?><button type="button" class="tbtn" data-sheet="off" aria-haspopup="dialog" data-lp-offb>Take off</button><?php endif; ?></div>
<p class="ts-msg" data-nb-posmsg role="status"></p></form></section>
</div></main>
