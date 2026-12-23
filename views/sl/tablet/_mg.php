<?php
/** Shared pieces of the tablet screens for managers, people, checks and settings. */
if (!function_exists('mg_css')) {
    function mg_css(): string
    {
        return '<link rel="stylesheet" href="' . h(cdp_asset('assets/swiftlane/pwa/tablet/manage.css')) . '">';
    }

    /** The bar of a screen whose figures and buttons follow the filter: it is renewed together with the list. */
    function mg_top(string ...$bar): string
    {
        return '<div class="mg-tp" data-tb-part="top">' . sl_tabletTop(...$bar) . '</div>';
    }

    /**
     * One row: icon (or initials when $o['ini'] is set), title, small line and what stands on the right.
     * $o: href, attrs (trusted), tone (plain|blue|green|red), pill [word, class], right (trusted), on, wrap, ini, mono.
     */
    function mg_row(string $icon, string $title, string $sub = '', array $o = []): string
    {
        $href = (string) ($o['href'] ?? '');
        $tag = $href !== '' ? 'a' : (!empty($o['button']) ? 'button' : 'div');
        $right = $o['right'] ?? (!empty($o['pill']) ? '<span class="sl-pill ' . h($o['pill'][1]) . '">' . h($o['pill'][0]) . '</span>' : ($href !== '' ? '<i class="ic ic-sm i-right mg-go" aria-hidden="true"></i>' : ''));
        return '<' . $tag . ($tag === 'button' ? ' type="button"' : '') . ' class="lr' . (!empty($o['on']) ? ' on' : '') . ($tag === 'div' ? ' still' : '') . '"' . ($href !== '' ? ' href="' . h($href) . '"' : '') . (!empty($o['on']) ? ' aria-current="true"' : '') . (isset($o['attrs']) ? ' ' . $o['attrs'] : '') . '>'
            . (isset($o['ini']) ? '<span class="av" aria-hidden="true">' . h($o['ini']) . '</span>' : ($icon !== '' ? '<span class="gi ' . h($o['tone'] ?? '') . '"><i class="ic i-' . h($icon) . '" aria-hidden="true"></i></span>' : ''))
            . '<span class="tx' . (!empty($o['wrap']) ? ' wr' : '') . '"><b' . (!empty($o['mono']) ? ' class="mono"' : '') . '>' . h($title) . '</b>' . ($sub !== '' ? '<small>' . h($sub) . '</small>' : '') . '</span>' . $right . '</' . $tag . '>';
    }

    /** A panel with a heading and rows. $link: [word, address, attributes]. $class places it in a .g grid. */
    function mg_card(string $title, string $rows, string $class = '', array $link = [], string $right = ''): string
    {
        return '<article class="pn clip ' . h($class) . '"><div class="ph in"><h2>' . h($title) . '</h2>' . $right . ($link && $link[1] !== '' ? '<a class="lk" href="' . h($link[1]) . '" ' . ($link[2] ?? '') . '>' . h($link[0]) . '</a>' : '') . '</div><div class="mg-rows">' . $rows . '</div></article>';
    }

    /** Facts under each other in columns: [[label, value, trusted html instead]]. Empty values are left out. */
    function mg_kv(array $rows, string $class = ''): string
    {
        $o = '';
        foreach ($rows as $r) if ($r && (($r[1] ?? '') !== '' || isset($r[2]))) $o .= '<div><small>' . h($r[0]) . '</small><b>' . ($r[2] ?? h((string) $r[1])) . '</b></div>';
        return $o === '' ? '' : '<div class="kv ' . h($class) . '">' . $o . '</div>';
    }

    /** Choices above a list: [[label, address, chosen, count or null]]. */
    function mg_chips(array $items, string $label, string $class = ''): string
    {
        $o = '';
        foreach ($items as [$l, $u, $on, $n]) $o .= '<a data-tb-swap href="' . h($u) . '"' . ($on ? ' class="on" aria-current="true"' : '') . '>' . h($l) . ($n !== null ? '<em>' . sl_num($n) . '</em>' : '') . '</a>';
        return '<nav class="chips ' . $class . '" aria-label="' . h($label) . '">' . $o . '</nav>';
    }

    /** The search field of a list; $keep: other parts of the address. */
    function mg_search(string $page, string $label, string $q, array $keep = [], string $name = 'q'): string
    {
        $o = '<form method="get" action="' . h($page) . '" role="search" data-tb-swap>';
        foreach ($keep as $k => $v) if ((string) $v !== '') $o .= '<input type="hidden" name="' . h($k) . '" value="' . h((string) $v) . '">';
        return $o . '<label class="srch"><i class="ic i-search" aria-hidden="true"></i><input type="search" name="' . h($name) . '" value="' . h($q) . '" aria-label="' . h($label) . '" placeholder="' . h($label) . '" autocomplete="off" enterkeyhint="search"></label></form>';
    }

    /** Two or three pages of one subject in the bar: [[label, address, chosen]]. */
    function mg_seg(array $items, string $label): string
    {
        $o = '';
        foreach ($items as [$l, $u, $on]) $o .= '<a href="' . h($u) . '"' . ($on ? ' class="on" aria-current="page"' : '') . '>' . h($l) . '</a>';
        return '<nav class="mg-seg" aria-label="' . h($label) . '">' . $o . '</nav>';
    }

    function mg_none(string $icon, string $title, string $text = '', string $action = ''): string
    {
        return '<div class="none"><i class="ic i-' . h($icon) . '" aria-hidden="true"></i><b>' . h($title) . '</b>' . ($text !== '' ? '<span>' . h($text) . '</span>' : '') . $action . '</div>';
    }

    /** Back to the list on small tablets. */
    function mg_up(): string
    {
        return '<button type="button" class="mx-ib tb-up" data-tb-list aria-label="Back to the list"><i class="ic i-left" aria-hidden="true"></i></button>';
    }

    /** The More button with rows for the pages this person may open. */
    function mg_more(array $rows, string $extra = ''): string
    {
        require_once CDP_ROOT . '/helpers/sl_phone_tools.php';
        $rows = sl_phoneMayRows(array_filter($rows));
        if (!$rows && $extra === '') return '';
        sl_phoneSheet('more', 'More actions', $extra . implode('', array_map('sl_phoneSheetRow', $rows)));
        return sl_tabletIcon('more', 'More actions', '', 'data-sheet="more" aria-haspopup="dialog"');
    }

    /** Address of a page this person may open, or ''. */
    function mg_may(string $url): string
    {
        require_once CDP_ROOT . '/helpers/sl_phone_tools.php';
        return $url !== '' && $url !== '#' && sl_phoneMayOpen($url) ? $url : '';
    }
}
