<?php
/**
 * M-AppScreens: every phone screen of the design, grouped as on the canvas, each row opening the page that
 * serves it. Same $d as the web page (app_screens.php): rows = [group, code, title, page, role, exists], device.
 * The three first groups are listed in full; the rest sit under "More groups" and open on tap (details).
 */
require_once CDP_ROOT . '/helpers/sl_mx.php';
require_once CDP_ROOT . '/views/sl/data/dev_phone.php';
$slPhone['nav'] = 'staff';
$slPhone['tab'] = 'Menu';
$groups = [];
foreach ($d['rows'] as $r) $groups[$r[0]][] = $r;
$total = count($d['rows']);
$live = count(array_filter($d['rows'], fn($r) => !empty($r[5])));
$dev = $d['device'];
// screen titles on the canvas carry sample names and numbers ("Good morning, Kofi", "SL-A240913"): show the screen name instead
$name = function (array $r): string {
    $t = (string) $r[2];
    if (preg_match('/^[A-Z]{2,3}-[A-Z]?\d/', $t)) return trim(preg_replace('/(?<!^)([A-Z])/', ' $1', substr((string) $r[1], 2)));
    return preg_replace('/,\s*\p{Lu}\p{Ll}+$/u', '', $t);
};
$roleLabel = ['public' => 'Everyone', 'staff' => 'Staff app', 'customer' => 'Customer app', 'rider' => 'Rider app'];
$roleIcon = ['customer' => 'user', 'rider' => 'scooter', 'public' => 'globe', 'staff' => 'grid'];
$groupIcon = function (string $label, array $rows) use ($roleIcon): string {
    if (stripos($label, 'developer') !== false) return 'terminal';
    if (stripos($label, 'operations') !== false) return 'plane';
    if (stripos($label, 'settings') !== false) return 'sliders';
    return $roleIcon[$rows[0][4]] ?? 'grid';
};
require_once CDP_ROOT . '/helpers/sl_phone_tools.php';
// A row is a link only when this login can really open the page: other apps' screens, refused pages and pages that need a record are listed, not linked.
$needsRecord = ['courier_view.php', 'courier_view.php?journey=1', 'courier_add_client.php?done=1', 'shipping_label.php', 'pickup_view.php', 'prealert_add.php?id=1', 'delivery_schedule.php'];
$row = function (array $r, string $label) use ($name, $roleLabel, $roleIcon, $needsRecord): string {
    $ok = !empty($r[5]);
    $why = !$ok ? '' : (in_array($r[4], ['customer', 'rider'], true) ? $roleLabel[$r[4]] : (in_array($r[3], $needsRecord, true) ? 'From a record' : (!sl_phoneMayOpen((string) $r[3]) ? 'Other access' : '')));
    $link = $ok && $why === ''; $tag = $link ? 'a' : 'div';
    $ic = stripos($label, 'developer') !== false ? 'terminal' : ($roleIcon[$r[4]] ?? 'grid');
    return '<' . $tag . ' class="mx-row"' . ($link ? ' href="' . h($r[3]) . '"' : '') . ' data-mx-menu-item><span class="mx-li"><i class="ic i-' . $ic . '" aria-hidden="true"></i></span><span class="mx-rm"><b>' . h($name($r)) . '</b><small>' . h(($roleLabel[$r[4]] ?? $r[4]) . ' · ' . $r[3]) . '</small></span><span class="mx-rr"><span class="sl-pill ' . ($link ? 'delivered' : 'pending') . '">' . ($link ? 'Open' : ($ok ? h($why) : 'Not built')) . '</span></span></' . $tag . '>';
};
$first = array_slice($groups, 0, 3, true);
$rest = array_slice($groups, 3, null, true);
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-settings.css')) ?>">
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-nd-dev.css')) ?>">
<?= sl_phoneTop('App screens', '', ['back' => sl_route('SettingsHub')], sl_phSetMore()) ?>
<main class="mx-body ndp">
<section class="mx-k c2">
<div class="mx-kt"><div class="mx-kh"><span class="mx-kb"><i class="ic ic-sm i-monitor" aria-hidden="true"></i></span><small>Phone screens</small></div><b><?= $total ?></b><em>from the design</em></div>
<div class="mx-kt"><div class="mx-kh"><span class="mx-kb"><i class="ic ic-sm i-check" aria-hidden="true"></i></span><small>Live pages</small></div><b><?= $live ?></b><em class="<?= $live === $total ? 'up' : '' ?>"><?= $live === $total ? 'all built' : ($total - $live) . ' to build' ?></em></div>
</section>
<section class="mx-card mx-list"><div class="mx-row"><span class="mx-li"><i class="ic i-<?= $dev['form'] === 'desktop' ? 'monitor' : 'phone' ?>" aria-hidden="true"></i></span><span class="mx-rm"><b>You are on <?= h($dev['label']) ?></b><small><?= !empty($dev['standalone']) ? 'Installed app' : 'Browser · the app installs from ' . h($dev['browserLabel']) ?></small></span></div></section>
<p class="mx-note">Each page opens as a phone screen on a phone, full screen in the installed app, and as a wider page on a computer. Customer and rider screens open when that person signs in, and some screens need another access level or open from a record.</p>
<div class="mx-srch"><label><i class="ic i-search" aria-hidden="true"></i><input type="search" aria-label="Find a screen or page" placeholder="Find a screen or page" data-mx-menu-q></label></div>
<?php foreach ($first as $label => $rows): ?>
<div data-mx-menu-group>
<div class="mx-sec"><h2><?= h($label) ?></h2><span><?= count($rows) ?> screens</span></div>
<section class="mx-card mx-list"><?php foreach ($rows as $r) echo $row($r, $label); ?></section>
</div>
<?php endforeach; ?>
<?php if ($rest): ?>
<?= sl_mxSec('More groups') ?>
<?php foreach ($rest as $label => $rows): ?>
<details class="mx-grp" data-mx-menu-group><summary class="mx-card nd-grp"><div class="mx-row"><span class="mx-li"><i class="ic i-<?= h($groupIcon($label, $rows)) ?>" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($label) ?></b><small><?= count($rows) ?> screens</small></span><i class="ic ic-sm mx-ch i-down" aria-hidden="true"></i></div></summary>
<section class="mx-card mx-list"><?php foreach ($rows as $r) echo $row($r, $label); ?></section></details>
<?php endforeach; ?>
<?php endif; ?>
</main>
