<?php
/**
 * Payments waiting to be checked (payments_verify.php, ajax/sl/pay_verify_ajax.php).
 * A customer or a colleague attaches a proof of payment to an invoice: it then has status_invoice 3 and a file. Status 3
 * without a file is only an overdue invoice (helpers/overdue_invoices.php) and is not listed here.
 */
require_once CDP_ROOT . '/helpers/finance_switch.php';
require_once CDP_ROOT . '/helpers/rbac.php';
require_once CDP_ROOT . '/helpers/ops_db.php';
require_once CDP_ROOT . '/views/sl/data/ops_common.php';

/** kind => [table, id column, prefix column, number column, label, cdb_notifications.shipping_type, permissions, detail route] */
function sl_pvKinds(): array
{
    return [
        'shipment' => ['cdb_add_order', 'order_id', 'order_prefix', 'order_no', 'Air shipment', 1, ['verify_payments'], 'ShipmentDetail'],
        'package' => ['cdb_customers_packages', 'order_id', 'order_prefix', 'order_no', 'Package', 4, ['verify_payments'], 'PackageDetail'],
        'consolidation' => ['cdb_consolidate', 'consolidate_id', 'c_prefix', 'c_no', 'Consolidation', 2, ['verify_consolidate_payment', 'verify_payments'], ''],
        'consolidation_packages' => ['cdb_consolidate_packages', 'consolidate_id', 'c_prefix', 'c_no', 'Consolidated packages', 5, ['verify_consolidate_package_payment', 'verify_payments'], ''],
    ];
}

/** Kinds the signed-in person may check. Customers, riders and agency logins: none. */
function sl_pvAllowed(User $user): array
{
    if (sl_userIs('client') || sl_userIs('driver') || cdp_roleRankById((int) $user->userlevel) < 2) return [];
    return array_filter(sl_pvKinds(), fn($k) => $user->cdp_hasPermission($k[6]));
}

/** Who attached the proof: the newest "has been paid" notice of this invoice, written by the upload itself. 0 = unknown. */
function sl_pvRecorder(int $type, int $id, ?string $paidAt): int
{
    if (!$paidAt) return 0;
    return (int) sl_scalar('SELECT user_id FROM cdb_notifications WHERE order_id = :o AND shipping_type = :t AND notification_date BETWEEN DATE_SUB(:p, INTERVAL 5 MINUTE) AND DATE_ADD(:p2, INTERVAL 5 MINUTE) ORDER BY notification_id LIMIT 1',
        [':o' => $id, ':t' => $type, ':p' => $paidAt, ':p2' => $paidAt], 0);
}

/** One waiting payment, or null when it is not waiting, not allowed or outside this person's branch. */
function sl_pvOne(User $user, string $kind, int $id): ?object
{
    $k = sl_pvAllowed($user)[$kind] ?? null;
    if (!$k || $id < 1) return null;
    [$t, $pk, $pre, $no] = $k;
    $r = sl_row("SELECT $pk AS id, CONCAT(COALESCE($pre,''), $no) AS track, total_order, sender_id, driver_id, agency, status_invoice, url_payment_attach, payment_date FROM $t WHERE $pk = :id", [':id' => $id]);
    return $r && sl_opsInScope($r) ? $r : null;
}

