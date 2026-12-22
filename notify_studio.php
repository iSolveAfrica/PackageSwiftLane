<?php
/**
 * notify_studio.php: the Notification Studio is replaced by Communications >
 * Status messages (comms_statuses.php), which reuses its engine
 * (helpers/notify_studio.php, helpers/notify_drafts.php). Deep links keep working:
 *   ?key= / ?t= status:<id>               -> comms_statuses.php?status=<id>
 *   comms:<event>                         -> comms_automations.php?edit=<event>
 *   action:shipment.registered            -> the "Shipment registered" old-screen message
 */
$k = $_GET['key'] ?? ($_GET['t'] ?? '');
$k = is_string($k) ? $k : '';
// On a phone: one message, its channels and a test (views/sl/phone/NotifyStudio.php), with the same data and endpoint.
require_once 'loader.php';
require_once 'helpers/sl_view.php';
require_once 'helpers/sl_phone.php';
if (sl_phoneView('NotifyStudio') !== '') {
    $user = new User();
    $core = new Core();
    sl_gate();
    require_once 'helpers/ops_db.php';
    if (cdp_opsRank() < 2) {
        header('Location: error403.php');
        exit;
    }
    require_once 'views/sl/data/comms_automations.php';
    sl_render('NotifyStudio', ['id' => 'commsstatuses', 'title' => 'Notification studio', 'board' => 'NotifyStudio'], sl_commsAutomationsData($user) + ['asked' => preg_replace('/^comms:/', '', $k)]);
    exit;
}
$to = 'comms_statuses.php';
if (preg_match('/^status:([0-9]{1,6})$/', $k, $m)) {
    $to = 'comms_statuses.php?status=' . (int) $m[1];
} elseif (preg_match('/^comms:([a-z_]{3,40})$/', $k, $m)) {
    $to = 'comms_automations.php?edit=' . rawurlencode($m[1]);
} elseif ($k === 'action:shipment.registered') {
    $to = 'comms_automations.php?edit=' . rawurlencode('legacy:shipment_registered');
}
header('Location: ' . $to, true, 302);
exit;
