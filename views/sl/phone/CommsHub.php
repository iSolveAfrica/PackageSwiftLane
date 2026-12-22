<?php
/**
 * M-Comms: Notifications & Messages > Overview on a phone (comms_hub.php). Same $d as the web page
 * (views/sl/pages/CommsHub.php): stats from the Outbox feed, per-channel figures, alerts, recent failures
 * and the pages of the area this person may open (sl_navResolveChildren). Every tile and row opens the real page.
 */
$slPhone['tab'] = 'Menu';
include __DIR__ . '/_na_more.php';
$st = $d['stats'] ?? ['sent' => 0, 'failed' => 0, 'waiting' => 0, 'received' => 0, 'cost' => 0];
$ol = $d['olink'];
$cur = (string) ($d['currency'] ?? '');
$money = fn($v) => trim($cur . ' ' . number_format((float) $v, 2));
$period = [1 => 'Today', 7 => 'Last 7 days', 30 => 'Last 30 days', 90 => 'Last 90 days'];
$days = (int) ($d['days'] ?? 30);
$can = fn($p) => $user->cdp_hasPermission($p);
$canSend = !empty($d['canSend']);
$done = (int) $st['sent'] + (int) $st['failed'];
$rate = $done ? round(100 * (int) $st['sent'] / $done, 1) : null;
$sentBars = na_daily('cdb_message_log', "SELECT DATE(created_at) d, COUNT(*) n FROM cdb_message_log WHERE created_at >= :f AND status = 'sent' GROUP BY d");
$rateBars = na_daily('cdb_message_log', "SELECT DATE(created_at) d, 100 * SUM(status = 'sent') / COUNT(*) n FROM cdb_message_log WHERE created_at >= :f AND status IN ('sent','failed') GROUP BY d");
$inBars = na_daily('cdb_comm_messages', "SELECT DATE(created_at) d, COUNT(*) n FROM cdb_comm_messages WHERE created_at >= :f AND direction = 'in' GROUP BY d");
require_once CDP_ROOT . '/helpers/sl_phone_tools.php';
$total = 0;
foreach ($d['channels'] ?? [] as $c) $total += (int) $c['sent'];
// The places of this area, as tiles; the pages without a tile are listed under it.
$acts = [];
if ($canSend) { $acts[] = ['message', 'Inbox', sl_route('CommsInbox')]; $acts[] = ['mail', 'Compose', sl_route('ComposeMessage')]; }
if ($can('push_notifications')) $acts[] = ['send', 'Push', sl_route('Broadcast')];
if ($canSend) { $acts[] = ['file', 'Templates', 'templates_whatsapp.php']; $acts[] = ['bolt', 'Rules', sl_route('NotificationCenter')]; }
if ($canSend || $can('view_message_logs')) $acts[] = ['archive', 'Logs', sl_route('CommsOutbox')];
if ($can('view_message_logs') && sl_phoneMayOpen(sl_route('MessageCosts'))) $acts[] = ['dollar', 'Costs', sl_route('MessageCosts')];
if ($canSend && $can(['manage_newsletter', 'push_notifications'])) $acts[] = ['mail', 'Email builder', sl_route('EmailBuilder')];
$tiled = ['commsinbox', 'commssend', 'commsoutbox', 'commsautomations'];
$rest = array_values(array_filter($d['links'] ?? [], fn($l) => !in_array($l['id'], $tiled, true)));
$sheet = '';
foreach ($period as $n => $l) $sheet .= sl_phoneSheetRow(['icon' => $days === $n ? 'check' : 'calendar', 'label' => $l, 'sub' => $days === $n ? 'Shown now' : '', 'href' => sl_url(['days' => $n === 30 ? null : $n])]);
sl_phoneSheet('period', 'Show figures for', $sheet);
$short = $days === 1 ? 'today' : $days . ' days';
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-na.css')) ?>">
<?= sl_phoneTop('Communications', '', ['back' => 'menu.php'], na_more([
    ['icon' => 'calendar', 'label' => 'Change the period', 'sub' => 'Now: ' . strtolower($period[$days] ?? ''), 'attrs' => 'data-sheet="period"'],
])) ?>
<main class="mx-body">
<?php if (empty($d['ready'])): ?><div class="mx-ban warn"><i class="ic ic-sm i-alert" aria-hidden="true"></i><span>The message tables could not be created. The database user needs the CREATE privilege once.</span></div><?php endif; ?>
<a class="mx-card mx-row" href="<?= h(sl_route('CommsCenter')) ?>"><span class="mx-li"><i class="ic i-send" aria-hidden="true"></i></span><span class="mx-rm"><b>Communication center</b><small>Staff announcements and team channels</small></span><i class="ic ic-sm i-right mx-ch" aria-hidden="true"></i></a>
<section class="mx-k c2" aria-label="Messages in the period">
<?= na_kpi('send', 'Sent ' . $short, sl_num((int) $st['sent']), $sentBars, '', $ol(['status' => 'sent'])) ?>
<?= na_kpi('check', 'Delivered', $rate === null ? 'No sends' : $rate . '%', $rateBars, (int) $st['failed'] ? sl_num((int) $st['failed']) . ' failed' : '', $ol(['status' => 'failed'])) ?>
<?= na_kpi('message', 'Replies', sl_num((int) ($st['received'] ?? 0)), $inBars, '', $canSend ? sl_route('CommsInbox') : '') ?>
<?= na_kpi('dollar', 'Cost ' . $short, $money($st['cost'] ?? 0), [], (int) $st['waiting'] ? sl_num((int) $st['waiting']) . ' waiting to go' : '', $can('view_message_logs') && sl_phoneMayOpen(sl_route('MessageCosts')) ? sl_route('MessageCosts') : '', true) ?>
</section>
<div class="mx-sec"><h2>By channel</h2><button type="button" class="mx-lnk" data-sheet="period" aria-haspopup="dialog"><?= h($period[$days] ?? '') ?></button></div>
<section class="mx-card mx-mts">
<?php foreach ($d['channels'] ?? [] as $i => $c): $s = $d['status'][$c['ch']] ?? null; ?>
<a class="mx-mt" href="<?= h($c['href']) ?>"><div><span><?= h($c['label'] === 'E-mail' ? 'Email' : $c['label']) ?><?= $s && !$s['ok'] ? ' · ' . h(strtolower($s['state'])) : '' ?></span><b><?= sl_num($c['sent']) ?></b></div><span class="mx-trk"><i class="<?= $i === 0 ? 'ok' : '' ?>" style="width:<?= $total ? (int) round(100 * $c['sent'] / $total) : 0 ?>%"></i></span></a>
<?php endforeach; ?>
</section>
<?php if ($acts): ?><section class="mx-act c4" aria-label="Go to">
<?php foreach ($acts as [$ic, $l, $href]): ?><a href="<?= h($href) ?>"><span><i class="ic i-<?= h($ic) ?>" aria-hidden="true"></i></span><small><?= h($l) ?></small></a><?php endforeach; ?>
</section><?php endif; ?>
<?php if (!empty($d['alerts'])): ?>
<div class="mx-sec"><h2>Needs attention</h2></div>
<section class="mx-card mx-list">
<?php foreach ($d['alerts'] as $a): $a['href'] = sl_phoneMayOpen($a['href']) ? $a['href'] : ''; $tag = $a['href'] !== '' ? 'a' : 'div'; ?>
<<?= $tag ?> class="mx-row <?= $a['lvl'] === 'bad' ? 'bad' : '' ?>"<?= $a['href'] !== '' ? ' href="' . h($a['href']) . '"' : '' ?>><span class="mx-li"><i class="ic <?= h($a['icon']) ?>" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($a['t']) ?></b><small class="na-full"><?= h($a['d']) ?></small></span><?php if ($a['href'] !== ''): ?><i class="ic ic-sm i-right mx-ch" aria-hidden="true"></i><?php endif; ?></<?= $tag ?>>
<?php endforeach; ?>
</section>
<?php endif; ?>
<?php if (!empty($d['fails'])): ?>
<div class="mx-sec"><h2>Latest failures</h2><a href="<?= h($ol(['status' => 'failed'])) ?>">All</a></div>
<section class="mx-card mx-list">
<?php foreach ($d['fails'] as $r): ?>
<a class="mx-row" href="<?= h(sl_route('CommsOutbox', ['open' => $r['ref'], 'status' => 'failed'])) ?>"><span class="mx-li"><i class="ic i-alert" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($r['name'] !== '' ? $r['name'] : $r['to']) ?> · <?= h($r['channel_label']) ?></b><small title="<?= h($r['detail']) ?>"><?= h($r['short'] !== '' ? $r['short'] : 'Failed') ?></small></span><span class="mx-rr"><small><?= h($r['when']) ?></small></span></a>
<?php endforeach; ?>
</section>
<?php endif; ?>
<?php if ($rest): ?>
<div class="mx-sec"><h2>More</h2></div>
<section class="mx-card mx-list">
<?php foreach ($rest as $l): ?>
<a class="mx-row" href="<?= h($l['href']) ?>"><span class="mx-li"><i class="ic <?= h($l['icon']) ?>" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($l['label']) ?></b><small><?= h($l['what']) ?></small></span><?php if (($l['c1'] ?? '') !== ''): ?><span class="mx-cnt"><?= h($l['c1']) ?></span><?php endif; ?><i class="ic ic-sm i-right mx-ch" aria-hidden="true"></i></a>
<?php endforeach; ?>
</section>
<?php endif; ?>
</main>
