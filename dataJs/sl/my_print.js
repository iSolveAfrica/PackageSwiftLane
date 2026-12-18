/* Parcel print picker (partials/print_picker.php): select all, select by status / time frame /
   payment, live count, 100-parcel cap. The print buttons sit in a sticky bar at the top. */
(function () {
  'use strict';
  var form = document.querySelector('[data-mp]');
  if (!form) return;
  var max = +form.getAttribute('data-max') || 100;
  var all = form.querySelector('[data-mp-all]');
  var boxes = Array.prototype.slice.call(form.querySelectorAll('input[name="items[]"]'));
  var count = form.querySelector('[data-mp-count]'), note = form.querySelector('[data-mp-note]'), bar = form.querySelector('[data-mp-bar]');
  var go = form.querySelectorAll('[data-mp-go]');
  var by = form.querySelector('[data-mp-by]');
  var q = function (s) { return by ? by.querySelector(s) : null; };
  var stSel = q('[data-mp-st]'), tfSel = q('[data-mp-tf]'), paySel = q('[data-mp-pay]'), range = q('[data-mp-range]'), from = q('[data-mp-from]'), to = q('[data-mp-to]'), match = q('[data-mp-match]');

  function ymd(d) { return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0'); }
  function addDays(base, n) { var d = new Date(base + 'T12:00:00'); d.setDate(d.getDate() + n); return ymd(d); }
  /** [from, to] (inclusive, Y-m-d) for the chosen time frame, or null for any time. */
  function frame() {
    var v = tfSel ? tfSel.value : '', t = (by && by.dataset.today) || ymd(new Date());
    if (!v) return null;
    if (v === 'today') return [t, t];
    if (v === 'yesterday') { var y = addDays(t, -1); return [y, y]; }
    if (v === '7' || v === '30' || v === '90') return [addDays(t, -(+v - 1)), t];
    if (v === 'month') return [t.slice(0, 8) + '01', t];
    if (v === 'lastmonth') { var d = new Date(t.slice(0, 8) + '01T12:00:00'); d.setDate(0); var e = ymd(d); return [e.slice(0, 8) + '01', e]; }
    if (v === 'older30') return ['0000-00-00', addDays(t, -31)];
    if (v === 'custom') return [(from && from.value) || '0000-00-00', (to && to.value) || '9999-12-31'];
    return null;
  }
  function matches(b) {
    var row = b.closest('.mp-row'), f = frame();
    if (stSel && stSel.value && row.dataset.st !== stSel.value) return false;
    if (paySel && paySel.value && row.dataset.paid !== (paySel.value === 'paid' ? '1' : '0')) return false;
    if (f && (!row.dataset.day || row.dataset.day < f[0] || row.dataset.day > f[1])) return false;
    return true;
  }
  function anyCriteria() { return !!((stSel && stSel.value) || (tfSel && tfSel.value) || (paySel && paySel.value)); }
  function sync() {
    var n = boxes.filter(function (b) { return b.checked; }).length;
    if (count) count.textContent = n;
    if (all) { all.checked = n > 0 && n === boxes.length; all.indeterminate = n > 0 && n < boxes.length; }
    var over = n > max;
    if (note) note.textContent = n === 0 ? 'Tick parcels, use Select all or Select by' : (over ? 'Up to ' + max + ' at a time: untick ' + (n - max) : 'Ready to print, opens in a new tab');
    for (var i = 0; i < go.length; i++) go[i].disabled = n === 0 || over;
    if (bar) bar.classList.toggle('has', n > 0);
    if (match) match.textContent = anyCriteria() ? '(' + boxes.filter(matches).length + ')' : '';
    boxes.forEach(function (b) { b.closest('.mp-row').classList.toggle('hit', anyCriteria() && matches(b)); });
  }
  function select(keep) { boxes.forEach(function (b) { if (matches(b)) b.checked = true; else if (!keep) b.checked = false; }); sync(); }

  if (all) all.addEventListener('change', function () { boxes.forEach(function (b) { b.checked = all.checked; }); sync(); });
  form.addEventListener('change', function (e) {
    if (e.target.name === 'items[]') return sync();
    if (e.target === tfSel && range) range.hidden = tfSel.value !== 'custom';
    if (e.target === stSel || e.target === tfSel || e.target === paySel || e.target === from || e.target === to) sync();
  });
  form.addEventListener('click', function (e) {
    if (e.target.closest('[data-mp-apply]')) { select(false); return; }
    if (e.target.closest('[data-mp-add]')) { select(true); return; }
    var p = e.target.closest('[data-mp-pick]');
    if (p && p.getAttribute('data-mp-pick') === 'none') {
      boxes.forEach(function (b) { b.checked = false; });
      [stSel, tfSel, paySel].forEach(function (s) { if (s) s.value = ''; });
      if (range) range.hidden = true;
      sync();
    }
  });
  form.addEventListener('submit', function (e) { if (!boxes.some(function (b) { return b.checked; })) e.preventDefault(); });
  sync();
})();
