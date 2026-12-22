/* Smart search (views/sl/phone/LockerSearch.php): "Recent searches", kept on this phone only, per person. Only searches that found something. */
(function () {
  'use strict';
  var me = document.querySelector('[data-ds-me]'), box = document.querySelector('[data-ds-recent]'); if (!me || !box) return;
  var key = 'sl-ds-' + me.getAttribute('data-ds-me'), now = me.getAttribute('data-ds-q'), list = [];
  try { list = JSON.parse(localStorage.getItem(key) || '[]'); if (!Array.isArray(list)) list = []; } catch (e) { list = []; }
  function save() { try { localStorage.setItem(key, JSON.stringify(list)); } catch (e) {} }
  if (now) { list = [now].concat(list.filter(function (x) { return x !== now; })).slice(0, 8); save(); }
  function draw() {
    var out = box.querySelector('[data-ds-list]'), show = list.filter(function (x) { return typeof x === 'string' && x !== now; }).slice(0, 5);
    out.textContent = ''; box.hidden = !show.length;
    show.forEach(function (x) {
      var a = document.createElement('a'); a.className = 'mx-row'; a.href = 'locker_search.php?q=' + encodeURIComponent(x);
      a.innerHTML = '<span class="mx-li"><i class="ic i-clock" aria-hidden="true"></i></span><span class="mx-rm"><b></b></span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i>';
      a.querySelector('b').textContent = '\u201c' + x + '\u201d'; out.appendChild(a);
    });
  }
  box.querySelector('[data-ds-clear]').addEventListener('click', function () { list = []; save(); draw(); });
  draw();
})();
