<?php
/**
 * M-CTicketNew "New request" (support.php?view=new[&about=type:id]): category, related record, subject,
 * description and evidence files. Files upload one by one (action=upload → token); the request posts
 * ticket_create to ajax/support/customer_ajax.php and then opens support.php?t=ID.
 */
$nw = (array) ($d['new'] ?? []);
$cats = (array) ($nw['categories'] ?? []);
$ents = (array) ($nw['entities'] ?? []);
$pre = $nw['entity'] ?? null;
$slPhone['nav'] = 'none';
$cmShare = 'New support request';
$firstCat = $pre ? (in_array($pre['type'], ['package'], true) ? 'warehouse' : 'shipment') : '';
?>
<?= sl_phoneTop('New request', '', ['back' => 'support.php?view=requests'], '<a class="mx-ib" href="#more" aria-label="More actions"><i class="ic i-more" aria-hidden="true"></i></a>') ?>
<main class="mx-body">
<?php if (empty($d['ready'])): ?>
<?= sl_mxEmpty('alert', 'Requests are not available right now', 'Please try again in a few minutes.', 'Back', 'support.php') ?>
<?php else: ?>
<?php if ($pre): ?><div class="mx-ban info"><i class="ic ic-sm i-info" aria-hidden="true"></i><span>Opened from <b><?= h($pre['ref'] . (!empty($pre['label']) ? ' · ' . $pre['label'] : '')) ?></b>. We filled in the <?= $pre['type'] === 'package' ? 'package' : 'parcel' ?> for you.</span></div><?php endif; ?>
<form id="tn-form" action="ajax/support/customer_ajax.php" method="post" autocomplete="off" novalidate>
<input type="hidden" name="action" value="ticket_create">
<input type="hidden" name="category" id="tn-cat" value="<?= h($firstCat !== '' && isset($cats[$firstCat]) ? $firstCat : (string) array_key_first($cats)) ?>">
<div class="mx-sec"><h2>What is it about?</h2></div>
<div class="b3-cat" role="radiogroup" aria-label="Category" id="tn-cats"><?php foreach ($cats as $k => $label): $on = $k === ($firstCat !== '' && isset($cats[$firstCat]) ? $firstCat : array_key_first($cats)); ?><button type="button" role="radio" aria-checked="<?= $on ? 'true' : 'false' ?>" class="<?= $on ? 'on' : '' ?>" data-cat="<?= h($k) ?>"><?= h($label) ?></button><?php endforeach; ?></div>
<section class="mx-card mx-form">
<label class="mx-f"><small>Related shipment or package</small><select class="mx-in mx-inp" name="entity"><option value="">None</option><?php foreach ($ents as $e): $v = $e['type'] . ':' . $e['id']; ?><option value="<?= h($v) ?>"<?= $pre && $pre['type'] === $e['type'] && (int) $pre['id'] === (int) $e['id'] ? ' selected' : '' ?>><?= h($e['ref'] . (!empty($e['label']) ? ' · ' . $e['label'] : '') . (!empty($e['status']) ? ' · ' . strtolower($e['status']) : '')) ?></option><?php endforeach; ?></select><small class="mx-fh">Optional</small></label>
<label class="mx-f"><small>Subject</small><input class="mx-in mx-inp" name="subject" maxlength="190" required placeholder="A few words"></label>
<label class="mx-f"><small>Describe what happened</small><textarea class="mx-in mx-inp" name="description" rows="4" required placeholder="What you expected, what happened, any dates or amounts"></textarea></label>
</section>
<div class="mx-sec"><h2>Evidence</h2></div>
<label class="b3-up" id="tn-up"><span class="mx-li"><i class="ic i-upload" aria-hidden="true"></i></span><span class="mx-rm"><b>Add photos or a PDF</b><small>Up to 8 MB each · receipts, labels, damage</small></span><span class="b3-st am">Add</span><input type="file" accept="image/*,.pdf" multiple hidden id="tn-file"></label>
<div id="tn-files"></div>
<p class="b3-cap">Requests about a parcel open with it filled in. Lost, damaged and delivery problems go to our claims team.</p>
</form>
<?php endif; ?>
<?php include __DIR__ . '/_cmore.php'; ?>
</main>
<?php if (!empty($d['ready'])): ?>
<div class="mx-foot"><div class="b3-ft"><button class="mx-btn" type="submit" form="tn-form" id="tn-send"><i class="ic ic-sm i-send" aria-hidden="true"></i>Send request</button></div></div>
<script>
(function () {
  var EP = 'ajax/support/customer_ajax.php', form = document.getElementById('tn-form'), tokens = [], busy = 0;
  var cats = document.getElementById('tn-cats'), catIn = document.getElementById('tn-cat'), files = document.getElementById('tn-files'), inp = document.getElementById('tn-file'), send = document.getElementById('tn-send');
  function toast(m, bad) { if (window.SL && SL.toast) SL.toast(m, bad); else alert(m); }
  function esc(s) { var d = document.createElement('div'); d.textContent = s; return d.innerHTML; }
  function kb(n) { return n > 1048576 ? (n / 1048576).toFixed(1) + ' MB' : Math.max(1, Math.round(n / 1024)) + ' KB'; }
  cats.addEventListener('click', function (e) {
    var b = e.target.closest('[data-cat]'); if (!b) return;
    cats.querySelectorAll('button').forEach(function (x) { var on = x === b; x.classList.toggle('on', on); x.setAttribute('aria-checked', on ? 'true' : 'false'); });
    catIn.value = b.getAttribute('data-cat');
  });
  inp.addEventListener('change', function () {
    Array.prototype.forEach.call(inp.files, function (f) {
      if (f.size > 8 * 1048576) { toast(f.name + ' is over 8 MB.', true); return; }
      var row = document.createElement('div'); row.className = 'b3-up';
      row.innerHTML = '<span class="mx-li"><i class="ic i-' + (/^image\//.test(f.type) ? 'image' : 'file') + '" aria-hidden="true"></i></span><span class="mx-rm"><b>' + esc(f.name) + '</b><small>' + kb(f.size) + '</small></span><span class="b3-st am">Uploading…</span>';
      files.appendChild(row); busy++;
      var fd = new FormData(); fd.append('action', 'upload'); fd.append('file', f);
      SL.post(EP, fd).then(function (j) {
        busy--;
        var st = row.querySelector('.b3-st');
        if (j && j.ok && j.file) { tokens.push(j.file.token); row.classList.add('ok'); st.className = 'b3-st ok'; st.textContent = 'Uploaded'; }
        else { st.className = 'b3-st bad'; st.textContent = 'Failed'; toast((j && j.error) || 'Upload failed.', true); }
      }).catch(function (e) { busy--; row.querySelector('.b3-st').textContent = 'Failed'; toast(e.message, true); });
    });
    inp.value = '';
  });
  form.addEventListener('submit', function (e) {
    e.preventDefault();
    if (!form.subject.value.trim() || !form.description.value.trim()) { toast('Add a subject and tell us what happened.', true); return; }
    if (busy > 0) { toast('Wait for the upload to finish.', true); return; }
    var fd = new FormData(form); tokens.forEach(function (t) { fd.append('files[]', t); });
    send.disabled = true; send.classList.add('loading');
    SL.post(EP, fd).then(function (j) {
      if (j && j.ok && j.ticket) { location.href = 'support.php?t=' + encodeURIComponent(j.ticket.id); return; }
      toast((j && j.error) || 'Your request could not be saved.', true); send.disabled = false; send.classList.remove('loading');
    }).catch(function (er) { toast(er.message, true); send.disabled = false; send.classList.remove('loading'); });
  });
})();
</script>
<?php endif; ?>
