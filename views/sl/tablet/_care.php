<?php
/** Styles, script and small parts shared by the support, message and team screens on a tablet. Include once at the top of the template. */
require_once CDP_ROOT . '/helpers/sl_phone_tools.php';
$slPhone['scripts'][] = 'dataJs/sl/phone/na_sheet.js';
$slPhone['scripts'][] = 'dataJs/sl/tablet/care.js';
if (!function_exists('ca_open')) {
    /** The link to a page, or '' when this person may not open it. */
    function ca_open(string $url): string
    {
        return $url !== '' && sl_phoneMayOpen($url) ? $url : '';
    }

    /** False when a customer, parcel or package belongs to a branch this person does not see: their page would answer "not found". */
    function ca_sees(string $type, int $id): bool
    {
        $of = ['customer' => ['cdb_users', 'agency_id', 'id'], 'shipment' => ['cdb_add_order', 'agency', 'order_id'], 'pickup' => ['cdb_add_order', 'agency', 'order_id'], 'consolidation' => ['cdb_consolidate', 'agency', 'consolidate_id'], 'package' => ['cdb_customers_packages', 'agency', 'order_id']][$type] ?? null;
        $ctx = $of && function_exists('cdp_getAgencyContext') ? cdp_getAgencyContext() : [];
        if (empty($ctx['is_restricted'])) return true;
        return (int) sl_scalar("SELECT {$of[1]} FROM {$of[0]} WHERE {$of[2]} = :i", [':i' => $id], 0) === (int) ($ctx['agency_id'] ?? 0);
    }

    /** Chips that change a list: [[value, label, count or '']], links to ?$param=value. $drop: query names that start again. */
    function ca_chips(array $chips, string $param, string $now, string $label, array $drop = [], string $first = ''): string
    {
        $o = '';
        foreach ($chips as [$k, $l, $n]) $o .= '<a data-tb-swap href="' . h(sl_url(array_fill_keys(array_merge(['page', 'sel'], $drop), null) + [$param => $k === $first ? null : $k])) . '"' . ($k === $now ? ' class="on" aria-current="true"' : '') . '>' . h($l) . ($n !== '' ? '<em>' . h((string) $n) . '</em>' : '') . '</a>';
        return '<nav class="chips" aria-label="' . h($label) . '">' . $o . '</nav>';
    }

    /** Hidden fields that keep the other choices of a list when its search form is sent. */
    function ca_keep(array $names): string
    {
        $o = '';
        foreach ($names as $k) if (isset($_GET[$k]) && is_string($_GET[$k]) && $_GET[$k] !== '') $o .= '<input type="hidden" name="' . h($k) . '" value="' . h($_GET[$k]) . '">';
        return $o;
    }

    /** Search box of a list. */
    function ca_search(string $url, string $label, string $q, array $keep = [], string $name = 'q'): string
    {
        return '<form method="get" action="' . h($url) . '" role="search" data-tb-swap>' . ca_keep($keep) . '<label class="srch"><i class="ic i-search" aria-hidden="true"></i><input type="search" name="' . h($name) . '" value="' . h($q) . '" aria-label="' . h($label) . '" placeholder="' . h($label) . '" autocomplete="off" enterkeyhint="search"></label></form>';
    }

    /** One short honest empty state. */
    function ca_none(string $icon, string $title, string $sub = '', string $link = ''): string
    {
        return '<div class="none" style="flex:1"><i class="ic i-' . h($icon) . '" aria-hidden="true"></i><b>' . h($title) . '</b>' . ($sub !== '' ? '<span>' . h($sub) . '</span>' : '') . $link . '</div>';
    }

    /** Back to the list, on tablets too small for both. */
    function ca_up(): string
    {
        return '<button type="button" class="mx-ib tb-up" data-tb-list aria-label="Back to the list"><i class="ic i-left" aria-hidden="true"></i></button>';
    }

    /** Fact pairs: [[label, value, tone]]. Empty values are left out. */
    function ca_kv(array $rows, string $class = ''): string
    {
        $o = '';
        foreach ($rows as $r) if ((string) $r[1] !== '') $o .= '<div><small>' . h($r[0]) . '</small><b' . (!empty($r[2]) ? ' class="' . h($r[2]) . '"' : '') . '>' . h((string) $r[1]) . '</b></div>';
        return $o === '' ? '' : '<div class="kv ' . $class . '">' . $o . '</div>';
    }

    /** "Overdue 5 h 2 min" from sl_csLeft() as "5 h late". */
    function ca_late(array $left): array
    {
        $t = $left[0];
        if (strpos($t, 'Overdue ') === 0) $t = preg_replace('/^(\d+ (?:h|d|min)).*/', '$1', substr($t, 8)) . ' late';
        elseif (substr($t, -5) === ' left') $t = preg_replace('/^(\d+ h) 0 min/', '$1', $t);
        return [$t === '—' ? '' : $t, ['bad' => 'dn', 'warn' => 'wn'][$left[1]] ?? ''];
    }

    /** Clock of a ticket that counts now, given its two clocks: the first reply until somebody replied, then the solution. */
    function ca_clock(array $first, array $resolve): array
    {
        return ($first['met_at'] ?? '') === '' && ($first['due'] ?? '') !== '' ? $first : $resolve;
    }

    /** Where a message came in, in short words. */
    function ca_channel(string $key): string
    {
        return ['email' => 'Email', 'chat' => 'Web chat', 'portal' => 'Help form'][$key] ?? cdp_csChannels()[$key] ?? ucfirst($key);
    }

    /** Names of customers whose ticket came without one: [id => name]. */
    function ca_names(array $rows): array
    {
        $ids = array_unique(array_filter(array_map(fn($r) => $r['customer'] === 'No account' ? (int) $r['customer_id'] : 0, $rows)));
        $o = [];
        if ($ids) foreach (sl_rows("SELECT id, TRIM(CONCAT_WS(' ', fname, lname)) AS n FROM cdb_users WHERE id IN (" . implode(',', $ids) . ')') as $r) if ($r->n !== '') $o[(int) $r->id] = $r->n;
        return $o;
    }

    /** "14:05", "23 Dec, 14:05" or "23 Dec 2025" from a time in the database or one a helper wrote out. */
    function ca_when($at): string
    {
        $x = strtotime((string) $at);
        return !$x ? (string) $at : date(date('Y-m-d', $x) === date('Y-m-d') ? 'H:i' : (date('Y', $x) === date('Y') ? 'j M, H:i' : 'j M Y'), $x);
    }
}
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/tablet/care.css')) ?>">
