<?php
// ============================================================================
// Financial Sheet — payment gateway integration (Paystack + Hubtel).
//
// Keys are managed by the EXISTING "Payment Methods" settings screens and live
// in cdb_met_payment (Paystack = id 4: public_key / secret_key; Hubtel = id 6,
// which reuses the same columns: public_key = Client ID, secret_key = Client
// Secret, paypal_client_id = Merchant Account Number). Until the keys are set
// the gateways report "unconfigured" and the operator records Cash instead.
//
// Two entry points used by the payment dialog:
//   cdp_fsGatewayInit($mode, $amountGhs, $reference, $ctx)  -> start a charge
//        returns ['ok','url','reference','status','message'] — 'url' is the
//        gateway checkout the customer completes.
//   cdp_fsVerifyPayment($mode, $reference, $expectedGhs)    -> confirm a charge
//        returns ['ok','status','payload','amount','message'].
// Cash needs neither (it is an in-person receipt: status 'manual').
// ============================================================================

require_once(__DIR__ . '/fs_status.php');

if (!function_exists('cdp_fsGatewayRow')) {
    /** cdb_met_payment row for a gateway id (Paystack=4, Hubtel=6). Cached. */
    function cdp_fsGatewayRow($metId)
    {
        static $cache = [];
        $metId = (int) $metId;
        if (array_key_exists($metId, $cache)) {
            return $cache[$metId];
        }
        $db = new Conexion;
        $db->cdp_query("SELECT * FROM cdb_met_payment WHERE id = :id LIMIT 1");
        $db->bind(':id', $metId);
        $db->cdp_execute();
        return $cache[$metId] = $db->cdp_registro();
    }
}

if (!function_exists('cdp_fsKeyOk')) {
    /** A key column is usable when it is non-empty and not the 'NONE' placeholder. */
    function cdp_fsKeyOk($v)
    {
        $v = trim((string) $v);
        return $v !== '' && strcasecmp($v, 'NONE') !== 0 && strcasecmp($v, 'NONES') !== 0;
    }
}

if (!function_exists('cdp_fsGatewayConfigured')) {
    /** Is a gateway ready to use (active + all required keys present)? */
    function cdp_fsGatewayConfigured($mode)
    {
        switch (strtolower((string) $mode)) {
            case 'paystack':
                $r = cdp_fsGatewayRow(4);
                return $r && (int) $r->is_active === 1 && cdp_fsKeyOk($r->secret_key ?? '');
            case 'hubtel':
                $r = cdp_fsGatewayRow(6);
                return $r && (int) $r->is_active === 1
                    && cdp_fsKeyOk($r->public_key ?? '') && cdp_fsKeyOk($r->secret_key ?? '')
                    && cdp_fsKeyOk($r->paypal_client_id ?? '');
            case 'paypal':
                $r = cdp_fsGatewayRow(2);
                return $r && (int) $r->is_active === 1
                    && cdp_fsKeyOk($r->paypal_client_id ?? '') && cdp_fsKeyOk($r->secret_key ?? '');
            default:
                return false;
        }
    }
}

// ----------------------------------------------------------------------------
// INIT — start a gateway charge for an amount (GHS). Returns a checkout URL the
// customer completes, plus the reference to verify afterwards.
// ----------------------------------------------------------------------------
if (!function_exists('cdp_fsGatewayInit')) {
    function cdp_fsGatewayInit($mode, $amountGhs, $reference = '', array $ctx = [])
    {
        $mode = strtolower(trim((string) $mode));
        $amountGhs = round((float) $amountGhs, 2);
        if ($reference === '') {
            $reference = 'FS-' . strtoupper(bin2hex(random_bytes(6)));
        }
        if ($amountGhs <= 0) {
            return ['ok' => false, 'status' => 'invalid', 'url' => '', 'reference' => $reference,
                    'message' => 'Amount must be greater than 0.'];
        }
        switch ($mode) {
            case 'paystack':
                return cdp_fsInitPaystack($amountGhs, $reference, $ctx);
            case 'hubtel':
                return cdp_fsInitHubtel($amountGhs, $reference, $ctx);
            case 'paypal':
                return cdp_fsInitPaypal($amountGhs, $reference, $ctx);
            default:
                return ['ok' => false, 'status' => 'unknown', 'url' => '', 'reference' => $reference,
                        'message' => 'This mode has no online checkout.'];
        }
    }
}

