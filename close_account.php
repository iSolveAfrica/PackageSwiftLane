<?php
/**
 * Close account (M-CCloseAcct): a customer asks us to close their account. Nothing is deleted here: the request
 * becomes a support ticket (helpers/support.php, category "account") that the team works, after the open bills
 * are paid and the parcels in transit are collected. A data download (ZIP) has no backend yet and is shown as
 * not available. Phone: views/sl/phone/CloseAccount.php; web: views/sl/pages/CloseAccount.php.
 */
require_once 'loader.php';
require_once 'helpers/querys.php';
$user = new User();
$core = new Core();
require_once 'helpers/sl_view.php';
require_once 'helpers/sl_mx.php';
require_once 'helpers/csrf.php';
require_once 'helpers/support.php';
require_once 'helpers/loyalty.php';
sl_gate();
if (!sl_userIs('client')) { header('Location: error403.php'); exit; }
$uid = (int) $_SESSION['userid'];
$ready = cdp_csEnsureTables();
$me = sl_row('SELECT id, fname, lname, email, phone, locker FROM cdb_users WHERE id = :u', [':u' => $uid]);
$name = trim(($me->fname ?? '') . ' ' . ($me->lname ?? ''));

$reasons = ['no_ship' => 'I no longer ship here', 'price' => 'Prices are too high', 'slow' => 'Deliveries took too long', 'other_account' => 'I have another account', 'privacy' => 'Privacy concerns', 'other' => 'Something else'];
$subject = 'Account closure request';
$open = $ready ? cdp_csOne("SELECT id, public_ref, status, created_at FROM cdb_cs_tickets WHERE customer_id = :c AND subject = :s AND is_internal = 0 AND disposition IN ('none','archived')
    AND status NOT IN ('resolved','closed') ORDER BY id DESC LIMIT 1", [':c' => $uid, ':s' => $subject]) : null;

$error = '';
$sent = null;
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!cdp_csrf_validate_request()) {
        $error = 'Your session expired. Please try again.';
    } elseif (strtoupper(trim((string) ($_POST['confirm'] ?? ''))) !== 'CLOSE') {
        $error = 'Type CLOSE to confirm.';
    } elseif ($open) {
        $error = 'We already have your request (' . $open->public_ref . ').';
    } elseif (!$ready) {
        $error = 'Requests are not available right now. Please ask us in the chat.';
    } else {
        $reason = (string) ($_POST['reason'] ?? '');
        $note = trim((string) ($_POST['note'] ?? ''));
        $descr = "Please close my account.\nReason: " . ($reasons[$reason] ?? 'Not given') . ($note !== '' ? "\nNote: " . mb_substr($note, 0, 1000) : '')
            . "\nLocker: " . (($me->locker ?? '') !== '' ? $me->locker : '—') . "\nRequested from the app on " . date('j M Y H:i') . '.';
        $id = cdp_csTicketCreate(['customer_id' => $uid, 'subject' => $subject, 'description' => $descr, 'category' => 'account', 'channel' => 'portal', 'priority' => 'high'], 'customer', $uid, ['skip_ack' => true]);
        if ($id) {
            cdp_csMessageAdd(null, $id, 'customer', $uid, $descr, 'public', ['channel' => 'portal']);
            cdp_csAcknowledge($id);
            if (function_exists('cdp_activityLog')) {
                cdp_activityLog(['module' => 'customers', 'verb' => 'request', 'action' => 'customers.close_request', 'label' => 'Account closure requested', 'user_id' => $uid, 'entity_type' => 'user', 'entity_id' => $uid, 'entity_label' => $name]);
            }
            header('Location: close_account.php?sent=' . $id);
            exit;
        }
        $error = 'Your request could not be saved. Please try again.';
    }
}
if (!empty($_GET['sent'])) {
    $sent = $ready ? cdp_csTicketForCustomer((int) $_GET['sent'], $uid) : null;
}

// What has to be finished first: unpaid bills and parcels still on their way.
$bills = sl_rows("SELECT a.order_id AS id, CONCAT(COALESCE(a.order_prefix,''), COALESCE(a.order_no,'')) AS ref, a.total_order AS amt, (SELECT GROUP_CONCAT(i.order_item_description SEPARATOR ', ') FROM cdb_add_order_item i WHERE i.order_id = a.order_id) AS what
    FROM cdb_add_order a WHERE a.sender_id = :u AND COALESCE(a.is_deleted,0) = 0 AND a.status_invoice IN (2,23) AND a.status_courier <> 21 ORDER BY a.order_id DESC LIMIT 5", [':u' => $uid]);
$billsN = (int) sl_scalar('SELECT COUNT(*) FROM cdb_add_order WHERE sender_id = :u AND COALESCE(is_deleted,0) = 0 AND status_invoice IN (2,23) AND status_courier <> 21', [':u' => $uid]);
$transit = sl_rows("SELECT a.order_id AS id, CONCAT(COALESCE(a.order_prefix,''), COALESCE(a.order_no,'')) AS ref, st.mod_style AS st FROM cdb_add_order a LEFT JOIN cdb_styles st ON st.id = a.status_courier
    WHERE a.sender_id = :u AND COALESCE(a.is_deleted,0) = 0 AND a.status_courier NOT IN (8,15,21) ORDER BY a.order_id DESC LIMIT 5", [':u' => $uid]);
$transitN = (int) sl_scalar('SELECT COUNT(*) FROM cdb_add_order WHERE sender_id = :u AND COALESCE(is_deleted,0) = 0 AND status_courier NOT IN (8,15,21)', [':u' => $uid]);
$acc = sl_loyaltyEnabled() && sl_loyaltySettings()['loyalty_enabled'] === '1' ? sl_loyaltyAccount($uid, false) : null;

$d = [
    'name' => $name, 'first' => (string) ($me->fname ?? ''), 'email' => (string) ($me->email ?? ''), 'locker' => (string) ($me->locker ?? ''),
    'points' => $acc ? (int) $acc->points_balance : null,
    'reasons' => $reasons, 'error' => $error, 'ready' => $ready,
    'open' => $open ? ['id' => (int) $open->id, 'ref' => (string) $open->public_ref, 'at' => sl_date($open->created_at, 'j M Y'), 'status' => cdp_csPublicStatus($open->status)] : null,
    'sent' => $sent ? ['id' => (int) $sent->id, 'ref' => (string) $sent->public_ref] : null,
    'bills' => array_map(fn($b) => ['id' => (int) $b->id, 'ref' => (string) $b->ref, 'what' => (string) $b->what, 'amt' => sl_money((float) $b->amt), 'href' => 'my_bills.php?receipt=order:' . (int) $b->id], $bills),
    'billsN' => $billsN,
    'transit' => array_map(fn($t) => ['id' => (int) $t->id, 'ref' => (string) $t->ref, 'st' => (string) $t->st, 'href' => 'courier_view.php?id=' . (int) $t->id], $transit),
    'transitN' => $transitN,
    'blocking' => $billsN + $transitN,
    'csrf' => '<input type="hidden" name="' . h(cdp_csrf_param()) . '" value="' . h(cdp_csrf_token()) . '">',
    'dataExport' => false, // no export backend yet; the screen says so instead of pretending
];
sl_render('CloseAccount', ['id' => 'myaccount', 'title' => 'Close account', 'board' => 'MyAccount'], $d);
