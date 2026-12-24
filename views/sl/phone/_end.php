<?php
/** Phone frame, bottom: wraps the template in .mx with its classes, adds the tab bar, the install prompt and scripts. */
$slPhoneBody = ob_get_clean();
// A running promo for customers: a strip at the top of the pages about prices and booking (views/sl/inc/promo.php). The home screen prints its own small row.
if (in_array(strtok((string) ($slPhoneView ?? ''), '.'), ['QuoteCalculator', 'NewShipment', 'MyOffers'], true) && function_exists('sl_userIs') && sl_userIs('client') && !sl_isPane()) {
    require_once CDP_ROOT . '/views/sl/inc/promo.php';
    ob_start();
    sl_promoRibbon();
    $slPromo = ob_get_clean();
    if ($slPromo !== '') {
        $slPromo = '<div class="pr-mx">' . $slPromo . '</div>';
        $slPhoneBody = preg_match('/<main\b[^>]*\bmx-body\b[^>]*>/', $slPhoneBody) ? preg_replace('/(<main\b[^>]*\bmx-body\b[^>]*>)/', '$1' . str_replace(['\\', '$'], ['\\\\', '\\$'], $slPromo), $slPhoneBody, 1) : $slPromo . $slPhoneBody;
    }
}
$slNav = $slPhone['nav'] !== '' ? $slPhone['nav'] : sl_phoneTabSetFor();
if ($slNav === 'staff') $slNav = sl_phoneTabSetFor(); // administrators keep the management bar on staff screens
$slCls = trim('mx ' . $slPhone['cls'] . ($slNav === 'dev' ? ' dk' : '') . ($slNav === 'rider' && strpos($slPhone['cls'], 'rs-r') === false ? ' rs-r' : ''));
?>
<?php
// AI on the phone screens, as on the web pages: staff with AI access get "Ask Mr. GEE" about the screen they are on
// (views/sl/inc/ai_page.php); customers get Mr. GEE, the customer care chat (views/sl/inc/king_chat.php), except on
// the home screen (its own chat button and help prompt) and the Help page (its own chat).
$slSignedIn = !empty($_SESSION['userid']);
$slIsClient = $slSignedIn && function_exists('sl_userIs') && sl_userIs('client');
$slPhoneAi = $slSignedIn && !sl_isPane() && !$slIsClient && !sl_userIs('driver') && $slNav !== 'none' && ($slPhoneBoard ?? '') !== 'StaffAI'
    && function_exists('sl_navAllowed') && sl_navAllowed('ai:use', []);
