<?php
// Campaigns: monitor every e-mail, SMS and WhatsApp campaign (Swift Lane UI: views/sl/pages/Campaigns.php).
require_once 'loader.php';
// The campaign list lives on the Send page; a report (?batch=) and the bulk-send overview (?all=1) stay here.
$user = new User();
$core = new Core();
// ?id= : one Send-page campaign, live (views/sl/pages/CampaignMonitor.php).
if (isset($_GET['id']) && (int) $_GET['id'] > 0) {
    require_once 'helpers/sl_view.php';
    sl_gate(['view_message_logs', 'manage_newsletter', 'push_notifications']);
    require_once 'helpers/querys.php';
    require_once 'helpers/comms_campaigns.php';
    $cmnId = (int) $_GET['id'];
    if (!cdp_commEnsureTables() || !cdp_cmpInScope($cmnId) || !cdp_opsOne('SELECT id FROM cdb_comm_campaigns WHERE id = :id', [':id' => $cmnId])) {
        header('Location: comms_send.php#campaigns', true, 302);
        exit;
    }
    cdp_cmpiEnsure();
    $cmnSample = cdp_commBaseVars((object) ['id' => 0, 'fname' => 'Ama', 'lname' => 'Mensah', 'locker' => 'SW1024']);
    sl_render('CampaignMonitor', ['id' => 'campaigns', 'title' => 'Campaign', 'board' => 'CampaignMonitor', 'wide' => true,
        'styles' => ['assets/swiftlane/comms_editor.css'], 'scripts' => ['dataJs/sl/comms_editor.js', 'dataJs/sl/campaign_monitor.js']], [
        'id' => $cmnId, 'sendUrl' => 'comms_send.php', 'canManage' => $user->cdp_hasPermission(['push_notifications', 'manage_newsletter']),
        'sample' => $cmnSample, 'senderSms' => function_exists('cdp_smsSenderId') ? (string) cdp_smsSenderId() : (string) ($core->site_name ?? 'SMS')]);
    exit;
}
if (!isset($_GET['batch']) && !isset($_GET['all']) && !isset($_GET['days']) && !isset($_GET['ch']) && !isset($_GET['q'])) {
    // Staff who may only read the message logs keep the read-only overview here.
    $user->cdp_getUserPermissions();
    $canCampaign = $user->cdp_hasPermission(['push_notifications', 'manage_newsletter']);
    header('Location: ' . ($canCampaign ? 'comms_send.php#campaigns' : 'campaigns.php?all=1'), true, 302);
    exit;
}
require_once 'helpers/sl_view.php';
sl_gate(['view_message_logs', 'manage_newsletter', 'push_notifications']);
require_once 'views/sl/data/campaigns.php';
sl_render('Campaigns', ['id' => 'campaigns', 'title' => 'Campaigns', 'board' => 'Campaigns', 'wide' => true], sl_campaignsData($user));
