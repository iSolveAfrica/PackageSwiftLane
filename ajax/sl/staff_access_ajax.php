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
    default:
        sl_json(['success' => false, 'message' => 'Unknown operation'], 422);
}
