<?php
/**
 * T-Settings: every settings page this person may open, and the chosen one working beside the list in a frame.
 * Groups: views/sl/phone/_sethub.php. The exchange rate posts to ajax/tools/config_general_ajax.php with the fields of the web form.
 */
require_once CDP_ROOT . '/helpers/sl_mx.php';
require_once CDP_ROOT . '/views/sl/data/dev_phone.php';
require_once CDP_ROOT . '/views/sl/phone/_desk.php';
require_once CDP_ROOT . '/helpers/finance_switch.php';
require_once __DIR__ . '/_mg.php';
$finOn = cdp_financeEnabled();
$s = $d['s'];
$slPhone['nav'] = 'staff';
array_push($slPhone['scripts'], 'dataJs/sl/phone/settings.js', 'dataJs/sl/tablet/manage.js');
require CDP_ROOT . '/views/sl/phone/_sethub.php';
$say = ['Rates & tariffs' => 'Rates', 'Staff & permissions' => 'Staff and permissions', 'Maps & addresses' => 'Maps and addresses', 'Email, SMS and WhatsApp setup' => 'Email, SMS and WhatsApp'];
$subs = ['Air, sea, finance, Mr. GEE, loyalty on/off' => 'Parts of the app, on or off', 'SMTP, Hubtel, WhatsApp' => 'How messages are sent'];
$seen = []; $first = '';
$li = function (string $ic, string $t, string $sub, string $href) use (&$seen, &$first): string {
    $seen[$href] = 1; $on = $first === ''; if ($on) $first = $href;
    return mg_row(preg_replace('/^i-/', '', $ic), $t, $sub, ['href' => $href, 'tone' => 'plain', 'on' => $on, 'attrs' => 'data-tb-frame="set" data-v2-item=""']);
};
$out = '';
foreach ($groups as $label => $items) {
    $o = '';
    foreach ($items as $i) if ($i[4] && sl_phoneMayOpen($i[3])) $o .= $li($i[0], $say[$i[1]] ?? $i[1], $subs[$i[2]] ?? $i[2], $i[3]);
    if ($o !== '') $out .= '<div class="mg-grp"><h3>' . h($label) . '</h3>' . $o . '</div>';
}
foreach ($d['sets'] as $g) {
    $o = '';
    foreach ($g['items'] as $i) if (!isset($seen[$i['href']])) $o .= $li($g['icon'], str_replace(' & ', ' and ', $i['t']), str_replace(' & ', ' and ', $i['d']), $i['href']);
    if ($o !== '') $out .= '<div class="mg-grp"><h3>' . h(str_replace(' & ', ' and ', $g['label'])) . '</h3>' . $o . '</div>';
}
require_once CDP_ROOT . '/helpers/sl_setup_checks.php';
$warn = '';
foreach (sl_setupChecks($core) as [$ck, $ct, $cx, $ch, $cl]) $warn .= sl_phoneMayOpen($ch) ? mg_row('alert', $ct, $cx, ['href' => $ch, 'wrap' => true, 'attrs' => 'data-tb-frame="set"']) : mg_row('alert', $ct, $cx, ['wrap' => true]);
$edit = !empty($d['canEdit']);
if ($edit) {
    $f = '';
    foreach (['language', 'timezone', 'cformat', 'currency', 'for_currency', 'for_symbol', 'for_decimal'] as $k) $f .= '<input type="hidden" name="' . h($k) . '" value="' . h((string) ($s->$k ?? '')) . '">';
    $log = $d['rateLog'][0] ?? null;
    sl_phoneSheet('rate', 'Exchange rate', '<div class="v2-shb"><form data-sl-form data-sl-reload action="ajax/tools/config_general_ajax.php" method="post" class="mx-form">' . $f . '<label class="mx-f"><small>One US dollar in ' . h($s->currency ?? 'local money') . '</small><input class="mx-in" name="exchange_rate" inputmode="decimal" autocomplete="off" value="' . h((string) ($s->exchange_rate ?? '')) . '"></label>' . ($log ? '<p class="mx-note">Last change ' . h($log['what'] . ' by ' . $log['who'] . ' ' . $log['when']) . '</p>' : '') . '<button class="mx-btn" type="submit">Save rate</button></form></div>');
}
$mine = mg_may('workspace.php?tab=settings');
$find = mg_may('settings_search.php');
?>
<?= mg_css() ?>
<?= sl_tabletTop('Settings', 'For the whole company', ($find !== '' ? sl_tabletIcon('search', 'Find a setting', $find) : '') . ($edit ? '<button type="button" class="tbtn" data-sheet="rate" aria-haspopup="dialog"><i class="ic i-dollar" aria-hidden="true"></i>' . ((float) ($s->exchange_rate ?? 0) > 0 ? '$1 is ' . h(rtrim(rtrim(number_format((float) $s->exchange_rate, 2), '0'), '.')) : 'Exchange rate') . '</button>' : '') . ($mine !== '' ? '<a class="tbtn" href="' . h($mine) . '"><i class="ic i-user" aria-hidden="true"></i>My preferences</a>' : '')) ?>
<main class="tc fit"><div class="sp2 mg-set"><section class="pn tl" aria-label="Settings"><div class="top"><label class="srch"><i class="ic i-search" aria-hidden="true"></i><input type="search" aria-label="Search settings" placeholder="Search settings" autocomplete="off" data-v2-filter="#set-list" data-v2-none="#set-none"></label></div>
<div class="rows" id="set-list"><?= $warn !== '' ? '<div class="mg-grp0">' . $warn . '</div>' : '' ?><?= $out ?><div id="set-none" hidden><?= mg_none('search', 'No page with that name', '', $find !== '' ? '<a class="tbtn" href="' . h($find) . '">Search every setting</a>' : '') ?></div><?= $out === '' ? mg_none('lock', 'No settings for your role') : '' ?></div></section>
<section class="pn clip mg-frame has" aria-label="The chosen setting"><button type="button" class="mx-ib tb-up" data-tb-list aria-label="Back to the list"><i class="ic i-left" aria-hidden="true"></i></button><?= sl_tabletFrame('set', $first, 'The chosen setting') ?></section></div></main>
