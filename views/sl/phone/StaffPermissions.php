<?php
/**
 * M-Roles: what each role may do, its people, the departments and the change log (manage_permissions.php; asingrole_list.php
 * leads here). Same $d as the web page (sl_staffPermissionsData), same endpoint (ajax/sl/staff_permissions_ajax.php):
 * role_save, dept_save, user_save, user_role, dept_create, dept_delete, dept_member. The web table of ticks becomes one list
 * per part of the app with a search. Nothing is saved while ticking: "Review" first shows what is added and taken away.
 * Script: dataJs/sl/phone/r3_perm.js.
 */
require_once __DIR__ . '/_r3.php';
require_once CDP_ROOT . '/helpers/permission_texts.php';
$slPhone['nav'] = 'staff';
$slPhone['scripts'][] = 'dataJs/sl/phone/r3.js';
$slPhone['scripts'][] = 'dataJs/sl/phone/r3_perm.js';
require __DIR__ . '/_perm.php';
// role list, in a sheet with its own search
ob_start(); ?>
<div class="v2-shb"><div class="mx-srch"><label><i class="ic i-search" aria-hidden="true"></i><input type="search" placeholder="Find a role" aria-label="Find a role" data-r3-q="#pm-roles"></label></div></div>
<div id="pm-roles" data-r3-list data-step="50" class="r3-wrap"><?php foreach ($d['roles'] as $r): $on = $r['id'] === $role['id']; ?>
<a class="mx-row" data-r3-item="<?= h($r['name']) ?>" href="<?= h($self(['role' => $r['id'], 'tab' => in_array($tab, ['user', 'dept'], true) ? 'perm' : $tab])) ?>"<?= $on ? ' aria-current="true"' : '' ?>><span class="mx-li"><i class="ic i-<?= $on ? 'check' : 'key' ?>" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($r['name']) ?></b><small><?= (int) $r['members'] ?> people · <?= $r['wild'] ? 'everything' : $count($r) . ' of ' . (int) $d['possible'] ?></small></span></a>
<?php endforeach; ?><p class="mx-note r3-none" data-r3-none hidden>No role with that name.</p></div>
<?php sl_phoneSheet('pm-role', 'Choose a role', (string) ob_get_clean());
$title = $tab === 'user' && $d['target'] ? 'Exceptions' : ($dept ? $dept['name'] : 'Roles and permissions');
$back = $tab === 'user' ? $self(['tab' => 'members']) : ($dept ? $self(['tab' => 'dept']) : 'menu.php');
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-l.css')) ?>">
<?= sl_gTop($title, $tab === 'user' && $d['target'] ? $d['target']['name'] . ' · ' . $d['target']['role'] : ($dept ? 'Department' : ''), $back, [
    ['icon' => 'book', 'label' => 'Every permission explained', 'href' => sl_route('PermissionCatalogue')],
    ['icon' => 'sliders', 'label' => 'Parts of the app, on or off', 'href' => sl_route('ModuleController')],
    ['icon' => 'users', 'label' => 'Staff with the role ' . $role['name'], 'href' => sl_route('StaffRoles', ['role' => $role['id']])],
    $user->cdp_hasPermission('add_user') ? ['icon' => 'plus', 'label' => 'Invite a teammate', 'href' => sl_route('InviteStaff')] : null,
]) ?>
<?php if ($tab === 'user'): ?>
<main class="mx-body"<?php if ($d['target'] && $d['hasOvr']): ?> data-pmx="user" data-id="<?= (int) $d['target']['id'] ?>" data-ep="<?= $ep ?>"<?php endif; ?>>
<?php if (!$d['target']): ?><?= sl_mxEmpty('lock', 'You cannot manage this person', 'Their role is not below your own.', 'People with a role', $self(['tab' => 'members'])) ?>
<?php elseif (!$d['hasOvr']): ?><?= sl_mxEmpty('user', 'Exceptions are not available yet', 'The database upgrade for exceptions per person has not been run.', 'Roles', $self(['tab' => 'perm'])) ?>
<?php else: $may = $canUser && $d['target']['id'] !== (int) $_SESSION['userid']; ?>
<div data-pm-list class="pr-col">
<div class="mx-ban info"><i class="ic ic-sm i-key" aria-hidden="true"></i><span><?= h($d['target']['name']) ?> has the role <?= h($d['target']['role']) ?><?= $d['userDepts'] ? ' and is in ' . h(implode(', ', $d['userDepts'])) : '' ?>. What you set here counts for this person only.<?= $may ? '' : ' You can look, not change.' ?></span></div>
<?= $search ?><?php $list('user', $d['userState'], $d['userBase'], $may); ?>
</div><?php $review(explode(' ', $d['target']['name'])[0], 'The change works on the next page this person opens. They stay signed in.'); ?>
<?php endif; ?></main>
<?php return; endif; ?>
<?php if ($dept): ?>
<main class="mx-body" data-pmx="dept" data-id="<?= (int) $dept['id'] ?>" data-ep="<?= $ep ?>">
<div data-pm-list class="pr-col">
<section class="mx-card mx-kv"><?= sl_gKv('key', 'Based on', h($dept['role'])) ?><?= sl_gKv('users', 'Members', (string) $dept['members']) ?><?= sl_gKv('shield', 'Own rules', (string) $dept['rules']) ?></section>
<?php if ($dept['desc']): ?><p class="mx-note"><?= h($dept['desc']) ?></p><?php endif; ?>
<?php if (!$deptEdit): ?><div class="mx-ban info"><i class="ic ic-sm i-lock" aria-hidden="true"></i><span>This department is based on a role at or above your own, so you can only look at it.</span></div><?php endif; ?>
<?= sl_gSec('Members', 'Saved at once') ?>
<?php if (count($d['deptPeople']) > 10): ?><div class="mx-srch"><label><i class="ic i-search" aria-hidden="true"></i><input type="search" placeholder="Find a person" aria-label="Find a person" data-r3-q="#pm-mem"></label></div><?php endif; ?>
<section class="mx-card mx-tgs" id="pm-mem" data-r3-list data-step="10"><?php foreach ($d['deptPeople'] as $p): ?>
<div class="mx-tg" data-r3-item="<?= h($p['name'] . ' ' . $p['role']) ?>"><span class="mx-ava"><?= h($p['ini']) ?></span><span class="mx-rm"><b><?= h($p['name']) ?></b><small><?= h($p['role']) ?></small></span><button type="button" class="mx-sw<?= $p['member'] ? ' on' : '' ?>" role="switch" aria-checked="<?= $p['member'] ? 'true' : 'false' ?>" aria-label="<?= h($p['name']) ?> is in this department"<?= $deptEdit ? ' data-sl-save="' . $ep . '" data-key="member" data-p-op="dept_member" data-p-department_id="' . (int) $dept['id'] . '" data-p-user_id="' . (int) $p['id'] . '"' : ' disabled' ?>></button></div>
<?php endforeach; ?><p class="mx-note r3-none" data-r3-none hidden>Nobody with that name.</p><button type="button" class="r3-more" data-r3-more hidden>Show more</button></section>
<?= sl_gSec('Rules', 'On top of each member\'s role') ?>
<?= $search ?><?php $list('dept', $d['deptState'], $d['deptBase'], $deptEdit); ?>
<?php if ($deptEdit): ?><button type="button" class="mx-btn bad" data-sheet="<?= sl_gConfirm('pm-del', 'Delete ' . $dept['name'] . '?', 'Its ' . (int) $dept['rules'] . ' rules stop at once for its ' . (int) $dept['members'] . ' members. The people and their roles stay. This cannot be undone.', 'Delete the department', $ep, ['op' => 'dept_delete', 'department_id' => $dept['id']]) ?>" aria-haspopup="dialog">Delete this department</button><?php endif; ?>
</div><?php $review($dept['name'], 'The change works on the next page each member opens. They stay signed in.'); ?>
</main>
<?php return; endif; ?>
<main class="mx-body"<?= $tab === 'perm' ? ' data-pmx="role" data-id="' . (int) $role['id'] . '" data-ep="' . $ep . '"' : '' ?>>
<div<?= $tab === 'perm' ? ' data-pm-list' : '' ?> class="pr-col">
<nav class="mx-seg" aria-label="Parts of this screen"><?php foreach (['perm' => 'Permissions', 'members' => 'People', 'dept' => 'Departments', 'log' => 'Changes'] as $k => $l): if ($k === 'dept' && !$d['hasDept']) continue; ?><a class="<?= $k === $tab ? 'on' : '' ?>" href="<?= h($self(['tab' => $k])) ?>"<?= $k === $tab ? ' aria-current="page"' : '' ?>><?= $l ?></a><?php endforeach; ?></nav>
<?php if (in_array($tab, ['perm', 'members'], true)): ?>
<section class="mx-card mx-list r3-wrap"><button type="button" class="mx-row" data-sheet="pm-role" aria-haspopup="dialog"><span class="mx-li"><i class="ic i-key" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($role['name']) ?></b><small><?= h($role['desc']) ?></small></span><i class="ic ic-sm mx-ch i-down" aria-hidden="true"></i></button></section>
<?php endif; ?>
<?php if ($tab === 'perm'): $sens = array_filter($d['sens'], fn($x) => cdp_financeEnabled() || $x['name'] !== 'view_financial_overview'); ?>
<div class="mx-k c2">
<?= sl_gKpi('shield', 'Permissions', (string) $count($role), ['note' => 'of ' . (int) $d['possible']]) ?>
<?= sl_gKpi('users', 'People', (string) $role['members'], ['note' => 'of ' . sl_num($d['staffTotal']) . ' staff', 'href' => $self(['tab' => 'members'])]) ?>
<?= sl_gKpi('key', 'Roles', (string) count($d['roles']), ['note' => $d['customRoles'] ? $d['customRoles'] . ' of your own' : 'the standard ones']) ?>
<?= sl_gKpi('user', 'Exceptions', (string) $d['overrideCount'], ['note' => ($d['overrideCount'] === 1 ? 'person' : 'people') . ' · ' . $d['deptCount'] . ' departments']) ?>
</div>
<?php if (!$role['editable']): ?><div class="mx-ban info"><i class="ic ic-sm i-lock" aria-hidden="true"></i><span><?= $role['wild'] ? 'The super admin always has every permission. There is nothing to change here.' : 'This role is at or above your own, so you can only look at it.' ?></span></div><?php endif; ?>
<?php if ($edit): ?><button type="button" class="mx-btn sec" data-sheet="pm-start" aria-haspopup="dialog">Start from a ready set</button>
<?php
    $sheetStart();
