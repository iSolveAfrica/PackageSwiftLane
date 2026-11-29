/*
 * AI Assistant staff page (swift_ai.php -> views/tools/swift_ai/swift_ai.php).
 * Server: ajax/swift_ai/admin_ajax.php.
 */
(function ($) {
    'use strict';
    if (!$) { return; }

    var URL = 'ajax/swift_ai/admin_ajax.php';
    var $root, currentChat = 0, lastMsgId = 0, inboxTimer = null, threadTimer = null, tryHistory = [];

    function esc(s) {
        return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }
    function fmt(s) {
        return esc(s).replace(/\*\*([^*\n]+)\*\*/g, '<strong>$1</strong>')
            .replace(/(https?:\/\/[^\s<]+[^\s<.,;:!?)])/g, '<a href="$1" target="_blank" rel="noopener">$1</a>')
            .replace(/\n/g, '<br>');
    }
    function post(data) { return $.ajax({ url: URL, type: 'POST', data: data, dataType: 'json', timeout: 160000 }); }
    function toast(icon, title) {
        if (window.Swal) { Swal.fire({ toast: true, position: 'top-end', icon: icon, title: title, showConfirmButton: false, timer: 2600 }); }
    }
    function failMsg(xhr) { var r = xhr && xhr.responseJSON; return (r && (r.error || r.message)) || 'Something went wrong.'; }

    /* ---------- tabs ---------- */
    function showTab(t) {
        if (!$root.find('[data-pane="' + t + '"]').length) { t = 'overview'; }
        $root.find('.swl-aiadm-tabs .btn').removeClass('is-active').filter('[data-tab="' + t + '"]').addClass('is-active');
        $root.find('.swl-aiadm-pane').removeClass('is-active').filter('[data-pane="' + t + '"]').addClass('is-active');
        try { history.replaceState(null, '', 'swift_ai.php?tab=' + t); } catch (e) { /* ignore */ }
        clearTimeout(inboxTimer);
        if (t === 'overview') { loadStats(); }
        if (t === 'inbox') { loadInbox(); }
        if (t === 'knowledge') { loadKnowledge(); }
        if (t === 'gaps') { loadGaps(); }
    }

    /* ---------- overview ---------- */
    function loadStats() {
        post({ action: 'stats' }).done(function (r) {
            if (!r || !r.ok) { return; }
            var s = r.stats || {};
            var chats = +s.chats || 0, aiOnly = +s.ai_only || 0;
            $('#k-chats').text(chats);
            $('#k-aionly').text(chats ? Math.round(aiOnly * 100 / chats) + '%' : '–');
            $('#k-waiting').text(+s.waiting || 0);
            var up = +s.thumbs_up || 0, down = +s.thumbs_down || 0;
            $('#k-rating').text(up + down ? Math.round(up * 100 / (up + down)) + '%' : '–');
            $('#k-known').text(+s.known || 0);
            $('#k-learned').text(+s.learned_30d || 0);
            $('#k-gaps').text(+s.gaps || 0);
            $('#k-replies').text(+s.ai_replies || 0);
            badges(+s.waiting || 0, +s.gaps || 0);

            var $dot = $('#ai-dot').removeClass('is-ok is-warn is-off');
            if (r.ready) {
                $dot.addClass('is-ok');
                $('#ai-state-title').text('On: answering customers');
                $('#ai-state-note').text('Customers see the chat on every page of their portal. It hands over to your team when needed.');
            } else if ($('#ai-enabled-switch').length && !$('#ai-enabled-switch').is(':checked')) {
                $dot.addClass('is-off');
                $('#ai-state-title').text('Off');
                $('#ai-state-note').text(r.reason);
            } else {
                $dot.addClass('is-warn');
                $('#ai-state-title').text('On, but the AI cannot answer yet');
                $('#ai-state-note').text(r.reason);
            }
            $('#ai-last-error').prop('hidden', !r.last_error).text(r.last_error ? 'Last problem: ' + r.last_error : '');
        });
    }

    function badges(waiting, gaps) {
        $('#ai-waiting-badge').text(waiting).prop('hidden', !waiting);
        $('#ai-gaps-badge').text(gaps).prop('hidden', !gaps);
    }

    /* ---------- inbox ---------- */
    var statusTag = {
        waiting: '<span class="swl-aiadm-tag is-waiting">Waiting</span>',
        staff: '<span class="swl-aiadm-tag is-staff">With team</span>',
        ai: '<span class="swl-aiadm-tag">Assistant</span>',
        closed: '<span class="swl-aiadm-tag">Closed</span>'
    };

    function loadInbox() {
        clearTimeout(inboxTimer);
        post({ action: 'inbox', filter: $('#ai-inbox-filter').val(), search: $('#ai-inbox-search').val() }).done(function (r) {
            if (!r || !r.ok) { return; }
            var html = '';
            (r.chats || []).forEach(function (c) {
                html += '<button type="button" class="swl-aiadm-chat' + (c.id === currentChat ? ' is-active' : '') + '" data-id="' + c.id + '">' +
                    '<div class="swl-aiadm-chat__top"><span>' + esc(c.customer) + '</span><span class="text-muted small">' + esc(c.updated) + '</span></div>' +
                    '<div class="swl-aiadm-chat__last">' + esc(c.last) + '</div>' +
                    '<div class="swl-aiadm-chat__tags">' + (statusTag[c.status] || '') +
                    (c.unread ? '<span class="swl-aiadm-tag is-unread">' + c.unread + ' new</span>' : '') +
                    (c.locker ? '<span class="swl-aiadm-tag">' + esc(c.locker) + '</span>' : '') +
                    (c.staff && c.status === 'staff' ? '<span class="swl-aiadm-tag">' + esc(c.staff) + '</span>' : '') +
                    '</div></button>';
            });
            $('#ai-chats').html(html || '<div class="swl-aiadm-empty">No chats here.</div>');
            badges(r.waiting || 0, +$('#ai-gaps-badge').text() || 0);
        }).always(function () {
            if ($root.find('[data-pane="inbox"]').hasClass('is-active')) { inboxTimer = setTimeout(loadInbox, 10000); }
        });
    }

    function msgHtml(m) {
        if (m.sender === 'system') { return '<div class="swl-ai__sys">' + esc(m.body) + '</div>'; }
        var who = { customer: 'Customer', ai: 'Assistant', staff: (m.name || 'Team') }[m.sender] || '';
        var fb = m.feedback === 1 ? ' · rated helpful' : (m.feedback === -1 ? ' · rated not helpful' : '');
        return '<div class="swl-ai__msg is-' + esc(m.sender) + '"><div class="swl-ai__who">' + esc(who) + '</div>' +
            '<div class="swl-ai__bubble">' + fmt(m.body) + '</div><div class="swl-ai__meta">' + esc(m.time) + esc(fb) + '</div></div>';
    }

    function openChat(id) {
        currentChat = id;
        lastMsgId = 0;
        clearTimeout(threadTimer);
        $('#ai-chats .swl-aiadm-chat').removeClass('is-active').filter('[data-id="' + id + '"]').addClass('is-active');
        post({ action: 'conversation', id: id }).done(function (r) {
            if (!r || !r.ok) { return; }
            var c = r.conversation, cu = c.customer || {};
            var head = '<div><strong>' + esc(cu.name || 'Customer') + '</strong> ' + (statusTag[c.status] || '') +
                '<div class="small text-muted">' + esc([cu.locker, cu.phone, cu.email].filter(Boolean).join(' · ')) + '</div>' +
                (c.reason ? '<div class="small">Reason: ' + esc(c.reason) + '</div>' : '') + '</div>' +
                '<div class="d-flex flex-wrap" style="gap: 6px;">' +
                (c.status === 'waiting' ? '<button type="button" class="btn btn-sm btn-secondary" data-act="take">Take this chat</button>' : '') +
                (c.status !== 'ai' && c.status !== 'closed' ? '<button type="button" class="btn btn-sm btn-secondary" data-act="handback">Hand back to assistant</button>' : '') +
                (c.status !== 'closed' ? '<button type="button" class="btn btn-sm btn-outline-secondary" data-act="close">Close chat</button>' : '') +
                '</div>';
            var foot = c.status === 'closed' ? '' :
                '<div class="swl-aiadm-thread__foot"><textarea class="form-control" id="ai-reply" rows="2" placeholder="Reply to the customer (Enter to send, Shift+Enter for a new line)"></textarea>' +
                '<button type="button" class="btn btn-primary" id="ai-reply-send">Send</button></div>';
            $('#ai-thread').html('<div class="swl-aiadm-thread__head">' + head + '</div><div class="swl-aiadm-thread__msgs" id="ai-msgs"></div>' + foot);
            appendMsgs(r.messages);
            pollThread();
        });
    }

    function appendMsgs(list) {
        var $m = $('#ai-msgs');
        (list || []).forEach(function (m) {
            if (m.id <= lastMsgId) { return; }
            lastMsgId = m.id;
            $m.append(msgHtml(m));
        });
        if ($m[0]) { $m[0].scrollTop = $m[0].scrollHeight; }
    }

    function pollThread() {
        clearTimeout(threadTimer);
        threadTimer = setTimeout(function () {
            if (!currentChat || !$root.find('[data-pane="inbox"]').hasClass('is-active')) { return; }
            post({ action: 'conversation', id: currentChat, after: lastMsgId }).done(function (r) {
                if (r && r.ok) { appendMsgs(r.messages); }
            }).always(pollThread);
        }, 5000);
    }

    function sendReply() {
        var text = $.trim($('#ai-reply').val());
        if (!text) { return; }
        $('#ai-reply-send').prop('disabled', true);
        post({ action: 'reply', id: currentChat, text: text }).done(function () {
            $('#ai-reply').val('');
            post({ action: 'conversation', id: currentChat, after: lastMsgId }).done(function (r) { if (r && r.ok) { appendMsgs(r.messages); } });
            loadInbox();
        }).fail(function (x) { toast('error', failMsg(x)); }).always(function () { $('#ai-reply-send').prop('disabled', false); });
    }

    /* ---------- knowledge ---------- */
    var sourceLabel = { manual: 'Added by the team', learned: 'Learned from a team reply', assistant: 'Asked by a customer' };

    function knHtml(k, mode) {
        var meta = '<span>' + esc(sourceLabel[k.source] || k.source) + '</span>';
        if (mode === 'gap') {
            meta += '<span>Asked ' + k.asked + (k.asked === 1 ? ' time' : ' times') + '</span>';
        } else {
            meta += '<span>Used ' + k.used + ' times</span><span>' + k.helpful + ' helpful · ' + k.unhelpful + ' not</span>';
        }
        if (k.by) { meta += '<span>Last edit: ' + esc(k.by) + ', ' + esc(k.updated) + '</span>'; }
        var acts = '';
        if (mode === 'gap') {
            acts += '<button type="button" class="btn btn-sm btn-primary" data-kn="answer">Answer</button>' +
                '<button type="button" class="btn btn-sm btn-outline-secondary delete" data-kn="delete">Dismiss</button>';
        } else {
            if (k.status_view === 'pending') { acts += '<button type="button" class="btn btn-sm btn-primary" data-kn="approve">Approve</button>'; }
            if (k.status_view === 'rejected') { acts += '<button type="button" class="btn btn-sm btn-primary" data-kn="approve">Use it again</button>'; }
            acts += '<button type="button" class="btn btn-sm btn-secondary" data-kn="edit">Edit</button>';
            if (k.status_view !== 'rejected') { acts += '<button type="button" class="btn btn-sm btn-outline-secondary" data-kn="reject">Stop using</button>'; }
            acts += '<button type="button" class="btn btn-sm btn-outline-secondary delete" data-kn="delete">Delete</button>';
        }
        return '<div class="swl-aiadm-kn" data-id="' + k.id + '">' +
            '<div class="swl-aiadm-kn__q">' + esc(k.question) + '</div>' +
            (k.answer ? '<div class="swl-aiadm-kn__a">' + esc(k.answer) + '</div>' : '') +
            '<div class="swl-aiadm-kn__meta">' + meta + '<div class="swl-aiadm-kn__actions">' + acts + '</div></div></div>';
    }

    var knCache = {};
    function loadKnowledge() {
        var st = $('#ai-kn-status').val();
        post({ action: 'knowledge_list', status: st, search: $('#ai-kn-search').val() }).done(function (r) {
            if (!r || !r.ok) { return; }
            var html = '';
            (r.items || []).forEach(function (k) { k.status_view = st; knCache[k.id] = k; html += knHtml(k, 'kn'); });
            var empty = st === 'approved'
                ? 'Nothing yet. Add the questions customers ask most, or answer the "Questions to answer" list.'
                : 'Nothing here.';
            $('#ai-kn-list').html(html || '<div class="swl-aiadm-empty">' + empty + '</div>');
            var c = r.counts || {};
            $('#ai-kn-status option[value="pending"]').text('Waiting for approval' + (c.pending ? ' (' + c.pending + ')' : ''));
            badges(+$('#ai-waiting-badge').text() || 0, c.gap || 0);
        });
    }

    function loadGaps() {
        post({ action: 'knowledge_list', status: 'gap' }).done(function (r) {
            if (!r || !r.ok) { return; }
            var html = '';
            (r.items || []).forEach(function (k) { knCache[k.id] = k; html += knHtml(k, 'gap'); });
            $('#ai-gap-list').html(html || '<div class="swl-aiadm-empty">No open questions. The assistant has answered everything it was asked.</div>');
            badges(+$('#ai-waiting-badge').text() || 0, (r.items || []).length);
        });
    }

    function editAnswer(k) {
        $('#ai-kn-id').val(k ? k.id : '');
        $('#ai-kn-q').val(k ? k.question : '');
        $('#ai-kn-a').val(k ? k.answer : '');
        $('#ai-kn-modal').modal('show');
        setTimeout(function () { $(k && k.question ? '#ai-kn-a' : '#ai-kn-q').trigger('focus'); }, 300);
    }

    function refreshLists() {
        if ($root.find('[data-pane="gaps"]').hasClass('is-active')) { loadGaps(); } else { loadKnowledge(); }
    }

    /* ---------- try it ---------- */
    function tryAdd(role, text, extra) {
        tryHistory.push({ role: role, text: text });
        var m = { sender: role === 'user' ? 'customer' : 'ai', body: text, time: extra || '' };
        $('#ai-try-log').append(role === 'user'
            ? '<div class="swl-ai__msg is-mine"><div class="swl-ai__bubble">' + fmt(text) + '</div></div>'
            : msgHtml(m).replace('is-ai"', 'is-ai" style="align-self:flex-start"'));
        $('#ai-try-log')[0].scrollTop = $('#ai-try-log')[0].scrollHeight;
    }

    function trySend() {
        var text = $.trim($('#ai-try-input').val());
        if (!text) { return; }
        $('#ai-try-input').val('');
        tryAdd('user', text);
        $('#ai-try-send').prop('disabled', true);
        $('#ai-try-log').append('<div class="swl-ai__msg is-ai swl-ai__typing"><div class="swl-ai__bubble"><span></span><span></span><span></span></div></div>');
        post({ action: 'try', history: JSON.stringify(tryHistory), customer_id: $('#ai-try-customer').val() || 0 }).done(function (r) {
            $('#ai-try-log .swl-ai__typing').remove();
            if (!r || !r.ok) { toast('error', (r && r.error) || 'No reply'); return; }
            var note = (r.model || '') + (r.tokens ? ' · ' + r.tokens + ' tokens' : '') + (r.handover ? ' · would hand over: ' + r.handover : '');
            tryAdd('assistant', r.text, note);
        }).fail(function (x) {
            $('#ai-try-log .swl-ai__typing').remove();
            $('#ai-try-log').append('<div class="swl-ai__sys is-error">' + esc(failMsg(x)) + '</div>');
        }).always(function () { $('#ai-try-send').prop('disabled', false); });
    }

    /* ---------- settings ---------- */
    function saveSettings(extra) {
        var data = $('#ai-settings').serializeArray().reduce(function (o, f) { o[f.name] = f.value; return o; }, {});
        $.extend(data, extra || {}, { action: 'settings_save' });
        return post(data).done(function (r) {
            if (r && r.ok) {
                toast('success', 'Saved');
                $('#ai-api-key').val('').attr('placeholder', 'Saved. Type a new key to replace it');
            }
        }).fail(function (x) { toast('error', failMsg(x)); });
    }

    $(function () {
        $root = $('#swl-aiadm');
        if (!$root.length) { return; }

        $root.on('click', '.swl-aiadm-tabs .btn', function () { showTab($(this).data('tab')); });

        // overview
        $('#ai-enabled-switch').on('change', function () {
            post({ action: 'settings_save', enabled: this.checked ? '1' : '0' }).done(function () { loadStats(); toast('success', 'Saved'); });
        });

        // inbox
        $('#ai-inbox-filter').on('change', loadInbox);
        var st;
        $('#ai-inbox-search').on('input', function () { clearTimeout(st); st = setTimeout(loadInbox, 350); });
        $root.on('click', '.swl-aiadm-chat', function () { openChat($(this).data('id')); });
        $root.on('click', '#ai-reply-send', sendReply);
        $root.on('keydown', '#ai-reply', function (e) { if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); sendReply(); } });
        $root.on('click', '[data-act]', function () {
            var act = $(this).data('act');
            post({ action: act, id: currentChat }).done(function () { openChat(currentChat); loadInbox(); });
        });

        // knowledge + gaps
        $('#ai-kn-status').on('change', loadKnowledge);
        var ks;
        $('#ai-kn-search').on('input', function () { clearTimeout(ks); ks = setTimeout(loadKnowledge, 350); });
        $('#ai-kn-add').on('click', function () { editAnswer(null); });
        $root.on('click', '[data-kn]', function () {
            var id = $(this).closest('.swl-aiadm-kn').data('id'), k = knCache[id], act = $(this).data('kn');
            if (act === 'edit' || act === 'answer') { editAnswer(k); return; }
            if (act === 'delete') {
                Swal.fire({ title: 'Delete this?', text: 'The assistant will no longer use or list it.', icon: 'warning', showCancelButton: true, confirmButtonText: 'Delete' })
                    .then(function (res) { if (res.isConfirmed) { post({ action: 'knowledge_delete', id: id }).done(refreshLists); } });
                return;
            }
            post({ action: 'knowledge_status', id: id, status: act === 'approve' ? 'approved' : 'rejected' })
                .done(function () { toast('success', 'Saved'); refreshLists(); })
                .fail(function (x) { toast('error', failMsg(x)); });
        });
        $('#ai-kn-save').on('click', function () {
            post({ action: 'knowledge_save', id: $('#ai-kn-id').val(), question: $('#ai-kn-q').val(), answer: $('#ai-kn-a').val() })
                .done(function () { $('#ai-kn-modal').modal('hide'); toast('success', 'Saved. The assistant uses it now.'); refreshLists(); })
                .fail(function (x) { toast('error', failMsg(x)); });
        });

        // try it
        if ($.fn.select2) {
            $('#ai-try-customer').select2({
                ajax: {
                    url: URL, type: 'POST', dataType: 'json', delay: 250,
                    data: function (p) { return { action: 'customers', q: p.term }; },
                    processResults: function (d) { return { results: d.results || [] }; }
                },
                placeholder: 'Type a customer name or locker', allowClear: true, width: '100%', minimumInputLength: 2
            }).on('change', function () { tryHistory = []; $('#ai-try-log').empty(); });
        }
        $('#ai-try-send').on('click', trySend);
        $('#ai-try-input').on('keydown', function (e) { if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); trySend(); } });
        $('#ai-try-clear').on('click', function () { tryHistory = []; $('#ai-try-log').empty(); });

        // settings
        $('#ai-settings').on('submit', function (e) { e.preventDefault(); saveSettings(); });
        $('#ai-clear-key').on('click', function () { saveSettings({ clear_key: 1 }).done(function () { $('#ai-clear-key').remove(); }); });
        $('#ai-test').on('click', function () {
            var $r = $('#ai-test-result').removeClass('text-success text-danger').addClass('text-muted').text('Testing…');
            var go = function () {
                post({ action: 'test' }).done(function (r) {
                    $r.removeClass('text-muted').addClass(r.ok ? 'text-success' : 'text-danger').text(r.message || (r.ok ? 'Connected' : 'Failed'));
                }).fail(function (x) { $r.removeClass('text-muted').addClass('text-danger').text(failMsg(x)); });
            };
            // a freshly typed key is saved first, so the test uses it
            if ($.trim($('#ai-api-key').val() || '')) { saveSettings().done(go); } else { go(); }
        });

        showTab($root.data('tab') || 'overview');
    });
})(window.jQuery);
