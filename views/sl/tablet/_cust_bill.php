<?php
/**
 * One bill of the customer as a receipt, beside a list or on its own. Expects $rc = sl_cmReceiptData() (null when it is not theirs)
 * and $part, the name of the pane. What cannot be paid online says where to pay.
 */
if (!$rc): ?>
<section class="pn scr" aria-label="Receipt" data-tb-part="<?= h($part) ?>"><div class="none" style="flex:1"><i class="ic i-receipt" aria-hidden="true"></i><b>Nothing chosen</b></div></section>
<?php return; endif;
$paid = !empty($rc['paid']);
$bn = array_values(array_filter(array_column($rc['items'], 'desc')));
$bt = $rc['kind'] === 'consol' ? 'Shipped together, ' . count($bn) . ' parcel' . (count($bn) === 1 ? '' : 's') : ($bn ? ucfirst(mb_strimwidth((string) $bn[0], 0, 60, '…')) . (count($bn) > 1 ? ' and ' . (count($bn) - 1) . ' more' : '') : (string) $rc['no']);
$print = $rc['kind'] === 'order' ? 'print_inv_ship.php?id=' . (int) $rc['id'] : 'print_consolidate.php?id=' . (int) $rc['id'];
$parcel = $rc['kind'] === 'order' ? sl_route('MyParcels') . '?filter=all&q=' . rawurlencode((string) $rc['no']) . '&sel=a' . (int) $rc['id'] : (string) $rc['detailHref'];
?>
<section class="pn scr" aria-label="Receipt" data-tb-part="<?= h($part) ?>">
<div style="padding:22px 22px 0" class="rowx cu-rwr"><button type="button" class="mx-ib tb-up" data-tb-list aria-label="Back to the list"><i class="ic i-left" aria-hidden="true"></i></button><div style="flex:1;min-width:0"><small class="cu-mu"><?= $paid ? 'Paid' : 'To pay' ?></small><div class="cu-tot"><?= h($rc['total']) ?></div></div><?= sl_tabletIcon('print', 'Print', $print, 'target="_blank" rel="noopener"') ?><button type="button" class="mx-ib" aria-label="Share" data-mx-share="<?= h($print) ?>" data-title="Receipt <?= h($rc['no']) ?>" data-text="<?= h('Receipt ' . $rc['no'] . ' · ' . $rc['total'] . ($paid ? ' paid' : ' due')) ?>"><i class="ic i-upload" aria-hidden="true"></i></button></div>
<div style="padding:16px 22px 22px;display:flex;flex-direction:column;gap:16px;flex:1">
<div class="cu-rc"><div class="rowx cu-rwr"><?= sl_cuArt($bt) ?><div style="flex:1;min-width:0"><b style="font-size:17px;font-weight:600"><?= h($bt) ?></b><small class="cu-mu" style="display:block"><span class="mono"><?= h($rc['no']) ?></span> · <?= h($rc['date']) ?></small></div><span class="cu-stamp<?= $paid ? '' : ' due' ?>"><?= $paid ? 'Paid' : 'Not paid' ?></span></div><hr>
<?php foreach ($rc['shipment'] as $k => $v) if (!in_array(trim((string) $v), ['', '—'], true) && $v !== $rc['no']) echo sl_cuLine($k, (string) $v); ?>
<?= sl_cuLine('Bill to', implode(' · ', array_filter([$rc['billTo']['Name'], $rc['billTo']['Locker']]))) ?><?php if (count($rc['items']) > 1): ?><hr><?php foreach ($rc['items'] as $i) echo sl_cuLine(($i['desc'] !== '' ? $i['desc'] : 'Parcel') . ' × ' . $i['qty'], (string) $i['w']); endif; ?><hr>
<?php foreach ($rc['charges'] as [$l, $v]) echo sl_cuLine($l, (string) $v); ?>
<?= sl_cuLine($paid ? 'Total paid' : 'Total to pay', (string) $rc['total'], 't') ?>
<?php if ($paid && $rc['payment']): ?><hr><?php foreach ($rc['payment'] as $k => $v) if (trim((string) $v) !== '') echo sl_cuLine($k, (string) $v); endif; ?>
<?php if ($rc['rateNote'] !== ''): ?><small class="cu-mu" style="display:block;margin-top:8px"><?= h($rc['rateNote']) ?></small><?php endif; ?></div>
<?php if (!$paid && $rc['payHref'] === ''): ?><div><b class="cu-h3">Pay at the office</b><div class="cu-way"><span><i class="ic i-dollar" aria-hidden="true"></i>Cash</span><span><i class="ic i-phone" aria-hidden="true"></i>MoMo</span><span><i class="ic i-card" aria-hidden="true"></i>Card</span></div><small class="cu-mu">Give your number <b class="mono"><?= h($rc['no']) ?></b></small></div><?php endif; ?>
<div class="col" style="gap:10px;margin-top:auto"><?php if (!$paid && $rc['payHref'] !== ''): ?><a class="tbtn gold wide" href="<?= h($rc['payHref']) ?>">Pay <?= h($rc['total']) ?></a><?php elseif (!$paid): ?><a class="tbtn pri wide" href="<?= h('support.php?q=' . rawurlencode('How do I pay ' . $rc['no'] . '?')) ?>"><i class="ic i-help" aria-hidden="true"></i>Ask how to pay</a><?php endif; ?>
<div class="rowx wrapx"><?php if ($parcel !== ''): ?><a class="tbtn" style="flex:1" href="<?= h($parcel) ?>"><i class="ic i-box" aria-hidden="true"></i>Open the parcel</a><?php endif; ?><a class="tbtn" style="flex:1" href="<?= h('support.php?q=' . rawurlencode('Question about the bill ' . $rc['no'])) ?>"><i class="ic i-flag" aria-hidden="true"></i>Question it</a></div></div>
</div></section>
