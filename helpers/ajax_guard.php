<?php
/**
 * Guard estándar para endpoints AJAX: sesión y permisos.
 * Uso: después de loader.php incluir este archivo y llamar require_login(); require_permission('nombre_permiso');
 * Respuesta: 401 sin sesión, 403 sin permiso (JSON). Con permiso sigue la ejecución.
 */

if (!defined('SWIFTLANE_AJAX_GUARD_LOADED')) {
    require_once __DIR__ . '/csrf.php';
    if (!class_exists('User')) {
        require_once dirname(__DIR__) . '/loader.php';
    }
    if (!isset($user) || !$user instanceof User) {
        $user = new User();
    }
    define('SWIFTLANE_AJAX_GUARD_LOADED', true);

    // JSON guard: legacy endpoints can print a PHP warning or notice before
    // their JSON reply, which breaks the browser's JSON parse. Buffer the
    // output; if the reply is meant to be JSON, drop anything printed before
    // the JSON body and send it to the error log instead.
    if (PHP_SAPI !== 'cli' && !defined('SL_AJAX_JSON_GUARD')) {
        define('SL_AJAX_JSON_GUARD', true);
        ob_start(function ($out) {
            $isJson = false;
            foreach (headers_list() as $h) {
                if (stripos($h, 'content-type:') === 0 && stripos($h, 'json') !== false) {
                    $isJson = true;
                    break;
                }
            }
            $trim = ltrim($out);
            if ($trim === '' || $trim[0] === '{' || $trim[0] === '[') {
                return $out;
            }
            $looksJson = preg_match('/^(?:\s*<br\s*\/?>)?\s*(?:<b>)?(?:Warning|Notice|Deprecated)\b/i', $trim);
            if (!$isJson && !$looksJson) {
                return $out;
            }
            $pos = strcspn($out, '{[');
            if ($pos >= strlen($out)) {
                return $out;
            }
            $noise = substr($out, 0, $pos);
            $body = substr($out, $pos);
            json_decode($body);
            if (json_last_error() !== JSON_ERROR_NONE) {
                return $out;
            }
            error_log('ajax output before JSON (' . ($_SERVER['SCRIPT_NAME'] ?? '') . '): ' . strip_tags(trim($noise)));
            return $body;
        });
    }
}

/**
 * Asegura que haya sesión activa. Si no, envía 401 JSON y termina.
 */
function require_login() {
    global $user;
    if (!isset($user) || !($user instanceof User)) {
        $user = new User();
    }
    if (empty($user->logged_in)) {
        _ajax_guard_send(401, ['success' => false, 'error' => 'Unauthorized', 'message' => 'Your session ended. Sign in again to save.']);
    }

    _ajax_guard_require_csrf();

    // Change-request rate limit per session (helpers/security_controls.php):
    // far above anything a person reaches, it stops runaway scripts and loops.
    require_once __DIR__ . '/activity_log.php';
    require_once __DIR__ . '/security_controls.php';
    if (!sc_writeRateLimit()) {
        _ajax_guard_send(429, ['success' => false, 'error' => 'Too many requests',
            'message' => 'Too many changes in one minute. Wait a moment and try again.']);
    }

    // Audit trail. Every authenticated AJAX endpoint passes through here, so
    // arming the shutdown auto-logger at this one point means a mutating
    // endpoint is recorded whether or not anyone instrumented it by hand.
    // See helpers/activity_log.php.
    require_once __DIR__ . '/activity_log.php';
    cdp_activityArmAuto();
}

/**
 * Opt this request into queued notifications: email and WhatsApp sends made
 * after this call are delivered once the response has been sent, so saving a
 * shipment no longer waits for an SMTP conversation and two API calls. Only
 * for endpoints that do not report the send result back to the user; the
 * outcome is recorded by the message log. See helpers/after_response.php.
 */
function notify_after_response() {
    require_once __DIR__ . '/after_response.php';
    cdp_notifyDeferred(true);
    // Buffer from here so the response length is known and the connection can
    // be closed before the queue runs (needed under Apache mod_php).
    if (!headers_sent() && ob_get_level() === 0) {
        ob_start();
    }
}

/**
 * Asegura que el usuario tenga al menos uno de los permisos. Si no, envía 403 JSON y termina.
 * @param string|string[] $permission Nombre del permiso (o array de nombres, cualquiera)
 */
