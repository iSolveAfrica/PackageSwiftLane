<?php
/**
 * Shared by the personal phone screens every role has: comfort.php, appearance.php, sync.php, sessions.php,
 * switch_workspace.php and link_gone.php. Where "back" goes, the More sheet, and the role in one word.
 */
require_once CDP_ROOT . '/helpers/sl_view.php';
require_once CDP_ROOT . '/helpers/sl_device.php';

/** customer | rider | staff | public */
function sl_ppRole(): string
{
    if (empty($_SESSION['userid'])) return 'public';
    return sl_userIs('client') ? 'customer' : (sl_userIs('driver') ? 'rider' : 'staff');
}

/** The settings or menu screen of the signed-in person. */
function sl_ppHome(): string
{
    return ['customer' => 'customer_menu.php', 'rider' => sl_route('RiderAccount'), 'staff' => 'menu.php', 'public' => 'login.php'][sl_ppRole()];
}

/** Rows of the More sheet: the other personal screens. $skip: the script the person is on. */
function sl_ppMore(string $skip = ''): array
{
    $rows = [
        ['icon' => 'home', 'label' => 'Home', 'href' => sl_route('Main')],
        ['icon' => 'eye', 'label' => 'Reading and comfort', 'href' => 'comfort.php'],
        ['icon' => 'sun', 'label' => 'Appearance', 'href' => 'appearance.php'],
        ['icon' => 'cloud', 'label' => 'Offline and sync', 'href' => 'sync.php'],
        ['icon' => 'phone', 'label' => 'Signed-in devices', 'href' => 'sessions.php'],
        ['icon' => 'menu', 'label' => 'Everything', 'href' => sl_ppHome()],
    ];
    return array_values(array_filter($rows, fn($r) => $r['href'] !== $skip));
}

/** Computers and tablets have no such screen: send them to the closest web page. Call it after the permission checks. */
function sl_ppPhoneOnly(string $web): void
{
    if (sl_isPhone()) return;
    header('Location: ' . $web);
    exit;
}

/**
 * Where a return address leads, in words: [icon, name]. Only the name of the screen, never a parcel, bill or ticket
 * number: the person has not proved yet that they may see it. [] = the home screen.
 */
function sl_ppPlace(string $next): array
{
    $file = basename((string) strtok($next, '?#'), '.php');
    if ($file === '' || in_array($file, ['index', 'login', 'logout', 'driver_app'], true)) return [];
    $known = ['courier_view' => ['plane', 'A shipment'], 'customer_packages_view' => ['ship', 'A sea package'], 'support_ticket' => ['message', 'A support ticket'], 'support' => ['help', 'Help'],
        'courier_list' => ['plane', 'Air shipments'], 'customer_packages_list' => ['ship', 'Sea packages'], 'my_parcels' => ['box', 'My parcels'], 'notifications' => ['bell', 'Notifications'], 'my_queue' => ['layers', 'Your queue'],
        'sessions' => ['phone', 'Signed-in devices'], 'rider_jobs' => ['box', 'My jobs'], 'rider_route' => ['route', 'My route']];
    if (isset($known[$file])) return $known[$file];
    foreach ([[sl_route('MyBills'), 'receipt', 'My bills'], [sl_route('Notifications'), 'bell', 'Notifications'], [sl_route('MyParcels'), 'box', 'My parcels'], [sl_route('CustomerWorkspace'), 'user', 'Account details']] as [$r, $i, $t]) {
        if (basename((string) strtok($r, '?#'), '.php') === $file) return [$i, $t];
    }
    return ['reply', 'The page you were on'];
}
