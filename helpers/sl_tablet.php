<?php
/**
 * Tablet app frame (design canvas "Swift Lane Tablet App"): a side rail with the places of the section, Menu and your
 * profile sliding in from the side, lists beside their details.
 *
 * On a tablet sl_render('X', ...) shows views/sl/tablet/X.php (or X.<customer|rider|staff|public>.php) when it exists; a page
 * without one shows its phone screen laid out in columns inside the same frame. Both get the same $d from the controller.
 *
 * A tablet template prints sl_tabletTop(...) and then <main class="tc">…</main> (the page scrolls) or
 * <main class="tc fit">…</main> (panes fill the height and scroll inside). It sets $slPhone like a phone template.
 * Panels:  sl_phoneSheet('id', 'Title', $html) + data-sheet="id" on any button. An id that starts with "dlg" is a centred dialog.
 *          <a href="page.php" data-tb-pane> opens that page's own phone screen in a side panel, with every form it has.
 *          <iframe class="tb-pane" ...> from sl_tabletFrame() shows one beside a list; <a data-tb-frame="name"> loads it there.
 * Choosing in a list: <a href="?…&sel=ID" data-tb-swap> fetches the page and replaces every [data-tb-part] (dataJs/sl/tablet/tablet.js).
 * Styles: assets/swiftlane/pwa/tablet-frame.css (every screen) and tablet.css (screens made for the tablet).
 */

/** A 48px icon button for the bar. $attrs: trusted attributes; with an href it is a link. */
function sl_tabletIcon(string $icon, string $label, string $href = '', string $attrs = '', int $badge = 0): string
{
    $in = '<i class="ic i-' . h($icon) . '" aria-hidden="true"></i>' . ($badge > 0 ? '<b>' . ($badge > 99 ? '99+' : $badge) . '</b>' : '');
    $say = h($label . ($badge > 0 ? ', ' . $badge . ' new' : ''));
    return $href !== '' ? '<a class="mx-ib" href="' . h($href) . '" aria-label="' . $say . '" ' . $attrs . '>' . $in . '</a>' : '<button type="button" class="mx-ib" aria-label="' . $say . '" ' . $attrs . '>' . $in . '</button>';
}

/** The bar of a tablet screen. $actions: buttons (trusted). $back: address of the screen before, when this one is not in the rail. */
function sl_tabletTop(string $title, string $sub = '', string $actions = '', string $back = ''): string
{
    return '<header class="tt">' . ($back !== '' ? '<a class="mx-ib" href="' . h($back) . '" data-mx-back aria-label="Back"><i class="ic i-left" aria-hidden="true"></i></a>' : '')
        . '<div class="ttl"><h1>' . h($title) . '</h1>' . ($sub !== '' ? '<small>' . h($sub) . '</small>' : '') . '</div>' . $actions . '</header>';
}

/** The phone screen of an address, beside a list. Links with data-tb-frame="$name" load into it. */
function sl_tabletFrame(string $name, string $url, string $label): string
{
    return '<iframe class="tb-pane" name="tb-' . h($name) . '" data-tb-name="' . h($name) . '" title="' . h($label) . '"' . ($url !== '' ? ' src="' . h($url) . '"' : '') . '></iframe>';
}

/** Previous and next page of a list inside a pane; '' on one page. $param: the query name of the page. */
function sl_tabletPager(int $total, int $per, int $page, string $param = 'page'): string
{
    $pages = (int) ceil($total / max(1, $per));
    if ($pages < 2) return '';
    $a = fn($n, $l, $i) => $n >= 1 && $n <= $pages ? '<a data-tb-swap href="' . h(sl_url([$param => $n, 'sel' => null])) . '" aria-label="' . $l . '"><i class="ic ic-sm i-' . $i . '" aria-hidden="true"></i></a>' : '';
    return '<div class="tb-pg"><span>' . (($page - 1) * $per + 1) . ' to ' . min($total, $page * $per) . ' of ' . sl_num($total) . '</span>' . $a($page - 1, 'Previous page', 'left') . $a($page + 1, 'Next page', 'right') . '</div>';
}

