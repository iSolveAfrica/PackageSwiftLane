<?php
/**
 * Phone app screens (design canvas "Swift Lane UI Redesign", Page 2, the M-* artboards).
 *
 * On a phone (helpers/sl_device.php sl_isPhone()) sl_render('X', ...) renders views/sl/phone/X.php inside the
 * design's own frame (<div class="mx">: app bar, scrolling body, tab bar) instead of the web page
 * views/sl/pages/X.php. Both get the same $d from the controller, so the phone screen shows the same data.
 * Computers and tablets never see these files.
 *
 * A phone template prints, in this order (exactly the design's markup, filled with real data):
 *   <header class="mx-top">…</header>           or sl_phoneTop(...)  (none on sign-in screens)
 *   <main class="mx-body">…</main>
 *   <div class="mx-foot">…</div>                  optional sticky actions
 * and may set, before or while printing:
 *   $slPhone['nav']   'staff' | 'admin' | 'dev' | 'rider' | 'customer' | 'none'   (default: by role)
 *   $slPhone['tab']   label of the lit tab, e.g. 'Shipments' (default: matched from the URL)
 *   $slPhone['cls']   extra classes on .mx, e.g. 'dk' (developer), 'mx-bare' (sign-in), 'rs-r' (rider)
 *   $slPhone['scripts'] extra scripts
 */
require_once __DIR__ . '/sl_device.php';
require_once __DIR__ . '/sl_routes.php';

/** Phone template file for a view, or '' when the view has none (the web page is shown then). */
function sl_phoneView(string $view): string
{
    if (!function_exists('sl_isPhone') || !sl_isPhone()) {
        return '';
    }
    // A view that serves different design screens per role has <View>.<role>.php (customer | rider | staff).
    $role = sl_phoneNavFor();
    $role = $role === 'none' ? 'public' : $role;
    foreach ([$view . '.' . $role, $view] as $name) {
        $file = CDP_ROOT . '/views/sl/phone/' . $name . '.php';
        if (is_file($file)) {
            return $file;
        }
    }
    return '';
}

/**
 * Tab bars of the design (version 2). Each tab: [label, icon, url, kind]; kind: '' | 'mid' (the raised red button) | 'menu'.
 * Four places and Menu for every app. Permission-aware: a tab the person may not open is replaced by one they may.
 */
function sl_phoneTabs(string $set): array
{
    global $user;
    $can = fn($p) => isset($user) && $user->cdp_hasPermission($p);
    switch ($set) {
        case 'rider':
            return [['Today', 'home', sl_route('RiderHome'), ''], ['Jobs', 'box', sl_route('RiderQueue'), ''], ['Route', 'route', sl_route('RiderMap'), 'mid'], ['Proof', 'image', 'rider_proof.php', ''], ['Menu', 'menu', sl_route('RiderAccount'), 'menu']];
        case 'customer':
            $fin = function_exists('cdp_financeEnabled') && cdp_financeEnabled() && $can('view_my_bills');
            return [['Home', 'home', sl_route('Main'), ''], ['Parcels', 'box', sl_route('MyParcels'), ''], ['Track', 'route', sl_route('LiveTracking'), 'mid'], $fin ? ['Bills', 'receipt', sl_route('MyBills'), ''] : ['Help', 'help', 'support.php', ''], ['Menu', 'menu', 'customer_menu.php', 'menu']];
        case 'dev':
            return [['Health', 'activity', sl_route('DevOverview'), ''], ['Services', 'server', sl_route('DevServices'), ''], ['Alerts', 'alert', sl_route('DevAlerts'), 'mid'], ['Traces', 'route', sl_route('DevTraces'), ''], ['Menu', 'menu', 'dev_more.php', 'menu']];
        case 'admin': // shipments in the middle; people, support and controls are inside Management
            require_once __DIR__ . '/sl_nav.php';
            return [['Overview', 'home', sl_route('Main'), ''], ['Management', 'sliders', 'admin_controls.php', ''], ['Shipments', 'box', 'admin_operations.php', 'mid'],
                sl_navAllowed('ai:use', []) ? [cdp_kingName(), 'ai', sl_route('StaffAI'), ''] : (sl_navAllowed('cs:agent', []) ? ['Support', 'ticket', sl_route('CsInbox'), ''] : ['Alerts', 'bell', sl_route('Notifications'), '']), ['Menu', 'menu', 'menu.php', 'menu']];
        case 'staff':
            require_once __DIR__ . '/sl_nav.php';
            $nav = fn($k) => function_exists('sl_navAllowed') && sl_navAllowed($k, []);
            if (($bar = sl_phoneRoleBar()) !== []) return $bar;
            return [
                ['Home', 'home', sl_route('Main'), ''],
                ['Queue', 'layers', 'my_queue.php', ''],
                ['Scan', 'scan', 'scan.php', 'mid'],
                $nav('ops:staff') ? ['Inbox', 'message', sl_route('CommsInbox'), ''] : ($nav('cs:agent') ? ['Inbox', 'message', sl_route('CsInbox'), ''] : ['Alerts', 'bell', sl_route('Notifications'), '']),
                ['Menu', 'menu', 'menu.php', 'menu'],
            ];
    }
    return [];
}

