/*
 * Swift Lane AI chat bubble (customers). Markup: views/inc/swift_ai_widget.php,
 * styles: swiftlane-ds.css section 24, server: ajax/swift_ai/chat_ajax.php.
 *
 * The assistant answers at once; when it passes the chat to the team (or the
 * customer asks for a person) the bubble keeps polling so staff replies
 * appear here as they are sent.
 */
(function ($) {
    'use strict';
    if (!$) { return; }

    var URL = 'ajax/swift_ai/chat_ajax.php';
    var $root, $list, $input, $send, $status, $badge, $chips;
    var lastId = 0, status = 'ai', busy = false, pollTimer = null, opened = false, loaded = false;
    var assistantName = 'Assistant';

    function store(k, v) {
        try { if (v === undefined) { return window.sessionStorage.getItem(k); } window.sessionStorage.setItem(k, v); } catch (e) { return null; }
    }

    function esc(s) {
        return String(s).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }

    /* Plain text -> safe HTML: links, **bold**, line breaks. */
    function fmt(s) {
        var h = esc(s);
        h = h.replace(/\*\*([^*\n]+)\*\*/g, '<strong>$1</strong>');
        h = h.replace(/(https?:\/\/[^\s<]+[^\s<.,;:!?)])/g, '<a href="$1" target="_blank" rel="noopener">$1</a>');
        return h.replace(/\n/g, '<br>');
    }

    function post(data) {
        return $.ajax({ url: URL, type: 'POST', data: data, dataType: 'json', timeout: 160000 });
    }

    function scrollDown() {
        var el = $list[0];
        if (el) { el.scrollTop = el.scrollHeight; }
    }

    function statusLine() {
        var t = {
            ai: assistantName + ' replies instantly',
            waiting: 'Waiting for a team member to reply',
            staff: 'A team member is chatting with you',
            closed: assistantName + ' replies instantly'
        }[status] || '';
        $status.text(t);
        $root.toggleClass('is-human', status === 'waiting' || status === 'staff');
    }

    function addMessage(m) {
        if (m.id && m.id <= lastId) { return; }
        if (m.id) { lastId = m.id; }
        $chips.hide();
        var html;
        if (m.sender === 'system') {
            html = '<div class="swl-ai__sys">' + esc(m.body) + '</div>';
        } else {
            var mine = m.sender === 'customer';
            html = '<div class="swl-ai__msg ' + (mine ? 'is-mine' : 'is-' + m.sender) + '" data-id="' + (m.id || 0) + '">';
            if (!mine && m.name) {
                html += '<div class="swl-ai__who">' + esc(m.name) + (m.sender === 'staff' ? ' · Team' : '') + '</div>';
            }
            html += '<div class="swl-ai__bubble">' + fmt(m.body) + '</div>';
            html += '<div class="swl-ai__meta">' + esc(m.time || '');
            if (m.sender === 'ai' && m.id) {
                html += ' <button type="button" class="swl-ai__fb' + (m.feedback === 1 ? ' is-on' : '') + '" data-v="1" aria-label="Helpful">' +
                    '<iconify-icon icon="solar:like-linear"></iconify-icon></button>' +
                    '<button type="button" class="swl-ai__fb' + (m.feedback === -1 ? ' is-on' : '') + '" data-v="-1" aria-label="Not helpful">' +
                    '<iconify-icon icon="solar:dislike-linear"></iconify-icon></button>';
            }
            html += '</div></div>';
        }
        $list.append(html);
    }

    function apply(res) {
        if (!res || !res.ok) { return; }
        (res.messages || []).forEach(addMessage);
        if (res.status) { status = res.status; }
        statusLine();
        scrollDown();
        schedulePoll();
    }

    function typing(on) {
        $list.find('.swl-ai__typing').remove();
        if (on) {
            $list.append('<div class="swl-ai__msg is-ai swl-ai__typing"><div class="swl-ai__bubble"><span></span><span></span><span></span></div></div>');
            scrollDown();
        }
    }

    function schedulePoll() {
        clearTimeout(pollTimer);
        if (!opened) { return; }
        // Fast while a person has the chat; slow otherwise (catches a hand-back).
        var every = (status === 'waiting' || status === 'staff') ? 4000 : 20000;
        pollTimer = setTimeout(function () {
            if (busy || !opened) { return schedulePoll(); }
            post({ action: 'poll', after: lastId }).done(apply).fail(schedulePoll);
        }, every);
    }

    function load() {
        post({ action: 'open' }).done(function (res) {
            if (!res || !res.ok) { return; }
            loaded = true;
            assistantName = res.assistant_name || assistantName;
            $root.find('.swl-ai__name').text(assistantName);
            $list.empty();
            lastId = 0;
            var hello = (res.first_name ? 'Hi ' + res.first_name + '! ' : '') + (res.greeting || '').replace(/^Hi!\s*/, '');
            $list.append('<div class="swl-ai__msg is-ai"><div class="swl-ai__who">' + esc(assistantName) + '</div>' +
                '<div class="swl-ai__bubble">' + fmt(hello) + '</div></div>');
            $list.append($chips);
            $chips.toggle(!(res.messages || []).length);
            apply(res);
        });
    }

    function send(text) {
        text = $.trim(text || '');
        if (!text || busy) { return; }
        busy = true;
        $send.prop('disabled', true);
        $input.val('').trigger('input');
        addMessage({ id: 0, sender: 'customer', body: text, time: new Date().toTimeString().slice(0, 5) });
        if (status === 'ai' || status === 'closed') { typing(true); }
        scrollDown();
        post({ action: 'send', text: text, after: lastId }).done(function (res) {
            typing(false);
            if (!res || !res.ok) {
                $list.append('<div class="swl-ai__sys is-error">' + esc((res && res.error) || 'Message not sent. Please try again.') + '</div>');
                scrollDown();
                return;
            }
            // our own message comes back with its id; drop the optimistic copy
            $list.find('.swl-ai__msg.is-mine[data-id="0"]').remove();
            apply(res);
        }).fail(function (xhr) {
            typing(false);
            var r = xhr && xhr.responseJSON;
            $list.append('<div class="swl-ai__sys is-error">' + esc((r && r.error) || 'Connection problem. Please try again.') + '</div>');
            scrollDown();
        }).always(function () {
            busy = false;
            $send.prop('disabled', false);
            $input.trigger('focus');
        });
    }

    function open() {
        opened = true;
        store('swlAiOpen', '1');
        $root.addClass('is-open');
        $badge.hide();
        if (!loaded) { load(); } else { schedulePoll(); }
        setTimeout(function () { $input.trigger('focus'); scrollDown(); }, 60);
    }

    function close() {
        opened = false;
        store('swlAiOpen', '0');
        $root.removeClass('is-open');
        clearTimeout(pollTimer);
    }

    $(function () {
        $root = $('#swl-ai');
        if (!$root.length) { return; }
        $list = $root.find('.swl-ai__list');
        $input = $root.find('.swl-ai__input');
        $send = $root.find('.swl-ai__send');
        $status = $root.find('.swl-ai__status');
        $badge = $root.find('.swl-ai__badge');
        $chips = $root.find('.swl-ai__chips').detach();

        $root.on('click', '.swl-ai__launch', function () { $root.hasClass('is-open') ? close() : open(); });
        $root.on('click', '.swl-ai__close', close);
        $root.on('click', '.swl-ai__chip', function () {
            var q = $(this).data('q');
            if (q === '__human') { $root.find('.swl-ai__human').trigger('click'); return; }
            send(String(q));
        });
        $root.on('click', '.swl-ai__send', function () { send($input.val()); });
        $input.on('keydown', function (e) {
            if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); send($input.val()); }
        }).on('input', function () {
            this.style.height = 'auto';
            this.style.height = Math.min(this.scrollHeight, 120) + 'px';
        });
        $root.on('click', '.swl-ai__human', function () {
            if (status === 'waiting' || status === 'staff') { return; }
            post({ action: 'human', after: lastId }).done(apply);
        });
        $root.on('click', '.swl-ai__restart', function () {
            post({ action: 'restart' }).done(function () { status = 'ai'; load(); });
        });
        $root.on('click', '.swl-ai__fb', function () {
            var $b = $(this), v = parseInt($b.data('v'), 10), id = $b.closest('.swl-ai__msg').data('id');
            $b.addClass('is-on').siblings('.swl-ai__fb').removeClass('is-on');
            post({ action: 'feedback', message_id: id, value: v });
            if (v === -1 && status === 'ai' && !$b.closest('.swl-ai__msg').next('.swl-ai__offer').length) {
                $b.closest('.swl-ai__msg').after('<div class="swl-ai__offer">Sorry about that. ' +
                    '<button type="button" class="btn btn-sm btn-secondary swl-ai__human">Talk to a person</button></div>');
                scrollDown();
            }
        });
        $(document).on('keydown', function (e) { if (e.key === 'Escape' && opened) { close(); } });

        if (store('swlAiOpen') === '1') { open(); }
    });
})(window.jQuery);
