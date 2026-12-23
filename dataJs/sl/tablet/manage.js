/* Manage, people, checks and settings on a tablet: small things the shared tablet script does not do. */
(function () {
  'use strict';
  /* a list that is loaded with the page starts at the chosen row; on a small tablet the chosen row opens its detail */
  document.querySelectorAll('[data-mg-seen]').forEach(function (l) {
    var on = l.querySelector('.lr.on'); if (!on) return;
    if (on.offsetTop + on.offsetHeight > l.clientHeight) l.scrollTop = on.offsetTop - l.clientHeight / 3;
    if (/[?&](role|dept|user|sel|m)=|tab=(members|log)/.test(location.search)) document.getElementById('sl-app').classList.add('drill');
  });

  /* Logs: the chosen line shows beside the list (the shared script fills it) */
  var pane = document.querySelector('[data-lc-pane]'), wide = function () { return !document.getElementById('sl-app').classList.contains('sm'); };
  if (pane) {
    var quiet = false, first = function () { var b = document.querySelector('[data-tb-part="list"] [data-lc-id]'), bar = pane.querySelector('.mg-act'); if (!b || !wide()) { pane.querySelector('.mg-pick').hidden = false; pane.querySelector('.mg-body').hidden = true; if (bar) bar.hidden = true; } if (b && wide()) { quiet = true; b.click(); quiet = false; b.blur(); var r = b.closest('.rows'); if (r) r.scrollTop = 0; } };
    document.addEventListener('click', function (e) {
      var b = e.target.closest('[data-lc-id]'); if (!b) return;
      document.querySelectorAll('[data-lc-id].on').forEach(function (x) { x.classList.remove('on'); x.removeAttribute('aria-current'); });
      b.classList.add('on'); b.setAttribute('aria-current', 'true');
      pane.querySelector('.mg-pick').hidden = true; pane.querySelector('.mg-body').hidden = false; var bar = pane.querySelector('.mg-act'); if (bar) bar.hidden = false;
      if (!quiet) document.getElementById('sl-app').classList.add('drill');
    });
    document.addEventListener('tb:swap', first); first();
  }

  /* Who is online: a visit opens in the pane beside the list; the list is written again every few seconds */
  var live = document.querySelector('.mg-live');
  if (live) {
    var cur = '', box = live.querySelector('.mg-frame'), set = function () {
      live.querySelectorAll('a.mx-row').forEach(function (a) { a.setAttribute('data-tb-frame', 'visit'); var on = a.getAttribute('href') === cur; if (a.classList.contains('on') !== on) a.classList.toggle('on', on); });
      var a = !cur && wide() && live.querySelector('.rows:not([hidden]) a.mx-row'); if (a) { a.click(); document.getElementById('sl-app').classList.remove('drill'); }
    };
    window.addEventListener('click', function (e) { var a = e.target.closest && e.target.closest('.mg-live a.mx-row'); if (a) { cur = a.getAttribute('href'); box.classList.add('has'); live.querySelectorAll('a.mx-row.on').forEach(function (x) { x.classList.remove('on'); }); } }, true);
    new MutationObserver(set).observe(live.querySelector('.tl'), { childList: true, subtree: true }); set();
  }

  /* Forensics: the steps of one parcel; a question from the list; the file follows the chosen day or filter */
  function step(i, box) {
    var dots = box.querySelectorAll('[data-mg-step]'); if (!dots[i]) return;
    dots.forEach(function (b, k) { b.classList.toggle('on', k === i); b.setAttribute('aria-pressed', String(k === i)); });
    box.querySelectorAll('[data-mg-card]').forEach(function (c) { c.hidden = +c.getAttribute('data-mg-card') !== i; });
    ends();
  }
  function ends() { // no step before the first or after the last
    var dots = [].slice.call(document.querySelectorAll('[data-mg-step]')), on = dots.findIndex(function (b) { return b.classList.contains('on'); });
    document.querySelectorAll('[data-mg-go]').forEach(function (g) { var k = on + +g.getAttribute('data-mg-go'); g.disabled = k < 0 || k >= dots.length; });
  }
  ends(); document.addEventListener('tb:swap', ends);
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-mg-step]'), g = e.target.closest('[data-mg-go]'), s = e.target.closest('[data-mg-say]'), box = document.querySelector('main');
    if (b) step(+b.getAttribute('data-mg-step'), box);
    if (g) { var on = box.querySelector('[data-mg-step].on'); step((on ? +on.getAttribute('data-mg-step') : 0) + +g.getAttribute('data-mg-go'), box); }
    if (s) { var t = document.querySelector('[data-lx-ask] textarea'); t.value = s.textContent; t.focus(); }
  });
  document.addEventListener('tb:swap', function () { var a = document.querySelector('[data-mg-csv]'); if (!a) return; var q = new URLSearchParams(location.search); q.delete('page'); q.set('export', 'csv'); a.href = location.pathname + '?' + q; });
})();
