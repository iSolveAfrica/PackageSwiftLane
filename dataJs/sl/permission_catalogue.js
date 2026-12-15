/* Permission catalogue (permission_catalogue.php): browser-side filters, per-role ticks, CSV export. */
(function () {
  'use strict';
  var tools = document.querySelector('[data-pc-tools]');
  var table = document.querySelector('[data-pc-table]');
  if (!tools || !table) return;
  var q = tools.querySelector('[data-pc-q]'), mod = tools.querySelector('[data-pc-mod]'), role = tools.querySelector('[data-pc-role]');
  var high = tools.querySelector('[data-pc-high]'), norole = tools.querySelector('[data-pc-norole]'), nocode = tools.querySelector('[data-pc-nocode]');
  var count = tools.querySelector('[data-pc-count]'), none = document.querySelector('[data-pc-none]');
  var kind = '';
  var KEY = 'sl.pc.filters';

  function apply() {
    var text = (q.value || '').trim().toLowerCase(), words = text ? text.split(/\s+/) : [];
    var m = mod.value, rv = role.value ? role.value.split(':') : null, shown = 0;
    table.querySelectorAll('tbody[data-pc-mod-id]').forEach(function (tb) {
      var inMod = !m || tb.getAttribute('data-pc-mod-id') === m, n = 0;
      tb.querySelectorAll('tr.pc-row').forEach(function (tr) {
        var ok = inMod;
        if (ok && kind) ok = tr.getAttribute('data-k') === kind;
        if (ok && high.checked) ok = tr.getAttribute('data-h') === '1';
        if (ok && norole.checked) ok = tr.getAttribute('data-any') === '0';
        if (ok && nocode.checked) ok = tr.getAttribute('data-code') === '0';
        if (ok && words.length) { var s = tr.getAttribute('data-s'); ok = words.every(function (w) { return s.indexOf(w) !== -1; }); }
        if (ok && rv) { var cell = tr.querySelectorAll('td.pc-c')[+rv[0]]; var on = cell && cell.querySelector('input').checked; ok = rv[1] === '1' ? on : !on; }
        tr.hidden = !ok; if (ok) n++;
      });
      tb.hidden = n === 0; shown += n;
    });
    count.textContent = shown + ' shown';
    none.hidden = shown !== 0;
    try { localStorage.setItem(KEY, JSON.stringify({ q: q.value, m: m, k: kind, r: role.value, h: high.checked, n: norole.checked, c: nocode.checked })); } catch (e) { /* storage blocked */ }
  }

  // restore the last filters (per viewer, best effort)
  try {
    var s = JSON.parse(localStorage.getItem(KEY) || 'null');
    if (s && !/[?&]user=/.test(location.search)) {
      q.value = s.q || ''; mod.value = s.m || ''; role.value = s.r || ''; high.checked = !!s.h; norole.checked = !!s.n; nocode.checked = !!s.c; kind = s.k || '';
      tools.querySelectorAll('[data-pc-kind]').forEach(function (b) { b.classList.toggle('on', b.getAttribute('data-pc-kind') === kind); });
    }
  } catch (e) { /* ignore */ }

  var t;
  q.addEventListener('input', function () { clearTimeout(t); t = setTimeout(apply, 120); });
  [mod, role, high, norole, nocode].forEach(function (el) { el.addEventListener('change', apply); });
  tools.querySelectorAll('[data-pc-kind]').forEach(function (b) {
    b.addEventListener('click', function () { kind = b.getAttribute('data-pc-kind'); tools.querySelectorAll('[data-pc-kind]').forEach(function (x) { x.classList.toggle('on', x === b); }); apply(); });
  });
  table.addEventListener('click', function (e) {
    var f = e.target.closest('[data-pc-fold]'); if (!f) return;
    var tb = f.closest('tbody'), open = f.getAttribute('aria-expanded') !== 'true';
    f.setAttribute('aria-expanded', String(open)); tb.classList.toggle('folded', !open);
  });

  // one tick = one change, saved at once
  table.addEventListener('change', function (e) {
    var cb = e.target.closest('input[data-pc-cell]'); if (!cb) return;
    var box = cb.closest('.pc-box'), on = cb.checked;
    box.classList.toggle('on', on); cb.disabled = true;
    SL.post('ajax/sl/staff_access_ajax.php', { op: 'role_cell', role: cb.getAttribute('data-role'), action: cb.getAttribute('data-action'), value: on ? 1 : 0 })
      .then(function (j) {
        if (j.success !== true) throw new Error(j.message || 'Not saved');
        SL.toast(j.message || 'Saved');
        var th = table.querySelectorAll('thead th.pc-c')[Array.prototype.indexOf.call(box.closest('tr').querySelectorAll('td.pc-c'), box.closest('td'))];
        var sm = th && th.querySelector('small'); if (sm && /^\d+$/.test(sm.textContent)) sm.textContent = String(+sm.textContent + (on ? 1 : -1));
      })
      .catch(function (err) { cb.checked = !on; box.classList.toggle('on', !on); SL.toast(err.message || 'Not saved', true); })
      .finally(function () { cb.disabled = false; });
  });

  // CSV of what is shown
  var csvBtn = document.querySelector('[data-pc-csv]');
  if (csvBtn) csvBtn.addEventListener('click', function () {
    var heads = Array.prototype.map.call(table.querySelectorAll('thead th.pc-c span'), function (s) { return s.textContent; });
    var lines = [['Module', 'Action', 'Code', 'Kind', 'Risk', 'Checked on'].concat(heads)];
    table.querySelectorAll('tbody[data-pc-mod-id]').forEach(function (tb) {
      if (tb.hidden) return;
      var mname = tb.querySelector('.pc-mh b').textContent;
      tb.querySelectorAll('tr.pc-row').forEach(function (tr) {
        if (tr.hidden) return;
        var files = Array.prototype.map.call(tr.querySelectorAll('.pc-files li'), function (li) { return li.firstChild.textContent.trim(); }).join('; ');
        var row = [mname, tr.querySelector('.pc-a b').textContent, tr.querySelector('.pc-a code').textContent, tr.getAttribute('data-k'), tr.querySelector('.pc-risk').textContent, files];
        tr.querySelectorAll('td.pc-c').forEach(function (td) { var i = td.querySelector('input'); row.push(i ? (i.checked ? 'yes' : 'no') : (td.textContent.indexOf('✓') !== -1 ? 'yes' : 'no')); });
        lines.push(row);
      });
    });
    var csv = lines.map(function (r) { return r.map(function (v) { v = String(v); return /[",\n]/.test(v) ? '"' + v.replace(/"/g, '""') + '"' : v; }).join(','); }).join('\n');
    var a = document.createElement('a');
    a.href = URL.createObjectURL(new Blob(['﻿' + csv], { type: 'text/csv' }));
    a.download = 'permissions-' + new Date().toISOString().slice(0, 10) + '.csv';
    document.body.appendChild(a); a.click(); setTimeout(function () { URL.revokeObjectURL(a.href); a.remove(); }, 500);
  });

  apply();
})();
