/* Phone charts (views/sl/phone/_charts.php). One period switch for the screen; touch, drag or arrow keys read one day. */
(function () {
  'use strict';
  var KEY = 'sl-pc-days', MON = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'], DAY = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
  var num = function (n) { return Math.round(n).toLocaleString('en-US'); }, sum = function (a) { return a.reduce(function (x, y) { return x + y; }, 0); };
  // a smooth line through the points that never goes above or below the figures it joins
  function curve(p) { return p.reduce(function (d, a, i) { if (!i) return a[0].toFixed(1) + ' ' + a[1].toFixed(1); var b = p[i - 1], x = ((a[0] + b[0]) / 2).toFixed(1); return d + 'C' + x + ' ' + b[1].toFixed(1) + ' ' + x + ' ' + a[1].toFixed(1) + ' ' + a[0].toFixed(1) + ' ' + a[1].toFixed(1); }, ''); }
  var uid = 0;
  document.querySelectorAll('[data-pc]').forEach(function (deck) {
    var end = deck.getAttribute('data-end').split('-').map(Number), days = 14, cards = [];
    try { days = [7, 14, 30].indexOf(+localStorage.getItem(KEY)) >= 0 ? +localStorage.getItem(KEY) : 14; } catch (e) {}
    function date(i) { var d = new Date(end[0], end[1] - 1, end[2] - (days - 1 - i)); return DAY[d.getDay()] + ' ' + d.getDate() + ' ' + MON[d.getMonth()]; }

    deck.querySelectorAll('[data-pc-chart]').forEach(function (el) {
      var c = JSON.parse(el.getAttribute('data-pc-chart')), plot = el.querySelector('[data-pc-plot]'), id = 'pcg' + (++uid) + '-', smooth = c.type === 'curve', n = el.querySelector('[data-pc-n]'), t = el.querySelector('[data-pc-t]'), at = -1, geo = null;
      var cut = function (s, back) { return s.v.slice(s.v.length - days * (back + 1), s.v.length - days * back); };
      // the figure on top: "New tickets" for two lines, the sum for stacked parts
      var top = c.type === 'lines' ? [c.s[0]] : c.s;
      function say(i) {
        var v;
        c.s.forEach(function (s, k) { var b = el.querySelector('[data-pc-k="' + k + '"]'); if (b) b.textContent = num(i < 0 ? sum(cut(s, 0)) : cut(s, 0)[i]); });
        t.className = '';
        if (i >= 0) { v = sum(top.map(function (s) { return cut(s, 0)[i]; })); n.textContent = c.pre + num(v); t.textContent = i === days - 1 ? 'today' : date(i); return; }
        var now = sum(top.map(function (s) { return sum(cut(s, 0)); })), was = sum(top.map(function (s) { return sum(cut(s, 1)); }));
        n.textContent = c.pre + num(c.avg ? now / days : now);
        if (c.avg) { t.textContent = 'a day, on average'; return; }
        if (!was) { t.textContent = 'last ' + days + ' days'; return; }
        var p = Math.round((now - was) / was * 100);
        t.textContent = (Math.abs(p) > 300 ? c.pre + num(was) + ' in' : (p > 0 ? '+' : '') + p + '% on') + ' the ' + days + ' days before';
        if (p) t.className = (p > 0) === (c.good === 'up') ? 'pc-up' : 'pc-dn';
      }
      function draw(first) {
        var W = plot.clientWidth, H = plot.clientHeight, i, k, h = '';
        if (!W) return;
        var S = c.s.map(function (s) { return cut(s, 0); }), stack = c.type === 'stack', max = 0;
        for (i = 0; i < days; i++) max = Math.max(max, stack ? sum(S.map(function (s) { return s[i]; })) : Math.max.apply(null, S.map(function (s) { return s[i]; })));
        el.querySelector('[data-pc-a]').textContent = date(0);
        var lab = el.getAttribute('data-title') + ', last ' + days + ' days. ' + c.s.map(function (s, k) { return s.n + ' ' + num(sum(S[k])); }).join(', ') + '. Use the arrow keys to read each day.';
        plot.setAttribute('aria-label', lab);
        if (smooth) {
          var T = S[0].map(function (v, i) { return sum(S.map(function (s) { return s[i]; })); }), full = T.slice(0, -1), hi = full.indexOf(Math.max.apply(null, full));
          el.querySelector('[data-pc-td]').textContent = num(T[days - 1]); el.querySelector('[data-pc-av]').textContent = num(sum(full) / full.length);
          el.querySelector('[data-pc-bl]').textContent = full[hi] ? 'Best, ' + date(hi).slice(4) : 'Best day'; el.querySelector('[data-pc-bs]').textContent = num(full[hi]);
        }
        if (!max) { geo = null; plot.innerHTML = '<svg aria-hidden="true"><line class="g" x1="0" x2="' + W + '" y1="' + (H - .5) + '" y2="' + (H - .5) + '"/><text class="no" x="' + W / 2 + '" y="' + H / 2 + '" text-anchor="middle">None in this period</text></svg>'; return; }
        var step = W / days, y = function (v) { return (H - 8) * v / max; }, x = stack ? function (i) { return step * (i + .5); } : function (i) { return 5 + (W - 10) * i / (days - 1); };
        (smooth ? [0, 1 / 3, 2 / 3, 1] : H > 100 ? [0, .5, 1] : [0]).forEach(function (g) { var yy = Math.round(H - y(max * g)) - .5; h += '<line class="g" x1="0" x2="' + W + '" y1="' + yy + '" y2="' + yy + '"/>'; });
        if (stack) {
          var bw = Math.min(24, Math.max(4, step - 3));
          for (i = 0; i < days; i++) {
            var base = H, last = -1;
            S.forEach(function (s, k) { if (s[i]) last = k; });
            for (k = 0; k < S.length; k++) {
              if (!S[k][i]) continue;
              var bh = Math.max(2, y(S[k][i]) - (k !== last ? 2 : 0)), r = k === last ? Math.min(4, bh, bw / 2) : 0, l = x(i) - bw / 2, tp = base - bh;
              h += '<path class="b c' + c.s[k].c + '" data-i="' + i + '" style="animation-delay:' + i * 12 + 'ms" d="M' + l + ' ' + base + 'V' + (tp + r) + 'Q' + l + ' ' + tp + ' ' + (l + r) + ' ' + tp + 'H' + (l + bw - r) + 'Q' + (l + bw) + ' ' + tp + ' ' + (l + bw) + ' ' + (tp + r) + 'V' + base + 'Z"/>';
              base = tp - (k !== last ? 2 : 0);
            }
          }
        } else S.forEach(function (s, k) {
          var p = smooth ? curve(s.map(function (v, i) { return [x(i), H - y(v)]; })) : s.map(function (v, i) { return x(i).toFixed(1) + ' ' + (H - y(v)).toFixed(1); }).join('L');
          if (smooth) h += '<linearGradient id="' + id + k + '" x1="0" y1="0" x2="0" y2="1"><stop class="c' + c.s[k].c + '" offset="0" stop-opacity=".34"/><stop class="c' + c.s[k].c + '" offset="1" stop-opacity=".02"/></linearGradient><path class="ga" fill="url(#' + id + k + ')" d="M' + p + 'L' + x(days - 1) + ' ' + H + 'L' + x(0) + ' ' + H + 'Z"/>';
          else if (S.length === 1) h += '<path class="a c' + c.s[k].c + '" d="M' + p + 'L' + x(days - 1) + ' ' + H + 'L' + x(0) + ' ' + H + 'Z"/>';
          h += '<path class="l c' + c.s[k].c + '"' + (first ? ' pathLength="1"' : '') + ' d="M' + p + '"/>';
        });
        plot.innerHTML = '<svg aria-hidden="true"><g class="' + (first ? 'in' : '') + '">' + h + '</g><g data-cur></g></svg>';
        geo = { x: x, y: function (v) { return H - y(v); }, H: H, S: S, stack: stack };
        mark(at);
      }
      function mark(i) {
        at = i; say(i);
        if (!geo) return;
        var g = plot.querySelector('g'), cur = plot.querySelector('[data-cur]'), h = '', j = i < 0 ? days - 1 : i;
        if (geo.stack) { g.classList.toggle('has', i >= 0); plot.querySelectorAll('.b').forEach(function (b) { b.classList.toggle('on', +b.getAttribute('data-i') === i); }); }
        else {
          if (i >= 0) h = '<line class="cur" x1="' + geo.x(i) + '" x2="' + geo.x(i) + '" y1="0" y2="' + geo.H + '"/>';
          geo.S.forEach(function (s, k) { h += '<circle class="p c' + c.s[k].c + '" cx="' + geo.x(j) + '" cy="' + geo.y(s[j]) + '" r="4.5"/>'; });
        }
        cur.innerHTML = h;
      }
      function pick(e) { var r = plot.getBoundingClientRect(); var i = Math.max(0, Math.min(days - 1, Math.floor((e.clientX - r.left) / r.width * days))); if (i !== at) { cards.forEach(function (o) { if (o.el !== el) o.clear(); }); mark(i); } }
      plot.addEventListener('pointerdown', pick);
      plot.addEventListener('pointermove', pick);
      plot.addEventListener('pointerleave', function (e) { if (e.pointerType === 'mouse') mark(-1); });
      plot.addEventListener('keydown', function (e) {
        var d = { ArrowLeft: -1, ArrowRight: 1 }[e.key];
        if (d) { e.preventDefault(); mark(Math.max(0, Math.min(days - 1, (at < 0 ? days : at) + (at < 0 ? -1 : d)))); plot.setAttribute('aria-label', (at === days - 1 ? 'Today' : date(at)) + ': ' + c.s.map(function (s) { return s.n + ' ' + num(cut(s, 0)[at]); }).join(', ')); }
        else if (e.key === 'Escape') mark(-1);
      });
      cards.push({ el: el, draw: draw, clear: function () { if (at >= 0) mark(-1); } });
    });

    function all(first) { cards.forEach(function (o) { o.clear(); o.draw(first); }); }
    function set() { deck.querySelectorAll('[data-pc-days]').forEach(function (b) { var on = +b.getAttribute('data-pc-days') === days; b.classList.toggle('on', on); b.setAttribute('aria-pressed', on ? 'true' : 'false'); }); }
    deck.addEventListener('click', function (e) {
      var b = e.target.closest('[data-pc-days]'); if (!b) return;
      cards.forEach(function (o) { o.clear(); });
      days = +b.getAttribute('data-pc-days'); try { localStorage.setItem(KEY, days); } catch (x) {}
      set(); all(true);
    });
    document.addEventListener('pointerdown', function (e) { if (!e.target.closest('[data-pc-plot]')) cards.forEach(function (o) { o.clear(); }); });
    var w = 0; window.addEventListener('resize', function () { if (deck.clientWidth !== w) { w = deck.clientWidth; all(false); } });
    set(); all(true); w = deck.clientWidth;
  });
})();
