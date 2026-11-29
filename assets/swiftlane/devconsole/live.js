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
['compliance', 'iso', 'soc2', 'remediation', 'wallets', 'pos', 'infra', 'settings'].forEach(v => wrapBuild(v, () => markView(v, false)));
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

/* ---------- user menu: real account links in front of the demo role switcher ---------- */
const _user = $('#userBtn').onclick;
$('#userBtn').onclick = (ev) => {
  _user && _user(ev);
  const d = $('#userDD');
  d.insertAdjacentHTML('afterbegin', `<div class="ddh">Signed in</div><div class="opt" onclick="location.href='index.php'"><div class="avatar sm" style="background:${D.me.c}">${h(D.me.ini)}</div><div><b>${h(D.me.name)}</b><small>${h(D.me.role)}</small></div></div><div class="opt" onclick="location.href='index.php'"><i class="ph ph-arrow-u-up-left"></i><div><b>Back to ${h(D.company || 'Swift Lane')}</b><small>Leave the developer console</small></div></div><div class="opt" onclick="location.href='logout.php'"><i class="ph ph-sign-out"></i><div><b>Sign out</b><small>End this session</small></div></div>`);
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