function sl_payVerifyData(User $user, Core $core): array
{
    $me = (int) $_SESSION['userid'];
    $scope = sl_opsScope('a');
    $rows = [];
    $bank = false;
    if (is_file(CDP_ROOT . '/helpers/accounting.php') && sl_tableExists('cdb_acc_bank_lines')) {
        require_once CDP_ROOT . '/helpers/accounting.php';
        $bank = acc_allowed($user, 'accounting_view');   // the bank statement belongs to accounting
    }
    $bankTo = $bank ? (string) sl_scalar('SELECT MAX(value_date) FROM cdb_acc_bank_lines') : '';
    foreach (sl_pvAllowed($user) as $kind => [$t, $pk, $pre, $no, $label, $type, , $route]) {
        $del = $t === 'cdb_add_order' ? ' AND a.is_deleted = 0' : '';
        foreach (sl_rows("SELECT a.$pk AS id, CONCAT(COALESCE(a.$pre,''), a.$no) AS track, a.$no AS num, a.total_order, a.sender_id, a.payment_date, a.notes, a.url_payment_attach, m.name_pay,
                TRIM(CONCAT(COALESCE(u.fname,''),' ',COALESCE(u.lname,''))) AS name FROM $t a LEFT JOIN cdb_users u ON u.id = a.sender_id LEFT JOIN cdb_met_payment m ON m.id = a.order_pay_mode
                WHERE a.status_invoice = 3 AND COALESCE(a.url_payment_attach,'') <> ''$del $scope ORDER BY a.payment_date LIMIT 200") as $r) {
            $by = sl_pvRecorder($type, (int) $r->id, $r->payment_date);
            $line = $bank ? sl_row('SELECT value_date, reference, amount FROM cdb_acc_bank_lines WHERE amount > 0 AND (reference LIKE :a OR description LIKE :b) ORDER BY id DESC LIMIT 1', [':a' => '%' . $r->num . '%', ':b' => '%' . $r->num . '%']) : null;
            $file = ltrim(str_replace('\\', '/', (string) $r->url_payment_attach), '/');
            $rows[] = ['kind' => $kind, 'id' => (int) $r->id, 'label' => $label, 'track' => $r->track, 'amount' => (float) $r->total_order, 'name' => $r->name ?: 'Customer', 'customer' => (int) $r->sender_id,
                'method' => str_replace('_', ' ', (string) $r->name_pay), 'at' => $r->payment_date, 'note' => trim((string) $r->notes), 'proof' => strpos($file, '..') === false ? 'assets/' . $file : '',
                'mine' => $by === $me, 'by' => $by === (int) $r->sender_id ? 'the customer' : ($by ? (string) sl_scalar("SELECT TRIM(CONCAT(COALESCE(fname,''),' ',COALESCE(lname,''))) FROM cdb_users WHERE id = :i", [':i' => $by]) : ''),
                'bank' => $line, 'nobank' => !$line && $bankTo !== '' && $r->payment_date && $bankTo >= substr((string) $r->payment_date, 0, 10), 'href' => $route !== '' ? sl_route($route, ['id' => (int) $r->id]) : ''];
        }
    }
    usort($rows, fn($a, $b) => strcmp((string) $a['at'], (string) $b['at']));
    // Checked today, from the activity log, limited to invoices this person may see.
    $done = ['n' => 0, 'sum' => 0.0];
    if (sl_tableExists('cdb_activity_log')) {
        foreach (sl_pvAllowed($user) as $kind => [$t, $pk]) {
            $r = sl_row("SELECT COUNT(*) AS n, COALESCE(SUM(a.total_order),0) AS s FROM $t a WHERE 1=1 $scope AND a.$pk IN (SELECT CAST(entity_id AS UNSIGNED) FROM cdb_activity_log WHERE action = 'confirm_payment' AND entity_type = :k AND created_at >= CURDATE())", [':k' => $kind]);
            $done['n'] += (int) ($r->n ?? 0); $done['sum'] += (float) ($r->s ?? 0);
        }
    }
    // Card and mobile money attempts the gateway has not answered yet (company wide, so not for one branch only).
    $ctx = function_exists('cdp_getAgencyContext') ? cdp_getAgencyContext() : ['is_restricted' => false];
    $wait = [];
    if (empty($ctx['is_restricted']) && $user->cdp_hasPermission('fs_check_payment') && sl_tableExists('cdb_fs_payment_intents')) {
        $wait = sl_rows("SELECT i.id, i.reference, i.amount_ghs, i.created_at, i.status, i.sender_id, TRIM(CONCAT(COALESCE(u.fname,''),' ',COALESCE(u.lname,''))) AS name FROM cdb_fs_payment_intents i LEFT JOIN cdb_users u ON u.id = i.sender_id
            WHERE i.status IN ('pending','processing') ORDER BY i.id DESC LIMIT 50");
    }
    return ['rows' => $rows, 'sum' => array_sum(array_column($rows, 'amount')), 'done' => $done, 'wait' => $wait, 'bank' => $bank, 'bankTo' => $bankTo];
}
