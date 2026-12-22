/* Voice engines (views/sl/phone/DevVoice.php): play one sentence with the default voice, or with the phone's own voice when no service is set up. */
(function () {
  'use strict';
  var TEXT = 'Akwaaba! Your parcel has landed and is ready for pickup.', audio = null, link = '';
  function say(b, t) { b.querySelector('span').textContent = t; }
  function bad(m) { if (window.SL && SL.toast) SL.toast(m, true); }

  var b = document.querySelector('[data-voice-test]');
  if (b) b.addEventListener('click', function () {
    var was = 'Test the default voice';
    if (audio) { audio.pause(); audio = null; say(b, was); return; }
    if (b.getAttribute('aria-busy') === 'true') return;
    var tok = document.querySelector('meta[name="csrf-token"]'), fd = new URLSearchParams();
    fd.append('action', 'voice_test'); fd.append('engine', b.dataset.engine); fd.append('voice_name', b.dataset.voice); fd.append('voice_tone', b.dataset.tone); fd.append('text', TEXT);
    if (tok) fd.append('csrf_token', tok.content);
    b.setAttribute('aria-busy', 'true'); say(b, 'Getting the voice');
    fetch('ajax/ai_assistant/settings_ajax.php', { method: 'POST', body: fd, credentials: 'same-origin', headers: { 'X-CSRF-Token': tok ? tok.content : '', 'X-Requested-With': 'XMLHttpRequest' } }).then(function (r) {
      if (!r.ok || !/audio/.test(r.headers.get('Content-Type') || '')) return r.json().catch(function () { return {}; }).then(function (j) { throw new Error(j.error || 'The voice service did not answer. Try again.'); });
      return r.blob();
    }).then(function (x) {
      if (link) URL.revokeObjectURL(link);
      link = URL.createObjectURL(x); audio = new Audio(link);
      audio.onended = audio.onerror = function () { audio = null; say(b, was); };
      return audio.play().then(function () { say(b, 'Stop'); });
    }).catch(function (e) { audio = null; say(b, was); bad(e.message); }).finally(function () { b.removeAttribute('aria-busy'); });
  });

  var l = document.querySelector('[data-voice-local]');
  if (l) l.addEventListener('click', function () {
    var s = window.speechSynthesis, was = 'Test this phone\'s voice';
    if (!s) { bad('This phone has no voice of its own.'); return; }
    if (s.speaking) { s.cancel(); say(l, was); return; }
    var u = new SpeechSynthesisUtterance(TEXT); u.lang = 'en-GB'; u.rate = +l.dataset.rate || 1; u.pitch = +l.dataset.pitch || 1;
    u.onend = u.onerror = function () { say(l, was); };
    s.speak(u); say(l, 'Stop');
  });
})();