function require_permission($permission) {
    global $user;
    if (!isset($user) || !($user instanceof User)) {
        $user = new User();
    }
    if (empty($user->logged_in)) {
        _ajax_guard_send(401, ['success' => false, 'error' => 'Unauthorized', 'message' => 'Your session ended. Sign in again to save.']);
    }
    $perms = is_array($permission) ? $permission : [$permission];
    // Always reload permissions fresh from DB — loader.php may have created $user
    // before session was fully initialised, leaving $this->permissions empty or stale.
    // The page controllers do the same: they call cdp_getUserPermissions() explicitly
    // before cdp_hasPermission(). Mirror that here so AJAX and page behave identically.
    // Endpoints that gate on permission alone still need the audit trail armed.
    require_once __DIR__ . '/activity_log.php';
    cdp_activityArmAuto();

    if (!function_exists('cdp_roleRankById')) {
        require_once __DIR__ . '/rbac.php';
    }
    $rank = cdp_roleRankById((int) $user->userlevel);
    // The Customers role was seeded with staff permissions (verify_payments, delete_shipment,
    // assign_drivers, view_client_list ...). For a customer a grant counts only when the endpoint
    // asks for a permission on the customer list; otherwise it is refused, whatever the role holds.
    $customerAllowed = $rank > 0 || array_intersect($perms, array_merge(cdp_ajaxCustomerFacingPerms(), cdp_ajaxCustomerOwnPerms()));

    $user->cdp_getUserPermissions();
    if ($customerAllowed && $user->cdp_hasPermission($perms)) {
        return;
    }

    // Denied. Behaviour depends on CDP_RBAC_MODE (set in config/config.php):
    //   'off'     -> allow silently (legacy behaviour while the check was commented out)
    //   'audit'   -> allow, but log RBAC_DENY so perm names can be reconciled without lockouts
    //   'enforce' -> GRADUATED: 403 for staff-and-up (staff/admin/superadmin), but only
    //                audit-log for customer/driver/agency. Rationale: the whole granular
    //                RBAC is about STAFF capabilities, and staff endpoints are fully
    //                reconciled. Many customer/driver/agency-facing handlers are still
    //                gated with staff permission names (historical), so hard-enforcing
    //                them would false-403 real customer flows (4800+ users viewing their
    //                own packages). They stay audit-only until reconciled via the logs.
    // Default is 'audit': config.php is gitignored, so an env without the constant
    // must never fail closed.
    $mode = defined('CDP_RBAC_MODE') ? strtolower((string)CDP_RBAC_MODE) : 'audit';
    // 'off' does not reopen staff endpoints to customers.
    if ($mode === 'off' && $customerAllowed) {
        return;
    }

    // Rank: staff-and-up = enforce; below = audit.
    $isStaffUp = $rank >= 2;
    $shouldEnforce = ($mode === 'enforce') && $isStaffUp;
    // Customers, drivers and agency users keep the soft pass ONLY for the customer-facing permission
    // names their own screens still use (viewing/adding their own shipments, packages, pickups,
    // recipients, pre-alerts). Anything else (settings, roles, payments, other people's accounts,
    // deletes, reports) is refused for them in every mode except 'off', so a self-service account
    // can never reach a staff endpoint. Those endpoints must still scope rows to the owner.
    // (a customer-owned permission the role does not hold is refused here too)
    if (!$isStaffUp && !array_intersect($perms, cdp_ajaxCustomerFacingPerms())) {
        $shouldEnforce = true;
    }

    if (!$shouldEnforce) {
        error_log(sprintf(
            'RBAC_DENY mode=%s enforced=0 uid=%s role=%s need=[%s] script=%s uri=%s',
            $mode,
            $user->uid ?? '?',
            $user->userlevel ?? '?',
            implode(',', $perms),
            basename($_SERVER['SCRIPT_NAME'] ?? ''),
            $_SERVER['REQUEST_URI'] ?? ''
        ));
        return;
    }

    // A hard denial is a security event: record it, then answer 403.
    $denied = cdp_activityClassify(cdp_activityEndpoint());
    cdp_activityLog([
        'module'  => $denied['module'],
        'verb'    => $denied['verb'],
        'outcome' => 'denied',
        'label'   => $denied['label'],
        'summary' => 'Blocked — no permission for ' . implode(', ', $perms),
        'meta'    => ['required' => $perms, 'source' => 'rbac'],
    ]);

    $body = ['success' => false, 'error' => 'Forbidden', 'message' => 'No permission for this action'];
    if (defined('CDP_DEBUG_RBAC') && CDP_DEBUG_RBAC) {
        $body['required'] = $perms;
        $body['role_id'] = $user->userlevel;
    }
    _ajax_guard_send(403, $body);
}

