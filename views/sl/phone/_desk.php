<?php
/**
 * Shared pieces of the staff home, menu and command centre screens (M-Home, M-H*, M-Menu, M-Search, M-Panels,
 * M-Exec ...): the rows of the "..." sheet, the Appearance sheet and the menu groups that open and close.
 */
require_once CDP_ROOT . '/helpers/sl_nav.php';
require_once CDP_ROOT . '/helpers/sl_phone_tools.php';

/** The "..." button with the usual rows: this screen's own rows first, then home, search, notifications, everything, share. */
function sl_deskMore(array $first = [], array $skip = []): string
{
    $rows = sl_phoneMayRows($first);
    $std = [
        'home' => ['icon' => 'grid', 'label' => 'Home', 'href' => sl_route('Main')],
        'search' => ['icon' => 'search', 'label' => 'Smart search', 'href' => sl_route('LockerSearch')],
        'notifs' => ['icon' => 'bell', 'label' => 'Notifications', 'href' => sl_route('Notifications')],
        'menu' => ['icon' => 'menu', 'label' => 'Everything', 'href' => sl_phoneMenuUrl()],
    ];
    if (sl_userIs('driver')) { // riders have their own home and no staff search
        $std['home']['href'] = sl_route('RiderHome');
        unset($std['search']);
    }
    if (sl_userIs('client')) unset($std['search']);
    foreach ($std as $k => $r) if (!in_array($k, $skip, true)) $rows[] = $r;
    if (!in_array('share', $skip, true)) $rows[] = ['icon' => 'send', 'label' => 'Share', 'attrs' => 'data-mx-share data-sheet-close'];
    return sl_phoneMore($rows);
}

/** "Appearance" bottom sheet: light, dark or match the phone, text size, movement, outdoor contrast. Kept on this phone. */
function sl_deskAppearance(): void
{
    $themes = $sizes = '';
    foreach (['light' => 'Light', 'dark' => 'Dark', 'auto' => 'Match phone'] as $v => $l) $themes .= '<button type="button" role="radio" aria-checked="false" data-v2-theme-set="' . $v . '">' . $l . '</button>';
    foreach (['100' => 'Normal', '130' => 'Large', '160' => 'Larger', '200' => 'Largest'] as $v => $l) $sizes .= '<button type="button" role="radio" aria-checked="false" data-v2-pref="ts" data-val="' . $v . '">' . $l . '</button>';
    $flip = fn($k, $icon, $t, $s) => '<button type="button" class="mx-row mx-thr" role="switch" aria-checked="false" data-v2-pref="' . $k . '" data-val="toggle" aria-label="' . $t . '"><span class="mx-li"><i class="ic i-' . $icon . '" aria-hidden="true"></i></span><span class="mx-rm"><b>' . $t . '</b><small>' . $s . '</small></span><span class="mx-sw" aria-hidden="true"></span></button>';
    sl_phoneSheet('appearance', 'Appearance', '<div class="v2-shb"><b>Colours</b><div class="mx-seg" role="radiogroup" aria-label="Colours">' . $themes . '</div><b>Text size</b><div class="mx-seg" role="radiogroup" aria-label="Text size">' . $sizes . '</div></div>'
        . $flip('mo', 'play', 'Movement', 'Small animations between screens') . $flip('gl', 'sun', 'Outdoor contrast', 'Stronger lines for bright sunlight'));
}

/** "Detected from ..." in plain words: no column names, codes or numbers from the database. */
function sl_deskRule(string $rule): string
{
    $rule = preg_replace('/^(user level (\d+ \(|with ))is_superadmin\)?/', 'super admin account', $rule);
    foreach (['admin' => 'admin account', 'agency' => 'partner agency account', 'driver' => 'rider account', 'client' => 'customer account'] as $k => $l) $rule = preg_replace('/user level (\d+ \(|with )is_' . $k . '\)?/', $l, $rule);
    $rule = preg_replace('/ \((hr_view|finance_officer)[^)]*\)/', '', str_replace('permission view_developer', 'permission to open the developer tools', $rule));
    return str_replace('_', ' ', preg_replace('/"([a-z_]+)"/', '“$1”', $rule));
}

/** Address of a menu page by its id, '' when this person may not open it or its module is off. */
function sl_deskPage(string $id): string
{
    static $map = null;
    if ($map === null) {
        $map = [];
        foreach (sl_navResolve('') as $g) foreach ($g['items'] as $it) {
            $map[$it['id']] = $it['href'];
            foreach ($it['children'] ?? [] as $c) $map[$c['id']] = $map[$c['id']] ?? $c['href'];
        }
    }
    return $map[$id] ?? '';
}

/** Icon of a menu group (the small tile in front of its name). */
function sl_deskGroupIcon(string $label): string
{
    return ['Operations' => 'gauge', 'Air Shipping' => 'plane', 'Sea Shipping' => 'ship', 'Warehouse' => 'warehouse', 'Delivery & Riders' => 'truck', 'Command Centers' => 'grid',
        'Notifications & Messages' => 'bell', 'Dev & Sec' => 'terminal', 'Developer' => 'terminal', 'Support' => 'ticket', 'Chat' => 'message', 'Freight' => 'layers', 'People' => 'users',
        'HR & Payroll' => 'user', 'Finance & Accounting' => 'dollar', 'Insights' => 'chart', 'Settings' => 'cog'][$label] ?? 'grid';
}

