/* Log centre on a phone (views/sl/phone/LogCenter.php): one line in full, the hourly alert, and an explanation when asked for. */
(function () {
  'use strict';
  var m = document.querySelector('[data-lc]'); if (!m) return;
  var EP = 'ajax/sl/log_center_ajax.php', SL = window.SL, src = m.getAttribute('data-lc'), range = m.getAttribute('data-range'), id = '', n = 0;
  function $(s) { return document.querySelector(s); }
  function msg(j, t) { return (j && (j.error || j.message)) || t; }
  var NAMES = { time: 'When', created_at: 'When', level: 'Kind', kind: 'Log', source: 'From', source_label: 'From', file: 'File', line: 'Line', user: 'Person', user_name: 'Person', actor_name: 'Person', module_label: 'Area', module: 'Area', label: 'Action', action_label: 'Action', outcome: 'Result', ip: 'Address', channel: 'Channel', status: 'Status', recipient: 'To', recipient_name: 'To', to: 'Number or email', recipient_address: 'Number or email', origin: 'Sent by', subject: 'Subject', detail: 'Detail', status_detail: 'Detail', entity_label: 'About', target: 'About', date: 'Day', check_in_time: 'Checked in', check_out_time: 'Last activity', utilisation: 'Busy, in %', events: 'Actions', created_count: 'Packages created', edited_count: 'Packages edited', uri: 'Page', request_uri: 'Page', method: 'Method', user_agent: 'Browser' };
  var DAYS = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'], MONTHS = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
  var WORDS = { err: 'Error', warn: 'Warning', info: 'Information', audit: 'Activity', login: 'Sign-ins', cron: 'Timed jobs', api: 'API', php: 'Program', web: 'Web server', sms: 'SMS', whatsapp: 'WhatsApp' };
  /* dates, codes and browser names as people write them; addresses, files and names stay as they are */
  function say(k, v) {
    var m = /^(\d{4})-(\d\d)-(\d\d)(?:[ T](\d\d:\d\d))?/.exec(v);
    if (m && ['time', 'created_at', 'date'].indexOf(k) >= 0) return DAYS[new Date(m[1], m[2] - 1, m[3]).getDay()] + ' ' + (+m[3]) + ' ' + MONTHS[m[2] - 1] + ' ' + m[1] + (m[4] ? ', ' + m[4] : '');
    if (['level', 'kind', 'channel', 'status', 'outcome', 'module'].indexOf(k) >= 0) { var w = v.replace(/_/g, ' '); return WORDS[v.toLowerCase()] || w.charAt(0).toUpperCase() + w.slice(1); }
    if (k === 'user_agent') {
      var b = (/Edg\//.exec(v) && 'Edge') || (/OPR\//.exec(v) && 'Opera') || (/Firefox|FxiOS/.exec(v) && 'Firefox') || (/Chrome|CriOS/.exec(v) && 'Chrome') || (/Safari/.exec(v) && 'Safari'), o = (/iPhone/.exec(v) && 'iPhone') || (/iPad/.exec(v) && 'iPad') || (/Android/.exec(v) && 'Android') || (/Windows/.exec(v) && 'Windows') || (/Mac OS X/.exec(v) && 'Mac') || (/Linux/.exec(v) && 'Linux');
      return b ? b + (o ? ' on ' + o : '') : v;
    }
    return v;
  }
  var LONG = ['message', 'summary', 'body', 'text', 'trace', 'stack'];
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-lc-id]'); if (!b) return;
    id = b.getAttribute('data-lc-id'); var mine = ++n, kv = $('[data-lc-kv]'), pre = $('[data-lc-text]'), an = $('[data-lc-answer]');
    kv.innerHTML = ''; an.hidden = true; pre.hidden = false; pre.textContent = b.querySelector('b').textContent; b.focus(); SL.sheet('logline', b);
    SL.post(EP, { action: 'detail', source: src, id: id, range: range }).then(function (j) {
      if (mine !== n) return; if (!j.ok) { SL.toast(msg(j, 'That line could not be loaded'), true); return; }
      var r = j.row || {}, long = [];
      if (r.source_label) delete r.source; if (r.module_label) delete r.module; if (r.file === r.source) delete r.file;
      Object.keys(r).forEach(function (k) {
        var v = r[k]; if (v === null || v === '' || typeof v === 'object') return; v = String(v);
        if (LONG.indexOf(k) >= 0) { if (long.indexOf(v) < 0) long.push(v); return; }
        if (!NAMES[k] || kv.querySelector('[data-n="' + NAMES[k] + '"]')) return;
        var d = document.createElement('div'), s = document.createElement('span'), t = document.createElement('b'); d.setAttribute('data-n', NAMES[k]); s.textContent = NAMES[k]; t.textContent = say(k, v).slice(0, 300); d.appendChild(s); d.appendChild(t); kv.appendChild(d);
      });
      (j.segments || []).forEach(function (g) { long.push(g.start + ' to ' + g.end + ', ' + g.minutes + ' min ' + (g.type === 'active' ? 'busy' : 'quiet') + (g.actions.length ? '\n' + g.actions.map(function (a) { return '  ' + a.at + ' ' + a.label; }).join('\n') : '')); });
      if (long.length) pre.textContent = long.join('\n\n').slice(0, 6000);
    }).catch(function (x) { if (mine === n) SL.toast(x.message || 'No connection', true); });
  });
  var ex = $('[data-lc-explain]');
  if (ex) ex.addEventListener('click', function () {
    var t = ex.innerHTML, mine = n; ex.disabled = true; ex.setAttribute('aria-busy', 'true'); ex.textContent = 'Reading the line…';
    SL.post(EP, { action: 'ai_explain', source: src, id: id, range: range }).then(function (j) {
      if (mine !== n) return; if (!j.ok) throw new Error(msg(j, 'No answer. Try again later.'));
      var a = $('[data-lc-answer]'); a.querySelector('span').textContent = String(j.answer || '').replace(/\*\*/g, ''); a.querySelector('span').style.whiteSpace = 'pre-line'; a.hidden = false; a.scrollIntoView({ block: 'nearest' });
    }).catch(function (x) { SL.toast(x.message || 'No connection', true); }).finally(function () { ex.disabled = false; ex.removeAttribute('aria-busy'); ex.innerHTML = t; });
  });
  document.addEventListener('mx:switch', function (e) {
    var s = e.target.closest('[data-lc-alert]'); if (!s) return; var on = e.detail.on, old = s.getAttribute('data-lc-alert');
    function back(t) { s.classList.toggle('on', !on); s.setAttribute('aria-checked', String(!on)); SL.toast(t, true); }
    s.setAttribute('aria-busy', 'true');
    SL.post(EP, on ? { action: 'save_query', source: 'system', name: 'Errors passed 10 an hour', q: 'level:err', threshold: 10, window: '1h' } : { action: 'delete_query', source: 'system', id: old }).then(function (j) {
      if (!j.ok) { back(msg(j, 'Not saved')); return; }
      var mine = (j.saved || []).filter(function (q) { return q.mine && q.q === 'level:err' && q.alert && q.alert.threshold === 10 && q.alert.window === '1h'; })[0];
      s.setAttribute('data-lc-alert', mine ? mine.id : 0); SL.toast(on ? 'You will see it here when errors pass 10 an hour' : 'Alert is off');
    }).catch(function (x) { back(x.message || 'No connection'); }).finally(function () { s.removeAttribute('aria-busy'); });
  });
})();
