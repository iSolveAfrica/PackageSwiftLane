<?php
/**
 * The customer screens' "More" sheet (version 2 of the design): Home, Track a parcel, Notifications, Help and support
 * (or Mr. GEE on the screens where the design names him), Everything, Share. Dark mode is added by sl_phoneMore().
 * Usage in the app bar: sl_custMore('text to share'[, rows of this screen first][, true for "Ask Mr. GEE"]).
 */
require_once CDP_ROOT . '/helpers/sl_phone_tools.php';
if (!function_exists('sl_custMore')) {
    function sl_custMore(string $share = '', array $own = [], bool $gee = false): string
    {
        return sl_phoneMore(array_merge($own, [
            ['icon' => 'home', 'label' => 'Home', 'href' => sl_route('Main')],
            ['icon' => 'route', 'label' => 'Track a parcel', 'href' => sl_route(sl_userIs('driver') ? 'PublicTracking' : 'LiveTracking')],
            ['icon' => 'bell', 'label' => 'Notifications', 'href' => sl_route('MyNotifications')],
            $gee ? ['icon' => 'ai', 'label' => 'Ask ' . (function_exists('cdp_kingName') ? cdp_kingName() : 'Mr. GEE'), 'sub' => 'Customer care chat', 'href' => sl_phoneHelpUrl()]
                 : ['icon' => 'help', 'label' => 'Help and support', 'href' => sl_phoneHelpUrl()],
            ['icon' => 'menu', 'label' => 'Everything', 'href' => sl_phoneMenuUrl()],
            ['icon' => 'send', 'label' => 'Share', 'attrs' => 'data-sheet-close data-mx-share="' . h((string) ($_SERVER['REQUEST_URI'] ?? '')) . '" data-text="' . h($share) . '"'],
        ]));
    }
}
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-cust-b.css')) ?>">
