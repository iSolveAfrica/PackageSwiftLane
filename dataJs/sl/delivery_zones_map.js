/* Delivery zones map editor: drag a box or draw freehand on a Google map, set the price, save.
   Existing polygon zones can be clicked, reshaped (drag corners) or moved. Saves through the
   normal op=zone form with polygon = [[lat,lng],...] (3–100 points). */
(function () {
  'use strict';
  var cfg = document.getElementById('dz-config'), box = document.getElementById('dz-map');
  if (!cfg || !box || !cfg.dataset.browserKey) return;
  var zones = []; try { zones = JSON.parse(document.getElementById('dz-zones').textContent) || []; } catch (e) {}
  var form = document.querySelector('[data-dz-form]'), hint = document.querySelector('[data-dz-hint]');
  var COLORS = ['#5b3df5', '#0f9d76', '#e8590c', '#1c7ed6', '#c2255c', '#7048e8', '#2b8a3e', '#d9480f', '#0c8599', '#9c36b5'];
  var map, tool = 'box', drawing = null, current = null, shapes = {}, labels = [];

  function setHint(t) { if (hint) hint.textContent = t; }
  function fail(t) { box.innerHTML = '<div class="dz-empty">' + (t || 'Google Maps could not load. Check the browser key and that Maps JavaScript API is enabled.') + '</div>'; }

  window.dzMapsReady = async function () {
    try {
      var maps = await google.maps.importLibrary('maps');
      var geometry = await google.maps.importLibrary('geometry');
      map = new maps.Map(box, { center: { lat: 5.6037, lng: -0.187 }, zoom: 11, mapTypeControl: false, streetViewControl: false, fullscreenControl: true, clickableIcons: false, gestureHandling: 'greedy' });
      var bounds = new google.maps.LatLngBounds(), any = false;
      zones.forEach(function (z, i) {
        var color = COLORS[i % COLORS.length], shape = null;
        if (z.polygon && z.polygon.length >= 3) {
          shape = new google.maps.Polygon({ map: map, paths: z.polygon.map(function (p) { return { lat: +p[0], lng: +p[1] }; }), strokeColor: color, strokeWeight: 2, fillColor: color, fillOpacity: z.active ? 0.22 : 0.06, strokeOpacity: z.active ? 0.9 : 0.35 });
          shape.getPath().forEach(function (p) { bounds.extend(p); any = true; });
        } else if (z.radius && z.lat !== null) {
          shape = new google.maps.Circle({ map: map, center: { lat: z.lat, lng: z.lng }, radius: z.radius * 1000, strokeColor: color, strokeWeight: 2, fillColor: color, fillOpacity: z.active ? 0.15 : 0.05 });
          bounds.union(shape.getBounds()); any = true;
        }
        if (!shape) return;
        shapes[z.id] = shape; shape.dzColor = color;
        shape.addListener('click', function () { if (tool === 'pan' || !drawing) pick(z.id); });
        label(shape, z.name + ' · ' + cfg.dataset.currency + ' ' + z.fee, !z.active);
      });
      if (any) map.fitBounds(bounds, 40);
      else if (cfg.dataset.country) new google.maps.Geocoder().geocode({ componentRestrictions: { country: cfg.dataset.country } }, function (r, st) { if (st === 'OK' && r[0]) map.fitBounds(r[0].geometry.viewport); });
      bindDraw(); setTool('box');
    } catch (e) { fail(); }
  };

  /* ---------- price labels on the map ---------- */
  function centreOf(shape) {
    if (shape.getCenter) return shape.getCenter();
    var b = new google.maps.LatLngBounds(); shape.getPath().forEach(function (p) { b.extend(p); }); return b.getCenter();
  }
  function label(shape, text, off) {
    var o = new google.maps.OverlayView(), el = document.createElement('div');
    el.className = 'dz-label' + (off ? ' off' : ''); el.textContent = text; el.style.borderColor = shape.dzColor || '#5b3df5';
    o.onAdd = function () { this.getPanes().floatPane.appendChild(el); };
    o.draw = function () { var p = this.getProjection().fromLatLngToDivPixel(centreOf(shape)); if (p) { el.style.left = p.x + 'px'; el.style.top = p.y + 'px'; } };
    o.onRemove = function () { el.remove(); };
    o.setMap(map); shape.dzLabel = { o: o, el: el }; labels.push(o);
    if (shape.getPath) ['set_at', 'insert_at', 'remove_at'].forEach(function (ev) { shape.getPath().addListener(ev, function () { o.draw(); }); });
    return o;
  }

  /* ---------- tools ---------- */
  function setTool(t) {
    tool = t;
    document.querySelectorAll('[data-dz-tool]').forEach(function (b) { var on = b.dataset.dzTool === t; b.classList.toggle('ghost', !on); b.setAttribute('aria-pressed', on ? 'true' : 'false'); });
    if (!map) return;
    var lock = t !== 'pan';
    map.setOptions({ draggable: !lock, gestureHandling: lock ? 'none' : 'greedy', draggableCursor: lock ? 'crosshair' : null });
    setHint(t === 'box' ? 'Press and drag across the map to mark a rectangular zone.' : t === 'free' ? 'Press and drag around the area to draw its outline. Let go to close it.' : 'Drag to move the map, scroll to zoom. Click a zone to edit it.');
  }
  document.querySelectorAll('[data-dz-tool]').forEach(function (b) { b.addEventListener('click', function () { setTool(b.dataset.dzTool); }); });

  function bindDraw() {
    var start = null, pts = [], temp = null;
    function down(e) {
      if (tool === 'pan' || !e.latLng) return;
      clearDraft(); start = e.latLng; pts = [e.latLng];
      temp = new google.maps.Polygon({ map: map, paths: [e.latLng], strokeColor: '#5b3df5', strokeWeight: 2, fillColor: '#5b3df5', fillOpacity: 0.2, clickable: false });
    }
    function move(e) {
      if (!start || !e.latLng) return;
      if (tool === 'box') temp.setPath(rect(start, e.latLng));
      else { var last = pts[pts.length - 1]; if (google.maps.geometry.spherical.computeDistanceBetween(last, e.latLng) > metresPerPixel() * 4) { pts.push(e.latLng); temp.setPath(pts); } }
    }
    function up(e) {
      if (!start) return;
      var path = tool === 'box' ? rect(start, e && e.latLng ? e.latLng : start) : simplify(pts);
      start = null; temp.setMap(null); temp = null;
      if (path.length < 3 || google.maps.geometry.spherical.computeArea(path) < 2000) { setHint('That area is too small. Drag across a bigger area.'); return; }
      startDraft(path);
    }
    map.addListener('mousedown', down); map.addListener('mousemove', move); map.addListener('mouseup', up);
    Object.keys(shapes).forEach(function (id) { ['mousedown', 'mousemove', 'mouseup'].forEach(function (ev) { shapes[id].addListener(ev, function (e) { if (tool !== 'pan') ({ mousedown: down, mousemove: move, mouseup: up })[ev](e); }); }); });
    document.addEventListener('mouseup', function () { if (start) up(null); });
  }
  function rect(a, b) {
    var n = Math.max(a.lat(), b.lat()), s = Math.min(a.lat(), b.lat()), w = Math.min(a.lng(), b.lng()), e = Math.max(a.lng(), b.lng());
    return [new google.maps.LatLng(n, w), new google.maps.LatLng(n, e), new google.maps.LatLng(s, e), new google.maps.LatLng(s, w)];
  }
  function metresPerPixel() { return 156543.03392 * Math.cos(map.getCenter().lat() * Math.PI / 180) / Math.pow(2, map.getZoom()); }
  /* Douglas–Peucker on screen-ish coordinates, then cap at 60 points */
  function simplify(points) {
    if (points.length <= 3) return points;
    var xy = points.map(function (p) { return [p.lng() * Math.cos(p.lat() * Math.PI / 180), p.lat()]; });
    function dp(lo, hi, eps, keep) {
      var max = 0, idx = -1, a = xy[lo], b = xy[hi];
      for (var i = lo + 1; i < hi; i++) {
        var p = xy[i], dx = b[0] - a[0], dy = b[1] - a[1], len = dx * dx + dy * dy, t = len ? ((p[0] - a[0]) * dx + (p[1] - a[1]) * dy) / len : 0;
        t = Math.max(0, Math.min(1, t)); var ex = a[0] + t * dx - p[0], ey = a[1] + t * dy - p[1], d = Math.sqrt(ex * ex + ey * ey);
        if (d > max) { max = d; idx = i; }
      }
      if (max > eps && idx > 0) { dp(lo, idx, eps, keep); keep[idx] = 1; dp(idx, hi, eps, keep); }
    }
    var eps = metresPerPixel() * 3 / 111320, out;
    do { var keep = {}; keep[0] = keep[xy.length - 1] = 1; dp(0, xy.length - 1, eps, keep); out = points.filter(function (p, i) { return keep[i]; }); eps *= 1.6; } while (out.length > 60);
    return out;
  }

  /* ---------- editing ---------- */
  var draft = null;
  function clearDraft() { if (draft) { draft.setMap(null); draft = null; } restore(); }
  function restore() {
    if (current && shapes[current.id]) { var s = shapes[current.id]; if (s.setEditable) { s.setEditable(false); s.setDraggable(false); if (s.dzOrig) s.setPath(s.dzOrig); } s.setOptions({ strokeWeight: 2 }); if (s.dzLabel) s.dzLabel.o.draw(); }
    current = null;
  }
  function startDraft(path) {
    restore();
    draft = new google.maps.Polygon({ map: map, paths: path, editable: true, draggable: true, strokeColor: '#5b3df5', strokeWeight: 3, fillColor: '#5b3df5', fillOpacity: 0.25 });
    watch(draft); openForm({ id: 0, name: '', fee: '', priority: 100, rider: 0, agency: 0, active: 1, city: '' }, draft);
    setTool('pan'); setHint('Drag the corners to adjust the shape, then set the name and price and save.');
  }
  function pick(id) {
    var z = zones.find(function (x) { return x.id === id; }); if (!z) return;
    if (draft) { draft.setMap(null); draft = null; } restore();
    current = z; var s = shapes[id];
    if (s && s.getPath) { s.dzOrig = s.getPath().getArray().slice(); s.setEditable(true); s.setDraggable(true); s.setOptions({ strokeWeight: 3 }); watch(s); }
    if (s) map.fitBounds(s.getBounds ? s.getBounds() : (function () { var b = new google.maps.LatLngBounds(); s.getPath().forEach(function (p) { b.extend(p); }); return b; })(), 60);
    openForm(z, s && s.getPath ? s : null);
    setTool('pan');
  }
  function watch(poly) {
    if (poly.dzWatched) return; poly.dzWatched = true;
    var sync = function () { if (form && (poly === draft || (current && shapes[current.id] === poly))) fill(poly); };
    ['set_at', 'insert_at', 'remove_at'].forEach(function (ev) { poly.getPath().addListener(ev, sync); });
    poly.addListener('dragend', sync);
  }
  function fill(poly) {
    var path = poly.getPath().getArray();
    form.elements.polygon.value = JSON.stringify(path.map(function (p) { return [+p.lat().toFixed(6), +p.lng().toFixed(6)]; }));
    var km2 = google.maps.geometry.spherical.computeArea(path) / 1e6, sz = form.querySelector('[data-dz-size]');
    if (sz) sz.textContent = 'Area about ' + (km2 < 10 ? km2.toFixed(2) : Math.round(km2)) + ' km² · ' + path.length + ' corners';
  }
  function openForm(z, poly) {
    if (!form) return;
    form.hidden = false; form.elements.id.value = z.id; form.elements.name.value = z.name; form.elements.fee.value = z.fee;
    form.elements.priority.value = z.priority; form.elements.driver_id.value = String(z.rider || 0); form.elements.agency_id.value = z.agency || 0;
    form.elements.active.checked = !!z.active; form.elements.city_match.value = z.city || '';
    form.elements.polygon.value = ''; form.elements.lat.value = ''; form.elements.lng.value = ''; form.elements.radius_km.value = '';
    if (poly) fill(poly);
    else if (z.radius) { form.elements.lat.value = z.lat; form.elements.lng.value = z.lng; form.elements.radius_km.value = z.radius; form.querySelector('[data-dz-size]').textContent = 'Radius zone · ' + z.radius + ' km (change the radius under Advanced)'; }
    else form.querySelector('[data-dz-size]').textContent = 'Locality zone (edit the localities under Advanced)';
    form.querySelector('[data-dz-title]').textContent = z.id ? 'Edit ' + z.name : 'New zone';
    var del = form.querySelector('[data-dz-delete]'); del.hidden = !z.id; del.setAttribute('data-p-id', z.id);
    document.querySelectorAll('[data-dz-pick]').forEach(function (b) { b.classList.toggle('on', +b.dataset.dzPick === z.id); });
    setTimeout(function () { (z.id ? form.elements.fee : form.elements.name).focus(); }, 50);
  }
  if (form) form.querySelector('[data-dz-cancel]').addEventListener('click', function () { clearDraft(); form.hidden = true; document.querySelectorAll('[data-dz-pick]').forEach(function (b) { b.classList.remove('on'); }); setTool('box'); });
  document.querySelectorAll('[data-dz-pick]').forEach(function (b) { b.addEventListener('click', function () { if (map) pick(+b.dataset.dzPick); }); });
  var search = document.querySelector('[data-dz-search]');
  if (search) search.addEventListener('submit', function (e) {
    e.preventDefault(); var q = search.querySelector('input').value.trim(); if (!q || !map) return;
    new google.maps.Geocoder().geocode({ address: q, componentRestrictions: cfg.dataset.country ? { country: cfg.dataset.country } : undefined }, function (r, st) {
      if (st === 'OK' && r[0]) { if (r[0].geometry.viewport) map.fitBounds(r[0].geometry.viewport); else { map.setCenter(r[0].geometry.location); map.setZoom(14); } } else setHint('Place not found. Try a bigger town name.');
    });
  });

  if (window.google && google.maps && google.maps.importLibrary) window.dzMapsReady();
  else { var s = document.createElement('script'); s.src = 'https://maps.googleapis.com/maps/api/js?' + new URLSearchParams({ key: cfg.dataset.browserKey, loading: 'async', callback: 'dzMapsReady', v: 'weekly' }); s.async = true; s.onerror = function () { fail(); }; document.head.appendChild(s); }
})();
