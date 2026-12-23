<?php
/**
 * M-Settings: every settings area as grouped rows. Same $d as the web hub (views/sl/data/settings_hub.php).
 * The design's three groups come first (each row only when the person may open that page), then
 * every other setting of the web index. The exchange rate is edited in place through the web hub's own
 * endpoint (ajax/tools/config_general_ajax.php, same field names; the other fields go back unchanged).
 */
require_once CDP_ROOT . '/helpers/sl_mx.php';
require_once CDP_ROOT . '/views/sl/data/dev_phone.php'; // sl_phSetMore(): the "..." sheet of the settings screens
require_once CDP_ROOT . '/views/sl/phone/_desk.php'; // the Appearance sheet: theme, text size, movement, contrast
require_once CDP_ROOT . '/helpers/finance_switch.php';
$finOn = cdp_financeEnabled();
$s = $d['s'];
$slPhone['nav'] = 'staff';
$slPhone['tab'] = 'Menu';
$slPhone['scripts'][] = 'dataJs/sl/phone/settings.js';
require __DIR__ . '/_sethub.php'; // every group with the pages this person may open
sl_deskAppearance();
$sheetRow = fn($icon, $t, $sub, $cls = '') => '<button type="button" class="' . trim($cls . ' mx-row') . '" data-sheet="appearance" aria-haspopup="dialog" data-mx-menu-item><span class="mx-li"><i class="ic i-' . $icon . '" aria-hidden="true"></i></span><span class="mx-rm"><b>' . h($t) . '</b><small>' . h($sub) . '</small></span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></button>';
$row = fn($icon, $t, $sub, $href) => '<a class="mx-row" href="' . h($href) . '" data-mx-menu-item><span class="mx-li"><i class="ic ' . h($icon) . '" aria-hidden="true"></i></span><span class="mx-rm"><b>' . h($t) . '</b>' . ($sub !== '' ? '<small>' . h($sub) . '</small>' : '') . '</span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></a>';
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-settings.css')) ?>">
<?= sl_phoneTop('Settings', '', ['back' => 'menu.php'], sl_phSetMore('Open the full page', '', [['icon' => 'search', 'label' => 'Find a setting', 'sub' => 'Search every setting and field', 'href' => 'settings_search.php']])) ?>
<main class="mx-body">
<?php require_once CDP_ROOT . '/helpers/sl_setup_checks.php'; foreach (sl_setupChecks($core) as [$ck, $ct, $cx, $ch, $cl]): ?><<?= sl_phoneTag($ch) ?> class="mx-ban warn"><i class="ic ic-sm i-alert" aria-hidden="true"></i><span><b><?= h($ct) ?>.</b> <?= h($cx) ?> <?php if (sl_phoneMayOpen($ch)): ?><u><?= h($cl) ?></u><?php endif; ?></span></<?= sl_phoneTagEnd($ch) ?>><?php endforeach; ?>
<div class="mx-srch"><label><i class="ic i-search" aria-hidden="true"></i><input type="search" aria-label="Search settings" placeholder="Search <?= (int) $d['allN'] ?> settings" data-mx-menu-q></label></div>
<div data-mx-menu-group><?= $sheetRow('moon', 'Appearance', 'Light, dark or match the device', 'mx-card') ?></div>
<?php foreach ($groups as $label => $items): $items = array_filter($items, fn($i) => $i[4] && sl_phoneMayOpen($i[3])); if (!$items) continue; ?>
<div data-mx-menu-group>
<div class="mx-sec"><h2><?= h($label) ?></h2></div>
<section class="mx-card mx-list"><?php foreach ($items as $i) echo $row($i[0], $i[1], $i[2], $i[3]); ?><?= $label === 'Find and tidy' ? $sheetRow('eye', 'Reading and comfort', 'Text size, motion, glare') : '' ?></section>
</div>
<?php endforeach; ?>
<?php if (!empty($d['canEdit'])): ?>
<div class="mx-sec"><h2>Money</h2></div>
<form data-sl-form data-sl-reload action="ajax/tools/config_general_ajax.php" method="post">
<div class="mx-card mx-form">
<?php foreach (['language', 'timezone', 'cformat', 'currency', 'for_currency', 'for_symbol', 'for_decimal'] as $k): ?><input type="hidden" name="<?= h($k) ?>" value="<?= h($s->$k ?? '') ?>"><?php endforeach; ?>
<label class="mx-f"><small>USD → <?= h($s->currency ?? 'local') ?> rate</small><input class="mx-in" name="exchange_rate" inputmode="decimal" autocomplete="off" value="<?= h($s->exchange_rate ?? '') ?>"></label>
<?php if (!empty($d['rateLog'][0])): ?><p class="mx-note">Last change <?= h($d['rateLog'][0]['what']) ?> by <?= h($d['rateLog'][0]['who']) ?> <?= h($d['rateLog'][0]['when']) ?>.</p><?php endif; ?>
<button class="mx-btn" type="submit">Save rate</button>
</div>
</form>
<?php endif; ?>
<div class="mx-sec"><h2>Everything else</h2></div>
<?php foreach ($d['sets'] as $g): ?>
<details class="mx-grp" data-mx-menu-group><summary><span><?= h($g['label']) ?></span><small><?= count($g['items']) ?></small><i class="ic ic-sm i-down" aria-hidden="true"></i></summary><section class="mx-card mx-list">
<?php foreach ($g['items'] as $i) echo $row($g['icon'], $i['t'], $i['d'], $i['href']); ?>
</section></details>
<?php endforeach; ?>
</main>
