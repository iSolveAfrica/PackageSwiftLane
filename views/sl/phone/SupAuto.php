<?php
/**
 * M-SupAuto: the support rules as switches. $d = views/sl/data/support_phone.php sl_csAutoData(). Administrators switch
 * (admin_ajax.php rule_status through dataJs/sl/phone/cs_desk.js) and add ready-made ones (rule_template, added switched off).
 */
include_once __DIR__ . '/_cs_more.php';
$slPhone['scripts'][] = 'dataJs/sl/cs_common.js';
$slPhone['scripts'][] = 'dataJs/sl/phone/cs_desk.js';
$admin = !empty($d['isAdmin']);
$free = array_values(array_filter($d['templates'], fn($t) => !$t['added']));
$rules = $d['rules'];
usort($rules, fn($a, $b) => [$b['on'], $d['ranBy'][$b['id']] ?? 0, $b['run_count']] <=> [$a['on'], $d['ranBy'][$a['id']] ?? 0, $a['run_count']]);
$running = count(array_filter($rules, fn($r) => $r['on']));
$all = count($rules) + count($free);
$sub = function (array $r) use ($d): string {
    $n = $d['ranBy'][$r['id']] ?? 0;
    $what = sl_csRulePlain($r);
    foreach ($r['actions'] as $a) if ($a['type'] === 'reply_canned' && (string) $a['value'] === '') $what .= ' Choose the saved reply on the full page first.';
    return $what . ($r['on'] || $n ? ' ' . ($n ? 'Ran ' . sl_num($n) . ' time' . ($n === 1 ? '' : 's') . ' this week.' : 'Did not run this week.') : '') . ($r['fail_count'] ? ' ' . (int) $r['fail_count'] . ' failed.' : '');
};
$full = sl_route('CsRules') . (strpos(sl_route('CsRules'), '?') ? '&' : '?') . 'view=web';
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-o.css')) ?>">
<?= sl_phoneTop('Support automations', '', ['back' => sl_route('CsInbox')], cs_more('SupAuto')) ?>
<main class="mx-body">
<?php if (!$d['ready']): ?><?= sl_phoneState('bolt', 'Support is not set up', 'Ask an administrator to switch on the support desk.') ?></main><?php return; endif; ?>
<section class="mx-k c2"><?= sl_mxKpi('bolt', 'Running', sl_num($running), 'of ' . sl_num($all)) ?><?= sl_mxKpi('clock', 'Done this week', sl_num($d['ran']), $d['ran'] === 1 ? 'time a rule ran' : 'times a rule ran') ?></section>
<?php if ($all > 6): ?><div class="mx-srch"><label><i class="ic i-search" aria-hidden="true"></i><input type="search" aria-label="Search <?= $all ?> automations" placeholder="Search <?= $all ?> automations" data-v2-filter="#sa-all" data-v2-none="#sa-none" autocomplete="off"></label></div><?php endif; ?>
<?php if (!$admin): ?><div class="mx-ban info"><i class="ic ic-sm i-lock" aria-hidden="true"></i><span>An administrator switches these on and off.</span></div><?php endif; ?>
<div class="v2-rest" id="sa-all">
<?php foreach ([['Running', array_filter($rules, fn($r) => $r['on'])], ['Switched off', array_filter($rules, fn($r) => !$r['on'])]] as [$title, $part]): if (!$part) continue; ?>
<?= sl_mxSec($title) ?>
<section class="mx-card mx-tgs o-tgs"><?php foreach ($part as $r): $tells = !$r['on'] && in_array('reply_canned', array_column($r['actions'], 'type'), true); ?><div class="mx-tg" data-v2-item="<?= h($r['name']) ?>"><span class="mx-rm"><b><?= h($r['name']) ?></b><small><?= h($sub($r)) ?></small></span><?php if ($admin): ?><button type="button" class="mx-sw<?= $r['on'] ? ' on' : '' ?>" role="switch" aria-checked="<?= $r['on'] ? 'true' : 'false' ?>" aria-label="<?= h($r['name']) ?>" data-pd-rule="<?= (int) $r['id'] ?>"<?= $tells ? ' data-sl-confirm="Switch this on? It writes to customers by itself, with a saved reply." data-sl-yes="Switch on" data-sl-soft' : '' ?>></button><?php else: ?><span class="sl-pill <?= $r['on'] ? 'delivered' : 'plain' ?>"><?= $r['on'] ? 'On' : 'Off' ?></span><?php endif; ?></div><?php endforeach; ?></section>
<?php endforeach; ?>
<?php if ($free && $admin): ?>
<?= sl_mxSec('Ready-made, not added yet') ?>
<section class="mx-card mx-list o-wrap"><?php foreach ($free as $t): ?><button type="button" class="mx-row o-row-btn" data-v2-item="<?= h($t['name']) ?>" data-cs-action="rule_template" data-cs-url="ajax/support/admin_ajax.php" data-p-key="<?= h($t['key']) ?>" data-cs-reload><span class="mx-li"><i class="ic <?= h($t['icon']) ?>" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($t['name']) ?></b><small><?= h($t['sub']) ?></small></span><span class="mx-rr"><b>Add</b></span></button><?php endforeach; ?></section>
<?php endif; ?>
</div>
<div id="sa-none" hidden><?= sl_mxEmpty('search', 'No automation has that word', 'Try a shorter word.') ?></div>
<?php if (!$all): ?><?= sl_mxEmpty('bolt', 'No automations yet', 'Rules route, tag and raise tickets by themselves.') ?><?php endif; ?>
<?php if ($admin): ?><div class="mx-ban info"><i class="ic ic-sm i-shield" aria-hidden="true"></i><span>A new rule stays off until you switch it on. The full page can try a rule on a real ticket first; nothing is sent.</span></div>
<div class="mx-btns"><a class="mx-btn sec" href="<?= h($full) ?>"><i class="ic ic-sm i-plus" aria-hidden="true"></i>Build your own</a></div><?php endif; ?>
</main>
