<?php
/**
 * Staff helpers shared by Staff & Roles (users_list.php) and the staff profile
 * (staff_profile.php): effective permissions of ANY user, the "sees money" switch
 * and staff badges.
 *
 * Badges: a person's badge is picked in this order
 *   1. a badge set on the person            (cdb_ops_settings ns 'badges', key 'user:<id>')
 *   2. a badge set on one of their departments ('dept:<id>', or the department's name matches a badge)
 *   3. a badge set on their role             ('role:<id>', or the role's name matches a badge)
 *   4. a badge earned from what they may do (finance access → Finance, warehouse → Warehouse, …)
 *   5. a coloured pill with the role name
 */
require_once __DIR__ . '/sl_view.php';
require_once __DIR__ . '/ops_db.php';
require_once __DIR__ . '/rbac.php';

/** Actions the "Sees money" switch turns on or off for one person. */
function sl_moneyActions(): array
{
    return ['view_monetary_values', 'view_money_dashboard', 'view_money_finance', 'view_financial_overview'];
}

/** Effective permissions of any user: role chain + departments + personal overrides (['*'] = everything). */
function sl_userPerms(int $uid, int $rid): array
{
    static $cache = [];
    $k = $uid . ':' . $rid;
    if (!isset($cache[$k])) {
        static $blank = null; // new User() checks the viewer's own sign-in again: once is enough, then copies
        $blank = $blank ?? new User();
        $u = clone $blank;
        $u->uid = $uid;
        $u->userlevel = $rid;
        $u->permissions = [];
        $cache[$k] = (array) $u->cdp_getUserPermissions();
    }
    return $cache[$k];
}

/** Does this person see money amounts? Super admins always do. */
function sl_userSeesMoney(int $uid, int $rid): bool
{
    $p = sl_userPerms($uid, $rid);
    return in_array('*', $p, true) || in_array('view_monetary_values', $p, true) || in_array('view_financial_overview', $p, true);
}

/** Turn money on or off for one person with personal overrides (the role is left alone). */
function sl_setUserMoney(int $uid, bool $on): bool
{
    $names = sl_moneyActions();
    $ids = [];
    foreach (sl_rows("SELECT id FROM cdb_user_module_actions WHERE action_name IN ('" . implode("','", $names) . "')") as $r) $ids[] = (int) $r->id;
    if (!$ids) return false;
    $in = implode(',', $ids);
    $r = cdp_opsX("DELETE FROM cdb_user_permission_overrides WHERE user_id = :u AND module_action_id IN ($in)", [':u' => $uid]);
    if (empty($r['ok'])) return false;
    foreach ($ids as $aid) {
        cdp_opsX('INSERT INTO cdb_user_permission_overrides (user_id, module_action_id, permitted, created_at) VALUES (:u, :a, :p, NOW())', [':u' => $uid, ':a' => $aid, ':p' => $on ? 1 : 0]);
    }
    return true;
}

/** Departments a person belongs to: [[id, name]]. */
function sl_userDepts(int $uid): array
{
    if (!sl_tableExists('cdb_department_members')) return [];
    return array_map(fn($r) => ['id' => (int) $r->id, 'name' => (string) $r->name], sl_rows('SELECT d.id, d.name FROM cdb_department_members m JOIN cdb_departments d ON d.id = m.department_id WHERE m.user_id = :u ORDER BY d.name', [':u' => $uid]));
}

/** Department memberships for many people at once: uid => [[id, name]]. */
function sl_usersDepts(array $uids): array
{
    $uids = array_values(array_filter(array_map('intval', $uids)));
    if (!$uids || !sl_tableExists('cdb_department_members')) return [];
    $out = [];
    foreach (sl_rows('SELECT m.user_id, d.id, d.name FROM cdb_department_members m JOIN cdb_departments d ON d.id = m.department_id WHERE m.user_id IN (' . implode(',', $uids) . ') ORDER BY d.name') as $r) {
        $out[(int) $r->user_id][] = ['id' => (int) $r->id, 'name' => (string) $r->name];
    }
    return $out;
}

/** Every badge image there is: key => label. */
function sl_badgeCatalog(): array
{
    $out = [];
    foreach (glob(CDP_ROOT . '/assets/swiftlane/badges/*.webp') ?: [] as $f) {
        $k = basename($f, '.webp');
        if ($k[0] === '_') continue;
        $out[$k] = ucwords(str_replace('-', ' ', $k));
    }
    ksort($out);
    return $out;
}

/** The badge settings: 'user:5' => 'finance', 'role:4' => 'support', … */
function sl_badgeMap(): array
{
    return function_exists('cdp_opsSettings') ? cdp_opsSettings('badges') : [];
}

/** Save (or clear with '') a badge for 'user' | 'dept' | 'role' <id>. */
function sl_badgeSet(string $scope, int $id, string $key, int $by): bool
{
    if (!in_array($scope, ['user', 'dept', 'role'], true) || $id <= 0) return false;
    if ($key !== '' && !isset(sl_badgeCatalog()[$key])) return false;
    return (bool) cdp_opsSettingSet('badges', $scope . ':' . $id, $key, $by);
}

/** A badge earned from what the person may do (used when nothing else gives one). */
function sl_badgeFromPerms(array $perms): string
{
    if (in_array('*', $perms, true)) return 'super-admin';
    $has = fn(string $prefix) => (bool) array_filter($perms, fn($p) => strpos($p, $prefix) === 0);
    if (in_array('view_financial_overview', $perms, true) || $has('finance_') || $has('accounting_')) return 'finance';
    if ($has('warehouse_')) return 'warehouse';
    if ($has('support_') || $has('ticket_')) return 'support';
    if (in_array('view_pickup_list', $perms, true) || in_array('complete_pickup', $perms, true)) return 'operations';
    return '';
}

