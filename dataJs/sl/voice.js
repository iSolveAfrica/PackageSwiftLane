/* Voice for every AI chat (Mr. GEE): speak to it, hear it answer.
 *
 * A chat opts in with attributes on its form:
 *   <form data-voice data-voice-in="textarea" data-voice-log="#thread" data-voice-answer=".bot-message" data-voice-wait=".typing">
 * and gets
 *   - a microphone: tap, speak, your words appear in the box and are sent when you stop talking (tap again to stop);
 *   - talk mode (the wave button): a hands-free conversation, you speak → Mr. GEE answers out loud → it listens again;
 *   - a "Listen" button under every answer that reads it aloud in full (tap again to stop).
 * Speech to text: the browser's own recognition (Chrome, Edge, Safari, Android, iPhone); elsewhere the recording is sent
 * to ajax/sl/voice_ajax.php (transcribe) when the site has a speech provider. Text to speech: the site's voice
 * (voice_ajax.php speak) when set up, else the browser's voices. Config: window.SL_VOICE = {url, stt, tts, lang, name}.
 */
(function () {
  'use strict';
  if (window.SLVoice) return;
  var C = window.SL_VOICE || {}, NAME = C.name || window.SL_KING || 'Mr. GEE', LANG = C.lang || document.documentElement.lang || 'en-US';
  if (!/^[a-z]{2}-/i.test(LANG)) LANG = LANG === 'en' ? 'en-US' : LANG;
  var SR = window.SpeechRecognition || window.webkitSpeechRecognition;
  var canRec = !!(navigator.mediaDevices && navigator.mediaDevices.getUserMedia && window.MediaRecorder);
  var canSTT = !!SR || (canRec && C.stt === 'server');
  var synth = window.speechSynthesis;
  var ICON = {
    mic: '<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="9" y="3" width="6" height="11" rx="3"/><path d="M5 11a7 7 0 0 0 14 0M12 18v3M8.5 21h7"/></svg>',
    stop: '<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="7" y="7" width="10" height="10" rx="2"/></svg>',
    wave: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 10v4M8 7v10M12 4v16M16 7v10M20 10v4"/></svg>',
    play: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M11 5 6 9H3v6h3l5 4z"/><path d="M15.5 8.5a5 5 0 0 1 0 7M18.5 6a8.5 8.5 0 0 1 0 12"/></svg>'
  };

  /* ---------- speaking (text to speech) ---------- */
  function plain(md) {
    var t = String(md || '');
    t = t.replace(/```[\s\S]*?```/g, ' (code shown on screen) ')
      .replace(/^\s*\|.*\|\s*$/gm, function (row) { return /^\s*\|?\s*:?-{2,}/.test(row) ? '' : row.replace(/\|/g, ', ').replace(/\s+,/g, ',').trim() + '.'; })
      .replace(/!\[[^\]]*\]\([^)]*\)/g, '').replace(/\[([^\]]+)\]\([^)]*\)/g, '$1')
      .replace(/[*_`#>]+/g, '').replace(/^\s*[-•]\s+/gm, '').replace(/https?:\/\/\S+/g, 'the link on screen')
      .replace(/\bGHS\b/g, 'cedis').replace(/\bkg\b/g, 'kilograms').replace(/\blbs\b/g, 'pounds').replace(/\bMr\. GEE\b/g, 'Mister Gee')
      .replace(/[ \t]+/g, ' ').replace(/\n{2,}/g, '\n').trim();
    return t;
  }
  function chunks(t) { // the browser voices stop on very long text: sentence by sentence
    var out = [], parts = t.match(/[^.!?:;\n]+[.!?:;]*|\n+/g) || [];
    parts.forEach(function (p) { p = p.trim(); if (!p) return; while (p.length > 220) { var i = p.lastIndexOf(' ', 220); if (i < 60) i = 220; out.push(p.slice(0, i)); p = p.slice(i).trim(); } if (p) out.push(p); });
    return out;
  }
  var voice = null;
  function pickVoice() {
    if (!synth) return null;
    var vs = synth.getVoices(), lang = LANG.toLowerCase().slice(0, 2);
    var good = vs.filter(function (v) { return v.lang && v.lang.toLowerCase().indexOf(lang) === 0; });
    var pref = [/Google UK English Male/i, /Daniel/i, /Microsoft (Guy|Ryan|Andrew|Christopher|Eric).*Online/i, /Google US English/i, /Natural/i, /Microsoft (David|Mark)/i, /Alex/i];
    for (var i = 0; i < pref.length; i++) { var m = good.filter(function (v) { return pref[i].test(v.name); })[0]; if (m) return m; }
    return good[0] || vs[0] || null;
  }
  if (synth) { voice = pickVoice(); if (synth.onvoiceschanged !== undefined) synth.onvoiceschanged = function () { voice = pickVoice(); }; }
  var speaking = null, audio = null;
  function stopSpeaking() {
    if (synth) synth.cancel();
    if (audio) { try { audio.pause(); } catch (e) {} audio = null; }
    if (speaking && speaking.btn) setBtn(speaking.btn, false);
    var s = speaking; speaking = null; if (s && s.done) s.done(false);
  }
  function speak(md, btn, done) {
    stopSpeaking();
    var text = plain(md); if (!text) { if (done) done(true); return; }
    speaking = { btn: btn, done: done };
    if (btn) setBtn(btn, true);
    var finish = function (ok) { if (!speaking || speaking.text !== text) return; var s = speaking; speaking = null; if (s.btn) setBtn(s.btn, false); if (s.done) s.done(ok); };
    speaking.text = text;
    if (C.tts === 'server' && C.url) { // the site's own voice
      var fd = new URLSearchParams(); fd.append('action', 'speak'); fd.append('text', text.slice(0, 4000)); var tok = document.querySelector('meta[name="csrf-token"]'); if (tok) fd.append('csrf_token', tok.content);
      fetch(C.url, { method: 'POST', body: fd, credentials: 'same-origin', headers: { 'X-CSRF-Token': tok ? tok.content : '', 'X-Requested-With': 'XMLHttpRequest' } })
        .then(function (r) { if (!r.ok || !/audio/.test(r.headers.get('Content-Type') || '')) throw 0; return r.blob(); })
        .then(function (b) { if (!speaking || speaking.text !== text) return; audio = new Audio(URL.createObjectURL(b)); audio.onended = function () { finish(true); }; audio.onerror = function () { finish(false); }; return audio.play(); })
        .catch(function () { if (speaking && speaking.text === text) browserSpeak(text, finish); });
      return;
    }
    browserSpeak(text, finish);
  }
  function browserSpeak(text, finish) {
    if (!synth) { finish(false); return; }
    var list = chunks(text), i = 0;
    (function next() {
      if (!speaking || speaking.text !== text) return;
      if (i >= list.length) { finish(true); return; }
      var u = new SpeechSynthesisUtterance(list[i++]); if (voice) u.voice = voice; u.lang = voice ? voice.lang : LANG; u.rate = 1.02; u.pitch = 0.95;
      u.onend = next; u.onerror = function (e) { if (e.error === 'interrupted' || e.error === 'canceled') return; next(); };
      synth.speak(u);
    })();
    // Chrome stops long speech after ~15 s unless nudged
    var keep = setInterval(function () { if (!speaking || speaking.text !== text) { clearInterval(keep); return; } if (synth.speaking && !synth.paused) { synth.pause(); synth.resume(); } }, 10000);
  }
  function setBtn(b, on) { b.classList.toggle('on', on); b.setAttribute('aria-pressed', on ? 'true' : 'false'); var l = b.querySelector('span'); if (l) l.textContent = on ? 'Stop' : 'Listen'; }

  /* ---------- listening (speech to text) ---------- */
  function Listener(onText, onEnd, onLevel) {
    var self = this, rec = null, mr = null, stream = null, finalText = '', stopped = false, silenceT = null;
    this.start = function () {
      stopped = false; finalText = '';
      if (SR) {
        rec = new SR(); rec.lang = LANG; rec.interimResults = true; rec.continuous = true; rec.maxAlternatives = 1;
        rec.onresult = function (e) {
          var interim = ''; for (var i = e.resultIndex; i < e.results.length; i++) { var r = e.results[i]; if (r.isFinal) finalText += r[0].transcript + ' '; else interim += r[0].transcript; }
          onText((finalText + interim).trim(), false);
          clearTimeout(silenceT); silenceT = setTimeout(function () { self.stop(); }, 1800); // you stopped talking: send
        };
        rec.onerror = function (e) { if (e.error === 'not-allowed' || e.error === 'service-not-allowed') { stopped = true; onEnd('', 'Allow the microphone for this site to talk to ' + NAME + '.'); } else if (e.error === 'no-speech') { stopped = true; onEnd('', 'I did not hear anything. Tap the microphone and speak.'); } };
        rec.onend = function () { clearTimeout(silenceT); if (!stopped) { stopped = true; onEnd(finalText.trim()); } };
        try { rec.start(); } catch (e) { onEnd('', 'The microphone is busy. Try again.'); }
        silenceT = setTimeout(function () { if (!finalText) self.stop(); }, 8000);
        return;
      }
      if (canRec && C.stt === 'server') {
        navigator.mediaDevices.getUserMedia({ audio: true }).then(function (s) {
          stream = s; var parts = []; mr = new MediaRecorder(s);
          mr.ondataavailable = function (e) { if (e.data && e.data.size) parts.push(e.data); };
          mr.onstop = function () {
            stream.getTracks().forEach(function (t) { t.stop(); });
            if (!parts.length) { onEnd(''); return; }
            onText('Writing down what you said…', false);
            var fd = new FormData(); fd.append('action', 'transcribe'); fd.append('audio', new Blob(parts, { type: mr.mimeType || 'audio/webm' }), 'speech.webm');
            var tok = document.querySelector('meta[name="csrf-token"]'); if (tok) fd.append('csrf_token', tok.content);
            fetch(C.url, { method: 'POST', body: fd, credentials: 'same-origin', headers: { 'X-CSRF-Token': tok ? tok.content : '', 'X-Requested-With': 'XMLHttpRequest' } })
              .then(function (r) { return r.json(); }).then(function (j) { onEnd(j && j.ok ? (j.text || '').trim() : '', j && !j.ok ? j.error : ''); }).catch(function () { onEnd('', 'Could not send the recording.'); });
          };
          mr.start(); levelWatch(s);
        }).catch(function () { onEnd('', 'Allow the microphone for this site to talk to ' + NAME + '.'); });
        return;
      }
      onEnd('', 'Voice typing is not available in this browser. Use Chrome, Edge or Safari, or type your question.');
    };
    this.stop = function () { clearTimeout(silenceT); if (rec) { try { rec.stop(); } catch (e) {} } if (mr && mr.state !== 'inactive') mr.stop(); };
    this.abort = function () { stopped = true; clearTimeout(silenceT); if (rec) { try { rec.abort(); } catch (e) {} } if (mr && mr.state !== 'inactive') { mr.onstop = function () { if (stream) stream.getTracks().forEach(function (t) { t.stop(); }); }; mr.stop(); } };
    function levelWatch(s) { // stop on 1.6 s of silence for the recorder too
      try {
        var A = new (window.AudioContext || window.webkitAudioContext)(), an = A.createAnalyser(), src = A.createMediaStreamSource(s), buf = new Uint8Array(512), quiet = 0, heard = false;
        src.connect(an);
        (function tick() {
          if (!mr || mr.state === 'inactive') { A.close(); return; }
          an.getByteTimeDomainData(buf); var peak = 0; for (var i = 0; i < buf.length; i++) peak = Math.max(peak, Math.abs(buf[i] - 128));
          if (onLevel) onLevel(peak / 128);
          if (peak > 10) { heard = true; quiet = 0; } else quiet++;
          if ((heard && quiet > 95) || (!heard && quiet > 480)) self.stop(); else requestAnimationFrame(tick);
        })();
      } catch (e) {}
    }
  }

  /* ---------- one chat ---------- */
  function attach(form) {
    if (form.__voice) return; form.__voice = true;
    var input = form.querySelector(form.getAttribute('data-voice-in') || 'textarea,input[type=text]'); if (!input) return;
    var logSel = form.getAttribute('data-voice-log'), log = logSel ? (form.closest('[data-voice-scope]') || document).querySelector(logSel) : null;
    var ansSel = form.getAttribute('data-voice-answer') || '', waitSel = form.getAttribute('data-voice-wait') || '';
    var send = form.querySelector('[type=submit]') || form.querySelector('button:last-of-type');
    var mic = document.createElement('button'); mic.type = 'button'; mic.className = 'slv-mic'; mic.innerHTML = ICON.mic; mic.title = 'Speak to ' + NAME; mic.setAttribute('aria-label', 'Speak to ' + NAME);
    var talk = document.createElement('button'); talk.type = 'button'; talk.className = 'slv-talk'; talk.innerHTML = ICON.wave; talk.title = 'Talk mode: a spoken conversation with ' + NAME; talk.setAttribute('aria-label', 'Talk mode with ' + NAME); talk.setAttribute('aria-pressed', 'false');
    if (!canSTT) { mic.classList.add('off'); talk.classList.add('off'); }
    var where = send && send.parentNode === form ? send : null;
    form.insertBefore(talk, where); form.insertBefore(mic, where);
    form.classList.add('slv-form');
    var bar = document.createElement('div'); bar.className = 'slv-bar'; bar.hidden = true; bar.setAttribute('role', 'status');
    bar.innerHTML = '<span class="slv-orb" aria-hidden="true"><i></i><i></i><i></i><i></i></span><b data-t>Listening…</b><small data-s></small><button type="button" class="slv-end">End talk</button>';
    form.parentNode.insertBefore(bar, form);
    var listening = null, talkOn = false, awaiting = false, before = '';
    function barState(t, s) { bar.hidden = !talkOn && !listening; bar.querySelector('[data-t]').textContent = t; bar.querySelector('[data-s]').textContent = s || ''; bar.className = 'slv-bar ' + (/Listening/.test(t) ? 'is-l' : /Speaking/.test(t) ? 'is-s' : 'is-w'); }
    function setValue(v) { input.value = v; input.dispatchEvent(new Event('input', { bubbles: true })); }
    function submit() { form.__voiceTurn = true; setTimeout(function () { form.__voiceTurn = false; }, 4000); if (form.requestSubmit) form.requestSubmit(send && send.type === 'submit' ? send : undefined); else form.dispatchEvent(new Event('submit', { cancelable: true, bubbles: true })); }
    function listen() {
      if (!canSTT) { toast('Voice typing is not available in this browser. Use Chrome, Edge or Safari, or type your question.'); return; }
      stopSpeaking();
      before = input.value && !/…$/.test(input.value) ? input.value.trim() + ' ' : '';
      mic.classList.add('on'); mic.innerHTML = ICON.stop; mic.setAttribute('aria-label', 'Stop and send');
      barState('Listening…', 'Speak now. It sends when you pause.');
      listening = new Listener(function (t) { setValue(before + t); }, function (t, err) {
        listening = null; mic.classList.remove('on'); mic.innerHTML = ICON.mic; mic.setAttribute('aria-label', 'Speak to ' + NAME);
        if (err) { toast(err); if (talkOn && /did not hear/.test(err)) { barState('Paused', 'Tap the wave button to keep talking, or End talk.'); return; } endTalk(); return; }
        var text = (before + (t || '')).trim();
        if (!text) { if (talkOn) barState('Paused', 'I did not catch that. Tap the microphone to try again.'); else bar.hidden = true; return; }
        setValue(text); awaiting = true; barState('Thinking…', '“' + (text.length > 70 ? text.slice(0, 67) + '…' : text) + '”');
        submit();
      }, function (lvl) { bar.style.setProperty('--lvl', Math.min(1, lvl * 3).toFixed(2)); });
      listening.start();
    }
    function stopListen() { if (listening) listening.stop(); }
    mic.addEventListener('click', function () { if (listening) stopListen(); else listen(); });
    function startTalk() { talkOn = true; talk.classList.add('on'); talk.setAttribute('aria-pressed', 'true'); form.classList.add('slv-talking'); listen(); }
    function endTalk() { talkOn = false; awaiting = false; talk.classList.remove('on'); talk.setAttribute('aria-pressed', 'false'); form.classList.remove('slv-talking'); if (listening) listening.abort(); listening = null; mic.classList.remove('on'); mic.innerHTML = ICON.mic; stopSpeaking(); bar.hidden = true; }
    talk.addEventListener('click', function () { if (talkOn) { if (!listening && !speaking) listen(); else endTalk(); } else startTalk(); });
    bar.querySelector('.slv-end').addEventListener('click', endTalk);
    form.addEventListener('submit', function () { if (!listening && input.value.trim()) { awaiting = true; if (talkOn) barState('Thinking…', ''); } }, true);

    /* answers: a Listen button on each, read aloud in talk mode */
    function decorate(el) {
      if (!el || el.__voiced || el.nodeType !== 1) return;
      if (waitSel && (el.matches(waitSel) || el.querySelector(waitSel))) return;
      var text = el.innerText || ''; if (!text.trim()) return;
      el.__voiced = true;
      var b = el.querySelector('.slv-say'); // the answer renderer may have added it already (dataJs/sl/ai_response.js)
      if (!b) { b = sayButton(function () { return clean(el); }); el.appendChild(b); }
      if (awaiting) {
        awaiting = false;
        if (talkOn) { barState('Speaking…', 'Tap End talk to stop'); speak(clean(el), b, function (ok) { if (talkOn) { if (ok) setTimeout(listen, 350); else barState('Paused', 'Tap the wave button to keep talking.'); } }); }
      }
    }
    function clean(el) { var c = el.cloneNode(true); c.querySelectorAll('.slv-say,button,.ai-tool,.kc-meta,[data-kc-meta]').forEach(function (x) { x.remove(); }); return c.innerText || c.textContent || ''; }
    function scan(n) { if (!ansSel || n.nodeType !== 1) return; if (n.matches(ansSel)) decorate(n); n.querySelectorAll(ansSel).forEach(decorate); }
    if (log && ansSel) {
      log.querySelectorAll(ansSel).forEach(function (n) { setTimeout(function () { decorate(n); }, 0); });
      new MutationObserver(function (ms) { ms.forEach(function (m) { m.addedNodes.forEach(function (n) { setTimeout(function () { scan(n); }, 60); }); if (m.type === 'childList' && m.target.nodeType === 1 && m.target.closest && m.target.closest(ansSel) && !m.target.closest(ansSel).__voiced) setTimeout(function () { decorate(m.target.closest(ansSel)); }, 120); }); }).observe(log, { childList: true, subtree: true });
    }
  }
  /* a Listen button for any AI text (answers, briefs, reports): reads the text getText() returns */
  function sayButton(getText) {
    var b = document.createElement('button'); b.type = 'button'; b.className = 'slv-say'; b.innerHTML = ICON.play + '<span>Listen</span>'; b.setAttribute('aria-pressed', 'false'); b.title = 'Read this aloud';
    b.addEventListener('click', function (e) { e.preventDefault(); e.stopPropagation(); if (b.classList.contains('on')) stopSpeaking(); else speak(typeof getText === 'function' ? getText() : String(getText || ''), b); });
    return b;
  }
  /* <div data-voice-read> anywhere: gets a Listen button for its text (kept when the content is replaced) */
  function readables() {
    document.querySelectorAll('[data-voice-read]').forEach(function (el) {
      if (el.querySelector(':scope > .slv-say') || !(el.innerText || '').trim()) return;
      var b = sayButton(function () { var c = el.cloneNode(true); c.querySelectorAll('.slv-say,button').forEach(function (x) { x.remove(); }); return c.innerText || ''; });
      b.classList.add('slv-say-top'); el.appendChild(b);
    });
  }
  function toast(m) { if (window.SL && SL.toast) SL.toast(m, true); else alert(m); }
  function scanAll() { document.querySelectorAll('form[data-voice]').forEach(attach); readables(); }
  window.SLVoice = { speak: speak, stop: stopSpeaking, attach: attach, scan: scanAll, plain: plain, button: sayButton, supported: { listen: canSTT, speak: !!synth || C.tts === 'server' } };
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', scanAll); else scanAll();
  var scanT = null; // chats that appear later (pop-ups): checked at most twice a second
  new MutationObserver(function () { if (!scanT) scanT = setTimeout(function () { scanT = null; scanAll(); }, 500); }).observe(document.body || document.documentElement, { childList: true, subtree: true });
  addEventListener('pagehide', stopSpeaking);
})();
