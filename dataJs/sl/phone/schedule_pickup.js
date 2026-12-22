/* Staff book a home pickup on a phone (views/sl/phone/SchedulePickup.staff.php). swiftlane.js sends the form (data-sl-form) to
   ajax/sl/pickup_ajax.php; this file adds the customer sheet, the addresses, the parcel cards, the summary and the messages at the fields. */
(function () {
  'use strict';
  var f = document.getElementById('r5-form'); if (!f) return;
  var SL = window.SL || {}, $ = function (id) { return document.getElementById(id); };
  var cust = $('r5-cust'), addr = $('r5-addr'), phone = $('r5-phone'), date = $('r5-date'), box = $('r5-list'), tpl = $('r5-tpl'), who = f.querySelector('.r2-who');
  var URL_ = f.getAttribute('action'), booked = false;
  function rows() { return Array.prototype.slice.call(box.querySelectorAll('[data-r5-p]')); }
  function fld(r, k) { return r.querySelector('[data-k="' + k + '"]'); }
  function day(d) { return d.toLocaleDateString(undefined, { weekday: 'short', day: 'numeric', month: 'short' }); }

  /* ---- messages at the fields ---- */
  function clear(el) {
    if (!el) return; el.classList.remove('is-invalid'); el.removeAttribute('aria-invalid'); el.removeAttribute('aria-describedby');
    var w = el.closest('.sl-field'); if (w) w.querySelectorAll('.sl-err').forEach(function (x) { x.remove(); });
  }
  function fail(el, text) {
    clear(el); el.classList.add('is-invalid'); if (/^(INPUT|SELECT|TEXTAREA)$/.test(el.tagName)) el.setAttribute('aria-invalid', 'true');
    var s = document.createElement('span'); s.className = 'sl-err'; s.id = 'r5-e' + f.querySelectorAll('.sl-err').length; s.textContent = text;
    el.closest('.sl-field').appendChild(s); el.setAttribute('aria-describedby', s.id);
  }
  function goFirst() {
    var x = f.querySelector('.is-invalid'); if (!x) return;
    var t = x.matches('input,select,textarea,button') ? x : x.querySelector('button'); if (t) t.focus({ preventScroll: true });
    x.closest('.sl-field').scrollIntoView({ block: 'center' });
  }
  f.addEventListener('input', function (e) { if (e.target.classList.contains('is-invalid')) clear(e.target); });
  f.addEventListener('change', function (e) { if (e.target.name === 'window') clear($('r5-wins')); if (e.target.classList.contains('is-invalid')) clear(e.target); });

  /* ---- parcels and summary: same packages value as the web form ---- */
  function sync() {
    var all = rows(), out = [], n = 0;
    all.forEach(function (r, i) {
      r.querySelector('[data-r5-n]').textContent = 'Parcel ' + (i + 1);
      var x = r.querySelector('[data-r5-rm]'); x.hidden = all.length === 1; x.setAttribute('aria-label', 'Remove parcel ' + (i + 1));
      var t = fld(r, 'description').value; if (!t.trim()) return;
      var q = +fld(r, 'qty').value || 1; n += q;
      out.push({ description: t, qty: q, weight: +fld(r, 'weight').value || 0, length: 0, width: 0, height: 0, declared_value: 0, fixed_value: 0 });
    });
    $('r5-pk').value = JSON.stringify(out);
    var d = date.value ? new Date(date.value + 'T12:00:00') : null, ok = d && !isNaN(d), weekly = $('r5-rep').value === 'weekly', ds = $('r5-dates');
    $('r5-count').textContent = n ? n + (n === 1 ? ' piece' : ' pieces') : 'No parcels yet';
    $('r5-sum').textContent = (ok ? day(d) + ' · ' : '') + $('r5-win').value + (weekly ? ' · ×4' : '');
    ds.hidden = !(weekly && ok && date.value >= date.min);
    if (!ds.hidden) { var l = []; for (var i = 0; i < 4; i++) { var y = new Date(d); y.setDate(y.getDate() + 7 * i); l.push(day(y)); } ds.textContent = 'Books ' + l.join('; ') + '.'; }
    /* a long address is cut in the closed list: show all of it underneath */
    var o1 = addr.options[addr.selectedIndex], full = $('r5-full'), room = (addr.clientWidth - 50) / (parseFloat(getComputedStyle(addr).fontSize) * 0.55);
    full.hidden = !(o1 && o1.value && o1.textContent.length > room); full.textContent = full.hidden ? '' : o1.textContent;
    var b = ['agency', 'origin_off', 'order_payment_method'].map(function (k) { var s = f.elements[k], o = s && s.options[s.selectedIndex]; return o ? o.textContent.trim() : ''; }).filter(Boolean);
    if (b.length) f.querySelector('[data-r5-book]').textContent = b.join(' · ');
  }
  function add() { box.appendChild(tpl.content.cloneNode(true)); sync(); return box.lastElementChild; }
  $('r5-add').addEventListener('click', function () { fld(add(), 'description').focus(); });
  box.addEventListener('click', function (e) {
    var b = e.target.closest('[data-r5-rm]'), all = rows(); if (!b || all.length < 2) return;
    var r = b.closest('[data-r5-p]'), i = all.indexOf(r); r.remove(); sync(); fld(rows()[Math.max(0, i - 1)], 'description').focus();
  });
  f.addEventListener('input', sync); f.addEventListener('change', sync);
  add();

  /* ---- customer: the list of this screen first, the server's search for anyone who is not in it ---- */
  var q = document.querySelector('[data-r2-q]'), found = document.querySelector('[data-r2-found]'), wait, turn = 0;
  var people = Array.prototype.slice.call(cust.options, 1).map(function (o) { return { id: o.value, name: o.textContent, locker: o.getAttribute('data-locker') || '', phone: o.getAttribute('data-phone') || '' }; });
  function plain(s) { return String(s).toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, ''); }
  function say(t) { var p = document.createElement('p'); p.className = 'mx-note r2-pad'; p.textContent = t; found.replaceChildren(p); }
  function draw(l, from) {
    if (!from) found.replaceChildren();
    l.slice(from, from + 25).forEach(function (c) {
      var b = document.createElement('button'), s = document.createElement('span'), n = document.createElement('b'), m = document.createElement('small');
      b.type = 'button'; b.className = 'mx-row'; b.setAttribute('data-sheet-close', ''); s.className = 'mx-rm'; n.textContent = c.name; m.textContent = [c.locker, c.phone].filter(Boolean).join(' · ');
      s.append(n); if (m.textContent) s.append(m); b.append(s);
      if (String(c.id) === cust.value) { b.setAttribute('aria-current', 'true'); b.insertAdjacentHTML('beforeend', '<i class="ic ic-sm i-check r5-on" aria-hidden="true"></i>'); }
      b.addEventListener('click', function () { choose(c); }); found.append(b);
    });
    if (l.length > from + 25) {
      var w = document.createElement('div'), more = document.createElement('button'); w.className = 'v2-shb'; more.type = 'button'; more.className = 'mx-btn sec'; more.textContent = 'Show more (' + (l.length - from - 25) + ' left)';
      more.addEventListener('click', function () { var at = found.querySelectorAll('.mx-row').length; w.remove(); draw(l, from + 25); var x = found.querySelectorAll('.mx-row')[at]; if (x) x.focus(); }); w.append(more); found.append(w);
    }
  }
  function search() {
    clearTimeout(wait); var my = ++turn, t = plain(q.value.trim()), num = t.replace(/\D/g, '').replace(/^0+/, '');
    if (!t) { if (people.length) draw(people, 0); else say('No customers in your list yet. Type to search, or add a new customer.'); return; }
    var hit = people.filter(function (c) { return plain(c.name + ' ' + c.locker).indexOf(t) >= 0 || (num.length > 3 && !/[a-z]/.test(t) && c.phone.replace(/\D/g, '').indexOf(num) >= 0); });
    if (hit.length) draw(hit, 0);
    if (hit.length && f.getAttribute('data-all') === '1') return;
    if (t.length < 2) { if (!hit.length) say('Type at least two letters.'); return; }
    if (!hit.length) say('Searching…');
    wait = setTimeout(function () {
      SL.get('ajax/select2_sender.php', { q: q.value.trim() }).then(function (j) {
        if (my !== turn) return; if (!Array.isArray(j)) throw 0;
        var seen = {}; hit.forEach(function (c) { seen[c.id] = 1; });
        var l = hit.concat(j.filter(function (c) { return !seen[c.id]; }).map(function (c) { return { id: String(c.id), name: c.name || c.text, locker: c.locker || '', phone: c.phone || '' }; }));
        if (l.length) draw(l, 0); else say('No customer matches. Check the spelling, or add a new customer.');
      }).catch(function () { if (my === turn && !hit.length) say('Could not search. Check the connection and type again.'); });
    }, 250);
  }
  q.addEventListener('input', search);
  document.addEventListener('v2:open', function (e) { if (e.target.id === 'sheet-r2-who') { q.value = ''; search(); } });
  function choose(c) {
    if (!Array.prototype.some.call(cust.options, function (o) { return o.value === String(c.id); })) { var o = new Option(c.name, c.id); o.setAttribute('data-phone', c.phone); o.setAttribute('data-locker', c.locker); cust.add(o); }
    if (cust.value === String(c.id)) return;
    cust.value = String(c.id); picked(true); cust.dispatchEvent(new Event('change', { bubbles: true }));
  }
  function picked(fillPhone) {
    var o = cust.options[cust.selectedIndex]; if (!o || !o.value) return;
    var k = o.getAttribute('data-locker'); f.querySelector('[data-r2-name]').textContent = o.textContent + (k ? ' · ' + k : '');
    clear(who); if (fillPhone) phone.value = o.getAttribute('data-phone') || '';
    var a = $('r5-aedit'); if (a) a.href = 'customers_edit.php?user=' + encodeURIComponent(o.value);
    addresses();
  }

  /* ---- the customer's addresses ---- */
  var ask = 0;
  function note(t, edit) { $('r5-noaddr').hidden = !t; f.querySelector('[data-r5-atext]').textContent = t; var a = $('r5-aedit'); if (a) a.hidden = !edit; }
  function addresses() {
    var my = ++ask, id = cust.value; if (!id) return; clear(addr); note(''); addr.replaceChildren(new Option('Loading…', '')); sync();
    SL.get(URL_, { op: 'addresses', id: id }).then(function (j) {
      if (my !== ask) return; if (!j || !j.success) throw new Error((j && j.message) || '');
      var l = j.addresses || []; addr.replaceChildren();
      l.forEach(function (a) { addr.add(new Option(a.label || 'Address ' + a.id, a.id)); });
      if (!l.length) { addr.add(new Option('No address on file', '')); note('This customer has no address yet, so a pickup cannot be booked.', true); } sync();
    }).catch(function (e) { if (my !== ask) return; addr.replaceChildren(new Option('Not loaded', '')); note((e && e.message && !/fetch|JSON|network/i.test(e.message) ? e.message : 'The addresses could not be loaded') + '.', false); });
  }
  $('r5-again').addEventListener('click', function () { addresses(); addr.focus({ preventScroll: true }); });
  /* back from the customer's page, where an address may have been added */
  document.addEventListener('visibilitychange', function () { if (!document.hidden && cust.value && !$('r5-noaddr').hidden) addresses(); });

  /* ---- sending ---- */
  f.addEventListener('formdata', function (e) { Array.from(e.formData.keys()).forEach(function (k) { if (k.indexOf('r5_') === 0) e.formData.delete(k); }); });
  f.addEventListener('submit', function (e) {
    if (booked) { e.preventDefault(); e.stopImmediatePropagation(); return; } /* the list is opening: a second tap must not book again */
    if (f.getAttribute('aria-busy') === 'true') return;
    sync(); f.querySelectorAll('.is-invalid').forEach(clear);
    var all = rows(), bad = false;
    all.forEach(function (r) {
      var t = fld(r, 'description'), n = fld(r, 'qty'), w = fld(r, 'weight');
      if (!t.value.trim() && all.length > 1) { fail(t, 'Say what it is, or remove this parcel'); bad = true; }
      if (n.validity.badInput || !/^[1-9]\d*$/.test(n.value)) { fail(n, 'A whole number, 1 or more'); bad = true; }
      if (w.validity.badInput || +w.value < 0) { fail(w, '0 or more'); bad = true; }
    });
    if (bad) { e.preventDefault(); e.stopImmediatePropagation(); goFirst(); SL.toast('Check the parcels', true); }
  }, true);
  f.addEventListener('sl:done', function (e) {
    var j = e.detail || {}, er = j.errors;
    if (j.success === true) { booked = true; if (f.getAttribute('data-after')) j.redirect = f.getAttribute('data-after'); return; }
    if (!er || typeof er !== 'object') return;
    /* swiftlane.js writes next to the hidden fields: put each message at the control the person can see */
    f.querySelectorAll('.sl-err').forEach(function (x) { x.remove(); }); f.querySelectorAll('.is-invalid').forEach(clear);
    var at = { sender_id: who, sender_address_id: addr, order_date: date, window: $('r5-wins'), packages: fld(rows()[0], 'description') };
    Object.keys(er).forEach(function (k) { if (k === 'sender_address_id' && er.sender_id) return; if (at[k]) fail(at[k], er[k]); });
    goFirst();
  });
  addEventListener('pageshow', function (e) { if (e.persisted) booked = false; if (cust.value) picked(false); sync(); });

  /* discard.js: start from the form as this file filled it */
  var first = function () { ['pointerdown', 'keydown'].forEach(function (n) { f.removeEventListener(n, first, true); }); f.dispatchEvent(new CustomEvent('sl:done', { detail: { status: 'success' } })); };
  ['pointerdown', 'keydown'].forEach(function (n) { f.addEventListener(n, first, true); });
})();
