<?php
/**
 * T-Chat: the team chat on a tablet: the chats, the open one with its writing bar, the people and files beside it.
 * $d from internal_chat.php (chats, people, prefs, can_announce and, with ?chat=, thread and polls). Messages, polls, voice notes, look-ups and
 * group settings are the phone's parts (views/sl/phone/_ic_*.php) with dataJs/sl/phone/ichat.js, which starts once: choosing a chat loads the page.
 * A new chat and the alert switches post to ajax/internal_chat/chat_ajax.php (create, prefs_save) through dataJs/sl/tablet/care.js.
 */
require_once CDP_ROOT . '/helpers/sl_mx.php';
require_once CDP_ROOT . '/views/sl/data/phone_msg.php';
include __DIR__ . '/_care.php';
$slPhone['scripts'][] = 'dataJs/sl/phone/ichat.js';
$uid = (int) ($d['uid'] ?? 0);
if (!$d['ready']): ?>
<?= sl_tabletTop('Chat') ?><main class="tc fit"><section class="pn"><?= ca_none('message', 'Chat is not ready', 'Ask an administrator to check it', '<a class="tbtn" href="internal_chat.php">Try again</a>') ?></section></main>
<?php return; endif;
$chats = $d['chats'] ?? [];
$people = $d['people'] ?? [];
$prefs = $d['prefs'] ?? [];
usort($chats, fn($a, $b) => strcmp((string) $b['updated_at'], (string) $a['updated_at']));
$thread = $d['thread'] ?? null;
$pick = (int) ($_GET['chat'] ?? 0);
if (!$thread && !$pick && $chats) { // the newest chat is open beside the list; it stays unread until somebody chooses it
    try {
        $svc = new InternalChat((new Conexion())->dbh, $uid, ic_roleIds());
        $thread = $svc->messages((int) $chats[0]['id']);
        $d['polls'] = [];
        foreach (ic_polls($svc, (int) $chats[0]['id']) as $p) $d['polls'][$p['id']] = $p;
    } catch (Throwable $e) {
        $thread = null;
    }
}
$cid = $thread ? (int) $thread['chat']['id'] : 0;
$ini = fn($n) => sl_initials(trim((string) $n)) ?: '?';
$active = [$uid => true];
if (sl_tableExists('cdb_activity_log')) foreach (sl_rows('SELECT DISTINCT user_id FROM cdb_activity_log WHERE created_at >= NOW() - INTERVAL 10 MINUTE AND user_id IS NOT NULL') as $r) $active[(int) $r->user_id] = true;
$online = 1 + count(array_filter($people, fn($u) => isset($active[(int) $u['id']])));
$byName = [];
foreach ($people as $u) $byName[trim($u['fname'] . ' ' . $u['lname'])] = (int) $u['id'];
$sets = ['all' => $chats, 'unread' => array_filter($chats, fn($c) => (int) $c['unread'] > 0), 'groups' => array_filter($chats, fn($c) => $c['kind'] !== 'direct'), 'people' => array_filter($chats, fn($c) => $c['kind'] === 'direct')];
$show = isset($sets[$_GET['show'] ?? '']) ? $_GET['show'] : 'all';
$short = function ($at) { $x = strtotime((string) $at); return !$x ? '' : (date('Y-m-d', $x) === date('Y-m-d') ? date('H:i', $x) : (time() - $x < 6 * 86400 ? date('D', $x) : date('j M', $x))); };
$av = fn($name, $img, $on = false, $s = '') => '<span class="av"' . ($img ? ' style="background:url(\'' . h($img) . '\') center/cover;' . $s . '"' : ($s !== '' ? ' style="' . $s . '"' : '')) . ' aria-hidden="true">' . ($img ? '' : h($ini($name))) . ($on ? '<i class="dot"></i>' : '') . '</span>';
/* new chat: tick one person or more */
$H = '<div class="v2-shb" data-ch-new><label class="srch"><i class="ic i-search" aria-hidden="true"></i><input type="search" aria-label="Find a colleague" placeholder="Name or role" autocomplete="off" data-ca-filter></label><div class="ca-pp">';
foreach ($people as $u) { $nm = trim($u['fname'] . ' ' . $u['lname']) ?: 'User ' . $u['id']; $H .= '<label class="lr" data-ca-row>' . $av($nm, $u['avatar'] ?? '', isset($active[(int) $u['id']])) . '<span class="tx"><b>' . h($nm) . '</b><small>' . h($u['role'] ?: 'Staff') . '</small></span><input type="checkbox" value="' . (int) $u['id'] . '" data-name="' . h($u['fname']) . '"></label>'; }
$H .= '</div>' . ($people ? '<label class="fld" data-ch-title hidden>Group name<input maxlength="120" placeholder="What is it about?"></label><button type="button" class="tbtn pri wide" data-ch-go disabled>Choose somebody</button>' : '<p class="ca-sys">No other active colleagues</p>') . '</div>';
sl_phoneSheet('newchat', 'New chat', $H);
/* where alerts go */
$sw = fn($k, $l) => '<div class="ca-set"><span>' . $l . '</span><button type="button" class="mx-sw' . (!empty($prefs[$k]) ? ' on' : '') . '" role="switch" aria-checked="' . (!empty($prefs[$k]) ? 'true' : 'false') . '" aria-label="' . h(strip_tags($l)) . '" data-ch-pref="' . $k . '"></button></div>';
sl_phoneSheet('alerts', 'Tell me also by', '<div class="v2-shb">' . $sw('chat_whatsapp', 'Chats by WhatsApp<small>At most once in 30 minutes for a chat</small>') . $sw('chat_email', 'Chats by email') . $sw('announce_whatsapp', 'Announcements by WhatsApp') . $sw('announce_email', 'Announcements by email') . '</div>'
    . sl_phoneSheetRow(['icon' => 'bell', 'label' => 'All my alerts', 'href' => sl_route('MyNotifications')])
    . (($u = ca_open(sl_route('CommsCenter'))) ? sl_phoneSheetRow(['icon' => 'send', 'label' => 'Communication center', 'sub' => 'Staff announcements and team channels', 'href' => $u]) : ''));
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-na.css')) ?>">
<?= sl_tabletTop('Chat', 'Staff only · ' . $online . ' online', sl_tabletIcon('bell', 'Alerts', '', 'data-sheet="alerts" aria-haspopup="dialog"') . '<button type="button" class="tbtn pri" data-sheet="newchat" aria-haspopup="dialog"><i class="ic i-plus" aria-hidden="true"></i>New chat</button>') ?>
<main class="tc fit"><div class="sp3">
<section class="pn tl" aria-label="Chats" data-tb-part="list"><div class="top"><label class="srch"><i class="ic i-search" aria-hidden="true"></i><input type="search" aria-label="Chat or person" placeholder="Chat or person" autocomplete="off" data-ca-filter></label><?= ca_chips([['all', 'All', count($chats)], ['unread', 'Unread', count($sets['unread'])], ['groups', 'Groups', count($sets['groups'])], ['people', 'People', count($sets['people'])]], 'show', $show, 'Which chats', [], 'all') ?></div>
<div class="rows" data-tb-scroll="rows">
<?php foreach ($sets[$show] as $c): $on = (int) $c['id'] === $cid; $un = $on && $pick ? 0 : (int) $c['unread']; $t = $c['title'] ?: ($c['kind'] === 'announce' ? 'Announcements' : 'Chat'); ?>
<a class="lr<?= $on ? ' on' : '' ?>"<?= $on ? ' aria-current="true"' : '' ?> href="<?= h(sl_url(['chat' => (int) $c['id']])) ?>" data-ca-row data-ch-open><?= $c['kind'] === 'announce' ? '<span class="gi"><i class="ic i-bell" aria-hidden="true"></i></span>' : $av($t, $c['avatar'] ?? '', $c['kind'] === 'direct' && isset($active[$byName[$t] ?? 0])) ?><span class="tx"><b><?= h($t) ?></b><small><?= h((int) $c['archived'] ? 'Closed group' : ($c['preview'] ?: 'No messages yet')) ?></small></span><span class="rt"><span><?= h($short($c['updated_at'])) ?></span><?php if ($un): ?><span class="ca-new red" aria-label="<?= $un ?> not read"><?= $un > 99 ? '99+' : $un ?></span><?php endif; ?></span></a>
<?php endforeach; ?>
<?php if (!$sets[$show]) echo ca_none('message', $show === 'all' ? 'No chats yet' : ($show === 'unread' ? 'Everything is read' : 'No chats here'), $show === 'all' ? 'Start one with a colleague' : ''); ?>
</div></section>
<?php if (!$thread): ?>
<section class="pn clip" data-tb-part="detail"><?= ca_none('message', $pick ? 'This chat is not open to you' : 'No chat chosen', $pick ? 'You are not a member any more, or it was removed' : '') ?></section><section class="pn hid" data-tb-part="side"></section></div></main>
<?php return; endif;
$c = $thread['chat']; $members = $thread['members']; $msgs = $thread['messages'];
$role = array_column($people, 'role', 'id');
$other = 0;
$title = $c['title'];
if ($c['kind'] === 'direct') foreach ($members as $m) if ((int) $m['user_id'] !== $uid) { $title = trim($m['fname'] . ' ' . $m['lname']); $other = (int) $m['user_id']; }
if ($c['kind'] === 'announce') $title = $title ?: 'Company announcements';
$on = count(array_filter($members, fn($m) => isset($active[(int) $m['user_id']])));
$sub = $c['kind'] === 'direct' ? (isset($active[$other]) ? 'Online' : ($role[$other] ?? '')) : count($members) . ' member' . (count($members) === 1 ? '' : 's') . ', ' . $on . ' online';
$readonly = ($c['kind'] === 'announce' && empty($d['can_announce'])) || $c['archived'];
$last = 0; foreach ($msgs as $m) $last = max($last, (int) $m['id']);
include CDP_ROOT . '/views/sl/phone/_ic_group.php';
$cur = trim(preg_replace('/[\d.,\s]+/u', ' ', sl_money(0)));
$part = function (string $file) use (&$slPhone, $c, $d, $thread, $msgs, $uid, $ini, $readonly) { ob_start(); include CDP_ROOT . '/views/sl/phone/' . $file; return strtr((string) ob_get_clean(), ['Refine with AI' => 'Improve my text', '>Suggest reply<' => '>Suggest<', 'i-spark' => 'i-ai', 'mx-ib" aria-label="Attach"' => 'mx-ib" aria-label="Attach a sound"']); };
$owner = $c['kind'] === 'group' && (int) $c['owner_id'] === $uid;
$files = array_slice(array_reverse(array_filter($msgs, fn($m) => !empty($m['media_url']))), 0, 5);
?>
<section class="pn clip" aria-label="Chat" data-tb-part="detail">
<div class="ca-h"><?= ca_up() ?><?= $c['kind'] === 'announce' ? '<span class="gi"><i class="ic i-bell" aria-hidden="true"></i></span>' : $av($title, '', $c['kind'] === 'direct' && isset($active[$other])) ?><div class="ca-ht"><h2><?= h($title) ?></h2><small><?= h($sub . ($c['archived'] ? ', closed' : '')) ?></small></div><?= $actions ?></div>
<div class="msgs ca-ic" tabindex="0" data-ic-thread="<?= (int) $c['id'] ?>" data-ic-last="<?= $last ?>" data-ic-uid="<?= $uid ?>" data-ic-cur="<?= h($cur) ?>" data-ic-fin="<?= !function_exists('cdp_financeEnabled') || cdp_financeEnabled() ? 1 : 0 ?>" data-ic-unit="<?= h((string) ($core->weight_p ?? '')) ?>" data-ic-first="<?= $msgs ? (int) $msgs[0]['id'] : 0 ?>"><?= $part('_ic_msgs.php') ?></div>
<div class="ca-iw"><?= $part('_ic_write.php') ?></div></section>
<section class="pn scr" aria-label="People and files" data-tb-part="side"><div class="ph in"><h2><?= $c['kind'] === 'direct' ? 'Colleague' : 'Members' ?></h2><?php if ($c['kind'] === 'group'): ?><button type="button" class="lk" data-sheet="ic-group" aria-haspopup="dialog"><?= $owner ? 'Add' : 'Group' ?></button><?php endif; ?></div><div class="ca-sd" style="gap:0">
<?php $list = $c['kind'] === 'direct' ? array_filter($members, fn($m) => (int) $m['user_id'] !== $uid) : $members; foreach (array_slice(array_values($list), 0, 12) as $m): $nm = trim($m['fname'] . ' ' . $m['lname']) ?: 'Colleague'; $id = (int) $m['user_id']; ?><div class="lr"><?= $av($nm, '', isset($active[$id])) ?><span class="tx"><b><?= h($nm) ?></b><small><?= h($id === $uid ? 'You' : ($role[$id] ?? 'Staff')) ?></small></span></div><?php endforeach; ?>
<?php if (count($list) > 12): ?><p class="ca-sys" style="padding:10px 0">And <?= count($list) - 12 ?> more</p><?php endif; ?>
<?php if ($files): ?><div class="ph" style="margin-top:12px"><h2>Shared here</h2></div><?php foreach ($files as $m): ?><a class="lr" href="<?= h($m['media_url']) ?>" target="_blank" rel="noopener"><span class="gi"><i class="ic i-<?= $m['kind'] === 'video' ? 'play' : 'activity' ?>" aria-hidden="true"></i></span><span class="tx"><b><?= h($m['kind'] === 'voice' ? 'Voice note' : $m['file_name']) ?></b><small><?= h(explode(' ', (string) $m['author'])[0] . ', ' . $short($m['created_at'])) ?></small></span></a><?php endforeach; ?><?php endif; ?></div></section>
</div></main>
