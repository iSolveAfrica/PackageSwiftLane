<?php
/**
 * M-CommsStatus: Notifications & Messages > Status messages on a phone (comms_statuses.php). Same $d as the web view
 * (views/sl/data/comms_automations.php sl_commsStatusesData: rows with a cell per channel, counts, draftsOn, open).
 * Tapping a status opens it on this page (?status=ID&ch=whatsapp|sms|inapp) with its text in a plain editor that saves
 * through ajax/comms/automation_ajax.php (template_save / inapp_save / template_reset). E-mail designs need the
 * builder, so they open the full page.
 */
require_once CDP_ROOT . '/helpers/sl_mx.php';
$slPhone['tab'] = 'Menu';
include_once __DIR__ . '/_na_more.php';
$slPhone['scripts'][] = 'dataJs/sl/phone/na.js';
$rows = $d['rows'] ?? [];
$canEdit = !empty($d['canEdit']);
$isAdmin = !empty($d['isAdmin']);
$ajax = 'ajax/comms/automation_ajax.php';
$chs = ['whatsapp' => 'WhatsApp', 'sms' => 'SMS', 'email' => 'E-mail', 'inapp' => 'In-app'];
$stateLabel = ['drafted' => 'Drafted', 'shared' => 'Shared', 'custom' => 'Custom', 'off' => 'Off'];
$stateCls = ['drafted' => 'na-cd', 'shared' => 'na-cs', 'custom' => 'na-cc', 'off' => 'na-co'];
$openRow = null;
foreach ($rows as $r) if ((int) $r['id'] === (int) ($d['open'] ?? 0)) $openRow = $r;
$ch = isset($chs[$_GET['ch'] ?? '']) ? $_GET['ch'] : 'whatsapp';
$csrf = h(cdp_csrf_token());
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-na.css')) ?>">
<?= sl_phoneTop('Status messages', '', ['back' => sl_route('CommsHub')], na_more(array_filter([
    ['icon' => 'bolt', 'label' => 'Automations', 'href' => $d['automationsUrl'] ?? sl_route('CommsAutomations')],
    ['icon' => 'inbox', 'label' => 'Outbox', 'sub' => 'What was sent', 'href' => sl_route('CommsOutbox')],
    $isAdmin ? ['icon' => 'cog', 'label' => 'Message settings', 'href' => $d['settingsUrl'] ?? sl_route('CommsSettings')] : null,
]))) ?>
<main class="mx-body" data-na-scope>
<?php $naTab = 'commsstatuses'; include __DIR__ . '/_na_nav.php'; ?>
<?php if (empty($d['ready'])): ?><div class="mx-ban warn"><i class="ic ic-sm i-alert" aria-hidden="true"></i><span>The message tables could not be created. The database user needs the CREATE privilege once.</span></div><?php else: ?>
<section class="mx-k c2" aria-label="Statuses">
<?= na_kpi('track', 'Statuses', sl_num(count($rows)), [], '4 channels each') ?>
<?= na_kpi('edit', 'Custom texts', sl_num((int) ($d['counts']['custom'] ?? 0)), [], (int) ($d['counts']['off'] ?? 0) . ' channel' . ((int) ($d['counts']['off'] ?? 0) === 1 ? '' : 's') . ' off') ?>
</section>
<div class="mx-ban info"><i class="ic ic-sm i-bolt" aria-hidden="true"></i><span>Status messages are sent by <?= $d['owner'] === 'comms' ? 'the Automation Center, with quiet hours, retries and the Outbox' : 'the old status screens (hand them over in Settings)' ?>.<?= empty($d['master']) ? ' Automations are switched off.' : '' ?></span></div>
<section class="mx-card mx-tgs">
<?= sl_mxToggle('Predefined messages', 'On: every status without your own text sends the message written for it', !empty($d['draftsOn']), $isAdmin ? $ajax : '', 'drafts', ['action' => 'drafts'], !$isAdmin) ?>
</section>
<div class="mx-srch"><label><i class="ic i-search" aria-hidden="true"></i><input type="search" data-na-q aria-label="Search statuses" placeholder="Search <?= count($rows) ?> statuses" autocomplete="off"></label></div>
<div class="mx-seg" role="tablist" data-na-seg><button type="button" role="tab" aria-selected="true" class="on" data-na-f="all">All</button><button type="button" role="tab" aria-selected="false" data-na-f="custom">Custom</button><button type="button" role="tab" aria-selected="false" data-na-f="off">Has a channel off</button><button type="button" role="tab" aria-selected="false" data-na-f="urgent">Urgent</button></div>
<div class="na-legend"><?php if (empty($d['draftsOn'])): ?><span class="na-c na-cs">Shared</span><?php else: ?><span class="na-c na-cd">Drafted</span><?php endif; ?><span class="na-c na-cc">Custom</span><span class="na-c na-co">Off</span></div>
<?php if ($rows): ?>
<section class="mx-card na-mx">
<div class="na-mxh"><span>Status</span><?php foreach ($chs as $cl): ?><span><?= h($cl) ?></span><?php endforeach; ?></div>
<?php foreach ($rows as $r): $f = []; foreach ($r['cells'] as $cell) $f[$cell['state']] = 1; if (!empty($r['urgent'])) $f['urgent'] = 1; ?>
<a class="na-srow" href="<?= h(sl_url(['status' => (int) $r['id'], 'ch' => 'whatsapp'])) ?>#editing" data-na-row data-f="<?= h(implode(' ', array_keys($f))) ?>"><div class="na-sn"><b><?php if (!empty($r['color'])): ?><i style="display:inline-block;width:10px;height:10px;border-radius:50%;background:<?= h($r['color']) ?>;margin-right:6px" aria-hidden="true"></i><?php endif; ?><?= h($r['label']) ?></b><?php if (!empty($r['urgent'])): ?><span class="sl-pill overdue">Urgent</span><?php endif; ?><small><?= h($r['kind_label'] ?? '') ?><?= isset($r['sent']) ? ' · ' . sl_num((int) $r['sent']) . ' this month' : '' ?></small></div>
<div class="na-cells"><?php foreach (array_keys($chs) as $c): $cell = $r['cells'][$c]; ?><span class="na-c <?= $stateCls[$cell['state']] ?? 'na-cd' ?>"><?= h($stateLabel[$cell['state']] ?? $cell['state']) ?><?= ($cell['via'] ?? '') === 'any' ? '*' : '' ?></span><?php endforeach; ?></div></a>
<?php endforeach; ?>
</section>
<div data-na-empty hidden><?= sl_mxEmpty('track', 'No status matches') ?></div>
<?php else: ?><?= sl_mxEmpty('track', 'No statuses yet', 'Statuses come from the shipment status list.') ?><?php endif; ?>

