/* Activity monitor and visit replay on a phone (views/sl/phone/Monitor.php, Replay.php). Data: ajax/sl/hm_admin.php. */
(function () {
  'use strict';
  var EP = 'ajax/sl/hm_admin.php', SL = window.SL || {};
  function $(s, r) { return (r || document).querySelector(s); }
  function esc(s) { var d = document.createElement('i'); d.textContent = s == null ? '' : String(s); return d.innerHTML.replace(/"/g, '&quot;'); }
  function get(p) { return fetch(EP + '?' + new URLSearchParams(p), { credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json' } }).then(function (r) { if (r.status === 401) { location.href = 'login.php?expired=1&next=monitor.php'; } return r.json(); }); }
  function clock(t) { var d = new Date(t); return ('0' + d.getHours()).slice(-2) + ':' + ('0' + d.getMinutes()).slice(-2); }
  function day(t) { var d = new Date(t), n = new Date(); return (d.toDateString() === n.toDateString() ? 'today' : d.toLocaleDateString(undefined, { day: 'numeric', month: 'short' })) + ', ' + clock(t); }
  function ago(t) { var s = Math.max(0, (Date.now() - new Date(t)) / 1000); return s < 60 ? 'less than a minute' : (s < 3600 ? Math.round(s / 60) + ' min' : Math.round(s / 3600) + ' h'); }
  function ms(n) { var s = Math.max(0, Math.round(n / 1000)); return Math.floor(s / 60) + ':' + ('0' + s % 60).slice(-2); }
  function clean(t) { return String(t || '').replace(/\s*[|·]\s*Swift ?Lane\s*$/i, '') || 'Swift Lane'; }
  function num(n) { return String(n).replace(/\B(?=(\d{3})+$)/g, ','); }
  function pill(c, t) { return '<span class="mx-rr"><span class="sl-pill ' + c + '">' + t + '</span></span>'; }
  function row(s) {
    var dev = [s.browser, s.device === 'phone' ? (s.os || 'phone') : ''].filter(Boolean).join(' on '), sub, p;
    if (s.live) { sub = [clean(s.page || s.path), s.state === 'idle' ? 'idle ' + ago(s.state_at) : (s.state === 'hidden' ? 'in another app or tab' : dev)]; p = s.state === 'active' ? pill('delivered', 'Live') : (s.state === 'idle' ? pill('onway', 'Idle') : pill('plain', 'Away')); }
    else { sub = [day(s.started), s.pages + (s.pages === 1 ? ' page' : ' pages'), dev]; p = pill('plain', 'Left'); }
    return '<a class="mx-row" href="monitor.php?replay=' + (+s.id) + '"><span class="mx-li"><i class="ic i-' + (s.role === 'rider' ? 'truck' : (s.role === 'visitor' ? 'globe' : 'user')) + '" aria-hidden="true"></i></span><span class="mx-rm"><b>' + esc(s.name) + '</b><small>' + esc(sub.filter(Boolean).join(' · ')) + '</small></span>' + p + '</a>';
  }
  function empty(icon, t, s) { return '<div class="mx-row"><span class="mx-li"><i class="ic i-' + icon + '" aria-hidden="true"></i></span><span class="mx-rm"><b>' + t + '</b><small>' + s + '</small></span></div>'; }

  /* ---- monitor.php ---- */
  var mon = $('[data-mon]');
  if (mon && $('[data-mon-live]')) {
    var live = $('[data-mon-live]'), past = $('[data-mon-past]'), more = $('[data-mon-more]'), uid = +mon.getAttribute('data-user') || 0, last = '', pg = 1, q = '', started = false, seq = 0;
    var tick = function () {
      if (document.hidden || uid) return;
      get({ action: 'live' }).then(function (r) {
        if (!r || !r.ok) throw new Error((r && r.error) || '');
        var ord = { active: 0, idle: 1 }; r.rows.sort(function (a, b) { return (a.state in ord ? ord[a.state] : 2) - (b.state in ord ? ord[b.state] : 2); });
        var h = r.rows.map(row).join('') || empty('eye', 'Nobody is here right now', 'People show up as soon as they open a page.');
        if (h !== last) { live.innerHTML = last = h; } live.removeAttribute('aria-busy');
        var n = $('[data-mon-n]'); if (n) n.textContent = r.rows.length ? num(r.rows.length) : '';
      }).catch(function (e) { if (!last) live.innerHTML = empty('alert', 'Could not load who is here', esc(e.message || 'Trying again in 5 seconds.')); });
    };
    var top = function () {
      if (document.hidden) return;
      var p = { action: 'pages', days: uid ? 30 : 1 }; if (uid) p.user = uid;
      get(p).then(function (r) {
        var b = $('[data-mon-top]'); if (!r || !r.ok) return; var a = r.rows.filter(function (x) { return !/^(you were signed out|no access|protected area|page not found|sign in|locked)/i.test(clean(x.title || x.path)); }).slice(0, 5), m = a.length ? a[0].views : 1;
        b.innerHTML = a.map(function (x) { return '<div class="mx-mt"><div><span>' + esc(clean(x.title || x.path)) + '</span><b>' + num(+x.views) + '</b></div><span class="mx-trk"><i style="width:' + Math.max(3, Math.round(100 * x.views / m)) + '%"></i></span></div>'; }).join('') || '<small class="mx-note" style="margin:0">No page has been opened yet.</small>';
      }).catch(function () {});
    };
    var visits = function (add) {
      var mine = ++seq, p = { action: 'sessions', pg: pg, q: q }; if (uid) p.user = uid; started = true;
      if (!add) past.innerHTML = empty('clock', 'Loading visits…', '');
      get(p).then(function (r) {
        if (mine !== seq) return; if (!r || !r.ok) throw new Error((r && r.error) || '');
        var h = r.rows.map(row).join(''); if (add) past.insertAdjacentHTML('beforeend', h); else past.innerHTML = h || empty('search', 'No visits found', q ? 'Try another name or page.' : 'Nothing has been recorded yet.');
        more.hidden = r.pg * r.per >= r.total;
      }).catch(function (e) { if (mine === seq) { if (!add) past.innerHTML = empty('alert', 'Could not load visits', esc(e.message || 'Check your connection and try again.')); else SL.toast('Could not load more visits', true); } });
    };
    more.querySelector('button').addEventListener('click', function () { pg++; visits(true); });
    var f = $('[data-mon-search]'), w; if (f) { f.addEventListener('submit', function (e) { e.preventDefault(); q = f.q.value.trim(); pg = 1; visits(); }); f.addEventListener('input', function () { clearTimeout(w); w = setTimeout(function () { q = f.q.value.trim(); pg = 1; visits(); }, 350); }); }
    var tp = $('#mt-past'); if (tp) tp.addEventListener('click', function () { if (!started) visits(); });
    if (uid) { var h2 = mon.querySelector('.mx-sec h2'); if (h2) h2.textContent = 'Most used in 30 days'; }
    if (!$('#mp-past').hidden) visits();
    tick(); top(); setInterval(tick, 5000); setInterval(top, 60000); document.addEventListener('visibilitychange', tick);
  }

  /* ---- monitor.php?replay=ID ---- */
  var rep = $('[data-rep]'); if (!rep) return;
  var id = +rep.getAttribute('data-rep'), V = { pages: [], events: [], pv: 0, shown: 40, list: [] }, P = null, playing = false, skip = false, total = 0, run = 0;
  var Cls = window.rrwebPlayer && (window.rrwebPlayer.default || window.rrwebPlayer), box = $('[data-rep-box]'), bPlay = $('[data-rep-play]'), bSkip = $('[data-rep-skip]'), seek = $('[data-rep-seek]'), sel = $('[data-rep-pages] select');
  var IC = { view: 'file', click: 'right', tap: 'right', rage: 'alert', dead: 'x', input: 'edit', change: 'check', submit: 'send', idle: 'clock', active: 'play', hidden: 'eye', visible: 'eye', leave: 'logout', copy: 'copy', error: 'alert' };
  function say(t) { box.innerHTML = '<p role="status">' + esc(t) + '</p>'; }
  function ready(on) { bPlay.disabled = bSkip.disabled = seek.disabled = !on; }
  function face() { bPlay.querySelector('span').textContent = playing ? 'Pause' : 'Play'; bPlay.querySelector('.ic').className = 'ic ic-sm i-' + (playing ? 'pause' : 'play'); }
  function at(t) { t = Math.min(total, Math.max(0, t)); $('[data-rep-at]').textContent = ms(t); $('[data-rep-bar]').style.width = (total ? 100 * t / total : 0) + '%'; seek.value = total ? Math.round(1000 * t / total) : 0; seek.setAttribute('aria-valuetext', ms(t) + ' of ' + ms(total)); mark(t); }
  function mark(t) { var c = null; document.querySelectorAll('[data-rep-tl] li[data-pv="' + V.pv + '"]').forEach(function (l) { l.classList.remove('now'); if (+l.getAttribute('data-ms') <= t + 500) c = l; }); if (c && t > 0) c.classList.add('now'); }
  function stop() { if (P) { try { P.pause(); } catch (e) {} try { if (P.$destroy) P.$destroy(); } catch (e) {} } P = null; playing = false; face(); }
  function load(pv, start, go) {
    var mine = ++run; stop(); ready(false); V.pv = pv; total = 0; at(0); $('[data-rep-all]').textContent = '0:00'; sel.value = pv; say('Loading the recording…');
    var p = V.pages.filter(function (x) { return x.id === pv; })[0]; if (!p || !p.rec) { say('This page has no recording. Only a share of the visits is recorded, and a page closed at once or a protected area is not. Every tap is still listed below.'); return; }
    var ev = [], after = 0, n = 0;
    (function next() {
      get({ action: 'rec', pv: pv, after: after }).then(function (r) {
        if (mine !== run) return; if (!r || !r.ok) throw new Error();
        ev = ev.concat(r.events || []); var got = (r.events || []).length; if (got && r.seq > after && ++n < 40) { after = r.seq; next(); return; }
        if (ev.length < 2 || !ev.some(function (e) { return e.type === 2; })) { say('This page has no complete recording.'); return; }
        mount(ev, p, start || 0, go);
      }).catch(function () { if (mine === run) { say('The recording could not be loaded. Check your connection.'); } });
    })();
  }
  function mount(ev, p, start, go) {
    if (!Cls) { say('The player did not load. Reload the page and try again.'); return; }
    box.innerHTML = ''; var w = box.clientWidth, m = ev.filter(function (e) { return e.type === 4; })[0], vw = (m && m.data.width) || p.vw || 390, vh = (m && m.data.height) || p.vh || 800, h = Math.max(200, Math.min(440, Math.round(w * vh / vw)));
    try { P = new Cls({ target: box, props: { events: ev, width: w, height: h, autoPlay: false, showController: false, skipInactive: skip, mouseTail: false } }); } catch (e) { say('This recording could not be drawn on this phone.'); P = null; return; }
    var f = box.querySelector('iframe'); if (f) { f.setAttribute('tabindex', '-1'); f.setAttribute('title', 'Recording of the page, for viewing only'); }
    total = Math.max(1, ev[ev.length - 1].timestamp - ev[0].timestamp); $('[data-rep-all]').textContent = ms(total);
    P.addEventListener('ui-update-current-time', function (e) { at(e.payload); });
    P.addEventListener('finish', function () { playing = false; face(); at(total); });
    ready(true); try { P.goto(start, !!go); } catch (e) {} playing = !!go; face(); at(start);
  }
  bPlay.addEventListener('click', function () { if (!P) return; if (playing) { P.pause(); playing = false; } else { if (+seek.value >= 999) P.goto(0, true); else P.play(); playing = true; } face(); });
  bSkip.addEventListener('click', function () { skip = !skip; bSkip.setAttribute('aria-pressed', String(skip)); bSkip.textContent = skip ? 'Quiet parts skipped' : 'Skip quiet parts'; if (P) try { P.getReplayer().setConfig({ skipInactive: skip }); } catch (e) {} });
  seek.addEventListener('input', function () { if (!P) return; var t = total * seek.value / 1000; try { P.goto(t, playing); } catch (e) {} at(t); });
  sel.addEventListener('change', function () { load(+sel.value); });
  function lines() {
    var h = '', prev = 0, many = V.pages.length > 1;
    V.list.slice(0, V.shown).forEach(function (e) {
      if (many && e.pv !== prev) { var i = V.pages.findIndex(function (p) { return p.id === e.pv; }); h += '<li class="q-pg">Page ' + (i + 1) + ' of ' + V.pages.length + '</li>'; prev = e.pv; }
      var bad = /^(rage|error|dead)$/.test(e.type), n = e.n > 1 ? ' · ' + e.n + ' times' : '';
      h += '<li class="' + (bad ? 'bad' : 'done') + '" data-pv="' + e.pv + '" data-ms="' + e.ms + '"><span class="mx-td"><i class="ic ic-sm i-' + (IC[e.type] || 'activity') + '" aria-hidden="true"></i></span><div><button type="button"><b>' + esc(clean(e.label.replace(/[“"]([^”"]*?)\s*\|\s*Swift Lane[”"]/, '“$1”'))) + '</b><small>' + clock(e.at) + n + '</small></button></div></li>';
    });
    $('[data-rep-tl]').innerHTML = h || '<li class="q-pg">Nothing was recorded besides opening the page.</li>'; $('[data-rep-more]').hidden = V.list.length <= V.shown;
  }
  $('[data-rep-more] button').addEventListener('click', function () { V.shown += 60; lines(); });
  $('[data-rep-tl]').addEventListener('click', function (e) {
    var b = e.target.closest('button'), l = b && b.closest('li'); if (!l) return; var pv = +l.getAttribute('data-pv'), t = Math.max(0, +l.getAttribute('data-ms') - 1000);
    if (pv === V.pv && P) { P.goto(t, true); playing = true; face(); at(t); } else load(pv, t, true);
    box.scrollIntoView({ block: 'center', behavior: 'smooth' });
  });
  get({ action: 'session', id: id }).then(function (r) {
    if (!r || !r.ok) { $('[data-rep-gone]').hidden = false; $('[data-rep-main]').hidden = true; $('.mx-ttl small').textContent = ''; return; }
    var s = r.session; $('.mx-ttl small').textContent = s.name + ' · ' + day(s.started);
    var kv = $('[data-rep-who]'), rows = [['user', 'Who', s.name + (s.role === 'visitor' ? '' : ' · ' + s.role)], ['phone', 'On', [s.browser, s.os].filter(Boolean).join(' on ')], ['clock', 'Stayed', ms(new Date(s.ended || s.last_seen) - new Date(s.started)) + ' min · ' + s.pages + (s.pages === 1 ? ' page' : ' pages')], ['activity', 'Now', s.live ? 'Still here' : 'Left at ' + clock(s.ended)]];
    kv.innerHTML = rows.map(function (x) { return '<div><span><i class="ic ic-sm i-' + x[0] + '" aria-hidden="true"></i>' + x[1] + '</span><b>' + esc(x[2]) + '</b></div>'; }).join(''); kv.hidden = false;
    V.pages = r.pages; V.list = [];
    /* the same thing several times in a row is one line; scrolling and resizing say nothing */
    r.events.forEach(function (e) { if (/^(scroll|resize)$/.test(e.type)) return; var l = V.list[V.list.length - 1]; if (l && l.pv === e.pv && l.type === e.type && l.label === e.label) { l.n++; return; } e.n = 1; V.list.push(e); });
    if (r.pages.length > 1) { sel.innerHTML = r.pages.map(function (p, i) { return '<option value="' + (+p.id) + '">' + esc((i + 1) + '. ' + clean(p.title || p.path) + ' · ' + clock(p.started) + (p.rec ? '' : ' · no recording')) + '</option>'; }).join(''); $('[data-rep-pages]').hidden = false; }
    lines(); var rec = r.pages.filter(function (p) { return p.rec; }), first = rec.filter(function (p) { return p.active_ms >= 3000; })[0] || rec[0] || r.pages[0]; if (first) load(first.id); else say('No page was recorded.');
  }).catch(function () { say('The visit could not be loaded. Check your connection and open it again.'); });
  addEventListener('pagehide', stop);
})();
