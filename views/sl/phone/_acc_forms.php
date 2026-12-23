<?php
/**
 * Accounting forms of the phone and the tablet (Accounting.php of both): panels that post the web forms' fields to accounting.php.
 * Uses $d (accounting.php), $can. Gives $bankOpt, $costOpt, $anyOpt, $today, $form, $amount, $docFields, $bankForms($statement), $docForms(), $docAct($document, $view).
 */
/* sheets with the web forms' fields: accounting.php checks the permission again and answers on the page */
$bankOpt = []; $costOpt = []; $anyOpt = []; $cost = [];
foreach ((array) $d['accounts'] as $a) {
    if (!$a['active']) continue;
    $t = $a['code'] . ' · ' . $a['name']; $anyOpt[$a['id']] = $t;
    if (in_array($a['detail_type'], ['bank', 'cash'], true)) $bankOpt[$a['id']] = $t;
    if (in_array($a['type'], ['expense', 'asset'], true)) { $costOpt[$a['id']] = $t; $cost[$a['id']] = $a['type'] === 'expense' ? 1 : 0; }
}
uksort($costOpt, fn($a, $b) => ($cost[$b] ?? 0) <=> ($cost[$a] ?? 0));
$today = date('Y-m-d');
$form = function (string $id, string $title, string $action, string $fields, string $button, string $to, int $row = 0, string $cls = '') use ($d): void {
    sl_phoneSheet($id, $title, '<form class="v2-shb" method="post" action="accounting.php?view=' . h($to) . '"><input type="hidden" name="' . h(cdp_csrf_param()) . '" value="' . h(cdp_csrf_token()) . '"><input type="hidden" name="action" value="' . h($action) . '"><input type="hidden" name="id" value="' . $row . '"><input type="hidden" name="request_key" value="' . h((string) $d['request_key']) . '">'
        . $fields . '<div class="mx-btns"><button type="submit" class="mx-btn' . $cls . '">' . h($button) . '</button></div></form>');
};
$amount = fn(string $l = 'Amount in GH₵', string $v = '', string $min = 'min="0.01"') => sl_gIn($l, 'amount', 'number', $v, 'required step="0.01" inputmode="decimal" ' . $min);
$docFields = fn(string $kind) => '<input type="hidden" name="kind" value="' . $kind . '">' . sl_gIn($kind === 'bill' ? 'Supplier' : 'Paid to', 'party', 'text', '', 'required maxlength="160"') . sl_gIn('What it is for', 'description', 'text', '', 'required maxlength="500"')
    . '<div class="mx-two">' . $amount('Amount') . sl_gSel('Currency', 'currency', ['GHS' => 'GH₵', 'USD' => 'US$'], 'GHS') . '</div><div class="mx-two">' . sl_gIn('Date', 'date', 'date', $today) . sl_gIn($kind === 'bill' ? 'Due' : 'Due or paid', 'due', 'date', $today) . '</div>'
    . sl_gSel('Expense account', 'account', $costOpt, '', 'Choose') . ($kind === 'expense' ? sl_gSel('Paid from', 'bank', $bankOpt, '', 'Choose') : '<input type="hidden" name="bank" value="0">');
