/* Customer print centre (my_print.php): select all, quick picks, live count, 100-parcel cap. */
(function () {
  'use strict';
  var form = document.querySelector('[data-mp]');
  if (!form) return;
  var max = +form.getAttribute('data-max') || 100;
  var all = form.querySelector('[data-mp-all]');
  var boxes = Array.prototype.slice.call(form.querySelectorAll('input[name="items[]"]'));
  var count = form.querySelector('[data-mp-count]'), note = form.querySelector('[data-mp-note]'), bar = form.querySelector('[data-mp-bar]');
  var go = form.querySelectorAll('[data-mp-go]');
  function sync() {
    var n = boxes.filter(function (b) { return b.checked; }).length;
    if (count) count.textContent = n;
    if (all) { all.checked = n > 0 && n === boxes.length; all.indeterminate = n > 0 && n < boxes.length; }
    var over = n > max;
    if (note) note.textContent = n === 0 ? 'Tick parcels or use Select all' : (over ? 'Up to ' + max + ' at a time: untick ' + (n - max) : 'Ready to print, opens in a new tab');
    for (var i = 0; i < go.length; i++) go[i].disabled = n === 0 || over;
    if (bar) bar.classList.toggle('has', n > 0);
  }
  if (all) all.addEventListener('change', function () { boxes.forEach(function (b) { b.checked = all.checked; }); sync(); });
  form.addEventListener('change', function (e) { if (e.target.name === 'items[]') sync(); });
  form.addEventListener('click', function (e) {
    var p = e.target.closest('[data-mp-pick]');
    if (!p) return;
    var k = p.getAttribute('data-mp-pick');
    boxes.forEach(function (b) {
      var row = b.closest('.mp-row');
      b.checked = k === 'none' ? false : k === 'due' ? row.dataset.paid === '0' : k === 'paid' ? row.dataset.paid === '1' : row.dataset.ready === '1';
    });
    sync();
  });
  // links inside a row (single receipt / label) must not toggle the row's checkbox
  form.addEventListener('click', function (e) { if (e.target.closest('.mp-one a')) e.stopPropagation(); }, true);
  form.addEventListener('submit', function (e) { if (!boxes.some(function (b) { return b.checked; })) e.preventDefault(); });
  sync();
})();
