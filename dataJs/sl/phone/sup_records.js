/* Support records (views/sl/phone/SupRecords.php): add a call or a follow-up, mark one done; desk_ajax.php through CS.post. */
(function () {
  'use strict';
  if (!window.CS) return;
  var cur = null, timer;
  function off(e) { SL.toast((e && e.message) || SL.netError, true); }
  document.addEventListener('submit', function (e) {
    var f = e.target.closest('[data-sr-form]'); if (!f) return; e.preventDefault();
    var b = f.querySelector('[type="submit"]'), kind = f.getAttribute('data-sr-form'); b.disabled = true;
    CS.post(CS.desk, kind, new FormData(f)).then(function (j) {
      if (!j.success) { b.disabled = false; SL.toast(j.message, true); return; }
      SL.toast(kind === 'task' ? 'Follow-up saved' : 'Call saved'); setTimeout(function () { location.reload(); }, 500);
    }).catch(function (e) { b.disabled = false; off(e); });
  });
  document.addEventListener('click', function (e) {
    var t = e.target.closest('[data-task]'), s = document.getElementById('sheet-sr-task');
    if (t && s) {
      cur = t; s.querySelector('[data-sr-title]').textContent = t.getAttribute('data-title'); s.querySelector('[data-sr-sub]').textContent = t.getAttribute('data-sub');
      s.querySelector('[data-sr-done]').textContent = t.getAttribute('data-done') === '1' ? 'Not done after all' : 'Mark as done';
      var o = s.querySelector('[data-sr-open]'); o.hidden = !t.getAttribute('data-href'); if (!o.hidden) o.href = t.getAttribute('data-href');
      return;
    }
    var d = e.target.closest('[data-sr-done]');
    if (d && cur) {
      d.disabled = true;
      CS.post(CS.desk, 'task_done', { task_id: cur.getAttribute('data-task'), done: cur.getAttribute('data-done') === '1' ? 0 : 1 }).then(function (j) {
        d.disabled = false; SL.toast(j.success ? 'Saved' : j.message, !j.success); if (j.success) setTimeout(function () { location.reload(); }, 400);
      }).catch(function (e) { d.disabled = false; off(e); });
    }
    var c = e.target.closest('[data-sr-pick]');
    if (c) { var f = c.closest('form'); f.elements.customer_id.value = c.getAttribute('data-sr-pick'); f.elements.contact_name.value = c.getAttribute('data-name'); f.querySelector('[data-sr-found]').hidden = true; }
  });
  document.addEventListener('input', function (e) {
    var q = e.target.closest('[data-sr-cust]'); if (!q) return;
    var f = q.form, box = f.querySelector('[data-sr-found]'), v = q.value.trim(); f.elements.customer_id.value = '';
    clearTimeout(timer); if (v.length < 2) { box.hidden = true; return; }
    timer = setTimeout(function () {
      CS.get(CS.desk, { action: 'customers', q: v }).then(function (j) {
        box.innerHTML = ''; var l = (j.customers || []).slice(0, 5); box.hidden = !l.length;
        l.forEach(function (c) {
          var b = document.createElement('button'); b.type = 'button'; b.className = 'mx-row o-row-btn'; b.setAttribute('data-sr-pick', c.id); b.setAttribute('data-name', c.name);
          b.innerHTML = '<span class="mx-li"><i class="ic i-user" aria-hidden="true"></i></span><span class="mx-rm"><b></b><small></small></span>';
          b.querySelector('b').textContent = c.name; b.querySelector('small').textContent = c.locker || c.email || ''; box.appendChild(b);
        });
      }).catch(function () { box.hidden = true; });
    }, 300);
  });
})();
