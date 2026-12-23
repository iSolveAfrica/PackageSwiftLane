<?php
/**
 * T-Inbox: support tickets on a tablet: the list, the conversation with its reply box, the customer beside it.
 * $d = views/sl/data/support.php sl_csInboxData() (GET view, priority, q, team_id, tag, sort, page) and sel = ticket id (sl_csTicketData()).
 * Writes go to ajax/support/desk_ajax.php (update, send, upload, ai_draft, create) through dataJs/sl/tablet/care.js.
 */
require_once CDP_ROOT . '/views/sl/data/phone_desk.php';
require_once CDP_ROOT . '/views/sl/data/support_phone.php';
$slPhone['scripts'][] = 'dataJs/sl/cs_common.js'; // before care.js
include __DIR__ . '/_care.php';
$l = $d;
$n = [];
foreach ($l['ready'] ? cdp_csInboxCounts($l['uid']) : [] as $k => $v) $n[$k] = (int) $v;
$here = sl_route('CsInbox');
$prio = (string) ($l['filters']['priority'] ?? '');
$show = $prio === 'urgent' ? 'urgent' : $l['view'];
$chip = fn(string $k, string $t, $c) => '<a data-tb-swap href="' . h(sl_route('CsInbox', $k === 'urgent' ? ['priority' => 'urgent'] : ($k === 'all' ? [] : ['view' => $k]))) . '"' . ($show === $k ? ' class="on" aria-current="true"' : '') . '>' . h($t) . ($c !== '' ? '<em>' . h((string) $c) . '</em>' : '') . '</a>';
$chips = $chip('all', 'Open', $n['all'] ?? '') . $chip('mine', 'Mine', $n['mine'] ?? '') . $chip('urgent', 'Urgent', $l['ready'] ? sl_pdUrgentCount() : '') . $chip('overdue', 'Late', $n['overdue'] ?? '') . $chip('unassigned', 'Not taken', $n['unassigned'] ?? '');
$known = ['all', 'mine', 'urgent', 'overdue', 'unassigned', 'resolved', 'closed'];
if (!in_array($show, $known, true)) $chips .= $chip($show, cdp_csInboxViews($l['uid'])[$show][0] ?? ucfirst($show), $n[$show] ?? '');
$chips .= $chip('resolved', 'Solved', '') . $chip('closed', 'Closed', '');
$sel = (int) ($_GET['sel'] ?? 0) ?: (int) ($l['rows'][0]['id'] ?? 0);
$whose = ca_names($l['rows']);
$clocks = [];
if ($l['rows']) foreach (sl_rows('SELECT * FROM cdb_cs_tickets WHERE id IN (' . implode(',', array_map(fn($r) => (int) $r['id'], $l['rows'])) . ')') as $r) { $x = cdp_csSlaClock($r); $clocks[(int) $r->id] = sl_csLeft(ca_clock($x['first'], $x['resolve'])) + [2 => (string) $r->channel]; }

$more = [];
foreach (['queued' => ['hourglass', 'Waiting for a person'], 'ai' => ['ai', $l['king'] . ' is answering'], 'pending_customer' => ['clock', 'Waiting on the customer'], 'pending_internal' => ['users', 'Waiting on our team'], 'on_hold' => ['clock', 'On hold'], 'followed' => ['eye', 'Tickets you follow'], 'internal' => ['shield', 'Staff requests'], 'archived' => ['archive', 'Archived']] as $k => [$ic, $t])
    $more[] = ['icon' => $ic, 'label' => $t, 'sub' => isset($n[$k]) ? sl_num($n[$k]) . ' ticket' . ($n[$k] === 1 ? '' : 's') : '', 'href' => sl_route('CsInbox', ['view' => $k])];
