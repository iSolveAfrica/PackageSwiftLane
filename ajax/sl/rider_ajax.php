<?php
/**
 * Rider writes: assign / unassign a job (dispatch board), mark a pickup collected
 * or a delivery failed (rider app), and record rider settlements.
 * Deliveries with photo + receiver go through the legacy endpoint
 * ajax/courier/add_courier_delivered_ajax.php (pickup-code gate, notifications).
 */
require_once __DIR__ . '/../../loader.php';
require_once __DIR__ . '/../../helpers/ajax_guard.php';
require_once __DIR__ . '/../../helpers/sl_view.php';
require_once __DIR__ . '/../../helpers/activity_log.php';
require_once __DIR__ . '/../../helpers/querys.php';
require_once CDP_ROOT . '/views/sl/data/riders.php';
require_once CDP_ROOT . '/helpers/rider_money.php';
require_login();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') sl_json(['success' => false, 'message' => 'POST required'], 405);
if (CDP_APP_MODE_DEMO === true) sl_json(['success' => false, 'message' => 'Demo mode: changes are disabled'], 403);
$core = new Core(); // system timezone and currency: settlements are worked out in the site currency
$op = (string) ($_POST['op'] ?? '');
$db = new Conexion();
$me = (int) $_SESSION['userid'];

/** Load a job inside the agency scope. */
$job = function (int $id) {
    $j = sl_row('SELECT o.order_id, o.order_prefix, o.order_no, o.driver_id, o.status_courier, o.is_pickup, o.sender_id FROM cdb_add_order o WHERE o.order_id = :id AND o.is_deleted = 0' . sl_rdScope(), [':id' => $id]);
    if (!$j) sl_json(['success' => false, 'message' => 'Package not found'], 404);
    return $j;
};
$track = function ($j, int $status, string $comment) use ($db, $me) {
    $db->cdp_query('INSERT INTO cdb_courier_track (order_id, order_track, comments, t_date, status_courier, user_id) VALUES (:o, :t, :c, NOW(), :s, :u)');
    $db->bind(':o', $j->order_id); $db->bind(':t', $j->order_prefix . $j->order_no); $db->bind(':c', $comment); $db->bind(':s', $status); $db->bind(':u', $me);
    $db->cdp_execute();
};

