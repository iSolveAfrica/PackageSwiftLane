/* Campaign monitor (campaigns.php?id=, views/sl/pages/CampaignMonitor.php): one campaign, live.
 * Reads ajax/comms/campaign_monitor_ajax.php (detail, recipients, message); pause / resume / cancel /
 * duplicate post to ajax/comms/send_ajax.php. Phones come from dataJs/sl/comms_editor.js (SLCommsEditor.phone).
 * Refreshes every 10 seconds while the campaign is sending. Plain JS, needs swiftlane.js. */
(function () {
    'use strict';
    var API = 'ajax/comms/campaign_monitor_ajax.php', SEND = 'ajax/comms/send_ajax.php';
    // Series colours, validated together (fixed order, light and dark): sent, delivered, clicked, seen.
    var SERIES = [['sent', 'Sent', '#2F7FC8'], ['delivered', 'Delivered', '#0EAD78'], ['clicked', 'Clicked', '#E2632A'], ['seen', 'Seen', '#6C4BDD']];
    var CH = { whatsapp: ['WhatsApp', 'i-wa'], sms: ['SMS', 'i-sms'], email: ['Email', 'i-mail'], inapp: ['In-app', 'i-bell'] };
    var STATES = { waiting: ['Waiting', 'onway'], held: ['Paused', 'pending'], sent: ['Sent', 'transit'], delivered: ['Delivered', 'delivered'], seen: ['Seen', 'delivered'],
        clicked: ['Clicked', 'delivered'], failed: ['Failed', 'overdue'], cancelled: ['Cancelled', 'skipped'] };
    var PILL = { draft: '', pending: 'onway', scheduled: 'transit', launching: 'transit', sending: 'sorting', paused: 'onway', sent: 'delivered', cancelled: 'pending' };

    function $(id) { return document.getElementById(id); }
    function esc(t) { return String(t == null ? '' : t).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
    function num(n) { return (+n || 0).toLocaleString(); }
    function pct(a, b) { return b > 0 ? Math.round(a / b * 100) : 0; }
    function toast(m, bad) { if (window.SL && SL.toast) SL.toast(m, bad); }
    function when(s) {
        if (!s) return '';
        var d = new Date(String(s).replace(' ', 'T'));
        if (isNaN(d)) return s;
        var today = new Date(), same = d.toDateString() === today.toDateString();
        return (same ? '' : d.toLocaleDateString(undefined, { month: 'short', day: 'numeric' }) + ', ') + d.toLocaleTimeString(undefined, { hour: '2-digit', minute: '2-digit' });
    }
    function ago(s) {
        if (!s) return '';
        var sec = Math.round((Date.now() - new Date(String(s).replace(' ', 'T')).getTime()) / 1000);
        if (isNaN(sec)) return '';
        if (sec < 60) return 'just now';
        if (sec < 3600) return Math.round(sec / 60) + ' min ago';
        if (sec < 86400) return Math.round(sec / 3600) + ' h ago';
        return Math.round(sec / 86400) + ' d ago';
    }

    function start() {
        var root = $('cmn'), bootEl = $('cmn-boot');
        if (!root || !bootEl) return;
        var B = JSON.parse(bootEl.textContent || '{}'), id = B.id;
        var C = null, timer = null, pvCh = '', dev = 'phone';
        var R = { state: '', channel: '', q: '', page: 1, pages: 1 };

        /* ---------------- detail ---------------- */
        function load(quiet) {
            return SL.get(API, { action: 'detail', id: id }).then(function (j) {
                if (!j.success) { $('cmn-sub').textContent = j.message || 'The campaign could not be loaded.'; return; }
                C = j.campaign;
                draw();
                schedule();
                if (!quiet) loadRows();
            }).catch(function () { $('cmn-sub').textContent = 'No connection. Refresh to try again.'; });
        }
        function schedule() {
            clearTimeout(timer);
            if (C && C.live && !document.hidden) timer = setTimeout(function () { load(true).then(loadRows); }, 10000);
        }
        document.addEventListener('visibilitychange', function () { if (!document.hidden) schedule(); });

        function draw() {
            document.title = C.name + ' · Campaign';
            $('cmn-name').textContent = C.name;
            var st = $('cmn-status'); st.textContent = C.statusLabel; st.className = 'sl-pill ' + (PILL[C.status] || '');
            $('cmn-live').hidden = !C.live;
            var chs = C.channels.map(function (c) { return c.label; }).join(' · ');
            $('cmn-sub').innerHTML = esc(C.audience || 'Audience') + ' · ' + esc(chs) + (C.createdBy ? ' · written by ' + esc(C.createdBy) : '') + (C.approvedBy ? ' · approved by ' + esc(C.approvedBy) : '') +
                (C.launchedAt ? ' · started ' + esc(when(C.launchedAt)) : (C.scheduledAt ? ' · scheduled for ' + esc(when(C.scheduledAt)) : ''));
            var can = C.can || {};
            if ($('cmn-pause')) { $('cmn-pause').hidden = !(can.manage && can.pause); $('cmn-resume').hidden = !(can.manage && can.resume); $('cmn-cancel').hidden = !(can.manage && can.cancel); $('cmn-copy').hidden = !can.manage; }
            progress(); kpis(); channels(); chart(); preview(); lists(); states();
        }

        function progress() {
            var t = C.totals, total = Math.max(t.queued, C.recipients), done = t.sent + t.failed + t.cancelled;
            var p = C.status === 'sent' && !t.waiting && !t.held ? 100 : C.progress;
            $('cmn-bar').firstElementChild.style.width = p + '%';
            $('cmn-bar').setAttribute('aria-valuenow', p);
            $('cmn-bar').classList.toggle('paused', C.status === 'paused');
            $('cmn-prog-t').textContent = C.status === 'draft' || C.status === 'pending' ? 'Not sent yet' : (p >= 100 ? 'Finished: ' + num(done) + ' messages handled' : p + '% done · ' + num(done) + ' of ' + num(total) + ' messages');
            var bits = [];
            if (t.waiting) bits.push(num(t.waiting) + ' waiting');
            if (t.held) bits.push(num(t.held) + ' held while paused');
            if (C.excluded) bits.push(num(C.excluded) + ' left out (no consent, no address, opted out)');
            if (C.throttle) bits.push('at most ' + num(C.throttle) + ' per minute');
            $('cmn-prog-s').textContent = bits.join(' · ');
        }

        function kpis() {
            var t = C.totals;
            var trackSeen = C.channels.some(function (c) { return c.trackSeen; }), trackClick = C.channels.some(function (c) { return c.trackClick; });
            var items = [
                ['i-users', 'People reached', num(C.people), C.recipients ? 'of ' + num(C.recipients) + ' in the audience' : ''],
                ['i-check', 'Delivered', pct(t.delivered, t.sent) + '%', num(t.delivered) + ' of ' + num(t.sent) + ' sent'],
                ['i-eye', 'Seen', trackSeen ? pct(t.seen, t.sent) + '%' : '—', trackSeen ? num(t.seen) + ' messages · ' + num(C.engaged) + ' people' : 'Not tracked on these channels'],
                ['i-link', 'Clicked', trackClick ? pct(t.clicked, t.sent) + '%' : '—', trackClick ? num(t.clicked) + ' people clicked a link' : 'Email links only'],
                ['i-alert', 'Failed', num(t.failed), t.failed ? pct(t.failed, t.queued) + '% of messages' : 'None']
            ];
            $('cmn-kpis').innerHTML = items.map(function (k, i) {
                return '<div class="sl-card cmn-kpi' + (i === 4 && t.failed ? ' bad' : '') + '"><span class="row g6 mut sm"><i class="ic ic-sm ' + k[0] + '" aria-hidden="true"></i>' + esc(k[1]) + '</span><b>' + esc(k[2]) + '</b><small class="mut">' + esc(k[3]) + '</small></div>';
            }).join('');
        }

        function channels() {
            $('cmn-chs').innerHTML = C.channels.map(function (c) {
                var steps = [['Queued', c.queued, c.queued, ''], ['Sent', c.sent, c.queued, 'sent']];
                if (c.trackDelivered) steps.push([c.deliveredLabel, c.delivered, c.sent, 'delivered']);
                if (c.trackSeen) steps.push([c.seenLabel, c.seen, c.sent, 'seen']);
                if (c.trackClick) steps.push(['Clicked', c.clicked, c.sent, 'clicked']);
                var ic = (CH[c.key] || ['', 'i-send'])[1];
                return '<article class="sl-card cmn-ch"><header class="row between g8"><b class="row g6"><i class="ic ic-sm ' + ic + '" aria-hidden="true"></i>' + esc(c.label) + '</b>' +
                    (c.failed ? '<span class="sl-pill overdue">' + num(c.failed) + ' failed</span>' : (c.waiting || c.held ? '<span class="sl-pill onway">' + num(c.waiting + c.held) + ' waiting</span>' : '')) + '</header>' +
                    '<div class="cmn-fun">' + steps.map(function (s) {
                        var p = pct(s[1], s[2]);
                        return '<div class="cmn-step"><span class="cmn-sl">' + esc(s[0]) + '</span><span class="cmn-track"><i class="' + s[3] + '" style="width:' + (s[3] === '' ? 100 : p) + '%"></i></span><b>' + num(s[1]) + '</b><small>' + (s[3] === '' ? '' : p + '%') + '</small></div>';
                    }).join('') + '</div>' +
                    '<p class="mut sm cmn-note">' + esc(c.note) + '</p></article>';
            }).join('') || '<div class="sl-empty">No channel was chosen.</div>';
        }

        /* ---------------- chart: four lines over time, crosshair tooltip, table view ---------------- */
        function chart() {
            var tl = C.timeline || [], box = $('cmn-chart');
            var shown = SERIES.filter(function (s) {
                if (s[0] === 'clicked') return C.channels.some(function (c) { return c.trackClick; });
                if (s[0] === 'seen') return C.channels.some(function (c) { return c.trackSeen; });
                return true;
            });
            $('cmn-tl-step').textContent = C.step ? 'One point per ' + C.step : '';
            $('cmn-legend').innerHTML = shown.length > 1 ? shown.map(function (s) { return '<span><i style="background:' + s[2] + '"></i>' + esc(s[1]) + '</span>'; }).join('') : '';
            if (tl.length < 1) { box.innerHTML = '<div class="sl-empty">Nothing has gone out yet. The chart fills in as messages are sent, delivered and seen.</div>'; $('cmn-tl-table').innerHTML = ''; return; }
            var W = 640, H = 220, L = 40, Rr = 12, T = 12, Bm = 28, iw = W - L - Rr, ih = H - T - Bm;
            var max = 1; tl.forEach(function (p) { shown.forEach(function (s) { max = Math.max(max, p[s[0]]); }); });
            var nice = Math.pow(10, Math.floor(Math.log10(max))), top = Math.ceil(max / nice) * nice;
            var x = function (i) { return L + (tl.length === 1 ? iw / 2 : i * iw / (tl.length - 1)); }, y = function (v) { return T + ih - v / top * ih; };
            var g = '';
            [0, .5, 1].forEach(function (f) { var v = Math.round(top * f), yy = y(v); g += '<line x1="' + L + '" x2="' + (W - Rr) + '" y1="' + yy + '" y2="' + yy + '" class="cmn-grid-l"/><text x="' + (L - 6) + '" y="' + (yy + 4) + '" text-anchor="end" class="cmn-ax">' + num(v) + '</text>'; });
            var lab = function (t) { return String(t).length > 10 ? String(t).slice(5).replace(' ', ' ') : t; };
            [0, Math.floor((tl.length - 1) / 2), tl.length - 1].filter(function (v, i, a) { return a.indexOf(v) === i; }).forEach(function (i) {
                g += '<text x="' + x(i) + '" y="' + (H - 8) + '" text-anchor="' + (i === 0 ? 'start' : (i === tl.length - 1 ? 'end' : 'middle')) + '" class="cmn-ax">' + esc(lab(tl[i].t)) + '</text>';
            });
            var lines = shown.map(function (s) {
                var d = tl.map(function (p, i) { return (i ? 'L' : 'M') + x(i).toFixed(1) + ' ' + y(p[s[0]]).toFixed(1); }).join(' ');
                var dots = tl.length <= 40 ? tl.map(function (p, i) { return p[s[0]] ? '<circle cx="' + x(i).toFixed(1) + '" cy="' + y(p[s[0]]).toFixed(1) + '" r="4" fill="' + s[2] + '" class="cmn-dot"/>' : ''; }).join('') : '';
                return '<path d="' + d + '" fill="none" stroke="' + s[2] + '" stroke-width="2" stroke-linejoin="round" stroke-linecap="round"/>' + dots;
            }).join('');
            box.innerHTML = '<svg viewBox="0 0 ' + W + ' ' + H + '" role="img" aria-label="Messages sent, delivered and seen over time" preserveAspectRatio="none">' + g + lines +
                '<line class="cmn-cross" x1="0" x2="0" y1="' + T + '" y2="' + (T + ih) + '" hidden/><rect class="cmn-hit" x="' + L + '" y="0" width="' + iw + '" height="' + H + '" fill="transparent"/></svg><div class="cmn-tip" hidden></div>';
            var svg = box.querySelector('svg'), cross = box.querySelector('.cmn-cross'), tip = box.querySelector('.cmn-tip');
            box.querySelector('.cmn-hit').addEventListener('mousemove', function (e) {
                var r = svg.getBoundingClientRect(), px = (e.clientX - r.left) / r.width * W;
                var i = tl.length === 1 ? 0 : Math.max(0, Math.min(tl.length - 1, Math.round((px - L) / iw * (tl.length - 1)))), p = tl[i];
                cross.setAttribute('x1', x(i)); cross.setAttribute('x2', x(i)); cross.removeAttribute('hidden');
                tip.hidden = false;
                tip.innerHTML = '<b>' + esc(p.t) + '</b>' + shown.map(function (s) { return '<span><i style="background:' + s[2] + '"></i>' + esc(s[1]) + '<b>' + num(p[s[0]]) + '</b></span>'; }).join('');
                var left = x(i) / W * r.width; tip.style.left = Math.min(r.width - 170, Math.max(0, left + 12)) + 'px';
            });
            box.querySelector('.cmn-hit').addEventListener('mouseleave', function () { tip.hidden = true; cross.setAttribute('hidden', ''); });
            $('cmn-tl-table').innerHTML = '<table class="sl-table"><thead><tr><th>Time</th>' + shown.map(function (s) { return '<th class="num">' + esc(s[1]) + '</th>'; }).join('') + '</tr></thead><tbody>' +
                tl.map(function (p) { return '<tr><td>' + esc(p.t) + '</td>' + shown.map(function (s) { return '<td class="num">' + num(p[s[0]]) + '</td>'; }).join('') + '</tr>'; }).join('') + '</tbody></table>';
        }

        /* ---------------- what they received ---------------- */
        function preview() {
            var keys = C.channelKeys || [];
            if (!pvCh || keys.indexOf(pvCh) < 0) pvCh = keys[0] || '';
            $('cmn-pv-tabs').innerHTML = keys.map(function (k) { return '<button type="button" role="tab" data-pv="' + k + '" class="' + (k === pvCh ? 'on' : '') + '" aria-selected="' + (k === pvCh) + '">' + esc((CH[k] || [k])[0]) + '</button>'; }).join('');
            showPv();
        }
        function showPv() {
            var box = $('cmn-pv'), ct = C.content || {}, sample = B.sample || {};
            $('cmn-dev').hidden = pvCh !== 'email';
            if (pvCh === 'whatsapp' || pvCh === 'sms') {
                box.innerHTML = '<div class="cmn-phone"></div>';
                var ph = SLCommsEditor.phone(box.firstChild, { channel: pvCh, name: pvCh === 'sms' ? (B.senderSms || 'SMS') : (sample.company || 'Business'), sub: pvCh === 'sms' ? 'Text message' : 'Business account', sample: sample, counter: true });
                ph.set(pvCh === 'sms' ? ct.sms : ct.whatsapp, { media: pvCh === 'whatsapp' ? (ct.whatsappMedia || null) : null });
                if (ph.setTicks && pvCh === 'whatsapp') ph.setTicks('read');
            } else if (pvCh === 'email') {
                var e = ct.email || {}, html = SLCommsEditor.fill ? fillHtml(e.html || '', sample) : (e.html || '');
                box.innerHTML = '<div class="cmn-mail ' + dev + '"><div class="cmn-inbox"><span class="cmn-av">' + esc((sample.company || 'S').charAt(0)) + '</span><span class="col"><b>' + esc(sample.company || 'Company') + '</b><span class="cmn-subj">' + esc(SLCommsEditor.fill(e.subject || '(no subject)', sample)) + '</span><small class="mut">' + esc(SLCommsEditor.fill(e.preheader || '', sample)) + '</small></span><small class="mut">now</small></div><iframe sandbox="" title="Email as received"></iframe></div>';
                box.querySelector('iframe').srcdoc = html || '<p style="font:14px sans-serif;color:#777;padding:20px">No email content.</p>';
            } else if (pvCh === 'inapp') {
                box.innerHTML = '<div class="snd-bell cmn-bell"><div class="snd-bell-h"><i class="ic ic-sm i-bell" aria-hidden="true"></i><b>Notifications</b></div><div class="snd-bell-i"><span class="snd-bell-d" aria-hidden="true"></span><span class="col"><span class="sm">' + SLCommsEditor.smsHtml(ct.inapp || '', sample) + '</span><small class="mut">just now</small></span></div></div>';
            } else {
                box.innerHTML = '<div class="sl-empty">No content.</div>';
            }
        }
        function fillHtml(html, sample) { return String(html || '').replace(/\{([a-z_]+)\}/g, function (m, k) { return sample[k] != null ? esc(sample[k]) : m; }); }
        $('cmn-pv-tabs').addEventListener('click', function (e) { var b = e.target.closest('[data-pv]'); if (!b) return; pvCh = b.getAttribute('data-pv'); preview(); });
        $('cmn-dev').addEventListener('click', function (e) { var b = e.target.closest('[data-dev]'); if (!b) return; dev = b.getAttribute('data-dev'); this.querySelectorAll('[data-dev]').forEach(function (x) { x.classList.toggle('on', x === b); }); showPv(); });

        /* ---------------- failures, links, activity ---------------- */
        function lists() {
            $('cmn-fails').innerHTML = (C.fails || []).map(function (f) { return '<div class="cmn-li"><span><small class="mut">' + esc((CH[f.channel] || [f.channel])[0]) + '</small> ' + esc(f.error) + '</span><b>' + num(f.n) + '</b></div>'; }).join('') || '<p class="mut sm">Nothing failed.</p>';
            $('cmn-links').innerHTML = (C.links || []).map(function (l) { return '<div class="cmn-li"><span title="' + esc(l.url) + '">' + esc(l.url.replace(/^https?:\/\//, '')) + '</span><b>' + num(l.n) + '</b><small class="mut">' + num(l.people) + ' people</small></div>'; }).join('') || '<p class="mut sm">No link clicks yet. Clicks are counted on email links.</p>';
            $('cmn-act').innerHTML = (C.activity || []).map(function (a) { return '<li><span class="cmn-adot ' + esc(a.kind) + '" aria-hidden="true"></span><span class="col"><b class="fw5">' + esc(a.text) + '</b><small class="mut">' + esc(when(a.at)) + (a.who ? ' · ' + esc(a.who) : '') + '</small></span></li>'; }).join('') || '<li class="mut sm">No activity yet.</li>';
        }

        /* ---------------- recipients ---------------- */
        function states() {
            var t = C.totals;
            var counts = { '': t.queued + (C.channelKeys.indexOf('inapp') >= 0 ? (C.channels.filter(function (c) { return c.key === 'inapp'; })[0] || { queued: 0 }).queued : 0),
                waiting: t.waiting, held: t.held, sent: Math.max(0, t.sent - t.delivered), delivered: Math.max(0, t.delivered - t.seen), seen: Math.max(0, t.seen - t.clicked), clicked: t.clicked, failed: t.failed, cancelled: t.cancelled };
            counts[''] = C.channels.reduce(function (a, c) { return a + c.queued; }, 0);
            var order = ['', 'waiting', 'held', 'sent', 'delivered', 'seen', 'clicked', 'failed', 'cancelled'];
            $('cmn-states').innerHTML = order.filter(function (k) { return k === '' || counts[k] > 0 || R.state === k; }).map(function (k) {
                return '<button type="button" data-st="' + k + '" class="' + (R.state === k ? 'on' : '') + '" aria-pressed="' + (R.state === k) + '">' + esc(k === '' ? 'Everyone' : STATES[k][0]) + ' <em>' + num(counts[k]) + '</em></button>';
            }).join('');
            var sel = $('cmn-rch');
            if (sel.options.length === 1) C.channelKeys.forEach(function (k) { var o = document.createElement('option'); o.value = k; o.textContent = (CH[k] || [k])[0]; sel.appendChild(o); });
        }
        $('cmn-states').addEventListener('click', function (e) { var b = e.target.closest('[data-st]'); if (!b) return; R.state = b.getAttribute('data-st'); R.page = 1; states(); loadRows(); });
        $('cmn-rch').addEventListener('change', function () { R.channel = this.value; R.page = 1; loadRows(); });
        var qt; $('cmn-rq').addEventListener('input', function () { clearTimeout(qt); var v = this.value.trim(); qt = setTimeout(function () { R.q = v; R.page = 1; loadRows(); }, 250); });
        $('cmn-prev').addEventListener('click', function () { if (R.page > 1) { R.page--; loadRows(); } });
        $('cmn-next').addEventListener('click', function () { if (R.page < R.pages) { R.page++; loadRows(); } });

        function loadRows() {
            return SL.get(API, { action: 'recipients', id: id, state: R.state, channel: R.channel, q: R.q, page: R.page }).then(function (j) {
                if (!j.success) { $('cmn-rows').innerHTML = '<tr><td colspan="8" class="mut">' + esc(j.message || 'Not loaded.') + '</td></tr>'; return; }
                R.pages = j.pages;
                $('cmn-rows').innerHTML = j.rows.map(function (r) {
                    var s = STATES[r.state] || [r.state, ''], ch = CH[r.channel] || [r.channel, 'i-send'];
                    var cell = function (v) { return v ? '<span title="' + esc(v) + '">' + esc(when(v)) + '</span>' : '<span class="mut">—</span>'; };
                    return '<tr' + (r.id ? ' data-msg="' + r.id + '" tabindex="0" class="cmn-click"' : '') + '><td><span class="col"><b class="fw5">' + esc(r.name) + '</b><small class="mut">' + esc([r.locker, r.to].filter(Boolean).join(' · ')) + '</small></span></td>' +
                        '<td><span class="row g6"><i class="ic ic-sm ' + ch[1] + '" aria-hidden="true"></i>' + esc(ch[0]) + '</span></td>' +
                        '<td><span class="sl-pill ' + s[1] + '"' + (r.error ? ' title="' + esc(r.error) + '"' : '') + '>' + esc(s[0]) + '</span>' + (r.state === 'waiting' && r.sendAfter ? '<small class="mut cmn-due">' + esc(when(r.sendAfter)) + '</small>' : '') + (r.state === 'failed' && r.error ? '<small class="cmn-err">' + esc(r.error) + '</small>' : '') + '</td>' +
                        '<td class="sm">' + cell(r.sentAt) + '</td><td class="sm">' + cell(r.deliveredAt) + '</td><td class="sm">' + cell(r.seenAt) + '</td><td class="sm">' + cell(r.clickedAt) + '</td>' +
                        '<td>' + (r.id ? '<button type="button" class="sl-btn ghost sm" data-msg-open="' + r.id + '">Open</button>' : '') + '</td></tr>';
                }).join('') || '<tr><td colspan="8"><div class="sl-empty">Nobody matches.</div></td></tr>';
                $('cmn-rcount').textContent = num(j.total) + ' message' + (j.total === 1 ? '' : 's') + (j.pages > 1 ? ' · page ' + j.page + ' of ' + j.pages : '');
                $('cmn-prev').disabled = j.page <= 1; $('cmn-next').disabled = j.page >= j.pages;
            });
        }
        $('cmn-rows').addEventListener('click', function (e) { var t = e.target.closest('[data-msg]'); if (t) openMsg(+t.getAttribute('data-msg')); });
        $('cmn-rows').addEventListener('keydown', function (e) { if (e.key !== 'Enter') return; var t = e.target.closest('[data-msg]'); if (t) openMsg(+t.getAttribute('data-msg')); });

        function openMsg(mid) {
            $('cmn-dlg').hidden = false; document.body.style.overflow = 'hidden';
            $('cmn-msg').innerHTML = '<p class="mut sm">Loading…</p>';
            SL.get(API, { action: 'message', id: id, msg: mid }).then(function (j) {
                if (!j.success) { $('cmn-msg').innerHTML = '<p class="mut">' + esc(j.message) + '</p>'; return; }
                var m = j.message, ch = CH[m.channel] || [m.channel];
                $('cmn-dlg-h').textContent = (m.name || m.to) + ' · ' + ch[0];
                $('cmn-dlg-s').textContent = [m.locker, m.to].filter(Boolean).join(' · ') + (m.attempts > 1 ? ' · ' + m.attempts + ' attempts' : '');
                var steps = '<ol class="cmn-steps">' + m.steps.map(function (s) { return '<li class="' + esc(s.k) + '"><b>' + esc(s.l) + '</b><small class="mut">' + esc(s.at ? when(s.at) + ' · ' + ago(s.at) : '') + '</small></li>'; }).join('') + '</ol>';
                var ev = (m.events || []).filter(function (x) { return x.event === 'click'; }).map(function (x) { return '<div class="cmn-li"><span>' + esc(String(x.url).replace(/^https?:\/\//, '')) + '</span><small class="mut">' + esc(when(x.at)) + '</small></div>'; }).join('');
                $('cmn-msg').innerHTML = '<div class="cmn-msg-g"><div class="cmn-msg-pv"></div><div class="col g12">' + steps + (ev ? '<div class="col g6"><b class="sm">Links clicked</b>' + ev + '</div>' : '') + '</div></div>';
                var pv = $('cmn-msg').querySelector('.cmn-msg-pv');
                if (m.channel === 'email') {
                    pv.innerHTML = '<div class="cmn-mail phone"><div class="cmn-inbox"><span class="col"><b class="cmn-subj">' + esc(m.subject || '(no subject)') + '</b><small class="mut">to ' + esc(m.to) + '</small></span></div><iframe sandbox="" title="Email as received"></iframe></div>';
                    pv.querySelector('iframe').srcdoc = m.html || ('<pre style="font:14px sans-serif;white-space:pre-wrap;padding:16px">' + esc(m.body) + '</pre>');
                } else {
                    var ph = SLCommsEditor.phone(pv, { channel: m.channel === 'sms' ? 'sms' : 'whatsapp', name: m.channel === 'sms' ? (B.senderSms || 'SMS') : ((B.sample || {}).company || 'Business'), sub: m.channel === 'sms' ? 'Text message' : 'Business account', counter: false });
                    ph.set(m.body);
                    if (ph.setTicks && m.channel === 'whatsapp') ph.setTicks(m.state === 'seen' || m.state === 'clicked' ? 'read' : (m.state === 'delivered' ? 'delivered' : (m.state === 'sent' ? 'sent' : 'pending')));
                }
            });
        }
        document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !$('cmn-dlg').hidden) { $('cmn-dlg').hidden = true; document.body.style.overflow = ''; } });

        /* ---------------- actions ---------------- */
        function act(action, confirmText, after) {
            (confirmText ? SL.ask(confirmText, confirmText.split(' ')[0] + ' campaign') : Promise.resolve(true)).then(function (yes) { if (!yes) return;
              SL.post(SEND, { action: action, id: id }).then(function (j) {
                  toast(j.message || (j.success ? 'Done' : 'Not done'), !j.success);
                  if (j.success) { if (after) after(j); else load(); }
              }).catch(function (e) { toast(e.message || SL.netError, true); });
            });
        }
        if ($('cmn-pause')) {
            $('cmn-pause').addEventListener('click', function () { act('campaign_pause', 'Pause this campaign? Messages not sent yet are held until you resume.'); });
            $('cmn-resume').addEventListener('click', function () { act('campaign_resume', ''); });
            $('cmn-cancel').addEventListener('click', function () { act('campaign_cancel', 'Cancel this campaign? Messages not sent yet will never be sent. This cannot be undone.'); });
            $('cmn-copy').addEventListener('click', function () { act('campaign_duplicate', '', function (j) { location.href = B.sendUrl + (B.sendUrl.indexOf('?') < 0 ? '?' : '&') + 'mode=campaign&campaign=' + encodeURIComponent(j.id) + '#snd-who'; }); });
        }
        $('cmn-refresh').addEventListener('click', function () { load(); });

        load();
    }

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start); else start();
})();
