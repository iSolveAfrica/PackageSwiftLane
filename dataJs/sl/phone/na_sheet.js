/* Phone screens of messages, support, chat, notices and files: names put into a message, "Share" in the More sheet,
   and buttons that send a hidden form. Questions (data-sl-confirm, SL.ask) live in assets/swiftlane/swiftlane.js. */
(function () {
  'use strict';
  var app = document.getElementById('sl-app'), SL = window.SL || {};
  if (!app) return;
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
