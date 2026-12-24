<?php
/**
 * M-CReceipt: the in-app receipt of one bill (my_bills.php?receipt=order:ID | consol:ID,
 * sl_cmReceiptData() in views/sl/data/customer_money.php). Paid and not-paid states of the same card.
 */
require_once __DIR__ . '/_cmore.php';
$slPhone['tab'] = 'Bills';
$paid = !empty($d['paid']);
if ($d['kind'] === 'order' && isset($d['totalRaw'])) $d['total'] = sl_moneyDue($d['totalRaw']); // to the cent, as in the lists
$kv = function (array $pairs, array $mono = []): string {
    $out = '';
    foreach ($pairs as $k => $v) $out .= '<span><small>' . h($k) . '</small><b' . (in_array($k, $mono, true) ? ' class="mono"' : '') . '>' . h($v !== '' ? $v : '—') . '</b></span>';
    return $out;
};
$print = $d['kind'] === 'order' ? 'print_inv_ship.php?id=' . (int) $d['id'] : 'print_consolidate.php?id=' . (int) $d['id'];
$cmShare = 'Receipt ' . $d['no'] . ' · ' . $d['total'] . ($paid ? ' paid' : ' due');
?>
<?= sl_phoneTop('Receipt', '', ['back' => sl_route('MyBills')], sl_custMore($cmShare)) ?>
<main class="mx-body">
<nav class="mx-seg" aria-label="Bills"><a class="<?= $paid ? 'on' : '' ?>" href="<?= h(sl_route('MyBills', ['filter' => 'settled'])) ?>"<?= $paid ? ' aria-current="true"' : '' ?>>Paid</a><a class="<?= $paid ? '' : 'on' ?>" href="<?= h(sl_route('MyBills')) ?>"<?= $paid ? '' : ' aria-current="true"' ?>>Not paid</a></nav>
<section class="b2-pp">
<div class="b2-pph"><span class="b2-logo"><?= h($d['logo']) ?></span><span class="mx-rm"><b>PACKAGE RECEIPT <?= $paid ? 'PAID' : 'NOT PAID' ?></b><small><?= h($d['no']) ?> · <?= h($d['date']) ?></small></span><span class="b2-stamp<?= $paid ? '' : ' due' ?>"><?= $paid ? 'PAID' : 'NOT PAID' ?></span></div>
<div class="b2-pps"><small>Bill to</small><div class="b2-g2"><?= $kv($d['billTo']) ?></div></div>
<div class="b2-pps"><small>Shipment</small><div class="b2-g2"><?= $kv($d['shipment'], ['Tracking #']) ?></div></div>
<div class="b2-pps"><small>Items</small><div class="b2-it h"><span>Qty</span><span>Description</span><span>Weight</span></div>
<?php if ($d['items']): foreach ($d['items'] as $it): ?><div class="b2-it"><b><?= h($it['qty']) ?></b><span><?= h($it['desc'] !== '' ? $it['desc'] : 'Parcel') ?></span><span><?= h($it['w']) ?></span></div><?php endforeach; else: ?><div class="b2-it"><b>—</b><span>No item lines on this bill</span><span>—</span></div><?php endif; ?>
</div>
<div class="b2-pps"><small>Charges</small><div class="b2-ml" style="padding:0"><?php foreach ($d['charges'] as [$l, $v]): ?><div><span><?= h($l) ?></span><em><?= h($v) ?></em></div><?php endforeach; ?></div>
<div class="b2-big"><span><?= $paid ? 'Total paid' : 'Total due' ?></span><b><?= h($d['total']) ?></b></div>
<?php if ($d['rateNote'] !== ''): ?><small class="mx-note"><?= h($d['rateNote']) ?></small><?php endif; ?></div>
<?php if ($paid): ?>
<div class="b2-pps"><small>Payment</small><div class="b2-g2"><?= $kv($d['payment'], ['Reference']) ?></div></div>
<?php else: ?>
<div class="b2-pps"><small>How to pay</small><span><?= $d['payHref'] !== '' ? 'Pay online with Mobile Money or card, or at the office (cash, MoMo or card) with your tracking number.' : 'Pay at the office (cash, MoMo or card) with your tracking number, or ask your account manager about a bank transfer.' ?></span></div>
<?php endif; ?>
</section>
<div class="b2-row2"><a class="b2-gh" href="<?= h($print) ?>" target="_blank" rel="noopener"><i class="ic ic-sm i-print" aria-hidden="true"></i>Print</a><button type="button" class="b2-gh" data-mx-share="<?= h($print) ?>" data-title="Receipt <?= h($d['no']) ?>" data-text="<?= h($cmShare) ?>"><i class="ic ic-sm i-send" aria-hidden="true"></i>Share PDF</button></div>
<?php if (!$paid && $d['payHref'] !== ''): ?><a class="b2-cta pay" href="<?= h($d['payHref']) ?>"><i class="ic ic-sm i-card" aria-hidden="true"></i>Pay <?= h($d['total']) ?></a><?php endif; ?>
<?php if ($d['detailHref'] !== ''): ?><a class="b2-gh" href="<?= h($d['detailHref']) ?>">Open the <?= $d['kind'] === 'order' ? 'shipment' : 'consolidation' ?></a><?php endif; ?>
</main>
