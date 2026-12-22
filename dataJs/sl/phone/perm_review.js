/* User permissions: collect the switches that changed, show what the person gains and loses, save them together. */
(function () {
  'use strict';
  var root = document.querySelector('[data-pr]');
  if (!root) return;
  function q(s) { return root.querySelector(s); }
  var list = q('[data-pr-list]'), review = q('[data-pr-review]'), bar = q('[data-pr-bar]'), was = {}, base = +root.getAttribute('data-on'), saved = false;
  var sws = root.querySelectorAll('[data-pr-perm]');
  function on(sw) { return sw.getAttribute('aria-checked') === 'true'; }
  sws.forEach(function (sw) { was[sw.getAttribute('data-pr-perm')] = on(sw); });
  function changes() { return Array.prototype.filter.call(sws, function (sw) { return on(sw) !== was[sw.getAttribute('data-pr-perm')]; }); }
  function state(sw) { return on(sw) === (sw.getAttribute('data-role-on') === '1') ? 'inherit' : (on(sw) ? 'allow' : 'deny'); }
  function perms(n) { return n + (n === 1 ? ' permission' : ' permissions'); }
  function refresh() {
    var c = changes();
    bar.hidden = !c.length || !review.hidden;
    q('[data-pr-open]').textContent = 'Review ' + c.length + (c.length === 1 ? ' change' : ' changes');
    sws.forEach(function (sw) {
      var s = sw.parentNode.querySelector('[data-ph-state]');
      if (!s) return;
      if (!s.hasAttribute('data-old')) s.setAttribute('data-old', s.textContent);
      s.textContent = on(sw) !== was[sw.getAttribute('data-pr-perm')] ? 'Changed, not saved yet' : s.getAttribute('data-old');
    });
  }
  function fill(box, rows, icon, cls) {
    box.textContent = '';
    rows.forEach(function (sw) {
      var d = document.createElement('div'), m = document.createElement('span'), i = document.createElement('i'), t = document.createElement('span'), b = document.createElement('b'), s = document.createElement('small');
      d.className = 'v2-diff'; m.className = 'v2-dm ' + cls; i.className = 'ic ic-sm i-' + icon; i.setAttribute('aria-hidden', 'true'); m.appendChild(i);
      b.textContent = sw.getAttribute('aria-label');
      s.textContent = sw.getAttribute('data-mod') + (state(sw) === 'inherit' ? ' · same as the role' : ' · this person only');
      t.appendChild(b); t.appendChild(s); d.appendChild(m); d.appendChild(t); box.appendChild(d);
    });
    box.parentNode.hidden = !rows.length;
  }
  function show(r) {
    list.hidden = r; review.hidden = !r;
    refresh(); window.scrollTo(0, 0);
    if (r) q('.pr-h').focus({ preventScroll: true });
  }
  function err(m) { var e = q('[data-pr-err]'); e.textContent = m || ''; e.hidden = !m; }
  root.addEventListener('mx:switch', function (e) { if (e.target.hasAttribute('data-pr-perm')) refresh(); });
  q('[data-pr-open]').addEventListener('click', function () {
    var c = changes(), add = c.filter(on), del = c.filter(function (x) { return !on(x); });
    fill(q('[data-pr-add]'), add, 'plus', 'add'); fill(q('[data-pr-del]'), del, 'minus', 'del');
    q('[data-pr-now]').textContent = perms(base);
    q('[data-pr-after]').textContent = perms(base + add.length - del.length);
    q('[data-pr-kind]').textContent = Array.prototype.some.call(sws, function (sw) { return state(sw) !== 'inherit'; }) ? 'With own changes' : 'Exactly the role';
    err(''); show(true);
  });
  q('[data-pr-back]').addEventListener('click', function () { if (saved) { location.reload(); return; } show(false); });
  q('[data-pr-apply]').addEventListener('click', function () {
    var b = this, c = changes(), fd = new FormData();
    if (!c.length || b.disabled) return;
    fd.append('user_id', root.getAttribute('data-user'));
    c.forEach(function (sw) { fd.append('changes[' + sw.getAttribute('data-pr-perm') + ']', state(sw)); });
    b.disabled = true; b.classList.add('loading'); err('');
    SL.post('ajax/users/users_overrides_save_ajax.php', fd).then(function (j) {
      if (j.status !== 'success' && j.success !== true) { err(j.message || 'Not saved. Try again.'); b.disabled = false; return; }
      saved = true;
      c.forEach(function (sw) { was[sw.getAttribute('data-pr-perm')] = on(sw); });
      var t = new Date(), ok = q('[data-pr-ok]');
      ok.querySelector('span').textContent = 'Applied at ' + ('0' + t.getHours()).slice(-2) + ':' + ('0' + t.getMinutes()).slice(-2) + '.';
      ok.hidden = false; q('[data-pr-warn]').hidden = true; b.hidden = true; q('[data-pr-back]').textContent = 'Back to the permissions'; refresh();
    }).catch(function (e) { err((e && e.message) || 'Not saved: no connection. Try again.'); b.disabled = false; }).finally(function () { b.classList.remove('loading'); });
  });
  window.addEventListener('beforeunload', function (e) { if (!saved && changes().length) { e.preventDefault(); e.returnValue = ''; } });
})();
