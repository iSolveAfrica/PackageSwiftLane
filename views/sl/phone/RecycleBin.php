<?php
/**
 * M-RecycleBin (recycle_bin.php): what was deleted and can come back, what came back, and what is gone for good.
 * Same data, rights and POST actions as the web page (helpers/recycle_bin.php). "Delete for good" opens BinPurge.
 */
$slPhone['tab'] = 'Controls';
$slPhone['scripts'][] = 'dataJs/sl/phone/recycle_bin.js';
require __DIR__ . '/_bin.php'; // the list, names, icons and dates
if ($k === 'binned' && ($d['canRestore'] || $d['canPurge'])) sl_phoneSheet('binrow', 'Deleted record', '<div class="v2-shb"><p data-rb-text></p><div class="mx-btns">'
    . ($d['canRestore'] ? '<button type="button" class="mx-btn" data-rb-restore><i class="ic ic-sm i-reply" aria-hidden="true"></i><span>Restore everything</span></button>' : '')
    . ($d['canPurge'] ? '<a class="mx-btn sec" href="recycle_bin.php" data-rb-purge><i class="ic ic-sm i-trash" aria-hidden="true"></i>Delete for good</a>' : '<button type="button" class="mx-btn sec" data-sheet-close>Close</button>') . '</div></div>');
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-q.css')) ?>">
<?= sl_phoneTop('Recycle bin', '', ['back' => sl_userIs('admin') ? 'admin_controls.php' : 'menu.php'], sl_phoneMore([['icon' => 'home', 'label' => 'Home', 'href' => sl_route('Main')], ['icon' => 'menu', 'label' => 'Menu', 'href' => 'menu.php']])) ?>
<main class="mx-body">
<nav class="mx-seg" aria-label="Which records"><?php foreach (['binned' => 'In the bin', 'restored' => 'Restored', 'purged' => 'Gone'] as $s => $l): ?><a href="<?= h($url(['status' => $s])) ?>"<?= $s === $k ? ' class="on" aria-current="page"' : '' ?>><?= $l ?><?= (int) $st[$s] ? ' ' . number_format((int) $st[$s]) : '' ?></a><?php endforeach; ?></nav>
<?php if ($st['binned'] + $st['restored'] + $st['purged'] > 5 || $f['q'] !== ''): ?><form class="mx-srch" method="get" action="recycle_bin.php" role="search"><input type="hidden" name="status" value="<?= h($k) ?>"><label><i class="ic i-search" aria-hidden="true"></i><input type="search" name="q" value="<?= h($f['q']) ?>" aria-label="Search the bin" placeholder="Number, name or who deleted it" autocomplete="off" enterkeyhint="search"></label></form><?php endif; ?>
<?php if (!$list['rows']): ?>
<section class="mx-card"><?= $f['q'] !== '' ? sl_mxEmpty('search', 'Nothing found', 'Try another number or name.') : sl_mxEmpty($k === 'binned' ? 'trash' : ($k === 'restored' ? 'reply' : 'check'), ['binned' => 'The bin is empty', 'restored' => 'Nothing restored yet', 'purged' => 'Nothing deleted for good'][$k], ['binned' => 'Records people delete wait here.', 'restored' => 'Records you bring back show here.', 'purged' => 'The number, who, when and why stay here.'][$k]) ?></section>
<?php else: ?>
<section class="mx-card mx-list"><?php foreach ($list['rows'] as $r): $act = $k === 'binned' && ($d['canRestore'] || $d['canPurge']); $more = $back($r);
$sub = $k === 'binned' ? 'Deleted by ' . $who($r['deleted_by_name']) . ' · ' . $when($r['deleted_at']) : ($k === 'restored' ? 'Restored by ' . $who($r['restored_by_name']) . ' · ' . $when($r['restored_at']) : $who($r['purged_by_name']) . ' · ' . $when($r['purged_at']) . ($r['purge_reason'] ? ' · reason: ' . $r['purge_reason'] : '')); ?>
<<?= $act ? 'button type="button" data-rb="' . h($r['batch_id']) . '" data-rb-name="' . h($name($r)) . '" data-rb-line="' . h(($more !== '' ? 'Comes back with ' . $more . '.' : 'It comes back as it was.') . ($r['reason'] ? ' Reason given: ' . $r['reason'] . '.' : '')) . '" aria-haspopup="dialog"' : 'div' ?> class="mx-row"><span class="mx-li"><i class="ic i-<?= $k === 'purged' ? 'trash' : ($k === 'restored' ? 'reply' : h($icon($r['main_table']))) ?>" aria-hidden="true"></i></span><span class="mx-rm"><b class="q-x"><?= h($name($r)) ?></b><small<?= $k === 'purged' ? ' style="white-space:normal"' : '' ?>><?= h($sub . ($k === 'binned' && $more !== '' ? ' · with ' . $more : '')) ?></small></span><?php if ($k !== 'binned'): ?><span class="mx-rr"><span class="sl-pill <?= $k === 'restored' ? 'delivered' : 'plain' ?>"><?= $k === 'restored' ? 'Restored' : 'Gone' ?></span></span><?php elseif ($act): ?><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i><?php endif; ?></<?= $act ? 'button' : 'div' ?>><?php endforeach; ?></section>
<?php $pages = (int) ceil($list['total'] / $list['per']); if ($pages > 1): ?><div class="mx-two"><?php if ($list['page'] > 1): ?><a class="mx-btn sec" href="<?= h($url(['page' => $list['page'] - 1])) ?>">Newer</a><?php else: ?><span></span><?php endif; ?><?php if ($list['page'] < $pages): ?><a class="mx-btn sec" href="<?= h($url(['page' => $list['page'] + 1])) ?>">Older</a><?php endif; ?></div><p class="mx-note">Page <?= (int) $list['page'] ?> of <?= $pages ?></p><?php endif; ?>
<?php endif; ?>
<p class="mx-note"><?= $k === 'binned' ? ($d['canRestore'] ? 'Restoring brings back every linked record, or none.' : 'You can look, but not restore. Ask an administrator.') : ($k === 'purged' ? 'These cannot come back.' : 'Restored records are back where they were.') ?></p>
</main>
