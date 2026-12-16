<?php
/**
 * Any page that has no phone screen of its own (views/sl/phone/<View>.php), on a phone: the web page's content
 * inside the phone app frame, so every screen feels like the app: the app bar (back, title, search), the
 * artifact's tab bar, Ask Mr. GEE / Mr. GEE chat (views/sl/phone/_end.php), and phone-friendly spacing
 * (assets/swiftlane/pwa/phone-web.css). The page's own stylesheet still loads ($slPage['board'] is kept).
 * Chosen in helpers/sl_view.php sl_render(); computers and tablets never see it.
 */
require CDP_ROOT . '/views/sl/inc/shell_vars.php';   // the variables web views read ($slPic, $slIsClient, $slFirst ...)
$slPhoneTitle = (string) ($slPage['title'] ?? '');
$slRef = (string) ($_SERVER['HTTP_REFERER'] ?? '');
$slRefHost = parse_url($slRef, PHP_URL_HOST);
$slBack = ($slRef !== '' && $slRefHost === ($_SERVER['HTTP_HOST'] ?? '') && parse_url($slRef, PHP_URL_PATH) !== parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH))
    ? $slRef : (sl_phoneNavFor() === 'staff' ? 'menu.php' : sl_route('Main'));
$slSearch = !empty($slIsClient) ? sl_phoneIcon('route', 'Track a parcel', sl_route('LiveTracking')) : sl_phoneIcon('search', 'Search', sl_route('LockerSearch'));
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-web.css')) ?>">
<?= sl_phoneTop($slPhoneTitle, (string) ($slPage['lede'] ?? ''), ['back' => $slBack], $slSearch) ?>
<main class="mx-body mx-web">
<div class="<?= h($slTheme) ?> mx-web-app" data-page="<?= h($slPage['id'] ?? '') ?>"><div class="sl-main" id="sl-main"><div class="sl-wrap">
<?php include $viewFile; ?>
</div></div></div>
</main>
