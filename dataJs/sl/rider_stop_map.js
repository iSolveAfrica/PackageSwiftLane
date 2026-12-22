/* Phone rider app: the map at the top of one stop (views/sl/data/rider_ops.php ro_mapTop, [data-ro-map]). Uses SLRouteMap:
   the live map online, the simple drawing when the map cannot load. The stop and the start come from the server. */
(function () {
  'use strict';
  function boot() {
    document.querySelectorAll('[data-ro-map]').forEach(function (el) {
      var g; try { g = JSON.parse(el.getAttribute('data-ro-map')); } catch (e) { return; }
      if (!window.SLRouteMap || !g || !g.stop) return;
      g.stop.color = getComputedStyle(el).getPropertyValue('--brand').trim() || undefined;
      el.classList.toggle('one', !g.from);
      SLRouteMap.mount(el, { depot: g.from || null, stops: [g.stop], provider: 'auto', interactive: true });
    });
    /* "I have arrived": tell the route planner, then open the proof screen. Nothing is claimed when it fails. */
    document.querySelectorAll('[data-ro-arrive]').forEach(function (a) {
      a.addEventListener('click', function (e) {
        if (!window.SL || !SL.post) return;
        e.preventDefault();
        if (a.getAttribute('aria-busy') === 'true') return;
        a.setAttribute('aria-busy', 'true');
        SL.post('ajax/sl/rider_route_ajax.php', { op: 'arrive', route_id: a.dataset.route, stop_id: a.dataset.stop }).then(function (j) { if (SL.toast) SL.toast(j.message || (j.success ? 'Arrived' : 'Arrival was not saved'), !j.success); })
          .catch(function () { if (SL.toast) SL.toast('No connection. Arrival was not saved.', true); })
          .finally(function () { a.removeAttribute('aria-busy'); setTimeout(function () { location.href = a.href; }, 500); });
      });
    });
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot); else boot();
})();
