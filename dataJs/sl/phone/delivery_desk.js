/* Staff delivery screens on the phone (views/sl/phone/{DispatchQueues,DeliveryOffers,DeliveryPrices,DeliveryZones}.php).
   Saving goes through the shared data-sl-form code; this file only fills the sheets and counts the choices. */
(function () {
  'use strict';
  var $ = function (s, r) { return (r || document).querySelector(s); }, all = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
  /* a form that writes to customers: ask once, then send it */
  function askSend(f, q, yes) {
    var ok = false;
    f.addEventListener('submit', function (e) {
      if (ok) { ok = false; return; }
      e.preventDefault(); e.stopImmediatePropagation();
      SL.ask(q(), yes(), function () { ok = true; f.requestSubmit(e.submitter || undefined); });
    });
  }

  /* ---- dispatch queues: one sheet for both kinds of job ---- */
  var af = $('[data-ds-form]');
  if (af) document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-ds-assign]'); if (!b) return;
    var door = b.dataset.dsAssign === 'request', sel = af.elements.driver_id, a = b.dataset.agency, n = 0;
    af.setAttribute('action', door ? af.dataset.request : af.dataset.order);
    af.elements.id.value = b.dataset.id; sel.value = '';
    $('[data-ds-name]', af).textContent = b.dataset.name; $('[data-ds-addr]', af).textContent = b.dataset.addr;
    all('option[data-agency]', sel).forEach(function (o) { var ok = a === '0' || o.dataset.agency === a; o.hidden = o.disabled = !ok; if (ok) n++; });
    $('[data-ds-none]', af).hidden = n > 0; $('[type=submit]', af).disabled = !n;
    var o = $('[data-ds-open]', af); o.hidden = !b.dataset.href; o.style.display = b.dataset.href ? '' : 'none'; if (b.dataset.href) o.href = b.dataset.href;
  }, true);

  /* ---- offers ---- */
  var of = $('[data-ds-offers]');
  if (of) {
    var rows = all('#ds-cands .ds-pick'), allBox = $('[data-ds-all]', of), send = $('[data-ds-send]', of);
    var count = function () {
      var n = rows.filter(function (r) { return $('input', r).checked; }).length, ch = all('[data-ds-ch]:checked', of).length, seen = rows.filter(function (r) { return !r.hidden; });
      $('[data-ds-count]', of).textContent = n + ' selected';
      allBox.checked = seen.length > 0 && seen.every(function (r) { return $('input', r).checked; });
      send.disabled = !n || !ch || n > 200;
      send.textContent = !n ? 'Choose customers' : !ch ? 'Choose a way to send' : n > 200 ? 'Choose 200 or fewer' : 'Send offer to ' + n + ' customer' + (n > 1 ? 's' : '');
    };
    all('[data-ds-show]', of).forEach(function (b) {
      b.addEventListener('click', function () {
        var k = b.dataset.dsShow, n = 0;
        all('[data-ds-show]', of).forEach(function (x) { x.classList.toggle('on', x === b); x.setAttribute('aria-pressed', String(x === b)); });
        rows.forEach(function (r) { r.hidden = !(k === 'all' || (k === 'new' && r.dataset.new === '1') || (k === 'sent' && r.dataset.new === '0') || (k === 'old' && r.dataset.old === '1')); if (r.hidden) $('input', r).checked = false; else n++; });
        $('#ds-cands').hidden = !n; $('#ds-none').hidden = !!n; count();
      });
    });
    of.addEventListener('change', function (e) { if (e.target === allBox) rows.forEach(function (r) { if (!r.hidden) $('input', r).checked = allBox.checked; }); count(); });
    askSend(of, function () { return send.textContent + '? They get the message now.'; }, function () { return send.textContent; });
    count();
  }

  /* ---- prices: a price goes to a customer, so ask once ---- */
  document.querySelectorAll('form[data-ds-price]').forEach(function (f) {
    askSend(f, function () { return 'Send this price? The customer gets a message and can approve it.'; }, function () { return 'Send price'; });
  });

  /* ---- zones, when the map editor is not there to fill the form ---- */
  var zf = $('[data-dz-form]');
  if (zf) {
    var F = zf.elements, open = function (z) {
      zf.hidden = false;
      F.id.value = z.id; F.name.value = z.name; F.fee.value = z.fee; F.priority.value = z.priority; F.driver_id.value = String(z.rider || 0); if (F.driver_id.selectedIndex < 0) F.driver_id.value = '0';
      F.agency_id.value = z.agency || 0; F.active.checked = !!z.active; F.city_match.value = z.city || '';
      F.polygon.value = z.polygon ? JSON.stringify(z.polygon) : '';
      F.lat.value = z.lat === null ? '' : z.lat; F.lng.value = z.lng === null ? '' : z.lng; F.radius_km.value = z.radius === null ? '' : z.radius;
      $('[data-dz-title]', zf).textContent = z.id ? 'Edit ' + z.name : 'New zone';
      $('[data-dz-size]', zf).textContent = z.polygon ? 'This zone has a drawn outline of ' + z.polygon.length + ' points. It stays as it is.' : 'Give it place names, a circle, or both.';
      var del = $('[data-dz-delete]', zf); del.hidden = !z.id; del.setAttribute('data-p-id', z.id);
      zf.scrollIntoView({ block: 'start' }); $('[data-dz-title]', zf).focus({ preventScroll: true });
    };
    all('[data-dz-pick]').forEach(function (b) { b.addEventListener('click', function () { setTimeout(function () { if (zf.hidden || F.id.value !== b.dataset.dzPick) open(JSON.parse(b.dataset.zone)); else zf.scrollIntoView({ block: 'start' }); }, 0); }); });
    var nw = $('[data-ds-new]'); if (nw) nw.addEventListener('click', function () { open({ id: 0, name: '', fee: '', priority: 100, rider: 0, agency: 0, active: 1, city: '', polygon: null, lat: null, lng: null, radius: null }); });
    $('[data-dz-cancel]', zf).addEventListener('click', function () { zf.hidden = true; });
    $('[data-ds-here]', zf).addEventListener('click', function () {
      var b = this; if (!navigator.geolocation) { SL.toast('This phone does not give a location', true); return; }
      b.disabled = true;
      navigator.geolocation.getCurrentPosition(function (p) { b.disabled = false; F.lat.value = p.coords.latitude.toFixed(6); F.lng.value = p.coords.longitude.toFixed(6); if (!F.radius_km.value) F.radius_km.focus(); }, function () { b.disabled = false; SL.toast('Location is blocked. Type the numbers instead.', true); }, { enableHighAccuracy: true, timeout: 15000 });
    });
  }
})();
