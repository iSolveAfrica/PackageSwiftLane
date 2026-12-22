/* Account security of staff on a phone (views/sl/phone/ProfileEdit.staff.php): WhatsApp number with a code, the "forget this
   device" question, server messages at the field they are about, and the Details tab with its save bar. */
(function () {
  'use strict';
  if (window.slR5Profile) return;
  window.slR5Profile = 1;
  var SL = window.SL || {}, $ = function (id) { return document.getElementById(id); };

  /* ---- a message under a field, the same look as the shared form handler ---- */
  function clear(box) {
    box.querySelectorAll('.sl-err').forEach(function (x) { x.remove(); });
    box.querySelectorAll('.is-invalid').forEach(function (x) { x.classList.remove('is-invalid'); x.removeAttribute('aria-invalid'); });
  }
  function mark(el, text) {
    if (!el) return;
    el.classList.add('is-invalid'); el.setAttribute('aria-invalid', 'true');
    var s = document.createElement('span'); s.className = 'sl-err'; s.setAttribute('role', 'alert'); s.textContent = text;
    el.parentNode.appendChild(s);
  }
  document.addEventListener('sl:done', function (e) {
    var f = e.target, j = e.detail || {};
    if (j.success === true || j.status === 'success' || !f.matches || !f.matches('form')) return;
    var fid = f.getAttribute('id'); /* f.id is the hidden field named id */
    var note = f.querySelector('[data-r3-note]');
    if (note) { note.textContent = j.message || 'The photo could not be saved. Try again.'; return; }
    if (fid === 'pe5-doc' && !j.errors) {
      /* this endpoint answers with one sentence: put it at the field it is about */
      var t = f.elements.namedItem('document_type'), n = f.elements.namedItem('document_number'), m = j.message || '', at = null;
      if (/both/i.test(m)) at = t.value ? n : t; else if (/number/i.test(m)) at = n; else if (/type/i.test(m)) at = t;
      if (at) { mark(at, m); at.focus(); }
    }
    if (fid === 'pe5-form' && j.errors) {
      /* address_2 = the second address on the screen: mark what is still empty in it */
      var rows = f.querySelectorAll('[data-addr-row]');
      Object.keys(j.errors).forEach(function (k) {
        var x = /^address_(\d+)$/.exec(k), row = x && rows[x[1] - 1]; if (!row) return;
        var empty = Array.prototype.filter.call(row.querySelectorAll('select,input:not([type=hidden])'), function (el) { return !el.value.trim(); });
        empty.forEach(function (el, i) { if (i) { el.classList.add('is-invalid'); el.setAttribute('aria-invalid', 'true'); } else mark(el, j.errors[k]); });
      });
      var first = f.querySelector('.is-invalid'); if (first) first.focus();
    }
  });

  /* ---- forget one device ---- */
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-r5p-forget]'), go = $('pe5-fgo'); if (!b || !go) return;
    go.setAttribute('data-p-id', b.getAttribute('data-r5p-forget'));
    document.querySelector('[data-r5p-dev]').textContent = b.getAttribute('data-name');
    SL.sheet('pe5-forget', b);
  });

  /* ---- tabs: the save bar belongs to Details, and a reload after saving comes back to it ---- */
  var tabs = $('pe5-tabs'), foot = $('pe5-foot');
  if (tabs) {
    tabs.addEventListener('click', function (e) {
      var t = e.target.closest('[role=tab]'); if (!t) return;
      foot.hidden = t.id !== 'pe5-t2';
      history.replaceState(history.state, '', location.pathname + location.search + '#' + t.getAttribute('data-hash'));
    });
    /* a kept draft is always one of the Details form */
    document.addEventListener('click', function (e) { if (e.target.closest('[data-dc-back]')) $('pe5-t2').click(); }, true);
    var open = function () { if (location.hash === '#details') $('pe5-t2').click(); };
    addEventListener('hashchange', open); setTimeout(open, 0);
  }

  /* ---- WhatsApp number: send a code, then confirm it ---- */
  var box = $('pe5-wab'); if (!box) return;
  var phone = $('pe5-phone'), code = $('pe5-code'), ok = $('pe5-ok'), busy = false;
  function step(n) { box.querySelectorAll('[data-step]').forEach(function (s) { s.hidden = s.getAttribute('data-step') !== String(n); }); }
  function say(t) { ok.hidden = !t; ok.textContent = t || ''; }
  function saved() { SL.toast('WhatsApp number saved'); setTimeout(function () { location.reload(); }, 600); }
  function call(btn, url, data, done, field) {
    if (busy) return; busy = true; btn.disabled = true; clear(box); say('');
    SL.post(url, data).then(function (j) { if (j.status === 'success') done(j); else { mark(field(), j.message || 'That did not work. Try again.'); } })
      .catch(function (x) { mark(field(), x && /session/.test(x.message) ? x.message : 'No connection. Nothing was changed.'); })
      .finally(function () { busy = false; btn.disabled = false; });
  }
  function send(btn, again) {
    var v = phone.value.trim(); clear(box);
    if (!v) { mark(phone, 'Enter your WhatsApp number with the country code.'); phone.focus(); return; }
    var data = { phone: v }; if (again) data.resend = 1;
    call(btn, 'ajax/send_profile_phone_otp_ajax.php', data, function (j) {
      if (j.otp_required === false) { saved(); return; }
      $('pe5-masked').textContent = j.masked || v; step(2); say(again ? 'A new code has been sent.' : ''); code.focus();
    }, function () { return again ? code : phone; });
  }
  $('pe5-send').addEventListener('click', function () { send(this, false); });
  $('pe5-resend').addEventListener('click', function () { send(this, true); });
  $('pe5-other').addEventListener('click', function () { clear(box); say(''); code.value = ''; step(1); phone.focus(); });
  $('pe5-verify').addEventListener('click', function () {
    var c = code.value.replace(/\D/g, ''); clear(box);
    if (c.length < 4) { mark(code, 'Enter the code from WhatsApp.'); code.focus(); return; }
    call(this, 'ajax/verify_profile_phone_otp_ajax.php', { otp_code: c }, saved, function () { return code; });
  });
  phone.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); $('pe5-send').click(); } });
  code.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); $('pe5-verify').click(); } });
})();
