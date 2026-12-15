/* Customer home overview chart (views/sl/phone/ClientDashboard.php): the 7 days / month / year
   range picker redraws the bars from the JSON in #hc-data, in the same markup the server rendered. */
(function () {
  'use strict';
  var box = document.querySelector('[data-hc]'), dataEl = document.getElementById('hc-data');
  if (!box || !dataEl) return;
  var data;
  try { data = JSON.parse(dataEl.textContent); } catch (e) { return; }
  var ya = box.querySelector('[data-hc-ya]'), bars = box.querySelector('[data-hc-bars]'), note = document.querySelector('[data-hc-note]');
  var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };

  function draw(key) {
    var r = data[key];
    if (!r || !r.bars || !r.bars.length) return;
    var vals = r.bars.map(function (b) { return b.v; });
    var top = Math.max(5, Math.max.apply(null, vals));
    var sum = vals.reduce(function (a, b) { return a + b; }, 0);
    var y = '';
    for (var k = 5; k >= 0; k--) y += '<span>' + Math.round(top * k / 5) + '</span>';
    ya.innerHTML = y;
    // On long ranges only every few labels are written, so the axis stays readable.
    var step = Math.max(1, Math.ceil(r.bars.length / 8));
    var html = r.bars.map(function (b, i) {
      var lastBar = i === r.bars.length - 1;
      var label = lastBar || i % step === 0 ? esc(b.l) : '';
      return '<span class="' + (lastBar ? 'cur' : '') + '" title="' + esc(b.t) + ': ' + b.v + '"><i style="height:' + Math.max(3, Math.round(b.v / top * 100)) + '%"></i><small>' + label + '</small></span>';
    }).join('');
    var lastV = vals[vals.length - 1];
    html += '<div class="b3-tip" style="right:0"><span>' + esc(r.tip) + '</span><div><small>Registered</small><b>' + lastV + '</b></div><div><small>' + esc(r.name) + '</small><em>' + sum + (r.prev ? ' vs ' + r.prev : '') + '</em></div></div>';
    bars.innerHTML = html;
    bars.classList.toggle('many', r.bars.length > 14);
    if (note) note.textContent = r.note || '';
  }

  box.addEventListener('click', function (e) {
    var b = e.target.closest('[data-hc-r]');
    if (!b) return;
    box.querySelectorAll('[data-hc-r]').forEach(function (x) {
      var on = x === b;
      x.classList.toggle('on', on);
      x.setAttribute('aria-pressed', on ? 'true' : 'false');
    });
    draw(b.getAttribute('data-hc-r'));
  });
})();
