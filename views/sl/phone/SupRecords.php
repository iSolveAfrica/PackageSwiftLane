<?php
/**
 * M-SupRecords: calls, follow-ups, linked parcels. $d['r'] = views/sl/data/support_phone.php sl_csRecordsData(), null when
 * the ticket or customer does not exist. Writes: ajax/support/desk_ajax.php create (channel phone), task, task_done.
 */
include_once __DIR__ . '/_cs_more.php';
// lit tab: the support desk's own tab where the bar has one
$slT = array_column(sl_phoneTabs(sl_phoneTabSetFor()), 0);
$slPhone['tab'] = in_array('Desk', $slT, true) ? 'Desk' : (array_intersect(['Inbox', 'WhatsApp', 'Operations'], $slT) ? 'Inbox' : 'Menu');
$slPhone['scripts'][] = 'dataJs/sl/cs_common.js';
$slPhone['scripts'][] = 'dataJs/sl/phone/sup_records.js';
$r = $d['r'];
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-o.css')) ?>">
<?php if (!$r): ?>
<?= sl_phoneTop('Support records', '', ['back' => sl_route('CsInbox')], cs_more('SupRecords')) ?>
<main class="mx-body"><?= sl_phoneState('folder', 'Nothing here', 'This ticket or customer does not exist.', [['All records', 'support_records.php']]) ?></main>
<?php return; endif;
$one = $r['customerId'] || $r['ticketId'];
$rows = [];
if ($one) $rows[] = ['icon' => 'folder', 'label' => 'Records of everybody', 'href' => 'support_records.php'];
if ($r['customerId']) $rows[] = ['icon' => 'user', 'label' => 'Customer profile', 'href' => sl_route('CsCustomer', ['id' => $r['customerId']])];
$list = function (array $items, string $icon, string $href) {
    $o = '<section class="mx-card mx-list o-wrap">';
    foreach ($items as $x) $o .= sl_mxRow($icon, $x['who'] ?? $x['title'], $x['sub'], '<span class="sl-pill ' . h($x['pill'][0]) . '">' . h($x['pill'][1]) . '</span>', $href . $x['id']);
    return $o . '</section>';
};
// Parcels of another branch cannot be opened by people who work for one branch: no dead link
require_once CDP_ROOT . '/views/sl/data/ops_common.php';
$near = [];
foreach (cdp_csEntityTypes() as $ty => $e) {
    $ids = [];
    foreach (array_keys($r['parcels']) as $k) if (preg_match('/^' . $ty . '(\d+)$/', (string) $k, $m)) $ids[] = (int) $m[1];
    if ($ids) foreach (sl_rows("SELECT a.{$e['id']} AS id FROM {$e['table']} a WHERE a.{$e['id']} IN (" . implode(',', $ids) . ')' . sl_opsScope('a', $e['owner'])) as $x) $near[$ty . (int) $x->id] = true;
}
$tk = sl_route('CsTicket') . (strpos(sl_route('CsTicket'), '?') ? '&' : '?') . 'id=';
$tabs = ['call' => 'Calls', 'fol' => 'Follow-ups'] + ($one ? ['par' => 'Parcels', 'oth' => 'Tickets'] : []);
$on = $r['calls'] || !$r['tasks'] ? 'call' : 'fol';
$canTask = $r['ticketId'] || $r['open'];
?>
<?= sl_phoneTop('Support records', $r['title'], ['back' => $r['back']], cs_more('SupRecords', $rows)) ?>
<main class="mx-body">
<?php if (!$r['ready']): ?><?= sl_phoneState('folder', 'Support is not set up', 'Ask an administrator to switch on the support desk.') ?></main><?php return; endif; ?>
<div class="mx-seg" role="tablist" aria-label="Kind of record" data-v2-tabs><?php foreach ($tabs as $k => $l): ?><button type="button" role="tab" id="sr-t-<?= $k ?>" class="<?= $k === $on ? 'on' : '' ?>" aria-selected="<?= $k === $on ? 'true' : 'false' ?>" aria-controls="sr-<?= $k ?>"><?= $l ?></button><?php endforeach; ?></div>
<div class="v2-rest" role="tabpanel" id="sr-call" aria-labelledby="sr-t-call"<?= $on === 'call' ? '' : ' hidden' ?>><?= $r['calls'] ? $list($r['calls'], 'phone', $tk) : sl_mxEmpty('phone', 'No calls written down', 'Add one after a call, so the team knows what was said.') ?></div>
<div class="v2-rest" role="tabpanel" id="sr-fol" aria-labelledby="sr-t-fol"<?= $on === 'fol' ? '' : ' hidden' ?>>
<?php if ($r['tasks']): ?><section class="mx-card mx-list o-wrap"><?php foreach ($r['tasks'] as $x): ?><button type="button" class="mx-row o-row-btn" data-sheet="sr-task" aria-haspopup="dialog" data-task="<?= (int) $x['id'] ?>" data-done="<?= $x['done'] ? 1 : 0 ?>" data-title="<?= h($x['title']) ?>" data-sub="<?= h($x['sub']) ?>" data-href="<?= $x['ticket'] ? h($tk . $x['ticket']) : '' ?>"><span class="mx-li"><i class="ic i-calendar" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($x['title']) ?></b><small><?= h($x['sub']) ?></small></span><span class="mx-rr"><?php if ($x['pill']): ?><span class="sl-pill <?= h($x['pill'][0]) ?>"><?= h($x['pill'][1]) ?></span><?php endif; ?></span></button><?php endforeach; ?></section>
<p class="mx-note">Finished follow-ups stay here for 7 days.</p>
<?php else: ?><?= sl_mxEmpty('calendar', 'No follow-ups', 'Add one so nobody forgets to call back or send something.') ?><?php endif; ?></div>
<?php if ($one): ?>
<div class="v2-rest" role="tabpanel" id="sr-par" aria-labelledby="sr-t-par" hidden><?php if ($r['parcels']): ?><section class="mx-card mx-list o-wrap"><?php foreach ($r['parcels'] as $k => $p) echo sl_mxRow('box', $p['ref'], ucfirst(trim($p['sub'], ' ·')) . (isset($near[$k]) ? '' : ' · another branch'), $p['linked'] ? '<span class="sl-pill onway">On this ticket</span>' : '', isset($near[$k]) ? $p['url'] : ''); ?></section><?php else: ?><?= sl_mxEmpty('box', 'No parcels', 'This customer has no parcels yet.') ?><?php endif; ?></div>
<div class="v2-rest" role="tabpanel" id="sr-oth" aria-labelledby="sr-t-oth" hidden><?= $r['others'] ? $list($r['others'], 'ticket', $tk) : sl_mxEmpty('ticket', 'No other tickets', 'Everything this customer asked is on this ticket or under Calls.') ?></div>
<?php endif; ?>
<div class="mx-btns"><button type="button" class="mx-btn" data-sheet="sr-add" aria-haspopup="dialog"><i class="ic ic-sm i-plus" aria-hidden="true"></i>Add a record</button></div>
</main>
<?php
$who = $r['customerId'] ? '<input type="hidden" name="customer_id" value="' . (int) $r['customerId'] . '"><p class="mx-note">For ' . h($r['who']) . '.</p>'
    : '<input type="hidden" name="customer_id" value=""><label class="mx-f"><small>Who called? Type a name, phone or mailbox</small><input class="mx-in" type="search" name="contact_name" data-sr-cust autocomplete="off" maxlength="120" required value="' . h($r['who']) . '"></label><div class="mx-card mx-list" data-sr-found hidden></div>';
