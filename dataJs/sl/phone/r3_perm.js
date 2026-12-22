/* Roles, departments and exceptions on a phone (views/sl/phone/StaffPermissions.php): collect the changed switches or choices,
   show what is added and taken away, then save them together through ajax/sl/staff_permissions_ajax.php. */
(function () {
  'use strict';
  /* people sheet: one sheet for the whole list */
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-pm-person]'); if (!b) return;
    var id = b.getAttribute('data-pm-person'), n = document.querySelector('[data-pm-uid]'); if (!n) return;
    n.value = id;
    document.querySelector('[data-pm-uname]').textContent = b.getAttribute('data-name');
    document.querySelectorAll('[data-pm-uhref]').forEach(function (a) { a.href = a.getAttribute('data-pm-uhref') + id; });
    var s = n.form.querySelector('select'); if (s) s.value = '';
  }, true);

  var root = document.querySelector('[data-pmx]');
  if (!root) return;
  var mode = root.getAttribute('data-pmx'), list = root.querySelector('[data-pm-list]'), review = root.querySelector('[data-pm-review]'), bar = root.querySelector('[data-pm-bar]');
  if (!review) return;
  var all = [].slice.call(root.querySelectorAll('[data-pm]')), leaving = false;
  function q(s) { return root.querySelector(s); }
  function val(x) { return mode === 'role' ? (x.classList.contains('on') ? '1' : '0') : x.value; }
  function eff(x, v) { return mode === 'role' ? v === '1' : (v === 'allow' || (v === 'inherit' && x.getAttribute('data-base') === '1')); }
  function flip(x, on) { x.classList.toggle('on', on); x.setAttribute('aria-checked', on ? 'true' : 'false'); }
  function changes() { return all.filter(function (x) { return val(x) !== x.getAttribute('data-was'); }); }
  function refresh() {
    var c = changes();
    bar.hidden = !c.length || !review.hidden;
    q('[data-pm-open]').textContent = 'Review ' + c.length + (c.length === 1 ? ' change' : ' changes');
    root.querySelectorAll('[data-mx-menu-group]').forEach(function (g) {
      var a = [].slice.call(g.querySelectorAll('[data-pm]'));
      g.querySelector('[data-pm-n]').textContent = a.filter(function (x) { return eff(x, val(x)); }).length + '/' + a.length;
    });
    root.querySelectorAll('[data-pm-mirror]').forEach(function (m) { var x = q('[data-pm="' + m.getAttribute('data-pm-mirror') + '"]'); if (x) flip(m, val(x) === '1'); });
    root.querySelectorAll('[data-pm-money]').forEach(function (m) { var x = q('[data-pm="' + m.getAttribute('data-pm-money') + '"]'), on = x && val(x) === '1'; m.querySelector('[data-on]').hidden = !on; m.querySelector('[data-off]').hidden = on; });
  }
  function fill(name, rows, icon, cls) {
    var box = q('[data-pm-' + name + ']'), max = 60; box.textContent = '';
    rows.slice(0, max).forEach(function (x) {
      var d = document.createElement('div'), m = document.createElement('span'), i = document.createElement('i'), t = document.createElement('span'), b = document.createElement('b'), s = document.createElement('small');
      d.className = 'v2-diff'; m.className = 'v2-dm ' + cls; i.className = 'ic ic-sm i-' + icon; i.setAttribute('aria-hidden', 'true'); m.appendChild(i);
      b.textContent = x.getAttribute('aria-label');
      s.textContent = x.closest('[data-mx-menu-group]').querySelector('summary span').textContent + (mode === 'role' ? '' : ' · ' + { inherit: 'as the role', allow: 'allow', deny: 'block' }[val(x)]);
      t.appendChild(b); t.appendChild(s); d.appendChild(m); d.appendChild(t); box.appendChild(d);
    });
    if (rows.length > max) { var p = document.createElement('p'); p.className = 'mx-note r3-none'; p.textContent = 'and ' + (rows.length - max) + ' more'; box.appendChild(p); }
    q('[data-pm-' + name + 'box]').hidden = !rows.length;
  }
  function top() { var b = document.querySelector('.mx-body'); if (b) b.scrollTop = 0; window.scrollTo(0, 0); }
  function show(r) { list.hidden = r; review.hidden = !r; refresh(); top(); if (r) q('.pr-h').focus({ preventScroll: true }); }
  function err(m) { var e = q('[data-pm-err]'); e.textContent = m || ''; e.hidden = !m; }

  root.addEventListener('mx:switch', function (e) {
    var m = e.target.getAttribute('data-pm-mirror');
    if (m) { var x = q('[data-pm="' + m + '"]'); if (x) flip(x, e.target.classList.contains('on')); }
    if (m || e.target.hasAttribute('data-pm')) refresh();
  });
  root.addEventListener('change', function (e) { if (e.target.hasAttribute('data-pm')) refresh(); });
  document.addEventListener('click', function (e) {
    var a = e.target.closest('[data-pm-all]'), p = e.target.closest('[data-pm-preset]'), c = e.target.closest('[data-pm-copy]');
    if (a) {
      var on = a.getAttribute('data-pm-all') === '1';
      a.closest('[data-mx-menu-group]').querySelectorAll('[data-mx-menu-item]').forEach(function (row) { var x = row.querySelector('[data-pm]'); if (row.hidden || !x) return; if (mode === 'role') flip(x, on); else x.value = on ? 'allow' : 'inherit'; });
      refresh();
    } else if (p || c) {
      var kind = p && p.getAttribute('data-pm-preset'), names = c ? c.getAttribute('data-pm-copy').split(',') : [];
      all.forEach(function (x) { var n = x.getAttribute('data-key-name'); flip(x, c ? names.indexOf(n) > -1 : kind === 'all' || (kind === 'view' && /^(view|list|track|prealert_list|main_dashboard)/.test(n))); });
      refresh();
      if (!changes().length && window.SL) SL.toast('This role already has exactly this set');
    }
  });
  q('[data-pm-open]').addEventListener('click', function () {
    var c = changes(), was = function (x) { return eff(x, x.getAttribute('data-was')); }, now = function (x) { return eff(x, val(x)); };
    var add = c.filter(function (x) { return now(x) && !was(x); }), del = c.filter(function (x) { return !now(x) && was(x); }), same = c.filter(function (x) { return now(x) === was(x); });
    fill('add', add, 'plus', 'add'); fill('del', del, 'minus', 'del'); fill('same', same, 'check', '');
    q('[data-pm-now]').textContent = all.filter(was).length; q('[data-pm-after]').textContent = all.filter(now).length;
    err(''); show(true);
  });
  q('[data-pm-back]').addEventListener('click', function () { show(false); });
  q('[data-pm-apply]').addEventListener('click', function () {
    var b = this, c = changes(), data = { op: mode + '_save' }; if (!c.length || b.disabled) return;
    if (mode === 'role') { data.role_id = root.getAttribute('data-id'); data.granted = all.filter(function (x) { return val(x) === '1'; }).map(function (x) { return x.getAttribute('data-pm'); }).join(','); }
    else { var o = {}; c.forEach(function (x) { o[x.getAttribute('data-pm')] = val(x); }); data[mode === 'dept' ? 'department_id' : 'user_id'] = root.getAttribute('data-id'); data.changes = JSON.stringify(o); }
    b.disabled = true; b.classList.add('loading'); err('');
    SL.post(root.getAttribute('data-ep'), data).then(function (j) {
      if (!j.success) { err(j.message || 'Not saved. Try again.'); b.disabled = false; return; }
      leaving = true; SL.toast(j.message || 'Saved'); setTimeout(function () { location.reload(); }, 500);
    }).catch(function (e) { err((e && e.message) || 'Not saved: no connection. Try again.'); b.disabled = false; }).finally(function () { b.classList.remove('loading'); });
  });
  window.addEventListener('beforeunload', function (e) { if (!leaving && changes().length) { e.preventDefault(); e.returnValue = ''; } });
})();