/**
 * The bottom bar of a job role (boards M-HBranch, M-HOps, M-HWh ...): the same five places on every screen of that person.
 * A place the person may not open is replaced by one they may. [] = the general staff bar.
 */
function sl_phoneRoleBar(): array
{
    static $bar = null;
    if ($bar !== null) return $bar;
    $bar = [];
    global $user, $userData;
    if (!isset($user)) return $bar;
    require_once __DIR__ . '/sl_role_home.php';
    require_once __DIR__ . '/sl_nav.php';
    try {
        $role = (string) (sl_roleHomeDetect($user, $userData ?? null)['key'] ?? '');
        $open = []; // pages this person may open (the permission and module checks of the menu)
        foreach (sl_navResolve('') as $g) foreach ($g['items'] ?? [] as $it) foreach (array_merge([$it], $it['children'] ?? []) as $x) $open[(string) strtok((string) ($x['href'] ?? ''), '?#')] = true;
    } catch (Throwable $e) {
        return $bar;
    }
    $t = fn($label, $icon, $url, $kind = '') => isset($open[(string) strtok($url, '?#')]) ? [$label, $icon, $url, $kind] : null;
    $home = ['Home', 'home', sl_route('Main'), ''];
    $queue = ['Queue', 'layers', 'my_queue.php', ''];
    $scan = ['Scan', 'scan', 'scan.php', 'mid'];
    $menu = ['Menu', 'menu', 'menu.php', 'menu'];
    $chat = $t('Chat', 'message', sl_route('InternalChat')) ?? ['Alerts', 'bell', sl_route('Notifications'), ''];
    $bars = [
        'branch_manager' => [$queue, $t('Hand out', 'key', sl_route('HandOut'), 'mid'), $chat],
        'operations' => [$queue, $t('Tower', 'gauge', 'courier_list.php?panel=tower', 'mid'), $chat],
        'warehouse' => [$t('Hand out', 'key', sl_route('HandOut')) ?? $queue, $scan, $chat],
        'dispatch' => [$queue, $t('Dispatch', 'route', sl_route('RiderDispatch'), 'mid'), $chat],
        'customer_service' => [$queue, $t('Desk', 'ticket', sl_route('CsInbox'), 'mid'), $t('WhatsApp', 'whatsapp', sl_route('CommsInbox')) ?? $chat],
        'finance' => [$queue, $t('Books', 'receipt', sl_route('Accounting'), 'mid'), $chat],
        'cashier' => [$t('Payments', 'activity', sl_route('Transactions')) ?? $queue, $t('Take pay', 'plus', sl_route('RecordPayment'), 'mid'), $t('Hand out', 'key', sl_route('HandOut')) ?? $chat],
        'hr' => [$queue, $t('Attend', 'clock', 'attendance.php', 'mid'), $chat],
        'agent' => [$t('Shipments', 'plane', sl_route('AirShipments')) ?? $queue, $scan, $chat],
    ];
    if (isset($bars[$role])) $bar = [$home, $bars[$role][0], $bars[$role][1] ?? $scan, $bars[$role][2], $menu];
    return $bar;
}

/** Default tab set for the signed-in person. */
function sl_phoneNavFor(): string
{
    if (empty($_SESSION['userid'])) return 'none';
    if (function_exists('sl_userIs') && sl_userIs('client')) return 'customer';
    if (function_exists('sl_userIs') && sl_userIs('driver')) return 'rider';
    return 'staff';
}

