<?php
require_once __DIR__ . '/finance_switch.php';
/**
 * Account-management rank rules: who may manage/assign which accounts.
 *
 * Rank comes from the cdb_user_roles type flags (is_superadmin/is_admin/...),
 * with a legacy userlevel fallback when the flag columns are absent, so new
 * department roles rank correctly by their flags without touching this file:
 *   superadmin 4 > admin 3 > staff 2 > driver/agency 1 > client/unknown 0
 *
 * Rules:
 *  - a superadmin manages anyone and assigns any role;
 *  - everyone else manages only accounts of STRICTLY lower rank and assigns
 *    only roles of strictly lower rank than their own.
 */

if (!function_exists('cdp_roleFlagsMap')) {
    function cdp_roleFlagsMap()
    {
        static $map = null;
        if ($map !== null) {
            return $map;
        }
        $map = [];
        try {
            $db = new Conexion();
            $db->cdp_query("SELECT * FROM cdb_user_roles WHERE rol_active = 1");
            $db->cdp_execute();
            $rows = $db->cdp_registros();
            if ($rows) {
                foreach ($rows as $r) {
                    $map[(int)$r->role_id] = $r;
                }
            }
        } catch (Throwable $e) {
            $map = [];
        }
        return $map;
    }
}

if (!function_exists('cdp_roleRankById')) {
    function cdp_roleRankById($roleId)
    {
        $r = cdp_effectiveRoleRow($roleId);
        if ($r && isset($r->is_superadmin)) {
            if (!empty($r->is_superadmin)) return 4;
            if (!empty($r->is_admin))      return 3;
            if (!empty($r->is_staff))      return 2;
            if (!empty($r->is_driver) || !empty($r->is_agency)) return 1;
            return 0;
        }
        // Legacy fallback (flag columns not present)
        $legacy = [9 => 4, 2 => 3, 4 => 2, 3 => 1, 6 => 1, 1 => 0];
        return $legacy[(int)$roleId] ?? 0;
    }
}

if (!function_exists('cdp_effectiveRoleRow')) {
    /**
     * The role row that defines a role's TYPE — its own if it carries any type
     * flag, otherwise the nearest ancestor up parent_role_id that does. This is
     * what makes a new department role (all flags 0) created under Employee
     * behave as staff automatically, and keeps type consistent if the parent
     * is changed later. Cycle-safe. Returns null if the role isn't in the map.
     */
    function cdp_effectiveRoleRow($roleId)
    {
        $map = cdp_roleFlagsMap();
        $seen = [];
        $cur = (int)$roleId;
        $depth = 0;
        $selfRow = $map[$cur] ?? null;
        while ($cur && !isset($seen[$cur]) && $depth < 20) {
            $seen[$cur] = true;
            $r = $map[$cur] ?? null;
            if (!$r) { break; }
            $hasType = !empty($r->is_superadmin) || !empty($r->is_admin) || !empty($r->is_staff)
                    || !empty($r->is_client) || !empty($r->is_driver) || !empty($r->is_agency);
            if ($hasType) { return $r; }
            $cur = (isset($r->parent_role_id) && !empty($r->parent_role_id)) ? (int)$r->parent_role_id : 0;
            $depth++;
        }
        return $selfRow;
    }
}

if (!function_exists('cdp_roleHasFlag')) {
    function cdp_roleHasFlag($roleId, $flag)
    {
        $r = cdp_effectiveRoleRow($roleId);
        if ($r && isset($r->$flag)) {
            return !empty($r->$flag);
        }
        // Legacy fallback (flag columns absent) mirroring the six seed roles.
        $legacy = [
            'is_superadmin' => [9],
            'is_admin'      => [2, 9],
            'is_staff'      => [2, 4, 9],
            'is_client'     => [1],
            'is_driver'     => [3],
            'is_agency'     => [6],
        ];
        return isset($legacy[$flag]) && in_array((int)$roleId, $legacy[$flag], true);
    }
}

if (!function_exists('cdp_dashboardType')) {
    /**
     * Which dashboard a role lands on: 'admin' | 'client' | 'driver' | 'roles'.
     * Uses the type-defining row (self or nearest typed ancestor), legacy
     * fallback otherwise. New roles inherit their parent's dashboard.
     */
    function cdp_dashboardType($roleId)
    {
        $r = cdp_effectiveRoleRow($roleId);
        if ($r && isset($r->dashboard_type) && $r->dashboard_type !== '') {
            return $r->dashboard_type;
        }
        $legacy = [9 => 'admin', 2 => 'admin', 4 => 'admin', 3 => 'driver', 1 => 'client', 6 => 'roles'];
        return $legacy[(int)$roleId] ?? 'roles';
    }
}

