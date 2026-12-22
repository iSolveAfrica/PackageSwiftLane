/* Find a setting (views/sl/phone/SetSearch.php): every word must match; titles count most. */
(function () {
  'use strict';
  var q = document.getElementById('ss-q'); if (!q) return;
  var $ = function (i) { return document.getElementById(i); }, all = JSON.parse($('ss-data').textContent);
  function norm(s) { return String(s || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/colour/g, 'color').replace(/\s+/g, ' ').trim(); }
  all.forEach(function (x) { x._t = norm(x.t); x._a = norm(x.t + ' ' + x.d + ' ' + x.kw); });
  function row(x) {
    var a = document.createElement(x.sheet ? 'button' : 'a'); a.className = 'mx-row' + (x.sheet ? ' o-row-btn' : '');
    if (x.sheet) { a.type = 'button'; a.setAttribute('data-sheet', x.sheet); a.setAttribute('aria-haspopup', 'dialog'); } else a.href = x.href;
    a.innerHTML = '<span class="mx-li"><i class="ic" aria-hidden="true"></i></span><span class="mx-rm"><b></b><small></small></span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i>';
    a.querySelector('.mx-li .ic').classList.add('i-' + x.icon); a.querySelector('b').textContent = x.t; a.querySelector('small').textContent = x.d; return a;
  }
  function run() {
    var w = norm(q.value).split(' ').filter(Boolean), hits = [];
    if (w.length) all.forEach(function (x) {
      var s = 0; for (var i = 0; i < w.length; i++) { if (x._a.indexOf(w[i]) < 0) return; s += x._t.indexOf(w[i]) === 0 ? 6 : (' ' + x._t).indexOf(' ' + w[i]) >= 0 ? 4 : x._t.indexOf(w[i]) >= 0 ? 2 : (' ' + x._a).indexOf(' ' + w[i]) >= 0 ? 1 : 0.2; }
      hits.push([s, x]);
    });
    hits.sort(function (a, b) { return b[0] - a[0] || a[1].t.length - b[1].t.length; });
    $('ss-idle').hidden = w.length > 0; $('ss-hits').hidden = !hits.length; $('ss-none').hidden = !w.length || hits.length > 0;
    $('ss-n').textContent = hits.length + (hits.length === 1 ? ' match' : ' matches') + (hits.length > 40 ? ', the best 40 below' : '');
    var l = $('ss-list'); l.textContent = ''; hits.slice(0, 40).forEach(function (h) { l.appendChild(row(h[1])); });
    try { history.replaceState(null, '', location.pathname + (q.value.trim() ? '?q=' + encodeURIComponent(q.value.trim()) : '')); } catch (e) {}
  }
  q.addEventListener('input', run); if (q.value) run(); else if (matchMedia('(hover:hover)').matches) q.focus();
})();
