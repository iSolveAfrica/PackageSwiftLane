<?php
/**
 * M-CommsAuto: Notifications & Messages > Automations on a phone (comms_automations.php). Same $d as the web view
 * (views/sl/data/comms_automations.php: catalogue of trigger groups with rules per channel, master switch, sent counts).
 * Channel chips and the master switch post to ajax/comms/automation_ajax.php (save_rule / master) like the web page;
 * Edit opens the trigger's editor on the full page (the e-mail builder needs the wide layout).
 */
require_once CDP_ROOT . '/helpers/sl_mx.php';
$slPhone['tab'] = 'Menu';
include_once __DIR__ . '/_na_more.php';
$slPhone['scripts'][] = 'dataJs/sl/phone/na.js';
$canEdit = !empty($d['canEdit']);
$isAdmin = !empty($d['isAdmin']);
$ajax = 'ajax/comms/automation_ajax.php';
$chs = ['whatsapp' => 'WhatsApp', 'sms' => 'SMS', 'email' => 'E-mail'];
$sends = function (array $t): bool {
    if ($t['key'] === 'status:*') return (int) ($t['summary']['on'] ?? 0) > 0;
    foreach ((array) $t['rules'] as $c => $v) if ($v && empty($t['missing'][$c])) return true;
    return false;
};
$total = 0; $on = 0; $sent = 0;
foreach ((array) ($d['catalogue'] ?? []) as $g) foreach ($g['triggers'] as $t) { if ($t['engine'] === 'custom' || !empty($t['unassigned'])) continue; $total++; if ($sends($t)) $on++; $sent += (int) $t['sent']; }
$bars = na_daily('cdb_message_log', "SELECT DATE(created_at) d, COUNT(*) n FROM cdb_message_log WHERE created_at >= :f AND status <> 'skipped' GROUP BY d");
$editUrl = fn($key) => sl_url(['view' => 'web', 'edit' => $key]);
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-na.css')) ?>">
<?= sl_phoneTop('Automations', '', ['back' => sl_route('CommsHub')], na_more(array_filter([
    ['icon' => 'track', 'label' => 'Status messages', 'href' => $d['statusesUrl'] ?? sl_route('CommsStatuses')],
    ['icon' => 'inbox', 'label' => 'Outbox', 'sub' => 'What was sent', 'href' => sl_route('CommsOutbox')],
    $isAdmin ? ['icon' => 'cog', 'label' => 'Message settings', 'href' => $d['settingsUrl'] ?? sl_route('CommsSettings')] : null,
]))) ?>
<main class="mx-body" data-na-scope>
<?php $naTab = 'commsautomations'; include __DIR__ . '/_na_nav.php'; ?>
<?php if (empty($d['ready'])): ?><div class="mx-ban warn"><i class="ic ic-sm i-alert" aria-hidden="true"></i><span>The message tables could not be created. The database user needs the CREATE privilege once.</span></div><?php else: ?>
<section class="mx-k c2" aria-label="Automations">
<?= na_kpi('bolt', 'Triggers on', $on . ' of ' . $total) ?>
<?= na_kpi('send', 'Sent this month', sl_num($sent), $bars) ?>
</section>
<section class="mx-card mx-tgs">
<?= sl_mxToggle('Automatic messages', ($d['master'] ? 'Status messages, reminders and surveys from the Automation Center. ' : 'Nothing below is sent while this is off. ') . h($d['quiet']), !empty($d['master']), $isAdmin ? $ajax : '', 'master', ['action' => 'master'], !$isAdmin) ?>
</section>
<div class="mx-seg" role="tablist" data-na-seg><button type="button" role="tab" aria-selected="true" class="on" data-na-f="all">All <?= $total ?></button><button type="button" role="tab" aria-selected="false" data-na-f="on">Switched on <?= $on ?></button><button type="button" role="tab" aria-selected="false" data-na-f="other">Other triggers</button></div>
<?php foreach ($d['catalogue'] as $g): $trigs = array_filter($g['triggers'], fn($t) => $t['engine'] !== 'custom'); if (!$trigs) continue; ?>
<div data-na-group>
<div class="mx-sec"><h2><?= h($g['label']) ?></h2></div>
<section class="mx-card na-trigs">
<?php foreach ($trigs as $t): $key = (string) $t['key']; $legacy = $t['engine'] === 'legacy'; $locked = !empty($t['locked']); $un = !empty($t['unassigned']); $f = trim(($sends($t) ? 'on ' : '') . ($legacy ? 'other' : '')); ?>
<div class="na-trig" data-na-row data-f="<?= h($f) ?>">
<div class="na-th"><div class="mx-rm"><b><?= h($t['label']) ?></b><small><?= h($t['desc']) ?></small></div>
<?php if ($key === 'status:*'): ?><span class="sl-pill plain">Per status</span><a class="mx-lnk" href="<?= h($d['statusesUrl'] ?? sl_route('CommsStatuses')) ?>">Open</a>
<?php elseif ($locked): ?><span class="sl-pill plain">Locked</span><?php if ($t['editable']): ?><a class="mx-lnk" href="<?= h($editUrl($key)) ?>"><?= $canEdit ? 'Edit' : 'View' ?></a><?php endif; ?>
<?php elseif ($t['editable']): ?><a class="mx-lnk" href="<?= h($editUrl($key)) ?>"><?= $canEdit ? 'Edit' : 'View' ?></a>
<?php elseif ($t['link'] !== ''): ?><a class="mx-lnk" href="<?= h($t['link']) ?>">Open</a><?php endif; ?>
</div>
<?php if ($key === 'status:*'): ?>
<div class="na-chs"><?php foreach ($chs as $c => $cl): ?><a class="na-ch na-chon" href="<?= h($t['link']) ?>" aria-label="<?= h($cl) ?>: per status"><?= h($cl) ?><small>Per status</small></a><?php endforeach; ?><a class="na-ch" href="<?= h($t['link']) ?>#inapp">In-app<small><?= (int) ($t['inapp']['on'] ?? 0) ?> of <?= (int) ($t['inapp']['total'] ?? 0) ?></small></a></div>
<?php elseif ($un): ?>
<p class="mx-note" style="margin:0"><?= count($t['templates']) ?> old template row set<?= count($t['templates']) === 1 ? '' : 's' ?>, kept so the text can still be edited.</p>
<?php else: ?>
<div class="na-chs">
<?php foreach ($chs as $c => $cl): $can = in_array($c, (array) $t['channels'], true); $isOn = !empty($t['rules'][$c]); ?>
<?php if (!$can): ?><span class="na-ch na-chx"><?= h($cl) ?><small>Not sent</small></span>
<?php elseif (!empty($t['missing'][$c])): ?><a class="na-ch na-chn" href="<?= h($editUrl($key)) ?>" aria-label="<?= h($cl) ?>: no text, edit to write it"><?= h($cl) ?><small>No text</small></a>
<?php else: ?><button type="button" class="na-ch<?= $isOn ? ' na-chon' : '' ?>" role="switch" aria-checked="<?= $isOn ? 'true' : 'false' ?>" aria-label="<?= h($cl . ': ' . $t['label']) ?>" data-key="<?= h($key) ?>" data-p-channel="<?= h($c) ?>" data-p-action="save_rule"<?= ($canEdit && !$locked) ? ' data-sl-save="' . h($ajax) . '"' : ' disabled' ?>><?= h($cl) ?><small><?= $isOn ? 'On' : 'Off' ?></small></button><?php endif; ?>
<?php endforeach; ?>
<?php if (isset($t['inapp'])): ?><a class="na-ch<?= (int) $t['inapp']['on'] ? ' na-chon' : '' ?>" href="<?= h($t['link']) ?>#inapp">In-app<small><?= (int) $t['inapp']['on'] ?> of <?= (int) $t['inapp']['total'] ?></small></a><?php else: ?><span class="na-ch na-chx">In-app<small>Not sent</small></span><?php endif; ?>
</div>
<?php endif; ?>
<small class="na-mo">This month: <b><?= sl_num((int) $t['sent']) ?></b> sent<?= $legacy ? ' · old screen' : '' ?></small>
</div>
<?php endforeach; ?>
</section>
</div>
<?php endforeach; ?>
<div data-na-empty hidden><?= sl_mxEmpty('bolt', 'No trigger matches') ?></div>
<p class="mx-note">The old template list now lives here: Edit on a trigger opens its text. Survey invitations are set in Surveys.<?= $d['workerLast'] !== '' ? ' Worker ran ' . h(date('M j, H:i', strtotime($d['workerLast']))) . '.' : ' The message worker has not run yet.' ?></p>
<div class="na-chips"><a href="<?= h($d['statusesUrl'] ?? sl_route('CommsStatuses')) ?>"><i class="ic ic-sm i-track" aria-hidden="true"></i>Status messages</a><a href="<?= h(sl_route('CommsSurveys')) ?>"><i class="ic ic-sm i-star" aria-hidden="true"></i>Surveys</a><a href="<?= h(sl_route('MessageTemplates')) ?>"><i class="ic ic-sm i-file" aria-hidden="true"></i>Templates</a><?php if ($isAdmin): ?><a href="<?= h($d['settingsUrl'] ?? sl_route('CommsSettings')) ?>"><i class="ic ic-sm i-cog" aria-hidden="true"></i>Settings</a><?php endif; ?></div>
<?php endif; ?>
</main>