$slPhoneKing = false;
if ($slIsClient && !sl_isPane() && $slNav !== 'none' && sl_self() !== 'support.php' && ($slPhoneView ?? '') !== 'ClientDashboard') {
    require_once CDP_ROOT . '/helpers/support.php';
    $slPhoneKing = function_exists('cdp_csIsCustomer') && cdp_csIsCustomer($user);
}
?>
<?php
// "Offline" strip: shown by dataJs/sl/phone/v2.js only while the phone has no connection.
$slNet = $slSignedIn ? '<div class="v2-net" role="status"><i class="ic ic-sm i-cloud" aria-hidden="true"></i><a href="sync.php">No connection. Showing what was last loaded</a><button type="button" data-v2-retry><b>Try again</b></button></div>' : '';
if ($slNet !== '') $slPhoneBody = preg_replace('/(<main\b)/', str_replace(['\\', '$'], ['\\\\', '\\$'], $slNet) . '$1', $slPhoneBody, 1);
// viewing the app as another person: always say so, with the way back
$slAs = !empty($_SESSION['imp_original_username']) && !sl_isPane() ? '<div class="mx-ban warn v2-as" role="status"><i class="ic ic-sm i-eye" aria-hidden="true"></i><span>Viewing as <b>' . h(sl_phoneMe()['name']) . '</b></span><a href="view_as.php?stop=1">Exit</a></div>' : '';
$slMoreAi = $slPhoneAi && isset($GLOBALS['slPhoneMore']);
$slPane = sl_isPane();
if ($slTab && $slNav === 'none' && $slSignedIn && !preg_match('/\.public$|^(PublicTracking|Survey|NewsletterUnsubscribe|LinkGone|Terms)$/', (string) ($slPhoneView ?? ''))) $slNav = sl_phoneTabSetFor(); // a tablet has room for the rail on every page: Menu and the profile stay in view
$slBar = $slNav === 'none' || $slPane ? '' : ($slTab ? sl_tabletRail($slNav, (string) $slPhone['tab'], $slPhoneAi) : sl_phoneNav($slNav, (string) $slPhone['tab']));
if ($slTab) $slCls .= $slPane ? ' tpane' : ' tb' . (!empty($GLOBALS['slTabletScreen']) ? ' tn' : ' tf') . ($slBar === '' ? ' solo' : '');
?>
<div class="<?= h($slCls) ?>" id="sl-app"<?= $slNav === 'dev' ? ' data-force-dark' : '' ?>><script>(function(e,d){try{if(d.classList.contains('sl-dark'))e.classList.add('dk');var g=function(k){return localStorage.getItem('sl-pf-'+k)},t=g('ts');if(/^(130|160|200)$/.test(t||''))e.className+=' tsx ts'+t;if(g('mo')==='off')e.classList.add('mo-off');if(g('gl')==='on')e.classList.add('glare')}catch(x){}<?= $slTab && !$slPane ? "var w=innerWidth;e.classList.add(w>=1024?'ls':'pt');if(w>=1024&&w<1340)e.classList.add('md');if(w<760)e.classList.add('sm');" : '' ?>})(document.getElementById('sl-app'),document.documentElement)</script><?= $slTab && !$slPane ? $slBar . '<div class="tm">' . $slAs . $slPhoneBody . '</div>' : $slAs . $slPhoneBody . $slBar ?><?= sl_phoneSheetsHtml($slMoreAi) ?></div>
<?php if (!sl_isPane()) include CDP_ROOT . '/views/sl/inc/app_install.php'; ?>
<?php
if ($slPhoneAi || $slPhoneKing): ?><link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-ai.css')) ?>"><?php endif;
if ($slPhoneAi):
    $slPage['board'] = $slPhoneBoard;
    $slFirst = sl_phoneMe()['first'];
    $slIsClient = false;
    include CDP_ROOT . '/views/sl/inc/ai_page.php'; ?>
<?php if (!$slMoreAi): ?><button type="button" class="mx-ai-fab" data-sl-ai aria-label="Ask <?= h(cdp_kingName()) ?> about this screen" title="Ask <?= h(cdp_kingName()) ?> about this screen"><i class="ic i-ai" aria-hidden="true"></i></button><?php endif; ?>
<?php endif;
if ($slPhoneKing) { $kcMode = 'dock'; include CDP_ROOT . '/views/sl/inc/king_chat.php'; }
?>
<div id="sl-toast" class="sl-toast" role="status" aria-live="polite" hidden></div>
<?php if (!empty($GLOBALS['slProtected'])): ?><script src="<?= h(cdp_asset('dataJs/sl/protected_lock.js')) ?>"></script><?php endif; ?>
<script src="<?= h(cdp_asset('assets/swiftlane/swiftlane.js')) ?>"></script>
<script src="<?= h(cdp_asset('dataJs/sl/mx.js')) ?>"></script>
<script src="<?= h(cdp_asset('dataJs/sl/phone/v2.js')) ?>"></script>
<?php if ($slTab): ?><script src="<?= h(cdp_asset('dataJs/sl/tablet/tablet.js')) ?>"></script>
<?php endif; ?>
<?php if (!empty($slPhoneAi)): ?><script src="<?= h(cdp_asset('dataJs/sl/ai_page.js')) ?>"></script><?php endif; ?>
<?php foreach (array_unique(array_merge(!empty($slPhoneGeneric) ? (array) ($slPage['scripts'] ?? []) : [] /* the web page shown in the app frame needs its own scripts */, (array) ($slPage['phoneScripts'] ?? []), (array) $slPhone['scripts'], !empty($GLOBALS['slPhoneSquares']) ? ['dataJs/sl/phone/charts.js'] : [])) as $slJs): ?>
<script src="<?= h(cdp_asset($slJs)) ?>"></script>
<?php endforeach; ?>
<?php include CDP_ROOT . '/views/sl/inc/voice.php'; /* voice for Mr. GEE's chats */ ?>
<?php include CDP_ROOT . '/views/sl/inc/hm_tracker.php'; /* activity monitor (helpers/heatmap.php) */ ?>
</body>
</html>
