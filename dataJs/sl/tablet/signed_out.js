/* Tablet sign-up (views/sl/tablet/SignUp.php): one form in three steps. The next step opens when the fields of this one are right. */
(function () {
  'use strict';
  var form = document.getElementById('su-form'); if (!form) return;
  var steps = Array.prototype.slice.call(form.querySelectorAll('[data-so-step]')), at = 0;
  function show(n) {
    at = n; steps.forEach(function (s, i) { s.hidden = i !== n; });
    document.querySelectorAll('[data-so-go]').forEach(function (b, i) { b.parentNode.className = i < n ? 'ok' : (i === n ? 'on' : ''); if (i === n) b.setAttribute('aria-current', 'step'); else b.removeAttribute('aria-current'); });
    var s = document.querySelector('[data-so-scroll]'); if (s) s.scrollTop = 0;
  }
  /* true when steps 0..to are filled in; otherwise the first wrong field is shown */
  function right(to) {
    for (var i = 0; i <= to; i++) {
      var bad = steps[i].querySelector(':invalid'); if (!bad) continue;
      if (i !== at) show(i); bad.reportValidity(); return false;
    }
    return true;
  }
  var a = form.elements.pass, b = form.elements.pass2;
  function same() { b.setCustomValidity(b.value && b.value !== a.value ? 'The passwords are not the same' : ''); }
  a.addEventListener('input', same); b.addEventListener('input', same);
  form.addEventListener('click', function (e) {
    if (e.target.closest('[data-so-next]')) { if (right(at)) { show(at + 1); var f = steps[at].querySelector('input,select'); if (f) f.focus(); } return; }
    if (!e.target.closest('[type=submit]')) return;
    if (at < steps.length - 1) { e.preventDefault(); if (right(at)) show(at + 1); } else if (!right(at)) e.preventDefault();
  });
  document.addEventListener('click', function (e) { var g = e.target.closest('[data-so-go]'); if (!g) return; var n = +g.getAttribute('data-so-go'); if (n <= at || right(n - 1)) show(n); });
})();
