<?php
/**
 * M-NotifStudio: the words of one automatic message, per channel (notify_studio.php?key=&ch=). Reads and writes like the
 * web editor: sl_caTemplateValues() and ajax/comms/automation_ajax.php (template_save | inapp_save | test_send | template_reset).
 * An e-mail is a block design: it is shown here and opened in the full editor.
 */
require_once CDP_ROOT . '/helpers/sl_mx.php';
$slPhone['tab'] = 'Menu';
include_once __DIR__ . '/_na_more.php';
$slPhone['scripts'][] = 'dataJs/sl/phone/na_studio.js';
$ajax = 'ajax/comms/automation_ajax.php';
$canEdit = !empty($d['canEdit']);
$list = []; // label of the group => [key => label]
foreach (!empty($d['ready']) ? sl_caStatusRows() : [] as $r) $list['When a status is set'][$r['key']] = $r['label'] ?? cdp_commTriggerLabel($r['key']);
foreach ((array) ($d['catalogue'] ?? []) as $g) foreach ($g['triggers'] as $t) if ($t['engine'] === 'comms' && $t['key'] !== 'status:*') $list[$g['label']][$t['key']] = $t['label'];
$keys = array_merge([], ...array_map('array_keys', array_values($list)));
$key = in_array((string) ($d['asked'] ?? ''), $keys, true) ? (string) $d['asked'] : '';
if ($key === '') foreach ($keys as $k) if (preg_match('/ready for pick/i', cdp_commTriggerLabel($k))) { $key = $k; break; } // the message people ask for most
if ($key === '') $key = (string) ($keys[0] ?? '');
$tv = $key !== '' ? sl_caTemplateValues($key) : null;
$chL = ['whatsapp' => 'WhatsApp', 'sms' => 'SMS', 'email' => 'Email'] + ($tv && isset($tv['inapp']) ? ['inapp' => 'Bell'] : []);
$ch = isset($chL[$_GET['ch'] ?? '']) ? (string) $_GET['ch'] : 'whatsapp';
$fill = function (string $t) use ($tv): string {
    return preg_replace_callback('/\{([a-z0-9_]+)\}/i', fn($m) => is_scalar($tv['sample'][$m[1]] ?? null) ? (string) $tv['sample'][$m[1]] : $m[0], $t);
};
$body = '';
if ($tv) $body = $ch === 'inapp' ? (string) $tv['inapp']['body'] : ($ch === 'email' ? '' : (string) $tv['values'][$ch]['body']);
$on = $tv ? ($ch === 'inapp' ? !empty($tv['inapp']['on']) : !empty($tv['enabled'][$ch])) : false;
$saved = $tv && ($ch === 'inapp' ? !empty($tv['inapp']['custom']) : strpos((string) $tv['sources'][$ch], 'saved') === 0);
$full = $key === '' ? '' : (cdp_commTriggerStatusId($key) > 0 ? sl_route('CommsStatuses', ['view' => 'web', 'status' => cdp_commTriggerStatusId($key)]) : sl_route('CommsAutomations', ['view' => 'web', 'edit' => $key]));
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-ph-msg.css')) ?>">
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-na.css')) ?>">
<?= sl_phoneTop('Notification studio', '', ['back' => sl_route('NotificationCenter')], na_more(array_filter([
    ['icon' => 'bolt', 'label' => 'Automations', 'sub' => 'Switch channels on and off', 'href' => sl_route('CommsAutomations')],
    $full !== '' ? ['icon' => 'edit', 'label' => 'Open the full editor', 'sub' => 'Other languages and e-mail blocks', 'href' => $full] : null,
]), false)) ?>
<main class="mx-body">
<?php if (!$tv): ?>
<?= sl_phoneState('alert', 'Messages are not set up yet', 'The message tables could not be created. A developer needs to give the database user the CREATE right once.', [['Communications', sl_route('CommsHub')]], 'warn') ?>
<?php else: ?>
<div class="mx-f"><small>Channel</small><nav class="mx-fseg" aria-label="Channel"><?php foreach ($chL as $c => $l): ?><a href="<?= h(sl_url(['key' => $key, 't' => null, 'ch' => $c])) ?>"<?= $c === $ch ? ' class="on" aria-current="true"' : '' ?>><?= h($l) ?></a><?php endforeach; ?></nav></div>
<form id="na-studio" method="post" action="<?= h($ajax) ?>" class="na-stack" data-channel="<?= h($ch) ?>">
<input type="hidden" name="key" value="<?= h($key) ?>"><input type="hidden" name="channel" value="<?= h($ch) ?>"><input type="hidden" name="language" value="en"><input type="hidden" name="enabled" id="na-st-on" value="<?= $on ? 1 : 0 ?>">
<?php if ($ch !== 'email'): ?>
<section class="mx-card pm-wa"><div class="mx-msg"><p data-na-pv><?= h($body !== '' ? $fill($body) : 'No text yet.') ?></p><small>Example customer · <?= $saved ? 'your own words' : 'ready-made text' ?></small></div></section>
<?php else: ?>
<section class="mx-card pm-wa"><div class="mx-msg"><p><b><?= h($fill((string) $tv['values']['email']['subject'])) ?: 'No subject yet' ?></b></p><small>Subject · the e-mail has <?= count((array) ($tv['values']['email']['design']['blocks'] ?? [])) ?> blocks</small></div></section>
<?php endif; ?>
<section class="mx-card mx-form">
<?php if ($ch !== 'email'): ?><label class="mx-f"><small>Message</small><textarea class="mx-in" name="body" rows="5" maxlength="<?= $ch === 'inapp' ? 350 : 4000 ?>" data-na-body<?= $canEdit ? '' : ' readonly' ?>><?= h($body) ?></textarea></label><?php endif; ?>
<label class="mx-f"><small>Send</small><span class="pm-sel"><select class="mx-in" data-na-go aria-label="When to send this message"><?php foreach ($list as $gl => $items): ?><optgroup label="<?= h($gl) ?>"><?php foreach ($items as $k => $l): ?><option value="<?= h(sl_url(['key' => $k, 't' => null, 'ch' => $ch === 'inapp' ? null : $ch])) ?>"<?= $k === $key ? ' selected' : '' ?>><?= h((strpos($k, 'status:') === 0 ? 'When status = ' : '') . $l) ?></option><?php endforeach; ?></optgroup><?php endforeach; ?></select><i class="ic ic-sm i-down" aria-hidden="true"></i></span></label>
<div class="mx-tg na-tgin"><span class="mx-rm"><b>Send it by <?= h($ch === 'inapp' ? 'the bell in the app' : $chL[$ch]) ?></b><small><?= $canEdit ? 'Saved together with the text' : 'Only an administrator changes this' ?></small></span><button type="button" class="mx-sw<?= $on ? ' on' : '' ?>" role="switch" aria-checked="<?= $on ? 'true' : 'false' ?>" aria-label="Send it by <?= h($chL[$ch]) ?>" data-input="#na-st-on"<?= $canEdit && $ch !== 'email' ? '' : ($canEdit ? ' data-sl-save="' . h($ajax) . '" data-key="' . h($key) . '" data-p-action="save_rule" data-p-channel="email"' : ' disabled') ?>></button></div>
</section>
<?php if ($ch !== 'email' && $canEdit && ($tags = array_keys((array) ($tv['tags'][$ch === 'inapp' ? 'whatsapp' : $ch] ?? [])))): ?>
<div class="mx-chips" role="group" aria-label="Words filled in for each customer"><?php foreach ($tags as $v): if (!is_string($v) || ($ch === 'inapp' && strpos($v, 'pickup_code') === 0)) continue; $v = trim($v, '{}'); ?><button type="button" data-na-ins="{<?= h($v) ?>}">{<?= h($v) ?>}</button><?php endforeach; ?></div>
<?php endif; ?>
<div class="mx-btns"><?php if ($ch === 'email'): ?><a class="mx-btn" href="<?= h($full) ?>"><?= $canEdit ? 'Edit the e-mail' : 'See the e-mail' ?></a><?php elseif ($canEdit): ?><button type="submit" class="mx-btn">Save template</button><?php if ($ch !== 'inapp'): ?><button type="button" class="mx-btn sec" data-na-test>Send me a test</button><?php endif; ?><?php endif; ?></div>
<?php if ($canEdit && $saved && $ch !== 'email'): ?><button type="button" class="mx-btn sec" data-na-reset data-sl-yes="Use the ready-made text" data-sl-confirm="Go back to the ready-made text? Your own words for this channel are removed.">Go back to the ready-made text</button><?php endif; ?>
<?php if (!$canEdit): ?><p class="mx-note">Only administrators, or staff with the notification rules permission, change these texts.</p><?php endif; ?>
</form>
<script type="application/json" id="na-st-sample"><?= json_encode(array_filter((array) $tv['sample'], 'is_scalar'), JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
<?php endif; ?>
</main>