/**
 * Pick a person's badge. Returns ['key' => 'finance' | '', 'label' => 'Finance', 'source' => 'Personal' | 'Department …' | 'Role' | 'Access' | ''].
 * $depts = [[id, name]]; $perms only needed for the access fallback (pass null to skip it).
 */
function sl_badgeResolve(int $uid, int $rid, string $roleName, array $depts = [], ?array $perms = null): array
{
    $map = sl_badgeMap();
    $cat = sl_badgeCatalog();
    $ok = fn($k) => $k !== '' && isset($cat[$k]);
    $mk = fn($k, $src) => ['key' => $k, 'label' => $cat[$k] ?? '', 'source' => $src];
    if ($ok($map['user:' . $uid] ?? '')) return $mk($map['user:' . $uid], 'Personal');
    foreach ($depts as $dp) if ($ok($map['dept:' . $dp['id']] ?? '')) return $mk($map['dept:' . $dp['id']], 'Department · ' . $dp['name']);
    if ($ok($map['role:' . $rid] ?? '')) return $mk($map['role:' . $rid], 'Role');
    foreach ($depts as $dp) { $k = sl_roleBadgeKey($dp['name']); if ($ok($k)) return $mk($k, 'Department · ' . $dp['name']); }
    $k = sl_roleBadgeKey($roleName);
    // a generic "Employee" role tells us nothing: let access decide first
    if ($ok($k)) return $mk($k, 'Role');
    if ($perms !== null) { $k = sl_badgeFromPerms($perms); if ($ok($k)) return $mk($k, 'Access'); }
    return ['key' => '', 'label' => '', 'source' => ''];
}

/** <img> for a resolved badge, or the role pill when there is none. */
function sl_badgeHtml(array $b, string $roleName, int $height = 48, string $extra = ''): string
{
    if (($b['key'] ?? '') === '') return sl_rolePill($roleName ?: 'Staff', $extra);
    $src = function_exists('cdp_asset') ? cdp_asset('assets/swiftlane/badges/' . $b['key'] . '.webp') : 'assets/swiftlane/badges/' . $b['key'] . '.webp';
    $title = $b['label'] . ($roleName !== '' && strcasecmp($roleName, $b['label']) !== 0 ? ' · ' . $roleName : '') . ($b['source'] ? ' (' . $b['source'] . ')' : '');
    return '<img class="sl-role-img' . ($extra !== '' ? ' ' . h($extra) : '') . '" src="' . h($src) . '" alt="' . h($b['label']) . ' badge" title="' . h($title) . '" height="' . $height . '" width="' . (int) round($height * 294 / 250) . '" loading="lazy" decoding="async">';
}

/** English names and descriptions of the permission modules (the table holds the original Spanish codes). */
function sl_permModuleInfo(string $code): array
{
    static $map = [
        'PAQUETES_CASILLERO' => ['Locker packages', 'Customer lockers and the packages received into them'],
        'ENVIOS' => ['Shipments', 'Air and courier shipments: create, edit, track, invoice'],
        'RECOGIDAS' => ['Pickups', 'Collection requests, scheduling and completion'],
        'ENVIOS CONSOLIDADOS' => ['Consolidated shipments', 'Grouping shipments into consolidations'],
        'REPORTES_GENERALES' => ['Reports', 'General reports, exports and statistics'],
        'CUENTAS_POR_COBRAR' => ['Accounts receivable', 'Invoices owed, payments and customer balances'],
        'CLIENTES' => ['Customers', 'Customers and their recipients'],
        'USUARIOS' => ['Staff accounts', 'Staff, riders and their accounts'],
        'NIVEL_CONTROL_ACCESO' => ['Roles & access', 'Roles, departments and permissions'],
        'CONFIGURACION_GENERAL' => ['System settings', 'Company, mail, SMS, languages and general settings'],
        'LOGISTICA' => ['Logistics', 'Services, carriers, statuses, packaging and delivery times'],
        'CONFIGURACION_ENVIOS' => ['Shipping settings', 'Rates, taxes, prefixes and shipment options'],
        'CONFIGURACION_PAGOS' => ['Payment settings', 'Payment methods and gateways'],
        'LOCALIZACIONES' => ['Locations', 'Countries, states, cities and offices'],
        'ACTUALIZACIONES' => ['System updates', 'Checking and applying updates'],
        'PREALERTAS' => ['Pre-alerts', 'Customer pre-alerts for incoming packages'],
        'CONFIGURACION EXTRA' => ['Extra settings', 'Access, charts and miscellaneous options'],
        'PAQUETES CONSOLIDADOS' => ['Consolidated packages', 'Grouping locker packages into consolidations'],
        'API_ADMINISTRATION' => ['API', 'API keys, webhooks and API monitoring'],
        'SWIFTLANE_UI' => ['Swift Lane workspace', 'Logs, finance, money visibility, warehouse and Swift Lane screens'],
        'FREIGHT_DEVOPS' => ['Freight & developer', 'Freight operations, insurance and the developer console'],
        'HRM_PAYROLL' => ['HR & Payroll', 'Employees, attendance, leave, salaries and payroll'],
    ];
    $k = strtoupper(trim($code));
    return $map[$k] ?? [ucwords(strtolower(str_replace('_', ' ', $code))), ''];
}
