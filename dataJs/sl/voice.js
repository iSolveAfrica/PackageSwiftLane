/* Voice for every AI chat (Mr. GEE): speak to it, hear it answer.
 *
 * A chat opts in with attributes on its form:
 *   <form data-voice data-voice-in="textarea" data-voice-log="#thread" data-voice-answer=".bot-message" data-voice-wait=".typing">
 * and gets, inside its message box next to Send:
 *   - a microphone: tap, speak, your words appear in the box and are sent when you stop talking (tap again to stop);
 *   - voice mode (the wave button, in Send's place while the box is empty): a full-screen spoken conversation,
 *     you speak → Mr. GEE answers out loud → it listens again, until you end it. On a computer you interrupt him by
 *     simply talking; on a phone, tap the S. He answers after a short pause and keeps listening through silences;
 *   - a "Listen" button under every answer that reads it aloud in full (tap again to stop);
 *   - Voice & tone: each person picks the voice (Woman, Man, …), tone and speed. Kept in this browser.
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
  var siteSTT = C.stt === 'server' || C.stt === 'always'; // the site can write down what is said (Mr. GEE centre › Settings & voice)
  var canSTT = !!SR || (canRec && siteSTT);
  var UA = navigator.userAgent || '', IOS = /iP(hone|ad|od)/.test(UA) || (/Mac/.test(UA) && navigator.maxTouchPoints > 1), ANDROID = /Android/i.test(UA), MOBILE = IOS || ANDROID;
  var AC = window.AudioContext || window.webkitAudioContext;
  var MIC = { audio: { echoCancellation: true, noiseSuppression: true, autoGainControl: true } }; // hears the person, not the room or its own voice
  // The site writes it down: always when set so (most accurate with accents), else where the browser listens badly (iPhone)
  var useRec = canRec && (C.stt === 'always' || (C.stt === 'server' && (!SR || IOS)));
  var canStream = !!(AC && window.fetch && window.ReadableStream && window.AbortController && window.Float32Array);
  var synth = window.speechSynthesis;
  var PRESETS = C.presets || [{ id: 'gh_man', label: 'Man', hint: 'Friendly and clear', gender: 'm', accent: 'gh' }, { id: 'gh_woman', label: 'Woman', hint: 'Warm and friendly', gender: 'f', accent: 'gh' }];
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
  // The speaking services this site has (ElevenLabs, OpenAI): with both, each person can choose, to compare them
  var ENGINES = C.tts === 'server' ? (C.engines || []) : [], ENGINE_NAME = { elevenlabs: 'ElevenLabs', openai: 'OpenAI' };
  function engineOf(p) { return (p && p.engine) || C.engine || ENGINES[0] || ''; }
  function prefs() {
    var p = {}; try { p = JSON.parse(localStorage.getItem(PKEY) || '{}') || {}; } catch (e) {}
    var ok = function (list, id) { return list.some(function (x) { return x.id === id; }); };
    return { voice: ok(PRESETS, p.voice) ? p.voice : (ok(PRESETS, DEF.voice) ? DEF.voice : PRESETS[0].id),
             tone: ok(TONES, p.tone) ? p.tone : (ok(TONES, DEF.tone) ? DEF.tone : TONES[0].id),
             speed: ok(SPEEDS, p.speed) ? p.speed : 'normal', engine: ENGINES.indexOf(p.engine) >= 0 ? p.engine : '', own: !!p.voice };
  }
  function savePrefs(p) { try { localStorage.setItem(PKEY, JSON.stringify({ voice: p.voice, tone: p.tone, speed: p.speed, engine: p.engine || '' })); } catch (e) {} voice = pickVoice(); }
  function find(list, id) { for (var i = 0; i < list.length; i++) if (list[i].id === id) return list[i]; return list[0]; }

  /* ---------- speaking (text to speech) ---------- */
  var LEX = (C.lexicon || []).filter(function (x) { return x && x[0] && x[1]; }).map(function (x) {
    return [new RegExp('(^|[^\\p{L}\\p{N}])' + x[0].replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + '(?=$|[^\\p{L}\\p{N}])', 'giu'), x[1]];
  });
  function plain(md) {
    var t = String(md || '');
    var cut = t.search(/^\s*(?:\*\*|#+\s*)?details on screen:?/im); // the list after it is for the eyes, not to be read out
    if (cut > 0) t = t.slice(0, cut) + '\nThe details are on your screen.';
    t = t.replace(/```[\s\S]*?```/g, ' (code shown on screen) ')
      .replace(/^\s*\|.*\|\s*$/gm, function (row) { return /^\s*\|?\s*:?-{2,}/.test(row) ? '' : row.replace(/\|/g, ', ').replace(/\s+,/g, ',').trim() + '.'; })
      .replace(/!\[[^\]]*\]\([^)]*\)/g, '').replace(/\[([^\]]+)\]\([^)]*\)/g, '$1')
      .replace(/[*_`#>]+/g, '').replace(/^\s*[-•]\s+/gm, '').replace(/https?:\/\/\S+/g, 'the link on screen')
      .replace(/\bGHS\b/g, 'cedis').replace(/\bkg\b/g, 'kilograms').replace(/\blbs?\b/g, 'pounds').replace(/\bMr\. GEE\b/g, 'Mister Gee')
      .replace(/[ \t]+/g, ' ').replace(/\n{2,}/g, '\n').trim();
    LEX.forEach(function (x) { t = t.replace(x[0], function (m, pre) { return pre + x[1]; }); }); // pronunciations taught in the Mr. GEE centre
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
    voiceNote = p.accent === 'gh' && bi.a < 3 ? 'This browser uses its closest voice (' + best.name + '). The natural voice needs an OpenAI key in the Mr. GEE centre.' : 'Browser voice: ' + best.name;
    return best;
  }
  if (synth) { voice = pickVoice(); if (synth.onvoiceschanged !== undefined) synth.onvoiceschanged = function () { voice = pickVoice(); }; }
  var speaking = null, audio = null, player = null, onSpeakLevel = null, onCaption = null, onSpeakStart = null;
  var actx = null, meterAn = null, unlocked = false, silentUrl = '';
  /* Phones only play sound that starts in a tap. Every voice button calls this in its tap, so the answer that
     arrives seconds later can still be heard: one shared player, the audio context and the browser voice are woken. */
  function unlock() {
    try {
      if (AC) { actx = actx || new AC(); if (actx.state === 'suspended') actx.resume(); }
      if (C.tts === 'server' && !speaking) {
        if (!player) { player = new Audio(); player.preload = 'auto'; player.setAttribute('playsinline', ''); }
        if (!silentUrl) { // a tenth of a second of silence
          var n = 800, b = new Uint8Array(44 + n), d = new DataView(b.buffer), w = function (o, t) { for (var i = 0; i < t.length; i++) b[o + i] = t.charCodeAt(i); };
          w(0, 'RIFF'); d.setUint32(4, 36 + n, true); w(8, 'WAVEfmt '); d.setUint32(16, 16, true); d.setUint16(20, 1, true); d.setUint16(22, 1, true);
          d.setUint32(24, 8000, true); d.setUint32(28, 8000, true); d.setUint16(32, 1, true); d.setUint16(34, 8, true); w(36, 'data'); d.setUint32(40, n, true);
          for (var i = 44; i < b.length; i++) b[i] = 128;
          silentUrl = URL.createObjectURL(new Blob([b], { type: 'audio/wav' }));
        }
        player.src = silentUrl; var pr = player.play(); if (pr && pr.catch) pr.catch(function () {});
      }
      if (synth && !unlocked && !synth.speaking) { var u = new SpeechSynthesisUtterance(' '); u.volume = 0; synth.speak(u); }
    } catch (e) {}
    unlocked = true;
  }
  function blip(f, len) { // a soft tone: "I am listening", "got it"
    try {
      if (!actx || actx.state !== 'running') return;
      var o = actx.createOscillator(), g = actx.createGain(), t = actx.currentTime; len = len || 0.09;
      o.type = 'sine'; o.frequency.value = f; g.gain.setValueAtTime(0.0001, t); g.gain.exponentialRampToValueAtTime(0.05, t + 0.015); g.gain.exponentialRampToValueAtTime(0.0001, t + len);
      o.connect(g); g.connect(actx.destination); o.start(t); o.stop(t + len + 0.02);
    } catch (e) {}
  }
  function stopSpeaking() {
    if (synth) synth.cancel();
    if (audio) { audio.onended = audio.onerror = audio.ontimeupdate = audio.onplaying = null; try { audio.pause(); } catch (e) {} audio = null; }
    if (speaking && speaking.btn) setBtn(speaking.btn, false);
    var s = speaking; speaking = null; if (s) { if (s.drop) s.drop(); if (s.done) s.done(false); }
  }
  function speak(md, btn, done, opts) {
    stopSpeaking();
    var text = plain(md).slice(0, 4000); if (!text) { if (done) done(true); return; }
    var p = Object.assign(prefs(), opts || {});
    var job = speaking = { btn: btn, done: done, text: text };
    if (btn) setBtn(btn, true);
    var finish = function (ok) { if (speaking !== job) return; speaking = null; if (job.drop) job.drop(); if (job.btn) setBtn(job.btn, false); if (job.done) job.done(ok); };
    var list = chunks(text); if (onCaption) onCaption(-1, list);
    if (!(C.tts === 'server' && C.url)) { browserSpeak(list, 0, finish, p, job); return; }
    if (canStream) { streamSpeak(text, list, p, job, finish); return; }
    segmentSpeak(text, list, p, job, finish);
  }
  /* The natural voice as one continuous recording, streamed: the whole answer is spoken in a single take (natural
     flow, no breaks between sentences) and starts playing as soon as the first fraction of a second arrives.
     Raw 24 kHz audio is queued sample-exact in Web Audio, so there is no gap anywhere. */
  function streamSpeak(text, list, p, job, finish) {
    var RATE = 24000;
    try { actx = actx || new AC(); if (actx.state === 'suspended') actx.resume(); } catch (e) { segmentSpeak(text, list, p, job, finish); return; }
    var ctl = new AbortController(), out = actx.createGain(), an = actx.createAnalyser(), buf = new Uint8Array(256);
    an.fftSize = 512; out.connect(an); an.connect(actx.destination);
    var srcs = [], live = 0, next = 0, startedAt = 0, gap = 0, queued = 0, ended = false, pend = [], pendLen = 0, carry = -1, at = -1;
    var bounds = [], total = 0; list.forEach(function (x) { total += x.length + 1; bounds.push(total); });
    if (IOS && navigator.audioSession) try { navigator.audioSession.type = 'playback'; } catch (e) {} // heard even with the ringer switch off
    job.drop = function () {
      try { ctl.abort(); } catch (e) {}
      srcs.forEach(function (s) { s.onended = null; try { s.stop(); } catch (e) {} });
      srcs = []; try { out.disconnect(); an.disconnect(); } catch (e) {}
      if (IOS && navigator.audioSession) try { navigator.audioSession.type = 'auto'; } catch (e) {}
    };
    function played() { return startedAt ? Math.max(0, Math.min(queued, actx.currentTime - startedAt - gap)) : 0; }
    function check() { if (speaking === job && ended && !live && !pendLen) finish(true); }
    function flush(force) {
      // the first sound waits for 0.2 s of audio (a cushion against a slow network), then every 0.25 s is queued
      if (!pendLen || (!force && pendLen < RATE * (startedAt ? 0.25 : 0.2))) return;
      var f = new Float32Array(pendLen), o = 0; pend.forEach(function (a) { f.set(a, o); o += a.length; }); pend = []; pendLen = 0;
      var b = actx.createBuffer(1, f.length, RATE); b.getChannelData(0).set(f);
      var s = actx.createBufferSource(); s.buffer = b; s.connect(out);
      var now = actx.currentTime;
      if (!startedAt) { next = now + 0.05; startedAt = next; setTimeout(function () { if (speaking === job && onSpeakStart) onSpeakStart(); }, 60); }
      else if (next < now + 0.02) { gap += now + 0.05 - next; next = now + 0.05; } // the network fell behind: carry on without a click
      s.start(next); next += b.duration; queued += b.duration; live++; srcs.push(s);
      s.onended = function () { live--; var i = srcs.indexOf(s); if (i >= 0) srcs.splice(i, 1); check(); };
    }
    function feed(u8) {
      if (carry >= 0) { var t = new Uint8Array(u8.length + 1); t[0] = carry; t.set(u8, 1); u8 = t; carry = -1; }
      if (u8.length % 2) { carry = u8[u8.length - 1]; u8 = u8.subarray(0, u8.length - 1); }
      var n = u8.length / 2; if (!n) return;
      var dv = new DataView(u8.buffer, u8.byteOffset, u8.byteLength), f = new Float32Array(n);
      for (var i = 0; i < n; i++) f[i] = dv.getInt16(i * 2, true) / 32768;
      pend.push(f); pendLen += n; flush(false);
    }
    (function tick() { // the S follows the voice; the transcript follows the words being said
      if (speaking !== job) return;
      if (startedAt && actx.currentTime >= startedAt) {
        an.getByteTimeDomainData(buf); var pk = 0; for (var i = 0; i < buf.length; i++) pk = Math.max(pk, Math.abs(buf[i] - 128));
        if (onSpeakLevel) onSpeakLevel(Math.min(1, pk / 64));
        if (onCaption) {
          var cps = ended && queued ? total / queued : 15 * (find(SPEEDS, p.speed).rate || 1), pos = played() * cps, k = 0;
          while (k < bounds.length - 1 && bounds[k] < pos) k++;
          if (k !== at) { at = k; onCaption(k, list); }
        }
      }
      requestAnimationFrame(tick);
    })();
    var fd = new URLSearchParams(), tok = document.querySelector('meta[name="csrf-token"]');
    fd.append('action', 'speak'); fd.append('format', 'pcm'); fd.append('engine', engineOf(p)); fd.append('text', text); fd.append('voice', p.voice); fd.append('tone', p.tone); fd.append('speed', p.speed);
    if (tok) fd.append('csrf_token', tok.content);
    fetch(C.url, { method: 'POST', body: fd, signal: ctl.signal, credentials: 'same-origin', headers: { 'X-CSRF-Token': tok ? tok.content : '', 'X-Requested-With': 'XMLHttpRequest' } })
      .then(function (r) {
        if (r.status >= 500) throw 'service';
        if (!r.ok || !/audio\/pcm/.test(r.headers.get('Content-Type') || '') || !r.body) throw 'format';
        var rd = r.body.getReader();
        return (function pump() {
          return rd.read().then(function (x) {
            if (speaking !== job) { try { rd.cancel(); } catch (e) {} return; }
            if (x.done) { ended = true; flush(true); if (!startedAt) throw 'empty'; check(); return; }
            feed(x.value); return pump();
          });
        })();
      })
      .catch(function (why) {
        if (speaking !== job) return;
        var from = startedAt ? Math.min(list.length - 1, Math.max(0, at) + (live ? 0 : 1)) : 0;
        job.drop(); job.drop = null;
        if (!startedAt && why === 'format') { segmentSpeak(text, list, p, job, finish); return; } // an older server: sentence by sentence
        browserSpeak(list, from, finish, p, job); // the voice service failed: the browser's voice reads on
      });
  }
  /* Older browsers: the natural voice sentence by sentence as mp3 (the first alone so it starts at once), played back to back. */
  function segmentSpeak(text, list, p, job, finish) {
    var segs = [], cur = null;
    list.forEach(function (x, k) {
      var n = segs.length - 1, cap = n <= 0 ? 90 : n === 1 ? 200 : 340;
      if (cur && cur.text.length + x.length + 1 <= cap) { cur.text += ' ' + x; cur.to = k; } else { cur = { text: x, from: k, to: k }; segs.push(cur); }
    });
    var tok = document.querySelector('meta[name="csrf-token"]');
    function get(i) {
      var g = segs[i]; if (!g) return null;
      if (!g.url) {
        var fd = new URLSearchParams(); fd.append('action', 'speak'); fd.append('text', g.text); fd.append('voice', p.voice); fd.append('tone', p.tone); fd.append('speed', p.speed); fd.append('format', 'mp3'); fd.append('engine', engineOf(p));
        if (tok) fd.append('csrf_token', tok.content);
        g.url = fetch(C.url, { method: 'POST', body: fd, credentials: 'same-origin', headers: { 'X-CSRF-Token': tok ? tok.content : '', 'X-Requested-With': 'XMLHttpRequest' } })
          .then(function (r) { if (!r.ok || !/audio/.test(r.headers.get('Content-Type') || '')) throw 0; return r.blob(); })
          .then(function (b) { return URL.createObjectURL(b); });
        g.url.catch(function () {});
      }
      return g.url;
    }
    job.drop = function () { segs.forEach(function (g) { if (g.url) g.url.then(function (u) { URL.revokeObjectURL(u); }, function () {}); }); };
    function fallback(i) { // the natural voice failed here: the browser's voice reads the rest
      if (speaking !== job) return;
      if (audio) { audio.onended = audio.onerror = audio.ontimeupdate = audio.onplaying = null; try { audio.pause(); } catch (e) {} audio = null; }
      browserSpeak(list, segs[i].from, finish, p, job);
    }
    get(0); get(1);
    (function play(i) {
      if (speaking !== job) return;
      if (i >= segs.length) { audio = null; finish(true); return; }
      get(i + 1); get(i + 2);
      get(i).then(function (url) {
        if (speaking !== job) return;
        var g = segs[i], a = audio = player = player || new Audio(), at = -1;
        var size = 0; for (var k = g.from; k <= g.to; k++) size += list[k].length;
        a.onended = function () { play(i + 1); };
        a.onerror = function () { fallback(i); };
        a.onplaying = function () { if (onSpeakStart) onSpeakStart(); };
        a.ontimeupdate = function () { // no sentence events from the natural voice: follow its progress through this part
          if (!onCaption || !a.duration) return;
          var want = a.currentTime / a.duration * size, n = 0, k = g.from;
          for (; k <= g.to; k++) { n += list[k].length; if (n >= want) break; }
          k = Math.min(k, g.to); if (k !== at) { at = k; onCaption(k, list); }
        };
        a.src = url; meterAudio(a, job);
        if (onCaption) { at = g.from; onCaption(g.from, list); }
        var pr = a.play(); if (pr && pr.catch) pr.catch(function () { fallback(i); });
      }, function () { fallback(i); });
    })(0);
  }
  function browserSpeak(list, from, finish, p, job) {
    if (!synth) { finish(false); return; }
    var tone = find(TONES, p.tone), sp = find(SPEEDS, p.speed);
    if (!voice) voice = pickVoice();
    var i = from || 0, began = false;
    (function next() {
      if (speaking !== job) return;
      if (i >= list.length) { finish(true); return; }
      var part = list[i++];
      if (onCaption) onCaption(i - 1, list);
      var u = new SpeechSynthesisUtterance(part); if (voice) u.voice = voice; u.lang = voice ? voice.lang : LANG;
      u.rate = Math.max(0.6, Math.min(1.6, (tone.rate || 1) * (sp.rate || 1))); u.pitch = tone.pitch || 1;
      u.onstart = function () { if (!began) { began = true; if (onSpeakStart) onSpeakStart(); } };
      u.onboundary = function () { if (onSpeakLevel) onSpeakLevel(0.55 + Math.random() * 0.45); };
      u.onend = next; u.onerror = function (e) { if (e.error === 'interrupted' || e.error === 'canceled') return; next(); };
      synth.speak(u);
    })();
    // Chrome stops long speech after ~15 s unless nudged
    var keep = setInterval(function () { if (speaking !== job) { clearInterval(keep); return; } if (synth.speaking && !synth.paused) { synth.pause(); synth.resume(); } }, 10000);
  }
  function meterAudio(a, job) { // the S follows the natural voice
    if (IOS || !AC) { (function fake() { if (speaking !== job) return; if (onSpeakLevel && !a.paused) onSpeakLevel(0.35 + Math.random() * 0.5); setTimeout(fake, 110); })(); return; }
    try {
      actx = actx || new AC(); if (actx.state === 'suspended') actx.resume();
      if (!a.__an) { var src = actx.createMediaElementSource(a); a.__an = actx.createAnalyser(); a.__an.fftSize = 512; src.connect(a.__an); a.__an.connect(actx.destination); }
      if (a.__tick === job) return; a.__tick = job;
      var an = a.__an, buf = new Uint8Array(256);
      (function tick() { if (speaking !== job) return; an.getByteTimeDomainData(buf); var pk = 0; for (var i = 0; i < buf.length; i++) pk = Math.max(pk, Math.abs(buf[i] - 128)); if (onSpeakLevel) onSpeakLevel(Math.min(1, pk / 64)); requestAnimationFrame(tick); })();
    } catch (e) {}
  }
  /* Interrupt by talking (computers): while Mr. GEE speaks, the microphone stays open with echo cancelling. The first
     moments of his voice set the level his own sound reaches the microphone at; a clearly louder, sustained sound is
     the person talking: he stops and listens. Phones interrupt with a tap on the S (their speaker is too close to the microphone). */
  var barge = null;
  function bargeStop() { var b = barge; barge = null; if (!b) return; b.off = true; if (b.s) b.s.getTracks().forEach(function (t) { t.stop(); }); if (b.A) try { b.A.close(); } catch (e) {} }
  function bargeStart(onVoice) {
    bargeStop();
    if (MOBILE || !AC || !navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) return;
    var b = barge = { off: false, t0: 0 };
    onSpeakStart = function () { if (!b.t0) b.t0 = performance.now(); };
    navigator.mediaDevices.getUserMedia(MIC).then(function (s) {
      if (b.off) { s.getTracks().forEach(function (t) { t.stop(); }); return; }
      b.s = s; b.A = new AC();
      var an = b.A.createAnalyser(), buf = new Uint8Array(1024), base = 0, hot = 0, last = performance.now(); an.fftSize = 1024;
      b.A.createMediaStreamSource(s).connect(an);
      (function tick() {
        if (b.off) return;
        an.getByteTimeDomainData(buf); var sum = 0; for (var i = 0; i < buf.length; i++) { var v = (buf[i] - 128) / 128; sum += v * v; }
        var rms = Math.sqrt(sum / buf.length), now = performance.now(), dt = now - last; last = now;
        if (!b.t0 || now - b.t0 < 700) base = Math.max(base, rms); // his own voice, as the microphone hears it
        else {
          var th = Math.max(0.05, base * 2.2);
          if (rms > th) hot += dt; else { hot = Math.max(0, hot - dt * 2); base = Math.max(base * 0.999, Math.min(rms, th)); }
          if (hot > 240) { bargeStop(); onVoice(); return; }
        }
        setTimeout(tick, 30);
      })();
    }).catch(function () {});
  }
  function setBtn(b, on) { b.classList.toggle('on', on); b.setAttribute('aria-pressed', on ? 'true' : 'false'); var l = b.querySelector('span'); if (l) l.textContent = on ? 'Stop' : 'Listen'; }

  /* ---------- listening (speech to text) ---------- */
  function Listener(onText, onEnd, onLevel) {
    var self = this, rec = null, mr = null, stream = null, meter = null, lastText = '', stopped = false, silenceT = null, pulseT = null, heard = false;
    function stopMeter() { if (meter) { meter.getTracks().forEach(function (t) { t.stop(); }); meter = null; } }
    function pulse() { if (meter || !onLevel) return; onLevel(0.18 + Math.random() * 0.2); clearTimeout(pulseT); pulseT = setTimeout(function () { onLevel(0); }, 260); } // no level meter: the S moves with the words
    this.start = function () {
      stopped = false; lastText = '';
      if (SR && !useRec) {
        // Phones: one sentence at a time (Android repeats words in continuous mode) and the browser itself hears the end of it.
        rec = new SR(); rec.lang = LANG; rec.interimResults = true; rec.continuous = !MOBILE; rec.maxAlternatives = 1;
        rec.onresult = function (e) {
          var fin = '', interim = '';
          for (var i = 0; i < e.results.length; i++) { var r = e.results[i], t = r[0].transcript; if (!r.isFinal) interim += t; else if (ANDROID) fin = t; else fin += t + ' '; }
          lastText = (fin + ' ' + interim).replace(/\s+/g, ' ').trim();
          onText(lastText, false); pulse();
          // you stopped talking: send. A finished phrase needs only a short pause; words still being heard get longer.
          clearTimeout(silenceT); silenceT = setTimeout(function () { self.stop(); }, interim ? 1250 : 650);
        };
        rec.onerror = function (e) {
          var msg = e.error === 'not-allowed' || e.error === 'service-not-allowed' ? 'Allow the microphone for this site to talk to ' + NAME + '.'
            : e.error === 'no-speech' ? 'I did not hear anything. Tap the microphone and speak.'
            : e.error === 'audio-capture' ? 'No microphone was found. Plug one in or check it is not in use.'
            : e.error === 'network' ? 'Voice typing needs the internet. Check the connection and try again.' : '';
          if (msg && !stopped) { stopped = true; clearTimeout(silenceT); stopMeter(); onEnd('', msg); }
        };
        rec.onend = function () { clearTimeout(silenceT); stopMeter(); if (!stopped) { stopped = true; onEnd(lastText); } };
        try { rec.start(); } catch (e) { stopped = true; onEnd('', 'The microphone is busy. Try again.'); return; }
        silenceT = setTimeout(function () { if (!lastText) self.stop(); }, 8000);
        // a level for the S (computers only: a phone cannot share its microphone with the recognition)
        if (onLevel && !MOBILE && navigator.mediaDevices && navigator.mediaDevices.getUserMedia) {
          navigator.mediaDevices.getUserMedia(MIC).then(function (s) { if (stopped) { s.getTracks().forEach(function (t) { t.stop(); }); return; } meter = s; levelWatch(s, false); }).catch(function () {});
        }
        return;
      }
      if (canRec && siteSTT) {
        navigator.mediaDevices.getUserMedia(MIC).then(function (s) {
          if (stopped) { s.getTracks().forEach(function (t) { t.stop(); }); return; }
          stream = s; var parts = [], type = '';
          ['audio/webm;codecs=opus', 'audio/webm', 'audio/mp4', 'audio/ogg;codecs=opus'].some(function (t) { if (MediaRecorder.isTypeSupported && MediaRecorder.isTypeSupported(t)) { type = t; return true; } return false; });
          mr = type ? new MediaRecorder(s, { mimeType: type, audioBitsPerSecond: 32000 }) : new MediaRecorder(s);
          mr.ondataavailable = function (e) { if (e.data && e.data.size) parts.push(e.data); };
          mr.onstop = function () {
            stream.getTracks().forEach(function (t) { t.stop(); });
            if (!parts.length || !heard) { onEnd('', heard ? '' : 'I did not hear anything. Tap the microphone and speak.'); return; }
            onText('Writing down what you said…', true);
            // the file is named for what the browser really recorded (iPhone records mp4, not webm)
            var mime = (mr.mimeType || type || 'audio/webm').split(';')[0], ext = /mp4|m4a|aac/.test(mime) ? 'mp4' : /ogg/.test(mime) ? 'ogg' : /wav/.test(mime) ? 'wav' : 'webm';
            var fd = new FormData(); fd.append('action', 'transcribe'); fd.append('audio', new Blob(parts, { type: mime }), 'speech.' + ext);
            var tok = document.querySelector('meta[name="csrf-token"]'); if (tok) fd.append('csrf_token', tok.content);
            fetch(C.url, { method: 'POST', body: fd, credentials: 'same-origin', headers: { 'X-CSRF-Token': tok ? tok.content : '', 'X-Requested-With': 'XMLHttpRequest' } })
              .then(function (r) { return r.json(); }).then(function (j) { onEnd(j && j.ok ? (j.text || '').trim() : '', j && !j.ok ? j.error : ''); }).catch(function () { onEnd('', 'Could not send the recording.'); });
          };
          mr.start(); levelWatch(s, true);
        }).catch(function () { if (!stopped) onEnd('', 'Allow the microphone for this site to talk to ' + NAME + '.'); });
        return;
      }
      onEnd('', 'Voice typing is not available in this browser. Use Chrome, Edge or Safari, or type your question.');
    };
    this.stop = function () { clearTimeout(silenceT); if (rec) { try { rec.stop(); } catch (e) {} } if (mr && mr.state !== 'inactive') mr.stop(); };
    this.abort = function () { stopped = true; clearTimeout(silenceT); clearTimeout(pulseT); stopMeter(); if (rec) { try { rec.abort(); } catch (e) {} } if (mr && mr.state !== 'inactive') { mr.onstop = function () { if (stream) stream.getTracks().forEach(function (t) { t.stop(); }); }; mr.stop(); } };
    function levelWatch(s, ends) { // drives the S; for the recorder it also hears when you have finished (0.85 s of quiet after speech)
      try {
        var A = new AC(), an = A.createAnalyser(), src = A.createMediaStreamSource(s), buf = new Uint8Array(512), t0 = performance.now(), lastLoud = 0, noise = 0.01, loud = 0;
        src.connect(an);
        (function tick() {
          var live = ends ? (mr && mr.state !== 'inactive') : (meter === s && !stopped);
          if (!live) { A.close(); return; }
          an.getByteTimeDomainData(buf); var peak = 0, sum = 0; for (var i = 0; i < buf.length; i++) { var v = Math.abs(buf[i] - 128); if (v > peak) peak = v; sum += v * v; }
          var rms = Math.sqrt(sum / buf.length) / 128, now = performance.now();
          if (onLevel) onLevel(peak / 128);
          if (ends) {
            if (now - t0 < 300) noise = Math.max(noise, rms); // the room, before you speak
            if (rms > Math.max(0.03, noise * 2.5)) { if (++loud > 2) { heard = true; lastLoud = now; } } else loud = 0;
            if ((heard && now - lastLoud > 850) || (!heard && now - t0 > 7000) || now - t0 > 90000) { self.stop(); return; }
          }
          requestAnimationFrame(tick);
        })();
      } catch (e) { heard = true; }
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
      + '<h3>Voice</h3><div class="slv-grid gh" role="radiogroup" aria-label="Voices">' + gh.map(function (p) { return card(p, true); }).join('') + '</div>'
      + '<details class="slv-more"><summary>More voices</summary><div class="slv-grid" role="radiogroup" aria-label="More voices">' + other.map(function (p) { return card(p, false); }).join('') + '</div></details>'
      + '<h3>Tone</h3><div class="slv-seg tones" role="radiogroup" aria-label="Tone">' + TONES.map(function (t) { return '<button type="button" role="radio" data-t="' + t.id + '" title="' + esc(t.hint) + '"><b>' + esc(t.label) + '</b><small>' + esc(t.hint) + '</small></button>'; }).join('') + '</div>'
      + (ENGINES.length > 1 ? '<h3>Voice service</h3><div class="slv-seg engines" role="radiogroup" aria-label="Voice service">' + ENGINES.map(function (e) { return '<button type="button" role="radio" data-e="' + e + '"><b>' + ENGINE_NAME[e] + '</b><small>' + (e === 'elevenlabs' ? 'Most human' : 'Follows accent and tone') + (e === (C.engine || ENGINES[0]) ? ' · site default' : '') + '</small></button>'; }).join('') + '</div>' : '')
      + '<h3>Speed</h3><div class="slv-seg speeds" role="radiogroup" aria-label="Speed">' + SPEEDS.map(function (s) { return '<button type="button" role="radio" data-s="' + s.id + '"><b>' + esc(s.label) + '</b></button>'; }).join('') + '</div>'
      + '<p class="slv-src" data-src></p>'
      + '</div>'
      + '<footer><button type="button" class="slv-link" data-reset>Use the site default</button><button type="button" class="slv-hear" data-hear>' + ICON.play + '<span>Hear it</span></button><button type="button" class="slv-done" data-close>Done</button></footer>'
      + '</section>';
    document.body.appendChild(setEl);
    setEl.addEventListener('click', function (e) {
      var t = e.target.closest('[data-try],[data-v],[data-t],[data-s],[data-e],[data-close],[data-reset],[data-hear]'); if (!t) return;
      var p = prefs();
      if (t.hasAttribute('data-close')) { closeSettings(); return; }
      if (t.hasAttribute('data-reset')) { try { localStorage.removeItem(PKEY); } catch (er) {} voice = pickVoice(); paintSettings(); sample(); return; }
      if (t.hasAttribute('data-hear')) { var hb = t; if (hb.classList.contains('on')) stopSpeaking(); else { unlock(); sample(hb); } return; }
      if (t.hasAttribute('data-try')) { unlock(); e.stopPropagation(); p.voice = t.getAttribute('data-try'); savePrefs(p); paintSettings(); sample(); return; }
      if (t.hasAttribute('data-v')) p.voice = t.getAttribute('data-v');
      if (t.hasAttribute('data-t')) p.tone = t.getAttribute('data-t');
      if (t.hasAttribute('data-s')) p.speed = t.getAttribute('data-s');
      if (t.hasAttribute('data-e')) p.engine = t.getAttribute('data-e');
      savePrefs(p); paintSettings();
      if (t.hasAttribute('data-v') || t.hasAttribute('data-e')) sample();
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
    setEl.querySelectorAll('[data-e]').forEach(function (o) { var on = o.getAttribute('data-e') === engineOf(p); o.classList.toggle('on', on); o.setAttribute('aria-checked', on ? 'true' : 'false'); });
    setEl.querySelectorAll('[data-s]').forEach(function (o) { var on = o.getAttribute('data-s') === p.speed; o.classList.toggle('on', on); o.setAttribute('aria-checked', on ? 'true' : 'false'); });
    var more = setEl.querySelector('.slv-more'); if (find(PRESETS, p.voice).accent !== 'gh') more.open = true;
    if (!voice) voice = pickVoice();
    setEl.querySelector('[data-src]').textContent = C.tts === 'server' ? 'Natural voice by ' + (ENGINE_NAME[engineOf(p)] || 'the site') + '. Your choice is kept on this device.' : (voiceNote || 'This browser has no voices for speaking.') + ' Your choice is kept on this device.';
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
    var who = function () { var p = find(PRESETS, prefs().voice), t = find(TONES, prefs().tone); el.querySelector('[data-who]').textContent = p.label + ' · ' + t.label + (ENGINES.length > 1 ? ' · ' + ENGINE_NAME[engineOf(prefs())] : ''); };
    who();
    el.querySelector('[data-set]').addEventListener('click', function () { settings(el.querySelector('[data-set]')); var iv = setInterval(function () { if (!setEl || setEl.hidden) { clearInterval(iv); who(); } }, 300); });
    el.querySelector('[data-end]').addEventListener('click', function () { chat.endTalk(); });
    el.querySelector('[data-tx-toggle]').addEventListener('click', function () { var off = el.classList.toggle('no-tx'); this.setAttribute('aria-pressed', off ? 'false' : 'true'); });
    el.querySelector('[data-mute]').addEventListener('click', function () {
      live.muted = !live.muted; var b = el.querySelector('[data-mute]');
      b.setAttribute('aria-pressed', live.muted ? 'true' : 'false'); b.classList.toggle('on', live.muted);
      b.querySelector('.o').innerHTML = live.muted ? ICON.micOff : ICON.mic; b.querySelector('small').textContent = live.muted ? 'Unmute' : 'Mute';
      if (live.muted) { bargeStop(); chat.stopListening(true); liveState('muted', 'Muted', 'Tap Unmute when you want to talk.'); } else if (!speaking) chat.listen();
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
    if (!live) return; var el = live.el; live = null; onSpeakLevel = null; onCaption = null; onSpeakStart = null; bargeStop();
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
    var listening = null, talkOn = false, awaiting = false, before = '', quiet = 0, api = {};
    function setValue(v) { input.value = v; input.dispatchEvent(new Event('input', { bubbles: true })); }
    function submit() { form.__voiceTurn = true; setTimeout(function () { form.__voiceTurn = false; }, 4000); if (form.requestSubmit) form.requestSubmit(send || undefined); else form.dispatchEvent(new Event('submit', { cancelable: true, bubbles: true })); }
    function micIdle() { mic.classList.remove('on'); mic.innerHTML = ICON.mic; mic.setAttribute('aria-label', 'Speak to ' + NAME); form.classList.remove('slv-listening'); input.setAttribute('placeholder', ph); }
    function listen() {
      if (!canSTT) { toast('Voice typing is not available in this browser. Use Chrome, Edge or Safari, or type your question.'); if (talkOn) endTalk(); return; }
      stopSpeaking();
      before = !talkOn && input.value && !/…$/.test(input.value) ? input.value.trim() + ' ' : '';
      bargeStop();
      if (talkOn) { setValue(''); liveState('listening', 'Listening', 'Speak now. I answer as soon as you pause.'); if (!quiet) blip(620); }
      else { mic.classList.add('on'); mic.innerHTML = ICON.stop; mic.setAttribute('aria-label', 'Stop and send'); form.classList.add('slv-listening'); input.setAttribute('placeholder', 'Listening… speak now'); }
      listening = new Listener(function (t, note) {
        if (talkOn) { if (note) liveState('thinking', 'One moment', ''); else txUser(t, false); }
        else setValue(note ? t : before + t);
      }, function (t, err) {
        listening = null; micIdle();
        if (talkOn && live && live.muted) return;
        var text = err ? '' : (before + (t || '')).trim();
        if (talkOn && !text && (!err || /did not hear/.test(err))) { // silence: keep listening for a while before pausing
          txDropEmptyUser();
          if (++quiet < 3) { listen(); return; }
          quiet = 0; liveState('paused', 'Paused', 'Still here. Tap the S when you want to talk.'); return;
        }
        quiet = 0;
        if (err) { toast(err); if (talkOn) endTalk(); return; }
        if (!text) return;
        setValue(text); awaiting = true;
        if (talkOn) { blip(880, 0.07); txUser(text, true); liveState('thinking', 'Thinking', 'Looking it up…'); }
        submit();
      }, function (lvl) { var v = Math.min(1, lvl * 3); if (talkOn && live) live.el.style.setProperty('--lvl', v.toFixed(2)); else mic.style.setProperty('--lvl', v.toFixed(2)); });
      listening.start();
    }
    function stopListening(abort) { if (!listening) return; if (abort) { listening.abort(); listening = null; micIdle(); } else listening.stop(); }
    mic.addEventListener('click', function () { if (talkOn) return; unlock(); if (listening) stopListening(); else listen(); });
    function startTalk() {
      if (!canSTT) { toast('Voice mode needs a browser that can hear you: Chrome, Edge or Safari.'); return; }
      if (listening) stopListening(true);
      talkOn = true; awaiting = false; quiet = 0; form.classList.add('slv-talking');
      liveMode(api);
      live.el.querySelector('[data-mark]').addEventListener('click', function () { if (!live) return; unlock(); quiet = 0; if (speaking) { stopSpeaking(); listen(); } else if (!listening && !live.muted) listen(); });
      listen();
    }
    function endTalk() { talkOn = false; awaiting = false; form.classList.remove('slv-talking'); if (listening) listening.abort(); listening = null; micIdle(); bargeStop(); stopSpeaking(); liveClose(); }
    api.listen = listen; api.endTalk = endTalk; api.stopListening = stopListening;
    talk.addEventListener('click', function () { if (talkOn) endTalk(); else { unlock(); startTalk(); } });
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
          var canBarge = !MOBILE && !(live && live.muted);
          liveState('speaking', 'Speaking', canBarge ? 'Just start talking to interrupt, or tap the S.' : 'Tap the S to interrupt.');
          speak(clean(el), b, function (ok) {
            txDone(); bargeStop();
            if (!talkOn) return;
            if (live && live.muted) { liveState('muted', 'Muted', 'Tap Unmute when you want to talk.'); return; }
            if (ok) setTimeout(function () { if (talkOn && !listening && !speaking) listen(); }, 60); else if (!listening) liveState('paused', 'Paused', 'Tap the S to talk again.');
          });
          if (canBarge && speaking) bargeStart(function () { if (talkOn && speaking && !(live && live.muted)) { stopSpeaking(); listen(); } });
        }
      }
    }
    function clean(el) { var c = el.cloneNode(true); c.querySelectorAll('.slv-say-w,.slv-say,button,.ai-tool,.kc-meta,[data-kc-meta]').forEach(function (x) { x.remove(); }); return c.innerText || c.textContent || ''; }
    function scan(n) { if (!ansSel || n.nodeType !== 1) return; if (n.matches(ansSel)) decorate(n); n.querySelectorAll(ansSel).forEach(decorate); }
    if (log && ansSel) {
      log.querySelectorAll(ansSel).forEach(function (n) { setTimeout(function () { decorate(n); }, 0); });
      new MutationObserver(function (ms) { ms.forEach(function (m) { m.addedNodes.forEach(function (n) { setTimeout(function () { scan(n); }, 10); }); if (m.type === 'childList' && m.target.nodeType === 1 && m.target.closest && m.target.closest(ansSel) && !m.target.closest(ansSel).__voiced) setTimeout(function () { decorate(m.target.closest(ansSel)); }, 40); }); }).observe(log, { childList: true, subtree: true });
    }
  }
  /* a Listen button for any AI text (answers, briefs, reports): reads the text getText() returns */
  function sayButton(getText) {
    var b = document.createElement('button'); b.type = 'button'; b.className = 'slv-say'; b.innerHTML = ICON.play + '<span>Listen</span>'; b.setAttribute('aria-pressed', 'false'); b.title = 'Read this aloud';
    b.addEventListener('click', function (e) { e.preventDefault(); e.stopPropagation(); if (b.classList.contains('on')) stopSpeaking(); else { unlock(); speak(typeof getText === 'function' ? getText() : String(getText || ''), b); } });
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
