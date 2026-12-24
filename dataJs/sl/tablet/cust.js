/* Customer screens on a tablet: the map comes closer around the parcel. */
(function () {
  'use strict';
  document.addEventListener('click', function (e) {
    var b = e.target.closest && e.target.closest('[data-cu-zoom]');
    if (!b) return;
    var box = b.closest('.cu-full'), step = b.getAttribute('data-cu-zoom') === 'in' ? 1 : -1;
    var level = Math.max(0, Math.min(4, (+box.dataset.zoom || 0) + step)), k = Math.pow(1.5, level);
    box.dataset.zoom = level;
    box.querySelectorAll('.cu-map svg').forEach(function (s) {
      if (!s.dataset.vb) {
        s.dataset.vb = s.getAttribute('viewBox');
        s.querySelectorAll('g[transform]').forEach(function (g) { g.dataset.t = g.getAttribute('transform'); });
      }
      var v = s.dataset.vb.split(' ').map(Number), at = s.dataset.at.split(' ').map(Number), w = v[2] / k, h = v[3] / k;
      // the parcel stays where it is on the screen
      s.setAttribute('viewBox', [at[0] - (at[0] - v[0]) / k, at[1] - (at[1] - v[1]) / k, w, h].join(' '));
      s.querySelectorAll('g[transform]').forEach(function (g) {
        g.setAttribute('transform', g.dataset.t.replace(/scale\(([\d.]+)\)/, function (_, n) { return 'scale(' + n / k + ')'; }));
      });
    });
    box.querySelector('[data-cu-zoom="in"]').disabled = level === 4;
    box.querySelector('[data-cu-zoom="out"]').disabled = level === 0;
  });
})();

/* A pickup code is shown for half a minute, and hidden when the app goes to the background. */
(function () {
  'use strict';
  var timer = null;
  function set(box, on) {
    var d = box.querySelector('[data-c]'), b = box.querySelector('[data-cu-show]'), code = d.getAttribute('data-c');
    d.querySelectorAll('i').forEach(function (i, n) { i.textContent = on ? code.charAt(n) : '\u2022'; });
    d.setAttribute('aria-label', on ? 'Code ' + code.split('').join(' ') : 'Code hidden');
    b.textContent = on ? 'Hide code' : 'Show code';
    b.setAttribute('aria-expanded', String(on));
    clearTimeout(timer);
    if (on) timer = setTimeout(function () { set(box, false); }, 30000);
  }
  document.addEventListener('click', function (e) {
    var b = e.target.closest && e.target.closest('[data-cu-show]');
    if (b) set(b.closest('[data-cu-code]'), b.getAttribute('aria-expanded') !== 'true');
  });
  document.addEventListener('visibilitychange', function () {
    if (document.hidden) document.querySelectorAll('[data-cu-code]').forEach(function (x) { set(x, false); });
  });
})();

/* The quote: the slider writes the weight, and the box has the shape of the parcel. */
(function () {
  'use strict';
  var form = document.getElementById('quote-form'), svg = form && form.querySelector('[data-cu-box]');
  if (!svg) return;
  var range = form.querySelector('[data-cu-range]'), weight = document.getElementById(range.getAttribute('data-cu-range'));
  function fill() { range.style.setProperty('--v', range.value * 2 + '%'); }
  range.addEventListener('input', function () { weight.value = +range.value ? range.value : ''; fill(); });
  weight.addEventListener('input', function () { range.value = weight.value || 0; fill(); });
  fill();
  function draw() {
    var l = +form.elements.l.value || 14, w = +form.elements.w.value || 10, h = +form.elements.h.value || 6, c = Math.cos(Math.PI / 6), s = .5;
    var k = Math.min(230 / ((l + w) * c), 136 / ((l + w) * s + h)), ox = 130 - (l - w) * c * k / 2, oy = 75 - ((l + w) * s + h) * k / 2;
    function p(x, y, z) { return (ox + (x - y) * c * k).toFixed(1) + ' ' + (oy + ((x + y) * s + h - z) * k).toFixed(1); }
    function d(a) { return 'M' + a.join('L') + 'Z'; }
    var f = svg.querySelectorAll('path'), a = w * .4, b = w * .6;
    f[0].setAttribute('d', d([p(0, w, h), p(l, w, h), p(l, w, 0), p(0, w, 0)]));
    f[1].setAttribute('d', d([p(l, 0, h), p(l, w, h), p(l, w, 0), p(l, 0, 0)]));
    f[2].setAttribute('d', d([p(0, 0, h), p(l, 0, h), p(l, w, h), p(0, w, h)]));
    f[3].setAttribute('d', d([p(0, a, h), p(l, a, h), p(l, a, h * .7), p(l, b, h * .7), p(l, b, h), p(0, b, h)]));
  }
  form.addEventListener('input', draw);
  draw();
})();

