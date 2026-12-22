<?php
// *************************************************************************
// * Swiftlane - Integrated Web Shipping System                            *
// * Copyright (c) iSolveAfrica Ltd. All rights reserved.                  *
// *************************************************************************
// * Help & Support: customers chat with Mr. GEE or a person, follow their requests, read help articles.
// * Swift Lane design: views/sl/pages/SupportHelp.php + dataJs/sl/support_help.js
// * (ajax/support/customer_ajax.php). See helpers/support.php and docs/CUSTOMER_SERVICE.md.
// *************************************************************************
require_once 'loader.php';
require_once 'helpers/querys.php';
require_once 'helpers/support_king.php';
$user = new User();
$core = new Core();
require_once 'helpers/sl_view.php';
require_once 'helpers/sl_phone.php';
sl_gate();
if (cdp_csIsAgent($user)) {
    // Staff work cases from the desk; a link to a ticket goes straight to it.
    header('Location: ' . (!empty($_GET['t']) ? 'support_ticket.php?id=' . (int) $_GET['t'] : 'support_inbox.php'));
    exit;
}
if (!cdp_csIsCustomer($user)) {
    header('Location: error403.php');
    exit;
}
$ready = cdp_csEnsureTables();
$entity = null;
if ($ready && !empty($_GET['about']) && strpos((string) $_GET['about'], ':') !== false) {
    [$et, $eid] = explode(':', (string) $_GET['about'], 2);
    $en = cdp_csEntity($et, (int) $eid);
    if ($en && (int) $en['owner'] === cdp_csUid()) {
        $entity = ['type' => $en['type'], 'id' => $en['id'], 'ref' => $en['ref']];
    }
}
$cfg = [
    'url' => 'ajax/support/customer_ajax.php',
    'king' => ['on' => $ready && cdp_csAiFirst(), 'name' => cdp_kingName(), 'greeting' => (string) cdp_csSetting('king_greeting')],
    'hours' => (string) cdp_csSetting('business_hours', ''),
    'entity' => $entity,
    'openTicket' => (int) ($_GET['t'] ?? 0),
];
// Server-rendered customer screens (M-CHelp, M-CTickets, M-CTicketNew, M-CTicket): support.php?view=help|requests|new, ?t=ID.
require_once 'views/sl/data/support_customer.php';
$view = (string) ($_GET['view'] ?? '');
$tid = (int) ($_GET['t'] ?? 0);
$base = ['id' => 'support', 'board' => '', 'scripts' => ['dataJs/sl/support_help.js'], 'ready' => $ready, 'cfg' => $cfg];
if ($ready && $tid > 0 && sl_phoneView('SupportRequest') !== '') {
    $tk = sl_scTicketData(cdp_csUid(), $tid);
    if ($tk) {
        sl_render('SupportRequest', ['id' => 'support', 'title' => 'Request ' . $tk['ref'], 'board' => ''], $base + ['ticket' => $tk]);
        exit;
    }
    $_SESSION['sl_flash'] = ['type' => 'bad', 'text' => 'That request is not on your account.'];
    header('Location: support.php?view=requests');
    exit;
}
if ($view === 'help') {
    sl_render('SupportHelpCentre', ['id' => 'support', 'title' => 'Help centre', 'board' => ''], $base + ['help' => $ready ? sl_scHelpData(trim((string) ($_GET['q'] ?? ''))) : ['q' => '', 'hits' => [], 'popular' => [], 'categories' => [], 'total' => 0]]);
    exit;
}
if ($view === 'requests') {
    $f = (string) ($_GET['f'] ?? 'all');
    if (!in_array($f, ['all', 'open', 'waiting', 'solved'], true)) $f = 'all';
    sl_render('SupportRequests', ['id' => 'support', 'title' => 'My requests', 'board' => ''], $base + ['req' => $ready ? sl_scRequestsData(cdp_csUid(), $f) : ['tickets' => [], 'counts' => ['all' => 0, 'open' => 0, 'waiting' => 0, 'solved' => 0], 'filter' => $f]]);
    exit;
}
if ($view === 'new') {
    sl_render('SupportRequestNew', ['id' => 'support', 'title' => 'New request', 'board' => ''], $base + ['new' => $ready ? sl_scNewData(cdp_csUid(), (string) ($_GET['about'] ?? '')) : ['categories' => [], 'entities' => [], 'entity' => null]]);
    exit;
}
sl_render('SupportHelp', ['id' => 'support', 'title' => 'Help and support', 'board' => '', 'scripts' => ['dataJs/sl/support_help.js']], ['ready' => $ready, 'cfg' => $cfg]);
