<?php
/**
 * Data for the permission catalogue (permission_catalogue.php, views/sl/pages/PermissionCatalogue.php):
 * every action of the system (cdb_user_module_actions) in plain English, grouped by module, with
 * its kind, how sensitive it is, which screens / endpoints check it in the code, and which roles
 * have it (editable per cell). ?user=<id> adds that person's effective access and where it comes from.
 */
require_once CDP_ROOT . '/helpers/sl_view.php';
require_once CDP_ROOT . '/helpers/sl_people.php';
require_once CDP_ROOT . '/helpers/rbac.php';
require_once CDP_ROOT . '/helpers/activity_log.php';
require_once CDP_ROOT . '/helpers/staff_profile.php';
require_once CDP_ROOT . '/helpers/permission_texts.php';
require_once CDP_ROOT . '/views/sl/data/staff_permissions.php';

/** Directories the code scan leaves out. */
function sl_pcSkipDir(string $rel): bool
{
    return (bool) preg_match('~^(vendor|node_modules|\.git|uploads|database|tests|docs|backups?|cache|tmp|storage|assets|dataJs)(/|$)~', $rel);
}

/**
 * Where each permission is checked: action => [relative file, …]. Scans the PHP code once and keeps
 * the result for 12 hours (cdb_ops_settings ns 'permcat'); $fresh = rescan now.
 */
function sl_pcUsage(array $known, bool $fresh = false): array
{
    $cached = function_exists('cdp_opsSetting') ? (string) cdp_opsSetting('permcat', 'usage', '') : '';
    if (!$fresh && $cached !== '') {
        $j = json_decode($cached, true);
        if (is_array($j) && ($j['at'] ?? 0) > time() - 43200) return $j;
    }
    $knownSet = array_flip($known);
    $use = []; $unknown = [];
    $root = CDP_ROOT;
    $it = new RecursiveIteratorIterator(new RecursiveCallbackFilterIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS),
        function ($f, $k, $iter) use ($root) {
            $rel = ltrim(str_replace('\\', '/', substr($f->getPathname(), strlen($root))), '/');
            if ($iter->hasChildren()) return !sl_pcSkipDir($rel);
            return substr($rel, -4) === '.php';
        }));
    $call = '~(?:hasPermission|require_permission|sl_gate|hr_can|cdp_userCan|cdp_canViewMoney|\'perm\'\s*=>|"perm"\s*=>|acc_allowed|cm_can)\s*\(?\s*(\[[^\]]*\]|\'[^\']*\'|"[^"]*")~';
    foreach ($it as $f) {
        $rel = ltrim(str_replace('\\', '/', substr($f->getPathname(), strlen($root))), '/');
        $src = @file_get_contents($f->getPathname());
        if ($src === false || ($src !== '' && !preg_match('~hasPermission|require_permission|sl_gate|hr_can|perm\'|acc_allowed|cdp_canViewMoney~', $src))) continue;
        if (!preg_match_all($call, $src, $m)) continue;
        foreach ($m[1] as $arg) {
            if (!preg_match_all('~[\'"]([a-z][a-z0-9_\-]{2,60})[\'"]~', $arg, $names)) continue;
            foreach ($names[1] as $n) {
                if (isset($knownSet[$n])) { $use[$n][$rel] = true; }
                elseif (preg_match('/^(view|add|edit|delete|manage|create|export|print|accounting|hr|payroll|salary|leave|fs|finance|warehouse|support|freight)_/', $n)) { $unknown[$n][$rel] = true; }
            }
        }
    }
    $out = ['at' => time(), 'use' => array_map('array_keys', $use), 'unknown' => array_map('array_keys', $unknown)];
    if (function_exists('cdp_opsSettingSet')) cdp_opsSettingSet('permcat', 'usage', json_encode($out));
    return $out;
}

