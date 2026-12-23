<?php
/** Books, ledger: journals with their lines, and the lists of the ledger as tables. GET q, page, sel. */
require_once __DIR__ . '/_books_table.php';
$lists = ['journals' => ['book', 'Journals'], 'accounts' => ['layers', 'Chart of accounts'], 'transactions' => ['activity', 'Transactions'], 'register' => ['database', 'Register'], 'checks' => ['edit', 'Cheques'], 'budgets' => ['gauge', 'Budgets'], 'settings' => ['cog', 'Settings']];
$chips = '<nav class="chips" aria-label="Ledger lists">';
foreach ($lists as $k => [$ic, $t]) if (isset($bookPages[$k])) $chips .= '<a href="accounting.php?view=' . $k . '"' . ($k === $view ? ' class="on" aria-current="page"' : '') . '><i class="ic ic-sm i-' . $ic . '" aria-hidden="true"></i>' . $t . '</a>';
$chips .= '</nav>';
if ($view !== 'journals'):
    $key = ['accounts' => 'trial_balance', 'transactions' => 'recent', 'register' => 'general_ledger', 'checks' => 'cheques', 'budgets' => 'budget_actual'][$view] ?? '';
    $rows = [];
    if ($view === 'accounts') foreach (acc_financials($s, $from, $to) as $a) $rows[] = ['Code' => $a['code'], 'Account' => $a['name'], 'Type' => ucfirst($a['type']), 'Money in' => number_format($a['debit'] / 100, 2), 'Money out' => number_format($a['credit'] / 100, 2), 'Balance' => number_format($a['closing'] / 100, 2)];
    elseif ($key !== '') { try { $rows = acc_report($s, $key, $from, $to); } catch (Throwable $e) { $rows = []; } }
    if ($view === 'accounts' && $rows) $rows = array_map(function ($r) { return ['Code' => $r['Code'], 'Account' => $r['Account'], 'Type' => $r['Type'], 'Debit' => $r['Money in'], 'Credit' => $r['Money out'], 'Balance' => $r['Balance']]; }, $rows);
