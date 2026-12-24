<?php
/**
 * Role homes for the staff phone app (design canvas Page 2: M-HSuper, M-HAdmin, M-HBranch, M-HOps, M-HWh,
 * M-HDispatch, M-HCs, M-HFin, M-HCash, M-HHr, M-HDev, M-HAgent and the M-VRoles explainer).
 *
 * sl_roleHome($user, $userData, $d, $ph) detects the role of the signed-in person and returns what the top of
 * their home screen shows: the identity card, the "why this role" note, four KPIs with 12-day sparklines,
 * "Your work today" rows, the role's quick actions and, for a super admin, the "View the app as" chips.
 *
 * Detection, in the order of the M-VRoles explainer:
 *   1. user level flags      is_superadmin -> superadmin, is_admin -> admin (director), is_agency -> agent
 *   2. permissions           view_developer (without an admin flag) -> developer
 *   3. staff job role        cdb_staff_profiles.job_role (branch_manager, operations, warehouse_operator, dispatch_officer,
 *                            customer_service, finance_officer, cashier, hr, agent)
 *   4. HR department         cdb_department_members / cdb_hr_employees department name (Human resources, Finance, Warehouse…)
 *   5. permissions           what the person may do (finance, warehouse, support, pickups) when nothing above decides
 * Every figure is computed from tables that exist and gated by the viewer's permissions; absent data is said plainly.
 */
require_once __DIR__ . '/sl_view.php';
require_once __DIR__ . '/sl_routes.php';
require_once __DIR__ . '/rbac.php';
require_once __DIR__ . '/querys.php'; // cdp_getAgencyContext
require_once __DIR__ . '/finance_switch.php';
if (defined('CDP_ROOT') && is_file(CDP_ROOT . '/views/sl/data/phone_home.php')) {
    require_once CDP_ROOT . '/views/sl/data/phone_home.php';
}

/** The roles the app knows, in the order of the explainer. key => definition. */
function sl_roleHomeCatalog(): array
{
    return [
        'superadmin' => ['label' => 'Super Admin', 'dept' => 'Manage', 'badge' => 'super-admin', 'icon' => 'shield', 'artboard' => 'M-HSuper',
            'rule' => 'user level with is_superadmin', 'blurb' => 'Sees every module, branch and setting; can view the app as any role.'],
        'admin' => ['label' => 'Director', 'dept' => 'Manage', 'badge' => 'director', 'icon' => 'star', 'artboard' => 'M-HAdmin',
            'rule' => 'user level with is_admin, job role "administrator"', 'blurb' => 'Everything except Developer tools.'],
        'branch_manager' => ['label' => 'Branch manager', 'dept' => 'Branch', 'badge' => 'manager', 'icon' => 'warehouse', 'artboard' => 'M-HBranch',
            'rule' => 'staff job role "branch_manager"', 'blurb' => 'Branch-scoped: sees only the branch’s parcels, staff and till.'],
        'operations' => ['label' => 'Operations officer', 'dept' => 'Operations', 'badge' => 'operations', 'icon' => 'plane', 'artboard' => 'M-HOps',
            'rule' => 'staff job role "operations" (air & sea freight desk)', 'blurb' => 'No money, HR or settings.'],
        'warehouse' => ['label' => 'Warehouse operator', 'dept' => 'Warehouse', 'badge' => 'warehouse', 'icon' => 'scan', 'artboard' => 'M-HWh',
            'rule' => 'staff job role "warehouse_operator"', 'blurb' => 'Scan-first app: intake, shelves, hand-out. No prices.'],
        'dispatch' => ['label' => 'Dispatch officer', 'dept' => 'Delivery & riders', 'badge' => 'courier', 'icon' => 'route', 'artboard' => 'M-HDispatch',
            'rule' => 'staff job role "dispatch_officer"', 'blurb' => 'Riders, routes and deliveries; no finance.'],
        'customer_service' => ['label' => 'Customer service', 'dept' => 'Customer care', 'badge' => 'customer-service', 'icon' => 'ticket', 'artboard' => 'M-HCs',
            'rule' => 'staff job role "customer_service" (or staff rank 2)', 'blurb' => 'Tickets, WhatsApp and customer lookup.'],
        'finance' => ['label' => 'Finance officer', 'dept' => 'Finance & accounting', 'badge' => 'finance', 'icon' => 'dollar', 'artboard' => 'M-HFin',
            'rule' => 'staff job role "finance_officer" + Finance module on', 'blurb' => 'Accounting, bills, receivables.'],
        'cashier' => ['label' => 'Cashier', 'dept' => 'Front desk', 'badge' => 'cashier', 'icon' => 'receipt', 'artboard' => 'M-HCash',
            'rule' => 'job role "cashier" (finance_officer scoped to the till)', 'blurb' => 'Takes payments and hands out paid parcels.'],
        'hr' => ['label' => 'HR officer', 'dept' => 'Human resources', 'badge' => '', 'icon' => 'users', 'artboard' => 'M-HHr',
            'rule' => 'HR department + HR & Payroll permissions (hr_view, leave_approve, salary_approve)', 'blurb' => 'People, pay and attendance.'],
        'developer' => ['label' => 'Developer', 'dept' => 'Engineering', 'badge' => 'developer', 'icon' => 'terminal', 'artboard' => 'M-HDev',
            'rule' => 'permission view_developer', 'blurb' => 'Developer tools and technical settings only; no customer money.'],
        'agent' => ['label' => 'Partner agent', 'dept' => 'Partner branch', 'badge' => 'agent', 'icon' => 'users', 'artboard' => 'M-HAgent',
            'rule' => 'user level with is_agency / job role "agent"', 'blurb' => 'Sees only its own customers, parcels and commission.'],
        'driver' => ['label' => 'Rider / driver', 'dept' => 'Rider app', 'badge' => 'rider', 'icon' => 'scooter', 'artboard' => 'M-RHome',
            'rule' => 'user level with is_driver · rider app', 'blurb' => 'Pickups and deliveries on the rider app.'],
        'client' => ['label' => 'Customer', 'dept' => 'Customer app', 'badge' => 'customer', 'icon' => 'user', 'artboard' => 'M-CHome',
            'rule' => 'user level with is_client · customer app', 'blurb' => 'Their own parcels, bills and recipients.'],
    ];
}

/** A query that never breaks the home screen: '' / 0 / [] when a table is missing or the query fails. */
function sl_rhRows(string $sql, array $binds = []): array
{
    try {
        return sl_rows($sql, $binds);
    } catch (Throwable $e) {
        return [];
    }
}

function sl_rhVal(string $sql, array $binds = [], $default = 0)
{
    try {
        return sl_scalar($sql, $binds, $default);
    } catch (Throwable $e) {
        return $default;
    }
}

function sl_rhRow(string $sql, array $binds = [])
{
    try {
        return sl_row($sql, $binds);
    } catch (Throwable $e) {
        return null;
    }
}

/** True when every named table exists. */
function sl_rhHas(string ...$tables): bool
{
    static $cache = [];
    foreach ($tables as $t) {
        if (!isset($cache[$t])) {
            try {
                $cache[$t] = sl_tableExists($t);
            } catch (Throwable $e) {
                $cache[$t] = false;
            }
        }
        if (!$cache[$t]) return false;
    }
    return true;
}

/** 12 sparkline bars from a daily SQL (SELECT d, n … WHERE … >= :from GROUP BY d); [] when the table is absent. */
function sl_rhSpark(string $sql, string ...$tables): array
{
    if ($tables && !sl_rhHas(...$tables)) return [];
    if (!function_exists('sl_phHomeDaily')) return [];
    try {
        return sl_phHomeSpark(sl_phHomeDaily($sql, 12));
    } catch (Throwable $e) {
        return [];
    }
}

/** Role key of a staff job role string (cdb_staff_profiles.job_role), '' when it is not a home we know. */
function sl_rhJobRoleKey(string $job): string
{
    $job = strtolower(trim($job));
    $map = ['administrator' => 'admin', 'branch_manager' => 'branch_manager', 'operations' => 'operations', 'operations_officer' => 'operations',
        'warehouse_operator' => 'warehouse', 'warehouse' => 'warehouse', 'dispatch_officer' => 'dispatch', 'dispatch' => 'dispatch',
        'customer_service' => 'customer_service', 'finance_officer' => 'finance', 'finance' => 'finance', 'cashier' => 'cashier',
        'hr' => 'hr', 'hr_officer' => 'hr', 'developer' => 'developer', 'agent' => 'agent', 'driver' => 'driver'];
    return $map[$job] ?? '';
}

/** Role key of a department name (HR & Payroll departments, Staff & Roles departments), '' when none matches. */
function sl_rhDeptKey(string $name): string
{
    $l = strtolower($name);
    foreach (['human' => 'hr', 'hr' => 'hr', 'people' => 'hr', 'payroll' => 'hr', 'cash' => 'cashier', 'front desk' => 'cashier', 'till' => 'cashier',
        'financ' => 'finance', 'account' => 'finance', 'warehouse' => 'warehouse', 'dispatch' => 'dispatch', 'deliver' => 'dispatch', 'rider' => 'dispatch',
        'operation' => 'operations', 'freight' => 'operations', 'customer' => 'customer_service', 'support' => 'customer_service', 'care' => 'customer_service',
        'service' => 'customer_service', 'engineer' => 'developer', 'develop' => 'developer', 'it ' => 'developer', 'branch' => 'branch_manager', 'partner' => 'agent', 'agen' => 'agent'] as $k => $key) {
        if (strpos($l, $k) !== false) return $key;
    }
    return '';
}

/**
 * Detect the role of a user. Returns ['key' => …, 'rule' => 'user level 9 (is_superadmin)', 'job' => job role string,
 * 'depts' => [names], 'branch' => branch name or '', 'city' => city or ''].
 */
