<?php
// ============================================================================
// Customer self-service payments — intent lifecycle.
//
// An INTENT (cdb_fs_payment_intents) is an attempt to pay; a PAYMENT
// (cdb_fs_payments) is confirmed money. Intents are deliberately kept in their
// own table because every money aggregate in the app sums cdb_fs_payments
// without filtering gateway_status — an unpaid row in there would read as cash
// received across the Financial Sheet, Overview, AR and the dashboards.
//
// Lifecycle:
//   cdp_fsCreateIntent()   pending    — checkout started, amount is SERVER-computed
//   cdp_fsCompleteIntent() processing — claimed by exactly one completer
//                          success    — Paystack verified it; promoted to a payment
//                          failed     — gateway says not paid
//
// Two independent callers race to complete an intent: the customer's browser
// coming back from Paystack, and Paystack's webhook. Both call
// cdp_fsCompleteIntent(); the atomic claim below guarantees only one of them
// ever inserts the payment and clears the packages.
// ============================================================================

require_once(__DIR__ . '/fs_gateways.php');
require_once(__DIR__ . '/fs_status.php');

require_once __DIR__ . '/money_guard.php';

if (!function_exists('cdp_fsLogPaymentEvent')) {
    /**
     * Append to the payment audit trail. Append-only and never fatal: an event
     * we cannot write must not take down the payment path that triggered it.
     *
     * This trail is what lets staff answer "what happened to this payment?"
     * without opening the Paystack dashboard.
     */
    function cdp_fsLogPaymentEvent(array $e)
    {
        try {
            $db = new Conexion;
            $db->cdp_query("INSERT INTO cdb_fs_payment_events
                                (payment_id, reference, source, event, old_status, new_status,
                                 amount_ghs, message, payload, actor_id, created_at)
                            VALUES
                                (:pid, :ref, :src, :evt, :old, :new,
                                 :amt, :msg, :pay, :actor, NOW())");
            $db->bind(':pid', isset($e['payment_id']) ? (int) $e['payment_id'] : null);
            $db->bind(':ref', $e['reference'] ?? null);
            $db->bind(':src', (string) ($e['source'] ?? 'unknown'));
            $db->bind(':evt', $e['event'] ?? null);
            $db->bind(':old', $e['old_status'] ?? null);
            $db->bind(':new', $e['new_status'] ?? null);
            $db->bind(':amt', isset($e['amount_ghs']) ? (float) $e['amount_ghs'] : null);
            $db->bind(':msg', isset($e['message']) ? mb_substr((string) $e['message'], 0, 255) : null);
            $db->bind(':pay', isset($e['payload']) ? mb_substr((string) $e['payload'], 0, 4000) : null);
            $db->bind(':actor', isset($e['actor_id']) ? (int) $e['actor_id'] : null);
            $db->cdp_execute();
        } catch (Throwable $ex) {
            // Trail table not migrated yet, or a write failed — never fatal.
        }
    }
}

if (!function_exists('cdp_fsApplyPaymentStatus')) {
    /**
     * Record what the gateway now says about an EXISTING payment, and deal with
     * the consequences if that changes whether we hold the money.
     *
     * The dangerous transition is success -> reversed (refund or chargeback,
     * which can land days later). Policy set by the user:
     *   - the money stops counting immediately, in every case;
     *   - packages that have NOT yet gone out lose their clearance, so nothing
     *     ships against money we no longer have;
     *   - packages already delivered keep clearance (revoking it would just
     *     create a "not cleared but delivered" contradiction) and are flagged
     *     instead — the customer simply owes again.
     *
     * @return array{changed:bool,old:string,new:string,revoked:int,delivered:int}
     */
    function cdp_fsApplyPaymentStatus($paymentId, $newStatus, array $opts = [])
    {
        $paymentId = (int) $paymentId;
        $db = new Conexion;

        $db->cdp_query("SELECT * FROM cdb_fs_payments WHERE id = :id LIMIT 1");
        $db->bind(':id', $paymentId);
        $row = $db->cdp_registro();
        if (!$row) {
            return ['changed' => false, 'old' => '', 'new' => '', 'revoked' => 0, 'delivered' => 0];
        }

        $old = (string) $row->gateway_status;
        $new = strtolower(trim((string) $newStatus));
        $detail = $opts['detail'] ?? [];

        $wasMoney = cdp_fsStatusIsMoney($old, (string) $row->mode);
        $isMoney  = cdp_fsStatusIsMoney($new, (string) $row->mode);

        // Store everything the gateway told us, whether or not the status moved.
        try {
            $db->cdp_query("UPDATE cdb_fs_payments SET
                                gateway_status     = :st,
                                gateway_raw_status = COALESCE(:raw, gateway_raw_status),
                                gateway_response   = COALESCE(:resp, gateway_response),
                                gateway_channel    = COALESCE(:chan, gateway_channel),
                                gateway_currency   = COALESCE(:cur, gateway_currency),
                                gateway_fees_ghs   = COALESCE(:fees, gateway_fees_ghs),
                                gateway_customer   = COALESCE(:cust, gateway_customer),
                                gateway_paid_at    = COALESCE(:paid, gateway_paid_at),
                                gateway_payload    = COALESCE(:pay, gateway_payload),
                                gateway_checked_at = NOW(),
                                reversed_at    = CASE WHEN :st2 = 'reversed' AND reversed_at IS NULL
                                                      THEN NOW() ELSE reversed_at END,
                                reversal_reason = CASE WHEN :st3 = 'reversed'
                                                       THEN COALESCE(:rr, reversal_reason) ELSE reversal_reason END
                            WHERE id = :id");
            $db->bind(':st', $new);
            $db->bind(':st2', $new);
            $db->bind(':st3', $new);
            $db->bind(':raw', $detail['raw_status'] ?? null);
            $db->bind(':resp', !empty($detail['response']) ? $detail['response'] : null);
            $db->bind(':chan', !empty($detail['channel']) ? $detail['channel'] : null);
            $db->bind(':cur', !empty($detail['currency']) ? $detail['currency'] : null);
            $db->bind(':fees', isset($detail['fees']) && $detail['fees'] !== null ? (float) $detail['fees'] : null);
            $db->bind(':cust', !empty($detail['customer']) ? $detail['customer'] : null);
            $db->bind(':paid', !empty($detail['paid_at']) ? date('Y-m-d H:i:s', strtotime($detail['paid_at'])) : null);
            $db->bind(':pay', isset($opts['payload']) ? mb_substr((string) $opts['payload'], 0, 4000) : null);
            $db->bind(':rr', $opts['message'] ?? null);
            $db->bind(':id', $paymentId);
            $db->cdp_execute();
        } catch (Throwable $e) {
            return ['changed' => false, 'old' => $old, 'new' => $old, 'revoked' => 0, 'delivered' => 0];
        }

        $revoked = 0;
        $delivered = 0;

        // Money we had, and now do not: pull clearance from anything still here.
        if ($wasMoney && !$isMoney) {
            $oids = json_decode((string) $row->cleared_orders, true);
            $oids = is_array($oids) ? array_values(array_unique(array_map('intval', $oids))) : [];
            if ($oids) {
                $in = implode(',', $oids);
                // 8 = Delivered, 15 = Picked up — already with the customer.
                $db->cdp_query("SELECT order_id, status_courier FROM cdb_add_order
                                WHERE order_id IN ($in) AND fs_cleared_for_delivery = 1");
                $db->cdp_execute();
                foreach ((array) $db->cdp_registros() as $o) {
                    if (in_array((int) $o->status_courier, [8, 15], true)) {
                        $delivered++;
                        continue;
                    }
                    $db->cdp_query("UPDATE cdb_add_order
                                    SET fs_cleared_for_delivery = 0, fs_cleared_at = NULL, fs_cleared_by = NULL,
                                        status_invoice = 3
                                    WHERE order_id = :oid");
                    $db->bind(':oid', (int) $o->order_id);
                    $db->cdp_execute();
                    $revoked++;
                }
            }
        }

        cdp_fsSyncBillingCache((int) $row->consolidate_id, (int) $row->sender_id);

        cdp_fsLogPaymentEvent([
            'payment_id' => $paymentId,
            'reference'  => (string) $row->reference,
            'source'     => $opts['source'] ?? 'manual_check',
            'event'      => $opts['event'] ?? 'verify',
            'old_status' => $old,
            'new_status' => $new,
            'amount_ghs' => (float) $row->amount_ghs,
            'message'    => $opts['message'] ?? '',
            'payload'    => $opts['payload'] ?? null,
            'actor_id'   => $opts['actor_id'] ?? null,
        ]);

        if ($wasMoney && !$isMoney) {
            cdp_fsLogPaymentEvent([
                'payment_id' => $paymentId,
                'reference'  => (string) $row->reference,
                'source'     => $opts['source'] ?? 'manual_check',
                'event'      => 'money_withdrawn',
                'old_status' => $old,
                'new_status' => $new,
                'amount_ghs' => (float) $row->amount_ghs,
                'message'    => 'No longer counted as paid. Clearance revoked on ' . $revoked
                              . ' package(s); ' . $delivered . ' already delivered and left cleared.',
                'actor_id'   => $opts['actor_id'] ?? null,
            ]);
        }

        return ['changed' => ($old !== $new), 'old' => $old, 'new' => $new,
                'revoked' => $revoked, 'delivered' => $delivered];
    }
}

if (!function_exists('cdp_fsRecheckPayment')) {
    /**
     * Ask the gateway what a payment's status is right now and apply it.
     * Cash has no gateway to ask.
     */
    function cdp_fsRecheckPayment($paymentId, $actorId = null, $source = 'manual_check')
    {
        $db = new Conexion;
        $db->cdp_query("SELECT * FROM cdb_fs_payments WHERE id = :id LIMIT 1");
        $db->bind(':id', (int) $paymentId);
        $row = $db->cdp_registro();
        if (!$row) {
            return ['ok' => false, 'message' => 'Payment not found.'];
        }
        if (strtolower((string) $row->mode) === 'cash') {
            return ['ok' => false, 'message' => 'This was a cash payment — there is no gateway to check.'];
        }
        if (trim((string) $row->reference) === '') {
            return ['ok' => false, 'message' => 'This payment has no gateway reference to check.'];
        }

        // Verify WITHOUT an expected amount: we want the gateway's true current
        // state (including 'reversed'), not a pass/fail against the billed
        // figure. The amount was already checked when the payment was booked.
        $verify = cdp_fsVerifyPayment((string) $row->mode, (string) $row->reference, null);
        $status = (string) ($verify['status'] ?? 'unknown');

        // Could not reach the gateway: report it, change nothing. A network
        // blip must never look like a reversal.
        if (!empty($verify['unreachable'])) {
            return ['ok' => false, 'message' => $verify['message'] ?: 'Could not reach the gateway.'];
        }

        // Refunds. Paystack moves a transaction to 'reversal-pending' for a
        // PARTIAL refund exactly as it does for a full one, so the status can
        // never tell us which happened — only the refunded AMOUNT can. Verified
        // live: refunding ₵30 of ₵100 gave status 'reversal-pending', which on
        // status alone would have written off the whole ₵100 and pulled the
        // customer's packages back.
        $refundNote = '';
        if (strtolower((string) $row->mode) === 'paystack') {
            $rf = cdp_fsPaystackRefunds((int) ($verify['detail']['txn_id'] ?? 0));
            if (!empty($rf['ok'])) {
                $refunded = round((float) $rf['refunded'], 2);
                $prev = round((float) ($row->refunded_ghs ?? 0), 2);
                if (abs($refunded - $prev) > 0.005) {
                    $db->cdp_query("UPDATE cdb_fs_payments
                                    SET refunded_ghs = :amt,
                                        refunded_at = CASE WHEN :amt2 > 0 AND refunded_at IS NULL
                                                           THEN NOW() ELSE refunded_at END
                                    WHERE id = :id");
                    $db->bind(':amt', $refunded);
                    $db->bind(':amt2', $refunded);
                    $db->bind(':id', (int) $row->id);
                    $db->cdp_execute();

                    $refundNote = ' ₵' . number_format($refunded, 2) . ' has been refunded'
                                . ($rf['pending'] ? ' (still processing)' : '') . '.';

                    cdp_fsLogPaymentEvent([
                        'payment_id' => (int) $row->id,
                        'reference'  => (string) $row->reference,
                        'source'     => $source,
                        'event'      => 'refund_recorded',
                        'amount_ghs' => $refunded,
                        'message'    => 'Refunded total is now ₵' . number_format($refunded, 2)
                                      . ' of ₵' . number_format((float) $row->amount_ghs, 2)
                                      . ($rf['pending'] ? ' (a refund is still processing)' : '') . '.',
                        'actor_id'   => $actorId,
                    ]);
                    $row->refunded_ghs = $refunded;
                }

                // Decide partial vs full by AMOUNT, since the status cannot.
                // Only a refund of (effectively) the whole payment writes it
                // off and pulls clearance; anything less leaves the payment
                // standing, minus what went back.
                $refunded = round((float) $rf['refunded'], 2);
                $gross = round((float) $row->amount_ghs, 2);
                if ($refunded > 0.005 && $refunded < ($gross - 0.005)) {
                    $status = 'partially-refunded';
                }
            }
        }

        $res = cdp_fsApplyPaymentStatus((int) $row->id, $status, [
            'detail'   => $verify['detail'] ?? [],
            'payload'  => $verify['payload'] ?? null,
            'message'  => $verify['message'] ?? '',
            'source'   => $source,
            'event'    => 'verify',
            'actor_id' => $actorId,
        ]);

        $meta = cdp_fsStatusMeta($status, (string) $row->mode);
        $msg = $res['changed']
            ? ('Status changed from ' . cdp_fsStatusMeta($res['old'], (string) $row->mode)['label']
               . ' to ' . $meta['label'] . '.')
            : ('Still ' . $meta['label'] . '.');

        return ['ok' => true, 'status' => $status, 'label' => $meta['label'], 'hint' => $meta['hint'],
                'changed' => ($res['changed'] || $refundNote !== ''),
                'old' => $res['old'],
                'revoked' => $res['revoked'], 'delivered' => $res['delivered'],
                'refunded' => round((float) ($row->refunded_ghs ?? 0), 2),
                'message' => $msg . $refundNote];
    }
}

if (!function_exists('cdp_fsIntentByRef')) {
    /** Load an intent row by its gateway reference. */
    function cdp_fsIntentByRef($reference)
    {
        $reference = trim((string) $reference);
        if ($reference === '') {
            return null;
        }
        try {
            $db = new Conexion;
            $db->cdp_query("SELECT * FROM cdb_fs_payment_intents WHERE reference = :r LIMIT 1");
            $db->bind(':r', $reference);
            $db->cdp_execute();
            return $db->cdp_registro();
        } catch (Throwable $e) {
            return null;
        }
    }
}

if (!function_exists('cdp_fsCreateIntent')) {
    /**
     * Record a pending intent and open the gateway checkout.
     *
     * $amountGhs MUST already be server-computed from stored prices — this
     * function never sees, and must never be given, a client-supplied amount.
     *
     * Returns ['ok','reference','url','message'].
     */
    function cdp_fsCreateIntent($cid, $sid, $mode, $amountGhs, array $orderIds, array $ctx = [], $createdBy = null)
    {
        $cid       = (int) $cid;
        $sid       = (int) $sid;
        $mode      = strtolower(trim((string) $mode));
        $amountGhs = round((float) $amountGhs, 2);

        if ($amountGhs <= 0) {
            return ['ok' => false, 'reference' => '', 'url' => '', 'message' => 'There is nothing to pay.'];
        }
        if (!in_array($mode, ['paystack', 'hubtel', 'paypal'], true)) {
            return ['ok' => false, 'reference' => '', 'url' => '',
                    'message' => 'Choose an online payment method.'];
        }
        if (!cdp_fsGatewayConfigured($mode)) {
            return ['ok' => false, 'reference' => '', 'url' => '',
                    'message' => ucfirst($mode) . ' is not available right now. Please pay at the office.'];
        }

        $reference = 'SL-' . $cid . '-' . $sid . '-' . strtoupper(bin2hex(random_bytes(5)));
        $rate      = isset($ctx['exchange_rate']) ? (float) $ctx['exchange_rate'] : null;
        if ($mode === 'paypal' && !($rate > 0)) {
            return ['ok' => false, 'reference' => '', 'url' => '',
                    'message' => 'This bill has no dollar exchange rate, so it cannot be paid by PayPal. Please use mobile money.'];
        }
        // Browser return pages need the reference: Hubtel and PayPal do not append it.
        if (!empty($ctx['return_base'])) {
            $rb = (string) $ctx['return_base'];
            $ctx['return_url'] = $rb . (strpos($rb, '?') === false ? '?' : '&') . 'reference=' . rawurlencode($reference);
            $ctx['cancel_url'] = $ctx['return_url'] . '&cancelled=1';
        }

        // Persist BEFORE contacting the gateway. If we crash between the two,
        // a stranded pending row is harmless; a paid transaction with no
        // intent to match it would be money we cannot attribute.
        try {
            $db = new Conexion;
            $db->cdp_query("INSERT INTO cdb_fs_payment_intents
                                (reference, consolidate_id, sender_id, amount_ghs, exchange_rate,
                                 mode, orders, status, created_by, created_at)
                            VALUES
                                (:r, :cid, :sid, :amt, :rate, :mode, :ord, 'pending', :by, NOW())");
            $db->bind(':r', $reference);
            $db->bind(':cid', $cid);
            $db->bind(':sid', $sid);
            $db->bind(':amt', $amountGhs);
            $db->bind(':rate', $rate);
            $db->bind(':mode', $mode);
            $db->bind(':ord', json_encode(array_values(array_map('intval', $orderIds))));
            $db->bind(':by', $createdBy !== null ? (int) $createdBy : null);
            // Never open the checkout without the row: that payment could not be matched to anyone.
            cdp_mustExecute($db);
        } catch (Throwable $e) {
            error_log('Payment intent not saved: ' . $e->getMessage());
            return ['ok' => false, 'reference' => '', 'url' => '',
                    'message' => 'The payment could not be started because of a problem on our side. Nothing was charged. Try again in a few minutes, or pay at the office.'];
        }
        // The caller's lock ends here, before the slow call to the gateway.
        if (isset($ctx['on_saved']) && is_callable($ctx['on_saved'])) {
            $ctx['on_saved']();
        }
        unset($ctx['on_saved']);

        $init = cdp_fsGatewayInit($mode, $amountGhs, $reference, $ctx);
        if (empty($init['ok'])) {
            cdp_fsMarkIntent($reference, 'failed', $init['message'] ?? 'Checkout could not be started.');
            return ['ok' => false, 'reference' => $reference, 'url' => '',
                    'message' => $init['message'] ?: 'Checkout could not be started.'];
        }

        try {
            $db->cdp_query("UPDATE cdb_fs_payment_intents SET checkout_url = :u WHERE reference = :r");
            $db->bind(':u', $init['url']);
            $db->bind(':r', $reference);
            $db->cdp_execute();
        } catch (Throwable $e) {
            // Cosmetic only — the checkout URL is already on its way to the browser.
        }

        return ['ok' => true, 'reference' => $reference, 'url' => $init['url'], 'message' => ''];
    }
}

if (!function_exists('cdp_fsMarkIntent')) {
    /** Set an intent's terminal status + reason. */
    function cdp_fsMarkIntent($reference, $status, $reason = null, $payload = null)
    {
        try {
            $db = new Conexion;
            $db->cdp_query("UPDATE cdb_fs_payment_intents
                            SET status = :s, fail_reason = :fr,
                                gateway_payload = COALESCE(:gp, gateway_payload),
                                completed_at = NOW()
                            WHERE reference = :r");
            $db->bind(':s', (string) $status);
            $db->bind(':fr', $reason !== null ? mb_substr((string) $reason, 0, 255) : null);
            $db->bind(':gp', $payload !== null ? mb_substr((string) $payload, 0, 4000) : null);
            $db->bind(':r', (string) $reference);
            $db->cdp_execute();
        } catch (Throwable $e) {
            // Best effort.
        }
    }
}

if (!function_exists('cdp_fsIntentHasClaimTime')) {
    /** claimed_at exists (migrations/2026_12_24_money_guards.sql). Checked first: naming a missing
     *  column would make the claim fail silently and no online payment could be confirmed. */
    function cdp_fsIntentHasClaimTime(): bool
    {
        static $has = null;
        if ($has === null) {
            $db = new Conexion;
            $db->cdp_query("SHOW COLUMNS FROM cdb_fs_payment_intents LIKE 'claimed_at'");
            $has = $db->cdp_execute() !== false && (bool) $db->cdp_registro();
        }
        return $has;
    }

    // A confirmation that started this many minutes ago and did not finish has died: it may be done again.
    define('CDP_FS_CLAIM_MINUTES', 5);
    // A checkout page younger than this is opened again instead of starting a second one.
    define('CDP_FS_CHECKOUT_MINUTES', 15);

    /**
     * An open attempt of this customer to pay (part of) the same packages of this bill.
     * ['state' => 'confirming', 'reference'] money may already have moved: do not charge again
     * ['state' => 'reuse', 'reference', 'url'] the same payment page is still open
     * ['state' => 'opening'] a first tap is creating that page right now
     * null: nothing open, start a checkout
     */
    function cdp_fsOpenAttempt(int $cid, int $sid, string $mode, float $amount, array $orderIds): ?array
    {
        $db = new Conexion;
        $db->cdp_query("SELECT reference, mode, amount_ghs, orders, status, checkout_url,
                               TIMESTAMPDIFF(SECOND, created_at, NOW()) AS age
                        FROM cdb_fs_payment_intents
                        WHERE consolidate_id = :c AND sender_id = :s
                          AND (status = 'processing' OR (status = 'pending' AND created_at > NOW() - INTERVAL " . CDP_FS_CHECKOUT_MINUTES . " MINUTE))
                        ORDER BY id DESC");
        $db->bind(':c', $cid);
        $db->bind(':s', $sid);
        $rows = $db->cdp_registros() ?: [];
        sort($orderIds);
        $reuse = null;
        foreach ($rows as $r) {
            $theirs = array_map('intval', (array) json_decode((string) $r->orders, true));
            sort($theirs);
            if ($r->status === 'processing' && array_intersect($theirs, $orderIds)) {
                return ['state' => 'confirming', 'reference' => (string) $r->reference];
            }
            if ($reuse === null && $r->status === 'pending' && $r->mode === $mode && $theirs === $orderIds && abs((float) $r->amount_ghs - $amount) < 0.005) {
                if (trim((string) $r->checkout_url) !== '') {
                    $reuse = ['state' => 'reuse', 'reference' => (string) $r->reference, 'url' => (string) $r->checkout_url];
                } elseif ((int) $r->age < 60) {
                    $reuse = ['state' => 'opening'];
                }
            }
        }
        return $reuse;
    }
}

if (!function_exists('cdp_fsCompleteIntent')) {
    /**
     * Verify an intent against the gateway and, if genuinely paid, promote it
     * to a cdb_fs_payments row and clear its packages for delivery.
     *
     * Safe to call repeatedly and concurrently (browser return + webhook):
     * the claim below is atomic, so a second caller gets 'already' and does
     * nothing. This is what stops a customer refreshing the return URL from
     * being credited twice.
     *
     * $opts['source'] names the caller (paystack_webhook / customer_return /
     * manual_check) purely so the audit trail records who confirmed it.
     *
     * Returns ['ok','status','message','amount'].
     *   status: success | already | pending | failed | not_found
     */
    function cdp_fsCompleteIntent($reference, array $opts = [])
    {
        $reference = trim((string) $reference);
        $intent    = cdp_fsIntentByRef($reference);
        if (!$intent) {
            return ['ok' => false, 'status' => 'not_found', 'amount' => null,
                    'message' => 'We could not find that payment.'];
        }
        if ($intent->status === 'success') {
            return ['ok' => true, 'status' => 'already', 'amount' => (float) $intent->amount_ghs,
                    'message' => 'This payment was already confirmed.'];
        }

        $db = new Conexion;

        // ---- Atomic claim: pending/failed -> processing. Only the caller whose
        // UPDATE actually matches a row may proceed to insert money. -------
        // 'failed' is claimable too: Paystack lets a customer retry a declined
        // MoMo prompt on the SAME reference, so a later success (webhook or
        // return URL) must still be booked. Re-verification below decides;
        // a genuinely failed intent just goes back to 'failed'.
        // A 'processing' row whose claim is old was left by a request that died half way
        // (server restart, timeout): it is claimable again, otherwise a paid bill stays unpaid.
        $claimed = false;
        $timed = cdp_fsIntentHasClaimTime();
        try {
            $db->cdp_query("UPDATE cdb_fs_payment_intents
                            SET status = 'processing'" . ($timed ? ", claimed_at = NOW()" : '') . "
                            WHERE reference = :r AND (status IN ('pending', 'failed')" . ($timed ? "
                               OR (status = 'processing' AND COALESCE(claimed_at, created_at) < NOW() - INTERVAL " . CDP_FS_CLAIM_MINUTES . " MINUTE)" : '') . ")");
            $db->bind(':r', $reference);
            cdp_mustExecute($db);
            $claimed = ($db->cdp_rowCount() > 0);
        } catch (Throwable $e) {
            return ['ok' => false, 'status' => 'failed', 'amount' => null,
                    'message' => 'Could not lock the payment for confirmation.'];
        }
        if (!$claimed) {
            // Someone else is mid-flight, or it already resolved. Re-read and
            // report what it ACTUALLY is — telling a customer to wait for a
            // payment that already failed would just leave them stuck.
            $fresh = cdp_fsIntentByRef($reference);
            if ($fresh && $fresh->status === 'success') {
                return ['ok' => true, 'status' => 'already', 'amount' => (float) $fresh->amount_ghs,
                        'message' => 'This payment was already confirmed.'];
            }
            if ($fresh && $fresh->status === 'failed') {
                return ['ok' => false, 'status' => 'failed', 'amount' => null,
                        'message' => (string) ($fresh->fail_reason ?: 'This payment was not confirmed.')];
            }
            // Genuinely still in flight (another completer holds the claim).
            return ['ok' => false, 'status' => 'pending', 'amount' => null,
                    'message' => 'This payment is still being confirmed. Give it a moment.'];
        }

        // ---- Ask the gateway, enforcing the amount we originally quoted. ---
        $expected = round((float) $intent->amount_ghs, 2);
        $verify   = cdp_fsVerifyPayment($intent->mode, $reference, $expected);

        if (empty($verify['ok'])) {
            // Not paid (yet). 'pending'/'ongoing' means the customer may still
            // be on the MoMo prompt, so release the claim and let the webhook
            // or a later poll finish the job. Anything else is terminal.
            $gwStatus = strtolower((string) ($verify['status'] ?? 'failed'));
            // Could not reach the gateway: not knowing is not "not paid", so
            // keep the intent open for the webhook or a later poll.
            $retryable = !empty($verify['unreachable'])
                || in_array($gwStatus, ['pending', 'ongoing', 'processing', 'abandoned'], true);
            cdp_fsMarkIntent($reference, $retryable ? 'pending' : 'failed',
                             $verify['message'] ?? 'Not confirmed.', $verify['payload'] ?? null);
            return ['ok' => false, 'status' => $retryable ? 'pending' : 'failed', 'amount' => null,
                    'message' => $verify['message'] ?: 'This payment has not been confirmed.'];
        }

        // ---- Confirmed. Promote to money. --------------------------------
        // Use the gateway-reported amount, never the intent's own figure.
        $paid   = round((float) ($verify['amount'] ?? $expected), 2);
        $orders = json_decode((string) $intent->orders, true);
        $orders = is_array($orders) ? array_values(array_unique(array_map('intval', $orders))) : [];

        $paymentId = null;
        $toClear = [];
        $gd = $verify['detail'] ?? [];
        // The gateway call is over: ledger row, clearance and intent are saved together or not at all,
        // one payment at a time for this customer's bill (staff use the same lock).
        $billLock = 'bill:' . (int) $intent->consolidate_id . ':' . (int) $intent->sender_id;
        $pdo = $db->dbh;
        try {
            cdp_lockTake($billLock);
            $pdo->beginTransaction();
            // Re-check clearance at completion time: staff may have cleared these
            // packages by cash while the customer was on the checkout page. The
            // payment is still recorded in full (they did pay) — we just don't
            // re-clear what is already cleared.
            $toClear = [];
            if ($orders) {
                $in = implode(',', $orders);
                $db->cdp_query("SELECT order_id FROM cdb_add_order
                                WHERE order_id IN ($in) AND sender_id = :sid AND fs_cleared_for_delivery <> 1");
                $db->bind(':sid', (int) $intent->sender_id);
                cdp_mustExecute($db);
                foreach ((array) $db->cdp_registros() as $r) {
                    $toClear[] = (int) $r->order_id;
                }
            }

            // Already in the ledger: an earlier try booked it and died before the packages were
            // released, or staff recorded it by hand. Finish that one, never book a second row.
            $db->cdp_query("SELECT id, consolidate_id, sender_id, cleared_orders, reversed_at FROM cdb_fs_payments
                            WHERE reference = :r AND mode = :m ORDER BY id LIMIT 1");
            $db->bind(':r', $reference);
            $db->bind(':m', (string) $intent->mode);
            $booked = $db->cdp_registro();
            if ($booked) {
                if ((int) $booked->sender_id !== (int) $intent->sender_id || (int) $booked->consolidate_id !== (int) $intent->consolidate_id) {
                    throw new RuntimeException('reference ' . $reference . ' is already booked on another bill, payment #' . (int) $booked->id);
                }
                $paymentId = (int) $booked->id;
                $kept = json_decode((string) $booked->cleared_orders, true);
                $toClear = $booked->reversed_at ? [] : array_values(array_intersect($toClear, is_array($kept) ? array_map('intval', $kept) : []));
            } else {
                $db->cdp_query("INSERT INTO cdb_fs_payments
                                    (consolidate_id, sender_id, amount_ghs, mode, reference,
                                     gateway_status, gateway_raw_status, gateway_response, gateway_channel,
                                     gateway_currency, gateway_fees_ghs, gateway_customer, gateway_paid_at,
                                     gateway_checked_at, gateway_payload,
                                     cleared_for_delivery, cleared_orders,
                                     note, exchange_rate, recorded_by, recorded_at)
                                VALUES
                                    (:cid, :sid, :amt, :mode, :ref,
                                     'success', :graw, :gresp, :gchan,
                                     :gcur, :gfees, :gcust, :gpaid,
                                     NOW(), :gp,
                                     1, :co,
                                     :note, :rate, :by, NOW())");
                $db->bind(':cid', (int) $intent->consolidate_id);
                $db->bind(':sid', (int) $intent->sender_id);
                $db->bind(':amt', $paid);
                $db->bind(':mode', (string) $intent->mode);
                $db->bind(':ref', $reference);
                $db->bind(':graw', !empty($gd['raw_status']) ? $gd['raw_status'] : 'success');
                $db->bind(':gresp', !empty($gd['response']) ? $gd['response'] : null);
                $db->bind(':gchan', !empty($gd['channel']) ? $gd['channel'] : null);
                $db->bind(':gcur', !empty($gd['currency']) ? $gd['currency'] : null);
                $db->bind(':gfees', isset($gd['fees']) && $gd['fees'] !== null ? (float) $gd['fees'] : null);
                $db->bind(':gcust', !empty($gd['customer']) ? $gd['customer'] : null);
                $db->bind(':gpaid', !empty($gd['paid_at']) ? date('Y-m-d H:i:s', strtotime($gd['paid_at'])) : null);
                $db->bind(':gp', $verify['payload'] ?? null);
                $db->bind(':co', json_encode($toClear));
                $db->bind(':note', 'Paid online by the customer.');
                $db->bind(':rate', $intent->exchange_rate !== null ? (float) $intent->exchange_rate : null);
                $db->bind(':by', (int) $intent->sender_id);
                // PDO runs in silent mode: a failed insert (e.g. the unique gateway-reference key from
                // migrations/2026_11_22_payment_reference_unique.sql) returns false instead of throwing.
                // Throw so the catch below parks the intent instead of clearing packages with no ledger row.
                if ($db->cdp_execute() === false) {
                    throw new RuntimeException('ledger insert failed for reference ' . $reference);
                }
                $paymentId = (int) $db->dbh->lastInsertId();
                if ($paymentId <= 0) {
                    throw new RuntimeException('ledger insert returned no id for reference ' . $reference);
                }
            }
            foreach ($toClear as $oid) {
                $db->cdp_query("UPDATE cdb_add_order
                                SET fs_cleared_for_delivery = 1, fs_cleared_at = NOW(), fs_cleared_by = :by,
                                    status_invoice = 1
                                WHERE order_id = :oid");
                $db->bind(':by', (int) $intent->sender_id);
                $db->bind(':oid', $oid);
                cdp_mustExecute($db);
            }
            $db->cdp_query("UPDATE cdb_fs_payment_intents
                            SET status = 'success', payment_id = :pid, gateway_payload = :gp,
                                fail_reason = NULL, completed_at = NOW()
                            WHERE reference = :r");
            $db->bind(':pid', $paymentId);
            $db->bind(':gp', ($verify['payload'] ?? null) !== null ? mb_substr((string) $verify['payload'], 0, 4000) : null);
            $db->bind(':r', $reference);
            cdp_mustExecute($db);
            cdp_fsSyncBillingCache((int) $intent->consolidate_id, (int) $intent->sender_id);
            if (!$pdo->commit()) {
                throw new RuntimeException('commit refused for reference ' . $reference);
            }
            cdp_lockDrop($billLock);
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            cdp_lockDrop($billLock);
            error_log('Online payment not booked: ' . $e->getMessage());
            // Money left the customer but we could not book it. Park the intent
            // as processing so it is visibly stuck rather than silently lost —
            // never mark it failed, and never mark it success. The next check after
            // CDP_FS_CLAIM_MINUTES tries to book it again.
            cdp_fsMarkIntent($reference, 'processing',
                             'PAID BUT NOT BOOKED — reconcile manually: ' . $e->getMessage(),
                             $verify['payload'] ?? null);
            return ['ok' => false, 'status' => 'failed', 'amount' => $paid,
                    'message' => 'Your payment went through but we could not record it. Please contact support with reference ' . $reference . '.'];
        }

        cdp_fsLogPaymentEvent([
            'payment_id' => $paymentId,
            'reference'  => $reference,
            'source'     => $opts['source'] ?? 'customer_checkout',
            'event'      => 'charge.success',
            'old_status' => 'pending',
            'new_status' => 'success',
            'amount_ghs' => $paid,
            'message'    => 'Confirmed by ' . ucfirst((string) $intent->mode) . '. Cleared '
                          . count($toClear) . ' package(s).',
            'payload'    => $verify['payload'] ?? null,
            'actor_id'   => (int) $intent->sender_id,
        ]);

        return ['ok' => true, 'status' => 'success', 'amount' => $paid, 'message' => 'Payment confirmed.'];
    }
}

if (!function_exists('cdp_fsSyncBillingCache')) {
    /**
     * Recompute the denormalized paid/discount caches on the billing row.
     * Mirrors fs_sync_billing_cache() in financial_sheet_ajax.php, which lives
     * behind the staff-only permission gate and so cannot be included here.
     */
    function cdp_fsSyncBillingCache($cid, $sid)
    {
        try {
            $db = new Conexion;
            $db->cdp_query("UPDATE cdb_consolidate_customer_billing b
                            SET b.paid_ghs = (
                                    SELECT COALESCE(SUM(" . cdp_fsMoneyExpr('p') . "), 0) FROM cdb_fs_payments p
                                    WHERE p.consolidate_id = b.consolidate_id AND p.sender_id = b.sender_id
                                      AND " . cdp_fsMoneySqlFilter('p') . "
                                ),
                                b.discount_ghs = (
                                    SELECT COALESCE(SUM(d.amount_ghs), 0) FROM cdb_fs_discounts d
                                    WHERE d.consolidate_id = b.consolidate_id AND d.sender_id = b.sender_id
                                )
                            WHERE b.consolidate_id = :cid AND b.sender_id = :sid");
            $db->bind(':cid', (int) $cid);
            $db->bind(':sid', (int) $sid);
            $db->cdp_execute();
            require_once __DIR__ . '/accounting_sync.php';
            acc_queueSource($db->dbh,(int)$cid,(int)$sid);
        } catch (Throwable $e) {
            // Caches are derived; the ledgers remain authoritative.
        }
    }
}

if (!function_exists('cdp_fsPaymentForOrder')) {
    /**
     * The confirmed payment that cleared a given package, if any — used to
     * stamp PAID (with its method/reference/date) onto the shipping invoice.
     * Returns the newest matching cdb_fs_payments row, or null.
     */
    function cdp_fsPaymentForOrder($orderId)
    {
        $orderId = (int) $orderId;
        if ($orderId <= 0) {
            return null;
        }
        try {
            $db = new Conexion;
            // cleared_orders is a JSON array of order_ids. JSON_CONTAINS is the
            // exact test; a LIKE would match 12 inside 123.
            $db->cdp_query("SELECT * FROM cdb_fs_payments
                            WHERE cleared_orders IS NOT NULL
                              AND JSON_VALID(cleared_orders)
                              AND JSON_CONTAINS(cleared_orders, :oid)
                            ORDER BY recorded_at DESC, id DESC
                            LIMIT 1");
            $db->bind(':oid', (string) $orderId);
            $db->cdp_execute();
            return $db->cdp_registro();
        } catch (Throwable $e) {
            return null;
        }
    }
}
