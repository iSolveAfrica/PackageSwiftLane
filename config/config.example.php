<?php
/**
 * Swift Lane configuration. Copy this file to config/config.php and edit it.
 * config/config.php is ignored by git and must never be committed.
 */

// Database (MySQL 8.0+ / MariaDB 10.6+)
define('CDP_DB_HOST', '127.0.0.1');
define('CDP_DB_NAME', 'swiftlane');
define('CDP_DB_USER', 'swiftlane');
define('CDP_DB_PASS', 'change-me');

// Demo mode blocks every write so the UI can be shown safely. Keep false in production.
define('CDP_APP_MODE_DEMO', false);

// Public URL of the installation without a trailing slash (used in e-mails and payment returns).
define('CDP_APP_URL', 'https://example.com');

// Role based access for AJAX endpoints: 'off', 'audit' (log only) or 'enforce'.
define('CDP_RBAC_MODE', 'enforce');

// Finance module (billing hub, transactions, receivables). false hides the money pages.
// Uncomment to pin the finance module on or off; when not defined the switch in
// Billing & Finance (cdb_sl_settings.finance_enabled) decides.
// define('CDP_FINANCE_ENABLED', true);

// Exact browser origins, comma separated, e.g. https://portal.example.com.
// Leave empty for same-origin browsers and native apps. '*' opts into all origins.
define('CDP_API_ALLOWED_ORIGINS', '');

// Development only. Never enable on a public server.
define('CDP_DISPLAY_ERRORS', false);
// define('CDP_ERROR_LOG', __DIR__ . '/../logs/php-error.log');

// Signed-in sessions idle longer than this many seconds are ended (minimum 1440, default 8 hours).
// define('CDP_SESSION_LIFETIME', 28800);

// Longest one sign-in may last even when used every day, in seconds. 0 = no limit.
// Staff and agencies: 14 days. Customers and riders: 60 days.
// define('CDP_SESSION_MAX_STAFF', 14 * 86400);
// define('CDP_SESSION_MAX_CUSTOMER', 60 * 86400);

// Most changes (POST requests) one signed-in session may send per minute before it is
// asked to wait (default 600). 0 turns the limit off.
// define('CDP_WRITE_RATE_LIMIT', 600);
