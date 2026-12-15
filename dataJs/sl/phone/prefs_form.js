/* M-CPrefsLink: the design's switches and check chips drive the hidden checkboxes of the real form. */
(function () {
  var form = document.querySelector('form[data-pf]');
  if (!form) return;
  var input = function (k) { return form.querySelector('[data-pf-in="' + k + '"]'); };
  var count = function () {
    var n = form.querySelectorAll('[data-pf-in^="ev-"]:checked').length, el = form.querySelector('[data-pf-count]');
    if (el) el.textContent = n;
  };
  var none = function () {
    var on = input('opted_out_all') && input('opted_out_all').checked, body = form.querySelector('[data-pf-body]'), ban = form.querySelector('[data-pf-none-ban]');
    if (body) body.style.opacity = on ? '.5' : '';
    if (ban) ban.hidden = !on;
  };
  form.addEventListener('click', function (e) {
    var b = e.target.closest('[data-pf-sw],[data-pf-ck]');
    if (!b) return;
    e.preventDefault();
    var k = b.getAttribute('data-pf-sw') || b.getAttribute('data-pf-ck'), i = input(k);
    if (!i) return;
    i.checked = !i.checked;
    b.classList.toggle('on', i.checked);
    b.setAttribute('aria-checked', i.checked ? 'true' : 'false');
    count(); none();
  });
})();