if (!function_exists('cdp_fsInitPaystack')) {
    function cdp_fsInitPaystack($amountGhs, $reference, array $ctx = [])
    {
        $r = cdp_fsGatewayRow(4);
        $secret = $r ? trim((string) $r->secret_key) : '';
        if (!cdp_fsKeyOk($secret)) {
            return ['ok' => false, 'status' => 'unconfigured', 'url' => '', 'reference' => $reference,
                    'message' => 'Paystack is not configured yet. Add its keys in Settings, or record as Cash.'];
        }
        $body = [
            'email'     => $ctx['email'] ?? 'customer@swiftlanehq.com',
            'amount'    => (int) round($amountGhs * 100), // GHS -> pesewas
            'currency'  => 'GHS',
            'reference' => $reference,
            // Business rule: NO CARDS. Card-not-present fraud (stolen card
            // credentials) is chargeback-able months later, by which time the
            // packages are long delivered. Mobile money is push-based and
            // effectively irreversible, so it is the only channel offered.
            // Override with $ctx['channels'] only for a deliberate exception.
            'channels'  => $ctx['channels'] ?? ['mobile_money'],
        ];
        if (!empty($ctx['callback_url'])) {
            $body['callback_url'] = $ctx['callback_url'];
        }
        $res = cdp_fsHttpJson('POST', 'https://api.paystack.co/transaction/initialize',
            ['Authorization: Bearer ' . $secret, 'Content-Type: application/json'], json_encode($body));
        if (!$res['ok']) {
            return ['ok' => false, 'status' => 'failed', 'url' => '', 'reference' => $reference, 'message' => $res['error']];
        }
        $j = json_decode($res['body']);
        if (isset($j->status) && $j->status && isset($j->data->authorization_url)) {
            return ['ok' => true, 'status' => 'initialized', 'url' => (string) $j->data->authorization_url,
                    'reference' => (string) ($j->data->reference ?? $reference), 'message' => ''];
        }
        return ['ok' => false, 'status' => 'failed', 'url' => '', 'reference' => $reference,
                'message' => isset($j->message) ? (string) $j->message : 'Paystack could not start the transaction.'];
    }
}

if (!function_exists('cdp_fsInitHubtel')) {
    function cdp_fsInitHubtel($amountGhs, $reference, array $ctx = [])
    {
        $r = cdp_fsGatewayRow(6);
        $clientId = $r ? trim((string) $r->public_key) : '';
        $secret   = $r ? trim((string) $r->secret_key) : '';
        $merchant = $r ? trim((string) $r->paypal_client_id) : '';
        if (!cdp_fsKeyOk($clientId) || !cdp_fsKeyOk($secret) || !cdp_fsKeyOk($merchant)) {
            return ['ok' => false, 'status' => 'unconfigured', 'url' => '', 'reference' => $reference,
                    'message' => 'Hubtel is not configured yet. Add its credentials in Settings, or record as Cash.'];
        }
        $body = [
            'totalAmount'           => $amountGhs,
            'description'           => $ctx['description'] ?? ('Payment ' . $reference),
            'merchantAccountNumber' => $merchant,
            'clientReference'       => $reference,
        ];
        foreach (['callbackUrl' => 'callback_url', 'returnUrl' => 'return_url', 'cancellationUrl' => 'cancel_url'] as $k => $src) {
            if (!empty($ctx[$src])) {
                $body[$k] = $ctx[$src];
            }
        }
        $res = cdp_fsHttpJson('POST', 'https://payproxyapi.hubtel.com/items/initiate',
            ['Authorization: Basic ' . base64_encode($clientId . ':' . $secret), 'Content-Type: application/json'],
            json_encode($body));
        if (!$res['ok']) {
            return ['ok' => false, 'status' => 'failed', 'url' => '', 'reference' => $reference, 'message' => $res['error']];
        }
        $j = json_decode($res['body']);
        $url = $j->data->checkoutUrl ?? ($j->data->checkoutDirectUrl ?? null);
        if ($url) {
            return ['ok' => true, 'status' => 'initialized', 'url' => (string) $url,
                    'reference' => (string) ($j->data->clientReference ?? $reference), 'message' => ''];
        }
        return ['ok' => false, 'status' => 'failed', 'url' => '', 'reference' => $reference,
                'message' => isset($j->message) ? (string) $j->message : 'Hubtel could not start the checkout.'];
    }
}

