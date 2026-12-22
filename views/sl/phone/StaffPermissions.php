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
$ep = 'ajax/sl/staff_permissions_ajax.php';
$role = $d['role'];
$tab = $d['tab'];
$can = $d['canEdit'];
$canUser = $user->cdp_hasPermission('edit_user');
$edit = $can && $role['editable'];
$give = array_column($d['assignable'], 'name', 'id');
// counted like the switches below: a few permissions exist twice in the catalogue
$names = [];
foreach ($d['matrix']['mods'] as $m) foreach ($m['cells'] as $c) foreach ($c as $a) $names[] = $a['name'];
$count = fn(array $r): int => $r['wild'] ? (int) $d['possible'] : count(array_intersect($names, $r['allowed']));
$self = fn(array $o = []) => sl_url($o + ['user' => null, 'dept' => null]);
$dept = $tab === 'dept' ? $d['dept'] : null;
$deptEdit = $dept && $can && isset($give[$dept['base']]);
// role list, in a sheet with its own search
ob_start(); ?>
<div class="v2-shb"><div class="mx-srch"><label><i class="ic i-search" aria-hidden="true"></i><input type="search" placeholder="Find a role" aria-label="Find a role" data-r3-q="#pm-roles"></label></div></div>
<div id="pm-roles" data-r3-list data-step="50" class="r3-wrap"><?php foreach ($d['roles'] as $r): $on = $r['id'] === $role['id']; ?>
<a class="mx-row" data-r3-item="<?= h($r['name']) ?>" href="<?= h($self(['role' => $r['id'], 'tab' => in_array($tab, ['user', 'dept'], true) ? 'perm' : $tab])) ?>"<?= $on ? ' aria-current="true"' : '' ?>><span class="mx-li"><i class="ic i-<?= $on ? 'check' : 'key' ?>" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($r['name']) ?></b><small><?= (int) $r['members'] ?> people · <?= $r['wild'] ? 'everything' : $count($r) . ' of ' . (int) $d['possible'] ?></small></span></a>
<?php endforeach; ?><p class="mx-note r3-none" data-r3-none hidden>No role with that name.</p></div>
<?php sl_phoneSheet('pm-role', 'Choose a role', (string) ob_get_clean());
/** One list per part of the app. $mode: role (switches) | dept, user (as the role, allow, block). */
$list = function (string $mode, array $state, array $base, bool $may) use ($d) {
    foreach ($d['matrix']['mods'] as $i => $m):
        $acts = array_merge(...array_values($m['cells']));
        if (!$acts) continue;
        $n = count(array_filter($acts, fn($a) => $mode === 'role' ? !empty($state[$a['id']]) : (($state[$a['id']] ?? '') === 'allow' || (!isset($state[$a['id']]) && !empty($base[$a['id']]))))); ?>
<details class="mx-grp" data-mx-menu-group><summary><span><?= h($m['label']) ?></span><small data-pm-n><?= $n ?>/<?= count($acts) ?></small><i class="ic ic-sm i-down" aria-hidden="true"></i></summary><section class="mx-card mx-tgs r3-wrap">
<?php if ($may): ?><div class="r3-all"><button type="button" class="g-btn" data-pm-all="1"><?= $mode === 'role' ? 'All on' : 'Allow all' ?></button><button type="button" class="g-btn" data-pm-all="0"><?= $mode === 'role' ? 'All off' : 'All as the role' ?></button></div><?php endif; ?>
<?php foreach ($acts as $a): $t = sl_permText($a['name'], $a['desc']); $st = $mode === 'role' ? (int) !empty($state[$a['id']]) : ($state[$a['id']] ?? 'inherit'); ?>
<div class="mx-tg<?= $mode === 'role' ? '' : ' r3-tri' ?>" data-mx-menu-item><span class="mx-rm"><b><?= h($t) ?></b><?php if ($mode !== 'role'): ?><small>The role: <?= !empty($base[$a['id']]) ? 'yes' : 'no' ?></small><?php endif; ?></span><?php if ($mode === 'role'): ?><button type="button" class="mx-sw<?= $st ? ' on' : '' ?>" role="switch" aria-checked="<?= $st ? 'true' : 'false' ?>" aria-label="<?= h($t) ?>" data-pm="<?= (int) $a['id'] ?>" data-key-name="<?= h($a['name']) ?>" data-was="<?= $st ?>"<?= $may ? '' : ' disabled' ?>></button><?php else: ?><select class="mx-in" aria-label="<?= h($t) ?>" data-pm="<?= (int) $a['id'] ?>" data-was="<?= h($st) ?>" data-base="<?= (int) !empty($base[$a['id']]) ?>"<?= $may ? '' : ' disabled' ?>><option value="inherit"<?= $st === 'inherit' ? ' selected' : '' ?>>As the role</option><option value="allow"<?= $st === 'allow' ? ' selected' : '' ?>>Allow</option><option value="deny"<?= $st === 'deny' ? ' selected' : '' ?>>Block</option></select><?php endif; ?></div>
<?php endforeach; ?></section></details>
<?php endforeach;
};
$search = '<div class="mx-srch"><label><i class="ic i-search" aria-hidden="true"></i><input type="search" aria-label="Find a permission" placeholder="Find a permission" data-mx-menu-q></label></div>';
/** The page shown before anything is saved. */
$review = function (string $who, string $warn) { ?>
<section data-pm-review class="pr-col" hidden aria-labelledby="pm-h">
<h2 class="pr-h" id="pm-h" tabindex="-1">Review the changes</h2>
<div class="v2-cols"><div class="v2-ba"><small>Now</small><b data-pm-now></b><small>permissions on</small></div><div class="v2-ba"><small>After</small><b data-pm-after></b><small>permissions on</small></div></div>
<div data-pm-addbox><div class="mx-sec"><h2>Can from now on</h2></div><section class="mx-card" data-pm-add></section></div>
<div data-pm-delbox><div class="mx-sec"><h2>Can no longer</h2></div><section class="mx-card" data-pm-del></section></div>
<div data-pm-samebox><div class="mx-sec"><h2>Set, with the same result</h2></div><section class="mx-card" data-pm-same></section></div>
<div class="mx-ban warn"><i class="ic ic-sm i-info" aria-hidden="true"></i><span><?= h($warn) ?></span></div>
<p class="lx-err" data-pm-err role="alert" hidden></p>
<div class="mx-btns"><button type="button" class="mx-btn" data-pm-apply>Save for <?= h($who) ?></button><button type="button" class="mx-btn sec" data-pm-back>Go back</button></div>
</section>
<div class="lx-bar" data-pm-bar hidden><button type="button" class="mx-btn" data-pm-open></button></div>
<?php };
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
    $o = '<div class="v2-shb"><p class="mx-note">This only sets the switches. You see every change before it is saved.</p></div>';
    foreach ([['all', 'check', 'Everything', 'Every permission on'], ['view', 'eye', 'Look only', 'See lists and details, change nothing'], ['none', 'ban', 'Nothing', 'Every permission off']] as $x) $o .= sl_phoneSheetRow(['icon' => $x[1], 'label' => $x[2], 'sub' => $x[3], 'attrs' => 'data-pm-preset="' . $x[0] . '" data-sheet-close']);
    foreach ($d['roles'] as $r) if ($r['id'] !== $role['id'] && !$r['wild']) $o .= sl_phoneSheetRow(['icon' => 'copy', 'label' => 'The same as ' . $r['name'], 'sub' => $count($r) . ' permissions', 'attrs' => 'data-pm-copy="' . h(implode(',', $r['allowed'])) . '" data-sheet-close']);
    sl_phoneSheet('pm-start', 'Start from a ready set', $o);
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
<?php $give2 = array_diff_key($give, [$role['id'] => 1]);
    sl_phoneSheet('pm-person', 'Change this person', '<form class="v2-shb" data-sl-form data-sl-reload action="' . $ep . '" method="post"><input type="hidden" name="op" value="user_role"><input type="hidden" name="user_id" value="" data-pm-uid><p class="mx-note"><b data-pm-uname></b> has the role ' . h($role['name']) . '.</p>'
        . ($give2 ? sl_gSel('New role', 'role_id', $give2, '', 'Choose a role') . '<p class="mx-note">What they may do changes at once. Exceptions set for this person stay.</p><div class="mx-btns"><button type="submit" class="mx-btn">Change the role</button></div>' : '')
        . '<a class="mx-btn sec" href="user_permissions.php" data-pm-uhref="user_permissions.php?user=">Exceptions for this person</a><a class="mx-btn sec" href="staff_profile.php" data-pm-uhref="staff_profile.php?user=">Open the profile</a></form>'); ?>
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
<?php sl_phoneSheet('pm-new', 'New department', '<form class="v2-shb" data-sl-form action="' . $ep . '" method="post" autocomplete="off"><input type="hidden" name="op" value="dept_create">' . sl_gIn('Name', 'name', 'text', '', 'required maxlength="100"') . sl_gIn('What it is for (optional)', 'description', 'text', '', 'maxlength="255"') . sl_gSel('Based on the role', 'base_role_id', $give, isset($give[4]) ? '4' : '') . '<div class="mx-btns"><button type="submit" class="mx-btn">Create the department</button></div></form>'); endif; ?>
</div>
<?php endif; ?>
</main>
