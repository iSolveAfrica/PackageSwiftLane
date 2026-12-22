/* Talk to Mr. GEE (views/sl/phone/GeeVoice.php). Customers: ajax/support/customer_ajax.php (start, quick, send, poll);
   staff and riders: ajax/ai_assistant/chat_ajax.php (send, load). Listening and reading aloud: dataJs/sl/voice.js. */
(function () {
  'use strict';
  var root = document.getElementById('gv'); if (!root || !window.SL) return;
  var $ = function (i) { return document.getElementById(i); };
  var cust = root.getAttribute('data-role') === 'customer', live = root.getAttribute('data-live') === '1', king = root.getAttribute('data-king');
  var conv = +root.getAttribute('data-conv') || 0, after = +root.getAttribute('data-after') || 0, busy = false, timer = 0;
  var log = $('gv-log'), form = $('gv-form'), q = $('gv-q'), state = $('gv-state'), wave = $('gv-wave'), mic = $('gv-mic'), url = cust ? 'ajax/support/customer_ajax.php' : 'ajax/ai_assistant/chat_ajax.php';

  function esc(s) { var d = document.createElement('i'); d.textContent = s; return d.innerHTML; }
  function html(t) {
    return esc(String(t || '').trim()).replace(/\*\*([\s\S]+?)\*\*/g, '<b>$1</b>').replace(/\[([^\]\n]+)\]\((https?:[^)\s]+|[a-z_]+\.php[^)\s]*)\)/g, '$1').replace(/^\s*[-•]\s+/gm, '• ').replace(/\n/g, '<br>');
  }
  function add(cls, inner) { var m = document.createElement('div'); m.className = 'v2-msg ' + cls; m.innerHTML = inner; log.appendChild(m); m.scrollIntoView({ block: 'nearest' }); return m; }
  function answer(id, body, who, isKing) {
    var m = add('in', '<div class="gv-ans o-say">' + html(body) + '</div>' + (isKing ? '' : '<small>' + esc(who || '') + '</small>'));
    if (!isKing || !id) return;
    var a = document.createElement('a'); a.className = 'o-src'; a.href = 'gee_sources.php?id=' + id; a.textContent = 'See where this came from'; m.appendChild(a);
    document.querySelectorAll('[data-gv-last]').forEach(function (x) { x.href = a.href; });
    SL.get('gee_sources.php', { id: id, short: 1 }).then(function (j) { if (j.from) { var s = document.createElement('small'); s.textContent = 'From: ' + j.from; m.insertBefore(s, a); } }).catch(function () {});
  }
  function owner(o) {
    var wait = o === 'handoff_queued' || o === 'human_active';
    $('gv-person').hidden = !wait; clearInterval(timer); timer = 0;
    if (wait) timer = setInterval(function () {
      if (document.hidden || busy) return;
      SL.get(url, { action: 'poll', conversation_id: conv, after: after }).then(function (j) { if (j.ok) take(j); }).catch(function () {});
    }, 10000);
  }
  function take(j) {
    (j.messages || []).forEach(function (m) { if (m.id <= after) return; after = m.id; if (m.author_type !== 'customer') answer(m.id, m.body, m.author, m.author_type === 'king'); });
    if (j.owner) owner(j.owner);
  }
  function fail(m) { add('in wait', '').textContent = m; }
  function ready() { return conv ? Promise.resolve() : SL.post(url, { action: 'start', via: 'king' }).then(function (j) { if (!j.ok) throw new Error(j.error || 'The chat could not be started.'); conv = j.conversation_id; take(j); }); }
  function ask(text, intent) {
    text = (text || '').trim(); if (!text || busy || !live) return;
    busy = true; add('out', html(text)); q.value = ''; q.dispatchEvent(new Event('input', { bubbles: true }));
    var w = add('in wait', 'Looking it up…'), spoken = !!form.__voiceTurn; form.__voiceTurn = false;
    var job = cust
      ? ready().then(function () { return SL.post(url, { action: intent ? 'quick' : 'send', intent: intent || '', message: text, conversation_id: conv, after: after, via: 'king', client_msg_id: 'gv' + Date.now() }); })
      : SL.post(url, { action: 'send', message: text, conversation_id: conv, voice: spoken ? 1 : 0 });
    job.then(function (j) {
      w.remove();
      if (j.conversation_id) conv = j.conversation_id;
      if (!j.ok) { fail(j.error || j.message || king + ' could not answer. Please try again.'); return; }
      if (cust) { take(j); return; }
      return SL.get(url, { action: 'load', id: conv }).then(function (l) { var a = (l.messages || []).filter(function (m) { return m.role === 'assistant'; }).pop(); answer(a ? a.id : 0, j.answer, king, true); }).catch(function () { answer(0, j.answer, king, true); });
    }).catch(function (e) { w.remove(); fail(e && e.message && !/fetch|network/i.test(e.message) ? e.message : 'No connection. Your question was not sent.'); }).finally(function () { busy = false; });
  }
  form.addEventListener('submit', function (e) { e.preventDefault(); ask(q.value); });
  q.addEventListener('keydown', function (e) { if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); ask(q.value); } });
  document.addEventListener('click', function (e) { var b = e.target.closest('[data-gv-ask]'); if (b) ask(b.getAttribute('data-gv-ask'), b.getAttribute('data-intent')); });

  /* the big circle is the microphone of the shared voice script */
  function canListen() { return !!(window.SLVoice && SLVoice.supported.listen); }
  mic.addEventListener('click', function () {
    var m = form.querySelector('.slv-mic');
    if (canListen() && m) m.click(); else { state.textContent = 'This phone cannot listen in this browser. Type your question instead.'; q.focus(); }
  });
  function look() {
    var on = form.classList.contains('slv-listening'), say = root.getAttribute('data-say');
    wave.classList.toggle('on', on); mic.setAttribute('aria-pressed', String(on)); mic.setAttribute('aria-label', on ? 'Stop listening' : 'Speak to ' + king);
    if (live) state.textContent = on ? 'Listening.' + (say ? ' Say “' + say + '” or tap a question.' : '') : (canListen() ? 'Tap the circle and speak, or type your question below.' : 'This browser cannot listen. Type your question or tap one.');
  }
  new MutationObserver(look).observe(form, { attributes: true, attributeFilter: ['class'] });
  function voice() {
    if (!window.SLVoice || !window.SL_VOICE) return;
    var p = SLVoice.prefs(), C = window.SL_VOICE, v = (C.presets || []).filter(function (x) { return x.id === p.voice; })[0], t = (C.tones || []).filter(function (x) { return x.id === p.tone; })[0];
    if (v) $('gv-voice').textContent = v.label + (v.accent === 'gh' ? ' · Ghanaian accent' : '') + (t ? ' · ' + t.label.toLowerCase() : '');
  }
  addEventListener('load', function () { look(); voice(); });
  document.addEventListener('click', function (e) { if (e.target.closest('.slv-set')) setTimeout(voice, 80); });
  addEventListener('pagehide', function () { clearInterval(timer); });
})();
