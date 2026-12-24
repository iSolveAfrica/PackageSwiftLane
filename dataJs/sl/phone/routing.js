/* Smart Routing on a phone or tablet (views/sl/phone/_sr.php): forms, creating and sharing out routes, the order of the
   stops, one stop with its proof, favourites and the search. Everything goes to ajax/sl/smart_routing_ajax.php. */
(function () {
  'use strict';
  var SL = window.SL; if (!SL || !SL.post) return;
  var URL_ = 'ajax/sl/smart_routing_ajax.php', cfg = {};
  var $ = function (s, r) { return (r || document).querySelector(s); }, $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
  function read() { try { cfg = JSON.parse($('[data-rt-json]').textContent) || {}; } catch (e) { cfg = cfg || {}; } }
  read();
  function wt(kg) { var u = cfg.unit || ['kg', 1]; return Math.round((+kg || 0) * u[1] * 10) / 10 + ' ' + u[0]; }
  function n(c, one, many) { return c + ' ' + (c === 1 ? one : many || one + 's'); }
  function el(tag, cls, text) { var e = document.createElement(tag); if (cls) e.className = cls; if (text !== undefined && text !== null) e.textContent = text; return e; }
  function ic(i) { var e = el('i', 'ic i-' + i); e.setAttribute('aria-hidden', 'true'); return e; }
  function post(op, data) { data = data || {}; data.op = op; return SL.post(cfg.ajax || URL_, data); }
  function say(j, bad) { SL.toast((j && j.message) || 'No connection', bad); }
  /* the page again: only what changed on a tablet, all of it on a phone */
  function again(url) {
    var u = url || location.href;
    if (SL.sheetClose) SL.sheetClose();
    if (url && !$('[data-tb-part=map]')) setTimeout(function () { location.href = url; }, 350); // a route opens on its own page: the riders' page has no map or stops to fill
    else if (SL.swap && $('[data-tb-part]')) setTimeout(function () { SL.swap(u, { stay: !url }); }, 80);
    else setTimeout(function () { if (url && url !== location.href) location.href = url; else location.reload(); }, 350);
  }

  /* ---- forms ---- */
  function clear(f) { $$('.rt-no2,[name=force]', f).forEach(function (x) { x.remove(); }); }
  function send(f) {
    if (f._busy) return; f._busy = true;
    var b = $('[type=submit]', f), d = new FormData(f); if (b) { b.disabled = true; b.setAttribute('aria-busy', 'true'); }
    if (f.hasAttribute('data-rt-vehicle')) d.append('docs', JSON.stringify($$('[data-rt-doc]', f).map(function (r) { return { name: $('[data-k=name]', r).value.trim(), expires: $('[data-k=expires]', r).value, file_id: +r.getAttribute('data-file') || 0 }; }).filter(function (x) { return x.name; })));
    SL.post(f.getAttribute('action'), d).then(function (j) {
      clear(f);
      if (j.success) {
        say(j);
        var id = +j.route_id || 0; again(id && (d.get('op') === 'create_route' || d.get('op') === 'change_rider') ? 'smart_routing.php?route=' + id + (cfg.date ? '&date=' + cfg.date : '') : '');
        return;
      }
      if (!j.blocked) return say(j, true);
      var box = el('div', 'rt-no2'); box.setAttribute('role', 'alert'); box.append(ic('alert'), el('span', '', j.message));
      if (j.can_force) { var a = el('button', 'rt-b', 'Do it anyway'); a.type = 'button'; a.addEventListener('click', function () { var x = el('input'); x.type = 'hidden'; x.name = 'force'; x.value = '1'; f.appendChild(x); f._busy = false; send(f); }); box.append(a); }
      if (f.hasAttribute('data-rt-one') && !f.closest('.v2-sheet')) return say(j, true);
      (b || f.lastElementChild).before(box); box.scrollIntoView({ block: 'nearest' });
    }).catch(function (e) { say(e, true); }).then(function () { f._busy = false; if (b) { b.disabled = false; b.removeAttribute('aria-busy'); } if (f.hasAttribute('data-rt-create')) tally(f); });
  }
  document.addEventListener('submit', function (e) {
    var f = e.target;
    if (f.matches('[data-rt-share]')) { e.preventDefault(); return share(f); }
    if (f.matches('[data-rt-note]')) { e.preventDefault(); return note(f); }
    if (!f.matches('form[data-rt-form]')) return;
    e.preventDefault();
    var q = f.getAttribute('data-rt-sure'); if (q && !confirm(q)) return;
    send(f);
  });

  /* ---- create a route: what fits on the vehicle ---- */
  function boxes(f) { return $$('[name="request_ids[]"]', f); }
  function shown(f) { return boxes(f).filter(function (c) { return !c.closest('label').hidden; }); }
  function tally(f) {
    var id = +(($('[name=rider_id]:checked', f) || {}).value || 0), r = (cfg.riders || []).filter(function (x) { return x.id === id; })[0];
    var c = 0, p = 0, kg = 0, l = 0, m = 0; boxes(f).forEach(function (x) { if (!x.checked) return; c++; p += +x.dataset.n; kg += +x.dataset.kg; l += +x.dataset.l; m += +x.dataset.cents; });
    var t = $('[data-rt-tally]', f), go = $('[data-rt-go]', f), pct = 0;
    if (r) { var u = r.used || {}; pct = Math.round(Math.max(r.cap.kg ? ((+u.kg || 0) + kg) * 100 / r.cap.kg : 0, r.cap.l ? ((+u.l || 0) + l) * 100 / r.cap.l : 0, r.cap.n ? ((+u.n || 0) + p) * 100 / r.cap.n : 0)); }
    if (t) {
      t.hidden = !c; t.classList.toggle('over', pct > 100);
      t.firstElementChild.textContent = [n(c, 'stop'), n(p, 'piece'), wt(kg), cfg.finance && m ? cfg.currency + ' ' + (m / 100).toFixed(2) : '', r ? pct + '% full' : ''].filter(Boolean).join(' · ');
      $('.rt-bar', t).hidden = !r; $('.rt-bar i', t).style.width = Math.min(100, pct) + '%';
    }
    if (go && !f._busy) { go.disabled = !c || !r; $('span', go).textContent = !r ? 'Choose a rider' : !c ? 'Choose deliveries' : r.routeId ? 'Add to the route' : 'Create route'; }
    var a = $('[data-rt-all]', f), s = shown(f); if (a) a.checked = s.length > 0 && s.every(function (x) { return x.checked; });
  }
  function withOthers(f) {
    var w = $('[data-rt-with]', f), id = ($('[name=rider_id]:checked', f) || {}).value || '';
    $$('.rt-pick[data-with]', f).forEach(function (x) { if (x.dataset.with === '0') return; var off = !(w && w.checked) || x.dataset.with === id; x.classList.toggle('rt-gone', off); if (off) $('input', x).checked = false; });
    find($('[data-rt-find]', f)); tally(f);
  }
  document.addEventListener('change', function (e) {
    var t = e.target;
    if (t.matches('[data-rt-date]')) { if (t.value) location.href = 'smart_routing.php?date=' + t.value; return; }
    var f = t.closest('[data-rt-create]'); if (!f) return;
    if (t.matches('[data-rt-all]')) shown(f).forEach(function (x) { x.checked = t.checked; });
    clear(f); // an answer about one rider is not an answer about the next
    if (t.matches('[data-rt-with],[name=rider_id]')) return withOthers(f);
    tally(f);
  });
  document.addEventListener('v2:open', function (e) { var f = $('[data-rt-create]', e.target); if (f) { var c = $('[name=rider_id]:checked', f); withOthers(f); if (c) c.closest('label').scrollIntoView({ block: 'nearest', inline: 'center' }); } });

  /* ---- share out: the plan first, then one tap gives it to the riders ---- */
  function share(f) {
    if (f._busy) return; f._busy = true;
    var box = $('[data-rt-plan]', f), b = $('[type=submit]', f), plan = f._plan; b.disabled = true;
    var done = function () { f._busy = false; b.disabled = false; };
    if (plan) {
      post('auto_confirm', { plan_id: plan, date: f.elements.date.value }).then(function (j) { say(j, !j.success); f._plan = 0; if (j.success) return again(); box.textContent = ''; $('span', b).textContent = 'Make the plan'; }).catch(function (e) { say(e, true); }).then(done);
      return;
    }
    box.textContent = '';
    post('auto_propose', { date: f.elements.date.value, start_id: f.elements.start_id.value }).then(function (j) {
      if (!j.success) return say(j, true);
      if (!(j.riders || []).length) { var e0 = el('div', 'rt-none'); e0.append(ic('scooter'), el('b', '', 'No free rider can take these')); box.append(e0); if (j.plan_id) post('auto_discard', { plan_id: j.plan_id }); return; }
      f._plan = j.plan_id;
      var l = el('div', 'rt-list');
      j.riders.forEach(function (r) {
        var d = el('div', 'rt-r'), t = el('span', 'rt-tx'), m = el('span', 'rt-ld'), g = el('span', 'rt-bar' + (r.fill > 100 ? ' over' : r.fill >= 85 ? ' full' : '')), i = el('i');
        i.style.width = Math.min(100, r.fill) + '%'; g.append(i); m.append(g, el('small', '', r.fill + '% full')); t.append(el('b', '', r.name), el('small', '', n(r.stops, 'stop') + ' · ' + r.km + ' km'), m); d.append(ico('scooter'), t); l.append(d);
      });
      box.append(l);
      if ((j.left || []).length) { var w = el('div', 'rt-no2'); w.append(ic('alert'), el('span', '', n(j.left.length, 'delivery stays', 'deliveries stay') + ' waiting: no room or no rider for them')); box.append(w); }
      $('span', b).textContent = 'Give to ' + n(j.riders.length, 'rider');
    }).catch(function (e) { say(e, true); }).then(done);
  }
  function ico(i) { var s = el('span', 'rt-ti gold'); s.append(ic(i)); return s; }
  document.addEventListener('change', function (e) { var f = e.target.name === 'start_id' && e.target.closest('[data-rt-share]'); if (!f || !f._plan) return; post('auto_discard', { plan_id: f._plan }); f._plan = 0; $('[data-rt-plan]', f).textContent = ''; $('[type=submit] span', f).textContent = 'Make the plan'; });

  /* ---- search and chips ---- */
  function find(i) {
    if (!i) return; var box = $(i.getAttribute('data-rt-find')); if (!box) return; var q = i.value.trim().toLowerCase();
    $$('[data-rt-text]', box).forEach(function (r) { r.hidden = r.classList.contains('rt-gone') || (!!q && r.dataset.rtText.indexOf(q) < 0); });
    $$('[data-rt-group]', box).forEach(function (g) { g.hidden = !!q && !$('[data-rt-text]:not([hidden])', g); if (q) g.open = true; });
  }
  document.addEventListener('input', function (e) { if (e.target.matches('[data-rt-find]')) { find(e.target); var f = e.target.closest('[data-rt-create]'); if (f) tally(f); } });
  document.addEventListener('keydown', function (e) { if (e.key === 'Enter' && e.target.matches('[data-rt-find],[data-rt-doc] input')) e.preventDefault(); });

  /* ---- documents of a vehicle: an empty row is always there ---- */
  document.addEventListener('input', function (e) {
    var r = e.target.closest('[data-rt-doc]'); if (!r || r.nextElementSibling || !$('[data-k=name]', r).value.trim() || $$('[data-rt-doc]', r.parentNode).length >= 12) return;
    var c = r.cloneNode(true); c.setAttribute('data-file', '0'); $$('input', c).forEach(function (x) { x.value = ''; x.removeAttribute('value'); }); r.after(c);
  });

  /* ---- one stop ---- */
  function kv(l, v) { var d = el('div'); d.append(el('small', '', l), el('b', '', v)); return d; }
  function link(href, icon, label, out) { var a = el('a', 'rt-b'); a.href = href; if (out) { a.target = '_blank'; a.rel = 'noopener'; } a.append(ic(icon), el('span', '', label)); return a; }
  function title(s, t) { var h = $('.v2-shh b', s); if (h) h.textContent = t; }
  function stop(id, from) {
    var s = document.getElementById('sheet-rt-stop'), box = $('[data-rt-stopbox]', s); if (!box) return;
    var row = from.closest('.rt-s'); title(s, row ? $('.rt-tx b', row).textContent : 'Stop'); box.textContent = ''; box.append(el('div', 'rt-wait')); SL.sheet('rt-stop', from);
    post('stop', { stop_id: id }).then(function (j) {
      if (!j.success) { box.textContent = ''; box.append(el('p', '', j.message)); return; }
      var t = j.stop, r = j.recipient, o = j.order, p = j.proof, tel = String(r.phone || '').replace(/[^\d+]/g, ''), wa = tel.replace(/\D/g, '');
      box.textContent = '';
      var st = { delivered: ['Delivered', 'delivered'], failed: ['Not delivered', 'overdue'], returned: ['Returned', 'overdue'], arrived: ['Rider is here', 'onway'] }[t.status] || (t.late ? ['Late', 'overdue'] : ['To do', 'pending']);
      var h = el('div', 'rt-row'); h.append(el('span', 'sl-pill ' + st[1], st[0]), el('b', 'rt-big', t.time || '–')); box.append(h, el('p', 'rt-ad', t.address));
      if (t.fail_reason) box.append(el('p', 'rt-bad', t.fail_reason));
      if (t.instructions) { var q = el('p', 'rt-say'); q.append(ic('note'), el('span', '', t.instructions)); box.append(q); }
      var b = el('div', 'rt-bs'); if (tel) b.append(link('tel:' + tel, 'phone', 'Call')); if (wa.length >= 9) b.append(link('https://wa.me/' + wa, 'whatsapp', 'WhatsApp', true)); b.append(link(t.map_url, 'pin', 'Map', true)); box.append(b);
      if (p.photo_url) { var a = el('a', 'rt-ph'), g = el('img'); a.href = p.photo_url; a.target = '_blank'; a.rel = 'noopener'; g.src = p.photo_url; g.alt = 'Photo of the hand-over'; g.loading = 'lazy'; a.append(g); box.append(a); }
      var k = el('div', 'rt-kv'); k.append(kv('Pieces', n(o.pieces, 'piece') + ', ' + wt(o.kg))); if (t.window) k.append(kv('Asked for', t.window)); if (o.fee) k.append(kv(o.fee_collected ? 'Collected' : 'To collect', o.fee)); if (r.received_by) k.append(kv('Received by', r.received_by)); if (r.customer) k.append(kv('Customer', r.customer)); box.append(k);
      if (o.parcels.length) { var l = el('div', 'rt-list'); o.parcels.forEach(function (x) { var d = el('div', 'rt-r'), y = el('span', 'rt-tx'); y.append(el('b', 'mono', x.tracking || 'Parcel'), el('small', '', [x.contents, wt(x.kg), (x.handling || []).join(', ').replace(/_/g, ' ')].filter(Boolean).join(' · '))); d.append(ico(o.module === 'sea' ? 'ship' : 'plane'), y); l.append(d); }); box.append(l); }
      var f = el('form', 'rt-fm'), ta = el('textarea'), lb = el('label', 'rt-f'); f.setAttribute('data-rt-note', id); ta.name = 'note'; ta.maxLength = 1000; ta.rows = 2; ta.value = j.note.text; lb.append(el('span', '', j.note.by ? 'Note, ' + j.note.by + ' ' + j.note.at : 'Note for the office'), ta); var sv = el('button', 'rt-b', 'Save note'); sv.type = 'submit'; f.append(lb, sv); box.append(f);
      if (o.events.length) { var ev = el('details', 'rt-more'), ul = el('ul', 'rt-ev'); ev.append(el('summary', '', 'History')); o.events.forEach(function (x) { var li = el('li'); li.append(el('b', '', x.state.replace(/_/g, ' ')), el('small', '', [x.at, x.by, x.note].filter(Boolean).join(' · '))); ul.append(li); }); ev.append(ul); box.append(ev); }
      if ((cfg.removable || []).indexOf(+id) >= 0) { var rm = el('button', 'rt-b bad wide'); rm.type = 'button'; rm.append(ic('trash'), el('span', '', 'Take off the route')); rm.addEventListener('click', function () { if (!confirm('Take ' + (r.name || 'this stop') + ' off the route? The delivery waits for a rider again.')) return; rm.disabled = true; post('remove_stop', { route_id: j.route.id, stop_id: id }).then(function (x) { say(x, !x.success); if (x.success) again(); else rm.disabled = false; }).catch(function (e) { say(e, true); rm.disabled = false; }); }); box.append(rm); }
    }).catch(function (e) { box.textContent = ''; box.append(el('p', '', e.message || 'No connection')); });
  }
  function note(f) {
    var b = $('[type=submit]', f); b.disabled = true;
    post('note_save', { stop_id: f.getAttribute('data-rt-note'), note: f.elements.note.value }).then(function (j) { say(j, !j.success); }).catch(function (e) { say(e, true); }).then(function () { b.disabled = false; });
  }

  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-rt-stop]'); if (b) return stop(b.getAttribute('data-rt-stop'), b);
    if ((b = e.target.closest('[data-rt-docx]'))) { var r = b.closest('[data-rt-doc]'); if ($$('[data-rt-doc]', r.parentNode).length > 1) r.remove(); else $$('input', r).forEach(function (x) { x.value = ''; }); return; }
    if ((b = e.target.closest('[data-rt-show]'))) {
      $$('[data-rt-show]', b.parentNode).forEach(function (x) { x.classList.toggle('on', x === b); x.setAttribute('aria-pressed', String(x === b)); }); var k = b.getAttribute('data-rt-show');
      $$(b.parentNode.getAttribute('data-rt-of') + ' [data-rt-k]').forEach(function (x) { x.hidden = k !== 'all' && (' ' + x.getAttribute('data-rt-k') + ' ').indexOf(' ' + k + ' ') < 0; }); return;
    }
    if ((b = e.target.closest('[data-rt-fav]'))) {
      e.preventDefault(); if (b._busy) return; b._busy = true; var on = b.getAttribute('aria-pressed') !== 'true';
      post('favourite', { driver_id: b.getAttribute('data-rt-fav'), on: on ? 1 : 0 }).then(function (j) { if (!j.success) return say(j, true); $$('[data-rt-fav="' + b.getAttribute('data-rt-fav') + '"]').forEach(function (x) { x.setAttribute('aria-pressed', String(!!j.on)); }); SL.toast(j.on ? 'Added to favourites' : 'Removed from favourites'); if (SL.swap && $('[data-tb-part=list]')) SL.swap(location.href, { stay: true, push: false }); }).catch(function (x) { say(x, true); }).then(function () { b._busy = false; });
    }
  });

  /* ---- order of the stops: drag the handle, or the arrow keys on it ---- */
  var drag = null, timer = 0, dirty = false;
  function ids(o) { return $$('[data-rt-move]', o).map(function (x) { return x.getAttribute('data-rt-move'); }); }
  function number(o) { var k = 0; $$('.rt-s:not(.st)', o).forEach(function (x) { k++; var no = $('.rt-no', x); if (!$('.ic', no)) no.textContent = k; }); }
  function save(o) {
    clearTimeout(timer); dirty = true; timer = setTimeout(function () {
      dirty = false;
      var d = new FormData(); d.append('op', 'reorder'); d.append('route_id', o.getAttribute('data-route')); ids(o).forEach(function (x) { d.append('stop_ids[]', x); });
      o.setAttribute('aria-busy', 'true');
      SL.post(cfg.ajax || URL_, d).then(function (j) { say(j, !j.success); again(); }).catch(function (e) { say(e, true); o.removeAttribute('aria-busy'); dirty = true; });
    }, 700);
  }
  document.addEventListener('pointerdown', function (e) {
    var h = e.target.closest('[data-rt-hd]'); if (!h || e.button) return; e.preventDefault(); clearTimeout(timer);
    var li = h.closest('.rt-s'), o = li.parentNode; drag = { li: li, o: o, y: e.clientY, was: ids(o).join(), id: e.pointerId }; h.setPointerCapture(e.pointerId); li.classList.add('drag'); h.focus({ preventScroll: true });
  });
  document.addEventListener('pointermove', function (e) {
    if (!drag || e.pointerId !== drag.id) return; var li = drag.li, dy = e.clientY - drag.y, r, s;
    var up = li.previousElementSibling, dn = li.nextElementSibling;
    if (dy < 0 && up && up.hasAttribute('data-rt-move') && (r = up.getBoundingClientRect()) && -dy > r.height / 2) { s = li.offsetTop; up.before(li); drag.y += li.offsetTop - s; dy = e.clientY - drag.y; number(drag.o); }
    else if (dy > 0 && dn && dn.hasAttribute('data-rt-move') && (r = dn.getBoundingClientRect()) && dy > r.height / 2) { s = li.offsetTop; dn.after(li); drag.y += li.offsetTop - s; dy = e.clientY - drag.y; number(drag.o); }
    li.style.transform = 'translateY(' + dy + 'px)';
  });
  function drop() { if (!drag) return; var d = drag; drag = null; d.li.style.transform = ''; d.li.classList.remove('drag'); if (dirty || ids(d.o).join() !== d.was) save(d.o); }
  document.addEventListener('pointerup', drop); document.addEventListener('pointercancel', drop);
  document.addEventListener('keydown', function (e) {
    var h = (e.key === 'ArrowUp' || e.key === 'ArrowDown') && e.target.closest && e.target.closest('[data-rt-hd]'); if (!h) return; e.preventDefault();
    var li = h.closest('.rt-s'), to = e.key === 'ArrowUp' ? li.previousElementSibling : li.nextElementSibling; if (!to || !to.hasAttribute('data-rt-move')) return;
    if (e.key === 'ArrowUp') to.before(li); else to.after(li); number(li.parentNode); h.focus(); save(li.parentNode);
  });
  document.addEventListener('tb:swap', function () { read(); var s = $('.tt .ttl small'); if (s && cfg.sub) s.textContent = cfg.sub; });
}());
