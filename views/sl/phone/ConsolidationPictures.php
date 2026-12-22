<?php
/**
 * M-ConsolPics: the pictures of one consolidation, the one of its status now marked, then the load and its parcels.
 * $d['L'] = sl_wpLoad(), $d['art'] = the pictures of its mode, $d['rows'] = every status with its picture (helpers/cargo_art.php).
 */
require_once __DIR__ . '/_wh.php';
$slPhone['nav'] = 'staff'; $slPhone['tab'] = 'Queue';
$L = $d['L'];
if (!$L): ?>
<?= sl_eTop('Status pictures', '', sl_route('Consolidations')) ?><main class="mx-body"><?= sl_phoneState('image', 'This consolidation is not here', 'It may have been deleted, or it belongs to another branch.', [['All consolidations', sl_route('Consolidations')]]) ?></main>
<?php return; endif;
$m = $L['sea'] ? 'sea' : 'air';
$now = null; $uses = [];
foreach ($d['rows'] as $r) { if ($r['id'] === $L['st']) $now = $r[$m]; if ($r[$m]['stopped'] === '') $uses[$r[$m]['key']][] = sl_eSt($r['name']); }
$n = count($L['rows']);
?>
<?= sl_eTop($L['code'] . ' · ' . $m . ' pictures', 'Status pictures', $L['href'], [['icon' => $L['stage'] >= 3 ? 'download' : 'layers', 'label' => $L['stage'] >= 3 ? 'Unload' : 'Load check', 'href' => ($L['stage'] >= 3 ? 'unload.php' : 'load_check.php') . '?id=' . $L['cid'] . '&t=' . $m]]) ?>
<?= sl_wmCss() ?>
<main class="mx-body">
<section class="mx-card mx-intro"><b>A picture for every stage</b><p>The load plan shows the picture of the load’s status. This load is “<?= h(sl_eSt($L['stL'])) ?>”<?= $now && $now['stopped'] !== '' ? ', so its picture is greyed out' : '' ?>.</p></section>
<section class="cp-g"><?php foreach ($d['art'] as $k => $a): $u = $uses[$k] ?? []; ?><div class="cp-c<?= $now && $now['key'] === $k ? ' on' : '' ?>"<?= $now && $now['key'] === $k ? ' aria-current="true"' : '' ?>><img src="<?= h(cdp_asset('assets/swiftlane/cargo/' . $a[0])) ?>" alt="<?= h($a[1]) ?>" loading="lazy"<?= $now && $now['key'] === $k && $now['stopped'] !== '' ? ' style="filter:grayscale(1)"' : '' ?>><b><?= h($a[2]) ?></b><small><?= h($u ? implode(', ', array_slice($u, 0, 3)) . (count($u) > 3 ? ' and ' . (count($u) - 3) . ' more' : '') : 'No status uses it') ?></small></div><?php endforeach; ?></section>
<?= sl_mxSec('This load') ?>
<section class="mx-card mx-kv"><?= sl_eKv($L['sea'] ? 'ship' : 'plane', $L['sea'] ? 'Bill of lading' : 'Air waybill', h($L['awb'] !== '' ? $L['awb'] : 'Not set')) ?><?= sl_eKv('box', 'Parcels', h($n . ' · ' . $L['w'])) ?><?= sl_eKv('clock', 'Expected', h($L['eta'] !== '' ? sl_date($L['eta'], 'D j M') : 'No date yet')) ?></section>
<?= sl_mxSec('Parcels · our number first, the original under it') ?>
<?php if ($n): ?><section class="mx-card mx-list"><?php foreach (array_slice($L['rows'], 0, 60) as $r): $t = $r['href'] !== '' ? 'a' : 'div'; ?><<?= $t ?> class="mx-row"<?= $t === 'a' ? ' href="' . h($r['href']) . '"' : '' ?>><span class="mx-li"><i class="ic i-<?= $L['sea'] ? 'ship' : 'plane' ?>" aria-hidden="true"></i></span><span class="mx-rm"><b style="font-family:var(--mono)"><?= h($r['id']) ?></b><small><?= h($r['name']) ?></small><small class="mono"><?= $r['post'] !== '' ? 'Original: ' . h($r['post']) : 'No original number' ?></small></span><?php if ($r['w'] !== ''): ?><span class="mx-rr"><b><?= h($r['w']) ?></b></span><?php endif; ?></<?= $t ?>><?php endforeach; ?></section><?php if ($n > 60): ?><p class="mx-note">Showing 60 of <?= $n ?>. The consolidation has the full list.</p><?php endif; ?>
<?php else: ?><?= sl_phoneState('box', 'No parcels in this load yet') ?><?php endif; ?>
<section class="mx-card mx-list"><?php if ($d['canSet']): ?><?= sl_eGo('image', 'Change the pictures', 'Settings › Status pictures', sl_route('StatusPictures')) ?><?php endif; ?><?= sl_eGo('box', 'Load plan', 'Where each parcel sits', $L['href'] . (strpos($L['href'], '?') === false ? '?' : '&') . 'plan=1') ?></section>
<div class="mx-btns"><a class="mx-btn" href="<?= h($L['href']) ?>">Open the consolidation</a><?php $all = $L['sea'] ? ['All sea packages', sl_route('SeaPackages')] : ['All air shipments', sl_route('AirShipments')]; if (sl_wpMay($all[1])): ?><a class="mx-btn sec" href="<?= h($all[1]) ?>"><?= $all[0] ?></a><?php endif; ?></div>
</main>
