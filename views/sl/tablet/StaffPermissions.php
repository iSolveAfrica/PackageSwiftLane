<?php
/**
 * T-Roles: roles on the left, what the chosen role may do on the right (manage_permissions.php). Departments (tab=dept) and exceptions for
 * one person (user=) use the same two panes. Data, rules and forms are the phone screen's (views/sl/phone/_perm.php, r3_perm.js).
 */
require_once __DIR__ . '/_mg.php';
require_once CDP_ROOT . '/views/sl/phone/_r3.php';
require_once CDP_ROOT . '/helpers/permission_texts.php';
$slPhone['nav'] = 'staff';
array_push($slPhone['scripts'], 'dataJs/sl/phone/r3.js', 'dataJs/sl/phone/r3_perm.js', 'dataJs/sl/tablet/manage.js');
if ($d['tab'] === 'dept' && !$d['dept'] && $d['depts']) { // the first department stands open beside the list
    $_GET['dept'] = $d['depts'][0]['id'];
    $d = sl_staffPermissionsData($user, $core);
}
require CDP_ROOT . '/views/sl/phone/_perm.php';
$isDept = $tab === 'dept';
$one = $tab === 'user' && $d['target'] ? $d['target'] : null;
$people = fn(int $n) => sl_num($n) . ' ' . ($n === 1 ? 'person' : 'people');
$rid = $one ? $one['rid'] : (int) $role['id'];
$mayPerson = fn($m) => $can && $canUser && $m['managed'] && $m['id'] !== (int) $_SESSION['userid'];
$more = mg_more([['icon' => 'book', 'label' => 'Every permission explained', 'href' => sl_route('PermissionCatalogue')], ['icon' => 'eye', 'label' => 'View the app as a role', 'href' => 'departments.php'],
    ['icon' => 'sliders', 'label' => 'Parts of the app, on or off', 'href' => sl_route('ModuleController')], $user->cdp_hasPermission('add_user') ? ['icon' => 'plus', 'label' => 'Invite a teammate', 'href' => sl_route('InviteStaff')] : null]);
$seg = array_filter([$user->cdp_hasPermission('view_user_list') ? ['People', 'users_list.php', false] : null, ['Roles', $self(['tab' => 'perm']), !$isDept], $d['hasDept'] ? ['Departments', $self(['tab' => 'dept']), $isDept] : null]);
$new = $isDept && $can && $give ? '<button type="button" class="tbtn pri" data-sheet="pm-new" aria-haspopup="dialog"><i class="ic i-plus" aria-hidden="true"></i>New department</button>' : '';
if ($new !== '') $sheetDept();
$ready = $edit && $tab === 'perm' ? '<button type="button" class="tbtn" data-sheet="pm-start" aria-haspopup="dialog"><i class="ic i-copy" aria-hidden="true"></i>Ready set</button>' : '';
if ($ready !== '') $sheetStart();
$sub = $isDept ? (count($d['depts']) === 1 ? '1 department' : count($d['depts']) . ' departments') : count($d['roles']) . ' roles · ' . sl_num($d['possible']) . ' actions' . ($d['overrideCount'] ? ' · ' . $people((int) $d['overrideCount']) . ' with exceptions' : '');
$find = '<label class="srch mg-find"><i class="ic i-search" aria-hidden="true"></i><input type="search" aria-label="Find a permission" placeholder="Find a permission" data-mx-menu-q></label>';
$lock = fn(string $t) => '<div class="note info"><i class="ic i-lock" aria-hidden="true"></i><span>' . h($t) . '</span></div>';
?>
<?= mg_css() ?><link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-l.css')) ?>">
<?= sl_tabletTop($isDept ? 'Departments' : 'Roles', $sub, mg_seg($seg, 'Staff and roles') . $more . $new) ?>
<main class="tc fit"><div class="sp2">
<section class="pn tl" aria-label="<?= $isDept ? 'Departments' : 'Roles' ?>"><div class="rows" data-mg-seen>
<?php if ($isDept): foreach ($d['depts'] as $i => $x) echo mg_row('layers', $x['name'], 'Based on ' . $x['role'], ['href' => $self(['tab' => 'dept', 'dept' => $x['id']]), 'on' => $dept && $dept['id'] === $x['id'], 'tone' => 'plain', 'right' => '<span class="rt"><b>' . sl_num($x['members']) . '</b>' . ($x['members'] === 1 ? 'person' : 'people') . '</span>']);
    echo $d['depts'] ? '' : mg_none('layers', 'No departments yet', 'A department gives a team extra permissions.');