/** Seven small squares from real figures, today last; '' when there is too little to draw. */
function sl_tabletSpark(array $values): string
{
    $out = '';
    foreach (sl_sparkCells($values) as [$v, $c]) $out .= '<i' . ($c !== '' ? ' class="' . $c . '"' : '') . ' style="--v:' . $v . '"></i>';
    return $out !== '' ? '<div class="sk" aria-hidden="true">' . $out . '</div>' : '';
}

/**
 * Summary tiles in a row: yellow icon, label, figure, note and small squares from real figures.
 * $tiles: [['icon', 'label', 'value', 'note' => '', 'tone' => up|dn|wn, 'spark' => [figures], 'href' => '', 'attrs' => '']]. $slim: without squares, for screens that fill the height.
 */
function sl_tabletTiles(array $tiles, bool $slim = false): string
{
    if (!$tiles) return '';
    $out = '<div class="kps' . ($slim ? ' sl' : '') . '">';
    foreach ($tiles as $t) $out .= sl_tabletTile($t, $slim);
    return $out . '</div>';
}

/** One tile; $class places it in a .g grid. */
function sl_tabletTile(array $t, bool $slim = false, string $class = ''): string
{
    $tag = ($t['href'] ?? '') !== '' ? 'a href="' . h($t['href']) . '"' : (($t['attrs'] ?? '') !== '' ? 'button type="button"' : 'div');
    $spark = $slim ? '' : sl_tabletSpark($t['spark'] ?? []);
    return '<' . $tag . ' class="' . trim('kp ' . $class) . '" ' . ($t['attrs'] ?? '') . '><small><span class="kb"><i class="ic i-' . h($t[0]) . '" aria-hidden="true"></i></span>' . h($t[1]) . '</small><b>' . h((string) $t[2]) . '</b>'
        . (($t['note'] ?? '') !== '' ? '<em class="' . h($t['tone'] ?? '') . '">' . h($t['note']) . '</em>' : '') . $spark . '</' . strtok($tag, ' ') . '>';
}

/**
 * Tiles that filter a list: icon, a choice, the number of rows it gives, and one fact. The chosen tile has a black outline.
 * $tiles: [['icon', 'name for screen readers', [value => ['label', count, 'what it counts', ['icon', 'fact', up|dn|wn]?]]]]; every value belongs to $param and $now is the chosen one.
 * The count must be the number of rows that choice puts in the list.
 */
function sl_tabletFilters(array $tiles, string $param, string $now): string
{
    $out = '';
    foreach ($tiles as [$icon, $name, $opts]) {
        if (!$opts) continue;
        $on = isset($opts[$now]);
        $v = $on ? $now : (string) array_key_first($opts);
        $url = fn($k) => h(sl_url([$param => $k, 'page' => null, 'sel' => null]));
        $sel = '';
        foreach ($opts as $k => $o) $sel .= '<option value="' . $url($k) . '"' . ((string) $k === $v ? ' selected' : '') . '>' . h($o[0]) . '</option>';
        $o = $opts[$v];
        $fact = $o[3] ?? null;
        $out .= '<div class="fc' . ($on ? ' on' : '') . '"><div class="rowx"><span class="fi"><i class="ic i-' . h($icon) . '" aria-hidden="true"></i></span><span class="fs">' . (count($opts) > 1 ? '<select data-tb-goto aria-label="' . h($name) . '">' . $sel . '</select><i class="ic ic-sm i-down" aria-hidden="true"></i>' : '') . '</span></div>'
            . '<div class="fn"><b>' . sl_num($o[1]) . '</b><small>' . h($o[2] ?? '') . '</small></div>'
            . '<a class="fg' . ($fact && !empty($fact[2]) ? ' ' . h($fact[2]) : '') . '" data-tb-swap href="' . $url($v) . '"' . ($on ? ' aria-current="true"' : '') . ' aria-label="' . h($name . ': ' . $o[0] . ', ' . sl_num($o[1])) . '">' . ($fact ? '<i class="ic ic-sm i-' . h($fact[0]) . '" aria-hidden="true"></i>' : '') . '<span>' . h($fact[1] ?? ($on ? 'In the list' : 'Show in the list')) . '</span><i class="fgo"><i class="ic ic-sm i-right" aria-hidden="true"></i></i></a></div>';
    }
    return $out === '' ? '' : '<section class="fcs" data-tb-part="tiles" aria-label="Choose what the list shows">' . $out . '</section>';
}

