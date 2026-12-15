/* Insights › Forensics (forensics.php): quick ranges, timeline source filters, AI summaries. */
(function () {
  'use strict';
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };

  // Quick range: fill the dates and submit.
  $$('.fx-preset').forEach(function (sel) {
    sel.addEventListener('change', function () {
      if (!sel.value) return;
      var p = sel.value.split('|'), f = sel.form;
      f.elements.from.value = p[0];
      f.elements.to.value = p[1];
      f.submit();
    });
  });

  // Timeline chips: show one source at a time, or only warnings. Each chip row drives the timeline in its card.
  $$('.fx-chips').forEach(function (row) {
    var card = row.closest('section') || document;
    var tl = $('.fx-tl', card);
    if (!tl) return;
    var src = '*', flag = false;
    function apply() {
      $$('.fx-ev', tl).forEach(function (li) {
        var ok = (src === '*' || li.dataset.src === src) && (!flag || li.dataset.tone === 'bad' || li.dataset.tone === 'warn');
        li.hidden = !ok;
      });
      // Hide day headers whose list is now empty.
      $$('.fx-list', tl).forEach(function (ol) {
        var any = $$('.fx-ev', ol).some(function (li) { return !li.hidden; });
        ol.hidden = !any;
        var h = ol.previousElementSibling;
        if (h && h.classList.contains('fx-day')) h.hidden = !any;
      });
    }
    row.addEventListener('click', function (e) {
      var b = e.target.closest('.fx-chip');
      if (!b) return;
      if (b.dataset.tone === 'flag') {
        flag = !flag;
        b.classList.toggle('on', flag);
      } else {
        src = b.dataset.src;
        $$('.fx-chip[data-src]', row).forEach(function (c) { c.classList.toggle('on', c === b); });
      }
      apply();
    });
  });

  // AI summaries.
  function csrf() {
    var t = $('meta[name="csrf-token"]'), p = $('meta[name="csrf-param"]');
    return { token: t ? t.content : '', param: p ? p.content : '_csrf_token' };
  }
  function render(el, text) {
    if (window.marked && window.DOMPurify) {
      var html = window.marked.parse(String(text || ''));
      el.innerHTML = '<div class="ai-response-content">' + window.DOMPurify.sanitize(html) + '</div>';
    } else {
      var pre = document.createElement('div');
      pre.className = 'ai-response-plain';
      pre.textContent = text;
      el.textContent = '';
      el.appendChild(pre);
    }
  }
  function ask(box, q) {
    var out = $('.fx-ai-out', box), btn = $('.fx-ai-go', box);
    var c = csrf(), body = new URLSearchParams();
    Object.keys(box.dataset).forEach(function (k) { body.append(k, box.dataset[k]); });
    body.append('q', q || '');
    body.append(c.param, c.token);
    out.hidden = false;
    out.classList.add('busy');
    out.textContent = 'Reading the evidence…';
    btn.disabled = true;
    fetch('forensics.php?ai=1', { method: 'POST', credentials: 'same-origin', headers: { 'X-CSRF-TOKEN': c.token, 'X-Requested-With': 'XMLHttpRequest' }, body: body })
      .then(function (r) { return r.json().catch(function () { return { ok: false, error: 'The server returned an unexpected answer (' + r.status + ').' }; }); })
      .then(function (j) {
        out.classList.remove('busy');
        if (!j || !j.ok) { out.textContent = (j && j.error) || 'Could not get a summary.'; return; }
        render(out, j.text);
        var note = document.createElement('div');
        note.className = 'fx-ai-note';
        note.textContent = j.source === 'ai' ? 'Written by AI from the evidence on this page' + (j.model ? ' (' + j.model + ')' : '') + '. Check the timeline before acting on it.' : (j.note || 'Computed summary.');
        out.appendChild(note);
      })
      .catch(function () { out.classList.remove('busy'); out.textContent = 'Network error. Try again.'; })
      .then(function () { btn.disabled = false; });
  }
  $$('.fx-ai').forEach(function (box) {
    var q = $('.fx-ai-q', box);
    $('.fx-ai-go', box).addEventListener('click', function () { ask(box, q.value); });
    q.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); ask(box, q.value); } });
  });
  $$('.fx-ex').forEach(function (b) {
    b.addEventListener('click', function () {
      var box = $('.fx-ai');
      if (!box) return;
      $('.fx-ai-q', box).value = b.dataset.q;
      ask(box, b.dataset.q);
    });
  });
})();
