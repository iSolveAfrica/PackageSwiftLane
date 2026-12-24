/* Finance screens of the tablet: the table of a report, the note of an invoice, the lines of a budget. */
(function () {
  'use strict';
  var clean = function (t) { return t.replace(/Warning: .*? on line \d+/g, '').replace(/\s+/g, ' ').trim(); };
  var isNum = function (t) { return /^[^\w\s]{0,3}\s*(US\$|USD|GHS|GH₵)?\s*[^\w\s]?-?[\d.,]+%?$/.test(t); };
  function none(box, icon, text) { box.innerHTML = '<div class="none"><i class="ic i-' + icon + '" aria-hidden="true"></i><b></b></div>'; box.querySelector('b').textContent = text; }
  /* the endpoint answers with an old table: its texts and first link are put in a clean one */
  function draw(box, html) {
    var doc = new DOMParser().parseFromString(html, 'text/html'), t = doc.querySelector('table'), rows = t ? [].slice.call(t.querySelectorAll('tbody tr')) : [];
    rows = rows.filter(function (r) { return r.cells.length > 1; });
    if (!rows.length) return none(box, 'chart', 'Nothing in this period');
    var heads = [].map.call(t.querySelectorAll('thead th'), function (h) { return clean(h.textContent); }), max = 100, out = document.createElement('table');
    out.className = 'tbl';
    var tr = document.createElement('tr'), right = heads.map(function (h, i) { return rows.slice(0, 20).every(function (r) { return !r.cells[i] || !clean(r.cells[i].textContent) || isNum(clean(r.cells[i].textContent)); }) && rows.slice(0, 20).some(function (r) { return r.cells[i] && isNum(clean(r.cells[i].textContent)); }); });
    /* a column nobody filled in only takes room */
    var full = heads.map(function (h, i) { return h !== '' && rows.slice(0, max).some(function (r) { return r.cells[i] && !/^(N\/A|-)?$/.test(clean(r.cells[i].textContent)); }); });
    if (box.hasAttribute('data-tm-plain')) heads.forEach(function (h, i) { if (/total|discount|insurance|tax|tariff|price|amount|value|balance|duties|paid|fee|cost|charge/i.test(h)) full[i] = false; });
    heads.forEach(function (h, i) { if (!full[i]) return; var th = document.createElement('th'); th.textContent = h; if (right[i]) th.className = 'n'; tr.appendChild(th); });
    out.appendChild(document.createElement('thead')).appendChild(tr);
    var body = out.appendChild(document.createElement('tbody'));
    var line = function (r, sum) {
      var row = document.createElement('tr'), at = 0; if (sum) row.className = 'sum';
      [].forEach.call(r.cells, function (c) {
        var td = document.createElement('td'), marks = c.querySelectorAll('.label'), a = c.querySelector('a[href]');
        var text = marks.length ? [].map.call(marks, function (m) { return clean(m.textContent).replace(/_/g, ' '); }).join(', ') : clean(c.textContent);
        if (text === 'N/A' || text === '-') text = '';
        var span = full.slice(at, at + c.colSpan).filter(Boolean).length, day = /^(\d{4})-(\d\d)-(\d\d)/.exec(text);
        if (!span) { at += c.colSpan; return; }
        if (span > 1) td.colSpan = span;
        if (day) { text = +day[3] + ' ' + 'Jan Feb Mar Apr May Jun Jul Aug Sep Oct Nov Dec'.split(' ')[day[2] - 1] + ' ' + day[1]; td.className = 'day'; }
        if (right[at + c.colSpan - 1] || sum && isNum(text)) td.className = 'n';
        at += c.colSpan;
        if (a && /^[\w./?=&;-]+$/.test(a.getAttribute('href'))) { var l = document.createElement('a'); l.href = a.getAttribute('href'); l.className = 'lk-all'; l.textContent = text || 'Open'; td.appendChild(l); } else td.textContent = text;
        row.appendChild(td);
      });
      body.appendChild(row);
    };
    rows.slice(0, max).forEach(function (r) { line(r); });
    [].forEach.call(t.querySelectorAll('tfoot tr'), function (r) { line(r, true); });
    box.textContent = '';
    /* the biggest customer of the period stands above their parcels */
    var who = doc.querySelector('.card-title');
    if (who) {
      var say = [].map.call(doc.querySelectorAll('.card-subtitle'), function (x) { return clean(x.textContent); }).filter(Boolean).join(', '), top = document.createElement('div');
      top.className = 'lr still tm-who'; top.innerHTML = '<span class="gi"><i class="ic i-star" aria-hidden="true"></i></span><span class="tx"><b></b><small></small></span>';
      top.querySelector('b').textContent = clean(who.textContent); top.querySelector('small').textContent = say; box.appendChild(top);
    }
    var wrap = document.createElement('div'); wrap.className = 'tm-tw'; wrap.appendChild(out); box.appendChild(wrap);
    if (rows.length > max) { var p = document.createElement('p'); p.className = 'tm-m tm-rest'; p.textContent = 'The first ' + max + ' of ' + rows.length.toLocaleString() + '. Download the report for the rest.'; box.appendChild(p); }
  }
  var run = 0;
  function reports() {
    var box = document.querySelector('[data-tm-report]'); if (!box || box.dataset.at) return;
    var me = ++run; box.dataset.at = '1';
    fetch(box.getAttribute('data-tm-report'), { credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } }).then(function (r) { if (!r.ok) throw 0; return r.text(); }).then(function (t) { if (me === run) draw(box, t); }).catch(function () { if (me === run) none(box, 'alert', 'The report did not load'); });
  }
  document.addEventListener('tb:swap', reports); reports();

  /* find a report by a word; the word stays while another report is opened */
  var word = '';
  function find() {
    var i = document.querySelector('[data-tm-find]'), hit = 0; if (!i) return;
    if (i.value !== word) i.value = word;
    var w = word.trim().toLowerCase(), list = i.closest('section');
    list.querySelectorAll('.rows>.lr').forEach(function (r) { var on = !w || r.textContent.toLowerCase().indexOf(w) >= 0; r.hidden = !on; if (on) hit++; });
    list.querySelector('[data-tm-none]').hidden = hit > 0 || !w;
  }
  document.addEventListener('input', function (e) { if (e.target.matches('[data-tm-find]')) { word = e.target.value; find(); } });
  document.addEventListener('click', function (e) { if (e.target.closest('[data-tm-all]')) { word = ''; find(); } });
  document.addEventListener('tb:swap', find);

  /* invoice: the note is on the paper while it is typed; Mr. GEE writes a draft */
  document.addEventListener('input', function (e) { if (!e.target.matches('[data-ib-note]')) return; var p = document.querySelector('[data-ib-show]'); if (p) p.textContent = e.target.value; });
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-ib-ai]'); if (!b) return;
    var f = b.closest('form'), msg = f.querySelector('[data-ib-ai-msg]'), note = f.querySelector('[data-ib-note]'), fd = new FormData();
    new FormData(f).forEach(function (v, k) { if (/csrf|^order$|^description$/.test(k)) fd.append(k, v); });
    b.disabled = true; msg.textContent = 'Writing';
    fetch('ajax/sl/invoice_builder_ai.php', { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json().then(function (j) {
      if (r.ok && j.note) { note.value = j.note; note.dispatchEvent(new Event('input', { bubbles: true })); msg.textContent = 'Check it before you make the invoice'; } else msg.textContent = j.message || 'Mr. GEE cannot answer now'; }); })
      .catch(function () { msg.textContent = 'Mr. GEE cannot answer now'; }).then(function () { b.disabled = false; });
  });

  /* budget: add a line, and what is left to share out */
  function sum(f) {
    var n = function (v) { return Math.round(parseFloat(String(v).replace(/,/g, '')) * 100) || 0; }, left = n(f.querySelector('[name=total]').value);
    f.querySelectorAll('[name="line_amount[]"]').forEach(function (i) { left -= n(i.value); });
    var o = f.querySelector('[data-tm-left]'); o.textContent = left === 0 ? 'All shared out' : (Math.abs(left) / 100).toLocaleString(undefined, { minimumFractionDigits: 2 }) + (left > 0 ? ' left to share out' : ' too much'); o.className = left === 0 ? 'up' : 'wn';
  }
  document.addEventListener('input', function (e) { var f = e.target.closest('[data-tm-budget]'); if (f) sum(f); });
  document.addEventListener('click', function (e) {
    var add = e.target.closest('[data-tm-line]'), out = e.target.closest('[data-tm-gone]'), f = e.target.closest('[data-tm-budget]'); if (!f || !add && !out) return;
    var all = f.querySelectorAll('.tm-bl');
    if (add) { var n = all[all.length - 1].cloneNode(true); n.querySelectorAll('input,select').forEach(function (i) { i.value = ''; }); all[all.length - 1].after(n); n.querySelector('select').focus(); }
    else if (all.length > 1) out.closest('.tm-bl').remove(); else all[0].querySelectorAll('input,select').forEach(function (i) { i.value = ''; });
    sum(f);
  });
  document.addEventListener('change', function (e) { var s = e.target; if (!s.matches('[data-tm-budget] [name="line_category[]"]')) return; var a = s.options[s.selectedIndex].getAttribute('data-acc'), t = s.closest('.tm-bl').querySelector('[name="line_account[]"]'); if (a && a !== '0' && !t.value) t.value = a; });
  document.querySelectorAll('[data-tm-budget]').forEach(sum);
})();
