<?php
/** Roles & departments on a computer: the same role list as the phone screen (M-VRoles). */
?>
<div class="mxp wide">
<?= sl_mxHead('Roles & departments', '', sl_route('StaffPermissions')) ?>
<p class="mx-note">Your role: <b><?= h(sl_roleHomeCatalog()[$d['mine']['key']]['label'] ?? 'Staff') ?></b></p>
<?= sl_mxSec('View the app as') ?>
<section class="mx-card mx-list rv-roles">
<?php foreach ($d['rows'] as $r): ?>
<?= sl_mxRow(sl_roleHomeCatalog()[$r['key']]['icon'], $r['label'], $r['dept'] . ' · ' . $r['members'] . ' ' . ($r['members'] === 1 ? 'person' : 'people'), $r['preview'] !== '' ? '<a class="mx-lnk" href="' . h($r['preview']) . '">Preview as ' . h($r['who']) . ' →</a>' : '<small>' . ($r['members'] ? 'No preview' : 'Nobody yet') . '</small>', '') ?>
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
