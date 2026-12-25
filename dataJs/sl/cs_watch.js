/* Live Watch (views/sl/pages/CsWatch.php): the board again every 20 seconds, only while the page is looked at. */
(function () {
  'use strict';
  var box = document.getElementById('cw-board');
  if (!box) return;
  function load() {
    if (document.hidden) return;
    fetch('ajax/support/desk_ajax.php?action=watch', { credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } })
      .then(function (r) { return r.json(); }).then(function (j) {
        if (!j.ok || j.html === box.innerHTML) return;
        var a = box.contains(document.activeElement) && document.activeElement.getAttribute('href');
        box.innerHTML = j.html;
        if (a) { var n = box.querySelector('a[href="' + a + '"]'); if (n) n.focus(); }
      }).catch(function () {});
  }
  setInterval(load, 20000);
  document.addEventListener('visibilitychange', load);
}());
