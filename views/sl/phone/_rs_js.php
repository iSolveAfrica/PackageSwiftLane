<?php /* Receipt Studio: the fitted preview, and saving. Used by the phone and the tablet screen (same ids and data names). */ ?>
<script>
// the preview is the real receipt (400px wide): shrink it to the card, full length, without that page's own menu bar
(function () {
  var f = document.getElementById('rs-frame'), box = f.parentNode, W = 400;
  function fit() {
    var d = f.contentDocument; if (!d || !d.body) return;
    d.documentElement.classList.remove('sl-dark'); // paper is white in dark mode too
    if (!d.getElementById('rs-fit')) { var s = d.createElement('style'); s.id = 'rs-fit'; s.textContent = '.sl-mobile-nav,.mx-tab,.sl-toast,nav[aria-label="Mobile"],nav[class*="mobile"]{display:none!important}html,body{margin:0!important;padding:0!important;background:#fff!important;min-height:0!important;overflow:hidden!important}'; d.head.appendChild(s); }
    var r = d.querySelector('.rx'), k = box.clientWidth / W, h = r ? Math.ceil(r.getBoundingClientRect().bottom + 8) : 600;
    f.style.cssText = 'width:' + W + 'px;height:' + h + 'px;transform-origin:0 0;transform:scale(' + k + ')'; box.style.height = Math.ceil(h * k) + 'px';
  }
  f.addEventListener('load', function () { fit(); setTimeout(fit, 400); }); addEventListener('resize', fit); fit();
})();
</script>
<?php include CDP_ROOT . '/views/sl/pages/partials/layout_sort.php'; ?>
<?php if ($canEdit): ?>
<script>
(function () {
  var list = document.getElementById('rs-list'), frame = document.getElementById('rs-frame'), status = document.getElementById('rs-status');
  var logo = <?= json_encode($o['logo']) ?>, timer = null;
  function say(t) { status.hidden = !t; status.querySelector('span').textContent = t; }
  function collect() {
    var hide = {}, fields = {};
    list.querySelectorAll('[data-k]').forEach(function (li) { if (li.querySelector('[data-rs-show]').getAttribute('aria-checked') !== 'true') hide[li.getAttribute('data-k')] = 1; });
    document.querySelectorAll('[data-rs-field]').forEach(function (c) { fields[c.getAttribute('data-rs-field')] = c.checked ? 1 : 0; });
    return { order: SLLayout.order(list), hide: hide, fields: fields, logo: logo, title: document.getElementById('rs-title').value, note: document.getElementById('rs-note').value };
  }
  function save(reset) {
    clearTimeout(timer);
    say('Saving…');
    SL.post('ajax/sl/receipt_options_ajax.php', reset ? { reset: 1 } : { options: JSON.stringify(collect()) }).then(function (j) {
      if (!j.success) { say(''); SL.toast(j.message || 'Not saved', true); return; }
      if (reset) { location.reload(); return; }
      say('Saved · preview updated');
      document.querySelector('[data-rs-count]').textContent = list.querySelectorAll('[data-rs-show][aria-checked="true"]').length;
      frame.src = frame.src.replace(/&_=\d+/, '') + '&_=' + Date.now();
    }).catch(function (e) { say(''); SL.toast(e.message || SL.netError, true); });
  }
  // tap (not drag) on the dots shows "Move up / Move down" for that section
  list.addEventListener('click', function (e) { var g = e.target.closest('[data-rs-mv]'); if (!g) return; var m = g.closest('.nd-lo').querySelector('.nd-mv'), show = m.hidden; list.querySelectorAll('.nd-mv').forEach(function (x) { x.hidden = true; }); m.hidden = !show; });
  function later() { clearTimeout(timer); timer = setTimeout(save, 500); }
  list.addEventListener('lo:change', function () { save(); });
  // the design switch is flipped by mx.js; it tells us through mx:switch
  list.addEventListener('mx:switch', function (e) {
    var sw = e.target.closest('[data-rs-show]'); if (!sw) return;
    sw.closest('.nd-lo').classList.toggle('off', !e.detail.on);
    save();
  });
  document.addEventListener('change', function (e) { if (e.target.matches('[data-rs-field]')) save(); });
  document.querySelectorAll('[data-rs-logo]').forEach(function (b) {
    b.addEventListener('click', function () {
      logo = b.getAttribute('data-rs-logo');
      document.querySelectorAll('[data-rs-logo]').forEach(function (x) { x.classList.toggle('on', x === b); x.setAttribute('aria-pressed', String(x === b)); });
      save();
    });
  });
  ['rs-title', 'rs-note'].forEach(function (id) { document.getElementById(id).addEventListener('input', later); });
  document.getElementById('rs-reset').addEventListener('click', function () { SL.ask('Put every receipt section back to the default order and show them all?', 'Put back', function () { save(true); }); });
})();
</script>
<?php endif; ?>
