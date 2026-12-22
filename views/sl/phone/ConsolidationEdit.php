<?php
/**
 * Edit an air or sea consolidation (consolidate_edit.php, consolidate_package_edit.php). Same $d (views/sl/data/ops_forms.php
 * sl_consolEditData), field names and page POST as views/sl/pages/ConsolidationEdit.php; dataJs/sl/ops_forms.js sends it and
 * dataJs/sl/phone/ship_form.js counts the packages. The handler rewrites the packages from what is posted, so every row stays in the
 * form, also the ones not on screen. No money here: consolidation billing is in Finance.
 */
require_once __DIR__ . '/_r2.php';
$slPhone['nav'] = 'staff'; $slPhone['tab'] = 'Queue';
array_push($slPhone['scripts'], 'dataJs/sl/ops_forms.js', 'dataJs/sl/phone/ship_form.js', 'dataJs/sl/phone/discard.js');
$s = $d['sum']; $v = $d['vals']; $n = count($d['items']); $unit = (string) ($core->weight_p ?? 'lb'); $dim = (string) ($core->units ?? 'in');
$add = $d['detail'] . (strpos($d['detail'], '?') === false ? '?' : '&') . 'add=1#packages';
$dec = 'inputmode="decimal" autocomplete="off"';
sl_phoneSheet('ce-out', 'Take it out?', '<div class="v2-shb"><p class="mx-note"><b data-ce-outname></b> leaves this consolidation when you save. It stays in the system and can be added again.</p><div class="mx-btns"><button type="button" class="mx-btn bad" data-ce-outgo>Take it out</button><button type="button" class="mx-btn sec" data-sheet-close>Keep it</button></div></div>');
?>
<?= r2_top('Edit consolidation', $s['track'], $d['back'], [['icon' => 'plus', 'label' => 'Add packages', 'href' => $add], ['icon' => 'layers', 'label' => 'Open ' . $s['track'], 'sub' => 'Without saving', 'href' => $d['back']]]) ?>
<form data-ops-form id="ce-form" class="r2-form" action="<?= h($d['action']) ?>" method="post" enctype="multipart/form-data" data-ok="<?= h($d['back']) ?>" data-meter="<?= h((string) $d['meter']) ?>" data-unit="<?= h($unit) ?>" data-max="<?= (int) ini_get('max_input_vars') ?>">
<main class="mx-body">
<input type="hidden" name="total_item" value="<?= $n ?>" data-ce-total>
<input type="text" class="sl-sr" name="r2_inside" value="" data-ce-inside tabindex="-1" aria-hidden="true" aria-label="packages inside" readonly><?php /* lets the leave question count a package taken out; never posted */ ?>
<input type="hidden" name="sender_address_id" value="<?= (int) $v['sender_address_id'] ?>"><input type="hidden" name="recipient_address_id" value="<?= (int) $v['recipient_address_id'] ?>">
<?php if ($d['dg']): ?><div class="mx-ban bad"><i class="ic ic-sm i-alert" aria-hidden="true"></i><span>This consolidation holds dangerous goods only.</span></div><?php endif; ?>
<?= r2_sum($s, 7) ?>
<?= sl_mxSec('Consolidation') ?>
<section class="mx-card mx-form">
<?= r2_sel('Status', 'status_courier', r2_opts($d['statuses'], 'mod_style', $v['status_courier'])) ?>
<?= r2_sel('Rider', 'driver_id', '<option value="0">Not assigned</option>' . r2_opts($d['drivers'], 'label', $v['driver_id'])) ?>
<?= r2_in('Expected arrival', 'estimated_eta', substr($v['estimated_eta'], 0, 10), 'type="date"') ?>
<?php if ($d['hasAwb']): ?><?= r2_in($d['sea'] ? 'Bill of lading' : 'Air waybill (AWB)', 'awb_no', $v['awb_no'], 'autocomplete="off" autocapitalize="characters" spellcheck="false"', '', 'mono') ?><?php endif; ?>
<?= r2_in($d['sea'] ? 'Seals' : 'Seals or ULD', 'seals', $v['seals'], 'autocomplete="off" autocapitalize="characters" spellcheck="false"', '', 'mono') ?>
</section>

