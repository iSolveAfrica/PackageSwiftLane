<?php
/**
 * T-Warehouse: the shelves by how long parcels wait, and the parcels of the chosen bay. Same $d as the web page
 * (views/sl/data/warehouse.php sl_warehouseData); bays are counted from sl_whReady() like the phone screen.
 * ?bay= a bay name, "none", "late" or "uncleared"; ?q= searches every ready parcel. Moving posts warehouse_ajax.php op=move.
 */
require_once CDP_ROOT . '/views/sl/phone/_e.php';
$slPhone['nav'] = 'staff';
$slPhone['scripts'][] = 'dataJs/sl/tablet/ops.js';
$S = $d['stats'];
$wait = (int) $S['waitDays'];
$all = sl_whRowsOut(sl_whReady('', [], 3000));
$bays = [];
foreach ($all as $r) if ($r['bay'] !== '—') { $b = &$bays[$r['bay']]; $b = ['n' => ($b['n'] ?? 0) + 1, 'dn' => max($b['dn'] ?? 0, $r['dn'])]; unset($b); }
$used = [];
foreach ($d['bays'] as $b) if ($b['c'] !== 'h0') $used[$b['n']] = 1; // a bay may hold parcels that are not ready yet
$names = array_column($d['bays'], 'n');
$other = array_values(array_diff(array_keys($bays), $names)); // bays named by hand
$sel = is_string($_GET['bay'] ?? null) ? $_GET['bay'] : '';
if (!in_array($sel, array_merge(['none', 'late', 'uncleared', 'all'], $names, $other), true)) $sel = '';
if ($sel === '') { uasort($bays, fn($a, $b) => $b['dn'] <=> $a['dn']); $sel = $S['noBay'] || !$bays ? 'none' : (string) array_key_first($bays); }
$q = $d['q'];
$pick = ['none' => fn($r) => $r['bay'] === '—', 'late' => fn($r) => $r['dn'] > $wait, 'uncleared' => fn($r) => !$r['cleared'], 'all' => fn($r) => true][$sel] ?? fn($r) => $r['bay'] === $sel;
$rows = $q !== '' ? $d['rows'] : array_values(array_filter($all, $pick));
usort($rows, fn($a, $b) => $b['dn'] <=> $a['dn']);
$found = $q !== '' ? (int) $d['count'] : count($rows);
$title = $q !== '' ? 'Found' : (['none' => 'No bay yet', 'late' => 'Over ' . $wait . ' days', 'uncleared' => 'Not cleared', 'all' => 'On the shelves'][$sel] ?? 'Bay ' . $sel);
$age = fn(int $n) => $n > $wait ? 'r' : ($n > 7 ? 'a' : 'g');
$days = fn(int $n) => $n === 0 ? 'Today' : $n . ' day' . ($n === 1 ? '' : 's');
$canPrint = $user->cdp_hasPermission('print_label');
$to = fn(string $b) => h(sl_url(['bay' => $b, 'q' => null, 'page' => null]));
$tiles = [
    ['warehouse', 'On shelves', sl_num($S['ready']), 'note' => sl_num($S['customers']) . ' customer' . ((int) $S['customers'] === 1 ? '' : 's'), 'href' => sl_url(['bay' => 'all', 'q' => null, 'page' => null]), 'attrs' => 'data-tb-swap'],
    ['clock', 'Over ' . $wait . ' days', sl_num($S['past']), 'note' => $S['past'] ? 'Longest ' . $days((int) $S['oldest']) : 'Nobody waits too long', 'tone' => $S['past'] ? 'dn' : 'up', 'href' => sl_url(['bay' => 'late', 'q' => null, 'page' => null]), 'attrs' => 'data-tb-swap'],
    ['receipt', 'Not cleared', sl_num($S['clearance']), 'note' => $S['clearance'] ? 'To be paid' : 'All can go', 'tone' => $S['clearance'] ? 'wn' : 'up', 'href' => sl_url(['bay' => 'uncleared', 'q' => null, 'page' => null]), 'attrs' => 'data-tb-swap'],
    ['inbox', 'To shelve', sl_num($S['noBay']), 'note' => $S['noBay'] ? 'No bay yet' : 'All in a bay', 'tone' => $S['noBay'] ? 'wn' : 'up', 'href' => sl_url(['bay' => 'none', 'q' => null, 'page' => null]), 'attrs' => 'data-tb-swap'],
    ['grid', 'Bays in use', sl_num($d['full']) . ' of ' . sl_num($d['bayN']), 'note' => sl_num($d['free']) . ' free'],
];
if (!$d['hasBay']) unset($tiles[3], $tiles[4]);
$more = sl_phoneMayRows([
    ['icon' => 'check', 'label' => 'Ready to hand over', 'href' => 'handover_ready.php'],
    $user->cdp_hasPermission(['view_warehouse_pickups', 'view_warehouse_delivery']) ? ['icon' => 'truck', 'label' => 'Pickups', 'href' => sl_route('WarehousePickups')] : null,
    ['icon' => 'scan', 'label' => 'Scan', 'href' => 'scan.php'],
    $user->cdp_hasPermission(['print_label', 'print_package']) ? ['icon' => 'print', 'label' => 'Print jobs', 'href' => 'print_jobs.php'] : null,
    $canPrint ? ['icon' => 'edit', 'label' => 'Label settings', 'href' => sl_route('LabelStudio')] : null,
    ['icon' => 'search', 'label' => 'Locker search', 'href' => sl_route('LockerSearch')],
]);
sl_phoneSheet('more', 'More actions', implode('', array_map('sl_phoneSheetRow', $more)));
$row = fn($r) => ($r['module'] === 'sea' ? 'p' : 'a') . $r['oid'];
$pay = fn($r) => !$r['cleared'] ? 'Not cleared' : ($r['verified'] ? 'Code checked' : ($r['code'] === 'No code yet' ? 'No code yet' : 'Code sent'));
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/tablet/ops.css')) ?>">
<?= sl_tabletTop('Warehouse', date('l j F'), sl_tabletIcon('more', 'More actions', '', 'data-sheet="more" aria-haspopup="dialog"') . ($d['canHand'] ? '<a class="tbtn" href="' . h(sl_route('HandOut')) . '"><i class="ic i-key" aria-hidden="true"></i>Hand out</a>' : '') . ($user->cdp_hasPermission(['package_intake', 'add_package']) ? '<a class="tbtn pri" href="' . h(sl_route('PackageIntake')) . '"><i class="ic i-inbox" aria-hidden="true"></i>Receive parcels</a>' : '')) ?>
<main class="tc fit"><?= sl_tabletTiles(array_values($tiles), true) ?><div class="op-floor">
<section class="pn scr" aria-label="Shelves" data-tb-part="floor"><div class="op-rows">
<form method="get" action="<?= h(sl_route('Warehouse')) ?>" role="search" data-tb-swap><label class="srch"><i class="ic i-search" aria-hidden="true"></i><input type="search" name="q" value="<?= h($q) ?>" aria-label="Find a parcel or customer" placeholder="Name, locker, phone or tracking" autocomplete="off" enterkeyhint="search"></label></form>
<div class="op-spots"><a class="op-spot<?= $q === '' && $sel === 'none' ? ' on' : '' ?>" href="<?= $to('none') ?>" data-tb-swap><b>No bay yet</b><span><?= $S['noBay'] ? sl_num($S['noBay']) . ' to put away' : 'Nothing to put away' ?></span></a>
<?php if ($d['canHand']): ?><a class="op-spot" href="<?= h(sl_route('HandOut')) ?>"><b>Counter</b><span>Hand out parcels</span></a><?php endif; ?>
<?php if (!empty($d['paNotify']['can'])): ?><a class="op-spot" href="<?= h(sl_route('PickupAging')) ?>" data-tb-pane><b>Reminders</b><span><?= $d['paNotify']['customers'] ? sl_num($d['paNotify']['customers']) . ' customers to remind' : 'Nobody due a reminder' ?></span></a><?php endif; ?></div>
<?php if ($d['hasBay']): foreach (array_merge(array_chunk($names, 10), $other ? [$other] : []) as $g): $on = count(array_filter($g, fn($n) => isset($used[$n]) || isset($bays[$n]))); ?>
<div class="op-sh"><h3><?= h($g === $other ? 'Other places' : $g[0] . ' to ' . end($g)) ?><span><?= $on ? $on . ' in use' : 'All free' ?></span></h3><div class="op-bays"><?php foreach ($g as $n): $b = $bays[$n] ?? null; $busy = isset($used[$n]); ?><a class="op-bay <?= $b ? $age($b['dn']) : ($busy ? 'u' : 'free') ?><?= $q === '' && $sel === (string) $n ? ' on' : '' ?>" href="<?= $to((string) $n) ?>" data-tb-swap aria-label="<?= h('Bay ' . $n . ', ' . ($b ? $b['n'] . ' ready, ' . $days($b['dn']) : ($busy ? 'in use' : 'free'))) ?>"><b><?= h((string) $n) ?></b><span><?= $b ? $days($b['dn']) : ($busy ? 'In use' : 'Free') ?></span></a><?php endforeach; ?></div></div>
<?php endforeach; ?>
<div class="op-key"><span><i class="g"></i>Up to 7 days</span><span><i class="a"></i>8 to <?= $wait ?> days</span><span><i class="r"></i>Over <?= $wait ?> days</span><span><i class="u"></i>In use, not ready yet</span></div>
<?php endif; ?>
</div></section>
<section class="pn clip" aria-label="<?= h($title) ?>" data-tb-part="bay" data-op-pick="bay"><div class="ph in"><div style="flex:1;min-width:0"><h2 style="font-size:19px"><?= h($title) ?></h2><small style="color:var(--muted);font-size:14px"><?= sl_num($found) ?> parcel<?= $found === 1 ? '' : 's' ?></small></div><?php if ($rows && ($d['canReceive'] || $canPrint)): ?><button type="button" class="lk" data-op-all>Choose all</button><?php endif; ?></div>
<div class="op-grow" style="padding:0 8px 8px" data-tb-scroll="bay">
<?php foreach ($rows as $r): ?>
<div class="lr op-ck"><?php if ($d['canReceive'] || $canPrint): ?><input type="checkbox" data-op-i value="<?= h($row($r)) ?>" aria-label="Choose <?= h($r['id']) ?>"><?php endif; ?><a class="tx" href="<?= h($r['href']) ?>" data-tb-pane><b><?= h($r['cust']) ?></b><small><span class="mono"><?= h($r['id']) ?></span><?= $r['bay'] !== '—' && $sel !== $r['bay'] ? ' · ' . h($r['bay']) : '' ?></small></a><span class="rt"><b class="<?= ['r' => 'dn', 'a' => 'wn', 'g' => 'up'][$age($r['dn'])] ?>"><?= $days($r['dn']) ?></b><?= h($pay($r)) ?></span></div>
<?php endforeach; ?>
<?php if (!$rows): $inUse = isset($used[$sel]); ?><div class="none"><i class="ic i-<?= $q !== '' ? 'search' : 'box' ?>" aria-hidden="true"></i><b><?= $q !== '' ? 'No parcel matches' : ($inUse ? 'In use' : ($sel === 'none' ? 'Every parcel has a bay' : (in_array($sel, ['late', 'uncleared', 'all'], true) ? 'Nothing here' : 'This bay is free'))) ?></b><span><?= $q !== '' ? 'Try a locker, phone or tracking number' : ($inUse ? 'What is here is not ready to hand over yet' : '') ?></span></div><?php endif; ?>
</div>
<?php if ($q !== '') echo sl_tabletPager($found, (int) $d['per'], (int) $d['page']); ?>
<?php if ($rows && ($d['canReceive'] || $canPrint)): ?><div class="foot"><?php if ($d['canReceive'] && $d['hasBay']): ?><button type="button" class="tbtn pri" style="flex:1" data-op-need disabled data-sheet="dlgmove" aria-haspopup="dialog"><i class="ic i-refresh" aria-hidden="true"></i>Move<em data-n></em></button><?php endif; ?><?php if ($canPrint): ?><a class="tbtn" style="flex:1" href="print_my_labels.php" target="_blank" rel="noopener" data-op-need data-op-print="print_my_labels.php?size=46&amp;items="><i class="ic i-print" aria-hidden="true"></i>Labels<em data-n></em></a><?php endif; ?></div><?php endif; ?>
</section>
<?php if ($all): $long = $all; usort($long, fn($a, $b) => $b['dn'] <=> $a['dn']); ?>
<section class="pn clip op-pt" aria-label="Waiting longest"><div class="ph in"><h2>Waiting longest</h2><?php if ($user->cdp_hasPermission(['view_warehouse_pickups', 'view_warehouse_delivery'])): ?><a class="lk" href="<?= h(sl_route('WarehousePickups')) ?>">All pickups</a><?php endif; ?></div><div class="op-grow" style="padding:0 8px 8px"><?php foreach (array_slice($long, 0, 20) as $r): ?><a class="lr" href="<?= h($r['href']) ?>" data-tb-pane><span class="tx"><b><?= h($r['cust']) ?></b><small class="mono"><?= h($r['id']) ?></small></span><span class="rt"><b class="<?= ['r' => 'dn', 'a' => 'wn', 'g' => 'up'][$age($r['dn'])] ?>"><?= $days($r['dn']) ?></b><?= h($r['bay'] === '—' ? 'No bay' : $r['bay']) ?></span></a><?php endforeach; ?></div></section>
<?php endif; ?>
</div></main>
<?php
if ($d['canReceive'] && $d['hasBay']) {
    $o = ''; foreach ($names as $n) $o .= '<option value="' . h($n) . '">' . h($n . (isset($bays[$n]) ? ' · ' . $bays[$n]['n'] . ' ready' : (isset($used[$n]) ? ' · in use' : ' · free'))) . '</option>';
    sl_phoneSheet('dlgmove', 'Move to a bay', '<form class="v2-shb" id="op-move"><label class="fld">Bay<select name="bay" required><option value="">Choose a bay</option>' . $o . '</select></label><button type="submit" class="tbtn pri wide">Move</button></form>');
}
