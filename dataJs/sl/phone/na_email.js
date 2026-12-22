/* E-mail blocks on a phone (views/sl/phone/EmailBuilder.php): the design is drawn by window.SLEmailCanvas (the web builder)
   and saved with ajax/tools/newsletter_ajax.php, so a design opens the same on both. */
(function () {
  'use strict';
  var data = document.getElementById('na-eb-data'), SL = window.SL, C = window.SLEmailCanvas; if (!data || !SL || !C) return;
  var D = JSON.parse(data.textContent), list = document.querySelector('[data-eb-list]'), form = document.getElementById('eb-form'), set = document.getElementById('eb-st'), cur = null, dirty = false;
  var B = (D.design && D.design.blocks) || [], S = (D.design && D.design.settings) || {};
  if (Array.isArray(S)) S = {};
  var NAME = {}; C.types().forEach(function (t) { NAME[t.type] = t.label; });
  var ICON = { logo: 'image', heading: 'type', text: 'note', footer: 'file', image: 'image', button: 'link', divider: 'minus', spacer: 'minus', imagetext: 'image', columns: 'grid', video: 'image', social: 'users', html: 'file' };
  var FIELDS = {
    logo: [['src', 'Logo', 'img'], ['alt', 'Words when the picture is off']], heading: [['text', 'Heading', 'line']], text: [['html', 'Text', 'area']], footer: [['html', 'Footer', 'area']],
    image: [['src', 'Picture', 'img'], ['alt', 'Words when the picture is off'], ['href', 'Opens this address']], button: [['label', 'Words on the button'], ['href', 'Opens this address']],
    imagetext: [['src', 'Picture', 'img'], ['title', 'Title', 'line'], ['html', 'Text', 'area'], ['btn', 'Words of the link'], ['href', 'Opens this address']], video: [['url', 'Address of the video'], ['caption', 'Words under it']]
  };
  var START = { heading: { text: '' }, text: { html: '' }, image: { src: '', alt: '' }, button: { label: '', href: '' } };
  function el(t, c, x) { var n = document.createElement(t); if (c) n.className = c; if (x != null) n.textContent = x; return n; }
  function ic(n) { var i = el('i', 'ic i-' + n); i.setAttribute('aria-hidden', 'true'); return i; }
  function plain(html) { var d = new DOMParser().parseFromString(String(html || '').replace(/<br\s*\/?>/gi, '\n').replace(/<\/p>\s*<p[^>]*>/gi, '\n\n'), 'text/html'); return (d.body.textContent || '').trim(); }
  function rich(t) { return t.trim().split(/\n{2,}/).map(function (p) { var s = el('span', '', p).innerHTML; return '<p>' + s.replace(/\n/g, '<br>') + '</p>'; }).join(''); }
  function esc(t) { return el('span', '', t).innerHTML; }
  function line(b) { var p = b.props || {}, t = p.text || p.html || p.label || p.title || p.alt || p.caption || ''; t = plain(t).replace(/\s+/g, ' '); return t || ((FIELDS[b.type] || []).length ? 'Nothing written yet' : 'Changed on a computer'); }
  function design() { return { settings: S, blocks: B }; }
  function draw() {
    list.textContent = '';
    if (!B.length) { var e = el('div', 'mx-row'); var m = el('span', 'mx-rm'); m.append(el('b', '', 'No blocks yet'), el('small', '', 'Add a heading or a text below.')); e.append(m); list.append(e); }
    B.forEach(function (b, i) {
      var r = el('div', 'mx-row na-ebr'), nm = NAME[b.type] || b.type, li = el('span', 'mx-li'), rm = el('button', 'mx-rm');
      li.append(ic(ICON[b.type] || 'box')); rm.type = 'button'; rm.append(el('b', '', nm), el('small', '', line(b))); rm.setAttribute('aria-label', 'Change ' + nm + ': ' + line(b));
      rm.addEventListener('click', function () { edit(b, rm); });
      var up = el('button', 'mx-ib'), dn = el('button', 'mx-ib'); up.type = dn.type = 'button'; up.append(ic('up')); dn.append(ic('down'));
      up.setAttribute('aria-label', 'Move ' + nm + ' up'); dn.setAttribute('aria-label', 'Move ' + nm + ' down'); up.disabled = !i; dn.disabled = i === B.length - 1;
      up.addEventListener('click', function () { move(i, -1); }); dn.addEventListener('click', function () { move(i, 1); });
      r.append(li, rm, up, dn); list.append(r);
    });
  }
  function move(i, by) { var x = B.splice(i, 1)[0]; B.splice(i + by, 0, x); dirty = true; draw(); var b = list.children[i + by]; if (b) { var k = b.querySelectorAll('.mx-ib')[by < 0 ? 0 : 1]; (k.disabled ? b.querySelector('.mx-ib:not(:disabled)') : k).focus(); } }
  function edit(b, from) {
    cur = b; form.textContent = ''; b.props = b.props || {};
    var F = FIELDS[b.type] || [];
    if (!F.length) form.append(el('p', 'mx-note', 'This block is changed on a computer. Here you can move or remove it.'));
    F.forEach(function (x) {
      var l = el('label', 'mx-f'), v = b.props[x[0]] || '', n;
      l.append(el('small', '', x[1]));
      if (x[2] === 'img') {
        n = el('input', 'na-sel'); n.type = 'file'; n.accept = 'image/*'; n.addEventListener('change', function () { upload(n, b, x[0]); });
        if (v) { var g = el('img', 'na-ebimg'); g.src = v; g.alt = 'The picture now'; l.append(g); }
      } else { n = el(x[2] === 'area' ? 'textarea' : 'input', 'na-sel'); if (x[2] === 'area') n.rows = 6; n.name = x[0]; n.value = x[2] === 'area' || x[2] === 'line' ? plain(v) : v; }
      l.append(n); form.append(l);
    });
    var bs = el('div', 'mx-btns'), ok = el('button', 'mx-btn', 'Use it'), del = el('button', 'mx-btn sec', 'Remove this block'); ok.type = 'submit'; del.type = 'button';
    del.addEventListener('click', function () { B.splice(B.indexOf(b), 1); dirty = true; draw(); SL.sheetClose(); });
    if (F.length) bs.append(ok); bs.append(del); form.append(bs); SL.sheet('eb-edit', from);
  }
  form.addEventListener('submit', function (e) {
    e.preventDefault();
    (FIELDS[cur.type] || []).forEach(function (x) { var n = form.elements[x[0]]; if (!n || x[2] === 'img') return; if (x[2] === 'area') { if (n.value.trim() !== plain(cur.props[x[0]])) cur.props[x[0]] = rich(n.value); } else if (x[2] === 'line') { if (n.value !== plain(cur.props[x[0]])) cur.props[x[0]] = esc(n.value); } else cur.props[x[0]] = n.value.trim(); });
    dirty = true; draw(); SL.sheetClose();
  });
  function errs(j) { return (j.errors && j.errors.length ? j.errors.join(' ') : j.message) || 'Not done'; }
  function upload(n, b, k) {
    var fd = new FormData(); fd.set('action', 'upload'); fd.set('image', n.files[0]); n.disabled = true;
    SL.post(D.ajax, fd).then(function (j) { if (j.success && (j.url || j.path)) { b.props[k] = j.path || j.url; dirty = true; SL.toast('Picture added'); draw(); edit(b); } else SL.toast(errs(j), true); }).catch(function (e) { SL.toast(e.message || 'No connection. Try again.', true); }).finally(function () { n.disabled = false; });
  }
  document.querySelectorAll('[data-eb-add]').forEach(function (a) { a.addEventListener('click', function () { var t = a.getAttribute('data-eb-add'), b = { id: 'b' + Math.random().toString(36).slice(2, 10), type: t, props: Object.assign({}, START[t]) }; var last = B[B.length - 1]; if (last && last.type === 'footer') B.splice(B.length - 1, 0, b); else B.push(b); dirty = true; draw(); edit(b, a); }); });
  document.querySelector('[data-eb-preview]').addEventListener('click', function () { document.querySelector('[data-eb-frame]').srcdoc = C.previewHtml(design(), D.cfg, set.elements.subject.value, set.elements.preheader.value); });
  set.addEventListener('input', function () { dirty = true; });
  set.addEventListener('submit', function (e) { e.preventDefault(); });
  document.querySelectorAll('[data-eb-do]').forEach(function (b) {
    b.addEventListener('click', function () {
      var act = b.getAttribute('data-eb-do'), s = set.elements, need = !B.length ? 'Add a block first' : act === 'save' && !s.name.value.trim() ? 'Give the design a name first' : act === 'test' && !s.subject.value.trim() ? 'Write a subject first' : act === 'test' && !s.emails.value.trim() ? 'Write an e-mail address for the test first' : '';
      if (need) { SL.toast(need, true); if (B.length) document.getElementById('eb-st-t').click(); return; }
      var fd = new FormData(); fd.set('action', act); fd.set('id', D.id); ['name', 'subject', 'preheader', 'emails'].forEach(function (k) { fd.set(k, s[k].value); });
      fd.set('design_json', JSON.stringify(design())); fd.set('html', C.render(design(), D.cfg, s.subject.value, s.preheader.value)); b.disabled = true;
      SL.post(D.ajax, fd).then(function (j) {
        SL.toast(j.success ? (act === 'save' ? 'Saved' : 'Test sent') : (j.lines && j.lines.length ? 'Test not sent: ' + j.lines.join(', ') : errs(j)), !j.success);
        if (j.success && act === 'save') { dirty = false; if (!D.id && j.id) location.replace(D.open.replace('__ID__', j.id)); }
      }).catch(function (e) { SL.toast(e.message || 'No connection. Try again.', true); }).finally(function () { b.disabled = false; });
    });
  });
  addEventListener('beforeunload', function (e) { if (dirty) { e.preventDefault(); e.returnValue = ''; } });
  draw();
})();
