<?php
/** T-FindSetting: one search over every setting this person may open. $d = views/sl/data/settings_search.php; matching while typing: dataJs/sl/phone/set_search.js. ?g= shows one part. */
require_once CDP_ROOT . '/views/sl/data/dev_phone.php';
require_once CDP_ROOT . '/views/sl/phone/_desk.php';
require_once __DIR__ . '/_mg.php';
array_push($slPhone['scripts'], 'dataJs/sl/phone/set_search.js');
$hub = $user->cdp_hasPermission('view_tools') ? sl_route('SettingsHub') : '';
foreach (['rows', 'often'] as $k) $d[$k] = array_values(array_filter($d[$k], fn($x) => $x['href'] === '' || sl_phoneMayOpen($x['href'])));
$say = fn(string $t) => str_replace(['Appearance · only this phone', ' & '], ['Appearance, only for you', ' and '], $t);
foreach ($d['rows'] as $i => $x) { $d['rows'][$i]['d'] = $say($x['d']); $d['rows'][$i]['t'] = $say($x['t']); }
$n = count($d['rows']);
sl_deskAppearance();
$parts = array_count_values(array_column($d['rows'], 'd'));
arsort($parts);
$parts = array_filter($parts, fn($c) => $c > 2);
$g = is_string($_GET['g'] ?? null) && isset($parts[$_GET['g']]) ? $_GET['g'] : '';
$show = $g === '' ? $d['rows'] : array_values(array_filter($d['rows'], fn($x) => $x['d'] === $g));
$row = fn(array $x, string $sub, string $tone) => mg_row($x['icon'], $x['t'], $sub, $x['sheet'] !== '' ? ['button' => true, 'tone' => $tone, 'attrs' => 'data-sheet="' . h($x['sheet']) . '" aria-haspopup="dialog"', 'right' => '<i class="ic ic-sm i-right mg-go" aria-hidden="true"></i>'] : ['href' => $x['href'], 'tone' => $tone]);
$chips = [['All', sl_url(['g' => null, 'q' => null]), $g === '', $n]];
foreach (array_slice($parts, 0, 9, true) as $l => $c) $chips[] = [$l, sl_url(['g' => $l, 'q' => null]), $l === $g, $c];
?>
<?= mg_css() ?>
<?= sl_tabletTop('Find a setting', sl_num($n) . ' settings', $hub !== '' ? '<a class="tbtn" href="' . h($hub) . '"><i class="ic i-cog" aria-hidden="true"></i>All pages</a>' : '') ?>
<main class="tc fit"><div class="mg-big"><label class="srch"><i class="ic i-search" aria-hidden="true"></i><input type="search" id="ss-q" aria-label="Search every setting" placeholder="Dark, price, message" value="<?= h($d['q']) ?>" autocomplete="off" autocapitalize="off" enterkeyhint="search"></label></div>
<div data-tb-part="chips"><?= mg_chips($chips, 'Parts', 'mg-nav') ?></div>
<div class="mg-find2"><section class="pn tl" aria-label="Settings"><div class="rows">
<div id="ss-hits" hidden><h2 class="mg-t mg-hit" id="ss-n" role="status"></h2><div class="mg-two mg-hits" id="ss-list" aria-labelledby="ss-n"></div></div>
<div id="ss-none" hidden><?= mg_none('search', 'No setting has those words', 'Try one simple word, like colour or price.') ?></div>
<div id="ss-idle"><div data-tb-part="list" class="mg-two"><?php foreach ($show as $x) echo $row($x, $x['d'], 'plain'); ?></div></div></div></section>
<?php if ($d['often']): ?><?= mg_card('You often change', implode('', array_map(fn($x) => $row($x, sl_num($x['n']) . ' times in 6 months', ''), $d['often'])), 'mg-fit') ?><?php endif; ?></div>
<script type="application/json" id="ss-data"><?= json_encode($d['rows'], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script></main>
