<?php
/**
 * M-VRoles "Roles & departments": how the home and menu are chosen, every role with its detection rule and member
 * count, and Preview (view_as.php, rank rules of helpers/rbac.php) where this person may act as the role.
 * $d from departments.php: rows[key,label,dept,rule,blurb,members,app,preview,who], mine, canManage, canPerms, canCatalog.
 */
require_once CDP_ROOT . '/helpers/sl_mx.php';
require_once __DIR__ . '/_desk.php';
require_once CDP_ROOT . '/helpers/sl_role_home.php';
$slPhone['tab'] = 'Menu';
$cat = sl_roleHomeCatalog();
$steps = [['Step 1 · account type', 'Super admin, admin, driver or client'], ['Step 2 · job role', 'Warehouse, finance, dispatch, care, branch…'], ['Step 3 · department', 'From HR & Payroll'], ['Step 4 · permissions', 'Hide what they cannot open'], ['Step 5 · modules', 'Finance, sea, AI… on or off']];
$mineLabel = $cat[$d['mine']['key']]['label'] ?? 'Staff';
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-rv.css')) ?>">
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-desk.css')) ?>">
<?= sl_phoneTop('Roles & departments', '', ['back' => 'menu.php'], $d['canManage'] ? sl_phoneIcon('shield', 'Staff and roles', sl_route('StaffRoles')) : sl_deskMore()) ?>
<main class="mx-body">
<section class="mx-card mx-intro"><b>Each person gets their own app</b><p>On sign-in the app reads the account type, the staff job role and HR department, then permissions trim the menu and switched-off modules disappear. A super admin can view the app as any role.</p></section>
<?= sl_mxSec('How the role is detected') ?>
<section class="mx-card mx-kv">
<?php foreach ($steps as [$l, $v]): ?><div><span><i class="ic ic-sm i-info" aria-hidden="true"></i> <?= h($l) ?></span><b><?= h($v) ?></b></div><?php endforeach; ?>
</section>
<p class="mx-note rv-why"><i class="ic ic-sm i-shield" aria-hidden="true"></i> You are seen as <?= h($mineLabel) ?> · detected from <?= h(sl_deskRule($d['mine']['rule'])) ?>.</p>
<?= sl_mxSec('Pick a role to preview') ?>
<section class="mx-card mx-list rv-roles">
<?php foreach ($d['rows'] as $r): $tag = $r['preview'] !== '' ? 'a' : 'div'; ?>
<<?= $tag ?> class="mx-row"<?= $r['preview'] !== '' ? ' href="' . h($r['preview']) . '" title="' . h('Preview the app as ' . $r['who']) . '"' : '' ?>><?= sl_roleHomeBadge($r['key'], 38, 'rv-mini lg') ?><span class="mx-rm"><b><?= h($r['label']) ?></b><small><?= h($r['dept'] . ' · ' . $r['members'] . ' ' . ($r['members'] === 1 ? 'person' : 'people') . ($r['app'] !== 'staff app' ? ' · ' . $r['app'] : '')) ?></small><small><?= h(ucfirst(sl_deskRule($r['rule']))) ?></small></span><?php if ($r['preview'] !== ''): ?><span class="mx-rr"><small>Preview</small></span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i><?php elseif (!$r['members']): ?><span class="mx-rr"><small>Nobody yet</small></span><?php endif; ?></<?= $tag ?>>
<?php endforeach; ?>
</section>
<?php if ($d['canManage'] || $d['canPerms'] || $d['canCatalog']): ?>
<?= sl_mxSec('Manage access') ?>
<section class="mx-card mx-list">
<?php if ($d['canManage']): ?><a class="mx-row" href="<?= h(sl_route('StaffRoles')) ?>"><span class="mx-li"><i class="ic i-shield" aria-hidden="true"></i></span><span class="mx-rm"><b>Staff & roles</b><small>Give people a job role and department</small></span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></a><?php endif; ?>
<?php if ($d['canPerms']): ?><a class="mx-row" href="<?= h(sl_route('StaffPermissions')) ?>"><span class="mx-li"><i class="ic i-key" aria-hidden="true"></i></span><span class="mx-rm"><b>Permissions</b><small>What each role can do</small></span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></a><?php endif; ?>
<?php if ($d['canCatalog']): ?><a class="mx-row" href="<?= h(sl_route('PermissionCatalogue')) ?>"><span class="mx-li"><i class="ic i-book" aria-hidden="true"></i></span><span class="mx-rm"><b>All permissions</b><small>Every action, per role</small></span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></a><?php endif; ?>
</section>
<?php endif; ?>
</main>
