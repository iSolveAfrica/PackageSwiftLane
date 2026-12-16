/* Voice for every AI chat (Mr. GEE): speak to it, hear it answer.
 *
 * A chat opts in with attributes on its form:
 *   <form data-voice data-voice-in="textarea" data-voice-log="#thread" data-voice-answer=".bot-message" data-voice-wait=".typing">
 * and gets, inside its message box next to Send:
 *   - a microphone: tap, speak, your words appear in the box and are sent when you stop talking (tap again to stop);
 *   - voice mode (the wave button, in Send's place while the box is empty): a full-screen spoken conversation,
 *     you speak → Mr. GEE answers out loud → it listens again, until you end it;
 *   - a "Listen" button under every answer that reads it aloud in full (tap again to stop);
 *   - Voice & tone: each person picks the voice (Ghanaian woman, Ghanaian man, …), tone and speed. Kept in this browser.
 *     Any element with data-voice-settings opens it too.
 * Speech to text: the browser's own recognition (Chrome, Edge, Safari, Android, iPhone); elsewhere the recording is sent
 * to ajax/sl/voice_ajax.php (transcribe) when the site has a speech provider. Text to speech: the site's natural voice
 * (voice_ajax.php speak) when set up, else the browser's voices, matched on accent and gender.
 * Config (views/sl/inc/voice.php): window.SL_VOICE = {url, stt, tts, lang, name, defaults, presets, tones, speeds, user}.
 */
