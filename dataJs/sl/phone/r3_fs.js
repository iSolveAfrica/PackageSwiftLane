/* Financial sheet on a phone (views/sl/phone/FinancialSheet.php). Same actions and payloads as dataJs/sl/financial_sheet.js; the server
   keeps every money rule. One step per address: consolidations, customers of one, one customer. Questions open in a sheet. */
(function () {
  'use strict';
  var AJ = 'ajax/reports/financial_sheet_ajax.php', URL0 = 'financial_sheet_consolidation.php', C = window.FS || {};
  var $ = function (i) { return document.getElementById(i); }, main = $('fs-main'); if (!main) return;
  var st = { by: 'consol', cur: 'ghs', stats: {}, locks: {}, open: {}, items: {}, sheet: null, list: [], max: 25, pick: null, turn: 0 };
  try { st.cur = sessionStorage.getItem('sl-fs-cur') === 'usd' ? 'usd' : 'ghs'; } catch (e) {}
  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  function n2(v) { return (Number(v) || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); }
  function num(v) { return parseFloat(String(v == null ? '' : v).replace(/,/g, '').trim()); }
  function rate() { return Number(C.rate) > 0 ? Number(C.rate) : 1; }
  function usd(v) { return st.cur === 'usd' ? '$' + n2(v) : '₵' + n2((Number(v) || 0) * rate()); }
  function ghs(v) { return st.cur === 'usd' ? '$' + n2((Number(v) || 0) / rate()) : '₵' + n2(v); }
  function G(v) { return '₵' + n2(v); }
  function ok(j) { return !!j && (j.ok === true || j.success === true); }
  function why(j, d) { return (j && j.message) || (j && j.error === 'locked' ? 'Being edited by ' + (j.by || 'someone else') + '. Try again when they are done.' : d || 'Not saved. Try again.'); }
  function post(o) { return SL.post(AJ, o).catch(function (e) { return { ok: false, message: (e && e.message) || SL.netError }; }); }
  function me(o) { o.consolidate_id = C.cid; o.sender_id = C.sid; return o; }
  function ic(n, s) { return '<i class="ic ' + (s ? 'ic-sm ' : '') + n + '" aria-hidden="true"></i>'; }
  function pill(t, c) { return '<span class="sl-pill ' + (c || 'plain') + '">' + esc(t) + '</span>'; }
  function many(n, one, more) { return n + ' ' + (n === 1 ? one : more || one + 's'); }
  function sec(t, r) { return '<div class="mx-sec"><h2>' + esc(t) + '</h2>' + (r ? '<small>' + esc(r) + '</small>' : '') + '</div>'; }
  function empty(i, t, p) { return '<div class="mxp-empty"><span class="mx-li">' + ic(i) + '</span><b>' + esc(t) + '</b><span>' + esc(p) + '</span></div>'; }
  function kv(l, v, bad) { return '<div><span>' + esc(l) + '</span><b' + (bad ? ' class="r3-red"' : '') + '>' + v + '</b></div>'; }
  function kpi(i, l, v, n) { return '<div class="mx-kt"><div class="mx-kh"><span class="mx-kb">' + ic(i, 1) + '</span><small>' + esc(l) + '</small></div><b>' + esc(v) + '</b><em>' + esc(n) + '</em></div>'; }
  function put(h) { main.innerHTML = h; main.setAttribute('aria-busy', 'false'); }

  /* ---------- the sheet for questions, forms and results ---------- */
  var B = $('fs-b'), S = $('sheet-fs'), go = null, token = 0;
  function ask(title, body, label, fn, o) {
    o = o || {}; go = fn; token++;
    S.querySelector('.v2-shh b').textContent = title; S.setAttribute('aria-label', title);
    B.innerHTML = body + '<p class="lx-err" id="fs-e" role="alert" hidden></p><div class="mx-btns">' + (fn ? '<button type="button" class="mx-btn' + (o.bad ? ' bad' : '') + '" id="fs-go">' + esc(label) + '</button>' : '') + (o.extra || '') + '<button type="button" class="mx-btn sec" data-sheet-close>' + (fn ? 'Cancel' : 'Close') + '</button></div>';
    if (!S.classList.contains('on')) SL.sheet('fs'); else S.scrollTop = 0;
    if (o.open) o.open();
  }
  function err(m) { var e = $('fs-e'); if (!e) { SL.toast(m, true); return; } e.textContent = m; e.hidden = !m; if (m) e.scrollIntoView({ block: 'nearest' }); }
  function fail(j, d) { SL.toast(why(j, d), true); }
  B.addEventListener('click', function (e) {
    var b = e.target.closest('#fs-go'); if (!b || !go || b.disabled) return;
    err(''); var mine = token, r = go(); if (!r || !r.then) return;
    b.disabled = true; b.classList.add('loading');
    r.then(function (keep) { b.disabled = false; b.classList.remove('loading'); if (keep !== false && token === mine) SL.sheetClose(); }, function () { b.disabled = false; b.classList.remove('loading'); err('Something went wrong. Check the customer before you try again.'); });
  });
  /* one save: message in the sheet when refused, else close, say it and show the new figures */
  function send(o, done, oid) { return post(o).then(function (r) { if (!ok(r)) { err(why(r)); return false; } SL.toast(typeof done === 'function' ? done(r) : done); if (oid) st.open[oid] = 1; load(); }); }

  /* ---------- currency ---------- */
  function press(box, b) { box.querySelectorAll('button').forEach(function (x) { x.classList.toggle('on', x === b); x.setAttribute('aria-pressed', x === b ? 'true' : 'false'); }); }
  press($('fs-cur'), $('fs-cur').querySelector('[data-cur="' + st.cur + '"]'));
  $('fs-cur').addEventListener('click', function (e) { var b = e.target.closest('button'); if (!b) return; st.cur = b.getAttribute('data-cur'); press(this, b); try { sessionStorage.setItem('sl-fs-cur', st.cur); } catch (x) {} if (C.cid) { if (st.sheet) draw(); } else drawList(); });

  /* ---------- step 1: consolidations ---------- */
  function find() {
    var q = $('fs-q').value.trim(), t = ++st.turn, hit = st.by !== 'consol' && q;
    post(hit ? { action: 'sl_find', by: st.by, q: q } : { action: 'sl_list', q: st.by === 'consol' ? q : '' }).then(function (j) {
      if (t !== st.turn) return;
      if (!j || !j.items) { put('<section class="mx-card">' + empty('i-alert', 'The list did not load', why(j, 'Try again.')) + '</section><button type="button" class="mx-btn sec" data-fs="again">Try again</button>'); return; }
      var seen = {}; st.list = j.items.filter(function (c) { var k = c.id + ':' + (c.sid || 0) + ':' + (c.hit || ''); if (seen[k]) return false; seen[k] = 1; return true; });
      st.max = 25; drawList(); stats();
    });
  }
  function stats() {
    var miss = st.list.slice(0, st.max).map(function (c) { return c.id; }).filter(function (id, i, a) { return !st.stats[id] && a.indexOf(id) === i; }).slice(0, 60); if (!miss.length) return;
    post({ action: 'list_stats', cids: miss.join(',') }).then(function (j) { if (j && j.stats) { Object.keys(j.stats).forEach(function (k) { st.stats[k] = j.stats[k]; }); drawList(); } });
  }
  function drawList() {
    if (!st.list.length) { put('<section class="mx-card">' + empty('i-layers', 'Nothing found', 'Check the number or name, or search another way.') + '</section>'); return; }
    var left = st.list.length - st.max;
    put('<section class="mx-card mx-list r3-wrap">' + st.list.slice(0, st.max).map(function (c) {
      var s = st.stats[c.id], sub = s ? s.custs_priced + ' of ' + many(s.custs, 'customer') + ' priced · ' + n2(s.weight) + ' ' + esc(C.unit) : esc(c.date || '');
      return '<a class="mx-row" href="' + URL0 + '?id=' + (+c.id) + (c.sid ? '&amp;sid=' + (+c.sid) : '') + '"><span class="mx-li">' + ic('i-layers') + '</span><span class="mx-rm"><b class="mono">' + esc(c.no) + '</b>' + (c.hit ? '<small>' + esc(c.hit) + '</small>' : '') + '<small>' + sub + '</small>' + (c.dg ? '<small>' + pill('Dangerous goods', 'pending') + '</small>' : '') + '</span>' + (s ? '<span class="mx-rr"><b>' + usd(s.due_usd) + '</b><small>' + (s.paid_usd > 0 ? 'got ' + usd(s.paid_usd) : 'nothing paid') + '</small></span>' : ic('i-right', 1)) + '</a>';
    }).join('') + (left > 0 ? '<button type="button" class="r3-more" data-fs="more">Show ' + Math.min(25, left) + ' more of ' + st.list.length + '</button>' : '') + '</section>');
  }

  /* ---------- steps 2 and 3 ---------- */
  function load() {
    return post({ action: 'sl_sheet', consolidate_id: C.cid }).then(function (j) {
      if (!ok(j)) { put('<section class="mx-card">' + empty('i-alert', 'This consolidation did not load', why(j, 'It may have been removed.')) + '</section><button type="button" class="mx-btn sec" data-fs="again">Try again</button><a class="mx-btn sec" href="' + URL0 + '">All consolidations</a>'); return; }
      st.sheet = j; C.rate = j.rate || C.rate; $('fs-rate').textContent = C.rate;
      $('fs-ratelog').textContent = j.rate_log ? ' (set by ' + j.rate_log.by + ' on ' + j.rate_log.at + ')' : '';
      draw();
    });
  }
  function cust() { return (st.sheet && st.sheet.customers.filter(function (c) { return +c.sid === +C.sid; })[0]) || null; }
  function state(c) {
    if (!c.billed) return c.can_bill ? ['Ready to bill', 'onway'] : ['Priced ' + c.pkgs_priced + ' of ' + c.pkgs, 'sorting'];
    if (c.owing_ghs <= 0 && c.has_paid) return ['Settled', 'paid'];
    return c.has_paid ? ['Part paid', 'onway'] : ['Billed', 'transit'];
  }
  function draw() { if (C.sid) drawCust(); else drawConsol(); }
  function drawConsol() {
    var s = st.sheet, m = s.summary, n = s.customers.length;
    put('<section class="mx-hero"><div class="mx-hk"><span>' + esc(s.consol.date) + '</span>' + (s.consol.dg ? '<span class="mx-tag">Dangerous goods</span>' : '') + '</div><div class="mx-hv r3-no">' + esc(s.consol.no) + '</div><small>' + many(n, 'customer') + ' · ' + m.custs_priced + ' of ' + m.custs + ' fully priced</small></section>' +
      '<div class="mx-k c2">' + kpi('i-receipt', 'Due with fees', usd(m.due_usd), usd(m.base_usd) + ' + ' + usd(m.fee_usd) + ' fees') + kpi('i-dollar', 'Received', usd(m.paid_usd), 'counted ' + G(m.paid_ghs)) + '</div>' +
      sec('Customers', n ? 'Tap one to price and bill' : '') + '<section class="mx-card mx-list r3-wrap">' + (n ? s.customers.map(function (c) { var k = state(c);
        return '<a class="mx-row" href="' + URL0 + '?id=' + C.cid + '&amp;sid=' + (+c.sid) + '"><span class="mx-ava" aria-hidden="true">' + esc((c.name.match(/\b\w/g) || ['?']).slice(0, 2).join('').toUpperCase()) + '</span><span class="mx-rm"><b>' + esc(c.name) + '</b><small>' + (c.locker ? esc(c.locker) + ' · ' : '') + many(c.pkgs, 'package') + '</small>' + (c.billed && c.owing_ghs > 0 ? '<small class="r3-red">owes ' + ghs(c.owing_ghs) + '</small>' : '') + '</span><span class="mx-rr"><b>' + usd(c.usd) + '</b>' + pill(k[0], k[1]) + '</span></a>'; }).join('') : empty('i-users', 'No packages here', 'This consolidation has no packages to price.')) + '</section>');
  }
  function row(act, icon, label, sub, bad) { return '<button type="button" class="mx-row' + (bad ? ' bad' : '') + '" data-fs="' + act + '"><span class="mx-li">' + ic(icon) + '</span><span class="mx-rm"><b>' + esc(label) + '</b>' + (sub ? '<small>' + esc(sub) + '</small>' : '') + '</span>' + ic('i-right', 1) + '</button>'; }
  function drawCust() {
    var c = cust(), s = st.sheet, p = s.perms; if (!c) { put('<section class="mx-card">' + empty('i-user', 'This customer has no packages here', 'Choose a customer of this consolidation.') + '</section><a class="mx-btn sec" href="' + URL0 + '?id=' + C.cid + '">Customers of this consolidation</a>'); return; }
    var k = state(c), first = '', rows = '', h;
    if (!c.billed) { if (p.bill) first = '<button type="button" class="mx-btn" data-fs="bill"' + (c.can_bill ? '' : ' disabled') + '>Bill this customer</button>' + (c.can_bill ? '' : '<p class="mx-note">You can bill once every item is priced. ' + c.pkgs_priced + ' of ' + many(c.pkgs, 'package') + ' done.</p>'); }
    else {
      if (p.pay && !c.all_delivered && !c.all_cleared) first = '<button type="button" class="mx-btn" data-fs="pay">' + (c.has_paid ? 'Add a payment' : 'Record a payment') + '</button>';
      if (p.pay && c.owing_ghs > 0) rows += row('debt', 'i-card', 'Clear the debt', G(c.owing_ghs) + ' still owed');
      if (p.discount) rows += row('disc', 'i-tag', c.disc_ghs > 0 ? 'Change the discount' : 'Give a discount', c.disc_ghs > 0 ? 'Now ' + G(c.disc_ghs) : '');
      if (p.discount && c.disc_ghs > 0) rows += row('undisc', 'i-x', 'Remove the discount', '', true);
      if (p.bill && !c.all_delivered) rows += row('bill', 'i-refresh', 'Bill again', 'After a price change');
    }
    rows += row('hist', 'i-clock', 'Payment history', 'In every consolidation') + (c.orders.length ? row('print', 'i-print', c.orders.length > 1 ? 'Print the shipments' : 'Print the shipment', many(c.orders.length, 'label')) : '');
    h = '<section class="mx-hero' + (c.billed ? '' : ' lt') + '"><div class="mx-hk"><span>' + (c.locker ? 'Locker ' + esc(c.locker) : esc(s.consol.no)) + '</span><span class="mx-tag">' + esc(k[0]) + '</span></div><div class="r3-name">' + esc(c.name) + '</div><div class="mx-hv">' + (c.billed ? ghs(c.owing_ghs) : usd(c.usd)) + '</div><small>' + (c.billed ? 'still to pay' : 'packages, before the handling fee') + ' · ' + esc(s.consol.no) + '</small></section>' + first;
    if (c.billed) h += '<section class="mx-card mx-kv">' + kv('Bill', ghs(c.bill_ghs)) + (c.disc_ghs > 0 ? kv('Discount', '−' + ghs(c.disc_ghs)) : '') + kv('To pay', ghs(c.net_ghs)) + kv('Paid', ghs(c.paid_ghs)) + kv('Owing', ghs(c.owing_ghs), c.owing_ghs > 0) + (c.credit_ghs > 0 ? kv('Credit', ghs(c.credit_ghs)) : '') + kv('Billed by', esc(c.billed_by) + '<br><small>' + esc(c.billed_at) + '</small>') + '</section>';
    h += '<section class="mx-card mx-list r3-wrap">' + rows + '</section>' + sec('Packages', c.pkgs_priced + ' of ' + c.pkgs + ' priced · ' + n2(c.weight) + ' ' + C.unit) + c.packages.map(function (x) {
      return '<details class="mx-card r3-pkg" data-oid="' + (+x.oid) + '"' + (st.open[x.oid] ? ' open' : '') + '><summary><span class="mx-li">' + ic('i-box') + '</span><span class="mx-rm"><b class="mono">' + esc(x.no) + '</b><small>' + (x.carrier ? esc(x.carrier) + ' · ' : '') + n2(x.weight) + ' ' + esc(C.unit) + ' · ' + (x.items ? x.priced + ' of ' + many(x.items, 'item') + ' priced' : 'no items') + '</small><small>' + (x.delivered ? pill(x.handover || 'Delivered', 'delivered') : x.cleared ? pill('Paid, cleared', 'paid') : pill('Not paid', 'pending')) + '</small></span><span class="mx-rr"><b>' + usd(x.usd) + '</b></span>' + ic('i-down', 1) + '</summary><div class="r3-pb" data-items>' + (st.items[x.oid] || '<p class="mx-note r3-none">Loading the items…</p>') + '</div>' + (p.clear && !x.delivered && !x.cleared ? '<div class="r3-pf"><button type="button" class="mx-btn sec" data-fs="clearpkg" data-oid="' + (+x.oid) + '" data-no="' + esc(x.no) + '">Clear for delivery</button></div>' : '') + '</details>';
    }).join('');
    if (c.log.length) h += sec('Billing log') + '<section class="mx-card mx-list r3-wrap">' + c.log.map(function (e) {
      var b = (e.check ? '<button type="button" class="g-btn" data-fs="checkpay" data-id="' + esc(e.payment_id) + '">Check status</button>' : '') + (e.intent ? '<button type="button" class="g-btn" data-fs="checkintent" data-ref="' + esc(e.intent) + '">Check payment</button>' : '') + (e.payment_id ? '<button type="button" class="g-btn" data-fs="events" data-id="' + esc(e.payment_id) + '">History</button>' : '');
      return '<div class="mx-row r3-log"><span class="mx-li">' + ic(/^i-[a-z-]+$/.test(e.icon) ? e.icon : 'i-note') + '</span><span class="mx-rm"><b>' + esc(e.who) + ' ' + esc(e.text) + '</b>' + (e.status ? '<small>' + pill(e.status, e.statusOk ? 'paid' : 'pending') + '</small>' : '') + (e.ref ? '<small class="mono">' + esc(e.ref) + '</small>' : '') + (e.facts ? '<small>' + esc(e.facts) + '</small>' : '') + '<small>' + esc(e.when) + '</small>' + (b ? '<span class="r3-lb">' + b + '</span>' : '') + '</span></div>'; }).join('') + '</section>';
    put(h);
  }

  /* ---------- items of a package, with the edit lock of the web page ---------- */
  main.addEventListener('toggle', function (e) { var d = e.target; if (!d.matches || !d.matches('.r3-pkg')) return; var o = +d.getAttribute('data-oid'); if (d.open) { st.open[o] = 1; items(o); } else { delete st.open[o]; unlock(o); } }, true);
  function box(o) { return main.querySelector('.r3-pkg[data-oid="' + o + '"] [data-items]'); }
  function val(x) { return x.value === '' || x.value == null || (!x.priced && !(num(x.value) > 0)) ? '' : x.mode === 'custom' ? '$' + esc(x.value) : esc(x.value) + ' ' + esc(C.unit); }
  function items(o) {
    post({ action: 'sl_items', order_id: o }).then(function (j) {
      var el = box(o); if (!el) return;
      if (!ok(j)) { el.innerHTML = '<p class="mx-note r3-none">The items did not load. ' + esc(why(j, '')) + '</p>'; return; }
      var ed = j.editable && st.sheet.perms.price, h = ''; if (ed && st.open[o]) lock(o); st.pick = st.pick || {}; st.pick[o] = j;
      if (!j.editable) h += '<div class="mx-ban warn">' + ic('i-lock', 1) + '<span>' + esc(j.locked_by || 'Someone else') + ' is editing this package. You can look until they are done.</span></div>';
      function it(attrs, icon, name, sub, v) { var c = '<span class="mx-li">' + ic(icon) + '</span><span class="mx-rm"><b>' + name + '</b><small>' + sub + '</small></span><span class="mx-rr">' + (v ? '<b>' + v + '</b>' : pill('No price', 'pending')) + '</span>'; return ed ? '<button type="button" class="mx-row" ' + attrs + '>' + c + ic('i-edit', 1) + '</button>' : '<div class="mx-row">' + c + '</div>'; }
      j.groups.forEach(function (g, i) { h += it('data-fs="group" data-oid="' + o + '" data-i="' + i + '"', 'i-link', many(g.members.length, 'item') + ' priced together', g.members.map(function (m) { return esc(m.qty) + ' × ' + esc(m.desc); }).join(', '), val({ mode: g.mode, value: g.value, priced: true })); });
      j.singles.forEach(function (x, i) { h += it('data-fs="item" data-oid="' + o + '" data-i="' + i + '"', x.priced ? 'i-check' : 'i-tag', esc(x.desc), esc(x.qty) + (+x.qty === 1 ? ' piece' : ' pieces') + (!x.priced ? ' · not priced yet' : x.mode === 'custom' ? ' · fixed price' : ' · by weight'), val(x)); });
      if (!j.groups.length && !j.singles.length) h += '<p class="mx-note r3-none">This package has no items.</p>';
      if (ed && j.singles.length > 1) h += '<div class="r3-pf"><button type="button" class="mx-btn sec" data-fs="together" data-oid="' + o + '">Price items together</button></div>';
      h += '<details class="r3-ch"><summary>Changes to these prices<small>' + j.history.length + '</small>' + ic('i-down', 1) + '</summary>' + (j.history.length ? j.history.map(function (x) { return '<p class="mx-note"><b>' + esc(x.who) + '</b> ' + esc(x.what) + ' · ' + esc(x.when) + '</p>'; }).join('') : '<p class="mx-note">No changes yet.</p>') + '</details>';
      st.items[o] = h; el.innerHTML = h;
    });
  }
  var hb = null;
  function lock(o) { st.locks[o] = 1; if (!hb) hb = setInterval(function () { Object.keys(st.locks).forEach(function (id) { post({ action: 'lock', order_id: id }).then(function (r) { if (r && r.ok === false && r.by) { delete st.locks[id]; SL.toast('Now being edited by ' + r.by, true); items(+id); } }); }); }, 30000); }
  function unlock(o) { if (!st.locks[o]) return; delete st.locks[o]; post({ action: 'unlock', order_id: o }); }
  addEventListener('pagehide', function () { Object.keys(st.locks).forEach(function (id) { try { fetch(AJ + '?action=unlock&order_id=' + id, { keepalive: true, credentials: 'same-origin' }); } catch (e) {} }); st.locks = {}; });
  addEventListener('pageshow', function (e) { if (e.persisted && C.cid) load(); });

  /* ---------- price form ---------- */
  function price(mode, value) {
    var cu = mode === 'custom';
    return '<div class="mx-seg r3-half" data-pr="mode" role="group" aria-label="Price by"><button type="button" class="' + (cu ? '' : 'on') + '" data-v="weight" aria-pressed="' + !cu + '">By weight</button><button type="button" class="' + (cu ? 'on' : '') + '" data-v="custom" aria-pressed="' + cu + '">Fixed price</button></div><div class="mx-seg r3-half" data-pr="cur" role="group" aria-label="Currency"' + (cu ? '' : ' hidden') + '><button type="button" class="on" data-v="usd" aria-pressed="true">Dollars ($)</button><button type="button" data-v="ghs" aria-pressed="false">Cedis (₵)</button></div><label class="mx-f"><small id="fs-pl"></small><div class="mx-in"><input id="fs-pv" inputmode="decimal" autocomplete="off" placeholder="0.00" value="' + esc(value) + '"></div></label><p class="mx-note" id="fs-eq"></p>';
  }
  function pv(k) { var b = B.querySelector('[data-pr="' + k + '"] .on'); return b ? b.getAttribute('data-v') : ''; }
  function eq() {
    var l = $('fs-pl'); if (!l) return; var cu = pv('mode') === 'custom', g = pv('cur') === 'ghs', v = num($('fs-pv').value), t = '';
    B.querySelector('[data-pr="cur"]').hidden = !cu; l.textContent = cu ? 'Price for one piece, in ' + (g ? 'cedis' : 'dollars') : 'Weight of one piece, in ' + C.unit;
    if (B.querySelector('[data-batch]')) l.textContent = cu ? 'Price for all of them, in ' + (g ? 'cedis' : 'dollars') : 'Weight of all of them, in ' + C.unit;
    if (v > 0) t = cu ? (g ? 'About $' + n2(v / rate()) : 'About ₵' + n2(v * rate())) : (num(C.weightRate) > 0 ? 'About ' + C.symbol + n2(v * num(C.weightRate)) + ' at ' + C.symbol + C.weightRate + ' per ' + C.unit : '');
    $('fs-eq').textContent = t;
  }
  B.addEventListener('click', function (e) { var b = e.target.closest('[data-pr] button'); if (b) { press(b.parentNode, b); eq(); } });
  B.addEventListener('input', function (e) { if (e.target.id === 'fs-pv') eq(); });
  function got() { var v = num($('fs-pv').value); if (isNaN(v) || v < 0) { err('Enter a ' + (pv('mode') === 'custom' ? 'price' : 'weight') + ' of 0 or more.'); return null; } return { mode: pv('mode'), value: v, currency: pv('mode') === 'custom' ? pv('cur') : 'usd' }; }
  function mix(o, v) { Object.keys(v).forEach(function (k) { o[k] = v[k]; }); return me(o); }

  /* ---------- actions ---------- */
  function lines(p) { return (p || []).map(function (x) { return '<div><span class="mono">' + esc(x.no) + '</span><b>' + G(x.ghs) + '<br><small>$' + n2(x.usd) + '</small></b></div>'; }).join(''); }
  function told(r) { return kv('WhatsApp', r.sent_whatsapp ? pill('Sent', 'paid') : pill('Not sent', 'pending')) + kv('Email', r.sent_email ? pill('Sent', 'paid') : pill('Not sent', 'pending')); }
  function warns(r) { return r.warnings && r.warnings.length ? '<div class="mx-ban warn">' + ic('i-alert', 1) + '<span>' + r.warnings.map(esc).join('<br>') + '</span></div>' : ''; }
  var A = {
    again: function () { if (C.cid) load(); else find(); },
    more: function () { st.max += 25; drawList(); stats(); },
    item: function (b) { var o = +b.getAttribute('data-oid'), x = st.pick[o].singles[+b.getAttribute('data-i')];
      ask('Price an item', '<p class="mx-note"><b>' + esc(x.desc) + '</b> · ' + many(+x.qty, 'piece') + '</p>' + price(x.mode, x.value), 'Save the price', function () { var v = got(); return v && send(mix({ action: 'save_item', order_id: o, order_item_id: x.iid }, v), 'Price saved', o); }, { open: eq }); },
    group: function (b) { var o = +b.getAttribute('data-oid'), i = +b.getAttribute('data-i'), g = st.pick[o].groups[i];
      ask('Price ' + g.members.length + ' items together', '<div class="mx-kv r3-flat" data-batch>' + g.members.map(function (m) { return '<div><span>' + esc(m.desc) + '</span><b>' + esc(m.qty) + '</b></div>'; }).join('') + '</div>' + price(g.mode, g.value), 'Save the price', function () { var v = got(); return v && send(mix({ action: 'save_group', order_id: o, group: g.token }, v), 'Price saved', o); }, { open: eq, extra: '<button type="button" class="mx-btn bad" data-fs="ungroup" data-oid="' + o + '" data-i="' + i + '">Split them up</button>' }); },
    ungroup: function (b) { var o = +b.getAttribute('data-oid'), g = st.pick[o].groups[+b.getAttribute('data-i')];
      ask('Split these items up?', '<p class="mx-note">They go back to the list without a price. Each one must be priced again.</p>', 'Split them up', function () { return send(me({ action: 'clear_group', order_id: o, group: g.token }), 'Items split up', o); }, { bad: true }); },
    together: function (b) { var o = +b.getAttribute('data-oid'), l = st.pick[o].singles;
      ask('Price items together', '<p class="mx-note">Choose two or more. One weight or price then covers all of them; pieces are not multiplied.</p><div class="r3-checks" data-batch>' + l.map(function (x) { return '<label><input type="checkbox" value="' + (+x.iid) + '"><span>' + esc(x.desc) + '<small>' + many(+x.qty, 'piece') + '</small></span></label>'; }).join('') + '</div>' + price('weight', ''), 'Save together', function () {
        var ids = [].map.call(B.querySelectorAll('.r3-checks :checked'), function (x) { return x.value; }); if (ids.length < 2) { err('Choose at least two items.'); return null; }
        var v = got(); return v && send(mix({ action: 'save_group', order_id: o, item_ids: ids.join(',') }, v), 'Priced together', o); }, { open: eq }); },
    clearpkg: function (b) { var o = +b.getAttribute('data-oid'), c = cust();
      ask('Clear ' + b.getAttribute('data-no') + ' for delivery?', '<p class="mx-note">The package can then be handed over, also if it is not paid.' + (c && c.owing_ghs > 0 ? ' This customer still owes ' + G(c.owing_ghs) + '.' : '') + ' Your name is kept with it.</p>', 'Clear for delivery', function () { return send({ action: 'clear_package', order_id: o }, 'Package cleared for delivery', o); }); },
    bill: function (b) { var c = cust(); b.disabled = true; post(me({ action: 'bill_preview' })).then(function (p) { b.disabled = false;
      if (!ok(p)) { fail(p, 'The bill did not load.'); return; }
      ask((p.rebill ? 'Bill again: ' : 'Bill ') + c.name, '<div class="mx-kv r3-flat">' + lines(p.packages) + kv('Packages', G(p.sub_ghs)) + kv('Handling fee', G(p.fee_ghs)) + kv('Total', G(p.total_ghs)) + (p.rebill && p.prev_ghs != null ? kv('Bill before', G(p.prev_ghs)) : '') + '</div><div class="mx-ban warn">' + ic('i-send', 1) + '<span>The customer gets this bill by WhatsApp and email at once. ' + (p.rebill ? 'It replaces the bill before.' : 'The packages leave this consolidation, and can be handed over only after payment.') + ' Your name is kept with it.</span></div>', p.rebill ? 'Send the new bill' : 'Bill and send', function () {
        return post(me({ action: 'bill_customer' })).then(function (r) { if (!ok(r)) { err(why(r, 'Not billed. Try again.')); return false; } load();
          ask(r.rebill ? 'New bill made' : 'Customer billed', '<div class="mx-kv r3-flat">' + kv('Total', G(r.amount_ghs)) + kv('Of which handling', G(r.handling_ghs || 0)) + told(r) + '</div>' + warns(r)); return false; }); }); }); },
    pay: function (b) { pay(b, false); }, debt: function (b) { pay(b, true); },
    disc: function () { var c = cust(), gr = num(C.weightRate) || 0;
      function type() { return B.querySelector('#fs-dt .on').getAttribute('data-v'); }
      function calc() { var t = type(), v = num($('fs-dv').value) || 0; $('fs-dl').textContent = { amount: 'Discount in cedis', percent: 'Discount in percent', weight_rate: 'Rate for this customer, ' + C.symbol + ' per ' + C.unit }[t];
        $('fs-dp').textContent = t === 'weight_rate' ? 'The normal rate is ' + C.symbol + gr.toFixed(2) + '. Enter a lower one; the difference on items priced by weight becomes the discount.' : G(Math.min(t === 'percent' ? c.bill_ghs * Math.min(v, 100) / 100 : v, c.bill_ghs)) + ' off a bill of ' + G(c.bill_ghs) + '.'; }
      ask(c.disc_ghs > 0 ? 'Change the discount' : 'Give a discount', '<div class="mx-seg r3-half" id="fs-dt" role="group" aria-label="Kind of discount"><button type="button" class="on" data-v="amount" aria-pressed="true">Amount</button><button type="button" data-v="percent" aria-pressed="false">Percent</button><button type="button" data-v="weight_rate" aria-pressed="false">Rate</button></div><label class="mx-f"><small id="fs-dl"></small><div class="mx-in"><input id="fs-dv" inputmode="decimal" autocomplete="off" placeholder="0.00" value="' + (c.disc_ghs > 0 ? c.disc_ghs.toFixed(2) : '') + '"></div></label><p class="mx-note" id="fs-dp"></p><label class="mx-f"><small>Reason (optional, only staff see it)</small><div class="mx-in"><input id="fs-dr" maxlength="190" placeholder="For example damage or loyalty"></div></label>', 'Save the discount', function () {
        var v = num($('fs-dv').value), t = type(); if (!(v > 0)) { err('Enter a value above 0.'); return null; }
        if (t === 'percent' && v > 100) { err('A discount cannot be more than 100 percent.'); return null; }
        if (t === 'weight_rate' && v >= gr) { err('Enter a rate below ' + C.symbol + gr.toFixed(2) + '.'); return null; }
        return send(me({ action: 'apply_discount', disc_type: t, value: v, reason: $('fs-dr').value.trim() }), function (r) { return 'Discount saved: ' + G(r.discount_ghs); }); },
      { open: function () { calc(); $('fs-dv').addEventListener('input', calc); $('fs-dt').addEventListener('click', function (e) { var x = e.target.closest('button'); if (!x) return; press(this, x); $('fs-dv').value = ''; calc(); }); } }); },
    undisc: function () { var c = cust(); ask('Remove the discount?', '<p class="mx-note">The ' + G(c.disc_ghs) + ' discount goes away and ' + esc(c.name) + ' owes that much more.</p>', 'Remove the discount', function () { return send(me({ action: 'remove_discount' }), 'Discount removed'); }, { bad: true }); },
    hist: function (b) { b.disabled = true; post({ action: 'payment_history', sender_id: C.sid }).then(function (r) { b.disabled = false; if (!ok(r)) { fail(r, 'The history did not load.'); return; }
      function l(a, disc) { return a.map(function (x) { return '<div class="mx-row"><span class="mx-rm"><b>' + G(x.ghs) + '</b><small>' + esc(disc ? x.type : x.mode) + ' · consolidation ' + esc(x.cid) + '</small>' + (disc ? x.reason ? '<small>' + esc(x.reason) + '</small>' : '' : x.ref ? '<small class="mono">' + esc(x.ref) + '</small>' : '') + '<small>' + esc(x.when) + ' · ' + esc(x.by) + '</small></span></div>'; }).join(''); }
      ask('Payment history', '<div class="mx-kv r3-flat">' + kv('Paid in all', G(r.total_paid)) + (r.total_disc > 0 ? kv('Discounts', G(r.total_disc)) : '') + kv('Still owed', G(r.owed_ghs), r.owed_ghs > 0) + '</div><b>Payments</b><div class="r3-wrap r3-hist">' + (l(r.payments || []) || '<p class="mx-note">No payments yet.</p>') + '</div>' + ((r.discounts || []).length ? '<b>Discounts</b><div class="r3-wrap r3-hist">' + l(r.discounts, 1) + '</div>' : '')); }); },
    events: function (b) { b.disabled = true; post({ action: 'payment_events', payment_id: b.getAttribute('data-id') }).then(function (r) { b.disabled = false; if (!ok(r)) { fail(r, 'The history did not load.'); return; }
      ask('What happened to this payment', (r.events || []).length ? '<div class="r3-wrap r3-hist">' + r.events.map(function (e) { return '<div class="mx-row"><span class="mx-rm"><b>' + esc(e.event) + '</b>' + (e.to ? '<small>' + (e.from && e.from !== e.to ? esc(e.from) + ' to ' : '') + esc(e.to) + '</small>' : '') + (e.message ? '<small>' + esc(e.message) + '</small>' : '') + '<small>' + esc(e.when) + ' · ' + esc(e.source) + (e.who ? ' · ' + esc(e.who) : '') + '</small></span></div>'; }).join('') + '</div>' : '<p class="mx-note">Nothing has happened to this payment since it was recorded.</p>'); }); },
    checkpay: function (b) { b.disabled = true; post({ action: 'check_payment', payment_id: b.getAttribute('data-id') }).then(function (r) { b.disabled = false; SL.toast((r && r.message) || (ok(r) ? 'Status checked' : 'Could not check'), !ok(r)); if (ok(r)) load(); }); },
    checkintent: function (b) { b.disabled = true; post({ action: 'check_intent', reference: b.getAttribute('data-ref') }).then(function (r) { b.disabled = false; SL.toast((r && r.message) || 'Checked', !ok(r)); if (r && r.changed) load(); }); },
    print: function () { var o = cust().orders; window.open(o.length === 1 ? 'print_inv_ship.php?id=' + encodeURIComponent(o[0].id) : 'print_inv_ship_multiple.php?data=' + encodeURIComponent(JSON.stringify(o.map(function (x) { return x.no.replace(/^\D+/, ''); }))), '_blank'); },
    rate: function () { ask('Weight rate', '<p class="mx-note">The price for each ' + esc(C.unit) + ' of a new shipment, for the whole company. Bills already made keep their own rate.</p><label class="mx-f"><small>' + esc(C.symbol) + ' per ' + esc(C.unit) + '</small><div class="mx-in"><input id="fs-wr" inputmode="decimal" autocomplete="off" placeholder="0.00" value="' + esc(C.weightRate) + '"></div></label>', 'Save the rate', function () {
      var v = num($('fs-wr').value); if (!(v > 0)) { err('Enter a rate above 0.'); return null; }
      return post({ action: 'set_weight_rate', value: v }).then(function (r) { if (!ok(r)) { err(why(r)); return false; } C.weightRate = String(r.value); var s = document.querySelector('[data-fs="rate"] small'); if (s) s.textContent = 'Now ' + C.symbol + r.value + ' per ' + C.unit; SL.toast('Weight rate saved'); if (C.cid) load(); }); }); }
  };
  function pay(btn, debt) { var c = cust(); btn.disabled = true; post(me({ action: 'payment_form' })).then(function (f) { btn.disabled = false; if (!ok(f)) { fail(f, 'The payment form did not load.'); return; }
    var pk = f.packages || [], gross = pk.reduce(function (a, p) { return a + (Number(p.ghs) || 0); }, 0), part = gross > 0 ? Number(f.net_ghs) / gross : 1, owing = Number(f.balance_ghs) || 0, all = Number(f.owed_ghs) || 0, before = Number(f.paid_ghs) || 0;
    var cleared = pk.reduce(function (a, p) { return a + (p.cleared && !p.delivered ? Number(p.ghs) || 0 : 0); }, 0);
    function open(p) { return !p.cleared && !p.delivered; }
    function sum() { return [].reduce.call(B.querySelectorAll('.r3-checks :checked'), function (a, x) { return a + (Number(x.getAttribute('data-ghs')) || 0); }, 0); }
    function online() { return $('fs-pm').value !== 'cash'; }
    function due() { return Math.round((debt ? owing : sum() * part) * 100) / 100; }
    function calc() {
      $('fs-pt').textContent = G(sum()); $('fs-pc').textContent = G(due()); $('fs-cash').hidden = online(); $('fs-on').hidden = !online();
      var w = $('fs-pw'), t = '', worth = (sum() + cleared) * part, after = before + (num($('fs-pa').value) || 0);
      if (!online() && !debt) { if (after - worth < -0.01) t = 'Short by ' + G(worth - after) + ': the packages you clear are worth ' + G(worth) + ', and ' + G(after) + ' will have been paid.'; else if (after - worth > 0.01) t = G(after) + ' paid, but the packages you clear are worth ' + G(worth) + '. ' + (B.querySelectorAll('.r3-checks input:not(:checked)').length ? 'Some packages stay unpaid.' : 'The rest is kept as paid too much.'); }
      w.textContent = t; w.hidden = !t;
    }
    /* one value per opened form: the server saves a form once, however often it is sent */
    var once = [].map.call(crypto.getRandomValues(new Uint8Array(16)), function (x) { return ('0' + x.toString(16)).slice(-2); }).join('');
    ask(debt ? 'Clear the debt' : 'Record a payment', '<div class="mx-kv r3-flat">' + kv('Bill', G(f.net_ghs)) + (before > 0 ? kv('Paid before', G(before)) : '') + kv('Owing here', G(owing), owing > 0) + (all > owing + 0.01 ? kv('Owing in all', G(all), true) : '') + '</div><b>Packages to clear for delivery</b><div class="r3-checks">' + (pk.map(function (p) { return open(p) ? '<label><input type="checkbox" value="' + (+p.oid) + '" data-ghs="' + (Number(p.ghs) || 0) + '" checked><span class="mono">' + esc(p.no) + '</span><b>' + G(p.ghs) + '</b></label>' : '<div class="r3-ck"><span class="mono">' + esc(p.no) + '</span>' + pill(p.delivered ? 'Delivered' : 'Cleared', 'paid') + '<b>' + G(p.ghs) + '</b></div>'; }).join('') || '<p class="mx-note">No packages.</p>') + '</div><p class="mx-note">Untick what the customer does not pay for. Ticked: <b id="fs-pt"></b></p><label class="mx-f"><small>Paid with</small><div class="mx-in sel"><select id="fs-pm"><option value="cash">Cash</option><option value="paystack">Paystack</option><option value="hubtel">Hubtel</option></select>' + ic('i-down', 1) + '</div></label>' +
      '<div id="fs-cash"><label class="mx-f"><small>Amount received, in cedis</small><div class="mx-in"><input id="fs-pa" inputmode="decimal" autocomplete="off" placeholder="0.00" value="' + (debt ? owing.toFixed(2) : '') + '"></div></label></div><div class="mx-ban warn" id="fs-pw" hidden></div>' +
      '<div id="fs-on" class="r3-col" hidden><p class="mx-note">To charge: <b id="fs-pc"></b></p><button type="button" class="mx-btn sec" id="fs-pi">Make a payment link</button><p class="mx-note" id="fs-ps" role="status"></p><label class="mx-f"><small>Payment reference</small><div class="mx-in"><input id="fs-pr" autocomplete="off" placeholder="Filled in by the payment link"></div></label></div>' +
      '<label class="mx-f"><small>Note (optional, only staff see it)</small><div class="mx-in area"><textarea id="fs-pn" rows="2" maxlength="500"></textarea></div></label><p class="mx-note">The customer gets a receipt by WhatsApp and email.</p>', 'Save the payment', function () {
      var o = me({ action: debt ? 'clear_debt' : 'record_payment', orders: JSON.stringify([].map.call(B.querySelectorAll('.r3-checks :checked'), function (x) { return +x.value; })), mode: $('fs-pm').value, note: $('fs-pn').value.trim(), once: once });
      if (online()) { o.reference = $('fs-pr').value.trim(); if (!o.reference) { err('Make the payment link first; it fills in the reference.'); return null; } }
      else { o.paid = num($('fs-pa').value); if (!(o.paid > 0)) { err('Enter the amount you received.'); return null; } }
      return post(o).then(function (r) { if (!ok(r)) { err(why(r, 'The payment was not saved.')); return false; } load();
        ask('Payment saved', '<div class="mx-kv r3-flat">' + kv('Received', G(r.this_payment)) + kv('Paid in all', G(r.paid_ghs) + ' of ' + G(r.net_ghs)) + kv('Still owed', G(r.balance_ghs), r.balance_ghs > 0) + kv('Cleared for delivery', many((r.cleared_orders || []).length, 'package')) + told(r) + '</div>' + warns(r)); return false; });
    }, { open: function () {
      calc(); B.querySelectorAll('.r3-checks input,#fs-pm').forEach(function (x) { x.addEventListener('change', calc); }); $('fs-pa').addEventListener('input', calc);
      $('fs-pi').addEventListener('click', function () { var b = this, s = $('fs-ps'), v = due(); if (v <= 0) { s.textContent = debt ? 'Nothing is owed here.' : 'Tick at least one package.'; return; }
        b.disabled = true; s.textContent = 'Making the link…'; post(me({ action: 'gateway_init', mode: $('fs-pm').value, amount: v })).then(function (r) { b.disabled = false;
          if (!r || !r.ok || !/^https?:\/\//.test(r.url || '')) { s.textContent = why(r, 'The payment link was not made.'); return; }
          $('fs-pr').value = r.reference || ''; s.innerHTML = '<a class="mx-btn" target="_blank" rel="noopener" href="' + esc(r.url) + '">Open the payment page</a> Finish the payment there, then save here to check it.'; }); });
    } }); }); }
  document.addEventListener('click', function (e) { var b = e.target.closest('[data-fs]'); if (!b || b.disabled) return; e.preventDefault(); var f = A[b.getAttribute('data-fs')]; if (f) f(b); });

  if (C.cid) load(); else {
    var t; $('fs-q').addEventListener('input', function () { clearTimeout(t); t = setTimeout(find, 300); });
    $('fs-by').addEventListener('click', function (e) { var b = e.target.closest('button'); if (!b) return; st.by = b.getAttribute('data-by'); press(this, b); $('fs-q').placeholder = { consol: 'Consolidation number', 'package': 'Package or tracking number', customer: 'Customer name or locker' }[st.by]; find(); });
    find();
  }
})();
