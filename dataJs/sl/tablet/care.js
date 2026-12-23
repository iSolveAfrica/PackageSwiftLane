/* Tablet screens of customer care, messages and the team (views/sl/tablet/). Listens on the document, so it keeps working after
   dataJs/sl/tablet/tablet.js changed the list or the detail. Endpoints and field names are those of the phone and web screens. */
(function () {
  'use strict';
  var SL = window.SL || {}, CS = window.CS;
  var $ = function (s, r) { return (r || document).querySelector(s); }, $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
  function toast(m, bad) { SL.toast(m, bad); }
  function again() { return SL.swap(location.href, { stay: true, push: false }); }
  function lost() { toast('Not saved. Check your connection and try again.', true); }
  function busy(b, on) { if (b) { b.disabled = on; b.toggleAttribute('aria-busy', on); } }

  /* ---- support tickets: ajax/support/desk_ajax.php ---- */
  function box() { return $('#tk'); }
  function update(f, b) {
    var k = box(), id = b && b.getAttribute('data-id') || k && k.dataset.id;
    busy(b, true);
    var d = Object.assign({ id: id }, f); if (k && !(b && b.getAttribute('data-id'))) d.version = k.dataset.version;
    return CS.post(CS.desk, 'update', d).then(function (j) {
      if (j.need_resolution) { again().then(function () { SL.sheet('dlgclose'); }); return j; }
      toast(j.success ? 'Saved' : j.message, !j.success); again(); return j;
    }).catch(lost).then(function (j) { busy(b, false); return j; });
  }
  var files = [], ai = 0, drafts = {};
  function store(k, v) { try { if (v === undefined) return JSON.parse(sessionStorage.getItem(k) || 'null'); if (v === null) sessionStorage.removeItem(k); else sessionStorage.setItem(k, JSON.stringify(v)); } catch (e) { return null; } }
  drafts = store('sl.tk.drafts') || {};
  function mode() { var f = $('[data-tk-form]'); return f && f.classList.contains('note') ? 'note' : 'reply'; }
  function setMode(m) {
    var f = $('[data-tk-form]'); if (!f) return; var note = m === 'note', t = f.body, s = $('button[type=submit]', f), to = $('.ca-to', f);
    f.classList.toggle('note', note);
    $$('[data-tk-mode]', f).forEach(function (b) { var on = b.getAttribute('data-tk-mode') === m; b.classList.toggle('on', on); b.setAttribute('aria-pressed', String(on)); });
    t.dataset.phReply = t.dataset.phReply || t.placeholder; t.placeholder = note ? t.dataset.phNote : t.dataset.phReply; t.setAttribute('aria-label', t.placeholder);
    to.dataset.reply = to.dataset.reply || to.textContent; to.textContent = note ? to.dataset.note : to.dataset.reply;
    s.classList.toggle('red', !note); s.classList.toggle('pri', note); $('span', s).textContent = note ? 'Save note' : 'Send';
    var d = $('[data-tk-draft]', f); if (d) d.hidden = note;
  }
  function showFiles() {
    var w = $('[data-tk-files]'); if (!w) return; w.innerHTML = ''; w.hidden = !files.length;
    files.forEach(function (x, i) { var b = document.createElement('button'); b.type = 'button'; b.setAttribute('data-tk-drop', i); b.setAttribute('aria-label', 'Remove ' + x.name); b.appendChild(document.createTextNode(x.name)); var c = document.createElement('i'); c.className = 'ic ic-sm i-x'; c.setAttribute('aria-hidden', 'true'); b.appendChild(c); w.appendChild(b); });
  }
  function restore() {
    var k = box(), f = $('[data-tk-form]'); if (!k || !f) return;
    var v = drafts[k.dataset.id]; if (v && !f.body.value) { f.body.value = v.t; if (v.n && !f.classList.contains('note')) setMode('note'); }
    if (restore.id !== k.dataset.id) { files = []; ai = 0; restore.id = k.dataset.id; } showFiles();
  }
  function keep() { var k = box(), f = $('[data-tk-form]'); if (!k || !f) return; if (f.body.value.trim()) drafts[k.dataset.id] = { t: f.body.value, n: mode() === 'note' }; else delete drafts[k.dataset.id]; store('sl.tk.drafts', drafts); }
  function send(force) {
    var k = box(), f = $('[data-tk-form]'), t = f.body.value.trim(), b = $('button[type=submit]', f), m = mode();
    if (!t) { toast('Write something first', true); f.body.focus(); return; }
    var d = { id: k.dataset.id, mode: m, body: t, last_seen_id: k.dataset.last, client_msg_id: 't' + Date.now(), set_status: '', ai_assisted: ai };
    if (force) d.force = 1; files.forEach(function (x, i) { d['files[' + i + ']'] = x.token; });
    busy(b, true);
    CS.post(CS.desk, 'send', d).then(function (j) {
      if (!j.success && (j.conflict || j.collision)) { SL.ask('Send anyway? ' + j.message, 'Send anyway', function () { send(true); }, true); return; }
      toast(j.success ? (m === 'note' ? 'Note saved' : 'Reply sent') : j.message, !j.success);
      if (j.success) { drafts[d.id] = undefined; store('sl.tk.drafts', drafts); if (box() && box().dataset.id === d.id) { files = []; ai = 0; f.body.value = ''; } again(); }
    }).catch(lost).then(function () { busy(b, false); });
  }
  /* new messages come in while the ticket is open; what you are writing stays */
  var typed = 0;
  function poll() {
    var k = box(); if (!k || document.hidden) return; var id = k.dataset.id;
    CS.get(CS.desk, { action: 'poll', id: id, after: k.dataset.last }).then(function (j) {
      if (!j.success || !(j.messages || []).length || !box() || box().dataset.id !== id) return;
      return fetch(location.href, { credentials: 'same-origin' }).then(function (r) { return r.text(); }).then(function (t) {
        var n = new DOMParser().parseFromString(t, 'text/html').querySelector('#tk'), o = box(); if (!n || !o || o.dataset.id !== n.dataset.id) return;
        o.dataset.last = n.dataset.last; o.dataset.version = n.dataset.version; $('[data-tk-log]', o).innerHTML = $('[data-tk-log]', n).innerHTML;
      });
    }).catch(function () {});
  }
  if (CS && box()) { restore(); setInterval(poll, 12000); }
  document.addEventListener('tb:swap', function () { if (CS) restore(); });

  document.addEventListener('change', function (e) {
    var s = e.target;
    if (s.matches('select[data-tk-field]')) { var f = {}; f[s.getAttribute('data-tk-field')] = s.value; update(f); }
    if (s.matches('[data-tk-file]') && s.files[0]) {
      var fd = new FormData(), name = s.files[0].name; fd.append('action', 'upload'); fd.append('file', s.files[0]); s.value = '';
      SL.post(CS.desk, fd).then(function (j) { if (!j.ok) { toast(j.error || 'The file was not added', true); return; } files.push({ token: j.token, name: j.name || name }); showFiles(); }).catch(lost);
    }
  });
  document.addEventListener('input', function (e) {
    if (!e.target.closest('[data-tk-form]')) return; keep();
    if (Date.now() - typed > 5000 && mode() === 'reply') { typed = Date.now(); CS.post(CS.desk, 'typing', { id: box().dataset.id }).catch(function () {}); }
  });
  document.addEventListener('submit', function (e) {
    var f = e.target;
    if (f.matches('[data-tk-form]')) { e.preventDefault(); send(); }
    if (f.matches('[data-tk-close]')) { e.preventDefault(); update({ status: 'resolved', resolution_code: f.resolution_code.value, resolution_summary: f.resolution_summary.value }).then(function (j) { if (j && j.success) SL.sheetClose(); }); }
  });
  document.addEventListener('click', function (e) {
    var b = e.target.closest('button'); if (!b) return;
    if (b.hasAttribute('data-tk-mode')) { setMode(b.getAttribute('data-tk-mode')); keep(); }
    else if (b.hasAttribute('data-tk-set')) { var f = {}; f[b.getAttribute('data-tk-set')] = b.getAttribute('data-value'); if (b.getAttribute('data-value') === 'open') f.quick = 1; update(f, b); }
    else if (b.hasAttribute('data-tk-drop')) { files.splice(+b.getAttribute('data-tk-drop'), 1); showFiles(); }
    else if (b.hasAttribute('data-tk-canned')) { var t = $('[data-tk-form]').body; t.value = (t.value ? t.value + '\n\n' : '') + b.getAttribute('data-tk-canned'); keep(); setTimeout(function () { t.focus(); }, 280); }
    else if (b.hasAttribute('data-tk-draft')) {
      busy(b, true);
      CS.post(CS.desk, 'ai_draft', { id: box().dataset.id }).then(function (j) { if (!j.success) { toast(j.message, true); return; } var t = $('[data-tk-form]').body; t.value = j.draft || j.text || ''; ai = 1; keep(); t.focus(); toast('Read the draft before you send it'); }).catch(lost).then(function () { busy(b, false); });
    }
  });

  /* ---- WhatsApp: ajax/comms/comms_ajax.php ---- */
  var WA = 'ajax/comms/comms_ajax.php';
  function wa() { return $('#wa'); }
  function waOp(b) {
    busy(b, true);
    SL.post(WA + '?action=thread_update', { action: 'thread_update', id: wa().dataset.id, op: b.getAttribute('data-wa-op') })
      .then(function (j) { toast(j.ok ? 'Saved' : (j.error || 'Not saved'), !j.ok); again(); }).catch(lost).then(function () { busy(b, false); });
  }
  function waRead() { var k = wa(); if (k && k.hasAttribute('data-unread')) { k.removeAttribute('data-unread'); SL.get(WA, { action: 'thread', id: k.dataset.id }).catch(function () {}); } }
  function waPoll() {
    var k = wa(); if (!k || document.hidden) return; var id = k.dataset.id;
    fetch(location.href, { credentials: 'same-origin' }).then(function (r) { return r.text(); }).then(function (t) {
      var p = new DOMParser().parseFromString(t, 'text/html'), n = p.querySelector('#wa'), o = wa(), l = p.querySelector('.rows'), m = $('.rows');
      if (!n || !o || o.dataset.id !== id || n.dataset.id !== id) return;
      if (l && m && l.innerHTML !== m.innerHTML) m.innerHTML = l.innerHTML;
      if (n.dataset.last !== o.dataset.last) { o.dataset.last = n.dataset.last; $('[data-wa-log]', o).innerHTML = $('[data-wa-log]', n).innerHTML; if (n.hasAttribute('data-unread')) o.setAttribute('data-unread', ''); waRead(); }
    }).catch(function () {});
  }
  if (wa()) { waRead(); setInterval(waPoll, 15000); }
  document.addEventListener('tb:swap', waRead);
  document.addEventListener('click', function (e) {
    var b = e.target.closest('button'); if (!b) return;
    if (b.hasAttribute('data-wa-op')) waOp(b);
    if (b.hasAttribute('data-ca-put')) { var t = $('textarea', b.closest('form')); t.value = (t.value ? t.value + '\n' : '') + b.getAttribute('data-ca-put'); t.focus(); }
    if (b.hasAttribute('data-wa-ticket')) { // the customer of the chat is already chosen
      var f = $('form[data-cs-form="create"]'), id = b.getAttribute('data-wa-ticket'); if (!f) return;
      if (id !== '0') { f.customer_id.value = id; $('[data-cs-custq]', f).value = b.getAttribute('data-name'); }
      if (f.channel && $('option[value="whatsapp"]', f.channel)) f.channel.value = 'whatsapp';
    }
  });
  document.addEventListener('submit', function (e) {
    var f = e.target; if (!f.matches('[data-wa-form]')) return; e.preventDefault();
    var t = f.body.value, b = $('button[type=submit]', f); if (!t.trim()) { f.body.focus(); return; }
    busy(b, true);
    SL.post(WA + '?action=reply', { action: 'reply', id: wa().dataset.id, body: t }).then(function (j) {
      toast(j.ok ? 'Sent' : (j.error || 'Not sent') + ' Your text is still in the box.', !j.ok);
      if (j.ok) { f.body.value = ''; again(); }
    }).catch(function () { toast('Not sent. Your text is still in the box.', true); }).then(function () { busy(b, false); });
  });

  /* ---- a search box that filters the rows beside it ---- */
  var sought = '';
  function sift(q) {
    var v = q.value.trim().toLowerCase(), box = q.closest('.v2-shb') || q.closest('.pn'), rows = $$('[data-ca-row]', box), n = 0, no = $('.ca-nomatch', box);
    rows.forEach(function (r) { r.hidden = v !== '' && (r.textContent + ' ' + (r.getAttribute('data-ca-more') || '')).toLowerCase().indexOf(v) < 0; if (!r.hidden) n++; });
    if (!no && rows.length) { no = document.createElement('p'); no.className = 'ca-nomatch'; no.setAttribute('role', 'status'); no.textContent = 'Nothing matches'; ($('.rows', box) || rows[0].parentNode).appendChild(no); }
    if (no) no.hidden = n > 0 || !rows.length;
  }
  document.addEventListener('input', function (e) {
    var q = e.target; if (!q.matches('[data-ca-filter]')) return;
    if (q.closest('[data-tb-part]')) sought = q.value;
    sift(q);
  });
  /* the words stay when another row is chosen */
  document.addEventListener('tb:swap', function () { var q = $('[data-tb-part] [data-ca-filter]'); if (q && sought && !q.value) { q.value = sought; sift(q); } });

  /* ---- team chat: ajax/internal_chat/chat_ajax.php ---- */
  var IC = 'ajax/internal_chat/chat_ajax.php';
  function form(o) { var fd = new FormData(); Object.keys(o).forEach(function (k) { if (Array.isArray(o[k])) o[k].forEach(function (x) { fd.append(k + '[]', x); }); else fd.append(k, o[k]); }); return fd; }
  document.addEventListener('change', function (e) {
    var w = e.target.closest('[data-ch-new]'); if (!w || e.target.type !== 'checkbox') return;
    var on = $$('input[type=checkbox]:checked', w), b = $('[data-ch-go]', w);
    $('[data-ch-title]', w).hidden = on.length < 2; b.disabled = !on.length;
    b.textContent = !on.length ? 'Choose somebody' : (on.length === 1 ? 'Write to ' + on[0].getAttribute('data-name') : 'Make a group of ' + (on.length + 1));
  });
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-ch-go]'); if (!b) return;
    var w = b.closest('[data-ch-new]'), on = $$('input[type=checkbox]:checked', w), t = $('[data-ch-title] input', w).value.trim(), names = on.map(function (x) { return x.getAttribute('data-name'); });
    busy(b, true);
    SL.post(IC, form({ op: 'create', kind: on.length > 1 ? 'group' : 'direct', title: on.length > 1 ? t || names.slice(0, 3).join(', ') + (names.length > 3 ? ' +' + (names.length - 3) : '') : '', members: on.map(function (x) { return x.value; }) }))
      .then(function (j) { if (j.success) location.href = 'internal_chat.php?chat=' + j.chat_id; else { toast(j.message, true); busy(b, false); } }).catch(function () { lost(); busy(b, false); });
  });
  document.addEventListener('mx:switch', function (e) {
    var s = e.target.closest('[data-ch-pref]'); if (!s) return;
    var o = { op: 'prefs_save' }; $$('[data-ch-pref]').forEach(function (x) { o[x.getAttribute('data-ch-pref')] = x.classList.contains('on') ? 1 : 0; });
    function back(m) { s.classList.toggle('on'); s.setAttribute('aria-checked', String(s.classList.contains('on'))); toast(m || 'Not saved', true); }
    SL.post(IC, form(o)).then(function (j) { if (j.success) toast('Saved'); else back(j.message); }).catch(function () { back(); });
  });
  /* a new message is in view: always your own, a colleague's when you were at the end */
  var im = $('[data-ic-messages]'), ip = im && im.closest('[data-ic-thread]'), ie = true;
  if (ip) {
    ip.addEventListener('scroll', function () { ie = ip.scrollTop + ip.clientHeight > ip.scrollHeight - 120; }, { passive: true });
    new MutationObserver(function (l) { if (ie || l.some(function (r) { return Array.prototype.some.call(r.addedNodes, function (n) { return n.classList && n.classList.contains('me') && n === im.lastElementChild; }); })) ip.scrollTop = ip.scrollHeight; }).observe(im, { childList: true });
  }

  /* ---- switches, buttons and forms that post where the page says: data-ca-save, data-ca-post, data-ca-form ---- */
  function good(j) { return !!j && (j.success === true || j.ok === true || j.status === 'success'); }
  function said(j, d) { return (j && (j.message || j.error || (j.errors && [].concat(Object.values(j.errors)).join(' ')))) || d; }
  function fields(b) { var o = {}; Array.prototype.forEach.call(b.attributes, function (a) { if (a.name.indexOf('data-p-') === 0) o[a.name.slice(7)] = a.value; }); return o; }
  document.addEventListener('click', function (e) {
    var b = e.target.closest('button'); if (!b || b.disabled) return;
    if (b.hasAttribute('data-ca-save')) {
      var on = !b.classList.contains('on'), set = function (v) { b.classList.toggle('on', v); b.setAttribute('aria-checked', String(v)); };
      if (b.getAttribute('aria-busy')) return; set(on); b.setAttribute('aria-busy', 'true');
      var sent = fields(b), vals = (b.getAttribute('data-ca-vals') || '1,0').split(',');
      sent[b.getAttribute('data-ca-name') || 'value'] = b.hasAttribute('data-ca-list') ? $$('[data-ca-list].on').map(function (x) { return x.getAttribute('data-ca-list'); }).join(',') : vals[on ? 0 : 1];
      SL.post(b.getAttribute('data-ca-save'), sent).then(function (j) {
        if (!good(j)) { set(!on); toast(said(j, 'Not saved'), true); } else { toast(said(j, 'Saved')); b.dispatchEvent(new CustomEvent('ca:switched', { bubbles: true })); if (b.hasAttribute('data-ca-again')) again(); }
      }).catch(function () { set(!on); lost(); }).then(function () { b.removeAttribute('aria-busy'); });
    } else if (b.hasAttribute('data-ca-post')) {
      busy(b, true);
      SL.post(b.getAttribute('data-ca-post'), fields(b)).then(function (j) {
        toast(said(j, good(j) ? 'Done' : 'Not saved'), !good(j));
        if (good(j)) { SL.sheetClose(); if (b.hasAttribute('data-ca-go')) location.href = b.getAttribute('data-ca-go'); else again(); }
      }).catch(lost).then(function () { busy(b, false); });
    } else if (b.hasAttribute('data-ca-ins')) {
      var t = $('textarea', b.closest('form')), s = t.selectionStart == null ? t.value.length : t.selectionStart, v = b.getAttribute('data-ca-ins');
      t.value = t.value.slice(0, s) + v + t.value.slice(t.selectionEnd == null ? s : t.selectionEnd); t.focus(); t.setSelectionRange(s + v.length, s + v.length); t.dispatchEvent(new Event('input', { bubbles: true }));
    } else if (b.hasAttribute('data-ca-to')) {
      var pick = $('[data-ns-to]'); pick.value = b.getAttribute('data-ca-to'); pick.dispatchEvent(new Event('change', { bubbles: true }));
      $$('[data-ca-to]').forEach(function (x) { x.classList.toggle('on', x === b); x.setAttribute('aria-pressed', String(x === b)); });
    } else if (b.hasAttribute('data-ca-copy')) {
      navigator.clipboard.writeText(b.getAttribute('data-ca-copy')).then(function () { toast('Copied'); }).catch(function () { toast('Could not copy', true); });
    } else if (b.hasAttribute('data-ca-tpl')) {
      var tp = $('[data-ca-tplof="' + b.getAttribute('data-ca-tpl') + '"]'); var fill = $('[data-ca-fill]'), head = $('h2,h3,b', fill.closest('.v2-sheet')); fill.innerHTML = tp.innerHTML; if (head) head.textContent = tp.getAttribute('data-title'); SL.sheet('edit');
    } else if (b.hasAttribute('data-ob-why')) {
      busy(b, true); SL.post('ajax/comms/outbox_ajax.php', { action: 'explain', ref: b.getAttribute('data-p-ref') }).then(function (j) { if (!good(j)) { toast(said(j, 'No answer now'), true); return; } var o = $('[data-ob-out]'); o.textContent = j.text || j.explanation || j.message || ''; o.hidden = false; b.hidden = true; }).catch(lost).then(function () { busy(b, false); });
    } else if (b.hasAttribute('data-ca-test')) {
      var f = b.closest('form'); busy(b, true);
      SL.post(f.getAttribute('action'), { action: 'test_send', key: f.key.value, channel: f.channel.value, body: f.body.value }).then(function (j) { toast(said(j, good(j) ? 'The test is on its way' : 'Not sent'), !good(j)); }).catch(lost).then(function () { busy(b, false); });
    }
  });
  document.addEventListener('submit', function (e) {
    var f = e.target; if (!f.matches('[data-ca-form]')) return; e.preventDefault();
    if (f.hasAttribute('data-ca-busy')) return; f.setAttribute('data-ca-busy', '');
    var b = e.submitter || $('button[type=submit]', f), fd = new FormData(f); if (b && b.name) fd.set(b.name, b.value); busy(b, true);
    SL.post(f.getAttribute('action'), fd).then(function (j) {
      toast(said(j, good(j) ? 'Saved' : 'Not saved'), !good(j));
      if (good(j)) { if (f.closest('.v2-sheet')) SL.sheetClose(); f.dispatchEvent(new CustomEvent('ca:saved', { bubbles: true, detail: j })); if (f.hasAttribute('data-ca-go')) location.href = f.getAttribute('data-ca-go').replace('{id}', j.id || ''); else again(); }
    }).catch(lost).then(function () { busy(b, false); f.removeAttribute('data-ca-busy'); });
  });

  /* the notice shown first counts as read, as if it was opened */
  function read() { var x = $('[data-ca-read]'); if (x && x.offsetParent) { fetch(x.getAttribute('data-ca-read'), { credentials: 'same-origin' }); x.removeAttribute('data-ca-read'); } }
  read(); document.addEventListener('tb:swap', read);
  /* a choice shows the field that goes with it */
  document.addEventListener('change', function (e) { if (e.target.matches('[data-ca-when]')) $$('[data-ca-for]', e.target.form).forEach(function (x) { x.hidden = x.getAttribute('data-ca-for') !== e.target.value; }); });

  /* ---- studio: the label is saved as you change it and drawn again ---- */
  var frame = $('[data-st-frame]'), fitBox = $('[data-st-fit]');
  function fit() {
    if (!fitBox) return; var b = $('.ca-lb', fitBox), sm = b.classList.contains('sm'), w = sm ? 240 : 400, h = sm ? 112 : 600;
    var k = Math.min((fitBox.clientWidth - 44) / w, (fitBox.clientHeight - 80) / h, sm ? 2 : 1.1); b.style.width = w * k + 'px'; b.style.height = h * k + 'px'; frame.style.transform = 'scale(' + k + ')';
  }
  /* the print page is shown without the menu bar it has on a phone, and as white paper in the dark too */
  function paper() { var d = frame && frame.contentDocument; if (!d || !d.head) return; d.documentElement.classList.remove('sl-dark'); if ($('#st-fit', d)) return; var c = d.createElement('style'); c.id = 'st-fit'; c.textContent = '.sl-mobile-nav,.mx-tab,.sl-toast,nav[aria-label="Mobile"],nav[class*="mobile"]{display:none!important}html,body{background:#fff!important}'; d.head.appendChild(c); }
  if (frame) { frame.addEventListener('load', paper); paper(); }
  function redraw() { if (frame) frame.src = frame.src.replace(/&_=\d+/, '') + '&_=' + Date.now(); }
  if (fitBox) { fit(); addEventListener('resize', fit); document.addEventListener('tb:swap', function () { frame = $('[data-st-frame]'); fitBox = $('[data-st-fit]'); fit(); if (frame) frame.addEventListener('load', paper); }); }
  document.addEventListener('ca:switched', function (e) { if (e.target.hasAttribute('data-st-show')) redraw(); });
  document.addEventListener('change', function (e) {
    var t = e.target; if (t.matches('[data-ca-now]')) t.form.submit();
    if (t.matches('[data-st-text]')) SL.post(t.getAttribute('data-st-text'), Object.assign(fields(t), { value: t.value })).then(function (j) { toast(said(j, 'Saved'), !good(j)); }).catch(lost);
  });
  var order = $('[data-st-list]');
  function layout(reset) {
    var hide = {}; if (!reset) $$('[data-k]', order).forEach(function (r) { var k = r.getAttribute('data-k'); if (k !== 'from' && k !== 'cont' && !$('[data-st-block]', r).classList.contains('on')) hide[k] = 1; });
    return SL.post(order.getAttribute('data-st-list'), { group: 'layout', key: 'layout', value: JSON.stringify(reset ? {} : { order: window.SLLayout.order(order), hide: hide }) }).then(function (j) { if (!good(j)) { toast(said(j, 'Not saved'), true); return false; } toast('Saved'); if (reset) location.reload(); else redraw(); return true; }).catch(function () { lost(); return false; });
  }
  if (order) {
    order.addEventListener('lo:change', function () { layout(); });
    order.addEventListener('mx:switch', function (e) {
      var b = e.target, r = b.closest('[data-k]'), k = r.getAttribute('data-k'), on = e.detail.on; r.classList.toggle('off', !on);
      var p = k === 'from' || k === 'cont' ? SL.post(order.getAttribute('data-st-list'), { group: 'big', key: k === 'from' ? 'sender' : 'contents', value: on ? 1 : 0 }).then(function (j) { toast(said(j, 'Saved'), !good(j)); if (good(j)) redraw(); return good(j); }).catch(function () { lost(); return false; }) : layout();
      p.then(function (ok) { if (ok) return; b.classList.toggle('on', !on); b.setAttribute('aria-checked', String(!on)); r.classList.toggle('off', on); });
    });
    order.addEventListener('click', function (e) { var g = e.target.closest('[data-st-mv]'); if (!g) return; var m = $('.nd-mv', g.closest('.nd-lo')), show = m.hidden; $$('.nd-mv', order).forEach(function (x) { x.hidden = true; }); m.hidden = !show; });
  }
  document.addEventListener('click', function (e) { if (e.target.closest('[data-st-reset]')) SL.ask('Put the label back to standard? Every part shows again, in the usual order.', 'Back to standard', function () { layout(true); }, true); });

  /* ---- email: the block you choose opens beside the email, and the email follows while you write ---- */
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-eb-w]'); if (!b) return;
    $$('[data-eb-w]').forEach(function (x) { x.classList.toggle('on', x === b); x.setAttribute('aria-pressed', String(x === b)); }); $('.ca-ev').classList.toggle('nar', b.getAttribute('data-eb-w') === '1');
  });
  var look = $('#na-eb-look');
  if (look) addEventListener('load', function () { var x = JSON.parse(look.textContent); $('[data-eb-frame]').srcdoc = window.SLEmailCanvas.previewHtml(x.design, x.cfg, look.getAttribute('data-subject'), look.getAttribute('data-pre')); });
  if ($('#na-eb-data')) {
    var ebList = $('[data-eb-list]'), ebOne = $('[data-eb-one]'), ebForm = $('#eb-form'), ebSet = $('#eb-st'), at = -1, wait = 0, open = SL.sheet, shut = SL.sheetClose;
    var draw = function () { clearTimeout(wait); wait = setTimeout(function () { $('[data-eb-preview]').click(); $('[data-eb-subject]').textContent = ebSet.elements.subject.value; }, 200); };
    var mark = function () { $$('.na-ebr', ebList).forEach(function (r, i) { r.classList.toggle('on', i === at); }); };
    SL.sheet = function (id) { if (id !== 'eb-edit') return open.apply(SL, arguments); ebOne.hidden = false; var r = $$('.na-ebr', ebList)[at]; $('h2', ebOne).textContent = r ? $('b', r).textContent : 'Block'; ebOne.parentNode.scrollTop = 0; mark(); };
    SL.sheetClose = function () { if ($('.v2-sheet.open,.v2-sheet[open]')) return shut.apply(SL, arguments); };
    document.addEventListener('click', function (e) {
      var r = e.target.closest('.na-ebr'), a = e.target.closest('[data-eb-add]'), rows = $$('.na-ebr', ebList);
      if (r) { var i = rows.indexOf(r), up = e.target.closest('.mx-ib'); if (!up) at = i; else { var to = i + (up === $$('.mx-ib', r)[0] ? -1 : 1); at = at === i ? to : at === to ? i : at; } }
      if (a) { var last = rows[rows.length - 1], foot = last && $('b', last).textContent === 'Footer'; at = foot ? rows.length - 1 : rows.length; }
      if (e.target.closest('#eb-form .mx-btn.sec')) { at = -1; ebOne.hidden = true; }
    }, true);
    ebForm.addEventListener('input', function (e) { if (e.target.type !== 'file') ebForm.requestSubmit(); });
    ebSet.addEventListener('input', draw);
    new MutationObserver(function () { mark(); draw(); }).observe(ebList, { childList: true });
    addEventListener('load', draw);
  }

  /* settings of the files: the framed screen has the tabs of the bar once more */
  var fset = $('.ca-frm iframe[data-tb-name="settings"]');
  function oneBar() { var n = fset.contentDocument && $('nav.mx-seg[aria-label="File sharing"]', fset.contentDocument); if (n) n.hidden = true, n.style.display = 'none'; }
  if (fset) { fset.addEventListener('load', oneBar); oneBar(); }
})();
