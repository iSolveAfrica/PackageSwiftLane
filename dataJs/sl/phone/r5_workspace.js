/* A customer's account details for staff on a phone (views/sl/phone/CustomerWorkspace.staff.php): fills the shared contact and
   destination sheets from the tapped row, shows errors at the field, and the import preview. Saving itself is the app's own
   data-sl-form / data-sl-action (assets/swiftlane/swiftlane.js), as on the web page. */
(function () {
  'use strict';
  var page = document.getElementById('cw-page');
  if (!page) return;
  var $ = function (id) { return document.getElementById(id); };
  function q(box, s) { return box.querySelector(s); }
  function fid(f) { return f && f.getAttribute ? f.getAttribute('id') : ''; } /* form.id is the field named "id" in these forms */
  function bytes(t) { return new TextEncoder().encode(t).length; } /* the server counts bytes, not letters */

  /* ---- errors at the field ---- */
  function wrap(el) { return el.closest('.mx-f') || el.parentNode; }
  function clear(el) {
    q(wrap(el), '.sl-err') && q(wrap(el), '.sl-err').remove();
    el.removeAttribute('aria-invalid'); el.removeAttribute('aria-describedby');
  }
  function fail(el, text) {
    clear(el);
    var s = document.createElement('span'); s.className = 'sl-err'; s.id = 'cw-e-' + fid(el.form) + '-' + el.name.replace(/\W/g, ''); s.textContent = text; s.setAttribute('role', 'alert');
    el.setAttribute('aria-invalid', 'true'); el.setAttribute('aria-describedby', s.id); wrap(el).appendChild(s);
    return el;
  }
  function calm(f) {
    f.querySelectorAll('[aria-invalid]').forEach(clear);
    var b = f.closest('.v2-sheet') || f; b.querySelectorAll('.cw-fail').forEach(function (x) { x.remove(); });
  }
  function go(el) { el.focus({ preventScroll: true }); wrap(el).scrollIntoView({ block: 'center' }); }
  function field(f, n) { var e = f.elements[n]; return e && !e.tagName ? e[0] : e; }

  var RULES = {
    'cw-account': { company: [190, ''] },
    'cw-cform': { first_name: [100, 'Enter the first name'], last_name: [100, 'Enter the last name'], email: [190, 'Enter the e-mail address'], phone: [30, ''], position: [100, ''] },
    'cw-pform': { label: [80, 'Enter a label, for example Home'] },
    'cw-nform': { request_id: [20, 'Choose a destination'], label: [80, 'Enter a label, for example Home'] },
    'cw-gform': { name: [80, 'Enter the group name'] },
    'cw-iform': { csv: [0, 'Choose a CSV file'] },
    'cw-aform': { confirmation: [10, 'Type IMPORT'] }
  };
  function check(f) {
    var bad = [], r = RULES[fid(f)];
    Object.keys(r).forEach(function (n) {
      var e = field(f, n), v = e.value.trim();
      if (e.type === 'file') { if (!e.files.length) bad.push(fail(e, r[n][1])); else if (e.files[0].size > 524288) bad.push(fail(e, 'This file is larger than 512 KB. Choose a smaller one.')); return; }
      if (!v) { if (r[n][1]) bad.push(fail(e, r[n][1])); }
      else if (bytes(e.value) > r[n][0]) bad.push(fail(e, 'Too long. Shorten this.'));
      else if (n === 'email' && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v)) bad.push(fail(e, 'Enter a valid e-mail address, like name@example.com'));
      else if (n === 'phone' && !/^\+?[0-9 ()-]{7,30}$/.test(v)) bad.push(fail(e, 'Enter a valid phone number, like +233 20 000 0000'));
      else if (n === 'confirmation' && v !== 'IMPORT') bad.push(fail(e, 'Type IMPORT in capital letters'));
    });
    if (fid(f) === 'cw-account' && f.elements.account_type.value === 'business' && !f.elements.company.value.trim()) bad.push(fail(f.elements.company, 'Enter the company name for a business account'));
    return bad;
  }
  /* what the server refused, placed at the field it is about */
  function place(f, msg) {
    var map = [
      [/^(?:Enter|Invalid) (first_name|last_name|email|phone|position|company|label|name|purpose|confirmation)$/, null],
      [/company name/i, 'company'], [/billing|shipment access|portal resources/i, 'resources[]'], [/email|owner|already exists/i, 'email'], [/phone/i, 'phone'],
      [/verified delivery/i, 'request_id'], [/IMPORT/, 'confirmation'], [/./, 'csv']
    ];
    for (var i = 0; i < map.length; i++) {
      var m = map[i][0].exec(msg); if (!m) continue;
      var e = field(f, map[i][1] || m[1]); if (!e || e.type === 'hidden') continue;
      return fail(e, /already exists/.test(msg) && fid(f) === 'cw-cform' ? 'This customer already has a contact with that e-mail.' : msg);
    }
    return null;
  }
  function refuse(box, msg) {
    var d = document.createElement('div'); d.className = 'mx-ban bad cw-fail'; d.setAttribute('role', 'alert');
    d.innerHTML = '<i class="ic ic-sm i-alert" aria-hidden="true"></i><span></span>'; d.lastChild.textContent = msg;
    if (/refresh|changed|unavailable/i.test(msg)) { var b = document.createElement('button'); b.type = 'button'; b.textContent = 'Load the latest'; b.addEventListener('click', function () { location.reload(); }); d.appendChild(b); }
    box.insertBefore(d, box.firstChild); d.scrollIntoView({ block: 'nearest' });
  }
  document.addEventListener('submit', function (e) {
    var f = e.target; if (!RULES[fid(f)]) return;
    calm(f);
    var bad = check(f); if (!bad.length) return;
    e.preventDefault(); e.stopImmediatePropagation(); go(bad[0]); /* no toast: it would cover the error text in a short sheet */
  }, true);
  document.addEventListener('input', function (e) { if (e.target.form && RULES[fid(e.target.form)] && e.target.getAttribute('aria-invalid')) clear(e.target); });
  document.addEventListener('change', function (e) {
    var t = e.target; if (!t.form || !RULES[fid(t.form)]) return;
    if (t.name === 'resources[]') { var first = field(t.form, 'resources[]'); if (first.getAttribute('aria-invalid')) clear(first); }
    if (t.name === 'account_type') clear(t.form.elements.company);
  });
  document.addEventListener('sl:done', function (e) {
    var j = e.detail || {}, t = e.target; if (j.success === true || j.status === 'success') return;
    var msg = j.message || 'Not saved. Please try again.';
    if (RULES[fid(t)]) {
      if (fid(t) === 'cw-aform' && /preview/i.test(msg) && !/Type IMPORT/.test(msg)) { reset(); go(fail(field($('cw-iform'), 'csv'), msg)); return; }
      var at = place(t, msg); if (at) go(at); else refuse(t, msg);
    } else if (t.hasAttribute && t.hasAttribute('data-cw-go')) { var box = t.closest('.v2-shb'); box.querySelectorAll('.cw-fail').forEach(function (x) { x.remove(); }); refuse(box, msg); }
  });

  /* ---- the shared sheets ---- */
  function title(sheet, text) { q(sheet, '.v2-shh b').textContent = text; sheet.setAttribute('aria-label', text); }
  function pass(sheet, r) { var b = q(sheet, '[data-cw-go]'); b.setAttribute('data-p-id', r.id); b.setAttribute('data-p-version', r.version); b.parentNode.parentNode.querySelectorAll('.cw-fail').forEach(function (x) { x.remove(); }); }
  function line(el, t) { el.textContent = t || ''; el.hidden = !t; }
  var shown = {};
  function contact(row) {
    var raw = row.getAttribute('data-cw-contact'), f = $('cw-cform'), r = JSON.parse(raw), name = ((r.first_name || '') + ' ' + (r.last_name || '')).trim();
    if (shown.contact === raw) return; /* closed by accident and opened again: what was typed is still there */
    shown.contact = raw; calm(f);
    title($('sheet-cw-contact'), r.id ? name : 'Add contact');
    ['id', 'version'].forEach(function (k) { f.elements[k].value = r[k] || 0; });
    ['first_name', 'last_name', 'email', 'phone', 'position'].forEach(function (k) { f.elements[k].value = r[k] || ''; });
    f.querySelectorAll('[name="resources[]"]').forEach(function (c) { c.checked = (r.resources || []).indexOf(c.value) >= 0; });
    line(q(f, '[data-cw-state]'), !r.id ? '' : !r.active ? 'Inactive. This person has no access.' : r.accepted ? 'Access accepted.' : 'Waiting for this person to accept access.');
    q(f, '[data-cw-again]').hidden = !r.accepted;
    var t = q(f, '[data-cw-toggle]'), s = $('sheet-cw-toggle'), b = q(s, '[data-cw-go]');
    t.hidden = !r.id; if (!r.id) return;
    t.textContent = b.textContent = r.active ? 'Revoke access' : 'Reactivate';
    t.classList.toggle('bad', !!r.active); b.classList.toggle('bad', !!r.active);
    title(s, r.active ? 'Revoke this contact’s access?' : 'Reactivate this contact?');
    q(s, '[data-cw-ask]').textContent = r.active ? name + ' becomes inactive and can no longer see anything of this customer. The contact stays on the list.' : name + ' must accept access again before seeing anything.';
    pass(s, r);
  }
  function place_(row) {
    var raw = row.getAttribute('data-cw-place'), f = $('cw-pform'), r = JSON.parse(raw), s = $('sheet-cw-archive');
    if (shown.place === raw) return;
    shown.place = raw; calm(f);
    title($('sheet-cw-place'), r.label);
    ['id', 'version', 'purpose', 'label'].forEach(function (k) { f.elements[k].value = r[k]; });
    f.elements.is_default.checked = !!r.is_default;
    q(f, '[data-cw-purpose]').textContent = r.purpose;
    q(f, '[data-cw-defbox]').hidden = !!r.is_default; q(f, '[data-cw-isdef]').hidden = !r.is_default;
    line(q(f, '[data-cw-addr]'), r.address); line(q(f, '[data-cw-who]'), r.who); line(q(f, '[data-cw-note]'), r.note);
    q(s, '[data-cw-ask]').textContent = '“' + r.label + '” is removed from the saved destinations. Earlier delivery records stay.';
    pass(s, r);
  }
  /* before v2.js opens the sheet */
  document.addEventListener('click', function (e) {
    var c = e.target.closest('[data-cw-contact]'), p = e.target.closest('[data-cw-place]'), k = e.target.closest('#cw-page .mx-k a[href^="#"]');
    if (c) contact(c); else if (p) place_(p);
    else if (k) { e.preventDefault(); var to = document.querySelector(k.getAttribute('href')); if (to) { to.tabIndex = -1; to.focus({ preventScroll: true }); to.scrollIntoView({ block: 'start', behavior: 'smooth' }); } }
  }, true);
  var nf = $('cw-nform');
  if (nf) nf.elements.request_id.addEventListener('change', function () { var o = this.options[this.selectedIndex]; line(q(nf, '[data-cw-full]'), this.value ? o.textContent : ''); });

  /* ---- import: check the file, look at the contacts, then type IMPORT ---- */
  var fi = $('cw-iform'), fa = $('cw-aform'), out = document.querySelector('[data-cw-preview]');
  if (!fi) return;
  function reset() { fa.hidden = true; fa.elements.source_key.value = ''; fa.elements.confirmation.value = ''; calm(fa); out.textContent = ''; }
  fi.elements.csv.addEventListener('change', function () { reset(); clear(this); q(fi, '[data-cw-file]').textContent = this.files.length ? this.files[0].name : 'Choose a file'; });
  fi.addEventListener('sl:done', function (e) {
    var j = e.detail; reset();
    if (!j || !j.success || !Array.isArray(j.preview)) return;
    var n = document.createElement('p'), box = document.createElement('div'), at = 0, more = document.createElement('button');
    n.className = 'mx-note'; n.textContent = (j.preview.length === 1 ? '1 contact is ready.' : j.preview.length + ' contacts are ready.') + ' Nothing is saved yet.';
    box.className = 'cw-pv'; more.type = 'button';
    function add() {
      j.preview.slice(at, at + 25).forEach(function (r) {
        var d = document.createElement('div'), m = document.createElement('span'), b = document.createElement('b'), s = document.createElement('small'), c = document.createElement('small');
        d.className = 'mx-row'; m.className = 'mx-rm'; b.textContent = r.name; s.textContent = r.email; c.textContent = 'Customer #' + r.customer_id; m.append(b, s, c); d.append(m); box.insertBefore(d, more);
      });
      at += 25; more.hidden = at >= j.preview.length; more.textContent = 'Show more (' + (j.preview.length - at) + ' left)';
    }
    box.append(more); more.addEventListener('click', add); add();
    out.append(n, box); fa.elements.source_key.value = j.source_key; fa.hidden = false;
    out.scrollIntoView({ block: 'nearest' });
  });
})();