(function () {
  'use strict';
  if (window.SLVoice) return;
  var C = window.SL_VOICE || {}, NAME = C.name || window.SL_KING || 'Mr. GEE', LANG = C.lang || document.documentElement.lang || 'en-US';
  if (!/^[a-z]{2}-/i.test(LANG)) LANG = LANG === 'en' ? 'en-GB' : LANG;
  var SR = window.SpeechRecognition || window.webkitSpeechRecognition;
  var canRec = !!(navigator.mediaDevices && navigator.mediaDevices.getUserMedia && window.MediaRecorder);
  var canSTT = !!SR || (canRec && C.stt === 'server');
  var synth = window.speechSynthesis;
  var PRESETS = C.presets || [{ id: 'gh_man', label: 'Ghanaian man', hint: 'Friendly, Accra accent', gender: 'm', accent: 'gh' }, { id: 'gh_woman', label: 'Ghanaian woman', hint: 'Warm, Accra accent', gender: 'f', accent: 'gh' }];
  var TONES = C.tones || [{ id: 'warm', label: 'Warm', hint: 'Kind and caring', rate: 1, pitch: 1 }];
  var SPEEDS = C.speeds || [{ id: 'slow', label: 'Slower', rate: 0.88 }, { id: 'normal', label: 'Normal', rate: 1 }, { id: 'fast', label: 'Faster', rate: 1.15 }];
  var DEF = C.defaults || { voice: 'gh_man', tone: 'warm', speed: 'normal' };
  var SVG = function (d, extra) { return '<svg viewBox="0 0 24 24" aria-hidden="true"' + (extra || '') + '>' + d + '</svg>'; };
  var ICON = {
    mic: SVG('<rect x="9" y="2.75" width="6" height="11.5" rx="3"/><path d="M5.5 11a6.5 6.5 0 0 0 13 0M12 17.5v3.5"/>'),
    micOff: SVG('<path d="M15 9.5V5.75a3 3 0 0 0-5.7-1.3M9 9v2.25a3 3 0 0 0 4.6 2.55M5.5 11a6.5 6.5 0 0 0 10.6 5.05M18.5 11a6.4 6.4 0 0 1-.4 2.2M12 17.5v3.5M4 4l16 16"/>'),
    stop: SVG('<rect x="7" y="7" width="10" height="10" rx="2.5"/>'),
    wave: SVG('<path d="M5 10.5v3M9 7.5v9M13 4.5v15M17 8v8M21 10.5v3"/>'),
    play: SVG('<path d="M11 5 6.5 9H3.5v6h3L11 19z"/><path d="M15.5 9a4.5 4.5 0 0 1 0 6M18.25 6.5a8 8 0 0 1 0 11"/>'),
    close: SVG('<path d="M6 6l12 12M18 6 6 18"/>'),
    text: SVG('<path d="M4 6h16M4 10h16M4 14h10M4 18h7"/>'),
    tune: SVG('<path d="M4 7h9M17 7h3M4 17h3M11 17h9"/><circle cx="15" cy="7" r="2"/><circle cx="9" cy="17" r="2"/>'),
    check: SVG('<path d="m5 12.5 4.5 4.5L19 7.5"/>'),
    playSm: SVG('<path d="M8 5.5v13l10.5-6.5z"/>', ' class="fill"')
  };

  /* ---------- the person's choice of voice, tone and speed (this browser) ---------- */
  var PKEY = 'slv.prefs.' + (C.user || 0);
  function prefs() {
    var p = {}; try { p = JSON.parse(localStorage.getItem(PKEY) || '{}') || {}; } catch (e) {}
    var ok = function (list, id) { return list.some(function (x) { return x.id === id; }); };
    return { voice: ok(PRESETS, p.voice) ? p.voice : (ok(PRESETS, DEF.voice) ? DEF.voice : PRESETS[0].id),
             tone: ok(TONES, p.tone) ? p.tone : (ok(TONES, DEF.tone) ? DEF.tone : TONES[0].id),
             speed: ok(SPEEDS, p.speed) ? p.speed : 'normal', own: !!p.voice };
  }
  function savePrefs(p) { try { localStorage.setItem(PKEY, JSON.stringify({ voice: p.voice, tone: p.tone, speed: p.speed })); } catch (e) {} voice = pickVoice(); }
  function find(list, id) { for (var i = 0; i < list.length; i++) if (list[i].id === id) return list[i]; return list[0]; }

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
  // The browser's voices: the closest to the chosen accent and gender. True Ghanaian voices are rare in browsers,
  // so West African (Nigeria), then other African, then British English voices stand in.
  var FEMALE = /female|woman|samantha|karen|moira|tessa|fiona|victoria|serena|kate|susan|zira|hazel|sonia|libby|maisie|ezinne|abena|akua|ama\b|aria|jenny|emma|ava\b|allison|natasha|clara|leah|imani|asilia|luna|michelle|catherine|martha|google us english|amelie|monica|paulina/i;
  var MALE = /\bmale|\bman\b|daniel|alex\b|fred|oliver|arthur|thomas|rishi|george|ryan|guy|andrew|christopher|eric|david|mark|abeo|kwame|kofi|elimu|chilemba|luke|brian|william|james|aaron|gordon|google uk english male/i;
  function voiceInfo(v) {
    var n = v.name || '', l = (v.lang || '').toLowerCase().replace('_', '-');
    var g = FEMALE.test(n) ? 'f' : MALE.test(n) ? 'm' : '';
    var a = /en-gh|ghana/i.test(l + ' ' + n) ? 3 : /en-ng|nigeria/i.test(l + ' ' + n) ? 2 : /en-(ke|za|tz|ug)|kenya|south africa|tanzania/i.test(l + ' ' + n) ? 1 : 0;
    return { g: g, a: a, q: /natural|online|neural|premium|enhanced|google/i.test(n) ? 1 : 0, gb: /en-gb/.test(l) ? 1 : 0 };
  }
  var voice = null, voiceNote = '';
  function pickVoice() {
    if (!synth) return null;
    var vs = synth.getVoices(); if (!vs.length) return null;
    var p = find(PRESETS, prefs().voice), lang = LANG.toLowerCase().slice(0, 2), best = null, bestS = -1;
    vs.forEach(function (v) {
      if (!v.lang || v.lang.toLowerCase().indexOf(lang) !== 0) return;
      var i = voiceInfo(v), s = 0;
      if (p.accent === 'gh') s += i.a * 40; else s += i.gb * 10;
      if (p.gender !== 'n' && i.g === p.gender) s += 50; else if (i.g && i.g !== p.gender && p.gender !== 'n') s -= 30;
      s += i.q * 15 + (v.localService ? 0 : 2);
      if (s > bestS) { bestS = s; best = v; }
    });
    best = best || vs[0];
    var bi = voiceInfo(best);
    voiceNote = p.accent === 'gh' && bi.a < 3 ? 'This browser has no Ghanaian voice, so its closest one is used (' + best.name + '). The natural Ghanaian voice needs an OpenAI key in the AI centre.' : 'Browser voice: ' + best.name;
    return best;
  }
  if (synth) { voice = pickVoice(); if (synth.onvoiceschanged !== undefined) synth.onvoiceschanged = function () { voice = pickVoice(); }; }
  var speaking = null, audio = null, onSpeakLevel = null, onCaption = null;
  function stopSpeaking() {
    if (synth) synth.cancel();
    if (audio) { try { audio.pause(); } catch (e) {} audio = null; }
    if (speaking && speaking.btn) setBtn(speaking.btn, false);
    var s = speaking; speaking = null; if (s && s.done) s.done(false);
  }
  function speak(md, btn, done, opts) {
    stopSpeaking();
    var text = plain(md); if (!text) { if (done) done(true); return; }
    var p = Object.assign(prefs(), opts || {});
    speaking = { btn: btn, done: done, text: text };
    if (btn) setBtn(btn, true);
    var finish = function (ok) { if (!speaking || speaking.text !== text) return; var s = speaking; speaking = null; if (s.btn) setBtn(s.btn, false); if (s.done) s.done(ok); };
    if (C.tts === 'server' && C.url) { // the site's natural voice
      var slist = chunks(text); if (onCaption) onCaption(-1, slist);
      var fd = new URLSearchParams(); fd.append('action', 'speak'); fd.append('text', text.slice(0, 4000)); fd.append('voice', p.voice); fd.append('tone', p.tone); fd.append('speed', p.speed);
      var tok = document.querySelector('meta[name="csrf-token"]'); if (tok) fd.append('csrf_token', tok.content);
      fetch(C.url, { method: 'POST', body: fd, credentials: 'same-origin', headers: { 'X-CSRF-Token': tok ? tok.content : '', 'X-Requested-With': 'XMLHttpRequest' } })
        .then(function (r) { if (!r.ok || !/audio/.test(r.headers.get('Content-Type') || '')) throw 0; return r.blob(); })
        .then(function (b) {
          if (!speaking || speaking.text !== text) return;
          audio = new Audio(URL.createObjectURL(b)); audio.onended = function () { finish(true); }; audio.onerror = function () { finish(false); };
          // the natural voice gives no sentence events: follow its progress through the text
          var total = slist.reduce(function (n, x) { return n + x.length; }, 0) || 1, at = -1;
          audio.ontimeupdate = function () {
            if (!onCaption || !audio || !audio.duration) return;
            var want = audio.currentTime / audio.duration * total, n = 0, k = 0;
            for (; k < slist.length; k++) { n += slist[k].length; if (n >= want) break; }
            k = Math.min(k, slist.length - 1); if (k !== at) { at = k; onCaption(k, slist); }
          };
          meterAudio(audio);
          return audio.play();
        })
        .catch(function () { if (speaking && speaking.text === text) browserSpeak(text, finish, p, true); });
      return;
    }
    browserSpeak(text, finish, p);
  }
  function browserSpeak(text, finish, p, started) {
    if (!synth) { finish(false); return; }
    var tone = find(TONES, p.tone), sp = find(SPEEDS, p.speed);
    if (!voice) voice = pickVoice();
    var list = chunks(text), i = 0;
    if (onCaption && !started) onCaption(-1, list);
    (function next() {
      if (!speaking || speaking.text !== text) return;
      if (i >= list.length) { finish(true); return; }
      var part = list[i++];
      if (onCaption) onCaption(i - 1, list);
      var u = new SpeechSynthesisUtterance(part); if (voice) u.voice = voice; u.lang = voice ? voice.lang : LANG;
      u.rate = Math.max(0.6, Math.min(1.6, (tone.rate || 1) * (sp.rate || 1))); u.pitch = tone.pitch || 1;
      u.onboundary = function () { if (onSpeakLevel) onSpeakLevel(0.55 + Math.random() * 0.45); };
      u.onend = next; u.onerror = function (e) { if (e.error === 'interrupted' || e.error === 'canceled') return; next(); };
      synth.speak(u);
    })();
    // Chrome stops long speech after ~15 s unless nudged
    var keep = setInterval(function () { if (!speaking || speaking.text !== text) { clearInterval(keep); return; } if (synth.speaking && !synth.paused) { synth.pause(); synth.resume(); } }, 10000);
  }
  var actx = null;
  function meterAudio(a) { // the S follows the natural voice
    try {
      actx = actx || new (window.AudioContext || window.webkitAudioContext)();
      var src = actx.createMediaElementSource(a), an = actx.createAnalyser(), buf = new Uint8Array(256); an.fftSize = 512;
      src.connect(an); an.connect(actx.destination);
      (function tick() { if (audio !== a || a.ended) return; an.getByteTimeDomainData(buf); var pk = 0; for (var i = 0; i < buf.length; i++) pk = Math.max(pk, Math.abs(buf[i] - 128)); if (onSpeakLevel) onSpeakLevel(Math.min(1, pk / 64)); requestAnimationFrame(tick); })();
    } catch (e) {}
  }
  function setBtn(b, on) { b.classList.toggle('on', on); b.setAttribute('aria-pressed', on ? 'true' : 'false'); var l = b.querySelector('span'); if (l) l.textContent = on ? 'Stop' : 'Listen'; }

  /* ---------- listening (speech to text) ---------- */
  function Listener(onText, onEnd, onLevel) {
    var self = this, rec = null, mr = null, stream = null, meter = null, finalText = '', stopped = false, silenceT = null;
    function stopMeter() { if (meter) { meter.getTracks().forEach(function (t) { t.stop(); }); meter = null; } }
    this.start = function () {
      stopped = false; finalText = '';
      if (SR) {
        rec = new SR(); rec.lang = LANG; rec.interimResults = true; rec.continuous = true; rec.maxAlternatives = 1;
        rec.onresult = function (e) {
          var interim = ''; for (var i = e.resultIndex; i < e.results.length; i++) { var r = e.results[i]; if (r.isFinal) finalText += r[0].transcript + ' '; else interim += r[0].transcript; }
          onText((finalText + interim).trim(), false);
          clearTimeout(silenceT); silenceT = setTimeout(function () { self.stop(); }, 1800); // you stopped talking: send
        };
        rec.onerror = function (e) { if (e.error === 'not-allowed' || e.error === 'service-not-allowed') { stopped = true; stopMeter(); onEnd('', 'Allow the microphone for this site to talk to ' + NAME + '.'); } else if (e.error === 'no-speech') { stopped = true; stopMeter(); onEnd('', 'I did not hear anything. Tap the microphone and speak.'); } };
        rec.onend = function () { clearTimeout(silenceT); stopMeter(); if (!stopped) { stopped = true; onEnd(finalText.trim()); } };
        try { rec.start(); } catch (e) { onEnd('', 'The microphone is busy. Try again.'); return; }
        silenceT = setTimeout(function () { if (!finalText) self.stop(); }, 8000);
        if (onLevel && navigator.mediaDevices && navigator.mediaDevices.getUserMedia) { // a level for the S only
          navigator.mediaDevices.getUserMedia({ audio: true }).then(function (s) { if (stopped) { s.getTracks().forEach(function (t) { t.stop(); }); return; } meter = s; levelWatch(s, false); }).catch(function () {});
        }
        return;
      }
      if (canRec && C.stt === 'server') {
        navigator.mediaDevices.getUserMedia({ audio: true }).then(function (s) {
          stream = s; var parts = []; mr = new MediaRecorder(s);
          mr.ondataavailable = function (e) { if (e.data && e.data.size) parts.push(e.data); };
          mr.onstop = function () {
            stream.getTracks().forEach(function (t) { t.stop(); });
            if (!parts.length) { onEnd(''); return; }
            onText('Writing down what you said…', true);
            var fd = new FormData(); fd.append('action', 'transcribe'); fd.append('audio', new Blob(parts, { type: mr.mimeType || 'audio/webm' }), 'speech.webm');
            var tok = document.querySelector('meta[name="csrf-token"]'); if (tok) fd.append('csrf_token', tok.content);
            fetch(C.url, { method: 'POST', body: fd, credentials: 'same-origin', headers: { 'X-CSRF-Token': tok ? tok.content : '', 'X-Requested-With': 'XMLHttpRequest' } })
              .then(function (r) { return r.json(); }).then(function (j) { onEnd(j && j.ok ? (j.text || '').trim() : '', j && !j.ok ? j.error : ''); }).catch(function () { onEnd('', 'Could not send the recording.'); });
          };
          mr.start(); levelWatch(s, true);
        }).catch(function () { onEnd('', 'Allow the microphone for this site to talk to ' + NAME + '.'); });
        return;
      }
      onEnd('', 'Voice typing is not available in this browser. Use Chrome, Edge or Safari, or type your question.');
    };
    this.stop = function () { clearTimeout(silenceT); if (rec) { try { rec.stop(); } catch (e) {} } if (mr && mr.state !== 'inactive') mr.stop(); };
    this.abort = function () { stopped = true; clearTimeout(silenceT); stopMeter(); if (rec) { try { rec.abort(); } catch (e) {} } if (mr && mr.state !== 'inactive') { mr.onstop = function () { if (stream) stream.getTracks().forEach(function (t) { t.stop(); }); }; mr.stop(); } };
    function levelWatch(s, ends) { // drives the S; for the recorder it also stops on 1.6 s of silence
      try {
        var A = new (window.AudioContext || window.webkitAudioContext)(), an = A.createAnalyser(), src = A.createMediaStreamSource(s), buf = new Uint8Array(512), quiet = 0, heard = false;
        src.connect(an);
        (function tick() {
          var live = ends ? (mr && mr.state !== 'inactive') : (meter === s && !stopped);
          if (!live) { A.close(); return; }
          an.getByteTimeDomainData(buf); var peak = 0; for (var i = 0; i < buf.length; i++) peak = Math.max(peak, Math.abs(buf[i] - 128));
          if (onLevel) onLevel(peak / 128);
          if (ends) { if (peak > 10) { heard = true; quiet = 0; } else quiet++; if ((heard && quiet > 95) || (!heard && quiet > 480)) { self.stop(); return; } }
          requestAnimationFrame(tick);
        })();
      } catch (e) {}
    }
  }

  /* ---------- Voice & tone (one panel for the page) ---------- */
  var setEl = null, setBack = null;
  function settings(opener) {
    if (!setEl) buildSettings();
    paintSettings();
    setEl.hidden = false; document.documentElement.classList.add('slv-set-open');
    setBack = opener || document.activeElement;
    requestAnimationFrame(function () { setEl.classList.add('in'); var f = setEl.querySelector('.slv-opt.on') || setEl.querySelector('button'); if (f) f.focus(); });
  }
  function closeSettings() {
    if (!setEl || setEl.hidden) return;
    setEl.classList.remove('in'); document.documentElement.classList.remove('slv-set-open');
    setTimeout(function () { setEl.hidden = true; }, 180);
    if (!(live && live.on)) stopSpeaking();
    if (setBack && setBack.focus) try { setBack.focus(); } catch (e) {}
  }
  function buildSettings() {
    setEl = document.createElement('div'); setEl.className = 'slv-set'; setEl.hidden = true;
    var gh = PRESETS.filter(function (p) { return p.accent === 'gh'; }), other = PRESETS.filter(function (p) { return p.accent !== 'gh'; });
    var card = function (p, big) {
      var initials = p.accent === 'gh' ? (p.gender === 'f' ? 'Ama' : 'Kofi') : p.label.slice(0, 2);
      return '<div class="slv-opt' + (big ? ' big' : '') + '" role="radio" tabindex="0" data-v="' + p.id + '" aria-checked="false">'
        + (big ? '<span class="slv-av ' + p.gender + '" aria-hidden="true">' + initials + '</span>' : '')
        + '<span class="slv-ot"><b>' + esc(p.label) + '</b><small>' + esc(p.hint) + '</small></span>'
        + '<button type="button" class="slv-try" data-try="' + p.id + '" aria-label="Hear ' + esc(p.label) + '" title="Hear this voice">' + ICON.playSm + '</button>'
        + '<span class="slv-tick" aria-hidden="true">' + ICON.check + '</span></div>';
    };
    setEl.innerHTML = '<div class="slv-scrim" data-close></div>'
      + '<section class="slv-sheet" role="dialog" aria-modal="true" aria-labelledby="slv-set-t">'
      + '<header><span class="slv-set-ic" aria-hidden="true">' + ICON.tune + '</span><span class="grow"><b id="slv-set-t">Voice &amp; tone</b><small>How ' + esc(NAME) + ' sounds to you</small></span><button type="button" class="slv-x" data-close aria-label="Close">' + ICON.close + '</button></header>'
      + '<div class="slv-set-b">'
      + '<h3>Voice</h3><div class="slv-grid gh" role="radiogroup" aria-label="Ghanaian voices">' + gh.map(function (p) { return card(p, true); }).join('') + '</div>'
      + '<details class="slv-more"><summary>More voices</summary><div class="slv-grid" role="radiogroup" aria-label="More voices">' + other.map(function (p) { return card(p, false); }).join('') + '</div></details>'
      + '<h3>Tone</h3><div class="slv-seg tones" role="radiogroup" aria-label="Tone">' + TONES.map(function (t) { return '<button type="button" role="radio" data-t="' + t.id + '" title="' + esc(t.hint) + '"><b>' + esc(t.label) + '</b><small>' + esc(t.hint) + '</small></button>'; }).join('') + '</div>'
      + '<h3>Speed</h3><div class="slv-seg speeds" role="radiogroup" aria-label="Speed">' + SPEEDS.map(function (s) { return '<button type="button" role="radio" data-s="' + s.id + '"><b>' + esc(s.label) + '</b></button>'; }).join('') + '</div>'
      + '<p class="slv-src" data-src></p>'
      + '</div>'
      + '<footer><button type="button" class="slv-link" data-reset>Use the site default</button><button type="button" class="slv-hear" data-hear>' + ICON.play + '<span>Hear it</span></button><button type="button" class="slv-done" data-close>Done</button></footer>'
      + '</section>';
    document.body.appendChild(setEl);
    setEl.addEventListener('click', function (e) {
      var t = e.target.closest('[data-try],[data-v],[data-t],[data-s],[data-close],[data-reset],[data-hear]'); if (!t) return;
      var p = prefs();
      if (t.hasAttribute('data-close')) { closeSettings(); return; }
      if (t.hasAttribute('data-reset')) { try { localStorage.removeItem(PKEY); } catch (er) {} voice = pickVoice(); paintSettings(); sample(); return; }
      if (t.hasAttribute('data-hear')) { var hb = t; if (hb.classList.contains('on')) stopSpeaking(); else sample(hb); return; }
      if (t.hasAttribute('data-try')) { e.stopPropagation(); p.voice = t.getAttribute('data-try'); savePrefs(p); paintSettings(); sample(); return; }
      if (t.hasAttribute('data-v')) p.voice = t.getAttribute('data-v');
      if (t.hasAttribute('data-t')) p.tone = t.getAttribute('data-t');
      if (t.hasAttribute('data-s')) p.speed = t.getAttribute('data-s');
      savePrefs(p); paintSettings();
      if (t.hasAttribute('data-v')) sample();
    });
    setEl.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') { e.stopPropagation(); closeSettings(); }
      if ((e.key === 'Enter' || e.key === ' ') && e.target.matches('.slv-opt')) { e.preventDefault(); e.target.click(); }
    });
  }
  function paintSettings() {
    var p = prefs();
    setEl.querySelectorAll('[data-v]').forEach(function (o) { var on = o.getAttribute('data-v') === p.voice; o.classList.toggle('on', on); o.setAttribute('aria-checked', on ? 'true' : 'false'); });
    setEl.querySelectorAll('[data-t]').forEach(function (o) { var on = o.getAttribute('data-t') === p.tone; o.classList.toggle('on', on); o.setAttribute('aria-checked', on ? 'true' : 'false'); });
    setEl.querySelectorAll('[data-s]').forEach(function (o) { var on = o.getAttribute('data-s') === p.speed; o.classList.toggle('on', on); o.setAttribute('aria-checked', on ? 'true' : 'false'); });
    var more = setEl.querySelector('.slv-more'); if (find(PRESETS, p.voice).accent !== 'gh') more.open = true;
    if (!voice) voice = pickVoice();
    setEl.querySelector('[data-src]').textContent = C.tts === 'server' ? 'Natural voice. Your choice is kept on this device.' : (voiceNote || 'This browser has no voices for speaking.') + ' Your choice is kept on this device.';
  }
  function sample(btn) {
    var p = find(PRESETS, prefs().voice), t = find(TONES, prefs().tone);
    var hi = p.accent === 'gh' ? 'Akwaaba! ' : 'Hello! ';
    speak(hi + 'I am ' + NAME + '. This is my ' + t.label.toLowerCase() + ' voice. Your parcel from Guangzhou has landed at Kotoka, and it is ready for pickup in Accra.', btn || setEl.querySelector('[data-hear]'));
  }
  document.addEventListener('click', function (e) { var t = e.target.closest && e.target.closest('[data-voice-settings]'); if (t) { e.preventDefault(); settings(t); } });

  /* ---------- voice mode (full screen, one at a time) ---------- */
  var live = null;
  function liveMode(chat) {
    if (live && live.on) return;
    var el = document.createElement('div'); el.className = 'slv-live'; el.setAttribute('role', 'dialog'); el.setAttribute('aria-modal', 'true'); el.setAttribute('aria-label', 'Voice mode with ' + NAME);
    el.innerHTML = '<div class="slv-live-top"><span class="slv-chip"><i aria-hidden="true"></i>Live</span><b>' + esc(NAME) + '</b><span class="grow"></span>'
      + '<span class="slv-who" data-who></span><button type="button" class="slv-ghost" data-tx-toggle aria-pressed="true" aria-label="Show or hide the transcript" title="Transcript">' + ICON.text + '</button>'
      + '<button type="button" class="slv-ghost" data-set aria-label="Voice and tone" title="Voice &amp; tone">' + ICON.tune + '</button></div>'
      + '<div class="slv-live-main"><div class="slv-stage">'
      + '<button type="button" class="slv-mark" data-mark aria-label="Talk to ' + esc(NAME) + '"><i class="h1" aria-hidden="true"></i><i class="h2" aria-hidden="true"></i><i class="ring" aria-hidden="true"></i>'
      + (C.mark ? '<img src="' + esc(C.mark) + '" alt="" draggable="false">' : '<b class="s" aria-hidden="true">S</b>') + '</button>'
      + '<p class="slv-state" data-state aria-live="polite">Starting…</p><p class="slv-cap" data-cap></p>'
      + '<div class="slv-live-ctl"><button type="button" class="slv-rb" data-mute aria-pressed="false"><span class="o">' + ICON.mic + '</span><small>Mute</small></button>'
      + '<button type="button" class="slv-rb end" data-end><span class="o">' + ICON.close + '</span><small>End</small></button></div></div>'
      + '<aside class="slv-tx" aria-label="Transcript"><header><b>Transcript</b><small>What you said and what ' + esc(NAME) + ' is saying</small></header>'
      + '<div class="slv-tx-list" data-tx aria-live="polite"><p class="slv-tx-empty">Start talking. Your words and ' + esc(NAME) + '\'s answers appear here as they are spoken.</p></div></aside></div>';
    document.body.appendChild(el); document.documentElement.classList.add('slv-live-open');
    live = { on: true, el: el, chat: chat, muted: false };
    var who = function () { var p = find(PRESETS, prefs().voice), t = find(TONES, prefs().tone); el.querySelector('[data-who]').textContent = p.label + ' · ' + t.label; };
    who();
    el.querySelector('[data-set]').addEventListener('click', function () { settings(el.querySelector('[data-set]')); var iv = setInterval(function () { if (!setEl || setEl.hidden) { clearInterval(iv); who(); } }, 300); });
    el.querySelector('[data-end]').addEventListener('click', function () { chat.endTalk(); });
    el.querySelector('[data-tx-toggle]').addEventListener('click', function () { var off = el.classList.toggle('no-tx'); this.setAttribute('aria-pressed', off ? 'false' : 'true'); });
    el.querySelector('[data-mute]').addEventListener('click', function () {
      live.muted = !live.muted; var b = el.querySelector('[data-mute]');
      b.setAttribute('aria-pressed', live.muted ? 'true' : 'false'); b.classList.toggle('on', live.muted);
      b.querySelector('.o').innerHTML = live.muted ? ICON.micOff : ICON.mic; b.querySelector('small').textContent = live.muted ? 'Unmute' : 'Mute';
      if (live.muted) { chat.stopListening(true); liveState('muted', 'Muted', 'Tap Unmute when you want to talk.'); } else if (!speaking) chat.listen();
    });
    el.addEventListener('keydown', function (e) { if (e.key === 'Escape' && (!setEl || setEl.hidden)) chat.endTalk(); });
    onSpeakLevel = function (l) { if (live && live.el) live.el.style.setProperty('--lvl', l.toFixed(2)); };
    onCaption = function (i, list) { if (!live || !live.el) return; if (i < 0) txBot(list); else txMark(i); };
    requestAnimationFrame(function () { el.classList.add('in'); el.querySelector('[data-end]').focus(); });
  }
  function liveState(st, label, cap) {
    if (!live || !live.el) return;
    live.state = st; live.el.setAttribute('data-st', st);
    live.el.querySelector('[data-state]').textContent = label;
    if (cap !== undefined) live.el.querySelector('[data-cap]').textContent = cap;
    if (st !== 'speaking' && st !== 'listening') live.el.style.setProperty('--lvl', '0');
  }
  /* the transcript beside the S: your words live as you speak, the answer sentence by sentence as it is read */
  function txList() { var l = live && live.el && live.el.querySelector('[data-tx]'); if (l) { var e = l.querySelector('.slv-tx-empty'); if (e) e.remove(); } return l; }
  function txScroll(l, el) { if (!l) return; var top = el ? el.offsetTop - l.clientHeight / 3 : l.scrollHeight; l.scrollTo({ top: Math.max(0, top), behavior: 'smooth' }); }
  function txUser(t, final) {
    var l = txList(); if (!l) return;
    var b = live.userB;
    if (!b) { b = document.createElement('div'); b.className = 'slv-tx-m me'; b.innerHTML = '<small>You</small><p></p>'; l.appendChild(b); live.userB = b; }
    b.querySelector('p').textContent = t; b.classList.toggle('typing', !final);
    if (final) live.userB = null;
    txScroll(l);
  }
  function txDropEmptyUser() { if (live && live.userB && !live.userB.querySelector('p').textContent.trim()) { live.userB.remove(); live.userB = null; } }
  function txBot(list) {
    var l = txList(); if (!l) return;
    if (live.userB) { live.userB.classList.remove('typing'); live.userB = null; }
    var b = document.createElement('div'); b.className = 'slv-tx-m bot'; b.innerHTML = '<small>' + esc(NAME) + '</small><p></p>';
    var para = b.querySelector('p');
    list.forEach(function (x, k) { var sp = document.createElement('span'); sp.textContent = x + ' '; sp.setAttribute('data-i', k); para.appendChild(sp); });
    l.appendChild(b); live.botB = b; txScroll(l);
  }
  function txMark(i) {
    if (!live || !live.botB) return;
    var spans = live.botB.querySelectorAll('span[data-i]');
    spans.forEach(function (sp, k) { sp.classList.toggle('now', k === i); sp.classList.toggle('said', k < i); });
    if (spans[i]) txScroll(live.el.querySelector('[data-tx]'), spans[i]);
  }
  function txDone() { if (live && live.botB) { live.botB.querySelectorAll('span[data-i]').forEach(function (sp) { sp.classList.remove('now'); sp.classList.add('said'); }); live.botB = null; } }
  function liveClose() {
    if (!live) return; var el = live.el; live = null; onSpeakLevel = null; onCaption = null;
    document.documentElement.classList.remove('slv-live-open');
    el.classList.remove('in'); setTimeout(function () { el.remove(); }, 220);
  }

  /* ---------- one chat ---------- */
  function attach(form) {
    if (form.__voice) return; form.__voice = true;
    var input = form.querySelector(form.getAttribute('data-voice-in') || 'textarea,input[type=text]'); if (!input) return;
    var logSel = form.getAttribute('data-voice-log'), log = logSel ? (form.closest('[data-voice-scope]') || document).querySelector(logSel) : null;
    var ansSel = form.getAttribute('data-voice-answer') || '', waitSel = form.getAttribute('data-voice-wait') || '';
    var send = form.querySelector('[type=submit]');
    var host = send ? send.parentNode : form; // the message box that holds Send
    var mic = document.createElement('button'); mic.type = 'button'; mic.className = 'slv-mic'; mic.innerHTML = ICON.mic; mic.title = 'Dictate: speak and it is sent when you pause'; mic.setAttribute('aria-label', 'Speak to ' + NAME);
    var talk = document.createElement('button'); talk.type = 'button'; talk.innerHTML = ICON.wave; talk.title = 'Voice mode: talk with ' + NAME; talk.setAttribute('aria-label', 'Voice mode with ' + NAME);
    // Send is an icon: voice mode takes its place while the box is empty (as in Claude, Gemini and ChatGPT).
    // (Not in chats that can send a file with no text: there Send stays and voice mode sits beside it.)
    var swap = !!(send && !(send.textContent || '').trim() && !form.querySelector('input[type=file]'));
    talk.className = swap ? send.className + ' slv-talk slv-swap' : 'slv-talk';
    if (swap) { send.classList.add('slv-send'); talk.removeAttribute('id'); }
    if (!canSTT) { mic.classList.add('off'); talk.classList.add('off'); }
    host.insertBefore(mic, send && send.parentNode === host ? send : null);
    host.insertBefore(talk, send && send.parentNode === host ? send : null);
    form.classList.add('slv-form'); host.classList.add('slv-host');
    if (send) host.style.setProperty('--slv-h', (send.offsetHeight || 40) + 'px');
    function syncEmpty() { form.classList.toggle('slv-empty', !input.value.trim()); var dis = !!input.disabled; mic.disabled = dis; talk.disabled = dis; }
    input.addEventListener('input', syncEmpty); syncEmpty();
    new MutationObserver(syncEmpty).observe(input, { attributes: true, attributeFilter: ['disabled'] });
    var ph = input.getAttribute('placeholder') || '';
    var listening = null, talkOn = false, awaiting = false, before = '', api = {};
    function setValue(v) { input.value = v; input.dispatchEvent(new Event('input', { bubbles: true })); }
    function submit() { form.__voiceTurn = true; setTimeout(function () { form.__voiceTurn = false; }, 4000); if (form.requestSubmit) form.requestSubmit(send || undefined); else form.dispatchEvent(new Event('submit', { cancelable: true, bubbles: true })); }
    function micIdle() { mic.classList.remove('on'); mic.innerHTML = ICON.mic; mic.setAttribute('aria-label', 'Speak to ' + NAME); form.classList.remove('slv-listening'); input.setAttribute('placeholder', ph); }
    function listen() {
      if (!canSTT) { toast('Voice typing is not available in this browser. Use Chrome, Edge or Safari, or type your question.'); if (talkOn) endTalk(); return; }
      stopSpeaking();
      before = !talkOn && input.value && !/…$/.test(input.value) ? input.value.trim() + ' ' : '';
      if (talkOn) { setValue(''); liveState('listening', 'Listening', 'Speak now. I answer when you pause.'); }
      else { mic.classList.add('on'); mic.innerHTML = ICON.stop; mic.setAttribute('aria-label', 'Stop and send'); form.classList.add('slv-listening'); input.setAttribute('placeholder', 'Listening… speak now'); }
      listening = new Listener(function (t, note) {
        if (talkOn) { if (note) liveState('thinking', 'One moment', ''); else txUser(t, false); }
        else setValue(note ? t : before + t);
      }, function (t, err) {
        listening = null; micIdle();
        if (talkOn && live && live.muted) return;
        if (err) {
          if (talkOn && /did not hear/.test(err)) { txDropEmptyUser(); liveState('paused', 'Paused', 'I did not hear anything. Tap the S to talk again.'); return; }
          toast(err); if (talkOn) endTalk(); return;
        }
        var text = (before + (t || '')).trim();
        if (!text) { if (talkOn) { txDropEmptyUser(); liveState('paused', 'Paused', 'I did not catch that. Tap the S to talk again.'); } return; }
        setValue(text); awaiting = true;
        if (talkOn) { txUser(text, true); liveState('thinking', 'Thinking', 'Looking it up…'); }
        submit();
      }, function (lvl) { var v = Math.min(1, lvl * 3); if (talkOn && live) live.el.style.setProperty('--lvl', v.toFixed(2)); else mic.style.setProperty('--lvl', v.toFixed(2)); });
      listening.start();
    }
    function stopListening(abort) { if (!listening) return; if (abort) { listening.abort(); listening = null; micIdle(); } else listening.stop(); }
    mic.addEventListener('click', function () { if (talkOn) return; if (listening) stopListening(); else listen(); });
    function startTalk() {
      if (!canSTT) { toast('Voice mode needs a browser that can hear you: Chrome, Edge or Safari.'); return; }
      if (listening) stopListening(true);
      talkOn = true; awaiting = false; form.classList.add('slv-talking');
      liveMode(api);
      live.el.querySelector('[data-mark]').addEventListener('click', function () { if (!live) return; if (speaking) { stopSpeaking(); listen(); } else if (!listening && !live.muted) listen(); });
      listen();
    }
    function endTalk() { talkOn = false; awaiting = false; form.classList.remove('slv-talking'); if (listening) listening.abort(); listening = null; micIdle(); stopSpeaking(); liveClose(); }
    api.listen = listen; api.endTalk = endTalk; api.stopListening = stopListening;
    talk.addEventListener('click', function () { if (talkOn) endTalk(); else startTalk(); });
    form.addEventListener('submit', function () { if (!listening && input.value.trim()) { awaiting = true; if (talkOn) { if (!form.__voiceTurn) txUser(input.value.trim(), true); liveState('thinking', 'Thinking', 'Looking it up…'); } /* spoken turns are already in the transcript */ } setTimeout(syncEmpty, 0); }, true);

    /* answers: a Listen button on each, read aloud in voice mode */
    function decorate(el) {
      if (!el || el.__voiced || el.nodeType !== 1) return;
      if (waitSel && (el.matches(waitSel) || el.querySelector(waitSel))) return;
      var text = el.innerText || ''; if (!/[\p{L}\p{N}]/u.test(text)) return; // empty or a placeholder such as …
      el.__voiced = true;
      var b = el.querySelector('.slv-say'); // the answer renderer may have added it already (dataJs/sl/ai_response.js)
      if (!b) { el.appendChild(sayButton(function () { return clean(el); })); b = el.querySelector('.slv-say'); }
      if (awaiting) {
        awaiting = false;
        if (talkOn) {
          liveState('speaking', 'Speaking', 'Tap the S to interrupt.');
          speak(clean(el), b, function (ok) {
            txDone();
            if (!talkOn) return;
            if (live && live.muted) { liveState('muted', 'Muted', 'Tap Unmute when you want to talk.'); return; }
            if (ok) setTimeout(function () { if (talkOn && !listening) listen(); }, 350); else liveState('paused', 'Paused', 'Tap the S to talk again.');
          });
        }
      }
    }
    function clean(el) { var c = el.cloneNode(true); c.querySelectorAll('.slv-say-w,.slv-say,button,.ai-tool,.kc-meta,[data-kc-meta]').forEach(function (x) { x.remove(); }); return c.innerText || c.textContent || ''; }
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
    var t = document.createElement('button'); t.type = 'button'; t.className = 'slv-say-set'; t.innerHTML = ICON.tune; t.title = 'Voice & tone'; t.setAttribute('aria-label', 'Voice and tone');
    t.addEventListener('click', function (e) { e.preventDefault(); e.stopPropagation(); settings(t); });
    var w = document.createElement('span'); w.className = 'slv-say-w'; w.appendChild(b); w.appendChild(t);
    return w; // Listen (.slv-say) with Voice & tone beside it
  }
  /* <div data-voice-read> anywhere: gets a Listen button for its text (kept when the content is replaced) */
  function readables() {
    document.querySelectorAll('[data-voice-read]').forEach(function (el) {
      if (el.querySelector(':scope > .slv-say-w') || !(el.innerText || '').trim()) return;
      var b = sayButton(function () { var c = el.cloneNode(true); c.querySelectorAll('.slv-say-w,button').forEach(function (x) { x.remove(); }); return c.innerText || ''; });
      b.classList.add('slv-say-top'); el.appendChild(b);
    });
  }
  function esc(s) { return String(s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  function toast(m) { if (window.SL && SL.toast) SL.toast(m, true); else alert(m); }
  function scanAll() { document.querySelectorAll('form[data-voice]').forEach(attach); readables(); }
  window.SLVoice = { speak: speak, stop: stopSpeaking, attach: attach, scan: scanAll, plain: plain, button: sayButton, /* returns Listen + Voice & tone */ settings: settings, prefs: prefs, supported: { listen: canSTT, speak: !!synth || C.tts === 'server' } };
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', scanAll); else scanAll();
  var scanT = null; // chats that appear later (pop-ups): checked at most twice a second
  new MutationObserver(function () { if (!scanT) scanT = setTimeout(function () { scanT = null; scanAll(); }, 500); }).observe(document.body || document.documentElement, { childList: true, subtree: true });
  addEventListener('pagehide', stopSpeaking);
})();