<?php if ($openRow): $key = (string) $openRow['key']; $tv = sl_caTemplateValues($key, 'en'); $vals = $tv['values']; $cell = $openRow['cells'][$ch];
$body = $ch === 'inapp' ? (string) ($tv['inapp']['body'] ?? '') : (string) ($vals[$ch]['body'] ?? '');
$vars = array_values(array_filter(array_keys((array) ($tv['tags'][$ch] ?? sl_caSample($key))), fn($v) => $ch !== 'inapp' || strpos($v, 'pickup_code') !== 0));
?>
<div class="mx-sec" id="editing"><h2>Editing</h2></div>
<nav class="mx-seg" aria-label="Channel"><?php foreach ($chs as $c => $cl): ?><a class="<?= $c === $ch ? 'on' : '' ?>" href="<?= h(sl_url(['status' => (int) $openRow['id'], 'ch' => $c])) ?>#editing"><?= h($cl) ?></a><?php endforeach; ?></nav>
<section class="mx-card na-edit">
<div class="na-eh"><span class="mx-li"><i class="ic i-<?= $ch === 'email' ? 'mail' : ($ch === 'inapp' ? 'bell' : ($ch === 'sms' ? 'sms' : 'whatsapp')) ?>" aria-hidden="true"></i></span><div class="mx-rm"><b><?= h($openRow['label']) ?> · <?= h($chs[$ch]) ?></b><small><?= h($stateLabel[$cell['state']] ?? $cell['state']) ?><?= ($cell['via'] ?? '') === 'any' ? ' · on via Any other status' : '' ?><?= $ch !== 'inapp' && ($tv['sources'][$ch] ?? '') === 'saved' ? ' · your own text' : '' ?></small></div><?= sl_pill($cell['on'] ? 'On' : 'Off', $cell['on'] ? 'delivered' : 'plain') ?></div>
<?php if ($ch === 'email'): ?>
<p class="mx-note" style="margin:0">Subject: <b><?= h($vals['email']['subject'] ?? '') ?: 'Predefined' ?></b>. The e-mail design is edited in the builder on the full page.</p>
<div class="mx-two"><a class="mx-btn" href="<?= h(sl_url(['view' => 'web', 'status' => (int) $openRow['id']])) ?>">Open the e-mail builder</a><?php if ($canEdit): ?><button type="button" class="mx-btn sec" data-na-post="<?= h($ajax) ?>" data-p-action="save_rule" data-p-key="<?= h($key) ?>" data-p-channel="email" data-p-value="<?= $cell['on'] ? 0 : 1 ?>" data-sl-reload>Switch e-mail <?= $cell['on'] ? 'off' : 'on' ?></button><?php endif; ?></div>
<?php else: ?>
<form data-sl-form action="<?= h($ajax) ?>" method="post" class="na-form" style="display:contents">
<input type="hidden" name="<?= h(cdp_csrf_param()) ?>" value="<?= $csrf ?>"><input type="hidden" name="action" value="<?= $ch === 'inapp' ? 'inapp_save' : 'template_save' ?>"><input type="hidden" name="key" value="<?= h($key) ?>"><input type="hidden" name="channel" value="<?= h($ch) ?>"><input type="hidden" name="language" value="en"><input type="hidden" name="enabled" value="<?= $ch === 'inapp' ? ($cell['on'] ? '1' : '0') : '' ?>" id="cs-en">
<div class="na-wa<?= $ch === 'sms' ? ' na-sms' : '' ?>"><textarea class="mx-inp" name="body" rows="5" maxlength="<?= $ch === 'sms' ? 600 : 2000 ?>" <?= $canEdit ? '' : 'readonly' ?> aria-label="Message text" ><?= h($body) ?></textarea></div>
<?php if ($vars): ?><div class="mx-chips"><?php foreach ($vars as $v): ?><button type="button" data-na-ins="{<?= h($v) ?>}"<?= $canEdit ? '' : ' disabled' ?>>{<?= h($v) ?>}</button><?php endforeach; ?></div><?php endif; ?>
<?php if ($ch === 'inapp'): ?><div class="mx-tg"><span class="mx-rm"><b>Show the in-app line</b><small>In the notification bell</small></span><button type="button" class="mx-sw<?= $cell['on'] ? ' on' : '' ?>" role="switch" aria-checked="<?= $cell['on'] ? 'true' : 'false' ?>" aria-label="Show the in-app line" data-input="#cs-en" <?= $canEdit ? '' : 'disabled' ?>></button></div><?php endif; ?>
<?php if ($canEdit): ?>
<div class="mx-two"><a class="mx-btn sec" href="<?= h(sl_url(['view' => 'web', 'status' => (int) $openRow['id']])) ?>"><i class="ic ic-sm i-spark" aria-hidden="true"></i>Write with <?= h($d['ai']['name'] ?? 'Mr. GEE') ?></a><button type="button" class="mx-btn sec" data-na-post="<?= h($ajax) ?>" data-p-action="<?= $ch === 'inapp' ? 'inapp_reset' : 'template_reset' ?>" data-p-key="<?= h($key) ?>" data-p-channel="<?= h($ch) ?>" data-p-language="en" data-sl-yes="Go back to the predefined text" data-sl-confirm="Go back to the predefined text? Your own text for this channel is removed." data-sl-reload>Reset to predefined</button></div>
<div class="mx-btns"><button type="submit" class="mx-btn">Save message</button><?php if ($ch !== 'inapp'): ?><button type="button" class="mx-btn sec" data-na-post="<?= h($ajax) ?>" data-p-action="save_rule" data-p-key="<?= h($key) ?>" data-p-channel="<?= h($ch) ?>" data-p-value="<?= $cell['on'] ? 0 : 1 ?>" data-sl-reload>Switch <?= h($chs[$ch]) ?> <?= $cell['on'] ? 'off' : 'on' ?></button><?php endif; ?></div>
<?php else: ?><p class="mx-note" style="margin:0">Only an administrator or someone with the notification-rules permission changes this text.</p><?php endif; ?>
</form>
<?php endif; ?>
</section>
<p class="mx-note">The in-app line shows in the notification bell, which staff also see, so it never carries the pickup code.</p>
<?php endif; ?>
<?php if ($canEdit && $rows): ?><div class="mx-btns"><a class="mx-btn sec" href="<?= h(sl_url(['view' => 'web'])) ?>"><i class="ic ic-sm i-spark" aria-hidden="true"></i>Redraft all with <?= h($d['ai']['name'] ?? 'Mr. GEE') ?> (full page)</a></div><?php endif; ?>
<?php endif; ?>
</main>
