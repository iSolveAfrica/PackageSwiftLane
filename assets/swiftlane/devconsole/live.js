/* =====================================================================
   Swift Lane Shield: live data layer.
   Loaded after shield.js. Puts this installation's data (window.SL, from
   views/sl/data/dev_console.php) into the design's views, then keeps it
   current from ajax/sl/dev_console_ajax.php:
     every  4 s  op=tail   new log rows (Logs Explorer, overview stream)
     every 10 s  op=live&light=1   KPIs, health, alerts, payments, messages
     every 60 s  op=live   everything (charts, deploys, identity, keys ...)
   Views with no Swift Lane source (ISO 27001, SOC 2, wallets, POS,
   remediation findings, the incident case narrative) keep the design's
   reference content and carry a "Reference data" pill.
   ===================================================================== */
(() => {
'use strict';
let D = window.SL;
if (!D) return;
const AJAX = window.SL_AJAX || 'ajax/sl/dev_console_ajax.php';

/* ---------- helpers ---------- */
const num = v => (v === null || v === undefined || v === '' || isNaN(v)) ? null : +v;
const ffill = (a, d = 0) => { let last = null; const o = (a || []).map(v => { v = num(v); if (v === null) return last; last = v; return v; }); const first = o.find(v => v !== null); return o.map(v => v === null ? (first ?? d) : v); };
const safe = a => { const o = ffill(a); return o.length > 1 ? o : (o.length ? [o[0], o[0]] : [0, 0]); };
const real = html => html.replace(/class="card kpi"/g, 'class="card kpi" data-real="1"');
const fx = (v, dec = 0) => v === null || v === undefined ? '—' : (+v).toLocaleString('en-GB', { minimumFractionDigits: dec, maximumFractionDigits: dec });
const ghs = v => 'GHS ' + (v >= 1e6 ? (v / 1e6).toFixed(2) + 'M' : v >= 1e4 ? (v / 1e3).toFixed(1) + 'k' : fx(v, 2));
const short = v => v >= 1e6 ? (v / 1e6).toFixed(2) + 'M' : v >= 1e4 ? (v / 1e3).toFixed(1) + 'K' : fx(v, v < 10 ? 2 : 0);
const toDate = (iso, ts) => { const d = new Date(iso || (ts || '').replace(' ', 'T')); return isNaN(d) ? new Date() : d; };
const minsAgo = d => Math.max(0, Math.round((Date.now() - d.getTime()) / 60000));
const stName = s => s === 'ok' ? 'Operational' : s === 'warn' ? 'Degraded' : s === 'bad' ? 'Down' : 'Not set up';
const chipSt = s => s === 'off' ? 'grey' : s;
const delta = (cur, prev, goodDown, unit, dec = 2) => {
  if (cur === null || prev === null || cur === undefined || prev === undefined) return { dl: '—', dn: 'no earlier data yet', di: 'ph-minus', dc: 'var(--rf-faint)' };
  const d = cur - prev, good = goodDown ? d <= 0 : d >= 0;
  return { dl: (d >= 0 ? '+' : '') + d.toFixed(dec) + unit, dn: 'vs previous 24h', di: d >= 0 ? 'ph-trend-up' : 'ph-trend-down', dc: good ? 'var(--rf-ok)' : 'var(--rf-bad)' };
};
const empty = (cols, msg) => `<tr><td colspan="${cols}" class="muted" style="text-align:center;padding:26px">${msg}</td></tr>`;
const refPill = '<span class="synthetic sl-ref"><i class="ph ph-flask"></i>Reference data</span>';
const livePill = '<span class="synthetic sl-live"><i class="ph ph-broadcast"></i>Live data</span>';
const markView = (v, live) => { const head = $('#v-' + v + ' .vhead'); if (!head || head.querySelector('.sl-live,.sl-ref')) return; const tgt = head.children[1] && head.children[1].tagName === 'DIV' ? head.children[1] : head; tgt.insertAdjacentHTML(tgt === head ? 'beforeend' : 'afterbegin', live ? livePill : refPill); };
const wrapBuild = (k, fn) => { const orig = BUILD[k] || (() => {}); BUILD[k] = () => { orig(); try { fn(); } catch (e) { console.error('live ' + k, e); } }; };

/* ---------- people: the signed-in developer and real staff ---------- */
function people() {
  // the console's people are this system's administrators (Henry and Samson); the design's fictional
  // registry keys all point at them, so no one outside this Swift Lane system is ever shown
  const A = D.admins || [];
  A.forEach(a => { P['a:' + a.id] = { n: a.n, r: a.r, c: a.c, i: a.ini }; });
  const H = A.find(a => a.key === 'henry') || A[0], S = A.find(a => a.key === 'samson') || A[1] || H;
  if (H) ['hc', 'ta', 'ae', 'yb'].forEach(k => { P[k] = { n: H.n, r: H.r, c: H.c, i: H.ini }; });
  if (S) ['sp', 'ot', 'ka', 'ad'].forEach(k => { P[k] = { n: S.n, r: S.r, c: S.c, i: S.ini }; });
  P.ext = { n: 'External auditor', r: 'Read-only reviewer', c: '#5a6bd0', i: 'EA' };
  if (D.me) { P.me = { n: D.me.name, r: D.me.role, c: D.me.c }; ME = 'me'; }
  ((D.identity && D.identity.team) || []).forEach(t => { P['u:' + t.u] = { n: t.n, r: t.r, c: t.c }; });
  (D.keys || []).forEach(k => { const id = 'k:' + k.owner; if (!P[id]) P[id] = { n: k.owner || 'Unknown', r: 'Token owner', c: k.c }; });
}

/* ---------- data into the design's structures ---------- */
function toEvent(m) {
  const t = toDate(m.iso, m.ts);
  return { id: m.id, t, mins: minsAgo(t), a: { k: m.k, ic: m.ic, f: m.via || m.src }, actor: m.actor, role: m.role, merchant: m.merchant || 'Customer', mid: String(m.mid || ''), amt: m.amt,
    approval: m.approval, src: m.src, risk: m.risk, via: m.via, ref: m.ref, status: m.status, narration: m.narration || '—', ip: '—', device: '—', orig: null, msisdn: '', acct: '' };
}
let LOGKEYS = new Set(), lastTs = null;
function toLog(r) {
  return { id: ++LOGSEQ, key: r.id, t: toDate(r.iso, r.ts), lv: r.lv, s: r.src, m: (r.s.split('/')[1] ? '[' + r.s.split('/')[1] + '] ' : '') + r.m, rid: r.id, tr: '—', host: D.host, json: r.json, raw: r.raw, ts: r.ts };
}
function applyLogs(rows, prepend) {
  const add = rows.filter(r => !LOGKEYS.has(r.id));
  add.forEach(r => LOGKEYS.add(r.id));
  const L = add.map(toLog);
  if (prepend) LOGS = L.concat(LOGS); else LOGS = L;
  if (LOGS.length > 500) LOGS.length = 500;
  rows.forEach(r => { if (!lastTs || r.ts > lastTs) lastTs = r.ts; });
  return L.length;
}
function applyData(full) {
  people();
  const ev = (D.money || []).map(toEvent);
  EVENTS = ev;
  ALERTS.splice(0, ALERTS.length, ...(D.alerts || []).map(a => ({ sev: a.sev, t: a.t, s: a.s + (a.st === 'acknowledged' ? ' · acknowledged' : ''), m: a.m, ic: a.ic, id: a.id, last: a.last })));
  if (full) {
    if (D.integ) INTEG.splice(0, INTEG.length, ...D.integ.map(s => ({ ...s, up: s.up === null ? (s.st === 'off' ? 0 : 100) : s.up })));
    if (D.sources) LSRC.splice(0, LSRC.length, ...Object.keys(D.sources));
    SVCS.splice(0, SVCS.length, ...(D.comps || []).map(c => [c.n, c.tech || c.layer, c.st, c.ms, c.up, c.thr, c.sub, c.ic, c.k, c.err, c.errAgo]));
    if (D.sessions) SESS = D.sessions;
    TRACES.splice(0, TRACES.length, ...(D.traces || []).map(t => [t.id, t.route, t.svc, t.ms, 1, t.st, t.ago, t.code, t.mem]));
    KEYS = (D.keys || []).map(k => [k.n, k.type, 'k:' + k.owner, k.scopes, k.created, k.used, k.exp, k.st === 'bad' && k.exp === 'revoked' ? 'grey' : k.st, k.mask]);
    if (D.autos && D.autos.list) AUTOS = D.autos.list.map(a => [a.n, a.trig, a.act, a.appr, a.runs, a.ok, a.on ? 1 : 0, a.total, a.last]);
  }
  if (D.logs && !LOGS.length) applyLogs(D.logs, false);
  if (full && typeof window.slOverlays === 'function') window.slOverlays();
}

/* ---------- top bar, sidebar, status ---------- */
function chrome() {
  const s = D.sys || {};
  const pill = $('#sysPill');
  if (pill) {
    const bad = s.down > 0, warn = s.degraded > 0;
    pill.className = 'pill-status' + (bad ? ' sl-bad' : warn ? ' sl-warn' : '');
    pill.lastElementChild.textContent = bad || warn ? [warn ? s.degraded + ' degraded' : '', bad ? s.down + ' down' : ''].filter(Boolean).join(' · ') : 'All systems operational';
  }
  const cards = $$('.side-foot .envcard');
  if (cards[1]) { cards[1].querySelector('small').textContent = 'Server'; cards[1].querySelector('b').textContent = (D.host || 'server') + ' · ' + (D.tz || ''); }
  if (cards[2]) { const b = cards[2].querySelector('b'); b.className = s.down ? 'bad-t' : s.degraded ? 'warn-t' : 'ok-t'; b.textContent = s.down || s.degraded ? [s.degraded ? s.degraded + ' degraded' : '', s.down ? s.down + ' down' : ''].filter(Boolean).join(' · ') : s.healthy + ' healthy · ' + s.off + ' not set up'; }
  const tag = (go, txt, cls) => { const b = $(`.side .nav-item[data-go="${go}"]`); if (!b) return; let t = b.querySelector('.tag'); if (!t) { t = document.createElement('span'); t.className = 'tag'; b.appendChild(t); } t.textContent = txt; t.className = 'tag' + (cls ? ' ' + cls : ''); t.style.display = txt === '' ? 'none' : ''; };
  const gw = $('.side .nav-item[data-go="gateways"] .tag'); if (gw) gw.textContent = 'In-house · External';
  tag('services', s.down ? s.down + ' down' : s.degraded ? s.degraded + ' degraded' : 'OK', s.down || s.degraded ? '' : 'n');
  const inc = (D.alerts || []).length; tag('incidents', inc ? String(inc) : '0', inc ? '' : 'n');
  if (D.issues) tag('remediation', D.issues.open + ' open', 'n');
  // compliance badges follow the register once anything is assessed
  const ci = D.compliance || {}, isoN = Object.keys((ci.iso || {}).controls || {}).length, socN = Object.keys((ci.soc2 || {}).controls || {}).length;
  const iss = ((ci.iso || {}).issues || []).concat((ci.soc2 || {}).issues || []).filter(x => x.st !== 'closed').length;
  if (isoN) tag('iso', isoN + '/93 assessed', 'n');
  if (socN) tag('soc2', socN + ' assessed', 'n');
  if (iss) tag('remediation', iss + ' open', 'n');
  const bell = $('#bellN'); if (bell) { bell.textContent = inc; bell.style.display = inc ? '' : 'none'; }
}

/* ---------- OVERVIEW ---------- */
function ovKpis() {
  const H = D.health || {}, S = D.sec || {};
  const up = H.uptime || {}, lat = H.latency || {}, er = H.errors || {}, th = H.throughput || {};
  const dUp = delta(up.cur, up.prev, false, '%'), dLat = delta(lat.v, lat.prev, true, 'ms', 0), dErr = delta(er.v, er.prev, true, '%'), dTh = delta(th.v, th.prev, false, '/min', 1);
  $('#ovHealth').innerHTML = real([
    kpi({ l: 'Server uptime', ic: 'ph-heartbeat', v: up.v === null || up.v === undefined ? '—' : up.v.toFixed(2) + '%', s: up.n ? 'Last 30 days' : 'not measured yet', d: safe(up.d), c: 'var(--rf-ok)', ...dUp, go: 'services', tip: 'Requests answered without a server error (5xx), recorded by the request metrics' }),
    kpi({ l: 'Avg. response time', ic: 'ph-timer', v: lat.v === null || lat.v === undefined ? '—' : Math.round(lat.v) + 'ms', s: lat.p95 ? 'p95 ' + Math.round(lat.p95) + 'ms · 24h' : 'Last 24 hours', d: safe(lat.d), c: 'var(--rf-c-sky)', ...dLat, go: 'metrics' }),
    kpi({ l: 'Error rate', ic: 'ph-warning', v: er.v === null || er.v === undefined ? '—' : er.v.toFixed(2) + '%', s: (er.n5 || 0) + ' server errors · 24h', d: safe(er.d), c: 'var(--rf-sea)', ...dErr, go: 'logs' }),
    kpi({ l: 'Throughput', ic: 'ph-gauge', v: th.v === null || th.v === undefined ? '—' : short(th.v), s: 'req/min · ' + fx(th.n) + ' in 24h', d: safe(th.d), c: 'var(--rf-c-teal)', ...dTh, go: 'metrics' })
  ].join(''));
  const pay = (D.money || []).slice(0, 30).reverse().map(e => e.amt || 0);
  $('#ovKpis').innerHTML = real([
    kpi({ l: 'Security posture score', ic: 'ph-shield-check', v: String(S.posture ?? '—'), s: '/ 100', d: safe((D.health.uptime.d || []).map(v => v === null ? null : Math.min(100, S.posture + (v - 100) * 4))), c: 'var(--rf-c-teal)', dl: (D.sys.healthy || 0) + ' healthy', di: 'ph-check-circle', dn: (D.sys.degraded + D.sys.down) + ' degraded or down · ' + (S.alerts || 0) + ' alerts', go: 'services', tip: 'Starts at 100: −15 per component down, −6 degraded, −8 per critical/high alert, −2 per open alert' }),
    kpi({ l: 'Verified payments', ic: 'ph-users-three', v: S.coverage === null || S.coverage === undefined ? '—' : S.coverage + '%', s: 'staff-recorded or gateway-checked', d: safe(pay.length > 1 ? pay : [0, 0]), c: 'var(--rf-c-sky)', dl: (D.money || []).length + ' payments', di: 'ph-file-text', dn: 'latest recorded', go: 'money' }),
    kpi({ l: 'Money-movement anomalies', ic: 'ph-currency-circle-dollar', v: String(S.anomalies ?? 0), s: 'last 24h', d: safe((D.msgs && D.msgs.hourly) || [0, 0]), c: 'var(--rf-sea)', dl: (D.msgs ? D.msgs.failed24 : 0) + ' failed messages', di: 'ph-warning', dc: S.anomalies ? 'var(--rf-bad)' : 'var(--rf-ok)', dn: '+ high-risk payments', go: 'money' }),
    kpi({ l: 'Open critical incidents', ic: 'ph-siren', v: String(S.incidents ?? 0), s: (S.alerts || 0) + ' open alerts', d: safe((D.alerts || []).map(a => a.m).slice(0, 20).concat([0, 0])), c: 'var(--rf-bad)', dl: S.incidents ? 'needs attention' : 'none open', di: S.incidents ? 'ph-trend-up' : 'ph-check', dc: S.incidents ? 'var(--rf-bad)' : 'var(--rf-ok)', dn: 'critical + high', go: 'incidents' })
  ].join(''));
}
/* measured series keep their gaps (no requests in a bucket = no value), never padded with invented points */
const gaps = a => { const o = (a || []).map(num); return o.some(v => v !== null) ? o : o.map(() => 0); };
const lastVal = a => { for (let i = a.length - 1; i >= 0; i--) if (a[i] !== null) return a[i]; return null; };
const yfmt = max => v => max < 10 ? (+v).toFixed(max < 2 ? 2 : 1) : Math.round(v);
function ovCharts() {
  const s = D.series; if (!s || !s.labels || !s.labels.length) return;
  const avg = gaps(s.avg), avgMax = Math.max(1, ...avg.filter(v => v !== null));
  areaChart('rtChart', { real: 1, labels: s.labels, pill: avg[avg.length - 1] !== null, ymax: avgMax * 1.15, fv: v => v === null ? '—' : Math.round(v) + 'ms', series: [{ n: 'Avg response', c: 'var(--rf-c-sky)', data: avg }] });
  const pg = (s.page.length ? s.page.map((v, i) => v + (s.ajax[i] || 0)) : s.rpm).map(v => +v || 0), api = (s.api.length ? s.api : s.rpm.map(() => 0)).map(v => +v || 0);
  const rmax = Math.max(0.1, ...pg, ...api) * 1.15;
  areaChart('evChart', { real: 1, labels: s.labels, ymax: rmax, fy: yfmt(rmax), fv: v => (+v).toFixed(2) + '/min', series: [{ n: 'Pages & AJAX', c: 'var(--inhouse)', data: pg }, { n: 'REST API', c: 'var(--emergent)', data: api }] });
  const err = gaps(s.err), emax = Math.max(1.6, ...err.filter(v => v !== null).map(v => v * 1.2));
  areaChart('errChart', { real: 1, labels: s.labels, pill: err[err.length - 1] !== null, slo: 1, ymax: emax, fy: v => v.toFixed(1) + '%', fv: v => v === null ? '—' : (+v).toFixed(2) + '%', series: [{ n: 'Error rate', c: 'var(--rf-c-peri)', data: err }] });
}
/* lower overview: alert history (30 days) */
function ovSecurity() {
  const A = D.astats; if (!A) return;
  const S = D.sec || {};
  $('#postScore').textContent = (S.posture ?? '—') + '/100';
  const sevs = [['Critical', 'var(--rf-bad)'], ['High', 'var(--rf-c-amber)'], ['Medium', 'var(--rf-warn)'], ['Low', 'var(--rf-faint)']];
  const tot = sevs.reduce((a, x) => a + A.sev[x[0]][1], 0);
  $('#sevbar').innerHTML = tot ? sevs.map(x => `<span style="width:${A.sev[x[0]][1] / tot * 100}%;background:${x[1]}" title="${x[0]}: ${A.sev[x[0]][1]}"></span>`).join('') : '<span style="width:100%;background:var(--rf-ok)" title="No alerts in 30 days"></span>';
  $('#sevlist').innerHTML = sevs.map(x => `<span class="sq" style="background:${x[1]}"></span><span>${x[0]}</span><b>${tot ? Math.round(A.sev[x[0]][1] / tot * 100) : 0}%</b><span class="muted" style="text-align:right;font-variant-numeric:tabular-nums">${A.sev[x[0]][0]} open</span>`).join('');
  const note = $('#sevlist').nextElementSibling; if (note) note.innerHTML = `<span class="${A.n30 ? 'warn-t' : 'ok-t'}" style="font-weight:800"><i class="ph ph-bell"></i> ${A.n30}</span> alerts raised in the last 30 days · ${(D.sec && D.sec.alerts) || 0} still open`;
  const sel = $('#postScore').closest('.card').querySelector('.sel'); if (sel) sel.innerHTML = '<option>Last 30 days</option>';
  const mins = m => m === null || m === undefined ? '—' : m < 60 ? m + 'm' : m < 1440 ? (m / 60).toFixed(1) + 'h' : (m / 1440).toFixed(1) + 'd';
  $('#topRules').innerHTML = `<thead><tr><th>Rule</th><th class="num">Fired</th><th class="num">Resolved</th><th class="num">Avg to resolve</th></tr></thead><tbody>` + (A.rules.map(r => `<tr class="click" data-go="incidents"><td><span class="chip ${sevC[r.sev]}" style="height:18px;font-size:10px;margin-right:6px">${r.sev}</span>${h(r.t)}</td><td class="num">${r.fired}</td><td class="num ok-t" style="font-weight:700">${r.resolved}</td><td class="num">${mins(r.ttr)}</td></tr>`).join('') || empty(4, 'No alert rule has fired in 30 days')) + '</tbody>';
  const tr = $('#topRules').closest('.card').querySelector('.sel'); if (tr) tr.innerHTML = '<option>Last 30 days</option>';
  const op = A.daily.opened.reduce((a, b) => a + b, 0), au = A.daily.auto.reduce((a, b) => a + b, 0);
  const dc = $('#drChart').previousElementSibling; if (dc) dc.innerHTML = `<span><span class="ok-t"><i class="ph ph-arrows-clockwise"></i> ${op ? Math.round(au / op * 100) : 0}%</span> Auto-resolved</span><span><span class="info-t"><i class="ph ph-user-check"></i> ${op ? 100 - Math.round(au / op * 100) : 0}%</span> Acknowledged by staff</span>`;
  areaChart('drChart', { real: 1, left: 30, labels: A.daily.labels, ymax: Math.max(2, ...A.daily.opened) * 1.2, series: [{ n: 'Alerts opened', c: 'var(--rf-accent)', data: A.daily.opened }, { n: 'Auto-resolved', c: 'var(--rf-ok)', data: A.daily.auto }] });
  const ds = $('#drChart').closest('.card').querySelector('.sel'); if (ds) ds.innerHTML = '<option>Last 30 days</option>';
  const heal = A.resolved.map(r => ['ph-check-circle', h(r.t) + ' — <code>' + h(r.svc) + '</code>', r.auto ? 'auto · ' + r.ago : 'staff · ' + r.ago]);
  (D.issues ? D.issues.list.filter(i => /resolved|closed/.test(i.st)).slice(0, 5 - heal.length) : []).forEach(i => heal.push(['ph-wrench', h(i.t) + ' — <code>' + i.id + '</code>', 'closed · ' + i.ago]));
  $('#healFeed').innerHTML = heal.map(r => `<div class="heal"><i class="ph ${r[0]}"></i><span>${r[1]}</span><span class="r ok-t">${r[2]}</span></div>`).join('') || '<div class="heal"><i class="ph ph-check-circle"></i><span>Nothing to remediate: no alerts resolved and no issues closed in 30 days</span><span class="r ok-t">clear</span></div>';
  const hc = $('#healFeed').closest('.card').querySelector('.cap'); if (hc) hc.textContent = 'Recently resolved';
  const hl = $('#healFeed').closest('.card').querySelector('[data-go="remediation"]'); if (hl) { hl.textContent = 'Issues'; hl.removeAttribute('data-go'); hl.onclick = () => location.href = 'dev_issues.php'; }
  const iso = $('#covDonut').closest('.card'); if (iso && !iso.querySelector('.sl-ref')) iso.querySelector('.chead').insertAdjacentHTML('beforeend', '<span class="synthetic sl-ref" style="margin-left:auto"><i class="ph ph-flask"></i>Reference</span>');
  const up = D.health && D.health.uptime ? D.health.uptime.v : null;
  const rate = (v, good, mid, low) => v === null ? 0 : v <= good ? 4 : v <= mid ? 3 : v <= low ? 2 : 1;
  const C = ['', 'var(--rf-bad)', 'var(--rf-warn)', 'var(--rf-info)', 'var(--rf-ok)'], L = ['—', 'Low', 'Mid', 'High', 'Elite'];
  const dora = [
    ['MEAN TIME TO RESOLVE', mins(A.mttr), A.n30 + ' alerts · 30d', rate(A.mttr, 60, 1440, 10080)],
    ['MEAN TIME TO ACKNOWLEDGE', mins(A.mtta), 'staff-acknowledged alerts', rate(A.mtta, 15, 60, 240)],
    ['DEPLOYMENTS', String(A.deploys30), 'recorded deploys', A.deploys30 >= 20 ? 4 : A.deploys30 >= 8 ? 3 : A.deploys30 >= 2 ? 2 : A.deploys30 ? 1 : 0],
    ['CHANGE FAILURE RATE', A.cfr === null ? '—' : A.cfr + '%', 'failed of recorded deploys', A.cfr === null ? 0 : rate(A.cfr, 5, 15, 30)],
    ['SERVER UPTIME', up === null ? '—' : up.toFixed(2) + '%', 'requests without 5xx · 30d', up === null ? 0 : up >= 99.95 ? 4 : up >= 99.5 ? 3 : up >= 98 ? 2 : 1]
  ].slice(0, 4);
  $('#dora').innerHTML = dora.map(d => `<div><div class="cap">${d[0]} <i class="ph ph-info"></i></div><div class="v">${d[1]}</div><div class="meta"><span>${d[2]}</span><span class="rating"><b style="color:${C[d[3]] || 'var(--rf-faint)'}">${L[d[3]]}</b><span class="segs">${[1, 2, 3, 4].map(k => `<i style="${k <= d[3] ? `background:${C[d[3]]}` : ''}"></i>`).join('')}</span></span></div></div>`).join('');
  const fn = $('#v-overview .footnote'); if (fn) fn.innerHTML = `<span>Live from ${h(D.host || 'this server')} · ${h(D.tz || '')} · masking: e-mails a***@, phone numbers last 3 digits.</span><span>Request metrics · component checks · alert rules · activity, message and payment logs</span>`;
}
function ovTables() {
  const dep = D.deploys || [];
  $('#ovDeps').innerHTML = TB(['Service', 'Version', 'Env', 'Status', 'By', 'Time'], dep.slice(0, 4).map(r => `<tr><td><b title="${h(r.t)}">${h(r.svc)}</b></td><td class="mono faint">${h(r.ver)}</td><td><span class="dot ok-t"></span> ${h(r.env)}</td><td><span class="chip ${r.st}">${h(r.label || (r.st === 'ok' ? 'Success' : 'Failed'))}</span></td><td>${h(r.by)}</td><td class="faint">${h(r.ago)}</td></tr>`)) || '';
  if (!dep.length) $('#ovDeps').innerHTML = '<tbody>' + empty(6, 'No deployments recorded yet') + '</tbody>';
  renderOvMoney(); renderOvAlerts();
  $('#ovStatus').innerHTML = (D.comps || []).map(s => `<div class="srow" title="${h(s.sub)}"><i class="ph-fill ${s.st === 'ok' ? 'ph-check-circle ok-t' : s.st === 'warn' ? 'ph-warning-circle warn-t' : s.st === 'bad' ? 'ph-x-circle bad-t' : 'ph-minus faint'}" style="font-size:17px"></i><span class="nm">${h(s.n)}</span><span class="chip ${s.ext ? 'emg' : 'inh'}" style="height:18px;font-size:10px">${s.ext ? 'External' : 'In-house'}</span><span class="pct ${s.st === 'ok' ? '' : s.st === 'off' ? 'faint' : s.st + '-t'}">${s.up === null ? (s.st === 'off' ? 'off' : '—') : s.up.toFixed(2) + '%'}</span></div>`).join('');
}
const _renderOvMoney = renderOvMoney;
renderOvMoney = function () { if (!EVENTS.length) { $('#ovMoney').innerHTML = '<tbody>' + empty(4, 'No payments recorded yet') + '</tbody>'; return; } _renderOvMoney(); };
const _renderOvAlerts = renderOvAlerts;
renderOvAlerts = function () { if (!ALERTS.length) { $('#ovAlerts').innerHTML = `<div class="alert-row" style="cursor:default"><div class="ai" style="background:color-mix(in srgb,var(--rf-ok) 16%,transparent);color:var(--rf-ok)"><i class="ph-fill ph-check-circle"></i></div><div><b>No open alerts</b><small>All alert rules are quiet on ${h(D.host || 'this server')}</small></div><div class="r"><span class="chip ok">Clear</span></div></div>`; return; } _renderOvAlerts(); };

/* architecture: this installation's topology with live status */
function archData() {
  const c = {}; (D.comps || []).forEach(x => c[x.k] = x);
  const n = (k, id, label, ic, ext) => { const x = c[k] || { n: label, sub: 'not installed', st: 'off' }; return [id || k, label || x.n, x.sub || x.tech || '', ic || x.ic, x.st === 'off' ? 'off' : x.st, ext ? 1 : 0]; };
  const fail = (D.identity && D.identity.failed24) || 0;
  const alerts = (D.alerts || []).length, crit = (D.sec && D.sec.incidents) || 0;
  NODES.c1 = [n('clients', 'portal', 'Staff & customer apps', 'ph-browser'), n('api', 'merch', 'REST API v1', 'ph-plugs-connected'), ['pos', 'Rider & driver app', 'PWA · delivery jobs', 'ph-device-mobile-camera', c.clients ? c.clients.st : 'ok'], ['ussd', 'WhatsApp inbound', c.whatsapp ? c.whatsapp.sub : 'webhooks', 'ph-whatsapp-logo', c.whatsapp ? c.whatsapp.st : 'off']];
  NODES.c2 = [n('web', 'waf', 'Web application', 'ph-shield'), ['iam', 'Sign-in · OTP', fail + ' failed in 24h · trusted devices', 'ph-key', fail > 20 ? 'bad' : fail > 5 ? 'warn' : 'ok']];
  NODES.c3 = [n('cron', 'txn', 'Cron worker', 'ph-arrows-clockwise'), n('outbox', 'settle', 'Notification outbox', 'ph-paper-plane-tilt'), n('storage', 'wallet', 'File storage', 'ph-hard-drives'), n('db', 'db', 'Database', 'ph-database')];
  NODES.c4 = [n('payments', 'emergent', 'Payment gateways', 'ph-credit-card', 1), ['siem', 'Shield alerts', alerts + ' open · ' + crit + ' critical/high', 'ph-crosshair', crit ? 'bad' : alerts ? 'warn' : 'ok']];
  NODES.c5 = [n('email', 'momo', 'E-mail', 'ph-envelope-simple'), n('sms', 'airtel', 'SMS', 'ph-chat-text', 1), n('whatsapp', 'cards', 'WhatsApp API', 'ph-whatsapp-logo', 1), n('ai', 'ghipss', 'AI provider', 'ph-sparkle'), n('backups', 'banks', 'Database backups', 'ph-archive')];
  EDGES.splice(0, EDGES.length, ['portal', 'waf'], ['merch', 'waf'], ['pos', 'waf'], ['ussd', 'waf'], ['waf', 'iam'], ['waf', 'txn'], ['waf', 'settle'], ['waf', 'wallet'], ['txn', 'db'], ['settle', 'db'], ['waf', 'emergent', 1], ['settle', 'momo'], ['settle', 'airtel', 1], ['settle', 'cards', 1], ['txn', 'ghipss'], ['txn', 'banks'], ['db', 'siem'], ['emergent', 'siem', 1]);
  HOT.splice(0, HOT.length, ...Object.values(NODES).flat().filter(x => x[4] === 'warn' || x[4] === 'bad').map(x => x[0]));
  Object.keys(NINFO).forEach(k => delete NINFO[k]);
  Object.values(NODES).flat().forEach(x => { const comp = (D.comps || []).find(cc => cc.n === x[1] || cc.sub === x[2]); NINFO[x[0]] = [x[2] || stName(x[4]), comp && comp.err ? comp.err + (comp.errAgo ? ' · ' + comp.errAgo : '') : stName(x[4])]; });
}
buildArch = function () {
  archData();
  const cols = ['Channels', 'Edge & identity', 'Swift Lane core', 'External & monitoring', 'Providers'];
  $('#arch').innerHTML = `<svg class="wires" id="wires"></svg>` + ['c1', 'c2', 'c3', 'c4', 'c5'].map((c, i) => `<div class="arch-col"><div class="lab">${cols[i]}</div>${NODES[c].map(n => `<div class="node ${n[5] ? 'ext' : ''} ${HOT.includes(n[0]) ? 'hot' : ''}" id="n-${n[0]}" data-node="${n[0]}" data-tip="${h(n[1])} · ${h(n[2])}" style="--nc:${n[5] ? 'var(--emergent)' : i === 2 ? 'var(--inhouse)' : 'var(--rf-accent)'}"><span class="ic"><i class="ph ${n[3]}"></i></span><div style="min-width:0"><b>${h(n[1])}</b><small>${h(n[2])}</small></div><span class="st ${n[4]}-t"><span class="dot"></span></span></div>`).join('')}</div>`).join('') + `<div class="pop" id="nodePop"></div>`;
  drawWires();
};
wrapBuild('overview', () => {
  ovKpis(); ovCharts(); ovTables(); ovSecurity();
  const leg = $('#evChart') && $('#evChart').parentElement.querySelector('.legend');
  if (leg) leg.innerHTML = '<span><i class="sw" style="background:var(--inhouse)"></i>Pages &amp; AJAX</span><span><i class="sw" style="background:var(--emergent)"></i>REST API v1</span>';
  const t = $('#evChart') && $('#evChart').parentElement.querySelector('h3'); if (t) t.textContent = 'Requests / min';
  const e = $('#errChart') && $('#errChart').parentElement.querySelector('h3'); if (e) e.textContent = 'Server error rate';
  const el = $('#errChart') && $('#errChart').parentElement.querySelector('.legend'); if (el) el.innerHTML = '<span><i class="sw" style="background:var(--rf-c-peri)"></i>5xx + PHP fatal errors</span><span><i class="sw" style="background:var(--rf-bad);height:1px"></i>SLO 1.0%</span>';
  const al = $('#arch') && $('#arch').parentElement.querySelector('.legend'); if (al) al.children[1].innerHTML = '<i class="sw" style="background:var(--emergent)"></i>External providers (gateways, SMS, WhatsApp)';
  $$('#v-overview [data-reseed]').forEach(s => { s.innerHTML = '<option>Last 24 hours</option><option>Last 7 days</option><option>Last 30 days</option>'; s.onchange = () => loadRange(s.value.includes('30') ? '30d' : s.value.includes('7') ? '7d' : '24h'); });
  const seg = $('#v-overview [data-range]'); if (seg) { seg.innerHTML = '<button class="on">24h</button><button>7d</button><button>30d</button>'; }
});
async function loadRange(r) {
  try { const j = await (await fetch(AJAX + '?op=series&range=' + r, { credentials: 'same-origin' })).json(); if (j.success) { D.series = j.series; ovCharts(); toast('Range: ' + r, 'ph-calendar', 'var(--rf-accent)', j.series.samples + ' recorded requests'); } } catch (e) { toast('Could not load ' + r, 'ph-warning', 'var(--rf-bad)'); }
}
window.slRange = r => loadRange(r === '90d' ? '30d' : r);

/* ---------- MONEY ---------- */
moneyRow = function (e, cols = 'full') {
  const ap = /verified|Recorded/.test(e.approval) ? 'ok' : /Pending/.test(e.approval) ? 'warn' : 'bad';
  const amt = e.amt ? ghs(e.amt) : '—';
  if (cols === 'mini') return `<tr class="click" data-ev="${e.id}"><td><div class="svc"><span class="ic"><i class="ph ${e.a.ic}"></i></span><div><b style="font-size:12.5px">${h(e.a.k)}</b><div class="faint" style="font-size:11px">${h(e.actor)}</div></div></div></td><td class="num">${amt}</td><td><span class="chip ${ap}">${h(e.approval)}</span></td><td class="faint">${ago(e.mins)}</td></tr>`;
  return `<tr class="click" data-ev="${e.id}"><td class="mono faint">${nowT(e.t).slice(0, 5)}</td><td><div class="svc"><span class="ic"><i class="ph ${e.a.ic}"></i></span><b style="font-size:12.5px">${h(e.a.k)}</b></div></td><td><div class="who"><div><b>${h(e.actor)}</b><small>${h(e.role)}</small></div></div></td><td>${h(e.merchant.split(' ')[0])} <span class="masked faint">#${h(e.mid)}</span></td><td class="num">${amt}</td><td><span class="chip ${e.src === 'Gateway' ? 'emg' : 'inh'}">${h(e.via || e.src)}</span></td><td><span class="chip ${ap}">${h(e.approval)}</span></td><td class="num"><b class="${e.risk > 80 ? 'bad-t' : e.risk > 55 ? 'warn-t' : ''}">${e.risk}</b></td></tr>`;
};
renderMoney = function () {
  const f = $('#mmFilter')?.value || '', s = $('#mmSrc')?.value || '';
  const list = EVENTS.filter(e => (!f || e.a.k === f) && (!s || e.src === s || (s === 'Emergent' && e.src === 'Gateway'))).slice(0, 14);
  $('#mmTable').innerHTML = `<thead><tr><th>Time</th><th>Action</th><th>Recorded by</th><th>Customer</th><th class="num">Amount</th><th>Source</th><th>Check</th><th class="num">Risk</th></tr></thead><tbody>${list.map(e => moneyRow(e)).join('') || empty(8, EVENTS.length ? 'No payments for this filter' : 'No payments recorded yet')}</tbody>`;
};
eventDrawer = function (id) {
  const e = EVENTS.find(x => x.id === id); if (!e) return;
  const ap = /verified|Recorded/.test(e.approval) ? 'ok' : /Pending/.test(e.approval) ? 'warn' : 'bad';
  openDrawer(`<div class="dh"><div class="svc"><span class="ic" style="width:40px;height:40px;font-size:20px"><i class="ph ${e.a.ic}"></i></span></div><div style="flex:1"><div class="mono faint">${e.id} · ${e.t.toISOString().replace('T', ' ').slice(0, 19)} UTC</div><h3 style="font-size:17px">${h(e.a.k)}</h3><div style="display:flex;gap:6px;margin-top:6px;flex-wrap:wrap"><span class="chip ${ap}">${h(e.approval)}</span><span class="chip ${e.src === 'Gateway' ? 'emg' : 'inh'}">${h(e.via || e.src)}</span><span class="chip ${e.risk > 80 ? 'bad' : e.risk > 55 ? 'warn' : 'grey'}">Risk ${e.risk}</span></div></div><button class="iconbtn" data-close><i class="ph ph-x"></i></button></div>
  <div class="db"><dl class="kv"><dt>Recorded by</dt><dd>${h(e.actor)} <span class="faint">(${h(e.role || '—')})</span></dd><dt>Customer</dt><dd>${h(e.merchant)}</dd><dt>Amount</dt><dd>${e.amt ? 'GHS ' + e.amt.toLocaleString('en-GB', { minimumFractionDigits: 2 }) : '—'}</dd>
  <dt>Gateway status</dt><dd>${h(e.status || '—')}</dd><dt>Reference</dt><dd class="masked">${h(e.ref || '—')}</dd><dt>Note</dt><dd>${h(e.narration)}</dd></dl>
  <div><div class="cap" style="margin-bottom:8px">Risk factors</div><div style="display:flex;gap:6px;flex-wrap:wrap">${e.amt > 5000 ? '<span class="chip warn">Above GHS 5,000</span>' : ''}${/Revers/.test(e.a.k) ? '<span class="chip bad">Reversal</span>' : ''}${/Pending/.test(e.approval) ? '<span class="chip warn">Gateway not checked yet</span>' : ''}${/fail|abandon/i.test(e.status || '') ? '<span class="chip bad">Gateway failure</span>' : ''}<span class="chip grey">Score ${e.risk} / 99</span></div></div>
  <div style="display:flex;gap:8px;flex-wrap:wrap"><a class="btn primary" href="financial_sheet.php"><i class="ph ph-arrow-right"></i>Open in Billing &amp; Finance</a><a class="btn" href="transactions.php"><i class="ph ph-table"></i>Transactions</a></div></div>`);
};
wrapBuild('money', () => {
  const ev = EVENTS, d24 = ev.filter(e => e.mins <= 1440);
  const gw = ev.filter(e => e.src === 'Gateway'), pend = gw.filter(e => /Pending/.test(e.approval));
  const big = ev.filter(e => e.amt > 5000), rev = ev.filter(e => /Revers/.test(e.a.k));
  const days = (D.biz && D.biz.payDays) || [0, 0];
  $('#mmKpis').innerHTML = real([
    kpi({ l: 'Money actions (24h)', ic: 'ph-arrows-left-right', v: fx(d24.length), s: ghs(d24.reduce((a, e) => a + (e.amt || 0), 0)), d: safe(days), c: 'var(--rf-c-sky)', dl: ev.length + ' latest', di: 'ph-table', dn: 'payments loaded' }),
    kpi({ l: 'Gateway checks pending', ic: 'ph-user-minus', v: gw.length ? Math.round(pend.length / gw.length * 100) + '%' : '0%', s: pend.length + ' of ' + gw.length, d: safe(gw.map(e => /Pending/.test(e.approval) ? 1 : 0).reverse()), c: 'var(--rf-bad)', dl: pend.length ? 'check status' : 'all checked', di: pend.length ? 'ph-warning' : 'ph-check', dc: pend.length ? 'var(--rf-warn)' : 'var(--rf-ok)', dn: '' }),
    kpi({ l: 'Value above GHS 5k', ic: 'ph-coins', v: String(big.length), s: 'payments', d: safe(ev.map(e => e.amt || 0).reverse()), c: 'var(--rf-warn)', dl: big.length ? ghs(big.reduce((a, e) => a + e.amt, 0)) : '—', di: 'ph-coins', dc: 'var(--rf-warn)', dn: 'total' }),
    kpi({ l: 'Reversals', ic: 'ph-arrow-u-up-left', v: String(rev.length), s: 'in the latest ' + ev.length, d: safe(ev.map(e => /Revers/.test(e.a.k) ? 1 : 0).reverse()), c: 'var(--rf-sea)', dl: rev.length ? 'review reasons' : 'none', di: rev.length ? 'ph-warning' : 'ph-check', dc: rev.length ? 'var(--rf-warn)' : 'var(--rf-ok)', dn: '' })
  ].join(''));
  const kinds = [...new Set(EVENTS.map(e => e.a.k))];
  $('#mmFilter').innerHTML = '<option value="">All actions</option>' + kinds.map(k => `<option>${h(k)}</option>`).join('');
  const src = $('#mmSrc'); if (src) src.innerHTML = '<option value="">All sources</option><option value="In-house">Staff recorded</option><option value="Gateway">Payment gateway</option>';
  renderMoney();
  const hb = Array(24).fill(0); EVENTS.filter(e => e.mins <= 1440 * 7).forEach(e => hb[e.t.getUTCHours()]++);
  areaChart('hourBars', { left: 30, bars: true, labels: Array.from({ length: 24 }, (_, i) => pad(i) + ':00'), shade: i => i < 6 || i > 21, series: [{ n: 'Payments (7 days, UTC hour)', c: 'var(--rf-c-sky)', data: hb.some(Boolean) ? hb : hb.map(() => 0.001) }] });
  const verified = (D.sec && D.sec.coverage) || 0;
  $('#mcRing').innerHTML = ring(verified, 'var(--rf-c-sky)', 104, 11);
  const by = k => { const L = EVENTS.filter(e => e.a.k === k); return L.length ? Math.round(L.filter(e => /verified|Recorded/.test(e.approval)).length / L.length * 100) : 0; };
  $('#mcList').innerHTML = [['Gateway payments', by('Gateway payment'), 'var(--rf-warn)'], ['Manual payments', by('Manual payment'), 'var(--rf-info)'], ['Reversals with reason', EVENTS.filter(e => /Revers/.test(e.a.k)).length ? Math.round(EVENTS.filter(e => /Revers/.test(e.a.k) && e.narration && e.narration !== '—').length / EVENTS.filter(e => /Revers/.test(e.a.k)).length * 100) : 100, 'var(--rf-bad)']].map(r => `<div><div style="display:flex;justify-content:space-between;font-size:12px"><span>${r[0]}</span><b>${r[1]}%</b></div><div class="bar"><span style="width:${r[1]}%;--c:${r[2]}"></span></div></div>`).join('');
  markView('money', true);
});

/* ---------- GATEWAYS (all external connections) ---------- */
renderGw = function () {
  const v = $('#gwSeg .on').dataset.v, q = ($('#gwSearch').value || '').toLowerCase();
  const via = x => v === 'Emergent' ? 'External' : v;
  const base = INTEG.filter(s => !v || s.via === via(v));
  const L = base.filter(s => !q || s.n.toLowerCase().includes(q) || s.k.toLowerCase().includes(q));
  const cnt = k => base.filter(s => s.st === k).length, pc = k => base.length ? Math.round(cnt(k) / base.length * 100) + '%' : '0%';
  $('#gwKpis').innerHTML = [['Total integrations', base.length, 'ph-plugs', 'var(--rf-accent)', cnt('off') + ' not set up'], ['Healthy', cnt('ok'), 'ph-check-circle', 'var(--rf-ok)', pc('ok')], ['Degraded', cnt('warn'), 'ph-warning-circle', 'var(--rf-warn)', pc('warn')], ['Down', cnt('bad'), 'ph-x-circle', 'var(--rf-bad)', pc('bad')]].map(k => `<div class="card"><div class="kpi" style="cursor:default"><div class="lbl" style="color:${k[3]}"><i class="ph ${k[2]}"></i>${k[0]}</div><div class="val">${k[1]}<small>${k[4]}</small></div></div></div>`).join('');
  $('#gwTable').innerHTML = `<thead><tr><th>Integration</th><th>Via</th><th>Status</th><th class="num">Check</th><th class="num">Uptime</th><th>Detail</th><th>Checked</th><th>24h</th></tr></thead><tbody>` + (L.map((s, i) => `<tr class="click" data-integ="${INTEG.indexOf(s)}"><td><div class="svc"><span class="ic"><i class="ph ${s.ic}"></i></span><div><b>${h(s.n)}</b><div class="faint" style="font-size:11px">${h(s.k)}</div></div></div></td><td><span class="chip ${s.via === 'External' ? 'emg' : 'inh'}">${s.via}</span></td><td><span class="chip ${chipSt(s.st)}">${stName(s.st)}</span></td><td class="num">${s.p95 ? s.p95 + 'ms' : '—'}</td><td class="num ${s.st === 'off' ? 'faint' : s.up < 99.5 ? 'warn-t' : 'ok-t'}">${s.st === 'off' ? '—' : s.up.toFixed(2) + '%'}</td><td class="muted" style="white-space:normal;min-width:200px;font-size:12px">${h(s.detail || '')}</td><td class="faint">${h(s.checked || '')}</td><td style="width:110px;height:30px"><div style="height:26px;width:100px">${spark(s.st === 'off' ? [0, 0] : [s.up, s.up, s.up, s.up], s.st === 'ok' ? 'var(--rf-ok)' : s.st === 'warn' ? 'var(--rf-warn)' : s.st === 'bad' ? 'var(--rf-bad)' : 'var(--rf-faint)', false)}</div></td></tr>`).join('') || empty(8, 'No integrations match')) + '</tbody>';
  $('#gwCount').textContent = `Showing ${L.length} of ${INTEG.length} integrations`;
};
wrapBuild('gateways', () => {
  const gh = $('#v-gateways .vhead h2'); if (gh) gh.textContent = 'Integrations & Gateways — In-house & External';
  const gp = $('#v-gateways .vhead p'); if (gp) gp.textContent = 'Every component and provider connection of this installation with a live check: status, check time, uptime and last result.';
  $$('#gwSeg button').forEach(b => { if (b.dataset.v === 'Emergent') b.textContent = 'External'; });
  const s = D.series;
  if (s && s.labels.length) areaChart('latChart', { real: 1, labels: s.labels, fv: v => Math.round(v) + 'ms', series: [{ n: 'Average', c: 'var(--inhouse)', data: safe(s.avg) }, { n: 'p95', c: 'var(--emergent)', data: safe(s.p95) }] });
  markView('gateways', true);
});

/* ---------- INCIDENTS: real alert queue; the case file stays the design's worked example ---------- */
renderQueue = function () {
  const v = $('#sevSeg .on').dataset.v; const L = ALERTS.filter(a => !v || a.sev === v);
  $('#alertQueue').innerHTML = L.map(alertRow).join('') || `<div class="alert-row" style="cursor:default"><div class="ai" style="background:color-mix(in srgb,var(--rf-ok) 16%,transparent);color:var(--rf-ok)"><i class="ph-fill ph-check-circle"></i></div><div><b>No open alerts${v ? ' at ' + v : ''}</b><small>Alert rules run on every collector sample · <a href="dev_alerts.php" style="color:var(--rf-a300)">manage rules</a></small></div></div>`;
  $('#aqCount').textContent = `${L.length} open`;
};
wrapBuild('incidents', () => {
  const cc = $('#caseCard'); if (cc && !cc.querySelector('.sl-ref')) { const hd = cc.querySelector('.chead') || cc.firstElementChild; hd && hd.insertAdjacentHTML('beforeend', '<span class="synthetic sl-ref" style="margin-left:8px"><i class="ph ph-flask"></i>Worked example</span>'); }
});

/* ---------- LOGS ---------- */
renderLogs = function () {
  if (!built.logs) return; const L = logFilter();
  $('#logList').innerHTML = L.slice(0, 200).map(x => `<div class="logline ${selLog === x.id ? 'sel' : ''} ${x.fresh ? 'flash' : ''}" data-log="${x.id}"><span class="t">${nowT(x.t)}</span><span class="s">${h(x.s)}</span><span><span class="lv ${x.lv}">${x.lv}</span></span><span class="m">${h(x.m)}</span></div>`).join('') || '<div class="muted" style="padding:30px;text-align:center">No log lines match</div>';
  $('#lgCount').textContent = fx(L.length) + ' logs';
  LOGS.forEach(x => x.fresh = 0);
};
showLog = function (x) {
  if (!x) return; selLog = x.id;
  const raw = x.json || JSON.stringify({ timestamp: x.t.toISOString(), source: x.s, level: x.lv, message: x.m }, null, 2);
  const js = h(raw).replace(/&quot;(\w+)&quot;:/g, '<span class="jk">"$1"</span>:').replace(/: &quot;([^\n]*?)&quot;(,?)$/gm, ': <span class="js">"$1"</span>$2');
  $('#logDetail').innerHTML = `<dl class="kv" style="margin-bottom:12px"><dt>Source</dt><dd>${h(x.s)}</dd><dt>Level</dt><dd><span class="lv ${x.lv}">${x.lv}</span></dd><dt>Timestamp</dt><dd class="mono">${x.t.toISOString().replace('T', ' ').slice(0, 19)}Z</dd><dt>Row ID</dt><dd class="mono">${h(x.rid)}</dd><dt>Host</dt><dd class="mono">${h(x.host || '')}</dd></dl><div class="cap" style="margin-bottom:6px">Message</div><p style="margin:0 0 12px;font-size:13px">${h(x.m)}</p><div class="tabs"><button class="on" data-lt="json">JSON</button><button data-lt="raw">Raw</button></div><pre class="json" id="slLogPre">${js}</pre><div style="display:flex;gap:8px;margin-top:12px"><a class="btn primary" href="dev_logs.php?source=${encodeURIComponent(x.s)}&window=1440&row=${encodeURIComponent(x.rid)}"><i class="ph ph-arrow-right"></i>Open in log search</a><button class="btn" id="slCopyRow"><i class="ph ph-copy"></i>Copy</button></div>`;
  $$('#logDetail [data-lt]').forEach(b => b.onclick = () => { $$('#logDetail [data-lt]').forEach(o => o.classList.toggle('on', o === b)); $('#slLogPre').textContent = b.dataset.lt === 'raw' ? (x.raw || x.m) : raw; });
  $('#slCopyRow').onclick = () => { navigator.clipboard?.writeText(x.raw || x.m); toast('Copied log line', 'ph-copy'); };
  $$('.logline').forEach(e => e.classList.toggle('sel', +e.dataset.log === x.id));
};
wrapBuild('logs', () => {
  $('#lgSrc').innerHTML = '<option value="">All sources</option>' + LSRC.map(s => `<option value="${h(s)}">${h((D.sources && D.sources[s]) || s)}</option>`).join('');
  const lv = $('#lgLv'); if (lv) lv.innerHTML = '<option value="">All levels</option><option>ERROR</option><option>WARN</option><option>INFO</option>';
  renderLogs(); showLog(LOGS.find(l => l.lv === 'ERROR') || LOGS[0]);
  const p = $('#v-logs .vhead p'); if (p) p.textContent = 'Unified stream from this installation: PHP error log, requests, activity audit, messages, cron, AI and alerts. Live tail every 4 seconds.';
  markView('logs', true);
});

/* ---------- IDENTITY ---------- */
wrapBuild('identity', () => {
  const I = D.identity; if (!I) return;
  $('#idKpis').innerHTML = real([
    kpi({ l: 'Sign-in OTP coverage', ic: 'ph-fingerprint', v: I.otp + '%', s: 'one-time code at every sign-in', d: [I.otp, I.otp], c: 'var(--rf-c-teal)', dl: I.trusted + ' trusted devices', di: 'ph-device-mobile', dn: 'skip the code for 30 days' }),
    kpi({ l: 'Privileged users', ic: 'ph-crown', v: String(I.priv), s: 'Admin + Super admin', d: [I.priv, I.priv], c: 'var(--rf-c-sky)', dl: I.staff + ' staff', di: 'ph-users', dn: 'active accounts' }),
    kpi({ l: 'Failed sign-ins (24h)', ic: 'ph-git-diff', v: String(I.failed24), d: [0, I.failed24], c: 'var(--rf-bad)', dl: I.failed24 ? 'review sources' : 'none', di: I.failed24 ? 'ph-warning' : 'ph-check', dc: I.failed24 ? 'var(--rf-warn)' : 'var(--rf-ok)', dn: '' }),
    kpi({ l: 'Dormant > 90 days', ic: 'ph-moon', v: String(I.dormant), s: 'staff accounts', d: [I.dormant, I.dormant], c: 'var(--rf-warn)', dl: I.dormant ? 'deactivate or review' : 'none', di: I.dormant ? 'ph-warning' : 'ph-check', dc: I.dormant ? 'var(--rf-warn)' : 'var(--rf-ok)', dn: '' })
  ].join(''));
  const col = r => r.priv ? 'var(--rf-bad)' : /driver|rider/i.test(r.n) ? 'var(--rf-c-peri)' : /custom/i.test(r.n) ? 'var(--rf-c-teal)' : 'var(--rf-info)';
  $('#roleBars').innerHTML = I.roles.map(r => `<div style="margin-bottom:9px"><div style="display:flex;justify-content:space-between;font-size:12.5px"><span>${h(r.n)}</span><b>${fmt(r.v)}</b></div><div class="bar"><span style="width:${Math.max(3, Math.log10(r.v + 1) / 3.3 * 100)}%;--c:${col(r)}"></span></div></div>`).join('') + '<div class="faint" style="font-size:11px">Log scale · active accounts per role</div>';
  $('#signins').innerHTML = `<thead><tr><th>User</th><th>Signal</th><th>From</th><th>Time</th><th>Risk</th></tr></thead><tbody>` + (I.signins.map(r => `<tr><td><b>${h(r.u)}</b></td><td>${h(r.sig)}</td><td class="muted mono">${h(r.from)}</td><td class="mono">${r.t}</td><td><span class="chip ${r.risk}">${r.risk === 'bad' ? 'High' : r.risk === 'warn' ? 'Medium' : 'Low'}</span></td></tr>`).join('') || empty(5, 'No sign-ins in the last 7 days')) + '</tbody>';
  markView('identity', true);
});

/* ---------- CHANGES ---------- */
wrapBuild('changes', () => {
  const dep = D.deploys || [], ok = dep.filter(d => d.st === 'ok').length;
  $('#chKpis').innerHTML = real([
    kpi({ l: 'Deploy success rate', v: dep.length ? (ok / dep.length * 100).toFixed(1) + '%' : '—', s: 'latest ' + dep.length, d: safe(dep.map(d => d.st === 'ok' ? 100 : 0).reverse()), c: 'var(--rf-ok)', dl: ok + ' succeeded', di: 'ph-check', dn: '' }),
    kpi({ l: 'Total deployments', v: String(dep.length), s: 'recorded', d: safe(dep.map((_, i) => i + 1)), c: 'var(--rf-c-sky)', dl: dep[0] ? dep[0].ago : '—', di: 'ph-timer', dn: 'last deploy' }),
    kpi({ l: 'Failed deployments', v: String(dep.filter(d => d.st === 'bad').length), d: safe(dep.map(d => d.st === 'bad' ? 1 : 0).reverse()), c: 'var(--rf-bad)', dl: 'GitHub Actions / git history', di: 'ph-git-branch', dc: 'var(--rf-faint)', dn: '' }),
    kpi({ l: 'Open issues', v: String((D.issues && D.issues.open) || 0), s: 'issue tracker', d: [0, (D.issues && D.issues.open) || 0], c: 'var(--rf-warn)', dl: 'Issues & change log', di: 'ph-wrench', dc: 'var(--rf-faint)', dn: '' })
  ].join(''));
  $('#depTbl').innerHTML = `<thead><tr><th>ID</th><th>Service</th><th>Change</th><th>Status</th><th>Version</th><th>Env</th><th>By</th><th>Time</th></tr></thead><tbody>` + (dep.map(r => `<tr><td class="mono">${h(r.id)}</td><td><b>${h(r.svc)}</b></td><td style="white-space:normal;min-width:200px">${h(r.t)}</td><td><span class="chip ${r.st}">${h(r.label || (r.st === 'ok' ? 'Success' : 'Failed'))}</span></td><td class="mono">${h(r.ver)}</td><td>${h(r.env)}</td><td>${h(r.by)}</td><td class="faint">${h(r.ago)}</td></tr>`).join('') || empty(8, 'No deployments recorded yet · connect GitHub in Integrations')) + '</tbody>';
  markView('changes', true);
});

/* ---------- SERVICES ---------- */
renderSvc = function () {
  const q = $('#svQ').value.toLowerCase(), f = $('#svSt').value;
  const L = SVCS.filter(s => (!f || s[2] === f) && (!q || s[0].toLowerCase().includes(q)));
  $('#svTbl').innerHTML = TB(['Service', 'Status', '#Check time', '#Uptime', 'Throughput', 'Detail', 'Last 24h', ''], L.map(s => `<tr title="${h(s[9] ? 'Last error: ' + s[9] + (s[10] ? ' (' + s[10] + ')' : '') : '')}"><td><div class="svc"><span class="ic"><i class="ph ${s[7]}"></i></span><div><b>${h(s[0])}</b><div class="faint" style="font-size:11px">${h(s[1])}</div></div></div></td><td><span class="chip ${chipSt(s[2])}">${stName(s[2])}</span></td><td class="num">${s[3] !== null && s[3] !== undefined ? s[3] + 'ms' : '—'}</td><td class="num ${s[4] === null ? 'faint' : s[4] < 99.5 ? 'bad-t' : s[4] < 99.9 ? 'warn-t' : 'ok-t'}">${s[4] === null ? '—' : s[4] + '%'}</td><td class="num">${h(s[5])}</td><td class="muted" style="font-size:12px">${h(s[6])}</td><td style="width:110px"><div style="height:24px;width:100px">${spark(s[2] === 'off' ? [0, 0] : [s[4] || 100, s[4] || 100, s[4] || 100], `var(--rf-${s[2] === 'off' ? 'faint' : s[2]})`, false)}</div></td><td><a class="btn sm" href="dev_services.php"><i class="ph ph-arrow-right"></i>Detail</a></td></tr>`)) || '';
  $('#svCount').textContent = `Showing ${L.length} of ${SVCS.length} services`;
};
BUILD.services = () => {
  const c = k => SVCS.filter(s => s[2] === k).length, n = SVCS.length || 1, act = n - c('off');
  $('#svKpis').innerHTML = [['Total services', SVCS.length, 'ph-stack', 'var(--rf-accent)', c('off') + ' not set up'], ['Healthy', c('ok'), 'ph-check-circle', 'var(--rf-ok)', Math.round(c('ok') / Math.max(1, act) * 100) + '%'], ['Degraded', c('warn'), 'ph-warning-circle', 'var(--rf-warn)', Math.round(c('warn') / Math.max(1, act) * 100) + '%'], ['Down', c('bad'), 'ph-x-circle', 'var(--rf-bad)', Math.round(c('bad') / Math.max(1, act) * 100) + '%']].map(k => `<div class="card"><div class="kpi" style="cursor:default"><div class="lbl" style="color:${k[3]}"><i class="ph ${k[2]}"></i>${k[0]}</div><div class="val">${k[1]}<small>${k[4]}</small></div></div></div>`).join('');
  const st = $('#svSt'); if (st && !st.dataset.sl) { st.dataset.sl = 1; st.innerHTML = '<option value="">All statuses</option><option value="ok">Operational</option><option value="warn">Degraded</option><option value="bad">Down</option><option value="off">Not set up</option>'; }
  const pill = $('#svcPill'); if (pill) pill.lastChild.textContent = `${c('ok')} of ${act} operational`;
  const p = $('#v-services .vhead p'); if (p) p.textContent = 'Every component of this installation with a real health check: status, check time, uptime, throughput.';
  renderSvc();
};

/* ---------- METRICS & TRACES ---------- */
function metDefs() {
  const S = D.server || {}, s = D.series || { labels: [] }, ss = S.series || { labels: [] };
  const mb = v => v === null || v === undefined ? null : v / 1048576;
  return [
    ['CPU Usage', '%', S.cpu, 'var(--rf-ok)', 'ph-cpu', ss.labels, ss.cpu],
    ['Memory Usage', '%', S.mem, 'var(--rf-c-sky)', 'ph-memory', ss.labels, ss.mem],
    ['Network I/O', 'MB/s', mb((S.net || [])[0]), 'var(--rf-c-peri)', 'ph-wifi-high', ss.labels, (ss.rx || []).map(mb)],
    ['Disk Usage', '%', S.disk, 'var(--rf-warn)', 'ph-hard-drives', ss.labels, ss.disk],
    ['Request Rate', 'req/min', D.health && D.health.throughput.v, 'var(--rf-c-teal)', 'ph-arrows-down-up', s.labels, s.rpm],
    ['Response Time', 'ms', D.health && D.health.latency.v, 'var(--inhouse)', 'ph-timer', s.labels, s.avg],
    ['Error Rate', '%', D.health && D.health.errors.v, 'var(--rf-bad)', 'ph-warning', s.labels, s.err],
    ['Database Check', 'ms', D.server && D.server.db ? D.server.db.ms : null, 'var(--rf-accent)', 'ph-database', ss.labels, ss.db]
  ];
}
renderMet = function () {
  const M = metDefs();
  $('#mtList').innerHTML = M.map((m, i) => `<button class="nav-item ${i === metI ? 'active' : ''}" data-met="${i}" style="height:36px"><i class="ph ${m[4]}"></i>${m[0]}</button>`).join('');
  const m = M[metI] || M[0];
  $('#mtTitle').textContent = `${m[0]} (${m[1]})`;
  let data = (m[6] || []).map(num), labels = m[5] || [];
  if (!data.some(v => v !== null)) { data = Array(24).fill(num(m[2]) || 0); labels = hoursLabels(24); }
  const small = Math.max(...ffill(data)) < 10;
  areaChart('mtChart', { real: 1, labels, pill: true, fy: v => small ? v.toFixed(1) : Math.round(v), fv: v => (small ? (+v).toFixed(2) : Math.round(v)) + (m[1] === '%' ? '%' : ''), ymax: m[1] === '%' ? 100 : undefined, series: [{ n: m[0], c: m[3], data: safe(data) }] });
};
traceDrawer = function (i) {
  const t = TRACES[i]; if (!t) return;
  openDrawer(`<div class="dh"><div style="flex:1"><div class="mono faint">${h(t[0])}</div><h3 style="font-size:17px">${h(t[1])}</h3><div style="display:flex;gap:6px;margin-top:6px"><span class="chip ${t[5]}">${t[3]}ms</span><span class="chip grey">HTTP ${t[7]}</span><span class="chip grey">${h(t[8] || '')} peak memory</span></div></div><button class="iconbtn" data-close><i class="ph ph-x"></i></button></div><div class="db"><div class="wf"><div class="wfr"><span class="mono" style="font-size:11px">${h(t[2])} · ${h(t[1])}</span><div class="wft"><span style="left:0;width:100%"></span></div><span class="mono faint" style="font-size:11px">${t[3]}ms</span></div></div><p class="muted" style="font-size:12.5px">Recorded by the request metrics (helpers/dev_metrics.php): one row per sampled request, with route, status, duration, peak memory and host load.</p><a class="btn primary" href="dev_logs.php?source=requests&window=1440"><i class="ph ph-arrow-right"></i>Open request log</a></div>`);
};
wrapBuild('metrics', () => {
  const S = D.server || {}, s = D.series || {};
  const rx = S.net && S.net[0] ? (S.net[0] / 1048576).toFixed(2) + ' MB/s' : '—', io = S.io && S.io[0] !== null && S.io[0] !== undefined ? ((S.io[0] + (S.io[1] || 0)) / 1048576).toFixed(2) + ' MB/s' : '—';
  $('#mtTiles').innerHTML = `<div class="card" style="display:flex;align-items:center;gap:12px"><div>${ring(Math.round(S.mem || 0), 'var(--rf-c-sky)', 78, 8)}</div><div><small class="muted" style="font-weight:700">Memory Usage</small><div class="faint" style="font-size:11px">${S.memTotal ? 'of ' + S.memTotal : 'host memory'}</div></div></div>` +
    [['Network I/O', rx, (S.series && S.series.rx) || [], 'var(--rf-c-peri)'], ['Disk', S.disk !== null && S.disk !== undefined ? S.disk + '% used' : '—', (S.series && S.series.disk) || [], 'var(--rf-warn)'], ['Request Rate', D.health.throughput.v !== null ? short(D.health.throughput.v) + ' /min' : '—', s.rpm || [], 'var(--rf-c-teal)']].map(r => `<div class="card"><small class="muted" style="font-weight:700">${r[0]}</small><div style="font-family:Sora;font-size:21px;font-weight:600">${r[1]}</div><div style="height:30px">${spark(safe(r[2]), r[3])}</div></div>`).join('');
  $('#trTbl').innerHTML = TB(['Request', 'Route', 'Kind', '#Duration', '#Status', 'Result', 'When'], TRACES.map((t, i) => `<tr class="click" data-trace="${i}"><td class="mono">${h(t[0])}</td><td><b>${h(t[1])}</b></td><td>${h(t[2])}</td><td class="num ${t[3] > 800 ? 'warn-t' : ''}">${t[3]}ms</td><td class="num">${t[7]}</td><td><span class="chip ${t[5]}">${t[5] === 'ok' ? 'OK' : t[5] === 'warn' ? 'Slow / 4xx' : 'Error'}</span></td><td class="faint">${h(t[6])}</td></tr>`)) || '';
  if (!TRACES.length) $('#trTbl').innerHTML = '<tbody>' + empty(7, 'No requests recorded yet') + '</tbody>';
  const p = $('#v-metrics .vhead p'); if (p) p.textContent = 'Server telemetry from the collector (' + (S.host || '') + ', PHP ' + (S.php || '') + ') and every sampled request.';
  markView('metrics', true);
});

/* ---------- API KEYS ---------- */
renderKeys = function () {
  $('#akTbl').innerHTML = TB(['Name', 'Type', 'Key', 'Scopes', 'Owner', 'Created', 'Last used', 'Expires', 'Status', ''], KEYS.map(k => `<tr><td><b>${h(k[0])}</b></td><td class="muted">${h(k[1])}</td><td class="masked">${h(k[8] || '')}</td><td class="mono faint" style="font-size:11px">${h(k[3])}</td><td>${P[k[2]] ? who(k[2], 1) : h(k[2])}</td><td class="mono">${h(k[4])}</td><td class="faint">${h(k[5])}</td><td class="${k[7] === 'bad' ? 'bad-t' : k[7] === 'warn' ? 'warn-t' : ''}">${h(k[6])}</td><td><span class="chip ${k[7]}">${k[7] === 'ok' ? 'Active' : k[7] === 'warn' ? 'Expires soon' : k[7] === 'bad' ? 'Expired' : 'Revoked'}</span></td><td><a class="btn sm" href="api_access.php"><i class="ph ph-arrow-right"></i>Manage</a></td></tr>`)) || '';
  if (!KEYS.length) $('#akTbl').innerHTML = '<tbody>' + empty(10, 'No REST API tokens issued yet · create one in API Access') + '</tbody>';
};
BUILD.apikeys = () => {
  const act = KEYS.filter(k => k[7] === 'ok' || k[7] === 'warn').length, soon = KEYS.filter(k => k[7] === 'warn').length, unused = KEYS.filter(k => k[5] === 'never').length;
  const conns = (D.integ || []).filter(s => s.checked !== 'live');
  $('#akKpis').innerHTML = [['Active tokens', act, 'ph-key', 'var(--rf-accent)'], ['Expiring < 14d', soon, 'ph-clock-countdown', 'var(--rf-warn)'], ['Never used', unused, 'ph-moon', 'var(--rf-faint)'], ['Provider connections', conns.filter(c => c.st !== 'off').length + ' / ' + conns.length, 'ph-plugs-connected', 'var(--rf-ok)']].map(k => `<div class="card"><div class="kpi" style="cursor:default"><div class="lbl" style="color:${k[3]}"><i class="ph ${k[2]}"></i>${k[0]}</div><div class="val">${k[1]}</div></div></div>`).join('');
  renderKeys(); markView('apikeys', true);
};

/* ---------- ACCOUNT ---------- */
renderSess = function () { $('#sessTbl').innerHTML = `<thead><tr><th>Session</th><th>Client</th><th>IP</th><th>Last active</th><th></th></tr></thead><tbody>` + SESS.map(s => `<tr><td><b>${h(s[0])}</b> ${s[4] ? '<span class="chip ok">Current</span>' : ''}</td><td>${h(s[1])}</td><td class="mono">${h(s[2])}</td><td class="muted">${h(s[3])}</td><td>${s[4] ? '' : '<a class="btn sm danger" href="customers_profile_edit.php">Manage</a>'}</td></tr>`).join('') + '</tbody>'; };
wrapBuild('account', () => {
  const I = D.identity || {};
  $('#mfa').innerHTML = [['ph-envelope-simple', 'E-mail one-time code', 'OTP · every sign-in', 'ok', 'Enforced'], ['ph-whatsapp-logo', 'WhatsApp one-time code', 'OTP · sent with the e-mail', 'ok', 'When configured'], ['ph-device-mobile', 'Trusted devices', (I.trusted || 0) + ' users · 30-day remember', 'ok', 'Revocable']].map(m => `<div class="srow"><span class="svc"><span class="ic"><i class="ph ${m[0]}"></i></span></span><div style="flex:1"><b style="font-size:12.8px">${m[1]}</b><div class="faint" style="font-size:11px">${m[2]} · ${m[4]}</div></div><span class="chip ${m[3]}">Active</span></div>`).join('') + '<a class="btn mt" href="customers_profile_edit.php" style="width:100%;justify-content:center"><i class="ph ph-key"></i>Passkeys &amp; password</a>';
  renderSess();
});

/* ---------- MANAGEMENT ---------- */
wrapBuild('management', () => {
  const B = D.biz || {}, I = D.identity || {};
  $('#mgKpis').innerHTML = real([
    kpi({ l: 'TPV today', ic: 'ph-coins', v: ghs(B.payToday || 0), d: safe(B.payDays), c: 'var(--rf-c-sky)', dl: (B.payN || 0) + ' payments', di: 'ph-file-text', dn: 'recorded today' }),
    kpi({ l: 'Shipments today', ic: 'ph-cube', v: fx(B.shipToday || 0), d: safe(B.payDays), c: 'var(--rf-c-teal)', dl: 'shipments + packages', di: 'ph-path', dn: 'created today' }),
    kpi({ l: 'Active customers', ic: 'ph-storefront', v: fx(B.customers || 0), s: '+' + (B.newCust || 0) + ' this month', d: [B.customers - B.newCust, B.customers], c: 'var(--rf-c-peri)', dl: '+' + (B.newCust || 0), dn: 'this month' }),
    kpi({ l: 'Platform health', ic: 'ph-heartbeat', v: (D.health.uptime.v ?? 100).toFixed ? (D.health.uptime.v ?? 100).toFixed(2) + '%' : '—', s: 'uptime 30d', d: safe(D.health.uptime.d), c: 'var(--rf-warn)', dl: (D.sec.alerts || 0) + ' open alerts', di: 'ph-bell', dc: D.sec.alerts ? 'var(--rf-warn)' : 'var(--rf-ok)', dn: '' })
  ].join(''));
  const team = I.team || [];
  if (team.length) $('#team').innerHTML = team.slice(0, 5).map((t, i) => `<div class="lead ${i === 0 ? 'cmd' : ''}"><div style="display:flex;gap:10px;align-items:center"><div class="avatar" style="background:${t.c}">${h(t.ini)}</div><div style="min-width:0"><b>${h(t.n)}</b><small>${h(t.r)}</small></div></div><div class="faint" style="font-size:11.5px;margin:8px 0 6px;display:flex;align-items:center;gap:6px"><span class="dot ${t.last === 'never' ? 'warn' : 'ok'}-t"></span>Last sign-in ${h(t.last)}</div><div class="muted" style="font-size:12px;font-weight:700">@${h(t.u)}</div><div style="display:flex;gap:6px;align-items:center;margin-top:auto"><a class="btn sm" style="margin-left:auto" href="staff_hub.php"><i class="ph ph-user-circle"></i>Profile</a></div></div>`).join('');
  const p = $('#v-management .vhead p'); if (p) p.innerHTML = 'Signed in: <b>' + h(D.me.name) + '</b> (' + h(D.me.role) + '). Business pulse, team and governance for ' + h(D.company || 'Swift Lane') + '.';
});

/* ---------- AI AUTOMATION ---------- */
renderAutos = function () {
  $('#autoTbl').innerHTML = TB(['Automation', 'Trigger', 'Action', 'Last run', '#Runs 24h', '#Success', 'On'], AUTOS.map(a => `<tr><td><b>${h(a[0])}</b></td><td class="mono faint">${h(a[1])}</td><td class="muted">${h(a[2])}</td><td class="faint">${h(a[8] || '—')}</td><td class="num">${fmt(a[4])}</td><td class="num ${a[5] < 98 ? 'warn-t' : ''}">${a[5]}%</td><td><span class="chip ${a[6] ? 'ok' : 'grey'}">${a[6] ? 'On' : 'Off'}</span></td></tr>`)) || '';
  if (!AUTOS.length) $('#autoTbl').innerHTML = '<tbody>' + empty(7, 'No automations yet · create one in Automations') + '</tbody>';
};
wrapBuild('ai', () => {
  const A = D.autos || { list: [] }, on = A.list.filter(a => a.on).length;
  $('#aiKpis').innerHTML = real([
    kpi({ l: 'Automations live', ic: 'ph-robot', v: String(on), s: A.list.length + ' defined', d: [on, on], c: 'var(--rf-accent)', dl: A.list.length - on + ' off', di: 'ph-pause', dn: '' }),
    kpi({ l: 'Runs today', ic: 'ph-lightning', v: fx(A.runs24), d: safe(A.list.map(a => a.runs)), c: 'var(--rf-c-sky)', dl: fx(A.list.reduce((s, a) => s + a.total, 0)), di: 'ph-chart-line', dn: 'runs all time' }),
    kpi({ l: 'Run success', ic: 'ph-shield-check', v: A.runs24 ? Math.round(A.ok24 / A.runs24 * 100) + '%' : '—', d: safe(A.list.map(a => a.ok)), c: 'var(--rf-c-teal)', dl: A.ok24 + ' ok', di: 'ph-check', dn: 'last 24h' }),
    kpi({ l: 'AI provider', ic: 'ph-clock-countdown', v: stName(((D.comps || []).find(c => c.k === 'ai') || {}).st), s: ((D.comps || []).find(c => c.k === 'ai') || {}).tech || '', d: [0, 0], c: 'var(--rf-warn)', dl: ((D.comps || []).find(c => c.k === 'ai') || {}).thr || '—', di: 'ph-sparkle', dn: '' })
  ].join(''));
  renderAutos();
  const nw = $('#newAuto'); if (nw) nw.onclick = () => { location.href = 'automations.php'; };
  CHAT = [{ me: 0, t: `Hello ${h((D.me.name || '').split(' ')[0])}. Right now: <b>${D.sys.healthy}</b> components healthy, <b>${D.sys.degraded}</b> degraded, <b>${D.sys.down}</b> down, and <b>${(D.alerts || []).length}</b> open alerts. Ask me about the platform.` }]; renderChat();
});

/* ---------- COMMUNICATIONS ---------- */
wrapBuild('comms', () => {
  const M = D.msgs || { channels: [] }, ch = M.channels;
  const n7 = ch.reduce((a, c) => a + c.n7, 0), f7 = ch.reduce((a, c) => a + c.f7, 0);
  $('#cmKpis').innerHTML = real([
    kpi({ l: 'Messages sent (24h)', ic: 'ph-paper-plane-tilt', v: fx(M.sent24), d: safe(M.hourly), c: 'var(--rf-c-sky)', dl: fx(n7), di: 'ph-calendar', dn: 'last 7 days' }),
    kpi({ l: 'Delivery rate', ic: 'ph-check-circle', v: n7 ? (100 - f7 / n7 * 100).toFixed(1) + '%' : '—', d: safe(ch.map(c => c.rate)), c: 'var(--rf-ok)', dl: f7 + ' failed', di: f7 ? 'ph-warning' : 'ph-check', dc: f7 ? 'var(--rf-warn)' : 'var(--rf-ok)', dn: '7 days' }),
    kpi({ l: 'Failures (24h)', ic: 'ph-password', v: fx(M.failed24), d: safe(ch.map(c => c.f24)), c: 'var(--rf-warn)', dl: M.failed24 ? 'see message log' : 'none', di: M.failed24 ? 'ph-warning' : 'ph-check', dc: M.failed24 ? 'var(--rf-warn)' : 'var(--rf-ok)', dn: '' }),
    kpi({ l: 'Channels active', ic: 'ph-chat-text', v: String(ch.length), s: 'with traffic in 7d', d: [ch.length, ch.length], c: 'var(--rf-bad)', dl: ch.map(c => c.ch).join(' · ') || 'none', di: 'ph-broadcast', dc: 'var(--rf-faint)', dn: '' })
  ].join(''));
  const icon = c => /mail/i.test(c) ? 'ph-envelope-simple' : /whats/i.test(c) ? 'ph-whatsapp-logo' : /push/i.test(c) ? 'ph-bell-ringing' : 'ph-chat-text';
  $('#chanTbl').innerHTML = TB(['Channel', '#Sent 24h', '#Sent 7d', '#Delivered', '#Failed 7d', 'Last message', 'Status'], ch.map(c => `<tr><td><div class="svc"><span class="ic"><i class="ph ${icon(c.ch)}"></i></span><b>${h(c.ch.toUpperCase() === 'EMAIL' ? 'E-mail' : c.ch.charAt(0).toUpperCase() + c.ch.slice(1))}</b></div></td><td class="num">${fmt(c.n24)}</td><td class="num">${fmt(c.n7)}</td><td class="num ${c.rate < 96 ? 'warn-t' : ''}">${c.rate === null ? '—' : c.rate + '%'}</td><td class="num ${c.f7 ? 'bad-t' : ''}">${fmt(c.f7)}</td><td class="faint">${h(c.last)}</td><td><span class="chip ${c.rate === null || c.rate >= 96 ? 'ok' : 'warn'}">${c.rate === null || c.rate >= 96 ? 'Healthy' : 'Watch'}</span></td></tr>`)) || '';
  if (!ch.length) $('#chanTbl').innerHTML = '<tbody>' + empty(7, 'No messages sent in the last 7 days') + '</tbody>';
  const dh = $('#dlvChart') && $('#dlvChart').closest('.card').querySelector('h3'); if (dh) dh.textContent = 'Messages sent';
  areaChart('dlvChart', { real: 1, left: 34, labels: Array.from({ length: 24 }, (_, i) => pad(i) + ':00'), pill: true, fv: v => Math.round(v) + ' sent', series: [{ n: 'Sent', c: 'var(--rf-ok)', data: safe(M.hourly) }] });
  NOTICES = (M.recent || []).map(r => [r.t, r.to, r.s, 'me', r.st === 'sent' || r.st === 'delivered' ? 'Sent' : r.st === 'failed' ? 'Failed' : r.st.charAt(0).toUpperCase() + r.st.slice(1), r.ch]);
  renderNotices();
  if (!NOTICES.length) $('#noticeTbl').innerHTML = '<tbody>' + empty(6, 'No messages yet') + '</tbody>';
});

/* ---------- PARTNERS (freight partners) ---------- */
wrapBuild('partners', () => {
  const PT = D.partners || [];
  if (!PT.length) { markView('partners', false); return; }
  const on = PT.filter(p => p.on), exp = PT.filter(p => p.days !== null && p.days < 60), api = PT.filter(p => p.api);
  $('#ptKpis').innerHTML = real([
    kpi({ l: 'Active partners', ic: 'ph-handshake', v: String(on.length), s: PT.length + ' on file', d: [on.length, on.length], c: 'var(--rf-accent)', dl: PT.length - on.length + ' inactive', di: 'ph-pause', dn: '' }),
    kpi({ l: 'Partner types', ic: 'ph-star', v: String(new Set(PT.map(p => p.type)).size), d: [1, 1], c: 'var(--rf-c-sky)', dl: [...new Set(PT.map(p => p.type))].join(' · '), di: 'ph-hash', dc: 'var(--rf-faint)', dn: '' }),
    kpi({ l: 'Contracts ending < 60d', ic: 'ph-certificate', v: String(exp.length), d: [0, exp.length], c: 'var(--rf-warn)', dl: exp.map(p => p.n).slice(0, 2).join(', ') || 'none', di: 'ph-calendar', dc: exp.length ? 'var(--rf-warn)' : 'var(--rf-ok)', dn: '' }),
    kpi({ l: 'API linked', ic: 'ph-file-text', v: api.length + ' / ' + PT.length, d: [api.length, api.length], c: 'var(--rf-ok)', dl: 'tracking integrations', di: 'ph-plugs', dn: '' })
  ].join(''));
  const types = [...new Set(PT.map(p => p.type))];
  const tf = $('#ptType'); if (tf) tf.innerHTML = '<option value="">All types</option>' + types.map(t => `<option>${h(t)}</option>`).join('');
  window.renderPartners = renderPartners = function () { const f = $('#ptType').value; $('#ptTbl').innerHTML = TB(['Partner', 'Type', 'Code', 'Lanes', 'Rate', 'Contract ends', 'API', 'Contact', 'Status'], PT.filter(p => !f || p.type === f).map(p => `<tr><td><b>${h(p.n)}</b></td><td>${h(p.type)}</td><td class="mono">${h(p.code)}</td><td class="muted" style="white-space:normal;min-width:160px">${h(p.lanes)}</td><td class="mono">${h(p.rate)}</td><td>${p.days === null ? '<span class="faint">—</span>' : `<span class="chip ${p.days < 0 ? 'bad' : p.days < 60 ? 'warn' : 'ok'}">${h(p.ends)}</span>`}</td><td>${p.api ? '<span class="chip ok">Linked</span>' : '<span class="faint">—</span>'}</td><td class="muted">${h(p.contact)} <span class="masked faint">${h(p.mail)}</span></td><td><span class="chip ${p.on ? 'ok' : 'grey'}">${p.on ? 'Active' : 'Inactive'}</span></td></tr>`)); };
  renderPartners();
  const C = types.map((t, i) => ({ n: t, v: Math.round(PT.filter(p => p.type === t).length / PT.length * 100), c: ['var(--rf-warn)', 'var(--emergent)', 'var(--rf-bad)', 'var(--rf-c-sky)', 'var(--rf-c-teal)'][i % 5] }));
  $('#concDonut').innerHTML = donut(C, 124, 18, `<text x="62" y="58" text-anchor="middle" style="fill:var(--rf-faint);font-size:10px">Partners</text><text x="62" y="76" text-anchor="middle" style="fill:var(--rf-text);font-family:Sora;font-weight:600;font-size:16px">${PT.length}</text>`);
  $('#concLegend').innerHTML = C.map(s => `<span><span class="sq" style="background:${s.c}"></span>${h(s.n)}<b>${s.v}%</b></span>`).join('');
  markView('partners', true);
});

/* cards inside live views that keep the design's worked example say so */
const REFCARDS = { money: ['redirTL', 'feeTbl'], gateways: ['emStats', 'flowTbl'], identity: ['sodHm', 'bola'], changes: ['depPipe', 'drift'], comms: ['smsWatch', 'phish', 'bcMsg'],
  ai: ['modelTbl', 'aiReview', 'autoChart', 'chat'], account: ['sessLeft', 'bgHist'], management: ['apprTbl', 'govCal', 'projTbl', 'rrList', 'actTbl'], incidents: ['mitre'], partners: ['ptReview'], infra: ['flow'] };
const refCard = id => { const el = $('#' + id); const card = el && el.closest('.card'); if (!card || card.querySelector('.sl-ref')) return; const hd = card.querySelector('.chead') || card.firstElementChild; if (!hd) return; const right = hd.querySelector('.right'); (right || hd).insertAdjacentHTML(right ? 'afterbegin' : 'beforeend', '<span class="synthetic sl-ref" style="margin-left:' + (right ? '0' : 'auto') + '"><i class="ph ph-flask"></i>Reference</span>'); };
Object.entries(REFCARDS).forEach(([v, ids]) => wrapBuild(v, () => ids.forEach(refCard)));

/* reference-content views say so */
['compliance', 'wallets', 'pos', 'infra', 'settings'].forEach(v => wrapBuild(v, () => markView(v, false)));
wrapBuild('infra', () => {
  // infrastructure tables: real database, storage and server rows in front of the design's cluster view
  const S = D.server || {};
  if (INFTBL && S.host) {
    INFTBL.nodes[1].unshift([S.host, 'app + data', S.os || 'server', S.cpu !== null && S.cpu !== undefined ? S.cpu + '%' : '—', S.mem !== null && S.mem !== undefined ? S.mem + '%' : '—', String(S.cores || ''), (D.sys.down ? 'bad' : D.sys.degraded ? 'warn' : 'ok')]);
    if (S.db && S.db.ver) INFTBL.db[1].unshift([String(D.company || 'swiftlane').toLowerCase().replace(/\s+/g, '_'), 'MySQL / MariaDB ' + S.db.ver, S.db.size || '—', '—', 'host', ((D.comps || []).find(c => c.k === 'backups') || {}).sub || '—', ((D.comps || []).find(c => c.k === 'db') || {}).st === 'ok' ? 'ok' : 'warn']);
    if (S.diskTotal) INFTBL.sto[1].unshift(['local-disk', 'Uploads, backups, logs', S.diskTotal + ' (' + (S.diskFree || '?') + ' free)', '—', '—', 'Not public', S.disk > 90 ? 'bad' : S.disk > 80 ? 'warn' : 'ok']);
    const on = $('#infTabs .on'); renderInf(on && on.dataset.v ? on.dataset.v : 'nodes');
  }
});

/* ===================== EDITABLE DATA (Swift Lane) =====================
   ISO 27001 and SOC 2 register (status, owner, notes, review date, evidence,
   issues, certificate details), Remediation from those issues, the Manual data
   switch and Billing & pricing. Writes: ajax/sl/dev_shield_ajax.php and, for the
   manual switch, ajax/sl/dev_infra_ajax.php. Rights come from Developer access:
   shield_edit, overrides, billing; everyone else sees the same data read-only.
   ===================================================================== */
const CSRF = (document.querySelector('meta[name="csrf-token"]') || {}).content || '';
const SHIELD = AJAX.replace('dev_console_ajax.php', 'dev_shield_ajax.php');
const INFRA = AJAX.replace('dev_console_ajax.php', 'dev_infra_ajax.php');
const can = k => !!(D.can && D.can[k]);
const RIGHT = { compliance: 'Shield: edit compliance', overrides: 'Infrastructure overrides', billing: 'Billing & pricing' };
const roNote = k => `<div class="sl-ro"><i class="ph ph-lock-simple"></i>View only · the console owner can grant “${RIGHT[k]}” on the Developer access page</div>`;
const dis = k => can(k) ? '' : ' disabled';
async function post(url, data) {
  const fd = data instanceof FormData ? data : new FormData();
  if (!(data instanceof FormData)) Object.entries(data).forEach(([k, v]) => Array.isArray(v) ? v.forEach(x => fd.append(k + '[]', x)) : fd.append(k, v === null || v === undefined ? '' : v));
  fd.append('_csrf_token', CSRF);
  let j;
  try {
    const r = await fetch(url, { method: 'POST', body: fd, credentials: 'same-origin', headers: { 'X-CSRF-Token': CSRF, Accept: 'application/json' } });
    try { j = await r.json(); } catch (e) { j = { success: false, message: 'Unexpected answer from the server (' + r.status + ')' }; }
  } catch (e) { j = { success: false, message: 'No connection: not saved' }; }
  toast(j.success ? (j.message || 'Saved') : (j.message || 'Not saved'), j.success ? 'ph-check-circle' : 'ph-warning', j.success ? 'var(--rf-ok)' : 'var(--rf-bad)');
  return j;
}
const fdate = d => { if (!d) return '—'; const x = new Date(d + 'T00:00:00'); return isNaN(x) ? d : x.toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' }); };
const ownerKey = id => id && P['a:' + id] ? 'a:' + id : null;
const ownerOpts = sel => '<option value="">— nobody —</option>' + (D.admins || []).map(a => `<option value="${a.id}"${+sel === a.id ? ' selected' : ''}>${h(a.n)}</option>`).join('');
const optList = (obj, sel) => Object.entries(obj).map(([k, v]) => `<option value="${k}"${k === sel ? ' selected' : ''}>${h(v)}</option>`).join('');
const comp = fw => (D.compliance && D.compliance[fw]) || { controls: {}, evidence: {}, issues: [], meta: [], ledger: {} };
const ISO_ST = { conforming: 'Conforming', partial: 'Partially implemented', planned: 'Planned', gap: 'Gap', minor_nc: 'Minor NC', ofi: 'OFI', not_applicable: 'Excluded' };
const SOC_ST = { no_exceptions: 'No exceptions', exception: 'Exception', in_testing: 'In testing', not_tested: 'Not yet tested' };
const ISSUE_T = { nc_major: 'Major NC', nc_minor: 'Minor NC', ofi: 'OFI', exception: 'Exception', request: 'Auditor request', issue: 'Issue' };
const ISO_RES = { conforming: ['Conforming', 'Implemented'], partial: ['Partial', 'Partially implemented'], planned: ['Planned', 'Planned'], gap: ['Gap', 'Not implemented'], minor_nc: ['Minor NC', 'Implemented (corrective action open)'], ofi: ['OFI', 'Implemented'], not_applicable: ['Excluded', '—'] };
const isoKeyOf = res => ({ Conforming: 'conforming', OFI: 'ofi', 'Minor NC': 'minor_nc', Excluded: 'not_applicable', Partial: 'partial', Planned: 'planned', Gap: 'gap' })[res] || 'conforming';
const socKeyOf = st => ({ 'No exceptions': 'no_exceptions', Exception: 'exception', 'In testing': 'in_testing', 'Not yet tested': 'not_tested' })[st] || 'not_tested';
const hasData = fw => { const C = comp(fw); return Object.keys(C.controls).length + C.issues.length + C.meta.length + Object.keys(C.evidence).length > 0; };
function setViewPill(v, live, txt) {
  const head = $('#v-' + v + ' .vhead'); if (!head) return;
  head.querySelectorAll('.sl-live,.sl-ref').forEach(x => x.remove());
  const tgt = head.children[1] && head.children[1].tagName === 'DIV' ? head.children[1] : head;
  tgt.insertAdjacentHTML(tgt === head ? 'beforeend' : 'afterbegin', live ? `<span class="synthetic sl-live"><i class="ph ph-broadcast"></i>${txt || 'Live data'}</span>` : `<span class="synthetic sl-ref"><i class="ph ph-flask"></i>${txt || 'Reference data'}</span>`);
}
const headBtn = (anchorId, id, html) => {
  const el = $('#' + anchorId); const card = el && el.closest('.card'); if (!card || card.querySelector('#' + id)) return;
  const hd = card.querySelector('.chead');
  if (!hd) { el.insertAdjacentHTML('beforebegin', `<div style="display:flex;justify-content:flex-end;margin-top:10px"><button class="btn sm" id="${id}">${html}</button></div>`); return; }
  let r = hd.querySelector('.right'); if (!r) { r = document.createElement('div'); r.className = 'right'; hd.appendChild(r); }
  r.insertAdjacentHTML('afterbegin', `<button class="btn sm" id="${id}">${html}</button>`);
};

/* ---------- overlays: saved data on top of the design's register ---------- */
window.slOverlays = function () {
  const I = comp('iso');
  ANNEX.forEach(c => {
    if (!c._ref) c._ref = { res: c.res, impl: c.impl, own: c.own, ev: c.ev, rev: c.rev };
    const s = I.controls[c.id], evn = (I.evidence[c.id] || []).length + (I.ledger && I.ledger[c.id] ? 1 : 0);
    if (s) { const m = ISO_RES[s.st] || [s.st, s.st]; c.res = m[0]; c.impl = m[1]; c.own = ownerKey(s.own) || c._ref.own; c.rev = s.review ? fdate(s.review).slice(0, 6) : s.at; c.edited = 1; }
    else { Object.assign(c, c._ref); c.edited = 0; }
    c.ev = s || evn ? evn : c._ref.ev;
  });
  const S = comp('soc2');
  CTL.forEach(c => {
    if (!c._ref) c._ref = { st: c.st, note: c.note, own: c.own };
    const s = S.controls[c.id];
    if (s) { c.st = SOC_ST[s.st] || c._ref.st; c.note = s.notes || ''; c.own = ownerKey(s.own) || c._ref.own; c.edited = 1; }
    else { Object.assign(c, c._ref); c.edited = 0; }
  });
  // Remediation: the register's issues (ISO + SOC 2) replace the design's walkthrough findings
  const issues = I.issues.concat(S.issues);
  if (issues.length) {
    const sev = { critical: 'Critical', high: 'High', medium: 'Medium', low: 'Low' }, st = { open: 'Open', in_progress: 'In progress', closed: 'Closed' };
    FIND.splice(0, FIND.length, ...issues.map(x => ({ id: x.ref, t: x.t, sev: sev[x.sev] || 'Medium', map: (I.issues.includes(x) ? 'ISO 27001' : 'SOC 2') + (x.ctl ? ' · ' + x.ctl : '') + ' · ' + (ISSUE_T[x.type] || x.type),
      own: ownerKey(x.own) || 'hc', due: x.due || '----------', st: st[x.st] || 'Open', pct: x.st === 'closed' ? 100 : x.st === 'in_progress' ? 50 : 10,
      ev: x.ctl ? ((I.issues.includes(x) ? I : S).evidence[x.ctl] || []).length : 0, _issue: x, _fw: I.issues.includes(x) ? 'iso' : 'soc2' })));
  }
};

/* ---------- control drawer (both frameworks) ---------- */
function controlDrawer(fw, id, title, sub, refKey) {
  const C = comp(fw), s = C.controls[id] || {}, ev = C.evidence[id] || [], led = fw === 'iso' && C.ledger ? C.ledger[id] : null;
  const issues = C.issues.filter(x => x.ctl === id), ST = fw === 'iso' ? ISO_ST : SOC_ST, cur = s.st || refKey;
  const fwName = fw === 'iso' ? 'ISO/IEC 27001:2022 · A.' + id : 'SOC 2 · ' + id;
  openDrawer(`<div class="dh"><div style="flex:1;min-width:0"><div style="display:flex;gap:6px;flex-wrap:wrap;align-items:center"><span class="mono faint">${h(fwName)}</span><span class="chip ${s.st ? 'ok' : 'grey'}">${s.st ? 'Assessed' : 'Not assessed yet'}</span></div><h3 style="font-size:17px;margin-top:6px">${h(title)}</h3><div class="muted" style="font-size:12px">${h(sub)}</div></div><button class="iconbtn" data-close><i class="ph ph-x"></i></button></div>
  <div class="db sl-form">
    ${can('compliance') ? '' : roNote('compliance')}
    <div class="sl-grid2">
      <label>Status<select class="sl-in" id="slCtlSt"${dis('compliance')}>${optList(ST, cur)}</select></label>
      <label>Owner<select class="sl-in" id="slCtlOwn"${dis('compliance')}>${ownerOpts(s.own)}</select></label>
      <label>Next review<input class="sl-in" type="date" id="slCtlRev" value="${h(s.review || '')}"${dis('compliance')}></label>
      <label>Last change<span class="sl-static">${s.by ? h(s.by) + ' · ' + h(s.at) : 'never'}</span></label>
    </div>
    <label>Notes / how the control works here<textarea class="sl-in" id="slCtlNotes" rows="3" maxlength="4000"${dis('compliance')} placeholder="What is in place, where it is documented, known gaps">${h(s.notes || '')}</textarea></label>
    ${can('compliance') ? '<div><button class="btn primary" id="slCtlSave"><i class="ph ph-floppy-disk"></i>Save control</button></div>' : ''}
    <div class="cap">Evidence <span class="faint" style="text-transform:none;letter-spacing:0">· ${ev.length + (led ? 1 : 0)} item${ev.length + (led ? 1 : 0) === 1 ? '' : 's'}</span></div>
    <div class="sl-list">${ev.map(e => `<div class="sl-row"><i class="ph ${e.file ? 'ph-file-text' : 'ph-link'}"></i><div style="min-width:0;flex:1"><b>${e.url ? `<a href="${h(e.url)}" target="_blank" rel="noopener noreferrer">${h(e.t)}</a>` : `<a href="${SHIELD}?op=file&id=${e.id}">${h(e.t)}</a>`}</b><small>${e.file ? h(e.file) + ' · ' + Math.max(1, Math.round(e.size / 1024)) + ' KB · ' : ''}${h(e.by)} · ${h(e.date)}${e.note ? ' · ' + h(e.note) : ''}</small></div>${can('compliance') ? `<button class="iconbtn" title="Remove" data-sl-evdel="${e.id}"><i class="ph ph-x"></i></button>` : ''}</div>`).join('')}
      ${led ? `<div class="sl-row"><i class="ph ph-seal-check"></i><div style="min-width:0;flex:1"><b><a href="${h(led.url)}" target="_blank" rel="noopener noreferrer">ISO 27001 evidence page record</a></b><small>${h(led.owner)} · ${h(led.st)} · ${h(led.at)}${led.review ? ' · review ' + h(led.review) : ''}</small></div></div>` : ''}
      ${ev.length || led ? '' : '<div class="faint" style="font-size:12.5px">No evidence yet.</div>'}</div>
    ${can('compliance') ? `<div class="sl-add"><div class="sl-grid2"><label>Title<input class="sl-in" id="slEvT" maxlength="190" placeholder="e.g. Access review Q4 export"></label><label>Link (https)<input class="sl-in" id="slEvU" placeholder="https://…"></label></div>
      <div class="sl-grid2"><label>or upload a file (10 MB)<input class="sl-in" type="file" id="slEvF" accept=".pdf,.png,.jpg,.jpeg,.webp,.txt,.csv,.xlsx,.docx,.zip,.json,.log"></label><label>Note<input class="sl-in" id="slEvN" maxlength="500"></label></div>
      <div><button class="btn" id="slEvAdd"><i class="ph ph-paperclip"></i>Add evidence</button></div></div>` : ''}
    <div class="cap">Issues on this control</div>
    <div class="sl-list">${issues.map(x => `<div class="sl-row click" data-sl-issue="${fw}|${x.id}"><span class="chip ${x.st === 'closed' ? 'ok' : x.type.startsWith('nc') || x.type === 'exception' ? 'bad' : 'info'}">${h(x.typeLabel)}</span><div style="min-width:0;flex:1"><b>${h(x.t)}</b><small>${h(x.ref)} · ${h(x.ownName || 'no owner')} · ${x.st.replace('_', ' ')}${x.due ? ' · due ' + fdate(x.due) : ''}</small></div></div>`).join('') || '<div class="faint" style="font-size:12.5px">None raised.</div>'}</div>
    ${can('compliance') ? `<div><button class="btn" data-sl-newissue="${fw}|${h(id)}"><i class="ph ph-plus"></i>Raise issue</button></div>` : ''}
  </div>`);
  const save = $('#slCtlSave');
  if (save) save.onclick = async () => { save.disabled = true; const j = await post(SHIELD, { op: 'control_save', fw, id, status: $('#slCtlSt').value, owner_id: $('#slCtlOwn').value, review_on: $('#slCtlRev').value, notes: $('#slCtlNotes').value }); save.disabled = false; if (j.success) afterCompliance(j, () => controlDrawer(fw, id, title, sub, refKey)); };
  const add = $('#slEvAdd');
  if (add) add.onclick = async () => {
    const fd = new FormData(); fd.append('op', 'evidence_add'); fd.append('fw', fw); fd.append('id', id); fd.append('title', $('#slEvT').value); fd.append('url', $('#slEvU').value); fd.append('note', $('#slEvN').value);
    const f = $('#slEvF').files[0]; if (f) fd.append('file', f);
    add.disabled = true; const j = await post(SHIELD, fd); add.disabled = false; if (j.success) afterCompliance(j, () => controlDrawer(fw, id, title, sub, refKey));
  };
  $$('#drawer [data-sl-evdel]').forEach(b => b.onclick = async () => { if (!confirm('Remove this evidence item? It stays in the audit trail.')) return; const j = await post(SHIELD, { op: 'evidence_delete', id: b.dataset.slEvdel }); if (j.success) afterCompliance(j, () => controlDrawer(fw, id, title, sub, refKey)); });
}

/* ---------- issue drawer ---------- */
function issueDrawer(fw, issue, ctl) {
  const x = issue || { type: fw === 'soc2' ? 'exception' : 'nc_minor', sev: 'medium', st: 'open', ctl: ctl || '', t: '', detail: '', cause: '', action: '', own: 0, due: '' };
  openDrawer(`<div class="dh"><div style="flex:1;min-width:0"><div class="mono faint">${issue ? h(issue.ref) + ' · raised by ' + h(issue.by) + ' · ' + h(issue.at) : 'New issue'}</div><h3 style="font-size:17px;margin-top:4px">${issue ? h(issue.t) : (fw === 'iso' ? 'ISO 27001' : 'SOC 2') + ' issue'}</h3></div><button class="iconbtn" data-close><i class="ph ph-x"></i></button></div>
  <div class="db sl-form">${can('compliance') ? '' : roNote('compliance')}
    <div class="sl-grid2">
      <label>Framework<select class="sl-in" id="slIsFw"${dis('compliance')}><option value="iso"${fw === 'iso' ? ' selected' : ''}>ISO 27001</option><option value="soc2"${fw === 'soc2' ? ' selected' : ''}>SOC 2</option></select></label>
      <label>Type<select class="sl-in" id="slIsTy"${dis('compliance')}>${optList(ISSUE_T, x.type)}</select></label>
      <label>Control<input class="sl-in" id="slIsCtl" value="${h(x.ctl)}" placeholder="${fw === 'iso' ? 'e.g. 5.18' : 'e.g. CC6.1'}" maxlength="20"${dis('compliance')}></label>
      <label>Severity<select class="sl-in" id="slIsSev"${dis('compliance')}>${optList({ critical: 'Critical', high: 'High', medium: 'Medium', low: 'Low' }, x.sev)}</select></label>
      <label>Owner<select class="sl-in" id="slIsOwn"${dis('compliance')}>${ownerOpts(x.own)}</select></label>
      <label>Due<input class="sl-in" type="date" id="slIsDue" value="${h(x.due || '')}"${dis('compliance')}></label>
      <label>Status<select class="sl-in" id="slIsSt"${dis('compliance')}>${optList({ open: 'Open', in_progress: 'In progress', closed: 'Closed' }, x.st)}</select></label>
    </div>
    <label>Title<input class="sl-in" id="slIsT" value="${h(x.t)}" maxlength="190"${dis('compliance')}></label>
    <label>Finding / detail<textarea class="sl-in" id="slIsD" rows="3"${dis('compliance')}>${h(x.detail || '')}</textarea></label>
    <label>Root cause<textarea class="sl-in" id="slIsC" rows="2"${dis('compliance')}>${h(x.cause || '')}</textarea></label>
    <label>Corrective action<textarea class="sl-in" id="slIsA" rows="2"${dis('compliance')}>${h(x.action || '')}</textarea></label>
    ${can('compliance') ? '<div><button class="btn primary" id="slIsSave"><i class="ph ph-floppy-disk"></i>Save issue</button></div>' : ''}
  </div>`);
  const b = $('#slIsSave');
  if (b) b.onclick = async () => {
    b.disabled = true;
    const j = await post(SHIELD, { op: 'issue_save', issue_id: issue ? issue.id : '', fw: $('#slIsFw').value, ctl: $('#slIsCtl').value.trim().replace(/^A\./i, ''), type: $('#slIsTy').value, severity: $('#slIsSev').value, owner_id: $('#slIsOwn').value,
      due_on: $('#slIsDue').value, status: $('#slIsSt').value, title: $('#slIsT').value, detail: $('#slIsD').value, cause: $('#slIsC').value, action: $('#slIsA').value });
    b.disabled = false; if (j.success) afterCompliance(j, closeAll);
  };
}

/* ---------- certificate / report details ---------- */
function metaDrawer(fw, rows) {
  openDrawer(`<div class="dh"><div style="flex:1"><div class="mono faint">${fw === 'iso' ? 'ISO 27001 certificate' : 'SOC 2 report'}</div><h3 style="font-size:17px;margin-top:4px">Edit details</h3></div><button class="iconbtn" data-close><i class="ph ph-x"></i></button></div>
  <div class="db sl-form">${can('compliance') ? '' : roNote('compliance')}<div id="slMetaRows">${rows.map(r => `<div class="sl-grid2 sl-meta"><input class="sl-in" value="${h(r[0])}" maxlength="60"${dis('compliance')}><input class="sl-in" value="${h(r[1])}" maxlength="500"${dis('compliance')}></div>`).join('')}</div>
  ${can('compliance') ? '<div style="display:flex;gap:8px"><button class="btn" id="slMetaAdd"><i class="ph ph-plus"></i>Add line</button><button class="btn primary" id="slMetaSave"><i class="ph ph-floppy-disk"></i>Save details</button></div><div class="faint" style="font-size:11.5px">Clear a label to remove its line.</div>' : ''}</div>`);
  const add = $('#slMetaAdd'); if (add) add.onclick = () => $('#slMetaRows').insertAdjacentHTML('beforeend', '<div class="sl-grid2 sl-meta"><input class="sl-in" maxlength="60" placeholder="Label"><input class="sl-in" maxlength="500" placeholder="Value"></div>');
  const sv = $('#slMetaSave'); if (sv) sv.onclick = async () => { const k = [], v = []; $$('#slMetaRows .sl-meta').forEach(r => { const i = r.querySelectorAll('input'); k.push(i[0].value); v.push(i[1].value); }); const j = await post(SHIELD, { op: 'meta_save', fw, k, v }); if (j.success) afterCompliance(j, closeAll); };
}
const kvRows = id => $$('#' + id + ' dt').map(dt => [dt.textContent, dt.nextElementSibling ? dt.nextElementSibling.textContent : '']);

function afterCompliance(j, then) {
  if (j.compliance) { D.compliance = j.compliance; window.SL = D; }
  window.slOverlays();
  ['iso', 'soc2', 'remediation'].forEach(v => { if (built[v]) BUILD[v](); });
  then && then();
}

/* ---------- ISO 27001 view ---------- */
const _isoDrawer = isoDrawer;
isoDrawer = function (id) { const c = ANNEX.find(x => x.id === id); if (!c) return _isoDrawer(id); controlDrawer('iso', c.id, c.t, c.theme + ' control · ' + c.impl, isoKeyOf(c._ref ? c._ref.res : c.res)); };
const _renderSoa = renderSoa;
renderSoa = function () {
  _renderSoa();
  $$('#soaTbl tr[data-iso]').forEach(tr => { const c = ANNEX.find(x => x.id === tr.dataset.iso); if (c && c.edited && tr.children[1]) tr.children[1].insertAdjacentHTML('beforeend', ' <span class="chip ok" style="height:18px;font-size:10px">Assessed</span>'); });
};
wrapBuild('iso', () => {
  const C = comp('iso'), live = hasData('iso'), n = Object.keys(C.controls).length;
  setViewPill('iso', live, live ? n + ' of 93 assessed' : 'Reference data');
  const rs = $('#soaRes'); if (rs && !rs.dataset.sl) { rs.dataset.sl = 1; ['Partial', 'Planned', 'Gap'].forEach(x => rs.insertAdjacentHTML('beforeend', `<option>${x}</option>`)); }
  if (C.meta.length) $('#certKv').innerHTML = C.meta.map(r => `<dt>${h(r[0])}</dt><dd>${h(r[1])}</dd>`).join('');
  headBtn('certKv', 'slIsoMeta', '<i class="ph ph-gear"></i>' + (can('compliance') ? 'Edit details' : 'Details'));
  const mb = $('#slIsoMeta'); if (mb) mb.onclick = () => metaDrawer('iso', C.meta.length ? C.meta : kvRows('certKv'));
  const isNC = x => ['nc_major', 'nc_minor', 'issue', 'exception'].includes(x.type);
  if (C.issues.length) {
    const cnt = t => C.issues.filter(x => x.type === t).length;
    $('#isoStats').innerHTML = [['Major NCs', cnt('nc_major'), cnt('nc_major') ? 'bad' : 'ok'], ['Minor NCs', cnt('nc_minor'), cnt('nc_minor') ? 'warn' : 'ok'], ['OFIs', cnt('ofi'), 'info'], ['Open issues', C.issues.filter(x => x.st !== 'closed').length, 'warn']].map(s => `<div><small>${s[0]}</small><b class="${s[2]}-t">${s[1]}</b></div>`).join('');
    const nc = C.issues.filter(isNC), ofi = C.issues.filter(x => x.type === 'ofi');
    $('#ncTbl').innerHTML = TB(['NC', 'Clause / control', 'Finding', 'Root cause', 'Corrective action', 'Owner', 'Status', '#Evidence'], nc.map(x => `<tr class="click" data-sl-issue="iso|${x.id}"><td class="mono">${h(x.ref)}</td><td class="mono">${x.ctl ? 'A.' + h(x.ctl) : '—'}</td><td style="white-space:normal;min-width:200px"><b style="font-size:12.5px">${h(x.t)}</b><div class="faint" style="font-size:11px">${h(x.typeLabel)}</div></td><td class="muted" style="white-space:normal">${h(x.cause || '—')}</td><td class="muted" style="white-space:normal">${h(x.action || '—')}</td><td>${ownerKey(x.own) ? who(ownerKey(x.own), 1) : '—'}</td><td><span class="chip ${x.st === 'closed' ? 'ok' : 'warn'}">${x.st === 'closed' ? 'Closed ' + h(x.closed) : x.st.replace('_', ' ')}</span></td><td class="num">${x.ctl ? (C.evidence[x.ctl] || []).length : 0}</td></tr>`)) || '';
    if (!nc.length) $('#ncTbl').innerHTML = '<tbody>' + empty(8, 'No nonconformities raised') + '</tbody>';
    const chip = $('#ncTbl').closest('.card').querySelector('.chead .chip'); if (chip) { const cl = nc.filter(x => x.st === 'closed').length; chip.className = 'chip ' + (cl === nc.length ? 'ok' : 'warn'); chip.textContent = cl + ' / ' + nc.length + ' closed'; }
    $('#ofiTbl').innerHTML = TB(['OFI', 'Control', 'Observation', 'Status'], ofi.map(x => `<tr class="click" data-sl-issue="iso|${x.id}"><td class="mono">${h(x.ref)}</td><td class="mono">${x.ctl ? 'A.' + h(x.ctl) : '—'}</td><td style="white-space:normal">${h(x.t)}</td><td><span class="chip ${x.st === 'closed' ? 'ok' : 'info'}">${x.st === 'closed' ? 'Done' : x.st.replace('_', ' ')}</span></td></tr>`)) || '';
    if (!ofi.length) $('#ofiTbl').innerHTML = '<tbody>' + empty(4, 'No improvements recorded') + '</tbody>';
  }
  headBtn('ncTbl', 'slIsoNew', '<i class="ph ph-plus"></i>Raise issue');
  const nb = $('#slIsoNew'); if (nb) nb.onclick = () => can('compliance') ? issueDrawer('iso', null, '') : toast('View only', 'ph-lock-simple', 'var(--rf-warn)', 'Ask the console owner for “' + RIGHT.compliance + '”');
  const p = $('#v-iso .vhead p'); if (p && !p.dataset.sl) { p.dataset.sl = 1; p.insertAdjacentHTML('beforeend', ' <b>Click any control to assess it, attach evidence or raise an issue.</b>'); }
});

/* ---------- SOC 2 view ---------- */
renderCtl = function () {
  const st = $('#ctlSt').value, q = $('#ctlQ').value.toLowerCase(); const L = CTL.filter(c => (!ctlFilter || c.c === ctlFilter) && (!st || c.st === st) && (!q || (c.id + c.d).toLowerCase().includes(q)));
  $('#ctlFilterLbl').innerHTML = ctlFilter ? `${ctlFilter} · <button class="link" id="clrTsc">clear</button>` : 'All criteria';
  $('#ctlTbl').innerHTML = TB(['Control', 'Description', 'Frequency', 'Test', '#Population', '#Sample', 'Result', 'Owner'], L.map(c => `<tr class="click" data-sl-soc="${CTL.indexOf(c)}" title="${h(c.note)}"><td class="mono"><b>${h(c.id)}</b></td><td style="white-space:normal;min-width:260px">${h(c.d)}${c.edited ? ' <span class="chip ok" style="height:18px;font-size:10px">Assessed</span>' : ''}${c.note ? `<div class="faint" style="font-size:11px">${h(c.note)}</div>` : ''}</td><td>${c.f}</td><td class="muted">${c.test}</td><td class="num">${c.pop}</td><td class="num">${c.sample}</td><td><span class="chip ${c.st === 'No exceptions' ? 'ok' : c.st === 'Exception' ? 'warn' : c.st === 'In testing' ? 'info' : 'grey'}">${c.st}</span></td><td>${who(c.own, 1)}</td></tr>`));
};
wrapBuild('soc2', () => {
  const C = comp('soc2'), live = hasData('soc2');
  setViewPill('soc2', live, live ? Object.keys(C.controls).length + ' of ' + CTL.length + ' assessed' : 'Reference data');
  if (C.meta.length) $('#socKv').innerHTML = C.meta.map(r => `<dt>${h(r[0])}</dt><dd>${h(r[1])}</dd>`).join('');
  headBtn('socKv', 'slSocMeta', '<i class="ph ph-gear"></i>' + (can('compliance') ? 'Edit details' : 'Details'));
  const mb = $('#slSocMeta'); if (mb) mb.onclick = () => metaDrawer('soc2', C.meta.length ? C.meta : kvRows('socKv'));
  if (Object.keys(C.controls).length) $('#socExc').innerHTML = CTL.filter(c => c.st === 'Exception').map(c => `<div class="exc click" data-sl-soc="${CTL.indexOf(c)}"><div style="display:flex;gap:8px;align-items:center"><span class="mono"><b>${h(c.id)}</b></span><span class="chip warn">Exception</span><span class="faint" style="margin-left:auto;font-size:11px">Owner ${h(P[c.own].n)}</span></div><b style="font-size:12.8px;display:block;margin-top:4px">${h(c.d)}</b><p class="muted" style="margin:4px 0 0;font-size:12.5px">${h(c.note || 'No note yet')}</p></div>`).join('') || '<div class="faint" style="padding:10px">No exceptions.</div>';
  const req = C.issues.filter(x => x.type === 'request');
  if (req.length) {
    $('#pbcN').textContent = req.filter(x => x.st !== 'closed').length + ' open';
    $('#socPbc').innerHTML = TB(['ID', 'Request', 'Owner', 'Due', 'Status'], req.map(x => `<tr class="click" data-sl-issue="soc2|${x.id}"><td class="mono">${h(x.ref)}</td><td style="white-space:normal;min-width:180px">${h(x.t)}</td><td>${ownerKey(x.own) ? who(ownerKey(x.own), 1) : '—'}</td><td class="mono">${x.due ? fdate(x.due) : '—'}</td><td><span class="chip ${x.st === 'closed' ? 'ok' : x.st === 'open' ? 'warn' : 'info'}">${x.st === 'closed' ? 'Done' : x.st.replace('_', ' ')}</span></td></tr>`));
  }
  headBtn('socPbc', 'slSocNew', '<i class="ph ph-plus"></i>Add request');
  const nb = $('#slSocNew');
  if (nb) nb.onclick = () => { if (!can('compliance')) return toast('View only', 'ph-lock-simple', 'var(--rf-warn)', 'Ask the console owner for “' + RIGHT.compliance + '”'); issueDrawer('soc2', null, ''); const ty = $('#slIsTy'); if (ty) ty.value = 'request'; };
  const p = $('#v-soc2 .vhead p'); if (p && !p.dataset.sl) { p.dataset.sl = 1; p.insertAdjacentHTML('beforeend', ' <b>Click any control to record its result, evidence or an exception.</b>'); }
});

/* ---------- Remediation: the register's issues ---------- */
const _findDrawer = findDrawer;
findDrawer = function (id) { const f = FIND.find(x => x.id === id); if (f && f._issue) return issueDrawer(f._fw, f._issue); return _findDrawer(id); };
wrapBuild('remediation', () => {
  const live = FIND.some(f => f._issue);
  setViewPill('remediation', live, live ? 'From ISO 27001 + SOC 2 issues' : 'Reference data');
  const nb = $('#v-remediation .vhead > .btn'); if (nb) { nb.classList.remove('rw'); nb.innerHTML = '<i class="ph ph-plus"></i>Raise issue'; nb.onclick = () => can('compliance') ? issueDrawer('iso', null, '') : toast('View only', 'ph-lock-simple', 'var(--rf-warn)', 'Ask the console owner for “' + RIGHT.compliance + '”'); }
  if (!live) return;
  const h2 = $('#v-remediation .vhead h2'); if (h2) h2.textContent = 'Remediation Tracker — compliance issues';
  const p = $('#v-remediation .vhead p'); if (p) p.textContent = 'Every nonconformity, improvement, exception and issue raised on ISO 27001 and SOC 2 controls: owner, due date, status and evidence.';
  const n = FIND.length, c = s => FIND.filter(f => f.st === s).length;
  $('#remPipe').innerHTML = [['Raised', n + ' issues', 'ok'], ['Owned', FIND.filter(f => f._issue.own).length + ' with an owner', 'ok'], ['In progress', c('In progress') + ' in progress', 'run'], ['Open', c('Open') + ' open', 'wait'], ['Evidence', FIND.reduce((a, f) => a + f.ev, 0) + ' items', 'wait'], ['Closed', c('Closed') + ' closed', c('Closed') === n ? 'ok' : 'wait']].map(s => `<div class="st ${s[2] === 'ok' ? '' : s[2]}"><span class="c"><i class="ph${s[2] === 'ok' ? '-bold ph-check' : s[2] === 'run' ? ' ph-circle-notch' : ' ph-circle-dashed'}"></i></span><b>${s[0]}</b><small>${s[1]}</small></div>`).join('');
  // burn-down: open issues at the end of each of the last 8 weeks
  const weeks = Array.from({ length: 8 }, (_, i) => { const d = new Date(); d.setDate(d.getDate() - (7 - i) * 7); return d; });
  const open = weeks.map(w => { const ds = w.toISOString().slice(0, 10); return FIND.filter(f => f._issue.cd <= ds && (!f._issue.xd || f._issue.xd > ds)).length; });
  areaChart('burn', { left: 28, labels: weeks.map(w => w.toLocaleDateString('en-GB', { day: '2-digit', month: 'short' })), ymax: Math.max(2, ...open) * 1.2, series: [{ n: 'Open issues', c: 'var(--rf-accent)', data: open }] });
});

/* delegated clicks for the editing drawers */
document.addEventListener('click', e => {
  const t = e.target;
  const is = t.closest && t.closest('[data-sl-issue]');
  if (is) { const [fw, id] = is.dataset.slIssue.split('|'); const x = comp(fw).issues.find(i => String(i.id) === id); if (x) issueDrawer(fw, x); return; }
  const ni = t.closest && t.closest('[data-sl-newissue]');
  if (ni) { const [fw, ctl] = ni.dataset.slNewissue.split('|'); issueDrawer(fw, null, ctl); return; }
  const sc = t.closest && t.closest('[data-sl-soc]');
  if (sc) { const c = CTL[+sc.dataset.slSoc]; if (c) controlDrawer('soc2', c.id, c.d, c.c + ' · ' + c.f + ' · ' + c.test, socKeyOf(c._ref ? c._ref.st : c.st)); }
});

/* ---------- MANUAL DATA ---------- */
TITLES.manual = 'Manual data';
TITLES.billing = 'Billing & Pricing';
function manualInput(r) {
  const v = r.manual !== null && r.manual !== undefined ? r.manual : '';
  if (r.type === 'enum') return `<select class="sl-in" data-man-v="${r.k}"${dis('overrides')}>${r.opts.map(o => `<option${o === v ? ' selected' : ''}>${h(o)}</option>`).join('')}</select>`;
  return `<input class="sl-in" data-man-v="${r.k}" value="${h(v)}" type="${r.type === 'date' ? 'date' : 'text'}" ${r.type === 'num' ? 'inputmode="decimal"' : ''} placeholder="${r.type === 'num' ? 'number' : ''}" style="width:${r.type === 'text' ? 180 : 110}px"${dis('overrides')}>${r.unit && r.type === 'num' ? ' <span class="faint">' + h(r.unit) + '</span>' : ''}`;
}
function renderManual() {
  const R = D.manual || [], g = $('#manGroup').value, q = ($('#manQ').value || '').toLowerCase();
  const groups = [...new Set(R.map(r => r.group))];
  if ($('#manGroup').options.length <= 1) $('#manGroup').insertAdjacentHTML('beforeend', groups.map(x => `<option>${h(x)}</option>`).join(''));
  const on = R.filter(r => r.manual !== null && r.manual !== undefined);
  $('#manKpis').innerHTML = [['Figures', R.length, 'ph-table', 'var(--rf-accent)', groups.length + ' groups'], ['On manual', on.length, 'ph-hand', 'var(--rf-warn)', on.length ? 'override the measurement' : 'all automatic'],
    ['Components forced', on.filter(r => r.group === 'Components').length, 'ph-stack', 'var(--rf-bad)', 'status or uptime'], ['Your right', can('overrides') ? 'Edit' : 'View only', can('overrides') ? 'ph-lock-key-open' : 'ph-lock-simple', can('overrides') ? 'var(--rf-ok)' : 'var(--rf-faint)', RIGHT.overrides]]
    .map(k => `<div class="card"><div class="kpi" style="cursor:default"><div class="lbl" style="color:${k[3]}"><i class="ph ${k[2]}"></i>${k[0]}</div><div class="val">${k[1]}<small>${k[4]}</small></div></div></div>`).join('');
  const L = R.filter(r => (!g || r.group === g) && (!q || (r.label + ' ' + r.k + ' ' + r.group).toLowerCase().includes(q)));
  $('#manSub').textContent = `${L.length} of ${R.length}`;
  $('#manRights').textContent = can('overrides') ? 'You can switch figures' : 'View only';
  $('#manTbl').innerHTML = TB(['Figure', 'Group', 'Measured (Auto)', 'Source', 'Manual value', '', 'Changed'], L.map(r => {
    const man = r.manual !== null && r.manual !== undefined;
    return `<tr data-man="${r.k}"><td style="white-space:normal;min-width:200px"><b style="font-size:12.8px">${h(r.label)}</b><div class="faint" style="font-size:11px">${h(r.hint)}</div></td><td class="muted">${h(r.group)}</td><td class="mono" style="font-size:12px">${h(String(r.auto))}</td>
      <td><div class="seg sl-seg"><button class="${man ? '' : 'on'}" data-man-mode="auto"${dis('overrides')}>Auto</button><button class="${man ? 'on' : ''}" data-man-mode="manual"${dis('overrides')}>Manual</button></div></td>
      <td>${manualInput(r)}</td><td>${can('overrides') ? `<button class="btn sm primary" data-man-save="${r.k}">Save</button>` : ''}</td><td class="faint" style="font-size:11.5px">${man ? h(r.by) + '<br>' + h(r.at) : '—'}</td></tr>`;
  })) || '';
  const tag = $('#manTag'); if (tag) tag.textContent = on.length ? on.length + ' manual' : 'Auto';
  if (!can('overrides') && !$('#v-manual .sl-ro')) $('#manTbl').closest('.card').insertAdjacentHTML('beforebegin', roNote('overrides'));
}
async function manSave(k, mode) {
  const r = (D.manual || []).find(x => x.k === k); if (!r) return;
  let j;
  if (mode === 'auto') { if (r.manual === null || r.manual === undefined) return; j = await post(INFRA, { op: 'ovr_clear', key: k }); }
  else { const el = $(`[data-man-v="${k}"]`); j = await post(INFRA, { op: 'ovr_save', key: k, value: el ? el.value : '', note: 'Shield console · Manual data' }); }
  if (j.success) { busy = false; await pull(false); renderManual(); }
}
BUILD.manual = () => {
  renderManual();
  $('#manGroup').onchange = renderManual; $('#manQ').oninput = renderManual;
  $('#manTbl').onclick = e => {
    const m = e.target.closest('[data-man-mode]'), s = e.target.closest('[data-man-save]');
    if (m && !m.disabled) { const k = m.closest('tr').dataset.man; if (m.dataset.manMode === 'auto') manSave(k, 'auto'); else { m.parentElement.querySelectorAll('button').forEach(b => b.classList.toggle('on', b === m)); const el = $(`[data-man-v="${k}"]`); el && el.focus(); } }
    if (s) manSave(s.dataset.manSave, 'manual');
  };
};

/* ---------- BILLING & PRICING ---------- */
const money = (v, c) => (c || 'USD') + ' ' + (+v || 0).toLocaleString('en-GB', { minimumFractionDigits: 2, maximumFractionDigits: v && Math.abs(v) < 1 ? 4 : 2 });
function renderBilling() {
  const B = D.billing || { channels: [], fixed: [], totals: {}, daily: {}, labels: [] }, cur = B.currency || 'USD';
  const msgM = B.channels.reduce((a, c) => a + c.spend, 0), msgP = B.channels.reduce((a, c) => a + c.proj, 0);
  const fixedM = B.fixed.filter(f => f.cur === cur).reduce((a, f) => a + f.monthly, 0);
  const others = Object.entries(B.totals || {}).filter(([c]) => c !== cur);
  const fixedOther = [...new Set(B.fixed.filter(f => f.cur !== cur).map(f => f.cur))].map(c => money(B.fixed.filter(f => f.cur === c).reduce((a, f) => a + f.monthly, 0), c) + ' / month');
  const daily = (B.labels || []).map((_, i) => ['sms', 'whatsapp', 'email', 'fixed'].reduce((a, k) => a + ((B.daily[k] || [])[i] || 0), 0));
  $('#billKpis').innerHTML = real([
    kpi({ l: 'Spend this month', ic: 'ph-coins', v: money((B.totals || {})[cur] || 0, cur), s: others.length ? '+ ' + others.map(([c, v]) => money(v, c)).join(' + ') : 'so far', d: safe(daily), c: 'var(--rf-c-sky)', dl: 'messages + fixed', di: 'ph-plus', dn: 'month to date' }),
    kpi({ l: 'Projected month end', ic: 'ph-chart-line', v: money(msgP + fixedM, cur), d: safe(daily.map((v, i) => v * (i + 1))), c: 'var(--rf-warn)', dl: money(msgP, cur), di: 'ph-chat-text', dn: 'messages at this pace' }),
    kpi({ l: 'Messages this month', ic: 'ph-paper-plane-tilt', v: money(msgM, cur), s: fmt(B.channels.reduce((a, c) => a + c.sent, 0)) + ' sent', d: safe((B.daily.sms || []).map((v, i) => v + (B.daily.whatsapp[i] || 0) + (B.daily.email[i] || 0))), c: 'var(--rf-ok)', dl: B.channels.filter(c => !c.rate).length ? B.channels.filter(c => !c.rate).length + ' without a price' : 'all priced', di: B.channels.filter(c => !c.rate).length ? 'ph-warning' : 'ph-check', dc: B.channels.filter(c => !c.rate).length ? 'var(--rf-warn)' : 'var(--rf-ok)', dn: '' }),
    kpi({ l: 'Fixed resources', ic: 'ph-hard-drives', v: money(fixedM, cur) , s: '/ month' + (fixedOther.length ? ' · + ' + fixedOther.join(' + ') : ''), d: safe(B.daily.fixed), c: 'var(--rf-bad)', dl: B.fixed.length + ' resources', di: 'ph-stack', dn: 'servers, backups, staging…' })
  ].join(''));
  $('#billRights').textContent = can('billing') ? 'You can set prices' : 'View only';
  areaChart('billChart', { real: 1, left: 44, labels: B.labels, ymax: Math.max(0.01, ...daily) * 1.2, fy: v => v < 10 ? v.toFixed(2) : Math.round(v), fv: v => money(v, cur), series: [{ n: 'SMS', c: 'var(--rf-c-sky)', data: (B.daily.sms || []).length ? B.daily.sms : [0, 0] }, { n: 'WhatsApp', c: 'var(--rf-ok)', data: B.daily.whatsapp || [0, 0] }, { n: 'E-mail', c: 'var(--rf-c-peri)', data: B.daily.email || [0, 0] }, { n: 'Fixed (' + cur + ')', c: 'var(--rf-warn)', data: B.daily.fixed || [0, 0] }] });
  const icon = { sms: 'ph-chat-text', whatsapp: 'ph-whatsapp-logo', email: 'ph-envelope-simple' };
  $('#billMsg').innerHTML = TB(['Resource', 'Price (' + cur + ')', 'Unit', '#Sent this month', '#Billable units', '#Spend', '#Projected', 'Price history'], B.channels.map(c => `<tr><td><div class="svc"><span class="ic"><i class="ph ${icon[c.ch] || 'ph-chat-text'}"></i></span><b>${h(c.n)}</b></div></td>
    <td><input class="sl-in" data-rate="${c.ch}" value="${c.rate}" inputmode="decimal" style="width:96px"${dis('billing')}>${can('billing') ? ` <button class="btn sm primary" data-rate-save="${c.ch}">Save</button>` : ''}</td><td class="muted">${h(c.unit)}</td><td class="num">${fmt(c.sent)}</td><td class="num">${fmt(c.units)}</td><td class="num"><b>${money(c.spend, cur)}</b></td><td class="num">${money(c.proj, cur)}</td>
    <td class="faint" style="font-size:11px">${c.hist.map(x => h(String(x.rate)) + ' from ' + fdate(x.from)).join('<br>') || (c.rate ? '' : '<span class="warn-t">no price yet</span>')}</td></tr>`));
  const freq = { monthly: 'Monthly', yearly: 'Yearly', weekly: 'Weekly', daily: 'Daily', once: 'One-off' };
  const row = f => `<tr data-cost="${f.id || ''}"><td><input class="sl-in" data-f="name" value="${h(f.n || '')}" list="slResList" maxlength="120" style="width:170px"${dis('billing')}></td>
    <td><input class="sl-in" data-f="amount" value="${f.amt !== undefined ? f.amt : ''}" inputmode="decimal" style="width:100px"${dis('billing')}></td>
    <td><select class="sl-in" data-f="currency"${dis('billing')}>${['GHS', 'USD'].map(c => `<option${c === (f.cur || cur) ? ' selected' : ''}>${c}</option>`).join('')}</select></td>
    <td><select class="sl-in" data-f="freq"${dis('billing')}>${optList(freq, f.freq || 'monthly')}</select></td><td class="num">${f.id ? money(f.monthly, f.cur) : '—'}</td><td class="num">${f.id ? money(f.mtd, f.cur) : '—'}</td><td class="faint" style="font-size:11px">${h(f.updated || '')}</td>
    <td style="white-space:nowrap">${can('billing') ? `<button class="btn sm primary" data-cost-save>Save</button>${f.id ? ' <button class="btn sm danger" data-cost-del>Remove</button>' : ''}` : ''}</td></tr>`;
  $('#billFixed').innerHTML = `<thead><tr><th>Resource</th><th>Price</th><th>Currency</th><th>Billed</th><th class="num">Per month</th><th class="num">This month</th><th>Updated</th><th></th></tr></thead><tbody>${B.fixed.map(row).join('') || (can('billing') ? '' : empty(8, 'No fixed resources priced yet'))}${can('billing') && !B.fixed.length ? (B.templates || []).slice(0, 3).map(n => row({ n })).join('') : ''}</tbody>`
    + `<datalist id="slResList">${(B.templates || []).map(n => `<option value="${h(n)}">`).join('')}</datalist>`;
  const parts = B.channels.map(c => ({ n: c.n, v: c.spend, c: { sms: 'var(--rf-c-sky)', whatsapp: 'var(--rf-ok)', email: 'var(--rf-c-peri)' }[c.ch] })).concat(B.fixed.filter(f => f.cur === cur).map((f, i) => ({ n: f.n, v: f.mtd, c: ['var(--rf-warn)', 'var(--rf-bad)', 'var(--emergent)', 'var(--rf-c-teal)', 'var(--rf-c-amber)'][i % 5] }))).filter(x => x.v > 0);
  const tot = parts.reduce((a, x) => a + x.v, 0);
  $('#billDonut').innerHTML = donut(tot ? parts.map(x => ({ n: x.n, v: Math.max(0.5, x.v / tot * 100), c: x.c })) : [{ n: 'Nothing yet', v: 100, c: 'var(--rf-line)' }], 124, 18, `<text x="62" y="58" text-anchor="middle" style="fill:var(--rf-faint);font-size:10px">${h(cur)}</text><text x="62" y="76" text-anchor="middle" style="fill:var(--rf-text);font-family:Sora;font-weight:600;font-size:14px">${tot >= 1000 ? (tot / 1000).toFixed(1) + 'k' : tot.toFixed(tot < 10 ? 2 : 0)}</text>`);
  $('#billLegend').innerHTML = parts.map(x => `<span><span class="sq" style="background:${x.c}"></span>${h(x.n)}<b>${tot ? Math.round(x.v / tot * 100) : 0}%</b></span>`).join('') || '<span class="faint">No spend recorded this month yet.</span>';
  $('#billHow').innerHTML = [['ph-chat-text', 'Messages: sent (not failed) messages this month × the price in force on the day they were sent. The same prices drive Message costs.'],
    ['ph-hard-drives', 'Fixed resources: the monthly equivalent (yearly ÷ 12, weekly × 52 ÷ 12) spread over the days of the month. These are Operating costs lines in the Servers group.'],
    ['ph-calendar', 'Projected: message spend so far scaled to the whole month, plus the fixed resources.'],
    ['ph-coins', 'Amounts stay in their own currency; nothing is converted.']].concat(B.serverOverride ? [['ph-hand', `Manual data sets the monthly server cost to ${money(B.serverOverride.amt, B.serverOverride.cur)}; the infrastructure pages show that figure.`]] : [])
    .map(r => `<div class="heal"><i class="ph ${r[0]}"></i><span style="font-size:12.5px">${r[1]}</span></div>`).join('');
  if (!can('billing') && !$('#v-billing .sl-ro')) $('#billKpis').insertAdjacentHTML('afterend', roNote('billing'));
}
BUILD.billing = () => {
  renderBilling();
  $('#billAdd').onclick = () => { if (!can('billing')) return toast('View only', 'ph-lock-simple', 'var(--rf-warn)', 'Ask the console owner for “' + RIGHT.billing + '”'); const tb = $('#billFixed tbody'); tb.insertAdjacentHTML('beforeend', `<tr data-cost=""><td><input class="sl-in" data-f="name" list="slResList" maxlength="120" style="width:200px" placeholder="e.g. Staging server"></td><td><input class="sl-in" data-f="amount" inputmode="decimal" style="width:100px"></td><td><select class="sl-in" data-f="currency"><option>GHS</option><option>USD</option></select></td><td><select class="sl-in" data-f="freq">${optList({ monthly: 'Monthly', yearly: 'Yearly', weekly: 'Weekly', daily: 'Daily', once: 'One-off' }, 'monthly')}</select></td><td class="num">—</td><td class="num">—</td><td></td><td><button class="btn sm primary" data-cost-save>Save</button></td></tr>`); tb.lastElementChild.querySelector('input').focus(); };
  $('#v-billing').onclick = async e => {
    const rs = e.target.closest('[data-rate-save]');
    if (rs) { const ch = rs.dataset.rateSave; const j = await post(SHIELD, { op: 'rate_save', channel: ch, rate: $(`[data-rate="${ch}"]`).value }); if (j.success && j.billing) { D.billing = j.billing; renderBilling(); } return; }
    const cs = e.target.closest('[data-cost-save]'), cd = e.target.closest('[data-cost-del]');
    if (cs || cd) {
      const tr = (cs || cd).closest('tr'), v = f => (tr.querySelector(`[data-f="${f}"]`) || {}).value || '';
      if (cd && !confirm('Remove ' + v('name') + ' from the billable resources? (Operating costs keeps the history.)')) return;
      const j = await post(SHIELD, cd ? { op: 'cost_delete', cost_id: tr.dataset.cost } : { op: 'cost_save', cost_id: tr.dataset.cost, name: v('name'), amount: v('amount'), currency: v('currency'), freq: v('freq') });
      if (j.success && j.billing) { D.billing = j.billing; renderBilling(); }
    }
  };
};

/* refresh the editable views when the full poll brings new data (other administrators' changes) */
let lastComp = '';
window.slEditRefresh = function () {
  const sig = JSON.stringify(D.compliance || {});
  if (sig !== lastComp) { lastComp = sig; ['iso', 'soc2', 'remediation'].forEach(v => { if (built[v]) BUILD[v](); }); }
  if (built.manual && !document.activeElement.closest('#v-manual')) renderManual();
  if (built.billing && !document.activeElement.closest('#v-billing')) renderBilling();
};

/* ---------- account menu: the signed-in administrator, no demo role switching ---------- */
$('#userBtn').onclick = () => {
  const d = $('#userDD');
  d.innerHTML = `<div class="ddh">Signed in</div><div class="opt" data-go="account"><div class="avatar sm" style="background:${D.me.c}">${h(D.me.ini)}</div><div><b>${h(D.me.name)}</b><small>${h(D.me.role)}</small></div></div>`
    + `<div class="ddh">Your rights in this console</div>` + Object.entries(RIGHT).map(([k, v]) => `<div class="opt" style="cursor:default"><i class="ph ${can(k) ? 'ph-lock-key-open ok-t' : 'ph-lock-simple faint'}"></i><div><b>${h(v)}</b><small>${can(k) ? 'Can edit' : 'View only'}</small></div></div>`).join('')
    + `<div class="opt" onclick="location.href='index.php'"><i class="ph ph-arrow-u-up-left"></i><div><b>Back to ${h(D.company || 'Swift Lane')}</b><small>Leave the developer console</small></div></div><div class="opt" onclick="location.href='logout.php'"><i class="ph ph-sign-out"></i><div><b>Sign out</b><small>End this session</small></div></div>`;
  d.classList.toggle('on');
};


/* ===================== LIVE POLLING ===================== */
const flash = sel => { const r = $(sel); if (r) { r.classList.remove('flash'); void r.offsetWidth; r.classList.add('flash'); } };
function tweenKpis(root) {
  // animate the new values in, the same way the design animates its own ticks
  $$(root + ' .kpi[data-real] .val>span').forEach(sp => { sp._cu = 0; const p = parseNum(sp.textContent); if (p && p.v) { sp._cu = 0; tween(sp, p, p.v * 0.96, p.v, 700); } });
}
function rerender(full) {
  chrome();
  if (built.overview) { ovKpis(); ovTables(); renderMiniLog(); if (full) { ovCharts(); buildArch(); ovSecurity(); } }
  if (built.money) BUILD.money();
  if (built.incidents) renderQueue();
  if (built.services && full) BUILD.services();
  if (built.gateways && full) renderGw();
  if (full) ['identity', 'changes', 'metrics', 'apikeys', 'ai', 'comms', 'management'].forEach(v => { if (built[v]) BUILD[v](); });
  if (full && typeof window.slEditRefresh === 'function') window.slEditRefresh();
  const on = $('.view.on'); if (on) animateIn(on);
}
let busy = false, fails = 0;
async function pull(light) {
  if (busy || document.hidden) return; busy = true;
  try {
    const r = await fetch(AJAX + '?op=live' + (light ? '&light=1' : ''), { credentials: 'same-origin', headers: { Accept: 'application/json' } });
    if (r.status === 401 || r.status === 423) { toast('Console session ended', 'ph-lock-key', 'var(--rf-warn)', 'Sign in again to keep the live view'); stop(); return; }
    const j = await r.json(); if (!j.success) throw new Error(j.message || 'error');
    const prevTop = EVENTS[0] && EVENTS[0].id, prevAlerts = ALERTS.length;
    const logs = j.data.logs; delete j.data.logs;
    D = Object.assign(D, j.data); window.SL = D;
    applyData(!light);
    if (logs) { const n = applyLogs(logs, true); if (n) onNewLogs(n); }
    rerender(!light);
    if (EVENTS[0] && EVENTS[0].id !== prevTop) { flash('#ovMoney tbody tr'); flash('#mmTable tbody tr'); const e = EVENTS[0]; if (e.risk > 80) toast('High-risk: ' + e.a.k, 'ph-warning-octagon', 'var(--rf-bad)', e.actor + ' · ' + ghs(e.amt || 0) + ' · ' + e.approval); }
    if (ALERTS.length > prevAlerts) { const a = ALERTS[0]; toast('New alert: ' + a.t, 'ph-siren', 'var(--rf-bad)', a.sev + ' · ' + a.s); }
    setPill(true); fails = 0;
  } catch (e) { fails++; if (fails > 2) setPill(false); }
  finally { busy = false; }
}
async function tail() {
  if (document.hidden || !lastTs) return;
  try {
    const r = await fetch(AJAX + '?op=tail&since=' + encodeURIComponent(lastTs), { credentials: 'same-origin' });
    const j = await r.json(); if (!j.success) return;
    const n = applyLogs(j.rows, true); if (n) onNewLogs(n);
    upd = 0;
  } catch (e) { /* next tick */ }
}
function onNewLogs(n) {
  LOGS.slice(0, n).forEach(x => x.fresh = 1);
  if ($('#v-overview.on')) { renderMiniLog(); const f = $('#miniLog').firstElementChild; if (f) { f.classList.add('flash'); } }
  if (liveTail && $('#v-logs.on')) renderLogs();
  const err = LOGS.slice(0, n).find(x => x.lv === 'ERROR');
  if (err) toast('Error logged · ' + err.s, 'ph-warning', 'var(--rf-bad)', err.m.slice(0, 90));
}
function setPill(ok) {
  const p = $('#slLivePill'); if (!p) return;
  p.classList.toggle('sl-stale', !ok);
  p.innerHTML = ok ? '<i class="ph ph-broadcast"></i>Live · ' + (D.at || '') : '<i class="ph ph-warning"></i>Reconnecting…';
}
const timers = [];
function stop() { timers.forEach(clearInterval); }
function start() {
  timers.push(setInterval(tail, 4000), setInterval(() => pull(true), 10000), setInterval(() => pull(false), 60000));
  document.addEventListener('visibilitychange', () => { if (!document.hidden) pull(false); });
}

/* ===================== BOOT ===================== */
applyData(true);
chrome();
if (typeof slStart === 'function') slStart();
setPill(true);
start();
})();
