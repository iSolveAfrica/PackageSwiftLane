<?php
/**
 * Protected areas: the highly sensitive parts of the app (Developer, Finance & Accounting).
 *
 * Every page of those menu groups (helpers/sl_nav.php) gets, on top of its own permission check:
 *   - a "Protected" tag on the menu group and a protection strip on the page;
 *   - step-up sign-in: the person confirms their password before entering, and again after 15 minutes
 *     without opening a protected page (sl_protectedGuard);
 *   - an idle lock in the browser after 10 minutes without activity (blurred, password to continue);
 *   - a watermark with the person's name, account and time over the page (deters screenshots and photos);
 *   - no caching, no framing, no indexing (Cache-Control no-store, X-Frame-Options DENY, X-Robots-Tag);
 *   - every visit, unlock and failed attempt in the audit log (cdp_activityLog);
 *   - no page recording in the Activity monitor and no page text sent to the AI provider.
 * Unlock: ajax/sl/protect_ajax.php (5 wrong passwords in 15 minutes pause it for 15 minutes).
 */
const SL_PROT_TTL = 900;        // seconds a confirmation lasts without opening a protected page
const SL_PROT_IDLE = 600;       // seconds without activity before the page locks in the browser

/** Areas: key => [label, menu group label]. */
function sl_protectedAreas(): array
{
    return ['developer' => ['Dev & Sec', 'Dev & Sec'], 'finance' => ['Finance & Accounting', 'Finance & Accounting']];
}

/** Board name and script name => area key, from the menu groups (children included). */
function sl_protectedMap(): array
{
    static $map = null;
    if ($map !== null) return $map;
    $map = ['boards' => [], 'scripts' => []];
    if (!function_exists('sl_navStaff')) require_once __DIR__ . '/sl_nav.php';
    $byLabel = [];
    foreach (sl_protectedAreas() as $k => [, $group]) $byLabel[$group] = $k;
    try {
        foreach (sl_navStaff() as $g) {
            $area = $byLabel[$g['label'] ?? ''] ?? null;
            if (!$area) continue;
            $walk = function (array $items) use (&$walk, &$map, $area) {
                foreach ($items as $it) {
                    if (!empty($it['board'])) {
                        $map['boards'][$it['board']] = $area;
                        $u = function_exists('sl_route') ? (string) sl_route($it['board']) : '';
                        if ($u !== '') $map['scripts'][strtok(basename($u), '?')] = $area;
                    }
                    if (!empty($it['href'])) $map['scripts'][strtok(basename((string) $it['href']), '?')] = $area;
                    if (!empty($it['children']) && is_array($it['children'])) $walk($it['children']);
                }
            };
            $walk($g['items'] ?? []);
        }
    } catch (Throwable $e) {
        // menu not available (CLI, tests): nothing is protected by this layer
    }
    // Dev & Sec pages: the menu group is now one link to Swift Lane Shield, so its pages are listed here
    // (the same pages the group used to hold); they stay protected inside the Shield and on their own.
    foreach (['DevOverview', 'DevServices', 'DevLogs', 'DevMetrics', 'DevTraces', 'DevAlerts', 'DevIssues', 'DevDeployments', 'DevInfrastructure',
        'DevDatabase', 'DevPostal', 'DevMirror', 'DevIntegrations', 'DevEngineering', 'SecurityCenter', 'DevSecurity', 'DevConsole', 'DevAccess'] as $b) {
        $map['boards'][$b] ??= 'developer';
        $u = function_exists('sl_route') ? (string) sl_route($b) : '';
        if ($u !== '') $map['scripts'][strtok(basename($u), '?')] ??= 'developer';
    }
    // pages of these areas that are not in the menu
    foreach (['dev_access.php' => 'developer', 'dev_console.php' => 'developer', 'accounting_reports.php' => 'finance', 'accounting.php' => 'finance',
        'expenses_bills.php' => 'finance', 'dev_more.php' => 'developer', 'dev_voice.php' => 'developer', 'dev_release.php' => 'developer', 'dev_performance.php' => 'developer', 'iso_readiness.php' => 'developer'] as $s => $a) $map['scripts'][$s] ??= $a;
    unset($map['scripts']['index.php'], $map['scripts'][''], $map['scripts']['#']);
    return $map;
}

/** The area of this page ('' when it is not protected). */
function sl_protectedAreaOf(string $board = '', string $script = ''): string
{
    if (empty($_SESSION['userid'])) return '';
    $m = sl_protectedMap();
    if ($board !== '' && isset($m['boards'][$board])) return $m['boards'][$board];
    $script = $script !== '' ? $script : basename((string) ($_SERVER['SCRIPT_NAME'] ?? ''));
    return $m['scripts'][$script] ?? '';
}

