<?php
/**
 * M-AControls: Management, one of the managers' five places: what waits for a decision, support, people, and the controls. $d: views/sl/data/phone_admin.php pa_controls().
 * The Finance switch saves through ajax/sl/finance_switch_ajax.php, for a developer with the Modules section only (the
 * endpoint's own rule); everyone else sees whether it is on. The search finds every page of the Settings menu.
 */
require_once __DIR__ . '/_l.php';
require_once CDP_ROOT . '/views/sl/data/phone_settings.php';
$slPhone['nav'] = 'admin';
$slPhone['tab'] = 'Management';
require_once __DIR__ . '/_charts.php';
$slPhone['scripts'][] = 'dataJs/sl/phone/charts.js';
$slPhone['scripts'][] = 'dataJs/sl/phone/settings.js';
$slPhone['scripts'][] = 'dataJs/sl/phone/admin.js';
$f = $d['finance'];
if ($d['canSwitch']) sl_phoneSheet('ph-confirm', $f ? 'Switch Finance off?' : 'Switch Finance on?', '<div class="v2-shb"><p class="mx-note" data-ph-ask></p><div class="mx-btns"><button type="button" class="mx-btn' . ($f ? ' bad' : '') . '" data-ph-yes>Continue</button><button type="button" class="mx-btn sec" data-sheet-close>Keep it as it is</button></div></div>');
$ask = $f ? 'Prices, bills and payments disappear for everyone, customers included, at once. Nothing is deleted.' : 'Prices, bills and payments show again for everyone who may see them, customers included.';
?>
<?= sl_lTop('Management', $d['scope'], sl_route('Main')) ?>
<main class="mx-body">
<?php if ($d['kpi']): ?><section class="mx-k c2"><?php foreach ($d['kpi'] as [$ic, $l, $v, $o]) echo sl_gKpi($ic, $l, $v, $o); ?></section><?php endif; ?>
<?= sl_lTiles($d['tiles']) ?>
<?= sl_phoneChartDeck($d['charts'], 'Support and people') ?>
<?= sl_gSec('Controls') ?>
<div class="mx-srch"><label><i class="ic i-search" aria-hidden="true"></i><input type="search" aria-label="Find a setting" placeholder="Find a setting" autocomplete="off" data-lx-find data-v2-filter="#lx-controls" data-v2-none="#lx-none"></label></div>
<div id="lx-controls">
<section class="mx-card mx-list" data-lx-group>
<div class="mx-row" data-v2-item="money prices billing"><span class="mx-li"><i class="ic i-dollar" aria-hidden="true"></i></span><span class="mx-rm"><b>Finance</b><small><?= $f ? 'On · switching off hides all money, everywhere, at once' : 'Off · all money is hidden, everywhere' ?><?= $d['pinned'] ? '. Fixed by the server settings' : '' ?></small></span>
<?php if ($d['canSwitch'] && !$d['pinned']): ?><button type="button" class="mx-sw<?= $f ? ' on' : '' ?>" role="switch" aria-checked="<?= $f ? 'true' : 'false' ?>" aria-label="Finance" data-sl-save="ajax/sl/finance_switch_ajax.php" data-key="finance_enabled" data-ph-confirm="<?= h($ask) ?>"></button><?php else: ?><span class="mx-rr"><span class="sl-pill <?= $f ? 'delivered' : 'plain' ?>"><?= $f ? 'On' : 'Off' ?></span></span><?php endif; ?></div>
<?= sl_lRow('puzzle', 'Modules', sl_num($d['modOn']) . ' on · ' . sl_num($d['modOff']) . ' off' . ($d['modHref'] === '' ? ' · switched by a developer' : ''), $d['modHref'], null, 'switch parts features') ?>
<?php if ($d['permHref'] !== '') echo sl_lRow('shield', 'Roles and permissions', pa_n($d['roles'], 'role'), $d['permHref'], null, 'access rights staff'); ?>
</section>
<?php foreach (['Watch and recover' => $d['watch'], 'Set up' => $d['setup']] as $t => $rows): if (!$rows) continue; ?>
<div data-lx-group><?= sl_gSec($t) ?>
<section class="mx-card mx-list"><?php foreach ($rows as [$ic, $l, $s, $u, $pill, $words]) echo sl_lRow($ic, $l, $s, $u, $pill, $words); ?></section></div>
<?php endforeach; ?>
<?php if ($d['all']): ?>
<div data-lx-group data-lx-more hidden><?= sl_gSec('Every setting') ?>
<section class="mx-card mx-list"><?php foreach ($d['all'] as [$ic, $l, $u, $words]) echo sl_lRow($ic, $l, '', $u, null, $words); ?></section></div>
<?php endif; ?>
</div>
<section class="mx-card" id="lx-none" hidden><?= sl_mxEmpty('search', 'No setting with that name', 'Try another word, or open All settings.') ?></section>
</main>
