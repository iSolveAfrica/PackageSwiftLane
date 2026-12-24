<?php
/**
 * M-CsRules: ticket rules on a phone. Same $d as the web page (sl_csRulesData). Administrators switch a rule
 * on or off (admin_ajax.php action=rule_status) and add one from a ready-made template (action=rule_template);
 * the full rule builder stays on the web page.
 */
require_once CDP_ROOT . '/helpers/sl_mx.php';
$slPhone['scripts'][] = 'dataJs/sl/cs_common.js';
$slPhone['scripts'][] = 'dataJs/sl/phone/cs_desk.js';
include_once __DIR__ . '/_cs_more.php';
$admin = !empty($d['isAdmin']);
$free = array_values(array_filter($d['templates'], fn($t) => !$t['added']));
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-ph-desk.css')) ?>">
<?= sl_phoneTop('Ticket rules', '', ['back' => sl_route('CsInbox')], cs_more('CsRules')) ?>
<main class="mx-body">
<?php if ($d['rules']): ?>
<section class="mx-card mx-list">
<?php foreach ($d['rules'] as $r): ?>
<div class="mx-row"><button type="button" class="mx-rm mx-rwb" data-sheet="cr-<?= (int) $r['id'] ?>" aria-haspopup="dialog"><b><?= h($r['name']) ?></b></button><span class="mx-rr"><?php if ($admin): ?><button type="button" class="mx-sw<?= $r['on'] ? ' on' : '' ?>" role="switch" aria-checked="<?= $r['on'] ? 'true' : 'false' ?>" aria-label="<?= h($r['name']) ?>" data-pd-rule="<?= (int) $r['id'] ?>"></button><?php else: ?><span class="sl-pill <?= $r['on'] ? 'delivered' : 'plain' ?>"><?= $r['on'] ? 'On' : ($r['status'] === 'draft' ? 'Draft' : 'Off') ?></span><?php endif; ?></span></div>
<?php endforeach; ?>
</section>
<?php foreach ($d['rules'] as $r) sl_phoneSheet('cr-' . (int) $r['id'], $r['name'], '<div class="v2-shb"><p class="mx-note">' . h($r['sentence']) . '</p><p class="mx-note">' . h($r['footer']) . '</p></div>'); ?>
<?php elseif ($d['ready']): ?>
<?= sl_mxEmpty('filter', 'No rules yet', 'Rules route, tag and escalate tickets by themselves.') ?>
<?php else: ?>
<?= sl_mxEmpty('filter', sl_notSetUp(), '') ?>
<?php endif; ?>
<?php if ($admin && $d['ready']): ?><div class="mx-btns"><button type="button" class="mx-btn" data-sheet="pd-tpl" aria-haspopup="dialog">New rule</button></div><?php endif; ?>
</main>
<?php if ($admin && $d['ready']): ?>
<?php ob_start(); ?><div class="v2-shb"><p class="pd-note">A ready-made rule is added switched off. Switch it on when it is right for you.</p>
<?php if ($free): ?><section class="mx-card mx-list"><?php foreach ($free as $tp): ?><button type="button" class="mx-row pd-rowb" data-cs-action="rule_template" data-cs-url="ajax/support/admin_ajax.php" data-p-key="<?= h($tp['key']) ?>" data-cs-reload><span class="mx-li"><i class="ic <?= h($tp['icon']) ?>" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($tp['name']) ?></b><small class="pd-wrap"><?= h($tp['sub']) ?></small></span><i class="ic ic-sm mx-ch i-plus" aria-hidden="true"></i></button><?php endforeach; ?></section>
<?php else: ?><p class="mx-note">Every ready-made rule is added.</p><?php endif; ?>
<a class="mx-btn sec" href="<?= h(sl_url(['view' => 'web'])) ?>">Build my own rule</a></div><?php sl_phoneSheet('pd-tpl', 'New rule', ob_get_clean()); ?>
<?php endif; ?>
