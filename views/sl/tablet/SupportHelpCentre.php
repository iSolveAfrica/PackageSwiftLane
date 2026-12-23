<?php
/** T-CHelp, answers (support.php?view=help): the articles and the chosen one beside them (sel). $d['help'] = sl_scHelpData() (GET q). */
include __DIR__ . '/_cust.php';
$slPhone['tab'] = 'Help';
$slPhone['scripts'][] = 'dataJs/sl/tablet/cust.js';
$hp = (array) ($d['help'] ?? []);
$q = (string) ($hp['q'] ?? '');
$list = (array) ($hp['hits'] ?? []);
$cats = (array) ($hp['categories'] ?? []);
$total = (int) ($hp['total'] ?? 0);
$one = $list[0] ?? null;
foreach ($list as $a) if ((int) $a['id'] === (int) ($_GET['sel'] ?? 0)) $one = $a;
$icon = function (string $c): string {
    $c = strtolower($c);
    foreach (['storage' => 'clock', 'invoice' => 'receipt', 'bill' => 'receipt', 'pay' => 'receipt', 'warehouse' => 'warehouse', 'prohibit' => 'ban', 'pickup' => 'calendar', 'deliver' => 'route', 'account' => 'user', 'ship' => 'box', 'custom' => 'shield'] as $k => $i) if (str_contains($c, $k)) return $i;
    return 'book';
};
$tabs = '<nav class="cu-sg" aria-label="Help"><a href="support.php">Ask</a><a href="support.php?view=requests">My requests</a><a class="on" aria-current="page" href="support.php?view=help">Answers</a></nav>';
?>
<?= sl_tabletTop('Help', $total ? sl_num($total) . ' answer' . ($total === 1 ? '' : 's') : 'No answers yet', $tabs . '<a class="tbtn pri" href="support.php?view=new" data-tb-pane><i class="ic i-plus" aria-hidden="true"></i>New request</a>') ?>
<main class="tc fit"><div class="sp2"><section class="pn tl" aria-label="Answers" data-tb-part="list"><div class="top"><form method="get" action="support.php" role="search" data-tb-swap><input type="hidden" name="view" value="help"><label class="srch"><i class="ic i-search" aria-hidden="true"></i><input type="search" name="q" value="<?= h($q) ?>" aria-label="Search answers" placeholder="Search answers" autocomplete="off" enterkeyhint="search"></label></form>
<?php if ($cats): ?><nav class="chips" aria-label="About"><a class="<?= $q === '' ? 'on' : '' ?>"<?= $q === '' ? ' aria-current="true"' : '' ?> href="support.php?view=help" data-tb-swap>All</a><?php foreach ($cats as $c): $on = strcasecmp($c, $q) === 0; ?><a class="<?= $on ? 'on' : '' ?>"<?= $on ? ' aria-current="true"' : '' ?> href="<?= h('support.php?view=help&q=' . rawurlencode($c)) ?>" data-tb-swap><?= h(ucfirst($c)) ?></a><?php endforeach; ?></nav><?php endif; ?></div>
<div class="rows" data-tb-scroll="kb"><?php foreach ($list as $a): $on = $one && $a['id'] === $one['id']; ?><a class="lr<?= $on ? ' on' : '' ?>"<?= $on ? ' aria-current="true"' : '' ?> href="<?= h(sl_url(['sel' => (int) $a['id']])) ?>" data-tb-swap><span class="gi"><i class="ic i-<?= $icon((string) $a['category']) ?>" aria-hidden="true"></i></span><span class="tx wr"><b><?= h($a['title']) ?></b><?php if ((string) $a['category'] !== ''): ?><small><?= h(ucfirst((string) $a['category'])) ?></small><?php endif; ?></span></a><?php endforeach; if (!$list): ?><div class="none"><i class="ic i-<?= $q !== '' ? 'search' : 'book' ?>" aria-hidden="true"></i><b><?= empty($d['ready']) ? 'Help is not open right now' : ($q !== '' ? 'No answer like that' : 'No answers yet') ?></b><a class="tbtn" href="<?= $q !== '' ? 'support.php?view=help' : 'support.php' ?>"><?= $q !== '' ? 'Show all' : 'Ask us' ?></a></div><?php endif; ?></div></section>
<section class="pn scr" aria-label="Answer" data-tb-part="detail"><?php if (!$one): ?><div class="none" style="flex:1"><i class="ic i-book" aria-hidden="true"></i><b>No answer chosen</b></div><?php else: ?>
<div class="cu-hd"><button type="button" class="mx-ib tb-up" data-tb-list aria-label="Back to the list"><i class="ic i-left" aria-hidden="true"></i></button><span class="gi cu-gl2"><i class="ic i-<?= $icon((string) $one['category']) ?>" aria-hidden="true"></i></span><div style="flex:1;min-width:0"><h2><?= h($one['title']) ?></h2><?php if ((string) $one['category'] !== ''): ?><div class="cu-mu" style="margin-top:4px"><?= h(ucfirst((string) $one['category'])) ?></div><?php endif; ?></div></div>
<div class="cu-kb"><?= nl2br(h(trim(strip_tags((string) $one['body'])))) ?></div>
<div class="cu-kbf"><div class="rowx wrapx" data-cu-vote="<?= (int) $one['id'] ?>"><b class="cu-h3" style="flex:1;min-width:140px">Was this helpful?</b><button type="button" class="tbtn" data-v="1"><i class="ic i-thumb" aria-hidden="true"></i>Yes</button><button type="button" class="tbtn" data-v="0"><i class="ic i-x" aria-hidden="true"></i>No</button></div><a class="tbtn pri wide" href="support.php"><i class="ic i-headset" aria-hidden="true"></i>Ask us</a></div><?php endif; ?></section></div></main>
