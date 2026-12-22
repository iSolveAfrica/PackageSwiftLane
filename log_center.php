<?php
/**
 * Log Center (Swift Lane UI): one place to query, chart and question every log —
 * the activity (audit) trail, staff productivity, message logs and system logs.
 *
 * Each tab runs LQL (helpers/log_intel.php: filters, stats, top, timechart, sessions…)
 * and adds its own analytics: anomalies, facets, scorecards (staff), error groups and
 * cron health (system), record trails (activity / messages). The AI layer turns plain
 * questions into queries, runs them in the viewer's own scope and answers from the
 * results; it can also analyse the current result or explain a single entry.
 *
 * A tab only appears when the viewer may read that log (li_canSource()).
 * View views/sl/pages/LogCenter.php, script dataJs/sl/log_center.js,
 * endpoint ajax/sl/log_center_ajax.php, alerts cron/log_center_alerts.php.
 */
require_once 'loader.php';
$user = new User();
$core = new Core();
require_once 'helpers/sl_view.php';
sl_gate();
require_once 'helpers/log_intel.php';
$allowed = li_allowedSources($user);
if (!$allowed) {
    header('Location: error403.php');
    exit;
}
require_once 'helpers/sl_device.php';
if (sl_isPhone()) { // phone screen (views/sl/phone/LogCenter.php): server-side, one log at a time
    require_once 'views/sl/data/log_center_phone.php';
    sl_render('LogCenter', ['title' => 'Log centre', 'board' => ''], sl_logPhoneData($user, $allowed));
    exit;
}
require_once 'views/sl/data/log_center.php';
sl_render('LogCenter', [
    'id' => 'logcenter',
    'title' => 'Log Center',
    'board' => 'LogCenter',
    'wide' => true,
    'styles' => ['assets/swiftlane/ai-response.css'],
    'scripts' => ['assets/vendor/libs/marked/marked.min.js', 'assets/vendor/libs/dompurify/purify.min.js', 'dataJs/sl/ai_response.js', 'dataJs/sl/log_center.js'],
], sl_logCenterData($user, $core, $allowed));
