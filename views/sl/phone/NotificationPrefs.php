<?php
/**
 * M-CPrefsLink "Notification preferences" (comms_preferences.php, view NotificationPrefs): the signed link from
 * SMS / e-mail (no sign-in) or the signed-in customer. The real form of the page (same field names, same CSRF rules);
 * the switches and checkboxes drive hidden inputs (dataJs/sl/phone/prefs_form.js). Expired link: its own state.
 */
$slPhone['nav'] = 'none';
$slPhone['cls'] = 'mx-bare';
$slPhone['scripts'][] = 'dataJs/sl/phone/prefs_form.js';
$p = (array) ($d['p'] ?? []);
$muted = array_filter(explode(',', (string) ($p['muted_events'] ?? '')));
$events = (array) ($d['events'] ?? []);
$onN = count(array_filter(array_keys($events), fn($k) => !in_array($k, $muted, true)));
$none = !empty($p['opted_out_all']);
$sw = function (string $name, string $label, bool $on, string $icon, string $sub = ''): string {
    return '<div class="mx-tg">' . ($icon !== '' ? '<span class="mx-li"><i class="ic i-' . h($icon) . '" aria-hidden="true"></i></span>' : '') . '<span class="mx-rm"><b>' . h($label) . '</b>' . ($sub !== '' ? '<small>' . h($sub) . '</small>' : '') . '</span>'
        . '<input type="checkbox" name="' . h($name) . '" value="1"' . ($on ? ' checked' : '') . ' hidden data-pf-in="' . h($name) . '">'
        . '<button type="button" class="mx-sw' . ($on ? ' on' : '') . '" role="switch" aria-checked="' . ($on ? 'true' : 'false') . '" aria-label="' . h($label) . '" data-pf-sw="' . h($name) . '"></button></div>';
};
require_once __DIR__ . '/_ca_more.php';
?>
<?= sl_caCss() ?>
<main class="mx-body">
<header class="b4-brand"><a class="b4-logo" href="<?= h(sl_route('Main')) ?>"><?= sl_brandLogo('color', 30) ?></a><span class="b4-lock"><i class="ic ic-sm i-lock" aria-hidden="true"></i><?= ($d['source'] ?? '') === 'link' ? 'Signed link · no sign-in' : 'Your account' ?></span></header>
<?php if (empty($d['uid'])): ?>
<div class="b4-st"><section class="b4-end warn"><span class="b4-endi"><i class="ic i-lock" aria-hidden="true"></i></span><b>This link has expired</b><p>Preference links stop working after a while. Sign in to change your messages from the app.</p></section>
<div class="mx-btns"><a class="mx-btn" href="<?= h(sl_route('Login')) ?>">Sign in</a><a class="mx-btn sec" href="<?= h(sl_route('PublicTracking')) ?>">Track a parcel</a></div></div>
<?php else: ?>
<form method="post" action="comms_preferences.php" class="b4-st" data-pf>
<?php if (($d['source'] ?? '') === 'link'): ?><input type="hidden" name="t" value="<?= h($d['token']) ?>"><?php else: ?><input type="hidden" name="<?= h(cdp_csrf_param()) ?>" value="<?= h(cdp_csrf_token()) ?>"><?php endif; ?>
<div class="b4-head"><h1 class="b4-h1">Notification preferences</h1><p class="b4-lede"><?php if (($d['name'] ?? '') !== ''): ?>For <b><?= h($d['name']) ?></b><?= ($d['locker'] ?? '') !== '' ? ' · locker ' . h($d['locker']) : '' ?>. <?php endif; ?>Changes apply to every parcel on this account.</p></div>
<?php if (!empty($d['saved'])): ?><div class="mx-ban ok" role="status"><i class="ic ic-sm i-check" aria-hidden="true"></i><span>Preferences saved · <?= h(date('H:i')) ?></span></div><?php endif; ?>
<?php if (!empty($d['error'])): ?><div class="mx-ban warn" role="alert"><i class="ic ic-sm i-alert" aria-hidden="true"></i><span><?= h($d['error']) ?></span></div><?php endif; ?>
<section class="mx-card mx-tgs b4-mute"><?= $sw('opted_out_all', 'Do not send me any messages', $none, 'ban', 'Security codes are always sent') ?></section>
<div class="mx-ban warn" data-pf-none-ban<?= $none ? '' : ' hidden' ?>><i class="ic ic-sm i-alert" aria-hidden="true"></i><span>All shipment updates and offers are paused. You will still get sign-in and pickup codes.</span></div>
<div data-pf-body<?= $none ? ' style="opacity:.5"' : '' ?>>
<div class="mx-sec"><h2>Shipment updates by</h2></div>
<section class="mx-card mx-tgs">
<?= $sw('whatsapp', 'WhatsApp', !empty($p['whatsapp']), 'whatsapp', (string) ($d['phone'] ?? '')) ?>
<?= $sw('sms', 'SMS', !empty($p['sms']), 'sms', (string) ($d['phone'] ?? '')) ?>
<?= $sw('email', 'E-mail', !empty($p['email']), 'mail', (string) ($d['email'] ?? '')) ?>
</section>
<div class="mx-sec"><h2>Which updates</h2><small class="b4-sm"><span data-pf-count><?= $onN ?></span> of <?= count($events) ?> on</small></div>
<section class="b4-cks">
<?php foreach ($events as $k => $ev): $on = !in_array($k, $muted, true); ?>
<input type="checkbox" name="events[]" value="<?= h($k) ?>"<?= $on ? ' checked' : '' ?> hidden data-pf-in="ev-<?= h($k) ?>"><button type="button" class="b4-ck<?= $on ? ' on' : '' ?>" role="checkbox" aria-checked="<?= $on ? 'true' : 'false' ?>" data-pf-ck="ev-<?= h($k) ?>" title="<?= h($ev['help'] ?? '') ?>"><span class="b4-box"><i class="ic ic-sm i-check" aria-hidden="true"></i></span><span><?= h($ev['label']) ?></span></button>
<?php endforeach; ?>
</section>
<div class="mx-sec"><h2>Offers and news</h2></div>
<section class="b4-card"><small class="b4-sm">Promotions and announcements. We only send these if you say yes.</small><div class="b4-chips">
<?php foreach (['mkt_whatsapp' => 'WhatsApp', 'mkt_sms' => 'SMS', 'mkt_email' => 'E-mail'] as $k => $l): $on = !empty($p[$k]); ?>
<input type="checkbox" name="<?= h($k) ?>" value="1"<?= $on ? ' checked' : '' ?> hidden data-pf-in="<?= h($k) ?>"><button type="button" class="b4-chip<?= $on ? ' on' : '' ?>" role="switch" aria-checked="<?= $on ? 'true' : 'false' ?>" data-pf-ck="<?= h($k) ?>"><i class="ic ic-sm i-check" aria-hidden="true"></i><?= h($l) ?></button>
<?php endforeach; ?>
</div></section>
</div>
<div class="b4-wa"><i class="ic ic-sm i-whatsapp" aria-hidden="true"></i><span>Reply <b>STOP</b> on WhatsApp to stop messages, <b>START</b> to resume.</span></div>
<div class="mx-btns"><button type="submit" class="mx-btn b4-b go"><i class="ic ic-sm i-check" aria-hidden="true"></i>Save preferences</button></div>
</form>
<?php endif; ?>
</main>
