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
$actions = '';
if ($c['kind'] === 'direct' && $user->cdp_hasPermission('view_user_list')) { // a colleague's number, for people who may open the staff list
    foreach ($members as $m) if ((int) $m['user_id'] !== $uid) {
        $tel = preg_replace('/[^0-9+]/', '', (string) sl_scalar('SELECT phone FROM cdb_users WHERE id = :i', [':i' => (int) $m['user_id']], ''));
        if (strlen($tel) >= 7) $actions .= sl_phoneIcon('phone', 'Call ' . $title, 'tel:' . $tel);
    }
}
if ($c['kind'] === 'group') {
    $owner = (int) $c['owner_id'] === $uid;
    $in = array_map(fn($m) => (int) $m['user_id'], $members);
    $H = '<div class="v2-shb" data-ic-group>';
    if ($owner) $H .= '<form class="na-stack" data-ic-rename><label class="mx-f"><small>Group name</small><input class="na-sel" name="title" maxlength="120" required value="' . h($c['title']) . '"></label><button type="submit" class="mx-btn sec">Save the name</button></form>';
    $H .= '<div class="mx-sec"><h2>' . count($members) . ' member' . (count($members) === 1 ? '' : 's') . '</h2></div><section class="mx-card mx-list">';
    foreach ($members as $m) {
        $nm = trim($m['fname'] . ' ' . $m['lname']) ?: 'Colleague';
        $own = (int) $m['user_id'] === (int) $c['owner_id'];
        $H .= '<div class="mx-row"><span class="mx-ava">' . h($ini($nm)) . '</span><span class="mx-rm"><b>' . h($nm) . '</b><small>' . ($own ? 'Owner of the group' : 'Member') . '</small></span>';
        if ($owner && !$own) $H .= '<button type="button" class="mx-ib" data-ic-manage="transfer" data-target="' . (int) $m['user_id'] . '" aria-label="Make ' . h($nm) . ' the owner" data-sl-yes="Make owner" data-sl-soft data-sl-confirm="Make ' . h($nm) . ' the owner? You can no longer change this group."><i class="ic i-star" aria-hidden="true"></i></button><button type="button" class="mx-ib" data-ic-manage="remove" data-target="' . (int) $m['user_id'] . '" aria-label="Remove ' . h($nm) . '" data-sl-yes="Remove from the group" data-sl-confirm="Remove ' . h($nm) . '? They no longer see this group or its messages."><i class="ic i-x" aria-hidden="true"></i></button>';
        $H .= '</div>';
    }
    $H .= '</section>';
    if ($owner) {
        $more = array_filter($d['people'] ?? [], fn($u) => !in_array((int) $u['id'], $in, true));
        if ($more) {
            $H .= '<form class="na-stack" data-ic-add><label class="mx-f"><small>Add a colleague</small><select class="na-sel" name="target">';
            foreach ($more as $u) $H .= '<option value="' . (int) $u['id'] . '">' . h(trim($u['fname'] . ' ' . $u['lname']) ?: 'User ' . $u['id']) . '</option>';
            $H .= '</select></label><button type="submit" class="mx-btn sec">Add to the group</button></form>';
        }
        $H .= $c['archived'] ? '<button type="button" class="mx-btn" data-ic-manage="reopen">Open the group again</button>'
            : '<button type="button" class="mx-btn bad" data-ic-manage="archive" data-sl-yes="Close the group" data-sl-confirm="Close this group? Nobody can write in it until you open it again. The messages stay.">Close the group</button>';
    } else {
        $H .= '<button type="button" class="mx-btn bad" data-ic-manage="leave" data-sl-yes="Leave the group" data-sl-confirm="Leave this group? You no longer see its messages.">Leave the group</button>';
    }
    sl_phoneSheet('ic-group', 'Group settings', $H . '</div>');
    $actions .= '<button type="button" class="mx-ib" data-sheet="ic-group" aria-haspopup="dialog" aria-label="Group settings"><i class="ic i-users" aria-hidden="true"></i></button>';
}
$cur = trim(preg_replace('/[\d.,\s]+/u', ' ', sl_money(0)));
?>
<?= sl_phoneTop($title, $sub . ($c['archived'] ? ' · Archived' : ''), ['back' => 'internal_chat.php'], $actions) ?>
<main class="mx-body" data-ic-thread="<?= (int) $c['id'] ?>" data-ic-last="<?= $last ?>" data-ic-uid="<?= $uid ?>" data-ic-cur="<?= h($cur) ?>" data-ic-fin="<?= !function_exists('cdp_financeEnabled') || cdp_financeEnabled() ? 1 : 0 ?>" data-ic-unit="<?= h((string) ($core->weight_p ?? '')) ?>" data-ic-first="<?= $msgs ? (int) $msgs[0]['id'] : 0 ?>">
<?php if ($thread['has_more']): ?><button type="button" class="mx-btn sec" data-ic-older>Load earlier messages</button><?php endif; ?>
<section class="mx-chat na-chat" data-ic-messages aria-live="polite">
<div class="mx-chan"><?= $c['kind'] === 'group' ? 'Group · members can see earlier messages' : ($c['kind'] === 'announce' ? 'Announcements · only admins post here' : 'Direct message · only the two of you') ?></div>
<?php if (!$msgs): ?><div class="mx-chan" data-ic-none>No messages yet. Say hello to your team.</div><?php endif; ?>
<?php foreach ($msgs as $m): $mine = (int) $m['sender_id'] === $uid; $t = sl_date($m['created_at'], 'H:i'); ?>
<?php if ($m['kind'] === 'system'): ?>
<div class="na-sys" data-mid="<?= (int) $m['id'] ?>"><i class="ic ic-sm i-check" aria-hidden="true"></i><span><?= h($m['body']) ?></span></div>
<?php elseif ($m['kind'] === 'poll'): $p = $d['polls'][(int) $m['id']] ?? null; ?>
<section class="na-poll" aria-label="Poll" data-mid="<?= (int) $m['id'] ?>" data-poll="<?= (int) $m['id'] ?>">
<?php if ($p): $total = array_sum(array_column($p['options'], 'votes')); ?>
<div class="na-pq"><i class="ic ic-sm i-chart" aria-hidden="true"></i><b><?= h($p['question']) ?></b></div>
<?php foreach ($p['options'] as $i => $o): $pct = $total ? (int) round(100 * $o['votes'] / $total) : 0; $win = $p['closed'] && in_array($i, $p['winners'], true); $on = in_array($i, $p['mine'], true); ?>
<button type="button" class="na-opt<?= $win ? ' na-win' : '' ?>" data-ic-vote="<?= $i ?>" <?= $p['closed'] ? 'disabled' : '' ?> aria-pressed="<?= $on ? 'true' : 'false' ?>" title="<?= h(implode(', ', $o['names']) ?: 'No votes yet') ?>"><i style="width:<?= $pct ?>%"></i><span><?= $win ? '<i class="ic ic-sm i-star" aria-hidden="true"></i>' : ($on ? '<i class="ic ic-sm i-check" aria-hidden="true"></i>' : '') ?><?= h($o['label']) ?></span><small><?= (int) $o['votes'] ?> · <?= $pct ?>%</small></button>
<?php endforeach; ?>
<div class="na-pf"><small><?= $p['closed'] ? 'Closed · ' : '' ?><?= (int) $p['voters'] ?> voted<?= $p['multi'] ? ' · multiple choice' : '' ?> · asked by <?= h($m['author']) ?></small><?php if ($p['closed']): ?><span class="sl-pill delivered">Decided</span><?php elseif ($p['can_close']): ?><button type="button" class="mx-lnk" data-ic-poll-close>Close &amp; decide</button><?php endif; ?></div>
<?php else: ?><div class="na-pq"><i class="ic ic-sm i-chart" aria-hidden="true"></i><b><?= h($m['body']) ?></b></div><?php endif; ?>
</section>
<?php elseif ($mine): ?>
<div class="mx-msg me" data-mid="<?= (int) $m['id'] ?>"><?php if ($m['body'] !== ''): ?><p><?= nl2br(h($m['body'])) ?></p><?php endif; ?><?php if (!empty($m['media_url'])): ?><<?= $m['kind'] === 'video' ? 'video' : 'audio' ?> controls preload="none" src="<?= h($m['media_url']) ?>"></<?= $m['kind'] === 'video' ? 'video' : 'audio' ?>><?php endif; ?><small><?= h($t) ?><?= $m['kind'] === 'voice' ? ' · voice note' : '' ?></small></div>
<?php else: ?>
<div class="na-in" data-mid="<?= (int) $m['id'] ?>"><span class="mx-ava na-avs"<?= $m['avatar'] ? ' style="background-image:url(\'' . h($m['avatar']) . '\');background-size:cover"' : '' ?>><?= $m['avatar'] ? '' : h($ini($m['author'])) ?></span><div class="na-col"><small class="na-from"><?= h($m['author']) ?></small>
<?php if (!empty($m['media_url']) && $m['kind'] === 'video'): ?><div class="na-vid"><video controls preload="metadata" src="<?= h($m['media_url']) ?>" style="width:100%;display:block"></video><div class="na-vmeta"><b><?= h($m['file_name']) ?></b><small><?= h(number_format((int) $m['bytes'] / 1048576, 1)) ?> MB</small></div></div><small class="na-tm"><?= h($t) ?></small>
<?php elseif (!empty($m['media_url'])): ?><div class="na-voice"><audio controls preload="none" src="<?= h($m['media_url']) ?>" style="width:100%"></audio></div><small class="na-tm"><?= h($t) ?> · <?= $m['kind'] === 'voice' ? 'voice note' : h($m['file_name']) ?></small>
<?php else: ?><div class="mx-msg"><p><?= nl2br(h($m['body'])) ?></p><small><?= h($t) ?></small></div><?php endif; ?>
</div></div>
<?php endif; endforeach; ?>
</section>
<section class="mx-card na-look" aria-label="Look-up result" data-ic-look hidden></section>
<section class="na-sug" aria-label="Suggested replies" data-ic-sug hidden></section>
<p class="na-status" role="status" data-ic-status></p>
</main>
<?php if (!$readonly):
if ($c['kind'] !== 'direct') sl_phoneSheet('ic-poll', 'New poll', '<form class="v2-shb" data-ic-poll-form><label class="mx-f"><small>Question or decision</small><input class="na-sel" name="question" maxlength="300" required></label>'
    . implode('', array_map(fn($i) => '<label class="mx-f"><small>Choice ' . $i . ($i > 2 ? ' (if you need it)' : '') . '</small><input class="na-sel" name="options[]" maxlength="120"' . ($i < 3 ? ' required' : '') . '></label>', [1, 2, 3, 4]))
    . '<label class="na-chk"><input type="checkbox" name="multi" value="1"> People can pick more than one</label><button type="submit" class="mx-btn">Post the poll</button></form>');
