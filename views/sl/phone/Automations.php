<?php
/**
 * M-Automations: rules that run by themselves. Same $d as the web page (views/sl/data/automations.php).
 * The switch on each row pauses / starts it through ajax/sl/automations_ajax.php (op=toggle, id, value),
 * like the web switch. Building a rule needs the full builder, so "New automation" opens the
 * web builder (view=web).
 */
require_once CDP_ROOT . '/helpers/sl_mx.php';
require_once CDP_ROOT . '/views/sl/data/dev_phone.php'; // sl_phSetMore(): the "..." sheet of the settings screens
$ajax = 'ajax/sl/automations_ajax.php';
$slPhone['nav'] = 'staff';
$slPhone['tab'] = 'Menu';
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-settings.css')) ?>">
<?= sl_phoneTop('Automations', $d['ready'] ? (int) $d['onCount'] . ' on · ' . $d['totalRuns'] . ' runs' : '', ['back' => sl_route('SettingsHub')], sl_phSetMore()) ?>
<main class="mx-body">
<?php if (!$d['ready']): ?>
<section class="mx-card"><?= sl_mxEmpty('bolt', sl_notSetUp(), '') ?></section>
<?php else: ?>
<nav class="mx-seg" aria-label="Filter"><?php foreach ($d['lfs'] as $x): $on = $x['f'] === $d['lf']; ?><a class="<?= $on ? 'on' : '' ?>" href="<?= h(sl_url(['lf' => $x['f']])) ?>"<?= $on ? ' aria-current="true"' : '' ?>><?= h($x['label']) ?></a><?php endforeach; ?></nav>
<?php if ($d['suggested']): ?><section class="mx-card mx-list"><a class="mx-row" href="<?= h(sl_route('Automations', ['view' => 'web'])) ?>"><span class="mx-li"><i class="ic i-ai" aria-hidden="true"></i></span><span class="mx-rm"><b><?= count($d['suggested']) ?> suggested automation<?= count($d['suggested']) > 1 ? 's' : '' ?></b><small>Waiting for your review in the full builder</small></span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></a></section><?php endif; ?>
<section class="mx-card mx-list ph-wrap">
<?php foreach ($d['rows'] as $r): ?>
<div class="mx-row"><button type="button" class="mx-rm mx-rwb" data-sheet="au-<?= (int) $r['id'] ?>" aria-haspopup="dialog"><b><?= h($r['name']) ?></b></button><span class="mx-rr"><?php if ($d['canEdit']): ?><button type="button" class="mx-sw<?= $r['on'] ? ' on' : '' ?>" role="switch" aria-checked="<?= $r['on'] ? 'true' : 'false' ?>" aria-label="<?= h($r['name']) ?> on" data-sl-save="<?= h($ajax) ?>" data-p-op="toggle" data-p-id="<?= (int) $r['id'] ?>"></button><?php else: ?><span class="sl-pill <?= $r['on'] ? 'delivered' : 'plain' ?>"><?= $r['on'] ? 'On' : 'Off' ?></span><?php endif; ?></span></div>
<?php endforeach; ?>
<?php if (!$d['rows']): ?><?= sl_mxEmpty('bolt', 'No automations here', $d['lf'] === 'all' ? 'Create one to send messages or alerts by themselves.' : 'Nothing matches this filter.') ?><?php endif; ?>
</section>
<?php foreach ($d['rows'] as $r) sl_phoneSheet('au-' . (int) $r['id'], $r['name'], '<div class="v2-shb"><section class="mx-card mx-kv"><div><span>When</span><b>' . h($r['when']) . '</b></div>' . ($r['cond'] !== 'No condition' ? '<div><span>Only if</span><b>' . h($r['cond']) . '</b></div>' : '') . '<div><span>Last run</span><b>' . h($r['last'] === 'Never' ? 'Never' : $r['last'] . ' · ' . $r['runs'] . ' runs') . '</b></div></section></div>'); ?>
<?php if ($d['runs']): ?>
<div class="mx-sec"><h2>Latest runs</h2></div>
<section class="mx-card mx-list ph-wrap">
<?php foreach (array_slice($d['runs'], 0, 5) as $x): ?>
<div class="mx-row"><span class="mx-li"><i class="ic i-bolt" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($x['name']) ?></b><small><?= h(trim(($x['label'] ?? '') . ' ' . ($x['detail'] ?? ''))) ?></small></span><span class="mx-rr"><span class="sl-pill <?= in_array($x['outcome'], ['ok', 'success', 'done'], true) ? 'delivered' : ($x['outcome'] === 'skipped' ? 'plain' : 'overdue') ?>"><?= h(ucfirst((string) $x['outcome'])) ?></span><small><?= h($x['at']) ?></small></span></div>
<?php endforeach; ?>
</section>
<?php endif; ?>
<?php if ($d['canEdit']): ?><div class="mx-btns"><a class="mx-btn" href="<?= h(sl_route('Automations', ['view' => 'web'])) ?>">New automation</a></div><?php endif; ?>
<?php endif; ?>
<?php if (sl_navAllowed('cs:manage', [])): ?>
<div class="mx-sec"><h2>Support</h2></div>
<section class="mx-card mx-list"><a class="mx-row" href="<?= h(sl_route('CsRules')) ?>"><span class="mx-li"><i class="ic i-bolt" aria-hidden="true"></i></span><span class="mx-rm"><b>Support rules</b><small>Who gets a ticket, and what happens next</small></span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></a></section>
<?php endif; ?>
</main>
