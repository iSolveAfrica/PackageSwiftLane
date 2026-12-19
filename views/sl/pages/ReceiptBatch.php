<?php
/**
 * Several receipts in one print job (print_my_receipts.php). Each receipt is the normal
 * receipt (partials/receipt_body.php, Receipt Studio layout) on its own page.
 */
if (!isset($d)) { $d = []; }
$list = $d['receipts'] ?? [];
$canPay = false;
$slBatch = true;
$paidN = count(array_filter($list, fn($x) => !empty($x['paidState'])));
?>
<div class="sl-noprint rb-bar">
  <div class="col"><b><?= count($list) ?> receipt<?= count($list) === 1 ? '' : 's' ?> ready</b><small class="mut"><?= $paidN ?> paid · <?= count($list) - $paidN ?> not paid<?= $d['skipped'] ? ' · ' . (int) $d['skipped'] . ' skipped (not found or not yours)' : '' ?></small></div>
  <span class="grow"></span>
  <?php if ($list): ?><button type="button" class="sl-btn" data-sl-print><i class="ic ic-sm i-print" aria-hidden="true"></i>Print all</button>
  <a class="sl-btn ghost" href="<?= h($d['labelsUrl']) ?>"><i class="ic ic-sm i-tag" aria-hidden="true"></i>Labels for these</a><?php endif; ?>
  <a class="sl-btn ghost" href="<?= h($d['backUrl']) ?>">Back</a>
</div>
<?php if (!$list): ?><div class="sl-empty" style="padding:40px">No receipts to print. Pick parcels on the print page first.</div><?php endif; ?>
<?php foreach ($list as $i => $r): ?>
<div class="rb-page"><?php include __DIR__ . '/partials/receipt_body.php'; ?></div>
<?php endforeach; ?>
<style>
body{background:#f2f2ef}
.rb-bar{position:sticky;top:0;z-index:5;display:flex;align-items:center;gap:10px;flex-wrap:wrap;padding:12px 16px;background:#fff;border-bottom:1px solid #e4e4e0}
.rb-bar .col{display:flex;flex-direction:column}
.rb-page{display:flex;justify-content:center;padding:16px 0}
.rb-page .rx{box-shadow:0 1px 3px rgba(0,0,0,.08);border-radius:6px}
@media print{body{background:#fff}.rb-page{padding:0;break-after:page;page-break-after:always}.rb-page:last-child{break-after:auto;page-break-after:auto}.rb-page .rx{box-shadow:none;border-radius:0}}
</style>
