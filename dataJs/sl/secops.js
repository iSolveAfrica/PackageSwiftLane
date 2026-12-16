/* Security & DevOps module bar: group menus and the Ctrl+K jump box (views/sl/inc/secops_bar.php). */
(function () {
  'use strict';
  var bar = document.querySelector('[data-so]');
  if (!bar) return;
  var groups = bar.querySelectorAll('.so-g');
  function closeAll(except) {
    groups.forEach(function (g) { if (g !== except) { g.classList.remove('open'); var b = g.querySelector('[data-so-g]'); if (b) b.setAttribute('aria-expanded', 'false'); } });
  }
  groups.forEach(function (g) {
    var b = g.querySelector('[data-so-g]');
    b.addEventListener('click', function (e) {
      e.stopPropagation();
      var open = !g.classList.contains('open');
      closeAll(g);
      g.classList.toggle('open', open);
      b.setAttribute('aria-expanded', open ? 'true' : 'false');
      if (open) { var f = g.querySelector('.so-drop a'); if (f) f.focus(); }
    });
    g.addEventListener('keydown', function (e) {
      var links = Array.prototype.slice.call(g.querySelectorAll('.so-drop a'));
      var i = links.indexOf(document.activeElement);
      if (e.key === 'ArrowDown') { e.preventDefault(); (links[i + 1] || links[0]).focus(); }
      if (e.key === 'ArrowUp') { e.preventDefault(); (links[i - 1] || links[links.length - 1]).focus(); }
      if (e.key === 'Escape') { closeAll(); b.focus(); }
    });
  });
  document.addEventListener('click', function (e) { if (!bar.contains(e.target)) closeAll(); });

  // ---- jump box
  var items = [];
  try { items = JSON.parse(bar.querySelector('[data-so-items]').textContent || '[]'); } catch (e) {}
  var logs = bar.getAttribute('data-so-logs') || '';
  var dlg = document.createElement('div');
  dlg.className = 'so-dlg'; dlg.hidden = true;
  dlg.innerHTML = '<div class="so-dlg-box" role="dialog" aria-modal="true" aria-label="Jump to a page"><label class="so-dlg-in"><i class="ic i-search" aria-hidden="true"></i><input type="search" placeholder="Go to a page, or search logs, shipments, people…" aria-label="Search"></label><ul class="so-dlg-l" role="listbox"></ul><div class="so-dlg-f">↑ ↓ to move · Enter to open · Esc to close</div></div>';
  document.body.appendChild(dlg);
  var input = dlg.querySelector('input'), list = dlg.querySelector('.so-dlg-l'), sel = 0;
  function esc(s) { return String(s).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); }
  function render() {
    var q = input.value.trim().toLowerCase(), rows = [];
    items.forEach(function (it) {
      if (!q || (it.l + ' ' + it.d + ' ' + it.g).toLowerCase().indexOf(q) !== -1) rows.push(it);
    });
    if (q) {
      var raw = input.value.trim();
      if (logs) rows.push({ l: 'Search logs for “' + raw + '”', d: 'Every log source, last 7 days', g: 'Logs', i: 'i-terminal', h: logs + (logs.indexOf('?') < 0 ? '?' : '&') + 'q=' + encodeURIComponent(raw) + '&window=10080' });
      rows.push({ l: 'Find shipment “' + raw + '”', d: 'Tracking number, customer or container', g: 'Shipments', i: 'i-box', h: 'live_tracking.php?q=' + encodeURIComponent(raw) });
      rows.push({ l: 'Find sign-ins of “' + raw + '”', d: 'Security Center · sign-ins', g: 'Security', i: 'i-shield', h: 'security_center.php?q=' + encodeURIComponent(raw) + '#signins' });
    }
    sel = Math.min(sel, Math.max(0, rows.length - 1));
    list.innerHTML = rows.map(function (r, i) {
      return '<li><a href="' + esc(r.h) + '" class="' + (i === sel ? 'sel' : '') + '" role="option"><span class="so-d-ic"><i class="ic ic-sm ' + esc(r.i) + '" aria-hidden="true"></i></span><span><b>' + esc(r.l) + '</b><small>' + esc(r.d) + '</small></span><em>' + esc(r.g) + '</em></a></li>';
    }).join('') || '<li class="so-dlg-f">Nothing matches.</li>';
  }
  function open() { dlg.hidden = false; input.value = ''; sel = 0; render(); setTimeout(function () { input.focus(); }, 0); }
  function close() { dlg.hidden = true; }
  bar.querySelector('[data-so-jump]').addEventListener('click', open);
  dlg.addEventListener('click', function (e) { if (e.target === dlg) close(); });
  input.addEventListener('input', function () { sel = 0; render(); });
  input.addEventListener('keydown', function (e) {
    var a = list.querySelectorAll('a');
    if (e.key === 'ArrowDown') { e.preventDefault(); sel = Math.min(a.length - 1, sel + 1); render(); }
    else if (e.key === 'ArrowUp') { e.preventDefault(); sel = Math.max(0, sel - 1); render(); }
    else if (e.key === 'Enter' && a[sel]) { e.preventDefault(); location.href = a[sel].getAttribute('href'); }
    else if (e.key === 'Escape') close();
  });
  document.addEventListener('keydown', function (e) {
    if ((e.ctrlKey || e.metaKey) && (e.key === 'k' || e.key === 'K')) {
      e.preventDefault(); e.stopPropagation(); dlg.hidden ? open() : close();
    }
  }, true);
})();