?>
<main class="tc fit"><?= $flash ?><?= $chips ?>
<section class="pn clip tm-rep" aria-label="<?= h($lists[$view][1] ?? 'Ledger') ?>"><div class="ph in"><h2><?= h($lists[$view][1] ?? 'Ledger') ?></h2><?php if ($view !== 'settings'): ?><small class="tm-m"><?= h(sl_date($from, 'j M') . ' to ' . sl_date($to, 'j M Y')) ?></small><?php endif; ?><?php if ($view === 'transactions' && !empty($d['pending_sync']) && !empty($can['post'])): ?><div style="width:220px"><?= $press('sync', 0, 'Post ' . sl_num($d['pending_sync']) . ' changes', 'refresh', 'pri') ?></div><?php endif; ?></div>
<?php if ($view === 'settings'): ?><div class="none" style="flex:1"><i class="ic i-monitor" aria-hidden="true"></i><b>Accounting settings open on a computer</b></div><?php else: ?><?= sl_tmTable($rows) ?><?php endif; ?></section></main>
<?php return; endif;
$q = trim((string) ($_GET['q'] ?? ''));
$show = in_array($_GET['show'] ?? '', ['draft', 'posted'], true) ? $_GET['show'] : 'all';
$w = '1=1'; $p = [];
if ($show !== 'all') { $w .= ' AND j.status = ?'; $p[] = $show; }
if ($q !== '') { $w .= ' AND (j.description LIKE ? OR j.id = ?)'; $p[] = "%$q%"; $p[] = (int) $q; }
$count = (int) $s->query("SELECT COUNT(*) FROM cdb_acc_journals j WHERE $w", $p)->fetchColumn();
$page = max(1, (int) ($_GET['page'] ?? 1)); $per = 40;
$js = $s->query("SELECT j.*, (SELECT SUM(l.debit) FROM cdb_acc_lines l WHERE l.journal_id = j.id) total FROM cdb_acc_journals j WHERE $w ORDER BY j.status = 'draft' DESC, j.entry_date DESC, j.id DESC LIMIT " . (($page - 1) * $per) . ", $per", $p)->fetchAll(PDO::FETCH_ASSOC);
$sel = (int) ($_GET['sel'] ?? 0) ?: (int) ($js[0]['id'] ?? 0);
$j = $sel ? $s->query("SELECT j.*, TRIM(CONCAT(COALESCE(u.fname,''),' ',COALESCE(u.lname,''))) maker, TRIM(CONCAT(COALESCE(p.fname,''),' ',COALESCE(p.lname,''))) poster FROM cdb_acc_journals j LEFT JOIN cdb_users u ON u.id = j.created_by LEFT JOIN cdb_users p ON p.id = j.posted_by WHERE j.id = ?", [$sel])->fetch(PDO::FETCH_ASSOC) : null;
$ls = $j ? $s->query('SELECT l.*, a.name, a.code FROM cdb_acc_lines l JOIN cdb_acc_accounts a ON a.id = l.account_id WHERE l.journal_id = ? ORDER BY l.debit DESC, l.id', [$sel])->fetchAll(PDO::FETCH_ASSOC) : [];
$undone = $j ? (bool) $s->query('SELECT 1 FROM cdb_acc_journals WHERE reversal_of = ?', [$sel])->fetchColumn() : false;
$manual = $j && str_starts_with((string) $j['source_key'], 'manual:') && $j['status'] === 'posted' && !$undone;
if ($j && !empty($can['post']) && $manual) $form('j-rev', 'Reverse this journal?', 'reverse', '<p class="tm-m">A second journal takes it back. Both stay on record.</p>' . sl_gIn('Date', 'date', 'date', $today) . sl_gIn('Why', 'reason', 'text', '', 'required maxlength="500"'), 'Reverse it', 'journals', $sel, ' bad');
$wd = ['draft' => ['Draft', 'wn', 'pending'], 'posted' => ['Posted', 'up', 'delivered'], 'void' => ['Void', '', 'plain']];
?>
<main class="tc fit"><?= $flash ?><?= $chips ?><div class="sp2">
<section class="pn tl" aria-label="Journals"><div class="top"><form method="get" action="accounting.php" role="search" data-tb-swap><span data-tb-part="lform" hidden><input type="hidden" name="view" value="journals"><?php if ($show !== 'all'): ?><input type="hidden" name="show" value="<?= h($show) ?>"><?php endif; ?></span><label class="srch"><i class="ic i-search" aria-hidden="true"></i><input type="search" name="q" value="<?= h($q) ?>" aria-label="Description or number" placeholder="Description or number" autocomplete="off" enterkeyhint="search"></label></form><div class="tm-pt" data-tb-part="lhead"><nav class="chips" aria-label="Which journals"><?php foreach (['all' => 'All', 'draft' => 'Drafts', 'posted' => 'Posted'] as $k => $t): ?><a data-tb-swap href="<?= h(sl_url(['show' => $k === 'all' ? null : $k, 'page' => null, 'sel' => null])) ?>"<?= $k === $show ? ' class="on" aria-current="true"' : '' ?>><?= $t ?></a><?php endforeach; ?></nav></div></div>
<div class="rows" data-tb-part="list"><?php foreach ($js as $x): $on = (int) $x['id'] === $sel; $z = $wd[$x['status']] ?? [ucfirst($x['status']), '', 'plain']; ?><a class="lr<?= $on ? ' on' : '' ?>"<?= $on ? ' aria-current="true"' : '' ?> href="<?= h(sl_url(['sel' => $x['id']])) ?>" data-tb-swap><span class="gi plain"><i class="ic i-<?= $x['reversal_of'] ? 'reply' : 'book' ?>" aria-hidden="true"></i></span><span class="tx"><b><?= h($x['description']) ?></b><small><?= h(sl_date($x['entry_date'], 'j M Y') . ' · ' . $x['id']) ?></small></span><span class="rt"><b><?= h(sl_phAcc((int) $x['total'])) ?></b><span class="<?= $z[1] ?>"><?= $z[0] ?></span></span></a><?php endforeach; ?><?php if (!$js): ?><div class="none"><i class="ic i-book" aria-hidden="true"></i><b><?= $q !== '' ? 'Nothing matches' : 'No journal here' ?></b></div><?php endif; ?></div><div class="tm-pt" data-tb-part="lpage"><?= sl_tabletPager($count, $per, $page) ?></div></section>
<section class="pn tm-pn" aria-label="Journal" data-tb-part="detail"><?php if (!$j): ?><div class="none" style="flex:1"><i class="ic i-book" aria-hidden="true"></i><b>No journal chosen</b></div><?php else: $z = $wd[$j['status']] ?? [ucfirst($j['status']), '', 'plain']; $tot = array_sum(array_map(fn($x) => (int) $x['debit'], $ls)); ?>
<div class="ph in"><?= $up ?><h2><?= h($j['description']) ?></h2><span class="sl-pill <?= $z[2] ?>"><?= $z[0] ?></span></div>
<div class="tm-d"><div><div class="tm-fig"><?= h(sl_phAcc($tot)) ?></div><small class="tm-m">Journal <?= (int) $j['id'] ?>, <?= h(sl_date($j['entry_date'], 'j M Y')) ?></small></div>
<table class="tbl tm-bills"><thead><tr><th>Account</th><th class="n">Debit</th><th class="n">Credit</th></tr></thead><tbody><?php foreach ($ls as $x): ?><tr><td><span class="tm-b"><b><?= h($x['name']) ?></b><small><?= h($x['code'] . ($x['memo'] ? ' · ' . $x['memo'] : '')) ?></small></span></td><td class="n"><?= $x['debit'] ? h(sl_phAcc((int) $x['debit'])) : '' ?></td><td class="n"><?= $x['credit'] ? h(sl_phAcc((int) $x['credit'])) : '' ?></td></tr><?php endforeach; ?></tbody></table>
<div class="kv"><div><small>Entered by</small><b><?= h($j['maker'] ?: 'The app') ?></b></div><div><small>Posted by</small><b><?= h($j['poster'] ?: ($j['status'] === 'posted' ? 'The app' : 'Nobody yet')) ?></b></div><?php if ($j['currency'] !== 'GHS'): ?><div><small>Entered in</small><b><?= h($j['currency'] . ' at ' . $j['exchange_rate']) ?></b></div><?php endif; ?><?php if ($j['reversal_of'] || $undone): ?><div><small>Reversal</small><b><?= $undone ? 'Taken back by another journal' : 'Takes back journal ' . (int) $j['reversal_of'] ?></b></div><?php endif; ?></div>
<?php if ($manual && !empty($can['post'])): ?><div class="rowx"><button type="button" class="tbtn bad" data-sheet="j-rev" aria-haspopup="dialog"><i class="ic i-reply" aria-hidden="true"></i>Reverse</button></div><?php endif; ?></div>
<?php if ($j['status'] === 'draft' && !empty($can['post'])): ?><div class="foot"><?= $press('post', $sel, 'Post this journal', 'check', 'red') ?></div><?php endif; ?><?php endif; ?></section>
</div></main>
