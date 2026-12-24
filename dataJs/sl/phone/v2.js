/* Phone design, version 2 (helpers/sl_phone.php): bottom sheets, dark mode, comfort settings, connection strip.
   Saved on this phone only: sl-pf-ts (text size), sl-pf-mo (movement), sl-pf-gl (outdoor contrast). */
(function () {
  'use strict';
  var app = document.getElementById('sl-app'), root = document.documentElement, SL = window.SL || {};
  if (!app) return;
  var open = null, opener = null, pushed = false;
  function pf(k, v) { try { if (v === undefined) return localStorage.getItem('sl-pf-' + k) || ''; localStorage.setItem('sl-pf-' + k, v); } catch (e) {} return v || ''; }

  /* ---- bottom sheets ---- */
  function back(on) { app.querySelectorAll(':scope > :not(.v2-sheet):not(.v2-scrim):not(script)').forEach(function (e) { e.inert = on; }); }
  function show(id, from) {
    var s = document.getElementById('sheet-' + id); if (!s) return;
    if (open) hide(true);
    open = s; opener = from || document.activeElement;
    s.inert = false; s.classList.add('on'); app.querySelector('.v2-scrim').classList.add('on'); back(true);
    s.focus({ preventScroll: true });
    if (!pushed) { try { history.pushState({ v2Sheet: 1 }, ''); pushed = true; } catch (e) {} }
    s.dispatchEvent(new CustomEvent('v2:open', { bubbles: true, detail: { from: from } }));
  }
  function hide(keep) {
    if (!open) return;
    var s = open; open = null;
    s.classList.remove('on'); s.inert = true; app.querySelector('.v2-scrim').classList.remove('on'); back(false);
    if (opener && opener.focus) opener.focus({ preventScroll: true });
    if (!keep && pushed) { pushed = false; history.back(); }
  }
  addEventListener('popstate', function () { if (open) { pushed = false; hide(true); } });
  document.addEventListener('keydown', function (e) {
    if (!open) return;
    if (e.key === 'Escape') { e.preventDefault(); hide(); return; }
    if (e.key !== 'Tab') return;
    var f = Array.prototype.filter.call(open.querySelectorAll('a[href],button,input,select,textarea,[tabindex="0"]'), function (x) { return !x.disabled && x.offsetParent; });
    if (!f.length) return;
    if (e.shiftKey && (document.activeElement === f[0] || document.activeElement === open)) { e.preventDefault(); f[f.length - 1].focus(); }
    else if (!e.shiftKey && document.activeElement === f[f.length - 1]) { e.preventDefault(); f[0].focus(); }
  });
  document.addEventListener('click', function (e) {
    var t = e.target.closest('[data-sheet]'); if (t) { e.preventDefault(); show(t.getAttribute('data-sheet'), t); return; }
    if (e.target.closest('[data-sheet-close]')) { hide(); return; }
    /* a link inside a sheet: leave the page without the extra history step */
    var a = open && e.target.closest('a[href]');
    if (a && open.contains(a) && pushed && !a.target && a.origin === location.origin && !e.metaKey && !e.ctrlKey && !a.hasAttribute('download')) { e.preventDefault(); var to = a.href; pushed = false; open.classList.remove('on'); open = null; location.replace(to); }
  });
  SL.sheet = show; SL.sheetClose = function () { hide(); }; window.SL = SL;

  /* ---- dark mode ---- */
  function theme() {
    var dark = root.classList.contains('sl-dark'), v = ''; try { v = localStorage.getItem('sl.theme') || 'light'; } catch (e) {}
    document.querySelectorAll('[data-v2-theme]').forEach(function (b) { b.setAttribute('aria-checked', String(dark)); var w = b.querySelector('.mx-sw'); if (w) w.classList.toggle('on', dark); });
    document.querySelectorAll('[data-v2-theme-label]').forEach(function (b) { b.textContent = v === 'auto' ? 'Matching this device' : (dark ? 'On for every screen' : 'Off'); });
    document.querySelectorAll('[data-v2-theme-set]').forEach(function (b) { var on = b.getAttribute('data-v2-theme-set') === v; b.classList.toggle('on', on); b.setAttribute('aria-checked', String(on)); });
  }
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-v2-theme]'), c = e.target.closest('[data-v2-theme-set]');
    if (!b && !c) return;
    if (SL.theme) SL.theme(c ? c.getAttribute('data-v2-theme-set') : (root.classList.contains('sl-dark') ? 'light' : 'dark'));
    setTimeout(theme, 60);
  });
  new MutationObserver(theme).observe(root, { attributes: true, attributeFilter: ['class'] }); theme();
  // "Match device" follows the device while the screen is open, not only at the next one
  var night = window.matchMedia ? matchMedia('(prefers-color-scheme: dark)') : null;
  if (night && night.addEventListener) night.addEventListener('change', function () {
    var v = ''; try { v = localStorage.getItem('sl.theme'); } catch (e) {} if (v !== 'auto' || root.classList.contains('sl-shield')) return;
    var a = document.getElementById('sl-app'); root.classList.toggle('sl-dark', night.matches); if (a && !a.hasAttribute('data-force-dark')) a.classList.toggle('dk', night.matches);
  });

  /* ---- text size, movement, outdoor contrast: <button data-v2-pref="ts" data-val="130">, data-val="toggle" ---- */
  function comfort() {
    var t = pf('ts') || '100';
    app.classList.remove('tsx', 'ts130', 'ts160', 'ts200'); if (t !== '100') app.classList.add('tsx', 'ts' + t);
    app.classList.toggle('mo-off', pf('mo') === 'off'); app.classList.toggle('glare', pf('gl') === 'on');
    document.querySelectorAll('[data-v2-pref]').forEach(function (b) {
      var k = b.getAttribute('data-v2-pref'), v = b.getAttribute('data-val'), cur = pf(k) || { ts: '100', mo: 'on', gl: 'off' }[k], on = v === 'toggle' ? cur === 'on' : cur === v;
      b.setAttribute('aria-checked', String(on)); var w = b.querySelector('.mx-sw'); if (w) w.classList.toggle('on', on); else b.classList.toggle('on', on);
    });
  }
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-v2-pref]'); if (!b) return;
    var k = b.getAttribute('data-v2-pref'), v = b.getAttribute('data-val');
    if (v === 'toggle') v = (pf(k) || { mo: 'on', gl: 'off' }[k]) === 'on' ? 'off' : 'on';
    pf(k, v); comfort();
  });
  comfort();

  /* ---- connection ---- */
  function net() { app.classList.toggle('net-bad', !navigator.onLine); app.classList.toggle('net-off', !navigator.onLine); }
  addEventListener('online', function () { net(); if (SL.toast) SL.toast('Back online'); }); addEventListener('offline', net); net();
  document.addEventListener('click', function (e) { if (e.target.closest('[data-v2-retry]')) location.reload(); });

  /* ---- tabs inside a page: <div class="mx-seg" role="tablist" data-v2-tabs> <button role="tab" aria-controls="id"> ---- */
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-v2-tabs] [role="tab"][aria-controls]'); if (!b) return;
    b.closest('[data-v2-tabs]').querySelectorAll('[role="tab"]').forEach(function (x) { var on = x === b, p = document.getElementById(x.getAttribute('aria-controls')); x.classList.toggle('on', on); x.setAttribute('aria-selected', String(on)); if (p) p.hidden = !on; });
  });
  document.addEventListener('keydown', function (e) {
    var b = e.target.closest && e.target.closest('[role="tablist"] [role="tab"]'); if (!b || (e.key !== 'ArrowRight' && e.key !== 'ArrowLeft')) return;
    var all = Array.prototype.slice.call(b.closest('[role="tablist"]').querySelectorAll('[role="tab"]')), n = all[(all.indexOf(b) + (e.key === 'ArrowRight' ? 1 : all.length - 1)) % all.length]; n.focus(); e.preventDefault();
  });

  /* ---- filter a list as you type: <input data-v2-filter="#list" data-v2-none="#empty">; rows are [data-v2-item] ---- */
  document.addEventListener('input', function (e) {
    var q = e.target.closest('[data-v2-filter]'); if (!q) return;
    var t = q.value.trim().toLowerCase(), n = 0, box = document.querySelector(q.getAttribute('data-v2-filter')), none = document.querySelector(q.getAttribute('data-v2-none') || '#v2-nothing');
    if (!box) return;
    box.querySelectorAll('[data-v2-item]').forEach(function (r) { var m = !t || (r.getAttribute('data-v2-item') + ' ' + r.textContent).toLowerCase().indexOf(t) >= 0; r.hidden = !m; if (m) n++; });
    if (none) none.hidden = n > 0;
  });

  /* ---- keep the lit segment in view ---- */
  document.querySelectorAll('.mx-seg').forEach(function (s) { var on = s.querySelector('.on'); if (on && on.offsetLeft + on.offsetWidth > s.clientWidth) s.scrollLeft = on.offsetLeft - 24; });
})();

