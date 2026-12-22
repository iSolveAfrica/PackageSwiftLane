<?php
/**
 * M-Unload: count the parcels of one consolidation as they come out. $d['L'] = sl_wpLoad() (views/sl/data/wh_phone.php).
 * Every scan is saved at once, so stopping halfway loses nothing. ajax/sl/wh_scan_ajax.php op=unload | damage | close.
 */
require_once __DIR__ . '/_wh.php';
$slPhone['nav'] = 'staff'; $slPhone['tab'] = 'Scan';
$L = $d['L'];
if (!$L): ?>
<?= sl_eTop('Unload', $d['id'] ? '' : 'Choose a consolidation', 'scan.php') ?><?= sl_wmCss() ?>
<main class="mx-body"><?= $d['id'] ? sl_phoneState('download', 'This consolidation is not here', 'It may have been deleted, or it belongs to another branch.', [['Choose another', 'unload.php']]) : sl_wmPick($d['open'], 'unload') ?></main>
<?php return; endif;
$slPhone['scripts'][] = 'dataJs/sl/phone/wh_scan.js';
$cl = $L['scans']['closed']['unload']; $last = $L['scans']['last']['unload'];
$early = $L['stage'] < 3;
$scan = $L['canScan'] && !$cl && !$early;
$in = $L['in']; $left = $L['n'] - $in; $bad = count(array_filter($L['rows'], fn($r) => !empty($r['unload']['bad'])));
$rows = $L['rows'];
uasort($rows, fn($a, $b) => strcmp((string) ($b['unload']['at'] ?? ''), (string) ($a['unload']['at'] ?? '')));
?>
<?= sl_eTop('Unload', $L['code'], 'unload.php', [['icon' => 'layers', 'label' => 'Open the consolidation', 'href' => $L['href']], ['icon' => 'image', 'label' => 'Status pictures of this load', 'href' => 'status_pictures.php?id=' . $L['cid'] . '&t=' . $L['t']]]) ?>
<?= sl_wmCss() ?>
<main class="mx-body" data-ws="unload" data-ws-t="<?= $L['t'] ?>" data-ws-id="<?= $L['cid'] ?>">
<?php if ($early && !$L['over']): ?><div class="mx-ban info"><i class="ic ic-sm i-clock" aria-hidden="true"></i><span>This load has not left yet (<?= h(mb_strtolower($L['stL'])) ?>). Unloading opens when it is in transit.</span></div><div class="mx-btns"><a class="mx-btn sec" href="load_check.php?id=<?= $L['cid'] ?>&amp;t=<?= $L['t'] ?>">Open the load check</a></div><?php endif; ?>
<?php if ($scan && $L['n']): ?><?= sl_wmFinder('Tap to scan each parcel as it comes out') ?><?= sl_wmType('Or type the parcel number', 'Count') ?><?php endif; ?>
<div class="mx-ban bad" data-ws-hide data-ws-err role="alert" hidden><i class="ic ic-sm i-alert" aria-hidden="true"></i><span></span></div>
<div class="v2-rest" data-ws-live>
<?= sl_wmBar('Counted in', $in, $L['n']) ?>
<?php if ($cl): ?><div class="mx-ban <?= $left ? 'bad' : 'ok' ?>"><i class="ic ic-sm i-<?= $left ? 'alert' : 'check' ?>" aria-hidden="true"></i><span>Finished by <?= h($cl['who']) ?>, <?= h(sl_date($cl['at'], 'M j, H:i')) ?>. <?= $left ? $left . ' of ' . $L['n'] . ' did not come out' : 'Everything came out' ?><?= $bad ? ', ' . $bad . ' damaged' : '' ?>.</span></div><?php elseif ($last): ?><p class="mx-note">Last count: <?= h($last['who'] . ', ' . sl_ago($last['at'])) ?><?= $bad ? ' · ' . $bad . ' damaged' : '' ?></p><?php endif; ?>
<?php if (!$L['n']): ?><?= sl_phoneState('box', 'No parcels in this consolidation', 'There is nothing to count.', [['Open the consolidation', $L['href'], 1]]) ?>
<?php else: ?>
<section class="mx-card mx-list"><?php foreach ($rows as $r): $u = $r['unload'];
    $body = '<span class="mx-li"><i class="ic i-box" aria-hidden="true"></i></span><span class="mx-rm"><b>' . h($r['id']) . '</b><small>' . h($u ? implode(' · ', array_filter([$r['w'], $r['pcs'] ? $r['pcs'] . ' piece' . ($r['pcs'] === 1 ? '' : 's') : '', $u['who'] . ' ' . sl_ago($u['at'])])) : ($cl ? 'Did not come out' : 'Not seen yet')) . '</small></span><span class="mx-rr"><span class="sl-pill ' . ($u ? ($u['bad'] ? 'overdue' : 'delivered') : ($cl ? 'overdue' : 'onway')) . '">' . ($u ? ($u['bad'] ? 'Damaged' : 'In') : ($cl ? 'Missing' : 'Waiting')) . '</span></span>'; ?>
