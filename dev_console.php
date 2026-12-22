<?php
/**
 * Swift Lane Shield, the developer console: one page with every view of this platform (overview and
 * architecture, management, server & transactions, services, metrics, deploys, payments received, payment
 * gateways, threats, logs, identity, ISO 27001 policy register, issues, AI & automations, communications,
 * partners, API keys, manual data, billing, account), all live from this installation.
 * View: views/sl/pages/DevConsole.php + assets/swiftlane/devconsole/console.js · data: views/sl/data/dev_console.php
 * and dev_shield_data.php · live refresh: ajax/sl/dev_console_ajax.php · writes: ajax/sl/dev_shield_ajax.php.
 * Gate: same as the DevOps overview (view_developer, assigned super admin, unlocked console, "overview" section).
 */
require_once 'loader.php';
$user = new User();
$core = new Core();
require_once 'helpers/sl_view.php';
require_once 'views/sl/data/dev_console.php';
sl_dvxGate($user, 'overview');
// The Shield holds every Dev & Sec page: the same password confirmation, audit and idle lock as they have
require_once 'helpers/protected_area.php';
require_once 'helpers/sl_device.php';
sl_protectedGuard('developer', 'Swift Lane Shield');
// The Shield is made for a computer. On a phone a page's own address opens that page's phone screen; otherwise its security overview (same gate, same lock).
if (sl_isPhone()) {
    $sl_dcSrc = (string) ($_GET['src'] ?? '');
    if ($sl_dcSrc !== '' && !str_starts_with($sl_dcSrc, 'dev_console') && preg_match('/^dev_[a-z]+\.php(\?[A-Za-z0-9_.=&%+-]*)?$/', $sl_dcSrc)) {
        header('Location: ' . $sl_dcSrc);
        exit;
    }
    require_once 'views/sl/data/dev_phone_more.php';
    sl_render('DevShield', ['id' => 'devshield', 'title' => 'Shield', 'board' => 'DevConsole', 'theme' => 'dk dvx', 'styles' => ['assets/swiftlane/dev_theme.css']], sl_phdShieldData($user, $core));
    exit;
}
header('Cache-Control: no-store');
header('X-Frame-Options: SAMEORIGIN');

$sl_dcMe = sl_dcMe($user);
$sl_dcCompany = trim((string) ($core->site_name ?? '')) ?: 'Swift Lane';
$sl_dcBrand = 'Swift Lane Shield';
$sl_dcEnv = (string) (sl_dvxOverride('env_name') ?? ((defined('CDP_DISPLAY_ERRORS') && CDP_DISPLAY_ERRORS) ? 'Development' : 'Production'));
$sl_dcCsrf = function_exists('cdp_csrf_token') ? cdp_csrf_token() : '';
require_once 'helpers/secops.php';
$sl_dcPages = sl_shieldPages($user); // every Dev & Sec page, shown inside the Shield
$sl_dcInShield = [];
foreach ($sl_dcPages as [$g, $rows]) foreach ($rows as $r) $sl_dcInShield[$r[3]] = true;
// pages not yet part of the Shield stay as links
$sl_dcTools = array_values(array_filter(sl_dcTools($user), fn($t) => empty($sl_dcInShield[$t['href']])));
$sl_dcLive = sl_dcLive($user);
$sl_dcLive['me'] = $sl_dcMe;
$sl_dcLive['env'] = $sl_dcEnv;
$sl_dcLive['company'] = $sl_dcCompany;
$sl_dcAjax = 'ajax/sl/dev_console_ajax.php';
require CDP_ROOT . '/views/sl/pages/DevConsole.php';