else: foreach ($d['roles'] as $r) echo mg_row($r['wild'] ? 'shield' : ($r['id'] > 6 ? 'users' : 'key'), $r['name'], $r['desc'], ['href' => $self(['role' => $r['id'], 'tab' => in_array($tab, ['user', 'dept'], true) ? 'perm' : $tab]), 'on' => $r['id'] === $rid, 'tone' => $r['wild'] ? 'red' : 'plain', 'right' => '<span class="rt"><b>' . sl_num($r['members']) . '</b>' . ($r['members'] === 1 ? 'person' : 'people') . '</span>']); endif; ?>
</div></section>
<?php if ($tab === 'user'): // exceptions for one person
    $may = $one && $canUser && $one['id'] !== (int) $_SESSION['userid']; ?>
<section class="pn clip mg-sp mg-pm" aria-label="Exceptions"<?= $one && $d['hasOvr'] ? ' data-pmx="user" data-id="' . (int) $one['id'] . '" data-ep="' . $ep . '"' : '' ?>>
<?php if (!$one): echo mg_none('lock', 'You cannot manage this person', 'Their role is not below your own.', '<a class="tbtn" href="' . h($self(['tab' => 'members'])) . '">People with a role</a>');
elseif (!$d['hasOvr']): echo mg_none('user', 'Exceptions are not available yet', 'The database upgrade for them has not been run.');
else: ?>
<div class="mg-h"><?= mg_up() ?><span class="av lg" aria-hidden="true"><?= h($one['ini']) ?></span><div><h2><?= h($one['name']) ?></h2><small><?= h('Exceptions for this person only · ' . $one['role'] . ($d['userDepts'] ? ' · ' . implode(', ', $d['userDepts']) : '')) ?></small></div><a class="tbtn" href="staff_profile.php?user=<?= (int) $one['id'] ?>">Profile</a></div>
<div class="mg-body mx-body"><div data-pm-list class="mg-pane"><?= ($may ? '' : $lock('You can look, not change.')) . $find ?><div class="mg-grps"><?php $list('user', $d['userState'], $d['userBase'], $may); ?></div></div><?php $review(explode(' ', $one['name'])[0], 'The change works on the next page this person opens. They stay signed in.'); ?></div>
<?php endif; ?></section>
<?php elseif ($isDept): ?>
<section class="pn clip mg-sp mg-pm" aria-label="Department"<?= $dept ? ' data-pmx="dept" data-id="' . (int) $dept['id'] . '" data-ep="' . $ep . '"' : '' ?>>
<?php if (!$dept): echo mg_none('layers', $d['depts'] ? 'Choose a department' : 'Nothing here yet', $d['depts'] ? '' : 'Make the first one with New department.');
else: ?>
<div class="mg-h"><?= mg_up() ?><span class="gi" aria-hidden="true"><i class="ic i-layers"></i></span><div><h2><?= h($dept['name']) ?></h2><small><?= h($dept['desc'] ?: 'Based on ' . $dept['role']) ?></small></div>
<?php if ($deptEdit): ?><button type="button" class="tbtn bad" data-sheet="<?= sl_gConfirm('pm-del', 'Delete ' . $dept['name'] . '?', 'Its ' . (int) $dept['rules'] . ' rules stop at once for its ' . (int) $dept['members'] . ' members. The people and their roles stay. This cannot be undone.', 'Delete the department', $ep, ['op' => 'dept_delete', 'department_id' => $dept['id']]) ?>" aria-haspopup="dialog">Delete</button><?php endif; ?></div>
<div class="chips mg-tabs" data-tb-tabs role="group" aria-label="About <?= h($dept['name']) ?>"><button type="button" class="on" aria-pressed="true" aria-controls="dp-r">Rules<em><?= (int) $dept['rules'] ?></em></button><button type="button" aria-pressed="false" aria-controls="dp-m">People<em><?= (int) $dept['members'] ?></em></button></div>
<div class="mg-body mx-body"><div data-pm-list class="mg-pane"><?= $deptEdit ? '' : $lock('This department is based on a role at or above your own, so you can only look at it.') ?>
<div id="dp-r" class="mg-pane"><?= $find ?><div class="mg-grps"><?php $list('dept', $d['deptState'], $d['deptBase'], $deptEdit); ?></div></div>
<div id="dp-m" class="mg-pane" hidden><div class="mg-c mg-ppl"><?php foreach ($d['deptPeople'] as $p): ?><div class="lr still"><span class="av" aria-hidden="true"><?= h($p['ini']) ?></span><span class="tx"><b><?= h($p['name']) ?></b><small><?= h($p['role']) ?></small></span><button type="button" class="mx-sw<?= $p['member'] ? ' on' : '' ?>" role="switch" aria-checked="<?= $p['member'] ? 'true' : 'false' ?>" aria-label="<?= h($p['name']) ?> is in this department"<?= $deptEdit ? ' data-sl-save="' . $ep . '" data-key="member" data-p-op="dept_member" data-p-department_id="' . (int) $dept['id'] . '" data-p-user_id="' . (int) $p['id'] . '"' : ' disabled' ?>></button></div><?php endforeach; ?></div></div>
</div><?php $review($dept['name'], 'The change works on the next page each member opens. They stay signed in.'); ?></div>
<?php endif; ?></section>
<?php else: // one role
    $sens = array_filter($d['sens'], fn($x) => cdp_financeEnabled() || $x['name'] !== 'view_financial_overview'); ?>
