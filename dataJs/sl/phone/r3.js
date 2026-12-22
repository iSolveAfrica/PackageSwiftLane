/* Customer, staff, roles and price list phone screens: photo preview before saving, "show more" in long lists with a search
   box, and the delete question of a saved address. */
(function () {
  'use strict';
  if (window.slR3) return;
  window.slR3 = 1;
  var SL = window.SL || (window.SL = {});

  /* photo sheets: a preview, and the save button works only with a readable photo */
  document.addEventListener('change', function (e) {
    if (!e.target.matches || !e.target.matches('[data-r3-file]')) return;
    var f = e.target.files && e.target.files[0], form = e.target.form, img = form.querySelector('[data-r3-prev]'), note = form.querySelector('[data-r3-note]'), save = form.querySelector('[data-r3-save]');
    save.disabled = true;
    if (!f) return;
    if (!/^image\/(jpeg|png|gif|webp)$/.test(f.type)) { e.target.value = ''; note.textContent = 'Choose a JPEG, PNG, GIF or WEBP photo.'; return; }
    if (f.size > 5242880) { e.target.value = ''; note.textContent = 'That photo is larger than 5 MB. Choose a smaller one.'; return; }
    img.onload = function () { save.disabled = false; note.textContent = 'Not saved yet. Check that the photo is sharp, then save.'; };
    img.onerror = function () { e.target.value = ''; note.textContent = 'This file is not a readable photo. Choose another one.'; };
    img.src = URL.createObjectURL(f);
    img.parentNode.hidden = false;
  });

  /* [data-r3-list data-step="25"] with [data-r3-item]; [data-r3-q="#list"]; [data-r3-more]; [data-r3-none] */
  function list(box) {
    var step = +box.getAttribute('data-step') || 25, max = step, more = box.querySelector('[data-r3-more]'), none = box.querySelector('[data-r3-none]');
    var q = box.id ? document.querySelector('[data-r3-q="#' + box.id + '"]') : null;
    function run() {
      var t = q ? q.value.trim().toLowerCase() : '', hit = 0;
      box.querySelectorAll('[data-r3-item]').forEach(function (r) {
        var ok = !t || (r.getAttribute('data-r3-item') || r.textContent).toLowerCase().indexOf(t) > -1;
        if (ok) hit++;
        r.hidden = !ok || hit > max;
      });
      if (more) { more.hidden = hit <= max; more.textContent = 'Show ' + Math.min(step, hit - max) + ' more of ' + hit; }
      if (none) none.hidden = hit > 0;
    }
    if (q) q.addEventListener('input', function () { max = step; run(); });
    if (more) more.addEventListener('click', function () { max += step; run(); });
    run();
  }
  document.querySelectorAll('[data-r3-list]').forEach(list);

  /* delete a saved address: asked in the sheet, then removed without reloading, so the rest of the form keeps its changes */
  var row = null;
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-r3-adel]'), go = e.target.closest('[data-r3-adel-go]');
    if (b) { row = b.closest('[data-addr-row]'); if (SL.sheet) SL.sheet('r3-adel', b); return; }
    if (!go || !row) return;
    go.disabled = true;
    SL.post(go.getAttribute('data-r3-adel-go'), { id: row.querySelector('[name^="address_id"]').value }).then(function (j) {
      var ok = j.success === true || j.status === 'success', msg = j.message || (j.messages && [].concat(j.messages).join(' ')) || (j.errors ? Object.keys(j.errors).map(function (k) { return j.errors[k]; }).join(' ') : '');
      SL.toast(msg || (ok ? 'Address deleted' : 'Could not delete the address'), !ok);
      if (!ok) return;
      var box = row.closest('[data-addr-list]'); row.remove(); row = null;
      var n = box.querySelectorAll('[data-addr-row]').length, t = box.querySelector('[name="total_address"]'), em = box.querySelector('[data-addr-empty]');
      if (t) t.value = n;
      if (em) em.hidden = n > 0;
      SL.sheetClose();
    }).catch(function () { SL.toast('No connection. Nothing was deleted.', true); }).finally(function () { go.disabled = false; });
  });
})();
