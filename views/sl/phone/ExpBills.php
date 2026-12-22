<?php
/**
 * M-ExpBills: expenses and bills in one list (expenses_bills.php). $d = accounting.php's own data. Every form posts
 * accounting.php's action and fields; what a person may do follows $d['can'] (accounting_prepare, accounting_post).
 */
require_once __DIR__ . '/_na_more.php';
require_once __DIR__ . '/_g.php';
$slPhone['tab'] = 'Menu';
$slPhone['scripts'][] = 'dataJs/sl/phone/n.js';
$s = $d['service'];
$rows = sl_expBillsRows((new Conexion())->dbh);
$can = $d['can'];
require_once CDP_ROOT . '/helpers/export_guard.php';
$canExp = cdp_canExportData();   // exports are for administrators
$tab = in_array($_GET['tab'] ?? '', ['draft', 'pay', 'void'], true) ? $_GET['tab'] : 'all';
$ghs = fn($m) => 'GH₵' . number_format((int) $m / 100, 2);
$today = date('Y-m-d');
$bank = []; $cost = [];
foreach ((array) $d['accounts'] as $a) {
    if (!$a['active']) continue;
    if (in_array($a['detail_type'], ['bank', 'cash'], true)) $bank[$a['id']] = $a['name'];
    elseif ($a['type'] === 'expense' && $a['detail_type'] !== 'discount') $cost[$a['id']] = $a['name'];
}
foreach ((array) $d['accounts'] as $a) if ($a['active'] && $a['type'] === 'asset' && !isset($bank[$a['id']])) $cost[$a['id']] = $a['name'];
$mayPrep = !empty($can['prepare']) && $cost && $bank;
$mayPost = !empty($can['post']);
$g = ['all' => $rows, 'draft' => [], 'pay' => [], 'void' => []];
$sum = ['draft' => 0, 'pay' => 0]; $late = 0;
foreach ($rows as $r) { $st = sl_expBillsState($r); if (isset($g[$st])) $g[$st][] = $r; if ($st === 'draft') $sum['draft'] += (int) $r['amount']; if ($st === 'pay') { $sum['pay'] += (int) $r['amount'] - (int) $r['paid']; if ($r['due_date'] < $today) $late++; } }
$form = fn(string $id, string $title, string $action, string $fields, string $button, string $cls = '') => sl_phoneSheet($id, $title, '<form class="v2-shb" method="post" action="' . h('expenses_bills.php' . ($tab !== 'all' ? '?tab=' . $tab : '')) . '"><input type="hidden" name="' . h(cdp_csrf_param()) . '" value="' . h(cdp_csrf_token()) . '"><input type="hidden" name="action" value="' . $action . '"><input type="hidden" name="id" value="0"><input type="hidden" name="request_key" value="' . h((string) $d['request_key']) . '">' . $fields . '<div class="mx-btns"><button type="submit" class="mx-btn' . $cls . '">' . $button . '</button></div></form>');
$docFields = fn(string $kind) => '<input type="hidden" name="kind" value="' . $kind . '">' . sl_gIn($kind === 'bill' ? 'Supplier' : 'Paid to', 'party', 'text', '', 'required maxlength="160"') . sl_gIn('What it is for', 'description', 'text', '', 'required maxlength="500"')
    . '<div class="mx-two">' . sl_gIn('Amount', 'amount', 'number', '', 'required min="0.01" step="0.01" inputmode="decimal"') . sl_gSel('Currency', 'currency', ['GHS' => 'GH₵', 'USD' => 'US$'], 'GHS') . '</div>'
    . '<div class="mx-two">' . sl_gIn($kind === 'bill' ? 'Bill date' : 'Date paid', 'date', 'date', $today) . sl_gIn($kind === 'bill' ? 'Pay before' : 'Due', 'due', 'date', $today) . '</div>'
    . sl_gSel('Goes under', 'account', $cost, '', 'Choose') . ($kind === 'expense' ? sl_gSel('Paid from', 'bank', $bank, '', 'Choose') : '<input type="hidden" name="bank" value="0">');
