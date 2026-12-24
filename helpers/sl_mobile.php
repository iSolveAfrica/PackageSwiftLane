<?php
/** Shared mobile navigation. Width/pointer media queries select the layout, not user-agent strings. */
require_once __DIR__ . '/sl_view.php';
require_once __DIR__ . '/finance_switch.php';
function sl_mobileRole(): string
{
    if (empty($_SESSION['userid'])) return '';
    return sl_userIs('client') ? 'customer' : (sl_userIs('driver') ? 'rider' : '');
}
/**
 * The role the phone shell is laid out for: customer and rider keep their
 * installed-app identity; signed-in staff get the same shell ('staff') so the
 * bottom tab bar and app spacing apply to them too. The PWA keeps using
 * sl_mobileRole(), which stays '' for staff.
 */
function sl_bodyRole(): string
{
    $role = sl_mobileRole();
    if ($role !== '') return $role;
    return empty($_SESSION['userid']) ? '' : 'staff';
}
/**
 * A signed-in phone goes to its own app before the website page is built, instead of after it has loaded.
 * Only when assets/swiftlane/pwa/app.js found out on this phone that the app addresses work here: it then leaves
 * the cookie sl_approute (one day, so a host that stops serving them is noticed).
 */
function sl_appRoute(): void
{
    if (defined('SL_PWA_ROLE') || empty($_COOKIE['sl_approute']) || PHP_SAPI === 'cli' || headers_sent()) return;
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET' || ($_SERVER['HTTP_SEC_FETCH_DEST'] ?? '') !== 'document') return; // not frames, not fetch()
    $role = sl_bodyRole();
    if ($role === '' || $_COOKIE['sl_approute'] !== $role) return;
    require_once __DIR__ . '/sl_device.php';
    if (!sl_isPhone() || sl_device()['form'] !== 'phone') return; // sl_isPhone(): not when this person chose the web page
    require_once __DIR__ . '/pwa.php';
    $path = (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH);
    $page = str_starts_with($path, sl_pwa_root()) ? substr($path, strlen(sl_pwa_root())) : '-';
    if ($page === '') $page = 'index.php';
    if (!preg_match('/^[a-z0-9_-]+\.php$/i', $page) || preg_match('/^(print_|download|login|logout|auth-otp|sign-up|forgot|payment_return|send_email)|(_print|_excel|_export)\.php$|label/i', $page)) return;
    if (array_intersect(['export', 'format', 'fmt', 'download', 'pdf'], array_keys($_GET))) return; // files
    if ($role === 'rider' && $page === 'index.php') $page = 'driver_app.php';
    $q = (string) ($_SERVER['QUERY_STRING'] ?? '');
    header('Cache-Control: private, no-store');
    header('Location: ' . sl_pwa_scope($role) . 'app.php/' . $page . ($q !== '' ? '?' . $q : ''), true, 302);
    exit;
}
function sl_mobileLinks($user): array
{
    // Rider app (design: M-RHome tab bar): Home, Jobs, Scan raised in the middle, Earnings, Account.
    if (sl_mobileRole() === 'rider') return [
        ['Home', 'grid', sl_route('RiderHome')],
        ['Jobs', 'box', sl_route('RiderQueue')],
        ['Scan', 'scan', sl_route('RiderScan')],
        ['Earnings', 'dollar', sl_route('RiderEarnings')],
        ['Account', 'user', sl_route('RiderAccount')],
    ];
    if (sl_mobileRole() !== 'customer') {
        if (sl_bodyRole() !== 'staff') return [];
        // Staff on a phone: the artifact's tab bar (Home, Shipments, Inbox, Assistant, Panels).
        // The web pages keep this bar for narrow windows and tablets; the phone app has its own (sl_phoneTabs()).
        require_once __DIR__ . '/sl_nav.php';
        $can = fn($p) => isset($user) && $user->cdp_hasPermission($p);
        $nav = fn($k) => function_exists('sl_navAllowed') && sl_navAllowed($k, []);
        return [
            ['Home', 'grid', sl_route('Main')],
            $can('view_shipment_list') ? ['Shipments', 'plane', sl_route('AirShipments')] : ['Search', 'search', sl_route('LockerSearch')],
            $nav('cs:agent') ? ['Inbox', 'ticket', sl_route('CsInbox')] : ($nav('ops:staff') ? ['Inbox', 'message', sl_route('CommsInbox')] : ['Alerts', 'bell', sl_route('Notifications')]),
            $nav('ai:use') ? ['Assistant', 'spark', sl_route('StaffAI')] : ['Scan', 'scan', $can(['package_intake', 'add_package']) ? sl_route('PackageIntake') : sl_route('LockerSearch')],
            ['Panels', 'layers', sl_route('ControlPanels')],
        ];
    }
    // Customer app (design: M-CHome tab bar): Home, Parcels, Track raised in the middle, Bills (or Support when
    // finance is off), then the full menu, which also holds the account, pickup codes and settings.
    $fourth = cdp_financeEnabled() && $user && $user->cdp_hasPermission('view_my_bills') ? ['Bills', 'receipt', sl_route('MyBills')] : ['Support', 'message', 'support.php'];
    return [['Home', 'grid', sl_route('Main')], ['Parcels', 'box', sl_route('MyParcels')], ['Track', 'route', sl_route('LiveTracking')], $fourth, ['Menu', 'more', '#menu']];
}

/**
 * Pages that keep a tab lit although they are not the tab's own page (the screens one level below it),
 * per role: tab label => controllers.
 */
function sl_mobileTabFamily(): array
{
    $role = sl_bodyRole();
    if ($role === 'rider') return [
        'Jobs' => ['rider_jobs.php', 'rider_tasks.php', 'rider_offer.php', 'rider_route.php', 'rider_nav.php', 'rider_done.php', 'delivery_job.php'],
        'Scan' => ['rider_scan.php'],
        'Earnings' => ['rider_earnings.php', 'rider_wallet.php', 'rider_quests.php', 'rider_shifts.php'],
        'Account' => ['rider_account.php', 'rider_vehicle.php', 'rider_ratings.php', 'rider_safety.php', 'rider_chat.php', 'account_security.php', 'notifications_list.php'],
    ];
    if ($role === 'customer') return [
        'Parcels' => ['delivery_request.php', 'delivery_done.php', 'delivery_pricing.php', 'my_parcels.php', 'my_print.php', 'courier_view.php', 'customer_packages_view.php', 'courier_shipment_tracking.php', 'customer_package_tracking.php'],
        'Track' => ['live_tracking.php', 'track.php', 'tracking.php'],
        'Bills' => ['my_bills.php', 'pay_checkout.php', 'payment_return.php'],
        'Menu' => ['customer_menu.php', 'my_account.php', 'customers_profile_edit.php', 'account_security.php', 'passkeys.php', 'my_payments.php', 'close_account.php', 'customer_workspace.php', 'notice_board.php', 'file_sharing.php'],
    ];
    return [
        'Shipments' => ['courier_list.php', 'courier_view.php', 'courier_edit.php', 'courier_add.php', 'courier_shipment_tracking.php'],
        'Inbox' => ['support_inbox.php', 'support_ticket.php', 'comms_inbox.php'],
        'Panels' => ['control_panels.php', 'menu.php'],
    ];
}
