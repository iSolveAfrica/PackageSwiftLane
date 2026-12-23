<?php
/**
 * T-Docs: every invoice, receipt, label, manifest and export somebody printed or downloaded, with the paper beside the list.
 * $d = views/sl/data/documents.php sl_documentsData() (GET q, filter, page); sel = place in the page.
 * Opening a paper is written down as a print of it, so only labels, which have an unlogged preview, show by themselves.
 */
$slPhone['nav'] = 'staff'; $slPhone['tab'] = 'Menu';
$slPhone['scripts'][] = 'dataJs/sl/tablet/ship.js';
$rows = $d['rows']; $fc = $d['facets'];
$sel = max(0, min(count($rows) - 1, (int) ($_GET['sel'] ?? 0)));
$tone = ['labels' => 'plain', 'receipts' => 'green', 'invoices' => 'gold', 'manifests' => 'blue', 'exports' => 'plain'];
$what = ['labels' => 'Label', 'receipts' => 'Receipt', 'invoices' => 'Invoice', 'paper' => 'Document', 'manifests' => 'Manifest', 'exports' => 'Download'];
$file = fn(array $x) => (bool) preg_match('/excel|csv|xls/i', strtok($x['href'], '?') ?: '');
foreach ($rows as &$x) if ($x['cat'] === 'exports' && !$file($x)) { $x['icon'] = 'i-file'; $x['cat'] = 'paper'; }
// a packing list belongs to a load: its number, not the parcel that has the same id
foreach ($rows as &$x) if (str_starts_with($x['href'], 'packing_list.php')) {
    parse_str((string) parse_url($x['href'], PHP_URL_QUERY), $g);
    $sea = ($g['type'] ?? $g['t'] ?? '') === 'sea';
    $x['who'] = ''; $x['more'] = 0; $x['n'] = 1;
    $x['recs'] = array_filter([(string) sl_scalar('SELECT CONCAT(c_prefix, c_no) FROM ' . ($sea ? 'cdb_consolidate_packages' : 'cdb_consolidate') . ' WHERE consolidate_id = :i', [':i' => (int) ($g['id'] ?? 0)])]);
}
unset($x);
$r = $rows[$sel] ?? null;
$of = fn(array $x) => $x['who'] !== '' ? $x['who'] : ($x['recs'] ? implode(', ', $x['recs']) . ($x['more'] ? ' and ' . $x['more'] . ' more' : '') : $x['by']);
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/tablet/ship.css')) ?>">
<?= sl_tabletTop('Documents', sl_num($fc['all'] ?? 0) . ' printed or downloaded', !empty($d['canLabels']) ? '<a class="tbtn pri" href="' . h(sl_route('LabelStudio')) . '"><i class="ic i-print" aria-hidden="true"></i>Print labels</a>' : '') ?>
<main class="tc fit"><div class="sp2">
<section class="pn tl" aria-label="Documents" data-tb-part="list">
<div class="top"><form method="get" action="<?= h(sl_route('Documents')) ?>" role="search" data-tb-swap><?php if ($d['filter'] !== 'all'): ?><input type="hidden" name="filter" value="<?= h($d['filter']) ?>"><?php endif; ?><label class="srch"><i class="ic i-search" aria-hidden="true"></i><input type="search" name="q" value="<?= h($d['q']) ?>" aria-label="Parcel, name or paper" placeholder="Parcel, name or paper" autocomplete="off" enterkeyhint="search"></label></form>
<nav class="chips" aria-label="Kind of document"><?php foreach ($d['filters'] as $f): $on = $f['f'] === $d['filter']; ?><a class="<?= $on ? 'on' : '' ?>"<?= $on ? ' aria-current="true"' : '' ?> href="<?= h(sl_url(['filter' => $f['f'] === 'all' ? null : $f['f'], 'page' => null, 'sel' => null])) ?>" data-tb-swap><?= h($f['label']) ?><b><?= sl_num($fc[$f['f']] ?? 0) ?></b></a><?php endforeach; ?></nav></div>
<div class="rows" data-tb-scroll="rows">
<?php foreach ($rows as $i => $x): $on = $i === $sel; ?><a class="lr<?= $on ? ' on' : '' ?>"<?= $on ? ' aria-current="true"' : '' ?> href="<?= h(sl_url(['sel' => $i])) ?>" data-tb-swap><span class="gi <?= $tone[$x['cat']] ?? 'plain' ?>"><i class="ic <?= h($x['icon']) ?>" aria-hidden="true"></i></span><span class="tx"><b><?= h($x['title']) ?></b><small><?= h($of($x)) ?></small></span><span class="rt"><?= h($x['ago']) ?></span></a><?php endforeach; ?>
<?php if (!$rows): ?><div class="none"><i class="ic i-file" aria-hidden="true"></i><b><?= $d['q'] !== '' || $d['filter'] !== 'all' ? 'Nothing matches' : 'No documents yet' ?></b><?php if ($d['q'] !== '' || $d['filter'] !== 'all'): ?><a class="tbtn" href="<?= h(sl_route('Documents')) ?>" data-tb-swap>Show all</a><?php endif; ?></div><?php endif; ?>
</div>
<?= sl_tabletPager((int) $d['count'], (int) $d['per'], (int) $d['page']) ?>
</section>
<section class="pn ts-form" aria-label="Document" data-tb-part="detail">
<?php if (!$r): ?><div class="none" style="flex:1"><i class="ic i-file" aria-hidden="true"></i><b>Nothing chosen</b></div>
<?php else:
$label = str_starts_with($r['href'], 'print_label_ship.php');
$show = $r['href'] !== '' && !$file($r);
?>
<div class="ph in"><button type="button" class="mx-ib tb-up" data-tb-list aria-label="Back to the list"><i class="ic i-left" aria-hidden="true"></i></button><div style="flex:1;min-width:0"><h2><?= h($r['title']) ?></h2><small style="color:var(--muted);font-size:14px"><?= h($of($r)) ?></small></div><?php if ($r['href'] !== ''): ?><a class="tbtn pri" href="<?= h($r['href']) ?>" target="_blank" rel="noopener"><i class="ic i-<?= $file($r) ? 'download' : 'print' ?>" aria-hidden="true"></i><?= $file($r) ? 'Download' : 'Print' ?></a><?php endif; ?></div>
<div class="ts-doc"><div class="ts-dv"><?php if ($show): ?><?= sl_tabletFrame('doc', $label ? $r['href'] . '&embed=1' : '', $r['title']) ?><div class="ts-cov"><span class="gi <?= $tone[$r['cat']] ?? 'plain' ?>"><i class="ic <?= h($r['icon']) ?>" aria-hidden="true"></i></span><b><?= h($r['title']) ?></b><small><?= h($r['date']) ?></small><a class="tbtn" href="<?= h($r['href']) ?>" data-tb-frame="doc">Show it here</a></div><?php else: ?><div class="ts-cov"><span class="gi plain"><i class="ic <?= h($r['icon']) ?>" aria-hidden="true"></i></span><b><?= h($r['title']) ?></b><small><?= h($r['date']) ?></small></div><?php endif; ?></div>
<aside><div class="kv c1"><div><small>Kind</small><b><?= h($what[$r['cat']] ?? 'Document') ?></b></div><?php if ($r['who'] !== ''): ?><div><small>For</small><b><?= h($r['who']) ?></b></div><?php endif; ?><div><small>Made by</small><b><?= h($r['by']) ?></b></div><div><small>When</small><b><?= h($r['date']) ?></b></div><?php if ($r['range'] !== ''): ?><div><small>Dates in it</small><b><?= h($r['range']) ?></b></div><?php endif; ?></div>
<?php if ($r['recs']): ?><h2><?= $r['n'] === 1 ? 'Record' : sl_num($r['n']) . ' records' ?></h2><?php foreach ($r['recs'] as $t): ?><a class="rowx ts-ln" style="color:inherit" href="<?= h(sl_route('LockerSearch', ['q' => $t])) ?>"><b><?= h($t) ?></b><i class="ic ic-sm i-right push" aria-hidden="true"></i></a><?php endforeach; ?><?php if ($r['more']): ?><small class="ts-n">and <?= sl_num($r['more']) ?> more</small><?php endif; ?><?php endif; ?></aside></div>
<?php endif; ?>
</section>
</div></main>
