/* Personal phone screens every role has: Signed-in devices (sessions.php) and Offline and sync (sync.php). */
(function () {
  'use strict';
  var SL = window.SL || {};

  /* ---- sessions.php: sign other devices out ---- */
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-pp-end]'); if (!b || b.disabled) return;
    var id = b.getAttribute('data-pp-end'), t = b.textContent;
    b.disabled = true; b.setAttribute('aria-busy', 'true'); b.textContent = 'Signing out…';
    SL.post('ajax/sl/sessions_ajax.php', id === 'others' ? { op: 'end_others' } : { op: 'end', id: id }).then(function (j) {
      if (!j.success) throw new Error(j.message || 'That did not work. Try again.');
      if (id !== 'others') SL.toast(j.message);
      location.replace('sessions.php?ended=' + (j.ended || 0));
    }).catch(function (x) { SL.toast(navigator.onLine ? x.message : 'No connection. Try again when you are back.', true); b.disabled = false; b.removeAttribute('aria-busy'); b.textContent = t; });
  });

  /* ---- sync.php ---- */
  var box = document.querySelector('[data-sync]'); if (!box) return;
  var $ = function (s) { return document.querySelector(s); };
  function read(k) { try { return JSON.parse(localStorage.getItem(k) || 'null'); } catch (e) { return null; } }
  function keys(re) { try { return Object.keys(localStorage).filter(function (k) { return re.test(k); }); } catch (e) { return []; } }
  function el(t, c, x) { var n = document.createElement(t); if (c) n.className = c; if (x !== undefined) n.textContent = x; return n; }
  function clock(t) { var d = new Date(t), h = ('0' + d.getHours()).slice(-2) + ':' + ('0' + d.getMinutes()).slice(-2); return d.toDateString() === new Date().toDateString() ? h : d.toLocaleDateString(undefined, { day: 'numeric', month: 'short' }) + ', ' + h; }
  function plural(n, a, b) { return n + ' ' + (n === 1 ? a : b); }
  function row(icon, t, s, href) {
    var r = el(href ? 'a' : 'div', 'mx-row'), l = el('span', 'mx-li'), i = el('i', 'ic i-' + icon), m = el('span', 'mx-rm'); if (href) r.href = href;
    i.setAttribute('aria-hidden', 'true'); l.appendChild(i); m.appendChild(el('b', '', t)); m.appendChild(el('small', '', s)); r.appendChild(l); r.appendChild(m); return r;
  }
  function files() {
    if (!window.caches) return Promise.resolve([]);
    return caches.keys().then(function (ns) { ns = ns.filter(function (n) { return n.indexOf('swiftlane-') === 0; }); return Promise.all(ns.map(function (n) { return caches.open(n).then(function (c) { return c.keys().then(function (ks) { return ks.map(function (k) { return { c: c, k: k }; }); }); }); })); }).then(function (a) { return [].concat.apply([], a); }).catch(function () { return []; });
  }
  /* what "Clear this phone" removes; the look, text size, pinned pages and the privacy lock are choices and stay */
  var DRAFT = /^sl\.draft\./, SEEN = /^(sl-ds-|sl-sm-.*-recent$|sl-ca-recent$)/;
  function paint() {
    var dr = keys(DRAFT).map(function (k) { var d = read(k); return d && d.v && !d.sent ? { k: k, d: d } : null; }).filter(Boolean).sort(function (a, b) { return b.d.at - a.d.at; });
    var list = $('[data-sy-list]'), db = $('[data-sy-drafts]'), n = dr.length; list.textContent = ''; db.textContent = '';
    dr.forEach(function (x) {
      var safe = /^[a-z0-9_\-]+\.php(\?[^#]*)?$/i.test(x.d.page || '') ? x.d.page : '', r = el('div', 'mx-row'), a = row('edit', x.d.title || 'Draft', plural(Object.keys(x.d.v).length, 'change', 'changes') + ' · kept ' + clock(x.d.at), safe || null);
      a.style.cssText = 'flex:1;padding:0;border:0;min-width:0'; r.appendChild(a);
      var b = el('button', 'mx-lnk', 'Remove'); b.type = 'button'; b.setAttribute('aria-label', 'Remove the draft of ' + (x.d.title || 'this page'));
      b.addEventListener('click', function () { try { localStorage.removeItem(x.k); } catch (e) {} paint(); SL.toast('Draft removed'); }); r.appendChild(b); db.appendChild(r);
    });
    $('[data-sy-drafts-box]').hidden = !n; $('[data-sy-wait]').textContent = n; $('[data-sy-wait-t]').textContent = n === 1 ? 'draft to finish' : 'drafts to finish';
    if (n) list.appendChild(row('edit', plural(n, 'draft', 'drafts'), 'Kept for seven days, or until you save or discard'));
    var rt = read('sl.rider.route');
    if (rt && rt.at) { n++; list.appendChild(row('route', 'Copy of today’s route', 'From ' + clock(rt.at) + ' · readable without a connection')); }
    var seen = keys(SEEN).reduce(function (s, k) { var v = read(k); return s + (Array.isArray(v) ? v.length : 0); }, 0);
    if (seen) { n += seen; list.appendChild(row('search', plural(seen, 'recent search or page', 'recent searches and pages'), 'So you can open them again quickly')); }
    files().then(function (f) {
      if (f.length) { n += f.length; list.appendChild(row('download', plural(f.length, 'app file', 'app files'), 'Pictures and styles, so screens open faster. No personal data')); }
      $('[data-sy-size]').textContent = n; $('[data-sy-size-t]').textContent = n === 1 ? 'thing saved' : 'things saved';
      $('[data-sy-none]').hidden = n > 0; list.hidden = !n; $('[data-sy-open]').disabled = !n;
    });
  }
  function net(t, s) { $('[data-sy-net]').textContent = t; $('[data-sy-net-t]').textContent = s; }
  addEventListener('offline', function () { net('No connection', 'What is on this phone stays readable. Changes wait until you are back.'); });
  addEventListener('online', function () { net('Back online', 'Check now to be sure the server answers.'); });
  $('[data-sy-net]').textContent = 'Connected at ' + clock(Date.now());
  if (!navigator.onLine) net('No connection', 'What is on this phone stays readable. Changes wait until you are back.');
  $('[data-sy-check]').addEventListener('click', function () {
    var b = this; if (b.disabled) return; b.disabled = true; b.setAttribute('aria-busy', 'true'); b.textContent = 'Checking the server…';
    var t0 = Date.now();
    fetch('sync.php?check=1', { credentials: 'same-origin', cache: 'no-store', headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json' } }).then(function (r) {
      if (r.redirected && /login\.php/.test(r.url) || r.status === 401) { location.href = 'login.php?expired=1&next=sync.php'; throw new Error('out'); }
      if (!r.ok) throw new Error('bad'); return r.json();
    }).then(function (j) { if (!j.success) throw new Error('bad'); var ms = Date.now() - t0; net('Connected at ' + clock(Date.now()), 'The server answered in ' + (ms < 1000 ? 'less than a second.' : Math.round(ms / 1000) + ' seconds.')); })
      .catch(function (x) { if (x.message !== 'out') net('The server did not answer', navigator.onLine ? 'Your phone is connected, but Swift Lane did not reply. Try again in a moment.' : 'There is no connection right now.'); })
      .finally(function () { b.disabled = false; b.removeAttribute('aria-busy'); b.textContent = 'Check now'; });
  });
  $('[data-sy-clear]').addEventListener('click', function () {
    keys(DRAFT).concat(keys(SEEN), keys(/^sl\.rider\.route$/)).forEach(function (k) { try { localStorage.removeItem(k); } catch (e) {} });
    /* the "no connection" page and its picture stay: without them the app could not say that it is offline */
    files().then(function (f) { return Promise.all(f.filter(function (x) { return !/offline\.html|-192\.png/.test(x.k.url); }).map(function (x) { return x.c.delete(x.k); })); }).then(function () { SL.sheetClose(); paint(); SL.toast('This phone is cleared'); });
  });
  paint();
})();

/* switch_workspace.php: ask before viewing the app as someone else */
(function () {
  'use strict';
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-va]'); if (!b) return;
    var who = b.getAttribute('data-va-who'), h = document.querySelector('#sheet-viewas .v2-shh b');
    if (h) h.textContent = 'View as ' + who + '?';
    document.querySelector('[data-va-text]').textContent = 'You will see the app as ' + who + ' (' + b.getAttribute('data-va-role') + ') until you go back. Forms you have started stay with your own account.';
    var g = document.querySelector('[data-va-go]'); g.href = 'view_as.php?id=' + (+b.getAttribute('data-va')); g.textContent = 'View as ' + who.split(' ')[0];
    window.SL.sheet('viewas', b);
  });
})();
