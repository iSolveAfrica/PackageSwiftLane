<?php
/**
 * T-Messages (comms_hub.php): what went out, and which event tells the customer on which channel, with the text of one beside it.
 * $d as the web page (figures of ?days=1|7|30|90, channels, alerts, fails, links). Switches and texts: _care_msg.php, for staff who may see them.
 */
include __DIR__ . '/_care.php';
include __DIR__ . '/_care_msg.php';
$st = $d['stats'] ?? [];
$ol = $d['olink'];
$days = (int) ($d['days'] ?? 30);
$period = [1 => 'Today', 7 => '7 days', 30 => '30 days', 90 => '90 days'];
$costs = $user->cdp_hasPermission('view_message_logs') ? ca_open(sl_route('MessageCosts')) : '';
$done = (int) ($st['sent'] ?? 0) + (int) ($st['failed'] ?? 0);
$rate = $done ? round(100 * $st['sent'] / $done, 1) : null;
$log = ca_open(sl_route('CommsOutbox')) !== '';
$u = fn(array $q) => $log ? $ol($q) : '';
$tiles = [['send', 'Sent', sl_num((int) ($st['sent'] ?? 0)), 'href' => $u(['status' => 'sent'])]];
foreach ($d['channels'] ?? [] as $c) $tiles[] = [['whatsapp' => 'whatsapp', 'sms' => 'sms', 'email' => 'mail'][$c['ch']] ?? 'send', $c['label'] === 'E-mail' ? 'Email' : $c['label'], sl_num((int) $c['sent']), 'href' => $log ? $c['href'] : ''];
$tiles[] = ['check', 'Delivered', $rate === null ? 'No sends' : $rate . '%', 'href' => $u(['status' => 'sent'])];
if ($costs && cdp_financeEnabled()) $tiles[] = ['dollar', 'Cost', trim(($d['currency'] ?? '') . ' ' . number_format((float) ($st['cost'] ?? 0), 2)), 'href' => $costs];
$staff = cdp_opsRank($user) >= 2 && !empty($d['ready']);
$rows = $staff ? sl_caStatusRows() : [];
$can = $staff && sl_caCanEdit($user);
$sets = ['all' => $rows, 'own' => array_values(array_filter($rows, fn($r) => in_array('custom', array_column($r['cells'], 'state'), true))), 'off' => array_values(array_filter($rows, fn($r) => in_array('off', array_column($r['cells'], 'state'), true))), 'night' => array_values(array_filter($rows, fn($r) => !empty($r['urgent'])))];
$show = isset($sets[$_GET['show'] ?? '']) ? $_GET['show'] : 'all';
$list = $sets[$show];
$sel = (int) ($_GET['status'] ?? 0) ?: (int) ($list[0]['id'] ?? 0);
$open = null;
foreach ($rows as $r) if ((int) $r['id'] === $sel) $open = $r;
$alerts = array_map(fn($a) => ['href' => ca_open((string) $a['href'])] + $a, $d['alerts'] ?? []);
ca_msgMore('CommsHub', $alerts ? [['icon' => 'alert', 'label' => 'Needs attention', 'sub' => count($alerts) . ' to look at', 'attrs' => 'data-sheet="alerts"']] : []);
$A = '';
foreach ($alerts as $a) $A .= sl_phoneSheetRow(['icon' => ['i-wa' => 'whatsapp', 'i-sms' => 'sms'][$a['icon']] ?? preg_replace('/^i-/', '', $a['icon']), 'label' => $a['t'], 'sub' => $a['d'], 'href' => $a['href'], 'bad' => $a['lvl'] === 'bad'] + ($a['href'] === '' ? ['attrs' => 'disabled'] : []));
if ($A !== '') sl_phoneSheet('alerts', 'Needs attention', $A);
$per = '<nav class="ca-t" aria-label="Period">' . implode('', array_map(fn($n) => '<a href="' . h(sl_url(['days' => $n === 30 ? null : $n])) . '"' . ($n === $days ? ' class="on" aria-current="true"' : '') . '>' . $period[$n] . '</a>', array_keys($period))) . '</nav>';
?>
<?= sl_tabletTop('Messages', $days === 1 ? 'Today' : 'Last ' . strtolower($period[$days] ?? '30 days'), $per . ($alerts ? sl_tabletIcon('alert', 'Needs attention', '', 'data-sheet="alerts" aria-haspopup="dialog"', count($alerts)) : '') . sl_tabletIcon('more', 'More', '', 'data-sheet="more" aria-haspopup="dialog"') . (!empty($d['canSend']) ? '<a class="tbtn pri" href="' . h(sl_route('CommsSend')) . '"><i class="ic i-edit" aria-hidden="true"></i>Write a message</a>' : '')) ?>
<?php if ($rows): ?>
<main class="tc fit"><div class="ca-mk"><?= sl_tabletTiles($tiles, true) ?></div>
<div class="sp2 ca-ms2"><section class="pn tl" data-tb-part="list" aria-label="What tells the customer"><div class="top"><?= ca_chips([['all', 'All', count($rows)], ['own', 'Own text', count($sets['own'])], ['off', 'Something off', count($sets['off'])], ['night', 'Also at night', count($sets['night'])]], 'show', $show, 'Which statuses', ['status'], 'all') ?></div><?= ca_msgMatrix($list, $sel, $can) ?></section>
<div class="col ca-msc"><section class="pn scr" data-tb-part="detail" aria-label="Text"><?= $open ? ca_msgStatus($open, $can, sl_route('CommsStatuses', ['view' => 'web', 'status' => $sel])) : ca_none('message', 'No message chosen') ?></section>
<section class="pn scr ca-msa" aria-label="For all messages"><div class="ph in"><h2>For all messages</h2></div><div style="padding:0 8px 10px"><?= ca_msgAll(sl_caIsAdmin($user)) ?></div></section></div></div></main>
<?php else: ?>
<main class="tc"><?= sl_tabletTiles($tiles) ?><section class="g"><article class="pn clip s12"><div class="ph in"><h2>Did not arrive</h2><?php if ($log): ?><a class="lk" href="<?= h($ol(['status' => 'failed'])) ?>">All</a><?php endif; ?></div><div style="padding:0 8px 10px">
<?php foreach ($d['fails'] ?? [] as $r): ?><a class="lr" href="<?= h(sl_route('CommsOutbox', ['open' => $r['ref'], 'status' => 'failed'])) ?>"><span class="gi red"><i class="ic i-alert" aria-hidden="true"></i></span><span class="tx"><b><?= h(($r['name'] !== '' ? $r['name'] : $r['to'])) ?></b><small><?= h($r['short'] !== '' ? $r['short'] : 'Failed') ?></small></span><span class="rt"><span><?= h($r['channel_label']) ?></span><span><?= h($r['when']) ?></span></span></a><?php endforeach; ?>
<?php if (empty($d['fails'])) echo ca_none('check', 'All messages arrived'); ?></div></article></section></main>
<?php endif; ?>