<section class="pn clip mg-sp mg-pm" aria-label="Role"<?= $tab === 'perm' ? ' data-pmx="role" data-id="' . (int) $role['id'] . '" data-ep="' . $ep . '"' : '' ?>>
<div class="mg-h"><?= mg_up() ?><span class="gi<?= $role['wild'] ? ' red' : '' ?>" aria-hidden="true"><i class="ic i-<?= $role['wild'] ? 'shield' : 'key' ?>"></i></span><div><h2><?= h($role['name']) ?></h2><small><?= h(sl_num($count($role)) . ' of ' . sl_num($d['possible']) . ' actions · ' . $people((int) $role['members'])) ?></small></div><?= $ready ?></div>
<nav class="chips mg-tabs" aria-label="About <?= h($role['name']) ?>"><?php foreach ([['perm', 'Permissions', null], ['members', 'People', (int) $role['members']], ['log', 'Changes', null]] as [$k, $l, $n]): ?><a href="<?= h($self(['tab' => $k])) ?>"<?= $k === $tab ? ' class="on" aria-current="page"' : '' ?>><?= $l ?><?= $n !== null ? '<em>' . sl_num($n) . '</em>' : '' ?></a><?php endforeach; ?></nav>
<div class="mg-body mx-body">
<?php if ($tab === 'perm'): ?>
<div data-pm-list class="mg-pane"><?php if (!$role['editable']) echo $lock($role['wild'] ? 'The super admin always has every permission.' : 'This role is at or above your own, so you can only look at it.'); ?>
<?php if ($sens): ?><div><div class="ph"><h2>Handle with care</h2></div><div class="mg-c mg-care"><?php foreach ($sens as $x): ?><div class="lr still"><span class="gi plain"><i class="ic <?= h($x['icon']) ?>" aria-hidden="true"></i></span><span class="tx"><b><?= h($x['label']) ?></b><small><?= h($x['desc']) ?></small></span><button type="button" class="mx-sw<?= $x['on'] ? ' on' : '' ?>" role="switch" aria-checked="<?= $x['on'] ? 'true' : 'false' ?>" aria-label="<?= h($x['label']) ?>" data-pm-mirror="<?= (int) $x['id'] ?>"<?= $edit ? '' : ' disabled' ?>></button></div><?php endforeach; ?></div></div><?php endif; ?>
<div><div class="ph"><h2>By part of the app</h2></div><?= $find ?></div><div class="mg-grps"><?php $list('role', $d['roleState'], [], $edit); ?></div></div>
<?php if ($edit) $review($role['name'], 'This counts for ' . ($role['members'] === 1 ? 'the 1 person' : 'all ' . $role['members'] . ' people') . ' with this role, on the next page they open.'); ?>
<?php elseif ($tab === 'members'): ?>
<?php if ($d['members']): ?><div class="mg-c mg-ppl"><?php foreach ($d['members'] as $m): $t = ($m['branch'] !== '—' ? $m['branch'] . ' · ' : '') . 'seen ' . lcfirst($m['seen']); ?><?= $mayPerson($m) ? mg_row('', $m['name'], $t, ['ini' => $m['ini'], 'button' => 1, 'attrs' => 'data-sheet="pm-person" aria-haspopup="dialog" data-pm-person="' . (int) $m['id'] . '" data-name="' . h($m['name']) . '"', 'right' => '<i class="ic ic-sm i-right mg-go" aria-hidden="true"></i>']) : mg_row('', $m['name'], $t, ['ini' => $m['ini']]) ?><?php endforeach; ?></div>
<?php if ($role['members'] > count($d['members'])): ?><a class="lk-all" href="<?= h(sl_route('StaffRoles', ['role' => $role['id']])) ?>">See all <?= (int) $role['members'] ?></a><?php endif; ?>
<?php $sheetPerson(); else: echo mg_none('users', 'Nobody has this role'); endif; ?>
<?php elseif ($d['log']): ?><div class="mg-flat"><?php foreach ($d['log'] as $l) echo mg_row('', ucfirst((string) $l['what']), $l['who'], ['ini' => $l['ini'], 'wrap' => 1, 'right' => '<span class="rt">' . h($l['at']) . '</span>']); ?></div>
<?php else: echo mg_none('clock', 'No changes yet'); endif; ?>
</div></section>
<?php endif; ?>
</div></main>
