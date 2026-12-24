(function () {
  'use strict';
  document.querySelectorAll('[data-accounting-print]').forEach(function (button) {
    button.addEventListener('click', function () { window.print(); });
  });
  document.querySelectorAll('[data-bank-csv]').forEach(function (input) {
    input.addEventListener('change', async function () {
      var file = input.files[0];
      if (!file) return;
      if (file.size > 500000) { input.setCustomValidity('Choose a CSV file smaller than 500 KB.'); input.reportValidity(); return; }
      input.setCustomValidity('');
      input.closest('form').querySelector('textarea[name=csv]').value = await file.text();
    });
  });
  var add = document.querySelector('[data-add-journal-line]');
  if (add) add.addEventListener('click', function () {
    var container = document.querySelector('[data-journal-lines]');
    if (container.children.length >= 100) return;
    var row = container.firstElementChild.cloneNode(true);
    row.querySelectorAll('input').forEach(function (input) { input.value = '0'; });
    container.appendChild(row);
    row.querySelector('select').focus();
  });
  document.querySelectorAll('.ac-form').forEach(function (form) {
    form.addEventListener('submit', function (event) {
      var action = form.querySelector('[name=action]').value;
      if (['bank_delete', 'reverse', 'settings', 'document_void', 'check_void', 'document_cancel', 'journal_cancel', 'bank_void', 'bank_unmatch', 'bill_payment_void'].includes(action) && !form.closest('#acd_dlg') && form._sure !== true) {
        event.preventDefault();
        var words = event.submitter ? event.submitter.textContent.trim() : '';
        SL.ask('Apply this change to the accounting records?', words && words.length <= 28 ? words : 'Apply', function () { form._sure = true; form.requestSubmit(event.submitter || undefined); });
        return;
      }
      form._sure = false;
      form.querySelectorAll('button[type=submit]').forEach(function (button) { button.disabled = true; button.textContent = 'Saving…'; });
    });
  });
  document.querySelectorAll('.ac-table-wrap').forEach(function (wrap) {
    var rows = Array.from(wrap.querySelectorAll('tbody tr'));
    wrap.querySelectorAll('th').forEach(function (header, column) {
      var button = document.createElement('button');
      button.type = 'button'; button.textContent = header.textContent;
      header.textContent = ''; header.appendChild(button);
      button.addEventListener('click', function () {
        var ascending = header.getAttribute('aria-sort') !== 'ascending';
        wrap.querySelectorAll('th').forEach(function (h) { h.removeAttribute('aria-sort'); });
        header.setAttribute('aria-sort', ascending ? 'ascending' : 'descending');
        rows.sort(function (a, b) {
          var aa = a.cells[column].textContent, bb = b.cells[column].textContent;
          var money = aa.startsWith('GH₵') && bb.startsWith('GH₵');
          var order = money ? Number(aa.replace(/[^0-9.-]/g, '')) - Number(bb.replace(/[^0-9.-]/g, '')) : aa.localeCompare(bb, undefined, {numeric: true});
          return ascending ? order : -order;
        });
        rows.forEach(function (row) { wrap.querySelector('tbody').appendChild(row); });
      });
    });
    if (rows.length < 8) return;
    var label = document.createElement('label');
    label.className = 'ac-table-search';
    label.textContent = 'Search these rows';
    var input = document.createElement('input');
    input.type = 'search';
    label.appendChild(input);
    wrap.parentNode.insertBefore(label, wrap);
    input.addEventListener('input', function () {
      var term = input.value.toLocaleLowerCase();
      rows.forEach(function (row) { row.hidden = !row.textContent.toLocaleLowerCase().includes(term); });
    });
  });

  var payload = document.getElementById('accounting-chart-data');
  if (!payload) return;
  var data = JSON.parse(payload.textContent);
  var palette = { income: '#268164', expense: '#dfad59', cashIn: '#4e8ca7', cashOut: '#d98774', grid: '#e6ece8', text: '#708077' };
  function short(value) {
    var n = value / 100;
    return Math.abs(n) >= 1000000 ? (n / 1000000).toFixed(1) + 'm' : Math.abs(n) >= 1000 ? (n / 1000).toFixed(1) + 'k' : n.toFixed(0);
  }
  function render(canvas) {
    var width = canvas.clientWidth, height = 240, ratio = window.devicePixelRatio || 1;
    canvas.width = width * ratio; canvas.height = height * ratio;
    var ctx = canvas.getContext('2d'); ctx.scale(ratio, ratio);
    var kind = canvas.dataset.accountingChart;
    var values = [], labels = [], series = [], colors = [];
    if (kind === 'expenses') {
      var categories = data.categories.slice(0, 6);
      labels = categories.map(function (r) { return r.name; });
      series = [categories.map(function (r) { return +r.amount; })]; colors = [palette.expense];
    } else {
      labels = data.trend.map(function (r) { return r.month.slice(5) + '/' + r.month.slice(2, 4); });
      var keys = kind === 'cash' ? ['cash_in', 'cash_out'] : kind === 'income' ? ['income'] : ['income', 'expense'];
      series = keys.map(function (key) { return data.trend.map(function (r) { return +r[key]; }); });
      colors = kind === 'cash' ? [palette.cashIn, palette.cashOut] : [palette.income, palette.expense];
    }
    series.forEach(function (s) { values = values.concat(s); });
    if (!values.some(function (n) { return n !== 0; })) {
      ctx.font = '13px sans-serif'; ctx.fillStyle = palette.text; ctx.textAlign = 'center';
      ctx.fillText('No posted activity in this period', width / 2, 115);
      return;
    }
    var min = Math.min(0, ...values), max = Math.max(100, ...values);
    var left = 52, right = width - 15, top = 28, bottom = 205;
    var y = function (value) { return bottom - (value - min) / (max - min) * (bottom - top); };
    ctx.font = '10px sans-serif'; ctx.fillStyle = palette.text;
    for (var tick = 0; tick <= 4; tick++) {
      var amount = min + (max - min) * tick / 4;
      ctx.beginPath(); ctx.strokeStyle = palette.grid; ctx.moveTo(left, y(amount)); ctx.lineTo(right, y(amount)); ctx.stroke();
      ctx.textAlign = 'right'; ctx.fillText(short(amount), left - 10, y(amount) + 3);
    }
    var group = (right - left) / Math.max(labels.length, 1);
    var barWidth = Math.min(28, group * 0.7 / series.length);
    labels.forEach(function (label, index) {
      var x = left + group * (index + 0.5);
      series.forEach(function (s, n) {
        var value = s[index], yy = y(value), zero = y(0);
        ctx.fillStyle = colors[n]; ctx.fillRect(x - series.length * barWidth / 2 + n * barWidth, Math.min(yy, zero), Math.max(1, barWidth - 3), Math.max(1, Math.abs(zero - yy)));
      });
      if (index % Math.max(1, Math.ceil(labels.length / (width < 400 ? 5 : 12))) === 0) {
        ctx.fillStyle = palette.text; ctx.textAlign = 'center';
        ctx.fillText(label.length > 15 ? label.slice(0, 13) + '…' : label, x, 225, Math.max(40, group * 1.6));
      }
    });
    var legend = kind === 'cash' ? ['Received', 'Paid'] : kind === 'income' ? ['Income'] : kind === 'expenses' ? ['Expense'] : ['Income', 'Expense'];
    legend.forEach(function (name, i) {
      ctx.fillStyle = colors[i]; ctx.fillRect(left + i * 95, 5, 8, 8);
      ctx.fillStyle = palette.text; ctx.textAlign = 'left'; ctx.fillText(name, left + 13 + i * 95, 13);
    });
  }
  var charts = Array.from(document.querySelectorAll('[data-accounting-chart]'));
  var resize = new ResizeObserver(function () { charts.forEach(render); });
  charts.forEach(function (canvas) { resize.observe(canvas); render(canvas); });
})();

