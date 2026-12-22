/* Intake check (views/sl/phone/PackageIntake.php): before a parcel is saved, its weight, size and condition are looked at
   once more. dataJs/sl/package_intake.js still does the save; this holds its first submit back and shows [data-ic]. */
(function () {
  'use strict';
  var f = document.getElementById('ix-form'), box = f && f.querySelector('[data-ic]'), done = document.getElementById('ix-done'); if (!box) return;
  var R = JSON.parse(f.getAttribute('data-rates') || '{}'), q = function (s) { return f.querySelector(s); }, pass = false, bay = '', baseNote = '';
  var det = q('[data-ix-details]'), others = Array.prototype.filter.call(f.children, function (x) { return x !== box && x.type !== 'hidden'; }), was = [];
  var num = function (v) { v = parseFloat(String(v || '').replace(/[^0-9.\-]/g, '')); return isFinite(v) ? v : 0; };
  var esc = function (s) { var d = document.createElement('div'); d.textContent = s == null ? '' : String(s); return d.innerHTML; };
  var w = q('[data-ic-w]'), dm = q('[data-ic-dims]'), files = q('[name="files[]"]');
  function show(on) {
    if (on) { was = others.map(function (x) { return x.hidden; }); others.forEach(function (x) { x.hidden = true; x.style.display = 'none'; }); }
    else others.forEach(function (x, i) { x.hidden = !!was[i]; x.style.display = ''; });
    box.hidden = !on; scrollTo(0, 0); if (on) box.focus({ preventScroll: true });
  }
  function weigh() {
    var d = dm.value.split(/[x×*,\s]+/).map(num).filter(function (v) { return v > 0; }), real = num(w.value), vol = d.length === 3 ? d[0] * d[1] * d[2] / (R.meter || 500) : 0;
    var pcs = Array.prototype.reduce.call(f.querySelectorAll('.ix-it'), function (n, r) { return n + (r.querySelector('[data-k=name]').value.trim() ? Math.max(1, num(r.querySelector('[data-k=qty]').value) || 1) : 0); }, 0);
    var g = q('[data-ic-got]'), u = ' ' + (R.weight || ''), say = [];
    g.querySelector('b').textContent = real ? real.toFixed(1) + u : 'Not weighed';
    g.querySelectorAll('small')[1].textContent = pcs + (pcs === 1 ? ' item' : ' items') + (vol ? ' · by size ' + vol.toFixed(1) + u : '');
    if (!real) say.push('No weight yet: put it on the scale.');
    if (d.length !== 3) say.push(dm.value.trim() ? 'The size needs three numbers, like 12 × 8 × 4.' : 'No size: only the weight will be charged.');
    if (real && vol > real) say.push('It is large for its weight, so ' + vol.toFixed(1) + u + ' is charged.');
    g.classList.toggle('bad', !real); g.classList.toggle('ok', !!real);
    var b = q('[data-ic-warn]'); b.hidden = !say.length; b.querySelector('span').textContent = say.join(' ');
    return real > 0 && (d.length === 3 || !dm.value.trim());
  }
  function push() { var a = q('[data-ix-w]'), b = q('[data-ix-dims]'); a.value = w.value; b.value = dm.value; a.dispatchEvent(new Event('input', { bubbles: true })); weigh(); }
  w.addEventListener('input', push); dm.addEventListener('input', push);
  files.addEventListener('change', function () {
    var l = Array.prototype.slice.call(files.files), big = l.filter(function (x) { return x.size > 5242880; });
    if (big.length) { SL.toast(big[0].name + ' is larger than 5 MB. Choose a smaller photo.', true); files.value = ''; l = []; }
    q('[data-ic-pht]').textContent = l.length ? l.length + ' photo' + (l.length === 1 ? '' : 's') + ' added' : 'Add photos';
  });

  /* capture: runs before the save in package_intake.js */
  document.addEventListener('submit', function (e) {
    if (e.target !== f) return;
    if (pass) { pass = false; return; }
    e.preventDefault(); e.stopPropagation();
    if (!box.hidden) return; /* Enter inside the check: use a button */
    var need = [['[data-ix-cust]', 'Find the customer first'], ['[data-ix-addr]', 'Choose the customer’s address'], ['[data-ix-shop]', 'Type the store it came from']];
    for (var i = 0; i < need.length; i++) { var x = q(need[i][0]); if (!x.value.trim()) { SL.toast(need[i][1], true); x.focus(); return; } }
    if (!Array.prototype.some.call(f.querySelectorAll('.ix-it [data-k=name]'), function (x) { return x.value.trim(); })) { SL.toast('Say what is in the parcel', true); var n = q('.ix-it [data-k=name]'); if (n) n.focus(); return; }
    w.value = q('[data-ix-w]').value; dm.value = q('[data-ix-dims]').value; baseNote = q('[name=notes]').value; q('[data-ic-note]').value = baseNote;
    show(true); weigh(); context();
  }, true);
  function context() {
    var ex = q('[data-ic-exp]'), same = q('[data-ic-same]'), day = q('[data-ic-day]');
    ex.querySelector('b').textContent = 'None'; ex.querySelectorAll('small')[1].textContent = 'Entered by hand'; same.hidden = day.hidden = true;
    SL.post('ajax/sl/wh_scan_ajax.php', { op: 'same', customer: q('[data-ix-cust]').value, prealert: q('[name=prealert_id]').value || 0 }).then(function (j) {
      if (!j.success) return;
      if (j.expected) { ex.querySelector('b').textContent = j.expected.shop || 'Pre-alert'; ex.querySelectorAll('small')[1].textContent = [j.expected.what, j.expected.value ? (R.currency === 'USD' ? '$' : R.currency + ' ') + j.expected.value.toFixed(2) + ' declared' : ''].filter(Boolean).join(' · ') || 'No details given'; }
      if (j.day && j.day.n) { day.hidden = false; day.querySelector('b').textContent = j.day.done + ' of ' + j.day.n; day.querySelector('i').style.width = Math.round(j.day.done / j.day.n * 100) + '%'; }
      var rows = j.rows.filter(function (r) { return !j.expected || r.t !== j.expected.track; });
      same.hidden = !rows.length;
      same.querySelector('section').innerHTML = rows.map(function (r) { return '<div class="mx-row"><span class="mx-li"><i class="ic i-box" aria-hidden="true"></i></span><span class="mx-rm"><b>' + esc(r.t) + '</b><small>' + esc(r.s) + '</small></span><span class="mx-rr"><span class="sl-pill ' + (r.in ? 'delivered' : 'onway') + '">' + (r.in ? 'Received' : 'Waiting') + '</span></span></div>'; }).join('');
    }).catch(function () {});
  }
  box.addEventListener('click', function (e) {
    if (e.target.closest('[data-ic-back]')) { q('[name=notes]').value = q('[data-ic-note]').value; show(false); return; }
    var b = e.target.closest('[data-ic-save]'); if (!b) return;
    if (!weigh()) { SL.toast(num(w.value) ? 'Check the size: three numbers' : 'Weigh the parcel first', true); (num(w.value) ? dm : w).focus(); return; }
    var c = q('[name=ic_cond]:checked').value, sel = q('[name=ic_bay]'), t = q('[data-ic-note]').value.trim();
    bay = sel ? sel.value : '';
    q('[name=notes]').value = (c === 'Good' ? t : 'Condition: ' + c.toLowerCase() + (t ? '. ' + t : '')).slice(0, 500);
    var go = b.getAttribute('data-ic-save') === 'next' ? q('[data-e-nolabel]') : q('[data-ix-details] [type=submit]');
    box.querySelectorAll('[data-ic-save]').forEach(function (x) { x.disabled = true; });
    pass = true; go.click(); if (pass) pass = false;
    /* package_intake.js switches its button back on when the answer is in */
    var btn = q('[type=submit]'), mo = new MutationObserver(function () {
      if (btn.disabled) return; mo.disconnect();
      box.querySelectorAll('[data-ic-save]').forEach(function (x) { x.disabled = false; });
      if (done.hidden && det.querySelector('.sl-err')) { q('[name=notes]').value = t; show(false); }
    });
    mo.observe(btn, { attributes: true, attributeFilter: ['disabled'] });
  });
  /* saved: shelve it in the chosen bay */
  new MutationObserver(function () {
    var m = /id=(\d+)/.exec(done.querySelector('[data-ix-open]').getAttribute('href') || ''); if (!m || !bay) return;
    var b = bay; bay = '';
    SL.post('ajax/sl/warehouse_ajax.php', { op: 'move', module: 'sea', id: m[1], bay: b }).then(function (j) { if (!j.success) SL.toast('Saved, but not shelved: ' + (j.message || ''), true); }).catch(function () { SL.toast('Saved, but the bay was not stored. Move it from the warehouse page.', true); });
  }).observe(done.querySelector('[data-ix-open]'), { attributes: true, attributeFilter: ['href'] });
})();
