<?php
/**
 * M-Menu: every page this person may open. Your name and role, search as you type, pinned pages, then the menu itself with live counts and the pages opened last.
 * Personal settings are in your profile (Workspace.php).
 */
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
require_once CDP_ROOT . '/helpers/sl_phone_tools.php';
foreach (sl_phoneTools($user) as [$g0, $k, $l, $ic, $u]) $extra[$g0][] = ['id' => $k, 'label' => $l, 'icon' => 'i-' . $ic, 'href' => $u, 'c1' => '', 'c2' => '', 'children' => []];
$extra = array_map(fn($g0, $its) => ['label' => $g0, 'items' => $its], array_keys($extra ?? []), $extra ?? []);
$role = sl_roleHomeCatalog()[sl_roleHomeDetect($user, $user->cdp_getUserData())['key']]['label'] ?? '';
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-desk.css')) ?>">
<?= sl_phoneMeTop($role, sl_phoneIcon('search', 'Smart search', sl_route('LockerSearch')) . sl_phoneIcon('bell', 'Notifications', sl_route('Notifications'), $d['unread'])) ?>
<main class="mx-body" data-sm-me="<?= (int) $user->uid ?>">
<div class="mx-srch v2-find"><label><i class="ic i-search" aria-hidden="true"></i><input type="search" data-sm-q aria-label="Search any page or setting" placeholder="Search any page or setting" autocomplete="off" enterkeyhint="search"></label></div>
<div class="v2-res" data-sm-found hidden><p class="mx-note" role="status" data-sm-count></p><section class="mx-card mx-list" data-sm-list></section>
<section class="mx-card v2-empty" data-sm-none hidden><i class="ic i-search" aria-hidden="true"></i><b>Nothing matches that</b><p>Try another word: locker, collection, hand-out and pickup all find the same tools.</p><button type="button" class="mx-btn sec" data-sm-clear>Clear search</button></section></div>
<div class="v2-rest" data-sm-rest>
<div class="mx-sec"><h2>Pinned</h2><small class="v2-dim" data-sm-pintxt>Suggested for you</small></div>
<section class="mx-act c4 v2-pins" data-sm-pins data-start="<?= h(json_encode($start)) ?>"></section>
<?= sl_deskGroups(array_merge(array_slice($extra, 0, 1), $d['groups'], array_slice($extra, 1))) ?>
<div class="v2-rest" data-sm-rec hidden><div class="mx-sec"><h2>Recent</h2></div><section class="mx-card mx-list" data-sm-recent></section></div>
</div>
<?php /* personal settings live in your profile; the search box above still finds them */ ?>
<div hidden><?php foreach (sl_phoneProfileTools() as [$l, , $ic, $u, $w]): ?><a href="<?= h($u) ?>" data-sm-row data-icon="i-<?= h($ic) ?>" data-words="<?= h($w) ?>"><span class="mx-rm"><b><?= h($l) ?></b></span></a><?php endforeach; ?></div>
</main>
