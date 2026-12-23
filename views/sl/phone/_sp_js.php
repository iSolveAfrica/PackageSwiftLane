<?php /* Status pictures: the picture follows the choice; All, Air and Sea. Used by the phone and the tablet screen. */ ?>
<script>
(function () {
  document.addEventListener('change', function (e) {
    var s = e.target.closest('[data-sp-pick]'); if (!s) return;
    var cell = s.closest('[data-sp-cell]'), img = cell.querySelector('[data-sp-img]'), art = cell.querySelector('[data-sp-art]'), o = s.selectedOptions[0];
    img.src = o.getAttribute('data-src'); img.alt = o.getAttribute('data-alt') || '';
    art.className = 'nd-art ' + s.value;
  });
  document.querySelectorAll('[data-sp-mode]').forEach(function (b) {
    b.addEventListener('click', function () {
      var m = b.getAttribute('data-sp-mode');
      document.querySelectorAll('[data-sp-mode]').forEach(function (x) { var on = x === b; x.classList.toggle('on', on); x.setAttribute('aria-selected', String(on)); });
      document.querySelectorAll('[data-sp-cell]').forEach(function (c) { c.hidden = m !== 'all' && c.getAttribute('data-sp-cell') !== m; });
      document.querySelectorAll('.nd-sp2').forEach(function (g) { g.style.gridTemplateColumns = m === 'all' ? '' : '1fr'; });
    });
  });
})();
</script>
