/* Phone nb- screens (control towers, load plan, hand-out log, rider live tracking, Smart Routing, route planner):
 * - [data-nb-map] tiles: mounted with SLRouteMap (assets/swiftlane/route-map.js) from the JSON inside; the zoom
 *   buttons use Leaflet's own control, "fit" re-renders (SLRouteMap fits every pin again);
 * - [data-nb-bay] on the cargo figure: tap a position to list its packages (from [data-nb-baylist]);
 * - [data-nb-filter]: client-side filter chips / tabs over rows carrying data-nb-k (space separated keys).
 * Nothing here is cached (PWA policy: private data never goes to the service worker). */
(function () {
  'use strict';
  var maps = [];
  function mountMaps() {
    if (!window.SLRouteMap) return;
    document.querySelectorAll('[data-nb-map]').forEach(function (el) {
      if (el.getAttribute('data-nb-mounted')) return;
      var s = el.querySelector('script[type="application/json"]'), data = {};
      try { data = JSON.parse(s ? s.textContent : '{}') || {}; } catch (e) { data = {}; }
      el.setAttribute('data-nb-mounted', '1');
      data.provider = data.provider || 'auto';
      data.interactive = true;
      try { maps.push({ el: el, map: window.SLRouteMap.mount(el, data), data: data }); } catch (e) { el.innerHTML = '<small class="nb-mapmsg">The map could not be loaded.</small>'; }
    });
  }
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-nb-zoom]');
    if (!b) return;
    var tile = b.closest('.nb-map'), el = tile && tile.querySelector('[data-nb-map]');
    var m = null; maps.forEach(function (x) { if (x.el === el) m = x; });
    if (!m) return;
    if (b.getAttribute('data-nb-zoom') === 'in') {
      var z = el.querySelector('.leaflet-control-zoom-in');
      if (z) z.click();
    } else { m.map.update({}); }
  });
  /* cargo positions: tap a bay */
  document.addEventListener('click', function (e) {
    var g = e.target.closest('[data-nb-bay]');
    if (!g) return;
    var fig = g.closest('.nb-bay') || g.closest('.nb-tr'); if (!fig) return;
    var bay = g.getAttribute('data-nb-bay'), out = fig.querySelector('[data-nb-bays]');
    var rows = fig.querySelectorAll('[data-nb-baylist] [data-bay]');
    var ids = [], w = 0, n = 0;
    rows.forEach(function (r) { if (r.getAttribute('data-bay') === bay) { n++; ids.push(r.getAttribute('data-id')); w += parseFloat(r.getAttribute('data-w')) || 0; } });
    fig.querySelectorAll('[data-nb-bay]').forEach(function (x) { x.classList.toggle('on', x === g); });
    if (!out) return;
    var unit = fig.getAttribute('data-unit') || '';
    out.innerHTML = '<b>Position ' + bay + '</b><small>' + (n ? n + ' package' + (n === 1 ? '' : 's') + ' · ' + (Math.round(w * 10) / 10) + ' ' + unit + ' · ' + ids.join(', ') : 'Empty') + '</small>';
  });
  /* filter chips and tabs */
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-nb-filter]');
    if (!b) return;
    e.preventDefault();
    var k = b.getAttribute('data-nb-filter'), scope = b.getAttribute('data-nb-scope');
    var group = b.parentElement;
    group.querySelectorAll('[data-nb-filter]').forEach(function (x) { var on = x === b; x.classList.toggle('on', on); if (x.hasAttribute('aria-selected')) x.setAttribute('aria-selected', String(on)); });
    document.querySelectorAll((scope ? scope + ' ' : '') + '[data-nb-k]').forEach(function (r) {
      var keys = ' ' + r.getAttribute('data-nb-k') + ' ';
      r.hidden = !(k === 'all' || keys.indexOf(' ' + k + ' ') !== -1);
    });
  });
  /* live search over rows with data-nb-text */
  document.addEventListener('input', function (e) {
    var q = e.target.closest('[data-nb-search]');
    if (!q) return;
    var v = (q.value || '').toLowerCase().trim();
    document.querySelectorAll(q.getAttribute('data-nb-search') + ' [data-nb-text]').forEach(function (r) {
      r.hidden = !!v && (r.getAttribute('data-nb-text') || '').indexOf(v) === -1;
    });
    document.querySelectorAll(q.getAttribute('data-nb-search') + ' [data-nb-group]').forEach(function (g) {
      g.hidden = !g.querySelector('[data-nb-text]:not([hidden])');
    });
  });
  /* checklist rows (.nb-ck): mirror the hidden checkbox on the label */
  document.addEventListener('change', function (e) {
    var c = e.target.closest('[data-nb-ck]');
    if (c) { var l = c.closest('.nb-ck'); if (l) l.classList.toggle('on', c.checked); }
  });
  /* load plan: save bay-row-tier positions (same endpoint and revision check as the web load plan) */
  document.addEventListener('submit', function (e) {
    var f = e.target.closest('form[data-nb-positions]');
    if (!f) return;
    e.preventDefault();
    var url = f.getAttribute('data-nb-positions'), msg = f.querySelector('[data-nb-posmsg]');
    if (!url) return;
    var items = [], seen = {}, bad = '';
    f.querySelectorAll('input[name^="pos["]').forEach(function (inp) {
      var v = (inp.value || '').trim(); if (!v) return;
      var m = /^(\d{1,3})-(\d{1,2})-(\d{1,2})$/.exec(v);
      var id = Number(inp.name.replace(/\D/g, ''));
      if (!m) { bad = 'Use bay-row-tier for ' + inp.getAttribute('aria-label').replace('Position of ', '') + ', for example 3-1-1.'; return; }
      if (seen[v]) { bad = 'Two packages occupy ' + v + '. Choose separate positions.'; return; }
      seen[v] = 1;
      items.push({ id: id, bay: +m[1], row: +m[2], tier: +m[3] });
    });
    if (bad) { if (msg) msg.textContent = bad; return; }
    if (msg) msg.textContent = 'Saving…';
    var meta = document.querySelector('meta[name="csrf-token"]');
    fetch(url, { method: 'POST', credentials: 'same-origin', headers: { 'X-CSRF-TOKEN': meta ? meta.content : '' },
      body: new URLSearchParams({ id: f.getAttribute('data-id'), type: f.getAttribute('data-type'), revision: f.getAttribute('data-revision'), positions: JSON.stringify(items) }) })
      .then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); })
      .then(function (x) {
        if (!x.ok || !x.j.success) throw Error(x.j.message || 'Save failed.');
        f.setAttribute('data-revision', x.j.revision);
        if (msg) msg.textContent = 'Positions saved.';
        setTimeout(function () { location.reload(); }, 600);
      }).catch(function (err) { if (msg) msg.textContent = err.message; });
  });
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', mountMaps); else mountMaps();
  window.addEventListener('load', mountMaps);
})();