// ----------------------------------------------------------------------------
// VERIFY — confirm a charge succeeded before recording it.
// ----------------------------------------------------------------------------
if (!function_exists('cdp_fsVerifyPayment')) {
    function cdp_fsVerifyPayment($mode, $reference, $expectedGhs = null)
    {
        $mode = strtolower(trim((string) $mode));
        $reference = trim((string) $reference);
        switch ($mode) {
            case 'cash':
                return ['ok' => true, 'status' => 'manual', 'payload' => null, 'amount' => null, 'message' => ''];
            case 'paystack':
                return cdp_fsVerifyPaystack($reference, $expectedGhs);
            case 'hubtel':
                return cdp_fsVerifyHubtel($reference, $expectedGhs);
            case 'paypal':
                return cdp_fsVerifyPaypal($reference, $expectedGhs);
            default:
                return ['ok' => false, 'status' => 'unknown', 'payload' => null, 'amount' => null,
                        'message' => 'Unknown payment mode.'];
        }
    }
}

if (!function_exists('cdp_fsVerifyPaystack')) {
    function cdp_fsVerifyPaystack($reference, $expectedGhs = null)
    {
        if ($reference === '') {
            return ['ok' => false, 'status' => 'failed', 'payload' => null, 'amount' => null,
                    'message' => 'Enter the Paystack transaction reference.'];
        }
        $r = cdp_fsGatewayRow(4);
        $secret = $r ? trim((string) $r->secret_key) : '';
        if (!cdp_fsKeyOk($secret)) {
            // 'unreachable' matters: not knowing is NOT the same as "not paid".
            // Without this flag a re-check would read a missing key as "no
            // longer successful" and revoke a perfectly good payment.
            return ['ok' => false, 'status' => 'unconfigured', 'payload' => null, 'amount' => null,
                    'unreachable' => true, 'detail' => [],
                    'message' => 'Paystack is not configured yet. Add its keys in Settings, or record as Cash.'];
        }
        $res = cdp_fsHttpJson('GET', 'https://api.paystack.co/transaction/verify/' . rawurlencode($reference),
            ['Authorization: Bearer ' . $secret, 'Cache-Control: no-cache'], null);
        if (!$res['ok']) {
            return ['ok' => false, 'status' => 'unknown', 'payload' => $res['error'], 'amount' => null,
                    'unreachable' => true, 'detail' => [],
                    'message' => 'Could not reach Paystack: ' . $res['error']];
        }
        $j = json_decode($res['body']);
        $d = $j->data ?? null;

        // A well-formed answer always carries data.status. Anything else is an
        // API-level problem (bad key, rate limit, unknown reference, outage) —
        // report it as "could not determine", never as a failed payment.
        if (!isset($d->status)) {
            $apiMsg = isset($j->message) ? (string) $j->message : ('HTTP ' . $res['code']);
            return ['ok' => false, 'status' => 'unknown', 'payload' => mb_substr((string) $res['body'], 0, 4000),
                    'amount' => null, 'unreachable' => true, 'detail' => [],
                    'message' => 'Paystack could not answer for this reference: ' . $apiMsg];
        }
        $status = (string) $d->status;
        $amount = isset($d->amount) ? ((float) $d->amount / 100.0) : null; // pesewas -> GHS
        $currency = isset($d->currency) ? (string) $d->currency : '';
        $payload = mb_substr((string) $res['body'], 0, 4000);

        // Everything Paystack knows about this transaction, captured so the
        // whole story is answerable from our own screens — staff must never
        // need to open the Paystack dashboard to audit a payment.
        $detail = [
            'txn_id'     => isset($d->id) ? (int) $d->id : 0,
            'raw_status' => $status,
            'response'   => isset($d->gateway_response) ? (string) $d->gateway_response : '',
            'channel'    => isset($d->channel) ? (string) $d->channel : '',
            'currency'   => $currency,
            'fees'       => isset($d->fees) ? ((float) $d->fees / 100.0) : null,
            'paid_at'    => isset($d->paid_at) && $d->paid_at ? (string) $d->paid_at : '',
            'customer'   => isset($d->customer->email) ? (string) $d->customer->email : '',
        ];

        $fail = function ($st, $msg) use ($payload, $amount, $detail) {
            return ['ok' => false, 'status' => $st, 'payload' => $payload, 'amount' => $amount,
                    'detail' => $detail, 'message' => $msg];
        };

        if ($status === 'success') {
            // A 'success' status alone is not enough to credit an account: the
            // reference could belong to a different, smaller transaction. Only
            // trust it when the gateway also confirms the currency and the
            // amount we asked for.
            if ($currency !== '' && strcasecmp($currency, 'GHS') !== 0) {
                return $fail('wrong_currency', 'This transaction was paid in ' . $currency . ', not GHS.');
            }
            if ($expectedGhs !== null) {
                // Tolerate half-pesewa float drift only.
                if ($amount === null || abs($amount - (float) $expectedGhs) > 0.005) {
                    return $fail('amount_mismatch', 'Paystack confirmed ' . number_format((float) $amount, 2)
                        . ' but this payment expected ' . number_format((float) $expectedGhs, 2) . '.');
                }
            }
            return ['ok' => true, 'status' => 'success', 'payload' => $payload, 'amount' => $amount,
                    'detail' => $detail, 'message' => ''];
        }

        // Not paid. Report Paystack's own word for it (reversed / abandoned /
        // ongoing / queued ...) rather than flattening everything to "failed",
        // and let cdp_fsStatusMeta() decide what that word means.
        $meta = function_exists('cdp_fsStatusMeta') ? cdp_fsStatusMeta($status, 'paystack') : null;
        $human = $meta ? $meta['label'] : ($status ?: 'failed');
        $why = $detail['response'] !== '' ? ' — ' . $detail['response'] : '';
        return $fail($status ?: 'failed', 'Paystack reports this payment as ' . $human . $why . '.');
    }
}

