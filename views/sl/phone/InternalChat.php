<?php
/**
 * M-IChat / M-IChatThread: Internal chat on a phone (internal_chat.php). $d from the controller: ready, uid and, on a
 * phone, chats (InternalChat::list), people (directory), prefs, can_announce and, with ?chat=ID, thread
 * (InternalChat::messages) and polls. Sends, polls, people ticks, look-ups, AI and live updates go through
 * ajax/internal_chat/chat_ajax.php (dataJs/sl/phone/ichat.js). The announcements chat is kind 'announce'.
 */
require_once CDP_ROOT . '/helpers/sl_mx.php';
$slPhone['tab'] = 'Menu';
include_once __DIR__ . '/_na_more.php';
$slPhone['scripts'][] = 'dataJs/sl/phone/ichat.js';
$uid = (int) ($d['uid'] ?? 0);
$thread = $d['thread'] ?? null;
$ini = fn($n) => sl_initials(trim((string) $n)) ?: '?';
$ago = function ($ts) { $s = sl_ago($ts); return $s; };
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-na.css')) ?>">
<?php if (!$d['ready'] || isset($d['phoneError'])): ?>
<?= sl_phoneTop('Internal chat', '', ['back' => isset($_GET['chat']) ? 'internal_chat.php' : sl_phoneMenuUrl()], na_more()) ?>
<main class="mx-body"><?= isset($_GET['chat']) && $d['ready'] ? sl_phoneState('message', 'This conversation is not open to you', 'You are not a member any more, or it was removed.', [['All chats', 'internal_chat.php']], 'warn') : sl_phoneState('alert', 'Chat is not ready', $d['phoneError'] ?? 'Chat could not start. Ask an administrator to check the database.', [['Try again', 'internal_chat.php'], ['Back to the menu', sl_phoneMenuUrl(), true]], 'warn') ?></main>
<?php return; endif; ?>
<?php if ($thread): $c = $thread['chat']; $members = $thread['members']; $msgs = $thread['messages'];
$title = $c['title'];
if ($c['kind'] === 'direct') { foreach ($members as $m) if ((int) $m['user_id'] !== $uid) $title = trim($m['fname'] . ' ' . $m['lname']); }
if ($c['kind'] === 'announce') $title = $title ?: 'Company announcements';
$sub = $c['kind'] === 'group' ? 'Group · ' . count($members) . ' member' . (count($members) === 1 ? '' : 's') : ($c['kind'] === 'announce' ? 'Everyone in the company · ' . count($members) . ' people' : 'Direct message');
$readonly = ($c['kind'] === 'announce' && empty($d['can_announce'])) || $c['archived'];
$last = 0; foreach ($msgs as $m) $last = max($last, (int) $m['id']);
include __DIR__ . '/_ic_group.php';
$cur = trim(preg_replace('/[\d.,\s]+/u', ' ', sl_money(0)));
?>
<?= sl_phoneTop($title, $sub . ($c['archived'] ? ' · Archived' : ''), ['back' => 'internal_chat.php'], $actions) ?>
<main class="mx-body" data-ic-thread="<?= (int) $c['id'] ?>" data-ic-last="<?= $last ?>" data-ic-uid="<?= $uid ?>" data-ic-cur="<?= h($cur) ?>" data-ic-fin="<?= !function_exists('cdp_financeEnabled') || cdp_financeEnabled() ? 1 : 0 ?>" data-ic-unit="<?= h((string) ($core->weight_p ?? '')) ?>" data-ic-first="<?= $msgs ? (int) $msgs[0]['id'] : 0 ?>">
<?php include __DIR__ . '/_ic_msgs.php'; ?>
</main>
<?php include __DIR__ . '/_ic_write.php'; ?>
<?php return; endif; ?>
<?php
/* ---- the list ---- */
$chats = $d['chats'] ?? [];
$people = $d['people'] ?? [];
$prefs = $d['prefs'] ?? ['chat_whatsapp' => true, 'chat_email' => true, 'announce_whatsapp' => true, 'announce_email' => true];
$ann = null; $rows = [];
foreach ($chats as $ch) { if ($ch['kind'] === 'announce') $ann = $ch; else $rows[] = $ch; }
$unread = 0; foreach ($rows as $r) $unread += (int) $r['unread'] > 0 ? 1 : 0;
$notifUrl = sl_route('MyNotifications');
?>
<?= sl_phoneTop('Internal chat', 'Team chat · ' . count($people) . ' colleague' . (count($people) === 1 ? '' : 's'), ['back' => sl_phoneMenuUrl()], sl_phoneIcon('bell', 'Notifications', $notifUrl) . '<a class="mx-ib" href="#people" data-ic-tab-go="people" aria-label="New conversation"><i class="ic i-plus" aria-hidden="true"></i></a>') ?>
<main class="mx-body" data-na-scope data-mx-scope data-ic-list data-ic-uid="<?= $uid ?>">
<div class="mx-srch"><label><i class="ic i-search" aria-hidden="true"></i><input type="search" data-na-q aria-label="Search chats or people" placeholder="Search chats or people" autocomplete="off"></label></div>
<div class="mx-seg" role="tablist" data-mx-seg><button type="button" role="tab" aria-selected="true" class="on" data-mx-panel="chats">Chats<?= $unread ? ' ' . $unread : '' ?></button><button type="button" role="tab" aria-selected="false" data-mx-panel="people">People</button><button type="button" role="tab" aria-selected="false" data-mx-panel="ann">Announcements</button></div>
<div data-mx-panel-of="chats">
<?php if ($ann): ?><a class="mx-card mx-row na-ann" href="<?= h(sl_url(['chat' => (int) $ann['id']])) ?>" data-na-row><span class="mx-li"><i class="ic i-bell" aria-hidden="true"></i></span><span class="mx-rm"><b>Company announcements</b><small><?= h($ann['preview'] ?: 'No announcements yet') ?></small></span><span class="mx-rr"><small><?= h($ann['updated_at'] ? $ago($ann['updated_at']) : '') ?></small><?php if ((int) $ann['unread']): ?><span class="mx-cnt"><?= (int) $ann['unread'] ?></span><?php endif; ?></span></a><?php endif; ?>
<?php if ($rows): ?>
<section class="mx-card mx-list" data-na-group>
<?php foreach ($rows as $r): ?>
<a class="mx-row<?= (int) $r['unread'] ? ' na-unr' : '' ?>" href="<?= h(sl_url(['chat' => (int) $r['id']])) ?>" data-na-row><span class="mx-ava<?= $r['kind'] === 'group' ? ' na-grp' : '' ?>"<?= !empty($r['avatar']) ? ' style="background-image:url(\'' . h($r['avatar']) . '\');background-size:cover"' : '' ?>><?= !empty($r['avatar']) ? '' : h($ini($r['title'])) ?></span><span class="mx-rm"><b><?= h($r['title']) ?><?= (int) $r['archived'] ? ' · Archived' : '' ?></b><small><?= h($r['preview'] ?: 'No messages yet') ?></small></span><span class="mx-rr"><small><?= h($ago($r['updated_at'])) ?></small><?php if ((int) $r['unread']): ?><span class="mx-cnt"><?= (int) $r['unread'] > 99 ? '99+' : (int) $r['unread'] ?></span><?php endif; ?></span></a>
<?php endforeach; ?>
</section>
<?php else: ?>
<?= sl_mxEmpty('message', 'No conversations yet', 'Tap a person below to write to them, or tick two or more to start a group.') ?>
<?php endif; ?>
</div>
<div data-ic-people id="people">
<div class="mx-sec"><h2>People in the company</h2><span><?= count($people) ?> people</span></div>
<p class="na-hint">Tap a person to chat. Tick two or more to start a group.</p>
<?php if ($people): ?>
<section class="mx-card mx-list" data-na-group>
<?php foreach ($people as $u): $nm = trim($u['fname'] . ' ' . $u['lname']) ?: 'User ' . $u['id']; ?>
<div class="mx-row na-prow" data-na-row data-ic-person="<?= (int) $u['id'] ?>" data-ic-name="<?= h($nm) ?>"><button type="button" class="na-pl" data-ic-dm="<?= (int) $u['id'] ?>" ><span class="mx-ava na-avw"<?= !empty($u['avatar']) ? ' style="background-image:url(\'' . h($u['avatar']) . '\');background-size:cover"' : '' ?>><?= !empty($u['avatar']) ? '' : h($ini($nm)) ?></span><span class="mx-rm"><b><?= h($nm) ?></b><small><?= h($u['role'] ?: 'Staff') ?></small></span></button><button type="button" class="na-tick" role="checkbox" aria-checked="false" aria-label="Add <?= h($nm) ?> to a group" data-ic-tick><i class="ic ic-sm i-check" aria-hidden="true" hidden></i></button></div>
<?php endforeach; ?>
</section>
<?php else: ?><?= sl_mxEmpty('users', 'No other active staff', 'Colleagues appear here once their accounts are active.') ?><?php endif; ?>
<section class="mx-card na-gbar" data-ic-gbar hidden>
<div class="na-gsel"><i class="ic ic-sm i-users" aria-hidden="true"></i><span data-ic-gsel></span><button type="button" class="mx-lnk" data-ic-gclear>Clear</button></div>
<label class="mx-f"><small>Group name</small><input class="na-sel" data-ic-gname maxlength="120" placeholder="What is it about?"></label>
<button type="button" class="mx-btn" data-ic-ggo><i class="ic ic-sm i-plus" aria-hidden="true"></i><span>Create group</span></button>
</section>
</div>
<div data-mx-panel-of="ann" hidden>
<?php if ($ann): ?><a class="mx-card mx-row na-ann" href="<?= h(sl_url(['chat' => (int) $ann['id']])) ?>"><span class="mx-li"><i class="ic i-bell" aria-hidden="true"></i></span><span class="mx-rm"><b>Company announcements</b><small><?= h($ann['preview'] ?: 'No announcements yet') ?></small></span><i class="ic ic-sm i-right mx-ch" aria-hidden="true"></i></a><?php else: ?><?= sl_mxEmpty('bell', 'No announcements yet', 'News for the whole company shows here.') ?><?php endif; ?>
</div>
<div class="mx-sec"><h2>Tell me also by</h2></div>
<section class="mx-card na-prefs" data-ic-prefs>
<span></span><b>WhatsApp</b><b>E-mail</b>
<span>Chats and groups<small>At most one alert per conversation every 30 minutes</small></span>
<button type="button" class="mx-sw<?= $prefs['chat_whatsapp'] ? ' on' : '' ?>" role="switch" aria-checked="<?= $prefs['chat_whatsapp'] ? 'true' : 'false' ?>" aria-label="Chats by WhatsApp" data-ic-pref="chat_whatsapp"></button>
<button type="button" class="mx-sw<?= $prefs['chat_email'] ? ' on' : '' ?>" role="switch" aria-checked="<?= $prefs['chat_email'] ? 'true' : 'false' ?>" aria-label="Chats by e-mail" data-ic-pref="chat_email"></button>
<span>Company announcements<small>Holidays, notices, polls for everyone</small></span>
<button type="button" class="mx-sw<?= $prefs['announce_whatsapp'] ? ' on' : '' ?>" role="switch" aria-checked="<?= $prefs['announce_whatsapp'] ? 'true' : 'false' ?>" aria-label="Announcements by WhatsApp" data-ic-pref="announce_whatsapp"></button>
<button type="button" class="mx-sw<?= $prefs['announce_email'] ? ' on' : '' ?>" role="switch" aria-checked="<?= $prefs['announce_email'] ? 'true' : 'false' ?>" aria-label="Announcements by e-mail" data-ic-pref="announce_email"></button>
</section>
<?php if (cdp_opsRank($user) >= 2 || $user->cdp_hasPermission(['push_notifications', 'manage_newsletter', 'view_message_logs'])): /* the rule of comms_center.php */ ?><a class="mx-card mx-row" href="<?= h(sl_route('CommsCenter')) ?>"><span class="mx-li"><i class="ic i-send" aria-hidden="true"></i></span><span class="mx-rm"><b>Communication center</b><small>Staff announcements and team channels</small></span><i class="ic ic-sm i-right mx-ch" aria-hidden="true"></i></a><?php endif; ?>
</main>
