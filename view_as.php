<?php
// *************************************************************************
// * "View as" (impersonation) for IT support.                            *
// *                                                                       *
// * Start:  view_as.php?id=<user_id>   — act as that user.               *
// * Stop:   view_as.php?stop=1         — return to the real account.     *
// *                                                                       *
// * Authority is rank-based (helpers/rbac.php::cdp_canViewAs):           *
// *   super admin -> anyone; admin -> anyone but super admins;           *
// *   employee/staff -> clients only; drivers/agencies/clients -> none.  *
// * Staff also need edit_client, and an account tied to a branch only    *
// * views its own branch (cdp_canViewAsAccount). A start from another    *
// * website or a pasted link is refused.                                 *
// * The real identity is stashed in imp_original_* so the banner's       *
// * "Exit view" always returns to it. Nested impersonation is not        *
// * allowed — the authority is always the stashed original.              *
// *************************************************************************

require_once("loader.php");
require_once("helpers/rbac.php");
require_once("helpers/activity_log.php");

$user = new User();
$core = new Core();

if ($user->cdp_loginCheck() !== true) {
    header("Location: login.php");
    exit;
}

// Set every identity session key the app reads, from a cdb_users row.
function cdp_viewAsApplyIdentity($row) {
    $_SESSION['userid']    = $row->id;
    $_SESSION['username']  = $row->username;
    $_SESSION['email']     = $row->email;
    $_SESSION['name_off']  = $row->name_off;
    $_SESSION['name']      = $row->fname . ' ' . $row->lname;
    $_SESSION['userlevel'] = $row->userlevel;
    $_SESSION['last']      = $row->lastlogin;
}

// Back to the home page with the reason shown.
function cdp_viewAsRefuse($message) {
    $_SESSION['sl_flash'] = ['type' => 'bad', 'text' => $message];
    header("Location: index.php");
    exit;
}

// The start is a plain link in many screens, so it must come from one of our own pages: browsers say so in
// Sec-Fetch-Site (HTTPS), otherwise the referring page does.
function cdp_viewAsFromOurPage() {
    $site = strtolower((string) ($_SERVER['HTTP_SEC_FETCH_SITE'] ?? ''));
    if ($site !== '') { return $site === 'same-origin'; }
    $ref = parse_url((string) ($_SERVER['HTTP_REFERER'] ?? ''));
    $from = ($ref['host'] ?? '') . (isset($ref['port']) ? ':' . $ref['port'] : '');
    return $from !== '' && strcasecmp($from, (string) ($_SERVER['HTTP_HOST'] ?? '')) === 0;
}

// Keep only a safe, same-app relative path (no host, no scheme) so the return
// URL can't be turned into an open redirect.
function cdp_viewAsSafeReturn($url) {
    $url = (string) $url;
    if ($url === '') { return ''; }
    $path = parse_url($url, PHP_URL_PATH);
    if (!$path) { return ''; }
    // Reduce to the basename + query so it resolves against this app root.
    $file = basename($path);
    if ($file === '' || strtolower($file) === 'view_as.php' || strtolower($file) === 'login.php') {
        return '';
    }
    $qs = parse_url($url, PHP_URL_QUERY);
    return $file . ($qs ? ('?' . $qs) : '');
}

