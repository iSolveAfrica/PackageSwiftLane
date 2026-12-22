/* Money and weight forms on a phone: views/sl/phone/ShipmentForm.php, NewPackage.php and ConsolidationEdit.php.
   Saving stays with the web scripts and endpoints (shipment_form.js and ops_forms.js, or data-sl-form); this file adds the
   customer sheet, the numbered item cards, deleting a file, opening the part that holds a mistake, and the estimate. The estimate
   repeats the arithmetic of the endpoint that saves the form. */
(function () {
  'use strict';
  var f = document.querySelector('form.r2-form'); if (!f) return;
  var SL = window.SL || {};
  function $(s) { return f.querySelector(s); }
  function all(s, r) { return Array.prototype.slice.call((r || f).querySelectorAll(s)); }
  function num(v) { v = parseFloat(String(v == null ? '' : v).replace(/[^0-9.\-]/g, '')); return isFinite(v) ? v : 0; }
  function r2(v) { return Math.round((v + Number.EPSILON) * 100) / 100; }
  function set(k, v) { all('[data-r2="' + k + '"]').forEach(function (e) { e.textContent = v; }); }
  function show(k, on) { var e = $('[data-r2-row="' + k + '"]'); if (e) e.hidden = !on; }
  function get(url, q) { return fetch(url + '?' + new URLSearchParams(q), { credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } }).then(function (r) { if (!r.ok) throw 0; return r.json(); }); }

  /* Fields named r2_... belong to a card, not to the save: they are named only so leaving the page counts them as changes. */
  f.addEventListener('formdata', function (e) { Array.from(e.formData.keys()).forEach(function (k) { if (k.indexOf('r2_') === 0) e.formData.delete(k); });
    /* The endpoints look at the first file only to see if any came: an unused photo or file field must not go first and hide the rest. */
    new Set(all('input[type="file"]').map(function (i) { return i.name; })).forEach(function (n) { var got = e.formData.getAll(n).filter(function (x) { return x && x.name; }); e.formData.delete(n); got.forEach(function (x) { e.formData.append(n, x); }); });
  });

  /* ---- choose the customer ---- */
  var q = document.querySelector('[data-r2-q]'), found = document.querySelector('[data-r2-found]'), who = $('[name="sender_id"]'), wait, last = 0;
  function say(t) { var p = document.createElement('p'); p.className = 'mx-note r2-pad'; p.textContent = t; found.replaceChildren(p); }
  function choose(id, name) {
    who.replaceChildren(new Option(name, id, true, true));
    $('[data-r2-name]').textContent = name;
    who.dispatchEvent(new Event('change', { bubbles: true }));
  }
  if (q && who) q.addEventListener('input', function () {
    clearTimeout(wait); var t = q.value.trim(), my = ++last; if (t.length < 2) { found.replaceChildren(); return; }
    wait = setTimeout(function () {
      get('ajax/select2_sender.php', { q: t }).then(function (j) {
        if (my !== last) return;
        if (!Array.isArray(j) || !j.length) { say('No customer matches.'); return; }
        found.replaceChildren();
        j.slice(0, 25).forEach(function (c) {
          var b = document.createElement('button'), s = document.createElement('span'), n = document.createElement('b');
          b.type = 'button'; b.className = 'mx-row'; b.setAttribute('data-sheet-close', ''); s.className = 'mx-rm'; var bits = String(c.text).split(' · '), sub = document.createElement('small'); n.textContent = bits.shift(); sub.textContent = bits.join(' · '); s.append(n); if (bits.length) s.append(sub); b.append(s);
          b.addEventListener('click', function () { choose(c.id, c.text); }); found.append(b);
        });
        if (j.length > 25) { var p = document.createElement('p'); p.className = 'mx-note r2-pad'; p.textContent = 'More customers match. Type more of the name.'; found.append(p); }
      }).catch(function () { if (my === last) say('Could not search. Check the connection and type again.'); });
    }, 250);
  });

  /* ---- delete a file that is already saved: only its row goes, so nothing typed is lost ---- */
  var del = '';
  document.addEventListener('v2:open', function (e) {
    var from = e.detail && e.detail.from; if (e.target.id !== 'sheet-r2-del' || !from) return;
    e.target.querySelector('[data-r2-delname]').textContent = from.getAttribute('data-name');
    del = from.getAttribute('data-id');
  });
  /* These endpoints answer with a page fragment that SL.post reads as a failure even when the file is gone, so its words decide. */
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-r2-delgo]'), id = del; if (!b || !id || b.disabled) return; b.disabled = true; b.classList.add('loading');
    SL.post(b.getAttribute('data-r2-delgo'), { id: id }).then(function (j) {
      if (j.success !== true && (j.message || '').indexOf(b.getAttribute('data-ok').trim()) !== 0) { SL.toast(j.message || 'Not deleted', true); return; }
      var row = $('[data-r2-frow="' + id + '"]'), box = row && row.parentNode; if (row) row.remove(); if (box && !box.children.length) box.remove();
      SL.toast('File deleted'); if (SL.sheetClose) SL.sheetClose();
    }).catch(function (x) { SL.toast(x.message || 'Could not reach the server. Try again.', true); }).finally(function () { b.disabled = false; b.classList.remove('loading'); });
  });

  /* ---- the question before leaving (discard.js): start from the form as the page filled it, and count changes again after a refused save ---- */
  function told(ok) { f.dispatchEvent(new CustomEvent('sl:done', { detail: { success: ok } })); }
  var first = function () { ['pointerdown', 'keydown'].forEach(function (n) { f.removeEventListener(n, first, true); }); told(true); };
  ['pointerdown', 'keydown'].forEach(function (n) { f.addEventListener(n, first, true); });
  f.addEventListener('submit', function () { var b = $('[type="submit"]'), t = setInterval(function () { if (b.disabled) return; clearInterval(t); if (!f.hasAttribute('data-sl-form')) told(false); }, 250); });

  /* ---- a mistake inside a closed part: open it, and bring the first one into view ---- */
  f.addEventListener('click', function (e) { /* the address cannot be chosen before the customer, so ask for the customer first */
    if (!who || who.value || !e.target.closest('[type="submit"]')) return; e.preventDefault(); var w = $('.r2-who'); w.classList.add('is-invalid'); w.closest('.mx-f').scrollIntoView({ block: 'center' }); SL.toast('Choose a customer', true);
  });
  f.addEventListener('invalid', function (e) { var d = e.target.closest('details:not([open])'); if (d) d.open = true; }, true);
  var seen;
  new MutationObserver(function (list) {
    if (!list.some(function (m) { return m.target.classList.contains('is-invalid'); })) return;
    clearTimeout(seen); seen = setTimeout(function () {
      var bad = all('.is-invalid'); bad.forEach(function (x) { var d = x.closest('details:not([open])'); if (d) d.open = true; });
      if (!bad[0]) return; var at = bad[0].name === 'sender_id' ? $('.r2-who') : bad[0]; at.classList.add('is-invalid');
      (at.closest('.mx-f') || at).scrollIntoView({ block: 'center' });
    }, 60);
  }).observe(f, { subtree: true, attributes: true, attributeFilter: ['class'] });
  f.addEventListener('change', function (e) { var x = e.target; if (x.name === 'sender_id' && $('.r2-who')) $('.r2-who').classList.remove('is-invalid'); if (x.classList.contains('is-invalid')) x.classList.remove('is-invalid'); });

  /* ==== shipments and packages (shipment_form.js keeps the packages field up to date first) ==== */
  var list = $('[data-sf-items]');
  if (list) {
    var R = JSON.parse(f.getAttribute('data-rates') || '{}'), edit = f.getAttribute('data-mode') === 'edit';
    var cash = function (v) { return (R.currency === 'USD' ? '$' : R.currency + ' ') + r2(v).toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ','); };
    var names = function () { all('[data-sf-item]').forEach(function (x, i) { x.querySelector('[data-r2-n]').textContent = 'Item ' + (i + 1); x.querySelector('[data-sf-rm]').setAttribute('aria-label', 'Remove item ' + (i + 1)); }); };
    var money = function () {
      var p = []; try { p = JSON.parse($('[data-sf-packages]').value) || []; } catch (e) {}
      var price = num($('[name="price_lb"]').value), w = 0, vol = 0, freight = 0, decl = 0, fixed = 0, groups = {};
      p.forEach(function (i) {
        if (edit) { /* ajax/courier/edit_courier_ajax.php: by the piece, items priced together count once */
          decl += i.declared_value * i.qty; fixed += num(i.fixed_value) * i.qty;
          var n = i.qty; if (i.weight_group) { if (groups[i.weight_group]) return; groups[i.weight_group] = n = 1; }
          freight += (i.use_custom_price ? i.custom_price : i.weight * price) * n; w += i.weight * n; return;
        } /* the accept, pickup, package and pre-alert endpoints: one weight per row, or its volume when that is more */
        w += i.weight; vol += num(i.length) * num(i.width) * num(i.height) / (R.meter || 1); decl += num(i.declared_value); fixed += num(i.fixed_value);
      });
      if (!edit) { w = Math.max(w, vol); freight = w * price; }
      freight = edit ? r2(freight) : freight;
      var dv = num($('[name="discount_value"]').value), disc = $('[name="discount_type"]').value === 'amount' && edit ? dv : freight * dv / 100;
      if (edit && (disc > freight || dv < 0)) disc = 0;
      var insured = num($('[name="insured_value"]').value), ins = insured > 0 ? (R.insurance_mode === 'fixed' ? Math.max(0, num(R.insurance_fixed)) : insured * num(R.insurance) / 100) : 0;
      var re = num($('[name="reexpedicion_value"]').value);
      set('w', r2(w).toFixed(2) + ' ' + R.weight); set('freight', cash(freight)); set('disc', '-' + cash(disc)); set('ins', cash(ins)); set('fixed', cash(fixed)); set('re', cash(re)); set('decl', cash(decl)); set('total', cash(freight - disc + ins + fixed + re));
      show('disc', disc > 0); show('fixed', fixed > 0); show('re', re !== 0);
    };
    f.addEventListener('input', money); f.addEventListener('change', money);
    f.addEventListener('click', function (e) { if (e.target.closest('[data-sf-add],[data-sf-rm],[data-sf-dtype]')) { names(); money(); } });
    names(); money();
  }

  /* ==== a new sea package ==== */
  var boxes = $('[data-np-list]');
  if (boxes) {
    var C = JSON.parse(f.getAttribute('data-cfg')), tpl = $('[data-np-tpl]'), addr = $('[name="sender_address_id"]');
    var usd = function (n) { return C.sym + r2(n).toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ','); };
    var rows = function () { return all('[data-np-row]', boxes); };
    var calc = function () {
      var w = 0, vw = 0, decl = 0, out = [], one = rows().length === 1;
      rows().forEach(function (r, i) {
        var v = function (k) { return num(r.querySelector('[data-k="' + k + '"]').value); }, l = v('length'), wd = v('width'), h = v('height'), vol = l * wd * h / C.meter;
        r.querySelector('[data-np-n]').textContent = 'Box ' + (i + 1); var rm = r.querySelector('[data-np-rm]'); rm.setAttribute('aria-label', 'Remove box ' + (i + 1)); rm.hidden = one;
        r.querySelector('[data-np-vol]').textContent = vol > 0 ? 'Weight by size: ' + vol.toFixed(1) + ' ' + C.unit : 'Size is optional. It counts when it weighs more than the scale.';
        w += v('weight'); vw += vol; decl += v('declared_value');
        out.push({ qty: v('qty') || 1, description: r.querySelector('[data-k="description"]').value, length: l, width: wd, height: h, weight: v('weight'), declared_value: v('declared_value'), fixed_value: 0 });
      });
      $('[name="packages"]').value = JSON.stringify(out);
      var freight = Math.max(w, vw) * C.rate, disc = freight * Math.max(0, Math.min(100, num($('[name="discount_value"]').value))) / 100;
      var ins = decl > 0 ? (C.insMode === 'fixed' ? Math.max(0, C.insFixed) : decl * C.ins / 100) : 0;
      set('w', w.toFixed(1) + ' ' + C.unit); set('vw', vw.toFixed(1) + ' ' + C.unit); set('freight', usd(freight)); set('disc', '-' + usd(disc)); set('ins', usd(ins)); set('total', usd(freight - disc + ins)); show('disc', disc > 0);
    };
    var add = function (focus) { boxes.append(tpl.content.cloneNode(true)); calc(); if (focus) rows().pop().querySelector('[data-k="description"]').focus(); };
    $('[data-np-add]').addEventListener('click', function () { add(true); });
    boxes.addEventListener('click', function (e) { var b = e.target.closest('[data-np-rm]'); if (b && rows().length > 1) { b.closest('[data-np-row]').remove(); calc(); } });
    f.addEventListener('input', calc);
    var homes = function () {
      var id = who.value; addr.replaceChildren(new Option(id ? 'Loading' : 'Choose the customer first', '')); if (!id) return;
      SL.get('ajax/sl/package_ajax.php', { op: 'addresses', id: id }).then(function (j) {
        if (who.value !== id) return; var a = j.addresses || [];
        addr.replaceChildren.apply(addr, a.length ? a.map(function (x) { return new Option(x.label, x.id); }) : [new Option('This customer has no address on file', '')]);
      }).catch(function () { if (who.value === id) addr.replaceChildren(new Option('Could not load the addresses', '')); });
    };
    who.addEventListener('change', homes);
    /* an open pre-alert with the number being typed */
    var trk = $('[name="tracking_purchase"]'), hint = $('[data-np-hint]'), tm;
    if (hint) trk.addEventListener('input', function () {
      clearTimeout(tm); var t = trk.value.replace(/\s+/g, ''); if (t.length < 4) { hint.replaceChildren(); return; }
      tm = setTimeout(function () {
        SL.get('ajax/sl/package_intake_ajax.php', { op: 'suggest', tracking: t }).then(function (j) {
          if (trk.value.replace(/\s+/g, '') !== t) return; var it = j.items || [];
          if (!it.length) { var p = document.createElement('p'); p.className = 'mx-note'; p.textContent = 'No open pre-alert has this number. Fill the package in by hand.'; hint.replaceChildren(p); return; }
          hint.replaceChildren.apply(hint, it.map(function (x) {
            var a = document.createElement('a'), s = document.createElement('span'), b = document.createElement('b'), m = document.createElement('small'), g = document.createElement('i');
            a.className = 'mx-row'; a.href = 'customer_packages_add.php?prealert_id=' + encodeURIComponent(x.id); s.className = 'mx-rm'; b.textContent = 'Use the pre-alert of ' + x.customer;
            m.textContent = [x.tracking, x.locker, x.shop, x.what, x.price].filter(Boolean).join(' · '); g.className = 'ic ic-sm mx-ch i-right'; g.setAttribute('aria-hidden', 'true'); s.append(b, m); a.append(s, g); return a;
          }));
        }).catch(function () { hint.replaceChildren(); });
      }, 300);
    });
    add(false); if (who.value) homes();
  }

  /* ==== an existing consolidation ==== */
  var packs = $('[data-ce-rows]');
  if (packs) {
    var meter = num(f.getAttribute('data-meter')), unit = f.getAttribute('data-unit'), out = null, more = $('[data-ce-more]'), none = $('[data-ce-none]'), cq = $('[data-ce-q]'), FIRST = 25, open = false;
    var val = function (r, n) { return num(r.querySelector('[name="' + n + '[]"]').value); };
    var draw = function () {
      var r = all('[data-ce-row]', packs), t = cq ? cq.value.trim().toLowerCase() : '', w = 0, n = 0;
      r.forEach(function (x) {
        w += val(x, 'weight'); x.querySelector('[data-ce-w]').textContent = val(x, 'weight') + ' ' + unit;
        var hit = !t || x.querySelector('summary').textContent.toLowerCase().indexOf(t) >= 0; if (hit) n++; x.hidden = !hit || (!open && !t && n > FIRST);
      });
      $('[data-ce-total]').value = r.length; $('[data-ce-inside]').value = r.length; set('count', r.length + (r.length === 1 ? ' package' : ' packages')); set('w', r2(w) + ' ' + unit);
      if (more) more.hidden = open || !!t || r.length <= FIRST; if (none) none.hidden = n > 0; if (none) none.textContent = r.length ? 'No package matches.' : 'No packages are left. Add some from the consolidation.';
    };
    if (cq) cq.addEventListener('input', draw);
    if (more) more.addEventListener('click', function () { open = true; draw(); });
    f.addEventListener('input', function (e) {
      if (e.target.matches('[data-ce-dim]') && meter) { var r = e.target.closest('[data-ce-row]'); r.querySelector('[name="weight_vol[]"]').value = (val(r, 'length') * val(r, 'width') * val(r, 'height') / meter).toFixed(2); }
      if (e.target !== cq) draw();
    });
    document.addEventListener('v2:open', function (e) { var b = e.detail && e.detail.from; if (e.target.id !== 'sheet-ce-out' || !b) return; out = b.closest('[data-ce-row]'); e.target.querySelector('[data-ce-outname]').textContent = b.getAttribute('data-name'); });
    document.addEventListener('click', function (e) { if (!e.target.closest('[data-ce-outgo]') || !out) return; out.remove(); out = null; draw(); if (SL.sheetClose) SL.sheetClose(); if (SL.toast) SL.toast('Taken out when you save'); });
    /* PHP drops fields over its limit, and the handler would then empty the last packages: refuse before that can happen */
    f.addEventListener('submit', function (e) {
      var max = +f.getAttribute('data-max'), got = Array.from(new FormData(f).keys()).length + 2; if (!max || got <= max) return;
      e.preventDefault(); e.stopImmediatePropagation(); SL.toast('This consolidation has too many packages to save in one go. Nothing was saved. Ask the system administrator to raise the form limit.', true);
    });
    draw();
  }
})();