/** Tab bar for the signed-in person: like sl_phoneNavFor(), with administrators on the management bar. */
function sl_phoneTabSetFor(): string
{
    $set = sl_phoneNavFor();
    if ($set !== 'staff') return $set;
    return (function_exists('sl_userIs') && (sl_userIs('superadmin') || sl_userIs('admin'))) ? 'admin' : 'staff';
}

/** The design's tab bar (.mx-tab): two places, the raised middle button, one place, then Menu in its pill. */
function sl_phoneNav(string $set, string $current = ''): string
{
    $tabs = sl_phoneTabs($set);
    if (!$tabs) return '';
    // Tab names used by screens made before version 2.
    $old = ['customer' => [], 'rider' => ['Home' => 'Today', 'Earnings' => 'Menu', 'Account' => 'Menu', 'Scan' => 'Jobs'], 'dev' => ['Console' => 'Health', 'Logs' => 'Menu', 'Issues' => 'Alerts'],
        'staff' => ['Shipments' => 'Queue', 'Assistant' => 'Menu', 'Panels' => 'Menu', 'Search' => 'Scan'], 'admin' => ['Home' => 'Overview', 'Operations' => 'Shipments', 'Queue' => 'Shipments', 'Scan' => 'Shipments', 'Inbox' => 'Management', 'Panels' => 'Management', 'People' => 'Management', 'Controls' => 'Management', 'Assistant' => 'Menu', 'Alerts' => 'Overview']];
    $here = basename(strtok((string) ($_SERVER['SCRIPT_NAME'] ?? ''), '?'));
    $labels = array_column($tabs, 0);
    foreach ($tabs as $t) {
        if (basename(strtok($t[2], '?#')) === $here) { $current = $t[0]; break; }
    }
    if ($current !== '' && !in_array($current, $labels, true)) {
        $current = $old[$set][$current] ?? $current;
        if (!in_array($current, $labels, true)) $current = ['Inbox' => in_array('WhatsApp', $labels, true) ? 'WhatsApp' : '', 'Queue' => 'Shipments', 'Scan' => 'Hand out'][$current] ?? '';
    }
    $out = '<nav class="mx-tab" aria-label="Main">';
    foreach ($tabs as $t) {
        $on = $t[0] === $current;
        $ic = '<i class="ic i-' . h($t[1]) . '" aria-hidden="true"></i>';
        $cls = trim(($t[3] === 'mid' ? 'mx-mid ' : ($t[3] === 'menu' ? 'mx-menu ' : '')) . ($on ? 'on' : ''));
        $ic = $t[3] === 'mid' ? '<b>' . $ic . '</b>' : ($t[3] === 'menu' ? '<b class="mx-mc">' . $ic . '</b>' : $ic);
        $out .= '<a' . ($cls !== '' ? ' class="' . $cls . '"' : '') . ' href="' . h($t[2]) . '"' . ($on ? ' aria-current="page"' : '') . '>' . $ic . '<span>' . h($t[0]) . '</span></a>';
    }
    return $out . '</nav>';
}

/** One row of a sheet. $o: icon, label, href | attrs (trusted attributes: makes it a button), sub, bad (bool). */
function sl_phoneSheetRow(array $o): string
{
    $in = '<span class="mx-li"><i class="ic i-' . h($o['icon'] ?? 'right') . '" aria-hidden="true"></i></span><span class="mx-rm"><b>' . h($o['label'] ?? '') . '</b>' . (($o['sub'] ?? '') !== '' ? '<small>' . h($o['sub']) . '</small>' : '') . '</span>';
    $cls = 'mx-row' . (!empty($o['bad']) ? ' bad' : '');
    if (isset($o['href'])) return '<a class="' . $cls . '" href="' . h($o['href']) . '"' . (isset($o['attrs']) ? ' ' . $o['attrs'] : '') . '>' . $in . '</a>';
    return '<button type="button" class="' . $cls . '" ' . ($o['attrs'] ?? '') . '>' . $in . '</button>';
}

/**
 * A bottom sheet, printed once at the end of the frame. Open it with any button carrying data-sheet="<id>";
 * close with data-sheet-close, the dark area, Esc or the phone's Back button (dataJs/sl/phone/v2.js).
 * $html: trusted markup (rows from sl_phoneSheetRow(), or a form inside <div class="v2-shb">).
 */
function sl_phoneSheet(string $id, string $title, string $html): void
{
    $GLOBALS['slPhoneSheets'][$id] = [$title, $html];
}

