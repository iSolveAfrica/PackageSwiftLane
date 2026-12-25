<?php
/**
 * Swift Lane application bootstrap (readable replacement for the former
 * ionCube-encoded loader.php).
 *
 * Every page, AJAX endpoint and cron script starts with `require_once "loader.php"`.
 * This file:
 *   1. loads config/config.php (database constants, app mode, feature switches),
 *   2. starts the PHP session,
 *   3. loads the core classes (Conexion, Core, User, OtpService),
 *   4. loads the translation array, the shared helper libraries and the
 *      procedural data layer,
 * and leaves the globals the application expects behind:
 *   $db, $settings, $lang, $config_lang, $direction_layout.
 *
 * No licence or source-encoding check is performed. See docs/handover/ENCODED_MODULES.md.
 */

if (!defined('SWIFTLANE_LOADER_LOADED')) {
    define('SWIFTLANE_LOADER_LOADED', true);
}

define('CDP_ROOT', __DIR__);

// ── 1. Configuration ───────────────────────────────────────────────────────────
$cdpConfigFile = CDP_ROOT . '/config/config.php';
if (!is_file($cdpConfigFile)) {
    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, "Missing config/config.php. Copy config/config.example.php to config/config.php and fill in the database settings.\n");
        exit(1);
    }
    http_response_code(503);
    header('Content-Type: text/plain; charset=utf-8');
    echo "Swift Lane is not configured yet. Copy config/config.example.php to config/config.php and fill in the database settings.";
    exit;
}
require_once $cdpConfigFile;

foreach (['CDP_DB_HOST', 'CDP_DB_NAME', 'CDP_DB_USER', 'CDP_DB_PASS'] as $cdpConst) {
    if (!defined($cdpConst)) {
        http_response_code(503);
        echo "config/config.php must define {$cdpConst}.";
        exit;
    }
}
if (!defined('CDP_APP_MODE_DEMO')) {
    define('CDP_APP_MODE_DEMO', false);
}
// The temp branch enables the reviewed database import page by default.
// A deployment can explicitly disable it in its private config/config.php.
if (!defined('CDP_DB_IMPORT_ENABLED')) {
    define('CDP_DB_IMPORT_ENABLED', true);
}
unset($cdpConfigFile, $cdpConst);

// ── 2. PHP runtime defaults ────────────────────────────────────────────────────
if (defined('CDP_DISPLAY_ERRORS') && CDP_DISPLAY_ERRORS) {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    error_reporting(E_ALL & ~E_DEPRECATED & ~E_NOTICE & ~E_WARNING);
    ini_set('display_errors', '0');
}
if (defined('CDP_ERROR_LOG') && CDP_ERROR_LOG) {
    ini_set('log_errors', '1');
    ini_set('error_log', CDP_ERROR_LOG);
}

// An unexpected error shows a short page with a reference instead of a blank one
// (helpers/error_page.php). api/v1/index.php sets its own handler later; the command line keeps PHP's.
if (PHP_SAPI !== 'cli') {
    require_once CDP_ROOT . '/helpers/error_page.php';
    set_exception_handler('cdp_errorUncaught');
    register_shutdown_function('cdp_errorShutdown');
}

if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_NONE) {
    $cdpSecure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    // Keep people signed in while they work. PHP's default session life is 24 minutes
    // (1440 s), after which the server deletes the session and the next menu click
    // lands on the login page. Default here: 8 hours of inactivity; override with
    // define('CDP_SESSION_LIFETIME', seconds) in config.
    $cdpLife = defined('CDP_SESSION_LIFETIME') ? max(1440, (int) CDP_SESSION_LIFETIME) : 28800;
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_trans_sid', '0');
    ini_set('session.gc_maxlifetime', (string) $cdpLife);
    // Use the host's session handler and save path. A process-local temp
    // directory can differ between the workers serving login and menu pages.
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => $cdpSecure,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_name(defined('CDP_SESSION_NAME') ? CDP_SESSION_NAME : 'swiftlane_session');
    if (!session_start()) {
        error_log('Swift Lane could not start the PHP session. Check the configured session handler and save path.');
        http_response_code(503);
        header('Cache-Control: no-store');
        header('Content-Type: text/plain; charset=utf-8');
        exit('Sign-in is temporarily unavailable. Please try again shortly.');
    }
    unset($cdpSecure, $cdpLife);
}

