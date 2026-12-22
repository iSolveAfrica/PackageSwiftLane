/* Login pictures (views/sl/phone/LoginPics.php): login_settings_ajax.php upload, slidepages, toggle, delete, reset. */
(function () {
  'use strict';
  var root = document.getElementById('lp'); if (!root || !window.SL) return;
  var ep = root.getAttribute('data-ep'), limit = +root.getAttribute('data-max') * 0.92, slides = JSON.parse(root.getAttribute('data-slides'));
  function back(pg) { setTimeout(function () { var u = new URL(location.href); if (pg) u.searchParams.set('pv', pg); location.href = u.href; }, 600); }
  function bad(e) { SL.toast(/fetch|network/i.test(e.message || '') ? 'No connection. Nothing was saved.' : e.message || 'Not saved. Please try again.', true); }
  function post(o) {
    var d = new FormData(); Object.keys(o).forEach(function (k) { if (Array.isArray(o[k])) o[k].forEach(function (v) { d.append(k + '[]', v); }); else d.append(k, o[k]); });
    return SL.post(ep, d).then(function (j) { if (!j.success) throw new Error(j.message || 'Not saved. Please try again.'); return j; });
  }
  /* one picture on or off on one page: other pages keep what they have */
  function put(i, pg, on) {
    var s = slides[i], was = s.on ? s.pages : [], want = was.filter(function (p) { return p !== pg; }); if (on) want.push(pg);
    if (!want.length) return post({ op: 'toggle', i: i, value: 0 }).then(function () { s.on = false; });
    return post({ op: 'slidepages', i: i, pages: want }).then(function (j) { s.pages = want; if (!s.on) return post({ op: 'toggle', i: i, value: 1 }).then(function () { s.on = true; return j; }); return j; });
  }
  document.addEventListener('mx:switch', function (e) {
    var w = e.target; if (w.getAttribute('data-p-op') === 'page') { setTimeout(function () { back(w.getAttribute('data-p-page')); }, 700); return; } // saved by the shared switch script: show the page as it is now
    if (!w.hasAttribute('data-lp-pic')) return;
    var on = e.detail.on, pg = w.getAttribute('data-page'); w.setAttribute('aria-busy', 'true');
    put(+w.getAttribute('data-lp-pic'), pg, on).then(function () { SL.toast('Saved'); back(pg); }).catch(function (x) { w.removeAttribute('aria-busy'); w.classList.toggle('on', !on); w.setAttribute('aria-checked', String(!on)); bad(x); });
  });
  root.addEventListener('click', function (e) {
    var s = e.target.closest('[data-lp-std]'), x = e.target.closest('[data-lp-del]');
    if (s) {
      if (s.hasAttribute('data-lp-nostd')) { reset(); return; }
      var pg = s.getAttribute('data-lp-std'); s.disabled = true;
      // standard ones on first, so the page is never left without a picture
      slides.reduce(function (p, v, i) { return v.std && !(v.on && v.pages.indexOf(pg) >= 0) ? p.then(function () { return put(i, pg, true); }) : p; }, Promise.resolve())
        .then(function () { return slides.reduce(function (p, v, i) { return !v.std && v.on && v.pages.indexOf(pg) >= 0 ? p.then(function () { return put(i, pg, false); }) : p; }, Promise.resolve()); })
        .then(function () { SL.toast('The standard pictures show again on this page'); back(pg); }).catch(function (er) { s.disabled = false; bad(er); });
    }
    if (x) SL.ask('Delete this picture? ' + x.getAttribute('data-name') + ' goes from every sign-in page. It cannot be brought back.', 'Delete picture', function () {
      post({ op: 'delete', i: x.getAttribute('data-lp-del') }).then(function () { SL.toast('Picture deleted'); back(); }).catch(bad);
    });
  });
  function reset() { SL.ask('Use the standard pictures everywhere? Every uploaded picture and its words go from all sign-in pages.', 'Use the standard pictures', function () { post({ op: 'reset' }).then(function (j) { SL.toast(j.message); back(); }).catch(bad); }); }
  document.addEventListener('click', function (e) { if (e.target.closest('[data-lp-reset]')) setTimeout(reset, 350); });

  function small(file) {
    return new Promise(function (ok, no) {
      if (!/^image\/(jpeg|png|webp)$/.test(file.type)) return no(new Error('Use a JPG, PNG or WebP picture.'));
      var u = URL.createObjectURL(file), img = new Image();
      img.onerror = function () { URL.revokeObjectURL(u); no(new Error('That picture could not be opened.')); };
      img.onload = function () {
        URL.revokeObjectURL(u); if (file.size <= limit && img.naturalWidth <= 2560) return ok(file);
        var w = Math.min(2560, img.naturalWidth), q = 0.88;
        (function go() {
          var c = document.createElement('canvas'); c.width = w; c.height = Math.round(img.naturalHeight * w / img.naturalWidth); c.getContext('2d').drawImage(img, 0, 0, c.width, c.height);
          c.toBlob(function (b) {
            if (!b) return no(new Error('That picture could not be read.'));
            if (b.size <= limit) return ok(new File([b], 'picture.jpg', { type: 'image/jpeg' }));
            if (q > 0.6) q -= 0.1; else if (w > 1280) w = Math.round(w * 0.75); else return no(new Error('That picture is still too big after making it smaller.'));
            go();
          }, 'image/jpeg', q);
        })();
      };
      img.src = u;
    });
  }
  root.addEventListener('change', function (e) {
    var i = e.target.closest('[data-lp-file]'); if (!i || !i.files || !i.files[0]) return;
    var pg = i.getAttribute('data-lp-file'), lab = i.closest('label').querySelector('span'), f = i.files[0]; i.value = ''; i.disabled = true; lab.textContent = 'Sending…';
    small(f).then(function (p) { var d = new FormData(); d.append('op', 'upload'); d.append('pictures[]', p, p.name); d.append('pages[]', pg); return SL.post(ep, d); })
      .then(function (j) { if (!j.success) throw new Error(j.message || 'The picture was not saved.'); SL.toast(j.message); back(pg); })
      .catch(function (x) { i.disabled = false; lab.textContent = 'Upload a picture'; bad(x); });
  });
})();
