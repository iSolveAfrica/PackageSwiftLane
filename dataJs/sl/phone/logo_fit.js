/* Fit a carrier's logo (views/sl/phone/CarrierLogos.php ?fit=ID): the canvas is the saved logo (512 x 256).
   zoom 1 = the whole picture fits inside the padding; x / y = offset as a share of the tile. Same settings and
   endpoint as the web editor dataJs/sl/carrier_logos.js. */
(function () {
  'use strict';
  var root = document.getElementById('lf'); if (!root || !window.SL) return;
  var $ = function (i) { return document.getElementById(i); }, stage = $('lf-stage'), ctx = stage.getContext('2d'), W = 512, H = 256, MAX = 1600;
  var st = { src: null, isNew: false, zoom: 1, x: 0, y: 0, pad: 8, bg: 'transparent', fit: 'contain' }, dirty = false, raf = 0;

  function load(url, done) { var i = new Image(); i.onload = function () { done(i); }; i.onerror = function () { SL.toast('That picture could not be opened.', true); }; i.src = url; }
  function raster(img, svg) {
    var w = img.naturalWidth || 1024, h = img.naturalHeight || 512, k = MAX / Math.max(w, h), c = document.createElement('canvas');
    if (!svg) k = Math.min(1, k); else k = Math.min(k, Math.max(1, 1024 / Math.max(w, h)));
    c.width = Math.max(1, Math.round(w * k)); c.height = Math.max(1, Math.round(h * k)); c.getContext('2d').drawImage(img, 0, 0, c.width, c.height); return c;
  }
  function inside() { var p = H * st.pad / 100; return Math.min((W - 2 * p) / st.src.width, (H - 2 * p) / st.src.height); }
  function clamp(v, a, b) { return Math.max(a, Math.min(b, v)); }
  function draw() {
    if (!st.src) return;
    ctx.clearRect(0, 0, W, H); if (st.bg === 'white') { ctx.fillStyle = '#fff'; ctx.fillRect(0, 0, W, H); }
    var s = st.zoom * inside(), w = st.src.width * s, h = st.src.height * s;
    ctx.imageSmoothingQuality = 'high'; ctx.drawImage(st.src, W / 2 + st.x * W - w / 2, H / 2 + st.y * H - h / 2, w, h);
    if (!raf) raf = requestAnimationFrame(function () { raf = 0; $('lf-prev').src = stage.toDataURL('image/png'); });
  }
  function sync() {
    $('lf-zoom').value = clamp(Math.round(st.zoom * 100), 10, 400); $('lf-pad').value = st.pad; $('lf-tile').classList.toggle('clear', st.bg !== 'white');
    [['fit', st.fit], ['bg', st.bg]].forEach(function (p) { root.querySelectorAll('[data-lf-' + p[0] + ']').forEach(function (b) { var on = b.getAttribute('data-lf-' + p[0]) === p[1]; b.classList.toggle('on', on); b.setAttribute('aria-pressed', String(on)); }); });
  }
  function changed() { dirty = true; sync(); draw(); }
  function show() { $('lf-hint').hidden = true; $('lf-hint').style.display = 'none'; $('lf-work').hidden = false; sync(); draw(); }
  function reset() { st.zoom = 1; st.x = st.y = 0; st.fit = 'contain'; }

  var saved = null; try { saved = JSON.parse(root.getAttribute('data-edit') || 'null'); } catch (e) {}
  if (saved && saved.srcUrl) load(saved.srcUrl, function (img) {
    st.src = raster(img); ['zoom', 'x', 'y', 'pad'].forEach(function (k) { if (typeof saved[k] === 'number') st[k] = saved[k]; });
    st.bg = saved.bg === 'white' ? 'white' : 'transparent'; st.fit = saved.fit || 'custom'; show();
  });
  $('lf-file').addEventListener('change', function () {
    var f = this.files && this.files[0]; this.value = ''; if (!f) return;
    if (!/^image\/(png|jpe?g|webp|gif|svg\+xml)$/.test(f.type)) { SL.toast('Use a PNG, JPG, WebP, GIF or SVG picture.', true); return; }
    if (f.size > 15 * 1048576) { SL.toast('That picture is too large. 15 MB at most.', true); return; }
    var u = URL.createObjectURL(f);
    load(u, function (img) { URL.revokeObjectURL(u); st.src = raster(img, f.type === 'image/svg+xml'); st.isNew = true; reset(); dirty = true; show(); var p = $('lf-pick'); p.classList.add('sec'); p.querySelector('span').textContent = 'Choose another picture'; });
  });
  $('lf-zoom').addEventListener('input', function () { st.zoom = this.value / 100; st.fit = 'custom'; changed(); });
  $('lf-pad').addEventListener('input', function () { st.pad = +this.value; changed(); });
  root.addEventListener('click', function (e) {
    var f = e.target.closest('[data-lf-fit]'), b = e.target.closest('[data-lf-bg]');
    if (f && st.src) { st.fit = f.getAttribute('data-lf-fit'); st.x = st.y = 0; st.zoom = st.fit === 'cover' ? Math.max(W / st.src.width, H / st.src.height) / inside() : 1; changed(); }
    if (b && st.src) { st.bg = b.getAttribute('data-lf-bg'); changed(); }
  });
  /* transparent edges, or near-white ones in a picture without transparency */
  $('lf-trim').addEventListener('click', function () {
    var c = st.src, w = c.width, h = c.height, d = c.getContext('2d').getImageData(0, 0, w, h).data, alpha = false, x0 = w, y0 = h, x1 = -1, y1 = -1, x, y, p;
    for (p = 3; p < d.length; p += 28) if (d[p] < 250) { alpha = true; break; }
    for (y = 0; y < h; y++) for (x = 0; x < w; x++) { p = (y * w + x) * 4; if (alpha ? d[p + 3] >= 14 : !(d[p] > 244 && d[p + 1] > 244 && d[p + 2] > 244)) { if (x < x0) x0 = x; if (x > x1) x1 = x; if (y < y0) y0 = y; if (y > y1) y1 = y; } }
    if (x1 < 0 || (!x0 && !y0 && x1 === w - 1 && y1 === h - 1)) { SL.toast('There are no empty edges to trim'); return; }
    var t = document.createElement('canvas'); t.width = x1 - x0 + 1; t.height = y1 - y0 + 1; t.getContext('2d').drawImage(c, x0, y0, t.width, t.height, 0, 0, t.width, t.height);
    st.src = t; st.isNew = true; reset(); changed(); SL.toast('Edges trimmed');
  });

  var drag = null;
  stage.addEventListener('pointerdown', function (e) { if (!st.src) return; drag = [e.clientX, e.clientY, st.x, st.y]; stage.setPointerCapture(e.pointerId); });
  stage.addEventListener('pointermove', function (e) { if (!drag) return; var r = stage.getBoundingClientRect(); st.x = clamp(drag[2] + (e.clientX - drag[0]) / r.width, -3, 3); st.y = clamp(drag[3] + (e.clientY - drag[1]) / r.height, -3, 3); st.fit = 'custom'; changed(); });
  ['pointerup', 'pointercancel'].forEach(function (t) { stage.addEventListener(t, function () { drag = null; }); });
  stage.addEventListener('keydown', function (e) {
    var m = { ArrowLeft: [-1, 0], ArrowRight: [1, 0], ArrowUp: [0, -1], ArrowDown: [0, 1] }[e.key]; if (!m || !st.src) return;
    e.preventDefault(); st.x = clamp(st.x + m[0] * 0.01, -3, 3); st.y = clamp(st.y + m[1] * 0.01, -3, 3); st.fit = 'custom'; changed();
  });

  function blob(c) { return new Promise(function (ok, no) { c.toBlob(function (b) { if (b) ok(b); else no(new Error('The picture could not be made.')); }, 'image/png'); }); }
  $('lf-save').addEventListener('click', function () {
    var b = this; if (!st.src || b.disabled) return; b.disabled = true;
    Promise.all([blob(stage)].concat(st.isNew ? [blob(st.src)] : [])).then(function (x) {
      var d = new FormData(); d.append('op', 'save'); d.append('id', root.getAttribute('data-id')); d.append('logo', x[0], 'logo.png'); if (x[1]) d.append('source', x[1], 'source.png');
      d.append('edit', JSON.stringify({ zoom: +st.zoom.toFixed(4), x: +st.x.toFixed(4), y: +st.y.toFixed(4), pad: st.pad, bg: st.bg, fit: st.fit }));
      return SL.post('ajax/sl/carrier_logo_ajax.php', d);
    }).then(function (j) {
      if (!j || !j.success) throw new Error((j && j.message) || 'The logo was not saved.');
      dirty = false; SL.toast(j.message || 'Logo saved'); setTimeout(function () { location.href = 'carrier_logo_settings.php'; }, 600);
    }).catch(function (e) { b.disabled = false; SL.toast(/fetch|network/i.test(e.message) ? 'No connection. The logo was not saved.' : e.message, true); });
  });
  document.addEventListener('click', function (e) {
    if (!e.target.closest('[data-lf-remove]')) return;
    setTimeout(function () {
      SL.ask('Remove this logo? ' + root.getAttribute('data-name') + ' shows the standard logo or its name again. The picture is deleted.', 'Remove logo', function () {
        SL.post('ajax/sl/carrier_logo_ajax.php', { op: 'remove', id: root.getAttribute('data-id') }).then(function (j) {
          SL.toast(j.message || (j.success ? 'Logo removed' : 'Not removed'), !j.success); if (j.success) { dirty = false; setTimeout(function () { location.href = 'carrier_logo_settings.php'; }, 600); }
        }).catch(function () { SL.toast('No connection. Nothing was removed.', true); });
      });
    }, 350);
  });
  addEventListener('beforeunload', function (e) { if (dirty) { e.preventDefault(); e.returnValue = ''; } });
})();
