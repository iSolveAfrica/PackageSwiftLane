<?php
/**
 * Shared pieces of the money and weight forms on a phone: ShipmentForm.php, NewPackage.php, ConsolidationEdit.php.
 * Script: dataJs/sl/phone/ship_form.js. Style: assets/swiftlane/pwa/phone-r2.css.
 */
require_once __DIR__ . '/_e.php';
if (!function_exists('r2_top')) {

    /** Styles and the app bar with the More sheet. The templates load discard.js without a draft person: it asks before unsaved changes are
     *  lost but keeps no draft, because an old draft could put old prices back on a record that moved on. */
    function r2_top(string $title, string $sub, string $back, array $rows): string
    {
        return '<link rel="stylesheet" href="' . h(cdp_asset('assets/swiftlane/pwa/phone-ph-ops.css')) . '">' . sl_eTop($title, $sub, $back, $rows)
            . '<link rel="stylesheet" href="' . h(cdp_asset('assets/swiftlane/pwa/phone-r2.css')) . '">';
    }

    /** One field: label above, control below. The server's message for the field shows under it (.sl-field). */
    function r2_f(string $label, string $html, string $hint = ''): string
    {
        return '<label class="mx-f sl-field"><small>' . h($label) . '</small>' . $html . ($hint !== '' ? '<span class="r2-hint">' . h($hint) . '</span>' : '') . '</label>';
    }

    /** Text or number field. $attrs: trusted. */
    function r2_in(string $label, string $name, string $value, string $attrs = '', string $hint = '', string $cls = ''): string
    {
        return r2_f($label, '<input class="mx-in' . ($cls !== '' ? ' ' . $cls : '') . '" name="' . h($name) . '" value="' . h($value) . '"' . ($attrs !== '' ? ' ' . $attrs : '') . '>', $hint);
    }

    /** List field. $options: trusted <option> markup. */
    function r2_sel(string $label, string $name, string $options, string $attrs = ''): string
    {
        return r2_f($label, '<span class="e-sel"><select class="mx-in" name="' . h($name) . '"' . ($attrs !== '' ? ' ' . $attrs : '') . '>' . $options . '</select><i class="ic ic-sm i-down" aria-hidden="true"></i></span>');
    }

    /** <option> list from rows (objects or arrays) with id and a label column. */
    function r2_opts(iterable $rows, string $key, $cur): string
    {
        $o = '';
        foreach ($rows as $r) {
            $r = (object) $r;
            $o .= '<option value="' . (int) $r->id . '"' . ((int) $r->id === (int) $cur ? ' selected' : '') . '>' . h(str_replace('_', ' ', (string) ($r->$key ?? ''))) . '</option>';
        }
        return $o;
    }

    /** The button that shows the chosen customer and opens the search sheet. */
    function r2_who(string $label, string $current): string
    {
        global $user;
        sl_phoneSheet('r2-who', 'Choose the customer', '<div class="v2-shb"><label class="mx-f"><small>Name, locker ID, phone or e-mail</small><input class="mx-in" type="search" data-r2-q autocomplete="off" enterkeyhint="search"></label></div><div data-r2-found aria-live="polite"></div>'
            . ($user->cdp_hasPermission('add_client') ? '<div class="v2-shb"><a class="mx-btn sec" href="' . h(sl_route('AddCustomer')) . '" target="_blank">Add a new customer</a></div>' : ''));
        return '<div class="mx-f sl-field"><small id="r2-wl">' . h($label) . '</small><button type="button" class="mx-in sel r2-who" data-sheet="r2-who" data-value="" aria-haspopup="dialog" aria-labelledby="r2-wl r2-wn"><span id="r2-wn" data-r2-name>' . h($current !== '' ? $current : 'Choose a customer') . '</span><i class="ic ic-sm i-search" aria-hidden="true"></i></button></div>';
    }

    /** A row that takes a photo, a video or files. dataJs/sl/ops_forms.js writes the file names under it. */
    function r2_file(string $id, string $icon, string $label, string $empty, string $name, string $attrs): string
    {
        return '<label class="mx-row r2-file"><span class="mx-li"><i class="ic i-' . h($icon) . '" aria-hidden="true"></i></span><span class="mx-rm"><b>' . h($label) . '</b><small id="' . h($id) . '" data-empty="' . h($empty) . '">' . h($empty) . '</small></span><i class="ic ic-sm mx-ch i-plus" aria-hidden="true"></i><input class="sl-sr" type="file" name="' . h($name) . '" ' . $attrs . ' data-ops-file="#' . h($id) . '"></label>';
    }

    /** Files already on the record; the bin asks first and removes only the row, so what was typed stays. */
    function r2_files(array $files, string $del): string
    {
        global $lang;
        if (!$files) return '';
        sl_phoneSheet('r2-del', 'Delete this file?', '<div class="v2-shb"><p class="mx-note"><b data-r2-delname></b> is removed for good. This happens now, not when you save.</p><div class="mx-btns"><button type="button" class="mx-btn bad" data-r2-delgo="' . h($del) . '" data-ok="' . h($lang['message_ajax_success_delete'] ?? 'successfully deleted') . '">Delete the file</button><button type="button" class="mx-btn sec" data-sheet-close>Keep it</button></div></div>');
        $o = '';
        foreach ($files as $f) $o .= '<div class="mx-row" data-r2-frow="' . (int) $f->id . '"><a class="r2-fl" href="' . h($f->url) . '" target="_blank" rel="noopener"><span class="mx-li"><i class="ic i-paperclip" aria-hidden="true"></i></span><span class="mx-rm"><b>' . h($f->name) . '</b><small>' . h(sl_date($f->date_file)) . '</small></span></a><button type="button" class="mx-ib" data-sheet="r2-del" aria-haspopup="dialog" data-id="' . (int) $f->id . '" data-name="' . h($f->name) . '" aria-label="Delete ' . h($f->name) . '"><i class="ic ic-sm i-trash" aria-hidden="true"></i></button></div>';
        return '<section class="mx-card mx-list">' . $o . '</section>';
    }

    /** Switch row that posts name=1 when it is on. */
    function r2_tg(string $icon, string $name, string $label, string $sub, bool $on): string
    {
        return '<label class="mx-tg"><span class="mx-li"><i class="ic i-' . h($icon) . '" aria-hidden="true"></i></span><span class="mx-rm"><b>' . h($label) . '</b>' . ($sub !== '' ? '<small>' . h($sub) . '</small>' : '') . '</span><input type="checkbox" class="e-sw" name="' . h($name) . '" value="1"' . ($on ? ' checked' : '') . '></label>';
    }

    /** The record being changed: number, status and its first facts. */
    function r2_sum(array $s, int $max = 5): string
    {
        $ic = ['Customer' => 'user', 'Phone' => 'phone', 'Recipient' => 'users', 'From' => 'pin', 'To' => 'pin', 'Weight' => 'box', 'Created' => 'calendar'];
        $o = '<section class="mx-card mx-kv"><div><span><i class="ic ic-sm i-tag" aria-hidden="true"></i>' . h($s['label']) . '</span><b><span class="mono">' . h($s['track']) . '</span></b></div><div><span><i class="ic ic-sm i-activity" aria-hidden="true"></i>Status now</span><b><span class="sl-pill ' . h($s['pc']) . '">' . h(sl_eSt($s['status'])) . '</span></b></div>';
        foreach (array_slice($s['kv'], 0, $max) as $kv) $o .= sl_eKv($ic[$kv[0]] ?? 'info', (string) $kv[0], h($kv[1]));
        return $o . '</section>';
    }

    /** Bar at the bottom: one figure and the main button. */
    function r2_foot(string $label, string $value, string $button, string $attr = ''): string
    {
        return '<div class="mx-foot"><div class="b2-ft"><span><small>' . h($label) . '</small><b' . ($attr !== '' ? ' ' . $attr : '') . ' aria-live="polite">' . h($value) . '</b></span><button type="submit" class="b2-cta go">' . h($button) . '</button></div></div>';
    }
}
