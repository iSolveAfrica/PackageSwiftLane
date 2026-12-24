<?php
/**
 * Shared pieces of the operations phone screens (air, sea, intake, consolidations, warehouse, freight, towers):
 * app bar with the More sheet, KPI tiles with bars from the last 12 days, detail rows with icons, shipment cards,
 * page turner and forms that open as a bottom sheet. Markup and classes are the design's (phone-v2.css).
 */
require_once CDP_ROOT . '/helpers/sl_phone_tools.php';
if (!function_exists('sl_eTop')) {

    /** Stylesheet with the few rules these screens add. */
    function sl_eCss(): string
    {
        return '<link rel="stylesheet" href="' . h(cdp_asset('assets/swiftlane/pwa/phone-e.css')) . '">';
    }

    /** Rows every More sheet ends with. */
    function sl_eMoreRows(string $title): array
    {
        return [
            ['icon' => 'grid', 'label' => 'Home', 'href' => sl_route('Main')],
            ['icon' => 'search', 'label' => 'Smart search', 'href' => sl_route('LockerSearch')],
            ['icon' => 'bell', 'label' => 'Notifications', 'href' => sl_route('Notifications')],
            ['icon' => 'more', 'label' => 'Menu', 'href' => sl_phoneMenuUrl()],
            ['icon' => 'send', 'label' => 'Share', 'attrs' => 'data-mx-share="" data-title="' . h($title) . '" data-sheet-close'],
        ];
    }

    /** App bar: back, title, "..." with the page's own rows first. $rows: see sl_phoneSheetRow(). $lead: ['copy' => number] makes the title copy it. */
    function sl_eTop(string $title, string $sub, string $back, array $rows = [], string $actions = '', bool $std = true, array $lead = []): string
    {
        return sl_eCss() . sl_phoneTop($title, $sub, ['back' => $back] + $lead, $actions . sl_phoneMore(array_merge(sl_phoneMayRows($rows), $std ? sl_eMoreRows($title) : [])));
    }

    /** App bar of a main staff screen: account, search, notifications. */
    function sl_eTopMe(string $title): string
    {
        $unread = (int) sl_scalar('SELECT COUNT(*) FROM cdb_notifications_users JOIN cdb_notifications USING (notification_id) WHERE cdb_notifications_users.user_id = :u AND notification_read = 0', [':u' => (int) $_SESSION['userid']]);
        return sl_eCss() . sl_phoneTop($title, '', ['avatar' => sl_phoneMe()['ini'], 'href' => sl_route('Workspace'), 'online' => true], sl_phoneIcon('search', 'Search', sl_route('LockerSearch')) . sl_phoneIcon('bell', 'Notifications', sl_route('Notifications'), $unread));
    }

    /**
     * Counts (or sums) for the last 12 days, oldest first. $from: "table alias WHERE ..." built from code only,
     * $col: the date column, $val: what to add up.
     */
    function sl_eDays(string $from, string $col, string $val = 'COUNT(*)', int $n = 12): array
    {
        $out = [];
        for ($i = $n - 1; $i >= 0; $i--) $out[date('Y-m-d', strtotime("-$i day"))] = 0;
        foreach (sl_rows("SELECT DATE($col) AS d, $val AS n FROM $from AND $col >= CURDATE() - INTERVAL " . ($n - 1) . " DAY GROUP BY DATE($col)") as $r) if (isset($out[$r->d])) $out[$r->d] = (float) $r->n;
        return array_values($out);
    }

    /** KPI tile. $o: note, tone (warn|down|up), href, spark (values), red (bool). */
    function sl_eKpi(string $icon, string $label, string $value, array $o = []): string
    {
        $tag = !empty($o['href']) ? 'a' : 'div';
        return '<' . $tag . ' class="mx-kt"' . ($tag === 'a' ? ' href="' . h($o['href']) . '"' : '') . '><div class="mx-kh"><span class="mx-kb"><i class="ic ic-sm i-' . h($icon) . '" aria-hidden="true"></i></span><small>' . h($label) . '</small></div><b>' . (!empty($o['red']) ? '<span class="nb-r">' . h($value) . '</span>' : h($value)) . '</b>'
            . (($o['note'] ?? '') !== '' ? '<em class="' . h($o['tone'] ?? '') . '">' . h($o['note']) . '</em>' : '') . sl_phoneSpark((array) ($o['spark'] ?? [])) . '</' . $tag . '>';
    }

    /** One line of a detail card (.mx-kv). $html: trusted markup for the value. */
    function sl_eKv(string $icon, string $label, string $html): string
    {
        return '<div><span><i class="ic ic-sm i-' . h($icon) . '" aria-hidden="true"></i>' . h($label) . '</span><b>' . $html . '</b></div>';
    }

    /** Row that opens another page. */
    function sl_eGo(string $icon, string $label, string $sub, string $href): string
    {
        return '<a class="mx-row" href="' . h($href) . '"><span class="mx-li"><i class="ic i-' . h($icon) . '" aria-hidden="true"></i></span><span class="mx-rm"><b>' . h($label) . '</b>' . ($sub !== '' ? '<small>' . h($sub) . '</small>' : '') . '</span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></a>';
    }

    /** Segments that are links: [[label, href, on], ...]. */
    function sl_eSeg(array $tabs, string $label = 'Show'): string
    {
        $out = '<nav class="mx-seg" aria-label="' . h($label) . '">';
        foreach ($tabs as [$l, $href, $on]) $out .= '<a class="' . ($on ? 'on' : '') . '" href="' . h($href) . '"' . ($on ? ' aria-current="page"' : '') . '>' . h($l) . '</a>';
        return $out . '</nav>';
    }

    /** Previous / next for lists that page with ?page=. */
    function sl_ePager(int $count, int $per, int $page): string
    {
        $pages = max(1, (int) ceil($count / max(1, $per)));
        if ($pages < 2) return '';
        return '<nav class="e-pg" aria-label="Pages">' . ($page > 1 ? '<a href="' . h(sl_url(['page' => $page - 1])) . '"><i class="ic ic-sm i-left" aria-hidden="true"></i>Previous</a>' : '<span></span>')
            . '<small>Page ' . $page . ' of ' . sl_num($pages) . '</small>' . ($page < $pages ? '<a href="' . h(sl_url(['page' => $page + 1])) . '">Next<i class="ic ic-sm i-right" aria-hidden="true"></i></a>' : '<span></span>') . '</nav>';
    }

    /**
     * Shipment or package card (.sh-card). $c: href, icon, trk, name, st, cls, pct (null = no route line),
     * lane (sl_tcLanes() entry), meta ([[icon, text, mono], ...]), attrs (trusted).
     */
    function sl_eCard(array $c): string
    {
        $out = '<a class="sh-card" href="' . h($c['href']) . '"' . (isset($c['attrs']) ? ' ' . $c['attrs'] : '') . '><div class="sh-top"><span class="mx-li sh-' . h($c['cls']) . '"><i class="ic i-' . h($c['icon']) . '" aria-hidden="true"></i></span><div class="mx-rm"><b>' . h($c['trk']) . '</b><small>' . h($c['name']) . '</small></div>' . sl_pill($c['st'], $c['cls']) . '</div>';
        if (isset($c['pct'], $c['lane'])) {
            $at = max(4, min(94, (int) $c['pct']));
            $out .= '<div class="sh-route"><span><b>' . h($c['lane']['from']['code']) . '</b><small>' . h($c['lane']['from']['city']) . '</small></span><span class="sh-line"><i style="left:' . $at . '%"><i class="ic ic-sm i-' . h($c['icon']) . '" aria-hidden="true"></i></i><em style="width:' . $at . '%"></em></span><span class="r"><b>' . h($c['lane']['to']['code']) . '</b><small>' . h($c['lane']['to']['city']) . '</small></span></div>';
        }
        $meta = '';
        foreach ($c['meta'] ?? [] as $m) if (($m[1] ?? '') !== '' && $m[1] !== '—') $meta .= '<span' . (!empty($m[2]) ? ' class="mono"' : '') . '><i class="ic ic-sm i-' . h($m[0]) . '" aria-hidden="true"></i>' . h($m[1]) . '</span>';
        return $out . ($meta !== '' ? '<div class="sh-meta">' . $meta . '</div>' : '') . '</a>';
    }

    /** Colour of the big status card: moving, done, waiting, stopped. */
    function sl_eHero(string $cls): string
    {
        return ['transit' => 'h-move', 'onway' => 'h-move', 'sorting' => 'h-move', 'delivered' => 'h-ok', 'paid' => 'h-ok', 'pending' => 'h-warn', 'overdue' => 'h-bad'][$cls] ?? '';
    }

    /** A status in plain case: "In_Transit" reads "In transit". */
    function sl_eSt(string $s): string
    {
        $s = trim(str_replace('_', ' ', $s));
        return in_array($s, ['', '—', '-'], true) ? 'No status yet' : ucfirst(mb_strtolower($s));
    }

    /** Icon for a tracking event, from its words. */
    function sl_eEvIcon(string $t): string
    {
        $t = strtolower($t);
        foreach (['transit' => 'plane', 'flight' => 'plane', 'vessel' => 'ship', 'warehouse' => 'warehouse', 'received' => 'box', 'custom' => 'shield', 'held' => 'alert', 'hold' => 'alert', 'cancel' => 'x', 'reject' => 'x', 'route' => 'truck', 'distribution' => 'truck', 'available' => 'key', 'ready' => 'key', 'deliver' => 'check', 'picked' => 'check', 'consolid' => 'layers', 'manifest' => 'file', 'approved' => 'check', 'collection' => 'clock', 'pending' => 'clock'] as $w => $i) if (strpos($t, $w) !== false) return $i;
        return 'pin';
    }

    /** Timeline of tracking events [[t, s], ...], newest first, with the next step on top when there is one. */
    function sl_eTimeline(array $events, array $next = [], bool $done = false, bool $sea = false, int $max = 8): string
    {
        $out = '<ol class="mx-tl">';
        if ($next) $out .= '<li class="todo"><span class="mx-td"><i class="ic ic-sm i-' . h($next[2] ?? 'clock') . '" aria-hidden="true"></i></span><div><b>' . h($next[0]) . '</b><small>' . h($next[1]) . '</small></div></li>';
        foreach (array_slice($events, 0, $max) as $i => $e) {
            $ic = sl_eEvIcon($e['t']);
            if ($sea && $ic === 'plane') $ic = 'ship';
$seen = [mb_strtolower((string) $e['t'])]; // a note that only repeats the status is left out
            $e['s'] = implode(' · ', array_filter(explode(' · ', (string) $e['s']), function ($x) use (&$seen) { $k = mb_strtolower(trim($x)); if ($k === '' || in_array($k, $seen, true)) return false; $seen[] = $k; return true; }));
            $out .= '<li class="' . ($i === 0 && !$done ? 'cur' : 'done') . '"><span class="mx-td"><i class="ic ic-sm i-' . $ic . '" aria-hidden="true"></i></span><div><b>' . h(sl_eSt($e['t'])) . '</b><small>' . h($e['s']) . '</small></div></li>';
        }
        return $out . '</ol>';
    }

    /** Confirm sheet for an action that cannot be taken back. Returns the sheet id for data-sheet. */
    function sl_eConfirm(string $id, string $title, string $text, string $button, string $url, array $params): string
    {
        $p = '';
        foreach ($params as $k => $v) $p .= ' data-p-' . h($k) . '="' . h((string) $v) . '"';
        sl_phoneSheet($id, $title, '<div class="v2-shb"><p class="mx-note">' . h($text) . '</p><div class="mx-btns"><button type="button" class="mx-btn bad" data-sl-action="' . h($url) . '"' . $p . ' data-sl-reload>' . h($button) . '</button><button type="button" class="mx-btn sec" data-sheet-close>Keep it</button></div></div>');
        return $id;
    }

    /** Select in a form: label, name, trusted <option> markup. */
    function sl_eSel(string $label, string $name, string $options, bool $req = false, string $attrs = ''): string
    {
        return '<label class="mx-f"><small>' . h($label) . '</small><span class="e-sel"><select class="mx-in" name="' . h($name) . '"' . ($req ? ' required' : '') . ($attrs !== '' ? ' ' . $attrs : '') . '>' . $options . '</select><i class="ic ic-sm i-down" aria-hidden="true"></i></span></label>';
    }

    /** <option> list from rows with id and a label column. */
    function sl_eOpts(array $rows, string $label, $sel = 0): string
    {
        $o = '';
        foreach ($rows as $r) $o .= '<option value="' . (int) $r->id . '"' . ((int) $r->id === (int) $sel ? ' selected' : '') . '>' . h(str_replace('_', ' ', (string) $r->$label)) . '</option>';
        return $o;
    }
}
