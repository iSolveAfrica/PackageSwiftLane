/* Phone screens of messages and automation (views/sl/phone/*). Every write goes to the endpoint the web page uses:
 * templates_ajax (test), push_notifications_ajax (push),
 * comms_ajax (inbox thread / reply / thread_update). Uses SL.post / SL.toast (swiftlane.js). */
(function () {
  'use strict';
  var SL = window.SL || {};
  function $(s, r) { return (r || document).querySelector(s); }
  function $$(s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); }
  function toast(m, bad) { if (SL.toast) SL.toast(m, bad); }
  function okOf(j) { return !!j && (j.success === true || j.ok === true || j.status === 'success'); }
  function msgOf(j, d) { return (j && (j.message || j.error || (j.errors && (Array.isArray(j.errors) ? j.errors : Object.values(j.errors)).join(' ')))) || d; }
  function json(id) { var el = document.getElementById(id); try { return el ? JSON.parse(el.textContent) : {}; } catch (e) { return {}; } }
  function formData(f) { var o = {}; new FormData(f).forEach(function (v, k) { o[k] = v; }); return o; }
  function busy(b, on) { if (!b) return; b.disabled = on; b.classList.toggle('loading', on); if (on) b.setAttribute('aria-busy', 'true'); else b.removeAttribute('aria-busy'); }

  /* ---------- variable chips insert into the message box ---------- */
  document.addEventListener('click', function (e) {
    var v = e.target.closest('[data-pm-var]'); if (!v) return;
    var scope = v.closest('form') || document, box = $('[data-pm-body]', scope) || $('[data-pm-body]');
    if (!box || box.readOnly) return;
    var s = box.selectionStart != null ? box.selectionStart : box.value.length, t = v.getAttribute('data-pm-var');
    box.value = box.value.slice(0, s) + t + box.value.slice(box.selectionEnd != null ? box.selectionEnd : s);
    box.focus(); try { box.setSelectionRange(s + t.length, s + t.length); } catch (err) {}
    box.dispatchEvent(new Event('input', { bubbles: true }));
  });

  /* ---------- "Send me a test": the form's fields plus data-p-* (templates, notification center) ---------- */
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-pm-test]'); if (!b) return;
    var f = b.closest('form'), data = f ? formData(f) : {};
    Array.prototype.forEach.call(b.attributes, function (a) { if (a.name.indexOf('data-p-') === 0) data[a.name.slice(7)] = a.value; });
    busy(b, true);
    SL.post(b.getAttribute('data-pm-test'), data).then(function (j) { toast(msgOf(j, okOf(j) ? 'Test sent' : 'Not sent'), !okOf(j)); })
      .catch(function (err) { toast(err.message || SL.netError, true); }).finally(function () { busy(b, false); });
  });

  /* ---------- live preview of a template ([USERNAME] style fields) ---------- */
  var tplBody = $('[data-pm-fill="tpl"]');
  if (tplBody) {
    var S = json('pm-sample'), pv = $('[data-pm-preview]'), cnt = $('[data-pm-count]');
    var fill = function (t) { return t.replace(/<br\s*\/?>/gi, '\n').replace(/<[^>]+>/g, '').replace(/&nbsp;/g, ' ').replace(/\[USERNAME\]|\[NAME\]/g, S.name || '').replace(/\[FIRST_NAME\]/g, S.first || '').replace(/\[SITE_NAME\]/g, S.site || '').replace(/\[TRACKING_NUMBER\]|\[TRACK\]/g, 'SL-100480').replace(/\[STATUS\]/g, 'Ready for pickup').replace(/\[LOCKER\]/g, S.locker || '').replace(/\[URL_SHIP\]|\[URL\]|\[LINK\]/g, location.origin); };
    tplBody.addEventListener('input', function () {
      if (pv) pv.textContent = fill(tplBody.value);
      var n = tplBody.value.length;
      if (cnt) cnt.textContent = S.sms ? n + ' characters · ' + Math.max(1, Math.ceil(n / 153)) + ' SMS part' + (n > 153 ? 's' : '') : n + ' characters';
    });
  }

  /* ---------- WhatsApp inbox ---------- */
  // Web links carry the conversation in the hash (#f=open&c=12): open it as ?c=12 on the phone.
  if ($('[data-pm-inbox]')) {
    var hm = String(location.hash).match(/[#&]c=(\d+)/);
    if (hm) location.replace(location.pathname + '?c=' + hm[1]);
  }
  var chat = $('[data-pm-thread]');
  if (chat) {
    var tid = chat.getAttribute('data-pm-thread'), AJ = chat.getAttribute('data-pm-ajax');
    chat.scrollTop = chat.scrollHeight;
    if (SL.get) SL.get(AJ, { action: 'thread', id: tid }).catch(function () {}); // marks the conversation read, as the web inbox does
    document.addEventListener('click', function (e) {
      var b = e.target.closest('[data-pm-op]'); if (!b) return;
      if (SL.sheetClose) SL.sheetClose();
      busy(b, true);
      SL.post(AJ + '?action=thread_update', { action: 'thread_update', id: tid, op: b.getAttribute('data-pm-op') }).then(function (j) {
        if (okOf(j)) location.reload(); else { toast(msgOf(j, 'Not saved'), true); busy(b, false); }
      }).catch(function (err) { toast(err.message || SL.netError, true); busy(b, false); });
    });
    var rf = $('form[data-pm-reply]');
    if (rf) {
      var ta = $('textarea', rf), err = document.getElementById('pm-reply-err'), sendB = $('.mx-send', rf);
      ta.addEventListener('input', function () { ta.style.height = 'auto'; ta.style.height = Math.min(120, ta.scrollHeight) + 'px'; });
      rf.addEventListener('submit', function (e) {
        e.preventDefault();
        var text = ta.value; if (!text.trim()) { ta.focus(); return; }
        busy(sendB, true); ta.readOnly = true; if (err) err.hidden = true;
        SL.post(AJ + '?action=reply', { action: 'reply', id: tid, body: text }).then(function (j) {
          if (okOf(j)) { ta.value = ''; toast('Sent'); location.reload(); return; }
          if (err) { err.hidden = false; err.textContent = (j.error || 'Not sent.') + ' Your text is still in the box.'; }
        }).catch(function (x) { if (err) { err.hidden = false; err.textContent = 'Not sent: ' + (x.message || 'the request failed') + '. Your text is still in the box.'; } })
          .finally(function () { busy(sendB, false); ta.readOnly = false; });
      });
    }
  }

  /* ---------- push notifications ---------- */
  var ps = $('form[data-pm-push]');
  if (ps) {
    var PU = ps.getAttribute('data-pm-push'), R = (json('pm-push-data').rates) || {}, typeIn = $('[data-pm-type]', ps), uid = $('[data-pm-uid]', ps);
    var pmsg = $('[name="message"]', ps), psub = $('[name="subject"]', ps);
    var chans = function () { return $$('[data-pm-pch]', ps).filter(function (b) { return b.getAttribute('aria-pressed') === 'true'; }).map(function (b) { return b.getAttribute('data-pm-pch'); }); };
    var pbase = function () { return { notification_type: typeIn.value, user_id: uid.value, consolidation_id: $('[name="consolidation_id"]', ps).value, channels: chans().join(','), subject: psub.value, message: pmsg.value, media_file: '' }; };
    var pview = function () {
      $('[data-pm-pv-s]', ps).textContent = psub.value || 'Title';
      $('[data-pm-preview]', ps).textContent = pmsg.value || 'Your message appears here.';
      $$('[data-pm-show]', ps).forEach(function (x) { x.hidden = x.getAttribute('data-pm-show') !== typeIn.value; });
      if (typeIn.value !== 'single_user') $('[data-pm-sug]', ps).innerHTML = '';
    };
    var pet, pest = function () {
      clearTimeout(pet);
      pet = setTimeout(function () {
        var p = pbase(); p.action = 'estimate';
        SL.post(PU, p).then(function (j) {
          var a = j.audience || { total: 0, with_phone: 0, with_email: 0 }, c = chans(), cost = 0;
          var parts = R.sms_per_part ? Math.max(1, Math.ceil(pmsg.value.length / 153)) : 1;
          if (c.indexOf('whatsapp') >= 0) cost += a.with_phone * R.whatsapp;
          if (c.indexOf('sms') >= 0) cost += a.with_phone * R.sms * parts;
          if (c.indexOf('email') >= 0) cost += a.with_email * R.email;
          $('[data-pm-reach]', ps).textContent = a.total + ' · ' + a.with_phone + ' by phone · ' + a.with_email + ' by email';
          $('[data-pm-cost]', ps).textContent = R.available ? 'About ' + R.currency + ' ' + cost.toFixed(2) : 'No prices set in Message costs';
          $('[data-pm-send]', ps).textContent = 'Send push to ' + a.total;
        });
      }, 250);
    };
    $$('[data-pm-pch]', ps).forEach(function (b) { b.addEventListener('click', function () { b.setAttribute('aria-pressed', String(b.getAttribute('aria-pressed') !== 'true')); pest(); }); });
    $('[data-pm-aud]', ps).addEventListener('change', function () { typeIn.value = this.value; pview(); pest(); });
    $('[name="consolidation_id"]', ps).addEventListener('change', pest);
    [pmsg, psub].forEach(function (x) { x.addEventListener('input', function () { pview(); if (x === pmsg) pest(); }); });
    var pq = $('[data-pm-q]', ps), sug = $('[data-pm-sug]', ps), qt;
    pq.addEventListener('input', function () {
      var q = pq.value; uid.value = 0; clearTimeout(qt);
      qt = setTimeout(function () {
        SL.post('ajax/sl/compose_ajax.php', { op: 'search', q: q }).then(function (j) {
          sug.innerHTML = '';
          (j.items || []).forEach(function (it) {
            var b = document.createElement('button'); b.type = 'button'; b.textContent = it.name;
            var s = document.createElement('small'); s.textContent = it.sub || ''; b.appendChild(s);
            b.addEventListener('click', function () { uid.value = it.id; pq.value = it.name; sug.innerHTML = ''; pest(); });
            sug.appendChild(b);
          });
        });
      }, 200);
    });
    ps.addEventListener('submit', function (e) {
      e.preventDefault();
      if (!chans().length) { toast('Pick at least one channel', true); return; }
      if (!psub.value.trim() || !pmsg.value.trim()) { toast('Write a title and a message first', true); (psub.value.trim() ? pmsg : psub).focus(); return; }
      if (!ps._go && SL.ask) { SL.ask('Send this message now? It goes to ' + ($('[data-pm-reach]', ps).textContent.split(' ')[0] || 'every') + ' customers and cannot be taken back.', 'Send it', function () { ps._go = true; if (ps.requestSubmit) ps.requestSubmit(); }, true); return; }
      ps._go = false;
      var btn = $('[data-pm-send]', ps), prog = $('[data-pm-prog]', ps), t = { s: 0, k: 0, f: 0, n: 0 };
      busy(btn, true); prog.hidden = false; prog.textContent = 'Sending…';
      (function step(after, batch) {
        var p = pbase(); p.after_id = after; p.batch_id = batch || '';
        SL.post(PU, p).then(function (j) {
          if (!okOf(j)) { toast(msgOf(j, 'Not sent'), true); busy(btn, false); return; }
          var s = j.summary;
          ['whatsapp', 'email', 'sms'].forEach(function (c) { t.s += s[c].sent; t.k += s[c].skipped; t.f += s[c].failed; });
          t.n += s.recipients;
          prog.textContent = t.n + ' / ' + s.total + ' recipients · ' + t.s + ' sent · ' + t.k + ' skipped · ' + t.f + ' failed';
          if (s.done) { busy(btn, false); toast('Push finished: ' + t.s + ' delivered, ' + t.f + ' failed'); } else step(s.next_after_id, s.batch_id);
        }).catch(function (err) { toast((err && err.message) || SL.netError, true); busy(btn, false); });
      })(0, '');
    });
    pview(); pest();
  }
})();
