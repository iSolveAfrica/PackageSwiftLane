<?php
/**
 * M-LoadCheck: the parcels of one consolidation against what is really loaded. $d['L'] = sl_wpLoad() (views/sl/data/wh_phone.php),
 * null when there is no id (choose one) or it does not exist. Scans: ajax/sl/wh_scan_ajax.php op=load.
 */
require_once __DIR__ . '/_wh.php';
$slPhone['nav'] = 'staff'; $slPhone['tab'] = 'Scan';
$L = $d['L'];
if (!$L): ?>
<?= sl_eTop('Load check', $d['id'] ? '' : 'Choose a consolidation', 'scan.php') ?><?= sl_wmCss() ?>
<main class="mx-body"><?= $d['id'] ? sl_phoneState('layers', 'This consolidation is not here', 'It may have been deleted, or it belongs to another branch.', [['Choose another', 'load_check.php']]) : sl_wmPick($d['open'], 'load') ?></main>
<?php return; endif;
$slPhone['scripts'][] = 'dataJs/sl/phone/wh_scan.js';
$no = array_filter($L['rows'], fn($r) => $r['no'] !== '');
$fit = array_filter($L['rows'], fn($r) => $r['no'] === '');
$miss = array_filter($fit, fn($r) => !$r['load']);
$got = array_filter($L['rows'], fn($r) => (bool) $r['load']);
$done = count($got); $of = count($fit) + count(array_filter($no, fn($r) => (bool) $r['load']));
$cl = $L['scans']['closed']['load']; $last = $L['scans']['last']['load'];
$scan = $L['canScan'] && !$cl;
$P = ' data-p-t="' . $L['t'] . '" data-p-id="' . $L['cid'] . '"';
$row = fn(array $r, string $pill) => '<span class="mx-li"><i class="ic i-box" aria-hidden="true"></i></span><span class="mx-rm"><b>' . h($r['id']) . '</b><small>' . h(implode(' · ', array_filter([$r['load'] ? 'Loaded ' . sl_ago($r['load']['at']) . ' by ' . $r['load']['who'] : $r['seen'], $r['w']]))) . '</small></span><span class="mx-rr">' . $pill . '</span>';
?>
<?= sl_eTop('Load check', $L['code'], 'load_check.php', [['icon' => 'layers', 'label' => 'Open the consolidation', 'href' => $L['href']], ['icon' => 'image', 'label' => 'Status pictures of this load', 'href' => 'status_pictures.php?id=' . $L['cid'] . '&t=' . $L['t']]]) ?>
<?= sl_wmCss() ?>
<main class="mx-body" data-ws="load" data-ws-t="<?= $L['t'] ?>" data-ws-id="<?= $L['cid'] ?>">
<?php if ($scan && $L['n']): ?><?= sl_wmFinder('Tap to scan parcels into the load') ?><?= sl_wmType('Or type the parcel number', 'Load') ?><?php endif; ?>
<div class="mx-ban bad" data-ws-hide data-ws-err role="alert" hidden><i class="ic ic-sm i-alert" aria-hidden="true"></i><span></span></div>
<div class="v2-rest" data-ws-live>
<?= sl_wmBar('Loaded', $done, $of) ?>
<?php if ($cl): ?><div class="mx-ban <?= $miss ? 'bad' : 'ok' ?>"><i class="ic ic-sm i-<?= $miss ? 'alert' : 'check' ?>" aria-hidden="true"></i><span>Finished by <?= h($cl['who']) ?>, <?= h(sl_date($cl['at'], 'M j, H:i')) ?><?= $miss ? '. ' . count($miss) . ' not loaded.' : '. Everything was loaded.' ?></span></div><?php endif; ?>
<?php if (!$L['n']): ?><?= sl_phoneState('box', 'No parcels in this consolidation', 'Add parcels first, then check them as they are loaded.', $L['canEdit'] ? [['Add parcels', $L['href'] . '&add=1']] : []) ?>
<?php elseif ($cl): ?><?php elseif ($miss && $done): ?><div class="mx-ban bad"><i class="ic ic-sm i-alert" aria-hidden="true"></i><span><?= count($miss) ?> parcel<?= count($miss) === 1 ? '' : 's' ?> on the list <?= count($miss) === 1 ? 'is' : 'are' ?> not in the load.</span></div>
<?php elseif (!$miss && $done): ?><div class="mx-ban ok"><i class="ic ic-sm i-check" aria-hidden="true"></i><span>Everything that can go is loaded.</span></div><?php endif; ?>
<?php if ($miss): ?><section class="mx-card mx-list"><?php foreach ($miss as $r): $in = $row($r, '<span class="sl-pill ' . ($done ? 'overdue' : 'pending') . '">' . ($done ? 'Missing' : 'Waiting') . '</span>'); ?><?= $r['href'] !== '' ? '<a class="mx-row" href="' . h($r['href']) . '">' . $in . '</a>' : '<div class="mx-row">' . $in . '</div>' ?><?php endforeach; ?></section><?php endif; ?>
<?php if ($no): ?>
<?= sl_mxSec('Cannot go in this load') ?>
<section class="mx-card"><?php foreach ($no as $r): ?><div class="v2-chk"><span class="v2-dm del"><i class="ic ic-sm i-x" aria-hidden="true"></i></span><span><b><?= h($r['id']) ?></b><small><?= h($r['no']) ?></small></span><?php if ($L['canEdit'] && !$cl && !cdp_isHandedOver($r['st']) && !$r['gone']): ?><button type="button" class="mx-btn sec" data-sheet="off<?= $r['oid'] ?>" aria-haspopup="dialog" aria-label="Take <?= h($r['id']) ?> off this load">Take off</button><?php sl_eConfirm('off' . $r['oid'], 'Take ' . $r['id'] . ' off?', 'It leaves ' . $L['code'] . ' and can go in another consolidation. The customer is not messaged.', 'Take it off', 'ajax/sl/consolidation_ajax.php', ['op' => 'remove_item', 'type' => $L['t'], 'id' => $L['cid'], 'order' => $r['oid']]); endif; ?></div><?php endforeach; ?></section>
<?php endif; ?>
<?php if ($got): ?>
<?= sl_mxSec('Loaded') ?>
<section class="mx-card mx-list"><?php foreach (array_reverse($got) as $r): ?><?php if ($scan): ?><button type="button" class="mx-row" data-ws-row="<?= $r['oid'] ?>" data-code="<?= h($r['id']) ?>" aria-haspopup="dialog"><?= $row($r, '<span class="sl-pill delivered">Loaded</span>') ?></button><?php else: ?><div class="mx-row"><?= $row($r, '<span class="sl-pill delivered">Loaded</span>') ?></div><?php endif; ?><?php endforeach; ?></section>
<?php endif; ?>
<?php if ($L['n']): ?>
<section class="mx-card mx-kv"><?= sl_eKv($L['sea'] ? 'ship' : 'plane', $L['sea'] ? 'Consolidation' : 'Air waybill', h($L['sea'] ? ($L['awb'] !== '' ? $L['code'] . ' · ' . $L['awb'] : $L['code']) : ($L['awb'] !== '' ? $L['awb'] : 'Not set'))) ?><?= sl_eKv('box', 'Total weight', h($L['w'])) ?><?php if ($last): ?><?= sl_eKv('users', 'Last scan', h($last['who'] . ', ' . sl_ago($last['at']))) ?><?php endif; ?></section>
<?php if ($L['canScan']): ?>
<div class="mx-btns"><?php if ($cl): ?><?php if ($L['trackHref'] !== ''): ?><a class="mx-btn" href="<?= h($L['trackHref']) ?>">Update the load’s status</a><?php endif; ?><button type="button" class="mx-btn sec" data-sl-action="ajax/sl/wh_scan_ajax.php" data-p-op="reopen" data-p-what="load"<?= $P ?> data-sl-reload>Open the check again</button>
<?php else: ?><button type="button" class="mx-btn" data-sheet="close" aria-haspopup="dialog"<?= $done ? '' : ' disabled' ?>><?= $done ? 'Close with ' . $done . ' parcel' . ($done === 1 ? '' : 's') : 'Close the load check' ?></button><?php if ($L['canEdit']): ?><a class="mx-btn sec" href="<?= h($L['href'] . '&add=1') ?>">Add more</a><?php endif; ?><?php endif; ?></div>
<?php endif; ?>
<?php endif; ?>
</div>
<?php if (!$L['canScan']): ?><p class="mx-note"><?= $L['over'] ? h($L['code'] . ' is ' . mb_strtolower($L['stL']) . '. The check is only for looking.') : 'You can look at this load. Scanning into it needs the right to edit consolidations or receive parcels.' ?></p><?php endif; ?>
<?php if ($scan):
    sl_phoneSheet('close', 'Close the load check', '<form class="v2-shb e-form" data-sl-form data-sl-reload action="ajax/sl/wh_scan_ajax.php" method="post"><input type="hidden" name="op" value="close"><input type="hidden" name="what" value="load"><input type="hidden" name="t" value="' . $L['t'] . '"><input type="hidden" name="id" value="' . $L['cid'] . '"><p class="mx-note">The count is kept with your name and the time. It does not change the status of the load or message a customer. Parcels that are not loaded stay on the list until somebody takes them off.</p>'
        . ($L['canEx'] ? '<label class="v2-chk"><input type="checkbox" name="ex" value="1"><span><b>Open an exception for missing parcels</b><small>One record on ' . h($L['code']) . ' listing them, owned by you</small></span></label>' : '') . '<div class="mx-btns"><button type="submit" class="mx-btn">Close the check</button><button type="button" class="mx-btn sec" data-sheet-close>Keep scanning</button></div></form>');
    sl_phoneSheet('row', 'Loaded parcel', '<div class="v2-shb"><p class="mx-note"><b data-ws-rowid></b> is counted as loaded.</p><div class="mx-btns"><button type="button" class="mx-btn sec" data-ws-undo="load">Take the scan back</button></div></div>');
endif; ?>
</main>
