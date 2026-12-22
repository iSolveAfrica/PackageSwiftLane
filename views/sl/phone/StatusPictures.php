<?php
/**
 * M-StatusPics: Settings › Status pictures. Same $d as the web StatusPictures (status_pictures.php, helpers/cargo_art.php):
 * every status with its air and sea picture. Same form as the web page: op=save with air[id] / sea[id] to
 * ajax/sl/cargo_art_ajax.php; "Reset to defaults" is op=reset. The All / Air / Sea segments filter in the browser.
 */
require_once CDP_ROOT . '/views/sl/data/dev_phone.php';
$slPhone['nav'] = 'staff';
$slPhone['tab'] = 'Menu';
$artIcon = ['plane' => 'plane', 'packing' => 'box', 'loading' => 'layers', 'ship' => 'ship', 'yard' => 'warehouse', 'opened' => 'archive'];
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-nd-dev.css')) ?>">
<?= sl_phoneTop('Status pictures', '', ['back' => sl_route('SettingsHub')], sl_phSetMore()) ?>
<form data-sl-form data-sl-reload action="ajax/sl/cargo_art_ajax.php" method="post" style="display:contents"><input type="hidden" name="op" value="save">
<main class="mx-body ndp">
<p class="mx-note">The picture a load plan shows for each shipment status. When a consolidation’s status changes, its picture changes with it.</p>
<div class="mx-seg" role="tablist" aria-label="Mode">
<?php foreach (['all' => 'All statuses ' . count($d['rows']), 'air' => 'Air', 'sea' => 'Sea'] as $k => $l): ?><button type="button" role="tab" aria-selected="<?= $k === 'all' ? 'true' : 'false' ?>" class="<?= $k === 'all' ? 'on' : '' ?>" data-sp-mode="<?= $k ?>"><?= h($l) ?></button><?php endforeach; ?>
</div>
<section class="mx-card mx-list">
<?php foreach ($d['rows'] as $r): ?>
<div class="nd-sp"><span class="mx-rm"><b><?= h($r['name']) ?></b><?php if ($r['detail'] !== ''): ?><small><?= h($r['detail']) ?></small><?php endif; ?></span><div class="nd-sp2">
<?php foreach (['air' => false, 'sea' => true] as $m => $sea): $key = $r[$m]['key']; ?>
<span class="nd-spc" data-sp-cell="<?= $m ?>"><span class="nd-art <?= h($key) ?>" data-sp-art><img src="<?= h(cdp_asset('assets/swiftlane/cargo/' . $d['art'][$key][0])) ?>" alt="<?= h($d['art'][$key][1]) ?>" data-sp-img style="width:100%;height:100%;object-fit:cover;border-radius:10px"></span><label class="nd-spt"><small><?= $sea ? 'Sea' : 'Air' ?></small><select class="mx-in" name="<?= $m ?>[<?= (int) $r['id'] ?>]" data-sp-pick aria-label="<?= h(ucfirst($m) . ' picture for ' . $r['name']) ?>"><?php foreach (sl_cargoArtOf($sea) as $k => [$f, $alt, $short]): ?><option value="<?= h($k) ?>"<?= $key === $k ? ' selected' : '' ?> data-src="<?= h(cdp_asset('assets/swiftlane/cargo/' . $f)) ?>" data-alt="<?= h($alt) ?>"><?= h($short) ?></option><?php endforeach; ?></select><em><?= $r[$m]['custom'] ? 'Your choice' : 'Default' ?></em></label></span>
<?php endforeach; ?>
</div></div>
<?php endforeach; ?>
<?php if (!$d['rows']): ?><?= sl_mxEmpty('image', 'No shipment status yet', 'Statuses are set up under Settings › Shipment statuses.') ?><?php endif; ?>
</section>
<p class="mx-note">New statuses get a picture from the words in their name (for example “Accepted by airline” shows the loading picture) until you choose one here.</p>
<div class="mx-btns"><button type="submit" class="mx-btn" style="border:0;cursor:pointer;font-family:inherit"><i class="ic ic-sm i-check" aria-hidden="true"></i>Save pictures</button><button type="button" class="mx-btn sec" data-sl-action="ajax/sl/cargo_art_ajax.php" data-p-op="reset" data-sl-confirm="Put every status back to its default picture?" data-sl-reload style="cursor:pointer;font-family:inherit">Reset to defaults</button></div>
</main>
</form>
<script>
(function () {
  document.addEventListener('change', function (e) {
    var s = e.target.closest('[data-sp-pick]'); if (!s) return;
    var cell = s.closest('[data-sp-cell]'), img = cell.querySelector('[data-sp-img]'), art = cell.querySelector('[data-sp-art]'), o = s.selectedOptions[0];
    img.src = o.getAttribute('data-src'); img.alt = o.getAttribute('data-alt') || '';
    art.className = 'nd-art ' + s.value;
  });
  document.querySelectorAll('[data-sp-mode]').forEach(function (b) {
    b.addEventListener('click', function () {
      var m = b.getAttribute('data-sp-mode');
      document.querySelectorAll('[data-sp-mode]').forEach(function (x) { var on = x === b; x.classList.toggle('on', on); x.setAttribute('aria-selected', String(on)); });
      document.querySelectorAll('[data-sp-cell]').forEach(function (c) { c.hidden = m !== 'all' && c.getAttribute('data-sp-cell') !== m; });
      document.querySelectorAll('.nd-sp2').forEach(function (g) { g.style.gridTemplateColumns = m === 'all' ? '' : '1fr'; });
    });
  });
})();
</script>
