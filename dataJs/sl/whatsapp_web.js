/* WhatsApp screen (whatsapp_web.php, views/sl/pages/WhatsAppWeb.php).
 * Connection (QR) screen until the phone is linked, then three panes: chats,
 * conversation, details. Live by polling ajax/comms/wa_web_ajax.php (every 4 s
 * while the page is visible, 15 s in the background); the server only sends
 * the list or the messages when they changed. Every value is escaped. */
(function () {
  'use strict';
  var root = document.getElementById('ww');
  if (!root || !window.SL) return;
  var CFG = {};
  try { CFG = JSON.parse(root.getAttribute('data-cfg') || '{}'); } catch (e) { CFG = {}; }
  var AJAX = CFG.ajax || 'ajax/comms/wa_web_ajax.php';
  var KING = CFG.king || 'Mr. GEE';
  var DESK = CFG.desk || { on: false };
  var MODES = { auto: ['ai', 'Autopilot', KING + ' answers this chat by itself'], review: ['eye', 'Review first', KING + ' writes, you send'], manual: ['user', 'Take over', 'You answer, ' + KING + ' stays out'] };
  var $ = function (id) { return document.getElementById(id); };
  var conn = $('ww_conn'), app = $('ww_app'), list = $('ww_list'), main = $('ww_main'), panel = $('ww_panel'), note = $('ww_note');
  var S = { state: '', filter: 'all', q: '', chat: null, chatId: '', lsig: '', msig: '', rows: [], counts: {}, messages: [], customer: null,
    file: null, timer: null, qrTimer: null, qrLeft: 0, busy: false, sending: false, nonce: '', ticketFor: '', inboxUrl: '', reading: '', panelOpen: true, quick: null, me: null, caps: {}, asking: {}, filled: '' };

  /* ---------- helpers ---------- */
  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  function ic(n, sm) { return '<i class="ic' + (sm === false ? '' : ' ic-sm') + ' i-' + n + '" aria-hidden="true"></i>'; }
  function get(action, params) {
    var p = Object.assign({ action: action }, params || {});
    return SL.get(AJAX, p).catch(function (e) { return { ok: false, error: e.message || SL.netError }; });
  }
  function post(action, data) {
    var body;
    if (data instanceof FormData) { body = data; body.append('action', action); } else { body = Object.assign({ action: action }, data || {}); }
    return SL.post(AJAX + '?action=' + encodeURIComponent(action), body).catch(function (e) { return { ok: false, error: e.message || SL.netError }; });
  }
  function fail(j, fallback) { SL.toast((j && (j.error || j.message)) || fallback || 'Something went wrong.', true); }
  function fmt(text) {
    var h = esc(text);
    h = h.replace(/```([\s\S]+?)```/g, '<code>$1</code>');
    h = h.replace(/(^|[\s(])\*(?!\s)([^*\n]+?)\*(?=$|[\s.,!?:;)])/g, '$1<b>$2</b>');
    h = h.replace(/(^|[\s(])_(?!\s)([^_\n]+?)_(?=$|[\s.,!?:;)])/g, '$1<i>$2</i>');
    h = h.replace(/(^|[\s(])~(?!\s)([^~\n]+?)~(?=$|[\s.,!?:;)])/g, '$1<s>$2</s>');
    h = h.replace(/(^|\s)(https?:\/\/[^\s<]+)/g, function (m, a, u) { return a + '<a href="' + u + '" target="_blank" rel="noopener noreferrer">' + u + '</a>'; });
    return h.replace(/\n/g, '<br>');
  }
  function plus(d) { d = String(d || '').replace(/\D+/g, ''); return d ? '+' + d : ''; }
  function initials(name) {
    var p = String(name || '').replace(/[^\p{L}\p{N} ]/gu, '').trim().split(/\s+/).filter(Boolean);
    return p.length ? (p[0][0] + (p.length > 1 ? p[p.length - 1][0] : '')).toUpperCase() : '';
  }
  function hue(s) { var h = 0; s = String(s || ''); for (var i = 0; i < s.length; i++) h = (h * 31 + s.charCodeAt(i)) % 360; return h; }
  function avatar(row, cls) {
    var name = row.customer || row.name || '', st = 'style="--h:' + hue(row.id || name) + '"';
    var inner = row.group ? ic('users', false) : (initials(name) ? esc(initials(name)) : ic('user', false));
    return '<span class="ww-av ' + (cls || '') + (row.group ? ' grp' : '') + '" ' + st + ' aria-hidden="true">' + inner + '</span>';
  }
  function title(row) { return row.customer || row.name || plus(row.phone) || (row.group ? 'Group' : 'Unknown'); }
  var DAY = 86400000;
  function dayStart(d) { var x = new Date(d); x.setHours(0, 0, 0, 0); return x.getTime(); }
  function timeOf(ts) { return new Date(ts * 1000).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }); }
  function shortWhen(ts) {
    if (!ts) return '';
    var d = ts * 1000, today = dayStart(Date.now());
    if (d >= today) return timeOf(ts);
    if (d >= today - DAY) return 'Yesterday';
    if (d >= today - 6 * DAY) return new Date(d).toLocaleDateString([], { weekday: 'long' });
    return new Date(d).toLocaleDateString([], { day: '2-digit', month: '2-digit', year: 'numeric' });
  }
  function dayLabel(ts) {
    var d = ts * 1000, today = dayStart(Date.now());
    if (d >= today) return 'Today';
    if (d >= today - DAY) return 'Yesterday';
    if (d >= today - 6 * DAY) return new Date(d).toLocaleDateString([], { weekday: 'long' });
    return new Date(d).toLocaleDateString([], { day: 'numeric', month: 'long', year: 'numeric' });
  }
  var TICK = {
    pending: '<svg viewBox="0 0 16 16" class="ww-tk pend" role="img" aria-label="Waiting to send"><circle cx="8" cy="8" r="6" fill="none" stroke="currentColor" stroke-width="1.5"/><path d="M8 4.8V8l2.2 1.4" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>',
    sent: '<svg viewBox="0 0 16 16" class="ww-tk" role="img" aria-label="Sent"><path d="m3 8.5 3 3 7-7" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>',
    delivered: '<svg viewBox="0 0 20 16" class="ww-tk dbl" role="img" aria-label="Delivered"><path d="m1.5 8.5 3 3 7-7M8 11.5l.5.5 7-7.5" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>',
    read: '<svg viewBox="0 0 20 16" class="ww-tk dbl rd" role="img" aria-label="Read"><path d="m1.5 8.5 3 3 7-7M8 11.5l.5.5 7-7.5" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>',
    failed: '<svg viewBox="0 0 16 16" class="ww-tk bad" role="img" aria-label="Not sent"><circle cx="8" cy="8" r="6.5" fill="currentColor"/><path d="M8 4.5v4.2M8 10.9v.1" stroke="#fff" stroke-width="1.8" stroke-linecap="round"/></svg>'
  };
  TICK.played = TICK.read;
  function tick(a) { return TICK[a] || ''; }
  function isNarrow() { return window.matchMedia('(max-width: 899px)').matches; }
  /* Below 960 px of room for the screen (narrow windows, side menu open on small laptops) the details float over the conversation
     (assets/swiftlane/pages/WhatsAppWeb.css, the same container width). */
  var OVERLAY_W = 960;
  function isOverlay() { return isNarrow() || root.getBoundingClientRect().width < OVERLAY_W; }
  /* Connection states in plain words. */
  var STATE = { connected: 'Connected', qr: 'Not linked: scan the QR code', loading: 'Starting', standby: 'Open on another computer', disconnected: 'Not linked',
    unreachable: 'Provider not answering', auth: 'Token refused', not_configured: 'Not set up', unknown: 'Unknown' };
  function stateWord(s) { return STATE[s] || 'Unknown'; }
  function newNonce() {
    try { if (window.crypto && crypto.randomUUID) return crypto.randomUUID(); } catch (e) {}
    return 'n' + Date.now().toString(36) + Math.random().toString(36).slice(2, 12);
  }
  /* What this screen sends (the same list as the file picker and the server). */
  var FILE_EXT = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'csv', 'txt'];
  var FILE_HELP = 'Pictures: JPG, PNG, WEBP, GIF. Documents: PDF, Word, Excel, PowerPoint, CSV, TXT.';

  /* ---------- connection screen ---------- */
  /* The screen covers the window: what is under it (top bar, menus) cannot be reached with Tab or a screen reader. */
  if (document.querySelector('.sl-back-app')) root.querySelectorAll('.ww-exit,.ww-sh>a.ww-ib').forEach(function (a) { a.href = 'whatsapp_web.php?view=app'; }); // from the phone app: back to its own WhatsApp screen
  document.querySelectorAll('.sl-mobile-nav,.sl-back-app,.sl-top,.sl-rail,.sl-side,.sl-skip,.nav-bd').forEach(function (e) { e.inert = true; });
  function showApp(on) {
    app.hidden = !on; conn.hidden = on;
  }
  function connScreen(st) {
    clearTimeout(S.qrTimer);
    var admin = !!CFG.admin, h = '';
    var settingsLink = admin ? '<a class="sl-btn ghost" href="' + esc(CFG.urls.messaging) + '">Open Settings › Messaging</a>' : '';
    if (st.state === 'not_configured' || st.configured === false) {
      h = block('alert', 'WhatsApp is not set up yet', 'This screen uses the UltraMsg instance the app already sends WhatsApp messages with. ' + (st.problem ? esc(st.problem) : 'Its instance address and token are empty.') +
        (admin ? ' Add them in Settings › General › Messaging, then come back to link the phone.' : ' Ask an administrator to set it up.'), settingsLink);
    } else if (st.state === 'unreachable' || st.state === 'auth' || st.state === 'unknown') {
      var saved = st.cached || S.rows.length;
      h = block('alert', st.state === 'auth' ? 'UltraMsg refused the instance token' : 'WhatsApp provider unreachable',
        (st.state === 'auth' ? (admin ? 'Check the token in Settings › General › Messaging.' : 'Ask an administrator to check the WhatsApp settings.') :
          'The WhatsApp provider does not answer right now. ' + (saved ? 'Saved chats can still be read.' : 'No saved chats yet.')) +
        (admin && st.error ? '<details class="ww-tech"><summary>Technical details</summary><code>' + esc(st.error) + '</code></details>' : ''),
        '<button type="button" class="sl-btn" data-ww="retry">' + ic('refresh') + 'Try again</button>' + settingsLink +
        (saved ? '<button type="button" class="sl-btn ghost" data-ww="offline">Read saved chats</button>' : ''));
    } else if (st.state === 'standby') {
      h = block('monitor', 'WhatsApp is open on another computer', 'WhatsApp Web runs in one place at a time. ' + (admin ? 'Use it here to bring the session back to this instance.' : 'Ask an administrator to bring it back here.'),
        admin ? '<button type="button" class="sl-btn" data-ww="takeover">Use here</button>' : '');
    } else if (!admin) {
      h = block('phone', 'The WhatsApp phone is not linked', 'An administrator links the company phone by scanning a QR code on this screen. Saved chats stay readable meanwhile.',
        (st.cached || S.rows.length ? '<button type="button" class="sl-btn ghost" data-ww="offline">Read saved chats</button>' : '') + '<button type="button" class="sl-btn ghost" data-ww="retry">' + ic('refresh') + 'Check again</button>');
    } else {
      h = '<div class="ww-link"><div class="col g12 ww-link-l"><h2 class="ww-h2">Link the company WhatsApp phone</h2>' +
        '<ol class="ww-steps"><li>Open <b>WhatsApp</b> on the company phone.</li><li>Tap <b>Menu</b> or <b>Settings</b>, then <b>Linked devices</b>.</li><li>Tap <b>Link a device</b>.</li><li>Point the phone at the QR code on this screen.</li></ol>' +
        '<p class="mut sm">' + (st.state === 'loading' ? 'The instance is starting. The code appears in a few seconds.' : 'The code changes every 20 seconds; this screen keeps it fresh and opens your chats as soon as the phone is linked.') + '</p>' +
        '<div class="row g8 wrap"><button type="button" class="sl-btn ghost sm" data-ww="restart">' + ic('refresh') + 'Restart the instance</button>' +
        '<a class="sl-btn ghost sm" href="' + esc(CFG.urls.messaging) + '">Messaging settings</a></div></div>' +
        '<div class="ww-qr" id="ww_qr" aria-live="polite"><div class="ww-qr-box"><span class="ww-spin" aria-hidden="true"></span></div><span class="mut sm" id="ww_qr_t">Getting the QR code…</span></div></div>';
    }
    conn.innerHTML = h;
    conn.hidden = false;
    app.hidden = true;
    if (admin && (st.state === 'qr' || st.state === 'disconnected' || st.state === 'loading')) loadQr();
  }
  function block(icon, head, text, actions) {
    return '<div class="ww-block"><span class="ww-pick-ic" aria-hidden="true">' + ic(icon, false) + '</span><h2 class="ww-h2">' + esc(head) + '</h2><p class="mut">' + text + '</p>' +
      (actions ? '<div class="row g8 wrap ww-center">' + actions + '</div>' : '') + '</div>';
  }
  function loadQr() {
    clearTimeout(S.qrTimer);
    get('qr').then(function (j) {
      var box = $('ww_qr');
      if (!box) return;
      if (j.connected) { boot(true); return; }
      if (j.image) box.querySelector('.ww-qr-box').innerHTML = '<img src="' + esc(j.image) + '" alt="QR code to link WhatsApp" width="264" height="264">';
      else if (j.text) box.querySelector('.ww-qr-box').innerHTML = '<div class="ww-qr-text"><b>QR text</b><code>' + esc(j.text) + '</code><span class="mut sm">The provider gave the code as text only. Open the UltraMsg dashboard to scan it, or restart the instance.</span></div>';
      else box.querySelector('.ww-qr-box').innerHTML = '<span class="mut sm">' + esc(j.error || 'No QR code yet.') + '</span>';
      S.qrLeft = 20; qrCountdown();
    });
  }
  function qrCountdown() {
    var t = $('ww_qr_t');
    if (!t) return;
    if (S.qrLeft <= 0) { t.textContent = 'Refreshing…'; loadQr(); return; }
    t.textContent = 'Refreshes in ' + S.qrLeft + ' s';
    if (S.qrLeft % 4 === 0) {
      get('state').then(function (st) { if (st.state === 'connected') boot(true); });
    }
    S.qrLeft--;
    S.qrTimer = setTimeout(qrCountdown, 1000);
  }

  /* ---------- boot / state ---------- */
  function boot(fresh) {
    get('state', fresh ? { fresh: '1' } : {}).then(function (st) {
      if (!st || st.ok === false && !st.state) { connScreen({ state: 'unreachable', error: st && st.error }); return; }
      applyState(st);
      if (st.state === 'connected') { showApp(true); loadChats(true); }
      else connScreen(st);
      schedule();
    });
  }
  function applyState(st) {
    S.state = st.state; S.caps = st.caps || {};
    if (st.me) S.me = st.me;
    var dot = $('ww_dot');
    if (dot) dot.className = 'ww-dot ' + (st.state === 'connected' ? 'ok' : 'bad');
    if (S.me) {
      $('ww_me_name').textContent = S.me.name || 'WhatsApp';
      $('ww_me_sub').textContent = plus(S.me.phone) + (st.state === 'connected' ? '' : ' · offline');
      var av = $('ww_me_av');
      if (S.me.picture) av.innerHTML = '<img src="' + esc(S.me.picture) + '" alt="">';
    } else {
      $('ww_me_sub').textContent = st.state === 'connected' ? 'Connected' : 'Offline';
    }
    if (st.state !== 'connected' && !app.hidden) {
      showNote('WhatsApp is not connected (' + esc(stateWord(st.state)) + '). You are reading saved chats; replies cannot be sent until it is back.' +
        (CFG.admin ? ' <button type="button" class="ww-lnk" data-ww="connection">Connection</button>' : ''));
    } else if (st.state === 'connected') {
      showNote(CFG.active ? '' : 'WhatsApp sending is switched off in Settings › General › Messaging: you can read chats, but replies are not sent.');
    }
  }
  function showNote(html) { note.innerHTML = html; note.hidden = !html; }

  function schedule() {
    clearTimeout(S.timer);
    var every = document.hidden ? 15000 : 4000;
    S.timer = setTimeout(poll, every);
  }
  function poll() {
    if (S.busy) { schedule(); return; }
    if (app.hidden) {
      // Connection screen: the QR flow checks by itself; otherwise look again every 15 s and redraw only on a change.
      if ($('ww_qr')) { schedule(); return; }
      S.timer = setTimeout(function () {
        get('state').then(function (st) { if (st && st.state && st.state !== S.state) boot(false); else poll(); });
      }, 15000);
      return;
    }
    S.busy = true;
    var p = { filter: S.filter, q: S.q, lsig: S.lsig, visible: document.hidden ? '0' : '1' };
    if (S.chatId) { p.chat = S.chatId; p.msig = S.msig; p.since = String(maxId()); }
    get('poll', p).then(function (j) {
      S.busy = false;
      if (!j || j.ok === false) { schedule(); return; }
      if (j.state && j.state !== S.state) {
        var was = S.state;
        S.state = j.state;
        get('state').then(applyState);
        if (j.state === 'connected' && was !== 'connected' && app.hidden) { boot(true); return; }
      }
      if (j.rows) { S.lsig = j.sig; S.rows = j.rows; S.counts = j.counts; drawList(); }
      if (S.chatId && p.chat === S.chatId && 'desk' in j) setDesk(j.desk);
      if (j.messages && S.chatId && p.chat === S.chatId) { S.msig = j.msig; drawMessages(j.messages, false); if (j.unread > 0 && !document.hidden) markRead(S.chatId); }
      schedule();
    });
  }
  document.addEventListener('visibilitychange', function () { if (!document.hidden && !app.hidden) { clearTimeout(S.timer); poll(); } });

  function maxId() { var n = 0; (S.messages || []).forEach(function (m) { if (m.id > n) n = m.id; }); return n; }
  /* Reading a chat marks it read (a POST: a plain link or picture can never do it). */
  function markRead(id) {
    if (!id || S.reading === id) return;
    S.reading = id;
    post('read', { chat_id: id }).then(function () { S.reading = ''; });
  }

  /* ---------- chat list ---------- */
  function loadChats(sync, force) {
    var p = { filter: S.filter, q: S.q };
    if (sync) p.sync = '1';
    if (force) p.force = '1';
    return get('chats', p).then(function (j) {
      if (!j.ok) { list.innerHTML = '<p class="ww-none">' + esc(j.error || 'Chats could not be loaded.') + '</p>'; return; }
      S.rows = j.rows; S.counts = j.counts; S.lsig = j.sig;
      if (j.sync && !j.sync.ok && j.sync.code === 'unsupported') showNote('The provider does not list chats, so only chats that came in through live updates are shown.');
      else if (j.sync && !j.sync.ok && j.sync.error) SL.toast(j.sync.error, true);
      drawList();
      var want = new URLSearchParams(location.search).get('chat');
      if (want && !S.chatId) openChat(want);
    });
  }
  function drawList() {
    Object.keys(S.counts || {}).forEach(function (k) { var e = root.querySelector('[data-ww-count="' + k + '"]'); if (e) e.textContent = S.counts[k] ? S.counts[k] : ''; });
    if (!S.rows.length) {
      list.innerHTML = '<p class="ww-none">' + (S.q ? 'No chat matches “' + esc(S.q) + '”.' : S.filter === 'all' ? 'No chats yet. They appear here once the phone has conversations.' : 'Nothing here.') + '</p>';
      return;
    }
    var h = '';
    S.rows.forEach(function (r) {
      var on = r.id === S.chatId, sub = r.preview || (r.group ? 'Group' : '');
      var meta = [];
      if (r.draft === 'thinking') meta.push('<span class="ww-tag bot">' + esc(KING) + ' is writing…</span>');
      else if (r.draft) meta.push('<span class="ww-tag amber">To review</span>');
      if (r.locker) meta.push('<span class="ww-lk">' + esc(r.locker) + '</span>');
      if (r.bot && !r.draft) meta.push('<span class="ww-tag bot">' + (DESK.on ? 'Autopilot' : esc(KING)) + '</span>');
      if (r.status === 'closed') meta.push('<span class="ww-tag">Closed</span>');
      else if (r.assignee && r.assignee === CFG.me) meta.push('<span class="ww-tag me">Mine</span>');
      (r.tags || []).slice(0, 2).forEach(function (t) { meta.push('<span class="ww-tag">' + esc(t) + '</span>'); });
      h += '<button type="button" class="ww-row' + (on ? ' on' : '') + (r.unread ? ' unread' : '') + '" data-chat="' + esc(r.id) + '" aria-current="' + (on ? 'true' : 'false') + '">' +
        avatar(r) + '<span class="ww-rb"><span class="ww-r1"><b>' + esc(title(r)) + '</b><time>' + esc(shortWhen(r.ts)) + '</time></span>' +
        '<span class="ww-r2">' + (r.from_me && r.ack ? tick(r.ack) : '') + '<span class="ww-last">' + esc(sub) + '</span>' +
        (r.muted ? '<span class="ww-mute" title="Muted">' + ic('bell') + '</span>' : '') + (r.pinned ? '<span class="ww-pin" title="Pinned">' + ic('pin') + '</span>' : '') +
        (r.unread ? '<span class="ww-badge" aria-label="' + r.unread + ' unread">' + (r.unread > 99 ? '99+' : r.unread) + '</span>' : '') + '</span>' +
        (meta.length ? '<span class="ww-r3">' + meta.join('') + '</span>' : '') + '</span></button>';
    });
    list.innerHTML = h;
  }
  root.addEventListener('click', function (e) {
    var f = e.target.closest('[data-ww-filter]');
    if (f) {
      S.filter = f.getAttribute('data-ww-filter'); S.lsig = '';
      root.querySelectorAll('[data-ww-filter]').forEach(function (b) { b.setAttribute('aria-pressed', String(b === f)); });
      loadChats(false);
      return;
    }
    var r = e.target.closest('.ww-row[data-chat]');
    if (r) openChat(r.getAttribute('data-chat'));
  });
  var qTimer;
  $('ww_q').addEventListener('input', function () {
    clearTimeout(qTimer);
    var v = this.value.trim();
    qTimer = setTimeout(function () { S.q = v; S.lsig = ''; loadChats(false); }, 250);
  });

  /* ---------- conversation ---------- */
  function openChat(id, force) {
    if (!id) return;
    var changed = id !== S.chatId;
    S.chatId = id; S.msig = '';
    if (changed) {
      S.file = null; S.chat = null; S.customer = null; S.person = null; S.desk = null; S.draftId = 0; S.ask = null; S.messages = []; S.nonce = '';
      var row = S.rows.find(function (x) { return x.id === id; }) || { id: id, name: '', group: /@g\.us$/.test(id) ? 1 : 0, phone: id.replace(/@.*/, '') };
      drawHeader(row);
      $('ww_msgs').innerHTML = '<div class="ww-load"><span class="ww-spin" aria-hidden="true"></span><span>Loading messages…</span></div>';
      app.classList.add('is-chat');
      drawList();
      try { history.replaceState(null, '', location.pathname + '?chat=' + encodeURIComponent(id)); } catch (er) {}
    }
    get('chat', { id: id, force: force ? '1' : '0' }).then(function (j) {
      if (S.chatId !== id) return;
      if (!j.ok) { $('ww_msgs').innerHTML = '<p class="ww-none">' + esc(j.error || 'This chat could not be opened.') + '</p>'; return; }
      S.chat = j.chat; S.customer = j.customer; S.person = j.person || null; S.desk = j.desk || null; S.botEnabled = j.bot_enabled; S.inboxUrl = j.inbox_url || CFG.urls.inbox;
      var r = S.rows.find(function (x) { return x.id === id; });
      if ((r && r.unread) || j.chat.unread) { if (r) { r.unread = 0; drawList(); } markRead(id); }
      var keep = !changed && $('ww_text') ? $('ww_text').value : '';
      drawHeader(Object.assign({}, j.chat, { customer: j.customer ? j.customer.name : '', locker: j.customer ? j.customer.locker : '' }));
      if (keep) { $('ww_text').value = keep; grow(); }
      S.msig = j.sig;
      drawMessages(j.messages, true);
      drawDesk();
      if (j.sync && !j.sync.ok && j.sync.error && j.sync.code !== 'offline') {
        $('ww_sync').innerHTML = esc(j.sync.code === 'unsupported' ? 'The provider does not return the history of this chat; messages from now on are kept here.' : 'Could not refresh from WhatsApp: ' + j.sync.error);
        $('ww_sync').hidden = false;
      }
      if (changed && S.panelOpen && !isOverlay()) togglePanel(true); else drawPanel();
      if (!isNarrow()) { var t = $('ww_text'); if (t && changed) t.focus(); }
    });
  }
  function drawHeader(row) {
    var sub = row.group ? ((row.participants ? row.participants + ' members' : 'Group') + (row.tags && row.tags.length ? ' · ' + row.tags.join(', ') : '')) :
      [plus(row.phone), row.locker ? 'Locker ' + row.locker : ''].filter(Boolean).join(' · ');
    main.innerHTML = '<header class="ww-ch"><button type="button" class="ww-ib ww-back" data-ww="back" aria-label="Back to chats">' + ic('left') + '</button>' +
      avatar(row) + '<button type="button" class="ww-ct" data-ww="panel-open" aria-label="Show details of ' + esc(title(row)) + '"><b>' + esc(title(row)) + '</b><span class="mut sm">' + esc(sub) + '</span></button>' +
      '<div class="ww-modes" id="ww_modes" role="group" aria-label="Who answers this chat"></div>' +
      '<div class="ww-sa"><button type="button" class="ww-ib" data-ww="reload" aria-label="Refresh messages" title="Refresh messages">' + ic('refresh') + '</button>' +
      '<button type="button" class="ww-ib" data-ww="panel" aria-label="Details" title="Details" aria-expanded="' + (!panel.hidden) + '">' + ic('sidebar') + '</button></div></header>' +
      '<p class="ww-sync" id="ww_sync" hidden></p>' +
      '<div class="ww-msgs" id="ww_msgs" tabindex="0" aria-label="Messages" role="log" aria-live="polite"></div>' +
      '<button type="button" class="ww-down" id="ww_down" hidden aria-label="Scroll to the newest message">' + ic('down') + '</button>' +
      composer();
    bindComposer();
  }
  function composer() {
    var ai = CFG.ai && CFG.ai.ok;
    return '<div class="ww-king" id="ww_king" hidden></div><div class="ww-quick" id="ww_quick" hidden></div>' +
      '<div class="ww-draft" id="ww_draft" aria-live="polite" hidden></div>' +
      '<div class="ww-att" id="ww_att" hidden></div>' +
      '<form class="ww-comp" id="ww_comp" autocomplete="off">' +
      '<input type="file" id="ww_file" hidden accept="image/jpeg,image/png,image/webp,image/gif,.pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.csv,.txt">' +
      '<button type="button" class="ww-ib" data-ww="attach" aria-label="Attach a picture or document" title="Attach a picture or document">' + ic('paperclip') + '</button>' +
      '<button type="button" class="ww-ib" data-ww="quick" aria-label="Quick replies" title="Quick replies" aria-expanded="false" aria-controls="ww_quick">' + ic('bolt') + '</button>' +
      '<button type="button" class="ww-ib ww-kb" data-ww="king" aria-label="Ask ' + esc(KING) + '" title="' + esc(ai ? 'Ask ' + KING : (CFG.ai.message || KING + ' is not set up')) + '" aria-expanded="false" aria-controls="ww_king">' + ic('ai') + '</button>' +
      '<label class="ww-tw"><span class="ww-sr">Message</span><textarea id="ww_text" rows="1" maxlength="4000" placeholder="Message"></textarea></label>' +
      '<button type="submit" class="ww-send" aria-label="Send" title="Send (Enter)">' + ic('send') + '</button></form>';
  }
  function bindComposer() {
    var t = $('ww_text'), f = $('ww_comp'), file = $('ww_file'), box = $('ww_msgs');
    t.addEventListener('input', grow);
    t.addEventListener('keydown', function (e) {
      if (e.key === 'Enter' && !e.shiftKey && !e.isComposing && !isNarrow()) { e.preventDefault(); f.requestSubmit(); }
    });
    f.addEventListener('submit', function (e) { e.preventDefault(); send(); });
    file.addEventListener('change', function () {
      var x = file.files && file.files[0];
      if (!x) return;
      var ext = String(x.name.split('.').length > 1 ? x.name.split('.').pop() : '').toLowerCase();
      if (FILE_EXT.indexOf(ext) < 0) { SL.toast('This file type cannot be sent from this screen. ' + FILE_HELP, true); file.value = ''; return; }
      if (x.size > 16 * 1048576) { SL.toast('WhatsApp accepts files up to 16 MB.', true); file.value = ''; return; }
      S.file = x; drawAttachment();
    });
    box.addEventListener('scroll', function () { $('ww_down').hidden = box.scrollHeight - box.scrollTop - box.clientHeight < 200; });
    $('ww_down').addEventListener('click', function () { box.scrollTop = box.scrollHeight; });
  }
  function grow() { var t = $('ww_text'); if (!t) return; t.style.height = 'auto'; t.style.height = Math.min(160, t.scrollHeight) + 'px'; }
  function drawAttachment() {
    var a = $('ww_att');
    if (!S.file) { a.hidden = true; a.innerHTML = ''; return; }
    var img = /^image\//.test(S.file.type);
    a.innerHTML = '<span class="ww-att-ic">' + (img ? '<img alt="" id="ww_att_img">' : ic('file', false)) + '</span><span class="ww-att-n"><b>' + esc(S.file.name) + '</b><span class="mut sm">' +
      (img ? 'Picture' : 'Document') + ' · ' + Math.max(1, Math.round(S.file.size / 1024)) + ' KB · the message becomes its caption</span></span>' +
      '<button type="button" class="ww-ib" data-ww="unattach" aria-label="Remove the attachment">' + ic('x') + '</button>';
    a.hidden = false;
    if (img) { var r = new FileReader(); r.onload = function () { var i = $('ww_att_img'); if (i) i.src = r.result; }; r.readAsDataURL(S.file); }
  }
  function send() {
    var t = $('ww_text'), btn = root.querySelector('.ww-send');
    var text = t.value.trim();
    if (!text && !S.file) { t.focus(); return; }
    if (S.sending) return; // Enter pressed again while the first send is on its way
    S.sending = true;
    // One nonce per message: if the same message reaches the server twice it is sent once.
    if (!S.nonce) S.nonce = newNonce();
    var fd = new FormData();
    fd.append('chat_id', S.chatId); fd.append('body', text); fd.append('nonce', S.nonce);
    if (S.draftId) fd.append('draft_id', S.draftId);
    if (S.file) fd.append('file', S.file, S.file.name);
    btn.disabled = true; btn.classList.add('loading');
    var id = S.chatId;
    // Not connected: the server still records the attempt (Outbox, a "Not sent" bubble) and says why.
    post('send', fd).then(function (j) {
      S.sending = false;
      btn.disabled = false; btn.classList.remove('loading');
      if (S.chatId !== id) { S.nonce = ''; if (!j.ok) fail(j, 'Not sent.'); return; } // another chat is open now
      if (j.messages) { S.msig = j.msig; drawMessages(j.messages, true); }
      if (j.ok || j.gone) S.draftId = 0; // gone: a colleague used the draft; the text stays, a second Send is this person's own message
      if (j.desk) setDesk(j.desk);
      S.nonce = '';
      if (!j.ok) {
        if (j.code === 'not_connected') SL.toast('WhatsApp is not connected, so nothing was sent. The attempt is in the Outbox.', true);
        else fail(j, 'Not sent.');
        if (j.closed) loadChat();
        return;
      }
      t.value = ''; grow(); S.file = null; drawAttachment(); $('ww_file').value = '';
      closeKing(); closeQuick();
      S.lsig = '';
    });
  }
  function loadChat() { if (S.chatId) openChat(S.chatId, false); }

  function media(m) {
    var cap = m.body ? '<div class="ww-tx">' + fmt(m.body) + '</div>' : '';
    if (m.type === 'image' || m.type === 'sticker') {
      var src = m.media || m.thumb;
      if (src) return '<a class="ww-img' + (m.type === 'sticker' ? ' stk' : '') + '" href="' + esc(m.media || m.thumb) + '" target="_blank" rel="noopener noreferrer"><img src="' + esc(src) + '" alt="' + esc(m.body || 'Picture') + '" loading="lazy"></a>' + cap;
      return '<div class="ww-file">' + ic('image', false) + '<span><b>Picture</b><span class="mut sm">Open the phone to see it</span></span></div>' + cap;
    }
    if (m.type === 'document') {
      var name = m.filename || 'Document';
      return (m.media ? '<a class="ww-file" href="' + esc(m.media) + '" target="_blank" rel="noopener noreferrer" download>' : '<div class="ww-file">') + ic('file', false) +
        '<span><b>' + esc(name) + '</b><span class="mut sm">' + esc((name.split('.').pop() || 'file').toUpperCase()) + (m.media ? ' · open' : '') + '</span></span>' + (m.media ? '</a>' : '</div>') +
        (m.body && m.body !== name ? cap : '');
    }
    if (m.type === 'audio' || m.type === 'video') {
      var lbl = m.type === 'audio' ? 'Voice message' : 'Video';
      if (m.media) return (m.type === 'audio' ? '<audio controls preload="none" src="' + esc(m.media) + '"></audio>' : '<video controls preload="none" src="' + esc(m.media) + '"' + (m.thumb ? ' poster="' + esc(m.thumb) + '"' : '') + '></video>') + cap;
      return '<div class="ww-file">' + ic(m.type === 'audio' ? 'play' : 'play', false) + '<span><b>' + lbl + '</b><span class="mut sm">Open the phone to play it</span></span></div>' + cap;
    }
    if (m.type === 'location') {
      var ll = String(m.body || '').match(/(-?\d+(?:\.\d+)?)\s*,\s*(-?\d+(?:\.\d+)?)/);
      return '<a class="ww-file" ' + (ll ? 'href="https://www.google.com/maps?q=' + esc(ll[1] + ',' + ll[2]) + '" target="_blank" rel="noopener noreferrer"' : '') + '>' + ic('pin', false) + '<span><b>Location</b><span class="mut sm">' + esc(m.body || '') + '</span></span></a>';
    }
    if (m.type === 'contact') return '<div class="ww-file">' + ic('user', false) + '<span><b>Contact card</b><span class="mut sm">' + esc(String(m.body || '').replace(/[\s\S]*FN:([^\n]*)[\s\S]*/, '$1').slice(0, 80)) + '</span></span></div>';
    if (m.type === 'other') return '<div class="ww-tx mut"><i>Message type not shown here</i></div>' + cap;
    return '<div class="ww-tx">' + fmt(m.body) + '</div>';
  }
  /* The time and ticks float at the end of the last line of text (like WhatsApp), or sit under a picture or file. */
  function withMeta(html, meta) {
    var i = html.lastIndexOf('<div class="ww-tx');
    if (i >= 0 && html.slice(-6) === '</div>' && html.indexOf('</div>', i) === html.length - 6) return html.slice(0, -6) + meta + '</div>';
    return html + '<div class="ww-mrow">' + meta + '</div>';
  }
  function drawMessages(msgs, scroll) {
    var box = $('ww_msgs');
    if (!box) return;
    var nearBottom = box.scrollHeight - box.scrollTop - box.clientHeight < 120;
    // Older rows come without their thumbnail (the server sends each picture once): keep the one we have.
    var had = {};
    (S.messages || []).forEach(function (m) { if (m.thumb) had[m.id] = m.thumb; });
    msgs.forEach(function (m) { if (m.keep_thumb && !m.thumb && had[m.id]) m.thumb = had[m.id]; });
    S.messages = msgs;
    if (!msgs.length) {
      box.innerHTML = '<p class="ww-none">' + (S.state === 'connected' ? 'No messages yet. Write the first one below.' : 'No saved messages for this chat.') + '</p>';
      return;
    }
    var h = '', lastDay = null, prev = null, group = S.chat ? S.chat.group : /@g\.us$/.test(S.chatId);
    msgs.forEach(function (m) {
      var d = dayStart(m.ts * 1000);
      if (d !== lastDay) { h += '<div class="ww-day"><span>' + esc(dayLabel(m.ts)) + '</span></div>'; lastDay = d; prev = null; }
      var first = !prev || prev.me !== m.me || prev.author !== m.author || m.ts - prev.ts > 600;
      var who = group && !m.me && first ? '<span class="ww-au" style="--h:' + hue(m.author) + '">' + esc(m.author_name || plus(m.author)) + (m.author_name ? ' <span class="mut">' + esc(plus(m.author)) + '</span>' : '') + '</span>' : '';
      var by = m.me && m.by && first ? '<span class="ww-by">' + esc(m.by) + '</span>' : '';
      h += '<div class="ww-msg ' + (m.me ? 'out' : 'in') + (first ? ' first' : '') + (m.ack === 'failed' ? ' failed' : '') + '" data-id="' + m.id + '">' +
        '<div class="ww-bub">' + who + by + withMeta(media(m), '<span class="ww-meta"><time datetime="' + new Date(m.ts * 1000).toISOString() + '">' + esc(timeOf(m.ts)) + '</time>' + (m.me ? tick(m.ack || 'sent') : '') + '</span>') + '</div>' +
        (m.ack === 'failed' ? '<span class="ww-fail">Not sent</span>' : '') + '</div>';
      prev = m;
    });
    box.innerHTML = h;
    if (scroll || nearBottom) box.scrollTop = box.scrollHeight;
  }

  /* ---------- quick replies ---------- */
  function vars() {
    var c = S.customer || {}, sh = (c.shipments || [])[0];
    return { name: c.name || (S.chat && S.chat.name) || '', first_name: c.first_name || (c.name || '').split(' ')[0] || '', locker: c.locker || '',
      balance: c.balance != null ? 'GHS ' + Number(c.balance).toFixed(2) : '', tracking: sh ? sh.tracking : '', hours: (S.quick && S.quick.vars && S.quick.vars.hours) || '' };
  }
  function fill(text) { var v = vars(); return String(text).replace(/\{(\w+)\}/g, function (m, k) { return v[k] ? v[k] : m; }); }
  function loadQuick() {
    if (S.quick) return Promise.resolve(S.quick);
    return get('quick_replies').then(function (j) { S.quick = j.ok ? j : { rows: [], vars: {}, can_edit: false }; return S.quick; });
  }
  function openQuick() {
    var q = $('ww_quick'), b = root.querySelector('[data-ww="quick"]');
    if (!q.hidden) { closeQuick(); return; }
    closeKing();
    loadQuick().then(function (d) {
      var h = '<div class="ww-pop-h"><b>Quick replies</b>' + (d.can_edit ? '<button type="button" class="ww-lnk" data-ww="qr-edit">Edit</button>' : '') + '</div>';
      if (!d.rows.length) h += '<p class="mut sm">No quick replies yet.' + (d.can_edit ? ' Add some with Edit, or bring back the built-in ones.' : '') + '</p>' +
        (d.can_edit ? '<button type="button" class="sl-btn ghost sm" data-ww="qr-reset">' + ic('refresh') + 'Restore defaults</button>' : '');
      d.rows.forEach(function (r, i) { h += '<button type="button" class="ww-qi" data-ww-quick="' + i + '"><b>' + esc(r.title) + '</b><span>' + esc(fill(r.body)) + '</span></button>'; });
      q.innerHTML = h; q.hidden = false; b.setAttribute('aria-expanded', 'true');
      var first = q.querySelector('button'); if (first) first.focus();
    });
  }
  function closeQuick() { var q = $('ww_quick'), b = root.querySelector('[data-ww="quick"]'); if (q) q.hidden = true; if (b) b.setAttribute('aria-expanded', 'false'); }
  function insertText(text, replace, idea) { // idea: from Mr. GEE; it takes the place of an earlier one nobody changed
    var t = $('ww_text');
    if (!t) return;
    if (replace || !t.value.trim() || (idea && t.value === S.filled)) t.value = text;
    else { var s = t.selectionStart || t.value.length; t.value = t.value.slice(0, s) + (s && !/\s$/.test(t.value.slice(0, s)) ? ' ' : '') + text + t.value.slice(t.selectionEnd || s); }
    S.filled = idea && t.value === text ? text : '';
    grow(); t.focus();
    if (/\{\w+\}/.test(t.value)) SL.toast('Fill in the parts still in braces before sending.', true);
  }
  function editQuick() {
    closeQuick();
    loadQuick().then(function (d) {
      var rows = $('ww_qr_rows');
      rows.innerHTML = '';
      (d.rows.length ? d.rows : [{ title: '', body: '' }]).forEach(addQuickRow);
      $('ww_dlg_qr').hidden = false;
    });
  }
  function addQuickRow(r) {
    var div = document.createElement('div');
    div.className = 'ww-qr-row';
    div.innerHTML = '<input class="sl-in" maxlength="60" placeholder="Title" aria-label="Title" value="' + esc(r.title) + '"><textarea class="sl-in ww-ta" rows="2" maxlength="1500" placeholder="Message" aria-label="Message">' + esc(r.body) + '</textarea>' +
      '<button type="button" class="ww-ib" data-ww="qr-del" aria-label="Delete this reply">' + ic('trash') + '</button>';
    $('ww_qr_rows').appendChild(div);
  }

  /* ---------- who answers: autopilot, review, a person ---------- */
  function setDesk(d) {
    var key = function (x) { return JSON.stringify([x && x.mode, x && x.ticket]); }, was = JSON.stringify(S.desk), wasKey = key(S.desk);
    S.desk = d;
    if (JSON.stringify(d) === was) return;
    drawDesk();
    if (key(d) !== wasKey && !panel.hidden && !panel.contains(document.activeElement)) drawPanel(); // a draft changes nothing there
  }
  function drawDesk() {
    var m = $('ww_modes'), box = $('ww_draft'), d = S.desk;
    if (!m || !box) return;
    m.hidden = !d;
    if (!d) { box.hidden = true; return; }
    m.innerHTML = Object.keys(MODES).map(function (k) {
      return '<button type="button" data-ww-mode="' + k + '" aria-pressed="' + (d.mode === k) + '" title="' + esc(MODES[k][2]) + '">' + ic(MODES[k][0]) + '<span>' + MODES[k][1] + '</span></button>'; }).join('');
    var sub = root.querySelector('.ww-ct .ww-tk-ref');
    if (sub) sub.remove();
    if (d.ticket) root.querySelector('.ww-ct>span').insertAdjacentHTML('beforeend', '<span class="ww-tk-ref"> · Ticket ' + esc(d.ticket.ref) + '</span>');
    var w = d.draft;
    if (!w || S.draftId === w.id) { box.hidden = true; box.innerHTML = ''; return; }
    var head = '<div class="ww-dh">' + ic('ai') + '<span>' + esc(KING) + '</span>';
    if (w.state === 'thinking' || w.state === 'sending') {
      box.innerHTML = head + '<span class="mut">' + (w.state === 'sending' ? 'is sending…' : 'is writing a reply…') + '</span><span class="ww-spin" aria-hidden="true"></span></div>';
    } else if (w.state === 'failed') {
      box.innerHTML = head + '<span class="mut">' + esc(w.why || 'could not write a reply.') + '</span><button type="button" class="ww-ib" data-ww-draft="discard" aria-label="Close" title="Close">' + ic('x') + '</button></div>' +
        '<div class="row g8"><button type="button" class="sl-btn ghost sm" data-ww-draft="again">' + ic('refresh') + 'Write a reply</button></div>';
    } else {
      box.innerHTML = head + '<span class="mut">' + (w.why ? 'needs you: ' + esc(w.why) : 'wrote this reply') + '</span></div><div class="ww-sug">' + fmt(w.text) + '</div>' +
        '<div class="row g8 wrap"><button type="button" class="sl-btn sm" data-ww-draft="send">' + ic('send') + 'Send</button><button type="button" class="sl-btn ghost sm" data-ww-draft="edit">' + ic('edit') + 'Edit</button>' +
        '<button type="button" class="sl-btn ghost sm" data-ww-draft="again">' + ic('refresh') + 'Another</button><button type="button" class="sl-btn ghost sm" data-ww-draft="discard">' + ic('trash') + 'Drop</button></div>';
    }
    box.hidden = false;
    var ms = $('ww_msgs'); if (ms && ms.scrollHeight - ms.scrollTop - ms.clientHeight < 320) ms.scrollTop = ms.scrollHeight;
  }
  function decide(btn, op) {
    var w = S.desk && S.desk.draft, id = S.chatId;
    if (!w) return;
    if (op === 'edit') { S.draftId = w.id; insertText(w.text, false, true); drawDesk(); return; }
    btn.disabled = true; btn.classList.add('loading');
    if (op === 'again') { var sg = $('ww_draft'); sg.classList.add('busy'); }
    post('draft', { chat_id: id, id: w.id, op: op }).then(function (j) {
      btn.disabled = false; btn.classList.remove('loading');
      var bx = $('ww_draft'); if (bx) bx.classList.remove('busy');
      if (S.chatId === id && j.messages) { S.msig = j.msig; drawMessages(j.messages, op === 'send'); }
      if (S.chatId === id && 'desk' in j) setDesk(j.desk);
      if (!j.ok) fail(j); else if (op === 'send') SL.toast('Sent.');
      S.lsig = '';
    });
  }
  function setMode(btn) {
    var k = btn.getAttribute('data-ww-mode'), id = S.chatId;
    if (S.desk && S.desk.mode === k) return;
    btn.classList.add('loading');
    post('chat_update', { chat_id: id, op: 'mode_' + k }).then(function (j) {
      btn.classList.remove('loading');
      if (!j.ok) { fail(j); return; }
      if (S.chatId === id) { if (k === 'manual') S.draftId = 0; setDesk(j.desk); }
      SL.toast(MODES[k][2] + '.');
      S.lsig = '';
    });
  }
  function drawModeAll() { var e = $('ww_mode_all'); if (e) e.textContent = MODES[DESK.mode || 'review'][1]; }

  /* ---------- ask Mr. GEE ----------
   * A question about this customer or chat (the staff assistant, ajax/ai_assistant/chat_ajax.php, scope
   * whatsapp): the answer is for staff; below it the same thing as a message, to send, edit or leave. */
  var ASK = 'ajax/ai_assistant/chat_ajax.php', libs = null;
  function loadLibs() {
    if (libs) return libs;
    var c = window.SL_AI || { libs: [] };
    if (c.css && !document.querySelector('link[data-ai-css]')) { var l = document.createElement('link'); l.rel = 'stylesheet'; l.href = c.css; l.setAttribute('data-ai-css', ''); document.head.appendChild(l); }
    libs = (c.libs || []).reduce(function (p, src) {
      return p.then(function () {
        if (document.querySelector('script[src="' + src + '"]')) return null;
        return new Promise(function (ok) { var x = document.createElement('script'); x.src = src; x.onload = ok; x.onerror = ok; document.head.appendChild(x); });
      });
    }, Promise.resolve());
    return libs;
  }
  function kingHead() { return '<div class="ww-pop-h"><b>' + ic('ai') + ' Ask ' + esc(KING) + '</b><button type="button" class="ww-ib" data-ww="king-close" aria-label="Close">' + ic('x') + '</button></div>'; }
  function openKing() {
    var k = $('ww_king'), b = root.querySelector('[data-ww="king"]');
    closeQuick();
    k.hidden = false; b.setAttribute('aria-expanded', 'true');
    if (!CFG.ai || !CFG.ai.ok) {
      k.innerHTML = kingHead() + '<p class="mut sm">' + esc(CFG.ai && CFG.ai.message ? CFG.ai.message : KING + ' is not set up yet.') + '</p>' +
        (CFG.ai && CFG.ai.setup ? '<a class="sl-btn ghost sm" href="' + esc(CFG.ai.setup) + '">Open the Mr. GEE centre</a>' : '');
      return;
    }
    loadLibs();
    var group = S.chat && S.chat.group;
    k.innerHTML = kingHead() + '<div class="ww-asklog" id="ww_asklog" aria-live="polite"></div>' +
      '<div class="ww-tones">' + [['', 'Write a reply']].concat(group ? [['Sum up this chat in three short points.', 'Sum up the chat']] : [
        ['Where are their parcels now, and is anything late?', 'Their parcels'], ['What do they still have to pay, and for what?', 'What they owe'], ['Sum up this chat in three short points and say what they still need.', 'Sum up the chat']]).map(function (q) {
        return '<button type="button" class="ww-chip" data-ww-ask="' + esc(q[0]) + '">' + (q[0] ? '' : ic('edit')) + esc(q[1]) + '</button>'; }).join('') + '</div>' +
      '<form class="ww-askf" id="ww_askf"><input class="sl-in" maxlength="1000" aria-label="Your question" placeholder="Ask anything, only you see it" autocomplete="off"><button type="submit" class="ww-send" aria-label="Ask">' + ic('send') + '</button></form>';
    (S.ask || []).forEach(drawAnswer);
    if (S.asking[S.chatId]) drawAnswer({ q: S.asking[S.chatId] === true ? '' : S.asking[S.chatId], wait: true }, 0);
    if (!isNarrow()) k.querySelector('input').focus();
  }
  function closeKing() { var k = $('ww_king'), b = root.querySelector('[data-ww="king"]'); if (k) { k.hidden = true; k.innerHTML = ''; } if (b) b.setAttribute('aria-expanded', 'false'); }
  function drawAnswer(a, n) {
    var log = $('ww_asklog');
    if (!log) return;
    var div = document.createElement('div'); div.className = 'ww-qa' + (a.wait ? ' is-wait' : '');
    if (a.q) { var q = document.createElement('p'); q.className = 'ww-qq'; q.textContent = a.q; div.appendChild(q); }
    if (a.wait) div.insertAdjacentHTML('beforeend', '<div class="ww-dh mut"><span class="ww-spin" aria-hidden="true"></span>' + esc(KING) + ' is checking…</div>');
    if (a.err) div.insertAdjacentHTML('beforeend', '<p class="ww-err sm">' + esc(a.err) + '</p>');
    if (a.answer) {
      var t = document.createElement('div'); t.className = 'ww-ans';
      if (window.SL && SL.aiResponse) SL.aiResponse.render(t, a.answer); else t.innerHTML = fmt(a.answer);
      div.appendChild(t);
    }
    if (a.message) {
      div.insertAdjacentHTML('beforeend', '<span class="mut xs">Message for ' + esc((S.customer && S.customer.first_name) || 'the customer') + '</span><div class="ww-sug">' + fmt(a.message) + '</div><div class="row g8 wrap">' +
        '<button type="button" class="sl-btn sm" data-ww-ans="send" data-n="' + n + '">' + ic('send') + 'Send</button><button type="button" class="sl-btn ghost sm" data-ww-ans="edit" data-n="' + n + '">' + ic('edit') + 'Edit</button>' +
        (a.reply ? [['friendly', 'Friendlier'], ['short', 'Shorter'], ['formal', 'More formal']].map(function (x) { return '<button type="button" class="ww-chip" data-ww-tone="' + x[0] + '">' + x[1] + '</button>'; }).join('') : '') + '</div>');
    }
    log.appendChild(div); log.scrollTop = log.scrollHeight;
    return div;
  }
  function askKing(q, tone) {
    var id = S.chatId;
    if (S.asking[id]) return;
    S.asking[id] = q || true;
    S.ask = S.ask || [];
    var n = S.ask.length, wait = drawAnswer({ q: q, wait: true }, n);
    var p = q ? SL.post(ASK, { action: 'send', scope: 'whatsapp', chat_id: id, message: q, conversation_id: S.askConv && S.askConv[id] || 0 })
      : post('suggest', { chat_id: id, tone: tone || '' });
    Promise.all([p, loadLibs()]).then(function (r) { return r[0] || {}; }, function (e) { return { ok: false, error: e && e.message }; }).then(function (j) {
      delete S.asking[id];
      if (wait) wait.remove();
      if (S.chatId !== id) return; // another chat is open now: this answer is not about that person
      if (j.conversation_id) { S.askConv = S.askConv || {}; S.askConv[id] = j.conversation_id; }
      var w = j.whatsapp || {}, a = !j.ok ? { q: q, err: j.error || KING + ' could not answer. Try again.' }
        : q ? { q: q, answer: w.answer || (w.message ? '' : j.answer), message: w.message || '' } : { message: j.text, reply: true };
      var log = $('ww_asklog'), w8 = log && log.querySelector('.is-wait'); if (w8) w8.remove();
      S.ask = S.ask || []; // the chat was left and opened again meanwhile
      S.ask.push(a);
      drawAnswer(a, S.ask.length - 1);
    });
  }
  function useAnswer(btn) {
    var a = S.ask && S.ask[+btn.getAttribute('data-n')], id = S.chatId;
    if (!a) return;
    if (btn.getAttribute('data-ww-ans') === 'edit') { insertText(a.message, false, true); closeKing(); return; }
    if (S.sending) return;
    S.sending = true;
    btn.disabled = true; btn.classList.add('loading');
    a.nonce = a.nonce || newNonce();
    post('send', { chat_id: id, body: a.message, nonce: a.nonce }).then(function (j) {
      S.sending = false;
      btn.disabled = false; btn.classList.remove('loading');
      if (!j.ok) a.nonce = ''; // a new try is a new message
      if (S.chatId === id && j.messages) { S.msig = j.msig; drawMessages(j.messages, true); }
      if (S.chatId === id && j.desk) setDesk(j.desk);
      if (!j.ok) { fail(j, 'Not sent.'); return; }
      SL.toast('Sent.'); S.lsig = '';
      if (S.chatId === id) closeKing();
    });
  }

  /* ---------- details panel ---------- */
  function togglePanel(force) {
    var open = force != null ? force : panel.hidden;
    if (open && !S.chat) return;
    panel.hidden = !open;
    if (force == null || !isOverlay()) S.panelOpen = open;
    app.classList.toggle('has-panel', open);
    root.querySelectorAll('[data-ww="panel"][aria-expanded]').forEach(function (b) { b.setAttribute('aria-expanded', String(open)); });
    if (open) drawPanel();
  }
  function drawPanel() {
    if (panel.hidden || !S.chat) return;
    var c = S.chat, cu = S.customer, h = '<header class="ww-ph"><b>' + (c.group ? 'Group details' : 'Contact details') + '</b><button type="button" class="ww-ib" data-ww="panel-close" aria-label="Close details">' + ic('x') + '</button></header><div class="ww-pb">';
    h += '<section class="ww-pc ww-who">' + avatar({ id: c.id, name: c.name, customer: cu ? cu.name : '', group: c.group }, 'lg') +
      '<b>' + esc(cu ? cu.name : (c.name || plus(c.phone) || 'Group')) + '</b><span class="mut">' + esc(c.group ? (c.participants ? c.participants + ' members' : 'WhatsApp group') : plus(c.phone)) + '</span></section>';
    if (!c.group) {
      h += cu ? personHtml(cu, S.person || {}) : unknownHtml(S.person || {});
    }
    // Conversation: ticket, status, owner
    var tk = S.desk && S.desk.ticket;
    var closed = c.status === 'closed';
    h += '<section class="ww-pc"><h3>Conversation</h3><dl class="ww-dl"><dt>Status</dt><dd>' + (closed ? '<span class="sl-pill plain">Closed</span>' : (S.desk ? S.desk.mode === 'auto' : c.bot) ? '<span class="sl-pill onway">With ' + esc(KING) + '</span>' : '<span class="sl-pill delivered">Open</span>') + '</dd>' +
      '<dt>Assigned</dt><dd>' + (c.assignee ? esc(c.assignee === CFG.me ? 'You' : c.assignee_name) : tk && tk.owner ? esc(tk.owner) : '<span class="mut">Nobody</span>') + '</dd>' +
      (tk ? '<dt>Ticket</dt><dd><a class="mono" href="' + esc(tk.url) + '">' + esc(tk.ref) + '</a> · ' + esc(tk.label) + '</dd>' : '') + '</dl><div class="ww-acts">';
    if (!closed) h += c.assignee === CFG.me ? act('unassign', 'user', 'Unassign me') : act('assign_me', 'user', 'Assign to me');
    h += closed ? act('reopen', 'reply', 'Reopen') : act('close', 'check', 'Close');
    if (!c.group && !closed && !S.desk) {
      if (c.bot) h += act('bot_off', 'user', 'Take back from ' + KING);
      else h += '<button type="button" class="sl-btn ghost sm" data-ww-op="bot_on"' + (S.botEnabled ? '' : ' disabled title="' + esc(KING) + ' does not answer WhatsApp yet: switch it on in Communications › Settings"') + '>' + ic('spark') + 'Hand to ' + esc(KING) + '</button>';
    }
    h += tk && tk.status !== 'resolved' && tk.status !== 'closed' ? '<a class="sl-btn ghost sm" href="' + esc(tk.url) + '">' + ic('ticket') + 'Go to the ticket</a>'
      : '<button type="button" class="sl-btn ghost sm" data-ww="ticket">' + ic('ticket') + 'Open a ticket</button>';
    if (!c.group && c.thread_id) h += '<a class="sl-btn ghost sm" href="' + esc(S.inboxUrl || CFG.urls.inbox) + '">' + ic('inbox') + 'In the Inbox</a>';
    h += '</div>' + (!c.group && !S.desk && !S.botEnabled ? '<p class="mut xs">' + esc(KING) + ' answers WhatsApp only when it is switched on in Communications › Settings.</p>' : '') + '</section>';
    // Tags
    h += '<section class="ww-pc"><h3>Tags</h3><div class="ww-tags" id="ww_tags">' + (c.tags || []).map(function (t) {
      return '<span class="ww-chip on">' + esc(t) + '<button type="button" data-ww-untag="' + esc(t) + '" aria-label="Remove tag ' + esc(t) + '">' + ic('x') + '</button></span>'; }).join('') +
      '</div><form class="ww-tagf" id="ww_tagf"><input class="sl-in" maxlength="30" placeholder="Add a tag, e.g. VIP" aria-label="New tag"><button type="submit" class="sl-btn ghost sm">Add</button></form></section>';
    if (c.group) {
      h += '<section class="ww-pc"><h3>Members</h3><div id="ww_members"><div class="ww-load"><span class="ww-spin" aria-hidden="true"></span><span>Loading members…</span></div></div></section>';
    } else if (CFG.admin) {
      h += '<section class="ww-pc"><h3>Contact list</h3><p class="mut xs">Saved contacts can receive campaigns; a STOP from the number always wins.</p><button type="button" class="sl-btn ghost sm" data-ww="save-chat">' + ic('plus') + 'Save as contact</button></section>';
    }
    h += '</div>';
    panel.innerHTML = h;
    if (c.group) loadMembers(false);
  }
  function row(k, v) { return v ? '<dt>' + k + '</dt><dd>' + esc(v) + '</dd>' : ''; }
  function day(s) { return String(s || '').slice(0, 10).replace(/^0000.*/, ''); }
  /* Everything we hold on the customer of this chat. */
  function personHtml(cu, p) {
    var t = p.totals || {}, h = '<section class="ww-pc"><h3>Customer</h3><dl class="ww-dl"><dt>Locker</dt><dd><b class="mono">' + esc(cu.locker || '—') + '</b></dd>' +
      row('Email', cu.email) + (p.phone && p.phone.replace(/\D/g, '').slice(-9) !== String(S.chat.phone).slice(-9) ? row('Phone', p.phone) : '') + row('Company', p.company) + row('Address', p.address) +
      row('Since', day(p.since)) + row('Last login', day(p.last_login)) + (p.active === false ? '<dt>Account</dt><dd class="ww-owe">Switched off</dd>' : '') +
      (cu.balance != null ? '<dt>Balance</dt><dd class="' + (cu.balance > 0 ? 'ww-owe' : '') + '">GHS ' + esc(Number(cu.balance).toFixed(2)) + '</dd>' : '') +
      (p.unpaid_count ? '<dt>Unpaid</dt><dd>' + p.unpaid_count + ' item' + (p.unpaid_count === 1 ? '' : 's') + '</dd>' : '') + (p.csat_avg ? row('Rating', p.csat_avg + ' of 5') : '') + '</dl>' +
      (p.notes ? '<p class="ww-warn sm">' + esc(p.notes) + '</p>' : '') +
      (p.totals ? '<div class="ww-stats"><span><b>' + t.shipments + '</b><span class="mut xs">shipments</span></span><span><b>' + t.packages + '</b><span class="mut xs">packages</span></span><span><b>' + t.tickets + '</b><span class="mut xs">tickets</span></span></div>' : '') +
      '<div class="row g8 wrap">' + (cu.url ? '<a class="sl-btn ghost sm" href="' + esc(cu.url) + '">Profile</a>' : '') + '<a class="sl-btn ghost sm" href="' + esc(cu.history_url) + '">Messages</a>' +
      (p.known ? '<button type="button" class="sl-btn ghost sm" data-ww="history">' + ic('clock') + 'Full history</button>' : '') + '</div></section>';
    h += '<section class="ww-pc" id="ww_hist"><h3>Shipments</h3>' + (cu.shipments.length ? '' : '<p class="mut sm">No shipments yet.</p>');
    cu.shipments.forEach(function (s) { h += ship(s.url, s.tracking, (s.kind === 'package' ? 'Package' : 'Shipment') + ' · ' + s.date, s.status, s.color); });
    h += '</section>';
    if (p.tickets && p.tickets.length) {
      h += '<section class="ww-pc"><h3>Earlier tickets</h3>' + p.tickets.map(function (x) { return ship('support_ticket.php?id=' + x.id, x.subject, x.ref + ' · ' + day(x.created_at), x.status.replace(/_/g, ' '), ''); }).join('') + '</section>';
    }
    return h;
  }
  function ship(url, ref, sub, status, color) {
    return '<a class="ww-ship" href="' + esc(url) + '"><span><b>' + esc(ref) + '</b><span class="mut xs">' + esc(sub) + '</span></span><span class="ww-st" style="' + (color ? '--c:' + esc(color) : '') + '">' + esc(status || '—') + '</span></a>';
  }
  function unknownHtml(p) {
    return '<section class="ww-pc"><h3>Customer</h3><p class="mut sm">No account has this phone number.</p>' + (p.guess || []).map(function (g) {
      return '<div class="ww-guess"><span><b>' + esc(g.name) + '</b><span class="mut xs">' + esc((g.locker ? 'Locker ' + g.locker + ' · ' : '') + 'they ' + g.why) + '</span></span><button type="button" class="sl-btn ghost sm" data-ww-link="' + g.id + '" data-name="' + esc(g.name) + '">Link</button></div>'; }).join('') + '</section>';
  }
  function linkCustomer(btn) {
    var id = S.chatId;
    SL.ask('Is this really ' + btn.getAttribute('data-name') + '? Their parcels and balance are then used to answer this number.', 'Link').then(function (yes) {
      if (!yes) return;
      post('link_customer', { chat_id: id, user_id: btn.getAttribute('data-ww-link') }).then(function (j) { if (!j.ok) { fail(j); return; } SL.toast('Linked.'); S.lsig = ''; if (S.chatId === id) openChat(id); });
    });
  }
  function loadHistory(btn) {
    var id = S.chatId;
    btn.classList.add('loading');
    get('history', { chat_id: id }).then(function (j) {
      btn.classList.remove('loading');
      var box = $('ww_hist');
      if (!box || S.chatId !== id) return;
      if (!j.ok) { fail(j); return; }
      btn.hidden = true;
      var h = '';
      [['shipment', 'Shipments'], ['package', 'Packages'], ['pickup', 'Pickups']].forEach(function (k) {
        if (j[k[0]].length) h += '<h3>' + k[1] + ' (' + j[k[0]].length + ')</h3>' + j[k[0]].map(function (r) {
          return ship(r.url, r.ref, [day(r.date), r.kg ? r.kg + ' kg' : '', r.paid, r.total != null ? 'USD ' + Number(r.total).toFixed(2) : ''].filter(Boolean).join(' · '), r.status, r.color); }).join('');
      });
      if (j.activity.length) h += '<h3>Activity</h3><ul class="ww-log">' + j.activity.map(function (a) { return '<li><span>' + esc(a.text) + '</span><span class="mut xs">' + esc(a.who + ' · ' + a.at.slice(0, 16)) + '</span></li>'; }).join('') + '</ul>';
      box.innerHTML = h || '<p class="mut sm">Nothing yet.</p>';
      box.scrollIntoView({ block: 'start', behavior: 'smooth' });
    });
  }
  function act(op, icon, label) { return '<button type="button" class="sl-btn ghost sm" data-ww-op="' + op + '">' + ic(icon) + esc(label) + '</button>'; }
  function loadMembers(fresh) {
    var box = $('ww_members');
    if (!box) return;
    get('participants', { chat_id: S.chatId, fresh: fresh ? '1' : '0' }).then(function (j) {
      box = $('ww_members');
      if (!box) return;
      if (!j.ok) { box.innerHTML = '<p class="mut sm">' + esc(j.error || 'Members could not be loaded.') + '</p>'; return; }
      var h = (j.note ? '<p class="ww-warn xs">' + esc(j.note) + '</p>' : '') + '<p class="mut sm">' + j.rows.length + ' member' + (j.rows.length === 1 ? '' : 's') + ' · ' +
        j.rows.filter(function (r) { return r.user_id; }).length + ' customers</p>';
      if (j.can_export) {
        h += '<div class="ww-acts"><button type="button" class="sl-btn ghost sm" data-ww-dl="group" data-format="csv">' + ic('download') + 'CSV</button>' +
          '<button type="button" class="sl-btn ghost sm" data-ww-dl="group" data-format="xlsx">' + ic('download') + 'Excel</button>' +
          '<button type="button" class="sl-btn ghost sm" data-ww="save-group">' + ic('plus') + 'Save as contacts</button>' +
          '<button type="button" class="ww-ib" data-ww="members-refresh" aria-label="Reload members" title="Reload members">' + ic('refresh') + '</button></div>' +
          '<p class="mut xs">Saved members are tagged “whatsapp_group:' + esc(j.name) + '” and can be reached by campaigns; anyone who replied STOP stays opted out.</p>';
      }
      h += '<ul class="ww-mem">';
      j.rows.slice(0, 300).forEach(function (r) {
        h += '<li><span class="ww-av sm" style="--h:' + hue(r.phone) + '" aria-hidden="true">' + (initials(r.name) ? esc(initials(r.name)) : ic('user')) + '</span><span class="ww-mn"><b>' + esc(r.me ? 'You' : (r.name || plus(r.phone))) + '</b><span class="mut xs">' +
          esc([r.name ? plus(r.phone) : '', r.locker ? 'Locker ' + r.locker : ''].filter(Boolean).join(' · ')) + '</span></span>' +
          (r.admin ? '<span class="ww-tag">Admin</span>' : '') + (r.saved === 'stop' ? '<span class="ww-tag bad">STOP</span>' : r.saved ? '<span class="ww-tag me">Saved</span>' : '') + '</li>';
      });
      if (j.rows.length > 300) h += '<li class="mut sm">and ' + (j.rows.length - 300) + ' more (all are in the export)</li>';
      box.innerHTML = h + '</ul>';
    });
  }

  /* ---------- connection dialog ---------- */
  function openConnection() {
    var body = $('ww_conn_body');
    body.innerHTML = '<div class="ww-load"><span class="ww-spin" aria-hidden="true"></span><span>Checking…</span></div>';
    $('ww_dlg_conn').hidden = false;
    get('state', { fresh: '1', webhook: CFG.admin ? '1' : '0' }).then(function (st) {
      applyState(st);
      var ok = st.state === 'connected', h = '<dl class="ww-dl wide"><dt>Status</dt><dd>' + (ok ? '<span class="sl-pill delivered">Connected</span>' : '<span class="sl-pill pending">' + esc(stateWord(st.state)) + '</span>') + '</dd>' +
        (st.me ? '<dt>Phone</dt><dd><b>' + esc(plus(st.me.phone)) + '</b>' + (st.me.name ? ' · ' + esc(st.me.name) : '') + '</dd>' : '') +
        '<dt>Provider</dt><dd>UltraMsg' + (st.instance ? ' · instance <span class="mono">' + esc(st.instance) + '</span>' : '') + '</dd>' +
        '<dt>Sending</dt><dd>' + (st.active ? 'On' : 'Switched off in Settings › General › Messaging') + '</dd>';
      if (st.webhook) {
        var w = st.webhook;
        h += '<dt>Live updates</dt><dd>' + (w.ok ? (w.points_here && w.received && w.ack ? '<span class="sl-pill delivered">On</span> new messages and ticks arrive at once' : '<span class="sl-pill onway">Off</span> the screen checks for news every few seconds') : '<span class="mut">' + esc(w.code === 'unsupported' ? 'The provider does not report its webhook settings.' : (w.error || 'Unknown')) + '</span>') + '</dd>';
      }
      h += '</dl>';
      if (st.error) h += CFG.admin ? '<details class="ww-tech"><summary>Technical details</summary><code>' + esc(st.error) + '</code></details>' : '<p class="ww-err sm">The WhatsApp provider does not answer right now.</p>';
      var notes = [];
      if (st.caps && st.caps.groups === false) notes.push('Group member lists are not offered by the provider: members are taken from the people who wrote in each group.');
      if (st.caps && st.caps.contacts === false) notes.push('The provider does not list the phone\'s contacts, so the contacts export uses the chats instead.');
      if (notes.length) h += '<ul class="ww-notes">' + notes.map(function (n) { return '<li>' + esc(n) + '</li>'; }).join('') + '</ul>';
      if (CFG.admin) {
        h += '<div class="ww-acts">';
        if (ok && st.webhook && st.webhook.ok && !(st.webhook.points_here && st.webhook.received && st.webhook.ack)) h += '<button type="button" class="sl-btn sm" data-ww="webhook"' + (st.webhook.can_setup ? '' : ' disabled title="Save Communications › Settings once so the webhook address gets its secret key"') + '>' + ic('bolt') + 'Turn on live updates</button>';
        h += '<button type="button" class="sl-btn ghost sm" data-ww="restart">' + ic('refresh') + 'Restart</button>';
        if (st.state === 'standby') h += '<button type="button" class="sl-btn ghost sm" data-ww="takeover">Use here</button>';
        if (ok) h += '<button type="button" class="sl-btn danger sm" data-ww="logout">' + ic('logout') + 'Unlink this phone</button>';
        else h += '<button type="button" class="sl-btn sm" data-ww="relink">Show the QR code</button>';
        h += '</div>' + (ok ? '<p class="mut xs">Unlinking signs the company phone out of this instance: nothing is sent or received until a phone is linked again with the QR code.</p>' : '');
      } else {
        h += '<p class="mut sm">Administrators link, unlink and restart the WhatsApp connection.</p>';
      }
      body.innerHTML = h;
    });
  }

  /* ---------- contacts dialog (admin) ---------- */
  function openContacts() {
    var body = $('ww_contacts_body');
    if (!body) return;
    $('ww_dlg_contacts').hidden = false;
    body.innerHTML = '<div class="ww-load"><span class="ww-spin" aria-hidden="true"></span><span>Loading…</span></div>';
    get('contacts_info').then(function (j) {
      if (!j.ok) { body.innerHTML = '<p class="ww-err">' + esc(j.error || 'Not available.') + '</p>'; return; }
      var h = '<div class="ww-stats"><span><b>' + j.count + '</b><span class="mut xs">in the phone' + (j.synced_at ? ' · read ' + esc(j.synced_at.slice(0, 16)) : '') + '</span></span>' +
        '<span><b>' + j.saved + '</b><span class="mut xs">saved contacts</span></span><span><b>' + j.stopped + '</b><span class="mut xs">opted out (STOP)</span></span></div>';
      if (j.caps && j.caps.contacts === false) h += '<p class="ww-warn sm">The provider does not list the phone\'s contacts. Group members can still be exported from each group\'s details.</p>';
      h += '<div class="ww-acts"><button type="button" class="sl-btn ghost sm" data-ww="contacts-sync">' + ic('refresh') + 'Read contacts from the phone</button>' +
        '<button type="button" class="sl-btn ghost sm" data-ww-dl="contacts" data-format="csv">' + ic('download') + 'Export CSV</button>' +
        '<button type="button" class="sl-btn ghost sm" data-ww-dl="contacts" data-format="xlsx">' + ic('download') + 'Export Excel</button>' +
        '<button type="button" class="sl-btn sm" data-ww="save-contacts">' + ic('plus') + 'Save all as contacts</button></div>' +
        '<p class="mut sm">Saved contacts are tagged with where they came from (<code>whatsapp_contacts</code>, <code>whatsapp_group:&lt;name&gt;</code>, <code>whatsapp_chat</code>) and campaigns can reach them, as the owner decided. Anyone who replies STOP is opted out and skipped. Every export and save is recorded.</p>' +
        '<a class="sl-btn ghost sm" href="' + esc(j.send_url) + '">' + ic('send') + 'Use them in a campaign</a>';
      if (j.exports.length) {
        h += '<h3 class="ww-h3">Recent exports and saves</h3><ul class="ww-log">' + j.exports.map(function (e) {
          return '<li><span>' + esc(e.format === 'save' ? e.saved + ' of ' + e.rows + ' reachable' + (e.opted_out ? ', ' + e.opted_out + ' opted out' : '') : e.format.toUpperCase() + ' · ' + e.rows + ' rows') + ' · ' + esc(e.target || e.kind) + '</span><span class="mut xs">' + esc(e.by) + ' · ' + esc(e.at.slice(0, 16)) + '</span></li>'; }).join('') + '</ul>';
      }
      body.innerHTML = h;
    });
  }

  /* ---------- actions ---------- */
  document.addEventListener('click', function (e) {
    var a = e.target.closest('[data-ww]');
    if (a && document.body.contains(a)) {
      var w = a.getAttribute('data-ww');
      switch (w) {
        case 'refresh': S.lsig = ''; a.classList.add('loading'); loadChats(true, true).then(function () { a.classList.remove('loading'); }); return;
        case 'reload': openChat(S.chatId, true); return;
        case 'back': app.classList.remove('is-chat'); S.chatId = ''; S.chat = null; drawList(); togglePanel(false); try { history.replaceState(null, '', location.pathname); } catch (er) {} return;
        case 'panel': togglePanel(); return;
        case 'panel-open': togglePanel(true); return;
        case 'qr-reset': resetQuick(a); return;
        case 'panel-close': togglePanel(false); return;
        case 'attach': $('ww_file').click(); return;
        case 'unattach': S.file = null; $('ww_file').value = ''; drawAttachment(); return;
        case 'quick': openQuick(); return;
        case 'qr-edit': editQuick(); return;
        case 'qr-add': addQuickRow({ title: '', body: '' }); var rs = $('ww_qr_rows').querySelectorAll('input'); rs[rs.length - 1].focus(); return;
        case 'qr-del': a.closest('.ww-qr-row').remove(); return;
        case 'qr-save': saveQuick(a); return;
        case 'king': var k = $('ww_king'); if (k && !k.hidden) closeKing(); else openKing(''); return;
        case 'king-close': closeKing(); return;
        case 'modes': $('ww_dlg_modes').hidden = false; return;
        case 'history': loadHistory(a); return;
        case 'ticket': openTicket(); return;
        case 'connection': openConnection(); return;
        case 'contacts': openContacts(); return;
        case 'contacts-sync': a.classList.add('loading'); post('sync_contacts').then(function (j) { a.classList.remove('loading'); if (!j.ok) fail(j, 'The contacts could not be read.'); else { SL.toast(j.count + ' contacts read from the phone.'); openContacts(); } }); return;
        case 'save-contacts': saveContacts(a, { what: 'contacts' }, 'Save every contact of the phone as a contact campaigns can reach? People who replied STOP stay opted out.'); return;
        case 'save-group': saveContacts(a, { what: 'group', chat_id: S.chatId }, 'Save the members of this group as contacts campaigns can reach? They are tagged with the group\'s name; people who replied STOP stay opted out.'); return;
        case 'save-chat': saveContacts(a, { what: 'chat', chat_id: S.chatId }, 'Save this number as a contact campaigns can reach?'); return;
        case 'members-refresh': loadMembers(true); return;
        case 'retry': boot(true); return;
        case 'offline': showApp(true); loadChats(false); showNote('WhatsApp is not connected. You are reading saved chats; replies cannot be sent until it is back.'); return;
        case 'restart': instance(a, 'restart'); return;
        case 'takeover': instance(a, 'takeover'); return;
        case 'logout': SL.ask('Unlink the company WhatsApp phone from this instance? Nothing is sent or received until a phone is linked again.', 'Unlink', function () { instance(a, 'logout'); }); return;
        case 'relink': $('ww_dlg_conn').hidden = true; connScreen({ state: 'qr', configured: true }); return;
        case 'webhook': a.classList.add('loading'); post('webhook_setup').then(function (j) { a.classList.remove('loading'); if (!j.ok) fail(j); else { SL.toast(j.message); openConnection(); } }); return;
      }
    }
    var q = e.target.closest('[data-ww-quick]');
    if (q) { var r = S.quick.rows[+q.getAttribute('data-ww-quick')]; if (r) insertText(fill(r.body), false); closeQuick(); return; }
    var tn = e.target.closest('[data-ww-tone]');
    if (tn) { askKing('', tn.getAttribute('data-ww-tone')); return; }
    var x = e.target.closest('[data-ww-ask],[data-ww-ans],[data-ww-draft],[data-ww-mode],[data-ww-link]');
    if (x) {
      if (x.hasAttribute('data-ww-ask')) askKing(x.getAttribute('data-ww-ask'));
      else if (x.hasAttribute('data-ww-ans')) useAnswer(x);
      else if (x.hasAttribute('data-ww-draft')) decide(x, x.getAttribute('data-ww-draft'));
      else if (x.hasAttribute('data-ww-mode')) setMode(x);
      else linkCustomer(x);
      return;
    }
    var op = e.target.closest('[data-ww-op]');
    if (op && !op.disabled) {
      op.classList.add('loading'); op.disabled = true;
      post('chat_update', { chat_id: S.chatId, op: op.getAttribute('data-ww-op') }).then(function (j) {
        op.classList.remove('loading'); op.disabled = false;
        if (!j.ok) { fail(j); return; }
        SL.toast({ assign_me: 'Assigned to you.', unassign: 'Unassigned.', close: 'Chat closed.', reopen: 'Chat reopened.', bot_on: KING + ' answers this chat now.', bot_off: 'You answer this chat now.' }[op.getAttribute('data-ww-op')] || 'Saved.');
        S.lsig = ''; openChat(S.chatId);
      });
      return;
    }
    var ut = e.target.closest('[data-ww-untag]');
    if (ut) { var tags = (S.chat.tags || []).filter(function (t) { return t !== ut.getAttribute('data-ww-untag'); }); saveTags(tags); return; }
    var dl = e.target.closest('[data-ww-dl]');
    if (dl) { exportFile(dl); return; }
    // outside clicks close the pop-ups
    var quick = $('ww_quick');
    if (quick && !quick.hidden && !e.target.closest('#ww_quick') && !e.target.closest('[data-ww="quick"]')) closeQuick();
  });
  document.addEventListener('keydown', function (e) {
    if (e.key !== 'Escape') return;
    var q = $('ww_quick'), k = $('ww_king');
    if (q && !q.hidden) { closeQuick(); var b = root.querySelector('[data-ww="quick"]'); if (b) b.focus(); }
    else if (k && !k.hidden) { closeKing(); }
    else if (isOverlay() && !panel.hidden && !document.querySelector('.sl-dialog:not([hidden])')) togglePanel(false);
  });
  document.addEventListener('submit', function (e) {
    if (e.target.id === 'ww_tagf') {
      e.preventDefault();
      var inp = e.target.querySelector('input'), v = inp.value.trim();
      if (!v) { inp.focus(); return; }
      saveTags((S.chat.tags || []).concat([v]));
    }
    if (e.target.id === 'ww_askf') {
      e.preventDefault();
      var ai = e.target.querySelector('input'), aq = ai.value.trim();
      if (aq && !S.asking[S.chatId]) { ai.value = ''; askKing(aq); }
    }
    if (e.target.id === 'ww_modes_form') {
      e.preventDefault();
      var mf = e.target, sb = mf.querySelector('[type="submit"]');
      if (!sb) return;
      sb.disabled = true;
      post('desk_save', { mode: mf.mode.value, auto_ok: mf.auto_ok.checked ? '1' : '0', tickets: mf.tickets.checked ? '1' : '0' }).then(function (j) {
        sb.disabled = false;
        if (!j.ok) { fail(j); return; }
        DESK.mode = j.mode; mf.auto_ok.checked = j.auto_ok; drawModeAll();
        $('ww_dlg_modes').hidden = true; SL.toast(j.message); S.lsig = '';
      });
    }
    if (e.target.id === 'ww_ticket_form') {
      e.preventDefault();
      var f = e.target, btn = f.querySelector('[type="submit"]');
      if (!f.subject.value.trim()) { f.subject.focus(); f.subject.setAttribute('aria-invalid', 'true'); return; }
      btn.disabled = true; btn.classList.add('loading');
      post('ticket', { chat_id: S.chatId, subject: f.subject.value, priority: f.priority.value, note: f.note.value }).then(function (j) {
        btn.disabled = false; btn.classList.remove('loading');
        if (!j.ok) { fail(j, 'The ticket could not be opened.'); return; }
        $('ww_dlg_ticket').hidden = true; f.reset(); S.ticketFor = '';
        SL.toast(j.message || 'Ticket opened.');
        if (S.chatId) openChat(S.chatId);
        showNote('Ticket <a href="' + esc(j.url) + '">' + esc(j.ref) + '</a> opened from this chat.');
      });
    }
  });
  function saveTags(tags) {
    post('tags', { chat_id: S.chatId, tags: tags.join(',') }).then(function (j) {
      if (!j.ok) { fail(j); return; }
      S.chat.tags = j.tags; S.lsig = ''; drawPanel();
      var inp = document.querySelector('#ww_tagf input'); if (inp) inp.focus();
    });
  }
  function openTicket() {
    var f = $('ww_ticket_form'), c = S.chat || {};
    $('ww_ticket_who').textContent = 'From the WhatsApp chat with ' + (S.customer ? S.customer.name + ' (' + plus(c.phone) + ')' : (c.name || plus(c.phone))) + '.';
    if (S.ticketFor !== S.chatId) {
      // Another chat than last time: start from a clean form for this one.
      f.reset(); f.subject.removeAttribute('aria-invalid');
      var lastIn = (S.messages || []).filter(function (m) { return !m.me && m.body; }).pop();
      f.subject.value = lastIn ? 'WhatsApp: ' + lastIn.body.slice(0, 80) : 'WhatsApp conversation';
      S.ticketFor = S.chatId;
    }
    $('ww_dlg_ticket').hidden = false;
  }
  function instance(btn, op) {
    btn.classList.add('loading'); btn.disabled = true;
    post('instance', { op: op }).then(function (j) {
      btn.classList.remove('loading'); btn.disabled = false;
      if (!j.ok) { fail(j); return; }
      SL.toast(j.message || 'Done.');
      $('ww_dlg_conn').hidden = true;
      if (op === 'logout') { S.me = null; connScreen({ state: 'qr', configured: true }); }
      else setTimeout(function () { boot(true); }, op === 'restart' ? 3000 : 500);
    });
  }
  function saveContacts(btn, data, question) {
    SL.ask(question, 'Save').then(function (yes) { if (!yes) return;
      btn.classList.add('loading'); btn.disabled = true;
      post('save_contacts', data).then(function (j) {
        btn.classList.remove('loading'); btn.disabled = false;
        if (!j.ok) { fail(j); return; }
        SL.toast(j.message || 'Saved.');
        if (data.what === 'group') loadMembers(false);
        if (data.what === 'contacts') openContacts();
      });
    });
  }
  function saveQuick(btn) {
    var rows = Array.prototype.map.call($('ww_qr_rows').querySelectorAll('.ww-qr-row'), function (r) {
      return { title: r.querySelector('input').value.trim(), body: r.querySelector('textarea').value.trim() };
    }).filter(function (r) { return r.title || r.body; });
    var bad = rows.filter(function (r) { return !r.title || !r.body; });
    if (bad.length) { SL.toast('Every quick reply needs a title and a message.', true); return; }
    btn.classList.add('loading');
    post('quick_replies_save', { rows: JSON.stringify(rows) }).then(function (j) {
      btn.classList.remove('loading');
      if (!j.ok) { fail(j); return; }
      S.quick = { rows: j.rows, can_edit: true };
      $('ww_dlg_qr').hidden = true;
      SL.toast(j.message || 'Saved.');
    });
  }

  function resetQuick(btn) {
    SL.ask('Bring back the built-in quick replies? Replies you added are replaced.', 'Bring back').then(function (yes) { if (!yes) return;
      btn.classList.add('loading');
      post('quick_replies_reset').then(function (j) {
        btn.classList.remove('loading');
        if (!j.ok) { fail(j); return; }
        S.quick = { rows: j.rows, vars: j.vars || {}, can_edit: true };
        $('ww_dlg_qr').hidden = true; closeQuick();
        SL.toast(j.message || 'Restored.');
      });
    });
  }
  /* Exports are a POST with the CSRF token (they are recorded); the file comes back as a download. */
  function exportFile(btn) {
    if (btn.classList.contains('loading')) return;
    var what = btn.getAttribute('data-ww-dl'), fmt = btn.getAttribute('data-format') || 'csv';
    var m = document.querySelector('meta[name="csrf-token"]'), pm = document.querySelector('meta[name="csrf-param"]');
    var body = new URLSearchParams({ action: 'export', what: what, format: fmt });
    if (what === 'group') body.append('chat_id', S.chatId);
    body.append(pm ? pm.content : 'csrf_token', m ? m.content : '');
    btn.classList.add('loading');
    SL.toast('Preparing the file… The export is recorded.');
    fetch(AJAX + '?action=export', { method: 'POST', body: body, credentials: 'same-origin', headers: { 'X-CSRF-Token': m ? m.content : '', 'X-Requested-With': 'XMLHttpRequest' } })
      .then(function (r) {
        var type = r.headers.get('Content-Type') || '';
        if (!r.ok || /json/i.test(type)) return r.json().catch(function () { return {}; }).then(function (j) { throw new Error(j.error || 'The export could not be made.'); });
        var cd = r.headers.get('Content-Disposition') || '', name = (cd.match(/filename="?([^";]+)"?/) || [])[1] || ('whatsapp-' + what + '.' + fmt);
        return r.blob().then(function (b) {
          var u = URL.createObjectURL(b), a = document.createElement('a');
          a.href = u; a.download = name; document.body.appendChild(a); a.click(); a.remove();
          setTimeout(function () { URL.revokeObjectURL(u); }, 4000);
          SL.toast('Downloaded ' + name + '.');
        });
      })
      .catch(function (e) { SL.toast(e.message || 'The export could not be made.', true); })
      .then(function () { btn.classList.remove('loading'); });
  }

  /* ---------- start ---------- */
  drawModeAll();
  conn.hidden = false;
  boot(false);
})();
