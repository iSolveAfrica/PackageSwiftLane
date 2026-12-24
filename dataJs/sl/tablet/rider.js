/* Rider app and signed-out pages on a tablet (views/sl/tablet/_rapp.php). Nothing is queued: every action asks the server and says so only after the answer. */
(function () {
  'use strict';
  var SL = window.SL; if (!SL) return;
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };

  /* ---- maps: [data-rx-map] holds the SLRouteMap options as JSON; --pt/--pr/--pb/--pl on it keep the stops out from under the cards ---- */
  var maps = [];
  function pads(el) { var c = getComputedStyle(el), n = function (k) { return parseFloat(c.getPropertyValue(k)) || 0; }; return { t: n('--pt'), r: n('--pr'), b: n('--pb'), l: n('--pl') }; }
  document.addEventListener('load', function (e) {
    if (!e.target.src || !/leaflet\.js/.test(e.target.src) || !window.L || window.L.rxPads) return;
    window.L.rxPads = true;
    window.L.Map.addInitHook(function () {
      var m = this, box = m.getContainer().closest('.rx-map .slrm'), fit = m.fitBounds; if (!box) return;
      m.fitBounds = function (b, o) { var p = pads(box); return fit.call(m, b, Object.assign({}, o, { paddingTopLeft: [p.l + 34, p.t + 34], paddingBottomRight: [p.r + 34, p.b + 34] })); };
    });
  }, true);
  function mount() {
    maps = maps.filter(function (m) { if (m.el.isConnected) return true; try { m.map.destroy(); } catch (e) { /* already gone */ } return false; });
    $$('[data-rx-map]').forEach(function (el) {
      if (!window.SLRouteMap || maps.some(function (m) { return m.el === el; })) return;
      var s = el.querySelector('script'), o; if (!s) return; try { o = JSON.parse(s.textContent) || {}; } catch (e) { return; }
      o.onStopClick = function (id) { if (window.SLRiderRoute) { window.SLRiderRoute.pick(id, true); focusStop(id); return; } var a = document.querySelector('[data-rx-stop="' + id + '"]'); if (a) a.click(); };
      maps.push({ el: el, map: window.SLRouteMap.mount(el, o) });
    });
  }
  function mapOf(b) { var box = b.closest('.rx-map').querySelector('.slrm'); for (var i = 0; i < maps.length; i++) if (maps[i].el === box) return maps[i].map; return null; }
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-rx-zoom]'); if (!b) return;
    var k = b.getAttribute('data-rx-zoom'), m = mapOf(b);
    if (k === 'fit') { if (m) m.update({}); return; }
    var z = b.closest('.rx-map').querySelector('.leaflet-control-zoom-' + k); if (z) z.click();
  });
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-rx-me]'); if (!b) return;
    if (!navigator.geolocation) { SL.toast('This tablet has no location', true); return; }
    b.disabled = true;
    navigator.geolocation.getCurrentPosition(function (p) {
      b.disabled = false; var m = mapOf(b); if (m) m.update({ riders: [{ id: 'me', name: 'You', lat: p.coords.latitude, lng: p.coords.longitude, color: '#F6AD00' }] });
    }, function (x) { b.disabled = false; SL.toast(x.code === 1 ? 'Location is blocked for this app' : 'Location not found. Try again outside.', true); }, { enableHighAccuracy: true, timeout: 12000, maximumAge: 30000 });
  });
  function focusStop(id) { maps.forEach(function (m) { if (m.map) m.map.focus(id); }); }
  document.addEventListener('click', function (e) { var b = e.target.closest('[data-rr-pick]'); if (b) focusStop(b.getAttribute('data-rr-pick')); });
  /* the planned route follows the position its own script reads */
  if (document.getElementById('rr-data')) setInterval(function () {
    var p = document.visibilityState === 'visible' && window.SLRiderRoute && window.SLRiderRoute.position(); if (!p) return;
    maps.forEach(function (m) { if (m.at === p.ts) return; m.at = p.ts; m.map.update({ riders: [{ id: 'me', name: 'You', lat: p.lat, lng: p.lng, color: '#F6AD00' }] }); });
  }, 15000);
  document.addEventListener('tb:swap', mount); mount();

  /* ---- share the position of one delivery with dispatch until it is stopped or the page closes ---- */
  var share = null;
  function sendPos(id, d) { return fetch('ajax/sl/rider_position.php', { method: 'POST', keepalive: true, headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content }, body: new URLSearchParams(Object.assign({ id: id }, d)) }); }
  function say(t, on) { $$('[data-rx-share]').forEach(function (b) { var mine = share && b.getAttribute('data-rx-share') === share.id; b.textContent = mine ? 'Stop' : 'Share'; b.setAttribute('aria-pressed', String(!!mine)); }); var s = document.querySelector('[data-rx-share-say]'); if (s && t) s.textContent = t; if (on === false && t) SL.toast(t); }
  function stopShare(t) { if (!share) return; clearTimeout(share.t); var id = share.id; share = null; sendPos(id, { op: 'stop' }).catch(function () {}); say(t, false); }
  function sample() {
    var me = share; if (!me) return;
    navigator.geolocation.getCurrentPosition(function (p) {
      if (share !== me) return;
      sendPos(me.id, { lat: p.coords.latitude, lng: p.coords.longitude }).then(function (r) { if (!r.ok) throw new Error(); if (share !== me) return; say('Shared at ' + new Date().toTimeString().slice(0, 5)); me.t = setTimeout(sample, 30000); }).catch(function () { if (share === me) stopShare('Sharing paused. Try again when connected.'); });
    }, function () { if (share === me) stopShare('Location is not available'); }, { timeout: 15000, maximumAge: 10000 });
  }
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-rx-share]'); if (!b) return; var id = b.getAttribute('data-rx-share');
    if (share && share.id === id) { stopShare('Sharing stopped'); return; }
    if (!navigator.geolocation) { SL.toast('This tablet has no location', true); return; }
    if (share) stopShare('');
    share = { id: id }; say('Finding your position'); sample();
  });
  addEventListener('pagehide', function () { stopShare(''); });
  document.addEventListener('tb:swap', function () { say(''); });

  /* ---- handover on one screen: keypad, photo, name, fee; the red button waits for what the server needs ---- */
  $$('form[data-rx-hand]').forEach(function (f) {
    var code = f.elements.code, photo = f.elements.photo || f.elements.miarchivo, name = f.elements.receiver || f.elements.person_receives || f.elements.person, fee = f.elements.fee_collected;
    var go = f.querySelector('[type=submit]'), bad = f.querySelector('[data-rx-bad]'), img = f.querySelector('[data-rx-prev]'), many = code && +code.getAttribute('data-many');
    function fail(m) { bad.textContent = m; bad.hidden = !m; if (m) bad.focus(); }
    function sync() {
      var ok = { code: !!code && code.value !== '' && code.checkValidity(), photo: !!(photo && photo.files[0]), name: name.value.trim().length > 1, fee: !!(fee && fee.checked) }, first = true;
      f.querySelectorAll('[data-rx-step]').forEach(function (li) { var k = li.getAttribute('data-rx-step'), d = ok[k]; li.classList.toggle('ok', d); li.classList.toggle('now', !d && first && !li.hasAttribute('data-free')); if (!d && !li.hasAttribute('data-free')) first = false; });
      if (code && !many) { var b = code.parentNode.querySelectorAll('span'); for (var i = 0; i < b.length; i++) { b[i].textContent = code.value[i] || ''; b[i].classList.toggle('at', i === Math.min(code.value.length, 5)); } }
      if (f.getAttribute('aria-busy') !== 'true') go.disabled = !f.checkValidity() || !ok.name;
    }
    f.addEventListener('click', function (e) {
      var k = e.target.closest('[data-rx-key]'), n = e.target.closest('[data-rx-name]');
      if (n) { name.value = n.getAttribute('data-rx-name'); sync(); return; }
      if (!k) return; k = k.getAttribute('data-rx-key');
      if (k === 'clear') code.value = '';
      else if (k === 'back') code.value = code.value.replace(/(, *)?.$/, '');
      else if (!many) code.value = (code.value + k).slice(0, 6);
      else { var g = code.value.split(/ *, */); if (g[g.length - 1].length >= 6) { if (g.length >= many) return; g.push(''); } g[g.length - 1] += k; code.value = g.join(', '); }
      fail(''); sync();
    });
    f.addEventListener('input', function () { if (code && !many) code.value = code.value.replace(/\D/g, ''); sync(); });
    if (photo) photo.addEventListener('change', function () {
      var p = photo.files[0]; if (img.src) URL.revokeObjectURL(img.src);
      if (p && (p.size > 8 * 1048576 || !/^image\/(jpeg|png|webp)$/.test(p.type))) { photo.value = ''; p = null; fail('Use a JPEG, PNG or WebP photo under 8 MB'); } else fail('');
      img.hidden = !p; if (p) img.src = URL.createObjectURL(p); else img.removeAttribute('src');
      photo.closest('label').classList.toggle('on', !!p); f.querySelector('[data-rx-photo-say]').textContent = p ? 'Take it again' : 'Take a photo'; sync();
    });
    f.addEventListener('sl:done', function (e) {
      var j = e.detail || {}; if (j.success !== true) { sync(); return; }
      var to = f.getAttribute('data-rx-done'), id = f.getAttribute('data-rx-sync'); j.redirect = to; go.disabled = true;
      if (id) SL.post('ajax/sl/rider_route_ajax.php', { op: 'sync', request_id: id }).catch(function () {});
      setTimeout(function () { location.href = to; }, 700);
    });
    if (f.hasAttribute('data-rx-order')) f.addEventListener('submit', function (e) {
      e.preventDefault(); if (f.getAttribute('aria-busy') === 'true') return; f.setAttribute('aria-busy', 'true'); go.disabled = true; fail('');
      var c = code ? code.value.trim() : '';
      (c ? SL.post('ajax/pickup_code/pickup_code_ajax.php', { action: 'verify', module: 'air', 'order_ids[]': f.elements.shipment_id.value, code: c }) : Promise.resolve({ success: true })).then(function (j) {
        if (!j.success) throw new Error(j.message || 'That code does not match. Do not hand over the parcel.');
        var fd = new FormData(f); fd.delete('code'); return SL.post('ajax/courier/add_courier_delivered_ajax.php', fd);
      }).then(function (j) {
        if (!j.success) { var er = j.errors || {}; throw new Error(Object.keys(er).map(function (k) { return er[k]; }).join(' ') || j.message || 'The delivery was not saved. Try again.'); }
        SL.toast('Delivered'); setTimeout(function () { location.href = f.getAttribute('data-rx-done'); }, 500);
      }).catch(function (x) { f.removeAttribute('aria-busy'); fail(x.message); sync(); });
    });
    sync();
  });

  /* ---- chat: the written message opens in WhatsApp or as a text ---- */
  document.addEventListener('submit', function (e) {
    var f = e.target.closest('[data-rx-write]'); if (!f) return; e.preventDefault();
    var t = f.elements.t.value.trim(), wa = f.getAttribute('data-wa'), sms = f.getAttribute('data-sms'); if (!t) return;
    if (wa) window.open(wa + '?text=' + encodeURIComponent(t), '_blank', 'noopener'); else location.href = sms + '?&body=' + encodeURIComponent(t);
  });

  /* ---- wallet: quick amounts; settings: a switch saved on the server ---- */
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-rx-amount]'); if (b) {
      b.closest('form').elements.amount.value = b.getAttribute('data-rx-amount');
      $$('[data-rx-amount]', b.parentNode).forEach(function (x) { x.classList.toggle('on', x === b); x.setAttribute('aria-pressed', String(x === b)); }); return;
    }
    var s = e.target.closest('[data-rx-switch]'); if (!s || s.getAttribute('aria-busy') === 'true') return;
    var on = s.getAttribute('aria-checked') !== 'true', set = function (v) { s.setAttribute('aria-checked', String(v)); s.classList.toggle('on', v); };
    set(on); s.setAttribute('aria-busy', 'true');
    SL.post('ajax/sl/rider_app_ajax.php', { key: s.getAttribute('data-rx-switch'), value: on ? 1 : 0 }).then(function (j) { if (j.success !== true) set(!on); if (j.message) SL.toast(j.message, j.success !== true); }).catch(function (e) { set(!on); SL.toast((e && e.message) || SL.netError, true); }).finally(function () { s.removeAttribute('aria-busy'); });
  });

  /* ---- a problem at a stop: the choices become the note of the failed attempt ---- */
  $$('form[data-rx-issue]').forEach(function (f) {
    function kind() { return f.querySelector('[name=kind]:checked'); }
    function show() { var k = kind().value; $$('[data-rx-kind]', f).forEach(function (x) { var on = x.getAttribute('data-rx-kind') === k; x.hidden = !on; $$('select,textarea', x).forEach(function (i) { i.disabled = !on; }); }); }
    f.addEventListener('change', function (e) { if (e.target.name === 'kind') show(); });
    f.addEventListener('submit', function () {
      var k = kind(), box = f.querySelector('[data-rx-kind="' + k.value + '"]'), bits = [];
      $$('select,textarea', box).forEach(function (i) { var v = i.value.trim().replace(/\s+/g, ' '); if (v) bits.push(v); });
      f.elements.note.value = k.getAttribute('data-say') + (bits.length ? ': ' + bits.join('. ') : '');
    });
    f.addEventListener('sl:done', function (e) {
      var j = e.detail || {}; if (j.success !== true) return; var to = f.getAttribute('data-next'), id = f.getAttribute('data-sync'); j.redirect = to;
      if (id) SL.post('ajax/sl/rider_route_ajax.php', { op: 'sync', request_id: id }).catch(function () {});
      setTimeout(function () { location.href = to; }, 700);
    });
    show();
  });
})();
