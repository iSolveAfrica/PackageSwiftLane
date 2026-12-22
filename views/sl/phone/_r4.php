<?php
/**
 * Shared pieces of the phone settings screens: SettingsForm, Catalog, DeliverySettings, Backups, ApiAccess, ApiMonitor,
 * SystemLogs, AiStudio and DesignSystem. Behaviour: dataJs/sl/phone/r4.js.
 */
require_once CDP_ROOT . '/helpers/sl_mx.php';
require_once CDP_ROOT . '/views/sl/data/dev_phone.php'; // sl_phSetMore(): the "..." sheet of the settings screens
$slPhone['scripts'][] = 'dataJs/sl/phone/r4.js';
if (empty($slPhone['tab'])) $slPhone['tab'] = 'Menu';
foreach (['phone-settings', 'phone-nd-dev', 'phone-r4'] as $r4c) echo '<link rel="stylesheet" href="' . h(cdp_asset('assets/swiftlane/pwa/' . $r4c . '.css')) . '">';

if (!function_exists('r4_seg')) {
    /** Text saved by the older settings endpoints is stored escaped (cdp_sanitize): show what was typed, so saving again does not escape it twice. */
    function r4_plain($v): string
    {
        return html_entity_decode((string) $v, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }

    /** Where Back goes: the settings, or the person's own menu when the settings are not open to them. */
    function r4_back($user): string
    {
        return $user->cdp_hasPermission('view_tools') ? sl_route('SettingsHub') : 'menu.php';
    }

    /** A row of links, one of them lit. $items: [[label, url, on], ...]. */
    function r4_seg(string $name, array $items, string $cls = 'mx-seg'): string
    {
        $o = '';
        foreach ($items as [$l, $u, $on]) $o .= '<a href="' . h($u) . '"' . ($on ? ' class="on" aria-current="page"' : '') . '>' . h($l) . '</a>';
        return '<nav class="' . $cls . '" aria-label="' . h($name) . '">' . $o . '</nav>';
    }

    /** Previous and next page; '' when everything is already shown. */
    function r4_pager(int $page, int $per, int $count, string $prev = 'Back', string $next = 'More'): string
    {
        $pages = max(1, (int) ceil($count / max(1, $per)));
        if ($pages < 2) return '';
        $a = fn($l, $p, $off) => $off ? '<span class="mx-btn sec r4-off" aria-hidden="true">' . h($l) . '</span>' : '<a class="mx-btn sec" href="' . h(sl_url(['page' => $p])) . '">' . h($l) . '</a>';
        return '<nav class="ph-pager" aria-label="Pages">' . $a($prev, $page - 1, $page <= 1) . '<span>Page ' . sl_num($page) . ' of ' . sl_num($pages) . '</span>' . $a($next, $page + 1, $page >= $pages) . '</nav>';
    }

    /** A switch that belongs to a form: it posts 1 or 0 under $name. */
    function r4_switch(string $name, string $label, string $help, bool $on, bool $off = false): string
    {
        $id = 'r4-' . preg_replace('/\W+/', '-', $name);
        return '<div class="mx-tg"><span class="mx-rm r4-full"><b>' . h($label) . '</b>' . ($help !== '' ? '<small>' . h($help) . '</small>' : '') . '</span><button type="button" class="mx-sw' . ($on ? ' on' : '') . '" role="switch" aria-checked="' . ($on ? 'true' : 'false') . '" aria-label="' . h($label) . '" data-input="#' . h($id) . '"' . ($off ? ' disabled' : '') . '></button>'
            . '<input type="hidden" id="' . h($id) . '" name="' . h($name) . '" value="' . ($on ? '1' : '0') . '"' . ($off ? ' disabled' : '') . '></div>';
    }

    /** Text field of a form. $a: trusted extra attributes. */
    function r4_input(string $name, string $label, string $value, string $a = '', string $help = ''): string
    {
        return '<label class="mx-f"><small>' . h($label) . '</small><input class="mx-in" name="' . h($name) . '" value="' . h($value) . '" autocomplete="off" ' . $a . '>' . ($help !== '' ? '<span class="mx-fh">' . h($help) . '</span>' : '') . '</label>';
    }

    /** Where a form says what went wrong; r4.js fills it. */
    function r4_err(): string
    {
        return '<div class="mx-ban bad" role="alert" tabindex="-1" data-r4-err hidden><i class="ic ic-sm i-alert" aria-hidden="true"></i><span></span></div>';
    }

    /** The question sheet every [data-r4-ask] control opens before it acts. */
    function r4_askSheet(): void
    {
        sl_phoneSheet('r4-ask', 'Are you sure?', '<div class="v2-shb"><b data-r4-t></b><p class="ph-ask" data-r4-x></p><div class="mx-btns"><button type="button" class="mx-btn" data-r4-yes>Continue</button><button type="button" class="mx-btn sec" data-sheet-close>Keep it as it is</button></div></div>');
    }

    /** Line chart card from real values. */
    function r4_line(string $title, string $sum, array $v, array $labels): string
    {
        $v = array_map('floatval', array_values($v));
        $n = count($v);
        if ($n < 2) return '';
        $max = max(1, max($v));
        $x = fn($i) => round(6 + $i / ($n - 1) * 318, 1);
        $y = fn($k) => round(106 - $k / $max * 88, 1);
        $p = '';
        foreach ($v as $i => $k) $p .= ($i ? ' L' : 'M') . $x($i) . ' ' . $y($k);
        $o = '<section class="mx-card v2-ch"><div class="v2-chh"><b>' . h($title) . '</b><small>' . h($sum) . '</small></div><svg class="v2-line" viewBox="0 0 330 116" preserveAspectRatio="none" role="img" aria-label="' . h($title . '. ' . $sum) . '"><line class="g" x1="0" x2="330" y1="18" y2="18"></line><line class="g" x1="0" x2="330" y1="62" y2="62"></line><line class="g" x1="0" x2="330" y1="106" y2="106"></line><path class="a" d="' . $p . ' L' . $x($n - 1) . ' 106 L6 106 Z"></path><path class="l" d="' . $p . '"></path><circle class="p" cx="' . $x($n - 1) . '" cy="' . $y($v[$n - 1]) . '" r="5"></circle></svg><div class="v2-xl">';
        foreach ($labels as $l) $o .= '<span>' . h($l) . '</span>';
        return $o . '</div></section>';
    }

    /** Name, bar and number, longest first. $rows: [[label, sub, value, share 0-100, tone], ...]. */
    function r4_bars(array $rows): string
    {
        $o = '';
        foreach ($rows as [$l, $s, $v, $w, $t]) $o .= '<div class="r4-bar"><div><b>' . h($l) . '</b><span>' . h($v) . '</span></div><span class="mx-trk"><i class="' . h($t) . '" style="width:' . (int) $w . '%"></i></span>' . ($s !== '' ? '<small>' . h($s) . '</small>' : '') . '</div>';
        return '<section class="mx-card r4-bars">' . $o . '</section>';
    }
}
