<?php
/** T-CHelp, my requests (support.php?view=requests): the list, with the chosen request (support.php?t=ID) beside it. */
include __DIR__ . '/_cust.php';
$slPhone['tab'] = 'Help';
$q = (array) $d['req'];
$n = (array) $q['counts'];
$list = (array) $q['tickets'];
$pill = ['ok' => 'delivered', 'am' => 'pending', 'bad' => 'overdue', 'gr' => 'plain'];
$new = isset($d['new']); // the empty form beside the list (SupportRequestNew.php)
$sel = $new ? 0 : (int) ($list[0]['id'] ?? 0);
$tabs = '<nav class="cu-sg" aria-label="Help"><a href="support.php">Ask</a><a class="on" aria-current="page" href="support.php?view=requests">My requests</a><a href="support.php?view=help">Answers</a></nav>';
?>
<?= sl_tabletTop('Help', $n['waiting'] ? sl_num($n['waiting']) . ' wait' . ((int) $n['waiting'] === 1 ? 's' : '') . ' for your answer' : ($n['open'] ? sl_num($n['open']) . ' open' : 'Nothing open'), $tabs . ($new ? '' : '<a class="tbtn pri" href="support.php?view=new" data-tb-pane><i class="ic i-plus" aria-hidden="true"></i>New request</a>')) ?>
<main class="tc fit"><div class="sp2"><section class="pn tl" aria-label="My requests" data-tb-part="list"><div class="top"><nav class="chips" aria-label="Which requests"><?php foreach ([['all', 'All'], ['open', 'Open'], ['waiting', 'Your turn'], ['solved', 'Solved']] as [$k, $l]): $on = $q['filter'] === $k; ?><a class="<?= $on ? 'on' : '' ?>"<?= $on ? ' aria-current="true"' : '' ?> href="<?= h(sl_url(['f' => $k])) ?>"><?= $l ?><?= $n[$k] ? '<em>' . sl_num($n[$k]) . '</em>' : '' ?></a><?php endforeach; ?></nav></div>
<div class="rows" data-tb-scroll="rq"><?php foreach ($list as $t): $on = (int) $t['id'] === $sel; ?><a class="lr<?= $on ? ' on' : '' ?>"<?= $on ? ' aria-current="true"' : '' ?> href="support.php?t=<?= (int) $t['id'] ?>" data-tb-frame="rq" aria-label="<?= h($t['subject']) ?>"><span class="gi"><i class="ic i-<?= $t['about'] !== '' ? 'box' : 'message' ?>" aria-hidden="true"></i></span><span class="tx"><b><?= h($t['subject']) ?></b><small><?= h($t['about'] !== '' ? $t['about'] : $t['category']) ?></small><span class="rowx" style="margin-top:7px"><span class="sl-pill <?= $pill[$t['cls']] ?? 'transit' ?>"><?= h($t['status']) ?></span><small style="margin:0"><?= h($t['last']) ?></small><?php if (!empty($t['newReply'])): ?><i class="cu-un" role="img" aria-label="New reply"></i><?php endif; ?></span></span></a><?php endforeach; if (!$list): ?>
<div class="none"><i class="ic i-message" aria-hidden="true"></i><b><?= $q['filter'] === 'all' ? 'No requests yet' : 'Nothing here' ?></b><a class="tbtn" href="support.php">Ask a question</a></div><?php endif; ?></div></section>
<?php if ($new): ?><?= sl_tabletFrame('rq', $newUrl, 'New request') ?><?php elseif ($sel): ?><?= sl_tabletFrame('rq', 'support.php?t=' . $sel, 'Request') ?><?php else: ?><section class="pn"><div class="none" style="flex:1"><i class="ic i-message" aria-hidden="true"></i><b>No request chosen</b></div></section><?php endif; ?></div></main>
