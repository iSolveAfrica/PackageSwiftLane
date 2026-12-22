<?php
/**
 * A customer replaces one of their own live pickup codes (pickup_codes.php?code=ID). The old code stops working and the
 * same parcels get a new one through cdp_pickupCodeIssue(). Nothing is sent to anyone and the answer never carries the
 * code itself; the page reads it from the customer's own list. A code staff have already checked is left alone.
 */
require_once __DIR__ . '/../../loader.php';
require_once __DIR__ . '/../../helpers/ajax_guard.php';
require_once __DIR__ . '/../../helpers/sl_view.php';
require_once __DIR__ . '/../../helpers/pickup_code.php';
$user = new User;
require_login();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') sl_json(['success' => false, 'message' => 'POST required'], 405);
if (CDP_APP_MODE_DEMO === true) sl_json(['success' => false, 'message' => 'Demo mode: changes are disabled'], 403);
if (!sl_userIs('client')) sl_json(['success' => false, 'message' => 'Only the owner of the parcels can do this'], 403);
$uid = (int) $_SESSION['userid'];
$id = (int) ($_POST['code_id'] ?? 0);
require_once __DIR__ . '/../../views/sl/data/get_parcel.php';
$view = sl_pickupCodeView($uid, $id);
if (!$view) sl_json(['success' => false, 'message' => 'This code is not in use any more. Open your codes again.'], 404);
if ($view['status'] !== 'active') sl_json(['success' => false, 'message' => 'Our staff have already checked this code. Ask them at the counter.'], 409);

// One lock per customer, so two taps can never make two codes; at most 3 new codes in 24 hours, one a minute.
$db = new Conexion;
$lock = 'sl_code_new_' . $uid;
$db->cdp_query('SELECT GET_LOCK(:l, 5) AS ok');
$db->bind(':l', $lock);
$got = $db->cdp_registro();
if (!$got || (int) $got->ok !== 1) sl_json(['success' => false, 'message' => 'Please try again in a moment'], 409);
$answer = function (array $j, int $http = 200) use ($db, $lock) {
    $db->cdp_query('SELECT RELEASE_LOCK(:l)');
    $db->bind(':l', $lock);
    $db->cdp_execute();
    sl_json($j, $http);
};
$made = sl_row("SELECT COUNT(*) AS n, SUM(created_at > :m) AS now1 FROM cdb_pickup_codes WHERE owner_id = :u AND context = 'customer_new' AND created_at > :d", [':u' => $uid, ':m' => date('Y-m-d H:i:s', time() - 60), ':d' => date('Y-m-d H:i:s', time() - 86400)]);
if ((int) ($made->now1 ?? 0) > 0) $answer(['success' => false, 'message' => 'You just got a new code. Wait a minute before asking for another.'], 429);
if ((int) ($made->n ?? 0) >= 3) $answer(['success' => false, 'message' => 'You have had 3 new codes today. Ask us in the chat if you need help.'], 429);

$ids = array_map(fn($p) => (int) $p['id'], $view['parcels']);
$module = (string) $view['code']->module;
$db->cdp_query("UPDATE cdb_pickup_codes SET status = 'replaced' WHERE id = :id AND owner_id = :u AND status = 'active'");
$db->bind(':id', $id);
$db->bind(':u', $uid);
$db->cdp_execute();
if ((int) $db->cdp_rowCount() !== 1) $answer(['success' => false, 'message' => 'This code just changed. Open your codes again.'], 409);
$res = ['success' => false];
try {
    if ($ids) $res = cdp_pickupCodeIssue($module, $ids, 'customer_new', $uid);
} catch (Throwable $e) {
    error_log('pickup code new: ' . $e->getMessage());
}
if (empty($res['success'])) {
    // Could not make a new one: the customer keeps the code they had.
    $db->cdp_query("UPDATE cdb_pickup_codes SET status = 'active' WHERE id = :id AND owner_id = :u AND status = 'replaced'");
    $db->bind(':id', $id);
    $db->bind(':u', $uid);
    $db->cdp_execute();
    $answer(['success' => false, 'message' => 'No new code was made. Your code still works.'], 500);
}
cdp_pickupCodeLog($module, $ids, 'pickup_code.customer_new', 'Customer replaced their own pickup code');
$answer(['success' => true, 'message' => 'New code ready', 'code_id' => (int) $res['code_id']]);
