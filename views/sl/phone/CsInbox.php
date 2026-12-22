<?php
/**
 * M-Desk: the support desk on a phone. Same $d as the web inbox (views/sl/data/support.php sl_csInboxData);
 * segments are the same GET parameters the web page reads (view, priority, page). New ticket: the web
 * page's own fields (views/sl/pages/_cs_new_ticket.php) in a sheet, posting to ajax/support/desk_ajax.php action=create.
 */
require_once CDP_ROOT . '/helpers/sl_mx.php';
require_once CDP_ROOT . '/views/sl/data/phone_desk.php';
include_once __DIR__ . '/_cs_more.php';
$slPhone['scripts'][] = 'dataJs/sl/cs_common.js';
$n = [];
foreach ($d['views'] as $v) $n[$v['key']] = $v['n'];
$prio = (string) ($d['filters']['priority'] ?? '');
$seg = $prio === 'urgent' ? 'urgent' : ($d['view'] === 'mine' ? 'mine' : (in_array($d['view'], ['resolved', 'closed'], true) ? $d['view'] : 'open'));
$urgent = $d['ready'] ? sl_pdUrgentCount() : 0;
$segs = [
    ['mine', 'Mine', $n['mine'] ?? '', sl_route('CsInbox', ['view' => 'mine'])],
    ['open', 'Open', $n['all'] ?? '', sl_route('CsInbox')],
    ['urgent', 'Urgent', $urgent ? (string) $urgent : '', sl_route('CsInbox', ['priority' => 'urgent'])],
    ['resolved', 'Solved', '', sl_route('CsInbox', ['view' => 'resolved'])],
    ['closed', 'Closed', '', sl_route('CsInbox', ['view' => 'closed'])],
];
$pill = ['u' => 'overdue', 'h' => 'pending'];
$pages = (int) ceil($d['count'] / max(1, $d['per']));
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-ph-desk.css')) ?>">
<?= sl_phoneTop('Support desk', '', ['back' => 'menu.php'], cs_more('')) ?>
<main class="mx-body">
<?php if (!$d['ready']): ?><div class="mx-ban warn"><i class="ic ic-sm i-alert" aria-hidden="true"></i><span>The helpdesk tables are missing. Ask an administrator to run the support migration.</span></div><?php endif; ?>
<nav class="mx-seg" aria-label="Ticket lists"><?php foreach ($segs as $s): ?><a class="<?= $seg === $s[0] ? 'on' : '' ?>" href="<?= h($s[3]) ?>"<?= $seg === $s[0] ? ' aria-current="page"' : '' ?>><?= h($s[1]) ?><?= $s[2] !== '' ? ' ' . h($s[2]) : '' ?></a><?php endforeach; ?></nav>
<?php if ($d['rows']): ?>
<section class="mx-card mx-list">
<?php foreach ($d['rows'] as $r): $cls = $r['prioCls'] === 'u' ? 'overdue' : $r['statusCls']; $lbl = $r['prioCls'] === 'u' && !in_array($r['statusCls'], ['delivered', 'plain'], true) ? $r['prio'] : $r['status']; ?>
<a class="mx-row" href="<?= h(sl_route('CsTicket', ['id' => $r['id']])) ?>"><span class="mx-ava"><?= h($r['ini']) ?></span><span class="mx-rm"><b><?= h($r['ref'] . ' ' . $r['subject']) ?></b><small><?= h($r['customer'] . ' · ' . $r['chanLabel']) ?></small></span><span class="mx-rr"><span class="sl-pill <?= h($cls) ?>"><?= h($lbl) ?></span><small><?= h($r['ago']) ?></small></span></a>
<?php endforeach; ?>
</section>
<?php if ($pages > 1): ?><div class="pd-pager"><?php if ($d['page'] > 1): ?><a href="<?= h(sl_url(['page' => $d['page'] - 1])) ?>">Newer</a><?php else: ?><span></span><?php endif; ?><?php if ($d['page'] < $pages): ?><a href="<?= h(sl_url(['page' => $d['page'] + 1])) ?>">Older</a><?php endif; ?></div><?php endif; ?>
<?php elseif ($d['ready']): ?>
<?= $seg === 'open' ? sl_mxEmpty('inbox', 'No open tickets', 'New chats and requests show up here by themselves.') : sl_mxEmpty('inbox', $seg === 'mine' ? 'Nothing is assigned to you' : ($seg === 'urgent' ? 'Nothing urgent' : ($seg === 'resolved' ? 'No solved tickets yet' : 'No closed tickets yet')), 'Look at the open tickets of the whole team.', 'Open tickets', sl_route('CsInbox')) ?>
<?php endif; ?>
</main>
<?php if ($d['ready']): ?>
<button type="button" class="mx-fab" data-sheet="cs-new" aria-haspopup="dialog" aria-label="New ticket"><i class="ic i-plus" aria-hidden="true"></i></button>
<?php
$opt = function ($list, $sel) { $o = ''; foreach ($list as $k => $l) $o .= '<option value="' . h($k) . '"' . ($k === $sel ? ' selected' : '') . '>' . h($l) . '</option>'; return $o; };
$chan = $d['channels']; unset($chan['web']);
$teams = ['0' => 'Default team']; foreach ($d['teams'] as $t) $teams[(string) $t['id']] = $t['name'];
$f = fn($l, $in) => '<label class="pd-f"><small>' . h($l) . '</small>' . $in . '</label>';
sl_phoneSheet('cs-new', 'New ticket', '<form class="v2-shb" data-cs-form="create" data-cs-redirect="support_ticket.php?id={id}" autocomplete="off"><p class="pd-note">For a phone call, a visit or a staff request. Chats and web requests open tickets by themselves.</p>'
    . $f('Customer', '<input class="pd-in" type="search" placeholder="Name, e-mail, phone or locker" data-cs-custq="cs-new-list" data-cs-target="#cs-new-cust"><input type="hidden" name="customer_id" id="cs-new-cust" value="0">') . '<div id="cs-new-list" class="pd-picks"></div>'
    . '<label class="pd-chk"><input type="checkbox" name="is_internal" value="1"> Staff request, no customer</label>'
    . $f('How did it come in?', '<select class="pd-in" name="channel">' . $opt($chan, 'phone') . '</select>')
    . $f('Subject', '<input class="pd-in" name="subject" maxlength="190" required>')
    . $f('Topic', '<select class="pd-in" name="category">' . $opt($d['categories'], '') . '</select>')
    . $f('Priority', '<select class="pd-in" name="priority">' . $opt($d['priorities'], 'normal') . '</select>')
    . $f('Team', '<select class="pd-in" name="team_id">' . $opt($teams, '0') . '</select>')
    . $f('Details, only staff see this', '<textarea class="pd-in" name="description" rows="3"></textarea>')
    . '<label class="pd-chk"><input type="checkbox" name="notify_customer" value="1"> Send the customer the ticket number</label><button type="submit" class="mx-btn">Create ticket</button></form>');
?>
<?php endif; ?>
