/* AI models (views/sl/phone/AiModels.php): save every setting to settings_ajax.php and play a voice sample. No key passes here. */
(function () {
  'use strict';
  var f = document.getElementById('aim'); if (!f || !window.SL) return;
  var url = 'ajax/ai_assistant/settings_ajax.php', dirty = false, audio = null, play = document.getElementById('am-play');
  var set = function (n, v) { var i = f.querySelector('[name="' + n + '"]'); if (i) i.value = v; };
  document.addEventListener('change', function (e) {
    var t = e.target; if (t.form !== f && !t.hasAttribute('data-am-model')) return;
    dirty = true;
    if (!t.hasAttribute('data-am-model')) return;
    var fn = t.getAttribute('data-am-model'), p = t.value.split('|'), o = t.options[t.selectedIndex], now = document.querySelector('[data-am-now="am-' + fn + '-s"]');
    if (fn === 'chat') { set('provider', p[0]); set('model', p.slice(1).join('|')); } else { set('route_' + fn + '_provider', p[0] || ''); set('route_' + fn + '_model', p.slice(1).join('|')); }
    if (now) now.textContent = (o ? o.textContent.replace(/ \(.*\)$/, '') : '') + ' · not saved yet';
  });
  document.addEventListener('mx:switch', function () { dirty = true; });
  addEventListener('beforeunload', function (e) { if (dirty) { e.preventDefault(); e.returnValue = ''; } });
  f.addEventListener('submit', function (e) {
    e.preventDefault(); if (f.getAttribute('data-can') !== '1') return;
    var d = new FormData(f), b = f.querySelector('[type="submit"]');
    d.append('action', 'save'); d.append('audience', document.getElementById('am-all').value === '1' ? 'all' : 'staff');
    b.disabled = true;
    SL.post(url, d).then(function (j) {
      if (!j.ok) throw new Error(j.error || 'Not saved. Please try again.');
      dirty = false; SL.toast('Saved'); setTimeout(function () { location.reload(); }, 600);
    }).catch(function (x) { b.disabled = false; SL.toast(x.message || 'Not saved. Please try again.', true); });
  });

  function word(t) { play.lastElementChild.textContent = t; }
  function stop() { if (audio) { audio.pause(); audio = null; } if (window.speechSynthesis) speechSynthesis.cancel(); word('Play a sample'); play.dataset.on = ''; }
  play.addEventListener('click', function () {
    if (play.dataset.on) return stop();
    var d = new FormData(f), text = 'Akwaaba! How can I help you with your parcel today?', eng = f.getAttribute('data-engine');
    play.dataset.on = '1'; word('Stop');
    if (eng && f.getAttribute('data-can') === '1') {
      var s = new FormData(); s.append('action', 'voice_test'); s.append('engine', eng); s.append('text', text);
      ['voice_name', 'voice_tone', 'voice_el_model', 'voice_tts_model', 'voice_el_woman', 'voice_el_man'].forEach(function (n) { s.append(n, d.get(n) || ''); });
      s.append('csrf_token', (document.querySelector('meta[name="csrf-token"]') || {}).content || '');
      fetch(url, { method: 'POST', body: s, credentials: 'same-origin' }).then(function (r) {
        if (!r.ok || /json/.test(r.headers.get('content-type') || '')) return r.json().then(function (j) { throw new Error(j.error || 'The sample could not be played.'); });
        return r.blob();
      }).then(function (b) { if (!play.dataset.on) return; audio = new Audio(URL.createObjectURL(b)); audio.onended = stop; return audio.play(); }).catch(function (x) { stop(); SL.toast(x.message || 'The sample could not be played.', true); });
      return;
    }
    if (!window.speechSynthesis || !window.SpeechSynthesisUtterance) { stop(); SL.toast('This phone cannot read aloud in this browser.', true); return; }
    var t = JSON.parse(f.getAttribute('data-voice'))[d.get('voice_tone')] || [1, 1], u = new SpeechSynthesisUtterance(text);
    u.lang = 'en-GB'; u.rate = t[0]; u.pitch = t[1]; u.onend = stop; u.onerror = function () { stop(); SL.toast('This phone could not play the sample.', true); };
    speechSynthesis.speak(u); SL.toast('This is your phone’s own voice. No voice service is connected.');
  });
  addEventListener('pagehide', stop);
})();
