<?php
/**
 * M-Campaigns: bulk sends (campaigns.php). Running / Done come from the message log (sl_campaignsData);
 * Scheduled / Drafts are the Communication Center campaigns not sent yet. ?batch=id opens one campaign.
 */
require_once CDP_ROOT . '/views/sl/data/phone_msg.php';
require_once CDP_ROOT . '/helpers/sl_mx.php';
$slPhone['tab'] = 'Menu';
include_once __DIR__ . '/_na_more.php';
$canSend = $user->cdp_hasPermission(['push_notifications', 'manage_newsletter']);
$chL = ['email' => 'Email', 'sms' => 'SMS', 'whatsapp' => 'WhatsApp'];
$camps = $d['campaigns'] ?? [];
$running = array_values(array_filter($camps, fn($c) => $c['running']));
$done = array_values(array_filter($camps, fn($c) => !$c['running']));
require_once CDP_ROOT . '/helpers/comms_campaigns.php';
$planned = array_map(fn($l) => array_values(array_filter($l, fn($c) => cdp_cmpInScope((int) $c->id))), sl_pmPlanned()); // only campaigns of the branches this person may see
foreach (cdp_commCampaigns() as $c) if ($c->status === 'pending' && cdp_cmpInScope((int) $c->id)) $planned['scheduled'][] = $c; // waiting for an administrator
$bars = sl_pmWeekBars();
$dt = $d['detail'] ?? null;
$newHref = $canSend ? sl_route('CommsSend', ['mode' => 'campaign']) : '';
$latest = 0; // the newest campaign of the Send page that has started: its live page
foreach (function_exists('cdp_cmpList') || is_file(CDP_ROOT . '/helpers/comms_campaigns.php') ? (function () { require_once CDP_ROOT . '/helpers/comms_campaigns.php'; return cdp_cmpList('', 30); })() : [] as $c) if (!in_array($c['status'] ?? '', ['draft', 'cancelled'], true)) { $latest = (int) $c['id']; break; }
$row = function (array $c): string {
    $chs = implode(' · ', array_map(fn($x) => ['email' => 'Email', 'sms' => 'SMS', 'whatsapp' => 'WhatsApp'][$x] ?? $x, $c['chs']));
    $right = $c['openP'] !== null ? '<b>' . (int) $c['openP'] . '%</b><small>opened</small>' : '<b>' . (int) $c['deliv'] . '%</b><small>delivered</small>';
    return '<a class="mx-row" href="' . h(sl_url(['batch' => $c['id']])) . '"><span class="mx-li"><i class="ic i-send" aria-hidden="true"></i></span><span class="mx-rm"><b>' . h($c['title']) . '</b><small>' . h($chs) . ' · ' . sl_num($c['n']) . ' recipients · ' . h($c['ago']) . '</small></span><span class="mx-rr">' . $right . '</span></a>';
};
$tabs = [['run', 'Running', count($running)], ['sch', 'Scheduled', count($planned['scheduled'])], ['dr', 'Drafts', count($planned['draft'])], ['done', 'Done', count($done)]];
$first = $running ? 'run' : ($planned['scheduled'] ? 'sch' : 'done');
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-ph-msg.css')) ?>">
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-na.css')) ?>">
<?php if ($dt): ?>
<?= sl_phoneTop($dt['title'], trim($dt['src'] . ($dt['aud'] !== '' ? ' · ' . $dt['aud'] : ''), ' ·'), ['back' => sl_url(['batch' => null, 'all' => 1])], na_more([['icon' => 'inbox', 'label' => 'Every message in the logs', 'href' => sl_route('MessageLogs', ['batch_id' => $dt['id']])]])) ?>
<main class="mx-body">
<section class="mx-k c2">
<?php foreach ([['send', 'Sent', $dt['agg']['sent'], $dt['n']], ['eye', 'Opened', $dt['agg']['opened'], $dt['agg']['sent']], ['link', 'Clicked', $dt['agg']['clicked'], $dt['agg']['sent']], ['alert', 'Failed', $dt['agg']['failed'], $dt['n']]] as [$ic, $l, $v, $of]): ?>
<?= sl_mxKpi($ic, $l, sl_num($v), ($of ? (int) round($v / $of * 100) : 0) . '%') ?>
<?php endforeach; ?>
</section>
<section class="mx-card mx-kv"><div><span>When</span><b><?= h($dt['when']) ?></b></div><div><span>By</span><b><?= h($dt['who'] ?: 'System') ?></b></div><div><span>Recipients</span><b><?= sl_num($dt['n']) ?></b></div></section>
<div class="mx-sec"><h2>Recipients</h2></div>
<section class="mx-card mx-list">
<?php foreach (array_slice($dt['rows'], 0, 40) as $r): $pc = $r['st'] === 'sent' ? 'delivered' : ($r['st'] === 'failed' ? 'overdue' : 'plain'); ?>
<?= sl_mxRow(sl_initials($r['name'] !== '—' ? $r['name'] : '?'), $r['name'], $r['to'] . ' · ' . ($chL[$r['ch']] ?? $r['ch']) . ($r['opened'] !== '' ? ' · opened ' . $r['opened'] : ''), sl_pill(ucfirst($r['st']), $pc), $r['uid'] ? sl_route('CustomerProfile', ['id' => $r['uid']]) : '', true) ?>
<?php endforeach; ?>
</section>
<?php if ($dt['n'] > 40): ?><p class="mx-note">First 40 of <?= sl_num($dt['n']) ?> shown. <a href="<?= h(sl_route('MessageLogs', ['batch_id' => $dt['id']])) ?>">Every message is in Message logs</a>.</p><?php endif; ?>
</main>
<?php else: ?>
<?= sl_phoneTop('Campaigns', $d['days'] . ' days · ' . ($d['totalCost'] ?? ''), ['back' => sl_route('CommsHub')], na_more([['icon' => 'inbox', 'label' => 'Outbox', 'sub' => 'Every message', 'href' => sl_route('CommsOutbox')], ['icon' => 'clock', 'label' => (int) $d['days'] === 90 ? 'Last 30 days' : 'Last 90 days', 'href' => sl_url(['days' => (int) $d['days'] === 90 ? 30 : 90, 'all' => 1])]], false)) ?>
<main class="mx-body">
<?php if (empty($d['ready'])): ?><div class="mx-ban warn"><i class="ic ic-sm i-alert" aria-hidden="true"></i><span>Message logging is not set up yet.</span></div><?php endif; ?>
<div class="mx-seg" role="tablist" aria-label="Campaigns" data-v2-tabs><?php foreach ($tabs as [$k, $l, $n]): ?><button type="button" role="tab" id="cp-<?= $k ?>-t" aria-controls="cp-<?= $k ?>" class="<?= $k === $first ? 'on' : '' ?>" aria-selected="<?= $k === $first ? 'true' : 'false' ?>"><?= $l ?><?= $n ? ' ' . $n : '' ?></button><?php endforeach; ?></div>
<?php foreach (['run' => $running, 'done' => $done] as $k => $list): ?>
<div role="tabpanel" id="cp-<?= $k ?>" aria-labelledby="cp-<?= $k ?>-t"<?= $k === $first ? '' : ' hidden' ?>>
<?php if ($list): ?><section class="mx-card mx-list"><?php foreach (array_slice($list, 0, 30) as $c) echo $row($c); ?></section>
<?php else: ?><?= sl_mxEmpty('send', $k === 'run' ? 'Nothing is sending right now' : 'No campaigns in the last ' . (int) $d['days'] . ' days', 'Write one message and send it to a group of customers.', $canSend ? 'New campaign' : '', $newHref) ?><?php endif; ?>
</div>
<?php endforeach; ?>
<?php foreach (['sch' => $planned['scheduled'], 'dr' => $planned['draft']] as $k => $list): ?>
<div role="tabpanel" id="cp-<?= $k ?>" aria-labelledby="cp-<?= $k ?>-t"<?= $k === $first ? '' : ' hidden' ?>>
<?php if ($list): ?><section class="mx-card mx-list"><?php foreach ($list as $c): ?>
<a class="mx-row" href="<?= h(($k === 'sch' && $c->status !== 'pending' ? 'campaign.php?id=' : 'campaigns.php?check=') . (int) $c->id) ?>"><span class="mx-li"><i class="ic i-<?= $k === 'sch' ? 'calendar' : 'file' ?>" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($c->name) ?></b><small><?= h(ucwords(str_replace(',', ' · ', (string) $c->channels))) ?><?= $c->segment_name ? ' · ' . h($c->segment_name) : '' ?><?= $k === 'sch' && $c->scheduled_at ? ' · ' . h(sl_date($c->scheduled_at, 'D j M, H:i')) : '' ?></small></span><span class="mx-rr"><?= sl_pill($k !== 'sch' ? 'Draft' : ($c->status === 'pending' ? 'To approve' : 'Scheduled'), $k !== 'sch' ? 'plain' : ($c->status === 'pending' ? 'onway' : 'transit')) ?></span></a>
<?php endforeach; ?></section>
<?php else: ?><?= sl_mxEmpty($k === 'sch' ? 'calendar' : 'file', $k === 'sch' ? 'Nothing is planned' : 'No drafts', $k === 'sch' ? 'A campaign with a later date shows here.' : 'A campaign you have not sent yet shows here.', $canSend ? 'New campaign' : '', $newHref) ?><?php endif; ?>
</div>
<?php endforeach; ?>
<section class="mx-card mx-bars"><div class="mx-bh"><b>Messages sent this week</b><small><?= sl_num(array_sum(array_column($bars, 'v'))) ?></small></div><div class="mx-bc" role="img" aria-label="Messages sent per day, last 7 days"><?php foreach ($bars as $b): ?><span class="<?= h($b['c']) ?>" title="<?= (int) $b['v'] ?>"><i style="<?= h($b['h']) ?>"></i><small><?= h($b['l']) ?></small></span><?php endforeach; ?></div></section>
<?php if ($canSend): ?>
<div class="mx-sec"><h2>Send safely</h2></div>
<section class="mx-card mx-list">
<a class="mx-row" href="<?= h($planned['draft'] ? 'campaigns.php?check=' . (int) $planned['draft'][0]->id : $newHref) ?>"><span class="mx-li"><i class="ic i-shield" aria-hidden="true"></i></span><span class="mx-rm"><b>Check before sending</b><small><?= $planned['draft'] ? h('Newest draft: ' . $planned['draft'][0]->name) : 'Who gets it, consent and cost' ?></small></span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></a>
<?php if ($latest): ?><a class="mx-row" href="<?= h('campaign.php?id=' . $latest) ?>"><span class="mx-li"><i class="ic i-activity" aria-hidden="true"></i></span><span class="mx-rm"><b>Campaign monitor</b><small>Pause, resume, see failures</small></span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></a><?php endif; ?>
</section>
<?php endif; ?>
</main>
<?php if ($canSend): ?><a class="mx-fab" href="<?= h($newHref) ?>" aria-label="New campaign"><i class="ic i-plus" aria-hidden="true"></i></a><?php endif; ?>
<?php endif; ?>
