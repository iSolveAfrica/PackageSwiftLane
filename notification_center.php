<?php
/**
 * notification_center.php: replaced by Communications > Automations (comms_automations.php); kept for bookmarks and old links.
 * On a phone it is the short list of what customers are told and when (views/sl/phone/NotificationCenter.php).
 */
require_once 'loader.php';
require_once 'helpers/sl_view.php';
require_once 'helpers/sl_phone.php';
if (sl_phoneView('NotificationCenter') !== '') {
    $user = new User();
    $core = new Core();
    sl_gate();
    require_once 'helpers/ops_db.php';
    if (cdp_opsRank() < 2) {
        header('Location: error403.php');
        exit;
    }
    require_once 'views/sl/data/comms_automations.php';
    sl_render('NotificationCenter', ['id' => 'commsautomations', 'title' => 'Notification control', 'board' => 'NotificationCenter'], sl_commsAutomationsData($user));
    exit;
}
header('Location: comms_automations.php', true, 302);
exit;
