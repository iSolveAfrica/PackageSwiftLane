"use strict";

// ============================================================================
// Staff & Branches (views/sl/pages/StaffHub.php). Tabs load from
// ajax/staffops/staffops_ajax.php the first time they are shown; what a
// person can change follows the module's capability matrix (meta.can).
// ============================================================================

(function ($) {
    var OPS = window.OPS, esc = OPS.esc, URL = 'ajax/staffops/staffops_ajax.php';
    var M = {}, loaded = {};
    var body = function (k) { return $('[data-pane-body="' + k + '"]'); };
    var api = function (action, data, post) { var d = $.extend({ action: action }, data || {}); return post ? OPS.post(URL + '?action=' + action, d) : OPS.get(URL, d); };
    var roleLabel = function (r) { return (M.roles && M.roles[r]) || String(r || '').replace(/_/g, ' '); };
    var branchOpts = function (first) { return (first ? [[0, first]] : []).concat((M.branches || []).map(function (b) { return [b.id, b.name + ' (' + b.code + ')']; })); };
    var monday = function (d) { d = d ? new Date(d + 'T12:00:00') : new Date(); var x = (d.getDay() + 6) % 7; d.setDate(d.getDate() - x); return d.toISOString().slice(0, 10); };
    var addDays = function (iso, n) { var d = new Date(iso + 'T12:00:00'); d.setDate(d.getDate() + n); return d.toISOString().slice(0, 10); };
    var nice = function (s) { return esc(String(s || '').replace(/_/g, ' ')); };

    // ----------------------------------------------------------- branches
    function branches() {
        api('branches').then(function (r) {
            var ed = r.can_edit, inv = {};
            r.inventory.forEach(function (i) { inv[i.id] = i.items; });
            var h = '<div class="row"><div class="col-lg-7"><h2 class="card-title">Branches</h2>' + OPS.table([
                { label: 'Branch', render: function (b) { return '<strong>' + esc(b.name) + '</strong> <span class="swl-ops-muted">' + esc(b.code) + '</span><div class="swl-ops-small swl-ops-muted">' + nice(b.type) + (b.city ? ' · ' + esc(b.city) : '') + (b.active == 1 ? '' : ' · inactive') + '</div>'; } },
                { label: 'Country', render: function (b) { return esc(b.country_name || '—'); } }, { label: 'Manager', render: function (b) { return esc(b.manager_name || '—'); } },
                { label: 'Staff', render: function (b) { return OPS.num(b.staff_count); } }, { label: 'Held items', render: function (b) { return OPS.num(inv[b.id] || 0); } },
                { label: '', render: function (b) { return ed ? '<button type="button" class="btn btn-sm btn-secondary br-edit" data-row="' + esc(JSON.stringify(b)) + '">Edit</button>' : ''; } }
            ], r.branches, 'No branches yet.') + '</div><div class="col-lg-5"><h2 class="card-title">Countries of operation</h2>' + OPS.table([
                { label: 'Country', render: function (c) { return '<strong>' + esc(c.name) + '</strong> ' + esc(c.iso2 || ''); } }, { key: 'currency', label: 'Currency' }, { key: 'timezone', label: 'Time zone' },
                { label: '', render: function (c) { return ed ? '<button type="button" class="btn btn-sm btn-secondary co-edit" data-row="' + esc(JSON.stringify(c)) + '">Edit</button>' : ''; } }
            ], r.countries, 'No countries yet.') + '</div></div>';
            brData = r;
            if (ed) { h = '<div class="row g8 wrap" style="justify-content:flex-end;margin-bottom:12px"><button type="button" class="sl-btn br-edit" data-row="{}"><i class="ic ic-sm i-plus" aria-hidden="true"></i>New branch</button><button type="button" class="sl-btn ghost co-edit" data-row="{}"><i class="ic ic-sm i-plus" aria-hidden="true"></i>New country</button></div>' + h; }
            body('branches').html(h);
        });
    }
    // Editing opens in a pop-up (#sh_dlg in views/sl/pages/StaffHub.php), not under the list
    var brData = null;
    function dlg(title, html) { $('#sh_dlg .sl-modal').removeClass('pm-wide'); $('#sh_dlg_h').text(title); $('#sh_dlg_body').html(html); document.getElementById('sh_dlg').hidden = false; }
    function dlgClose() { document.getElementById('sh_dlg').hidden = true; }
    function branchForm(b) {
        var r = brData || { countries: [], offices: [], branch_offices: [] };
        var cOpts = [[0, '—']].concat(r.countries.map(function (c) { return [c.id, c.name]; }));
        return '<input type="hidden" id="br_id" value="' + (b.id || 0) + '"><div class="row">'
            + OPS.field('br_code', 'Code', OPS.input('br_code', b.code || '', 'maxlength="20" placeholder="ACC-WH1"'), 'col-md-4') + OPS.field('br_name', 'Name', OPS.input('br_name', b.name || '', 'maxlength="120"'), 'col-md-4')
            + OPS.field('br_type', 'Type', OPS.select('br_type', [['warehouse', 'Warehouse'], ['office', 'Office'], ['hub', 'Hub'], ['agent', 'Agent point']], b.type || 'warehouse'), 'col-md-4')
            + OPS.field('br_country', 'Country', OPS.select('br_country', cOpts, b.country_id || 0), 'col-md-4') + OPS.field('br_city', 'City', OPS.input('br_city', b.city || ''), 'col-md-4') + OPS.field('br_phone', 'Phone', OPS.input('br_phone', b.phone || ''), 'col-md-4')
            + OPS.field('br_address', 'Address', OPS.input('br_address', b.address || ''), 'col-md-6') + OPS.field('br_manager', 'Manager', '<span id="br_manager_box"></span>', 'col-md-6')
            + OPS.field('br_office', 'Shipments of office', OPS.select('br_office', [[0, 'Not linked']].concat(r.offices.map(function (o) { return [o.id, o.name]; })), b.office_id || 0), 'col-md-4')
            + OPS.field('br_bo', 'Shipments of agency', OPS.select('br_bo', [[0, 'Not linked']].concat(r.branch_offices.map(function (o) { return [o.id, o.name]; })), b.branch_office_id || 0), 'col-md-4')
            + OPS.field('br_active', 'Active', OPS.select('br_active', [[1, 'Yes'], [0, 'No']], b.active === undefined ? 1 : b.active), 'col-md-4')
            + '</div><p class="swl-ops-muted">Linking a branch to an existing office or agency is what counts its shipments in branch reports and the Master View.</p>'
            + '<div class="row g8"><button type="button" class="sl-btn" id="br_save">Save branch</button><button type="button" class="sl-btn ghost" data-sl-close>Cancel</button></div>';
    }
    function countryForm(c) {
        return '<input type="hidden" id="co_id" value="' + (c.id || 0) + '"><div class="row">'
            + OPS.field('co_name', 'Country', OPS.input('co_name', c.name || '', 'maxlength="100"'), 'col-md-6') + OPS.field('co_iso', 'ISO code', OPS.input('co_iso', c.iso2 || '', 'maxlength="2"'), 'col-md-6')
            + OPS.field('co_cur', 'Currency', OPS.input('co_cur', c.currency || '', 'maxlength="8" placeholder="GHS"'), 'col-md-6') + OPS.field('co_tz', 'Time zone', OPS.input('co_tz', c.timezone || '', 'placeholder="Africa/Accra"'), 'col-md-6')
            + '</div><div class="row g8"><button type="button" class="sl-btn" id="co_save">Save country</button><button type="button" class="sl-btn ghost" data-sl-close>Cancel</button></div>';
    }
    var staffCache = null;
    function staffSelect(box, id, value) {
        var draw = function () { $(box).html(OPS.select(id, [[0, '—']].concat((staffCache || []).map(function (u) { return [u.id, u.name]; })), value)); };
        if (staffCache) { draw(); return; }
        api('staff').then(function (r) { staffCache = r.rows; draw(); }, function () { staffCache = []; draw(); });
    }
    $(document).on('click', '.br-edit', function () {
        var b = $(this).data('row') || {};
        dlg(b.id ? 'Edit branch · ' + b.name : 'New branch', branchForm(b));
        staffSelect('#br_manager_box', 'br_manager', b.manager_id || 0);
        document.getElementById('br_code').focus();
    });
    $(document).on('click', '#br_save', function () {
        api('save_branch', { id: $('#br_id').val(), code: $('#br_code').val(), name: $('#br_name').val(), type: $('#br_type').val(), country_id: $('#br_country').val(), city: $('#br_city').val(),
            phone: $('#br_phone').val(), address: $('#br_address').val(), manager_id: $('#br_manager').val(), office_id: $('#br_office').val(), branch_office_id: $('#br_bo').val(), active: $('#br_active').val() }, true)
            .then(function (r) { if (OPS.result(r, 'Branch saved')) { dlgClose(); refreshMeta(); branches(); } });
    });
    $(document).on('click', '.co-edit', function () {
        var c = $(this).data('row') || {};
        dlg(c.id ? 'Edit country · ' + c.name : 'New country', countryForm(c));
        document.getElementById('co_name').focus();
    });
    $(document).on('click', '#co_save', function () {
        api('save_country', { id: $('#co_id').val(), name: $('#co_name').val(), iso2: $('#co_iso').val(), currency: $('#co_cur').val(), timezone: $('#co_tz').val(), active: 1 }, true)
            .then(function (r) { if (OPS.result(r, 'Country saved')) { dlgClose(); branches(); } });
    });

    // --------------------------------------------------------------- staff
    function staff() {
        if (!M.can['staff.view'] && !M.can['staff.manage']) { body('staff').html('<p class="swl-ops-muted">You do not have access to the staff directory.</p>'); return; }
        if (!$('#sf_rows').length) {
            body('staff').html('<div class="swl-ops-toolbar"><label for="sf_branch" class="sr-only">Branch</label>' + OPS.select('sf_branch', branchOpts('All branches'), 0)
                + '<label for="sf_q" class="sr-only">Search</label><input id="sf_q" type="search" class="form-control" placeholder="Name, e-mail, employee number"></div><div id="sf_rows"></div>');
        }
        api('staff', { branch_id: $('#sf_branch').val(), q: $('#sf_q').val() }).then(function (r) {
            staffCache = r.rows;
            $('#sf_rows').html(OPS.table([
                { label: 'Name', render: function (u) { return '<strong>' + esc(u.name) + '</strong><div class="swl-ops-small swl-ops-muted">' + esc([u.employee_no, u.email].filter(Boolean).join(' · ')) + '</div>'; } },
                { label: 'Account role', render: function (u) { return esc(u.role_name || ''); } },
                { label: 'Job role', render: function (u) { return u.job_role ? esc(roleLabel(u.job_role)) : '<span class="swl-ops-muted">' + esc(roleLabel(u.job_role_guess)) + ' (default)</span>'; } },
                { label: 'Branch', render: function (u) { return esc(u.branch_name || '—') + (u.branch_ids.length ? '<div class="swl-ops-small swl-ops-muted">+' + u.branch_ids.length + ' more</div>' : ''); } },
                { label: 'Status', render: function (u) { return OPS.chip(u.status || (u.active == 1 ? 'active' : 'inactive'), (u.status || 'active') === 'active' && u.active == 1 ? 'ok' : 'warn'); } },
                { label: 'Last sign-in', render: function (u) { return esc(u.lastlogin || '—'); } },
                { label: '', render: function (u) { return '<span class="btn-group">' + (M.can['staff.manage'] ? '<button type="button" class="btn btn-sm btn-secondary sf-edit" data-row="' + esc(JSON.stringify(u)) + '">Profile</button>' : '')
                    + (window.SH_PERM ? '<button type="button" class="btn btn-sm btn-secondary sf-perm" data-id="' + u.id + '">Permissions</button>' : '') + '</span>'; } }
            ], r.rows, 'No staff accounts found.'));
        });
    }
    $(document).on('change', '#sf_branch', staff);
    $(document).on('input', '#sf_q', OPS.debounce(staff, 400));
    $(document).on('click', '.sf-edit', function () {
        var u = $(this).data('row');
        var h = '<input type="hidden" id="pf_uid" value="' + u.id + '"><div class="row">'
            + OPS.field('pf_role', 'Job role', OPS.select('pf_role', Object.keys(M.roles).map(function (k) { return [k, M.roles[k]]; }), u.job_role || u.job_role_guess), 'col-md-4')
            + OPS.field('pf_no', 'Employee number', OPS.input('pf_no', u.employee_no || '', 'maxlength="30"'), 'col-md-4')
            + OPS.field('pf_home', 'Home branch', OPS.select('pf_home', branchOpts('None'), u.home_branch_id || 0), 'col-md-4')
            + OPS.field('pf_hire', 'Hire date', OPS.input('pf_hire', u.hire_date || '', 'type="date"'), 'col-md-4')
            + OPS.field('pf_status', 'Status', OPS.select('pf_status', [['active', 'Active'], ['suspended', 'Suspended'], ['left', 'Left']], u.status || 'active'), 'col-md-4')
            + OPS.field('pf_limit', 'Approval limit (amount)', OPS.input('pf_limit', u.approval_limit || 0, 'type="number" min="0" step="0.01"'), 'col-md-4')
            + '</div><fieldset><legend>Also works in</legend>' + (M.branches || []).map(function (b) {
                return '<span class="custom-control"><input type="checkbox" class="custom-control-input pf-br" id="pf_br_' + b.id + '" value="' + b.id + '"' + (u.branch_ids.indexOf(b.id) !== -1 ? ' checked' : '') + '><label class="custom-control-label" for="pf_br_' + b.id + '">' + esc(b.name) + '</label></span>';
            }).join('') + '</fieldset><div class="row g8"><button type="button" class="sl-btn" id="pf_save">Save profile</button><button type="button" class="sl-btn ghost" data-sl-close>Cancel</button></div>';
        dlg('Profile of ' + u.name, h);
        document.getElementById('pf_role').focus();
    });
    $(document).on('click', '#pf_save', function () {
        api('save_profile', { user_id: $('#pf_uid').val(), job_role: $('#pf_role').val(), employee_no: $('#pf_no').val(), home_branch_id: $('#pf_home').val(), hire_date: $('#pf_hire').val(),
            status: $('#pf_status').val(), approval_limit: $('#pf_limit').val(), branch_ids: $('.pf-br:checked').map(function () { return this.value; }).get() }, true)
            .then(function (r) { if (OPS.result(r, 'Profile saved')) { dlgClose(); staff(); } });
    });

    // ------------------------------------------- one person's permissions
    // Every permission on the site, by name, grouped by area: Role default (what their role gives) / Allow / Deny for this person.
    // Reads and saves through ajax/sl/staff_permissions_ajax.php (user_get / user_save); personal choices win over the role.
    var PM = null;
    function pmAllowed(a) { return a.state === 'allow' || (a.state === 'inherit' && a.base === 1); }
    function pmSummary() {
        var n = 0, on = 0, ch = 0;
        PM.mods.forEach(function (m) { m.acts.forEach(function (a) { n++; if (pmAllowed(a)) on++; if (a.state !== 'inherit') ch++; }); });
        $('#pm_sum').html('<b>' + on + '</b> of ' + n + ' allowed · <b>' + ch + '</b> personal ' + (ch === 1 ? 'choice' : 'choices'));
        $('.pm-mod').each(function () { var m = PM.mods[$(this).data('m')], k = m.acts.filter(pmAllowed).length; $(this).find('.pm-mc').text(k + ' / ' + m.acts.length); });
    }
    function pmRow(a, mi, ai) {
        var seg = function (v, t) { return '<button type="button" class="pm-s' + (a.state === v ? ' on' : '') + '" data-v="' + v + '"' + (PM.canEdit ? '' : ' disabled') + '>' + t + '</button>'; };
        return '<div class="pm-row' + (pmAllowed(a) ? ' ok' : '') + (a.state !== 'inherit' ? ' own' : '') + '" data-m="' + mi + '" data-a="' + ai + '" data-q="' + esc((a.label + ' ' + a.name).toLowerCase()) + '">'
            + '<span class="pm-dot" aria-hidden="true"></span><span class="pm-t"><b>' + esc(a.label) + '</b><small>' + esc(a.kind) + ' · ' + esc(a.name) + '</small></span>'
            + '<span class="pm-seg" role="group" aria-label="' + esc(a.label) + '">' + seg('inherit', 'Role (' + (a.base ? 'yes' : 'no') + ')') + seg('allow', 'Allow') + seg('deny', 'Deny') + '</span></div>';
    }
    function pmDraw() {
        var h = '<div class="pm-top"><div><span class="pm-role">' + esc(PM.role) + (PM.wild ? ' · has every permission' : '') + '</span><span id="pm_sum" class="swl-ops-muted"></span></div>'
            + '<input type="search" id="pm_q" class="form-control" placeholder="Search permissions, e.g. delete, invoice, warehouse" aria-label="Search permissions"></div>'
            + '<div class="pm-filter" role="group" aria-label="Show">' + [['all', 'All'], ['ok', 'Allowed'], ['no', 'Not allowed'], ['own', 'Personal choices']].map(function (f, i) { return '<button type="button" data-f="' + f[0] + '"' + (i ? '' : ' class="on"') + '>' + f[1] + '</button>'; }).join('') + '</div>'
            + (PM.self ? '<p class="swl-ops-banner">You cannot change your own permissions.</p>' : (!PM.canEdit ? '<p class="swl-ops-banner">You can see these permissions but not change them.</p>' : ''))
            + '<div class="pm-list">' + PM.mods.map(function (m, mi) {
                return '<details class="pm-mod" data-m="' + mi + '"' + (mi < 2 ? ' open' : '') + '><summary><span>' + esc(m.label) + '</span><span class="pm-mc"></span>'
                    + (PM.canEdit ? '<span class="pm-all"><button type="button" data-all="allow">Allow all</button><button type="button" data-all="deny">Deny all</button><button type="button" data-all="inherit">Role default</button></span>' : '') + '</summary>'
                    + m.acts.map(function (a, ai) { return pmRow(a, mi, ai); }).join('') + '</details>';
            }).join('') + '</div>'
            + (PM.canEdit ? '<div class="row g8 pm-foot"><button type="button" class="sl-btn" id="pm_save">Save permissions</button><button type="button" class="sl-btn ghost" data-sl-close>Cancel</button><span class="swl-ops-muted sm">Personal choices win over the role. Changes take effect on the next page they open.</span></div>' : '');
        dlg('Permissions · ' + PM.name, h);
        $('#sh_dlg .sl-modal').addClass('pm-wide');
        pmSummary();
    }
    function pmFilter() {
        var q = ($('#pm_q').val() || '').toLowerCase().trim(), f = $('.pm-filter .on').data('f');
        $('.pm-mod').each(function () {
            var any = false;
            $(this).find('.pm-row').each(function () {
                var r = $(this), show = (!q || r.data('q').indexOf(q) !== -1) && (f === 'all' || (f === 'ok' && r.hasClass('ok')) || (f === 'no' && !r.hasClass('ok')) || (f === 'own' && r.hasClass('own')));
                r.toggle(show); if (show) { any = true; }
            });
            $(this).toggle(any); if ((q || f !== 'all') && any) { this.open = true; }
        });
    }
    function pmSet(row, v) { var a = PM.mods[row.data('m')].acts[row.data('a')]; a.state = v; PM.dirty[a.id] = v; row.replaceWith(pmRow(a, row.data('m'), row.data('a'))); }
    $(document).on('click', '.sf-perm', function () {
        var id = $(this).data('id');
        SL.post('ajax/sl/staff_permissions_ajax.php', { op: 'user_get', user_id: id }).then(function (r) {
            if (!r || !r.success) { SL.toast((r && r.message) || 'Could not load permissions', true); return; }
            PM = r; PM.id = id; PM.dirty = {}; pmDraw();
        });
    });
    $(document).on('click', '.pm-seg .pm-s', function () { pmSet($(this).closest('.pm-row'), $(this).data('v')); pmSummary(); });
    $(document).on('click', '.pm-all button', function (ev) {
        ev.preventDefault(); var v = $(this).data('all');
        $(this).closest('.pm-mod').find('.pm-row:visible').each(function () { pmSet($(this), v); }); pmSummary();
    });
    $(document).on('input', '#pm_q', pmFilter);
    $(document).on('click', '.pm-filter button', function () { $('.pm-filter button').removeClass('on'); $(this).addClass('on'); pmFilter(); });
    $(document).on('click', '#pm_save', function () {
        var b = $(this).prop('disabled', true);
        SL.post('ajax/sl/staff_permissions_ajax.php', { op: 'user_save', user_id: PM.id, changes: JSON.stringify(PM.dirty) }).then(function (r) {
            b.prop('disabled', false);
            if (r && r.success) { SL.toast(r.message || 'Saved'); dlgClose(); } else { SL.toast((r && r.message) || 'Could not save', true); }
        }, function (e) { b.prop('disabled', false); SL.toast(e.message || 'Could not save', true); });
    });

    // ------------------------------------------------------- role access
    function access() {
        var roles = Object.keys(M.roles), caps = Object.keys(M.capabilities), dis = M.is_admin ? '' : ' disabled';
        var h = '<p class="swl-ops-muted">What each job role may do in this module. Branch-wide abilities apply only to the branches the person works in. Which pages open is still decided by the account\'s permissions (User accounts &amp; permissions).</p>'
            + '<div class="table-responsive"><table class="table"><thead><tr><th scope="col">Ability</th>' + roles.map(function (r) { return '<th scope="col" class="text-center">' + esc(M.roles[r]) + '</th>'; }).join('') + '</tr></thead><tbody>'
            + caps.map(function (c) {
                return '<tr><td>' + esc(M.capabilities[c].label) + (M.capabilities[c].scoped ? ' <span class="swl-ops-small swl-ops-muted">(own branches)</span>' : '') + '</td>' + roles.map(function (r) {
                    var on = (M.matrix[r] || []).indexOf(c) !== -1;
                    return '<td class="text-center"><input type="checkbox" class="ac-cap" aria-label="' + esc(M.roles[r] + ': ' + M.capabilities[c].label) + '" data-r="' + r + '" data-c="' + c + '"' + (on ? ' checked' : '') + (r === 'administrator' ? ' disabled' : dis) + '></td>';
                }).join('') + '</tr>';
            }).join('') + '</tbody></table></div>';
        h += '<div class="form-group mt-3"><label for="ac_tr">Branch transfers need approval before they leave</label>' + OPS.select('ac_tr', [['1', 'Yes'], ['0', 'No']], M.transfer_needs_approval ? '1' : '0', dis.trim()) + '</div>';
        if (M.is_admin) { h += '<button type="button" class="btn" id="ac_save">Save role access</button>'; }
        body('access').html(h);
    }
    $(document).on('click', '#ac_save', function () {
        var m = {};
        $('.ac-cap').each(function () { var r = $(this).data('r'); m[r] = m[r] || []; if (this.checked) { m[r].push($(this).data('c')); } });
        api('save_matrix', { matrix: JSON.stringify(m), transfer_needs_approval: $('#ac_tr').val() }, true).then(function (r) { if (OPS.result(r, 'Role access saved')) { refreshMeta(); } });
    });

    // -------------------------------------------------------------- shifts
    var week = monday();
    function shifts() {
        var canPlan = M.can['shifts.manage'];
        if (!$('#shf_grid').length) {
            body('shifts').html('<div class="swl-ops-toolbar"><button type="button" class="btn btn-sm btn-secondary shf-nav" data-d="-7">Previous week</button><strong id="shf_label"></strong>'
                + '<button type="button" class="btn btn-sm btn-secondary shf-nav" data-d="7">Next week</button><label for="shf_branch" class="sr-only">Branch</label>' + OPS.select('shf_branch', branchOpts('All my branches'), 0)
                + (canPlan ? '<button type="button" class="btn btn-sm btn-secondary" id="shf_copy">Copy this week to next week</button>' : '') + '</div><div id="shf_grid" class="swl-ops-week"></div><div id="shf_form"></div>');
            if (canPlan) {
                staffSelect('#shf_user_box', 'shf_user', 0);
                $('#shf_form').html('<hr><h3 class="card-title">Plan a shift</h3><div class="row align-items-end">' + OPS.field('shf_user', 'Staff member', '<span id="shf_user_box"></span>', 'col-md-4')
                    + OPS.field('shf_br', 'Branch', OPS.select('shf_br', branchOpts('—'), 0), 'col-md-4') + OPS.field('shf_date', 'Date', OPS.input('shf_date', week, 'type="date"'), 'col-md-4')
                    + OPS.field('shf_start', 'Start', OPS.input('shf_start', '08:00', 'type="time"'), 'col-md-3') + OPS.field('shf_end', 'End', OPS.input('shf_end', '17:00', 'type="time"'), 'col-md-3')
                    + OPS.field('shf_note', 'Note', OPS.input('shf_note', '', 'maxlength="190"'), 'col-md-4') + '<div class="col-auto"><div class="form-group"><button type="button" class="btn" id="shf_save">Add shift</button></div></div></div>');
                staffSelect('#shf_user_box', 'shf_user', 0);
            }
        }
        $('#shf_label').text(week + ' – ' + addDays(week, 6));
        api('shifts', { from: week, to: addDays(week, 6), branch_id: $('#shf_branch').val() || 0 }).then(function (r) {
            var days = [];
            for (var i = 0; i < 7; i++) { days.push(addDays(week, i)); }
            $('#shf_grid').html(days.map(function (d) {
                var items = r.rows.filter(function (s) { return s.shift_date === d; });
                return '<div class="swl-ops-day"><h6>' + esc(new Date(d + 'T12:00:00').toLocaleDateString(undefined, { weekday: 'short', day: 'numeric', month: 'short' })) + '</h6>' + items.map(function (s) {
                    return '<div class="swl-ops-shift"><strong>' + esc(s.staff_name) + '</strong><br>' + esc(String(s.start_time).slice(0, 5) + '–' + String(s.end_time).slice(0, 5)) + (s.branch_name ? ' · ' + esc(s.branch_name) : '')
                        + '<br>' + OPS.chip(nice(s.status), OPS.statusTone(s.status === 'checked_in' || s.status === 'completed' ? 'ok' : (s.status === 'missed' ? 'failed' : 'pending')))
                        + (canPlan && s.status === 'scheduled' ? ' <button type="button" class="btn btn-sm btn-link shf-cancel" data-id="' + s.id + '">Cancel</button>' : '') + '</div>';
                }).join('') + '</div>';
            }).join(''));
        });
    }
    $(document).on('click', '.shf-nav', function () { week = addDays(week, Number($(this).data('d'))); shifts(); });
    $(document).on('change', '#shf_branch', shifts);
    $(document).on('click', '#shf_save', function () {
        api('save_shift', { user_id: $('#shf_user').val(), branch_id: $('#shf_br').val(), shift_date: $('#shf_date').val(), start_time: $('#shf_start').val(), end_time: $('#shf_end').val(), note: $('#shf_note').val() }, true)
            .then(function (r) { if (OPS.result(r, 'Shift added')) { shifts(); } });
    });
    $(document).on('click', '.shf-cancel', function () { api('cancel_shift', { id: $(this).data('id') }, true).then(function (r) { if (OPS.result(r, 'Shift cancelled')) { shifts(); } }); });
    $(document).on('click', '#shf_copy', function () {
        OPS.confirm('Copy every shift of this week to the next week? Overlapping shifts are skipped.').then(function () {
            api('copy_week', { week_start: week, branch_id: $('#shf_branch').val() || 0 }, true).then(function (r) { OPS.toast(r.copied + ' shifts copied'); week = addDays(week, 7); shifts(); });
        });
    });

    // --------------------------------------------------------------- tasks
    function tasks() {
        if (!$('#tk_rows').length) {
            body('tasks').html('<div class="swl-ops-toolbar"><label for="tk_status" class="sr-only">Show</label>' + OPS.select('tk_status', [['active', 'Open and in progress'], ['done', 'Done'], ['cancelled', 'Cancelled'], ['', 'All']], 'active')
                + '<label for="tk_branch" class="sr-only">Branch</label>' + OPS.select('tk_branch', branchOpts('All branches'), 0) + '<label class="custom-control"><input type="checkbox" class="custom-control-input" id="tk_mine"><span class="custom-control-label">Only mine</span></label></div><div id="tk_rows"></div><div id="tk_form"></div>');
        }
        api('tasks', { status: $('#tk_status').val(), branch_id: $('#tk_branch').val(), mine: $('#tk_mine').is(':checked') ? 1 : 0 }).then(function (r) {
            $('#tk_rows').html(OPS.table([
                { label: 'Task', render: function (t) { return '<strong>' + esc(t.title) + '</strong><div class="swl-ops-small swl-ops-muted">' + esc((M.task_types[t.task_type] || t.task_type) + (t.entity_ref ? ' · ' + t.entity_ref : '') + (Number(t.quantity) > 1 ? ' · ×' + t.quantity : '') + (t.branch_name ? ' · ' + t.branch_name : '')) + '</div>'; } },
                { label: 'Priority', render: function (t) { return OPS.chip(t.priority, t.priority === 'high' ? 'bad' : (t.priority === 'low' ? '' : 'info')); } },
                { label: 'Assigned to', render: function (t) { return esc(t.assignee_name || 'Anyone'); } },
                { label: 'Due', render: function (t) { return esc(t.due_at || '—') + (Number(t.overdue) ? ' ' + OPS.chip('overdue', 'bad') : ''); } },
                { label: 'Status', render: function (t) { return OPS.chip(nice(t.status), t.status === 'done' ? 'ok' : (t.status === 'in_progress' ? 'info' : (t.status === 'cancelled' ? '' : 'warn'))); } },
                { label: '', render: function (t) {
                    if (t.status === 'done' || t.status === 'cancelled') { return ''; }
                    return '<span class="btn-group">' + (t.status === 'open' ? '<button type="button" class="btn btn-sm btn-secondary tk-st" data-id="' + t.id + '" data-s="in_progress">Start</button>' : '')
                        + '<button type="button" class="btn btn-sm btn-secondary tk-st" data-id="' + t.id + '" data-s="done">Done</button>'
                        + (M.can['tasks.manage'] ? '<button type="button" class="btn btn-sm btn-outline-secondary tk-st" data-id="' + t.id + '" data-s="cancelled">Cancel</button>' : '') + '</span>';
                } }
            ], r.rows, 'No tasks.'));
            if (M.can['tasks.manage'] && !$('#tk_title').length) {
                $('#tk_form').html('<hr><h3 class="card-title">New task</h3><div class="row">' + OPS.field('tk_title', 'Task', OPS.input('tk_title', '', 'maxlength="190" placeholder="Receive and label the Monday air delivery"'), 'col-md-6')
                    + OPS.field('tk_type', 'Type', OPS.select('tk_type', Object.keys(M.task_types).map(function (k) { return [k, M.task_types[k]]; }), 'receive'), 'col-md-3')
                    + OPS.field('tk_priority', 'Priority', OPS.select('tk_priority', [['normal', 'Normal'], ['high', 'High'], ['low', 'Low']], 'normal'), 'col-md-3')
                    + OPS.field('tk_assignee', 'Assign to', OPS.select('tk_assignee', [[0, 'Anyone in the branch']].concat(r.assignees.map(function (a) { return [a.id, a.name]; })), 0), 'col-md-4')
                    + OPS.field('tk_br', 'Branch', OPS.select('tk_br', branchOpts('—'), 0), 'col-md-4') + OPS.field('tk_due', 'Due', '<input type="datetime-local" id="tk_due" class="form-control">', 'col-md-4')
                    + OPS.field('tk_ref', 'Reference (tracking, consolidation…)', OPS.input('tk_ref', '', 'maxlength="80"'), 'col-md-4') + OPS.field('tk_qty', 'Quantity', OPS.input('tk_qty', 1, 'type="number" min="1"'), 'col-md-2')
                    + OPS.field('tk_desc', 'Details', '<textarea id="tk_desc" class="form-control" rows="2"></textarea>', 'col-md-6') + '</div><button type="button" class="btn" id="tk_save">Create task</button>');
            }
        });
    }
    $(document).on('change', '#tk_status, #tk_branch, #tk_mine', tasks);
    $(document).on('click', '.tk-st', function () { api('task_status', { id: $(this).data('id'), status: $(this).data('s') }, true).then(function (r) { if (OPS.result(r, 'Updated')) { tasks(); } }); });
    $(document).on('click', '#tk_save', function () {
        api('save_task', { title: $('#tk_title').val(), task_type: $('#tk_type').val(), priority: $('#tk_priority').val(), assignee_id: $('#tk_assignee').val(), branch_id: $('#tk_br').val(),
            due_at: $('#tk_due').val(), entity_ref: $('#tk_ref').val(), quantity: $('#tk_qty').val(), description: $('#tk_desc').val() }, true)
            .then(function (r) { if (OPS.result(r, 'Task created')) { $('#tk_title, #tk_ref, #tk_desc').val(''); tasks(); } });
    });

    // ----------------------------------------------------------- transfers
    function transfers() {
        if (!$('#tr_rows').length) {
            body('transfers').html('<div class="swl-ops-toolbar"><label for="tr_status" class="sr-only">Show</label>' + OPS.select('tr_status', [['open', 'Open'], ['received', 'Received'], ['cancelled', 'Cancelled'], ['', 'All']], 'open') + '</div><div id="tr_rows"></div><div id="tr_detail"></div>'
                + (M.can['transfers.create'] || M.is_admin ? '<hr><h3 class="card-title">New transfer</h3><div class="row">' + OPS.field('tr_from', 'From branch', OPS.select('tr_from', branchOpts('Choose…'), 0), 'col-md-4')
                    + OPS.field('tr_to', 'To branch', OPS.select('tr_to', branchOpts('Choose…'), 0), 'col-md-4') + OPS.field('tr_notes', 'Notes', OPS.input('tr_notes', '', 'maxlength="255"'), 'col-md-4')
                    + OPS.field('tr_items', 'Tracking numbers (scan or paste, one per line)', '<textarea id="tr_items" class="form-control" rows="4"></textarea>', 'col-12') + '</div>'
                    + '<p class="swl-ops-muted">' + (M.transfer_needs_approval ? 'The transfer waits for approval before it can be dispatched.' : 'The transfer can be dispatched straight away.') + '</p><button type="button" class="btn" id="tr_save">Request transfer</button>' : ''));
        }
        api('transfers', { status: $('#tr_status').val() }).then(function (r) {
            $('#tr_rows').html(OPS.table([
                { label: 'Transfer', render: function (t) { return '<button type="button" class="btn btn-link tr-open" data-id="' + t.id + '">' + esc(t.ref) + '</button><div class="swl-ops-small swl-ops-muted">' + esc(t.created_at) + ' · ' + esc(t.requested_name) + '</div>'; } },
                { label: 'Route', render: function (t) { return esc(t.from_name) + ' → ' + esc(t.to_name); } },
                { label: 'Items', render: function (t) { return OPS.num(t.items) + (t.status === 'received' ? ' (' + OPS.num(t.received_items) + ' arrived)' : ''); } },
                { label: 'Status', render: function (t) { return OPS.chip(nice(t.status), t.status === 'received' ? (Number(t.received_items) < Number(t.items) ? 'warn' : 'ok') : (t.status === 'cancelled' ? '' : 'info')); } }
            ], r.rows, 'No transfers.'));
        });
    }
    $(document).on('change', '#tr_status', transfers);
    $(document).on('click', '#tr_save', function () {
        api('create_transfer', { from_branch_id: $('#tr_from').val(), to_branch_id: $('#tr_to').val(), notes: $('#tr_notes').val(), items: $('#tr_items').val() }, true)
            .then(function (r) { if (OPS.result(r, 'Transfer ' + (r.ref || '') + ' requested')) { $('#tr_items').val(''); transfers(); } });
    });
    $(document).on('click', '.tr-open', function () {
        api('transfer', { id: $(this).data('id') }).then(function (r) {
            var t = r.transfer, h = '<hr><h3 class="card-title">Transfer ' + esc(t.ref) + ' · ' + nice(t.status) + '</h3>';
            h += OPS.table([{ label: 'Item', render: function (i) { return r.can_receive ? '<label class="custom-control"><input type="checkbox" class="custom-control-input tr-rcv" value="' + i.id + '" checked><span class="custom-control-label">' + esc(i.entity_ref) + '</span></label>' : esc(i.entity_ref); } },
                { label: 'Type', render: function (i) { return nice(i.entity_type); } }, { label: 'Arrived', render: function (i) { return t.status === 'received' ? (Number(i.received) ? OPS.chip('yes', 'ok') : OPS.chip(i.received_note || 'missing', 'bad')) : '—'; } }], r.items);
            if (r.can_dispatch) { h += '<button type="button" class="btn mt-2 tr-act" data-op="dispatch" data-id="' + t.id + '">Mark as dispatched</button> '; }
            if (r.can_receive) { h += '<p class="swl-ops-muted mt-2">Untick anything that did not arrive.</p><button type="button" class="btn tr-act" data-op="receive" data-id="' + t.id + '">Confirm receipt</button> '; }
            if (t.status === 'requested' || t.status === 'approved') { h += '<button type="button" class="btn btn-outline-secondary mt-2 tr-act" data-op="cancel" data-id="' + t.id + '">Cancel transfer</button>'; }
            $('#tr_detail').html(h);
        });
    });
    $(document).on('click', '.tr-act', function () {
        api('transfer_action', { id: $(this).data('id'), op: $(this).data('op'), received: $('.tr-rcv:checked').map(function () { return this.value; }).get() }, true)
            .then(function (r) { if (OPS.result(r, 'Updated')) { $('#tr_detail').empty(); transfers(); } });
    });

    // ----------------------------------------------------------- approvals
    function approvals() {
        if (!$('#ap_rows').length) {
            body('approvals').html('<div class="swl-ops-toolbar"><label for="ap_status" class="sr-only">Show</label>' + OPS.select('ap_status', [['pending', 'Waiting for a decision'], ['approved', 'Approved'], ['rejected', 'Rejected'], ['', 'All']], 'pending')
                + '<label class="custom-control"><input type="checkbox" class="custom-control-input" id="ap_mine"><span class="custom-control-label">Only my requests</span></label></div><div id="ap_rows"></div>'
                + '<hr><h3 class="card-title">Ask for approval</h3><div class="row">' + OPS.field('ap_kind', 'Type', OPS.select('ap_kind', Object.keys(M.approval_kinds).filter(function (k) { return k !== 'transfer'; }).map(function (k) { return [k, M.approval_kinds[k]]; }), 'expense'), 'col-md-3')
                + OPS.field('ap_title', 'What', OPS.input('ap_title', '', 'maxlength="190"'), 'col-md-5') + OPS.field('ap_amount', 'Amount (if any)', OPS.input('ap_amount', '', 'type="number" min="0" step="0.01"'), 'col-md-2')
                + OPS.field('ap_branch', 'Branch', OPS.select('ap_branch', branchOpts('—'), 0), 'col-md-2') + OPS.field('ap_details', 'Details', '<textarea id="ap_details" class="form-control" rows="2"></textarea>', 'col-12')
                + '</div><button type="button" class="btn" id="ap_save">Send request</button>');
        }
        api('approvals', { status: $('#ap_status').val(), mine: $('#ap_mine').is(':checked') ? 1 : 0 }).then(function (r) {
            $('#ap_rows').html(OPS.table([
                { label: 'Request', render: function (a) { return '<strong>' + esc(a.title) + '</strong><div class="swl-ops-small swl-ops-muted">' + esc((M.approval_kinds[a.kind] || a.kind) + ' · ' + a.requested_name + ' · ' + a.created_at + (a.branch_name ? ' · ' + a.branch_name : '')) + '</div>' + (a.details ? '<div class="swl-ops-small">' + esc(a.details) + '</div>' : ''); } },
                { label: 'Amount', render: function (a) { return a.amount === null ? '—' : OPS.num(a.amount, 2); } },
                { label: 'Status', render: function (a) { return OPS.chip(a.status, OPS.statusTone(a.status)) + (a.decided_name ? '<div class="swl-ops-small swl-ops-muted">' + esc(a.decided_name + ' ' + (a.decided_at || '')) + (a.decision_note ? ': ' + esc(a.decision_note) : '') + '</div>' : ''); } },
                { label: '', render: function (a) { return a.can_decide ? '<span class="btn-group"><button type="button" class="btn btn-sm ap-dec" data-id="' + a.id + '" data-d="approved">Approve</button><button type="button" class="btn btn-sm btn-outline-secondary ap-dec" data-id="' + a.id + '" data-d="rejected">Reject</button></span>' : ''; } }
            ], r.rows, 'Nothing here.'));
        });
    }
    $(document).on('change', '#ap_status, #ap_mine', approvals);
    $(document).on('click', '.ap-dec', function () {
        var id = $(this).data('id'), dec = $(this).data('d'), note = window.prompt(dec === 'approved' ? 'Note (optional)' : 'Why is it rejected?');
        if (note === null) { return; }
        api('decide', { id: id, decision: dec, note: note }, true).then(function (r) { if (OPS.result(r, dec === 'approved' ? 'Approved' : 'Rejected')) { approvals(); } });
    });
    $(document).on('click', '#ap_save', function () {
        api('request_approval', { kind: $('#ap_kind').val(), title: $('#ap_title').val(), amount: $('#ap_amount').val(), branch_id: $('#ap_branch').val(), details: $('#ap_details').val() }, true)
            .then(function (r) { if (OPS.result(r, 'Request sent')) { $('#ap_title, #ap_amount, #ap_details').val(''); approvals(); } });
    });

    // ------------------------------------------------------- announcements
    function announcements() {
        var canPost = M.can['announcements.post'];
        api('announcements', { all: canPost ? 1 : 0 }).then(function (r) {
            var h = r.rows.map(function (a) {
                return '<div class="swl-ops-insight"><div class="d-flex justify-content-between flex-wrap"><b>' + (Number(a.pinned) ? '📌 ' : '') + esc(a.title) + '</b><span class="swl-ops-small swl-ops-muted">' + esc(a.author + ' · ' + a.created_at)
                    + ' · ' + esc(a.audience_type === 'all' ? 'everyone' : (a.audience_type === 'role' ? roleLabel(a.audience_value) : 'branch')) + '</span></div><div class="mt-2">' + esc(a.body).replace(/\n/g, '<br>') + '</div>'
                    + '<div class="swl-ops-small swl-ops-muted mt-2">' + (Number(a.requires_ack) ? OPS.num(a.acknowledged) + ' acknowledged' : OPS.num(a.acknowledged) + ' read') + '</div></div>';
            }).join('') || '<p class="swl-ops-muted">No announcements.</p>';
            if (canPost) {
                h += '<hr><h3 class="card-title">Post an announcement</h3><div class="row">' + OPS.field('an_title', 'Title', OPS.input('an_title', '', 'maxlength="190"'), 'col-md-6')
                    + OPS.field('an_type', 'Who sees it', OPS.select('an_type', M.is_admin ? [['all', 'Everyone'], ['branch', 'One branch'], ['role', 'One job role']] : [['branch', 'One branch']], M.is_admin ? 'all' : 'branch'), 'col-md-3')
                    + OPS.field('an_value', 'Branch / role', '<span id="an_value_box"></span>', 'col-md-3') + OPS.field('an_body', 'Message', '<textarea id="an_body" class="form-control" rows="4" maxlength="8000"></textarea>', 'col-12')
                    + OPS.field('an_exp', 'Show until (optional)', OPS.input('an_exp', '', 'type="date"'), 'col-md-4') + '<div class="col-md-8"><label class="custom-control"><input type="checkbox" class="custom-control-input" id="an_pin"><span class="custom-control-label">Pin to the top</span></label>'
                    + '<label class="custom-control"><input type="checkbox" class="custom-control-input" id="an_ack"><span class="custom-control-label">Everyone must acknowledge</span></label></div></div><button type="button" class="btn" id="an_save">Post</button>';
            }
            body('announcements').html(h);
            anValue();
        });
    }
    function anValue() {
        var t = $('#an_type').val();
        $('#an_value_box').html(t === 'role' ? OPS.select('an_value', Object.keys(M.roles).map(function (k) { return [k, M.roles[k]]; }), 'warehouse_operator')
            : (t === 'branch' ? OPS.select('an_value', branchOpts(), (M.branches[0] || {}).id) : '<span class="swl-ops-muted">—</span>'));
    }
    $(document).on('change', '#an_type', anValue);
    $(document).on('click', '#an_save', function () {
        api('post_announcement', { title: $('#an_title').val(), body: $('#an_body').val(), audience_type: $('#an_type').val(), audience_value: $('#an_value').val() || '', expires_at: $('#an_exp').val(),
            pinned: $('#an_pin').is(':checked') ? 1 : 0, requires_ack: $('#an_ack').is(':checked') ? 1 : 0 }, true).then(function (r) { if (OPS.result(r, 'Posted')) { announcements(); } });
    });

    // --------------------------------------------------------- commissions
    function commissions() {
        api('commissions').then(function (r) {
            var h = '';
            if (r.can_manage) {
                h += '<div class="d-flex justify-content-between flex-wrap align-items-center mb-3"><p class="swl-ops-muted mb-0">Commission is earned on shipments of the agent\'s agency once they are delivered or picked up, and accrued every night (or now).</p><button type="button" class="btn btn-secondary btn-sm" id="cm_accrue">Calculate now</button></div>';
            }
            h += '<h3 class="card-title">Agents</h3>' + OPS.table([{ key: 'name', label: 'Agent' },
                { label: 'Agencies linked', render: function (a) { return a.agency_ids.length ? OPS.num(a.agency_ids.length) : OPS.chip('not linked', 'warn'); } },
                { label: 'Rule', render: function (a) { return esc(a.calc === 'flat' ? OPS.num(a.rate, 2) + ' per shipment' : a.rate + '%') + (a.own ? '' : ' <span class="swl-ops-muted">(default)</span>'); } },
                { label: '', render: function (a) { return '<a class="btn btn-sm btn-secondary" href="agent_portal.php?agent_id=' + a.id + '">Portal</a>'; } }], r.agents, 'No agent accounts. Give an account the "Partner agent" job role under Staff.');
            h += '<h3 class="card-title mt-3">Statements</h3>' + OPS.table([{ key: 'agent_name', label: 'Agent' }, { key: 'period', label: 'Month' }, { label: 'Shipments', render: function (s) { return OPS.num(s.items); } },
                { label: 'Pending', render: function (s) { return OPS.num(s.pending, 2); } }, { label: 'Approved', render: function (s) { return OPS.num(s.approved, 2); } }, { label: 'Paid', render: function (s) { return OPS.num(s.paid, 2); } },
                { label: '', render: function (s) {
                    if (!r.can_manage) { return ''; }
                    return '<span class="btn-group">' + (Number(s.pending) > 0 ? '<button type="button" class="btn btn-sm btn-secondary cm-ap" data-a="' + s.agent_id + '" data-p="' + esc(s.period) + '">Approve</button>' : '')
                        + (Number(s.approved) > 0 ? '<button type="button" class="btn btn-sm cm-pay" data-a="' + s.agent_id + '" data-p="' + esc(s.period) + '">Mark paid</button>' : '') + '</span>';
                } }], r.summary, 'No commission yet.');
            if (r.can_manage) {
                h += '<hr><h3 class="card-title">Commission rule</h3><div class="row align-items-end">' + OPS.field('cr_agent', 'For', OPS.select('cr_agent', [[0, 'All agents (default)']].concat(r.agents.map(function (a) { return [a.id, a.name]; })), 0), 'col-md-4')
                    + OPS.field('cr_calc', 'Calculation', OPS.select('cr_calc', [['percent', 'Percentage of charges'], ['flat', 'Fixed amount per shipment']], r.default_rule.calc), 'col-md-3')
                    + OPS.field('cr_value', 'Value', OPS.input('cr_value', r.default_rule.value, 'type="number" min="0" step="0.01"'), 'col-md-2')
                    + OPS.field('cr_min', 'Only shipments of at least', OPS.input('cr_min', r.default_rule.min_amount, 'type="number" min="0" step="0.01"'), 'col-md-3')
                    + '</div><button type="button" class="btn" id="cr_save">Save rule</button>';
            }
            body('commissions').html(h);
        });
    }
    $(document).on('click', '#cm_accrue', function () { api('accrue_commissions', {}, true).then(function (r) { OPS.toast(r.added + ' shipments added'); commissions(); }); });
    $(document).on('click', '.cm-ap', function () { api('approve_commissions', { agent_id: $(this).data('a'), period: $(this).data('p') }, true).then(function (r) { if (OPS.result(r, r.approved + ' items approved')) { commissions(); } }); });
    $(document).on('click', '.cm-pay', function () {
        var a = $(this).data('a'), p = $(this).data('p'), ref = window.prompt('Payment reference (transfer number, receipt…)');
        if (ref === null) { return; }
        api('pay_commissions', { agent_id: a, period: p, ref: ref }, true).then(function (r) { if (OPS.result(r, r.paid + ' items paid')) { commissions(); } });
    });
    $(document).on('click', '#cr_save', function () {
        api('save_commission_rule', { agent_id: $('#cr_agent').val(), calc: $('#cr_calc').val(), value: $('#cr_value').val(), min_amount: $('#cr_min').val() }, true).then(function (r) { if (OPS.result(r, 'Rule saved')) { commissions(); } });
    });

    // --------------------------------------------------------- performance
    // Visual view: team tiles, output per day, score ranking, one card per person; the full table stays below.
    function ini(n) { return String(n || '?').split(/\s+/).filter(Boolean).slice(0, 2).map(function (w) { return w[0]; }).join('').toUpperCase(); }
    function tone(sc) { return sc === null || sc === undefined ? 'none' : (sc >= 75 ? 'ok' : (sc >= 50 ? 'warn' : 'bad')); }
    function ring(sc, size) {
        var v = sc === null || sc === undefined ? 0 : Math.max(0, Math.min(100, sc));
        return '<span class="pf-ring t-' + tone(sc) + '" style="--v:' + v + ';--s:' + (size || 64) + 'px" role="img" aria-label="Score ' + (sc === null ? 'not enough data' : sc + ' of 100') + '"><b>' + (sc === null ? '—' : sc) + '</b></span>';
    }
    function meter(label, pct, sub) {
        var has = pct !== null && pct !== undefined;
        return '<div class="pf-m"><div class="pf-m-h"><span>' + esc(label) + '</span><b>' + (has ? pct + '%' : '—') + '</b></div><div class="pf-m-bar t-' + (has ? tone(pct) : 'none') + '"><i style="width:' + (has ? pct : 0) + '%"></i></div>' + (sub ? '<small>' + esc(sub) + '</small>' : '') + '</div>';
    }
    function fmtDay(d) { var x = new Date(d + 'T12:00:00'); return x.toLocaleDateString(undefined, { weekday: 'short', day: 'numeric', month: 'short' }); }
    function perfRender(r) {
        var rows = r.rows || [], daily = r.daily || [];
        if (!rows.length) { $('#pf_view').html('<div class="pf-empty">No staff in this selection.</div>'); return; }
        var scored = rows.filter(function (p) { return p.score !== null; });
        var avg = scored.length ? Math.round(scored.reduce(function (a, p) { return a + p.score; }, 0) / scored.length) : null;
        var sum = function (k) { return rows.reduce(function (a, p) { return a + (+p[k] || 0); }, 0); };
        var sh = sum('shipments'), pk = sum('packages'), dv = sum('deliveries'), out = sh + pk + dv;
        var td = sum('tasks_done'), tOn = sum('tasks_on_time'), tDue = sum('tasks_with_due'), tOver = sum('tasks_overdue');
        var shifts = sum('shifts'), att = sum('attended'), onT = sum('on_time'), hrs = sum('hours');
        var pct = function (a, b) { return b ? Math.round(100 * a / b) : null; };
        var seg = function (a) { return out ? (100 * a / out).toFixed(1) : 0; };
        var html = '<div class="pf-kpis">'
            + '<div class="pf-kpi pf-kpi-score">' + ring(avg, 84) + '<div class="pf-kpi-txt"><span class="pf-eb">Team score</span><b class="pf-word">' + (avg === null ? 'Not enough data' : (avg >= 75 ? 'Strong' : (avg >= 50 ? 'Fair' : 'Needs attention'))) + '</b><span class="pf-sub">' + scored.length + ' of ' + rows.length + ' people scored</span></div></div>'
            + '<div class="pf-kpi"><span class="pf-eb">Output</span><b class="pf-big">' + OPS.num(out) + '</b><div class="pf-mix" role="img" aria-label="Shipments ' + sh + ', packages ' + pk + ', deliveries ' + dv + '"><i class="c-sh" style="width:' + seg(sh) + '%" title="Shipments: ' + sh + '"></i><i class="c-pk" style="width:' + seg(pk) + '%" title="Packages: ' + pk + '"></i><i class="c-dv" style="width:' + seg(dv) + '%" title="Deliveries: ' + dv + '"></i></div>'
            + '<div class="pf-leg"><span><i class="c-sh"></i>' + OPS.num(sh) + ' shipments</span><span><i class="c-pk"></i>' + OPS.num(pk) + ' packages</span><span><i class="c-dv"></i>' + OPS.num(dv) + ' deliveries</span></div></div>'
            + '<div class="pf-kpi"><span class="pf-eb">Tasks</span><b class="pf-big">' + OPS.num(td) + ' <small>done</small></b>' + meter('On time', pct(tOn, tDue), tOver ? tOver + ' overdue now' : 'Nothing overdue') + '</div>'
            + '<div class="pf-kpi"><span class="pf-eb">Attendance</span><b class="pf-big">' + OPS.num(att) + '<small> / ' + OPS.num(shifts) + ' shifts</small></b>' + meter('Punctual', pct(onT, att), OPS.num(hrs, 1) + ' hours worked') + '</div>'
            + '</div>';
        // output per day (stacked bars) + score ranking
        var peak = Math.max(1, Math.max.apply(null, daily.map(function (d) { return d.shipments + d.packages + d.deliveries; })));
        var bars = daily.map(function (d, i) {
            var t = d.shipments + d.packages + d.deliveries;
            return '<div class="pf-col' + (i === daily.length - 1 ? ' now' : '') + '" tabindex="0" data-tip="' + esc(fmtDay(d.day) + ': ' + t + ' total · ' + d.shipments + ' shipments · ' + d.packages + ' packages · ' + d.deliveries + ' deliveries') + '">'
                + '<div class="pf-stack" style="height:' + Math.max(t ? 4 : 2, Math.round(100 * t / peak)) + '%">'
                + (t ? '<i class="c-dv" style="flex:' + d.deliveries + '"></i><i class="c-pk" style="flex:' + d.packages + '"></i><i class="c-sh" style="flex:' + d.shipments + '"></i>' : '') + '</div></div>';
        }).join('');
        var step = Math.max(1, Math.ceil(daily.length / 7));
        var axis = daily.map(function (d, i) { return '<span>' + (i % step === 0 || i === daily.length - 1 ? esc(new Date(d.day + 'T12:00:00').toLocaleDateString(undefined, { day: 'numeric', month: 'short' })) : '') + '</span>'; }).join('');
        var rank = rows.slice().sort(function (a, b) { return (b.score === null ? -1 : b.score) - (a.score === null ? -1 : a.score) || b.output - a.output; });
        var topOut = Math.max(1, Math.max.apply(null, rows.map(function (p) { return +p.output || 0; })));
        html += '<div class="pf-row2"><section class="pf-panel"><div class="pf-ph"><h3>Output per day</h3><span class="pf-leg"><span><i class="c-sh"></i>Shipments</span><span><i class="c-pk"></i>Packages</span><span><i class="c-dv"></i>Deliveries</span></span></div>'
            + '<div class="pf-chart" role="img" aria-label="Team output per day">' + bars + '</div><div class="pf-axis">' + axis + '</div></section>'
            + '<section class="pf-panel"><div class="pf-ph"><h3>Ranking</h3><span class="pf-sub">by score, then output</span></div><ol class="pf-rank">'
            + rank.map(function (p, i) {
                return '<li><span class="pf-pos' + (i < 3 ? ' top' : '') + '">' + (i + 1) + '</span>' + avatar(p.name, p.avatar).replace('class="pf-av"', 'class="pf-av sm"') + '<span class="pf-rn"><b>' + esc(p.name) + '</b><span class="pf-rbar"><i style="width:' + Math.round(100 * (+p.output || 0) / topOut) + '%"></i></span></span><span class="pf-rs t-' + tone(p.score) + '">' + (p.score === null ? '—' : p.score) + '</span></li>';
            }).join('') + '</ol></section></div>';
        // one card per person
        html += '<div class="pf-cards">' + rank.map(function (p) {
            var o = (+p.shipments || 0) + (+p.packages || 0) + (+p.deliveries || 0), s2 = function (a) { return o ? (100 * a / o).toFixed(1) : 0; };
            return '<article class="pf-card"><div class="pf-ch">' + avatar(p.name, p.avatar) + '<div class="pf-who"><b>' + esc(p.name) + '</b><span>' + esc(roleLabel(p.job_role) + (p.branch ? ' · ' + p.branch : '')) + '</span></div>' + ring(p.score, 56) + '</div>'
                + '<div class="pf-out"><div class="pf-out-h"><span>Output</span><b>' + OPS.num(o) + '</b></div><div class="pf-mix sm"><i class="c-sh" style="width:' + s2(p.shipments) + '%" title="Shipments: ' + p.shipments + '"></i><i class="c-pk" style="width:' + s2(p.packages) + '%" title="Packages: ' + p.packages + '"></i><i class="c-dv" style="width:' + s2(p.deliveries) + '%" title="Deliveries: ' + p.deliveries + '"></i></div>'
                + '<div class="pf-nums"><span><b>' + OPS.num(p.shipments) + '</b> shipments</span><span><b>' + OPS.num(p.packages) + '</b> packages</span><span><b>' + OPS.num(p.deliveries) + '</b> deliveries</span></div></div>'
                + '<div class="pf-ms">' + meter('Tasks on time', p.on_time_pct, OPS.num(p.tasks_done) + ' done' + (p.tasks_overdue ? ' · ' + p.tasks_overdue + ' overdue' : '')) + meter('Attendance', p.attendance_pct, OPS.num(p.attended) + ' / ' + OPS.num(p.shifts) + ' shifts')
                + meter('Punctual', p.punctual_pct, OPS.num(p.hours, 1) + ' h worked') + '<div class="pf-m"><div class="pf-m-h"><span>Per hour</span><b>' + (p.per_hour === null ? '—' : p.per_hour) + '</b></div><small>output per hour on shift</small></div></div>'
                + (p.tasks_overdue ? '<div class="pf-flag">' + OPS.chip(p.tasks_overdue + ' task' + (p.tasks_overdue > 1 ? 's' : '') + ' overdue', 'bad') + '</div>' : '')
                + '</article>';
        }).join('') + '</div>';
        $('#pf_view').html(html);
        $('#pf_rows').html(OPS.table([
            { label: 'Name', render: function (p) { return '<strong>' + esc(p.name) + '</strong><div class="swl-ops-small swl-ops-muted">' + esc(roleLabel(p.job_role) + (p.branch ? ' · ' + p.branch : '')) + '</div>'; } },
            { label: 'Shipments', render: function (p) { return OPS.num(p.shipments); } }, { label: 'Packages', render: function (p) { return OPS.num(p.packages); } },
            { label: 'Deliveries', render: function (p) { return OPS.num(p.deliveries); } },
            { label: 'Tasks', render: function (p) { return OPS.num(p.tasks_done) + (p.tasks_overdue ? ' ' + OPS.chip(p.tasks_overdue + ' overdue', 'bad') : ''); } },
            { label: 'On time', render: function (p) { return p.on_time_pct === null ? '—' : p.on_time_pct + '%'; } },
            { label: 'Shifts', render: function (p) { return OPS.num(p.attended) + ' / ' + OPS.num(p.shifts); } },
            { label: 'Punctual', render: function (p) { return p.punctual_pct === null ? '—' : p.punctual_pct + '%'; } },
            { label: 'Hours', render: function (p) { return OPS.num(p.hours, 1); } }, { label: 'Per hour', render: function (p) { return p.per_hour === null ? '—' : p.per_hour; } },
            { label: 'Score', render: function (p) { return p.score === null ? '—' : OPS.chip(p.score, p.score >= 75 ? 'ok' : (p.score >= 50 ? 'warn' : 'bad')); } }
        ], rows, 'No staff in this selection.'));
    }
    function performance() {
        if (!$('#pf_rows').length) {
            var t = new Date(), f = new Date(); f.setDate(t.getDate() - 29);
            body('performance').html('<div class="swl-ops-toolbar"><label for="pr_from" class="sr-only">From</label><input type="date" id="pr_from" class="form-control" value="' + f.toISOString().slice(0, 10) + '">'
                + '<label for="pr_to" class="sr-only">To</label><input type="date" id="pr_to" class="form-control" value="' + t.toISOString().slice(0, 10) + '">'
                + '<label for="pr_branch" class="sr-only">Branch</label>' + OPS.select('pr_branch', branchOpts(M.is_admin ? 'All branches' : 'My branches'), 0)
                + '<button type="button" class="btn btn-sm btn-secondary pr-exp" data-f="xlsx">Excel</button><button type="button" class="btn btn-sm btn-secondary pr-exp" data-f="pdf">PDF</button><button type="button" class="btn btn-sm btn-secondary pr-exp" data-f="csv">CSV</button></div>'
                + '<div id="pf_view" class="pf"><p class="swl-ops-muted">Loading…</p></div>'
                + '<details class="pf-details"><summary>All figures</summary><div id="pf_rows"></div></details>'
                + '<p class="swl-ops-muted mt-3">Score (0-100): tasks done on time 35%, shift attendance 25%, punctuality 15%, output compared with the busiest person in the same role 25%. Parts without data are left out.</p>');
        }
        api('performance', { from: $('#pr_from').val(), to: $('#pr_to').val(), branch_id: $('#pr_branch').val() }).then(perfRender);
    }
    // hover / focus tooltip for the output chart
    var pfTip = null;
    $(document).on('mouseenter focus', '.pf-col', function () {
        if (!pfTip) { pfTip = $('<div class="pf-tip" role="status"></div>').appendTo('body'); }
        var r = this.getBoundingClientRect();
        pfTip.text($(this).attr('data-tip')).show();
        var w = pfTip.outerWidth(), h = pfTip.outerHeight();
        pfTip.css({ left: Math.max(8, Math.min(window.innerWidth - w - 8, r.left + r.width / 2 - w / 2)), top: Math.max(8, r.top - h - 8) });
    });
    $(document).on('mouseleave blur', '.pf-col', function () { if (pfTip) { pfTip.hide(); } });
    $(document).on('change', '#pr_from, #pr_to, #pr_branch', performance);
    $(document).on('click', '.pr-exp', function () {
        OPS.download(URL + '?' + $.param({ action: 'export_performance', format: $(this).data('f'), from: $('#pr_from').val(), to: $('#pr_to').val(), branch_id: $('#pr_branch').val() }));
    });

    // ------------------------------------------------------------ activity
    // Who: profile photo, or initials on a colour picked from the name. What: an icon for the kind of action.
    var AV_TONES = ['#6d7cf0', '#2fae8a', '#e39a4a', '#b0466e', '#2a9bc4', '#8a6df0', '#c88a12', '#5b8c3a'];
    function avatar(name, url) {
        var n = String(name || 'System'), h = 0;
        for (var i = 0; i < n.length; i++) { h = (h * 31 + n.charCodeAt(i)) >>> 0; }
        if (url) { return '<span class="pf-av" role="img" aria-label="' + esc(n) + '" style="background-image:url(\'' + encodeURI(url).replace(/'/g, '%27') + '\')"></span>'; }
        return '<span class="pf-av" aria-hidden="true" style="background:' + AV_TONES[h % AV_TONES.length] + '">' + esc(ini(n)) + '</span>';
    }
    function actIcon(a) {
        var v = String(a.verb || '').toLowerCase(), m = String(a.module || '').toLowerCase(), t = (String(a.action_label || '') + ' ' + v).toLowerCase();
        if (a.outcome && a.outcome !== 'ok' && a.outcome !== 'success') { return ['i-alert', 'delete']; }
        if (/skip|password|passkey|permission|role/.test(t) || m === 'security') { return ['i-shield', 'security']; }
        if (v === 'login' || /sign(ed)? in|log ?in/.test(t)) { return ['i-key', 'login']; }
        if (v === 'logout' || /sign(ed)? out|log ?out/.test(t)) { return ['i-logout', 'login']; }
        if (v === 'delete' || /delet|cancel|remov|void/.test(t)) { return ['i-trash', 'delete']; }
        if (v === 'print' || /print|label|waybill/.test(t)) { return ['i-print', 'print']; }
        if (/pay|invoice|charge|refund|commission/.test(t) || m === 'finance' || m === 'billing') { return ['i-dollar', 'money']; }
        if (v === 'notify' || /send|sent|whatsapp|sms|e-?mail|notif/.test(t)) { return ['i-send', 'notify']; }
        if (v === 'pickup' || /pick ?up|hand(ed)? ?over|deliver/.test(t)) { return ['i-truck', 'move']; }
        if (/transfer|move|consolidat/.test(t) || m === 'consolidations') { return ['i-layers', 'move']; }
        if (/export|download/.test(t)) { return ['i-download', 'print']; }
        if (/upload|import|attach/.test(t)) { return ['i-upload', 'update']; }
        if (v === 'create' || /creat|add|regist|raised|new /.test(t)) { return ['i-plus', 'create']; }
        if (v === 'view' || /view|open|search/.test(t)) { return ['i-eye', 'print']; }
        if (m === 'automations') { return ['i-bolt', 'update']; }
        if (m === 'settings') { return ['i-cog', 'update']; }
        return ['i-edit', 'update'];
    }
    function activity() {
        if (!$('#ac_rows').length) {
            body('activity').html('<div class="swl-ops-toolbar"><label for="av_branch" class="sr-only">Branch</label>' + OPS.select('av_branch', branchOpts(M.is_admin ? 'All staff' : 'My branches'), 0)
                + '<span id="av_user_box"></span><label for="av_q" class="sr-only">Search</label><input id="av_q" type="search" class="form-control" placeholder="Search what happened"></div><div id="ac_rows"></div>');
            staffCache ? $('#av_user_box').html('<label for="av_user" class="sr-only">Person</label>' + OPS.select('av_user', [[0, 'Everyone']].concat(staffCache.map(function (u) { return [u.id, u.name]; })), 0))
                : api('staff').then(function (r) { staffCache = r.rows; $('#av_user_box').html('<label for="av_user" class="sr-only">Person</label>' + OPS.select('av_user', [[0, 'Everyone']].concat(r.rows.map(function (u) { return [u.id, u.name]; })), 0)); }, function () {});
        }
        api('activity', { branch_id: $('#av_branch').val(), user_id: $('#av_user').val() || 0, q: $('#av_q').val() }).then(function (r) {
            $('#ac_rows').html(OPS.table([{ key: 'created_at', label: 'When' }, { label: 'Who', render: function (a) {
                    return '<div class="ac-who">' + avatar(a.actor_name, a.avatar) + '<div><strong>' + esc(a.actor_name || 'System') + '</strong><div class="swl-ops-small swl-ops-muted">' + esc(a.role_name || '') + '</div></div></div>'; } },
                { label: 'What', render: function (a) { var ic = actIcon(a); return '<div class="ac-what"><span class="ac-ic t-' + ic[1] + '" title="' + esc(a.verb || '') + '"><i class="ic ic-sm ' + ic[0] + '" aria-hidden="true"></i></span><div><strong>' + esc(a.action_label) + '</strong><div class="swl-ops-small">' + esc(a.summary || '') + '</div></div></div>'; } },
                { label: 'Record', render: function (a) { return esc(a.entity_label || ''); } },
                { label: 'Result', render: function (a) { return a.outcome && a.outcome !== 'ok' && a.outcome !== 'success' ? OPS.chip(a.outcome, 'bad') : ''; } }, { key: 'ip', label: 'IP' }], r.rows, 'No activity found.'));
        });
    }
    $(document).on('change', '#av_branch, #av_user', activity);
    $(document).on('input', '#av_q', OPS.debounce(activity, 400));

    var loaders = { branches: branches, staff: staff, access: access, shifts: shifts, tasks: tasks, transfers: transfers, approvals: approvals, announcements: announcements,
        commissions: commissions, performance: performance, activity: activity };
    function refreshMeta() { return api('meta').then(function (r) { M = r; }); }
    $(function () {
        refreshMeta().then(function () {
            if (!M.can['commissions.view']) { $('[data-tab="commissions"]').remove(); }
            if (!M.can['reports.branch']) { $('[data-tab="performance"]').remove(); }
            if (!M.can['activity.view']) { $('[data-tab="activity"]').remove(); }
            if (!M.can['staff.view'] && !M.can['staff.manage']) { $('[data-tab="staff"]').remove(); }
            $('.sh-g').each(function () { if (!$(this).find('[data-tab]').length) { $(this).remove(); } });
            OPS.tabs('sh', function (k) { if (!loaded[k] && loaders[k]) { loaded[k] = true; loaders[k](); } });
        });
    });
})(window.jQuery);
