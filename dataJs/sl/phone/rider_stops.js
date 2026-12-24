/* Rider stop screens (views/sl/phone/Rider{Hold,Issue,Return,Sync,Collect,Privacy,Proof}.php). Nothing is queued on the
   phone: every action asks the server and says so only after the answer. */
(function () {
  'use strict';
  var SL = window.SL; if (!SL) return;

  /* ---- "Check again": reload only when the server answers ---- */
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-rk-again]'); if (!b || b.disabled) return;
    var t = b.querySelector('span'), was = t.textContent;
    b.disabled = true; b.setAttribute('aria-busy', 'true'); t.textContent = b.getAttribute('data-rk-again');
    fetch(location.href, { cache: 'no-store', credentials: 'same-origin' }).then(function (r) { if (!r.ok) throw new Error(); location.reload(); })
      .catch(function () { b.disabled = false; b.removeAttribute('aria-busy'); t.textContent = was; SL.toast('No answer from the server. Check your connection.', true); });
  });
  var netBan = document.querySelector('[data-rk-net]');
  if (netBan) {
    var said = netBan.querySelector('span').textContent, cls = netBan.className;
    var net = function () { netBan.className = navigator.onLine ? cls : 'mx-ban bad'; netBan.querySelector('span').textContent = navigator.onLine ? said : 'No connection. This list is from the last check; nothing can be sent now.'; };
    addEventListener('online', net); addEventListener('offline', net); net();
  }

  /* ---- stop problem: the choices become the note of the failed attempt ---- */
  document.querySelectorAll('form[data-rk-issue]').forEach(function (f) {
    f.addEventListener('submit', function () {
      var why = f.querySelector('[data-rk-why]'), more = f.querySelector('[data-rk-more]'), bits = [];
      if (why) bits.push(why.value);
      if (more && more.value.trim()) bits.push(more.value.trim().replace(/\s+/g, ' '));
      f.elements.note.value = f.getAttribute('data-rk-kind') + (bits.length ? ': ' + bits.join('. ') : '');
    });
    f.addEventListener('sl:done', function (e) {
      var j = e.detail || {}; if (j.success !== true) return;
      var to = f.getAttribute('data-rk-next'), id = f.getAttribute('data-rk-sync');
      j.redirect = to; // the shared form code follows this one, after the message below has left
      if (id) SL.post('ajax/sl/rider_route_ajax.php', { op: 'sync', request_id: id }).catch(function () {}); // planned route, as on the delivery screen
    });
  });

  /* ---- collect at the hub ---- */
  var box = document.querySelector('[data-rk-collect]');
  if (box) {
    var take = box.querySelector('[data-rk-take]'), err = box.querySelector('[data-rk-err]');
    var full = function () { return Array.prototype.filter.call(box.querySelectorAll('[data-rk-job]'), function (j) { return !+j.dataset.held && !j.dataset.taken && !j.querySelector('[data-rk-tick][aria-pressed="false"]'); }); };
    var count = function () {
      box.querySelector('[data-rk-n]').textContent = box.querySelectorAll('[data-rk-tick][aria-pressed="true"]').length;
      var jobs = full(), n = 0; jobs.forEach(function (j) { n += j.querySelectorAll('[data-rk-tick]').length; });
      take.disabled = !n;
      take.textContent = n ? 'I have ' + (n === 1 ? 'this parcel' : 'these ' + n + ' parcels') : 'Tick your parcels';
    };
    box.addEventListener('click', function (e) {
      var b = e.target.closest('[data-rk-tick]'); if (!b || b.disabled) return;
      var on = b.getAttribute('aria-pressed') !== 'true';
      b.disabled = true;
      SL.post('ajax/sl/rider_ops_ajax.php', on ? { op: 'scan', code: b.dataset.trk } : { op: 'unscan', parcel: b.dataset.rkTick }).then(function (j) {
        if (!j.success) { SL.toast(j.message || 'Not saved', true); return; }
        b.setAttribute('aria-pressed', String(on)); b.querySelector('.dp-cb').classList.toggle('on', on);
        var p = b.closest('.mx-row').querySelector('[data-rk-pill]'); p.className = 'sl-pill ' + (on ? 'delivered' : 'plain'); p.textContent = on ? 'Ticked' : 'To check';
        count();
      }).catch(function (x) { SL.toast(x.message || SL.netError, true); }).finally(function () { b.disabled = false; });
    });
    take.addEventListener('click', function () {
      var jobs = full(); if (!jobs.length) return;
      SL.ask('Take ' + jobs.length + ' job' + (jobs.length > 1 ? 's' : '') + ' and start delivering? The customers see that the parcels are on the way.', 'Take ' + jobs.length + ' job' + (jobs.length > 1 ? 's' : ''), null, true).then(function (yes) { if (!yes) return;
        take.disabled = true; take.textContent = 'Recording…'; err.hidden = true;
        var bad = [], ok = 0;
        jobs.reduce(function (p, j) {
          return p.then(function () {
            var door = j.dataset.src === 'request';
            return SL.post(door ? 'ajax/sl/delivery_ajax.php' : 'ajax/sl/rider_ajax.php', { op: door ? 'start' : 'onroute', id: j.dataset.id }).then(function (r) { if (r.success) { ok++; j.dataset.taken = '1'; } else bad.push(j.dataset.name + ': ' + (r.message || 'not started')); }, function (x) { bad.push(j.dataset.name + ': ' + (x.message || 'no answer from the server')); });
          });
        }, Promise.resolve()).then(function () {
          if (ok) SL.toast(ok + ' job' + (ok > 1 ? 's' : '') + ' started');
          if (!bad.length) { location.href = 'rider_route.php'; return; }
          err.querySelector('span').textContent = bad.join(' · '); err.hidden = false; count();
          if (ok) take.textContent = 'Try the rest again';
        });
      });
    });
    count();
  }

  /* ---- location sharing ---- */
  var perm = document.querySelector('[data-rk-perm]');
  if (perm) {
    if (!('geolocation' in navigator)) perm.textContent = 'This browser has no location';
    else if (navigator.permissions && navigator.permissions.query) navigator.permissions.query({ name: 'geolocation' }).then(function (p) {
      var say = function () { perm.textContent = { granted: 'Allowed', denied: 'Blocked', prompt: 'Asks each time' }[p.state] || 'Set in your phone'; };
      say(); p.onchange = say;
    }).catch(function () {});
  }
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-rk-stop]'); if (!b || b.disabled) return;
    b.disabled = true;
    SL.post('ajax/sl/rider_position.php', { op: 'stop', id: b.getAttribute('data-rk-stop') }).then(function (j) { if (!j.ok) throw new Error(j.message || 'Not stopped. Try again.'); SL.toast('Sharing stopped'); setTimeout(function () { location.reload(); }, 400); })
      .catch(function (x) { b.disabled = false; SL.toast(x.message || SL.netError, true); });
  });
})();
