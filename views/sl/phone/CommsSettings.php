<?php
/**
 * M-CommsSet: Notifications & Messages > Settings on a phone (comms_settings.php). Same $d as the web view
 * (views/sl/data/comms_settings.php): status per channel, wa, sms, email, rules, consent, king, costs, me.
 * Every form posts to ajax/comms/settings_ajax.php with the web form's field names (set_channel, save_whatsapp,
 * save_sms, save_rules, save_king, test, rotate_key); only the fields sent change. Provider keys are only shown
 * and editable for people with the API settings permission (acc.secrets); everyone else sees the state.
 */
require_once CDP_ROOT . '/helpers/sl_mx.php';
$slPhone['tab'] = 'Menu';
include_once __DIR__ . '/_na_more.php';
$slPhone['scripts'][] = 'dataJs/sl/phone/na.js';
$acc = $d['acc'];
$st = $d['status'];
$wa = $d['wa'];
$sms = $d['sms'];
$em = $d['email'];
$r = $d['rules'];
$kg = $d['king'];
$co = $d['costs'];
$ajax = $d['ajax'];
$sec = $acc['secrets'] && !$d['demo'];
$csrf = '<input type="hidden" name="' . h(cdp_csrf_param()) . '" value="' . h(cdp_csrf_token()) . '">';
$swHtml = function (string $label, bool $on, string $inputId = '', string $save = '', array $p = [], bool $dis = false): string {
    $a = ' class="mx-sw' . ($on ? ' on' : '') . '" role="switch" aria-checked="' . ($on ? 'true' : 'false') . '" aria-label="' . h($label) . '"';
    if ($inputId !== '') $a .= ' data-input="#' . $inputId . '"';
    if ($save !== '') { $a .= ' data-sl-save="' . h($save) . '"'; foreach ($p as $k => $v) $a .= ' data-p-' . $k . '="' . h((string) $v) . '"'; }
    return '<button type="button"' . $a . ($dis ? ' disabled' : '') . '></button>';
};
$money = fn($v) => trim(($co['currency'] ?? '') . ' ' . number_format((float) $v, 2));
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-na.css')) ?>">
<?= sl_phoneTop('Message settings', 'Channels, rules, consent and the bot', ['back' => sl_route('CommsHub')], na_more([
    ['icon' => 'bolt', 'label' => 'Automations', 'href' => sl_route('CommsAutomations')],
    ['icon' => 'inbox', 'label' => 'Outbox', 'href' => sl_route('CommsOutbox')],
    ...(sl_phoneMayOpen(sl_route('MessageCosts')) ? [['icon' => 'dollar', 'label' => 'Message costs', 'href' => sl_route('MessageCosts')]] : []),
])) ?>
<main class="mx-body">
<?php $naTab = 'commssettings'; include __DIR__ . '/_na_nav.php'; ?>
<?php if (empty($acc['view'])): ?>
<?= sl_mxEmpty('lock', 'Administrators only', 'Message settings are changed by an administrator.') ?>
<?php else: ?>
<?php if (empty($d['ready'])): ?><div class="mx-ban warn"><i class="ic ic-sm i-alert" aria-hidden="true"></i><span>The message tables could not be created. The database user needs the CREATE privilege once.</span></div><?php endif; ?>
<?php if ($d['demo']): ?><div class="mx-ban info"><i class="ic ic-sm i-info" aria-hidden="true"></i><span>Demo mode: settings are shown but not saved.</span></div><?php endif; ?>
<?php if (!$r['enabled']): ?><div class="mx-ban warn"><i class="ic ic-sm i-pause" aria-hidden="true"></i><span>Automatic messages are paused. Switch them on under Sending rules.</span></div><?php endif; ?>
<section class="mx-k c2" aria-label="Channels">
<?= na_kpi('wa', 'WhatsApp', $st['whatsapp']['state'], [], $st['whatsapp']['provider'], '', false, $st['whatsapp']['ok'] ? 'up' : ($st['whatsapp']['warn'] ? 'down' : '')) ?>
<?= na_kpi('sms', 'SMS', $st['sms']['state'], [], $st['sms']['provider'], '', false, $st['sms']['ok'] ? 'up' : ($st['sms']['warn'] ? 'down' : '')) ?>
<?= na_kpi('mail', 'E-mail', $st['email']['state'], [], $st['email']['provider'] . ($em['from'] !== '' ? ' · ' . $em['from'] : ''), '', false, $st['email']['ok'] ? 'up' : '') ?>
<?= na_kpi('dollar', 'Spent this month', $co['currency'] !== '' || $co['total'] > 0 ? $money($co['total']) : 'No rates', [], $co['currency'] === '' ? 'no rates entered yet' : 'WhatsApp ' . number_format((float) $co['spent']['whatsapp'], 2) . ' · SMS ' . number_format((float) $co['spent']['sms'], 2), '', true) ?>
</section>
<div class="na-chips">
<a href="#s-wa"><i class="ic ic-sm i-wa" aria-hidden="true"></i>WhatsApp</a><a href="#s-sms"><i class="ic ic-sm i-sms" aria-hidden="true"></i>SMS</a><a href="#s-mail"><i class="ic ic-sm i-mail" aria-hidden="true"></i>E-mail</a><a href="#s-rules"><i class="ic ic-sm i-bolt" aria-hidden="true"></i>Sending rules</a><a href="#s-consent"><i class="ic ic-sm i-shield" aria-hidden="true"></i>Consent and opt-out</a><a href="#king"><i class="ic ic-sm i-ai" aria-hidden="true"></i><?= h($kg['name']) ?> (WhatsApp bot)</a><a href="<?= h($co['url']) ?>"><i class="ic ic-sm i-dollar" aria-hidden="true"></i>Costs</a><a href="#s-test"><i class="ic ic-sm i-send" aria-hidden="true"></i>Test send</a>
</div>

