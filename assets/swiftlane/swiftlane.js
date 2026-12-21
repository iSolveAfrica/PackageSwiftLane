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

  /* ---------- toast ---------- */
  var toastTimer;
  SL.toast = function (msg, bad) {
    var el = document.getElementById('sl-toast');
    if (!el) return;
    el.textContent = msg; el.classList.toggle('bad', !!bad); el.hidden = false;
    clearTimeout(toastTimer); toastTimer = setTimeout(function () { el.hidden = true; }, 4000);
  };

  /* ---------- CSRF + fetch helpers ---------- */
  function csrf() {
    var m = document.querySelector('meta[name="csrf-token"]'), p = document.querySelector('meta[name="csrf-param"]');
    return { token: m ? m.content : '', param: p ? p.content : 'csrf_token' };
  }
  /* Legacy endpoints answer with Bootstrap alert HTML instead of JSON: read it as a result. */
  SL.fromHtml = function (html, httpOk) {
    var box = document.createElement('div'); box.innerHTML = html;
    var bad = !httpOk || !!box.querySelector('.alert-danger, .alert-warning, .error') || !box.querySelector('.alert-success, .success');
    var items = Array.prototype.map.call(box.querySelectorAll('li'), function (li) { return li.textContent.trim(); }).filter(Boolean);
    var text = items.length ? items.join(' · ') : box.textContent.replace(/\s+/g, ' ').trim();
    if (!text) text = bad ? 'The server returned an unexpected response. Please try again.' : 'Saved';
    return { success: !bad, message: text.slice(0, 300) };
  };
  SL.post = function (url, data) {
    var c = csrf(), body;
    if (data instanceof FormData) { body = data; body.append(c.param, c.token); }
    else { body = new URLSearchParams(); Object.keys(data || {}).forEach(function (k) { body.append(k, data[k]); }); body.append(c.param, c.token); }
    return fetch(url, { method: 'POST', body: body, headers: { 'X-CSRF-Token': c.token, 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
      .then(function (r) {
        if (r.redirected && /\/(login|auth-otp)\.php(?:[?#]|$)/.test(r.url)) throw new Error('Your session expired. Sign in again before saving.');
        return r.text().then(function (t) {
          var j; try { j = JSON.parse(t); } catch (e) { j = SL.fromHtml(t, r.ok); }
          if (!j || typeof j !== 'object') j = { success: false, message: 'The server returned an unexpected response. Please try again.' };
          if (!r.ok) { j.success = false; j.ok = false; j.status = 'error'; }
          return j;
        });
      });
  };
  SL.get = function (url, params) {
    var u = new URL(url, location.href); Object.keys(params || {}).forEach(function (k) { u.searchParams.set(k, params[k]); });
    return fetch(u, { headers: { 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' }).then(function (r) { return r.json(); });
  };

  /* ---------- forms: data-sl-form posts via fetch, shows result ---------- */
  document.addEventListener('submit', function (e) {
    var f = e.target;
    if (!f.matches('form[data-sl-form]')) return;
    e.preventDefault();
    if (f.getAttribute('aria-busy') === 'true') return;
    f.setAttribute('aria-busy', 'true');
    var btn = e.submitter || f.querySelector('[type="submit"]');
    if (btn) { btn.classList.add('loading'); btn.disabled = true; }
    f.querySelectorAll('.sl-err').forEach(function (x) { x.remove(); });
    f.querySelectorAll('.is-invalid').forEach(function (x) { x.classList.remove('is-invalid'); x.removeAttribute('aria-invalid'); });
    SL.post(f.getAttribute('action') || location.href, new FormData(f)).then(function (j) {
      var ok = j.success === true || j.status === 'success';
      var msg = j.message || (ok ? 'Saved' : 'Something went wrong');
      if (j.errors && typeof j.errors === 'object') {
        Object.keys(j.errors).forEach(function (k) {
          var inp = f.elements.namedItem(k); if (inp && !inp.tagName) inp = inp[0]; if (!inp) return;
          inp.classList.add('is-invalid');
          inp.setAttribute('aria-invalid', 'true');
          var s = document.createElement('span'); s.className = 'sl-err'; s.textContent = j.errors[k];
          (inp.closest('.sl-field') || inp.parentNode).appendChild(s);
        });
        var invalid = f.querySelector('.is-invalid'); if (invalid) invalid.focus();
      }
      SL.toast(msg, !ok);
      if (ok && j.redirect) setTimeout(function () { location.href = j.redirect; }, 300);
      else if (ok && f.hasAttribute('data-sl-reload')) setTimeout(function () { location.reload(); }, 300);
      f.dispatchEvent(new CustomEvent('sl:done', { detail: j, bubbles: true }));
    }).catch(function (err) { SL.toast(err.message || 'Network error. Please try again.', true); })
      .finally(function () { f.removeAttribute('aria-busy'); if (btn) { btn.classList.remove('loading'); btn.disabled = false; } });
  });

  /* ---------- data-sl-action: one-click POST actions (with optional confirm) ---------- */
  document.addEventListener('click', function (e) {
    var a = e.target.closest('[data-sl-action]');
    if (!a) return;
    e.preventDefault();
    if (a.getAttribute('aria-busy') === 'true' || a.disabled || a.getAttribute('aria-disabled') === 'true') return;
    var msg = a.getAttribute('data-sl-confirm');
    if (msg && !confirm(msg)) return;
    var data = {};
    Array.prototype.forEach.call(a.attributes, function (at) { if (at.name.indexOf('data-p-') === 0) data[at.name.slice(7)] = at.value; });
    a.classList.add('loading');
    a.setAttribute('aria-busy', 'true');
    SL.post(a.getAttribute('data-sl-action'), data).then(function (j) {
      var ok = j.success === true || j.status === 'success';
      SL.toast(j.message || (ok ? 'Done' : 'Failed'), !ok);
      if (ok && (a.hasAttribute('data-sl-reload') || j.reload)) setTimeout(function () { location.reload(); }, 300);
      if (ok && j.redirect) location.href = j.redirect;
      a.dispatchEvent(new CustomEvent('sl:done', { detail: j, bubbles: true }));
    }).catch(function (err) { SL.toast(err.message || 'Network error', true); }).finally(function () { a.classList.remove('loading'); a.removeAttribute('aria-busy'); });
  });

  /* ---------- confirm on plain links/forms ---------- */
  document.addEventListener('click', function (e) {
    var a = e.target.closest('a[data-sl-confirm]:not([data-sl-action])');
    if (a && !confirm(a.getAttribute('data-sl-confirm'))) e.preventDefault();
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
        var previous = dialogFocus.get(dialog); if (previous && previous.isConnected) previous.focus();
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
        .catch(function (err) { rollback(err.message || 'Network error. Please try again.'); }).finally(function () { sw.removeAttribute('aria-busy'); });
    }
  });
  document.querySelectorAll('.sl-toggle[role="switch"]').forEach(function (sw) { if (sw.hasAttribute('data-static')) { sw.setAttribute('aria-disabled', 'true'); sw.tabIndex = -1; } else if (!sw.hasAttribute('tabindex')) sw.tabIndex = 0; });
  document.addEventListener('keydown', function (e) { if ((e.key === ' ' || e.key === 'Enter') && e.target.matches('.sl-toggle[role="switch"]')) { e.preventDefault(); e.target.click(); } });

  /* ---------- copy to clipboard ---------- */
  document.addEventListener('click', function (e) {
    var c = e.target.closest('[data-sl-copy]');
    if (!c) return; e.preventDefault();
    if (!navigator.clipboard) { SL.toast('Clipboard access is unavailable in this browser.', true); return; }
    navigator.clipboard.writeText(c.getAttribute('data-sl-copy')).then(function () { SL.toast('Copied'); }).catch(function () { SL.toast('Could not copy. Please select and copy the text.', true); });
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
