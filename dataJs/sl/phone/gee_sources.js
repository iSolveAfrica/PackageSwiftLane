/* Helpful / Not right on one of Mr. GEE's answers (views/sl/phone/GeeSources.php): customer_ajax.php action=king_vote. */
document.addEventListener('click', function (e) {
  'use strict';
  var b = e.target.closest('[data-gs-vote]'); if (!b || !window.SL) return;
  var up = b.getAttribute('data-gs-vote') === '1', both = document.querySelectorAll('[data-gs-vote]');
  both.forEach(function (x) { x.disabled = true; });
  SL.post('ajax/support/customer_ajax.php', { action: 'king_vote', id: b.getAttribute('data-id'), helpful: up ? 1 : 0 }).then(function (j) {
    if (!j.ok) throw new Error(j.error || 'Not saved. Please try again.');
    document.getElementById('gs-ask').hidden = true; document.getElementById(up ? 'gs-ok' : 'gs-no').hidden = false;
  }).catch(function (x) { both.forEach(function (y) { y.disabled = false; }); SL.toast(x.message || 'Not saved. Please try again.', true); });
});
