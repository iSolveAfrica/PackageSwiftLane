<?php
/**
 * Shared pieces of the people, finance and HR phone screens: app bar with the More sheet, stat tiles with bars,
 * detail rows with icons, rows that open a page and confirm sheets. Markup and classes are the design's (phone-v2.css).
 */
require_once CDP_ROOT . '/helpers/sl_phone_tools.php';
if (!function_exists('sl_gTop')) {

    /** App bar: back, title, "..." with the page's own rows first. $rows: see sl_phoneSheetRow(); empty rows are skipped. */
    function sl_gTop(string $title, string $sub, string $back, array $rows = [], string $actions = ''): string
    {
        $std = [
            ['icon' => 'grid', 'label' => 'Home', 'href' => sl_route('Main')],
            ['icon' => 'search', 'label' => 'Smart search', 'href' => sl_route('LockerSearch')],
            ['icon' => 'bell', 'label' => 'Notifications', 'href' => sl_route('Notifications')],
            ['icon' => 'more', 'label' => 'Everything', 'href' => sl_phoneMenuUrl()],
            ['icon' => 'send', 'label' => 'Share', 'attrs' => 'data-mx-share="" data-title="' . h($title) . '" data-sheet-close'],
        ];
        return '<link rel="stylesheet" href="' . h(cdp_asset('assets/swiftlane/pwa/phone-g.css')) . '">' . sl_phoneTop($title, $sub, ['back' => $back], $actions . sl_phoneMore(array_merge(sl_phoneMayRows($rows), $std)));
    }

    /** Stat tile. $o: note, tone (up|warn|down), href, spark (values). */
    function sl_gKpi(string $icon, string $label, string $value, array $o = []): string
    {
        $tag = !empty($o['href']) ? 'a' : 'div';
        return '<' . $tag . ' class="mx-kt"' . ($tag === 'a' ? ' href="' . h($o['href']) . '"' : '') . '><div class="mx-kh"><span class="mx-kb"><i class="ic ic-sm i-' . h($icon) . '" aria-hidden="true"></i></span><small>' . h($label) . '</small></div><b>' . h($value) . '</b>'
            . (($o['note'] ?? '') !== '' ? '<em class="' . h($o['tone'] ?? '') . '">' . h($o['note']) . '</em>' : '') . (!empty($o['spark']) ? sl_phoneSpark((array) $o['spark']) : '') . '</' . $tag . '>';
    }

    /** One line of a detail card (.mx-kv). $html: trusted markup for the value. */
    function sl_gKv(string $icon, string $label, string $html): string
    {
        return '<div><span><i class="ic ic-sm i-' . h($icon) . '" aria-hidden="true"></i>' . h($label) . '</span><b>' . $html . '</b></div>';
    }

    /** Row that opens another page. */
    function sl_gGo(string $icon, string $label, string $sub, string $href): string
    {
        return '<a class="mx-row" href="' . h($href) . '"><span class="mx-li"><i class="ic i-' . h($icon) . '" aria-hidden="true"></i></span><span class="mx-rm"><b>' . h($label) . '</b>' . ($sub !== '' ? '<small>' . h($sub) . '</small>' : '') . '</span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></a>';
    }

    /** Confirm sheet for an action that cannot be taken back. Returns the sheet id for data-sheet. */
    function sl_gConfirm(string $id, string $title, string $text, string $button, string $url, array $params): string
    {
        $p = '';
        foreach ($params as $k => $v) $p .= ' data-p-' . h($k) . '="' . h((string) $v) . '"';
        sl_phoneSheet($id, $title, '<div class="v2-shb"><p class="mx-note">' . h($text) . '</p><div class="mx-btns"><button type="button" class="mx-btn bad" data-sl-action="' . h($url) . '"' . $p . ' data-sl-reload>' . h($button) . '</button><button type="button" class="mx-btn sec" data-sheet-close>Keep it</button></div></div>');
        return $id;
    }

    /** Section heading with plain text on the right (no link). */
    function sl_gSec(string $title, string $right = ''): string
    {
        return '<div class="mx-sec"><h2>' . h($title) . '</h2>' . ($right !== '' ? '<small>' . h($right) . '</small>' : '') . '</div>';
    }

    /** Input or textarea of a sheet form. $attrs: trusted extra attributes. */
    function sl_gIn(string $label, string $name, string $type = 'text', string $value = '', string $attrs = 'required'): string
    {
        $in = $type === 'area' ? '<div class="mx-in area"><textarea name="' . h($name) . '" rows="2" ' . $attrs . '>' . h($value) . '</textarea></div>'
            : '<div class="mx-in"><input type="' . h($type) . '" name="' . h($name) . '" value="' . h($value) . '" ' . $attrs . '></div>';
        return '<label class="mx-f"><small>' . h($label) . '</small>' . $in . '</label>';
    }

    /** Select of a sheet form. $options: value => text. */
    function sl_gSel(string $label, string $name, array $options, string $selected = '', string $empty = ''): string
    {
        $o = $empty !== '' ? '<option value="">' . h($empty) . '</option>' : '';
        foreach ($options as $v => $t) $o .= '<option value="' . h((string) $v) . '"' . ((string) $v === $selected ? ' selected' : '') . '>' . h($t) . '</option>';
        return '<label class="mx-f"><small>' . h($label) . '</small><div class="mx-in sel"><select name="' . h($name) . '" required>' . $o . '</select><i class="ic ic-sm i-down" aria-hidden="true"></i></div></label>';
    }

    /** Sheet asked before an HR action (dataJs/sl/phone_hrm.js fills and opens it). */
    function sl_gHrAsk(): void
    {
        sl_phoneSheet('hr-ask', 'Please confirm', '<form class="v2-shb" id="hr-ask-f"><p class="mx-note" id="hr-ask-t"></p><label class="mx-f" id="hr-ask-n"><small>Note</small><div class="mx-in area"><textarea rows="3" maxlength="250" id="hr-ask-v"></textarea></div></label><div class="mx-btns"><button type="submit" class="mx-btn" id="hr-ask-b">Confirm</button><button type="button" class="mx-btn sec" data-sheet-close>Go back</button></div></form>');
    }
}
