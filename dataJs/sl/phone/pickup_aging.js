/* Pickup ageing on a phone (views/sl/phone/PickupAging.php): filter by waiting time and text, 25 rows at a time, one
   sheet with what can be done for a parcel. */
(function () {
  'use strict';
  var SL = window.SL, list = document.getElementById('pa-list'); if (!SL || !list) return;
  var $ = function (id) { return document.getElementById(id); }, rows = Array.prototype.slice.call(list.children), q = $('pa-q'), more = $('pa-more'), band = '', show = 25, cur = null;
  function draw() {
    var t = q.value.trim().toLowerCase(), n = 0;
    rows.forEach(function (r) { var y = (!band || r.getAttribute('data-pa') === band) && (!t || r.textContent.toLowerCase().indexOf(t) >= 0); if (y) n++; r.hidden = !y || n > show; });
    list.hidden = !n; $('pa-none').hidden = n > 0; more.hidden = n <= show;
    $('pa-t').textContent = { u3: 'Under 3 days', m14: '3 to 14 days', o14: 'Over 14 days' }[band] || 'Waiting parcels';
  }
  q.addEventListener('input', function () { show = 25; draw(); });
  more.addEventListener('click', function () { show += 25; draw(); });
  document.querySelectorAll('[data-pa-band]').forEach(function (b, i, all) {
    b.addEventListener('click', function () { band = band === b.getAttribute('data-pa-band') ? '' : b.getAttribute('data-pa-band'); show = 25; all.forEach(function (x) { var on = x.getAttribute('data-pa-band') === band; x.classList.toggle('on', on); x.setAttribute('aria-pressed', String(on)); }); draw(); });
  });
  list.addEventListener('click', function (e) {
    var r = e.target.closest('[data-pa]'); if (!r) return; cur = r;
    var g = function (k) { return r.getAttribute('data-' + k) || ''; }, s = $('sheet-parcel'), kv = $('pa-kv'), h = s.querySelector('[data-pa-hand]');
    s.querySelector('.v2-shh b').textContent = g('trk'); s.setAttribute('aria-label', g('trk'));
    kv.textContent = '';
    [['Customer', g('cust')], ['Status', g('st')], ['Ready since', g('ready')], ['Bay', g('bay') === '—' ? 'None' : g('bay')], ['Pickup code', g('code')]].forEach(function (x) { if (!x[1]) return; var d = document.createElement('div'), a = document.createElement('span'), b = document.createElement('b'); a.textContent = x[0]; b.textContent = x[1]; d.appendChild(a); d.appendChild(b); kv.appendChild(d); });
    if (h) h.href = 'pickup_client.php?customer=' + g('s');
    s.querySelector('[data-pa-open]').href = g('href');
    SL.sheet('parcel', r);
  });
  var send = document.querySelector('[data-pa-send]');
  if (send) send.addEventListener('click', function () {
    if (send.disabled || !cur) return; var r = cur; send.disabled = true;
    SL.post('ajax/sl/warehouse_ajax.php', { op: 'code_send', module: r.getAttribute('data-m'), ids: r.getAttribute('data-id'), context: 'pickup_aging' }).then(function (j) {
      SL.toast(j.message || (j.success ? 'Code queued' : 'Not sent'), !j.success);
      if (j.success) { r.setAttribute('data-code', 'Sent just now'); r.querySelector('.mx-rm small:last-child').textContent = 'Sent just now'; SL.sheetClose(); }
    }).catch(function (e) { SL.toast(e && e.message || 'No connection. The code was not sent.', true); }).finally(function () { send.disabled = false; });
  });
  draw();
})();