/**
 * Envía respuesta JSON y termina.
 * @param int $httpCode 401 o 403
 * @param array $body
 */
function _ajax_guard_send($httpCode, array $body) {
    if ($httpCode === 401) {
        header('HTTP/1.1 401 Unauthorized');
        $body += ['signin' => true]; // SL.post (assets/swiftlane/swiftlane.js) keeps the form and offers a sign-in link
    } elseif ($httpCode === 403) {
        header('HTTP/1.1 403 Forbidden');
    } elseif ($httpCode === 419) {
        header('HTTP/1.1 419 Authentication Timeout');
    } elseif ($httpCode === 429) {
        header('HTTP/1.1 429 Too Many Requests');
        header('Retry-After: 60');
    }
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($body);
    exit;
}

function _ajax_guard_require_csrf() {
    $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    if (!in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
        return;
    }

    if (!cdp_csrf_validate_request()) {
        _ajax_guard_send(419, ['success' => false, 'error' => 'Invalid CSRF token', 'message' => 'CSRF token missing or invalid']);
    }
}

/**
 * Permission names that customer, driver and agency screens historically use for their OWN records.
 * Only these are soft-allowed (audit-logged) for those roles by require_permission(); every other
 * permission is enforced for them. Keep this list short and add a name only for an endpoint that
 * scopes every row to the signed-in owner.
 */
function cdp_ajaxCustomerFacingPerms(): array
{
    return [
        'view_shipment_list', 'view_package_list', 'view_pickup_list', 'track_shipment', 'print_label',
        'add_shipment', 'courier_add_client', 'add_package', 'pickup_add', 'add_full_pickup', 'cancel_pickup',
        'view_recipients', 'recipients_add', 'recipients_edit', 'delete_recipient',
        'prealert_list', 'prealert_add', 'view_my_bills', 'view_dashboard',
        'view_consolidate', 'view_consolidate_list', 'view_consolidate_package', 'view_consolidate_package_list',
    ];
}

/**
 * Permissions a customer may use on ajax endpoints because the role really holds them (never a
 * soft pass): each endpoint asking for one acts only on the signed-in customer's own account.
 * Do not add view_client_list, edit_client, verify_payments, delete_* or assign_*: let the
 * endpoint accept one of these names as well when it scopes its rows to the owner.
 */
function cdp_ajaxCustomerOwnPerms(): array
{
    return [
        'pay_my_bills', 'customers_profile_edit', 'client_virtual_mail_box_addresses',
        'use_api_tokens', 'manage_api_clients', 'view_store_orders', 'sync_store_orders', 'manage_store_connections',
    ];
}

/**
 * Staff-only gate (role rank 2+: staff, admin, superadmin). require_permission() soft-passes
 * customers, drivers and agency users for the customer-facing permission names, so an endpoint
 * that acts on records it does not scope to the caller (bulk status or rider changes resolved by
 * order number) must also call this, or any signed-in customer could move anyone's shipment.
 */
function require_staff() {
    _ajax_guard_require_role(function ($rank) { return $rank >= 2; }, 'staff only');
}

/** Staff and agency users: refuses customers and riders. Rows still need the agency check. */
function require_staff_or_agency() {
    _ajax_guard_require_role(function ($rank, $level) {
        return $rank >= 2 || ($rank === 1 && $level !== 3 && !cdp_roleHasFlag($level, 'is_driver'));
    }, 'staff or agency only');
}

