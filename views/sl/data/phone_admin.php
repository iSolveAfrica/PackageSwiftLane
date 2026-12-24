<?php
/**
 * Data of the management phone screens: Operations, People and Controls (three of the five places in the managers'
 * bottom bar), Approvals, Master report and Number audit. Read only: every decision is saved by the endpoint that
 * already owns it. Figures use the same helpers as the web pages (helpers/mgmt.php, staffops.php, hrm.php,
 * attendance.php, forensics.php, package_forensics.php) and the viewer's own branch scope (sl_opsScope).
 */
require_once CDP_ROOT . '/helpers/querys.php';
require_once CDP_ROOT . '/helpers/sl_nav.php';
require_once CDP_ROOT . '/helpers/sl_modules.php';
require_once CDP_ROOT . '/helpers/rbac.php';
require_once CDP_ROOT . '/helpers/finance_switch.php';
require_once CDP_ROOT . '/helpers/export_guard.php';
require_once CDP_ROOT . '/helpers/mgmt.php';
require_once CDP_ROOT . '/helpers/hrm.php';
require_once CDP_ROOT . '/views/sl/data/ops_common.php';
require_once CDP_ROOT . '/views/sl/data/track_console.php';
require_once CDP_ROOT . '/views/sl/phone/_desk.php';

/** "1 parcel", "2 parcels". */
function pa_n(int $n, string $one, string $many = ''): string
{
    return sl_num($n) . ' ' . ($n === 1 ? $one : ($many !== '' ? $many : $one . 's'));
}

/** Stop here unless the signed-in person is staff and $ok holds. Customers and riders never open these screens. */
function pa_allow(bool $ok): void
{
    if (!$ok || sl_userIs('client') || sl_userIs('driver')) {
        header('Location: error403.php');
        exit;
    }
}

function pa_isManager(): bool
{
    return sl_userIs('superadmin') || sl_userIs('admin');
}

/** On a computer these screens do not exist: open the closest web page this person may see. */
function pa_webTo(array $navIds, string $else = 'index.php'): void
{
    require_once CDP_ROOT . '/helpers/sl_phone.php';
    if (sl_isPhone()) return;
    foreach ($navIds as $id) if (($u = sl_deskPage($id)) !== '') { header('Location: ' . $u); exit; }
    header('Location: ' . $else);
    exit;
}

function pa_val(string $sql, array $b = []): int
{
    try { return (int) sl_scalar($sql, $b); } catch (Throwable $e) { return 0; }
}

function pa_rows(string $sql, array $b = []): array
{
    try { return sl_rows($sql, $b); } catch (Throwable $e) { return []; }
}

/** "All branches", or the branch the viewer is limited to. */
function pa_scopeName(): string
{
    $c = function_exists('cdp_getAgencyContext') ? cdp_getAgencyContext() : [];
    if (empty($c['is_restricted'])) return 'All branches';
    return (string) (sl_scalar('SELECT name_branch FROM cdb_branchoffices WHERE id = :i', [':i' => (int) ($c['agency_id'] ?? 0)], '') ?: 'Your branch');
}

/** Tiles of a hub: only pages this person may open. $want: [nav id or url, icon, label]. */
function pa_tiles(array $want): array
{
    $out = [];
    foreach ($want as [$id, $icon, $label]) {
        $href = str_contains($id, '.php') ? $id : sl_deskPage($id);
        if ($href !== '') $out[] = [$href, $icon, $label];
    }
    return $out;
}

