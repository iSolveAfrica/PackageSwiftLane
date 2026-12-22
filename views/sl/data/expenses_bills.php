<?php
/** Expenses and supplier bills for expenses_bills.php: the newest documents of any date, drafts and unpaid bills first. Amounts are in minor units (GHS). */
const SL_XB_EXPORT = 2000;

function sl_expBillsRows(PDO $db, int $limit = 300): array
{
    $q = $db->prepare("SELECT d.*, a.name AS account, r.status AS rebill, r.customer_id AS rebill_customer, TRIM(CONCAT(COALESCE(c.fname,''),' ',COALESCE(c.lname,''))) AS rebill_name,
            TRIM(CONCAT(COALESCE(u.fname,''),' ',COALESCE(u.lname,''))) AS maker
        FROM cdb_acc_documents d JOIN cdb_acc_accounts a ON a.id = d.expense_account LEFT JOIN cdb_acc_rebill r ON r.document_id = d.id LEFT JOIN cdb_users c ON c.id = r.customer_id LEFT JOIN cdb_users u ON u.id = d.created_by
        ORDER BY (d.status = 'draft') DESC, (d.kind = 'bill' AND d.status = 'posted' AND d.amount > d.paid) DESC, d.document_date DESC, d.id DESC LIMIT " . max(1, $limit));
    $q->execute();
    return $q->fetchAll(PDO::FETCH_ASSOC);
}

/** draft | pay | paid | void */
function sl_expBillsState(array $r): string
{
    if ($r['status'] === 'draft') return 'draft';
    if (in_array($r['status'], ['void', 'cancelled'], true)) return 'void';
    return $r['kind'] === 'bill' && (int) $r['paid'] < (int) $r['amount'] ? 'pay' : 'paid';
}

function sl_expBillsCsv(PDO $db): void
{
    require_once CDP_ROOT . '/helpers/activity_log.php';
    cdp_activityLog(['module' => 'finance', 'action' => 'accounting.expenses.export', 'label' => 'Exported expenses and bills', 'verb' => 'export', 'outcome' => 'success', 'summary' => 'Expenses and bills exported to CSV']);
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="expenses-bills-' . date('Ymd') . '.csv"');
    header('Cache-Control: private, no-store');
    $out = fopen('php://output', 'w');
    $put = fn(array $r) => fputcsv($out, array_map(fn($v) => preg_match('/^[=+\-@\t\r]/', (string) $v) ? "'" . $v : (string) $v, $r), ',', '"', '');
    $put(['Number', 'Type', 'Paid to', 'What for', 'Date', 'Due', 'Amount GHS', 'Paid GHS', 'State', 'Account', 'Entered by']);
    $word = ['draft' => 'Draft', 'pay' => 'To pay', 'paid' => 'Paid', 'void' => 'Void'];
    foreach (sl_expBillsRows($db, SL_XB_EXPORT) as $r) $put([$r['id'], ucfirst($r['kind']), $r['party'], $r['description'], $r['document_date'], $r['due_date'], number_format($r['amount'] / 100, 2, '.', ''), number_format($r['paid'] / 100, 2, '.', ''), $word[sl_expBillsState($r)], $r['account'], $r['maker']]);
    fclose($out);
}