/** Readable screen name of a code file: "ajax/sl/staff_status_ajax.php" -> "Staff status (endpoint)". */
function sl_pcFileLabel(string $rel): string
{
    $base = basename($rel, '.php');
    if (strpos($rel, 'views/sl/data/') === 0 || strpos($rel, 'views/sl/pages/') === 0) return ucfirst(str_replace('_', ' ', preg_replace('/([a-z])([A-Z])/', '$1 $2', $base))) . ' screen';
    if (strpos($rel, 'ajax/') === 0) return cdp_activityHumanEndpoint($base) . ' (action)';
    if ($rel === 'helpers/sl_nav.php') return 'Navigation menu';
    if (strpos($rel, 'helpers/') === 0) return ucfirst(str_replace(['sl_', '_'], ['', ' '], $base)) . ' (rules)';
    if (strpos($rel, '/') === false) return cdp_activityHumanPage($base) . ' page';
    return ucfirst(str_replace('_', ' ', $base));
}

/** How risky an action is: 3 = high (money, delete, access, settings, API), 2 = medium (create/edit/export), 1 = low (view). */
function sl_pcRisk(string $a, string $kind): array
{
    if (preg_match('/delete|purge|remove|revoke|permission|role_assign|view_role|add_user|edit_user|api|settings|config|salary|payroll|monetary|money|financial|fs_|accounting|bank|tax|tariff|update|view_as|impersonat|export_activity|lock|approve/', $a)) return [3, 'High'];
    if ($kind !== 'View') return [2, 'Medium'];
    return [1, 'Low'];
}