function sl_roleHomeDetect($user, $userData = null): array
{
    $uid = (int) ($user->uid ?? ($_SESSION['userid'] ?? 0));
    $lvl = (int) ($user->userlevel ?? ($_SESSION['userlevel'] ?? 0));
    $perms = (array) $user->cdp_getUserPermissions();
    $has = fn($p) => in_array('*', $perms, true) || $user->cdp_hasPermission($p);

    // staff profile (job role, home branch), departments
    $job = '';
    $branch = '';
    $city = '';
    if (sl_rhHas('cdb_staff_profiles')) {
        $p = sl_rhRow('SELECT p.job_role, p.status, b.name, b.city FROM cdb_staff_profiles p LEFT JOIN cdb_staff_branches b ON b.id = p.home_branch_id WHERE p.user_id = :u', [':u' => $uid]);
        if ($p && (string) $p->status === 'active') {
            $job = (string) $p->job_role;
            $branch = (string) ($p->name ?? '');
            $city = (string) ($p->city ?? '');
        }
    }
    $depts = [];
    if (sl_rhHas('cdb_department_members', 'cdb_departments')) {
        foreach (sl_rhRows('SELECT d.name FROM cdb_department_members m JOIN cdb_departments d ON d.id = m.department_id WHERE m.user_id = :u ORDER BY d.name', [':u' => $uid]) as $r) $depts[] = (string) $r->name;
    }
    if (sl_rhHas('cdb_hr_employees', 'cdb_departments')) {
        $hr = sl_rhRow('SELECT d.name dept, b.name branch, b.city FROM cdb_hr_employees e LEFT JOIN cdb_departments d ON d.id = e.department_id LEFT JOIN cdb_staff_branches b ON b.id = e.branch_id WHERE e.user_id = :u', [':u' => $uid]);
        if ($hr) {
            if ((string) $hr->dept !== '' && !in_array((string) $hr->dept, $depts, true)) $depts[] = (string) $hr->dept;
            if ($branch === '' && (string) ($hr->branch ?? '') !== '') { $branch = (string) $hr->branch; $city = (string) ($hr->city ?? ''); }
        }
    }
    $out = ['key' => '', 'rule' => '', 'job' => $job, 'depts' => $depts, 'branch' => $branch, 'city' => $city];
    $jobKey = sl_rhJobRoleKey($job);

    if (cdp_roleHasFlag($lvl, 'is_superadmin') || $lvl === 9) {
        return array_merge($out, ['key' => 'superadmin', 'rule' => 'user level ' . $lvl . ' (is_superadmin)']);
    }
    if (cdp_roleHasFlag($lvl, 'is_client') || $lvl === 1) {
        return array_merge($out, ['key' => 'client', 'rule' => 'user level ' . $lvl . ' (is_client)']);
    }
    if (cdp_roleHasFlag($lvl, 'is_driver') || $lvl === 3) {
        return array_merge($out, ['key' => 'driver', 'rule' => 'user level ' . $lvl . ' (is_driver)']);
    }
    if (cdp_roleHasFlag($lvl, 'is_agency') || $jobKey === 'agent') {
        return array_merge($out, ['key' => 'agent', 'rule' => cdp_roleHasFlag($lvl, 'is_agency') ? 'user level ' . $lvl . ' (is_agency)' : 'staff job role "agent"']);
    }
    if (cdp_roleHasFlag($lvl, 'is_admin') || $lvl === 2) {
        return array_merge($out, ['key' => 'admin', 'rule' => 'user level ' . $lvl . ' (is_admin)' . ($job !== '' ? ' with job role "' . $job . '"' : '')]);
    }
    if ($has('view_developer')) {
        return array_merge($out, ['key' => 'developer', 'rule' => 'permission view_developer']);
    }
    if ($jobKey !== '' && $jobKey !== 'admin') {
        // a finance officer in the HR department runs HR & Payroll: the department wins over the generic job role
        if ($jobKey === 'finance' && in_array('hr', array_map('sl_rhDeptKey', $depts), true) && $has(['hr_view', 'leave_approve', 'salary_approve'])) {
            return array_merge($out, ['key' => 'hr', 'rule' => 'HR department + HR & Payroll permissions']);
        }
        if ($jobKey === 'finance' && function_exists('cdp_financeEnabled') && !cdp_financeEnabled()) {
            return array_merge($out, ['key' => 'cashier', 'rule' => 'staff job role "' . $job . '" with the Finance module off']);
        }
        return array_merge($out, ['key' => $jobKey, 'rule' => 'staff job role "' . $job . '"']);
    }
    foreach ($depts as $dn) {
        $k = sl_rhDeptKey($dn);
        if ($k === 'hr' && !$has(['hr_view', 'leave_approve', 'salary_approve'])) continue;
        if ($k === 'finance' && function_exists('cdp_financeEnabled') && !cdp_financeEnabled()) $k = 'cashier';
        if ($k !== '') return array_merge($out, ['key' => $k, 'rule' => 'department "' . $dn . '"']);
    }
    // what the person may do
    if ($has(['hr_view', 'leave_approve', 'salary_approve'])) return array_merge($out, ['key' => 'hr', 'rule' => 'HR & Payroll permissions']);
    if ($has(['accounting_view', 'view_financial_overview', 'view_receivable_accounts'])) return array_merge($out, ['key' => 'finance', 'rule' => 'finance permissions']);
    if ($has(['dispatch_riders', 'assign_drivers'])) return array_merge($out, ['key' => 'dispatch', 'rule' => 'rider dispatch permissions']);
    if ($has(['package_intake', 'warehouse_deliver_package', 'warehouse_view'])) return array_merge($out, ['key' => 'warehouse', 'rule' => 'warehouse permissions']);
    if ($has(['add_consolidate_shipment', 'view_consolidate_list', 'view_freight'])) return array_merge($out, ['key' => 'operations', 'rule' => 'freight permissions']);
    require_once __DIR__ . '/staffops.php';
    return array_merge($out, ['key' => 'customer_service', 'rule' => 'staff rank ' . (function_exists('cdp_opsRank') ? cdp_opsRank($user) : 2) . ' (default staff home)']);
}

/** How many pages and groups of the staff menu this person may open (no counts: sl_navResolve's live counters are not needed here). */
function sl_roleHomeMenuSize(): array
{
    require_once __DIR__ . '/sl_nav.php';
    if (is_file(__DIR__ . '/sl_modules.php')) require_once __DIR__ . '/sl_modules.php';
    $fin = function_exists('cdp_financeEnabled') ? cdp_financeEnabled() : true;
    $items = 0;
    $groups = 0;
    try {
        foreach (sl_navStaff() as $g) {
            if (!empty($g['finance']) && !$fin) continue;
            $n = 0;
            foreach ($g['items'] as $it) {
                if (!empty($it['finance']) && !$fin) continue;
                if (!sl_navAllowed($it['perm'], $it)) continue;
                if (function_exists('sl_navItemEnabled') && !sl_navItemEnabled($it['id'])) continue;
                $n++;
                foreach ($it['children'] ?? [] as $c) {
                    if (sl_navAllowed($c['perm'] ?? null, $c)) $n++;
                }
            }
            if ($n) { $groups++; $items += $n; }
        }
    } catch (Throwable $e) {
        return [0, 0];
    }
    return [$items, $groups];
}

/** One signed-in-able account per role (for "View the app as"): key => [id, name]; only roles someone holds. */
function sl_roleHomePreviewUsers(): array
{
    $out = [];
    // someone tied to a branch may only view accounts of that branch (cdp_canViewAsAccount)
    $ctx = cdp_getAgencyContext((int) ($_SESSION['imp_original_userid'] ?? 0) ?: null);
    $mine = $ctx['is_restricted'] ? ' AND %sagency_id = ' . (int) ($ctx['agency_id'] ?: -1) : '';
    $b1 = str_replace('%s', '', $mine);
    $b2 = str_replace('%s', 'u.', $mine);
    $pick = function (string $key, string $sql, array $b = []) use (&$out) {
        if (isset($out[$key])) return;
        $r = sl_rhRow($sql, $b);
        if ($r) $out[$key] = ['id' => (int) $r->id, 'name' => trim((string) $r->fname . ' ' . (string) $r->lname)];
    };
    $flagIds = function (string $flag): array {
        $ids = [];
        foreach (cdp_roleFlagsMap() as $rid => $r) if (cdp_roleHasFlag((int) $rid, $flag)) $ids[] = (int) $rid;
        return $ids;
    };
    $in = fn(array $ids) => $ids ? implode(',', $ids) : '0';
    $adminIds = array_diff($flagIds('is_admin'), $flagIds('is_superadmin'));
    $pick('admin', 'SELECT id, fname, lname FROM cdb_users WHERE active = 1 AND userlevel IN (' . $in(array_values($adminIds) ?: [2]) . ')' . $b1 . ' ORDER BY lastlogin DESC LIMIT 1');
    if (sl_rhHas('cdb_staff_profiles')) {
        foreach (['branch_manager' => "'branch_manager'", 'operations' => "'operations','operations_officer'", 'warehouse' => "'warehouse_operator','warehouse'", 'dispatch' => "'dispatch_officer','dispatch'",
            'customer_service' => "'customer_service'", 'finance' => "'finance_officer','finance'", 'cashier' => "'cashier'", 'hr' => "'hr','hr_officer'", 'agent' => "'agent'"] as $key => $roles) {
            $pick($key, "SELECT u.id, u.fname, u.lname FROM cdb_staff_profiles p JOIN cdb_users u ON u.id = p.user_id WHERE p.status = 'active' AND p.job_role IN ($roles) AND u.active = 1$b2 ORDER BY u.lastlogin DESC LIMIT 1");
        }
    }
    if (sl_rhHas('cdb_department_members', 'cdb_departments')) {
        foreach (sl_rhRows('SELECT d.name, MIN(u.id) id FROM cdb_departments d JOIN cdb_department_members m ON m.department_id = d.id JOIN cdb_users u ON u.id = m.user_id AND u.active = 1' . $b2 . ' GROUP BY d.id, d.name') as $r) {
            $k = sl_rhDeptKey((string) $r->name);
            if ($k !== '') $pick($k, 'SELECT id, fname, lname FROM cdb_users WHERE id = :id', [':id' => (int) $r->id]);
        }
    }
    $pick('agent', 'SELECT id, fname, lname FROM cdb_users WHERE active = 1 AND userlevel IN (' . $in($flagIds('is_agency') ?: [6]) . ')' . $b1 . ' ORDER BY lastlogin DESC LIMIT 1');
    $pick('driver', 'SELECT id, fname, lname FROM cdb_users WHERE active = 1 AND userlevel IN (' . $in($flagIds('is_driver') ?: [3]) . ')' . $b1 . ' ORDER BY lastlogin DESC LIMIT 1');
    $pick('client', 'SELECT id, fname, lname FROM cdb_users WHERE active = 1 AND userlevel IN (' . $in($flagIds('is_client') ?: [1]) . ')' . $b1 . ' ORDER BY lastlogin DESC LIMIT 1');
    // a developer: anyone whose role carries view_developer (resolved per role)
    if (!isset($out['developer'])) {
        foreach (cdp_roleFlagsMap() as $rid => $r) {
            if (cdp_roleHasFlag((int) $rid, 'is_superadmin') || cdp_roleHasFlag((int) $rid, 'is_admin') || cdp_roleHasFlag((int) $rid, 'is_client') || cdp_roleHasFlag((int) $rid, 'is_driver')) continue;
            $perms = function_exists('cdp_resolveRolePermissions') ? (array) cdp_resolveRolePermissions((int) $rid) : [];
            if (in_array('view_developer', $perms, true)) {
                $pick('developer', 'SELECT id, fname, lname FROM cdb_users WHERE active = 1 AND userlevel = :l' . $b1 . ' ORDER BY lastlogin DESC LIMIT 1', [':l' => (int) $rid]);
                if (isset($out['developer'])) break;
            }
        }
    }
    return $out;
}