if (!function_exists('cdp_fsVerifyHubtel')) {
    function cdp_fsVerifyHubtel($reference, $expectedGhs = null)
    {
        if ($reference === '') {
            return ['ok' => false, 'status' => 'failed', 'payload' => null, 'amount' => null,
                    'message' => 'Enter the Hubtel transaction / client reference.'];
        }
        $r = cdp_fsGatewayRow(6);
        $clientId = $r ? trim((string) $r->public_key) : '';
        $secret   = $r ? trim((string) $r->secret_key) : '';
        $merchant = $r ? trim((string) $r->paypal_client_id) : '';
        if (!cdp_fsKeyOk($clientId) || !cdp_fsKeyOk($secret) || !cdp_fsKeyOk($merchant)) {
            // See the Paystack note: "cannot ask" must never read as "not paid".
            return ['ok' => false, 'status' => 'unconfigured', 'payload' => null, 'amount' => null,
                    'unreachable' => true, 'detail' => [],
                    'message' => 'Hubtel is not configured yet. Add its credentials in Settings, or record as Cash.'];
        }
        // Hubtel Transaction Status Check API (by clientReference).
        $url = 'https://api-txnstatus.hubtel.com/transactions/' . rawurlencode($merchant)
             . '/status?clientReference=' . rawurlencode($reference);
        $res = cdp_fsHttpJson('GET', $url,
            ['Authorization: Basic ' . base64_encode($clientId . ':' . $secret), 'Cache-Control: no-cache'], null);
        if (!$res['ok']) {
            return ['ok' => false, 'status' => 'unknown', 'payload' => $res['error'], 'amount' => null,
                    'unreachable' => true, 'detail' => [],
                    'message' => 'Could not reach Hubtel: ' . $res['error']];
        }
        $j = json_decode($res['body']);
        $txn = isset($j->data) ? $j->data : null;
        $payload = mb_substr((string) $res['body'], 0, 4000);
        if (!$txn || !isset($txn->status)) {
            $apiMsg = isset($j->message) ? (string) $j->message : ('HTTP ' . $res['code']);
            return ['ok' => false, 'status' => 'unknown', 'payload' => $payload, 'amount' => null,
                    'unreachable' => true, 'detail' => [],
                    'message' => 'Hubtel could not answer for this reference: ' . $apiMsg];
        }

        $status = (string) $txn->status;
        $amount = isset($txn->amount) ? (float) $txn->amount : null;
        $detail = [
            'raw_status' => $status,
            'response'   => isset($txn->message) ? (string) $txn->message : '',
            'channel'    => isset($txn->paymentMethod) ? (string) $txn->paymentMethod : '',
            'currency'   => 'GHS',
            'fees'       => isset($txn->charges) ? (float) $txn->charges : null,
            'paid_at'    => isset($txn->date) ? (string) $txn->date : '',
            'customer'   => isset($txn->customerMsisdn) ? (string) $txn->customerMsisdn : '',
        ];

        if (strcasecmp($status, 'Paid') === 0 || strcasecmp($status, 'Success') === 0) {
            // Same rule as Paystack: a confirmed status must also match the
            // amount we asked for before it can credit an account.
            if ($expectedGhs !== null && ($amount === null || abs($amount - (float) $expectedGhs) > 0.005)) {
                return ['ok' => false, 'status' => 'amount_mismatch', 'payload' => $payload, 'amount' => $amount,
                        'detail' => $detail,
                        'message' => 'Hubtel confirmed ' . number_format((float) $amount, 2)
                                   . ' but this payment expected ' . number_format((float) $expectedGhs, 2) . '.'];
            }
            return ['ok' => true, 'status' => 'success', 'payload' => $payload, 'amount' => $amount,
                    'detail' => $detail, 'message' => ''];
        }

        // Map Hubtel's words onto the shared vocabulary so both gateways read
        // identically everywhere in the UI.
        $hubtelMap = ['unpaid' => 'failed', 'failed' => 'failed', 'pending' => 'pending',
                      'ongoing' => 'ongoing', 'refunded' => 'reversed', 'reversed' => 'reversed'];
        $norm = $hubtelMap[strtolower($status)] ?? 'unknown';
        return ['ok' => false, 'status' => $norm, 'payload' => $payload, 'amount' => $amount,
                'detail' => $detail,
                'message' => 'Hubtel reports this payment as ' . cdp_fsStatusMeta($norm, 'hubtel')['label']
                           . ' (' . $status . ').'];
    }
}

