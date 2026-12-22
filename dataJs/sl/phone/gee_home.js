/* Support home on the phone (views/sl/phone/SupportHelp.php). support_help.js runs the chat; this file shows the home
   (greeting, what needs you, question tiles) until a conversation has messages, and wires the quick-question strip. */
(function () {
  'use strict';
  var $ = function (s) { return document.querySelector(s); };
  var home = $('[data-gee-home]'), thread = $('#hp-thread'), text = $('#hp-text'), form = $('#hp-form'), face = $('[data-gee-face]'), old = $('[data-gee-old]'), chats = $('#hp-chats'), state = $('#hp-human');
  if (!home || !thread || !form) return;
  function sync() {
    // The welcome line alone (id "w") is not a conversation: the home says it better.
    var talking = Array.prototype.some.call(thread.querySelectorAll('[data-id]'), function (n) { return n.getAttribute('data-id') !== 'w'; });
    home.hidden = talking; thread.hidden = !talking;
    if (face && state) face.classList.toggle('hu', state.hidden || !(window.SL_HELP && window.SL_HELP.king && window.SL_HELP.king.on));
    if (old && chats) old.hidden = !chats.querySelector('[data-conv]');
  }
  new MutationObserver(sync).observe(thread, { childList: true });
  if (state) new MutationObserver(sync).observe(state, { attributes: true, attributeFilter: ['hidden'] });
  if (chats) new MutationObserver(sync).observe(chats, { childList: true });
  document.addEventListener('click', function (e) {
    var q = e.target.closest('[data-gee-q]');
    if (q) { text.value = q.getAttribute('data-gee-q'); form.requestSubmit ? form.requestSubmit() : $('#hp-send').click(); return; }
    if (e.target.closest('[data-gee-new]')) { $('#hp-newchat').click(); return; }
    if (e.target.closest('[data-gee-human]')) { if (!state.hidden) state.click(); else text.focus(); }
  });
  sync();
})();