/** How many active accounts each role home has: key => n. */
function sl_roleHomeMembers(): array
{
    $n = array_fill_keys(array_keys(sl_roleHomeCatalog()), 0);
    $flagIds = function (string $flag): array {
        $ids = [];
        foreach (cdp_roleFlagsMap() as $rid => $r) if (cdp_roleHasFlag((int) $rid, $flag)) $ids[] = (int) $rid;
        return $ids;
    };
    $count = fn(array $ids) => $ids ? (int) sl_rhVal('SELECT COUNT(*) FROM cdb_users WHERE active = 1 AND userlevel IN (' . implode(',', $ids) . ')') : 0;
    $super = $flagIds('is_superadmin');
    $n['superadmin'] = $count($super ?: [9]);
    $n['admin'] = $count(array_values(array_diff($flagIds('is_admin') ?: [2], $super)));
    $n['agent'] = $count($flagIds('is_agency') ?: [6]);
    $n['driver'] = $count($flagIds('is_driver') ?: [3]);
    $n['client'] = $count($flagIds('is_client') ?: [1]);
    if (sl_rhHas('cdb_staff_profiles')) {
        foreach (sl_rhRows("SELECT p.job_role, COUNT(*) n FROM cdb_staff_profiles p JOIN cdb_users u ON u.id = p.user_id AND u.active = 1 WHERE p.status = 'active' GROUP BY p.job_role") as $r) {
            $k = sl_rhJobRoleKey((string) $r->job_role);
            if ($k !== '' && !in_array($k, ['admin', 'agent', 'driver'], true)) $n[$k] += (int) $r->n;
        }
    }
    return $n;
}

/** Badge markup for a role key: the badge image when the app has one, otherwise an icon in a .rv-bd box. */
function sl_roleHomeBadge(string $key, int $height = 54, string $extra = ''): string
{
    $def = sl_roleHomeCatalog()[$key] ?? ['badge' => '', 'icon' => 'user', 'label' => 'Staff'];
    $file = $def['badge'] !== '' ? 'assets/swiftlane/badges/' . $def['badge'] . '.webp' : '';
    if ($file !== '' && defined('CDP_ROOT') && is_file(CDP_ROOT . '/' . $file)) {
        $src = function_exists('cdp_asset') ? cdp_asset($file) : $file;
        $w = (int) round($height * 294 / 250);
        return '<img class="rv-badge' . ($extra !== '' ? ' ' . h($extra) : '') . '" src="' . h($src) . '" alt="' . h($def['label']) . ' badge" width="' . $w . '" height="' . $height . '" style="width:' . $w . 'px;height:auto;flex:none" loading="lazy" decoding="async">';
    }
    return '<span class="rv-bd rv-badge' . ($extra !== '' ? ' ' . h($extra) : '') . '" role="img" aria-label="' . h($def['label']) . ' badge"><i class="ic i-' . h($def['icon']) . '" aria-hidden="true"></i></span>';
}

/**
 * Everything the role header of the home screen shows.
 * $d = sl_overviewData(), $ph = sl_phoneHomeData() (both optional: figures fall back to their own queries).
 */
