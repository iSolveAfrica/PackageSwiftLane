/* Attendance page (attendance.php): live clock, phone check-in with GPS, board filters, checklists, search, live refresh. */
(function () {
  'use strict';
  var pad = function (n) { return (n < 10 ? '0' : '') + n; };
  var clock = document.querySelector('[data-att-clock]');
  if (clock) setInterval(function () { var d = new Date(); clock.textContent = pad(d.getHours()) + ':' + pad(d.getMinutes()); }, 5000);

  /* phone check-in */
  var box = document.querySelector('[data-att-checkin]');
  if (box) {
    var geo = document.querySelector('[data-att-geo]');
    var setGeo = function (txt, cls) { if (geo) { geo.textContent = txt; geo.className = 'att-geo ' + (cls || ''); } };
    box.querySelectorAll('[data-dir]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        if (!navigator.geolocation) { setGeo('This browser cannot share your location. Use the office device.', 'bad'); return; }
        var label = btn.innerHTML; btn.disabled = true; btn.textContent = 'Finding your location…';
        navigator.geolocation.getCurrentPosition(async function (pos) {
          btn.textContent = 'Checking ' + btn.dataset.dir + '…';
          var fd = new FormData();
          fd.set('op', 'checkin'); fd.set('direction', btn.dataset.dir); fd.set('_csrf_token', box.dataset.csrf);
          fd.set('lat', pos.coords.latitude); fd.set('lng', pos.coords.longitude); fd.set('accuracy', Math.round(pos.coords.accuracy || 0));
          try {
            var r = await fetch(box.dataset.ep, { method: 'POST', body: fd, credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-Token': box.dataset.csrf } });
            var j = await r.json().catch(function () { return { success: false, message: 'The server answered ' + r.status + '.' }; });
            setGeo(j.message || (j.success ? 'Done.' : 'Could not check in.'), j.success ? 'ok' : 'bad');
            if (j.success) {
              var t = function (s) { return s ? s.slice(11, 16) : '—'; };
              document.querySelector('[data-att-in]').textContent = t(j.first_in);
              document.querySelector('[data-att-out]').textContent = t(j.last_out);
              document.querySelector('[data-att-worked]').textContent = j.worked;
              var st = document.querySelector('[data-att-status]'); if (st) st.textContent = j.label;
              var inBtn = box.querySelector('[data-dir=in]'), outBtn = box.querySelector('[data-dir=out]');
              var nowIn = btn.dataset.dir === 'in';
              inBtn.hidden = nowIn; outBtn.hidden = !nowIn;
            }
          } catch (e) { setGeo('No connection. Try again.', 'bad'); }
          btn.disabled = false; btn.innerHTML = label;
        }, function (err) {
          setGeo(err.code === 1 ? 'Location access is blocked. Allow location for this site in your browser settings, then try again.' : 'Your location could not be found. Move near a window or outside and try again.', 'bad');
          btn.disabled = false; btn.innerHTML = label;
        }, { enableHighAccuracy: true, timeout: 20000, maximumAge: 0 });
      });
    });
  }

  /* board filter chips (Today) */
  var chips = document.querySelectorAll('[data-att-chip]');
  chips.forEach(function (c) {
    c.addEventListener('click', function () {
      chips.forEach(function (x) { x.classList.toggle('on', x === c); });
      var f = c.dataset.attChip, shown = 0;
      document.querySelectorAll('[data-att-tags]').forEach(function (p) {
        var ok = f === 'all' || (' ' + p.dataset.attTags + ' ').indexOf(' ' + f + ' ') > -1;
        p.hidden = !ok; if (ok) shown++;
      });
      var e = document.querySelector('[data-att-empty]'); if (e) e.hidden = shown > 0;
    });
  });

  /* select all in staff checklists */
  document.querySelectorAll('[data-att-checks]').forEach(function (form) {
    var all = form.querySelector('[data-att-all]');
    if (all) all.addEventListener('change', function () { form.querySelectorAll('input[name="users[]"]:not(:disabled)').forEach(function (i) { i.checked = all.checked; }); });
  });

  /* staff search (mapping) */
  var s = document.querySelector('[data-att-search]');
  if (s) s.addEventListener('input', function () {
    var q = s.value.trim().toLowerCase();
    document.querySelectorAll('[data-att-row]').forEach(function (r) { r.hidden = q && r.dataset.attRow.indexOf(q) < 0; });
  });

  /* Today refreshes itself every minute unless someone is typing */
  if (document.querySelector('[data-att-live]')) setInterval(function () {
    var a = document.activeElement;
    if (!document.hidden && !(a && /INPUT|SELECT|TEXTAREA/.test(a.tagName))) location.reload();
  }, 60000);
})();