<?php if ($u && $scan): ?><button type="button" class="mx-row" data-ws-row="<?= $r['oid'] ?>" data-code="<?= h($r['id']) ?>" data-bad="<?= $u['bad'] ? 1 : 0 ?>" aria-haspopup="dialog"><?= $body ?></button><?php elseif ($r['href'] !== ''): ?><a class="mx-row" href="<?= h($r['href']) ?>"><?= $body ?></a><?php else: ?><div class="mx-row"><?= $body ?></div><?php endif; ?>
<?php endforeach; ?></section>
<?php if ($scan): ?>
<div class="mx-btns"><button type="button" class="mx-btn sec" data-sheet="stop" aria-haspopup="dialog">Stop here, finish later</button><button type="button" class="mx-btn" data-sheet="fin" aria-haspopup="dialog"<?= $in ? '' : ' disabled' ?>>Finish unloading</button></div>
<?php elseif ($cl && $L['canScan']): ?>
<div class="mx-btns"><?php if ($L['trackHref'] !== ''): ?><a class="mx-btn" href="<?= h($L['trackHref']) ?>">Update the load’s status</a><?php endif; ?><button type="button" class="mx-btn sec" data-sl-action="ajax/sl/wh_scan_ajax.php" data-p-op="reopen" data-p-what="unload" data-p-t="<?= $L['t'] ?>" data-p-id="<?= $L['cid'] ?>" data-sl-reload>Open the count again</button></div>
<?php endif; ?>
<?php endif; ?>
<?php if ($scan): ob_start(); ?>
<div class="v2-shb"><div class="mx-ban info"><i class="ic ic-sm i-clock" aria-hidden="true"></i><span><?= $in ?> <?= $in === 1 ? 'is' : 'are' ?> counted and saved. The other <?= $left ?> stay as they are for customers.</span></div><div class="mx-btns"><a class="mx-btn" href="my_queue.php">Back to my queue</a><button type="button" class="mx-btn sec" data-sheet-close>Keep counting</button></div></div>
<?php sl_phoneSheet('stop', 'Finish later', (string) ob_get_clean()); ob_start(); ?>
<form class="v2-shb e-form" data-sl-form data-sl-reload action="ajax/sl/wh_scan_ajax.php" method="post"><input type="hidden" name="op" value="close"><input type="hidden" name="what" value="unload"><input type="hidden" name="t" value="<?= $L['t'] ?>"><input type="hidden" name="id" value="<?= $L['cid'] ?>">
<?php if ($left): ?><div class="mx-ban bad"><i class="ic ic-sm i-alert" aria-hidden="true"></i><span><?= $left ?> parcel<?= $left === 1 ? ' was' : 's were' ?> not scanned. Check them before finishing.</span></div><?php endif; ?>
<?php if ($L['canReceive']): ?><label class="v2-chk"><input type="checkbox" name="receive" value="1" checked><span><b>Put the <?= $in ?> counted parcel<?= $in === 1 ? '' : 's' ?> in the warehouse</b><small>Their status becomes “In warehouse”. Customers see it in tracking; no message is sent.</small></span></label><?php endif; ?>
<?php if ($L['canEx']): ?><label class="v2-chk"><input type="checkbox" name="ex" value="1"<?= $left || $bad ? ' checked' : '' ?>><span><b>Open exceptions for missing and damaged</b><small>They are given to you; no customer is messaged</small></span></label><?php endif; ?>
<div class="mx-btns"><button type="submit" class="mx-btn">Finish with <?= $in ?> of <?= $L['n'] ?></button><button type="button" class="mx-btn sec" data-sheet-close>Keep counting</button></div></form>
<?php sl_phoneSheet('fin', 'Finish unloading', (string) ob_get_clean()); endif; ?>
</div>
<?php if (!$L['canScan'] && !$early): ?><p class="mx-note"><?= $L['over'] ? h($L['code'] . ' is ' . mb_strtolower($L['stL']) . '. The count is only for looking.') : 'You can look at this load. Counting needs the right to edit consolidations or receive parcels.' ?></p><?php endif; ?>
<?php if ($scan) sl_phoneSheet('row', 'Counted parcel', '<div class="v2-shb"><p class="mx-note"><b data-ws-rowid></b> is counted in.</p><div class="mx-btns"><button type="button" class="mx-btn" data-ws-damage>Mark it damaged</button><button type="button" class="mx-btn sec" data-ws-undo="unload">Take the scan back</button></div></div>'); ?>
</main>
