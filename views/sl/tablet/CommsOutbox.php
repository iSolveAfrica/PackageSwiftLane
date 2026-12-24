<?php
/**
 * T-Outbox (comms_outbox.php): every message and what happened to it, one beside the list.
 * $d = views/sl/data/comms_outbox.php sl_commsOutboxData() (GET status, channel, origin, source, campaign, customer, from, to, range, q, page); ?open=ref is
 * the open message (cdp_commOutboxDetail). Retry, cancel, send again and explain post to ajax/comms/outbox_ajax.php.
 */
include __DIR__ . '/_care.php';
include __DIR__ . '/_care_msg.php';
$f = $d['f'];
$st = $d['stats'];
$aj = $d['ajax'];
$money = fn($v) => trim((string) ($st['currency'] ?? '') . ' ' . number_format((float) $v, 2));
$rows = $d['rows'];
$ref = $d['open'] !== '' ? $d['open'] : (string) ($rows[0]['ref'] ?? '');
$m = null; $x = null;
if ($d['ready'] && preg_match('/^(log|queue|cs|dlv|in)-(\d+)$/', $ref, $m)) try { $x = cdp_commOutboxDetail($m[1], (int) $m[2]); } catch (Throwable $e) { $x = null; }
$names = ['whatsapp' => 'WhatsApp', 'sms' => 'SMS', 'email' => 'Email', 'inapp' => 'App', 'push' => 'App'];
$ch = fn($r) => $names[$r['channel']] ?? ($r['channel_label'] === "Customer's channels" ? 'Their choice' : $r['channel_label']);
$when = fn($r) => str_replace(' ago', '', (string) $r['ago']);
$range = $d['defaultRange'] ? 'Last 30 days' : ($f['from'] || $f['to'] ? trim(($f['from'] ? sl_date($f['from'], 'j M') : '') . ' to ' . ($f['to'] ? sl_date($f['to'], 'j M') : 'today')) : 'Every date');
$done = (int) $st['sent'] + (int) $st['failed'];
$u = fn($s) => sl_url(['status' => $s, 'page' => null, 'open' => null]);
$tiles = [['send', 'Messages', sl_num((int) $st['total']), 'href' => $u(null)], ['check', 'Delivered', $done ? round(100 * $st['sent'] / $done, 1) . '%' : 'No sends', 'href' => $u('sent')], ['alert', 'Failed', sl_num((int) $st['failed']), 'href' => $u('failed')], ['clock', 'Waiting', sl_num((int) $st['waiting']), 'href' => $u('waiting')], ];
$fin = $d['canCosts'] && cdp_financeEnabled();
if ($fin) $tiles[] = ['dollar', 'Cost', $money($st['cost']), 'href' => $d['costsUrl']];
$segs = [['', 'All', $f['status'] === '' ? sl_num((int) $d['total']) : ''], ['sent', 'Sent', ''], ['failed', 'Failed', (int) $st['failed']], ['waiting', 'Waiting', (int) $st['waiting']], ['skipped', 'Not sent', ''], ['received', 'Received', ''], ['cancelled', 'Cancelled', '']];
$sel = '';
foreach (['' => 'All channels'] + $d['channels'] as $k => $l) $sel .= '<option value="' . h(sl_url(['channel' => $k === '' ? null : $k, 'page' => null, 'open' => null])) . '"' . ((string) $f['channel'] === (string) $k ? ' selected' : '') . '>' . h($names[$k] ?? $l) . '</option>';
$opt = function (string $name, string $label, array $list, string $all) use ($f): string {
    $o = '<label class="fld">' . h($label) . '<select name="' . $name . '"><option value="">' . h($all) . '</option>';
    foreach ($list as $k => $l) $o .= '<option value="' . h((string) $k) . '"' . ((string) ($f[$name] ?? '') === (string) $k ? ' selected' : '') . '>' . h(is_array($l) ? ($l['label'] ?? $k) : (string) $l) . '</option>';
    return $o . '</select></label>';
};
$active = count(array_filter([$f['origin'], $f['source'], $f['campaign'], $f['customer'], $d['defaultRange'] ? '' : ($f['from'] . $f['to'] . ($d['anyRange'] ? 'any' : ''))]));
sl_phoneSheet('filter', 'Filter', '<form class="v2-shb" method="get" action="' . h(sl_route('CommsOutbox')) . '">' . ca_keep(['status', 'q', 'customer', 'channel'])
    . $opt('origin', 'Where it came from', $d['origins'], 'Anywhere') . $opt('source', 'Sent because of', $d['sources'], 'Anything') . ($d['campaigns'] ? $opt('campaign', 'Campaign', $d['campaigns'], 'Any campaign') : '')
    . '<div class="ca-f"><label class="fld">From<input type="date" name="from" value="' . h($f['from']) . '"></label><label class="fld">To<input type="date" name="to" value="' . h($f['to']) . '"></label></div>'
    . '<button type="submit" class="tbtn pri wide">Show messages</button><a class="tbtn wide" href="' . h(sl_url(['range' => 'any', 'from' => null, 'to' => null, 'page' => null, 'open' => null])) . '">Every date</a><a class="tbtn wide" href="' . h(sl_route('CommsOutbox')) . '">Clear the filter</a></form>');
