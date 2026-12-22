<?php
/**
 * M-CommsOutbox: Notifications & Messages > Outbox on a phone (comms_outbox.php). Same $d as the web view
 * (views/sl/data/comms_outbox.php: rows of the feed, stats, filters f, page). Segments are the web page's status
 * filter (?status=), the search its ?q. A row opens its details on this page (?open=ref) through
 * cdp_commOutboxDetail(); Retry, Cancel, Send again and Explain post to ajax/comms/outbox_ajax.php.
 */
require_once CDP_ROOT . '/helpers/sl_mx.php';
$slPhone['tab'] = 'Menu';
include_once __DIR__ . '/_na_more.php';
$slPhone['scripts'][] = 'dataJs/sl/phone/na.js';
$f = $d['f'];
$st = $d['stats'];
$cur = (string) ($st['currency'] ?? '');
$money = fn($v) => trim($cur . ' ' . number_format((float) $v, 2));
$ajax = $d['ajax'];
$chIcon = ['whatsapp' => 'i-wa', 'sms' => 'i-sms', 'email' => 'i-mail', 'inapp' => 'i-bell'];
$segs = ['' => 'Everything', 'sent' => 'Sent', 'failed' => 'Failed', 'skipped' => 'Not sent', 'waiting' => 'Waiting', 'cancelled' => 'Cancelled', 'received' => 'Received'];
$segN = ['failed' => (int) $st['failed'], 'waiting' => (int) $st['waiting']];
$detail = null;
if ($d['open'] !== '' && $d['ready'] && preg_match('/^(log|queue|cs|dlv|in)-(\d+)$/', $d['open'], $m)) {
    try { $detail = cdp_commOutboxDetail($m[1], (int) $m[2]); } catch (Throwable $e) { $detail = null; }
}
$bars = fn(string $w) => na_daily('cdb_message_log', "SELECT DATE(created_at) d, COUNT(*) n FROM cdb_message_log WHERE created_at >= :f AND $w GROUP BY d"); // $w: fixed text above
$opt = function (string $name, string $label, array $list, string $all) use ($f): string {
    $o = '<label class="mx-f"><small>' . h($label) . '</small><select class="na-sel" name="' . $name . '"><option value="">' . h($all) . '</option>';
    foreach ($list as $k => $l) $o .= '<option value="' . h((string) $k) . '"' . ((string) ($f[$name] ?? '') === (string) $k ? ' selected' : '') . '>' . h(is_array($l) ? ($l['label'] ?? $k) : (string) $l) . '</option>';
    return $o . '</select></label>';
};
sl_phoneSheet('obf', 'Filter the outbox', '<form class="v2-shb" method="get" action="' . h(sl_route('CommsOutbox')) . '">'
    . implode('', array_map(fn($k) => (string) ($f[$k] ?? '') !== '' && (string) $f[$k] !== '0' ? '<input type="hidden" name="' . $k . '" value="' . h((string) $f[$k]) . '">' : '', ['status', 'q', 'customer', 'campaign']))
    . $opt('channel', 'Channel', $d['channels'], 'All channels') . $opt('origin', 'Where it came from', $d['origins'], 'Every origin') . $opt('source', 'Trigger', $d['sources'], 'Every trigger')
    . '<div class="mx-two"><label class="mx-f"><small>From</small><input class="na-sel" type="date" name="from" value="' . h($f['from']) . '"></label><label class="mx-f"><small>To</small><input class="na-sel" type="date" name="to" value="' . h($f['to']) . '"></label></div>'
    . '<div class="mx-btns"><button type="submit" class="mx-btn">Show messages</button><a class="mx-btn sec" href="' . h(sl_route('CommsOutbox')) . '">Clear the filters</a></div></form>');
