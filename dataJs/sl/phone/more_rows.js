/* Long lists on the phone: <section data-more="30" data-more-word="parcels"> shows the first 30 rows and a button for the
   next 30. Ticked rows always stay in view. Without this script every row shows. */
(function () {
  document.querySelectorAll('[data-more]').forEach(function (list) {
    var step = +list.getAttribute('data-more') || 30, rows = Array.prototype.slice.call(list.children), shown = step;
    if (rows.length <= step + 5) return; // a button for a handful of rows is not worth a tap
    var box = document.createElement('div'), b = document.createElement('button');
    box.className = 'mx-btns'; b.type = 'button'; b.className = 'mx-btn sec'; box.appendChild(b);
    function draw() {
      rows.forEach(function (r, i) { r.style.display = i >= shown && !r.querySelector('input:checked') ? 'none' : ''; });
      var left = rows.length - shown; box.hidden = left <= 0;
      if (left > 0) b.textContent = 'Show ' + Math.min(step, left) + ' more of ' + rows.length + (list.getAttribute('data-more-word') ? ' ' + list.getAttribute('data-more-word') : '');
    }
    b.addEventListener('click', function () {
      var first = rows[shown]; shown += step; draw();
      var f = first && first.querySelector('a,button,input') || first; if (f && f.focus) f.focus({ preventScroll: true });
    });
    list.after(box); draw();
  });
})();