/* AI insights and questions on every accounting page (ajax/sl/accounting_ai.php). */
(function () {
  'use strict';
  var box = document.querySelector('[data-acc-ai]');
  if (!box) return;
  var out = box.querySelector('[data-acc-ai-out]'), go = box.querySelector('[data-acc-ai-go]'), ask = box.querySelector('[data-acc-ai-ask]');
  function render(text) {
    out.replaceChildren();
    var list = null;
    String(text).split(/\n+/).forEach(function (line) {
      line = line.trim(); if (!line) return;
      var bullet = /^[-•*]\s+/.test(line); line = line.replace(/^[-•*]\s+/, '').replace(/\*\*/g, '');
      if (bullet) { if (!list) { list = document.createElement('ul'); out.appendChild(list); } var li = document.createElement('li'); li.textContent = line; list.appendChild(li); }
      else { list = null; var p = document.createElement('p'); p.textContent = line; out.appendChild(p); }
    });
  }
  async function run(question, button) {
    var label = button.textContent; button.disabled = true; button.textContent = 'Thinking…';
    out.hidden = false; out.classList.add('loading'); out.textContent = question ? 'Reading the books to answer…' : 'Reading this page’s figures…';
    var fd = new FormData();
    ['view', 'from', 'to', 'report', 'account'].forEach(function (k) { fd.set(k, box.dataset[k] || ''); });
    fd.set('question', question || ''); fd.set('_csrf_token', box.dataset.csrf);
    var ctl = new AbortController(), t = setTimeout(function () { ctl.abort(); }, 90000);
    try {
      var r = await fetch('ajax/sl/accounting_ai.php', { method: 'POST', body: fd, credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-Token': box.dataset.csrf }, signal: ctl.signal });
      var j = await r.json().catch(function () { return { success: false, message: 'The server answered HTTP ' + r.status + '.' }; });
      out.classList.remove('loading');
      if (!j.success) { out.textContent = j.message || 'Mr. GEE could not answer.'; out.classList.add('error'); return; }
      out.classList.remove('error'); render(j.text);
    } catch (e) { out.classList.remove('loading'); out.classList.add('error'); out.textContent = 'Mr. GEE took too long to answer. Try again.'; }
    finally { clearTimeout(t); button.disabled = false; button.textContent = label; }
  }
  go.addEventListener('click', function () { run('', go); });
  ask.addEventListener('submit', function (e) { e.preventDefault(); var q = ask.elements.question.value.trim(); if (q) run(q, ask.querySelector('button')); });
})();

/* Suggest the managed account detail types (Settings › Account detail types) when adding or importing accounts. */
(function () {
  if (!document.getElementById('acc-detail-types')) return;
  document.querySelectorAll('input[name=detail_type]').forEach(function (i) { i.setAttribute('list', 'acc-detail-types'); i.setAttribute('autocomplete', 'off'); });
})();
