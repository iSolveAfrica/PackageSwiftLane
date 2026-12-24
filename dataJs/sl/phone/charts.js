/* Charts of squares (views/sl/phone/_charts.php). Day grid: tap or drag a day, tap a month or a weekday, choose a series, go back up to a year.
   Half a year where there is room, three months on a phone, nine weeks in a small card. Squares: tap a colour to read its share.
   slDayGrids(root) starts charts that were loaded later. */
(function () {
  'use strict';
  var MN = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'], DN = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
  var full = function (n) { return Math.round(n).toLocaleString('en-US'); };
  function start(box) {
    if (box.slGrid) return; box.slGrid = true;
    var c = JSON.parse(box.getAttribute('data-ag')), e = c.end.split('-').map(Number), E0 = Date.UTC(e[0], e[1] - 1, e[2]), S = c.s, N = S[0].v.length, all = c.all !== false && S.length > 1, f = all ? -1 : 0, p = 0, sel = null, W = 0, last = -1, r = {};
    var at = function (i) { var d = new Date(E0 - (N - 1 - i) * 864e5); return { m: d.getUTCMonth(), y: d.getUTCFullYear(), d: d.getUTCDate() }; };
    var val = function (i, j) { return j < 0 ? S.reduce(function (x, s) { return x + s.v[i]; }, 0) : S[j].v[i]; };
    var num = function (n) { return (c.pre || '') + full(n); }, good = c.good === 'down' ? ['g-dn', 'g-up'] : ['g-up', 'g-dn'];
    var $ = function (k) { return box.querySelector('[data-ag-' + k + ']'); };
    // Shades follow the usual busy day, so one bulk upload does not turn every other day pale.
    function busy() { var a = []; for (var i = 0; i < N; i++) { var v = val(i, f); if (v > 0) a.push(v); } a.sort(function (x, y) { return x - y; }); return a.length ? a[Math.min(a.length - 1, Math.floor(a.length * .92))] : 1; }
    function show() {
      var pages = Math.ceil(N / 7 / W), from = Math.max(0, Math.ceil(N / 7) - W * (p + 1)) * 7, end = Math.min(N, from + W * 7), days = [], mx = busy(), one = sel && sel.t === 'd', i, h, q;
      for (i = from; i < end; i++) days.push(i);
      var inS = function (i) { return !sel || (sel.t === 'd' ? i === sel.i : sel.t === 'r' ? i % 7 === sel.i : at(i).m === sel.i); };
      var pick = days.filter(inS), sum = function (j) { return pick.reduce(function (x, i) { return x + val(i, j); }, 0); };
      r = { from: from, end: end };
      h = ''; for (q = 0; q < W * 7; q++) { i = from + q; if (i >= N) { h += '<i class="fu"></i>'; continue; } var v = val(i, f), g = v / mx; h += '<i class="a' + (v <= 0 ? 0 : g > .76 ? 4 : g > .5 ? 3 : g > .25 ? 2 : 1) + (i === N - 1 ? ' td' : '') + (sel && inS(i) ? ' in' : '') + '" style="--i:' + Math.floor(q / 7) + '"></i>'; }
      $('d').innerHTML = h;
      var ms = []; for (q = 0; q < W; q++) { var m = at(Math.min(N - 1, from + q * 7)).m, l = ms[ms.length - 1]; if (l && l.i === m) l.n++; else ms.push({ i: m, n: 1, c: q + 1 }); }
      $('m').innerHTML = ms.map(function (m) { var on = sel && sel.t === 'm' && sel.i === m.i; return m.n > 1 ? '<button type="button" data-m="' + m.i + '" class="' + (on ? 'on' : '') + '" aria-pressed="' + !!on + '" aria-label="' + MN[m.i] + '" style="grid-column:' + m.c + '/span ' + m.n + '">' + MN[m.i].slice(0, 3) + '</button>' : ''; }).join('');
      box.querySelectorAll('[data-r]').forEach(function (b, i) { var on = sel && ((sel.t === 'r' && sel.i === i) || (one && sel.i % 7 === i)); b.className = on ? 'on' : ''; b.setAttribute('aria-pressed', String(!!(sel && sel.t === 'r' && sel.i === i))); });
      var n = num(sum(f)), t, x = '', xc = '', a, b;
      if (!sel) { a = at(from); b = at(end - 1); t = MN[a.m].slice(0, 3) + ' to ' + MN[b.m].slice(0, 3) + ' ' + b.y; x = c.avg ? 'on a usual day' : usual(pick, sum(f)); if (c.avg) n = num(sum(f) / pick.length); }
      else if (one) { a = at(sel.i); var w = sel.i > 6 ? val(sel.i - 7, f) : null, now = val(sel.i, f); t = (sel.i === N - 1 ? 'Today, ' : DN[sel.i % 7] + ' ') + a.d + ' ' + MN[a.m]; if (w !== null) { var d = w ? Math.round((now - w) / w * 100) : 0; x = w === now ? 'Same as the week before' : w && Math.abs(d) <= 300 ? Math.abs(d) + '% ' + (d > 0 ? 'up' : 'down') + ' on the week before' : num(w) + ' the week before'; xc = now > w ? good[0] : now < w ? good[1] : ''; } if (sel.i === N - 1) { x = 'so far'; xc = ''; } }
      else if (sel.t === 'm') { t = MN[sel.i] + ' ' + at(pick[0]).y; x = c.avg ? 'on a usual day' : usual(pick, sum(f)); if (c.avg) n = num(sum(f) / pick.length); }
      else { n = num(sum(f) / pick.length); t = 'on a usual ' + DN[sel.i]; x = c.avg ? '' : num(sum(f)) + ' in all'; }
      $('n').textContent = n; $('t').textContent = t; $('x').textContent = x; $('x').className = xc;
      box.querySelectorAll('[data-f]').forEach(function (b) { var j = +b.getAttribute('data-f'), on = j === f; b.classList.toggle('on', on); b.setAttribute('aria-pressed', String(on)); b.querySelector('b').textContent = num(sum(j) / (sel && sel.t === 'r' ? pick.length : 1)); });
      var k = f < 0 ? 'g' : S[f].c, o = one ? sel.i - from : 0;
      box.className = 'ag k-' + k + (W < 20 ? ' nr' : '') + (W < 13 ? ' mi' : '') + (sel && !one ? ' pick' : one ? ' one' : '') + (last === f + '.' + p ? (box.classList.contains('wa') ? ' wa' : ' wb') : box.classList.contains('wa') ? ' wb' : ' wa'); last = f + '.' + p;
      $('d').style.cssText = one ? '--cx:' + Math.floor(o / 7) + ';--cy:' + (o % 7) : '';
      if ($('b')) { box.querySelector('[data-pv]').disabled = p >= pages - 1; box.querySelector('[data-nx]').disabled = p <= 0; }
      r.hi = days.reduce(function (h, i) { return val(i, f) > val(h, f) ? i : h; }, from);
      var td = $('td'); if (td) { td.textContent = num(val(N - 1, f)); $('av').textContent = num(days.reduce(function (x, i) { return x + val(i, f); }, 0) / days.length); b = at(r.hi); $('bl').textContent = 'Best, ' + b.d + ' ' + MN[b.m].slice(0, 3); $('bs').textContent = num(val(r.hi, f)); }
    }
    function usual(d, t) { var a = t / d.length, k = d.filter(function (i) { return val(i, f) > 0; }).length; return a >= 1 || !k ? num(a) + ' on a usual day' : 'on ' + k + (k > 1 ? ' days' : ' day'); }
    function put(s) { sel = s; show(); }
    function same(t, i) { return sel && sel.t === t && sel.i === i ? null : { t: t, i: i }; }
    var grid = $('d'), held = -1;
    function hit(ev) { var b = grid.getBoundingClientRect(), c = Math.max(0, Math.min(W - 1, Math.floor((ev.clientX - b.left) / b.width * W))), w = Math.max(0, Math.min(6, Math.floor((ev.clientY - b.top) / b.height * 7))); return Math.min(N - 1, r.from + c * 7 + w); }
    grid.addEventListener('pointerdown', function (ev) { held = hit(ev); put(same('d', held)); });
    grid.addEventListener('pointermove', function (ev) { if (!ev.buttons) return; var i = hit(ev); if (i !== held) { held = i; put({ t: 'd', i: i }); } });
    grid.addEventListener('keydown', function (ev) {
      var g = { ArrowLeft: -7, ArrowRight: 7, ArrowUp: -1, ArrowDown: 1 }[ev.key];
      if (ev.key === 'Escape') put(null); else if (g) { ev.preventDefault(); put({ t: 'd', i: sel && sel.t === 'd' ? Math.max(r.from, Math.min(r.end - 1, sel.i + g)) : r.end - 1 }); }
    });
    box.addEventListener('click', function (ev) {
      var b = ev.target.closest('button'), k; if (!b) return;
      if ((k = b.getAttribute('data-f')) !== null) { f = +k; show(); }
      else if ((k = b.getAttribute('data-m')) !== null) { put(same('m', +k)); (k = box.querySelector('[data-m="' + k + '"]')) && k.focus({ preventScroll: true }); }
      else if ((k = b.getAttribute('data-r')) !== null) put(same('r', +k));
      else if (b.hasAttribute('data-hi')) put({ t: 'd', i: r.hi });
      else if (b.hasAttribute('data-now')) { p = 0; sel = { t: 'd', i: N - 1 }; show(); }
      else if (b.hasAttribute('data-pv')) { p++; put(null); }
      else if (b.hasAttribute('data-nx')) { p--; put(null); }
    });
    function fit() { var w = box.clientWidth, n = w >= 560 ? 26 : w >= 250 ? 13 : 9; if (!w || n === W) return; W = n; p = 0; sel = null; box.style.setProperty('--w', W); show(); }
    fit(); window.addEventListener('resize', fit);
  }
  /* a hundred squares split by share: a tap keeps one colour and says how much it is */
  function squares(box) {
    if (box.slGrid) return; box.slGrid = true;
    var n = box.querySelector('[data-sq-n]'), t = box.querySelector('[data-sq-t]'), was = [n.textContent, t.textContent], at = '';
    box.addEventListener('click', function (ev) {
      var i = ev.target.closest('[data-q]'); if (!i) return;
      var k = i.getAttribute('data-q'); at = at === k ? '' : k;
      box.querySelectorAll('[data-q]').forEach(function (x) { x.classList.toggle('off', at !== '' && x.getAttribute('data-q') !== at); });
      box.querySelectorAll('[data-qr]').forEach(function (x) { x.classList.toggle('on', x.getAttribute('data-qr') === at); });
      var r = at && box.querySelector('[data-qr="' + at + '"]');
      n.textContent = r ? r.querySelector('b').textContent : was[0]; t.textContent = r ? r.querySelector('span').textContent + ', ' + r.querySelector('small').textContent : was[1];
    });
  }
  /* rows of squares by month, week or hour, and calendar pages: a tap or a drag reads one period, a second tap lets go */
  function table(box) {
    if (box.slGrid) return; box.slGrid = true;
    var c = JSON.parse(box.getAttribute('data-mt')), g = box.querySelector('[data-mt-g]'), d = box.querySelector('[data-mt-d]'), n = c.x.length, at = -1, fmt = function (v) { return (v < 0 ? '\u2212' : '') + (c.pre || '') + (Math.abs(v) < 100 && v % 1 ? Math.abs(v).toLocaleString('en-US', { maximumFractionDigits: 1 }) : full(Math.abs(v))) + (c.suf || ''); };
    function show(i) {
      var all = i < 0; at = i; box.classList.toggle('has', i >= 0);
      box.querySelectorAll('[data-i]').forEach(function (x) { x.classList.toggle('sel', +x.getAttribute('data-i') === i); });
      if (all && c.now !== null && c.now !== undefined) i = c.now; else if (all && c.last) i = n - 1;
      var tip = c.tips && i >= 0 ? c.tips[i] || '' : '';
      box.classList.toggle('mt1', tip !== '');
      c.s.forEach(function (v, k) { box.querySelector('[data-mt-v="' + k + '"]').textContent = tip ? '' : c.say && i >= 0 && k === 0 ? c.say[i] : i >= v.length ? '\u2013' : fmt(i >= 0 ? v[i] || 0 : v.reduce(function (a, b) { return a + b; }, 0) / (c.avg ? v.length : 1)); });
      var t = i < 0 ? c.note : c.x[i], w;
      if (i === n - 1 && !c.nc && !c.say) t += ', so far';
      else if (i > 0 && !c.nc && c.s.length === 1 && (w = c.s[0][i - 1]) > 0) { w = Math.round((c.s[0][i] - w) / w * 100); t += !w ? ', no change' : Math.abs(w) > 300 ? '' : ', ' + Math.abs(w) + '% ' + (w > 0 ? 'up' : 'down'); }
      d.textContent = tip || t;
    }
    function hit(ev) { var e = document.elementFromPoint(ev.clientX, ev.clientY), z = e && g.contains(e) && e.closest('[data-i]'); return z ? +z.getAttribute('data-i') : -1; }
    g.addEventListener('pointerdown', function (ev) { var i = hit(ev); if (i >= 0) show(i === at ? -1 : i); });
    g.addEventListener('pointermove', function (ev) { if (!ev.buttons) return; var i = hit(ev); if (i >= 0 && i !== at) show(i); });
    g.addEventListener('keydown', function (ev) { var k = { ArrowLeft: -1, ArrowRight: 1 }[ev.key]; if (ev.key === 'Escape') show(-1); else if (k) { ev.preventDefault(); show(at < 0 ? n - 1 : Math.max(0, Math.min(n - 1, at + k))); } });
    if (c.href) {
      g.addEventListener('click', function (ev) { var i = hit(ev); if (i >= 0 && c.href[i]) location.href = c.href[i]; });
      g.addEventListener('keydown', function (ev) { if (ev.key === 'Enter' && at >= 0 && c.href[at]) location.href = c.href[at]; });
    }
    show(-1);
  }
  window.slDayGrids = function (root) { root = root || document; root.querySelectorAll('[data-ag]').forEach(start); root.querySelectorAll('[data-sq]').forEach(squares); root.querySelectorAll('[data-mt]').forEach(table); };
  window.slDayGrids();
})();
