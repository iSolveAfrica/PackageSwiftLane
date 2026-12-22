<?php
/**
 * Customer screens, first half: the "..." button with the usual rows, and this group's stylesheet.
 * Usage: require_once __DIR__ . '/_ca_more.php';  then  sl_phoneTop($title, '', ['back' => ...], sl_caMore([...own rows]));
 */
require_once CDP_ROOT . '/helpers/sl_phone_tools.php';
if (!function_exists('sl_caMore')) {
    /** $own: rows for this screen only, shown first (see sl_phoneSheetRow()). $share: text sent with the page link; null = no Share row. */
    function sl_caMore(array $own = [], ?string $share = null): string
    {
        $rows = array_merge($own, [
            ['icon' => 'home', 'label' => 'Home', 'href' => sl_route('Main')],
            ['icon' => 'search', 'label' => 'Track a parcel', 'href' => sl_route(sl_userIs('driver') ? 'PublicTracking' : 'LiveTracking')],
            ['icon' => 'bell', 'label' => 'Notifications', 'href' => sl_route('MyNotifications')],
            ['icon' => 'ai', 'label' => 'Ask ' . (function_exists('cdp_kingName') ? cdp_kingName() : 'Mr. GEE'), 'sub' => 'Help and support', 'href' => sl_phoneHelpUrl()],
            ['icon' => 'more', 'label' => 'Everything', 'href' => sl_phoneMenuUrl()],
        ]);
        if ($share !== null) {
            $rows[] = ['icon' => 'send', 'label' => 'Share', 'attrs' => 'data-mx-share="' . h((string) ($_SERVER['REQUEST_URI'] ?? '')) . '" data-text="' . h($share) . '" data-sheet-close'];
        }
        return sl_phoneMore($rows);
    }

    /** The number behind a printed amount, whatever separators the settings use ("$1.263" can be 1263). */
    function sl_caNum($money): float
    {
        global $core;
        $dec = (string) ($core->dec_point ?? '.');
        $s = preg_replace('/[^0-9' . preg_quote($dec, '/') . '-]/', '', str_replace((string) ($core->thousands_sep ?? ','), '', (string) $money));
        return (float) str_replace($dec !== '' ? $dec : '.', '.', $s);
    }

    function sl_caCss(): string
    {
        return '<link rel="stylesheet" href="' . h(cdp_asset('assets/swiftlane/pwa/phone-ca.css')) . '">';
    }

    /** A row that opens another screen, for the lists at the foot of a page. */
    function sl_caLink(string $icon, string $title, string $sub, string $href, string $cls = ''): string
    {
        return '<a class="mx-row' . ($cls !== '' ? ' ' . h($cls) : '') . '" href="' . h($href) . '"><span class="mx-li"><i class="ic i-' . h($icon) . '" aria-hidden="true"></i></span><span class="mx-rm"><b>' . h($title) . '</b><small>' . h($sub) . '</small></span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></a>';
    }
}
