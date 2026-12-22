/* Postal recovery (views/sl/phone/DevPostal.php): copy the export query. */
document.addEventListener('click', function (e) {
  'use strict';
  var b = e.target.closest('[data-ps-copy]'); if (!b) return;
  var t = document.querySelector(b.getAttribute('data-ps-copy'));
  function done(ok) {
    if (!ok) { var r = document.createRange(); r.selectNodeContents(t); var s = getSelection(); s.removeAllRanges(); s.addRange(r); try { ok = document.execCommand('copy'); } catch (x) { ok = false; } }
    if (window.SL && SL.toast) SL.toast(ok ? 'Copied' : 'Hold the text to copy it', !ok);
  }
  if (navigator.clipboard) navigator.clipboard.writeText(t.textContent).then(function () { done(true); }, function () { done(false); }); else done(false);
});
