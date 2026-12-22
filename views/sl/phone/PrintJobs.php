<?php
/**
 * M-PrintJobs: $d = sl_wpPrintJobs() (views/sl/data/wh_phone.php). The app opens the phone's or computer's own print window,
 * so it knows what was opened for printing, not what the printer did; the page says so instead of showing a made-up queue.
 */
require_once __DIR__ . '/_wh.php';
$slPhone['nav'] = 'staff'; $slPhone['tab'] = 'Scan';
$lab = fn($j, $size) => 'print_label_ship.php?type=' . $j['m'] . '&id=' . $j['oid'] . '&size=' . $size;
$rec = fn($j) => 'print_my_receipts.php?items=' . ($j['m'] === 'sea' ? 'p' : 'a') . $j['oid'];
$many = $user->cdp_hasPermission('warehouse_view');
$wn = count($d['wait']); $jn = count($d['jobs']);
$first = $wn ? 'wait' : 'done';
$slPhone['scripts'][] = 'dataJs/sl/phone/more_rows.js';
?>
<?= sl_eTop('Print jobs', 'Last 30 days', 'scan.php', [sl_wpMay(sl_route('LabelStudio')) ? ['icon' => 'print', 'label' => 'Label settings and printer', 'href' => sl_route('LabelStudio')] : null]) ?>
<?= sl_wmCss() ?>
<main class="mx-body">
<div class="mx-seg" role="tablist" aria-label="Print jobs" data-v2-tabs><?php if ($d['canLabel']): ?><button type="button" role="tab" aria-controls="pj-wait" aria-selected="<?= $first === 'wait' ? 'true' : 'false' ?>" class="<?= $first === 'wait' ? 'on' : '' ?>">No label yet <?= $wn ?></button><?php endif; ?><button type="button" role="tab" aria-controls="pj-done" aria-selected="<?= $first === 'done' ? 'true' : 'false' ?>" class="<?= $first === 'done' ? 'on' : '' ?>">Printed <?= $jn ?></button></div>
<?php if ($d['canLabel']): ?>
<div class="v2-rest" role="tabpanel" id="pj-wait"<?= $first === 'wait' ? '' : ' hidden' ?>>
<?php if ($wn): ?><section class="mx-card mx-list" data-more="30" data-more-word="parcels"><?php foreach (array_slice($d['wait'], 0, 200) as $j): ?><a class="mx-row" href="<?= h($lab($j, '46')) ?>" target="_blank" rel="noopener"><span class="mx-li"><i class="ic i-print" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($j['p']['id']) ?></b><small><?= h($j['p']['cust'] . ' · ' . $j['p']['w'] . ' · ' . sl_ago($j['at'])) ?></small></span><span class="mx-rr"><span class="sl-pill pending">Print</span></span></a><?php endforeach; ?></section><p class="mx-note">Parcels from the last 14 days whose label was never opened for printing.<?= $wn > 200 ? ' Showing the newest 200 of ' . $wn . '.' : '' ?></p>
<?php else: ?><?= sl_phoneState('check', 'Every new parcel has a label', 'Parcels from the last 14 days that still need one show here.', [], 'ok') ?><?php endif; ?>
</div>
<?php endif; ?>
<div class="v2-rest" role="tabpanel" id="pj-done"<?= $first === 'done' ? '' : ' hidden' ?>>
<?php if ($jn): ?><section class="mx-card mx-list" data-more="30"><?php foreach (array_slice($d['jobs'], 0, 60) as $i => $j): ?><button type="button" class="mx-row" data-sheet="re<?= $i ?>" aria-haspopup="dialog"><span class="mx-li"><i class="ic i-<?= $j['n'] > 1 ? 'print' : 'check' ?>" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($j['p']['id']) ?></b><small><?= h($j['kind'] . ' · ' . $j['who'] . ', ' . sl_date($j['at'], date('Y-m-d') === substr((string) $j['at'], 0, 10) ? 'H:i' : 'M j, H:i')) ?></small></span><span class="mx-rr"><span class="sl-pill <?= $j['n'] > 1 ? 'onway' : 'delivered' ?>"><?= $j['n'] > 1 ? $j['n'] . ' times' : 'Printed' ?></span></span></button><?php
    $b = $j['kind'] === 'Receipt' ? '<a class="mx-btn" target="_blank" rel="noopener" href="' . h($rec($j)) . '">Print the receipt again</a>' : '<a class="mx-btn" target="_blank" rel="noopener" href="' . h($lab($j, $j['size'])) . '">Print the label again</a><a class="mx-btn sec" target="_blank" rel="noopener" href="' . h($lab($j, $j['size'] === '46' ? '12' : '46')) . '">Print it as ' . ($j['size'] === '46' ? '1×2' : '4×6') . ' in</a>';
    sl_phoneSheet('re' . $i, $j['p']['id'], '<div class="v2-shb"><p class="mx-note">' . h($j['p']['cust'] . ' · ' . $j['p']['w'] . '. ' . $j['kind'] . ', opened for printing ' . ($j['n'] === 1 ? 'once' : $j['n'] . ' times') . '.') . '</p><div class="mx-btns">' . $b . (sl_wpHref($j['m'], $j['oid']) !== '' ? '<a class="mx-btn sec" href="' . h(sl_wpHref($j['m'], $j['oid'])) . '">Open the parcel</a>' : '') . '</div></div>');
endforeach; ?></section>
<?php else: ?><?= sl_phoneState('print', 'Nothing printed yet', $d['all'] ? 'Labels and receipts opened for printing show here with who and when.' : 'Labels and receipts you open for printing show here.') ?><?php endif; ?>
<p class="mx-note"><?= $d['all'] ? 'Everybody’s prints.' : 'Your own prints.' ?> “Printed” means it was opened for printing: a browser does not report what the printer did.</p>
</div>
<section class="mx-card mx-kv"><?= sl_eKv('print', 'Printer', h($d['printer'] !== '' ? $d['printer'] : 'Not named')) ?><?= sl_eKv('box', 'Label paper', h($d['big'] . ' and ' . $d['small'])) ?><?= sl_eKv('user', 'Settings', ['mine' => 'Yours', 'team' => 'The team’s'][$d['from']] ?? 'Standard') ?></section>
<div class="mx-btns"><?php if ($d['canLabel']): ?><a class="mx-btn sec" href="print_label_ship.php?test=1&amp;size=46" target="_blank" rel="noopener"><i class="ic ic-sm i-print" aria-hidden="true"></i>Print a test label</a><?php endif; ?><?php if ($many): ?><a class="mx-btn" href="warehouse_print.php">Select many</a><?php endif; ?></div>
</main>
