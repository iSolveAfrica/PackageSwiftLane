<?php
/**
 * T-Studio, label (label_studio.php): what stands on the label, the label itself, and printing. $d = sl_labelStudioData(). The preview is the real
 * print page (print_label_ship.php). Order, switches and settings post to ajax/sl/label_options_ajax.php for people with view_tools.
 */
$caPart = 'label';
include __DIR__ . '/_studio.php';
$l = $d['l']; $o = $d['o']; $s = $d['s']; $edit = $d['canEdit'];
$small = $d['view'] === '12';
$size = $small ? '12' : '46';
$copies = max(1, min(10, (int) ($_GET['copies'] ?? $o['copies'] ?? 1)));
$aj = 'ajax/sl/label_options_ajax.php';
$src = 'print_label_ship.php?' . ($l ? 'id=' . (int) $l['id'] : 'test=1') . '&size=' . $size . '&embed=1';
$sw = fn(string $g, string $k, bool $on, string $t) => '<button type="button" class="sw' . ($on ? ' on' : '') . '" role="switch" aria-checked="' . ($on ? 'true' : 'false') . '" aria-label="' . h($t) . '" ' . ($edit ? 'data-ca-save="' . $aj . '" data-st-show data-p-group="' . $g . '" data-p-key="' . $k . '"' : 'disabled') . '></button>';
$pick = function (string $g, string $k, array $list, $now, string $t) use ($edit, $aj) {
    $x = '';
    foreach ($list as $v => $w) $x .= '<button type="button" class="' . ((string) $now === (string) $v ? 'on' : '') . '" aria-pressed="' . ((string) $now === (string) $v ? 'true' : 'false') . '" ' . ($edit ? 'data-ca-post="' . $aj . '" data-p-group="' . $g . '" data-p-key="' . $k . '" data-p-value="' . h((string) $v) . '"' : 'disabled') . '>' . h($w) . '</button>';
    return '<div class="g"><span>' . h($t) . '</span><div class="seg2" role="group" aria-label="' . h($t) . '">' . $x . '</div></div>';
};
$extra = ['phone' => ['Phone number', 'Only the last four digits'], 'qr' => ['QR code', ''], 'value' => ['Declared value', 'With the contents'], 'fragile' => ['Fragile', ''], 'customs' => ['Customs box', 'CN22'], 'code' => ['Pickup code note', ''], 'postage' => ['Postage paid', 'With the total'], 'care' => ['This side up', ''], 'ret' => ['Return label', 'Prints one more label']];
$name = ['trk' => 'Tracking barcode', 'facts' => 'Weight, pieces, date'];
$say = ['top' => 'Air or sea, and the service', 'trk' => 'With the QR code', 'facts' => 'And if it is paid', 'to' => 'Customer, locker, address', 'route' => 'From and to', 'bc' => 'The number of the courier'];
$back = sl_phoneMayOpen(sl_route('PackageIntake')) ? [['icon' => 'scan', 'label' => 'Scan a parcel', 'href' => sl_route('PackageIntake')]] : [];
$rows = array_merge($back, [['icon' => 'print', 'label' => 'Print jobs', 'href' => 'print_jobs.php']], $user->cdp_hasPermission('warehouse_view') ? [['icon' => 'tag', 'label' => 'Print many', 'href' => 'warehouse_print.php']] : [],
    $user->cdp_hasPermission(['view_documents', 'view_general_reports']) ? [['icon' => 'file', 'label' => 'Printed labels', 'sub' => 'Every label and who printed it', 'href' => sl_route('Documents', ['filter' => 'labels'])], ['icon' => 'file', 'label' => 'Documents', 'href' => sl_route('Documents')]] : [],
    [['icon' => 'sliders', 'label' => 'Paper and printer', 'sub' => 'Opens the full page', 'href' => sl_url(['view' => 'web']) . '#printer']]);