if (!function_exists('cdp_fsPaystackRefunds')) {
    /**
     * How much of a Paystack transaction has been refunded.
     *
     * Established against the live API (2026-07-16): a refund does NOT simply
     * flip transaction.status — it goes to 'reversal-pending' for a full
     * refund, and for a PARTIAL refund the transaction keeps reading 'success'.
     * So the transaction alone can never tell us a partial refund happened;
     * /refund?reference=X is the authoritative source and reports immediately.
     *
     * Takes the Paystack TRANSACTION ID (data.id from verify), not the
     * reference.
     *
     * Returns ['ok','refunded' => GHS float, 'pending' => bool, 'n' => int,
     *          'unreachable' => bool, 'message'].
     * Refunds that FAILED are excluded — the customer got nothing back.
     */
    function cdp_fsPaystackRefunds($txnId)
    {
        $txnId = (int) $txnId;
        if ($txnId <= 0) {
            return ['ok' => false, 'refunded' => 0.0, 'pending' => false, 'n' => 0,
                    'unreachable' => true, 'message' => 'No transaction id.'];
        }
        $r = cdp_fsGatewayRow(4);
        $secret = $r ? trim((string) $r->secret_key) : '';
        if (!cdp_fsKeyOk($secret)) {
            return ['ok' => false, 'refunded' => 0.0, 'pending' => false, 'n' => 0,
                    'unreachable' => true, 'message' => 'Paystack is not configured.'];
        }
        // MUST filter by transaction id. Verified against the live API: the
        // documented-looking ?reference= filter is SILENTLY IGNORED and returns
        // every refund on the account, which would attribute other customers'
        // refunds to this payment (seen: ₵5,030 reported against a ₵100 charge).
        $res = cdp_fsHttpJson('GET', 'https://api.paystack.co/refund?transaction=' . $txnId,
            ['Authorization: Bearer ' . $secret, 'Cache-Control: no-cache'], null);
        if (!$res['ok']) {
            return ['ok' => false, 'refunded' => 0.0, 'pending' => false, 'n' => 0,
                    'unreachable' => true, 'message' => 'Could not reach Paystack: ' . $res['error']];
        }
        $j = json_decode($res['body']);
        if (!isset($j->data) || !is_array($j->data)) {
            return ['ok' => false, 'refunded' => 0.0, 'pending' => false, 'n' => 0,
                    'unreachable' => true,
                    'message' => 'Paystack could not list refunds: '
                               . (isset($j->message) ? (string) $j->message : ('HTTP ' . $res['code']))];
        }

        $refunded = 0.0;
        $pending = false;
        foreach ($j->data as $rf) {
            $st = strtolower((string) ($rf->status ?? ''));
            if ($st === 'failed') {
                continue; // nothing left the account
            }
            if (in_array($st, ['pending', 'processing'], true)) {
                $pending = true;
            }
            // deducted_amount is what Paystack actually took back from us; fall
            // back to the requested amount when it is not populated yet.
            $amt = isset($rf->deducted_amount) && $rf->deducted_amount
                ? (float) $rf->deducted_amount
                : (float) ($rf->amount ?? 0);
            $refunded += $amt / 100.0; // pesewas -> GHS
        }
        return ['ok' => true, 'refunded' => round($refunded, 2), 'pending' => $pending,
                'n' => count($j->data), 'unreachable' => false, 'message' => ''];
    }
}