// --- STOP: restore the real account -------------------------------------
if (isset($_GET['stop'])) {
    $return = cdp_viewAsSafeReturn($_SESSION['imp_return_url'] ?? '');
    if (!empty($_SESSION['imp_original_username'])) {
        $db = new Conexion;
        $db->cdp_query("SELECT * FROM cdb_users WHERE username = :u LIMIT 1");
        $db->bind(':u', $_SESSION['imp_original_username']);
        $db->cdp_execute();
        $orig = $db->cdp_registro();
        cdp_activityLog([
            'module'       => 'auth',
            'verb'         => 'impersonate',
            'action'       => 'auth.view_as_stop',
            'label'        => 'Authentication - View As Ended',
            'entity_type'  => 'user',
            'entity_id'    => (int) ($_SESSION['userid'] ?? 0),
            'summary'      => 'Stopped viewing the system as another user',
        ]);

        if ($orig) {
            cdp_viewAsApplyIdentity($orig);
        }
        unset(
            $_SESSION['imp_original_username'],
            $_SESSION['imp_original_userlevel'],
            $_SESSION['imp_original_name'],
            $_SESSION['imp_original_userid'],
            $_SESSION['imp_return_url']
        );
    }
    // Back to the screen the operator started from (e.g. the customers/users
    // list), not the generic dashboard.
    header("Location: " . ($return !== '' ? $return : 'index.php'));
    exit;
}

// --- START: begin viewing as the target ---------------------------------
$targetId = (int) ($_GET['id'] ?? 0);
if ($targetId <= 0) {
    header("Location: index.php");
    exit;
}

if (!cdp_viewAsFromOurPage()) {
    cdp_viewAsRefuse('To view as someone, open their profile here and choose View as.');
}

// The AUTHORITY is the stashed original when already impersonating, otherwise
// the current (real) user. This blocks privilege re-escalation via a nested
// view-as from within a lower-privilege impersonated session.
if (!empty($_SESSION['imp_original_username'])) {
    $authUserlevel = (int) $_SESSION['imp_original_userlevel'];
    $authUserid    = (int) $_SESSION['imp_original_userid'];
    $authUsername  = (string) $_SESSION['imp_original_username'];
    $authName      = (string) $_SESSION['imp_original_name'];
} else {
    $authUserlevel = (int) $user->userlevel;
    $authUserid    = (int) $user->uid;
    $authUsername  = (string) $user->username;
    $authName      = (string) $user->name;
}

$db = new Conexion;
$db->cdp_query("SELECT * FROM cdb_users WHERE id = :id LIMIT 1");
$db->bind(':id', $targetId);
$db->cdp_execute();
$target = $db->cdp_registro();

if (!$target) {
    cdp_viewAsRefuse('That account could not be found.');
}

// Never view-as yourself.
if ((int) $target->id === $authUserid) {
    cdp_viewAsRefuse('You cannot view as your own account.');
}

// Enforce the role hierarchy against the AUTHORITY, not the acting identity.
$auth = clone $user;
$auth->uid = $auth->userid = $authUserid;
$auth->userlevel = $authUserlevel;
$auth->permissions = []; // reload for the real account
if (!cdp_canViewAsAccount($auth, $target)) {
    cdp_viewAsRefuse('You cannot view as that account. It belongs to another branch or has a higher role. Ask an administrator.');
}

// Stash the real identity once (first entry into impersonation), along with
// the screen the operator launched from so "Exit View" returns there.
if (empty($_SESSION['imp_original_username'])) {
    $_SESSION['imp_original_username']  = $authUsername;
    $_SESSION['imp_original_userlevel'] = $authUserlevel;
    $_SESSION['imp_original_name']      = $authName;
    $_SESSION['imp_original_userid']    = $authUserid;
    $_SESSION['imp_return_url']         = cdp_viewAsSafeReturn($_SERVER['HTTP_REFERER'] ?? '');
}

cdp_activityLog([
    'module'       => 'auth',
    'verb'         => 'impersonate',
    'action'       => 'auth.view_as_start',
    'label'        => 'Authentication - View As Started',
    'user_id'      => $authUserid,
    'actor_name'   => $authName !== '' ? $authName : $authUsername,
    'entity_type'  => 'user',
    'entity_id'    => (int) $target->id,
    'entity_label' => trim($target->fname . ' ' . $target->lname),
    'summary'      => 'Started viewing the system as ' . trim($target->fname . ' ' . $target->lname)
                      . ' (' . $target->username . ')',
]);

// Swap into the target and land on the dashboard as them.
cdp_viewAsApplyIdentity($target);
header("Location: index.php");
exit;
