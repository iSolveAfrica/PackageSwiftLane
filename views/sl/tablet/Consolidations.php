<?php
/**
 * T-Consol: air loads and sea containers as a board, a column for each stage. $d = views/sl/data/consolidations.php
 * sl_consolidationsBoard() (GET mode, stage, q); the columns ask the same source for one stage each. A card opens the load.
 */
require_once CDP_ROOT . '/views/sl/phone/_e.php';
$slPhone['nav'] = 'staff'; $slPhone['tab'] = 'Menu';
$modes = $d['modes'];
$staff = sl_userIs('staff');
$new = array_filter(array_map(fn($m) => $m['new'], $modes));
$opt = ['mode' => $d['mode'], 'q' => $d['q']];
$get = fn(string $f, int $n = 40) => sl_trackConsoleData($user, $core, 'consolidations', $n, ['filter' => $f] + $opt);
$size = fn(array $i) => (int) $i['customer'];
$card = function (array $i) use ($size): string {
    $ref = $i['mode'] === 'air' ? ($i['flight'] ?: ($i['awb'] !== '' ? 'AWB ' . $i['awb'] : '')) : (string) (($i['freight']['container'] ?? '') ?: ($i['freight']['waybill'] ?? ''));
    $n = $size($i);
    return '<a class="ts-cd" href="' . h(sl_route('ConsolidationDetail', ['id' => $i['id'], 'type' => $i['mode'], 'plan' => 1])) . '"><span class="ts-pic"><img src="' . h(cdp_asset($i['art']['file'])) . '" alt="" loading="lazy"><span class="sl-pill ' . ($i['late'] ? 'overdue' : h($i['cls'])) . '">' . h($i['late'] ? 'Late' : ($i['cls'] === 'sorting' && stripos($i['st'], 'consolid') === 0 ? 'Loading' : sl_eSt($i['st']))) . '</span></span><span class="ts-ct"><b>' . h($i['code']) . '</b><small>' . h($i['from']['city'] . ' to ' . $i['to']['city']) . '</small><small>' . $n . ($n === 1 ? ' parcel' : ' parcels') . ' · ' . h($i['weight']) . '</small>' . ($ref !== '' ? '<small class="mono">' . h($ref) . '</small>' : '') . ($i['eta'] !== 'Not set' && !$i['arrived'] ? '<small class="' . ($i['late'] ? 'dn' : '') . '">Due ' . h(sl_date($i['eta'], 'j M')) . '</small>' : '') . '<span class="bar"><i' . ($i['late'] ? ' class="r1"' : '') . ' style="width:' . max(3, (int) $i['pct']) . '%"></i></span></span></a>';
};
$board = $d['stage'] === 'all';
$cols = [];
if ($board && $modes) {
    $all = $get('all', 120);
    $of = ['loading' => 'Loading', 'transit' => 'On the way', 'ready' => 'Ready'];
    $seen = [];
    foreach ($of as $f => $l) { $x = $get($f); $cols[$f] = [$l, $x['items'], (int) $x['total']]; foreach ($x['items'] as $i) $seen[$i['key']] = 1; }
    $rest = array_values(array_filter($all['items'], fn($i) => !isset($seen[$i['key']])));
    if ($d['q'] !== '') { $done = array_filter($rest, fn($i) => in_array($i['cls'], ['delivered'], true)); $rest = array_values(array_diff_key($rest, $done)); }
    $cols = ['loading' => $cols['loading'], 'transit' => $cols['transit'], 'arrived' => ['In the warehouse', $rest, max(count($rest), $d['q'] === '' ? (int) $all['total'] - array_sum(array_column($cols, 2)) : 0)], 'ready' => $cols['ready']];
}
$total = array_sum(array_column($cols, 2));
$parcels = array_sum(array_map(fn($c) => array_sum(array_map($size, $c[1])), $cols));
$seg = '<nav class="ts-seg" aria-label="Air or sea"><a class="' . ($d['mode'] === '' ? 'on' : '') . '" href="' . h(sl_route('Consolidations', $board ? [] : ['stage' => $d['stage']])) . '">All</a>';
foreach (['air' => 'Air', 'sea' => 'Sea'] as $m => $l) if (isset($modes[$m])) $seg .= '<a class="' . ($d['mode'] === $m ? 'on' : '') . '" href="' . h(sl_route('Consolidations', array_filter(['mode' => $m, 'stage' => $board ? null : $d['stage']]))) . '"' . ($d['mode'] === $m ? ' aria-current="page"' : '') . '>' . $l . '</a>';
$seg = count($modes) > 1 ? $seg . '</nav>' : '';
$more = [['icon' => $board ? 'check' : 'layers', 'label' => $board ? 'Closed loads' : 'Open loads', 'href' => sl_route('Consolidations', array_filter(['mode' => $d['mode'], 'stage' => $board ? 'done' : null]))],
    ['icon' => 'route', 'label' => 'On the map', 'href' => sl_route('LiveTracking', ['f' => 'con'])], ['icon' => 'download', 'label' => 'Loads to unload', 'href' => sl_route('Consolidations', ['stage' => 'ready'])]];
