/* Internal chat on a phone (views/sl/phone/InternalChat.php). The page is drawn by PHP; this file talks to
 * ajax/internal_chat/chat_ajax.php for sends (text, audio, video, voice notes), live updates, polls, people
 * ticks (direct message or new group), notification preferences, look-ups and the AI helpers. */
(function () {
  'use strict';
  var SL = window.SL || {}, endpoint = 'ajax/internal_chat/chat_ajax.php';
  function toast(m, bad) { if (SL.toast) SL.toast(m, bad); }
  function el(tag, cls, text) { var n = document.createElement(tag); if (cls) n.className = cls; if (text != null) n.textContent = text; return n; }
  function csrf(fd) { var t = document.querySelector('meta[name="csrf-token"]'), p = document.querySelector('meta[name="csrf-param"]'); if (t) fd.set(p ? p.content : 'csrf_token', t.content); return fd; }
  function api(op, args, post) {
    var url = new URL(endpoint, location.href), body;
    if (post) { body = new FormData(); body.set('op', op); Object.keys(args || {}).forEach(function (k) { var v = args[k]; if (Array.isArray(v)) v.forEach(function (x) { body.append(k + '[]', x); }); else body.set(k, v); }); csrf(body); }
    else { url.searchParams.set('op', op); Object.keys(args || {}).forEach(function (k) { url.searchParams.set(k, args[k]); }); }
    return fetch(url, { method: post ? 'POST' : 'GET', body: body, headers: { 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin', cache: 'no-store' })
      .then(function (r) { if ([401, 403, 423].indexOf(r.status) >= 0) throw Error('Your chat access expired. Reload to sign in again.'); return r.json(); })
      .then(function (j) { if (!j.success) throw Error(j.message || 'Chat request failed'); return j; });
  }
  function initials(n) { return String(n || '?').split(/\s+/).filter(Boolean).map(function (w) { return w[0]; }).join('').slice(0, 2).toUpperCase() || '?'; }
  function uuid() { return crypto.randomUUID ? crypto.randomUUID().replace(/-/g, '') : Array.from(crypto.getRandomValues(new Uint8Array(20)), function (b) { return b.toString(16).padStart(2, '0'); }).join(''); }
  var TH = document.querySelector('[data-ic-thread]'), CUR = TH ? TH.getAttribute('data-ic-cur') : '', UNIT = TH ? TH.getAttribute('data-ic-unit') : '', FIN = !!TH && TH.getAttribute('data-ic-fin') === '1';
  function money(v) { return CUR + ' ' + Number(v || 0).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 }); }

  /* ---------------- list screen ---------------- */
  var list = document.querySelector('[data-ic-list]');
  if (list) {
    var picked = new Map();
    function gbar() {
      var bar = list.querySelector('[data-ic-gbar]'), sel = list.querySelector('[data-ic-gsel]'), go = list.querySelector('[data-ic-ggo] span');
      bar.hidden = picked.size < 1;
      sel.replaceChildren(document.createTextNode(picked.size + ' ticked: '));
      var i = 0; picked.forEach(function (name) { if (i++) sel.append(document.createTextNode(', ')); sel.append(el('b', '', name)); });
      go.textContent = picked.size > 1 ? 'Create group (' + (picked.size + 1) + ' people)' : 'Message';
    }
    list.addEventListener('click', function (e) {
      var t = e.target.closest('[data-ic-tick]');
      if (t) { var row = t.closest('[data-ic-person]'), id = row.getAttribute('data-ic-person'), on = !t.classList.contains('na-tkon');
        t.classList.toggle('na-tkon', on); t.setAttribute('aria-checked', String(on)); t.querySelector('.ic').hidden = !on;
        if (on) picked.set(id, row.getAttribute('data-ic-name')); else picked.delete(id); gbar(); return; }
      var dm = e.target.closest('[data-ic-dm]'); if (dm) { start('direct', [dm.getAttribute('data-ic-dm')], ''); return; }
      if (e.target.closest('[data-ic-gclear]')) { picked.clear(); list.querySelectorAll('[data-ic-tick].na-tkon').forEach(function (x) { x.classList.remove('na-tkon'); x.setAttribute('aria-checked', 'false'); x.querySelector('.ic').hidden = true; }); gbar(); return; }
      if (e.target.closest('[data-ic-ggo]')) { var ids = Array.from(picked.keys()); if (ids.length === 1) start('direct', ids, ''); else { var names = Array.from(picked.values()).map(function (n) { return n.split(' ')[0]; }).slice(0, 3).join(', '); start('group', ids, list.querySelector('[data-ic-gname]').value.trim() || names + (ids.length > 3 ? ' +' + (ids.length - 3) : '')); } }
    });
    function start(kind, ids, title) { api('create', { kind: kind, title: title, members: ids }, true).then(function (j) { location.href = 'internal_chat.php?chat=' + j.chat_id; }).catch(function (e) { toast(e.message, true); }); }
    var peopleBox = list.querySelector('[data-ic-people]');
    list.addEventListener('click', function (e) { var t = e.target.closest('[data-mx-panel]'); if (!t) return; list.querySelectorAll('[data-mx-panel]').forEach(function (x) { x.setAttribute('aria-selected', String(x === t)); }); peopleBox.hidden = t.getAttribute('data-mx-panel') === 'ann'; });
    document.addEventListener('click', function (e) { var g = e.target.closest('[data-ic-tab-go]'); if (!g) return; e.preventDefault(); var b = list.querySelector('[data-mx-panel="people"]'); if (b) b.click(); peopleBox.scrollIntoView({ block: 'start', behavior: 'smooth' }); });
    list.addEventListener('mx:switch', function (e) {
      var sw = e.target.closest('[data-ic-pref]'); if (!sw) return;
      var a = {}; list.querySelectorAll('[data-ic-pref]').forEach(function (x) { a[x.getAttribute('data-ic-pref')] = x.classList.contains('on') ? 1 : 0; });
      api('prefs_save', a, true).then(function () { toast('Saved'); }).catch(function (err) { sw.classList.toggle('on'); sw.setAttribute('aria-checked', sw.classList.contains('on') ? 'true' : 'false'); toast(err.message, true); });
    });
    return;
  }

  /* ---------------- thread screen ---------------- */
  var main = document.querySelector('[data-ic-thread]');
  if (!main) return;
  var chatId = Number(main.getAttribute('data-ic-thread')), uid = Number(main.getAttribute('data-ic-uid')), last = Number(main.getAttribute('data-ic-last')), first = Number(main.getAttribute('data-ic-first'));
  var box = main.querySelector('[data-ic-messages]'), status = main.querySelector('[data-ic-status]'), compose = document.querySelector('[data-ic-compose]'), body = document.querySelector('[data-ic-body]');
  var preview = document.querySelector('[data-ic-preview]'), attachment = null, objectUrl = null, pending = null, sending = false, recorder = null, stream = null, chunks = [], timer = null, failures = 0;
  var seen = new Set(); box.querySelectorAll('[data-mid]').forEach(function (n) { seen.add(Number(n.getAttribute('data-mid'))); });
  function say(m) { if (status) status.textContent = m || ''; }
  function toBottom() { window.scrollTo(0, document.body.scrollHeight); main.scrollTop = main.scrollHeight; }
  function time(ts) { var d = new Date(String(ts).replace(' ', 'T')); return isNaN(d) ? '' : d.toTimeString().slice(0, 5); }
  function avatar(m) { var a = el('span', 'mx-ava na-avs'); if (m.avatar) { a.style.backgroundImage = 'url("' + String(m.avatar).replace(/"/g, '%22') + '")'; a.style.backgroundSize = 'cover'; } else a.textContent = initials(m.author); return a; }
  function media(m) { var md = el(m.kind === 'video' ? 'video' : 'audio'); md.controls = true; md.preload = 'none'; md.src = m.media_url; md.style.width = '100%'; return md; }
  function render(m) {
    var t = time(m.created_at), n;
    if (m.kind === 'system') { n = el('div', 'na-sys'); n.innerHTML = '<i class="ic ic-sm i-check" aria-hidden="true"></i>'; n.append(el('span', '', m.body)); }
    else if (m.kind === 'poll') { n = el('section', 'na-poll'); n.dataset.poll = m.id; var q = el('div', 'na-pq'); q.innerHTML = '<i class="ic ic-sm i-chart" aria-hidden="true"></i>'; q.append(el('b', '', m.body)); n.append(q); setTimeout(refreshPolls, 100); }
    else if (Number(m.sender_id) === uid) { n = el('div', 'mx-msg me'); if (m.body) { var p = el('p'); p.textContent = m.body; n.append(p); } if (m.media_url) n.append(media(m)); n.append(el('small', '', t + (m.kind === 'voice' ? ' · voice note' : ''))); }
    else { n = el('div', 'na-in'); n.append(avatar(m)); var col = el('div', 'na-col'); col.append(el('small', 'na-from', m.author));
      if (m.media_url) { var w = el('div', m.kind === 'video' ? 'na-vid' : 'na-voice'); w.append(media(m)); col.append(w, el('small', 'na-tm', t + ' · ' + (m.kind === 'voice' ? 'voice note' : m.file_name))); }
      else { var mm = el('div', 'mx-msg'), pp = el('p'); pp.textContent = m.body; mm.append(pp, el('small', '', t)); col.append(mm); }
      n.append(col); }
    n.dataset.mid = m.id; return n;
  }
  function add(rows, older) {
    var frag = document.createDocumentFragment(), none = box.querySelector('[data-ic-none]');
    rows.forEach(function (m) { var id = Number(m.id); if (seen.has(id)) return; seen.add(id); last = Math.max(last, id); first = first ? Math.min(first, id) : id; frag.append(render(m)); });
    if (frag.childNodes.length && none) none.remove();
    if (older) { var h = document.body.scrollHeight; box.insertBefore(frag, box.children[1] || null); window.scrollBy(0, document.body.scrollHeight - h); }
    else { var atEnd = window.innerHeight + window.scrollY >= document.body.scrollHeight - 160; box.append(frag); if (atEnd && frag.childNodes.length) toBottom(); }
  }
  function markRead() { if (last) api('read', { chat_id: chatId, last_id: last }, true).catch(function () {}); }
  function poll() {
    api('messages', { chat_id: chatId, after: last }).then(function (j) { add(j.messages); failures = 0; if (j.messages.length) markRead(); })
      .catch(function (e) { failures++; say('Connection interrupted · retrying. ' + e.message); })
      .finally(function () { clearTimeout(timer); timer = setTimeout(poll, document.hidden ? 20000 : Math.min(30000, 5000 * Math.pow(2, failures))); });
  }
  timer = setTimeout(poll, 5000);
  document.addEventListener('visibilitychange', function () { if (!document.hidden) { clearTimeout(timer); poll(); } });
  var older = main.querySelector('[data-ic-older]');
  if (older) older.addEventListener('click', function () { older.disabled = true; api('messages', { chat_id: chatId, before: first }).then(function (j) { add(j.messages, true); older.hidden = !j.has_more; }).catch(function (e) { say(e.message); }).finally(function () { older.disabled = false; }); });

  /* polls */
  function drawPoll(p) {
    var n = box.querySelector('[data-poll="' + p.id + '"]'); if (!n) return;
    n.replaceChildren(); var total = p.options.reduce(function (a, o) { return a + o.votes; }, 0);
    var q = el('div', 'na-pq'); q.innerHTML = '<i class="ic ic-sm i-chart" aria-hidden="true"></i>'; q.append(el('b', '', p.question)); n.append(q);
    p.options.forEach(function (o, i) {
      var on = p.mine.indexOf(i) >= 0, win = p.closed && p.winners.indexOf(i) >= 0, pct = total ? Math.round(100 * o.votes / total) : 0;
      var b = el('button', 'na-opt' + (win ? ' na-win' : '')); b.type = 'button'; b.disabled = p.closed; b.setAttribute('aria-pressed', String(on)); b.title = o.names.join(', ') || 'No votes yet';
      var bar = el('i'); bar.style.width = pct + '%'; var s = el('span'); if (win || on) s.innerHTML = '<i class="ic ic-sm ' + (win ? 'i-star' : 'i-check') + '" aria-hidden="true"></i>'; s.append(document.createTextNode(o.label));
      b.append(bar, s, el('small', '', o.votes + ' · ' + pct + '%'));
      b.addEventListener('click', function () { var pick = p.multi ? (on ? p.mine.filter(function (x) { return x !== i; }) : p.mine.concat([i])) : (on ? [] : [i]); api('poll_vote', { message_id: p.id, choices: pick.length ? pick : ['-1'] }, true).then(refreshPolls).catch(function (e) { toast(e.message, true); }); });
      n.append(b);
    });
    var f = el('div', 'na-pf'); f.append(el('small', '', (p.closed ? 'Closed · ' : '') + p.voters + ' voted' + (p.multi ? ' · multiple choice' : '')));
    if (p.closed) f.append(el('span', 'sl-pill delivered', 'Decided'));
    else if (p.can_close) { var c = el('button', 'mx-lnk', 'Close & decide'); c.type = 'button'; c.addEventListener('click', function () { SL.ask('Close this poll? Nobody can vote any more and the result is posted here.', 'Close and decide', function () { api('poll_close', { message_id: p.id }, true).then(function () { refreshPolls(); poll(); }).catch(function (e) { toast(e.message, true); }); }, true); }); f.append(c); }
    n.append(f);
  }
  function refreshPolls() { if (!box.querySelector('[data-poll]')) return; api('polls', { chat_id: chatId }).then(function (j) { j.polls.forEach(drawPoll); }).catch(function () {}); }
  box.addEventListener('click', function (e) {
    var v = e.target.closest('[data-ic-vote]'); if (v) { refreshPolls(); return; }
    if (e.target.closest('[data-ic-poll-close]')) refreshPolls();
  });
  // Server-drawn poll buttons only have the index; one refresh wires them with live handlers.
  if (box.querySelector('[data-poll]')) refreshPolls();
  setInterval(function () { if (!document.hidden) refreshPolls(); }, 12000);

  /* group settings (owner: name, people, close; member: leave) */
  function manage(a, done) { a.chat_id = chatId; api('manage', a, true).then(function () { if (done) location.href = done; else location.reload(); }).catch(function (e) { toast(e.message, true); }); }
  document.addEventListener('click', function (e) { var b = e.target.closest('[data-ic-manage]'); if (b) manage({ action: b.getAttribute('data-ic-manage'), target: b.getAttribute('data-target') || 0 }, b.getAttribute('data-ic-manage') === 'leave' ? 'internal_chat.php' : ''); });
  document.addEventListener('submit', function (e) {
    var f = e.target; if (f.matches('[data-ic-rename]')) { e.preventDefault(); manage({ action: 'rename', title: f.elements.title.value.trim() }); }
    if (f.matches('[data-ic-add]')) { e.preventDefault(); manage({ action: 'add', target: f.elements.target.value }); }
  });

  if (!compose) return;

  /* composer */
  function setAttachment(file, kind) {
    if (objectUrl) URL.revokeObjectURL(objectUrl); objectUrl = null; attachment = file ? { file: file, kind: kind } : null;
    preview.replaceChildren(); preview.hidden = !file; if (!file) return;
    objectUrl = URL.createObjectURL(file); var md = el(kind === 'video' ? 'video' : 'audio'); md.controls = true; md.src = objectUrl;
    var rm = el('button', '', 'Remove'); rm.type = 'button'; rm.addEventListener('click', function () { if (!sending) setAttachment(null); });
    preview.append(el('span', '', file.name || 'Voice note'), md, rm);
  }
  function chooseMedia(input, kind) { var f = input.files[0]; if (!f) return; var k = kind === 'video' || f.type.indexOf('video/') === 0 ? 'video' : 'audio', max = k === 'video' ? 50 : 15; if (f.size > max * 1048576) { toast((k === 'video' ? 'Video' : 'Audio') + ' limit is ' + max + ' MB', true); input.value = ''; return; } setAttachment(f, k); }
  var fa = compose.querySelector('[data-ic-file-audio]'), fv = compose.querySelector('[data-ic-file-video]');
  fa.addEventListener('change', function () { chooseMedia(fa, 'audio'); }); fv.addEventListener('change', function () { chooseMedia(fv, 'video'); });
  document.querySelectorAll('[data-ic-attach]').forEach(function (b) { b.addEventListener('click', function () { (b.getAttribute('data-ic-attach') === 'video' ? fv : fa).click(); }); });
  body.addEventListener('input', function () { body.style.height = 'auto'; body.style.height = Math.min(120, body.scrollHeight) + 'px'; });
  body.addEventListener('keydown', function (e) { if (e.key === 'Enter' && !e.shiftKey && !e.isComposing && window.matchMedia('(min-width: 700px)').matches) { e.preventDefault(); compose.requestSubmit(); } });
  function upload(p) {
    return new Promise(function (resolve, reject) {
      var fd = new FormData(); fd.set('op', 'send'); fd.set('chat_id', chatId); fd.set('body', p.body); fd.set('client_key', p.key);
      if (p.attachment) { fd.set('media', p.attachment.file, p.attachment.file.name); fd.set('media_kind', p.attachment.kind); } csrf(fd);
      var x = new XMLHttpRequest(); x.open('POST', endpoint); x.setRequestHeader('X-Requested-With', 'XMLHttpRequest'); x.timeout = 180000;
      x.upload.onprogress = function (e) { if (e.lengthComputable && p.attachment) say('Uploading · ' + Math.round(e.loaded / e.total * 100) + '%'); };
      x.onload = function () { try { var j = JSON.parse(x.responseText); if (!j.success) throw Error(j.message || 'Send failed'); resolve(j); } catch (e) { reject(e); } };
      x.onerror = function () { reject(Error('Network error. Tap send again: the same message reference is reused.')); }; x.ontimeout = function () { reject(Error('Upload timed out. Tap send again.')); };
      x.send(fd);
    });
  }
  compose.addEventListener('submit', function (e) {
    e.preventDefault(); if (sending || recorder) return;
    if (!pending) { if (!body.value.trim() && !attachment) return; pending = { key: uuid(), body: body.value, attachment: attachment }; }
    sending = true; compose.querySelector('[data-ic-send]').disabled = true; say('Sending…');
    upload(pending).then(function () { pending = null; body.value = ''; body.style.height = ''; setAttachment(null); say(''); clearTimeout(timer); poll(); })
      .catch(function (err) { say(err.message); toast(err.message, true); })
      .finally(function () { sending = false; compose.querySelector('[data-ic-send]').disabled = false; });
  });

  /* voice notes */
  var rec = document.querySelector('[data-ic-record]'), recLabel = rec && rec.querySelector('span');
  function stopTracks() { if (stream) { stream.getTracks().forEach(function (t) { t.stop(); }); stream = null; } }
  if (rec) rec.addEventListener('click', function () {
    if (recorder) { recorder.stop(); return; }
    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia || !window.MediaRecorder || !window.isSecureContext) { toast('Voice recording needs HTTPS and microphone access. Attach an audio file instead.', true); return; }
    navigator.mediaDevices.getUserMedia({ audio: true }).then(function (s) {
      stream = s; chunks = []; var mime = ['audio/webm;codecs=opus', 'audio/ogg;codecs=opus', 'audio/mp4'].find(function (t) { return MediaRecorder.isTypeSupported(t); });
      recorder = mime ? new MediaRecorder(s, { mimeType: mime }) : new MediaRecorder(s); var r = recorder, start = Date.now(), tick;
      r.ondataavailable = function (e) { if (e.data.size) chunks.push(e.data); };
      r.onstop = function () { clearInterval(tick); stopTracks(); recorder = null; rec.classList.remove('na-chon'); recLabel.textContent = 'Voice note'; if (chunks.length) { var type = r.mimeType || 'audio/webm', ext = type.indexOf('mp4') >= 0 ? 'm4a' : (type.indexOf('ogg') >= 0 ? 'ogg' : 'webm'); setAttachment(new File(chunks, 'voice-note.' + ext, { type: type }), 'voice'); } chunks = []; say(''); };
      r.onerror = function () { toast('Recording failed. Attach an audio file instead.', true); r.stop(); };
      r.start(1000); rec.classList.add('na-chon'); recLabel.textContent = 'Stop';
      tick = setInterval(function () { var sec = Math.floor((Date.now() - start) / 1000); say('Recording · ' + sec + 's / 180s'); if (sec >= 180) r.stop(); }, 500);
    }).catch(function () { stopTracks(); toast('Microphone access was denied or unavailable. You can attach an audio file.', true); });
  });

  /* polls: create */
  document.addEventListener('submit', function (e) {
    var pf = e.target.closest('[data-ic-poll-form]'); if (!pf) return; e.preventDefault();
    var opts = Array.from(pf.querySelectorAll('[name="options[]"]')).map(function (i) { return i.value.trim(); }).filter(Boolean);
    if (opts.length < 2) { toast('Add at least two choices', true); return; }
    api('poll_create', { chat_id: chatId, question: pf.elements.question.value, options: opts, multi: pf.elements.multi.checked ? 1 : 0 }, true).then(function () { SL.sheetClose(); pf.reset(); clearTimeout(timer); poll(); }).catch(function (err) { toast(err.message, true); });
  });

  /* AI: suggest replies, refine the draft */
  var sug = main.querySelector('[data-ic-sug]');
  document.querySelectorAll('[data-ic-ai]').forEach(function (btn) { btn.addEventListener('click', function () {
    var mode = btn.getAttribute('data-ic-ai'); btn.disabled = true; say('Thinking…');
    api('ai', { chat_id: chatId, mode: mode, draft: body.value }, true).then(function (j) {
      say('');
      if (mode === 'refine') { body.value = j.text || body.value; body.focus(); return; }
      sug.replaceChildren(); var h = el('div', 'na-sgh'); h.innerHTML = '<i class="ic ic-sm i-spark" aria-hidden="true"></i>'; h.append(el('small', '', 'Mr. GEE suggests'));
      var x = el('button', '', ''); x.type = 'button'; x.setAttribute('aria-label', 'Close suggestions'); x.innerHTML = '<i class="ic ic-sm i-x" aria-hidden="true"></i>'; x.addEventListener('click', function () { sug.hidden = true; }); h.append(x); sug.append(h);
      (j.suggestions || []).forEach(function (t) { var b = el('button', '', t); b.type = 'button'; b.addEventListener('click', function () { body.value = t; sug.hidden = true; body.focus(); }); sug.append(b); });
      sug.hidden = !(j.suggestions || []).length; if (sug.hidden) toast('AI had no suggestion.'); else sug.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }).catch(function (e) { say(''); toast(e.message, true); }).finally(function () { btn.disabled = false; });
  }); });

  /* look up a locker ID, tracking number, phone or e-mail */
  var look = main.querySelector('[data-ic-look]'), REF = /\b(?=[A-Z0-9-]*\d)(?=[A-Z0-9-]*[A-Z])[A-Z][A-Z0-9-]{3,19}\b|\+?\b\d{9,13}\b/gi;
  function parcel(p) { var a = el('a', 'na-parc'); a.href = p.href; var rm = el('span', 'mx-rm'); rm.append(el('b', 'mono', p.trk), el('small', '', p.kind + ' · ' + p.date + ' · ' + p.kg + ' ' + UNIT)); a.append(rm, el('span', 'sl-pill ' + (/deliver|ready/i.test(p.status) ? 'delivered' : 'transit'), p.status || '—')); return a; }
  function openInfo(q) {
    look.hidden = false; look.replaceChildren(el('small', 'na-up', 'Looking up ' + q + '…')); look.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    api('lookup', { q: q }).then(function (j) {
      var info = j.info; look.replaceChildren();
      var lh = el('div', 'na-lh'); lh.innerHTML = '<i class="ic ic-sm i-search" aria-hidden="true"></i>'; lh.append(el('small', '', 'Look up · ' + q)); look.append(lh);
      info.customers.forEach(function (c) {
        var lc = el('div', 'na-lc'), av = el('span', 'mx-ava na-avl', initials(c.name)), rm = el('div', 'mx-rm'); rm.append(el('b', '', c.name), el('small', '', 'Locker ' + (c.locker || '—') + (c.since ? ' · customer since ' + c.since : ''))); lc.append(av, rm); look.append(lc);
        var facts = el('div', 'na-facts'); [['Phone', c.phone || '—'], ['E-mail', c.email || '—'], ['Air shipments', c.air], ['Sea packages', c.sea]].concat(FIN ? [['Unpaid', money(c.owed)]] : []).forEach(function (kv) { var d = el('div'); d.append(el('small', '', kv[0]), el('b', '', String(kv[1]))); facts.append(d); }); look.append(facts);
        if (c.recent.length) { look.append(el('small', 'na-up', 'Latest parcels')); c.recent.forEach(function (p) { look.append(parcel(p)); }); }
        var two = el('div', 'mx-two'), pr = el('a', 'mx-btn sec', 'Open full profile'); pr.href = c.href; var ins = el('button', 'mx-btn sec', 'Insert into message'); ins.type = 'button';
        ins.addEventListener('click', function () { body.value = (body.value ? body.value + '\n' : '') + c.name + ' (locker ' + (c.locker || '—') + ', ' + (c.phone || 'no phone') + ') · ' + c.air + ' air, ' + c.sea + ' sea' + (FIN ? ' · unpaid ' + money(c.owed) : ''); look.hidden = true; body.focus(); });
        two.append(pr, ins); look.append(two);
      });
      if (!info.customers.length && info.parcels.length) { look.append(el('small', 'na-up', 'Parcels')); info.parcels.forEach(function (p) { look.append(parcel(p)); }); }
      if (!info.customers.length && !info.parcels.length) look.append(el('small', 'na-up', 'Nothing found for ' + q + '. Try a locker ID, tracking number, phone or e-mail.'));
      var x = el('button', 'mx-lnk', 'Close'); x.type = 'button'; x.addEventListener('click', function () { look.hidden = true; }); look.append(x);
      setTimeout(function () { look.scrollIntoView({ behavior: 'smooth', block: 'start' }); }, 60);
    }).catch(function (e) { look.replaceChildren(el('small', 'na-up', e.message)); });
  }
  var lk = document.querySelector('[data-ic-lookup]');
  if (lk) lk.addEventListener('click', function () { var i = document.querySelector('[data-ic-look-form] [name="q"]'), m = (body.value.match(REF) || [])[0]; if (i && m) i.value = m; });
  document.addEventListener('submit', function (e) { var f = e.target.closest('[data-ic-look-form]'); if (!f) return; e.preventDefault(); var q = f.elements.q.value.trim(); if (!q) return; SL.sheetClose(); openInfo(q); });
  toBottom();
})();
