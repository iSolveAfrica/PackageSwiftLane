<?php
/**
 * M-WaWeb: the company WhatsApp number on a phone (whatsapp_web.php). Same $d as the web screen
 * (views/sl/data/whatsapp_web.php). The connection card and the chat list are read live from
 * ajax/comms/wa_web_ajax.php (actions state and chats) by dataJs/sl/phone/na.js; a chat opens the full
 * conversation screen (?view=web&chat=ID), quick replies come from cdp_umQuickReplies().
 */
require_once CDP_ROOT . '/helpers/sl_mx.php';
$slPhone['tab'] = 'Menu';
include_once __DIR__ . '/_na_more.php';
$slPhone['scripts'][] = 'dataJs/sl/phone/na.js';
$u = $d['urls'];
$qr = function_exists('cdp_umQuickReplies') ? cdp_umQuickReplies() : [];
$chatBase = sl_url(['view' => 'web', 'chat' => null]) . (strpos(sl_url(['view' => 'web', 'chat' => null]), '?') === false ? '?' : '&') . 'chat=';
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-na.css')) ?>">
<?= sl_phoneTop('WhatsApp screen', 'Your company number inside Swift Lane', ['back' => $u['home']], na_more([
    ['icon' => 'whatsapp', 'label' => 'WhatsApp inbox', 'sub' => 'Chats handled by the assistant and your team', 'href' => sl_route('CommsInbox')],
    ['icon' => 'inbox', 'label' => 'Outbox', 'sub' => 'What was sent', 'href' => sl_route('CommsOutbox')],
])) ?>
<main class="mx-body">
<?php $naTab = 'commswaweb'; include __DIR__ . '/_na_nav.php'; ?>
<?php if (empty($d['ready'])): ?><div class="mx-ban warn"><i class="ic ic-sm i-alert" aria-hidden="true"></i><span>The WhatsApp tables could not be created. The database user needs the CREATE privilege once.</span></div>
<?php elseif (empty($d['configured'])): ?>
<?= sl_mxEmpty('wa', 'WhatsApp is not set up yet', 'Add the UltraMsg instance and token in Message settings, then link the phone by QR on the full screen.', $d['isAdmin'] ? 'Message settings' : '', $d['isAdmin'] ? $u['settings'] : '') ?>
<?php else: ?>
<section class="mx-card na-conn" data-ww-state><span class="na-live" style="background:var(--line-2)"></span><div class="mx-rm"><b><?= empty($d['active']) ? 'Switched off' : 'Checking the connection' ?></b><small><?= h($d['instance'] !== '' ? 'UltraMsg · instance ' . $d['instance'] : 'UltraMsg') ?></small></div><?php if ($d['isAdmin']): ?><a class="mx-lnk" href="<?= h($u['settings']) ?>">Settings</a><?php endif; ?></section>
<div class="mx-srch"><label><i class="ic i-search" aria-hidden="true"></i><input type="search" data-ww-q aria-label="Search chats and contacts" placeholder="Search chats and contacts"></label></div>
<div class="mx-seg" role="tablist" aria-label="Chats">
<button type="button" role="tab" aria-selected="true" class="on" data-ww-filter="all">All</button>
<button type="button" role="tab" aria-selected="false" data-ww-filter="unread">Unread<em data-ww-count="unread"></em></button>
<button type="button" role="tab" aria-selected="false" data-ww-filter="groups">Groups</button>
<button type="button" role="tab" aria-selected="false" data-ww-filter="customers">Customers</button>
<button type="button" role="tab" aria-selected="false" data-ww-filter="mine">Assigned to me<em data-ww-count="mine"></em></button>
</div>
<section class="mx-card mx-list" data-ww-list data-ww-ajax="<?= h($u['ajax']) ?>" data-ww-chat="<?= h($chatBase) ?>" aria-live="polite"><div class="mxp-empty">Loading chats…</div></section>
<p class="mx-note">A chat opens the full conversation screen; replies, media and the customer side panel live there.</p>
<div class="mx-sec"><h2>Quick replies</h2><?php if ($d['isAdmin']): ?><a href="<?= h(sl_url(['view' => 'web'])) ?>#quick">Edit</a><?php endif; ?></div>
<?php if ($qr): ?><div class="mx-chips"><?php foreach ($qr as $r): ?><button type="button" data-na-copy="<?= h($r['body']) ?>" title="<?= h(mb_substr($r['body'], 0, 200)) ?>"><?= h($r['title']) ?></button><?php endforeach; ?></div>
<p class="mx-note">Tap one to copy it. {first_name}, {locker}, {balance} and {tracking} are filled from the customer of the chat when it is sent from the conversation.</p>
<?php else: ?><p class="mx-note">No quick replies yet<?= $d['isAdmin'] ? ' · add them on the full screen.' : '.' ?></p><?php endif; ?>
<section class="mx-act c4">
<a href="<?= h(sl_route('CsInbox')) ?>"><span><i class="ic i-ticket" aria-hidden="true"></i></span><small>Open ticket</small></a>
<a href="<?= h($d['isAdmin'] ? $u['settings'] . '#king' : $u['settings']) ?>"><span><i class="ic i-ai" aria-hidden="true"></i></span><small><?= h($d['king']) ?> bot<?= !empty($d['botEnabled']) ? ' · on' : '' ?></small></a>
<?php if ($d['isAdmin']): ?><a href="<?= h(sl_url(['view' => 'web'])) ?>#contacts"><span><i class="ic i-users" aria-hidden="true"></i></span><small>Contacts &amp; export</small></a><?php endif; ?>
<a href="<?= h($u['inbox']) ?>"><span><i class="ic i-whatsapp" aria-hidden="true"></i></span><small>WhatsApp inbox</small></a>
</section>
<?php endif; ?>
</main>
