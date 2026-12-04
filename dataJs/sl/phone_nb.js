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
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', mountMaps); else mountMaps();
  window.addEventListener('load', mountMaps);
})();