foreach ($l['savedViews'] ?? [] as $v) $more[] = ['icon' => 'star', 'label' => $v['name'], 'sub' => 'Saved list', 'href' => $v['href']];
if (count($l['teamsSide'] ?? []) > 1) foreach ($l['teamsSide'] as $t) $more[] = ['icon' => 'users', 'label' => $t['name'], 'sub' => $t['n'] . ' open', 'href' => $t['href']];
foreach ($l['tags'] ?? [] as $t) $more[] = ['icon' => 'tag', 'label' => $t['tag'], 'sub' => $t['on'] ? 'Shown now' : 'Tag', 'href' => $t['href']];
sl_phoneSheet('lists', 'More lists', implode('', array_map('sl_phoneSheetRow', $more)));
$pages = [];
foreach ([['CsReports', 'chart', 'Service reports'], ['CsRules', 'filter', 'Ticket rules'], ['CsAI', 'ai', $l['king'] . ' for customers'], ['CsChannels', 'cog', 'Support settings']] as [$b, $ic, $t]) $pages[] = ['icon' => $ic, 'label' => $t, 'href' => sl_route($b)];
$pages[] = ['icon' => 'folder', 'label' => 'Support records', 'sub' => 'Calls and follow-ups', 'href' => 'support_records.php'];
$pages[] = ['icon' => 'bolt', 'label' => 'Support automations', 'href' => 'support_automations.php'];
$pages[] = ['icon' => 'ext', 'label' => 'Open the full page', 'sub' => 'The computer version', 'href' => sl_url(['view' => 'web', 'sel' => null])];
sl_phoneSheet('more', 'More', implode('', array_map('sl_phoneSheetRow', $pages)));

