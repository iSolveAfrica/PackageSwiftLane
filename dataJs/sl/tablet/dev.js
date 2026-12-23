/* Mr. GEE and the developer side on a tablet (views/sl/tablet/_dev.php). What the phone scripts already do stays with them;
   this file adds what only the wide screens have. Text from the server is set with textContent. */
(function () {
  'use strict';
  var SL = window.SL || {}, app = document.getElementById('sl-app');
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var all = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
  function make(tag, cls, text) { var e = document.createElement(tag); if (cls) e.className = cls; if (text != null) e.textContent = text; return e; }
  function icon(n, small) { var i = make('i', 'ic i-' + n + (small ? ' ic-sm' : '')); i.setAttribute('aria-hidden', 'true'); return i; }

  /* a search box that narrows the rows already on the screen: data-dv-find="#rows" */
  document.addEventListener('input', function (e) {
    var f = e.target.closest && e.target.closest('[data-dv-find]'), box = f && $(f.getAttribute('data-dv-find')); if (!box) return;
    var q = f.value.trim().toLowerCase(), n = 0;
    all('.lr', box).forEach(function (r) { var hit = !q || (r.textContent + ' ' + (r.getAttribute('data-words') || '')).toLowerCase().indexOf(q) >= 0; r.hidden = !hit; if (hit) n++; });
    all('[data-dv-group]', box).forEach(function (g) { g.hidden = !$('.lr:not([hidden])', g); });
    var none = $('[data-dv-none]', box); if (none) none.hidden = n > 0;
  });

  /* ---- Mr. GEE: each answer has his picture and a copy button; the chosen one shows its sources beside the chat ---- */
  var ak = $('.ge-m #ak'), th = ak && $('#ak-th');
  if (th) {
    var mark = function () { var p = $('.ge-s [data-pick]'), id = p && p.getAttribute('data-pick'); all('.mx-msg.ai', th).forEach(function (m) { m.classList.toggle('on', !!id && m.getAttribute('data-id') === id); }); };
    var dress = function (m) {
      if (m.__dv || !m.classList.contains('ai')) return; m.__dv = 1;
      var g = make('span', 'gi'); g.appendChild(icon('ai')); m.insertBefore(g, m.firstChild);
    };
    all('.mx-msg', th).forEach(dress); mark();
    var refresh = 0;
    new MutationObserver(function (list) {
      list.forEach(function (x) { Array.prototype.forEach.call(x.addedNodes, function (m) {
        if (m.nodeType !== 1 || !m.classList.contains('mx-msg')) return;
        var now = $('#ge-now'); if (now) now.remove();
        dress(m);
        if (m.classList.contains('ai')) setTimeout(function () { // the answer is in: its sources and the chat's name come from the server
          if (!m.isConnected || $('.wait,.ak-err', m) || !/[?&]c=\d/.test(location.search)) return;
          clearTimeout(refresh);
          refresh = setTimeout(function () { SL.swap(location.href, { keep: true, push: false }); m.setAttribute('data-new', '1'); }, 60);
        }, 0);
      }); });
    }).observe(th, { childList: true });
    document.addEventListener('tb:swap', function () { var n = $('[data-new]', th), p = $('.ge-s [data-pick]'); if (n && p) { n.setAttribute('data-id', p.getAttribute('data-pick')); n.removeAttribute('data-new'); } mark(); });
    th.addEventListener('click', function (e) {
      var m = e.target.closest('.mx-msg.ai'); if (!m || e.target.closest('a,button,summary,details') || !m.getAttribute('data-id')) return;
      var u = new URL(location.href); u.searchParams.set('a', m.getAttribute('data-id')); SL.swap(u.pathname.split('/').pop() + u.search);
    });
  }

  /* ---- log lines: new ones come in at the top until Pause ---- */
  var pause = $('#dv-pause');
  if (pause) {
    var paused = false, timer = 0, lc = { e: 'e', w: 'w' };
    pause.addEventListener('click', function () {
      paused = !paused; pause.setAttribute('aria-pressed', String(paused)); $('span', pause).textContent = paused ? 'Go on' : 'Pause'; $('.ic', pause).className = 'ic i-' + (paused ? 'play' : 'pause');
      clearTimeout(timer); if (!paused) tail();
    });
    var tail = function () {
      var box = $('#dv-tail'), u = new URL(box.dataset.ajax, location.href), wait = 8000;
      if (document.hidden) { timer = setTimeout(tail, wait); return; }
      ['since', 'source', 'level', 'q', 'view'].forEach(function (k) { if (box.dataset[k]) u.searchParams.set(k, box.dataset[k]); });
      u.searchParams.set('op', 'tail'); u.searchParams.set('sec', 'logs');
      fetch(u, { credentials: 'same-origin', cache: 'no-store', headers: { 'X-Requested-With': 'XMLHttpRequest' } }).then(function (r) { if (r.status === 401 || r.status === 403 || r.status === 423) wait = 0; return r.json(); }).then(function (j) {
        if (paused || !j.success || !box.isConnected || $('#dv-tail') !== box) return;
        if (j.newest) box.dataset.since = j.newest;
        var have = {}; all('[data-id]', box).forEach(function (a) { have[a.dataset.id] = 1; });
        var rows = (j.rows || []).filter(function (r) { return !have[r.id]; }).reverse(), high = box.scrollHeight;
        rows.forEach(function (r) {
          var a = make('a', 'lr dv-ln'), p = new URL(location.href); p.searchParams.set('row', r.id); a.href = p.pathname.split('/').pop() + p.search; a.setAttribute('data-tb-swap', ''); a.dataset.id = r.id;
          a.appendChild(make('time', '', (r.ts || '').slice(11, 19) || r.time)); a.appendChild(make('b', lc[r.lc] || '', r.level)); a.appendChild(make('span', '', r.message)); a.appendChild(make('small', '', r.service));
          box.insertBefore(a, box.firstChild);
        });
        if (rows.length) { var no = $('.none', box); if (no) no.remove(); if (box.scrollTop > 8) box.scrollTop += box.scrollHeight - high; }
        all('.lr', box).slice(300).forEach(function (x) { x.remove(); });
      }).catch(function () { wait = wait && 24000; }).then(function () { clearTimeout(timer); if (wait && !paused) timer = setTimeout(tail, wait); });
    };
    timer = setTimeout(tail, 8000);
    document.addEventListener('click', function (e) {
      if (!e.target.closest('[data-dv-save]')) return;
      var text = all('#dv-tail .lr').map(function (r) { return Array.prototype.map.call(r.children, function (c) { return c.textContent; }).join('\t'); }).join('\n');
      if (!text) { SL.toast && SL.toast('No lines to save', true); return; }
      var a = make('a'); a.href = URL.createObjectURL(new Blob([text + '\n'], { type: 'text/plain' })); a.download = 'log-lines.txt'; document.body.appendChild(a); a.click(); a.remove(); setTimeout(function () { URL.revokeObjectURL(a.href); }, 5000);
    });
  }

  /* ---- alerts: open the one in the address; a change made in the side panel shows on the board when the panel closes ---- */
  var fresh = $('[data-dv-refresh]');
  if (fresh) {
    if (fresh.getAttribute('data-dv-open')) addEventListener('load', function () { SL.sheet(fresh.getAttribute('data-dv-open')); });
    var was = false;
    new MutationObserver(function () { var p = $('#sheet-pane'), on = !!p && p.classList.contains('on'); if (was && !on) SL.swap(location.href, { push: false, stay: true, quiet: true }); was = on; }).observe(app, { subtree: true, attributes: true, attributeFilter: ['class'] });
  }

  /* ---- tools: the Shield is part of the page, the others open in the frame that takes its place ---- */
  var shield = $('#dv-shield'), tool = $('#dv-tool');
  if (tool) addEventListener('click', function (e) {
    var b = e.target.closest('[data-dv-shield],[data-tb-frame="tool"]'); if (!b) return;
    var own = b.hasAttribute('data-dv-shield');
    if (shield) shield.hidden = !own; tool.hidden = own;
    all('#dv-tools .lr.on').forEach(function (x) { x.classList.remove('on'); x.removeAttribute('aria-current'); }); b.classList.add('on'); b.setAttribute('aria-current', 'true');
    if (own) app.classList.add('drill');
  }, true);

  /* ---- Talk to Mr. GEE ---- */
  var gv = $('#gv'), log = gv && $('.dv-vo #gv-log');
  if (log) {
    var king = log.getAttribute('data-king'), form = $('#gv-form'), wave = $('#gv-wave'), mic = $('#gv-mic'), again = $('#vo-again'), talking = false;
    var clean = function (el) { var c = el.cloneNode(true); all('button,.slv-say-w', c).forEach(function (x) { x.remove(); }); all('br,p,li,div', c).forEach(function (x) { x.after('\n'); }); return (c.innerText || c.textContent || '').replace(/[ \t]*\n\s*/g, '\n').trim(); };
    var last = function () { var a = all('.gv-ans', log); return a[a.length - 1]; };
    var stage = function () {
      all('.v2-msg', log).forEach(function (m) { if (!m.hasAttribute('data-who')) m.setAttribute('data-who', m.classList.contains('out') ? 'You' : king); });
      all('a.o-src', log).forEach(function (a) { a.setAttribute('data-tb-pane', ''); });
      $('#vo-none').hidden = !!log.children.length;
      var ms = all('.v2-msg', log), m = ms[ms.length - 1]; if (!m) return;
      var out = all('.v2-msg.out', log).pop(), q = $('#vo-q');
      q.hidden = !out; q.textContent = out ? clean(out) : '';
      var t = m.classList.contains('out') ? '' : clean($('.gv-ans', m) || m);
      if (t) { $('#vo-a').classList.toggle('lng', t.length > 110); $('#vo-a').textContent = t.length > 260 ? t.slice(0, 257) + '…' : t; }
      again.disabled = !last();
    };
    var look = function () {
      var on = form.classList.contains('slv-listening'), sp = talking || !!$('.slv-say[aria-pressed="true"]', log);
      wave.classList.toggle('sp', sp && !on);
      mic.classList.toggle('b', on || sp); $('span', mic).textContent = on ? 'Stop' : (sp ? 'Interrupt' : 'Talk');
      $('.ic', mic).className = 'ic ' + (on || sp ? 'i-ban' : 'i-phone');
    };
    var said = document.getElementById('gv-state'), words = function () { if (/the circle/.test(said.textContent)) said.textContent = said.textContent.replace('the circle', 'Talk'); };
    if (said) { words(); new MutationObserver(words).observe(said, { childList: true, characterData: true, subtree: true }); }
    var speak = function (text) { if (!window.SLVoice) return; talking = true; look(); SLVoice.speak(text, null, function () { talking = false; look(); }); };
    new MutationObserver(function () { stage(); look(); log.scrollTop = log.scrollHeight; }).observe(log, { childList: true });
    new MutationObserver(look).observe(log, { subtree: true, attributes: true, attributeFilter: ['aria-pressed'] });
    new MutationObserver(look).observe(form, { attributes: true, attributeFilter: ['class'] });
    stage(); log.scrollTop = log.scrollHeight;
    again.addEventListener('click', function () { var a = last(); if (a) speak(clean(a)); });
    mic.addEventListener('click', function (e) { if (mic.classList.contains('b') && !form.classList.contains('slv-listening') && window.SLVoice) { e.stopImmediatePropagation(); SLVoice.stop(); talking = false; look(); } }, true);

    /* voice, tone and speed are kept on this device, where dataJs/sl/voice.js reads them (slv.prefs.<user>) */
    var groups = all('[data-dv-voice]');
    var paint = function () {
      if (!window.SLVoice) return; var p = SLVoice.prefs();
      groups.forEach(function (g) { all('button', g).forEach(function (b) { var on = b.getAttribute('data-v') === p[g.getAttribute('data-dv-voice')]; b.classList.toggle('on', on); b.setAttribute('aria-pressed', String(on)); }); });
    };
    groups.forEach(function (g) { g.addEventListener('click', function (e) {
      var b = e.target.closest('button'); if (!b || !window.SLVoice) return;
      var p = SLVoice.prefs(); p[g.getAttribute('data-dv-voice')] = b.getAttribute('data-v');
      try { localStorage.setItem('slv.prefs.' + ((window.SL_VOICE || {}).user || 0), JSON.stringify({ voice: p.voice, tone: p.tone, speed: p.speed, engine: p.engine })); } catch (x) {}
      if (window.speechSynthesis && speechSynthesis.onvoiceschanged) speechSynthesis.onvoiceschanged();
      paint();
    }); });
    $('#vo-play').addEventListener('click', function () {
      if (!window.SLVoice || !SLVoice.supported.speak) { SL.toast && SL.toast('This browser has no voice', true); return; }
      if (talking) { SLVoice.stop(); talking = false; look(); return; }
      speak('Akwaaba! I am ' + king + '. This is how I sound.');
    });
    document.addEventListener('click', function (e) { if (e.target.closest('.slv-set')) setTimeout(paint, 90); });
    if (document.readyState === 'complete') paint(); else addEventListener('load', paint);
  }
})();