/** Nothing here yet: icon, title and one button when there is something to do. $attrs: trusted attributes; with an $href it is a link. */
function sl_tabNone(string $icon, string $title, string $label = '', string $href = '', string $attrs = ''): string
{
    $a = $attrs !== '' ? ' ' . $attrs : '';
    $btn = $label === '' ? '' : ($href !== '' ? '<a class="tbtn" href="' . h($href) . '"' . $a . '>' . h($label) . '</a>' : '<button type="button" class="tbtn"' . $a . '>' . h($label) . '</button>');
    return '<div class="none"><i class="ic i-' . h($icon) . '" aria-hidden="true"></i><b>' . h($title) . '</b>' . $btn . '</div>';
}

/** Icon and one short line for each section in the Menu panel. */
function sl_tabletSectionLooks(): array
{
    return ['shipments' => ['box', 'Air, sea and tracking'], 'warehouse' => ['warehouse', 'Intake, shelves, hand out'], 'delivery' => ['wheel', 'Dispatch, routes, delivery'], 'freight' => ['plane', 'Flights, waybills, claims'],
        'manage' => ['sliders', 'Approvals and reports'], 'people' => ['users', 'Staff, attendance, HR'], 'customers' => ['user', 'Accounts and recipients'], 'support' => ['help', 'Tickets and chats'],
        'messages' => ['send', 'SMS, WhatsApp, email'], 'team' => ['message', 'Chat, notices, files'], 'finance' => ['dollar', 'Money in and out'], 'ai' => ['ai', 'Ask, voice and models'],
        'checks' => ['shield', 'Security, logs, audit'], 'settings' => ['cog', 'Rates, modules, labels'], 'dev' => ['terminal', 'Health, logs, releases']];
}

/** The places of a section this person may open: [label, icon, url, key?]. The rail has room for all of them, not only four. */
function sl_tabletPlaces(string $sec): array
{
    $out = [];
    $more = ['shipments' => [['Papers', 'file', 'documents.php', null]], 'manage' => [['Rewards', 'star', 'loyalty_rewards.php', null]], 'delivery' => [['Planner', 'map', 'route_planner.php', null]]][$sec] ?? [];
    $own = $sec === 'people' ? ['Staff' => 'users_list.php', 'Roles' => 'manage_permissions.php'] : []; // on a tablet Staff is the list of accounts
    foreach (array_merge(sl_phoneSections()[$sec]['tabs'] ?? [], $more) as $i => $t) {
        $t[2] = $own[$t[0]] ?? $t[2];
        if (sl_phoneTabOpen($t[2], $t[3])) $out[] = [$t[0], $t[1], $t[2], $i === 2];
    }
    return $out;
}

/** Places of the developer side this person may open. */
function sl_tabletDevPlaces(): array
{
    $all = [['Health', 'activity', sl_route('DevOverview')], ['Logs', 'file', sl_route('DevLogs')], ['Alerts', 'alert', sl_route('DevAlerts'), true], ['Tools', 'grid', 'dev_more.php'],
        ['Releases', 'rocket', sl_route('DevDeployments')], ['Database', 'database', sl_route('DevDatabase')], ['Security', 'shield', sl_route('DevSecurity')]];
    return array_values(array_filter($all, fn($t) => sl_phoneMayOpen($t[2])));
}

