<?php
/**
 * Check a proof of payment (payments_verify.php).
 *   op=confirm  kind (shipment|package|consolidation|consolidation_packages), id   the money is in: invoice paid (status 1)
 *   op=wrong    kind, id, reason                                                   back to unpaid (status 2), the proof is taken off
 * Staff with verify_payments (or the consolidation permission), inside their branch, and never the person who attached the proof.
 */
require_once __DIR__ . '/../../loader.php';
require_once __DIR__ . '/../../helpers/ajax_guard.php';
require_once __DIR__ . '/../../helpers/sl_view.php';
require_once __DIR__ . '/../../helpers/activity_log.php';
require_once __DIR__ . '/../../helpers/querys.php';
require_once __DIR__ . '/../../views/sl/data/pay_verify.php';
require_login();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') sl_json(['success' => false, 'message' => 'POST required'], 405);
if (CDP_APP_MODE_DEMO === true) sl_json(['success' => false, 'message' => 'Demo mode: changes are disabled'], 403);
cdp_financeGuardAjax();
$kind = (is_string($_POST['kind'] ?? null) ? $_POST['kind'] : '');
$op = (is_string($_POST['op'] ?? null) ? $_POST['op'] : '');
$k = sl_pvAllowed($user)[$kind] ?? null;
if (!$k) sl_json(['success' => false, 'message' => 'Not allowed'], 403);
$p = sl_pvOne($user, $kind, (int) ($_POST['id'] ?? 0));
if (!$p) sl_json(['success' => false, 'message' => 'Payment not found'], 404);
if ((int) $p->status_invoice !== 3 || (string) $p->url_payment_attach === '') sl_json(['success' => false, 'message' => 'Somebody already checked this payment.'], 409);
if (sl_pvRecorder($k[5], (int) $p->id, $p->payment_date) === (int) $_SESSION['userid']) sl_json(['success' => false, 'message' => 'You recorded this payment, so somebody else has to check it.'], 403);

/** In-app notice to the customer, as the older confirm pages write it. */
$tell = function (string $text) use ($p, $k) {
    $db = new Conexion;
    $db->cdp_query('INSERT INTO cdb_notifications (user_id, order_id, notification_description, shipping_type, notification_date) VALUES (:u, :o, :d, :t, :n)');
    foreach ([':u' => (int) $_SESSION['userid'], ':o' => (int) $p->id, ':d' => mb_substr($text, 0, 350), ':t' => $k[5], ':n' => date('Y-m-d H:i:s')] as $b => $v) $db->bind($b, $v);
    if ($db->cdp_execute() && (int) $p->sender_id > 0) cdp_insertNotificationsUsers((int) $db->dbh->lastInsertId(), (int) $p->sender_id);
};
$log = fn(string $action, string $label, string $summary, array $changes) => cdp_activityLog(['module' => 'finance', 'action' => $action, 'label' => $label, 'verb' => 'update', 'outcome' => 'success', 'summary' => $summary,
    'entity_type' => $kind, 'entity_id' => (int) $p->id, 'entity_label' => $p->track, 'changes' => $changes]);

if ($op === 'confirm') {
    $r = cdp_opsX("UPDATE {$k[0]} SET status_invoice = 1 WHERE {$k[1]} = :id AND status_invoice = 3", [':id' => (int) $p->id]);
    if (empty($r['rows'])) sl_json(['success' => false, 'message' => 'Somebody already checked this payment.'], 409);
    if ($k[0] === 'cdb_add_order') {
        require_once __DIR__ . '/../../helpers/money_guard.php';
        try {
            cdp_clearForDelivery((int) $p->id, (int) $_SESSION['userid']); // paid and checked: it may be handed over
        } catch (Throwable $e) {
            error_log('Paid parcel ' . $p->track . ' not cleared: ' . $e->getMessage());
        }
    }
    $log('confirm_payment', 'Confirmed payment', 'Payment confirmed for ' . $p->track, ['status_invoice' => ['old' => 3, 'new' => 1]]);
    $tell('Your payment for ' . $p->track . ' is confirmed. Thank you.');
    sl_json(['success' => true, 'message' => 'Payment confirmed']);
}
if ($op === 'wrong') {
    $why = mb_substr(trim(preg_replace('/\s+/u', ' ', (is_string($_POST['reason'] ?? null) ? $_POST['reason'] : ''))), 0, 200);
    if ($why === '') sl_json(['success' => false, 'message' => 'Say what is wrong, so the customer can put it right.'], 422);
    $r = cdp_opsX("UPDATE {$k[0]} SET status_invoice = 2, url_payment_attach = NULL WHERE {$k[1]} = :id AND status_invoice = 3", [':id' => (int) $p->id]);
    if (empty($r['rows'])) sl_json(['success' => false, 'message' => 'Somebody already checked this payment.'], 409);
    $log('reject_payment', 'Payment not accepted', 'Payment not accepted for ' . $p->track . ': ' . $why, ['status_invoice' => ['old' => 3, 'new' => 2], 'proof' => ['old' => (string) $p->url_payment_attach, 'new' => '']]);
    $tell('We could not confirm your payment for ' . $p->track . '. ' . $why);
    sl_json(['success' => true, 'message' => 'Sent back. The bill is open again']);
}
sl_json(['success' => false, 'message' => 'Unknown action'], 400);
