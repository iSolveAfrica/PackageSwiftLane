/* Recycle bin on a phone (views/sl/phone/RecycleBin.php, BinPurge.php): restore from the sheet, delete for good from its own screen. */
(function () {
  'use strict';
  var SL = window.SL, cur = '';
  function $(s) { return document.querySelector(s); }
  function post(o) { var f = new FormData(); Object.keys(o).forEach(function (k) { f.append(k, o[k]); }); return SL.post('recycle_bin.php', f); }
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-rb]');
    if (b) {
      cur = b.getAttribute('data-rb'); $('[data-rb-text]').textContent = b.getAttribute('data-rb-line');
      var h = $('#sheet-binrow .v2-shh b'); if (h) h.textContent = b.getAttribute('data-rb-name');
      var p = $('[data-rb-purge]'); if (p) p.href = 'recycle_bin.php?purge=' + encodeURIComponent(cur);
      SL.sheet('binrow', b); return;
    }
    var r = e.target.closest('[data-rb-restore]'); if (!r || r.disabled) return;
    var t = r.querySelector('span'), old = t.textContent; r.disabled = true; r.setAttribute('aria-busy', 'true'); t.textContent = 'Restoring…';
    post({ op: 'restore', 'batch[]': cur }).then(function (j) {
      if (j.success !== true) throw new Error(j.message || 'It could not be restored. Nothing was changed.');
      SL.toast('Restored, with every linked record'); setTimeout(function () { location.href = 'recycle_bin.php?status=restored'; }, 700);
    }).catch(function (x) { SL.toast(x.message || 'No connection', true); r.disabled = false; r.removeAttribute('aria-busy'); t.textContent = old; });
  });
  var f = $('[data-rb-purge-form]'); if (!f) return;
  f.addEventListener('submit', function (e) {
    e.preventDefault(); var err = $('[data-rb-err]'), btn = f.querySelector('[type=submit]'), why = f.reason.value.trim(), ok = f.confirm.value.trim().toUpperCase() === 'DELETE';
    function show(t, el) { err.hidden = false; err.querySelector('span').textContent = t; if (el) { el.setAttribute('aria-invalid', 'true'); el.focus(); } }
    f.reason.removeAttribute('aria-invalid'); f.confirm.removeAttribute('aria-invalid'); err.hidden = true;
    if (why.length < 3) { show('Give a reason. It stays in the log.', f.reason); return; }
    if (!ok) { show('Type the word DELETE to confirm.', f.confirm); return; }
    if (btn.disabled) return; btn.disabled = true; btn.setAttribute('aria-busy', 'true'); btn.textContent = 'Deleting…';
    post({ op: 'purge', 'batch[]': f.getAttribute('data-rb-purge-form'), reason: why, confirm: 'DELETE' }).then(function (j) {
      if (j.success !== true) throw new Error(j.message || 'It was not deleted.');
      f.hidden = true; var g = $('[data-rb-gone]'); g.hidden = false; g.querySelector('.mx-ban').focus();
    }).catch(function (x) { show(x.message || 'No connection. Nothing was deleted.'); btn.disabled = false; btn.removeAttribute('aria-busy'); btn.textContent = 'Delete for good'; });
  });
})();
