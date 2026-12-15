/* ==========================================================================
   Operations console renderer (Security / Management / Loyalty centers).

   The endpoint answers GET ?section=key[&filters] with
     { ok, title, sub, widgets: [ … ], badges: { key: n } }
   and POST action=…  with { ok, message, reload?, show?: {title, text}, download?: {name, mime, data} }.

   Widget types: kpis · stat · table · chart (bar|line|area) · hbar · donut ·
   funnel · heatmap · progress · tiles · list · form · actions · callout ·
   controls · score · kv · insights · timeline · filters · matrix
   Tables export to CSV, Excel and PDF (print) in the browser, sort by any
   column and get a quick search above 10 rows. Every string is escaped
   before it is placed in the page; unknown fields are ignored.

   Layout: every widget may carry span (1-12). Consecutive widgets share a
   row; a row short of 12 is stretched proportionally so the grid has no
   holes. Tablets: span ≤6 → 6, else 12 (re-packed); phones: 12.

   Routes (2026-11-08, the Communications Control Centre): when the page sets
   OC.routes = { prefix: endpoint } (and optionally OC.routeCanAct = { prefix:
   bool }), a section key "prefix.key" is loaded from that endpoint as
   ?section=key, OC.endpoint / OC.canAct follow the open section (so a page's
   own scripts keep working), badges are matched with the prefix and a link
   to "#key" inside a routed section stays within its prefix. Without
   OC.routes nothing changes.

   Section extras: period {label, from, to, next_run?} (unix or YYYY-MM-DD)
   and updated_at (unix) → a chip row under the title.

   kpis      items [{label, value, fmt, icon?, tone? ok|warn|bad|info|accent,
             foot?, delta? (% vs previous), delta_good? 'down', spark? [n…],
             spark_kind? bar|line, href?}] — rows balanced (10 → 5+5, 7 → 4+3)
   stat      {label, value, fmt, icon?, tone?, delta?, delta_good?, foot?,
             spark?, spark_kind? area|line|bar, href?}
   chart     {labels, series [{name, values, dashed?}], kind bar|line|area,
             stacked?, fmt?, targets? [{name, value}], smooth? (default on)}
   donut     {items [{label, value, tone?}], fmt, center? {value, label}}
   funnel    {items [{label, value, sub?}], fmt}
   heatmap   {rows [label], cols [label], values [[n…]…], fmt}
   progress  {items [{label, value, target, fmt?, tone?, sub?}]}
   tiles     {title?, items [{label, sub?, icon?, href?, value?, fmt?, tone?}]}
   form      fields also take type multiselect {name, label, options
             [[value, label, group?]…], value [..], placeholder} and chips
             {name, label, options, value, single?}; both post the chosen
             values joined by commas under name.
   ========================================================================== */
