/* Login page settings (views/sl/pages/LoginSettings.php): upload, replace and assign pictures.
   Big photos are resized in the browser first (max 2560 px, JPEG) so they fit the server's
   upload limit; the limit itself comes from PHP (data-max-bytes on #ls-upload). */
(function () {
  'use strict';
  var form = document.getElementById('ls-upload');
  if (!form) return;
  var ep = form.getAttribute('action');
  var limit = (+form.getAttribute('data-max-bytes') || 2097152) * 0.92; // leave room for the form fields
  var prog = form.querySelector('[data-ls-prog]');
  function say(t) { if (prog) { prog.hidden = !t; prog.textContent = t || ''; } }
  function toast(m, bad) { if (window.SL && SL.toast) SL.toast(m, bad); else alert(m); }

  /** Resolve to a File small enough to upload (or reject with a message). */
  function shrink(file) {
    return new Promise(function (resolve, reject) {
      if (!/^image\/(jpeg|png|webp)$/.test(file.type)) return reject(new Error(file.name + ': use JPG, PNG or WEBP'));
      var url = URL.createObjectURL(file), img = new Image();
      img.onload = function () {
        URL.revokeObjectURL(url);
        var w = img.naturalWidth, h = img.naturalHeight;
        if (file.size <= limit && w <= 2560) return resolve(file);
        var scale = Math.min(1, 2560 / w), q = 0.88;
        var c = document.createElement('canvas');
        c.width = Math.round(w * scale); c.height = Math.round(h * scale);
        c.getContext('2d').drawImage(img, 0, 0, c.width, c.height);
        (function attempt() {
          c.toBlob(function (b) {
            if (!b) return reject(new Error(file.name + ': could not be read'));
            if (b.size > limit && q > 0.5) { q -= 0.1; return attempt(); }
            if (b.size > limit && c.width > 1280) { // still too big: go smaller
              var c2 = document.createElement('canvas'); c2.width = Math.round(c.width * 0.75); c2.height = Math.round(c.height * 0.75);
              c2.getContext('2d').drawImage(c, 0, 0, c2.width, c2.height); c = c2; q = 0.85; return attempt();
            }
            if (b.size > limit) return reject(new Error(file.name + ' is still too big for this server after resizing'));
            resolve(new File([b], file.name.replace(/\.\w+$/, '') + '.jpg', { type: 'image/jpeg' }));
          }, 'image/jpeg', q);
        })();
      };
      img.onerror = function () { URL.revokeObjectURL(url); reject(new Error(file.name + ': not a picture this browser can open')); };
      img.src = url;
    });
  }

  function send(fd, done) {
    return SL.post(ep, fd).then(function (j) {
      say('');
      toast(j.message || (j.success ? 'Saved' : 'Upload failed'), !j.success);
      if (j.success && j.reload !== false && done !== false) setTimeout(function () { location.reload(); }, 800);
      return j;
    }).catch(function (e) { say(''); toast(e.message || 'Upload failed. Check your connection and try again.', true); });
  }

  // New pictures (drop or click)
  var input = form.querySelector('input[type=file]');
  input.addEventListener('change', function () {
    var files = Array.prototype.slice.call(input.files || []);
    if (!files.length) return;
    var left = +form.getAttribute('data-left');
    if (files.length > left) { toast(left ? 'Only ' + left + ' more picture' + (left === 1 ? '' : 's') + ' fit (8 max). Delete one first.' : 'Up to 8 pictures. Delete one first.', true); if (!left) { input.value = ''; return; } files = files.slice(0, left); }
    say('Preparing ' + files.length + ' picture' + (files.length === 1 ? '' : 's') + '…');
    var errs = [];
    Promise.all(files.map(function (f) { return shrink(f).catch(function (e) { errs.push(e.message); return null; }); })).then(function (list) {
      list = list.filter(Boolean);
      input.value = '';
      if (!list.length) { say(''); return toast(errs.join('; ') || 'Nothing to upload', true); }
      say('Uploading ' + list.length + '…');
      var fd = new FormData(); fd.append('op', 'upload');
      list.forEach(function (f) { fd.append('pictures[]', f, f.name); });
      send(fd).then(function () { if (errs.length) toast(errs.join('; '), true); });
    });
  });
  form.addEventListener('dragover', function (e) { form.classList.add('drag'); });
  form.addEventListener('dragleave', function () { form.classList.remove('drag'); });
  form.addEventListener('drop', function () { form.classList.remove('drag'); });

  // Replace one picture
  document.addEventListener('change', function (e) {
    var r = e.target.closest && e.target.closest('[data-ls-replace]');
    if (!r || !r.files || !r.files[0]) return;
    var i = r.getAttribute('data-ls-replace');
    toast('Replacing picture ' + (+i + 1) + '…');
    shrink(r.files[0]).then(function (f) {
      var fd = new FormData(); fd.append('op', 'replace'); fd.append('i', i); fd.append('picture', f, f.name);
      return send(fd);
    }).catch(function (err) { toast(err.message, true); }).then(function () { r.value = ''; });
  });

  // Which pages a picture shows on
  document.addEventListener('change', function (e) {
    var box = e.target.closest && e.target.closest('[data-ls-pages]');
    if (!box || e.target.type !== 'checkbox') return;
    var checked = Array.prototype.filter.call(box.querySelectorAll('input[type=checkbox]'), function (c) { return c.checked; });
    if (!checked.length) { e.target.checked = true; return toast('Pick at least one page, or hide the picture with its switch', true); }
    var fd = new FormData(); fd.append('op', 'slidepages'); fd.append('i', box.getAttribute('data-ls-pages'));
    checked.forEach(function (c) { fd.append('pages[]', c.value); });
    SL.post(ep, fd).then(function (j) {
      toast(j.message || (j.success ? 'Saved' : 'Not saved'), !j.success);
      if (!j.success) e.target.checked = !e.target.checked;
    }).catch(function () { e.target.checked = !e.target.checked; toast('Not saved. Try again.', true); });
  });
})();
