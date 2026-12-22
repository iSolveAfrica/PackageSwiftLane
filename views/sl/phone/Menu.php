<?php
/** M-Menu: every page this person may open. Search as you type, pinned and recent pages (kept on this phone), then the sidebar's groups with live counts. */
require_once __DIR__ . '/_desk.php';
require_once CDP_ROOT . '/helpers/sl_role_home.php';
$me = sl_phoneMe();
$slPhone['tab'] = 'Menu';
$slPhone['scripts'][] = 'dataJs/sl/phone/staff_menu.js';
if (sl_userIs('driver')) $slPhone['nav'] = 'rider';
// Suggested pins: the first four of the usual daily tools this person may open.
$byId = [];
foreach ($d['groups'] as $g) foreach ($g['items'] as $it) $byId[$it['id']] = $it['href'];
$start = [];
foreach (['intake', 'handout', 'dispatch', 'prealert', 'air', 'tickets', 'cust', 'workspace', 'locker', 'livetrack', 'reports'] as $id) if (isset($byId[$id]) && count($start) < 4) $start[] = $byId[$id];
$roles = [];
if (sl_userIs('superadmin') || sl_userIs('admin')) {
    require_once CDP_ROOT . '/helpers/rbac.php';
    $lvl = (int) ($_SESSION['imp_original_userlevel'] ?? $user->userlevel);
    foreach (sl_roleHomePreviewUsers() as $k => $p) {
        if ((int) $p['id'] !== (int) $user->uid && cdp_canViewAs($lvl, (int) sl_scalar('SELECT userlevel FROM cdb_users WHERE id = :id', [':id' => $p['id']], 0))) $roles[$k] = $p;
    }
}
$cat = sl_roleHomeCatalog();
require_once CDP_ROOT . '/helpers/sl_phone_tools.php';
foreach (sl_phoneTools($user) as [$g0, $k, $l, $ic, $u]) $extra[$g0][] = ['id' => $k, 'label' => $l, 'icon' => 'i-' . $ic, 'href' => $u, 'c1' => '', 'c2' => '', 'children' => []];
$extra = array_map(fn($g0, $its) => ['label' => $g0, 'items' => $its], array_keys($extra ?? []), $extra ?? []);
sl_deskAppearance();
sl_phoneMore(); // Ask Mr. GEE is in the Other list, so no floating button over it
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-desk.css')) ?>">
<?= sl_phoneTop('Everything', '', ['avatar' => $me['ini'], 'href' => sl_route('Workspace'), 'online' => true], sl_phoneIcon('search', 'Smart search', sl_route('LockerSearch')) . sl_phoneIcon('bell', 'Notifications', sl_route('Notifications'), $d['unread'])) ?>
<main class="mx-body" data-sm-me="<?= (int) $user->uid ?>">
<div class="mx-srch v2-find"><label><i class="ic i-search" aria-hidden="true"></i><input type="search" data-sm-q aria-label="Search any page or setting" placeholder="Search any page or setting" autocomplete="off" enterkeyhint="search"></label></div>
<div class="v2-res" data-sm-found hidden><p class="mx-note" role="status" data-sm-count></p><section class="mx-card mx-list" data-sm-list></section>
<section class="mx-card v2-empty" data-sm-none hidden><i class="ic i-search" aria-hidden="true"></i><b>Nothing matches that</b><p>Try another word: locker, collection, hand-out and pickup all find the same tools.</p><button type="button" class="mx-btn sec" data-sm-clear>Clear search</button></section></div>
<div class="v2-rest" data-sm-rest>
<div class="mx-sec"><h2>Pinned</h2><small class="v2-dim" data-sm-pintxt>Suggested for you</small></div>
<section class="mx-act c4 v2-pins" data-sm-pins data-start="<?= h(json_encode($start)) ?>"></section>
<div class="v2-rest" data-sm-rec hidden><div class="mx-sec"><h2>Recent</h2></div><section class="mx-card mx-list" data-sm-recent></section></div>
<button type="button" class="mx-card mx-row dsk-b" data-sheet="appearance" aria-haspopup="dialog"><span class="mx-li"><i class="ic i-moon" aria-hidden="true"></i></span><span class="mx-rm"><b>Appearance</b><small>Light, dark or match the phone</small></span><i class="ic ic-sm i-right mx-ch" aria-hidden="true"></i></button>
<?php if (!sl_userIs('driver')): ?>
<section class="mx-card rv-card<?= $roles ? '' : ' dsk-0' ?>"><a class="mx-row" href="departments.php" style="border:0"><span class="mx-li"><i class="ic i-users" aria-hidden="true"></i></span><span class="mx-rm"><b>Role views</b><small><?= $roles ? 'See the app as each role and department' : 'How each role and department gets its app' ?></small></span><i class="ic ic-sm i-right mx-ch" aria-hidden="true"></i></a>
<?php if ($roles): ?><div class="rv-strip"><?php foreach ($roles as $k => $p): ?><a href="view_as.php?id=<?= (int) $p['id'] ?>" aria-label="<?= h('View the app as ' . ($cat[$k]['label'] ?? $k)) ?>"><?= sl_roleHomeBadge($k, 34) ?></a><?php endforeach; ?></div><?php endif; ?>
</section>
<?php endif; ?>
<div class="mx-ban info"><i class="ic ic-sm i-grid" aria-hidden="true"></i><span>Only tools you can open are listed. Switched-off modules disappear from here, search and pins.</span></div>
<?= sl_deskGroups(array_merge(array_slice($extra, 0, 1), $d['groups'], array_slice($extra, 1))) ?>
<div class="mx-sec"><h2>Other</h2></div>
<section class="mx-card mx-list">
<?php if (!sl_userIs('driver') && sl_navAllowed('ai:use', [])): ?><button type="button" class="mx-row dsk-b" data-sl-ai><span class="mx-li"><i class="ic i-ai" aria-hidden="true"></i></span><span class="mx-rm"><b>Ask <?= h(cdp_kingName()) ?></b><small>Questions about anything you can see</small></span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></button><?php endif; ?>
<?php foreach (sl_phoneOwnTools() as [$l, $s, $ic, $u, $w]): ?><a class="mx-row" href="<?= h($u) ?>" data-sm-row data-icon="i-<?= h($ic) ?>" data-words="<?= h($w) ?>"><span class="mx-li"><i class="ic i-<?= h($ic) ?>" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($l) ?></b><small><?= h($s) ?></small></span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></a>
<?php endforeach; ?>
<a class="mx-row" href="<?= h(sl_route('AccountSecurity')) ?>"><span class="mx-li"><i class="ic i-lock" aria-hidden="true"></i></span><span class="mx-rm"><b>My account security</b><small>Password, fingerprint and devices</small></span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></a>
<a class="mx-row" href="index.php?view=web"><span class="mx-li"><i class="ic i-monitor" aria-hidden="true"></i></span><span class="mx-rm"><b>View the full website</b><small>The computer layout, on this phone</small></span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></a>
<a class="mx-row bad" href="logout.php"><span class="mx-li"><i class="ic i-logout" aria-hidden="true"></i></span><span class="mx-rm"><b>Sign out</b><small><?= h($me['name']) ?></small></span></a>
</section>
</div>
</main>