/** What waits in the places of the rail, page => [number, some of it late]: the same figures the pages show, kept in the session for a minute. $places as from sl_tabletPlaces(), already checked for this person. */
function sl_tabletCounts(array $places): array
{
    global $user;
    $uid = (int) ($_SESSION['userid'] ?? 0);
    $client = sl_userIs('client');
    $data = CDP_ROOT . '/views/sl/data/';
    $how = [
        'approvals.php' => function () use ($user, $data) { require_once $data . 'phone_admin.php'; return [pa_mayApprove($user) ? (int) pa_approvals($user)['n'] : 0, false]; },
        'my_queue.php' => function () use ($user, $data) {
            if (sl_userIs('client') || sl_userIs('driver')) return [0, false];
            require_once $data . 'wh_phone.php';
            $now = sl_wpQueue($user, $GLOBALS['userData'] ?? null)['now'];
            return [count($now), in_array('overdue', array_column($now, 'cls'), true)];
        },
        'support_inbox.php' => function () use ($user, $uid) {
            require_once __DIR__ . '/support_king.php';
            if (!cdp_csIsAgent($user) || !sl_tableExists('cdb_cs_tickets')) return [0, false];
            $c = cdp_csInboxCounts($uid);
            return [(int) $c['all'], $c['overdue'] > 0];
        },
        'pickup_client.php' => function () use ($data, $client) { if ($client) return [0, false]; require_once $data . 'warehouse.php'; return [(int) sl_hoSearch('')['total'], false]; },
        'delivery_dispatch.php' => function () use ($user) {
            require_once __DIR__ . '/delivery_service.php';
            if (!dl_manager($user) || !sl_tableExists('cdb_delivery_requests')) return [0, false];
            $a = dl_agency();
            return [(int) sl_scalar("SELECT COUNT(*) FROM cdb_delivery_requests WHERE state IN ('awaiting_price','pending','assigned','onroute','failed')" . ($a ? ' AND agency_id = ' . $a : '')), false];
        },
        'prealert_list.php' => function () use ($data, $client, $uid) {
            require_once $data . 'wh_phone.php';
            $r = sl_row('SELECT COUNT(*) AS n, SUM(estimated_date < CURDATE()) AS late FROM cdb_pre_alert WHERE is_package = 0' . ($client ? ' AND customer_id = ' . $uid : sl_wpCustScope('customer_id')));
            return [(int) ($r->n ?? 0), !$client && (int) ($r->late ?? 0) > 0];
        },
        'notifications_list.php' => fn() => [(int) sl_scalar('SELECT COUNT(*) FROM cdb_notifications_users JOIN cdb_notifications USING (notification_id) WHERE cdb_notifications_users.user_id = :u AND notification_read = 0', [':u' => $uid]), false],
    ];
    $here = basename((string) ($_SERVER['SCRIPT_NAME'] ?? ''));
    $kept = $_SESSION['sl_tab_counts'] ?? [];
    if (($kept['u'] ?? 0) !== $uid) $kept = ['u' => $uid];
    $out = [];
    foreach ($places as $p) {
        $f = basename((string) strtok($p[2], '?#'));
        if (!isset($how[$f])) continue;
        if ($f === $here || ($kept[$f][0] ?? 0) < time() - 60) { // on its own page the number is always fresh
            try { $n = $how[$f](); } catch (Throwable $e) { $n = [0, false]; }
            $kept[$f] = [time(), $n];
        }
        $out[$f] = $kept[$f][1];
    }
    if (session_status() === PHP_SESSION_ACTIVE) $_SESSION['sl_tab_counts'] = $kept;
    return $out;
}