if (!function_exists('cdp_canManageUser')) {
    function cdp_canManageUser($viewer, $targetUserlevel)
    {
        if (!($viewer instanceof User) || empty($viewer->logged_in)) {
            return false;
        }
        $viewerRank = cdp_roleRankById((int)$viewer->userlevel);
        if ($viewerRank >= 4) {
            return true;
        }
        return $viewerRank > cdp_roleRankById((int)$targetUserlevel);
    }
}

if (!function_exists('cdp_canAssignRole')) {
    function cdp_canAssignRole($viewer, $roleId)
    {
        if (!($viewer instanceof User) || empty($viewer->logged_in)) {
            return false;
        }
        $viewerRank = cdp_roleRankById((int)$viewer->userlevel);
        if ($viewerRank >= 4) {
            return true;
        }
        return cdp_roleRankById((int)$roleId) < $viewerRank;
    }
}

if (!function_exists('cdp_canEditRole')) {
    /** May the viewer change this role's name, status or permissions? Never a super admin role, never one at or above their rank. */
    function cdp_canEditRole($viewer, $roleId)
    {
        $roleId = (int) $roleId;
        // an unknown or inactive role has no rank here: only a super admin reaches it
        if (!isset(cdp_roleFlagsMap()[$roleId]) && cdp_roleRankById((int) ($viewer->userlevel ?? 0)) < 4) {
            return false;
        }
        return cdp_canAssignRole($viewer, $roleId) && !cdp_roleHasFlag($roleId, 'is_superadmin');
    }
}

if (!function_exists('cdp_permissionsNotHeld')) {
    /**
     * Names of the permissions in $actionIds that the viewer does not hold, so nobody hands out more
     * than they have. $alreadyGranted (ids the role or department has now) may stay as they are.
     */
    function cdp_permissionsNotHeld($viewer, array $actionIds, array $alreadyGranted = [])
    {
        $ids = array_diff(array_unique(array_map('intval', $actionIds)), array_map('intval', $alreadyGranted));
        if (!$ids || cdp_roleRankById((int) ($viewer->userlevel ?? 0)) >= 4) {
            return [];
        }
        $db = new Conexion;
        $db->cdp_query('SELECT action_name FROM cdb_user_module_actions WHERE id IN (' . implode(',', $ids) . ')');
        $db->cdp_execute();
        $out = [];
        foreach ($db->cdp_registros() ?: [] as $r) {
            if (!$viewer->cdp_hasPermission($r->action_name)) {
                $out[] = $r->action_name;
            }
        }
        return $out;
    }
}

if (!function_exists('cdp_permissionsNotHeldText')) {
    /** The refusal text when $actionIds hold permissions the viewer may not hand out, else ''. $table/$col/$id: where the current grants are. */
    function cdp_permissionsNotHeldText($viewer, array $actionIds, $table, $col, $id)
    {
        $db = new Conexion;
        $db->cdp_query("SELECT module_action_id FROM $table WHERE $col = :id AND permitted = 1");
        $db->bind(':id', (int) $id);
        $db->cdp_execute();
        $not = cdp_permissionsNotHeld($viewer, $actionIds, array_map(fn($r) => (int) $r->module_action_id, $db->cdp_registros() ?: []));
        return $not ? 'You cannot give permissions you do not have: ' . implode(', ', $not) . '. Ask a super admin to add them.' : '';
    }
}

if (!function_exists('cdp_roleOptionsHtml')) {
    /**
     * <option> list of roles the viewer may assign. When the target's current
     * role is NOT assignable by the viewer (e.g. self-edit), only that role is
     * rendered, so the form cannot silently change it.
     */
    function cdp_roleOptionsHtml($viewer, $selectedRoleId, $lang = [])
    {
        $selectedRoleId = (int)$selectedRoleId;
        $map = cdp_roleFlagsMap();
        $html = '';
        $selectedAssignable = $selectedRoleId === 0 || cdp_canAssignRole($viewer, $selectedRoleId);
        foreach ($map as $rid => $r) {
            if (!$selectedAssignable && $rid !== $selectedRoleId) {
                continue;
            }
            if ($selectedAssignable && !cdp_canAssignRole($viewer, $rid)) {
                continue;
            }
            $name = isset($lang['role_' . $rid]) ? $lang['role_' . $rid] : $r->role_name;
            $sel = ($rid === $selectedRoleId) ? ' selected="selected"' : '';
            $html .= '<option value="' . $rid . '"' . $sel . '>' . htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . "</option>\n";
        }
        return $html;
    }
}

