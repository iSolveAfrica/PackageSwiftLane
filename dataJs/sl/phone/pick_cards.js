/* Select several cards on a phone list: tap and hold, or [data-pick-start]. Cards carry data-pick="<id>"; the bar is
   #e-pick, forms take the ids in [data-pick-ids]. Used by views/sl/phone/AirShipments.staff.php, SeaPackages.staff.php. */
(function () {
  'use strict';
  var list = document.querySelector('[data-pick-cards]'), bar = document.getElementById('e-pick'), on = false, timer = 0, held = false, at = [0, 0];
  if (!list || !bar) return;
  function picked() { return Array.prototype.slice.call(list.querySelectorAll('.on[data-pick]')); }
  function draw() {
    var ids = picked().map(function (c) { return c.getAttribute('data-pick'); });
    bar.querySelector('[data-pick-count]').textContent = ids.length + ' selected';
    bar.querySelector('[data-sheet]').disabled = !ids.length;
    document.querySelectorAll('[data-pick-ids]').forEach(function (i) { i.value = ids.join(','); });
  }
  function mode(v) {
    on = v; bar.hidden = !v;
    list.querySelectorAll('[data-pick]').forEach(function (c) { if (v) c.setAttribute('aria-pressed', 'false'); else { c.classList.remove('on'); c.removeAttribute('aria-pressed'); } });
    var fab = document.querySelector('.mx-fab'); if (fab) fab.hidden = v;
    draw();
  }
  function flip(c) { var y = c.classList.toggle('on'); c.setAttribute('aria-pressed', String(y)); draw(); }
  list.addEventListener('pointerdown', function (e) {
    var c = e.target.closest('[data-pick]'); held = false; if (!c || on) return;
    at = [e.clientX, e.clientY];
    timer = setTimeout(function () { held = true; mode(true); flip(c); if (navigator.vibrate) navigator.vibrate(15); }, 450);
  });
  ['pointerup', 'pointercancel', 'pointerleave'].forEach(function (t) { list.addEventListener(t, function () { clearTimeout(timer); }); });
  list.addEventListener('pointermove', function (e) { if (Math.abs(e.clientX - at[0]) + Math.abs(e.clientY - at[1]) > 10) clearTimeout(timer); });
  list.addEventListener('contextmenu', function (e) { if (e.target.closest('[data-pick]')) e.preventDefault(); });
  list.addEventListener('click', function (e) {
    if (!on) return;
    e.preventDefault();
    if (held) { held = false; return; }
    var c = e.target.closest('[data-pick]'); if (c) flip(c);
  });
  document.addEventListener('click', function (e) {
    if (e.target.closest('[data-pick-start]')) { mode(true); list.scrollIntoView({ block: 'start' }); }
    if (e.target.closest('[data-pick-stop]')) mode(false);
  });
})();