/** 401 when signed out, 403 (recorded as a denied attempt) when $allowed(rank, role id) is false. */
function _ajax_guard_require_role(callable $allowed, string $need) {
    global $user;
    if (!isset($user) || !($user instanceof User)) {
        $user = new User();
    }
    if (empty($user->logged_in)) {
        _ajax_guard_send(401, ['success' => false, 'error' => 'Unauthorized', 'message' => 'Your session ended. Sign in again to save.']);
    }
    if (!function_exists('cdp_roleRankById')) {
        require_once __DIR__ . '/rbac.php';
    }
    $level = (int) $user->userlevel;
    if ($allowed(cdp_roleRankById($level), $level)) {
        return;
    }
    // A hard denial is a security event: record it like require_permission() does.
    require_once __DIR__ . '/activity_log.php';
    $denied = cdp_activityClassify(cdp_activityEndpoint());
    cdp_activityLog([
        'module'  => $denied['module'],
        'verb'    => $denied['verb'],
        'outcome' => 'denied',
        'label'   => $denied['label'],
        'summary' => 'Blocked — ' . $need,
        'meta'    => ['source' => 'rbac', 'required' => $need],
    ]);
    _ajax_guard_send(403, ['success' => false, 'error' => 'Forbidden', 'message' => 'No permission for this action']);
}

/**
 * CSRF for endpoints that change data but are still called as a jQuery GET by legacy list
 * screens. require_login() checks the token only on POST/PUT/PATCH/DELETE, so a GET is accepted
 * only with a valid token or as a same-origin XHR: a cross-site link, redirect or <img> cannot
 * add the X-Requested-With header, and browsers flag a cross-site request in Sec-Fetch-Site.
 * Call after require_login(). Read the parameters with $_POST[...] ?? $_GET[...].
 */
function require_safe_write() {
    $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    if (in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
        // Token already required by require_login(); check again in case it was not called.
        if (!cdp_csrf_validate_request()) {
            _ajax_guard_send(419, ['success' => false, 'error' => 'Invalid CSRF token', 'message' => 'CSRF token missing or invalid']);
        }
        return;
    }
    if (cdp_csrf_validate_request()) {
        return;
    }
    $xrw  = strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? ''));
    $site = strtolower((string) ($_SERVER['HTTP_SEC_FETCH_SITE'] ?? ''));
    if ($xrw !== 'xmlhttprequest' || ($site !== '' && $site !== 'same-origin')) {
        _ajax_guard_send(403, ['success' => false, 'error' => 'Forbidden', 'message' => 'This action must be sent from the application.']);
    }
}

/**
 * Developer / Finance endpoints: 401 unless the password was confirmed for the area in the last 15 minutes, as the
 * pages ask (helpers/protected_area.php). A write, or $renew for something the person clicked, restarts the 15 minutes;
 * a page refreshing itself does not. Call before session_write_close().
 */
function require_protected(string $area, bool $renew = false): void {
    require_once __DIR__ . '/protected_area.php';
    if (!sl_protectedUnlocked($area)) {
        _ajax_guard_send(401, ['success' => false, 'ok' => false, 'error' => 'protected_locked', 'signin' => false, 'area' => $area,
            'message' => 'This area is locked. Open the page again and confirm your password, then try again.']);
    }
    if ($renew || strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        $_SESSION['sl_prot'][$area] = time();
    }
}

/**
 * True when a shipment / package / consolidation row (any table with an `agency` column) is
 * inside the signed-in user's agency. Agency-restricted staff (helpers/querys.php
 * cdp_getAgencyContext) may only act on their own agency's rows (none when no agency is on
 * file); everyone else sees all.
 */
function cdp_ajaxRowInAgencyScope($row): bool {
    static $ctx = null;
    if ($ctx === null) {
        if (!function_exists('cdp_getAgencyContext')) {
            require_once __DIR__ . '/querys.php';
        }
        $ctx = cdp_getAgencyContext();
    }
    if (empty($ctx['is_restricted'])) {
        return true;
    }
    // Restricted but with no agency on file (e.g. an agency user whose agency_id is empty):
    // fail closed, like the sl/ data scopes, instead of granting every agency's rows.
    if (empty($ctx['agency_id'])) {
        return false;
    }
    return is_object($row) && (int) ($row->agency ?? 0) === (int) $ctx['agency_id'];
}

/**
 * Load a parcel or consolidation by id for a staff write: null when it does not exist or belongs
 * to another branch, so both get the same "not found" answer. $table is a trusted constant.
 */
