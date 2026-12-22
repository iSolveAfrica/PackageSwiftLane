<?php
/**
 * M-CNotice "Notice board" (notice_board.php for a customer, view NoticeBoard).
 * $d from the controller: rows (the notices this customer may see: heading, body, file_name, created_at, author,
 * mine_read), q, from, to; mode 'view' + n + to when one notice is open (opening it marks it read on the server).
 */
require_once CDP_ROOT . '/helpers/sl_mx.php';
require_once __DIR__ . '/_cmore.php';
$slPhone['nav'] = 'customer';
$slPhone['tab'] = 'Menu';
$rows = (array) ($d['rows'] ?? []);
$unread = count(array_filter($rows, fn($n) => empty($n['mine_read'])));
$month = count(array_filter($rows, fn($n) => substr((string) $n['created_at'], 0, 7) === date('Y-m')));
$open = ($d['mode'] ?? '') === 'view' ? ($d['n'] ?? null) : null;
?>
<?php
// Real counts per week for the small bars: the last 12 weeks, oldest first.
$weeks = array_fill(0, 12, 0); $weeksUn = $weeks;
foreach ($rows as $n) {
    $w = 11 - (int) floor(max(0, time() - strtotime((string) $n['created_at'])) / 604800);
    if ($w >= 0) { $weeks[$w]++; if (empty($n['mine_read'])) $weeksUn[$w]++; }
}
$tile = fn(string $ic, string $l, string $v, string $note, string $cls, array $sp): string => preg_replace('~</div>$~', sl_phoneSpark($sp) . '</div>', sl_mxKpi($ic, $l, $v, $note, $cls));
?>
<?= sl_phoneTop('Notice board', '', ['back' => sl_route('Main')], sl_custMore('Notice board')) ?>
<main class="mx-body">
<?php if (!empty($d['flash'])): ?><div class="mx-ban ok" role="status"><i class="ic ic-sm i-check" aria-hidden="true"></i><span><?= h($d['flash']) ?></span></div><?php endif; ?>
<section class="mx-k c2">
<?= $tile('bell', 'Unread', sl_num($unread), $unread > 0 ? 'For you' : 'All read', $unread > 0 ? 'warn' : '', $weeksUn) ?>
<?= $tile('note', 'This month', sl_num($month), 'Notice' . ($month === 1 ? '' : 's'), '', $weeks) ?>
</section>
<form method="get" action="notice_board.php" class="mx-formcontents">
<div class="mx-srch"><label><i class="ic i-search" aria-hidden="true"></i><input type="search" name="q" value="<?= h($d['q'] ?? '') ?>" aria-label="Start typing to search" placeholder="Start typing to search" autocomplete="off" enterkeyhint="search"></label></div>
<div class="mx-two"><label class="mx-f"><small>From</small><input class="mx-in mx-inp" type="date" name="from" value="<?= h($d['from'] ?? '') ?>" onchange="this.form.submit()"></label><label class="mx-f"><small>To</small><input class="mx-in mx-inp" type="date" name="to" value="<?= h($d['to'] ?? '') ?>" onchange="this.form.submit()"></label></div>
</form>
<?php if ($rows): ?>
<section class="mx-card mx-list">
<?php foreach ($rows as $n): $un = empty($n['mine_read']); $isOpen = $open && (int) $open['id'] === (int) $n['id']; ?>
<a class="mx-row nd-nr<?= $un ? ' un' : '' ?>" href="notice_board.php?id=<?= (int) $n['id'] ?>"<?= $isOpen ? ' aria-current="true"' : '' ?>><span class="mx-li"><i class="ic <?= $n['file_name'] ? 'i-paperclip' : 'i-note' ?>" aria-hidden="true"></i></span><span class="mx-rm"><b><?php if ($un): ?><i class="nd-dot" aria-label="Unread"></i><?php endif; ?><?= h($n['heading']) ?></b><small><?= h(mb_strimwidth(nb_text((string) $n['body']), 0, 80, '…')) ?></small></span><span class="mx-rr"><span class="sl-pill <?= $un ? 'transit' : 'plain' ?>"><?= $un ? 'New' : 'Read' ?></span><small><?= h(sl_date($n['created_at'], 'j M')) ?></small></span></a>
<?php endforeach; ?>
</section>
<?php else: ?>
<?= sl_mxEmpty('note', ($d['q'] ?? '') !== '' || ($d['from'] ?? '') !== '' ? 'No notices match' : 'No notices yet', ($d['q'] ?? '') !== '' ? 'Try another word or widen the dates.' : 'Announcements from our team for you show up here.') ?>
<?php endif; ?>
<?php if ($open): ?>
<?= sl_mxSec('Opened notice') ?>
<section class="mx-card nd-pad nd-nb"><div class="nd-nbh"><b><?= h($open['heading']) ?></b><small><?= h(sl_date($open['created_at'], 'D j M Y, H:i')) ?><?= !empty($open['author']) ? ' · by ' . h($open['author']) : '' ?> · <?= h($d['to'] ?? '') ?></small></div>
<div class="nd-body"><?= nb_clean((string) $open['body']) ?></div>
<?php if (!empty($open['file_name'])): ?><a class="nd-att" href="notice_board.php?file=<?= (int) $open['id'] ?>" target="_blank" rel="noopener"><span class="mx-li"><i class="ic i-file" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($open['file_name']) ?></b><small>Open attachment</small></span><i class="ic ic-sm mx-ch i-download" aria-hidden="true"></i></a><?php endif; ?>
<div class="nd-rr"><i class="ic ic-sm i-check" aria-hidden="true"></i><span>Marked as read at <b><?= h(date('H:i')) ?></b> · the team can see you opened it</span></div></section>
<?php endif; ?>
<p class="mx-note">Notices also arrive by WhatsApp or e-mail, following your notification settings.</p>
<div class="mx-btns"><a class="mx-btn" href="<?= h(sl_route('CustomerNotifications')) ?>">Notification settings</a><a class="mx-btn sec" href="<?= h(sl_route('Main')) ?>">Back to home</a></div>
</main>