/** The rail: section, its places, Menu, your profile. $set and $tab as in sl_phoneNav(); $ask adds Mr. GEE for the screen you are on. */
function sl_tabletRail(string $set, string $tab = '', bool $ask = false): string
{
    require_once __DIR__ . '/sl_phone_tools.php';
    $here = basename(strtok((string) ($_SERVER['SCRIPT_NAME'] ?? ''), '?'));
    $staff = in_array($set, ['staff', 'admin'], true);
    [$sec, $from] = $staff ? sl_phoneSectionOf($here) : ['', ''];
    if ($staff && $here === 'ai_assistant.php' && sl_phoneTabOpen('ai_center.php', null)) [$sec, $from] = ['ai', $here]; // the chat sits with his other pages for those who run him
    $looks = sl_tabletSectionLooks();
    $places = $sec !== '' ? sl_tabletPlaces($sec) : [];
    if ($set === 'dev') { $places = sl_tabletDevPlaces(); $sec = 'dev'; }
    if (count($places) < 2) {
        $sec = $set === 'dev' ? 'dev' : '';
        $places = [];
        foreach (sl_phoneTabs($set) as $t) if ($t[3] !== 'menu') $places[] = [$t[0], $t[1], $t[2], $t[3] === 'mid'];
        $has = array_map(fn($p) => (string) strtok($p[2], '?#'), $places);
        $more = $staff ? [['My queue', 'layers', 'my_queue.php'], ['Notifications', 'bell', sl_route('Notifications')]]
            : ($set === 'customer' ? array_merge([['Ship', 'plane', 'courier_add_client.php']], in_array('support.php', $has, true) ? [] : [['Help', 'help', 'support.php']])
            : ($set === 'rider' ? [['Wallet', 'dollar', sl_route('RiderWallet')], ['Chat', 'message', sl_route('RiderChat')]] : []));
        foreach ($more as $m) if (!in_array((string) strtok($m[2], '?#'), $has, true) && ($staff || sl_phoneMayOpen($m[2]))) $places[] = [$m[0], $m[1], $m[2], false];
    }
    $lit = '';
    if ($set === 'dev' && $here === sl_route('DevDeployments') && ($_GET['tab'] ?? '') === 'database') $here = sl_route('DevDatabase'); // import and backups are opened from Database
    foreach ($places as $p) if (basename(strtok($p[2], '?#')) === $here) { $lit = $p[2]; break; }
    if ($lit === '' && $from !== '') $lit = $from;
    if ($lit === '' && $tab !== '') foreach ($places as $p) if ($p[0] === $tab) { $lit = $p[2]; break; }
    global $core;
    $site = trim((string) ($core->site_name ?? '')) ?: 'Swift Lane';
    $king = function_exists('cdp_kingName') ? cdp_kingName() : 'Mr. GEE';
    $name = ['dev' => 'Developer', 'ai' => $king, 'delivery' => 'Riders', 'messages' => 'Messages'][$sec] ?? ($sec !== '' ? sl_phoneSections()[$sec]['name'] : ($staff ? (sl_phoneTabSetFor() === 'admin' ? 'Overview' : 'Home') : $site));
    $icon = $sec !== '' ? $looks[$sec][0] : ($staff ? 'home' : ($set === 'rider' ? 'wheel' : 'box'));
    $out = '<nav class="tr" aria-label="' . h($name) . '"><div class="tr-b"><i class="lg"><i class="ic i-' . h($icon) . '" aria-hidden="true"></i></i><div><b>' . h($name) . '</b><small>' . h($staff || $set === 'dev' ? $site : ($set === 'rider' ? 'Rider app' : 'Customer app')) . '</small></div></div>';
    $waits = sl_tabletCounts($places);
    foreach ($places as $p) {
        $on = $p[2] === $lit;
        [$n, $late] = $waits[basename((string) strtok($p[2], '?#'))] ?? [0, false];
        $cls = trim((!empty($p[3]) ? 'key ' : '') . ($on ? 'on' : ''));
        $out .= '<a' . ($cls !== '' ? ' class="' . $cls . '"' : '') . ' href="' . h($p[2]) . '"' . ($on ? ' aria-current="page"' : '') . ($n > 0 ? ' aria-label="' . h($p[0] . ', ' . sl_num($n) . ' waiting') . '"' : '') . '><i class="ic i-' . h($p[1]) . '" aria-hidden="true"></i><span>' . h($p[0]) . '</span>' . ($n > 0 ? '<em' . ($late ? ' class="late"' : '') . '>' . ($n > 99 ? '99+' : $n) . '</em>' : '') . '</a>';
    }
    sl_phoneSheet('tmenu', 'Menu', sl_tabletMenu($set, $sec));
    sl_phoneMeButton(); // registers the profile panel; on your own page there is none
    $me = sl_phoneMe();
    global $userData;
    $line = $set === 'customer' ? trim((string) ($userData->locker ?? '')) : ($set === 'rider' ? 'Rider' : '');
    if ($staff || $set === 'dev') { try { require_once __DIR__ . '/sl_role_home.php'; $line = (string) (sl_roleHomeDetect($GLOBALS['user'], $userData ?? null)['label'] ?? ''); } catch (Throwable $e) { $line = ''; } }
    $who = '<span class="av me" aria-hidden="true">' . h($me['ini']) . '<i class="dot"></i></span><div><b>' . h($me['name']) . '</b>' . ($line !== '' ? '<small>' . h($line) . '</small>' : '') . '</div>';
    $out .= '<div class="sp"></div>' . ($ask && !in_array('ai', array_column($places, 1), true) ? '<button type="button" class="tr-m tr-ai" data-sl-ai aria-haspopup="dialog"><i class="ic i-ai" aria-hidden="true"></i><span>Ask ' . h($king) . '</span></button>' : '') . '<button type="button" class="tr-m" data-sheet="tmenu" aria-haspopup="dialog"><i class="ic i-menu" aria-hidden="true"></i><span>Menu</span></button>';
    $out .= isset($GLOBALS['slPhoneSheets']['me']) ? '<button type="button" class="tr-u" data-sheet="me" aria-haspopup="dialog" aria-label="My profile">' . $who . '</button>' : '<a class="tr-u" href="' . h(sl_phoneMyUrl()) . '" aria-current="page" aria-label="My profile">' . $who . '</a>';
    return $out . '</nav>';
}

