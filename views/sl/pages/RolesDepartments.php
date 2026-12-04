<?php
/** Roles & departments on a computer: the same explainer and role list as the phone screen (M-VRoles). */
$steps = [['Step 1 · user level', 'Super admin, admin, driver or client'], ['Step 2 · job role', 'Warehouse, finance, dispatch, care, branch…'], ['Step 3 · department', 'From HR & Payroll'], ['Step 4 · permissions', 'Hide what they cannot open'], ['Step 5 · modules', 'Finance, sea, AI… on or off']];
?>
<div class="mxp wide">
<?= sl_mxHead('Roles & departments', 'Each person gets their own app', sl_route('StaffPermissions')) ?>
<section class="mx-card mx-intro"><b>Each person gets their own app</b><p>On sign-in the app reads the user level, the staff job role and HR department, then permissions trim the menu and switched-off modules disappear. A super admin can view the app as any role.</p></section>
<?= sl_mxSec('How the role is detected') ?>
<section class="mx-card mx-kv"><?php foreach ($steps as [$l, $v]): ?><div><span><i class="ic ic-sm i-info" aria-hidden="true"></i> <?= h($l) ?></span><b><?= h($v) ?></b></div><?php endforeach; ?></section>
<p class="mx-note">You are seen as <b><?= h(sl_roleHomeCatalog()[$d['mine']['key']]['label'] ?? 'Staff') ?></b> · detected from <?= h($d['mine']['rule']) ?>.</p>
<?= sl_mxSec('Pick a role to preview') ?>
<section class="mx-card mx-list rv-roles">
<?php foreach ($d['rows'] as $r): ?>
<?= sl_mxRow(sl_roleHomeCatalog()[$r['key']]['icon'], $r['label'], $r['dept'] . ' · ' . $r['members'] . ' ' . ($r['members'] === 1 ? 'person' : 'people') . ' · ' . $r['rule'], $r['preview'] !== '' ? '<a class="mx-lnk" href="' . h($r['preview']) . '">Preview as ' . h($r['who']) . ' →</a>' : '<small>' . ($r['members'] ? 'No preview' : 'Nobody yet') . '</small>', '') ?>
<?php endforeach; ?>
</section>
<?php if ($d['canManage'] || $d['canPerms'] || $d['canCatalog']): ?>
<?= sl_mxSec('Manage access') ?>
<section class="mx-card mx-list">
<?php if ($d['canManage']): ?><?= sl_mxRow('shield', 'Staff & roles', 'Give people a job role and department', '<i class="ic ic-sm i-right" aria-hidden="true"></i>', sl_route('StaffRoles')) ?><?php endif; ?>
<?php if ($d['canPerms']): ?><?= sl_mxRow('key', 'Permissions', 'What each role can do', '<i class="ic ic-sm i-right" aria-hidden="true"></i>', sl_route('StaffPermissions')) ?><?php endif; ?>
<?php if ($d['canCatalog']): ?><?= sl_mxRow('book', 'All permissions', 'Every action, per role', '<i class="ic ic-sm i-right" aria-hidden="true"></i>', sl_route('PermissionCatalogue')) ?><?php endif; ?>
</section>
<?php endif; ?>
</div>