/* ------------------------------------------------------------------ Operations */
function pa_operations(): array
{
    $o = sl_opsScope('o');
    $a = sl_opsScope('a');
    $sla = cdp_mgmtSlaSql();
    $seaCats = implode(',', array_map('intval', sl_tcSeaCategories())) ?: '0';
    $late = pa_rows('SELECT COALESCE(o.order_item_category,0) IN (' . $seaCats . ') AS sea, COUNT(*) AS n FROM cdb_add_order o WHERE ' . cdp_mgmtShipBase() . " AND o.is_deleted = 0 AND o.status_courier NOT IN (8, 15) AND DATEDIFF(CURDATE(), o.order_date) > $sla $o GROUP BY sea");
    $seaLate = $airLate = 0;
    foreach ($late as $r) { if ((int) $r->sea) $seaLate += (int) $r->n; else $airLate += (int) $r->n; }
    $seaOn = sl_moduleEnabled('sea');
    if (!$seaOn) $seaLate = 0;

    $freight = sl_deskPage('frsched') !== '' && sl_tableExists('cdb_freight_schedules');
    $landing = $freight ? pa_rows("SELECT id, mode, voyage_no, origin, destination, arrives_at FROM cdb_freight_schedules WHERE DATE(arrives_at) = CURDATE() AND arrived_at IS NULL AND status NOT IN ('cancelled','arrived')" . ($seaOn ? '' : " AND mode <> 'sea'") . ' ORDER BY arrives_at') : [];
    $transit = pa_val("SELECT COUNT(*) FROM cdb_add_order a WHERE a.is_deleted = 0 AND a.status_courier = 3 $a");

    $old = pa_rows("SELECT COALESCE(b.name_branch, '') AS branch, COUNT(*) AS n, ROUND(AVG(DATEDIFF(CURDATE(), a.order_date))) AS days FROM cdb_add_order a LEFT JOIN cdb_branchoffices b ON b.id = a.agency
        WHERE a.is_deleted = 0 AND a.status_courier IN (6,32) AND a.order_date < CURDATE() - INTERVAL 7 DAY $a GROUP BY a.agency, b.name_branch ORDER BY n DESC");
    $oldN = array_sum(array_map(fn($r) => (int) $r->n, $old));

    $out = pa_rows("SELECT DISTINCT a.driver_id AS d FROM cdb_add_order a WHERE a.is_deleted = 0 AND a.status_courier = 7 AND a.driver_id > 0 $a");
    $riders = array_fill_keys(array_map(fn($r) => (int) $r->d, $out), true);
    if (sl_tableExists('cdb_delivery_requests')) {
        foreach (pa_rows("SELECT DISTINCT a.driver_id AS d FROM cdb_delivery_requests a WHERE a.driver_id > 0 AND a.state IN ('onroute','picked_up','in_transit','en_route')" . str_replace('a.agency ', 'a.agency_id ', $a)) as $r) $riders[(int) $r->d] = true;
    }
    $ridersAll = pa_val('SELECT COUNT(*) FROM cdb_users WHERE userlevel = 3 AND active = 1');

    // Things that need a decision, worst first
    $todo = [];
    if (sl_deskPage('frex') !== '' && sl_tableExists('cdb_cargo_exceptions')) {
        foreach (pa_rows("SELECT id, type, title, entity_ref, severity, created_at FROM cdb_cargo_exceptions WHERE status <> 'resolved' AND severity IN ('high','critical') ORDER BY FIELD(severity,'critical','high'), created_at LIMIT 3") as $r) {
            $todo[] = ['alert', (string) $r->title, $r->entity_ref . ' · ' . sl_ago($r->created_at), $r->severity === 'critical' ? 'Critical' : 'High', 'overdue', 'cargo_exceptions.php?id=' . (int) $r->id];
        }
        $n = pa_val("SELECT COUNT(*) FROM cdb_cargo_exceptions WHERE status <> 'resolved' AND severity NOT IN ('high','critical')");
        if ($n) $todo[] = ['flag', pa_n($n, 'other exception') . ' open', 'Lost, damaged or held cargo', 'Look', 'onway', sl_deskPage('frex')];
    }
    if ($freight) foreach (pa_rows("SELECT id, mode, voyage_no, origin, destination, departs_at FROM cdb_freight_schedules WHERE status = 'delayed' AND arrived_at IS NULL" . ($seaOn ? '' : " AND mode <> 'sea'") . ' ORDER BY departs_at LIMIT 3') as $r) {
        $todo[] = [$r->mode === 'sea' ? 'ship' : 'plane', $r->voyage_no . ' is delayed', $r->origin . ' to ' . $r->destination . ' · leaves ' . sl_date($r->departs_at, 'D j M'), 'Late', 'overdue', sl_deskPage('frsched')];
    }
    if ($old) $todo[] = ['warehouse', ($old[0]->branch !== '' ? $old[0]->branch : 'Hand-out') . ' backlog', pa_n((int) $old[0]->n, 'parcel') . ' waiting · ' . (int) $old[0]->days . ' days average', 'Watch', 'onway', sl_deskPage('whpick') ?: 'pickup_aging.php'];
    if (sl_deskPage('deliverydispatch') !== '' && sl_tableExists('cdb_delivery_requests')) {
        $n = pa_val("SELECT COUNT(*) FROM cdb_delivery_requests a WHERE a.state = 'awaiting_price'" . str_replace('a.agency ', 'a.agency_id ', $a));
        if ($n) $todo[] = ['tag', pa_n($n, 'delivery', 'deliveries') . ' waiting for a price', 'The customer cannot approve until you set one', 'Price', 'onway', sl_deskPage('deliverydispatch')];
    }
    if (sl_deskPage('frins') !== '' && sl_tableExists('cdb_insurance_claims')) {
        $n = pa_val("SELECT COUNT(*) FROM cdb_insurance_claims WHERE status IN ('reported','reviewing')");
        if ($n) $todo[] = ['shield', pa_n($n, 'claim') . ' to decide', 'Insurance claims waiting for an answer', 'Decide', 'onway', sl_deskPage('frins')];
    }

    $d = cdp_mgmtDelivery(date('Y-m-d', strtotime('-29 days')), date('Y-m-d'), $o);
    $onTime = $d['on_time_pct'] ?? null;
    return [
        'scope' => pa_scopeName(), 'late' => $airLate + $seaLate, 'lateNote' => $seaOn && $seaLate ? sl_num($airLate) . ' air, ' . sl_num($seaLate) . ' sea' : 'past the promised days',
        'lateHref' => sl_deskPage('airtower') ?: '', 'freight' => $freight, 'landing' => $landing, 'transit' => $transit,
        'old' => $oldN, 'oldNote' => $old ? ($old[0]->branch !== '' ? $old[0]->branch . ' ' . sl_num($old[0]->n) : 'waiting for collection') : 'nothing waiting that long', 'oldHref' => sl_deskPage('whpick'),
        'riders' => count($riders), 'ridersAll' => $ridersAll, 'onTime' => $onTime, 'ridersHref' => sl_deskPage('ridertrack') ?: sl_deskPage('dispatch'), 'todo' => $todo,
        'tiles' => pa_tiles(array_merge([[sl_navAllowed('view_shipment_list', []) && sl_moduleEnabled('air') ? 'courier_list.php?panel=tower' : 'none', 'plane', 'Air tower']],
            $seaOn && sl_navAllowed('view_package_list', []) ? [['customer_packages_list.php?panel=tower', 'ship', 'Sea tower']] : [],
            [['dispatch', 'route', 'Dispatch'], ['warehouse', 'warehouse', 'Warehouse'], ['lastmile', 'truck', 'Last mile'], ['frins', 'shield', 'Claims'], ['datacenter', 'chart', 'Data centre'], ['frpart', 'users', 'Partners']])),
        'report' => cdp_mgmtCanView(),
    ];
}

/* ------------------------------------------------------------------ People */
function pa_people($user): array
{
    require_once CDP_ROOT . '/helpers/sl_people.php';
    $out = ['scope' => 'All branches', 'on' => null, 'total' => pa_val('SELECT COUNT(*) FROM cdb_users u WHERE u.active = 1 AND ' . sl_staffWhere('u')), 'onNote' => '', 'late' => 0, 'away' => 0, 'awayNote' => '', 'awayList' => []];
    if (sl_moduleEnabled('hrm') && is_file(CDP_ROOT . '/helpers/attendance.php')) {
        require_once CDP_ROOT . '/helpers/attendance.php';
        try {
            if (att_can($user) && pa_val('SELECT COUNT(*) FROM cdb_att_punches WHERE punched_at >= CURDATE() - INTERVAL 30 DAY') > 0) {
                $on = $late = 0;
                $today = att_today();
                foreach ($today as $s) { $st = (string) ($s['day']['status'] ?? ''); if ($st === 'working') $on++; if (!empty($s['day']['is_late'])) $late++; }
                $out['on'] = $on; $out['late'] = $late; $out['total'] = count($today);
            }
        } catch (Throwable $e) {}
        if ($user->cdp_hasPermission(['leave_approve', 'hr_view']) && sl_tableExists('cdb_hr_leave_requests')) { // who is away and why: the same rule as the leave calendar in ajax/hrm/hrm_ajax.php
            $rows = pa_rows("SELECT TRIM(CONCAT(COALESCE(u.fname,''),' ',COALESCE(u.lname,''))) AS name, t.name AS type, r.end_date FROM cdb_hr_leave_requests r JOIN cdb_users u ON u.id = r.user_id JOIN cdb_hr_leave_types t ON t.id = r.leave_type_id
                WHERE r.status = 'approved' AND CURDATE() BETWEEN r.start_date AND r.end_date ORDER BY r.end_date LIMIT 50");
            $out['away'] = count(array_unique(array_map(fn($r) => $r->name, $rows)));
            $by = [];
            foreach ($rows as $r) $by[strtolower($r->type)] = ($by[strtolower($r->type)] ?? 0) + 1;
            $out['awayNote'] = implode(', ', array_map(fn($k, $v) => $v . ' ' . preg_replace('/ leave$/', '', $k), array_keys($by), $by));
            $out['awayList'] = $rows;
        }
    }
    $shifts = [];
    if (sl_tableExists('cdb_staff_shifts')) {
        foreach (pa_rows("SELECT branch_id, SUM(status = 'checked_in') AS ci, COUNT(*) AS planned FROM cdb_staff_shifts WHERE shift_date = CURDATE() AND status <> 'cancelled' GROUP BY branch_id") as $r) $shifts[(int) $r->branch_id] = $r;
        if ($out['on'] === null && $shifts) $out['on'] = array_sum(array_map(fn($r) => (int) $r->ci, $shifts));
    }
    $out['branches'] = [];
    if (cdp_staffEnsureTables()) foreach (cdp_staffBranches(true) as $b) {
        $s = $shifts[(int) $b->id] ?? null;
        $out['branches'][] = [(string) $b->name, (int) $b->staff_count, $s ? (int) $s->ci : null, $s ? (int) $s->planned : 0];
    }
    $out['staffHub'] = sl_deskPage('staffhub');
    $ap = pa_approvals($user);
    $people = array_values(array_filter($ap['items'], fn($i) => $i['g'] === 'people' && !$i['own']));
    $out['waiting'] = [];
    foreach (['leave' => ['calendar', 'leave request', 'leave requests'], 'change' => ['edit', 'record change', 'record changes'], 'time' => ['clock', 'person’s hours', 'people’s hours'], 'request' => ['check', 'staff request', 'staff requests']] as $k => [$ic, $one, $many]) {
        $x = array_values(array_filter($people, fn($i) => $i['kind'] === $k));
        if ($x) $out['waiting'][] = [$ic, pa_n(count($x), $one, $many), implode(', ', array_slice(array_unique(array_map(fn($i) => explode(' ', $i['who'])[0], $x)), 0, 3)) . (count($x) > 3 ? ' and more' : ''), 'approvals.php?tab=people'];
    }
    $out['money'] = count(array_filter($ap['items'], fn($i) => $i['g'] === 'money' && !$i['own']));
    $out['tiles'] = pa_tiles([['staff', 'users', 'Staff'], ['perm', 'shield', 'Permissions'], ['attendance', 'clock', 'Attendance'],
        [$user->cdp_hasPermission('view_staff_productivity') ? 'staff_productivity.php' : 'none', 'chart', 'Productivity'], ['cust', 'user', 'Customers'], ['drivers', 'truck', 'Riders'],
        [sl_moduleEnabled('hrm') ? 'hrm.php?view=leave' : 'none', 'calendar', 'Leave'], [$user->cdp_hasPermission('view_staff_activity') && sl_moduleEnabled('audit') ? 'staff_activity.php' : 'none', 'activity', 'Activity']]);
    return $out;
}

/* ------------------------------------------------------------------ Controls */
/** Top of the Management screen: what waits for a decision, the places managers open most, support and people charts. */
function pa_management($user): array
{
    require_once CDP_ROOT . '/views/sl/data/phone_charts.php';
    $k = [];
    if (pa_mayApprove($user)) {
        $n = (sl_tableExists('cdb_staff_approvals') ? pa_val("SELECT COUNT(*) FROM cdb_staff_approvals WHERE status = 'pending'") : 0)
            + (sl_tableExists('cdb_hr_leave_requests') ? pa_val("SELECT COUNT(*) FROM cdb_hr_leave_requests WHERE status IN ('pending_manager','pending_hr','pending')") : 0);
        $k[] = ['check', 'Approvals', sl_num($n), ['note' => $n ? 'waiting for you' : 'nothing waiting', 'tone' => $n ? 'warn' : 'up', 'href' => 'approvals.php']];
    }
    if (sl_navAllowed('cs:agent', []) && sl_tableExists('cdb_cs_tickets')) {
        $n = pa_val("SELECT COUNT(*) FROM cdb_cs_tickets WHERE status NOT IN ('resolved','closed') AND merged_into IS NULL");
        $late = pa_val("SELECT COUNT(*) FROM cdb_cs_tickets WHERE status NOT IN ('resolved','closed') AND merged_into IS NULL AND sla_resolve_due < NOW()");
        $k[] = ['ticket', 'Open tickets', sl_num($n), ['note' => $late ? sl_num($late) . ' past the promised time' : ($n ? 'all in time' : 'all answered'), 'tone' => $late ? 'warn' : 'up', 'href' => sl_route('CsInbox')]];
    }
    $t = [['admin_people.php', 'users', 'People']];
    foreach ([['tickets', 'ticket', 'Support'], ['cust', 'user', 'Customers'], ['masterview', 'gauge', 'Master view'], ['fin', 'dollar', 'Finance'], ['reports', 'chart', 'Reports'], ['staffhub', 'warehouse', 'Branches'], ['perm', 'shield', 'Permissions']] as $x) $t[] = $x;
    return ['scope' => pa_scopeName(), 'kpi' => $k, 'tiles' => pa_tiles($t), 'charts' => sl_phoneCharts($user, ['support', 'people', 'customers'])];
}
function pa_controls($user): array
{
    require_once CDP_ROOT . '/helpers/devops.php';
    require_once CDP_ROOT . '/helpers/protected_area.php';
    $dev = cdp_devCanUse($user) && cdp_devSectionAllowed($user, 'modules');
    $mods = array_filter(sl_modules(), fn($m) => empty($m['core']));
    $st = sl_moduleStates();
    $on = count(array_filter(array_keys($mods), fn($id) => $st[$id] ?? true));
    $d = ['finance' => cdp_financeEnabled(), 'canSwitch' => $dev, 'pinned' => cdp_financePinnedByConfig(), 'modOn' => $on, 'modOff' => count($mods) - $on, 'modHref' => sl_deskPage('devmod'),
        'roles' => pa_val('SELECT COUNT(*) FROM cdb_user_roles WHERE rol_active = 1'), 'permHref' => sl_deskPage('perm'), 'watch' => [], 'setup' => [], 'all' => []];

    if (($u = sl_deskPage('forensics')) !== '') {
        require_once CDP_ROOT . '/helpers/forensics.php';
        // the full check reads every table; the score on this row may be ten minutes old, the Forensics page itself is always fresh
        $key = 'pa_fx_' . (int) ($_SESSION['userid'] ?? 0);
        $sc = ($_SESSION[$key]['at'] ?? 0) > time() - 600 ? $_SESSION[$key]['sc'] : null;
        if ($sc === null) {
            try { $r = fx_findingScore(fx_findings(date('Y-m-d', strtotime('monday last week')), date('Y-m-d'))); $sc = ['health' => $r['health'], 'counts' => ['bad' => $r['counts']['bad']]]; $_SESSION[$key] = ['at' => time(), 'sc' => $sc]; } catch (Throwable $e) { $sc = null; }
        }
        $n = $sc['counts']['bad'] ?? 0;
        $d['watch'][] = ['search', 'Forensics', $sc ? 'Integrity score ' . $sc['health'] : 'Trace any package or person', $u, $n ? [sl_num($n) . ' serious', 'overdue'] : null, 'audit investigate trace fraud'];
    }
    if (($u = sl_deskPage('monitor')) !== '') {
        $live = sl_tableExists('cdb_hm_sessions') ? pa_val('SELECT COUNT(*) FROM cdb_hm_sessions WHERE ended_at IS NULL AND last_seen_at >= UTC_TIMESTAMP() - INTERVAL 45 SECOND') : 0;
        $d['watch'][] = ['activity', 'Activity monitor', $live ? pa_n($live, 'visit') . ' live now' : 'Nobody live right now', $u, null, 'visits online sessions'];
    }
    if (($u = sl_deskPage('logcenter')) !== '') $d['watch'][] = ['terminal', 'Log centre', 'Search every log', $u, null, 'errors history'];
    if (pa_mayNumbers($user)) {
        $g = pa_gapCount(date('Y-01-01'));
        $d['watch'][] = ['hash', 'Number audit', $g ? pa_n($g, 'gap') . ' this year' : 'No gaps this year', 'number_audit.php', $g ? ['Look', 'onway'] : null, 'missing tracking numbers duplicates'];
    }
    if (sl_deskPage('recyclebin') !== '') {
        require_once CDP_ROOT . '/helpers/recycle_bin.php';
        try { $rb = rb_stats($user); } catch (Throwable $e) { $rb = ['binned' => 0]; }
        $d['watch'][] = ['trash', 'Recycle bin', $rb['binned'] ? pa_n((int) $rb['binned'], 'deleted record') : 'Empty', sl_deskPage('recyclebin'), null, 'deleted restore undo trash bin'];
    }

    require_once CDP_ROOT . '/helpers/sl_phone_tools.php';
    if (($u = sl_deskPage('accounting')) !== '' && sl_phoneMayOpen($u)) $d['setup'][] = ['lock', 'Finance area', sl_protectedUnlocked('finance') ? 'Open until you stop using it' : 'Locked · asks for your password', $u, null, 'protected password unlock accounting'];
    if (($u = sl_deskPage('devconsole')) !== '') $d['setup'][] = ['lock', 'Developer area', sl_protectedUnlocked('developer') ? 'Open until you stop using it' : 'Locked · asks for your password', $u, null, 'protected password unlock developer'];
    if (($u = sl_deskPage('aicenter')) !== '') $d['setup'][] = ['cpu', 'Mr. GEE models', 'Who can use what', $u, null, 'assistant mr gee automation'];
    if (sl_navAllowed('view_tools', [])) $d['setup'][] = ['cog', 'All settings', 'General, branding, email', 'tools.php', null, 'company logo smtp currency'];

    foreach (sl_navResolve('') as $g) {
        if (!in_array($g['label'], ['Settings', 'Notifications & Messages'], true)) continue;
        foreach ($g['items'] as $it) foreach (array_merge([$it], $it['children'] ?? []) as $x) if (($x['href'] ?? '') !== '') $d['all'][] = [(string) ($x['icon'] ?? 'cog'), (string) $x['label'], (string) $x['href'], sl_deskWords((string) $x['id'])];
    }
    return $d;
}

/* ------------------------------------------------------------------ Approvals */
/** May this person decide at least one kind of request? */
function pa_mayApprove($user): bool
{
    if (sl_userIs('client') || sl_userIs('driver')) return false;
    if (pa_isManager() || cdp_staffCan('approvals.decide')) return true;
    if ($user->cdp_hasPermission(['leave_approve', 'salary_approve', 'payroll_approve', 'loan_approve', 'timesheet_approve', 'manage_rider_fees', 'manage_insurance'])) return true;
    return sl_tableExists('cdb_hr_employees') && pa_val("SELECT COUNT(*) FROM cdb_hr_employees WHERE line_manager_id = :u AND status = 'active'", [':u' => (int) $_SESSION['userid']]) > 0;
}

/**
 * Everything waiting for this person's decision, from the tables that own it. Each item:
 * key, g (money|people|other), kind, icon, title, sub, who, at, own (asked by the viewer: someone else decides),
 * lines [[label, value]], href (decided on its own page) or url + yes/no (parameters of the existing endpoint), note
 * (its field name), needNo (a "no" needs a reason), yesText, noText, warn (what "yes" does).
 */
function pa_approvals($user): array
{
    static $done = null;
    if ($done !== null) return $done;
    $me = (int) $_SESSION['userid'];
    $fin = cdp_financeEnabled();
    $can = fn($p) => $user->cdp_hasPermission($p);
    $items = [];
    $hidden = 0; // money requests that wait while Finance is off
    $ghs = fn($pesewas) => 'GH₵' . number_format((int) $pesewas / 100, 2);
    $period = fn($p) => preg_match('/^(\d{4})-(\d{2})$/', (string) $p, $m) ? date('F Y', mktime(0, 0, 0, (int) $m[2], 1, (int) $m[1])) : (string) $p;
    $add = function (array $i) use (&$items) { $items[] = $i + ['own' => false, 'href' => '', 'lines' => [], 'note' => 'note', 'needNo' => false, 'yesText' => 'Approve', 'noText' => 'Say no', 'warn' => '', 'who' => '', 'at' => '']; };

    if (cdp_staffEnsureTables()) {
        $kinds = cdp_staffApprovalKinds();
        $icons = ['expense' => 'receipt', 'refund' => 'reply', 'discount' => 'tag', 'transfer' => 'truck', 'leave' => 'calendar', 'shift_swap' => 'clock', 'commission' => 'dollar', 'other' => 'file'];
        foreach (cdp_staffApprovals('pending') as $r) {
            $own = (int) $r->requested_by === $me;
            if (!$own && !$r->can_decide) continue;
            $money = in_array($r->kind, ['expense', 'refund', 'discount', 'commission'], true);
            if ($money && !$fin) { if (!$own) $hidden++; continue; }
            $kind = $kinds[$r->kind] ?? 'Request';
            $add(['key' => 's' . (int) $r->id, 'g' => $money ? 'money' : (in_array($r->kind, ['leave', 'shift_swap', 'other'], true) ? 'people' : 'other'), 'kind' => 'request', 'icon' => $icons[$r->kind] ?? 'file',
                'title' => ($own ? 'Your ' . lcfirst($kind) : $kind) . ($fin && $r->amount !== null ? ' ' . sl_moneyExact($r->amount) : '') . ($own ? '' : ' · ' . $r->title), 'who' => (string) $r->requested_name, 'at' => (string) $r->created_at, 'own' => $own,
                'sub' => $own ? $r->title . ' · someone else must decide' : 'Asked by ' . $r->requested_name . ($r->branch_name ? ' · ' . $r->branch_name : ''),
                'lines' => array_filter([['file', 'What', (string) $r->title], ['user', 'Asked by', (string) $r->requested_name], ['warehouse', 'Branch', (string) ($r->branch_name ?: 'Any')], $fin && $r->amount !== null ? ['dollar', 'Amount', sl_moneyExact($r->amount)] : null, trim((string) $r->details) !== '' ? ['edit', 'Details', (string) $r->details] : null]),
                'url' => 'ajax/staffops/staffops_ajax.php', 'yes' => ['action' => 'decide', 'id' => (int) $r->id, 'decision' => 'approved'], 'no' => ['action' => 'decide', 'id' => (int) $r->id, 'decision' => 'rejected'],
                'warn' => $r->ref_type === 'transfer' ? 'The transfer can leave as soon as you approve it.' : '']);
        }
    }

    if (sl_moduleEnabled('hrm') && hr_ready()) {
        $hr = 'ajax/hrm/hrm_ajax.php';
        $mail = hr_setting('leave_notify') === '1' ? 'They get an email with your answer.' : '';
        $isHr = hr_can('leave_approve');
        foreach (['pending_manager', 'pending_hr'] as $st) foreach (hr_leaveRequests(['status' => $st]) as $r) {
            $own = (int) $r->user_id === $me;
            if (!$own && !$isHr && !($st === 'pending_manager' && (int) $r->line_manager_id === $me)) continue;
            $fmt = substr((string) $r->end_date, 0, 4) === date('Y') ? 'D j M' : 'D j M Y';
            $when = (string) $r->start_date === (string) $r->end_date ? sl_date($r->start_date, $fmt) : sl_date($r->start_date, 'D j M') . ' to ' . sl_date($r->end_date, $fmt);
            $days = rtrim(rtrim(number_format((float) $r->days, 1), '0'), '.');
            $add(['key' => 'l' . (int) $r->id, 'g' => 'people', 'kind' => 'leave', 'icon' => 'calendar', 'title' => $own ? 'Your own leave' : 'Leave · ' . $r->name, 'who' => (string) $r->name, 'at' => (string) $r->created_at, 'own' => $own,
                'sub' => $when . ($own ? ' · someone else must decide' : ' · ' . $days . ($days === '1' ? ' day' : ' days')),
                'lines' => array_filter([['user', 'Who', (string) $r->name], ['calendar', 'When', $when], ['clock', 'Days', $days], ['tag', 'Type', $r->type_name . ((int) $r->paid ? '' : ' (unpaid)')], trim((string) $r->reason) !== '' ? ['edit', 'Reason', (string) $r->reason] : null]),
                'url' => $hr, 'yes' => ['action' => 'leave_decide', 'id' => (int) $r->id, 'decision' => 'approve'], 'no' => ['action' => 'leave_decide', 'id' => (int) $r->id, 'decision' => 'reject'], 'note' => 'comment',
                'warn' => trim(($st === 'pending_manager' && !$isHr && hr_setting('leave_workflow') === 'manager_hr' ? 'After you, HR decides. ' : '') . $mail)]);
        }
        foreach (hr_changeRequests('pending') as $r) {
            $own = (int) $r->requested_by === $me;
            if (!$own && !hr_can($r->kind === 'profile' ? 'hr_employee_edit' : 'salary_approve')) continue;
            $pay = $r->kind !== 'profile';
            if ($pay && !$fin) { if (!$own) $hidden++; continue; }
            $who = cdp_opsUserName($r->user_id);
            $add(['key' => 'c' . (int) $r->id, 'g' => $pay ? 'money' : 'people', 'kind' => $pay ? 'salary' : 'change', 'icon' => $pay ? 'dollar' : 'edit', 'title' => $own ? 'Your own change' : ($pay ? 'Pay change · ' : 'Record change · ') . $who, 'who' => $who, 'at' => (string) $r->created_at, 'own' => $own,
                'sub' => $own ? 'For ' . $who . ' · someone else must decide' : 'Asked by ' . $r->requested_name . ($r->effective_date ? ' · from ' . sl_date($r->effective_date, 'j M') : ''),
                'lines' => array_filter([['user', 'For', $who], ['edit', 'Change', (string) $r->summary], ['user', 'Asked by', (string) $r->requested_name], $r->effective_date ? ['calendar', 'From', sl_date($r->effective_date, 'j M Y')] : null]),
                'url' => $hr, 'yes' => ['action' => 'decide_change', 'id' => (int) $r->id, 'decision' => 'approve'], 'no' => ['action' => 'decide_change', 'id' => (int) $r->id, 'decision' => 'reject'], 'warn' => 'The change is written to the staff record at once.']);
        }
        if (hr_can('payroll_approve')) foreach (pa_rows("SELECT * FROM cdb_hr_payroll_runs WHERE status = 'draft' ORDER BY period") as $r) {
            if (!$fin) { $hidden++; continue; }
            $own = (int) $r->prepared_by === $me;
            $add(['key' => 'p' . (int) $r->id, 'g' => 'money', 'kind' => 'payroll', 'icon' => 'receipt', 'title' => $period($r->period) . ' payroll' . ($own ? '' : ' ' . $ghs($r->total_net)), 'who' => cdp_opsUserName($r->prepared_by), 'at' => (string) $r->prepared_at, 'own' => $own,
                'sub' => $own ? 'You prepared it · someone else must decide' : pa_n((int) $r->headcount, 'person', 'people') . ' · prepared by ' . cdp_opsUserName($r->prepared_by),
                'lines' => array_filter([['hash', 'Run', (string) $r->ref], ['users', 'People', (string) (int) $r->headcount], ['dollar', 'Gross', $ghs($r->total_gross)], ['dollar', 'Take-home', $ghs($r->total_net)], (int) $r->flagged ? ['alert', 'Flagged', pa_n((int) $r->flagged, 'payslip') . ' to look at'] : null]),
                'url' => $hr, 'yes' => ['action' => 'run_decide', 'id' => (int) $r->id, 'decision' => 'approve'], 'no' => ['action' => 'run_decide', 'id' => (int) $r->id, 'decision' => 'reject'], 'needNo' => true, 'warn' => 'It can be locked and paid after you approve it.', 'more' => ['hrm.php?view=payroll', 'See every payslip']]);
        }
        if (hr_can('loan_approve')) foreach (hr_loans(['status' => 'pending']) as $r) {
            if (!$fin) { $hidden++; continue; }
            $own = (int) $r->requested_by === $me || (int) $r->user_id === $me;
            $what = $r->kind === 'advance' ? 'Salary advance' : 'Staff loan';
            $add(['key' => 'n' . (int) $r->id, 'g' => 'money', 'kind' => 'loan', 'icon' => 'dollar', 'title' => $own ? 'Your ' . lcfirst($what) : $what . ' ' . $ghs($r->principal), 'who' => (string) $r->name, 'at' => (string) $r->created_at, 'own' => $own,
                'sub' => $own ? 'Someone else must decide' : $r->name . ' · over ' . pa_n((int) $r->months, 'month'),
                'lines' => array_filter([['user', 'Who', (string) $r->name], ['dollar', 'Amount', $ghs($r->principal)], ['calendar', 'Paid back', $ghs($r->instalment) . ' a month for ' . pa_n((int) $r->months, 'month')], trim((string) $r->reason) !== '' ? ['edit', 'Reason', (string) $r->reason] : null]),
                'url' => $hr, 'yes' => ['action' => 'loan_decide', 'id' => (int) $r->id, 'decision' => 'approve'], 'no' => ['action' => 'loan_decide', 'id' => (int) $r->id, 'decision' => 'reject'], 'warn' => 'The money is paid out in a separate step.']);
        }
        if (hr_can('timesheet_approve')) foreach (pa_rows("SELECT t.user_id, TRIM(CONCAT(COALESCE(u.fname,''),' ',COALESCE(u.lname,''))) AS name, GROUP_CONCAT(t.id) AS ids, COUNT(*) AS n, SUM(t.hours) AS h, SUM(t.overtime_hours) AS ot, MIN(t.work_date) AS a, MAX(t.work_date) AS b
                FROM (SELECT * FROM cdb_hr_timesheets WHERE status = 'pending' ORDER BY work_date LIMIT 500) t JOIN cdb_users u ON u.id = t.user_id GROUP BY t.user_id, name ORDER BY a") as $r) {
            $hours = rtrim(rtrim(number_format(((int) $r->h + (int) $r->ot) / 100, 1), '0'), '.');
            $when = sl_date($r->a, 'j M') . ($r->a === $r->b ? '' : ' to ' . sl_date($r->b, 'j M'));
            $own = (int) $r->user_id === $me;
            $add(['key' => 't' . (int) $r->user_id, 'g' => 'people', 'kind' => 'time', 'icon' => 'clock', 'title' => 'Hours · ' . $r->name, 'who' => (string) $r->name, 'at' => (string) $r->b, 'own' => $own, 'sub' => $own ? 'Your own hours · someone else must decide' : $hours . ' hours · ' . $when,
                'lines' => [['user', 'Who', (string) $r->name], ['calendar', 'Days', pa_n((int) $r->n, 'day') . ', ' . $when], ['clock', 'Hours', $hours . ((int) $r->ot ? ' (' . rtrim(rtrim(number_format((int) $r->ot / 100, 1), '0'), '.') . ' overtime)' : '')]],
                'url' => $hr, 'yes' => ['action' => 'decide_timesheets', 'ids' => array_map('intval', explode(',', (string) $r->ids)), 'decision' => 'approve'], 'no' => ['action' => 'decide_timesheets', 'ids' => array_map('intval', explode(',', (string) $r->ids)), 'decision' => 'reject'], 'note' => '', 'warn' => 'Approved hours are paid in the next payroll.']);
        }
    }

    if ($can('manage_rider_fees') && sl_moduleEnabled('delivery') && sl_tableExists('cdb_rider_payout_requests')) {
        foreach (pa_rows("SELECT p.*, TRIM(CONCAT(COALESCE(u.fname,''),' ',COALESCE(u.lname,''))) AS name FROM cdb_rider_payout_requests p LEFT JOIN cdb_users u ON u.id = p.rider_id WHERE p.status = 'requested' ORDER BY p.id LIMIT 200") as $r) {
            if (!$fin) { $hidden++; continue; }
            $add(['key' => 'r' . (int) $r->id, 'g' => 'money', 'kind' => 'payout', 'icon' => 'wheel', 'title' => 'Rider payout ' . sl_moneyExact($r->amount), 'who' => (string) $r->name, 'at' => (string) ($r->created_at ?? ''), 'sub' => 'Asked by ' . $r->name,
                'lines' => array_filter([['user', 'Rider', (string) $r->name], ['dollar', 'Amount', sl_moneyExact($r->amount)], !empty($r->method) ? ['card', 'Paid by', (string) $r->method] : null, trim((string) ($r->note ?? '')) !== '' ? ['edit', 'Note', (string) $r->note] : null]),
                'url' => 'ajax/sl/rider_app_ajax.php', 'yes' => ['op' => 'payout_approve', 'id' => (int) $r->id], 'no' => ['op' => 'payout_decline', 'id' => (int) $r->id], 'needNo' => true, 'warn' => 'Approving does not send the money. When you have paid, mark it paid on the rider’s page.', 'more' => $can(['view_rider_detail', 'view_user_list']) ? ['rider_detail.php?id=' . (int) $r->rider_id, 'Open the rider'] : null]);
        }
    }
    if ($can('manage_insurance') && sl_deskPage('frins') !== '' && sl_tableExists('cdb_insurance_claims')) {
        foreach (pa_rows("SELECT id, claim_no, type, customer_name, claim_amount, status, created_at FROM cdb_insurance_claims WHERE status IN ('reported','reviewing') ORDER BY created_at LIMIT 100") as $r) {
            $add(['key' => 'i' . (int) $r->id, 'g' => $fin ? 'money' : 'other', 'kind' => 'claim', 'icon' => 'shield', 'title' => 'Claim ' . $r->claim_no . ($fin ? ' ' . sl_moneyExact($r->claim_amount) : ''), 'who' => (string) $r->customer_name, 'at' => (string) $r->created_at,
                'sub' => ucfirst((string) $r->type) . ' parcel · ' . $r->customer_name, 'href' => 'insurance_claims.php?id=' . (int) $r->id]);
        }
    }
    usort($items, fn($a, $b) => [$a['own'], $a['at']] <=> [$b['own'], $b['at']]);

    // Already decided by this person, newest first
    $past = [];
    $P = function ($icon, $title, $at, bool $yes, $word = '') use (&$past) { if ($at) $past[] = [$icon, $title, (string) $at, $yes, $word !== '' ? $word : ($yes ? 'Approved' : 'Refused')]; };
    if (sl_tableExists('cdb_staff_approvals')) foreach (pa_rows("SELECT kind, title, status, decided_at FROM cdb_staff_approvals WHERE decided_by = :u ORDER BY decided_at DESC LIMIT 20", [':u' => $me]) as $r) {
        if (!$fin && in_array($r->kind, ['expense', 'refund', 'discount', 'commission'], true)) continue;
        $P('check', (cdp_staffApprovalKinds()[$r->kind] ?? 'Request') . ' · ' . $r->title, $r->decided_at, $r->status === 'approved');
    }
    if (sl_tableExists('cdb_hr_leave_requests')) foreach (pa_rows("SELECT TRIM(CONCAT(COALESCE(u.fname,''),' ',COALESCE(u.lname,''))) AS name, r.status, COALESCE(r.hr_at, r.manager_at) AS at FROM cdb_hr_leave_requests r JOIN cdb_users u ON u.id = r.user_id
        WHERE (r.manager_id = :u OR r.hr_id = :u2) AND r.status IN ('approved','rejected','pending_hr') ORDER BY at DESC LIMIT 20", [':u' => $me, ':u2' => $me]) as $r) $P('calendar', 'Leave · ' . $r->name, $r->at, $r->status !== 'rejected', $r->status === 'pending_hr' ? 'With HR' : '');
    if (sl_tableExists('cdb_hr_change_requests')) foreach (pa_rows('SELECT kind, user_id, status, decided_at FROM cdb_hr_change_requests WHERE decided_by = :u ORDER BY decided_at DESC LIMIT 20', [':u' => $me]) as $r) if ($fin || $r->kind === 'profile') $P('edit', ($r->kind === 'profile' ? 'Record change · ' : 'Pay change · ') . cdp_opsUserName($r->user_id), $r->decided_at, $r->status === 'approved');
    if ($fin && sl_tableExists('cdb_hr_payroll_runs') && hr_can('payroll_approve')) foreach (pa_rows('SELECT period, status, approved_at FROM cdb_hr_payroll_runs WHERE approved_by = :u ORDER BY approved_at DESC LIMIT 10', [':u' => $me]) as $r) $P('receipt', $period($r->period) . ' payroll', $r->approved_at, $r->status !== 'rejected');
    if ($fin && sl_tableExists('cdb_hr_loans') && hr_can('loan_approve')) foreach (pa_rows("SELECT TRIM(CONCAT(COALESCE(u.fname,''),' ',COALESCE(u.lname,''))) AS name, l.status, l.approved_at FROM cdb_hr_loans l JOIN cdb_users u ON u.id = l.user_id WHERE l.approved_by = :u ORDER BY l.approved_at DESC LIMIT 10", [':u' => $me]) as $r) $P('dollar', 'Loan · ' . $r->name, $r->approved_at, $r->status !== 'rejected');
    if ($fin && $can('manage_rider_fees') && sl_tableExists('cdb_rider_payout_requests')) foreach (pa_rows("SELECT TRIM(CONCAT(COALESCE(u.fname,''),' ',COALESCE(u.lname,''))) AS name, p.status, p.decided_at FROM cdb_rider_payout_requests p LEFT JOIN cdb_users u ON u.id = p.rider_id WHERE p.decided_by = :u ORDER BY p.decided_at DESC LIMIT 10", [':u' => $me]) as $r) $P('wheel', 'Rider payout · ' . $r->name, $r->decided_at, $r->status !== 'declined');
    usort($past, fn($a, $b) => strcmp($b[2], $a[2]));
    return $done = ['items' => $items, 'past' => array_slice($past, 0, 30), 'hidden' => $hidden, 'n' => count(array_filter($items, fn($i) => !$i['own']))];
}

/* ------------------------------------------------------------------ Master report */
function pa_report(string $p): array
{
    $p = in_array($p, ['week', 'month', 'year'], true) ? $p : 'week';
    $today = date('Y-m-d');
    if ($p === 'week') { $from = date('Y-m-d', strtotime('monday this week')); $pFrom = date('Y-m-d', strtotime($from . ' -7 days')); $pTo = date('Y-m-d', strtotime('-7 days')); $pEnd = date('Y-m-d', strtotime($from . ' -1 day')); }
    elseif ($p === 'month') { $from = date('Y-m-01'); $pFrom = date('Y-m-01', strtotime($from . ' -1 day')); $pEnd = date('Y-m-t', strtotime($pFrom)); $pTo = min($pEnd, date('Y-m-d', strtotime($pFrom . ' +' . ((int) date('j') - 1) . ' days'))); }
    else { $from = date('Y-01-01'); $pFrom = (date('Y') - 1) . '-01-01'; $pEnd = (date('Y') - 1) . '-12-31'; $pTo = date('Y-m-d', strtotime($today . ' -1 year')); }
    $f = cdp_mgmtFilters(['from' => $from, 'to' => $today]);
    $scope = $f['scope'] . sl_opsScope('o');
    $a = $f['scope'] === '' ? sl_opsScope('a') : str_replace('o.', 'a.', $scope);
    $money = $f['money'] && cdp_financeEnabled();
    $sea = sl_moduleEnabled('sea');
    $one = function (string $x, string $y) use ($scope, $a, $sea) {
        $s = cdp_mgmtShipmentStats($x, $y, $scope);
        $q = $sea ? sl_row("SELECT COUNT(*) AS n, COALESCE(SUM(a.total_order),0) AS t FROM cdb_customers_packages a WHERE a.status_courier <> 21 AND a.order_date BETWEEN :f AND :t $a", [':f' => $x, ':t' => $y . ' 23:59:59']) : null;
        return ['in' => $s['n'] + (int) ($q->n ?? 0), 'pk' => (int) ($q->n ?? 0), 'rev' => $s['revenue'] + (float) ($q->t ?? 0), 'out' => cdp_mgmtDelivery($x, $y, $scope)['handed']];
    };
    $cur = $one($from, $today);
    $prev = $one($pFrom, $pTo);
    // Series: per day for a week or a month, per month for a year; the period before in full
    $year = $p === 'year';
    $k = $year ? '%Y-%m' : '%Y-%m-%d';
    $map = [];
    foreach (pa_rows("SELECT DATE_FORMAT(o.order_date,'$k') AS d, COUNT(*) AS n FROM cdb_add_order o WHERE " . cdp_mgmtShipBase() . " AND o.order_date BETWEEN :f AND :t $scope GROUP BY d", [':f' => $pFrom, ':t' => $today]) as $r) $map[$r->d] = (int) $r->n;
    if ($sea) foreach (pa_rows("SELECT DATE_FORMAT(a.order_date,'$k') AS d, COUNT(*) AS n FROM cdb_customers_packages a WHERE a.status_courier <> 21 AND a.order_date BETWEEN :f AND :t $a GROUP BY d", [':f' => $pFrom, ':t' => $today . ' 23:59:59']) as $r) $map[$r->d] = ($map[$r->d] ?? 0) + (int) $r->n;
    $line = function (string $x, string $y) use ($map, $year) {
        $o = [];
        if ($year) { for ($t = strtotime(substr($x, 0, 7) . '-01'); $t <= strtotime($y); $t = strtotime('+1 month', $t)) $o[] = $map[date('Y-m', $t)] ?? 0; }
        else for ($t = strtotime($x); $t <= strtotime($y); $t = strtotime('+1 day', $t)) $o[] = $map[date('Y-m-d', $t)] ?? 0;
        return $o;
    };
    $delayed = cdp_mgmtDelayed($scope, 1)['count'];
    $openN = pa_val('SELECT COUNT(*) FROM cdb_add_order o WHERE ' . cdp_mgmtShipBase() . " AND o.status_courier NOT IN (8, 15) $scope");
    $br = [];
    foreach (pa_rows("SELECT COALESCE(b.name_branch,'No branch') AS name, COUNT(*) AS n FROM cdb_add_order o LEFT JOIN cdb_branchoffices b ON b.id = o.agency WHERE " . cdp_mgmtShipBase() . " AND o.order_date BETWEEN :f AND :t $scope GROUP BY name", [':f' => $from, ':t' => $today]) as $r) $br[$r->name] = (int) $r->n;
    if ($sea) foreach (pa_rows("SELECT COALESCE(b.name_branch,'No branch') AS name, COUNT(*) AS n FROM cdb_customers_packages a LEFT JOIN cdb_branchoffices b ON b.id = a.agency WHERE a.status_courier <> 21 AND a.order_date BETWEEN :f AND :t $a GROUP BY name", [':f' => $from, ':t' => $today . ' 23:59:59']) as $r) $br[$r->name] = ($br[$r->name] ?? 0) + (int) $r->n;
    arsort($br);
    return ['p' => $p, 'from' => $from, 'to' => $today, 'cur' => $cur, 'prev' => $prev, 'late' => $delayed, 'open' => $openN, 'money' => $money, 'sea' => $sea, 'line' => $line($from, $today), 'line2' => $line($pFrom, $pEnd),
        'labels' => ['week' => ['Mon', 'Wed', 'Fri', 'Sun'], 'month' => ['1', '10', '20', (string) date('t')], 'year' => ['Jan', 'May', 'Sep', 'Dec']][$p], 'slots' => ['week' => 7, 'month' => max((int) date('t'), (int) date('t', strtotime($pFrom))), 'year' => 12][$p],
        'branches' => $br, 'scope' => pa_scopeName(), 'before' => ['week' => 'last week', 'month' => 'last month', 'year' => 'last year'][$p],
        'pdf' => cdp_canExportData() && cdp_financeEnabled() && $f['scope'] . sl_opsScope('o') === '' ? 'ajax/mgmt/mgmt_ajax.php?' . http_build_query(['action' => 'export', 'format' => 'pdf', 'from' => $from, 'to' => $today]) : ''];
}

/* ------------------------------------------------------------------ Number audit */
/** Same rule as package_forensics.php: administrators who may read the activity log. */
function pa_mayNumbers($user): bool
{
    $lvl = (int) $user->userlevel;
    return sl_moduleEnabled('audit') && (cdp_roleHasFlag($lvl, 'is_admin') || cdp_roleHasFlag($lvl, 'is_superadmin')) && $user->cdp_hasPermission('view_activity_logs');
}

/** Numbers handed out since $from that no record carries, without the ones still held by an open form today. */
function pa_gapCount(string $from): int
{
    require_once CDP_ROOT . '/helpers/package_forensics.php';
    $held = pa_heldNumbers();
    return count(array_filter(cdp_pfGhostNumbers($from, date('Y-m-d'), [], []), fn($g) => !isset($held[$g['raw_no']])));
}

/** Numbers an open form is holding right now (issued in the last 12 hours, not saved yet): number => true. */
function pa_heldNumbers(): array
{
    $o = [];
    if (sl_columnExists('cdb_unique_ids', 'status')) foreach (pa_rows("SELECT value FROM cdb_unique_ids WHERE status IN ('held','saving') AND created_at >= NOW() - INTERVAL 12 HOUR") as $r) $o[(string) $r->value] = true;
    return $o;
}

function pa_numbers(string $p): array
{
    require_once CDP_ROOT . '/helpers/package_forensics.php';
    $p = in_array($p, ['week', 'month', 'year'], true) ? $p : 'year';
    $to = date('Y-m-d');
    $from = ['week' => date('Y-m-d', strtotime('monday this week')), 'month' => date('Y-m-01'), 'year' => date('Y-01-01')][$p];
    $b = [':f' => $from . ' 00:00:00', ':t' => $to . ' 23:59:59'];
    $people = [];
    foreach (['cdb_add_order', 'cdb_customers_packages'] as $t) foreach (pa_rows("SELECT user_id, COUNT(*) AS n FROM $t WHERE order_date BETWEEN :f AND :t GROUP BY user_id", $b) as $r) $people[(int) $r->user_id] = ($people[(int) $r->user_id] ?? 0) + (int) $r->n;
    $used = array_sum($people);
    foreach (['cdb_consolidate' => 'c_date', 'cdb_consolidate_packages' => 'c_date'] as $t => $c) if (sl_tableExists($t) && sl_columnExists($t, $c)) $used += pa_val("SELECT COUNT(*) FROM $t WHERE $c BETWEEN :f AND :t", $b);
    arsort($people);
    // Pair each gap with the record probably saved in its place (cheap only for a short span)
    $gaps = cdp_pfGhostNumbers($from, $to, [], []);
    if ($gaps) {
        $first = substr((string) $gaps[0]['given_at'], 0, 10);
        if (strtotime($to) - strtotime($first) <= 62 * 86400) $gaps = cdp_pfGhostNumbers($first, $to, cdp_pfRecords($first, $to), cdp_pfRejectedAttempts($first, $to));
    }
    $names = [];
    foreach (array_slice($people, 0, 8, true) as $id => $n) $names[] = [$id ? preg_replace(['/ \([^)]*\)$/', '/^#(\d+)$/'], ['', 'Account $1, removed'], cdp_pfUserName($id)) : 'No name recorded', $n];
    return ['p' => $p, 'from' => $from, 'to' => $to, 'used' => $used, 'gaps' => array_reverse($gaps), 'held' => pa_heldNumbers(), 'people' => $names, 'more' => max(0, count($people) - 8), 'dupes' => cdp_pfDuplicates()];
}

/* ------------------------------------------------------------------ Package trace (package_forensics.php?q=) */
/**
 * One package by its number. With the Forensics permission: the full engine (every log). Without it: what the package
 * audit itself reads (activity log, record history, number registry).
 */
function pa_packageTrace($user, string $q, ?array $lookup): array
{
    $d = ['q' => $q, 'full' => $user->cdp_hasPermission('view_forensics') && sl_deskPage('forensics') !== '', 'rec' => null, 'results' => [], 'lost' => [], 'events' => []];
    if ($q === '') return $d;
    require_once CDP_ROOT . '/helpers/export_guard.php';
    require_once CDP_ROOT . '/views/sl/data/forensics.php';
    if ($d['full']) {
        $t = sl_forensics_trace(['q' => $q]);
        return ['lost' => $t['ghosts']] + $t + $d;
    }
    foreach ($lookup['records'] ?? [] as $r) $d['results'][] = ['t' => ['Package' => 'sea', 'Pickup' => 'pickup'][$r['type']] ?? 'air', 'id' => $r['id'], 'trk' => $r['number'], 'date' => $r['at'], 'customer' => $r['customer'], 'status' => $r['status'], 'by' => $r['by']];
    foreach ($lookup['registry'] ?? [] as $r) $d['lost'][] = ['value' => $r['value'], 'at' => $r['at'], 'by' => $r['issued_to'], 'scope' => $r['scope']];
    $e = fn($at, $who, $title, $detail, $icon) => ['ts' => (string) $at, 'src' => 'activity', 'icon' => $icon, 'tone' => 'plain', 'title' => $title, 'detail' => $detail, 'who' => $who];
    foreach ($lookup['records'] ?? [] as $r) $d['events'][] = $e($r['at'], $r['by'], $r['type'] . ' ' . $r['number'] . ' saved', $r['customer'], 'i-plus');
    foreach ($lookup['log'] ?? [] as $r) $d['events'][] = $e($r['at'], $r['user'], ucfirst((string) ($r['what'] ?: $r['action'])), $r['posted'], 'i-edit');
    foreach ($lookup['history'] ?? [] as $r) $d['events'][] = $e($r['at'], $r['user'], ucfirst((string) $r['what']), $r['record'], 'i-clock');
    return $d;
}