<div class="mx-sec" id="s-wa"><h2>WhatsApp</h2><small><?= h($st['whatsapp']['provider']) ?></small></div>
<section class="mx-card mx-tgs"><div class="mx-tg"><span class="mx-rm"><b>WhatsApp switched on</b><small>Off stops every WhatsApp message with either provider. The inbox still receives.</small></span><?= $swHtml('WhatsApp switched on', $wa['active'], '', $d['demo'] ? '' : $ajax, ['action' => 'set_channel', 'key' => 'active_whatsapp'], $d['demo'] || $st['whatsapp']['state'] === 'Not set up') ?></div></section>
<?php if ($sec): ?>
<form class="mx-card mx-form na-form" method="post" action="<?= h($ajax) ?>" data-sl-form><?= $csrf ?><input type="hidden" name="action" value="save_whatsapp"><input type="hidden" name="wa_provider" id="wa-prov" value="<?= h($wa['provider']) ?>">
<label class="mx-f"><small>Provider</small><div class="mx-fseg" data-mx-pick="#wa-prov"><button type="button" class="<?= $wa['provider'] === 'ultramsg' ? 'on' : '' ?>" data-value="ultramsg">UltraMsg (your phone, by QR)</button><button type="button" class="<?= $wa['provider'] === 'cloud' ? 'on' : '' ?>" data-value="cloud">Meta WhatsApp Cloud API</button></div></label>
<label class="mx-f"><small>Instance address (UltraMsg)</small><input class="mx-inp mono" type="url" name="api_ws_url" value="<?= h($wa['url']) ?>" placeholder="https://api.ultramsg.com/instance…" inputmode="url"></label>
<label class="mx-f"><small>Token</small><input class="mx-inp" type="password" name="api_ws_token" value="" placeholder="<?= $wa['token_set'] ? '•••••••••••• saved · leave empty to keep' : 'Paste the token' ?>" autocomplete="off"></label>
<label class="mx-f"><small>Phone number ID (Meta Cloud)</small><input class="mx-inp mono" type="text" name="wa_cloud_phone_id" value="<?= h($wa['cloud_phone_id']) ?>" placeholder="Only for the Cloud API"></label>
<label class="mx-f"><small>Webhook address</small><div class="mx-in"><span class="mono"><?= h($wa['webhook']) ?></span></div><small class="mx-fh">Paste it in the provider dashboard · <button type="button" class="mx-lnk" data-na-copy="<?= h($wa['webhook']) ?>">Copy</button> · <button type="button" class="mx-lnk" data-na-post="<?= h($ajax) ?>" data-p-action="rotate_key" data-sl-confirm="Make a new webhook key? The old address stops working." data-sl-reload>Rotate key</button></small></label>
<?php if (!empty($wa['site_url_missing'])): ?><div class="mx-ban warn"><i class="ic ic-sm i-alert" aria-hidden="true"></i><span>The site address is not set, so the webhook cannot be built. Set it under Company settings.</span></div><?php endif; ?>
<div class="mx-two"><button type="submit" class="mx-btn"><i class="ic ic-sm i-check" aria-hidden="true"></i>Save WhatsApp</button><a class="mx-btn sec" href="<?= h($wa['connect_url']) ?>">Link the phone</a></div>
</form>
<?php else: ?>
<section class="mx-card mx-form"><label class="mx-f"><small>Provider</small><div class="mx-in"><span><?= h($st['whatsapp']['provider']) ?></span></div></label><label class="mx-f"><small>Keys</small><div class="mx-in"><span><?= $st['whatsapp']['state'] === 'Not set up' ? 'Not entered yet' : 'Saved' ?></span></div></label><p class="mx-note" style="margin:0">Provider addresses and tokens are changed by a super admin or someone with the API settings permission.</p></section>
<?php endif; ?>

