/* Hand over and tracking forms on a phone (views/sl/phone/Handover.php, TrackingUpdate.php). Posts #ops-form to its action
   and reads the replies the web form reads ({success, message(s), errors, redirect}). When the server asks for the pickup
   code, the code sheet opens (ajax/pickup_code/pickup_code_ajax.php) and the form is sent again after it is checked. */
(function () {
  'use strict';
  var SL = window.SL, f = document.getElementById('ops-form');
  /* long lists: ten more rows at a time */
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-r1-more]'); if (!b) return;
    var list = document.querySelector('[data-r1-list]'), left = list.querySelectorAll(':scope > [hidden]'), n = +b.getAttribute('data-r1-more') * 3;
    Array.prototype.slice.call(left, 0, n).forEach(function (x) { x.hidden = false; });
    if (left.length <= n) b.parentNode.hidden = true;
  });
  if (!f || !SL) return;
  var PC = 'ajax/pickup_code/pickup_code_ajax.php', busy = false, resend = false;
  var plain = function (t) { return String(Array.isArray(t) ? t.join(' ') : t == null ? '' : t).replace(/<[^>]*>/g, ' ').replace(/\s+/g, ' ').trim(); };
  var okOf = function (j) { return !!j && (j.success === true || j.ok === true || j.status === 'success'); };
  function words(j, ok) {
    if (j && Array.isArray(j.messages) && j.messages.length) return plain(j.messages);
    if (j && j.message) return plain(j.message);
    if (j && j.errors) { var v = Object.keys(j.errors).map(function (k) { return plain(j.errors[k]); }).filter(Boolean); if (v.length) return v.join(' '); }
    return ok ? 'Saved' : 'Not saved. Try again.';
  }
  function clear(el) { el.classList.remove('is-invalid'); el.removeAttribute('aria-invalid'); var b = el.closest('.mx-f'), x = b && b.querySelector('.r1-err'); if (x) x.remove(); }
  function wrong(el, t) {
    clear(el); el.classList.add('is-invalid'); el.setAttribute('aria-invalid', 'true');
    var s = document.createElement('span'); s.className = 'r1-err'; s.textContent = t; (el.closest('.mx-f') || el.parentNode).appendChild(s);
  }
  f.addEventListener('input', function (e) { if (e.target.classList.contains('is-invalid')) clear(e.target); });
  f.addEventListener('change', function (e) { if (e.target.classList.contains('is-invalid')) clear(e.target); });

  /* the country used last on this phone is offered again */
  f.querySelectorAll('[data-r1-keep]').forEach(function (s) {
    var k = 'sl-r1-' + s.getAttribute('data-r1-keep');
    try { var v = localStorage.getItem(k); if (v && !s.value) { s.value = v; if (s.selectedIndex < 0) s.value = ''; } } catch (e) {}
    s.addEventListener('change', function () { try { localStorage.setItem(k, s.value); } catch (e) {} });
  });
  var own = f.querySelector('[data-ops-owner]');
  if (own) own.addEventListener('click', function () { f.elements.person_receives.value = own.getAttribute('data-ops-owner'); clear(f.elements.person_receives); });

  /* ---- signature ---- */
  var cv = f.querySelector('canvas[data-sig]');
  if (cv) (function () {
    var out = f.elements['sig-dataUrl'], ctx = cv.getContext('2d'), on = false, lines = [], clr = f.querySelector('[data-sig-clear]');
    function paint() {
      var r = cv.getBoundingClientRect(), d = window.devicePixelRatio || 1; if (!r.width) return;
      cv.width = r.width * d; cv.height = r.height * d; ctx.scale(d, d); ctx.lineWidth = 2.4; ctx.lineCap = ctx.lineJoin = 'round'; ctx.strokeStyle = '#1E1D1A'; /* ink on white paper, also in dark mode */
      lines.forEach(function (l) { ctx.beginPath(); ctx.moveTo(l[0][0], l[0][1]); if (l.length === 1) ctx.lineTo(l[0][0] + .1, l[0][1]); l.forEach(function (p) { ctx.lineTo(p[0], p[1]); }); ctx.stroke(); });
    }
    function save() { var y = lines.length > 0; out.disabled = !y; out.value = y ? cv.toDataURL('image/png') : ''; clr.hidden = !y; }
    var at = function (e) { var r = cv.getBoundingClientRect(); return [e.clientX - r.left, e.clientY - r.top]; };
    cv.addEventListener('pointerdown', function (e) { on = true; try { cv.setPointerCapture(e.pointerId); } catch (x) {} lines.push([at(e)]); paint(); });
    cv.addEventListener('pointermove', function (e) { if (!on) return; var l = lines[lines.length - 1], p = at(e), q = l[l.length - 1]; l.push(p); ctx.beginPath(); ctx.moveTo(q[0], q[1]); ctx.lineTo(p[0], p[1]); ctx.stroke(); });
    ['pointerup', 'pointercancel'].forEach(function (n) { cv.addEventListener(n, function () { if (!on) return; on = false; save(); }); });
    clr.addEventListener('click', function () { lines = []; paint(); save(); });
    paint(); addEventListener('resize', function () { paint(); if (lines.length) save(); });
  })();

  /* ---- photo: camera or gallery, made smaller before it is sent ---- */
  var file = f.elements.miarchivo, small = null;
  if (file) (function () {
    var img = f.querySelector('[data-ph-img]'), rm = f.querySelector('[data-ph-clear]'), url = '';
    function show(b) { if (url) URL.revokeObjectURL(url); url = b ? URL.createObjectURL(b) : ''; img.hidden = rm.hidden = !b; if (b) img.src = url; else img.removeAttribute('src'); clear(file); }
    f.querySelectorAll('[data-ph-pick]').forEach(function (b) { b.addEventListener('click', function () { if (b.getAttribute('data-ph-pick') === 'camera') file.setAttribute('capture', 'environment'); else file.removeAttribute('capture'); file.click(); }); });
    rm.addEventListener('click', function () { file.value = ''; small = null; show(null); });
    file.addEventListener('change', function () {
      var p = file.files[0]; small = null; if (!p) { show(null); return; }
      if (!/^image\//.test(p.type)) { SL.toast('Pick a photo', true); file.value = ''; show(null); return; }
      show(p);
      if (p.size < 1200000 && /jpeg|png/.test(p.type)) return;
      img.onload = function () { /* JPG, longest side 1800 px: phone cameras go over the size limit, and HEIC is not accepted */
        img.onload = null; var k = Math.min(1, 1800 / Math.max(img.naturalWidth, img.naturalHeight)), c = document.createElement('canvas'); c.width = img.naturalWidth * k; c.height = img.naturalHeight * k; c.getContext('2d').drawImage(img, 0, 0, c.width, c.height);
        c.toBlob(function (b) { if (b && file.files[0] === p) small = b; }, 'image/jpeg', .85);
      };
    });
  })();

  /* ---- pickup code ---- */
  var mod = f.getAttribute('data-pickup-module'), pid = f.getAttribute('data-pickup-id'), box = document.getElementById('ops-code'), cf = box && box.querySelector('form');
  var say = function (t, bad) { var s = box.querySelector('[data-oc-say]'); s.textContent = t; s.classList.toggle('r1-err', !!bad); };
  var ask = function (o) { o.module = mod; o['order_ids[0]'] = pid; return SL.post(PC, o); };
  function checked() {
    var b = f.querySelector('[data-ops-code]');
    if (b) { b.disabled = true; f.querySelector('[data-ops-codet]').textContent = 'Checked. The parcel can go.'; var p = f.querySelector('[data-ops-codep]'); p.textContent = 'Checked'; p.className = 'sl-pill delivered'; }
    SL.sheetClose(); SL.toast('Code checked');
    if (resend) { resend = false; send(); }
  }
  function openCode() {
    SL.sheet('code', f.querySelector('[data-ops-code]') || f.querySelector('[type=submit]')); if (!cf) return;
    cf.elements.code.value = ''; say('Looking for the code…');
    ask({ action: 'state' }).then(function (r) {
      if (!okOf(r)) { say(plain(r.message) || 'Could not read the code. Try again.', true); return; }
      if (r.verified) { checked(); return; }
      say(r.live ? 'A code was sent' + (r.live.sent_at ? ' at ' + r.live.sent_at : '') + '. Ask the customer to read it out.' : 'No code has been sent yet. Send one, then type it here.');
    }).catch(function () { say('No connection. Close this and try again.', true); });
  }
  var cb = f.querySelector('[data-ops-code]'); if (cb) cb.addEventListener('click', function () { resend = false; openCode(); });
  if (cf) {
    cf.addEventListener('submit', function (e) {
      e.preventDefault(); var v = cf.elements.code.value.replace(/\D/g, ''), b = cf.querySelector('[type=submit]'); if (b.disabled) return;
      if (v.length !== 6) { say('Type the 6 digits first.', true); cf.elements.code.focus(); return; }
      b.disabled = true;
      ask({ action: 'verify', code: v }).then(function (r) { if (okOf(r)) checked(); else { say(plain(r.message) || 'Wrong code', true); cf.elements.code.value = ''; cf.elements.code.focus(); } })
        .catch(function () { say('No connection. Try again.', true); }).finally(function () { b.disabled = false; });
    });
    box.querySelector('[data-oc-send]').addEventListener('click', function (e) {
      var b = e.currentTarget; if (b.disabled) return; b.disabled = true;
      ask({ action: 'generate', context: 'handover' }).then(function (r) { say(plain(r.message) || (okOf(r) ? 'Code sent' : 'Not sent'), !okOf(r)); })
        .catch(function () { say('No connection. The code was not sent.', true); }).finally(function () { setTimeout(function () { b.disabled = false; }, 3000); });
    });
  }

  /* ---- save ---- */
  function send() {
    if (busy) return;
    var bad = Array.prototype.filter.call(f.querySelectorAll('[required]'), function (i) { clear(i); if (String(i.value).trim()) return false; wrong(i, i.tagName === 'SELECT' ? 'Choose one' : 'Fill this in'); return true; });
    if (bad.length) { SL.toast('Something is missing', true); bad[0].scrollIntoView({ block: 'center' }); bad[0].focus({ preventScroll: true }); return; }
    var fd = new FormData(f), b = f.querySelector('[type=submit]'), gone = false; if (small) fd.set('miarchivo', small, 'photo.jpg');
    busy = true; b.disabled = true; b.classList.add('loading');
    SL.post(f.getAttribute('action'), fd).then(function (j) {
      /* a server notice printed before the reply hides it: read the reply itself */
      if (j && typeof j.message === 'string' && !j.errors && j.message.indexOf('{"') >= 0) try { j = JSON.parse(j.message.slice(j.message.indexOf('{"'))); } catch (e) {}
      var ok = okOf(j);
      if (!ok && mod && j && ((j.errors && j.errors.pickup_code) || j.pickup_code)) { resend = true; openCode(); return; }
      var first = null;
      if (!ok && j && j.errors) Object.keys(j.errors).forEach(function (k) { var i = f.elements[k]; if (!i || !i.tagName) return; wrong(i, plain(j.errors[k])); first = first || i; });
      SL.toast(words(j, ok), !ok);
      if (first) { (first.closest('.mx-f') || first).scrollIntoView({ block: 'center' }); if (first.type !== 'file') first.focus({ preventScroll: true }); }
      if (ok) { gone = true; setTimeout(function () { location.replace(j.redirect || f.getAttribute('data-ok')); }, 600); }
    }).catch(function (e) { SL.toast(e && /session/i.test(e.message || '') ? e.message : 'No connection. Nothing was saved: try again.', true); })
      .finally(function () { busy = false; b.classList.remove('loading'); if (!gone) b.disabled = false; });
  }
  f.addEventListener('submit', function (e) { e.preventDefault(); resend = false; send(); });
})();
