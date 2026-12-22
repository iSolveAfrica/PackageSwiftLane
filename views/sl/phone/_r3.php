<?php
/**
 * Form fields of the customer, staff, roles and price list phone screens (CustomerEdit, InviteStaff, StaffEdit, StaffPermissions,
 * CsCustomer, BalanceDetail, FinancialSheet) and their stylesheet. The boxes are the design's .mx-f / .mx-in.
 */
require_once __DIR__ . '/_g.php';
if (!function_exists('r3_in')) {
    /** Labelled input. $attrs: trusted extra attributes; $hint: small text under the box. */
    function r3_in(string $label, string $name, $value = '', string $type = 'text', string $attrs = '', string $hint = ''): string
    {
        return '<label class="mx-f"><small>' . h($label) . '</small><input class="mx-in" type="' . h($type) . '" name="' . h($name) . '" value="' . h((string) $value) . '" ' . $attrs . '>' . ($hint !== '' ? '<small class="r3-hint">' . h($hint) . '</small>' : '') . '</label>';
    }

    /** Labelled select. $options: value => text; a stored value that is not in the list is kept as its own option. */
    function r3_sel(string $label, string $name, array $options, $selected = '', string $empty = '', string $attrs = ''): string
    {
        $selected = (string) $selected;
        $o = $empty !== '' ? '<option value="">' . h($empty) . '</option>' : '';
        if ($selected !== '' && !array_key_exists($selected, $options)) $options[$selected] = $selected;
        foreach ($options as $v => $t) $o .= '<option value="' . h((string) $v) . '"' . ((string) $v === $selected ? ' selected' : '') . '>' . h($t) . '</option>';
        return '<label class="mx-f"><small>' . h($label) . '</small><select class="mx-in" name="' . h($name) . '" ' . $attrs . '>' . $o . '</select></label>';
    }

    /** Switch row that writes 1 / 0 into a hidden field of the form. */
    function r3_switch(string $label, string $sub, string $name, bool $on, string $id): string
    {
        return '<div class="mx-tg"><span class="mx-rm"><b>' . h($label) . '</b>' . ($sub !== '' ? '<small>' . h($sub) . '</small>' : '') . '</span><button type="button" class="mx-sw' . ($on ? ' on' : '') . '" role="switch" aria-checked="' . ($on ? 'true' : 'false') . '" aria-label="' . h($label) . '" data-input="#' . h($id) . '"></button><input type="hidden" name="' . h($name) . '" id="' . h($id) . '" value="' . ($on ? 1 : 0) . '"></div>';
    }

    /** Sheet with one photo field and a preview; saves on its own. $hidden: name => value. $current: photo on file or ''. */
    function r3_photoSheet(string $id, string $title, string $action, string $field, array $hidden, string $current, string $note): void
    {
        $f = '';
        foreach ($hidden as $k => $v) $f .= '<input type="hidden" name="' . h($k) . '" value="' . h((string) $v) . '">';
        sl_phoneSheet($id, $title, '<form class="v2-shb" data-sl-form data-sl-reload action="' . h($action) . '" method="post" enctype="multipart/form-data">' . $f
            . '<div class="r3-prev"' . ($current === '' ? ' hidden' : '') . '><img src="' . h($current !== '' ? $current : 'data:image/gif;base64,R0lGODlhAQABAAAAACw=') . '" alt="' . h($title) . '" data-r3-prev></div>'
            . '<p class="mx-note" data-r3-note>' . h($note) . '</p>'
            . '<label class="mx-btn sec r3-file"><i class="ic ic-sm i-upload" aria-hidden="true"></i><span>Choose or take a photo</span><input type="file" name="' . h($field) . '" accept="image/jpeg,image/png,image/gif,image/webp" required data-r3-file></label>'
            . '<div class="mx-btns"><button type="submit" class="mx-btn" disabled data-r3-save>Save photo</button><button type="button" class="mx-btn sec" data-sheet-close>Cancel</button></div></form>');
    }
}
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-ph-people.css')) ?>">
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-r3.css')) ?>">
