<?php
/**
 * M-LoginPics (login_settings.php?pics=1): the pictures behind each sign-in page. Same slides as the web page. Saves through
 * ajax/sl/login_settings_ajax.php (upload, slidepages, toggle, page, delete, reset) in dataJs/sl/phone/login_pics.js.
 */
require_once CDP_ROOT . '/views/sl/data/dev_phone.php';
$slPhone['tab'] = 'Menu';
$slPhone['scripts'][] = 'dataJs/sl/phone/na_sheet.js';
$slPhone['scripts'][] = 'dataJs/sl/phone/login_pics.js';
$ep = 'ajax/sl/login_settings_ajax.php';
$keys = ['login', 'register', 'otp', 'forgot'];
$tabs = ['login' => 'Sign in', 'register' => 'Create account', 'otp' => 'Code', 'forgot' => 'Forgot'];
$slides = (array) $d['slides'];
$withPics = (array) ($d['look']['pages'] ?? []);
$bytes = function ($v): int { $v = trim((string) $v); $n = (float) $v; return (int) ($n * (['g' => 1073741824, 'm' => 1048576, 'k' => 1024][strtolower(substr($v, -1))] ?? 1)); };
$max = min(8 * 1048576, $bytes(ini_get('upload_max_filesize')) ?: PHP_INT_MAX, $bytes(ini_get('post_max_size')) ?: PHP_INT_MAX);
$name = fn($s, $i) => $s['title'] !== '' ? $s['title'] : ($s['url'] !== '' ? 'Uploaded picture ' . ($i + 1) : 'Standard picture ' . ($i + 1));
$bg = fn($s) => $s['url'] !== '' ? ' style="background-image:url(' . h($s['url']) . ')"' : '';
$std = array_filter($slides, fn($s) => $s['url'] === '');
$data = array_map(fn($s) => ['on' => !empty($s['on']), 'std' => $s['url'] === '', 'pages' => $s['pages'] ?: $keys], $slides);
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pages/LoginSettings.css')) ?>">
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-o.css')) ?>">
<?= sl_phoneTop('Login pictures', '', ['back' => sl_route('LoginSettings')], sl_phSetMore('Open the full page', '', [['icon' => 'edit', 'label' => 'Texts and sign-in methods', 'href' => sl_route('LoginSettings')], ['icon' => 'refresh', 'label' => 'Standard pictures everywhere', 'sub' => 'Takes every uploaded picture off', 'attrs' => 'data-lp-reset data-sheet-close', 'bad' => true]])) ?>
<main class="mx-body" id="lp" data-ep="<?= h($ep) ?>" data-max="<?= (int) $max ?>" data-full="<?= count($slides) >= 8 ? 1 : 0 ?>" data-slides="<?= h(json_encode(array_values($data))) ?>">
<div class="mx-seg" role="tablist" aria-label="Page" data-v2-tabs><?php foreach ($tabs as $k => $l): ?><button type="button" role="tab" id="lp-t-<?= $k ?>" class="<?= $k === $d['pv'] ? 'on' : '' ?>" aria-selected="<?= $k === $d['pv'] ? 'true' : 'false' ?>" aria-controls="lp-<?= $k ?>"><?= h($l) ?></button><?php endforeach; ?></div>
<?php foreach ($tabs as $k => $l): $on = in_array($k, $withPics, true); $here = array_filter($slides, fn($s) => sl_loginSlideOn($s, $k)); $own = array_filter($here, fn($s) => $s['url'] !== ''); $show = $own ?: $here; $first = $show ? reset($show) : null; $n = count($here); ?>
<div class="v2-rest" role="tabpanel" id="lp-<?= $k ?>" aria-labelledby="lp-t-<?= $k ?>"<?= $k === $d['pv'] ? '' : ' hidden' ?>>
<div class="v2-shot o-shot"><?php if ($on && $first): ?><span class="o-fill <?= h($first['cls']) ?>"<?= $bg($first) ?> aria-hidden="true"></span><?php else: ?><i class="ic ic-lg i-image" aria-hidden="true"></i><?php endif; ?><small><?= !$on ? 'No picture: pictures are off on this page' : (!$first ? 'No picture chosen for this page' : h($name($first, (int) array_key_first($show)) . ($n > 1 ? ' · ' . ($n - 1) . ' more take turns' : ''))) ?></small></div>
<div class="mx-btns"><?php if (count($slides) < 8): ?><label class="mx-btn o-file"><i class="ic ic-sm i-upload" aria-hidden="true"></i><span>Upload a picture</span><input type="file" accept="image/jpeg,image/png,image/webp" data-lp-file="<?= $k ?>" aria-label="Upload a picture for <?= h($l) ?>"></label><?php else: ?><p class="mx-note">There are 8 pictures, the most allowed. Delete one to add another.</p><?php endif; ?>
<?php if ($own || (!$here && $std)): ?><button type="button" class="mx-btn sec" data-lp-std="<?= $k ?>"<?= $std ? '' : ' data-lp-nostd' ?>>Use the standard one</button><?php endif; ?></div>
<section class="mx-card mx-tgs o-tgs"><?= sl_mxToggle('Show pictures on this page', 'Off shows a plain page', $on, $ep, '', ['op' => 'page', 'page' => $k]) ?></section>
<?= sl_mxSec('Which pictures show here') ?>
<section class="mx-card mx-tgs o-tgs"><?php foreach ($slides as $i => $s): $o = sl_loginSlideOn($s, $k); ?><div class="mx-tg"><span class="o-thumb ls-th <?= h($s['cls']) ?>"<?= $bg($s) ?> aria-hidden="true"></span><span class="mx-rm"><b><?= h($name($s, $i)) ?></b><small><?= $s['url'] !== '' ? 'Your picture' : 'Standard picture' ?></small></span><?php if ($s['url'] !== '' && count($slides) > 1): ?><button type="button" class="mx-ib" data-lp-del="<?= $i ?>" data-name="<?= h($name($s, $i)) ?>" aria-label="Delete <?= h($name($s, $i)) ?>"><i class="ic ic-sm i-trash" aria-hidden="true"></i></button><?php endif; ?><button type="button" class="mx-sw<?= $o ? ' on' : '' ?>" role="switch" aria-checked="<?= $o ? 'true' : 'false' ?>" aria-label="<?= h($name($s, $i)) ?> on <?= h($l) ?>" data-lp-pic="<?= $i ?>" data-page="<?= $k ?>"></button></div><?php endforeach; ?></section>
</div>
<?php endforeach; ?>
<section class="mx-card mx-kv"><div><span><i class="ic ic-sm i-image" aria-hidden="true"></i>Best size</span><b>1920 px wide or more</b></div><div><span><i class="ic ic-sm i-upload" aria-hidden="true"></i>Largest file</span><b><?= h(rtrim(rtrim(number_format($max / 1048576, 1), '0'), '.')) ?> MB</b></div><div><span><i class="ic ic-sm i-layers" aria-hidden="true"></i>Pictures</span><b><?= count($slides) ?> of 8</b></div></section>
<p class="mx-note">Big photos are made smaller on this phone before they are sent.</p>
</main>
