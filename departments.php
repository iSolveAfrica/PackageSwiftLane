<?php
/**
 * Roles & departments (design M-VRoles): how the app decides which home and menu a person gets, every role with its
 * detection rule and member count, and "Preview" (view_as.php) for the roles the viewer may act as.
 * The old departments page was folded into manage_permissions.php; computers still go there, phones get the explainer.
 */
require_once 'loader.php';
$user = new User();
$core = new Core();
require_once 'helpers/sl_view.php';
require_once 'helpers/sl_phone.php';
require_once 'helpers/sl_mx.php';
sl_gate();
if (sl_userIs('client') || sl_userIs('driver')) {
    header('Location: error403.php');
    exit;
}
require_once 'helpers/sl_role_home.php';
require_once 'helpers/rbac.php';

$viewerLevel = (int) ($_SESSION['imp_original_userlevel'] ?? $user->userlevel);
$members = sl_roleHomeMembers();
$preview = sl_roleHomePreviewUsers();
$rows = [];
foreach (sl_roleHomeCatalog() as $key => $def) {
    $target = $preview[$key] ?? null;
    $targetLevel = $target ? (int) sl_scalar('SELECT userlevel FROM cdb_users WHERE id = :id', [':id' => $target['id']], 0) : 0;
    $rows[] = [
        'key' => $key, 'label' => $def['label'], 'dept' => $def['dept'], 'rule' => $def['rule'], 'blurb' => $def['blurb'], 'artboard' => $def['artboard'],
        'members' => (int) ($members[$key] ?? 0),
        'app' => $key === 'driver' ? 'rider app' : ($key === 'client' ? 'customer app' : 'staff app'),
        'preview' => $target && $targetLevel && (int) $target['id'] !== (int) $user->uid && cdp_canViewAs($viewerLevel, $targetLevel) ? 'view_as.php?id=' . $target['id'] : '',
        'who' => $target['name'] ?? '',
    ];
}
$mine = sl_roleHomeDetect($user, $user->cdp_getUserData());
$d = ['rows' => $rows, 'mine' => $mine, 'canManage' => $user->cdp_hasPermission(['view_user_list', 'view_role_assignment']),
    'canPerms' => $user->cdp_hasPermission('view_role_assignment'), 'canCatalog' => $user->cdp_hasPermission(['view_role_assignment', 'view_permission_list', 'view_module_permissions'])];
// On a phone this page is only for people who may view the app as someone else or manage access.
if (sl_isPhone() && !array_filter($rows, fn($r) => $r['preview'] !== '') && !$d['canManage'] && !$d['canPerms'] && !$d['canCatalog']) {
    header('Location: index.php');
    exit;
}
// Phones get views/sl/phone/RolesDepartments.php (M-VRoles); computers the small page views/sl/pages/RolesDepartments.php.
sl_render('RolesDepartments', sl_mxPage(['id' => 'perm', 'title' => 'Roles & departments', 'board' => 'StaffPermissions']), $d);
