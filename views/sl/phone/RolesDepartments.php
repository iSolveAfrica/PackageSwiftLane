<?php
/**
 * M-VRoles "Roles & departments": your role, and Preview (view_as.php, rank rules of helpers/rbac.php) for the roles this person may act as. The role itself is applied at sign-in; nothing here explains or chooses it.
 * $d from departments.php: rows[key,label,dept,rule,blurb,members,app,preview,who], mine, canManage, canPerms, canCatalog.
 */
require_once CDP_ROOT . '/helpers/sl_mx.php';
require_once __DIR__ . '/_desk.php';
require_once CDP_ROOT . '/helpers/sl_role_home.php';
$slPhone['tab'] = 'Menu';
$cat = sl_roleHomeCatalog();
$rows = array_values(array_filter($d['rows'], fn($r) => $r['preview'] !== ''));
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-rv.css')) ?>">
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-desk.css')) ?>">
<?= sl_phoneTop('Roles & departments', '', ['back' => 'menu.php'], $d['canManage'] ? sl_phoneIcon('shield', 'Staff and roles', sl_route('StaffRoles')) : sl_deskMore()) ?>
<main class="mx-body">
<section class="mx-card rv-id"><?= sl_roleHomeBadge($d['mine']['key'], 52) ?><div class="mx-rm"><b><?= h($cat[$d['mine']['key']]['label'] ?? 'Staff') ?></b><small>Your role</small></div></section>
<?php if ($rows): ?>
<?= sl_mxSec('View the app as') ?>
<section class="mx-card mx-list rv-roles">
<?php foreach ($rows as $r): $tag = $r['preview'] !== '' ? 'a' : 'div'; ?>
<<?= $tag ?> class="mx-row"<?= $r['preview'] !== '' ? ' href="' . h($r['preview']) . '" title="' . h('Preview the app as ' . $r['who']) . '"' : '' ?>><?= sl_roleHomeBadge($r['key'], 38, 'rv-mini lg') ?><span class="mx-rm"><b><?= h($r['label']) ?></b><small><?= h($r['dept'] . ' · ' . $r['members'] . ' ' . ($r['members'] === 1 ? 'person' : 'people') . ($r['app'] !== 'staff app' ? ' · ' . $r['app'] : '')) ?></small></span><?php if ($r['preview'] !== ''): ?><span class="mx-rr"><small>Preview</small></span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i><?php elseif (!$r['members']): ?><span class="mx-rr"><small>Nobody yet</small></span><?php endif; ?></<?= $tag ?>>
<?php endforeach; ?>
</section>
<?php endif; ?>
<?php if ($d['canManage'] || $d['canPerms'] || $d['canCatalog']): ?>
<?= sl_mxSec('Manage access') ?>
<section class="mx-card mx-list">
<?php if ($d['canManage']): ?><a class="mx-row" href="<?= h(sl_route('StaffRoles')) ?>"><span class="mx-li"><i class="ic i-shield" aria-hidden="true"></i></span><span class="mx-rm"><b>Staff & roles</b><small>Give people a job role and department</small></span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></a><?php endif; ?>
<?php if ($d['canPerms']): ?><a class="mx-row" href="<?= h(sl_route('StaffPermissions')) ?>"><span class="mx-li"><i class="ic i-key" aria-hidden="true"></i></span><span class="mx-rm"><b>Permissions</b><small>What each role can do</small></span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></a><?php endif; ?>
<?php if ($d['canCatalog']): ?><a class="mx-row" href="<?= h(sl_route('PermissionCatalogue')) ?>"><span class="mx-li"><i class="ic i-book" aria-hidden="true"></i></span><span class="mx-rm"><b>All permissions</b><small>Every action, per role</small></span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></a><?php endif; ?>
</section>
<?php endif; ?>
</main>
