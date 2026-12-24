/* Activity monitor tracker (views/sl/inc/hm_tracker.php, every page). See helpers/heatmap.php.
   Records the real page with rrweb for a share of the visits (every typed value masked), and for everyone in plain words what the person does:
   pages, clicks and taps (with the button / link / field they hit), form steps, scroll depth, idle, away, back,
   leave, page errors. Sends to ajax/sl/hm_collect.php every few seconds and when the page closes. */
(function () {
  var C = window.SL_HM; if (!C || !C.url || !C.tok || window.__slHm) return; window.__slHm = 1;
  function hex() { var a = new Uint8Array(16); (window.crypto || window.msCrypto).getRandomValues(a); return Array.prototype.map.call(a, function (b) { return ('0' + b.toString(16)).slice(-2); }).join(''); }
  function store(s, k, make) { try { var v = s.getItem(k); if (!v) { v = make(); s.setItem(k, v); } return v; } catch (e) { return make(); } }
  var SID = store(sessionStorage, 'hm.sid', hex), VIS = store(localStorage, 'hm.vis', hex), PV = hex();
  var t0 = Date.now(), seq = 0, rr = [], ev = [], sentFirst = false, rrBytes = 0;
  var IDLE_MS = (C.idle || 60) * 1000;

  /* ---------- time on the page: active / idle / away ---------- */
  var state = document.hidden ? 'hidden' : 'active', since = Date.now(), lastAct = Date.now();
  var ms = { active: 0, idle: 0, hidden: 0 };
  function setState(s) { var n = Date.now(); ms[state] += n - since; since = n; state = s; }
  function totals() { var o = { active: ms.active, idle: ms.idle, hidden: ms.hidden }; o[state] += Date.now() - since; return o; }
  function dur(m) { var s = Math.round(m / 1000); return s < 60 ? s + ' s' : s < 3600 ? Math.floor(s / 60) + ' min' + (s % 60 ? ' ' + s % 60 + ' s' : '') : Math.floor(s / 3600) + ' h ' + Math.floor(s % 3600 / 60) + ' min'; }
  function push(type, label, extra) {
    var e = { t: Date.now(), ms: Date.now() - t0, type: type, label: String(label || '').slice(0, 250) };
    if (extra) for (var k in extra) e[k] = extra[k];
    ev.push(e); if (ev.length > 250) ev.shift();
  }
  function activity() {
    var n = Date.now();
    if (state === 'idle') { var gone = n - lastAct; setState('active'); push('active', 'Active again after ' + dur(gone) + ' idle'); }
    lastAct = n;
  }
  ['pointerdown', 'pointermove', 'keydown', 'wheel', 'touchstart', 'scroll'].forEach(function (k) { addEventListener(k, activity, { passive: true, capture: true }); });
  setInterval(function () {
    if (state === 'active' && Date.now() - lastAct > IDLE_MS) { setState('idle'); push('idle', 'Went idle (no mouse, typing or scrolling for ' + dur(IDLE_MS) + ')'); }
  }, 2000);
  var hiddenAt = 0;
  document.addEventListener('visibilitychange', function () {
    if (document.hidden) { hiddenAt = Date.now(); setState('hidden'); push('hidden', 'Switched to another tab or app'); flush(false, true); }
    else { setState('active'); lastAct = Date.now(); push('visible', 'Came back to the page' + (hiddenAt ? ' after ' + dur(Date.now() - hiddenAt) : '')); flush(); }
  });

  /* ---------- what they clicked, in words ---------- */
  function txt(el) {
    if (!el) return '';
    var t = el.getAttribute && (el.getAttribute('aria-label') || el.getAttribute('title'));
    if (!t && el.tagName === 'INPUT' && /^(submit|button)$/i.test(el.type)) t = el.value;
    if (!t) t = (el.innerText || el.textContent || '').replace(/\s+/g, ' ').trim();
    if (!t && el.querySelector) { var i = el.querySelector('img[alt],[aria-label]'); if (i) t = i.getAttribute('alt') || i.getAttribute('aria-label'); }
    if (!t && el.getAttribute) t = el.getAttribute('placeholder') || el.getAttribute('name') || el.getAttribute('alt') || '';
    t = String(t || '').trim(); return t.length > 60 ? t.slice(0, 57) + '…' : t;
  }
  function fieldName(el) {
    var l = el.id && document.querySelector('label[for="' + (window.CSS && CSS.escape ? CSS.escape(el.id) : el.id) + '"]');
    if (!l) l = el.closest('label');
    var n = (l && l.textContent.replace(/\s+/g, ' ').trim()) || el.getAttribute('aria-label') || el.getAttribute('placeholder') || el.name || el.type || 'field';
    return n.length > 50 ? n.slice(0, 47) + '…' : n;
  }
  function kind(el) {
    var tg = el.tagName, r = el.getAttribute('role');
    if (tg === 'A') return 'link';
    if (tg === 'BUTTON' || r === 'button' || (tg === 'INPUT' && /^(submit|button|reset)$/i.test(el.type))) return 'button';
    if (r === 'tab') return 'tab'; if (tg === 'SUMMARY') return 'section toggle'; if (r === 'menuitem') return 'menu item';
    if (tg === 'SELECT') return 'list'; if (tg === 'INPUT' || tg === 'TEXTAREA') return /^(checkbox|radio)$/i.test(el.type) ? el.type : 'field';
    if (tg === 'LABEL') return 'option'; if (tg === 'TR') return 'table row'; if (tg === 'IMG') return 'image';
    return '';
  }
  function path(el) {
    var out = [];
    for (var n = el, i = 0; n && n.nodeType === 1 && i < 5; n = n.parentElement, i++) {
      var s = n.tagName.toLowerCase();
      if (n.id && !/\d{3,}/.test(n.id)) { out.unshift(s + '#' + n.id); break; }
      var c = (n.getAttribute('class') || '').split(/\s+/).filter(function (x) { return x && !/^(on|is-|active|hover|sel|open|loading)/.test(x); }).slice(0, 2);
      if (c.length) s += '.' + c.join('.');
      out.unshift(s);
    }
    return out.join(' > ').slice(0, 250);
  }
  var lastClicks = [];
  addEventListener('click', function (e) {
    var raw = e.target && e.target.nodeType === 1 ? e.target : e.target && e.target.parentElement; if (!raw) return;
    var el = raw.closest('a,button,[role=button],[role=tab],[role=menuitem],summary,input,select,textarea,label,[data-sl-action],[data-sl-open],tr[onclick],[onclick]') || raw;
    var k = kind(el), t = txt(el), tap = e.pointerType === 'touch' || (e.sourceCapabilities && e.sourceCapabilities.firesTouchEvents);
    var verb = tap ? 'Tapped' : 'Clicked', label;
    if (k === 'link') { var h = el.getAttribute('href') || ''; label = verb + ' link “' + (t || h) + '”' + (h && h.charAt(0) !== '#' && !/^javascript:/i.test(h) ? ' → ' + h.replace(location.origin, '').slice(0, 80) : ''); }
    else if (k === 'field' || k === 'checkbox' || k === 'radio' || k === 'list') label = verb + ' ' + (k === 'field' ? 'into' : 'the') + ' “' + fieldName(el) + '” ' + k;
    else if (k) label = verb + ' ' + k + ' “' + (t || '(no text)') + '”';
    else label = verb + (t ? ' on “' + t + '”' : ' on the page') + ' (not a button or link)';
    var n = Date.now(), x = Math.round(e.pageX), y = Math.round(e.pageY);
    lastClicks = lastClicks.filter(function (c) { return n - c.t < 800 && Math.abs(c.x - x) < 40 && Math.abs(c.y - y) < 40; }); lastClicks.push({ t: n, x: x, y: y });
    var r = el.getBoundingClientRect ? el.getBoundingClientRect() : null;
    var extra = { x: x, y: y, vw: innerWidth, dh: document.documentElement.scrollHeight, target: path(el),
      px: r && r.width ? Math.round(100 * (e.clientX - r.left) / r.width) : null, py: r && r.height ? Math.round(100 * (e.clientY - r.top) / r.height) : null };
    if (lastClicks.length >= 3) { push('rage', 'Clicked repeatedly (' + lastClicks.length + '×) on “' + (t || k || 'the page') + '”: looks frustrated', extra); lastClicks = []; }
    else push(!k ? 'dead' : tap ? 'tap' : 'click', label, extra);
  }, true);
  var typed = {};
  addEventListener('input', function (e) {
    var el = e.target; if (!el || !/^(INPUT|TEXTAREA)$/.test(el.tagName) || /^(checkbox|radio)$/i.test(el.type)) return;
    var key = path(el) + fieldName(el); if (typed[key]) return; typed[key] = 1;
    push('input', 'Typed in “' + fieldName(el) + '”' + (/password/i.test(el.type) ? ' (password, hidden)' : ' (what they typed is hidden)'), { target: path(el) });
  }, true);
  addEventListener('change', function (e) {
    var el = e.target; if (!el) return;
    if (el.tagName === 'SELECT') push('change', 'Chose “' + ((el.options[el.selectedIndex] || {}).text || '').trim().slice(0, 60) + '” in “' + fieldName(el) + '”', { target: path(el) });
    else if (/^(checkbox|radio)$/i.test(el.type)) push('change', (el.checked ? 'Ticked' : 'Unticked') + ' “' + fieldName(el) + '”', { target: path(el) });
    else if (el.type === 'file') push('change', 'Attached ' + (el.files ? el.files.length : 1) + ' file(s) in “' + fieldName(el) + '”', { target: path(el) });
  }, true);
  addEventListener('submit', function (e) {
    var f = e.target, b = f.querySelector('[type=submit],button:not([type=button])'), h = f.querySelector('h1,h2,h3,legend');
    push('submit', 'Submitted the form “' + (txt(b) || (h && txt(h)) || f.getAttribute('aria-label') || f.id || 'form') + '”', { target: path(f) });
    flush();
  }, true);
  addEventListener('copy', function () { push('copy', 'Copied text from the page'); }, true);
  var depth = 0;
  function scrollDepth() {
    var d = document.documentElement, h = Math.max(d.scrollHeight, 1), v = Math.round(100 * Math.min(1, (scrollY + innerHeight) / h));
    [25, 50, 75, 100].forEach(function (m) { if (v >= m && depth < m) { depth = m; push('scroll', m === 100 ? 'Scrolled to the bottom of the page' : 'Scrolled ' + m + '% down the page'); } });
    return v;
  }
  var maxScroll = 0, st = null;
  addEventListener('scroll', function () { clearTimeout(st); st = setTimeout(function () { maxScroll = Math.max(maxScroll, scrollDepth()); }, 250); }, { passive: true });
  addEventListener('error', function (e) { if (e && e.message) push('error', 'Page error: ' + String(e.message).slice(0, 180)); });
  var rz = null; addEventListener('resize', function () { clearTimeout(rz); rz = setTimeout(function () { push('resize', 'Resized the window to ' + innerWidth + ' × ' + innerHeight); }, 600); });

  /* ---------- sending ---------- */
  function body(bye) {
    var o = { tok: C.tok, sid: SID, vis: VIS, pv: PV, seq: 0, ev: ev.splice(0), rr: [], bye: !!bye };
    if (rr.length) { o.rr = rr.splice(0); o.seq = ++seq; rrBytes = 0; }
    var tt = totals(), d = document.documentElement;
    o.st = { state: bye ? 'hidden' : state, active_ms: tt.active, idle_ms: tt.idle, hidden_ms: tt.hidden, scroll: Math.max(maxScroll, scrollDepth()), dh: d.scrollHeight, title: document.title };
    if (!sentFirst) { sentFirst = true; o.first = { url: location.href, title: document.title, vw: innerWidth, vh: innerHeight, dw: d.scrollWidth, dh: d.scrollHeight, ref: document.referrer, scr: screen.width + 'x' + screen.height }; }
    return o;
  }
  /* gzip before upload where the browser can; not while the page is closing (compressing would finish too late) */
  function pack(j, now) {
    if (now || j.length < 2000 || !window.CompressionStream || !window.Response) return Promise.resolve(j);
    try { return new Response(new Blob([j]).stream().pipeThrough(new CompressionStream('gzip'))).blob().catch(function () { return j; }); } catch (e) { return Promise.resolve(j); }
  }
  var busy = false, lastSent = 0;
  function flush(bye, beacon) {
    if (busy && !bye && !beacon) return;
    var o = body(bye), j = JSON.stringify(o); lastSent = Date.now();
    if ((bye || beacon) && navigator.sendBeacon && j.length < 60000) { if (navigator.sendBeacon(C.url, new Blob([j], { type: 'text/plain' }))) return; }
    busy = true;
    pack(j, bye || beacon).then(function (b) { return fetch(C.url, { method: 'POST', body: b, keepalive: (b.size || b.length) < 60000, credentials: 'same-origin', headers: { 'Content-Type': 'text/plain' } }); })
      .then(function (r) { if (r.status === 403) return stop(); if (r.ok) return r.json().then(function (a) { if (a && a.rec) loadRec(); }).catch(function () {}); }).catch(function () { if (o.rr.length && rr.length < 5000) { rr = o.rr.concat(rr); seq--; } ev = o.ev.concat(ev); })
      .then(function () { busy = false; });
  }
  var timer = setInterval(function () { if (rr.length || ev.length || Date.now() - lastSent > 15000) flush(); }, C.every || 4000);
  function stop() { clearInterval(timer); if (stopRec) try { stopRec(); } catch (e) {} }
  addEventListener('pagehide', function () {
    var tt = totals(); push('leave', 'Left the page after ' + dur(Date.now() - t0) + ' (active ' + dur(tt.active) + ')'); flush(true, true);
  });
  push('view', 'Opened “' + (document.title || location.pathname) + '”' + (document.referrer && document.referrer.indexOf(location.host) === -1 ? ' (came from ' + document.referrer.replace(/^https?:\/\//, '').slice(0, 60) + ')' : ''), { vw: innerWidth, dh: document.documentElement.scrollHeight });

  /* ---------- the recording of the real page (rrweb) ---------- */
  var stopRec = null;
  function startRec() {
    var R = window.rrwebRecord, rec = R && (R.record || (R.default && R.default.record) || (typeof R === 'function' ? R : null));
    if (!rec) return;
    try {
      stopRec = rec({
        emit: function (e) { rr.push(e); rrBytes += 1; if (rr.length > 600) flush(); },
        maskAllInputs: true, maskInputOptions: { password: true }, blockClass: 'hm-block', maskTextClass: 'hm-mask', maskTextSelector: '[contenteditable=""],[contenteditable="true"]', ignoreClass: 'hm-ignore',
        checkoutEveryNms: 300000, // a fresh full picture every 5 minutes (a viewer always reads from the first one)
        sampling: { mousemove: 80, scroll: 150, input: 'last', media: 800 }, inlineStylesheet: false, /* the player loads the site's own CSS by address */ collectFonts: false, recordCanvas: false
      });
    } catch (e) { stopRec = null; }
  }
  var recAsked = false;
  function loadRec() {
    if (C.rec === false || recAsked) return; recAsked = true;
    var s = document.createElement('script'); s.src = C.lib; s.async = true; s.onload = startRec; document.head.appendChild(s);
  }
  // the visit id is random, so its first digits pick a steady share: a whole visit is recorded or none of it
  if (parseInt(SID.slice(0, 8), 16) / 4294967296 * 100 < (C.rate === undefined ? 100 : C.rate)) loadRec();
})();
