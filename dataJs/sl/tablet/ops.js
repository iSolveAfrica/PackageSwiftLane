/* Warehouse and rider screens on a tablet: choosing rows and what to do with them.
   [data-op-pick] holds the tick boxes; [data-op-all] ticks all, [data-op-need] waits for a choice, [data-op-n] shows how many. */
(function () {
  'use strict';
  var SL = window.SL; if (!SL) return;
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
  function boxes(p) { return $$('input[type=checkbox][data-op-i]', p).filter(function (i) { return !i.disabled && !i.closest('[hidden]'); }); }
  function chosen(p) { return boxes(p).filter(function (i) { return i.checked; }); }
  function draw(p) {
    var n = chosen(p).length, all = boxes(p).length;
    $$('[data-op-n]', p).forEach(function (e) { e.textContent = n ? n + ' chosen' : e.getAttribute('data-op-n'); });
    $$('[data-op-all]', p).forEach(function (e) { e.textContent = n && n === all ? 'Choose none' : 'Choose all'; });
    $$('[data-op-need]', p).forEach(function (e) { if (e.tagName === 'A') { e.toggleAttribute('aria-disabled', !n); e.style.opacity = n ? '' : '.45'; } else e.disabled = !n; });
    $$('em[data-n]', p).forEach(function (e) { e.textContent = n || ''; });
    var mv = p.getAttribute('data-op-pick') === 'bay' && document.querySelector('#op-move [type=submit]'); if (mv && !mv.disabled) mv.textContent = n ? 'Move ' + many(n) : 'Move';
    p.dispatchEvent(new CustomEvent('op:pick', { bubbles: true, detail: { n: n } }));
  }
  function drawAll() { $$('[data-op-pick]').forEach(draw); }
  document.addEventListener('change', function (e) { var p = e.target.matches('[data-op-i]') && e.target.closest('[data-op-pick]'); if (p) draw(p); });
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-op-all]'); if (!b) return;
    var p = b.closest('[data-op-pick]'), l = boxes(p), on = chosen(p).length !== l.length; l.forEach(function (i) { i.checked = on; }); draw(p);
  });
  document.addEventListener('tb:swap', drawAll); drawAll();
  SL.opsChosen = function (p) { return chosen(p).map(function (i) { return i.value; }); };

  /* labels of the chosen parcels: the link gets their numbers just before it opens */
  document.addEventListener('click', function (e) {
    var a = e.target.closest('a[data-op-print]'); if (!a) return;
    var v = SL.opsChosen(a.closest('[data-op-pick]')); if (!v.length) { e.preventDefault(); SL.toast('Choose the parcels first', true); return; }
    a.href = a.getAttribute('data-op-print') + v.slice(0, 100).join(',');
  }, true);

  /* put the chosen parcels in another bay, one after the other: the server keeps each move in the log and says where each one was, so Undo can put them back */
  function move(l) {
    var done = [];
    return l.reduce(function (q, x) {
      return q.then(function () {
        var o = { op: 'move', module: x.k.charAt(0) === 'p' ? 'sea' : 'air', id: x.k.slice(1), bay: x.bay }; if (x.undo) o.undo = 1;
        return SL.post('ajax/sl/warehouse_ajax.php', o).then(function (j) { if (!j.success) throw new Error(j.message || 'Not moved'); done.push({ k: x.k, bay: j.was, undo: 1 }); });
      });
    }, Promise.resolve()).then(function () { return { done: done }; }, function (x) { return { done: done, bad: x.message || SL.netError }; });
  }
  function many(n) { return n + (n === 1 ? ' parcel' : ' parcels'); }
  function fresh() { setTimeout(function () { SL.swap(location.href, { stay: true, push: false }); }, 60); }
  document.addEventListener('submit', function (e) {
    var f = e.target; if (f.id !== 'op-move') return; e.preventDefault();
    var p = document.querySelector('[data-op-pick="bay"]'), v = p ? SL.opsChosen(p) : [], bay = f.elements.bay.value, b = f.querySelector('[type=submit]');
    if (!v.length || !bay || b.disabled) return;
    b.disabled = true; b.textContent = 'Moving…';
    move(v.map(function (k) { return { k: k, bay: bay }; })).then(function (r) {
      var back = r.done.filter(function (x) { return typeof x.bay === 'string' && x.bay !== bay; }), n = r.done.length;
      b.disabled = false; b.textContent = 'Move ' + many(v.length); if (!r.bad) SL.sheetClose(); if (n) fresh();
      SL.toast(r.bad ? (n ? 'Moved ' + many(n) + '. The rest stayed: ' : '') + r.bad : 'Moved ' + many(n) + ' to ' + bay, !!r.bad, back.length ? { label: 'Undo', run: function () {
        move(back).then(function (u) { SL.toast(u.bad ? (u.done.length ? 'Put back ' + many(u.done.length) + '. The rest stayed: ' : '') + u.bad : 'Put back ' + many(u.done.length), !!u.bad); if (u.done.length) fresh(); });
      } } : undefined);
    });
  });

  /* number pad: types into the row of one-digit boxes it names. Those boxes ask for no keyboard of their own. */
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-op-pad] button'); if (!b) return;
    var d = $$(b.parentNode.getAttribute('data-op-pad')), k = b.getAttribute('data-k'), i = d.findIndex(function (x) { return !x.value; });
    if (!d.length || d[0].disabled) return;
    if (k === 'Clear') { d.forEach(function (x) { x.value = ''; }); d[0].focus(); return; }
    if (k === 'Del') { i = (i < 0 ? d.length : i) - 1; if (i >= 0) { d[i].value = ''; d[i].focus(); } return; }
    if (i < 0) return;
    d[i].value = k; d[i].dispatchEvent(new Event('input', { bubbles: true }));
  });

  /* another customer came in beside the list: the counter script starts again on the new parcels */
  document.addEventListener('tb:swap', function () {
    if (!document.getElementById('ho-flow')) return;
    $$('script[src*="phone/scan_box.js"],script[src*="phone/handout.js"]').forEach(function (s) { var n = document.createElement('script'); n.src = s.src; n.async = false; s.replaceWith(n); });
  });

  /* receiving a parcel (PackageIntake): the checks follow the form, and a save waits until they are met.
     package_intake.js listens to the same form and does the saving. */
  (function () {
    var f = document.getElementById('ix-form'), done = document.getElementById('ix-done'); if (!f || !done) return;
    var R = JSON.parse(f.getAttribute('data-rates') || '{}'), q = function (s) { return f.querySelector(s); }, unit = ' ' + (R.weight || '');
    var num = function (v) { v = parseFloat(String(v || '').replace(/[^0-9.\-]/g, '')); return isFinite(v) ? v : 0; };
    var files = q('[name="files[]"]'), note = q('[data-op-note]'), expected = null, asked = '', skip = false, bay = '', urls = [];
    var need = { who: '[data-ix-cq]', weight: '[data-ix-w]', size: '[data-ix-dims]', items: '.ix-it [data-k=name]', shop: '[data-ix-shop]' };
    function opt(s) { return s.selectedIndex >= 0 ? s.options[s.selectedIndex].textContent : ''; }
    function state() {
      var d = q('[data-ix-dims]').value.split(/[x×*,\s]+/).map(num).filter(function (v) { return v > 0; }), w = num(q('[data-ix-w]').value);
      var vol = d.length === 3 ? d[0] * d[1] * d[2] / (R.meter || 500) : 0, c = q('[name=ic_cond]:checked').value, n = 0;
      $$('.ix-it', f).forEach(function (r) { if (r.querySelector('[data-k=name]').value.trim()) n += Math.max(1, num(r.querySelector('[data-k=qty]').value) || 1); });
      var cust = q('[data-ix-cust]'), adr = q('[data-ix-addr]'), sz = q('[data-ix-dims]').value.trim(), p = files.files.length, shop = q('[data-ix-shop]').value.trim();
      return {
        who: !cust.value ? ['bad', 'Find the customer'] : !adr.value ? ['bad', 'No address on file'] : ['ok', opt(cust)],
        weight: !w ? ['bad', 'Put it on the scale'] : vol > w ? ['warn', w.toFixed(1) + unit + ', charged ' + vol.toFixed(1) + unit + ' for its size'] : ['ok', w.toFixed(1) + unit],
        size: d.length === 3 ? ['ok', d.join(' × ')] : sz ? ['bad', 'Three numbers, like 12 × 8 × 4'] : ['warn', 'Not measured'],
        items: !n ? ['bad', 'Say what is inside'] : ['ok', n + (n === 1 ? ' item' : ' items')],
        shop: !shop ? ['bad', 'Type the store'] : ['ok', shop + (expected && expected.value ? ', ' + (R.currency === 'USD' ? '$' : R.currency + ' ') + expected.value.toFixed(2) + ' declared' : '')],
        cond: c === 'Good' ? ['ok', 'Good'] : ['warn', c + (p ? '' : ', add a photo of it')],
        photo: p ? ['ok', p + (p === 1 ? ' added' : ' added')] : [c === 'Good' ? '' : 'warn', 'None']
      };
    }
    function draw() {
      if (q('[data-ix-details]').hidden) return;
      var s = state(), left = 0;
      Object.keys(s).forEach(function (k) { var r = q('[data-op-c=' + k + ']'); r.className = 'op-cr ' + s[k][0]; r.querySelector('small').textContent = s[k][1]; if (s[k][0] === 'bad') left++; });
      var l = q('[data-op-left]'); l.className = 'sl-pill ' + (left ? 'pending' : 'delivered'); l.textContent = left ? left + ' to do' : 'Ready';
      var key = q('[data-ix-cust]').value + '/' + q('[name=prealert_id]').value;
      if (key !== asked) { asked = key; same(); }
    }
    function same() {
      var box = q('[data-op-same]'), cust = q('[data-ix-cust]').value; expected = null; box.hidden = true; if (!cust) return;
      SL.post('ajax/sl/wh_scan_ajax.php', { op: 'same', customer: cust, prealert: q('[name=prealert_id]').value || 0 }).then(function (j) {
        if (!j.success || cust !== q('[data-ix-cust]').value) return;
        expected = j.expected; var rows = j.rows.filter(function (r) { return !j.expected || r.t !== j.expected.track; });
        box.hidden = !rows.length; var el = box.lastElementChild; el.textContent = '';
        rows.forEach(function (r) { var a = document.createElement('div'), t = document.createElement('span'), b = document.createElement('b'), m = document.createElement('small'), p = document.createElement('span'); a.className = 'lr'; t.className = 'tx'; b.textContent = r.t; b.className = 'mono'; m.textContent = r.s; t.append(b, m); p.className = 'sl-pill ' + (r.in ? 'delivered' : 'pending'); p.textContent = r.in ? 'Received' : 'Expected'; a.append(t, p); el.append(a); });
        draw();
      }).catch(function () {});
    }
    ['input', 'change', 'click'].forEach(function (e) { f.addEventListener(e, function () { setTimeout(draw, 0); }); });
    new MutationObserver(draw).observe(q('[data-ix-details]'), { subtree: true, childList: true, attributes: true, attributeFilter: ['hidden'] });
    files.addEventListener('change', function () {
      var l = Array.prototype.slice.call(files.files), big = l.filter(function (x) { return x.size > 5242880; });
      if (big.length) { SL.toast(big[0].name + ' is larger than 5 MB. Choose a smaller photo.', true); files.value = ''; l = []; }
      var g = q('[data-op-photos]'); $$('img', g).forEach(function (x) { x.parentNode.remove(); }); urls.forEach(URL.revokeObjectURL); urls = [];
      l.slice(0, 7).forEach(function (x) { var s = document.createElement('span'), i = document.createElement('img'); i.alt = 'Photo of the parcel'; urls.push(i.src = URL.createObjectURL(x)); s.append(i); g.insertBefore(s, g.lastElementChild); });
      g.querySelector('label span').textContent = l.length ? 'Change photos' : 'Add photos';
    });
    /* Enter moves on instead of saving: hand scanners press it after every number */
    f.addEventListener('keydown', function (e) { if (e.key === 'Enter' && e.target.matches('.op-det input')) e.preventDefault(); });
    document.addEventListener('submit', function (e) {
      if (e.target !== f) return;
      var s = state(), k = Object.keys(need).filter(function (x) { return s[x][0] === 'bad'; })[0];
      if (k) { e.preventDefault(); e.stopPropagation(); SL.toast(s[k][1], true); var i = q(k === 'who' && q('[data-ix-cust]').value ? '[data-ix-addr]' : need[k]); if (i) { i.scrollIntoView({ block: 'center' }); i.focus({ preventScroll: true }); } return; }
      var c = q('[name=ic_cond]:checked').value, t = note.value.trim();
      q('[name=notes]').value = (c === 'Good' ? t : 'Condition: ' + c.toLowerCase() + (t ? '. ' + t : '')).slice(0, 500);
      skip = !!(e.submitter && e.submitter.hasAttribute('data-e-nolabel')); bay = q('[name=ic_bay]') ? q('[name=ic_bay]').value : '';
    }, true);
    new MutationObserver(function () {
      if (done.hidden) return;
      var m = /id=(\d+)/.exec(done.querySelector('[data-ix-open]').getAttribute('href') || ''), b = bay; bay = '';
      var next = function () { if (skip) { skip = false; SL.toast('Parcel received'); setTimeout(function () { done.querySelector('[data-ix-new]').click(); }, 700); } };
      if (skip) done.style.visibility = 'hidden';
      if (!m || !b) return next();
      SL.post('ajax/sl/warehouse_ajax.php', { op: 'move', module: 'sea', id: m[1], bay: b }).then(function (j) { if (!j.success) { skip = false; done.style.visibility = ''; SL.toast('Saved, but not shelved: ' + (j.message || ''), true); } }).catch(function () { skip = false; done.style.visibility = ''; SL.toast('Saved, but the bay was not stored. Move it from the warehouse page.', true); }).then(next);
    }).observe(done, { attributes: true, attributeFilter: ['hidden'] });
  })();

  /* a weight typed in pounds goes out in kilos: form[data-op-kg="field"] */
  document.addEventListener('formdata', function (e) {
    var n = e.target.getAttribute && e.target.getAttribute('data-op-kg'), v = n && parseFloat(e.formData.get(n));
    if (v) e.formData.set(n, String(Math.round(v / 2.20462262 * 100) / 100));
  });

  /* a search form with choices in it sends itself */
  document.addEventListener('change', function (e) { var f = (e.target.tagName === 'SELECT' || e.target.type === 'date') && e.target.value && e.target.closest('form[data-op-auto]'); if (f) f.requestSubmit(); });

  /* printing: the label of the parcel ticked last (or the first in the list), and one button for all that are ticked */
  (function () {
    var p = document.querySelector('[data-op-pick="print"]'); if (!p) return;
    var fr = p.querySelector('[data-op-frame]'), rec = p.querySelector('[data-op-rec]'), go = p.querySelector('[data-op-go]'), last = null;
    fr.addEventListener('load', function () { try { var s = fr.contentDocument.createElement('style'); s.textContent = 'body>*:not(.sl-page),.sl-page>*:not(.lb){display:none!important}.lb~.lb{display:none!important}.lb{margin:0 auto!important}'; fr.contentDocument.head.appendChild(s); } catch (e) { /* signed out: the frame shows what the server sent */ } });
    function show() {
      var k = p.querySelector('[name=op_kind]:checked'), v = SL.opsChosen(p), one = last && last.isConnected && last.checked ? last : p.querySelector('[data-op-i]:checked') || p.querySelector('[data-op-i]'), r = k && k.value === 'rec';
      fr.hidden = !one || r; rec.hidden = !!one && !r;
      rec.querySelector('b').textContent = one ? 'Receipt of ' + one.dataset.t : 'No parcel to show'; rec.querySelector('span').textContent = one ? one.dataset.s : '';
      if (one && !r) { var u = 'print_label_ship.php?type=' + (one.value.charAt(0) === 'p' ? 'sea' : 'air') + '&id=' + one.value.slice(1) + '&size=' + k.value + '&embed=1'; fr.className = k.value === '12' ? 's' : ''; if (fr.getAttribute('src') !== u) fr.src = u; }
      if (!go) return;
      var set = v.length ? v.slice(0, 100) : one ? [one.value] : [], n = set.length, w = r ? 'receipt' : 'label';
      go.hidden = !n; go.href = (r ? 'print_my_receipts.php?items=' : 'print_my_labels.php?size=' + (k ? k.value : '46') + '&items=') + set.join(',');
      go.querySelector('span').textContent = v.length ? 'Print ' + n + ' ' + w + (n === 1 ? '' : 's') : 'Print this ' + w;
    }
    p.addEventListener('change', function (e) { if (e.target.matches('[data-op-i]')) last = e.target; show(); });
    p.addEventListener('op:pick', show); show();
  })();

  /* dispatch: the ticked jobs (or every waiting one shown) go to one rider, a given job changes hands or goes back */
  (function () {
    var go = document.querySelector('[data-op-givego]'); if (!document.querySelector('.op-board')) return;
    var set = [], job = '';
    var send = function (o) { return SL.post('ajax/sl/rider_ajax.php', o).then(function (j) { if (!j.success) throw new Error(j.message || 'Not saved'); return j; }); };
    var again = function () { SL.sheetClose(); setTimeout(function () { SL.swap(location.href, { stay: true, push: false }); }, 60); };
    var fail = function (x) { SL.toast(x.message || SL.netError, true); };
    function count() { var p = document.querySelector('[data-op-pick="wait"]'), n = p ? SL.opsChosen(p).length : 0, all = p ? p.querySelectorAll('[data-op-i]').length : 0; if (go) { go.hidden = !all; go.textContent = n ? 'Assign ' + n + ' chosen' : 'Assign all ' + all; } }
    document.addEventListener('op:pick', count); document.addEventListener('tb:swap', count);
    if (go) go.addEventListener('click', function () {
      var p = document.querySelector('[data-op-pick="wait"]'); set = SL.opsChosen(p); if (!set.length) set = $$('[data-op-i]', p).map(function (i) { return i.value; });
      SL.sheet('give'); var b = document.querySelector('#op-give [type=submit]'); b.textContent = 'Assign ' + set.length + (set.length === 1 ? ' job' : ' jobs');
    });
    document.addEventListener('click', function (e) {
      var c = e.target.closest('[data-op-job]'), f = document.getElementById('op-regive');
      if (c && f) {
        job = c.dataset.opJob; var s = f.closest('.sd,[role=dialog]'), h = s && s.querySelector('.v2-shh b'), t = s && s.querySelector('[data-j=tel]'); if (h) h.textContent = c.dataset.t;
        s.querySelector('[data-j=href]').href = c.dataset.href; t.href = 'tel:' + c.dataset.tel; t.hidden = !c.dataset.tel;
        $$('[name=driver_id]', f).forEach(function (r) { r.checked = r.value === c.dataset.r; });
      }
      if (e.target.closest('[data-op-back]') && job) send({ op: 'unassign', id: job }).then(function (j) { SL.toast(j.message); again(); }, fail);
    });
    document.addEventListener('submit', function (e) {
      var f = e.target, r = f.elements.driver_id; if (f.id !== 'op-give' && f.id !== 'op-regive') return; e.preventDefault();
      var b = f.querySelector('[type=submit]'), ids = f.id === 'op-give' ? set : [job], done = 0, last = ''; if (!r.value || b.disabled) return; b.disabled = true;
      ids.reduce(function (p, id) { return p.then(function () { return send({ op: 'assign', id: id, driver_id: r.value }).then(function (j) { done++; last = j.message; }); }); }, Promise.resolve())
        .then(function () { SL.toast(done === 1 ? last : done + ' jobs assigned'); }, function (x) { SL.toast((done ? done + ' assigned, then: ' : '') + (x.message || SL.netError), true); }).then(function () { b.disabled = false; if (done) again(); });
    });
    count();
  })();

  /* street maps: mounted from the JSON inside, again after every swap */
  (function () {
    var maps = [];
    function mount() {
      maps = maps.filter(function (m) { if (document.contains(m.el)) return true; try { m.map.destroy(); } catch (e) { /* gone */ } return false; });
      $$('[data-op-map]').forEach(function (el) {
        if (!window.SLRouteMap || maps.some(function (m) { return m.el === el; })) return;
        var s = el.querySelector('script'), o = {}; if (!s) return; try { o = JSON.parse(s.textContent) || {}; } catch (e) { return; }
        o.onStopClick = function (id) { var r = document.querySelector('[data-op-stop="' + id + '"]'); if (r) { r.scrollIntoView({ block: 'center', behavior: 'smooth' }); r.classList.add('on'); setTimeout(function () { r.classList.remove('on'); }, 1600); } };
        maps.push({ el: el, map: window.SLRouteMap.mount(el, o) });
      });
    }
    document.addEventListener('click', function (e) {
      var b = e.target.closest('[data-op-zoom]'); if (!b) return; var el = b.closest('.op-map').querySelector('[data-op-map]'), k = b.getAttribute('data-op-zoom');
      if (k === 'fit') maps.forEach(function (m) { if (m.el === el) m.map.update({}); }); else { var z = el.querySelector('.leaflet-control-zoom-' + k); if (z) z.click(); }
    });
    document.addEventListener('tb:swap', mount); window.addEventListener('load', mount); if (document.readyState !== 'loading') mount();
  })();

  /* routes: the server may answer "blocked" with a reason; the same form then offers to do it anyway */
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-op-unit]'); if (!b) return; var f = null, box = null;
    $$('form[data-op-try]').some(function (x) { var i = x.querySelector('[name=op]'); if (i.value === (b.dataset.sheet === 'dlgoff' ? 'remove_stop' : 'move')) { f = x; return true; } return false; }); if (!f) return;
    (f.elements.stop_id || f.elements.request_id).value = b.dataset.opUnit; f.querySelectorAll('input[type=radio]').forEach(function (r) { r.checked = false; });
    var th = f.querySelector('[data-op-tohold]'); if (th) th.hidden = !b.dataset.in; box = f.closest('[role=dialog]') || f.parentNode.parentNode; var h = box && box.querySelector('.v2-shh b'); if (h) h.textContent = b.dataset.t; clear(f);
  });
  function clear(f) { var n = f.querySelector('.op-any'); if (n) n.remove(); var x = f.querySelector('[name=force]'); if (x) x.remove(); }
  document.addEventListener('submit', function (e) {
    var f = e.target; if (!f.matches('form[data-op-try]')) return; e.preventDefault(); if (f.dataset.busy) return; f.dataset.busy = '1';
    var d = new FormData(f), t = document.querySelector('meta[name=csrf-token]'), hd = { 'X-Requested-With': 'fetch' }; if (t) hd['X-CSRF-TOKEN'] = t.content;
    fetch(f.getAttribute('action'), { method: 'POST', credentials: 'same-origin', headers: hd, body: d }).then(function (r) { return r.json(); }).then(function (j) {
      clear(f);
      if (j.success) { SL.toast(j.message || 'Saved'); SL.sheetClose(); setTimeout(function () { location.reload(); }, 500); return; }
      if (j.blocked) {
        var n = document.createElement('div'); n.className = 'op-any note bad'; var s = document.createElement('span'); s.textContent = j.message || 'It does not fit.'; var b = document.createElement('button'); b.type = 'button'; b.className = 'tbtn'; b.textContent = 'Do it anyway';
        b.addEventListener('click', function () { var x = document.createElement('input'); x.type = 'hidden'; x.name = 'force'; x.value = '1'; f.appendChild(x); f.requestSubmit(); }); n.appendChild(s); n.appendChild(b); f.appendChild(n); n.scrollIntoView({ block: 'nearest' }); return;
      }
      SL.toast(j.message || 'Not saved', true);
    }).catch(function () { SL.toast(SL.netError, true); }).then(function () { delete f.dataset.busy; });
  });

  /* offers: chips and search hide rows (a hidden customer is never sent to); a message goes out, so ask once */
  (function () {
    var f = document.querySelector('[data-op-offer]'); if (!f) return; var k = 'all', q = '', b = f.querySelector('[data-op-send]');
    function label() { var n = SL.opsChosen(f).length, c = f.querySelectorAll('[data-op-ch]:checked').length; b.disabled = !n || !c || n > 200; b.textContent = !n ? 'Choose customers' : !c ? 'Choose a way to send' : n > 200 ? 'Choose 200 or fewer' : 'Send to ' + n + (n === 1 ? ' customer' : ' customers'); }
    function show() { var n = 0; $$('[data-k]', f).forEach(function (r) { var on = (' ' + r.dataset.k + ' ').indexOf(' ' + k + ' ') >= 0 && r.dataset.t.indexOf(q) >= 0; r.hidden = !on; if (on) n++; else r.querySelector('input').checked = false; }); f.querySelector('[data-op-none]').hidden = n > 0; draw(f); }
    f.addEventListener('click', function (e) { var c = e.target.closest('[data-op-show]'); if (!c) return; k = c.dataset.opShow; $$('[data-op-show]', f).forEach(function (x) { x.classList.toggle('on', x === c); x.setAttribute('aria-pressed', String(x === c)); }); show(); });
    f.querySelector('[data-op-find]').addEventListener('input', function () { q = this.value.trim().toLowerCase(); show(); });
    f.querySelector('[data-op-find]').addEventListener('keydown', function (e) { if (e.key === 'Enter') e.preventDefault(); });
    f.addEventListener('op:pick', label); f.addEventListener('change', label); label();
    var sure = false;
    f.addEventListener('submit', function (e) {
      if (sure) { sure = false; return; }
      e.preventDefault(); e.stopImmediatePropagation();
      SL.ask(b.textContent + '? They get the message now.', b.textContent).then(function (yes) { if (yes) { sure = true; f.requestSubmit(); } });
    });
  })();
  /* find in the list that is on the screen */
  document.addEventListener('input', function (e) {
    if (!e.target.matches('[data-op-look]')) return; var p = e.target.closest('.pn'), q = e.target.value.trim().toLowerCase(), n = 0;
    $$('[data-t]', p).forEach(function (r) { r.hidden = r.dataset.t.indexOf(q) < 0; if (!r.hidden) n++; }); p.querySelector('[data-op-none]').hidden = n > 0;
  });
  /* a new problem: pieces for a partial load, names for a hand-over */
  document.addEventListener('change', function (e) {
    if (!e.target.matches('[data-op-ptype]')) return;
    $$('[data-op-for]', e.target.form).forEach(function (b) { b.hidden = b.dataset.opFor !== e.target.value; $$('input', b).forEach(function (i) { i.required = !b.hidden; if (b.hidden) i.value = ''; }); });
  });
})();
