"use strict";

// ============================================================================
// HR & Payroll hub (views/sl/pages/HrmHub.php). Each tab loads from
// ajax/hrm/hrm_ajax.php the first time it is shown. What a person can see and
// do follows meta.perms (the HRM_PAYROLL permissions of their role); the
// endpoint enforces the same checks. Charts: dataJs/hrm_charts.js (HC).
// ============================================================================

(function ($) {
    var OPS = window.OPS, HC = window.HC, esc = OPS.esc, URL = 'ajax/hrm/hrm_ajax.php';
    var M = { perms: {}, lookups: {} }, loaded = {};
    var can = function (p) { return [].concat(p).some(function (x) { return !!M.perms[x]; }); };
    var body = function (k) { return $('[data-pane-body="' + k + '"]'); };
    var api = function (action, data, post) { var d = $.extend({ action: action }, data || {}); return post ? OPS.post(URL + '?action=' + action, d) : OPS.get(URL, d); };
    var nice = function (s) { return esc(String(s == null ? '' : s).replace(/_/g, ' ')); };
    var num = function (s) { return Number(String(s == null ? 0 : s).replace(/,/g, '')) || 0; };
    var money = function (s, cur) { if (s === null || s === undefined || s === '') { return '<span class="swl-ops-muted">—</span>'; } return '<span class="hrm-money">' + esc(cur || 'GHS') + ' ' + esc(HC.fmt(num(s), 2)) + '</span>'; };
    var pes = function (p) { return (Number(p) || 0) / 100; };
    var mp = function (p, cur) { return money(pes(p).toFixed(2), cur); };
    var initials = function (n) { return String(n || '?').split(/\s+/).filter(Boolean).slice(0, 2).map(function (x) { return x[0]; }).join('').toUpperCase(); };
    var person = function (name, sub, i) { return '<div class="hrm-person"><span class="hrm-avatar" style="background:' + HC.color(i || 0) + '">' + esc(initials(name)) + '</span><div><b>' + esc(name) + '</b>' + (sub ? '<small>' + esc(sub) + '</small>' : '') + '</div></div>'; };
    var opts = function (list, first, key, label) { return (first !== null ? [['', first]] : []).concat((list || []).map(function (x) { return [x[key || 'id'], x[label || 'name']]; })); };
    var today = function () { return M.today || new Date().toISOString().slice(0, 10); };
    var chip = function (s) { return OPS.chip(String(s || '').replace(/_/g, ' '), OPS.statusTone(s)); };
    var flagLabels = { prorated: 'Prorated', ssnit_capped: 'SSNIT capped', ssnit_minimum: 'SSNIT minimum', non_resident: 'Non-resident', casual_flat: 'Casual flat tax', deduction_shortfall: 'Deduction shortfall',
        zero_or_negative_net: 'Zero / negative net', below_net_floor: 'Below net floor', below_minimum_wage: 'Below minimum wage', missing_payment_details: 'No bank / MoMo', variance: 'Large change',
        new_joiner: 'New joiner', leaver: 'Leaver', missing_this_month: 'Missing this month' };
    var flagTone = function (f) { return ['zero_or_negative_net', 'below_minimum_wage', 'below_net_floor', 'missing_payment_details', 'missing_this_month'].indexOf(f) !== -1 ? 'bad' : (['variance', 'deduction_shortfall', 'leaver'].indexOf(f) !== -1 ? 'warn' : 'info'); };
    var flags = function (list) { return (list || []).filter(Boolean).map(function (f) { return OPS.chip(flagLabels[f] || f, flagTone(f)); }).join(' '); };

    // ------------------------------------------------------------ dialog
    var dlg = document.getElementById('hrm_dialog');
    function openDialog(title, html, wide) {
        $('#hrm_dialog_title').text(title);
        $(dlg).find('.hrm-dialog__body').html(html);
        dlg.style.width = wide ? 'min(1100px, calc(100vw - 24px))' : '';
        if (!dlg.open) { dlg.showModal ? dlg.showModal() : dlg.setAttribute('open', ''); }
        bindCharts(dlg);
    }
    function closeDialog() { if (dlg.open) { dlg.close ? dlg.close() : dlg.removeAttribute('open'); } }
    $(dlg).on('click', '[data-close]', closeDialog);
    $(dlg).on('click', function (e) { if (e.target === dlg) { closeDialog(); } });
    function bindCharts(root) { $(root).find('[data-tip]').each(function () { var el = this; if (el._hc) { return; } el._hc = 1; el.addEventListener('mousemove', function (ev) { HC.tipShow(ev, el.getAttribute('data-tip')); }); el.addEventListener('mouseleave', HC.tipHide); }); }

    // ------------------------------------------------------------ forms
    /** <form data-hr="action" data-ok="callbackName"> — posts FormData (files too) and reports errors next to fields. */
    var after = {};
    $(document).on('submit', '.hrm form[data-hr], #hrm_dialog form[data-hr]', function (e) {
        e.preventDefault();
        var $f = $(this), action = $f.data('hr'), fd = new FormData(this), btn = $f.find('[type=submit]').prop('disabled', true);
        fd.append('action', action);
        $f.find('.hrm-err').remove();
        $.ajax({ url: URL + '?action=' + action, type: 'POST', data: fd, processData: false, contentType: false, dataType: 'json' })
            .done(function (r) {
                if (r && r.ok) {
                    OPS.toast(r.message || 'Saved');
                    var cb = after[$f.data('ok')];
                    if (cb) { cb(r, $f); }
                } else { OPS.toast((r && r.error) || 'Not saved', 'error'); }
            })
            .fail(function (x) {
                var r = x.responseJSON || {};
                if (r.errors) {
                    Object.keys(r.errors).forEach(function (k) { var $i = $f.find('[name="' + k + '"]').first(); ($i.length ? $i : $f.find('[type=submit]')).after('<div class="hrm-err" style="color:var(--red-ink);font-size:13px">' + esc(r.errors[k]) + '</div>'); });
                    OPS.toast(r.errors[Object.keys(r.errors)[0]], 'error');
                } else { OPS.toast(r.error || 'The request failed.', 'error'); }
            })
            .always(function () { btn.prop('disabled', false); });
    });
    var F = {
        input: function (name, label, value, attrs, col) { return OPS.field('f_' + name, label, '<input class="form-control" id="f_' + name + '" name="' + name + '" value="' + esc(value == null ? '' : value) + '" ' + (attrs || '') + '>', col || 'col-md-4'); },
        select: function (name, label, list, value, col, attrs) {
            return OPS.field('f_' + name, label, '<select class="custom-select" id="f_' + name + '" name="' + name + '" ' + (attrs || '') + '>' + list.map(function (o) {
                var v = Array.isArray(o) ? o[0] : o, l = Array.isArray(o) ? o[1] : o;
                return '<option value="' + esc(v) + '"' + (String(v) === String(value == null ? '' : value) ? ' selected' : '') + '>' + esc(l) + '</option>';
            }).join('') + '</select>', col || 'col-md-4');
        },
        area: function (name, label, value, col) { return OPS.field('f_' + name, label, '<textarea class="form-control" id="f_' + name + '" name="' + name + '" rows="2">' + esc(value || '') + '</textarea>', col || 'col-md-12'); },
        check: function (name, label, on) { return '<div class="col-md-4"><label class="custom-control"><input type="hidden" name="' + name + '" value="0"><input type="checkbox" class="custom-control-input" name="' + name + '" value="1"' + (on ? ' checked' : '') + '><span class="custom-control-label">' + esc(label) + '</span></label></div>'; },
        hidden: function (name, value) { return '<input type="hidden" name="' + name + '" value="' + esc(value) + '">'; },
        date: function (name, label, value, col) { return F.input(name, label, value, 'type="date"', col); },
        money: function (name, label, value, col) { return F.input(name, label, value, 'inputmode="decimal" placeholder="0.00"', col); },
        form: function (action, okCb, inner, submitLabel, extra) { return '<form data-hr="' + action + '" data-ok="' + (okCb || '') + '" ' + (extra || '') + '><div class="row">' + inner + '</div><button type="submit" class="btn">' + esc(submitLabel || 'Save') + '</button></form>'; }
    };
    var yes = [[1, 'Yes'], [0, 'No']];

    function card(title, sub, inner, cls, head) {
        return '<div class="hrm-card ' + (cls || '') + '"><div class="hrm-card-head"><div><h3>' + esc(title) + '</h3>' + (sub ? '<p class="hrm-sub">' + esc(sub) + '</p>' : '') + '</div>' + (head || '') + '</div>' + inner + '</div>';
    }
    function kpi(label, value, sub, spark, accent, dot) {
        return '<div class="hrm-kpi' + (accent ? ' is-accent' : '') + '"><div class="hrm-kpi__l">' + (dot ? '<span class="hrm-dot" style="background:' + dot + '"></span>' : '') + esc(label) + '</div><div class="hrm-kpi__n">' + value + '</div><div class="hrm-kpi__s">' + esc(sub || '') + '</div>' + (spark || '') + '</div>';
    }
    function mount(k, html) { var $b = body(k); $b.html(html); bindCharts($b[0]); }

    // ================================================================ DASHBOARD
    function dashboard() {
        api('dashboard').then(function (d) {
            var k = d.kpi, tr = d.payroll_trend || [], p = d.productivity || {};
            var heads = tr.map(function (r) { return r.headcount; }), gross = tr.map(function (r) { return num(r.gross); });
            var pending = k.pending_leave + k.pending_changes + k.pending_loans + k.pending_time;
            var h = '<div class="hrm-kpis">'
                + kpi('Active employees', HC.fmt(k.headcount), k.joiners_90 + ' joined · ' + k.leavers_90 + ' left in 90 days', HC.spark(heads), true)
                + (d.can_see_money ? kpi('Last payroll — gross', k.last_gross ? 'GHS ' + HC.fmt(num(k.last_gross), 'short') : '—', k.last_net ? 'Net GHS ' + HC.fmt(num(k.last_net), 'short') : 'No run yet', HC.spark(gross))
                    + kpi('Employer cost', k.last_employer ? 'GHS ' + HC.fmt(num(k.last_employer), 'short') : '—', 'Gross + employer SSNIT / Tier 3') : '')
                + kpi('On leave today', HC.fmt(k.on_leave), k.pending_leave + ' requests waiting', '', false, 'var(--hc-3)')
                + kpi('Waiting for you', HC.fmt(pending), k.pending_changes + ' pay changes · ' + k.pending_loans + ' loans · ' + k.pending_time + ' timesheets', '', false, pending ? 'var(--hc-2)' : 'var(--green)')
                + kpi('Hourly staff', HC.fmt(k.hourly_staff), 'across ' + k.branches + ' branches / offices', '', false, 'var(--hc-1)')
                + kpi('Productivity score', (p.totals ? p.totals.avg_score : 0) + '<small style="font-size:14px;color:var(--muted)">/100</small>', (p.totals ? HC.fmt(p.totals.per_hour, 1) : 0) + ' items per active hour', '', false, 'var(--hc-7)')
                + kpi('Missing pay details', HC.fmt(k.missing_payment), 'bank / MoMo not on file', '', false, k.missing_payment ? 'var(--red)' : 'var(--green)')
                + '</div><div class="hrm-grid" style="margin-top:16px">';
            if (d.can_see_money) {
                h += card('Payroll cost', 'Net pay, tax and SSNIT per month (GHS)', HC.columns(tr.map(function (r) { return r.label; }), [
                    { name: 'Net pay', values: tr.map(function (r) { return num(r.net); }) }, { name: 'Tax (PAYE)', values: tr.map(function (r) { return num(r.tax); }) },
                    { name: 'SSNIT (ee + er)', values: tr.map(function (r) { return num(r.ssnit); }) }], { stacked: true, title: 'Payroll cost by month', legendTotals: true, empty: 'Run your first payroll to see the trend' }), 'c8');
                h += card('Cost by department', 'Latest run, employer cost', HC.hbars((d.cost_by_department || []).map(function (r) { return { label: r.label, value: num(r.value) }; }), { valueFmt: function (v) { return 'GHS ' + HC.fmt(v, 'short'); }, multi: true, empty: 'No run yet' }), 'c4');
            }
            h += card('Headcount by department', '', HC.donut(d.by_department, { title: 'Headcount by department', centerLabel: 'people' }), 'c4');
            h += card('Where people work', 'Branches and offices in every country', HC.hbars(d.by_branch, { title: 'Headcount by branch', multi: true }), 'c4');
            h += card('Gender', '', HC.donut(d.by_gender.map(function (r) { return { label: String(r.label).replace(/^./, function (c) { return c.toUpperCase(); }), value: r.value }; }), { title: 'Gender split', centerLabel: 'people' }), 'c4');
            h += card('Hours worked', 'Approved hours per day, last 30 days', HC.lines((d.hours_daily || []).map(function (r) { return r.label; }), [{ name: 'All hours', values: d.hours_daily.map(function (r) { return num(r.value); }) },
                { name: 'Overtime', values: d.hours_daily.map(function (r) { return num(r.ot); }) }], { area: true, unit: ' h', decimals: 1, shortLabel: function (l) { return l.slice(5); }, title: 'Hours worked per day', empty: 'No approved hours yet' }), 'c8');
            h += card('Hours by branch', 'This month', HC.hbars(d.hours_by_branch, { unit: ' h', decimals: 1, multi: true, empty: 'No hours this month' }), 'c4');
            h += card('Contracts', '', HC.donut(d.by_contract.map(function (r) { return { label: nice(r.label), value: r.value }; }), { title: 'Contract types', centerLabel: 'people' }), 'c4');
            h += card('Leave taken this year', 'Approved days by type', HC.donut(d.leave_by_type, { title: 'Leave by type', centerLabel: 'days', decimals: 1 }), 'c4');
            h += card('Alerts', 'Contracts, probation, documents, birthdays', d.alerts.length ? '<ul class="hrm-alerts">' + d.alerts.map(function (a) {
                return '<li>' + OPS.chip(a.kind, a.tone) + '<span>' + esc(a.text) + '</span></li>';
            }).join('') + '</ul>' : '<div class="hc-empty">Nothing needs attention</div>', 'c4');
            h += '</div>' + productivityBlock(p);
            mount('dashboard', h);
        });
    }

    function productivityBlock(p) {
        if (!p || !p.totals) { return ''; }
        var t = p.totals, rows = p.rows || [];
        var lead = '<div class="hrm-lead"><div class="hrm-lead__row is-head"><span>#</span><span>Staff member</span><span class="hrm-lead__n hrm-hide-sm">Active h</span><span class="hrm-lead__n hrm-hide-sm">Paid h</span><span class="hrm-lead__n">Items</span><span class="hrm-lead__n hrm-hide-sm">Per hour</span><span>Score</span></div>'
            + rows.slice(0, 12).map(function (r, i) {
                return '<div class="hrm-lead__row"><span class="hrm-lead__rank">' + (i + 1) + '</span>' + person(r.name, r.department, i) + '<span class="hrm-lead__n hrm-hide-sm">' + HC.fmt(r.active_hours, 1) + '</span>'
                    + '<span class="hrm-lead__n hrm-hide-sm">' + HC.fmt(r.paid_hours, 1) + '</span><span class="hrm-lead__n">' + HC.fmt(r.packages) + '</span><span class="hrm-lead__n hrm-hide-sm">' + HC.fmt(r.per_hour, 2) + '</span>'
                    + '<span class="hrm-score"><span class="hc-htrack"><span class="hc-hfill" style="display:block;width:' + r.score + '%;background:' + (r.score >= 80 ? 'var(--green)' : r.score >= 50 ? 'var(--hc-4)' : 'var(--red)') + '"></span></span><b>' + r.score + '</b></span></div>';
            }).join('') + '</div>';
        return '<h2 class="hrm-section-title" style="margin-top:22px">Productivity · ' + esc(p.from) + ' to ' + esc(p.to) + '</h2><div class="hrm-grid">'
            + card('Team score', 'Against ' + HC.fmt(p.target, 1) + ' items per active hour (Settings)', '<div class="row">' + '<div class="col-md-6">' + HC.gauge(t.avg_score, 'Average score') + '</div><div class="col-md-6">'
                + HC.gauge(t.paid_hours > 0 ? Math.min(100, Math.round(t.active_hours * 100 / t.paid_hours)) : 0, 'Active vs paid hours') + '</div></div>'
                + '<div class="hrm-kpis" style="margin-top:8px">' + kpi('Active hours', HC.fmt(t.active_hours, 1), 'measured in the app') + kpi('Items handled', HC.fmt(t.packages), 'packages, pickups, consolidations') + '</div>', 'c4')
            + card('Daily output', 'Packages and items handled per day', HC.columns(p.by_day.map(function (r) { return r.label; }), [{ name: 'Items handled', values: p.by_day.map(function (r) { return r.packages; }) }], { title: 'Items per day', shortLabel: function (l) { return l.slice(5); }, empty: 'No recorded activity yet' }), 'c8')
            + card('Active hours per day', 'Time staff were working in the app', HC.lines(p.by_day.map(function (r) { return r.label; }), [{ name: 'Active hours', values: p.by_day.map(function (r) { return r.hours; }) }], { area: true, unit: ' h', decimals: 1, shortLabel: function (l) { return l.slice(5); }, empty: 'No recorded activity yet' }), 'c6')
            + card('When the team works', 'Active hours by time of day', HC.hourStrip(p.by_hour), 'c6')
            + card('Leaderboard', 'Score = items per active hour against the target, capped at 100', rows.length ? lead : '<div class="hc-empty">No activity recorded for HR employees yet</div>', 'c12')
            + '</div>';
    }

    // ================================================================ EMPLOYEES
    var empFilter = { status: 'active' };
    function employees() {
        var L = M.lookups;
        var tools = '<div class="swl-ops-toolbar"><input class="form-control" id="emp_q" placeholder="Search name, number, job…" value="' + esc(empFilter.q || '') + '">'
            + OPS.select('emp_dept', opts(L.departments, 'All departments'), empFilter.department_id || '') + OPS.select('emp_branch', opts(L.branches, 'All branches'), empFilter.branch_id || '')
            + OPS.select('emp_pt', [['', 'Any pay type'], ['salary', 'Salaried'], ['hourly', 'Hourly'], ['daily', 'Daily']], empFilter.pay_type || '')
            + OPS.select('emp_status', [['active', 'Active'], ['suspended', 'Suspended'], ['exited', 'Exited'], ['all', 'All']], empFilter.status || 'active')
            + '<span style="flex:1"></span>' + (can('hr_employee_edit') ? '<button class="btn btn-secondary" id="emp_sync">Sync staff accounts</button><button class="btn btn-secondary" id="emp_import">Import CSV</button>' : '')
            + (can('salary_change') && can('salary_view_sensitive') ? '<button class="btn" id="emp_bulk">Bulk salary change</button>' : '') + '</div>';
        api('employees', empFilter).then(function (r) {
            var rows = r.rows;
            var payTotal = rows.reduce(function (s, e) { return s + (e.pay_type === 'salary' && e.salary_currency === 'GHS' ? Number(e.basic_salary || 0) : 0); }, 0);
            var h = tools + '<div class="hrm-kpis" style="margin-bottom:12px">' + kpi('Shown', rows.length, 'employees') + kpi('Hourly', rows.filter(function (e) { return e.pay_type === 'hourly'; }).length, 'paid by branch / office rates')
                + (rows[0] && rows[0].can_see_pay ? kpi('Monthly basic (GHS)', 'GHS ' + HC.fmt(pes(payTotal), 'short'), 'salaried staff shown') : '') + kpi('Missing pay details', rows.filter(function (e) { return (e.pay_method === 'bank' && !e.account_no) || (e.pay_method === 'momo' && !e.momo_no); }).length, '') + '</div>'
                + '<div class="hrm-card">' + OPS.table([
                    { label: 'Employee', render: function (e, i) { return person(e.name, (e.employee_no || '') + (e.email ? ' · ' + e.email : ''), e.user_id); } },
                    { label: 'Job', render: function (e) { return esc(e.job_title || '—') + '<div class="swl-ops-small swl-ops-muted">' + esc(e.department_name || 'No department') + '</div>'; } },
                    { label: 'Branch / office', render: function (e) { return esc(e.branch_name || '—') + (e.country_name ? '<div class="swl-ops-small swl-ops-muted">' + esc(e.country_name) + '</div>' : ''); } },
                    { label: 'Contract', render: function (e) { return nice(e.contract_type) + '<div class="swl-ops-small swl-ops-muted">' + nice(e.pay_type) + '</div>'; } },
                    { label: 'Pay', render: function (e) { return !e.can_see_pay ? '<span class="swl-ops-muted">Hidden</span>' : e.pay_type === 'hourly' ? (num(e.hourly_rate_display) > 0 ? money(e.hourly_rate_display, e.salary_currency) + '<span class="swl-ops-muted">/h</span>' : '<span class="swl-ops-muted">Branch rates</span>') : e.pay_type === 'daily' ? money(e.daily_rate_display, e.salary_currency) + '<span class="swl-ops-muted">/day</span>' : money(e.basic_salary_display, e.salary_currency); } },
                    { label: 'Paid by', render: function (e) { return nice(e.pay_method) + '<div class="swl-ops-small swl-ops-muted hrm-mono">' + esc(e.pay_method === 'momo' ? e.momo_no : e.account_no) + '</div>'; } },
                    { label: 'Status', render: function (e) { return chip(e.status); } },
                    { label: '', render: function (e) { return '<button class="btn btn-sm btn-secondary emp-open" data-id="' + e.user_id + '">Open</button>'; } }
                ], rows, 'No employees match. Use "Sync staff accounts" to bring existing staff into HR.') + '</div>';
            mount('employees', h);
        });
    }
    var reloadEmp = OPS.debounce(function () { employees(); }, 350);
    $(document).on('input', '#emp_q', function () { empFilter.q = this.value; reloadEmp(); });
    $(document).on('change', '#emp_dept,#emp_branch,#emp_pt,#emp_status', function () {
        empFilter = { q: $('#emp_q').val(), department_id: $('#emp_dept').val(), branch_id: $('#emp_branch').val(), pay_type: $('#emp_pt').val(), status: $('#emp_status').val() };
        employees();
    });
    $(document).on('click', '#emp_sync', function () { api('backfill', {}, true).then(function (r) { OPS.toast(r.added + ' staff accounts added to HR'); employees(); refreshMeta(); }); });
    $(document).on('click', '.emp-open', function () { openEmployee($(this).data('id')); });

    function openEmployee(id, tab, reveal) {
        api('employee', { user_id: id, reveal: reveal ? 1 : 0 }).then(function (r) {
            var e = r.employee, L = M.lookups, edit = can('hr_employee_edit');
            var tabs = [['overview', 'Overview'], ['employment', 'Employment'], ['personal', 'Personal'], ['pay', 'Pay & rates'], ['payment', 'Bank / MoMo'], ['documents', 'Documents'], ['history', 'History'], ['leave', 'Leave']];
            tab = tab || 'overview';
            var head = '<div class="d-flex justify-content-between align-items-center flex-wrap" style="gap:12px;margin-bottom:12px">' + person(e.name, (e.employee_no || '') + ' · ' + (e.job_title || 'No job title') + ' · ' + (e.branch_name || 'No branch'), e.user_id)
                + '<div class="btn-group">' + chip(e.status) + (can('salary_view_sensitive') && !reveal ? ' <button class="btn btn-sm btn-secondary emp-reveal" data-id="' + e.user_id + '">Show sensitive details</button>' : '') + '</div></div>'
                + '<div class="hrm-subtabs" role="tablist">' + tabs.map(function (t) { return '<button type="button" role="tab" data-sub="' + t[0] + '" aria-selected="' + (t[0] === tab ? 'true' : 'false') + '">' + t[1] + '</button>'; }).join('') + '</div>';
            var P = {};
            P.overview = '<div class="hrm-kpis">' + kpi('Hire date', esc(e.hire_date || '—'), e.contract_type ? nice(e.contract_type) : '') + kpi('Line manager', esc(e.manager_name || '—'), e.department_name || '')
                + kpi('Pay', e.can_see_pay ? (e.pay_type === 'hourly' ? (num(e.hourly_rate_display) > 0 ? money(e.hourly_rate_display, e.salary_currency) + '/h' : 'Branch rates') : e.pay_type === 'daily' ? money(e.daily_rate_display, e.salary_currency) + '/day' : money(e.basic_salary_display, e.salary_currency)) : 'Hidden', nice(e.pay_type) + ' · ' + (e.pay_group_name || 'default group'))
                + kpi('Tax residency', nice(e.residency), e.is_junior == 1 ? 'Junior staff (overtime tax)' : '') + '</div>'
                + '<div class="hrm-grid" style="margin-top:12px">' + card('Leave balances', String(new Date().getFullYear()), HC.hbars(r.leave.filter(function (b) { return b.eligible && b.annual > 0; }).map(function (b) { return { label: b.name, value: b.balance }; }), { unit: ' days', decimals: 1, multi: true }), 'c6')
                + card('Identity', '', '<ul class="swl-ops-list"><li>Ghana Card (TIN): <span class="hrm-mono">' + esc(e.ghana_card || '—') + '</span></li><li>SSNIT: <span class="hrm-mono">' + esc(e.ssnit_no || '—') + '</span></li><li>Tier 2 trustee: ' + esc(e.tier2_trustee || '—') + '</li><li>Role in the app: ' + esc(e.role_name || '') + ' (' + esc(e.username) + ')</li></ul>', 'c6')
                + (e.pending_changes.length ? card('Waiting for approval', '', '<ul class="swl-ops-list">' + e.pending_changes.map(function (c) { return '<li>' + chip('pending') + ' ' + esc(c.summary) + '</li>'; }).join('') + '</ul>', 'c12') : '') + '</div>';
            P.employment = !edit ? '<p class="swl-ops-muted">You can view but not edit employment details.</p>' : F.form('save_employee', 'empSaved', F.hidden('user_id', e.user_id)
                + F.input('employee_no', 'Employee number', e.employee_no) + F.input('job_title', 'Job title', e.job_title) + F.select('position_id', 'Position', opts(L.positions, '—', 'id', 'title'), e.position_id)
                + F.select('department_id', 'Department', opts(L.departments, '—'), e.department_id) + F.select('branch_id', 'Branch / office', opts(L.branches, '—'), e.branch_id)
                + F.select('line_manager_id', 'Line manager', opts(L.staff.filter(function (s) { return s.id !== e.user_id; }), '—'), e.line_manager_id)
                + F.select('contract_type', 'Contract', Object.keys(L.contract_types).map(function (k) { return [k, L.contract_types[k]]; }), e.contract_type) + F.date('hire_date', 'Hire date', e.hire_date)
                + F.date('probation_end', 'Probation ends', e.probation_end) + F.date('confirmation_date', 'Confirmed on', e.confirmation_date) + F.date('contract_end', 'Contract ends', e.contract_end)
                + F.input('grade', 'Grade', e.grade, '', 'col-md-3') + F.input('step', 'Step', e.step, '', 'col-md-3') + F.input('cost_centre', 'Cost centre', e.cost_centre, '', 'col-md-3') + F.input('work_location', 'Work location', e.work_location, '', 'col-md-3')
                + F.select('pay_group_id', 'Pay group', opts(L.pay_groups, 'Default'), e.pay_group_id) + F.select('residency', 'Tax residency', [['resident', 'Resident'], ['non_resident', 'Non-resident (flat rate)']], e.residency)
                + F.select('is_junior', 'Junior staff (overtime tax)', yes, e.is_junior) + F.select('ssnit_exempt', 'SSNIT exempt', yes, e.ssnit_exempt)
                + F.input('tier3_employee_bp', 'Tier 3 employee %', pes(e.tier3_employee_bp)) + F.input('tier3_employer_bp', 'Tier 3 employer %', pes(e.tier3_employer_bp))
                + F.select('status', 'Status', [['active', 'Active'], ['suspended', 'Suspended'], ['exited', 'Exited']], e.status) + F.date('exit_date', 'Exit date', e.exit_date) + F.input('exit_reason', 'Exit reason', e.exit_reason)
                + F.date('effective_date', 'Changes effective from', today()) + F.input('history_note', 'Note for the history', '', '', 'col-md-8') + F.check('acting', 'Job change is an acting role', false), 'Save employment');
            P.personal = !edit ? '' : F.form('save_employee', 'empSaved', F.hidden('user_id', e.user_id)
                + F.input('ghana_card', 'Ghana Card PIN (TIN)', '', 'placeholder="' + esc(e.ghana_card || 'GHA-000000000-0') + '"') + F.input('ssnit_no', 'SSNIT number', '', 'placeholder="' + esc(e.ssnit_no || '') + '"') + F.input('tier2_trustee', 'Tier 2 trustee', e.tier2_trustee)
                + F.date('date_of_birth', 'Date of birth', e.date_of_birth) + F.select('gender', 'Gender', [['', '—'], ['female', 'Female'], ['male', 'Male']], e.gender)
                + F.select('marital_status', 'Marital status', [['', '—'], ['single', 'Single'], ['married', 'Married'], ['divorced', 'Divorced'], ['widowed', 'Widowed']], e.marital_status)
                + F.input('dependants', 'Dependants', e.dependants, 'type="number" min="0"', 'col-md-3') + F.input('children', 'Children in school', e.children, 'type="number" min="0"', 'col-md-3')
                + F.input('aged_dependants', 'Aged dependants', e.aged_dependants, 'type="number" min="0"', 'col-md-3') + F.select('disabled', 'Disability relief', yes, e.disabled, 'col-md-3')
                + '<div class="col-md-12"><p class="hrm-section-title">Next of kin and emergency contact</p></div>'
                + F.input('nok_name', 'Next of kin', (e.next_of_kin || {}).name) + F.input('nok_relation', 'Relation', (e.next_of_kin || {}).relation) + F.input('nok_phone', 'Phone', (e.next_of_kin || {}).phone)
                + F.input('em_name', 'Emergency contact', (e.emergency_contact || {}).name) + F.input('em_relation', 'Relation', (e.emergency_contact || {}).relation) + F.input('em_phone', 'Phone', (e.emergency_contact || {}).phone)
                + F.area('beneficiaries_text', 'Beneficiaries (one per line: name, relation, share %)', (e.beneficiaries || []).map(function (b) { return [b.name, b.relation, b.share].join(', '); }).join('\n')), 'Save personal details', 'data-personal="1"')
                + '<p class="swl-ops-muted swl-ops-small" style="margin-top:8px">Ghana Card and SSNIT numbers are encrypted. Leave blank to keep the current value. Marital status, children and dependants drive the PAYE reliefs.</p>';
            var elRows = (e.elements || []).map(function (x) { return { name: x.name + ' (' + x.code + ')', kind: x.kind, amount: x.amount, from: x.effective_from, to: x.effective_to, id: x.id }; });
            P.pay = '<div class="hrm-grid"><div class="c6">' + card('Salary and rates', e.can_see_pay ? 'Changes go to a second person for approval' : 'Hidden', e.can_see_pay ? '<ul class="swl-ops-list"><li>Pay type: <b>' + nice(e.pay_type) + '</b> · currency ' + esc(e.salary_currency) + '</li><li>Basic: ' + money(e.basic_salary_display, e.salary_currency) + ' / month</li><li>Hourly: ' + money(e.hourly_rate_display, e.salary_currency) + ' · Daily: ' + money(e.daily_rate_display, e.salary_currency) + '</li></ul>'
                + (can('salary_change') ? '<hr>' + F.form('propose_salary', 'empSaved', F.hidden('user_id', e.user_id) + F.select('pay_type', 'Pay type', [['salary', 'Salaried (monthly)'], ['hourly', 'Hourly (branch / office rates)'], ['daily', 'Daily rated']], e.pay_type, 'col-md-6')
                    + F.select('salary_currency', 'Currency', [['GHS', 'GHS'], ['USD', 'USD (converted per run)']], e.salary_currency, 'col-md-6') + F.money('basic_salary', 'Monthly basic', e.basic_salary_display) + F.money('hourly_rate', 'Personal hourly rate', e.hourly_rate_display)
                    + F.money('daily_rate', 'Daily rate', e.daily_rate_display) + F.date('effective_date', 'Effective from', today(), 'col-md-6') + F.input('reason', 'Reason', '', '', 'col-md-6'), 'Propose change') : '') : '<p class="swl-ops-muted">You need permission to see salaries.</p>') + '</div>'
                + '<div class="c6">' + card('Recurring allowances and deductions', 'Applied every run while effective', OPS.table([{ label: 'Element', render: function (x) { return esc(x.name) + ' ' + OPS.chip(x.kind, x.kind === 'earning' ? 'ok' : 'warn'); } },
                    { label: 'Amount', render: function (x) { return x.amount === null ? 'Hidden' : mp(x.amount); } }, { label: 'From', key: 'from' },
                    { label: '', render: function (x) { return can('salary_change') ? '<button class="btn btn-sm btn-secondary el-end" data-id="' + x.id + '" data-u="' + e.user_id + '">End</button>' : ''; } }], elRows, 'None yet.')
                + (can('salary_change') ? '<hr>' + F.form('save_assignment', 'empSaved', F.hidden('user_id', e.user_id) + F.select('element_id', 'Element', (L.elements || []).filter(function (x) { return x.code !== 'BASIC'; }).map(function (x) { return [x.id, x.name + ' (' + x.kind + ')']; }), '', 'col-md-6')
                    + F.money('amount', 'Amount (GHS / month)', '', 'col-md-6') + F.input('pct', 'or % of basic', '', 'inputmode="decimal"', 'col-md-6') + F.date('effective_from', 'From', today().slice(0, 8) + '01', 'col-md-6'), 'Assign') : '')) + '</div>'
                + '<div class="c12">' + card('Branch hourly rate', 'Hourly staff are paid for approved hours at the rate of the branch / office they worked in', '<p class="swl-ops-muted">Assign rates in <b>Time & hourly rates</b>. A personal rate at a branch wins over the branch-wide rate.</p>') + '</div></div>';
            P.payment = card('Payment details', 'Changes need approval by a second person', '<ul class="swl-ops-list"><li>Method: <b>' + nice(e.pay_method) + '</b></li><li>Bank: ' + esc(e.bank_name || '—') + ' ' + esc(e.bank_branch || '') + ' · sort code ' + esc(e.bank_sort_code || '—') + '</li><li>Account: <span class="hrm-mono">' + esc(e.account_no || '—') + '</span> (' + esc(e.account_name || '') + ')</li><li>Mobile money: ' + esc((e.momo_provider || '').toUpperCase()) + ' <span class="hrm-mono">' + esc(e.momo_no || '—') + '</span></li></ul>'
                + (can('salary_change') ? '<hr>' + paymentForm(e.user_id, e) : ''));
            P.documents = card('Document vault', 'Contracts, IDs and certificates with expiry reminders', OPS.table([{ label: 'Document', render: function (x) { return '<b>' + esc(x.title) + '</b><div class="swl-ops-small swl-ops-muted">' + nice(x.doc_type) + '</div>'; } },
                { label: 'Expires', render: function (x) { return x.expiry_date ? (x.expiry_date < today() ? OPS.chip('Expired ' + x.expiry_date, 'bad') : esc(x.expiry_date)) : '—'; } },
                { label: '', render: function (x) { return (x.file_path ? '<a class="btn btn-sm btn-secondary" target="_blank" rel="noopener" href="' + URL + '?action=doc_download&id=' + x.id + '">Open</a> ' : '') + (edit ? '<button class="btn btn-sm btn-secondary doc-del" data-id="' + x.id + '" data-u="' + e.user_id + '">Remove</button>' : ''); } }], e.documents, 'No documents yet.')
                + (edit ? '<hr>' + F.form('save_document', 'empSaved', F.hidden('user_id', e.user_id) + F.input('title', 'Title', '') + F.select('doc_type', 'Type', [['contract', 'Contract'], ['id', 'ID / Ghana Card'], ['certificate', 'Certificate'], ['work_permit', 'Work permit'], ['medical', 'Medical'], ['other', 'Other']], 'contract')
                    + F.date('expiry_date', 'Expires', '') + OPS.field('f_file', 'File (PDF, image, Word)', '<input type="file" name="file" id="f_file" class="form-control" accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx">', 'col-md-8') + F.input('reminder_days', 'Remind days before', 30, 'type="number"'), 'Upload') : ''));
            P.history = card('Employment history', 'Promotions, transfers, salary and rate changes (effective-dated)', '<ul class="swl-ops-list">' + (e.history.length ? e.history.map(function (x) {
                var fmt = function (v) { try { var o = JSON.parse(v); if (o === null) { return ''; } return typeof o === 'object' ? Object.keys(o).map(function (k) { return nice(k) + ': ' + (/salary|rate/.test(k) && typeof o[k] === 'number' ? HC.fmt(o[k] / 100, 2) : o[k]); }).join(', ') : String(o); } catch (er) { return v || ''; } };
                return '<li><div class="d-flex justify-content-between flex-wrap" style="gap:8px"><span>' + OPS.chip(x.kind, 'info') + ' <b>' + esc(x.effective_date) + '</b> ' + esc(x.note || '') + '</span><span class="swl-ops-muted swl-ops-small">' + esc(x.by_name || '') + '</span></div>'
                    + (x.old_value !== null || x.new_value !== null ? '<div class="swl-ops-small swl-ops-muted">' + esc(fmt(x.old_value)) + ' → ' + esc(fmt(x.new_value)) + '</div>' : '') + '</li>';
            }).join('') : '<li class="swl-ops-muted">No history yet.</li>') + '</ul>');
            P.leave = card('Leave balances', '', OPS.table([{ key: 'name', label: 'Type' }, { label: 'Entitled', render: function (b) { return b.eligible ? HC.fmt(b.entitlement, 1) : '<span class="swl-ops-muted">Not eligible</span>'; } }, { label: 'Adjusted', render: function (b) { return HC.fmt(b.adjustments, 1); } },
                { label: 'Taken', render: function (b) { return HC.fmt(b.taken, 1); } }, { label: 'Pending', render: function (b) { return HC.fmt(b.pending, 1); } }, { label: 'Balance', render: function (b) { return '<b>' + HC.fmt(b.balance, 1) + '</b>'; } }], r.leave)
                + (can('leave_approve') ? '<hr>' + F.form('leave_adjust', 'empSaved', F.hidden('user_id', e.user_id) + F.select('leave_type_id', 'Leave type', (L.leave_types || []).map(function (t) { return [t.id, t.name]; }), '') + F.input('days', 'Days (+ or -)', '', 'inputmode="decimal"')
                    + F.input('leave_year', 'Year', new Date().getFullYear(), 'type="number"') + F.input('reason', 'Reason (carry forward, opening balance…)', '', '', 'col-md-12'), 'Adjust balance') : ''));
            openDialog(e.name, head + Object.keys(P).map(function (k) { return '<div data-subpane="' + k + '"' + (k === tab ? '' : ' hidden') + '>' + P[k] + '</div>'; }).join(''), true);
            after.empSaved = function () { openEmployee(id, $('#hrm_dialog [data-sub][aria-selected=true]').data('sub'), reveal); loaded.employees = false; };
        });
    }
    function paymentForm(uid, e) {
        e = e || {};
        return F.form('propose_payment', 'empSaved', F.hidden('user_id', uid) + F.select('pay_method', 'Method', [['bank', 'Bank transfer'], ['momo', 'Mobile money'], ['cash', 'Cash']], e.pay_method || 'bank')
            + F.input('bank_name', 'Bank', e.bank_name) + F.input('bank_branch', 'Bank branch', e.bank_branch) + F.input('bank_sort_code', 'Sort code', e.bank_sort_code) + F.input('account_no', 'Account number', '', 'inputmode="numeric" autocomplete="off"')
            + F.input('account_name', 'Account name', e.account_name) + F.select('momo_provider', 'MoMo provider', [['', '—'], ['mtn', 'MTN MoMo'], ['telecel', 'Telecel Cash'], ['at', 'AT Money']], e.momo_provider)
            + F.input('momo_no', 'Wallet number', '', 'inputmode="tel" autocomplete="off"'), 'Submit for approval');
    }
    $(document).on('click', '#hrm_dialog [data-sub]', function () {
        var k = $(this).data('sub');
        $('#hrm_dialog [data-sub]').attr('aria-selected', function () { return $(this).data('sub') === k ? 'true' : 'false'; });
        $('#hrm_dialog [data-subpane]').each(function () { this.hidden = $(this).data('subpane') !== k; });
    });
    $(document).on('click', '.emp-reveal', function () { openEmployee($(this).data('id'), $('#hrm_dialog [data-sub][aria-selected=true]').data('sub'), true); });
    $(document).on('click', '.el-end', function () { var u = $(this).data('u'); OPS.confirm('End this recurring item from today?').then(function () { api('end_assignment', { id: $(this).data('id') }, true).then(function (r) { OPS.result(r) && openEmployee(u, 'pay'); }); }.bind(this)); });
    $(document).on('click', '.doc-del', function () { var u = $(this).data('u'), id = $(this).data('id'); OPS.confirm('Remove this document?').then(function () { api('delete_document', { id: id }, true).then(function (r) { OPS.result(r) && openEmployee(u, 'documents'); }); }); });
    // personal form: pack next of kin / emergency / beneficiaries into JSON fields
    $(document).on('submit', 'form[data-personal]', function () {
        var $f = $(this), v = function (n) { return $f.find('[name=' + n + ']').val(); };
        $f.find('.hrm-json').remove();
        var ben = String(v('beneficiaries_text') || '').split('\n').map(function (l) { var p = l.split(','); return p[0] && p[0].trim() ? { name: p[0].trim(), relation: (p[1] || '').trim(), share: (p[2] || '').trim() } : null; }).filter(Boolean);
        $f.append('<input type="hidden" class="hrm-json" name="next_of_kin" value="' + esc(JSON.stringify({ name: v('nok_name'), relation: v('nok_relation'), phone: v('nok_phone') })) + '">'
            + '<input type="hidden" class="hrm-json" name="emergency_contact" value="' + esc(JSON.stringify({ name: v('em_name'), relation: v('em_relation'), phone: v('em_phone') })) + '">'
            + '<input type="hidden" class="hrm-json" name="beneficiaries" value="' + esc(JSON.stringify(ben)) + '">');
    });

    // ---------------- bulk salary
    $(document).on('click', '#emp_bulk', function () {
        var L = M.lookups;
        openDialog('Bulk salary change', '<p class="swl-ops-muted">Choose who, then how. Preview first; on submit every change goes to a second person for approval (one batch).</p>'
            + '<form id="bulk_form"><div class="row">' + F.select('department_id', 'Department', opts(L.departments, 'All'), '') + F.select('branch_id', 'Branch / office', opts(L.branches, 'All'), '')
            + F.select('pay_group_id', 'Pay group', opts(L.pay_groups, 'All'), '') + F.select('pay_type', 'Pay type', [['', 'All'], ['salary', 'Salaried'], ['hourly', 'Hourly'], ['daily', 'Daily']], '')
            + F.input('grade', 'Grade', '') + F.select('target', 'Change', [['basic_salary', 'Monthly basic'], ['hourly_rate', 'Personal hourly rate'], ['daily_rate', 'Daily rate']], 'basic_salary')
            + F.select('mode', 'How', [['pct', 'Increase by %'], ['amount', 'Add a fixed amount'], ['set', 'Set to an amount']], 'pct') + F.input('value', 'Value', '10', 'inputmode="decimal"')
            + F.input('round_to', 'Round to nearest (GHS, optional)', '', 'inputmode="decimal" placeholder="e.g. 5"') + F.date('effective_date', 'Effective from', today()) + F.input('reason', 'Reason', 'Annual increment', '', 'col-md-8')
            + '</div><div class="btn-group"><button type="button" class="btn btn-secondary" id="bulk_preview">Preview</button><button type="button" class="btn" id="bulk_go" disabled>Submit for approval</button></div></form><div id="bulk_out" style="margin-top:14px"></div>', true);
    });
    $(document).on('click', '#bulk_preview,#bulk_go', function () {
        var go = this.id === 'bulk_go', data = {};
        $('#bulk_form').serializeArray().forEach(function (x) { data[x.name] = x.value; });
        api(go ? 'bulk_salary' : 'bulk_salary_preview', data, true).then(function (r) {
            if (!r.ok) { OPS.toast(r.error, 'error'); return; }
            if (go) { OPS.toast(r.message); closeDialog(); loaded.approvals = false; employees(); return; }
            $('#bulk_go').prop('disabled', !r.count);
            $('#bulk_out').html('<div class="hrm-kpis">' + kpi('Employees', r.count, '') + kpi('Total before', 'GHS ' + HC.fmt(num(r.total_old), 2), 'per month') + kpi('Total after', 'GHS ' + HC.fmt(num(r.total_new), 2), 'per month')
                + kpi('Monthly impact', 'GHS ' + HC.fmt(num(r.monthly_impact), 2), 'before employer SSNIT', '', true) + '</div>' + OPS.table([{ label: 'Employee', render: function (x) { return esc(x.name) + ' <span class="swl-ops-muted">' + esc(x.employee_no || '') + '</span>'; } },
                    { key: 'department', label: 'Department' }, { key: 'branch', label: 'Branch' }, { label: 'Current', render: function (x) { return money(x.old, x.currency); } }, { label: 'New', render: function (x) { return '<b>' + money(x.new, x.currency) + '</b>'; } },
                    { label: 'Change', render: function (x) { return money(x.diff, x.currency); } }], r.rows, 'Nobody matches these filters.'));
        });
    });

    // ---------------- import
    $(document).on('click', '#emp_import', function () {
        openDialog('Import / update HR data', '<p>1. <a href="' + URL + '?action=import_template">Download the template</a> (pre-filled with current staff). 2. Fill it in and save as CSV. 3. Check it, then import. '
            + 'Rows are matched by employee number or e-mail. Salary columns become approval requests.</p><form id="imp_form"><div class="row">' + OPS.field('imp_file', 'CSV file', '<input type="file" id="imp_file" name="file" accept=".csv" class="form-control">', 'col-md-8') + '</div>'
            + '<div class="btn-group"><button type="button" class="btn btn-secondary" data-imp="0">Check file</button><button type="button" class="btn" data-imp="1">Import valid rows</button></div></form><div id="imp_out" style="margin-top:12px"></div>', true);
    });
    $(document).on('click', '[data-imp]', function () {
        var f = $('#imp_file')[0].files[0];
        if (!f) { OPS.toast('Choose a CSV file', 'error'); return; }
        var fd = new FormData();
        fd.append('file', f);
        fd.append('action', 'import');
        if ($(this).data('imp') === 1) { fd.append('commit', '1'); }
        $.ajax({ url: URL + '?action=import', type: 'POST', data: fd, processData: false, contentType: false, dataType: 'json' }).then(function (r) {
            $('#imp_out').html('<div class="swl-ops-banner ' + (r.valid === r.total ? 'is-info' : '') + '">' + r.valid + ' of ' + r.total + ' rows are valid' + (r.saved ? ' · ' + r.saved + ' saved' : '') + '.</div>'
                + OPS.table([{ key: 'line', label: 'Line' }, { key: 'employee', label: 'Employee' }, { label: 'Result', render: function (x) { return x.ok ? OPS.chip('OK', 'ok') + ' <span class="swl-ops-muted swl-ops-small">' + esc(x.fields.join(', ')) + '</span>' : OPS.chip('Error', 'bad') + ' ' + esc(x.errors.join('; ')); } }], r.rows));
            if (r.saved) { loaded.employees = false; }
        }, OPS.failed);
    });

    // ================================================================ LEAVE
    var leaveView = 'requests', calMonth = null;
    function leave() {
        var hr = can(['leave_approve', 'hr_view']);
        var seg = '<div class="swl-ops-toolbar"><div class="hrm-subtabs" style="margin:0">' + [['requests', hr ? 'Requests' : 'My team'], ['calendar', 'Calendar']].concat(hr ? [['balances', 'Balances & liability']] : []).map(function (t) {
            return '<button type="button" data-lv="' + t[0] + '" aria-selected="' + (t[0] === leaveView ? 'true' : 'false') + '">' + t[1] + '</button>';
        }).join('') + '</div></div>';
        if (leaveView === 'calendar') { return leaveCalendar(seg); }
        if (leaveView === 'balances') { return leaveBalancesView(seg); }
        api('leave_requests', { scope: hr ? 'all' : 'team' }).then(function (r) {
            var pend = r.rows.filter(function (x) { return x.status.indexOf('pending') === 0; });
            var h = seg + '<div class="hrm-grid"><div class="c8">' + card('Waiting for a decision', pend.length + ' requests', OPS.table(reqCols(true), pend, 'Nothing to approve.')) + '</div><div class="c4">'
                + card('Leave in the last year', 'Approved days by type', HC.donut(aggregate(r.rows.filter(function (x) { return x.status === 'approved'; }), 'type_name', 'days'), { centerLabel: 'days', decimals: 1 })) + '</div>'
                + '<div class="c12">' + card('All requests', '', OPS.table(reqCols(false), r.rows.slice(0, 200), 'No leave requests yet.')) + '</div>'
                + (can('leave_approve') ? '<div class="c12">' + card('Record leave for an employee', 'Goes straight into the approval route', F.form('leave_apply', 'leaveSaved', F.select('user_id', 'Employee', opts(M.lookups.staff, null), '')
                    + F.select('leave_type_id', 'Leave type', (M.lookups.leave_types || []).map(function (t) { return [t.id, t.name]; }), '') + F.date('start_date', 'From', today()) + F.date('end_date', 'To', today()) + F.input('reason', 'Reason', '', '', 'col-md-8'), 'Submit')) + '</div>' : '')
                + '</div>';
            mount('leave', h);
        });
    }
    function aggregate(rows, key, val) { var m = {}; rows.forEach(function (r) { m[r[key]] = (m[r[key]] || 0) + Number(r[val] || 0); }); return Object.keys(m).map(function (k) { return { label: k, value: m[k] }; }).sort(function (a, b) { return b.value - a.value; }); }
    function reqCols(actions) {
        return [{ label: 'Employee', render: function (x) { return person(x.name, x.department_name, x.user_id); } }, { label: 'Leave', render: function (x) { return esc(x.type_name) + (x.paid == 0 ? ' ' + OPS.chip('unpaid', 'warn') : ''); } },
            { label: 'Dates', render: function (x) { return esc(x.start_date) + ' → ' + esc(x.end_date) + '<div class="swl-ops-small swl-ops-muted">' + HC.fmt(x.days, 1) + ' working days</div>'; } },
            { label: 'Reason', render: function (x) { return esc(x.reason || '—') + (x.comment ? '<div class="swl-ops-small swl-ops-muted">' + esc(x.comment) + '</div>' : ''); } },
            { label: 'Status', render: function (x) { return chip(x.status); } },
            { label: '', render: function (x) { return actions && x.status.indexOf('pending') === 0 && Number(x.user_id) !== Number(M.me) ? '<div class="btn-group"><button class="btn btn-sm lv-dec" data-d="approve" data-id="' + x.id + '">Approve</button><button class="btn btn-sm btn-secondary lv-dec" data-d="reject" data-id="' + x.id + '">Reject</button></div>' : ''; } }];
    }
    $(document).on('click', '[data-lv]', function () { leaveView = $(this).data('lv'); leave(); });
    $(document).on('click', '.lv-dec', function () {
        var d = $(this).data('d'), id = $(this).data('id');
        var c = d === 'reject' ? window.prompt('Reason for rejecting (shown to the employee):', '') : '';
        if (c === null) { return; }
        api('leave_decide', { id: id, decision: d, comment: c }, true).then(function (r) { OPS.result(r, r.message) && (leave(), loaded.my = false); });
    });
    after.leaveSaved = function () { leave(); loaded.my = false; };
    function leaveCalendar(seg) {
        calMonth = calMonth || today().slice(0, 7);
        api('leave_calendar', { month: calMonth }).then(function (r) {
            var first = new Date(calMonth + '-01T12:00:00'), dim = new Date(first.getFullYear(), first.getMonth() + 1, 0).getDate(), lead = (first.getDay() + 6) % 7;
            var hol = {}; r.holidays.forEach(function (x) { hol[x.holiday_date] = x.name; });
            var people = {}, pi = 0;
            var cells = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'].map(function (d) { return '<div class="hrm-cal__h">' + d + '</div>'; }).join('');
            for (var i = 0; i < lead; i++) { cells += '<div></div>'; }
            for (var day = 1; day <= dim; day++) {
                var iso = calMonth + '-' + String(day).padStart(2, '0'), dow = (lead + day - 1) % 7;
                var ev = r.rows.filter(function (x) { return x.start_date <= iso && x.end_date >= iso; });
                cells += '<div class="hrm-cal__d' + (dow >= 5 ? ' is-off' : '') + (hol[iso] ? ' is-hol' : '') + (iso === today() ? ' is-today' : '') + '"><div class="hrm-cal__n"><span>' + day + '</span>' + (ev.length ? '<span class="swl-ops-muted">' + ev.length + '</span>' : '') + '</div>'
                    + (hol[iso] ? '<span class="swl-ops-small" style="color:var(--amber-ink)">' + esc(hol[iso]) + '</span>' : '')
                    + ev.slice(0, 3).map(function (x) { if (people[x.user_id] === undefined) { people[x.user_id] = pi++; } return '<span class="hrm-cal__e" style="background:' + HC.color(people[x.user_id]) + '" title="' + esc(x.name + ' — ' + x.type_name) + '">' + esc(x.name.split(' ')[0]) + '</span>'; }).join('')
                    + (ev.length > 3 ? '<span class="swl-ops-small swl-ops-muted">+' + (ev.length - 3) + ' more</span>' : '') + '</div>';
            }
            var prev = new Date(first.getFullYear(), first.getMonth() - 1, 15).toISOString().slice(0, 7), next = new Date(first.getFullYear(), first.getMonth() + 1, 15).toISOString().slice(0, 7);
            mount('leave', seg + card(first.toLocaleDateString(undefined, { month: 'long', year: 'numeric' }), 'Approved leave and public holidays', '<div class="hrm-cal">' + cells + '</div>',
                '', '<div class="btn-group"><button class="btn btn-sm btn-secondary" data-cal="' + prev + '">‹ Previous</button><button class="btn btn-sm btn-secondary" data-cal="' + next + '">Next ›</button></div>'));
        });
    }
    $(document).on('click', '[data-cal]', function () { calMonth = $(this).data('cal'); leave(); });
    function leaveBalancesView(seg) {
        var uid = $('#lvb_user').val() || (M.lookups.staff[0] || {}).id;
        mount('leave', seg + '<div class="hrm-grid"><div class="c6">' + card('Balance for', '', '<div class="swl-ops-toolbar">' + OPS.select('lvb_user', opts(M.lookups.staff, null), uid) + '</div><div id="lvb_out"><p class="swl-ops-muted">Loading…</p></div>') + '</div>'
            + '<div class="c6">' + card('Leave liability', 'Unused annual leave valued at the daily basic rate', '<p class="swl-ops-muted">Download the full liability report:</p><div class="btn-group">' + ['csv', 'xlsx', 'pdf'].map(function (f) { return '<a class="btn btn-sm btn-secondary" href="' + URL + '?action=export&kind=leave_liability&format=' + f + '">' + f.toUpperCase() + '</a>'; }).join('') + '</div>') + '</div></div>');
        if (uid) { lvb(uid); }
    }
    function lvb(uid) {
        api('leave_balances', { user_id: uid }).then(function (r) {
            $('#lvb_out').html(HC.hbars(r.rows.filter(function (b) { return b.eligible && b.annual > 0; }).map(function (b) { return { label: b.name + ' (' + HC.fmt(b.taken, 1) + ' taken)', value: b.balance }; }), { unit: ' days left', decimals: 1, multi: true }));
            bindCharts($('#lvb_out')[0]);
        });
    }
    $(document).on('change', '#lvb_user', function () { lvb(this.value); });

    // ================================================================ TIME & HOURLY RATES
    var tsFilter = {};
    function time() {
        var L = M.lookups;
        tsFilter.from = tsFilter.from || today().slice(0, 8) + '01';
        tsFilter.to = tsFilter.to || today();
        $.when(api('rates'), api('timesheets', tsFilter)).then(function (a, b) {
            var rates = a.rows || a[0] && a[0].rows, ts = b.rows || b[0] && b[0].rows;
            rates = rates || [];
            ts = ts || [];
            var byBranch = aggregate(ts.filter(function (t) { return t.status === 'approved'; }).map(function (t) { return { b: t.branch_name || 'No branch', h: (Number(t.hours) + Number(t.overtime_hours)) / 100 }; }), 'b', 'h');
            var h = '<div class="hrm-grid"><div class="c8">' + card('Hourly rates by branch / office', 'When a staff member works at a branch, their approved hours are paid at that branch\'s rate (USD rates are converted on each run)',
                OPS.table([{ label: 'Branch / office', render: function (x) { return '<b>' + esc(x.branch_name) + '</b> <span class="swl-ops-muted">' + esc(x.branch_code) + '</span><div class="swl-ops-small swl-ops-muted">' + esc(x.country_name || '') + '</div>'; } },
                    { label: 'Applies to', render: function (x) { return esc(x.staff_name) + (x.job_title ? '<div class="swl-ops-small swl-ops-muted">' + esc(x.job_title) + '</div>' : ''); } },
                    { label: 'Rate', render: function (x) { return '<b>' + mp(x.hourly_rate, x.currency) + '</b>/h'; } },
                    { label: 'Overtime', render: function (x) { return HC.fmt(x.overtime_multiplier_bp / 10000, 2) + '×'; } },
                    { label: 'Effective', render: function (x) { return esc(x.effective_from) + ' → ' + esc(x.effective_to || 'open'); } },
                    { label: '', render: function (x) { return x.active == 1 ? OPS.chip('active', 'ok') : OPS.chip('off', 'info'); } }], rates, 'No branch rates yet. Add one below.')) + '</div>'
                + '<div class="c4">' + card('Hours by branch', esc(tsFilter.from) + ' to ' + esc(tsFilter.to), HC.donut(byBranch, { centerLabel: 'hours', decimals: 1 })) + '</div>'
                + (can('timesheet_approve') ? '<div class="c12">' + card('Assign an hourly rate', 'Leave "Staff member" on "Everyone at the branch" for a branch-wide rate; pick a person for a personal rate (it also gives them access to that branch)',
                    F.form('save_branch_rate', 'timeSaved', F.select('branch_id', 'Branch / office', opts(L.branches, null).map(function (o) { var b = (L.branches || []).filter(function (x) { return String(x.id) === String(o[0]); })[0]; return [o[0], o[1] + (b && b.country ? ' · ' + b.country : '')]; }), '')
                        + F.select('user_id', 'Staff member', [[0, 'Everyone at the branch']].concat((L.staff || []).map(function (s) { return [s.id, s.name]; })), 0) + F.input('job_title', 'Only for job title (optional)', '')
                        + F.money('hourly_rate', 'Rate per hour', '', 'col-md-3') + F.select('currency', 'Currency', [['GHS', 'GHS'], ['USD', 'USD']], 'GHS', 'col-md-3') + F.input('overtime_multiplier', 'Overtime ×', '1.5', 'inputmode="decimal"', 'col-md-3')
                        + F.date('effective_from', 'Effective from', today(), 'col-md-3') + F.input('note', 'Note', '', '', 'col-md-12'), 'Save rate')) + '</div>' : '')
                + '<div class="c12">' + card('Timesheets', 'Clock-in / clock-out from Staff & Branches flows in automatically; manual hours need approval',
                    '<div class="swl-ops-toolbar"><input type="date" class="form-control" id="ts_from" value="' + esc(tsFilter.from) + '"><input type="date" class="form-control" id="ts_to" value="' + esc(tsFilter.to) + '">'
                    + OPS.select('ts_branch', opts(L.branches, 'All branches'), tsFilter.branch_id || '') + OPS.select('ts_status', [['', 'Any status'], ['pending', 'Pending'], ['approved', 'Approved'], ['rejected', 'Rejected']], tsFilter.status || '')
                    + '<span style="flex:1"></span>' + (can('timesheet_approve') ? '<button class="btn btn-sm" data-tsd="approve">Approve selected</button><button class="btn btn-sm btn-secondary" data-tsd="reject">Reject selected</button>' : '') + '</div>'
                    + OPS.table([{ label: '', render: function (t) { return t.status === 'pending' ? '<input type="checkbox" class="ts-sel" value="' + t.id + '" aria-label="Select">' : ''; } },
                        { label: 'Date', key: 'work_date' }, { label: 'Staff', render: function (t) { return esc(t.name); } }, { label: 'Branch', render: function (t) { return esc(t.branch_name || '—'); } },
                        { label: 'Hours', render: function (t) { return HC.fmt(t.hours / 100, 2); } }, { label: 'Overtime', render: function (t) { return HC.fmt(t.overtime_hours / 100, 2); } },
                        { label: 'Source', render: function (t) { return nice(t.source); } }, { label: 'Status', render: function (t) { return chip(t.status); } }], ts.slice(0, 60), 'No hours in this range.')
                    + (ts.length > 60 ? '<p class="swl-ops-muted swl-ops-small">Showing 60 of ' + ts.length + ' entries. Narrow the dates, branch or status to see the rest (pending entries: choose "Pending").</p>' : '')
                    + (can('timesheet_approve') ? '<hr>' + F.form('save_timesheet', 'timeSaved', F.select('user_id', 'Staff', opts(L.staff, null), '') + F.select('branch_id', 'Branch / office', opts(L.branches, '—'), '') + F.date('work_date', 'Date', today())
                        + F.input('hours', 'Hours', '8', 'inputmode="decimal"', 'col-md-3') + F.input('overtime_hours', 'Overtime hours', '0', 'inputmode="decimal"', 'col-md-3') + F.input('note', 'Note', '', '', 'col-md-6'), 'Add hours') : '')) + '</div></div>';
            mount('time', h);
        });
    }
    after.timeSaved = function () { time(); };
    $(document).on('change', '#ts_from,#ts_to,#ts_branch,#ts_status', function () { tsFilter = { from: $('#ts_from').val(), to: $('#ts_to').val(), branch_id: $('#ts_branch').val(), status: $('#ts_status').val() }; time(); });
    $(document).on('click', '[data-tsd]', function () {
        var ids = $('.ts-sel:checked').map(function () { return this.value; }).get();
        if (!ids.length) { OPS.toast('Tick the timesheets first', 'error'); return; }
        api('decide_timesheets', { ids: ids, decision: $(this).data('tsd') }, true).then(function (r) { OPS.result(r, r.message) && time(); });
    });

    // ================================================================ PAYROLL
    var openRun = null;
    function payroll() {
        if (openRun) { return runDetail(openRun); }
        api('runs').then(function (r) {
            var L = M.lookups;
            var h = '<div class="hrm-grid">' + (can('payroll_prepare') ? '<div class="c12">' + card('Start a payroll run', 'Computes every employee in the pay group with the tax bands and SSNIT rates effective for that month',
                F.form('run_create', 'runCreated', F.input('period', 'Month', M.period, 'type="month"', 'col-md-3') + F.select('pay_group_id', 'Pay group', opts(L.pay_groups, 'All employees'), '', 'col-md-3')
                    + F.input('fx_usd', 'USD rate (GHS per USD 1)', M.usd_rate, 'inputmode="decimal"', 'col-md-3') + F.input('notes', 'Notes', '', '', 'col-md-3'), 'Create and compute')) + '</div>' : '')
                + '<div class="c12">' + card('Payroll runs', 'Draft → approved by a different person → locked', OPS.table([
                    { label: 'Run', render: function (x) { return '<b>' + esc(x.period) + '</b> <span class="swl-ops-muted hrm-mono">' + esc(x.ref) + '</span><div class="swl-ops-small swl-ops-muted">' + esc(x.pay_group_name || 'All employees') + '</div>'; } },
                    { label: 'People', render: function (x) { return HC.fmt(x.headcount) + (x.flagged > 0 ? ' ' + OPS.chip(x.flagged + ' flagged', 'bad') : ''); } },
                    { label: 'Gross', render: function (x) { return mp(x.total_gross); } }, { label: 'Net', render: function (x) { return mp(x.total_net); } }, { label: 'Tax', render: function (x) { return mp(x.total_paye); } },
                    { label: 'Prepared / approved', render: function (x) { return esc(x.prepared_name || '') + '<div class="swl-ops-small swl-ops-muted">' + esc(x.approved_name || '—') + '</div>'; } },
                    { label: 'Status', render: function (x) { return chip(x.status === 'locked' ? 'completed' : x.status) .replace('completed', 'locked'); } },
                    { label: '', render: function (x) { return '<button class="btn btn-sm btn-secondary run-open" data-id="' + x.id + '">Open</button>'; } }], r.rows, 'No runs yet.')) + '</div></div>';
            mount('payroll', h);
        });
    }
    after.runCreated = function (r) { openRun = r.id; payroll(); loaded.dashboard = false; };
    $(document).on('click', '.run-open', function () { openRun = $(this).data('id'); payroll(); });
    $(document).on('click', '#run_back', function () { openRun = null; payroll(); });

    function runDetail(id) {
        api('run', { id: id }).then(function (r) {
            var run = r.run, st = run.status, draft = st === 'draft' || st === 'rejected', L = M.lookups;
            var steps = ['draft', 'approved', 'locked'].map(function (s, i) { var idx = ['draft', 'approved', 'locked'].indexOf(st === 'rejected' ? 'draft' : st); return '<span class="' + (i < idx ? 'is-done' : i === idx ? 'is-now' : '') + '">' + (i + 1) + '. ' + ['Computed', 'Approved', 'Locked'][i] + '</span>'; }).join('<span>›</span>');
            var dl = function (kind, label) { return '<div class="btn-group"><span class="swl-ops-small" style="min-width:150px">' + esc(label) + '</span>' + ['csv', 'xlsx', 'pdf'].map(function (f) { return '<a class="btn btn-sm btn-secondary" href="' + URL + '?action=export&kind=' + kind + '&run_id=' + run.id + '&format=' + f + '">' + f.toUpperCase() + '</a>'; }).join('') + '</div>'; };
            var acts = '';
            if (draft && can('payroll_prepare')) { acts += '<button class="btn btn-secondary run-act" data-a="run_compute">Recompute</button>'; }
            if (st === 'draft' && r.can_approve) { acts += '<button class="btn run-act" data-a="approve">Approve</button><button class="btn btn-secondary run-act" data-a="reject">Reject</button>'; }
            if (st === 'draft' && r.mine && can('payroll_approve')) { acts += '<span class="swl-ops-muted swl-ops-small">You prepared this run, so someone else must approve it.</span>'; }
            if (st === 'approved' && can('payroll_lock')) { acts += '<button class="btn run-act" data-a="run_lock">Lock run</button>'; }
            if (st === 'locked' && can('payroll_lock')) { acts += '<button class="btn run-act" data-a="email_payslips">E-mail payslips</button>'; }
            if (st !== 'reversed' && can('payroll_lock')) { acts += '<button class="btn btn-secondary run-act" data-a="run_reverse">Reverse…</button>'; }
            var flaggedN = r.variance.filter(function (v) { return v.reasons.length; }).length;
            var h = '<div class="d-flex justify-content-between align-items-center flex-wrap" style="gap:10px"><div><button class="btn btn-sm btn-secondary" id="run_back">‹ All runs</button> <b style="font-size:17px;margin-left:8px">Payroll ' + esc(run.period) + '</b> <span class="hrm-mono swl-ops-muted">' + esc(run.ref) + '</span></div><div class="hrm-steps">' + steps + '</div></div>'
                + (run.decision_note ? '<div class="swl-ops-banner' + (st === 'rejected' ? ' is-danger' : ' is-info') + '">' + esc(st === 'rejected' ? 'Rejected: ' : 'Approver note: ') + esc(run.decision_note) + '</div>' : '')
                + (st === 'reversed' ? '<div class="swl-ops-banner is-danger">Reversed: ' + esc(run.reversal_reason || '') + '</div>' : '')
                + '<div class="hrm-kpis">' + kpi('Employees', HC.fmt(run.headcount), run.flagged > 0 ? run.flagged + ' with critical flags' : 'no critical flags', '', true) + kpi('Gross pay', mp(run.total_gross), '') + kpi('Net pay', mp(run.total_net), 'to bank / MoMo / cash')
                    + kpi('Tax (PAYE + special)', mp(run.total_paye), 'due to GRA by the 15th') + kpi('SSNIT 18.5%', mp(run.total_ssnit), 'Tier 1 + Tier 2') + kpi('Employer cost', mp(run.total_employer), 'USD rate ' + HC.fmt(pes(run.fx_usd), 2)) + '</div>'
                + '<div class="hrm-grid"><div class="c7">' + card('Where the money goes', '', HC.donut([{ label: 'Net pay', value: pes(run.total_net) }, { label: 'Tax', value: pes(run.total_paye) },
                    { label: 'Employee SSNIT & other deductions', value: Math.max(0, pes(run.total_gross) - pes(run.total_net) - pes(run.total_paye)) }, { label: 'Employer contributions', value: Math.max(0, pes(run.total_employer) - pes(run.total_gross)) }], { center: HC.fmt(pes(run.total_employer), 'short'), centerLabel: 'GHS total cost', decimals: 2 }))
                + '</div><div class="c5">' + card('Actions', '', '<div class="btn-group">' + (acts || '<span class="swl-ops-muted">Nothing to do at this stage.</span>') + '</div>'
                    + '<p class="hrm-section-title">Downloads</p>' + dl('register', 'Payroll register') + dl('variance', 'Variance report') + dl('summary', 'Summary by department')
                    + (st === 'locked' ? dl('bank', 'Bank file (GhIPSS)') + dl('momo', 'MoMo payout') : '<p class="swl-ops-muted swl-ops-small">Bank and MoMo files are available after locking.</p>')
                    + dl('paye', 'GRA PAYE return') + dl('ssnit', 'SSNIT contributions') + dl('tier2', 'Tier 2 / Tier 3') + dl('deductions', 'Deductions remittance') + dl('gl', 'GL journal')) + '</div>'
                + '<div class="c12">' + card('Variance check', flaggedN + ' of ' + r.variance.length + ' need a look (vs last locked month)', OPS.table([{ label: 'Employee', render: function (v) { return esc(v.name) + ' <span class="swl-ops-muted">' + esc(v.employee_no) + '</span>'; } },
                    { label: 'Net', render: function (v) { return money(v.net); } }, { label: 'Last month', render: function (v) { return v.prev_net === null ? '—' : money(v.prev_net); } },
                    { label: 'Change', render: function (v) { return v.change_pct === null ? '—' : '<span style="color:' + (v.change_pct >= 0 ? 'var(--green-ink)' : 'var(--red-ink)') + '">' + (v.change_pct >= 0 ? '▲ ' : '▼ ') + Math.abs(v.change_pct) + '%</span>'; } },
                    { label: 'Flags', render: function (v) { return flags(v.reasons); } }], r.variance.filter(function (v) { return v.reasons.length; }), 'No variances or flags — everything looks consistent.')) + '</div>'
                + '<div class="c12">' + card('Payslips', '', OPS.table([{ label: 'Employee', render: function (s) { return esc(s.employee_name) + '<div class="swl-ops-small swl-ops-muted">' + esc(s.employee_no || '') + ' · ' + esc(s.department_name || '') + '</div>'; } },
                    { label: 'Pay', render: function (s) { return nice(s.pay_type) + (Number(s.hours) ? '<div class="swl-ops-small swl-ops-muted">' + HC.fmt(s.hours / 100, 1) + ' h' + (Number(s.overtime_hours) ? ' + ' + HC.fmt(s.overtime_hours / 100, 1) + ' OT' : '') + '</div>' : ''); } },
                    { label: 'Gross', render: function (s) { return mp(s.gross); } }, { label: 'SSNIT', render: function (s) { return mp(s.ssnit_employee); } }, { label: 'PAYE', render: function (s) { return mp(Number(s.paye) + Number(s.overtime_tax) + Number(s.bonus_tax)); } },
                    { label: 'Other', render: function (s) { return mp(s.other_deductions); } }, { label: 'Net', render: function (s) { return '<b>' + mp(s.net) + '</b>'; } },
                    { label: 'Flags', render: function (s) { return flags(String(s.flags || '').split(',')); } },
                    { label: 'Paid', render: function (s) { return st === 'locked' ? chip(s.payment_status) : ''; } },
                    { label: '', render: function (s) { return '<button class="btn btn-sm btn-secondary slip-view" data-id="' + s.id + '">View</button>' + (st === 'locked' && can('payroll_lock') && s.payment_status !== 'paid' ? ' <button class="btn btn-sm btn-secondary slip-paid" data-id="' + s.id + '" data-r="' + run.id + '">Mark paid</button>' : ''); } }], r.payslips)) + '</div>'
                + (draft && can('payroll_prepare') ? '<div class="c7">' + card('Variable pay for this run', 'Overtime, bonus, 13th month, one-off deductions', F.form('run_input', 'runReload', F.hidden('run_id', run.id) + F.select('user_id', 'Employee', opts(L.staff, null), '', 'col-md-6')
                    + F.select('element_id', 'Pay element', (L.elements || []).filter(function (x) { return x.code !== 'BASIC'; }).map(function (x) { return [x.id, x.name + ' (' + x.kind + ')']; }), '', 'col-md-6')
                    + F.money('amount', 'Amount (GHS)', '', 'col-md-4') + F.input('hours', 'or overtime hours', '', 'inputmode="decimal"', 'col-md-4') + F.input('note', 'Note', '', '', 'col-md-4'), 'Add and recompute')
                    + OPS.table([{ label: 'Employee', render: function (i) { return esc(i.emp_name); } }, { label: 'Item', render: function (i) { return esc(i.name) + (i.note ? ' <span class="swl-ops-muted">' + esc(i.note) + '</span>' : ''); } },
                        { label: 'Amount', render: function (i) { return Number(i.amount) ? mp(i.amount) : HC.fmt(i.hours / 100, 1) + ' h'; } }, { label: '', render: function (i) { return '<button class="btn btn-sm btn-secondary in-del" data-id="' + i.id + '">Remove</button>'; } }], r.inputs, 'No variable pay yet.')) + '</div>'
                    + '<div class="c5">' + card('Retro / arrears', 'After a backdated salary or rate change, recalculate locked months and pay the difference here', F.form('run_retro', 'runReload', F.hidden('run_id', run.id) + F.select('user_id', 'Employee', opts(L.staff, null), '', 'col-md-12')
                        + F.input('from_period', 'Recalculate from month', '', 'type="month"', 'col-md-12'), 'Calculate arrears')) + '</div>' : '')
                + '</div>';
            mount('payroll', h);
        });
    }
    after.runReload = function (r) { if (r && r.rows && r.rows.length) { OPS.toast(r.message); } runDetail(openRun); };
    $(document).on('click', '.run-act', function () {
        var a = $(this).data('a');
        if (a === 'approve' || a === 'reject') {
            var note = window.prompt(a === 'reject' ? 'Why is the run rejected?' : 'Approval note (optional):', '');
            if (note === null) { return; }
            return api('run_decide', { id: openRun, decision: a, note: note }, true).then(function (r) { OPS.result(r, r.message) && runDetail(openRun); });
        }
        if (a === 'run_reverse') {
            var why = window.prompt('Reason for reversing this run (required):', '');
            if (!why) { return; }
            return api('run_reverse', { id: openRun, reason: why }, true).then(function (r) { OPS.result(r, r.message) && runDetail(openRun); });
        }
        var q = { run_lock: 'Lock this run? Payslips become final and loan repayments are posted.', email_payslips: 'E-mail every payslip as a password-protected PDF?' }[a];
        (q ? OPS.confirm(q) : $.Deferred().resolve()).then(function () { api(a, { id: openRun }, true).then(function (r) { OPS.result(r, r.message) && (runDetail(openRun), loaded.dashboard = false); }); });
    });
    $(document).on('click', '.in-del', function () { api('run_input_delete', { id: $(this).data('id') }, true).then(function (r) { OPS.result(r) && runDetail(openRun); }); });
    $(document).on('click', '.slip-paid', function () { api('payment_status', { run_id: $(this).data('r'), ids: [$(this).data('id')], status: 'paid' }, true).then(function (r) { OPS.result(r) && runDetail(openRun); }); });
    $(document).on('click', '.slip-view', function () { viewSlip($(this).data('id')); });
    function viewSlip(id) {
        openDialog('Payslip', '<div class="btn-group" style="margin-bottom:10px"><a class="btn btn-sm" href="' + URL + '?action=payslip_pdf&id=' + id + '">Download PDF</a><a class="btn btn-sm btn-secondary" target="_blank" rel="noopener" href="' + URL + '?action=payslip&format=html&print=1&id=' + id + '">Print</a></div>'
            + '<iframe class="hrm-payslip" title="Payslip" style="width:100%;height:70vh;border:1px solid var(--line)" src="' + URL + '?action=payslip&format=html&id=' + id + '"></iframe>', true);
    }

    // ================================================================ APPROVALS
    var apprStatus = 'pending';
    function approvals() {
        $.when(can(['salary_change', 'salary_approve', 'hr_employee_edit']) ? api('changes', { status: apprStatus === 'pending' ? 'pending' : '' }) : $.Deferred().resolve({ rows: [] }),
            can('loan_approve') ? api('loans', { status: 'pending' }) : $.Deferred().resolve({ rows: [] })).then(function (a, b) {
            var ch = (a.rows || (a[0] || {}).rows || []), loans = (b.rows || (b[0] || {}).rows || []);
            var batches = {};
            ch.filter(function (c) { return c.batch_ref && c.status === 'pending'; }).forEach(function (c) { batches[c.batch_ref] = (batches[c.batch_ref] || 0) + 1; });
            var h = '<div class="swl-ops-toolbar"><div class="hrm-subtabs" style="margin:0">' + [['pending', 'Waiting'], ['all', 'History']].map(function (t) { return '<button type="button" data-apr="' + t[0] + '" aria-selected="' + (t[0] === apprStatus ? 'true' : 'false') + '">' + t[1] + '</button>'; }).join('') + '</div>'
                + '<span class="swl-ops-muted swl-ops-small">Salary, bank / MoMo and profile changes always need a second person: you cannot approve your own request.</span></div>'
                + (Object.keys(batches).length ? card('Bulk batches', '', '<ul class="swl-ops-list">' + Object.keys(batches).map(function (bref) {
                    return '<li class="d-flex justify-content-between align-items-center flex-wrap" style="gap:8px"><span><b class="hrm-mono">' + esc(bref) + '</b> · ' + batches[bref] + ' changes</span>' + (can('salary_approve') ? '<span class="btn-group"><button class="btn btn-sm bat-dec" data-b="' + esc(bref) + '" data-d="approve">Approve all</button><button class="btn btn-sm btn-secondary bat-dec" data-b="' + esc(bref) + '" data-d="reject">Reject all</button></span>' : '') + '</li>';
                }).join('') + '</ul>') : '')
                + card('Pay and profile changes', '', OPS.table([{ label: 'Change', render: function (c) { return OPS.chip(c.kind, c.kind === 'salary' ? 'info' : c.kind === 'payment' ? 'warn' : 'ok') + ' ' + esc(c.summary) + (c.batch_ref ? ' <span class="swl-ops-muted hrm-mono">' + esc(c.batch_ref) + '</span>' : ''); } },
                    { label: 'Effective', render: function (c) { return esc(c.effective_date || '—'); } }, { label: 'Requested by', render: function (c) { return esc(c.requested_name) + '<div class="swl-ops-small swl-ops-muted">' + esc(c.created_at) + '</div>'; } },
                    { label: 'Status', render: function (c) { return chip(c.status) + (c.decided_name ? '<div class="swl-ops-small swl-ops-muted">' + esc(c.decided_name) + (c.decision_note ? ': ' + esc(c.decision_note) : '') + '</div>' : ''); } },
                    { label: '', render: function (c) { return c.status === 'pending' ? (c.mine ? '<span class="swl-ops-muted swl-ops-small">Your request</span>' : '<div class="btn-group"><button class="btn btn-sm ch-dec" data-id="' + c.id + '" data-d="approve">Approve</button><button class="btn btn-sm btn-secondary ch-dec" data-id="' + c.id + '" data-d="reject">Reject</button></div>') : ''; } }], ch, 'Nothing waiting.'))
                + (can('loan_approve') ? card('Loans and advances to approve', '', loanTable(loans, true)) : '');
            mount('approvals', h);
        });
    }
    $(document).on('click', '[data-apr]', function () { apprStatus = $(this).data('apr'); approvals(); });
    $(document).on('click', '.ch-dec', function () {
        var d = $(this).data('d'), note = d === 'reject' ? window.prompt('Reason:', '') : '';
        if (note === null) { return; }
        api('decide_change', { id: $(this).data('id'), decision: d, note: note }, true).then(function (r) { OPS.result(r, r.message) && (approvals(), loaded.employees = false); });
    });
    $(document).on('click', '.bat-dec', function () {
        var d = $(this).data('d'), b = $(this).data('b');
        OPS.confirm((d === 'approve' ? 'Approve' : 'Reject') + ' every change in ' + b + '?').then(function () { api('decide_batch', { batch: b, decision: d }, true).then(function (r) { OPS.result(r, r.message) && (approvals(), loaded.employees = false); }); });
    });

    // ================================================================ LOANS
    function loanTable(rows, actions) {
        return OPS.table([{ label: 'Employee', render: function (l) { return esc(l.name); } }, { label: 'Type', render: function (l) { return nice(l.kind) + (l.reason ? '<div class="swl-ops-small swl-ops-muted">' + esc(l.reason) + '</div>' : ''); } },
            { label: 'Amount', render: function (l) { return mp(l.principal) + '<div class="swl-ops-small swl-ops-muted">' + l.months + ' × ' + esc(HC.fmt(pes(l.instalment), 2)) + (Number(l.interest_bp) ? ' · ' + HC.fmt(l.interest_bp / 100, 2) + '% p.a.' : '') + '</div>'; } },
            { label: 'Repaid', render: function (l) { var t = Number(l.total_repayable) || 1, p = Math.round((t - Number(l.balance)) * 100 / t); return '<div class="hc-htrack" style="width:110px"><div class="hc-hfill" style="width:' + p + '%;background:var(--green)"></div></div><span class="swl-ops-small">' + p + '% · bal ' + esc(HC.fmt(pes(l.balance), 2)) + '</span>'; } },
            { label: 'From', key: 'start_period' }, { label: 'Status', render: function (l) { return chip(l.status); } },
            { label: '', render: function (l) {
                if (!actions || !can('loan_approve')) { return ''; }
                if (l.status === 'pending') { return '<div class="btn-group"><button class="btn btn-sm ln-dec" data-d="approve" data-id="' + l.id + '">Approve</button><button class="btn btn-sm btn-secondary ln-dec" data-d="reject" data-id="' + l.id + '">Reject</button></div>'; }
                if (l.status === 'approved') { return '<button class="btn btn-sm ln-dec" data-d="disburse" data-id="' + l.id + '">Mark disbursed</button>'; }
                if (l.status === 'active') { return '<button class="btn btn-sm btn-secondary ln-dec" data-d="settle" data-id="' + l.id + '">Early settlement</button>'; }
                return '';
            } }], rows, 'No loans.');
    }
    function loans() {
        api('loans', {}).then(function (r) {
            var active = r.rows.filter(function (l) { return l.status === 'active'; });
            var out = active.reduce(function (s, l) { return s + Number(l.balance); }, 0);
            var h = '<div class="hrm-kpis">' + kpi('Active loans & advances', active.length, '', '', true) + kpi('Outstanding', mp(out), 'recovered through payroll') + kpi('Waiting for approval', r.rows.filter(function (l) { return l.status === 'pending'; }).length, '') + '</div>'
                + '<div class="hrm-grid" style="margin-top:12px"><div class="c8">' + card('Loans and salary advances', 'Instalments are deducted automatically in each run and posted when the run is locked', loanTable(r.rows, true)) + '</div>'
                + '<div class="c4">' + card('Outstanding by type', '', HC.donut(aggregate(active.map(function (l) { return { k: l.kind === 'advance' ? 'Salary advances' : 'Staff loans', v: pes(l.balance) }; }), 'k', 'v'), { centerLabel: 'GHS', decimals: 2, center: HC.fmt(active.reduce(function (a, l) { return a + pes(l.balance); }, 0), 'short') }))
                + card('Record a loan / advance', 'For an employee (approval still needed)', F.form('loan_apply', 'loansSaved', F.select('user_id', 'Employee', opts(M.lookups.staff, null), '', 'col-md-12') + F.select('kind', 'Type', [['loan', 'Staff loan'], ['advance', 'Salary advance']], 'loan', 'col-md-6')
                    + F.money('principal', 'Amount', '', 'col-md-6') + F.input('months', 'Months', '6', 'type="number" min="1"', 'col-md-6') + F.input('interest', 'Interest % p.a.', '', 'inputmode="decimal"', 'col-md-6')
                    + F.input('start_period', 'First deduction', '', 'type="month"', 'col-md-12') + F.input('reason', 'Reason', '', '', 'col-md-12'), 'Submit'), 'hrm-card') + '</div></div>';
            mount('loans', h);
        });
    }
    after.loansSaved = function () { loans(); loaded.approvals = false; loaded.my = false; };
    $(document).on('click', '.ln-dec', function () {
        var d = $(this).data('d'), id = $(this).data('id');
        (d === 'settle' ? OPS.confirm('Record an early settlement for the full balance?') : $.Deferred().resolve()).then(function () {
            api('loan_decide', { id: id, decision: d }, true).then(function (r) { OPS.result(r, r.message) && (loaded.loans = loaded.approvals = false, showCurrent()); });
        });
    });

    // ================================================================ REPORTS
    function reports() {
        api('runs').then(function (r) {
            var runOpts = r.rows.filter(function (x) { return x.status !== 'reversed'; }).map(function (x) { return [x.id, x.period + ' · ' + (x.pay_group_name || 'All') + ' · ' + x.status]; });
            var list = [
                ['Statutory', [['paye', 'GRA monthly PAYE return', 'Due by the 15th of the following month', 1], ['ssnit', 'SSNIT contribution report', 'Tier 1 13.5% and Tier 2 5%', 1], ['tier2', 'Tier 2 / Tier 3 trustee schedules', 'Grouped by trustee', 1]]],
                ['Payroll', [['register', 'Payroll register', 'Every payslip line', 1], ['summary', 'Summary by department', 'Headcount, gross, tax, net', 1], ['variance', 'Variance report', 'Changes vs last month', 1], ['deductions', 'Deductions remittance', 'Credit union, welfare, loans…', 1], ['gl', 'GL journal', 'Mapped to your account codes', 1], ['bank', 'Bank payment schedule', 'Locked runs only', 1], ['momo', 'Mobile money schedule', 'Locked runs only', 1]]],
                ['People', [['headcount', 'Headcount', 'By department, branch, contract, gender', 0], ['movement', 'Joiners, leavers & turnover', 'This year', 0], ['leave_liability', 'Leave liability', 'Unused annual leave value', 0], ['contracts', 'Contract & probation expiry', '', 0], ['demographics', 'Age and gender distribution', '', 0]]]
            ];
            var h = '<div class="swl-ops-toolbar"><label for="rep_run" class="swl-ops-muted">Payroll run</label>' + OPS.select('rep_run', runOpts.length ? runOpts : [['', 'No runs yet']], (runOpts[0] || [])[0]) + '</div>'
                + list.map(function (g) {
                    return '<h2 class="hrm-section-title">' + esc(g[0]) + '</h2><div class="hrm-grid">' + g[1].map(function (x) {
                        return '<div class="c4">' + card(x[1], x[2], '<div class="btn-group"><button class="btn btn-sm btn-secondary rep-prev" data-k="' + x[0] + '" data-run="' + x[3] + '">Preview</button>' + ['csv', 'xlsx', 'pdf'].map(function (f) { return '<button class="btn btn-sm btn-secondary rep-dl" data-k="' + x[0] + '" data-f="' + f + '" data-run="' + x[3] + '">' + f.toUpperCase() + '</button>'; }).join('') + '</div>') + '</div>';
                    }).join('') + '</div>';
                }).join('');
            mount('reports', h);
        });
    }
    var repUrl = function (k, f, needRun) { return URL + '?action=export&kind=' + k + '&format=' + f + (needRun ? '&run_id=' + encodeURIComponent($('#rep_run').val() || '') : ''); };
    $(document).on('click', '.rep-dl', function () { window.location.href = repUrl($(this).data('k'), $(this).data('f'), $(this).data('run') === 1); });
    $(document).on('click', '.rep-prev', function () {
        $.getJSON(repUrl($(this).data('k'), 'json', $(this).data('run') === 1)).then(function (r) {
            openDialog(r.title, Object.keys(r.sections).map(function (n) {
                var s = r.sections[n];
                return '<h3 class="hrm-section-title">' + esc(n) + '</h3><div class="table-responsive"><table class="table table-sm"><thead><tr>' + s.head.map(function (x) { return '<th>' + esc(x) + '</th>'; }).join('') + '</tr></thead><tbody>'
                    + s.rows.slice(0, 300).map(function (row) { return '<tr>' + row.map(function (c) { return '<td>' + esc(c) + '</td>'; }).join('') + '</tr>'; }).join('') + '</tbody></table></div>';
            }).join(''), true);
        }, OPS.failed);
    });

    // ================================================================ SETTINGS
    var setSection = 'company';
    var groups = { company: 'Company & employer', calendar: 'Pay calendar & currency', time: 'Time & hourly pay', controls: 'Payroll controls', leave: 'Leave rules', loans: 'Loans & advances', alerts: 'Alerts', payslip: 'Payslips & payments', gl: 'GL account mapping', productivity: 'Productivity', signin: 'Work sign-in & security', performance: 'Performance reviews', exits: 'Exits & settlement' };
    var extra = { offices: 'Office locations (sign-in)', rates: 'Statutory rates (SSNIT, reliefs…)', bands: 'PAYE tax bands', elements: 'Pay elements', paygroups: 'Pay groups', leavetypes: 'Leave types', holidays: 'Public holidays', positions: 'Positions & headcount', access: 'Who can do what' };
    function settings() {
        var hs = (location.hash || '').slice(1);
        if (hs && (groups[hs] || extra[hs])) { setSection = hs; try { history.replaceState(null, '', location.pathname + location.search); } catch (e) { /* ignore */ } }
        var nav = '<nav aria-label="Settings sections">' + Object.keys(groups).concat(Object.keys(extra)).map(function (k) { return '<button type="button" data-set="' + k + '" aria-selected="' + (k === setSection ? 'true' : 'false') + '">' + esc(groups[k] || extra[k]) + '</button>'; }).join('') + '</nav>';
        mount('settings', '<div class="hrm-settings">' + nav + '<div id="set_body"><p class="swl-ops-muted">Loading…</p></div></div>');
        var out = function (html) { $('#set_body').html(html); bindCharts($('#set_body')[0]); };
        if (groups[setSection]) {
            api('settings').then(function (r) {
                var rows = Object.keys(r.schema).filter(function (k) { return r.schema[k][0] === setSection; }).map(function (k) {
                    var s = r.schema[k], v = r.values[k], t = s[2], ctl;
                    if (t === 'bool') { ctl = OPS.select('s_' + k, yes, v, 'data-key="' + k + '"'); }
                    else if (t.indexOf('select:') === 0) { ctl = OPS.select('s_' + k, t.slice(7).split(',').map(function (o) { return [o, o.replace(/_/g, ' ')]; }), v, 'data-key="' + k + '"'); }
                    else if (t === 'paygroup') { ctl = OPS.select('s_' + k, opts(M.lookups.pay_groups, null), v, 'data-key="' + k + '"'); }
                    else if (t === 'textarea') { ctl = '<textarea class="form-control" id="s_' + k + '" data-key="' + k + '" rows="2">' + esc(v) + '</textarea>'; }
                    else { ctl = '<input class="form-control" id="s_' + k + '" data-key="' + k + '" value="' + esc(v) + '"' + (t === 'number' || t === 'money' || t === 'pct' ? ' inputmode="decimal"' : '') + '>'; }
                    return '<div class="hrm-setrow"><label for="s_' + k + '">' + esc(s[1]) + (t === 'pct' ? ' (%)' : t === 'money' ? ' (GHS)' : '') + (s[4] ? '<small>' + esc(s[4]) + '</small>' : '') + '</label>' + ctl + '</div>';
                }).join('');
                out(card(groups[setSection], '', rows + '<div style="margin-top:14px"><button class="btn" id="set_save">Save ' + esc(groups[setSection].toLowerCase()) + '</button></div>'));
            });
        } else if (window.HRM && HRM.settingsHooks[setSection]) {
            HRM.settingsHooks[setSection](out);
        } else if (setSection === 'rates') {
            api('statutory').then(function (r) {
                var keys = {}; r.rows.forEach(function (x) { (keys[x.rate_key] = keys[x.rate_key] || []).push(x); });
                out('<div class="swl-ops-banner hrm-verify">Seed values must be verified against the official GRA and SSNIT publications before go-live. A new value with a later date never changes earlier months, so backdated recalculations stay correct.</div><br>'
                    + card('Statutory rates', 'Effective on ' + r.date, OPS.table([{ label: 'Rate', render: function (x) { return '<b>' + esc(x[0].label) + '</b><div class="swl-ops-small swl-ops-muted hrm-mono">' + esc(x[0].rate_key) + '</div>'; } },
                        { label: 'Current', render: function (x) { return '<b>' + esc(r.effective[x[0].rate_key] || '—') + '</b> ' + esc(x[0].unit === 'pct' ? '%' : x[0].unit === 'money' ? 'GHS' : ''); } },
                        { label: 'History', render: function (x) { return x.map(function (y) { return '<div class="swl-ops-small">' + esc(y.value) + ' from ' + esc(y.effective_from) + (y.effective_to ? ' to ' + esc(y.effective_to) : '') + '</div>'; }).join(''); } },
                        { label: 'Note', render: function (x) { return '<span class="swl-ops-small swl-ops-muted">' + esc(x[0].note || '') + '</span>'; } }], Object.keys(keys).map(function (k) { return keys[k]; })))
                    + card('Add or correct a rate', 'Pick a key and the date it takes effect', F.form('save_rate', 'setReload', F.select('rate_key', 'Rate', Object.keys(keys).map(function (k) { return [k, keys[k][0].label]; }), '', 'col-md-6')
                        + F.input('value', 'Value', '', '', 'col-md-3') + F.date('effective_from', 'Effective from', today(), 'col-md-3') + F.input('note', 'Source / note', '', '', 'col-md-12'), 'Save rate')));
            });
        } else if (setSection === 'bands') {
            api('bands').then(function (r) {
                out('<div class="swl-ops-banner hrm-verify">PAYE bands are monthly. Payroll uses the table effective for the pay period, so the earlier 2026 table (to 31 Aug) and the Act 1178 table (from 1 Sep 2026) both stay. Confirm the band widths with GRA before go-live.</div><br>'
                    + r.tables.map(function (t) {
                        var cum = 0;
                        return card(t.table_code, 'From ' + t.effective_from + (t.effective_to ? ' to ' + t.effective_to : ' (open)') + (t.note ? ' · ' + t.note : ''), OPS.table([{ label: 'Band', render: function (b) { return b.seq; } },
                            { label: 'Chargeable income (monthly)', render: function (b) { var from = cum; cum += b.width === null ? 0 : num(b.width); return b.width === null ? 'Above GHS ' + HC.fmt(from, 2) : (b.seq === 1 ? 'First ' : 'Next ') + 'GHS ' + HC.fmt(num(b.width), 2); } },
                            { label: 'Rate', render: function (b) { return '<b>' + esc(b.rate) + '%</b>'; } }], t.bands)
                            + '<details style="margin-top:10px"><summary>Edit this table</summary>' + bandForm(t) + '</details>');
                    }).join('') + card('New band table', 'e.g. a 2027 schedule', bandForm({ table_code: '', effective_from: '', bands: [{ width: '', rate: '' }] })));
            });
        } else if (setSection === 'elements') {
            api('elements').then(function (r) {
                out(card('Pay elements', 'Earnings and deductions with their tax and SSNIT treatment', OPS.table([{ label: 'Element', render: function (x) { return '<b>' + esc(x.name) + '</b> <span class="hrm-mono swl-ops-muted">' + esc(x.code) + '</span>'; } },
                    { label: 'Kind', render: function (x) { return OPS.chip(x.kind, x.kind === 'earning' ? 'ok' : 'warn') + ' ' + nice(x.category); } }, { label: 'Taxable', render: function (x) { return x.kind === 'earning' ? HC.fmt(x.taxable_bp / 100) + '%' : '—'; } },
                    { label: 'SSNIT', render: function (x) { return x.pensionable == 1 ? 'Yes' : 'No'; } }, { label: 'Recurring', render: function (x) { return x.recurring == 1 ? 'Yes' : 'One-off'; } }, { label: 'Priority', key: 'priority' },
                    { label: '', render: function (x) { return x.active == 1 ? '' : OPS.chip('off', 'info'); } }, { label: '', render: function (x) { return '<button class="btn btn-sm btn-secondary el-edit" data-row="' + esc(JSON.stringify(x)) + '">Edit</button>'; } }], r.rows))
                    + card('Add / edit element', 'Deductions are taken in priority order (lowest first)', '<div id="el_form">' + elementForm({}) + '</div>'));
            });
        } else if (setSection === 'paygroups') {
            api('pay_groups').then(function (r) {
                out(card('Pay groups', 'Monthly, weekly or daily-rated groups; one run per group per period', OPS.table([{ key: 'name', label: 'Name' }, { label: 'Frequency', render: function (x) { return nice(x.frequency); } }, { key: 'currency', label: 'Currency' }, { key: 'pay_day', label: 'Pay day' }, { key: 'members', label: 'Members' },
                    { label: '', render: function (x) { return '<button class="btn btn-sm btn-secondary pg-edit" data-row="' + esc(JSON.stringify(x)) + '">Edit</button>'; } }], r.rows)) + card('Add / edit pay group', '', '<div id="pg_form">' + pgForm({}) + '</div>'));
            });
        } else if (setSection === 'leavetypes') {
            api('leave_types').then(function (r) {
                out(card('Leave types', 'Defaults follow the Labour Act 2003 (Act 651) minimums; adjust for company policy', OPS.table([{ label: 'Type', render: function (x) { return '<b>' + esc(x.name) + '</b> <span class="hrm-mono swl-ops-muted">' + esc(x.code) + '</span>'; } },
                    { label: 'Days / year', render: function (x) { return HC.fmt(x.days_per_year, 1) + (x.calendar_days == 1 ? ' calendar' : ''); } }, { label: 'Accrual', render: function (x) { return nice(x.accrual); } }, { label: 'Carry forward', render: function (x) { return HC.fmt(x.carry_forward_max, 1); } },
                    { label: 'Paid', render: function (x) { return x.paid == 1 ? 'Yes' : OPS.chip('Unpaid → payroll', 'warn'); } }, { label: 'Who', render: function (x) { return nice(x.gender) + '<div class="swl-ops-small swl-ops-muted">' + nice(x.contract_types) + '</div>'; } },
                    { label: '', render: function (x) { return '<button class="btn btn-sm btn-secondary lt-edit" data-row="' + esc(JSON.stringify(x)) + '">Edit</button>'; } }], r.rows)) + card('Add / edit leave type', '', '<div id="lt_form">' + ltForm({}) + '</div>'));
            });
        } else if (setSection === 'holidays') {
            api('holidays').then(function (r) {
                out(card('Public holidays', 'Excluded from leave days and working-day proration', OPS.table([{ key: 'holiday_date', label: 'Date' }, { key: 'name', label: 'Holiday' }, { label: '', render: function (x) { return '<button class="btn btn-sm btn-secondary hol-del" data-id="' + x.id + '">Remove</button>'; } }], r.rows))
                    + card('Add a holiday', '', F.form('save_holiday', 'setReload', F.date('holiday_date', 'Date', '') + F.input('name', 'Name', '', '', 'col-md-8'), 'Add')));
            });
        } else if (setSection === 'positions') {
            api('org').then(function (r) {
                out(card('Positions & approved headcount', '', OPS.table([{ key: 'title', label: 'Position' }, { label: 'Department', render: function (x) { return esc(x.department_name || '—'); } }, { label: 'Filled / approved', render: function (x) { return x.filled + ' / ' + x.headcount + (Number(x.filled) > Number(x.headcount) ? ' ' + OPS.chip('over', 'bad') : Number(x.filled) < Number(x.headcount) ? ' ' + OPS.chip('vacant', 'warn') : ''); } }], r.positions, 'No positions yet.'))
                    + card('Add a position', '', F.form('save_position', 'setReload', F.input('title', 'Title', '') + F.select('department_id', 'Department', opts(M.lookups.departments, '—'), '') + F.select('branch_id', 'Branch', opts(M.lookups.branches, '—'), '')
                        + F.input('grade', 'Grade', '') + F.input('headcount', 'Approved headcount', '1', 'type="number" min="0"'), 'Add'))
                    + card('Org chart', 'From line managers', orgChart(r.rows)));
            });
        } else if (setSection === 'access') {
            out(card('Who can do what', 'HR & Payroll uses the app\'s existing roles and permissions (module "HRM_PAYROLL")', '<ul class="swl-ops-list">'
                + [['hr_view', 'See employees, dashboard, org chart'], ['hr_employee_edit', 'Edit profiles, documents, import'], ['salary_view_sensitive', 'See salaries, bank, Ghana Card, SSNIT (every view is logged)'], ['salary_change', 'Propose salary / bulk / payment changes'],
                    ['salary_approve', 'Approve those changes (second person)'], ['payroll_prepare', 'Create and compute runs'], ['payroll_approve', 'Approve runs (never their own)'], ['payroll_lock', 'Lock, reverse, pay, e-mail payslips'], ['leave_approve', 'Approve leave as HR'],
                    ['loan_approve', 'Approve loans and advances'], ['timesheet_approve', 'Approve hours and assign branch rates'], ['hr_reports', 'Reports and statutory returns'], ['hr_settings', 'These settings']].map(function (p) {
                        return '<li><span class="hrm-mono">' + p[0] + '</span> — ' + esc(p[1]) + ' ' + (M.perms[p[0]] ? OPS.chip('you have it', 'ok') : '') + '</li>';
                    }).join('') + '</ul><p>Grant them to roles in <a href="manage_permissions.php">Roles &amp; permissions</a>. Line managers approve their own team\'s leave without extra permissions; every staff member gets My HR.</p>'));
        }
    }
    function orgChart(rows) {
        var kids = {}; rows.forEach(function (r) { (kids[r.parent || 0] = kids[r.parent || 0] || []).push(r); });
        var draw = function (pid, depth) { return (kids[pid] || []).map(function (r) { return '<li style="margin-left:' + (depth * 22) + 'px">' + person(r.name, (r.title || '') + (r.dept ? ' · ' + r.dept : ''), r.id) + '</li>' + (depth < 8 ? draw(r.id, depth + 1) : ''); }).join(''); };
        return rows.length ? '<ul class="swl-ops-list">' + draw(0, 0) + '</ul>' : '<p class="swl-ops-muted">No employees yet.</p>';
    }
    function bandForm(t) {
        return '<form class="band-form"><div class="row">' + F.input('table_code', 'Table code', t.table_code, '', 'col-md-4') + F.date('effective_from', 'Effective from', t.effective_from, 'col-md-4') + F.date('effective_to', 'Effective to (optional)', t.effective_to || '', 'col-md-4') + '</div>'
            + '<table class="table table-sm"><thead><tr><th>Band width (GHS, empty = the rest)</th><th>Rate %</th><th></th></tr></thead><tbody>' + t.bands.map(function (b) { return bandRow(b.width, b.rate); }).join('') + '</tbody></table>'
            + '<div class="btn-group"><button type="button" class="btn btn-sm btn-secondary band-add">Add band</button><button type="submit" class="btn btn-sm">Save table</button></div></form>';
    }
    function bandRow(w, r) { return '<tr><td><input class="form-control bw" value="' + esc(w == null ? '' : w) + '" inputmode="decimal"></td><td><input class="form-control br" value="' + esc(r == null ? '' : r) + '" inputmode="decimal"></td><td><button type="button" class="btn btn-sm btn-secondary band-del">×</button></td></tr>'; }
    $(document).on('click', '.band-add', function () { $(this).closest('form').find('tbody').append(bandRow('', '')); });
    $(document).on('click', '.band-del', function () { $(this).closest('tr').remove(); });
    $(document).on('submit', '.band-form', function (e) {
        e.preventDefault();
        var $f = $(this), bands = $f.find('tbody tr').map(function () { return { width: $(this).find('.bw').val(), rate: $(this).find('.br').val() }; }).get();
        api('save_bands', { table_code: $f.find('[name=table_code]').val(), effective_from: $f.find('[name=effective_from]').val(), effective_to: $f.find('[name=effective_to]').val(), bands: JSON.stringify(bands) }, true).then(function (r) { OPS.result(r, r.message) && settings(); });
    });
    function elementForm(x) {
        return F.form('save_element', 'setReload', F.hidden('id', x.id || 0) + F.input('code', 'Code', x.code) + F.input('name', 'Name', x.name) + F.select('kind', 'Kind', [['earning', 'Earning'], ['deduction', 'Deduction']], x.kind || 'earning')
            + F.select('category', 'Category', ['allowance', 'overtime', 'bonus', 'other', 'loan', 'advance', 'welfare', 'union', 'court', 'savings'].map(function (c) { return [c, c]; }), x.category || 'allowance')
            + F.select('calc', 'Calculation', [['fixed', 'Fixed amount'], ['variable', 'Variable (per run)'], ['pct_basic', '% of basic']], x.calc || 'fixed') + F.input('taxable_pct', 'Taxable %', x.taxable_bp !== undefined ? x.taxable_bp / 100 : 100, 'inputmode="decimal"')
            + F.select('pensionable', 'Counts for SSNIT', yes, x.pensionable || 0) + F.select('recurring', 'Recurring', yes, x.recurring === undefined ? 1 : x.recurring) + F.select('on_payslip', 'Show on payslip', yes, x.on_payslip === undefined ? 1 : x.on_payslip)
            + F.input('priority', 'Priority', x.priority || 100, 'type="number"') + F.input('gl_account', 'GL account', x.gl_account) + F.select('active', 'Active', yes, x.active === undefined ? 1 : x.active), 'Save element');
    }
    function pgForm(x) { return F.form('save_pay_group', 'setReload', F.hidden('id', x.id || 0) + F.input('name', 'Name', x.name) + F.select('frequency', 'Frequency', [['monthly', 'Monthly'], ['weekly', 'Weekly'], ['daily', 'Daily']], x.frequency || 'monthly') + F.select('currency', 'Currency', [['GHS', 'GHS'], ['USD', 'USD']], x.currency || 'GHS') + F.input('pay_day', 'Pay day', x.pay_day || 25, 'type="number" min="1" max="31"') + F.select('active', 'Active', yes, x.active === undefined ? 1 : x.active), 'Save pay group'); }
    function ltForm(x) {
        var ct = String(x.contract_types || 'permanent,fixed_term').split(',');
        return F.form('save_leave_type', 'setReload', F.hidden('id', x.id || 0) + F.input('code', 'Code', x.code) + F.input('name', 'Name', x.name) + F.input('days_per_year', 'Days per year', x.days_per_year || 15, 'inputmode="decimal"')
            + F.select('accrual', 'Accrual', [['yearly', 'Yearly (up front)'], ['monthly', 'Monthly'], ['none', 'None (per event)']], x.accrual || 'yearly') + F.input('carry_forward_max', 'Carry forward max', x.carry_forward_max || 0, 'inputmode="decimal"')
            + F.input('carry_expiry_months', 'Carry-over expires after (months)', x.carry_expiry_months || 3, 'type="number"') + F.select('paid', 'Paid', yes, x.paid === undefined ? 1 : x.paid) + F.select('gender', 'Eligible', [['any', 'Everyone'], ['female', 'Women'], ['male', 'Men']], x.gender || 'any')
            + F.select('calendar_days', 'Count calendar days', yes, x.calendar_days || 0) + F.select('needs_document', 'Needs a document', yes, x.needs_document || 0) + F.select('active', 'Active', yes, x.active === undefined ? 1 : x.active)
            + '<div class="col-md-12"><p class="hrm-section-title">Contract types</p>' + Object.keys(M.lookups.contract_types).map(function (k) { return '<label class="custom-control"><input type="checkbox" class="custom-control-input" name="contract_types[]" value="' + k + '"' + (ct.indexOf(k) !== -1 ? ' checked' : '') + '><span class="custom-control-label">' + esc(M.lookups.contract_types[k]) + '</span></label>'; }).join('') + '</div>', 'Save leave type');
    }
    $(document).on('click', '.el-edit', function () { $('#el_form').html(elementForm($(this).data('row'))); $('#el_form')[0].scrollIntoView({ behavior: 'smooth' }); });
    $(document).on('click', '.pg-edit', function () { $('#pg_form').html(pgForm($(this).data('row'))); });
    $(document).on('click', '.lt-edit', function () { $('#lt_form').html(ltForm($(this).data('row'))); $('#lt_form')[0].scrollIntoView({ behavior: 'smooth' }); });
    $(document).on('click', '.hol-del', function () { api('delete_holiday', { id: $(this).data('id') }, true).then(function (r) { OPS.result(r) && settings(); }); });
    $(document).on('click', '[data-set]', function () { setSection = $(this).data('set'); settings(); });
    $(document).on('click', '#set_save', function () {
        var v = {}; $('#set_body [data-key]').each(function () { v[$(this).data('key')] = $(this).val(); });
        api('save_settings', { values: JSON.stringify(v) }, true).then(function (r) { OPS.result(r, r.changed + ' settings saved'); refreshMeta(); });
    });
    after.setReload = function () { settings(); refreshMeta(); };

    // ================================================================ MY HR
    function my() {
        api('my').then(function (r) {
            var e = r.employee;
            if (!e) { mount('my', '<div class="swl-ops-banner is-info">You do not have an HR record yet. Ask HR to add you (Employees › Sync staff accounts).</div>'); return; }
            var L = M.lookups, year = new Date().getFullYear(), hours = r.hours.filter(function (t) { return t.status === 'approved'; }).reduce(function (s, t) { return s + (Number(t.hours) + Number(t.overtime_hours)) / 100; }, 0);
            var annual = r.leave.filter(function (b) { return b.code === 'ANNUAL'; })[0];
            var slips = r.payslips.slice().reverse();
            var h = '<div class="hrm-kpis">' + kpi('Hello, ' + (e.fname || e.name), esc(e.job_title || 'Employee'), (e.department_name || '') + (e.branch_name ? ' · ' + e.branch_name : ''), '', true)
                + kpi('Last net pay', r.payslips[0] ? money(r.payslips[0].net) : '—', r.payslips[0] ? r.payslips[0].period : 'no payslip yet', HC.spark(slips.map(function (s) { return num(s.net); })))
                + kpi('Annual leave left', annual ? HC.fmt(annual.balance, 1) + ' days' : '—', annual ? HC.fmt(annual.taken, 1) + ' taken this year' : '')
                + kpi('Hours this month', HC.fmt(hours, 1), e.pay_type === 'hourly' ? 'approved, paid at branch rates' : 'approved') + '</div>'
                + '<div class="hrm-grid" style="margin-top:12px">'
                + '<div class="c7">' + card('My payslips', 'Available once a run is locked', OPS.table([{ key: 'period', label: 'Month' }, { label: 'Gross', render: function (s) { return money(s.gross); } }, { label: 'Tax', render: function (s) { return money(s.tax); } },
                    { label: 'Net', render: function (s) { return '<b>' + money(s.net) + '</b>'; } }, { label: '', render: function (s) { return '<div class="btn-group"><button class="btn btn-sm btn-secondary slip-view" data-id="' + s.id + '">View</button><a class="btn btn-sm btn-secondary" href="' + URL + '?action=payslip_pdf&id=' + s.id + '">PDF</a></div>'; } }], r.payslips, 'No payslips yet.')
                    + '<div class="btn-group" style="margin-top:10px">' + [year, year - 1].map(function (y) { return '<a class="btn btn-sm btn-secondary" href="' + URL + '?action=export&kind=p9&user_id=' + M.me + '&year=' + y + '&format=pdf">P9 tax certificate ' + y + '</a>'; }).join('') + '</div>') + '</div>'
                + '<div class="c5">' + card('Net pay trend', '', HC.lines(slips.map(function (s) { return s.period; }), [{ name: 'Net pay', values: slips.map(function (s) { return num(s.net); }) }], { area: true, unit: '', decimals: 2, empty: 'Your trend appears after two payslips' }))
                    + card('SSNIT contributions', 'Tier 1 (SSNIT) and Tier 2 (trustee)', HC.columns(slips.map(function (s) { return s.period; }), [{ name: 'Tier 1', values: slips.map(function (s) { return num(s.tier1); }) }, { name: 'Tier 2', values: slips.map(function (s) { return num(s.tier2); }) }], { stacked: true, height: 160, legendTotals: true, decimals: 2, empty: 'No contributions yet' }), 'hrm-card') + '</div>'
                + '<div class="c6">' + card('My leave', String(year), HC.hbars(r.leave.filter(function (b) { return b.eligible && b.annual > 0; }).map(function (b) { return { label: b.name, value: b.balance }; }), { unit: ' days', decimals: 1, multi: true })
                    + '<hr>' + F.form('leave_apply', 'mySaved', F.select('leave_type_id', 'Leave type', r.leave.filter(function (b) { return b.eligible; }).map(function (b) { return [b.type_id, b.name + ' (' + HC.fmt(b.balance, 1) + ' left)']; }), '', 'col-md-12')
                        + F.date('start_date', 'From', today(), 'col-md-6') + F.date('end_date', 'To', today(), 'col-md-6') + F.input('reason', 'Reason', '', '', 'col-md-12'), 'Apply for leave')) + '</div>'
                + '<div class="c6">' + card('My leave requests', '', OPS.table([{ label: 'Leave', render: function (x) { return esc(x.type_name) + '<div class="swl-ops-small swl-ops-muted">' + esc(x.start_date) + ' → ' + esc(x.end_date) + ' · ' + HC.fmt(x.days, 1) + ' days</div>'; } },
                    { label: 'Status', render: function (x) { return chip(x.status) + (x.comment ? '<div class="swl-ops-small swl-ops-muted">' + esc(x.comment) + '</div>' : ''); } },
                    { label: '', render: function (x) { return x.status.indexOf('pending') === 0 ? '<button class="btn btn-sm btn-secondary lv-cancel" data-id="' + x.id + '">Cancel</button>' : ''; } }], r.requests.slice(0, 12), 'No requests yet.')) + '</div>'
                + (r.team_pending.length || M.is_manager ? '<div class="c12">' + card('My team — leave to approve', 'You are the line manager', OPS.table(reqCols(true), r.team_pending, 'Nothing waiting.')) + '</div>' : '')
                + '<div class="c6">' + card('Loans & salary advances', '', loanTable(r.loans, false) + '<hr>' + F.form('loan_apply', 'mySaved', F.select('kind', 'Type', [['advance', 'Salary advance'], ['loan', 'Staff loan']], 'advance', 'col-md-6') + F.money('principal', 'Amount', '', 'col-md-6')
                    + F.input('months', 'Repay over (months)', '1', 'type="number" min="1"', 'col-md-6') + F.input('start_period', 'First deduction', '', 'type="month"', 'col-md-6') + F.input('reason', 'Reason', '', '', 'col-md-12'), 'Request')) + '</div>'
                + '<div class="c6">' + card('My hours', 'This month', OPS.table([{ key: 'work_date', label: 'Date' }, { label: 'Branch', render: function (t) { return esc(t.branch_name || '—'); } }, { label: 'Hours', render: function (t) { return HC.fmt((Number(t.hours) + Number(t.overtime_hours)) / 100, 2); } }, { label: 'Status', render: function (t) { return chip(t.status); } }], r.hours, 'No hours this month.')
                    + '<hr>' + F.form('save_timesheet', 'mySaved', F.hidden('user_id', M.me) + F.select('branch_id', 'Branch / office', opts(L.branches, '—'), e.branch_id) + F.date('work_date', 'Date', today()) + F.input('hours', 'Hours', '8', 'inputmode="decimal"')
                        + F.input('overtime_hours', 'Overtime', '0', 'inputmode="decimal"') + F.input('note', 'Note', '', '', 'col-md-8'), 'Log hours')) + '</div>'
                + '<div class="c6">' + card('Bank / MoMo for salary', 'Changes are checked by HR before they apply', '<p>Paid by <b>' + nice(e.pay_method) + '</b> ' + esc(e.pay_method === 'momo' ? e.momo_no : e.account_no) + '</p>' + paymentForm(M.me, { pay_method: e.pay_method })) + '</div>'
                + '<div class="c6">' + card('Update my details', 'HR reviews the request', F.form('my_profile_request', 'mySaved', F.select('marital_status', 'Marital status', [['', '—'], ['single', 'Single'], ['married', 'Married'], ['divorced', 'Divorced'], ['widowed', 'Widowed']], e.marital_status)
                    + F.input('children', 'Children in school', e.children, 'type="number" min="0"') + F.input('dependants', 'Dependants', e.dependants, 'type="number" min="0"') + F.date('date_of_birth', 'Date of birth', e.date_of_birth), 'Send to HR')) + '</div>'
                + '<div class="c4">' + card('My reviews', r.team_reviews ? r.team_reviews + ' team reviews waiting for you' : 'Performance appraisals', OPS.table([{ key: 'cycle_name', label: 'Cycle' }, { label: 'Status', render: function (a) { return chip(a.status === 'final' ? 'completed' : a.status).replace('completed', 'final'); } },
                    { label: 'Score', render: function (a) { return a.score ? '<b>' + esc(a.score) + '</b> ' + esc(a.rating || '') : '—'; } }], r.appraisals || [], 'No reviews yet.')
                    + '<a class="btn btn-sm btn-secondary" style="margin-top:10px" href="hrm.php?view=performance">' + (r.team_reviews ? 'Review my team' : 'Open my review') + '</a>') + '</div>'
                + '<div class="c4">' + card('My training', '', OPS.table([{ label: 'Course', render: function (t) { return esc(t.title) + '<div class="swl-ops-small swl-ops-muted">' + esc(t.start_date || '') + '</div>'; } },
                    { label: 'Result', render: function (t) { return chip(t.status) + (t.bond_end ? '<div class="swl-ops-small swl-ops-muted">Bond to ' + esc(t.bond_end) + '</div>' : ''); } }], r.trainings || [], 'No training yet.')) + '</div>'
                + '<div class="c4">' + card('My office sign-ins', 'Recent work sessions', OPS.table([{ label: 'Signed in', render: function (a) { return esc(String(a.sign_in_at).slice(0, 16)) + (a.distance_m !== null ? '<div class="swl-ops-small swl-ops-muted">' + (Number(a.distance_m) >= 1000 ? esc((a.distance_m / 1000).toFixed(1)) + ' km' : esc(a.distance_m) + ' m') + ' from office</div>' : ''); } },
                    { label: 'Out', render: function (a) { return a.status === 'denied' ? OPS.chip('refused', 'bad') : a.sign_out_at ? esc(String(a.sign_out_at).slice(11, 16)) + ' <span class="swl-ops-muted swl-ops-small">' + nice(a.sign_out_reason) + '</span>' : OPS.chip('working', 'ok'); } }], r.attendance || [], 'No sign-ins yet.')) + '</div>'
                + '</div>';
            mount('my', h);
        });
    }
    after.mySaved = function () { my(); };
    $(document).on('click', '.lv-cancel', function () { api('leave_cancel', { id: $(this).data('id') }, true).then(function (r) { OPS.result(r, r.message) && my(); }); });
    after.empSaved = function () {};

    // ------------------------------------------------------------ boot
    // Each view is its own page (hrm.php?view=…); dataJs/hrm_people.js adds the people-operations views.
    var loaders = { dashboard: dashboard, employees: employees, leave: leave, time: time, payroll: payroll, approvals: approvals, loans: loans, reports: reports, settings: settings, my: my };
    var current = $('[data-hrm-view]').data('hrm-view') || 'my';
    function showCurrent() { if (loaders[current]) { loaders[current](); } }
    function refreshMeta() { return api('meta').then(function (m) { M = m; window.HRM.M = m; return m; }); }
    window.HRM = { api: api, M: M, can: function (p) { return can(p); }, card: card, kpi: kpi, F: F, mount: mount, money: money, mp: mp, pes: pes, num: num, nice: nice, chip: chip, person: person, opts: opts,
        today: function () { return today(); }, openDialog: openDialog, closeDialog: closeDialog, after: after, loaders: loaders, yes: yes, aggregate: aggregate, reqCols: reqCols, refresh: function () { showCurrent(); },
        settingsGroups: groups, settingsExtra: extra, settingsHooks: {} };
    $(function () { refreshMeta().then(showCurrent); });
})(window.jQuery);