<div class="mx-sec" id="s-sms"><h2>SMS · Hubtel and mNotify</h2></div>
<?php if ($sec): ?>
<form class="mx-card na-form" method="post" action="<?= h($ajax) ?>" data-sl-form><?= $csrf ?><input type="hidden" name="action" value="save_sms">
<input type="hidden" name="active_sms" id="sms-on" value="<?= $sms['active'] ? '1' : '0' ?>"><input type="hidden" name="hubtel_enabled" id="sms-hub" value="<?= $sms['hub_on'] ? '1' : '0' ?>"><input type="hidden" name="mnotify_enabled" id="sms-mn" value="<?= $sms['mn_on'] ? '1' : '0' ?>"><input type="hidden" name="sms_fallback" id="sms-fb" value="<?= $sms['fallback'] ? '1' : '0' ?>"><input type="hidden" name="sms_default_provider" id="sms-def" value="<?= h($sms['default']) ?>">
<div class="mx-tgs">
<div class="mx-tg"><span class="mx-rm"><b>SMS switched on</b><small>Off stops every SMS with either provider.</small></span><?= $swHtml('SMS switched on', $sms['active'], 'sms-on') ?></div>
<div class="mx-tg"><span class="mx-rm"><b>Hubtel on</b><small><?= $sms['hub_ready'] ? 'Sender ID ' . h($sms['hub_sender'] ?: '—') : 'Keys not entered yet' ?></small></span><?= $swHtml('Hubtel on', $sms['hub_on'], 'sms-hub') ?></div>
<div class="mx-tg"><span class="mx-rm"><b>mNotify on</b><small><?= $sms['mn_ready'] ? 'Sender ID ' . h($sms['mn_sender'] ?: '—') : 'Key not entered yet' ?></small></span><?= $swHtml('mNotify on', $sms['mn_on'], 'sms-mn') ?></div>
<div class="mx-tg"><span class="mx-rm"><b>Use the other provider when one fails</b></span><?= $swHtml('Use the other provider when one fails', $sms['fallback'], 'sms-fb') ?></div>
</div>
<div class="mx-form" style="padding-top:0">
<label class="mx-f"><small>Try first</small><div class="mx-fseg" data-mx-pick="#sms-def"><?php foreach ($sms['providers'] as $pk => $pl): ?><button type="button" class="<?= $sms['default'] === $pk ? 'on' : '' ?>" data-value="<?= h($pk) ?>"><?= h($pl) ?></button><?php endforeach; ?></div></label>
<div class="mx-two"><label class="mx-f"><small>Hubtel Client ID</small><input class="mx-inp mono" type="text" name="hubtel_client_id" value="<?= h($sms['hub_id']) ?>" autocomplete="off"></label><label class="mx-f"><small>Hubtel Client Secret</small><input class="mx-inp" type="password" name="hubtel_client_secret" value="" placeholder="<?= $sms['hub_secret_set'] ? '•••• saved' : 'Paste' ?>" autocomplete="off"></label></div>
<div class="mx-two"><label class="mx-f"><small>Hubtel Sender ID</small><input class="mx-inp" type="text" name="hubtel_sender_id" value="<?= h($sms['hub_sender']) ?>" maxlength="11"></label><label class="mx-f"><small>mNotify Sender ID</small><input class="mx-inp" type="text" name="mnotify_sender_id" value="<?= h($sms['mn_sender']) ?>" maxlength="11"></label></div>
<label class="mx-f"><small>mNotify API key</small><input class="mx-inp" type="password" name="mnotify_api_key" value="" placeholder="<?= $sms['mn_key_set'] ? '•••• saved · leave empty to keep' : 'Paste the key' ?>" autocomplete="off"></label>
<button type="submit" class="mx-btn"><i class="ic ic-sm i-check" aria-hidden="true"></i>Save SMS</button>
</div>
</form>
<?php else: ?>
<section class="mx-card mx-tgs">
<div class="mx-tg"><span class="mx-rm"><b>SMS switched on</b><small><?= h($st['sms']['provider']) ?></small></span><?= $swHtml('SMS switched on', $sms['active'], '', $d['demo'] ? '' : $ajax, ['action' => 'set_channel', 'key' => 'active_sms'], $d['demo'] || $st['sms']['state'] === 'Not set up') ?></div>
<div class="mx-tg"><span class="mx-rm"><b>Hubtel</b><small><?= $sms['hub_ready'] ? ($sms['hub_on'] ? 'On' : 'Off') . ' · Sender ID ' . h($sms['hub_sender'] ?: '—') : 'Keys not entered yet' ?></small></span></div>
<div class="mx-tg"><span class="mx-rm"><b>mNotify</b><small><?= $sms['mn_ready'] ? ($sms['mn_on'] ? 'On' : 'Off') . ' · Sender ID ' . h($sms['mn_sender'] ?: '—') : 'Key not entered yet' ?></small></span></div>
</section>
<?php endif; ?>