if ($mayPrep) {
    foreach (['expense' => 'expense', 'bill' => 'bill'] as $k => $l) {
        $form('xb-new-' . $k, 'New ' . $l, 'document', $docFields($k), 'Save for approval');
        $form('xb-edit-' . $k, 'Change this ' . $l, 'document_edit', $docFields($k), 'Save changes');
    }
    $form('xb-cancel', 'Cancel this draft?', 'document_cancel', '<p class="mx-note">It moves to Voided and stays on record.</p>' . sl_gIn('Why', 'reason', 'text', '', 'required maxlength="500"'), 'Cancel the draft', ' bad');
    $cust = '';
    foreach (sl_rows('SELECT id, fname, lname, locker FROM cdb_users WHERE userlevel = 1 AND active = 1 ORDER BY fname, lname LIMIT 3000') as $c) $cust .= '<option value="' . (int) $c->id . '">' . h(trim($c->fname . ' ' . $c->lname) . ($c->locker ? ' · ' . $c->locker : '')) . '</option>';
    $form('xb-rebill', 'Bill to a customer', 'rebill_mark', '<label class="mx-f"><small>Customer</small><div class="mx-in sel"><select name="customer" required><option value="">Choose</option>' . $cust . '</select><i class="ic ic-sm i-down" aria-hidden="true"></i></div></label><p class="mx-note">It is added to the customer at the next billing run.</p>', 'Add it');
    $form('xb-unbill', 'Stop billing this customer?', 'rebill_unmark', '<p class="mx-note">The expense stays, and the customer is not billed for it.</p>', 'Stop billing', ' bad');
}
if ($mayPost) {
    $form('xb-approve', 'Approve and post?', 'approve', '<section class="mx-card mx-kv" data-xb-kv></section><p class="mx-note">It is posted to the books. After that it can only be voided, not changed.</p>', 'Approve and post');
    $form('xb-void', 'Void this?', 'document_void', '<p class="mx-note">The record stays and a correcting entry reverses it.</p>' . sl_gIn('Date', 'date', 'date', $today) . sl_gIn('Why', 'reason', 'text', '', 'required maxlength="500"'), 'Void it', ' bad');
    if ($bank) $form('xb-pay', 'Pay this bill', 'pay', '<section class="mx-card mx-kv" data-xb-kv></section>' . sl_gIn('Amount in GH₵', 'amount', 'number', '', 'required min="0.01" step="0.01" inputmode="decimal"') . sl_gSel('Pay from', 'bank', $bank, '', 'Choose') . sl_gIn('Date', 'date', 'date', $today), 'Record the payment');
}
if ($mayPrep) sl_phoneSheet('xb-new', 'What are you adding?', sl_phoneSheetRow(['icon' => 'receipt', 'label' => 'Expense', 'sub' => 'Money already spent', 'attrs' => 'data-sheet="xb-new-expense" aria-haspopup="dialog"']) . sl_phoneSheetRow(['icon' => 'file', 'label' => 'Bill', 'sub' => 'Something to pay later', 'attrs' => 'data-sheet="xb-new-bill" aria-haspopup="dialog"']) . '<p class="mx-note n-pad">To bill a customer for a cost, approve the expense first, then open it.</p>');
$pill = function (array $r) use ($today): string {
    $st = sl_expBillsState($r);
    if ($st === 'draft') return sl_pill('Draft', 'transit');
    if ($st === 'void') return sl_pill('Void', 'plain');
    if ($st === 'paid') return sl_pill('Paid', 'delivered');
    return $r['due_date'] < $today ? sl_pill('Late', 'overdue') : sl_pill((int) $r['paid'] > 0 ? 'Part paid' : 'To pay', 'transit');
};
$line = function (array $r) use ($today): string {
    $st = sl_expBillsState($r);
    if ($st === 'draft') return 'waiting for approval';
    if ($st === 'void') return $r['journal_id'] ? 'voided and reversed' : 'draft cancelled';
    if ($st === 'pay') return ((int) $r['paid'] > 0 ? 'part paid · ' : '') . ($r['due_date'] < $today ? 'was due ' : 'due ') . sl_date($r['due_date'], 'j M');
    return 'paid' . ($r['kind'] === 'expense' ? ' ' . sl_date($r['document_date'], 'j M') : '') . ($r['rebill'] === 'eligible' ? ' · to bill ' . $r['rebill_name'] : ($r['rebill'] === 'billed' ? ' · billed to ' . $r['rebill_name'] : ''));
};
/* one action sheet per document, with only what this person may do to it now */
foreach ($rows as $r) {
    $st = sl_expBillsState($r); $a = '';
    $j = h(json_encode(['id' => (int) $r['id'], 'party' => $r['party'], 'description' => $r['description'], 'amount' => number_format($r['source_minor'] / 100, 2, '.', ''), 'currency' => $r['currency'], 'date' => $r['document_date'], 'due' => $r['due_date'], 'account' => (int) $r['expense_account'], 'bank' => (int) $r['bank_account'], 'left' => number_format(($r['amount'] - $r['paid']) / 100, 2, '.', ''), 'total' => $ghs($r['amount'])], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG));
    $row = fn(string $sheet, string $icon, string $label, string $sub, bool $bad = false) => sl_phoneSheetRow(['icon' => $icon, 'label' => $label, 'sub' => $sub, 'bad' => $bad, 'attrs' => 'data-xb="' . $sheet . '" data-xb-row="' . $j . '" aria-haspopup="dialog"']);
    if ($st === 'draft') {
        if ($mayPost) $a .= $row('xb-approve', 'check', 'Approve and post', 'Puts it in the books');
        if ($mayPrep) $a .= $row('xb-edit-' . $r['kind'], 'edit', 'Edit', 'Only while it is a draft') . $row('xb-cancel', 'x', 'Cancel the draft', 'It stays on record', true);
    } elseif ($st !== 'void') {
        if ($st === 'pay' && $mayPost && $bank) $a .= $row('xb-pay', 'dollar', 'Pay this bill', $ghs($r['amount'] - $r['paid']) . ' left');
        if ($r['kind'] === 'expense' && $mayPrep && $r['rebill'] !== 'billed') $a .= $r['rebill'] === 'eligible' ? $row('xb-unbill', 'user', 'Stop billing ' . $r['rebill_name'], 'Not billed yet') : $row('xb-rebill', 'user', 'Bill to a customer', 'Added at the next billing run');
        if ($mayPost && ($r['kind'] === 'expense' || (int) $r['paid'] === 0)) $a .= $row('xb-void', 'x', 'Void', 'Keeps the record and reverses it', true);
    }
    $kv = fn($ic, $l, $v) => $v === '' ? '' : sl_gKv($ic, $l, h($v));
    sl_phoneSheet('xb-' . (int) $r['id'], ucfirst($r['kind']) . ' · ' . $ghs($r['amount']), '<div class="v2-shb"><section class="mx-card mx-kv">' . $kv('user', $r['kind'] === 'bill' ? 'Supplier' : 'Paid to', $r['party']) . $kv('edit', 'What for', $r['description']) . $kv('calendar', 'Date', sl_date($r['document_date'], 'j M Y')) . ($r['kind'] === 'bill' ? $kv('clock', 'Pay before', sl_date($r['due_date'], 'j M Y')) : '') . ($r['currency'] !== 'GHS' ? $kv('globe', 'Entered as', $r['currency'] . ' ' . number_format($r['source_minor'] / 100, 2)) : '') . $kv('layers', 'Goes under', $r['account']) . $kv('user', 'Entered by', $r['maker']) . sl_gKv('check', 'State', $pill($r)) . '</section></div>' . $a);
}
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-n.css')) ?>">
<?= sl_phoneTop('Expenses and bills', '', ['back' => 'accounting.php'], na_more([['icon' => 'chart', 'label' => 'Financial reports', 'href' => 'accounting_reports.php'], ['icon' => 'book', 'label' => 'Accounting', 'href' => 'accounting.php']], false)) ?>
<main class="mx-body">
<?php if (!empty($d['error'])): ?><div class="mx-ban bad" role="alert"><i class="ic ic-sm i-alert" aria-hidden="true"></i><span><?= h((string) $d['error']) ?></span></div><?php endif; ?>
<?php if (!empty($d['notice'])): ?><div class="mx-ban ok" role="status"><i class="ic ic-sm i-check" aria-hidden="true"></i><span><?= h((string) $d['notice']) ?></span></div><?php endif; ?>
<section class="mx-k c2" aria-label="Totals">
<?= sl_gKpi('clock', 'To approve', $ghs($sum['draft']), ['note' => count($g['draft']) . ' draft' . (count($g['draft']) === 1 ? '' : 's'), 'tone' => $g['draft'] ? 'warn' : '']) ?>
<?= sl_gKpi('file', 'To pay', $ghs($sum['pay']), ['note' => $late ? $late . ' late' : count($g['pay']) . ' bill' . (count($g['pay']) === 1 ? '' : 's'), 'tone' => $late ? 'down' : '']) ?>
</section>
<div class="mx-seg" role="tablist" aria-label="Expenses and bills" data-v2-tabs><?php foreach (['all' => 'All', 'draft' => 'Drafts ' . count($g['draft']), 'pay' => 'To pay ' . count($g['pay']), 'void' => 'Voided'] as $k => $l): ?><button type="button" role="tab" id="xb-t-<?= $k ?>" aria-controls="xb-p-<?= $k ?>" aria-selected="<?= $k === $tab ? 'true' : 'false' ?>"<?= $k === $tab ? ' class="on"' : '' ?>><?= $l ?></button><?php endforeach; ?></div>
<?php $none = ['all' => ['Nothing recorded yet', 'Fuel, rent, repairs and supplier bills show here.'], 'draft' => ['No drafts', 'What you add waits here until somebody approves it.'], 'pay' => ['Nothing to pay', 'Approved bills wait here until they are paid.'], 'void' => ['Nothing voided', 'Voided and cancelled records stay here.']];
foreach ($g as $k => $list): ?>
<div role="tabpanel" id="xb-p-<?= $k ?>" aria-labelledby="xb-t-<?= $k ?>"<?= $k === $tab ? '' : ' hidden' ?>>
<?php if (!$list): ?><?= sl_phoneState($k === 'pay' ? 'file' : 'receipt', $none[$k][0], $none[$k][1]) ?><?php else: ?>
<section class="mx-card mx-list n-wrap"><?php foreach ($list as $r): ?><button type="button" class="mx-row" data-sheet="xb-<?= (int) $r['id'] ?>" aria-haspopup="dialog"><span class="mx-li"><i class="ic i-<?= $r['status'] === 'void' ? 'x' : ($r['kind'] === 'bill' ? 'file' : 'receipt') ?>" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($r['kind'] === 'bill' ? $r['party'] : $r['description']) ?></b><small><?= h($ghs($r['amount']) . ' · ' . $line($r)) ?></small></span><span class="mx-rr"><?= $pill($r) ?></span></button><?php endforeach; ?></section><?php endif; ?>
</div>
<?php endforeach; ?>
<div class="mx-btns"><?php if ($mayPrep): ?><button type="button" class="mx-btn" data-sheet="xb-new" aria-haspopup="dialog"><i class="ic ic-sm i-plus" aria-hidden="true"></i>New</button><?php endif; ?><?php if ($rows && $canExp): ?><a class="mx-btn sec" href="expenses_bills.php?export=csv" download><i class="ic ic-sm i-download" aria-hidden="true"></i>Export</a><?php endif; ?></div>
<?php if ($rows && $canExp): ?><p class="mx-note">An export holds up to <?= number_format(SL_XB_EXPORT) ?> rows.<?= count($rows) >= 300 ? ' This screen shows the newest 300.' : '' ?></p><?php endif; ?>
</main>
