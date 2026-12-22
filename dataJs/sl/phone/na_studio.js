/* Notification studio on a phone: preview, save, reset and test one message (ajax/comms/automation_ajax.php, as the web editor). */
(function () {
  'use strict';
  var f = document.getElementById('na-studio'), SL = window.SL; if (!f || !SL) return;
  var S = {}, box = f.querySelector('[data-na-body]'), pv = f.querySelector('[data-na-pv]'), ch = f.getAttribute('data-channel');
  try { S = JSON.parse(document.getElementById('na-st-sample').textContent); } catch (e) {}
  function fill(t) { return t.replace(/\{([a-z0-9_]+)\}/gi, function (m, k) { return S[k] != null ? S[k] : m; }); }
  function send(action, b, then) {
    var d = {}; new FormData(f).forEach(function (v, k) { d[k] = v; }); d.action = action; b.disabled = true;
    SL.post(f.getAttribute('action'), d).then(function (j) { SL.toast(j.message || (j.success ? 'Done' : 'Not done'), !j.success); if (j.success && then) then(); })
      .catch(function (e) { SL.toast(e.message || 'No connection. Try again.', true); }).finally(function () { b.disabled = false; });
  }
  function again() { setTimeout(function () { location.reload(); }, 600); }
  if (box) box.addEventListener('input', function () { pv.textContent = box.value ? fill(box.value) : 'No text yet.'; });
  f.querySelector('[data-na-go]').addEventListener('change', function () { location.href = this.value; });
  f.addEventListener('submit', function (e) { e.preventDefault(); if (box) send(ch === 'inapp' ? 'inapp_save' : 'template_save', f.querySelector('[type="submit"]'), again); });
  f.addEventListener('click', function (e) {
    var t = e.target.closest('[data-na-test]'), r = e.target.closest('[data-na-reset]');
    if (t) send('test_send', t);
    if (r) send(ch === 'inapp' ? 'inapp_reset' : 'template_reset', r, again);
  });
})();
