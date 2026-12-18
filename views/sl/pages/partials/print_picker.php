<?php
/**
 * Pick parcels and print their receipts or labels together. Used by the customer print centre
 * (MyPrint) and by staff on a customer's profile (CustomerProfile, Print tab).
 * Expects $pp = ['rows' => sl_portalShipments rows (with key, paid), 'preset' => [key => n],
 * 'size' => '46'|'12', 'max' => int, 'empty' => [title, text], 'flush' => bool].
 * Printing: print_my_receipts.php / print_my_labels.php (new tab). Works without JavaScript.
 */
$rows = $pp['rows'];
$pp += ['preset' => [], 'size' => '46', 'max' => 100, 'empty' => ['Nothing to print here', 'No parcels yet.'], 'flush' => false];
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/print_picker.css')) ?>">
<script defer src="<?= h(cdp_asset('dataJs/sl/my_print.js')) ?>"></script>
<form class="mp-form" method="get" action="print_my_receipts.php" target="_blank" data-mp data-max="<?= (int) $pp['max'] ?>">
<?php if ($rows): ?>
<?php
// "Select by" choices built from the rows on screen, with counts.
$stCount = [];
foreach ($rows as $r) $stCount[$r['st']] = ($stCount[$r['st']] ?? 0) + 1;
arsort($stCount);
$today = date('Y-m-d');
?>
<section class="<?= $pp['flush'] ? '' : 'sl-card ' ?>mp-top" data-mp-bar>
  <div class="mp-act">
    <label class="mp-ck"><input type="checkbox" data-mp-all aria-label="Select all <?= count($rows) ?> parcels"><span>Select all <b><?= count($rows) ?></b></span></label>
    <div class="mp-sel"><b data-mp-count>0</b> <span>selected</span><small class="mut" data-mp-note>Tick parcels, use Select all or Select by</small></div>
    <span class="grow"></span>
    <label class="mp-size"><span class="mut sm">Label size</span><select name="size" aria-label="Label size"><option value="46" <?= $pp['size'] === '46' ? 'selected' : '' ?>>4 × 6 in</option><option value="12" <?= $pp['size'] === '12' ? 'selected' : '' ?>>1 × 2 in</option></select></label>
    <button type="submit" class="sl-btn ghost" data-mp-go formaction="print_my_labels.php"><i class="ic ic-sm i-tag" aria-hidden="true"></i>Print labels</button>
    <button type="submit" class="sl-btn" data-mp-go formaction="print_my_receipts.php"><i class="ic ic-sm i-receipt" aria-hidden="true"></i>Print receipts</button>
  </div>
  <div class="mp-by" data-mp-by data-today="<?= $today ?>">
    <span class="mp-by-l"><i class="ic ic-sm i-filter" aria-hidden="true"></i>Select by</span>
    <label><span class="mut sm">Status</span><select data-mp-st aria-label="Select by status"><option value="">Any status</option><?php foreach ($stCount as $st => $n): ?><option value="<?= h($st) ?>"><?= h($st) ?> (<?= $n ?>)</option><?php endforeach; ?></select></label>
    <label><span class="mut sm">Time frame</span><select data-mp-tf aria-label="Select by time frame"><option value="">Any time</option><option value="today">Today</option><option value="yesterday">Yesterday</option><option value="7">Last 7 days</option><option value="30">Last 30 days</option><option value="month">This month</option><option value="lastmonth">Last month</option><option value="90">Last 3 months</option><option value="older30">Older than 30 days</option><option value="custom">Custom dates…</option></select></label>
    <span class="mp-range" data-mp-range hidden><input type="date" data-mp-from aria-label="From date" max="<?= $today ?>"><span class="mut">to</span><input type="date" data-mp-to aria-label="To date" max="<?= $today ?>"></span>
    <label><span class="mut sm">Payment</span><select data-mp-pay aria-label="Select by payment"><option value="">Paid or not</option><option value="due">Not paid</option><option value="paid">Paid</option></select></label>
    <button type="button" class="sl-btn sm" data-mp-apply>Select matching <b data-mp-match></b></button>
    <button type="button" class="sl-btn ghost sm" data-mp-add title="Keep what is ticked and add the matches">Add to selection</button>
    <button type="button" class="sl-btn ghost sm" data-mp-pick="none">Clear</button>
  </div>
</section>

<section class="<?= $pp['flush'] ? '' : 'sl-card ' ?>mp-list">
  <div class="mp-rows">
  <?php foreach ($rows as $r): ?>
    <label class="mp-row" data-paid="<?= $r['paid'] ? 1 : 0 ?>" data-st="<?= h($r['st']) ?>" data-day="<?= h($r['day'] ?? '') ?>">
      <input type="checkbox" name="items[]" value="<?= h($r['key']) ?>" <?= isset($pp['preset'][$r['key']]) ? 'checked' : '' ?> aria-label="Select <?= h($r['id']) ?>">
      <span class="mp-mode <?= $r['mode'] === 'Air' ? 'air' : 'sea' ?>"><i class="ic ic-sm <?= $r['mode'] === 'Air' ? 'i-plane' : 'i-ship' ?>" aria-hidden="true"></i></span>
      <span class="mp-main"><b class="mono"><?= h($r['id']) ?></b><small class="mut"><?= h($r['from'] === '—' ? 'Your shipment' : $r['from']) ?> · <?= h($r['date']) ?></small></span>
      <span class="mp-w mut"><?= h($r['w']) ?></span>
      <span class="mp-amt"><b><?= h($r['c']) ?></b><span class="sl-pill <?= $r['paid'] ? 'delivered' : 'overdue' ?>"><?= $r['paid'] ? 'Paid' : 'Not paid' ?></span></span>
      <span class="mp-st"><span class="sl-pill <?= h($r['cls']) ?>"><?= h($r['st']) ?></span></span>
      <span class="mp-one">
        <a class="sl-ib sm" href="print_my_receipts.php?items=<?= h($r['key']) ?>" target="_blank" title="Print this receipt" aria-label="Print receipt for <?= h($r['id']) ?>"><i class="ic ic-sm i-receipt" aria-hidden="true"></i></a>
        <a class="sl-ib sm" href="print_my_labels.php?items=<?= h($r['key']) ?>" target="_blank" title="Print this label" aria-label="Print label for <?= h($r['id']) ?>"><i class="ic ic-sm i-tag" aria-hidden="true"></i></a>
      </span>
    </label>
  <?php endforeach; ?>
  </div>
</section>
<?php else: ?>
<section class="sl-card sl-empty"><span class="sl-tile"><i class="ic i-print" aria-hidden="true"></i></span><h2 class="sl-ct"><?= h($pp['empty'][0]) ?></h2><p><?= h($pp['empty'][1]) ?></p></section>
<?php endif; ?>
</form>
