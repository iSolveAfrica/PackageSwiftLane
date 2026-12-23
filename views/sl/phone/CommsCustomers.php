<?php
/**
 * M-CommsHist: Notifications & Messages > Customer history on a phone (comms_customers.php). Same $d as the web
 * view (views/sl/data/comms_outbox.php, sl_commsCustomersData): customer, prefs (cdp_commPrefs), items
 * (cdp_commOutboxHistory), counts, recent. A customer is chosen with ?user=ID (search through
 * ajax/comms/outbox_ajax.php action=customers); preferences save with action=save_prefs.
 */
require_once CDP_ROOT . '/helpers/sl_mx.php';
$slPhone['tab'] = 'Menu';
include_once __DIR__ . '/_na_more.php';
$slPhone['scripts'][] = 'dataJs/sl/phone/na.js';
$c = $d['customer'];
$p = $d['prefs'] ?? [];
$n = $d['counts'];
$userBase = sl_url(['user' => null]) . (strpos(sl_url(['user' => null]), '?') === false ? '?' : '&') . 'user=';
$sw = function (string $key, string $label) use ($p, $d): string {
    $on = !empty($p[$key]) && empty($p['opted_out_all']);
    return '<button type="button" class="mx-sw' . ($on ? ' on' : '') . '" role="switch" aria-checked="' . ($on ? 'true' : 'false') . '" aria-label="' . h($label) . '" data-cp-key="' . $key . '"' . ($d['canAct'] ? '' : ' disabled') . '></button>';
};
$dirIcon = fn($it) => $it['dir'] === 'in' ? ($it['channel'] === 'survey' ? 'i-star' : 'i-down') : ($it['dir'] === 'note' ? 'i-cog' : (in_array($it['status'], ['failed', 'skipped'], true) ? 'i-alert' : ($it['channel'] === 'email' ? 'i-mail' : 'i-up')));
// Messages of this customer in each of the last eight weeks, from the history below.
$hist = function (string $dir) use ($d): array {
    $w = array_fill(0, 8, 0);
    foreach ($d['items'] ?? [] as $it) {
        $i = 7 - (int) floor((time() - strtotime((string) $it['at'])) / 604800);
        if ($it['dir'] === $dir && $i >= 0 && $i < 8) $w[$i]++;
    }
    return $w;
};
$dirF = fn($it) => $it['dir'] === 'in' ? 'in' : ($it['dir'] === 'note' ? 'prefs' : (in_array($it['status'], ['failed', 'skipped'], true) ? 'problem' : 'sent'));
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-na.css')) ?>">
<?= sl_phoneTop('Customer history', $c ? $c['name'] : 'Every message to and from one customer', ['back' => sl_route('CommsHub')], na_more([
    ['icon' => 'inbox', 'label' => 'Outbox', 'sub' => 'Every message', 'href' => $d['outboxUrl'] ?? sl_route('CommsOutbox')],
    ['icon' => 'whatsapp', 'label' => 'WhatsApp inbox', 'href' => sl_route('CommsInbox')],
])) ?>
<main class="mx-body" data-na-scope>
<?php $naTab = 'commscustomers'; include __DIR__ . '/_na_nav.php'; ?>
<?php if (empty($d['ready'])): ?><div class="mx-ban warn"><i class="ic ic-sm i-alert" aria-hidden="true"></i><span>The message tables could not be created. The database user needs the CREATE privilege once.</span></div><?php else: ?>
<?php if (!empty($d['error'])): ?><div class="mx-ban warn" role="alert"><i class="ic ic-sm i-alert" aria-hidden="true"></i><span><?= h($d['error']) ?></span></div><?php endif; ?>
<?php if (!empty($d['missing'])): ?><div class="mx-ban warn" role="alert"><i class="ic ic-sm i-alert" aria-hidden="true"></i><span>That customer was not found.</span></div><?php endif; ?>
<?php if ($c): ?>
<section class="mx-k c2" aria-label="Totals">
<?= na_kpi('send', 'Sent', sl_num($n['sent']), $hist('out')) ?>
<?= na_kpi('inbox', 'Received', sl_num($n['in']), $hist('in')) ?>
<?= na_kpi('alert', 'Problems', sl_num($n['problems']), [], $n['problems'] ? 'failed or not sent' : '', '', false, $n['problems'] ? 'warn' : '') ?>
<?= na_kpi('clock', 'Waiting', sl_num($n['waiting'])) ?>
</section>
<?php endif; ?>
<div class="mx-srch"><label><i class="ic i-search" aria-hidden="true"></i><input type="search" data-cu-q="<?= h($d['ajax']) ?>" aria-label="Find a customer: name, locker, phone" placeholder="Find a customer: name, locker, phone" autocomplete="off"></label></div>
<section class="mx-card mx-list" data-cu-out="<?= h($userBase) ?>" hidden></section>
<?php if ($c): ?>
<section class="mx-card na-cust"><div class="na-lc"><span class="mx-ava na-avl"><?= h($c['ini']) ?></span><div class="mx-rm"><b><?= h($c['name']) ?></b><small><?= h(implode(' · ', array_filter([$c['locker'] !== '' ? 'Locker ' . $c['locker'] : '', $c['phone'], $c['email']]))) ?: 'No phone or e-mail on file' ?></small></div></div>
<div class="na-chips"><a href="<?= h($c['send']) ?>"><i class="ic ic-sm i-send" aria-hidden="true"></i>Send a message</a><a href="<?= h($c['outbox']) ?>"><i class="ic ic-sm i-archive" aria-hidden="true"></i>In the Outbox</a><a href="<?= h($c['profile']) ?>"><i class="ic ic-sm i-user" aria-hidden="true"></i>Profile</a></div></section>
<div class="mx-sec"><h2>What they receive</h2><?php if (!empty($p['consent_at'])): ?><small>Consent <?= h(sl_ago($p['consent_at'])) ?><?= !empty($p['consent_source']) ? ' · ' . h(str_replace(['staff:', '_'], ['staff, ', ' '], $p['consent_source'])) : '' ?></small><?php endif; ?></div>
<div class="na-stack" data-cp-form data-cp-user="<?= (int) $c['id'] ?>" data-cp-ajax="<?= h($d['ajax']) ?>">
<section class="mx-card na-prefs na-p3"><span></span><b>WhatsApp</b><b>SMS</b><b>E-mail</b>
<span>Shipment updates</span><?= $sw('whatsapp', 'Shipment updates WhatsApp') . $sw('sms', 'Shipment updates SMS') . $sw('email', 'Shipment updates e-mail') ?>
<span>Offers and campaigns<small>Consent</small></span><?= $sw('mkt_whatsapp', 'Offers WhatsApp') . $sw('mkt_sms', 'Offers SMS') . $sw('mkt_email', 'Offers e-mail') ?>
</section>
<?php if (!empty($p['opted_out_all'])): ?><div class="mx-ban warn"><i class="ic ic-sm i-ban" aria-hidden="true"></i><span>Opted out of everything. Switching any channel on lifts the opt-out.</span></div><?php endif; ?>
<?php if ($d['canAct']): ?>
<label class="mx-f"><small>How did the customer tell you?</small><div class="mx-fseg" data-cp-source><button type="button" class="on" data-value="phone">On the phone</button><button type="button" data-value="in_person">In person</button><button type="button" data-value="written">In writing</button><button type="button" data-value="chat">In a chat</button></div></label>
<div class="mx-two"><button type="button" class="mx-btn" data-cp-save><i class="ic ic-sm i-check" aria-hidden="true"></i>Save preferences</button><a class="mx-btn sec" href="<?= h($c['send']) ?>">Send a message</a></div>
<?php else: ?><p class="mx-note">Only managers change what a customer receives.</p><?php endif; ?>
</div>
<div class="mx-seg" role="tablist" aria-label="History" data-na-seg>
<button type="button" role="tab" aria-selected="true" class="on" data-na-f="all">All</button>
<button type="button" role="tab" aria-selected="false" data-na-f="sent">Sent</button>
<button type="button" role="tab" aria-selected="false" data-na-f="in">Received</button>
<button type="button" role="tab" aria-selected="false" data-na-f="problem">Problems</button>
<button type="button" role="tab" aria-selected="false" data-na-f="prefs">Preferences</button>
</div>
<div class="mx-sec"><h2>History</h2><small><?= count($d['items']) ?> items</small></div>
<?php if ($d['items']): ?>
<section class="mx-card mx-list">
<?php foreach ($d['items'] as $it): $href = $it['ref'] !== '' ? $d['outboxUrl'] . '?open=' . rawurlencode($it['ref']) . '#details' : ''; $tag = $href ? 'a' : 'div';
$sub = array_filter([$it['channel_label'], $it['dir'] === 'in' ? ($it['channel'] === 'survey' ? trim($it['body']) : 'from ' . $c['name']) : ($it['dir'] === 'note' ? trim($it['body']) : ($it['subject'] !== '' && $it['subject'] !== $it['what'] ? $it['subject'] : '')), $it['dir'] === 'out' && $it['detail'] !== '' ? $it['detail'] : '', $it['opens'] ? (int) $it['opens'] . ' open' . ($it['opens'] > 1 ? 's' : '') : '', $it['clicks'] ? (int) $it['clicks'] . ' click' . ($it['clicks'] > 1 ? 's' : '') : '', $it['by'] !== '' ? 'by ' . $it['by'] : '']); ?>
<<?= $tag ?> class="mx-row" data-na-row data-f="<?= h($dirF($it)) ?>"<?= $href ? ' href="' . h($href) . '"' : '' ?>><span class="mx-li"><i class="ic <?= $dirIcon($it) ?>" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($it['dir'] === 'in' && $it['channel'] !== 'survey' && $it['body'] !== '' ? mb_substr($it['body'], 0, 80) : ($it['what'] !== '' ? $it['what'] : ($it['subject'] ?: 'Message'))) ?></b><small><?= h(implode(' · ', $sub)) ?></small></span><span class="mx-rr"><?php if ($it['status_label'] !== ''): ?><span class="sl-pill <?= h($it['cls']) ?>"><?= h($it['status_label']) ?></span><?php endif; ?><small><?= h(sl_date($it['at'], 'M j, H:i')) ?></small></span></<?= $tag ?>>
<?php endforeach; ?>
<div class="mxp-empty" data-na-empty hidden>Nothing of this kind yet.</div>
</section>
<?php else: ?>
<?= sl_mxEmpty('inbox', 'No messages yet', 'Nothing has been sent to or received from ' . $c['name'] . ' so far.', 'Send a message', $c['send']) ?>
<?php endif; ?>
<?php else: ?>
<div class="mx-sec"><h2>Recent customers</h2><small>last 120 days</small></div>
<?php if ($d['recent']): ?>
<section class="mx-card mx-list">
<?php foreach ($d['recent'] as $r): ?>
<?= sl_mxRow(sl_initials($r['name']), $r['name'], implode(' · ', array_filter([$r['locker'] !== '' ? 'Locker ' . $r['locker'] : '', $r['phone'], $r['email']])), '<small>' . (int) $r['n'] . ' msg · ' . h($r['last']) . '</small>', $userBase . (int) $r['id'], true) ?>
<?php endforeach; ?>
</section>
<?php else: ?>
<?= sl_mxEmpty('users', 'No customer messages yet', 'Search for a customer above to see what they received and change their preferences.') ?>
<?php endif; ?>
<?php endif; ?>
<?php endif; ?>
</main>
