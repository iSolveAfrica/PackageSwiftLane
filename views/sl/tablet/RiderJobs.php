<?php
/** T-RJobs: the rider's stops of today in the order they are ridden, and the chosen one. $d = ro_data(). GET f, q, sel. */
require __DIR__ . '/_rapp.php';
$slPhone['tab'] = 'Jobs';
if (empty($d['isRider'])) { rx_notRider('Jobs'); return; }
$rv = rx_plan();
$all = rx_stops($d);
$by = ['all' => $all, 'route' => [], 'way' => [], 'start' => [], 'done' => [], 'dispatch' => []];
foreach ($all as $s) $by[$s['grp']][] = $s;
$by['all'] = array_values(array_filter($all, fn($s) => $s['grp'] !== 'dispatch'));
$names = ['all' => 'All', 'route' => 'My route', 'way' => 'On the way', 'start' => 'To start', 'done' => 'Done', 'dispatch' => 'With dispatch'];
$f = (string) ($_GET['f'] ?? '');
if (!isset($names[$f]) || ($f !== 'all' && !$by[$f])) $f = $by['route'] ? 'route' : 'all';
$q = mb_strtolower(trim((string) ($_GET['q'] ?? '')));
$rows = $by[$f];
if ($f === 'route') $rows = array_values(array_filter($all, fn($s) => $s['rp'] && $s['grp'] !== 'dispatch')); // the finished ones of the route stay in it
$count = fn($k) => $k === 'route' ? count(array_filter($all, fn($s) => $s['rp'] && $s['grp'] !== 'dispatch')) : count($by[$k]);
if ($q !== '') $rows = array_values(array_filter($rows, fn($s) => str_contains(mb_strtolower($s['who'] . ' ' . $s['addr'] . ' ' . $s['ref'] . ' ' . implode(' ', array_column($s['parcels'], 'trk'))), $q)));
$sel = (string) ($_GET['sel'] ?? '');
$cur = rx_find($rows, $sel) ?? ($q === '' ? rx_find($all, $sel) : null);
if (!$cur) { foreach ($rows as $s) if ($s['next']) { $cur = $s; break; } }
if (!$cur) { foreach ($rows as $s) if ($s['state'] !== 'done') { $cur = $s; break; } }
$cur ??= $rows[0] ?? null;
$left = count($d['open']);
$total = $left + count($d['done']);
$got = [];
foreach ($d['done'] as $s) if ($s['collect'] && $s['collected']) $got[] = [$s['fee'], $s['cur']];
$tiles = [['box', 'Left', $left . ' of ' . $total], ['dollar', 'To earn', $d['openPay']]];
$tiles[] = $rv && $rv['finish_eta'] !== '' ? ['clock', 'Route ends', $rv['finish_eta']] : ['check', 'Done today', (string) (int) $d['trips']];
$tiles[] = $got ? ['receipt', 'Fees to hand in', ro_sumTxt($got), 'href' => sl_route('RiderWallet')] : ['receipt', 'Earned today', $d['earnedTxt'], 'href' => sl_route('RiderWallet')];
sl_phoneSheet('more', 'More', implode('', array_map('sl_phoneSheetRow', [
    ['icon' => 'inbox', 'label' => 'Task list', 'sub' => count($d['new']) ? count($d['new']) . ' not started' : 'Nothing waiting to start', 'href' => sl_route('RiderTasks')],
    ['icon' => 'scan', 'label' => 'Scan parcels', 'href' => sl_route('RiderScan')],
    ['icon' => 'chart', 'label' => 'Earnings', 'sub' => (int) $d['trips'] . ' finished today', 'href' => sl_route('RiderEarnings')],
    ['icon' => 'message', 'label' => 'Chat', 'href' => sl_route('RiderChat')],
])));
$sub = $rv ? $rv['status_label'] . ($rv['open'] ? ', ' . $rv['left_km'] . ' to go' : '') : ($total ? $total . ' stop' . ($total === 1 ? '' : 's') . ' today' : 'Nothing assigned today');
echo sl_tabletTop('Jobs', $sub, sl_tabletIcon('more', 'More', '', 'data-sheet="more" aria-haspopup="dialog"') . '<a class="tbtn" href="' . h(sl_route('RiderShifts')) . '">' . rx_ic('calendar') . 'Shifts</a><a class="tbtn pri" href="' . h(sl_route('RiderMap')) . '">' . rx_ic('route') . 'Route</a>');
?>
<main class="tc fit"><?= sl_tabletTiles($tiles, true) ?>
<div class="sp2">
<section class="pn tl rx-lt" aria-label="Job list" data-tb-part="list"><div class="top"><nav class="chips" aria-label="Show"><?php foreach ($names as $k => $l): if ($k !== 'all' && !$count($k)) continue; ?><a class="<?= $k === $f ? 'on' : '' ?>" href="<?= h(sl_url(['f' => $k, 'sel' => null])) ?>" data-tb-swap<?= $k === $f ? ' aria-current="true"' : '' ?>><?= h($l) ?><em><?= $count($k) ?></em></a><?php endforeach; ?></nav>
<form method="get" action="<?= h(sl_route('RiderQueue')) ?>" role="search" data-tb-swap><input type="hidden" name="f" value="<?= h($f) ?>"><label class="srch"><?= rx_ic('search') ?><input type="search" name="q" value="<?= h((string) ($_GET['q'] ?? '')) ?>" aria-label="Name, place or parcel" placeholder="Name, place or parcel" autocomplete="off" enterkeyhint="search"></label></form></div>
<div class="rows" data-tb-scroll="rows"><?php foreach ($rows as $s) echo rx_row($s, sl_url(['f' => $f, 'sel' => $s['key']]), $cur && $s['key'] === $cur['key']); ?>
<?php if (!$rows): ?><div class="none"><?= rx_ic($q !== '' ? 'search' : 'box') ?><b><?= $q !== '' ? 'No job matches' : 'No stops today' ?></b><?php if ($q !== ''): ?><a class="tbtn" href="<?= h(sl_url(['q' => null, 'sel' => null])) ?>" data-tb-swap>Clear search</a><?php else: ?><a class="tbtn" href="<?= h(sl_route('RiderShifts')) ?>">See my shifts</a><?php endif; ?></div><?php endif; ?></div></section>
<section class="pn clip rx-d" aria-label="Job" data-tb-part="detail"><?php if ($cur) echo rx_job($cur); else echo '<div class="none">' . rx_ic('box') . '<b>No job chosen</b></div>'; ?></section>
</div></main>