// ----------------------------------------------------------------------------
// PAYPAL (USD) — for customers paying from the US. The bill is in GHS; PayPal
// is charged in USD at the bill's own exchange rate (GHS per 1 USD), which is
// stored on the intent so verification converts back with the same figure.
// Row cdb_met_payment id 2: paypal_client_id = Client ID, secret_key = Secret,
// public_key = 'sandbox' to use PayPal's sandbox (anything else = live).
// The PayPal order id is never stored separately: it is the token= in the
// approve link saved as the intent's checkout_url.
// ----------------------------------------------------------------------------
if (!function_exists('cdp_fsPaypalBase')) {
    function cdp_fsPaypalBase()
    {
        $r = cdp_fsGatewayRow(2);
        $mode = $r ? strtolower(trim((string) $r->public_key)) : '';
        return $mode === 'sandbox' ? 'https://api-m.sandbox.paypal.com' : 'https://api-m.paypal.com';
    }
}

if (!function_exists('cdp_fsPaypalToken')) {
    /** OAuth access token, or ['error' => msg, 'unreachable' => bool]. */
    function cdp_fsPaypalToken()
    {
        $r = cdp_fsGatewayRow(2);
        $id = $r ? trim((string) $r->paypal_client_id) : '';
        $secret = $r ? trim((string) $r->secret_key) : '';
        if (!cdp_fsKeyOk($id) || !cdp_fsKeyOk($secret)) {
            return ['error' => 'PayPal is not configured yet. Add its Client ID and Secret in API connections.', 'unconfigured' => true];
        }
        $res = cdp_fsHttpJson('POST', cdp_fsPaypalBase() . '/v1/oauth2/token',
            ['Authorization: Basic ' . base64_encode($id . ':' . $secret),
             'Content-Type: application/x-www-form-urlencoded', 'Accept: application/json'],
            'grant_type=client_credentials');
        if (!$res['ok']) {
            return ['error' => 'PayPal could not be reached: ' . $res['error'], 'unreachable' => true];
        }
        $j = json_decode($res['body']);
        if (!empty($j->access_token)) {
            return ['token' => (string) $j->access_token];
        }
        return ['error' => 'PayPal refused the API keys. Check the Client ID, Secret and live/sandbox setting.', 'unconfigured' => true];
    }
}

if (!function_exists('cdp_fsGhsToUsd')) {
    /** GHS -> USD at a GHS-per-USD rate; null when no usable rate. */
    function cdp_fsGhsToUsd($ghs, $rate)
    {
        $rate = (float) $rate;
        return $rate > 0 ? round((float) $ghs / $rate, 2) : null;
    }
}

