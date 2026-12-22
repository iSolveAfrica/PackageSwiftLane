/* Phone screens of messages, support, chat, notices and files: questions before something is removed or switched off
   are asked in a bottom sheet (dataJs/sl/phone/v2.js) instead of the browser's own box, and "Share" in the More sheet.
   Any control or form with data-sl-confirm="question" gets the sheet. Optional: data-sl-yes = the words on the button,
   data-sl-soft = not destructive. */
(function () {
  'use strict';
  var app = document.getElementById('sl-app'), SL = window.SL || {};
  if (!app) return;
  var sheet, target, passed = null;
  function make(tag, cls, text) { var n = document.createElement(tag); if (cls) n.className = cls; if (text) n.textContent = text; return n; }
  function build() {
    if (!app.querySelector('.v2-scrim')) { var s = make('button', 'v2-scrim'); s.type = 'button'; s.tabIndex = -1; s.setAttribute('data-sheet-close', ''); s.setAttribute('aria-label', 'Close'); app.append(s); }
    sheet = make('section', 'v2-sheet'); sheet.id = 'sheet-na-ask'; sheet.inert = true; sheet.tabIndex = -1;
    sheet.setAttribute('role', 'alertdialog'); sheet.setAttribute('aria-modal', 'true'); sheet.setAttribute('aria-labelledby', 'na-ask-t'); sheet.setAttribute('aria-describedby', 'na-ask-x');
    var grab = make('div', 'mx-grab'), head = make('div', 'v2-shh'), t = make('b', '', ''), body = make('div', 'v2-shb'), p = make('p', 'na-askx'), b = make('div', 'mx-btns'), yes = make('button', 'mx-btn'), no = make('button', 'mx-btn sec', 'Keep it as it is');
    grab.setAttribute('aria-hidden', 'true'); t.id = 'na-ask-t'; p.id = 'na-ask-x'; yes.type = no.type = 'button'; no.setAttribute('data-sheet-close', '');
    yes.addEventListener('click', function () {
      var go = target; SL.sheetClose();
      setTimeout(function () { passed = go; if (go.tagName === 'FORM') { if (go.requestSubmit) go.requestSubmit(); else go.submit(); } else go.click(); passed = null; }, 120);
    });
    head.append(t); b.append(yes, no); body.append(p, b); sheet.append(grab, head, body); app.append(sheet);
    sheet._t = t; sheet._p = p; sheet._y = yes; sheet._n = no;
  }
  function ask(x, from) {
    var q = x.getAttribute('data-sl-confirm'), cut = q.indexOf('?'), words = x.getAttribute('data-sl-yes') || (x.tagName === 'FORM' ? '' : (x.textContent || '').trim()) || x.getAttribute('aria-label') || 'Yes, go on';
    if (!sheet) build();
    target = x;
    sheet._t.textContent = cut > 0 ? q.slice(0, cut + 1) : 'Are you sure?';
    sheet._p.textContent = cut > 0 ? q.slice(cut + 1).trim() : q; sheet._p.hidden = !sheet._p.textContent;
    sheet._y.textContent = words; sheet._y.className = 'mx-btn' + (x.hasAttribute('data-sl-soft') ? '' : ' bad');
    sheet._n.textContent = x.hasAttribute('data-sl-soft') ? 'Not now' : 'Keep it as it is';
    SL.sheet('na-ask', from || x);
  }
  addEventListener('click', function (e) {
    var x = e.target.closest && e.target.closest('[data-sl-confirm]');
    if (!x || x.tagName === 'FORM' || x === passed || !app.contains(x) || !SL.sheet) return;
    e.preventDefault(); e.stopImmediatePropagation(); ask(x);
  }, true);
  addEventListener('submit', function (e) {
    var x = e.target; if (!x.hasAttribute || !x.hasAttribute('data-sl-confirm') || x === passed || !SL.sheet) return;
    e.preventDefault(); e.stopImmediatePropagation(); ask(x, e.submitter);
  }, true);
  /* scripts of these pages ask with SL.ask(question, words, then) */
  SL.ask = function (q, words, then, soft) {
    var b = make('button'); b.setAttribute('data-sl-confirm', q); b.setAttribute('data-sl-yes', words); if (soft) b.setAttribute('data-sl-soft', ''); b.click = then; ask(b, document.activeElement);
  };

  /* <button data-na-ins="{name}"> puts the word where the cursor is in the message of the same form */
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-na-ins]'); if (!b) return;
    var f = b.closest('form') || document, t = document.activeElement && document.activeElement.matches('textarea,input[type="text"]') && f.contains(document.activeElement) ? document.activeElement : (f.querySelector('textarea[data-na-body]') || f.querySelector('textarea')), w = b.getAttribute('data-na-ins');
    if (!t || t.readOnly) return;
    var at = t.selectionStart == null ? t.value.length : t.selectionStart, end = t.selectionEnd == null ? at : t.selectionEnd;
    t.value = t.value.slice(0, at) + w + t.value.slice(end); t.focus(); t.setSelectionRange(at + w.length, at + w.length);
    t.dispatchEvent(new Event('input', { bubbles: true }));
  });
  document.addEventListener('click', function (e) {
    if (!e.target.closest('[data-na-share]')) return;
    var u = location.href.split('#')[0];
    if (navigator.share) navigator.share({ title: document.title, url: u }).catch(function () {});
    else if (navigator.clipboard) navigator.clipboard.writeText(u).then(function () { if (SL.toast) SL.toast('Link copied'); });
  });
  /* <button data-na-submit="form-id"> sends a hidden form of this screen */
  document.addEventListener('click', function (e) { var b = e.target.closest('[data-na-submit]'), f = b && document.getElementById(b.getAttribute('data-na-submit')); if (f) f.submit(); });
  window.SL = SL;
})();
