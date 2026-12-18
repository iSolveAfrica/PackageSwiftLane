<?php
// ============================================================================
// Gateway return landing (Paystack, Hubtel, PayPal) — where the customer's browser comes back to after
// the mobile-money checkout.
//
// This page NEVER trusts the query string. Paystack appends ?reference=... and
// nothing else meaningful; the actual outcome is established by calling
// Paystack server-to-server (cdp_fsCompleteIntent -> /transaction/verify).
// A customer editing the URL to another reference gets nothing: the intent is
// checked against their own session id.
//
// Losing this callback is expected and harmless (browser closed, network
// dropped) — ajax/gateway/paystack_webhook.php completes the same intent
// through the same idempotent path.
// ============================================================================

require_once("loader.php");
require_once(__DIR__ . '/helpers/fs_payments.php');

$user = new User();
$core = new Core();

require_once 'helpers/sl_view.php';
sl_gate(); // login, like before (no extra permission)

$reference = trim((string) ($_GET['reference'] ?? $_GET['trxref'] ?? ''));
$sid = (int) ($_SESSION['userid'] ?? 0);

$state = 'failed';
$message = 'We could not confirm that payment.';
$intentRow = null;

if ($reference !== '') {
    $intent = cdp_fsIntentByRef($reference);
    if (!$intent || (int) $intent->sender_id !== $sid) {
        $state = 'failed';
        $message = 'That payment does not belong to your account.';
    } else {
        $intentRow = $intent;
        if (!empty($_GET['cancelled']) && $intent->status === 'pending') {
            // The customer backed out on the Hubtel / PayPal page: nothing was taken.
            // A late gateway callback can still complete a 'failed' intent.
            cdp_fsMarkIntent($reference, 'failed', 'Cancelled by the customer');
            $res = ['status' => 'failed', 'message' => 'You cancelled the payment. Nothing was charged.'];
        } else {
            $res = cdp_fsCompleteIntent($reference);
        }
        $state = $res['status'];
        $message = $res['message'];
        if ($state === 'already') {
            $state = 'success';
        }
    }
}

// Swift Lane design: views/sl/pages/PaymentReturn.php
sl_render('PaymentReturn', ['id' => 'bills', 'title' => $state === 'success' ? 'Payment confirmed' : ($state === 'pending' ? 'Payment pending' : 'Payment not confirmed'), 'board' => ''],
    ['state' => $state, 'message' => (string) $message, 'reference' => $reference,
     // phone screen (views/sl/phone/PaymentReturn.php): the amount and bill of this customer's own intent
     'intent' => $intentRow ? cdp_fsIntentByRef($reference) : null,
     'billNo' => $intentRow && (int) $intentRow->consolidate_id > 0 ? (string) sl_scalar('SELECT CONCAT(c_prefix, c_no) FROM cdb_consolidate WHERE consolidate_id = :c', [':c' => (int) $intentRow->consolidate_id], '') : '',
     'canPay' => $user->cdp_hasPermission('pay_my_bills')]);