/* Booking a shipment: the lists new_shipment.js fills are shown as cards. */
(function () {
  'use strict';
  var form = document.getElementById('pns-form');
  if (!form) return;
  var to = form.getAttribute('data-cu-to');
  form.querySelectorAll('[data-cu-cards]').forEach(function (box) {
    var sel = document.getElementById(box.getAttribute('data-cu-cards')), icon = box.getAttribute('data-icon'), rec = sel.id === 'cu-rec';
    function el(tag, cls, text) { var x = document.createElement(tag); if (cls) x.className = cls; if (text) x.textContent = text; return x; }
    function link(href, title, i) { var a = el('a', 'cu-ch cu-nw'), g = el('span', 'gi'); a.href = href; g.innerHTML = '<i class="ic i-' + i + '" aria-hidden="true"></i>'; a.append(g, el('b', '', title)); return a; }
    function draw() {
      var had = box.contains(document.activeElement);
      box.textContent = '';
      Array.prototype.forEach.call(sel.options, function (o) {
        if (!o.value) { if (sel.options.length === 1 && !rec) box.append(el('span', 'cu-mu', o.textContent)); return; }
        var on = o.selected, b = el('button', 'cu-ch' + (on ? ' on' : '')), cut = o.textContent.split(rec ? /\s*[·|(]\s*/ : /,\s*/), name = cut.shift().trim() || 'No name', t = el('span', 'tx'), g = el('span', icon ? 'gi' : 'av');
        b.type = 'button'; b.setAttribute('role', 'radio'); b.setAttribute('aria-checked', on ? 'true' : 'false'); b.dataset.v = o.value;
        if (icon) g.innerHTML = '<i class="ic i-' + icon + '" aria-hidden="true"></i>'; else g.textContent = name.split(/\s+/).slice(0, 2).map(function (w) { return w.charAt(0); }).join('').toUpperCase();
        t.append(el('b', '', name)); if (cut.length) t.append(el('small', '', cut.join(', ').replace(/\)$/, '')));
        var k = el('span', 'cu-tk'); k.innerHTML = '<i class="ic i-check" aria-hidden="true"></i>'; b.append(g, t, k); box.append(b);
        if (on && had) b.focus();
      });
      if (rec) box.append(link('recipients_add.php', 'New person', 'plus'));
      if (sel.id === 'cu-sadr' && !sel.value) box.append(link('customers_profile_edit.php?edit=1', 'Add your address', 'plus'));
    }
    box.addEventListener('click', function (e) {
      var b = e.target.closest('button[data-v]');
      if (!b || b.dataset.v === sel.value) return;
      sel.value = b.dataset.v;
      sel.dispatchEvent(new Event('change', { bubbles: true }));
    });
    sel.addEventListener('change', draw);
    new MutationObserver(function () {
      if (rec && to && sel.querySelector('option[value="' + to + '"]')) { var v = to; to = ''; sel.value = v; sel.dispatchEvent(new Event('change', { bubbles: true })); return; }
      draw();
    }).observe(sel, { childList: true });
    draw();
  });
  var book = form.querySelector('[data-pns-book]'), more = form.querySelector('[data-cu-last]'), body = form.querySelector('.cu-sb');
  new MutationObserver(function () { more.hidden = book.hidden; body.scrollTop = 0; }).observe(book, { attributes: true, attributeFilter: ['hidden'] });
  var goes = form.querySelector('[data-pns-to]');
  new MutationObserver(function () { if (/^Pick /.test(goes.textContent)) goes.textContent = 'Not chosen'; }).observe(goes, { childList: true });
  if (/^Pick /.test(goes.textContent)) goes.textContent = 'Not chosen';
  form.querySelector('[data-pns-go]').addEventListener('click', function () { body.scrollTop = 0; });
})();

/* An answer: one vote each, and the thanks only after the server kept it. */
document.addEventListener('click', function (e) {
  'use strict';
  var b = e.target.closest && e.target.closest('[data-cu-vote] [data-v]');
  if (!b) return;
  var box = b.closest('[data-cu-vote]'), all = box.querySelectorAll('button');
  function lock(on) { all.forEach(function (x) { x.disabled = on; }); }
  lock(true);
  SL.post('ajax/support/customer_ajax.php', { action: 'kb_vote', id: box.getAttribute('data-cu-vote'), helpful: b.getAttribute('data-v') }).then(function (j) {
    if (!j || !j.ok) throw new Error((j && j.error) || 'Could not save your answer');
    SL.toast('Thank you');
  }).catch(function (x) { lock(false); SL.toast(x.message, true); });
});