<div class="mx-sec" id="s-mail"><h2>E-mail</h2><small><?= h($em['mailer']) ?></small></div>
<section class="mx-card mx-form">
<label class="mx-f"><small>From</small><div class="mx-in"><span><?= h(trim($em['from_name'] . ' <' . $em['from'] . '>')) ?: 'Not set' ?></span></div></label>
<?php if ($em['mailer'] === 'SMTP'): ?><label class="mx-f"><small>SMTP server</small><div class="mx-in"><span class="mono"><?= $em['host'] !== '' ? h($em['host'] . ':' . $em['port'] . ($em['secure'] !== 'none' ? ' · ' . strtoupper($em['secure']) : '')) : 'Not set' ?></span></div></label><?php endif; ?>
<p class="mx-note" style="margin:0"><?= $sec ? 'SMTP server, user and password are edited on the full page.' : 'E-mail server settings are changed by a super admin or someone with the API settings permission.' ?><?php if ($sec): ?> <a class="na-inl" href="<?= h(sl_url(['view' => 'web'])) ?>#email">Open the full page</a><?php endif; ?></p>
</section>

<div class="mx-sec" id="s-rules"><h2>Sending rules</h2><?php if ($r['last_run'] !== ''): ?><small>last run <?= h(sl_ago($r['last_run'])) ?></small><?php endif; ?></div>
<form class="mx-card na-form" method="post" action="<?= h($ajax) ?>" data-sl-form><?= $csrf ?><input type="hidden" name="action" value="save_rules">
<input type="hidden" name="enabled" id="ru-on" value="<?= $r['enabled'] ? '1' : '0' ?>"><input type="hidden" name="campaign_needs_approval" id="ru-appr" value="<?= $r['approval'] ? '1' : '0' ?>">
<div class="mx-tgs">
<div class="mx-tg"><span class="mx-rm"><b>Automatic messages on</b><small>Status messages, reminders and surveys go out by themselves</small></span><?= $swHtml('Automatic messages on', $r['enabled'], 'ru-on', '', [], $d['demo']) ?></div>
<div class="mx-tg"><span class="mx-rm"><b>Campaigns need approval</b><small>A second administrator approves a campaign before it is sent</small></span><?= $swHtml('Campaigns need approval', $r['approval'], 'ru-appr', '', [], $d['demo']) ?></div>
</div>
<div class="mx-form" style="padding-top:0">
<div class="mx-two"><label class="mx-f"><small>Quiet hours from</small><input class="mx-inp" type="time" name="quiet_start" value="<?= h($r['quiet_start']) ?>"></label><label class="mx-f"><small>Until</small><input class="mx-inp" type="time" name="quiet_end" value="<?= h($r['quiet_end']) ?>"></label></div>
<div class="mx-two"><label class="mx-f"><small>Pickup reminder after (days)</small><input class="mx-inp" type="number" name="claim_after_days" min="0" max="365" value="<?= (int) $r['claim_after_days'] ?>"></label><label class="mx-f"><small>Then every (days)</small><input class="mx-inp" type="number" name="claim_every_days" min="1" max="365" value="<?= (int) $r['claim_every_days'] ?>"></label></div>
<div class="mx-two"><label class="mx-f"><small>Pickup reminders at most</small><input class="mx-inp" type="number" name="claim_max" min="0" max="50" value="<?= (int) $r['claim_max'] ?>"></label><label class="mx-f"><small>Messages per run</small><input class="mx-inp" type="number" name="batch_size" min="1" max="10000" value="<?= (int) $r['batch_size'] ?>"></label></div>
<div class="mx-two"><label class="mx-f"><small>Unpaid reminder after (days)</small><input class="mx-inp" type="number" name="pay_after_days" min="0" max="365" value="<?= (int) $r['pay_after_days'] ?>"></label><label class="mx-f"><small>Then every (days)</small><input class="mx-inp" type="number" name="pay_every_days" min="1" max="365" value="<?= (int) $r['pay_every_days'] ?>"></label></div>
<div class="mx-two"><label class="mx-f"><small>Unpaid reminders at most</small><input class="mx-inp" type="number" name="pay_max" min="0" max="50" value="<?= (int) $r['pay_max'] ?>"></label><label class="mx-f"><small>Only from (amount)</small><input class="mx-inp" type="number" name="pay_min_amount" min="0" step="0.01" value="<?= h($r['pay_min_amount']) ?>"></label></div>
<label class="mx-f"><small>Currency shown in messages</small><input class="mx-inp" type="text" name="currency" value="<?= h($r['currency']) ?>" maxlength="8" placeholder="GHS"></label>
<?php if (!$d['demo']): ?><button type="submit" class="mx-btn"><i class="ic ic-sm i-check" aria-hidden="true"></i>Save sending rules</button><?php endif; ?>
</div>
</form>

