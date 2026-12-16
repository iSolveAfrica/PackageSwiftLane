/* Settings > Maps & addresses (maps_settings.php): live preview of the form before it is saved, the
   provider-specific sections, "Use preview" and the address try-out. Uses assets/swiftlane/slmaps.js. */
(function () {
  'use strict';
  var form = document.getElementById('ms-form'), el = document.getElementById('ms-preview');
  if (!form || !el) return;
  var data = JSON.parse(document.getElementById('ms-data').textContent || '{}');
  var map = null, busy = false, again = false;
  var val = function (n) { var f = form.elements[n]; if (!f) return ''; if (f.length && f[0] && f[0].type === 'radio') { for (var i = 0; i < f.length; i++) if (f[i].checked) return f[i].value; return ''; } return f.type === 'checkbox' ? (f.checked ? '1' : '') : f.value; };

  function sections() {
    var p = val('provider');
    form.querySelectorAll('[data-ms-when]').forEach(function (s) { s.hidden = s.getAttribute('data-ms-when') !== p; });
  }
  function render() {
    if (!window.SLMaps) { setTimeout(render, 150); return; }
    if (busy) { again = true; return; }
    busy = true;
    var C = window.SLMaps.config, p = val('provider'), lat = parseFloat(val('center_lat')), lng = parseFloat(val('center_lng')), z = parseInt(val('zoom'), 10);
    var style = val('osm_style'), t = data.tiles[style] || data.tiles.standard;
    C.provider = p === 'google' && data.key ? 'google' : 'osm';
    C.key = C.key || data.key;
    C.type = val('google_type'); C.styles = (data.styles[val('google_theme')] || []).slice(); C.theme = val('google_theme'); C.traffic = val('google_traffic') === '1';
    Object.keys(data.layerRules || {}).forEach(function (k) { if (val('show_' + k) !== '1') C.styles = C.styles.concat(data.layerRules[k]); });
    C.controls = {}; form.querySelectorAll('[name^=ctl_]').forEach(function (f) { C.controls[f.name.slice(4)] = f.checked; });
    var mn = parseInt(val('min_zoom'), 10), mx = parseInt(val('max_zoom'), 10), bk = parseInt(val('bounds_km'), 10);
    C.minZoom = isFinite(mn) ? mn : 2; C.maxZoom = isFinite(mx) ? mx : 20; C.sat = data.sat;
    var la0 = parseFloat(val('center_lat')), ln0 = parseFloat(val('center_lng'));
    C.bounds = bk > 0 && isFinite(la0) && isFinite(ln0) ? [[la0 - bk / 111.32, ln0 - bk / (111.32 * Math.cos(la0 * Math.PI / 180))], [la0 + bk / 111.32, ln0 + bk / (111.32 * Math.cos(la0 * Math.PI / 180))]] : null;
    C.tiles = { url: t.url, attr: t.attr, max: t.max, sub: t.sub, style: style };
    var center = isFinite(lat) && isFinite(lng) ? [lat, lng] : C.center, zoom = isFinite(z) ? z : C.zoom;
    if (map) { center = [map.getCenter().lat, map.getCenter().lng]; zoom = map.getZoom(); map.remove(); map = null; }
    el.innerHTML = '';
    document.getElementById('ms-prev-what').textContent = C.provider === 'google' ? 'Google · ' + (form.querySelector('[name=google_type] option:checked') || {}).textContent : 'OpenStreetMap · ' + (form.querySelector('[name=osm_style] option:checked') || {}).textContent;
    document.getElementById('ms-prev-note').textContent = p === 'google' && !data.key ? 'Save a Google browser key to preview Google Maps. Showing OpenStreetMap meanwhile.' : 'Changes show here before you save. A new Google key is used after saving.';
    window.SLMaps.leaflet(el, { center: center, zoom: zoom }).then(function (m) {
      map = m;
      m.on('slmaps:fallback', function () { document.getElementById('ms-prev-note').textContent = 'Google Maps did not load with the saved browser key (check that the Maps JavaScript API is enabled and this web address is allowed). Showing OpenStreetMap.'; });
      busy = false; if (again) { again = false; render(); }
    }).catch(function () { busy = false; el.textContent = 'The map library could not load.'; });
  }
  document.addEventListener('slmaps:auth-failed', function () { document.getElementById('ms-prev-note').textContent = 'Google rejected the browser key for this web address. Allow this address on the key in the Google Cloud console.'; });
  form.addEventListener('change', function (e) {
    if (!e.target.matches('[data-ms]') && !e.target.matches('[name=provider]')) return;
    sections();
    if (/^(center_lat|center_lng|zoom)$/.test(e.target.name) && map) { var la = parseFloat(val('center_lat')), ln = parseFloat(val('center_lng')), z = parseInt(val('zoom'), 10); if (isFinite(la) && isFinite(ln)) map.setView([la, ln], isFinite(z) ? z : map.getZoom()); return; }
    render();
  });
  document.getElementById('ms-use-view').addEventListener('click', function () {
    if (!map) return;
    var c = map.getCenter();
    form.elements.center_lat.value = c.lat.toFixed(6); form.elements.center_lng.value = c.lng.toFixed(6); form.elements.zoom.value = Math.max(2, Math.min(18, map.getZoom()));
  });
  var tryIn = document.getElementById('ms-addr-try');
  if (tryIn) tryIn.addEventListener('sl:address', function (e) {
    var a = e.detail || {};
    document.getElementById('ms-addr-out').textContent = [a.city, a.region, a.country].filter(Boolean).join(' · ') + '  ·  ' + a.lat + ', ' + a.lng;
    if (map && a.lat) map.setView([+a.lat, +a.lng], 16);
  });
  sections();
  render();
})();
