<?php
// *************************************************************************
// * Swiftlane - Recycle Bin                                               *
// * Copyright (c) iSolveAfrica Ltd. All rights reserved.                  *
// *************************************************************************
// Everything deleted in the system waits here. Restore puts it back exactly; "Delete permanently" is for
// Developers, Super admins and Administrators only. Engine: helpers/recycle_bin.php · view: views/sl/pages/RecycleBin.php
//   GET  ?detail=<batch>&status=binned        rows of one entry (JSON)
//   POST op=restore  batch[]=…                restore entries
//   POST op=purge    batch[]=… reason=…       delete permanently (admin rank)
//   POST op=sync                              install / refresh the capture triggers (admin rank)
require_once 'loader.php';
$user = new User();
$core = new Core();
require_once 'helpers/sl_view.php';
require_once 'helpers/csrf.php';
require_once 'helpers/rbac.php';
require_once 'helpers/activity_log.php';
require_once 'helpers/recycle_bin.php';
sl_gate('view_recycle_bin');
if (!rb_canView($user)) {
    header('Location: error403.php');
    exit;
}

$canRestore = rb_canRestore($user);
$canPurge = rb_canPurge($user);
$isAdminRank = cdp_roleRankById((int) $user->userlevel) >= 3;

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!cdp_csrf_validate_request()) {
        sl_json(['success' => false, 'message' => 'Your session expired. Reload the page.'], 403);
    }
    $op = (string) ($_POST['op'] ?? '');
    $batches = $_POST['batch'] ?? [];
    if (!is_array($batches)) {
        $batches = array_filter(explode(',', (string) $batches));
    }
    $batches = array_values(array_unique(array_filter(array_map(function ($b) {
        return preg_replace('~[^A-Za-z0-9_.-]~', '', (string) $b);
    }, $batches))));
    @set_time_limit(300);

    if ($op === 'sync') {
        if (!$isAdminRank) {
            sl_json(['success' => false, 'message' => 'Not allowed.'], 403);
        }
        $rep = rb_syncTriggers(true);
        $n = count($rep['created']) + count($rep['updated']);
        cdp_activityLog(['module' => 'system', 'verb' => 'update', 'action' => 'recycle_bin.sync', 'label' => 'Recycle bin · Capture check',
            'summary' => 'Checked recycle bin capture: ' . $n . ' trigger(s) installed or refreshed, ' . count($rep['failed']) . ' failed']);
        $msg = $rep['ok'] ? ($n > 0 ? "Capture is on for every table ($n updated)." : 'Capture is on for every table.')
            : ($rep['failed']['*'] ?? ('Some tables could not get a trigger: ' . implode(', ', array_slice(array_keys($rep['failed']), 0, 5)) . '. Their deletes are still copied by the application.'));
        sl_json(['success' => $rep['ok'], 'message' => $msg, 'report' => $rep, 'reload' => true]);
    }

    if (!$batches) {
        sl_json(['success' => false, 'message' => 'Pick at least one entry.'], 422);
    }
    if (count($batches) > 200) {
        sl_json(['success' => false, 'message' => 'Pick at most 200 entries at a time.'], 422);
    }

    if ($op === 'restore') {
        if (!$canRestore) {
            sl_json(['success' => false, 'message' => 'You do not have permission to restore.'], 403);
        }
        $ok = 0;
        $fail = [];
        foreach ($batches as $b) {
            $r = rb_restoreBatch($user, $b);
            $r['ok'] ? $ok++ : $fail[] = $r['message'];
        }
        sl_json(['success' => $ok > 0 && !$fail, 'reload' => $ok > 0,
            'message' => ($ok ? $ok . ' entr' . ($ok === 1 ? 'y' : 'ies') . ' restored. ' : '') . ($fail ? implode(' ', array_slice(array_unique($fail), 0, 3)) : '')]);
    }

    if ($op === 'purge') {
        if (!$canPurge) {
            sl_json(['success' => false, 'message' => 'Only a Developer, Super admin or Administrator can delete permanently.'], 403);
        }
        if (strtoupper(trim((string) ($_POST['confirm'] ?? ''))) !== 'DELETE') {
            sl_json(['success' => false, 'message' => 'Type DELETE to confirm.', 'errors' => ['confirm' => 'Type DELETE']], 422);
        }
        $reason = trim((string) ($_POST['reason'] ?? ''));
        if (mb_strlen($reason) < 3) {
            sl_json(['success' => false, 'message' => 'Give a reason.', 'errors' => ['reason' => 'Required']], 422);
        }
        $ok = 0;
        $fail = [];
        foreach ($batches as $b) {
            $r = rb_purgeBatch($user, $b, $reason);
            $r['ok'] ? $ok++ : $fail[] = $r['message'];
        }
        sl_json(['success' => $ok > 0 && !$fail, 'reload' => $ok > 0,
            'message' => ($ok ? $ok . ' entr' . ($ok === 1 ? 'y' : 'ies') . ' deleted permanently. ' : '') . ($fail ? implode(' ', array_slice(array_unique($fail), 0, 3)) : '')]);
    }

    sl_json(['success' => false, 'message' => 'Unknown action.'], 400);
}

