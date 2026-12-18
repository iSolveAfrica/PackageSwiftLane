<?php
// *************************************************************************
// * Campaign monitor (campaigns.php?id=, views/sl/pages/CampaignMonitor.php)
// *                                                                       *
// * GET action=detail      the funnel per channel, timeline, failures,    *
// *                        links, activity and the content sent           *
// *     action=recipients  every message: state, channel, search, pages   *
// *     action=message     one message as the customer received it        *
// *     action=export      the recipients as CSV                          *
// * Staff with the message-log or a campaign permission; agency-restricted *
// * staff only reach their agency's campaigns (helpers/comms_campaigns.php)*
// * Pause / resume / cancel are POSTs to ajax/comms/send_ajax.php.         *
// *************************************************************************

require_once("../../loader.php");
require_once(__DIR__ . '/../../helpers/ajax_guard.php');
require_login();
require_once(__DIR__ . '/../../helpers/querys.php');
require_once(__DIR__ . '/../../helpers/comms.php');
require_once(__DIR__ . '/../../helpers/comms_campaigns.php');
require_once(__DIR__ . '/../../helpers/comms_campaign_insights.php');

if (cdp_opsRank() < 2) {
    cdp_opsOut(['success' => false, 'message' => 'Staff only.'], 403);
}
$user->cdp_getUserPermissions();
if (!$user->cdp_hasPermission(['view_message_logs', 'manage_newsletter', 'push_notifications'])) {
    cdp_opsOut(['success' => false, 'message' => 'You do not have access to campaigns.'], 403);
}
if (!cdp_cmpiEnsure()) {
    cdp_opsOut(['success' => false, 'message' => 'The campaign tables could not be prepared. The database user needs the ALTER privilege once.'], 500);
}
$action = (string) ($_GET['action'] ?? '');
$id = (int) ($_GET['id'] ?? 0);
if ($id <= 0 || !cdp_cmpInScope($id)) {
    cdp_opsOut(['success' => false, 'message' => 'Campaign not found.'], 404);
}

switch ($action) {
    case 'detail':
        $d = cdp_cmpiDetail($id);
        if (!$d) {
            cdp_opsOut(['success' => false, 'message' => 'Campaign not found.'], 404);
        }
        $d['can']['manage'] = $user->cdp_hasPermission(['push_notifications', 'manage_newsletter']);
        cdp_opsOut(['success' => true, 'campaign' => $d]);

    case 'recipients':
        $r = cdp_cmpiRecipients($id, ['state' => (string) ($_GET['state'] ?? ''), 'channel' => (string) ($_GET['channel'] ?? ''),
            'q' => (string) ($_GET['q'] ?? ''), 'page' => (int) ($_GET['page'] ?? 1), 'per' => 50]);
        cdp_opsOut(['success' => true] + $r);

    case 'message':
        $m = cdp_cmpiMessage($id, (int) ($_GET['msg'] ?? 0));
        if (!$m) {
            cdp_opsOut(['success' => false, 'message' => 'Message not found.'], 404);
        }
        cdp_opsOut(['success' => true, 'message' => $m]);

    case 'export':
        if (function_exists('cdp_activityLog')) {
            cdp_activityLog(['module' => 'communications', 'verb' => 'export', 'action' => 'campaign.export', 'entity_type' => 'campaign', 'entity_id' => $id,
                'summary' => 'Campaign recipients exported: #' . $id]);
        }
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="campaign-' . $id . '-recipients.csv"');
        header('Cache-Control: no-store');
        cdp_cmpiExportCsv($id);
        exit;
}
cdp_opsOut(['success' => false, 'message' => 'Unknown action.'], 400);