$bankForms = function (?array $stmt) use ($can, $form, $amount, $bankOpt, $anyOpt, $today): void {
    if (($can['bank'] ?? false) && $bankOpt) {
        $form('bk-csv', 'Import a statement', 'bank_import', sl_gSel('Bank account', 'bank', $bankOpt) . '<label class="mx-f"><small>CSV file</small><div class="mx-in"><input type="file" accept=".csv,text/csv" data-bank-csv></div></label>' . sl_gIn('CSV lines', 'csv', 'area', '', 'required placeholder="date,reference,description,amount"') . '<p class="mx-note">First line: date,reference,description,amount. Money in is positive, money out negative. A line with a reference you already have is not added twice.</p>', 'Import the lines', 'banking');
        $form('bk-add', 'Add bank transaction', 'bank_add', sl_gSel('Bank account', 'bank', $bankOpt) . '<div class="mx-two">' . sl_gIn('Date', 'date', 'date', $today) . $amount('Amount in GH₵', '', '') . '</div>' . sl_gIn('Bank reference', 'reference', 'text', '', 'required maxlength="160"') . sl_gIn('Description', 'description', 'text', '', 'required maxlength="500"') . '<p class="mx-note">Use a minus sign for money that left the account.</p>', 'Add the transaction', 'banking');
        $form('bk-stmt', 'New statement', 'statement', sl_gSel('Bank account', 'bank', $bankOpt) . '<div class="mx-two">' . sl_gIn('Start', 'start', 'date', date('Y-m-01')) . sl_gIn('End', 'end', 'date', $today) . '</div><div class="mx-two">' . sl_gIn('Opening GH₵', 'opening', 'number', '', 'required step="0.01" inputmode="decimal"') . sl_gIn('Closing GH₵', 'closing', 'number', '', 'required step="0.01" inputmode="decimal"') . '</div>', 'Save the statement', 'reconcile');
        $form('bk-rule', 'New banking rule', 'rule', sl_gIn('Description contains', 'contains_text', 'text', '', 'required maxlength="160"') . sl_gSel('Direction', 'direction', ['deposit' => 'Money in', 'withdraw' => 'Money out']) . sl_gSel('File it under', 'account', $anyOpt, '', 'Choose') . sl_gIn('Priority, lower runs first', 'priority', 'number', '100', 'required min="0" step="1" inputmode="numeric"'), 'Save the rule', 'rules');
        if ($stmt && $stmt['status'] !== 'completed') $form('bk-rec', 'Complete reconciliation?', 'reconcile', '<p class="mx-note">' . h($stmt['name'] . ', ' . sl_date($stmt['start_date'], 'j M') . ' – ' . sl_date($stmt['end_date'], 'j M Y')) . '. The opening balance plus the matched lines must equal the closing balance; a completed statement can no longer be changed.</p>', 'Complete reconciliation', 'reconcile', (int) $stmt['id']);
    }
    if (($can['post'] ?? false) && count($bankOpt) > 1) $form('bk-move', 'Transfer money', 'transfer', sl_gSel('From', 'bank', $bankOpt, '', 'Choose') . sl_gSel('To', 'account', $bankOpt, '', 'Choose') . '<div class="mx-two">' . $amount() . sl_gIn('Date', 'date', 'date', $today) . '</div>' . sl_gIn('Note or reference', 'description', 'text', '', 'required maxlength="500"'), 'Post the transfer', 'transfers');
};
$docForms = function () use ($form, $docFields): void {
        $form('ex-new', 'New expense', 'document', $docFields('expense'), 'Save for approval', 'expenses');
        $form('bl-new', 'New bill', 'document', $docFields('bill'), 'Save for approval', 'bills');
        $form('ex-csv', 'Import expenses', 'expenses_import', '<label class="mx-f"><small>CSV file</small><div class="mx-in"><input type="file" accept=".csv,text/csv" data-bank-csv></div></label>' . sl_gIn('CSV lines', 'csv', 'area', '', 'required placeholder="reference,payee,date,due_date,…"') . '<p class="mx-note g-ell">First line: reference,payee,date,due_date, description,amount,currency, account_code,bank_code. Every line needs its own reference.</p>', 'Import the expenses', 'expenses');
};
/* what can be done with one document: approve a draft, pay an approved bill */
$docAct = function (array $x, string $to) use ($can, $form, $bankOpt, $amount, $today): string {
    if (!($can['post'] ?? false)) return '';
    $what = '<p class="mx-note">' . h(($x['party'] !== '' ? $x['party'] . ' · ' : '') . $x['description'] . ' · ' . sl_phAcc((int) $x['amount'])) . '</p>';
    if ($x['status'] === 'draft') { $form('doc-' . (int) $x['id'], $x['kind'] === 'bill' ? 'Approve this bill?' : 'Approve this expense?', 'approve', $what . '<p class="mx-note">It is posted to the books in ' . h($x['account']) . '.</p>', 'Approve and post', $to, (int) $x['id']); return 'doc-' . (int) $x['id']; }
    if ($x['kind'] === 'bill' && $x['status'] === 'posted' && (int) $x['paid'] < (int) $x['amount'] && $bankOpt) { $form('doc-' . (int) $x['id'], 'Pay this bill', 'pay', $what . sl_gSel('Pay from', 'bank', $bankOpt, '', 'Choose') . '<div class="mx-two">' . $amount('Amount in GH₵', number_format(((int) $x['amount'] - (int) $x['paid']) / 100, 2, '.', '')) . sl_gIn('Date', 'date', 'date', $today) . '</div>', 'Record the payment', $to, (int) $x['id']); return 'doc-' . (int) $x['id']; }
    return '';
};
