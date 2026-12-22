<?php
/**
 * M-Ticket: one support ticket on a phone. Same $d as the web page (views/sl/data/support.php sl_csTicketData).
 * Writes go to ajax/support/desk_ajax.php (update / send) through dataJs/sl/phone/cs_desk.js with the web
 * page's field names (status, priority, assignee_id, team_id, resolution_code, resolution_summary; mode, body, set_status).
 */
require_once CDP_ROOT . '/helpers/sl_mx.php';
include_once __DIR__ . '/_cs_more.php';
$slPhone['scripts'][] = 'dataJs/sl/cs_common.js';
$slPhone['scripts'][] = 'dataJs/sl/phone/cs_desk.js';
$t = $d['ticket'] ?? null;
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-ph-desk.css')) ?>">
<?php if (!$t): ?>
<?= sl_phoneTop('Ticket', '', ['back' => sl_route('CsInbox')], cs_more('')) ?>
<main class="mx-body"><?= sl_mxEmpty('ticket', 'Ticket not found', 'It may have been merged or deleted.', 'Back to the desk', sl_route('CsInbox')) ?></main>
<?php return; endif;
$sla = $d['sla'];
$clock = $sla['first'][0] !== '' && strpos($sla['first'][0], 'Met') !== 0 ? ['First reply', $sla['first']] : ['Resolve', $sla['resolve']];
$link = $d['links'][0]['ref'] ?? ($d['links'][0]['entity_ref'] ?? '');
$noDue = $clock[1][0] === '—';
$sub = implode(' · ', array_filter([$t['from'], $link, $t['resolved'] ? $t['statusLabel'] : ($noDue ? '' : $clock[0] . ' ' . lcfirst($clock[1][0]))]));
$rows = [['icon' => 'edit', 'label' => 'Change status, priority or owner', 'attrs' => 'data-sheet="pd-edit"']];
if ($d['customer']) $rows[] = ['icon' => 'user', 'label' => 'Customer profile', 'href' => sl_route('CsCustomer', ['id' => $d['customer']['id']])];
$rows[] = ['icon' => 'hourglass', 'label' => 'Reply with the time limit in view', 'href' => sl_route('CsTicket', ['id' => $t['id'], 'reply' => 1])];
if ($d['next']) $rows[] = ['icon' => 'right', 'label' => 'Next open ticket', 'href' => sl_route('CsTicket', ['id' => $d['next']])];
$more = na_more($rows);
$cicon = ['whatsapp' => 'message', 'email' => 'mail', 'phone' => 'phone', 'sms' => 'message', 'branch' => 'branch'][$t['channel']] ?? 'message';
$kv = fn($i, $l, $v) => '<div><span><i class="ic ic-sm i-' . $i . '" aria-hidden="true"></i>' . $l . '</span><b>' . h($v) . '</b></div>';
?>
<?= sl_phoneTop($t['ref'], '', ['back' => sl_route('CsInbox')], $more) ?>
<main class="mx-body" id="pd-tk" data-id="<?= (int) $t['id'] ?>" data-version="<?= (int) $t['version'] ?>" data-last="<?= (int) $t['lastId'] ?>">
<section class="mx-hero"><div class="mx-hk"><?= h($t['subject']) ?><span class="mx-tag"><?= h($t['statusLabel']) ?></span></div><b class="mx-hv"><?= h($t['prioLabel']) ?></b><small><?= h($sub) ?></small><?php if (!$noDue && !$t['resolved']): ?><div class="mx-prog" role="img" aria-label="Resolution time used <?= (int) $sla['resolvePct'] ?>%"><i style="width:<?= (int) $sla['resolvePct'] ?>%"></i></div><?php endif; ?></section>
<section class="mx-chat" aria-label="Conversation">
<?php foreach ($d['thread'] as $m): ?>
<?php if ($m['kind'] === 'sys'): ?><div class="mx-msg sys"><p><?= h($m['text']) ?></p></div>
<?php else: ?><div class="mx-msg <?= h($m['cls']) ?>"><p><?= h($m['body']) ?></p><small><?= $m['note'] ? 'Private note · ' : '' ?><?= h($m['who'] . ' · ' . $m['when']) ?></small><?php foreach ($m['files'] as $f): ?><small><a href="<?= h($f['href']) ?>" target="_blank" rel="noopener"><?= h($f['name']) ?></a></small><?php endforeach; ?></div>
<?php endif; ?>
<?php endforeach; ?>
<?php if (!$d['thread']): ?><div class="mx-msg sys"><p>No messages yet.</p></div><?php endif; ?>
</section>
<?php if ($t['summary'] !== ''): ?><div class="mx-ban info"><i class="ic ic-sm i-ai" aria-hidden="true"></i><span><b>Summary by <?= h($d['king']) ?>:</b> <?= h($t['summary']) ?></span></div><?php endif; ?>
<section class="mx-card mx-kv"><?= $kv('user', 'Assigned', $t['assignee']) . $kv('flag', 'Priority', $t['prioLabel']) . $kv($cicon, 'Channel', $t['channelLabel']) . $kv('tag', 'Tags', $d['tags'] ? implode(' · ', $d['tags']) : 'None') ?></section>
<div class="mx-btns"><a class="mx-btn" href="<?= h(sl_route('CsTicket', ['id' => $t['id'], 'reply' => 1])) ?>">Reply</a><?php if (!$t['resolved']): ?><button type="button" class="mx-btn sec" data-sheet="pd-resolve" aria-haspopup="dialog">Close ticket</button><?php else: ?><button type="button" class="mx-btn sec" data-pd-field="status" data-value="open">Reopen ticket</button><?php endif; ?></div>
<?= sl_mxSec('Reply') ?>
<section class="mx-card mx-list">
<button type="button" class="mx-row pd-rowb" data-sheet="pd-reply" aria-haspopup="dialog"><span class="mx-li"><i class="ic i-message" aria-hidden="true"></i></span><span class="mx-rm"><b>Reply or leave a note</b><small><?= h($t['resolved'] ? 'This ticket is ' . strtolower($t['statusLabel']) : ($noDue ? 'No time limit is set' : $clock[0] . ' · ' . lcfirst($clock[1][0]))) ?></small></span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></button>
<button type="button" class="mx-row pd-rowb" data-sheet="pd-edit" aria-haspopup="dialog"><span class="mx-li"><i class="ic i-edit" aria-hidden="true"></i></span><span class="mx-rm"><b>Status, priority and owner</b><small><?= h($t['statusLabel'] . ' · ' . $t['team']) ?></small></span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></button>
<?php if ($d['customer']): ?><?= sl_mxRow('folder', 'Support records', 'Calls, follow-ups and linked parcels', '', 'support_records.php?ticket=' . (int) $t['id']) ?><?php endif; ?>
</section>
</main>
<?php
$sel = function ($l, $name, $list, $cur) { $o = '<label class="pd-f"><small>' . $l . '</small><select class="pd-in" data-pd-field="' . $name . '">'; foreach ($list as $k => $v) $o .= '<option value="' . h($k) . '"' . ((string) $k === (string) $cur ? ' selected' : '') . '>' . h($v) . '</option>'; return $o . '</select></label>'; };
sl_phoneSheet('pd-reply', 'Reply or leave a note', '<div class="v2-shb"><label class="pd-f"><small>To ' . h($t['from']) . ' by ' . h($t['channelLabel']) . '</small><textarea class="pd-in" id="pd-body" maxlength="8000" placeholder="Write your reply"></textarea></label>'
    . (!empty($d['aiReady']) ? '<button type="button" class="mx-btn sec" data-pd-draft><i class="ic ic-sm i-ai" aria-hidden="true"></i>Let ' . h($d['king']) . ' write a draft</button>' : '')
    . '<label class="pd-f"><small>After sending</small><select class="pd-in" id="pd-after"><option value="">Keep the status</option><option value="pending_customer">Wait for the customer</option><option value="pending_internal">Wait for our team</option></select></label>'
    . '<button type="button" class="mx-btn" data-pd-send="reply">Send reply</button><button type="button" class="mx-btn sec" data-pd-send="note">Save as private note</button></div>');
