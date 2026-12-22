/* Customer menu (views/sl/phone/CustomerMenu.php): search every page as you type, pin pages, and the pages opened last.
   Pins and recent pages are kept on this phone only (sl-ca-pins, sl-ca-recent): page addresses, nothing personal. */
(function () {
  'use strict';
  var q = document.querySelector('[data-cm-q]'); if (!q) return;
  var $ = function (s) { return document.querySelector(s); };
  var seen = {}, all = Array.prototype.map.call(document.querySelectorAll('[data-cm-row]'), function (a) {
    var g = a.closest('details'), t = g && g.querySelector('summary span:not(.mx-gi)');
    return { h: a.getAttribute('href'), i: a.dataset.icon, t: a.querySelector('.mx-rm b').textContent, g: t ? t.textContent : '', w: a.dataset.words || '' };
  }).filter(function (r) { if (seen[r.h]) return false; seen[r.h] = 1; return true; });
  function load(k) { try { var v = JSON.parse(localStorage.getItem(k) || 'null'); return Array.isArray(v) ? v : null; } catch (e) { return null; } }
  function save(k, v) { try { localStorage.setItem(k, JSON.stringify(v)); } catch (e) {} }
  function by(h) { return all.filter(function (r) { return r.h === h; })[0]; }
  var start = []; try { start = JSON.parse($('[data-cm-pins]').dataset.start || '[]'); } catch (e) {}
  function pins() { return (load('sl-ca-pins') || start).filter(by); }
  function el(tag, cls, text) { var e = document.createElement(tag); if (cls) e.className = cls; if (text != null) e.textContent = text; return e; }
  function ic(name, sm) { var i = el('i', 'ic ' + (sm ? 'ic-sm ' : '') + 'i-' + name); i.setAttribute('aria-hidden', 'true'); return i; }
  function row(r) {
    var d = el('div', 'mx-row'), a = el('a', 'v2-ra'), li = el('span', 'mx-li'), m = el('span', 'mx-rm'), on = pins().indexOf(r.h) >= 0, p = el('button', 'v2-pin' + (on ? ' on' : ''));
    a.href = r.h; li.appendChild(ic(r.i)); m.appendChild(el('b', '', r.t)); m.appendChild(el('small', '', r.g)); a.appendChild(li); a.appendChild(m);
    p.type = 'button'; p.dataset.pin = r.h; p.setAttribute('aria-pressed', String(on)); p.setAttribute('aria-label', (on ? 'Unpin ' : 'Pin ') + r.t); p.appendChild(ic('star', 1));
    d.appendChild(a); d.appendChild(p); return d;
  }
  function fill(box, list) { box.textContent = ''; list.forEach(function (r) { box.appendChild(row(r)); }); }
  function draw() {
    var box = $('[data-cm-pins]'); box.textContent = '';
    pins().map(by).forEach(function (r) { var a = el('a'), s = el('span'); a.href = r.h; s.appendChild(ic(r.i)); a.appendChild(s); a.appendChild(el('small', '', r.t)); box.appendChild(a); });
    $('[data-cm-pintxt]').textContent = load('sl-ca-pins') ? (pins().length ? 'Tap a star to change' : 'Tap a star to pin a page') : 'Suggested for you';
    var rec = (load('sl-ca-recent') || []).map(by).filter(Boolean).slice(0, 3);
    fill($('[data-cm-recent]'), rec); $('[data-cm-rec]').hidden = !rec.length;
  }
  function find() {
    var t = q.value.trim().toLowerCase(), words = t.split(/\s+/);
    $('[data-cm-found]').hidden = !t; $('[data-cm-rest]').hidden = !!t;
    if (!t) return;
    var hit = all.filter(function (r) { var s = (r.t + ' ' + r.w).toLowerCase(); return words.every(function (w) { return s.indexOf(w) >= 0; }); });
    fill($('[data-cm-list]'), hit); $('[data-cm-list]').hidden = !hit.length; $('[data-cm-none]').hidden = !!hit.length;
    $('[data-cm-count]').textContent = hit.length === 1 ? '1 page' : hit.length + ' pages';
  }
  q.addEventListener('input', find);
  document.addEventListener('click', function (e) {
    var p = e.target.closest('[data-pin]'), a = e.target.closest('.mx-body a[href]');
    if (p) {
      var list = pins(), h = p.dataset.pin, at = list.indexOf(h);
      if (at >= 0) list.splice(at, 1); else { list.unshift(h); list = list.slice(0, 8); }
      save('sl-ca-pins', list); draw(); find();
      var again = document.querySelector((q.value.trim() ? '[data-cm-list]' : '[data-cm-recent]') + ' [data-pin="' + CSS.escape(h) + '"]'); if (again) again.focus();
      return;
    }
    if (e.target.closest('[data-cm-clear]')) { q.value = ''; find(); q.focus(); return; }
    if (a && by(a.getAttribute('href'))) save('sl-ca-recent', [a.getAttribute('href')].concat((load('sl-ca-recent') || []).filter(function (x) { return x !== a.getAttribute('href'); })).slice(0, 6));
  }, true);
  draw(); find();
})();
