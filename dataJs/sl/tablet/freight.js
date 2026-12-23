/* Freight and customer screens of the tablet: a card that shows its record in a side panel (a[data-tb-swap][data-ft-open="panel"]),
   a panel that is open when the page arrives (main[data-ft-show="panel"]), and staff tasks (form[data-ft-form], [data-ft-act]),
   whose endpoint answers {ok}. */
(function () {
  'use strict';
  var want = '', from = null, SL = window.SL || {};
  document.addEventListener('click', function (e) { var a = e.target.closest('a[data-ft-open]'); want = a ? a.getAttribute('data-ft-open') : ''; from = a; }, true);
  document.addEventListener('tb:swap', function () { if (want && SL.sheet) SL.sheet(want, from && from.isConnected ? from : null); want = ''; });
  addEventListener('load', function () { var m = document.querySelector('main[data-ft-show]'), s = m && m.getAttribute('data-ft-show'); if (s && window.SL && window.SL.sheet) window.SL.sheet(s); });
  /* typed in pounds, saved in kilos: form[data-ft-kg="field"]. A form that also names its unit is changed only when that is kg. */
  document.addEventListener('formdata', function (e) {
    var n = e.target.getAttribute && e.target.getAttribute('data-ft-kg'), v = n && parseFloat(e.formData.get(n)), u = n && e.formData.get('capacity_unit');
    if (v && (u === null || u === 'kg')) e.formData.set(n, (Math.round(v / 2.20462262 * 100) / 100).toString());
  });
  function send(url, data, el, word) {
    if (el.getAttribute('aria-busy') === 'true') return;
    el.setAttribute('aria-busy', 'true');
    window.SL.post(url, data).then(function (j) {
      if (j.ok !== true && j.success !== true) throw new Error(j.error || j.message || 'Not saved. Please try again.');
      window.SL.toast(word || 'Saved'); setTimeout(function () { location.reload(); }, 400);
    }).catch(function (x) { el.removeAttribute('aria-busy'); window.SL.toast(x.message || 'Not saved. Please try again.', true); });
  }
  document.addEventListener('submit', function (e) { var f = e.target; if (!f.matches('form[data-ft-form]')) return; e.preventDefault(); send(f.getAttribute('action'), new FormData(f), f, f.getAttribute('data-ok')); });
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-ft-act]'), d = {}; if (!b) return;
    Array.prototype.forEach.call(b.attributes, function (a) { if (a.name.indexOf('data-p-') === 0) d[a.name.slice(7)] = a.value; });
    send(b.getAttribute('data-ft-act'), d, b, b.getAttribute('data-ok'));
  });
  /* the card beside the add form shows what is typed */
  var f = document.querySelector('form[data-ft-card]'), n = document.querySelector('[data-ft-name]'), l = document.querySelector('[data-ft-line]');
  function card() {
    var v = function (k) { var x = f.elements.namedItem(k); return x && x.value ? x.value.trim() : ''; };
    n.textContent = (v('fname') + ' ' + v('lname')).trim() || n.getAttribute('data-empty');
    l.textContent = v('phone') || l.getAttribute('data-empty');
  }
  if (f && n && l) { f.addEventListener('input', card); f.addEventListener('reset', function () { setTimeout(card, 0); }); addEventListener('load', function () { setTimeout(card, 300); }); }
})();
