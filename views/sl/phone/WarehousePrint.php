<?php
/**
 * M-PrintPick: choose parcels and print their labels or receipts together. $d = sl_wpPrintPick() (views/sl/data/wh_phone.php).
 * Printing opens print_my_labels.php / print_my_receipts.php (staff need print_label / print_package there), up to 100 at once.
 */
require_once __DIR__ . '/_wh.php';
$slPhone['nav'] = 'staff'; $slPhone['tab'] = 'Scan';
$kind = ($_GET['kind'] ?? '') === 'receipts' && $d['canReceipt'] || !$d['canLabel'] ? 'receipts' : 'labels';
$size = ($_GET['size'] ?? '') === '12' ? '12' : '46';
$can = $d['canLabel'] || $d['canReceipt'];
$dates = ['0' => 'Today', '1' => 'Yesterday', '7' => 'Last 7 days', '30' => 'Last 30 days', 'all' => 'Any date'];
$rad = fn($n, $v, $l, $on) => '<label><input type="radio" name="' . $n . '" value="' . h($v) . '"' . ($on ? ' checked' : '') . '>' . h($l) . '</label>';
$so = '<option value="0">Any status</option>'; foreach ($d['statuses'] as $s) $so .= '<option value="' . $s['id'] . '"' . ($s['id'] === $d['st'] ? ' selected' : '') . '>' . h($s['l']) . '</option>';
$do = ''; foreach ($dates as $k => $l) $do .= '<option value="' . $k . '"' . ((string) $k === $d['dates'] ? ' selected' : '') . '>' . h($l) . '</option>';
$n = count($d['rows']);
$slPhone['scripts'][] = 'dataJs/sl/phone/more_rows.js';
?>
<?= sl_eTop('Print many', '', 'print_jobs.php', [sl_wpMay(sl_route('LabelStudio')) ? ['icon' => 'print', 'label' => 'Label settings and printer', 'href' => sl_route('LabelStudio')] : null]) ?>
<?= sl_wmCss() ?>
<main class="mx-body">
<form method="get" action="warehouse_print.php" class="mx-card mx-form" id="pp">
<?php if ($d['canLabel'] && $d['canReceipt']): ?><div class="mx-f"><small id="pp-k">Print</small><div class="mx-fseg" role="radiogroup" aria-labelledby="pp-k"><?= $rad('kind', 'labels', 'Labels', $kind === 'labels') . $rad('kind', 'receipts', 'Receipts', $kind === 'receipts') ?></div></div><?php endif; ?>
<?php if ($d['canLabel']): ?><div class="mx-f" id="pp-sz"<?= $kind === 'receipts' ? ' hidden' : '' ?>><small id="pp-s">Size</small><div class="mx-fseg" role="radiogroup" aria-labelledby="pp-s"><?= $rad('size', '46', '4×6 in', $size === '46') . $rad('size', '12', '1×2 in', $size === '12') ?></div></div><?php endif; ?>
<div class="mx-two"><?= sl_eSel('Status', 'status_courier', $so, false, 'data-pp-f') ?><?= sl_eSel('Dates', 'dates', $do, false, 'data-pp-f') ?></div>
<div class="mx-f"><small id="pp-p">Payment</small><div class="mx-fseg" role="radiogroup" aria-labelledby="pp-p" data-pp-f><?= $rad('pay', '', 'Any', $d['pay'] === '') . $rad('pay', 'paid', 'Paid', $d['pay'] === 'paid') . $rad('pay', 'due', 'Not paid', $d['pay'] === 'due') ?></div></div>
<label class="mx-f"><small>Find</small><input class="mx-in" type="search" name="search" value="<?= h($d['q']) ?>" placeholder="Name, locker or number" enterkeyhint="search"></label>
<noscript><button class="mx-btn sec">Show</button></noscript>
</form>
<div class="mx-sec"><h2 aria-live="polite"><?= sl_num($d['total']) ?> match · <span data-pp-n>0</span> chosen</h2></div>
<?php if (!$n): ?><?= sl_phoneState('search', 'No parcel matches', 'Choose another status or a longer time.', [['Show the last 30 days', 'warehouse_print.php?dates=30', 1]]) ?>
<?php else: ?>
<section class="mx-card" id="pp-list" data-more="30" data-more-word="parcels"><?php foreach ($d['rows'] as $r): ?><label class="v2-chk"><input type="checkbox" value="<?= h($r['key']) ?>" aria-label="<?= h($r['id'] . ' · ' . $r['cust']) ?>"><span><b><?= h($r['id'] . ' · ' . $r['cust']) ?></b><small><?= h(implode(' · ', array_filter([$r['sea'] ? 'Sea' : 'Air', $r['w'], $r['pcs'] ? $r['pcs'] . ' piece' . ($r['pcs'] === 1 ? '' : 's') : '', $r['printed'] !== '' ? 'label printed ' . $r['printed'] : '']))) ?></small></span></label><?php endforeach; ?></section>
<?php if ($d['total'] > $n): ?><p class="mx-note">Showing the newest <?= $n ?>. One print holds up to <?= $d['max'] ?>; narrow the dates for the rest.</p><?php endif; ?>
<?php if ($can): ?><div class="mx-btns wp-prn"><button type="button" class="mx-btn" disabled data-pp-none>Choose parcels to print</button><a class="mx-btn" href="print_my_labels.php" hidden target="_blank" rel="noopener" data-pp-go><i class="ic ic-sm i-print" aria-hidden="true"></i><span>Print</span></a><button type="button" class="mx-btn sec" data-pp-all>Select all <?= $n ?></button></div>
<?php else: ?><p class="mx-note">You can look at the list. Printing needs the right to print labels or receipts.</p><?php endif; ?>
<?php endif; ?>
</main>
<script>
(function () {
  var f = document.getElementById('pp'), list = document.getElementById('pp-list'), go = document.querySelector('[data-pp-go]'), all = document.querySelector('[data-pp-all]'), n = document.querySelector('[data-pp-n]');
  var val = function (k, d) { var x = f.querySelector('[name="' + k + '"]:checked'); return x ? x.value : d; };
  function draw() {
    var sz = document.getElementById('pp-sz'), rec = val('kind', <?= json_encode($kind) ?>) === 'receipts'; if (sz) sz.hidden = rec;
    if (!list) return;
    var on = Array.prototype.map.call(list.querySelectorAll('input:checked'), function (x) { return x.value; }), tot = list.querySelectorAll('input').length; n.textContent = on.length;
    if (all) all.textContent = on.length === tot ? 'Clear the selection' : 'Select all ' + tot;
    if (!go) return;
    go.hidden = !on.length; document.querySelector('[data-pp-none]').hidden = !!on.length;
    go.querySelector('span').textContent = 'Print ' + on.length + (rec ? ' receipt' : ' label') + (on.length === 1 ? '' : 's');
    if (on.length) go.href = (rec ? 'print_my_receipts.php?items=' : 'print_my_labels.php?size=' + val('size', '46') + '&items=') + on.join(',');
  }
  f.addEventListener('change', function (e) { if (e.target.closest('[data-pp-f]')) f.submit(); else draw(); });
  if (list) list.addEventListener('change', draw);
  if (all) all.addEventListener('click', function () { var b = list.querySelectorAll('input'), full = list.querySelectorAll('input:checked').length === b.length; b.forEach(function (x) { x.checked = !full; }); draw(); });
  draw();
})();
</script>
