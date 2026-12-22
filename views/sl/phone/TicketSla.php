<?php
/**
 * M-TicketSla: reply to a ticket with its time limit in view. $d = sl_csTicketData() plus clock and reach
 * (views/sl/data/support_phone.php). Sends through ajax/support/desk_ajax.php action=send, drafts through ai_draft.
 */
include_once __DIR__ . '/_cs_more.php';
// lit tab: the support desk's own tab where the bar has one
$slT = array_column(sl_phoneTabs(sl_phoneTabSetFor()), 0);
$slPhone['tab'] = in_array('Desk', $slT, true) ? 'Desk' : (array_intersect(['Inbox', 'WhatsApp', 'Operations'], $slT) ? 'Inbox' : 'Menu');
$slPhone['scripts'][] = 'dataJs/sl/cs_common.js';
$slPhone['scripts'][] = 'dataJs/sl/phone/ticket_sla.js';
$t = $d['ticket'];
$c = $d['clock'];
$r = $d['reach'];
$tid = (int) $t['id'];
$full = sl_route('CsTicket', ['id' => $tid]);
$rows = [['icon' => 'ticket', 'label' => 'The whole ticket', 'sub' => 'Status, priority and owner', 'href' => $full], ['icon' => 'folder', 'label' => 'Support records', 'href' => 'support_records.php?ticket=' . $tid]];
if ($d['customer']) $rows[] = ['icon' => 'user', 'label' => 'Customer profile', 'href' => sl_route('CsCustomer', ['id' => $d['customer']['id']])];
$msgs = array_values(array_filter($d['thread'], fn($m) => $m['kind'] === 'msg'));
$at = sl_csMsgTimes(array_column(array_slice($msgs, -4), 'id'));
$old = max(0, count($msgs) - 4);
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-o.css')) ?>">
<?= sl_phoneTop('Reply', $t['ref'] . ' · ' . $t['subject'], ['back' => $full], na_more($rows)) ?>
<main class="mx-body" id="ts" data-id="<?= $tid ?>" data-last="<?= (int) $t['lastId'] ?>" data-back="<?= h($full) ?>">
<section class="mx-card v2-next"><div class="v2-nh"><span class="mx-li"><i class="ic i-hourglass" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($c['title']) ?><?php if ($c['due'] !== ''): ?> <span class="o-count" data-mx-countdown="<?= h($c['due']) ?>" data-done="0 min, answer now"><?= h($c['left']) ?></span><?php endif; ?></b><?php if ($c['sub'] !== ''): ?><small><?= h($c['sub']) ?></small><?php endif; ?></span><span class="sl-pill <?= h($c['pill'][0]) ?>"><?= h($c['pill'][1]) ?></span></div></section>
<?php foreach ($d['viewers'] as $v): ?><div class="mx-ban warn"><i class="ic ic-sm i-users" aria-hidden="true"></i><span><?= h($v['name'] ?? 'A colleague') ?> <?= !empty($v['typing']) ? 'is writing an answer now.' : 'has this ticket open too.' ?></span></div><?php endforeach; ?>
<?php if ($old): ?><a class="mx-btn sec" href="<?= h($full) ?>">See <?= $old ?> earlier message<?= $old === 1 ? '' : 's' ?></a><?php endif; ?>
<?php if (!$msgs): ?><?= sl_phoneState('message', 'No messages yet', 'What you write below is the first one.') ?><?php else: ?>
<section class="o-log" aria-label="Latest messages"><?php foreach (array_slice($msgs, -4) as $m): ?><div class="v2-msg <?= $m['note'] ? 'int' : ($m['cls'] === 'me' ? 'out' : 'in') ?>"><?= nl2br(h($m['body']), false) ?><?php foreach ($m['files'] as $f): ?><a class="o-src" href="<?= h($f['href']) ?>" target="_blank" rel="noopener"><?= h($f['name']) ?></a><?php endforeach; ?><small><?= $m['note'] ? 'Note by ' . h($m['who']) . ' · only the team sees this' : h($m['who'] . ' · ' . ($at[$m['id']] ?? $m['when'])) ?></small></div><?php endforeach; ?></section>
<?php endif; ?>
<?php if ($r['can']): ?><div class="mx-seg" role="tablist" aria-label="Reply or note" data-v2-tabs><button type="button" role="tab" id="ts-t1" class="on" aria-selected="true" aria-controls="ts-pub">Reply to <?= h($r['who']) ?></button><button type="button" role="tab" id="ts-t2" aria-selected="false" aria-controls="ts-int">Team note</button></div>
<div class="v2-rest" role="tabpanel" id="ts-pub" aria-labelledby="ts-t1">
<div class="mx-ban warn"><i class="ic ic-sm i-send" aria-hidden="true"></i><span><?= h($r['text']) ?></span></div>
<section class="mx-card mx-form"><label class="mx-f"><small>Your reply</small><textarea class="mx-in o-ta" id="ts-reply" maxlength="8000" placeholder="Write your reply"></textarea></label>
<label class="mx-f"><small>After sending</small><select class="mx-in mx-inp" id="ts-after"><option value="">Keep the status · <?= h($t['statusLabel']) ?></option><option value="pending_customer">Wait for the customer</option><option value="pending_internal">Wait for our team</option></select></label></section>
<div class="mx-btns"><button type="button" class="mx-btn" data-ts-ask><i class="ic ic-sm i-send" aria-hidden="true"></i>Send to <?= h($r['who']) ?></button><?php if ($d['aiReady']): ?><button type="button" class="mx-btn sec" data-ts-draft><i class="ic ic-sm i-ai" aria-hidden="true"></i>Ask <?= h($d['king']) ?> for a draft</button><?php endif; ?></div>
</div><?php else: ?><div class="mx-ban warn"><i class="ic ic-sm i-user" aria-hidden="true"></i><span><?= h($r['text']) ?></span></div><?php endif; ?>
<div class="v2-rest" <?= $r['can'] ? 'role="tabpanel" aria-labelledby="ts-t2" hidden' : '' ?> id="ts-int">
<div class="mx-ban info"><i class="ic ic-sm i-lock" aria-hidden="true"></i><span>Only the team can read this.</span></div>
<section class="mx-card mx-form"><label class="mx-f"><small>Note</small><textarea class="mx-in o-ta" id="ts-note" maxlength="8000" placeholder="What should the team know?"></textarea></label></section>
<div class="mx-btns"><button type="button" class="mx-btn" data-ts-note>Save note</button></div>
</div>
<?php if (cdp_csSetting('sla_pause_pending', '1') === '1' && !$t['resolved']): ?><p class="mx-note">The time to solve pauses while we wait for the customer.</p><?php endif; ?>
</main>
<?php if ($r['can']) sl_phoneSheet('ts-send', 'Send this reply?', '<div class="v2-shb"><p class="mx-note">' . h($r['text']) . ' It cannot be taken back.</p><div class="v2-msg out" id="ts-prev"></div><div class="mx-ban warn" id="ts-clash" role="alert" hidden><i class="ic ic-sm i-alert" aria-hidden="true"></i><span></span></div><button type="button" class="mx-btn" data-ts-send>Send now</button><button type="button" class="mx-btn sec" data-sheet-close>Keep editing</button></div>'); ?>