if (!sl_moduleEnabled('sea')) unset($new['sea']);
if (count($new) > 1) foreach ($new as $m => $u) $more[] = ['icon' => $m === 'sea' ? 'ship' : 'plane', 'label' => $m === 'sea' ? 'New sea load' : 'New air load', 'href' => $u];
sl_phoneSheet('more', 'More actions', implode('', array_map('sl_phoneSheetRow', $more)));
$add = $new[$d['mode']] ?? reset($new);
$title = ['done' => 'Closed loads', 'late' => 'Late loads', 'ready' => 'Arrived loads', 'loading' => 'Loading now', 'transit' => 'On the way'][$d['stage']] ?? 'Loads';
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/tablet/ship.css')) ?>">
<?= sl_tabletTop($title, $board && $d['q'] !== '' ? '' : ($board ? sl_num($total) . ' open · ' . sl_num($parcels) . ' parcels' : sl_num($d['tracking']['total']) . ($d['tracking']['total'] === 1 ? ' load' : ' loads')), $seg . sl_tabletIcon('more', 'More actions', '', 'data-sheet="more" aria-haspopup="dialog"') . ($add ? '<a class="tbtn pri" href="' . h($add) . '"><i class="ic i-plus" aria-hidden="true"></i>New load</a>' : ''), $board ? '' : sl_route('Consolidations', $d['mode'] !== '' ? ['mode' => $d['mode']] : [])) ?>
<main class="tc fit">
<?php if ($modes): ?><form method="get" class="ts-find" role="search" data-tb-swap action="<?= h(sl_route('Consolidations')) ?>"><?php foreach (['mode' => $d['mode'], 'stage' => $board ? '' : $d['stage']] as $k => $v) if ($v !== '') echo '<input type="hidden" name="' . $k . '" value="' . h($v) . '">'; ?><label class="srch"><i class="ic i-search" aria-hidden="true"></i><input type="search" name="q" value="<?= h($d['q']) ?>" aria-label="Load, customer or parcel inside" placeholder="Load, customer or parcel inside" autocomplete="off" enterkeyhint="search"></label></form><?php endif; ?>
<div class="ts-wrap" data-tb-part="list">
<?php if (!$modes): ?><section class="pn"><div class="none"><i class="ic i-lock" aria-hidden="true"></i><b>You cannot see loads</b></div></section>
<?php elseif ($board && !$total && $d['q'] !== ''): ?><section class="pn"><div class="none"><i class="ic i-layers" aria-hidden="true"></i><b>Nothing matches</b><a class="tbtn" href="<?= h(sl_route('Consolidations', $d['mode'] !== '' ? ['mode' => $d['mode']] : [])) ?>">Show all</a></div></section>
<?php elseif ($board): ?><div class="ts-kb"><?php foreach ($cols as $f => [$l, $items, $n]): ?><section aria-label="<?= h($l) ?>"><header><h2><?= h($l) ?></h2><span><?= sl_num($n) ?></span><small><?php $p = array_sum(array_map($size, $items)); echo $n && $p ? sl_num($p) . ($p === 1 ? ' parcel' : ' parcels') : ''; ?></small></header><div class="ts-cs" data-tb-scroll="<?= $f ?>"><?= implode('', array_map($card, $items)) ?><?php if (!$items): ?><p>None now</p><?php endif; ?></div></section><?php endforeach; ?></div>
<?php else: ?><div class="ts-cg" data-tb-scroll="g"><?= implode('', array_map($card, $d['tracking']['items'])) ?></div><?php if (!$d['tracking']['items']): ?><section class="pn"><div class="none"><i class="ic i-layers" aria-hidden="true"></i><b><?= $d['q'] !== '' ? 'Nothing matches' : 'None now' ?></b></div></section><?php elseif ($d['tracking']['shown'] < $d['tracking']['total']): ?><small class="ts-n">Newest <?= sl_num($d['tracking']['shown']) ?> of <?= sl_num($d['tracking']['total']) ?></small><?php endif; ?><?php endif; ?>
</div></main>
