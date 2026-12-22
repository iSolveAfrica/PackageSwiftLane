<?php
/**
 * The "..." button of the messages, support, chat, notice and file screens. Include once, then print
 * na_more([rows of this screen]) as the actions of sl_phoneTop(). Shared rows: Notifications, Full menu,
 * Share, Open the full page (dark mode and Mr. GEE are added by sl_phoneMore()).
 * Also loads the confirm sheet script (dataJs/sl/phone/na_sheet.js).
 */
require_once CDP_ROOT . '/helpers/sl_phone_tools.php';
if (!function_exists('na_more')) {
    function na_more(array $rows = [], bool $web = true): string
    {
        $rows = sl_phoneMayRows($rows);
        $rows[] = ['icon' => 'bell', 'label' => 'Notifications', 'href' => sl_route('MyNotifications')];
        $rows[] = ['icon' => 'grid', 'label' => 'Everything', 'sub' => 'The full menu', 'href' => sl_phoneMenuUrl()];
        $rows[] = ['icon' => 'send', 'label' => 'Share this screen', 'attrs' => 'data-na-share data-sheet-close'];
        if ($web) $rows[] = ['icon' => 'ext', 'label' => 'Open the full page', 'sub' => 'The computer version', 'href' => sl_url(['view' => 'web'])];
        return sl_phoneMore($rows);
    }
    /** KPI tile with real history under it; $href makes the tile a link, $fin marks a money tile. */
    function na_kpi(string $icon, string $label, string $value, array $hist = [], string $note = '', string $href = '', bool $fin = false, string $trend = ''): string
    {
        $t = $href !== '' ? 'a' : 'div';
        return '<' . $t . ' class="mx-kt' . ($fin ? ' fin' : '') . '"' . ($href !== '' ? ' href="' . h($href) . '"' : '') . '><div class="mx-kh"><span class="mx-kb"><i class="ic ic-sm i-' . h($icon) . '" aria-hidden="true"></i></span><small>' . h($label) . '</small></div><b>' . h($value) . '</b>'
            . ($note !== '' ? '<em class="' . h($trend) . '">' . h($note) . '</em>' : '') . sl_phoneSpark($hist) . '</' . $t . '>';
    }
    /** A count for each of the last $n days: $sql gives d (date) and n, with :f = the first day. */
    function na_daily(string $table, string $sql, int $n = 8, array $bind = []): array
    {
        if (!sl_tableExists($table)) return [];
        $m = [];
        foreach (sl_rows($sql, [':f' => date('Y-m-d', strtotime('-' . ($n - 1) . ' days'))] + $bind) as $r) $m[(string) $r->d] = (float) $r->n;
        $out = [];
        for ($i = $n - 1; $i >= 0; $i--) $out[] = $m[date('Y-m-d', strtotime("-$i days"))] ?? 0;
        return $out;
    }
}
$slPhone['scripts'][] = 'dataJs/sl/phone/na_sheet.js';
