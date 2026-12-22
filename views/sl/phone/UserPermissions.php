<?php
/**
 * M-Permissions: what one person may do. Same $d as the web page (views/sl/data/account_edit.php
 * sl_userPermsData). A switch shows the effective right; flipping it only marks a change. "Review" lists what the
 * person can now do and can no longer do; "Apply" saves all changes at once through the unchanged
 * ajax/users/users_overrides_save_ajax.php (user_id, changes[action_id]): back to the role's own value
 * saves "inherit", anything else "allow" / "deny" for this person only. Script: dataJs/sl/phone/perm_review.js.
 */
require_once CDP_ROOT . '/helpers/sl_mx.php';
require_once CDP_ROOT . '/views/sl/data/dev_phone.php'; // sl_phSetMore(): the "..." sheet of the settings screens
$t = $d['target'];
$slPhone['nav'] = 'staff';
$slPhone['tab'] = 'People';
$slPhone['scripts'][] = 'dataJs/sl/phone/settings.js';
$slPhone['scripts'][] = 'dataJs/sl/phone/perm_review.js';
$open = true;
$on = 0;
foreach ($d['modules'] as $x) foreach ($x as $a) if ($a['state'] === 'allow' || ($a['state'] === 'inherit' && $a['roleOn'])) $on++;
$first = explode(' ', trim($d['name']))[0];
require_once CDP_ROOT . '/helpers/staff_profile.php';
require_once CDP_ROOT . '/helpers/permission_texts.php';
$modName = fn($m) => sl_permModuleInfo((string) $m)[0] ?: ($m ?: 'Module');
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-settings.css')) ?>"><link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-l.css')) ?>">
<?= sl_phoneTop('Permissions', $d['name'] . ' · ' . $d['role'], ['back' => 'users_edit.php?user=' . (int) $t->id], sl_phSetMore('Open the full page', '', [['icon' => 'user', 'label' => 'Edit ' . $d['name'], 'sub' => 'Name, contact and role', 'href' => 'users_edit.php?user=' . (int) $t->id]])) ?>
<main class="mx-body" data-pr data-user="<?= (int) $t->id ?>" data-on="<?= $on ?>">
<div data-pr-list class="pr-col">
<div class="mx-srch"><label><i class="ic i-search" aria-hidden="true"></i><input type="search" aria-label="Filter permissions" placeholder="Filter permissions" data-mx-menu-q></label></div>
<div class="mx-ban info"><i class="ic ic-sm i-key" aria-hidden="true"></i><span>Role: <?= h($d['role']) ?>. Switches start from the role; a change applies to <?= h($d['name']) ?> only. You review the changes before they are saved.<?= $d['overrideCount'] ? ' ' . (int) $d['overrideCount'] . ' set for this person.' : '' ?></span></div>
<?php foreach ($d['modules'] as $module => $actions): ?>
<details class="mx-grp"<?= $open ? ' open' : '' ?> data-mx-menu-group><summary><span><?= h($modName($module)) ?></span><small><?= count(array_filter($actions, fn($a) => $a['state'] === 'allow' || ($a['state'] === 'inherit' && $a['roleOn']))) ?>/<?= count($actions) ?></small><i class="ic ic-sm i-down" aria-hidden="true"></i></summary><section class="mx-card mx-tgs ph-wrap">
<?php foreach ($actions as $a): $eff = $a['state'] === 'allow' || ($a['state'] === 'inherit' && $a['roleOn']); ?>
<div class="mx-tg" data-mx-menu-item><span class="mx-rm"><b><?= h(sl_permText($a["name"], $a["label"])) ?></b><small data-ph-state><?= $a['state'] === 'inherit' ? 'From role' : 'Set for this person' ?></small></span><button type="button" class="mx-sw<?= $eff ? ' on' : '' ?>" role="switch" aria-checked="<?= $eff ? 'true' : 'false' ?>" aria-label="<?= h(sl_permText($a["name"], $a["label"])) ?>" data-pr-perm="<?= (int) $a['id'] ?>" data-mod="<?= h($modName($module)) ?>" data-role-on="<?= $a['roleOn'] ? 1 : 0 ?>"></button></div>
<?php endforeach; ?>
</section></details>
<?php $open = false; endforeach; ?>
<?php if (!$d['modules']): ?><section class="mx-card"><?= sl_mxEmpty('key', 'No permissions defined', '') ?></section><?php endif; ?>
<?php if (sl_navAllowed(['view_role_assignment', 'view_permission_list', 'view_module_permissions'], [])): ?>
<div class="mx-sec"><h2>Before you change</h2></div>
<section class="mx-card mx-list"><a class="mx-row" href="<?= h(sl_route('PermissionCatalogue')) ?>"><span class="mx-li"><i class="ic i-shield" aria-hidden="true"></i></span><span class="mx-rm"><b>All permissions</b><small>What each one allows, per role</small></span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></a></section>
<?php endif; ?>
</div>
<section data-pr-review class="pr-col" hidden aria-labelledby="pr-h">
<h2 class="pr-h" id="pr-h" tabindex="-1">Review the changes</h2>
<div class="v2-cols"><div class="v2-ba"><small>Now</small><b><?= h($d['role']) ?></b><small data-pr-now></small></div><div class="v2-ba"><small>After</small><b data-pr-kind></b><small data-pr-after></small></div></div>
<div data-pr-addbox><div class="mx-sec"><h2>Can now</h2></div><section class="mx-card" data-pr-add></section></div>
<div data-pr-delbox><div class="mx-sec"><h2>Can no longer</h2></div><section class="mx-card" data-pr-del></section></div>
<div class="mx-ban warn" data-pr-warn><i class="ic ic-sm i-info" aria-hidden="true"></i><span><?= h($first) ?> stays signed in. The change works on the next page they open.</span></div>
<p class="lx-err" data-pr-err role="alert" hidden></p>
<div class="mx-ban ok" data-pr-ok role="status" hidden><i class="ic ic-sm i-check" aria-hidden="true"></i><span></span></div>
<div class="mx-btns"><button type="button" class="mx-btn" data-pr-apply>Apply to <?= h($first) ?></button><button type="button" class="mx-btn sec" data-pr-back>Not yet</button></div>
</section>
<div class="lx-bar" data-pr-bar hidden><button type="button" class="mx-btn" data-pr-open></button></div>
</main>