(function () {
  'use strict';
  var OC = window.OC || {};
  var main = document.getElementById('dcMain');
  var app = document.getElementById('dcApp');
  var S = { section: OC.first, data: null, filters: {}, customising: false, layout: null, timer: null };

  // ── utilities ──────────────────────────────────────────────────────────
  function esc(v) {
    return String(v === null || v === undefined ? '' : v).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#39;');
  }
  function num(n, d) {
    if (n === null || n === undefined || n === '' || isNaN(n)) return '—';
    return Number(n).toLocaleString('en-US', { maximumFractionDigits: d === undefined ? 0 : d, minimumFractionDigits: d || 0 });
  }
  var MON = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
  function pad(n) { return (n < 10 ? '0' : '') + n; }
  function when(ts) {
    if (!ts) return '—';
    var d = new Date(ts * 1000);
    return d.getDate() + ' ' + MON[d.getMonth()] + ' ' + d.getFullYear() + ', ' + pad(d.getHours()) + ':' + pad(d.getMinutes());
  }
  function day(ts) { if (!ts) return '—'; var d = new Date(ts * 1000); return d.getDate() + ' ' + MON[d.getMonth()] + ' ' + d.getFullYear(); }
  function ago(ts) {
    if (!ts) return 'never';
    var s = Math.max(0, Math.round(Date.now() / 1000 - ts));
    if (s < 45) return 'just now'; if (s < 3600) return Math.round(s / 60) + ' min ago';
    if (s < 86400) return Math.round(s / 3600) + ' h ago'; return Math.round(s / 86400) + ' d ago';
  }
  function bytes(b) { if (b === null || b === undefined) return '—'; var u = ['B', 'KB', 'MB', 'GB'], i = 0; while (b >= 1024 && i < 3) { b /= 1024; i++; } return (i ? b.toFixed(1) : b) + ' ' + u[i]; }
  function fmt(v, f) {
    if (v === null || v === undefined || v === '') return f === 'money' ? '—' : (v === 0 ? '0' : (v || '—'));
    switch (f) {
      case 'ts': return when(v); case 'date': return day(v); case 'ago': return ago(v);
      case 'money': return (OC.currency || 'GH₵') + ' ' + num(v, 2); case 'num': return num(v);
      case 'dec': return num(v, 2); case 'pct': return num(v, 1) + '%'; case 'bytes': return bytes(v); case 'ms': return num(v) + ' ms';
      case 'bool': return v ? 'Yes' : 'No';
    }
    return v;
  }
  function plain(v, f) {
    if (v && typeof v === 'object') v = v.v;
    if (f === 'money' || f === 'dec' || f === 'num' || f === 'pct') return v === null || v === undefined ? '' : v;
    return f ? String(fmt(v, f)).replace(/<[^>]*>/g, '') : (v === null || v === undefined ? '' : v);
  }
  function pill(text, tone) { return '<span class="dc-pill ' + esc(tone || 'off') + '">' + esc(text) + '</span>'; }
  function empty(t, icon) { return '<div class="dc-empty"><i class="ph ' + (icon || 'ph-info') + '"></i>' + esc(t || 'Nothing to show.') + '</div>'; }
  function card(w, body, right) {
    if (right === undefined && w.buttons && w.buttons.length) right = w.buttons.map(function (a) { return btn(a, true); }).join('');
    return '<section class="dc-card"><div class="dc-card-h"><h2>' + (w.icon ? '<i class="ph ' + esc(w.icon) + '"></i>' : '') + esc(w.title || '') + '</h2>' +
      (w.sub ? '<span class="dc-sub">' + esc(w.sub) + '</span>' : '') + (right ? '<div class="dc-right">' + right + '</div>' : '') + '</div>' + body + '</section>';
  }
  var ACTIONS = [];
  function btn(a, small) {
    if (a.href) return '<a class="dc-btn' + (small ? ' dc-btn-sm' : '') + (a.primary ? ' dc-btn-primary' : '') + '" href="' + esc(a.href) + '"' + (a.blank ? ' target="_blank" rel="noopener"' : '') + '>' + (a.icon ? '<i class="ph ' + esc(a.icon) + '"></i> ' : '') + esc(a.label) + '</a>';
    var i = ACTIONS.push(a) - 1;
    return '<button type="button" class="dc-btn' + (small ? ' dc-btn-sm' : '') + (a.primary ? ' dc-btn-primary' : '') + (a.danger ? ' oc-danger' : '') + '" data-oc-act="' + i + '"' + (OC.canAct || a.self ? '' : ' disabled title="You can view this but not act on it"') + '>' +
      (a.icon ? '<i class="ph ' + esc(a.icon) + '"></i> ' : '') + esc(a.label) + '</button>';
  }
  function cell(v, col) {
    if (v && typeof v === 'object' && !Array.isArray(v)) {
      var t = esc(fmt(v.v, v.fmt || col.fmt));
      if (v.pill) t = pill(fmt(v.v, v.fmt || col.fmt), v.pill);
      if (v.href) t = '<a class="dc-link" href="' + esc(v.href) + '">' + t + '</a>';
      if (v.sub) t += '<small>' + esc(v.sub) + '</small>';
      if (v.tone) t = '<span class="oc-tone-' + esc(v.tone) + '">' + t + '</span>';
      return t;
    }
    return esc(fmt(v, col.fmt));
  }

  // ── widgets ────────────────────────────────────────────────────────────
  var R = {};
  // Balanced rows for tile grids: n items in rows of at most `max`, sizes as
  // even as possible (10 → 5+5, 9 → 5+4, 7 → 4+3), so no row ends in a hole.
  function rowsOf(n, max) {
    if (!n) return [];
    var r = Math.ceil(n / max), base = Math.floor(n / r), extra = n % r, out = [];
    for (var i = 0; i < r; i++) out.push(base + (i < extra ? 1 : 0));
    return out;
  }
  function perRow(n, max) { var o = []; rowsOf(n, max).forEach(function (k) { for (var i = 0; i < k; i++) o.push(k); }); return o; }
  // Four tiers (phone / tablet / desktop / wide), picked by the CONTAINER's
  // width (container queries), so a tile grid in a half-width card also fits.
  function tierVars(n, tiers) {
    var p = perRow(n, tiers[0]), t = perRow(n, tiers[1]), d = perRow(n, tiers[2]), w = perRow(n, tiers[3]);
    return function (i) { return '--np:' + p[i] + ';--nt:' + t[i] + ';--nd:' + d[i] + ';--nw:' + w[i]; };
  }
  var KPI_ICONS = [
    [/consolid|container|batch/, 'ph-stack'], [/locker|package|parcel/, 'ph-package'], [/pickup|driver|collect/, 'ph-truck'],
    [/shipment|order|waybill|cargo/, 'ph-cube'], [/weight|kg|lbs|volume/, 'ph-scales'], [/deliver|on.?time|sla/, 'ph-check-circle'],
    [/delay|late|overdue|age/, 'ph-clock-countdown'], [/outstanding|owed|due|unpaid|receivable|debt/, 'ph-receipt'],
    [/profit|margin|growth/, 'ph-trend-up'], [/cost|expense|spend/, 'ph-arrow-circle-down'],
    [/cash|received|collect|paid|payment/, 'ph-hand-coins'], [/revenue|billed|sales|income|money|ghs|amount/, 'ph-currency-circle-dollar'],
    [/new customer|signup|sign-up|register/, 'ph-user-plus'], [/customer|client|account/, 'ph-users-three'],
    [/staff|employee|team|agent/, 'ph-user-list'], [/partner/, 'ph-handshake'], [/warehouse|stock|shelf/, 'ph-warehouse'],
    [/fraud|anomal|risk|alert/, 'ph-detective'], [/email|sms|message|whatsapp|notif/, 'ph-envelope-simple'],
    [/rate|ratio|percent|%|conversion/, 'ph-percent'], [/point|reward|loyal/, 'ph-gift'], [/time|hour|day/, 'ph-timer']
  ];
  function kpiIcon(k) {
    if (k.icon) return k.icon;
    var l = String(k.label || '').toLowerCase();
    for (var i = 0; i < KPI_ICONS.length; i++) if (KPI_ICONS[i][0].test(l)) return KPI_ICONS[i][1];
    return 'ph-chart-bar';
  }
  // ↑ 25% — green when it moved the good way (delta_good: 'down' for costs, delays…).
  function delta(v, goodWay) {
    if (v === null || v === undefined || v === '' || isNaN(v)) return '';
    v = +v;
    var up = v > 0, flat = Math.abs(v) < 0.05, good = goodWay === 'down' ? !up : up;
    var cls = flat ? 'flat' : (good ? 'good' : 'bad');
    return '<span class="dc-delta oc-delta ' + cls + '" title="vs the previous period">' + (flat ? '→' : (up ? '↑' : '↓')) + ' ' + esc(num(Math.abs(v), Math.abs(v) < 10 && v % 1 ? 1 : 0)) + '%</span>';
  }
  // A tiny inline sparkline: bars (last one solid) or a line with an end dot.
  function spark(vals, kind, w, h) {
    vals = (vals || []).map(function (v) { return v === null || v === undefined || isNaN(v) ? 0 : +v; });
    if (vals.length < 2) return '';
    w = w || 84; h = h || 38;
    var max = Math.max.apply(null, vals), min = Math.min.apply(null, vals.concat([0])), rng = (max - min) || 1, g = '';
    if (kind === 'line' || kind === 'area') {
      var pts = vals.map(function (v, i) { return [2 + (w - 4) * i / (vals.length - 1), 3 + (h - 6) * (1 - (v - min) / rng)]; });
      var d = smoothPath(pts);
      if (kind === 'area') g += '<path d="' + d + ' L' + pts[pts.length - 1][0].toFixed(1) + ',' + h + ' L' + pts[0][0].toFixed(1) + ',' + h + ' Z" fill="var(--accent)" opacity=".14"/>';
      g += '<path d="' + d + '" fill="none" stroke="var(--accent)" stroke-width="1.8" stroke-linecap="round" vector-effect="non-scaling-stroke"/>';
      var e = pts[pts.length - 1];
      g += '<circle cx="' + e[0].toFixed(1) + '" cy="' + e[1].toFixed(1) + '" r="2.6" fill="var(--accent)"/>';
    } else {
      var n = vals.length, bw = Math.max(2, (w / n) * 0.62), gap = (w - bw * n) / Math.max(1, n - 1);
      vals.forEach(function (v, i) {
        var bh = Math.max(2, (h - 2) * (v - Math.min(0, min)) / ((max - Math.min(0, min)) || 1));
        g += '<rect x="' + (i * (bw + gap)).toFixed(1) + '" y="' + (h - bh).toFixed(1) + '" width="' + bw.toFixed(1) + '" height="' + bh.toFixed(1) + '" rx="' + Math.min(3, bw / 2).toFixed(1) + '" fill="var(--accent)"' + (i === n - 1 ? '' : ' opacity=".28"') + '/>';
      });
    }
    return '<svg class="oc-spark" viewBox="0 0 ' + w + ' ' + h + '" preserveAspectRatio="none" aria-hidden="true">' + g + '</svg>';
  }
  // Monotone cubic through the points (no overshoot below zero or above peaks).
  function smoothPath(pts) {
    var n = pts.length;
    if (n < 3) return 'M' + pts.map(function (p) { return p[0].toFixed(1) + ',' + p[1].toFixed(1); }).join(' L');
    var dx = [], m = [], t = [];
    for (var i = 0; i < n - 1; i++) { dx[i] = pts[i + 1][0] - pts[i][0]; m[i] = (pts[i + 1][1] - pts[i][1]) / (dx[i] || 1); }
    t[0] = m[0]; t[n - 1] = m[n - 2];
    for (i = 1; i < n - 1; i++) t[i] = m[i - 1] * m[i] <= 0 ? 0 : (m[i - 1] + m[i]) / 2;
    for (i = 0; i < n - 1; i++) {
      if (m[i] === 0) { t[i] = 0; t[i + 1] = 0; continue; }
      var a = t[i] / m[i], b = t[i + 1] / m[i], s2 = a * a + b * b;
      if (s2 > 9) { var k = 3 / Math.sqrt(s2); t[i] = k * a * m[i]; t[i + 1] = k * b * m[i]; }
    }
    var d = 'M' + pts[0][0].toFixed(1) + ',' + pts[0][1].toFixed(1);
    for (i = 0; i < n - 1; i++) {
      var h3 = dx[i] / 3;
      d += ' C' + (pts[i][0] + h3).toFixed(1) + ',' + (pts[i][1] + t[i] * h3).toFixed(1) + ' ' + (pts[i + 1][0] - h3).toFixed(1) + ',' + (pts[i + 1][1] - t[i + 1] * h3).toFixed(1) + ' ' + pts[i + 1][0].toFixed(1) + ',' + pts[i + 1][1].toFixed(1);
    }
    return d;
  }
  var TONES = { ok: 1, warn: 1, bad: 1, info: 1, accent: 1 };
  function badge(icon, tone) { return '<span class="oc-badge' + (TONES[tone] ? ' t-' + tone : '') + '"><i class="ph ' + esc(icon) + '"></i></span>'; }
  // Tiles round big money to whole cedis so the number fits; the exact value is the tooltip.
  function kpiVal(k) {
    if (k.fmt === 'money' && !isNaN(k.value) && k.value !== null && k.value !== '' && Math.abs(k.value) >= 1000) return (OC.currency || 'GH₵') + ' ' + num(k.value, 0);
    return fmt(k.value, k.fmt);
  }
  function kpiTile(k, vars) {
    var tag = k.href ? 'a' : 'div';
    return '<' + tag + ' class="oc-kpi' + (k.href ? ' is-link' : '') + (TONES[k.tone] ? ' oc-kpi-tone-' + esc(k.tone) : '') + '" style="' + vars + '"' + (k.href ? ' href="' + esc(k.href) + '"' : '') + (k.title ? ' title="' + esc(k.title) + '"' : '') + '>' +
      '<div class="oc-kpi-label"><span>' + esc(k.label) + '</span>' + spark(k.spark, k.spark_kind, 72, 30) + (k.href ? '<i class="ph ph-arrow-up-right oc-kpi-go"></i>' : '') + '</div>' +
      '<div class="oc-kpi-body">' + badge(kpiIcon(k), k.tone) +
      '<div class="oc-kpi-num"><b class="oc-kpi-value' + (String(kpiVal(k)).length > 8 ? ' is-long' : '') + '" title="' + esc(fmt(k.value, k.fmt)) + '">' + esc(kpiVal(k)) + '</b>' + delta(k.delta, k.delta_good) + '</div></div>' +
      (k.foot ? '<div class="oc-kpi-foot">' + esc(k.foot) + '</div>' : '') +
      // the same sparkline again, full width at the foot — shown instead of the one beside the label when the tile is narrow
      (k.spark && k.spark.length > 1 ? '<div class="oc-kpi-sb">' + spark(k.spark, k.spark_kind, 160, 26) + '</div>' : '') + '</' + tag + '>';
  }
  R.kpis = function (w) {
    var items = w.items || [], v = tierVars(items.length, [2, 3, 5, 6]);
    return '<div class="oc-tq"><div class="oc-kpis">' + items.map(function (k, i) { return kpiTile(k, v(i)); }).join('') + '</div></div>';
  };
  // One big number with a wide sparkline.
  R.stat = function (w) {
    var k = w.item || w;
    return '<section class="dc-card oc-stat">' +
      '<div class="oc-stat-h">' + badge(kpiIcon(k), k.tone) + '<span>' + esc(k.label || w.title || '') + '</span>' + (k.href ? '<a class="oc-stat-go" href="' + esc(k.href) + '" aria-label="Open"><i class="ph ph-arrow-up-right"></i></a>' : '') + '</div>' +
      '<div class="oc-stat-v"><b>' + esc(fmt(k.value, k.fmt)) + '</b>' + delta(k.delta, k.delta_good) + '</div>' +
      (k.foot || k.sub ? '<div class="oc-kpi-foot">' + esc(k.foot || k.sub) + '</div>' : '') +
      (k.spark && k.spark.length > 1 ? '<div class="oc-stat-spark">' + spark(k.spark, k.spark_kind || 'area', 300, 64) + '</div>' : '') + '</section>';
  };
  function toneColor(t, i) { return TONES[t] ? (t === 'accent' ? 'var(--accent)' : 'var(--' + t + ')') : PALETTE[i % PALETTE.length]; }
  R.donut = function (w) {
    var items = (w.items || []).filter(function (i) { return +i.value > 0; }), total = 0;
    items.forEach(function (i) { total += +i.value; });
    if (!total) return card(w, empty(w.empty || 'No data in this period.'));
    var r = 44, C = 2 * Math.PI * r, off = 0, segs = '';
    items.forEach(function (it, i) {
      var len = C * it.value / total, gap = items.length > 1 && len > 3 ? 1.6 : 0;
      segs += '<circle r="' + r + '" cx="60" cy="60" fill="none" stroke="' + toneColor(it.tone, i) + '" stroke-width="15" stroke-dasharray="' + Math.max(0.01, len - gap).toFixed(2) + ' ' + (C - len + gap).toFixed(2) + '" stroke-dashoffset="' + (-off).toFixed(2) + '" data-tip="' + esc(it.label + ': ' + fmt(it.value, w.fmt) + ' (' + num(100 * it.value / total, 1) + '%)') + '"/>';
      off += len;
    });
    var c = w.center || { value: fmt(total, w.fmt === 'money' ? 'money' : 'num'), label: 'Total' };
    var leg = '<ul class="oc-donut-leg">' + items.map(function (it, i) {
      return '<li><i style="background:' + toneColor(it.tone, i) + '"></i><span>' + esc(it.label) + '</span><b>' + esc(fmt(it.value, w.fmt)) + '</b><em>' + num(100 * it.value / total, 1) + '%</em></li>';
    }).join('') + '</ul>';
    return card(w, '<div class="oc-donut"><div class="oc-donut-ring"><svg viewBox="0 0 120 120" role="img" aria-label="' + esc(w.title) + '"><circle r="' + r + '" cx="60" cy="60" fill="none" stroke="var(--line)" stroke-width="15"/><g transform="rotate(-90 60 60)">' + segs + '</g></svg>' +
      '<div class="oc-donut-c"><b>' + esc(c.value) + '</b><small>' + esc(c.label || '') + '</small></div></div>' + leg + '</div>');
  };
  R.funnel = function (w) {
    var items = w.items || [];
    if (!items.length) return card(w, empty(w.empty));
    var first = +items[0].value || 0, last = +items[items.length - 1].value || 0;
    var body = '<div class="oc-funnel">' + items.map(function (it, i) {
      var pct = first ? Math.max(2, 100 * it.value / first) : 0, prev = i ? +items[i - 1].value : 0;
      return '<div class="oc-funnel-row"><span class="oc-funnel-l">' + esc(it.label) + (it.sub ? '<small>' + esc(it.sub) + '</small>' : '') + '</span>' +
        '<span class="oc-funnel-track"><b style="width:' + pct.toFixed(1) + '%;opacity:' + (1 - i * 0.5 / items.length).toFixed(2) + '"></b></span>' +
        '<em>' + esc(fmt(it.value, w.fmt)) + '</em>' +
        '<span class="oc-funnel-c">' + (i ? (prev ? num(100 * it.value / prev, 1) + '%' : '—') : '') + '</span></div>';
    }).join('') + '</div>';
    return card(Object.assign({}, w, { sub: w.sub || (first ? 'Overall ' + num(100 * last / first, 1) + '%' : '') }), body);
  };
  R.heatmap = function (w) {
    var rows = w.rows || [], cols = w.cols || [], vals = w.values || [], max = 0;
    vals.forEach(function (r) { (r || []).forEach(function (v) { max = Math.max(max, +v || 0); }); });
    if (!rows.length || !cols.length) return card(w, empty(w.empty));
    var every = cols.length > 16 ? 3 : (cols.length > 10 ? 2 : 1);
    var h = '<div class="oc-heat" style="grid-template-columns:minmax(36px,auto) repeat(' + cols.length + ',minmax(0,1fr))"><span></span>' +
      cols.map(function (c, i) { return '<span class="oc-heat-c">' + (i % every === 0 ? esc(c) : '') + '</span>'; }).join('');
    rows.forEach(function (r, ri) {
      h += '<span class="oc-heat-r">' + esc(r) + '</span>';
      cols.forEach(function (c, ci) {
        var v = +((vals[ri] || [])[ci]) || 0, p = max ? v / max : 0;
        h += '<span class="oc-heat-x" style="--h:' + (p ? (10 + 85 * p).toFixed(0) : 0) + '%" data-tip="' + esc(r + ' · ' + c + ': ' + fmt(v, w.fmt || 'num')) + '"></span>';
      });
    });
    h += '</div><div class="oc-heat-leg"><span>Less</span>' + [0, 25, 50, 75, 95].map(function (p) { return '<i style="--h:' + p + '%"></i>'; }).join('') + '<span>More</span></div>';
    return card(w, h);
  };
  R.progress = function (w) {
    var items = w.items || [];
    return card(w, items.length ? '<div class="oc-prog">' + items.map(function (it) {
      var f = it.fmt || w.fmt, t = +it.target || 0, p = t ? 100 * (+it.value || 0) / t : 0;
      var tone = it.tone || (!t ? 'accent' : p >= 100 ? 'ok' : p >= 70 ? 'accent' : p >= 40 ? 'warn' : 'bad');
      return '<div class="oc-prog-row"><div class="oc-prog-top"><span><b>' + esc(it.label) + '</b>' + (it.sub ? '<small>' + esc(it.sub) + '</small>' : '') + '</span>' +
        '<span class="oc-prog-n"><b>' + esc(fmt(it.value, f)) + '</b>' + (t ? ' / ' + esc(fmt(t, f)) + ' <em class="t-' + tone + '">' + num(p, p < 10 ? 1 : 0) + '%</em>' : '') + '</span></div>' +
        '<div class="oc-prog-track"><b class="t-' + tone + '" style="width:' + Math.min(100, Math.max(t ? 1 : 0, p)).toFixed(1) + '%"></b></div></div>';
    }).join('') + '</div>' : empty(w.empty));
  };
  // Clickable navigation cards.
  R.tiles = function (w) {
    var items = w.items || [], v = tierVars(items.length, [1, 2, 4, 4]);
    var grid = '<div class="oc-tq"><div class="oc-tiles">' + items.map(function (t, i) {
      var tag = t.href ? 'a' : 'div';
      return '<' + tag + ' class="oc-tile' + (t.href ? ' is-link' : '') + '" style="' + v(i) + '"' + (t.href ? ' href="' + esc(t.href) + '"' + (t.blank ? ' target="_blank" rel="noopener"' : '') : '') + '>' +
        badge(t.icon || kpiIcon(t), t.tone) + '<span class="oc-tile-t"><b>' + esc(t.label) + '</b>' + (t.sub ? '<small>' + esc(t.sub) + '</small>' : '') + '</span>' +
        (t.value !== undefined && t.value !== null ? '<span class="oc-tile-v">' + esc(fmt(t.value, t.fmt)) + '</span>' : '') +
        (t.href ? '<i class="ph ph-caret-right oc-tile-go"></i>' : '') + '</' + tag + '>';
    }).join('') + '</div></div>';
    return w.title ? card(w, grid) : grid;
  };
  function sortKey(v) {
    if (v && typeof v === 'object' && !Array.isArray(v)) v = v.s !== undefined ? v.s : v.v;
    return v === null || v === undefined ? '' : String(v);
  }
  R.table = function (w, idx) {
    var cols = w.cols || [], rows = w.rows || [];
    var hasAct = rows.some(function (r) { return r._actions && r._actions.length; });
    var sortable = w.sort !== false && rows.length > 1;
    var body = rows.length ? '<div class="dc-table-wrap"><table class="dc-table oc-cards"><thead><tr>' + cols.map(function (c, ci) {
      return '<th' + (c.cls ? ' class="' + esc(c.cls) + '"' : '') + (sortable && c.sort !== false ? ' data-oc-sort="' + ci + '" tabindex="0" aria-sort="none" title="Sort"' : '') + '>' + esc(c.label) + (sortable && c.sort !== false ? '<i class="ph ph-caret-up-down oc-sort-i"></i>' : '') + '</th>';
    }).join('') +
      (hasAct ? '<th></th>' : '') + '</tr></thead><tbody>' + rows.map(function (r) {
        return '<tr>' + cols.map(function (c) { return '<td data-label="' + esc(c.label || '') + '" data-s="' + esc(sortKey(r[c.key])) + '"' + (c.cls ? ' class="' + esc(c.cls) + '"' : '') + '>' + cell(r[c.key], c) + '</td>'; }).join('') +
          (hasAct ? '<td class="oc-td-actions"><div class="oc-row-actions">' + (r._actions || []).map(function (a) { return btn(a, true); }).join('') + '</div></td>' : '') + '</tr>';
      }).join('') + '</tbody></table></div>' : empty(w.empty);
    var find = rows.length > 10 && w.search !== false ? '<span class="oc-tsearch"><i class="ph ph-magnifying-glass"></i><input type="search" class="dc-input" placeholder="Search ' + rows.length + ' rows…" data-oc-tsearch aria-label="Search this table"></span>' : '';
    var exp = w.export !== false && rows.length ? '<span class="oc-export"><button class="dc-btn dc-btn-sm" data-oc-export="csv" data-w="' + idx + '" title="CSV">CSV</button>' +
      '<button class="dc-btn dc-btn-sm" data-oc-export="xls" data-w="' + idx + '" title="Excel">Excel</button><button class="dc-btn dc-btn-sm" data-oc-export="pdf" data-w="' + idx + '" title="PDF">PDF</button></span>' : '';
    return card(w, body, find + (w.right || '') + exp + (w.buttons || []).map(function (a) { return btn(a, true); }).join(''));
  };
  // Client-side sort: numbers numerically (money, counts, unix times), else text.
  function sortTable(th) {
    var table = th.closest('table'), tb = table.tBodies[0], ci = +th.getAttribute('data-oc-sort');
    var dir = th.getAttribute('aria-sort') === 'ascending' ? 'descending' : 'ascending';
    Array.prototype.forEach.call(table.querySelectorAll('th[data-oc-sort]'), function (h) { h.setAttribute('aria-sort', 'none'); var i = h.querySelector('.oc-sort-i'); if (i) i.className = 'ph ph-caret-up-down oc-sort-i'; });
    th.setAttribute('aria-sort', dir);
    var ic = th.querySelector('.oc-sort-i'); if (ic) ic.className = 'ph ' + (dir === 'ascending' ? 'ph-caret-up' : 'ph-caret-down') + ' oc-sort-i';
    var rows = Array.prototype.slice.call(tb.rows), sign = dir === 'ascending' ? 1 : -1;
    var keys = rows.map(function (tr) { var td = tr.cells[ci]; return td ? td.getAttribute('data-s') || '' : ''; });
    var numeric = keys.every(function (k) { return k === '' || !isNaN(k); });
    rows.map(function (tr, i) { return [tr, keys[i]]; }).sort(function (a, b) {
      if (a[1] === '' && b[1] !== '') return 1; if (b[1] === '' && a[1] !== '') return -1;
      return sign * (numeric ? (+a[1]) - (+b[1]) : a[1].localeCompare(b[1], undefined, { numeric: true, sensitivity: 'base' }));
    }).forEach(function (p) { tb.appendChild(p[0]); });
  }
  document.addEventListener('click', function (ev) { var th = ev.target.closest && ev.target.closest('th[data-oc-sort]'); if (th) sortTable(th); });
  document.addEventListener('keydown', function (ev) { if ((ev.key === 'Enter' || ev.key === ' ') && ev.target.matches && ev.target.matches('th[data-oc-sort]')) { ev.preventDefault(); sortTable(ev.target); } });
  document.addEventListener('input', function (ev) {
    var el = ev.target;
    if (!el.hasAttribute || !el.hasAttribute('data-oc-tsearch')) return;
    var q = el.value.trim().toLowerCase(), tb = el.closest('.dc-card').querySelector('tbody');
    if (!tb) return;
    Array.prototype.forEach.call(tb.rows, function (tr) { tr.style.display = !q || tr.textContent.toLowerCase().indexOf(q) >= 0 ? '' : 'none'; });
  });
  var PALETTE = ['var(--accent)', 'var(--info)', 'var(--teal)', 'var(--warn)', 'var(--ok)', 'var(--bad)'];
  var CHART_N = 0;
  // A "nice" axis: 4 steps of 1/2/2.5/5 × 10^k that cover the max.
  function niceAxis(max) {
    if (max <= 0) return { top: 1, step: 0.25 };
    var raw = max / 4, p = Math.pow(10, Math.floor(Math.log10(raw))), m = [1, 2, 2.5, 5, 10];
    for (var i = 0; i < m.length; i++) if (m[i] * p * 4 >= max) return { top: m[i] * p * 4, step: m[i] * p };
    return { top: 10 * p * 4, step: 10 * p };
  }
  function axisLabel(v, f) { var c = compact(v); return f === 'money' ? c : (f === 'pct' ? c + '%' : c); }
  R.chart = function (w) {
    var labels = w.labels || [], series = (w.series || []).filter(function (x) { return x && x.values; }), targets = w.targets || [];
    if (!labels.length || !series.length) return card(w, empty(w.empty || 'No data in this period.'));
    var id = 'occ' + (++CHART_N), kind = w.kind || 'bar', area = kind === 'area', lineish = kind === 'line' || area;
    // Drawn at the card's real pixel width so text stays the same size at any span or screen.
    var W = Math.round(Math.max(300, Math.min(1400, w._px || 640))), H = W < 420 ? 210 : 230, L = 48, B = 28, T = 14, Rr = 10, ih = H - B - T, iw = W - L - Rr;
    var stacked = !!w.stacked, max = 0;
    labels.forEach(function (_, i) {
      if (stacked) { var s = 0; series.forEach(function (x) { s += +x.values[i] || 0; }); max = Math.max(max, s); }
      else series.forEach(function (x) { max = Math.max(max, +x.values[i] || 0); });
    });
    targets.forEach(function (t) { max = Math.max(max, +t.value || 0); });
    var ax = niceAxis(max), nice = ax.top;
    var yOf = function (v) { return T + ih - ih * v / nice; };
    var g = '<defs>' + series.map(function (_, si) { return '<linearGradient id="' + id + 'g' + si + '" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="' + PALETTE[si % 6] + '" stop-opacity=".32"/><stop offset="1" stop-color="' + PALETTE[si % 6] + '" stop-opacity="0"/></linearGradient>'; }).join('') + '</defs>';
    for (var k = 0; k <= 4; k++) { var y = yOf(ax.step * k); g += '<line class="grid' + (k ? '' : ' base') + '" x1="' + L + '" x2="' + (W - Rr) + '" y1="' + y + '" y2="' + y + '"/><text x="' + (L - 8) + '" y="' + (y + 3.5) + '" text-anchor="end">' + esc(axisLabel(ax.step * k, w.fmt)) + '</text>'; }
    var step = iw / labels.length, every = Math.max(1, Math.ceil(labels.length / Math.max(3, Math.floor(iw / 48))));
    labels.forEach(function (l, i) {
      if (i % every !== 0 && i !== labels.length - 1) return;
      if (i === labels.length - 1 && i % every !== 0 && (i % every) < every / 2) return;   // no crowding at the end
      var t = String(l); if (t.length > 11) t = t.slice(0, 10) + '…';
      g += '<text x="' + (L + step * i + step / 2) + '" y="' + (H - 9) + '" text-anchor="middle">' + esc(t) + '</text>';
    });
    var cx = function (i) { return L + step * i + step / 2; };
    if (lineish) {
      var acc = labels.map(function () { return 0; });
      series.forEach(function (s, si) {
        // null = no point (forecast overlays start where history ends); dashed for "Forecast"/band series.
        var segs = [[]];
        s.values.forEach(function (v, i) {
          if (v === null || v === undefined) { if (segs[segs.length - 1].length) segs.push([]); return; }
          var base = stacked ? acc[i] : 0, top = base + (+v || 0);
          segs[segs.length - 1].push([cx(i), yOf(top), yOf(base)]);
          if (stacked) acc[i] = top;
        });
        var dash = /forecast|low|high/i.test(s.name || '') || s.dashed ? ' stroke-dasharray="5 4"' : '';
        segs.forEach(function (pts) {
          if (!pts.length) return;
          var line = w.smooth === false ? 'M' + pts.map(function (p) { return p[0].toFixed(1) + ',' + p[1].toFixed(1); }).join(' L') : smoothPath(pts);
          if (area && !dash) {
            var back = pts.slice().reverse().map(function (p) { return p[0].toFixed(1) + ',' + p[2].toFixed(1); }).join(' L');
            g += '<path d="' + line + ' L' + back + ' Z" fill="url(#' + id + 'g' + si + ')"/>';
          }
          g += '<path d="' + line + '" fill="none" stroke="' + PALETTE[si % 6] + '" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"' + dash + '/>';
          if (pts.length <= 31) pts.forEach(function (p) { g += '<circle cx="' + p[0].toFixed(1) + '" cy="' + p[1].toFixed(1) + '" r="2.6" fill="var(--surface)" stroke="' + PALETTE[si % 6] + '" stroke-width="1.6"/>'; });
        });
      });
    } else {
      var bw = Math.max(2, Math.min(34, step * 0.66 / (stacked ? 1 : series.length)));
      labels.forEach(function (lab, i) {
        var acc2 = 0, x0 = cx(i) - (stacked ? bw : bw * series.length) / 2;
        series.forEach(function (s, si) {
          var v = +s.values[i] || 0, h = ih * v / nice;
          var x = x0 + (stacked ? 0 : bw * si), y = yOf(v + (stacked ? acc2 : 0));
          var top = !stacked || si === series.length - 1 || !series.slice(si + 1).some(function (z) { return +z.values[i] > 0; });
          g += '<rect x="' + x.toFixed(1) + '" y="' + y.toFixed(1) + '" width="' + (bw - (stacked ? 0 : 1)).toFixed(1) + '" height="' + Math.max(0, h).toFixed(1) + '" rx="' + (top ? Math.min(4, bw / 3) : 0).toFixed(1) + '" fill="' + PALETTE[si % 6] + '"/>';
          acc2 += v;
        });
      });
    }
    targets.forEach(function (t) {
      var y = yOf(+t.value || 0);
      g += '<line class="oc-target" x1="' + L + '" x2="' + (W - Rr) + '" y1="' + y.toFixed(1) + '" y2="' + y.toFixed(1) + '"/><text class="oc-target-t" x="' + (W - Rr - 2) + '" y="' + (y - 4).toFixed(1) + '" text-anchor="end">' + esc((t.name || 'Target') + ' ' + fmt(t.value, w.fmt)) + '</text>';
    });
    // Hover columns: one invisible strip per label with every series' value.
    labels.forEach(function (lab, i) {
      var tip = String(lab) + series.map(function (s) { var v = s.values[i]; return v === null || v === undefined ? '' : '\n' + (s.name || '') + ': ' + fmt(v, w.fmt); }).join('');
      if (stacked && series.length > 1) { var tot = 0; series.forEach(function (s) { tot += +s.values[i] || 0; }); tip += '\nTotal: ' + fmt(tot, w.fmt); }
      g += '<rect class="oc-hov" x="' + (L + step * i).toFixed(1) + '" y="' + T + '" width="' + step.toFixed(1) + '" height="' + ih + '" data-tip="' + esc(tip) + '"/>';
    });
    var legend = series.length > 1 || w.legend || targets.length ? '<div class="oc-legend">' + series.map(function (s, si) { return '<span><i style="background:' + PALETTE[si % 6] + '"></i>' + esc(s.name) + '</span>'; }).join('') +
      targets.map(function (t) { return '<span><i class="oc-leg-dash"></i>' + esc(t.name || 'Target') + '</span>'; }).join('') + '</div>' : '';
    return card(w, '<svg class="oc-chart" viewBox="0 0 ' + W + ' ' + H + '" role="img" aria-label="' + esc(w.title) + '">' + g + '</svg>' + legend);
  };
  function compact(n) { if (Math.abs(n) >= 1e6) return (n / 1e6).toFixed(1) + 'M'; if (Math.abs(n) >= 1e3) return (n / 1e3).toFixed(n >= 1e4 ? 0 : 1) + 'k'; return Math.round(n * 100) / 100; }
  R.hbar = function (w) {
    var items = w.items || [], max = 0;
    items.forEach(function (i) { max = Math.max(max, +i.value || 0); });
    return card(w, items.length ? '<div class="oc-hbar">' + items.map(function (i) {
      return '<div class="oc-hbar-row"><span title="' + esc(i.label) + '">' + esc(i.label) + '</span><span class="oc-hbar-track"><b style="width:' + (max ? Math.max(1, 100 * i.value / max) : 0) + '%"></b></span><em>' + esc(fmt(i.value, w.fmt)) + (i.sub ? ' <small class="dc-faint">' + esc(i.sub) + '</small>' : '') + '</em></div>';
    }).join('') + '</div>' : empty(w.empty));
  };
  R.list = function (w) {
    var items = w.items || [];
    return card(w, items.length ? '<div class="dc-list">' + items.map(function (i) {
      return '<div class="dc-list-row"><div class="dc-grow"><div>' + esc(i.title) + '</div>' + (i.sub ? '<small>' + esc(i.sub) + '</small>' : '') + '</div>' +
        (i.pill ? pill(i.pill, i.tone) : '') + (i.ts ? '<time>' + esc(ago(i.ts)) + '</time>' : '') + (i.actions ? '<div class="oc-row-actions">' + i.actions.map(function (a) { return btn(a, true); }).join('') + '</div>' : '') + '</div>';
    }).join('') + '</div>' : empty(w.empty, 'ph-check'));
  };
  R.form = function (w) {
    var a = { label: w.submit || 'Save', action: w.action, params: w.params || {}, form: true, primary: true, confirm: w.confirm, icon: w.submitIcon, self: w.self, client: w.client };
    var i = ACTIONS.push(a) - 1;
    var f = '<form class="oc-form" data-oc-form="' + i + '"><div class="dc-fields">' + (w.fields || []).map(field).join('') + '</div>' +
      (w.note ? '<p class="oc-note">' + esc(w.note) + '</p>' : '') + '<div class="oc-actions oc-submit"><button class="dc-btn dc-btn-primary" type="submit"' + (OC.canAct || w.self ? '' : ' disabled') + '><i class="ph ' + esc(a.icon || submitIcon(a.label)) + '"></i> ' + esc(a.label) + '</button></div></form>';
    return card(w, f);
  };
  function submitIcon(label) {
    var l = String(label || '').toLowerCase();
    if (/search|find|check|look/.test(l)) return 'ph-magnifying-glass';
    if (/send|share|invite/.test(l)) return 'ph-paper-plane-tilt';
    if (/pay|top up|withdraw/.test(l)) return 'ph-hand-coins';
    if (/redeem|voucher/.test(l)) return 'ph-gift';
    if (/ask|question/.test(l)) return 'ph-sparkle';
    if (/add|create|new/.test(l)) return 'ph-plus-circle';
    if (/upload/.test(l)) return 'ph-upload-simple';
    return 'ph-check-circle';
  }
  function fieldIcon(f) {
    if (f.icon) return f.icon;
    var n = String(f.name || '').toLowerCase(), t = String(f.type || 'text');
    if (t === 'date' || t === 'datetime-local' || /date|birthday|_at$/.test(n)) return 'ph-calendar-blank';
    if (t === 'time' || /time|from$|to$/.test(n) && t === 'time') return 'ph-clock';
    if (t === 'email' || /mail/.test(n)) return 'ph-envelope-simple';
    if (t === 'tel' || /phone|msisdn|momo|mobile/.test(n)) return 'ph-phone';
    if (t === 'password' || /pass|secret|key$/.test(n)) return 'ph-lock-simple';
    if (t === 'url' || /url|link|host/.test(n)) return 'ph-link';
    if (/amount|price|fee|cost|ghs|_minor$|balance|spend|total/.test(n)) return 'ph-currency-circle-dollar';
    if (/code|ref|reference|tracking|awb/.test(n)) return 'ph-hash';
    if (/search|q$/.test(n)) return 'ph-magnifying-glass';
    if (/name|user|who/.test(n)) return 'ph-user';
    if (/points|qty|count|days|hours|number|pct|percent/.test(n) || t === 'number') return 'ph-hash';
    if (t === 'select') return '';
    return '';
  }
  function field(f) {
    var id = 'f_' + Math.random().toString(36).slice(2), wide = f.wide || f.type === 'textarea' ? ' oc-wide' : '';
    var v = f.value === null || f.value === undefined ? '' : f.value, inp;
    if (f.type === 'multiselect') return '<div class="dc-field oc-wide"><label for="' + id + '">' + esc(f.label) + '</label>' + multiSelect(f, id) + (f.help ? '<p class="oc-note">' + esc(f.help) + '</p>' : '') + '</div>';
    if (f.type === 'chips') return '<div class="dc-field' + (wide || ((f.options || []).length > 4 ? ' oc-wide' : '')) + '"><label>' + esc(f.label) + '</label>' + chipSet(f) + (f.help ? '<p class="oc-note">' + esc(f.help) + '</p>' : '') + '</div>';
    if (f.type === 'select') inp = '<select class="dc-input" id="' + id + '" name="' + esc(f.name) + '">' + (f.options || []).map(function (o) { o = Array.isArray(o) ? o : [o, o]; return '<option value="' + esc(o[0]) + '"' + (String(o[0]) === String(v) ? ' selected' : '') + '>' + esc(o[1]) + '</option>'; }).join('') + '</select>';
    else if (f.type === 'textarea') inp = '<textarea class="dc-input" id="' + id + '" name="' + esc(f.name) + '" placeholder="' + esc(f.placeholder || '') + '">' + esc(v) + '</textarea>';
    else if (f.type === 'checkbox') return '<div class="dc-field' + wide + '"><label class="oc-check"><input type="checkbox" name="' + esc(f.name) + '" value="1"' + (v && v !== '0' ? ' checked' : '') + '> ' + esc(f.label) + '</label>' + (f.help ? '<p class="oc-note">' + esc(f.help) + '</p>' : '') + '</div>';
    else {
      var isDate = f.type === 'date' || f.type === 'datetime-local' || f.type === 'time';
      var ph = f.placeholder || (isDate ? (f.type === 'time' ? 'Select a time' : 'Select a date') : '');
      inp = '<input class="dc-input' + (isDate && v === '' ? ' oc-empty' : '') + '" id="' + id + '" type="' + esc(f.type || 'text') + '" name="' + esc(f.name) + '" value="' + esc(v) + '" placeholder="' + esc(ph) + '"' + (isDate ? ' data-ph="' + esc(ph) + '"' : '') + (f.step ? ' step="' + esc(f.step) + '"' : '') + (f.required ? ' required' : '') + (f.readonly ? ' readonly' : '') + '>';
    }
    var ic = f.type === 'textarea' ? '' : fieldIcon(f);
    var dph = (f.type === 'date' || f.type === 'datetime-local' || f.type === 'time') ? (f.placeholder || (f.type === 'time' ? 'Select a time' : 'Select a date')) : '';
    if (ic) inp = '<span class="oc-ic"' + (dph ? ' data-ph-text="' + esc(dph) + '"' : '') + '><i class="ph ' + esc(ic) + '" aria-hidden="true"></i>' + inp + '</span>';
    return '<div class="dc-field' + wide + '"><label for="' + id + '">' + esc(f.label) + (f.hint ? ' <code>' + esc(f.hint) + '</code>' : '') + '</label>' + inp + (f.help ? '<p class="oc-note">' + esc(f.help) + '</p>' : '') + '</div>';
  }
  // ── multiselect / chips: the chosen values post as one comma-joined field ──
  function optList(f) { return (f.options || []).map(function (o) { return Array.isArray(o) ? o : [o, o]; }); }
  function valList(v) { return (Array.isArray(v) ? v : String(v === null || v === undefined ? '' : v).split(',')).map(function (x) { return String(x).trim(); }).filter(Boolean); }
  function multiSelect(f, id) {
    var opts = optList(f), sel = valList(f.value), groups = [], byG = {};
    opts.forEach(function (o) { var g = o[2] || ''; if (!byG[g]) { byG[g] = []; groups.push(g); } byG[g].push(o); });
    var pop = groups.map(function (g) {
      return '<span class="oc-ms-grp" data-g="' + esc(g) + '">' + (g ? '<span class="oc-ms-gh"><span>' + esc(g) + '</span><button type="button" class="dc-link" data-oc-ms-all>Select all</button></span>' : '') +
        byG[g].map(function (o) { var on = sel.indexOf(String(o[0])) >= 0; return '<button type="button" class="oc-ms-o' + (on ? ' is-on' : '') + '" data-v="' + esc(o[0]) + '" data-l="' + esc(o[1]) + '" role="option" aria-selected="' + on + '"><i class="ph ph-check"></i><span>' + esc(o[1]) + '</span>' + (g ? '<small>' + esc(g) + '</small>' : '') + '</button>'; }).join('') + '</span>';
    }).join('');
    return '<span class="oc-ms" data-oc-ms><input type="hidden" name="' + esc(f.name) + '" value="' + esc(sel.join(',')) + '">' +
      '<span class="oc-ms-box"><span class="oc-ms-chips"></span><input type="text" class="oc-ms-q" id="' + id + '" autocomplete="off" placeholder="' + esc(f.placeholder || 'Search and pick…') + '" role="combobox" aria-expanded="false"></span>' +
      '<span class="oc-ms-pop" role="listbox" aria-multiselectable="true" hidden>' + (pop || '<span class="oc-ms-none">No options.</span>') + '<span class="oc-ms-none" hidden>No match.</span></span></span>';
  }
  function msSync(ms) {
    var hid = ms.querySelector('input[type=hidden]'), vals = valList(hid.value), chips = '';
    Array.prototype.forEach.call(ms.querySelectorAll('.oc-ms-o'), function (o) {
      var on = vals.indexOf(o.getAttribute('data-v')) >= 0;
      o.classList.toggle('is-on', on); o.setAttribute('aria-selected', on);
    });
    vals.forEach(function (v) {
      var o = ms.querySelector('.oc-ms-o[data-v="' + (window.CSS && CSS.escape ? CSS.escape(v) : v) + '"]');
      chips += '<span class="oc-ms-chip">' + esc(o ? o.getAttribute('data-l') : v) + '<button type="button" data-oc-ms-x="' + esc(v) + '" aria-label="Remove ' + esc(o ? o.getAttribute('data-l') : v) + '"><i class="ph ph-x"></i></button></span>';
    });
    ms.querySelector('.oc-ms-chips').innerHTML = chips;
  }
  function msSet(ms, v, on) {
    var hid = ms.querySelector('input[type=hidden]'), vals = valList(hid.value), i = vals.indexOf(v);
    if (on === undefined) on = i < 0;
    if (on && i < 0) vals.push(v); if (!on && i >= 0) vals.splice(i, 1);
    hid.value = vals.join(','); msSync(ms);
  }
  function msOpen(ms, open) {
    var pop = ms.querySelector('.oc-ms-pop'); pop.hidden = !open;
    ms.classList.toggle('is-open', open); ms.querySelector('.oc-ms-q').setAttribute('aria-expanded', open);
  }
  function msFilter(ms) {
    var q = ms.querySelector('.oc-ms-q').value.trim().toLowerCase(), any = false;
    Array.prototype.forEach.call(ms.querySelectorAll('.oc-ms-grp'), function (g) {
      var vis = 0;
      Array.prototype.forEach.call(g.querySelectorAll('.oc-ms-o'), function (o) { var m = !q || (o.getAttribute('data-l') + ' ' + g.getAttribute('data-g')).toLowerCase().indexOf(q) >= 0; o.hidden = !m; if (m) vis++; });
      g.hidden = !vis; if (vis) any = true;
    });
    ms.querySelector('.oc-ms-none').hidden = any;
  }
  function chipSet(f) {
    var sel = valList(f.value);
    return '<span class="oc-chipset" data-oc-chips' + (f.single ? ' data-single' : '') + '><input type="hidden" name="' + esc(f.name) + '" value="' + esc(sel.join(',')) + '">' + optList(f).map(function (o) {
      var on = sel.indexOf(String(o[0])) >= 0;
      return '<button type="button" class="oc-chip' + (on ? ' is-on' : '') + '" data-v="' + esc(o[0]) + '" aria-pressed="' + on + '"><i class="ph ' + (on ? 'ph-check-circle' : 'ph-circle') + '"></i>' + esc(o[1]) + '</button>';
    }).join('') + '</span>';
  }
  function initFields(root) { Array.prototype.forEach.call((root || document).querySelectorAll('[data-oc-ms]'), msSync); }
  document.addEventListener('click', function (ev) {
    var t = ev.target, ms = t.closest && t.closest('[data-oc-ms]');
    Array.prototype.forEach.call(document.querySelectorAll('[data-oc-ms].is-open'), function (m) { if (m !== ms) msOpen(m, false); });
    var chip = t.closest && t.closest('[data-oc-chips] .oc-chip');
    if (chip) {
      var set = chip.parentNode, hid = set.querySelector('input[type=hidden]'), single = set.hasAttribute('data-single');
      var on = !chip.classList.contains('is-on');
      Array.prototype.forEach.call(set.querySelectorAll('.oc-chip'), function (c) {
        var st = c === chip ? on : (single ? false : c.classList.contains('is-on'));
        c.classList.toggle('is-on', st); c.setAttribute('aria-pressed', st); c.querySelector('i').className = 'ph ' + (st ? 'ph-check-circle' : 'ph-circle');
      });
      hid.value = Array.prototype.map.call(set.querySelectorAll('.oc-chip.is-on'), function (c) { return c.getAttribute('data-v'); }).join(',');
      return;
    }
    if (!ms) return;
    var x = t.closest('[data-oc-ms-x]');
    if (x) { msSet(ms, x.getAttribute('data-oc-ms-x'), false); return; }
    var o = t.closest('.oc-ms-o');
    if (o) { msSet(ms, o.getAttribute('data-v')); ms.querySelector('.oc-ms-q').focus(); return; }
    var all = t.closest('[data-oc-ms-all]');
    if (all) {
      var opts = Array.prototype.filter.call(all.closest('.oc-ms-grp').querySelectorAll('.oc-ms-o'), function (z) { return !z.hidden; });
      var every = opts.every(function (z) { return z.classList.contains('is-on'); });
      opts.forEach(function (z) { msSet(ms, z.getAttribute('data-v'), !every); });
      return;
    }
    if (t.closest('.oc-ms-box')) { ms.querySelector('.oc-ms-q').focus(); msOpen(ms, true); }
  });
  document.addEventListener('focusin', function (ev) { var ms = ev.target.closest && ev.target.closest('[data-oc-ms]'); if (ms && ev.target.classList.contains('oc-ms-q')) msOpen(ms, true); });
  document.addEventListener('input', function (ev) { if (ev.target.classList && ev.target.classList.contains('oc-ms-q')) { var ms = ev.target.closest('[data-oc-ms]'); msOpen(ms, true); msFilter(ms); } });
  document.addEventListener('keydown', function (ev) {
    var q = ev.target; if (!q.classList || !q.classList.contains('oc-ms-q')) return;
    var ms = q.closest('[data-oc-ms]');
    if (ev.key === 'Enter') { ev.preventDefault(); var first = Array.prototype.filter.call(ms.querySelectorAll('.oc-ms-o'), function (o) { return !o.hidden && !o.closest('.oc-ms-grp').hidden; })[0]; if (first) { msSet(ms, first.getAttribute('data-v')); q.value = ''; msFilter(ms); } }
    else if (ev.key === 'Backspace' && !q.value) { var vals = valList(ms.querySelector('input[type=hidden]').value); if (vals.length) msSet(ms, vals[vals.length - 1], false); }
    else if (ev.key === 'Escape') { ev.stopImmediatePropagation(); msOpen(ms, false); }
  });
  document.addEventListener('input', function (e) { if (e.target.classList && e.target.hasAttribute('data-ph')) e.target.classList.toggle('oc-empty', !e.target.value); });
  document.addEventListener('change', function (e) { if (e.target.classList && e.target.hasAttribute('data-ph')) e.target.classList.toggle('oc-empty', !e.target.value); });
  // A grid of switches: rows × channels. Each flip posts {action, id, field, value}
  // and updates in place; the column header offers all-on / all-off (bulk action).
  // Cells in w.rows[i].locked[key] are shown but cannot be changed.
  var MATRIX = [];
  R.matrix = function (w) {
    var mi = MATRIX.push(w) - 1, cols = w.cols || [], rows = w.rows || [], can = OC.canAct;
    var q = '<div class="oc-matrix-tools"><input class="dc-input" type="search" placeholder="Filter…" data-oc-mfilter="' + mi + '"></div>';
    var head = '<tr><th>' + esc(w.rowLabel || 'Item') + '</th>' + cols.map(function (c) {
      var on = rows.filter(function (r) { return r.values && r.values[c.key]; }).length;
      return '<th class="c"><div>' + esc(c.label) + '</div><small class="dc-faint">' + on + '/' + rows.length + '</small>' +
        (w.bulk && can ? '<div class="oc-matrix-bulk"><button type="button" class="dc-link" data-oc-mbulk="' + mi + '" data-f="' + esc(c.key) + '" data-v="1">all on</button> · <button type="button" class="dc-link bad" data-oc-mbulk="' + mi + '" data-f="' + esc(c.key) + '" data-v="0">all off</button></div>' : '') + '</th>';
    }).join('') + '</tr>';
    var body = rows.map(function (r) {
      return '<tr data-oc-mrow="' + esc((r.label + ' ' + (r.sub || '')).toLowerCase()) + '"><td><b>' + esc(r.label) + '</b>' + (r.badge ? ' ' + pill(r.badge[0], r.badge[1]) : '') + (r.sub ? '<small>' + esc(r.sub) + '</small>' : '') + '</td>' + cols.map(function (c) {
        var on = !!(r.values && r.values[c.key]), locked = !!(r.locked && r.locked[c.key]);
        return '<td class="c"><label class="dc-switch' + (locked ? ' oc-locked' : '') + '" title="' + esc(locked ? (r.lockedWhy || 'Locked') : c.label + (on ? ': on' : ': off')) + '"><input type="checkbox" data-oc-matrix="' + mi + '" data-id="' + esc(r.id) + '" data-f="' + esc(c.key) + '"' + (on ? ' checked' : '') + (can && !locked ? '' : ' disabled') + '><span></span></label></td>';
      }).join('') + '</tr>';
    }).join('');
    return card(w, (w.text ? '<p class="oc-note" style="margin:0 0 10px">' + esc(w.text) + '</p>' : '') + (rows.length > 8 ? q : '') + (rows.length ? '<div class="dc-table-wrap"><table class="dc-table oc-matrix"><thead>' + head + '</thead><tbody>' + body + '</tbody></table></div>' : empty(w.empty)));
  };
  document.addEventListener('change', function (ev) {
    var el = ev.target;
    if (!el.hasAttribute || !el.hasAttribute('data-oc-matrix')) return;
    var w = MATRIX[+el.getAttribute('data-oc-matrix')], on = el.checked;
    if (!w) return;
    if (!on && w.confirmOff && !confirm(w.confirmOff)) { el.checked = true; return; }
    el.disabled = true;
    post(w.action, Object.assign({}, w.params || {}, { id: el.getAttribute('data-id'), field: el.getAttribute('data-f'), value: on ? 1 : 0 })).then(function (r) {
      el.disabled = false; toast(r.message || (r.ok ? 'Saved.' : 'Not saved.'), r.ok);
      if (!r.ok) el.checked = !on;
    });
  });
  document.addEventListener('input', function (ev) {
    var el = ev.target;
    if (!el.hasAttribute || !el.hasAttribute('data-oc-mfilter')) return;
    var q = el.value.trim().toLowerCase(), tbl = el.closest('.dc-card').querySelector('tbody');
    Array.prototype.forEach.call(tbl.rows, function (tr) { tr.style.display = !q || tr.getAttribute('data-oc-mrow').indexOf(q) >= 0 ? '' : 'none'; });
  });
  document.addEventListener('click', function (ev) {
    var b = ev.target.closest && ev.target.closest('[data-oc-mbulk]');
    if (!b) return;
    var w = MATRIX[+b.getAttribute('data-oc-mbulk')], v = b.getAttribute('data-v'), f = b.getAttribute('data-f');
    if (!confirm('Switch "' + f + '" ' + (v === '1' ? 'ON' : 'OFF') + ' for every row here?')) return;
    post(w.bulkAction || w.action + '_bulk', Object.assign({}, w.params || {}, { field: f, value: v })).then(after);
  });
  R.actions = function (w) { return card(w, (w.text ? '<p class="oc-note" style="margin-bottom:10px">' + esc(w.text) + '</p>' : '') + '<div class="oc-actions">' + (w.buttons || []).map(function (a) { return btn(a); }).join('') + '</div>', ''); };
  R.callout = function (w) {
    var icon = { bad: 'ph-warning-octagon', warn: 'ph-warning', ok: 'ph-check-circle', info: 'ph-info' }[w.tone || 'info'] || 'ph-info';
    return '<div class="dc-callout ' + esc(w.tone || '') + '"><i class="ph ' + icon + '"></i><div>' + (w.title ? '<b>' + esc(w.title) + '</b> ' : '') + esc(w.text || '') +
      (w.pre ? '<pre class="oc-pre" style="margin-top:8px">' + esc(w.pre) + '</pre>' : '') + (w.buttons ? '<div class="oc-actions" style="margin-top:8px">' + w.buttons.map(function (a) { return btn(a, true); }).join('') + '</div>' : '') + '</div></div>';
  };
  R.controls = function (w) {
    var tone = { ok: 'ok', partial: 'warn', gap: 'bad', info: 'info' };
    var label = { ok: 'In place', partial: 'Partial', gap: 'Gap', info: 'Check' };
    return card(w, '<div class="oc-controls">' + (w.items || []).map(function (c) {
      return '<a class="oc-control" href="#' + esc(c.section || '') + '"><span class="oc-n">' + esc(c.n) + '</span><span><b>' + esc(c.title) + '</b><small>' + esc(c.evidence || '') + '</small></span>' + pill(label[c.status] || c.status, tone[c.status] || 'off') + '</a>';
    }).join('') + '</div>');
  };
  R.score = function (w) {
    var p = w.of ? Math.round(100 * w.value / w.of) : 0;
    return card(w, '<div class="oc-score"><div class="oc-score-ring" style="--p:' + p + '"><span>' + p + '%</span></div><div><div style="font:600 18px Sora,sans-serif">' + esc(w.value) + ' of ' + esc(w.of) + '</div><p class="oc-note">' + esc(w.text || '') + '</p>' +
      (w.chips ? '<div class="dc-chips" style="margin-top:8px">' + w.chips.map(function (c) { return pill(c[0], c[1]); }).join('') + '</div>' : '') + '</div></div>');
  };
  R.kv = function (w) { return card(w, '<dl class="dc-kv">' + (w.items || []).map(function (p) { return '<dt>' + esc(p[0]) + '</dt><dd>' + (p[2] ? pill(fmt(p[1], p[3]), p[2]) : esc(fmt(p[1], p[3]))) + '</dd>'; }).join('') + '</dl>'); };
  R.insights = function (w) {
    var icon = { bad: 'ph-trend-down', warn: 'ph-warning', ok: 'ph-trend-up', info: 'ph-lightbulb' };
    return card(w, (w.items || []).length ? w.items.map(function (i) {
      return '<div class="oc-insight"><i class="ph ' + (icon[i.tone] || 'ph-lightbulb') + ' oc-tone-' + esc(i.tone || 'info') + '"></i><div><b>' + esc(i.title) + '</b><p>' + esc(i.text) + '</p></div></div>';
    }).join('') : empty(w.empty || 'Nothing stands out yet.'), (w.buttons || []).map(function (a) { return btn(a, true); }).join(''));
  };
  R.timeline = function (w) {
    return card(w, (w.items || []).length ? (w.items || []).map(function (it) {
      return '<div style="padding:10px 0;border-bottom:1px solid var(--line)"><div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap"><b>' + esc(it.title) + '</b>' + (it.pills || []).map(function (p) { return pill(p[0], p[1]); }).join('') +
        '<span class="dc-faint" style="margin-left:auto;font-size:12px">' + esc(when(it.ts)) + '</span></div>' + (it.text ? '<p class="oc-note" style="margin:4px 0 0">' + esc(it.text) + '</p>' : '') +
        (it.entries && it.entries.length ? '<div class="oc-tl">' + it.entries.map(function (e) { return '<div><small>' + esc(when(e.ts)) + (e.who ? ' · ' + esc(e.who) : '') + '</small><br>' + esc(e.body) + '</div>'; }).join('') + '</div>' : '') +
        (it.actions ? '<div class="oc-actions" style="margin-top:8px">' + it.actions.map(function (a) { return btn(a, true); }).join('') + '</div>' : '') + '</div>';
    }).join('') : empty(w.empty));
  };
  R.filters = function (w) {
    return '<div class="dc-card" style="padding:12px 14px"><form class="oc-filter" data-oc-filter>' + (w.fields || []).map(function (f) {
      var v = S.filters[f.name] !== undefined ? S.filters[f.name] : (f.value || '');
      if (f.type === 'select') return '<label class="dc-faint" style="font-size:12px">' + esc(f.label) + ' <select class="dc-input" name="' + esc(f.name) + '">' + f.options.map(function (o) { o = Array.isArray(o) ? o : [o, o]; return '<option value="' + esc(o[0]) + '"' + (String(o[0]) === String(v) ? ' selected' : '') + '>' + esc(o[1]) + '</option>'; }).join('') + '</select></label>';
      return '<label class="dc-faint" style="font-size:12px">' + esc(f.label) + ' <input class="dc-input" type="' + esc(f.type || 'text') + '" name="' + esc(f.name) + '" value="' + esc(v) + '"></label>';
    }).join('') + '<button class="dc-btn dc-btn-primary dc-btn-sm" type="submit">Apply</button>' + (w.buttons || []).map(function (a) { return btn(a, true); }).join('') + '</form></div>';
  };

  // ── layout (customisable dashboards) ───────────────────────────────────
  function applyLayout(widgets) {
    var L = (S.layout && S.layout[S.section]) || null;
    widgets.forEach(function (w, i) { w._i = i; w._id = w.id || (w.type + '_' + i); });
    if (!L) return widgets;
    var order = L.order || [], hidden = L.hidden || [];
    var out = widgets.slice().sort(function (a, b) {
      var ia = order.indexOf(a._id), ib = order.indexOf(b._id);
      return (ia < 0 ? 999 + a._i : ia) - (ib < 0 ? 999 + b._i : ib);
    });
    out.forEach(function (w) { w._hidden = hidden.indexOf(w._id) >= 0; });
    return out;
  }

  // ── no holes: pack widgets into rows of 12 ─────────────────────────────
  // Consecutive widgets share a row while their spans fit; a row that does
  // not reach 12 is stretched proportionally, so every row is full and the
  // grid never shows an empty hole. Tablet spans (≤6 → 6, else 12) are
  // packed the same way; phones are always 12 (CSS).
  function spanOf(w) { var n = parseInt(w.span, 10); return n >= 1 && n <= 12 ? n : 12; }
  function balance(row) {
    var sum = row.reduce(function (a, b) { return a + b; }, 0);
    if (sum === 12) return row.slice();
    var out = row.map(function (n) { return Math.max(1, Math.round(n * 12 / sum)); }), diff = 12 - out.reduce(function (a, b) { return a + b; }, 0);
    while (diff !== 0) {
      var pick = 0;
      out.forEach(function (n, i) { if (diff > 0 ? n < out[pick] || out[pick] >= 12 : n > out[pick]) pick = i; });
      if (diff > 0) { out[pick]++; diff--; } else { if (out[pick] <= 1) break; out[pick]--; diff++; }
    }
    return out;
  }
  function pack(spans) {
    var out = [], row = [], sum = 0;
    function flush() { if (!row.length) return; var b = balance(row.map(function (i) { return spans[i]; })); row.forEach(function (ix, k) { out[ix] = b[k]; }); row = []; sum = 0; }
    spans.forEach(function (n, i) { if (sum + n > 12) flush(); row.push(i); sum += n; });
    flush();
    return out;
  }
  // "Period: 1 Oct – 31 Oct 2026 · Updated 3 min ago · Next run …"
  function toDate(v) {
    if (v === null || v === undefined || v === '') return null;
    if (typeof v === 'number' || /^\d+$/.test(String(v))) return new Date(+v * 1000);
    var m = String(v).match(/^(\d{4})-(\d{2})-(\d{2})(?:[ T](\d{2}):(\d{2}))?/);
    return m ? new Date(+m[1], +m[2] - 1, +m[3], +(m[4] || 0), +(m[5] || 0)) : null;
  }
  function range(a, b) {
    var x = toDate(a), y = toDate(b);
    if (!x && !y) return '';
    if (!y) return x.getDate() + ' ' + MON[x.getMonth()] + ' ' + x.getFullYear();
    if (!x) return 'until ' + y.getDate() + ' ' + MON[y.getMonth()] + ' ' + y.getFullYear();
    return x.getDate() + ' ' + MON[x.getMonth()] + (x.getFullYear() !== y.getFullYear() ? ' ' + x.getFullYear() : '') + ' – ' + y.getDate() + ' ' + MON[y.getMonth()] + ' ' + y.getFullYear();
  }
  function periodRow(d) {
    var p = d.period && typeof d.period === 'object' ? d.period : null, out = [];
    if (p) {
      var r = range(p.from, p.to);
      out.push('<span class="oc-chipi is-main"><i class="ph ph-calendar-blank"></i>' + (p.label ? 'Period: <b>' + esc(p.label) + '</b>' + (r ? ' · ' + esc(r) : '') : 'Period: <b>' + esc(r) + '</b>') + '</span>');
    }
    if (d.updated_at) out.push('<span class="oc-chipi" title="' + esc(when(d.updated_at)) + '"><i class="ph ph-clock-clockwise"></i>Updated ' + esc(ago(d.updated_at)) + '</span>');
    if (p && p.next_run) { var n = toDate(p.next_run); out.push('<span class="oc-chipi"><i class="ph ph-alarm"></i>Next run ' + esc(n ? when(n.getTime() / 1000) : p.next_run) + '</span>'); }
    return out.length ? '<div class="oc-period">' + out.join('') + '</div>' : '';
  }
  // One floating tooltip for every [data-tip] (charts, donuts, heatmaps).
  var tipEl = null;
  function tipShow(el, x, y) {
    if (!tipEl) { tipEl = document.createElement('div'); tipEl.className = 'oc-tip'; tipEl.setAttribute('role', 'tooltip'); document.body.appendChild(tipEl); }
    tipEl.textContent = el.getAttribute('data-tip'); tipEl.hidden = false;
    var r = tipEl.getBoundingClientRect(), vw = document.documentElement.clientWidth;
    tipEl.style.left = Math.max(8, Math.min(vw - r.width - 8, x + 14)) + 'px';
    tipEl.style.top = Math.max(8, y - r.height - 12) + 'px';
  }
  document.addEventListener('mousemove', function (ev) {
    var el = ev.target.closest && ev.target.closest('[data-tip]');
    if (el && el.closest('#dcMain, #ocModal')) tipShow(el, ev.clientX, ev.clientY); else if (tipEl) tipEl.hidden = true;
  });
  document.addEventListener('touchstart', function (ev) {
    var el = ev.target.closest && ev.target.closest('[data-tip]'), t = ev.touches[0];
    if (el && t) tipShow(el, t.clientX, t.clientY); else if (tipEl) tipEl.hidden = true;
  }, { passive: true });
  window.addEventListener('scroll', function () { if (tipEl) tipEl.hidden = true; }, { passive: true });

  // The pixel width a chart's card will have (same breakpoints as the CSS).
  function chartPx(w) {
    var vw = window.innerWidth || 1280, mw = (main.clientWidth || 1000) - (vw <= 820 ? 32 : 52);
    var span = vw <= 680 ? 12 : (vw <= 1100 ? w._spt : w._sp) || 12;
    return (mw + 18) * span / 12 - 18 - 40;
  }
  // Redraw only the charts when the window size changes (forms keep their input).
  var resizeT = null, lastW = window.innerWidth;
  window.addEventListener('resize', function () {
    clearTimeout(resizeT);
    resizeT = setTimeout(function () {
      if (S.customising || !S.view || Math.abs(window.innerWidth - lastW) < 40) return;
      lastW = window.innerWidth;
      Array.prototype.forEach.call(main.querySelectorAll('[data-oc-chart]'), function (el) {
        var w = S.view[+el.getAttribute('data-oc-chart')];
        if (w && w.type === 'chart') { w._px = chartPx(w); el.innerHTML = R.chart(w, w._i); }
      });
    }, 180);
  });

  function paint() {
    var d = S.data;
    if (!d) return;
    ACTIONS = []; MATRIX = [];
    var widgets = applyLayout(d.widgets || []);
    var html = '<div class="dc-head"><div><h1>' + esc(d.title || '') + '</h1><p>' + esc(d.sub || '') + '</p></div><div class="dc-head-right">' +
      (d.buttons || []).map(function (a) { return btn(a); }).join('') +
      '<button class="dc-btn dc-btn-sm" data-oc="print" title="Print or save this page as PDF"><i class="ph ph-file-pdf"></i> PDF</button>' +
      '<button class="dc-btn dc-btn-sm" data-oc="reload"><i class="ph ph-arrow-clockwise"></i> Refresh</button></div></div>';
    html += periodRow(d);
    if (S.customising) html += '<div class="oc-custom-bar"><i class="ph ph-sliders"></i> Customising: hide panels or move them; the layout is saved for your account. <button class="dc-btn dc-btn-sm dc-btn-primary" data-oc="layout-save">Save layout</button><button class="dc-btn dc-btn-sm" data-oc="layout-reset">Reset</button><button class="dc-btn dc-btn-sm" data-oc="layout-cancel">Done</button></div>';
    html += '<div class="oc-grid' + (S.customising ? ' oc-customising' : '') + '">';
    var shown = widgets.filter(function (w) {
      if (w._hidden && !S.customising) return false;
      // Page-specific widgets (window.OCWidgets[type](w, helpers)) — e.g. dataJs/my_rewards.js.
      return !!(R[w.type] || (window.OCWidgets && window.OCWidgets[w.type]));
    });
    var sp = shown.map(spanOf), desk = pack(sp), tab = pack(sp.map(function (n) { return n <= 6 ? 6 : 12; }));
    shown.forEach(function (w, j) {
      var pos = widgets.indexOf(w), r = R[w.type];
      w._sp = desk[j]; w._spt = tab[j]; w._px = chartPx(w);
      if (!r) { r = function (w) { return window.OCWidgets[w.type](w, Object.assign(ocHelpers(), { btn: btn, pill: pill, card: card })); }; }
      html += '<div class="oc-w ' + (w.span ? 's' + esc(w.span) : '') + (w._hidden ? ' is-hidden' : '') + '" style="--sp:' + desk[j] + ';--spt:' + tab[j] + '" data-wid="' + esc(w._id) + '"' + (w.type === 'chart' ? ' data-oc-chart="' + pos + '"' : '') + '>' +
        (S.customising ? '<div class="oc-w-tools"><button class="dc-btn dc-btn-sm" data-oc="w-up" data-pos="' + pos + '" title="Move up">↑</button><button class="dc-btn dc-btn-sm" data-oc="w-down" data-pos="' + pos + '" title="Move down">↓</button><button class="dc-btn dc-btn-sm" data-oc="w-hide" data-id="' + esc(w._id) + '">' + (w._hidden ? 'Show' : 'Hide') + '</button></div>' : '') +
        r(w, w._i) + '</div>';
    });
    html += '</div>';
    main.innerHTML = html;
    initFields(main);
    S.view = widgets;
    var bp = route(S.section).prefix;
    Object.keys(d.badges || {}).forEach(function (k) {
      var el = document.querySelector('[data-badge="' + (bp ? bp + '.' : '') + k + '"]') || document.querySelector('[data-badge="' + k + '"]'); if (el) el.textContent = d.badges[k] ? d.badges[k] : '';
    });
    tabBar();
  }

  // Tabs (OC.tabs): a nav item that opens several sections shows them as a strip above the page.
  var TAB_LEAD = {};
  Object.keys(OC.tabs || {}).forEach(function (lead) { (OC.tabs[lead] || []).forEach(function (t) { if (!t[3]) TAB_LEAD[t[0]] = lead; }); });
  function tabBar() {
    var lead = TAB_LEAD[S.section], old = main.querySelector('.oc-tabs');
    if (old) old.remove();
    if (!lead || (OC.tabs[lead] || []).length < 2) return;
    var h = '<nav class="oc-tabs" aria-label="' + esc(sectionLabel(lead)) + '">' + OC.tabs[lead].map(function (t) {
      if (t[3]) return '<a class="oc-tab oc-tab-out" href="' + esc(t[3]) + '" title="Opens ' + esc(t[1]) + '"><i class="ph ' + esc(t[2] || 'ph-arrow-square-out') + '"></i>' + esc(t[1]) + '<i class="ph ph-arrow-up-right oc-tab-arrow" aria-hidden="true"></i></a>';
      var b = document.querySelector('#dcNav [data-badge="' + t[0] + '"]'), n = b ? b.textContent : '';
      return '<a class="oc-tab' + (t[0] === S.section ? ' is-on' : '') + '" href="#' + esc(t[0]) + '"' + (t[0] === S.section ? ' aria-current="page"' : '') + '><i class="ph ' + esc(t[2] || 'ph-circle') + '"></i>' + esc(t[1]) + (n ? '<em>' + esc(n) + '</em>' : '') + '</a>';
    }).join('') + '</nav>';
    main.insertAdjacentHTML('afterbegin', h);
    var on = main.querySelector('.oc-tab.is-on'); if (on && on.scrollIntoView) { try { on.scrollIntoView({ block: 'nearest', inline: 'center' }); } catch (e) {} }
  }

  function qs(obj) { return Object.keys(obj).filter(function (k) { return obj[k] !== '' && obj[k] !== undefined; }).map(function (k) { return encodeURIComponent(k) + '=' + encodeURIComponent(obj[k]); }).join('&'); }
  function load(quiet) {
    if (!quiet) { main.innerHTML = '<div class="dc-loading"><span class="dc-spinner"></span> Loading…</div>'; tabBar(); }
    var q = qs(Object.assign({ section: route(S.section).key }, S.filters));
    return fetch(OC.endpoint + '?' + q, { credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } })
      .then(function (r) { return r.json().catch(function () { return { ok: false, message: 'The server answered HTTP ' + r.status + '.' }; }); })
      .then(function (j) {
        if (!j.ok) { main.innerHTML = '<div class="dc-head"><div><h1>' + esc(sectionLabel(S.section)) + '</h1></div></div>' + '<div class="dc-callout bad"><i class="ph ph-warning-octagon"></i><div>' + esc(j.message || 'This section could not be loaded.') + '</div></div>'; tabBar(); return; }
        if (j.layout !== undefined && S.layout === null) S.layout = j.layout || {};
        if (j.currency) OC.currency = j.currency;
        S.data = j; OC.last = j; paint();
      });
  }
  function sectionLabel(k) { var a = document.querySelector('#dcNav a[data-section="' + k + '"]'); return a ? a.getAttribute('data-label') : k; }

  function post(action, params) {
    var fd = new FormData();
    fd.append('action', action); fd.append('_csrf_token', OC.csrf); fd.append('section', route(S.section).key);
    Object.keys(params || {}).forEach(function (k) { fd.append(k, params[k] === null || params[k] === undefined ? '' : params[k]); });
    return fetch(OC.endpoint, { method: 'POST', body: fd, credentials: 'same-origin', headers: { 'X-CSRF-Token': OC.csrf, 'X-Requested-With': 'XMLHttpRequest' } })
      .then(function (r) { return r.json().catch(function () { return { ok: false, message: 'The server answered HTTP ' + r.status + '.' }; }); });
  }
  var toastT = null;
  function toast(msg, ok) {
    var t = document.getElementById('dcToast');
    t.textContent = msg || (ok ? 'Done.' : 'Failed.'); t.className = 'dc-toast ' + (ok ? 'ok' : 'bad'); t.hidden = false;
    clearTimeout(toastT); toastT = setTimeout(function () { t.hidden = true; }, 6000);
  }
  function ocHelpers() { return { post: post, after: after, toast: toast, modal: modal, close: closeModal, esc: esc, fmt: fmt, reload: function () { load(true); } }; }
  function modal(html) { var m = document.getElementById('ocModal'), b = document.getElementById('ocModalBody'); b.innerHTML = html; initFields(b); m.hidden = false; }
  function closeModal() { document.getElementById('ocModal').hidden = true; }
  function after(r) {
    toast(r.message, r.ok);
    if (r.show) modal('<h3>' + esc(r.show.title || '') + '</h3>' + (r.show.text ? '<p class="oc-note">' + esc(r.show.text) + '</p>' : '') + (r.show.qr ? '<div id="ocQr" style="background:#fff;padding:12px;border-radius:10px;width:max-content;margin:0 auto 12px"></div>' : '') + (r.show.pre ? '<pre class="oc-pre">' + esc(r.show.pre) + '</pre>' : '') + '<div class="oc-modal-foot">' + (r.show.pre ? '<button class="dc-btn" data-oc="copy-pre">Copy</button>' : '') + '<button class="dc-btn dc-btn-primary" data-oc="close">Close</button></div>');
    if (r.show && r.show.qr && window.QRCode) { try { new QRCode(document.getElementById('ocQr'), { text: r.show.qr, width: 200, height: 200, correctLevel: QRCode.CorrectLevel.M }); } catch (e) {} }
    if (r.download) download(r.download.name, r.download.mime || 'application/octet-stream', r.download.data, r.download.base64);
    if (r.redirect) { location.href = r.redirect; return; }
    if (r.ok && r.reload !== false) load(true);
  }
  function run(a, extra) {
    var params = Object.assign({}, a.params || {}, extra || {});
    if (a.prompt && !extra) {
      modal('<h3>' + esc(a.title || a.label) + '</h3>' + (a.text ? '<p class="oc-note">' + esc(a.text) + '</p>' : '') + '<form class="oc-form" id="ocPromptForm"><div class="dc-fields">' + a.prompt.map(field).join('') + '</div><div class="oc-modal-foot"><button type="button" class="dc-btn" data-oc="close">Cancel</button><button class="dc-btn ' + (a.danger ? 'oc-danger' : 'dc-btn-primary') + '" type="submit">' + esc(a.submit || a.label) + '</button></div></form>');
      document.getElementById('ocPromptForm').addEventListener('submit', function (ev) { ev.preventDefault(); var vals = formVals(this); closeModal(); run(a, vals); });
      return;
    }
    if (a.confirm && !confirm(a.confirm)) return;
    if (a.client === 'oc-filter') { S.filters = Object.assign({}, S.filters, a.filter || {}); load(false); return; }
    if (a.client === 'passkey-add') { addPasskey(params); return; }
    if (a.client && window.OCClients && window.OCClients[a.client]) { window.OCClients[a.client](a, params, ocHelpers()); return; }
    post(a.action, params).then(after);
  }
  function formVals(form) {
    var o = {};
    Array.prototype.forEach.call(form.elements, function (el) {
      if (!el.name) return;
      if (el.type === 'checkbox') o[el.name] = el.checked ? '1' : '0'; else o[el.name] = el.value;
    });
    return o;
  }
  function addPasskey() {
    if (!window.CdpPasskeys || !CdpPasskeys.supported()) { toast('This browser cannot create passkeys.', false); return; }
    CdpPasskeys.register(OC.endpoint, OC.csrf, prompt('Name this passkey (e.g. "Work laptop"):', '') || '').then(after);
  }

  // ── export ─────────────────────────────────────────────────────────────
  function download(name, mime, data, b64) {
    var blob;
    if (b64) { var bin = atob(data), arr = new Uint8Array(bin.length); for (var i = 0; i < bin.length; i++) arr[i] = bin.charCodeAt(i); blob = new Blob([arr], { type: mime }); }
    else blob = new Blob([data], { type: mime });
    var a = document.createElement('a'); a.href = URL.createObjectURL(blob); a.download = name; document.body.appendChild(a); a.click();
    setTimeout(function () { URL.revokeObjectURL(a.href); a.remove(); }, 500);
  }
  function exportTable(w, kind) {
    var cols = w.cols || [], rows = w.rows || [];
    var name = (S.section + '_' + (w.title || 'table')).toLowerCase().replace(/[^a-z0-9]+/g, '_') + '_' + new Date().toISOString().slice(0, 10);
    if (kind === 'csv') {
      var q = function (v) { v = String(v === null || v === undefined ? '' : v); return /[",\n;]/.test(v) ? '"' + v.replace(/"/g, '""') + '"' : v; };
      var csv = cols.map(function (c) { return q(c.label); }).join(',') + '\r\n' + rows.map(function (r) { return cols.map(function (c) { return q(plain(r[c.key], (r[c.key] && r[c.key].fmt) || c.fmt)); }).join(','); }).join('\r\n');
      download(name + '.csv', 'text/csv;charset=utf-8', '﻿' + csv);
      return;
    }
    var tbl = '<table border="1"><thead><tr>' + cols.map(function (c) { return '<th>' + esc(c.label) + '</th>'; }).join('') + '</tr></thead><tbody>' +
      rows.map(function (r) { return '<tr>' + cols.map(function (c) { return '<td>' + esc(plain(r[c.key], (r[c.key] && r[c.key].fmt) || c.fmt)) + '</td>'; }).join('') + '</tr>'; }).join('') + '</tbody></table>';
    if (kind === 'xls') {
      download(name + '.xls', 'application/vnd.ms-excel', '<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel"><head><meta charset="utf-8"><!--[if gte mso 9]><xml><x:ExcelWorkbook><x:ExcelWorksheets><x:ExcelWorksheet><x:Name>' + esc((w.title || 'Sheet').slice(0, 30)) + '</x:Name><x:WorksheetOptions><x:DisplayGridlines/></x:WorksheetOptions></x:ExcelWorksheet></x:ExcelWorksheets></x:ExcelWorkbook></xml><![endif]--></head><body>' + tbl + '</body></html>');
      return;
    }
    var win = window.open('', '_blank');
    if (!win) { toast('Allow pop-ups to export a PDF.', false); return; }
    win.document.write('<!doctype html><html><head><meta charset="utf-8"><title>' + esc(w.title || OC.title) + '</title><style>body{font:12px Arial,sans-serif;margin:24px;color:#111}h1{font-size:18px;margin:0 0 2px}p{color:#666;margin:0 0 14px}table{border-collapse:collapse;width:100%}th,td{border:1px solid #ccc;padding:5px 7px;text-align:left}th{background:#f2f2f6}</style></head><body><h1>' +
      esc(OC.site + ' — ' + (w.title || '')) + '</h1><p>' + esc(OC.title + ' · ' + sectionLabel(S.section) + ' · generated ' + new Date().toLocaleString()) + '</p>' + tbl + '<script>window.onload=function(){window.print();}<\/script></body></html>');
    win.document.close();
  }

  // ── events ─────────────────────────────────────────────────────────────
  document.addEventListener('click', function (ev) {
    var a = ev.target.closest('[data-oc-act]');
    if (a) { run(ACTIONS[+a.getAttribute('data-oc-act')]); return; }
    var x = ev.target.closest('[data-oc-export]');
    if (x) { exportTable((S.data.widgets || [])[+x.getAttribute('data-w')], x.getAttribute('data-oc-export')); return; }
    var c = ev.target.closest('[data-oc]');
    if (!c) { if (ev.target.id === 'ocModal') closeModal(); return; }
    var k = c.getAttribute('data-oc');
    if (k === 'reload') load(false);
    else if (k === 'print') window.print();
    else if (k === 'close') closeModal();
    else if (k === 'copy-pre') { var pre = document.querySelector('#ocModalBody pre'); if (pre && navigator.clipboard) navigator.clipboard.writeText(pre.textContent).then(function () { toast('Copied.', true); }); }
    else if (k === 'w-hide' || k === 'w-up' || k === 'w-down') {
      S.layout = S.layout || {};
      var L = S.layout[S.section] || { order: S.view.map(function (w) { return w._id; }), hidden: [] };
      if (!L.order || !L.order.length) L.order = S.view.map(function (w) { return w._id; });
      if (k === 'w-hide') { var id = c.getAttribute('data-id'), h = L.hidden || []; L.hidden = h.indexOf(id) >= 0 ? h.filter(function (z) { return z !== id; }) : h.concat([id]); }
      else { var order = S.view.map(function (w) { return w._id; }), p = +c.getAttribute('data-pos'), q = k === 'w-up' ? p - 1 : p + 1; if (q >= 0 && q < order.length) { var t = order[p]; order[p] = order[q]; order[q] = t; } L.order = order; }
      S.layout[S.section] = L; paint();
    }
    else if (k === 'layout-save') post('layout_save', { layout: JSON.stringify(S.layout || {}) }).then(function (r) { toast(r.message, r.ok); S.customising = false; paint(); });
    else if (k === 'layout-reset') { if (S.layout) delete S.layout[S.section]; paint(); }
    else if (k === 'layout-cancel') { S.customising = false; paint(); }
  });
  document.addEventListener('submit', function (ev) {
    var f = ev.target;
    if (f.hasAttribute('data-oc-form')) { ev.preventDefault(); var a = ACTIONS[+f.getAttribute('data-oc-form')]; if (a.confirm && !confirm(a.confirm)) return; var fv = Object.assign({}, a.params || {}, formVals(f)); if (a.client && window.OCClients && window.OCClients[a.client]) { window.OCClients[a.client](a, fv, ocHelpers()); return; } post(a.action, fv).then(after); }
    if (f.hasAttribute('data-oc-filter')) { ev.preventDefault(); S.filters = formVals(f); load(false); }
  });
  document.addEventListener('keydown', function (ev) { if (ev.key === 'Escape') closeModal(); });

  var cust = document.getElementById('ocCustomise');
  if (cust) cust.addEventListener('click', function () { S.customising = !S.customising; paint(); });
  var themeBtn = document.getElementById('dcTheme');
  function themeIcon() { if (!themeBtn) return; var t = document.documentElement.getAttribute('data-dc-theme'); themeBtn.querySelector('i').className = 'ph ' + (t === 'light' ? 'ph-moon' : 'ph-sun'); }
  if (themeBtn) themeBtn.addEventListener('click', function () {
    var t = document.documentElement.getAttribute('data-dc-theme') === 'light' ? 'dark' : 'light';
    document.documentElement.setAttribute('data-dc-theme', t); try { localStorage.setItem('dc-theme', t); } catch (e) {} themeIcon(); paint();
  });
  themeIcon();
  var linksBtn = document.getElementById('ocLinksBtn'), linksPop = document.getElementById('ocLinksPop');
  if (linksBtn && linksPop) {
    linksBtn.addEventListener('click', function (ev) { ev.stopPropagation(); linksPop.hidden = !linksPop.hidden; linksBtn.setAttribute('aria-expanded', !linksPop.hidden); });
    document.addEventListener('click', function (ev) { if (!linksPop.hidden && !linksPop.contains(ev.target)) { linksPop.hidden = true; linksBtn.setAttribute('aria-expanded', 'false'); } });
  }
  var menuBtn = document.getElementById('dcMenuBtn');
  if (menuBtn) menuBtn.addEventListener('click', function () { app.classList.toggle('is-menu'); });

  var search = document.getElementById('dcSearch'), results = document.getElementById('dcSearchResults');
  if (search && results) {
    search.addEventListener('input', function () {
      var q = search.value.trim().toLowerCase();
      if (!q) { results.hidden = true; return; }
      var hits = Array.prototype.filter.call(document.querySelectorAll('#dcNav a'), function (a) { return a.getAttribute('data-label').toLowerCase().indexOf(q) >= 0; });
      results.innerHTML = hits.length ? hits.map(function (a) { return '<a href="' + esc(a.getAttribute('data-section') ? '#' + a.getAttribute('data-section') : a.getAttribute('href')) + '">' + esc(a.getAttribute('data-label')) + '</a>'; }).join('') : '<div class="dc-empty">No match.</div>';
      results.hidden = false;
    });
    search.addEventListener('keydown', function (ev) { if (ev.key === 'Enter') { var a = results.querySelector('a'); if (a) { var hr = a.getAttribute('href'); if (hr.charAt(0) === '#') { location.hash = hr.slice(1); } else { location.href = hr; } results.hidden = true; search.value = ''; } } });
    results.addEventListener('click', function () { results.hidden = true; search.value = ''; });
    document.addEventListener('keydown', function (ev) { if (ev.key === '/' && !/input|textarea|select/i.test(ev.target.tagName || '')) { ev.preventDefault(); search.focus(); } });
  }

  // "n.overview" → { prefix: 'n', key: 'overview', ep: OC.routes.n }
  var baseEndpoint = OC.endpoint, baseCanAct = OC.canAct;
  function route(sec) {
    sec = String(sec || '');
    var i = OC.routes ? sec.indexOf('.') : -1, p = i > 0 ? sec.slice(0, i) : '';
    if (!p || !OC.routes[p]) { return { prefix: '', key: sec, ep: baseEndpoint }; }
    return { prefix: p, key: sec.slice(i + 1), ep: OC.routes[p] };
  }
  function go(section) {
    var has = function (k) { return !!document.querySelector('#dcNav a[data-section="' + k + '"]'); };
    if (!has(section) && OC.routes) {
      var cur = route(S.section).prefix;
      if (cur && has(cur + '.' + section)) { section = cur + '.' + section; }
    }
    if (!has(section)) section = OC.first;
    if (OC.routes && location.hash.slice(1) !== section && history.replaceState) { history.replaceState(null, '', '#' + section); }
    var r = route(section);
    OC.endpoint = r.ep;
    OC.canAct = r.prefix && OC.routeCanAct && (r.prefix in OC.routeCanAct) ? !!OC.routeCanAct[r.prefix] : baseCanAct;
    S.section = section; S.filters = {}; S.customising = false;
    var lead = TAB_LEAD[section] || section;
    document.querySelectorAll('#dcNav a').forEach(function (a) { a.classList.toggle('is-active', a.getAttribute('data-section') === lead); });
    if (app) app.classList.remove('is-menu');
    load(false); window.scrollTo(0, 0);
  }
  window.addEventListener('hashchange', function () { go(location.hash.slice(1)); });
  go(location.hash.slice(1) || OC.first);
})();
