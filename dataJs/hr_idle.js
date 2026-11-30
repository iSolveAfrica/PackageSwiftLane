"use strict";
// Idle logout (HR & Payroll › Settings › Work sign-in & security). Warns before
// the limit and signs out on time; the server enforces the same limit
// (helpers/hr_access.php). Activity is reported at most once a minute.
(function () {
    var C = window.SL_IDLE;
    if (!C || !C.minutes) { return; }
    var limit = C.minutes * 60 * 1000, warnAt = Math.max(0, limit - (C.warn || 0) * 1000), last = Date.now(), lastPing = Date.now(), box = null, done = false;
    var meta = function (n) { var m = document.querySelector('meta[name="' + n + '"]'); return m ? m.content : ''; };
    function post(url) {
        var fd = new FormData();
        fd.append(meta('csrf-param') || '_csrf_token', meta('csrf-token'));
        return fetch(url, { method: 'POST', body: fd, credentials: 'same-origin', headers: { 'X-CSRF-Token': meta('csrf-token') }, keepalive: true });
    }
    function activity() {
        if (done) { return; }
        last = Date.now();
        if (box) { box.remove(); box = null; }
        if (Date.now() - lastPing > 60000) { lastPing = Date.now(); post(C.ping).catch(function () {}); }
    }
    ['mousemove', 'mousedown', 'keydown', 'touchstart', 'scroll', 'wheel'].forEach(function (e) { window.addEventListener(e, activity, { passive: true }); });
    document.addEventListener('visibilitychange', function () { if (!document.hidden) { tick(); } });
    function tick() {
        if (done) { return; }
        var idle = Date.now() - last;
        if (idle >= limit) {
            done = true;
            post(C.logout).finally(function () { location.href = (C.base || '') + 'login.php?idle=1'; });
            return;
        }
        if (idle >= warnAt && !box && C.warn) {
            box = document.createElement('div');
            box.setAttribute('role', 'alertdialog');
            box.setAttribute('aria-live', 'assertive');
            box.style.cssText = 'position:fixed;right:16px;bottom:16px;z-index:10000;max-width:320px;background:var(--ink,#161615);color:var(--inverse,#fff);padding:14px 16px;border-radius:14px;box-shadow:0 12px 30px rgba(0,0,0,.25);font:15px/1.4 var(--font,sans-serif)';
            box.innerHTML = '<b>Still there?</b><div style="margin:4px 0 10px">You will be signed out soon because there was no activity.</div><button type="button" style="height:36px;padding:0 14px;border:0;border-radius:9px;background:var(--inverse,#fff);color:var(--ink,#161615);font-weight:600;cursor:pointer">Stay signed in</button>';
            box.querySelector('button').addEventListener('click', function () { lastPing = 0; activity(); });
            document.body.appendChild(box);
        }
    }
    setInterval(tick, 5000);
})();
