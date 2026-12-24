/* Tablet app (helpers/sl_tablet.php): how the tablet is held, side panels that show a real page, and lists that change the detail beside them. */
(function () {
  'use strict';
  var app = document.getElementById('sl-app'), SL = window.SL || {};
  if (!app) return;

  /* ---- inside a side panel or split view: no Back on its first screen, and never the sign-in page in a corner ---- */
  if (app.classList.contains('tpane')) {
    if (self === top) return;
    var depth = 0; try { depth = +(frameElement.dataset.depth || 0); } catch (e) {}
    try { if (frameElement.closest('.tb-side')) document.documentElement.classList.add('tb-side-in'); } catch (e) {}
    if (depth < 2) document.querySelectorAll('[data-mx-back]').forEach(function (b) { b.remove(); });
    else document.addEventListener('click', function (e) { if (e.target.closest('[data-mx-back]')) { e.preventDefault(); frameElement.dataset.depth = depth - 2; history.back(); } }, true);
    return;
  }
  if (self !== top && !document.documentElement.classList.contains('sl-shield')) app.classList.add('framed');

  /* ---- held sideways, upright, or a small tablet ---- */
  function shape() {
    var w = innerWidth, c = app.classList;
    c.toggle('ls', w >= 1024); c.toggle('pt', w < 1024); c.toggle('md', w >= 1024 && w < 1340); c.toggle('sm', w < 760);
  }
  shape(); var was = innerWidth;
  addEventListener('resize', function () { if (innerWidth === was) return; was = innerWidth; shape(); });

  /* ---- small tablets show the list or the detail, not both ---- */
  function drill(on) { app.classList.toggle('drill', on); }
  if (/[?&]rider=\d/.test(location.search) && document.querySelector('[data-tb-drill]')) drill(true); // opened for one rider
  document.addEventListener('click', function (e) { if (e.target.closest('[data-tb-list]')) { e.preventDefault(); drill(false); } });

  /* ---- swap the parts of the page that changed: [data-tb-swap] links and search forms ---- */
  var run = 0, busy = null;
  /* a part that holds the search being typed in: everything around the search is renewed, the search stays */
  function around(p, n, act) {
    var kids = [].slice.call(p.children), k = kids.filter(function (c) { return c.contains(act); })[0];
    if (!k || k === act) return;
    var same = [].filter.call(n.children, function (c) { return c.tagName === k.tagName && c.className === k.className; })[0]; if (!same) return;
    kids.forEach(function (c) { if (c !== k) c.remove(); });
    var past = false;
    [].slice.call(n.children).forEach(function (c) { if (c === same) { past = true; return; } p.insertBefore(document.importNode(c, true), past ? null : k); });
    if (k.tagName !== 'FORM' && k.tagName !== 'LABEL') around(k, same, act);
  }
  function swap(url, o) {
    o = o || {};
    var me = ++run; if (busy) busy.abort(); busy = window.AbortController ? new AbortController() : null;
    var slow = setTimeout(function () { app.classList.add('tb-wait'); }, 180);
    return fetch(url, { credentials: 'same-origin', headers: { 'X-Requested-With': 'fetch-part' }, signal: busy ? busy.signal : undefined }).then(function (r) {
      if (!r.ok || r.redirected && new URL(r.url).pathname !== new URL(url, location.href).pathname) throw new Error('moved');
      return r.text();
    }).then(function (t) {
      if (me !== run) return;
      var doc = new DOMParser().parseFromString(t, 'text/html'), got = 0;
      document.querySelectorAll('[data-tb-part]').forEach(function (p) {
        var n = doc.querySelector('[data-tb-part="' + p.getAttribute('data-tb-part') + '"]'); if (!n) return;
        got++;
        var keep = o.keep && p.contains(document.activeElement), top = p.scrollTop, scr = {};
        if (keep) { around(p, n, document.activeElement); return; }
        p.querySelectorAll('[data-tb-scroll]').forEach(function (s) { scr[s.getAttribute('data-tb-scroll')] = s.scrollTop; });
        p.className = n.className; p.hidden = n.hidden; p.innerHTML = n.innerHTML;
        if (o.stay) p.scrollTop = top; else if (p.getAttribute('data-tb-part') !== 'list') p.scrollTop = 0;
        p.querySelectorAll('[data-tb-scroll]').forEach(function (s) { var y = scr[s.getAttribute('data-tb-scroll')]; if (y && !o.top) s.scrollTop = y; });
      });
      if (!got) throw new Error('no parts');
      /* the panels belong to the chosen record */
      var fresh = {};
      doc.querySelectorAll('#sl-app>.v2-sheet').forEach(function (s) { fresh[s.id] = s; });
      app.querySelectorAll(':scope>.v2-sheet').forEach(function (s) {
        if (s.id === 'sheet-tmenu' || s.id === 'sheet-me' || s.id === 'sheet-pane' || s.classList.contains('on')) { delete fresh[s.id]; return; }
        if (fresh[s.id]) { s.innerHTML = fresh[s.id].innerHTML; delete fresh[s.id]; } else s.remove();
      });
      Object.keys(fresh).forEach(function (k) { app.appendChild(document.importNode(fresh[k], true)); });
      if (o.push !== false) history.replaceState(history.state, '', url);
      if (o.drill) drill(true);
      if (window.slDayGrids) window.slDayGrids();
      document.dispatchEvent(new CustomEvent('tb:swap', { detail: { url: url } }));
    }).catch(function (e) { if (e.name === 'AbortError' || me !== run) return; if (o.quiet) return; location.href = url; }).then(function () { clearTimeout(slow); if (me === run) app.classList.remove('tb-wait'); });
  }
  SL.swap = swap;
  function plain(e) { return !(e.defaultPrevented || e.button || e.metaKey || e.ctrlKey || e.shiftKey); }
  document.addEventListener('click', function (e) {
    var a = e.target.closest('a[data-tb-swap]'); if (!a || !plain(e)) return;
    e.preventDefault();
    if (a.classList.contains('lr')) { var box = a.closest('[data-tb-part],.rows') || a.parentNode; box.querySelectorAll('.lr.on').forEach(function (x) { x.classList.remove('on'); x.removeAttribute('aria-current'); }); a.classList.add('on'); a.setAttribute('aria-current', 'true'); }
    swap(a.href, { drill: a.matches('.lr,[data-tb-drill]'), top: !a.matches('.lr,[data-tb-drill]') });
  });
  function formUrl(f) { var u = new URL(f.action, location.href), q = new URLSearchParams(); new FormData(f).forEach(function (v, k) { if (v !== '') q.append(k, v); }); u.search = q.toString(); return u.href; }
  document.addEventListener('change', function (e) { if (e.target.matches('select[data-tb-goto]')) swap(new URL(e.target.value, location.href).href, { top: true }); }); // the choice in a filter tile (sl_tabletFilters)
  document.addEventListener('submit', function (e) { var f = e.target; if (!f.matches('form[data-tb-swap]')) return; e.preventDefault(); clearTimeout(f._t); swap(formUrl(f), { top: true }); });
  document.addEventListener('input', function (e) { var f = e.target.closest('form[data-tb-swap]'); if (!f || e.target.type !== 'search') return; clearTimeout(f._t); f._t = setTimeout(function () { swap(formUrl(f), { keep: true, top: true }); }, 350); });
  document.addEventListener('change', function (e) { var f = e.target.closest('form[data-tb-swap]'); if (f && e.target.type !== 'search') swap(formUrl(f), { top: true }); });

  /* ---- an empty list says so once: its empty detail goes (class nolist). Not while something is typed in its search box ---- */
  function empty() {
    document.querySelectorAll('.sp2,.sp3').forEach(function (s) {
      var l = s.querySelector(':scope>[data-tb-part=list],:scope>:first-child [data-tb-part=list]'), d = s.querySelector(':scope>[data-tb-part=detail]'), box = s.querySelector(':scope>:first-child input[type=search]');
      s.classList.toggle('nolist', !!l && !l.querySelector('.lr,tbody tr') && !!l.querySelector('.none') && !!d && !!d.querySelector('.none') && !d.querySelector('form') && !s.querySelector(':scope>[data-tb-part=map]') && !(box && box.value.trim()));
    });
  }
  empty(); document.addEventListener('tb:swap', empty);

  /* ---- a real page in a side panel (a[data-tb-pane]) or beside a list (a[data-tb-frame="name"]) ---- */
  function watch(f) {
    f.dataset.depth = 0;
    f.addEventListener('load', function () {
      var p; try { p = f.contentWindow.location.pathname; } catch (e) { return; }
      if (/\/login\.php$/.test(p)) { location.reload(); return; }
      f.dataset.depth = +f.dataset.depth + 1; f.classList.remove('wait');
    });
  }
  document.querySelectorAll('iframe.tb-pane').forEach(watch);
  var pane = null;
  function openPane(url, label, from) {
    if (!pane) {
      pane = document.createElement('section'); pane.className = 'v2-sheet tb-side'; pane.id = 'sheet-pane'; pane.tabIndex = -1; pane.inert = true;
      pane.setAttribute('role', 'dialog'); pane.setAttribute('aria-modal', 'true');
      pane.innerHTML = '<button type="button" class="mx-ib tb-x" data-sheet-close aria-label="Close"><i class="ic i-x" aria-hidden="true"></i></button><iframe class="tb-pane"></iframe>';
      app.appendChild(pane); watch(pane.querySelector('iframe'));
      new MutationObserver(function () {
        if (pane.classList.contains('on') || !pane.dataset.open) return;
        delete pane.dataset.open;
        var f = pane.querySelector('iframe'), used = +f.dataset.depth > 1 || pane.dataset.acted; setTimeout(function () { if (!pane.dataset.open) f.src = 'about:blank'; }, 300);
        if (document.querySelector('[data-tb-part]')) swap(location.href, { stay: true, quiet: true, push: false }); else if (used) location.reload();
      }).observe(pane, { attributes: true, attributeFilter: ['class'] });
    }
    var f = pane.querySelector('iframe'); f.title = label; pane.setAttribute('aria-label', label); f.dataset.depth = 0; f.classList.add('wait'); f.src = url;
    pane.dataset.open = '1'; SL.sheet('pane', from);
  }
  SL.pane = openPane;
  document.addEventListener('click', function (e) {
    var a = e.target.closest('a[data-tb-pane],a[data-tb-frame]'); if (!a || !plain(e)) return;
    var name = a.getAttribute('data-tb-frame'), f = name && document.querySelector('iframe[data-tb-name="' + name + '"]');
    e.preventDefault(); e.stopImmediatePropagation();
    var label = a.getAttribute('aria-label') || a.textContent.trim().slice(0, 60);
    if (!f) { openPane(a.href, label, a); return; }
    var box = a.closest('.rows') || a.parentNode;
    box.querySelectorAll('.lr.on').forEach(function (x) { x.classList.remove('on'); x.removeAttribute('aria-current'); }); a.classList.add('on'); a.setAttribute('aria-current', 'true');
    f.dataset.depth = 0; f.classList.add('wait'); f.src = a.href; f.title = label; drill(true);
  }, true);

  /* ---- tabs: <div class="chips" data-tb-tabs> <button aria-controls="id"> ---- */
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-tb-tabs] button[aria-controls]'); if (!b) return;
    b.closest('[data-tb-tabs]').querySelectorAll('button[aria-controls]').forEach(function (x) { var on = x === b, p = document.getElementById(x.getAttribute('aria-controls')); x.classList.toggle('on', on); x.setAttribute('aria-pressed', String(on)); if (p) p.hidden = !on; });
  });

  /* ---- the rail answers at once ---- */
  document.addEventListener('click', function (e) {
    var a = e.target.closest('.tr>a[href]'); if (!a || !plain(e)) return;
    var old = app.querySelector('.tr>a.on'); if (old === a) return; if (old) old.classList.remove('on'); a.classList.add('on');
    var bar = document.createElement('div'); bar.className = 'v2-go'; bar.setAttribute('aria-hidden', 'true'); document.body.appendChild(bar);
    var t = setTimeout(back, 15000); function back() { clearTimeout(t); bar.remove(); a.classList.remove('on'); if (old) old.classList.add('on'); }
    addEventListener('pageshow', function (x) { if (x.persisted) back(); }, { once: true });
  });
  window.SL = SL;
})();
