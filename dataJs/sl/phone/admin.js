/* Management phone screens: the settings search of Controls, the decisions of Approvals and the written summary of Forensics. */
(function () {
  'use strict';
  /* Controls: every setting shows while searching; a group without a match hides with its heading (runs after v2.js) */
  var find = document.querySelector('[data-lx-find]');
  if (find) find.addEventListener('input', function () {
    setTimeout(function () {
      var on = find.value.trim() !== '', list = document.getElementById('lx-controls');
      list.querySelectorAll('[data-lx-group]').forEach(function (g) {
        g.hidden = (g.hasAttribute('data-lx-more') && !on) || (on && !g.querySelector('[data-v2-item]:not([hidden])'));
      });
    }, 0);
  });

  /* Approvals: form[data-lx-decide] with two buttons (value yes | no). data-url, data-yes / data-no (JSON parameters), data-note (field name) */
  document.addEventListener('submit', function (e) {
    var f = e.target;
    if (!f.matches('form[data-lx-decide]')) return;
    e.preventDefault();
    if (f.getAttribute('aria-busy') === 'true') return;
    var b = e.submitter, yes = !b || b.value === 'yes', ta = f.querySelector('textarea'), note = ta ? ta.value.trim() : '', err = f.querySelector('[data-lx-err]');
    function say(m) { if (err) { err.textContent = m; err.hidden = !m; } }
    say('');
    if (!yes && f.hasAttribute('data-need-no') && !note) { say('Write why, so they know what to change.'); ta.focus(); return; }
    var p = JSON.parse(f.getAttribute(yes ? 'data-yes' : 'data-no')), fd = new FormData();
    Object.keys(p).forEach(function (k) { if (Array.isArray(p[k])) p[k].forEach(function (v) { fd.append(k + '[]', v); }); else fd.append(k, p[k]); });
    if (f.getAttribute('data-note')) fd.append(f.getAttribute('data-note'), note);
    f.setAttribute('aria-busy', 'true');
    f.querySelectorAll('button').forEach(function (x) { x.disabled = true; });
    if (b) b.classList.add('loading');
    SL.post(f.getAttribute('data-url'), fd).then(function (j) {
      if (j.ok === true || j.success === true) { SL.sheetClose(); SL.toast(yes ? 'Approved' : 'Answered: no'); setTimeout(function () { location.reload(); }, 500); return; }
      say(j.error || j.message || (j.errors && j.errors.join && j.errors.join('. ')) || 'Not saved. Try again.');
      free();
    }).catch(function (x) { say((x && x.message) || 'Not saved: no connection. Try again.'); free(); });
    function free() { f.removeAttribute('aria-busy'); f.querySelectorAll('button').forEach(function (x) { x.disabled = false; }); if (b) b.classList.remove('loading'); }
  });

  /* Forensics: [data-lx-ai] asks forensics.php?ai=1 about one scope; form[data-lx-ask] asks a written question. The answer is shown as plain text. */
  function ask(params, box, btn) {
    if (btn.disabled) return;
    btn.disabled = true; btn.classList.add('loading');
    box.hidden = false; box.setAttribute('aria-busy', 'true'); box.textContent = 'Reading the evidence…';
    SL.post('forensics.php?ai=1', params).then(function (j) {
      box.textContent = j.ok ? String(j.text || 'Nothing to report.').replace(/[*_#`]+/g, '').trim() : (j.error || j.message || 'No answer. Try again.');
      if (j.ok && j.source !== 'ai') { var s = document.createElement('small'); s.textContent = j.note || 'Counted from the records.'; box.appendChild(s); }
    }).catch(function (e) { box.textContent = (e && e.message) || 'No answer. Try again.'; })
      .finally(function () { btn.disabled = false; btn.classList.remove('loading'); box.removeAttribute('aria-busy'); });
  }
  document.addEventListener('click', function (e) {
    var b = e.target.closest('button[data-lx-ai]');
    if (b) ask(JSON.parse(b.getAttribute('data-lx-ai')), document.getElementById(b.getAttribute('data-out') || 'lx-ai'), b);
  });
  document.addEventListener('submit', function (e) {
    var f = e.target;
    if (!f.matches('form[data-lx-ask]')) return;
    e.preventDefault();
    var q = f.querySelector('textarea').value.trim();
    if (!q) { f.querySelector('textarea').focus(); return; }
    var p = JSON.parse(f.getAttribute('data-lx-ask')); p.q = q;
    ask(p, document.getElementById('lx-ai'), f.querySelector('[type=submit]'));
  });
})();
