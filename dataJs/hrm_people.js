"use strict";

// ============================================================================
// HR & Payroll, people operations (views of hrm.php): attendance & office
// sign-in, performance, training, discipline & grievance, exits & final
// settlement, insights; plus Settings › Office locations. Uses the helpers
// dataJs/hrm_hub.js exposes on window.HRM, and dataJs/hrm_charts.js (HC).
// ============================================================================

(function ($) {
    var H = window.HRM, OPS = window.OPS, HC = window.HC, esc = OPS.esc;
    if (!H) { return; }
    var api = H.api, F = H.F, card = H.card, kpi = H.kpi, mount = H.mount, chip = H.chip, nice = H.nice, person = H.person, opts = H.opts, mp = H.mp, pes = H.pes;
    var can = function (p) { return H.can(p); };
    var dt = function (s) { return s ? esc(String(s).slice(0, 16).replace('T', ' ')) : '—'; };
    var hm = function (m) { m = Number(m) || 0; return Math.floor(m / 60) + 'h ' + String(m % 60).padStart(2, '0') + 'm'; };

    // ================================================================ ATTENDANCE
    var attF = {};
    H.loaders.attendance = function () {
        api('attendance', attF).then(function (r) {
            var c = r.config, L = H.M.lookups;
            var present = r.today.filter(function (t) { return t.first_in; }).length, onLeave = r.today.filter(function (t) { return Number(t.on_leave) > 0; }).length;
            var denied = r.rows.filter(function (x) { return x.status === 'denied'; }).length;
            var mins = r.rows.filter(function (x) { return x.status !== 'denied'; }).reduce(function (s, x) { return s + (Number(x.minutes) || 0); }, 0);
            var rule = '<div class="swl-ops-banner ' + (c.geo ? 'is-info' : '') + '">' + (c.geo ? 'Office sign-in is <b>on</b>: staff sign in within ' + esc(c.radius_m) + ' m of their office.' : 'Office sign-in is <b>off</b>.')
                + ' Idle logout is <b>' + (c.idle ? 'on (' + esc(c.idle_minutes) + ' min)' : 'off') + '</b>. Administrators and super administrators are never affected.'
                + (r.offices_missing ? ' <b>' + r.offices_missing + ' office(s) have no location yet</b> — set them in HR settings › Office locations.' : '')
                + (can('hr_settings') ? ' <a href="hrm.php?view=settings#offices">Change</a>' : '') + '</div>';
            var h = rule + '<div class="hrm-kpis" style="margin-top:12px">' + kpi('Signed in today', present + ' / ' + r.staff, 'active employees', '', true) + kpi('Working right now', HC.fmt(r.active_now), 'open office sessions')
                + kpi('On leave today', onLeave, '') + kpi('Refused sign-ins', denied, 'outside the radius or no location', '', false, denied ? 'var(--red)' : 'var(--green)') + kpi('Hours in range', HC.fmt(mins / 60, 1), esc(r.from) + ' to ' + esc(r.to)) + '</div>'
                + '<div class="hrm-grid" style="margin-top:12px"><div class="c8">' + card('Daily attendance', 'People signed in and refused attempts', HC.columns(r.by_day.map(function (d) { return d.label; }), [{ name: 'Present', values: r.by_day.map(function (d) { return Number(d.present); }) },
                    { name: 'Refused', values: r.by_day.map(function (d) { return Number(d.denied); }) }], { title: 'Daily attendance', shortLabel: function (l) { return l.slice(5); }, empty: 'No sign-ins in this range yet' })) + '</div>'
                + '<div class="c4">' + card('Today', new Date().toLocaleDateString(), '<ul class="hrm-alerts" style="max-height:300px">' + r.today.map(function (t, i) {
                    return '<li>' + person(t.name, t.branch_name || '', t.user_id) + '<span style="margin-left:auto">' + (Number(t.on_leave) ? OPS.chip('leave', 'info') : t.first_in ? OPS.chip('in ' + String(t.first_in).slice(11, 16), 'ok') : OPS.chip('not in', 'warn')) + '</span></li>';
                }).join('') + '</ul>') + '</div>'
                + '<div class="c12">' + card('Sign-in log', 'Every work session and refused attempt, with the distance from the office',
                    '<div class="swl-ops-toolbar"><input type="date" class="form-control" id="att_from" value="' + esc(r.from) + '"><input type="date" class="form-control" id="att_to" value="' + esc(r.to) + '">'
                    + OPS.select('att_branch', opts(L.branches, 'All offices'), attF.branch_id || '') + OPS.select('att_status', [['', 'Any result'], ['ok', 'Signed in'], ['denied', 'Refused'], ['exempt', 'No office set']], attF.status || '') + '</div>'
                    + OPS.table([{ label: 'Staff', render: function (x) { return person(x.name, x.branch_name || '', x.user_id); } }, { label: 'Date', key: 'work_date' },
                        { label: 'In', render: function (x) { return dt(x.sign_in_at).slice(11); } }, { label: 'Out', render: function (x) { return x.status === 'denied' ? '—' : x.sign_out_at ? dt(x.sign_out_at).slice(11) + ' <span class="swl-ops-small swl-ops-muted">' + nice(x.sign_out_reason) + '</span>' : OPS.chip('working', 'ok'); } },
                        { label: 'Time', render: function (x) { return x.minutes !== null ? hm(x.minutes) : '—'; } },
                        { label: 'Distance', render: function (x) { return x.distance_m !== null ? (Number(x.distance_m) >= 1000 ? esc((x.distance_m / 1000).toFixed(1)) + ' km' : esc(x.distance_m) + ' m') + (x.accuracy_m ? ' <span class="swl-ops-small swl-ops-muted">±' + esc(x.accuracy_m) + '</span>' : '') : '—'; } },
                        { label: 'Result', render: function (x) { return x.status === 'denied' ? OPS.chip('refused: ' + nice(x.note), 'bad') : x.status === 'exempt' ? OPS.chip('no office set', 'info') : OPS.chip('ok', 'ok'); } }], r.rows.slice(0, 300), 'No sign-ins in this range.')) + '</div></div>';
            mount('attendance', h);
        });
    };
    $(document).on('change', '#att_from,#att_to,#att_branch,#att_status', function () { attF = { from: $('#att_from').val(), to: $('#att_to').val(), branch_id: $('#att_branch').val(), status: $('#att_status').val() }; H.loaders.attendance(); });

    // Settings › Office locations
    H.settingsHooks.offices = function (out) {
        api('branch_geo').then(function (r) {
            out('<div class="swl-ops-banner is-info">Staff sign in for work within the radius of an office they are assigned to. Stand in the office and press <b>Use my location</b>, or paste the coordinates from Google Maps (right-click the building › the two numbers). Switch the rule on or off in <b>Work sign-in &amp; security</b>.</div><br>'
                + card('Office locations', 'One row per branch / office from Staff & Branches', OPS.table([{ label: 'Office', render: function (b) { return '<b>' + esc(b.name) + '</b> <span class="swl-ops-muted">' + esc(b.code) + '</span><div class="swl-ops-small swl-ops-muted">' + esc((b.city || '') + (b.country_name ? ' · ' + b.country_name : '')) + ' · ' + esc(b.staff) + ' staff</div>'; } },
                    { label: 'Location', render: function (b) { return b.lat !== null ? '<span class="hrm-mono">' + esc(Number(b.lat).toFixed(6)) + ', ' + esc(Number(b.lng).toFixed(6)) + '</span> <a target="_blank" rel="noopener" href="https://www.google.com/maps?q=' + esc(b.lat) + ',' + esc(b.lng) + '">map</a>' : OPS.chip('not set', 'warn'); } },
                    { label: 'Radius', render: function (b) { return b.radius_m ? esc(b.radius_m) + ' m' : '<span class="swl-ops-muted">default</span>'; } },
                    { label: '', render: function (b) { return '<button class="btn btn-sm btn-secondary geo-edit" data-row="' + esc(JSON.stringify(b)) + '">Set location</button>'; } }], r.rows, 'No branches yet. Add them in Staff & Branches.'))
                + '<div id="geo_form"></div>');
        });
    };
    $(document).on('click', '.geo-edit', function () {
        var b = $(this).data('row');
        $('#geo_form').html(card('Location of ' + b.name, 'Leave both empty to remove it', F.form('save_branch_geo', 'geoSaved', F.hidden('branch_id', b.branch_id) + F.input('lat', 'Latitude', b.lat, 'inputmode="decimal" placeholder="5.6037"')
            + F.input('lng', 'Longitude', b.lng, 'inputmode="decimal" placeholder="-0.1870"') + F.input('radius_m', 'Radius (m, empty = default)', b.radius_m, 'type="number" min="10" max="2000"')
            + '<div class="col-md-12"><button type="button" class="btn btn-secondary" id="geo_here">Use my location</button> <span class="swl-ops-small swl-ops-muted" id="geo_note"></span></div>', 'Save location')));
        $('#geo_form')[0].scrollIntoView({ behavior: 'smooth' });
    });
    $(document).on('click', '#geo_here', function () {
        if (!navigator.geolocation) { OPS.toast('This browser cannot read the location', 'error'); return; }
        $('#geo_note').text('Reading location…');
        navigator.geolocation.getCurrentPosition(function (p) {
            $('#f_lat').val(p.coords.latitude.toFixed(7)); $('#f_lng').val(p.coords.longitude.toFixed(7));
            $('#geo_note').text('Accuracy about ' + Math.round(p.coords.accuracy) + ' m' + (p.coords.accuracy > 50 ? ' — not precise; try again near a window or use the map coordinates.' : '.'));
        }, function () { $('#geo_note').text('Location blocked or unavailable.'); }, { enableHighAccuracy: true, timeout: 20000, maximumAge: 0 });
    });
    H.after.geoSaved = function () { H.refresh(); };

    // ================================================================ PERFORMANCE
    var cycleId = null;
    H.loaders.performance = function () {
        api('cycles').then(function (c) {
            var mgr = can('performance_manage');
            cycleId = cycleId || (c.rows[0] || {}).id || null;
            var head = '<div class="swl-ops-toolbar">' + (c.rows.length ? OPS.select('pf_cycle', c.rows.map(function (x) { return [x.id, x.name + ' · ' + x.status]; }), cycleId) : '') + '<span style="flex:1"></span>'
                + (mgr ? '<button class="btn" id="pf_new">New appraisal cycle</button>' : '') + '</div>';
            if (!cycleId) { mount('performance', head + '<div class="hc-empty">No appraisal cycle yet.' + (mgr ? ' Start one to create a review for every employee.' : '') + '</div>'); return; }
            var cy = c.rows.filter(function (x) { return String(x.id) === String(cycleId); })[0];
            $.when(api('appraisals', { cycle_id: cycleId, scope: 'all' }), api('appraisals', { cycle_id: cycleId, scope: 'mine' })).then(function (a, b) {
                var rows = (a.rows || a[0].rows), mine = (b.rows || b[0].rows);
                var fin = rows.filter(function (x) { return x.status === 'final'; });
                var dist = {}; fin.forEach(function (x) { dist[x.rating] = (dist[x.rating] || 0) + 1; });
                var h = head + '<div class="hrm-kpis">' + kpi(cy.name, (cy.done || 0) + ' / ' + (cy.total || 0), 'reviews final', '', true) + kpi('Average score', cy.avg_score ? cy.avg_score + ' / 5' : '—', 'final reviews')
                    + kpi('Period', esc(cy.period_start) + ' → ' + esc(cy.period_end), cy.status) + '</div>'
                    + '<div class="hrm-grid" style="margin-top:12px"><div class="c4">' + card('Ratings', '', HC.donut(Object.keys(dist).map(function (k) { return { label: k, value: dist[k] }; }), { centerLabel: 'final', empty: 'No final reviews yet' })) + '</div>'
                    + '<div class="c8">' + card('Scores', 'Final reviews, 1 to 5', HC.hbars(fin.slice().sort(function (x, y) { return y.score - x.score; }).slice(0, 15).map(function (x) { return { label: x.name, value: Number(x.score) }; }), { decimals: 2, multi: true, empty: 'No final reviews yet' })) + '</div>'
                    + (mine.length ? '<div class="c12">' + card('My review', 'Rate yourself 1-5 on each KPI, then your manager scores it', '<button class="btn btn-sm pf-open" data-id="' + mine[0].id + '" data-mode="self">Open my review</button> ' + chip(mine[0].status)) + '</div>' : '')
                    + '<div class="c12">' + card(mgr ? 'All reviews' : 'Reviews I give', '', OPS.table([{ label: 'Employee', render: function (x) { return person(x.name, (x.job_title || '') + (x.department_name ? ' · ' + x.department_name : ''), x.user_id); } },
                        { label: 'Reviewer', render: function (x) { return esc(x.reviewer_name || '—'); } }, { label: 'Status', render: function (x) { return chip(x.status === 'final' ? 'completed' : x.status).replace('completed', 'final'); } },
                        { label: 'Score', render: function (x) { return x.score ? '<b>' + esc(x.score) + '</b> <span class="swl-ops-muted">' + esc(x.rating || '') + '</span>' : '—'; } },
                        { label: 'Increment', render: function (x) { return x.increment_pct !== null ? esc(x.increment_pct) + '%' : '—'; } },
                        { label: '', render: function (x) { return Number(x.user_id) === Number(H.M.me) ? '' : '<button class="btn btn-sm btn-secondary pf-open" data-id="' + x.id + '" data-mode="review">' + (x.status === 'final' ? 'View' : 'Score') + '</button>'; } }],
                        mgr ? rows : rows.filter(function (x) { return Number(x.reviewer_id) === Number(H.M.me); }), 'Nothing to review.')
                        + (mgr && cy.status === 'open' ? '<div style="margin-top:10px"><button class="btn btn-secondary pf-close" data-id="' + cy.id + '">Close this cycle</button></div>' : '')) + '</div></div>';
                mount('performance', h);
                H.perfRows = rows.concat(mine);
            });
        });
    };
    $(document).on('change', '#pf_cycle', function () { cycleId = this.value; H.loaders.performance(); });
    $(document).on('click', '.pf-close', function () { var id = $(this).data('id'); OPS.confirm('Close this cycle? Reviews can no longer be changed.').then(function () { api('cycle_close', { id: id }, true).then(function (r) { OPS.result(r) && H.loaders.performance(); }); }); });
    $(document).on('click', '#pf_new', function () {
        var y = new Date().getFullYear();
        H.openDialog('New appraisal cycle', '<form id="pf_form"><div class="row">' + F.input('name', 'Name', y + ' annual review', '', 'col-md-6') + F.date('period_start', 'From', y + '-01-01', 'col-md-3') + F.date('period_end', 'To', y + '-12-31', 'col-md-3') + '</div>'
            + '<p class="hrm-section-title">KPIs (weights add up to 100)</p><table class="table table-sm"><thead><tr><th>KPI</th><th>Weight</th><th></th></tr></thead><tbody id="pf_kpis">'
            + [['Quality of work', 30], ['Productivity and targets', 30], ['Attendance and punctuality', 15], ['Teamwork and conduct', 15], ['Customer focus', 10]].map(kpiRow).join('')
            + '</tbody></table><div class="btn-group"><button type="button" class="btn btn-secondary" id="pf_add">Add KPI</button><button type="submit" class="btn">Open the cycle</button></div></form>');
    });
    function kpiRow(k) { return '<tr><td><input class="form-control pk-n" value="' + esc(k[0]) + '"></td><td style="width:110px"><input class="form-control pk-w" value="' + esc(k[1]) + '" inputmode="decimal"></td><td><button type="button" class="btn btn-sm btn-secondary pk-del">×</button></td></tr>'; }
    $(document).on('click', '#pf_add', function () { $('#pf_kpis').append(kpiRow(['', 10])); });
    $(document).on('click', '.pk-del', function () { $(this).closest('tr').remove(); });
    $(document).on('submit', '#pf_form', function (e) {
        e.preventDefault();
        var k = $('#pf_kpis tr').map(function () { return { name: $(this).find('.pk-n').val(), weight: Number($(this).find('.pk-w').val()) || 0 }; }).get().filter(function (x) { return x.name; });
        var d = {}; $(this).serializeArray().forEach(function (x) { d[x.name] = x.value; }); d.kpis = JSON.stringify(k);
        api('cycle_create', d, true).then(function (r) { if (OPS.result(r, r.message)) { cycleId = r.id; H.closeDialog(); H.loaders.performance(); } });
    });
    $(document).on('click', '.pf-open', function () {
        var id = $(this).data('id'), mode = $(this).data('mode'), a = (H.perfRows || []).filter(function (x) { return String(x.id) === String(id); })[0];
        if (!a) { return; }
        var ro = a.status === 'final' || a.cycle_status !== 'open';
        var scoreSel = function (name, v, dis) { return '<select class="custom-select" data-k="' + name + '"' + (dis ? ' disabled' : '') + '>' + [['', '—'], [1, '1 Poor'], [2, '2 Fair'], [3, '3 Good'], [4, '4 Very good'], [5, '5 Excellent']].map(function (o) { return '<option value="' + o[0] + '"' + (String(o[0]) === String(v == null ? '' : Math.round(v)) ? ' selected' : '') + '>' + o[1] + '</option>'; }).join('') + '</select>'; };
        var rows = (a.kpis || []).map(function (k, i) {
            return '<tr data-i="' + i + '"><td><b>' + esc(k.name) + '</b><div class="swl-ops-small swl-ops-muted">Weight ' + esc(k.weight) + '%' + (k.target ? ' · target: ' + esc(k.target) : '') + '</div></td><td>' + scoreSel('self', k.self, ro || mode !== 'self') + '</td><td>' + scoreSel('score', k.score, ro || mode === 'self') + '</td></tr>';
        }).join('');
        H.openDialog((mode === 'self' ? 'My review — ' : 'Review — ') + a.name, '<table class="table"><thead><tr><th>KPI</th><th>Self</th><th>Manager</th></tr></thead><tbody id="pf_rows">' + rows + '</tbody></table>'
            + '<div class="row">' + OPS.field('pf_self', 'Employee comments', '<textarea class="form-control" id="pf_self"' + (ro || mode !== 'self' ? ' readonly' : '') + '>' + esc(a.self_comment || '') + '</textarea>', 'col-md-6')
            + OPS.field('pf_rev', 'Manager comments', '<textarea class="form-control" id="pf_rev"' + (ro || mode === 'self' ? ' readonly' : '') + '>' + esc(a.reviewer_comment || '') + '</textarea>', 'col-md-6')
            + (mode !== 'self' && !ro ? OPS.field('pf_inc', 'Increment % (empty = from the rating)', '<input class="form-control" id="pf_inc" inputmode="decimal">', 'col-md-4') + OPS.field('pf_bonus', 'Bonus (GHS, optional)', '<input class="form-control" id="pf_bonus" inputmode="decimal">', 'col-md-4')
                + '<div class="col-md-4"><label class="custom-control" style="margin-top:30px"><input type="checkbox" class="custom-control-input" id="pf_prop"><span class="custom-control-label">Propose the increment as a salary change</span></label></div>' : '') + '</div>'
            + (a.score ? '<div class="swl-ops-banner is-info">Score <b>' + esc(a.score) + '</b> — ' + esc(a.rating || '') + (a.increment_pct !== null ? ' · increment ' + esc(a.increment_pct) + '%' : '') + '</div>' : '')
            + (ro ? '' : '<div class="btn-group" style="margin-top:12px">' + (mode === 'self' ? '<button class="btn pf-save" data-mode="self" data-id="' + a.id + '">Save my review</button>'
                : '<button class="btn btn-secondary pf-save" data-mode="review" data-id="' + a.id + '">Save scores</button><button class="btn pf-save" data-mode="final" data-id="' + a.id + '">Finalise review</button>') + '</div>'), true);
    });
    $(document).on('click', '.pf-save', function () {
        var mode = $(this).data('mode'), kpis = [];
        $('#pf_rows tr').each(function () { kpis[$(this).data('i')] = { self: $(this).find('[data-k=self]').val(), score: $(this).find('[data-k=score]').val() }; });
        api('appraisal_save', { id: $(this).data('id'), mode: mode, kpis: JSON.stringify(kpis), self_comment: $('#pf_self').val(), reviewer_comment: $('#pf_rev').val(), increment_pct: $('#pf_inc').val() || '',
            bonus_amount: $('#pf_bonus').val() || '', propose_increment: $('#pf_prop').is(':checked') ? 1 : '' }, true).then(function (r) { if (OPS.result(r, r.message)) { H.closeDialog(); H.loaders.performance(); } });
    });

    // ================================================================ TRAINING
    H.loaders.training = function () {
        api('trainings').then(function (r) {
            var mgr = can('training_manage'), soon = new Date(Date.now() + 60 * 864e5).toISOString().slice(0, 10);
            var all = [].concat.apply([], r.rows.map(function (t) { return t.attendees.map(function (a) { return $.extend({ title: t.title }, a); }); }));
            var expiring = all.filter(function (a) { return a.certificate_expiry && a.certificate_expiry <= soon; }), bonds = all.filter(function (a) { return a.bond_end && a.bond_end >= H.today(); });
            var cost = r.rows.filter(function (t) { return t.status !== 'cancelled'; }).reduce(function (s, t) { return s + Number(t.cost); }, 0);
            var h = '<div class="hrm-kpis">' + kpi('Courses', r.rows.length, r.rows.filter(function (t) { return t.status === 'planned'; }).length + ' planned', '', true) + kpi('Training spend', mp(cost), '') + kpi('Certificates expiring', expiring.length, 'within 60 days', '', false, expiring.length ? 'var(--hc-2)' : 'var(--green)')
                + kpi('Active training bonds', bonds.length, 'leaving early may mean repayment') + '</div><div class="hrm-grid" style="margin-top:12px"><div class="c' + (mgr ? '8' : '12') + '">'
                + card('Training calendar', '', r.rows.length ? r.rows.map(function (t) {
                    return '<div class="hrm-card" style="margin-bottom:10px"><div class="hrm-card-head"><div><h3>' + esc(t.title) + '</h3><p class="hrm-sub">' + esc([t.provider, t.location, (t.start_date || '') + (t.end_date && t.end_date !== t.start_date ? ' → ' + t.end_date : '')].filter(Boolean).join(' · '))
                        + (Number(t.bond_months) ? ' · bond ' + t.bond_months + ' months' : '') + ' · ' + mp(t.cost) + '</p></div>' + chip(t.status === 'done' ? 'completed' : t.status) + '</div>'
                        + OPS.table([{ label: 'Attendee', render: function (a) { return esc(a.name); } }, { label: 'Result', render: function (a) { return mgr ? OPS.select('tm_' + t.id + '_' + a.user_id, ['invited', 'attended', 'absent', 'passed', 'failed'].map(function (x) { return [x, x]; }), a.status, 'class="custom-select tr-mark" data-t="' + t.id + '" data-u="' + a.user_id + '"') : chip(a.status); } },
                            { label: 'Certificate until', render: function (a) { return esc(a.certificate_expiry || '—'); } }, { label: 'Bond until', render: function (a) { return esc(a.bond_end || '—'); } }], t.attendees, 'Nobody invited yet.') + '</div>';
                }).join('') : '<div class="hc-empty">No training planned yet.</div>') + '</div>'
                + (mgr ? '<div class="c4">' + card('Plan a course', 'Invite people now or later', F.form('training_save', 'trSaved', F.input('title', 'Title', '', '', 'col-md-12') + F.input('provider', 'Provider', '', '', 'col-md-6') + F.input('category', 'Category', '', '', 'col-md-6')
                    + F.date('start_date', 'From', '', 'col-md-6') + F.date('end_date', 'To', '', 'col-md-6') + F.input('location', 'Location', '', '', 'col-md-12') + F.money('cost', 'Cost (GHS)', '', 'col-md-6')
                    + F.input('bond_months', 'Training bond (months)', '0', 'type="number" min="0"', 'col-md-6') + F.input('certificate_months', 'Certificate valid (months)', '0', 'type="number" min="0"', 'col-md-6')
                    + OPS.field('f_users', 'Invite', '<select multiple class="custom-select" name="user_ids[]" id="f_users" style="height:140px">' + (H.M.lookups.staff || []).map(function (s) { return '<option value="' + s.id + '">' + esc(s.name) + '</option>'; }).join('') + '</select>', 'col-md-12'), 'Save course')) + '</div>' : '')
                + '</div>';
            mount('training', h);
        });
    };
    H.after.trSaved = function () { H.loaders.training(); };
    $(document).on('change', '.tr-mark', function () { api('training_mark', { training_id: $(this).data('t'), user_id: $(this).data('u'), status: this.value }, true).then(function (r) { OPS.result(r) && H.loaders.training(); }); });

    // ================================================================ CASES
    var caseStatus = 'open';
    H.loaders.cases = function () {
        api('cases', { status: caseStatus }).then(function (r) {
            var L = H.M.lookups;
            var h = '<div class="swl-ops-toolbar"><div class="hrm-subtabs" style="margin:0">' + [['open', 'Open'], ['closed', 'Closed'], ['', 'All']].map(function (t) { return '<button type="button" data-cs="' + t[0] + '" aria-selected="' + (t[0] === caseStatus ? 'true' : 'false') + '">' + t[1] + '</button>'; }).join('')
                + '</div><span class="swl-ops-muted swl-ops-small">Confidential: only people with the cases permission see this page.</span></div><div class="hrm-grid"><div class="c8">'
                + card('Cases', '', r.rows.length ? r.rows.map(function (c) {
                    return '<div class="hrm-card" style="margin-bottom:10px"><div class="hrm-card-head"><div><h3>#' + c.id + ' ' + esc(c.title) + '</h3><p class="hrm-sub">' + esc(c.name) + ' · ' + nice(c.kind) + (c.category ? ' · ' + esc(c.category) : '') + ' · opened ' + dt(c.opened_at) + (c.assigned_name ? ' · handled by ' + esc(c.assigned_name) : '') + '</p></div>'
                        + '<div>' + OPS.chip(c.severity, c.severity === 'high' ? 'bad' : c.severity === 'low' ? 'info' : 'warn') + ' ' + chip(c.status === 'closed' ? 'completed' : c.status).replace('completed', 'closed') + '</div></div>'
                        + (c.details ? '<p>' + esc(c.details) + '</p>' : '') + '<ul class="swl-ops-list">' + c.notes.map(function (n) { return '<li><span class="swl-ops-small swl-ops-muted">' + dt(n.at) + ' · ' + esc(n.by) + '</span><br>' + esc(n.text) + '</li>'; }).join('') + '</ul>'
                        + (c.outcome ? '<div class="swl-ops-banner is-info">Outcome: ' + esc(c.outcome) + (c.sanction ? ' · ' + esc(c.sanction) : '') + '</div>' : '')
                        + (c.status !== 'closed' ? '<details><summary>Update</summary>' + F.form('case_save', 'caseSaved', F.hidden('id', c.id) + F.select('status', 'Status', [['open', 'Open'], ['investigating', 'Investigating'], ['hearing', 'Hearing'], ['closed', 'Closed']], c.status)
                            + F.select('sanction', 'Sanction', [['', '—'], ['none', 'No action'], ['verbal_warning', 'Verbal warning'], ['written_warning', 'Written warning'], ['final_warning', 'Final warning'], ['suspension', 'Suspension'], ['dismissal', 'Dismissal'], ['resolved', 'Grievance resolved']], c.sanction || '')
                            + F.select('assigned_to', 'Handled by', opts(L.staff, '—'), c.assigned_to) + F.input('outcome', 'Outcome (needed to close)', c.outcome || '', '', 'col-md-12') + F.area('note', 'Add to the trail', ''), 'Save') + '</details>' : '') + '</div>';
                }).join('') : '<div class="hc-empty">No cases.</div>') + '</div><div class="c4">'
                + card('Open a case', '', F.form('case_save', 'caseSaved', F.select('user_id', 'Employee', opts(L.staff, null), '', 'col-md-12') + F.select('kind', 'Kind', [['discipline', 'Discipline'], ['grievance', 'Grievance (raised by the employee)']], 'discipline', 'col-md-12')
                    + F.input('category', 'Category (lateness, misconduct, harassment…)', '', '', 'col-md-12') + F.input('title', 'Title', '', '', 'col-md-12') + F.select('severity', 'Severity', [['low', 'Low'], ['medium', 'Medium'], ['high', 'High']], 'medium', 'col-md-12')
                    + F.select('assigned_to', 'Handled by', opts(L.staff, '—'), '', 'col-md-12') + F.area('details', 'Details', ''), 'Open case')) + '</div></div>';
            mount('cases', h);
        });
    };
    H.after.caseSaved = function () { H.loaders.cases(); };
    $(document).on('click', '[data-cs]', function () { caseStatus = $(this).data('cs'); H.loaders.cases(); });

    // ================================================================ EXITS
    H.loaders.exits = function () {
        api('exits').then(function (r) {
            var L = H.M.lookups, open = r.rows.filter(function (x) { return ['completed', 'cancelled'].indexOf(x.status) === -1; });
            var types = [['resignation', 'Resignation'], ['termination', 'Termination'], ['retirement', 'Retirement'], ['end_of_contract', 'End of contract'], ['redundancy', 'Redundancy'], ['death', 'Death in service']];
            var h = '<div class="hrm-kpis">' + kpi('Exits in progress', open.length, '', '', true) + kpi('Completed this year', r.rows.filter(function (x) { return x.status === 'completed' && String(x.completed_at || '').slice(0, 4) === String(new Date().getFullYear()); }).length, '') + '</div>'
                + '<div class="hrm-grid" style="margin-top:12px"><div class="c8">' + (open.length ? open.map(function (x) { return exitCard(x, r); }).join('') : card('Exits in progress', '', '<div class="hc-empty">None.</div>'))
                + card('History', '', OPS.table([{ label: 'Employee', render: function (x) { return esc(x.name); } }, { label: 'Type', render: function (x) { return nice(x.exit_type); } }, { label: 'Last day', key: 'last_day' }, { label: 'Status', render: function (x) { return chip(x.status); } }],
                    r.rows.filter(function (x) { return ['completed', 'cancelled'].indexOf(x.status) !== -1; }), 'No completed exits.')) + '</div>'
                + '<div class="c4">' + card('Start an exit', 'Resignation, termination, retirement…', F.form('exit_start', 'exitSaved', F.select('user_id', 'Employee', opts(L.staff, null), '', 'col-md-12') + F.select('exit_type', 'Type', types, 'resignation', 'col-md-12')
                    + F.date('notice_date', 'Notice given', H.today(), 'col-md-6') + F.date('last_day', 'Last working day', '', 'col-md-6') + F.input('reason', 'Reason', '', '', 'col-md-12'), 'Start exit')) + '</div></div>';
            mount('exits', h);
        });
    };
    function exitCard(x, r) {
        var st = x.settlement || {}, cl = x.clearance || {}, iv = x.interview || {};
        var done = Object.keys(cl).filter(function (k) { return cl[k].done; }).length;
        var steps = ['clearance', 'settlement', 'completed'].map(function (s, i) { var idx = ['clearance', 'settlement', 'completed'].indexOf(x.status === 'initiated' ? 'clearance' : x.status); return '<span class="' + (i < idx ? 'is-done' : i === idx ? 'is-now' : '') + '">' + (i + 1) + '. ' + ['Clearance', 'Settlement', 'Completed'][i] + '</span>'; }).join('<span>›</span>');
        return card(x.name + ' — ' + nice(x.exit_type), (x.job_title || '') + ' · notice ' + x.notice_date + ' · last day ' + x.last_day, '<div class="hrm-steps" style="margin-bottom:12px">' + steps + '</div><div class="row"><div class="col-md-6">'
            + '<p class="hrm-section-title">Clearance (' + done + '/' + Object.keys(cl).length + ')</p>' + Object.keys(cl).map(function (k) {
                return '<label class="custom-control" style="display:flex"><input type="checkbox" class="custom-control-input ex-cl" data-x="' + x.id + '" data-k="' + k + '"' + (cl[k].done ? ' checked' : '') + (k === 'access' ? ' disabled' : '') + '><span class="custom-control-label">' + esc(cl[k].label) + (cl[k].by ? ' <span class="swl-ops-small swl-ops-muted">' + esc(cl[k].by) + '</span>' : '') + '</span></label>';
            }).join('') + '</div><div class="col-md-6"><p class="hrm-section-title">Exit interview</p>'
            + '<textarea class="form-control ex-iv" data-x="' + x.id + '" data-k="reason_for_leaving" placeholder="Main reason for leaving">' + esc(iv.reason_for_leaving || '') + '</textarea><br>'
            + '<textarea class="form-control ex-iv" data-x="' + x.id + '" data-k="feedback" placeholder="Feedback for the company">' + esc(iv.feedback || '') + '</textarea><br>'
            + OPS.select('ex_ret_' + x.id, [['', 'Would return?'], ['yes', 'Would return: yes'], ['maybe', 'Maybe'], ['no', 'No']], iv.would_return || '', 'class="custom-select ex-ivs" data-x="' + x.id + '" data-k="would_return"')
            + '<button class="btn btn-sm btn-secondary ex-save" data-x="' + x.id + '" style="margin-top:8px">Save clearance & interview</button></div></div><hr>'
            + '<p class="hrm-section-title">Final settlement</p>' + (st.lines ? '<p class="swl-ops-small swl-ops-muted">Basic ' + esc(HC.fmt(pes(st.basic), 2)) + ' · daily rate ' + esc(HC.fmt(pes(st.daily_rate), 2)) + ' · ' + esc(st.service_years) + ' years of service · ' + esc(st.leave_days) + ' leave days. The prorated salary of the last month is paid by the normal payroll run.</p>'
                + OPS.table([{ label: 'Item', render: function (l) { return esc(l[1]); } }, { label: '', render: function (l) { return OPS.chip(l[2], l[2] === 'earning' ? 'ok' : 'warn'); } }, { label: 'Amount', render: function (l) { return mp(l[3]); } }], st.lines, 'Nothing extra to pay or recover.')
                + '<p><b>Extra pay ' + mp(st.earnings) + '</b> · recovered ' + mp(st.deductions) + '</p>' : '<p class="swl-ops-muted">Not computed yet.</p>')
            + '<div class="btn-group"><button class="btn btn-secondary ex-act" data-a="exit_settlement" data-x="' + x.id + '">' + (st.lines ? 'Recompute' : 'Compute settlement') + '</button>'
            + (st.lines && r.runs.length && can('payroll_prepare') ? OPS.select('ex_run_' + x.id, r.runs.map(function (u) { return [u.id, u.period + ' · ' + u.ref]; }), x.settlement_run_id || r.runs[0].id) + '<button class="btn btn-secondary ex-run" data-x="' + x.id + '">Add to payroll run</button>' : '')
            + '<button class="btn ex-act" data-a="exit_complete" data-x="' + x.id + '">Complete exit</button><button class="btn btn-secondary ex-act" data-a="exit_cancel" data-x="' + x.id + '">Cancel</button></div>');
    }
    H.after.exitSaved = function () { H.loaders.exits(); };
    $(document).on('click', '.ex-save', function () {
        var id = $(this).data('x'), cl = {}, iv = {};
        $('.ex-cl[data-x="' + id + '"]').each(function () { cl[$(this).data('k')] = this.checked ? '1' : '0'; });
        $('.ex-iv[data-x="' + id + '"],.ex-ivs[data-x="' + id + '"]').each(function () { iv[$(this).data('k')] = $(this).val(); });
        api('exit_update', { id: id, clearance: JSON.stringify(cl), interview: JSON.stringify(iv) }, true).then(function (r) { OPS.result(r) && H.loaders.exits(); });
    });
    $(document).on('click', '.ex-act', function () {
        var a = $(this).data('a'), id = $(this).data('x');
        var q = { exit_complete: 'Complete this exit? The employee becomes "exited" and, if set, their app login is switched off.', exit_cancel: 'Cancel this exit?' }[a];
        (q ? OPS.confirm(q) : $.Deferred().resolve()).then(function () { api(a, { id: id }, true).then(function (r) { OPS.result(r, r.message) && H.loaders.exits(); }); });
    });
    $(document).on('click', '.ex-run', function () { var id = $(this).data('x'); api('exit_to_run', { id: id, run_id: $('#ex_run_' + id).val() }, true).then(function (r) { OPS.result(r, r.message) && H.loaders.exits(); }); });

    // ================================================================ INSIGHTS
    H.loaders.insights = function () {
        api('insights').then(function (r) {
            var total = r.ghost.length + r.duplicates.length + r.jumps.length + r.after_exit.length;
            var sect = function (title, sub, rows, cols, empty, tone) { return card(title, sub, rows.length ? OPS.table(cols, rows) : '<div class="hc-empty">' + esc(empty) + '</div>', '', rows.length ? OPS.chip(rows.length, tone || 'bad') : OPS.chip('clear', 'ok')); };
            var h = '<div class="hrm-kpis">' + kpi('Payroll red flags', total, total ? 'review before the next run' : 'nothing suspicious found', '', true, total ? 'var(--red)' : 'var(--green)')
                + kpi('Possible ghost workers', r.ghost.length, 'paid, no sign of work in 60 days') + kpi('Shared bank / MoMo', r.duplicates.length, 'accounts used by 2+ people')
                + kpi('Attrition watch', r.risk.length, 'employees with risk signals') + '</div><div class="hrm-grid" style="margin-top:12px">'
                + '<div class="c6">' + sect('Possible ghost workers', 'Active and paid, but no hours, sign-ins, leave or app activity in 60 days', r.ghost, [{ label: 'Employee', render: function (x) { return esc(x.name) + ' <span class="swl-ops-muted">' + esc(x.employee_no || '') + '</span>'; } }, { key: 'detail', label: 'Why' }], 'Everyone shows signs of work.') + '</div>'
                + '<div class="c6">' + sect('Same bank account or wallet', 'Compared on the full number (decrypted in memory only)', r.duplicates, [{ label: 'Account', render: function (x) { return nice(x.kind) + ' •••• ' + esc(x.last4); } }, { label: 'Used by', render: function (x) { return esc(x.people.join(', ')); } }], 'No account is shared.') + '</div>'
                + '<div class="c6">' + sect('Sudden pay jumps', 'Gross pay vs the previous locked month', r.jumps, [{ label: 'Employee', render: function (x) { return esc(x.name); } }, { label: 'From → to', render: function (x) { return H.money(x.from) + ' → ' + H.money(x.to); } },
                    { label: 'Change', render: function (x) { return '<b style="color:' + (x.change_pct > 0 ? 'var(--red-ink)' : 'var(--sky-ink)') + '">' + (x.change_pct > 0 ? '+' : '') + esc(x.change_pct) + '%</b>'; } }], 'No unusual jumps.', 'warn') + '</div>'
                + '<div class="c6">' + sect('Paid after the exit date', '', r.after_exit, [{ label: 'Employee', render: function (x) { return esc(x.name); } }, { key: 'period', label: 'Month' }, { key: 'exit_date', label: 'Exit date' }, { label: 'Net', render: function (x) { return H.money(x.net); } }], 'Nobody was paid after leaving.') + '</div>'
                + '<div class="c6">' + sect('Missing statutory numbers', 'Needed for the GRA and SSNIT returns', r.missing_ids, [{ label: 'Employee', render: function (x) { return esc(x.name); } }, { label: 'Missing', render: function (x) { return esc(x.missing.join(', ')); } }], 'Everyone has a Ghana Card and SSNIT number.', 'warn') + '</div>'
                + '<div class="c6">' + card('Attrition risk', 'Explainable signals, not a prediction — use it to start a conversation', r.risk.length ? '<div class="hc-hbars">' + r.risk.slice(0, 12).map(function (x) {
                    return '<div class="hc-hrow" tabindex="0" data-tip="' + esc('<b>' + esc(x.name) + '</b><br>' + x.reasons.map(esc).join('<br>')) + '"><div class="hc-hlab"><span>' + esc(x.name) + ' <span class="swl-ops-muted">' + esc(x.department || '') + '</span></span><span class="hc-hval">' + x.score + '</span></div>'
                        + '<div class="hc-htrack"><div class="hc-hfill" style="width:' + x.score + '%;background:' + (x.score >= 50 ? 'var(--red)' : x.score >= 30 ? 'var(--hc-4)' : 'var(--hc-3)') + '"></div></div><div class="swl-ops-small swl-ops-muted">' + esc(x.reasons.join(' · ')) + '</div></div>';
                }).join('') + '</div>' : '<div class="hc-empty">No risk signals.</div>') + '</div></div>';
            mount('insights', h);
        });
    };
})(window.jQuery);
