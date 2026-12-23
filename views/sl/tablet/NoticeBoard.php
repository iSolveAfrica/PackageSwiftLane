<?php
/**
 * T-Notices (notice_board.php): the notices, the open one, and who has read it. Same $d as the web page; without ?id the newest one is open.
 * Writing one is the page's own form (?new=1) in a side panel; deleting posts op=delete.
 */
require_once CDP_ROOT . '/helpers/notice_board.php';
include __DIR__ . '/_care.php';
$manage = !empty($d['manage']);
if (($d['mode'] ?? '') === 'new') { ?>
<?= sl_tabletTop('New notice', '', '', 'notice_board.php') ?><main class="tc fit"><section class="pn clip ca-frm"><?= sl_tabletFrame('notice', 'notice_board.php?new=1', 'New notice') ?></section></main>
<?php return; }
$all = $d['rows'];
usort($all, fn($a, $b) => strcmp($b['created_at'], $a['created_at']));
$isC = fn($n) => $n['audience'] === 'clients';
$sets = ['all' => $all, 'staff' => array_filter($all, fn($n) => !$isC($n)), 'customers' => array_filter($all, $isC), 'new' => array_filter($all, fn($n) => empty($n['mine_read']))];
$show = isset($sets[$_GET['show'] ?? '']) ? $_GET['show'] : 'all';
$rows = array_values($sets[$show]);
$n = ($d['mode'] ?? '') === 'view' ? $d['n'] : ($rows[0] ?? null);
$id = (int) ($n['id'] ?? 0);
$month = count(array_filter($all, fn($x) => substr((string) $x['created_at'], 0, 7) === date('Y-m')));
$people = []; $read = 0;
if ($n && $manage) {
    $target = nb_targets($n);
    foreach (nb_q("SELECT u.id, CONCAT(u.fname,' ',u.lname) name, r.read_at FROM cdb_users u LEFT JOIN cdb_notice_reads r ON r.user_id=u.id AND r.notice_id=? WHERE u.id IN (" . (implode(',', array_map('intval', $target)) ?: '0') . ') ORDER BY r.read_at IS NULL, r.read_at LIMIT 200', [$id])->fetchAll(PDO::FETCH_ASSOC) as $r) $people[] = $r;
    $readers = array_map('intval', nb_q('SELECT user_id FROM cdb_notice_reads WHERE notice_id=?', [$id])->fetchAll(PDO::FETCH_COLUMN));
    $read = count(array_intersect($target, $readers));
}
$pill = fn($x) => '<span class="sl-pill ' . ($isC($x) ? 'transit' : 'plain') . '">' . h(strtr(nb_toLabel($x, $d['depts']), ['Employees · Everyone' => 'All staff', 'Clients · Everyone' => 'All customers', 'Employees · ' => '', 'Clients · ' => ''])) . '</span>';
$link = fn($i) => 'notice_board.php?' . http_build_query(array_filter(['id' => $i, 'show' => $show === 'all' ? '' : $show, 'q' => $d['q'], 'from' => $d['from'], 'to' => $d['to']]));
$dated = $d['from'] !== '' || $d['to'] !== '';
sl_phoneSheet('dates', 'From and to', '<form class="v2-shb" method="get" action="notice_board.php">' . ca_keep(['q', 'show']) . '<div class="ca-f"><label class="fld">From<input type="date" name="from" value="' . h($d['from']) . '"></label><label class="fld">To<input type="date" name="to" value="' . h($d['to']) . '"></label></div><button type="submit" class="tbtn pri wide">Show notices</button><a class="tbtn wide" href="notice_board.php">Every date</a></form>');
?>
<?= sl_tabletTop('Notices', $month . ' this month' . ($sets['new'] ? ' · ' . count($sets['new']) . ' new for you' : ''), sl_tabletIcon('calendar', 'From and to', '', 'data-sheet="dates" aria-haspopup="dialog"', $dated ? 1 : 0) . ($manage ? (cdp_canExportData() ? '<a class="tbtn" href="' . h(sl_url(['export' => 'csv', 'id' => null])) . '" download><i class="ic i-download" aria-hidden="true"></i>Export</a>' : '') . '<a class="tbtn pri" href="notice_board.php?new=1" data-tb-pane><i class="ic i-plus" aria-hidden="true"></i>New notice</a>' : '')) ?>
<main class="tc fit"><?php if ($d['flash'] ?? ''): ?><div class="note ok" role="status"><i class="ic i-check" aria-hidden="true"></i><span><?= h($d['flash']) ?></span></div><?php endif; ?><div class="sp3">
<section class="pn tl" data-tb-part="list" aria-label="Notices"><div class="top"><?= ca_search('notice_board.php', 'Find a notice', $d['q'], ['show', 'from', 'to']) ?><?= ca_chips(array_merge([['all', 'All', count($all)]], $sets['staff'] ? [['staff', 'Staff', count($sets['staff'])], ['customers', 'Customers', count($sets['customers'])]] : [], [['new', 'New', count($sets['new'])]]), 'show', $show, 'Which notices', ['id', 'done'], 'all') ?></div>
<div class="rows" data-tb-scroll="rows"><?php foreach ($rows as $x): $on = (int) $x['id'] === $id; ?><a class="lr ca-nr<?= $on ? ' on' : '' ?>"<?= $on ? ' aria-current="true"' : '' ?> data-tb-swap href="<?= h($link((int) $x['id'])) ?>"><span class="tx wr"><b><?= h($x['heading']) ?></b><small><?= h(mb_strimwidth(nb_text($x['body']), 0, 90, '…')) ?></small><span class="rowx"><?= $pill($x) ?><small style="flex:none"><?= h(sl_date($x['created_at'], 'j M')) ?></small><?php if ($x['file_name']): ?><i class="ic ic-sm i-paperclip" aria-label="With a file"></i><?php endif; ?><?php if (empty($x['mine_read']) && !$on): ?><em class="push ca-nw">New</em><?php endif; ?></span></span></a><?php endforeach; ?><?php if (!$rows) echo ca_none('note', $d['q'] !== '' || $dated || $show !== 'all' ? 'Nothing matches' : 'No notices yet', '', $d['q'] !== '' || $dated || $show !== 'all' ? '<a class="tbtn" data-tb-swap href="notice_board.php">Show all</a>' : ''); ?></div></section>
<section class="pn clip" data-tb-part="detail" aria-label="Notice"<?= $n && empty($n['mine_read']) && ($d['mode'] ?? '') !== 'view' ? ' data-ca-read="notice_board.php?id=' . $id . '"' : '' ?>><?php if (!$n): echo ca_none('note', 'No notice chosen'); else: ?>
<div class="ca-h" style="border:0"><?= ca_up() ?><span class="av"><?= h(sl_initials($n['author'] ?: 'Admin')) ?></span><div class="ca-ht"><b><?= h($n['author'] ?: 'Admin') ?></b><small><?= h(sl_date($n['created_at'], 'j F, H:i')) ?></small></div><?= $pill($n) ?></div>
<div class="ca-sd scr ca-rd"><h2><?= h($n['heading']) ?></h2><div class="ca-rich"><?= $n['body'] !== '' ? nb_clean((string) $n['body']) : '' ?></div><?php if ($n['file_name']): ?><a class="ca-att" href="notice_board.php?file=<?= $id ?>" target="_blank" rel="noopener"><span class="gi"><i class="ic i-file" aria-hidden="true"></i></span><span class="tx"><b><?= h($n['file_name']) ?></b><small><?= !empty($n['file_size']) ? sl_num(ceil((int) $n['file_size'] / 1024)) . ' KB' : 'File' ?></small></span><i class="ic i-download" aria-hidden="true"></i></a><?php endif; ?></div>
<?php if ($manage): ?><form method="post" action="notice_board.php" class="ca-ft"><input type="hidden" name="_csrf_token" value="<?= h(cdp_csrf_token()) ?>"><input type="hidden" name="op" value="delete"><input type="hidden" name="id" value="<?= $id ?>"><button type="submit" class="tbtn bad" style="flex:none" data-sl-yes="Take it down" data-sl-confirm="Take this notice down? People no longer see it. This cannot be undone.">Take down</button></form><?php endif; endif; ?></section>
<section class="pn scr<?= $n && $manage ? '' : ' hid' ?>" data-tb-part="side" aria-label="Who has read it"><?php if ($n && $manage): $t = count($target); $pc = $t ? round(100 * $read / $t) : 0; ?><div class="ph in"><h2>Seen by <?= $read ?> of <?= $t ?></h2><b><?= $pc ?>%</b></div><div class="ca-sd" style="gap:4px"><span class="bar"><i class="g1" style="width:<?= $pc ?>%"></i></span>
<?php foreach ($people as $r): ?><div class="lr"><span class="av"><?= h(sl_initials($r['name'])) ?></span><span class="tx"><b><?= h($r['name']) ?></b><small><?= $r['read_at'] ? 'Read ' . h(sl_date($r['read_at'], 'j M, H:i')) : 'Not read yet' ?></small></span><i class="ic i-<?= $r['read_at'] ? 'check up' : 'clock wn' ?>" aria-hidden="true"></i></div><?php endforeach; ?><?php if (!$people) echo ca_none('users', 'Nobody is in this group'); ?></div><?php endif; ?></section></div></main>
