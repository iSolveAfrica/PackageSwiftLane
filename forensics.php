<?php
// Forensics (Insights): trace any package, staff member, customer or day across every log in the system.
// Engine: helpers/forensics.php · data: views/sl/data/forensics.php · view: views/sl/pages/Forensics.php
require_once 'loader.php';
$user = new User();
$core = new Core();
require_once 'helpers/sl_view.php';
sl_gate(['view_forensics']);
if (sl_userIs('client') || sl_userIs('driver')) {
    header('Location: error403.php');
    exit;
}
require_once 'helpers/export_guard.php';
require_once 'helpers/csrf.php';
require_once 'helpers/activity_log.php';
require_once 'views/sl/data/forensics.php';
@set_time_limit(180);

// Written summary from the AI (or the computed one when no provider is connected).
if (($_GET['ai'] ?? '') === '1') {
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !cdp_csrf_validate_request()) {
        sl_json(['ok' => false, 'error' => 'Session expired. Reload the page.'], 403);
    }
    if (!$user->cdp_hasPermission(['use_forensics_ai', 'view_forensics'])) {
        sl_json(['ok' => false, 'error' => 'Not allowed.'], 403);
    }
    $in = $_POST;
    $r = sl_forensicsAi($in);
    if (function_exists('cdp_activityLog')) {
        cdp_activityLog(['module' => 'reports', 'verb' => 'other', 'action' => 'forensics.ai', 'label' => 'Forensics · AI summary',
            'summary' => 'Asked the forensics AI about ' . ($in['scope'] ?? 'period'), 'entity_type' => 'forensics', 'entity_id' => (string) ($in['id'] ?? $in['uid'] ?? $in['cid'] ?? ''),
            'meta' => ['scope' => $in['scope'] ?? '', 'q' => mb_substr((string) ($in['q'] ?? ''), 0, 200), 'source' => $r['source'] ?? '']]);
    }
    sl_json($r);
}

$d = sl_forensicsData($user, $core);

if (($_GET['export'] ?? '') === 'csv') {
    if (!cdp_canExportData()) {
        header('Location: error403.php');
        exit;
    }
    if (function_exists('cdp_activityLog')) {
        cdp_activityLog(['module' => 'reports', 'verb' => 'export', 'action' => 'forensics.export', 'label' => 'Forensics · Export',
            'summary' => 'Exported forensics ' . $d['tab'] . ' ' . $d['from'] . ' to ' . $d['to'], 'entity_type' => 'forensics']);
    }
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="forensics-' . $d['tab'] . '-' . $d['from'] . '-to-' . $d['to'] . '.csv"');
    sl_forensicsCsv($d);
    exit;
}

sl_render('Forensics', ['id' => 'forensics', 'title' => 'Forensics', 'board' => 'Forensics',
    'styles' => ['assets/swiftlane/ai-response.css'],
    'scripts' => ['assets/vendor/libs/marked/marked.min.js', 'assets/vendor/libs/dompurify/purify.min.js', 'dataJs/sl/forensics.js']], $d);
