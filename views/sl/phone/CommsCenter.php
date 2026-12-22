<?php
/**
 * M-CommsCenter: Communication center on a phone (comms_center.php): the team's group chats, the company
 * announcements and the notices. Data from the controller's phone branch: chats (InternalChat::list), notices
 * (cdb_notices this person may read), canAnnounce, canNotice. Old links with a #section still go to the page
 * that replaced it ($d['targets']).
 */
require_once CDP_ROOT . '/helpers/sl_mx.php';
$slPhone['tab'] = 'Menu';
include_once __DIR__ . '/_na_more.php';
$ann = null; $chats = [];
foreach ($d['chats'] ?? [] as $c) { if ($c['kind'] === 'announce') $ann = $c; elseif ($c['kind'] === 'group' && !(int) $c['archived']) $chats[] = $c; }
$notices = $d['notices'] ?? [];
$new = !empty($d['canNotice']) ? sl_route('NoticeBoard', ['new' => 1]) : (!empty($d['canAnnounce']) && $ann ? sl_route('InternalChat', ['chat' => (int) $ann['id']]) : '');
$wait = ($ann ? (int) $ann['unread'] : 0) + count(array_filter($notices, fn($n) => !$n['mine_read']));
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-na.css')) ?>">
<script>(function(){var t=<?= json_encode($d['targets'] ?? [], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES) ?>,h=(location.hash||'').replace(/^#/,'').toLowerCase();if(h&&t[h])location.replace(t[h]);})();</script>
<?= sl_phoneTop('Communication center', '', ['back' => 'menu.php'], na_more(array_filter([
    !empty($d['chatOk']) ? ['icon' => 'message', 'label' => 'Internal chat', 'sub' => 'Every chat and all colleagues', 'href' => sl_route('InternalChat')] : null,
    ['icon' => 'note', 'label' => 'Notice board', 'href' => sl_route('NoticeBoard')],
    ['icon' => 'send', 'label' => 'Messages to customers', 'sub' => 'Communications', 'href' => sl_route('CommsHub')],
]), false)) ?>
<main class="mx-body">
<div class="mx-seg" role="tablist" data-v2-tabs><button type="button" role="tab" aria-selected="true" class="on" aria-controls="cc-chat">Staff chat</button><button type="button" role="tab" aria-selected="false" aria-controls="cc-ann">Announcements<?= $wait ? ' ' . $wait : '' ?></button></div>
<div id="cc-chat" class="na-stack">
<?php if ($chats): ?>
<section class="mx-card mx-list">
<?php foreach ($chats as $c): ?>
<a class="mx-row<?= (int) $c['unread'] ? ' na-unr' : '' ?>" href="<?= h(sl_route('InternalChat', ['chat' => (int) $c['id']])) ?>"><span class="mx-ava"><?= h(sl_initials($c['title']) ?: '?') ?></span><span class="mx-rm"><b><?= h($c['title']) ?></b><small><?= h($c['preview'] ?: 'No messages yet') ?></small></span><span class="mx-rr"><small><?= h(sl_ago($c['updated_at'])) ?></small><?php if ((int) $c['unread']): ?><span class="mx-cnt"><?= (int) $c['unread'] > 99 ? '99+' : (int) $c['unread'] ?></span><?php endif; ?></span></a>
<?php endforeach; ?>
</section>
<?php else: ?><section class="mx-card"><?= sl_mxEmpty('message', 'No team channels yet', !empty($d['chatOk']) ? 'Start a group in Internal chat and it shows here.' : 'Internal chat is for employees.', !empty($d['chatOk']) ? 'Open Internal chat' : '', sl_route('InternalChat')) ?></section><?php endif; ?>
</div>
<div id="cc-ann" class="na-stack" hidden>
<?php if ($ann || $notices): ?>
<section class="mx-card mx-list">
<?php if ($ann): ?><a class="mx-row na-ann<?= (int) $ann['unread'] ? ' na-unr' : '' ?>" href="<?= h(sl_route('InternalChat', ['chat' => (int) $ann['id']])) ?>"><span class="mx-li"><i class="ic i-bell" aria-hidden="true"></i></span><span class="mx-rm"><b>Company announcements</b><small><?= h($ann['preview'] ?: 'No announcements yet') ?></small></span><span class="mx-rr"><small><?= $ann['preview'] ? h(sl_ago($ann['updated_at'])) : '' ?></small><?php if ((int) $ann['unread']): ?><span class="mx-cnt"><?= (int) $ann['unread'] ?></span><?php endif; ?></span></a><?php endif; ?>
<?php foreach ($notices as $n): ?>
<a class="mx-row<?= $n['mine_read'] ? '' : ' na-unr' ?>" href="<?= h(sl_route('NoticeBoard', ['id' => (int) $n['id']])) ?>"><span class="mx-li"><i class="ic i-note" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($n['heading']) ?></b><small><?= h(mb_substr(nb_text((string) $n['body']), 0, 90)) ?></small></span><span class="mx-rr"><small><?= h(sl_ago($n['created_at'])) ?></small></span></a>
<?php endforeach; ?>
</section>
<?php else: ?><section class="mx-card"><?= sl_mxEmpty('note', 'No announcements yet', 'Notices for the team show here.') ?></section><?php endif; ?>
</div>
<?php if ($new !== ''): ?><div class="mx-btns"><a class="mx-btn" href="<?= h($new) ?>">New announcement</a></div><?php endif; ?>
</main>
