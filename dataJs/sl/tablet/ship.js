/* Tablet screens of the section Shipments. Each part starts only where its markup is. */
(function () {
  'use strict';
  var SL = window.SL || {};
  /* ---- the Atlantic map: a pin or a row chooses what the line and the footer tell about ---- */
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-ts-pick]'); if (!b) return;
    var id = b.getAttribute('data-ts-pick');
    document.querySelectorAll('[data-ts-pick]').forEach(function (x) {
      var on = x.getAttribute('data-ts-pick') === id;
      if (x.classList.contains('pinn')) x.classList.toggle('gd', on); else x.classList.toggle('on', on);
      x.setAttribute('aria-pressed', String(on));
    });
    document.querySelectorAll('.ts-arc').forEach(function (x) { var on = x.getAttribute('data-m') === id; x.classList.toggle('on', on); if (on) x.parentNode.appendChild(x); });
    document.querySelectorAll('[data-ts-of]').forEach(function (x) { x.hidden = x.getAttribute('data-ts-of') !== id; });
  });

  /* ---- Track: the next update of one parcel, or of several of the same customer ---- */
  function upd(f) { return f.elements.status_courier || f.elements.status; }
  function quick(f) { f.querySelectorAll('[data-ts-st]').forEach(function (b) { var on = b.getAttribute('data-ts-st') === upd(f).value; b.classList.toggle('on', on); b.setAttribute('aria-pressed', String(on)); }); }
  function several(f) {
    var add = Array.prototype.slice.call(f.querySelectorAll('[data-ts-add][aria-pressed=true]')), many = add.length > 0, go = f.querySelector('[data-ts-go]'), gated = (f.elements.ids.getAttribute('data-gated') || '').split(',');
    f.elements.ids.value = [f.elements.shipment_id.value].concat(add.map(function (b) { return b.getAttribute('data-ts-add'); })).join(',');
    f.setAttribute('action', many ? 'ajax/sl/shipment_action_ajax.php' : 'ajax/courier/add_courier_tracking.php');
    f.elements.op.disabled = !many; f.elements.op.value = many ? 'status_bulk' : '';
    f.querySelectorAll('[data-ts-one]').forEach(function (b) { b.hidden = many; b.querySelectorAll('input,select').forEach(function (i) { i.disabled = many; }); });
    Array.prototype.forEach.call(upd(f).options, function (o) { o.disabled = many && gated.indexOf(o.value) > -1; });
    go.textContent = 'Update ' + (many ? add.length + 1 + ' parcels' : go.getAttribute('data-ts-go'));
  }
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-ts-st],[data-ts-add],[data-ts-sw]'); if (!b) return;
    var f = b.closest('form'), y = b.getAttribute('aria-pressed') !== 'true';
    if (b.hasAttribute('data-ts-st')) { upd(f).value = b.getAttribute('data-ts-st'); quick(f); }
    else if (b.hasAttribute('data-ts-add')) { b.setAttribute('aria-pressed', String(y)); b.classList.toggle('on', y); several(f); }
    else { var on = b.classList.toggle('on'); b.setAttribute('aria-checked', String(on)); f.elements[b.getAttribute('data-ts-sw')].value = on ? '1' : '0'; }
  });
  document.addEventListener('change', function (e) { var f = e.target.closest('[data-ts-upd]'); if (f && e.target === upd(f)) quick(f); });
  document.addEventListener('sl:done', function (e) {
    var j = e.detail || {}; if (!e.target.matches || !e.target.matches('[data-ts-upd]')) return;
    if (j.success) { if (!j.message) SL.toast('Tracking updated'); SL.swap(location.href, { stay: true }); }
    else if (j.errors) { var m = Object.keys(j.errors).map(function (k) { return j.errors[k]; }).join(' '); if (m) SL.toast(m, true); }
  });

  /* ---- choose several rows: [data-pk] in a list part, the numbers go to every [data-pick-ids] ---- */
  function picking(list) { return list && list.classList.contains('pking'); }
  function count(list) {
    var ids = Array.prototype.map.call(list.querySelectorAll('.pkd'), function (r) { return r.getAttribute('data-pk'); });
    list.querySelector('[data-pk-n]').textContent = ids.length + ' chosen'; list.querySelector('[data-pk-go]').disabled = !ids.length;
    document.querySelectorAll('[data-pick-ids]').forEach(function (i) { i.value = ids.join(','); });
  }
  document.addEventListener('click', function (e) {
    var list = e.target.closest('[data-tb-part=list]'); if (!list) return;
    var on = e.target.closest('[data-pk-start]'), off = e.target.closest('[data-pk-stop]');
    if (on || off) {
      list.classList.toggle('pking', !!on); list.querySelector('[data-pk-bar]').hidden = !on; list.querySelectorAll('.pkd').forEach(function (r) { r.classList.remove('pkd'); });
      list.querySelectorAll('[data-pk]').forEach(function (r) { if (on) r.setAttribute('aria-pressed', 'false'); else r.removeAttribute('aria-pressed'); });
      list.querySelector('[data-pk-start]').hidden = !!on; count(list); return;
    }
    var r = e.target.closest('.lr'); if (!r || !picking(list)) return;
    e.preventDefault(); e.stopImmediatePropagation();
    if (r.hasAttribute('data-pk')) { r.setAttribute('aria-pressed', String(r.classList.toggle('pkd'))); count(list); }
  }, true);

  /* ---- forms beside a list: the name of the chosen file, and the list again after saving ---- */
  document.addEventListener('change', function (e) { if (e.target.type !== 'file') return; var f = e.target.form, l = f && f.querySelector('[data-ts-file]'); if (l && e.target.files.length) l.textContent = e.target.files[0].name; });
  document.addEventListener('sl:done', function (e) { if (e.target.matches && e.target.matches('[data-ts-pre]') && e.detail && e.detail.success) SL.swap(location.href, { stay: true }); });

  /* ---- the chosen filter is in view ---- */
  function chips() { document.querySelectorAll('.tl .chips .on').forEach(function (a) { var b = a.parentNode; if (a.offsetLeft + a.offsetWidth > b.scrollLeft + b.clientWidth || a.offsetLeft < b.scrollLeft) b.scrollLeft = a.offsetLeft - 60; }); }
  chips(); document.addEventListener('tb:swap', chips);

  /* ---- one load: choose boxes, put them on board, give them a place, take them off ---- */
  var plan = document.getElementById('ts-plan');
  if (plan) (function () {
    var add = document.querySelector('[data-lp-add]'), dirty = false, can = !!plan.getAttribute('data-nb-positions'), unit = plan.getAttribute('data-unit');
    var all = function (r, q) { return Array.prototype.slice.call(r.querySelectorAll(q)); };
    var boxes = all(plan, '[data-lp-o]'), bays = all(plan, '[data-lp-bay]'), bar = plan.querySelector('[data-lp-bar2]'), one = plan.querySelector('[data-lp-one]'), at = plan.querySelector('[data-lp-pos]');
    var field = function (b) { return plan.elements['pos[' + b.getAttribute('data-lp-o') + ']']; }, on = function (r, q) { return all(r, q + '[aria-pressed=true]'); };
    function draw() {
      var sum = {}, max = 1, set = 0, now = on(plan, '[data-lp-o]');
      boxes.forEach(function (b) { var m = /^(\d+)-/.exec(field(b).value), k = m ? +m[1] : 0; b.querySelector('[data-lp-at]').textContent = k || ''; if (k) { set++; sum[k] = (sum[k] || 0) + (+b.getAttribute('data-w') || 0); max = Math.max(max, sum[k]); } });
      bays.forEach(function (b) { var v = sum[b.getAttribute('data-lp-bay')] || 0; b.querySelector('i').style.height = v ? Math.max(8, v / max * 70) + '%' : 0; b.querySelector('small').textContent = v ? Math.round(v) : ''; b.setAttribute('aria-label', 'Place ' + b.getAttribute('data-lp-bay') + (v ? ', ' + Math.round(v) + ' ' + unit : ', empty')); });
      document.querySelector('[data-lp-count]').textContent = set + ' of ' + boxes.length + ' placed'; document.querySelector('[data-lp-count]').classList.toggle('up', boxes.length > 0 && set === boxes.length); document.querySelector('[data-lp-bar]').style.width = boxes.length ? set / boxes.length * 100 + '%' : 0;
      if (bays.length) plan.querySelector('.ts-bay').classList.toggle('put', can && now.length > 0);
      bar.hidden = !now.length; if (!now.length) return;
      bar.querySelector('[data-lp-n]').textContent = now.length === 1 ? now[0].querySelector(':scope>small').textContent : now.length + ' chosen';
      if (one) { one.hidden = now.length !== 1; if (now.length === 1 && document.activeElement !== at) at.value = field(now[0]).value; }
      var open = bar.querySelector('[data-lp-open]'); open.hidden = now.length !== 1; open.href = now[0].getAttribute('data-href');
      var off = bar.querySelector('[data-lp-offb]'), ids = now.filter(function (b) { return b.hasAttribute('data-del'); }).map(function (b) { return b.getAttribute('data-lp-o'); });
      if (off) { off.disabled = !ids.length; document.querySelectorAll('[data-lp-off]').forEach(function (i) { i.value = ids.join(','); }); }
    }
    function waiting() {
      var now = on(add, '[data-lp-w]'), a = add.querySelector('[data-lp-all]');
      add.elements.ids.value = now.map(function (b) { return b.getAttribute('data-lp-w'); }).join(',');
      add.querySelector('[data-lp-addbar]').hidden = !now.length; add.querySelector('[data-lp-addn]').textContent = dirty ? 'Save the plan first' : now.length + ' chosen'; add.querySelector('[type=submit]').disabled = dirty;
      if (a) a.textContent = now.length ? 'Choose none' : 'Choose all';
    }
    function changed() { dirty = true; plan.querySelector('[data-nb-posmsg]').textContent = ''; if (add) waiting(); draw(); }
    function put(bay) {
      var used = {}; boxes.forEach(function (b) { if (field(b).value) used[field(b).value] = 1; });
      on(plan, '[data-lp-o]').forEach(function (b) {
        delete used[field(b).value];
        for (var n = 0; n < 200; n++) { var v = n < 40 ? bay + '-' + (n % 4 + 1) + '-' + (Math.floor(n / 4) + 1) : bay + '-' + ((n - 40) % 16 + 5) + '-' + (Math.floor((n - 40) / 16) + 1); if (!used[v]) { used[v] = 1; field(b).value = v; break; } }
        b.setAttribute('aria-pressed', 'false');
      });
      changed();
    }
    document.addEventListener('click', function (e) {
      var b = e.target.closest('[data-lp-w],[data-lp-o],[data-lp-bay],[data-lp-all]'); if (!b) return;
      if (b.hasAttribute('data-lp-all')) { var none = !on(add, '[data-lp-w]').length; all(add, '[data-lp-w]').forEach(function (x) { x.setAttribute('aria-pressed', String(none && !x.hidden)); }); waiting(); return; }
      if (b.hasAttribute('data-lp-bay')) {
        if (can && on(plan, '[data-lp-o]').length) { put(b.getAttribute('data-lp-bay')); return; }
        var show = !b.classList.contains('on'), k = b.getAttribute('data-lp-bay'); bays.forEach(function (x) { x.classList.toggle('on', show && x === b); });
        boxes.forEach(function (x) { x.hidden = show && field(x).value.split('-')[0] !== k; }); return;
      }
      b.setAttribute('aria-pressed', String(b.getAttribute('aria-pressed') !== 'true')); if (b.hasAttribute('data-lp-w')) waiting(); else draw();
    });
    if (at) at.addEventListener('input', function () { var b = on(plan, '[data-lp-o]')[0]; if (b && (at.value === '' || at.checkValidity())) { field(b).value = at.value; changed(); } });
    if (at) at.addEventListener('keydown', function (e) { if (e.key === 'Enter') e.preventDefault(); });
    draw();
  })();

  /* ---- documents: a paper beside the list is shown without the menu of the web page around it ---- */
  document.addEventListener('load', function (e) {
    var f = e.target; if (!f.matches || !f.matches('.ts-dv iframe')) return;
    f.classList.remove('wait'); // a paper that is not a page of the app (or no longer exists) is shown too
    try { var st = f.contentDocument.createElement('style'); st.textContent = '.sl-mobile-nav,.sl-app-tools{display:none!important}body{padding-bottom:0!important}'; f.contentDocument.head.appendChild(st); } catch (x) {}
  }, true);

  /* ---- new shipment: a tap on a recent customer; the box grows with the weight ---- */
  var ns = document.getElementById('ns-form');
  if (ns) (function () {
    var near = ns.querySelector('[data-ts-near]'), res = ns.querySelector('[data-ns-results]'), find = ns.querySelector('[data-ns-find]'), box = ns.querySelector('[data-ts-box]'), w = ns.querySelector('[data-q=w]'), one = false;
    if (near) {
      near.addEventListener('click', function (e) { var b = e.target.closest('[data-ts-who]'); if (!b) return; one = true; find.value = b.getAttribute('data-ts-who'); ns.querySelector('[data-ns-findbtn]').click(); });
      new MutationObserver(function () { near.hidden = !res.hidden; if (!one || res.hidden) return; one = false; var r = res.querySelectorAll('.ns-person-btn'); if (r.length === 1) r[0].click(); }).observe(res, { attributes: true, childList: true });
      find.addEventListener('input', function () { one = false; if (!find.value) { res.hidden = true; near.hidden = false; } });
    }
    if (box && w) { var size = function () { var v = parseFloat(w.textContent) || 0; box.style.transform = 'scale(' + (v ? Math.min(1, .55 + Math.sqrt(v) / 14) : .7).toFixed(2) + ')'; }; new MutationObserver(size).observe(w, { childList: true, characterData: true, subtree: true }); size(); }
  })();

  /* ---- add many: which rows are ready; rows pasted from a spreadsheet (number, contents, weight) ---- */
  var ba = document.getElementById('ba-f');
  if (ba) (function () {
    var list = ba.querySelector('[data-ba-list]'), KEYS = ['tracking', 'description', 'weight'];
    function rows() { return Array.prototype.slice.call(list.querySelectorAll('[data-ba-row]')); }
    function cell(r, k) { return r.querySelector('[data-k="' + k + '"]'); }
    function weigh(v) { return parseFloat(String(v).replace(',', '.')) || 0; }
    function draw() {
      var seen = {}, ok = 0, r = rows();
      r.forEach(function (x, i) {
        var t = cell(x, 'tracking').value.trim().toUpperCase(), d = cell(x, 'description').value.trim(), w = cell(x, 'weight').value.trim(), why = '', at = '', here = x.contains(document.activeElement);
        if (t && seen[t]) { why = 'Same number as row ' + seen[t]; at = 'tracking'; }
        else if (w && !(weigh(w) > 0)) { why = 'The weight is not a number'; at = 'weight'; }
        else if ((t || d || w) && !here) { if (!t) { why = 'Add the carrier number'; at = 'tracking'; } else if (!d) { why = 'Add what is in it'; at = 'description'; } else if (!w) { why = 'Add the weight'; at = 'weight'; } }
        if (t && !seen[t]) seen[t] = i + 1;
        if (!why && t && d && w) ok++;
        KEYS.forEach(function (k) { cell(x, k).classList.toggle('bad', at === k); });
        x.classList.toggle('bad', !!why); var m = x.querySelector('em'); if (m.textContent !== why) m.textContent = why;
      });
      ba.querySelector('[data-ts-ok]').textContent = ok; ba.querySelector('[data-ts-of]').textContent = 'of ' + r.length + ' ready'; ba.querySelector('[data-ts-okbar]').style.width = (r.length ? ok / r.length * 100 : 0) + '%';
    }
    ba.addEventListener('input', draw); list.addEventListener('focusout', function () { setTimeout(draw, 0); }); new MutationObserver(draw).observe(list, { childList: true });
    list.addEventListener('keydown', function (e) {
      if (e.key !== 'Enter' || !e.target.matches('input')) return; e.preventDefault();
      var all = Array.prototype.slice.call(list.querySelectorAll('input')), n = all[all.indexOf(e.target) + 1]; if (n) n.focus(); else ba.querySelector('[data-ba-add]').click();
    });
    list.addEventListener('click', function (e) { if (e.target === list) ba.querySelector('[data-ba-add]').click(); });
    list.addEventListener('paste', function (e) {
      var t = (e.clipboardData || window.clipboardData).getData('text'); if (!/[\t\n]/.test(t.trim())) return; e.preventDefault();
      var lines = t.replace(/\r/g, '').split('\n').filter(function (l) { return l.trim(); }).slice(0, 200), start = rows().indexOf(e.target.closest('[data-ba-row]')), col = KEYS.indexOf(e.target.getAttribute('data-k'));
      lines.forEach(function (l, i) { while (rows().length <= start + i) ba.querySelector('[data-ba-add]').click(); var r = rows()[start + i]; l.split('\t').forEach(function (v, c) { if (KEYS[col + c]) cell(r, KEYS[col + c]).value = v.trim(); }); });
      e.target.blur(); ba.dispatchEvent(new Event('input', { bubbles: true })); if (window.SL) SL.toast(lines.length + (lines.length === 1 ? ' row' : ' rows') + ' filled in');
    });
    draw();
  })();

  /* ---- scan: what was looked up on this device since the app was opened ---- */
  var sc = document.querySelector('[data-ts-scans]');
  if (sc) (function () {
    var main = document.querySelector('main[data-ws]'), hits = main.querySelector('[data-ws-hits]'), miss = main.querySelector('[data-ws-miss]'), input = main.querySelector('[data-ws-code]'), KEY = 'sl-ts-scans', list = [];
    try { list = JSON.parse(sessionStorage.getItem(KEY) || '[]') || []; } catch (e) { list = []; }
    function draw() {
      sc.replaceChildren(); sc.hidden = !list.length; main.querySelector('[data-ts-snone]').hidden = !!list.length; main.querySelector('[data-ts-sclear]').hidden = !list.length;
      list.forEach(function (x) {
        var b = document.createElement('button'); b.type = 'button'; b.className = 'lr'; b.innerHTML = '<span class="gi ' + (x.ok ? 'green' : 'red') + '"><i class="ic i-' + (x.ok ? 'check' : 'alert') + '" aria-hidden="true"></i></span><span class="tx"><b class="mono"></b><small></small></span><span class="rt"></span>';
        b.querySelector('b').textContent = x.t; b.querySelector('small').textContent = x.s; b.querySelector('.rt').textContent = x.at; b.addEventListener('click', function () { input.value = x.t; main.querySelector('[data-ws-form]').requestSubmit(); }); sc.appendChild(b);
      });
    }
    function keep(t, s, ok) { if (!t) return; list = [{ t: t, s: s, ok: ok, at: new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }) }].concat(list.filter(function (x) { return x.t !== t; })).slice(0, 40); try { sessionStorage.setItem(KEY, JSON.stringify(list)); } catch (e) {} draw(); }
    new MutationObserver(function () { var c = hits.querySelector('.v2-nh'); if (!c) return; var p = c.querySelector('small').textContent.split(' · '); keep(p[0], [c.querySelector('b').textContent].concat(p.slice(1)).join(' · '), true); }).observe(hits, { childList: true });
    new MutationObserver(function () { if (!miss.hidden) keep((/label (.+)\.$/.exec(miss.querySelector('[data-ws-misstext]').textContent) || [])[1], 'No parcel has this label', false); }).observe(miss, { attributes: true, attributeFilter: ['hidden'] });
    main.querySelector('[data-ts-sclear]').addEventListener('click', function () { list = []; try { sessionStorage.removeItem(KEY); } catch (e) {} draw(); });
    draw();
  })();
})();
