/* =====================================================================
   Swift Lane Shield: the developer console (views/sl/pages/DevConsole.php).
   Every view is drawn from window.SL, the data of this installation
   (views/sl/data/dev_console.php + dev_shield_data.php). Nothing is
   invented: a source with no rows shows as empty.
     every  5 s  op=tail   new log rows (Logs Explorer, overview)
     every 60 s  op=live   everything else
   Writes: ajax/sl/dev_shield_ajax.php (ISO register, evidence, issues,
   certificate details, prices) and ajax/sl/dev_infra_ajax.php (manual
   figures). Rights come from Developer access (D.can).
   ===================================================================== */
(() => {
'use strict';
let D = window.SL;
if (!D) return;
const AJAX = window.SL_AJAX || 'ajax/sl/dev_console_ajax.php';
const SHIELD = AJAX.replace('dev_console_ajax.php', 'dev_shield_ajax.php');
const INFRA = AJAX.replace('dev_console_ajax.php', 'dev_infra_ajax.php');
const CSRF = (document.querySelector('meta[name="csrf-token"]') || {}).content || '';
const VIEWS = window.SL_VIEWS || {};

/* ---------- helpers ---------- */
const $ = (s, r = document) => r.querySelector(s), $$ = (s, r = document) => [...r.querySelectorAll(s)];
const h = s => String(s === null || s === undefined ? '' : s).replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
const num = v => (v === null || v === undefined || v === '' || isNaN(v)) ? null : +v;
const fx = (v, dec = 0) => num(v) === null ? '—' : (+v).toLocaleString('en-GB', { minimumFractionDigits: dec, maximumFractionDigits: dec });
const ghs = v => 'GHS ' + fx(v || 0, 2);
const short = v => v >= 1e6 ? (v / 1e6).toFixed(2) + 'M' : v >= 1e4 ? (v / 1e3).toFixed(1) + 'k' : fx(v, v < 10 && v % 1 ? 2 : 0);
const pad = n => String(n).padStart(2, '0');
const stChip = s => s === 'ok' ? 'ok' : s === 'warn' ? 'warn' : s === 'bad' ? 'bad' : 'grey';
const stName = s => s === 'ok' ? 'Operational' : s === 'warn' ? 'Degraded' : s === 'bad' ? 'Down' : 'Not set up';
const stColor = s => s === 'ok' ? 'var(--rf-ok)' : s === 'warn' ? 'var(--rf-warn)' : s === 'bad' ? 'var(--rf-bad)' : 'var(--rf-faint)';
const TB = (head, rows) => `<thead><tr>${head.map(x => `<th${x.startsWith('#') ? ' class="num"' : ''}>${x.replace(/^#/, '')}</th>`).join('')}</tr></thead><tbody>${rows.join('')}</tbody>`;
const empty = (cols, msg) => `<tr><td colspan="${cols}" class="muted" style="text-align:center;padding:24px">${msg}</td></tr>`;
const emptyBox = msg => `<div class="muted sl-empty">${msg}</div>`;
const can = k => !!(D.can && D.can[k]);
const RIGHT = { compliance: 'Shield: edit compliance', overrides: 'Infrastructure overrides', billing: 'Billing & pricing' };
const roNote = k => `<div class="sl-ro"><i class="ph ph-lock-simple"></i>View only · the console owner can grant “${RIGHT[k]}” on the Developer access page</div>`;
const dis = k => can(k) ? '' : ' disabled';
const live = '<span class="synthetic sl-live"><i class="ph ph-broadcast"></i>Live from this server</span>';
const head = (title, sub, right = '') => `<div class="vhead"><div><h2>${title}</h2><p>${sub}</p></div><div class="vright">${live}${right}</div></div>`;
const card = (title, sub, body, right = '', cls = '') => `<div class="card ${cls}"><div class="chead"><h3>${title}</h3>${sub ? `<span class="sub">${sub}</span>` : ''}${right ? `<div class="right">${right}</div>` : ''}</div>${body}</div>`;
const link = (href, label) => `<a class="link" href="${h(href)}">${label} <i class="ph ph-arrow-right"></i></a>`;
const fdate = d => { if (!d) return '—'; const x = new Date(d + 'T00:00:00'); return isNaN(x) ? d : x.toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' }); };
const optList = (obj, sel) => Object.entries(obj).map(([k, v]) => `<option value="${k}"${k === sel ? ' selected' : ''}>${h(v)}</option>`).join('');
const company = D.company || 'Swift Lane';

/* ---------- small charts (SVG) ---------- */
const ct = $('#ct');
const CHARTS = {};
function spark(data, color) {
  const d0 = (data || []).map(v => num(v) === null ? 0 : +v);
  const data2 = d0.length > 1 ? d0 : [d0[0] || 0, d0[0] || 0];
  const W = 100, H = 30, mx = Math.max(...data2), mn = Math.min(...data2), rg = (mx - mn) || 1;
  const pts = data2.map((v, i) => [i / (data2.length - 1) * W, H - ((v - mn) / rg) * (H - 4) - 2]);
  const d = pts.map((p, i) => (i ? 'L' : 'M') + p[0].toFixed(2) + ' ' + p[1].toFixed(2)).join('');
  const id = 'g' + Math.random().toString(36).slice(2, 8);
  return `<svg viewBox="0 0 ${W} ${H}" preserveAspectRatio="none" width="100%" height="100%"><defs><linearGradient id="${id}" x1="0" y1="0" x2="0" y2="1"><stop offset="0" style="stop-color:${color};stop-opacity:.35"/><stop offset="1" style="stop-color:${color};stop-opacity:0"/></linearGradient></defs><path d="${d}L${W} ${H}L0 ${H}Z" fill="url(#${id})"/><path d="${d}" fill="none" style="stroke:${color}" stroke-width="1.6" vector-effect="non-scaling-stroke"/></svg>`;
}
function areaChart(id, o) {
  const el = $('#' + id); if (!el) return; CHARTS[id] = o;
  const W = el.clientWidth || 400, H = el.clientHeight || 190, L = o.left ?? 40, B = 22, T = 8, R = 10;
  const series = o.series.map(s => ({ ...s, data: (s.data || []).map(num) }));
  const n = Math.max(2, ...series.map(s => s.data.length));
  const all = series.flatMap(s => s.data).filter(v => v !== null);
  if (!all.length || (o.zeroNone && all.every(v => v === 0))) { el.innerHTML = `<div class="muted sl-empty" style="height:100%">${o.none || 'No data recorded for this period yet'}</div>`; return; }
  const ymax = Math.max(o.ymin ?? 0.0001, Math.max(...all) * 1.15), Y = v => T + (1 - v / ymax) * (H - T - B), X = i => L + i / (n - 1) * (W - L - R);
  let g = '';
  for (let k = 0; k <= 3; k++) { const v = ymax * k / 3, y = Y(v); g += `<line x1="${L}" x2="${W - R}" y1="${y}" y2="${y}" style="stroke:var(--rf-line)" stroke-dasharray="${k ? '3 4' : ''}"/><text x="${L - 6}" y="${y + 4}" text-anchor="end" style="fill:var(--rf-faint);font-size:10.5px">${o.fy ? o.fy(v) : short(v)}</text>`; }
  const labs = o.labels || []; const step = Math.ceil(n / 7);
  labs.forEach((l, i) => { if (i % step === 0 || i === n - 1) g += `<text x="${X(i)}" y="${H - 5}" text-anchor="middle" style="fill:var(--rf-faint);font-size:10.5px">${h(l)}</text>`; });
  let paths = '';
  series.forEach((s, si) => {
    if (o.bars) {
      const bw = (W - L - R) / n * .62 / series.length;
      s.data.forEach((v, i) => { if (v === null) return; paths += `<rect x="${X(i) - bw * series.length / 2 + si * bw}" y="${Y(v)}" width="${bw}" height="${Math.max(0, Y(0) - Y(v))}" rx="2" style="fill:${s.c}" opacity=".85"/>`; });
      return;
    }
    let started = false, d = '', first = -1, last = -1;
    s.data.forEach((v, i) => { if (v === null) return; d += (started ? 'L' : 'M') + X(i).toFixed(1) + ' ' + Y(v).toFixed(1); started = true; if (first < 0) first = i; last = i; });
    if (!d) return;
    const gid = id + 'g' + si;
    paths += `<defs><linearGradient id="${gid}" x1="0" y1="0" x2="0" y2="1"><stop offset="0" style="stop-color:${s.c};stop-opacity:${series.length > 1 ? .16 : .3}"/><stop offset="1" style="stop-color:${s.c};stop-opacity:0"/></linearGradient></defs>`;
    if (s.fill !== false) paths += `<path d="${d}L${X(last)} ${Y(0)}L${X(first)} ${Y(0)}Z" fill="url(#${gid})"/>`;
    paths += `<path d="${d}" fill="none" style="stroke:${s.c}" stroke-width="1.8" stroke-linejoin="round" ${s.dash ? 'stroke-dasharray="5 4"' : ''}/>`;
  });
  el.innerHTML = `<svg width="${W}" height="${H}">${g}${paths}<line class="xh" x1="0" x2="0" y1="${T}" y2="${H - B}" style="stroke:var(--rf-divider)" opacity="0"/><rect x="${L}" y="0" width="${W - L - R}" height="${H}" fill="transparent" class="hov"/></svg>`;
  const svg = el.querySelector('svg'), xh = svg.querySelector('.xh'), hov = svg.querySelector('.hov');
  hov.addEventListener('mousemove', e => {
    const r = svg.getBoundingClientRect(), i = Math.max(0, Math.min(n - 1, Math.round((e.clientX - r.left - L) / (W - L - R) * (n - 1))));
    xh.setAttribute('x1', X(i)); xh.setAttribute('x2', X(i)); xh.setAttribute('opacity', 1);
    ct.innerHTML = `<div class="faint" style="margin-bottom:3px">${h(labs[i] ?? i)}</div>` + series.map(s => `<div style="display:flex;gap:8px;align-items:center"><i style="display:inline-block;width:8px;height:8px;border-radius:2px;background:${s.c}"></i>${h(s.n)}<b style="margin-left:auto;padding-left:12px">${s.data[i] === null || s.data[i] === undefined ? '—' : (o.fv ? o.fv(s.data[i]) : fx(s.data[i], 2))}</b></div>`).join('');
    ct.style.display = 'block'; ct.style.left = Math.min(e.clientX + 14, innerWidth - 210) + 'px'; ct.style.top = (e.clientY - 10) + 'px';
  });
  hov.addEventListener('mouseleave', () => { xh.setAttribute('opacity', 0); ct.style.display = 'none'; });
}
const redrawCharts = () => Object.entries(CHARTS).forEach(([id, o]) => { const el = $('#' + id); if (el && el.offsetParent) areaChart(id, o); });
function donut(segs, size = 120, th = 16, center = '') {
  const r = (size - th) / 2, c = 2 * Math.PI * r, tot = segs.reduce((a, s) => a + s.v, 0) || 1; let off = 0;
  return `<svg width="${size}" height="${size}"><circle cx="${size / 2}" cy="${size / 2}" r="${r}" fill="none" style="stroke:var(--rf-line)" stroke-width="${th}"/>${segs.map(s => { const len = s.v / tot * c; const a = `<circle cx="${size / 2}" cy="${size / 2}" r="${r}" fill="none" style="stroke:${s.c}" stroke-width="${th}" stroke-dasharray="${Math.max(0, len - 2)} ${c}" stroke-dashoffset="${-off}" transform="rotate(-90 ${size / 2} ${size / 2})"><title>${h(s.n)}: ${s.v}</title></circle>`; off += len; return a; }).join('')}${center}</svg>`;
}
function ring(p, color, label, size = 92, th = 9) {
  const r = (size - th) / 2, c = 2 * Math.PI * r, v = num(p);
  return `<svg width="${size}" height="${size}"><circle cx="${size / 2}" cy="${size / 2}" r="${r}" fill="none" style="stroke:var(--rf-line)" stroke-width="${th}"/>${v === null ? '' : `<circle cx="${size / 2}" cy="${size / 2}" r="${r}" fill="none" style="stroke:${color}" stroke-width="${th}" stroke-linecap="round" stroke-dasharray="${c * Math.max(0, Math.min(100, v)) / 100} ${c}" transform="rotate(-90 ${size / 2} ${size / 2})"/>`}<text x="50%" y="50%" text-anchor="middle" dy=".35em" style="fill:var(--rf-text);font-family:Sora;font-weight:600;font-size:${size / 5.2}px">${label ?? (v === null ? '—' : Math.round(v) + '%')}</text></svg>`;
}
/* KPI tile. o: l label, v value, s small, ic icon, c colour, d sparkline data, foot text, footC colour, go view */
const kpi = o => `<div class="card kpi" style="--k:${o.c || 'var(--rf-accent)'}" ${o.go ? `data-go="${o.go}"` : ''} title="${h(o.tip || '')}"><div class="glow"></div><div class="lbl">${o.ic ? `<i class="ph ${o.ic}"></i>` : ''}${o.l}</div><div class="val"><span>${o.v}</span><small>${o.s || ''}</small></div>${o.d ? `<div class="spark">${spark(o.d, o.c || 'var(--rf-accent)')}</div>` : ''}<div class="delta" style="color:${o.footC || 'var(--rf-faint)'}">${o.foot || ''}</div></div>`;

/* ---------- overlays ---------- */
function openDrawer(html) { const d = $('#drawer'); d.innerHTML = html; d.classList.add('on'); $('#scrim').classList.add('on'); d.setAttribute('aria-hidden', 'false'); }
function closeAll() { ['#drawer', '#scrim', '#palette'].forEach(s => $(s).classList.remove('on')); $$('.dd').forEach(d => d.classList.remove('on')); $('#drawer').setAttribute('aria-hidden', 'true'); }
/* The console's own question, in place of the browser's box: resolves true or false. Escape means no. */
function ask(q, yes) {
  return new Promise(done => {
    const d = document.createElement('dialog'), p = document.createElement('p'), row = document.createElement('div'), no = document.createElement('button'), ok = document.createElement('button');
    d.setAttribute('aria-labelledby', 'askQ'); p.id = 'askQ'; p.textContent = q; p.style.cssText = 'margin:0 0 16px;font-weight:600';
    d.style.cssText = 'margin:auto;max-width:min(420px,calc(100vw - 32px));padding:20px;border:1px solid var(--rf-line);border-radius:16px;background:var(--rf-surface);color:var(--rf-text)';
    row.style.cssText = 'display:flex;gap:8px;flex-wrap:wrap'; ok.className = 'btn danger'; ok.textContent = yes; no.className = 'btn'; no.textContent = 'Keep it'; no.autofocus = true;
    ok.onclick = () => d.close('yes'); no.onclick = () => d.close(''); row.append(ok, no); d.append(p, row); document.body.append(d);
    d.addEventListener('keydown', e => e.stopPropagation()); d.addEventListener('close', () => { d.remove(); done(d.returnValue === 'yes'); }); d.showModal();
  });
}
function toast(t, ic = 'ph-check-circle', c = 'var(--rf-accent)', sub = '') { const d = document.createElement('div'); d.className = 'toast'; d.style.setProperty('--c', c); d.innerHTML = `<i class="ph-fill ${ic}"></i><div><b>${h(t)}</b>${sub ? `<span class="muted" style="font-size:12px">${h(sub)}</span>` : ''}</div>`; $('#toasts').appendChild(d); setTimeout(() => { d.style.transition = 'opacity .3s'; d.style.opacity = 0; setTimeout(() => d.remove(), 300); }, 3800); }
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

/* ===================== VIEWS ===================== */
const BUILD = {};
let cur = '';
function body(v) { return $(`[data-body="${v}"]`); }
function go(v, href) {
  if (!VIEWS[v]) v = 'overview';
  cur = v;
  $$('.view').forEach(x => x.classList.toggle('on', x.id === 'v-' + v));
  $$('.nav-item[data-go]').forEach(x => x.classList.toggle('active', x.dataset.go === v));
  $('#pageTitle').textContent = VIEWS[v];
  render(v, href);
  document.body.classList.remove('navopen');
  try { history.replaceState(null, '', '#' + v); } catch (e) {}
  scrollTo({ top: 0 });
}
/* ---------- Dev & Sec pages inside the Shield: the real page in a frame, loaded on first open ---------- */
const withEmbed = href => href + (href.includes('?') ? '&' : '?') + 'embed=shield';
const fileOf = href => String(href || '').split(/[?#]/)[0].split('/').pop();
function pageFrame(v, href) {
  const b = body(v); if (!b || !b.dataset.src) return false;
  let f = b.querySelector('iframe');
  const want = href || b.dataset.cur || b.dataset.src;
  if (!f) {
    b.innerHTML = '<div class="pg-load faint"><i class="ph ph-circle-notch"></i> Opening ' + h(VIEWS[v]) + '…</div><iframe class="pg-frame" title="' + h(VIEWS[v]) + '"></iframe>';
    f = b.querySelector('iframe');
    f.addEventListener('load', () => b.classList.add('ready'));
  }
  if (href || !f.getAttribute('src')) { b.classList.remove('ready'); f.src = withEmbed(want); b.dataset.cur = want; }
  return true;
}
function pageView(href) {
  const file = fileOf(href);
  const hit = $$('[data-src]').find(b => fileOf(b.dataset.src) === file);
  return hit ? hit.dataset.body : '';
}
addEventListener('message', e => {
  if (e.origin !== location.origin || !e.data || !e.data.shield) return;
  const m = e.data;
  if (m.shield === 'page') {
    const v = pageView(m.href); const b = v && body(v); if (b) b.dataset.cur = m.href;
    if (v && v === cur) { try { history.replaceState(null, '', (m.href !== b.dataset.src ? '?src=' + encodeURIComponent(m.href) : location.pathname) + '#' + v); } catch (x) {} }
    return;
  }
  if (m.shield === 'go') {
    if (fileOf(m.href) === 'dev_console.php') { const v = (m.href.split('#')[1] || '').trim(); if (VIEWS[v]) go(v); return; }
    const v = pageView(m.href);
    if (v) { go(v, m.href); return; }
    location.href = m.href; // any other page of the app opens in the whole window
  }
});
function render(v, href) {
  if (pageFrame(v, href)) return;
  const b = body(v); if (!b || !BUILD[v]) return;
  Object.keys(CHARTS).forEach(k => { if (!document.getElementById(k) || b.contains(document.getElementById(k))) delete CHARTS[k]; });
  try { BUILD[v](b); } catch (e) { console.error('view ' + v, e); b.innerHTML = head(VIEWS[v], '') + `<div class="card">${emptyBox('This view could not be drawn: ' + h(e.message))}</div>`; }
  requestAnimationFrame(redrawCharts);
}

/* ---------- chrome: status pill, tags, side footer, bell ---------- */
function chrome() {
  const s = D.sys || {}, p = $('#sysPill');
  const txt = s.down ? `${s.down} down` + (s.degraded ? ` · ${s.degraded} degraded` : '') : s.degraded ? `${s.degraded} degraded` : 'All measured systems operational';
  p.className = 'pill-status' + (s.down ? ' bad' : s.degraded ? ' warn' : '');
  p.innerHTML = `<span class="dot pulse"></span><span>${h(txt)}</span>`;
  $('#sideHost').textContent = D.host || '—';
  $('#sideStatus').innerHTML = `<span style="color:${s.down ? 'var(--rf-bad)' : s.degraded ? 'var(--rf-warn)' : 'var(--rf-ok)'}">${s.healthy || 0} ok</span> · ${s.degraded || 0} degraded · ${s.down || 0} down`;
  const alerts = (D.alerts || []).length, issuesOpen = (comp().issues || []).filter(x => x.st !== 'closed').length + ((D.issues || {}).open || 0);
  const pol = policyCounts();
  // Menu badges: a short count or an icon, in red, green or grey; the words are in the tooltip.
  const badge = (v, tone, words) => v ? { v: fx(v), tone, words } : null;
  const bad = (s.down || 0) + (s.degraded || 0), cert = !!(D.policy && D.policy.certified), wait = (D.approvals || {}).n || 0;
  const byHand = (D.manual || []).filter(r => r.manual !== null && r.manual !== undefined).length;
  const tags = {
    incidents: badge(alerts, 'bad', alerts + ' open'),
    services: bad ? badge(bad, 'bad', [s.down ? s.down + ' down' : '', s.degraded ? s.degraded + ' degraded' : ''].filter(Boolean).join(', ')) : badge(s.healthy, 'ok', s.healthy + ' working, none degraded'),
    issues: badge(issuesOpen, 'n', issuesOpen + ' open'),
    iso: { icon: cert ? 'ph-seal-check' : 'ph-x-circle', tone: cert ? 'ok' : 'bad', words: cert ? 'Certified' : 'Not certified' },
    management: badge(wait, 'n', wait + ' waiting for approval'),
    manual: badge(byHand, 'n', byHand + ' set by hand'),
  };
  $$('[data-tag]').forEach(t => {
    const b = tags[t.dataset.tag]; t.hidden = !b; if (!b) return;
    t.className = 'tag ' + b.tone + (b.icon ? ' ico' : ''); t.title = b.words; t.setAttribute('aria-label', b.words);
    t.innerHTML = b.icon ? `<i class="ph-fill ${b.icon}"></i>` : h(b.v);
  });
  const bn = $('#bellN'); bn.style.display = alerts ? '' : 'none'; bn.textContent = alerts;
  void pol;
}

/* ---------- OVERVIEW ---------- */
function archHtml() {
  const C = {}; (D.comps || []).forEach(c => { C[c.k] = c; });
  const id = D.identity || {}, roles = {}; (id.roles || []).forEach(r => { roles[r.n] = r.v; });
  const gws = (D.gw || []).filter(g => g.active).map(g => g.n);
  const node = (ic, name, sub, st, go) => `<div class="an" ${go ? `data-go="${go}"` : ''}><span class="dot" style="color:${stColor(st)}"></span><i class="ph ${ic}"></i><div><b>${h(name)}</b><small>${h(sub)}</small></div></div>`;
  const c = (k, fb) => C[k] || { st: 'off', sub: fb || '', n: k };
  const host = (D.traffic && D.traffic.url ? D.traffic.url.replace(/^https?:\/\//, '').replace(/\/.*$/, '') : '') || 'your domain';
  const cols = [
    ['Users & partners', 'Internet', [
      node('ph-identification-badge', 'Staff', fx(id.staff || 0) + ' active · web & staff app', 'ok', 'identity'),
      node('ph-users', 'Customers', fx((D.biz || {}).customers || 0) + ' accounts · web & customer app', 'ok', 'management'),
      node('ph-device-mobile', 'Riders', fx(roles.Driver || 0) + ' accounts · rider app', roles.Driver ? 'ok' : 'off'),
      node('ph-plugs', 'Partners', fx((D.keys || []).length) + ' API tokens · REST API', (D.keys || []).length ? 'ok' : 'off', 'apikeys')]],
    ['HTTPS', 'Edge', [
      node('ph-lock-key', host, D.traffic && D.traffic.https ? 'HTTPS · HSTS · security headers' : 'Security headers · check HTTPS', D.traffic && D.traffic.https ? 'ok' : 'warn', 'server'),
      node('ph-globe-hemisphere-east', 'Phone apps (PWA)', 'staff, customer and rider apps', c('clients').st, 'server')]],
    ['Application server', D.host || 'This server', [
      node('ph-browser', 'Web application', c('web').sub, c('web').st, 'server'),
      node('ph-webhooks-logo', 'REST API v1', c('api').sub, c('api').st, 'apikeys'),
      node('ph-clock-countdown', 'Scheduled jobs', c('cron').sub, c('cron').st, 'server'),
      node('ph-paper-plane-tilt', 'Notification outbox', c('outbox').sub, c('outbox').st, 'comms')]],
    ['Data', 'On the server', [
      node('ph-database', 'Database', c('db').sub, c('db').st, 'server'),
      node('ph-folder-lock', 'File storage', c('storage').sub, c('storage').st, 'server'),
      node('ph-archive', 'Backups', c('backups').sub, c('backups').st, 'iso')]],
    ['Connected services', 'Third parties', [
      node('ph-credit-card', 'Payment gateways', gws.length ? gws.join(', ') : 'none switched on', gws.length ? c('payments').st === 'off' ? 'ok' : c('payments').st : 'off', 'gateways'),
      node('ph-envelope-simple', 'Email', c('email').sub, c('email').st, 'comms'),
      node('ph-device-mobile', 'SMS', c('sms').sub, c('sms').st, 'comms'),
      node('ph-whatsapp-logo', 'WhatsApp', c('whatsapp').sub, c('whatsapp').st, 'comms'),
      node('ph-sparkle', 'Mr. GEE', (D.ai || {}).enabled ? ((D.ai.provider || '') + ' · ' + (D.ai.model || '')) : 'switched off', (D.ai || {}).enabled ? (D.ai.keySet ? 'ok' : 'warn') : 'off', 'ai'),
      node('ph-git-diff', 'GitHub', c('github').sub, c('github').st, 'changes')]],
  ];
  return `<div class="archx">${cols.map(([t, zone, nodes], i) => `<div class="ac"><div class="az"><b>${h(t)}</b><small>${h(zone)}</small></div>${nodes.join('')}</div>${i < cols.length - 1 ? '<div class="aa"><i class="ph ph-arrow-right"></i></div>' : ''}`).join('')}</div>
    <div class="legend" style="margin-top:10px"><span><span class="dot" style="color:var(--rf-ok)"></span>Working</span><span><span class="dot" style="color:var(--rf-warn)"></span>Needs attention</span><span><span class="dot" style="color:var(--rf-bad)"></span>Down</span><span><span class="dot" style="color:var(--rf-faint)"></span>Not set up / not measured</span><span class="faint">Click a box to open its view.</span></div>`;
}
function payRows(list, n) {
  return (list || []).slice(0, n).map(e => `<tr><td class="mono faint" style="font-size:11.5px">${h((e.ts || '').slice(5, 16))}</td><td><div class="svc"><span class="ic"><i class="ph ${h(e.ic)}"></i></span><div><b style="font-size:12.5px">${h(e.k)}</b><div class="faint" style="font-size:11px">${h(e.via)}</div></div></div></td><td>${h(e.merchant)}</td><td class="num"><b>${ghs(e.amt)}</b></td><td>${h(e.actor)}</td><td><span class="chip ${e.approval === 'Reversed' ? 'bad' : e.approval === 'Pending check' ? 'warn' : 'ok'}">${h(e.approval)}</span></td></tr>`).join('');
}
const alertList = (list, n) => (list || []).slice(0, n).map(a => `<div class="alert-row"><div class="ai" style="color:${a.sev === 'Critical' ? 'var(--rf-bad)' : a.sev === 'High' ? 'var(--rf-warn)' : 'var(--rf-info)'}"><i class="ph-fill ${h(a.ic)}"></i></div><div style="min-width:0"><b>${h(a.t)}</b><small>${h(a.s)}</small></div><div class="r"><span class="chip ${a.sev === 'Critical' ? 'bad' : a.sev === 'High' ? 'warn' : 'info'}">${h(a.sev)}</span><small>${h(a.last || '')}</small></div></div>`).join('') || emptyBox('No open alerts.');
const logLines = (rows, n) => (rows || []).slice(0, n).map(x => `<div><span class="faint">${h((x.ts || '').slice(11, 19))}</span><span style="color:var(--rf-a300)">${h(x.src)}</span><span class="${x.lv === 'ERROR' ? 'bad-t' : x.lv === 'WARN' ? 'warn-t' : ''}">${h(x.m)}</span></div>`).join('') || '<div class="faint">No log lines in the last 24 hours.</div>';
const depRows = (list, n) => (list || []).slice(0, n).map(d => `<tr><td class="mono">${h(d.ver)}</td><td style="white-space:normal">${h(d.t)}</td><td>${h(d.branch || d.env)}</td><td><span class="chip ${stChip(d.st)}">${h(d.label)}</span></td><td class="faint">${h(d.ago)}</td></tr>`).join('');

BUILD.overview = b => {
  const H = D.health || {}, s = D.sys || {}, c = D.collect || {}, t = D.traffic || {}, m = D.msgs || {};
  b.innerHTML = head('Security & platform overview', `${h(company)} as it runs on <b>${h(D.host || 'this server')}</b>: architecture, health, money and security in one view.`) + `
  <div class="grid g4">${[
    kpi({ l: 'Platform status', ic: 'ph-pulse', v: `${s.healthy || 0}<small>/${(s.total || 0) - (s.off || 0)} measured</small>`, c: s.down ? 'var(--rf-bad)' : s.degraded ? 'var(--rf-warn)' : 'var(--rf-ok)', foot: `${s.degraded || 0} degraded · ${s.down || 0} down · ${s.off || 0} not set up`, go: 'services' }),
    kpi({ l: 'Availability · 30 days', ic: 'ph-heartbeat', v: H.uptime && H.uptime.v !== null ? fx(H.uptime.v, 2) + '%' : '—', s: H.uptime ? fx(H.uptime.n) + ' requests' : '', d: H.uptime && H.uptime.d, c: 'var(--rf-ok)', foot: 'share of requests without a server error', go: 'metrics' }),
    kpi({ l: 'Response time · 24 h', ic: 'ph-timer', v: H.latency && H.latency.v !== null ? fx(H.latency.v) + ' ms' : '—', s: H.latency && H.latency.p95 !== null ? 'p95 ' + fx(H.latency.p95) + ' ms' : '', d: H.latency && H.latency.d, c: 'var(--rf-c-sky)', foot: 'average page and API response', go: 'metrics' }),
    kpi({ l: 'Server errors · 24 h', ic: 'ph-warning', v: H.errors && H.errors.v !== null ? fx(H.errors.v, 2) + '%' : '—', s: H.errors ? fx(H.errors.n5) + ' errors' : '', d: H.errors && H.errors.d, c: 'var(--rf-bad)', foot: '5xx responses', go: 'incidents' })].join('')}</div>
  <div class="grid g4 mt">${[
    kpi({ l: 'Payments today', ic: 'ph-coins', v: ghs(c.today || 0), s: fx(c.nToday || 0) + ' payments', d: c.days, c: 'var(--rf-ok)', foot: ghs(c.d30 || 0) + ' in 30 days', go: 'payments' }),
    kpi({ l: 'Requests · 24 h', ic: 'ph-arrows-down-up', v: fx(t.req || 0), s: t.avgMs !== null && t.avgMs !== undefined ? 'avg ' + t.avgMs + ' ms' : '', d: t.hours, c: 'var(--rf-c-peri)', foot: (t.areas || []).length + ' channels in use', go: 'server' }),
    kpi({ l: 'Messages · 24 h', ic: 'ph-paper-plane-tilt', v: fx(m.sent24 || 0), s: m.failed24 ? fx(m.failed24) + ' failed' : 'none failed', d: m.hourly, c: 'var(--rf-c-sky)', footC: m.failed24 ? 'var(--rf-warn)' : '', foot: (m.channels || []).length + ' channels', go: 'comms' }),
    kpi({ l: 'Open alerts', ic: 'ph-siren', v: fx((D.alerts || []).length), s: (D.threats || {}).bad24 ? fx(D.threats.bad24) + ' failed sign-ins today' : '', c: (D.alerts || []).length ? 'var(--rf-warn)' : 'var(--rf-ok)', foot: 'collector alerts not yet resolved', go: 'incidents' })].join('')}</div>
  ${card('Platform architecture', 'what Swift Lane is made of and how it connects, with live status', archHtml(), '', 'mt')}
  <div class="grid g2 mt">
    ${card('Response time', 'ms · last 24 h', '<div id="ovRt" style="height:200px;position:relative"></div><div class="legend"><span><i class="sw" style="background:var(--rf-c-sky)"></i>Average</span><span><i class="sw" style="background:var(--rf-warn)"></i>p95</span></div>')}
    ${card('Traffic', 'requests per minute · last 24 h', '<div id="ovRpm" style="height:200px;position:relative"></div><div class="legend"><span><i class="sw" style="background:var(--rf-c-peri)"></i>Pages</span><span><i class="sw" style="background:var(--rf-ok)"></i>In-page actions</span><span><i class="sw" style="background:var(--rf-warn)"></i>REST API</span></div>')}
  </div>
  <div class="grid g2 mt">
    ${card('Latest payments', '', `<div class="tscroll"><table class="tbl">${TB(['Time', 'Payment', 'Customer', '#Amount', 'By', 'Status'], [payRows(D.money, 6) || empty(6, 'No payments recorded yet')])}</table></div>`, '<button class="link" data-go="payments">All payments <i class="ph ph-arrow-right"></i></button>')}
    ${card('Open alerts', '', alertList(D.alerts, 6), '<button class="link" data-go="incidents">Threats & incidents <i class="ph ph-arrow-right"></i></button>')}
  </div>
  <div class="grid g2 mt">
    ${card('Live log', 'activity, errors, messages, jobs', `<div class="minilog" id="ovLog">${logLines(D.logs, 14)}</div>`, '<button class="link" data-go="logs">Logs explorer <i class="ph ph-arrow-right"></i></button>')}
    ${card('Recent deployments', '', `<div class="tscroll"><table class="tbl">${TB(['Version', 'Change', 'Branch', 'Result', 'When'], [depRows(D.deploys, 6) || empty(5, 'No deployment recorded')])}</table></div>`, '<button class="link" data-go="changes">All changes <i class="ph ph-arrow-right"></i></button>')}
  </div>`;
  const S = D.series || {};
  areaChart('ovRt', { labels: S.labels, fy: v => Math.round(v) + '', fv: v => fx(v) + ' ms', series: [{ n: 'Average', c: 'var(--rf-c-sky)', data: S.avg }, { n: 'p95', c: 'var(--rf-warn)', data: S.p95, fill: false, dash: 1 }], none: 'No requests measured in the last 24 hours yet' });
  areaChart('ovRpm', { labels: S.labels, fv: v => fx(v, 2) + '/min', series: [{ n: 'Pages', c: 'var(--rf-c-peri)', data: S.page }, { n: 'In-page actions', c: 'var(--rf-ok)', data: S.ajax }, { n: 'REST API', c: 'var(--rf-warn)', data: S.api }], none: 'No requests measured in the last 24 hours yet' });
};

/* ---------- MANAGEMENT ---------- */
const comp = () => (D.compliance && D.compliance.iso) || { controls: {}, evidence: {}, issues: [], meta: [] };
const ISO_ST = { conforming: 'Implemented', partial: 'Partly implemented', planned: 'Planned', gap: 'Not implemented', minor_nc: 'Needs correction', ofi: 'Improvement noted', not_applicable: 'Not applicable' };
const ISO_ST_C = { conforming: 'ok', partial: 'warn', planned: 'info', gap: 'bad', minor_nc: 'bad', ofi: 'warn', not_applicable: 'grey', none: 'grey' };
function policyCounts() {
  const A = (D.policy || {}).annex || [], C = comp(), out = { total: A.length, none: 0, ev: 0 };
  Object.keys(ISO_ST).forEach(k => { out[k] = 0; });
  A.forEach(a => { const s = C.controls[a.id]; out[s ? s.st : 'none'] = (out[s ? s.st : 'none'] || 0) + 1; out.ev += (C.evidence[a.id] || []).length; });
  const applicable = out.total - (out.not_applicable || 0);
  out.pct = applicable ? Math.round(((out.conforming || 0) + (out.ofi || 0)) / applicable * 100) : 0;
  return out;
}
BUILD.management = b => {
  const id = D.identity || {}, biz = D.biz || {}, ap = D.approvals || { list: [], n: 0, by: {} }, pc = policyCounts();
  const issues = (comp().issues || []).filter(x => x.st !== 'closed'), dev = ((D.issues || {}).list || []).filter(x => ['open', 'in_progress'].includes(x.st));
  const reviews = Object.entries(comp().controls).filter(([, c]) => c.review).map(([k, c]) => ({ k, d: c.review, own: c.ownName })).sort((a, b) => a.d.localeCompare(b.d)).slice(0, 8);
  const annex = {}; ((D.policy || {}).annex || []).forEach(a => { annex[a.id] = a.t; });
  b.innerHTML = head('Manage', `People, decisions and policy work for ${h(company)}: who runs the platform, what waits for approval and what is still open.`) + `
  <div class="grid g4">${[
    kpi({ l: 'Staff accounts', ic: 'ph-identification-badge', v: fx(id.staff || 0), s: fx(id.priv || 0) + ' administrators', c: 'var(--rf-accent)', foot: fx(id.dormant || 0) + ' not signed in for 90 days', footC: id.dormant ? 'var(--rf-warn)' : '', go: 'identity' }),
    kpi({ l: 'Customers', ic: 'ph-users', v: fx(biz.customers || 0), s: '+' + fx(biz.newCust || 0) + ' this month', c: 'var(--rf-ok)', foot: fx(biz.shipToday || 0) + ' shipments and packages registered today' }),
    kpi({ l: 'Waiting for a decision', ic: 'ph-clipboard-text', v: fx(ap.n || 0), s: Object.keys(ap.by || {}).length ? Object.entries(ap.by).map(([k, v]) => v + ' ' + k.toLowerCase()).join(' · ') : 'nothing waiting', c: ap.n ? 'var(--rf-warn)' : 'var(--rf-ok)', foot: 'approvals, leave, payouts, budgets' }),
    kpi({ l: 'ISO 27001 policies in place', ic: 'ph-certificate', v: pc.pct + '%', s: (pc.conforming || 0) + ' of ' + (pc.total - (pc.not_applicable || 0)) + ' controls', c: 'var(--rf-c-peri)', foot: (pc.none || 0) + ' not assessed yet · ' + (D.policy && D.policy.certified ? 'certified' : 'not certified'), go: 'iso' })].join('')}</div>
  <div class="grid g-7-5 mt">
    ${card('Team', 'staff with a role, newest sign-in first', `<div class="tscroll"><table class="tbl">${TB(['Name', 'Role', 'User', 'Last sign-in'], [(id.team || []).map(u => `<tr><td><div class="who"><div class="avatar sm" style="background:${h(u.c)}">${h(u.ini)}</div><div><b>${h(u.n)}</b></div></div></td><td>${h(u.r)}</td><td class="mono faint">${h(u.u)}</td><td class="faint">${h(u.last)}</td></tr>`).join('') || empty(4, 'No staff accounts')])}</table></div>`, link('users_list.php', 'Staff'))}
    ${card('Waiting for a decision', fx(ap.n || 0) + ' items', `<div class="tscroll"><table class="tbl">${TB(['Item', 'Who', '#Amount', 'Since', ''], [(ap.list || []).map(a => `<tr><td><span class="chip grey">${h(a.kind)}</span> ${h(a.t)}</td><td>${h(a.who || '—')}</td><td class="num">${a.amt !== null ? ghs(a.amt) : '—'}</td><td class="faint">${h(a.at)}</td><td><a class="link" href="${h(a.href)}">Open</a></td></tr>`).join('') || empty(5, 'Nothing is waiting for approval')])}</table></div>`)}
  </div>
  <div class="grid g-7-5 mt">
    ${card('Open issues', issues.length + dev.length + ' open', `<div class="tscroll"><table class="tbl">${TB(['Ref', 'Issue', 'Owner', 'Due', 'Status'], [issues.map(x => `<tr class="click" data-issue="${x.id}"><td class="mono">${h(x.ref)}</td><td style="white-space:normal">${h(x.t)}${x.ctl ? ` <span class="faint">· A.${h(x.ctl)}</span>` : ''}</td><td>${h(x.ownName || '—')}</td><td class="faint">${x.due ? fdate(x.due) : '—'}</td><td><span class="chip ${x.st === 'in_progress' ? 'warn' : 'info'}">${h(x.st.replace('_', ' '))}</span></td></tr>`).join('') + dev.map(x => `<tr><td class="mono">${h(x.id)}</td><td style="white-space:normal">${h(x.t)} <span class="faint">· developer issue</span></td><td>—</td><td class="faint">${h(x.ago)}</td><td><span class="chip info">${h(x.st.replace('_', ' '))}</span></td></tr>`).join('') || empty(5, 'No open issues')])}</table></div>`, '<button class="link" data-go="issues">Issues <i class="ph ph-arrow-right"></i></button>')}
    ${card('Policy reviews coming up', 'ISO 27001 register', reviews.length ? `<div class="feed">${reviews.map(r => `<div class="heal click" data-ctl="${h(r.k)}"><i class="ph ph-calendar"></i><span><b>${/^C/.test(r.k) ? "Clause " + h(r.k.slice(1)) : "A." + h(r.k)}</b> ${h(annex[r.k] || '')}<br><small class="faint">${h(r.own || 'no owner')}</small></span><span class="r">${fdate(r.d)}</span></div>`).join('')}</div>` : emptyBox('No review dates set yet. Set one on each control in ISO 27001 Policies.'), '<button class="link" data-go="iso">Register <i class="ph ph-arrow-right"></i></button>')}
  </div>`;
};

/* ---------- SERVER & TRANSACTIONS ---------- */
BUILD.server = b => {
  const S = D.server || {}, t = D.traffic || {}, db = S.db || {};
  const up = S.uptime ? (S.uptime >= 86400 ? Math.floor(S.uptime / 86400) + ' d ' : '') + Math.floor(S.uptime % 86400 / 3600) + ' h' : '—';
  const facts = [['Host', D.host || S.host], ['Address', t.url || '—'], ['Operating system', S.os], ['Web server', t.software], ['PHP', S.php], ['Database', db.ver || '—'], ['Database size', db.size || '—'],
    ['Disk', S.diskTotal ? `${S.diskFree} free of ${S.diskTotal}` : '—'], ['Memory', S.memTotal || '—'], ['CPU cores', S.cores || '—'], ['Load (1 / 5 / 15 min)', (S.load || []).map(x => x === null ? '—' : x).join(' / ') || '—'],
    ['Up for', up], ['Time zone', D.tz], ['HTTPS', t.https ? 'Yes' : 'Not on this request'], ['Environment', D.env || '—'], ['App folder', t.docroot || '—']];
  const areas = t.areas || [], flows = (t.flows || []).filter(f => f.v !== null);
  const maxA = Math.max(1, ...areas.map(a => a.req)), maxF = Math.max(1, ...flows.map(f => f.v || 0));
  b.innerHTML = head('Server & transactions', `The server ${h(company)} runs on, and everything that passes through it in the last 24 hours: who sends requests in, and what the server records and sends out.`) + `
  <div class="grid g-5-7">
    ${card('This server', '', `<dl class="kv">${facts.map(([k, v]) => `<dt>${h(k)}</dt><dd>${h(v ?? '—')}</dd>`).join('')}</dl>`)}
    <div class="stack">
      ${card('Capacity now', 'measured on the server', `<div class="rings3">${[['CPU', S.cpu, 'var(--rf-c-sky)'], ['Memory', S.mem, 'var(--rf-c-peri)'], ['Disk', S.disk, S.disk >= 85 ? 'var(--rf-bad)' : 'var(--rf-ok)']].map(([l, v, c]) => `<div>${ring(v !== null && v !== undefined && v >= 0 ? v : null, c)}<small>${l}</small></div>`).join('')}</div>
        <div class="statrow"><span><b>${fx(db.conn)}</b><small>DB connections</small></span><span><b>${db.qps !== null && db.qps !== undefined ? fx(db.qps, 1) : '—'}</b><small>DB queries / s</small></span><span><b>${fx(t.req)}</b><small>requests 24 h</small></span><span><b>${t.err5 ? fx(t.err5) : '0'}</b><small>server errors 24 h</small></span></div>`)}
      ${card('Resources over 24 h', '%', '<div id="srvRes" style="height:170px;position:relative"></div><div class="legend"><span><i class="sw" style="background:var(--rf-c-sky)"></i>CPU</span><span><i class="sw" style="background:var(--rf-c-peri)"></i>Memory</span><span><i class="sw" style="background:var(--rf-ok)"></i>Disk</span></div>')}
    </div>
  </div>
  ${card('Transactions through the server', 'last 24 hours · counted from the request log and the platform\'s own records', `<div class="hub">
    <div class="hcol"><div class="cap">Coming in</div>${areas.map(a => `<div class="hrow"><span>${h(a.n)}</span><span class="hbar"><i style="width:${Math.max(3, a.req / maxA * 100)}%"></i></span><b>${fx(a.req)}</b><small>${a.ms !== null ? a.ms + ' ms' : ''}${a.err ? ` · <span class="bad-t">${fx(a.err)} errors</span>` : ''}</small></div>`).join('') || '<div class="faint" style="font-size:12.5px">No requests measured in the last 24 hours.</div>'}</div>
    <div class="hcore"><i class="ph ph-hard-drives"></i><b>${h(D.host || 'Server')}</b><small>PHP ${h(S.php || '')} · ${h(db.ver ? db.ver.split('-')[0] : 'database')}</small><div class="hk"><span><b>${fx(t.req)}</b>requests</span><span><b>${t.avgMs !== null && t.avgMs !== undefined ? t.avgMs + ' ms' : '—'}</b>average</span></div></div>
    <div class="hcol"><div class="cap">Recorded and sent out</div>${flows.map(f => `<div class="hrow"><span><i class="ph ${h(f.ic)}"></i> ${h(f.n)}</span><span class="hbar out"><i style="width:${f.v ? Math.max(3, f.v / maxF * 100) : 0}%"></i></span><b>${fx(f.v)}</b></div>`).join('')}</div>
  </div>${t.sampled ? '<div class="faint" style="font-size:11.5px;margin-top:8px">Busy hours are sampled: request counts are estimates weighted by the sampling rate.</div>' : ''}`, '', 'mt')}
  <div class="grid g2 mt">
    ${card('Requests per hour', 'last 24 h · server time', '<div id="srvHours" style="height:200px;position:relative"></div><div class="legend"><span><i class="sw" style="background:var(--rf-c-peri)"></i>Requests</span><span><i class="sw" style="background:var(--rf-bad)"></i>Server errors</span></div>')}
    ${card('Busiest pages and endpoints', 'last 24 h', `<div class="tscroll"><table class="tbl">${TB(['Route', '#Requests', '#Avg ms', '#Errors'], [(t.routes || []).map(r => `<tr><td class="mono" style="font-size:11.5px">${h(r.r)}</td><td class="num">${fx(r.n)}</td><td class="num">${fx(r.ms)}</td><td class="num ${r.e ? 'bad-t' : ''}">${fx(r.e)}</td></tr>`).join('') || empty(4, 'No requests measured')])}</table></div>`)}
  </div>
  ${card('Scheduled jobs', 'last 7 days · cron', `<div class="tscroll"><table class="tbl">${TB(['Job', '#Runs', 'Last run', 'Last result'], [(t.cronJobs || []).map(j => `<tr><td class="mono">${h(j.j)}</td><td class="num">${fx(j.n)}</td><td class="faint">${h(j.last)}</td><td><span class="chip ${['ok', 'success', 'done'].includes(j.st) ? 'ok' : 'bad'}">${h(j.st)}</span></td></tr>`).join('') || empty(4, 'No scheduled job has run in the last 7 days: check the server cron entry')])}</table></div>`, '', 'mt')}`;
  const hrs = Array.from({ length: 24 }, (_, i) => pad(i) + ':00');
  areaChart('srvHours', { zeroNone: 1, bars: 1, labels: hrs, series: [{ n: 'Requests', c: 'var(--rf-c-peri)', data: t.hours }, { n: 'Server errors', c: 'var(--rf-bad)', data: t.errHours }], none: 'No requests measured in the last 24 hours' });
  const ss = S.series || {};
  areaChart('srvRes', { labels: ss.labels, ymin: 100, fy: v => Math.round(v) + '%', fv: v => fx(v, 1) + '%', series: [{ n: 'CPU', c: 'var(--rf-c-sky)', data: ss.cpu }, { n: 'Memory', c: 'var(--rf-c-peri)', data: ss.mem }, { n: 'Disk', c: 'var(--rf-ok)', data: ss.disk, fill: false }], none: 'The collector has not stored server samples yet' });
};

/* ---------- SERVICES & CONNECTIONS ---------- */
BUILD.services = b => {
  const comps = D.comps || [], s = D.sys || {};
  const ext = (D.integ || []).filter(x => x.checked !== 'live');
  b.innerHTML = head('Services & connections', `Each part of ${h(company)} and each connected service, checked from this server.`) + `
  <div class="grid g4">${[['Operational', s.healthy || 0, 'var(--rf-ok)', 'ph-check-circle'], ['Degraded', s.degraded || 0, 'var(--rf-warn)', 'ph-warning'], ['Down', s.down || 0, 'var(--rf-bad)', 'ph-x-circle'], ['Not set up / not measured', s.off || 0, 'var(--rf-faint)', 'ph-circle-dashed']].map(([l, v, c, ic]) => kpi({ l, v: fx(v), c, ic })).join('')}</div>
  ${card('Platform components', comps.length + ' components', `<div class="tscroll"><table class="tbl">${TB(['Component', 'Layer', 'Status', 'Detail', '#Response', 'Last error'], [comps.map(c => `<tr><td><div class="svc"><span class="ic"><i class="ph ${h(c.ic)}"></i></span><div><b style="font-size:12.5px">${h(c.n)}</b><div class="faint" style="font-size:11px">${h(c.tech)}</div></div></div></td><td class="muted">${h(c.ext ? 'Connected service' : c.layer)}</td><td><span class="chip ${stChip(c.st)}">${h(c.label || stName(c.st))}</span></td><td class="muted" style="white-space:normal">${h(c.sub)}</td><td class="num">${c.ms !== null ? fx(c.ms) + ' ms' : '—'}</td><td class="faint" style="white-space:normal">${c.err ? h(c.err) + (c.errAgo ? ' · ' + h(c.errAgo) : '') : '—'}</td></tr>`).join('') || empty(6, 'No components')])}</table></div>`, '', 'mt')}
  ${card('Connections set up in API connections', ext.length + ' connections', `<div class="tscroll"><table class="tbl">${TB(['Connection', 'Kind', 'Environment', 'Status', 'Last check', '#Response'], [ext.map(x => `<tr><td><div class="svc"><span class="ic"><i class="ph ${h(x.ic)}"></i></span><b style="font-size:12.5px">${h(x.n)}</b></div></td><td class="muted">${h(x.k)}</td><td>${h(x.env || '—')}</td><td><span class="chip ${stChip(x.st)}">${h(stName(x.st))}</span></td><td class="faint" style="white-space:normal">${h(x.checked)}${x.detail ? ' · ' + h(x.detail) : ''}</td><td class="num">${x.p95 ? fx(x.p95) + ' ms' : '—'}</td></tr>`).join('') || empty(6, 'No connection set up yet')])}</table></div>`, link('api_connections.php', 'API connections'), 'mt')}`;
};

/* ---------- METRICS & TRACES ---------- */
let metRange = '24h';
BUILD.metrics = b => {
  const S = D.series || {};
  b.innerHTML = head('Metrics & traces', 'Request metrics recorded by the application, and the most recent requests.', `<div class="seg" id="metSeg">${['24h', '7d', '30d'].map(r => `<button class="${r === metRange ? 'on' : ''}" data-r="${r}">${r}</button>`).join('')}</div>`) + `
  <div class="grid g2">
    ${card('Response time', 'ms', '<div id="mtRt" style="height:210px;position:relative"></div><div class="legend"><span><i class="sw" style="background:var(--rf-c-sky)"></i>Average</span><span><i class="sw" style="background:var(--rf-warn)"></i>p95</span></div>')}
    ${card('Requests per minute', '', '<div id="mtRpm" style="height:210px;position:relative"></div>')}
  </div>
  <div class="grid g2 mt">
    ${card('Server error rate', '% of requests', '<div id="mtErr" style="height:190px;position:relative"></div>')}
    ${card('Most recent requests', S.samples ? fx(S.samples) + ' samples in range' : '', `<div class="tscroll"><table class="tbl">${TB(['Request', 'Kind', '#Status', '#Time', 'Memory', 'When'], [(D.traces || []).map(r => `<tr><td class="mono" style="font-size:11.5px">${h(r.route)}</td><td class="muted">${h(r.svc)}</td><td class="num"><span class="chip ${stChip(r.st)}">${h(r.code)}</span></td><td class="num">${fx(r.ms)} ms</td><td class="faint">${h(r.mem)}</td><td class="faint">${h(r.ago)}</td></tr>`).join('') || empty(6, 'No requests recorded yet')])}</table></div>`)}
  </div>`;
  areaChart('mtRt', { labels: S.labels, fv: v => fx(v) + ' ms', series: [{ n: 'Average', c: 'var(--rf-c-sky)', data: S.avg }, { n: 'p95', c: 'var(--rf-warn)', data: S.p95, fill: false, dash: 1 }] });
  areaChart('mtRpm', { labels: S.labels, fv: v => fx(v, 2), series: [{ n: 'Requests / min', c: 'var(--rf-c-peri)', data: S.rpm }] });
  areaChart('mtErr', { labels: S.labels, fy: v => v.toFixed(1) + '%', fv: v => fx(v, 2) + '%', series: [{ n: 'Errors', c: 'var(--rf-bad)', data: S.err }] });
  $('#metSeg').onclick = async e => { const r = e.target.closest('[data-r]'); if (!r) return; metRange = r.dataset.r; try { const j = await (await fetch(AJAX + '?op=series&range=' + metRange, { credentials: 'same-origin' })).json(); if (j.success) D.series = j.series; } catch (x) {} render('metrics'); };
};

/* ---------- CHANGE & DEPLOYS ---------- */
BUILD.changes = b => {
  const A = D.astats || {}, deps = D.deploys || [];
  b.innerHTML = head('Change & deploys', `Code that reached this server, from the repository's deployments.`) + `
  <div class="grid g4">${[
    kpi({ l: 'Deployments listed', ic: 'ph-arrow-circle-up', v: fx(deps.length), c: 'var(--rf-accent)', foot: deps[0] ? 'latest ' + deps[0].ago : 'none recorded' }),
    kpi({ l: 'Change failure rate', ic: 'ph-warning', v: A.cfr !== null && A.cfr !== undefined ? fx(A.cfr, 1) + '%' : '—', c: 'var(--rf-warn)', foot: 'failed deployments in this list' }),
    kpi({ l: 'Alerts · 30 days', ic: 'ph-siren', v: fx(A.n30 || 0), c: 'var(--rf-bad)', foot: A.mttr !== null && A.mttr !== undefined ? 'resolved in ' + A.mttr + ' min on average' : 'no resolution times yet' }),
    kpi({ l: 'Running version', ic: 'ph-git-branch', v: h(deps[0] ? deps[0].ver : '—'), c: 'var(--rf-ok)', foot: deps[0] ? h(deps[0].branch || deps[0].env) : '' })].join('')}</div>
  ${card('Deployments', '', `<div class="tscroll"><table class="tbl">${TB(['ID', 'Version', 'Change', 'Branch', 'By', 'Result', 'When'], [deps.map(d => `<tr><td class="mono">${h(d.id)}</td><td class="mono">${h(d.ver)}</td><td style="white-space:normal">${h(d.t)}</td><td>${h(d.branch || d.env)}</td><td>${h(d.by || '—')}</td><td><span class="chip ${stChip(d.st)}">${h(d.label)}</span></td><td class="faint">${h(d.ago)}</td></tr>`).join('') || empty(7, 'No deployment recorded')])}</table></div>`, link('dev_deployments.php', 'Deployments page'), 'mt')}`;
};

/* ---------- PAYMENTS RECEIVED ---------- */
const modeColor = ['var(--rf-ok)', 'var(--rf-c-sky)', 'var(--rf-c-peri)', 'var(--rf-warn)', 'var(--rf-c-teal)', 'var(--rf-bad)', 'var(--rf-c-amber)'];
BUILD.payments = b => {
  const c = D.collect || {}, modes = c.byMode || [], it = c.intents || {};
  const diff = c.prev30 ? Math.round((c.d30 - c.prev30) / c.prev30 * 100) : null;
  b.innerHTML = head('Payments received', `Money coming in on ${h(company)}: payments recorded by staff and paid online, in GHS, after refunds. Reversed payments are counted separately.`, link('financial_sheet.php', 'Financial sheet')) + `
  <div class="grid g4">${[
    kpi({ l: 'Today', ic: 'ph-coins', v: ghs(c.today || 0), s: fx(c.nToday || 0) + ' payments', c: 'var(--rf-ok)', d: (c.days || []).slice(-14) }),
    kpi({ l: 'Last 7 days', ic: 'ph-calendar', v: ghs(c.d7 || 0), c: 'var(--rf-c-sky)', d: (c.days || []).slice(-7) }),
    kpi({ l: 'Last 30 days', ic: 'ph-chart-line', v: ghs(c.d30 || 0), s: fx(c.n30 || 0) + ' payments', c: 'var(--rf-c-peri)', d: c.days, foot: diff === null ? 'no payments the 30 days before' : (diff >= 0 ? '+' : '') + diff + '% vs the 30 days before', footC: diff === null ? '' : diff >= 0 ? 'var(--rf-ok)' : 'var(--rf-bad)' }),
    kpi({ l: 'Reversed · 30 days', ic: 'ph-arrow-u-up-left', v: ghs(c.rev30 || 0), s: fx(c.revN || 0) + ' payments', c: 'var(--rf-bad)', foot: (c.refunded30 ? ghs(c.refunded30) + ' refunded · ' : '') + (c.unchecked ? fx(c.unchecked) + ' online payments not yet checked with the gateway' : 'every online payment checked'), footC: c.unchecked ? 'var(--rf-warn)' : '' })].join('')}</div>
  <div class="grid g-8-4 mt">
    ${card('Money in per day', 'GHS · last 30 days', '<div id="payDays" style="height:220px;position:relative"></div>')}
    ${card('By payment method', '30 days', modes.length ? `<div class="donut-wrap">${donut(modes.map((m, i) => ({ n: m.n, v: m.amt, c: modeColor[i % modeColor.length] })), 120, 16)}<div class="dl" style="flex:1">${modes.map((m, i) => `<span><span class="sq" style="background:${modeColor[i % modeColor.length]}"></span>${h(m.n)}<b>${ghs(m.amt)}</b></span>`).join('')}</div></div>` : emptyBox('No payments in the last 30 days.'))}
  </div>
  <div class="grid g2 mt">
    ${card('By method', '30 days', `<div class="tscroll"><table class="tbl">${TB(['Method', '#Payments', '#Amount', 'Last'], [modes.map(m => `<tr><td>${h(m.n)}</td><td class="num">${fx(m.cnt)}</td><td class="num"><b>${ghs(m.amt)}</b></td><td class="faint">${h(m.last)}</td></tr>`).join('') || empty(4, 'No payments yet')])}</table></div>`)}
    ${card('Online checkouts', '30 days · customers paying through a gateway', `<div class="statrow"><span><b>${fx(it.total || 0)}</b><small>started</small></span><span><b class="ok-t">${fx(it.paid || 0)}</b><small>paid</small></span><span><b class="warn-t">${fx(it.open || 0)}</b><small>still open</small></span><span><b class="bad-t">${fx(it.failed || 0)}</b><small>failed or abandoned</small></span></div><div class="faint" style="font-size:12px;margin-top:10px">${fx(c.events7 || 0)} gateway callbacks received in the last 7 days.</div>`, '<button class="link" data-go="gateways">Gateways <i class="ph ph-arrow-right"></i></button>')}
  </div>
  ${card('When payments come in', 'GHS by hour of day · last 7 days', '<div id="payHours" style="height:180px;position:relative"></div>', '', 'mt')}
  ${card('Payment activity', 'newest first · who recorded each payment', `<div class="tscroll"><table class="tbl">${TB(['Time', 'Payment', 'Customer', '#Amount', 'Recorded by', 'Status'], [payRows(D.money, 40) || empty(6, 'No payments recorded yet')])}</table></div>`, '', 'mt')}`;
  areaChart('payDays', { zeroNone: 1, bars: 1, labels: c.labels, fv: v => ghs(v), series: [{ n: 'Money in', c: 'var(--rf-ok)', data: c.days }], none: 'No payments in the last 30 days' });
  areaChart('payHours', { zeroNone: 1, bars: 1, labels: Array.from({ length: 24 }, (_, i) => pad(i) + ':00'), fv: v => ghs(v), series: [{ n: 'Money in', c: 'var(--rf-c-sky)', data: c.hours }], none: 'No payments in the last 7 days' });
};

/* ---------- PAYMENT GATEWAYS ---------- */
BUILD.gateways = b => {
  const G = D.gw || [], on = G.filter(g => g.active), online = G.filter(g => g.kind === 'Online checkout');
  const ready = online.filter(g => g.active && g.keys && g.wired);
  b.innerHTML = head('Payment gateways', `The payment methods set up in ${h(company)} (Settings › Payment methods) and how each one is used. Only these methods take money on the platform.`, link('payment_methods_list.php', 'Payment methods')) + `
  <div class="grid g4">${[
    kpi({ l: 'Methods switched on', ic: 'ph-check-circle', v: fx(on.length), s: 'of ' + G.length, c: 'var(--rf-ok)' }),
    kpi({ l: 'Online gateways ready', ic: 'ph-credit-card', v: fx(ready.length), s: 'of ' + online.length, c: ready.length ? 'var(--rf-c-sky)' : 'var(--rf-warn)', foot: online.filter(g => g.active && !g.keys).length ? online.filter(g => g.active && !g.keys).length + ' switched on without keys' : 'keys in place for every active gateway', footC: online.filter(g => g.active && !g.keys).length ? 'var(--rf-bad)' : '' }),
    kpi({ l: 'Paid online · 30 days', ic: 'ph-globe-hemisphere-east', v: ghs(online.reduce((a, g) => a + g.amt, 0)), s: fx(online.reduce((a, g) => a + g.cnt, 0)) + ' payments', c: 'var(--rf-c-peri)' }),
    kpi({ l: 'Recorded by staff · 30 days', ic: 'ph-hand', v: ghs(G.filter(g => g.kind !== 'Online checkout').reduce((a, g) => a + g.amt, 0)), s: fx(G.filter(g => g.kind !== 'Online checkout').reduce((a, g) => a + g.cnt, 0)) + ' payments', c: 'var(--rf-warn)' })].join('')}</div>
  ${card('Payment methods', G.length + ' set up', `<div class="tscroll"><table class="tbl">${TB(['Method', 'How', 'Status', 'Keys', '#Payments 30 d', '#Amount 30 d', '#Checkout success', '#Callbacks', 'Last payment'], [G.map(g => `<tr><td><div class="svc"><span class="ic"><i class="ph ${g.kind === 'Online checkout' ? 'ph-credit-card' : 'ph-hand'}"></i></span><div><b style="font-size:12.5px">${h(g.n)}</b>${g.detail ? `<div class="faint" style="font-size:11px;white-space:normal;max-width:280px">${h(g.detail.slice(0, 90))}</div>` : ''}</div></div></td><td class="muted">${h(g.kind)}</td><td><span class="chip ${stChip(g.st)}">${h(g.stLabel)}</span></td><td>${g.keys === null ? '<span class="faint">not needed</span>' : g.keys ? '<span class="ok-t"><i class="ph ph-check"></i> set</span>' : '<span class="bad-t"><i class="ph ph-x"></i> missing</span>'}</td><td class="num">${fx(g.cnt)}</td><td class="num"><b>${ghs(g.amt)}</b></td><td class="num">${g.okRate !== null ? fx(g.okRate, 1) + '%' : '—'}${g.failed ? ` <span class="bad-t">(${fx(g.failed)} failed)</span>` : ''}</td><td class="num">${g.events !== null ? fx(g.events) : '—'}${g.eventLast ? `<div class="faint" style="font-size:11px">${h(g.eventLast)}</div>` : ''}</td><td class="faint">${h(g.last)}</td></tr>`).join('') || empty(9, 'No payment method is set up')])}</table></div>
    <div class="faint" style="font-size:11.5px;margin-top:8px">Keys are never shown here. Online checkout works through Paystack or Hubtel once switched on with their keys; Stripe and PayPal are listed in Payment methods but are not connected to the checkout. Cash and bank transfers are recorded by staff.</div>`, '', 'mt')}`;
};

/* ---------- THREATS & INCIDENTS ---------- */
BUILD.incidents = b => {
  const T = D.threats || {}, A = D.astats || {};
  b.innerHTML = head('Threats & incidents', 'Alerts raised by the collector, failed sign-ins, refused API calls and server errors on this platform.', link('dev_alerts.php', 'Alerts page')) + `
  <div class="grid g4">${[
    kpi({ l: 'Open alerts', ic: 'ph-siren', v: fx((D.alerts || []).length), c: (D.alerts || []).length ? 'var(--rf-warn)' : 'var(--rf-ok)', foot: fx(A.n30 || 0) + ' raised in 30 days' }),
    kpi({ l: 'Failed sign-ins · 24 h', ic: 'ph-lock-key', v: fx(T.bad24 || 0), s: fx(T.bad7 || 0) + ' in 7 days', d: T.days, c: T.bad24 ? 'var(--rf-bad)' : 'var(--rf-ok)' }),
    kpi({ l: 'Refused API calls · 24 h', ic: 'ph-plugs', v: fx(T.api401 || 0), c: T.api401 ? 'var(--rf-warn)' : 'var(--rf-ok)', foot: 'wrong or expired tokens (401 / 403)' }),
    kpi({ l: 'Server errors · 24 h', ic: 'ph-warning-octagon', v: fx(T.err5 || 0), c: T.err5 ? 'var(--rf-bad)' : 'var(--rf-ok)', foot: '5xx responses', go: 'metrics' })].join('')}</div>
  <div class="grid g-7-5 mt">
    ${card('Open alerts', '', alertList(D.alerts, 20))}
    ${card('Failed sign-ins', 'per day · 14 days', '<div id="thDays" style="height:200px;position:relative"></div>')}
  </div>
  <div class="grid g2 mt">
    ${card('Failed sign-ins by account', '7 days', `<div class="tscroll"><table class="tbl">${TB(['Username tried', '#Attempts', 'Last'], [(T.users || []).map(u => `<tr><td class="mono">${h(u.u)}</td><td class="num">${fx(u.n)}</td><td class="faint">${h(u.last)}</td></tr>`).join('') || empty(3, 'No failed sign-ins')])}</table></div>`)}
    ${card('Failed sign-ins by address', '7 days · last part of the address hidden', `<div class="tscroll"><table class="tbl">${TB(['Address', '#Attempts', '#Accounts tried', 'Last'], [(T.ips || []).map(u => `<tr><td class="mono">${h(u.ip)}</td><td class="num">${fx(u.n)}</td><td class="num">${fx(u.users)}</td><td class="faint">${h(u.last)}</td></tr>`).join('') || empty(4, 'No failed sign-ins')])}</table></div>`)}
  </div>
  <div class="grid g2 mt">
    ${card('Alert rules that fired most', '30 days', `<div class="tscroll"><table class="tbl">${TB(['Rule', 'Severity', '#Fired', '#Resolved', '#Avg minutes'], [(A.rules || []).map(r => `<tr><td style="white-space:normal">${h(r.t)}</td><td><span class="chip ${r.sev === 'Critical' ? 'bad' : r.sev === 'High' ? 'warn' : 'info'}">${h(r.sev)}</span></td><td class="num">${fx(r.fired)}</td><td class="num">${fx(r.resolved)}</td><td class="num">${r.ttr !== null ? fx(r.ttr) : '—'}</td></tr>`).join('') || empty(5, 'No alert fired in 30 days')])}</table></div>`)}
    ${card('Recently resolved', '', (A.resolved || []).map(r => `<div class="heal"><i class="ph ph-check-circle ok-t"></i><span>${h(r.t)}<br><small class="faint">${h(r.svc)} · ${r.auto ? 'resolved by itself' : 'resolved by staff'}</small></span><span class="r faint">${h(r.ago)}</span></div>`).join('') || emptyBox('Nothing resolved in 30 days.'))}
  </div>`;
  areaChart('thDays', { zeroNone: 1, bars: 1, labels: T.labels, series: [{ n: 'Failed sign-ins', c: 'var(--rf-bad)', data: T.days }], none: 'No failed sign-ins in 14 days' });
};

/* ---------- LOGS ---------- */
let logSel = null, logTail = true, logSince = D.ts || '';
BUILD.logs = b => {
  const srcs = D.sources || {};
  b.innerHTML = head('Logs explorer', 'Activity log, PHP errors, messages, scheduled jobs, request metrics, Mr. GEE runs and alerts from this server, newest first.') + `
  <div class="card" style="padding:12px 14px;margin-bottom:16px;display:flex;gap:8px;flex-wrap:wrap;align-items:center">
    <select class="sel" id="lgSrc"><option value="">All sources</option>${Object.entries(srcs).map(([k, v]) => `<option value="${h(k)}">${h(v)}</option>`).join('')}</select>
    <select class="sel" id="lgLv"><option value="">All levels</option><option>INFO</option><option>WARN</option><option>ERROR</option></select>
    <button class="btn ${logTail ? 'primary' : ''}" id="lgTail">${logTail ? '<span class="dot pulse"></span>Live tail' : '<i class="ph ph-play"></i>Resume'}</button>
    <input class="inp" id="lgQ" placeholder="Search the last 24 hours…" style="flex:1;min-width:180px">
    <span class="faint mono" id="lgCount" style="font-size:11.5px"></span>
  </div>
  <div class="grid g-7-5"><div class="card"><div class="logs loglive" id="lgList" style="max-height:620px;overflow:auto"></div></div>${card('Log details', '', '<div id="lgDetail">' + emptyBox('Choose a line.') + '</div>')}</div>`;
  const draw = () => {
    const s = $('#lgSrc').value, l = $('#lgLv').value, q = $('#lgQ').value.toLowerCase();
    const L = (D.logs || []).filter(x => (!s || x.src === s) && (!l || x.lv === l) && (!q || (x.m + ' ' + x.s).toLowerCase().includes(q)));
    $('#lgList').innerHTML = L.slice(0, 200).map(x => `<div class="logline ${logSel === x.id ? 'sel' : ''}" data-log="${h(x.id)}"><span class="t">${h((x.ts || '').slice(11, 19))}</span><span class="s">${h(x.s)}</span><span><span class="lv ${h(x.lv)}">${h(x.lv)}</span></span><span class="m">${h(x.m)}</span></div>`).join('') || emptyBox('No log lines match.');
    $('#lgCount').textContent = L.length + ' of ' + (D.logs || []).length + ' lines';
  };
  draw();
  ['lgSrc', 'lgLv'].forEach(i => $('#' + i).onchange = draw); $('#lgQ').oninput = draw;
  $('#lgTail').onclick = () => { logTail = !logTail; render('logs'); };
  $('#lgList').onclick = e => {
    const r = e.target.closest('[data-log]'); if (!r) return; logSel = r.dataset.log;
    const x = (D.logs || []).find(l => String(l.id) === logSel); if (!x) return;
    $$('.logline').forEach(el => el.classList.toggle('sel', el.dataset.log === logSel));
    $('#lgDetail').innerHTML = `<dl class="kv" style="margin-bottom:12px"><dt>Source</dt><dd>${h(srcs[x.src] || x.src)}</dd><dt>Service</dt><dd>${h(x.s)}</dd><dt>Level</dt><dd><span class="lv ${h(x.lv)}">${h(x.lv)}</span></dd><dt>Time</dt><dd class="mono">${h(x.ts)}</dd></dl><div class="cap" style="margin-bottom:6px">Message</div><p style="margin:0 0 12px;font-size:13px;white-space:pre-wrap">${h(x.m)}</p>${x.json || x.raw ? `<pre class="json">${h(x.json || x.raw)}</pre>` : ''}`;
  };
};

/* ---------- IDENTITY ---------- */
BUILD.identity = b => {
  const I = D.identity || {}, roles = I.roles || [], mx = Math.max(1, ...roles.map(r => r.v));
  b.innerHTML = head('Identity & access', `Who can sign in to ${h(company)}, with which role, and how sign-ins are going.`, link('manage_permissions.php', 'Roles & permissions')) + `
  <div class="grid g4">${[
    kpi({ l: 'Active staff', ic: 'ph-identification-badge', v: fx(I.staff || 0), c: 'var(--rf-accent)' }),
    kpi({ l: 'Administrators', ic: 'ph-crown', v: fx(I.priv || 0), c: 'var(--rf-warn)', foot: 'admin and super admin accounts' }),
    kpi({ l: 'Dormant staff', ic: 'ph-moon', v: fx(I.dormant || 0), c: I.dormant ? 'var(--rf-bad)' : 'var(--rf-ok)', foot: 'no sign-in for 90 days' }),
    kpi({ l: 'Failed sign-ins · 24 h', ic: 'ph-lock-key', v: fx(I.failed24 || 0), s: fx(I.trusted || 0) + ' users on trusted devices', c: I.failed24 ? 'var(--rf-bad)' : 'var(--rf-ok)', go: 'incidents' })].join('')}</div>
  <div class="grid g-7-5 mt">
    ${card('Sign-ins', 'last 7 days', `<div class="tscroll"><table class="tbl">${TB(['User', 'What', 'From', 'At', ''], [(I.signins || []).map(s => `<tr><td class="mono">${h(s.u)}</td><td>${h(s.sig)}</td><td class="mono faint">${h(s.from)}</td><td class="faint">${h(s.t)}</td><td><span class="chip ${stChip(s.risk)}">${s.risk === 'bad' ? 'Failed' : s.risk === 'warn' ? 'Check' : 'OK'}</span></td></tr>`).join('') || empty(5, 'No sign-in recorded in 7 days')])}</table></div>`)}
    ${card('Accounts by role', '', roles.map(r => `<div class="hrow"><span>${h(r.n)}${r.priv ? ' <span class="chip warn">admin</span>' : ''}</span><span class="hbar"><i style="width:${Math.max(2, r.v / mx * 100)}%"></i></span><b>${fx(r.v)}</b></div>`).join('') || emptyBox('No roles'))}
  </div>
  ${card('Staff', '', `<div class="tscroll"><table class="tbl">${TB(['Name', 'Role', 'Username', 'Last sign-in'], [(I.team || []).map(u => `<tr><td><div class="who"><div class="avatar sm" style="background:${h(u.c)}">${h(u.ini)}</div><b>${h(u.n)}</b></div></td><td>${h(u.r)}</td><td class="mono faint">${h(u.u)}</td><td class="faint">${h(u.last)}</td></tr>`).join('') || empty(4, 'No staff')])}</table></div>`, link('users_list.php', 'Staff'), 'mt')}`;
};

/* ---------- ISO 27001 POLICIES ---------- */
let isoF = { theme: '', st: '', q: '' };
const sigOf = id => { const a = ((D.policy || {}).annex || []).find(x => x.id === id); return a && a.sig ? ((D.policy || {}).signals || {})[a.sig] : null; };
/* ISMS requirements (clauses 4–10). Kept in the same register as Annex A, under ids C4…C10,
   so each clause has a status, an owner, notes and its own evidence. */
const CLAUSES = [
  { id: 'C4', theme: 'Clause 4', t: 'Context of the organization', need: 'Issues, interested parties and the ISMS scope', how: 'The Swift Lane platform (customer portal, staff app, payments and wallet, APIs, warehouse and delivery operations) and the people who run it.', pages: [] },
  { id: 'C5', theme: 'Clause 5', t: 'Leadership', need: 'Information security policy, roles and responsibilities', how: 'Roles and rights are set per person on the Permissions and Developer access pages; control owners are named in this register.', pages: [{ l: 'Permissions', href: 'staff_permissions.php' }] },
  { id: 'C6', theme: 'Clause 6', t: 'Planning', need: 'Risk assessment and treatment, security objectives, planned changes', how: 'Risks surface through live checks, incidents and the issues register; treatment is recorded per control here.', pages: [] },
  { id: 'C7', theme: 'Clause 7', t: 'Support', need: 'Resources, competence, awareness, communication, documented information', how: 'This register and its evidence store are the documented information; staff guidance lives in the help pages.', pages: [] },
  { id: 'C8', theme: 'Clause 8', t: 'Operation', need: 'Run the processes and the risk treatment plan', how: 'Operations run on the platform with every change written to the activity log.', pages: [{ l: 'Activity log', href: 'activity_log.php' }] },
  { id: 'C9', theme: 'Clause 9', t: 'Performance evaluation', need: 'Monitoring, internal audit (9.2), management review (9.3)', how: 'Shield monitors the server, services, logs and payments live; record internal audits and management reviews as evidence.', pages: [] },
  { id: 'C10', theme: 'Clause 10', t: 'Improvement', need: 'Nonconformity, corrective action and continual improvement', how: 'Issues & improvements in this console tracks each problem to closure with cause and action.', pages: [] }
];
const isDone = s => s && ['conforming', 'ofi'].includes(s.st);
BUILD.iso = b => {
  const P = D.policy || { annex: [], meta: {} }, C = comp(), pc = policyCounts(), A = P.annex || [];
  const M = P.meta || {}, cert = !!P.certified;
  const L = A.filter(a => { const s = C.controls[a.id]; const st = s ? s.st : 'none'; return (!isoF.theme || a.theme === isoF.theme) && (!isoF.st || st === isoF.st) && (!isoF.q || (a.id + ' ' + a.t + ' ' + a.how + ' ' + (s ? s.ownName + ' ' + s.notes : '')).toLowerCase().includes(isoF.q)); });
  const applicable = pc.total - (pc.not_applicable || 0), inPlace = (pc.conforming || 0) + (pc.ofi || 0);
  const withEv = A.filter(a => (C.evidence[a.id] || []).length).length, owned = A.filter(a => C.controls[a.id] && C.controls[a.id].ownName).length;
  const issues = C.issues || [], openI = issues.filter(x => x.st !== 'closed'), today = new Date().toISOString().slice(0, 10);
  const sig = Object.entries(P.signals || {}), sigOk = sig.filter(([, v]) => v.st === 'ok'), sigBad = sig.filter(([, v]) => ['warn', 'bad'].includes(v.st));
  const lastAt = Object.values(C.controls).map(c => c.at || '').sort().pop();
  const clauseDone = CLAUSES.filter(c => isDone(C.controls[c.id])).length;
  /* the road to a certificate: each stage reads from the register, the rest from the certification details */
  const stage = (done, started) => done ? 'ok' : started ? 'run' : 'wait';
  const steps = [
    ['Scope & policies', 'clauses 4–7', stage(['C4', 'C5', 'C6', 'C7'].every(k => isDone(C.controls[k])), ['C4', 'C5', 'C6', 'C7'].some(k => C.controls[k]) || pc.none < pc.total)],
    ['Controls in place', pc.pct + '% of applicable', stage(pc.pct >= 90, inPlace > 0)],
    ['Evidence collected', withEv + ' of ' + applicable + ' controls', stage(applicable && withEv >= applicable * .8, withEv > 0)],
    ['Internal audit', M['internal audit'] || 'clause 9.2', stage(!!M['internal audit'], !!C.controls.C9)],
    ['Management review', M['management review'] || 'clause 9.3', stage(!!M['management review'], false)],
    ['Stage 1 audit', M['stage 1 audit'] || 'documentation review', stage(!!M['stage 1 audit'], false)],
    ['Stage 2 audit', M['stage 2 audit'] || 'on-site audit', stage(!!M['stage 2 audit'], false)],
    ['Certified', cert ? (M['valid until'] ? 'valid until ' + M['valid until'] : 'certificate recorded') : 'not yet', cert ? 'ok' : 'wait']];
  const doneN = steps.filter(x => x[2] === 'ok').length, pipeP = Math.round(Math.max(0, doneN - .5) / (steps.length - 1) * 100);
  const kvRows = [['Standard', 'ISO/IEC 27001:2022'], ['Status', cert ? 'Certified' : 'Not certified · run to ISO 27001 policies']]
    .concat(Object.entries(M).filter(([k]) => k !== 'certified').map(([k, v]) => [k.replace(/^\w/, c => c.toUpperCase()), v]))
    .concat([['Register', `${pc.total - pc.none} of ${pc.total} controls assessed`], ['Last update', lastAt || 'never']]);
  const stats = [['Implemented', inPlace, 'var(--rf-ok)', 'conforming'], ['Partly', pc.partial || 0, 'var(--rf-warn)', 'partial'], ['Planned', pc.planned || 0, 'var(--rf-info)', 'planned'], ['Not implemented', (pc.gap || 0) + (pc.minor_nc || 0), 'var(--rf-bad)', 'gap'], ['Not applicable', pc.not_applicable || 0, 'var(--rf-faint)', 'not_applicable'], ['Not assessed', pc.none || 0, 'var(--rf-line)', 'none']];
  const reviews = Object.entries(C.controls).filter(([, c]) => c.review).map(([k, c]) => ({ k, d: c.review, own: c.ownName })).sort((x, y) => x.d.localeCompare(y.d)).slice(0, 8);
  const ttl = id => { const a = A.find(x => x.id === id) || CLAUSES.find(x => x.id === id); return a ? a.t : ''; };
  const stChipOf = s => `<span class="chip ${ISO_ST_C[s ? s.st : 'none']}">${h(s ? ISO_ST[s.st] || s.st : 'Not assessed')}</span>`;
  const issueRow = x => `<tr class="click" data-issue="${x.id}"><td class="mono">${h(x.ref)}</td><td>${h(ISSUE_T[x.type] || x.typeLabel)}</td><td style="white-space:normal">${h(x.t)}</td><td class="mono">${x.ctl ? (/^C/.test(x.ctl) ? 'Clause ' + h(x.ctl.slice(1)) : 'A.' + h(x.ctl)) : '—'}</td><td>${h(x.ownName || '—')}</td><td class="${x.due && x.due < today && x.st !== 'closed' ? 'bad-t' : 'faint'}">${x.due ? fdate(x.due) : '—'}</td><td><span class="chip ${x.st === 'closed' ? 'ok' : x.st === 'in_progress' ? 'warn' : 'info'}">${h(x.st.replace('_', ' '))}</span></td></tr>`;
  const capa = issues.filter(x => x.type !== 'ofi'), ofis = issues.filter(x => x.type === 'ofi');
  b.innerHTML = head('ISO/IEC 27001:2022 — Readiness & policy register', `${h(company)} is <b class="${cert ? 'ok-t' : 'warn-t'}">${cert ? 'certified' : 'not certified'}</b>${cert ? '' : ' and runs the platform to ISO 27001:2022 policies'}. Requirements, Statement of Applicability, evidence and corrective actions in one place.`, `<button class="btn" id="isoCsv"><i class="ph ph-table"></i>Export SoA</button>${can('compliance') ? '<button class="btn" id="isoMeta"><i class="ph ph-gear"></i>Certification details</button>' : ''}`) + `
  <div class="grid g-5-7">
    <div class="card cert ${cert ? '' : 'nc'}"><div class="certseal"><i class="ph ${cert ? 'ph-seal-check' : 'ph-certificate'}"></i></div>
      <div class="cap">${cert ? 'Certificate of registration' : 'Certification status'}</div>
      <h3 style="font-size:20px;margin:6px 0 2px">ISO/IEC 27001:2022</h3><div class="muted" style="font-size:12.5px">${h(company)} · Swift Lane platform</div>
      <div class="cert-badge ${cert ? 'ok' : ''}"><i class="ph ${cert ? 'ph-seal-check' : 'ph-shield-warning'}"></i>${cert ? 'Certified' : 'Not certified'}</div>
      <p class="muted" style="margin:0 0 4px;font-size:12.5px;max-width:520px">${h(P.statement)}</p>
      <dl class="kv mt">${kvRows.map(([k, v]) => `<dt>${h(k)}</dt><dd>${h(v)}</dd>`).join('')}</dl></div>
    <div class="card"><div class="chead"><h3>Readiness</h3><span class="chip ${pc.pct >= 90 ? 'ok' : pc.pct >= 50 ? 'warn' : 'info'}">${pc.pct}% of applicable controls in place</span></div>
      <div class="statmini">
        <div><small>Controls in place</small><b>${inPlace}<span class="faint" style="font-size:13px"> / ${applicable}</span></b></div>
        <div><small>With evidence</small><b>${withEv}</b></div>
        <div><small>Owners named</small><b>${owned}</b></div>
        <div><small>Open issues</small><b class="${openI.length ? 'warn-t' : ''}">${openI.length}</b></div></div>
      <div class="isobar mt">${stats.filter(x => x[1]).map(x => `<i class="click" data-isost="${x[3]}" title="${x[0]}: ${x[1]}" style="flex:${x[1]};background:${x[2]}"></i>`).join('')}</div>
      <div class="dl isodl">${stats.map(x => `<span class="click" data-isost="${x[3]}"><span class="sq" style="background:${x[2]}"></span>${x[0]}<b>${x[1]}</b></span>`).join('')}</div>
      <div class="cap mt" style="margin-bottom:6px">Scope</div><p style="margin:0;font-size:13px" class="muted">${h((C.controls.C4 && C.controls.C4.notes) || CLAUSES[0].how)}</p>
      <div class="cap mt" style="margin-bottom:6px">Where we stand</div><p style="margin:0;font-size:13px">${cert ? 'A certificate is recorded. Keep the register and evidence current for surveillance audits.' : `Not certified. ${inPlace} of ${applicable} applicable controls are in place, ${clauseDone} of 7 ISMS clauses are met and ${fx(pc.ev)} evidence item${pc.ev === 1 ? '' : 's'} are on file. ${sigBad.length ? sigBad.length + ' live check' + (sigBad.length === 1 ? ' needs' : 's need') + ' attention.' : 'All live checks pass.'}`}</p></div>
  </div>
  <div class="card mt"><div class="chead"><h3>Road to certification</h3><span class="sub">${doneN} of ${steps.length} stages done</span></div><div class="pipe" style="--p:${pipeP}%">${steps.map(([t, sub, st]) => `<div class="st ${st}"><span class="c"><i class="ph ${st === 'ok' ? 'ph-check' : st === 'run' ? 'ph-circle-notch' : 'ph-circle-dashed'}"></i></span><b>${h(t)}</b><small>${h(sub)}</small></div>`).join('')}</div></div>
  <div class="grid g-7-5 mt">
    <div class="card"><div class="chead"><h3>Clauses 4–10 — ISMS requirements</h3><span class="sub">${clauseDone} of 7 met · click to update and add evidence</span></div><div class="tscroll"><table class="tbl">${TB(['Clause', 'What it requires', 'Owner', 'Status', '#Evidence'], [CLAUSES.map(c => { const s = C.controls[c.id]; return `<tr class="click" data-ctl="${c.id}"><td style="white-space:normal;min-width:170px"><span class="mono faint">${c.id.slice(1)}</span> <b style="font-size:12.8px">${h(c.t)}</b></td><td class="muted" style="white-space:normal;font-size:12px">${h(c.need)}</td><td>${h(s && s.ownName || '—')}</td><td>${stChipOf(s)}</td><td class="num">${(C.evidence[c.id] || []).length || '<span class="faint">0</span>'}</td></tr>`; }).join('')])}</table></div></div>
    <div class="card"><div class="chead"><h3>Annex A by theme</h3><span class="sub">${pc.total} controls</span></div>
      ${['Organizational', 'People', 'Physical', 'Technological'].map(t => { const T = A.filter(a => a.theme === t), done = T.filter(a => isDone(C.controls[a.id])).length, na = T.filter(a => C.controls[a.id] && C.controls[a.id].st === 'not_applicable').length; const p = T.length - na ? Math.round(done / (T.length - na) * 100) : 0; return `<div class="hrow click" data-isotheme="${t}"><span>${t} <small class="faint">${done}/${T.length - na}</small></span><span class="hbar"><i style="width:${p}%"></i></span><b>${p}%</b></div>`; }).join('')}
      <div class="cap mt" style="margin-bottom:8px">Strengths · live checks passing</div>
      <div class="sl-list">${sigOk.map(([, v]) => `<div class="sl-row"><i class="ph ph-check-circle ok-t"></i><div><small style="color:var(--rf-text)">${h(v.l)}</small></div></div>`).join('') || '<div class="faint" style="font-size:12.5px">No live check passes yet.</div>'}</div></div>
  </div>
  <div class="card mt"><div class="chead"><h3>Nonconformities &amp; corrective actions</h3><span class="chip ${capa.filter(x => x.st !== 'closed').length ? 'warn' : 'ok'}">${capa.filter(x => x.st === 'closed').length} / ${capa.length} closed</span>${can('compliance') ? '<div class="right"><button class="btn sm" data-newissue=""><i class="ph ph-plus"></i>Raise issue</button></div>' : ''}</div><div class="tscroll"><table class="tbl">${TB(['Ref', 'Type', 'Finding', 'Against', 'Owner', 'Due', 'Status'], [capa.map(issueRow).join('') || empty(7, 'No nonconformity raised. Raise one from any control when something is found.')])}</table></div></div>
  <div class="grid g2 mt">
    <div class="card"><div class="chead"><h3>Opportunities for improvement</h3><span class="sub">${ofis.length} noted</span></div><div class="tscroll"><table class="tbl">${TB(['Ref', 'Type', 'Improvement', 'Against', 'Owner', 'Due', 'Status'], [ofis.map(issueRow).join('') || empty(7, 'None noted yet')])}</table></div></div>
    <div class="card watch"><div class="chead"><i class="ph ph-binoculars warn-t" style="font-size:20px"></i><h3>Watch-list · live checks</h3></div><p class="muted" style="margin:0 0 10px;font-size:12.8px">Checks this server runs against the controls. Anything here would be raised by an auditor.</p>
      <div class="sl-list">${sigBad.map(([k, v]) => { const ctl = A.filter(a => a.sig === k).map(a => 'A.' + a.id); return `<div class="sl-row"><i class="ph ph-warning-circle ${v.st === 'bad' ? 'bad-t' : 'warn-t'}"></i><div style="min-width:0;flex:1"><b>${h(v.l)}</b><small>${ctl.length ? 'Affects ' + h(ctl.join(', ')) : 'Platform check'}</small></div></div>`; }).join('') || '<div class="sl-row"><i class="ph ph-check-circle ok-t"></i><div><b>Nothing on the watch-list</b><small>Every live check passes</small></div></div>'}</div></div>
  </div>
  <div class="card mt"><div class="chead"><h3>Statement of Applicability — all ${A.length} Annex A controls</h3><span class="sub">${L.length} shown · click a control to see how it is met and add evidence</span><div class="right">
    <select class="sel" id="isoTheme"><option value="">All themes</option>${['Organizational', 'People', 'Physical', 'Technological'].map(t => `<option${isoF.theme === t ? ' selected' : ''}>${t}</option>`).join('')}</select>
    <select class="sel" id="isoSt"><option value="">All statuses</option>${Object.entries(ISO_ST).map(([k, v]) => `<option value="${k}"${isoF.st === k ? ' selected' : ''}>${h(v)}</option>`).join('')}<option value="none"${isoF.st === 'none' ? ' selected' : ''}>Not assessed</option></select>
    <input class="inp" id="isoQ" placeholder="Search controls…" value="${h(isoF.q)}" style="width:180px"></div></div>
    <div class="tscroll" style="max-height:640px;overflow:auto"><table class="tbl">${TB(['Control', 'How Swift Lane meets it', 'Live check', 'Owner', 'Status', '#Evidence', 'Review'], [L.map(a => { const s = C.controls[a.id], sg = sigOf(a.id), ev = (C.evidence[a.id] || []).length; return `<tr class="click" data-ctl="${a.id}"><td style="white-space:normal;min-width:200px"><span class="mono faint">A.${a.id}</span> <b style="font-size:12.8px">${h(a.t)}</b><div class="faint" style="font-size:11px">${a.theme}</div></td><td style="white-space:normal;font-size:12px;max-width:340px" class="muted">${a.how ? h(a.how) : '<span class="faint">Met by policy and procedure: add the evidence</span>'}</td><td style="white-space:normal;font-size:11.5px">${sg ? `<span class="${sg.st === 'ok' ? 'ok-t' : sg.st === 'warn' ? 'warn-t' : sg.st === 'bad' ? 'bad-t' : 'faint'}"><i class="ph ${sg.st === 'ok' ? 'ph-check-circle' : 'ph-warning-circle'}"></i> ${h(sg.l)}</span>` : '<span class="faint">—</span>'}</td><td>${h(s && s.ownName || '—')}</td><td>${stChipOf(s)}</td><td class="num">${ev || '<span class="faint">0</span>'}</td><td class="faint">${s && s.review ? fdate(s.review) : '—'}</td></tr>`; }).join('') || empty(7, 'No control matches')])}</table></div></div>
  <div class="grid g2 mt">
    <div class="card"><div class="chead"><h3>Reviews coming up</h3><span class="sub">next review date per control</span></div><div class="sl-list">${reviews.map(r => `<div class="sl-row click" data-ctl="${h(r.k)}"><i class="ph ph-calendar ${r.d < today ? 'bad-t' : ''}"></i><div style="min-width:0;flex:1"><b>${/^C/.test(r.k) ? 'Clause ' + h(r.k.slice(1)) : 'A.' + h(r.k)} · ${h(ttl(r.k))}</b><small>${fdate(r.d)}${r.d < today ? ' · overdue' : ''} · ${h(r.own || 'no owner')}</small></div></div>`).join('') || '<div class="faint" style="font-size:12.5px">No review date set. Set one in any control.</div>'}</div></div>
    <div class="card"><div class="chead"><h3>Management review inputs</h3><span class="sub">Clause 9.3 · live</span></div><dl class="kv">
      <dt>Register status</dt><dd>${inPlace} implemented · ${pc.partial || 0} partly · ${(pc.gap || 0) + (pc.minor_nc || 0)} not implemented · ${pc.none} not assessed</dd>
      <dt>Issues</dt><dd>${openI.length} open · ${openI.filter(x => x.due && x.due < today).length} overdue · ${issues.length - openI.length} closed</dd>
      <dt>Live checks</dt><dd>${sigOk.length} passing · ${sigBad.length} need attention</dd>
      <dt>Evidence</dt><dd>${fx(pc.ev)} item${pc.ev === 1 ? '' : 's'} on ${withEv} control${withEv === 1 ? '' : 's'}</dd>
      <dt>Internal audit</dt><dd>${h(M['internal audit'] || 'Not yet recorded')}</dd>
      <dt>Last review</dt><dd>${h(M['management review'] || 'Not yet recorded')}</dd></dl>
      ${can('compliance') ? '<div class="faint" style="font-size:11.5px;margin-top:8px">Record audit and review dates under Certification details (e.g. “internal audit”, “management review”).</div>' : ''}</div>
  </div>`;
  $('#isoTheme').onchange = e => { isoF.theme = e.target.value; render('iso'); };
  $('#isoSt').onchange = e => { isoF.st = e.target.value; render('iso'); };
  $('#isoQ').oninput = e => { isoF.q = e.target.value.toLowerCase(); clearTimeout(window._isoT); window._isoT = setTimeout(() => { render('iso'); const q = $('#isoQ'); q.focus(); q.setSelectionRange(q.value.length, q.value.length); }, 250); };
  $$('[data-isost]', b).forEach(x => x.onclick = () => { isoF.st = x.dataset.isost; render('iso'); $('#isoSt').scrollIntoView({ behavior: 'smooth', block: 'center' }); });
  $$('[data-isotheme]', b).forEach(x => x.onclick = () => { isoF.theme = x.dataset.isotheme; render('iso'); $('#isoTheme').scrollIntoView({ behavior: 'smooth', block: 'center' }); });
  $('#isoCsv').onclick = () => {
    const rows = [['Control', 'Title', 'Theme', 'Status', 'Owner', 'Review', 'Evidence items', 'How Swift Lane meets it', 'Notes']].concat(CLAUSES.concat(A).map(a => { const s = C.controls[a.id] || {}; return [/^C/.test(a.id) ? 'Clause ' + a.id.slice(1) : 'A.' + a.id, a.t, a.theme, s.st ? ISO_ST[s.st] : 'Not assessed', s.ownName || '', s.review || '', (C.evidence[a.id] || []).length, a.how, s.notes || '']; }));
    const csv = rows.map(r => r.map(v => '"' + String(v).replace(/"/g, '""') + '"').join(',')).join('\r\n');
    const el = document.createElement('a'); el.href = URL.createObjectURL(new Blob(['﻿' + csv], { type: 'text/csv' })); el.download = 'swiftlane-iso27001-soa.csv'; el.click();
  };
  const mb = $('#isoMeta'); if (mb) mb.onclick = metaDrawer;
};
function controlDrawer(id) {
  const P = D.policy || {}, a = (P.annex || []).find(x => x.id === id) || CLAUSES.find(x => x.id === id); if (!a) return;
  const C = comp(), s = C.controls[id] || {}, ev = C.evidence[id] || [], issues = (C.issues || []).filter(x => x.ctl === id), sg = sigOf(id);
  openDrawer(`<div class="dh"><div style="flex:1;min-width:0"><div style="display:flex;gap:6px;flex-wrap:wrap;align-items:center"><span class="mono faint">ISO/IEC 27001:2022 · ${/^C/.test(id) ? 'Clause ' + h(id.slice(1)) : 'A.' + h(id) + ' · ' + h(a.theme)}</span><span class="chip ${ISO_ST_C[s.st || 'none']}">${h(s.st ? ISO_ST[s.st] : 'Not assessed')}</span></div><h3 style="font-size:17px;margin-top:6px">${h(a.t)}</h3></div><button class="iconbtn" data-close><i class="ph ph-x"></i></button></div>
  <div class="db sl-form">
    <div class="cap">How Swift Lane meets it</div>
    <p style="margin:0;font-size:13px">${a.how ? h(a.how) : 'No platform feature covers this control: it is met by policy and procedure. Record how below and upload the evidence.'}</p>
    ${sg ? `<div class="sl-row"><i class="ph ${sg.st === 'ok' ? 'ph-check-circle ok-t' : 'ph-warning-circle warn-t'}"></i><div><b>Live check</b><small>${h(sg.l)}</small></div></div>` : ''}
    ${(a.pages || []).length ? `<div style="display:flex;gap:6px;flex-wrap:wrap">${a.pages.map(p => `<a class="btn sm" href="${h(p.href)}" target="_blank"><i class="ph ph-link"></i>${h(p.l)}</a>`).join('')}</div>` : ''}
    ${can('compliance') ? '' : roNote('compliance')}
    <div class="cap">Status</div>
    <div class="sl-grid2">
      <label>Status<select class="sl-in" id="cSt"${dis('compliance')}>${optList(ISO_ST, s.st || 'planned')}</select></label>
      <label>Owner<select class="sl-in" id="cOwn"${dis('compliance')}><option value="">— nobody —</option>${(D.admins || []).map(x => `<option value="${x.id}"${+s.own === x.id ? ' selected' : ''}>${h(x.n)}</option>`).join('')}</select></label>
      <label>Next review<input class="sl-in" type="date" id="cRev" value="${h(s.review || '')}"${dis('compliance')}></label>
      <label>Last change<span class="sl-static">${s.by ? h(s.by) + ' · ' + h(s.at) : 'never'}</span></label>
    </div>
    <label>Policy and how it works here<textarea class="sl-in" id="cNotes" rows="4" maxlength="4000"${dis('compliance')} placeholder="The policy, where it is written down, who does what, known gaps">${h(s.notes || '')}</textarea></label>
    ${can('compliance') ? '<div><button class="btn primary" id="cSave"><i class="ph ph-floppy-disk"></i>Save control</button></div>' : ''}
    <div class="cap">Evidence <span class="faint" style="text-transform:none;letter-spacing:0">· ${ev.length} item${ev.length === 1 ? '' : 's'}</span></div>
    <div class="sl-list">${ev.map(e => `<div class="sl-row"><i class="ph ${e.file ? 'ph-file-text' : 'ph-link'}"></i><div style="min-width:0;flex:1"><b>${e.url ? `<a href="${h(e.url)}" target="_blank" rel="noopener noreferrer">${h(e.t)}</a>` : `<a href="${SHIELD}?op=file&id=${e.id}">${h(e.t)}</a>`}</b><small>${e.file ? h(e.file) + ' · ' + Math.max(1, Math.round(e.size / 1024)) + ' KB · ' : ''}${h(e.by)} · ${h(e.date)}${e.note ? ' · ' + h(e.note) : ''}</small></div>${can('compliance') ? `<button class="iconbtn" title="Remove" data-evdel="${e.id}"><i class="ph ph-x"></i></button>` : ''}</div>`).join('') || '<div class="faint" style="font-size:12.5px">No evidence yet.</div>'}</div>
    ${can('compliance') ? `<div class="sl-add"><div class="sl-grid2"><label>Title<input class="sl-in" id="eT" maxlength="190" placeholder="e.g. Access control policy v1.2"></label><label>Link (https)<input class="sl-in" id="eU" placeholder="https://…"></label></div>
      <div class="sl-grid2"><label>or upload a file (10 MB: PDF, image, Word, Excel, CSV, ZIP…)<input class="sl-in" type="file" id="eF" accept=".pdf,.png,.jpg,.jpeg,.webp,.txt,.csv,.xlsx,.docx,.zip,.json,.log"></label><label>Note<input class="sl-in" id="eN" maxlength="500"></label></div>
      <div><button class="btn" id="eAdd"><i class="ph ph-paperclip"></i>Add evidence</button></div></div>` : ''}
    <div class="cap">Issues on this control</div>
    <div class="sl-list">${issues.map(x => `<div class="sl-row click" data-issue="${x.id}"><span class="chip ${x.st === 'closed' ? 'ok' : 'info'}">${h(x.typeLabel)}</span><div style="min-width:0;flex:1"><b>${h(x.t)}</b><small>${h(x.ref)} · ${h(x.ownName || 'no owner')} · ${h(x.st.replace('_', ' '))}${x.due ? ' · due ' + fdate(x.due) : ''}</small></div></div>`).join('') || '<div class="faint" style="font-size:12.5px">None raised.</div>'}</div>
    ${can('compliance') ? `<div><button class="btn" data-newissue="${h(id)}"><i class="ph ph-plus"></i>Raise issue</button></div>` : ''}
  </div>`);
  const sv = $('#cSave'); if (sv) sv.onclick = async () => { sv.disabled = true; const j = await post(SHIELD, { op: 'control_save', fw: 'iso', id, status: $('#cSt').value, owner_id: $('#cOwn').value, review_on: $('#cRev').value, notes: $('#cNotes').value }); sv.disabled = false; if (j.success) afterCompliance(j, () => controlDrawer(id)); };
  const ad = $('#eAdd'); if (ad) ad.onclick = async () => { const fd = new FormData(); fd.append('op', 'evidence_add'); fd.append('fw', 'iso'); fd.append('id', id); fd.append('title', $('#eT').value); fd.append('url', $('#eU').value); fd.append('note', $('#eN').value); const f = $('#eF').files[0]; if (f) fd.append('file', f); ad.disabled = true; const j = await post(SHIELD, fd); ad.disabled = false; if (j.success) afterCompliance(j, () => controlDrawer(id)); };
  $$('#drawer [data-evdel]').forEach(x => x.onclick = async () => { if (!await ask('Remove this evidence item? It stays in the audit trail.', 'Remove')) return; const j = await post(SHIELD, { op: 'evidence_delete', id: x.dataset.evdel }); if (j.success) afterCompliance(j, () => controlDrawer(id)); });
}
const ISSUE_T = { nc_major: 'Major nonconformity', nc_minor: 'Minor nonconformity', ofi: 'Improvement', exception: 'Exception', request: 'Auditor request', issue: 'Issue' };
function issueDrawer(issue, ctl) {
  const x = issue || { type: 'issue', sev: 'medium', st: 'open', ctl: ctl || '', t: '', detail: '', cause: '', action: '', own: 0, due: '' };
  openDrawer(`<div class="dh"><div style="flex:1;min-width:0"><div class="mono faint">${issue ? h(issue.ref) + ' · raised by ' + h(issue.by) + ' · ' + h(issue.at) : 'New issue'}</div><h3 style="font-size:17px;margin-top:4px">${issue ? h(issue.t) : 'Raise an issue'}</h3></div><button class="iconbtn" data-close><i class="ph ph-x"></i></button></div>
  <div class="db sl-form">${can('compliance') ? '' : roNote('compliance')}
    <div class="sl-grid2">
      <label>Type<select class="sl-in" id="iTy"${dis('compliance')}>${optList(ISSUE_T, x.type)}</select></label>
      <label>Control (Annex A)<input class="sl-in" id="iCtl" value="${h(x.ctl)}" placeholder="e.g. 5.18" maxlength="20"${dis('compliance')}></label>
      <label>Severity<select class="sl-in" id="iSev"${dis('compliance')}>${optList({ critical: 'Critical', high: 'High', medium: 'Medium', low: 'Low' }, x.sev)}</select></label>
      <label>Owner<select class="sl-in" id="iOwn"${dis('compliance')}><option value="">— nobody —</option>${(D.admins || []).map(a => `<option value="${a.id}"${+x.own === a.id ? ' selected' : ''}>${h(a.n)}</option>`).join('')}</select></label>
      <label>Due<input class="sl-in" type="date" id="iDue" value="${h(x.due || '')}"${dis('compliance')}></label>
      <label>Status<select class="sl-in" id="iSt"${dis('compliance')}>${optList({ open: 'Open', in_progress: 'In progress', closed: 'Closed' }, x.st)}</select></label>
    </div>
    <label>Title<input class="sl-in" id="iT" value="${h(x.t)}" maxlength="190"${dis('compliance')}></label>
    <label>What was found<textarea class="sl-in" id="iD" rows="3"${dis('compliance')}>${h(x.detail || '')}</textarea></label>
    <label>Root cause<textarea class="sl-in" id="iC" rows="2"${dis('compliance')}>${h(x.cause || '')}</textarea></label>
    <label>Action<textarea class="sl-in" id="iA" rows="2"${dis('compliance')}>${h(x.action || '')}</textarea></label>
    ${can('compliance') ? '<div><button class="btn primary" id="iSave"><i class="ph ph-floppy-disk"></i>Save issue</button></div>' : ''}
  </div>`);
  const sv = $('#iSave'); if (sv) sv.onclick = async () => { sv.disabled = true; const j = await post(SHIELD, { op: 'issue_save', issue_id: issue ? issue.id : '', fw: 'iso', ctl: $('#iCtl').value.trim().replace(/^A\./i, ''), type: $('#iTy').value, severity: $('#iSev').value, owner_id: $('#iOwn').value, due_on: $('#iDue').value, status: $('#iSt').value, title: $('#iT').value, detail: $('#iD').value, cause: $('#iC').value, action: $('#iA').value }); sv.disabled = false; if (j.success) afterCompliance(j, closeAll); };
}
function metaDrawer() {
  const meta = Object.assign({ certified: 'no' }, (D.policy || {}).meta || {});
  const rows = Object.entries(meta).filter(([k]) => k !== 'certified');
  openDrawer(`<div class="dh"><div style="flex:1"><div class="mono faint">ISO/IEC 27001:2022</div><h3 style="font-size:17px;margin-top:4px">Certification details</h3></div><button class="iconbtn" data-close><i class="ph ph-x"></i></button></div>
  <div class="db sl-form">
    <p class="muted" style="margin:0;font-size:12.8px">Swift Lane shows <b>Not certified</b> until a certificate is recorded here: choose Yes and give the certificate number. Until then the register describes the policies the platform is run to.</p>
    <label>Certified<select class="sl-in" id="mCert"><option value="no"${meta.certified !== 'yes' ? ' selected' : ''}>No</option><option value="yes"${meta.certified === 'yes' ? ' selected' : ''}>Yes, a certificate has been issued</option></select></label>
    <div id="mRows">${(rows.length ? rows : [['certificate number', ''], ['certification body', ''], ['valid until', ''], ['scope', '']]).map(([k, v]) => `<div class="sl-grid2 sl-meta"><input class="sl-in" value="${h(k)}" maxlength="60"><input class="sl-in" value="${h(v)}" maxlength="500"></div>`).join('')}</div>
    <div style="display:flex;gap:8px"><button class="btn" id="mAdd"><i class="ph ph-plus"></i>Add line</button><button class="btn primary" id="mSave"><i class="ph ph-floppy-disk"></i>Save details</button></div>
    <div class="faint" style="font-size:11.5px">Clear a label to remove its line. Lines show under the certification status, e.g. target date or the consultant helping you.</div></div>`);
  $('#mAdd').onclick = () => $('#mRows').insertAdjacentHTML('beforeend', '<div class="sl-grid2 sl-meta"><input class="sl-in" maxlength="60" placeholder="Label"><input class="sl-in" maxlength="500" placeholder="Value"></div>');
  $('#mSave').onclick = async () => { const k = ['certified'], v = [$('#mCert').value]; $$('#mRows .sl-meta').forEach(r => { const i = r.querySelectorAll('input'); if (i[0].value.trim()) { k.push(i[0].value.trim().toLowerCase()); v.push(i[1].value); } }); const j = await post(SHIELD, { op: 'meta_save', fw: 'iso', k, v }); if (j.success) { await pull(); closeAll(); } };
}
async function afterCompliance(j, then) { if (j.compliance) D.compliance = j.compliance; await pull(); chrome(); render(cur); then && then(); }

/* ---------- ISSUES & IMPROVEMENTS ---------- */
BUILD.issues = b => {
  const I = comp().issues || [], dev = (D.issues || {}).list || [];
  const open = I.filter(x => x.st !== 'closed');
  b.innerHTML = head('Issues & improvements', 'Problems and improvements raised against the ISO 27001 register, and the developer issue list.', can('compliance') ? '<button class="btn primary" id="newIssue"><i class="ph ph-plus"></i>Raise issue</button>' : '') + `
  <div class="grid g4">${[
    kpi({ l: 'Open register issues', ic: 'ph-wrench', v: fx(open.length), c: open.length ? 'var(--rf-warn)' : 'var(--rf-ok)' }),
    kpi({ l: 'Overdue', ic: 'ph-clock-countdown', v: fx(open.filter(x => x.due && x.due < new Date().toISOString().slice(0, 10)).length), c: 'var(--rf-bad)' }),
    kpi({ l: 'Closed', ic: 'ph-check-circle', v: fx(I.length - open.length), c: 'var(--rf-ok)' }),
    kpi({ l: 'Developer issues open', ic: 'ph-warning-octagon', v: fx((D.issues || {}).open || 0), c: 'var(--rf-c-peri)' })].join('')}</div>
  ${card('Register issues', I.length + ' raised', `<div class="tscroll"><table class="tbl">${TB(['Ref', 'Type', 'Issue', 'Control', 'Severity', 'Owner', 'Due', 'Status'], [I.map(x => `<tr class="click" data-issue="${x.id}"><td class="mono">${h(x.ref)}</td><td>${h(ISSUE_T[x.type] || x.typeLabel)}</td><td style="white-space:normal">${h(x.t)}</td><td class="mono">${x.ctl ? 'A.' + h(x.ctl) : '—'}</td><td><span class="chip ${x.sev === 'critical' ? 'bad' : x.sev === 'high' ? 'warn' : 'info'}">${h(x.sev)}</span></td><td>${h(x.ownName || '—')}</td><td class="faint">${x.due ? fdate(x.due) : '—'}</td><td><span class="chip ${x.st === 'closed' ? 'ok' : x.st === 'in_progress' ? 'warn' : 'info'}">${h(x.st.replace('_', ' '))}</span></td></tr>`).join('') || empty(8, 'No issue raised yet')])}</table></div>`, '', 'mt')}
  ${card('Developer issues', '', `<div class="tscroll"><table class="tbl">${TB(['Ref', 'Issue', 'Severity', 'Status', 'Raised'], [dev.map(x => `<tr><td class="mono">${h(x.id)}</td><td style="white-space:normal">${h(x.t)}</td><td>${h(x.sev)}</td><td><span class="chip ${['resolved', 'closed'].includes(x.st) ? 'ok' : 'info'}">${h(x.st.replace('_', ' '))}</span></td><td class="faint">${h(x.ago)}</td></tr>`).join('') || empty(5, 'No developer issue recorded')])}</table></div>`, link('dev_issues.php', 'Issues page'), 'mt')}`;
  const n = $('#newIssue'); if (n) n.onclick = () => issueDrawer(null, '');
};

/* ---------- AI & AUTOMATIONS ---------- */
BUILD.ai = b => {
  const A = D.ai || {}, au = D.autos || { list: [] };
  b.innerHTML = head('Mr. GEE & automations', `Mr. GEE and the automatic rules that run on ${h(company)}.`, link('ai_center.php', 'Mr. GEE centre')) + `
  <div class="grid g4">${[
    kpi({ l: 'Mr. GEE', ic: 'ph-sparkle', v: A.enabled ? 'On' : 'Off', s: A.enabled ? h(A.provider + ' · ' + A.model) : '', c: A.enabled ? (A.keySet ? 'var(--rf-ok)' : 'var(--rf-warn)') : 'var(--rf-faint)', foot: A.enabled ? (A.keySet ? 'key set on the server · ' + (A.audience === 'staff' ? 'staff only' : 'staff and customers') : 'no key set: answers fall back to account data') : 'switched off in the Mr. GEE centre', footC: A.enabled && !A.keySet ? 'var(--rf-warn)' : '' }),
    kpi({ l: 'Questions · 30 days', ic: 'ph-robot', v: fx(A.msgs30 || 0), s: fx(A.convs30 || 0) + ' conversations', c: 'var(--rf-c-sky)' }),
    kpi({ l: 'Mr. GEE calls · 30 days', ic: 'ph-cpu', v: fx(A.runs30 || 0), s: A.tokens30 ? fx(A.tokens30) + ' tokens' : '', c: 'var(--rf-c-peri)', foot: A.ms !== null && A.ms !== undefined ? 'answers in ' + fx(A.ms) + ' ms on average' : '' }),
    kpi({ l: 'Automations on', ic: 'ph-lightning', v: fx((au.list || []).filter(x => x.on).length), s: 'of ' + (au.list || []).length, c: 'var(--rf-warn)', foot: fx(au.runs24 || 0) + ' runs in 24 h' })].join('')}</div>
  <div class="grid g-7-5 mt">
    ${card('Automations', 'when this happens, do that', `<div class="tscroll"><table class="tbl">${TB(['Automation', 'When', 'Does', '#Runs 24 h', '#Total', 'Last run', ''], [(au.list || []).map(x => `<tr><td style="white-space:normal"><b style="font-size:12.5px">${h(x.n)}</b></td><td class="mono faint" style="font-size:11.5px">${h(x.trig)}</td><td class="muted">${h(x.act)}</td><td class="num">${fx(x.runs)}</td><td class="num">${fx(x.total)}</td><td class="faint">${h(x.last)}</td><td><span class="chip ${x.on ? 'ok' : 'grey'}">${x.on ? 'On' : 'Off'}</span></td></tr>`).join('') || empty(7, 'No automation set up')])}</table></div>`, link('automations.php', 'Automations'))}
    ${card('What Mr. GEE is used for', '30 days', ((A.byKind || []).map(k => `<div class="hrow"><span>${h(k.k)}</span><span class="hbar"><i style="width:${Math.max(3, k.n / Math.max(1, ...(A.byKind || []).map(x => x.n)) * 100)}%"></i></span><b>${fx(k.n)}</b></div>`).join('') || emptyBox('No Mr. GEE calls in 30 days.')) + `<div class="statrow mt"><span><b>${fx(A.questions || 0)}</b><small>questions the Mr. GEE could not answer</small></span><span><b>${fx(A.ideas || 0)}</b><small>page ideas from staff</small></span></div>`)}
  </div>`;
};

/* ---------- COMMUNICATIONS ---------- */
BUILD.comms = b => {
  const M = D.msgs || {}, B = D.billing || {};
  b.innerHTML = head('Communications', `Messages ${h(company)} sends to customers and staff: SMS, WhatsApp, e-mail and in-app.`, link('comms_hub.php', 'Notifications & Messages')) + `
  <div class="grid g4">${[
    kpi({ l: 'Sent · 24 h', ic: 'ph-paper-plane-tilt', v: fx(M.sent24 || 0), d: M.hourly, c: 'var(--rf-c-sky)' }),
    kpi({ l: 'Failed · 24 h', ic: 'ph-warning', v: fx(M.failed24 || 0), c: M.failed24 ? 'var(--rf-bad)' : 'var(--rf-ok)' }),
    kpi({ l: 'Channels used · 7 days', ic: 'ph-broadcast', v: fx((M.channels || []).length), c: 'var(--rf-c-peri)' }),
    kpi({ l: 'Message spend this month', ic: 'ph-coins', v: (B.currency || 'USD') + ' ' + fx((B.channels || []).reduce((a, c) => a + c.spend, 0), 2), c: 'var(--rf-warn)', go: 'billing' })].join('')}</div>
  <div class="grid g-7-5 mt">
    ${card('Channels', '7 days', `<div class="tscroll"><table class="tbl">${TB(['Channel', '#Sent 7 d', '#Failed 7 d', '#Sent 24 h', '#Delivery', 'Last'], [(M.channels || []).map(c => `<tr><td><b>${h(c.ch)}</b></td><td class="num">${fx(c.n7)}</td><td class="num ${c.f7 ? 'bad-t' : ''}">${fx(c.f7)}</td><td class="num">${fx(c.n24)}</td><td class="num">${c.rate !== null ? fx(c.rate, 1) + '%' : '—'}</td><td class="faint">${h(c.last)}</td></tr>`).join('') || empty(6, 'No message sent in 7 days')])}</table></div>`)}
    ${card('Messages per hour', '24 h', '<div id="cmHours" style="height:200px;position:relative"></div>')}
  </div>
  ${card('Latest messages', '', `<div class="tscroll"><table class="tbl">${TB(['Time', 'Channel', 'To', 'About', 'By', 'Status'], [(M.recent || []).map(r => `<tr><td class="faint">${h(r.t)}</td><td>${h(r.ch)}</td><td>${h(r.to)}</td><td style="white-space:normal">${h(r.s)}</td><td>${h(r.by)}</td><td><span class="chip ${r.st === 'failed' ? 'bad' : r.st === 'queued' ? 'warn' : 'ok'}">${h(r.st)}</span></td></tr>`).join('') || empty(6, 'No message sent yet')])}</table></div>`, link('message_logs.php', 'Message log'), 'mt')}`;
  areaChart('cmHours', { zeroNone: 1, bars: 1, labels: Array.from({ length: 24 }, (_, i) => pad(i) + ':00'), series: [{ n: 'Messages', c: 'var(--rf-c-sky)', data: M.hourly }], none: 'No message sent in 24 hours' });
};

/* ---------- PARTNERS & INTEGRATIONS ---------- */
BUILD.partners = b => {
  const P = D.partners || [], ext = (D.integ || []).filter(x => x.checked !== 'live');
  b.innerHTML = head('Partners & integrations', `The freight partners ${h(company)} works with and the services it connects to.`, link('freight_partners.php', 'Freight partners')) + `
  ${card('Freight partners', P.length + ' partners', `<div class="tscroll"><table class="tbl">${TB(['Partner', 'Type', 'Code', 'Lanes', 'Rate', 'Contract ends', 'Contact', 'API', ''], [P.map(p => `<tr><td><b>${h(p.n)}</b></td><td>${h(p.type)}</td><td class="mono">${h(p.code)}</td><td style="white-space:normal">${h(p.lanes)}</td><td>${h(p.rate)}</td><td class="${p.days !== null && p.days < 60 ? 'warn-t' : 'faint'}">${h(p.ends)}${p.days !== null && p.days < 60 ? ` (${p.days} d)` : ''}</td><td>${h(p.contact)}<div class="faint" style="font-size:11px">${h(p.mail)}</div></td><td>${p.api ? '<span class="ok-t"><i class="ph ph-check"></i></span>' : '—'}</td><td><span class="chip ${p.on ? 'ok' : 'grey'}">${p.on ? 'Active' : 'Inactive'}</span></td></tr>`).join('') || empty(9, 'No freight partner recorded yet')])}</table></div>`)}
  ${card('Connected services', 'set up in API connections', `<div class="tscroll"><table class="tbl">${TB(['Service', 'Kind', 'Environment', 'Status', 'Last check'], [ext.map(x => `<tr><td><b>${h(x.n)}</b></td><td>${h(x.k)}</td><td>${h(x.env || '—')}</td><td><span class="chip ${stChip(x.st)}">${h(stName(x.st))}</span></td><td class="faint">${h(x.checked)}</td></tr>`).join('') || empty(5, 'No service connected yet')])}</table></div>`, link('api_connections.php', 'API connections'), 'mt')}`;
};

/* ---------- API KEYS ---------- */
BUILD.apikeys = b => {
  const K = D.keys || [];
  b.innerHTML = head('API keys', 'Tokens partners use to call the REST API. The tokens themselves are never shown.', link('api_access.php', 'API access')) + `
  <div class="grid g4">${[['Tokens', K.length, 'var(--rf-accent)', 'ph-key'], ['Valid', K.filter(k => k.st === 'ok').length, 'var(--rf-ok)', 'ph-check-circle'], ['Expiring in 14 days', K.filter(k => k.st === 'warn').length, 'var(--rf-warn)', 'ph-clock-countdown'], ['Expired or revoked', K.filter(k => k.st === 'bad').length, 'var(--rf-bad)', 'ph-x-circle']].map(([l, v, c, ic]) => kpi({ l, v: fx(v), c, ic })).join('')}</div>
  ${card('Tokens', '', `<div class="tscroll"><table class="tbl">${TB(['Name', 'Owner', 'Token', 'Created', 'Last used', 'Expires', ''], [K.map(k => `<tr><td><b>${h(k.n)}</b><div class="faint" style="font-size:11px">${h(k.type)}</div></td><td>${h(k.owner)}</td><td class="mono faint">${h(k.mask)}</td><td class="faint">${h(k.created)}</td><td class="faint">${h(k.used)}</td><td>${h(k.exp)}</td><td><span class="chip ${stChip(k.st)}">${k.st === 'ok' ? 'Valid' : k.st === 'warn' ? 'Expiring' : 'Not valid'}</span></td></tr>`).join('') || empty(7, 'No API token issued yet')])}</table></div>`, '', 'mt')}`;
};

/* ---------- MANUAL DATA ---------- */
let manF = { g: '', q: '' };
BUILD.manual = b => {
  const R = D.manual || [], groups = [...new Set(R.map(r => r.group))], on = R.filter(r => r.manual !== null && r.manual !== undefined);
  const L = R.filter(r => (!manF.g || r.group === manF.g) && (!manF.q || (r.label + ' ' + r.k + ' ' + r.group).toLowerCase().includes(manF.q)));
  const input = r => { const v = r.manual !== null && r.manual !== undefined ? r.manual : ''; return r.type === 'enum' ? `<select class="sl-in" data-man-v="${h(r.k)}"${dis('overrides')}>${(r.opts || []).map(o => `<option${o === v ? ' selected' : ''}>${h(o)}</option>`).join('')}</select>` : `<input class="sl-in" data-man-v="${h(r.k)}" value="${h(v)}" type="${r.type === 'date' ? 'date' : 'text'}" style="width:${r.type === 'text' ? 180 : 110}px"${dis('overrides')}>${r.unit && r.type === 'num' ? ' <span class="faint">' + h(r.unit) + '</span>' : ''}`; };
  b.innerHTML = head('Manual data', 'Every figure the console measures, with a switch per figure: <b>Auto</b> uses the live measurement, <b>Manual</b> the value you enter (for example your hosting plan\'s real disk quota). Manual values apply on every developer page.') + `
  ${can('overrides') ? '' : roNote('overrides')}
  <div class="grid g4">${[kpi({ l: 'Figures', ic: 'ph-table', v: fx(R.length), s: groups.length + ' groups', c: 'var(--rf-accent)' }), kpi({ l: 'On manual', ic: 'ph-hand', v: fx(on.length), c: 'var(--rf-warn)' }), kpi({ l: 'Components forced', ic: 'ph-stack', v: fx(on.filter(r => r.group === 'Components').length), c: 'var(--rf-bad)' }), kpi({ l: 'Your right', ic: can('overrides') ? 'ph-lock-key-open' : 'ph-lock-simple', v: can('overrides') ? 'Edit' : 'View only', c: can('overrides') ? 'var(--rf-ok)' : 'var(--rf-faint)' })].join('')}</div>
  <div class="card mt"><div class="chead"><h3>Figures</h3><span class="sub">${L.length} of ${R.length}</span><div class="right"><select class="sel" id="manG"><option value="">All groups</option>${groups.map(g => `<option${manF.g === g ? ' selected' : ''}>${h(g)}</option>`).join('')}</select><input class="sel" id="manQ" placeholder="Search figures…" value="${h(manF.q)}"></div></div>
  <div class="tscroll"><table class="tbl">${TB(['Figure', 'Group', 'Measured (Auto)', 'Source', 'Manual value', '', 'Changed'], [L.map(r => { const man = r.manual !== null && r.manual !== undefined; return `<tr data-man="${h(r.k)}"><td style="white-space:normal;min-width:200px"><b style="font-size:12.8px">${h(r.label)}</b><div class="faint" style="font-size:11px">${h(r.hint)}</div></td><td class="muted">${h(r.group)}</td><td class="mono" style="font-size:12px">${h(String(r.auto))}</td><td><div class="seg"><button class="${man ? '' : 'on'}" data-mode="auto"${dis('overrides')}>Auto</button><button class="${man ? 'on' : ''}" data-mode="manual"${dis('overrides')}>Manual</button></div></td><td>${input(r)}</td><td>${can('overrides') ? `<button class="btn sm primary" data-save="${h(r.k)}">Save</button>` : ''}</td><td class="faint" style="font-size:11.5px">${man ? h(r.by) + '<br>' + h(r.at) : '—'}</td></tr>`; }).join('') || empty(7, 'No figure matches')])}</table></div></div>`;
  $('#manG').onchange = e => { manF.g = e.target.value; render('manual'); };
  $('#manQ').onchange = e => { manF.q = e.target.value.toLowerCase(); render('manual'); };
  b.querySelector('table').onclick = async e => {
    const m = e.target.closest('[data-mode]'), s = e.target.closest('[data-save]');
    if (m && !m.disabled) { const k = m.closest('tr').dataset.man, r = R.find(x => x.k === k); if (m.dataset.mode === 'auto') { if (r && r.manual !== null && r.manual !== undefined) { const j = await post(INFRA, { op: 'ovr_clear', key: k }); if (j.success) await refresh(); } } else { m.parentElement.querySelectorAll('button').forEach(x => x.classList.toggle('on', x === m)); const el = $(`[data-man-v="${k}"]`); el && el.focus(); } }
    if (s) { const k = s.dataset.save, el = $(`[data-man-v="${k}"]`); const j = await post(INFRA, { op: 'ovr_save', key: k, value: el ? el.value : '', note: 'Shield console · Manual data' }); if (j.success) await refresh(); }
  };
};

/* ---------- BILLING & PRICING ---------- */
const money = (v, c) => (c || 'USD') + ' ' + (+v || 0).toLocaleString('en-GB', { minimumFractionDigits: 2, maximumFractionDigits: v && Math.abs(v) < 1 ? 4 : 2 });
BUILD.billing = b => {
  const B = D.billing || { channels: [], fixed: [], totals: {}, daily: {}, labels: [] }, curr = B.currency || 'USD';
  const msgM = (B.channels || []).reduce((a, c) => a + c.spend, 0), msgP = (B.channels || []).reduce((a, c) => a + c.proj, 0), fixedM = (B.fixed || []).filter(f => f.cur === curr).reduce((a, f) => a + f.monthly, 0);
  const daily = (B.labels || []).map((_, i) => ['sms', 'whatsapp', 'email', 'fixed'].reduce((a, k) => a + (((B.daily || {})[k] || [])[i] || 0), 0));
  const freq = { monthly: 'Monthly', yearly: 'Yearly', weekly: 'Weekly', daily: 'Daily', once: 'One-off' };
  const row = f => `<tr data-cost="${f.id || ''}"><td><input class="sl-in" data-f="name" value="${h(f.n || '')}" maxlength="120" style="width:170px"${dis('billing')}></td><td><input class="sl-in" data-f="amount" value="${f.amt !== undefined ? f.amt : ''}" inputmode="decimal" style="width:100px"${dis('billing')}></td><td><select class="sl-in" data-f="currency"${dis('billing')}>${['GHS', 'USD'].map(c => `<option${c === (f.cur || curr) ? ' selected' : ''}>${c}</option>`).join('')}</select></td><td><select class="sl-in" data-f="freq"${dis('billing')}>${optList(freq, f.freq || 'monthly')}</select></td><td class="num">${f.id ? money(f.monthly, f.cur) : '—'}</td><td class="num">${f.id ? money(f.mtd, f.cur) : '—'}</td><td style="white-space:nowrap">${can('billing') ? `<button class="btn sm primary" data-cost-save>Save</button>${f.id ? ' <button class="btn sm danger" data-cost-del>Remove</button>' : ''}` : ''}</td></tr>`;
  b.innerHTML = head('Billing & pricing', 'What the platform costs to run: message prices against real usage, and the fixed price of the server and other services. Prices are shared with Message costs and Operating costs.') + `
  ${can('billing') ? '' : roNote('billing')}
  <div class="grid g4">${[
    kpi({ l: 'Spend this month', ic: 'ph-coins', v: money((B.totals || {})[curr] || 0, curr), d: daily, c: 'var(--rf-c-sky)' }),
    kpi({ l: 'Projected month end', ic: 'ph-chart-line', v: money(msgP + fixedM, curr), c: 'var(--rf-warn)' }),
    kpi({ l: 'Messages this month', ic: 'ph-paper-plane-tilt', v: money(msgM, curr), s: fx((B.channels || []).reduce((a, c) => a + c.sent, 0)) + ' sent', c: 'var(--rf-ok)', foot: (B.channels || []).filter(c => !c.rate).length ? (B.channels || []).filter(c => !c.rate).length + ' channels without a price' : 'all priced', footC: (B.channels || []).filter(c => !c.rate).length ? 'var(--rf-warn)' : '' }),
    kpi({ l: 'Server & services', ic: 'ph-hard-drives', v: money(fixedM, curr), s: '/ month', c: 'var(--rf-bad)', foot: (B.fixed || []).length + ' resources priced' })].join('')}</div>
  ${card('Spend per day', 'this month', '<div id="billDay" style="height:200px;position:relative"></div>', '', 'mt')}
  ${card('Message prices', 'price per message · usage this month', `<div class="tscroll"><table class="tbl">${TB(['Channel', 'Price (' + curr + ')', '#Sent', '#Billable', '#Spend', '#Projected'], [(B.channels || []).map(c => `<tr><td><b>${h(c.n)}</b></td><td><input class="sl-in" data-rate="${h(c.ch)}" value="${h(c.rate)}" inputmode="decimal" style="width:96px"${dis('billing')}>${can('billing') ? ` <button class="btn sm primary" data-rate-save="${h(c.ch)}">Save</button>` : ''}</td><td class="num">${fx(c.sent)}</td><td class="num">${fx(c.units)}</td><td class="num"><b>${money(c.spend, curr)}</b></td><td class="num">${money(c.proj, curr)}</td></tr>`).join('') || empty(6, 'No channel')])}</table></div>`, '', 'mt')}
  ${card('Server and fixed services', 'hosting, backups, domains…', `<div class="tscroll"><table class="tbl" id="billFixed"><thead><tr><th>Resource</th><th>Price</th><th>Currency</th><th>Billed</th><th class="num">Per month</th><th class="num">This month</th><th></th></tr></thead><tbody>${(B.fixed || []).map(row).join('') || (can('billing') ? row({ n: 'Hosting server' }) : empty(7, 'Nothing priced yet'))}</tbody></table></div>`, can('billing') ? '<button class="btn sm" id="billAdd"><i class="ph ph-plus"></i>Add resource</button>' : '', 'mt')}`;
  areaChart('billDay', { zeroNone: 1, bars: 1, labels: B.labels, fv: v => money(v, curr), series: [{ n: 'Spend', c: 'var(--rf-c-sky)', data: daily }], none: 'No spend recorded this month yet' });
  const add = $('#billAdd'); if (add) add.onclick = () => { $('#billFixed tbody').insertAdjacentHTML('beforeend', row({})); };
  b.onclick = async e => {
    const rs = e.target.closest('[data-rate-save]');
    if (rs) { const ch = rs.dataset.rateSave; const j = await post(SHIELD, { op: 'rate_save', channel: ch, rate: $(`[data-rate="${ch}"]`).value }); if (j.success && j.billing) { D.billing = j.billing; render('billing'); } return; }
    const cs = e.target.closest('[data-cost-save]'), cd = e.target.closest('[data-cost-del]');
    if (cs || cd) { const tr = (cs || cd).closest('tr'), v = f => (tr.querySelector(`[data-f="${f}"]`) || {}).value || ''; if (cd && !await ask('Remove ' + v('name') + '?', 'Remove')) return; const j = await post(SHIELD, cd ? { op: 'cost_delete', cost_id: tr.dataset.cost } : { op: 'cost_save', cost_id: tr.dataset.cost, name: v('name'), amount: v('amount'), currency: v('currency'), freq: v('freq') }); if (j.success && j.billing) { D.billing = j.billing; render('billing'); } }
  };
};

/* ---------- MY ACCOUNT SECURITY ---------- */
BUILD.account = b => {
  const me = D.me || {}, sig = (D.policy || {}).signals || {};
  b.innerHTML = head('My account security', 'Your sign-in protection and the devices signed in as you.', link('account_security.php', 'Account security')) + `
  <div class="grid g3">
    ${card('You', '', `<div class="who" style="gap:12px"><div class="avatar" style="background:${h(me.c || '#2f6fb0')}">${h(me.ini)}</div><div><b>${h(me.name)}</b><small>${h(me.role)}</small><small class="faint">${h(me.mail)}</small></div></div>`)}
    ${card('Sign-in protection', 'for everyone on the platform', `<div class="feed">${['otp', 'https'].map(k => sig[k] ? `<div class="heal"><i class="ph ${sig[k].st === 'ok' ? 'ph-check-circle ok-t' : 'ph-warning-circle warn-t'}"></i><span>${h(sig[k].l)}</span></div>` : '').join('')}<div class="heal"><i class="ph ph-fingerprint"></i><span>Passkeys and trusted devices are managed on Account security.</span></div></div>`)}
    ${card('Your rights in this console', '', Object.entries(RIGHT).map(([k, v]) => `<div class="heal"><i class="ph ${can(k) ? 'ph-lock-key-open ok-t' : 'ph-lock-simple faint'}"></i><span>${h(v)}<br><small class="faint">${can(k) ? 'Can edit' : 'View only'}</small></span></div>`).join(''))}
  </div>
  ${card('Devices signed in as you', '', `<table class="tbl">${TB(['Session', 'Client', 'Address', 'Last active'], [(D.sessions || []).map(s => `<tr><td><b>${h(s[0])}</b> ${s[4] ? '<span class="chip ok">This device</span>' : ''}</td><td>${h(s[1])}</td><td class="mono faint">${h(s[2])}</td><td class="faint">${h(s[3])}</td></tr>`).join('') || empty(4, 'No session')])}</table>`, '', 'mt')}`;
};

/* ===================== EVENTS ===================== */
document.addEventListener('click', e => {
  const t = e.target;
  const g = t.closest && t.closest('[data-go]'); if (g && !t.closest('a[href]')) { go(g.dataset.go); closeAll(); return; }
  if (t.closest('[data-close]') || t.id === 'scrim') { closeAll(); return; }
  const c = t.closest('[data-ctl]'); if (c) { controlDrawer(c.dataset.ctl); return; }
  const is = t.closest('[data-issue]'); if (is) { const x = (comp().issues || []).find(y => String(y.id) === is.dataset.issue); if (x) issueDrawer(x); return; }
  const ni = t.closest('[data-newissue]'); if (ni) { issueDrawer(null, ni.dataset.newissue); return; }
  if (!t.closest('.dd') && !t.closest('#bellBtn') && !t.closest('#userBtn')) $$('.dd').forEach(d => d.classList.remove('on'));
});
$('#navToggle').onclick = () => innerWidth <= 1100 ? document.body.classList.toggle('navopen') : (document.body.classList.toggle('mini'), setTimeout(redrawCharts, 250));
$('#themeBtn').onclick = () => { const html = document.documentElement, n = html.dataset.rfTheme === 'dark' ? 'light' : 'dark'; html.dataset.rfTheme = n; $('#themeBtn i').className = 'ph ' + (n === 'dark' ? 'ph-moon-stars' : 'ph-sun'); try { localStorage.setItem('sl-dc-theme', n); } catch (x) {} redrawCharts(); };
$('#termBtn').onclick = () => go('logs');
$('#bellBtn').onclick = () => { const d = $('#bellDD'); d.innerHTML = '<div class="ddh">Open alerts</div>' + ((D.alerts || []).slice(0, 6).map(a => `<div class="opt" data-go="incidents"><i class="ph-fill ${h(a.ic)}" style="color:${a.sev === 'Critical' ? 'var(--rf-bad)' : 'var(--rf-warn)'}"></i><div><b>${h(a.t)}</b><small>${h(a.s)} · ${h(a.last)}</small></div></div>`).join('') || '<div class="opt" style="cursor:default"><i class="ph ph-check-circle ok-t"></i><div><b>No open alerts</b><small>Everything the collector checks is fine</small></div></div>'); d.classList.toggle('on'); };
$('#userBtn').onclick = () => { const d = $('#userDD'), me = D.me || {}; d.innerHTML = `<div class="ddh">Signed in</div><div class="opt" data-go="account"><div class="avatar sm" style="background:${h(me.c || '#2f6fb0')}">${h(me.ini)}</div><div><b>${h(me.name)}</b><small>${h(me.role)}</small></div></div><div class="ddh">Your rights in this console</div>` + Object.entries(RIGHT).map(([k, v]) => `<div class="opt" style="cursor:default"><i class="ph ${can(k) ? 'ph-lock-key-open ok-t' : 'ph-lock-simple faint'}"></i><div><b>${h(v)}</b><small>${can(k) ? 'Can edit' : 'View only'}</small></div></div>`).join('') + `<div class="opt" onclick="location.href='index.php'"><i class="ph ph-arrow-u-up-left"></i><div><b>Back to ${h(company)}</b><small>Leave the developer console</small></div></div><div class="opt" onclick="location.href='logout.php'"><i class="ph ph-sign-out"></i><div><b>Sign out</b><small>End this session</small></div></div>`; d.classList.toggle('on'); };
/* palette: views, ISO controls, DevOps pages */
let palI = 0;
function palItems() {
  const q = $('#palIn').value.toLowerCase().trim();
  const items = Object.entries(VIEWS).map(([k, v]) => ({ t: v, s: 'View', go: k, ic: 'ph-squares-four' }))
    .concat(((D.policy || {}).annex || []).map(a => ({ t: 'A.' + a.id + ' ' + a.t, s: 'ISO 27001 control', ctl: a.id, ic: 'ph-certificate' })))
    .concat($$('.sl-tool').map(a => ({ t: a.textContent.trim(), s: 'Page', href: a.getAttribute('href'), ic: 'ph-link' })));
  return (q ? items.filter(i => (i.t + ' ' + i.s).toLowerCase().includes(q)) : items).slice(0, 12);
}
function renderPal() { const it = palItems(); $('#palRes').innerHTML = it.map((x, i) => `<div class="it ${i === palI ? "on" : ""}" data-pi="${i}"><i class="ph ${x.ic}"></i><b>${h(x.t)}</b><small>${h(x.s)}</small></div>`).join('') || '<div class="faint" style="padding:12px">Nothing found</div>'; }
function palGo(i) { const x = palItems()[i]; if (!x) return; closeAll(); if (x.go) go(x.go); else if (x.ctl) { go('iso'); controlDrawer(x.ctl); } else if (x.href) location.href = x.href; }
function openPal() { $('#palette').classList.add('on'); $('#scrim').classList.add('on'); $('#palIn').value = ''; palI = 0; renderPal(); setTimeout(() => $('#palIn').focus(), 30); }
$('#openPalette').onclick = openPal;
$('#palIn').oninput = () => { palI = 0; renderPal(); };
$('#palIn').onkeydown = e => { const n = $$('#palRes [data-pi]').length; if (e.key === 'ArrowDown') { palI = Math.min(palI + 1, n - 1); renderPal(); e.preventDefault(); } else if (e.key === 'ArrowUp') { palI = Math.max(palI - 1, 0); renderPal(); e.preventDefault(); } else if (e.key === 'Enter') palGo(palI); };
$('#palRes').onclick = e => { const r = e.target.closest('[data-pi]'); if (r) palGo(+r.dataset.pi); };
document.addEventListener('keydown', e => { if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === 'k') { e.preventDefault(); openPal(); } if (e.key === 'Escape') closeAll(); });
let rz; addEventListener('resize', () => { clearTimeout(rz); rz = setTimeout(redrawCharts, 150); });
setInterval(() => { const d = new Date(); $('#clock').textContent = pad(d.getHours()) + ':' + pad(d.getMinutes()) + ':' + pad(d.getSeconds()) + ' ' + (D.tz || ''); }, 1000);
try { const th = localStorage.getItem('sl-dc-theme'); if (th) { document.documentElement.dataset.rfTheme = th; $('#themeBtn i').className = 'ph ' + (th === 'dark' ? 'ph-moon-stars' : 'ph-sun'); } } catch (x) {}

/* ===================== LIVE ===================== */
let busy = false;
async function pull() {
  if (busy) return; busy = true;
  try { const j = await (await fetch(AJAX + '?op=live', { credentials: 'same-origin', cache: 'no-store' })).json(); if (j.success && j.data) { const keep = { me: D.me, env: D.env, company: D.company }; D = Object.assign(j.data, keep); window.SL = D; logSince = D.ts || logSince; } } catch (e) {}
  busy = false;
}
async function refresh() { await pull(); chrome(); render(cur); }
const editing = () => $('#drawer').classList.contains('on') || (document.activeElement && document.activeElement.closest && document.activeElement.closest('main') && /INPUT|SELECT|TEXTAREA/.test(document.activeElement.tagName));
setInterval(async () => { await pull(); chrome(); if (!editing()) render(cur); }, 60000);
setInterval(async () => {
  if (!logTail || !['logs', 'overview'].includes(cur) || document.hidden) return;
  try {
    const j = await (await fetch(AJAX + '?op=tail&since=' + encodeURIComponent(logSince), { credentials: 'same-origin', cache: 'no-store' })).json();
    if (j.success && j.rows && j.rows.length) {
      const have = new Set((D.logs || []).map(l => String(l.id)));
      const fresh = j.rows.filter(r => !have.has(String(r.id)));
      if (fresh.length) { D.logs = fresh.concat(D.logs || []).slice(0, 400); if (cur === 'overview') { const el = $('#ovLog'); if (el) el.innerHTML = logLines(D.logs, 14); } else if (!editing()) render('logs'); }
      logSince = j.now || logSince;
    }
  } catch (e) {}
}, 5000);

chrome();
(function () {
  const v0 = (location.hash || '').slice(1) || 'overview';
  let src = ''; try { src = new URLSearchParams(location.search).get('src') || ''; } catch (x) {}
  // opened from a page's own address (dev_logs.php?q=... becomes dev_console.php?src=...#p-logs): keep its filters
  go(v0, src && pageView(src) === v0 ? src : undefined);
})();
})();