switch ($op) {
    case 'assign':
    case 'unassign':
        require_permission(['dispatch_riders', 'assign_drivers', 'assign_driver_pickup']);
        $j = $job((int) ($_POST['id'] ?? 0));
        if (sl_tableExists('cdb_delivery_claims') && sl_scalar("SELECT COUNT(*) FROM cdb_delivery_claims WHERE module='air' AND order_id=:i", [':i'=>(int)$j->order_id])) sl_json(['success'=>false,'message'=>'Use Customer delivery requests to manage this parcel'],409);
        $trk = $j->order_prefix . $j->order_no;
        if ($op === 'assign') {
            $rid = (int) ($_POST['driver_id'] ?? 0);
            $riders = sl_rdRiders(true);
            if (!isset($riders[$rid])) sl_json(['success' => false, 'message' => 'Pick an active rider'], 422);
            cdp_updateDriverCourier(['id_shipment' => $j->order_id, 'driver_id' => $rid]);
            if (sl_columnExists('cdb_add_order', 'assigned_at')) { $db->cdp_query('UPDATE cdb_add_order SET assigned_at = NOW() WHERE order_id = :id'); $db->bind(':id', $j->order_id); $db->cdp_execute(); }
            if (function_exists('cdp_insertNotification')) {
                $nid = cdp_insertNotification(['user_id' => $me, 'order_id' => $j->order_id, 'notification_description' => "Package $trk assigned to you", 'shipping_type' => $j->is_pickup ? '3' : '1', 'notification_date' => date('Y-m-d H:i:s')]);
                if ($nid && function_exists('cdp_insertNotificationsUsers')) cdp_insertNotificationsUsers($nid, $rid);
            }
            cdp_activityLog(['module' => 'drivers', 'verb' => 'assign', 'action' => 'dispatch.assign', 'action_label' => 'Assigned rider', 'outcome' => 'ok', 'entity_type' => $j->is_pickup ? 'pickup' : 'shipment', 'entity_id' => $j->order_id, 'entity_label' => $trk, 'summary' => "assigned $trk to " . $riders[$rid]->name, 'meta' => ['driver_id' => $rid, 'from' => (int) $j->driver_id]]);
            sl_json(['success' => true, 'message' => "$trk assigned to " . $riders[$rid]->name]);
        }
        $db->cdp_query('UPDATE cdb_add_order SET driver_id = NULL WHERE order_id = :id'); $db->bind(':id', $j->order_id); $db->cdp_execute();
        cdp_activityLog(['module' => 'drivers', 'verb' => 'assign', 'action' => 'dispatch.unassign', 'action_label' => 'Unassigned rider', 'outcome' => 'ok', 'entity_type' => 'shipment', 'entity_id' => $j->order_id, 'entity_label' => $trk, 'summary' => "unassigned $trk from rider #" . (int) $j->driver_id]);
        sl_json(['success' => true, 'message' => "$trk is back on the board"]);
    case 'collected':
    case 'failed':
    case 'onroute':
        $j = $job((int) ($_POST['id'] ?? 0));
        $isOwn = (int) $j->driver_id === $me;
        if (!$isOwn) require_permission(['dispatch_riders', 'complete_pickup']);
        $trk = $j->order_prefix . $j->order_no;
        $note = mb_substr(trim((string) ($_POST['note'] ?? '')), 0, 250);
        if ($op === 'collected') {
            if (!(int) $j->is_pickup || !in_array((int) $j->status_courier, SL_RD_OPEN_PICKUP, true)) sl_json(['success' => false, 'message' => 'Only an open pickup can be marked collected'], 422);
            $status = 15;
            $receiver = mb_substr(trim((string) ($_POST['person'] ?? '')), 0, 150);
            if ($receiver === '') sl_json(['success' => false, 'message' => 'Who handed it over?', 'errors' => ['person' => 'Required']], 422);
            $photo = '';
            if (!empty($_FILES['photo']['name']) && is_uploaded_file($_FILES['photo']['tmp_name'])) {
                // Image type detected from the contents and stored under our own name with that
                // type's extension (helpers/uploads.php); driver_files/ is web-served.
                require_once CDP_ROOT . '/helpers/uploads.php';
                $up = cdp_uploadStore($_FILES['photo'], CDP_ROOT . '/driver_files', 'pod_' . (int) $j->order_id, 'images', 8 * 1048576);
                if (!$up['ok']) sl_json(['success' => false, 'message' => 'Photo must be an image under 8 MB'], 422);
                $photo = 'driver_files/' . $up['name'];
            }
            $db->cdp_query('UPDATE cdb_add_order SET status_courier = 15, person_receives = :p' . (sl_columnExists('cdb_add_order', 'pod_at') ? ', pod_receiver = :p2, pod_at = NOW()' . ($photo ? ', pod_photo = :ph' : '') : '') . ' WHERE order_id = :id AND status_courier IN (' . implode(',', SL_RD_OPEN_PICKUP) . ')');
            $db->bind(':p', $receiver); if (sl_columnExists('cdb_add_order', 'pod_at')) { $db->bind(':p2', $receiver); if ($photo) $db->bind(':ph', $photo); }
            $db->bind(':id', $j->order_id);
            if ($db->cdp_execute() === false) sl_json(['success' => false, 'message' => 'Not saved because of a system problem. Try again.'], 500);
            if ($db->cdp_rowCount() !== 1) sl_json(['success' => false, 'message' => $trk . ' was changed by someone else. Reload the page to see it.'], 409);
            $track($j, 15, 'Collected by rider from ' . $receiver . ($note ? ' · ' . $note : ''));
            cdp_activityLogStatus('pickups', 'pickup', $j->order_id, $trk, 15, cdp_activityStatusName(15));
            sl_json(['success' => true, 'message' => "$trk collected", 'reload' => true]);
        }
        if ($op === 'onroute') {
            // Only from a status a rider can leave with; a delivered or cancelled parcel is never reopened by a late tap.
            $db->cdp_query('UPDATE cdb_add_order SET status_courier = 7 WHERE order_id = :id AND status_courier <> 7 AND status_courier IN (' . implode(',', SL_RD_OPEN_DELIVERY) . ')');
            $db->bind(':id', $j->order_id);
            if ($db->cdp_execute() === false) sl_json(['success' => false, 'message' => 'Not saved because of a system problem. Try again.'], 500);
            if ($db->cdp_rowCount() !== 1) {
                $is = (int) sl_scalar('SELECT status_courier FROM cdb_add_order WHERE order_id = :id', [':id' => (int) $j->order_id]);
                if ($is === 7) sl_json(['success' => true, 'message' => "$trk on route", 'reload' => true]);
                sl_json(['success' => false, 'message' => $trk . ' is ' . str_replace('_', ' ', (string) cdp_activityStatusName($is)) . ' now, so it cannot go on route. Reload the page to see your jobs.', 'reload' => true], 409);
            }
            $track($j, 7, 'Out for delivery with rider');
            cdp_activityLogStatus('shipments', 'shipment', $j->order_id, $trk, 7, cdp_activityStatusName(7));
            sl_json(['success' => true, 'message' => "$trk on route", 'reload' => true]);
        }
        // failed attempt: status stays, a track note is written
        $track($j, (int) $j->status_courier, 'Failed attempt: ' . ($note ?: 'customer not available'));
        cdp_activityLog(['module' => $j->is_pickup ? 'pickups' : 'shipments', 'verb' => 'status', 'action' => 'rider.failed', 'action_label' => 'Failed attempt', 'outcome' => 'ok', 'entity_type' => 'shipment', 'entity_id' => $j->order_id, 'entity_label' => $trk, 'summary' => "failed attempt on $trk" . ($note ? ": $note" : '')]);
        sl_json(['success' => true, 'message' => 'Attempt recorded', 'reload' => true]);
    case 'settle':
        require_permission('manage_rider_fees');
        if (!sl_tableExists('cdb_rider_settlements')) sl_json(['success' => false, 'message' => 'Run the database upgrade first'], 409);
        $rid = (int) ($_POST['driver_id'] ?? 0);
        $riders = sl_rdRiders();
        if (!isset($riders[$rid])) sl_json(['success' => false, 'message' => 'Rider not found'], 404);
        $from = (string) ($_POST['from'] ?? ''); $to = (string) ($_POST['to'] ?? '');
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $to) || $from > $to) sl_json(['success' => false, 'message' => 'Bad period'], 422);
        sl_rmLock($rid);
        if (sl_scalar('SELECT COUNT(*) FROM cdb_rider_settlements WHERE driver_id = :d AND period_end >= :f', [':d' => $rid, ':f' => $from])) sl_json(['success' => false, 'message' => 'This period is already settled'], 422);
        $due = sl_rmPeriodDue($rid, $from, $to);
        if ($due['rid'] <= 0) sl_json(['success' => false, 'message' => 'Nothing is left to pay ' . $riders[$rid]->name . ' for this period. Payout requests already paid count too.'], 409);
        // The amount on the form is what staff pay out, so it must still be right when it is saved.
        if (isset($_POST['expect']) && abs((float) $_POST['expect'] - $due['rid']) > 0.005) sl_json(['success' => false, 'message' => $riders[$rid]->name . ' is now owed ' . sl_moneyExact($due['rid']) . ' for this period. Reload the page and check the amount before you pay.'], 409);
        $db->cdp_query('INSERT INTO cdb_rider_settlements (driver_id, period_start, period_end, deliveries, pickups, gross, rider_share, status, paid_at, paid_by, note) VALUES (:d, :f, :t, :n, :p, :g, :r, :st, :pa, :pb, :no)');
        $paid = !empty($_POST['paid']);
        $db->bind(':d', $rid); $db->bind(':f', $from); $db->bind(':t', $to); $db->bind(':n', $due['n'] - $due['pickups']); $db->bind(':p', $due['pickups']); $db->bind(':g', $due['fees']); $db->bind(':r', $due['rid']);
        $db->bind(':st', $paid ? 'paid' : 'pending'); $db->bind(':pa', $paid ? date('Y-m-d H:i:s') : null); $db->bind(':pb', $paid ? $me : null); $db->bind(':no', mb_substr(trim((string) ($_POST['note'] ?? '')), 0, 255));
        if ($db->cdp_execute() === false) sl_json(['success' => false, 'message' => 'The settlement was not saved because of a system problem. Try again.'], 500);
        cdp_activityLog(['module' => 'drivers', 'verb' => 'payment', 'action' => 'rider.settle', 'action_label' => 'Rider settlement', 'outcome' => 'ok', 'entity_type' => 'user', 'entity_id' => $rid, 'entity_label' => $riders[$rid]->name, 'summary' => 'settled ' . $riders[$rid]->name . " $from – $to: " . sl_moneyExact($due['rid']) . ($paid ? ' (paid)' : '')]);
        sl_json(['success' => true, 'message' => 'Settlement recorded', 'reload' => true]);
    case 'settle_paid':
        require_permission('manage_rider_fees');
        $sid = (int) ($_POST['id'] ?? 0);
        $row = sl_row('SELECT * FROM cdb_rider_settlements WHERE id = :id', [':id' => $sid]);
        if (!$row) sl_json(['success' => false, 'message' => 'Settlement not found'], 404);
        sl_rmLock((int) $row->driver_id);
        $row = sl_row('SELECT * FROM cdb_rider_settlements WHERE id = :id', [':id' => $sid]);
        if (!$row || $row->status !== 'pending') sl_json(['success' => false, 'message' => 'This settlement is already marked paid'], 409);
        // A payout request paid since then came out of the same money: only the rest may be paid.
        $owed = max(0.0, sl_rmBalance((int) $row->driver_id)['owed']);
        if ((float) $row->rider_share > $owed + 0.005) {
            $db->cdp_query("UPDATE cdb_rider_settlements SET rider_share = :r, status = :s, paid_at = :t, paid_by = :u, note = :n WHERE id = :id AND status = 'pending'");
            $closed = $owed <= 0;
            $db->bind(':r', $owed); $db->bind(':s', $closed ? 'paid' : 'pending'); $db->bind(':t', $closed ? date('Y-m-d H:i:s') : null); $db->bind(':u', $closed ? $me : null);
            $db->bind(':n', mb_substr(trim($row->note . ' · was ' . sl_moneyExact($row->rider_share) . ', part paid through payout requests', ' ·'), 0, 255)); $db->bind(':id', $sid);
            if ($db->cdp_execute() === false) sl_json(['success' => false, 'message' => 'The settlement was not saved because of a system problem. Try again.'], 500);
            cdp_activityLog(['module' => 'drivers', 'verb' => 'update', 'action' => 'rider.settle_reduced', 'action_label' => 'Settlement lowered', 'outcome' => 'ok', 'entity_type' => 'user', 'entity_id' => (int) $row->driver_id, 'summary' => 'settlement #' . $sid . ' lowered from ' . sl_moneyExact($row->rider_share) . ' to ' . sl_moneyExact($owed) . ': the rest was paid through payout requests']);
            sl_json(['success' => $closed, 'message' => $closed ? 'Already paid in full through payout requests. The settlement is closed with nothing more to pay.'
                : 'Part of this was already paid through a payout request. Only ' . sl_moneyExact($owed) . ' is left, and the settlement now shows that. Reload the page, pay that amount, then mark it paid.', 'reload' => true], $closed ? 200 : 409);
        }
        $db->cdp_query("UPDATE cdb_rider_settlements SET status = 'paid', paid_at = NOW(), paid_by = :u WHERE id = :id AND status = 'pending'"); $db->bind(':u', $me); $db->bind(':id', $sid);
        if ($db->cdp_execute() === false) sl_json(['success' => false, 'message' => 'The settlement was not saved because of a system problem. Try again.'], 500);
        cdp_activityLog(['module' => 'drivers', 'verb' => 'payment', 'action' => 'rider.settle_paid', 'action_label' => 'Rider paid', 'outcome' => 'ok', 'entity_type' => 'user', 'entity_id' => (int) $row->driver_id, 'summary' => 'marked settlement #' . $sid . ' paid (' . sl_moneyExact($row->rider_share) . ')']);
        sl_json(['success' => true, 'message' => 'Marked paid']);
    default:
        sl_json(['success' => false, 'message' => 'Unknown operation'], 422);
}
