/* Swift Lane runtime: theme, menus, dialogs, filters, AJAX helpers. No framework. */
(function () {
  'use strict';
  var SL = window.SL = window.SL || {};
  var app = document.getElementById('sl-app');

  /* ---------- navigation and focus ---------- */
  var nav = document.getElementById('navtg'), side = document.getElementById('sl-navigation');
  var mobile = matchMedia('(max-width: 900px)');
  function focusable(root) {
    return Array.prototype.filter.call(root.querySelectorAll('a[href],button,input,select,textarea,summary,[tabindex]'), function (el) {
      return !el.disabled && el.tabIndex >= 0 && !el.closest('[hidden], [inert]') && el.getClientRects().length && getComputedStyle(el).visibility !== 'hidden';
    });
  }
  function trapFocus(e, root) {
    if (e.key !== 'Tab') return;
    var items = focusable(root), first = items[0], last = items[items.length - 1];
    if (!first) { e.preventDefault(); root.focus(); return; }
    if (e.shiftKey && (document.activeElement === first || !root.contains(document.activeElement))) { e.preventDefault(); last.focus(); }
    else if (!e.shiftKey && (document.activeElement === last || !root.contains(document.activeElement))) { e.preventDefault(); first.focus(); }
  }
  function syncNav() {
    if (!nav || !side) return;
    var open = mobile.matches ? nav.checked : !nav.checked;
    side.inert = !open;
    side.setAttribute('aria-hidden', open ? 'false' : 'true');
    document.querySelectorAll('[data-sl-nav]').forEach(function (b) {
      b.setAttribute('aria-expanded', String(open));
      b.setAttribute('aria-label', open ? 'Close the menu' : 'Open the menu');
    });
    document.querySelectorAll('.sl-main,.sl-top,.sl-rail,.sl-mobile-nav').forEach(function (el) { el.inert = mobile.matches && open; });
    document.body.style.overflow = mobile.matches && open ? 'hidden' : '';
  }
  if (nav && side) {
    nav.addEventListener('change', function () { syncNav(); if (mobile.matches && !nav.checked) document.querySelector('.nav-open').focus(); });
    mobile.addEventListener('change', function () { nav.checked = false; syncNav(); });
    document.addEventListener('click', function (e) {
      var b = e.target.closest('[data-sl-nav]');
      if (!b) return;
      nav.checked = !nav.checked; syncNav();
      if (mobile.matches && nav.checked) { var first = focusable(side)[0]; if (first) first.focus(); }
      else if (mobile.matches) document.querySelector('.nav-open').focus();
    });
    syncNav();
  }

  /* ---------- theme ---------- */
  function applyTheme(t) {
    var dark = t === 'dark' || (t === 'auto' && matchMedia('(prefers-color-scheme: dark)').matches);
    document.documentElement.classList.toggle('sl-dark', dark);
    if (app && !app.hasAttribute('data-force-dark')) app.classList.toggle('dk', dark);
    document.querySelectorAll('[data-sl-set-theme]').forEach(function (b) {
      b.classList.toggle('on', b.getAttribute('data-sl-set-theme') === (dark ? 'dark' : 'light'));
    });
  }
  SL.theme = function (t) {
    try { localStorage.setItem('sl.theme', t); } catch (e) {}
    /* the whole page crossfades between the two palettes instead of snapping */
    var reduced = matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (document.startViewTransition && !reduced) {
      document.documentElement.classList.add('sl-theme-switch');
      var vt = document.startViewTransition(function () { applyTheme(t); });
      vt.finished.finally(function () { document.documentElement.classList.remove('sl-theme-switch'); });
    } else applyTheme(t);
    SL.post('ajax/sl/preferences_ajax.php', { theme: t }).catch(function () {});
  };
  var saved = app && app.classList.contains('dk') ? 'dark' : 'light';
  try { saved = localStorage.getItem('sl.theme') || saved; } catch (e) {}
  applyTheme(saved);
  document.addEventListener('click', function (e) {
    var t = e.target.closest('[data-sl-theme]');
    if (t) { e.preventDefault(); SL.theme(document.documentElement.classList.contains('sl-dark') ? 'light' : 'dark'); return; }
    var s = e.target.closest('[data-sl-set-theme]');
    if (s) { e.preventDefault(); SL.theme(s.getAttribute('data-sl-set-theme')); }
  });
  /* Row menus use the top layer so scrolling table/card containers cannot clip them. */
  var pinnedMenus = new WeakMap();
  document.addEventListener('toggle', function (e) {
    var details = e.target;
    if (!details.matches || !details.matches('details[data-sl-pop]') || !details.closest('.sl-tw')) return;
    var menu = details.querySelector('.pop'), summary = details.querySelector('summary');
    if (!menu || !summary) return;
    if (!details.open) {
      var undo = pinnedMenus.get(details); if (undo) { undo(); pinnedMenus.delete(details); }
      return;
    }
    if (pinnedMenus.has(details)) return;
    var oldStyle = menu.getAttribute('style'), oldPopover = menu.getAttribute('popover');
    if (menu.showPopover) { menu.setAttribute('popover', 'manual'); menu.showPopover(); }
    menu.style.position = 'fixed'; menu.style.margin = '0'; menu.style.inset = 'auto';
    menu.style.maxWidth = 'calc(100vw - 16px)'; menu.style.maxHeight = 'calc(100vh - 16px)'; menu.style.overflowY = 'auto'; menu.style.zIndex = '80';
    var anchor = summary.getBoundingClientRect(), rect = menu.getBoundingClientRect();
    menu.style.left = Math.max(8, Math.min(innerWidth - rect.width - 8, anchor.right - rect.width)) + 'px';
    menu.style.top = Math.max(8, Math.min(innerHeight - rect.height - 8, anchor.bottom + 4)) + 'px';
    function close(ev) { if (!menu.contains(ev.target)) details.open = false; }
    window.addEventListener('resize', close); window.addEventListener('scroll', close, true);
    pinnedMenus.set(details, function () {
      window.removeEventListener('resize', close); window.removeEventListener('scroll', close, true);
      if (menu.hidePopover && menu.matches(':popover-open')) menu.hidePopover();
      if (oldStyle === null) menu.removeAttribute('style'); else menu.setAttribute('style', oldStyle);
      if (oldPopover === null) menu.removeAttribute('popover'); else menu.setAttribute('popover', oldPopover);
    });
  }, true);

  /* ---------- details popups: one open at a time, close on outside click / Escape ---------- */
  document.addEventListener('click', function (e) {
    document.querySelectorAll('details.aitop[open], details.uptop[open], details[data-sl-pop][open]').forEach(function (d) {
      if (!d.contains(e.target)) d.removeAttribute('open');
    });
  });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
      document.querySelectorAll('details[open]').forEach(function (d) { d.removeAttribute('open'); });
      document.querySelectorAll('.sl-dialog:not([hidden])').forEach(function (d) { d.hidden = true; });
      if (nav && mobile.matches && nav.checked) { nav.checked = false; syncNav(); document.querySelector('.nav-open').focus(); }
    }
    var dialogs = document.querySelectorAll('.sl-dialog:not([hidden])');
    if (dialogs.length) trapFocus(e, dialogs[dialogs.length - 1]);
    else if (nav && mobile.matches && nav.checked) trapFocus(e, side);
  });

  /* ---------- a message under each wrong field, tied to it for screen readers: {field name: message} ---------- */
  var errorNo = 0;
  SL.clearFieldErrors = function (f) {
    f.querySelectorAll('.sl-err').forEach(function (x) {
      if (x.id) f.querySelectorAll('[aria-describedby~="' + x.id + '"]').forEach(function (i) {
        var rest = i.getAttribute('aria-describedby').split(/\s+/).filter(function (id) { return id !== x.id; }).join(' ');
        if (rest) i.setAttribute('aria-describedby', rest); else i.removeAttribute('aria-describedby');
      });
      x.remove();
    });
    f.querySelectorAll('.is-invalid').forEach(function (x) { x.classList.remove('is-invalid'); x.removeAttribute('aria-invalid'); });
  };
  SL.fieldErrors = function (f, errors) {
    Object.keys(errors).forEach(function (k) {
      var inp = f.elements.namedItem(k); if (inp && !inp.tagName) inp = inp[0]; if (!inp) return;
      inp.classList.add('is-invalid');
      inp.setAttribute('aria-invalid', 'true');
      var s = document.createElement('span'); s.className = 'sl-err'; s.id = 'sl-err-' + (++errorNo); s.textContent = errors[k];
      (inp.closest('.sl-field') || inp.parentNode).appendChild(s);
      inp.setAttribute('aria-describedby', ((inp.getAttribute('aria-describedby') || '') + ' ' + s.id).trim());
    });
    var invalid = f.querySelector('.is-invalid'); if (invalid) invalid.focus();
  };

  /* ---------- toast ---------- */
  /* SL.toast(message, bad, { label, run }): good ones stay 4 s, bad ones 8 s with a close button, one with an action 7 s. */
  var toastTimer, signedOut = false, said = null;
  function make(tag, cls, text) { var n = document.createElement(tag); if (cls) n.className = cls; if (text) n.textContent = text; if (tag === 'button') n.type = 'button'; return n; }
  SL.toast = function (msg, bad, opt) {
    if (bad && /^(failed to fetch|load failed|networkerror when)/i.test(msg)) msg = navigator.onLine ? SL.noAnswer : SL.netError; // a script that calls fetch itself
    if (bad && /^(unexpected (token|end)|json\.parse)/i.test(msg)) msg = SL.failed;
    var el = document.getElementById('sl-toast');
    if (!el || (signedOut && bad)) return; // the sign-in notice stays until the person is back
    function off() { el.hidden = true; }
    var ic = make('i', 'ic ' + (bad ? 'i-alert' : 'i-check')); ic.setAttribute('aria-hidden', 'true');
    el.setAttribute('role', bad ? 'alert' : 'status');
    el.replaceChildren(ic, make('span', 'sl-toast-t', String(msg || (bad ? 'Not saved. Try again.' : 'Done'))));
    if (opt && opt.label && opt.run) { var go = make('button', 'sl-toast-a', opt.label); go.addEventListener('click', function () { off(); opt.run(); }); el.appendChild(go); }
    if (bad) { var x = make('button', 'sl-toast-x'), xi = make('i', 'ic i-x'); xi.setAttribute('aria-hidden', 'true'); x.setAttribute('aria-label', 'Close'); x.appendChild(xi); x.addEventListener('click', off); el.appendChild(x); }
    el.classList.toggle('bad', !!bad); el.hidden = false; said = bad || !msg ? null : { m: String(msg), t: Date.now() };
    clearTimeout(toastTimer); toastTimer = setTimeout(off, bad ? 8000 : opt && opt.label ? 7000 : 4000);
  };

  /* ---------- working buttons, and messages that survive the next page ---------- */
  var locks = [], leaving = false, flying = new Set();
  function off() { leaving = true; setTimeout(freed, 15000); } // another script opened the next page
  function lock(box, btn) {
    [box, btn].forEach(function (n) { if (n) n.setAttribute('aria-busy', 'true'); });
    if (btn) { btn.classList.add('loading'); if (box !== btn) btn.disabled = true; }
    var l = function () {
      [box, btn].forEach(function (n) { if (n) n.removeAttribute('aria-busy'); });
      if (btn) { btn.classList.remove('loading'); if (box !== btn) btn.disabled = false; }
      locks = locks.filter(function (x) { return x !== l; }); if (!locks.length) window.removeEventListener('beforeunload', off);
    };
    if (!locks.length) window.addEventListener('beforeunload', off);
    locks.push(l); return l;
  }
  function freed() { leaving = false; locks.slice().forEach(function (l) { l(); }); }
  function kept() {
    var j = null; try { j = JSON.parse(sessionStorage.getItem('sl-toast')); sessionStorage.removeItem('sl-toast'); } catch (e) {}
    if (j && j.m && Date.now() - j.t < 60000) SL.toast(j.m);
  }
  function keep(msg) { try { sessionStorage.setItem('sl-toast', JSON.stringify({ m: String(msg), t: Date.now() })); } catch (e) {} }
  // a good message that was only just shown goes along to the page that replaces this one
  window.addEventListener('pagehide', function () { if (said && Date.now() - said.t < 1200) keep(said.m); });
  function leave(msg, go) {
    leaving = true;
    if (msg) keep(msg);
    setTimeout(function () { freed(); kept(); }, 15000); // the next page never came
    // what is still being sent goes out first, for a moment at most
    if (!flying.size) return go();
    Promise.race([Promise.allSettled(Array.from(flying)), new Promise(function (r) { setTimeout(r, 1200); })]).then(go);
  }
  /* The message shows on the page that comes next. Buttons stay locked until then. */
  SL.reload = function (msg) { leave(msg, function () { location.reload(); }); };
  SL.go = function (url, msg) {
    leave(msg, function () {
      var u = new URL(url, document.baseURI), here = u.origin + u.pathname + u.search === location.origin + location.pathname + location.search;
      location.href = u.href; if (here && u.hash) location.reload(); // only the part after # differs: load it anyway
    });
  };
  window.addEventListener('pageshow', function (e) { if (!e.persisted) return; freed(); document.querySelectorAll('button.loading').forEach(function (b) { b.disabled = false; b.classList.remove('loading'); b.removeAttribute('aria-busy'); }); });
  kept();

  /* ---------- questions: SL.ask(question, yes text, then, soft) resolves true or false ---------- */
  var RED = /^(delete|remove|cancel|close|stop|switch off|refuse|forget|revoke|lock|take|leave)\b/i, pending = null, askSheet = null;
  /* the second tap of a double tap on the answer must not press what was under the question */
  var answeredAt = 0;
  window.addEventListener('click', function (e) { if (e.isTrusted && e.detail && Date.now() - answeredAt < 450) { e.preventDefault(); e.stopImmediatePropagation(); } }, true);
  /* buttons: [text, value, 'main' | 'bad' | 'ghost']. The answer is one value; false when the person closes it. */
  function question(q, buttons, cross) {
    if (pending) pending(false);
    var old = document.getElementById('sl-toast'); if (old && !signedOut) old.hidden = true; // never over the buttons
    q = String(q || ''); var cut = q.indexOf('?'), title = cut > 0 ? q.slice(0, cut + 1) : 'Are you sure?', text = cut > 0 ? q.slice(cut + 1).trim() : q;
    var modal = document.querySelector('dialog:modal'), phone = document.body.classList.contains('mx-page') && SL.sheet && app && !modal;
    return new Promise(function (resolve) {
      var over = false, end;
      function answer(v, after) { if (over) return; over = true; answeredAt = Date.now(); if (pending === answer) pending = null; end(v, function () { resolve(v); }); }
      pending = answer;
      function put(box, look) {
        box.replaceChildren(); return buttons.map(function (b) { var n = make('button', look[b[2]], b[0]); n.addEventListener('click', function () { answer(b[1]); }); box.appendChild(n); return n; });
      }
      if (phone) {
        if (!askSheet) {
          if (!app.querySelector('.v2-scrim')) { var s = make('button', 'v2-scrim'); s.tabIndex = -1; s.setAttribute('data-sheet-close', ''); s.setAttribute('aria-label', 'Close'); app.append(s); }
          askSheet = make('section', 'v2-sheet'); askSheet.id = 'sheet-na-ask'; askSheet.inert = true; askSheet.tabIndex = -1;
          askSheet.setAttribute('role', 'alertdialog'); askSheet.setAttribute('aria-modal', 'true'); askSheet.setAttribute('aria-labelledby', 'na-ask-t'); askSheet.setAttribute('aria-describedby', 'na-ask-x');
          var grab = make('div', 'mx-grab'), head = make('div', 'v2-shh'), body = make('div', 'v2-shb'), t = make('b'), p = make('p', 'na-askx');
          grab.setAttribute('aria-hidden', 'true'); t.id = 'na-ask-t'; p.id = 'na-ask-x';
          head.append(t); body.append(p, make('div', 'mx-btns')); askSheet.append(grab, head, body); app.append(askSheet);
        }
        askSheet.querySelector('#na-ask-t').textContent = title;
        var px = askSheet.querySelector('#na-ask-x'); px.textContent = text; px.hidden = !text;
        put(askSheet.querySelector('.mx-btns'), { main: 'mx-btn', bad: 'mx-btn bad', ghost: 'mx-btn sec' });
        SL.sheet('na-ask', document.activeElement);
        var gone = new MutationObserver(function () { if (!askSheet.classList.contains('on')) answer(false); });
        gone.observe(askSheet, { attributes: true, attributeFilter: ['class'] });
        end = function (v, done) {
          gone.disconnect();
          if (!askSheet.classList.contains('on')) return done();
          // the sheet takes one step back in the history: wait for it, so what follows is not undone by it
          var ran = false, once = function () { if (ran) return; ran = true; removeEventListener('popstate', once); done(); };
          addEventListener('popstate', once); setTimeout(once, 300); SL.sheetClose();
        };
        return;
      }
      var back = document.activeElement, box = make('div', 'sl-dialog sl-ask'), m = make('div', 'sl-modal'), h = make('h2', 'sl-ct', title), tx = make('p', 'mut', text), row = make('div', 'row g8 wrap');
      m.setAttribute('role', 'alertdialog'); m.setAttribute('aria-modal', 'true'); m.setAttribute('aria-labelledby', 'sl-ask-t'); m.setAttribute('aria-describedby', 'sl-ask-x'); m.tabIndex = -1;
      h.id = 'sl-ask-t'; tx.id = 'sl-ask-x'; tx.hidden = !text;
      var made = put(row, { main: 'sl-btn', bad: 'sl-btn danger', ghost: 'sl-btn ghost' });
      if (cross) { var x = make('button', 'sl-ask-x'), xi = make('i', 'ic i-x'); xi.setAttribute('aria-hidden', 'true'); x.setAttribute('aria-label', 'Close'); x.appendChild(xi); x.addEventListener('click', function () { answer(false); }); m.appendChild(x); }
      m.append(h, tx, row); box.appendChild(m);
      function keys(e) {
        if (e.key === 'Escape') { e.preventDefault(); e.stopImmediatePropagation(); answer(false); }
        else if (e.key === 'Tab') { e.stopImmediatePropagation(); trapFocus(e, m); }
      }
      window.addEventListener('keydown', keys, true);
      box.addEventListener('click', function (e) { e.stopPropagation(); if (e.target === box) answer(false); });
      var scroll = document.body.style.overflow; document.body.style.overflow = 'hidden';
      end = function (v, done) { window.removeEventListener('keydown', keys, true); box.remove(); document.body.style.overflow = scroll; if (back && back.isConnected) back.focus(); done(); };
      (modal || document.body).appendChild(box);
      (buttons[0][2] === 'bad' ? made[made.length - 1] : made[0]).focus();
    });
  }
  SL.ask = function (q, yes, then, soft) {
    var bad = !soft && RED.test(String(q || '').trim());
    return question(q, [[yes || 'Yes, go on', true, bad ? 'bad' : 'main'], [bad ? 'Keep it' : 'Not now', false, 'ghost']]).then(function (ok) { if (ok && then) then(); return ok; });
  };
  /* Two ways to go on, and a way out: SL.choose(question, [[text, value], [text, value]]) resolves to the value, or false. */
  SL.choose = function (q, ways) { return question(q, ways.map(function (w, i) { return [w[0], w[1], i ? 'ghost' : 'main']; }), true); };

  /* data-sl-confirm (and the older names) on a button, link or form: stop, ask, then press the same thing once more
     without the question on it. Runs before every other listener. */
  var ASK = ['data-sl-confirm', 'data-op-sure', 'data-rt-sure', 'data-pm-confirm', 'data-hr-confirm'];
  function askOf(n) { for (var i = 0; i < ASK.length; i++) if (n.getAttribute(ASK[i])) return ASK[i]; return ''; }
  function yesText(n, q) {
    var t = n.getAttribute('data-sl-yes'); if (t) return t;
    if (n.tagName !== 'FORM') {
      var b = n.querySelector('b,strong');
      t = (n.value && n.tagName === 'INPUT' ? n.value : n.textContent || '').replace(/\s+/g, ' ').trim();
      if (t.length > 28 && b) t = b.textContent.replace(/\s+/g, ' ').trim();
      t = t || n.getAttribute('aria-label') || '';
      if (t && t.length <= 28) return t;
    }
    var w = q.match(RED); return w ? w[0] : 'Yes, go on';
  }
  function askFirst(x, attr, sub) {
    var q = x.getAttribute(attr), own = x.getAttribute('data-sl-yes') || !sub ? x : sub;
    SL.ask(q, yesText(own, q), function () {
      if (!x.isConnected) return;
      x.removeAttribute(attr);
      try { if (x.tagName !== 'FORM') x.click(); else if (x.requestSubmit) x.requestSubmit(sub && sub.isConnected ? sub : undefined); else x.submit(); }
      finally { x.setAttribute(attr, q); }
    }, x.hasAttribute('data-sl-soft'));
  }
  window.addEventListener('click', function (e) {
    var x = e.target.closest && e.target.closest('[data-sl-confirm],[data-op-sure],[data-rt-sure],[data-pm-confirm],[data-hr-confirm]'), attr = x && x.tagName !== 'FORM' ? askOf(x) : '';
    if (!attr) return;
    e.preventDefault(); e.stopImmediatePropagation();
    if (x.disabled || x.getAttribute('aria-disabled') === 'true' || x.getAttribute('aria-busy') === 'true') return;
    askFirst(x, attr);
  }, true);
  window.addEventListener('submit', function (e) {
    var f = e.target, attr = f.getAttribute ? askOf(f) : ''; if (!attr) return;
    e.preventDefault(); e.stopImmediatePropagation();
    if (f.getAttribute('aria-busy') !== 'true') askFirst(f, attr, e.submitter);
  }, true);

  /* ---------- CSRF + fetch helpers ---------- */
  SL.netError = 'No connection. Nothing was saved. Try again.';
  SL.noAnswer = 'No answer from the server. Check the list before you try again.';
  SL.failed = 'That did not work. Try again, or tell the office.';
  /* A script that calls fetch itself also gets a lost connection in plain words, not the browser's "Failed to fetch". */
  var ownFetch = window.fetch;
  window.fetch = function (u, o) {
    return ownFetch.call(window, u, o).catch(function (err) {
      if (!(err instanceof TypeError) || !/fetch|load failed|network/i.test(err.message)) throw err;
      throw new TypeError(o && /post/i.test(o.method || '') ? (navigator.onLine === false ? SL.netError : SL.noAnswer) : navigator.onLine === false ? 'No connection. Try again.' : 'No answer from the server. Try again.');
    });
  };
  /* A lost connection in plain words. Nothing is sent again by itself: an answer that got lost may have been saved. */
  function call(url, o, save) {
    var off = navigator.onLine === false;
    function lost(err) { throw err && err.name === 'AbortError' ? err : new TypeError(off ? (save ? SL.netError : 'No connection. Try again.') : save ? SL.noAnswer : 'No answer from the server. Try again.'); }
    var p = fetch(url, o).then(function (r) { return r.text().then(function (t) { return { r: r, t: t }; }); }).catch(lost);
    if (save) { flying.add(p); p.catch(function () {}).then(function () { flying.delete(p); }); }
    return p;
  }
  function csrf() {
    var m = document.querySelector('meta[name="csrf-token"]'), p = document.querySelector('meta[name="csrf-param"]');
    return { token: m ? m.content : '', param: p ? p.content : 'csrf_token' };
  }
  /* The session ended while a page was open. The form stays as it is; the notice offers sign-in in a new tab. Back on
     this page the new session's token is fetched and put in place, so the same form can be saved. */
  SL.signedOut = function () {
    var el = document.getElementById('sl-toast');
    if (!el || signedOut) return;
    signedOut = true;
    clearTimeout(toastTimer);
    var a = document.createElement('a');
    a.href = 'login.php'; a.target = '_blank'; a.textContent = 'Sign in'; a.style.cssText = 'color:inherit;font-weight:600;text-decoration:underline';
    var t = make('span', 'sl-toast-t', 'Your session ended. What you typed is still here. ');
    t.appendChild(a); t.appendChild(document.createTextNode(' (opens a new tab), then come back and save.')); el.setAttribute('role', 'alert'); el.replaceChildren(t);
    el.classList.add('bad'); el.hidden = false;
  };
  function newToken() {
    var url = new URL('ajax/sl/session_token_ajax.php', document.baseURI);
    return fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin', cache: 'no-store' }).then(function (r) { return r.json(); }).then(function (j) {
      if (!j || !j.token) return '';
      var m = document.querySelector('meta[name="csrf-token"]'), u = document.querySelector('meta[name="sl-user"]');
      if (u && u.content !== '0' && u.content !== String(j.user)) {
        signedOut = false; SL.toast('You are signed in with another account. Load this page again.', true); signedOut = true;
        return '';
      }
      var old = m ? m.content : '';
      if (m) m.content = j.token;
      document.querySelectorAll('input[type="hidden"]').forEach(function (i) { if (i.name === csrf().param || (old && i.value === old)) i.value = j.token; });
      document.querySelectorAll('[data-csrf]').forEach(function (i) { i.setAttribute('data-csrf', j.token); });
      if (signedOut) { signedOut = false; SL.toast('You are signed in again. You can save now.'); }
      return j.token;
    }).catch(function () { return ''; });
  }
  window.addEventListener('focus', function () { if (signedOut) newToken(); });
  document.addEventListener('visibilitychange', function () { if (signedOut && !document.hidden) newToken(); });
  /* Legacy endpoints answer with Bootstrap alert HTML instead of JSON: read it as a result. */
  SL.fromHtml = function (html, httpOk) {
    var box = document.createElement('div'); box.innerHTML = html;
    var bad = !httpOk || !!box.querySelector('.alert-danger, .alert-warning, .error') || !box.querySelector('.alert-success, .success');
    var items = Array.prototype.map.call(box.querySelectorAll('li'), function (li) { return li.textContent.trim(); }).filter(Boolean);
    var text = items.length ? items.join(' · ') : box.textContent.replace(/\s+/g, ' ').trim();
    if (!text) text = bad ? SL.failed : 'Saved';
    return { success: !bad, message: text.slice(0, 300) };
  };
  /* The server wants the person's own password before this change (helpers/security_controls.php sc_requirePassword):
     ask for it once. Resolves true when it was right, false when they cancelled. */
  SL.askPassword = function (message) {
    return new Promise(function (resolve) {
      var back = document.activeElement, box = document.createElement('div');
      box.className = 'sl-dialog'; box.hidden = true;
      box.innerHTML = '<form class="sl-modal" role="dialog" aria-modal="true" aria-labelledby="slpw-h" style="max-width:420px"><h2 id="slpw-h" class="sl-ct" style="margin:0">Confirm it is you</h2><p class="mut" style="margin:0"></p>'
        + '<label class="sl-field"><span class="sl-lab">Current password</span><input class="sl-in" type="password" name="password" autocomplete="current-password" required></label><p class="sl-err" role="alert" style="margin:0" hidden></p>'
        + '<div class="row g8 wrap"><button type="submit" class="sl-btn">Confirm</button><button type="button" class="sl-btn ghost">Cancel</button></div></form>';
      var form = box.firstChild, input = form.elements.password, err = form.querySelector('.sl-err'), go = form.querySelector('[type=submit]'), over = false;
      form.querySelector('p').textContent = message || 'Enter your current password to go on.';
      function end(ok) { if (over) return; over = true; box.remove(); if (back && back.isConnected) back.focus(); resolve(ok); }
      form.querySelector('[type=button]').addEventListener('click', function () { end(false); });
      box.addEventListener('keydown', function (e) { if (e.key === 'Escape') { e.stopPropagation(); end(false); } });
      form.addEventListener('submit', function (e) {
        e.preventDefault(); go.disabled = true; err.hidden = true;
        SL.post('ajax/sl/confirm_password_ajax.php', { password: input.value }).then(function (j) {
          if (j.success === true) return end(true);
          err.textContent = j.message || SL.failed; err.hidden = false; go.disabled = false; input.value = ''; input.focus();
        }).catch(function (x) { err.textContent = x.message || SL.netError; err.hidden = false; go.disabled = false; });
      });
      // Clicking outside hides a .sl-dialog (below): that is Cancel.
      new MutationObserver(function () { if (box.hidden) end(false); }).observe(box, { attributes: true, attributeFilter: ['hidden'] });
      document.body.appendChild(box); box.hidden = false; input.focus();
    });
  };
  var saves = new Map();
  SL.post = function (url, data, again) {
    var c = csrf(), body;
    if (data instanceof FormData) { body = data; body.set(c.param, c.token); }
    else { body = new URLSearchParams(); Object.keys(data || {}).forEach(function (k) { body.append(k, data[k]); }); body.append(c.param, c.token); }
    // the same save pressed again while the first one is still on its way: one request, one answer
    var all = Array.from(body.entries()), key = again || all.some(function (x) { return typeof x[1] !== 'string'; }) ? '' : url + ' ' + JSON.stringify(all);
    if (key && saves.has(key)) return saves.get(key);
    var sent = call(url, { method: 'POST', body: body, headers: { 'X-CSRF-Token': c.token, 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' }, true)
      .then(function (a) {
        var r = a.r, t = a.t;
        if (r.redirected && /\/(login|auth-otp)\.php(?:[?#]|$)/.test(r.url)) throw new Error('Your session expired. Sign in again before saving.');
        var j; try { j = JSON.parse(t); } catch (e) { j = SL.fromHtml(t, r.ok); }
        if (!j || typeof j !== 'object') j = { success: false, message: SL.failed };
        if (!r.ok) { j.success = false; j.ok = false; j.status = 'error'; }
        if (r.status === 401 && j.signin) SL.signedOut();
        // The page is older than the session (signed in again in another tab): nothing was saved, send it once more.
        if (r.status === 419 && !again) return newToken().then(function (t) { return t ? SL.post(url, data, true) : j; });
        if (j.need_password && again !== 'pw') return SL.askPassword(j.message).then(function (ok) { return ok ? SL.post(url, data, 'pw') : { success: false, status: 'error', message: 'Not saved: your current password is needed for this change.' }; });
        return j;
      });
    if (key) { saves.set(key, sent); sent.catch(function () {}).then(function () { saves.delete(key); }); }
    return sent;
  };
  SL.get = function (url, params) {
    var u = new URL(url, location.href); Object.keys(params || {}).forEach(function (k) { u.searchParams.set(k, params[k]); });
    return call(u, { headers: { 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' }).then(function (a) {
      var j; try { j = JSON.parse(a.t); } catch (e) { throw new Error(SL.failed); }
      if (a.r.status === 401 && j && j.signin) SL.signedOut();
      return j;
    });
  };

  /* After sl:done: a listener may have opened the next page itself, or have set j.redirect. */
  function next(j, ok, going, msg) {
    if (leaving) return true;
    if (!ok || !(going || j.redirect)) return false;
    if (j.redirect) SL.go(j.redirect, msg); else SL.reload(msg);
    return true;
  }
  /* The button opens again, but not while the next page is on its way (a listener may open it a moment later). */
  function rest(going, free, ok) {
    if (going) return;
    if (!ok) return free();
    setTimeout(function () { if (!leaving) free(); }, 800);
  }

  /* ---------- forms: data-sl-form posts via fetch, shows result ---------- */
  document.addEventListener('submit', function (e) {
    var f = e.target;
    if (!f.matches('form[data-sl-form]')) return;
    e.preventDefault();
    if (f.getAttribute('aria-busy') === 'true') return;
    var btn = e.submitter || f.querySelector('[type="submit"]'), going = false, went = false, free = null;
    SL.clearFieldErrors(f);
    var data = new FormData(f); // read before the button is locked
    free = lock(f, btn);
    SL.post(f.getAttribute('action') || location.href, data).then(function (j) {
      var ok = j.success === true || j.status === 'success';
      var msg = j.message || (ok ? (btn && btn.getAttribute('data-sl-done')) || f.getAttribute('data-sl-done') || 'Saved' : 'Not saved. Try again.');
      went = ok; going = ok && !!(j.redirect || f.hasAttribute('data-sl-reload'));
      if (j.errors && typeof j.errors === 'object') {
        SL.fieldErrors(f, j.errors);
      }
      if (!going) SL.toast(msg, !ok);
      f.dispatchEvent(new CustomEvent('sl:done', { detail: j, bubbles: true }));
      going = next(j, ok, going, msg);
    }).catch(function (err) { SL.toast(err.message || SL.netError, true); })
      .finally(function () { rest(going, free, went); });
  });

  /* ---------- data-sl-action: one-click POST actions ---------- */
  document.addEventListener('click', function (e) {
    var a = e.target.closest('[data-sl-action]');
    if (!a) return;
    e.preventDefault();
    if (a.getAttribute('aria-busy') === 'true' || a.disabled || a.getAttribute('aria-disabled') === 'true') return;
    var data = {}, going = false, went = false, free = lock(a, a);
    Array.prototype.forEach.call(a.attributes, function (at) { if (at.name.indexOf('data-p-') === 0) data[at.name.slice(7)] = at.value; });
    SL.post(a.getAttribute('data-sl-action'), data).then(function (j) {
      var ok = j.success === true || j.status === 'success';
      var msg = j.message || (ok ? a.getAttribute('data-sl-done') || 'Done' : 'Not saved. Try again.');
      went = ok; going = ok && !!(j.redirect || j.reload || a.hasAttribute('data-sl-reload'));
      if (!going) SL.toast(msg, !ok);
      a.dispatchEvent(new CustomEvent('sl:done', { detail: j, bubbles: true }));
      going = next(j, ok, going, msg);
    }).catch(function (err) { SL.toast(err.message || SL.netError, true); }).finally(function () { rest(going, free, went); });
  });

  /* ---------- dialogs ---------- */
  var dialogFocus = new WeakMap();
  document.querySelectorAll('.sl-dialog').forEach(function (dialog) {
    var modal = dialog.querySelector('.sl-modal') || dialog;
    modal.setAttribute('role', 'dialog'); modal.setAttribute('aria-modal', 'true'); modal.tabIndex = -1;
    if (!modal.hasAttribute('aria-label') && !modal.hasAttribute('aria-labelledby')) {
      var heading = modal.querySelector('h1,h2,h3'); if (heading) modal.setAttribute('aria-label', heading.textContent.trim());
    }
    new MutationObserver(function () {
      if (!dialog.hidden) {
        dialogFocus.set(dialog, document.activeElement);
        var first = focusable(modal)[0]; (first || modal).focus();
      } else {
        var previous = dialogFocus.get(dialog);
        // the menu it was opened from may have closed meanwhile: then back to the button of that menu
        var menu = previous && previous.closest && previous.closest('details:not([open])');
        if (menu) previous = menu.querySelector('summary') || previous;
        if (previous && previous.isConnected) previous.focus();
      }
      document.body.style.overflow = document.querySelector('.sl-dialog:not([hidden])') || (nav && mobile.matches && nav.checked) ? 'hidden' : '';
    }).observe(dialog, { attributes: true, attributeFilter: ['hidden'] });
  });
  document.addEventListener('click', function (e) {
    var o = e.target.closest('[data-sl-open]');
    if (o) { e.preventDefault(); var d = document.getElementById(o.getAttribute('data-sl-open')); if (d) d.hidden = false; return; }
    var c = e.target.closest('[data-sl-close]');
    if (c) { e.preventDefault(); var dd = c.closest('.sl-dialog'); if (dd) dd.hidden = true; return; }
    if (e.target.classList && e.target.classList.contains('sl-dialog')) e.target.hidden = true;
  });

  /* ---------- tabs ---------- */
  document.addEventListener('click', function (e) {
    var t = e.target.closest('[data-sl-tab]');
    if (!t) return;
    e.preventDefault();
    var group = t.closest('[data-sl-tabs]') || document;
    var name = t.getAttribute('data-sl-tab');
    group.querySelectorAll('[data-sl-tab]').forEach(function (x) { x.classList.toggle('on', x === t); x.setAttribute('aria-selected', String(x === t)); });
    document.querySelectorAll('[data-sl-tabpanel]').forEach(function (p) {
      if ((p.closest('[data-sl-tabs]') || document) !== group) return;
      p.hidden = p.getAttribute('data-sl-tabpanel') !== name;
    });
    if (t.hasAttribute('data-sl-tab-url')) history.replaceState(null, '', t.getAttribute('data-sl-tab-url'));
  });
  document.addEventListener('keydown', function (e) {
    if (!e.target.matches('[data-sl-tab]')) return;
    if ((e.key === 'Enter' || e.key === ' ') && !e.target.matches('button,a')) { e.preventDefault(); e.target.click(); }
    if (['ArrowLeft', 'ArrowRight', 'Home', 'End'].indexOf(e.key) < 0) return;
    var group = e.target.closest('[data-sl-tabs]') || document;
    var tabs = Array.prototype.filter.call(group.querySelectorAll('[data-sl-tab]'), function (t) { return (t.closest('[data-sl-tabs]') || document) === group; });
    var index = tabs.indexOf(e.target);
    if (e.key === 'Home') index = 0;
    else if (e.key === 'End') index = tabs.length - 1;
    else index = (index + (e.key === 'ArrowRight' ? 1 : -1) + tabs.length) % tabs.length;
    if (tabs[index]) { e.preventDefault(); tabs[index].focus(); tabs[index].click(); }
  });
  if (location.hash) { var ht = Array.prototype.find.call(document.querySelectorAll('[data-sl-tab]'), function (el) { return el.getAttribute('data-sl-tab') === location.hash.slice(1); }); if (ht) ht.click(); }

  /* ---------- segmented filters and search: filter rows client-side ---------- */
  function applyFilter(scope) {
    var seg = scope.querySelector('[data-sl-filter-seg] .on, .sl-seg[data-sl-filter] .on');
    var val = seg ? (seg.getAttribute('data-f') || '').toLowerCase() : '';
    var q = (scope.querySelector('[data-sl-filter-q]') || {}).value || '';
    q = q.toLowerCase();
    var shown = 0;
    scope.querySelectorAll('[data-sl-row]').forEach(function (r) {
      var tags = (r.getAttribute('data-f') || '').toLowerCase();
      var ok = (!val || val === 'all' || tags.split(' ').indexOf(val) >= 0) && (!q || r.textContent.toLowerCase().indexOf(q) >= 0);
      r.hidden = !ok; if (ok) shown++;
    });
    var empty = scope.querySelector('[data-sl-empty]'); if (empty) empty.hidden = shown > 0;
    var cnt = scope.querySelector('[data-sl-count]'); if (cnt) cnt.textContent = shown;
  }
  document.addEventListener('click', function (e) {
    var b = e.target.closest('.sl-seg[data-sl-filter] button, .sl-seg[data-sl-filter] a, [data-sl-filter-seg] button');
    if (!b) return;
    e.preventDefault();
    var seg = b.closest('.sl-seg, [data-sl-filter-seg]');
    seg.querySelectorAll('button, a').forEach(function (x) { x.classList.toggle('on', x === b); });
    applyFilter(seg.closest('[data-sl-scope]') || document);
  });
  document.addEventListener('input', function (e) {
    if (e.target.matches('[data-sl-filter-q]')) applyFilter(e.target.closest('[data-sl-scope]') || document);
  });

  /* ---------- toggles (role=switch) ---------- */
  document.addEventListener('click', function (e) {
    var sw = e.target.closest('.sl-toggle[role="switch"]');
    if (!sw || sw.hasAttribute('data-static') || sw.getAttribute('aria-busy') === 'true' || sw.getAttribute('aria-disabled') === 'true') return;
    var on = !sw.classList.contains('on');
    sw.classList.toggle('on', on); sw.setAttribute('aria-checked', on ? 'true' : 'false');
    var inp = sw.querySelector('input[type="hidden"]') || (sw.getAttribute('data-input') && document.querySelector(sw.getAttribute('data-input')));
    if (inp) inp.value = on ? '1' : '0';
    if (sw.hasAttribute('data-sl-save')) {
      var data = { key: sw.getAttribute('data-key') || '', value: on ? 1 : 0 };
      Array.prototype.forEach.call(sw.attributes, function (at) { if (at.name.indexOf('data-p-') === 0) data[at.name.slice(7)] = at.value; });
      sw.setAttribute('aria-busy', 'true');
      function rollback(msg) { sw.classList.toggle('on', !on); sw.setAttribute('aria-checked', String(!on)); if (inp) inp.value = on ? '0' : '1'; SL.toast(msg || 'Not saved', true); }
      SL.post(sw.getAttribute('data-sl-save'), data).then(function (j) { var ok = j.success === true || j.status === 'success'; if (!ok) rollback(j.message); else if (j.message) SL.toast(j.message); })
        .catch(function (err) { rollback(err.message || SL.netError); }).finally(function () { sw.removeAttribute('aria-busy'); });
    }
  });
  document.querySelectorAll('.sl-toggle[role="switch"]').forEach(function (sw) { if (sw.hasAttribute('data-static')) { sw.setAttribute('aria-disabled', 'true'); sw.tabIndex = -1; } else if (!sw.hasAttribute('tabindex')) sw.tabIndex = 0; });
  document.addEventListener('keydown', function (e) { if ((e.key === ' ' || e.key === 'Enter') && e.target.matches('.sl-toggle[role="switch"]')) { e.preventDefault(); e.target.click(); } });

  /* ---------- copy to clipboard ---------- */
  document.addEventListener('click', function (e) {
    var c = e.target.closest('[data-sl-copy]');
    if (!c) return; e.preventDefault();
    if (!navigator.clipboard) { SL.toast('Clipboard access is unavailable in this browser.', true); return; }
    var v = c.getAttribute('data-sl-copy');
    navigator.clipboard.writeText(v).then(function () { SL.toast(v && v.length <= 30 ? 'Copied ' + v : 'Copied'); }).catch(function () { SL.toast('Could not copy. Please select and copy the text.', true); });
  });

  /* ---------- table sort ---------- */
  document.addEventListener('click', function (e) {
    var th = e.target.closest('th[data-sort]');
    if (!th) return;
    var table = th.closest('table'), idx = Array.prototype.indexOf.call(th.parentNode.children, th);
    var dir = th.getAttribute('aria-sort') === 'ascending' ? -1 : 1;
    th.parentNode.querySelectorAll('th').forEach(function (x) { x.removeAttribute('aria-sort'); });
    th.setAttribute('aria-sort', dir === 1 ? 'ascending' : 'descending');
    var tb = table.tBodies[0], rows = Array.prototype.slice.call(tb.rows);
    rows.sort(function (a, b) {
      var x = a.cells[idx] ? a.cells[idx].textContent.trim() : '', y = b.cells[idx] ? b.cells[idx].textContent.trim() : '';
      var nx = parseFloat(x.replace(/[^0-9.\-]/g, '')), ny = parseFloat(y.replace(/[^0-9.\-]/g, ''));
      if (!isNaN(nx) && !isNaN(ny) && x !== '' && y !== '') return (nx - ny) * dir;
      return x.localeCompare(y) * dir;
    });
    rows.forEach(function (r) { tb.appendChild(r); });
  });

  /* ---------- print ---------- */
  document.addEventListener('click', function (e) { if (e.target.closest('[data-sl-print]')) { e.preventDefault(); window.print(); } });

  /* ---------- auto-refresh blocks ---------- */
  document.querySelectorAll('[data-sl-refresh]').forEach(function (el) {
    var every = parseInt(el.getAttribute('data-sl-refresh'), 10) || 30000, url = el.getAttribute('data-sl-src');
    if (!url) return;
    setInterval(function () { fetch(url, { credentials: 'same-origin' }).then(function (r) { return r.text(); }).then(function (t) { el.innerHTML = t; }).catch(function () {}); }, every);
  });

  /* ---------- live clock ---------- */
  document.querySelectorAll('[data-sl-clock]').forEach(function (el) {
    setInterval(function () { el.textContent = new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }); }, 30000);
  });

  /* Scrolling tables must also work without a pointer. */
  function nameTables() {
    document.querySelectorAll('.sl-tw').forEach(function (el) {
      if (el.scrollWidth > el.clientWidth + 1) {
        el.tabIndex = 0; el.setAttribute('role', 'region');
        if (!el.hasAttribute('aria-label')) el.setAttribute('aria-label', 'Scrollable table');
      } else { el.removeAttribute('tabindex'); el.removeAttribute('role'); }
    });
  }
  nameTables(); window.addEventListener('resize', nameTables);
  /* ---------- inside Swift Lane Shield (body.sl-embed): links tell the Shield where to go ----------
     A link to another page of the Shield switches the Shield's view; any other page of the app opens in
     the whole window, not inside the frame. GET forms keep the embedded mode. */
  (function () {
    if (!document.body.classList.contains('sl-embed') || window.parent === window) return;
    var post = function (m) { try { window.parent.postMessage(m, location.origin); } catch (e) {} };
    var qs = location.search.replace(/([?&])embed=shield(&|$)/, function (m, a, z) { return z ? a : ''; }).replace(/^&/, '?');
    post({ shield: 'page', href: location.pathname.split('/').pop() + qs, title: document.title });
    document.addEventListener('click', function (e) {
      var a = e.target.closest && e.target.closest('a[href]');
      if (!a || e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || a.target === '_blank' || a.hasAttribute('download')) return;
      var raw = a.getAttribute('href') || '';
      if (raw.charAt(0) === '#' || /^(javascript|mailto|tel):/i.test(raw)) return;
      var u; try { u = new URL(a.href, location.href); } catch (x) { return; }
      if (u.origin !== location.origin) return;
      var file = u.pathname.split('/').pop();
      if (file === location.pathname.split('/').pop()) return; // same page: let it load in the frame
      e.preventDefault();
      post({ shield: 'go', href: file + u.search + u.hash });
    }, true);
    document.querySelectorAll('form').forEach(function (f) {
      if ((f.getAttribute('method') || 'get').toLowerCase() !== 'get' || f.querySelector('input[name=embed]')) return;
      var i = document.createElement('input'); i.type = 'hidden'; i.name = 'embed'; i.value = 'shield'; f.appendChild(i);
    });
  })();
  /* ---------- masonry engine: short cards stack up instead of leaving holes ----------
     Applies to .sl-masonry, .hb-g, the 12-column widget grids (.swl-ops-widgets, whose cards
     span full / half / third) and anything marked data-masonry. Each card gets
     grid-row-end:span <its height> on 1px rows, so the browser's own placement packs them;
     full-width cards still sit on their own row. Grids and cards added later (AJAX-drawn pages)
     are picked up automatically, and every change is laid out once per frame.
     A grid opts out with data-masonry="off"; window.SLMasonry.refresh() forces a pass. */
  (function () {
    var sel = '.sl-masonry,.hb-g,.swl-ops-widgets,[data-masonry]';
    var dirty = new Set(), queued = false, seen = new WeakSet();
    var ro = window.ResizeObserver ? new ResizeObserver(function (es) {
      es.forEach(function (e) { var g = e.target.matches(sel) ? e.target : e.target.parentElement; if (g && g.matches(sel)) mark(g); });
    }) : null;
    function off(g) { return g.getAttribute('data-masonry') === 'off'; }
    function reset(g, kids) {
      g.classList.remove('is-masonry');
      kids.forEach(function (k) { k.style.gridRowEnd = ''; k.style.minHeight = ''; });
    }
    function lay(g) {
      if (!g.isConnected) return;
      var kids = Array.prototype.filter.call(g.children, function (k) { return k.offsetParent !== null || getComputedStyle(k).position === 'fixed'; });
      if (off(g) || kids.length < 2) { reset(g, Array.prototype.slice.call(g.children)); return; }
      var gw = g.getBoundingClientRect().width;
      /* one column (phone, or every card full width): nothing to pack */
      if (kids.every(function (k) { return k.getBoundingClientRect().width >= gw - 2; })) { reset(g, kids); return; }
      var cs = getComputedStyle(g), gap = parseFloat(cs.rowGap) || parseFloat(cs.columnGap) || 16;
      kids.forEach(function (k) { k.style.minHeight = ''; });
      var hs = kids.map(function (k) { return k.getBoundingClientRect().height; }); /* read all, then write all */
      g.classList.add('is-masonry');
      kids.forEach(function (k, i) { k.style.gridRowEnd = 'span ' + Math.max(1, Math.ceil(hs[i] + gap)); });
      /* even out the bottom edge: a card with nothing below it in any column it covers grows
         to the lowest card (a full-width card higher up is never stretched) */
      var rs = kids.map(function (k) { return k.getBoundingClientRect(); });
      var bottom = Math.max.apply(null, rs.map(function (r) { return r.bottom; }));
      rs.forEach(function (r, i) {
        var below = rs.some(function (q, j) { return j !== i && q.top >= r.bottom - 1 && q.left < r.right - 1 && r.left < q.right - 1; });
        var d = bottom - r.bottom;
        if (!below && d > 1 && d < 1200) kids[i].style.minHeight = Math.round(r.height + d) + 'px';
      });
    }
    function flush() {
      queued = false;
      var gs = Array.from(dirty); dirty.clear();
      gs.forEach(lay);
    }
    function mark(g) { dirty.add(g); if (!queued) { queued = true; requestAnimationFrame(flush); } }
    function watch(g) {
      if (!seen.has(g)) { seen.add(g); if (ro) ro.observe(g); }
      if (ro) Array.prototype.forEach.call(g.children, function (k) { if (!seen.has(k)) { seen.add(k); ro.observe(k); } });
      mark(g);
    }
    function scan(root) {
      if (root.nodeType !== 1) return;
      if (root.matches(sel)) watch(root);
      Array.prototype.forEach.call(root.querySelectorAll(sel), watch);
    }
    scan(document.body);
    if (window.MutationObserver) {
      new MutationObserver(function (ms) {
        ms.forEach(function (m) {
          if (m.type === 'attributes') { if (m.target.matches(sel)) watch(m.target); return; }
          if (m.target.nodeType === 1 && m.target.matches(sel)) watch(m.target);
          m.addedNodes.forEach(scan);
        });
      }).observe(document.body, { childList: true, subtree: true, attributes: true, attributeFilter: ['data-masonry'] });
    }
    window.addEventListener('load', function () { scan(document.body); });
    if (document.fonts && document.fonts.ready) document.fonts.ready.then(function () { scan(document.body); });
    window.SLMasonry = { refresh: function (el) { scan(el || document.body); } };
  })();
  /* ---------- balance side-by-side columns (.split, .fr-split, .mt, .sl-balance, card grids) ----------
     Cards sharing a row end on the same line. A short companion column next to a very long one
     becomes sticky instead of being stretched into a big empty card. Layout only; no content change. */
  (function () {
    var sel = '.split,.fr-split,.mt,.au,.dt,.eb,.nc-wrap,.ix,.ho,.sl-balance,.cpx-featured-grid,.grid.cols2,.grid.cols3';
    var STRETCH_MAX = 720;
    function cardish(e) {
      var s = getComputedStyle(e);
      return s.borderTopWidth !== '0px' || (s.backgroundColor !== 'rgba(0, 0, 0, 0)' && s.backgroundColor !== 'transparent');
    }
    function lastCard(e) {
      for (var i = 0; i < 6 && e; i++) {
        if (/^(INPUT|SELECT|TEXTAREA|BUTTON|LABEL|A|TABLE|IMG|SVG|CANVAS|FORM)$/i.test(e.tagName) && !cardish(e)) return null;
        if (e.offsetHeight < 80) return null;
        if (cardish(e)) return e;
        /* walk back past small trailing notes/buttons to the last real card */
        var kids = Array.prototype.filter.call(e.children, function (k) { return k.offsetParent !== null; }), next = null;
        for (var j = kids.length - 1; j >= 0; j--) { if (kids[j].offsetHeight >= 80) { next = kids[j]; break; } }
        e = next;
      }
      return null;
    }
    function topOffset() {
      var t = document.querySelector('.sl-top');
      return t && getComputedStyle(t).position === 'sticky' ? t.offsetHeight + 12 : 16;
    }
    function bal(c) {
      var kids = Array.prototype.filter.call(c.children, function (k) { return k.offsetParent !== null && k.offsetHeight > 40; });
      if (kids.length < 2) return;
      var rows = {};
      kids.forEach(function (k) { var r = k.getBoundingClientRect(), key = Math.round(r.top / 4); (rows[key] = rows[key] || []).push({ k: k, r: r }); });
      Object.keys(rows).forEach(function (key) {
        var row = rows[key]; if (row.length < 2) return;
        var bottom = Math.max.apply(null, row.map(function (x) { return x.r.bottom; }));
        row.forEach(function (x) {
          var d = bottom - x.r.bottom; if (d < 2) return;
          if (d > STRETCH_MAX) {
            var t = topOffset();
            x.k.style.position = 'sticky'; x.k.style.top = t + 'px'; x.k.style.alignSelf = 'flex-start';
            /* taller than the screen: cap it and let it scroll inside, so it stays reachable */
            if (x.r.height > window.innerHeight - t - 16) { x.k.style.maxHeight = (window.innerHeight - t - 16) + 'px'; x.k.style.overflowY = 'auto'; }
            touched.push(x.k);
            return;
          }
          var card = lastCard(x.k); if (!card) return;
          var cr = card.getBoundingClientRect();
          card.style.minHeight = Math.round(Math.max(cr.height, cr.height + (bottom - cr.bottom))) + 'px';
          touched.push(card);
        });
      });
    }
    var list = Array.prototype.filter.call(document.querySelectorAll(sel), function (g) { return !g.matches('[data-masonry]:not([data-masonry="off"]),.sl-masonry'); }); /* masonry grids pack themselves */
    if (!list.length) return;
    var pending = false, touched = [];
    function all() {
      pending = false;
      touched.forEach(function (e) { e.style.minHeight = ''; e.style.position = ''; e.style.top = ''; e.style.alignSelf = ''; e.style.maxHeight = ''; e.style.overflowY = ''; });
      touched = [];
      Array.prototype.forEach.call(list, bal);
    }
    function soon() { if (!pending) { pending = true; requestAnimationFrame(all); } }
    all();
    window.addEventListener('load', soon);
    window.addEventListener('resize', soon);
    if (window.ResizeObserver) {
      var last = new WeakMap();
      var ro = new ResizeObserver(function (es) {
        var changed = es.some(function (e) { var w = Math.round(e.contentRect.width); var p = last.get(e.target); last.set(e.target, w); return p !== undefined && p !== w; });
        if (changed) soon();
      });
      Array.prototype.forEach.call(list, function (c) { ro.observe(c); });
    }
    document.addEventListener('click', function () { setTimeout(soon, 60); });
  })();
})();

// Keep native details keyboard behavior while animating sidebar groups both ways.
// The sidebar is an accordion: opening a group closes every other one.
(function () {
  var groups = Array.prototype.slice.call(document.querySelectorAll('details.sl-nav-group'));
  var closers = new Map();
  function closeOthers(keep) { groups.forEach(function (g) { if (g !== keep && g.open) { var c = closers.get(g); c ? c() : (g.open = false); } }); }
  document.addEventListener('toggle', function (e) {
    if (e.target.classList && e.target.classList.contains('sl-nav-group') && e.target.open) closeOthers(e.target);
  }, true);
  groups.forEach(function (group) {
    var summary = group.querySelector('summary'), animation = null, expanded = group.open;
    function collapse() {
      if (!group.open) return;
      if (window.matchMedia('(prefers-reduced-motion: reduce)').matches || !group.animate) { group.open = false; return; }
      if (animation) animation.cancel();
      expanded = false;
      var from = group.getBoundingClientRect().height, to = summary.getBoundingClientRect().height;
      group.style.overflow = 'hidden';
      animation = group.animate([{ height: from + 'px' }, { height: to + 'px' }], { duration: 240, easing: 'cubic-bezier(.2,.8,.2,1)' });
      animation.onfinish = function () { group.open = false; group.style.overflow = ''; animation = null; };
    }
    closers.set(group, collapse);
    summary.addEventListener('click', function (event) {
      if (!group.open) closeOthers(group);
      if (window.matchMedia('(prefers-reduced-motion: reduce)').matches || !group.animate) return;
      event.preventDefault();
      var from = group.getBoundingClientRect().height;
      expanded = animation ? !expanded : !group.open;
      if (animation) { animation.cancel(); animation = null; }
      group.open = true;
      var to = expanded ? group.getBoundingClientRect().height : summary.getBoundingClientRect().height;
      group.style.overflow = 'hidden';
      animation = group.animate([{ height: from + 'px' }, { height: to + 'px' }], { duration: 240, easing: 'cubic-bezier(.2,.8,.2,1)' });
      animation.onfinish = function () {
        group.open = expanded;
        group.style.overflow = '';
        animation = null;
      };
    });
  });
  /* Carrier picker (helpers/carrier_logos.php cdp_carrierPicker): logo tiles over a visually hidden
     <select> that stays the form field. Clicking a tile sets the select and fires change/input; any
     script that sets select.value (or selectedIndex) moves the tiles too, so existing code just works. */
  (function () {
    var valueDesc = Object.getOwnPropertyDescriptor(HTMLSelectElement.prototype, 'value');
    var indexDesc = Object.getOwnPropertyDescriptor(HTMLSelectElement.prototype, 'selectedIndex');
    function opts(root) { return Array.prototype.slice.call(root.querySelectorAll('[data-carpick-v]')); }
    function sync(root) {
      if (!root) return;
      var sel = root.querySelector('select'); if (!sel) return;
      var v = valueDesc.get.call(sel), any = false;
      opts(root).forEach(function (b) {
        var on = b.getAttribute('data-carpick-v') === v;
        if (on) any = true;
        b.classList.toggle('on', on); b.setAttribute('aria-checked', on ? 'true' : 'false'); b.tabIndex = on ? 0 : -1;
      });
      if (!any) { var first = opts(root).filter(function (b) { return !b.hidden; })[0]; if (first) first.tabIndex = 0; }
      if (v) root.classList.remove('is-invalid');
    }
    function bind(root) {
      if (root.__carpick) return; root.__carpick = true;
      var sel = root.querySelector('select'); if (!sel) return;
      try {
        Object.defineProperty(sel, 'value', { configurable: true, get: function () { return valueDesc.get.call(this); }, set: function (v) { valueDesc.set.call(this, v); sync(root); } });
        Object.defineProperty(sel, 'selectedIndex', { configurable: true, get: function () { return indexDesc.get.call(this); }, set: function (i) { indexDesc.set.call(this, i); sync(root); } });
      } catch (e) { /* the change listener below still keeps the tiles right */ }
      sel.addEventListener('invalid', function (e) {
        // The select is hidden: show the error on the tiles and put focus there, not on the select.
        e.preventDefault();
        root.classList.add('is-invalid');
        var t = root.querySelector('[data-carpick-v]:not([hidden]):not(:disabled)');
        if (t) { root.scrollIntoView({ block: 'center', behavior: 'smooth' }); setTimeout(function () { t.focus({ preventScroll: true }); }, 0); }
        if (SL.toast) SL.toast('Choose the carrier', true);
      });
      sync(root);
    }
    function pick(b) {
      var root = b.closest('[data-carpick]'), sel = root && root.querySelector('select');
      if (!sel || b.disabled || sel.disabled) return;
      var v = b.getAttribute('data-carpick-v');
      if (valueDesc.get.call(sel) !== v) {
        valueDesc.set.call(sel, v); sync(root);
        sel.dispatchEvent(new Event('input', { bubbles: true }));
        sel.dispatchEvent(new Event('change', { bubbles: true }));
      } else sync(root);
    }
    function scan(el) { (el || document).querySelectorAll('[data-carpick]').forEach(bind); }
    document.addEventListener('click', function (e) { var b = e.target.closest && e.target.closest('[data-carpick-v]'); if (b) { e.preventDefault(); pick(b); b.focus(); } });
    document.addEventListener('change', function (e) { if (e.target.matches && e.target.matches('[data-carpick] > select')) sync(e.target.closest('[data-carpick]')); });
    function visible(root) { return opts(root).filter(function (x) { return !x.hidden && !x.disabled; }); }
    // Tiles per row, from their positions on screen (the grid reflows with the width).
    function perRow(list) { var top = list[0].offsetTop, n = 0; while (n < list.length && list[n].offsetTop === top) n++; return Math.max(1, n); }
    document.addEventListener('keydown', function (e) {
      // Enter in "Find a carrier" picks the match instead of submitting the form with the old carrier.
      if (e.key === 'Enter' && e.target.matches && e.target.matches('[data-carpick-q]')) {
        e.preventDefault();
        var root = e.target.closest('[data-carpick]'), q = e.target.value.trim().toLowerCase();
        var hits = visible(root).filter(function (x) { return q === '' || x.getAttribute('data-name').indexOf(q) >= 0; });
        if (hits.length) { pick(hits[0]); hits[0].focus(); }
        return;
      }
      var b = e.target.closest && e.target.closest('[data-carpick-v]'); if (!b) return;
      if (e.key === ' ' || e.key === 'Enter') { e.preventDefault(); pick(b); return; }
      var list = visible(b.closest('[data-carpick]')), i = list.indexOf(b), n = list.length;
      if (!n || i < 0) return;
      var cols = perRow(list), next;
      switch (e.key) {
        case 'ArrowRight': next = list[(i + 1) % n]; break;
        case 'ArrowLeft': next = list[(i - 1 + n) % n]; break;
        case 'ArrowDown': next = list[Math.min(n - 1, i + cols)]; break;
        case 'ArrowUp': next = list[Math.max(0, i - cols)]; break;
        case 'Home': next = list[0]; break;
        case 'End': next = list[n - 1]; break;
        default: return;
      }
      e.preventDefault();
      pick(next); next.focus();
    });
    document.addEventListener('input', function (e) {
      if (!e.target.matches || !e.target.matches('[data-carpick-q]')) return;
      var root = e.target.closest('[data-carpick]'), q = e.target.value.trim().toLowerCase();
      opts(root).forEach(function (b) { b.hidden = q !== '' && b.getAttribute('data-name').indexOf(q) < 0 && !b.classList.contains('on'); });
    });
    SL.carpick = { scan: scan, sync: function (el) { sync(el && el.closest ? el.closest('[data-carpick]') || el : el); } };
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', function () { scan(); }); else scan();
    // Pickers added later (dialogs, AJAX-loaded forms): at most one look per frame, however much the page changes.
    var pending = 0;
    new MutationObserver(function () {
      if (pending) return;
      pending = requestAnimationFrame(function () { pending = 0; document.querySelectorAll('[data-carpick]').forEach(function (r) { if (!r.__carpick) bind(r); }); });
    }).observe(document.documentElement, { childList: true, subtree: true });
  })();
  // ---- dangerous goods switch and its optional tags (helpers/dg_tags.php) ----
  (function () {
    function addTyped(inp) {
      var v = inp.value.replace(/[,<>]+/g, ' ').replace(/\s+/g, ' ').trim(); inp.value = '';
      if (!v) return;
      var list = inp.closest('[data-dg-list]'), boxes = list.querySelectorAll('.sl-dgt input');
      for (var i = 0; i < boxes.length; i++) if (boxes[i].value.toLowerCase() === v.toLowerCase()) { boxes[i].checked = true; return; }
      var chip = list.querySelector('.sl-dgt').cloneNode(true), cb = chip.querySelector('input'), sp = chip.querySelector('span');
      cb.setAttribute('value', v); cb.checked = true;
      sp.querySelector('.ic').className = 'ic ic-sm i-dg-tag'; sp.lastChild.textContent = v;
      list.insertBefore(chip, inp.parentNode);
    }
    document.addEventListener('change', function (e) {
      var t = e.target; if (!t.matches) return;
      if (t.matches('[data-dg-flag]')) {
        var root = t.closest('[data-dg]'), tags = root.querySelector('[data-dg-tags]');
        root.classList.toggle('on', t.checked); if (tags) tags.hidden = !t.checked;
      } else if (t.matches('[data-dg-new]')) addTyped(t);
    });
    document.addEventListener('keydown', function (e) {
      if ((e.key === 'Enter' || e.key === ',') && e.target.matches && e.target.matches('[data-dg-new]')) { e.preventDefault(); addTyped(e.target); }
    });
  })();
})();
