#!/usr/bin/env php
<?php
/**
 * cron/log_center_alerts.php
 *
 * Evaluates Log Center saved queries that carry an alert threshold: each one is
 * counted over its own window and, when the count reaches the threshold, a row
 * goes into cdb_log_alerts (shown under Alerts in log_center.php).
 *
 * Suggested crontab: run every 5 minutes (minute field star-slash-5 in crontab syntax),
 *   php /var/www/html/PackageSwiftLane/cron/log_center_alerts.php >> /var/log/log_center_alerts.log 2>&1
 */

// Command line only.
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}

require_once __DIR__ . '/../loader.php';
require_once __DIR__ . '/../helpers/querys.php';
require_once __DIR__ . '/../helpers/sl_view.php';
require_once __DIR__ . '/../helpers/log_intel.php';

$fired = li_evaluateAlerts();

echo '[' . date('Y-m-d H:i:s') . '] log-center-alerts: fired=' . count($fired)
    . ($fired ? ' (' . implode(', ', array_map(fn($f) => $f['name'] . '=' . $f['value'], $fired)) . ')' : '') . "\n";
