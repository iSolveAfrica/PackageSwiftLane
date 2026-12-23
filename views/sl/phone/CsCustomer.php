<?php
/**
 * M-CsCust: one customer seen from the support desk (support_customer.php?id=). Same $d as the web page (sl_csCustomerData).
 * New ticket posts the desk's own form (ajax/support/desk_ajax.php action=create), with this customer filled in. Links to
 * other parts of the app show only when the person may open them.
 */
require_once __DIR__ . '/_r3.php';
include_once __DIR__ . '/_cs_more.php';
$slPhone['nav'] = 'staff';
$slPhone['scripts'][] = 'dataJs/sl/cs_common.js';
$c = $d['customer'] ?? null;
if (!$c): ?>
<?= sl_phoneTop('Customer', '', ['back' => sl_route('CsInbox')], cs_more('')) ?>
<main class="mx-body"><?= sl_mxEmpty('users', 'Customer not found', 'Open a customer from a ticket or from the customer list.', 'Support tickets', sl_route('CsInbox')) ?></main>
<?php return; endif;
$can = fn($p) => (bool) $user->cdp_hasPermission($p);
$profile = $can(['view_client_list', 'edit_client']) ? sl_route('CustomerProfile', ['id' => $c['id']]) : '';
$first = explode(' ', trim($c['name']))[0];
$tel = $c['phone'] !== '—' ? 'tel:' . preg_replace('/[^0-9+]/', '', $c['phone']) : '';
$lastT = $c['lastTicketId'] ? sl_route('CsTicket', ['id' => $c['lastTicketId']]) : '';
$monthsN = array_sum(array_column($d['months'], 'n'));
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-ph-desk.css')) ?>">
<?= sl_phoneTop($c['name'], 'Support', ['back' => $lastT ?: sl_route('CsInbox')], cs_more('', array_values(array_filter([
    $profile !== '' ? ['icon' => 'user', 'label' => 'Open the account', 'sub' => 'Details, addresses and settings', 'href' => $profile] : null,
    $lastT ? ['icon' => 'ticket', 'label' => 'Last ticket', 'sub' => $c['lastTicketRef'], 'href' => $lastT] : null,
])))) ?>
<main class="mx-body">
<section class="mx-card">
<div class="r3-ph"><span class="mx-ava"><?= h($c['ini']) ?></span><span class="mx-rm"><b><?= h($c['name']) ?></b><small>Locker <?= h($c['locker']) ?><?= $c['city'] ? ' · ' . h($c['city']) : '' ?></small><small>Customer since <?= h($c['since']) ?> · last seen <?= h($c['lastLogin']) ?></small></span></div>
<?php if ($c['tier'] || $c['verified'] || $c['open']): ?><div class="r3-tags"><?= $c['open'] ? sl_pill($c['open'] . ($c['open'] === 1 ? ' open ticket' : ' open tickets'), 'pending') : '' ?><?= $c['verified'] ? sl_pill('ID on file', 'delivered') : '' ?><?= $c['tier'] ? sl_pill($c['tier'], 'plain') : '' ?></div><?php endif; ?>
</section>
<nav class="mx-act <?= $tel !== '' ? 'c4' : 'c3' ?>" aria-label="Contact <?= h($first) ?>">
<a href="<?= h(sl_route('ComposeMessage', ['id' => $c['id'], 'channel' => 'whatsapp'])) ?>"><span><i class="ic i-whatsapp" aria-hidden="true"></i></span><small>WhatsApp</small></a>
<?php if ($tel !== ''): ?><a href="<?= h($tel) ?>"><span><i class="ic i-phone" aria-hidden="true"></i></span><small>Call</small></a><?php endif; ?>
<a href="<?= h(sl_route('ComposeMessage', ['id' => $c['id'], 'channel' => 'email'])) ?>"><span><i class="ic i-mail" aria-hidden="true"></i></span><small>E-mail</small></a>
<a href="<?= h(sl_route('CsInbox', ['q' => $c['email']])) ?>"><span><i class="ic i-ticket" aria-hidden="true"></i></span><small>All tickets</small></a>
</nav>
<div class="mx-k c2">
<?= sl_gKpi('box', 'Shipments', (string) $c['shipments'], ['note' => $c['held'] ? $c['held'] . ' held' : $c['kg'] . ' kg this year', 'tone' => $c['held'] ? 'warn' : '', 'href' => $can('view_shipment_list') ? sl_route('AirShipments', ['q' => $c['email']]) : '']) ?>
<?= sl_gKpi('ticket', 'Tickets', (string) $c['all'], ['note' => $c['solved'] . ' solved' . ($c['avgRes'] ? ' · about ' . $c['avgRes'] : ''), 'href' => sl_route('CsInbox', ['q' => $c['email']])]) ?>
<?= sl_gKpi('star', 'Rating', $c['csat'] !== null && $c['csat'] !== '' ? $c['csat'] . ' of 5' : 'None', ['note' => $c['lastCsat'] === 'No rating yet' ? 'No rating yet' : 'Last: ' . $c['lastCsat'], 'href' => sl_route('CsReports', ['section' => 'csat'])]) ?>
<?php if (cdp_financeEnabled() && $c['due'] !== '—'): ?><?= sl_gKpi('card', 'To pay', $c['due'], ['note' => 'Paid ' . $c['paid'], 'tone' => $c['dueRaw'] > 0 ? 'warn' : '', 'href' => $can('view_receivable_accounts') ? sl_route('AccountsReceivable') : '']) ?><?php endif; ?>
</div>
<?= sl_gSec('Tickets', $d['tickets'] ? 'Newest first' : '') ?>
<?php if ($d['tickets']): ?><section class="mx-card mx-list r3-wrap"><?php foreach ($d['tickets'] as $t): ?>
<a class="mx-row" href="<?= h(sl_route('CsTicket', ['id' => $t['id']])) ?>"><span class="mx-li"><i class="ic i-ticket" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($t['subject']) ?></b><small><?= h($t['ref'] . ' · ' . $t['chan'] . ' · ' . $t['when']) ?></small></span><span class="mx-rr"><?= sl_pill($t['status'], $t['ok'] ? 'delivered' : 'pending') ?></span></a>
<?php endforeach; ?></section><?php else: ?><section class="mx-card"><?= sl_mxEmpty('ticket', 'No tickets yet', $first . ' has not asked for help.') ?></section><?php endif; ?>
<?= $profile !== '' && $c['records'] ? sl_mxSec('Shipments and packages', 'See all ' . (int) $c['shipments'], $profile) : sl_gSec('Shipments and packages') ?>
<?php if ($c['records']): ?><section class="mx-card mx-list r3-wrap"><?php foreach (array_slice($c['records'], 0, 6) as $r): ?>
<a class="mx-row" href="<?= h($r['url']) ?>"><span class="mx-li"><i class="ic i-<?= $r['type'] === 'package' ? 'ship' : ($r['type'] === 'pickup' ? 'truck' : 'box') ?>" aria-hidden="true"></i></span><span class="mx-rm"><b class="mono"><?= h($r['ref']) ?></b><small><?= h($r['label'] . ' · ' . sl_date($r['date']) . (!empty($r['paid']) ? ' · ' . $r['paid'] : '')) ?></small></span><span class="mx-rr"><?= sl_pill($r['status'], 'plain') ?></span></a>
<?php endforeach; ?></section><?php else: ?><section class="mx-card"><?= sl_mxEmpty('box', 'No shipments or packages', '') ?></section><?php endif; ?>
<?= sl_gSec('Tickets per month', 'Last 12 months') ?>
<section class="mx-card"><?php if ($monthsN): ?><div class="r3-bars" role="img" aria-label="<?= h(implode(', ', array_map(fn($m) => $m['l'] . ' ' . $m['n'], $d['months']))) ?>"><?php foreach ($d['months'] as $i => $m): ?><span<?= $i === count($d['months']) - 1 ? ' class="now"' : '' ?>><b><?= $m['n'] ?: '' ?></b><i style="height:<?= max(2, (int) round($m['n'] / max(1, $d['monthsMax']) * 80)) ?>px"></i><small><?= h($m['l'][0]) ?></small></span><?php endforeach; ?></div><?php else: ?><p class="mx-note" style="padding:14px 16px;margin:0">No tickets in the last 12 months.</p><?php endif; ?></section>
<?= sl_gSec('Contact details') ?>
<section class="mx-card mx-kv"><?= sl_gKv('phone', 'Phone', h($c['phone'])) ?><?= sl_gKv('mail', 'E-mail', h($c['email'])) ?><?= sl_gKv('pin', 'Address', h($c['address'] ?: '—')) ?><?= sl_gKv('lang', 'Language', h($c['language'])) ?></section>
<?= sl_gSec('Notes', 'Staff only') ?>
<section class="mx-card mx-list r3-wrap"><?php foreach ($d['notes'] as $n): ?>
<div class="mx-row"><span class="mx-li"><i class="ic i-note" aria-hidden="true"></i></span><span class="mx-rm"><b class="r3-body"><?= nl2br(h(mb_substr($n['body'], 0, 240))) ?></b><small><?= h($n['who'] . ' · ' . $n['when']) ?></small></span></div>
<?php endforeach; ?><?php if (!$d['notes']): ?><p class="mx-note">Private notes from this customer's tickets appear here.</p><?php endif; ?>
<?php if ($lastT): ?><a class="mx-row" href="<?= h($lastT) ?>#notes"><span class="mx-li"><i class="ic i-plus" aria-hidden="true"></i></span><span class="mx-rm"><b>Add a note</b><small>On ticket <?= h($c['lastTicketRef']) ?></small></span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></a><?php endif; ?></section>
<?php if ($d['activity']): ?>
<?= sl_gSec('Recent activity') ?>
<section class="mx-card mx-list r3-wrap"><?php foreach ($d['activity'] as $a): ?><div class="mx-row"><span class="mx-li"><i class="ic i-<?= h($a['icon']) ?>" aria-hidden="true"></i></span><span class="mx-rm"><b class="r3-body"><?= h($a['text']) ?></b><small><?= h($a['when']) ?></small></span></div><?php endforeach; ?></section>
<?php endif; ?>
<?= sl_gSec('Messages they accept') ?>
<section class="mx-card mx-kv"><?php foreach (['whatsapp' => ['whatsapp', 'WhatsApp updates'], 'sms' => ['sms', 'Text messages'], 'marketing' => ['mail', 'Offers by e-mail']] as $k => $p): ?><?= sl_gKv($p[0], $p[1], $c['prefs'][$k] ? sl_pill('Yes', 'delivered') : sl_pill('No', 'plain')) ?><?php endforeach; ?></section>
<p class="mx-note"><?= h($first) ?> changes these in their own notification settings.</p>
</main>
<?php if ($d['ready']): ?>
<div class="mx-foot pp-foot"><div class="mx-btns"><button type="button" class="mx-btn" data-sheet="cs-new" aria-haspopup="dialog">New ticket</button></div></div>
<?php
$opt = function ($list, $sel) { $o = ''; foreach ($list as $k => $l) $o .= '<option value="' . h($k) . '"' . ((string) $k === $sel ? ' selected' : '') . '>' . h($l) . '</option>'; return $o; };
$chan = $d['channels']; unset($chan['web']);
$teams = ['0' => 'Default team']; foreach ($d['teams'] as $t) $teams[(string) $t['id']] = $t['name'];
$f = fn($l, $in) => '<label class="pd-f"><small>' . h($l) . '</small>' . $in . '</label>';
sl_phoneSheet('cs-new', 'New ticket', '<form class="v2-shb" data-cs-form="create" data-cs-redirect="support_ticket.php?id={id}" autocomplete="off"><p class="pd-note">For a phone call, a visit or a staff request about ' . h($c['name']) . '.</p>'
    . $f('Customer', '<input class="pd-in" type="search" placeholder="Name, e-mail, phone or locker" data-cs-custq="cs-new-list" data-cs-target="#cs-new-cust" value="' . h($d['customerPrefillName'] ?? '') . '"><input type="hidden" name="customer_id" id="cs-new-cust" value="' . (int) ($d['customerPrefill'] ?? 0) . '">') . '<div id="cs-new-list" class="pd-picks"></div>'
    . '<label class="pd-chk"><input type="checkbox" name="is_internal" value="1"> Staff request, no customer</label>'
    . $f('How did it come in?', '<select class="pd-in" name="channel">' . $opt($chan, 'phone') . '</select>')
    . $f('Subject', '<input class="pd-in" name="subject" maxlength="190" required>')
    . $f('Topic', '<select class="pd-in" name="category">' . $opt($d['categories'], '') . '</select>')
    . $f('Priority', '<select class="pd-in" name="priority">' . $opt($d['priorities'], 'normal') . '</select>')
    . $f('Team', '<select class="pd-in" name="team_id">' . $opt($teams, '0') . '</select>')
    . $f('Details, only staff see this', '<textarea class="pd-in" name="description" rows="3"></textarea>')
    . '<label class="pd-chk"><input type="checkbox" name="notify_customer" value="1"> Send the customer the ticket number</label><button type="submit" class="mx-btn">Create ticket</button></form>');
endif; ?>
