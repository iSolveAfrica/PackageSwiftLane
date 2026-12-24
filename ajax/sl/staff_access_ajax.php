<?php
/**
 * Staff & Roles / staff profile quick access changes:
 *   op=money  id=<user> value=1|0      "Sees money" switch (personal overrides on the money actions)
 *   op=badge  scope=user|role|dept id=<id> badge=<key|''>   choose a badge (empty = automatic)
 */
require_once __DIR__ . '/../../loader.php';
require_once __DIR__ . '/../../helpers/ajax_guard.php';
require_once __DIR__ . '/../../helpers/staff_profile.php';
require_once __DIR__ . '/../../helpers/sl_people.php';
require_once __DIR__ . '/../../helpers/activity_log.php';
require_login();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') sl_json(['success' => false, 'message' => 'POST required'], 405);
if (CDP_APP_MODE_DEMO === true) sl_json(['success' => false, 'message' => 'Demo mode: changes are disabled'], 403);
if (!$user->cdp_hasPermission('view_role_assignment') && !$user->cdp_hasPermission('edit_user')) sl_json(['success' => false, 'message' => 'You may not change staff access'], 403);

$op = (string) ($_POST['op'] ?? '');
$id = (int) ($_POST['id'] ?? 0);

/** The staff account being changed, or a JSON error. */
function sl_accessTarget($user, int $id)
{
    if ($id === (int) $_SESSION['userid']) sl_json(['success' => false, 'message' => 'You cannot change your own access'], 403);
    $t = sl_row('SELECT id, username, fname, lname, userlevel FROM cdb_users WHERE id = :id', [':id' => $id]);
    if (!$t || cdp_roleIsClient((int) $t->userlevel)) sl_json(['success' => false, 'message' => 'Staff account not found'], 404);
    if (!cdp_canManageUser($user, (int) $t->userlevel)) sl_json(['success' => false, 'message' => 'This account outranks you'], 403);
    return $t;
}

