<?php
/**
 * T-Studio, status pictures (status_pictures.php): the air and the sea picture of every status. Same form as the phone:
 * op=save with air[id] and sea[id], or op=reset, to ajax/sl/cargo_art_ajax.php.
 */
$caPart = 'status';
include __DIR__ . '/_studio.php';
?>
<form data-sl-form data-sl-reload action="ajax/sl/cargo_art_ajax.php" method="post" style="display:contents"><input type="hidden" name="op" value="save">
<?= sl_tabletTop('Studio', count($d['rows']) . ' statuses', '<button type="button" class="tbtn" data-sl-action="ajax/sl/cargo_art_ajax.php" data-p-op="reset" data-sl-yes="Back to standard" data-sl-confirm="Put every status back to its standard picture?" data-sl-reload><i class="ic i-refresh" aria-hidden="true"></i>Back to standard</button>' . ($d['rows'] ? '<button type="submit" class="tbtn pri"><i class="ic i-check" aria-hidden="true"></i>Save pictures</button>' : '')) ?>
<main class="tc"><div class="rowx" style="gap:14px;flex-wrap:wrap;justify-content:space-between"><?= $stTabs ?><div class="chips" role="tablist" aria-label="Air or sea"><?php foreach (['all' => 'Both', 'air' => 'Air', 'sea' => 'Sea'] as $k => $l): ?><button type="button" role="tab" aria-selected="<?= $k === 'all' ? 'true' : 'false' ?>" class="<?= $k === 'all' ? 'on' : '' ?>" data-sp-mode="<?= $k ?>"><?= $l ?></button><?php endforeach; ?></div></div>
<?php if (!$d['rows']) echo ca_none('image', 'No shipment status yet'); ?>
<div class="ca-sg"><?php foreach ($d['rows'] as $r): ?><section class="ca-sc"><b><?= h($r['name']) ?></b><div class="nd-sp2">
<?php foreach (['air' => false, 'sea' => true] as $m => $sea): $key = $r[$m]['key']; ?><div data-sp-cell="<?= $m ?>"><span class="nd-art <?= h($key) ?>" data-sp-art><img src="<?= h(cdp_asset('assets/swiftlane/cargo/' . $d['art'][$key][0])) ?>" alt="<?= h($d['art'][$key][1]) ?>" data-sp-img loading="lazy" style="width:100%;height:100%;object-fit:cover"></span><label class="fld"><span><?= $sea ? 'Sea' : 'Air' ?><em style="font-style:normal"><?= $r[$m]['custom'] ? 'Your choice' : '' ?></em></span><select name="<?= $m ?>[<?= (int) $r['id'] ?>]" data-sp-pick aria-label="<?= h(ucfirst($m) . ' picture for ' . $r['name']) ?>"><?php foreach (sl_cargoArtOf($sea) as $k => [$f, $alt, $short]): ?><option value="<?= h($k) ?>"<?= $key === $k ? ' selected' : '' ?> data-src="<?= h(cdp_asset('assets/swiftlane/cargo/' . $f)) ?>" data-alt="<?= h($alt) ?>"><?= h($short) ?></option><?php endforeach; ?></select></label></div><?php endforeach; ?>
</div></section><?php endforeach; ?></div></main></form>
<?php include CDP_ROOT . '/views/sl/phone/_sp_js.php'; ?>