if (isset($_GET['detail'])) {
    $b = preg_replace('~[^A-Za-z0-9_.-]~', '', (string) $_GET['detail']);
    $st = in_array($_GET['status'] ?? '', ['binned', 'restored', 'purged'], true) ? $_GET['status'] : 'binned';
    sl_json(['success' => true, 'rows' => rb_batchDetail($user, $b, $st)]);
}

// Page.
rb_ensureTables();
rb_backfillSoftDeleted();
$health = rb_health();
// Admins opening the page keep the capture current (new tables, changed columns), at most once an hour.
if ($isAdminRank && $health['uncovered'] && (time() - (int) ($_SESSION['rb_sync_at'] ?? 0)) > 3600) {
    $_SESSION['rb_sync_at'] = time();
    rb_syncTriggers(true);
    $health = rb_health();
}

// One entry, asked to go for good (phone screen BinPurge). Admin rank only, like the POST above; computers use the dialog on the list.
if (isset($_GET['purge'])) {
    if (!$canPurge) {
        header('Location: error403.php');
        exit;
    }
    require_once 'helpers/sl_device.php';
    if (!sl_isPhone()) {
        header('Location: recycle_bin.php');
        exit;
    }
    $b = preg_replace('~[^A-Za-z0-9_.-]~', '', (string) $_GET['purge']);
    $one = $b !== '' ? rb_listBatches($user, ['status' => 'binned', 'q' => $b])['rows'] : [];
    $one = array_values(array_filter($one, fn($r) => $r['batch_id'] === $b));
    sl_render('BinPurge', ['id' => 'recyclebin', 'title' => 'Delete for good', 'board' => 'RecycleBin'], ['entry' => $one[0] ?? null]);
    exit;
}

$tab = in_array($_GET['tab'] ?? '', ['bin', 'log'], true) ? $_GET['tab'] : 'bin';
$f = [
    'status' => in_array($_GET['status'] ?? '', ['binned', 'restored', 'purged', 'all'], true) ? $_GET['status'] : 'binned',
    'q' => trim(mb_substr((string) ($_GET['q'] ?? ''), 0, 100)),
    'table' => preg_replace('~[^A-Za-z0-9_]~', '', (string) ($_GET['table'] ?? '')),
    'event' => (string) ($_GET['event'] ?? ''),
    'from' => preg_match('~^\d{4}-\d{2}-\d{2}$~', (string) ($_GET['from'] ?? '')) ? $_GET['from'] : '',
    'to' => preg_match('~^\d{4}-\d{2}-\d{2}$~', (string) ($_GET['to'] ?? '')) ? $_GET['to'] : '',
    'page' => max(1, (int) ($_GET['page'] ?? 1)),
];

$d = [
    'tab' => $tab,
    'f' => $f,
    'stats' => rb_stats($user),
    'health' => $health,
    'canRestore' => $canRestore,
    'canPurge' => $canPurge,
    'isAdminRank' => $isAdminRank,
    'tables' => rb_tablesInBin($user),
    'list' => $tab === 'bin' ? rb_listBatches($user, $f) : null,
    'log' => $tab === 'log' ? rb_listLog($user, $f) : null,
];

sl_render('RecycleBin', ['id' => 'recyclebin', 'title' => 'Recycle Bin', 'board' => 'RecycleBin',
    'scripts' => ['dataJs/sl/recycle_bin.js']], $d);
