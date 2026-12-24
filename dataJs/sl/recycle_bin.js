/* Recycle Bin (recycle_bin.php): selection, bulk actions, the record viewer and the permanent-delete dialog. */
(function () {
  'use strict';
  var all = document.getElementById('rb-all');
  var bulk = document.getElementById('rb-bulk');
  var purgeBatches = [];

  function picks() { return Array.prototype.slice.call(document.querySelectorAll('.rb-pick:checked')).map(function (x) { return x.value; }); }
  function refreshBulk() {
    if (!bulk) return;
    var n = picks().length;
    bulk.hidden = n === 0;
    var t = document.getElementById('rb-bulk-n'); if (t) t.textContent = n + ' selected';
    if (all) { var boxes = document.querySelectorAll('.rb-pick'); all.checked = n > 0 && n === boxes.length; all.indeterminate = n > 0 && n < boxes.length; }
  }
  if (all) all.addEventListener('change', function () { document.querySelectorAll('.rb-pick').forEach(function (c) { c.checked = all.checked; }); refreshBulk(); });
  document.addEventListener('change', function (e) { if (e.target.classList && e.target.classList.contains('rb-pick')) refreshBulk(); });

  function post(data) {
    var fd = new FormData();
    Object.keys(data).forEach(function (k) {
      if (Array.isArray(data[k])) data[k].forEach(function (v) { fd.append(k + '[]', v); }); else fd.append(k, data[k]);
    });
    return SL.post('recycle_bin.php', fd);
  }
  function done(j) {
    var ok = j.success === true;
    SL.toast(j.message || (ok ? 'Done' : 'Failed'), !ok);
    if (j.reload) setTimeout(function () { location.reload(); }, 500);
    return j;
  }

  function openPurge(batches, what) {
    purgeBatches = batches;
    var dlg = document.getElementById('rb-purge'); if (!dlg) return;
    document.getElementById('rb-purge-what').textContent = what;
    document.getElementById('rb-purge-reason').value = '';
    document.getElementById('rb-purge-confirm').value = '';
    dlg.hidden = false;
  }

  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-rb-bulk]');
    if (b) {
      var ids = picks(); if (!ids.length) return;
      if (b.getAttribute('data-rb-bulk') === 'restore') {
        SL.ask('Restore ' + ids.length + ' entr' + (ids.length === 1 ? 'y' : 'ies') + '? Each goes back exactly as it was.', 'Restore').then(function (yes) { if (!yes) return;
          b.classList.add('loading');
          post({ op: 'restore', batch: ids }).then(done).catch(function (err) { SL.toast(err.message || SL.netError, true); }).finally(function () { b.classList.remove('loading'); });
        });
      } else {
        openPurge(ids, ids.length + ' selected entr' + (ids.length === 1 ? 'y' : 'ies'));
      }
      return;
    }
    var p = e.target.closest('[data-rb-purge]');
    if (p) { openPurge([p.getAttribute('data-rb-purge')], p.getAttribute('data-rb-title')); return; }
    var v = e.target.closest('[data-rb-view]');
    if (v) { view(v.getAttribute('data-rb-view'), v.getAttribute('data-rb-status'), v.getAttribute('data-rb-title')); }
  });

  var form = document.getElementById('rb-purge-form');
  if (form) form.addEventListener('submit', function (e) {
    e.preventDefault();
    var conf = document.getElementById('rb-purge-confirm');
    if (conf.value.trim().toUpperCase() !== 'DELETE') { SL.toast('Type DELETE to confirm', true); conf.focus(); return; }
    var btn = form.querySelector('[type="submit"]'); btn.classList.add('loading'); btn.disabled = true;
    post({ op: 'purge', batch: purgeBatches, reason: document.getElementById('rb-purge-reason').value, confirm: conf.value })
      .then(function (j) { done(j); if (j.success) document.getElementById('rb-purge').hidden = true; })
      .catch(function (err) { SL.toast(err.message || SL.netError, true); })
      .finally(function () { btn.classList.remove('loading'); btn.disabled = false; });
  });

  function el(tag, cls, text) { var x = document.createElement(tag); if (cls) x.className = cls; if (text != null) x.textContent = text; return x; }

  function view(batch, status, title) {
    var dlg = document.getElementById('rb-view'), body = document.getElementById('rb-view-body');
    document.getElementById('rb-view-h').textContent = title || 'Deleted record';
    body.innerHTML = '<div class="sl-skeleton" style="height:120px"></div>';
    dlg.hidden = false;
    SL.get('recycle_bin.php', { detail: batch, status: status || 'binned' }).then(function (j) {
      body.textContent = '';
      if (!j || !j.rows || !j.rows.length) { body.appendChild(el('p', 'mut', 'Nothing to show.')); return; }
      j.rows.forEach(function (r) {
        var box = el('section', 'rb-row'), head = el('header');
        head.appendChild(el('span', 'sl-badge plain', r.type));
        head.appendChild(el('span', 'mono', r.label || ('#' + (r.pk || r.id))));
        if (r.capture === 'soft') head.appendChild(el('span', 'mut sm', 'hidden from lists; restoring puts it back in place'));
        box.appendChild(head);
        if (r.data && typeof r.data === 'object' && !r.data.__soft) {
          var dl = el('dl'), blank = [];
          Object.keys(r.data).forEach(function (k) {
            var val = r.data[k];
            if (val === null || val === '' || val === '0000-00-00 00:00:00' || val === '0000-00-00') { blank.push(k); return; }
            dl.appendChild(el('dt', '', k));
            dl.appendChild(el('dd', '', String(val)));
          });
          box.appendChild(dl);
          if (blank.length) {
            var more = el('details', 'rb-blank');
            more.appendChild(el('summary', 'mut sm', blank.length + ' empty field' + (blank.length === 1 ? '' : 's')));
            more.appendChild(el('p', 'mut sm mono', blank.join(', ')));
            box.appendChild(more);
          }
        }
        body.appendChild(box);
      });
    }).catch(function () { body.textContent = 'Could not load the record.'; });
  }
})();
