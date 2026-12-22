<?php
/**
 * M-CPreAlert: a customer pre-alerts a parcel (prealert_add.php phone branch). Posts the web pop-up's fields
 * (views/sl/pages/PreAlerts.php #pa-new) to the same endpoint, ajax/sl/prealert_ajax.php op=create, via data-sl-form.
 * Two steps in one form: the details, then a review (M-CPaReview) that also looks for a pre-alert of the customer's
 * own with the same carrier number (ajax/sl/shipment_prealert_ajax.php). The server refuses a second one, so no "add anyway".
 */
$slPhone['nav'] = 'none';
$a = ((array) ($d['addresses'] ?? []))[0] ?? null;
$openN = (int) ($d['openN'] ?? 0);
$overN = (int) ($d['overdueN'] ?? 0);
$copy = $a ? trim(implode("\n", array_filter([$a['recipient'] ?? '', $a['address1'] ?? '', $a['address2'] ?? '', trim(($a['city'] ?? '') . ' ' . ($a['zip'] ?? '')), $a['note'] ?? '']))) : '';
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-ph-cust.css')) ?>">
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-j.css')) ?>">
<?php require_once __DIR__ . '/_ca_more.php'; ?>
<?= sl_caCss() ?>
<?= sl_phoneTop('New pre-alert', '', ['back' => sl_route('PreAlerts')], sl_caMore([['icon' => 'inbox', 'label' => 'My pre-alerts', 'href' => sl_route('PreAlerts')]], 'New pre-alert')) ?>
<form id="pa-form" data-sl-form action="ajax/sl/prealert_ajax.php" method="post" enctype="multipart/form-data">
<input type="hidden" name="op" value="create">
<main class="mx-body">
<div data-pa-steps><div data-pa-s="1"><?= sl_phoneSteps(['Details', 'Review'], 0) ?></div><div data-pa-s="2" hidden><?= sl_phoneSteps(['Details', 'Review'], 1) ?></div></div>
<div class="pc-step" data-pa-step="1">
<h2 class="b2-hl">Tell us what<span>is coming.</span></h2>
<div class="mx-ban info"><i class="ic ic-sm i-info" aria-hidden="true"></i><span>Pre-alert a parcel and we match it the moment the carrier delivers it, so it ships faster and avoids customs holds.</span></div>
<?php if ($a): ?>
<button type="button" class="mx-card mx-row pc-btnrow" data-sl-copy="<?= h($copy) ?>" aria-label="Copy the warehouse address"><span class="mx-li"><i class="ic i-pin" aria-hidden="true"></i></span><span class="mx-rm"><b>Ship it to <?= h(trim(($a['city'] ?? '') ?: ($a['label'] ?? 'our warehouse'))) ?></b><small><?= h(trim(rtrim((string) ($a['address1'] ?? ''), ' ·,') . ', ' . ($a['city'] ?? '') . ' ' . ($a['zip'] ?? ''), ', ')) ?> · <?= h($a['address2'] ?? '') ?></small></span><i class="ic ic-sm mx-ch i-copy" aria-hidden="true"></i></button>
<?php endif; ?>
<div class="mx-sec"><h2>Parcel</h2></div>
<section class="mx-card mx-form">
<label class="mx-f"><small>Carrier tracking number</small><input class="mx-in mx-inp mono" name="tracking" required autocomplete="off" autocapitalize="characters" spellcheck="false" placeholder="1Z999AA1…" data-pa-trk><small class="mx-fh">From the shop’s shipping e-mail</small></label>
<?php $paCars = (array) ($d['couriers'] ?? []); ?>
<div class="mx-f"><small>Carrier bringing it</small><?= cdp_carrierPicker('courier', $paCars, $paCars[0]->id ?? 0, ['size' => 'sm', 'label' => 'Carrier bringing it', 'required' => true, 'attrs' => 'data-pa-car']) ?><small class="mx-fh">The one named in the shop’s shipping e-mail</small></div>
<label class="mx-f"><small>Shop</small><input class="mx-in mx-inp" name="provider" maxlength="120" autocomplete="off" placeholder="e.g. Amazon (optional)"></label>
<label class="mx-f"><small>What is in it?</small><input class="mx-in mx-inp" name="description" required autocomplete="off" placeholder="e.g. 2 pairs of shoes"></label>
<div class="mx-two"><label class="mx-f"><small>Purchase price</small><input class="mx-in mx-inp" name="price" type="number" step="0.01" min="0.01" inputmode="decimal" required placeholder="0.00"></label><label class="mx-f"><small>Expected at warehouse</small><input class="mx-in mx-inp" name="date" type="date" required value="<?= h($d['eta'] ?? '') ?>" data-pa-eta><small class="mx-fh">Today + 5 days</small></label></div>
</section>
<div class="mx-sec"><h2>Invoice</h2></div>
<label class="b2-up pc-btnrow"><span class="mx-li"><i class="ic i-upload" aria-hidden="true"></i></span><span class="mx-rm"><b data-pa-file>Attach invoice</b><small>PDF or photo · needed for customs</small></span><span class="b2-st am">Required</span><input type="file" name="file_invoice" accept=".pdf,image/*" class="pc-vh" data-pa-fileinput></label>
<div class="mx-ban info"><i class="ic ic-sm i-info" aria-hidden="true"></i><span>When a parcel is registered with the same carrier tracking number, this pre-alert is linked automatically.</span></div>
<section class="mx-card mx-list"><a class="mx-row" href="<?= h(sl_route('PreAlerts')) ?>"><span class="mx-li"><i class="ic i-inbox" aria-hidden="true"></i></span><span class="mx-rm"><b>See all pre-alerts</b><small><?= $openN ?> open<?= $overN ? ' · ' . $overN . ' overdue' : '' ?></small></span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></a></section>
</div>
<div class="pc-step" data-pa-step="2" hidden>
<section class="mx-card v2-next" data-pa-dup hidden><div class="v2-nh"><span class="mx-li"><i class="ic i-copy" aria-hidden="true"></i></span><span class="mx-rm"><b data-pa-dup-t>You already told us about this one</b><small data-pa-dup-s></small></span></div><div class="mx-two"><a class="mx-btn" data-pa-dup-a href="<?= h(sl_route('PreAlerts')) ?>">Open it</a><button type="button" class="mx-btn sec" data-pa-back>Change the number</button></div></section>
<div class="mx-sec"><h2>Pre-alert</h2></div>
<section class="mx-card mx-kv">
<?php foreach ([['hash', 'Carrier number', 'tracking'], ['truck', 'Carrier', 'courier'], ['tag', 'Shop', 'provider'], ['box', 'What is inside', 'description'], ['dollar', 'Purchase price', 'price'], ['calendar', 'Expected', 'date']] as [$ic, $lab, $k]): ?><div data-pa-row="<?= $k ?>"><span><i class="ic ic-sm i-<?= $ic ?>" aria-hidden="true"></i><?= $lab ?></span><b data-pa-rv="<?= $k ?>"<?= $k === 'tracking' ? ' class="mono"' : '' ?>>—</b></div>
<?php endforeach; ?>
<div><span><i class="ic ic-sm i-user" aria-hidden="true"></i>For</span><b>You<?= ($d['locker'] ?? '') !== '' ? ' · locker ' . h($d['locker']) : '' ?></b></div>
</section>
<div class="mx-sec"><h2>Invoice</h2></div>
<section class="mx-card mx-list"><div class="mx-row"><span class="mx-li"><i class="ic i-file" aria-hidden="true"></i></span><span class="mx-rm"><b data-pa-inv></b><small data-pa-invs></small></span></div></section>
<p class="mx-note">Customs uses the invoice, so check that it is for this parcel.</p>
<div class="mx-btns"><button type="button" class="mx-btn sec" data-pa-back><i class="ic ic-sm i-edit" aria-hidden="true"></i>Edit details</button></div>
</div>
<?php include __DIR__ . '/_discard.php'; ?>
</main>
<div class="mx-foot"><div class="b2-ft"><span><small data-pa-sum>Expected <?= h(sl_date($d['eta'] ?? date('Y-m-d'))) ?></small><b>1 parcel</b></span><button type="button" class="b2-cta go" data-pa-next>Review<i class="ic ic-sm i-right" aria-hidden="true"></i></button><button type="submit" class="b2-cta go" data-pa-send hidden><i class="ic ic-sm i-send" aria-hidden="true"></i>Send pre-alert</button></div></div>
</form>
<script>
(function () {
  var f = document.getElementById('pa-form'); if (!f) return;
  var fi = f.querySelector('[data-pa-fileinput]'), fl = f.querySelector('[data-pa-file]'), car = f.querySelector('[data-pa-car]'), eta = f.querySelector('[data-pa-eta]'), sum = f.querySelector('[data-pa-sum]');
  fi.addEventListener('change', function () { fl.textContent = fi.files.length ? fi.files[0].name : 'Attach invoice'; });
  function paint() { var c = car.selectedOptions[0] ? car.selectedOptions[0].textContent : ''; var d = eta.value ? new Date(eta.value + 'T12:00:00') : null; sum.textContent = (c ? c + ' · ' : '') + (d && !isNaN(d) ? 'expected ' + d.toLocaleDateString(undefined, { weekday: 'short', day: 'numeric', month: 'short' }) : ''); }
  car.addEventListener('change', paint); eta.addEventListener('change', paint); paint();
  // ---- review step ----
  var q = function (s) { return f.querySelector(s); }, next = q('[data-pa-next]'), send = q('[data-pa-send]'), dup = q('[data-pa-dup]'), at = 1, look = 0;
  function show(n) {
    at = n;
    f.querySelectorAll('[data-pa-step],[data-pa-s]').forEach(function (x) { x.hidden = (x.getAttribute('data-pa-step') || x.getAttribute('data-pa-s')) !== String(n); });
    next.hidden = n === 2; send.hidden = n !== 2; q('.mx-body').scrollTop = 0;
  }
  function day(v) { var d = v ? new Date(v + 'T12:00:00') : null; return d && !isNaN(d) ? d.toLocaleDateString(undefined, { weekday: 'short', day: 'numeric', month: 'short' }) : ''; }
  function twin(trk) {
    var me = ++look; dup.hidden = true; send.disabled = false;
    fetch('ajax/sl/shipment_prealert_ajax.php?tracking=' + encodeURIComponent(trk), { credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } }).then(function (r) { return r.json(); }).then(function (j) {
      var p = j && (j.prealert || j.received); if (!p || me !== look || at !== 2) return;
      q('[data-pa-dup-s]').textContent = 'Same carrier number on pre-alert ' + p.id + (p.sent ? ', added ' + p.sent : '') + (j.received && !j.prealert ? '. We have received that parcel.' : '.');
      q('[data-pa-dup-a]').href = 'prealert_add.php?id=' + encodeURIComponent(p.id);
      q('[data-pa-dup-a]').textContent = 'Open pre-alert ' + p.id;
      dup.hidden = false; send.disabled = true;
    }).catch(function () { /* the server checks again when it is sent */ });
  }
  next.addEventListener('click', function () {
    if (!f.reportValidity()) return;
    var file = fi.files[0];
    if (!file) { SL.toast('Attach the invoice first', true); fi.focus(); return; }
    if (file.size > 5 * 1024 * 1024) { SL.toast('The invoice must be under 5 MB', true); return; }
    var v = { tracking: f.tracking.value.trim(), courier: car.selectedOptions[0] && car.value ? car.selectedOptions[0].textContent.trim() : '', provider: f.provider.value.trim(), description: f.description.value.trim(), price: f.price.value ? Number(f.price.value).toFixed(2) + <?= json_encode(' ' . (string) ($core->currency ?? '')) ?> : '', date: day(eta.value) };
    if (!v.courier) { SL.toast('Pick the carrier first', true); return; }
    Object.keys(v).forEach(function (k) { q('[data-pa-rv="' + k + '"]').textContent = v[k] || '—'; q('[data-pa-row="' + k + '"]').hidden = !v[k]; });
    q('[data-pa-inv]').textContent = file.name; q('[data-pa-invs]').textContent = (file.size / 1048576 >= 0.1 ? (file.size / 1048576).toFixed(1) + ' MB' : Math.max(1, Math.round(file.size / 1024)) + ' KB') + ' · sent with the pre-alert';
    show(2); twin(v.tracking);
  });
  f.querySelectorAll('[data-pa-back]').forEach(function (b) { b.addEventListener('click', function () { show(1); }); });
  f.addEventListener('submit', function (e) { if (at !== 2 || send.disabled) { e.preventDefault(); e.stopPropagation(); if (at === 1) next.click(); } }, true);
  var bk = document.querySelector('[data-mx-back]'); if (bk) bk.addEventListener('click', function (e) { if (at === 2) { e.preventDefault(); e.stopImmediatePropagation(); show(1); } }, true);
  f.addEventListener('sl:done', function (e) { if (e.detail && (e.detail.success === true || e.detail.status === 'success')) setTimeout(function () { location.href = <?= json_encode(sl_route('PreAlerts')) ?>; }, 400); });
})();
</script>
