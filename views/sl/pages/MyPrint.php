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

<?php $pp = ['rows' => $rows, 'preset' => $d['preset'], 'size' => $d['size'], 'max' => $d['max'], 'empty' => $d['q'] !== '' ? ['No matching parcels', 'Try another tracking number or store name.'] : ['Nothing to print here', 'Change the filters above, or come back when your parcels arrive.']]; include __DIR__ . '/partials/print_picker.php'; ?>
