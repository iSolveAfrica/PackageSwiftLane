/* Phone settings screens (views/sl/phone/_r4.php): questions before a change, what went wrong in a form, the edit sheet of
   the lists, the search picker, the new API key, and the details sheet of a log line. */
(function () {
  'use strict';
  var SL = window.SL, app = document.getElementById('sl-app');
  if (!SL || !app) return;
  function $(s, r) { return (r || document).querySelector(s); }
  function good(j) { return j.success === true || j.status === 'success'; }

  /* ---- a form says what went wrong where the person can read it for as long as needed ---- */
  document.addEventListener('sl:done', function (e) {
    var f = e.target.closest && e.target.closest('form'), box = f && $('[data-r4-err]', f), j = e.detail || {};
    if (!box) return;
    box.hidden = good(j);
    if (good(j)) return;
    $('span', box).textContent = j.message || 'It was not saved. Please try again.';
    box.scrollIntoView({ block: 'center' });
    if (!$('.is-invalid', f)) box.focus({ preventScroll: true });
  });

  /* ---- ask first: data-r4-ask="what happens" data-r4-title data-r4-yes, then data-r4-post (with data-p-*) or data-r4-go ---- */
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-r4-ask]'), s = $('#sheet-r4-ask'); if (!b || !s) return;
    e.preventDefault();
    var yes = $('[data-r4-yes]', s);
    $('[data-r4-t]', s).textContent = b.getAttribute('data-r4-title') || ''; $('[data-r4-x]', s).textContent = b.getAttribute('data-r4-ask');
    yes.textContent = b.getAttribute('data-r4-yes') || 'Continue'; yes.className = 'mx-btn' + (b.hasAttribute('data-r4-soft') ? '' : ' bad'); yes.disabled = false;
    $('.mx-btns [data-sheet-close]', s).textContent = b.hasAttribute('data-r4-soft') ? 'Not now' : 'Keep it as it is';
    yes.onclick = function () {
      if (yes.disabled) return;
      yes.disabled = true;
      var go = b.getAttribute('data-r4-go'), url = b.getAttribute('data-r4-post'), data = {};
      if (go) { yes.textContent = b.getAttribute('data-r4-busy') || 'One moment'; location.href = go; return; }
      Array.prototype.forEach.call(b.attributes, function (a) { if (a.name.indexOf('data-p-') === 0) data[a.name === 'data-p-deletebackup' ? 'deleteBackup' : a.name.slice(7)] = a.value; });
      SL.post(url, data).then(function (j) {
        var ok = good(j) || (b.hasAttribute('data-r4-ok') && (j.message || '').indexOf(b.getAttribute('data-r4-ok')) >= 0);
        SL.toast(j.message || (ok ? 'Done' : 'It did not work'), !ok);
        if (ok) setTimeout(function () { location.reload(); }, 500); else SL.sheetClose();
      }).catch(function (x) { SL.toast(x.message || 'No connection. Nothing was changed.', true); }).finally(function () { yes.disabled = false; });
    };
    SL.sheet('r4-ask', b);
  });
  addEventListener('pageshow', function (e) { if (e.persisted) { var y = $('#sheet-r4-ask [data-r4-yes]'); if (y) y.disabled = false; } });

  /* ---- pictures of a form: check the file, show it before it is saved ---- */
  document.addEventListener('change', function (e) {
    var i = e.target; if (!i.matches || !i.matches('[data-r4-file]')) return;
    var f = i.files && i.files[0], row = i.closest('.r4-pic'), img = $('img', row), n = $('[data-r4-name]', row);
    if (!f) return;
    if (!/^image\/(jpeg|png|gif)$/.test(f.type) || f.size > 5242880) { i.value = ''; SL.toast(f.size > 5242880 ? 'The picture must be under 5 MB' : 'Use a JPEG, PNG or GIF picture', true); return; }
    img.src = URL.createObjectURL(f); img.hidden = false; n.textContent = f.name + ' · not saved yet';
  });

  /* ---- choice cards ---- */
  document.addEventListener('change', function (e) {
    var g = e.target.closest && e.target.closest('.nd-opts'); if (!g || e.target.type !== 'radio') return;
    g.querySelectorAll('.nd-opt').forEach(function (o) { o.classList.toggle('on', o.contains(e.target)); });
  });

  /* ---- places per branch: many fields kept as one saved value ---- */
  document.addEventListener('input', function (e) {
    if (!e.target.matches || !e.target.matches('[data-r4-org]')) return;
    var o = {}, any = $('#r4-origins');
    document.querySelectorAll('[data-r4-org]').forEach(function (i) { if (i.value.trim()) o[i.getAttribute('data-r4-org')] = i.value.trim(); });
    if (any) any.value = JSON.stringify(o);
  });

  /* ---- lists: one sheet for add and edit ---- */
  var cat = $('#r4-cat');
  if (cat) {
    var urls = JSON.parse(cat.getAttribute('data-logos') || '{}'), noun = cat.getAttribute('data-noun'), del = $('[data-r4-del]', cat), lock = $('[data-r4-lock]', cat), head = $('#sheet-cat .v2-shh b'), row = null;
    var hex = function (v) { v = String(v || ''); if (/^#[0-9a-f]{3}$/i.test(v)) v = '#' + v[1] + v[1] + v[2] + v[2] + v[3] + v[3]; return /^#[0-9a-f]{6}/i.test(v) ? v.slice(0, 7) : '#999999'; };
    var logo = function () {
      var s = cat.elements.logo, box = $('[data-r4-logo]', cat); if (!s || !box) return;
      var v = s.value, up = row ? row._up : '', auto = row ? row._auto : '', src = v !== 'none' && up ? up : (urls[v === '' ? auto : v] || ''), img = $('img', box);
      if (src) img.src = src; img.parentNode.hidden = !src;
      $('small', box).textContent = v === 'none' ? 'The name shows instead of a logo' : up ? 'Your uploaded logo is used' : v !== '' ? 'This logo is used' : (src ? 'Matched from the saved name' : (row ? 'No logo matches the name. The name shows instead' : 'Matched from the name when saved'));
    };
    var fill = function (r) {
      row = r; cat.reset(); cat.elements.id.value = r ? r.id : 0;
      cat.querySelectorAll('.is-invalid').forEach(function (x) { x.classList.remove('is-invalid'); }); cat.querySelectorAll('.sl-err').forEach(function (x) { x.remove(); }); $('[data-r4-err]', cat).hidden = true;
      if (r) Object.keys(r).forEach(function (k) { var i = cat.elements[k]; if (!i || k === 'id' || k[0] === '_') return; i.value = r[k] === null ? '' : (i.type === 'color' ? hex(r[k]) : r[k]); });
      cat.querySelectorAll('[data-r4-look]').forEach(function (b) { var c = b.getAttribute('data-r4-look'), l = r ? (r._names || {})[c] : b.getAttribute('data-label'), v = r ? r[c] : b.getAttribute('data-value'); cat.elements[c].value = v || ''; $('span', b).textContent = l || 'Choose'; });
      head.textContent = (r ? 'Edit ' : 'Add ') + noun;
      if (del) { del.hidden = !r || !!r._locked; lock.hidden = !r || !r._locked; if (r) { del.setAttribute('data-p-id', r.id); del.setAttribute('data-r4-title', 'Delete ' + (r._title || 'this ' + noun) + '?'); } }
      logo();
    };
    var show = function (r, from) { fill(r); SL.sheet('cat', from); };
    document.addEventListener('click', function (e) { var b = e.target.closest('[data-r4-row],[data-r4-new]'); if (b) show(b.hasAttribute('data-r4-row') ? JSON.parse(b.getAttribute('data-r4-row')) : null, b); });
    if (cat.elements.logo) cat.elements.logo.addEventListener('change', logo);
    var first = cat.getAttribute('data-open');
    if (first) setTimeout(function () { show(first === 'new' ? null : JSON.parse(first)); }, 60);
  }

  /* ---- search picker for very long lists (countries, states): a sheet with its own search ---- */
  var look = $('#sheet-look');
  if (look) {
    var q = $('input[type=search]', look), out = $('[data-r4-res]', look), ask = null, t = 0, turn = 0;
    var draw = function (rows, more) {
      out.textContent = '';
      if (ask.getAttribute('data-r4-look') === 'f' && !q.value.trim()) rows.unshift({ v: '', l: 'All' });
      rows.forEach(function (r) { var b = document.createElement('button'), m = document.createElement('span'), n = document.createElement('b'); b.type = 'button'; b.className = 'mx-row'; m.className = 'mx-rm r4-full'; n.textContent = r.l; m.append(n); if (r.s) { var s = document.createElement('small'); s.textContent = r.s; m.append(s); } b.append(m); b.onclick = function () { pick(r); }; out.append(b); });
      if (!rows.length || more) { var p = document.createElement('p'); p.className = 'mx-note r4-pad'; p.textContent = rows.length ? 'Type more of the name to find others.' : 'Nothing found with that name.'; out.append(p); }
    };
    var load = function () { var me = ++turn; SL.get('ajax/sl/catalog_lookup_ajax.php', { c: $('[data-r4-c]', look).value, q: q.value.trim() }).then(function (j) { if (me !== turn) return; if (j.success) draw(j.rows, j.more); else SL.toast(j.message || 'The list did not load', true); }).catch(function () { if (me === turn) SL.toast('No connection. The list did not load.', true); }); };
    var pick = function (r) {
      var b = ask, c = b.getAttribute('data-r4-look');
      if (c === 'f') { var u = new URL(location.href); if (r.v) u.searchParams.set('f', r.v); else u.searchParams.delete('f'); u.searchParams.delete('page'); u.searchParams.delete('new'); u.searchParams.delete('edit'); location.replace(u); return; }
      cat.elements[c].value = r.v; $('span', b).textContent = r.l + (r.s ? ', ' + r.s : ''); SL.sheet('cat', null);
    };
    document.addEventListener('click', function (e) { var b = e.target.closest('[data-r4-look]'); if (!b) return; ask = b; q.value = ''; out.textContent = ''; SL.sheet('look', b); load(); });
    q.addEventListener('input', function () { clearTimeout(t); t = setTimeout(load, 250); });
    $('[data-r4-back]', look).addEventListener('click', function () { if (ask && ask.getAttribute('data-r4-look') !== 'f') SL.sheet('cat', null); else SL.sheetClose(); });
  }

  /* ---- API keys: the new key is shown once, in this sheet only ---- */
  var nk = $('#r4-newkey');
  if (nk) {
    nk.addEventListener('submit', function (e) {
      e.preventDefault();
      var b = $('[type=submit]', nk), err = $('[data-r4-err]', nk); if (b.disabled) return; b.disabled = true; err.hidden = true;
      SL.post(nk.getAttribute('action'), new FormData(nk)).then(function (j) {
        if (!good(j) || !j.token) { $('span', err).textContent = j.message || 'The key was not made.'; err.hidden = false; return; }
        $('[data-r4-raw]').textContent = j.token; $('[data-r4-exp]').textContent = j.expires_at; nk.reset();
        SL.sheet('key-made', null);
      }).catch(function (x) { $('span', err).textContent = x.message || 'No connection. The key was not made.'; err.hidden = false; }).finally(function () { b.disabled = false; });
    });
    var made = $('#sheet-key-made'), wasOpen = false;
    made.addEventListener('v2:open', function () { wasOpen = true; });
    /* closing the sheet by any way wipes the key from the page and shows the new list */
    new MutationObserver(function () { if (wasOpen && !made.classList.contains('on')) { wasOpen = false; $('[data-r4-raw]').textContent = ''; setTimeout(function () { location.reload(); }, 250); } }).observe(made, { attributes: true, attributeFilter: ['class'] });
    $('[data-r4-copy]').addEventListener('click', function () {
      var k = $('[data-r4-raw]').textContent;
      (navigator.clipboard ? navigator.clipboard.writeText(k) : Promise.reject()).then(function () { SL.toast('Key copied'); }).catch(function () { SL.toast('Could not copy. Press and hold the key to copy it.', true); });
    });
  }

  /* ---- details sheet: <button data-r4-info='{"title":"","rows":[["Time","10:12"]],"text":""}' data-sheet="info"> ---- */
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-r4-info]'), s = $('#sheet-info'); if (!b || !s) return;
    var d = JSON.parse(b.getAttribute('data-r4-info')), kv = $('[data-r4-kv]', s), tx = $('[data-r4-text]', s), act = $('[data-r4-acts]', s), src = b.getAttribute('data-r4-acts-from');
    $('.v2-shh b', s).textContent = d.title || 'Details'; kv.textContent = '';
    (d.rows || []).forEach(function (r) { var w = document.createElement('div'), a = document.createElement('span'), c = document.createElement('b'); a.textContent = r[0]; c.textContent = r[1]; w.append(a, c); kv.append(w); });
    if (tx) { tx.textContent = d.text || ''; tx.hidden = !d.text; }
    if (act) { act.textContent = ''; var tp = src && document.getElementById(src); if (tp) act.append(tp.content.cloneNode(true)); }
    var cp = $('[data-r4-copytext]', s); if (cp) cp.setAttribute('data-sl-copy', d.text || '');
    SL.sheet('info', b);
  });

  /* ---- search on the page that also hides group headings with nothing left ---- */
  document.addEventListener('click', function (e) { var b = e.target.closest('[data-r4-ic]'); if (b && navigator.clipboard) navigator.clipboard.writeText('i-' + b.getAttribute('data-r4-ic')).then(function () { SL.toast('Copied i-' + b.getAttribute('data-r4-ic')); }).catch(function () {}); });
})();