<?= sl_mxSec('Packages inside', 'Add packages', $add) ?>
<?php if ($n): ?>
<?php if ($n > 8): ?><label class="mx-f"><small>Find a package</small><input class="mx-in" type="search" data-ce-q placeholder="Number or owner" autocomplete="off"></label><?php endif; ?>
<section class="mx-card mx-list" data-ce-rows>
<?php foreach ($d['items'] as $i => $it): $id = $it['prefix'] . $it['no']; ?><details class="r2-pk" data-ce-row<?= $i >= 25 ? ' hidden' : '' ?>><summary><span class="mx-li"><i class="ic i-box" aria-hidden="true"></i></span><span class="mx-rm"><b class="mono"><?= h($id) ?></b><small><?= h($it['owner']) ?></small><span class="sl-pill <?= h($it['pc']) ?>"><?= h(sl_eSt((string) $it['st'])) ?></span></span><span class="mx-rr"><b data-ce-w><?= h($it['weight'] . ' ' . $unit) ?></b></span><i class="ic ic-sm i-down" aria-hidden="true"></i></summary>
<div class="r2-pkb"><input type="hidden" name="order_id[]" value="<?= (int) $it['order_id'] ?>"><input type="hidden" name="prefix[]" value="<?= h($it['prefix']) ?>"><input type="hidden" name="order_no_item[]" value="<?= h($it['no']) ?>">
<div class="mx-two"><?= r2_in('Weight (' . $unit . ')', 'weight[]', (string) $it['weight'], $dec, '', 'mono') ?><?= r2_in('Weight by size', 'weight_vol[]', (string) $it['weight_vol'], $dec, '', 'mono') ?></div>
<div class="r2-3"><?= r2_in('Length (' . $dim . ')', 'length[]', (string) $it['length'], $dec . ' data-ce-dim', '', 'mono') ?><?= r2_in('Width (' . $dim . ')', 'width[]', (string) $it['width'], $dec . ' data-ce-dim', '', 'mono') ?><?= r2_in('Height (' . $dim . ')', 'height[]', (string) $it['height'], $dec . ' data-ce-dim', '', 'mono') ?></div>
<button type="button" class="mx-btn bad" data-sheet="ce-out" data-value="" aria-haspopup="dialog" data-name="<?= h($id) ?>">Take it out</button></div></details>
<?php endforeach; ?>
</section>
<p class="mx-note" data-ce-none hidden></p>
<?php if ($n > 25): ?><button type="button" class="mx-btn sec" data-ce-more>Show all <?= $n ?> packages</button><?php endif; ?>
<?php else: ?>
<?= sl_phoneState('box', 'No packages inside yet', 'Packages you add to this consolidation show here.', [['Add packages', $add, 1]]) ?>
<?php endif; ?>

<?= sl_mxSec('Documents') ?>
<?= r2_files($d['files'], (string) $d['fileDel']) ?>
<section class="mx-card mx-list"><?= r2_file('ce-f', 'upload', 'Add documents', 'Manifests, waybills, photos', 'filesMultiple[]', 'multiple') ?></section>
</main>
<?php if ($n): ?><div class="mx-foot"><div class="b2-ft"><span><small data-r2="count"><?= $n ?> packages</small><b data-r2="w">–</b></span><button type="submit" class="b2-cta go">Save changes</button></div></div>
<?php else: ?><div class="mx-foot"><div class="b2-ft"><span><small>Consolidation</small><b><?= h($s['track']) ?></b></span><button type="submit" class="b2-cta go">Save changes</button></div></div><?php endif; ?>
</form>
