<?php
/**
 * T-Studio, login pictures (login_settings.php?pics=1): the picture behind each sign-in page. Same names as the phone screen, so
 * dataJs/sl/phone/login_pics.js saves it (ajax/sl/login_settings_ajax.php).
 */
$caPart = 'login';
require_once CDP_ROOT . '/helpers/sl_mx.php';
include __DIR__ . '/_studio.php';
$slPhone['scripts'][] = 'dataJs/sl/phone/login_pics.js';
$ep = 'ajax/sl/login_settings_ajax.php';
$tabs = ['login' => 'Sign in', 'register' => 'Create account', 'otp' => 'Code', 'forgot' => 'Forgot password'];
$slides = (array) $d['slides'];
$withPics = (array) ($d['look']['pages'] ?? []);
$bytes = function ($v): int { $v = trim((string) $v); $n = (float) $v; return (int) ($n * (['g' => 1073741824, 'm' => 1048576, 'k' => 1024][strtolower(substr($v, -1))] ?? 1)); };
$max = min(8 * 1048576, $bytes(ini_get('upload_max_filesize')) ?: PHP_INT_MAX, $bytes(ini_get('post_max_size')) ?: PHP_INT_MAX);
$name = fn($s, $i) => $s['title'] !== '' ? $s['title'] : ($s['url'] !== '' ? 'Your picture ' . ($i + 1) : 'Standard picture ' . ($i + 1));
$bg = fn($s) => $s['url'] !== '' ? ' style="background-image:url(' . h($s['url']) . ')"' : '';
$std = array_filter($slides, fn($s) => $s['url'] === '');
$data = array_map(fn($s) => ['on' => !empty($s['on']), 'std' => $s['url'] === '', 'pages' => $s['pages'] ?: array_keys($tabs)], $slides);
$on = fn($k) => in_array($k, $withPics, true);
$here = fn($k) => array_filter($slides, fn($s) => sl_loginSlideOn($s, $k));
$sw = fn(bool $v, string $label, string $more) => '<button type="button" class="mx-sw' . ($v ? ' on' : '') . '" role="switch" aria-checked="' . ($v ? 'true' : 'false') . '" aria-label="' . h($label) . '" ' . $more . '></button>';
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pages/LoginSettings.css')) ?>">
<?= sl_tabletTop('Studio', count($slides) . ' of 8 pictures', (ca_open(sl_route('LoginSettings')) ? '<a class="tbtn" href="' . h(sl_route('LoginSettings')) . '"><i class="ic i-edit" aria-hidden="true"></i>Words</a>' : '') . '<button type="button" class="tbtn" data-lp-reset><i class="ic i-refresh" aria-hidden="true"></i>Back to standard</button>') ?>
<main class="tc fit" id="lp" data-ep="<?= h($ep) ?>" data-max="<?= (int) $max ?>" data-full="<?= count($slides) >= 8 ? 1 : 0 ?>" data-slides="<?= h(json_encode(array_values($data))) ?>"><?= $stTabs ?><div class="ca-lp">
<div class="pn ca-lt" role="tablist" aria-label="Page" data-v2-tabs><?php foreach ($tabs as $k => $l): $n = count($here($k)); ?><button type="button" role="tab" id="lp-t-<?= $k ?>" class="lr<?= $k === $d['pv'] ? ' on' : '' ?>" aria-selected="<?= $k === $d['pv'] ? 'true' : 'false' ?>" aria-controls="lp-<?= $k ?>"><span class="tx"><b><?= $l ?></b><small><?= !$on($k) ? 'Plain page' : $n . ' picture' . ($n === 1 ? '' : 's') ?></small></span></button><?php endforeach; ?></div>
<?php foreach ($tabs as $k => $l): $list = $here($k); $own = array_filter($list, fn($s) => $s['url'] !== ''); $show = $own ?: $list; $first = $show ? reset($show) : null; $n = count($list); ?>
<div role="tabpanel" id="lp-<?= $k ?>" aria-labelledby="lp-t-<?= $k ?>"<?= $k === $d['pv'] ? '' : ' hidden' ?>>
<div class="ca-shot"><?php if ($on($k) && $first): ?><span class="o-fill <?= h($first['cls']) ?>"<?= $bg($first) ?> aria-hidden="true"></span><?php else: ?><i class="ic i-image" aria-hidden="true"></i><?php endif; ?><small><?= !$on($k) ? 'Plain page' : (!$first ? 'No picture chosen' : h($name($first, (int) array_key_first($show)) . ($n > 1 ? ', and ' . ($n - 1) . ' more take turns' : ''))) ?></small></div>
<section class="pn clip" aria-label="Pictures of <?= h($l) ?>"><div class="ca-lo" style="padding-top:8px"><div class="nd-lo"><span class="tx"><b>Show pictures</b><small>On this page</small></span><?= $sw($on($k), 'Show pictures on ' . $l, 'data-sl-save="' . $ep . '" data-p-op="page" data-p-page="' . $k . '"') ?></div>
<?php foreach ($slides as $i => $s): ?><div class="nd-lo"><span class="ca-th ls-th <?= h($s['cls']) ?>"<?= $bg($s) ?> aria-hidden="true"></span><span class="tx"><b><?= h($name($s, $i)) ?></b><small><?= $s['url'] !== '' ? 'Added here' : 'Standard' ?></small></span><?php if ($s['url'] !== '' && count($slides) > 1): ?><button type="button" class="mx-ib ca-red" data-lp-del="<?= $i ?>" data-name="<?= h($name($s, $i)) ?>" aria-label="Delete <?= h($name($s, $i)) ?>"><i class="ic i-trash" aria-hidden="true"></i></button><?php endif; ?><?= $sw((bool) sl_loginSlideOn($s, $k), $name($s, $i) . ' on ' . $l, 'data-lp-pic="' . $i . '" data-page="' . $k . '"') ?></div><?php endforeach; ?></div>
<div class="ca-ft" style="flex-wrap:wrap"><?php if (count($slides) < 8): ?><label class="tbtn pri wide" style="position:relative;overflow:hidden"><i class="ic i-upload" aria-hidden="true"></i><span>Upload a picture</span><input type="file" accept="image/jpeg,image/png,image/webp" data-lp-file="<?= $k ?>" aria-label="Upload a picture for <?= h($l) ?>" style="position:absolute;inset:0;opacity:0;cursor:pointer"></label><?php else: ?><span style="font-size:14px;color:var(--muted)">8 pictures is the most. Delete one first.</span><?php endif; ?><?php if ($own || (!$list && $std)): ?><button type="button" class="tbtn wide" data-lp-std="<?= $k ?>"<?= $std ? '' : ' data-lp-nostd' ?>>Use the standard ones</button><?php endif; ?></div></section></div>
<?php endforeach; ?></div></main>
