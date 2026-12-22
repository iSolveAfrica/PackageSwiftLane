<?php
/**
 * M-CampMon: one campaign's delivery (campaign.php, data sl_campMon). Numbers are counted from the outbox; what a channel
 * cannot tell (an SMS being read) is not shown. Pause, resume, stop and duplicate post to ajax/comms/send_ajax.php.
 */
require_once __DIR__ . '/_na_more.php';
require_once __DIR__ . '/_g.php';
$slPhone['tab'] = array_intersect(['Inbox', 'WhatsApp', 'Operations'], array_column(sl_phoneTabs(sl_phoneTabSetFor()), 0)) ? 'Inbox' : 'Menu';
$slPhone['scripts'][] = 'dataJs/sl/phone/n.js';
$c = $d['c']; $can = $d['can']; $t = $c['totals']; $id = (int) $c['id'];
$all = max($t['queued'], $d['queuedAll'] && $t['queued'] ? 0 : $c['recipients'], 1); // once everyone is queued, count messages, not people
$chN = implode(', ', array_column($c['channels'], 'label'));
$st = $c['status']; $wait = $t['waiting'] + $t['held'];
$line = $st === 'paused' ? 'Paused at ' . sl_num($t['sent']) . ' of ' . sl_num($all) : ($c['live'] && $st !== 'scheduled' ? 'Sending now · ' . sl_num($t['sent']) . ' of ' . sl_num($all) : ($st === 'scheduled' ? ($c['scheduledAt'] ? 'Goes out ' . sl_date($c['scheduledAt'], 'D j M, H:i') : 'Starts in a moment') : ($c['launchedAt'] ? 'Started ' . sl_date($c['launchedAt'], 'D j M, H:i') : ($st === 'cancelled' ? 'Nothing more is sent' : $c['statusLabel']))));
$pill = $st === 'paused' ? sl_pill('Paused', 'onway') : ($st === 'cancelled' ? sl_pill('Stopped', 'overdue') : ($c['live'] ? sl_pill($st === 'scheduled' ? 'Scheduled' : 'Live', 'transit') : sl_pill($c['statusLabel'], $st === 'sent' ? 'delivered' : 'plain')));
$bars = [['Sent', $t['sent'], '']];
$see = array_filter($c['channels'], fn($x) => $x['trackDelivered']);
if ($see) $bars[] = ['Arrived', $t['delivered'], ''];
if (array_filter($c['channels'], fn($x) => $x['trackSeen'])) $bars[] = ['Seen', $t['seen'], ''];
if (array_filter($c['channels'], fn($x) => $x['trackClick'])) $bars[] = ['Tapped', $t['clicked'], ''];
if ($wait) $bars[] = [$st === 'paused' ? 'On hold' : 'Waiting', $wait, ''];
$bars[] = ['Failed', $t['failed'], $t['failed'] ? 'bad' : ''];
$post = fn(string $act, string $label, string $icon, string $ask, string $yes, string $cls, bool $soft = false) => '<button type="button" class="mx-btn ' . $cls . '" data-n-post="ajax/comms/send_ajax.php" data-p-action="' . $act . '" data-p-id="' . $id . '"' . ($act === 'campaign_duplicate' ? ' data-n-go="campaigns.php?check="' : '') . ($ask !== '' ? ' data-n-ask="' . h($ask) . '" data-n-yes="' . h($yes) . '"' . ($soft ? ' data-n-soft' : '') : '') . '>' . ($icon !== '' ? '<i class="ic ic-sm i-' . $icon . '" aria-hidden="true"></i>' : '') . h($label) . '</button>';
$chI = ['whatsapp' => 'message', 'sms' => 'phone', 'email' => 'mail', 'inapp' => 'bell'];
$chL = array_column($c['channels'], 'label', 'key');
$more = [['icon' => 'send', 'label' => 'All campaigns', 'href' => 'campaigns.php?all=1']];
if ($d['logs']) $more[] = ['icon' => 'inbox', 'label' => 'Every message', 'sub' => 'In the message logs', 'href' => sl_route('MessageLogs', ['batch_id' => 'campaign-' . $id])];
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-n.css')) ?>">
<?= sl_phoneTop('Campaign monitor', '', ['back' => 'campaigns.php?all=1'], na_more($more, false)) ?>
<main class="mx-body">
<section class="mx-card v2-next"><div class="v2-nh"><span class="mx-li"><i class="ic i-send" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($c['name']) ?></b><small><?= h($line) ?></small></span><?= $pill ?></div>
<?php if ($can['own'] && $c['can']['pause']): ?><?= $post('campaign_pause', 'Pause', '', 'Pause this campaign? Messages that are still waiting stay on hold until you resume.', 'Pause it', 'sec', true) ?><?php endif; ?>
<?php if ($c['can']['resume']): ?><div class="mx-ban warn"><i class="ic ic-sm i-clock" aria-hidden="true"></i><span>Paused at <?= sl_num($t['sent']) ?>. The rest wait.</span></div><?php if ($can['own']): ?><?= $post('campaign_resume', 'Resume', '', 'Send the rest now? The messages that are on hold go out. They cannot be taken back once sent.', 'Resume sending', '', true) ?><?php endif; ?><?php endif; ?>
<?php if ($st === 'scheduled' && $can['own']): ?><?= $post('campaign_unschedule', 'Back to draft', '', 'Stop the schedule? Nothing is sent, and the message stays as a draft.', 'Back to draft', 'sec', true) ?><?php endif; ?>
</section>
<?php if ($st !== 'scheduled'): ?><?= sl_mxSec('So far') ?>
<section class="mx-card mx-mts"><?php foreach ($bars as [$l, $v, $k]): ?><div class="mx-mt"><div><span><?= $l ?></span><b><?= sl_num($v) ?></b></div><span class="mx-trk"><i class="<?= $k ?>" style="width:<?= min(100, (int) round($v / $all * 100)) ?>%"></i></span></div><?php endforeach; ?></section><?php endif; ?>
<section class="mx-card mx-kv"><?= sl_gKv('users', 'Who', h($c['audience'])) ?><?= sl_gKv('message', 'How', h($chN)) ?><?php if ($c['excluded']): ?><?= sl_gKv('ban', 'Left out', sl_num($c['excluded']) . ' without consent or an address') ?><?php endif; ?><?php if ($c['createdBy'] !== ''): ?><?= sl_gKv('user', 'Written by', h($c['createdBy'])) ?><?php endif; ?></section>
<?php foreach ($c['channels'] as $x) if ($x['key'] === 'sms' && !$x['trackDelivered']): ?><p class="mx-note">SMS sends no receipt: sent means the network took it.</p><?php endif; ?>
<?php if ($c['fails']): ?>
<?= sl_mxSec('Why ' . sl_num($t['failed']) . ' failed') ?>
<section class="mx-card mx-list n-wrap"><?php foreach ($c['fails'] as $f): ?><?= sl_mxRow($chI[$f['channel']] ?? 'alert', $f['error'], $chL[$f['channel']] ?? $f['channel'], '<b>' . sl_num($f['n']) . '</b>') ?><?php endforeach; ?></section>
<?php if ($d['failed']): ?><?= sl_mxSec('Who did not get it') ?>
<section class="mx-card mx-list n-wrap"><?php foreach ($d['failed'] as $r): ?><?= sl_mxRow('user', $r['name'], $r['to'], $r['userId'] ? '<i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i>' : '', $r['userId'] ? sl_route('CustomerProfile', ['id' => $r['userId']]) : '') ?><?php endforeach; ?></section>
<?php if ($t['failed'] > count($d['failed'])): ?><p class="mx-note">First <?= count($d['failed']) ?> of <?= sl_num($t['failed']) ?>.</p><?php endif; ?><?php endif; ?>
<?php endif; ?>
<?php if ($c['links']): ?>
<?= sl_mxSec('What they tapped') ?>
<section class="mx-card mx-list n-wrap"><?php foreach ($c['links'] as $l): ?><?= sl_mxRow('link', preg_replace('~^https?://(www\.)?~', '', strtok($l['url'], '?')), sl_num($l['n']) . ' tap' . ($l['n'] === 1 ? '' : 's') . ' · ' . sl_num($l['people']) . ' ' . ($l['people'] === 1 ? 'person' : 'people')) ?><?php endforeach; ?></section>
<?php endif; ?>
<?php if ($can['send'] || ($d['export'] && cdp_canExportData())): ?><div class="<?= $can['send'] && ($d['export'] && cdp_canExportData()) ? 'mx-two' : 'mx-btns' ?>"><?php if ($can['send']): ?><?= $post('campaign_duplicate', 'Duplicate', 'copy', 'Copy this campaign? It becomes a new draft. Nothing is sent.', 'Make a copy', 'sec', true) ?><?php endif; ?><?php if (($d['export'] && cdp_canExportData())): ?><a class="mx-btn sec" href="ajax/comms/campaign_monitor_ajax.php?action=export&amp;id=<?= $id ?>" download><i class="ic ic-sm i-download" aria-hidden="true"></i>Export</a><?php endif; ?></div><?php endif; ?>
<?php if ($can['admin'] && $c['can']['cancel']): ?><div class="mx-btns"><?= $post('campaign_cancel', 'Stop for good', '', 'Stop this campaign for good? Messages still waiting are never sent. What went out stays sent.', 'Stop it', 'bad') ?></div><?php endif; ?>
</main>
