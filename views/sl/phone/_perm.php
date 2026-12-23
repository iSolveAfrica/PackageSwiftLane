<?php
/**
 * Roles, departments and exceptions: what the phone and the tablet screen share. Needs $d (sl_staffPermissionsData), $user and _r3.php;
 * dataJs/sl/phone/r3_perm.js works on what $list() and $review() print.
 */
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
/** The panels: ready sets for a role, change one person, a new department. */
$sheetStart = function () use ($d, $role, $count) {
    $o = '<div class="v2-shb"><p class="mx-note">This only sets the switches. You see every change before it is saved.</p></div>';
    foreach ([['all', 'check', 'Everything', 'Every permission on'], ['view', 'eye', 'Look only', 'See lists and details, change nothing'], ['none', 'ban', 'Nothing', 'Every permission off']] as $x) $o .= sl_phoneSheetRow(['icon' => $x[1], 'label' => $x[2], 'sub' => $x[3], 'attrs' => 'data-pm-preset="' . $x[0] . '" data-sheet-close']);
    foreach ($d['roles'] as $r) if ($r['id'] !== $role['id'] && !$r['wild']) $o .= sl_phoneSheetRow(['icon' => 'copy', 'label' => 'The same as ' . $r['name'], 'sub' => $count($r) . ' permissions', 'attrs' => 'data-pm-copy="' . h(implode(',', $r['allowed'])) . '" data-sheet-close']);
    sl_phoneSheet('pm-start', 'Start from a ready set', $o);
};
$sheetPerson = function () use ($d, $role, $give, $ep) {
    $give2 = array_diff_key($give, [$role['id'] => 1]);
    sl_phoneSheet('pm-person', 'Change this person', '<form class="v2-shb" data-sl-form data-sl-reload action="' . $ep . '" method="post"><input type="hidden" name="op" value="user_role"><input type="hidden" name="user_id" value="" data-pm-uid><p class="mx-note"><b data-pm-uname></b> has the role ' . h($role['name']) . '.</p>'
        . ($give2 ? sl_gSel('New role', 'role_id', $give2, '', 'Choose a role') . '<p class="mx-note">What they may do changes at once. Exceptions set for this person stay.</p><div class="mx-btns"><button type="submit" class="mx-btn">Change the role</button></div>' : '')
        . '<a class="mx-btn sec" href="user_permissions.php" data-pm-uhref="user_permissions.php?user=">Exceptions for this person</a><a class="mx-btn sec" href="staff_profile.php" data-pm-uhref="staff_profile.php?user=">Open the profile</a></form>');
};
$sheetDept = function () use ($give, $ep) {
    sl_phoneSheet('pm-new', 'New department', '<form class="v2-shb" data-sl-form action="' . $ep . '" method="post" autocomplete="off"><input type="hidden" name="op" value="dept_create">' . sl_gIn('Name', 'name', 'text', '', 'required maxlength="100"') . sl_gIn('What it is for (optional)', 'description', 'text', '', 'maxlength="255"') . sl_gSel('Based on the role', 'base_role_id', $give, isset($give[4]) ? '4' : '') . '<div class="mx-btns"><button type="submit" class="mx-btn">Create the department</button></div></form>');
};