function sl_roleHome($user, $userData, array $d = [], array $ph = []): array
{
    $det = sl_roleHomeDetect($user, $userData);
    $key = $det['key'] ?: 'customer_service';
    $cat = sl_roleHomeCatalog();
    $def = $cat[$key] ?? $cat['customer_service'];
    $uid = (int) ($user->uid ?? ($_SESSION['userid'] ?? 0));
    $can = fn($p) => $user->cdp_hasPermission($p);
    $nav = function ($k) { require_once __DIR__ . '/sl_nav.php'; return function_exists('sl_navAllowed') && sl_navAllowed($k, []); };
    $finOn = function_exists('cdp_financeEnabled') ? cdp_financeEnabled() : true;
    $money = $finOn && function_exists('cdp_canViewMoney') && cdp_canViewMoney($user, 'dashboard');
    $agency = '';
    if (function_exists('sl_navAgencyWhere')) { $agency = sl_navAgencyWhere('a'); } else { require_once __DIR__ . '/sl_nav.php'; $agency = sl_navAgencyWhere('a'); }
    $today = date('Y-m-d');
    $monthStart = date('Y-m-01');
    $pl = fn($n, $w) => sl_num($n) . ' ' . $w . ((int) $n === 1 ? '' : 's');
    $pct = fn($a, $b) => $b > 0 ? sl_pct($a, $b) : 0;

    // identity line: "Management · All branches", "Operations · East Legon hub", "Partner branch · Takoradi"
    $place = $det['branch'] !== '' ? $det['branch'] . ($det['city'] !== '' && stripos($det['branch'], $det['city']) === false ? ' · ' . $det['city'] : '') : '';
    if ($key === 'superadmin') $place = 'All branches';
    if ($place === '' && $key === 'developer') $place = 'Remote';
    if ($place === '') $place = $det['depts'] ? '' : 'Head office';
    $dept = $def['dept'];
    if ($key === 'hr' && $det['depts']) $dept = $det['depts'][0];
    if ($key === 'branch_manager' && $det['branch'] !== '') { $dept = $det['branch']; $place = $det['city']; }
    $scope = trim($dept . ($place !== '' ? ' · ' . $place : ''), ' ·');
    [$menuItems, $menuGroups] = sl_roleHomeMenuSize();

    $kpis = [];   // [icon, label, value, note, trend ('' | up | warn | down), spark[]]
    $work = [];   // [icon, title, sub, pill, pillCls, href]
    $actions = [];
    $chips = [];
    $K = function (string $icon, string $label, string $value, string $note = '', string $trend = '', array $spark = []) use (&$kpis) { $kpis[] = compact('icon', 'label', 'value', 'note', 'trend', 'spark'); };
    $W = function (string $icon, string $title, string $sub, string $pill, string $cls, string $href) use (&$work) { $work[] = compact('icon', 'title', 'sub', 'pill', 'cls', 'href'); };
    $A = function (string $icon, string $label, string $href) use (&$actions) { $actions[] = compact('icon', 'label', 'href'); };

    // figures many roles share (the Overview already has them when $d is passed)
    $wh = $d['warehouse'] ?? [];
    $inBay = (int) ($wh['used'] ?? sl_rhVal("SELECT COUNT(*) FROM cdb_add_order a WHERE a.is_deleted = 0 AND a.status_courier IN (4,6,32) $agency"));
    $awaiting = (int) ($wh['awaiting'] ?? sl_rhVal("SELECT COUNT(*) FROM cdb_add_order a WHERE a.is_deleted = 0 AND a.status_courier IN (6,32) $agency"));
    $arriving = (int) ($wh['arriving'] ?? sl_rhVal("SELECT COUNT(*) FROM cdb_add_order a WHERE a.is_deleted = 0 AND a.status_courier = 3 $agency"));
    $awaitingOld = (int) sl_rhVal("SELECT COUNT(*) FROM cdb_add_order a WHERE a.is_deleted = 0 AND a.status_courier IN (6,32) AND a.order_date < CURDATE() - INTERVAL 7 DAY $agency");
    $prealerts = (int) sl_rhVal('SELECT COUNT(*) FROM cdb_pre_alert WHERE is_package = 0');
    $sparkAir = $ph['sparkAir'] ?? sl_rhSpark("SELECT DATE(a.order_date) AS d, COUNT(*) AS n FROM cdb_add_order a WHERE a.is_deleted = 0 AND a.order_date >= :from $agency GROUP BY DATE(a.order_date)");
    $sparkOut = $ph['sparkOut'] ?? [];
    $sparkDelivered = fn() => sl_rhSpark("SELECT DATE(t.t_date) AS d, COUNT(DISTINCT t.order_track) AS n FROM cdb_courier_track t WHERE t.status_courier IN (8,15) AND t.t_date >= :from GROUP BY DATE(t.t_date)");
    $sparkPay = fn(string $where = '') => $money && sl_rhHas('cdb_fs_payments') ? sl_rhSpark("SELECT DATE(recorded_at) AS d, SUM(amount_ghs) AS n FROM cdb_fs_payments WHERE recorded_at >= :from $where GROUP BY DATE(recorded_at)") : [];
    $sparkShifts = fn() => sl_rhHas('cdb_staff_shifts') ? sl_rhSpark("SELECT shift_date AS d, SUM(status IN ('checked_in','completed')) AS n FROM cdb_staff_shifts WHERE shift_date >= :from GROUP BY shift_date") : [];
    $sparkPrealerts = fn() => sl_rhSpark('SELECT DATE(prealert_date) AS d, COUNT(*) AS n FROM cdb_pre_alert WHERE prealert_date >= :from GROUP BY DATE(prealert_date)');
    $staffShift = function () {
        if (!sl_rhHas('cdb_staff_shifts')) return null;
        return sl_rhRow("SELECT SUM(status = 'checked_in') AS on_shift, COUNT(*) AS planned, SUM(status = 'scheduled' AND start_time < CURTIME()) AS late FROM cdb_staff_shifts WHERE shift_date = CURDATE() AND status <> 'cancelled'");
    };
    $staffTotal = fn() => (int) sl_rhVal('SELECT COUNT(*) FROM cdb_users u WHERE u.active = 1 AND ' . (function_exists('sl_staffWhere') ? sl_staffWhere('u') : 'u.userlevel IN (2,4,9)'));
    $payToday = function (string $where = '') use ($money) {
        if (!$money || !sl_rhHas('cdb_fs_payments')) return null;
        return sl_rhRow("SELECT COALESCE(SUM(amount_ghs),0) AS amt, COUNT(*) AS n, COALESCE(SUM(CASE WHEN mode = 'cash' THEN amount_ghs END),0) AS cash, COALESCE(SUM(CASE WHEN mode IN ('momo','mobile_money','mobile money') THEN amount_ghs END),0) AS momo FROM cdb_fs_payments WHERE DATE(recorded_at) = CURDATE() AND refunded_at IS NULL $where");
    };
    $approvals = fn() => sl_rhHas('cdb_staff_approvals') ? (int) sl_rhVal("SELECT COUNT(*) FROM cdb_staff_approvals WHERE status = 'pending'") : 0;
    $leaveWaiting = fn() => sl_rhHas('cdb_hr_leave_requests') ? (int) sl_rhVal("SELECT COUNT(*) FROM cdb_hr_leave_requests WHERE status IN ('pending_manager','pending_hr','pending')") : 0;
    $payrollDraft = fn() => sl_rhHas('cdb_hr_payroll_runs') ? sl_rhRow("SELECT ref, period, total_net, headcount, status FROM cdb_hr_payroll_runs WHERE status = 'draft' ORDER BY period DESC LIMIT 1") : null;
    $devAlerts = fn() => sl_rhHas('cdb_dev_alerts') ? (int) sl_rhVal("SELECT COUNT(*) FROM cdb_dev_alerts WHERE status = 'active'") : 0;
    $loginFails = fn() => sl_rhHas('cdb_login_attempts') ? (int) sl_rhVal('SELECT COUNT(*) FROM cdb_login_attempts WHERE created_at >= NOW() - INTERVAL 24 HOUR') : 0;
    $hrHref = fn(string $tab) => 'hrm.php?tab=' . $tab;
    $ghs = fn($v) => 'GH₵' . number_format((float) $v, (float) $v >= 1000 ? 0 : 2);
    $period = fn(string $p) => preg_match('/^(\d{4})-(\d{2})$/', $p, $m) ? date('M Y', mktime(0, 0, 0, (int) $m[2], 1, (int) $m[1])) : $p;

    switch ($key) {
        case 'superadmin':
            if ($money) {
                $pay = $payToday();
                $rev = $pay ? (float) $pay->amt : (float) sl_rhVal("SELECT COALESCE(SUM(a.total_order),0) FROM cdb_add_order a WHERE a.is_deleted = 0 AND a.order_date >= CURDATE() AND a.order_date < CURDATE() + INTERVAL 1 DAY $agency");
                $K('dollar', 'Revenue today', $pay ? $ghs($rev) : sl_money($rev), $pay ? $pl($pay->n, 'payment') : ($ph['paid']['note'] ?? 'Shipments billed today'), !empty($ph['paid']['up']) ? 'up' : '', $pay ? $sparkPay() : ($ph['paid']['spark'] ?? $sparkAir));
            } else {
                $K('plus', 'Registered today', sl_num((int) sl_rhVal("SELECT COUNT(*) FROM cdb_add_order a WHERE a.is_deleted = 0 AND a.order_date >= CURDATE() $agency")), 'new air shipments', '', $sparkAir);
            }
            $active = (int) sl_rhVal("SELECT COUNT(*) FROM cdb_add_order a WHERE a.is_deleted = 0 AND a.status_courier NOT IN (8,15,21) $agency");
            $K('plane', 'Active air', sl_num($active), $arriving ? $pl($arriving, 'parcel') . ' arriving' : 'none arriving', '', $sparkAir);
            $sh = $staffShift();
            $K('users', 'Staff on shift', $sh ? sl_num((int) $sh->on_shift) : '—', $sh ? 'of ' . sl_num($staffTotal()) . ((int) $sh->late ? ' · ' . (int) $sh->late . ' late' : '') : 'no shift plan yet', $sh && (int) $sh->late ? 'warn' : '', $sparkShifts());
            $up = null;
            if (sl_rhHas('cdb_dev_metrics')) { $r = sl_rhRow('SELECT COUNT(*) AS n, SUM(COALESCE(web_ok, db_up)) AS ok FROM cdb_dev_metrics WHERE ts >= NOW() - INTERVAL 30 DAY'); if ($r && (int) $r->n) $up = round((int) $r->ok / (int) $r->n * 100, 2); }
            $al = $devAlerts();
            $K('activity', 'System health', $up !== null ? $up . '%' : '—', $al ? $pl($al, 'alert') : ($up !== null ? 'no alerts' : 'collector not running'), $al ? 'warn' : '', sl_rhHas('cdb_dev_metrics') ? sl_rhSpark('SELECT DATE(ts) AS d, 100 * AVG(COALESCE(web_ok, db_up)) AS n FROM cdb_dev_metrics WHERE ts >= :from GROUP BY DATE(ts)') : []);
            $ap = $approvals();
            if ($ap) $W('check', $pl($ap, 'approval') . ' waiting', 'Staff & Branches requests', 'Decide', 'pending', sl_route('StaffHub') . '#approvals');
            $lf = $loginFails();
            if ($lf) $W('shield', $pl($lf, 'failed sign-in') . ' in 24 h', 'Security Center · login attempts', 'Review', $lf >= 10 ? 'overdue' : 'pending', sl_route('SecurityCenter'));
            if ($al) { $top = sl_rhRow("SELECT title, service, severity FROM cdb_dev_alerts WHERE status = 'active' ORDER BY FIELD(severity,'critical','high','warning','info'), last_seen DESC LIMIT 1"); $W('alert', $top ? (string) $top->title : $pl($al, 'alert') . ' open', $top ? $top->service . ($al > 1 ? ' · ' . ($al - 1) . ' more' : '') : 'DevOps alerts', $top && in_array($top->severity, ['critical', 'high'], true) ? 'High' : 'Open', 'overdue', sl_route('DevAlerts')); }
            $pr = $payrollDraft();
            if ($pr) $W('dollar', $period((string) $pr->period) . ' payroll ready', 'Computed · needs approval' . ($money ? ' · ' . $ghs($pr->total_net / 100) : ''), 'Approve', 'pending', $hrHref('payroll'));
            $lv = $leaveWaiting();
            if ($lv) $W('calendar', $pl($lv, 'leave request'), 'Waiting for a decision', 'Decide', 'pending', $hrHref('leave'));
            $A('users', 'View as role', 'departments.php');
            $A('sliders', 'Modules', sl_route('ModuleController'));
            $A('key', 'Permissions', sl_route('StaffPermissions'));
            $A('book', 'All permissions', sl_route('PermissionCatalogue'));
            $A('shield', 'Security', sl_route('SecurityCenter'));
            $A('terminal', 'Developer', sl_route('DevConsole'));
            $A('gauge', 'Master view', sl_route('MasterView'));
            $A('chart', 'Reports', sl_route('Reports'));
            // View the app as: one real account per role, through view_as.php (rank rules of helpers/rbac.php)
            $prev = sl_roleHomePreviewUsers();
            $chipLabel = ['admin' => 'Director', 'branch_manager' => 'Branch', 'operations' => 'Operations', 'warehouse' => 'Warehouse', 'dispatch' => 'Dispatch', 'customer_service' => 'Customer care',
                'finance' => 'Finance', 'cashier' => 'Cashier', 'hr' => 'HR', 'developer' => 'Developer', 'agent' => 'Partner', 'driver' => 'Rider', 'client' => 'Customer'];
            foreach ($chipLabel as $ck => $cl) {
                $chips[] = ['key' => $ck, 'label' => $cl, 'href' => isset($prev[$ck]) ? 'view_as.php?id=' . $prev[$ck]['id'] : '', 'who' => $prev[$ck]['name'] ?? ''];
            }
            break;

        case 'admin':
            $rv = $d['revenue'] ?? null;
            if ($money) {
                $revM = $rv ? (float) $rv['value'] : (float) sl_rhVal("SELECT COALESCE(SUM(a.total_order),0) FROM cdb_add_order a WHERE a.is_deleted = 0 AND a.order_date >= :m $agency", [':m' => $monthStart]);
                $prevM = (float) sl_rhVal("SELECT COALESCE(SUM(a.total_order),0) FROM cdb_add_order a WHERE a.is_deleted = 0 AND a.order_date >= :a AND a.order_date < :b $agency", [':a' => date('Y-m-01', strtotime('first day of last month')), ':b' => $monthStart]);
                $K('dollar', 'Revenue this month', sl_money($revM), $prevM > 0 ? (($revM >= $prevM ? '+' : '') . round(($revM - $prevM) / $prevM * 100) . '% vs ' . date('M', strtotime('first day of last month'))) : ($rv && $rv['target'] > 0 ? $rv['pct'] . '% of target' : 'shipments billed'), $prevM > 0 && $revM >= $prevM ? 'up' : '', $sparkAir);
                $pay = $payToday();
                if ($pay) {
                    $K('chart', 'Collected today', $ghs($pay->amt), $pl($pay->n, 'payment'), '', $sparkPay());
                } else {
                    $od = sl_rhHas('cdb_consolidate_customer_billing') ? sl_rhRow('SELECT COALESCE(SUM(GREATEST(0, COALESCE(amount_ghs,0)-COALESCE(discount_ghs,0)-COALESCE(paid_ghs,0))),0) AS amt, SUM(GREATEST(0, COALESCE(amount_ghs,0)-COALESCE(discount_ghs,0)-COALESCE(paid_ghs,0)) > 0.009) AS n FROM cdb_consolidate_customer_billing') : null;
                    $K('receipt', 'Owed to us', $od ? $ghs($od->amt) : '—', $od ? $pl((int) $od->n, 'bill') . ' open' : 'no billing yet', $od && (int) $od->n ? 'warn' : '');
                }
            } else {
                $K('plus', 'Parcels this month', sl_num((int) ($rv['parcels'] ?? 0)), 'air shipments', '', $sparkAir);
                $K('check', 'Delivered today', (string) sl_num((int) sl_rhVal('SELECT COUNT(DISTINCT t.order_track) FROM cdb_courier_track t WHERE t.status_courier IN (8,15) AND t.t_date >= CURDATE()')), 'since midnight', '', $sparkDelivered());
            }
            $airM = (int) ($rv['parcels'] ?? sl_rhVal("SELECT COUNT(*) FROM cdb_add_order a WHERE a.is_deleted = 0 AND a.order_date >= :m $agency", [':m' => $monthStart]));
            $seaM = (int) sl_rhVal("SELECT COUNT(*) FROM cdb_customers_packages a WHERE a.order_date >= :m $agency", [':m' => $monthStart]);
            $K('plane', 'Air parcels', sl_num($airM), $airM + $seaM > 0 ? $pct($airM, $airM + $seaM) . '% of volume' : 'this month', '', $sparkAir);
            $cust = (int) sl_rhVal('SELECT COUNT(*) FROM cdb_users WHERE userlevel = 1 AND active = 1');
            $newC = (int) sl_rhVal('SELECT COUNT(*) FROM cdb_users WHERE userlevel = 1 AND created >= :m', [':m' => $monthStart]);
            $K('users', 'Customers', sl_num($cust), '+' . sl_num($newC) . ' new', $newC ? 'up' : '', sl_rhSpark('SELECT DATE(created) AS d, COUNT(*) AS n FROM cdb_users WHERE userlevel = 1 AND created >= :from GROUP BY DATE(created)'));
            $ap = $approvals();
            if ($ap) $W('check', $pl($ap, 'approval') . ' waiting', 'Staff & Branches requests', 'Approve', 'pending', sl_route('StaffHub') . '#approvals');
            if (sl_rhHas('cdb_cargo_exceptions')) { $ex = (int) sl_rhVal("SELECT COUNT(*) FROM cdb_cargo_exceptions WHERE status = 'open'"); if ($ex) $W('alert', $pl($ex, 'cargo exception') . ' open', 'Short-shipped, damaged or held', 'Watch', 'pending', sl_route('CargoExceptions')); }
            foreach (array_slice(array_filter($d['brief'] ?? [], fn($b) => in_array($b['lvl'] ?? '', ['hi', 'md'], true)), 0, 3) as $b) {
                $W(str_replace('i-', '', (string) ($b['icon'] ?? 'i-alert')), $b['big'] . ' ' . $b['bigS'], (string) ($b['tag'] ?? ''), $b['lvl'] === 'hi' ? 'Review' : 'Watch', $b['lvl'] === 'hi' ? 'overdue' : 'pending', (string) ($b['href'] ?? '#'));
            }
            $A('chart', 'Manage', sl_route('ExecDashboard'));
            $A('gauge', 'Master view', sl_route('MasterView'));
            if ($money) $A('dollar', 'Finance', sl_route('FinancialOverview'));
            $A('chart', 'Reports', sl_route('Reports'));
            $A('users', 'Staff', sl_route('StaffRoles'));
            $A('users', 'Customers', sl_route('Customers'));
            if ($nav('ai:manage')) $A('ai', 'Mr. GEE centre', sl_route('AiCenter'));
            if ($can('manage_loyalty')) $A('star', 'Loyalty', sl_route('LoyaltyRewards'));
            break;

        case 'branch_manager':
            require_once __DIR__ . '/staffops.php';
            $branches = function_exists('cdp_staffBranchIds') ? cdp_staffBranchIds($uid) : [];
            $in = $branches ? implode(',', array_map('intval', $branches)) : '';
            $K('warehouse', 'Parcels at branch', sl_num($inBay), $pl($awaiting, 'parcel') . ' to hand out', '', $sparkAir);
            $sh = $in !== '' ? sl_rhRow("SELECT SUM(status = 'checked_in') AS on_shift, COUNT(*) AS planned, SUM(status = 'scheduled' AND start_time < CURTIME()) AS late FROM cdb_staff_shifts WHERE branch_id IN ($in) AND shift_date = CURDATE() AND status <> 'cancelled'") : $staffShift();
            $K('users', 'Staff on shift', $sh && (int) $sh->planned ? sl_num((int) $sh->on_shift) : '—', $sh && (int) $sh->planned ? 'of ' . (int) $sh->planned . ((int) $sh->late ? ' · ' . (int) $sh->late . ' late' : '') : 'no shifts planned today', $sh && (int) $sh->late ? 'warn' : '', $sparkShifts());
            $pu = (int) ($d['pickups']['unassigned'] ?? sl_rhVal("SELECT COUNT(*) FROM cdb_add_order a WHERE a.is_deleted = 0 AND a.is_pickup = 1 AND a.status_courier IN (1,14) AND COALESCE(a.driver_id,0) = 0 $agency"));
            $K('clock', 'Pickups waiting', sl_num($pu), $awaitingOld ? $pl($awaitingOld, 'hand-out') . ' over 7 days' : 'no rider assigned', $pu ? 'warn' : '', $sparkOut ?: $sparkDelivered());
            $pay = $payToday();
            if ($pay) $K('dollar', 'Cash in till', $ghs($pay->cash), $pl($pay->n, 'payment') . ' today', '', $sparkPay());
            else $K('check', 'Delivered today', sl_num((int) sl_rhVal('SELECT COUNT(DISTINCT t.order_track) FROM cdb_courier_track t WHERE t.status_courier IN (8,15) AND t.t_date >= CURDATE()')), 'since midnight', '', $sparkDelivered());
            if (sl_rhHas('cdb_hr_leave_requests')) {
                $lr = sl_rhRows("SELECT TRIM(CONCAT(COALESCE(u.fname,''),' ',COALESCE(u.lname,''))) name FROM cdb_hr_leave_requests r JOIN cdb_users u ON u.id = r.user_id LEFT JOIN cdb_hr_employees e ON e.user_id = r.user_id WHERE r.status = 'pending_manager' AND (e.line_manager_id = :m OR e.line_manager_id IS NULL) ORDER BY r.created_at LIMIT 4", [':m' => $uid]);
                if ($lr) $W('calendar', 'Approve ' . $pl(count($lr), 'leave request'), implode(' · ', array_map(fn($r) => (string) $r->name, $lr)), 'Decide', 'pending', $hrHref('leave'));
            }
            if ($sh && (int) $sh->late) {
                $late = $in !== '' ? sl_rhRow("SELECT TRIM(CONCAT(COALESCE(u.fname,''),' ',COALESCE(u.lname,''))) name, s.start_time FROM cdb_staff_shifts s JOIN cdb_users u ON u.id = s.user_id WHERE s.branch_id IN ($in) AND s.shift_date = CURDATE() AND s.status = 'scheduled' AND s.start_time < CURTIME() ORDER BY s.start_time LIMIT 1") : null;
                $W('clock', $late ? $late->name . ' not checked in' : $pl((int) $sh->late, 'shift') . ' not started', $late ? 'Shift from ' . substr((string) $late->start_time, 0, 5) : 'Past the start time', 'Late', 'overdue', sl_route('Attendance'));
            }
            if ($awaitingOld) $W('box', 'Hand-out backlog', $pl($awaitingOld, 'parcel') . ' waiting over 7 days', 'Remind', 'pending', sl_route('WarehousePickups'));
            if ($in !== '' && sl_rhHas('cdb_staff_transfers')) {
                $tr = sl_rhRow("SELECT t.ref, fb.name from_name, (SELECT COUNT(*) FROM cdb_staff_transfer_items i WHERE i.transfer_id = t.id) items, t.dispatched_at FROM cdb_staff_transfers t LEFT JOIN cdb_staff_branches fb ON fb.id = t.from_branch_id WHERE t.status = 'in_transit' AND t.to_branch_id IN ($in) ORDER BY t.dispatched_at LIMIT 1");
                if ($tr) $W('truck', 'Transfer from ' . ($tr->from_name ?: 'another branch'), $pl((int) $tr->items, 'parcel') . ' · ' . $tr->ref, 'Incoming', 'transit', sl_route('StaffHub') . '#transfers');
            }
            $A('users', 'My team', sl_route('StaffHub'));
            $A('clock', 'Attendance', sl_route('Attendance'));
            $A('calendar', 'Leave', $hrHref('leave'));
            if ($can(['view_warehouse_delivery', 'warehouse_deliver_package'])) $A('key', 'Hand out', sl_route('HandOut'));
            if ($can(['warehouse_view', 'view_warehouse_delivery'])) $A('warehouse', 'Warehouse', sl_route('Warehouse'));
            if ($can('view_pickup_list')) $A('truck', 'Pickups', sl_route('Pickups'));
            if ($money && $can('add_payment')) $A('dollar', 'Record pay', sl_route('RecordPayment'));
            if ($can('view_general_reports')) $A('chart', 'Reports', sl_route('Reports'));
            break;

        case 'operations':
            if (sl_rhHas('cdb_freight_schedules')) {
                $fl = sl_rhRow("SELECT COUNT(*) AS n, SUM(status = 'delayed') AS late, MIN(CASE WHEN status = 'delayed' THEN voyage_no END) AS late_no FROM cdb_freight_schedules WHERE (DATE(departs_at) = CURDATE() OR DATE(arrives_at) = CURDATE()) AND status <> 'cancelled'");
                $K('plane', 'Flights today', sl_num((int) ($fl->n ?? 0)), (int) ($fl->late ?? 0) ? ($fl->late_no ? $fl->late_no . ' delayed' : $pl((int) $fl->late, 'delay')) : 'departing or landing', (int) ($fl->late ?? 0) ? 'warn' : '', sl_rhSpark('SELECT DATE(departs_at) AS d, COUNT(*) AS n FROM cdb_freight_schedules WHERE departs_at >= :from GROUP BY DATE(departs_at)'));
            } else {
                $K('plane', 'Flights today', '—', 'no freight schedule yet', '');
            }
            $K('route', 'In flight', sl_num($arriving), 'parcels', '', $sparkAir);
            $held = (int) sl_rhVal("SELECT COUNT(*) FROM cdb_add_order a WHERE a.is_deleted = 0 AND a.status_courier IN (12,25,28,29) $agency");
            $K('shield', 'Customs holds', sl_num($held), $held ? 'held, rejected or not shipped' : 'nothing held', $held ? 'warn' : '');
            $ex = sl_rhHas('cdb_cargo_exceptions') ? (int) sl_rhVal("SELECT COUNT(*) FROM cdb_cargo_exceptions WHERE status = 'open'") : 0;
            $K('alert', 'Exceptions open', sl_rhHas('cdb_cargo_exceptions') ? sl_num($ex) : '—', sl_rhHas('cdb_cargo_exceptions') ? '' : 'module not set up', $ex ? 'warn' : '', sl_rhHas('cdb_cargo_exceptions') ? sl_rhSpark('SELECT DATE(created_at) AS d, COUNT(*) AS n FROM cdb_cargo_exceptions WHERE created_at >= :from GROUP BY DATE(created_at)') : []);
            $cn = sl_rhRow("SELECT c.id, c.c_no, (SELECT COUNT(*) FROM cdb_add_order o WHERE o.consolidate_id = c.id) AS n FROM cdb_consolidate c WHERE c.status_courier NOT IN ('8','15','21') ORDER BY c.id DESC LIMIT 1");
            if ($cn) $W('layers', 'Close consolidation ' . $cn->c_no, $pl((int) $cn->n, 'parcel') . ' inside', 'Today', 'pending', sl_route('ConsolidationDetail', ['id' => (int) $cn->id]));
            if (sl_rhHas('cdb_freight_schedules')) {
                $nx = sl_rhRow("SELECT voyage_no, carrier_name, departs_at, capacity_booked, capacity_total, capacity_unit FROM cdb_freight_schedules WHERE status IN ('scheduled','boarding') AND departs_at >= NOW() ORDER BY departs_at LIMIT 1");
                if ($nx) $W('box', 'Load plan ' . $nx->voyage_no, trim(($nx->carrier_name ? $nx->carrier_name . ' · ' : '') . 'departs ' . date('D H:i', strtotime((string) $nx->departs_at)) . ($nx->capacity_total ? ' · ' . sl_num($nx->capacity_booked) . '/' . sl_num($nx->capacity_total) . ' ' . $nx->capacity_unit : '')), 'Plan', 'sorting', sl_route('FreightSchedule'));
            }
            if ($ex) { $top = sl_rhRow("SELECT type, title, reference FROM cdb_cargo_exceptions WHERE status = 'open' ORDER BY created_at LIMIT 1"); $W('alert', $top ? (string) ($top->title ?: ucfirst(str_replace('_', ' ', (string) $top->type))) : $pl($ex, 'exception') . ' open', $top && $top->reference ? (string) $top->reference : 'Cargo exceptions', 'Open', 'overdue', sl_route('CargoExceptions')); }
            if ($prealerts && $can('prealert_list')) $W('inbox', $pl($prealerts, 'pre-alert') . ' to match', 'Waiting for a package', 'Match', 'pending', sl_route('PreAlerts'));
            if ($can('view_shipment_list')) $A('gauge', 'Air tower', sl_route('LiveTracking', ['f' => 'air']));
            if ($can('view_package_list')) $A('ship', 'Sea tower', sl_route('SeaPackages', ['panel' => 'tower']));
            if ($can('view_consolidate_list')) $A('layers', 'Consolidate', sl_route('Consolidations'));
            if ($can('add_consolidate_shipment')) $A('plus', 'New consol', sl_route('NewConsolidation', ['type' => 'air']));
            if ($can('view_consolidate_list')) $A('box', 'Load plan', sl_route('Consolidations', ['mode' => 'air']));
            if ($can('view_freight')) { $A('calendar', 'Flights', sl_route('FreightSchedule')); $A('file', 'Waybills', sl_route('Waybills')); $A('alert', 'Exceptions', sl_route('CargoExceptions')); }
            break;

        case 'warehouse':
            $mine = (int) sl_rhVal('SELECT COUNT(*) FROM cdb_customers_packages WHERE user_id = :u AND DATE(order_datetime) = CURDATE()', [':u' => $uid]) + (int) sl_rhVal('SELECT COUNT(*) FROM cdb_add_order a WHERE a.is_deleted = 0 AND a.user_id = :u AND a.order_date >= CURDATE()', [':u' => $uid]);
            $all = (int) sl_rhVal('SELECT COUNT(*) FROM cdb_customers_packages WHERE DATE(order_datetime) = CURDATE()') + (int) sl_rhVal("SELECT COUNT(*) FROM cdb_add_order a WHERE a.is_deleted = 0 AND a.order_date >= CURDATE() $agency");
            $K('scan', 'Scanned today', sl_num($mine), 'of ' . sl_num($all) . ' received', '', sl_rhSpark('SELECT DATE(order_datetime) AS d, COUNT(*) AS n FROM cdb_customers_packages WHERE user_id = ' . $uid . ' AND order_datetime >= :from GROUP BY DATE(order_datetime)'));
            $toSort = (int) sl_rhVal("SELECT COUNT(*) FROM cdb_add_order a WHERE a.is_deleted = 0 AND a.status_courier = 4 $agency");
            $cap = (int) ($wh['capacity'] ?? 0);
            $K('box', 'To sort', sl_num($toSort), $cap ? $pct($inBay, $cap) . '% of bays used' : 'in the warehouse', $cap && $pct($inBay, $cap) >= 90 ? 'warn' : '', $sparkAir);
            $K('key', 'Hand-outs waiting', sl_num($awaiting), $awaitingOld ? $pl($awaitingOld, 'parcel') . ' over 7 days' : 'ready to collect', $awaitingOld ? 'warn' : '', $sparkOut ?: $sparkDelivered());
            $K('inbox', 'Pre-alerts to match', sl_num($prealerts), '', '', $sparkPrealerts());
            if ($arriving) $W('plane', 'Receive ' . $pl($arriving, 'parcel'), 'In transit to the hub', 'Next', 'onway', sl_route('PackageIntake'));
            if ($cap && $pct($inBay, $cap) >= 75) $W('warehouse', 'Bays are ' . $pct($inBay, $cap) . '% full', sl_num($inBay) . ' of ' . sl_num($cap) . ' in use', 'Fix', 'pending', sl_route('Warehouse'));
            $ho = sl_rhRow("SELECT TRIM(CONCAT(COALESCE(u.fname,''),' ',COALESCE(u.lname,''))) name, COUNT(*) n FROM cdb_add_order a JOIN cdb_users u ON u.id = a.sender_id WHERE a.is_deleted = 0 AND a.status_courier IN (6,32) $agency GROUP BY a.sender_id, name ORDER BY MIN(a.order_date) LIMIT 1");
            if ($ho) $W('key', 'Hand out to ' . $ho->name, $pl((int) $ho->n, 'parcel') . ' · longest waiting', 'Waiting', 'sorting', sl_route('HandOut'));
            if ($can(['package_intake', 'add_package'])) $A('scan', 'Receive', sl_route('PackageIntake'));
            if ($can(['view_warehouse_delivery', 'warehouse_deliver_package'])) $A('key', 'Hand out', sl_route('HandOut'));
            if ($can(['view_warehouse_pickups', 'view_warehouse_delivery'])) $A('check', 'Pickups', sl_route('WarehousePickups'));
            if ($can(['view_tools', 'print_label'])) $A('print', 'Labels', sl_route('LabelStudio'));
            $A('search', 'Find parcel', sl_route('LockerSearch'));
            if ($can('prealert_list')) $A('inbox', 'Pre-alerts', sl_route('PreAlerts'));
            if ($can(['view_warehouse_delivery', 'warehouse_deliver_package'])) $A('clock', 'Hand-out log', sl_route('HandoverLog'));
            $A('pin', 'Check in', 'hr_signin.php');
            break;

        case 'dispatch':
            $ridersAll = (int) sl_rhVal('SELECT COUNT(*) FROM cdb_users WHERE userlevel = 3 AND active = 1');
            $ridersOut = (int) ($d['pickups']['drivers'] ?? sl_rhVal("SELECT COUNT(DISTINCT a.driver_id) FROM cdb_add_order a WHERE a.is_deleted = 0 AND a.status_courier = 7 AND a.driver_id > 0 $agency"));
            $K('wheel', 'Riders on route', sl_num($ridersOut), 'of ' . sl_num($ridersAll), '', $sparkOut ?: $sparkDelivered());
            $pu = (int) ($d['pickups']['unassigned'] ?? sl_rhVal("SELECT COUNT(*) FROM cdb_add_order a WHERE a.is_deleted = 0 AND a.is_pickup = 1 AND a.status_courier IN (1,14) AND COALESCE(a.driver_id,0) = 0 $agency"));
            $puOld = (int) sl_rhVal("SELECT COUNT(*) FROM cdb_add_order a WHERE a.is_deleted = 0 AND a.is_pickup = 1 AND a.status_courier IN (1,14) AND COALESCE(a.driver_id,0) = 0 AND a.order_date < CURDATE() $agency");
            $K('alert', 'Unassigned', sl_num($pu), $puOld ? $pl($puOld, 'pickup') . ' late' : 'pickups without a rider', $puOld ? 'warn' : '', sl_rhSpark("SELECT DATE(a.order_date) AS d, COUNT(*) AS n FROM cdb_add_order a WHERE a.is_deleted = 0 AND a.is_pickup = 1 AND a.order_date >= :from $agency GROUP BY DATE(a.order_date)"));
            $pk = $d['pickups'] ?? null;
            $K('clock', 'Pickups done', $pk && (int) $pk['total'] ? $pk['pct'] . '%' : '—', $pk && (int) $pk['total'] ? $pk['done'] . ' of ' . $pk['total'] . ' today' : 'no pickups booked today', '');
            $delivered = (int) sl_rhVal('SELECT COUNT(DISTINCT t.order_track) FROM cdb_courier_track t WHERE t.status_courier = 8 AND t.t_date >= CURDATE()');
            $failed = (int) sl_rhVal('SELECT COUNT(DISTINCT t.order_track) FROM cdb_courier_track t WHERE t.status_courier IN (12,25) AND t.t_date >= CURDATE()');
            $K('check', 'Deliveries today', sl_num($delivered), $failed ? $pl($failed, 'failed') : 'none failed', $failed ? 'warn' : '', $sparkDelivered());
            if ($pu) { $one = sl_rhRow("SELECT TRIM(CONCAT(COALESCE(u.fname,''),' ',COALESCE(u.lname,''))) name, a.order_date, a.city FROM cdb_add_order a LEFT JOIN cdb_users u ON u.id = a.sender_id WHERE a.is_deleted = 0 AND a.is_pickup = 1 AND a.status_courier IN (1,14) AND COALESCE(a.driver_id,0) = 0 $agency ORDER BY a.order_date LIMIT 1"); $W('truck', $one ? 'Assign ' . ($one->name ?: 'a customer') . '’s pickup' : $pl($pu, 'pickup') . ' to assign', $one ? trim(($one->city ?? '') . ' · booked ' . sl_date($one->order_date), ' ·') . ' · no rider' : 'No rider yet', $puOld ? 'Late' : 'Assign', $puOld ? 'overdue' : 'pending', sl_route('RiderDispatch')); }
            $tomorrow = (int) sl_rhVal("SELECT COUNT(*) FROM cdb_add_order a WHERE a.is_deleted = 0 AND a.is_pickup = 1 AND a.status_courier IN (1,14) AND a.order_date >= CURDATE() + INTERVAL 1 DAY AND a.order_date < CURDATE() + INTERVAL 2 DAY $agency");
            if ($tomorrow || $awaiting) $W('calendar', 'Plan tomorrow', $tomorrow ? $pl($tomorrow, 'pickup') . ' booked for tomorrow' : $pl($awaiting, 'parcel') . ' ready for delivery', 'Plan', 'pending', sl_route('RoutePlanner'));
            $idle = max(0, $ridersAll - $ridersOut);
            if ($idle && $ridersAll) $W('wheel', $pl($idle, 'rider') . ' not on a route', 'Riders active but without a delivery now', 'Check', 'pending', sl_route('RiderTracking'));
            if ($can('dispatch_riders')) $A('route', 'Dispatch', sl_route('RiderDispatch'));
            if ($can(['dispatch_riders', 'assign_drivers'])) { $A('calendar', 'Route planner', sl_route('RoutePlanner')); $A('route', 'Smart routes', sl_route('SmartRouting')); $A('pin', 'Live riders', sl_route('RiderTracking')); }
            if ($can(['manage_freight', 'dispatch_riders', 'assign_drivers', 'manage_rider_fees'])) $A('truck', 'Requests', sl_route('DeliveryDispatch'));
            if ($can('view_pickup_list')) $A('truck', 'Pickups', sl_route('Pickups'));
            if ($can('view_user_list')) $A('wheel', 'Riders', sl_route('Drivers'));
            if ($can(['view_freight', 'view_pickup_list'])) $A('chart', 'Last mile', sl_route('LastMile'));
            break;

        case 'customer_service':
            $cs = sl_rhHas('cdb_cs_tickets');
            $t = $cs ? sl_rhRow("SELECT COUNT(*) AS n, SUM(priority = 'urgent') AS urgent, SUM(assignee_id = :u) AS mine FROM cdb_cs_tickets WHERE disposition = 'none' AND merged_into IS NULL AND status NOT IN ('resolved','closed')", [':u' => $uid]) : null;
            $K('ticket', 'Open tickets', $cs ? sl_num((int) ($t->n ?? 0)) : '—', $cs ? ((int) ($t->urgent ?? 0) ? $pl((int) $t->urgent, 'urgent') : ((int) ($t->mine ?? 0) ? (int) $t->mine . ' mine' : 'none urgent')) : 'support desk not set up', (int) ($t->urgent ?? 0) ? 'warn' : '', $cs ? sl_rhSpark('SELECT DATE(created_at) AS d, COUNT(*) AS n FROM cdb_cs_tickets WHERE created_at >= :from GROUP BY DATE(created_at)') : []);
            $wa = sl_rhHas('cdb_comm_threads') ? (int) sl_rhVal("SELECT COUNT(*) FROM cdb_comm_threads WHERE status = 'open'") : null;
            $K('message', 'WhatsApp', $wa === null ? '—' : sl_num($wa), $wa === null ? 'WhatsApp inbox not set up' : 'chats handed to the team', $wa ? 'warn' : '', $wa !== null ? sl_rhSpark('SELECT DATE(created_at) AS d, COUNT(*) AS n FROM cdb_comm_threads WHERE created_at >= :from GROUP BY DATE(created_at)') : []);
            $fr = $cs && sl_rhHas('cdb_cs_messages') ? sl_rhRow("SELECT AVG(TIMESTAMPDIFF(MINUTE, t.created_at, m.first)) AS mins FROM cdb_cs_tickets t JOIN (SELECT ticket_id, MIN(created_at) first FROM cdb_cs_messages WHERE visibility = 'public' AND author_type <> 'customer' GROUP BY ticket_id) m ON m.ticket_id = t.id WHERE t.created_at >= CURDATE() - INTERVAL 7 DAY") : null;
            require_once CDP_ROOT . '/views/sl/data/support.php'; // sl_csMinutes()
            $K('clock', 'First reply', $fr && $fr->mins !== null ? sl_csMinutes($fr->mins) : '—', $fr && $fr->mins !== null ? 'average · 7 days' : 'no replies measured yet', '');
            $csat = $cs ? (float) sl_rhVal('SELECT AVG(csat_score) FROM cdb_cs_tickets WHERE csat_score IS NOT NULL AND created_at >= CURDATE() - INTERVAL 30 DAY', [], 0) : 0;
            $K('star', 'Happy', $csat > 0 ? round($csat / 5 * 100) . '%' : '—', $csat > 0 ? 'CSAT · 30 days' : 'no ratings yet', $csat >= 4 ? 'up' : '');
            if ($cs && (int) ($t->n ?? 0)) {
                $top = sl_rhRow("SELECT id, public_ref, subject, contact_name, channel, created_at, priority FROM cdb_cs_tickets WHERE disposition = 'none' AND merged_into IS NULL AND status NOT IN ('resolved','closed') ORDER BY FIELD(priority,'urgent','high','normal','low'), created_at LIMIT 1");
                if ($top) $W('ticket', '#' . $top->public_ref . ' ' . $top->subject, trim(($top->contact_name ?: 'Customer') . ' · ' . ucfirst((string) $top->channel) . ' · ' . sl_ago($top->created_at)), $top->priority === 'urgent' ? 'Urgent' : 'Reply', $top->priority === 'urgent' ? 'overdue' : 'pending', sl_route('CsTicket', ['id' => (int) $top->id]));
            }
            $held = (int) sl_rhVal("SELECT COUNT(DISTINCT a.sender_id) FROM cdb_add_order a WHERE a.is_deleted = 0 AND a.status_courier IN (12,25,28,29) $agency");
            if ($held && $can('view_shipment_list')) $W('file', $pl($held, 'customer') . ' with parcels on hold', 'Held, rejected or not shipped', 'Send', 'pending', sl_route('ComposeMessage'));
            if (sl_rhHas('cdb_comm_surveys')) { $low = (int) sl_rhVal('SELECT COUNT(*) FROM cdb_comm_surveys WHERE score IS NOT NULL AND score <= 2 AND sent_at >= CURDATE() - INTERVAL 7 DAY'); if ($low) $W('star', 'Survey: ' . $pl($low, 'low score'), 'Call back this week', 'Call', 'pending', sl_route('CommsSurveys')); }
            if ($wa) $W('message', $pl($wa, 'WhatsApp chat') . ' waiting', 'Handed over by the bot', 'Reply', 'pending', sl_route('CommsInbox'));
            if ($nav('cs:agent')) $A('ticket', 'Desk', sl_route('CsInbox'));
            if ($nav('ops:staff')) $A('message', 'WhatsApp', sl_route('CommsInbox'));
            $A('search', 'Find customer', sl_route('LockerSearch'));
            if ($can('view_client_list')) $A('users', 'Customers', sl_route('Customers'));
            if ($nav('cs:agent')) $A('book', 'Playbooks', sl_route('CsPlaybook'));
            if ($nav('ai:use')) $A('ai', 'Ask ' . (function_exists('cdp_kingName') ? cdp_kingName() : 'Mr. GEE'), sl_route('StaffAI'));
            if ($nav('ops:staff')) { $A('mail', 'Compose', sl_route('ComposeMessage')); $A('archive', 'History', sl_route('CommsCustomers')); }
            break;

        case 'finance':
            $pay = $payToday();
            $K('dollar', 'Collected today', $pay ? $ghs($pay->amt) : '—', $pay ? ((float) $pay->amt > 0 ? 'MoMo ' . $pct($pay->momo, $pay->amt) . '%' : 'no payments yet') : ($money ? 'payments module not set up' : 'money hidden for you'), $pay && (float) $pay->amt > 0 ? 'up' : '', $sparkPay());
            $od = $money && sl_rhHas('cdb_consolidate_customer_billing') ? sl_rhRow('SELECT COALESCE(SUM(GREATEST(0, COALESCE(amount_ghs,0)-COALESCE(discount_ghs,0)-COALESCE(paid_ghs,0))),0) AS amt, COUNT(DISTINCT CASE WHEN GREATEST(0, COALESCE(amount_ghs,0)-COALESCE(discount_ghs,0)-COALESCE(paid_ghs,0)) > 0.009 THEN sender_id END) AS n FROM cdb_consolidate_customer_billing') : null;
            $K('receipt', 'Owed to us', $od ? $ghs($od->amt) : '—', $od ? $pl((int) $od->n, 'customer') : 'no billing yet', $od && (int) $od->n ? 'warn' : '');
            $acc = sl_rhHas('cdb_acc_bank_lines');
            $bl = $acc ? (int) sl_rhVal("SELECT COUNT(*) FROM cdb_acc_bank_lines WHERE state = 'unmatched'") : null;
            $K('card', 'Bank lines to match', $bl === null ? '—' : sl_num($bl), $bl === null ? 'accounting not set up' : ($bl ? 'unmatched' : 'all matched'), $bl ? 'warn' : '');
            $bills = sl_rhHas('cdb_acc_documents') ? sl_rhRow("SELECT COUNT(*) AS n, COALESCE(SUM(amount - paid),0) AS due FROM cdb_acc_documents WHERE kind = 'bill' AND paid < amount AND due_date <= CURDATE() + INTERVAL 7 DAY") : null;
            $K('calendar', 'Bills due', $bills ? $ghs($bills->due / 100) : '—', $bills ? $pl((int) $bills->n, 'bill') . ' this week' : 'accounting not set up', $bills && (int) $bills->n ? 'warn' : '');
            if ($bl) $W('card', 'Reconcile the bank', $pl($bl, 'unmatched line'), 'Match', 'pending', 'accounting_banking.php');
            if ($bills && (int) $bills->n) { $pt = sl_rhRows("SELECT party FROM cdb_acc_documents WHERE kind = 'bill' AND paid < amount AND due_date <= CURDATE() + INTERVAL 7 DAY ORDER BY due_date LIMIT 3"); $W('file', 'Pay ' . $pl((int) $bills->n, 'supplier bill'), implode(' · ', array_map(fn($r) => (string) $r->party, $pt)), 'Approve', 'pending', 'accounting_bills.php'); }
            $unpaid = (int) sl_rhVal("SELECT COUNT(*) FROM cdb_add_order a WHERE a.is_deleted = 0 AND a.status_courier IN (4,6,32) AND a.status_invoice NOT IN (1,19) $agency");
            if ($unpaid && $can('send_prices')) $W('send', 'Send price notices', $pl($unpaid, 'unpaid parcel') . ' in the warehouse', 'Send', 'pending', sl_route('SendPrices'));
            if ($can(['accounting_view', 'view_financial_overview'])) { $A('receipt', 'Accounting', sl_route('Accounting')); $A('card', 'Banking', 'accounting_banking.php'); $A('dollar', 'Expenses', 'accounting_expenses.php'); }
            if ($can('view_receivable_accounts')) $A('receipt', 'Receivable', sl_route('AccountsReceivable'));
            if ($can(['view_financial_overview', 'manage_finance_switch'])) $A('file', 'Invoices', sl_route('InvoiceBuilder'));
            if ($can('view_transactions')) $A('activity', 'Transactions', sl_route('Transactions'));
            if ($can('send_prices')) $A('send', 'Send prices', sl_route('SendPrices'));
            if ($can(['accounting_view', 'view_general_reports'])) $A('chart', 'Reports', $can('accounting_view') ? 'accounting_reports.php' : sl_route('Reports'));
            break;

        case 'cashier':
            $pay = $payToday();
            $K('dollar', 'Taken today', $pay ? $ghs($pay->amt) : '—', $pay ? $pl((int) $pay->n, 'payment') : ($money ? 'payments module not set up' : 'money hidden for you'), $pay && (int) $pay->n ? 'up' : '', $sparkPay());
            $K('dollar', 'Cash in till', $pay ? $ghs($pay->cash) : '—', $pay ? 'bank at 17:00' : '', '', $sparkPay("AND mode = 'cash'"));
            $K('phone', 'MoMo', $pay ? $ghs($pay->momo) : '—', $pay && (float) $pay->amt > 0 ? $pct($pay->momo, $pay->amt) . '%' : '', '', $sparkPay("AND mode IN ('momo','mobile_money','mobile money')"));
            $K('receipt', 'Receipts', $pay ? sl_num((int) $pay->n) : '—', $pay ? 'issued today' : '', '');
            if ($money && sl_rhHas('cdb_consolidate_customer_billing')) {
                $ow = sl_rhRow("SELECT TRIM(CONCAT(COALESCE(u.fname,''),' ',COALESCE(u.lname,''))) name, b.sender_id, ROUND(SUM(GREATEST(0, COALESCE(b.amount_ghs,0)-COALESCE(b.discount_ghs,0)-COALESCE(b.paid_ghs,0))),2) bal FROM cdb_consolidate_customer_billing b LEFT JOIN cdb_users u ON u.id = b.sender_id GROUP BY b.sender_id, name HAVING bal > 0 ORDER BY bal DESC LIMIT 1");
                if ($ow) $W('user', $ow->name . ' owes ' . $ghs($ow->bal), 'Largest open balance', 'Take', 'pending', sl_route('RecordPayment'));
            }
            if ($awaiting) $W('key', $pl($awaiting, 'paid parcel') . ' ready', 'Hand out when the customer arrives', 'Ready', 'delivered', sl_route('HandOut'));
            $W('dollar', 'Close the till at 17:00', $pay ? 'Count ' . $ghs($pay->cash) . ' cash and hand to the manager' : 'Count and hand to the manager', 'Today', 'pending', sl_route('Transactions'));
            if ($can('add_payment') || $money) $A('plus', 'Record pay', sl_route('RecordPayment'));
            if ($can('view_transactions')) $A('activity', 'Payments', sl_route('Transactions'));
            $A('search', 'Find bill', sl_route('LockerSearch'));
            if ($can(['view_warehouse_delivery', 'warehouse_deliver_package'])) $A('key', 'Hand out', sl_route('HandOut'));
            if ($can('view_receivable_accounts')) $A('receipt', 'Receivable', sl_route('AccountsReceivable'));
            if ($can('view_tools')) $A('print', 'Receipt', sl_route('ReceiptStudio'));
            break;

        case 'hr':
            $hrOn = sl_rhHas('cdb_hr_employees');
            $emp = $hrOn ? sl_rhRow('SELECT COUNT(*) AS n, SUM(hire_date >= :m) AS joined FROM cdb_hr_employees e JOIN cdb_users u ON u.id = e.user_id AND u.active = 1', [':m' => $monthStart]) : null;
            $K('users', 'Employees', $emp ? sl_num((int) $emp->n) : sl_num($staffTotal()), $emp ? ((int) $emp->joined ? (int) $emp->joined . ' joined this month' : 'on the books') : 'staff accounts · HR not set up', '', $hrOn ? sl_rhSpark('SELECT hire_date AS d, COUNT(*) AS n FROM cdb_hr_employees WHERE hire_date >= :from GROUP BY hire_date') : []);
            $sh = $staffShift();
            $K('clock', 'At work now', $sh && (int) $sh->planned ? sl_num((int) $sh->on_shift) : '—', $sh && (int) $sh->planned ? 'of ' . (int) $sh->planned . ' on shift' : 'no shifts planned today', '', $sparkShifts());
            $lv = $leaveWaiting();
            $K('calendar', 'Leave waiting', sl_rhHas('cdb_hr_leave_requests') ? sl_num($lv) : '—', sl_rhHas('cdb_hr_leave_requests') ? '' : 'HR not set up', $lv ? 'warn' : '', sl_rhHas('cdb_hr_leave_requests') ? sl_rhSpark('SELECT DATE(created_at) AS d, COUNT(*) AS n FROM cdb_hr_leave_requests WHERE created_at >= :from GROUP BY DATE(created_at)') : []);
            $run = sl_rhHas('cdb_hr_payroll_runs') ? sl_rhRow("SELECT period, total_net, status FROM cdb_hr_payroll_runs WHERE status <> 'reversed' ORDER BY period DESC, id DESC LIMIT 1") : null;
            $K('dollar', 'Payroll', $run && $money ? $ghs($run->total_net / 100) : ($run ? $period((string) $run->period) : '—'), $run ? $period((string) $run->period) . ' · ' . ($run->status === 'draft' ? 'ready' : $run->status) : 'no payroll run yet', '');
            $pr = $payrollDraft();
            if ($pr) $W('dollar', 'Run ' . $period((string) $pr->period) . ' payroll', 'Computed · needs approval · ' . $pl((int) $pr->headcount, 'employee'), 'Ready', 'pending', $hrHref('payroll'));
            if ($lv) { $who = sl_rhRows("SELECT TRIM(CONCAT(COALESCE(u.fname,''),' ',COALESCE(u.lname,''))) name FROM cdb_hr_leave_requests r JOIN cdb_users u ON u.id = r.user_id WHERE r.status IN ('pending_manager','pending_hr','pending') ORDER BY r.created_at LIMIT 3"); $W('calendar', $pl($lv, 'leave request'), implode(', ', array_map(fn($r) => (string) $r->name, $who)), 'Decide', 'pending', $hrHref('leave')); }
            if ($hrOn) { $ce = sl_rhRow('SELECT COUNT(*) AS n, MIN(contract_end) AS first FROM cdb_hr_employees WHERE contract_end IS NOT NULL AND contract_end BETWEEN CURDATE() AND CURDATE() + INTERVAL 60 DAY'); if ($ce && (int) $ce->n) $W('file', $pl((int) $ce->n, 'contract') . ' expire', 'First on ' . sl_date($ce->first), 'Renew', 'pending', 'hrm.php'); }
            if (sl_rhHas('cdb_hr_change_requests')) { $cr = (int) sl_rhVal("SELECT COUNT(*) FROM cdb_hr_change_requests WHERE status = 'pending'"); if ($cr) $W('check', $pl($cr, 'pay change') . ' to approve', 'Salary and payment requests', 'Decide', 'pending', 'hrm.php'); }
            $A('users', 'HR hub', 'hrm.php');
            $A('dollar', 'Payroll', $hrHref('payroll'));
            $A('calendar', 'Leave', $hrHref('leave'));
            $A('clock', 'Attendance', sl_route('Attendance'));
            if ($can(['view_user_list', 'view_role_assignment'])) { $A('user', 'Profiles', sl_route('StaffProfile')); $A('shield', 'Staff & roles', sl_route('StaffRoles')); }
            $A('note', 'Notices', sl_route('NoticeBoard'));
            if ($can('view_staff_activity')) $A('chart', 'Activity', sl_route('StaffActivity'));
            break;

        case 'developer':
            $up = null;
            if (sl_rhHas('cdb_dev_metrics')) { $r = sl_rhRow('SELECT COUNT(*) AS n, SUM(COALESCE(web_ok, db_up)) AS ok FROM cdb_dev_metrics WHERE ts >= NOW() - INTERVAL 30 DAY'); if ($r && (int) $r->n) $up = round((int) $r->ok / (int) $r->n * 100, 2); }
            $K('activity', 'Uptime 30 d', $up !== null ? $up . '%' : '—', $up !== null ? '' : 'collector not running', '', sl_rhHas('cdb_dev_metrics') ? sl_rhSpark('SELECT DATE(ts) AS d, 100 * AVG(COALESCE(web_ok, db_up)) AS n FROM cdb_dev_metrics WHERE ts >= :from GROUP BY DATE(ts)') : []);
            $err = sl_rhHas('cdb_activity_log') ? (int) sl_rhVal("SELECT COUNT(*) FROM cdb_activity_log WHERE outcome IN ('fail','failure') AND created_at >= NOW() - INTERVAL 24 HOUR") : 0;
            $K('alert', 'Errors', sl_num($err), 'failed actions · 24 h', $err ? 'warn' : '', sl_rhHas('cdb_activity_log') ? sl_rhSpark("SELECT DATE(created_at) AS d, COUNT(*) AS n FROM cdb_activity_log WHERE outcome IN ('fail','failure') AND created_at >= :from GROUP BY DATE(created_at)") : []);
            $iss = sl_rhHas('cdb_dev_issues') ? sl_rhRow("SELECT SUM(status <> 'done') AS o, SUM(status <> 'done' AND priority = 'p1') AS p1 FROM cdb_dev_issues") : null;
            $K('bug', 'Open issues', $iss ? sl_num((int) $iss->o) : '—', $iss ? ((int) $iss->p1 ? (int) $iss->p1 . ' high' : 'none high') : 'issue tracker not set up', $iss && (int) $iss->p1 ? 'warn' : '', $iss ? sl_rhSpark('SELECT DATE(created_at) AS d, COUNT(*) AS n FROM cdb_dev_issues WHERE created_at >= :from GROUP BY DATE(created_at)') : []);
            $pending = null;
            if (is_file(__DIR__ . '/dev_migrations.php') && sl_rhHas('cdb_dev_migrations')) {
                try { require_once __DIR__ . '/devops.php'; require_once __DIR__ . '/dev_migrations.php'; $pendList = array_values(array_filter(dmg_list(), fn($f) => in_array($f['status'], ['pending', 'failed', 'changed'], true))); $pending = count($pendList); } catch (Throwable $e) { $pending = null; $pendList = []; }
            }
            $K('database', 'Pending migrations', $pending === null ? '—' : sl_num($pending), $pending === null ? 'migrations folder not indexed' : '', $pending ? 'warn' : '');
            $al = $devAlerts();
            if ($al) { $top = sl_rhRow("SELECT title, service, severity, detail FROM cdb_dev_alerts WHERE status = 'active' ORDER BY FIELD(severity,'critical','high','warning','info'), last_seen DESC LIMIT 1"); $W('alert', $top ? (string) $top->title : $pl($al, 'alert') . ' open', $top ? trim($top->service . ($al > 1 ? ' · ' . ($al - 1) . ' more' : '')) : '', $top && in_array($top->severity, ['critical', 'high'], true) ? 'High' : 'Open', 'overdue', sl_route('DevAlerts')); }
            if ($pending) $W('database', 'Run ' . $pl($pending, 'migration'), (string) ($pendList[0]['name'] ?? ''), 'Run', 'pending', sl_route('DevDatabase'));
            if ($iss && (int) $iss->o) { $ti = sl_rhRow("SELECT i.id, i.title, CONCAT(r.fname,' ',r.lname) AS reporter FROM cdb_dev_issues i LEFT JOIN cdb_users r ON r.id = i.reporter_id WHERE i.status <> 'done' ORDER BY FIELD(i.priority,'p1','p2','p3'), i.created_at LIMIT 1"); if ($ti) $W('bug', '#' . $ti->id . ' ' . $ti->title, $ti->reporter ? 'Reported by ' . trim($ti->reporter) : 'Open issue', 'Open', 'pending', sl_route('DevIssues')); }
            $A('terminal', 'Console', sl_route('DevConsole'));
            $A('activity', 'Logs', sl_route('DevLogs'));
            $A('alert', 'Alerts', sl_route('DevAlerts'));
            $A('bug', 'Issues', sl_route('DevIssues'));
            $A('database', 'Database', sl_route('DevDatabase'));
            $A('rocket', 'Deploy', sl_route('DevDeployments'));
            $A('shield', 'ISO 27001', sl_route('DevSecurity'));
            $A('link', 'APIs', sl_route('ApiConnections'));
            break;

        case 'agent':
            require_once __DIR__ . '/staffops.php';
            $ag = function_exists('cdp_staffAgentAgencyIds') ? cdp_staffAgentAgencyIds($uid) : [];
            $w = $ag ? 'a.agency IN (' . implode(',', array_map('intval', $ag)) . ')' : ($agency !== '' ? '1=1 ' . $agency : '1=0');
            $pm = (int) sl_rhVal("SELECT COUNT(*) FROM cdb_add_order a WHERE a.is_deleted = 0 AND $w AND a.order_date >= :m AND a.status_courier <> 21", [':m' => $monthStart]);
            $K('box', 'Parcels this month', sl_num($pm), '', '', sl_rhSpark("SELECT DATE(a.order_date) AS d, COUNT(*) AS n FROM cdb_add_order a WHERE a.is_deleted = 0 AND $w AND a.order_date >= :from GROUP BY DATE(a.order_date)"));
            $com = sl_rhHas('cdb_staff_commissions') ? sl_rhRow("SELECT COALESCE(SUM(CASE WHEN status IN ('pending','approved') THEN amount END),0) AS due, MAX(paid_at) AS last FROM cdb_staff_commissions WHERE agent_id = :a", [':a' => $uid]) : null;
            $K('dollar', 'Commission', $com ? $ghs($com->due) : '—', $com ? ($com->last ? 'last paid ' . sl_date($com->last) : 'pending') : 'not set up', $com && (float) $com->due > 0 ? 'up' : '', sl_rhHas('cdb_staff_commissions') ? sl_rhSpark('SELECT DATE(created_at) AS d, SUM(amount) AS n FROM cdb_staff_commissions WHERE agent_id = ' . $uid . ' AND created_at >= :from GROUP BY DATE(created_at)') : []);
            $arr = (int) sl_rhVal("SELECT COUNT(*) FROM cdb_add_order a WHERE a.is_deleted = 0 AND $w AND a.status_courier = 3");
            $K('truck', 'Arriving', sl_num($arr), 'in transit to you', '');
            $wp = (int) sl_rhVal("SELECT COUNT(*) FROM cdb_add_order a WHERE a.is_deleted = 0 AND $w AND a.status_courier IN (6,32)");
            $K('key', 'Waiting pickup', sl_num($wp), $wp ? 'ready to collect' : '', '');
            if ($arr) $W('truck', $pl($arr, 'parcel') . ' arriving', 'From the hub', 'Incoming', 'transit', sl_route('AgentPortal'));
            if ($wp) $W('key', $pl($wp, 'parcel') . ' waiting for pickup', 'Customers can collect', 'Ready', 'delivered', sl_route('WarehousePickups'));
            if ($can('add_shipment')) $A('plus', 'Book parcel', sl_route('NewShipment'));
            if ($can(['package_intake', 'add_package'])) $A('scan', 'Receive', sl_route('PackageIntake'));
            if ($can(['view_warehouse_delivery', 'warehouse_deliver_package'])) $A('key', 'Hand out', sl_route('HandOut'));
            if ($can('view_client_list')) $A('users', 'Customers', sl_route('Customers'));
            $A('users', 'Portal', sl_route('AgentPortal'));
            $A('dollar', 'Payouts', sl_route('AgentPortal') . '#statements');
            break;
    }

    return [
        'key' => $key, 'label' => $def['label'], 'dept' => $dept, 'place' => $place, 'scope' => $scope, 'icon' => $def['icon'],
        'badge' => sl_roleHomeBadge($key), 'artboard' => $def['artboard'],
        'why' => 'Detected from: ' . $det['rule'] . '. ' . $def['blurb'],
        'rule' => $det['rule'], 'job' => $det['job'], 'depts' => $det['depts'],
        'menuItems' => $menuItems, 'menuGroups' => $menuGroups,
        'kpis' => array_slice($kpis, 0, 4), 'work' => $work, 'actions' => $actions, 'chips' => $chips,
    ];
}
