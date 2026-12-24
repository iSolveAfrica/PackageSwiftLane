/* Activity monitor console (monitor.php, views/sl/pages/Monitor.php). Data: ajax/sl/hm_admin.php.
   Live now (refreshes every 5 s) · All visits · one visit (replay of the real page + every action, live follow)
   · Heatmaps (click density drawn over the replayed real page). */
(function () {
  var root = document.getElementById('hm'); if (!root) return;
  var API = root.getAttribute('data-api');
  /* one person (?user=, profiles): every list is limited to them and to the chosen period (up to 180 days) */
  var PERSON = root.getAttribute('data-person') === '1', EMBED = root.getAttribute('data-embed') === '1';
  var P = { days: +root.getAttribute('data-days') || 30, from: '', to: '' };
  function withPer(o) { if (!PERSON) return o; if (P.from) { o.from = P.from; o.to = P.to || ''; } else o.days = P.days; o.user = +root.getAttribute('data-user'); return o; }
  function urlFor(extra) { var u = new URLSearchParams(); if (PERSON) { u.set('user', root.getAttribute('data-user')); if (EMBED) u.set('embed', '1'); if (P.from) { u.set('from', P.from); if (P.to) u.set('to', P.to); } else u.set('days', P.days); } Object.keys(extra).forEach(function (k) { if (extra[k] !== '' && extra[k] != null) u.set(k, extra[k]); }); return '?' + u.toString(); }
  function q(s, el) { return (el || root).querySelector(s); }
  function qa(s, el) { return Array.prototype.slice.call((el || root).querySelectorAll(s)); }
  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  function get(p) { var u = new URL(API, location.href); Object.keys(p).forEach(function (k) { if (p[k] !== '' && p[k] != null) u.searchParams.set(k, p[k]); }); return fetch(u, { credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } }).then(function (r) { return r.json(); }); }
  function dt(iso) { return iso ? new Date(iso) : null; }
  function clock(iso, sec) { var d = dt(iso); return d ? d.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit', second: sec ? '2-digit' : undefined }) : '—'; }
  function day(iso) { var d = dt(iso); if (!d) return '—'; var t = new Date(); return d.toDateString() === t.toDateString() ? 'Today ' + clock(iso) : d.toLocaleDateString([], { month: 'short', day: 'numeric' }) + ' ' + clock(iso); }
  function dur(ms) { var s = Math.max(0, Math.round(ms / 1000)); return s < 60 ? s + ' s' : s < 3600 ? Math.floor(s / 60) + ' min' + (s % 60 && s < 600 ? ' ' + s % 60 + ' s' : '') : Math.floor(s / 3600) + ' h ' + Math.floor(s % 3600 / 60) + ' min'; }
  function since(iso) { var d = dt(iso); return d ? dur(Date.now() - d.getTime()) : '—'; }
  var ROLE = { customer: 'Customer', staff: 'Staff', rider: 'Rider', visitor: 'Visitor' };
  var STATE = { active: 'Active', idle: 'Idle', hidden: 'On another tab or app', gone: 'Left' };
  function ini(n) { return String(n || '?').split(/\s+/).filter(Boolean).slice(0, 2).map(function (x) { return x.charAt(0).toUpperCase(); }).join('') || '?'; }
  function devIcon(d) { return d === 'phone' ? 'i-phone' : d === 'tablet' ? 'i-monitor' : 'i-monitor'; }
  function seg(sel, cb) { var box = q(sel); if (!box) return; box.addEventListener('click', function (e) { var a = e.target.closest('a[data-v]'); if (!a) return; qa('a', box).forEach(function (x) { x.classList.toggle('on', x === a); }); cb(a.getAttribute('data-v')); }); }
  function segVal(sel) { var a = q(sel + ' a.on'); return a ? a.getAttribute('data-v') : ''; }

  /* ---------- header figures ---------- */
  function overview() {
    return get({ action: 'overview' }).then(function (r) {
      if (!r || !r.ok) return;
      var n = r.now, t = r.today, k = function (key, v) { var el = q('[data-k="' + key + '"]'); if (el) el.textContent = v; };
      k('now', n.all); k('now-s', n.active + ' active · ' + n.idle + ' idle · ' + n.hidden + ' away');
      k('customer', n.customer || 0); k('staff', (n.staff || 0) + (n.rider || 0)); k('staff-s', (n.staff || 0) + ' staff · ' + (n.rider || 0) + ' riders · ' + (n.visitor || 0) + ' visitors');
      k('sessions', t.sessions); k('sessions-s', t.people + ' people · ' + Object.keys(t.by_role || {}).map(function (x) { return t.by_role[x] + ' ' + (ROLE[x] || x).toLowerCase() + (t.by_role[x] === 1 ? '' : 's'); }).join(' · '));
      k('clicks', t.clicks); k('pages-s', t.pages + ' pages opened'); k('avg', t.avg_active);
      var m = q('[data-hm-n="live"]'); if (m) m.textContent = n.all ? n.all : '';
      var up = q('[data-hm-updated]'); if (up) up.textContent = 'Updated ' + new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit', second: '2-digit' });
    }).catch(function () {});
  }

  /* ---------- live now ---------- */
  var liveRole = '';
  seg('[data-hm-livefilter]', function (v) { liveRole = v; live(); });
  function live() {
    return get({ action: 'live' }).then(function (r) {
      if (!r || !r.ok) return;
      var rows = r.rows.filter(function (s) { return !liveRole || s.role === liveRole; });
      q('[data-hm-live]').innerHTML = rows.length ? rows.map(function (s) {
        return '<article class="hm-person st-' + esc(s.state) + ' r-' + esc(s.role) + '"><div class="hm-ph"><span class="hm-av">' + esc(ini(s.name)) + '<i></i></span><div class="hm-pn"><b>' + esc(s.name) + '</b><small><span class="hm-role">' + esc(ROLE[s.role] || s.role) + '</span> · ' + esc(STATE[s.state] || s.state) + ' for ' + since(s.state_at) + '</small></div></div>'
          + '<div class="hm-pg"><i class="ic ic-sm i-file" aria-hidden="true"></i><span><b>' + esc(s.page || s.path || 'Page') + '</b><small>' + esc(s.path) + '</small></span></div>'
          + (s.last_action ? '<p class="hm-last"><i class="ic ic-sm i-activity" aria-hidden="true"></i>' + esc(s.last_action) + ' <small>' + since(s.last_action_at) + ' ago</small></p>' : '')
          + '<div class="hm-pf"><span><i class="ic ic-sm i-clock" aria-hidden="true"></i>On site ' + since(s.started) + '</span><span>' + s.pages + ' pages · ' + s.clicks + ' clicks</span><span><i class="ic ic-sm ' + devIcon(s.device) + '" aria-hidden="true"></i>' + esc(s.device + ' · ' + s.browser) + '</span></div>'
          + '<button type="button" class="sl-btn sm hm-watch" data-open="' + s.id + '"><span class="hm-live-dot" aria-hidden="true"></span>Watch live</button></article>';
      }).join('') : '<div class="sl-card sl-empty"><span class="sl-tile"><i class="ic i-eye" aria-hidden="true"></i></span>Nobody ' + (liveRole ? '(' + (ROLE[liveRole] || liveRole).toLowerCase() + 's) ' : '') + 'is on the platform right now.</div>';
    }).catch(function () {});
  }

  /* ---------- all visits ---------- */
  var sRole = '', sPg = 1, sUser = +root.getAttribute('data-user') || 0;
  seg('[data-hm-role]', function (v) { sRole = v; sPg = 1; sessions(); });
  var sf = q('[data-hm-sform]'), sT = null;
  sf.addEventListener('submit', function (e) { e.preventDefault(); sPg = 1; sessions(); });
  sf.addEventListener('input', function () { clearTimeout(sT); sT = setTimeout(function () { sPg = 1; sessions(); }, 350); });
  function sessions() {
    return get(withPer({ action: 'sessions', role: sRole, q: sf.q.value.trim(), day: sf.day.value, pg: sPg, user: sUser || '' })).then(function (r) {
      if (!r || !r.ok) return;
      q('[data-hm-stotal]').textContent = r.total + ' visit' + (r.total === 1 ? '' : 's') + (PERSON ? ' in this period' : sUser ? ' by this person · ' : '');
      if (sUser && !PERSON) q('[data-hm-stotal]').insertAdjacentHTML('beforeend', '<a href="#" data-clear-user>show everyone</a>');
      q('[data-hm-srows]').innerHTML = r.rows.map(function (s) {
        var tot = s.active_ms + s.idle_ms + s.hidden_ms || 1;
        return '<tr data-open="' + s.id + '" tabindex="0"><td><div class="sl-cell"><span class="sl-av sm">' + esc(ini(s.name)) + '</span><span><span class="fw5">' + esc(s.name) + '</span><span class="sub">' + esc(ROLE[s.role] || s.role) + (s.ip ? ' · ' + esc(s.ip) : '') + '</span></span></div></td>'
          + '<td>' + day(s.started) + '</td><td>' + (s.live ? '<span class="sl-pill delivered">On now</span>' : clock(s.ended) + ' <span class="mut sm">' + esc(s.end_reason === 'timeout' ? '(closed / no signal)' : '') + '</span>') + '</td>'
          + '<td>' + dur((dt(s.ended || s.last_seen) - dt(s.started)) || 0) + '</td>'
          + '<td><span class="hm-split" title="Active ' + dur(s.active_ms) + ' · idle ' + dur(s.idle_ms) + ' · away ' + dur(s.hidden_ms) + '"><i class="a" style="width:' + (100 * s.active_ms / tot) + '%"></i><i class="i" style="width:' + (100 * s.idle_ms / tot) + '%"></i><i class="h" style="width:' + (100 * s.hidden_ms / tot) + '%"></i></span><small class="mut">' + dur(s.active_ms) + ' active</small></td>'
          + '<td class="num">' + s.pages + '</td><td class="num">' + s.clicks + '</td><td>' + esc(s.device + ' · ' + s.os) + '</td><td class="hm-lastpage">' + esc(s.page || s.path) + '</td></tr>';
      }).join('') || '<tr><td colspan="9"><div class="sl-empty mut">No visits match.</div></td></tr>';
      var pages = Math.ceil(r.total / r.per), pg = q('[data-hm-pager]');
      pg.innerHTML = pages > 1 ? '<button type="button" class="sl-btn ghost sm" data-pg="' + (sPg - 1) + '"' + (sPg <= 1 ? ' disabled' : '') + '>Newer</button><span class="mut sm">Page ' + sPg + ' of ' + pages + '</span><button type="button" class="sl-btn ghost sm" data-pg="' + (sPg + 1) + '"' + (sPg >= pages ? ' disabled' : '') + '>Older</button>' : '';
    });
  }
  q('[data-hm-pager]').addEventListener('click', function (e) { var b = e.target.closest('[data-pg]'); if (b) { sPg = +b.getAttribute('data-pg'); sessions(); } });
  root.addEventListener('click', function (e) { if (e.target.closest('[data-clear-user]')) { e.preventDefault(); sUser = 0; sessions(); } });

  /* ---------- one person over a period ---------- */
  function periodInit() {
    var box = q('[data-hm-period]'); if (!box) return;
    var sp = new URLSearchParams(location.search);
    if (sp.get('from')) { P.from = sp.get('from'); P.to = sp.get('to') || ''; } else if (sp.get('days')) P.days = +sp.get('days') || 30;
    var f = q('[data-hm-from]'), t = q('[data-hm-to]'), today = new Date(), min = new Date(Date.now() - 179 * 864e5);
    var iso = function (d) { return d.getFullYear() + '-' + ('0' + (d.getMonth() + 1)).slice(-2) + '-' + ('0' + d.getDate()).slice(-2); };
    f.max = t.max = iso(today); f.min = t.min = iso(min);
    function mark() { qa('[data-hm-pdays] a').forEach(function (a) { a.classList.toggle('on', !P.from && +a.getAttribute('data-v') === P.days); }); f.value = P.from; t.value = P.to; }
    function changed() { mark(); H.stale = true; H.canvas = null; history.replaceState(null, '', urlFor({ tab: cur === 'visit' ? 'sessions' : cur })); if (cur === 'overview') person(); else if (cur === 'sessions') { sPg = 1; sessions(); } else if (cur === 'heat') { H.stale = false; pagesList(); } else if (cur === 'visit') tab('sessions'); }
    seg('[data-hm-pdays]', function (v) { P.days = +v; P.from = P.to = ''; changed(); });
    [f, t].forEach(function (el) { el.addEventListener('change', function () { if (!f.value) return; P.from = f.value; P.to = t.value || ''; changed(); }); });
    mark();
  }
  function person() {
    var box = q('[data-hm-person]'); if (!box) return;
    return get(withPer({ action: 'person' })).then(function (r) {
      if (!r || !r.ok) { box.innerHTML = '<div class="sl-banner warn">' + esc((r && r.error) || 'Could not load.') + '</div>'; return; }
      var lab = q('[data-hm-plabel]'); if (lab) lab.textContent = r.period;
      var t = r.totals, tot = t.active_ms + t.idle_ms + t.hidden_ms || 1;
      if (!t.visits) { box.innerHTML = (r.live ? liveCard(r) : '') + '<div class="sl-card sl-empty"><span class="sl-tile"><i class="ic i-eye" aria-hidden="true"></i></span>No activity on the platform in this period (' + esc(r.period.toLowerCase()) + '). Activity is kept 180 days.</div>'; return; }
      // every day of the period, also the quiet ones
      var map = {}; r.days.forEach(function (d) { map[d.day] = d; });
      var start = new Date(r.from), end = new Date(r.to), all = [];
      for (var d = new Date(start.getFullYear(), start.getMonth(), start.getDate()); d <= end && all.length < 190; d.setDate(d.getDate() + 1)) { var k = d.getFullYear() + '-' + ('0' + (d.getMonth() + 1)).slice(-2) + '-' + ('0' + d.getDate()).slice(-2); all.push(map[k] || { day: k, visits: 0, active_min: 0, away_min: 0, clicks: 0, pages: 0 }); }
      var peak = Math.max.apply(null, all.map(function (x) { return x.active_min + x.away_min; }).concat([1]));
      var hPeak = Math.max.apply(null, r.hours.concat([1]));
      var dayLabel = function (k) { var x = new Date(k + 'T12:00:00'); return x.toLocaleDateString([], { weekday: 'short', month: 'short', day: 'numeric' }); };
      box.innerHTML = (r.live ? liveCard(r) : '')
        + '<div class="hm-kpis p">'
        + kp('Visits', t.visits, t.days_on + ' day' + (t.days_on === 1 ? '' : 's') + ' active')
        + kp('Active time', t.active, 'mouse, typing, scrolling')
        + kp('Idle · away', t.idle + ' · ' + t.away, 'idle on the page · other tab or app')
        + kp('Pages opened', t.pages, r.pages.length + ' different pages')
        + kp('Clicks and taps', t.clicks, (t.rage ? t.rage + ' frustrated · ' : '') + (t.dead ? t.dead + ' on non-buttons' : 'all on buttons and links'))
        + kp('First · last seen', day(t.first), 'last ' + day(t.last)) + '</div>'
        + '<span class="hm-split big" title="Active ' + t.active + ' · idle ' + t.idle + ' · away ' + t.away + '"><i class="a" style="width:' + (100 * t.active_ms / tot) + '%"></i><i class="i" style="width:' + (100 * t.idle_ms / tot) + '%"></i><i class="h" style="width:' + (100 * t.hidden_ms / tot) + '%"></i></span>'
        + '<div class="hm-pgrid">'
        + '<section class="sl-card col g8 hm-days-card"><div class="row between"><h3 class="sl-ct">Day by day</h3><span class="mut sm"><i class="hm-k a"></i>active minutes <i class="hm-k h"></i>idle or away</span></div>'
        + '<div class="hm-days" role="img" aria-label="Active minutes per day">' + all.map(function (x) { return '<span title="' + esc(dayLabel(x.day) + ': ' + x.visits + ' visits · ' + x.active_min + ' min active · ' + x.away_min + ' min idle or away · ' + x.clicks + ' clicks · ' + x.pages + ' pages' + (x.first ? ' · from ' + clock(x.first) + ' to ' + clock(x.last) : '')) + '" data-day="' + x.day + '"><i class="h" style="height:' + (100 * x.away_min / peak) + '%"></i><i class="a" style="height:' + (100 * x.active_min / peak) + '%"></i></span>'; }).join('') + '</div>'
        + '<div class="hm-days-ax"><span>' + esc(dayLabel(all[0].day)) + '</span><span>' + esc(dayLabel(all[all.length - 1].day)) + '</span></div>'
        + '<div class="hm-dlist">' + r.days.slice().reverse().slice(0, 14).map(function (x) { return '<div><b>' + esc(dayLabel(x.day)) + '</b><span>' + clock(x.first) + ' → ' + clock(x.last) + '</span><span>' + x.visits + ' visit' + (x.visits === 1 ? '' : 's') + ' · ' + x.active_min + ' min active · ' + x.clicks + ' clicks</span></div>'; }).join('') + '</div></section>'
        + '<section class="sl-card col g8"><h3 class="sl-ct">Time of day they act</h3><div class="hm-hours" role="img" aria-label="Clicks and form steps by hour">' + r.hours.map(function (n, h) { return '<span title="' + h + ':00 – ' + h + ':59: ' + n + '"><i style="height:' + (100 * n / hPeak) + '%"></i></span>'; }).join('') + '</div><div class="hm-days-ax"><span>00:00</span><span>12:00</span><span>23:00</span></div>'
        + '<h3 class="sl-ct" style="margin-top:8px">Devices</h3><ul class="hm-dev">' + r.devices.map(function (x) { return '<li><b>' + esc(x.device + ' · ' + x.os + ' · ' + x.browser) + '</b><span>' + x.visits + ' visits · last ' + day(x.last) + (x.ip ? ' · IP ' + esc(x.ip) : '') + '</span></li>'; }).join('') + '</ul></section>'
        + '</div>'
        + '<div class="hm-pgrid">'
        + '<section class="sl-card flush"><div class="row between" style="padding:14px 16px 6px"><h3 class="sl-ct">Pages they used</h3><span class="mut sm">Heatmap shows only their clicks</span></div><div class="sl-tw"><table class="sl-table"><thead><tr><th>Page</th><th>Screen</th><th class="num">Views</th><th class="num">Clicks</th><th>Active</th><th class="num">Scrolled</th><th></th></tr></thead><tbody>'
        + r.pages.map(function (x) { return '<tr><td><b class="fw5">' + esc(x.title || x.path) + '</b><div class="mut sm mono">' + esc(x.path) + '</div></td><td>' + esc(x.device) + '</td><td class="num">' + x.views + '</td><td class="num">' + x.clicks + '</td><td>' + esc(x.active) + '</td><td class="num">' + x.scroll + '%</td><td><button type="button" class="sl-btn ghost sm" data-heat-path="' + esc(x.path) + '" data-heat-dev="' + esc(x.device) + '"><i class="ic ic-sm i-grid" aria-hidden="true"></i>Heatmap</button></td></tr>'; }).join('') + '</tbody></table></div></section>'
        + '<section class="sl-card col g8"><h3 class="sl-ct">What they click most</h3><ol class="hm-top">' + (r.actions.length ? r.actions.map(function (a) { var mx = r.actions[0].n; return '<li><span class="hm-tb"><b title="' + esc(a.label) + '">' + esc(a.label) + '</b><i style="width:' + Math.max(4, 100 * a.n / mx) + '%"></i></span><span class="hm-tn">' + a.n + '<small>last ' + day(a.last) + '</small></span></li>'; }).join('') : '<li class="mut sm">No clicks in this period.</li>') + '</ol></section>'
        + '</div>';
    });
  }
  function kp(l, v, s) { return '<div class="hm-kpi"><small>' + esc(l) + '</small><b>' + esc(v) + '</b><span>' + esc(s) + '</span></div>'; }
  function liveCard(r) { return '<div class="hm-livebar"><span class="hm-live-dot" aria-hidden="true"></span><b>On the platform now</b><span>' + esc((STATE[r.live.state] || r.live.state) + (r.live.page ? ' · ' + r.live.page : '')) + '</span><button type="button" class="sl-btn sm" data-open="' + r.live.id + '">Watch live</button></div>'; }
  root.addEventListener('click', function (e) {
    var hb = e.target.closest('[data-heat-path]'); if (!hb) return;
    H.path = hb.getAttribute('data-heat-path'); H.device = hb.getAttribute('data-heat-dev') || 'desktop';
    qa('[data-hm-hdev] a').forEach(function (a) { a.classList.toggle('on', a.getAttribute('data-v') === H.device); });
    H.stale = true; H.canvas = null; tab('heat');
  });

  /* ---------- one visit ---------- */
  var V = null; // {id, session, pages, events, pv, player, seq, timer, follow}
  var PlayerCls = window.rrwebPlayer && (window.rrwebPlayer.default || window.rrwebPlayer);
  function openVisit(id, push) {
    stopVisit();
    V = { id: id, pv: 0, seq: 0, events: [], player: null, timer: null, follow: true, filter: '' };
    show('visit');
    if (push !== false) history.pushState({ s: id }, '', urlFor({ tab: 'sessions', s: id }));
    q('[data-hm-vhead]').innerHTML = '<p class="mut">Loading…</p>';
    return loadVisit(true);
  }
  function loadVisit(first) {
    var id = V.id;
    return get({ action: 'session', id: id }).then(function (r) {
      if (!V || V.id !== id) return;
      if (!r || !r.ok) { q('[data-hm-vhead]').innerHTML = '<div class="sl-banner warn">' + esc((r && r.error) || 'Could not load the visit.') + '</div>'; return; }
      V.session = r.session; V.pages = r.pages; V.allEvents = r.events;
      head(); pagesBar(); timeline();
      if (first || (V.follow && V.session.live)) {
        var want = V.follow && V.session.live ? r.pages[r.pages.length - 1] : (V.pv ? null : r.pages[0]);
        if (want && want.id !== V.pv) play(want.id);
      }
    });
  }
  function head() {
    var s = V.session, tot = s.active_ms + s.idle_ms + s.hidden_ms;
    q('[data-hm-vhead]').innerHTML = '<button type="button" class="sl-btn ghost sm" data-back><i class="ic ic-sm i-left" aria-hidden="true"></i>Back</button>'
      + '<span class="hm-av big st-' + esc(s.state) + '">' + esc(ini(s.name)) + '<i></i></span>'
      + '<div class="hm-vh-t"><h2>' + esc(s.name) + ' <span class="hm-role">' + esc(ROLE[s.role] || s.role) + '</span>' + (s.live ? ' <span class="sl-pill delivered"><span class="hm-live-dot"></span>On now · ' + esc(STATE[s.state]) + '</span>' : ' <span class="sl-pill plain">Left</span>') + '</h2>'
      + '<p class="mut sm">Arrived ' + day(s.started) + ' · ' + (s.live ? 'still here' : 'left ' + day(s.ended) + (s.end_reason === 'timeout' ? ' (closed the tab or lost connection)' : '')) + ' · ' + dur((dt(s.ended || s.last_seen) - dt(s.started)) || 0) + ' in total</p>'
      + '<p class="mut sm">' + esc(s.device + ' · ' + s.os + ' · ' + s.browser + (s.screen ? ' · screen ' + s.screen : '') + (s.ip ? ' · IP ' + s.ip : '')) + (s.referrer ? ' · came from ' + esc(s.referrer.replace(/^https?:\/\//, '').slice(0, 60)) : '') + '</p></div>'
      + '<div class="hm-vh-f"><span><b>' + dur(s.active_ms) + '</b><small>active</small></span><span><b>' + dur(s.idle_ms) + '</b><small>idle</small></span><span><b>' + dur(s.hidden_ms) + '</b><small>away</small></span><span><b>' + s.pages + '</b><small>pages</small></span><span><b>' + s.clicks + '</b><small>clicks</small></span>'
      + (s.visits > 1 ? '<a class="sl-btn ghost sm" href="?tab=sessions&user=' + (s.user_id || '') + '" data-allby="' + (s.user_id || '') + '">All ' + s.visits + ' visits</a>' : '') + '</div>';
  }
  function pagesBar() {
    q('[data-hm-vpages]').innerHTML = V.pages.map(function (p, i) {
      var on = p.id === V.pv, isLive = V.session.live && i === V.pages.length - 1;
      return '<button type="button" role="tab" aria-selected="' + on + '" class="' + (on ? 'on' : '') + '" data-pv="' + p.id + '"><small>' + (i + 1) + ' · ' + clock(p.started, true) + (isLive ? ' · <span class="hm-live-dot"></span>live' : '') + '</small><b>' + esc(p.title || p.path) + '</b><span>' + dur(p.active_ms) + ' active · ' + p.clicks + ' clicks · ' + p.scroll + '% scrolled' + (p.rec ? '' : ' · no recording') + '</span></button>';
    }).join('');
  }
  var TLI = { view: 'i-file', click: 'i-arrow', tap: 'i-arrow', rage: 'i-alert', dead: 'i-x', input: 'i-type', change: 'i-check', submit: 'i-send', scroll: 'i-down', idle: 'i-clock', active: 'i-play', hidden: 'i-eye', visible: 'i-eye', leave: 'i-logout', copy: 'i-copy', error: 'i-bug', resize: 'i-expand', nav: 'i-right', select: 'i-type' };
  var GROUP = { click: ['click', 'tap', 'rage', 'dead'], form: ['input', 'change', 'submit'], away: ['idle', 'active', 'hidden', 'visible', 'leave'] };
  function timeline() {
    var list = V.allEvents.filter(function (e) { return !V.filter || GROUP[V.filter].indexOf(e.type) !== -1; });
    var pvIdx = {}; V.pages.forEach(function (p, i) { pvIdx[p.id] = i + 1; });
    var prevPv = 0, html = '';
    list.forEach(function (e) {
      if (e.pv !== prevPv) { var p = V.pages[pvIdx[e.pv] - 1]; html += '<li class="hm-tl-page" data-pv="' + e.pv + '">Page ' + (pvIdx[e.pv] || '?') + ': ' + esc(p ? (p.title || p.path) : '') + '</li>'; prevPv = e.pv; }
      html += '<li class="t-' + esc(e.type) + (e.pv === V.pv ? ' cur' : '') + '" data-ev="' + e.id + '" data-pv="' + e.pv + '" data-ms="' + e.ms + '" tabindex="0"><span class="hm-tl-ic"><i class="ic ic-sm ' + (TLI[e.type] || 'i-activity') + '" aria-hidden="true"></i></span><span class="hm-tl-b"><b>' + esc(e.label) + '</b><small>' + clock(e.at, true) + ' · ' + dur(e.ms) + ' into the page' + (e.target && GROUP.click.indexOf(e.type) !== -1 ? ' · <code>' + esc(e.target.split(' > ').slice(-2).join(' › ')) + '</code>' : '') + '</small></span></li>';
    });
    q('[data-hm-tl]').innerHTML = html || '<li class="mut sm">Nothing of this kind yet.</li>';
  }
  seg('[data-hm-tlf]', function (v) { if (V) { V.filter = v; timeline(); } });
  function play(pv) {
    if (!V) return;
    clearTimeout(V.timer); V.pv = pv; V.seq = 0; V.events = []; V.started = false;
    var box = q('[data-hm-player]'); box.innerHTML = '<p class="mut">Loading the recording…</p>';
    if (V.player && V.player.$destroy) try { V.player.$destroy(); } catch (e) {}
    V.player = null; pagesBar(); timeline(); pull();
  }
  function pull() {
    if (!V || !V.pv) return;
    var pv = V.pv;
    get({ action: 'rec', pv: pv, after: V.seq }).then(function (r) {
      if (!V || V.pv !== pv || !r || !r.ok) return;
      V.seq = r.seq; V.live = r.live;
      var fresh = r.events || [];
      if (!V.player) {
        V.events = V.events.concat(fresh);
        var hasFull = V.events.some(function (e) { return e.type === 2; });
        if (hasFull && V.events.length > 1) mount();
        else q('[data-hm-player]').innerHTML = '<p class="mut">' + (r.live ? 'Waiting for the page picture… (it arrives within a few seconds)' : 'No recording for this page. Only a share of the visits is recorded, and a page closed at once or the monitor itself is not. Every click and tap is still listed.') + '</p>';
      } else if (fresh.length) {
        var rep = V.player.getReplayer && V.player.getReplayer();
        fresh.forEach(function (e) { try { rep ? rep.addEvent(e) : V.player.addEvent(e); } catch (er) {} });
      }
      if (r.live) V.timer = setTimeout(pull, 2500);
      else if (V.follow && V.session && V.session.live && r.next_pv) loadVisit(false);
    }).catch(function () { if (V && V.live) V.timer = setTimeout(pull, 5000); });
  }
  function mount() {
    if (!PlayerCls) { q('[data-hm-player]').innerHTML = '<p class="mut">The replay player did not load.</p>'; return; }
    var box = q('[data-hm-player]'); box.innerHTML = '';
    var w = Math.max(320, box.clientWidth - 2);
    V.player = new PlayerCls({ target: box, props: { events: V.events, width: w, height: Math.round(w * 0.6), autoPlay: true, showController: true, liveMode: !!V.live, skipInactive: true, mouseTail: { strokeStyle: '#E2632A', lineWidth: 2 }, UNSAFE_replayCanvas: false } });
    if (V.live) { try { var rep = V.player.getReplayer(); rep.startLive(V.events[0].timestamp); } catch (e) {} }
    try { V.player.addEventListener('ui-update-current-time', function (ev) { mark(ev.payload); }); } catch (e) {}
  }
  function mark(t) {
    var cur = null; qa('[data-hm-tl] li[data-pv="' + V.pv + '"]').forEach(function (li) { if (+li.getAttribute('data-ms') <= t + (V.events[0] ? 0 : 0)) cur = li; li.classList.remove('now'); });
    if (cur) cur.classList.add('now');
  }
  q('[data-hm-tl]').addEventListener('click', function (e) {
    var li = e.target.closest('li[data-pv]'); if (!li || !V) return;
    var pv = +li.getAttribute('data-pv'), ms = +li.getAttribute('data-ms') || 0;
    V.follow = false;
    if (pv !== V.pv) { play(pv); var wait = setInterval(function () { if (V.player) { clearInterval(wait); seek(ms); } }, 300); setTimeout(function () { clearInterval(wait); }, 8000); }
    else seek(ms);
  });
  function seek(ms) { if (!V.player) return; try { V.player.goto(Math.max(0, ms - 1500), true); } catch (e) {} }
  q('[data-hm-vpages]').addEventListener('click', function (e) { var b = e.target.closest('[data-pv]'); if (b) { V.follow = false; play(+b.getAttribute('data-pv')); } });
  root.addEventListener('click', function (e) {
    var o = e.target.closest('[data-open]'); if (o) { openVisit(+o.getAttribute('data-open')); return; }
    if (e.target.closest('[data-back]')) { history.back(); }
    var ab = e.target.closest('[data-allby]'); if (ab && ab.getAttribute('data-allby')) { e.preventDefault(); sUser = +ab.getAttribute('data-allby'); stopVisit(); tab('sessions'); }
  });
  root.addEventListener('keydown', function (e) { if (e.key === 'Enter') { var o = e.target.closest('tr[data-open]'); if (o) openVisit(+o.getAttribute('data-open')); } });
  function stopVisit() { if (V) { clearTimeout(V.timer); clearInterval(V.reload); if (V.player && V.player.$destroy) try { V.player.$destroy(); } catch (e) {} } V = null; }
  setInterval(function () { if (V && V.session && V.session.live && !document.hidden) loadVisit(false); }, 6000);

  /* ---------- heatmaps ---------- */
  var H = { path: '', device: 'desktop', role: '', days: 7, data: null, rep: null };
  seg('[data-hm-hdev]', function (v) { H.device = v; pagesList(); });
  seg('[data-hm-hrole]', function (v) { H.role = v; pagesList(); });
  seg('[data-hm-hdays]', function (v) { H.days = +v; pagesList(); });
  var hsel = q('[data-hm-hpath]');
  hsel.addEventListener('change', function () { H.path = hsel.value; heat(); });
  q('[data-hm-hop]').addEventListener('input', draw);
  function pagesList() {
    return get(withPer({ action: 'pages', role: H.role, device: H.device, days: H.days })).then(function (r) {
      if (!r || !r.ok) return;
      hsel.innerHTML = r.rows.length ? r.rows.map(function (p) { return '<option value="' + esc(p.path) + '"' + (p.path === H.path ? ' selected' : '') + '>' + esc((p.title || p.path) + ' — ' + p.path + ' · ' + p.views + ' views · ' + p.clicks + ' clicks') + '</option>'; }).join('') : '<option value="">' + (PERSON ? 'No pages used on this screen size in this period' : 'No pages visited on this screen size in this period') + '</option>';
      if (!r.rows.some(function (p) { return p.path === H.path; })) H.path = r.rows.length ? r.rows[0].path : '';
      hsel.value = H.path; heat();
    });
  }
  function heat() {
    var stage = q('[data-hm-stage]');
    if (!H.path) { stage.innerHTML = '<p class="mut">No page visits yet for this choice.</p>'; q('[data-hm-top]').innerHTML = ''; q('[data-hm-scroll]').innerHTML = ''; return; }
    stage.innerHTML = '<p class="mut">Loading the page and its clicks…</p>';
    get(withPer({ action: 'heat', path: H.path, device: H.device, role: H.role, days: H.days })).then(function (r) {
      if (!r || !r.ok) return;
      H.data = r;
      q('[data-hm-htitle]').textContent = r.base ? r.base.title || H.path : H.path;
      q('[data-hm-hmeta]').textContent = r.views + ' views · ' + r.points.length + ' clicks and taps · ' + r.avg_active + ' average active time' + (r.base ? ' · page picture from ' + day(r.base.at) : '');
      var max = r.top.length ? r.top[0].n : 1;
      q('[data-hm-top]').innerHTML = r.top.map(function (t) { return '<li><span class="hm-tb"><b>' + esc(t.label) + '</b><i style="width:' + Math.max(4, 100 * t.n / max) + '%"></i></span><span class="hm-tn">' + t.n + '<small>' + t.people + ' people</small></span></li>'; }).join('') || '<li class="mut sm">No clicks yet.</li>';
      q('[data-hm-scroll]').innerHTML = ['25', '50', '75', '100'].map(function (k) { return '<div class="hm-sc"><span>' + (k === '100' ? 'Bottom' : k + '% down') + '</span><span class="hm-scb"><i style="width:' + r.scroll[k] + '%"></i></span><b>' + r.scroll[k] + '%</b></div>'; }).join('');
      if (!r.base) { stage.innerHTML = '<p class="mut">No page picture recorded on this screen size yet; the clicks are listed on the right.</p>'; return; }
      return get({ action: 'rec', pv: r.base.pv, after: 0 }).then(function (rr) { stageReplay(rr.events || [], r.base); });
    });
  }
  function stageReplay(events, base) {
    var stage = q('[data-hm-stage]'); stage.innerHTML = '';
    var full = -1; events.forEach(function (e, i) { if (full < 0 && e.type === 2) full = i; });
    if (full < 0) { stage.innerHTML = '<p class="mut">The page picture is missing.</p>'; return; }
    // the whole page, not one screen: the replay frame takes the page's full height
    var dh = Math.max(base.dh || 0, 600), vw = base.vw || 1280;
    // the full picture plus what the page did in the next seconds (content that fades or loads in after the first frame)
    var tFull = events[full].timestamp, upto = full + 1;
    while (upto < events.length && events[upto].timestamp - tFull < 10000 && events[upto].type !== 2) upto++;
    var ev = events.slice(0, upto).filter(function (e) { return !(e.type === 3 && e.data && (e.data.source === 1 || e.data.source === 6)); }) // no mouse moves / touch moves
      .map(function (e) { if (e.type === 4 && e.data) { e = JSON.parse(JSON.stringify(e)); e.data.height = dh; e.data.width = vw; } return e; });
    var hold = document.createElement('div'); hold.className = 'hm-hold'; stage.appendChild(hold);
    var scale = Math.min(1, (stage.clientWidth - 2) / vw);
    hold.style.width = Math.round(vw * scale) + 'px'; hold.style.height = Math.round(dh * scale) + 'px';
    var inner = document.createElement('div'); inner.className = 'hm-hold-in'; inner.style.width = vw + 'px'; inner.style.height = dh + 'px'; inner.style.transform = 'scale(' + scale + ')'; hold.appendChild(inner);
    var Rep = window.rrwebPlayer && (window.rrwebPlayer.Replayer || (window.rrwebPlayer.default && window.rrwebPlayer.default.Replayer));
    try {
      if (Rep) { H.rep = new Rep(ev, { root: inner, mouseTail: false, showWarning: false, triggerFocus: false, pauseAnimation: false, insertStyleRules: ['*,*::before,*::after{animation:none!important;transition:none!important}'] }); H.rep.pause(ev[ev.length - 1].timestamp - ev[0].timestamp); }
      else { var pl = new PlayerCls({ target: inner, props: { events: ev, width: vw, height: dh, autoPlay: false, showController: false } }); H.rep = pl; }
    } catch (e) { inner.innerHTML = '<p class="mut">Could not draw the page.</p>'; }
    // the page's own fade-in animations would stay at their first frame in a paused replay: show the end state
    var calm = function () { var f = inner.querySelector('iframe'); try { var d = f && f.contentDocument; if (d && d.head && !d.getElementById('hm-calm')) { var st = d.createElement('style'); st.id = 'hm-calm'; st.textContent = '*,*::before,*::after{animation:none!important;transition:none!important}'; d.head.appendChild(st); } } catch (e) {} };
    [50, 400, 1200, 2500].forEach(function (t) { setTimeout(calm, t); });
    var cv = document.createElement('canvas'); cv.className = 'hm-canvas'; cv.width = vw; cv.height = dh; inner.appendChild(cv);
    H.canvas = cv; H.vw = vw; draw();
  }
  function draw() {
    var cv = H.canvas, r = H.data; if (!cv || !r) return;
    var op = +q('[data-hm-hop]').value / 100, ctx = cv.getContext('2d'); ctx.clearRect(0, 0, cv.width, cv.height);
    var pts = r.points.filter(function (p) { return !p[2] || Math.abs(p[2] - H.vw) < H.vw * 0.25; }); // only clicks made on a similar screen width
    var shadow = document.createElement('canvas'); shadow.width = cv.width; shadow.height = cv.height; var s = shadow.getContext('2d');
    var rad = 34;
    pts.forEach(function (p) { var x = p[2] ? p[0] * H.vw / p[2] : p[0], g = s.createRadialGradient(x, p[1], 0, x, p[1], rad); g.addColorStop(0, 'rgba(0,0,0,0.22)'); g.addColorStop(1, 'rgba(0,0,0,0)'); s.fillStyle = g; s.fillRect(x - rad, p[1] - rad, rad * 2, rad * 2); });
    var img = s.getImageData(0, 0, shadow.width, shadow.height), d = img.data;
    for (var i = 0; i < d.length; i += 4) { var a = d[i + 3]; if (!a) continue; var v = a / 255, c = v < 0.25 ? [40, 110, 255] : v < 0.5 ? [40, 200, 120] : v < 0.75 ? [255, 210, 40] : [235, 50, 40]; d[i] = c[0]; d[i + 1] = c[1]; d[i + 2] = c[2]; d[i + 3] = Math.min(255, Math.round((60 + a * 1.4) * op)); }
    ctx.putImageData(img, 0, 0);
    pts.forEach(function (p) { if (!p[3]) return; var x = p[2] ? p[0] * H.vw / p[2] : p[0]; ctx.beginPath(); ctx.arc(x, p[1], p[3] === 2 ? 7 : 4, 0, 6.3); ctx.fillStyle = p[3] === 2 ? 'rgba(200,0,90,.85)' : 'rgba(90,90,90,.7)'; ctx.fill(); });
  }

  /* ---------- tabs, history, refresh ---------- */
  var cur = '';
  function show(name) { cur = name; qa('[data-hm-panel]').forEach(function (p) { p.hidden = p.getAttribute('data-hm-panel') !== name; }); qa('[data-hm-tab]').forEach(function (b) { b.classList.toggle('on', b.getAttribute('data-hm-tab') === name || (name === 'visit' && b.getAttribute('data-hm-tab') === 'sessions')); b.setAttribute('aria-selected', b.classList.contains('on')); }); }
  function tab(name, push) {
    stopVisit(); show(name);
    if (push !== false) history.pushState({ tab: name }, '', urlFor({ tab: name }));
    if (name === 'overview') person(); else if (name === 'live') live(); else if (name === 'sessions') { sPg = 1; sessions(); } else if (name === 'heat') { if (!hsel.options.length || H.stale) { H.stale = false; pagesList(); } else if (!H.canvas) heat(); }
  }
  qa('[data-hm-tab]').forEach(function (b) { b.addEventListener('click', function () { tab(b.getAttribute('data-hm-tab')); }); });
  addEventListener('popstate', function () { var p = new URLSearchParams(location.search); if (p.get('s')) openVisit(+p.get('s'), false); else tab(p.get('tab') || (PERSON ? 'overview' : 'live'), false); });
  setInterval(function () { if (document.hidden || PERSON) return; overview(); if (cur === 'live') live(); }, 5000);
  if (!PERSON) overview(); else periodInit();
  var sid = +root.getAttribute('data-sid');
  if (root.getAttribute('data-path')) H.path = root.getAttribute('data-path');
  if (sid) openVisit(sid, false); else tab(root.getAttribute('data-tab') || (PERSON ? 'overview' : 'live'), false);
  /* inside a profile: the frame takes the page's height */
  if (EMBED && window.parent !== window) {
    var lastH = 0; setInterval(function () { var h = Math.ceil(root.getBoundingClientRect().bottom + window.scrollY) + 12; /* the content, not the frame (lets it shrink) */ if (Math.abs(h - lastH) > 4) { lastH = h; try { parent.postMessage({ type: 'sl-hm-height', h: h, user: root.getAttribute('data-user') }, location.origin); } catch (e) {} } }, 400);
  }
})();
