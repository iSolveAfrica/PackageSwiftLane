<?php
/**
 * M-ReceiptStudio: Receipt Studio. Same $d as the web ReceiptStudio (views/sl/data/labels.php sl_receiptStudioData).
 * The preview is the real receipt page (print_invoice_package.php …&embed=1) in a frame; Paid / Not paid are the
 * web page's ?as= links, the search its ?q=. Layout changes save to ajax/sl/receipt_options_ajax.php
 * (options=JSON, or reset=1) exactly as the web page does; drag ordering comes from partials/layout_sort.php.
 */
require_once CDP_ROOT . '/views/sl/data/dev_phone.php';
$slPhone['nav'] = 'staff';
$slPhone['tab'] = 'Menu';
$o = $d['o']; $cat = $d['cat']; $l = $d['l']; $canEdit = $d['canEdit'];
$dis = $canEdit ? '' : ' disabled';
$byBlock = [];
foreach ($cat['fields'] as $k => [$label, $blk]) $byBlock[$blk][$k] = preg_replace('/^.*? · /', '', $label);
$showing = count($o['order']) - count($o['hide']);
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-nd-dev.css')) ?>">
<?= sl_phoneTop('Receipt Studio', $l ? 'Previewing ' . $l['track'] : 'Sample receipt', ['back' => sl_route('SettingsHub')], sl_phSetMore()) ?>
<main class="mx-body ndp">
<p class="mx-note">Choose what the package receipt shows. Drag sections into order, switch off what you don’t need, preview live.</p>
<?php if (!$canEdit): ?><div class="mx-ban warn"><i class="ic ic-sm i-lock" aria-hidden="true"></i><span>You can preview receipts. Changing the layout needs the Settings (view_tools) permission.</span></div><?php endif; ?>
<?php if ($d['q'] !== '' && !$l): ?><div class="mx-ban warn"><i class="ic ic-sm i-info" aria-hidden="true"></i><span>No shipment matches “<?= h($d['q']) ?>”. Showing a sample receipt.</span></div><?php endif; ?>
<nav class="mx-seg" aria-label="Preview state"><?php foreach (['paid' => 'Paid receipt', 'due' => 'Not paid receipt'] as $v => $t): ?><a class="<?= $d['as'] === $v ? 'on' : '' ?>" href="<?= h(sl_url(['as' => $v])) ?>"<?= $d['as'] === $v ? ' aria-current="page"' : '' ?>><?= h($t) ?></a><?php endforeach; ?></nav>
<section class="mx-card nd-rcpt" aria-label="Receipt preview"><iframe id="rs-frame" class="nd-frame" src="<?= h($d['src']) ?>" title="Receipt preview"></iframe></section>
<form method="get" class="mx-srch" role="search"><input type="hidden" name="as" value="<?= h($d['as']) ?>"><label><i class="ic i-search" aria-hidden="true"></i><input type="search" name="q" value="<?= h($d['q']) ?>" aria-label="Preview with shipment: tracking number" placeholder="Preview with shipment: tracking number" autocapitalize="characters" enterkeyhint="search"></label></form>
<?php if ($d['recent']): ?><div class="mx-chips"><?php foreach ($d['recent'] as $r): ?><a class="<?= $l && $r['id'] === $l['id'] ? 'on' : '' ?>" href="<?= h(sl_url(['id' => $r['id'], 'q' => null])) ?>"><?= h($r['track']) ?></a><?php endforeach; ?></div><?php endif; ?>
<div class="mx-sec"><h2>Receipt sections</h2><span><b data-rs-count><?= $showing ?></b> of <?= count($o['order']) ?> showing</span></div>
<section class="mx-card mx-list" data-lo-list<?= $canEdit ? '' : ' data-lo-ro' ?> id="rs-list">
<?php foreach ($o['order'] as $k): [$t, $sub] = $cat['blocks'][$k]; $on = empty($o['hide'][$k]); ?>
<div class="nd-lo<?= $on ? '' : ' off' ?>" data-k="<?= h($k) ?>">
<button type="button" class="nd-grip" data-lo-grip aria-label="Move <?= h($t) ?>: drag, or tap for up and down" data-rs-mv<?= $dis ?>><i></i><i></i><i></i><i></i><i></i><i></i></button>
<span class="mx-rm"><b><?= h($t) ?></b><small><?= h($sub) ?></small><?php if (!empty($byBlock[$k])): ?><span class="nd-fl"><?php foreach ($byBlock[$k] as $fk => $fl): ?><label><input type="checkbox" data-rs-field="<?= h($fk) ?>"<?= !empty($o['fields'][$fk]) ? ' checked' : '' ?><?= $dis ?>><?= h($fl) ?></label><?php endforeach; ?></span><?php endif; ?></span>
<button type="button" class="mx-sw<?= $on ? ' on' : '' ?>" role="switch" aria-checked="<?= $on ? 'true' : 'false' ?>" aria-label="Show <?= h($t) ?>" data-rs-show<?= $dis ?>></button>
<span class="nd-mv" hidden><button type="button" data-lo-up aria-label="Move <?= h($t) ?> up"<?= $dis ?>><i class="ic ic-sm i-up" aria-hidden="true"></i>Move up</button><button type="button" data-lo-down aria-label="Move <?= h($t) ?> down"<?= $dis ?>><i class="ic ic-sm i-down" aria-hidden="true"></i>Move down</button></span>
</div>
<?php endforeach; ?>
</section>
<section class="mx-card mx-form">
<div class="mx-f"><small id="rs-logo-l">Logo colour</small><div class="mx-fseg" role="group" aria-labelledby="rs-logo-l"><?php foreach (['color' => 'Full colour', 'black' => 'Black (thermal)'] as $v => $t): ?><button type="button" data-rs-logo="<?= $v ?>" class="<?= $o['logo'] === $v ? 'on' : '' ?>" aria-pressed="<?= $o['logo'] === $v ? 'true' : 'false' ?>"<?= $dis ?>><?= h($t) ?></button><?php endforeach; ?></div></div>
<label class="mx-f"><small>Receipt title</small><input class="mx-in" id="rs-title" value="<?= h($o['title']) ?>" maxlength="40" placeholder="PACKAGE RECEIPT"<?= $dis ?>></label>
<label class="mx-f"><small>Closing note (footer)</small><textarea class="mx-in" id="rs-note" rows="2" maxlength="300" placeholder="Keep this receipt as proof of payment."<?= $dis ?>><?= h($o['note']) ?></textarea></label>
</section>
<p class="nd-saved" id="rs-status" role="status" aria-live="polite" hidden><i class="ic ic-sm i-check" aria-hidden="true"></i> <span></span></p>
<section class="mx-card mx-list"><a class="mx-row" href="<?= h(sl_route('LabelStudio')) ?>"><span class="mx-li"><i class="ic i-tag" aria-hidden="true"></i></span><span class="mx-rm"><b>Label Studio</b><small>Label sizes, barcodes and QR contents</small></span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></a></section>
<div class="mx-btns"><?php if ($l): ?><a class="mx-btn" href="<?= h('print_invoice_package.php?id=' . (int) $l['id'] . '&type=air&as=' . $d['as']) ?>" target="_blank" rel="noopener"><i class="ic ic-sm i-print" aria-hidden="true"></i>Open receipt</a><?php endif; ?><?php if ($canEdit): ?><button type="button" class="mx-btn sec" id="rs-reset" style="cursor:pointer;font-family:inherit">Reset to default</button><?php endif; ?></div>
</main>
<script>
// the preview is the real receipt (400px wide): shrink it to the card, full length, without that page's own menu bar
(function () {
  var f = document.getElementById('rs-frame'), box = f.parentNode, W = 400;
  function fit() {
    var d = f.contentDocument; if (!d || !d.body) return;
    d.documentElement.classList.remove('sl-dark'); // paper is white in dark mode too
    if (!d.getElementById('rs-fit')) { var s = d.createElement('style'); s.id = 'rs-fit'; s.textContent = '.sl-mobile-nav,.mx-tab,.sl-toast,nav[aria-label="Mobile"],nav[class*="mobile"]{display:none!important}html,body{margin:0!important;padding:0!important;background:#fff!important;min-height:0!important;overflow:hidden!important}'; d.head.appendChild(s); }
    var r = d.querySelector('.rx'), k = box.clientWidth / W, h = r ? Math.ceil(r.getBoundingClientRect().bottom + 8) : 600;
    f.style.cssText = 'width:' + W + 'px;height:' + h + 'px;transform-origin:0 0;transform:scale(' + k + ')'; box.style.height = Math.ceil(h * k) + 'px';
  }
  f.addEventListener('load', function () { fit(); setTimeout(fit, 400); }); addEventListener('resize', fit); fit();
})();
</script>
<?php include CDP_ROOT . '/views/sl/pages/partials/layout_sort.php'; ?>
<?php if ($canEdit): ?>
<script>
(function () {
  var list = document.getElementById('rs-list'), frame = document.getElementById('rs-frame'), status = document.getElementById('rs-status');
  var logo = <?= json_encode($o['logo']) ?>, timer = null;
  function say(t) { status.hidden = !t; status.querySelector('span').textContent = t; }
  function collect() {
    var hide = {}, fields = {};
    list.querySelectorAll('[data-k]').forEach(function (li) { if (li.querySelector('[data-rs-show]').getAttribute('aria-checked') !== 'true') hide[li.getAttribute('data-k')] = 1; });
    document.querySelectorAll('[data-rs-field]').forEach(function (c) { fields[c.getAttribute('data-rs-field')] = c.checked ? 1 : 0; });
    return { order: SLLayout.order(list), hide: hide, fields: fields, logo: logo, title: document.getElementById('rs-title').value, note: document.getElementById('rs-note').value };
  }
  function save(reset) {
    clearTimeout(timer);
    say('Saving…');
    SL.post('ajax/sl/receipt_options_ajax.php', reset ? { reset: 1 } : { options: JSON.stringify(collect()) }).then(function (j) {
      if (!j.success) { say(''); SL.toast(j.message || 'Not saved', true); return; }
      if (reset) { location.reload(); return; }
      say('Saved · preview updated');
      document.querySelector('[data-rs-count]').textContent = list.querySelectorAll('[data-rs-show][aria-checked="true"]').length;
      frame.src = frame.src.replace(/&_=\d+/, '') + '&_=' + Date.now();
    }).catch(function (e) { say(''); SL.toast(e.message || 'Network error', true); });
  }
  // tap (not drag) on the dots shows "Move up / Move down" for that section
  list.addEventListener('click', function (e) { var g = e.target.closest('[data-rs-mv]'); if (!g) return; var m = g.closest('.nd-lo').querySelector('.nd-mv'), show = m.hidden; list.querySelectorAll('.nd-mv').forEach(function (x) { x.hidden = true; }); m.hidden = !show; });
  function later() { clearTimeout(timer); timer = setTimeout(save, 500); }
  list.addEventListener('lo:change', function () { save(); });
  // the design switch is flipped by mx.js; it tells us through mx:switch
  list.addEventListener('mx:switch', function (e) {
    var sw = e.target.closest('[data-rs-show]'); if (!sw) return;
    sw.closest('.nd-lo').classList.toggle('off', !e.detail.on);
    save();
  });
  document.addEventListener('change', function (e) { if (e.target.matches('[data-rs-field]')) save(); });
  document.querySelectorAll('[data-rs-logo]').forEach(function (b) {
    b.addEventListener('click', function () {
      logo = b.getAttribute('data-rs-logo');
      document.querySelectorAll('[data-rs-logo]').forEach(function (x) { x.classList.toggle('on', x === b); x.setAttribute('aria-pressed', String(x === b)); });
      save();
    });
  });
  ['rs-title', 'rs-note'].forEach(function (id) { document.getElementById(id).addEventListener('input', later); });
  document.getElementById('rs-reset').addEventListener('click', function () { if (confirm('Put every receipt section back to the default order and show them all?')) save(true); });
})();
</script>
<?php endif; ?>
