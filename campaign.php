<?php
/** One campaign on a phone (M-CampMon): its real delivery numbers. The computer page is campaigns.php?id=. Same permissions and agency scope. */
require_once 'loader.php';
$user = new User(); $core = new Core();
require_once 'helpers/sl_view.php';
require_once 'helpers/sl_device.php';
sl_gate(['view_message_logs', 'manage_newsletter', 'push_notifications']);
if (sl_userIs('client') || sl_userIs('driver')) { header('Location: error403.php'); exit; }
require_once 'helpers/querys.php';
require_once 'helpers/comms_campaigns.php';
$id = (int) ($_GET['id'] ?? 0);
if ($id <= 0 || !cdp_commEnsureTables() || !cdp_cmpInScope($id) || ($st = (string) cdp_opsVal('SELECT status FROM cdb_comm_campaigns WHERE id = :id', [':id' => $id], '')) === '') { header('Location: campaigns.php?all=1'); exit; }
if (!sl_isPhone()) { header('Location: campaigns.php?id=' . $id); exit; }
if (in_array($st, ['draft', 'pending'], true)) { header('Location: campaigns.php?check=' . $id); exit; }
require_once 'helpers/comms_campaign_insights.php';
cdp_cmpiEnsure();
require_once 'views/sl/data/campaign_phone.php';
sl_render('CampMon', ['id' => 'campaigns', 'title' => 'Campaign', 'board' => 'CampaignMonitor'], sl_campMon($user, $id));