endif; ?>
<?php if ($sens): ?>
<?= sl_gSec('Handle with care') ?>
<section class="mx-card mx-tgs r3-wrap"><?php foreach ($sens as $x): ?>
<div class="mx-tg"><span class="mx-rm"><b><?= h($x['label']) ?></b><small><?= h($x['desc']) ?></small></span><button type="button" class="mx-sw<?= $x['on'] ? ' on' : '' ?>" role="switch" aria-checked="<?= $x['on'] ? 'true' : 'false' ?>" aria-label="<?= h($x['label']) ?>" data-pm-mirror="<?= (int) $x['id'] ?>"<?= $edit ? '' : ' disabled' ?>></button></div>
<?php if ($x['name'] === 'view_financial_overview'): ?><p class="mx-note r3-none" data-pm-money="<?= (int) $x['id'] ?>"><span data-on<?= $x['on'] ? '' : ' hidden' ?>>Revenue, margins and money owed are readable for this role.</span><span data-off<?= $x['on'] ? ' hidden' : '' ?>>Amounts are hidden for this role. Shipments, weights and counts stay visible.</span></p><?php endif; ?>
<?php endforeach; ?></section>
<?php endif; ?>
<?= sl_gSec('All permissions', 'By part of the app') ?>
<?= $search ?><?php $list('role', $d['roleState'], [], $edit); ?>
</div>
<?php if ($edit) $review($role['name'], 'This counts for ' . ($role['members'] === 1 ? 'the 1 person' : 'all ' . $role['members'] . ' people') . ' with this role, on the next page they open.'); ?>
<?php elseif ($tab === 'members'): ?>
<?php if (count($d['members']) > 10): ?><div class="mx-srch"><label><i class="ic i-search" aria-hidden="true"></i><input type="search" placeholder="Find a person" aria-label="Find a person" data-r3-q="#pm-people"></label></div><?php endif; ?>
<?php if ($d['members']): ?><section class="mx-card mx-list r3-wrap" id="pm-people" data-r3-list><?php foreach ($d['members'] as $m): $may = $can && $canUser && $m['managed'] && $m['id'] !== (int) $_SESSION['userid'];
    $in = '<span class="mx-ava">' . h($m['ini']) . '</span><span class="mx-rm"><b>' . h($m['name']) . '</b><small>' . h($m['branch'] !== '—' ? $m['branch'] . ' · ' : '') . 'last seen ' . h($m['seen']) . '</small></span>'; ?>