$ag = ['0' => 'Nobody yet']; foreach ($d['agents'] as $a) $ag[(string) $a['id']] = $a['name'];
$tm = ['0' => 'No team']; foreach ($d['teams'] as $x) $tm[(string) $x['id']] = $x['name'];
sl_phoneSheet('pd-edit', 'Status, priority and owner', '<div class="v2-shb"><p class="pd-note">Each change is saved at once.</p>' . $sel('Status', 'status', $d['statuses'], $t['status']) . $sel('Priority', 'priority', $d['priorities'], $t['priority']) . $sel('Assigned to', 'assignee_id', $ag, $t['assignee_id']) . $sel('Team', 'team_id', $tm, $t['team_id']) . '</div>');
$rc = ''; foreach ($d['resolutionCodes'] as $k => $l) $rc .= '<option value="' . h($k) . '">' . h($l) . '</option>';
sl_phoneSheet('pd-resolve', 'Close ' . $t['ref'], '<form class="v2-shb" id="pd-resolve-form"><p class="pd-note">The customer can be asked for a rating later, unless the ticket opens again first.</p><label class="pd-f"><small>How was it solved?</small><select class="pd-in" name="resolution_code">' . $rc . '</select></label><label class="pd-f"><small>In a sentence</small><textarea class="pd-in" name="resolution_summary" rows="2" required>' . h($t['resolution']) . '</textarea></label><button type="submit" class="mx-btn">Close ticket</button></form>');
