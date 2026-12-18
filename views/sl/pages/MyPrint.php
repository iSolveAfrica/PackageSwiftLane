<?php
/**
 * Customer print centre (my_print.php): pick parcels, select all, then print receipts or labels
 * for all of them at once. Works without JavaScript (plain checkboxes and two submit buttons);
 * dataJs/sl/my_print.js adds select all, quick picks and the live count.
 */
if (!isset($d)) { $d = []; }
$rows = $d['rows'];
$paidN = count(array_filter($rows, fn($r) => !empty($r['paid'])));
$airN = count(array_filter($rows, fn($r) => $r['mode'] === 'Air'));
$chip = function (string $key, string $val, string $label) use ($d) {
    $on = $d[$key] === $val;
    return '<a href="' . h(sl_url([$key => $val, 'items' => null])) . '"' . ($on ? ' aria-current="page" class="on"' : '') . '>' . h($label) . '</a>';
};
?>
<div class="sl-head"><div><h1 class="sl-title">Print centre</h1><p class="sl-lede">Tick the parcels you want, or select them all, then print their receipts or labels in one go.</p></div><a class="sl-btn ghost" href="<?= h(sl_route('MyParcels')) ?>"><i class="ic ic-sm i-box" aria-hidden="true"></i>My parcels</a></div>

<div class="mp-kpis">
  <div class="mp-kpi"><span class="mp-ki"><i class="ic ic-sm i-box" aria-hidden="true"></i></span><div><b><?= count($rows) ?></b><small>parcels listed</small></div></div>
  <div class="mp-kpi"><span class="mp-ki sky"><i class="ic ic-sm i-plane" aria-hidden="true"></i></span><div><b><?= $airN ?> · <?= count($rows) - $airN ?></b><small>air · sea</small></div></div>
  <div class="mp-kpi"><span class="mp-ki green"><i class="ic ic-sm i-check" aria-hidden="true"></i></span><div><b><?= $paidN ?></b><small>paid</small></div></div>
  <div class="mp-kpi"><span class="mp-ki red"><i class="ic ic-sm i-alert" aria-hidden="true"></i></span><div><b><?= count($rows) - $paidN ?></b><small>not paid</small></div></div>
</div>

<section class="sl-card mp-filters">
  <form class="sl-search" method="get" action="my_print.php"><?php foreach (['filter', 'mode', 'pay'] as $k): ?><input type="hidden" name="<?= $k ?>" value="<?= h($d[$k]) ?>"><?php endforeach; ?><i class="ic i-search" aria-hidden="true"></i><input name="q" aria-label="Search your parcels" placeholder="Tracking number or store" value="<?= h($d['q']) ?>"><button class="sl-ib" type="submit" aria-label="Search"><i class="ic i-right" aria-hidden="true"></i></button></form>
  <div class="mp-chips">
    <nav aria-label="Status"><?= $chip('filter', 'all', 'All') . $chip('filter', 'active', 'On the way') . $chip('filter', 'ready', 'Ready') . $chip('filter', 'delivered', 'Delivered') ?></nav>
    <nav aria-label="Mode"><?= $chip('mode', 'all', 'Air & sea') . $chip('mode', 'air', 'Air') . $chip('mode', 'sea', 'Sea') ?></nav>
    <nav aria-label="Payment"><?= $chip('pay', 'all', 'Any payment') . $chip('pay', 'paid', 'Paid') . $chip('pay', 'due', 'Not paid') ?></nav>
  </div>
</section>

<form class="mp-form" method="get" action="print_my_receipts.php" target="_blank" data-mp data-max="<?= (int) $d['max'] ?>">
<?php if ($rows): ?>
<section class="sl-card mp-list">
  <div class="mp-lh">
    <label class="mp-ck"><input type="checkbox" data-mp-all aria-label="Select all <?= count($rows) ?> parcels"><span>Select all <b><?= count($rows) ?></b></span></label>
    <span class="grow"></span>
    <span class="mp-quick"><span class="mut sm">Quick pick:</span><button type="button" class="sl-btn ghost sm" data-mp-pick="due">Not paid</button><button type="button" class="sl-btn ghost sm" data-mp-pick="paid">Paid</button><button type="button" class="sl-btn ghost sm" data-mp-pick="ready">Ready</button><button type="button" class="sl-btn ghost sm" data-mp-pick="none">Clear</button></span>
  </div>
  <div class="mp-rows">
  <?php foreach ($rows as $r): $ready = stripos($r['st'], 'ready') !== false; ?>
    <label class="mp-row" data-paid="<?= $r['paid'] ? 1 : 0 ?>" data-ready="<?= $ready ? 1 : 0 ?>">
      <input type="checkbox" name="items[]" value="<?= h($r['key']) ?>" <?= isset($d['preset'][$r['key']]) ? 'checked' : '' ?> aria-label="Select <?= h($r['id']) ?>">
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

<div class="mp-bar" data-mp-bar>
  <div class="mp-sel"><b data-mp-count>0</b> <span>selected</span><small class="mut" data-mp-note>Tick parcels or use Select all</small></div>
  <span class="grow"></span>
  <label class="mp-size"><span class="mut sm">Label size</span><select name="size" aria-label="Label size"><option value="46" <?= $d['size'] === '46' ? 'selected' : '' ?>>4 × 6 in</option><option value="12" <?= $d['size'] === '12' ? 'selected' : '' ?>>1 × 2 in</option></select></label>
  <button type="submit" class="sl-btn ghost" data-mp-go formaction="print_my_labels.php"><i class="ic ic-sm i-tag" aria-hidden="true"></i>Print labels</button>
  <button type="submit" class="sl-btn" data-mp-go formaction="print_my_receipts.php"><i class="ic ic-sm i-receipt" aria-hidden="true"></i>Print receipts</button>
</div>
<?php else: ?>
<section class="sl-card sl-empty"><span class="sl-tile"><i class="ic i-print" aria-hidden="true"></i></span><h2 class="sl-ct"><?= $d['q'] !== '' ? 'No matching parcels' : 'Nothing to print here' ?></h2><p><?= $d['q'] !== '' ? 'Try another tracking number or store name.' : 'Change the filters above, or come back when your parcels arrive.' ?></p></section>
<?php endif; ?>
</form>