/* Several file fields share one name and the server looks at the first slot only: an unused field must not go first and hide the rest. */
document.addEventListener('formdata', function (e) {
  var f = e.target; if (!f || !f.querySelectorAll) return;
  var names = new Set(Array.prototype.map.call(f.querySelectorAll('input[type="file"][name]'), function (i) { return i.name; }));
  names.forEach(function (n) { var got = e.formData.getAll(n).filter(function (x) { return x && x.name; }); if (!got.length) return; e.formData.delete(n); got.forEach(function (x) { e.formData.append(n, x); }); });
}, true);

/* A tapped tab answers at once: it lights up and a thin line runs along the top until the next screen arrives. */
(function () {
  'use strict';
  var bar = null, was = null, timer = 0;
  function reset() { clearTimeout(timer); if (bar) { bar.remove(); bar = null; } if (was) { was.now.classList.remove('on'); if (was.old) was.old.classList.add('on'); was = null; } }
  document.addEventListener('click', function (e) {
    var a = e.target.closest && e.target.closest('.mx-tab a[href]');
    if (!a || e.defaultPrevented || e.button || e.metaKey || e.ctrlKey || e.shiftKey || a.target === '_blank' || a.getAttribute('href').charAt(0) === '#') return;
    reset();
    var old = document.querySelector('.mx-tab a.on');
    if (old !== a) { if (old) old.classList.remove('on'); a.classList.add('on'); was = { old: old, now: a }; }
    bar = document.createElement('div'); bar.className = 'v2-go'; bar.setAttribute('aria-hidden', 'true'); document.body.appendChild(bar);
    timer = setTimeout(reset, 15000); /* the page never came: back to how it was */
  });
  window.addEventListener('pageshow', function (e) { if (e.persisted) reset(); });
})();

/* Mr. GEE steps aside while the page goes down and comes back when it goes up (phone-ai.css). */
(function () {
  'use strict';
  var last = 0, el = null;
  document.addEventListener('scroll', function (e) {
    var t = e.target === document ? document.scrollingElement : e.target;
    if (!t || !(t === document.scrollingElement || t.matches('.mx-body,main'))) return;
    var y = t.scrollTop; if (t !== el) { el = t; last = 0; }
    if (Math.abs(y - last) < 8) return;
    document.body.classList.toggle('gee-off', y > last && y > 40); last = y;
  }, { capture: true, passive: true });
})();
