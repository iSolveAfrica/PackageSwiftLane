<?php
/**
 * T-Studio, receipt (receipt_studio.php): the parts of the receipt in order, the receipt itself, and its words. $d = sl_receiptStudioData().
 * Saving and the fitted preview are views/sl/phone/_rs_js.php (ajax/sl/receipt_options_ajax.php), the same as on the phone.
 */
$caPart = 'receipt';
include __DIR__ . '/_studio.php';
$o = $d['o']; $cat = $d['cat']; $l = $d['l']; $canEdit = $d['canEdit'];
$dis = $canEdit ? '' : ' disabled';
$byBlock = [];
foreach ($cat['fields'] as $k => [$label, $blk]) $byBlock[$blk][$k] = preg_replace('/^.*? · /', '', $label);
$showing = count($o['order']) - count($o['hide']);
?>
<?= sl_tabletTop('Studio', $l ? $l['track'] : 'A sample receipt', $l ? '<a class="tbtn red" target="_blank" rel="noopener" href="' . h('print_invoice_package.php?id=' . (int) $l['id'] . '&type=air&as=' . $d['as']) . '"><i class="ic i-print" aria-hidden="true"></i>Open receipt</a>' : '') ?>
<main class="tc fit"><?= $stTabs ?><div class="ca-sq">
<section class="pn clip" aria-label="On the receipt"><div class="ph in"><h2>On the receipt</h2><span class="push" style="font-size:13px;color:var(--muted)"><b data-rs-count><?= $showing ?></b> of <?= count($o['order']) ?></span><?php if ($canEdit): ?><button type="button" class="mx-ib" id="rs-reset" aria-label="Back to standard"><i class="ic i-refresh" aria-hidden="true"></i></button><?php endif; ?></div>
<div class="ca-lo" data-lo-list<?= $canEdit ? '' : ' data-lo-ro' ?> id="rs-list"><?php foreach ($o['order'] as $k) {
    [$t, $sub] = $cat['blocks'][$k];
    $f = '';
    foreach ($byBlock[$k] ?? [] as $fk => $fl) $f .= '<label><input type="checkbox" data-rs-field="' . h($fk) . '"' . (!empty($o['fields'][$fk]) ? ' checked' : '') . $dis . '>' . h(ucfirst(str_replace('tracking #', 'tracking number', $fl))) . '</label>';
    echo $stRow($k, $t, $sub, empty($o['hide'][$k]), $f !== '' ? '<span class="nd-fl">' . $f . '</span>' : '', 'data-rs-show', $canEdit);
} ?></div></section>
<section class="ca-pv" aria-label="The receipt"><div class="ca-rc"><iframe id="rs-frame" src="<?= h($d['src']) ?>" title="The receipt as it prints"></iframe></div></section>
<section class="pn clip" aria-label="Settings of the receipt"><div class="ca-sb"><div class="g"><span>Show as</span><nav class="seg2" aria-label="Show as"><?php foreach (['paid' => 'Paid', 'due' => 'Not paid'] as $v => $t): ?><a href="<?= h(sl_url(['as' => $v])) ?>"<?= $d['as'] === $v ? ' class="on" aria-current="page"' : '' ?>><?= $t ?></a><?php endforeach; ?></nav></div>
<?= $stWith($d, ['as' => $d['as']]) ?>
<div class="g"><span id="rs-logo-l">Logo</span><div class="seg2" role="group" aria-labelledby="rs-logo-l"><?php foreach (['color' => 'Colour', 'black' => 'Black'] as $v => $t): ?><button type="button" data-rs-logo="<?= $v ?>" class="<?= $o['logo'] === $v ? 'on' : '' ?>" aria-pressed="<?= $o['logo'] === $v ? 'true' : 'false' ?>"<?= $dis ?>><?= $t ?></button><?php endforeach; ?></div></div>
<label class="fld">Title<input id="rs-title" value="<?= h($o['title']) ?>" maxlength="40" placeholder="PACKAGE RECEIPT"<?= $dis ?>></label>
<label class="fld">Note at the bottom<textarea id="rs-note" rows="3" maxlength="300" placeholder="Keep this receipt as proof of payment."<?= $dis ?>><?= h($o['note']) ?></textarea></label>
<p id="rs-status" role="status" aria-live="polite" hidden style="margin:0;font-size:14px;color:var(--muted)"><span></span></p></div></section>
</div></main>
<?php include CDP_ROOT . '/views/sl/phone/_rs_js.php'; ?>
