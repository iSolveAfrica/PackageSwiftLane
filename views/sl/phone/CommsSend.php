<?php
/**
 * M-Compose for comms_send.php (compose_message.php opens it too): one message by WhatsApp, SMS or email to people you
 * pick, typed addresses, or a group. Posts to ajax/comms/send_ajax.php like the web page: action reach | preview_person |
 * search | send | test for people, campaign_submit for a group (needs the campaign permission, may need an approval).
 */
require_once CDP_ROOT . '/helpers/sl_mx.php';
$slPhone['tab'] = 'Menu';
include_once __DIR__ . '/_na_more.php';
$slPhone['scripts'][] = 'dataJs/sl/phone/na_send.js';
$camp = !empty($d['canCampaign']);
$chL = ['whatsapp' => 'WhatsApp', 'sms' => 'SMS', 'email' => 'Email'];
$ch = isset($chL[$d['channel'] ?? '']) ? $d['channel'] : 'whatsapp';
$group = $camp && $d['mode'] === 'campaign' ? (($d['audience']['base'] ?? '') === 'consolidation' ? 'c:' . $d['audience']['consolidation'] : (string) ($d['audience']['base'] ?? 'all')) : '';
// Words of earlier campaigns to start from (only the campaigns this person may see).
$start = [];
if ($camp) foreach (array_slice($d['campaigns'] ?? [], 0, 15) as $c) {
    $g = cdp_cmpGet((int) $c['id']);
    if (!$g) continue;
    $b = $g['bodies'];
    $txt = [];
    foreach (['whatsapp', 'sms'] as $k) if (trim((string) ($b[$k]['body'] ?? '')) !== '') $txt[$k] = (string) $b[$k]['body'];
    if ($txt) $start[] = ['id' => (int) $c['id'], 'name' => (string) $c['name'], 'bodies' => $txt];
}
$tags = array_slice(array_keys((array) ($d['tags'] ?? [])), 0, 12);
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-ph-msg.css')) ?>">
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-na.css')) ?>">
<?= sl_phoneTop('Compose message', '', ['back' => sl_route('CommsHub')], na_more(array_values(array_filter([
    ['icon' => 'inbox', 'label' => 'Outbox', 'sub' => 'What was sent', 'href' => $d['outboxUrl']],
    $camp ? ['icon' => 'send', 'label' => 'Campaigns', 'href' => sl_route('Campaigns')] : null,
    $user->cdp_hasPermission('manage_newsletter') ? ['icon' => 'mail', 'label' => 'Email builder', 'href' => sl_route('EmailBuilder')] : null,
])))) ?>
<main class="mx-body">
<?php if (empty($d['ready'])): ?>
<?= sl_phoneState('alert', 'Messages are not set up yet', 'The message tables could not be created. A developer needs to give the database user the CREATE right once.', [['Communications', sl_route('CommsHub')]], 'warn') ?>
<?php else: ?>
<form id="na-send" class="na-stack" action="ajax/comms/send_ajax.php" method="post" data-channel="<?= h($ch) ?>" data-approve="<?= !empty($d['selfApprove']) ? '' : '1' ?>">
<div class="mx-f"><small>Send by</small><div class="mx-fseg" role="group" aria-label="Send by"><?php foreach ($chL as $k => $l): ?><button type="button" data-ns-ch="<?= $k ?>" aria-pressed="<?= $k === $ch ? 'true' : 'false' ?>"<?= $k === $ch ? ' class="on"' : '' ?>><?= $l ?></button><?php endforeach; ?></div></div>
<div class="mx-ban warn" data-ns-health hidden><i class="ic ic-sm i-alert" aria-hidden="true"></i><span></span></div>
<section class="mx-card mx-form">
<label class="mx-f"><small>To</small><span class="pm-sel"><select class="mx-in" data-ns-to><option value="">People I pick</option><?php if ($camp): foreach ($d['presets'] as $p): ?><option value="<?= h($p['k']) ?>"<?= $p['k'] === $group ? ' selected' : '' ?>><?= h($p['label']) ?></option><?php endforeach; if ($d['consolidations']): ?><optgroup label="Everyone with a parcel in"><?php foreach (array_slice((array) $d['consolidations'], 0, 30) as $c): $ck = 'c:' . (string) ($c['k'] ?? $c['key'] ?? $c['id'] ?? ''); ?><option value="<?= h($ck) ?>"<?= $ck === $group ? ' selected' : '' ?>><?= h($c['label'] ?? $c['name'] ?? $ck) ?></option><?php endforeach; ?></optgroup><?php endif; endif; ?></select><i class="ic ic-sm i-down" aria-hidden="true"></i></span></label>
<div data-ns-people class="na-stack">
<div class="mx-chips" data-ns-chips></div>
<label class="mx-f"><small>Find a customer</small><input class="mx-in" type="search" data-ns-q autocomplete="off" placeholder="Name, phone or locker"></label>
<div class="pm-sug" data-ns-sug></div>
<label class="mx-f"><small>Or type emails or phone numbers</small><input class="mx-in" name="list" autocomplete="off" value="<?= h($d['list'] ?? '') ?>" placeholder="With a comma between them"></label>
</div>
<?php if ($camp): ?><label class="mx-f" data-ns-name hidden><small>Name of this campaign</small><input class="mx-in" name="name" maxlength="160" placeholder="Only your team sees it"></label><?php endif; ?>
<?php if ($start): ?><label class="mx-f"><small>Template</small><span class="pm-sel"><select class="mx-in" data-ns-start aria-label="Start from an earlier campaign"><option value="">Write my own</option><?php foreach ($start as $i => $x): ?><option value="<?= $i ?>"><?= h($x['name']) ?></option><?php endforeach; ?></select><i class="ic ic-sm i-down" aria-hidden="true"></i></span></label><?php endif; ?>
<label class="mx-f" data-ns-subject hidden><small>Subject</small><input class="mx-in" name="subject" maxlength="190"></label>
<label class="mx-f"><small>Message</small><textarea class="mx-in" name="message" rows="5" maxlength="4000" data-na-body placeholder="Write the message"></textarea></label>
</section>
<?php if ($tags): ?><div class="mx-chips" role="group" aria-label="Words filled in for each customer"><?php foreach ($tags as $t): $t = trim((string) $t, '{}'); ?><button type="button" data-na-ins="{<?= h($t) ?>}">{<?= h($t) ?>}</button><?php endforeach; ?></div><?php endif; ?>
<section class="mx-card pm-wa"><div class="mx-msg"><p data-ns-pv>Your message shows here.</p><small data-ns-for>Preview</small></div></section>
<section class="mx-card mx-kv"><div><span><i class="ic ic-sm i-users" aria-hidden="true"></i>Gets it</span><b data-ns-reach>Nobody yet</b></div><?php if (!empty($d['rates']['available'])): ?><div class="fin"><span><i class="ic ic-sm i-dollar" aria-hidden="true"></i>Cost</span><b data-ns-cost><?= h($d['rates']['currency']) ?> 0.00</b></div><?php endif; ?><div><span><i class="ic ic-sm i-clock" aria-hidden="true"></i>Send</span><b data-ns-when>Now</b></div></section>
<p class="mx-note" data-ns-skip hidden></p>
<div class="mx-btns"><button class="mx-btn" type="submit" data-ns-go disabled>Send</button><button class="mx-btn sec" type="button" data-sheet="ns-when" aria-haspopup="dialog">Schedule</button></div>
<button class="mx-btn sec" type="button" data-ns-test>Send me a test</button>
</form>
<?php sl_phoneSheet('ns-when', 'When to send it', '<div class="v2-shb"><label class="mx-f"><small>Date and time</small><input class="na-sel" type="datetime-local" id="ns-at" min="' . h(date('Y-m-d\TH:i')) . '"></label><div class="mx-btns"><button type="button" class="mx-btn" id="ns-later">Use this time</button><button type="button" class="mx-btn sec" id="ns-now">Send it now instead</button></div></div>'); ?>
<script>
/* The button says how many people get it and stays off while nobody is chosen (na_send.js writes the number). */
(function () {
  var go = document.querySelector('[data-ns-go]'), reach = document.querySelector('[data-ns-reach]'), wait = false;
  function sync() { var none = !reach || /^(nobody|0\b)/i.test(reach.textContent.trim()); if (none) { go.disabled = true; wait = true; } else if (wait) { go.disabled = false; wait = false; } }
  if (reach) new MutationObserver(sync).observe(reach, { childList: true, characterData: true, subtree: true });
  sync();
})();
</script>
<script type="application/json" id="na-send-data"><?= json_encode(['pre' => $d['pre'], 'health' => array_map(fn($x) => ['ok' => (bool) $x['ok'], 'state' => (string) $x['state']], (array) $d['health']), 'rates' => $d['rates'], 'why' => $d['reasons'], 'start' => $start, 'outbox' => $d['outboxUrl'], 'campaign' => sl_route('Campaigns'), 'max' => (int) $d['directMax']], JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
<?php endif; ?>
</main>