if (!function_exists('cdp_fsInitPaypal')) {
    function cdp_fsInitPaypal($amountGhs, $reference, array $ctx = [])
    {
        $fail = fn($st, $msg) => ['ok' => false, 'status' => $st, 'url' => '', 'reference' => $reference, 'message' => $msg];
        $usd = cdp_fsGhsToUsd($amountGhs, $ctx['exchange_rate'] ?? 0);
        if ($usd === null || $usd < 0.01) {
            return $fail('invalid', 'There is no dollar exchange rate on this bill, so it cannot be paid by PayPal. Please use mobile money.');
        }
        $tok = cdp_fsPaypalToken();
        if (empty($tok['token'])) {
            return $fail(!empty($tok['unreachable']) ? 'failed' : 'unconfigured', $tok['error']);
        }
        $body = [
            'intent' => 'CAPTURE',
            'purchase_units' => [[
                'reference_id' => substr($reference, 0, 256),
                'custom_id'    => substr($reference, 0, 127),
                'invoice_id'   => substr($reference, 0, 127),
                'description'  => substr((string) ($ctx['description'] ?? ('Payment ' . $reference)), 0, 127),
                'amount'       => ['currency_code' => 'USD', 'value' => number_format($usd, 2, '.', '')],
            ]],
            'payment_source' => ['paypal' => ['experience_context' => array_filter([
                'brand_name'          => 'Swift Lane',
                'shipping_preference' => 'NO_SHIPPING',
                'user_action'         => 'PAY_NOW',
                'return_url'          => $ctx['return_url'] ?? null,
                'cancel_url'          => $ctx['cancel_url'] ?? ($ctx['return_url'] ?? null),
            ])]],
        ];
        $res = cdp_fsHttpJson('POST', cdp_fsPaypalBase() . '/v2/checkout/orders',
            ['Authorization: Bearer ' . $tok['token'], 'Content-Type: application/json',
             'PayPal-Request-Id: ' . $reference], json_encode($body));
        if (!$res['ok']) {
            return $fail('failed', 'PayPal could not be reached: ' . $res['error']);
        }
        $j = json_decode($res['body']);
        foreach ((array) ($j->links ?? []) as $l) {
            if (in_array($l->rel ?? '', ['payer-action', 'approve'], true) && !empty($l->href)) {
                return ['ok' => true, 'status' => 'initialized', 'url' => (string) $l->href,
                        'reference' => $reference, 'message' => '', 'usd' => $usd];
            }
        }
        $why = $j->details[0]->description ?? ($j->message ?? 'PayPal could not start the checkout.');
        return $fail('failed', (string) $why);
    }
}