sl_phoneSheet('more', 'More', implode('', array_map('sl_phoneSheetRow', $rows)));
?>
<?= sl_tabletTop('Studio', $l ? $l['track'] . ', ' . ucwords(strtolower($l['name'])) : '', sl_tabletIcon('more', 'More', '', 'data-sheet="more" aria-haspopup="dialog"') . ($l ? '<a class="tbtn red" target="_blank" rel="noopener" href="' . h('print_label_ship.php?id=' . (int) $l['id'] . '&size=' . $size . '&copies=' . $copies) . '"><i class="ic i-print" aria-hidden="true"></i>Print' . ($copies > 1 ? ' ' . $copies : '') . '</a>' : '')) ?>
<main class="tc fit"><?= $stTabs ?><div class="ca-sq">
<section class="pn clip" aria-label="On the label"><div class="ph in"><h2>On the label</h2><?php if ($edit && !$small): ?><button type="button" class="mx-ib push" data-st-reset aria-label="Back to standard"><i class="ic i-refresh" aria-hidden="true"></i></button><?php endif; ?></div>
<div class="ca-lo"><?php if ($small): ?>
<?php foreach (['tag' => ['Air or sea', ''], 'barcode' => ['Barcode', ''], 'code' => ['Tracking number', 'Under the barcode']] as $k => [$t, $b]): ?><div class="nd-lo"><span class="tx"><b><?= $t ?></b><?php if ($b): ?><small><?= $b ?></small><?php endif; ?></span><?= $sw('small', $k, !empty($s[$k]), $t) ?></div><?php endforeach; ?>
<?php else: ?><div data-lo-list<?= $edit ? '' : ' data-lo-ro' ?> data-st-list="<?= $aj ?>"><?php foreach ($d['lay']['order'] as $k): [$t, $b] = $d['blocks'][$k]; $on = $k === 'from' ? !empty($o['sender']) : ($k === 'cont' ? !empty($o['contents']) : empty($d['lay']['hide'][$k])); echo $stRow($k, $name[$k] ?? $t, $say[$k] ?? $b, $on, '', 'data-st-block', $edit); endforeach; ?></div>
<h3>Also show</h3><?php foreach ($extra as $k => [$t, $b]): ?><div class="nd-lo"><span class="tx"><b><?= $t ?></b><?php if ($b): ?><small><?= $b ?></small><?php endif; ?></span><?= $sw('big', $k, !empty($o[$k]), $t) ?></div><?php endforeach; endif; ?></div></section>
<section class="ca-pv" aria-label="The label" data-st-fit><div class="ca-lb<?= $small ? ' sm' : '' ?>"><iframe src="<?= h($src) ?>" title="The label as it prints" data-st-frame></iframe></div><small><?= $l ? ($small ? '1 × 2 in' : '4 × 6 in') : 'A test label' ?></small></section>
<section class="pn clip" aria-label="Print"><div class="ca-sb"><div class="g"><span>Size</span><nav class="seg2" aria-label="Size"><?php foreach (['46' => '4 × 6 in', '12' => '1 × 2 in'] as $v => $t): ?><a href="<?= h(sl_url(['view' => $v, 'id' => $l ? (int) $l['id'] : null, 'q' => null])) ?>"<?= $size === (string) $v ? ' class="on" aria-current="page"' : '' ?>><?= $t ?></a><?php endforeach; ?></nav></div>
<?= $stWith($d, ['view' => $size]) ?>
<div class="g"><div class="rowx"><span>Copies</span><span class="rowx" style="gap:8px"><a class="mx-ib" href="<?= h(sl_url(['copies' => max(1, $copies - 1)])) ?>" aria-label="Fewer copies"><i class="ic i-minus" aria-hidden="true"></i></a><b><?= $copies ?></b><a class="mx-ib" href="<?= h(sl_url(['copies' => min(10, $copies + 1)])) ?>" aria-label="More copies"><i class="ic i-plus" aria-hidden="true"></i></a></span></div></div>
<label class="fld">Printer<input value="<?= h($o['printer']) ?>" maxlength="80" <?= $edit ? 'data-st-text="' . $aj . '" data-p-group="big" data-p-key="printer"' : 'readonly' ?>></label>
<?php if ($small): ?><?= $pick('small', 'use', ['locker' => 'Locker', 'track' => 'Tracking', 'carrier' => 'Courier'], $s['use'], 'Large words') ?><?= $pick('small', 'size', ['14' => 'Small', '17' => 'Normal', '20' => 'Large'], $s['size'], 'Size of the words') ?>
<?php else: ?><?= $pick('big', 'qrData', ['details' => 'All details', 'link' => 'Tracking link'], $o['qrData'] ?? 'details', 'QR code opens') ?><?php endif; ?>
<?= $pick('big', 'size', ['46' => '4 × 6', '44' => '4 × 4', '12' => '1 × 2'], $o['size'], 'Usual size') ?>
<a class="tbtn wide" style="margin-top:auto" target="_blank" rel="noopener" href="print_label_ship.php?test=1&amp;size=<?= $size ?>"><i class="ic i-print" aria-hidden="true"></i>Print a test</a></div></section>
</div></main>
<?php if (!$small) include CDP_ROOT . '/views/sl/pages/partials/layout_sort.php'; ?>