<?php if ($may): ?><button type="button" class="mx-row" data-r3-item="<?= h($m['name'] . ' ' . $m['branch']) ?>" data-sheet="pm-person" aria-haspopup="dialog" data-pm-person="<?= (int) $m['id'] ?>" data-name="<?= h($m['name']) ?>"><?= $in ?><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></button>
<?php else: ?><div class="mx-row" data-r3-item="<?= h($m['name'] . ' ' . $m['branch']) ?>"><?= $in ?></div><?php endif; ?>
<?php endforeach; ?><p class="mx-note r3-none" data-r3-none hidden>Nobody with that name.</p><button type="button" class="r3-more" data-r3-more hidden>Show more</button></section>
<?php if ($role['members'] > count($d['members'])): ?><p class="mx-note">The first <?= count($d['members']) ?> of <?= (int) $role['members'] ?> are shown. Use the staff list to find someone else.</p><?php endif; ?>
<?php $sheetPerson(); ?>
<?php else: ?><section class="mx-card"><?= sl_mxEmpty('users', 'Nobody has this role', 'Choose another role above, or give someone this role from the staff list.') ?></section><?php endif; ?>
</div>
<?php elseif ($tab === 'log'): ?>
<?php if ($d['log']): ?><section class="mx-card mx-list r3-wrap"><?php foreach ($d['log'] as $l): ?><div class="mx-row"><span class="mx-ava"><?= h($l['ini']) ?></span><span class="mx-rm"><b><?= h($l['who']) ?></b><small><?= h($l['what']) ?></small></span><span class="mx-rr"><small><?= h($l['at']) ?></small></span></div><?php endforeach; ?></section>
<p class="mx-note">The last <?= count($d['log']) ?> changes to roles, departments and exceptions.</p>
<?php else: ?><section class="mx-card"><?= sl_mxEmpty('clock', 'No changes yet', 'Changes to roles, departments and exceptions show up here.') ?></section><?php endif; ?>
</div>
<?php elseif ($tab === 'dept'): ?>
<p class="mx-note">A department adds or takes away permissions for its members, on top of their own role.</p>
<?php if ($d['depts']): ?><section class="mx-card mx-list r3-wrap"><?php foreach ($d['depts'] as $x): ?><a class="mx-row" href="<?= h($self(['tab' => 'dept', 'dept' => $x['id']])) ?>"><span class="mx-li"><i class="ic i-layers" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($x['name']) ?></b><small>Based on <?= h($x['role']) ?> · <?= (int) $x['members'] ?> members · <?= (int) $x['rules'] ?> rules</small></span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></a><?php endforeach; ?></section>
<?php else: ?><section class="mx-card"><?= sl_mxEmpty('layers', 'No departments yet', 'Make one to give a team extra permissions.') ?></section><?php endif; ?>
<?php if ($can && $give): ?><button type="button" class="mx-btn" data-sheet="pm-new" aria-haspopup="dialog">New department</button>
<?php $sheetDept(); endif; ?>
</div>
<?php endif; ?>
</main>
