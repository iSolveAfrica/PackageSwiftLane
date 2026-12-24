/* Protected areas: an answer { error: 'protected_locked' } (helpers/ajax_guard.php require_protected) means the password
 * confirmation ran out. A page with the lock box (views/sl/inc/protected_chrome.php) shows it; any other page (phone,
 * tablet, Shield) reloads and the server asks, but never over something the person has typed. */
(function () {
  'use strict';
  var real = window.fetch, dirty = false, gone = false;
  if (!real) return;
  document.addEventListener('input', function (e) { if (!e.target.closest('[data-pz-idle]')) dirty = true; }, true);
  function reload() { if (!gone) { gone = true; location.reload(); } }
  window.fetch = function (url, opt) {
    return real.apply(window, arguments).then(function (r) {
      if (r.status === 401) {
        r.clone().json().then(function (j) {
          if (!j || j.error !== 'protected_locked') return;
          if (document.querySelector('[data-pz-idle]')) document.dispatchEvent(new CustomEvent('sl:protected-locked'));
          else if (!dirty) reload(); // otherwise the message of the answer says what to do
        }).catch(function () {});
      }
      return r;
    });
  };
  // unlocked again: live panels have stopped, so load the page afresh unless a form is being filled in
  document.addEventListener('sl:protected-unlocked', function () { if (!dirty) reload(); });
})();
