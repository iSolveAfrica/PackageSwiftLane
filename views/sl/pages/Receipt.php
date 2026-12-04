<?php
/** Receipt - one bill of the customer (my_bills.php?receipt=…, sl_cmReceiptData()). Web layout of the phone receipt. */
$paid = !empty($d['paid']);
$kv = function (array $pairs): string { $out = ''; foreach ($pairs as $k => $v) $out .= '<span>' . h($k) . '</span><span>' . h($v !== '' ? $v : '—') . '</span>'; return $out; };
$print = $d['kind'] === 'order' ? 'print_inv_ship.php?id=' . (int) $d['id'] : 'print_consolidate.php?id=' . (int) $d['id'];
?>
<div class="row g8 sm mut"><i class="ic ic-sm i-receipt" aria-hidden="true"></i><a href="<?= h(sl_route('MyBills')) ?>">My bills</a><i class="ic ic-sm i-right" aria-hidden="true"></i><span style="color:var(--ink)">Receipt <?= h($d['no']) ?></span></div>
<section class="sl-card col g16" style="max-width:720px;margin:24px auto;padding:28px">
  <div class="row between wrap g12"><div class="col g4"><h1 class="sl-title">Package receipt · <?= $paid ? 'paid' : 'not paid' ?></h1><span class="mut sm"><?= h($d['no']) ?> · <?= h($d['date']) ?></span></div><span class="sl-pill <?= $paid ? 'paid' : 'overdue' ?>"><?= $paid ? 'PAID' : 'NOT PAID' ?></span></div>
  <div class="grid cols2" style="gap:16px"><div class="col g6"><h2 class="sl-ct">Bill to</h2><div class="sl-kv"><?= $kv($d['billTo']) ?></div></div><div class="col g6"><h2 class="sl-ct">Shipment</h2><div class="sl-kv"><?= $kv($d['shipment']) ?></div></div></div>
  <h2 class="sl-ct">Items</h2>
  <table class="sl-table"><thead><tr><th>Qty</th><th>Description</th><th>Weight</th></tr></thead><tbody><?php foreach ($d['items'] as $it): ?><tr><td><?= h($it['qty']) ?></td><td><?= h($it['desc'] !== '' ? $it['desc'] : 'Parcel') ?></td><td><?= h($it['w']) ?></td></tr><?php endforeach; if (!$d['items']): ?><tr><td colspan="3" class="mut">No item lines on this bill</td></tr><?php endif; ?></tbody></table>
  <h2 class="sl-ct">Charges</h2>
  <div class="sl-kv"><?php foreach ($d['charges'] as [$l, $v]): ?><span><?= h($l) ?></span><span><?= h($v) ?></span><?php endforeach; ?><span><b><?= $paid ? 'Total paid' : 'Total due' ?></b></span><span><b><?= h($d['total']) ?></b></span></div>
  <?php if ($d['rateNote'] !== ''): ?><span class="mut sm"><?= h($d['rateNote']) ?></span><?php endif; ?>
  <?php if ($paid): ?><h2 class="sl-ct">Payment</h2><div class="sl-kv"><?= $kv($d['payment']) ?></div><?php endif; ?>
  <div class="row g8 wrap"><a class="sl-btn ghost" href="<?= h($print) ?>" target="_blank" rel="noopener"><i class="ic ic-sm i-print" aria-hidden="true"></i>Print</a><?php if (!$paid && $d['payHref'] !== ''): ?><a class="sl-btn" href="<?= h($d['payHref']) ?>"><i class="ic ic-sm i-card" aria-hidden="true"></i>Pay now · <?= h($d['total']) ?></a><?php endif; ?><?php if ($d['detailHref'] !== ''): ?><a class="sl-btn ghost" href="<?= h($d['detailHref']) ?>">Open the <?= $d['kind'] === 'order' ? 'shipment' : 'consolidation' ?></a><?php endif; ?></div>
</section>