$pages = (int) ceil(min($d['total'], $d['maxPage'] * $d['per']) / max(1, $d['per']));
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-na.css')) ?>">
<?= sl_phoneTop('Outbox', $d['defaultRange'] ? 'Last 30 days' : ($f['from'] || $f['to'] ? trim(h($f['from']) . ' – ' . h($f['to'])) : 'Every date'), ['back' => sl_route('CommsHub')], (!empty($d['ready']) && !empty($d['exportUrl']) && cdp_canExportData() ? '<a class="mx-ib" href="' . h($d['exportUrl']) . '" download aria-label="Export CSV"><i class="ic i-download" aria-hidden="true"></i></a>' : '') . ($d['canCosts'] ? sl_phoneIcon('dollar', 'Message costs', $d['costsUrl']) : na_more([['icon' => 'user', 'label' => 'Customer history', 'href' => $d['historyUrl']]]))) ?>
<main class="mx-body">
<?php $naTab = 'commsoutbox'; include __DIR__ . '/_na_nav.php'; ?>
<?php if (empty($d['ready'])): ?><div class="mx-ban warn"><i class="ic ic-sm i-alert" aria-hidden="true"></i><span>The message tables could not be created. The database user needs the CREATE privilege once.</span></div><?php else: ?>
<?php if (!empty($d['error'])): ?><div class="mx-ban warn" role="alert"><i class="ic ic-sm i-alert" aria-hidden="true"></i><span><?= h($d['error']) ?></span></div><?php endif; ?>
<section class="mx-k c2" aria-label="Messages">
<?= na_kpi('send', 'Messages · ' . ($d['defaultRange'] ? '30 days' : 'period'), sl_num((int) $st['total']), $bars("status IN ('sent','failed','skipped')"), '', sl_url(['status' => null, 'page' => null, 'open' => null])) ?>
<?= na_kpi('dollar', 'Cost', $money($st['cost']), [], '', $d['canCosts'] ? $d['costsUrl'] : '', true) ?>
<?= na_kpi('alert', 'Failed', sl_num((int) $st['failed']), $bars("status = 'failed'"), (int) $st['total'] ? number_format(100 * $st['failed'] / max(1, $st['total']), 1) . '%' : '', sl_url(['status' => 'failed', 'page' => null, 'open' => null]), false, $st['failed'] ? 'down' : '') ?>
<?= na_kpi('clock', 'Waiting', sl_num((int) $st['waiting']), [], 'queued or quiet hours', sl_url(['status' => 'waiting', 'page' => null, 'open' => null])) ?>
</section>
<form class="mx-srch" method="get" action="<?= h(sl_route('CommsOutbox')) ?>"><?php foreach (['status', 'channel', 'origin', 'source', 'campaign', 'customer', 'from', 'to', 'range'] as $k): $v = $k === 'range' ? ($d['anyRange'] ? 'any' : '') : (string) ($f[$k] ?? ''); if ($v !== '' && $v !== '0'): ?><input type="hidden" name="<?= $k ?>" value="<?= h($v) ?>"><?php endif; endforeach; ?><label><i class="ic i-search" aria-hidden="true"></i><input type="search" name="q" value="<?= h($f['q']) ?>" aria-label="Name, number, e-mail, tracking, text or error" placeholder="Name, number, e-mail, tracking, text or error"></label></form>
<nav class="mx-seg" aria-label="Status"><?php foreach ($segs as $k => $l): $on = (string) $f['status'] === (string) $k; ?><a class="<?= $on ? 'on' : '' ?>" href="<?= h(sl_url(['status' => $k === '' ? null : $k, 'page' => null, 'open' => null])) ?>"<?= $on ? ' aria-current="true"' : '' ?>><?= h($l) ?><?= !empty($segN[$k]) ? ' ' . sl_num($segN[$k]) : '' ?></a><?php endforeach; ?></nav>
<div class="mx-chips">
<?php if ($d['defaultRange']): ?><a href="<?= h(sl_url(['range' => 'any', 'page' => null])) ?>">Last 30 days ×</a><?php elseif ($f['from'] || $f['to'] || $d['anyRange']): ?><a href="<?= h(sl_url(['from' => null, 'to' => null, 'range' => null, 'page' => null])) ?>"><?= $d['anyRange'] ? 'Every date' : h(trim($f['from'] . ' – ' . $f['to'])) ?> ×</a><?php endif; ?>
<?php if ($f['channel'] !== ''): ?><a href="<?= h(sl_url(['channel' => null, 'page' => null])) ?>"><?= h($d['channels'][$f['channel']] ?? $f['channel']) ?> ×</a><?php else: ?><button type="button" data-sheet="obf" aria-haspopup="dialog">All channels</button><?php endif; ?>
<?php if ($f['origin'] !== ''): ?><a href="<?= h(sl_url(['origin' => null, 'page' => null])) ?>"><?= h($d['origins'][$f['origin']] ?? $f['origin']) ?> ×</a><?php else: ?><button type="button" data-sheet="obf" aria-haspopup="dialog">Every origin</button><?php endif; ?>
<?php if ($f['source'] !== ''): ?><a href="<?= h(sl_url(['source' => null, 'page' => null])) ?>"><?= h($d['sources'][$f['source']] ?? $f['source']) ?> ×</a><?php elseif ($f['campaign'] !== ''): ?><a href="<?= h(sl_url(['campaign' => null, 'page' => null])) ?>"><?= h($d['campaigns'][$f['campaign']] ?? 'Campaign') ?> ×</a><?php else: ?><button type="button" data-sheet="obf" aria-haspopup="dialog">Every trigger</button><?php endif; ?>
<?php if ($d['customerName'] !== ''): ?><a href="<?= h(sl_url(['customer' => null, 'page' => null])) ?>"><?= h($d['customerName']) ?> ×</a><?php endif; ?>
</div>
<?php if ($d['rows']): ?>
<section class="mx-card mx-list">
<?php foreach ($d['rows'] as $r): $in = $r['k'] === 'in'; $who = $r['name'] !== '' ? $r['name'] : $r['to']; ?>
<a class="mx-row<?= $detail && $detail['ref'] === $r['ref'] ? ' na-unr' : '' ?>" href="<?= h(sl_url(['open' => $r['ref']])) ?>#details"><?php if ($r['name'] !== ''): ?><span class="mx-ava"><?= h(sl_initials($r['name'])) ?></span><?php else: ?><span class="mx-li"><i class="ic <?= $r['status'] === 'failed' ? 'i-alert' : ($r['status'] === 'skipped' ? 'i-ban' : (strpos($r['to'], '@') !== false ? 'i-mail' : 'i-phone')) ?>" aria-hidden="true"></i></span><?php endif; ?><span class="mx-rm"><b><?= h($who) ?></b><small><?= h(($r['subject'] !== '' ? $r['subject'] . ' · ' : '') . ($r['excerpt'] !== '' ? $r['excerpt'] : '(no text)')) ?><?= $r['attempts'] > 1 ? ' · ' . (int) $r['attempts'] . ' attempts' : '' ?></small><small class="mono"><?= h($r['channel_label']) ?> · <?= h($in ? 'incoming' : $r['what']) ?></small></span><span class="mx-rr"><span class="sl-pill <?= h($r['cls']) ?>"><?= h($r['status_label']) ?></span><small><?= $r['status'] === 'scheduled' && $r['send_after'] !== '' ? 'Goes out ' . h(sl_date($r['send_after'], 'H:i')) : h($r['when']) . ($r['cost'] !== null ? ' · ' . h($money($r['cost'])) : '') ?></small></span></a>
<?php endforeach; ?>
</section>
<?php if ($pages > 1): ?><div class="na-pager"><?php if ($d['page'] > 1): ?><a href="<?= h(sl_url(['page' => $d['page'] - 1, 'open' => null])) ?>">Newer</a><?php else: ?><span></span><?php endif; ?><small style="align-self:center;color:var(--muted)">Page <?= (int) $d['page'] ?> of <?= $pages ?></small><?php if ($d['page'] < $pages): ?><a href="<?= h(sl_url(['page' => $d['page'] + 1, 'open' => null])) ?>">Older</a><?php else: ?><span></span><?php endif; ?></div><?php endif; ?>
<?php else: ?>
<?= sl_mxEmpty('inbox', $d['filtered'] ? 'No messages match these filters' : ($d['defaultRange'] ? 'Nothing in the last 30 days' : 'Nothing has been sent yet'), $d['filtered'] ? '' : 'Messages appear here the moment they are queued, sent, blocked or received.', $d['filtered'] ? 'Clear the filters' : ($d['defaultRange'] ? 'Show every date' : ''), $d['filtered'] ? sl_route('CommsOutbox') : sl_url(['range' => 'any', 'page' => null, 'open' => null])) ?>
<?php endif; ?>