function sl_protectedUnlocked(string $area): bool
{
    $t = (int) ($_SESSION['sl_prot'][$area] ?? 0);
    return $t > 0 && time() - $t < SL_PROT_TTL;
}

function sl_protectedLog(string $area, string $action, string $outcome, string $summary): void
{
    if (!function_exists('cdp_activityLog') && is_file(__DIR__ . '/activity_log.php')) require_once __DIR__ . '/activity_log.php';
    if (!function_exists('cdp_activityLog')) return;
    try {
        cdp_activityLog(['module' => 'security', 'action' => 'protected.' . $action, 'action_label' => 'Protected area: ' . $action, 'verb' => $action === 'view' ? 'view' : 'update',
            'outcome' => $outcome, 'entity_type' => 'protected_area', 'entity_label' => sl_protectedAreas()[$area][0] ?? $area, 'summary' => $summary]);
    } catch (Throwable $e) {
    }
}

/**
 * Called before a page is drawn. Protected and confirmed: headers, audit, the timer restarts.
 * Protected and not confirmed (or expired): the password screen instead of the page, then exit.
 */
function sl_protectedGuard(string $area, string $title = ''): void
{
    static $asking = false; // drawing the password question itself (it is followed by exit): do not guard it again
    if ($area === '' || PHP_SAPI === 'cli' || $asking) return;
    if (!headers_sent()) {
        header('Cache-Control: no-store, no-cache, must-revalidate, private');
        header('Pragma: no-cache');
        // a page shown inside Swift Lane Shield is framed by the Shield (same site); otherwise no framing at all
        $framed = ($_GET['embed'] ?? '') === 'shield' || ($_SERVER['HTTP_SEC_FETCH_DEST'] ?? '') === 'iframe';
        header('X-Frame-Options: ' . ($framed ? 'SAMEORIGIN' : 'DENY'));
        header('X-Robots-Tag: noindex, nofollow');
        header("Referrer-Policy: same-origin");
    }
    $GLOBALS['slProtected'] = $area;
    if (sl_protectedUnlocked($area)) {
        $_SESSION['sl_prot'][$area] = time();
        sl_protectedLog($area, 'view', 'ok', 'opened ' . ($title !== '' ? '"' . $title . '"' : basename((string) ($_SERVER['SCRIPT_NAME'] ?? ''))) . ' in ' . (sl_protectedAreas()[$area][0] ?? $area));
        return;
    }
    sl_protectedLog($area, 'challenge', 'ok', 'asked to confirm the password for ' . (sl_protectedAreas()[$area][0] ?? $area));
    $label = sl_protectedAreas()[$area][0] ?? $area;
    $name = '';
    try { $u = sl_row('SELECT fname, lname, username FROM cdb_users WHERE id = :id', [':id' => (int) $_SESSION['userid']]); $name = $u ? (trim($u->fname . ' ' . $u->lname) ?: $u->username) : ''; } catch (Throwable $e) {}
    $back = function_exists('sl_route') ? sl_route('Main') : 'index.php';
    if (!function_exists('cdp_csrf_token')) require_once __DIR__ . '/csrf.php';
    $csrf = cdp_csrf_token(); $csrfParam = function_exists('cdp_csrf_param') ? cdp_csrf_param() : 'csrf_token';
    http_response_code(401);
    // On a phone the same question inside the app frame (views/sl/phone/ProtectedUnlock.php); $asking keeps the question from guarding itself.
    if (function_exists('sl_render') && ($_SERVER['HTTP_SEC_FETCH_DEST'] ?? '') !== 'iframe' && ($_GET['embed'] ?? '') === '') {
        require_once CDP_ROOT . '/helpers/sl_phone.php';
        if (sl_phoneView('ProtectedUnlock') !== '') {
            $GLOBALS['slProtected'] = ''; // no strip or idle timer on the question itself
            $asking = true;
            sl_render('ProtectedUnlock', ['title' => 'Protected area'], compact('area', 'label', 'name', 'back', 'csrf', 'csrfParam'));
            exit;
        }
    }
    include CDP_ROOT . '/views/sl/inc/protected_unlock.php';
    exit;
}

/** The strip, watermark and idle lock drawn on a confirmed protected page (views/sl/inc/protected_chrome.php). */
function sl_protectedChrome(): void
{
    $area = (string) ($GLOBALS['slProtected'] ?? '');
    if ($area === '') return;
    include CDP_ROOT . '/views/sl/inc/protected_chrome.php';
}