if (!function_exists('cdp_fsVerifyPaypal')) {
    /**
     * Look the order up, capture it if the payer approved, and only report
     * success for a COMPLETED USD capture of at least the quoted dollars whose
     * custom_id is this reference. Returns the GHS equivalent as 'amount'.
     */
    function cdp_fsVerifyPaypal($reference, $expectedGhs = null)
    {
        $out = fn($ok, $st, $msg, $payload = null, $amt = null, $extra = []) =>
            array_merge(['ok' => $ok, 'status' => $st, 'payload' => $payload, 'amount' => $amt, 'message' => $msg], $extra);
        $intent = function_exists('cdp_fsIntentByRef') ? cdp_fsIntentByRef($reference) : null;
        if (!$intent || strtolower((string) $intent->mode) !== 'paypal') {
            // Counter-recorded PayPal rows have no checkout to look up: say so
            // without a verdict, so a re-check never flips them to failed.
            return $out(false, 'unknown', 'There is no online PayPal checkout with this reference to check against.', null, null, ['unreachable' => true]);
        }
        $q = [];
        parse_str((string) parse_url((string) $intent->checkout_url, PHP_URL_QUERY), $q);
        $orderId = preg_replace('/[^A-Z0-9]/i', '', (string) ($q['token'] ?? ''));
        if ($orderId === '') {
            return $out(false, 'failed', 'The PayPal checkout never opened for this payment.');
        }
        $rate = (float) $intent->exchange_rate;
        $expectedGhs = $expectedGhs !== null ? (float) $expectedGhs : (float) $intent->amount_ghs;
        $expectedUsd = cdp_fsGhsToUsd($expectedGhs, $rate);
        if ($expectedUsd === null) {
            return $out(false, 'failed', 'This payment has no exchange rate to check the dollars against.');
        }
        $tok = cdp_fsPaypalToken();
        if (empty($tok['token'])) {
            // "Cannot ask" must never read as "not paid".
            return $out(false, 'unconfigured', $tok['error'], null, null, ['unreachable' => true]);
        }
        $h = ['Authorization: Bearer ' . $tok['token'], 'Content-Type: application/json'];
        $res = cdp_fsHttpJson('GET', cdp_fsPaypalBase() . '/v2/checkout/orders/' . $orderId, $h);
        if (!$res['ok'] || $res['code'] >= 500) {
            return $out(false, 'pending', 'PayPal could not be reached. We will check again.', null, null, ['unreachable' => true]);
        }
        $order = json_decode($res['body']);
        $status = strtoupper((string) ($order->status ?? ''));
        if ($status === 'APPROVED') {
            $cap = cdp_fsHttpJson('POST', cdp_fsPaypalBase() . '/v2/checkout/orders/' . $orderId . '/capture',
                array_merge($h, ['PayPal-Request-Id: cap-' . $reference]), '{}');
            if (!$cap['ok'] || $cap['code'] >= 500) {
                return $out(false, 'pending', 'PayPal could not be reached to take the payment. We will check again.', null, null, ['unreachable' => true]);
            }
            $order = json_decode($cap['body']);
            $status = strtoupper((string) ($order->status ?? ''));
        }
        $payload = mb_substr((string) json_encode($order), 0, 4000);
        if (in_array($status, ['CREATED', 'SAVED', 'PAYER_ACTION_REQUIRED', 'APPROVED'], true)) {
            return $out(false, 'pending', 'The payment has not been approved in PayPal yet.', $payload);
        }
        if ($status !== 'COMPLETED') {
            $why = $order->details[0]->description ?? ($status !== '' ? 'PayPal reports this order as ' . strtolower($status) . '.' : 'PayPal did not confirm this payment.');
            return $out(false, 'failed', (string) $why, $payload);
        }
        $unit = $order->purchase_units[0] ?? null;
        $capture = $unit->payments->captures[0] ?? null;
        $custom = (string) ($capture->custom_id ?? ($unit->custom_id ?? ''));
        if ($custom !== '' && $custom !== $reference) {
            return $out(false, 'failed', 'This PayPal payment belongs to another checkout.', $payload);
        }
        $capStatus = strtoupper((string) ($capture->status ?? ''));
        if ($capStatus === 'REFUNDED') {
            return $out(false, 'reversed', 'PayPal refunded this payment.', $payload);
        }
        if ($capStatus === 'PARTIALLY_REFUNDED') {
            $capStatus = 'COMPLETED'; // we still hold the rest; staff see the refund in PayPal
        }
        if ($capStatus === 'PENDING') {
            return $out(false, 'pending', 'PayPal is still clearing this payment (' . strtolower((string) ($capture->status_details->reason ?? 'pending')) . ').', $payload);
        }
        $cur = strtoupper((string) ($capture->amount->currency_code ?? ''));
        $usd = round((float) ($capture->amount->value ?? 0), 2);
        if ($capStatus !== 'COMPLETED') {
            return $out(false, 'failed', 'PayPal reports this payment as ' . strtolower($capStatus ?: 'not completed') . '.', $payload);
        }
        if ($cur !== 'USD') {
            return $out(false, 'wrong_currency', 'PayPal settled this in ' . ($cur ?: 'another currency') . ', not USD.', $payload);
        }
        if ($usd + 0.009 < $expectedUsd) {
            return $out(false, 'amount_mismatch', 'PayPal received USD ' . number_format($usd, 2) . ' but USD ' . number_format($expectedUsd, 2) . ' was due.', $payload);
        }
        // Paid in full at the quoted rate: credit exactly the GHS quoted, so a
        // cent of conversion rounding never leaves the bill a few pesewas open.
        $ghs = $usd <= $expectedUsd + 0.009 ? round($expectedGhs, 2) : round($usd * $rate, 2);
        return $out(true, 'success', '', $payload, $ghs, ['usd' => $usd, 'gateway_id' => (string) ($capture->id ?? '')]);
    }
}

if (!function_exists('cdp_fsHttpJson')) {
    /** Small cURL helper. Returns ['ok'=>bool, 'body'=>string, 'error'=>string, 'code'=>int]. */
    function cdp_fsHttpJson($method, $url, array $headers, $body = null)
    {
        $curl = curl_init();
        $opts = [
            CURLOPT_URL            => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 30,
            CURLOPT_HTTP_VERSION   => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST  => strtoupper($method),
            CURLOPT_HTTPHEADER     => $headers,
        ];
        if ($body !== null) {
            $opts[CURLOPT_POSTFIELDS] = $body;
        }
        curl_setopt_array($curl, $opts);
        $resp = curl_exec($curl);
        $err  = curl_error($curl);
        $code = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);
        if ($err) {
            return ['ok' => false, 'body' => '', 'error' => $err, 'code' => 0];
        }
        return ['ok' => true, 'body' => (string) $resp, 'error' => '', 'code' => $code];
    }
}