$agents = '';
foreach ($r['agents'] as $a) $agents .= '<option value="' . (int) $a['id'] . '"' . ((int) $a['id'] === $r['uid'] ? ' selected' : '') . '>' . h($a['name']) . '</option>';
$pick = '';
if (!$r['ticketId']) { foreach ($r['open'] as $id => $l) $pick .= '<option value="' . (int) $id . '">' . h($l) . '</option>'; }
sl_phoneSheet('sr-add', 'Add a record', '<div class="v2-shb"><div class="mx-seg" role="tablist" aria-label="Kind of record" data-v2-tabs><button type="button" role="tab" class="on" aria-selected="true" aria-controls="sr-f1">Follow-up</button><button type="button" role="tab" aria-selected="false" aria-controls="sr-f2">Phone call</button></div>'
    . ($canTask ? '<form class="v2-rest" id="sr-f1" data-sr-form="task">' . ($r['ticketId'] ? '<input type="hidden" name="id" value="' . (int) $r['ticketId'] . '">' : '<label class="mx-f"><small>About which ticket</small><select class="mx-in mx-inp" name="id" required>' . $pick . '</select></label>')
        . '<label class="mx-f"><small>What has to be done</small><input class="mx-in" name="title" maxlength="255" required placeholder="Send the invoice copy"></label><label class="mx-f"><small>When</small><input class="mx-in" type="datetime-local" name="due_at" min="' . h(date('Y-m-d\T00:00')) . '"></label>'
        . ($agents !== '' ? '<label class="mx-f"><small>Who does it</small><select class="mx-in mx-inp" name="assignee_id">' . $agents . '</select></label>' : '') . '<button type="submit" class="mx-btn">Save follow-up</button></form>'
        : '<div id="sr-f1"><p class="mx-note">A follow-up belongs to an open ticket, and there is none. Write down the phone call instead; it opens one.</p></div>')
    . '<form class="v2-rest" id="sr-f2" data-sr-form="create" hidden><input type="hidden" name="channel" value="phone">' . $who
    . '<label class="mx-f"><small>What was it about</small><input class="mx-in" name="subject" maxlength="190" required></label><label class="mx-f"><small>What was said</small><textarea class="mx-in o-ta" name="description" maxlength="8000" rows="3"></textarea></label><p class="mx-note">Saved as a ticket only the team sees. The customer gets no message.</p><button type="submit" class="mx-btn">Save call</button></form></div>');
sl_phoneSheet('sr-task', 'Follow-up', '<div class="v2-shb"><b data-sr-title></b><p class="mx-note" data-sr-sub></p><button type="button" class="mx-btn" data-sr-done>Mark as done</button><a class="mx-btn sec" data-sr-open href="' . h(sl_route('CsInbox')) . '">Open the ticket</a></div>');
