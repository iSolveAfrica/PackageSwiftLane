<?php
// Old Communication Center address. Its sections became their own pages in
// Notifications & Messages; the part after # (or ?tab=) chooses which one,
// so old links and bookmarks keep working (views/sl/pages/CommsCenter.php
// sends the browser on). See docs/COMMUNICATIONS.md.
require_once 'loader.php';
$user = new User();
$core = new Core();
require_once 'helpers/sl_view.php';
sl_gate();
require_once 'helpers/ops_db.php';
// The Overview's gate: each target page then applies its own (e.g. Outbox for view_message_logs).
if (cdp_opsRank($user) < 2 && !$user->cdp_hasPermission(['push_notifications', 'manage_newsletter', 'view_message_logs'])) {
    header('Location: error403.php');
    exit;
}
$map = [
    'overview' => 'CommsHub', 'deliveries' => 'CommsHub',
    'automations' => 'CommsAutomations', 'templates' => 'CommsStatuses',
    'send' => 'CommsSend', 'campaigns' => 'CommsSend', 'segments' => 'CommsSend',
    'outbox' => 'CommsOutbox', 'customers' => 'CommsCustomers', 'surveys' => 'CommsSurveys',
    'settings' => 'CommsSettings', 'inbox' => 'CommsInbox',
];
$targets = [];
foreach ($map as $hash => $board) {
    $targets[$hash] = sl_route($board, $hash === 'campaigns' || $hash === 'segments' ? ['mode' => 'campaign'] : []) . ($hash === 'campaigns' ? '#campaigns' : '');
}
// ?tab=… works without JavaScript.
$tab = (string) ($_GET['tab'] ?? '');
if ($tab !== '' && isset($targets[$tab])) {
    header('Location: ' . $targets[$tab]);
    exit;
}
// On a phone this address is the team side of messages: staff chats, announcements and notices (M-CommsCenter).
$extra = [];
require_once 'helpers/sl_phone.php';
if (sl_phoneView('CommsCenter') !== '') {
    require_once 'helpers/rbac.php';
    require_once 'helpers/internal_chat_plus.php';
    require_once 'helpers/notice_board.php';
    $extra = ['chatOk' => ic_canUse($user), 'chats' => [], 'notices' => [], 'canNotice' => nb_canManage()];
    if ($extra['chatOk'] && sl_tableExists('cdb_internal_chat_events')) {
        try {
            $db = (new Conexion())->dbh;
            $s = new InternalChat($db, (int) $_SESSION['userid'], ic_roleIds());
            ic_plusInstall($db);
            ic_announceChat($s);
            $extra['chats'] = $s->list();
            $extra['canAnnounce'] = ic_canAnnounce();
        } catch (Throwable $e) {
            error_log('Communication center chats: ' . $e->getMessage());
        }
    }
    try {
        $rows = nb_q('SELECT n.*, (SELECT 1 FROM cdb_notice_reads r WHERE r.notice_id=n.id AND r.user_id=?) mine_read FROM cdb_notices n WHERE n.deleted=0 ORDER BY n.id DESC LIMIT 60', [(int) $_SESSION['userid']])->fetchAll(PDO::FETCH_ASSOC);
        $extra['notices'] = array_slice(array_values(array_filter($rows, fn($n) => nb_visible($n, (int) $_SESSION['userid']))), 0, 20);
    } catch (Throwable $e) {
        error_log('Communication center notices: ' . $e->getMessage());
    }
}
sl_render('CommsCenter', ['id' => 'commshub', 'title' => 'Notifications & Messages', 'board' => ''], ['targets' => $targets, 'home' => $targets['overview']] + $extra);
