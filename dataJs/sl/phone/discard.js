/* Unsaved changes on phone forms: a draft is kept on this phone while the person types, and leaving the page (a link, the
   back arrow or the phone's Back) asks first: keep the draft, discard, or go on editing.
   Load it on a page with a form (views/sl/phone/_discard.php). It covers every form in the page's main part that saves
   something; leave one out with data-no-discard. Drafts are per person (data-draft-user) and never hold passwords, codes,
   card or ID numbers, files, or hidden fields. */
(function () {
  'use strict';
  if (window.slDiscard) return; window.slDiscard = 1;
  var app = document.getElementById('sl-app'), main = app && app.querySelector('main.mx-body'); if (!main) return;
  var SL = window.SL || {}, me = document.querySelector('[data-draft-user]'), uid = me ? me.getAttribute('data-draft-user') : '', PRE = 'sl.draft.';
  var SECRET = /pass|pwd|(^|[_\-\[])(otp|pin|cvv|cvc|code|token|secret|csrf|iban)($|[_\-\]])|card|passport|document|ghana|national|id_?(no|num)|account_?(no|num)|bank/i, FINE = /(zip|post|postal|country|phone|area|dial|promo)_?code/i;
  var AGE = 7 * 864e5, busy = false, walked = false, guarded = !!(history.state && history.state.slDraft), out = null, forms = [];
  var backForward = false; try { backForward = (performance.getEntriesByType('navigation')[0] || {}).type === 'back_forward'; } catch (e) {}
  function read(k) { try { return JSON.parse(localStorage.getItem(k) || 'null'); } catch (e) { return null; } }
  function write(k, v) { try { if (v) localStorage.setItem(k, JSON.stringify(v)); else localStorage.removeItem(k); return true; } catch (e) { return false; } }
  function hm(t) { var d = new Date(t); return ('0' + d.getHours()).slice(-2) + ':' + ('0' + d.getMinutes()).slice(-2); }
  function when(t) { var d = new Date(t); return d.toDateString() === new Date().toDateString() ? hm(t) : d.toLocaleDateString(undefined, { day: 'numeric', month: 'short' }) + ', ' + hm(t); }

  /* which page: the script and its own parameters, without messages of the last save */
  function page() {
    var p = location.pathname.split('/').pop() || 'index.php', q = [];
    new URLSearchParams(location.search).forEach(function (v, k) { if (!/^(ok|saved|done|msg|notice|error|err|updated|created|_)$/.test(k)) q.push(k + '=' + v); });
    return p + (q.length ? '?' + q.sort().join('&') : '');
  }
  function fields(f) { return Array.prototype.filter.call(f.elements, function (e) { return e.name && !e.disabled && !/^(submit|button|reset|image|file|fieldset)$/.test(e.type) && e.tagName !== 'BUTTON'; }); }
  /* a hidden field counts only when a visible group of buttons or a switch fills it */
  function picker(e) { return e.id ? app.querySelector('[data-mx-pick="#' + CSS.escape(e.id) + '"],[data-input="#' + CSS.escape(e.id) + '"]') : null; }
  function secret(e) { return e.type === 'password' || /one-time-code|cc-|password/.test(e.autocomplete || '') || (SECRET.test(e.name) && !FINE.test(e.name)); }
  function value(e) { return e.type === 'checkbox' || e.type === 'radio' ? (e.checked ? '1' : '') : (e.multiple ? Array.prototype.filter.call(e.options, function (o) { return o.selected; }).map(function (o) { return o.value; }).join('\u001f') : e.value); }
  function snap(f) {
    var n = {}, o = {};
    fields(f).forEach(function (e) {
      if (e.type === 'hidden' && !picker(e)) return;
      var k = e.name + (e.type === 'radio' ? '=' + e.value : ''); n[k] = (n[k] || 0) + 1; if (n[k] > 1) k += '#' + n[k];
      o[k] = { e: e, v: value(e), s: secret(e) };
    });
    return o;
  }
  function changed(r) { var now = snap(r.f), c = []; Object.keys(now).forEach(function (k) { if (!r.base[k] || r.base[k].v !== now[k].v) c.push(now[k]); }); return c; }
  function label(e) {
    var t = e.getAttribute('aria-label') || '', l = e.labels && e.labels[0], s = l && (l.querySelector('small') || l), g = !t && !s && e.closest('.mx-f'); if (g) s = g.querySelector('small');
    t = (t || (s ? s.textContent : '')).replace(/[*:]|\((optional|required)\)/gi, '').trim().replace(/\s+/g, ' '); return t.length > 32 ? '' : t.toLowerCase();
  }
  function dirty() { return forms.filter(function (r) { return r.touched && !r.sent && changed(r).length; }); }

  function banner(r, html, tone) {
    if (!r.bar) { r.bar = document.createElement('div'); r.bar.setAttribute('role', 'status'); var at = r.f; if (at.contains(main)) at = main.firstElementChild; else while (at.parentElement && at.parentElement !== main) at = at.parentElement; if (at && at.parentElement === main) main.insertBefore(r.bar, at); else main.appendChild(r.bar); }
    r.bar.className = 'mx-ban ' + (tone || 'info'); r.bar.innerHTML = html; r.bar.hidden = !html;
  }
  function keep(r) {
    if (!uid) return false;
    var now = snap(r.f), o = {}, any = false;
    Object.keys(now).forEach(function (k) { var x = now[k]; if (x.s || x.v.length > 4000 || (r.base[k] && r.base[k].v === x.v)) return; o[k] = x.v; any = true; });
    if (!any) { write(r.key, null); return false; }
    var was = read(r.key);
    return write(r.key, { at: Date.now(), since: (was && !r.found && was.since) || Date.now(), page: page(), title: (document.querySelector('.mx-top h1') || {}).textContent || document.title, v: o });
  }
  function drop(r) { write(r.key, null); r.found = null; if (r.bar) r.bar.hidden = true; }
  function touch(r) {
    clearTimeout(r.t);
    r.t = setTimeout(function () {
      if (r.sent || !changed(r).length) { if (!r.found) drop(r); return; }
      arm();
      if (r.found) return; /* an older draft is still waiting for an answer: do not write over it */
      if (keep(r)) { var d = read(r.key); banner(r, '<i class="ic ic-sm i-edit" aria-hidden="true"></i><span>Draft kept on this device since ' + when(d.since) + '.</span>'); }
    }, 500);
  }
  function restore(r) {
    var d = r.found, now = snap(r.f); r.found = null;
    Object.keys(d.v).forEach(function (k) {
      var x = now[k]; if (!x) return; var e = x.e, p;
      if (e.type === 'hidden') { p = picker(e); if (p && p.hasAttribute('data-mx-pick')) d.v[k].split(',').forEach(function (v) { var b = p.querySelector('[data-value="' + CSS.escape(v) + '"]'); if (b && !b.classList.contains('on')) b.click(); }); else if (p && e.value !== d.v[k]) p.click(); return; }
      if (e.type === 'checkbox' || e.type === 'radio') e.checked = d.v[k] === '1';
      else if (e.multiple) { var s = d.v[k].split('\u001f'); Array.prototype.forEach.call(e.options, function (o) { o.selected = s.indexOf(o.value) >= 0; }); }
      else e.value = d.v[k];
      e.dispatchEvent(new Event('input', { bubbles: true })); e.dispatchEvent(new Event('change', { bubbles: true }));
    });
    r.touched = true; touch(r);
    var f = r.f.querySelector('input:not([type=hidden]),select,textarea'); if (f) f.focus({ preventScroll: true });
    if (SL.toast) SL.toast('Your draft is back. Check it before you save.');
  }

  /* ---- the question ---- */
  function sheet() {
    var s = document.getElementById('sheet-discard'); if (s) return s;
    if (!app.querySelector('.v2-scrim')) { var c = document.createElement('button'); c.type = 'button'; c.className = 'v2-scrim'; c.setAttribute('data-sheet-close', ''); c.setAttribute('aria-label', 'Close'); c.tabIndex = -1; app.appendChild(c); }
    s = document.createElement('section'); s.className = 'v2-sheet'; s.id = 'sheet-discard'; s.setAttribute('role', 'dialog'); s.setAttribute('aria-modal', 'true'); s.setAttribute('aria-label', 'Leave without saving?'); s.tabIndex = -1; s.inert = true;
    s.innerHTML = '<div class="mx-grab" aria-hidden="true"></div><div class="v2-shh"><b>Leave without saving?</b><button type="button" class="mx-ib" data-sheet-close aria-label="Close"><i class="ic ic-sm i-x" aria-hidden="true"></i></button></div><div class="v2-shb"><p data-dc-text></p><div class="mx-btns"><button type="button" class="mx-btn" data-dc="keep">Keep draft and leave</button><button type="button" class="mx-btn bad" data-dc="drop">Discard changes</button><button type="button" class="mx-btn sec" data-sheet-close>Continue editing</button></div></div>';
    app.appendChild(s);
    s.addEventListener('click', function (e) { var b = e.target.closest('[data-dc]'); if (b) leave(b.getAttribute('data-dc') === 'keep'); });
    return s;
  }
  function ask(to) {
    out = to;
    var list = dirty(), names = [], n = 0, saved = !!uid;
    list.forEach(function (r) { changed(r).forEach(function (x) { n++; var l = label(x.e); if (l && names.indexOf(l) < 0) names.push(l); }); });
    if (saved) saved = list.every(function (r) { if (r.found) { return false; } return keep(r); });
    var s = sheet(), what = names.length && names.length <= 3 && names.length === n ? names.map(function (x) { return 'the ' + x; }).join(', ').replace(/, ([^,]*)$/, ' and $1') : (n === 1 ? 'one thing' : n + ' things');
    s.querySelector('[data-dc-text]').textContent = 'You changed ' + what + '. ' + (saved ? 'Keep a draft to finish later, or discard ' + (n === 1 ? 'the change.' : 'the changes.') : 'If you leave now, ' + (n === 1 ? 'the change is lost.' : 'the changes are lost.'));
    s.querySelector('[data-dc=keep]').hidden = !saved;
    SL.sheet('discard');
  }
  function leave(kept) {
    dirty().forEach(function (r) { clearTimeout(r.t); if (kept) keep(r); else if (!r.found) write(r.key, null); r.touched = false; r.sent = false; });
    busy = true;
    if (out && out.href) { location.replace(out.href); return; }
    /* phone Back: past the sheet, the guard and this page */
    var up = document.querySelector('.mx-top a.mx-ib[href]'), to = out && out.up || (up && up.href) || 'index.php';
    history.go(-3); setTimeout(function () { location.replace(to); }, 700);
  }
  /* one extra history step while something is unsaved, so the phone's Back can ask */
  function arm() { if (guarded) return; try { history.pushState({ slDraft: 1 }, ''); guarded = true; } catch (e) {} }
  addEventListener('popstate', function (e) {
    if (busy || (e.state && (e.state.slDraft || e.state.v2Sheet))) return;
    if (!guarded) return;
    guarded = false;
    if (dirty().length) { arm(); ask(null); } else { walked = true; history.back(); }
  });
  addEventListener('click', function (e) {
    if (busy || e.defaultPrevented || e.button || e.metaKey || e.ctrlKey || e.shiftKey) return;
    var a = e.target.closest && e.target.closest('a[href]'); if (!a || a.target === '_blank' || a.hasAttribute('download') || !/^https?:$/.test(a.protocol)) return;
    if (a.origin === location.origin && a.pathname === location.pathname && a.search === location.search && a.hash) return;
    if (!dirty().length) {
      walked = true; /* the person leaves, not the save: a draft that was not saved stays */
      /* the back arrow uses the history: step over the extra entry as well */
      if (guarded && a.hasAttribute('data-mx-back')) { e.preventDefault(); e.stopImmediatePropagation(); busy = true; try { if (document.referrer && new URL(document.referrer).origin === location.origin && !/login|auth-otp/.test(document.referrer)) { history.go(-2); setTimeout(function () { location.replace(a.href); }, 700); return; } } catch (x) {} location.replace(a.href); }
      return;
    }
    e.preventDefault(); e.stopImmediatePropagation();
    var own = false; try { own = a.hasAttribute('data-mx-back') && document.referrer && new URL(document.referrer).origin === location.origin && !/login|auth-otp/.test(document.referrer); } catch (x) {}
    ask(own ? { up: a.href } : { href: a.href });
  }, true);

  /* ---- drafts already sent: the server answered (any page loaded after the save), unless the person came back to the form ---- */
  try { Object.keys(localStorage).forEach(function (k) {
    if (k.indexOf(PRE) !== 0) return; var d = read(k);
    if (!d || Date.now() - d.at > AGE) { write(k, null); return; }
    if (d.sent) { if (backForward && d.page === page()) { delete d.sent; write(k, d); } else write(k, null); }
  }); } catch (e) {}

  Array.prototype.forEach.call(app.querySelectorAll('form'), function (f, i) {
    if (f.closest('[data-no-discard],.v2-sheet') || f.getAttribute('role') === 'search' || /log(in|out)\.php/.test(f.getAttribute('action') || '')) return;
    if ((f.getAttribute('method') || '').toLowerCase() === 'get' || (f.getAttribute('method') || '').toLowerCase() === 'dialog') return;
    if (!fields(f).some(function (e) { return e.type !== 'hidden' && e.type !== 'search' && !secret(e); })) return;
    var r = { f: f, key: PRE + uid + '.' + page() + '#' + (f.getAttribute('id') || i), base: {}, touched: false, sent: false, found: null, bar: null };
    forms.push(r);
    function begin() {
      r.base = snap(f);
      var d = uid ? read(r.key) : null;
      if (d && d.v && Object.keys(d.v).some(function (k) { return !r.base[k] || r.base[k].v !== d.v[k]; })) {
        r.found = d;
        banner(r, '<i class="ic ic-sm i-edit" aria-hidden="true"></i><span style="flex:1;min-width:0">You have a draft from ' + when(d.at) + '.</span><span style="display:flex;flex-wrap:wrap;gap:4px 14px;margin:-10px 0"><button type="button" class="mx-lnk" data-dc-back><b>Put it back</b></button><button type="button" class="mx-lnk" data-dc-rm aria-label="Remove the draft">Remove</button></span>');
        r.bar.style.flexWrap = 'wrap'; r.bar.style.alignItems = 'center';
        r.bar.addEventListener('click', function (e) { if (e.target.closest('[data-dc-back]') && r.found) restore(r); else if (e.target.closest('[data-dc-rm]')) { drop(r); if (r.touched) touch(r); } });
      } else if (d) write(r.key, null);
    }
    /* after the page's own scripts have filled the form */
    setTimeout(begin, 0);
    function edit(e) { if (!e.isTrusted) return; r.touched = true; r.sent = false; touch(r); }
    f.addEventListener('input', edit); f.addEventListener('change', edit);
    f.addEventListener('click', function (e) { if (e.target.closest('[data-value],.mx-sw,[role=radio],[role=switch]')) edit(e); });
    f.addEventListener('click', function (e) { if (e.isTrusted && e.target.closest('[data-pm-var]')) { r.touched = true; r.sent = false; touch(r); } }); // a word button types for the person
    f.addEventListener('submit', function () { r.at = Date.now(); r.sentSnap = JSON.stringify(plain(f)); if (r.touched && !r.found) keep(r); r.sent = true; clearTimeout(r.back); r.back = setTimeout(function () { r.sent = false; }, 20000); });
    f.addEventListener('sl:done', function (e) { var j = e.detail || {}; if (j.success === true || j.status === 'success') { drop(r); r.base = snap(f); r.touched = false; r.sent = false; } else r.sent = false; });
  });
  function plain(f) { var o = snap(f), p = {}; Object.keys(o).forEach(function (k) { p[k] = o[k].v; }); return p; }
  /* leaving after a save: the draft is marked as sent, and goes once another page has loaded */
  addEventListener('pagehide', function () {
    forms.forEach(function (r) { if (busy || walked || !r.at || Date.now() - r.at > 600000 || JSON.stringify(plain(r.f)) !== r.sentSnap) return; var d = read(r.key); if (d) { d.sent = Date.now(); write(r.key, d); } });
  });
  addEventListener('pageshow', function (e) { if (e.persisted) { busy = walked = false; forms.forEach(function (r) { r.sent = false; }); } });
})();