function sl_permissionCatalogueData($user, $core): array
{
    $roles = cdp_roleFlagsMap();
    $rows = sl_rows('SELECT a.id, a.action_name, a.description_module, m.id AS mid, m.module_name FROM cdb_user_module_actions a JOIN cdb_user_module_permissions m ON m.id = a.module_id ORDER BY m.id, a.id');
    $names = array_values(array_unique(array_map(fn($r) => (string) $r->action_name, $rows)));
    $usage = sl_pcUsage($names, isset($_GET['rescan']) && $user->cdp_hasPermission('view_role_assignment'));
    $canEdit = $user->cdp_hasPermission('view_role_assignment');

    // roles: effective (with inheritance) + direct rows
    $roleCols = [];
    $counts = [];
    foreach (sl_rows('SELECT userlevel, COUNT(*) n FROM cdb_users GROUP BY userlevel') as $r) $counts[(int) $r->userlevel] = (int) $r->n;
    $direct = [];
    foreach (sl_rows('SELECT role_id, module_action_id, permitted FROM cdb_user_role_permissions') as $r) $direct[(int) $r->role_id][(int) $r->module_action_id] = (int) $r->permitted;
    foreach ($roles as $rid => $r) {
        $rp = cdp_resolveRolePermissions((int) $rid);
        $super = !empty($rp['is_wildcard']) || cdp_roleHasFlag((int) $rid, 'is_superadmin');
        $roleCols[(int) $rid] = ['id' => (int) $rid, 'name' => sl_roleDisplayName($r), 'super' => $super, 'allowed' => array_flip((array) ($rp['allowed'] ?? [])), 'n' => $counts[(int) $rid] ?? 0,
            'edit' => $canEdit && !$super && cdp_canAssignRole($user, (int) $rid), 'granted' => 0, 'client' => cdp_roleIsClient((int) $rid)];
    }
    // staff roles first, then customer roles; super admin last
    uasort($roleCols, fn($a, $b) => [$a['super'], $a['client'], $a['name']] <=> [$b['super'], $b['client'], $b['name']]);

    // optional person column
    $who = null;
    $uid = (int) ($_GET['user'] ?? 0);
    if ($uid) {
        $t = sl_row('SELECT id, username, fname, lname, userlevel FROM cdb_users WHERE id = :id', [':id' => $uid]);
        if ($t && ((int) $t->id === (int) $_SESSION['userid'] || cdp_canManageUser($user, (int) $t->userlevel))) {
            $perms = array_flip(sl_userPerms((int) $t->id, (int) $t->userlevel));
            $ovr = []; foreach (sl_rows('SELECT module_action_id, permitted FROM cdb_user_permission_overrides WHERE user_id = :u', [':u' => $uid]) as $o) $ovr[(int) $o->module_action_id] = (int) $o->permitted;
            $deptOn = [];
            if (sl_tableExists('cdb_department_members')) foreach (sl_rows('SELECT dp.module_action_id, dp.permitted, d.name FROM cdb_department_members m JOIN cdb_department_permissions dp ON dp.department_id = m.department_id JOIN cdb_departments d ON d.id = m.department_id WHERE m.user_id = :u', [':u' => $uid]) as $o) $deptOn[(int) $o->module_action_id] = [(int) $o->permitted, (string) $o->name];
            $who = ['id' => $uid, 'name' => trim($t->fname . ' ' . $t->lname) ?: $t->username, 'rid' => (int) $t->userlevel, 'wild' => isset($perms['*']), 'perms' => $perms, 'ovr' => $ovr, 'dept' => $deptOn, 'n' => 0];
        }
    }

    $mods = []; $total = 0; $usedN = 0; $highN = 0; $noRoleN = 0; $kinds = [];
    foreach ($rows as $r) {
        $a = (string) $r->action_name;
        $kind = sl_pmColumn($a);
        $risk = sl_pcRisk($a, $kind);
        $files = $usage['use'][$a] ?? [];
        $cells = []; $any = false;
        foreach ($roleCols as $rid => $rc) {
            $on = $rc['super'] || isset($rc['allowed'][$a]);
            $isDirect = ($direct[$rid][(int) $r->id] ?? 0) === 1;
            $cells[] = ['rid' => $rid, 'on' => $on, 'inh' => $on && !$isDirect && !$rc['super'], 'edit' => $rc['edit']];
            if ($on && !$rc['super']) { $any = true; $roleCols[$rid]['granted']++; }
        }
        $me = null;
        if ($who) {
            $on = $who['wild'] || isset($who['perms'][$a]);
            $src = $who['wild'] ? 'Super admin' : (isset($who['ovr'][(int) $r->id]) ? ($who['ovr'][(int) $r->id] ? 'Personal: allowed' : 'Personal: removed') : (isset($who['dept'][(int) $r->id]) ? 'Department ' . $who['dept'][(int) $r->id][1] : ($on ? 'Role' : '')));
            $me = ['on' => $on, 'src' => $src];
            if ($on) $who['n']++;
        }
        $mid = (int) $r->mid;
        if (!isset($mods[$mid])) { $info = sl_permModuleInfo((string) $r->module_name); $mods[$mid] = ['id' => $mid, 'code' => $r->module_name, 'label' => $info[0], 'desc' => $info[1], 'rows' => [], 'high' => 0]; }
        $mods[$mid]['rows'][] = ['id' => (int) $r->id, 'code' => $a, 'text' => sl_permText($a, $r->description_module), 'kind' => $kind, 'risk' => $risk,
            'files' => array_map(fn($f) => ['f' => $f, 'l' => sl_pcFileLabel($f)], array_slice($files, 0, 12)), 'nfiles' => count($files), 'cells' => $cells, 'me' => $me, 'any' => $any];
        $total++; if ($files) $usedN++; if ($risk[0] === 3) { $highN++; $mods[$mid]['high']++; } if (!$any) $noRoleN++;
        $kinds[$kind] = ($kinds[$kind] ?? 0) + 1;
    }
    $mods = array_values($mods);
    usort($mods, fn($a, $b) => strcmp($a['label'], $b['label']));
    // permissions the code checks that the catalogue does not have
    $missing = [];
    foreach ($usage['unknown'] ?? [] as $n => $files) $missing[] = ['code' => $n, 'files' => array_map(fn($f) => sl_pcFileLabel($f), array_slice($files, 0, 6)), 'n' => count($files)];
    usort($missing, fn($a, $b) => strcmp($a['code'], $b['code']));

    return ['mods' => $mods, 'roles' => array_values($roleCols), 'who' => $who, 'total' => $total, 'usedN' => $usedN, 'highN' => $highN, 'noRoleN' => $noRoleN, 'kinds' => $kinds,
        'missing' => $missing, 'scannedAt' => isset($usage['at']) ? sl_ago(date('Y-m-d H:i:s', (int) $usage['at'])) : '', 'canEdit' => $canEdit,
        'moduleOpts' => array_map(fn($m) => ['id' => $m['id'], 'label' => $m['label'], 'n' => count($m['rows'])], $mods)];
}
