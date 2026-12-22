<?php
/** M-SetSearch: find a setting. $d = views/sl/data/settings_search.php; matching as you type in dataJs/sl/phone/set_search.js. */
require_once CDP_ROOT . '/views/sl/data/dev_phone.php';
require_once __DIR__ . '/_desk.php';
$slPhone['tab'] = 'Menu';
$slPhone['scripts'][] = 'dataJs/sl/phone/set_search.js';
$hub = $user->cdp_hasPermission('view_tools') ? sl_route('SettingsHub') : '';
foreach (['rows', 'often'] as $k) $d[$k] = array_values(array_filter($d[$k], fn($x) => $x['href'] === '' || sl_phoneMayOpen($x['href'])));
$n = count($d['rows']);
sl_deskAppearance();
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-o.css')) ?>">
<?= sl_phoneTop('Find a setting', '', ['back' => $hub ?: 'menu.php'], sl_deskMore($hub ? [['icon' => 'cog', 'label' => 'All settings', 'href' => $hub]] : [])) ?>
<main class="mx-body">
<div class="mx-srch"><label><i class="ic i-search" aria-hidden="true"></i><input type="search" id="ss-q" aria-label="Search <?= $n ?> settings" placeholder="Search <?= $n ?> settings" value="<?= h($d['q']) ?>" autocomplete="off" autocapitalize="off" enterkeyhint="search"></label></div>
<div class="v2-rest" id="ss-hits" hidden><div class="mx-sec"><h2 id="ss-n" role="status"></h2></div><section class="mx-card mx-list o-wrap" id="ss-list" aria-labelledby="ss-n"></section></div>
<div id="ss-none" hidden><?= sl_mxEmpty('search', 'No setting has those words', 'Try one simple word, like colour, price or message. You only see settings you may open.') ?></div>
<div class="v2-rest" id="ss-idle">
<?php if ($d['often']): ?><?= sl_mxSec('You often change') ?>
<section class="mx-card mx-list o-wrap"><?php foreach ($d['often'] as $x) echo sl_mxRow($x['icon'], $x['t'], 'Changed ' . sl_num($x['n']) . ' times in the last 6 months', '', $x['href']); ?></section>
<?php else: ?><p class="mx-note">Type what you want to change, such as dark, logo or exchange rate. Settings you change often will show here.</p><?php endif; ?>
<?php if ($hub): ?><section class="mx-card mx-list"><?= sl_mxRow('cog', 'All settings', 'Every group, one under the other', '', $hub) ?></section><?php endif; ?>
</div>
<script type="application/json" id="ss-data"><?= json_encode($d['rows'], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
</main>
