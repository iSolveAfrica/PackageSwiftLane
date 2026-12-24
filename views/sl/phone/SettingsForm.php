<?php
/**
 * Settings forms on a phone (settings_form.php ?f=...; also taxesadnfees.php, track_invoice.php, info_ship_default.php).
 * Same $d, endpoint and field names as the web page; the fields are only put in groups. Every field of
 * sl_settingsForms() is always sent, because the endpoints write all of their columns: a field this file does not
 * know yet lands in the last group. The one left out is track_online_shopping, which the endpoint does not save.
 */
require __DIR__ . '/_r4.php';
$form = $d['form'];
$key = $d['key'];
$canSave = $user->cdp_hasPermission('view_tools'); // what every one of these endpoints asks for
$F = $form['fields'];
if ($key === 'phones') $slPhone['cls'] .= ' one'; // one column on a tablet
if ($key === 'numbering') unset($F['track_online_shopping']);
if (isset($F['weight_p'])) $d['values']['weight_p'] = (string) ($core->weight_p_raw ?? $d['values']['weight_p']); // the stored "lb", not the "lbs" shown elsewhere: saving must not change it
$groups = [ // group => fields; [a, b] stand side by side
    'shipping_defaults' => ['What it is' => ['logistics_default1', 'packaging_default2'], 'How it travels' => ['courier_default3', 'service_default4', 'time_default5'], 'Payment and status' => ['pay_default6', 'payment_default7', 'status_default8']],
    'taxes' => ['Tax' => [['tax', 'min_cost_tax']], 'Declared value' => [['declared_tax', 'min_cost_declared_tax']], 'Insurance and customs' => [['insurance', 'c_tariffs']], 'Price and units' => [['value_weight', 'meter'], ['weight_p', 'units']]],
    'numbering' => ['Shipments' => [['prefix', 'track_digit']], 'Consolidations' => [['prefix_consolidate', 'track_consolidate']], 'Packages' => ['prefix_online_shopping'], 'Random numbers' => ['code_number', 'digit_random'], 'On the invoice' => ['signing_customer', 'signing_company', 'interms']],
    'system' => ['Company' => ['site_name', 'site_url', 'site_email', 'c_nit'], 'Phone and address' => [['c_phone', 'cell_phone'], 'c_address', ['c_city', 'c_postal'], 'c_country'], 'Customer sign-up' => ['reg_allowed', 'reg_verify', 'auto_verify', 'notify_admin', 'active_otp'], 'Lockers' => ['code_number_locker', ['prefix_locker', 'digit_random_locker'], 'locker_address']],
    'phones' => ['Riders call' => ['dispatch_phone', 'emergency_number']],
    'logo' => ['Pictures' => ['logo', 'logo_web', 'favicon'], 'Sizes in pixels' => [['thumb_w', 'thumb_h'], ['thumb_web', 'thumb_hweb']]],
    'seo' => ['Search results' => ['meta_description', 'meta_keywords'], 'When a link is shared' => ['og_title', 'og_description', 'og_type', 'og_url', 'og_image']],
][$key] ?? [];
$seen = [];
array_walk_recursive($groups, function ($k) use (&$seen) { $seen[] = $k; });
if ($rest = array_diff(array_keys($F), $seen)) $groups[$groups ? 'More' : ''] = array_values($rest);
// The longest text each column can hold, so nothing is cut off silently.
$max = [];
if ($form['source'] === 'core') foreach (sl_rows('SHOW COLUMNS FROM cdb_settings') as $c) if (preg_match('/^varchar\((\d+)\)/', (string) $c->Type, $m)) $max[$c->Field] = (int) $m[1];
$field = function (string $k) use ($F, $d, $max, $canSave): string {
    if (!isset($F[$k])) return '';
    [$label, $type] = $F[$k];
    $help = (string) ($F[$k][2] ?? '');
    $v = r4_plain($d['values'][$k] ?? '');
    $dis = $canSave ? '' : ' disabled';
    $hint = $help !== '' ? '<span class="mx-fh">' . h($help) . '</span>' : '';
    if ($type === 'yesno') return r4_switch($k, $label, str_replace(['Yes:', 'No:'], ['On:', 'Off:'], $help), $v === '1', !$canSave);
    if ($type === 'file') return '<div class="r4-pic"><span class="r4-shot"><img src="' . h($v !== '' ? 'assets/' . ltrim($v, '/') : '') . '" alt="' . h($label) . ' now"' . ($v === '' ? ' hidden' : '') . '></span><span class="mx-rm r4-full"><b>' . h($label) . '</b><small data-r4-name>' . h($help) . '</small></span>'
        . ($canSave ? '<label class="r4-pick">Change<input type="file" name="' . h($k) . '" accept="image/jpeg,image/png,image/gif" aria-label="Change the ' . h(strtolower($label)) . '" data-r4-file></label>' : '') . '</div>';
    if ($type === 'select' || $type === 'lookup') {
        $opts = $type === 'select' ? $F[$k][3] : sl_catalogLookup($F[$k][3], '', 1000);
        if ($type === 'select' && $v !== '' && !array_key_exists($v, $opts)) $opts[$v] = $v;
        $o = $type === 'lookup' || $v === '' ? '<option value="">Choose</option>' : '';
        foreach ($opts as $ov => $ol) $o .= '<option value="' . h($ov) . '"' . ((string) $ov === $v ? ' selected' : '') . '>' . h($ol) . '</option>';
        return '<label class="mx-f"><small>' . h($label) . '</small><select class="mx-in" name="' . h($k) . '"' . ($type === 'lookup' ? ' required' : '') . $dis . '>' . $o . '</select>' . $hint . '</label>';
    }
    if ($type === 'textarea') return '<label class="mx-f"><small>' . h($label) . '</small><textarea class="mx-in" name="' . h($k) . '" rows="5"' . (strpos($help, 'Required') === 0 ? ' required' : '') . $dis . '>' . h($v) . '</textarea>' . $hint . '</label>';
    $a = isset($max[$k]) ? 'maxlength="' . $max[$k] . '"' : '';
    if ($type === 'number') $a = in_array($k, ['track_digit', 'track_consolidate', 'digit_random', 'digit_random_locker'], true) ? 'type="number" inputmode="numeric" min="1" max="10" step="1"' : 'type="number" inputmode="decimal" step="any" min="0"';
    if ($type === 'email') $a .= ' type="email" inputmode="email" autocapitalize="none"';
    if (preg_match('/url|og_image/', $k)) $a .= ' inputmode="url" autocapitalize="none" spellcheck="false"';
    if (preg_match('/phone|emergency/', $k)) $a .= ' type="tel" maxlength="20" inputmode="tel"';
    if (strpos($help, 'Required') === 0) $a .= ' required';
    if ($type === 'password') { $v = ''; $a .= ' type="password" autocomplete="new-password"'; } // a saved secret never goes to the phone
    return '<label class="mx-f"><small>' . h($label) . '</small><input class="mx-in" name="' . h($k) . '" value="' . h($v) . '" ' . $a . $dis . '>' . $hint . '</label>';
};
?>
<?= sl_phoneTop($form['title'], '', ['back' => r4_back($user)], sl_phSetMore('Open the full page', '', $user->cdp_hasPermission('view_tools') ? [['icon' => 'search', 'label' => 'Find a setting', 'href' => 'settings_search.php']] : [])) ?>
<form class="r4-form" data-sl-form<?= $key === 'logo' ? ' data-sl-reload enctype="multipart/form-data"' : '' ?> action="<?= h($form['endpoint']) ?>" method="post" autocomplete="off">
<input type="hidden" name="save_config" value="1"><input type="hidden" name="id" value="1">
<main class="mx-body ndp">
<?php if ($canSave) include __DIR__ . '/_discard.php'; ?>
<?php if (count($d['siblings']) > 1) echo r4_seg('Settings forms', array_map(fn($k, $f) => [$f['title'], 'settings_form.php?f=' . $k, $k === $key], array_keys($d['siblings']), $d['siblings'])); ?>
<?php if ($key !== 'phones'): ?><p class="mx-note"><?= h($form['lede']) ?>.</p><?php endif; ?>
<?php if (!$canSave): ?><div class="mx-ban info"><i class="ic ic-sm i-lock" aria-hidden="true"></i><span>You can read these settings. Someone with access to all settings can change them.</span></div><?php endif; ?>
<?= r4_err() ?>
<?php foreach ($groups as $name => $rows):
    $plain = $tog = $pic = '';
    foreach ($rows as $r) {
        if (is_array($r)) { $plain .= '<div class="mx-two">' . implode('', array_map($field, $r)) . '</div>'; continue; }
        $t = $F[$r][1] ?? '';
        if ($t === 'yesno') $tog .= $field($r); elseif ($t === 'file') $pic .= $field($r); else $plain .= $field($r);
    }
    if ($name !== '') echo sl_mxSec($name);
    if ($tog !== '') echo '<section class="mx-card mx-tgs">' . $tog . '</section>';
    if ($pic !== '') echo '<section class="mx-card">' . $pic . '</section>';
    if ($plain !== '') echo '<section class="mx-card mx-form">' . $plain . '</section>';
endforeach; ?>
<?php if ($key === 'taxes'): ?><p class="mx-note">Tax, insurance, the price and the divisor must be more than 0 to save.</p><?php endif; ?>
</main>
<?php if ($canSave): ?><div class="mx-foot"><div class="r4-foot"><button type="submit" class="mx-btn"><i class="ic ic-sm i-check" aria-hidden="true"></i>Save changes</button></div></div><?php endif; ?>
</form>
