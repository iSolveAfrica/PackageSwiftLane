/* Sign-in screens: after a real sign-out, what this phone kept for the person goes too (drafts, the route copy, recent
   searches and pages). logout.php leaves the short-lived cookie that says so; after a session that ended by itself the drafts
   stay, so the person can carry on. The privacy lock does not ask again right after signing in. */
(function () {
  'use strict';
  try {
    sessionStorage.setItem('sl.lock.ok', '1');
    if (!/(?:^|; )sl_out=1/.test(document.cookie)) return;
    var gone = /^(sl\.draft\.|sl\.rider\.route$|sl-ds-|sl-sm-.*-recent$|sl-ca-recent$)/;
    Object.keys(localStorage).forEach(function (k) { if (gone.test(k)) localStorage.removeItem(k); });
    document.cookie = 'sl_out=; path=/; max-age=0; samesite=lax';
  } catch (e) {}
})();
