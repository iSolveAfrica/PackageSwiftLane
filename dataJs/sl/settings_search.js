/* Settings hub live search: one box that finds any setting on this page
   (fields, switches, sections) or on any other settings page. */
(function () {
  'use strict';
  var root = document.querySelector('[data-ss]');
  if (!root) return;
  var input = root.querySelector('[data-ss-in]');
  var box = root.querySelector('.ss-res');
  var idx = [];
  try { idx = JSON.parse((document.getElementById('ss-index') || {}).textContent || '[]') || []; } catch (e) { idx = []; }

  function norm(s) { return String(s || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/\s+/g, ' ').trim(); }
  function txt(el) { return el ? (el.textContent || '').replace(/\s+/g, ' ').trim() : ''; }

  /* Things on this page: section headings and every labelled field. */
  var items = [];
  var seen = {};
  function add(it) {
    var k = norm(it.t) + '|' + (it.href || '') + '|' + norm(it.g);
    if (!it.t || seen[k]) return;
    seen[k] = 1; items.push(it);
  }
  document.querySelectorAll('.sl-card').forEach(function (card) {
    if (card.closest('[data-ss]')) return;
    var h = card.querySelector('.sl-ct');
    var sec = txt(h);
    if (!sec || sec === 'All settings') return;
    var sub = txt(card.querySelector('.sl-ch .mut'));
    add({ t: sec, d: sub || 'Section on this page', g: 'On this page', icon: 'i-cog', el: card, kw: '' });
    card.querySelectorAll('.sl-lab').forEach(function (lab) {
      var f = lab.closest('label, .sl-field') || lab.parentNode;
      var ctl = f && f.querySelector('input, select, textarea, button');
      add({ t: txt(lab), d: sec, g: 'On this page', icon: 'i-sliders', el: f, ctl: ctl, kw: ctl ? (ctl.name || '') : '' });
    });
    card.querySelectorAll('[role="switch"][aria-label], input[type="checkbox"][aria-label]').forEach(function (sw) {
      if (sw.closest('.sl-field') && sw.closest('.sl-field').querySelector('.sl-lab')) return;
      add({ t: sw.getAttribute('aria-label'), d: sec, g: 'On this page', icon: 'i-sliders', el: sw.closest('label, div') || sw, ctl: sw, kw: sw.name || '' });
    });
  });
  idx.forEach(function (it) { add({ t: it.t, d: it.d || '', g: it.g || 'Settings', icon: it.icon || 'i-cog', href: it.href, kw: it.kw || '' }); });
  items.forEach(function (it) { it._t = norm(it.t); it._all = norm(it.t + ' ' + it.d + ' ' + it.g + ' ' + it.kw.replace(/_/g, ' ')); });

  function search(q) {
    var words = norm(q).split(' ').filter(Boolean);
    if (!words.length) return [];
    var out = [];
    items.forEach(function (it) {
      var score = 0;
      for (var i = 0; i < words.length; i++) {
        var w = words[i];
        if (it._all.indexOf(w) < 0) return;
        if (it._t.indexOf(w) === 0) score += 6;
        else if ((' ' + it._t).indexOf(' ' + w) >= 0) score += 4;
        else if (it._t.indexOf(w) >= 0) score += 2;
        else score += 1;
      }
      if (it.el) score += 0.5;
      out.push({ it: it, s: score });
    });
    out.sort(function (a, b) { return b.s - a.s || a.it.t.length - b.it.t.length; });
    return out.slice(0, 14).map(function (o) { return o.it; });
  }

  function esc(s) { return String(s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  function mark(s, q) {
    var out = esc(s);
    norm(q).split(' ').filter(Boolean).forEach(function (w) {
      if (w.length < 2) return;
      out = out.replace(new RegExp('(' + w.replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + ')(?![^<]*>)', 'ig'), '<mark>$1</mark>');
    });
    return out;
  }

  var cur = [], sel = -1;
  function render() {
    var q = input.value;
    cur = search(q);
    sel = cur.length ? 0 : -1;
    if (!norm(q)) { close(); return; }
    if (!cur.length) {
      box.innerHTML = '<div class="ss-empty">No setting matches “' + esc(q) + '”. Try another word, like <b>currency</b>, <b>logo</b> or <b>SMS</b>.</div>';
    } else {
      box.innerHTML = cur.map(function (it, i) {
        var tag = it.href ? 'a href="' + esc(it.href) + '"' : 'button type="button"';
        return '<' + tag + ' class="ss-it" role="option" id="ss-o' + i + '" data-i="' + i + '" aria-selected="' + (i === sel) + '">' +
          '<span class="sl-tile"><i class="ic ' + esc(it.icon) + '" aria-hidden="true"></i></span>' +
          '<span class="ss-tx"><b>' + mark(it.t, q) + '</b><span class="mut sm">' + mark(it.d, q) + '</span></span>' +
          '<span class="ss-g' + (it.el ? ' here' : '') + '">' + esc(it.el ? 'On this page' : it.g) + '</span>' +
          '<i class="ic ic-sm ' + (it.el ? 'i-down' : 'i-right') + ' mut" aria-hidden="true"></i></' + (it.href ? 'a' : 'button') + '>';
      }).join('');
    }
    box.hidden = false;
    input.setAttribute('aria-expanded', 'true');
    paint();
  }
  function paint() {
    box.querySelectorAll('.ss-it').forEach(function (n, i) { n.setAttribute('aria-selected', i === sel ? 'true' : 'false'); if (i === sel) n.scrollIntoView({ block: 'nearest' }); });
    if (sel >= 0) input.setAttribute('aria-activedescendant', 'ss-o' + sel); else input.removeAttribute('aria-activedescendant');
  }
  function close() { box.hidden = true; input.setAttribute('aria-expanded', 'false'); input.removeAttribute('aria-activedescendant'); }

  function go(it) {
    if (!it) return;
    if (it.href) { window.location.href = it.href; return; }
    close();
    var el = it.el;
    var card = el.closest('details');
    if (card && !card.open) card.open = true;
    el.scrollIntoView({ behavior: 'smooth', block: 'center' });
    el.classList.remove('ss-hit'); void el.offsetWidth; el.classList.add('ss-hit');
    setTimeout(function () { el.classList.remove('ss-hit'); }, 2600);
    var ctl = it.ctl;
    if (ctl && !ctl.disabled) setTimeout(function () { try { ctl.focus({ preventScroll: true }); } catch (e) { ctl.focus(); } }, 350);
  }

  input.addEventListener('input', render);
  input.addEventListener('focus', function () { if (norm(input.value)) render(); });
  input.addEventListener('keydown', function (e) {
    if (e.key === 'ArrowDown') { e.preventDefault(); if (box.hidden) render(); else if (cur.length) { sel = (sel + 1) % cur.length; paint(); } }
    else if (e.key === 'ArrowUp') { e.preventDefault(); if (cur.length) { sel = (sel - 1 + cur.length) % cur.length; paint(); } }
    else if (e.key === 'Enter') { e.preventDefault(); go(cur[sel]); }
    else if (e.key === 'Escape') { if (!box.hidden) { e.preventDefault(); close(); } else { input.value = ''; input.blur(); } }
  });
  box.addEventListener('mousedown', function (e) { if (e.target.closest('.ss-it')) e.preventDefault(); });
  box.addEventListener('click', function (e) {
    var n = e.target.closest('.ss-it'); if (!n) return;
    var it = cur[+n.getAttribute('data-i')];
    if (it && !it.href) { e.preventDefault(); go(it); }
  });
  document.addEventListener('click', function (e) { if (!root.contains(e.target)) close(); });
  document.addEventListener('keydown', function (e) {
    if (e.key !== '/' || e.ctrlKey || e.metaKey || e.altKey) return;
    var t = e.target, tag = t && t.tagName;
    if (tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT' || (t && t.isContentEditable)) return;
    e.preventDefault(); input.focus(); input.select();
  });

  var q = new URLSearchParams(location.search).get('find');
  if (q) { input.value = q; render(); }
})();
