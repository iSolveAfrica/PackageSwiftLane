/* Add / edit recipient on a phone (views/sl/phone/RecipientForm.staff.php): address rows, country > region > city, errors at the
   field, and a post in which no address can get lost (see the note in the template). */
(function () {
  'use strict';
  var f = document.getElementById('rf-form');
  if (!f || f.slRf) return;
  f.slRf = 1;
  var SL = window.SL, edit = f.getAttribute('data-edit') === '1', box = f.querySelector('[data-addr-list]'), tpl = box.querySelector('template[data-rf-tpl]'), next = 1, busy = false;
  var PARTS = ['address', 'country', 'state', 'city', 'postal'];
  function rows() { return Array.prototype.slice.call(box.querySelectorAll('[data-addr-row]')); }
  function part(row, k) { return row.querySelector('[data-rf="' + k + '"]'); }
  function field(n) { return f.querySelector('[name="' + n + '"]'); }
  function saved(row) { return row.getAttribute('data-key').charAt(0) === 's'; }
  function touched(row) { return PARTS.some(function (k) { var e = part(row, k); return e.value.trim() !== (e.getAttribute('data-was') || '').trim(); }); }

  /* ---- errors at the field ---- */
  function clear(el) {
    var w = el.closest('.mx-f'); if (!w) return;
    w.querySelectorAll('.sl-err,.rf-again').forEach(function (x) { x.remove(); });
    el.removeAttribute('aria-invalid'); el.removeAttribute('aria-describedby');
  }
  function fail(el, text) {
    clear(el);
    var s = document.createElement('span'); s.className = 'sl-err'; s.id = el.id + '-err'; s.textContent = text;
    el.setAttribute('aria-invalid', 'true'); el.setAttribute('aria-describedby', s.id); el.insertAdjacentElement('afterend', s);
    return el;
  }
  f.addEventListener('input', function (e) { if (e.target.getAttribute('aria-invalid')) clear(e.target); });

  /* ---- lists of regions and cities ---- */
  function options(sel, list) {
    sel.innerHTML = '';
    [{ id: '', text: 'Not chosen' }].concat(list).forEach(function (x) { var o = document.createElement('option'); o.value = x.id; o.textContent = x.text; sel.appendChild(o); });
  }
  function load(sel, url, want) {
    var no = sel.rfNo = (sel.rfNo || 0) + 1;
    clear(sel); options(sel, []); sel.rfFailed = false;
    if (!url) { sel.rfWait = null; sel.removeAttribute('aria-busy'); return Promise.resolve(); }
    sel.setAttribute('aria-busy', 'true'); sel.options[0].textContent = 'Loading…';
    sel.rfWait = fetch(url, { credentials: 'same-origin' }).then(function (r) { if (!r.ok) throw new Error(); return r.json(); }).then(function (list) {
      if (no !== sel.rfNo) return;
      options(sel, list || []);
      if (want) sel.value = want;
      if (sel.selectedIndex < 0) sel.value = '';
    }).catch(function () {
      if (no !== sel.rfNo) return;
      options(sel, []); sel.rfFailed = true; fail(sel, 'This list did not load.');
      var b = document.createElement('button'); b.type = 'button'; b.className = 'rf-again'; b.textContent = 'Load it again';
      b.addEventListener('click', function () { load(sel, url, want).then(function () { sel.focus(); }); });
      sel.closest('.mx-f').appendChild(b);
    }).then(function () { if (no === sel.rfNo) { sel.removeAttribute('aria-busy'); sel.rfWait = null; } });
    return sel.rfWait;
  }
  function states(row, want) { var v = part(row, 'country').value; return load(part(row, 'state'), v ? 'ajax/select2_states.php?id=' + encodeURIComponent(v) : '', want); }
  function cities(row, want) { var v = part(row, 'state').value; return load(part(row, 'city'), v ? 'ajax/select2_cities.php?id=' + encodeURIComponent(v) : '', want); }
  f.addEventListener('change', function (e) {
    var row = e.target.closest('[data-addr-row]'), k = e.target.getAttribute('data-rf');
    if (e.target.getAttribute('aria-invalid') && !e.target.rfFailed) clear(e.target);
    if (!row) return;
    if (k === 'country') { states(row); cities(row); } else if (k === 'state') cities(row);
  });

  /* ---- rows ---- */
  function empty() { box.querySelector('[data-addr-empty]').hidden = rows().length > 0; }
  function add(key) {
    if (!key) { while (box.querySelector('[data-key="n' + next + '"]')) next++; key = 'n' + next++; }
    var d = document.createElement('div'); d.innerHTML = tpl.innerHTML.replace(/KEY/g, key).trim();
    var row = d.firstElementChild; box.insertBefore(row, box.querySelector('[data-addr-empty]')); empty();
    return row;
  }
  f.addEventListener('click', function (e) {
    if (e.target.closest('[data-rf-add]')) { var a = part(add(), 'address'); a.focus(); a.closest('[data-addr-row]').scrollIntoView({ block: 'nearest' }); return; }
    var rm = e.target.closest('[data-rf-remove]');
    if (rm) { rm.closest('[data-addr-row]').remove(); empty(); box.querySelector('[data-rf-add]').focus(); }
  });

  /* a kept draft (discard.js) can hold new addresses and choices from lists that are not loaded yet: bring those back too */
  document.addEventListener('click', function (e) {
    if (!e.target.closest || !e.target.closest('[data-dc-back]')) return;
    var me = document.querySelector('[data-draft-user]'), pre = 'sl.draft.' + (me ? me.getAttribute('data-draft-user') : '') + '.', here = location.pathname.split('/').pop(), id = new URLSearchParams(location.search).get('recipient'), v = null;
    try {
      Object.keys(localStorage).forEach(function (k) {
        if (k.indexOf(pre) !== 0 || !/#rf-form$/.test(k)) return;
        var d = JSON.parse(localStorage.getItem(k)), p = String(d && d.page || '').split('?');
        if (p[0] === here && new URLSearchParams(p[1] || '').get('recipient') === id) v = d.v;
      });
    } catch (x) {}
    if (!v) return;
    var by = {};
    Object.keys(v).forEach(function (k) { var m = /^(address|country|state|city|postal)\[([sn]\d+)\]$/.exec(k); if (m) (by[m[2]] = by[m[2]] || {})[m[1]] = v[k]; });
    Object.keys(by).forEach(function (key) { if (key.charAt(0) === 'n' && !box.querySelector('[data-key="' + key + '"]')) add(key); });
    setTimeout(function () {
      Object.keys(by).forEach(function (key) {
        var row = box.querySelector('[data-key="' + key + '"]'), w = by[key]; if (!row) return;
        PARTS.forEach(function (k) { if (w[k] === undefined) w[k] = part(row, k).getAttribute('data-was') || ''; });
        part(row, 'address').value = w.address; part(row, 'postal').value = w.postal; part(row, 'country').value = w.country;
        states(row, w.state).then(function () { return cities(row, w.city); });
      });
    }, 0);
  }, true);

  /* ---- save ---- */
  /* length as stored: the endpoints keep the text HTML-encoded */
  function size(t) { return t.replace(/&/g, '&amp;').replace(/[‘’']/g, '&#039;').replace(/["“”]/g, '&quot;').replace(/</g, '&lt;').replace(/>/g, '&gt;').length; }
  function check() {
    var bad = [];
    f.querySelectorAll('[aria-invalid]').forEach(function (e) { if (!e.rfFailed) clear(e); });
    [['fname', 'Enter the first name', 50], ['lname', 'Enter the last name', 50], ['email', 'Enter the e-mail address', 50], ['phone_custom', 'Enter the phone number', 255]].forEach(function (x) {
      var e = field(x[0]), v = e.value.trim();
      if (!v || v === '0') bad.push(fail(e, x[1]));
      else if (x[0] === 'email' && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v)) bad.push(fail(e, 'Enter a valid e-mail address, like name@example.com'));
      else if (size(v) > x[2]) bad.push(fail(e, 'Too long. Use at most ' + x[2] + ' characters.'));
    });
    var send = [];
    rows().forEach(function (row) {
      if (!touched(row)) return; /* a saved address nobody changed stays as it is; an empty new one is not an address */
      send.push(row);
      PARTS.forEach(function (k) {
        var e = part(row, k), v = e.value.trim();
        if (e.rfFailed) bad.push(e);
        else if (k === 'address' && !v) bad.push(fail(e, 'Enter the street, building or landmark'));
        else if (k === 'country' && !v) bad.push(fail(e, 'Choose the country'));
        else if ((k === 'address' || k === 'postal') && size(v) > 300) bad.push(fail(e, 'Too long. Use at most 300 characters.'));
      });
    });
    if (!edit && !send.length) { var row = rows()[0] || add(); bad.push(fail(part(row, 'address'), 'Enter the street, building or landmark'), fail(part(row, 'country'), 'Choose the country')); }
    return { bad: bad, rows: send };
  }
  function body(list) {
    var d = new FormData(), v = function (n) { return field(n).value.trim(); };
    if (edit) { d.append('recipient_id', v('recipient_id')); d.append('original_email', f.getAttribute('data-original')); }
    d.append('fname', v('fname')); d.append('lname', v('lname')); d.append('email', v('email')); d.append('phone_custom', v('phone_custom')); d.append('phone', v('phone_custom'));
    d.append('total_address', list.length);
    list.forEach(function (row, i) {
      d.append('address_id[' + i + ']', saved(row) ? row.getAttribute('data-key').slice(1) : '0');
      PARTS.forEach(function (k) { var x = part(row, k).value.trim(); d.append(k + '[' + i + ']', k === 'address' || k === 'postal' ? x : (x || '0')); });
    });
    return d;
  }
  /* tells discard.js how the save went, after its own submit listener */
  function told(j) { setTimeout(function () { f.dispatchEvent(new CustomEvent('sl:done', { detail: j, bubbles: true })); }, 0); }
  function stop(text) { SL.toast(text, true); told({ success: false }); }
  f.addEventListener('submit', function (e) {
    e.preventDefault();
    if (busy) return;
    busy = true;
    var btn = f.querySelector('[type="submit"]'), done = false;
    btn.disabled = true; btn.classList.add('loading'); f.setAttribute('aria-busy', 'true');
    function waits() { return Promise.all(Array.prototype.map.call(box.querySelectorAll('select'), function (s) { return s.rfWait; })); }
    waits().then(function () {
      var c = check();
      if (c.bad.length) { c.bad[0].focus(); c.bad[0].closest('.mx-f').scrollIntoView({ block: 'center' }); stop(c.bad.length === 1 ? 'One field needs attention' : c.bad.length + ' fields need attention'); return; }
      var data = body(c.rows), mail = data.get('email');
      return (edit && mail === f.getAttribute('data-original') ? Promise.resolve({ status: 'success' }) : SL.post('ajax/recipients/' + (edit ? 'recipients_check_email_exist_ajax.php' : 'recipients_check_email_ajax.php'), { email: mail })).then(function (j) {
        if (j.status !== 'success') { var m = field('email'); fail(m, j.message || 'This e-mail belongs to another recipient').focus(); stop(j.message || 'This e-mail belongs to another recipient'); return; }
        return SL.post('ajax/recipients/' + (edit ? 'recipients_edit_ajax.php' : 'recipients_add_ajax.php'), data).then(function (r) {
          if (r.status !== 'success' && r.success !== true) { stop(r.message || 'Not saved. Please check the form.'); return; }
          done = true; told({ success: true }); SL.toast(r.message || 'Saved');
          setTimeout(function () { location.href = f.getAttribute('data-list'); }, 700);
        });
      });
    }).catch(function (x) { stop(x instanceof TypeError ? 'No connection. Nothing was saved.' : x.message || 'Not saved. Please try again.'); })
      .then(function () { busy = done; btn.disabled = done; btn.classList.remove('loading'); f.removeAttribute('aria-busy'); });
  });
  addEventListener('pageshow', function (e) { if (e.persisted) location.reload(); }); /* back after a save: show what is stored now */

  document.addEventListener('sl:done', function (e) {
    var j = e.detail || {};
    if (e.target.matches && e.target.matches('[data-rf-deleted]') && (j.success === true || j.status === 'success')) setTimeout(function () { location.replace(f.getAttribute('data-list')); }, 500);
  });
})();
