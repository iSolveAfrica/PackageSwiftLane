/* One pickup code (pickup_codes.php?code=): show for 30 seconds, hide when the app goes to the background, replace. */
(function () {
  'use strict';
  var btn = document.querySelector('[data-jc-toggle]'), hid = document.querySelector('[data-jc-hid]'), sh = document.querySelector('[data-jc-shown]'), left = document.querySelector('[data-jc-left]');
  if (!btn || !hid || !sh) return;
  var t = null, end = 0;
  function set(on) {
    clearInterval(t); t = null; sh.hidden = !on; hid.hidden = on;
    btn.setAttribute('aria-expanded', String(on)); btn.querySelector('span').textContent = on ? 'Hide code' : 'Show code';
    if (!on) return;
    end = Date.now() + 30000; left.textContent = '30';
    t = setInterval(function () { var s = Math.ceil((end - Date.now()) / 1000); if (s <= 0) set(false); else left.textContent = String(s); }, 500);
  }
  btn.addEventListener('click', function () { set(sh.hidden); });
  document.addEventListener('visibilitychange', function () { if (document.hidden) set(false); });
  document.addEventListener('sl:done', function (e) {
    if (!e.target.matches('[data-jc-new]') || !e.detail || !e.detail.success) return;
    e.detail.redirect = 'pickup_codes.php?code=' + encodeURIComponent(e.detail.code_id) + '&new=1';
  });
})();