<div class="mx-ban info" id="s-consent"><i class="ic ic-sm i-shield" aria-hidden="true"></i><span>Consent always wins: STOP, UNSUBSCRIBE or OPT OUT stops WhatsApp and every offer; status SMS and e-mails still go.</span></div>
<?php $cn = $d['consent']; ?>
<section class="mx-card mx-kv na-kv">
<div><span>Opted out of everything</span><b><?= sl_num((int) $cn['optout']) ?></b></div>
<div><span>WhatsApp off / SMS off / e-mail off</span><b><?= sl_num((int) $cn['wa_off']) ?> / <?= sl_num((int) $cn['sms_off']) ?> / <?= sl_num((int) $cn['email_off']) ?></b></div>
<div><span>Agreed to offers</span><b>WhatsApp <?= sl_num((int) $cn['mkt']['whatsapp']) ?> · SMS <?= sl_num((int) $cn['mkt']['sms']) ?> · e-mail <?= sl_num((int) $cn['mkt']['email']) ?></b></div>
<?php if ((int) $cn['unsub']): ?><div><span>Unsubscribed by link</span><b><?= sl_num((int) $cn['unsub']) ?></b></div><?php endif; ?>
</section>
<p class="mx-note">Change one customer's choices under <a class="na-inl" href="<?= h($d['links']['customers']) ?>">Customer history</a>.</p>

