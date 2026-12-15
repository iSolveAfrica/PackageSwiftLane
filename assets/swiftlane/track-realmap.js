/* Tracking on the real map (Google Maps or OpenStreetMap, Settings > Maps & addresses).
 * Enhances the live tracking console (views/sl/pages/partials/track_console.php, [data-tc-real]) and the
 * consolidation route hero (views/sl/pages/partials/con_map.php, [data-cdm-real]): each lane is drawn as a
 * great-circle route, the travelled part highlighted, origin / transit / destination pins and the plane or
 * ship at its current position. The console's own selection ([data-tc-geo].on) drives the highlighted lane.
 * The SVG map stays in the page and shows again when the map cannot load.
 */
(function () {
  'use strict';
  var rad = function (d) { return d * Math.PI / 180; }, deg = function (r) { return r * 180 / Math.PI; };
  function gc(a, b, n) {
    var p1 = rad(a.lat), l1 = rad(a.lon), p2 = rad(b.lat), l2 = rad(b.lon), out = [];
    var d = 2 * Math.asin(Math.sqrt(Math.pow(Math.sin((p2 - p1) / 2), 2) + Math.cos(p1) * Math.cos(p2) * Math.pow(Math.sin((l2 - l1) / 2), 2)));
    for (var i = 0; i <= n; i++) {
      var f = i / n;
      if (!d) { out.push([a.lat, a.lon]); continue; }
      var A = Math.sin((1 - f) * d) / Math.sin(d), B = Math.sin(f * d) / Math.sin(d);
      var x = A * Math.cos(p1) * Math.cos(l1) + B * Math.cos(p2) * Math.cos(l2), y = A * Math.cos(p1) * Math.sin(l1) + B * Math.cos(p2) * Math.sin(l2), z = A * Math.sin(p1) + B * Math.sin(p2);
      out.push([deg(Math.atan2(z, Math.sqrt(x * x + y * y))), deg(Math.atan2(y, x))]);
    }
    return out;
  }
  function path(lane) {
    var stops = [lane.from].concat(lane.via ? [lane.via] : []).concat([lane.to]), pts = [];
    for (var i = 0; i < stops.length - 1; i++) { var seg = gc(stops[i], stops[i + 1], 80); if (i) seg.shift(); pts = pts.concat(seg); }
    return pts;
  }
  function heading(p, q) {
    var y = Math.sin(rad(q[1] - p[1])) * Math.cos(rad(q[0])), x = Math.cos(rad(p[0])) * Math.sin(rad(q[0])) - Math.sin(rad(p[0])) * Math.cos(rad(q[0])) * Math.cos(rad(q[1] - p[1]));
    return (deg(Math.atan2(y, x)) + 360) % 360;
  }
  var PLANE = '<svg viewBox="-24 -20 48 40" width="38" height="32"><path fill="#fff" stroke="#111" stroke-width="1.4" d="M20 0c0-1.6-1.4-2.6-3.4-2.6H6.4L-4.8-17h-4.4l5.2 14.4h-9.6l-3.6-5.2h-3.4l2.4 7.8-2.4 7.8h3.4l3.6-5.2h9.6L-9.2 17h4.4L6.4 2.6h10.2C18.6 2.6 20 1.6 20 0z"/></svg>';
  var SHIP = '<svg viewBox="-24 -14 48 28" width="40" height="24"><path fill="#fff" stroke="#111" stroke-width="1.4" d="M-16 -7h22l12 7-12 7h-22l-4-7z"/></svg>';
  function pin(L, cls, label) { return L.divIcon({ className: '', html: '<div class="trm-pin ' + cls + '"><i></i>' + (label ? '<span>' + label + '</span>' : '') + '</div>', iconSize: [14, 14], iconAnchor: [7, 7] }); }
  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); }

  function mount(box, lanes, selKey, opts) {
    var C = window.SLMaps && window.SLMaps.config;
    if (!C || !lanes.length) return;
    var holder = document.createElement('div'); holder.className = 'trm'; box.appendChild(holder);
    window.SLMaps.leaflet(holder, { zoomControl: true, scrollWheelZoom: false, worldCopyJump: true, attributionControl: true }).then(function (map) {
      var L = window.L, group = L.layerGroup().addTo(map), shown = null;
      box.classList.add('real');
      function draw(key) {
        var lane = lanes.filter(function (x) { return x.key === key; })[0] || lanes[0];
        if (!lane || shown === lane.key) return;
        shown = lane.key; group.clearLayers();
        var pts = path(lane), k = Math.max(0, Math.min(pts.length - 1, Math.round((lane.pct / 100) * (pts.length - 1))));
        L.polyline(pts, { color: '#9aa3ad', weight: 2, dashArray: '5 8', opacity: .9, interactive: false }).addTo(group);
        if (k > 0) L.polyline(pts.slice(0, k + 1), { color: '#E2632A', weight: 4, lineCap: 'round', interactive: false }).addTo(group);
        var stops = [['from', lane.from, 'From']].concat(lane.via ? [['via', lane.via, 'Transit']] : []).concat([['to', lane.to, 'Dest']]);
        stops.forEach(function (s) { L.marker([s[1].lat, s[1].lon], { icon: pin(L, s[0], esc(s[2] + ' · ' + s[1].city)), keyboard: false }).addTo(group); });
        var here = pts[k], next = pts[Math.min(pts.length - 1, k + 1)], prev = pts[Math.max(0, k - 1)];
        var hd = heading(k < pts.length - 1 ? here : prev, k < pts.length - 1 ? next : here);
        var rot = lane.mode === 'sea' ? hd - 90 : hd - 90;
        var html = lane.office ? '<div class="trm-office">●</div>' : '<div class="trm-veh" style="transform:rotate(' + rot.toFixed(0) + 'deg)">' + (lane.mode === 'sea' ? SHIP : PLANE) + '</div>';
        L.marker(here, { icon: L.divIcon({ className: '', html: html, iconSize: [40, 40], iconAnchor: [20, 20] }), keyboard: false, interactive: false, zIndexOffset: 1000 }).addTo(group);
        if (lane.where && !lane.arrived && lane.pct > 8) L.marker(here, { icon: L.divIcon({ className: '', html: '<div class="trm-now">' + esc(lane.where) + '</div>', iconSize: [0, 0], iconAnchor: [0, 34] }), interactive: false }).addTo(group);
        map.fitBounds(L.latLngBounds(pts), { padding: [40, 40], maxZoom: opts.maxZoom || 6 });
      }
      draw(selKey());
      // follow the console's selection (it toggles .on on [data-tc-geo])
      var svg = box.querySelector('svg');
      if (svg && window.MutationObserver) new MutationObserver(function () { draw(selKey()); }).observe(svg, { subtree: true, attributes: true, attributeFilter: ['class'] });
      setTimeout(function () { map.invalidateSize(); }, 200);
      window.addEventListener('resize', function () { map.invalidateSize(); });
    }).catch(function () { holder.remove(); box.classList.remove('real'); });
  }

  function init(root) {
    if (!window.SLMaps || !(window.SLMaps.config || {}).trackingReal) return;
    ((root && root.querySelectorAll) ? root : document).querySelectorAll('[data-tc-real]').forEach(function (box) {
      if (box._trm) return; box._trm = true;
      var lanes = JSON.parse(box.getAttribute('data-tc-real') || '[]');
      mount(box, lanes, function () { var on = box.querySelector('[data-tc-geo].on'); return on ? on.getAttribute('data-tc-geo') : (lanes[0] && lanes[0].key); }, { maxZoom: 6 });
    });
    document.querySelectorAll('[data-cdm-real]').forEach(function (box) {
      if (box._trm) return; box._trm = true;
      var lane = JSON.parse(box.getAttribute('data-cdm-real') || 'null');
      if (lane) mount(box, [lane], function () { return lane.key; }, { maxZoom: 6 });
    });
  }
  window.slTrackRealInit = init;   // the console calls it after swapping in search results
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init); else init();
})();
