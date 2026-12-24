/* Hand out on a phone (views/sl/phone/HandOut.php). Reads ajax/sl/handout_ajax.php (search, package); writes
   ajax/sl/warehouse_ajax.php (verify_customer, send_customer, skip_customer, handover) with the web page's fields. */
(function () {
  'use strict';
  var SL = window.SL, API = 'ajax/sl/handout_ajax.php', WH = 'ajax/sl/warehouse_ajax.php', $ = function (id) { return document.getElementById(id); };
  if (!SL) return;
  var esc = function (s) { var d = document.createElement('div'); d.textContent = s == null ? '' : String(s); return d.innerHTML.replace(/"/g, '&quot;'); };
  var buzz = function (ok) { if (navigator.vibrate) try { navigator.vibrate(ok ? 50 : [60, 60, 120]); } catch (e) {} };
  var offline = 'No connection. Nothing was saved: try again.';

  /* a camera button shows the viewfinder and starts it; without a camera reader the number is typed */
  function camera(btn, box, input) {
    if (!btn || !box) return;
    btn.addEventListener('click', function () {
      if (!('BarcodeDetector' in window) || !navigator.mediaDevices) { SL.toast('This browser cannot read labels. Type the number or use a hand scanner.'); input.focus(); return; }
      box.hidden = !box.hidden; btn.setAttribute('aria-pressed', String(!box.hidden));
      box.querySelector('.mx-vf').click();
    });
  }

  /* ---- who is collecting ---- */
  var find = $('ho-find');
  if (find) {
    var q = $('ho-q'), list = $('ho-list'), none = $('ho-none'), more = $('ho-more'), hint = $('ho-hint'), timer = 0, seq = 0;
    camera($('ho-scanb'), $('ho-scanw'), q);
    var search = function (go) {
      var my = ++seq, v = q.value.trim();
      hint.hidden = true;
      return SL.get(API, { op: 'search', q: v }).then(function (j) {
        if (my !== seq) return;
        if (!j.success) { SL.toast(j.message || 'Could not search', true); return; }
        if (go && v && j.open) { location.href = 'pickup_client.php?customer=' + j.open; return; }
        list.innerHTML = (j.rows || []).map(function (r) {
          return '<a class="mx-row" href="pickup_client.php?customer=' + (+r.id) + '"><span class="mx-ava">' + esc(r.ini) + '</span><span class="mx-rm"><b>' + esc(r.name) + '</b><small>' + (r.lock ? esc(r.lock) + ' · ' : '') + (r.hit ? esc(r.hit) : 'ready ' + esc(r.wait)) + '</small></span><span class="mx-rr"><span class="sl-pill delivered">' + esc(r.nL) + '</span></span></a>';
        }).join('');
        list.hidden = !j.rows.length; none.hidden = !!j.rows.length;
        $('ho-lt').textContent = v ? 'Matches' : 'Ready to collect';
        $('ho-n').textContent = v ? j.total + (j.total === 1 ? ' customer' : ' customers') : 'Longest wait first';
        if (!j.rows.length) {
          none.querySelector('h2').textContent = v ? 'No match' : 'Nobody is waiting';
          none.querySelector('p').textContent = v ? 'No customer with a ready parcel matches “' + v + '”. Try a locker, phone or tracking number.' : 'Customers show here as soon as a parcel is ready for pickup.';
          if (/^\d{6}$/.test(v)) { hint.hidden = false; hint.querySelector('span').textContent = 'That looks like a pickup code. Find the customer first, then type the code on their page.'; }
          if (go) buzz(false);
        }
        more.hidden = j.total <= j.rows.length; more.textContent = 'Showing ' + j.rows.length + ' of ' + j.total + '. Search to find the others.';
        try { var u = new URL(location.href); if (v) u.searchParams.set('q', v); else u.searchParams.delete('q'); u.searchParams.delete('tracking'); u.searchParams.delete('customer'); history.replaceState(history.state, '', u); } catch (e) {}
      }).catch(function (err) { if (my === seq) SL.toast((err && err.message) || SL.netError, true); });
    };
    q.addEventListener('input', function () { clearTimeout(timer); timer = setTimeout(function () { search(false); }, 220); });
    q.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); clearTimeout(timer); search(true); } });
    $('ho-sf').addEventListener('submit', function (e) { e.preventDefault(); clearTimeout(timer); search(true); });
    return;
  }

  /* ---- one customer ---- */
  var flow = $('ho-flow'); if (!flow) return;
  var cust = flow.getAttribute('data-customer'), many = flow.getAttribute('data-many') === '1', open = false, busy = false, sending = false;
  var digits = Array.prototype.slice.call(flow.querySelectorAll('.ho-digit')), bad = $('ho-bad'), go = $('ho-go'), all = $('ho-all'), scan = $('ho-scan-in'), scanbad = $('ho-scanbad');
  var rows = Array.prototype.slice.call(flow.querySelectorAll('[data-item]')), needs = Array.prototype.slice.call(flow.querySelectorAll('.ho-need')), steps = flow.querySelectorAll('.v2-stp span');
  var box = function (r) { return r.querySelector('.r1-ck'); }, free = function () { return rows.filter(function (r) { return !box(r).disabled; }); }, picked = function () { return rows.filter(function (r) { return box(r).checked; }); };
  function code() { return digits.map(function (i) { return i.value; }).join(''); }
  function say(el, t) { if (!el) return; el.hidden = !t; el.querySelector('span').textContent = t || ''; }

  /* what is still missing, and where it is on the screen */
  function missing() {
    var n = picked().length;
    if (!open) return ['the pickup code', digits[0] || $('ho-codebox')];
    if (!free().length) return ['no parcel can go yet', $('ho-items')];
    if (!n) return ['tick the parcels', $('ho-items')];
    if (!many && n > 1) return ['one parcel at a time', $('ho-items')];
    for (var i = 0; i < needs.length; i++) if (!needs[i].checked) return [needs[i].getAttribute('data-next'), needs[i]];
    return null;
  }
  function draw() {
    var n = picked().length, m = missing(), at = open ? 1 : 0;
    if (open && n && m && needs.indexOf(m[1]) >= 0) at = 2;
    if (open && !m) at = 3;
    steps.forEach(function (s, i) { s.className = i < at ? 'd' : (i === at ? 'n' : ''); if (i === at) s.setAttribute('aria-current', 'step'); else s.removeAttribute('aria-current'); });
    rows.forEach(function (r) { r.classList.toggle('on', box(r).checked); });
    if (all) { all.hidden = !open || free().length < 2 || !many; all.textContent = n && n === free().length ? 'Untick all' : 'Tick all'; }
    if (!go) return;
    if (!sending) go.textContent = n ? 'Hand over ' + n + (n === 1 ? ' parcel' : ' parcels') : 'Hand over';
    $('ho-count').textContent = n + ' of ' + rows.length;
    $('ho-next').textContent = m ? 'Next: ' + m[0] : (n < rows.length ? (rows.length - n) + (rows.length - n === 1 ? ' stays here' : ' stay here') : 'Everything goes');
    go.setAttribute('aria-disabled', String(!!m)); go.classList.toggle('r1-off', !!m);
  }
  function unlock(list, note) {
    open = true;
    rows.forEach(function (r) { box(r).disabled = r.getAttribute('data-cleared') === '0' || list.indexOf(r.getAttribute('data-item')) < 0; });
    $('ho-codebox').hidden = true; $('ho-okb').hidden = false; $('ho-okb').querySelector('span').textContent = note;
    var f = free(); if (f.length === 1) box(f[0]).checked = true;
    draw();
  }

  /* pickup code */
  function verify() {
    if (busy) return; busy = true; say(bad, '');
    digits.forEach(function (i) { i.disabled = true; });
    SL.post(WH, { op: 'verify_customer', customer: cust, code: code() }).then(function (j) {
      buzz(j.success);
      if (j.success) { unlock(j.verified || [], 'Code checked. Give each parcel across and tick it.'); if (document.activeElement) document.activeElement.blur(); $('ho-okb').scrollIntoView({ block: 'nearest' }); }
      else { say(bad, j.message || 'Wrong code'); digits.forEach(function (i) { i.value = ''; }); }
    }).catch(function (e) { say(bad, /session/i.test(e && e.message || '') ? e.message : 'No connection. Type the code again.'); digits.forEach(function (i) { i.value = ''; }); })
      .finally(function () { busy = false; digits.forEach(function (i) { i.disabled = false; }); if (!open && digits[0]) digits[0].focus(); });
  }
  function fill(t, from) { t.split('').forEach(function (c, k) { if (digits[from + k]) digits[from + k].value = c; }); var n = digits[Math.min(5, from + t.length)]; if (n) n.focus(); if (code().length === 6) verify(); }
  digits.forEach(function (d, i) {
    d.addEventListener('input', function () { var v = d.value.replace(/\D/g, ''); d.value = ''; if (v) fill(v.slice(0, 6 - i), i); });
    d.addEventListener('keydown', function (e) { if (e.key === 'Backspace' && !d.value && i) { digits[i - 1].value = ''; digits[i - 1].focus(); e.preventDefault(); } });
    d.addEventListener('focus', function () { d.select(); });
    d.addEventListener('paste', function (e) { var t = (e.clipboardData.getData('text') || '').replace(/\D/g, '').slice(0, 6); if (!t) return; e.preventDefault(); fill(t, 0); });
  });
  var send = $('ho-send');
  if (send) send.addEventListener('click', function () {
    if (send.disabled) return; send.disabled = true; send.classList.add('loading');
    SL.post(WH, { op: 'send_customer', customer: cust }).then(function (j) {
      SL.toast(j.message || (j.success ? 'Code queued' : 'Not sent'), !j.success);
      if (j.success) { $('ho-sent').textContent = 'A code is on its way. Ask the customer to read it out.'; send.querySelector('span').textContent = 'Send again'; }
    }).catch(function (e) { SL.toast(e && e.message || offline, true); }).finally(function () { send.classList.remove('loading'); setTimeout(function () { send.disabled = false; }, 3000); });
  });
  var sf = $('ho-skipf');
  if (sf) {
    sf.addEventListener('click', function (e) { var b = e.target.closest('[data-ho-why]'); if (!b) return; sf.querySelectorAll('[data-ho-why]').forEach(function (x) { x.classList.toggle('on', x === b); x.setAttribute('aria-pressed', String(x === b)); }); sf.elements.reason.value = b.textContent; });
    sf.addEventListener('submit', function (e) {
      e.preventDefault(); var b = sf.querySelector('[type=submit]'), why = sf.elements.reason.value.trim(); if (b.disabled) return;
      if (why.length < 4) { SL.toast('Say why the code is skipped', true); sf.elements.reason.focus(); return; }
      b.disabled = true;
      SL.post(WH, { op: 'skip_customer', customer: cust, reason: why }).then(function (j) {
        SL.toast(j.message || (j.success ? 'Code skipped' : 'Not skipped'), !j.success);
        if (j.success) { SL.sheetClose(); unlock(j.verified || [], 'Code skipped: ' + why + '. Give each parcel across and tick it.'); }
      }).catch(function (x) { SL.toast(x && x.message || offline, true); }).finally(function () { b.disabled = false; });
    });
  }

  /* parcels: tick, tick all, scan */
  flow.addEventListener('change', function (e) { if (e.target.matches('.r1-ck,.ho-need')) draw(); });
  $('ho-items').addEventListener('click', function (e) {
    var r = e.target.closest('[data-item]'); if (!r || e.target.closest('[data-ho-info]') || !box(r).disabled) return;
    SL.toast(!open ? 'Check the pickup code first' : (r.getAttribute('data-cleared') === '0' ? 'Accounts must clear this parcel first' : 'The code does not cover this parcel. Send a new code.'), true);
  });
  if (all) all.addEventListener('click', function () { var f = free(), on = picked().length !== f.length; f.forEach(function (r) { box(r).checked = on; }); draw(); });
  camera($('ho-cam'), $('ho-camw'), scan);
  scan.addEventListener('keydown', function (e) {
    if (e.key !== 'Enter') return; e.preventDefault();
    var v = scan.value.trim(), u = v.toUpperCase(); if (!v) return; scan.value = '';
    var r = rows.filter(function (x) { return (x.getAttribute('data-trk') || '').toUpperCase() === u || (x.getAttribute('data-post') || '').toUpperCase() === u; })[0];
    say(scanbad, '');
    if (!r) { say(scanbad, v + ' is not one of this customer’s ready parcels. Do not hand it over.'); buzz(false); return; }
    if (box(r).disabled) { say(scanbad, !open ? 'Check the pickup code first, then scan ' + v + ' again.' : v + ' cannot go yet.'); buzz(false); return; }
    box(r).checked = true; buzz(true); draw(); r.classList.remove('r1-hit'); void r.offsetWidth; r.classList.add('r1-hit'); r.scrollIntoView({ block: 'nearest' }); SL.toast(r.getAttribute('data-trk') + ' ticked');
  });

  /* what is inside one parcel */
  flow.addEventListener('click', function (e) {
    var b = e.target.closest('[data-ho-info]'); if (!b) return;
    var r = b.closest('[data-item]'), id = r.getAttribute('data-item').split(':'), out = $('ho-pk'), sheet = $('sheet-parcel');
    sheet.querySelector('.v2-shh b').textContent = r.getAttribute('data-trk'); sheet.setAttribute('aria-label', r.getAttribute('data-trk'));
    out.innerHTML = '<p class="mx-note" role="status">Loading…</p>'; SL.sheet('parcel', b);
    SL.get(API, { op: 'package', module: id[0], id: id[1] }).then(function (j) {
      if (!j.success) { out.innerHTML = '<p class="mx-note">' + esc(j.message || 'Not found') + '</p>'; return; }
      var p = j.package, kv = [['Bay', p.bay], ['Weight', p.w], ['Pieces', p.pieces || '—'], ['Postal tracking', p.post || '—'], ['Bill', p.total + (p.paidAmt ? ' · paid ' + p.paidAmt : '')], ['Payment', p.payL], ['Status', p.st], ['Carrier tracking', p.post || '—'], ['Shop', p.shop || '—']];
      var h = '<section class="mx-card mx-kv">' + kv.filter(function (x) { return x[1] !== '—' && x[1] !== ''; }).map(function (x) { return '<div><span>' + x[0] + '</span><b>' + esc(x[1]) + '</b></div>'; }).join('') + '</section>';
      if (!p.cleared) h += '<div class="mx-ban bad"><i class="ic ic-sm i-lock" aria-hidden="true"></i><span>Not cleared by Accounts. It cannot be handed over yet.</span></div>';
      h += '<div class="mx-sec"><h2>Inside</h2></div>' + ((p.items || []).length ? '<section class="mx-card mx-kv">' + p.items.map(function (i) { return '<div><span>' + (+i.q) + ' × ' + esc(i.d) + '</span><b>' + esc([i.w, i.v].filter(Boolean).join(' · ')) + '</b></div>'; }).join('') + '</section>' : '<p class="mx-note">No items recorded.</p>');
      if ((p.hist || []).length) h += '<div class="mx-sec"><h2>Latest events</h2></div><section class="mx-card mx-kv">' + p.hist.slice(0, 4).map(function (x) { return '<div><span>' + esc(x.t) + '</span><b>' + esc(x.d) + '</b></div>'; }).join('') + '</section>';
      h += '<div class="mx-btns">';
      if (!p.paid && out.getAttribute('data-pay')) h += '<a class="mx-btn" href="' + esc(out.getAttribute('data-pay')) + '?id_order=' + (+p.oid) + '&amp;type=' + (p.module === 'sea' ? 'package' : 'shipment') + '">Take the payment</a>';
      if (out.getAttribute('data-' + p.module) === '1') h += '<a class="mx-btn sec" href="' + esc(p.links.view) + '">Open the parcel</a>';
      h += '<a class="mx-btn sec" href="' + esc(p.links.receipt) + '" target="_blank" rel="noopener">Receipt</a></div>';
      out.innerHTML = h;
    }).catch(function () { out.innerHTML = '<p class="mx-note">No connection. Close this and try again.</p>'; });
  });

  /* hand over */
  if (go) go.addEventListener('click', function () {
    if (sending) return;
    var m = missing();
    if (m) { SL.toast('Next: ' + m[0], true); if (m[1]) { m[1].scrollIntoView({ block: 'center' }); if (m[1].focus) m[1].focus({ preventScroll: true }); } return; }
    var items = picked().map(function (r) { return r.getAttribute('data-item'); }), left = rows.length - items.length;
    sending = true; go.disabled = true; go.textContent = 'Saving…';
    SL.post(WH, { op: 'handover', items: items.join(','), handover_type: 'picked_up' }).then(function (j) {
      buzz(j.success);
      if (!j.success) { SL.toast(j.message || 'Not saved', true); return; }
      document.querySelectorAll('[data-ho-live]').forEach(function (x) { x.hidden = true; });
      var done = $('ho-done'), rest = $('ho-rest'); done.hidden = false;
      done.querySelector('h2').textContent = j.message; done.querySelector('p').textContent = (j.notice ? 'Written to the hand-out log. The message to the customer is queued.' : 'Written to the hand-out log.');
      if (left > 0) { rest.hidden = false; rest.textContent = left + (left === 1 ? ' parcel stays: open it' : ' parcels stay: open them'); }
      flow.scrollTop = 0; done.focus({ preventScroll: true });
    }).catch(function (e) { SL.toast(e && /session/i.test(e.message || '') ? e.message : 'No connection. Check the hand-out log before you try again.', true); })
      .finally(function () { sending = false; go.disabled = false; draw(); });
  });

  var v = []; try { v = JSON.parse(flow.getAttribute('data-verified') || '[]'); } catch (e) {}
  if (v.length) unlock(v, 'The code was checked a moment ago. Give each parcel across and tick it.'); else draw();
})();