<?php if ($detail): $dd = $detail; $bad = in_array($dd['status'], ['failed', 'skipped'], true); $attempts = $dd['attempt_list'] ?? []; $lastA = $attempts ? end($attempts) : null; ?>
<div class="mx-sec" id="details"><h2>Details</h2></div>
<section class="mx-card na-det">
<div class="na-eh"><span class="mx-li<?= $bad ? ' na-bad' : '' ?>"><i class="ic <?= $bad ? 'i-alert' : ($chIcon[$dd['channel']] ?? 'i-send') ?>" aria-hidden="true"></i></span><div class="mx-rm"><b><?= h($dd['what'] ?: $dd['kind_label'] ?? 'Message') ?> · <?= h($dd['channel_label']) ?></b><small><?= $dd['k'] === 'in' ? 'From ' : 'To ' ?><?= h($dd['name'] !== '' ? $dd['name'] . ' · ' . $dd['to'] : $dd['to']) ?> · <?= h($dd['origin_label']) ?></small></div><span class="sl-pill <?= h($dd['cls']) ?>"><?= h($dd['status_label']) ?></span></div>
<?php if (!empty($dd['is_html'])): ?><p class="mx-note" style="margin:0"><?= h($dd['subject'] ?: 'E-mail') ?> · the e-mail design opens on the full page.</p><?php elseif ((string) $dd['body'] !== ''): ?><div class="na-wa<?= $dd['channel'] !== 'whatsapp' ? ' na-sms' : '' ?>"><p><?php if ($dd['subject'] !== ''): ?><b><?= h($dd['subject']) ?></b><br><?php endif; ?><?= nl2br(h(mb_substr((string) $dd['body'], 0, 1200))) ?></p></div><?php endif; ?>
<div class="mx-kv na-kv">
<?php if (!empty($dd['provider'])): ?><div><span>Provider</span><b><?= h($dd['provider']) ?></b></div><?php endif; ?>
<?php if ($dd['detail'] !== ''): ?><div><span>Response</span><b class="mono"><?= h(mb_substr($dd['detail'], 0, 160)) ?></b></div><?php endif; ?>
<div><span>Attempts</span><b><?= (int) max(1, $dd['attempts']) ?><?= $lastA ? ' · last ' . h($lastA['when']) : '' ?></b></div>
<?php if ($dd['status'] === 'scheduled' && !empty($dd['send_after_label'])): ?><div><span>Goes out</span><b><?= h($dd['send_after_label']) ?></b></div><?php endif; ?>
<?php if (!empty($dd['sent_by'])): ?><div><span>Sent by</span><b><?= h($dd['sent_by']) ?></b></div><?php endif; ?>
<div><span>When</span><b><?= h($dd['when']) ?> · <?= h($dd['ago']) ?></b></div>
<?php if ($dd['cost'] !== null): ?><div><span>Cost</span><b><?= h($money($dd['cost'])) ?></b></div><?php endif; ?>
<?php if (!empty($dd['record'])): ?><div><span>Record</span><b><?= h($dd['record']) ?></b></div><?php endif; ?>
</div>
<?php if ($bad && !empty($dd['can_explain']) && $d['canAct']): ?>
<div class="na-king"><i class="ic ic-sm i-spark" aria-hidden="true"></i><span><b>Explain this failure</b><small data-ob-explain-out><?= !empty($d['ai']['ok']) ? 'Ask ' . h($d['ai']['assistant'] ?? 'Mr. GEE') . ' why this message failed and what to do next.' : h($d['ai']['assistant'] ?? 'Mr. GEE') . ' is not set up yet.' ?></small><?php if (!empty($d['ai']['ok'])): ?><button type="button" class="mx-lnk" style="text-align:left" data-na-post="<?= h($ajax) ?>" data-p-action="explain" data-p-ref="<?= h($dd['ref']) ?>" data-ob-explain>Ask <?= h($d['ai']['assistant'] ?? 'Mr. GEE') ?></button><?php endif; ?></span></div>
<?php endif; ?>
<?php if ($d['canAct']): ?>
<div class="mx-two">
<?php if (!empty($dd['can_cancel'])): ?><button type="button" class="mx-btn sec" data-na-post="<?= h($ajax) ?>" data-p-action="cancel" data-p-ref="<?= h($dd['ref']) ?>" data-sl-yes="Cancel the message" data-sl-confirm="Cancel this message? It will not be sent." data-sl-reload>Cancel</button><?php endif; ?>
<?php if (!empty($dd['can_resend'])): ?><button type="button" class="mx-btn sec" data-na-post="<?= h($ajax) ?>" data-p-action="resend" data-p-ref="<?= h($dd['ref']) ?>" data-sl-soft data-sl-confirm="Send this message again? It goes to the same address." data-sl-reload>Send again</button><?php elseif ($d['canSend'] && (int) $dd['uid'] > 0): ?><a class="mx-btn sec" href="<?= h($d['sendUrl']) ?>?ids=<?= (int) $dd['uid'] ?>">Send a message</a><?php endif; ?>
</div>
<div class="mx-btns">
<?php if (!empty($dd['can_retry'])): ?><button type="button" class="mx-btn" data-na-post="<?= h($ajax) ?>" data-p-action="retry" data-p-ref="<?= h(!empty($dd['parent_ref']) ? $dd['parent_ref'] : $dd['ref']) ?>" data-p-confirm="1" data-sl-reload><i class="ic ic-sm i-refresh" aria-hidden="true"></i>Retry now</button><?php endif; ?>
<?php if ((int) $dd['uid'] > 0): ?><a class="mx-btn sec" href="<?= h($d['historyUrl']) ?>?user=<?= (int) $dd['uid'] ?>">Customer history</a><?php endif; ?>
</div>
<?php endif; ?>
</section>
<?php elseif ($d['open'] !== ''): ?><div class="mx-ban warn"><i class="ic ic-sm i-alert" aria-hidden="true"></i><span>That message is no longer there.</span></div><?php endif; ?>
<?php endif; ?>
</main>