/** The "..." button of the app bar with its More sheet. $rows: see sl_phoneSheetRow(). Dark mode and Mr. GEE are added for everyone. */
function sl_phoneMore(array $rows = []): string
{
    $GLOBALS['slPhoneMore'] = array_merge($GLOBALS['slPhoneMore'] ?? [], $rows);
    return '<button class="mx-ib" type="button" data-sheet="more" aria-haspopup="dialog" aria-label="More actions"><i class="ic i-more" aria-hidden="true"></i></button>';
}

/** Markup of every sheet asked for on this screen. $ai: add "Ask Mr. GEE about this screen". */
function sl_phoneSheetsHtml(bool $ai = false): string
{
    if (isset($GLOBALS['slPhoneMore'])) {
        $rows = implode('', array_map('sl_phoneSheetRow', $GLOBALS['slPhoneMore']));
        if ($ai) $rows .= sl_phoneSheetRow(['icon' => 'ai', 'label' => 'Ask ' . (function_exists('cdp_kingName') ? cdp_kingName() : 'Mr. GEE'), 'sub' => 'About this screen', 'attrs' => 'data-sl-ai data-sheet-close']);
        $rows .= '<button class="mx-row mx-thr" type="button" role="switch" aria-checked="false" data-v2-theme aria-label="Dark mode"><span class="mx-li"><i class="ic i-moon" aria-hidden="true"></i></span><span class="mx-rm"><b>Dark mode</b><small data-v2-theme-label>Off</small></span><span class="mx-sw" aria-hidden="true"></span></button>';
        $GLOBALS['slPhoneSheets']['more'] = ['More', $rows];
    }
    $sheets = $GLOBALS['slPhoneSheets'] ?? [];
    if (!$sheets) return '';
    $out = '<button type="button" class="v2-scrim" data-sheet-close aria-label="Close" tabindex="-1"></button>';
    foreach ($sheets as $id => [$title, $html]) {
        $out .= '<section class="v2-sheet" id="sheet-' . h($id) . '" role="dialog" aria-modal="true" aria-label="' . h($title) . '" tabindex="-1" inert><div class="mx-grab" aria-hidden="true"></div><div class="v2-shh"><b>' . h($title) . '</b><button type="button" class="mx-ib" data-sheet-close aria-label="Close"><i class="ic ic-sm i-x" aria-hidden="true"></i></button></div>' . $html . '</section>';
    }
    return $out;
}

/** Full-page or card state: nothing here, waiting, done, failed. $tone: '' | ok | wait | bad. $actions: [[label, href, sec?], ...]. */
function sl_phoneState(string $icon, string $title, string $text = '', array $actions = [], string $tone = ''): string
{
    $out = '<section class="v2-st"><span class="v2-ico ' . h($tone) . '"><i class="ic i-' . h($icon) . '" aria-hidden="true"></i></span><h2>' . h($title) . '</h2>' . ($text !== '' ? '<p>' . h($text) . '</p>' : '');
    if ($actions) {
        $out .= '<div class="mx-btns" style="width:100%">';
        foreach ($actions as $a) $out .= '<a class="mx-btn' . (!empty($a[2]) ? ' sec' : '') . '" href="' . h($a[1]) . '">' . h($a[0]) . '</a>';
        $out .= '</div>';
    }
    return $out . '</section>';
}

/** Journey dots (.v2-rt): $steps labels, $at = index of the current step. Done steps are gold, the current one has the red ring. */
function sl_phoneRoute(array $steps, int $at): string
{
    $n = max(1, count($steps) - 1);
    $out = '<div class="v2-rt" style="--at:' . round(max(0, min($n, $at)) / $n, 3) . '" role="img" aria-label="' . h('Step ' . ($at + 1) . ' of ' . ($n + 1) . ': ' . ($steps[$at] ?? '')) . '">';
    foreach (array_values($steps) as $i => $s) $out .= '<span class="' . ($i < $at ? 'd' : ($i === $at ? 'n' : '')) . '"><i>' . ($i < $at ? '<em class="ic i-check" aria-hidden="true"></em>' : '') . '</i>' . h($s) . '</span>';
    return $out . '</div>';
}

