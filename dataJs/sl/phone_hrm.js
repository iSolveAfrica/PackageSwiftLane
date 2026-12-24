/* Phone HR & Payroll screens (views/sl/phone/HrmHub.php, Attendance.php, StaffProfile.php).
   Forms and buttons marked data-hr-post send to ajax/hrm/hrm_ajax.php (?action=…), which answers {ok, message|error}.
   The CSRF token comes from the page's <meta name="csrf-token"> as on the web page. Reloads on success. */
(function () {
  'use strict';
  var meta = function (n) { var m = document.querySelector('meta[name="' + n + '"]'); return m ? m.content : ''; };
  var toast = function (t, bad) {
    if (window.SL && SL.toast) { SL.toast(t, !!bad); return; }
    var el = document.getElementById('sl-toast'); if (!el) { alert(t); return; }
    el.textContent = t; el.hidden = false; el.classList.toggle('bad', !!bad); setTimeout(function () { el.hidden = true; }, 3000);
  };
  var send = function (action, data, el) {
    if (el.getAttribute('aria-busy') === 'true') return;
    el.setAttribute('aria-busy', 'true'); el.classList.add('loading');
    var going = false;
    data.append(meta('csrf-param') || '_csrf_token', meta('csrf-token'));
    fetch('ajax/hrm/hrm_ajax.php?action=' + encodeURIComponent(action), { method: 'POST', body: data, credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-Token': meta('csrf-token') } })
      .then(function (r) { return r.json(); })
      .then(function (j) {
        var ok = j && j.ok === true;
        var msg = j.message || j.error || (j.errors ? Object.keys(j.errors).map(function (k) { return j.errors[k]; }).join(' ') : '') || (ok ? 'Done' : 'Not saved');
        going = ok;
        if (ok) SL.reload(msg); else toast(msg, true);
      })
      .catch(function (err) { toast((err && err.message) || SL.netError, true); })
      .finally(function () { if (going) return; el.removeAttribute('aria-busy'); el.classList.remove('loading'); }); // stays locked until the next page
  };
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-hr-post]');
    if (!b || b.tagName === 'FORM') return;
    e.preventDefault();
    var ask = b.getAttribute('data-hr-confirm');
    var fd = new FormData();
    Array.prototype.forEach.call(b.attributes, function (a) { if (a.name.indexOf('data-p-') === 0) fd.append(a.name.slice(7), a.value); });
    if ((ask || b.hasAttribute('data-hr-note')) && window.SL && SL.sheet && document.getElementById('hr-ask-f')) {
      waiting = { b: b, fd: fd, field: b.hasAttribute('data-hr-note') ? (b.getAttribute('data-hr-note-field') || 'note') : '' };
      var el = function (id) { return document.getElementById(id); };
      el('hr-ask-t').textContent = waiting.field ? b.getAttribute('data-hr-note') : ask;
      el('hr-ask-n').hidden = !waiting.field; el('hr-ask-v').value = ''; el('hr-ask-v').required = !!waiting.field;
      el('hr-ask-b').textContent = b.textContent.trim(); el('hr-ask-b').classList.toggle('bad', b.classList.contains('bad'));
      SL.sheet('hr-ask', b);
      return;
    }
    if (b.hasAttribute('data-hr-note')) {
      var note = prompt(b.getAttribute('data-hr-note') || 'Add a note');
      if (note === null) return;
      fd.append(b.getAttribute('data-hr-note-field') || 'note', note);
    }
    send(b.getAttribute('data-hr-post'), fd, b);
  });
  var waiting = null;
  document.addEventListener('submit', function (e) {
    var f = e.target;
    if (f.id === 'hr-ask-f') {
      e.preventDefault();
      if (!waiting) return;
      if (waiting.field) waiting.fd.set(waiting.field, document.getElementById('hr-ask-v').value.trim());
      send(waiting.b.getAttribute('data-hr-post'), waiting.fd, document.getElementById('hr-ask-b'));
      return;
    }
    if (!f.matches('form[data-hr-post]')) return;
    e.preventDefault();
    send(f.getAttribute('data-hr-post'), new FormData(f), f);
  });
  /* live clock on the check-in screens */
  var pad = function (n) { return (n < 10 ? '0' : '') + n; };
  var clocks = document.querySelectorAll('[data-hr-clock]');
  if (clocks.length) setInterval(function () { var d = new Date(); clocks.forEach(function (c) { c.textContent = pad(d.getHours()) + ':' + pad(d.getMinutes()); }); }, 5000);
})();
