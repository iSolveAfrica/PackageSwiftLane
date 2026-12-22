<?php
/**
 * Switch workspace (board M-Switch): where the signed-in person works, and for ranks that may "view as" (view_as.php,
 * helpers/rbac.php) the other roles. An account belongs to its branches all at once: there is no active branch to change,
 * and this screen says so instead of offering a switch that does nothing. Phone screen; computers go to the home screen.
 */
require_once 'loader.php';
$user = new User();
$core = new Core();
require_once 'views/sl/data/phone_personal.php';
require_once 'helpers/rbac.php';
require_once 'helpers/user_sessions.php';
sl_gate();
sl_ppPhoneOnly('index.php');
$role = sl_ppRole();
$uid = (int) $_SESSION['userid'];
$d = ['role' => $role, 'places' => [], 'here' => null, 'roles' => [], 'viewing' => us_viewingAs() ? (string) $user->name : '', 'real' => us_viewingAs() ? (string) ($_SESSION['imp_original_name'] ?? '') : ''];
if ($role === 'customer') {
    $locker = (string) (sl_scalar('SELECT locker FROM cdb_users WHERE id = :u', [':u' => $uid]) ?: '');
    $d['here'] = ['icon' => 'user', 'name' => 'Personal', 'sub' => 'Your own parcels' . ($locker !== '' ? ' · locker ' . $locker : '')];
} elseif ($role === 'rider') {
    $d['here'] = ['icon' => 'truck', 'name' => 'Rider', 'sub' => 'Your pickups and deliveries'];
} else {
    require_once 'helpers/staffops.php';
    require_once 'helpers/sl_role_home.php';
    $me = sl_roleHomeDetect($user);
    $cat = sl_roleHomeCatalog();
    $label = $cat[$me['key'] ?? '']['label'] ?? 'Staff';
    $ids = cdp_staffBranchIds($uid);
    $p = cdp_staffProfile($uid);
    $home = $p ? (int) $p->home_branch_id : 0;
    if (!$home) $home = (int) sl_scalar('SELECT branch_id FROM cdb_hr_employees WHERE user_id = :u LIMIT 1', [':u' => $uid]);
    if ($home) array_unshift($ids, $home);
    $ids = array_values(array_unique(array_filter($ids)));
    if ($ids) {
        $rows = [];
        foreach (sl_rows('SELECT id, name, city, manager_id FROM cdb_staff_branches WHERE id IN (' . implode(',', array_map('intval', $ids)) . ')') as $b) $rows[(int) $b->id] = $b;
        foreach ($ids as $i) if (isset($rows[$i])) $d['places'][] = ['id' => $i, 'name' => 'Swift Lane · ' . $rows[$i]->name, 'sub' => implode(' · ', array_filter([(int) $rows[$i]->manager_id === $uid ? 'Branch manager' : $label, (string) $rows[$i]->city])), 'home' => $i === $home];
    }
    if (!$d['places']) $d['here'] = ['icon' => 'warehouse', 'name' => 'Swift Lane', 'sub' => $label . ' · no branch set for you'];
    // The roles this rank may look through; never from inside a view that is already someone else's.
    if (!$d['viewing'] && cdp_roleRankById((int) $user->userlevel) >= 3) {
        foreach (sl_roleHomePreviewUsers() as $k => $u) {
            if ((int) $u['id'] === $uid || !isset($cat[$k])) continue;
            $lvl = (int) sl_scalar('SELECT userlevel FROM cdb_users WHERE id = :u', [':u' => (int) $u['id']]);
            if (cdp_canViewAs((int) $user->userlevel, $lvl)) $d['roles'][] = ['id' => (int) $u['id'], 'label' => $cat[$k]['label'], 'icon' => $cat[$k]['icon'], 'who' => $u['name']];
        }
    }
}
sl_render('Switch', ['id' => 'switch', 'title' => 'Switch workspace', 'board' => ''], $d);
