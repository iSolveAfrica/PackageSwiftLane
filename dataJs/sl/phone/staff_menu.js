/* Staff menu (views/sl/phone/Menu.php) and "Your menu" on the staff home (Main.php): search every page as you type, pin
   pages, the pages opened last, and which groups are open. Kept on this phone only, per person: page addresses, nothing else. */
(function () {
  'use strict';
  var rows = document.querySelectorAll('[data-sm-row]'); if (!rows.length) return;
  var $ = function (s) { return document.querySelector(s); }, me = $('[data-sm-me]'), key = 'sl-sm-' + (me ? me.getAttribute('data-sm-me') : '') + '-';
  var seen = {}, all = Array.prototype.map.call(rows, function (a) {
    var g = a.closest('[data-sm-group]');
    return { h: a.getAttribute('href'), i: a.dataset.icon, t: a.querySelector('.mx-rm b').textContent, g: g ? g.getAttribute('data-sm-group') : '', w: a.dataset.words || '' };
  }).filter(function (r) { if (seen[r.h]) return false; seen[r.h] = 1; return true; });
  function load(k) { try { var v = JSON.parse(localStorage.getItem(key + k) || 'null'); return Array.isArray(v) ? v : null; } catch (e) { return null; } }
  function save(k, v) { try { localStorage.setItem(key + k, JSON.stringify(v)); } catch (e) {} }
  function by(h) { return all.filter(function (r) { return r.h === h; })[0]; }

  /* pages opened from here, newest first */
  document.addEventListener('click', function (e) {
    var a = e.target.closest('.mx-body a[href]'), h = a && a.getAttribute('href');
    if (h && by(h)) save('recent', [h].concat((load('recent') || []).filter(function (x) { return x !== h; })).slice(0, 8));
  }, true);

  var q = $('[data-sm-q]'); if (!q) return; /* the home screen only records */

  /* groups stay the way they were left */
  var groups = document.querySelectorAll('[data-sm-group]'), was = load('open');
  if (was) groups.forEach(function (g) { g.open = was.indexOf(g.getAttribute('data-sm-group')) >= 0; });
  groups.forEach(function (g) { g.addEventListener('toggle', function () { save('open', Array.prototype.filter.call(groups, function (x) { return x.open; }).map(function (x) { return x.getAttribute('data-sm-group'); })); }); });

  var start = []; try { start = JSON.parse($('[data-sm-pins]').dataset.start || '[]'); } catch (e) {}
  function pins() { return (load('pins') || start).filter(by); }
  function el(tag, cls, text) { var e = document.createElement(tag); if (cls) e.className = cls; if (text != null) e.textContent = text; return e; }
  function ic(name, sm) { var i = el('i', 'ic ' + (sm ? 'ic-sm ' : '') + name); i.setAttribute('aria-hidden', 'true'); return i; }
  function row(r) {
    var d = el('div', 'mx-row'), a = el('a', 'v2-ra'), li = el('span', 'mx-li'), m = el('span', 'mx-rm'), on = pins().indexOf(r.h) >= 0, p = el('button', 'v2-pin' + (on ? ' on' : ''));
    a.href = r.h; li.appendChild(ic(r.i)); m.appendChild(el('b', '', r.t)); m.appendChild(el('small', '', r.g)); a.appendChild(li); a.appendChild(m);
    p.type = 'button'; p.dataset.pin = r.h; p.setAttribute('aria-pressed', String(on)); p.setAttribute('aria-label', (on ? 'Unpin ' : 'Pin ') + r.t); p.appendChild(ic('i-star', 1));
    d.appendChild(a); d.appendChild(p); return d;
  }
  function fill(box, list) { box.textContent = ''; list.forEach(function (r) { box.appendChild(row(r)); }); }
  function draw() {
    var box = $('[data-sm-pins]'), list = pins(); box.textContent = ''; box.hidden = !list.length;
    list.map(by).forEach(function (r) { var a = el('a'), s = el('span'); a.href = r.h; s.appendChild(ic(r.i)); a.appendChild(s); a.appendChild(el('small', '', r.t)); box.appendChild(a); });
    $('[data-sm-pintxt]').textContent = !load('pins') ? 'Suggested for you' : (list.length ? 'Tap a star to change' : 'Tap a star to pin a page');
    var rec = (load('recent') || []).map(by).filter(Boolean).slice(0, 3);
    fill($('[data-sm-recent]'), rec); $('[data-sm-rec]').hidden = !rec.length;
  }
  function find() {
    var t = q.value.trim().toLowerCase(), words = t.split(/\s+/);
    $('[data-sm-found]').hidden = !t; $('[data-sm-rest]').hidden = !!t;
    if (!t) return;
    var hit = all.filter(function (r) { var s = (r.t + ' ' + r.g + ' ' + r.w).toLowerCase(); return words.every(function (w) { return s.indexOf(w) >= 0; }); });
    hit.sort(function (a, b) { return (b.t.toLowerCase().indexOf(t) >= 0) - (a.t.toLowerCase().indexOf(t) >= 0); });
    fill($('[data-sm-list]'), hit); $('[data-sm-list]').hidden = !hit.length; $('[data-sm-none]').hidden = !!hit.length;
    $('[data-sm-count]').textContent = hit.length === 1 ? '1 page' : hit.length + ' pages';
  }
  q.addEventListener('input', find);
  document.addEventListener('click', function (e) {
    var p = e.target.closest('[data-pin]');
    if (p) {
      var list = pins(), h = p.dataset.pin, at = list.indexOf(h);
      if (at >= 0) list.splice(at, 1); else { list.unshift(h); list = list.slice(0, 8); }
      save('pins', list); draw(); find();
      var again = document.querySelector((q.value.trim() ? '[data-sm-list]' : '[data-sm-recent]') + ' [data-pin="' + CSS.escape(h) + '"]'); if (again) again.focus();
      if (window.SL && SL.toast) SL.toast(at >= 0 ? 'Unpinned' : 'Pinned');
      return;
    }
    if (e.target.closest('[data-sm-clear]')) { q.value = ''; find(); q.focus(); }
  });
  draw(); find();
})();