function cdp_ajaxScopedRecord(string $table, int $id) {
    $pk = in_array($table, ['cdb_consolidate', 'cdb_consolidate_packages'], true) ? 'consolidate_id' : 'order_id';
    if ($id <= 0 || !in_array($table, ['cdb_add_order', 'cdb_customers_packages', 'cdb_consolidate', 'cdb_consolidate_packages'], true)) {
        return null;
    }
    $db = new Conexion;
    $db->cdp_query("SELECT * FROM $table WHERE $pk = :id LIMIT 1");
    $db->bind(':id', $id);
    $db->cdp_execute();
    $row = $db->cdp_registro();
    return $row && cdp_ajaxRowInAgencyScope($row) ? $row : null;
}

/**
 * One SQL row-scope fragment (" and ..." ) for list endpoints that are reachable with a
 * customer-facing permission. Scopes by role RANK, not by the seed role ids 1/3/6, so custom
 * Customer / Driver / Agency roles never fall through to the unscoped staff branch:
 *   rank 0 (customer)            -> $ownerCol = uid
 *   rank 1 driver (id 3 / flag)  -> $driverCol = uid
 *   rank 1 other (agency user)   -> agency IN (restricted context agency, name_off branch,
 *                                   cdb_users.agency_id), else nothing (" and 1=0")
 *   staff, agency-restricted     -> agency = their agency, else nothing
 *   other staff                  -> no filter
 * Column names are passed by the caller and must be trusted identifiers (alias.column);
 * pass $driverCol = null for tables without a driver column (drivers then see nothing) and
 * $agencyCol = null for tables without an agency column (agency users then see nothing).
 */
function cdp_ajaxListScopeSql(?string $ownerCol = 'a.sender_id', ?string $driverCol = 'a.driver_id', ?string $agencyCol = 'a.agency'): string {
    foreach ([$ownerCol, $driverCol, $agencyCol] as $c) {
        if ($c !== null && !preg_match('/^[A-Za-z_][A-Za-z0-9_]*(\.[A-Za-z_][A-Za-z0-9_]*)?$/', $c)) {
            return ' and 1=0';
        }
    }
    global $user;
    if (!isset($user) || !($user instanceof User)) {
        $user = new User();
    }
    require_once __DIR__ . '/rbac.php';
    if (!function_exists('cdp_getAgencyContext')) {
        require_once __DIR__ . '/querys.php';
    }
    $uid = (int) ($_SESSION['userid'] ?? 0);
    if ($uid <= 0) {
        return ' and 1=0';
    }
    $userData = $user->cdp_getUserData();
    $level = (int) ($userData->userlevel ?? 0);
    $rank = cdp_roleRankById($level);
    if ($rank === 0) {
        return $ownerCol !== null ? " and {$ownerCol} = {$uid}" : ' and 1=0';
    }
    if ($rank === 1 && ($level === 3 || cdp_roleHasFlag($level, 'is_driver'))) {
        return $driverCol !== null ? " and {$driverCol} = {$uid}" : ' and 1=0';
    }
    if ($rank === 1) {
        // Match the WHOLE set of agencies an agency user can book into (restricted agency context,
        // name_off branch, cdb_users.agency_id), the same set the edit/accept endpoints allow, so a
        // shipment booked under any of them stays visible in their lists.
        $ctx = cdp_getAgencyContext();
        $set = [];
        if (!empty($ctx['is_restricted'])) {
            $set[] = (int) ($ctx['agency_id'] ?? 0);
        }
        if (function_exists('cdp_getAgencyBranchIdForUser')) {
            $set[] = (int) cdp_getAgencyBranchIdForUser($userData->name_off ?? '');
        }
        $set[] = (int) ($ctx['agency_id'] ?? 0);
        $set[] = (int) ($userData->agency_id ?? 0);
        $set = array_values(array_unique(array_filter($set, function ($v) { return $v > 0; })));
        // No agency at all: show nothing. Filtering on agency 0 would list every unassigned row.
        return ($set && $agencyCol !== null) ? " and {$agencyCol} IN (" . implode(',', $set) . ")" : ' and 1=0';
    }
    $ctx = cdp_getAgencyContext();
    if (!empty($ctx['is_restricted'])) {
        return (!empty($ctx['agency_id']) && $agencyCol !== null) ? " and {$agencyCol} = " . (int) $ctx['agency_id'] : ' and 1=0';
    }
    return '';
}