<div class="mx-sec" id="king"><h2><?= h($kg['name']) ?> · WhatsApp bot</h2><small><?= (int) $kg['today'] ?> replies today</small></div>
<form class="mx-card na-form" method="post" action="<?= h($ajax) ?>" data-sl-form><?= $csrf ?><input type="hidden" name="action" value="save_king"><input type="hidden" name="bot_enabled" id="kg-on" value="<?= $kg['on'] ? '1' : '0' ?>">
<div class="mx-tgs"><div class="mx-tg"><span class="mx-rm"><b>Answer customers on WhatsApp</b><small><?= !empty($kg['ai']['ok']) ? 'Replies to questions about shipments, balances and opening hours' : h($kg['name']) . ' is not set up yet · ' ?><?php if (empty($kg['ai']['ok'])): ?><a class="na-inl" href="<?= h($d['links']['ai']) ?>">AI center</a><?php endif; ?></small></span><?= $swHtml('Answer customers on WhatsApp', $kg['on'], 'kg-on', '', [], $d['demo'] || empty($kg['ai']['ok'])) ?></div></div>
<div class="mx-form" style="padding-top:0">
<label class="mx-f"><small>Replies per day at most</small><input class="mx-inp" type="number" name="bot_daily_cap" min="0" max="100000" value="<?= (int) $kg['cap'] ?>"></label>
<label class="mx-f"><small>Extra instructions</small><textarea class="mx-inp" name="bot_instructions" rows="3" placeholder="e.g. Never promise a delivery date; hand over to a person for complaints."><?= h($kg['instructions']) ?></textarea></label>
<div class="mx-two"><?php if (!$d['demo']): ?><button type="submit" class="mx-btn"><i class="ic ic-sm i-check" aria-hidden="true"></i>Save bot</button><?php endif; ?><a class="mx-btn sec" href="<?= h($kg['persona_url']) ?>">Persona</a></div>
</div>
</form>

<div class="mx-sec" id="s-test"><h2>Test send</h2><small>goes to you</small></div>
<form class="mx-card mx-form na-form" method="post" action="<?= h($ajax) ?>" data-sl-form><?= $csrf ?><input type="hidden" name="action" value="test"><input type="hidden" name="test_channel" id="ts-ch" value="whatsapp">
<label class="mx-f"><small>Channel</small><div class="mx-fseg" data-mx-pick="#ts-ch"><button type="button" class="on" data-value="whatsapp">WhatsApp</button><button type="button" data-value="sms">SMS</button><button type="button" data-value="email">E-mail</button></div></label>
<label class="mx-f"><small>Phone number (WhatsApp or SMS)</small><input class="mx-inp" type="tel" name="test_phone" value="<?= h($d['me']['phone']) ?>" placeholder="+233…" inputmode="tel"></label>
<label class="mx-f"><small>E-mail address</small><input class="mx-inp" type="email" name="test_email" value="<?= h($d['me']['email']) ?>" placeholder="you@example.com" inputmode="email"></label>
<div class="mx-two"><button type="submit" class="mx-btn sec" <?= $d['demo'] ? 'disabled' : '' ?>><i class="ic ic-sm i-send" aria-hidden="true"></i>Send test</button><a class="mx-btn sec" href="<?= h($d['links']['outbox']) ?>">Outbox</a></div>
<p class="mx-note" style="margin:0">Each WhatsApp or SMS test costs a message; at most 10 an hour. The result shows in the Outbox.</p>
</form>
<?php endif; ?>
</main>
