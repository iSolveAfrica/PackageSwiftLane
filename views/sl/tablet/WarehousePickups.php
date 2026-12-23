<?php
/**
 * T-WhPickups: customers whose parcels wait at the counter, by how long, and what left the counter. $d is the web page's
 * (views/sl/data/warehouse.php sl_warehousePickupsData: hand-outs, ?days=); the queue is sl_whReady() as on the phone.
 * ?show= picks the queue (d7, d14, late, due, nobay, nocode), ?find= searches it, ?sort=name.
 */
require_once CDP_ROOT . '/views/sl/phone/_e.php';
require_once CDP_ROOT . '/views/sl/data/wh_phone.php';
$slPhone['nav'] = 'staff';
$wait = sl_warehouseStats()['wait'];
$by = [];
foreach (sl_whRowsOut(sl_whReady('', [], 3000)) as $r) {
    $c = &$by[$r['sender']];
    $c = $c ?? ['id' => $r['sender'], 'name' => $r['cust'], 'locker' => $r['locker'], 'n' => 0, 'bays' => [], 'dn' => 0, 'verified' => false, 'code' => '', 'due' => 0, 'held' => 0, 'loose' => 0, 'trk' => ''];
    $c['n']++; $c['dn'] = max($c['dn'], $r['dn']); $c['trk'] .= ' ' . $r['id'] . ' ' . $r['post'];
    if ($r['bay'] !== '—') $c['bays'][$r['bay']] = 1; else $c['loose']++;
    if (!$r['paid']) $c['due']++;
    if (!$r['cleared']) $c['held']++;
    if ($r['verified']) $c['verified'] = true;
    if ($r['code'] !== 'No code yet') $c['code'] = $r['cs'] !== '' ? 'Code sent ' . $r['cs'] : 'Code sent';
    unset($c);
}
$sets = [
    '' => ['All waiting', fn($c) => true, ''], 'd7' => ['Up to 7 days', fn($c) => $c['dn'] <= 7, 'g'], 'd14' => ['8 to ' . $wait . ' days', fn($c) => $c['dn'] > 7 && $c['dn'] <= $wait, 'a'],
    'late' => ['Over ' . $wait . ' days', fn($c) => $c['dn'] > $wait, 'r'], 'due' => ['Not paid', fn($c) => $c['due'] > 0, ''],
];
$fix = ['due' => ['lock', 'r', 'not paid'], 'nobay' => ['warehouse', 'a', 'not in a bay'], 'nocode' => ['message', 'b', 'without a code']];
$more = ['nobay' => ['Not in a bay', fn($c) => $c['loose'] > 0], 'nocode' => ['Without a code', fn($c) => $c['code'] === '' && $c['held'] < $c['n']]];
$fin = cdp_financeEnabled(); // paid or not is money: gone when finance is switched off
if (!$fin) unset($sets['due'], $fix['due']);
$show = is_string($_GET['show'] ?? null) && isset(($sets + $more)[$_GET['show']]) ? $_GET['show'] : '';
if (($_GET['tab'] ?? '') === 'overdue') $show = 'late';
$find = mb_substr(trim(is_string($_GET['find'] ?? null) ? $_GET['find'] : ''), 0, 80);
$sort = ($_GET['sort'] ?? '') === 'name' ? 'name' : '';
$count = array_map(fn($s) => count(array_filter($by, $s[1])), $sets + $more);
$list = array_filter($by, ($sets + $more)[$show][1]);
if ($find !== '') $list = array_filter($list, fn($c) => stripos($c['name'] . ' ' . $c['locker'] . ' ' . implode(' ', array_keys($c['bays'])) . $c['trk'], $find) !== false);
usort($list, $sort === 'name' ? fn($a, $b) => strcasecmp($a['name'], $b['name']) : fn($a, $b) => $b['dn'] <=> $a['dn']);
$parcels = array_sum(array_column($by, 'n'));
$top = max(1, $wait * 1.5);
$pill = fn($c) => $c['held'] === $c['n'] ? ['Not cleared', 'pending'] : (!$fin ? ['Cleared', 'delivered'] : ($c['due'] ? [$c['due'] === $c['n'] ? 'Not paid' : $c['due'] . ' not paid', 'overdue'] : ['Paid', 'delivered']));
$rows = sl_phoneMayRows([
    $d['canAging'] ? ['icon' => 'clock', 'label' => 'Waiting too long', 'href' => sl_route('PickupAging')] : null,
    ['icon' => 'check', 'label' => 'Ready to hand over', 'href' => 'handover_ready.php'],
    ['icon' => 'file', 'label' => 'Hand-out log', 'href' => sl_route('HandoverLog')],
    ['icon' => 'truck', 'label' => 'Offer home delivery', 'href' => 'delivery_offers.php'],
]);
sl_phoneSheet('more', 'More actions', implode('', array_map('sl_phoneSheetRow', $rows)));
$to = fn($c) => $d['canHand'] ? sl_route('HandOut', ['customer' => $c['id']]) : sl_route('Warehouse', ['q' => $c['locker'] ?: $c['name']]);
$days = fn(int $n) => $n === 0 ? 'Today' : $n . ' day' . ($n === 1 ? '' : 's');
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/tablet/ops.css')) ?>">
<?= sl_tabletTop('Pickups', sl_num(count($by)) . ' customer' . (count($by) === 1 ? '' : 's') . ' waiting, ' . sl_num($parcels) . ' parcel' . ($parcels === 1 ? '' : 's'), sl_tabletIcon('more', 'More actions', '', 'data-sheet="more" aria-haspopup="dialog"') . ($d['canHand'] ? '<a class="tbtn red" href="' . h(sl_route('HandOut')) . '"><i class="ic i-key" aria-hidden="true"></i>Hand out</a>' : '')) ?>
<main class="tc fit">
<nav class="op-ages" aria-label="Show" data-tb-part="ages"><?php foreach ($sets as $k => [$l, , $tone]): ?><a class="<?= trim($tone . ($k === $show ? ' on' : '')) ?>"<?= $k === $show ? ' aria-current="true"' : '' ?> href="<?= h(sl_url(['show' => $k ?: null, 'tab' => null])) ?>" data-tb-swap><b><?= sl_num($count[$k]) ?></b><span><?= h($l) ?></span></a><?php endforeach; ?></nav>
<div class="op-side op-wp"><section class="pn clip" aria-label="Customers waiting" data-tb-part="list">
<div class="rowx" style="padding:14px 16px"><form method="get" action="<?= h(sl_route('WarehousePickups')) ?>" role="search" data-tb-swap class="op-wide"><?php if ($show !== ''): ?><input type="hidden" name="show" value="<?= h($show) ?>"><?php endif; ?><?php if ($sort): ?><input type="hidden" name="sort" value="name"><?php endif; ?><label class="srch"><i class="ic i-search" aria-hidden="true"></i><input type="search" name="find" value="<?= h($find) ?>" aria-label="Name, locker, bay or parcel" placeholder="Name, locker, bay or parcel" autocomplete="off" enterkeyhint="search"></label></form><a class="tbtn" href="<?= h(sl_url(['sort' => $sort ? null : 'name'])) ?>" data-tb-swap><i class="ic i-sliders" aria-hidden="true"></i><?= $sort ? 'By name' : 'Longest first' ?></a></div>
<div class="op-grow" data-tb-scroll="rows">
<?php if ($list): ?><table class="tbl op-tbl"><thead><tr><th>Customer</th><th class="op-ls">Bay</th><th class="n">Parcels</th><th>Waiting</th><th><?= $fin ? 'Payment' : 'Clearance' ?></th><th class="op-ls">Pickup code</th><th><span class="sr-only">Open</span></th></tr></thead><tbody>
<?php foreach (array_slice($list, 0, 200) as $c): [$pt, $pc] = $pill($c); $t = $c['dn'] > $wait ? ['dn', 'r1'] : ($c['dn'] > 7 ? ['wn', ''] : ['up', 'g1']); $bs = array_keys($c['bays']); ?>
<tr><td><a class="tx op-hit" href="<?= h($to($c)) ?>"><b><?= h($c['name']) ?></b><small><?= h($c['locker'] ?: 'No locker') ?></small></a></td><td class="mono op-ls"><?= $bs ? h(implode(', ', array_slice($bs, 0, 2)) . (count($bs) > 2 ? ' +' . (count($bs) - 2) : '')) : '<span style="color:var(--muted)">None</span>' ?></td><td class="n"><?= $c['n'] ?></td><td><b class="<?= $t[0] ?>" style="font-weight:600"><?= $days($c['dn']) ?></b><div class="bar op-wb"><i class="<?= $t[1] ?>" style="width:<?= max(5, min(100, (int) round($c['dn'] / $top * 100))) ?>%"></i></div></td><td><span class="sl-pill <?= $pc ?>"><?= h($pt) ?></span></td><td class="op-ls"><?= h($c['verified'] ? 'Checked' : ($c['code'] ?: 'Not sent')) ?></td><td><i class="ic ic-sm i-right" style="color:var(--muted)" aria-hidden="true"></i></td></tr>
<?php endforeach; ?></tbody></table>
<?php else: ?><div class="none"><i class="ic i-<?= $find !== '' ? 'search' : 'check' ?>" aria-hidden="true"></i><b><?= $find !== '' ? 'Nobody matches' : 'Nobody here' ?></b><?php if ($show !== '' || $find !== ''): ?><a class="tbtn" href="<?= h(sl_route('WarehousePickups')) ?>">Show everyone waiting</a><?php endif; ?></div><?php endif; ?>
</div></section>
<section class="pn clip" aria-label="Handed out" data-tb-part="out"><div class="ph in"><h2>Handed out</h2><span style="color:var(--muted);font-size:14px"><?= sl_num($d['count']) ?></span></div>
<nav class="op-seg" style="margin:0 16px 8px" aria-label="Period"><?php foreach ([1 => 'Today', 7 => '7 days', 30 => '30 days'] as $k => $l): ?><a class="<?= $d['days'] === $k ? 'on' : '' ?>" href="<?= h(sl_url(['days' => $k === 1 ? null : $k, 'page' => null])) ?>" data-tb-swap<?= $d['days'] === $k ? ' aria-current="true"' : '' ?>><?= $l ?></a><?php endforeach; ?></nav>
<div class="op-grow" style="padding:0 8px 8px"><?php foreach ($d['rows'] as $r): ?><a class="lr" href="<?= h($r['href']) ?>" data-tb-pane><span class="tx"><b><?= h($r['cust']) ?></b><small><span class="mono"><?= h($r['id']) ?></span> · <?= h($r['by']) ?></small></span><span class="rt"><b><?= h($d['days'] === 1 ? $r['time'] : $r['day']) ?></b><?= h($r['kind']) ?></span></a><?php endforeach; ?>
<?php if (!$d['rows']): ?><div class="none"><i class="ic i-box" aria-hidden="true"></i><b>Nothing handed out <?= $d['days'] === 1 ? 'today' : 'in this time' ?></b></div><?php endif; ?></div><?= sl_tabletPager((int) $d['count'], (int) $d['per'], (int) $d['page']) ?></section>
<section class="pn clip op-low" aria-label="Fix before they come" data-tb-part="fix"><div class="ph in"><h2>Fix before they come</h2></div><div style="padding:0 8px 12px"><?php foreach ($fix as $k => [$ic, $tone, $l]): ?><a class="lr<?= $k === $show ? ' on' : '' ?>" href="<?= h(sl_url(['show' => $k, 'tab' => null])) ?>" data-tb-swap><span class="op-ti <?= $tone ?>"><i class="ic i-<?= $ic ?>" aria-hidden="true"></i></span><span class="tx"><b><?= sl_num($count[$k]) ?> <?= h($l) ?></b><small>Customers</small></span><i class="ic ic-sm i-right" style="color:var(--muted)" aria-hidden="true"></i></a><?php endforeach; ?>
<?php if ($d['canAging']): ?><a class="lr" href="<?= h(sl_route('PickupAging')) ?>" data-tb-pane><span class="op-ti"><i class="ic i-bell" aria-hidden="true"></i></span><span class="tx"><b>Remind customers</b><small>Over <?= $wait ?> days</small></span><i class="ic ic-sm i-right" style="color:var(--muted)" aria-hidden="true"></i></a><?php endif; ?></div></section>
</div></main>
