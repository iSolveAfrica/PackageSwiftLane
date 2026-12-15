/* Insights › Forensics (forensics.php): quick ranges, timeline source filters, AI investigation panel. */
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

  // ---------------------------------------------------------------------------
  // AI investigation panel: a wide panel on the right that expands to full screen. Every AI button on the page
  // opens it with its own evidence scope; follow-up questions send the earlier answers back as context.
  // ---------------------------------------------------------------------------
  function csrf() {
    var t = $('meta[name="csrf-token"]'), p = $('meta[name="csrf-param"]');
    return { token: t ? t.content : '', param: p ? p.content : '_csrf_token' };
  }
  function el(tag, cls, text) {
    var e = document.createElement(tag);
    if (cls) e.className = cls;
    if (text != null) e.textContent = text;
    return e;
  }
  function md(box, text) {
    if (window.marked && window.DOMPurify) {
      box.innerHTML = '<div class="ai-response-content">' + window.DOMPurify.sanitize(window.marked.parse(String(text || ''))) + '</div>';
    } else {
      box.appendChild(el('div', 'ai-response-plain', text));
    }
  }
  var SCOPE = { period: 'Whole period', day: 'One day', record: 'One package', staff: 'Staff member', customer: 'Customer', finding: 'Integrity check', row: 'One case' };
  var FOLLOW = {
    finding: ['Which case is the most serious?', 'Is one person behind most of these?', 'What should we change to stop this?'],
    row: ['What happened just before and after?', 'Has the same person done this elsewhere?', 'What should I check in the record?'],
    record: ['Which number could be on the box?', 'Who touched it last and why?', 'Is the current status right?'],
    staff: ['Show only their unusual actions', 'Did they work outside hours?', 'Which of their packages have problems?'],
    customer: ['Are any parcels missing?', 'Do payments match what was billed?', 'Who handled their parcels most?'],
    day: ['What went wrong?', 'Who was busiest?', 'Any night-time changes?'],
    period: ['What should I fix first?', 'Which staff need a closer look?', 'Which packages may be lost?']
  };

  var D = null, cur = null, lastFocus = null;
  function build() {
    if (D) return D;
    D = el('div', 'fx-dr');
    D.hidden = true;
    D.innerHTML = '<div class="fx-dr-bg" data-close></div>'
      + '<aside class="fx-dr-p" role="dialog" aria-modal="true" aria-labelledby="fx-dr-t">'
      + '<header class="fx-dr-h"><span class="fx-ai-badge"><i class="ic i-spark" aria-hidden="true"></i></span>'
      + '<div class="fx-dr-ht"><small class="fx-dr-scope"></small><h2 id="fx-dr-t"></h2></div>'
      + '<button type="button" class="fx-dr-b" data-new title="Start this investigation again" aria-label="Start again"><i class="ic ic-sm i-refresh" aria-hidden="true"></i></button>'
      + '<button type="button" class="fx-dr-b" data-copy title="Copy the conversation" aria-label="Copy the conversation"><i class="ic ic-sm i-copy" aria-hidden="true"></i></button>'
      + '<button type="button" class="fx-dr-b" data-wide title="Full screen" aria-label="Full screen" aria-pressed="false"><i class="ic ic-sm i-monitor" aria-hidden="true"></i></button>'
      + '<button type="button" class="fx-dr-b" data-close title="Close (Esc)" aria-label="Close"><i class="ic ic-sm i-x" aria-hidden="true"></i></button></header>'
      + '<div class="fx-dr-body" aria-live="polite"></div>'
      + '<footer class="fx-dr-f"><div class="fx-dr-sug"></div>'
      + '<form class="fx-dr-form"><textarea class="sl-in" rows="2" maxlength="600" placeholder="Ask a follow-up, or tell the AI what to dig into…" aria-label="Follow-up question"></textarea>'
      + '<button type="submit" class="sl-btn"><i class="ic ic-sm i-send" aria-hidden="true"></i>Ask</button></form>'
      + '<p class="fx-dr-legal">Answers come only from the evidence in Swiftlane. Check the timeline before acting on them.</p></footer></aside>';
    document.body.appendChild(D);
    D.addEventListener('click', function (e) {
      var t = e.target;
      if (t.closest('[data-close]')) close();
      else if (t.closest('[data-wide]')) { var w = D.classList.toggle('wide'); t.closest('[data-wide]').setAttribute('aria-pressed', w ? 'true' : 'false'); }
      else if (t.closest('[data-new]')) { if (cur) { cur.turns = []; $('.fx-dr-body', D).textContent = ''; send(cur.firstQ); } }
      else if (t.closest('[data-copy]')) copy();
      else if (t.closest('.fx-prompt')) send(t.closest('.fx-prompt').dataset.q);
    });
    var form = $('.fx-dr-form', D), ta = $('textarea', form);
    form.addEventListener('submit', function (e) {
      e.preventDefault();
      var q = ta.value.trim();
      if (q) { ta.value = ''; send(q); }
    });
    ta.addEventListener('keydown', function (e) {
      if (e.key === 'Enter' && !e.shiftKey) {
        e.preventDefault();
        if (form.requestSubmit) form.requestSubmit(); else form.dispatchEvent(new Event('submit', { cancelable: true }));
      }
    });
    document.addEventListener('keydown', function (e) {
      if (D.hidden) return;
      if (e.key === 'Escape') close();
      if (e.key === 'Tab') { // keep focus inside the panel
        var f = $$('button, textarea, a[href]', $('.fx-dr-p', D)).filter(function (x) { return !x.disabled && x.offsetParent; });
        if (!f.length) return;
        if (e.shiftKey && document.activeElement === f[0]) { e.preventDefault(); f[f.length - 1].focus(); }
        else if (!e.shiftKey && document.activeElement === f[f.length - 1]) { e.preventDefault(); f[0].focus(); }
      }
    });
    return D;
  }
  function close() {
    D.hidden = true;
    document.documentElement.classList.remove('fx-dr-open');
    if (lastFocus && lastFocus.focus) lastFocus.focus();
  }
  function copy() {
    if (!cur || !navigator.clipboard) return;
    navigator.clipboard.writeText('# ' + cur.title + '\n\n' + cur.turns.map(function (x) { return '**Q:** ' + x.q + '\n\n' + x.a; }).join('\n\n---\n\n'));
  }
  function suggestions(list) {
    var box = $('.fx-dr-sug', D);
    box.textContent = '';
    (list || []).forEach(function (q) {
      var b = el('button', 'fx-prompt', q);
      b.type = 'button';
      b.dataset.q = q;
      box.appendChild(b);
    });
  }
  function open(params, title, q) {
    build();
    lastFocus = document.activeElement;
    var key = JSON.stringify(params);
    if (!cur || cur.key !== key) { // a new subject starts a new conversation; the same one continues it
      cur = { key: key, params: params, title: title, turns: [], firstQ: q || '' };
      $('.fx-dr-body', D).textContent = '';
    }
    $('#fx-dr-t', D).textContent = title || 'AI investigation';
    var when = params.from ? params.from + (params.to && params.to !== params.from ? ' to ' + params.to : '') : (params.day || '');
    $('.fx-dr-scope', D).textContent = (SCOPE[params.scope] || 'Investigation') + (when ? ' · ' + when : '');
    suggestions(FOLLOW[params.scope] || FOLLOW.period);
    D.hidden = false;
    document.documentElement.classList.add('fx-dr-open');
    if (!cur.turns.length || q) send(q || '');
    else $('textarea', D).focus();
  }
  function send(q) {
    var body = $('.fx-dr-body', D), btn = $('.fx-dr-form button', D);
    var me = el('div', 'fx-msg me');
    me.appendChild(el('div', 'fx-bub', q || 'Investigate and summarise this'));
    body.appendChild(me);
    var ans = el('div', 'fx-msg ai'), bub = el('div', 'fx-bub');
    bub.innerHTML = '<span class="fx-dots" aria-hidden="true"><i></i><i></i><i></i></span><span class="mut">Investigating the evidence…</span>';
    ans.appendChild(bub);
    body.appendChild(ans);
    body.scrollTop = body.scrollHeight;
    btn.disabled = true;
    var c = csrf(), fd = new URLSearchParams();
    Object.keys(cur.params).forEach(function (k) { fd.append(k, cur.params[k]); });
    fd.append('q', q || '');
    fd.append('history', JSON.stringify(cur.turns.slice(-6)));
    fd.append(c.param, c.token);
    fetch('forensics.php?ai=1', { method: 'POST', credentials: 'same-origin', headers: { 'X-CSRF-TOKEN': c.token, 'X-Requested-With': 'XMLHttpRequest' }, body: fd })
      .then(function (r) { return r.json().catch(function () { return { ok: false, error: 'The server returned an unexpected answer (' + r.status + ').' }; }); })
      .then(function (j) {
        bub.textContent = '';
        if (!j || !j.ok) { bub.classList.add('err'); bub.textContent = (j && j.error) || 'Could not get an answer.'; return; }
        md(bub, j.text);
        bub.appendChild(el('div', 'fx-ai-note', j.source === 'ai' ? 'AI' + (j.model ? ' · ' + j.model : '') + ' · answered from the evidence' : (j.note || 'Computed summary.')));
        cur.turns.push({ q: q || 'Investigate and summarise this', a: String(j.text || '') });
        ans.scrollIntoView({ block: 'start' });
      })
      .catch(function () { bub.textContent = 'Network error. Try again.'; })
      .then(function () { btn.disabled = false; $('textarea', D).focus(); });
  }

  // Every [data-fx-ai] button opens the panel. Buttons inside a <summary> must not open or close the section.
  document.addEventListener('click', function (e) {
    var b = e.target.closest('button[data-fx-ai]');
    if (!b) return;
    e.preventDefault();
    e.stopPropagation();
    var p;
    try { p = JSON.parse(b.dataset.fxAi); } catch (x) { return; }
    open(p, b.dataset.title, b.dataset.q || '');
  });
  // Launcher cards: question box, main button and quick prompts.
  $$('.fx-ai').forEach(function (box) {
    var p = JSON.parse(box.dataset.fxAi || '{}'), title = box.dataset.title, q = $('.fx-ai-q', box);
    $('.fx-ai-ask', box).addEventListener('submit', function (e) { e.preventDefault(); open(p, title, q.value.trim()); q.value = ''; });
    $$('.fx-prompt', box).forEach(function (b) { b.addEventListener('click', function () { open(p, title, b.dataset.q); }); });
  });
})();