// Security headers for every web response (the API sets its own in api/v1/bootstrap.php).
// The Security Centre (security_center.php, helpers/dev_console.php sl_devHeaders) reports on these.
if (PHP_SAPI !== 'cli' && !headers_sent() && strpos($_SERVER['SCRIPT_NAME'] ?? '', '/api/') === false) {
    if (session_status() === PHP_SESSION_ACTIVE) {
        header('Cache-Control: private, no-store');
    }
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(self), microphone=(self), geolocation=(self)');
    // Content-Security-Policy, deliberately conservative: only directives that cannot break the app.
    // No default-src / script-src / style-src, so inline scripts and styles, CDN assets, map tiles,
    // payment redirects and form posts work as before. frame-ancestors repeats X-Frame-Options
    // (same-origin frames such as label previews still work); base-uri 'self' allows the
    // same-origin <base href> of the installed apps (helpers/pwa.php, apps/router.php);
    // object-src 'none' refuses Flash-style plugins (no page uses <object> or <embed>).
    if (!defined('CDP_CSP_HEADER')) {
        define('CDP_CSP_HEADER', "frame-ancestors 'self'; base-uri 'self'; object-src 'none'");
    }
    header('Content-Security-Policy: ' . CDP_CSP_HEADER);
    // Chrome's built-in PDF viewer can refuse to draw a PDF whose own response carries
    // object-src 'none', so the policy is taken off again when a script answers with a PDF,
    // image or other non-HTML body (only when it is still ours: a script that set its own
    // policy, e.g. ajax/support/file.php, keeps it).
    header_register_callback(function () {
        $type = '';
        $ours = false;
        foreach (headers_list() as $h) {
            if (stripos($h, 'Content-Type:') === 0) {
                $type = strtolower(trim(substr($h, 13)));
            } elseif (stripos($h, 'Content-Security-Policy:') === 0) {
                $ours = trim(substr($h, 24)) === CDP_CSP_HEADER;
            }
        }
        if ($ours && $type !== '' && strpos($type, 'text/html') === false) {
            header_remove('Content-Security-Policy');
        }
    });
    // HSTS only means something over HTTPS (browsers ignore it on http). Behind a TLS proxy the
    // request reaches PHP as http with X-Forwarded-Proto: https. Port 443 counts too: the same test
    // as helpers/dev_console.php sl_devHttps(), so the Security centre never expects HSTS that is not sent.
    if ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https') || ((int) ($_SERVER['SERVER_PORT'] ?? 0) === 443)) {
        header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
    }
}

// ── 3. Core classes ────────────────────────────────────────────────────────────
require_once CDP_ROOT . '/lib/Conexion.php';
require_once CDP_ROOT . '/lib/Core.php';
require_once CDP_ROOT . '/lib/User.php';
require_once CDP_ROOT . '/lib/OtpService.php';   // also loads helpers/querys.php and helpers/functions.php

// ── 4. Settings row, language and shared helpers ───────────────────────────────
require_once CDP_ROOT . '/helpers/config.lang.php';   // $db, $settings, $lang, $config_lang, $direction_layout
if (!isset($lang) || !is_array($lang)) {
    $lang = [];
    include CDP_ROOT . '/helpers/languages/en.php';
    $config_lang = 'en';
    $direction_layout = 'ltr';
}
require_once CDP_ROOT . '/helpers/autoload_lang.php';
require_once CDP_ROOT . '/helpers/display_currency.php';
require_once CDP_ROOT . '/helpers/functions.php';
require_once CDP_ROOT . '/helpers/function_exist.php';
require_once CDP_ROOT . '/helpers/querys.php';
require_once CDP_ROOT . '/helpers/pagination.php';
require_once CDP_ROOT . '/helpers/dev_metrics.php';   // developer console: sampled request metrics (cdb_dev_requests)
cdp_reqmArm();
// Module Controller: switched-off modules answer 403 for pages, AJAX, API and cron; the developer
// console lock and per-section access apply to direct requests too (helpers/sl_modules.php).
if (is_file(CDP_ROOT . '/helpers/sl_modules.php')) {
    require_once CDP_ROOT . '/helpers/sl_modules.php';
    sl_moduleGuardRequest('any');
}
// Data exports (CSV / Excel) are for administrators and super administrators only (helpers/export_guard.php).
require_once CDP_ROOT . '/helpers/export_guard.php';
cdp_exportGuardRequest();
// Work sign-in at the office (geofence) and idle logout for staff; administrators are never affected
// (helpers/hr_access.php, HR & Payroll › Settings › Work sign-in & security).
if (is_file(CDP_ROOT . '/helpers/hr_access.php')) {
    require_once CDP_ROOT . '/helpers/hr_access.php';
    hr_accessGuard();
}
