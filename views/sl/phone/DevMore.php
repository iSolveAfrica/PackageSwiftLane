<?php
/** M-DevMore: the Menu of the developer bar. Every developer page this person may open (sl_phdMoreData), with the staff menu's search, pins and recent pages (dataJs/sl/phone/staff_menu.js), kept on this phone. */
require_once CDP_ROOT . '/views/sl/data/dev_phone.php';
$slPhone['nav'] = 'dev';
$slPhone['tab'] = 'Menu';
$slPhone['scripts'][] = 'dataJs/sl/phone/staff_menu.js';
$by = [];
foreach ($d['groups'] as $rows) foreach ($rows as $r) $by[$r['k']] = $r;
$start = [];
foreach (['shield', 'mirror', 'release', 'performance', 'overview', 'logs', 'deployments', 'activity'] as $k) if (isset($by[$k]) && count($start) < 4) $start[] = $by[$k]['href'];
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-nd-dev.css')) ?>">
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-dev-more.css')) ?>">
<?= sl_phoneTop('Developer tools', '', ['back' => isset($by['overview']) ? sl_route('DevOverview') : sl_route('Main')], sl_phDevMore('Open the Shield')) ?>
<main class="mx-body ndp" data-sm-me="dev-<?= (int) $d['uid'] ?>">
<div class="mx-srch v2-find"><label><i class="ic i-search" aria-hidden="true"></i><input type="search" data-sm-q aria-label="Search developer pages" placeholder="Search developer pages" autocomplete="off" enterkeyhint="search"></label></div>
<div class="v2-res" data-sm-found hidden><p class="mx-note" role="status" data-sm-count></p><section class="mx-card mx-list" data-sm-list></section>
<section class="mx-card v2-empty" data-sm-none hidden><i class="ic i-search" aria-hidden="true"></i><b>Nothing matches that</b><p>Try another word, such as backup, errors or certificate.</p><button type="button" class="mx-btn sec" data-sm-clear>Clear search</button></section></div>
<div class="v2-rest" data-sm-rest>
<div class="mx-sec"><h2>Pinned</h2><small class="v2-dim" data-sm-pintxt>Suggested for you</small></div>
<section class="mx-act c4 v2-pins" data-sm-pins data-start="<?= h(json_encode($start)) ?>"></section>
<div class="v2-rest" data-sm-rec hidden><div class="mx-sec"><h2>Recent</h2></div><section class="mx-card mx-list" data-sm-recent></section></div>
<?php foreach ($d['groups'] as $g => $rows): ?>
<?= sl_mxSec($g) ?>
<section class="mx-card mx-list" data-sm-group="<?= h($g) ?>">
<?php foreach ($rows as $r): ?><a class="mx-row" href="<?= h($r['href']) ?>" data-sm-row data-icon="i-<?= h($r['icon']) ?>" data-words="<?= h($r['w']) ?>"><span class="mx-li"><i class="ic i-<?= h($r['icon']) ?>" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($r['t']) ?></b><small><?= h($r['s']) ?></small></span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></a><?php endforeach; ?>
</section>
<?php endforeach; ?>
<section class="mx-card mx-list"><a class="mx-row" href="<?= h(sl_route('Main')) ?>"><span class="mx-li"><i class="ic i-logout" aria-hidden="true"></i></span><span class="mx-rm"><b>Leave developer mode</b><small>Back to the staff app</small></span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></a></section>
</div>
</main>
