<?php
/**
 * M-CampCheck: the last look before a campaign goes out (campaigns.php?check=ID, data sl_campCheck). Test, send, approve and
 * delete post to ajax/comms/send_ajax.php, which counts and checks everything again. Script: the campaign part of n.js.
 */
require_once __DIR__ . '/_na_more.php';
require_once __DIR__ . '/_g.php';
$slPhone['tab'] = array_intersect(['Inbox', 'WhatsApp', 'Operations'], array_column(sl_phoneTabs(sl_phoneTabSetFor()), 0)) ? 'Inbox' : 'Menu';
$slPhone['scripts'][] = 'dataJs/sl/phone/n.js';
$chL = cdp_cmpChannels(); $why = cdp_cmpReasons(); $can = $d['can'];
$n = (int) $d['reach']['people']; $total = (int) $d['reach']['total'];
$ok = []; $left = [];
foreach ($d['channels'] as $ch) foreach ($d['reach']['channels'][$ch] ?? [] as $k => $v) { if ($k === 'ok') $ok[$ch] = (int) $v; elseif ($v) $left[$k] = max($left[$k] ?? 0, (int) $v); }
$out = max(0, $total - $n);
$say = fn(int $x) => sl_num($x) . ($x === 1 ? ' person' : ' people');
[$qs, $qe, $until] = $d['quiet']; $when = $d['at'] ?: time(); $quiet = $until > $when + 59; $hasQuiet = $qs !== '' && $qe !== '' && $qs !== $qe;
$pending = $d['status'] === 'pending';
$ready = $n > 0 && !$d['errors'] && count($d['block']) < count($d['channels']);
$chk = fn(string $s, string $icon, string $t, string $sub) => '<div class="v2-chk"><span class="v2-dm ' . $s . '"><i class="ic ic-sm i-' . $icon . '" aria-hidden="true"></i></span><span><b>' . h($t) . '</b><small>' . h($sub) . '</small></span></div>';
$test = array_values(array_filter($d['channels'], fn($c) => !isset($d['block'][$c]) && ($d['text'][$c]['body'] ?? '') !== ''));
sl_phoneSheet('cc-when', 'When to send it', '<div class="v2-shb"><label class="mx-f"><small>Date and time</small><input class="mx-in" type="datetime-local" id="cc-at" min="' . date('Y-m-d\TH:i') . '" value="' . ($d['at'] ? date('Y-m-d\TH:i', $d['at']) : '') . '"></label><div class="mx-btns"><button type="button" class="mx-btn" data-cc-later>Use this time</button><button type="button" class="mx-btn sec" data-cc-now>Send as soon as I confirm</button></div></div>');
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-n.css')) ?>">
<?= sl_phoneTop('Check before sending', '', ['back' => 'campaigns.php?all=1'], na_more([['icon' => 'send', 'label' => 'All campaigns', 'href' => 'campaigns.php?all=1'], ['icon' => 'edit', 'label' => 'Write another', 'href' => sl_route('CommsSend', ['mode' => 'campaign'])]], false)) ?>
<main class="mx-body" id="cc" data-post="<?= h(json_encode($d['post'], JSON_UNESCAPED_UNICODE)) ?>" data-at="<?= $d['at'] ? date('Y-m-d\TH:i', $d['at']) : '' ?>" data-n="<?= $n ?>" data-self="<?= $can['self'] || !cdp_cmpNeedsApproval() ? '1' : '' ?>" data-test="<?= h(implode(',', $test)) ?>">
<section class="mx-card mx-kv"><?= sl_gKv('send', 'Campaign', h($d['name'])) ?><?= sl_gKv('users', 'Who gets it', $say($n)) ?><?= sl_gKv('filter', 'Group', h($d['audience'])) ?><?= sl_gKv('message', 'How', h(implode(', ', array_map(fn($c) => $chL[$c] ?? $c, $d['channels'])) ?: 'No channel chosen')) ?><?php if ($d['cost'] !== null): ?><?= sl_gKv('dollar', 'About', h($d['cost'])) ?><?php endif; ?><?= sl_gKv('clock', 'When', '<strong data-cc-when>' . ($d['at'] ? h(sl_date(date('Y-m-d H:i:s', $d['at']), 'D j M, H:i')) : 'As soon as you confirm') . '</strong>') ?></section>
<?php if (!$pending && $can['own'] && $ready): ?><div class="mx-btns"><button type="button" class="mx-btn sec" data-sheet="cc-when" aria-haspopup="dialog">Change the time</button></div><?php endif; ?>
<?= sl_mxSec('Checks') ?>
<section class="mx-card">
<?php $bits = []; foreach ($left as $k => $v) $bits[] = lcfirst($why[$k] ?? str_replace('_', ' ', $k)) . ' (' . sl_num($v) . ')'; ?>
<?= $chk($n ? 'add' : 'del', $n ? 'check' : 'x', $d['channels'] === ['inapp'] ? 'Has not opted out' : 'Agreed to messages', $say($n) . ' of ' . sl_num($total) . ($out && $bits ? '. Left out: ' . implode(', ', $bits) : '')) ?>
<?php if (count($ok) > 1): ?><?= $chk('', 'message', 'By channel', implode(', ', array_map(fn($c, $v) => ($chL[$c] ?? $c) . ' ' . sl_num($v), array_keys($ok), $ok))) ?><?php endif; ?>
<?php foreach ($d['block'] as $ch => $w): ?><?= $chk('del', 'x', ($chL[$ch] ?? $ch) . ' is not ready', $w) ?><?php endforeach; ?>
<?php foreach ($d['errors'] as $e): ?><?= $chk('del', 'x', 'The message needs work', $e) ?><?php endforeach; ?>
<?php if ($hasQuiet): ?><?= $chk($quiet ? '' : 'add', $quiet ? 'clock' : 'check', 'Quiet hours', $quiet ? 'Quiet from ' . $qs . ' to ' . $qe . '. Messages wait until ' . date('H:i', $until) : 'Allowed now. Quiet from ' . $qs . ' to ' . $qe) ?><?php endif; ?>
<?= $chk('', 'users', 'No repeats', 'Nobody gets this campaign twice on the same channel') ?>
<div class="v2-chk"><span class="v2-dm" data-cc-ti><i class="ic ic-sm i-clock" aria-hidden="true"></i></span><span><b>Test message</b><small data-cc-ts><?= $test ? 'Not sent yet' : 'No channel can send a test now' ?></small></span></div>
</section>
<?php foreach ($d['text'] as $ch => $t): if ($t['body'] === '' && $t['subject'] === '') continue; ?><div class="v2-msg in n-msg"><?php if ($t['subject'] !== ''): ?><b><?= h($t['subject']) ?></b><?php endif; ?><?= nl2br(h($t['body'])) ?><small><?= h($chL[$ch] ?? $ch) ?><?= $d['who'] !== '' ? ' · as ' . h($d['who']) . ' sees it' : '' ?></small></div><?php endforeach; ?>
<?php if (!$can['own'] && !$pending): ?><div class="mx-ban info"><i class="ic ic-sm i-lock" aria-hidden="true"></i><span>Only the person who wrote it, or an administrator, can send it.</span></div><?php endif; ?>
<?php if ($pending): ?><div class="mx-ban warn"><i class="ic ic-sm i-clock" aria-hidden="true"></i><span>Waiting for an administrator to approve it.</span></div><?php endif; ?>
<div class="mx-btns">
<?php if ($test): ?><button type="button" class="mx-btn<?= $pending && $can['approve'] ? ' sec' : '' ?>" data-cc-test>Send a test to me</button><?php endif; ?>
<?php if (!$pending && $can['own'] && $ready): ?><button type="button" class="mx-btn<?= $test ? ' sec' : '' ?>" data-cc-send><i class="ic ic-sm i-send" aria-hidden="true"></i><span></span></button><?php endif; ?>
<?php if ($pending && $can['approve']): ?><button type="button" class="mx-btn" data-n-post="ajax/comms/send_ajax.php" data-p-action="campaign_approve" data-p-id="<?= (int) $d['id'] ?>" data-n-soft data-n-ask="Approve and send to <?= h($say($n)) ?>? It goes out <?= $d['at'] ? 'at the time above' : 'straight away' ?> and cannot be taken back." data-n-yes="Approve and send">Approve</button><?php endif; ?>
<?php if ($pending && $can['own']): ?><button type="button" class="mx-btn sec" data-n-post="ajax/comms/send_ajax.php" data-p-action="campaign_unschedule" data-p-id="<?= (int) $d['id'] ?>">Back to draft</button><?php endif; ?>
<?php if (!$pending && $can['own']): ?><button type="button" class="mx-btn bad" data-cc-del>Delete this draft</button><?php endif; ?>
</div>
</main>
