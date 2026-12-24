<?php
/**
 * T-WhatsApp: WhatsApp chats on a tablet: the list, the chat with its reply box, the customer beside it.
 * Same list as the phone (views/sl/data/phone_msg.php sl_pmThreads, ?f=open|mine|bot|all|closed, ?q=) and one chat (?c=). Reading, replying,
 * giving to a person and Mr. GEE on or off go to ajax/comms/comms_ajax.php (thread, reply, thread_update) through dataJs/sl/tablet/care.js.
 */
require_once CDP_ROOT . '/views/sl/data/phone_msg.php';
require_once CDP_ROOT . '/helpers/support_king.php';
require_once CDP_ROOT . '/views/sl/data/support.php';
$slPhone['scripts'][] = 'dataJs/sl/cs_common.js'; // before care.js
include __DIR__ . '/_care.php';
$king = (string) ($d['king'] ?? 'Mr. GEE');
$ready = !empty($d['ready']);
$me = (int) ($userData->id ?? 0);
$here = sl_route('CommsInbox');
$L = $ready ? sl_pmThreads((string) ($_GET['f'] ?? 'all'), (string) ($_GET['q'] ?? '')) : ['filter' => 'all', 'q' => '', 'rows' => [], 'counts' => ['all' => 0, 'open' => 0, 'mine' => 0, 'bot' => 0, 'closed' => 0]];
$n = $L['counts'];
$pick = (int) ($_GET['c'] ?? 0);
$cid = $pick ?: (int) ($L['rows'][0]->id ?? 0);
$th = $cid > 0 && $ready ? sl_pmThread($cid) : null;
$nameOf = fn($t) => trim((string) ($t->contact_name ?: $t->customer_name)) ?: '+' . $t->phone;
$ini = fn($t) => ($x = trim((string) ($t->contact_name ?: $t->customer_name))) === '' ? '?' : sl_initials($x);
$new = array_sum(array_map(fn($r) => (int) $r->unread > 0 ? 1 : 0, $L['rows']));
$conn = $d['conn'] ?? null;
$agent = function_exists('cdp_csIsAgent') && cdp_csIsAgent($user) && cdp_csEnsureTables();
$canCustomer = $user->cdp_hasPermission(['view_client_list', 'edit_client']);
$more = [];
foreach ([['CommsCustomers', 'clock', 'Message history'], ['CommsAutomations', 'bolt', 'Automatic messages'], ['CommsOutbox', 'send', 'Outbox'], ['CommsStatuses', 'layers', 'Status messages'], ['WhatsAppWeb', 'whatsapp', 'WhatsApp Web'], ['CommsSettings', 'cog', 'Message settings']] as [$b, $ic, $t]) if (sl_navAllowed($b, []) && ($u = ca_open(sl_route($b)))) $more[] = ['icon' => $ic, 'label' => $t, 'href' => $u];
$more[] = ['icon' => 'ext', 'label' => 'Open the full page', 'sub' => 'The computer version', 'href' => sl_url(['view' => 'web', 'c' => null])];
sl_phoneSheet('more', 'More', implode('', array_map('sl_phoneSheetRow', $more)));
$short = function ($at) { $x = strtotime((string) $at); return !$x ? '' : (date('Y-m-d', $x) === date('Y-m-d') ? date('H:i', $x) : (time() - $x < 6 * 86400 ? date('D', $x) : date('j M', $x))); };
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-ph-desk.css')) ?>">
<?= sl_tabletTop('WhatsApp', implode(' · ', array_filter([$new ? $new . ' chat' . ($new === 1 ? '' : 's') . ' not read' : '', $n['open'] ? $n['open'] . ' waiting for a person' : 'Nobody is waiting'])), sl_tabletIcon('more', 'More', '', 'data-sheet="more" aria-haspopup="dialog"') . '<a class="tbtn pri" href="' . h(sl_route('CommsSend')) . '"><i class="ic i-plus" aria-hidden="true"></i>New chat</a>') ?>
<main class="tc fit">
<?php if (!$ready): ?><section class="pn"><?= ca_none('whatsapp', 'WhatsApp is not set up here', 'Ask an administrator to switch it on') ?></section></main><?php return; endif; ?>
<?php if ($conn): $ok = $conn['connected']; ?><div class="pn ca-conn"><i class="ca-dot <?= $ok ? 'ok' : 'bad' ?>" aria-hidden="true"></i><span><b><?= $ok ? 'Connected' : ($conn['inbound'] || $conn['outbound'] ? 'Partly connected' : 'Not connected') ?></b> <?= h($ok ? $conn['provider_label'] : ($conn['outbound'] ? 'Messages from customers do not come in' : ($conn['inbound'] ? 'Replies cannot be sent' : 'Nothing comes in or goes out'))) ?></span><?php if (!empty($d['isAdmin'])): ?><a class="tbtn push" href="<?= h(sl_route('CommsSettings')) ?>"><i class="ic i-phone" aria-hidden="true"></i>Connection</a><?php endif; ?></div><?php endif; ?>
<div class="sp3">
<section class="pn tl" aria-label="Chats" data-tb-part="list"><div class="top"><?= ca_search($here, 'Name, number or words', $L['q'], ['f']) ?><?= ca_chips([['all', 'All', $n['all']], ['open', 'Waiting', $n['open']], ['mine', 'Mine', $n['mine']], ['bot', $king, $n['bot']], ['closed', 'Closed', $n['closed']]], 'f', $L['filter'], 'Which chats', ['c'], 'all') ?></div>
<div class="rows" data-tb-scroll="rows">
<?php foreach ($L['rows'] as $r): $on = (int) $r->id === $cid; $un = (int) $r->unread; ?>
<a class="lr<?= $on ? ' on' : '' ?>"<?= $on ? ' aria-current="true"' : '' ?> href="<?= h(sl_url(['c' => (int) $r->id])) ?>" data-tb-swap><span class="av" aria-hidden="true"><?= h($ini($r)) ?></span><span class="tx"><b><?= h($nameOf($r)) ?></b><small><?= h((string) $r->last_message) ?></small></span><span class="rt"><span<?= $un || $r->status === 'open' ? ' class="wn"' : '' ?>><?= h($short($r->updated_at)) ?></span><?php if ($un): ?><span class="ca-new" aria-label="<?= $un ?> not read"><?= $un > 99 ? '99+' : $un ?></span><?php else: ?><span><?= $r->status === 'bot' ? h($king) : ($r->status === 'closed' ? 'Closed' : 'Waiting') ?></span><?php endif; ?></span></a>
<?php endforeach; ?>
<?php if (!$L['rows']) echo ca_none('whatsapp', $L['q'] !== '' ? 'Nothing matches' : ($L['filter'] === 'all' ? 'No chats yet' : 'No chats here'), '', $L['filter'] !== 'all' || $L['q'] !== '' ? '<a class="tbtn" data-tb-swap href="' . h($here) . '">All chats</a>' : ''); ?>
<?php if ($n[$L['filter']] > count($L['rows'])): ?><p class="ca-sys" style="padding:14px 20px">The latest <?= count($L['rows']) ?> of <?= (int) $n[$L['filter']] ?>. Search to find an older one.</p><?php endif; ?>
</div></section>
<?php if (!$th): ?>
<section class="pn clip" data-tb-part="detail"><?= ca_none('whatsapp', $cid ? 'Chat not found' : 'No chat chosen') ?></section><section class="pn hid" data-tb-part="side"></section></div></main>
<?php else:
$t = $th['t']; $closed = $t->status === 'closed'; $bot = (int) $t->bot_active === 1; $cust = (int) $t->user_id;
$shut = $th['provider'] === 'cloud' && !$th['window'];
$giver = (int) $t->assignee_id;
$name = $nameOf($t); $first = explode(' ', $name)[0];
$canned = $agent ? cdp_csCanned($me) : [];
require_once CDP_ROOT . '/views/sl/data/ops_common.php';
$track = $user->cdp_hasPermission(['view_shipments', 'view_client_list', 'edit_client']);
$ps = $cust && $track ? sl_rows("SELECT o.order_id, CONCAT(COALESCE(o.order_prefix,''), o.order_no) no, o.order_date dt, s.mod_style st, s.color FROM cdb_add_order o LEFT JOIN cdb_styles s ON s.id = o.status_courier WHERE o.sender_id = :u AND o.is_deleted = 0" . sl_opsScope('o') . " ORDER BY o.order_id DESC LIMIT 3", [':u' => $cust]) : [];
?>
<section class="pn clip" aria-label="Chat" data-tb-part="detail">
<div class="ca-h"><?= ca_up() ?><span class="av" aria-hidden="true"><?= h($ini($t)) ?></span><div class="ca-ht"><h2><?= h($name) ?></h2><small><?= h($closed ? 'Closed' : ($bot ? $king . ' answers' : ($giver === $me ? 'Yours' : ($giver ? 'With ' . cdp_opsUserName($giver) : 'Waits for a person')))) ?></small></div><?= sl_tabletIcon('phone', 'Call ' . $name, 'tel:+' . $t->phone) ?>
<?php if ($closed): ?><button type="button" class="tbtn" data-wa-op="reopen"><i class="ic i-refresh" aria-hidden="true"></i>Open again</button><?php else: ?><button type="button" class="tbtn" data-wa-op="close" data-sl-soft data-sl-yes="Close it" data-sl-confirm="Close this chat? It opens again when the customer writes."><i class="ic i-check" aria-hidden="true"></i>Close</button><?php endif; ?></div>
<div class="msgs ca-ms ca-wa" id="wa" data-id="<?= (int) $t->id ?>" data-last="<?= (int) (end($th['msgs'])->id ?? 0) ?>"<?= $pick && (int) $t->unread ? ' data-unread' : '' ?> tabindex="0" role="log" aria-label="Messages"><div class="ca-ml" data-wa-log>
<?php $day = ''; foreach ($th['msgs'] as $m): $x = strtotime((string) $m->created_at); $dl = date('Y-m-d', $x) === date('Y-m-d') ? 'Today' : date(date('Y', $x) === date('Y') ? 'D j M' : 'j M Y', $x); if ($dl !== $day): $day = $dl; ?><div class="ca-day"><span><?= h($dl) ?></span></div><?php endif;
$in = $m->direction === 'in'; $fail = in_array($m->status, ['failed', 'error'], true); $who = $in ? '' : ($m->author_type === 'agent' ? cdp_opsUserName($m->author_id) : ($m->author_type === 'bot' ? $king : 'Automatic')); ?>
<div class="msg<?= $in ? '' : ' me' ?><?= $fail ? ' fail' : '' ?>"><?= nl2br(h((string) $m->body), false) ?><small><?= h(date('H:i', $x) . ($who !== '' ? ', ' . $who : '')) ?><?= $fail ? ' <b>Not delivered</b>' : (!$in && in_array($m->status, ['read', 'delivered'], true) ? ' <b>' . ucfirst($m->status) . '</b>' : '') ?></small></div>
<?php endforeach; ?>
<?php if (!$th['msgs']): ?><div class="ca-sys">No messages yet</div><?php endif; ?>
</div></div>
<?php if ($closed): ?><div class="ca-c"><small class="ca-to">This chat is closed. Open it again to reply.</small></div>
<?php elseif ($shut): ?><div class="ca-c"><div class="note"><i class="ic i-clock" aria-hidden="true"></i><span><?= h($first) ?> last wrote more than 24 hours ago, so WhatsApp only takes an approved template.</span><a class="tbtn push" href="<?= h($cust && ca_open(sl_route('CommsCustomers')) ? sl_route('CommsCustomers', ['user' => $cust]) : sl_route('CommsSend')) ?>">Send a template</a></div></div>
<?php else: ?><form class="ca-c" data-wa-form autocomplete="off"><?php if ($canned): ?><div class="chips"><?php foreach (array_slice($canned, 0, 8) as $x): ?><button type="button" data-ca-put="<?= h($x['body']) ?>"><?= h($x['title']) ?></button><?php endforeach; ?></div><?php endif; ?>
<div class="rowx" style="align-items:flex-end;gap:10px"><textarea name="body" class="one" rows="1" maxlength="4000" aria-label="Message <?= h($first) ?> on WhatsApp" placeholder="Message <?= h($first) ?>"></textarea><button type="submit" class="tbtn pri"><i class="ic i-send" aria-hidden="true"></i>Send</button></div></form><?php endif; ?></section>
<section class="pn scr" aria-label="Customer" data-tb-part="side"><div class="ph in"><h2>Customer</h2><?php if ($cust && $canCustomer && ca_sees('customer', $cust)): ?><a class="lk" href="<?= h(sl_route('CustomerProfile', ['id' => $cust])) ?>" data-tb-pane>Open</a><?php endif; ?></div><div class="ca-sd">
<?= $cust ? ca_kv([['Locker', (string) $t->locker], ['Since', $t->customer_since ? date('Y', strtotime((string) $t->customer_since)) : ''], ['Parcels', sl_num((int) sl_scalar('SELECT (SELECT COUNT(*) FROM cdb_add_order o WHERE o.sender_id = :a AND COALESCE(o.is_deleted,0) = 0 AND COALESCE(o.is_pickup,0) = 0' . sl_opsScope('o') . ') + (SELECT COUNT(*) FROM cdb_customers_packages o WHERE o.sender_id = :b' . sl_opsScope('o') . ')', [':a' => $cust, ':b' => $cust], 0))], ['Number', '+' . $t->phone]]) : '<div class="note info"><i class="ic i-user" aria-hidden="true"></i><span>This number does not belong to a customer yet</span></div>' ?>
<?php if (!$closed): ?><div class="ca-set"><span><?= h($king) ?> answers here</span><button type="button" class="sw<?= $bot ? ' on' : '' ?>" role="switch" aria-checked="<?= $bot ? 'true' : 'false' ?>" aria-label="<?= h($king) ?> answers this chat" data-wa-op="<?= $bot ? 'bot_off' : 'bot_on' ?>"></button></div>
<div class="ca-set"><span>Given to<small><?= h($giver ? ($giver === $me ? 'You' : cdp_opsUserName($giver)) : 'Nobody yet') ?></small></span><button type="button" class="tbtn" data-wa-op="<?= $giver === $me ? 'unassign' : 'assign_me' ?>"><?= $giver === $me ? 'Give it back' : 'Take it' ?></button></div><?php endif; ?>
<?php if ($ps): ?><div><div class="ph"><h2>Latest parcels</h2></div><?php foreach ($ps as $p): $u = $track && ca_sees('shipment', (int) $p->order_id) ? ca_open(sl_route('ShipmentDetail', ['id' => (int) $p->order_id])) : ''; $row = '<span class="gi plain"><i class="ic i-box" aria-hidden="true"></i></span><span class="tx"><b class="mono" style="font-size:14px">' . h($p->no) . '</b><small>' . h(ucfirst(strtolower(str_replace('_', ' ', (string) $p->st))) ?: sl_date($p->dt, 'j M')) . '</small></span>'; ?><?= $u !== '' ? '<a class="lr" href="' . h($u) . '" data-tb-pane>' . $row . '</a>' : '<div class="lr">' . $row . '</div>' ?><?php endforeach; ?></div><?php endif; ?>
<div class="ca-end"><?php if ($agent): ?><button type="button" class="tbtn wide" data-sheet="cs-new" aria-haspopup="dialog" data-wa-ticket="<?= $cust ?>" data-name="<?= h($name) ?>"><i class="ic i-ticket" aria-hidden="true"></i>Make a ticket</button><?php endif; ?><?php if ($cust && ca_open(sl_route('CommsCustomers'))): ?><a class="tbtn wide" href="<?= h(sl_route('CommsCustomers', ['user' => $cust])) ?>" data-tb-pane><i class="ic i-clock" aria-hidden="true"></i>All messages</a><?php endif; ?></div></div></section>
</div></main>
<?php endif;
if ($agent) { $keepD = $d; $keepQ = $_GET; $_GET = []; $d = sl_csInboxData($user, $core); $_GET = $keepQ; $u = sl_route('CsInbox'); $csNewTo = $u . (strpos($u, '?') ? '&' : '?') . 'sel={id}'; include CDP_ROOT . '/views/sl/phone/_cs_new.php'; $d = $keepD; }
