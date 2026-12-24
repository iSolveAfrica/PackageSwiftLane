<?php
/**
 * M-CTickets "My requests" (support.php?view=requests&f=all|open|waiting|solved): this customer's
 * cdb_cs_tickets (views/sl/data/support_customer.php, sl_scRequestsData). Filters are links; the FAB opens
 * support.php?view=new; a card opens support.php?t=ID.
 */
$rq = (array) ($d['req'] ?? []);
$list = (array) ($rq['tickets'] ?? []);
$n = (array) ($rq['counts'] ?? ['all' => 0, 'open' => 0, 'waiting' => 0, 'solved' => 0]);
$f = (string) ($rq['filter'] ?? 'all');
require_once __DIR__ . '/_cmore.php';
$slPhone['tab'] = 'Menu';
$cmShare = 'My support requests';
$sub = $n['all'] > 0 ? sl_num($n['all']) . ' request' . ($n['all'] === 1 ? '' : 's') . ($n['waiting'] > 0 ? ' · ' . sl_num($n['waiting']) . ' wait' . ($n['waiting'] === 1 ? 's' : '') . ' on you' : '') : 'Nothing open';
$chip = function (string $k, string $label, int $c) use ($f): string {
    $on = $f === $k;
    return '<a role="radio" aria-checked="' . ($on ? 'true' : 'false') . '" class="' . ($on ? 'on' : '') . '" href="' . h(sl_url(['f' => $k])) . '">' . h($label) . ($c > 0 ? ' ' . sl_num($c) : '') . '</a>';
};
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-cust-parcels.css')) ?>">
<?= sl_phoneTop('My requests', $sub, ['back' => 'support.php'], sl_custMore($cmShare)) ?>
<main class="mx-body fabend">
<nav class="b3-ls" aria-label="Sections"><a href="support.php">Chat</a><a class="on" href="support.php?view=requests" aria-current="page">My requests</a><a href="support.php?view=help">Help</a></nav>
<div class="b3-chs" role="radiogroup" aria-label="Filter"><?= $chip('all', 'All', (int) $n['all']) . $chip('open', 'Open', (int) $n['open']) . $chip('waiting', 'Waiting on you', (int) $n['waiting']) . $chip('solved', 'Solved', (int) $n['solved']) ?></div>
<?php if (empty($d['ready'])): ?>
<?= sl_mxEmpty('alert', 'Requests are not available right now', 'Please try again in a few minutes.') ?>
<?php elseif (!$list): ?>
<?= $f === 'all'
    ? sl_mxEmpty('ticket', 'No requests yet', 'Ask a question in the chat, or open a request about a parcel, a bill or your account.', 'New request', 'support.php?view=new')
    : sl_mxEmpty('ticket', 'Nothing here', ['open' => 'No open request right now.', 'waiting' => 'No request is waiting on you.', 'solved' => 'No solved request yet.'][$f], 'Show all', sl_url(['f' => 'all'])) ?>
<?php endif; ?>
<?php foreach ($list as $t): ?>
<a class="b3-tk" href="<?= h('support.php?t=' . (int) $t['id']) ?>"><div class="b3-tkh"><span class="mono">#<?= h($t['ref']) ?></span><span class="b3-st <?= h($t['cls']) ?>"><?= h($t['status']) ?></span></div>
<b><?= h($t['subject']) ?></b><div class="b3-tkm"><span><?php if ($t['about'] !== ''): ?><i class="ic ic-sm i-box" aria-hidden="true"></i><?= h($t['about']) ?><?php else: ?><i class="ic ic-sm i-tag" aria-hidden="true"></i><?= h($t['category']) ?><?php endif; ?></span><span><?php if (!empty($t['newReply'])): ?><i class="b3-dot" aria-label="New reply"></i><?php endif; ?><?= h($t['last']) ?></span></div>
</a>
<?php endforeach; ?>
<?php if ($list): ?><p class="b3-cap">We reply here<?= trim((string) ($d['cfg']['hours'] ?? '')) !== '' ? ' ' . h($d['cfg']['hours']) : '' ?>. A solved request can be reopened by replying to it.</p><?php endif; ?>
</main>
<a class="mx-fab" href="support.php?view=new" aria-label="New request"><i class="ic i-plus" aria-hidden="true"></i></a>
