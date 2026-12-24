/* Carrier logos (views/sl/pages/CarrierLogos.php): fit a picture to the 2:1 logo tile and save it.
   The stage canvas is the saved logo (512 × 256). Settings: zoom (1 = the whole picture fits inside the
   space), x / y (offset of the picture's centre as a share of the tile), pad (empty space around, % of the
   tile's height), bg (transparent or white), fit (contain, cover or custom). Saved by
   ajax/sl/carrier_logo_ajax.php with the picture it was fitted from, so "Adjust fit" can reopen it. */
(function () {
  var dlg = document.getElementById('cl-editor');
  if (!dlg) return;
  var $ = function (s) { return dlg.querySelector(s); };
  var stage = $('[data-cl-stage]'), ctx = stage.getContext('2d');
  var W = stage.width, H = stage.height, SRC_MAX = 2048;
  var st = null;      // { id, name, src: canvas of the picture, raw: canvas before trimming, isNew, zoom, x, y, pad, bg, fit }
  var dirty = false, raf = 0;

  // ---------- open ----------
  document.addEventListener('click', function (e) {
    var up = e.target.closest('[data-cl-upload]'), adj = e.target.closest('[data-cl-adjust]');
    if (!up && !adj) return;
    var card = (up || adj).closest('[data-cl-id]');
    open(card, !!adj);
  });

  function open(card, adjust) {
    st = { id: card.getAttribute('data-cl-id'), name: card.getAttribute('data-cl-name'), src: null, raw: null, isNew: false, zoom: 1, x: 0, y: 0, pad: 8, bg: 'transparent', fit: 'contain' };
    $('#cl-editor-for').textContent = 'For ' + st.name + '. The dashed box shows the space the logo should stay inside.';
    dlg.querySelectorAll('[data-cl-prev-name]').forEach(function (n) { n.textContent = st.name; });
    showWork(false); msg('');
    $('[data-cl-file]').value = '';
    dlg.hidden = false;
    var edit = adjust ? JSON.parse(card.getAttribute('data-cl-edit') || 'null') : null;
    if (edit && edit.srcUrl) {
      loadUrl(edit.srcUrl, function (img) {
        st.raw = st.src = rasterize(img);
        ['zoom', 'x', 'y', 'pad'].forEach(function (k) { if (typeof edit[k] === 'number') st[k] = edit[k]; });
        st.bg = edit.bg === 'white' ? 'white' : 'transparent';
        st.fit = edit.fit || 'custom';
        $('[data-cl-trim]').closest('label').hidden = true; // the saved picture is already trimmed
        showWork(true); syncControls(); draw(); dirty = false; $('[data-cl-save]').disabled = false;
      });
    } else {
      $('[data-cl-trim]').closest('label').hidden = false;
      setTimeout(function () { $('[data-cl-file]').focus(); }, 0);
    }
  }

  function showWork(on) {
    $('[data-cl-work]').hidden = !on;
    $('[data-cl-drop]').classList.toggle('compact', on);
    $('[data-cl-save]').disabled = !on;
  }
  function msg(t, bad) { var m = $('[data-cl-msg]'); m.textContent = t || ''; m.style.color = bad ? 'var(--red-ink)' : ''; }

  // ---------- pictures in ----------
  $('[data-cl-file]').addEventListener('change', function () { if (this.files && this.files[0]) loadFile(this.files[0]); });
  var drop = $('[data-cl-drop]');
  ['dragenter', 'dragover'].forEach(function (t) { drop.addEventListener(t, function (e) { e.preventDefault(); drop.classList.add('over'); }); });
  ['dragleave', 'drop'].forEach(function (t) { drop.addEventListener(t, function (e) { e.preventDefault(); drop.classList.remove('over'); }); });
  drop.addEventListener('drop', function (e) { var f = e.dataTransfer && e.dataTransfer.files[0]; if (f) loadFile(f); });
  $('[data-cl-other]').addEventListener('click', function () { $('[data-cl-trim]').closest('label').hidden = false; $('[data-cl-file]').value = ''; $('[data-cl-file]').click(); });

  function loadFile(file) {
    if (!/^image\/(png|jpe?g|webp|gif|svg\+xml)$/.test(file.type)) { msg('Use a PNG, JPG, WebP, GIF or SVG picture.', true); return; }
    if (file.size > 15 * 1048576) { msg('That picture is too large (15 MB at most).', true); return; }
    var url = URL.createObjectURL(file);
    loadUrl(url, function (img) {
      URL.revokeObjectURL(url);
      st.raw = rasterize(img, file.type === 'image/svg+xml');
      st.isNew = true;
      applyTrim();
      st.zoom = 1; st.x = 0; st.y = 0; st.fit = 'contain';
      showWork(true); syncControls(); draw(); dirty = true; msg('');
    }, function () { URL.revokeObjectURL(url); });
  }

  function loadUrl(url, done, fail) {
    var img = new Image();
    img.onload = function () { done(img); };
    img.onerror = function () { msg('That picture could not be opened.', true); if (fail) fail(); };
    img.src = url;
  }

  // Draw any picture into a canvas (at most SRC_MAX px on its longer side); SVGs without a size get one.
  function rasterize(img, svg) {
    var w = img.naturalWidth || 0, h = img.naturalHeight || 0;
    if (!w || !h) { w = 1024; h = 512; }
    var k = Math.min(1, SRC_MAX / Math.max(w, h));
    if (svg) k = Math.min(SRC_MAX / Math.max(w, h), Math.max(k, 1024 / Math.max(w, h))); // vector: draw it large enough to stay sharp
    var c = document.createElement('canvas');
    c.width = Math.max(1, Math.round(w * k)); c.height = Math.max(1, Math.round(h * k));
    c.getContext('2d').drawImage(img, 0, 0, c.width, c.height);
    return c;
  }

  // Cut away empty edges: transparent pixels, or near-white ones in a picture without transparency.
  function applyTrim() {
    if (!st.raw) return;
    if (!$('[data-cl-trim]').checked) { st.src = st.raw; return; }
    var c = st.raw, w = c.width, h = c.height, data;
    try { data = c.getContext('2d').getImageData(0, 0, w, h).data; } catch (e) { st.src = c; return; }
    var alpha = false;
    for (var i = 3; i < data.length; i += 4 * 7) { if (data[i] < 250) { alpha = true; break; } }
    var empty = function (p) { return alpha ? data[p + 3] < 14 : (data[p] > 244 && data[p + 1] > 244 && data[p + 2] > 244); };
    var x0 = w, y0 = h, x1 = -1, y1 = -1;
    for (var y = 0; y < h; y++) {
      for (var x = 0; x < w; x++) {
        if (!empty((y * w + x) * 4)) { if (x < x0) x0 = x; if (x > x1) x1 = x; if (y < y0) y0 = y; if (y > y1) y1 = y; }
      }
    }
    if (x1 < 0 || (x0 === 0 && y0 === 0 && x1 === w - 1 && y1 === h - 1)) { st.src = c; return; }
    var t = document.createElement('canvas');
    t.width = x1 - x0 + 1; t.height = y1 - y0 + 1;
    t.getContext('2d').drawImage(c, x0, y0, t.width, t.height, 0, 0, t.width, t.height);
    st.src = t;
  }
  $('[data-cl-trim]').addEventListener('change', function () { if (!st || !st.raw) return; applyTrim(); st.zoom = 1; st.x = 0; st.y = 0; st.fit = 'contain'; syncControls(); changed(); });

  // ---------- geometry ----------
  function inner() { var p = H * st.pad / 100; return { w: W - 2 * p, h: H - 2 * p }; }
  function containScale() { var b = inner(); return Math.min(b.w / st.src.width, b.h / st.src.height); }
  function coverScale() { return Math.max(W / st.src.width, H / st.src.height); }

  function draw() {
    if (!st || !st.src) return;
    ctx.clearRect(0, 0, W, H);
    if (st.bg === 'white') { ctx.fillStyle = '#fff'; ctx.fillRect(0, 0, W, H); }
    var s = st.zoom * containScale(), dw = st.src.width * s, dh = st.src.height * s;
    var cx = W / 2 + st.x * W, cy = H / 2 + st.y * H;
    ctx.imageSmoothingEnabled = true; ctx.imageSmoothingQuality = 'high';
    ctx.drawImage(st.src, cx - dw / 2, cy - dh / 2, dw, dh);
    guide();
    if (!raf) raf = requestAnimationFrame(function () {
      raf = 0;
      var url = stage.toDataURL('image/png');
      dlg.querySelectorAll('[data-cl-prev]').forEach(function (im) { im.src = url; });
    });
  }
  function guide() {
    var g = dlg.querySelector('.cl-guide'), r = stage.getBoundingClientRect(), p = r.height * st.pad / 100;
    g.style.inset = p + 'px'; g.hidden = st.pad === 0;
  }
  function changed() { dirty = true; draw(); }

  // ---------- controls ----------
  function syncControls() {
    var z = $('[data-cl-zoom]'), pct = Math.round(st.zoom * 100);
    z.value = Math.max(+z.min, Math.min(+z.max, pct)); $('[data-cl-zoom-out]').textContent = pct + '%';
    $('[data-cl-pad]').value = st.pad; $('[data-cl-pad-out]').textContent = st.pad + '%';
    dlg.querySelectorAll('[data-cl-fit]').forEach(function (b) { b.setAttribute('aria-pressed', String(b.getAttribute('data-cl-fit') === st.fit)); });
    dlg.querySelectorAll('[data-cl-bg]').forEach(function (b) { b.setAttribute('aria-pressed', String(b.getAttribute('data-cl-bg') === st.bg)); });
  }
  $('[data-cl-zoom]').addEventListener('input', function () { st.zoom = this.value / 100; st.fit = 'custom'; syncControls(); changed(); });
  $('[data-cl-pad]').addEventListener('input', function () { st.pad = +this.value; syncControls(); changed(); });
  dlg.addEventListener('click', function (e) {
    var f = e.target.closest('[data-cl-fit]'), b = e.target.closest('[data-cl-bg]');
    if (f && st && st.src) {
      st.fit = f.getAttribute('data-cl-fit'); st.x = 0; st.y = 0;
      st.zoom = st.fit === 'cover' ? coverScale() / containScale() : 1;
      syncControls(); changed();
    }
    if (b && st) { st.bg = b.getAttribute('data-cl-bg'); syncControls(); changed(); }
    if (e.target.closest('[data-cl-center]') && st) { st.x = 0; st.y = 0; changed(); }
  });

  // drag, wheel and keys on the stage
  var drag = null;
  stage.addEventListener('pointerdown', function (e) { if (!st || !st.src) return; drag = { x: e.clientX, y: e.clientY, sx: st.x, sy: st.y }; stage.setPointerCapture(e.pointerId); });
  stage.addEventListener('pointermove', function (e) {
    if (!drag) return;
    var r = stage.getBoundingClientRect();
    st.x = drag.sx + (e.clientX - drag.x) / r.width; st.y = drag.sy + (e.clientY - drag.y) / r.height;
    st.x = Math.max(-3, Math.min(3, st.x)); st.y = Math.max(-3, Math.min(3, st.y));
    if (st.fit !== 'custom') { st.fit = 'custom'; syncControls(); }
    changed();
  });
  ['pointerup', 'pointercancel'].forEach(function (t) { stage.addEventListener(t, function () { drag = null; }); });
  stage.addEventListener('wheel', function (e) {
    if (!st || !st.src) return;
    e.preventDefault();
    st.zoom = Math.max(0.1, Math.min(4, st.zoom * Math.exp(-e.deltaY * 0.0015))); st.fit = 'custom';
    syncControls(); changed();
  }, { passive: false });
  stage.addEventListener('keydown', function (e) {
    if (!st || !st.src) return;
    var step = e.shiftKey ? 0.05 : 0.01, k = e.key, used = true;
    if (k === 'ArrowLeft') st.x -= step; else if (k === 'ArrowRight') st.x += step;
    else if (k === 'ArrowUp') st.y -= step; else if (k === 'ArrowDown') st.y += step;
    else if (k === '+' || k === '=') st.zoom = Math.min(4, st.zoom * 1.05);
    else if (k === '-' || k === '_') st.zoom = Math.max(0.1, st.zoom / 1.05);
    else used = false;
    if (!used) return;
    e.preventDefault(); st.fit = 'custom'; syncControls(); changed();
  });
  window.addEventListener('resize', function () { if (st && st.src && !dlg.hidden) guide(); });

  // ---------- save ----------
  $('[data-cl-save]').addEventListener('click', function () {
    if (!st || !st.src) return;
    var btn = this; btn.disabled = true; msg('Saving…');
    var blobOf = function (c) { return new Promise(function (res, rej) { try { c.toBlob(function (b) { b ? res(b) : rej(new Error('empty')); }, 'image/png'); } catch (e) { rej(e); } }); };
    var jobs = [blobOf(stage)];
    if (st.isNew) jobs.push(blobOf(st.src));
    Promise.all(jobs).then(function (blobs) {
      var fd = new FormData();
      fd.append('op', 'save'); fd.append('id', st.id);
      fd.append('logo', blobs[0], 'logo.png');
      if (blobs[1]) fd.append('source', blobs[1], 'source.png');
      fd.append('edit', JSON.stringify({ zoom: +st.zoom.toFixed(4), x: +st.x.toFixed(4), y: +st.y.toFixed(4), pad: st.pad, bg: st.bg, fit: st.fit }));
      return SL.post('ajax/sl/carrier_logo_ajax.php', fd);
    }).then(function (j) {
      if (j && j.success) { dirty = false; SL.toast(j.message || 'Logo saved'); setTimeout(function () { location.reload(); }, 400); }
      else { msg((j && j.message) || 'Could not save the logo.', true); btn.disabled = false; }
    }).catch(function (e) {
      msg(e && e.name === 'SecurityError' ? 'This picture cannot be saved from the browser. Save it as a PNG and try again.' : (e && e.message) || 'Could not save the logo.', true);
      btn.disabled = false;
    });
  });

  // Closing with unsaved changes asks first (Escape and outside clicks are handled by swiftlane.js).
  dlg.addEventListener('click', function (e) {
    var c = e.target.closest('[data-sl-close]'); if (!c || !dirty) return;
    e.stopImmediatePropagation(); e.preventDefault();
    SL.ask('Close without saving this logo?', 'Close', function () { dirty = false; c.click(); });
  }, true);
})();