ca_msgMore('CommsOutbox');
$name = fn($r) => $r['name'] !== '' ? $r['name'] : $r['to'];
$pill = fn($r) => '<span class="sl-pill ' . h($r['cls']) . '">' . h($r['cls'] === 'overdue' ? 'Late' : $r['status_label']) . '</span>';
$stuck = $d['ready'] && (int) $st['waiting'] > 0 ? count(array_filter(cdp_commOutboxFeed(cdp_commOutboxFilters(['status' => 'waiting']), 1, 500)['rows'], fn($r) => $r['overdue'])) : 0; // past their time and not sent
$check = $stuck && (int) ($_SESSION['userlevel'] ?? 0) === 9 && sl_phoneMayOpen(sl_route('DevInfrastructure'));
?>
<?= sl_tabletTop('Outbox', $range . ($d['customerName'] !== '' ? ' · ' . $d['customerName'] : ''), sl_tabletIcon('more', 'More', '', 'data-sheet="more" aria-haspopup="dialog"') . ($fin ? '<a class="tbtn" href="' . h($d['costsUrl']) . '"><i class="ic i-dollar" aria-hidden="true"></i>Costs</a>' : '') . ($d['ready'] && !empty($d['exportUrl']) && cdp_canExportData() ? '<a class="tbtn" href="' . h($d['exportUrl']) . '" download><i class="ic i-download" aria-hidden="true"></i>Export</a>' : '')) ?>
<main class="tc fit"><?= sl_tabletTiles($tiles, true) ?>
<?php if ($stuck): ?><div class="note bad" role="status" style="flex:none"><i class="ic i-alert" aria-hidden="true"></i><b style="flex:1"><?= $stuck === 1 ? '1 message is' : sl_num($stuck) . ($stuck === 500 ? ' or more' : '') . ' messages are' ?> stuck</b><a class="tbtn" href="<?= h($check ? sl_route('DevInfrastructure') : sl_route('InternalChat')) ?>"><?= $check ? 'Check sending' : 'Tell an administrator' ?></a></div><?php endif; ?>
<div class="sp2 ca-ms2"><section class="pn tl" data-tb-part="list" aria-label="Messages"><div class="top"><div class="rowx" style="gap:8px"><div style="flex:1;min-width:0"><?= ca_search(sl_route('CommsOutbox'), 'Name, number, tracking or text', $f['q'], ['status', 'channel', 'origin', 'source', 'campaign', 'customer', 'from', 'to', 'range']) ?></div><select class="ca-sel" data-tb-goto aria-label="Channel"><?= $sel ?></select><?= sl_tabletIcon('filter', 'Filter', '', 'data-sheet="filter" aria-haspopup="dialog"', $active) ?></div><?= ca_chips($segs, 'status', (string) $f['status'], 'Status', ['open']) ?></div>
<div class="rows" data-tb-scroll="rows"><?php if ($rows): ?><table class="tbl ca-tb"><thead><tr><th>Message</th><th>Channel</th><th>Status</th><th class="n">Time</th></tr></thead><tbody>
<?php foreach ($rows as $r): $on = $r['ref'] === $ref; ?><tr<?= $on ? ' class="on"' : '' ?>><td><a data-tb-swap href="<?= h(sl_url(['open' => $r['ref']])) ?>"<?= $on ? ' aria-current="true"' : '' ?>><b><?= h($name($r)) ?></b><small><?= h(($r['subject'] !== '' ? $r['subject'] . '. ' : '') . ($r['excerpt'] !== '' ? $r['excerpt'] : 'No text')) ?></small></a></td><td><?= h($ch($r)) ?></td><td><?= $pill($r) ?></td><td class="n"><?= h($when($r)) ?></td></tr><?php endforeach; ?>
</tbody></table><?php else: echo ca_none('send', !empty($d['error']) ? 'The outbox could not be read' : ($d['filtered'] ? 'Nothing matches' : 'No messages in this time'), '', '<a class="tbtn" data-tb-swap href="' . h($d['filtered'] ? sl_route('CommsOutbox') : sl_url(['range' => 'any', 'page' => null, 'open' => null])) . '">' . ($d['filtered'] ? 'Clear the filter' : 'Every date') . '</a>'); endif; ?></div><?= sl_tabletPager((int) min($d['total'], $d['maxPage'] * $d['per']), (int) $d['per'], (int) $d['page']) ?></section>
<section class="pn clip" data-tb-part="detail" aria-label="Message">
<?php if (!$x): echo ca_none('send', $ref !== '' ? 'Message not found' : 'No message chosen'); else:
$bad = in_array($x['status'], ['failed', 'skipped'], true); $tries = $x['attempt_list'] ?? []; $n = (int) max(1, $x['attempts']); $in = $x['k'] === 'in';
$steps = [['ok', $in ? 'Received' : 'Made', $x['what'] ?: ($x['kind_label'] ?? ''), $x['queued_at'] ?? ($tries ? '' : $x['when'])]];
foreach (array_slice($tries, -4) as $i => $a) $steps[] = [in_array($a['status'] ?? '', ['failed', 'skipped'], true) ? 'no' : 'ok', ($a['status_label'] ?? ucfirst((string) ($a['status'] ?? 'Tried'))), mb_strimwidth((string) ($a['detail'] ?? $a['provider'] ?? ''), 0, 120, '…'), $a['when'] ?? ''];
if ($x['status'] === 'scheduled' && !empty($x['send_after_label'])) $steps[] = ['', 'Goes out', '', $x['send_after_label']];
$post = fn($a, $r, $more = '') => 'data-ca-post="' . h($aj) . '" data-p-action="' . $a . '" data-p-ref="' . h($r) . '"' . $more; ?>
<div class="ca-h" style="border:0;padding-bottom:6px"><?= ca_up() ?><div class="ca-ht"><h2><?= h($name($x)) ?></h2><small><?= h($ch($x) . ($x['to'] !== $name($x) ? ' · ' . $x['to'] : '')) ?></small></div><?= $pill($x) ?></div>
<div class="ca-sd scr ca-two2"><div class="col" style="gap:12px"><div class="say ca-bub"><div class="msg"><?php if ($x['subject'] !== ''): ?><b style="display:block;margin-bottom:6px"><?= h($x['subject']) ?></b><?php endif; ?><?= !empty($x['is_html']) ? h(mb_strimwidth(trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags(str_replace('<', ' <', (string) $x['body'])), ENT_QUOTES))), 0, 600, '…')) : nl2br(h(mb_substr((string) $x['body'], 0, 1500) ?: 'No text')) ?></div></div>
<?php if ($bad && $x['detail'] !== ''): ?><div class="note bad" style="align-items:flex-start"><i class="ic i-alert" aria-hidden="true"></i><span style="overflow-wrap:anywhere"><?= h(mb_strimwidth($x['detail'], 0, 220, '…') . ($n > 1 ? ', ' . $n . ' attempts' : '')) ?></span></div><?php endif; ?>
<?php if ($bad && !empty($x['can_explain']) && $d['canAct'] && !empty($d['ai']['ok'])): ?><div class="note info" data-ob-out hidden></div><button type="button" class="tbtn wide" data-ob-why data-p-ref="<?= h($x['ref']) ?>"><i class="ic i-ai" aria-hidden="true"></i>Why did it fail?</button><?php endif; ?></div>
<div class="col" style="gap:14px"><div class="stp"><?php foreach ($steps as [$c, $t, $s, $w]): ?><div<?= $c === 'no' ? ' class="no"' : ($c === 'ok' ? ' class="ok"' : '') ?>><i><i class="ic ic-sm i-<?= $c === 'no' ? 'x' : ($c === 'ok' ? 'check' : 'clock') ?>" aria-hidden="true"></i></i><span><b><?= h($t) ?></b><small><?= h($s) ?></small></span><small><?= h(ca_when($w)) ?></small></div><?php endforeach; ?></div>
<?= ca_kv([['Sent because of', $x['what']], ['For', (string) ($x['record'] ?? '')], ['Sent through', (string) ($x['provider'] ?? '')], ['Cost', $fin && $x['cost'] !== null ? $money($x['cost']) : ''], ['Sent by', (string) ($x['sent_by'] ?? '')], ['When', ca_when($x['when'])]]) ?></div></div>
<?php $acts = '';
if ($d['canAct']) {
    if ((int) $x['uid'] > 0) $acts .= '<a class="tbtn" href="' . h($d['historyUrl']) . '?user=' . (int) $x['uid'] . '" data-tb-pane><i class="ic i-user" aria-hidden="true"></i>Customer</a>';
    if (!empty($x['can_cancel'])) $acts .= '<button type="button" class="tbtn bad" ' . $post('cancel', $x['ref'], ' data-sl-yes="Cancel the message" data-sl-confirm="Cancel this message? It will not be sent."') . '>Cancel</button>';
    if (!empty($x['can_retry'])) $acts .= '<button type="button" class="tbtn pri" ' . $post('retry', !empty($x['parent_ref']) ? $x['parent_ref'] : $x['ref'], ' data-p-confirm="1"') . '><i class="ic i-refresh" aria-hidden="true"></i>Try again now</button>';
    if (!empty($x['can_resend'])) $acts .= '<button type="button" class="tbtn pri" ' . $post('resend', $x['ref'], ' data-sl-soft data-sl-yes="Send again" data-sl-confirm="Send this message again? It goes to the same address."') . '><i class="ic i-refresh" aria-hidden="true"></i>Send again</button>';
    elseif (empty($x['can_retry']) && $d['canSend'] && (int) $x['uid'] > 0) $acts .= '<a class="tbtn" href="' . h($d['sendUrl']) . '?ids=' . (int) $x['uid'] . '"><i class="ic i-edit" aria-hidden="true"></i>Write to them</a>';
}
if ($acts !== ''): ?><div class="ca-ft"><?= $acts ?></div><?php endif; endif; ?></section></div></main>
