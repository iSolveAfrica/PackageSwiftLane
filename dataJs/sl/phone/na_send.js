/* Compose message on a phone (views/sl/phone/CommsSend.php). Same endpoint and fields as the web page: ajax/comms/send_ajax.php. */
(function () {
  'use strict';
  var f = document.getElementById('na-send'), SL = window.SL; if (!f || !SL) return;
  var $ = function (s) { return f.querySelector(s); }, D = JSON.parse(document.getElementById('na-send-data').textContent), U = f.getAttribute('action');
  var ch = f.getAttribute('data-channel'), people = (D.pre || []).slice(), at = '', S = {}, who = '', reach = 0, sampleId = 0, tick = 0;
  var to = $('[data-ns-to]'), box = f.elements.message, subj = f.elements.subject, list = f.elements.list, goB = $('[data-ns-go]'), nameL = $('[data-ns-name]');
  function el(t, c, x) { var n = document.createElement(t); if (c) n.className = c; if (x != null) n.textContent = x; return n; }
  function esc(t) { return String(t).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); }
  function fill(t) { return t.replace(/\{([a-z0-9_]+)\}/gi, function (m, k) { return S[k] != null && S[k] !== '' ? S[k] : m; }); }
  function aud() { return JSON.stringify(to.value.indexOf('c:') === 0 ? { base: 'consolidation', consolidation: to.value.slice(2), customers: 1 } : { base: to.value || 'all', customers: 1 }); }
  function base(action) {
    var b = {}; b[ch] = ch === 'email' ? { subject: subj.value, html: box.value.trim() ? '<div>' + esc(box.value).replace(/\n/g, '<br>') + '</div>' : '' } : { body: box.value };
    return { action: action, mode: to.value ? 'campaign' : (people.length > 1 ? 'several' : 'one'), channels: ch, bodies: JSON.stringify(b), ids: people.map(function (p) { return p.id; }).join(','), list: list.value, audience: aud() };
  }
  function show() {
    var g = !!to.value;
    $('[data-ns-people]').hidden = g; if (nameL) nameL.hidden = !g;
    $('[data-ns-subject]').hidden = ch !== 'email';
    var h = (D.health || {})[ch], w = $('[data-ns-health]'); w.hidden = !h || h.ok; if (h) w.querySelector('span').textContent = 'This channel is not ready: ' + h.state + '. Nothing goes out until it is set up.';
    $('[data-ns-pv]').textContent = (ch === 'email' && subj.value ? fill(subj.value) + '\n\n' : '') + (fill(box.value) || 'Your message shows here.');
    $('[data-ns-for]').textContent = who ? 'Preview for ' + who : 'Preview';
    $('[data-ns-when]').textContent = at ? new Date(at).toLocaleString([], { weekday: 'short', day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' }) : 'Now';
    goB.textContent = !reach ? (at ? 'Schedule' : 'Send') : (at ? 'Schedule for ' : 'Send to ') + (reach === 1 ? '1 customer' : reach + (g || people.length ? ' customers' : ' people'));
    var c = $('[data-ns-cost]'), R = D.rates || {};
    if (c) { var parts = ch === 'sms' && R.sms_per_part ? Math.max(1, Math.ceil(box.value.length / 153)) : 1; c.textContent = R.currency + ' ' + (reach * (R[ch] || 0) * parts).toFixed(2); }
  }
  function chips() {
    var c = $('[data-ns-chips]'); c.textContent = ''; c.hidden = !people.length;
    people.forEach(function (p) { var b = el('button', '', p.name + ' ×'); b.type = 'button'; b.setAttribute('aria-label', 'Remove ' + p.name); b.addEventListener('click', function () { people = people.filter(function (x) { return x !== p; }); chips(); count(); }); c.append(b); });
  }
  var WHY = D.why || {};
  function count() {
    var my = ++tick;
    if (!to.value && !people.length && !list.value.trim()) { reach = 0; $('[data-ns-reach]').textContent = 'Nobody yet'; $('[data-ns-skip]').hidden = true; show(); return; }
    setTimeout(function () {
      if (my !== tick) return;
      SL.post(U, base('reach')).then(function (j) {
        if (my !== tick) return;
        if (!j.ok) { SL.toast(j.message || 'Could not count the people', true); return; }
        var row = j.reach.channels[ch] || {}, sk = [], s0 = (j.sample || [])[0];
        reach = row.ok || 0; $('[data-ns-reach]').textContent = reach + ' of ' + j.reach.total;
        Object.keys(row).forEach(function (k) { if (k !== 'ok' && row[k]) sk.push(row[k] + ' · ' + String(WHY[k] || k.replace(/_/g, ' ')).toLowerCase()); });
        var n = $('[data-ns-skip]'); n.hidden = !sk.length; n.textContent = sk.length ? 'Not included: ' + sk.join(', ') + '.' : '';
        if (s0 && s0.id && s0.id !== sampleId && s0.kind !== 'contact') { sampleId = s0.id; SL.post(U, { action: 'preview_person', id: s0.id }).then(function (r) { if (r.ok) { S = r.sample || {}; who = r.person.name; show(); } }); }
        show();
      }).catch(function () {});
    }, 350);
  }
  f.addEventListener('click', function (e) {
    var b = e.target.closest('[data-ns-ch]'); if (!b) return;
    ch = b.getAttribute('data-ns-ch'); f.querySelectorAll('[data-ns-ch]').forEach(function (x) { x.classList.toggle('on', x === b); x.setAttribute('aria-pressed', String(x === b)); }); count(); show();
  });
  to.addEventListener('change', function () { count(); show(); });
  list.addEventListener('input', count); box.addEventListener('input', show); subj.addEventListener('input', show);
  var q = $('[data-ns-q]'), sug = $('[data-ns-sug]'), qt;
  q.addEventListener('input', function () {
    clearTimeout(qt); qt = setTimeout(function () {
      SL.post(U, { action: 'search', q: q.value }).then(function (j) {
        sug.textContent = '';
        if (q.value.trim().length > 1 && !(j.rows || []).length) sug.append(el('p', 'mx-note', 'No customer matches.'));
        (j.rows || []).forEach(function (r) {
          var b = el('button', '', r.name); b.type = 'button'; b.append(el('small', '', [r.locker, r.phone || r.email].filter(Boolean).join(' · ')));
          b.addEventListener('click', function () { if (!people.some(function (p) { return p.id === r.id; })) people.push(r); q.value = ''; sug.textContent = ''; chips(); count(); });
          sug.append(b);
        });
      }).catch(function () {});
    }, 250);
  });
  var st = $('[data-ns-start]'); if (st) st.addEventListener('change', function () { var x = D.start[st.value]; if (x) { box.value = x.bodies[ch] || x.bodies.whatsapp || x.bodies.sms || ''; show(); } });
  document.addEventListener('click', function (e) {
    if (e.target.id === 'ns-later') { var v = document.getElementById('ns-at').value; if (!v || new Date(v) < new Date()) { SL.toast('Choose a time in the future', true); return; } at = v; SL.sheetClose(); show(); }
    if (e.target.id === 'ns-now') { at = ''; SL.sheetClose(); show(); }
  });
  $('[data-ns-test]').addEventListener('click', function () {
    var b = this, d = base('test'); d.channel = ch; b.disabled = true;
    SL.post(U, d).then(function (j) { SL.toast(j.message || (j.ok ? 'Test sent' : 'Not sent'), !j.ok); }).catch(function (e) { SL.toast(e.message || 'No connection. Try again.', true); }).finally(function () { b.disabled = false; });
  });
  f.addEventListener('submit', function (e) {
    e.preventDefault();
    if (!box.value.trim()) { SL.toast('Write the message first', true); box.focus(); return; }
    if (ch === 'email' && !subj.value.trim()) { SL.toast('An e-mail needs a subject', true); subj.focus(); return; }
    if (to.value && !f.elements.name.value.trim()) { SL.toast('Give the campaign a name', true); f.elements.name.focus(); return; }
    if (!reach) { SL.toast('Nobody can get this message yet', true); return; }
    var app = to.value && f.getAttribute('data-approve');
    SL.ask((at ? 'Schedule this message?' : 'Send this message now?') + ' ' + (reach === 1 ? '1 person gets it' : reach + ' people get it') + (app ? ' after an administrator approves it.' : at ? ' at the time you chose.' : ' and it cannot be taken back.'), at ? 'Schedule it' : 'Send it', function () {
      var d = base(to.value ? 'campaign_submit' : 'send'); if (to.value) d.name = f.elements.name.value; d.when = at ? 'later' : 'now'; d.at = at; goB.disabled = true;
      SL.post(U, d).then(function (j) {
        SL.toast(j.message || (j.ok ? 'Done' : 'Not sent'), !j.ok);
        if (j.ok) setTimeout(function () { location.href = !to.value ? D.outbox : (!j.id ? D.campaign : (j.status === 'pending' ? 'campaigns.php?check=' : 'campaign.php?id=') + encodeURIComponent(j.id)); }, 900); else goB.disabled = false;
      }).catch(function (x) { SL.toast(x.message || 'No connection. Nothing was sent.', true); goB.disabled = false; });
    }, true);
  });
  chips(); show(); count();
})();
