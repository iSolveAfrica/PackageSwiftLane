/* Live tracking console: list selection, filters, search and tabs (views/sl/pages/partials/track_console.php). */
(function () {
  'use strict';
  if (window.slTrackConsole) return;
  window.slTrackConsole = true;

  function tabOf(tc) {
    var on = tc.querySelector('[data-tc-tab].on');
    return on ? on.getAttribute('data-tc-tab') : 'overview';
  }

  function select(tc, key) {
    tc.querySelectorAll('[data-tc-key]').forEach(function (c) {
      var on = c.getAttribute('data-tc-key') === key;
      c.classList.toggle('on', on);
      c.setAttribute('aria-selected', on ? 'true' : 'false');
    });
    var body = null;
    tc.querySelectorAll('[data-tc-body]').forEach(function (b) {
      var on = b.getAttribute('data-tc-body') === key;
      b.classList.toggle('on', on);
      if (on) body = b;
    });
    tc.querySelectorAll('[data-tc-geo]').forEach(function (g) {
      g.classList.toggle('on', g.getAttribute('data-tc-geo') === key);
    });
    var open = tc.querySelector('[data-tc-open]');
    if (open && body) open.setAttribute('href', body.getAttribute('data-href'));
    showTab(tc, tabOf(tc));
    var box = tc.querySelector('[data-tc-inline]');
    if (box && !box.hidden) showDetails(tc, true);
  }

  function showTab(tc, tab) {
    tc.querySelectorAll('[data-tc-tab]').forEach(function (t) {
      var on = t.getAttribute('data-tc-tab') === tab;
      t.classList.toggle('on', on);
      t.setAttribute('aria-selected', on ? 'true' : 'false');
    });
    tc.querySelectorAll('[data-tc-body].on [data-tc-sec]').forEach(function (s) {
      s.classList.toggle('on', s.getAttribute('data-tc-sec') === tab);
    });
  }

  // "Details & actions" opens on the page, in the panel under the tabs (no pop-up):
  // the selected record's details, edit and every action the role allows.
  function showDetails(tc, on) {
    var box = tc.querySelector('[data-tc-inline]'), body = tc.querySelector('[data-tc-body].on'), tpl = body && body.querySelector('template[data-tc-pop]');
    var btn = tc.querySelector('[data-tc-pop-open]');
    if (!box) return;
    if (on === undefined) on = box.hidden;
    if (on && tpl) {
      box.textContent = '';
      box.appendChild(tpl.content.cloneNode(true));
    }
    box.hidden = !(on && tpl);
    tc.classList.toggle('tc--details', !box.hidden);
    if (btn) btn.setAttribute('aria-expanded', box.hidden ? 'false' : 'true');
  }

  function filter(tc) {
    var fb = tc.querySelector('[data-tc-f].on');
    var f = fb ? fb.getAttribute('data-tc-f') : 'all';
    var q = ((tc.querySelector('[data-tc-q]') || {}).value || '').trim().toLowerCase();
    var firstVisible = null, selVisible = false, shown = 0;
    tc.querySelectorAll('[data-tc-key]').forEach(function (c) {
      var ok = (f === 'all' || (f === 'late' ? c.getAttribute('data-late') === '1' : f === 'con' ? c.getAttribute('data-kind') === 'consolidation' : c.getAttribute('data-mode') === f)) &&
        (!q || (c.getAttribute('data-text') || '').indexOf(q) !== -1);
      c.hidden = !ok;
      if (ok) { shown++; if (!firstVisible) firstVisible = c; if (c.classList.contains('on')) selVisible = true; }
    });
    var empty = tc.querySelector('[data-tc-empty]');
    if (empty) {
      empty.hidden = shown > 0;
      if (!shown && q) empty.textContent = 'Nothing on screen matches “' + q + '”.' + (tc.getAttribute('data-tc-search') && q.length >= 2 ? ' Searching all shipments…' : '');
    }
    if (firstVisible && !selVisible) select(tc, firstVisible.getAttribute('data-tc-key'));
    hint(tc, '');
    // nothing on screen matches: look through every shipment on the server
    if (!shown && q.length >= 2) serverSearchSoon(tc, q);
    // search cleared after a server search: bring the normal list back
    if (!q && tc.getAttribute('data-tc-server-q')) serverSearchSoon(tc, '');
    return shown;
  }

  function hint(tc, text) {
    var h = tc.querySelector('[data-tc-hint]');
    if (!h) return;
    h.textContent = text;
    h.hidden = !text;
  }

  var timer = null, originals = {};
  function serverSearchSoon(tc, q) {
    clearTimeout(timer);
    timer = setTimeout(function () { serverSearch(tc, q); }, 450);
  }

  // Full search: ask the server (live_tracking.php?q=…) and put its results, map included, in place of this console.
  function serverSearch(tc, q) {
    var url = tc.getAttribute('data-tc-search');
    if (!url || !window.fetch || !window.DOMParser) return;
    if ((tc.getAttribute('data-tc-server-q') || '') === q.toLowerCase() && q) return;
    if (!q && originals[tc.id]) {   // cleared: put the original list back
      var holder = document.createElement('div');
      holder.innerHTML = originals[tc.id];
      var back = holder.firstElementChild;
      (document.getElementById(tc.id) || tc).replaceWith(back);
      delete originals[tc.id];
      var bi = back.querySelector('[data-tc-q]'); if (bi) { bi.value = ''; bi.focus(); }
      if (window.slTrackRealInit) window.slTrackRealInit(back);
      return;
    }
    hint(tc, q ? 'Searching all shipments for “' + q + '”…' : 'Loading…');
    var qs = '?q=' + encodeURIComponent(q);
    fetch(url + qs, { credentials: 'same-origin', headers: { 'Accept': 'text/html' } })
      .then(function (r) { if (!r.ok) throw new Error(r.status); return r.text(); })
      .then(function (html) {
        var cur = document.getElementById(tc.id) || tc;
        var input = cur.querySelector('[data-tc-q]');
        if (input && input.value.trim().toLowerCase() !== q.toLowerCase()) return;   // the person kept typing
        var doc = new DOMParser().parseFromString(html, 'text/html');
        var fresh = doc.querySelector('[data-tc]');
        if (!fresh) {   // the server found nothing (its page shows no list at all)
          cur.setAttribute('data-tc-server-q', q.toLowerCase());
          var em0 = cur.querySelector('[data-tc-empty]');
          if (em0) { em0.hidden = false; em0.textContent = 'No shipment matches “' + q + '”.'; }
          hint(cur, '');
          return;
        }
        fresh.id = cur.id;
        fresh.setAttribute('data-tc-search', url);
        if (q) fresh.setAttribute('data-tc-server-q', q.toLowerCase()); else fresh.removeAttribute('data-tc-server-q');
        cur.replaceWith(document.importNode(fresh, true));
        var now = document.getElementById(fresh.id);
        var inp = now.querySelector('[data-tc-q]');
        if (inp) { inp.value = q; inp.focus(); try { inp.setSelectionRange(q.length, q.length); } catch (e) { /* ignore */ } }
        var n = now.querySelectorAll('[data-tc-key]').length;
        hint(now, q ? (n ? n + ' found in all shipments' : '') : '');
        var em = now.querySelector('[data-tc-empty]');
        if (em && q && !n) { em.hidden = false; em.textContent = 'No shipment matches “' + q + '”.'; }
        if (window.slTrackRealInit) window.slTrackRealInit(now);
      })
      .catch(function () { hint(document.getElementById(tc.id) || tc, 'Search failed. Check the connection and try again.'); });
  }

  document.addEventListener('click', function (e) {
    var tc = e.target.closest('[data-tc]');
    if (!tc) return;
    if (e.target.closest('[data-tc-close]')) { showDetails(tc, false); return; }
    var card = e.target.closest('[data-tc-key]');
    // Consolidations: a card opens the record's own page (new tab with Ctrl / Cmd / middle click)
    if (card && card.hasAttribute('data-tc-nav')) {
      var url = card.getAttribute('data-tc-nav');
      if (e.ctrlKey || e.metaKey || e.shiftKey) window.open(url, '_blank'); else location.href = url;
      return;
    }
    if (card) { select(tc, card.getAttribute('data-tc-key')); return; }   // the panel and map change on screen
    if (e.target.closest('[data-tc-pop-open]')) { showDetails(tc); return; }
    var tab = e.target.closest('[data-tc-tab]');
    if (tab) { showDetails(tc, false); showTab(tc, tab.getAttribute('data-tc-tab')); return; }
    var f = e.target.closest('[data-tc-f]');
    if (f) {
      tc.querySelectorAll('[data-tc-f]').forEach(function (b) { b.classList.toggle('on', b === f); });
      filter(tc);
    }
  });
  // hovering an "open on click" card previews it on the map and in the panel
  document.addEventListener('mouseover', function (e) {
    var card = e.target.closest && e.target.closest('[data-tc-nav]');
    if (card && !card.classList.contains('on')) select(card.closest('[data-tc]'), card.getAttribute('data-tc-key'));
  });
  document.addEventListener('auxclick', function (e) {
    var card = e.button === 1 && e.target.closest && e.target.closest('[data-tc-nav]');
    if (card) window.open(card.getAttribute('data-tc-nav'), '_blank');
  });
  document.addEventListener('input', function (e) {
    if (!e.target.matches('[data-tc-q]')) return;
    var t0 = e.target.closest('[data-tc]');
    if (t0.getAttribute('data-tc-search') && !originals[t0.id] && !t0.getAttribute('data-tc-server-q')) {
      var snap = t0.cloneNode(true), si = snap.querySelector('[data-tc-q]');
      if (si) si.setAttribute('value', '');
      originals[t0.id] = snap.outerHTML;   // the list exactly as the page first showed it
    }
    if (e.target.matches('[data-tc-q]')) filter(t0);
  });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Enter' && e.target.matches && e.target.matches('[data-tc-q]')) {
      e.preventDefault();
      var t = e.target.closest('[data-tc]');
      clearTimeout(timer);
      t.removeAttribute('data-tc-server-q');
      serverSearch(t, e.target.value.trim());
      return;
    }
    var card = e.target.closest && e.target.closest('[data-tc-key]');
    if (!card || (e.key !== 'ArrowDown' && e.key !== 'ArrowUp')) return;
    e.preventDefault();
    var list = Array.prototype.filter.call(card.parentNode.querySelectorAll('[data-tc-key]'), function (c) { return !c.hidden; });
    var next = list[list.indexOf(card) + (e.key === 'ArrowDown' ? 1 : -1)];
    if (next) { next.focus(); select(next.closest('[data-tc]'), next.getAttribute('data-tc-key')); }
  });
})();
