<?php
/**
 * M-CarrierLogos and M-LogoFit (?fit=ID): the logo each shipping company shows, and fitting a picture to the 2:1 tile.
 * Same $d as the web page (carrier_logo_settings.php) plus fit. Saves: ajax/sl/carrier_logo_ajax.php (save, remove)
 * through dataJs/sl/phone/logo_fit.js.
 */
require_once CDP_ROOT . '/views/sl/data/dev_phone.php';
$slPhone['tab'] = 'Menu';
$can = $d['canEdit'];
$c = $d['counts'];
$words = ['upload' => 'uploaded', 'pack' => 'standard', 'none' => 'name only'];
$logo = function (array $r): string {
    return $r['url'] !== '' ? '<img src="' . h($r['url']) . '" alt="" loading="lazy" decoding="async">' : '<b>' . h($r['name']) . '</b>';
};
$r = $d['fit'];
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-o.css')) ?>">
<?php if ($r): $slPhone['scripts'][] = 'dataJs/sl/phone/logo_fit.js'; $slPhone['scripts'][] = 'dataJs/sl/phone/na_sheet.js'; ?>
<?= sl_phoneTop('Fit the logo', $r['name'], ['back' => 'carrier_logo_settings.php'], sl_phSetMore('Open the full page', '', $r['upload'] ? [['icon' => 'trash', 'label' => 'Remove this logo', 'sub' => 'Goes back to the standard one', 'attrs' => 'data-lf-remove data-sheet-close', 'bad' => true]] : [])) ?>
<main class="mx-body" id="lf" data-id="<?= (int) $r['id'] ?>" data-name="<?= h($r['name']) ?>" data-edit="<?= h($r['edit'] ? json_encode($r['edit']) : '') ?>">
<div class="v2-tile o-fit" id="lf-tile"><canvas id="lf-stage" width="512" height="256" tabindex="0" role="img" aria-label="Logo of <?= h($r['name']) ?>. Drag to move it, or use the arrow keys."></canvas><div class="o-hint" id="lf-hint"><?php if ($r['url'] !== '' && !$r['edit']): ?><img src="<?= h($r['url']) ?>" alt="Logo shown now" style="max-width:70%;max-height:70%"><?php else: ?>Choose a picture of the logo to start.<?php endif; ?></div></div>
<p class="mx-note">Tiles are always twice as wide as they are tall. Drag the logo to move it.</p>
<div class="mx-btns"><label class="mx-btn <?= $r['edit'] ? 'sec' : '' ?> o-file" id="lf-pick"><i class="ic ic-sm i-upload" aria-hidden="true"></i><span><?= $r['edit'] ? 'Choose another picture' : 'Choose a picture' ?></span><input type="file" id="lf-file" accept="image/png,image/jpeg,image/webp,image/gif,image/svg+xml" aria-label="Choose a picture"></label></div>
<div class="v2-rest" id="lf-work" hidden>
<section class="mx-card"><label class="v2-rng"><small>Zoom</small><input type="range" id="lf-zoom" min="10" max="400" value="100" aria-label="Zoom"></label><label class="v2-rng"><small>Padding</small><input type="range" id="lf-pad" min="0" max="30" value="8" aria-label="Padding"></label></section>
<section class="mx-card mx-form">
<div class="mx-f"><small id="lf-f">Fit</small><div class="mx-fseg" role="group" aria-labelledby="lf-f"><button type="button" data-lf-fit="contain" aria-pressed="true" class="on">Fit inside</button><button type="button" data-lf-fit="cover" aria-pressed="false">Fill</button></div></div>
<div class="mx-f"><small id="lf-b">Background</small><div class="mx-fseg" role="group" aria-labelledby="lf-b"><button type="button" data-lf-bg="white" aria-pressed="false">White</button><button type="button" data-lf-bg="transparent" aria-pressed="true" class="on">None</button></div></div>
</section>
<div class="mx-btns"><button type="button" class="mx-btn sec" id="lf-trim">Trim empty edges</button><button type="button" class="mx-btn" id="lf-save">Save logo</button></div>
<section class="mx-card mx-list"><div class="mx-row"><img class="v2-logo o-mini" id="lf-prev" alt=""><span class="mx-rm"><b>How it looks on a parcel</b><small><?= h($r['name'] . ($r['parcel'] ? ' · ' . $r['parcel']->order_prefix . $r['parcel']->order_no : '')) ?></small></span></div></section>
</div>
</main>
<?php return; endif; ?>
<?= sl_phoneTop('Carrier logos', '', ['back' => sl_route('SettingsHub')], sl_phSetMore('Open the full page', '', [['icon' => 'truck', 'label' => 'Shipping companies', 'href' => $d['catalog']]])) ?>
<main class="mx-body">
<section class="mx-k c2"><?= sl_mxKpi('image', 'Uploaded', sl_num($c['upload']), $c['pack'] ? $c['pack'] . ' more with a standard logo' : 'of ' . count($d['carriers'])) ?><?= sl_mxKpi('alert', 'Missing', sl_num($c['none']), $c['none'] ? 'shows the name' : 'every carrier has one') ?></section>
<?php if (!$d['ready']): ?><div class="mx-ban warn" role="status"><i class="ic ic-sm i-alert" aria-hidden="true"></i><span>Uploading logos needs a system update first. Until then a carrier shows the standard logo that matches its name.</span></div><?php endif; ?>
<?php if (!$d['carriers']): ?><?= sl_phoneState('truck', 'No carriers yet', 'Add the shipping companies you work with first.', [['Shipping companies', $d['catalog']]]) ?><?php else: ?>
<section class="v2-lgp"><?php foreach ($d['carriers'] as $x): $txt = $x['name'] . ' · ' . $words[$x['source'][0]]; ?><?php if ($can): ?><a href="carrier_logo_settings.php?fit=<?= (int) $x['id'] ?>"><span class="v2-logo"><?= $logo($x) ?></span><?= h($txt) ?></a><?php else: ?><div><span class="v2-logo"><?= $logo($x) ?></span><?= h($txt) ?></div><?php endif; ?><?php endforeach; ?></section>
<?php if ($can): ?><div class="mx-btns"><button type="button" class="mx-btn" data-sheet="cl-add" aria-haspopup="dialog"><i class="ic ic-sm i-upload" aria-hidden="true"></i>Add a logo</button></div><?php endif; ?>
<p class="mx-note">Logos show where staff pick a carrier and wherever a carrier is listed.</p>
<?php endif; ?>
</main>
<?php
if ($can && $d['carriers']) {
    $rows = '';
    foreach ($d['carriers'] as $x) if ($x['source'][0] !== 'upload') $rows .= sl_mxRow('truck', $x['name'], $x['source'][0] === 'pack' ? 'Has the standard logo' : 'Shows the name', '', 'carrier_logo_settings.php?fit=' . (int) $x['id']);
    sl_phoneSheet('cl-add', 'Add a logo', '<div class="v2-shb">' . ($rows !== '' ? '<p class="mx-note">Which carrier is it for?</p><section class="mx-card mx-list o-wrap">' . $rows . '</section>' : '<p class="mx-note">Every carrier has an uploaded logo. Tap a logo to change it.</p>') . '</div>');
}