/** Inside of the Menu panel: the sections of staff, or the places of customers and riders, each checked for this person. */
function sl_tabletMenu(string $set, string $sec): string
{
    $tile = fn($icon, $label, $sub, $url, $on = false) => '<a' . ($on ? ' class="on"' : '') . ' href="' . h($url) . '"><span class="gi"><i class="ic i-' . h($icon) . '" aria-hidden="true"></i></span>' . h($label) . ($sub !== '' ? '<small>' . h($sub) . '</small>' : '') . '</a>';
    $out = '';
    if ($set === 'customer' || $set === 'rider') {
        $all = $set === 'customer'
            ? [['Home', 'home', sl_route('Main')], ['Parcels', 'box', sl_route('MyParcels')], ['Track', 'route', sl_route('LiveTracking')], ['Ship a parcel', 'plane', 'courier_add_client.php'], ['Bills', 'receipt', sl_route('MyBills')], ['Pre-alerts', 'inbox', sl_route('PreAlerts')],
                ['Pickup codes', 'key', sl_route('PickupCodes')], ['Door delivery', 'truck', sl_route('MyDeliveries')], ['Get a quote', 'dollar', sl_route('QuoteCalculator')], ['Recipients', 'pin', sl_route('RecipientsMine')], ['Rewards', 'star', sl_route('MyRewards')], ['Notifications', 'bell', sl_route('MyNotifications')], ['Help', 'help', 'support.php'], ['My account', 'user', sl_route('MyAccount')]]
            : [['Today', 'home', sl_route('RiderHome')], ['Jobs', 'box', sl_route('RiderQueue')], ['Route', 'route', sl_route('RiderMap')], ['Proof', 'image', 'rider_proof.php'], ['Scan', 'scan', sl_route('RiderScan')], ['Wallet', 'dollar', sl_route('RiderWallet')], ['Earnings', 'chart', sl_route('RiderEarnings')], ['My vehicle', 'scooter', sl_route('RiderVehicle')], ['Shifts', 'calendar', sl_route('RiderShifts')], ['Chat', 'message', sl_route('RiderChat')],
                ['Safety', 'shield', sl_route('RiderSafety')], ['Ratings', 'star', sl_route('RiderRatings')], ['Account', 'user', sl_route('RiderAccount')]];
        foreach ($all as [$l, $i, $u]) if ($u !== '#' && sl_phoneMayOpen($u)) $out .= $tile($i, $l, '', $u);
        if ($set === 'customer') $out .= $tile('menu', 'All pages', '', 'customer_menu.php');
        return '<div class="mnu">' . $out . '</div>';
    }
    if ($sec !== '' || sl_self() !== 'index.php') $out .= $tile('home', sl_phoneTabSetFor() === 'admin' ? 'Overview' : 'Home', 'Your day and what needs you', sl_route('Main'));
    foreach (sl_tabletSectionLooks() as $k => [$icon, $sub]) {
        $p = $k === 'dev' ? (function_exists('sl_phoneMayOpen') && sl_phoneMayOpen(sl_route('DevOverview')) ? sl_tabletDevPlaces() : []) : sl_tabletPlaces($k);
        if (!$p) continue;
        $label = ['dev' => 'Developer', 'delivery' => 'Riders', 'messages' => 'Messages'][$k] ?? sl_phoneSections()[$k]['name'];
        $out .= $tile($icon, $label, $sub, $p[0][2], $k === $sec);
    }
    return '<div class="mnu">' . $out . $tile('search', 'All pages', 'Search the full menu', 'menu.php') . '</div>';
}
