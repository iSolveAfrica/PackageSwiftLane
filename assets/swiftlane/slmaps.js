/* Swift Lane maps: one loader for every map and address field (settings: maps_settings.php,
 * config: helpers/sl_maps.php -> window.SL_MAPS, printed by views/sl/inc/head.php).
 *
 *   SLMaps.leaflet(el, {center, zoom, ...L.map options}) -> Promise<L.Map> with the chosen base map:
 *       Google Maps through the official Maps JavaScript API (Leaflet.GridLayer.GoogleMutant), or an
 *       OpenStreetMap style (standard, light, dark, topographic, satellite).
 *   SLMaps.baseLayer(map)          adds the base map to an existing Leaflet map (route planner, tracking)
 *   SLMaps.loadLeaflet()           -> Promise<L>
 *   SLMaps.loadGoogle()            -> Promise<google.maps> (one script tag for the whole page)
 *   SLMaps.googleOptions(extra)    map type, styles / colour scheme for pages that use google.maps directly
 *   SLMaps.address(input, opts)    address suggestions (Google Places or OpenStreetMap Nominatim);
 *                                  fills data-sl-address-* fields of the same form (lat, lng, city, region, country, place)
 * Every input with data-sl-address is enhanced automatically.
 */
(function () {
  'use strict';
  if (window.SLMaps) return;
  var C = window.SL_MAPS || { provider: 'osm', key: '', tiles: { url: 'https://tile.openstreetmap.org/{z}/{x}/{y}.png', attr: '&copy; OpenStreetMap contributors', max: 19, sub: '' },
    center: [7.9465, -1.0232], zoom: 7, type: 'roadmap', styles: [], theme: 'default', address: 'osm', country: 'GH', lib: {} };
  var cache = {};

  function script(src) {
    if (cache[src]) return cache[src];
    cache[src] = new Promise(function (ok, no) {
      var s = document.createElement('script'); s.src = src; s.async = true;
      s.onload = function () { ok(); }; s.onerror = function () { delete cache[src]; no(new Error('Could not load ' + src)); };
      document.head.appendChild(s);
    });
    return cache[src];
  }
  function css(href) {
    if (!href || document.querySelector('link[href="' + href + '"]')) return;
    var l = document.createElement('link'); l.rel = 'stylesheet'; l.href = href; document.head.appendChild(l);
  }

  function loadLeaflet() {
    if (window.L && window.L.map) return Promise.resolve(window.L);
    css(C.lib && C.lib.leafletCss);
    return script((C.lib && C.lib.leafletJs) || 'assets/vendor/libs/leaflet/leaflet.js').then(function () { return window.L; });
  }

  var googlePromise = null, authFailed = false;
  function loadGoogle() {
    if (window.google && window.google.maps && window.google.maps.Map) return Promise.resolve(window.google.maps);
    if (googlePromise) return googlePromise;
    if (!C.key) return Promise.reject(new Error('No Google Maps key: add it in Settings > Maps & addresses'));
    googlePromise = new Promise(function (ok, no) {
      var cb = '__slGoogleReady' + Date.now();
      window[cb] = function () { ok(window.google.maps); try { delete window[cb]; } catch (e) { window[cb] = undefined; } };
      var prevAuth = window.gm_authFailure;
      window.gm_authFailure = function () { authFailed = true; document.dispatchEvent(new CustomEvent('slmaps:auth-failed')); if (prevAuth) prevAuth(); };
      var s = document.createElement('script');
      s.src = 'https://maps.googleapis.com/maps/api/js?' + new URLSearchParams({ key: C.key, libraries: 'places', loading: 'async', callback: cb, v: 'weekly' });
      s.async = true; s.onerror = function () { googlePromise = null; no(new Error('Google Maps could not load')); };
      document.head.appendChild(s);
    });
    return googlePromise;
  }

  function osmLayer(L, sat) {
    var t = (sat && C.sat) || C.tiles || {};
    return L.tileLayer(t.url, { attribution: t.attr, maxZoom: t.max || 19, subdomains: t.sub || 'abc', detectRetina: true });
  }

  /* Base map on a Leaflet map. Google first when chosen; OpenStreetMap when Google cannot load. */
  function baseLayer(map, sat) {
    var L = window.L;
    if (!map._slPrefs) prefs(map);
    if (C.provider === 'google' && C.key) {
      return loadGoogle().then(function () { return script(C.lib.mutantJs); }).then(function () {
        var g = L.gridLayer.googleMutant({ type: sat ? 'hybrid' : (C.type || 'roadmap'), styles: sat ? [] : (C.styles || []), maxZoom: 21 });
        if (C.traffic) g.addGoogleLayer('TrafficLayer');
        g.addTo(map);
        // key refused for this web address (or billing off): show OpenStreetMap instead of Google's error page
        var swap = function () { if (!map.hasLayer(g)) return; map.removeLayer(g); osmLayer(L).addTo(map); map.fire('slmaps:fallback'); };
        if (authFailed) setTimeout(swap, 0); else document.addEventListener('slmaps:auth-failed', swap);
        return g;
      }).catch(function () { var o = osmLayer(L, sat).addTo(map); map.fire('slmaps:fallback'); return o; }).then(function (b) { map._slBase = b; return b; });
    }
    var o = osmLayer(L, sat).addTo(map); map._slBase = o;
    return Promise.resolve(o);
  }

  /* Settings > Maps & addresses: controls, zoom range and movement limit on every Leaflet map */
  function prefs(map) {
    var L = window.L, k = C.controls || {}; map._slPrefs = true;
    if (k.zoom === false && map.zoomControl) map.removeControl(map.zoomControl);
    if (k.scroll === false) map.scrollWheelZoom.disable();
    if (k.drag === false) map.dragging.disable();
    if (k.dblclick === false) map.doubleClickZoom.disable();
    if (C.minZoom) map.setMinZoom(C.minZoom);
    if (C.maxZoom) map.setMaxZoom(C.maxZoom);
    if (C.bounds) { map.options.maxBoundsViscosity = 1; map.setMaxBounds(C.bounds); }
    if (k.scale) L.control.scale({ imperial: false }).addTo(map);
    var bar = null;
    function button(label, title, fn) {
      if (!bar) {
        var Ctl = L.Control.extend({ options: { position: 'topright' }, onAdd: function () { bar = L.DomUtil.create('div', 'leaflet-bar sl-map-tools'); L.DomEvent.disableClickPropagation(bar); return bar; } });
        new Ctl().addTo(map);
      }
      var a = L.DomUtil.create('a', '', bar); a.href = '#'; a.role = 'button'; a.title = title; a.setAttribute('aria-label', title); a.innerHTML = label;
      L.DomEvent.on(a, 'click', function (e) { L.DomEvent.preventDefault(e); fn(a); });
      return a;
    }
    if (k.fullscreen) button('&#x26F6;', 'Full screen', function () {
      var el = map.getContainer();
      if (document.fullscreenElement) document.exitFullscreen(); else if (el.requestFullscreen) el.requestFullscreen().then(function () { setTimeout(function () { map.invalidateSize(); }, 200); });
    });
    if (k.maptype) button('Satellite', 'Switch between map and satellite', function (a) {
      var sat = !map._slSat; map._slSat = sat; a.textContent = sat ? 'Map' : 'Satellite';
      var old = map._slBase; baseLayer(map, sat).then(function () { if (old) map.removeLayer(old); });
    });
    document.addEventListener('fullscreenchange', function () { setTimeout(function () { map.invalidateSize(); }, 200); });
  }

  function leaflet(el, opts) {
    opts = opts || {};
    return loadLeaflet().then(function (L) {
      var map = L.map(el, Object.assign({ zoomControl: true, attributionControl: true }, opts, { center: opts.center || C.center, zoom: opts.zoom || C.zoom }));
      return baseLayer(map).then(function () { return map; });
    });
  }

  function googleOptions(extra) {
    var o = { mapTypeId: C.type || 'roadmap', center: { lat: C.center[0], lng: C.center[1] }, zoom: C.zoom, streetViewControl: false };
    // maps with a mapId (advanced markers) take no style array; they follow the colour scheme instead
    if (extra && extra.mapId) { if (C.theme === 'dark' && window.google && google.maps.ColorScheme) o.colorScheme = google.maps.ColorScheme.DARK; }
    else if (C.styles && C.styles.length) o.styles = C.styles;
    o = Object.assign(o, extra || {});
    // Settings > Maps & addresses decide the controls, over what each page asked for
    var k = C.controls;
    if (k) {
      o.zoomControl = k.zoom !== false; o.fullscreenControl = !!k.fullscreen; o.mapTypeControl = !!k.maptype; o.streetViewControl = !!k.streetview;
      o.scaleControl = !!k.scale; o.disableDoubleClickZoom = k.dblclick === false;
      o.gestureHandling = k.drag === false ? 'none' : (k.scroll === false ? 'cooperative' : (o.gestureHandling || 'greedy'));
      o.clickableIcons = !(C.styles || []).some(function (r) { return r.featureType === 'poi.business'; });
    }
    if (C.minZoom) o.minZoom = C.minZoom;
    if (C.maxZoom) o.maxZoom = C.maxZoom;
    if (C.bounds) o.restriction = { latLngBounds: { south: C.bounds[0][0], west: C.bounds[0][1], north: C.bounds[1][0], east: C.bounds[1][1] }, strictBounds: false };
    return o;
  }
  function applyGoogle(map) {
    if (C.traffic && window.google) new google.maps.TrafficLayer().setMap(map);
    return map;
  }

  /* ------------------------------------------------------------ addresses */
  /* Fill the fields of the address scope. Linked dropdowns (country -> region -> city, whose options load
     after the previous one changes) are filled in that order, waiting for each list to load. */
  var ORDER = ['country', 'countrycode', 'region', 'city', 'postcode', 'street', 'lat', 'lng', 'place'];
  function norm(t) { return String(t || '').toLowerCase().replace(/\b(region|state|municipal|metropolitan|district)\b/g, '').replace(/[^a-z0-9]/g, ''); }
  function setSelect(f, value) {
    var want = norm(value);
    if (!want) return false;
    var opt = Array.prototype.find.call(f.options, function (o) { return norm(o.text) === want || norm(o.value) === want; })
      || Array.prototype.find.call(f.options, function (o) { var n = norm(o.text); return n && (n.indexOf(want) === 0 || want.indexOf(n) === 0); });
    if (!opt || !opt.value) return false;
    f.value = opt.value; f.dispatchEvent(new Event('change', { bubbles: true }));
    return true;
  }
  function waitOptions(f, ms) {
    return new Promise(function (ok) {
      var t0 = Date.now(), n0 = f.options.length;
      (function poll() { if (f.options.length > Math.max(1, n0 === 1 ? 1 : 0) || Date.now() - t0 > ms) return ok(); setTimeout(poll, 120); })();
    });
  }
  function fill(scope, data) {
    if (!scope) return Promise.resolve();
    var chain = Promise.resolve();
    ORDER.concat(Object.keys(data).filter(function (k) { return ORDER.indexOf(k) < 0; })).forEach(function (k) {
      if (data[k] === undefined || data[k] === null || data[k] === '') return;
      scope.querySelectorAll('[data-sl-address-' + k + ']').forEach(function (f) {
        chain = chain.then(function () {
          if (f.tagName === 'SELECT') return waitOptions(f, 2500).then(function () { setSelect(f, data[k]); });
          if (f.value === '' || ['lat', 'lng', 'place'].indexOf(k) >= 0 || f.hasAttribute('data-sl-address-overwrite')) { f.value = data[k]; f.dispatchEvent(new Event('change', { bubbles: true })); }
        });
      });
    });
    return chain;
  }
  function box(input) {
    var list = document.createElement('div'); list.className = 'sl-addr-list'; list.setAttribute('role', 'listbox'); list.hidden = true;
    input.setAttribute('autocomplete', 'off'); input.setAttribute('aria-autocomplete', 'list');
    var wrap = input.parentElement; if (getComputedStyle(wrap).position === 'static') wrap.style.position = 'relative';
    wrap.appendChild(list);
    return list;
  }
  function address(input, opts) {
    if (!input || input._slAddr) return; input._slAddr = true;
    opts = opts || {};
    // the fields filled from a suggestion: the address row it sits in, else its form
    var form = input.closest('[data-sl-address-scope],[data-addr-row]') || input.form || input.closest('section,.sl-card');
    var list = box(input), timer = null, items = [], active = -1, session = null, google = C.address === 'google' && C.key;
    function close() { list.hidden = true; active = -1; }
    function show(rows) {
      items = rows; list.innerHTML = '';
      rows.forEach(function (r, i) {
        var o = document.createElement('div'); o.className = 'sl-addr-opt'; o.setAttribute('role', 'option'); o.id = (input.id || 'sla') + '-o' + i;
        var b = document.createElement('b'); b.textContent = r.main; var s = document.createElement('small'); s.textContent = r.sub || '';
        o.appendChild(b); o.appendChild(s); o.addEventListener('mousedown', function (e) { e.preventDefault(); pick(i); }); list.appendChild(o);
      });
      var foot = document.createElement('div'); foot.className = 'sl-addr-by'; foot.textContent = google ? 'Suggestions by Google' : 'Suggestions © OpenStreetMap contributors'; list.appendChild(foot);
      list.hidden = !rows.length;
    }
    function pick(i) {
      var r = items[i]; if (!r) return; close();
      r.resolve().then(function (d) { input.value = d.address || r.main; fill(form, d); input.dispatchEvent(new CustomEvent('sl:address', { bubbles: true, detail: d })); }).catch(function () { input.value = r.main; });
    }
    function googleSearch(q) {
      return loadGoogle().then(function (gm) { return gm.importLibrary('places'); }).then(function (places) {
        session = session || new places.AutocompleteSessionToken();
        var req = { input: q, sessionToken: session };
        if (C.country) req.includedRegionCodes = [C.country.toLowerCase()];
        return places.AutocompleteSuggestion.fetchAutocompleteSuggestions(req).then(function (res) {
          return (res.suggestions || []).filter(function (s) { return s.placePrediction; }).slice(0, 6).map(function (s) {
            var p = s.placePrediction;
            return { main: p.mainText ? p.mainText.text : p.text.text, sub: p.secondaryText ? p.secondaryText.text : '', resolve: function () {
              var place = p.toPlace(); session = null;
              return place.fetchFields({ fields: ['formattedAddress', 'location', 'addressComponents', 'id'] }).then(function () {
                var c = {}; (place.addressComponents || []).forEach(function (a) { (a.types || []).forEach(function (t) { c[t] = a.longText; c[t + '_short'] = a.shortText; }); });
                return { address: place.formattedAddress, lat: place.location.lat().toFixed(6), lng: place.location.lng().toFixed(6), place: place.id,
                  city: c.locality || c.sublocality || c.administrative_area_level_2 || '', region: c.administrative_area_level_1 || '', country: c.country || '', countrycode: c.country_short || '', postcode: c.postal_code || '',
                  street: [c.street_number, c.route].filter(Boolean).join(' ') };
              });
            } };
          });
        });
      });
    }
    function osmSearch(q) {
      var u = 'https://nominatim.openstreetmap.org/search?' + new URLSearchParams(Object.assign({ q: q, format: 'jsonv2', addressdetails: 1, limit: 6 }, C.country ? { countrycodes: C.country.toLowerCase() } : {}));
      return fetch(u, { headers: { Accept: 'application/json' } }).then(function (r) { return r.json(); }).then(function (rows) {
        return rows.map(function (r) {
          var a = r.address || {};
          return { main: r.name || r.display_name.split(',')[0], sub: r.display_name, resolve: function () {
            return Promise.resolve({ address: r.display_name, lat: (+r.lat).toFixed(6), lng: (+r.lon).toFixed(6), place: 'osm:' + r.osm_type + r.osm_id,
              city: a.city || a.town || a.village || a.suburb || a.county || '', region: a.state || a.region || '', country: a.country || '', countrycode: (a.country_code || '').toUpperCase(),
              postcode: a.postcode || '', street: [a.house_number, a.road].filter(Boolean).join(' ') });
          } };
        });
      });
    }
    input.addEventListener('input', function () {
      clearTimeout(timer);
      var q = input.value.trim();
      ['lat', 'lng', 'place'].forEach(function (k) { form && form.querySelectorAll('[data-sl-address-' + k + ']').forEach(function (f) { f.value = ''; }); });
      if (q.length < 3) { close(); return; }
      // Nominatim allows one request a second: wait until typing pauses
      timer = setTimeout(function () { (google ? googleSearch(q) : osmSearch(q)).then(show).catch(close); }, google ? 220 : 650);
    });
    input.addEventListener('keydown', function (e) {
      if (list.hidden) return;
      var opts = list.querySelectorAll('.sl-addr-opt');
      if (e.key === 'ArrowDown' || e.key === 'ArrowUp') { e.preventDefault(); active = (active + (e.key === 'ArrowDown' ? 1 : -1) + opts.length) % opts.length; opts.forEach(function (o, i) { o.classList.toggle('on', i === active); }); input.setAttribute('aria-activedescendant', opts[active].id); }
      else if (e.key === 'Enter' && active >= 0) { e.preventDefault(); pick(active); }
      else if (e.key === 'Escape') close();
    });
    input.addEventListener('blur', function () { setTimeout(close, 150); });
  }

  window.SLMaps = { config: C, loadLeaflet: loadLeaflet, loadGoogle: loadGoogle, baseLayer: baseLayer, leaflet: leaflet, googleOptions: googleOptions, applyGoogle: applyGoogle, address: address };

  function enhance(root) { (root || document).querySelectorAll('input[data-sl-address],textarea[data-sl-address]').forEach(function (i) { address(i); }); }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', function () { enhance(); }); else enhance();
  document.addEventListener('sl:dialog-open', function (e) { enhance(e.target); });
  if (window.MutationObserver) new MutationObserver(function (m) { m.forEach(function (x) { x.addedNodes.forEach(function (n) { if (n.nodeType === 1 && n.querySelector) enhance(n); }); }); })
    .observe(document.documentElement, { childList: true, subtree: true });
})();
