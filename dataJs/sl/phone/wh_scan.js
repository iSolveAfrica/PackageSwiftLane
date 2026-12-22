/* Scanner of the warehouse phone screens (views/sl/phone/ScanHub.php, LoadCheck.php, Unload.php).
   A tap on [data-ws-cam] starts the camera where the browser can read barcodes itself (BarcodeDetector). Everywhere the
   number can be typed, or sent by a hand scanner, into [data-ws-code]. data-ws on <main>: find | load | unload. */
(function () {
  'use strict';
  var main = document.querySelector('main[data-ws]'); if (!main) return;
  var EP = 'ajax/sl/wh_scan_ajax.php', mode = main.getAttribute('data-ws'), live = mode !== 'find';
  var form = main.querySelector('[data-ws-form]'), input = main.querySelector('[data-ws-code]'), cam = main.querySelector('[data-ws-cam]');
  var text = cam && cam.querySelector('[data-ws-text]'), stream = null, video = null, timer = 0, busy = false, lastCode = '', lastAt = 0, starting = false;
  var esc = function (s) { var d = document.createElement('div'); d.textContent = s == null ? '' : String(s); return d.innerHTML.replace(/"/g, '&quot;'); };
  function buzz(ok) { if (navigator.vibrate) try { navigator.vibrate(ok ? 60 : [60, 60, 120]); } catch (e) {} }
  function say(t, cls) { if (!cam) return; cam.classList.remove('hit', 'miss'); if (cls) { void cam.offsetWidth; cam.classList.add(cls); } text.textContent = t; }

  /* ---- camera ---- */
  function stop(msg) {
    clearInterval(timer); timer = 0;
    if (stream) stream.getTracks().forEach(function (t) { t.stop(); });
    if (video) video.remove();
    stream = video = null;
    if (cam) { cam.classList.remove('live'); cam.setAttribute('aria-label', 'Start the camera'); }
    if (msg) say(msg);
  }
  function typeInstead(why) { say(why); showType(); }
  function showType() { var t = main.querySelector('[data-ws-typetab]'); if (t) t.click(); if (input) { input.focus(); input.select(); } }
  function start() {
    if (starting) return;
    if (!('BarcodeDetector' in window)) { typeInstead('This browser cannot read barcodes. Type the number or use a hand scanner.'); return; }
    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) { typeInstead('The camera needs a secure connection. Type the number instead.'); return; }
    starting = true; say('Starting the camera…');
    navigator.mediaDevices.getUserMedia({ video: { facingMode: { ideal: 'environment' } } }).then(function (s) {
      var d = new window.BarcodeDetector(), reading = false;
      stream = s; video = document.createElement('video'); video.playsInline = true; video.muted = true; video.srcObject = s;
      cam.insertBefore(video, cam.firstChild); cam.classList.add('live'); cam.setAttribute('aria-label', 'Stop the camera'); video.play();
      say('Hold the label inside the frame');
      timer = setInterval(function () {
        if (reading || busy || !video || video.readyState < 2) return; reading = true;
        d.detect(video).then(function (r) { var v = r.length ? String(r[0].rawValue || '').trim() : ''; if (v) read(v, true); }).catch(function () {}).finally(function () { reading = false; });
      }, 250);
    }).catch(function (e) { stop(); typeInstead(e && e.name === 'NotAllowedError' ? 'The camera is blocked for this app. Allow it in the browser, or type the number.' : 'The camera is not available. Type the number instead.'); }).finally(function () { starting = false; });
  }
  if (cam) cam.addEventListener('click', function () { if (stream) stop(cam.getAttribute('data-idle')); else start(); });
  addEventListener('pagehide', function () { stop(); });
  document.addEventListener('visibilitychange', function () { if (document.hidden && stream) stop(cam.getAttribute('data-idle')); });

  /* ---- one code ---- */
  function read(code, fromCam) {
    code = String(code).trim(); if (!code || busy) return;
    if (fromCam && code === lastCode && Date.now() - lastAt < 4000) return; /* the same label still in view */
    lastCode = code; lastAt = Date.now(); busy = true;
    var btn = form && form.querySelector('[type=submit]'); if (btn) btn.disabled = true;
    (live ? count(code) : find(code, fromCam)).catch(function (e) { SL.toast(e && /session/i.test(e.message || '') ? e.message : 'No connection. This scan was not saved: scan it again.', true); say('Not saved. Scan it again.', 'miss'); buzz(false); lastCode = ''; })
      .finally(function () { busy = false; lastAt = Date.now(); if (btn) btn.disabled = false; });
  }
  if (form) form.addEventListener('submit', function (e) { e.preventDefault(); if (!input.value.trim()) { SL.toast('Type a number first', true); input.focus(); return; } read(input.value, false); });

  /* ---- load and unload: every scan is saved at once, then the lists are read again ---- */
  function count(code) {
    var err = main.querySelector('[data-ws-err]');
    return SL.post(EP, { op: mode, t: main.getAttribute('data-ws-t'), id: main.getAttribute('data-ws-id'), code: code }).then(function (j) {
      buzz(j.success); say(j.success ? j.message : 'Not counted', j.success ? 'hit' : 'miss');
      err.hidden = !!j.success; err.querySelector('span').textContent = j.success ? '' : (j.message || 'Not saved');
      if (j.success) { if (input) input.value = ''; return refresh(); }
      if (input && document.activeElement === input) input.select();
    });
  }
  function refresh() {
    return fetch(location.href, { credentials: 'same-origin', headers: { 'X-Requested-With': 'fetch' } }).then(function (r) { return r.text(); }).then(function (t) {
      var d = new DOMParser().parseFromString(t, 'text/html'), a = main.querySelector('[data-ws-live]'), b = d.querySelector('[data-ws-live]');
      if (!a || !b) { location.reload(); return; }
      a.innerHTML = b.innerHTML;
      document.querySelectorAll('.v2-sheet[id]').forEach(function (s) { var n = d.getElementById(s.id); if (n && !s.classList.contains('on') && s.id !== 'sheet-more') s.innerHTML = n.innerHTML; });
    }).catch(function () {});
  }
  var rowId = 0;
  document.addEventListener('click', function (e) {
    var r = e.target.closest('[data-ws-row]');
    if (r) {
      rowId = r.getAttribute('data-ws-row');
      document.querySelector('[data-ws-rowid]').textContent = r.getAttribute('data-code');
      var dm = document.querySelector('[data-ws-damage]'); if (dm) { var bad = r.getAttribute('data-bad') === '1'; dm.setAttribute('data-on', bad ? 0 : 1); dm.textContent = bad ? 'It is not damaged' : 'Mark it damaged'; }
      SL.sheet('row', r); return;
    }
    var u = e.target.closest('[data-ws-undo]'), m = e.target.closest('[data-ws-damage]'); if (!u && !m) return;
    var b = u || m, data = { t: main.getAttribute('data-ws-t'), id: main.getAttribute('data-ws-id'), order: rowId };
    if (u) { data.op = 'undo'; data.what = u.getAttribute('data-ws-undo'); } else { data.op = 'damage'; data.on = m.getAttribute('data-on'); }
    b.disabled = true;
    SL.post(EP, data).then(function (j) { SL.toast(j.message || 'Saved', !j.success); SL.sheetClose(); if (j.success) { lastCode = ''; return refresh(); } })
      .catch(function () { SL.toast('No connection. Nothing was changed.', true); }).finally(function () { b.disabled = false; });
  });
  if (live) return;

  /* ---- scan hub ---- */
  var hits = main.querySelector('[data-ws-hits]'), miss = main.querySelector('[data-ws-miss]'), job = 'find';
  if (!hits) return;
  function card(r) {
    var acts = r.acts.slice(0, 4), first = r.canReceive && main.getAttribute('data-ws-receive') === '1';
    var h = '<section class="mx-card v2-next"><div class="v2-nh"><span class="mx-li"><i class="ic i-' + esc(r.icon) + '" aria-hidden="true"></i></span><span class="mx-rm"><b>' + esc(r.title) + '</b><small>' + esc(r.sub) + '</small></span><span class="sl-pill ' + esc(r.cls) + '">' + esc(r.pill) + '</span></div><div class="mx-two">';
    if (first) h += '<button type="button" class="mx-btn" data-ws-receivebtn="' + esc(r.code) + '">Receive</button>';
    acts.forEach(function (a, i) { h += '<a class="mx-btn' + (first || i ? ' sec' : '') + '" href="' + esc(a[1]) + '">' + esc(a[0]) + '</a>'; });
    return h + '</div></section>';
  }
  function find(code) {
    miss.hidden = true; hits.innerHTML = '';
    if (stream) say('Looking…');
    return SL.post(EP, { op: 'find', code: code }).then(function (j) {
      if (!j.success) { SL.toast(j.message || 'Not found', true); say(j.message || 'Not found', 'miss'); return; }
      buzz(j.found); say(j.found ? j.message : 'No parcel has this label', j.found ? 'hit' : 'miss');
      if (!j.found) {
        if (job === 'intake' && j.intake) { stop(); location.href = j.intake; return; }
        main.querySelector('[data-ws-misstext]').textContent = 'No parcel has the label ' + j.code + '.';
        var a = main.querySelector('[data-ws-intake]'); if (a && j.intake) a.href = j.intake;
        miss.hidden = false; return;
      }
      var r = j.rows[0], go = '';
      if (j.rows.length === 1) {
        if (job === 'hand') go = r.acts.filter(function (a) { return a[0] === 'Hand out'; }).map(function (a) { return a[1]; })[0] || '';
        if (job === 'intake' && r.kind === 'prealert') go = r.acts[0][1];
        if ((job === 'load' || job === 'unload') && r.load) go = (job === 'load' ? 'load_check.php' : 'unload.php') + '?id=' + r.load.id + '&t=' + r.mod;
      }
      if (go) { stop(); location.href = go; return; }
      if (job === 'hand') SL.toast(r.code + ' is not ready to hand out', true);
      if ((job === 'load' || job === 'unload') && !r.load) SL.toast(r.code + ' is not in a consolidation', true);
      hits.innerHTML = j.rows.map(card).join('');
      hits.scrollIntoView({ block: 'nearest' });
    });
  }
  main.addEventListener('click', function (e) {
    var b = e.target.closest('[data-ws-job]');
    if (b) {
      job = b.getAttribute('data-ws-job');
      main.querySelectorAll('[data-ws-job]').forEach(function (x) { x.setAttribute('aria-pressed', String(x === b)); });
      main.querySelector('[data-ws-jobtext]').textContent = b.getAttribute('data-text');
      var g = main.querySelector('[data-ws-jobgo]'), a = g.querySelector('a'), u = b.getAttribute('data-href');
      g.hidden = !u; if (u) { a.href = u; a.textContent = 'Open without scanning'; }
      lastCode = ''; return;
    }
    if (e.target.closest('[data-ws-totype]')) { showType(); return; }
    var r = e.target.closest('[data-ws-receivebtn]');
    if (r) {
      var f = document.querySelector('[data-ws-recv]'); f.elements.tracking.value = r.getAttribute('data-ws-receivebtn');
      f.querySelector('[data-ws-recvid]').textContent = r.getAttribute('data-ws-receivebtn'); SL.sheet('recv', r);
    }
  });
  var recv = document.querySelector('[data-ws-recv]');
  if (recv) recv.addEventListener('submit', function (e) {
    e.preventDefault(); var b = recv.querySelector('[type=submit]'), code = recv.elements.tracking.value; b.disabled = true;
    SL.post('ajax/sl/warehouse_ajax.php', { op: 'receive', tracking: code, bay: recv.elements.bay.value }).then(function (j) {
      SL.toast(j.message || 'Saved', !j.success); if (j.success) { SL.sheetClose(); lastCode = ''; return find(code); }
    }).catch(function () { SL.toast('No connection. Nothing was saved.', true); }).finally(function () { b.disabled = false; });
  });
  if (input && input.value) read(input.value, false);
})();
