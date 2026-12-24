/* Phone screens of the "chat, notice board, file sharing and Notifications & Messages" group (na- components).
 * Generic: channel chips that save (.na-ch), client-side search + segment filters, copy links, one-click posts
 * that accept {ok} as well as {success}, Outbox details, customer preference grids and the WhatsApp chat list. */
(function () {
  'use strict';
  var SL = window.SL || {};
  function toast(m, bad) { if (SL.toast) SL.toast(m, bad); }
  function isOk(j) { return j && (j.success === true || j.ok === true || j.status === 'success'); }
  function params(el) { var d = {}; Array.prototype.forEach.call(el.attributes, function (a) { if (a.name.indexOf('data-p-') === 0) d[a.name.slice(7)] = a.value; }); return d; }
  function el(tag, cls, text) { var n = document.createElement(tag); if (cls) n.className = cls; if (text != null) n.textContent = text; return n; }
  function esc(s) { return String(s == null ? '' : s); }

  /* .na-ch channel chips: flip, save, roll back */
  document.addEventListener('click', function (e) {
    var b = e.target.closest('.na-ch[role="switch"][data-sl-save]');
    if (!b || b.disabled || b.getAttribute('aria-busy') === 'true') return;
    var on = !b.classList.contains('na-chon'), small = b.querySelector('small');
    function set(v) { b.classList.toggle('na-chon', v); b.setAttribute('aria-checked', v ? 'true' : 'false'); if (small) small.textContent = v ? 'On' : 'Off'; }
    set(on);
    if (!SL.post) return;
    var data = params(b); data.key = b.getAttribute('data-key') || ''; data.value = on ? 1 : 0;
    b.setAttribute('aria-busy', 'true');
    SL.post(b.getAttribute('data-sl-save'), data).then(function (j) { if (!isOk(j)) { set(!on); toast(j.message || 'Not saved', true); } else if (j.message) toast(j.message); })
      .catch(function (err) { set(!on); toast(err.message || SL.netError, true); }).finally(function () { b.removeAttribute('aria-busy'); });
  });

  /* search box [data-na-q] + segments [data-na-seg] [data-na-f] over [data-na-row] (data-f = space separated tokens) */
  function applyFilters(scope) {
    var q = scope.querySelector('[data-na-q]'), seg = scope.querySelector('[data-na-seg] .on[data-na-f]');
    var term = q ? q.value.trim().toLowerCase() : '', f = seg ? seg.getAttribute('data-na-f') : 'all', n = 0;
    scope.querySelectorAll('[data-na-row]').forEach(function (r) {
      var ok = (f === 'all' || (' ' + (r.getAttribute('data-f') || '') + ' ').indexOf(' ' + f + ' ') >= 0) && (!term || r.textContent.toLowerCase().indexOf(term) >= 0);
      r.hidden = !ok; if (ok) n++;
    });
    scope.querySelectorAll('[data-na-group]').forEach(function (g) { g.hidden = !g.querySelector('[data-na-row]:not([hidden])'); });
    var em = scope.querySelector('[data-na-empty]'); if (em) em.hidden = n > 0;
  }
  function scopeOf(x) { return x.closest('[data-na-scope]') || document; }
  document.addEventListener('input', function (e) { if (e.target.matches('[data-na-q]')) applyFilters(scopeOf(e.target)); });
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-na-seg] [data-na-f]'); if (!b) return;
    b.parentNode.querySelectorAll('[data-na-f]').forEach(function (x) { x.classList.toggle('on', x === b); x.setAttribute('aria-selected', String(x === b)); });
    applyFilters(scopeOf(b));
  });

  /* copy a link: <a data-na-copy="url"> */
  document.addEventListener('click', function (e) {
    var a = e.target.closest('[data-na-copy]'); if (!a) return; e.preventDefault();
    var t = a.getAttribute('data-na-copy');
    (navigator.clipboard ? navigator.clipboard.writeText(t) : Promise.reject()).then(function () { toast('Copied'); }, function () { toast('Hold the link to copy it', true); });
  });

  /* file sharing: "Edit" fills the edit sheet of a share link */
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-fs-edit]'), f = document.querySelector('[data-fs-ef]'); if (!b || !f) return;
    var d = JSON.parse(b.getAttribute('data-fs-edit')); f.reset();
    ['id', 'expires_at', 'download_limit'].forEach(function (k) { f.elements[k].value = d[k] == null ? '' : d[k]; });
    f.querySelector('[data-fs-clearpw]').hidden = !d.pw;
  });

  /* one-click POST that also accepts {ok:true}: <button data-na-post="url" data-p-...> */
  document.addEventListener('click', function (e) {
    var a = e.target.closest('[data-na-post]'); if (!a) return; e.preventDefault();
    if (a.getAttribute('aria-busy') === 'true') return;
    a.setAttribute('aria-busy', 'true'); a.classList.add('loading');
    var going = false;
    SL.post(a.getAttribute('data-na-post'), params(a)).then(function (j) {
      var ok = isOk(j), msg = j.message || (ok ? a.getAttribute('data-sl-done') || 'Done' : 'Not saved. Try again.');
      going = ok && a.hasAttribute('data-sl-reload');
      if (going) SL.reload(msg); else toast(msg, !ok);
      a.dispatchEvent(new CustomEvent('na:done', { bubbles: true, detail: j }));
    }).catch(function (err) { toast(err.message || SL.netError, true); }).finally(function () { if (going) return; a.removeAttribute('aria-busy'); a.classList.remove('loading'); });
  });

  /* Outbox: "Explain this failure" writes Mr. GEE's answer into [data-ob-explain-out] */
  document.addEventListener('na:done', function (e) {
    var b = e.target.closest('[data-ob-explain]'); if (!b) return;
    var out = document.querySelector('[data-ob-explain-out]'), j = e.detail || {};
    if (out && isOk(j)) { out.textContent = j.text || j.explanation || j.message || ''; out.closest('.na-king').hidden = false; }
  });

  /* Customer history: preference grid, saved with the button [data-cp-save] (ajax action=save_prefs) */
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-cp-save]'); if (!b) return; e.preventDefault();
    var box = document.querySelector('[data-cp-form]'); if (!box) return;
    var data = { action: 'save_prefs', user_id: box.getAttribute('data-cp-user'), source: (box.querySelector('[data-cp-source] .on') || {}).getAttribute ? (box.querySelector('[data-cp-source] .on').getAttribute('data-value') || 'phone') : 'phone' };
    box.querySelectorAll('.mx-sw[data-cp-key]').forEach(function (sw) { data[sw.getAttribute('data-cp-key')] = sw.classList.contains('on') ? 1 : 0; });
    if (data.whatsapp === 0 && data.sms === 0 && data.email === 0) data.opted_out_all = 1; else data.opted_out_all = 0;
    b.setAttribute('aria-busy', 'true');
    SL.post(box.getAttribute('data-cp-ajax'), data).then(function (j) { toast(j.message || (isOk(j) ? 'Saved' : 'Not saved'), !isOk(j)); })
      .catch(function (err) { toast(err.message || SL.netError, true); }).finally(function () { b.removeAttribute('aria-busy'); });
  });
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-cp-source] button'); if (!b) return;
    b.parentNode.querySelectorAll('button').forEach(function (x) { x.classList.toggle('on', x === b); });
  });

  /* Customer history: find a customer (ajax action=customers&q=), rows link to ?user=ID */
  var cq = document.querySelector('[data-cu-q]'), cout = document.querySelector('[data-cu-out]');
  if (cq && cout && SL.get) {
    var cuT, cuAjax = cq.getAttribute('data-cu-q'), cuBase = cout.getAttribute('data-cu-out');
    cq.addEventListener('input', function () {
      clearTimeout(cuT); var v = cq.value.trim();
      if (v.length < 2) { cout.hidden = true; cout.replaceChildren(); return; }
      cuT = setTimeout(function () {
        SL.get(cuAjax, { action: 'customers', q: v }).then(function (j) {
          cout.replaceChildren(); cout.hidden = false;
          var rows = isOk(j) ? (j.rows || []) : [];
          if (!rows.length) { cout.append(el('div', 'mxp-empty', isOk(j) ? 'No customer matches.' : (j.message || 'Search failed.'))); return; }
          rows.forEach(function (c) {
            var a = el('a', 'mx-row'); a.href = cuBase + encodeURIComponent(c.id);
            var av = el('span', 'mx-ava', esc(c.name).split(/\s+/).filter(Boolean).map(function (w) { return w[0]; }).join('').slice(0, 2).toUpperCase() || '?');
            var rm = el('span', 'mx-rm'); rm.append(el('b', '', c.name || 'Customer'), el('small', '', [c.locker, c.phone, c.email].filter(Boolean).join(' · ')));
            a.append(av, rm); cout.append(a);
          });
        }).catch(function () { cout.hidden = false; cout.replaceChildren(el('div', 'mxp-empty', 'Search failed. Check the connection.')); });
      }, 250);
    });
  }

  /* WhatsApp screen: connection card + chat list from ajax/comms/wa_web_ajax.php */
  var ww = document.querySelector('[data-ww-list]');
  if (ww && SL.get) {
    var ajax = ww.getAttribute('data-ww-ajax'), chatUrl = ww.getAttribute('data-ww-chat'), filter = 'all', q = document.querySelector('[data-ww-q]');
    function ago(ts) { if (!ts) return ''; var m = Math.round((Date.now() / 1000 - ts) / 60); if (m < 1) return 'now'; if (m < 60) return m + ' min'; if (m < 1440) return Math.round(m / 60) + ' h'; if (m < 2880) return 'Yesterday'; return new Date(ts * 1000).toLocaleDateString(undefined, { day: 'numeric', month: 'short' }); }
    function ini(n) { return esc(n).split(/\s+/).filter(Boolean).map(function (w) { return w[0]; }).join('').slice(0, 2).toUpperCase() || '?'; }
    function draw(rows) {
      ww.replaceChildren();
      if (!rows.length) { ww.append(el('div', 'mxp-empty', q && q.value ? 'No chat matches.' : 'No chats yet. They appear here once the phone is linked and synced.')); return; }
      rows.forEach(function (c) {
        var a = el('a', 'mx-row' + (c.unread > 0 ? ' na-unr' : '')); a.href = chatUrl + encodeURIComponent(c.id);
        var av = el('span', 'mx-ava' + (c.group ? ' na-grp' : ''), c.name || c.customer ? ini(c.customer || c.name) : '?');
        var rm = el('span', 'mx-rm'), b = el('b', '', c.customer || c.name || c.phone || 'Unknown');
        if (c.locker) b.append(el('span', 'na-ctag', c.locker));
        var sm = el('small');
        if (c.from_me) { var tk = el('span', 'na-tk' + (c.ack === 'read' ? ' na-rd' : '')); tk.setAttribute('aria-label', c.ack === 'read' ? 'Read' : 'Delivered'); tk.innerHTML = '<i class="ic ic-sm i-check" aria-hidden="true"></i><i class="ic ic-sm i-check" aria-hidden="true"></i>'; sm.append(tk); }
        sm.append(document.createTextNode(c.preview || '')); rm.append(b, sm);
        var rr = el('span', 'mx-rr'); rr.append(el('small', '', ago(c.ts))); if (c.unread > 0) rr.append(el('span', 'mx-cnt na-wc', c.unread > 99 ? '99+' : c.unread));
        a.append(av, rm, rr); ww.append(a);
      });
    }
    function load(sync) {
      SL.get(ajax, { action: 'chats', filter: filter, q: q ? q.value.trim() : '', sync: sync ? '1' : '0' }).then(function (j) {
        if (!isOk(j)) { ww.replaceChildren(el('div', 'mxp-empty', j.message || 'Chats could not be read.')); return; }
        draw(j.rows || []);
        document.querySelectorAll('[data-ww-count]').forEach(function (em) { var n = (j.counts || {})[em.getAttribute('data-ww-count')] || 0; em.textContent = n ? ' ' + n : ''; });
      }).catch(function () { ww.replaceChildren(el('div', 'mxp-empty', 'Chats could not be read. Check the connection.')); });
    }
    document.querySelectorAll('[data-ww-filter]').forEach(function (b) { b.addEventListener('click', function () { filter = b.getAttribute('data-ww-filter'); document.querySelectorAll('[data-ww-filter]').forEach(function (x) { x.classList.toggle('on', x === b); x.setAttribute('aria-selected', String(x === b)); }); load(false); }); });
    if (q) { var t; q.addEventListener('input', function () { clearTimeout(t); t = setTimeout(function () { load(false); }, 250); }); }
    var st = document.querySelector('[data-ww-state]');
    if (st) SL.get(ajax, { action: 'state' }).then(function (j) {
      var b = st.querySelector('b'), s = st.querySelector('small'), dot = st.querySelector('.na-live');
      var labels = { connected: 'Connected', not_configured: 'Not set up', auth: 'Token refused', unreachable: 'Provider unreachable', qr: 'Waiting for the QR scan', disconnected: 'Phone not linked', loading: 'Starting' };
      var me = j.me || {};
      if (b) b.textContent = (labels[j.state] || esc(j.state || 'Unknown')) + (me.phone ? ' · +' + me.phone : '');
      if (s) s.textContent = (j.state === 'connected' ? 'UltraMsg · phone linked by QR' : (j.error || 'Link the phone on the full WhatsApp screen')) + ' · checked ' + ago(j.checked);
      if (dot) dot.style.background = j.state === 'connected' ? '' : 'var(--line-2)';
    }).catch(function () {});
    load(true);
    setInterval(function () { if (!document.hidden) load(false); }, 15000);
  }
})();
