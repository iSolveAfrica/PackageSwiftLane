<?php
/** Books, expenses: expenses and supplier bills in one list, the chosen one with what may be done to it, and costs to bill to customers. GET show, q, sel. */
require_once CDP_ROOT . '/views/sl/data/expenses_bills.php';
require_once CDP_ROOT . '/helpers/export_guard.php';
$docs = sl_expBillsRows((new Conexion())->dbh);
$today = date('Y-m-d');
$is = ['all' => fn($r) => true, 'draft' => fn($r) => sl_expBillsState($r) === 'draft', 'pay' => fn($r) => sl_expBillsState($r) === 'pay', 'expense' => fn($r) => $r['kind'] === 'expense', 'bill' => fn($r) => $r['kind'] === 'bill', 'billable' => fn($r) => $r['rebill'] === 'eligible' && sl_expBillsState($r) !== 'void', 'void' => fn($r) => sl_expBillsState($r) === 'void'];
$show = isset($is[$_GET['show'] ?? '']) ? $_GET['show'] : ($view === 'bills' ? 'bill' : 'all');
$c = $m = [];
foreach ($is as $k => $f) { $x = array_filter($docs, $f); $c[$k] = count($x); $m[$k] = array_sum(array_map(fn($r) => (int) $r['amount'] - ($k === 'pay' ? (int) $r['paid'] : 0), $x)); }
$late = count(array_filter($docs, fn($r) => sl_expBillsState($r) === 'pay' && $r['due_date'] < $today));
$q = mb_strtolower(trim((string) ($_GET['q'] ?? '')));
$rows = array_values(array_filter($docs, fn($r) => $is[$show]($r) && ($q === '' || str_contains(mb_strtolower($r['party'] . ' ' . $r['description'] . ' ' . $r['account']), $q))));
$sel = (int) ($_GET['sel'] ?? 0) ?: (int) ($rows[0]['id'] ?? 0);
$r = null; foreach ($docs as $x) if ((int) $x['id'] === $sel) $r = $x;
$state = function (array $r) use ($today): array { $s = sl_expBillsState($r); return $s === 'draft' ? ['To approve', 'wn', 'pending'] : ($s === 'void' ? ['Void', '', 'plain'] : ($s === 'paid' ? ['Paid', 'up', 'delivered'] : ($r['due_date'] < $today ? ['Late', 'dn', 'overdue'] : [(int) $r['paid'] > 0 ? 'Part paid' : 'To pay', 'wn', 'pending']))); };
$pick = fn(array $o) => array_filter($o, fn($x, $k) => $x[1] > 0 || $k === $show || $k === array_key_first($o), ARRAY_FILTER_USE_BOTH);
$tiles = sl_tabletFilters([
    ['receipt', 'Expenses and bills', $pick(['all' => ['All', $c['all'], 'Expenses and bills'], 'expense' => ['Expenses', $c['expense'], 'Expenses'], 'bill' => ['Supplier bills', $c['bill'], 'Supplier bills'], 'void' => ['Void', $c['void'], 'Void']])],
    ['clock', 'To approve', ['draft' => ['To approve', $c['draft'], 'To approve', $c['draft'] ? ['dollar', sl_phAcc($m['draft']), 'wn'] : null]]],
    ['file', 'Bills to pay', ['pay' => ['To pay', $c['pay'], 'To pay', $c['pay'] ? ['dollar', sl_phAcc($m['pay']) . ($late ? ', ' . $late . ' late' : ''), $late ? 'dn' : ''] : null]]],
    ['reply', 'To bill to customers', ['billable' => ['For customers', $c['billable'], 'To bill to customers', $c['billable'] ? ['dollar', sl_phAcc($m['billable'])] : null]]],
], 'show', $show);
$acts = '';
if ($r) {
    $s0 = sl_expBillsState($r); $id = (int) $r['id'];
    $what = '<p class="tm-m">' . h($r['party'] . ', ' . sl_phAcc((int) $r['amount'])) . '</p>';
    $doc = $docAct($r, $view === 'bills' ? 'bills' : 'expenses');
    $why = sl_gIn('Why', 'reason', 'text', '', 'required maxlength="500"');
    $more1 = [];
    if ($s0 === 'draft' && $canPrep) {
        $form('xb-edit', 'Change this ' . $r['kind'], 'document_edit', '<input type="hidden" name="kind" value="' . h($r['kind']) . '">' . sl_gIn($r['kind'] === 'bill' ? 'Supplier' : 'Paid to', 'party', 'text', (string) $r['party'], 'required maxlength="160"') . sl_gIn('What it is for', 'description', 'text', (string) $r['description'], 'required maxlength="500"')
            . '<div class="mx-two">' . $amount('Amount', number_format($r['source_minor'] / 100, 2, '.', '')) . sl_gSel('Currency', 'currency', ['GHS' => 'GH₵', 'USD' => 'US$'], (string) $r['currency']) . '</div><div class="mx-two">' . sl_gIn('Date', 'date', 'date', (string) $r['document_date']) . sl_gIn('Due', 'due', 'date', (string) $r['due_date']) . '</div>'
            . sl_gSel('Goes under', 'account', $costOpt, (string) $r['expense_account'], 'Choose') . ($r['kind'] === 'expense' ? sl_gSel('Paid from', 'bank', $bankOpt, (string) $r['bank_account'], 'Choose') : '<input type="hidden" name="bank" value="0">'), 'Save changes', 'expenses', $id);
        $form('xb-cancel', 'Cancel this draft?', 'document_cancel', $what . $why, 'Cancel the draft', 'expenses', $id, ' bad');
        $more1 = [['xb-edit', 'edit', 'Edit', ''], ['xb-cancel', 'x', 'Cancel the draft', 'bad']];
    } elseif ($s0 !== 'void' && $s0 !== 'draft') {
        if ($r['kind'] === 'expense' && $canPrep && $r['rebill'] !== 'billed') {
            if ($r['rebill'] === 'eligible') { $form('xb-unbill', 'Stop billing this customer?', 'rebill_unmark', $what, 'Stop billing', 'expenses', $id, ' bad'); $more1[] = ['xb-unbill', 'user', 'Stop billing ' . $r['rebill_name'], '']; }
            else {
                $cust = [];
                foreach (sl_rows('SELECT id, fname, lname, locker FROM cdb_users WHERE userlevel = 1 AND active = 1 ORDER BY fname, lname LIMIT 3000') as $u) $cust[(int) $u->id] = trim($u->fname . ' ' . $u->lname) . ($u->locker ? ' · ' . $u->locker : '');
                $form('xb-rebill', 'Bill to a customer', 'rebill_mark', $what . sl_gSel('Customer', 'customer', $cust, '', 'Choose'), 'Add it', 'expenses', $id);
                $more1[] = ['xb-rebill', 'user', 'Bill to a customer', ''];
            }
        }
        if (!empty($can['post']) && ($r['kind'] === 'expense' || (int) $r['paid'] === 0)) { $form('xb-void', 'Void this?', 'document_void', $what . sl_gIn('Date', 'date', 'date', $today) . $why, 'Void it', 'expenses', $id, ' bad'); $more1[] = ['xb-void', 'x', 'Void', 'bad']; }
    }
    if ($s0 === 'void' && $r['rebill'] === 'eligible' && $canPrep) { $form('xb-unbill', 'Stop billing this customer?', 'rebill_unmark', $what, 'Stop billing', 'expenses', $id, ' bad'); $more1[] = ['xb-unbill', 'user', 'Stop billing ' . $r['rebill_name'], '']; }
    foreach ($more1 as [$sh, $ic, $lb, $cl]) $acts .= '<button type="button" class="tbtn ' . $cl . '" data-sheet="' . $sh . '" aria-haspopup="dialog"><i class="ic i-' . $ic . '" aria-hidden="true"></i>' . h($lb) . '</button>';
}
$cats = array_slice(array_values(array_filter((array) $dash['categories'], fn($c) => (int) $c['amount'] > 0)), 0, 6);
?>
<main class="tc fit"><?= $flash ?><?= $tiles ?><div class="sp3 tm-cost">
<section class="pn tl" aria-label="Expenses and bills"><div class="top"><form method="get" role="search" action="<?= h(sl_self()) ?>" data-tb-swap><span data-tb-part="lform" hidden><?php if ($show !== 'all'): ?><input type="hidden" name="show" value="<?= h($show) ?>"><?php endif; if (isset($_GET['view'])): ?><input type="hidden" name="view" value="<?= h($view) ?>"><?php endif; ?></span><label class="srch"><i class="ic i-search" aria-hidden="true"></i><input type="search" name="q" value="<?= h((string) ($_GET['q'] ?? '')) ?>" aria-label="Name or what for" placeholder="Name or what for" autocomplete="off" enterkeyhint="search"></label></form><div class="tm-pt" data-tb-part="lhead"><div class="rowx" style="min-height:44px;padding:0 4px"><span class="tm-m"><?= sl_num(count($rows)) ?> shown</span><?php if ($docs && cdp_canExportData()): ?><a class="push lk-all" href="expenses_bills.php?export=csv" download>Download</a><?php endif; ?></div></div></div>
<div class="rows" data-tb-part="list"><?php foreach ($rows as $x): $on = (int) $x['id'] === $sel; [$w, $t] = $state($x); ?><a class="lr<?= $on ? ' on' : '' ?>"<?= $on ? ' aria-current="true"' : '' ?> href="<?= h(sl_url(['sel' => $x['id']])) ?>" data-tb-swap><span class="gi plain"><i class="ic i-<?= $x['kind'] === 'bill' ? 'file' : 'receipt' ?>" aria-hidden="true"></i></span><span class="tx"><b><?= h($x['party'] ?: $x['description']) ?></b><small><?= h($x['description']) ?></small></span><span class="rt"><b><?= h(sl_phAcc((int) $x['amount'])) ?></b><span class="<?= $t ?>"><?= h($w) ?></span></span></a><?php endforeach; ?>
<?php if (!$rows): ?><div class="none"><i class="ic i-receipt" aria-hidden="true"></i><b><?= $q !== '' ? 'Nothing matches' : 'Nothing here' ?></b></div><?php endif; ?></div></section>
<section class="pn tm-pn" aria-label="Expense or bill" data-tb-part="detail"><?php if (!$r): ?><div class="none" style="flex:1"><i class="ic i-receipt" aria-hidden="true"></i><b>Nothing chosen</b></div><?php else: [$w, , $pc] = $state($r); ?>
<div class="ph in"><?= $up ?><h2><?= h($r['party'] ?: $r['description']) ?></h2><span class="sl-pill <?= $pc ?>"><?= h($w) ?></span></div>
<div class="tm-d"><div><div class="tm-fig"><?= h(sl_phAcc((int) $r['amount'])) ?></div><small class="tm-m"><?= h($r['description']) ?></small></div>
<div class="kv"><div><small><?= $r['kind'] === 'bill' ? 'Bill date' : 'Date' ?></small><b><?= h(sl_date($r['document_date'], 'j M Y')) ?></b></div><?php if ($r['kind'] === 'bill'): ?><div><small>Pay before</small><b class="<?= $w === 'Late' ? 'dn' : '' ?>"><?= h(sl_date($r['due_date'], 'j M Y')) ?></b></div><div><small>Paid so far</small><b><?= h(sl_phAcc((int) $r['paid'])) ?></b></div><div><small>Left</small><b><?= h(sl_phAcc(max(0, (int) $r['amount'] - (int) $r['paid']))) ?></b></div><?php endif; ?><div><small>Goes under</small><b><?= h($r['account']) ?></b></div><div><small>Entered by</small><b><?= h($r['maker'] ?: 'Not known') ?></b></div><?php if ($r['currency'] !== 'GHS'): ?><div><small>Entered as</small><b><?= h($r['currency'] . ' ' . number_format($r['source_minor'] / 100, 2)) ?></b></div><?php endif; ?><?php if ($r['rebill']): ?><div><small><?= $r['rebill'] === 'billed' ? 'Billed to' : 'To bill to' ?></small><b><?= h($r['rebill_name']) ?></b></div><?php endif; ?></div>
<?php if ($acts !== ''): ?><div class="rowx wrapx" style="gap:10px"><?= $acts ?></div><?php endif; ?></div>
<?php if ($doc !== ''): ?><div class="foot"><button type="button" class="tbtn red wide" data-sheet="<?= h($doc) ?>" aria-haspopup="dialog"><i class="ic i-<?= $s0 === 'draft' ? 'check' : 'dollar' ?>" aria-hidden="true"></i><?= $s0 === 'draft' ? 'Approve' : 'Pay this bill' ?></button></div><?php endif; ?><?php endif; ?></section>
<section class="pn tm-pn" aria-label="Where it went" data-tb-part="side"><div class="ph in tm-w"><h2>Where it went</h2></div><div class="tm-d tm-w" style="padding-top:0"><small class="tm-m"><?= h(sl_date($from, 'j M') . ' to ' . sl_date($to, 'j M Y')) ?></small><?php if ($cats): ?><div class="pc"><?= sl_phoneSquareRows(array_map(fn($x) => [$x['name'], max(0, (int) $x['amount']), '', 1, sl_phAcc((int) $x['amount'])], $cats)) ?></div><?php else: ?><div class="none"><i class="ic i-chart" aria-hidden="true"></i><b>Nothing posted yet</b></div><?php endif; ?></div>
<?php if ($c['billable'] && !empty($can['post'])): ?><div class="foot"><?= $press('rebill_run', 0, 'Bill customers ' . sl_phAcc($m['billable'], true), 'send', 'pri', '<input type="hidden" name="date" value="' . $today . '">') ?></div><?php endif; ?></section>
</div></main>
