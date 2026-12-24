<?php
/**
 * T-Print: choose parcels, see the label as it prints, and what was opened for printing. Shared by PrintJobs.php
 * (print_jobs.php) and WarehousePrint.php (warehouse_print.php). Needs $jobs = sl_wpPrintJobs() and, for people who may
 * see the warehouse, $pick = sl_wpPrintPick() (views/sl/data/wh_phone.php).
 * The preview is the real label page with embed=1, which the server does not log as printed.
 */
require_once CDP_ROOT . '/views/sl/phone/_e.php';
$slPhone['nav'] = 'staff';
$slPhone['scripts'][] = 'dataJs/sl/tablet/ops.js';
$self = basename((string) $_SERVER['SCRIPT_NAME']);
$canL = $jobs['canLabel']; $canR = $jobs['canReceipt'];
$sets = [];
if ($canL) $sets['wait'] = 'No label yet';
if ($pick) $sets += ['all' => 'All'] + (cdp_financeEnabled() ? ['paid' => 'Paid', 'due' => 'Not paid'] : []);
$show = is_string($_GET['show'] ?? null) && isset($sets[$_GET['show']]) ? $_GET['show'] : (isset($_GET['pay'], $sets[$_GET['pay']]) ? $_GET['pay'] : ($canL && $jobs['wait'] && $self === 'print_jobs.php' && !isset($_GET['search']) ? 'wait' : (isset($sets['all']) ? 'all' : 'wait')));
if ($show !== 'wait' && $pick) $pick = sl_wpPrintPick(['pay' => $show === 'all' ? '' : $show] + $_GET);
$q = mb_substr(trim(is_string($_GET['search'] ?? null) ? $_GET['search'] : ''), 0, 80);
if ($show === 'wait') {
    $rows = array_map(fn($j) => ['key' => ($j['m'] === 'sea' ? 'p' : 'a') . $j['oid'], 'id' => $j['p']['id'], 'cust' => $j['p']['cust'], 'w' => $j['p']['w'], 'sea' => $j['m'] === 'sea', 'rt' => sl_ago($j['at'])], $jobs['wait']);
    if ($q !== '') $rows = array_values(array_filter($rows, fn($r) => stripos($r['id'] . ' ' . $r['cust'], $q) !== false));
    $total = count($rows); $rows = array_slice($rows, 0, 100);
} else {
    $rows = array_map(fn($r) => $r + ['rt' => $r['printed'] !== '' ? 'Printed ' . $r['printed'] : 'No label'], $pick['rows']);
    $total = $pick['total'];
}
/* a shipment booked by ocean says Sea, as its label does */
if ($ids = array_map(fn($r) => (int) substr($r['key'], 1), array_filter($rows, fn($r) => $r['key'][0] === 'a'))) {
    $by = []; foreach (sl_rows('SELECT order_id, order_item_category AS c FROM cdb_add_order WHERE order_id IN (' . implode(',', $ids) . ')') as $x) $by['a' . (int) $x->order_id] = cdp_isSeaCategory($x->c);
    foreach ($rows as &$r) $r['sea'] = $r['sea'] || !empty($by[$r['key']]);
    unset($r);
}
$dates = ['0' => 'Today', '1' => 'Yesterday', '7' => 'Last 7 days', '30' => 'Last 30 days', 'all' => 'Any date'];
$kind = ($_GET['kind'] ?? '') === 'receipts' && $canR || !$canL ? 'rec' : (($_GET['size'] ?? '') === '12' ? '12' : '46');
$studio = sl_wpMay(sl_route('LabelStudio'));
$lab = fn($j, $size) => 'print_label_ship.php?type=' . $j['m'] . '&id=' . $j['oid'] . '&size=' . $size;
$list = array_slice($jobs['jobs'], 0, 60);
foreach ($list as $i => $j) {
    $o = $j['kind'] === 'Receipt' ? [['icon' => 'print', 'label' => 'Print the receipt again', 'href' => 'print_my_receipts.php?items=' . ($j['m'] === 'sea' ? 'p' : 'a') . $j['oid'], 'attrs' => 'target="_blank" rel="noopener"']]
        : [['icon' => 'print', 'label' => 'Print the label again', 'href' => $lab($j, $j['size']), 'attrs' => 'target="_blank" rel="noopener"'], ['icon' => 'tag', 'label' => 'Print it as ' . ($j['size'] === '46' ? '1×2' : '4×6') . ' in', 'href' => $lab($j, $j['size'] === '46' ? '12' : '46'), 'attrs' => 'target="_blank" rel="noopener"']];
    if (sl_wpHref($j['m'], $j['oid']) !== '') $o[] = ['icon' => 'box', 'label' => 'Open the parcel', 'href' => sl_wpHref($j['m'], $j['oid'])];
    sl_phoneSheet('re' . $i, $j['p']['id'], '<p style="color:var(--muted);font-size:15px;padding:0 20px 10px">' . h($j['p']['cust'] . ' · ' . $j['p']['w'] . ' · ' . $j['kind'] . ', opened ' . ($j['n'] === 1 ? 'once' : $j['n'] . ' times')) . '</p>' . implode('', array_map('sl_phoneSheetRow', $o)));
}
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/tablet/ops.css')) ?>">
<?= sl_tabletTop('Print', $canL ? sl_num(count($jobs['wait'])) . ' without a label' : 'Receipts', $studio ? '<a class="tbtn" href="' . h(sl_route('LabelStudio')) . '"><i class="ic i-edit" aria-hidden="true"></i>Label layout</a>' : '') ?>
<main class="tc fit" data-op-pick="print"><div class="sp3" data-op-l>
<section class="pn tl" aria-label="Parcels" data-tb-part="list">
<div class="top"><form method="get" action="<?= h($self) ?>" role="search" data-tb-swap data-op-auto><input type="hidden" name="show" value="<?= h($show) ?>"><label class="srch"><i class="ic i-search" aria-hidden="true"></i><input type="search" name="search" value="<?= h($q) ?>" aria-label="Find a parcel" placeholder="Parcel, name or locker" autocomplete="off" enterkeyhint="search"></label>
<?php if ($show !== 'wait'): ?><div class="op-two2" style="gap:8px;margin-top:10px"><label class="fld"><select name="dates" aria-label="Dates"><?php foreach ($dates as $k => $l): ?><option value="<?= $k ?>"<?= (string) $k === $pick['dates'] ? ' selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></label><label class="fld"><select name="status_courier" aria-label="Status"><option value="0">Any status</option><?php foreach ($pick['statuses'] as $s): ?><option value="<?= $s['id'] ?>"<?= $s['id'] === $pick['st'] ? ' selected' : '' ?>><?= h($s['l']) ?></option><?php endforeach; ?></select></label></div><?php endif; ?></form>
<nav class="chips" aria-label="Show"><?php foreach ($sets as $k => $l): ?><a<?= $k === $show ? ' class="on" aria-current="true"' : '' ?> href="<?= h(sl_url(['show' => $k, 'pay' => null])) ?>" data-tb-swap><?= $l ?><?= $k === $show ? '<em>' . sl_num($total) . '</em>' : '' ?></a><?php endforeach; ?></nav>
<?php if ($rows): ?><div class="rowx"><small style="flex:1;color:var(--muted);font-size:14px" data-op-n="<?= h($total > count($rows) ? 'Newest ' . count($rows) . ' of ' . sl_num($total) : count($rows) . ' parcel' . (count($rows) === 1 ? '' : 's')) ?>"></small><button type="button" class="lk" data-op-all>Choose all</button></div><?php endif; ?></div>
<div class="rows" data-tb-scroll="rows"><?php foreach ($rows as $r): ?><label class="lr op-ck"><input type="checkbox" data-op-i value="<?= h($r['key']) ?>" aria-label="Choose <?= h($r['id'] . ', ' . $r['cust']) ?>" data-t="<?= h($r['id']) ?>" data-s="<?= h($r['cust'] . ' · ' . $r['w']) ?>"><span class="tx"><b><?= h($r['cust']) ?></b><small><span class="mono"><?= h($r['id']) ?></span> · <?= h($r['w']) ?></small></span><span class="rt"><b><?= $r['sea'] ? 'Sea' : 'Air' ?></b><?= h($r['rt']) ?></span></label><?php endforeach; ?>
<?php if (!$rows): ?><div class="none"><i class="ic i-<?= $show === 'wait' && $q === '' ? 'check' : 'search' ?>" aria-hidden="true"></i><b><?= $show === 'wait' && $q === '' ? 'Every new parcel has a label' : 'No parcel matches' ?></b><?php if ($show === 'wait' && $q !== '' && isset($sets['all'])): ?><a class="tbtn" href="<?= h(sl_url(['show' => 'all', 'dates' => 'all', 'pay' => null])) ?>" data-tb-swap>Look in all</a><?php elseif ($show !== 'wait' && $pick['dates'] !== 'all'): ?><a class="tbtn" href="<?= h(sl_url(['dates' => 'all'])) ?>" data-tb-swap>Any date</a><?php endif; ?></div><?php endif; ?></div></section>
<section class="pn op-pv" aria-label="Preview"><div class="rowx" style="padding:16px"><button type="button" class="mx-ib tb-up" data-tb-list aria-label="Back to the list"><i class="ic i-left" aria-hidden="true"></i></button><div class="op-seg" role="radiogroup" aria-label="What to print" style="flex:1"><?php foreach (array_filter(['46' => $canL ? '4×6 in' : '', '12' => $canL ? '1×2 in' : '', 'rec' => $canR ? 'Receipt' : '']) as $k => $l): ?><label><input type="radio" name="op_kind" value="<?= $k ?>"<?= (string) $k === $kind ? ' checked' : '' ?>><?= $l ?></label><?php endforeach; ?></div></div>
<div class="op-paper"><iframe title="Label preview" data-op-frame hidden></iframe><div class="none" data-op-rec hidden><i class="ic i-receipt" aria-hidden="true"></i><b></b><span></span></div></div></section>
<div class="op-ct"><section class="pn op-prt" aria-label="Print and history"><div class="op-in" style="flex:none;gap:12px"><div class="rowx op-prn"><span class="op-ti g"><i class="ic i-print" aria-hidden="true"></i></span><span class="tx"><b><?= h($jobs['printer'] !== '' ? $jobs['printer'] : 'No printer named') ?></b><small><?= h(['mine' => 'Yours', 'team' => 'The team’s'][$jobs['from']] ?? 'Standard') ?></small></span><?= $studio ? '<a class="tbtn" href="' . h(sl_route('LabelStudio')) . '">Change</a>' : '' ?></div>
<?php if ($canL || $canR): ?><a class="tbtn pri wide" href="#" target="_blank" rel="noopener" data-op-go><i class="ic i-print" aria-hidden="true"></i><span>Print</span></a><?php endif; ?></div>
<div class="ph in" style="border-top:1px solid var(--line)"><h2>Last 30 days</h2><?php if ($canL): ?><a class="lk" href="print_label_ship.php?test=1&amp;size=46" target="_blank" rel="noopener">Test label</a><?php endif; ?></div>
<div class="op-grow" style="padding:0 8px 8px" data-tb-part="jobs"><?php foreach ($list as $i => $j): ?><button type="button" class="lr" data-sheet="re<?= $i ?>" aria-haspopup="dialog"><span class="op-ti <?= $j['n'] > 1 ? 'a' : 'g' ?>"><i class="ic i-<?= $j['n'] > 1 ? 'refresh' : 'check' ?>" aria-hidden="true"></i></span><span class="tx"><b class="mono"><?= h($j['p']['id']) ?></b><small><?= h($j['kind']) ?></small></span><span class="rt"><b><?= $j['n'] > 1 ? $j['n'] . ' times' : 'Printed' ?></b><?= h(sl_date($j['at'], date('Y-m-d') === substr((string) $j['at'], 0, 10) ? 'H:i' : 'M j')) ?></span></button><?php endforeach; ?>
<?php if (!$list): ?><div class="none"><i class="ic i-print" aria-hidden="true"></i><b>Nothing printed yet</b></div><?php endif; ?></div></section></div>
</div></main>