$sub = $l['ready'] ? implode(' · ', array_filter([sl_num($n['all'] ?? 0) . ' open', ($n['overdue'] ?? 0) ? sl_num($n['overdue']) . ' past their time' : ''])) : '';
$pc = ['u' => ['overdue', 'Urgent'], 'h' => ['pending', 'High'], 'm' => ['transit', 'Normal'], 'l' => ['plain', 'Low']];
$filtered = array_diff(array_keys(array_intersect_key($_GET, array_flip(['q', 'team_id', 'tag', 'status', 'category', 'channel', 'assignee_id']))), []);
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-ph-desk.css')) ?>">
<?= sl_tabletTop('Inbox', $sub, sl_tabletIcon('more', 'More', '', 'data-sheet="more" aria-haspopup="dialog"') . ($l['ready'] ? '<button type="button" class="tbtn pri" data-sheet="cs-new" aria-haspopup="dialog"><i class="ic i-plus" aria-hidden="true"></i>New ticket</button>' : '')) ?>
<main class="tc fit"><div class="sp3">
<section class="pn tl" aria-label="Tickets" data-tb-part="list"><div class="top"><div class="rowx" style="gap:8px"><div style="flex:1;min-width:0"><?= ca_search($here, 'Number, name or words', $l['q'], ['view', 'priority', 'team_id', 'tag', 'sort']) ?></div><?= sl_tabletIcon('filter', 'More lists', '', 'data-sheet="lists" aria-haspopup="dialog"') ?></div>
<nav class="chips" aria-label="Which tickets"><?= $chips ?></nav></div>
<div class="rows" data-tb-scroll="rows">
<?php foreach ($l['rows'] as $r): $on = $r['id'] === $sel; [$pcl, $pt] = $pc[$r['prioCls']]; [$left, $tone] = in_array($r['statusCls'], ['delivered'], true) || $show === 'closed' ? [str_replace(' ago', '', $r['ago']), ''] : ca_late($clocks[$r['id']] ?? $r['sla']); $cn = $r['customer'] === 'No account' ? ($whose[(int) $r['customer_id']] ?? 'No account') : $r['customer']; ?>
<a class="lr<?= $on ? ' on' : '' ?>"<?= $on ? ' aria-current="true"' : '' ?> href="<?= h(sl_url(['sel' => $r['id']])) ?>" data-tb-swap><span class="av" aria-hidden="true"><?= h($cn === 'No account' ? '?' : sl_initials($cn)) ?></span><span class="tx"><b><?= h($r['subject']) ?></b><small><?= h($cn . ' · ' . ca_channel($clocks[$r['id']][2] ?? '')) ?></small></span><span class="rt"><span class="sl-pill <?= $pcl ?>"><?= $pt ?></span><span<?= $tone !== '' ? ' class="' . $tone . '"' : '' ?>><?= h($left !== '' ? $left : str_replace(' ago', '', $r['ago'])) ?></span></span></a>
<?php endforeach; ?>
<?php if (!$l['ready']) echo ca_none('ticket', 'The support desk is not set up', 'Ask an administrator to switch it on');
elseif (!$l['rows']) echo ca_none('inbox', $l['q'] !== '' ? 'Nothing matches' : ($show === 'all' ? 'No open tickets' : 'No tickets here'), $l['q'] !== '' ? 'Try another word or number' : '', $show !== 'all' || $l['q'] !== '' ? '<a class="tbtn" data-tb-swap href="' . h($here) . '">Open tickets</a>' : ''); ?>
</div><?= sl_tabletPager((int) $l['count'], (int) $l['per'], (int) $l['page']) ?></section>
<?php
$d = $sel && $l['ready'] ? sl_csTicketData($user, $core, $sel) : ['ticket' => null];
$t = $d['ticket'];
if (!$t): ?>
<section class="pn clip" data-tb-part="detail"><?= ca_none('ticket', $sel ? 'Ticket not found' : 'No ticket chosen', $sel ? 'It may have been merged or deleted' : '') ?></section>
<section class="pn hid" data-tb-part="side"></section>
</div></main>
<?php else:
$sla = $d['sla'];
$c = $d['customer'];
$firstOpen = $sla['first'][0] !== '' && strpos($sla['first'][0], 'Met') !== 0;
[$due, $dueTone] = $t['resolved'] ? ['', ''] : ca_late($firstOpen ? $sla['first'] : $sla['resolve']);
$due = $due === '' ? $t['statusLabel'] : ($firstOpen ? 'First reply ' : 'Solve it ') . lcfirst($due);
$reach = sl_csReplyReach($d);
$name = $reach['can'] ? $reach['who'] : '';
$say = $t['resolved'] ? '' : $t['statusLabel'];
$opt = function (array $o, $now) { $h = ''; foreach ($o as $k => $v) $h .= '<option value="' . h((string) $k) . '"' . ((string) $k === (string) $now ? ' selected' : '') . '>' . h($v) . '</option>'; return $h; };
$ag = ['0' => 'Nobody yet']; foreach ($d['agents'] as $a) $ag[(string) $a['id']] = $a['name'];
if ($t['assignee_id'] && !isset($ag[$t['assignee_id']])) $ag[(string) $t['assignee_id']] = $t['assignee'];
$tm = ['0' => 'No team']; foreach ($d['teams'] as $x) $tm[(string) $x['id']] = $x['name'];
$rec = array_values(array_filter($c['records'] ?? [], fn($r) => ca_sees($r['type'], (int) $r['id'])))[0] ?? null; // never a parcel of another branch
$recPill = function ($s) { $s = strtolower((string) $s); return strpos($s, 'deliver') !== false && strpos($s, 'out') === false ? 'delivered' : (preg_match('/transit|flight|way|out for/', $s) ? 'transit' : (preg_match('/ready|pick/', $s) ? 'pending' : 'plain')); };
$tel = preg_replace('/[^\d+]/', '', (string) ($c['phone'] ?? ''));
?>
<section class="pn clip" aria-label="Conversation" data-tb-part="detail">
<div class="ca-h"><?= ca_up() ?><div class="ca-ht"><h2><?= h($t['subject']) ?></h2><small><span class="mono"><?= h($t['ref']) ?></span> · <?= h(['E-mail' => 'Email', 'chat' => 'Web chat'][$t['channelLabel']] ?? $t['channelLabel']) ?> · <span class="<?= $dueTone ?>"><?= h($due) ?></span></small></div>
<?php if (!$t['resolved']): ?><button type="button" class="tbtn" data-sheet="dlgclose" aria-haspopup="dialog"><i class="ic i-check" aria-hidden="true"></i>Close</button><?php else: ?><button type="button" class="tbtn" data-tk-set="status" data-value="open"><i class="ic i-refresh" aria-hidden="true"></i>Open again</button><?php endif; ?></div>
<?php if ($d['viewers']): $tp = array_values(array_filter($d['viewers'], fn($v) => $v['typing'])); $vs = array_map(fn($v) => explode(' ', trim($v['name'] ?: 'A colleague'))[0], $tp ?: array_values($d['viewers'])); $vn = count($vs) > 2 ? $vs[0] . ' and ' . (count($vs) - 1) . ' others' : implode(' and ', $vs); ?><div class="ca-strip"><i class="ic ic-sm i-users" aria-hidden="true"></i><?= h($vn . (count($vs) > 1 ? ($tp ? ' are writing an answer now' : ' have this ticket open too') : ($tp ? ' is writing an answer now' : ' has this ticket open too'))) ?></div><?php endif; ?>
<div class="msgs ca-ms" id="tk" data-id="<?= (int) $t['id'] ?>" data-version="<?= (int) $t['version'] ?>" data-last="<?= (int) $t['lastId'] ?>" tabindex="0" role="log" aria-label="Messages"><div class="ca-ml" data-tk-log>
<?php $day = ''; foreach ($d['thread'] as $m): if ($m['day'] !== $day): $day = $m['day']; ?><div class="ca-day"><span><?= h($day === date('D j M Y') ? 'Today' : preg_replace('/ ' . date('Y') . '$/', '', $day)) ?></span></div><?php endif; ?>
<?php if ($m['kind'] === 'sys'): ?><div class="ca-sys"><?= h($m['text']) ?> · <?= h($m['time']) ?></div>
<?php else: ?><div class="msg <?= $m['note'] ? 'nt' : h($m['cls']) ?>"><?php if ($m['note']): ?><i class="ic ic-sm i-lock" aria-hidden="true"></i><?php endif; ?><div><?= nl2br(h($m['body']), false) ?><?php foreach ($m['files'] as $f): ?><a class="ca-file" href="<?= h($f['href']) ?>" target="_blank" rel="noopener"><i class="ic ic-sm i-file" aria-hidden="true"></i><?= h($f['name']) ?></a><?php endforeach; ?><small><?= h($m['time'] . ($m['cls'] === '' ? '' : ', ' . $m['who']) . ($m['note'] ? ', team only' : '')) ?></small></div></div><?php endif; ?>
<?php endforeach; ?>
<?php if (!$d['thread']): ?><div class="ca-sys">No messages yet</div><?php endif; ?>
</div></div>
<form class="ca-c<?= $reach['can'] ? '' : ' note' ?>" data-tk-form autocomplete="off"><div class="rowx" style="gap:8px"><?php if ($reach['can']): ?><div class="ca-t" role="group" aria-label="Write as"><button type="button" class="on" aria-pressed="true" data-tk-mode="reply">Reply</button><button type="button" aria-pressed="false" data-tk-mode="note">Team note</button></div><?php else: ?><b style="font-weight:600">Team note</b><?php endif; ?>
<span class="push rowx" style="gap:8px"><?php if ($d['aiReady'] && $reach['can']): ?><button type="button" class="tbtn" style="padding:0 14px" data-tk-draft><i class="ic i-ai" aria-hidden="true"></i>Draft</button><?php endif; ?><?php if ($d['canned']) echo sl_tabletIcon('book', 'Ready replies', '', 'data-sheet="canned" aria-haspopup="dialog"'); ?></span></div>
<textarea name="body" maxlength="8000" aria-label="<?= h($name !== '' ? 'Write to ' . $name : 'Write a note for the team') ?>" placeholder="<?= h($name !== '' ? 'Write to ' . $name : 'Only the team reads this') ?>" data-ph-note="Only the team reads this"></textarea><div class="ca-files" data-tk-files hidden></div>
<div class="rowx"><small class="ca-to" data-note="Only the team reads this"><?= h($reach['text']) ?></small><label class="mx-ib ca-up" title="Add a file"><i class="ic i-paperclip" aria-hidden="true"></i><input type="file" aria-label="Add a file" data-tk-file></label><button type="submit" class="tbtn <?= $reach['can'] ? 'red' : 'pri' ?>"><i class="ic i-send" aria-hidden="true"></i><span><?= $reach['can'] ? 'Send' : 'Save note' ?></span></button></div></form></section>
<section class="pn scr" aria-label="Customer and ticket" data-tb-part="side"><div class="ph in"><h2><?= $c ? 'Customer' : 'Ticket' ?></h2><?php if ($c): ?><a class="lk" href="<?= h(sl_route('CsCustomer', ['id' => $c['id']])) ?>" data-tb-pane>Open</a><?php endif; ?></div><div class="ca-sd">
<?php if ($c): ?><div class="rowx"><span class="av" aria-hidden="true"><?= h(sl_initials($c['name'])) ?></span><span class="tx"><b><?= h($c['name']) ?></b><small><?= h($c['locker'] !== '' ? $c['locker'] : $c['email']) ?></small></span><?= $tel !== '' ? sl_tabletIcon('phone', 'Call ' . $c['name'], 'tel:' . $tel) . sl_tabletIcon('whatsapp', 'WhatsApp', 'https://wa.me/' . ltrim($tel, '+'), 'target="_blank" rel="noopener"') : '' ?></div><?php endif; ?>
<?php if ($rec): $see = ca_open($rec['url']) !== ''; ?><<?= $see ? 'a href="' . h($rec['url']) . '" data-tb-pane' : 'div' ?> class="ca-rec"><span class="tx"><b class="mono"><?= h($rec['ref']) ?></b><small><?= h($rec['label'] . ', ' . sl_date($rec['date'], 'j M')) ?></small></span><span class="sl-pill <?= $recPill($rec['status']) ?>"><?= h(ucfirst($rec['status'])) ?></span></<?= $see ? 'a' : 'div' ?>><?php endif; ?>
<div class="ca-f"><label class="fld">Given to<select data-tk-field="assignee_id"><?= $opt($ag, $t['assignee_id']) ?></select></label><label class="fld">Priority<select data-tk-field="priority"><?= $opt($d['priorities'], $t['priority']) ?></select></label>
<label class="fld">Status<select data-tk-field="status"><?= $opt($d['statuses'], $t['status']) ?></select></label><label class="fld">Team<select data-tk-field="team_id"><?= $opt($tm, $t['team_id']) ?></select></label></div>
<?= ca_kv([['Parcels', $c ? sl_num(($c['totals']['shipments'] ?? 0) + ($c['totals']['packages'] ?? 0)) : ''], ['Not paid', $c && cdp_financeEnabled() && !empty($c['money_visible']) ? ($c['unpaid_count'] ? sl_num($c['unpaid_count']) . ' parcel' . ($c['unpaid_count'] === 1 ? '' : 's') : 'Nothing') : '', $c && $c['unpaid_count'] ? 'wn' : ''], ['About', $t['categoryLabel']], ['Tags', implode(', ', $d['tags'])]]) ?>
<?php if ($t['summary'] !== ''): ?><div class="note info" style="align-items:flex-start"><i class="ic i-ai" aria-hidden="true"></i><span><?= h($t['summary']) ?></span></div><?php endif; ?>
<?php if (!empty($c['tickets'])): ?><div class="only-ls"><div class="ph"><h2>Before this</h2></div><?php foreach (array_slice($c['tickets'], 0, 4) as $x): ?><a class="lr" data-tb-swap href="<?= h(sl_url(['sel' => $x['id']])) ?>"><span class="gi plain"><i class="ic i-ticket" aria-hidden="true"></i></span><span class="tx"><b><?= h($x['subject']) ?></b><small><?= h(sl_date($x['created_at'], 'j M') . ', ' . strtolower(sl_csPhonePill($x['status'])[1])) ?></small></span></a><?php endforeach; ?></div><?php endif; ?>
<a class="tbtn wide" style="margin-top:auto" href="support_records.php?ticket=<?= (int) $t['id'] ?>" data-tb-pane><i class="ic i-phone" aria-hidden="true"></i>Calls and follow-ups</a></div></section>
</div></main>
<?php
$rc = ''; foreach ($d['resolutionCodes'] as $k => $v) $rc .= '<option value="' . h($k) . '">' . h($v) . '</option>';
sl_phoneSheet('dlgclose', 'Close ' . $t['ref'], '<form class="v2-shb" data-tk-close><label class="fld">How was it solved?<select name="resolution_code">' . $rc . '</select></label><label class="fld">In a sentence<textarea name="resolution_summary" rows="2" required>' . h($t['resolution']) . '</textarea></label><div class="rowx"><button type="button" class="tbtn" style="flex:1" data-sheet-close>Cancel</button><button type="submit" class="tbtn pri" style="flex:1">Close ticket</button></div></form>');
if ($d['canned']) {
    $cn = '';
    foreach ($d['canned'] as $x) $cn .= '<button type="button" class="mx-row ca-can" data-tk-canned="' . h($x['body']) . '" data-sheet-close><span class="mx-li"><i class="ic i-reply" aria-hidden="true"></i></span><span class="mx-rm"><b>' . h($x['title']) . '</b><small>' . h($x['body']) . '</small></span></button>';
    sl_phoneSheet('canned', 'Ready replies', $cn . sl_phoneSheetRow(['icon' => 'book', 'label' => 'Playbooks', 'href' => sl_route('CsPlaybook')]));
}
endif;
if ($l['ready']) { $d = $l; $csNewTo = $here . (strpos($here, '?') ? '&' : '?') . 'sel={id}'; include CDP_ROOT . '/views/sl/phone/_cs_new.php'; }
