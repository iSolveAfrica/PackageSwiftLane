<?php
/**
 * Packing list of one consolidation (packing_list.php?id=&type=): customers, their packages, items and weights, dangerous
 * goods apart. Same $d as the web page (views/sl/data/consolidations.php sl_packingListData). Print opens the printable
 * sheet (?sheet=1); the download is the same Excel file.
 */
require_once __DIR__ . '/_e.php';
$slPhone['nav'] = 'staff'; $slPhone['tab'] = 'Menu';
$w = fn($n) => number_format((float) $n, 2) . ' ' . $d['unit'];
$pl = fn(int $n, string $one, string $many) => sl_num($n) . ' ' . ($n === 1 ? $one : $many);
$t = $d['totals']['all'];
$csv = sl_url(['format' => 'csv', 'sheet' => null]); $sheet = sl_url(['sheet' => 1, 'format' => null]);
$ico = ['Airline' => 'plane', 'Shipping line' => 'ship', 'Air waybill' => 'file', 'Bill of lading' => 'file', 'Seals' => 'lock', 'Origin' => 'pin', 'Shipped' => 'calendar', 'ETA' => 'clock'];
$i = 0; $step = 25;
require_once CDP_ROOT . '/helpers/export_guard.php';
$xls = cdp_canExportData(); // downloads are for those who may export; the server refuses the others
?>
<?= sl_eTop('Packing list', $d['code'], $d['back'], [['icon' => 'print', 'label' => 'Print or save as PDF', 'href' => $sheet, 'attrs' => 'target="_blank" rel="noopener"'], $xls ? ['icon' => 'download', 'label' => 'Download for Excel', 'href' => $csv, 'attrs' => 'download'] : null, ['icon' => 'layers', 'label' => 'Open the consolidation', 'href' => $d['back']]]) ?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-r1.css')) ?>">
<main class="mx-body">
<section class="mx-hero"><div class="mx-hk"><?= $d['sea'] ? 'Sea' : 'Air' ?> consolidation<span class="mx-tag"><?= h(sl_eSt($d['status'])) ?></span></div><b class="mx-hv"><?= h($w($t['w'])) ?></b><small><?= h($pl((int) $t['cust'], 'customer', 'customers') . ' · ' . $pl((int) $t['pk'], 'package', 'packages') . ($t['pcs'] ? ' · ' . $pl((int) $t['pcs'], 'piece', 'pieces') : '')) ?></small></section>
<?php if (!empty($d['sections']['dg'])): ?><div class="mx-ban bad"><i class="ic ic-sm i-alert" aria-hidden="true"></i><span><?= h($pl((int) $d['totals']['dg']['pk'], 'package', 'packages') . ' with dangerous goods, ' . $w($d['totals']['dg']['w'])) ?>. Listed apart below.</span></div><?php endif; ?>
<section class="mx-act <?= $xls ? 'c3' : 'c2' ?>"><a href="<?= h($sheet) ?>" target="_blank" rel="noopener"><span><i class="ic i-print" aria-hidden="true"></i></span><small>Print or PDF</small></a><?php if ($xls): ?><a href="<?= h($csv) ?>" download><span><i class="ic i-download" aria-hidden="true"></i></span><small>Excel</small></a><?php endif; ?><a href="<?= h($d['back']) ?>"><span><i class="ic i-layers" aria-hidden="true"></i></span><small>Consolidation</small></a></section>
<section class="mx-card mx-kv"><?php foreach ($d['facts'] as [$k, $v]) echo sl_eKv($ico[$k] ?? 'file', $k, h($v === '—' ? 'Not set' : $v)); ?></section>
<?php if (empty($d['sections'])): ?>
<?= sl_phoneState('box', 'No packages yet', 'Packages added to this consolidation show here.', [['Open the consolidation', $d['back'], 1]]) ?>
<?php else: ?>
<div class="mx-srch" role="search"><label><i class="ic i-search" aria-hidden="true"></i><input type="search" id="pl-q" aria-label="Find in this list" placeholder="Customer, tracking or item" autocomplete="off" enterkeyhint="search"></label></div>
<div id="pl-list" class="e-form">
<?php foreach (['normal' => 'Normal goods', 'dg' => 'Dangerous goods'] as $sk => $sl): if (empty($d['sections'][$sk])) continue; $x = $d['totals'][$sk]; ?>
<div class="e-form" data-pl-sec>
<div class="mx-sec"><h2><?= h($sl) ?></h2><span class="v2-dim"><?= h($pl((int) $x['pk'], 'package', 'packages') . ' · ' . $w($x['w'])) ?></span></div>
<?php foreach ($d['sections'][$sk] as $c): $i++; ?>
<article class="mx-card r1-pl<?= $sk === 'dg' ? ' dg' : '' ?>" data-pl-c<?= $i > $step ? ' hidden data-late' : '' ?>>
<header><span class="mx-rm"><b><?= h($c['name']) ?></b><small><?= h(implode(' · ', array_filter([$c['locker'], $c['phone']]))) ?></small></span><span class="mx-rr"><b><?= h($w($c['w'])) ?></b><small><?= h($pl(count($c['pk']), 'package', 'packages') . ($c['pcs'] ? ', ' . $pl((int) $c['pcs'], 'piece', 'pieces') : '')) ?></small></span></header>
<?php foreach ($c['pk'] as $p): ?>
<div><div class="r1-ph"><b class="mono"><?= (int) $p['sn'] ?>. <?= h($p['code']) ?></b><b><?= h($w($p['w'])) ?></b></div><?php if ($p['post'] !== '—'): ?><small class="mono"><?= h($p['post']) ?></small><?php endif; ?>
<?php if ($p['items']): ?><ul><?php foreach ($p['items'] as $it): ?><li><span><?= (int) $it['qty'] ?> × <?= h($it['what']) ?></span><span><?= h($w($it['w'])) ?></span></li><?php endforeach; ?></ul><?php else: ?><small>No items listed</small><?php endif; ?></div>
<?php endforeach; ?>
</article>
<?php endforeach; ?>
</div>
<?php endforeach; ?>
</div>
<div id="pl-none" hidden><?= sl_mxEmpty('search', 'No match', 'Try part of a name or number.') ?></div>
<?php if ($i > $step): ?><div class="mx-btns" id="pl-more"><button type="button" class="mx-btn sec">Show more customers</button></div><?php endif; ?>
<script>
(function () {
  var q = document.getElementById('pl-q'), all = [].slice.call(document.querySelectorAll('[data-pl-c]')), more = document.getElementById('pl-more'), none = document.getElementById('pl-none');
  function draw() {
    var t = q.value.trim().toLowerCase(), n = 0;
    all.forEach(function (c) { var y = t ? c.textContent.toLowerCase().indexOf(t) >= 0 : !c.hasAttribute('data-late'); c.hidden = !y; if (y) n++; });
    document.querySelectorAll('[data-pl-sec]').forEach(function (s) { s.hidden = !s.querySelector('[data-pl-c]:not([hidden])'); });
    none.hidden = n > 0; if (more) more.hidden = !!t || !document.querySelector('[data-late]');
  }
  q.addEventListener('input', draw);
  if (more) more.addEventListener('click', function () { [].slice.call(document.querySelectorAll('[data-late]'), 0, <?= $step ?>).forEach(function (c) { c.removeAttribute('data-late'); }); draw(); });
  draw();
})();
</script>
<?php endif; ?>
</main>
