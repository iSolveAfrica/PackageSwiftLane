<?php
/**
 * Design reference on a phone (design_system.php): colours, statuses, buttons and icons, the parts someone looks up while
 * away from a desk. The chart library and the large samples need a wide screen: they open in the computer layout.
 */
require __DIR__ . '/_r4.php';
$sw = function (array $rows): string {
    $o = '';
    foreach ($rows as $s) $o .= '<div><i style="--c:' . h($s['hex']) . '" aria-hidden="true"></i><b>' . h($s['name']) . '</b><small>' . h($s['hex']) . '</small><small>' . h($s['use']) . '</small></div>';
    return '<section class="mx-card r4-pad r4-sw">' . $o . '</section>';
};
?>
<?= sl_phoneTop('Design reference', 'Colours, parts and icons', ['back' => r4_back($user)], sl_phSetMore()) ?>
<main class="mx-body ndp">
<section class="mx-card mx-list ph-wrap"><?= sl_mxRow('layers', 'Paper, not chrome', 'Warm surfaces and thin lines do the layering') ?><?= sl_mxRow('chart', 'Bars for amounts', 'Green is healthy, yellow is filling, red is near the limit') ?><?= sl_mxRow('plus', 'One main action', 'Each screen has one dark button. Colour is kept for state') ?></section>
<?= sl_mxSec('Surfaces') . $sw($d['surfaces']) . sl_mxSec('Text') . $sw($d['inks']) . sl_mxSec('Signals') . $sw($d['signals']) ?>
<?= sl_mxSec('Statuses') ?>
<section class="mx-card r4-pad r4-pills"><?= sl_pill('Delivered', 'delivered') . sl_pill('On the way', 'onway') . sl_pill('Overdue', 'overdue') . sl_pill('Plain') ?></section>
<?= sl_mxSec('Messages') ?>
<div class="mx-ban info"><i class="ic ic-sm i-info" aria-hidden="true"></i><span>Information</span></div><div class="mx-ban ok"><i class="ic ic-sm i-check" aria-hidden="true"></i><span>It worked</span></div><div class="mx-ban warn"><i class="ic ic-sm i-alert" aria-hidden="true"></i><span>Look at this</span></div><div class="mx-ban bad"><i class="ic ic-sm i-alert" aria-hidden="true"></i><span>It went wrong</span></div>
<?= sl_mxSec('Icons') ?>
<div class="mx-srch"><label><i class="ic i-search" aria-hidden="true"></i><input type="search" aria-label="Search icons" placeholder="Search <?= count($d['icons']) ?> icons" data-v2-filter="#r4-ics" data-v2-none="#r4-noic"></label></div>
<section class="r4-ics" id="r4-ics"><?php foreach ($d['icons'] as $n): ?><button type="button" data-v2-item="<?= h($n['name']) ?>" data-r4-ic="<?= h($n['name']) ?>" aria-label="Copy the icon name <?= h($n['name']) ?>"><i class="ic <?= h($n['cls']) ?>" aria-hidden="true"></i><?= h($n['name']) ?></button><?php endforeach; ?></section>
<p class="mx-note" id="r4-noic" hidden>No icon has that name.</p>
<section class="mx-card mx-list"><?= sl_mxRow('monitor', 'Chart library', count($d['charts']) . ' groups. Best on a computer', '<i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i>', sl_url(['view' => 'web']) . '#charts') ?></section>
</main>
