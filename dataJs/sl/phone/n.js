/* Phone screens of finance, files, promotions, campaigns and my week.
   <button data-n-post="url" data-p-x="..." data-n-ask="Question? What happens." data-n-yes="Words" [data-n-soft]>: asks in the
   bottom sheet (SL.ask of na_sheet.js), posts once, then follows the answer's redirect or loads the page again. */
(function () {
  'use strict';
  var SL = window.SL || {};
  SL.nPost = function (b, url, data) {
    if (b.getAttribute('aria-busy') === 'true') return;
    b.setAttribute('aria-busy', 'true'); b.classList.add('loading');
    return SL.post(url, data).then(function (j) {
      var ok = j.success === true || j.ok === true || j.status === 'success';
      SL.toast(j.message || j.error || (ok ? 'Done' : 'It did not work. Please try again.'), !ok);
      if (ok) setTimeout(function () { var g = b.getAttribute('data-n-go'); if (j.redirect) location.href = j.redirect; else if (g && j.id) location.href = g + encodeURIComponent(j.id); else location.reload(); }, 450);
      else { b.removeAttribute('aria-busy'); b.classList.remove('loading'); }
      return j;
    }).catch(function (e) { b.removeAttribute('aria-busy'); b.classList.remove('loading'); SL.toast(e.message || 'Network error. Please try again.', true); });
  };
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-n-post]'); if (!b || b.disabled) return;
    e.preventDefault();
    var d = {}; Array.prototype.forEach.call(b.attributes, function (a) { if (a.name.indexOf('data-p-') === 0) d[a.name.slice(7)] = a.value; });
    function go() { SL.nPost(b, b.getAttribute('data-n-post'), d); }
    var q = b.getAttribute('data-n-ask');
    if (q) SL.ask(q, b.getAttribute('data-n-yes') || b.textContent.trim(), go, b.hasAttribute('data-n-soft')); else go();
  });
  /* forms posted here: <form data-n-form> ; errors from the server show in words and what was typed stays */
  document.addEventListener('submit', function (e) {
    var f = e.target; if (!f.matches('form[data-n-form]')) return;
    e.preventDefault();
    var b = e.submitter || f.querySelector('[type=submit]'), d = new FormData(f);
    if (b.name) d.set(b.name, b.value);
    SL.nPost(b, f.getAttribute('action'), d);
  });
})();
/* Phone screens: promotion form with its live preview and check sheet. */
(function () {
  'use strict';
  var SL = window.SL || {}, f = document.getElementById('n-promo');
  if (!f) return;
  var std = parseFloat(f.dataset.std) || 0, sym = f.dataset.sym, unit = f.dataset.unit, pv = f.querySelector('.n-pv');
  function q(s) { return f.querySelector(s); }
  function offer() {
    var k = f.kind.value, v = parseFloat(f.value.value) || 0;
    if (!(v > 0)) return '';
    return k === 'percent' ? (Math.round(v * 100) / 100) + '% off' : k === 'amount' ? sym + v.toFixed(2) + ' off per ' + unit : 'Now ' + sym + v.toFixed(2) + ' per ' + unit;
  }
  function draw() {
    var k = f.kind.value, v = parseFloat(f.value.value) || 0, now = k === 'percent' ? std * (1 - Math.min(100, v) / 100) : k === 'amount' ? Math.max(0, std - v) : Math.min(std, v);
    q('[data-pv-head]').textContent = f.headline.value.trim() || f.title.value.trim() || 'Your headline';
    q('[data-pv-offer]').textContent = offer() || 'Enter the discount';
    q('[data-pv-vlab]').textContent = k === 'percent' ? 'How much (%)' : k === 'amount' ? 'How much off each ' + unit + ' (' + sym.trim() + ')' : 'New price for each ' + unit + ' (' + sym.trim() + ')';
    var p = q('[data-pv-price]'); p.hidden = !(v > 0 && std > 0 && now < std);
    p.querySelector('b').textContent = sym + now.toFixed(2) + '/' + unit; p.querySelector('s').textContent = sym + std.toFixed(2) + '/' + unit;
    var c = q('.n-cols .on'); if (c) { pv.style.setProperty('--pa', c.dataset.a); pv.style.setProperty('--pb', c.dataset.b); }
  }
  f.addEventListener('input', draw); f.addEventListener('change', draw); draw();
  function when(v) { var d = new Date(v); return isNaN(d) ? '' : d.toLocaleString([], { day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' }); }
  function save(b) {
    b.setAttribute('aria-busy', 'true');
    SL.post(f.getAttribute('action'), new FormData(f)).then(function (j) {
      SL.toast(j.message || (j.success ? 'Saved' : 'Not saved'), !j.success);
      if (!j.success) { b.removeAttribute('aria-busy'); SL.sheetClose(); return; }
      var to = 'promos.php';
      if (f.active.value === '1' && document.getElementById('n-tell').value === '1') {
        var goal = (f.headline.value.trim() || f.title.value.trim()) + ': ' + offer() + ', until ' + new Date(f.ends.value).toLocaleDateString([], { day: 'numeric', month: 'long' }) + (f.code.value.trim() ? '. Code ' + f.code.value.trim().toUpperCase() : '');
        to = f.dataset.tell + '?' + new URLSearchParams({ mode: 'campaign', goal: goal });
      }
      setTimeout(function () { location.replace(to); }, 350);
    }).catch(function (e) { b.removeAttribute('aria-busy'); SL.toast(e.message || 'Network error. Please try again.', true); });
  }
  var sheet = document.getElementById('sheet-promogo');
  f.addEventListener('submit', function (e) {
    e.preventDefault();
    var b = e.submitter || q('[data-act="1"]');
    f.active.value = b.dataset.act;
    if (f.active.value === '0') { save(b); return; }
    if (new Date(f.ends.value) <= new Date(f.starts.value)) { SL.toast('The end must be after the start.', true); f.ends.focus(); return; }
    var from = f.origin.options[f.origin.selectedIndex].text, to = f.destiny.options[f.destiny.selectedIndex].text, kv = sheet.querySelector('[data-go-kv]');
    kv.replaceChildren();
    [['Offer', offer()], ['Service', f.category.options[f.category.selectedIndex].text], ['Route', from + ' to ' + to], ['Starts', when(f.starts.value)], ['Ends', when(f.ends.value)]].forEach(function (r) {
      var d = document.createElement('div'), s = document.createElement('span'), v = document.createElement('b'); s.textContent = r[0]; v.textContent = r[1]; d.append(s, v); kv.append(d);
    });
    sheet.querySelector('[data-go-note]').textContent = f.starts.value > f.dataset.now ? 'Customers see it from the start time.' : 'Customers see it straight away and prices change at once.';
    SL.sheet('promogo', b);
  });
  sheet.querySelector('[data-go-yes]').addEventListener('click', function () { save(this); });
})();
/* One file's access (file_access.php) and uploads (file_upload.php): both talk to file_sharing.php, which answers in JSON when asked with X-FS-AJAX. */
(function () {
  'use strict';
  var SL = window.SL || {};
  function send(fd, b) {
    if (b && b.getAttribute('aria-busy') === 'true') return;
    if (b) b.setAttribute('aria-busy', 'true');
    fetch('file_sharing.php', { method: 'POST', body: fd, headers: { 'X-FS-AJAX': '1' }, credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (j) {
      SL.toast(j.ok ? 'Saved' : (j.message || 'That did not work. Please try again.'), !j.ok);
      if (j.ok) setTimeout(function () { location.reload(); }, 400); else if (b) b.removeAttribute('aria-busy');
    }).catch(function () { if (b) b.removeAttribute('aria-busy'); SL.toast('No answer from the server. Check your connection and try again.', true); });
  }
  document.addEventListener('submit', function (e) { var f = e.target; if (!f.matches('[data-fs-post]')) return; e.preventDefault(); send(new FormData(f), e.submitter); });
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-fs-off]'); if (!b) return;
    var f = document.getElementById('fa-off'); f.elements.id.value = b.getAttribute('data-fs-off');
    SL.ask('Turn this link off? Whoever has it loses access straight away. Your team keeps theirs.', 'Turn off link', function () { send(new FormData(f)); });
  });
  var nf = document.querySelector('[data-fs-new]');
  if (nf) nf.addEventListener('change', function (e) { if (e.target.name !== 'type') return; nf.querySelectorAll('[data-for]').forEach(function (x) { x.hidden = x.getAttribute('data-for') !== e.target.value; }); });

  /* uploads: one request per file, two at a time would only slow a phone down, so they go one after another */
  var box = document.getElementById('n-up'); if (!box) return;
  var list = box.querySelector('[data-up-list]'), pick = box.querySelector('[data-up-pick]'), q = [], busy = false, last = 0;
  function size(n) { return n >= 1048576 ? (n / 1048576).toFixed(1) + ' MB' : Math.max(1, Math.round(n / 1024)) + ' KB'; }
  function el(t, c, x) { var n = document.createElement(t); if (c) n.className = c; if (x) n.textContent = x; return n; }
  function title() {
    var ok = q.filter(function (i) { return i.s === 'ok'; }).length, left = q.filter(function (i) { return i.s === 'wait' || i.s === 'up'; }).length;
    box.querySelector('[data-up-box]').hidden = !q.length;
    box.querySelector('[data-up-title]').textContent = left ? 'Uploading ' + left + (left === 1 ? ' file' : ' files') : ok + (ok === 1 ? ' file is in' : ' files are in');
    pick.disabled = false;
  }
  function paint(i, text, pct, cls) { i.t.textContent = text; i.b.style.width = pct + '%'; i.b.className = cls || ''; }
  function button(i, icon, label, fn) { i.x.replaceChildren(el('i', 'ic ic-sm i-' + icon)); i.x.setAttribute('aria-label', label + ' ' + i.f.name); i.x.onclick = fn; }
  function drop(i) { if (i.r) i.r.abort(); q.splice(q.indexOf(i), 1); i.n.remove(); title(); }
  function fail(i, text) { i.s = 'bad'; paint(i, text, 100, 'bad'); button(i, 'x', 'Remove', function () { drop(i); }); }
  function add(f) {
    var n = el('div', 'fu-i'), li = el('span', 'mx-li'), m = el('div', 'fu-m'), i = { f: f, n: n, s: 'wait', t: el('small'), b: el('i'), x: el('button', 'mx-ib') }, trk = el('span', 'mx-trk');
    li.append(el('i', 'ic i-' + (/^image\//.test(f.type) ? 'image' : 'file'))); trk.append(i.b); i.t.setAttribute('role', 'status'); m.append(el('b', '', f.name), i.t, trk); i.x.type = 'button'; n.append(li, m, i.x); list.append(n); q.push(i);
    if (f.size > +box.dataset.max) return fail(i, 'Too large: ' + size(f.size) + ' (limit ' + box.dataset.maxt + ')');
    if (f.size < +box.dataset.min) return fail(i, 'Too small to upload here: ' + size(f.size));
    paint(i, 'Waiting', 0); button(i, 'x', 'Cancel', function () { drop(i); });
  }
  function next() {
    if (busy) return;
    var i = q.filter(function (x) { return x.s === 'wait'; })[0]; title();
    if (!i) {
      var sw = box.querySelector('[data-up-share]');
      if (last && sw && sw.classList.contains('on')) location.href = 'file_access.php?id=' + last;
      return;
    }
    busy = true; i.s = 'up';
    var fd = new FormData(), r = i.r = new XMLHttpRequest();
    fd.append('op', 'upload'); fd.append('_csrf_token', box.dataset.csrf); fd.append('folder', box.querySelector('[data-up-folder]').value); fd.append('files[]', i.f);
    r.open('POST', 'file_sharing.php'); r.setRequestHeader('X-FS-AJAX', '1');
    r.upload.onprogress = function (e) { if (e.lengthComputable) paint(i, size(e.loaded) + ' of ' + size(e.total) + ' · ' + Math.round(e.loaded / e.total * 100) + '%', e.loaded / e.total * 100, 'or'); };
    function end() { busy = false; i.r = null; next(); }
    function retry(text) { fail(i, text); button(i, 'refresh', 'Try again', function () { i.s = 'wait'; paint(i, 'Waiting', 0); button(i, 'x', 'Cancel', function () { drop(i); }); next(); }); }
    r.onabort = end;
    r.onerror = function () { retry('The connection was lost. Tap to try again'); end(); };
    r.onload = function () {
      var j = null; try { j = JSON.parse(r.responseText); } catch (e) {}
      if (!j) retry('The server did not answer. Tap to try again');
      else if (!j.ok) fail(i, j.message || 'It was not accepted');
      else {
        var g = (j.files || [])[0] || {}; i.s = 'ok'; last = g.id || 0;
        paint(i, (g.version > 1 ? 'New version ' + g.version + ' · ' : '') + size(i.f.size) + ' · done', 100, 'ok');
        if (g.id && box.querySelector('[data-up-share]')) button(i, 'link', 'Share', function () { location.href = 'file_access.php?id=' + g.id; });
        else button(i, 'check', 'Remove from list', function () { drop(i); });
      }
      end();
    };
    r.send(fd);
  }
  pick.addEventListener('change', function () { Array.prototype.forEach.call(pick.files, add); pick.value = ''; next(); });
  addEventListener('beforeunload', function (e) { if (busy) { e.preventDefault(); e.returnValue = ''; } });
})();
/* Expenses and bills: an action row fills the shared form sheet with its document, then opens it. */
(function () {
  'use strict';
  var SL = window.SL || {};
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-xb]'); if (!b) return;
    var s = document.getElementById('sheet-' + b.getAttribute('data-xb')), f = s && s.querySelector('form'); if (!f) return;
    var d = JSON.parse(b.getAttribute('data-xb-row')), a = f.elements.action.value; f.elements.id.value = d.id;
    if (a === 'document_edit') ['party', 'description', 'amount', 'currency', 'date', 'due', 'account', 'bank'].forEach(function (k) { if (f.elements[k]) f.elements[k].value = d[k]; });
    if (a === 'pay') { f.elements.amount.value = d.left; f.elements.amount.max = d.left; }
    var kv = f.querySelector('[data-xb-kv]');
    if (kv) { kv.replaceChildren(); [['Paid to', d.party], ['What for', d.description], ['Amount', d.total]].forEach(function (r) { var x = document.createElement('div'), l = document.createElement('span'), v = document.createElement('b'); l.textContent = r[0]; v.textContent = r[1]; x.append(l, v); kv.append(x); }); }
    SL.sheet(b.getAttribute('data-xb'), b);
  });
})();
/* Add many at once: customer search, one card per parcel, check sheet, then the web form's own save. */
(function () {
  'use strict';
  var SL = window.SL || {}, f = document.getElementById('ba-f'); if (!f) return;
  var one = f.dataset.one, unit = f.dataset.unit, list = f.querySelector('[data-ba-list]'), tpl = f.querySelector('[data-ba-tpl]'), air = f.dataset.type === 'air';
  var warn = f.querySelector('[data-ba-warn]'), go = f.querySelector('[type=submit]'), dirty = false, seq = 0;
  function $(n) { return f.elements[n]; }
  function num(v) { v = parseFloat(String(v).replace(',', '.')); return isFinite(v) ? v : 0; }
  function many(n) { return n + ' ' + one + (n === 1 ? '' : 's'); }
  function rows() { return Array.prototype.slice.call(list.querySelectorAll('[data-ba-row]')); }
  function val(r, k) { return r.querySelector('[data-k="' + k + '"]').value.trim(); }
  function add(focus) { list.appendChild(tpl.content.cloneNode(true)); draw(); if (focus) rows().pop().querySelector('input').focus(); }
  function problem() {
    if (!$('sender_id').value) return 'Choose the customer first.';
    if (!$('sender_address_id').value) return 'This customer has no address yet. Add one to their profile first.';
    if (air && !$('recipient_id').value) return 'Choose who receives the ' + one + 's.';
    if (air && !$('recipient_address_id').value) return 'The recipient has no address yet. Add one first.';
    if (!air && !$('provider_purchase').value.trim()) return 'Enter the store the packages came from.';
    if (!air && !(num($('price_purchase').value) > 0)) return 'Enter the price paid for each package.';
    var seen = {}, r = rows(), i, n, t;
    for (i = 0; i < r.length; i++) {
      n = one.charAt(0).toUpperCase() + one.slice(1) + ' ' + (i + 1); t = val(r[i], 'tracking').toUpperCase();
      if (!t) return n + ' needs a carrier number before you can save.';
      if (seen[t]) return n + ' has the same carrier number as ' + one + ' ' + seen[t] + '.';
      seen[t] = i + 1;
      if (!val(r[i], 'description')) return n + ' needs a word on what is inside.';
      if (!(num(val(r[i], 'weight')) > 0)) return n + ' needs its weight.';
    }
    return '';
  }
  function draw() {
    var r = rows(), w = 0;
    r.forEach(function (x, i) { x.querySelector('[data-ba-n]').textContent = one.charAt(0).toUpperCase() + one.slice(1) + ' ' + (i + 1); var b = x.querySelector('[data-ba-rm]'); b.setAttribute('aria-label', 'Remove ' + one + ' ' + (i + 1)); b.hidden = r.length === 1; w += num(val(x, 'weight')); });
    f.querySelector('[data-ba-count]').textContent = many(r.length);
    f.querySelector('[data-ba-sum]').textContent = (Math.round(w * 100) / 100) + ' ' + unit;
    var p = problem(); warn.hidden = !p; warn.querySelector('span').textContent = p; go.disabled = !!p;
  }
  function fill(s, items, none) { s.replaceChildren(); if (!items.length) s.add(new Option(none, '')); items.forEach(function (a) { var o = new Option(a.text, a.id); if (a.type) o.dataset.type = a.type; s.add(o); }); draw(); }
  function addr(a) { return { id: a.id, text: [a.city, a.text].filter(Boolean).join(' · ') || 'Address ' + a.id }; }
  function get(u, p) { return SL.get(u, p).then(function (j) { return Array.isArray(j) ? j : []; }).catch(function () { SL.toast('Could not load. Please try again.', true); return []; }); }
  function recipient() {
    var o = $('recipient_id').selectedOptions[0], id = o && o.value, my = ++seq; if (!id) { fill($('recipient_address_id'), [], '–'); return; }
    $('recipient_type').value = o.dataset.type || 'recipient';
    get('ajax/select2_recipient_addresses.php', { id: id, type: $('recipient_type').value }).then(function (j) { if (my === seq) fill($('recipient_address_id'), j.map(addr), 'No address'); });
  }
  function choose(id, name) {
    $('sender_id').value = id; f.querySelector('[data-ba-name]').textContent = name; dirty = true; draw();
    get('ajax/select2_sender_addresses.php', { id: id }).then(function (j) { if ($('sender_id').value === String(id)) fill($('sender_address_id'), j.map(addr), 'No address'); });
    if (air) get('ajax/select2_recipient.php', { id: id, q: '' }).then(function (j) { if ($('sender_id').value !== String(id)) return; fill($('recipient_id'), j.map(function (r) { return { id: r.id, text: r.text + (r.type === 'user' ? ' (the customer)' : ''), type: r.type || 'recipient' }; }), 'No recipient'); recipient(); });
  }
  var q = document.querySelector('[data-ba-q]'), found = document.querySelector('[data-ba-found]'), wait, last = 0;
  function say(t) { var p = document.createElement('p'); p.className = 'mx-note n-pad'; p.textContent = t; found.replaceChildren(p); }
  q.addEventListener('input', function () {
    clearTimeout(wait); var t = q.value.trim(); if (t.length < 2) { found.replaceChildren(); return; }
    wait = setTimeout(function () {
      var my = ++last;
      get('ajax/select2_sender.php', { q: t }).then(function (j) {
        if (my !== last) return; if (!j.length) { say('No customer matches.'); return; }
        found.replaceChildren(); j.slice(0, 20).forEach(function (c) { var b = document.createElement('button'), s = document.createElement('span'), n = document.createElement('b'); b.type = 'button'; b.className = 'mx-row'; b.setAttribute('data-sheet-close', ''); s.className = 'mx-rm'; n.textContent = c.text; s.append(n); b.append(s); b.addEventListener('click', function () { choose(c.id, c.text); }); found.append(b); });
      });
    }, 250);
  });
  if (air) $('recipient_id').addEventListener('change', recipient);
  f.addEventListener('input', function () { dirty = true; draw(); }); f.addEventListener('change', draw);
  f.querySelector('[data-ba-add]').addEventListener('click', function () { add(true); });
  list.addEventListener('click', function (e) {
    var b = e.target.closest('[data-ba-rm]'), r = b && b.closest('[data-ba-row]'); if (!r) return;
    var out = function () { r.remove(); draw(); };
    if (val(r, 'tracking') || val(r, 'description') || val(r, 'weight')) SL.ask('Remove this ' + one + '? What you typed for it is lost.', 'Remove it', out); else out();
  });
  f.addEventListener('submit', function (e) {
    e.preventDefault(); draw(); if (go.disabled) return;
    var n = rows().length, s = document.getElementById('sheet-ba-ok'), h = s.querySelector('.v2-shh b'); if (h) h.textContent = 'Save ' + many(n) + '?';
    s.querySelector('[data-ba-say]').textContent = 'One label is made for each. The customer is told about each one, as your message settings allow.';
    SL.sheet('ba-ok', go);
  });
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-ba-go]'); if (!b || b.getAttribute('aria-busy') === 'true') return;
    var r = rows(); $('packages').value = JSON.stringify(r.map(function (x) { return { qty: 1, tracking: val(x, 'tracking'), description: val(x, 'description'), weight: num(val(x, 'weight')), length: 0, width: 0, height: 0, declared_value: 0, fixed_value: 0 }; }));
    if ($('tracking_purchase')) $('tracking_purchase').value = val(r[0], 'tracking');
    b.setAttribute('aria-busy', 'true'); b.classList.add('loading');
    SL.post(f.getAttribute('action'), new FormData(f)).then(function (j) {
      if (j.success === true) { dirty = false; SL.toast(many((j.ids || r).length) + ' saved'); var ids = (j.ids || []).join(','); setTimeout(function () { location.href = b.dataset.baGo && ids ? 'print_label_ship.php?ids=' + ids + (air ? '' : '&type=sea') : f.dataset.list; }, 600); return; }
      b.removeAttribute('aria-busy'); b.classList.remove('loading');
      SL.toast(j.message || Object.keys(j.errors || {}).map(function (k) { return j.errors[k]; }).join(' ') || 'Not saved. Please try again.', true);
    }).catch(function (x) { b.removeAttribute('aria-busy'); b.classList.remove('loading'); SL.toast(x.message || 'No connection. Nothing was saved.', true); });
  });
  window.addEventListener('beforeunload', function (e) { if (dirty) { e.preventDefault(); e.returnValue = ''; } });
  add(); add();
})();
/* Check before sending a campaign. */
(function () {
  'use strict';
  var SL = window.SL || {}, m = document.getElementById('cc'), U = 'ajax/comms/send_ajax.php';
  if (!m) return;
  var P = JSON.parse(m.dataset.post), at = m.dataset.at, n = +m.dataset.n, send = m.querySelector('[data-cc-send]'), test = m.querySelector('[data-cc-test]');
  function many() { return n === 1 ? '1 person' : n.toLocaleString() + ' people'; }
  function when() { return new Date(at).toLocaleString([], { weekday: 'short', day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' }); }
  function draw() {
    m.querySelector('[data-cc-when]').textContent = at ? when() : 'As soon as you confirm';
    if (send) send.querySelector('span').textContent = (!m.dataset.self ? 'Ask to send to ' : at ? 'Schedule for ' : 'Send to ') + many();
  }
  function body(a, more) { var d = { action: a, mode: 'campaign' }; Object.keys(P).forEach(function (k) { d[k] = P[k]; }); Object.keys(more || {}).forEach(function (k) { d[k] = more[k]; }); return d; }
  function busy(b, on) { b.setAttribute('aria-busy', on ? 'true' : 'false'); b.classList.toggle('loading', on); b.disabled = on; }
  if (test) test.addEventListener('click', function () {
    var ch = m.dataset.test.split(','), ok = [], bad = []; busy(test, true);
    ch.reduce(function (p, c) { return p.then(function () { return SL.post(U, body('test', { channel: c })).then(function (j) { (j.ok ? ok : bad).push(j.message || c); }); }); }, Promise.resolve()).catch(function (e) { bad.push(e.message || 'No connection. Please try again.'); }).then(function () {
      busy(test, false);
      var s = m.querySelector('[data-cc-ts]'), i = m.querySelector('[data-cc-ti]');
      s.textContent = bad.concat(ok).join(' '); i.className = 'v2-dm ' + (bad.length ? 'del' : 'add'); i.firstElementChild.className = 'ic ic-sm i-' + (bad.length ? 'x' : 'check');
      SL.toast(bad.length ? bad[0] : ok[0], !!bad.length);
      if (!bad.length) { test.textContent = 'Send the test again'; if (send) { test.classList.add('sec'); send.classList.remove('sec'); } }
    });
  });
  if (send) send.addEventListener('click', function () {
    if (at && new Date(at) < new Date()) { SL.toast('That time has passed. Choose another.', true); return; }
    SL.ask((at ? 'Schedule for ' : 'Send to ') + many() + '? ' + (!m.dataset.self ? 'An administrator approves it first.' : at ? 'It starts ' + when() + '. You can pause it while it is sending.' : 'It starts now. You can pause it, but what is sent cannot be taken back.'), !m.dataset.self ? 'Ask for approval' : at ? 'Schedule it' : 'Send it', function () {
      busy(send, true);
      SL.post(U, body('campaign_submit', { when: at ? 'later' : 'now', at: at })).then(function (j) {
        SL.toast(j.message || (j.ok ? 'Done' : 'Not sent'), !j.ok);
        if (j.ok) setTimeout(function () { location.href = j.status === 'pending' ? 'campaigns.php?check=' + j.id : 'campaign.php?id=' + j.id; }, 900); else busy(send, false);
      }).catch(function (e) { busy(send, false); SL.toast(e.message || 'No connection. Nothing was sent.', true); });
    }, true);
  });
  var del = m.querySelector('[data-cc-del]');
  if (del) del.addEventListener('click', function () { SL.ask('Delete this draft? The message is gone for good. Nothing was sent.', 'Delete it', function () { SL.post(U, { action: 'campaign_delete', id: P.id }).then(function (j) { SL.toast(j.message || (j.ok ? 'Deleted' : 'Not deleted'), !j.ok); if (j.ok) setTimeout(function () { location.href = 'campaigns.php?all=1'; }, 600); }).catch(function (e) { SL.toast(e.message || 'No connection.', true); }); }); });
  document.addEventListener('click', function (e) {
    if (e.target.closest('[data-cc-later]')) { var v = document.getElementById('cc-at').value; if (!v || new Date(v) < new Date()) { SL.toast('Choose a time in the future', true); return; } at = v; SL.sheetClose(); draw(); }
    if (e.target.closest('[data-cc-now]')) { at = ''; SL.sheetClose(); draw(); }
  });
  draw();
})();
