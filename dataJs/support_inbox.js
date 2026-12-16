"use strict";

// ============================================================================
// Customer Service inbox. State lives in the address bar (view, filters, sort,
// pg) so a refresh or a shared link shows the same list. Note the page
// parameter is "pg": the footer's table loader reacts to any "page" param.
// ============================================================================

(function ($) {
    var V = window.CDP_CS_VOCAB || {};
    var CS = window.CS;
    var URL_ = 'ajax/support/desk_ajax.php';
    var FILTERS = ['status', 'priority', 'category', 'channel', 'team_id', 'assignee_id', 'language', 'tag', 'from', 'to'];
    // Collapsed groups are remembered per browser.
    var folded = {};
    try { folded = JSON.parse(localStorage.getItem('cs-folded') || '{}') || {}; } catch (e) { folded = {}; }
    var st = { view: 'all', q: '', sort: 'activity', pg: 1, f: {} };
    var selected = {}, lastRows = [], timer = null, xhr = null;

    $(function () {
        fillSelects();
        readUrl();
        bind();
        load();
        setInterval(function () { if (!document.hidden && !Object.keys(selected).length) { load(true); } }, 45000);
        shortcuts();
        loadPulse();
        setInterval(function () { if (!document.hidden) { loadPulse(); } }, 60000);
    });


    // Shared small-chart helper: ApexCharts is loaded by the page; without it the summary numbers still show.
    function drawChart(key, el, opts) {
        var box = document.getElementById(el);
        if (!box) { return; }
        if (typeof window.ApexCharts === 'undefined') { box.innerHTML = '<p class="swl-cs-small swl-cs-muted">The chart library did not load.</p>'; return; }
        if (charts[key]) { charts[key].destroy(); }
        opts.chart = $.extend({ height: 220, toolbar: { show: false }, fontFamily: 'inherit', background: 'transparent' }, opts.chart || {});
        opts.grid = $.extend({ borderColor: '#e5e7eb', strokeDashArray: 3 }, opts.grid || {});
        charts[key] = new window.ApexCharts(box, CS.chartTheme(opts));
        charts[key].render();
    }

    var charts = {};

    // Top bar: happy customers (30 days), solved by Mr. GEE today, colleagues online.
    function loadPulse() {
        CS.get(URL_, { action: 'pulse' }).done(function (r) {
            if (!r || !r.ok) { return; }
            $('#cs_pulse_csat b').text(r.csat == null ? '–' : r.csat + '%');
            $('#cs_pulse_king b').text(r.king_today == null ? '–' : r.king_today + '%');
            var on = r.online || [];
            $('#cs_online').html(on.slice(0, 4).map(function (a, i) {
                return '<span class="swl-cs-av is-sm t' + (i % 6) + '" title="' + CS.esc(a.name) + '">' + CS.esc(initials(a.name)) + '</span>';
            }).join('') + '<span class="n">' + on.length + ' online</span>').attr('aria-label', on.length + ' colleagues online');
        });
    }

    function initials(name) { return String(name || '?').split(/\s+/).filter(Boolean).slice(0, 2).map(function (p) { return p.charAt(0); }).join('').toUpperCase() || '?'; }

    // Views that are filters rather than server views: a channel, or tickets tagged "vip".
    var VIRTUAL = {
        ch_web: ['Web chat', 'solar:global-linear', { channel: 'web' }],
        ch_whatsapp: ['WhatsApp', 'solar:chat-round-dots-linear', { channel: 'whatsapp' }],
        ch_sms: ['SMS', 'solar:chat-square-linear', { channel: 'sms' }],
        ch_email: ['Email', 'solar:letter-linear', { channel: 'email' }],
        vip: ['VIP customers', 'solar:star-linear', { tag: 'vip' }]
    };
    var extra = {};
    function virtualOn(k) {
        var f = VIRTUAL[k][2], keys = Object.keys(st.f);
        return st.view === 'all' && keys.length === 1 && st.f[keys[0]] === f[keys[0]] && Object.keys(f)[0] === keys[0];
    }
    function currentTitle() {
        var vk = Object.keys(VIRTUAL).filter(virtualOn)[0];
        if (vk) { return [VIRTUAL[vk][0], VIRTUAL[vk][1]]; }
        return [viewNames[st.view] || 'All', (CS.icons.view[st.view] || 'solar:inbox-linear')];
    }

    // Keyboard first: J/K move between tickets (Enter opens the focused one), / jumps to search. Ignored while typing.
    function shortcuts() {
        $('#cs_views').on('click', '[data-fold]', function () {
            var g = $(this).data('fold');
            folded[g] = !folded[g];
            try { localStorage.setItem('cs-folded', JSON.stringify(folded)); } catch (e) { /* not remembered */ }
            drawViews();
        });
        $(document).on('keydown', function (e) {
            if (e.ctrlKey || e.metaKey || e.altKey) { return; }
            var t = e.target, typing = t && (/^(INPUT|TEXTAREA|SELECT)$/.test(t.tagName) || t.isContentEditable);
            if (typing) { return; }
            if (e.key === '/') { e.preventDefault(); $('#cs_q').trigger('focus'); return; }
            if (e.key !== 'j' && e.key !== 'k' && e.key !== 'J' && e.key !== 'K') { return; }
            var rows = $('#cs_rows tr[data-id]'), i = rows.index(rows.filter(':focus'));
            if (!rows.length) { return; }
            var next = e.key.toLowerCase() === 'j' ? Math.min(rows.length - 1, i + 1) : Math.max(0, i < 0 ? 0 : i - 1);
            e.preventDefault();
            rows.eq(next).trigger('focus');
        });
    }

    function opts(obj) { return Object.keys(obj).map(function (k) { return '<option value="' + CS.esc(k) + '">' + CS.esc(obj[k]) + '</option>'; }).join(''); }
    function list(arr) { return arr.map(function (x) { return '<option value="' + x.id + '">' + CS.esc(x.name) + '</option>'; }).join(''); }

    function fillSelects() {
        $('[data-f="status"], [data-b="status"], #cs_n_status').append(opts(V.statuses));
        $('[data-f="priority"], [data-b="priority"]').append(opts(V.priorities));
        $('[data-f="category"]').append(opts(V.categories));
        $('[data-f="channel"]').append(opts(V.channels));
        $('[data-f="language"]').append(opts(V.languages));
        $('[data-f="team_id"], [data-b="team_id"], #cs_n_team').append(list(V.teams.filter(function (t) { return t.active; })));
        $('[data-f="assignee_id"], [data-b="assignee_id"], #cs_n_asg').append(list(V.agents));
        $('#cs_n_cat').html(opts(V.categories));
        $('#cs_n_pri').html(opts(V.priorities)).val('normal');
        var ch = $.extend({}, V.channels); delete ch.web; delete ch.portal;
        $('#cs_n_ch').html(opts(ch)).val('phone');
        if (!V.admin) { $('[data-b="disposition"] option[value="spam"], [data-b="disposition"] option[value="trash"]').remove(); }
    }

    function readUrl() {
        var p = new URLSearchParams(location.search);
        st.view = p.get('view') || 'all';
        st.q = p.get('q') || '';
        st.sort = p.get('sort') || 'activity';
        st.pg = Math.max(1, parseInt(p.get('pg') || '1', 10));
        FILTERS.forEach(function (k) { if (p.get(k) !== null && p.get(k) !== '') { st.f[k] = p.get(k); } });
        $('#cs_q').val(st.q);
        $('#cs_sort').val(st.sort);
        FILTERS.forEach(function (k) { $('[data-f="' + k + '"]').val(st.f[k] || ''); });
        if (Object.keys(st.f).length) { $('#cs_filters').addClass('is-open'); $('#cs_filter_btn').attr('aria-expanded', 'true'); }
    }

    function writeUrl() {
        var p = new URLSearchParams();
        if (st.view !== 'all') { p.set('view', st.view); }
        if (st.q) { p.set('q', st.q); }
        if (st.sort !== 'activity') { p.set('sort', st.sort); }
        if (st.pg > 1) { p.set('pg', st.pg); }
        Object.keys(st.f).forEach(function (k) { p.set(k, st.f[k]); });
        var s = p.toString();
        history.replaceState(null, '', location.pathname + (s ? '?' + s : ''));
        var n = Object.keys(st.f).length;
        $('#cs_filter_n').text(n ? '(' + n + ')' : '');
    }

    function bind() {
        $('#cs_views').on('click', '[data-view]', function () {
            st.view = $(this).data('view'); st.f = {}; $('[data-f]').val(''); st.pg = 1; clearSel(); load();
        }).on('click', '[data-virtual]', function () {
            var f = VIRTUAL[$(this).data('virtual')][2];
            st.view = 'all'; st.f = $.extend({}, f); $('[data-f]').val(''); Object.keys(f).forEach(function (k) { $('[data-f="' + k + '"]').val(f[k]); });
            st.pg = 1; clearSel(); load();
        }).on('click', '[data-saved]', function () {
            var v = savedViews[+$(this).data('saved')];
            if (!v) { return; }
            var f = v.filters || {};
            st.view = f.view || 'all'; st.q = f.q || ''; st.sort = f.sort || 'activity'; st.pg = 1; st.f = {};
            FILTERS.forEach(function (k) { if (f[k]) { st.f[k] = f[k]; } });
            $('#cs_q').val(st.q); $('#cs_sort').val(st.sort);
            FILTERS.forEach(function (k) { $('[data-f="' + k + '"]').val(st.f[k] || ''); });
            clearSel(); load();
        }).on('click', '[data-del-view]', function (e) {
            e.stopPropagation();
            var id = $(this).data('del-view');
            CS.confirm('Delete this saved view?', 'The tickets are not affected.', 'Delete', function () {
                CS.post(URL_, { action: 'view_delete', view_id: id }).done(function (r) { if (r && r.ok) { savedViews = r.saved_views; drawViews(); } });
            });
        });

        $('#cs_q').on('input', function () { var v = this.value; clearTimeout(timer); timer = setTimeout(function () { st.q = v.trim(); st.pg = 1; load(); }, 350); });
        $('#cs_sort').on('change', function () { st.sort = this.value; st.pg = 1; load(); });
        $('#cs_filter_btn').on('click', function () {
            var open = !$('#cs_filters').hasClass('is-open');
            $('#cs_filters').toggleClass('is-open', open);
            $(this).attr('aria-expanded', open ? 'true' : 'false');
        });
        $('#cs_filters').on('change', '[data-f]', function () {
            var k = $(this).data('f'), v = $(this).val();
            if (v === '' || v == null) { delete st.f[k]; } else { st.f[k] = v; }
            st.pg = 1; load();
        });
        $('#cs_clear').on('click', function () { st.f = {}; $('[data-f]').val(''); st.pg = 1; load(); });
        $('#cs_reload').on('click', function () { load(); });
        $('#cs_save_view').on('click', saveView);

        $('#cs_rows').on('click', 'tr[data-id]', function (e) {
            if ($(e.target).is('input, a, label')) { return; }
            var url = 'support_ticket.php?id=' + $(this).data('id');
            if (e.ctrlKey || e.metaKey) { window.open(url, '_blank'); } else { location.href = url; }
        }).on('keydown', 'tr[data-id]', function (e) {
            if (e.key === 'Enter') { location.href = 'support_ticket.php?id=' + $(this).data('id'); }
        }).on('change', 'input[data-sel]', function () {
            var id = +$(this).data('sel');
            if (this.checked) { selected[id] = true; } else { delete selected[id]; }
            drawBulk();
        });
        $('#cs_all').on('change', function () {
            var on = this.checked;
            $('#cs_rows input[data-sel]').prop('checked', on).each(function () { var id = +$(this).data('sel'); if (on) { selected[id] = true; } else { delete selected[id]; } });
            drawBulk();
        });
        $('#cs_pager').on('click', '[data-pg]', function () { st.pg = +$(this).data('pg'); load(); window.scrollTo(0, 0); });

        $('#cs_bulk_clear').on('click', clearSel);
        $('#cs_bulk_apply').on('click', bulk);

        // New ticket
        $('#cs_new, #cs_new2').on('click', function () { $('#cs_new_modal').modal('show'); });
        $('#cs_n_internal').on('change', function () { $('.cs-cust').toggle(!this.checked); });
        var ct;
        $('#cs_n_cust_q').on('input', function () {
            var q = this.value; clearTimeout(ct);
            $('#cs_n_cust').val('');
            ct = setTimeout(function () {
                CS.get(URL_, { action: 'customers', q: q }).done(function (r) {
                    if (!r || !r.ok) { return; }
                    $('#cs_n_cust_list').html(r.customers.length ? '<ul class="swl-cs-list">' + r.customers.map(function (c) {
                        return '<li><button type="button" class="swl-cs-link-btn" data-cust="' + c.id + '" data-name="' + CS.esc(c.name) + '">' + CS.esc(c.name) + '</button>'
                            + '<span class="swl-cs-small swl-cs-muted">' + CS.esc([c.locker, c.email].filter(Boolean).join(' · ')) + '</span></li>';
                    }).join('') + '</ul>' : (q.length > 1 ? '<span class="swl-cs-small swl-cs-muted">No customer matches.</span>' : ''));
                });
            }, 300);
        });
        $('#cs_n_cust_list').on('click', '[data-cust]', function () {
            var id = $(this).data('cust');
            $('#cs_n_cust').val(id);
            $('#cs_n_cust_q').val($(this).data('name'));
            $('#cs_n_cust_list').empty();
            CS.get(URL_, { action: 'records', customer_id: id }).done(function (r) {
                $('#cs_n_ent').html('<option value="">None</option>' + ((r && r.records) || []).map(function (e) {
                    return '<option value="' + e.type + ':' + e.id + '">' + CS.esc(e.label + ' ' + e.ref + (e.status ? ' · ' + e.status : '')) + '</option>';
                }).join(''));
            });
        });
        $('#cs_new_form').on('submit', function (e) {
            e.preventDefault();
            var data = $(this).serializeArray().reduce(function (a, x) { a[x.name] = x.value; return a; }, {});
            data.action = 'create';
            if (!data.is_internal && !data.customer_id && !confirmNoCustomer()) { return; }
            var $b = $(this).find('[type=submit]').prop('disabled', true);
            CS.post(URL_, data).done(function (r) {
                if (!r || !r.ok) { CS.toast(r && r.error ? r.error : 'Not created.'); return; }
                location.href = 'support_ticket.php?id=' + r.id;
            }).fail(CS.fail).always(function () { $b.prop('disabled', false); });
        });
    }

    function confirmNoCustomer() {
        if ($('#cs_n_cust_q').val().trim() !== '') {
            CS.toast('Pick the customer from the list, or clear the box for a ticket without an account.');
            return false;
        }
        return true;
    }

    var savedViews = [], counts = {}, viewNames = {};

    function load(quiet) {
        writeUrl();
        if (xhr) { xhr.abort(); }
        if (!quiet) { $('#cs_rows').css('opacity', 0.55); }
        var data = $.extend({ action: 'inbox', view: st.view, q: st.q, sort: st.sort, pg: st.pg }, st.f);
        xhr = CS.get(URL_, data).done(function (r) {
            if (!r || !r.ok) { $('#cs_rows').html('<tr><td colspan="9"><div class="swl-cs-empty">' + CS.esc(r && r.error ? r.error : 'Could not load.') + '</div></td></tr>'); return; }
            counts = r.counts; viewNames = r.views; savedViews = r.saved_views; extra = r.extra || {};
            drawViews();
            var t = currentTitle();
            $('#cs_view_title').text(t[0]);
            $('#cs_view_icon').attr('icon', t[1]);
            $('#cs_count').text(r.list.total.toLocaleString() + (r.list.total === 1 ? ' ticket' : ' tickets') + ({ sla: ' · most urgent first', activity: ' · latest first', created: ' · newest first', oldest: ' · oldest first', priority: ' · highest priority first' }[st.sort] || ''));
            var ai = counts.ai || 0;
            $('#cs_king_title').text(V.king_on ? V.king + ' is answering' : V.king + ' is off');
            $('#cs_king_line').text(V.king_on ? ai + ' chat' + (ai === 1 ? '' : 's') + ' now · hands over when unsure or asked' : 'Switch Mr. GEE on in Settings to answer customers first.');
            drawRows(r.list);
        }).fail(function (x) { if (x.statusText !== 'abort') { CS.fail(x); } }).always(function () { $('#cs_rows').css('opacity', 1); xhr = null; });
    }

    function drawViews() {
        var h = '';
        var item = function (key, label, icon, n, on, attrs, hot) {
            return '<button type="button" class="swl-cs-view' + (on ? ' is-on' : '') + '" ' + attrs + (on ? ' aria-current="true"' : '') + '>'
                + '<iconify-icon icon="' + icon + '" class="swl-cs-ico" aria-hidden="true"></iconify-icon><span class="t">' + CS.esc(label) + '</span>'
                + (n ? '<span class="n' + (hot || '') + '">' + n + '</span>' : '') + '</button>';
        };
        var view = function (k, label, hotCls) {
            if (!viewNames[k]) { return ''; }
            return item(k, label || viewNames[k], CS.icons.view[k] || CS.icons.status[k] || 'solar:inbox-linear', counts[k], st.view === k && !Object.keys(st.f).length, 'data-view="' + k + '"', hotCls);
        };
        var group = function (name, inner, fold) {
            if (!inner) { return ''; }
            var closed = fold && !!folded[name];
            return (fold ? '<button type="button" class="swl-cs-view-group" data-fold="' + CS.esc(name) + '" aria-expanded="' + (closed ? 'false' : 'true') + '">' + CS.esc(name) + '<iconify-icon icon="solar:alt-arrow-down-linear" aria-hidden="true"></iconify-icon></button>'
                : '<div class="swl-cs-view-group">' + CS.esc(name) + '</div>') + (closed ? '' : inner);
        };
        // Needs attention: lights up while something is waiting.
        h += group('Needs attention', view('queued', 'Waiting for a person', counts.queued ? ' is-hot' : '') + view('sla_risk', 'SLA at risk', counts.sla_risk ? ' is-hot is-red' : '') + view('overdue', 'Overdue', counts.overdue ? ' is-hot is-red' : ''));
        h += group('Views', Object.keys(VIRTUAL).slice(0, 4).map(function (k) {
            return item(k, VIRTUAL[k][0], VIRTUAL[k][1], (extra.channels || {})[VIRTUAL[k][2].channel], virtualOn(k), 'data-virtual="' + k + '"');
        }).join('') + view('ai', 'Mr. GEE AI chats') + item('vip', VIRTUAL.vip[0], VIRTUAL.vip[1], extra.vip, virtualOn('vip'), 'data-virtual="vip"') + view('followed'), true);
        h += group('Tickets', view('all') + view('unassigned') + view('mine', 'My open') + view('new') + view('internal')
            + '<div class="swl-desk-sep" role="separator"></div>'
            + view('open') + view('pending_customer', 'Pending') + view('pending_internal') + view('on_hold') + view('resolved', 'Solved') + view('closed')
            + '<div class="swl-desk-sep" role="separator"></div>'
            + view('archived', 'Archive') + view('spam') + view('trash'), true);
        if (savedViews.length) {
            h += '<div class="swl-cs-view-group">Saved views</div>';
            savedViews.forEach(function (v, i) {
                h += '<button type="button" class="swl-cs-view" data-saved="' + i + '">' + CS.esc(v.name) + (v.shared ? ' <small>(shared)</small>' : '')
                    + ((v.mine || V.admin) ? '<span class="n" data-del-view="' + v.id + '" role="button" aria-label="Delete saved view" tabindex="0">×</span>' : '') + '</button>';
            });
        }
        $('#cs_views').html(h);
    }

    function slaCell(s) {
        if (!s || !s.due) { return '<span class="swl-cs-muted">–</span>'; }
        if (s.state === 'met' || s.state === 'paused') {
            return '<span class="swl-desk-sla is-' + s.state + '"><b>' + CS.esc(CS.labels.sla[s.state]) + '</b><span class="bar"><span style="width:' + (s.state === 'met' ? 100 : 0) + '%"></span></span></span>';
        }
        var mins = Math.round((new Date(s.due.replace(' ', 'T')) - new Date()) / 60000);
        var txt = mins < 0 ? CS.dur(-mins) + ' late' : (mins > 1440 && s.state === 'ok' ? 'On track' : CS.dur(mins) + ' left');
        var st2 = s.state === 'breached' || mins < 0 ? 'breached' : s.state;
        // The bar fills as the deadline nears; full means it has passed.
        var fill = st2 === 'breached' ? 100 : Math.max(4, Math.min(100, 100 - (mins / 480) * 100));
        return '<span class="swl-desk-sla is-' + st2 + '" title="' + CS.esc(s.label + ' due ' + CS.full(s.due)) + '"><b>' + CS.esc(txt) + '</b><span class="bar"><span style="width:' + fill.toFixed(0) + '%"></span></span></span>';
    }

    // Initial on a tinted circle; the tint is picked from the name so a person keeps one colour.
    function avatar(name, cls) {
        var s = String(name || '?'), h = 0;
        for (var i = 0; i < s.length; i++) { h = (h * 31 + s.charCodeAt(i)) % 997; }
        var ini = s.split(/\s+/).filter(Boolean).slice(0, 2).map(function (p) { return p.charAt(0); }).join('').toUpperCase() || '?';
        return '<span class="swl-cs-av t' + (h % 6) + (cls ? ' ' + cls : '') + '" aria-hidden="true">' + CS.esc(ini) + '</span>';
    }

    // Who has the ticket: Mr. GEE, a person, a chat waiting for a person, or nobody.
    function owner(t) {
        var open = ['resolved', 'closed'].indexOf(t.status) === -1;
        if (open && t.owner_state === 'ai_active') {
            return '<span class="swl-cs-own"><span class="swl-cs-av is-sm is-king" aria-hidden="true"><iconify-icon icon="solar:magic-stick-3-linear"></iconify-icon></span>' + CS.esc(V.king) + ' (AI)</span>';
        }
        if (open && t.owner_state === 'handoff_queued' && !t.assignee) {
            return '<span class="swl-cs-own"><span class="swl-cs-av is-sm is-wait" aria-hidden="true"><iconify-icon icon="solar:bell-ringing-linear"></iconify-icon></span>Waiting for a person</span>';
        }
        if (!t.assignee) {
            return '<span class="swl-cs-own swl-cs-muted"><span class="swl-cs-av is-sm is-none" aria-hidden="true"></span>Unassigned</span>';
        }
        return '<span class="swl-cs-own">' + avatar(t.assignee, 'is-sm') + '<span>' + CS.esc(t.assignee) + (t.team ? '<span class="swl-cs-small swl-cs-muted">' + CS.esc(t.team) + '</span>' : '') + '</span></span>';
    }

    // The desk shows the short status names; the ticket page shows the full ones.
    var SHORT = { 'new': 'New', open: 'Open', pending_customer: 'Pending', pending_internal: 'With us', on_hold: 'On hold', resolved: 'Solved', closed: 'Closed' };

    function drawRows(l) {
        lastRows = l.rows;
        $('#cs_all').prop('checked', false);
        if (!l.rows.length) {
            var msg = st.q || Object.keys(st.f).length ? 'No tickets match the search and filters.' : (st.view === 'mine' ? 'Nothing assigned to you. Nice.' : 'No tickets here.');
            $('#cs_rows').html('<tr><td colspan="9"><div class="swl-cs-empty"><iconify-icon icon="solar:inbox-linear"></iconify-icon>' + CS.esc(msg) + '</div></td></tr>');
        } else {
            $('#cs_rows').html(l.rows.map(function (t) {
                var who = t.is_internal ? 'Staff request' : t.customer;
                var open = ['resolved', 'closed'].indexOf(t.status) === -1;
                return '<tr data-id="' + t.id + '" tabindex="0" class="' + (t.awaiting_us && open ? 'is-unread' : '') + '">'
                    + '<td><input type="checkbox" data-sel="' + t.id + '" aria-label="Select ' + CS.esc(t.ref) + '"' + (selected[t.id] ? ' checked' : '') + '></td>'
                    + '<td><div class="swl-cs-who-cell">' + avatar(who) + '<div><b>' + CS.esc(who) + '</b><small>' + CS.esc(t.customer_email || t.locker || t.ref) + '</small></div></div></td>'
                    + '<td class="swl-cs-subj" title="' + CS.esc(CS.plain(t.preview || '')) + '"><b>' + (t.awaiting_us && open ? '<iconify-icon icon="solar:reply-linear" class="swl-cs-ico" role="img" aria-label="Customer replied"></iconify-icon>' : '') + CS.esc(t.subject) + '</b>'
                    + '<small>' + CS.esc(t.ref) + (t.link_ref ? ' · ' + CS.esc(t.link_ref) : '') + ' · ' + CS.ico('category', t.category) + CS.esc(V.categories[t.category] || t.category)
                    + (t.tags.length ? ' · ' + t.tags.map(function (g) { return '#' + CS.esc(g); }).join(' ') : '') + '</small>'
                    + '</td>'
                    + '<td><span class="swl-cs-ch is-' + CS.esc(t.channel) + '" title="' + CS.esc(V.channels[t.channel] || t.channel) + '">' + CS.ico('channel', t.channel) + CS.esc(V.channels[t.channel] || t.channel) + '</span></td>'
                    + '<td><span class="swl-cs-pri is-' + CS.esc(t.priority) + '" title="' + CS.esc(V.priorities[t.priority] || t.priority) + ' priority">' + CS.ico('priority', t.priority) + CS.esc(V.priorities[t.priority] || t.priority) + '</span></td>'
                    + '<td>' + owner(t) + '</td>'
                    + '<td>' + CS.pill('status', t.status, SHORT[t.status]) + '</td>'
                    + '<td>' + (open ? slaCell(t.sla) : CS.pill('sla', t.sla_resolve.state)) + '</td>'
                    + '<td class="c-last"><span title="' + CS.esc(CS.full(t.last_activity_at)) + '">' + CS.esc(CS.when(t.last_activity_at)) + '</span></td></tr>';
            }).join(''));
        }
        var pages = Math.max(1, Math.ceil(l.total / l.per));
        if (st.pg > pages && l.total) { st.pg = pages; load(); return; }
        var from = l.total ? (l.page - 1) * l.per + 1 : 0, to = Math.min(l.total, l.page * l.per);
        var nums = [], lo = Math.max(1, l.page - 2), hi = Math.min(pages, lo + 4);
        lo = Math.max(1, Math.min(lo, hi - 4));
        for (var p = lo; p <= hi; p++) {
            nums.push('<button type="button" data-pg="' + p + '"' + (p === l.page ? ' class="is-on" aria-current="page"' : '') + '>' + p + '</button>');
        }
        $('#cs_pager').html('<span>' + (l.total ? 'Showing ' + from + '–' + to + ' of ' + l.total.toLocaleString() : 'No tickets') + '</span><nav class="swl-desk-pages" aria-label="Pages">'
            + '<button type="button" data-pg="' + (l.page - 1) + '" aria-label="Previous page"' + (l.page <= 1 ? ' disabled' : '') + '><iconify-icon icon="solar:alt-arrow-left-linear" aria-hidden="true"></iconify-icon></button>'
            + nums.join('') + (hi < pages ? '<span>…</span><button type="button" data-pg="' + pages + '">' + pages + '</button>' : '')
            + '<button type="button" data-pg="' + (l.page + 1) + '" aria-label="Next page"' + (l.page >= pages ? ' disabled' : '') + '><iconify-icon icon="solar:alt-arrow-right-linear" aria-hidden="true"></iconify-icon></button></nav>');
        drawBulk();
    }

    function drawBulk() {
        var n = Object.keys(selected).length;
        $('#cs_bulk').toggleClass('is-on', n > 0);
        $('#cs_bulk_n').text(n + ' selected');
    }

    function clearSel() {
        selected = {};
        $('#cs_rows input[data-sel], #cs_all').prop('checked', false);
        $('[data-b]').val('');
        drawBulk();
    }

    function bulk() {
        var data = { action: 'bulk', ids: Object.keys(selected).map(Number) };
        var any = false;
        $('[data-b]').each(function () { var v = $(this).val(); if (v !== '' && v != null) { data[$(this).data('b')] = v; any = true; } });
        if (!any) { CS.toast('Choose a change first.'); return; }
        var go = function () {
            CS.post(URL_, data).done(function (r) {
                if (!r || !r.ok) { CS.toast(r && r.error ? r.error : 'Not applied.'); return; }
                var bad = r.results.filter(function (x) { return !x.ok; });
                CS.toast(bad.length ? (r.results.length - bad.length) + ' updated, ' + bad.length + ' not: ' + bad.map(function (x) { return x.error; }).filter(Boolean).slice(0, 2).join('; ') : r.results.length + ' tickets updated.', bad.length ? 'warning' : 'success');
                clearSel(); load();
            }).fail(CS.fail);
        };
        if (data.status === 'resolved' || data.status === 'closed' || ['spam', 'trash'].indexOf(data.disposition) > -1) {
            CS.confirm('Change ' + data.ids.length + ' tickets?', 'Resolving or closing in bulk may send each customer an update.', 'Apply', go);
        } else { go(); }
    }

    function saveView() {
        var save = function (name, shared) {
            if (!name) { return; }
            var filters = $.extend({ view: st.view, q: st.q, sort: st.sort }, st.f);
            CS.post(URL_, { action: 'view_save', name: name, shared: shared ? 1 : 0, filters: filters }).done(function (r) {
                if (!r || !r.ok) { CS.toast(r && r.error ? r.error : 'Not saved.'); return; }
                savedViews = r.saved_views; drawViews(); CS.toast('View saved.', 'success');
            }).fail(CS.fail);
        };
        if (window.Swal) {
            Swal.fire({
                title: 'Save this view', input: 'text', inputPlaceholder: 'For example: Billing, urgent',
                html: V.admin ? '<label class="swl-cs-small"><input type="checkbox" id="cs_sv_shared"> Share with all agents</label>' : '',
                showCancelButton: true, confirmButtonText: 'Save',
                preConfirm: function (v) { return { name: (v || '').trim(), shared: $('#cs_sv_shared').is(':checked') }; }
            }).then(function (r) { if (r.isConfirmed) { save(r.value.name, r.value.shared); } });
        } else {
            save((window.prompt('Name this view') || '').trim(), false);
        }
    }
})(window.jQuery);
