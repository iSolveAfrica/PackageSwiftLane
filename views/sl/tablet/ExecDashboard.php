<?php
/**
 * T-Exec: the business at a glance (management center). $d = views/sl/data/exec.php sl_execData(); GET mode, per.
 * Amounts arrive hidden for people who may not see money.
 */
require_once __DIR__ . '/_money.php';
require_once CDP_ROOT . '/views/sl/phone/_desk.php';
require_once CDP_ROOT . '/views/sl/phone/_ca_more.php';
require_once CDP_ROOT . '/helpers/sl_modules.php';
$slPhone['nav'] = 'staff';
$slPhone['scripts'][] = 'dataJs/sl/phone/charts.js';
$mode = in_array($_GET['mode'] ?? 'air', ['air', 'sea', 'all'], true) ? (string) ($_GET['mode'] ?? 'air') : 'air';
$per = in_array($_GET['per'] ?? '30d', ['7d', '30d', '90d', '1y'], true) ? (string) ($_GET['per'] ?? '30d') : '30d';
$seaOn = sl_moduleEnabled('sea');
$deep = array_filter([['datacenter', 'database', 'Data centre'], ['masterview', 'gauge', 'Branches'], ['reports', 'chart', 'Reports']], fn($x) => sl_deskPage($x[0]) !== '');
if ($d['reps']) sl_phoneSheet('reps', 'Download this period', implode('', array_map(fn($r) => sl_phoneSheetRow(['icon' => $r['f'] === 'PDF' ? 'print' : 'download', 'label' => $r['t'], 'sub' => $r['s'], 'href' => $r['href']]), $d['reps'])));
echo sl_tmCss() . sl_tabletTop('Business', $d['modeL'], sl_tmPeriods(['7d' => 'Week', '30d' => 'Month', '90d' => 'Quarter', '1y' => 'Year'], 'per', $per) . ($d['reps'] ? sl_tabletIcon('download', 'Download this period', '', 'data-sheet="reps" aria-haspopup="dialog"') : ''));
$tone = fn(string $s) => str_contains($s, '▲') || str_starts_with($s, '+') ? 'up' : (str_contains($s, '▼') || str_starts_with($s, '-') ? 'dn' : '');
$note = fn(string $s) => ucfirst(trim(str_replace(['▲ ', '▼ ', '▲', '▼', ' vs previous'], ['up ', 'down ', 'up ', 'down ', ''], $s)));
$tiles = [];
$weeks = array_column($d['bars'], 'n');
$ic = ['i-plane' => $mode === 'sea' ? 'ship' : 'plane'];
foreach (array_slice($d['kpis'], 0, 4) as $i => $k) $tiles[] = [$ic[$k['icon']] ?? preg_replace('/^i-/', '', $k['icon']), $k['l'], sl_tmLb($k['v']), 'note' => $note((string) $k['s']), 'tone' => $tone((string) $k['s']), 'spark' => $i === 0 ? $weeks : []];
/* parcels registered, a square a day */
$days = sl_phoneDayGridDays();
$day = fn(string $sql) => array_map('intval', array_values(sl_phHomeDaily($sql, $days)));
$series = [];
if ($mode !== 'sea') $series[] = ['By air', 1, $day('SELECT DATE(a.order_date) d, COUNT(*) n FROM cdb_add_order a WHERE a.is_deleted = 0 AND a.status_courier <> 21 AND a.order_date >= :from ' . sl_navAgencyWhere('a') . ' GROUP BY DATE(a.order_date)')];
if ($mode !== 'air') $series[] = ['By sea', 2, $day('SELECT DATE(a.order_date) d, COUNT(*) n FROM cdb_customers_packages a WHERE a.order_date >= :from' . sl_navAgencyWhere('a') . ' GROUP BY DATE(a.order_date)')];
$rows = array_map(fn($b) => [$b['n'], sl_caNum((string) $b['s']), '', 1, $b['s'] . ($d['money'] ? ', ' . $b['r'] : '')], $d['br']);
$fx = (float) sl_scalar('SELECT exchange_rate FROM cdb_settings LIMIT 1', [], 0);
?>
<main class="tc">
<div class="rowx wrapx tm-md"><nav class="chips" aria-label="Freight"><?php foreach (['air' => ['plane', 'Air'], 'sea' => ['ship', 'Sea'], 'all' => ['layers', 'Both']] as $k => [$i, $l]): if ($k !== 'air' && !$seaOn) continue; ?><a href="<?= h(sl_url(['mode' => $k])) ?>"<?= $k === $mode ? ' class="on" aria-current="true"' : '' ?>><i class="ic ic-sm i-<?= $i ?>" aria-hidden="true"></i><?= $l ?></a><?php endforeach; ?></nav><nav class="chips push" aria-label="Look closer"><?php foreach ($deep as [$id, $i, $l]): ?><a href="<?= h(sl_deskPage($id)) ?>"><i class="ic ic-sm i-<?= $i ?>" aria-hidden="true"></i><?= $l ?></a><?php endforeach; ?></nav></div>
<?= sl_tabletTiles($tiles) ?>
<div class="g">
<section class="pn pad s8 tm-main" aria-label="Parcels registered"><div class="ph"><h2>Parcels registered</h2></div><?= sl_phoneDayGrid(['icon' => $mode === 'sea' ? 'ship' : 'plane', 'title' => 'Parcels registered', 'type' => 'grid', 'all' => false, 'series' => $series]) ?><div class="tm-cnt"><?php foreach (array_slice($d['kpis'], 4) as $k): if ($k['v'] === '—') continue; ?><div><small><?= h($k['l']) ?></small><b><?= h(sl_tmLb($k['v'])) ?></b></div><?php endforeach; ?><div><small>Best week</small><b><?= h(sl_num(max($weeks ?: [0]))) ?></b></div><?php if ($fx > 0): ?><div><small>1 US dollar</small><b>GH₵<?= h(number_format($fx, 2)) ?></b></div><?php endif; ?></div></section>
<section class="pn pad s4" aria-label="What changed"><div class="ph"><h2>What changed</h2></div><div class="tm-ls tm-w"><?php foreach ($d['watch'] as $w) echo sl_tmRow($w['d'] === '' ? 'check' : 'alert', $w['t'], $w['s'], $w['d'] !== '' ? '<span class="sl-pill ' . ($w['d'] === 'e' ? 'overdue' : 'pending') . '">Watch</span>' : '', $w['href'] && sl_phoneMayOpen($w['href']) ? $w['href'] : '', $w['d'] === 'e' ? 'red' : ($w['d'] === '' ? 'green' : '')); ?></div></section>
<section class="pn pad s7 p6" aria-label="Branch against branch"><div class="ph"><h2>Branch against branch</h2></div><?php if ($rows): ?><div class="pc"><?= sl_phoneSquareRows($rows) ?></div><?php else: ?><div class="none"><i class="ic i-warehouse" aria-hidden="true"></i><b>No parcels in this period</b></div><?php endif; ?></section>
<section class="pn pad s5 p6" aria-label="In short"><div class="ph"><h2>In short</h2></div><div class="tm-ls"><?php foreach ($d['ins'] as $i) echo sl_tmRow('spark', $i, '', '', '', 'plain'); ?></div></section>
</div></main>