if (!function_exists('cdp_resolveRolePermissions')) {
    /**
     * Effective permissions for a ROLE, resolved through its parent-role chain
     * with NEAREST-WINS (a closer role's explicit permitted=0 blocks a grant a
     * further ancestor would give) — the same rule cdp_getUserPermissions uses,
     * minus the per-user department/override layers (those are per user, not per
     * role). Superadmin roles (is_superadmin) return ['*'] (everything).
     *
     * @param int $roleId
     * @return array{allowed: string[], is_wildcard: bool}
     */
    function cdp_resolveRolePermissions($roleId)
    {
        $roleId = (int) $roleId;
        $db = new Conexion;

        // Superadmin => wildcard.
        $db->cdp_query("SELECT is_superadmin FROM cdb_user_roles WHERE role_id = :r LIMIT 1");
        $db->bind(':r', $roleId);
        $db->cdp_execute();
        $r = $db->cdp_registro();
        if ($r && (int) $r->is_superadmin === 1) {
            return ['allowed' => ['*'], 'is_wildcard' => true];
        }

        // Build the parent chain [self, parent, ...] (cycle-safe, depth-capped).
        $chain = [];
        $visited = [];
        $current = $roleId;
        $depth = 0;
        while ($current && !isset($visited[$current]) && $depth < 20) {
            $visited[$current] = true;
            $chain[] = $current;
            $db->cdp_query("SELECT parent_role_id FROM cdb_user_roles WHERE role_id = :r AND rol_active = 1");
            $db->bind(':r', $current);
            $db->cdp_execute();
            $p = $db->cdp_registro();
            $current = ($p && !empty($p->parent_role_id)) ? (int) $p->parent_role_id : 0;
            $depth++;
        }
        if (!$chain) { $chain = [$roleId]; }

        $in = implode(',', array_map('intval', $chain));
        $db->cdp_query("SELECT rp.role_id, ma.action_name, rp.permitted
                        FROM cdb_user_role_permissions rp
                        JOIN cdb_user_roles r ON r.role_id = rp.role_id AND r.rol_active = 1
                        JOIN cdb_user_module_actions ma ON ma.id = rp.module_action_id
                        WHERE rp.role_id IN ($in)");
        $db->cdp_execute();
        $rows = $db->cdp_registros() ?: [];

        $rank = array_flip($chain);          // role_id => distance (0 = self)
        $decided = [];                       // action => [distance, permitted]
        foreach ($rows as $row) {
            if (empty($row->action_name)) { continue; }
            $name = $row->action_name;
            $dist = $rank[(int) $row->role_id] ?? PHP_INT_MAX;
            if (!isset($decided[$name]) || $dist < $decided[$name][0]) {
                $decided[$name] = [$dist, (int) $row->permitted];
            }
        }
        $allowed = [];
        foreach ($decided as $name => $info) {
            if ($info[1] === 1) { $allowed[] = $name; }
        }
        sort($allowed);
        return ['allowed' => $allowed, 'is_wildcard' => false];
    }
}

if (!function_exists('cdp_roleIsClient')) {
    /**
     * Is a given role a CLIENT (customer) role? Uses the is_client flag on
     * cdb_user_roles, with a fallback to the legacy client userlevel (1) if the
     * role row is missing. Used to keep the client-management screens
     * (customers_edit / customers_delete) from ever touching a staff account.
     */
    function cdp_roleIsClient($roleId)
    {
        $roleId = (int) $roleId;
        static $cache = [];
        if (array_key_exists($roleId, $cache)) { return $cache[$roleId]; }
        $db = new Conexion;
        $db->cdp_query("SELECT is_client FROM cdb_user_roles WHERE role_id = :r LIMIT 1");
        $db->bind(':r', $roleId);
        $db->cdp_execute();
        $r = $db->cdp_registro();
        $isClient = $r ? ((int) $r->is_client === 1) : ($roleId === 1);
        $cache[$roleId] = $isClient;
        return $isClient;
    }
}

if (!function_exists('cdp_canViewMoney')) {
    /**
     * May this user see MONETARY VALUES in a given area?
     *
     * Nobody sees money by default — an employee must be granted it, either by
     * their role, a department, or individually. Because this resolves through
     * cdp_hasPermission(), all three layers (and their precedence: individual >
     * department > role) apply for free.
     *
     * Granularity: a global 'view_monetary_values' grant covers everywhere; a
     * per-area 'view_money_<area>' grant covers just that area. Passing an array
     * to cdp_hasPermission() is OR semantics, and superadmin short-circuits to
     * true, so both shapes work without special-casing.
     *
     * Areas in use: dashboard | shipments | customers | reports
     *
     * @param User        $user
     * @param string|null $area  null = ask only about the global grant
     * @return bool
     */
    function cdp_canViewMoney($user, $area = null)
    {
        if (!($user instanceof User) || empty($user->logged_in)) {
            return false;
        }
        // Dashboard money comes from the financial module's ledgers.
        if ($area === 'dashboard' && !cdp_financeEnabled()) {
            return false;
        }
        $perms = ['view_monetary_values'];
        if ($area !== null && $area !== '') {
            $perms[] = 'view_money_' . $area;
        }
        return $user->cdp_hasPermission($perms);
    }
}

if (!function_exists('cdp_canViewAs')) {
    /**
     * "View as" (impersonation) authority for IT support. Ranks come from
     * cdp_roleRankById (superadmin 4 > admin 3 > staff 2 > driver/agency 1 >
     * client 0). Rules:
     *   - super admin (4): may view-as ANYONE;
     *   - admin (3): everyone EXCEPT super admins;
     *   - employee/staff (2): CLIENTS only;
     *   - drivers/agencies/clients (<=1): may not view-as anyone.
     * Takes plain userlevels (not a User object) so it also works while already
     * impersonating, where the authority is the stashed original, not the
     * currently-acting (lower-privilege) identity.
     *
     * @param int $viewerUserlevel role_id of the REAL (authority) user
     * @param int $targetUserlevel role_id of the account being viewed
     * @return bool
     */
    function cdp_canViewAs($viewerUserlevel, $targetUserlevel)
    {
        $vRank = cdp_roleRankById((int) $viewerUserlevel);
        $tRank = cdp_roleRankById((int) $targetUserlevel);
        if ($vRank < 2) { return false; }          // drivers/agencies/clients: never
        if ($vRank === 4) { return true; }         // super admin: anyone
        if ($vRank === 3) { return $tRank < 4; }   // admin: anyone but super admins
        return cdp_roleIsClient((int) $targetUserlevel); // staff: clients only
    }
}

if (!function_exists('cdp_riderKnownSql')) {
    /**
     * Riders may book for a customer but not browse the customer list: SQL condition on cdb_users.id for
     * customers on their own jobs, plus those they found by a full locker code, phone or e-mail (select2_sender.php).
     */
    function cdp_riderKnownSql($riderId, $col = 'id')
    {
        $r = (int) $riderId;
        $found = array_map('intval', (array) ($_SESSION['rider_found'] ?? [])) ?: [0];
        return "($col IN (SELECT sender_id FROM cdb_add_order WHERE driver_id = $r) OR $col IN (SELECT sender_id FROM cdb_customers_packages WHERE driver_id = $r)"
            . " OR $col IN (" . implode(',', $found) . '))';
    }

    /** True for a rider account (rank 1 with the driver type). */
    function cdp_roleIsRider($roleId)
    {
        return cdp_roleRankById((int) $roleId) === 1 && ((int) $roleId === 3 || cdp_roleHasFlag((int) $roleId, 'is_driver'));
    }
}

if (!function_exists('cdp_canViewAsAccount')) {
    /**
     * cdp_canViewAs() plus the two limits that need the accounts themselves: staff need edit_client, and
     * anyone tied to a branch only views accounts of that branch.
     *
     * @param User   $auth   the REAL user (view_as.php passes the stashed original, not the one being viewed)
     * @param object $target cdb_users row
     */
    function cdp_canViewAsAccount(User $auth, $target)
    {
        $rank = cdp_roleRankById((int) $auth->userlevel);
        if (!cdp_canViewAs((int) $auth->userlevel, (int) $target->userlevel)) { return false; }
        if ($rank >= 4) { return true; }
        if ($rank === 2 && !$auth->cdp_hasPermission('edit_client')) { return false; }
        require_once __DIR__ . '/querys.php';
        $ctx = cdp_getAgencyContext((int) $auth->uid);
        return !$ctx['is_restricted'] || ($ctx['agency_id'] !== null && (int) ($target->agency_id ?? 0) === $ctx['agency_id']);
    }
}