sl_phoneSheet('ic-look', 'Look up', '<form class="v2-shb" data-ic-look-form><label class="mx-f"><small>Locker ID, tracking number, phone or e-mail</small><input class="na-sel" name="q" required autocomplete="off" autocapitalize="characters"></label><button type="submit" class="mx-btn">Look it up</button></form>');
?>
<div class="mx-foot" data-ic-foot>
<div class="na-tools" role="toolbar" aria-label="Message tools">
<button type="button" data-ic-attach="video"><i class="ic ic-sm i-image" aria-hidden="true"></i>Video</button>
<button type="button" data-ic-attach="audio"><i class="ic ic-sm i-upload" aria-hidden="true"></i>Audio</button>
<button type="button" class="na-rec" data-ic-record><i class="ic ic-sm i-activity" aria-hidden="true"></i><span>Voice note</span></button>
<button type="button" data-ic-lookup data-sheet="ic-look" aria-haspopup="dialog"><i class="ic ic-sm i-search" aria-hidden="true"></i>Look up</button>
<?php if ($c['kind'] !== 'direct'): ?><button type="button" data-sheet="ic-poll" aria-haspopup="dialog"><i class="ic ic-sm i-chart" aria-hidden="true"></i>Poll</button><?php endif; ?>
<button type="button" class="na-ai" data-ic-ai="suggest"><i class="ic ic-sm i-spark" aria-hidden="true"></i>Suggest reply</button>
<button type="button" class="na-ai" data-ic-ai="refine"><i class="ic ic-sm i-wand" aria-hidden="true"></i>Refine with AI</button>
</div>
<div class="na-prev" data-ic-preview hidden></div>
<form class="mx-comp" data-ic-compose>
<input type="file" data-ic-file-audio accept="audio/*" hidden><input type="file" data-ic-file-video accept="video/mp4,video/webm,video/quicktime" hidden>
<button type="button" class="mx-ib" aria-label="Attach" data-ic-attach="audio"><i class="ic i-paperclip" aria-hidden="true"></i></button>
<textarea name="body" rows="1" maxlength="8000" placeholder="Write a message…" aria-label="Message" data-ic-body></textarea>
<button type="submit" class="mx-send" aria-label="Send" data-ic-send><i class="ic i-send" aria-hidden="true"></i></button>
</form>
</div>
<?php else: ?>
<div class="mx-foot"><p class="mx-note" style="padding:10px 16px;margin:0"><?= $c['archived'] ? 'This group is archived. Nobody can post until the owner reopens it.' : 'Only admins post here. You get every announcement by message, WhatsApp or e-mail as set in your chat notifications.' ?></p></div>
<?php endif; ?>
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
<p class="mx-note">Messages always arrive here in Chat. Voice notes and videos can be sent in any chat.</p>
<?php if (cdp_opsRank($user) >= 2 || $user->cdp_hasPermission(['push_notifications', 'manage_newsletter', 'view_message_logs'])): /* the rule of comms_center.php */ ?><a class="mx-card mx-row" href="<?= h(sl_route('CommsCenter')) ?>"><span class="mx-li"><i class="ic i-send" aria-hidden="true"></i></span><span class="mx-rm"><b>Communication center</b><small>Staff announcements and team channels</small></span><i class="ic ic-sm i-right mx-ch" aria-hidden="true"></i></a><?php endif; ?>
</main>
