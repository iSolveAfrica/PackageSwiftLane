/* Log Center (log_center.php). Every panel is drawn here from ajax/sl/log_center_ajax.php.
 * No HTML from the server is inserted: rows, names and log text are always set as text. */
(function () {
  'use strict';
  var C = window.LC;
  var root = document.getElementById('lc');
  if (!C || !root) return;
  var body = root.querySelector('[data-lc-body]');
  var drawer = document.querySelector('[data-lc-drawer]');
  var token = (document.querySelector('meta[name="csrf-token"]') || {}).content || '';
  var state = {
    tab: C.tab, range: C.range, from: C.from || '', to: C.to || '',
    q: {}, page: {}, chat: {}, last: {}, saved: {}, savedId: {}, mode: {}
  };
  if (C.q && C.tab !== 'overview') state.q[C.tab] = C.q;
  var PALETTE = ['#2F7FC8', '#0EAD78', '#D9792B', '#6C4BDD', '#E5484D', '#F2C400', '#00A8B3', '#B06AB3', '#8E8A82', '#5B8C5A'];
  var SEMANTIC = {
    failure: '#E5484D', failed: '#E5484D', error: '#E5484D', err: '#E5484D', bounced: '#E5484D', rejected: '#E5484D', undelivered: '#E5484D',
    denied: '#D9792B', warn: '#F2C400', skipped: '#F2C400', blocked: '#D9792B', queued: '#8E8A82', cancelled: '#8E8A82',
    success: '#0EAD78', sent: '#0EAD78', delivered: '#0EAD78', ok: '#0EAD78', info: '#B9B5AC', read: '#2F7FC8', other: '#C9C5BC'
  };
  var DEFAULT_SPLIT = { activity: 'outcome', messages: 'status', system: 'level', staff: null };

  // ── small helpers ──────────────────────────────────────────────────────────
  function el(tag, props) {
    var n = document.createElement(tag);
    if (props) Object.keys(props).forEach(function (k) {
      var v = props[k];
      if (v == null || v === false) return;
      if (k === 'class') n.className = v;
      else if (k === 'text') n.textContent = v;
      else if (k === 'style') n.setAttribute('style', v);
      else if (k.slice(0, 2) === 'on' && typeof v === 'function') n.addEventListener(k.slice(2), v);
      else if (k === 'dataset') Object.keys(v).forEach(function (d) { n.dataset[d] = v[d]; });
      else n.setAttribute(k, v === true ? '' : v);
    });
    for (var i = 2; i < arguments.length; i++) add(n, arguments[i]);
    return n;
  }
  function add(n, c) {
    if (c == null || c === false) return;
    if (Array.isArray(c)) { c.forEach(function (x) { add(n, x); }); return; }
    n.appendChild(typeof c === 'string' || typeof c === 'number' ? document.createTextNode(String(c)) : c);
  }
  function svg(tag, attrs) {
    var n = document.createElementNS('http://www.w3.org/2000/svg', tag);
    Object.keys(attrs || {}).forEach(function (k) { n.setAttribute(k, attrs[k]); });
    for (var i = 2; i < arguments.length; i++) if (arguments[i]) n.appendChild(arguments[i]);
    return n;
  }
  function icon(name) { return el('i', { class: 'ic ic-sm ' + name, 'aria-hidden': 'true' }); }
  function num(v, d) {
    if (v == null || v === '') return '—';
    var n = Number(v);
    if (!isFinite(n)) return String(v);
    return n.toLocaleString(undefined, { maximumFractionDigits: d == null ? (Math.abs(n) < 10 && n % 1 ? 2 : 1) : d });
  }
  function clear(n) { while (n.firstChild) n.removeChild(n.firstChild); return n; }
  function card(cls) { return el('section', { class: 'sl-card ' + (cls || '') }); }
  function cardHead(title, sub, right) {
    return el('div', { class: 'lc-ch' }, el('div', null, el('h2', { class: 'sl-ct', text: title }), sub ? el('div', { class: 'mut sm', text: sub }) : null), right || null);
  }
  function empty(text, ic) { return el('div', { class: 'sl-empty' }, el('span', { class: 'sl-tile' }, icon(ic || 'i-search')), text); }
  function busy(n, text) { clear(n); n.appendChild(el('div', { class: 'lc-busy' }, el('span', { class: 'lc-spin' }), text || 'Loading…')); }
  function errorBox(n, msg) { clear(n); n.appendChild(el('div', { class: 'lc-err' }, icon('i-alert'), msg || 'Something went wrong.')); }
  function toast(msg, bad) { if (window.SL && SL.toast) SL.toast(msg, bad); else if (bad) alert(msg); }
  function srcLabel(s) { return (C.sources[s] || {}).label || s; }
  function noun(s) { return (C.sources[s] || {}).noun || 'rows'; }
  function quote(v) {
    v = String(v);
    return /[\s"|:()]/.test(v) || v === '' ? '"' + v.replace(/"/g, '') + '"' : v;
  }
  function filterPart(q) { return String(q || '').split(/\s\|\s/)[0].trim(); }
  function sevClass(s) { return s === 'high' ? 'bad' : (s === 'med' ? 'warn' : ''); }
  function colorFor(name, i) { return SEMANTIC[String(name).toLowerCase()] || PALETTE[i % PALETTE.length]; }

  function windowParams() { return { range: state.range, from: state.from, to: state.to }; }
  function api(action, params) {
    var fd = new FormData();
    fd.append('action', action);
    fd.append('_csrf_token', token);
    var p = Object.assign({}, windowParams(), params || {});
    Object.keys(p).forEach(function (k) { if (p[k] != null) fd.append(k, p[k]); });
    return fetch(C.endpoint, { method: 'POST', body: fd, credentials: 'same-origin', headers: { 'X-CSRF-Token': token, 'X-Requested-With': 'XMLHttpRequest' } })
      .then(function (r) { return r.json().catch(function () { return { ok: false, error: 'Unexpected reply from the server (' + r.status + ').' }; }); })
      .catch(function () { return { ok: false, error: 'The server could not be reached.' }; });
  }
  function syncUrl() {
    var u = new URL(location.href);
    u.searchParams.set('tab', state.tab);
    u.searchParams.set('range', state.range);
    ['from', 'to'].forEach(function (k) { if (state.range === 'custom' && state[k]) u.searchParams.set(k, state[k]); else u.searchParams.delete(k); });
    var q = state.q[state.tab];
    if (q) u.searchParams.set('q', q); else u.searchParams.delete('q');
    history.replaceState(null, '', u.pathname + '?' + u.searchParams.toString());
  }
  function aiRender(target, text) {
    clear(target);
    if (window.SL && SL.aiResponse) SL.aiResponse.render(target, text);
    else target.appendChild(el('pre', { class: 'lc-pre', text: text }));
    // Inline `queries` in AI answers become runnable.
    target.querySelectorAll('code').forEach(function (code) {
      var t = code.textContent.trim();
      if (state.tab === 'overview' || t.length < 4 || t.length > 400) return;
      if (!/[:|]/.test(t)) return;
      code.classList.add('lc-runnable');
      code.title = 'Run this query';
      code.addEventListener('click', function () { setQuery(state.tab, t, true); });
    });
  }

  // ── header: range, tabs, alerts ───────────────────────────────────────────
  root.querySelectorAll('[data-lc-ranges] [data-range]').forEach(function (b) {
    b.addEventListener('click', function () {
      root.querySelectorAll('[data-lc-ranges] [data-range]').forEach(function (x) { x.classList.toggle('on', x === b); });
      state.range = b.dataset.range;
      root.querySelector('[data-lc-custom]').hidden = state.range !== 'custom';
      if (state.range === 'custom' && (!state.from || !state.to)) {
        var t = new Date(), f = new Date(Date.now() - 7 * 864e5);
        state.to = state.to || t.toISOString().slice(0, 10);
        state.from = state.from || f.toISOString().slice(0, 10);
        root.querySelector('[data-lc-from]').value = state.from;
        root.querySelector('[data-lc-to]').value = state.to;
      }
      state.page = {};
      render();
    });
  });
  ['from', 'to'].forEach(function (k) {
    root.querySelector('[data-lc-' + k + ']').addEventListener('change', function (e) { state[k] = e.target.value; if (state.range === 'custom') render(); });
  });
  root.querySelectorAll('[data-lc-tab]').forEach(function (b) {
    b.addEventListener('click', function () { switchTab(b.dataset.lcTab); });
  });
  function switchTab(t, q) {
    if (C.tabs.indexOf(t) < 0) return;
    state.tab = t;
    if (q != null) { state.q[t] = q; state.page[t] = 1; }
    root.querySelectorAll('[data-lc-tab]').forEach(function (x) { var on = x.dataset.lcTab === t; x.classList.toggle('on', on); x.setAttribute('aria-selected', on ? 'true' : 'false'); });
    render();
  }
  root.querySelector('[data-lc-alerts]').addEventListener('click', showAlerts);
  function refreshAlertCount() {
    api('alerts').then(function (j) {
      var n = root.querySelector('[data-lc-alert-count]');
      var recent = (j.alerts || []).filter(function (a) { return Date.now() - new Date(a.at.replace(' ', 'T')).getTime() < 864e5; }).length;
      n.textContent = recent; n.hidden = !recent;
    });
  }
  function showAlerts() {
    openDrawer('Alerts');
    var b = drawerBody();
    busy(b);
    api('alerts').then(function (j) {
      clear(b);
      b.appendChild(el('p', { class: 'mut sm', text: 'A saved query with an alert threshold is checked by the cron job cron/log_center_alerts.php. When its row count over its window reaches the threshold, an alert is recorded here.' }));
      if (!j.alerts || !j.alerts.length) { b.appendChild(empty('No alerts have fired yet.', 'i-bell')); return; }
      j.alerts.forEach(function (a) {
        b.appendChild(el('div', { class: 'lc-alert' },
          el('div', { class: 'row g8' }, el('span', { class: 'sl-badge bad', text: num(a.value) + ' ≥ ' + num(a.threshold) }), el('b', { class: 'fw5', text: a.name }), el('span', { class: 'grow' }), el('span', { class: 'mut sm', text: a.ago })),
          el('div', { class: 'row g8 sm' }, el('span', { class: 'mut', text: srcLabel(a.source) }), el('code', { class: 'lc-runnable', text: a.q, onclick: function () { closeDrawer(); switchTab(a.source, a.q); } }))));
      });
    });
  }

  // ── drawer ────────────────────────────────────────────────────────────────
  function openDrawer(title) {
    drawer.hidden = false;
    drawer.querySelector('[data-lc-drawer-title]').textContent = title;
    document.body.classList.add('lc-drawer-open');
    return drawerBody();
  }
  function drawerBody() { return drawer.querySelector('[data-lc-drawer-body]'); }
  function closeDrawer() { drawer.hidden = true; document.body.classList.remove('lc-drawer-open'); }
  drawer.querySelector('[data-lc-drawer-close]').addEventListener('click', closeDrawer);
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && !drawer.hidden) closeDrawer();
    if (e.key === '/' && !/INPUT|TEXTAREA|SELECT/.test((document.activeElement || {}).tagName || '')) {
      var qi = body.querySelector('[data-lc-q]');
      if (qi) { e.preventDefault(); qi.focus(); }
    }
  });

  // ── render dispatcher ─────────────────────────────────────────────────────
  function render() {
    syncUrl();
    clear(body);
    if (state.tab === 'overview') renderOverview();
    else renderSource(state.tab);
  }

  // ── overview ──────────────────────────────────────────────────────────────
  function renderOverview() {
    if (C.ai) body.appendChild(aiAskCard('all', 'Ask anything about your logs', 'e.g. "Who deleted packages this week and was any of it unusual?" or "Why are WhatsApp messages failing?"'));
    var grid = el('div', { class: 'lc-ov-grid', 'data-masonry': '' });
    body.appendChild(grid);
    var alertsCard = card('lc-ov-alerts');
    busy(grid, 'Reading every log…');
    api('overview').then(function (j) {
      clear(grid);
      if (!j.ok) { errorBox(grid, j.error); return; }
      j.sources.forEach(function (s) {
        var cd = card('lc-ov-card col g12');
        cd.appendChild(cardHead(s.label, s.ready ? null : 'Not installed yet — run the database upgrade', el('button', { class: 'sl-btn ghost sm', type: 'button', onclick: function () { switchTab(s.source); } }, 'Open ', icon('i-right'))));
        var tiles = el('div', { class: 'lc-mini-tiles' });
        s.kpis.forEach(function (k) { tiles.appendChild(kpiTile(k, s.source, true)); });
        cd.appendChild(tiles);
        var list = el('div', { class: 'col g6' });
        if (!s.anomalies.length) list.appendChild(el('div', { class: 'lc-ok-line' }, icon('i-check'), 'Nothing unusual detected'));
        s.anomalies.forEach(function (a) { list.appendChild(anomalyRow(a, s.source)); });
        cd.appendChild(el('div', { class: 'lc-sub-h', text: 'Findings' }));
        cd.appendChild(list);
        grid.appendChild(cd);
      });
      clear(alertsCard);
      alertsCard.appendChild(cardHead('Recent alerts', 'From saved queries with a threshold'));
      if (!j.alerts.length) alertsCard.appendChild(el('div', { class: 'mut sm', text: 'No alerts yet. Save a query with an alert threshold to be warned when it fires.' }));
      j.alerts.forEach(function (a) {
        alertsCard.appendChild(el('div', { class: 'lc-alert' }, el('span', { class: 'sl-badge bad', text: num(a.value) }), el('b', { class: 'fw5', text: a.name }), el('span', { class: 'mut sm', text: srcLabel(a.source) + ' · ' + a.ago }),
          el('code', { class: 'lc-runnable', text: a.q, onclick: function () { switchTab(a.source, a.q); } })));
      });
      grid.appendChild(alertsCard);
    });
  }

  // ── source tab ────────────────────────────────────────────────────────────
  function renderSource(src) {
    var meta = C.sources[src];
    if (!meta.ready) { body.appendChild(card().appendChild(empty('The ' + meta.label + ' log is not installed yet. Run the database upgrade to start recording.', 'i-database')).parentNode); return; }
    var kpis = el('div', { class: 'lc-tiles' });
    body.appendChild(kpis);
    loadKpis(src, kpis);
    if (src === 'staff') body.appendChild(staffPanels());
    if (src === 'system') body.appendChild(systemPanels());
    if (src === 'messages') body.appendChild(messagePanels());
    if (src === 'activity' || src === 'messages') body.appendChild(traceCard(src));
    var split = el('div', { class: 'lc-split' });
    var main = el('div', { class: 'lc-main col g12' });
    var side = el('aside', { class: 'lc-side col g12' });
    split.appendChild(main); split.appendChild(side);
    body.appendChild(split);
    main.appendChild(explorer(src));
    if (C.ai) main.appendChild(aiAskCard(src, 'Ask ' + C.king + ' about the ' + meta.label.toLowerCase() + ' log', askHint(src)));
    var anomCard = card('col g8');
    anomCard.appendChild(cardHead('Anomalies', 'Detected automatically for this range'));
    var anomList = el('div', { class: 'col g6' });
    anomCard.appendChild(anomList);
    side.appendChild(anomCard);
    var facetCard = card('col g10');
    facetCard.appendChild(cardHead('Fields', 'Top values for the current filter — click to filter, Alt-click to exclude'));
    var facetBox = el('div', { class: 'col g12', 'data-lc-facets': '' });
    facetCard.appendChild(facetBox);
    side.appendChild(facetCard);
    busy(anomList, 'Looking for anything unusual…');
    api('anomalies', { source: src }).then(function (j) {
      clear(anomList);
      if (!j.ok) { errorBox(anomList, j.error); return; }
      if (!j.anomalies.length) anomList.appendChild(el('div', { class: 'lc-ok-line' }, icon('i-check'), 'Nothing unusual in this range'));
      j.anomalies.forEach(function (a) { anomList.appendChild(anomalyRow(a, src)); });
    });
    runQuery(src);
  }
  function askHint(src) {
    return {
      activity: 'e.g. "Who changed the most shipment statuses yesterday?" or "Is anyone working at odd hours?"',
      messages: 'e.g. "Why did messages fail this week?" or "Which customers got too many messages?"',
      system: 'e.g. "What is breaking right now and where should I start?"',
      staff: 'e.g. "Who is falling behind and why?" or "Compare Ama and Kofi this month"'
    }[src] || '';
  }

  function kpiTile(k, src, mini) {
    var ch = k.change;
    var up = ch != null && ch > 0, down = ch != null && ch < 0;
    var good = k.bad ? down : up, bad = k.bad ? up : down;
    var t = el(k.q != null && k.q !== '' ? 'button' : 'div', { class: 'lc-tile' + (mini ? ' mini' : ''), type: 'button', title: k.q ? 'Show these ' + noun(src) : null,
      onclick: k.q ? function () { switchTab(src, k.q); } : null },
      el('small', { text: k.label }),
      el('b', { text: num(k.value) }),
      el('span', { class: 'lc-delta ' + (good ? 'up' : (bad ? 'down' : '')) }, ch == null ? 'new' : (ch === 0 ? '± 0%' : (ch > 0 ? '▲ ' : '▼ ') + Math.abs(ch) + '%'), el('span', { class: 'mut', text: ' vs previous' })),
      !mini && k.hint ? el('small', { class: 'mut', text: k.hint }) : null);
    return t;
  }
  function loadKpis(src, box) {
    busy(box, 'Counting…');
    api('kpis', { source: src }).then(function (j) {
      clear(box);
      if (!j.ok) { errorBox(box, j.error); return; }
      j.kpis.forEach(function (k) { box.appendChild(kpiTile(k, src)); });
    });
  }
  function anomalyRow(a, src) {
    return el('div', { class: 'lc-anom sev-' + a.sev },
      el('div', { class: 'row g8 top' },
        el('span', { class: 'lc-sev ' + sevClass(a.sev), text: a.sev === 'high' ? 'High' : (a.sev === 'med' ? 'Medium' : 'Low') }),
        el('div', { class: 'grow col g2' }, el('b', { class: 'fw5 sm', text: a.title }), el('span', { class: 'mut sm', text: a.detail }))),
      a.q ? el('button', { type: 'button', class: 'lc-link sm', onclick: function () { switchTab(src, a.q); } }, icon('i-search'), 'Investigate') : null);
  }

  // ── explorer: query bar, results, facets ──────────────────────────────────
  function explorer(src) {
    var cd = card('flush lc-explorer');
    var bar = el('div', { class: 'lc-qbar' });
    var mode = state.mode[src] || 'lql';
    var seg = el('div', { class: 'sl-seg boxed lc-mode' },
      el('button', { type: 'button', class: mode === 'lql' ? 'on' : '', 'data-m': 'lql' }, icon('i-terminal'), 'Query'),
      C.ai ? el('button', { type: 'button', class: mode === 'ai' ? 'on' : '', 'data-m': 'ai' }, icon('i-ai'), 'Plain English') : null);
    var ta = el('textarea', { class: 'lc-q mono', rows: '1', spellcheck: 'false', autocomplete: 'off', 'data-lc-q': '', 'aria-label': 'Query',
      placeholder: mode === 'ai' ? 'Describe what you want, e.g. failed sign-ins from new IP addresses this week' : 'e.g. outcome:failure | top 10 user   (press / to focus, Enter to run)' });
    ta.value = mode === 'ai' ? '' : (state.q[src] || '');
    var run = el('button', { type: 'button', class: 'sl-btn', 'data-lc-run': '' }, icon(mode === 'ai' ? 'i-ai' : 'i-play'), mode === 'ai' ? 'Translate & run' : 'Run');
    var sug = el('div', { class: 'lc-sug', hidden: true, role: 'listbox' });
    bar.appendChild(seg);
    bar.appendChild(el('div', { class: 'lc-qwrap' }, ta, sug));
    bar.appendChild(run);
    var tools = el('div', { class: 'row g6 lc-qtools' },
      el('button', { type: 'button', class: 'sl-btn ghost sm', onclick: function () { saveDialog(src); } }, icon('i-star'), 'Save'),
      C.canExport ? el('a', { class: 'sl-btn ghost sm', href: '#', 'data-export': '', onclick: function (e) { e.preventDefault(); exportCsv(src); } }, icon('i-download'), 'CSV') : null,
      el('button', { type: 'button', class: 'sl-btn ghost sm', onclick: function () { setQuery(src, '', true); } }, icon('i-x'), 'Clear'));
    bar.appendChild(tools);
    cd.appendChild(bar);
    var lib = el('div', { class: 'lc-lib', 'data-lc-lib': '' });
    cd.appendChild(lib);
    var metaLine = el('div', { class: 'lc-meta', 'data-lc-meta': '' });
    cd.appendChild(metaLine);
    cd.appendChild(el('div', { class: 'lc-chart', 'data-lc-chart': '' }));
    cd.appendChild(el('div', { class: 'lc-results', 'data-lc-results': '' }));
    cd.appendChild(el('div', { class: 'lc-pager-box', 'data-lc-pager': '' }));

    seg.querySelectorAll('button').forEach(function (b) {
      b.addEventListener('click', function () { state.mode[src] = b.dataset.m; render(); });
    });
    var go = function () {
      sug.hidden = true;
      if ((state.mode[src] || 'lql') === 'ai') return translate(src, ta.value.trim(), run);
      state.q[src] = ta.value.trim();
      state.page[src] = 1;
      state.savedId[src] = null;
      syncUrl();
      runQuery(src);
    };
    run.addEventListener('click', go);
    ta.addEventListener('keydown', function (e) {
      if (!sug.hidden && (e.key === 'ArrowDown' || e.key === 'ArrowUp' || e.key === 'Tab')) {
        var items = sug.querySelectorAll('[role=option]'), cur = sug.querySelector('.on'), i = Array.prototype.indexOf.call(items, cur);
        if (e.key === 'Tab') { var pick = cur || items[0]; if (pick) { e.preventDefault(); pick.click(); } return; }
        e.preventDefault();
        i = e.key === 'ArrowDown' ? Math.min(items.length - 1, i + 1) : Math.max(0, i - 1);
        items.forEach(function (x, j) { x.classList.toggle('on', j === i); });
        return;
      }
      if (e.key === 'Enter' && !e.shiftKey) {
        e.preventDefault();
        var cur2 = !sug.hidden && sug.querySelector('.on');
        if (cur2) { cur2.click(); return; }
        go();
      }
      if (e.key === 'Escape') sug.hidden = true;
    });
    ta.addEventListener('input', function () { grow(ta); if ((state.mode[src] || 'lql') === 'lql') suggest(src, ta, sug); });
    ta.addEventListener('blur', function () { setTimeout(function () { sug.hidden = true; }, 150); });
    setTimeout(function () { grow(ta); }, 0);
    loadLibrary(src, lib);
    return cd;
  }
  function grow(ta) { ta.style.height = 'auto'; ta.style.height = Math.min(160, ta.scrollHeight) + 'px'; }

  var COMMANDS = ['stats count by ', 'top 10 ', 'rare 10 ', 'timechart span=1h by ', 'sessions gap=30m', 'sort -', 'head 20', 'fields ', 'dedup '];
  var PSEUDO = ['last:', 'since:', 'from:', 'to:', 'on:', 'has:', 'missing:'];
  function suggest(src, ta, box) {
    var pos = ta.selectionStart, text = ta.value.slice(0, pos);
    var m = text.match(/([A-Za-z_]*)$/), word = m ? m[1] : '';
    var afterPipe = /\|\s*([a-z]*)$/i.exec(text);
    var items = [];
    if (afterPipe) {
      COMMANDS.forEach(function (c) { if (c.indexOf(afterPipe[1].toLowerCase()) === 0) items.push({ label: c.trim(), insert: c, hint: 'command', replace: afterPipe[1].length }); });
    } else if (word.length >= 1 && !/[:=<>~]$/.test(text.slice(0, pos - word.length))) {
      var lw = word.toLowerCase();
      C.sources[src].fields.forEach(function (f) {
        var hit = f.name.indexOf(lw) === 0 || (f.alias || []).some(function (a) { return a.indexOf(lw) === 0; });
        if (hit) items.push({ label: f.name, insert: f.name + ':', hint: f.label + ' · ' + f.type, replace: word.length });
      });
      PSEUDO.forEach(function (p) { if (p.indexOf(lw) === 0) items.push({ label: p, insert: p, hint: 'filter', replace: word.length }); });
    } else {
      var fm = /([a-z_]+):([^\s"]*)$/i.exec(text);
      var facets = state.last[src + ':facets'];
      if (fm && facets) {
        var f = facets.filter(function (x) { return x.field === fm[1].toLowerCase(); })[0];
        if (f) f.values.forEach(function (v) {
          if (v.v !== '' && String(v.v).toLowerCase().indexOf(fm[2].toLowerCase()) === 0) items.push({ label: v.v, insert: quote(v.v) + ' ', hint: num(v.n) + ' ' + noun(src), replace: fm[2].length });
        });
      }
    }
    items = items.slice(0, 8);
    clear(box);
    if (!items.length) { box.hidden = true; return; }
    items.forEach(function (it, i) {
      box.appendChild(el('div', { role: 'option', onmousedown: function (e) { e.preventDefault(); }, onclick: function () {
        var before = ta.value.slice(0, pos - it.replace), after = ta.value.slice(pos);
        ta.value = before + it.insert + after;
        var p = (before + it.insert).length;
        ta.setSelectionRange(p, p); ta.focus(); box.hidden = true; grow(ta);
      } }, el('span', { class: 'mono', text: it.label }), el('span', { class: 'mut sm', text: it.hint })));
    });
    box.hidden = false;
  }

  function setQuery(src, q, run) {
    state.q[src] = q;
    state.page[src] = 1;
    state.mode[src] = 'lql';
    if (state.tab !== src) { switchTab(src, q); return; }
    var ta = body.querySelector('[data-lc-q]');
    if (ta) { ta.value = q; grow(ta); }
    var segOn = body.querySelector('.lc-mode .on');
    if (segOn && segOn.dataset.m !== 'lql') { render(); return; }
    syncUrl();
    if (run) runQuery(src);
    var ex = body.querySelector('.lc-explorer');
    if (ex && ex.getBoundingClientRect().top < 0) ex.scrollIntoView({ behavior: 'smooth', block: 'start' });
  }
  function addFilter(src, field, value, exclude, dropCommands) {
    var q = state.q[src] || '';
    var parts = q.split(/\s\|\s/);
    var f = parts.shift().trim();
    var term = value === '(empty)' || value === '' ? (exclude ? 'has:' : 'missing:') + field : (exclude ? '-' : '') + field + ':' + quote(value);
    if ((' ' + f + ' ').indexOf(' ' + term + ' ') < 0) f = (f + ' ' + term).trim();
    setQuery(src, dropCommands || !parts.length ? f : [f].concat(parts).join(' | '), true);
  }

  function translate(src, question, btn) {
    if (question.length < 3) return;
    btn.disabled = true;
    var meta = body.querySelector('[data-lc-meta]');
    clear(meta).appendChild(el('span', { class: 'lc-busy' }, el('span', { class: 'lc-spin' }), C.king + ' is writing the query…'));
    api('ai_translate', { source: src, question: question }).then(function (j) {
      btn.disabled = false;
      if (!j.ok) { errorBox(meta, j.error); return; }
      state.mode[src] = 'lql';
      state.q[src] = j.query;
      render();
      setTimeout(function () {
        var m = body.querySelector('[data-lc-meta]');
        if (m && j.explain) m.insertBefore(el('div', { class: 'lc-ai-note' }, icon('i-ai'), el('span', { text: j.explain })), m.firstChild);
      }, 400);
    });
  }

  function runQuery(src) {
    var meta = body.querySelector('[data-lc-meta]'), results = body.querySelector('[data-lc-results]'), chart = body.querySelector('[data-lc-chart]'), pager = body.querySelector('[data-lc-pager]');
    if (!results) return;
    var q = state.q[src] || '';
    busy(results, 'Running…');
    clear(meta); clear(pager);
    api('query', { source: src, q: q, page: state.page[src] || 1, per: 50, saved_id: state.savedId[src] || '' }).then(function (j) {
      state.last[src] = j;
      clear(results);
      if (!j.ok) { errorBox(results, j.error); (j.warnings || []).forEach(function (w) { meta.appendChild(el('div', { class: 'lc-warn' }, icon('i-alert'), w)); }); return; }
      renderMeta(src, j, meta);
      renderResult(src, j, results, chart);
      if (j.total > j.per && j.mode !== 'chart') pager.appendChild(pagerEl(src, j));
    });
    loadFacets(src, filterPart(q));
  }
  function renderMeta(src, j, meta) {
    clear(meta);
    var what = j.mode === 'rows' ? noun(src) : (j.mode === 'chart' ? noun(src) + ' charted' : 'groups');
    meta.appendChild(el('div', { class: 'row g10 wrap' },
      el('span', { class: 'lc-count-pill', text: num(j.total) + ' ' + what }),
      j.grand ? el('span', { class: 'mut sm', text: 'of ' + num(j.grand) + ' ' + noun(src) }) : null,
      j.window ? el('span', { class: 'mut sm', text: j.window[0] + ' → ' + j.window[1] }) : el('span', { class: 'mut sm', text: 'time set by the query' }),
      el('span', { class: 'mut sm', text: j.took + ' ms' }),
      j.note ? el('span', { class: 'lc-warn sm', text: j.note }) : null,
      j.effective && j.effective !== filterPart(j.query) ? el('span', { class: 'mut sm mono lc-eff', title: 'How the filter was read', text: 'filter: ' + j.effective }) : null));
    (j.warnings || []).forEach(function (w) { meta.appendChild(el('div', { class: 'lc-warn' }, icon('i-alert'), w)); });
  }
  function pagerEl(src, j) {
    var pages = Math.ceil(j.total / j.per), p = j.page;
    var box = el('div', { class: 'sl-pager' }, el('span', { text: 'Showing ' + num((p - 1) * j.per + 1) + '–' + num(Math.min(j.total, p * j.per)) + ' of ' + num(j.total) }));
    var pg = el('div', { class: 'sl-pg' });
    var go = function (n) { return function (e) { e.preventDefault(); state.page[src] = n; runQuery(src); }; };
    if (p > 1) pg.appendChild(el('a', { href: '#', onclick: go(p - 1), 'aria-label': 'Previous page', text: '‹' }));
    var s = Math.max(1, p - 2), e = Math.min(pages, s + 4);
    for (var i = s; i <= e; i++) pg.appendChild(el('a', { href: '#', class: i === p ? 'on' : '', onclick: go(i), text: String(i) }));
    if (p < pages) pg.appendChild(el('a', { href: '#', onclick: go(p + 1), 'aria-label': 'Next page', text: '›' }));
    box.appendChild(pg);
    return box;
  }

  function renderResult(src, j, results, chartBox) {
    clear(chartBox);
    if (j.mode === 'chart') {
      chartBox.appendChild(timechart(j.chart, function (label) { drillTime(src, label, j.chart.span); }));
      results.appendChild(table(src, j, true));
      return;
    }
    if (j.mode === 'table') {
      if (j.group && j.group.length === 1 && j.rows.length > 1 && j.kind !== 'sessions') chartBox.appendChild(hbars(src, j));
      results.appendChild(table(src, j, false));
      return;
    }
    // raw rows: a volume chart of the same filter, split by the source's natural field.
    var split = DEFAULT_SPLIT[src];
    var fq = filterPart(j.query);
    var cq = (fq ? fq + ' ' : '') + '| timechart' + (src === 'staff' ? ' span=1d sum(active)' : '') + (split ? ' by ' + split : '');
    var holder = el('div', { class: 'lc-chart-sm' });
    chartBox.appendChild(holder);
    api('query', { source: src, q: cq }).then(function (c) {
      if (c.ok && c.chart && c.chart.labels.length > 1) holder.appendChild(timechart(c.chart, function (label) { drillTime(src, label, c.chart.span); }, true));
    });
    if (!j.rows.length) { results.appendChild(empty('No ' + noun(src) + ' match this query in the selected range.', 'i-search')); return; }
    results.appendChild(table(src, j, false));
  }
  function drillTime(src, label, span) {
    var sec = { m: 60, h: 3600, d: 86400, w: 604800 }[span.slice(-1)] * parseInt(span, 10);
    var a = new Date(label.replace(' ', 'T'));
    var b = new Date(a.getTime() + sec * 1000 - 1000);
    var f = function (d) { var p = function (n) { return String(n).padStart(2, '0'); }; return d.getFullYear() + '-' + p(d.getMonth() + 1) + '-' + p(d.getDate()) + ' ' + p(d.getHours()) + ':' + p(d.getMinutes()); };
    var q = filterPart(state.q[src] || '').replace(/\b(last|since|from|to|on):("[^"]*"|\S+)/g, '').trim();
    setQuery(src, (q + ' from:"' + f(a) + '" to:"' + f(b) + '"').trim(), true);
  }

  function cellValue(col, v) {
    if (v == null || v === '') return '—';
    if (col.type === 'num' || col.type === 'int') return num(v);
    return String(v);
  }
  function table(src, j, isChart) {
    var cols = j.columns || [];
    var wrap = el('div', { class: 'sl-tw lc-tw' });
    var t = el('table', { class: 'sl-table lc-table' });
    var thr = el('tr');
    var barCol = cols.filter(function (c) { return c.bar; })[0];
    var max = 1;
    if (barCol) j.rows.forEach(function (r) { max = Math.max(max, Number(r[barCol.key]) || 0); });
    cols.forEach(function (c) {
      var th = el('th', { class: c.type === 'num' || c.type === 'int' ? 'num' : '', text: c.label, title: 'Sort by ' + c.label });
      if (!isChart) th.addEventListener('click', function () {
        var q = state.q[src] || '';
        var key = c.key;
        var cur = /\|\s*sort\s+(-?)(\w+)\s*$/.exec(q);
        var desc = !(cur && cur[2] === key && cur[1] === '-');
        q = q.replace(/\s\|\s*sort\s+[^|]*$/, '');
        setQuery(src, q + ' | sort ' + (desc ? '-' : '') + key, true);
      });
      thr.appendChild(th);
    });
    t.appendChild(el('thead', null, thr));
    var tb = el('tbody');
    j.rows.forEach(function (r) {
      var tr = el('tr', { class: r._level ? 'lv-' + r._level : '' });
      cols.forEach(function (c) {
        var v = r[c.key];
        var td = el('td', { class: (c.type === 'num' || c.type === 'int' ? 'num ' : '') + (c.type === 'time' ? 'mono sm ' : '') + (c.type === 'text' ? 'lc-wrap ' : '') });
        if (c === barCol) {
          td.appendChild(el('span', { class: 'lc-bar' }, el('i', { style: 'width:' + Math.max(1, Math.round((Number(v) || 0) / max * 100)) + '%' }), el('span', { text: num(v) })));
        } else if (c.filter && v != null && v !== '') {
          var a = el('button', { type: 'button', class: 'lc-cell', text: cellValue(c, v), title: 'Filter on ' + c.label + ' (Alt: exclude)' });
          a.addEventListener('click', function (e) { e.stopPropagation(); addFilter(src, c.key, v, e.altKey, j.mode !== 'rows'); });
          if (c.key === 'outcome' || c.key === 'status' || c.key === 'level') a.classList.add('lc-pill', 'p-' + String(v).toLowerCase());
          td.appendChild(a);
        } else {
          td.textContent = cellValue(c, v);
          if (typeof v === 'string' && v.length > 60) td.title = v;
        }
        tr.appendChild(td);
      });
      if (j.mode === 'rows' && r.id != null) {
        tr.classList.add('lc-click');
        tr.tabIndex = 0;
        var open = function () { openDetail(src, r.id); };
        tr.addEventListener('click', open);
        tr.addEventListener('keydown', function (e) { if (e.key === 'Enter') open(); });
      } else if (j.kind === 'sessions') {
        tr.classList.add('lc-click');
        tr.addEventListener('click', function () { setQuery(src, 'user:' + quote(r.user) + ' from:"' + r.start + '" to:"' + r.end + '"', true); });
      }
      tb.appendChild(tr);
    });
    if (!j.rows.length) tb.appendChild(el('tr', null, el('td', { colspan: String(Math.max(1, cols.length)) }, empty('No results.', 'i-search'))));
    t.appendChild(tb);
    wrap.appendChild(t);
    return wrap;
  }

  // ── charts ────────────────────────────────────────────────────────────────
  function timechart(ch, onPick, small) {
    var W = 1000, H = small ? 150 : 230, L = 44, R = 10, T = 10, B = 26;
    var n = ch.labels.length, series = ch.series.slice(0, 10);
    var wrap = el('div', { class: 'lc-tc' });
    if (!n || !series.length) { wrap.appendChild(el('div', { class: 'mut sm', text: 'Nothing to chart.' })); return wrap; }
    var stacked = ch.agg === 'count' || /^(sum|dc)_/.test(ch.agg) || ch.agg === 'count';
    var totals = ch.labels.map(function (_, i) { return series.reduce(function (s, x) { return s + (stacked ? x.data[i] : 0); }, 0); });
    var max = stacked ? Math.max.apply(null, totals.concat([1])) : Math.max.apply(null, series.map(function (s) { return Math.max.apply(null, s.data); }).concat([1]));
    var bw = (W - L - R) / n;
    var s = svg('svg', { viewBox: '0 0 ' + W + ' ' + H, class: 'lc-svg', role: 'img', 'aria-label': 'Chart over time', preserveAspectRatio: 'none' });
    for (var g = 0; g <= 4; g++) {
      var y = T + (H - T - B) * (1 - g / 4);
      s.appendChild(svg('line', { x1: L, x2: W - R, y1: y, y2: y, class: 'grid' }));
      var tx = svg('text', { x: L - 6, y: y + 4, 'text-anchor': 'end', class: 'ax' }); tx.textContent = num(max * g / 4, 0); s.appendChild(tx);
    }
    var tip = el('div', { class: 'lc-tip', hidden: true });
    if (stacked) {
      ch.labels.forEach(function (lab, i) {
        var y0 = H - B;
        var grp = svg('g', { class: 'col' });
        series.forEach(function (se, si) {
          var v = se.data[i];
          if (!v) return;
          var h = v / max * (H - T - B);
          y0 -= h;
          grp.appendChild(svg('rect', { x: L + i * bw + bw * 0.12, y: y0, width: Math.max(1, bw * 0.76), height: Math.max(0.5, h), fill: colorFor(se.name, si), rx: Math.min(3, bw / 6) }));
        });
        grp.appendChild(svg('rect', { x: L + i * bw, y: T, width: bw, height: H - T - B, fill: 'transparent', class: 'hit' }));
        grp.addEventListener('mouseenter', function (e) { showTip(tip, lab, series, i, e); });
        grp.addEventListener('mousemove', function (e) { moveTip(tip, e, wrap); });
        grp.addEventListener('mouseleave', function () { tip.hidden = true; });
        if (onPick) grp.addEventListener('click', function () { onPick(lab); });
        s.appendChild(grp);
      });
    } else {
      series.forEach(function (se, si) {
        var pts = se.data.map(function (v, i) { return (L + i * bw + bw / 2).toFixed(1) + ',' + (H - B - v / max * (H - T - B)).toFixed(1); }).join(' ');
        s.appendChild(svg('polyline', { points: pts, fill: 'none', stroke: colorFor(se.name, si), 'stroke-width': 2, 'vector-effect': 'non-scaling-stroke' }));
      });
      ch.labels.forEach(function (lab, i) {
        var hit = svg('rect', { x: L + i * bw, y: T, width: bw, height: H - T - B, fill: 'transparent', class: 'hit' });
        hit.addEventListener('mouseenter', function (e) { showTip(tip, lab, series, i, e); });
        hit.addEventListener('mousemove', function (e) { moveTip(tip, e, wrap); });
        hit.addEventListener('mouseleave', function () { tip.hidden = true; });
        if (onPick) hit.addEventListener('click', function () { onPick(lab); });
        s.appendChild(hit);
      });
    }
    var every = Math.max(1, Math.ceil(n / 10));
    ch.labels.forEach(function (lab, i) {
      if (i % every) return;
      var t = svg('text', { x: L + i * bw + bw / 2, y: H - 8, 'text-anchor': 'middle', class: 'ax' });
      t.textContent = shortLabel(lab, ch.span);
      s.appendChild(t);
    });
    wrap.appendChild(s);
    wrap.appendChild(tip);
    var lg = el('div', { class: 'lc-legend' });
    series.forEach(function (se, si) { lg.appendChild(el('span', null, el('i', { style: 'background:' + colorFor(se.name, si) }), se.name + ' · ' + num(se.sum))); });
    lg.appendChild(el('span', { class: 'mut', text: 'per ' + ch.span + (onPick ? ' · click a bar to zoom in' : '') }));
    wrap.appendChild(lg);
    return wrap;
  }
  function shortLabel(l, span) {
    var d = new Date(l.replace(' ', 'T'));
    if (isNaN(d)) return l;
    var unit = span.slice(-1);
    if (unit === 'd' || unit === 'w') return d.toLocaleDateString(undefined, { month: 'short', day: 'numeric' });
    if (unit === 'h' && parseInt(span, 10) >= 6) return d.toLocaleDateString(undefined, { day: 'numeric', month: 'short' }) + ' ' + String(d.getHours()).padStart(2, '0') + 'h';
    return String(d.getHours()).padStart(2, '0') + ':' + String(d.getMinutes()).padStart(2, '0');
  }
  function showTip(tip, lab, series, i) {
    clear(tip);
    tip.appendChild(el('b', { text: lab }));
    var tot = 0;
    series.forEach(function (se, si) {
      if (!se.data[i]) return;
      tot += se.data[i];
      tip.appendChild(el('div', null, el('i', { style: 'background:' + colorFor(se.name, si) }), se.name + ': ' + num(se.data[i])));
    });
    if (series.length > 1) tip.appendChild(el('div', { class: 'mut', text: 'Total ' + num(tot) }));
    tip.hidden = false;
  }
  function moveTip(tip, e, wrap) {
    var r = wrap.getBoundingClientRect();
    var x = e.clientX - r.left + 14, y = e.clientY - r.top + 10;
    if (x + 200 > r.width) x = e.clientX - r.left - 210;
    tip.style.left = x + 'px'; tip.style.top = y + 'px';
  }
  function hbars(src, j) {
    var f = j.group[0];
    var key = (j.columns.filter(function (c) { return c.bar; })[0] || {}).key || 'count';
    var rows = j.rows.slice(0, 15);
    var max = Math.max.apply(null, rows.map(function (r) { return Number(r[key]) || 0; }).concat([1]));
    var box = el('div', { class: 'lc-hbars' });
    rows.forEach(function (r, i) {
      box.appendChild(el('button', { type: 'button', class: 'lc-hbar', title: 'Filter on ' + r[f], onclick: function (e) { addFilter(src, f, r[f], e.altKey, true); } },
        el('span', { class: 'lab', text: String(r[f]) }),
        el('span', { class: 'track' }, el('i', { style: 'width:' + Math.max(1, (Number(r[key]) || 0) / max * 100) + '%;background:' + colorFor(r[f], i) })),
        el('span', { class: 'val mono', text: num(r[key]) + (r.percent != null ? '  ' + r.percent + '%' : '') })));
    });
    return box;
  }
  function heatmap(grid, max, onCell) {
    var days = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];
    var box = el('div', { class: 'lc-heat' });
    box.appendChild(el('span'));
    for (var h = 0; h < 24; h++) box.appendChild(el('span', { class: 'hh', text: h % 3 ? '' : String(h).padStart(2, '0') }));
    grid.forEach(function (row, d) {
      box.appendChild(el('span', { class: 'dd', text: days[d] }));
      row.forEach(function (v, h) {
        var a = max ? v / max : 0;
        var c = el('b', { title: days[d] + ' ' + String(h).padStart(2, '0') + ':00 · ' + num(v), style: 'opacity:' + (v ? (0.12 + a * 0.88).toFixed(2) : '1') + (v ? '' : ';background:var(--active)') });
        if (onCell && v) { c.classList.add('lc-click'); c.addEventListener('click', function () { onCell(d, h); }); }
        box.appendChild(c);
      });
    });
    return box;
  }
  function spark(vals, w, h, color) {
    var max = Math.max.apply(null, vals.concat([1]));
    var s = svg('svg', { viewBox: '0 0 ' + w + ' ' + h, width: w, height: h, class: 'lc-spark', 'aria-hidden': 'true' });
    var bw = w / Math.max(1, vals.length);
    vals.forEach(function (v, i) {
      var hh = v ? Math.max(1.5, v / max * (h - 1)) : 1;
      s.appendChild(svg('rect', { x: i * bw + 0.5, y: h - hh, width: Math.max(1, bw - 1), height: hh, fill: v ? (color || '#8E8A82') : 'var(--line)', rx: 1 }));
    });
    return s;
  }

  // ── facets ────────────────────────────────────────────────────────────────
  function loadFacets(src, q) {
    var box = body.querySelector('[data-lc-facets]');
    if (!box) return;
    busy(box, 'Reading fields…');
    api('facets', { source: src, q: q }).then(function (j) {
      clear(box);
      if (!j.ok) { errorBox(box, j.error); return; }
      state.last[src + ':facets'] = j.facets;
      j.facets.forEach(function (f) {
        var g = el('div', { class: 'lc-facet' }, el('div', { class: 'row between' }, el('b', { class: 'fw5 sm', text: f.label }), el('span', { class: 'mut sm', text: num(f.distinct) + ' distinct' })));
        if (!f.values.length) g.appendChild(el('div', { class: 'mut sm', text: '—' }));
        f.values.forEach(function (v) {
          var label = v.v === '' ? '(empty)' : (f.field === 'dow' ? ['', 'Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'][v.v] || v.v : v.v);
          g.appendChild(el('button', { type: 'button', class: 'lc-fv', title: 'Filter (Alt-click to exclude)', onclick: function (e) { addFilter(src, f.field, v.v, e.altKey, false); } },
            el('span', { class: 'lc-fv-bar', style: 'width:' + v.pct + '%' }),
            el('span', { class: 'lc-fv-l', text: label }),
            el('span', { class: 'lc-fv-n mono', text: num(v.n) + ' · ' + v.pct + '%' }),
            el('span', { class: 'lc-fv-x', title: 'Exclude', onclick: function (e) { e.stopPropagation(); addFilter(src, f.field, v.v, true, false); }, text: '⊖' })));
        });
        g.appendChild(el('button', { type: 'button', class: 'lc-link sm', onclick: function () { setQuery(src, (filterPart(state.q[src] || '') + ' | top 25 ' + f.field).trim(), true); } }, 'Top 25 ', icon('i-right')));
        box.appendChild(g);
      });
    });
  }

  // ── library & saved queries ───────────────────────────────────────────────
  function loadLibrary(src, box) {
    api('saved', { source: src }).then(function (j) {
      clear(box);
      if (!j.ok) return;
      state.saved[src] = j.saved;
      var mk = function (name, q, cls, extra, id) {
        return el('button', { type: 'button', class: 'lc-chip ' + (cls || ''), title: q, onclick: function () { state.savedId[src] = id || null; setQuery(src, q, true); } }, name, extra || null);
      };
      if (j.saved.length) {
        box.appendChild(el('span', { class: 'lc-lib-h', text: 'Saved' }));
        j.saved.forEach(function (s) {
          var extra = [];
          if (s.alert) extra.push(el('span', { class: 'lc-chip-al', title: 'Alerts at ' + s.alert.threshold + ' per ' + s.alert.window + (s.alert.value != null ? ' · last check ' + s.alert.value : '') }, icon('i-bell')));
          if (s.shared) extra.push(el('span', { class: 'mut', text: ' · shared' }));
          if (s.mine) extra.push(el('span', { class: 'lc-chip-x', title: 'Delete', onclick: function (e) {
            e.stopPropagation();
            SL.ask('Delete the saved query "' + s.name + '"?', 'Delete').then(function (yes) { if (!yes) return;
              api('delete_query', { source: src, id: s.id }).then(function (r) { if (r.ok) loadLibrary(src, box); else toast(r.error, true); });
            });
          }, text: '×' }));
          box.appendChild(mk(s.name, s.q, 'saved', extra, s.id));
        });
      }
      box.appendChild(el('span', { class: 'lc-lib-h', text: 'Library' }));
      j.library.forEach(function (l) { box.appendChild(mk(l.name, l.q)); });
    });
  }
  function saveDialog(src) {
    var q = (body.querySelector('[data-lc-q]') || {}).value || state.q[src] || '';
    if (!q.trim()) { toast('Write a query first.', true); return; }
    var b = openDrawer('Save query');
    clear(b);
    var f = el('form', { class: 'col g12' },
      el('label', { class: 'sl-field' }, el('span', { class: 'sl-lab', text: 'Name' }), el('input', { class: 'sl-in', name: 'name', required: true, maxlength: '120', placeholder: 'e.g. Deletions by staff' })),
      el('label', { class: 'sl-field' }, el('span', { class: 'sl-lab', text: 'Query' }), el('textarea', { class: 'sl-in mono lc-q', name: 'q', rows: '3' })),
      el('label', { class: 'row g8 sm' }, el('input', { type: 'checkbox', name: 'shared', value: '1' }), 'Share with everyone who can open this log'),
      el('div', { class: 'lc-sub-h', text: 'Alert (optional)' }),
      el('p', { class: 'mut sm', text: 'Record an alert when this filter matches at least this many ' + noun(src) + ' within the window. Checked by cron/log_center_alerts.php (run it every 5 minutes).' }),
      el('div', { class: 'row g8' },
        el('label', { class: 'sl-field grow' }, el('span', { class: 'sl-lab', text: 'Threshold' }), el('input', { class: 'sl-in mono', name: 'threshold', type: 'number', min: '1', placeholder: 'off' })),
        el('label', { class: 'sl-field grow' }, el('span', { class: 'sl-lab', text: 'Window' }), el('select', { class: 'sl-in', name: 'window' }, ['15m', '1h', '6h', '24h'].map(function (w) { return el('option', { value: w, text: w, selected: w === '1h' }); })))),
      el('div', { class: 'row g8' }, el('button', { class: 'sl-btn', type: 'submit' }, icon('i-check'), 'Save'), el('button', { class: 'sl-btn ghost', type: 'button', onclick: closeDrawer }, 'Cancel')));
    f.q.value = q;
    f.addEventListener('submit', function (e) {
      e.preventDefault();
      api('save_query', { source: src, name: f.name.value, q: f.q.value, shared: f.shared.checked ? 1 : '', threshold: f.threshold.value, window: f.window.value }).then(function (r) {
        if (!r.ok) { toast(r.error || 'Could not save.', true); return; }
        closeDrawer();
        toast('Saved.');
        var lib = body.querySelector('[data-lc-lib]');
        if (lib) loadLibrary(src, lib);
      });
    });
    b.appendChild(f);
    f.name.focus();
  }
  function exportCsv(src) {
    var u = new URL(C.endpoint, location.href);
    var p = Object.assign({ action: 'export', source: src, q: state.q[src] || '' }, windowParams());
    Object.keys(p).forEach(function (k) { if (p[k]) u.searchParams.set(k, p[k]); });
    location.href = u.toString();
  }

  // ── detail drawer ─────────────────────────────────────────────────────────
  function kv(obj, skip) {
    var g = el('dl', { class: 'lc-kv' });
    Object.keys(obj || {}).forEach(function (k) {
      if ((skip || []).indexOf(k) >= 0) return;
      var v = obj[k];
      if (v == null || v === '') return;
      g.appendChild(el('dt', { text: k.replace(/_/g, ' ') }));
      g.appendChild(el('dd', { text: typeof v === 'object' ? JSON.stringify(v) : String(v) }));
    });
    return g;
  }
  function timeline(items, src) {
    var box = el('ol', { class: 'lc-tl' });
    items.forEach(function (t) {
      box.appendChild(el('li', { class: (t.self ? 'self ' : '') + (t.level ? 'lv-' + t.level : '') + (t.id ? ' lc-click' : ''), onclick: t.id ? function () { openDetail(t.src || src, t.id); } : null },
        el('span', { class: 'mono sm mut', text: String(t.time || '').slice(5, 16) }),
        el('span', { class: 'col' }, el('b', { class: 'fw5 sm', text: (t.who ? t.who + ' · ' : '') + (t.what || '') }), t.detail || t.summary ? el('span', { class: 'mut sm', text: t.detail || t.summary }) : null, t.target ? el('span', { class: 'mut sm mono', text: t.target }) : null),
        t.src ? el('span', { class: 'sl-badge', text: t.src === 'messages' ? 'message' : 'action' }) : null));
    });
    return box;
  }
  function openDetail(src, id) {
    var b = openDrawer(srcLabel(src) + ' · ' + id);
    busy(b);
    api('detail', { source: src, id: id }).then(function (j) {
      clear(b);
      if (!j.ok) { errorBox(b, j.error); return; }
      var row = j.row || {};
      var actions = el('div', { class: 'row g6 wrap lc-dactions' });
      var quick = function (label, q, ic) { actions.appendChild(el('button', { type: 'button', class: 'sl-btn ghost sm', onclick: function () { closeDrawer(); switchTab(src, q); } }, icon(ic || 'i-filter'), label)); };
      if (src === 'activity') {
        if (row.user_id) quick('All by this person', 'user_id:' + row.user_id);
        if (row.entity_id) quick('This record', 'entity:' + quote(row.entity_id));
        if (row.ip) quick('Same IP', 'ip:' + quote(row.ip));
        if (row.user_id) quick('Their sessions', 'user_id:' + row.user_id + ' | sessions gap=30m', 'i-clock');
      } else if (src === 'messages') {
        if (row.recipient_to) quick('All to this recipient', 'to:' + quote(row.recipient_to));
        if (row.batch_id) quick('This batch', 'batch:' + quote(row.batch_id));
        if (row.status_detail) quick('Same reason', 'detail:' + quote(row.status_detail));
        if (row.entity_id) quick('This record', 'entity:' + quote(row.entity_id));
      } else if (src === 'system') {
        if (row.group) quick('Every occurrence', 'group:' + quote(row.group));
        if (row.file) quick('Same file', 'file:' + quote(row.file));
        if (row.ip) quick('Same IP', 'ip:' + quote(row.ip));
      } else if (src === 'staff') {
        quick('All their days', 'user_id:' + row.user_id);
        actions.appendChild(el('a', { class: 'sl-btn ghost sm', href: C.links.staffDay + (C.links.staffDay.indexOf('?') < 0 ? '?' : '&') + 'id=' + row.user_id + '&day=' + row.date }, icon('i-ext'), 'Day view'));
        actions.appendChild(el('button', { type: 'button', class: 'sl-btn ghost sm', onclick: function () { openPerson(row.user_id); } }, icon('i-user'), 'Profile'));
      }
      if (C.ai && src !== 'staff') actions.appendChild(el('button', { type: 'button', class: 'sl-btn sm', onclick: function (e) { explain(src, id, e.currentTarget, aiOut); } }, icon('i-ai'), 'Explain with ' + C.king));
      b.appendChild(actions);
      var aiOut = el('div', { class: 'lc-ai-out', hidden: true });
      b.appendChild(aiOut);
      if (src === 'system') {
        if (row.level === 'err') b.appendChild(el('div', { class: 'lc-err' }, icon('i-bug'), row.message));
        else b.appendChild(el('p', { class: 'fw5', text: row.message }));
        if (row.occurrences) b.appendChild(el('p', { class: 'mut sm', text: num(row.occurrences) + ' occurrences of this error group · first ' + row.first_seen + ' · last ' + row.last_seen }));
        b.appendChild(kv(row, ['message', 'trace', 'first_seen', 'last_seen', 'occurrences']));
        if (row.trace) { b.appendChild(el('div', { class: 'lc-sub-h', text: 'Stack trace' })); b.appendChild(el('pre', { class: 'lc-pre', text: row.trace })); }
        return;
      }
      if (src === 'staff') {
        b.appendChild(kv({ day: row.date + ' (' + row.weekday + ')', checked_in: row.check_in_time, last_activity: row.check_out_time, active: Math.round(row.active_seconds / 60) + ' min', idle: row.idle_reliable ? Math.round(row.idle_seconds / 60) + ' min' : 'not reliable for this day', utilisation: row.idle_reliable ? row.utilisation + '%' : '—', packages_created: row.created_count, packages_edited: row.edited_count, actions: row.events, data: row.coverage + ' (' + row.mode + ')' }));
        b.appendChild(el('div', { class: 'lc-sub-h', text: 'The day, block by block' }));
        var segs = el('div', { class: 'col g6' });
        (j.segments || []).forEach(function (s) {
          segs.appendChild(el('details', { class: 'lc-seg ' + s.type }, el('summary', null, el('span', { class: 'mono sm', text: s.start + '–' + s.end }), el('b', { class: 'fw5 sm', text: (s.type === 'active' ? 'Active ' : 'Idle ') + s.minutes + ' min' }), s.actions.length ? el('span', { class: 'mut sm', text: s.actions.length + ' actions' }) : null),
            s.actions.length ? el('ul', { class: 'lc-acts' }, s.actions.map(function (a) { return el('li', null, el('span', { class: 'mono sm mut', text: a.at }), ' ', a.label, a.ref ? el('span', { class: 'mono sm', text: ' · ' + a.ref }) : null); })) : null));
        });
        b.appendChild(segs);
        return;
      }
      var lede = src === 'activity'
        ? (row.actor_name || row.actor_username || 'System') + ' · ' + (row.action_label || row.verb || '') + (row.entity_label ? ' · ' + row.entity_label : '')
        : String(row.channel || '').toUpperCase() + ' ' + (row.status || '') + ' → ' + (row.recipient_name || '') + ' ' + (row.recipient_to || '');
      b.appendChild(el('p', { class: 'fw5', text: lede }));
      if (row.summary) b.appendChild(el('p', { class: 'mut', text: row.summary }));
      if (row.status_detail) b.appendChild(el('div', { class: row.status === 'failed' ? 'lc-err' : 'lc-warn' }, icon('i-info'), row.status_detail));
      b.appendChild(kv(row, ['summary', 'status_detail']));
      if (j.changes && typeof j.changes === 'object' && Object.keys(j.changes).length) {
        b.appendChild(el('div', { class: 'lc-sub-h', text: 'What changed' }));
        var t = el('table', { class: 'sl-table lc-diff' }, el('thead', null, el('tr', null, el('th', { text: 'Field' }), el('th', { text: 'Before' }), el('th', { text: 'After' }))));
        var tb = el('tbody');
        Object.keys(j.changes).forEach(function (k) {
          var c = j.changes[k];
          if (c && typeof c === 'object' && ('from' in c || 'to' in c)) tb.appendChild(el('tr', null, el('td', { class: 'fw5', text: k }), el('td', { class: 'del', text: c.from == null || c.from === '' ? '—' : String(c.from) }), el('td', { class: 'ins', text: c.to == null || c.to === '' ? '—' : String(c.to) })));
          else tb.appendChild(el('tr', null, el('td', { class: 'fw5', text: k }), el('td', { colspan: '2', text: JSON.stringify(c) })));
        });
        t.appendChild(tb);
        b.appendChild(el('div', { class: 'sl-tw' }, t));
      }
      if (j.body) { b.appendChild(el('div', { class: 'lc-sub-h', text: 'Message' })); b.appendChild(el('div', { class: 'lc-pre lc-body', text: j.body.replace(/<[^>]+>/g, ' ').replace(/\s{2,}/g, ' ').trim() })); }
      if (j.meta) { b.appendChild(el('div', { class: 'lc-sub-h', text: src === 'messages' ? 'Provider response' : 'Request details' })); b.appendChild(el('pre', { class: 'lc-pre', text: typeof j.meta === 'string' ? j.meta : JSON.stringify(j.meta, null, 2) })); }
      if (j.around && j.around.length) { b.appendChild(el('div', { class: 'lc-sub-h', text: src === 'activity' ? 'Same person, 15 minutes either side' : 'Same recipient, a day either side' })); b.appendChild(timeline(j.around, src)); }
      if (j.related && j.related.length) { b.appendChild(el('div', { class: 'lc-sub-h', text: 'Full trail of ' + (row.entity_label || row.entity_id) })); b.appendChild(timeline(j.related, src)); }
    });
  }
  function explain(src, id, btn, out) {
    btn.disabled = true;
    out.hidden = false;
    busy(out, C.king + ' is reading the entry…');
    api('ai_explain', { source: src, id: id }).then(function (j) {
      btn.disabled = false;
      if (!j.ok) { errorBox(out, j.error); return; }
      aiRender(out, j.answer);
    });
  }

  // ── trace a record ────────────────────────────────────────────────────────
  function traceCard(src) {
    var cd = card('lc-trace');
    var f = el('form', { class: 'row g8 wrap' },
      el('div', { class: 'col' }, el('b', { class: 'fw5', text: 'Trace a record' }), el('span', { class: 'mut sm', text: 'Every action and message for one shipment, package or customer, in order' })),
      el('span', { class: 'grow' }),
      el('div', { class: 'sl-search' }, icon('i-track'), el('input', { name: 'id', placeholder: 'Tracking number or record ID', 'aria-label': 'Record to trace', autocomplete: 'off' })),
      el('button', { class: 'sl-btn ghost', type: 'submit' }, icon('i-route'), 'Trace'));
    f.addEventListener('submit', function (e) {
      e.preventDefault();
      var id = f.id.value.trim();
      if (!id) return;
      var b = openDrawer('Trail of ' + id);
      busy(b);
      api('trace', { id: id }).then(function (j) {
        clear(b);
        if (!j.ok) { errorBox(b, j.error); return; }
        if (!j.trail.length) { b.appendChild(empty('Nothing was recorded for ' + id + '.', 'i-search')); return; }
        var acts = j.trail.filter(function (t) { return t.src === 'activity'; }).length;
        b.appendChild(el('p', { class: 'mut sm', text: num(acts) + ' actions and ' + num(j.trail.length - acts) + ' messages, newest first. Click one for details.' }));
        b.appendChild(timeline(j.trail, src));
      });
    });
    cd.appendChild(f);
    return cd;
  }

  // ── AI ask card ───────────────────────────────────────────────────────────
  function aiAskCard(src, title, hint) {
    var cd = card('lc-ai col g10');
    var hist = state.chat[src] = state.chat[src] || [];
    var thread = el('div', { class: 'lc-thread col g12' });
    var f = el('form', { class: 'lc-ask' },
      el('textarea', { class: 'sl-in', name: 'question', rows: '2', placeholder: hint, 'aria-label': 'Question' }),
      el('div', { class: 'col g6' },
        el('button', { class: 'sl-btn', type: 'submit' }, icon('i-ai'), 'Ask'),
        src !== 'all' ? el('button', { class: 'sl-btn ghost sm', type: 'button', 'data-analyze': '' }, icon('i-chart'), 'Analyse results') : null));
    var histBtn = el('button', { type: 'button', class: 'lc-link sm' }, icon('i-clock'), 'Earlier questions');
    cd.appendChild(cardHead(title, 'Plans queries, runs them with your access, and answers only from what the logs show. Follow-up questions keep the context.', el('div', { class: 'row g8' }, hist.length ? el('button', { type: 'button', class: 'lc-link sm', onclick: function () { state.chat[src] = []; render(); } }, 'New conversation') : null, histBtn)));
    cd.appendChild(thread);
    cd.appendChild(f);
    hist.forEach(function (h) { thread.appendChild(turn(src, h)); });
    var ask = function (q, mode) {
      var h = { q: q, mode: mode, pending: true };
      var node = turn(src, h);
      thread.appendChild(node);
      f.querySelector('[type=submit]').disabled = true;
      var p = mode === 'analyze'
        ? api('ai_analyze', { source: src, q: state.q[src] || '', focus: q })
        : api('ai_ask', { source: src, question: q, history: JSON.stringify(hist.filter(function (x) { return x.a; }).map(function (x) { return { q: x.q, a: x.a.slice(0, 1200) }; })) });
      p.then(function (j) {
        f.querySelector('[type=submit]').disabled = false;
        h.pending = false;
        if (!j.ok) { h.error = j.error; h.queries = j.queries; } else { h.a = j.answer; h.queries = j.queries || []; h.took = j.took; h.model = j.model; hist.push(h); }
        node.replaceWith(turn(src, h));
      });
    };
    f.addEventListener('submit', function (e) {
      e.preventDefault();
      var q = f.question.value.trim();
      if (q.length < 3) return;
      f.question.value = '';
      ask(q, 'ask');
    });
    f.question.addEventListener('keydown', function (e) { if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); f.requestSubmit ? f.requestSubmit() : f.dispatchEvent(new Event('submit')); } });
    var an = f.querySelector('[data-analyze]');
    if (an) an.addEventListener('click', function () { ask(f.question.value.trim() || 'Analyse the current results', 'analyze'); f.question.value = ''; });
    histBtn.addEventListener('click', function () {
      var b = openDrawer('Earlier questions');
      busy(b);
      api('ai_history', { source: src === 'all' ? (C.tabs[1] || 'activity') : src }).then(function (j) {
        clear(b);
        if (!j.ok || !j.history.length) { b.appendChild(empty('No earlier questions yet.', 'i-clock')); return; }
        j.history.forEach(function (x) {
          var out = el('div', { class: 'lc-ai-out', hidden: true });
          b.appendChild(el('div', { class: 'lc-hist' },
            el('button', { type: 'button', class: 'lc-link', onclick: function () { out.hidden = !out.hidden; if (!out.hidden && !out.firstChild) aiRender(out, x.answer || ''); } }, el('b', { class: 'fw5', text: x.q })),
            el('span', { class: 'mut sm', text: x.ago + (x.ok ? '' : ' · failed') }), out));
        });
      });
    });
    return cd;
  }
  function turn(src, h) {
    var n = el('div', { class: 'lc-turn' });
    n.appendChild(el('div', { class: 'lc-q-bubble' }, el('span', { class: 'sl-av sm', text: 'You' }), el('span', { text: h.mode === 'analyze' ? 'Analyse: ' + h.q : h.q })));
    var a = el('div', { class: 'lc-a-bubble' });
    if (h.pending) busy(a, C.king + ' is querying the logs and writing an answer… this can take up to a minute');
    else if (h.error) errorBox(a, h.error);
    else {
      var ans = el('div');
      a.appendChild(ans);
      aiRender(ans, h.a);
    }
    if (h.queries && h.queries.length) {
      var qs = el('details', { class: 'lc-ran' }, el('summary', { text: 'Queries ' + C.king + ' ran (' + h.queries.length + ')' + (h.took ? ' · ' + (h.took / 1000).toFixed(1) + ' s' : '') }));
      h.queries.forEach(function (q) {
        qs.appendChild(el('div', { class: 'row g8 wrap' }, el('span', { class: 'sl-badge', text: srcLabel(q.source) }),
          el('code', { class: 'lc-runnable', text: q.query, title: 'Open this query', onclick: function () { switchTab(q.source, q.query); } }),
          el('span', { class: 'mut sm', text: (q.total != null ? num(q.total) + ' rows · ' : '') + (q.why || '') })));
      });
      a.appendChild(qs);
    }
    n.appendChild(a);
    return n;
  }

  // ── staff panels ──────────────────────────────────────────────────────────
  var COMP = { output: 'Output', util: 'Engagement', quality: 'Quality', consistency: 'Consistency', attendance: 'Attendance' };
  function staffPanels() {
    var wrap = el('div', { class: 'col g12' });
    var sc = card('flush');
    sc.appendChild(el('div', { class: 'lc-ch pad' }, el('div', null, el('h2', { class: 'sl-ct', text: 'Productivity scorecards' }), el('div', { class: 'mut sm', text: 'Score 0–100 = weighted percentile among the staff in view: output 30%, engagement 25%, quality 20%, consistency 15%, attendance 10%. Click a person for their profile.' })),
      el('a', { class: 'sl-btn ghost sm', href: C.links.staff }, icon('i-ext'), 'Classic report')));
    var scBox = el('div');
    sc.appendChild(scBox);
    wrap.appendChild(sc);
    var row2 = el('div', { class: 'lc-split2' });
    var hm = card('col g10');
    hm.appendChild(cardHead('When the team works', 'Actions by weekday and hour — click a cell to see them'));
    var hmBox = el('div');
    hm.appendChild(hmBox);
    var mix = card('col g10');
    mix.appendChild(cardHead('Where time goes', 'Share of each person\'s actions by area'));
    var mixBox = el('div');
    mix.appendChild(mixBox);
    row2.appendChild(hm); row2.appendChild(mix);
    wrap.appendChild(row2);
    busy(scBox, 'Scoring every staff member…');
    api('staff_scorecards', { source: 'staff' }).then(function (j) {
      clear(scBox);
      if (!j.ok) { errorBox(scBox, j.error); return; }
      if (!j.rows.length) { scBox.appendChild(empty('No staff activity in this range.', 'i-users')); return; }
      var t = j.team;
      scBox.appendChild(el('div', { class: 'lc-team row g16 wrap' },
        ['People|' + t.people, 'Active hours|' + num(t.hours), 'Utilisation|' + (t.util != null ? t.util + '%' : '—'), 'Created|' + num(t.created), 'Edited|' + num(t.edited), 'Actions|' + num(t.actions), 'Average score|' + t.avg_score, 'Warnings|' + t.flags]
          .map(function (s) { var p = s.split('|'); return el('span', null, el('small', { class: 'mut', text: p[0] }), el('b', { text: p[1] })); })));
      if (j.note) scBox.appendChild(el('div', { class: 'lc-warn sm', style: 'margin:0 16px 8px' }, icon('i-info'), j.note));
      var tbl = el('table', { class: 'sl-table lc-score' });
      tbl.appendChild(el('thead', null, el('tr', null, ['#', 'Person', 'Score', 'Breakdown', 'Active h', 'Used', 'Created / edited', 'Pkgs/h', 'Actions/h', 'Failed', 'After hours', 'Start', 'Trend', 'Flags'].map(function (h, i) { return el('th', { class: i >= 4 && i <= 10 ? 'num' : '', text: h }); }))));
      var tb = el('tbody');
      j.rows.forEach(function (r) {
        var comps = el('div', { class: 'lc-comps' });
        Object.keys(COMP).forEach(function (k) {
          var v = r.components[k];
          comps.appendChild(el('span', { title: COMP[k] + ': ' + (v == null ? 'n/a' : Math.round(v) + 'th percentile') }, el('i', { style: 'height:' + (v == null ? 2 : Math.max(2, v / 100 * 22)) + 'px;' + (v == null ? 'background:var(--line)' : '') })));
        });
        var tr = el('tr', { class: 'lc-click', tabindex: '0', onclick: function () { openPerson(r.user_id); }, onkeydown: function (e) { if (e.key === 'Enter') openPerson(r.user_id); } },
          el('td', { class: 'mono mut', text: String(r.rank) }),
          el('td', null, el('div', { class: 'sl-cell' }, el('span', { class: 'sl-av sm', text: r.ini }), el('span', { class: 'col' }, el('span', { class: 'fw5', text: r.name }), el('span', { class: 'mut sm', text: r.role + ' · ' + r.days + ' days' })))),
          el('td', null, el('span', { class: 'lc-score-b g-' + r.grade }, el('b', { text: r.score == null ? '—' : String(r.score) }), el('span', { text: r.grade })), el('span', { class: 'lc-score-bar' }, el('i', { style: 'width:' + (r.score || 0) + '%' }))),
          el('td', null, comps),
          el('td', { class: 'num', text: num(r.hours) }),
          el('td', { class: 'num', text: r.util == null ? '—' : r.util + '%' }),
          el('td', { class: 'num', text: num(r.created) + ' / ' + num(r.edited) }),
          el('td', { class: 'num', text: num(r.per_hour) }),
          el('td', { class: 'num', text: num(r.actions_hour) }),
          el('td', { class: 'num ' + (r.fail_rate >= 5 ? 'lc-redt' : ''), text: r.fail_rate + '%' }),
          el('td', { class: 'num', text: r.after_hours_pct + '%' }),
          el('td', { class: 'mono sm', text: r.checkin_avg + (r.checkin_sd ? ' ±' + r.checkin_sd + 'm' : '') }),
          el('td', null, trendEl(r.trend_hours, 'active time'), ' ', trendEl(r.trend_output, 'packages')),
          el('td', { class: 'lc-wrap' }, r.flags.map(function (f) { return el('span', { class: 'lc-flag f-' + f[0], text: f[1] }); })));
        tb.appendChild(tr);
      });
      tbl.appendChild(tb);
      scBox.appendChild(el('div', { class: 'sl-tw' }, tbl));
    });
    busy(hmBox);
    api('staff_heatmap', { source: 'staff' }).then(function (j) {
      clear(hmBox);
      if (!j.ok) { errorBox(hmBox, j.error); return; }
      hmBox.appendChild(heatmap(j.grid, j.max, function (d, h) { switchTab('activity', 'has:user_id dow:' + (d === 6 ? 1 : d + 2) + ' hour:' + h); }));
    });
    busy(mixBox);
    api('staff_mix', { source: 'staff' }).then(function (j) {
      clear(mixBox);
      if (!j.ok) { errorBox(mixBox, j.error); return; }
      if (!j.rows.length) { mixBox.appendChild(empty('No actions in this range.', 'i-chart')); return; }
      var lg = el('div', { class: 'lc-legend' });
      j.modules.concat([{ key: 'other', label: 'Other' }]).forEach(function (m, i) { lg.appendChild(el('span', null, el('i', { style: 'background:' + PALETTE[i % PALETTE.length] }), m.label)); });
      mixBox.appendChild(lg);
      var keys = j.modules.map(function (m) { return m.key; }).concat(['other']);
      j.rows.forEach(function (r) {
        var bar = el('span', { class: 'lc-stack' });
        r.parts.forEach(function (p) {
          if (!p.pct) return;
          bar.appendChild(el('i', { style: 'width:' + p.pct + '%;background:' + PALETTE[keys.indexOf(p.m) % PALETTE.length], title: p.m + ': ' + num(p.n) + ' (' + p.pct + '%)' }));
        });
        mixBox.appendChild(el('button', { type: 'button', class: 'lc-mixrow', onclick: function () { switchTab('activity', 'user_id:' + r.user_id + ' | stats count by module, verb'); } }, el('span', { class: 'lab', text: r.name }), bar, el('span', { class: 'mono sm mut', text: num(r.total) })));
      });
    });
    return wrap;
  }
  function trendEl(v, what) {
    if (v == null) return el('span', { class: 'mut sm', text: '—' });
    return el('span', { class: 'lc-trend ' + (v > 5 ? 'up' : (v < -5 ? 'down' : '')), title: what + ' vs previous period', text: (v > 0 ? '▲' : (v < 0 ? '▼' : '•')) + Math.abs(v) + '%' });
  }
  function openPerson(uid) {
    var b = openDrawer('Staff profile');
    busy(b, 'Building the profile…');
    api('staff_person', { source: 'staff', uid: uid }).then(function (j) {
      clear(b);
      if (!j.ok) { errorBox(b, j.error); return; }
      drawer.querySelector('[data-lc-drawer-title]').textContent = j.name;
      var c = j.card || {};
      b.appendChild(el('div', { class: 'row g12' }, el('span', { class: 'sl-av', text: (j.name || '?').split(' ').map(function (x) { return x[0]; }).join('').slice(0, 2) }),
        el('div', { class: 'col grow' }, el('b', { class: 'fw5', text: j.name }), el('span', { class: 'mut sm', text: j.role + ' · @' + j.username + ' · last sign-in ' + j.last_login })),
        c.score != null ? el('span', { class: 'lc-score-b big g-' + c.grade }, el('b', { text: String(c.score) }), el('span', { text: c.grade })) : null));
      if (c.components) {
        var comp = el('div', { class: 'lc-compbars' });
        Object.keys(COMP).forEach(function (k) {
          var v = c.components[k];
          comp.appendChild(el('div', { class: 'row g8' }, el('span', { class: 'sm', style: 'width:110px', text: COMP[k] }), el('span', { class: 'lc-score-bar grow' }, el('i', { style: 'width:' + (v || 0) + '%' })), el('span', { class: 'mono sm', style: 'width:52px;text-align:right', text: v == null ? 'n/a' : Math.round(v) + 'p' })));
        });
        b.appendChild(comp);
        b.appendChild(el('div', { class: 'lc-mini-tiles' }, [['Active', num(c.hours) + ' h'], ['Per day', num(c.avg_day) + ' h'], ['Utilisation', c.util == null ? '—' : c.util + '%'], ['Created', num(c.created)], ['Edited', num(c.edited)], ['Failed', c.fail_rate + '%'], ['Records', num(c.records)], ['Messages', num(c.messages)]]
          .map(function (x) { return el('div', { class: 'lc-tile mini' }, el('small', { text: x[0] }), el('b', { text: x[1] })); })));
        if (c.flags && c.flags.length) b.appendChild(el('div', { class: 'row g6 wrap' }, c.flags.map(function (f) { return el('span', { class: 'lc-flag f-' + f[0], text: f[1] }); })));
      }
      var acts = el('div', { class: 'row g6 wrap lc-dactions' },
        el('button', { type: 'button', class: 'sl-btn ghost sm', onclick: function () { closeDrawer(); switchTab('activity', 'user_id:' + uid); } }, icon('i-clock'), 'Their activity'),
        el('button', { type: 'button', class: 'sl-btn ghost sm', onclick: function () { closeDrawer(); switchTab('staff', 'user_id:' + uid); } }, icon('i-calendar'), 'Their days'),
        el('a', { class: 'sl-btn ghost sm', href: C.links.staffDay + (C.links.staffDay.indexOf('?') < 0 ? '?' : '&') + 'id=' + uid }, icon('i-ext'), 'Day-by-day timeline'),
        C.ai ? el('button', { type: 'button', class: 'sl-btn sm', onclick: function (e) { coach(j, e.currentTarget, coachOut); } }, icon('i-ai'), 'Coaching summary') : null);
      b.appendChild(acts);
      var coachOut = el('div', { class: 'lc-ai-out', hidden: true });
      b.appendChild(coachOut);
      b.appendChild(el('div', { class: 'lc-sub-h', text: 'Active and idle hours per day · packages created' }));
      var series = [{ name: 'active', data: j.daily.map(function (d) { return d.active; }), sum: 0 }, { name: 'idle', data: j.daily.map(function (d) { return d.idle; }), sum: 0 }];
      series.forEach(function (s) { s.sum = Math.round(s.data.reduce(function (a, x) { return a + x; }, 0) * 10) / 10; });
      SEMANTIC.active = '#0EAD78'; SEMANTIC.idle = '#E9E7E1';
      b.appendChild(timechart({ labels: j.daily.map(function (d) { return d.day + ' 00:00:00'; }), series: series, span: '1d', agg: 'count' }, null, true));
      b.appendChild(el('div', { class: 'row g4 lc-daystrip' }, j.daily.map(function (d) { return el('span', { title: d.day + (d.in ? ' · in ' + d.in + ' · out ' + d.out : ' · off') + ' · ' + d.created + ' created', class: d.in ? 'on' : '' }, el('b', { text: String(d.created || '') })); })));
      b.appendChild(el('div', { class: 'lc-sub-h', text: 'Hours of the day they are active (minutes)' }));
      b.appendChild(spark(j.hours, 360, 50, '#2F7FC8'));
      b.appendChild(el('div', { class: 'row between mut', style: 'font-size:12px;width:360px' }, el('span', { text: '00' }), el('span', { text: '06' }), el('span', { text: '12' }), el('span', { text: '18' }), el('span', { text: '23' })));
      b.appendChild(el('div', { class: 'lc-sub-h', text: 'Weekly rhythm' }));
      b.appendChild(heatmap(j.heat.grid, j.heat.max, null));
      if (j.top_actions.length) {
        b.appendChild(el('div', { class: 'lc-sub-h', text: 'What they do most' }));
        var mx = j.top_actions[0].n || 1;
        b.appendChild(el('div', { class: 'col g4' }, j.top_actions.map(function (a) { return el('div', { class: 'lc-hbar static' }, el('span', { class: 'lab', text: a.action + ' · ' + a.module }), el('span', { class: 'track' }, el('i', { style: 'width:' + a.n / mx * 100 + '%' })), el('span', { class: 'val mono', text: num(a.n) })); })));
      }
      if (j.failures.length) {
        b.appendChild(el('div', { class: 'lc-sub-h', text: 'Recent failures and denials' }));
        b.appendChild(timeline(j.failures.map(function (f) { return { id: f.id, src: 'activity', time: f.time, what: f.what, detail: f.outcome + (f.page ? ' · ' + f.page : ''), level: 'warn' }; }), 'activity'));
      }
      if (j.sessions.length) {
        b.appendChild(el('div', { class: 'lc-sub-h', text: 'Working sessions' }));
        var st = el('table', { class: 'sl-table' }, el('thead', null, el('tr', null, ['Start', 'End', 'Min', 'Actions', 'Switches', 'Areas'].map(function (h) { return el('th', { text: h }); }))));
        st.appendChild(el('tbody', null, j.sessions.slice(0, 20).map(function (s) { return el('tr', null, el('td', { class: 'mono sm', text: s.start.slice(5) }), el('td', { class: 'mono sm', text: s.end.slice(11) }), el('td', { class: 'num', text: num(s.minutes) }), el('td', { class: 'num', text: num(s.events) }), el('td', { class: 'num', text: num(s.switches) }), el('td', { class: 'sm lc-wrap', text: s.modules })); })));
        b.appendChild(el('div', { class: 'sl-tw' }, st));
      }
    });
  }
  function coach(p, btn, out) {
    btn.disabled = true;
    out.hidden = false;
    busy(out, C.king + ' is reviewing ' + p.name + '\'s work…');
    var q = 'Give a fair, specific coaching summary for staff member ' + p.name + ' (user_id ' + p.user_id + ') for this period: strengths, concerns and 2-3 concrete suggestions. '
      + 'Compare them with the rest of the team and use their days (staff source, user_id:' + p.user_id + ') and their actions (activity source, user_id:' + p.user_id + '), including failures, deletions, working hours and areas they work in. Be balanced; note where the data is thin.';
    api('ai_ask', { source: 'all', question: q }).then(function (j) {
      btn.disabled = false;
      if (!j.ok) { errorBox(out, j.error); return; }
      aiRender(out, j.answer);
    });
  }

  // ── system panels ─────────────────────────────────────────────────────────
  function systemPanels() {
    var wrap = el('div', { class: 'lc-split2' });
    var g = card('flush');
    g.appendChild(el('div', { class: 'lc-ch pad' }, el('div', null, el('h2', { class: 'sl-ct', text: 'Error groups' }), el('div', { class: 'mut sm', text: 'The same error counted together · New = not seen in the week before' })),
      el('a', { class: 'sl-btn ghost sm', href: C.links.system }, icon('i-ext'), 'Classic view')));
    var gBox = el('div');
    g.appendChild(gBox);
    var cr = card('flush');
    cr.appendChild(el('div', { class: 'lc-ch pad' }, el('div', null, el('h2', { class: 'sl-ct', text: 'Cron health' }), el('div', { class: 'mut sm', text: 'Runs, failures, duration and whether a job is overdue' }))));
    var cBox = el('div');
    cr.appendChild(cBox);
    wrap.appendChild(g); wrap.appendChild(cr);
    busy(gBox);
    api('system_groups', { source: 'system' }).then(function (j) {
      clear(gBox);
      if (!j.ok) { errorBox(gBox, j.error); return; }
      if (!j.groups.length) { gBox.appendChild(empty('No errors or warnings in this range.', 'i-check')); return; }
      var t = el('table', { class: 'sl-table' }, el('thead', null, el('tr', null, ['', 'Error', 'Where', 'Count', 'Trend', 'Spread', 'Last'].map(function (h, i) { return el('th', { class: i === 3 || i === 4 ? 'num' : '', text: h }); }))));
      var tb = el('tbody');
      j.groups.forEach(function (gr) {
        tb.appendChild(el('tr', { class: 'lc-click lv-' + gr.level, onclick: function () { setQuery('system', 'group:' + quote(gr.group), true); } },
          el('td', null, el('span', { class: 'lc-pill p-' + gr.level, text: gr.level === 'err' ? 'Error' : 'Warn' }), gr.is_new ? el('span', { class: 'sl-badge bad', style: 'margin-left:4px', text: 'New' }) : null),
          el('td', { class: 'lc-wrap', title: gr.group }, el('span', { class: 'fw5', text: gr.sample.slice(0, 140) }), el('span', { class: 'sub', text: gr.kind })),
          el('td', { class: 'mono sm mut lc-wrap', text: gr.file || gr.source }),
          el('td', { class: 'num mono', text: num(gr.n) }),
          el('td', { class: 'num' }, trendEl(gr.trend, 'count')),
          el('td', null, spark(gr.spark, 90, 22, gr.level === 'err' ? '#E5484D' : '#F2C400')),
          el('td', { class: 'sm mut', text: gr.last_ago })));
      });
      t.appendChild(tb);
      gBox.appendChild(el('div', { class: 'sl-tw' }, t));
    });
    busy(cBox);
    api('system_cron', { source: 'system' }).then(function (j) {
      clear(cBox);
      if (!j.ok) { errorBox(cBox, j.error); return; }
      if (!j.cron.length) { cBox.appendChild(empty('No cron jobs found.', 'i-clock')); return; }
      var t = el('table', { class: 'sl-table' }, el('thead', null, el('tr', null, ['Job', 'Every', 'Runs', 'Failed', 'Avg', 'Last', 'State'].map(function (h, i) { return el('th', { class: i >= 2 && i <= 4 ? 'num' : '', text: h }); }))));
      var tb = el('tbody');
      j.cron.forEach(function (c) {
        var st = c.runs === 0 ? ['Not recorded', ''] : (c.overdue ? ['Overdue', 'bad'] : (c.last_status === 'failed' ? ['Failing', 'bad'] : (c.fails ? ['Flaky', 'warn'] : ['Healthy', 'ok'])));
        tb.appendChild(el('tr', { class: 'lc-click', onclick: function () { setQuery('system', 'kind:cron job:' + quote(c.job), true); } },
          el('td', { class: 'mono fw5', text: c.job }), el('td', { class: 'sm', text: c.every }), el('td', { class: 'num', text: num(c.runs) }),
          el('td', { class: 'num ' + (c.fails ? 'lc-redt' : ''), text: num(c.fails) }), el('td', { class: 'num mono sm', text: c.avg_ms ? num(c.avg_ms) + ' ms' : '—' }),
          el('td', { class: 'sm', text: c.last_ago, title: c.last_message || '' }), el('td', null, el('span', { class: 'sl-badge ' + st[1], text: st[0] }))));
      });
      t.appendChild(tb);
      cBox.appendChild(el('div', { class: 'sl-tw' }, t));
    });
    return wrap;
  }

  // ── message panels ────────────────────────────────────────────────────────
  function messagePanels() {
    var cd = card('col g10');
    cd.appendChild(cardHead('Delivery by channel', 'Every attempt in the range by outcome — click a segment to see those messages', el('a', { class: 'sl-btn ghost sm', href: C.links.messages }, icon('i-ext'), 'Outbox (retry, resend)')));
    var box = el('div', { class: 'col g10' });
    cd.appendChild(box);
    busy(box);
    api('query', { source: 'messages', q: '| stats count by channel, status' }).then(function (j) {
      clear(box);
      if (!j.ok) { errorBox(box, j.error); return; }
      var by = {};
      j.rows.forEach(function (r) { (by[r.channel] = by[r.channel] || { total: 0, parts: [] }).parts.push(r); by[r.channel].total += r.count; });
      var ch = Object.keys(by).sort(function (a, b) { return by[b].total - by[a].total; });
      if (!ch.length) { box.appendChild(empty('No messages in this range.', 'i-message')); return; }
      ch.forEach(function (c) {
        var x = by[c];
        var ok = x.parts.filter(function (p) { return /^(sent|delivered|read|ok)$/i.test(p.status); }).reduce(function (s, p) { return s + p.count; }, 0);
        var bar = el('span', { class: 'lc-stack tall' });
        x.parts.sort(function (a, b) { return b.count - a.count; }).forEach(function (p, i) {
          bar.appendChild(el('i', { class: 'lc-click', style: 'width:' + (p.count / x.total * 100) + '%;background:' + colorFor(p.status, i), title: p.status + ': ' + num(p.count), onclick: function () { setQuery('messages', 'channel:' + quote(c) + ' status:' + quote(p.status), true); } }));
        });
        box.appendChild(el('div', { class: 'lc-chrow' }, el('b', { class: 'fw5', text: c.toUpperCase() }), bar,
          el('span', { class: 'mono sm', text: num(x.total) }), el('span', { class: 'sl-badge ' + (ok / x.total >= 0.95 ? 'ok' : (ok / x.total >= 0.8 ? 'warn' : 'bad')), text: Math.round(ok / x.total * 1000) / 10 + '% delivered' })));
      });
      var lg = el('div', { class: 'lc-legend' });
      var seen = {};
      j.rows.forEach(function (r, i) { if (!seen[r.status]) { seen[r.status] = 1; lg.appendChild(el('span', null, el('i', { style: 'background:' + colorFor(r.status, i) }), r.status)); } });
      box.appendChild(lg);
    });
    return cd;
  }

  render();
  refreshAlertCount();
})();