/** Steps of a form (.v2-stp): done, now, later. */
function sl_phoneSteps(array $steps, int $at): string
{
    $out = '<div class="v2-stp" aria-label="' . h('Step ' . ($at + 1) . ' of ' . count($steps)) . '">';
    foreach (array_values($steps) as $i => $s) $out .= '<span class="' . ($i < $at ? 'd' : ($i === $at ? 'n' : '')) . '"' . ($i === $at ? ' aria-current="step"' : '') . '>' . h($s) . '</span>';
    return $out . '</div>';
}

/** Small bars under a KPI from real values (.mx-sp); '' when there is nothing to draw. */
function sl_phoneSpark(array $values): string
{
    $values = array_map('floatval', array_values($values));
    if (count($values) < 2 || max($values) <= 0) return '';
    $top = max($values); $last = count($values) - 1; $out = '<div class="mx-sp" aria-hidden="true">';
    foreach ($values as $i => $v) $out .= '<i class="' . ($i === $last ? 'now' : '') . '" style="height:' . max(8, (int) round($v / $top * 100)) . '%"></i>';
    return $out . '</div>';
}

/**
 * App bar (.mx-top). $lead: ['back' => url] | ['avatar' => 'KA', 'href' => url, 'online' => bool] | null.
 * $actions: icon buttons from sl_phoneIcon().
 */
function sl_phoneTop(string $title, string $sub = '', ?array $lead = null, string $actions = ''): string
{
    $out = '<header class="mx-top">';
    if (isset($lead['back'])) {
        $out .= '<a class="mx-ib" href="' . h($lead['back']) . '" data-mx-back aria-label="Back"><i class="ic i-left" aria-hidden="true"></i></a>';
    } elseif (isset($lead['avatar'])) {
        $out .= '<a class="mx-av" href="' . h($lead['href'] ?? '#') . '" aria-label="My account">' . h($lead['avatar']) . (!empty($lead['online']) ? '<i aria-hidden="true"></i>' : '') . '</a>';
    }
    $out .= '<div class="mx-ttl"><h1>' . h($title) . '</h1>' . ($sub !== '' ? '<small>' . h($sub) . '</small>' : '') . '</div>';
    return $out . $actions . '</header>';
}

/** Good morning, Good afternoon or Good evening. */
function sl_phoneGreet(): string
{
    return (int) date('G') < 12 ? 'Good morning' : ((int) date('G') < 17 ? 'Good afternoon' : 'Good evening');
}

/**
 * App bar of the staff home and menu: your name, "Good morning · Super Admin", and the actions.
 * The picture and the name both open your profile (workspace.php).
 */
function sl_phoneMeTop(string $sub, string $actions = ''): string
{
    $me = sl_phoneMe();
    return '<header class="mx-top"><a class="v2-me" href="' . h(sl_route('Workspace')) . '" aria-label="' . h($me['first'] . ', my profile') . '"><span class="mx-av" aria-hidden="true">' . h($me['ini']) . '<i></i></span><span class="mx-ttl"><b class="v2-men" role="heading" aria-level="1">' . h($me['first']) . '</b><small><span data-sl-greet>' . h(sl_phoneGreet()) . '</span>' . ($sub !== '' ? ' · ' . h($sub) : '') . '</small></span></a>' . $actions . '</header>';
}

/** Icon button for the app bar; $badge > 0 shows the red count. */
function sl_phoneIcon(string $icon, string $label, string $href, int $badge = 0): string
{
    return '<a class="mx-ib" href="' . h($href) . '" aria-label="' . h($label) . ($badge > 0 ? ', ' . $badge . ' new' : '') . '"><i class="ic i-' . h($icon) . '" aria-hidden="true"></i>' . ($badge > 0 ? '<b>' . ($badge > 99 ? '99+' : $badge) . '</b>' : '') . '</a>';
}

/** Initials of the signed-in person, for the avatar in the app bar. */
function sl_phoneMe(): array
{
    global $userData;
    $name = trim((string) (($userData->fname ?? '') . ' ' . ($userData->lname ?? ''))) ?: (string) ($userData->username ?? '');
    $first = trim((string) ($userData->fname ?? '')) ?: $name;
    // One friendly word for greetings: the first part of the first name, in normal case (HENRY NTIAKO -> Henry).
    $first = (string) (preg_split('/\s+/u', $first)[0] ?? '');
    if ($first !== '') $first = mb_convert_case(mb_strtolower($first), MB_CASE_TITLE, 'UTF-8');
    return ['name' => $name, 'first' => $first, 'ini' => function_exists('sl_initials') ? sl_initials($name ?: '?') : '?'];
}