/** Other words people type for a page, by menu id (the search box of the menu). */
function sl_deskWords(string $id): string
{
    static $w = [
        'dash' => 'home start', 'panels' => 'dashboard numbers', 'locker' => 'find lookup locker', 'docs' => 'excel csv spreadsheet import upload file', 'livetrack' => 'track where parcel status eta map',
        'air' => 'flight plane awb parcel', 'airtower' => 'flight plane awb', 'prealert' => 'incoming announce invoice', 'airloads' => 'consolidation group flight', 'airnewcon' => 'consolidation group new', 'airtrack' => 'where parcel',
        'sea' => 'ship container vessel ocean', 'seatower' => 'ship container vessel', 'sealoads' => 'consolidation container', 'seanewcon' => 'consolidation container new', 'seatrack' => 'ship vessel where',
        'warehouse' => 'bay shelf stock', 'intake' => 'receive scan arrival warehouse', 'whpick' => 'collection collect locker code', 'handout' => 'locker collection hand-out handout pickup collect release code counter',
        'pickup' => 'collect home', 'drivers' => 'driver courier van motorbike', 'deliverydispatch' => 'home delivery door', 'dispatch' => 'driver rider courier assign', 'ridertrack' => 'driver map live', 'dtrack' => 'track out for delivery',
        'lastmile' => 'door delivery', 'rfees' => 'driver pay earnings quest', 'drvapp' => 'driver app', 'execdash' => 'management dashboard kpi', 'masterview' => 'branches approvals', 'aicenter' => 'ai assistant bot automation', 'csai' => 'ai assistant bot chat help',
        'cssupai' => 'ai bot customers', 'pay' => 'paystack momo card money', 'loyalty' => 'points rewards friends coupon', 'supporthub' => 'tickets complaint help', 'tickets' => 'complaint problem help request', 'accountsec' => 'password fingerprint sign-in device',
        'security' => 'login failed hack', 'devconsole' => 'developer logs errors database', 'internalchat' => 'talk team message', 'noticeboard' => 'news announcement', 'filesharing' => 'documents folder upload', 'frex' => 'lost damage customs problem', 'frins' => 'damage lost claim refund',
        'frsched' => 'flight vessel arrival departure', 'frwb' => 'awb manifest', 'cust' => 'client people locker', 'recip' => 'receiver address contacts', 'staff' => 'employee role access permission', 'staffhub' => 'shift branch approvals', 'workspace' => 'my tasks shift check in',
        'hrm' => 'staff people leave salary payslip', 'attendance' => 'clock in late shift', 'accounting' => 'books ledger bank', 'invoicebuilder' => 'bill', 'ar' => 'owe debt unpaid invoice balance', 'trans' => 'payments money', 'fin' => 'revenue profit money',
        'reports' => 'export excel summary', 'activity' => 'history who did', 'recyclebin' => 'deleted restore undo', 'apis' => 'keys connection', 'tariffs' => 'price cost fee', 'promos' => 'discount offer', 'perm' => 'access rights role', 'devmod' => 'switch on off feature', 'lblstudio' => 'print sticker barcode',
    ];
    return $w[$id] ?? '';
}

/** The menu groups of sl_navResolve(): icon, name, count, open and close. $open: label of the group that starts open ('' = the first). */
function sl_deskGroups(array $groups, string $open = ''): string
{
    $out = '';
    foreach ($groups as $n => $g) {
        $rows = '';
        $c = 0;
        foreach ($g['items'] as $it) {
            foreach (array_merge([$it], array_slice($it['children'] ?? [], 0)) as $i => $x) {
                if ($i > 0 && $x['href'] === $it['href']) continue;
                if (!sl_phoneMayOpen($x['href'])) continue; // the menu rule is wider than the page's own rule
                $c++;
                $rows .= '<a class="mx-row" href="' . h($x['href']) . '" data-sm-row data-icon="' . h($x['icon']) . '" data-words="' . h(sl_deskWords($x['id'])) . '"><span class="mx-li"><i class="ic ' . h($x['icon']) . '" aria-hidden="true"></i></span><span class="mx-rm"><b>' . h($x['label']) . '</b></span>'
                    . ($x['c1'] !== '' ? '<span class="mx-cnt">' . h($x['c1']) . ($x['c2'] !== '' ? ' ' . h($x['c2']) : '') . '</span>' : '') . '<i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></a>';
            }
        }
        if (!$c) continue;
        $on = $open !== '' ? $g['label'] === $open : $n === 0;
        $out .= '<details class="mx-grp" data-sm-group="' . h($g['label']) . '"' . ($on ? ' open' : '') . '><summary><span class="mx-gi"><i class="ic ic-sm i-' . sl_deskGroupIcon($g['label']) . '" aria-hidden="true"></i></span><span>' . h($g['label']) . '</span><small>' . $c . '</small><i class="ic ic-sm i-down" aria-hidden="true"></i></summary><section class="mx-card mx-list">' . $rows . '</section></details>';
    }
    return $out;
}