switch ($op) {
    case 'money':
        $t = sl_accessTarget($user, $id);
        $name = trim($t->fname . ' ' . $t->lname) ?: $t->username;
        if ((int) $t->userlevel === 9) sl_json(['success' => false, 'message' => 'Super admins always see money'], 422);
        $on = (int) ($_POST['value'] ?? 0) === 1;
        foreach ($on ? sl_moneyActions() : [] as $a) if (cdp_roleRankById((int) $user->userlevel) < 4 && !$user->cdp_hasPermission($a)) sl_json(['success' => false, 'message' => 'You cannot show money to others because your own account does not see it all. Ask a super admin.'], 403);
        $ok = sl_setUserMoney((int) $t->id, $on);
        if ($ok) cdp_activityLog(['module' => 'users', 'action' => 'money_access', 'action_label' => $on ? 'Allowed money figures' : 'Hid money figures', 'verb' => 'update', 'outcome' => 'ok', 'summary' => ($on ? 'let ' . $name . ' see money' : 'hid money from ' . $name), 'entity_type' => 'user', 'entity_id' => (int) $t->id, 'entity_label' => $name]);
        sl_json(['success' => $ok, 'message' => $ok ? ($on ? "$name now sees money" : "Money is hidden from $name") : 'Could not save']);
        break;
    case 'badge':
        $scope = (string) ($_POST['scope'] ?? 'user');
        $key = trim((string) ($_POST['badge'] ?? ''));
        if ($scope === 'user') {
            $t = sl_accessTarget($user, $id);
            $label = trim($t->fname . ' ' . $t->lname) ?: $t->username;
        } elseif ($scope === 'role') {
            if (!$user->cdp_hasPermission('view_role_assignment')) sl_json(['success' => false, 'message' => 'You may not change roles'], 403);
            $r = sl_row('SELECT role_id, role_name FROM cdb_user_roles WHERE role_id = :id', [':id' => $id]);
            if (!$r) sl_json(['success' => false, 'message' => 'Role not found'], 404);
            $label = 'role ' . sl_roleDisplayName($r);
        } elseif ($scope === 'dept') {
            if (!$user->cdp_hasPermission('view_role_assignment')) sl_json(['success' => false, 'message' => 'You may not change departments'], 403);
            $r = sl_row('SELECT id, name FROM cdb_departments WHERE id = :id', [':id' => $id]);
            if (!$r) sl_json(['success' => false, 'message' => 'Department not found'], 404);
            $label = 'department ' . $r->name;
        } else {
            sl_json(['success' => false, 'message' => 'Unknown badge scope'], 422);
        }
        $ok = sl_badgeSet($scope, $id, $key, (int) $_SESSION['userid']);
        if ($ok) cdp_activityLog(['module' => 'users', 'action' => 'badge', 'action_label' => 'Changed badge', 'verb' => 'update', 'outcome' => 'ok', 'summary' => 'badge for ' . $label . ': ' . ($key !== '' ? (sl_badgeCatalog()[$key] ?? $key) : 'automatic'), 'entity_type' => $scope, 'entity_id' => $id, 'entity_label' => $label]);
        sl_json(['success' => $ok, 'message' => $ok ? 'Badge saved for ' . $label : 'Could not save the badge']);
        break;
    case 'role_cell':
        // permission catalogue: switch one action on / off for one role
        if (!$user->cdp_hasPermission('view_role_assignment')) sl_json(['success' => false, 'message' => 'You may not change roles'], 403);
        $roleId = (int) ($_POST['role'] ?? 0);
        $aid = (int) ($_POST['action'] ?? 0);
        $on = (int) ($_POST['value'] ?? 0) === 1;
        $roles = cdp_roleFlagsMap();
        if (!isset($roles[$roleId])) sl_json(['success' => false, 'message' => 'Unknown role'], 404);
        if (cdp_roleHasFlag($roleId, 'is_superadmin') || !cdp_canAssignRole($user, $roleId)) sl_json(['success' => false, 'message' => 'You cannot change a role at or above your own rank'], 403);
        $act = sl_row('SELECT id, action_name, description_module FROM cdb_user_module_actions WHERE id = :id', [':id' => $aid]);
        if (!$act) sl_json(['success' => false, 'message' => 'Unknown action'], 404);
        if ($on && ($no = cdp_permissionsNotHeldText($user, [$aid], 'cdb_user_role_permissions', 'role_id', $roleId))) sl_json(['success' => false, 'message' => $no], 403);
        cdp_opsX('DELETE FROM cdb_user_role_permissions WHERE role_id = :r AND module_action_id = :a', [':r' => $roleId, ':a' => $aid]);
        if ($on) cdp_opsX('INSERT INTO cdb_user_role_permissions (role_id, module_action_id, permitted, created_at) VALUES (:r, :a, 1, NOW())', [':r' => $roleId, ':a' => $aid]);
        require_once __DIR__ . '/../../helpers/permission_texts.php';
        $rn = sl_roleDisplayName($roles[$roleId]);
        $txt = sl_permText((string) $act->action_name, $act->description_module);
        cdp_activityLog(['module' => 'access', 'action' => 'access.permissions', 'action_label' => 'Changed permissions', 'verb' => 'update', 'outcome' => 'ok', 'summary' => ($on ? 'gave ' : 'took away ') . $rn . ': ' . $txt, 'entity_type' => 'role', 'entity_id' => $roleId, 'entity_label' => $rn, 'meta' => ['action' => $act->action_name, 'on' => $on]]);
        // inherited from a parent role? then switching off here does not remove it
        $still = in_array((string) $act->action_name, (array) (cdp_resolveRolePermissions($roleId)['allowed'] ?? []), true);
        sl_json(['success' => true, 'message' => $rn . ($on ? ' can now: ' : ' can no longer: ') . $txt . (!$on && $still ? ' (still inherited from a parent role)' : '')]);
        break;
    case 'catalogue_add':
        // permission catalogue: add an action the code checks but the catalogue lacks
        if (!$user->cdp_hasPermission('view_role_assignment')) sl_json(['success' => false, 'message' => 'You may not change permissions'], 403);
        $code = strtolower(trim((string) ($_POST['code'] ?? '')));
        if (!preg_match('/^[a-z][a-z0-9_\-]{2,49}$/', $code)) sl_json(['success' => false, 'message' => 'Invalid action name'], 422);
        if (sl_scalar('SELECT COUNT(*) FROM cdb_user_module_actions WHERE action_name = :a', [':a' => $code])) sl_json(['success' => false, 'message' => 'Already in the catalogue'], 409);
        $mid = (int) sl_scalar("SELECT id FROM cdb_user_module_permissions WHERE module_name = :m", [':m' => (string) ($_POST['module'] ?? 'SWIFTLANE_UI')]);
        if (!$mid) $mid = (int) sl_scalar("SELECT id FROM cdb_user_module_permissions WHERE module_name = 'SWIFTLANE_UI'");
        if (!$mid) sl_json(['success' => false, 'message' => 'No module to add it to'], 409);
        $label = ucfirst(str_replace(['_', '-'], ' ', $code));
        $r = cdp_opsX('INSERT INTO cdb_user_module_actions (module_id, action_name, description_module, created_at) VALUES (:m, :a, :d, NOW())', [':m' => $mid, ':a' => $code, ':d' => $label]);
        if (!empty($r['ok'])) cdp_activityLog(['module' => 'access', 'action' => 'access.catalogue', 'action_label' => 'Added a permission', 'verb' => 'create', 'outcome' => 'ok', 'summary' => 'added ' . $code . ' to the permission catalogue', 'entity_type' => 'permission', 'entity_label' => $code]);
        sl_json(['success' => !empty($r['ok']), 'message' => !empty($r['ok']) ? "$code added: switch it on for the roles that need it" : 'Could not add it']);
        break;
    default:
        sl_json(['success' => false, 'message' => 'Unknown operation'], 422);
}
