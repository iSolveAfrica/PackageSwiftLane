/* Campaign studio dialogs for the Send page (dataJs/sl/comms_send.js):
 *
 *   SLStudio.newsletter(o)  "Turn into a newsletter": take a WhatsApp / SMS text (or any words), pick a
 *                           template (or let the assistant choose), and have it write every heading,
 *                           paragraph and button of that template. Preview on a phone and on a computer,
 *                           then use it as the campaign e-mail.
 *   SLStudio.previewAll(o)  "Preview everywhere": every channel that is on, side by side, as a chosen
 *                           customer would get it.
 *
 * Needs swiftlane.js, comms_editor.js (SLCommsEditor) and email_builder.js (SLEmailCanvas). Posts to the
 * Send page's AJAX (actions newsletter_pick, newsletter_write, search, preview_person). Plain JS. */
(function () {
    'use strict';
    function $$(sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); }
    function esc(t) { return String(t == null ? '' : t).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
    function clone(o) { return JSON.parse(JSON.stringify(o)); }
    function toast(m, bad) { if (window.SL && SL.toast) SL.toast(m, bad); }
    function busy(b, on) { if (!b) return; b.disabled = on; b.classList.toggle('loading', on); }
    function stripHtml(h) { var d = new DOMParser().parseFromString(String(h || ''), 'text/html'); return (d.body.textContent || '').trim(); }

    /* The words of a template the assistant may rewrite, one slot per field. */
    var FIELDS = { heading: [['text', 'heading']], text: [['html', 'html']], button: [['label', 'label']], imagetext: [['title', 'title'], ['html', 'html'], ['btn', 'label']], video: [['caption', 'caption']] };
    var REMOVABLE = ['heading', 'text', 'button', 'imagetext', 'columns', 'video', 'image', 'divider', 'spacer'];
    function slotsOf(design) {
        var out = [], blocks = [];
        (design.blocks || []).forEach(function (b) {
            if (!/^[A-Za-z0-9_-]{1,40}$/.test(String(b.id || ''))) return;
            var p = b.props || {};
            (FIELDS[b.type] || []).forEach(function (f) { if (p[f[0]] != null) out.push({ id: b.id + '.' + f[0], kind: f[1], text: String(p[f[0]]) }); });
            if (b.type === 'columns') (p.cols || []).forEach(function (c, i) { [['title', 'title'], ['html', 'html'], ['btn', 'label']].forEach(function (f) { if (c[f[0]] != null) out.push({ id: b.id + '.' + f[0] + '.' + i, kind: f[1], text: String(c[f[0]]) }); }); });
            if (REMOVABLE.indexOf(b.type) >= 0) blocks.push(b.id);
        });
        return { slots: out, blocks: blocks };
    }
    function applyFields(design, fields, remove) {
        var d = clone(design), byId = {};
        d.blocks.forEach(function (b) { byId[b.id] = b; });
        (fields || []).forEach(function (f) {
            var m = /^([A-Za-z0-9_-]+)\.([a-z]+)(?:\.(\d+))?$/.exec(String(f.id || '')); if (!m || !byId[m[1]]) return;
            var p = byId[m[1]].props = byId[m[1]].props || {};
            if (m[3] != null) { if (p.cols && p.cols[+m[3]]) p.cols[+m[3]][m[2]] = f.text; } else p[m[2]] = f.text;
        });
        if (remove && remove.length) d.blocks = d.blocks.filter(function (b) { return remove.indexOf(b.id) < 0; });
        return d;
    }
    function mailHtml(design, subject, preheader, sample) {
        var h = window.SLEmailCanvas ? SLEmailCanvas.previewHtml(design, null, subject || '', preheader || '') : '';
        return window.SLCommsEditor && SLCommsEditor.fillHtml ? SLCommsEditor.fillHtml(h, sample || {}) : h;
    }
    /* An e-mail in a phone frame or a computer window, with the inbox line above it. */
    function mailFrame(box, o) {
        var s = o.sample || {}, F = SLCommsEditor.fill;
        box.innerHTML = '<div class="cst-mail ' + (o.device || 'phone') + '">' + (o.device === 'desktop' ? '<div class="cst-chrome" aria-hidden="true"><i></i><i></i><i></i><span>Inbox</span></div>' : '<div class="cst-notch" aria-hidden="true"></div>') +
            '<div class="cst-inbox"><span class="cst-av" aria-hidden="true">' + esc((s.company || 'S').charAt(0)) + '</span><span class="col grow"><b>' + esc(s.company || 'Company') + '</b><span class="cst-subj">' + esc(F(o.subject || '(no subject)', s)) + '</span><small class="mut">' + esc(F(o.preheader || '', s)) + '</small></span><small class="mut">now</small></div>' +
            '<iframe sandbox="" title="' + esc(o.title || 'E-mail preview') + '"></iframe></div>';
        box.querySelector('iframe').srcdoc = o.html || '<p style="font:14px sans-serif;color:#777;padding:20px">Nothing to show yet.</p>';
    }
    function devSeg(cur) { return '<span class="sl-seg boxed sm" role="group" aria-label="Device"><button type="button" data-dev="phone" class="' + (cur === 'phone' ? 'on' : '') + '" aria-pressed="' + (cur === 'phone') + '">Phone</button><button type="button" data-dev="desktop" class="' + (cur === 'desktop' ? 'on' : '') + '" aria-pressed="' + (cur === 'desktop') + '"><i class="ic ic-sm i-monitor" aria-hidden="true"></i>Computer</button></span>'; }
    function canvasOf(editor) {
        if (!editor.canvas) { var cur = editor.channel(); editor.show('email'); editor.show(cur); }
        return editor.canvas;
    }
    function open(dlg) { dlg.hidden = false; var m = dlg.querySelector('.sl-modal'); if (m) m.focus(); }

    /* ------------------------------------------------------------------ newsletter */
    function newsletter(o) {
        var dlg = o.dlg, body = dlg.querySelector('[data-cst-body]'), name = o.aiName || 'the assistant';
        var canvas = canvasOf(o.editor);
        var tpls = (canvas ? canvas.templates() : []).filter(function (t) { return t.id !== 'blank' && t.design && (t.design.blocks || []).length; });
        var src = o.getSource() || {}, st = { pick: 'auto', result: null, device: 'phone', design: null };
        var op = o.options || {};
        var sel = function (k, lab, list) { return '<label class="sl-field"><span class="sl-lab">' + lab + '</span><select class="sl-in" data-nopt="' + k + '"><option value="">Any</option>' + (list || []).map(function (x) { return '<option value="' + esc(x[0]) + '">' + esc(x[1]) + '</option>'; }).join('') + '</select></label>'; };
        body.innerHTML =
            '<div class="cst-nl">' +
            '<div class="col g12 cst-left">' +
            '<label class="sl-field"><span class="sl-lab">Start from this text <span class="mut">(a WhatsApp or SMS message, notes, or a few lines)</span></span><textarea class="sl-in cst-src" rows="6" maxlength="4000" data-n="text"></textarea></label>' +
            '<div class="cst-opts">' + sel('purpose', 'Purpose', op.purpose) + sel('mood', 'Mood', op.mood) + sel('length', 'Length', op.length) + '</div>' +
            '<label class="sl-field"><span class="sl-lab">Anything else for ' + esc(name) + '? <span class="mut">(optional)</span></span><input class="sl-in" maxlength="400" data-n="ins" placeholder="e.g. Put the price list first and keep it short"></label>' +
            '<div class="col g6"><span class="sl-lab">Template</span><div class="cst-tpls" role="radiogroup" aria-label="Template">' +
            '<button type="button" role="radio" class="cst-tpl auto on" aria-checked="true" data-tpl="auto"><span class="cst-auto" aria-hidden="true">&#10022;</span><b>Let ' + esc(name) + ' choose</b><small class="mut">Picks the layout that fits the message best.</small></button>' +
            tpls.map(function (t, i) { return '<button type="button" role="radio" class="cst-tpl" aria-checked="false" data-tpl="' + i + '"><span class="cst-mini"><iframe sandbox="" tabindex="-1" aria-hidden="true" title=""></iframe></span><b>' + esc(t.name) + '</b><small class="mut">' + esc(t.description || '') + '</small></button>'; }).join('') +
            '</div></div>' +
            '<div class="row g8 wrap"><button type="button" class="sl-btn" data-n="go"' + (o.aiOk ? '' : ' disabled') + '><span aria-hidden="true">&#10022;</span><span>Write the newsletter</span></button>' + (o.aiOk ? '' : '<span class="mut sm">' + esc(o.aiMessage || (name + ' is not set up yet.')) + '</span>') + '</div>' +
            '<div class="cst-msg" role="status" aria-live="polite" hidden></div>' +
            '</div>' +
            '<div class="col g10 cst-right"><div class="row between g8 wrap"><b class="fw5">Preview</b>' + devSeg('phone') + '</div><div class="cst-pv" data-n="pv"><div class="sl-empty">Choose a template and press Write the newsletter. ' + esc(name) + ' fills in every heading, paragraph and button. Nothing changes in your campaign until you use it.</div></div>' +
            '<ul class="cst-warn" hidden></ul>' +
            '<div class="row g8 wrap" data-n="acts" hidden><button type="button" class="sl-btn" data-n="use"><i class="ic ic-sm i-check" aria-hidden="true"></i>Use this newsletter</button><button type="button" class="sl-btn ghost" data-n="again"><i class="ic ic-sm i-reply" aria-hidden="true"></i>Try again</button></div>' +
            '</div></div>';
        var q = function (n) { return body.querySelector('[data-n="' + n + '"]'); };
        q('text').value = src.text || '';
        // mini previews of each template
        $$('.cst-tpl[data-tpl]', body).forEach(function (b) { var i = b.getAttribute('data-tpl'); if (i === 'auto') return; var t = tpls[+i]; b.querySelector('iframe').srcdoc = mailHtml(t.design, t.subject, t.preheader, o.sample); });
        body.querySelector('.cst-tpls').addEventListener('click', function (e) {
            var b = e.target.closest('[data-tpl]'); if (!b) return;
            $$('[data-tpl]', body).forEach(function (x) { x.classList.toggle('on', x === b); x.setAttribute('aria-checked', String(x === b)); });
            st.pick = b.getAttribute('data-tpl');
            if (st.pick !== 'auto' && !st.result) { var t = tpls[+st.pick]; st.design = t.design; draw(t.subject, t.preheader, true); }
        });
        body.querySelector('.cst-right').addEventListener('click', function (e) { var b = e.target.closest('[data-dev]'); if (!b) return; st.device = b.getAttribute('data-dev'); $$('[data-dev]', body).forEach(function (x) { x.classList.toggle('on', x === b); x.setAttribute('aria-pressed', String(x === b)); }); if (st.design) draw(st.result ? st.result.subject : '', st.result ? st.result.preheader : '', !st.result); });
        function say(t, bad) { var m = body.querySelector('.cst-msg'); m.hidden = !t; m.className = 'cst-msg' + (bad ? ' bad' : ''); m.textContent = t || ''; }
        function draw(subject, preheader, plain) {
            mailFrame(q('pv'), { device: st.device, sample: o.sample, subject: subject, preheader: preheader, html: mailHtml(st.design, subject, preheader, o.sample), title: plain ? 'Template preview' : 'Newsletter preview' });
        }
        function style() { var r = {}; $$('[data-nopt]', body).forEach(function (x) { if (x.value) r[x.getAttribute('data-nopt')] = x.value; }); return r; }
        function write() {
            var text = q('text').value.trim(), goal = src.goal || '';
            if (!text && !goal) { say('Write or paste the text to start from.', true); q('text').focus(); return; }
            var go = q('go'); busy(go, true); say(name + ' is reading your text…');
            var chosen = st.pick === 'auto'
                ? o.post({ action: 'newsletter_pick', text: text, goal: goal, catalog: JSON.stringify(tpls.map(function (t) { return { id: t.id, name: t.name, description: t.description || '' }; })) })
                    .then(function (j) { var i = -1; tpls.forEach(function (t, k) { if (t.id === (j && j.id)) i = k; }); return i >= 0 ? i : Math.max(0, tpls.map(function (t) { return t.id; }).indexOf('announcement')); })
                : Promise.resolve(+st.pick);
            chosen.then(function (i) {
                var t = tpls[i]; if (!t) throw new Error('No template to write into.');
                if (st.pick === 'auto') $$('.cst-tpl[data-tpl]', body).forEach(function (x) { x.classList.toggle('picked', x.getAttribute('data-tpl') === String(i)); });
                say(name + ' is writing the ' + t.name + '…');
                var so = slotsOf(t.design);
                return o.post(Object.assign({ action: 'newsletter_write', text: text, goal: goal, name: src.name || '', template_id: t.id || '', template_name: t.name, slots: JSON.stringify(so.slots), blocks: JSON.stringify(so.blocks), subject: t.subject || '', instruction: q('ins').value.trim() }, style()))
                    .then(function (j) {
                        if (!j.success) { say(j.message || 'Not written.', true); return; }
                        st.result = { subject: j.subject || t.subject || '', preheader: j.preheader || t.preheader || '', template: t };
                        st.design = applyFields(t.design, j.fields, j.remove);
                        draw(st.result.subject, st.result.preheader, false);
                        var w = j.warnings || [], wl = body.querySelector('.cst-warn'); wl.hidden = !w.length; wl.innerHTML = w.map(function (x) { return '<li>' + esc(x) + '</li>'; }).join('');
                        q('acts').hidden = false;
                        say('Written on the ' + t.name + ' template. Check it on a phone and a computer, then use it.');
                    });
            }).catch(function (e) { say((e && e.message) || 'Network error', true); }).finally(function () { busy(go, false); });
        }
        q('go').addEventListener('click', write);
        q('again').addEventListener('click', write);
        q('use').addEventListener('click', function () {
            if (!st.result) return;
            if (o.onUse) o.onUse({ subject: st.result.subject, preheader: st.result.preheader, design: clone(st.design), template: st.result.template.name });
            dlg.hidden = true;
        });
        open(dlg);
    }

    /* ------------------------------------------------------------------ preview everywhere */
    function previewAll(o) {
        var dlg = o.dlg, body = dlg.querySelector('[data-cst-body]'), st = { sample: o.sample || {}, device: 'phone', person: null };
        body.innerHTML = '<div class="row g10 wrap between cst-pa-top"><div class="cst-who"><i class="ic ic-sm i-search" aria-hidden="true"></i><input class="sl-in" data-n="q" placeholder="Preview as a customer: name, locker, phone or e-mail" aria-label="Preview as a customer" autocomplete="off"><div class="cst-sug" data-n="sug" role="listbox" hidden></div></div><span class="mut sm" data-n="as"></span></div>' +
            '<div class="cst-pa" data-n="grid"></div>';
        var q = function (n) { return body.querySelector('[data-n="' + n + '"]'); }, timer = null, rows = [];
        function asLine() { q('as').innerHTML = st.person ? 'As <b>' + esc(st.person.name) + '</b> · <button type="button" class="sl-btn ghost sm" data-n="reset">Back to the sample</button>' : 'Filled with a sample customer (' + esc(st.sample.name || 'Customer') + ')'; }
        function draw() {
            var chs = o.channels(), g = q('grid'), v = o.editor.getValues(), s = st.sample, html = '';
            if (!chs.length) { g.innerHTML = '<div class="sl-empty">Switch on a channel first.</div>'; return; }
            chs.forEach(function (c) { html += '<section class="cst-pa-c ' + c + '" data-c="' + c + '"><div class="row between g8"><b class="fw5">' + esc(o.labels[c] || c) + '</b>' + (c === 'email' ? devSeg(st.device) : '') + '</div><div class="cst-pa-b"></div></section>'; });
            g.innerHTML = html;
            chs.forEach(function (c) {
                var box = g.querySelector('[data-c="' + c + '"] .cst-pa-b');
                if (c === 'whatsapp' || c === 'sms') {
                    var ph = SLCommsEditor.phone(box, { channel: c, name: c === 'sms' ? (o.senderSms || 'SMS') : (s.company || 'Business'), sub: c === 'sms' ? 'Text message' : 'Business account', sample: s, counter: c === 'sms' });
                    ph.set((v[c] && v[c].body) || '', { media: c === 'whatsapp' ? ((v.whatsapp || {}).media || null) : null });
                } else if (c === 'email') {
                    var cv = canvasOf(o.editor), e = v.email || {};
                    var h = cv ? SLCommsEditor.fillHtml(cv.getPreviewHtml(e.subject || '', e.preheader || ''), s) : '';
                    mailFrame(box, { device: st.device, sample: s, subject: e.subject, preheader: e.preheader, html: h });
                } else if (c === 'inapp') {
                    box.innerHTML = '<div class="snd-bell cst-bell"><div class="snd-bell-h"><i class="ic ic-sm i-bell" aria-hidden="true"></i><b>Notifications</b></div><div class="snd-bell-i"><span class="snd-bell-d" aria-hidden="true"></span><span class="col"><span class="sm">' + SLCommsEditor.smsHtml(o.inapp() || 'Your message', s) + '</span><small class="mut">System · just now</small></span></div></div>';
                }
            });
            asLine();
        }
        body.addEventListener('click', function (e) {
            var d = e.target.closest('[data-dev]'); if (d) { st.device = d.getAttribute('data-dev'); draw(); return; }
            if (e.target.closest('[data-n="reset"]')) { st.person = null; st.sample = o.sample || {}; draw(); return; }
            var r = e.target.closest('[data-pi]'); if (!r) return;
            var p = rows[+r.getAttribute('data-pi')]; q('sug').hidden = true; q('q').value = '';
            o.post({ action: 'preview_person', id: p.id }).then(function (j) { if (!j.success) { toast(j.message || 'Not found', true); return; } st.person = j.person; st.sample = Object.assign({}, o.sample || {}, j.sample || {}); draw(); });
        });
        q('q').addEventListener('input', function () {
            clearTimeout(timer); var t = q('q').value.trim();
            if (t.length < 2) { q('sug').hidden = true; return; }
            timer = setTimeout(function () {
                o.post({ action: 'search', q: t }).then(function (j) {
                    rows = j.rows || [];
                    q('sug').innerHTML = rows.length ? rows.map(function (r, i) { return '<button type="button" role="option" class="cst-opt" data-pi="' + i + '"><b class="fw5">' + esc(r.name) + '</b><small class="mut">' + esc([r.locker, r.phone, r.email].filter(Boolean).join(' · ')) + '</small></button>'; }).join('') : '<span class="mut sm cst-none">No customer matches.</span>';
                    q('sug').hidden = false;
                });
            }, 220);
        });
        draw();
        open(dlg);
    }

    window.SLStudio = { newsletter: newsletter, previewAll: previewAll, slotsOf: slotsOf, applyFields: applyFields, mailFrame: mailFrame };
})();
