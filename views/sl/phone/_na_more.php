<?php
/** The "More" bottom sheet (#more) of the Notifications & Messages phone screens: shortcuts to the app's main places. */
$naRoutes = sl_routes();
$naMore = [['Home', 'grid', sl_route('Main')], ['Notifications', 'bell', sl_route('MyNotifications')]];
if (isset($naRoutes['StaffAI']) && function_exists('sl_navAllowed') && sl_navAllowed('ai:use', [])) $naMore[] = ['Ask ' . (function_exists('cdp_kingName') ? cdp_kingName() : 'Mr. GEE'), 'ai', sl_route('StaffAI')];
$naMore[] = ['Full menu', 'more', 'menu.php'];
$naMore[] = ['Open the full page', 'ext', sl_url(['view' => 'web'])];
?>
<section class="mx-card mx-sheet na-sheet" id="more"><div class="mx-grab" aria-hidden="true"></div><b class="mx-sht">More</b>
<?php foreach ($naMore as [$l, $ic, $href]): ?><a class="mx-row" href="<?= h($href) ?>"><span class="mx-li"><i class="ic i-<?= h($ic) ?>" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($l) ?></b></span></a><?php endforeach; ?>
<button type="button" class="mx-row" style="width:100%;border:0;background:transparent;font:inherit;text-align:left;cursor:pointer" aria-label="Share this screen" onclick="if(navigator.share){navigator.share({title:document.title,url:location.href}).catch(function(){});}else if(navigator.clipboard){navigator.clipboard.writeText(location.href);if(window.SL&&SL.toast)SL.toast('Link copied');}"><span class="mx-li"><i class="ic i-send" aria-hidden="true"></i></span><span class="mx-rm"><b>Share</b></span></button>
</section>
