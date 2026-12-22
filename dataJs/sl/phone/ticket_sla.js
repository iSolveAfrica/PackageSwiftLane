/* Reply to a ticket (views/sl/phone/TicketSla.php): desk_ajax.php action=send / ai_draft through CS.post. */
(function () {
  'use strict';
  var root = document.getElementById('ts'); if (!root || !window.CS) return;
  var $ = function (i) { return document.getElementById(i); }, id = root.getAttribute('data-id'), last = root.getAttribute('data-last');
  var reply = $('ts-reply'), note = $('ts-note'), ai = 0, force = false, busy = false, cid = '', key = 'sl-ts-' + id;
  // what was typed survives a lost connection or a closed app (this phone, this ticket)
  [reply, note].forEach(function (t) {
    if (!t) return; var k = key + '-' + t.id;
    try { if (!t.value) t.value = sessionStorage.getItem(k) || ''; } catch (e) {}
    t.addEventListener('input', function () { try { sessionStorage.setItem(k, t.value); } catch (e) {} });
  });
  function gone(t) { t.value = ''; try { sessionStorage.removeItem(key + '-' + t.id); } catch (e) {} }
  function send(mode, box, btn) {
    if (busy) return; busy = true; btn.disabled = true; cid = cid || 'ts' + Date.now() + Math.random().toString(36).slice(2, 6);
    var d = { id: id, mode: mode, body: box.value.trim(), last_seen_id: last, client_msg_id: cid, ai_assisted: mode === 'reply' ? ai : 0, set_status: mode === 'reply' ? $('ts-after').value : '' };
    if (force) d.force = 1;
    CS.post(CS.desk, 'send', d).then(function (j) {
      if (j.success) { gone(box); SL.toast(mode === 'note' ? 'Note saved' : 'Reply sent'); setTimeout(function () { if (mode === 'note') location.reload(); else location.href = root.getAttribute('data-back'); }, 500); return; }
      if (j.conflict) { var c = $('ts-clash'); c.hidden = false; c.lastElementChild.textContent = j.message; btn.textContent = 'Send anyway'; force = true; }
      else SL.toast(j.message, true);
      busy = false; btn.disabled = false;
    }).catch(function () { busy = false; btn.disabled = false; SL.toast('No connection. Nothing was sent; your text is kept.', true); });
  }
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-ts-ask],[data-ts-send],[data-ts-note],[data-ts-draft]'); if (!b) return;
    if (b.hasAttribute('data-ts-ask')) {
      if (!reply.value.trim()) { SL.toast('Write your reply first', true); reply.focus(); return; }
      $('ts-prev').textContent = reply.value.trim(); SL.sheet('ts-send', b);
    } else if (b.hasAttribute('data-ts-send')) send('reply', reply, b);
    else if (b.hasAttribute('data-ts-note')) { if (!note.value.trim()) { SL.toast('Write the note first', true); note.focus(); return; } send('note', note, b); }
    else {
      b.disabled = true; b.setAttribute('aria-busy', 'true');
      CS.post(CS.desk, 'ai_draft', { id: id }).then(function (j) {
        if (!j.success) { SL.toast(j.message, true); return; }
        reply.value = j.draft || j.text || ''; reply.dispatchEvent(new Event('input')); reply.focus(); ai = 1; SL.toast('Read the draft before you send it');
      }).catch(function () { SL.toast('No connection. Please try again.', true); }).finally(function () { b.disabled = false; b.removeAttribute('aria-busy'); });
    }
  });
})();
