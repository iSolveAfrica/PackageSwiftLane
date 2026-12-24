<?php
/**
 * Manual payments of one air shipment (cdb_charges_order), used by ajax/accounts_receivable/*.
 * Reading needs view_receivable_accounts; adding, changing and deleting need a payment permission
 * and staff rank. Every row is reached through its shipment, inside the user's branch, and the
 * balance is always worked out here, never taken from the browser.
 */
require_once __DIR__ . '/ajax_guard.php';
require_once __DIR__ . '/querys.php';
require_once __DIR__ . '/activity_log.php';
require_once __DIR__ . '/money_guard.php';

const CDP_CHARGE_WRITE_PERMS = ['manage_account_payments', 'fs_record_payment', 'verify_payments'];

/** 403 unless the caller may record payments. */
function cdp_chargesRequireWrite(): void
{
    require_staff();
    require_permission(CDP_CHARGE_WRITE_PERMS);
}

function cdp_chargesCanWrite($user): bool
{
    return cdp_roleRankById((int) $user->userlevel) >= 2 && $user->cdp_hasPermission(CDP_CHARGE_WRITE_PERMS);
}

/** The shipment, or null when it does not exist or is another branch's. */
function cdp_chargesOrder(int $orderId)
{
    return cdp_ajaxScopedRecord('cdb_add_order', $orderId);
}

/** One payment row whose shipment the user may see, or null. */
function cdp_chargesRow(int $chargeId)
{
    if ($chargeId <= 0) {
        return null;
    }
    $row = cdp_getChargePrint($chargeId)['data'] ?? null;
    return $row && cdp_chargesOrder((int) $row->order_id) ? $row : null;
}

/** Paid so far on a shipment, leaving out one row (the one being edited). */
function cdp_chargesPaid(int $orderId, int $except = 0): float
{
    $db = new Conexion;
    $db->cdp_query('SELECT COALESCE(SUM(total), 0) AS paid FROM cdb_charges_order WHERE order_id = :o AND id_charge <> :c');
    $db->bind(':o', $orderId);
    $db->bind(':c', $except);
    $db->cdp_execute();
    $r = $db->cdp_registro();
    return round((float) ($r->paid ?? 0), 2);
}

/**
 * Add ($chargeId = 0) or change a payment. Returns an error text for the person, or '' when saved.
 * $once is the add form's one-time value: the same form sent twice is saved once.
 */
function cdp_chargesSave(int $orderId, int $chargeId, string $amount, int $method, string $notes, string $once = ''): string
{
    $amount = trim($amount);
    if (!is_numeric($amount) || !is_finite((float) $amount) || round((float) $amount, 2) <= 0) {
        return 'Enter an amount above 0.';
    }
    $total = round((float) $amount, 2);
    $me = (int) $_SESSION['userid'];
    $db = new Conexion;
    try {
        $repeat = cdp_txRun($db, function () use ($db, $orderId, $chargeId, $total, $method, $notes, $once, $me) {
            if (cdp_onceClaim($db, 'charge_add', $me, $once, [$orderId, $total, $method, $notes]) !== null) {
                return true;
            }
            // hold the shipment row, so two payments sent together cannot both fit the same balance
            $db->cdp_query('SELECT total_order FROM cdb_add_order WHERE order_id = :id AND is_deleted = 0 FOR UPDATE');
            $db->bind(':id', $orderId);
            $db->cdp_execute();
            $order = $db->cdp_registro();
            if (!$order) {
                throw new CdpRefused('Shipment not found. Refresh the page and try again.');
            }
            $balance = round((float) $order->total_order - cdp_chargesPaid($orderId, $chargeId), 2);
            if ($total > $balance) {
                throw new CdpRefused('The amount is more than the balance (' . number_format(max(0, $balance), 2) . '). Enter that amount or less.');
            }
            $data = ['total' => $total, 'payment_type' => $method, 'notes' => $notes];
            $ok = $chargeId > 0
                ? cdp_updateCharges($data + ['charge_id' => $chargeId])
                : cdp_insertCharges($data + ['order_id' => $orderId, 'user' => (int) $_SESSION['userid']]);
            if (!$ok) {
                throw new RuntimeException('charge not saved');
            }
            cdp_chargesSyncInvoice($orderId);
            if ($total >= $balance) {
                cdp_clearForDelivery($orderId, $me); // paid in full: it may be handed over
            }
            return false;
        });
        if ($repeat) {
            return '';
        }
    } catch (Throwable $e) {
        return cdp_failText($e, 'charges save');
    }
    cdp_chargesLog($chargeId > 0 ? 'update' : 'create', $orderId, $chargeId, $total);
    return '';
}

/** Delete a payment (a database trigger keeps a copy in the recycle bin). Returns '' or an error text. */
function cdp_chargesDelete($charge): string
{
    $db = new Conexion;
    try {
        cdp_txRun($db, function () use ($charge) {
            if (!cdp_deleteCharge(['id' => (int) $charge->id_charge])) {
                throw new RuntimeException('charge not deleted');
            }
            cdp_chargesSyncInvoice((int) $charge->order_id);
        });
    } catch (Throwable $e) {
        return cdp_failText($e, 'charges delete');
    }
    cdp_chargesLog('delete', (int) $charge->order_id, (int) $charge->id_charge, (float) $charge->total);
    return '';
}

/**
 * Invoice status after a change: 1 paid, 2 pending, 23 unpaid once the due date has passed. Only
 * shipments on payment terms (order_payment_method > 1), as before; the list used to do this when viewed.
 */
function cdp_chargesSyncInvoice(int $orderId): void
{
    $db = new Conexion;
    $db->cdp_query('SELECT total_order, due_date, order_payment_method FROM cdb_add_order WHERE order_id = :id');
    $db->bind(':id', $orderId);
    $db->cdp_execute();
    $o = $db->cdp_registro();
    if (!$o || (int) $o->order_payment_method <= 1) {
        return;
    }
    $due = strtotime((string) $o->due_date);
    $status = round((float) $o->total_order - cdp_chargesPaid($orderId), 2) <= 0 ? 1 : ($due && date('Ymd') > date('Ymd', $due) ? 23 : 2);
    $db->cdp_query('UPDATE cdb_add_order SET status_invoice = :s WHERE order_id = :id');
    $db->bind(':s', $status);
    $db->bind(':id', $orderId);
    cdp_mustExecute($db);
}

function cdp_chargesLog(string $verb, int $orderId, int $chargeId, float $total): void
{
    $o = cdp_ajaxScopedRecord('cdb_add_order', $orderId);
    $track = $o ? $o->order_prefix . $o->order_no : '#' . $orderId;
    $what = ['create' => 'recorded', 'update' => 'changed', 'delete' => 'deleted'][$verb];
    cdp_activityLog([
        'module' => 'finance', 'verb' => $verb, 'action' => 'charge.' . $verb, 'outcome' => 'ok',
        'entity_type' => 'shipment', 'entity_id' => $orderId, 'entity_label' => $track,
        'summary' => $what . ' a payment of ' . number_format($total, 2) . ' on shipment ' . $track,
        'meta' => ['charge_id' => $chargeId, 'order_id' => $orderId, 'amount' => $total],
    ]);
}
