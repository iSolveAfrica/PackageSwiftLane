<?php
// *************************************************************************
// *                                                                       *
// * Swiftlane - Integrated Web Shipping System                            *
// * Copyright (c) iSolveAfrica Ltd. All rights reserved.                  *
// *                                                                       *
// *************************************************************************
// *                                                                       *
// * This software and its source code are proprietary and confidential    *
// * property of iSolveAfrica Ltd. and were developed specifically for     *
// * Swiftlane.                                                            *
// *                                                                       *
// * The software may not be copied, reproduced, modified, distributed,    *
// * sublicensed, published, or used in whole or in part except as         *
// * expressly permitted under the applicable license or written           *
// * agreement with iSolveAfrica Ltd. Any permitted copies or derivative   *
// * works must retain this copyright notice and all applicable            *
// * proprietary notices.                                                  *
// *                                                                       *
// *************************************************************************



require_once __DIR__ . '/../helpers/otp_settings.php';
require_once __DIR__ . '/../helpers/security_controls.php';
require_once __DIR__ . '/../helpers/user_sessions.php';
require_once __DIR__ . '/../helpers/finance_switch.php';

class User
{

    public  $logged_in = null;
    public  $uid = 0;
    public  $userid = 0;
    public  $username;
    public  $email;
    public  $name;
    public  $userlevel;
    public  $last;
    public  $locker;
    public  $name_off;
    private $db;
    private $result;
    public  $sWhere;
    public  $sql;
    public  $errors = array();
    public  $permissions   = array();

    function __construct()
    {
        $this->db = new Conexion;
        $this->cdp_startSession();
        $this->cdp_checkInactivity();
        
        // Auto-load permissions if user is logged in and permissions not loaded
        if ($this->logged_in && empty($this->permissions)) {
            $this->cdp_getUserPermissions();
        }
    }

    /**
     * Users::cdp_startSession()
     */
    private function cdp_startSession()
    {
        if (strlen(session_id()) < 1)
            session_start();

        $this->logged_in = $this->cdp_loginCheck();

        if (!$this->logged_in) {
            $this->username = $_SESSION['username'] = "Guest";
            $this->userlevel = 0;
        }
    }

    /**
     * Users::cdp_checkInactivity()
     */
    private function cdp_checkInactivity()
    {
        if (isset($_SESSION['LAST_ACTIVITY']) && (time() - $_SESSION['LAST_ACTIVITY'] > (int) ini_get('session.gc_maxlifetime'))) {
            if (isset($_SESSION['userlevel']) && $_SESSION['userlevel'] == 1) {
                $this->cdp_logout();
                $this->cdp_clearBrowserCache();
                header("Location: login.php"); // Redirige al usuario a la página de inicio de sesión
                exit();
            }
            // Every other role: the session has been idle longer than the
            // configured session lifetime (CDP_SESSION_LIFETIME, 8 h by
            // default), which PHP's garbage collector only enforces now and
            // then. End it here so an unattended signed-in browser does not
            // stay open indefinitely. The next page asks for sign-in as usual.
            if (!empty($_SESSION['userid'])) {
                $this->cdp_endStaleSession('idle');
            }
        }
        // A screen that refreshes itself is not a person: it must not keep an unattended browser signed in.
        if (!isset($_SESSION['LAST_ACTIVITY']) || !us_background()) {
            $_SESSION['LAST_ACTIVITY'] = time(); // actualiza la hora de la última actividad
        }
    }

    /**
     * Users::cdp_loginCheck()
     */
    public function cdp_loginCheck()
    {
        if (isset($_SESSION['username']) && $_SESSION['username'] != "Guest") {
            $row = $this->cdp_getUserInfo($_SESSION['username']);
            // The account is gone, or its password was changed after this
            // session signed in (helpers/security_controls.php): end the session.
            if (!$row || !sc_sessionPasswordGuard($row)) {
                $this->cdp_endStaleSession($row ? 'password' : 'account');
                return false;
            }
            // Suspended while signed in (web, phone, tablet and installed apps alike).
            if (!us_accountActive($row)) {
                $this->cdp_endStaleSession('account');
                return false;
            }
            // Ended from another device (sessions.php, helpers/user_sessions.php).
            if (!us_check($row)) {
                $this->cdp_endStaleSession('other_device');
                return false;
            }
            // Signed in too long ago, however active (helpers/user_sessions.php).
            if (us_tooOld($row)) {
                $this->cdp_endStaleSession('too_old');
                return false;
            }
            $this->uid = $row->id;
            $this->username = $row->username;
            $this->locker = $row->locker;
            $this->name_off = $row->name_off;
            $this->email = $row->email;
            $this->name = $row->fname . ' ' . $row->lname;
            $this->userlevel = $row->userlevel;
            $this->last = $row->lastlogin;
            return true;
        } else {
            return false;
        }
    }

    /**
     * Users::cdp_is_Admin()
     */
    public function cdp_is_Admin()
    {
        return in_array($this->userlevel, [9,2]);
    }

    /**
     * Users::cdp_login()
     */
    public function cdp_login($username, $pass, $options = array()) {
        $status = 0;

        if ($username === '' && $pass === '') {
            $this->errors[] = 'Enter a valid username and password.';
        } elseif ($this->cdp_loginThrottled($username)) {
            // Brute-force protection: too many recent failures for this account
            // or from this address; refuse without checking the password.
            $this->errors[] = 'Too many failed sign-in attempts. Please wait 15 minutes and try again.';
        } else {
            $status = $this->cdp_checkStatus($username, $pass);
            if ($status == 0) {
                $this->cdp_loginRecordFailure($username);
                $this->errors[] = 'Incorrect username or password.';
            } elseif ($status == 2) {
                $this->errors[] = 'Your account is not activated.';
            } else {
                $this->cdp_loginClearFailures($username);
            }
        }

        if ($status != 1) {
            return false;
        }

        $user = $this->cdp_getUserInfo($username);

        // No OTP service wired, or one-time codes switched off system-wide
        // (Tools > Set Company > Security): open the session directly.
        if (empty($options['otp_service']) || !cdp_otpEnabled()) {
            return $this->cdp_finalizeLogin($user);
        }

        $otpService = $options['otp_service'];
        $rememberMe = !empty($options['remember_me']);

        if ($otpService->isTrustedDevice($user->id)) {
            return $this->cdp_finalizeLogin($user);
        }

        // Device is not trusted — issue an OTP challenge
        $challenge = $otpService->createChallenge($user->id, 'login', array(
            'remember_me' => $rememberMe,
            'email'       => $user->email,
        ));

        if (!empty($challenge['blocked'])) {
            // Rate-limited. If a code is still pending, reuse it so the user lands
            // on a working OTP page (with the code already delivered + a live timer)
            // instead of a dead one built around id 0 / a null code. Otherwise the
            // block is terminal (e.g. hard cap reached) — surface the error.
            if (!empty($challenge['existing_id'])) {
                $_SESSION['otp_login_challenge'] = (int) $challenge['existing_id'];
                $_SESSION['otp_login_user_id']   = $user->id;
                $_SESSION['otp_login_remember']  = $rememberMe ? 1 : 0;
                return 'otp_required';
            }
            $this->errors[] = $challenge['error'];
            return false;
        }

        // Fresh challenge — deliver it on both channels
        $otpService->sendOtpEmail($user->email, $user->fname . ' ' . $user->lname, $challenge['code'], 'login');
        $otpService->sendOtpWhatsApp($user->email, $user->fname . ' ' . $user->lname, $challenge['code'], 'login');

        $_SESSION['otp_login_challenge'] = $challenge['id'];
        $_SESSION['otp_login_user_id']   = $user->id;
        $_SESSION['otp_login_remember']  = $rememberMe ? 1 : 0;

        return 'otp_required';
    }

    public function cdp_finalizeLoginById($userId) {
        $this->db->cdp_query('SELECT * FROM cdb_users WHERE id=:id LIMIT 1');
        $this->db->bind(':id', (int)$userId);
        $user = $this->db->cdp_registro();
        if (!$user) {
            return false;
        }
        return $this->cdp_finalizeLogin($user);
    }

    private function cdp_finalizeLogin($user) {
        // Security: issue a fresh session id at the privilege change so a
        // session id planted before sign-in (session fixation) is worthless.
        if (session_status() === PHP_SESSION_ACTIVE && !headers_sent()) {
            session_regenerate_id(true);
        }
        $_SESSION['userid'] = $user->id;
        $_SESSION['username'] = $user->username;
        sc_sessionPasswordStart($user);
        us_start($user);
        $_SESSION['email'] = $user->email;
        $_SESSION['name_off'] = $user->name_off;
        $_SESSION['name'] = $user->fname . ' ' . $user->lname;
        $_SESSION['userlevel'] = $user->userlevel;
        $_SESSION['last'] = $user->lastlogin;

        $this->uid = $user->id;
        $this->username = $user->username;
        $this->email = $user->email;
        $this->name_off = $user->name_off;
        $this->name = $user->fname . ' ' . $user->lname;
        $this->userlevel = $user->userlevel;
        $this->last = $user->lastlogin;

        $this->db->cdp_query('UPDATE cdb_users SET lastlogin=:lastlogin, lastip=:lastip WHERE username=:user');
        $this->db->bind(':lastlogin', date("Y-m-d H:i:s"));
        $this->db->bind(':lastip', trim($_SERVER['REMOTE_ADDR']));
        $this->db->bind(':user', $user->username);
        $this->db->cdp_execute();

        return true;
    }


    /**
     * Failed sign-in throttle (web login and API login). Failures are kept in
     * cdb_login_attempts (migrations/2026_11_21_login_attempts.sql; created on
     * demand if missing). If the table cannot be used the queries fail silently
     * (ERRMODE_SILENT) and the login works as before.
     */
    const LOGIN_WINDOW_MIN       = 15;
    // Security: the tight limit is per (username, ip) pair, so someone who only
    // knows a username cannot lock the real user out from another address. The
    // per-username limit is a much higher backstop against distributed guessing.
    const LOGIN_MAX_PER_USER_IP  = 10;
    const LOGIN_MAX_PER_USERNAME = 100;
    const LOGIN_MAX_PER_IP       = 30;

    private function cdp_loginAttemptKey($username)
    {
        return substr(strtolower(trim((string) $username)), 0, 190);
    }

    private function cdp_loginClientIp()
    {
        return substr(trim((string) ($_SERVER['REMOTE_ADDR'] ?? '')), 0, 45);
    }

    public function cdp_loginThrottled($username)
    {
        $this->cdp_loginAttemptsTable();
        $since = date('Y-m-d H:i:s', time() - self::LOGIN_WINDOW_MIN * 60);
        $ip    = $this->cdp_loginClientIp();

        $this->db->cdp_query('SELECT COUNT(*) AS c, SUM(ip = :ip) AS c_ip FROM cdb_login_attempts WHERE username = :u AND created_at >= :since');
        $this->db->bind(':u', $this->cdp_loginAttemptKey($username));
        $this->db->bind(':ip', $ip);
        $this->db->bind(':since', $since);
        $row = $this->db->cdp_registro();
        if ($row && ((int) $row->c >= self::LOGIN_MAX_PER_USERNAME || (int) $row->c_ip >= self::LOGIN_MAX_PER_USER_IP)) {
            return true;
        }

        if ($ip === '') {
            return false;
        }
        $this->db->cdp_query('SELECT COUNT(*) AS c FROM cdb_login_attempts WHERE ip = :ip AND created_at >= :since');
        $this->db->bind(':ip', $ip);
        $this->db->bind(':since', $since);
        $row = $this->db->cdp_registro();
        return $row && (int) $row->c >= self::LOGIN_MAX_PER_IP;
    }

    private function cdp_loginAttemptsTable()
    {
        // DDL takes a metadata lock, so run it once per install (marker file),
        // the same way lib/OtpService.php creates its tables.
        static $ready = false;
        if ($ready) {
            return;
        }
        $ready = true;
        $marker = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR) . '/cdp_login_attempts_' . md5(__DIR__ . '|' . (defined('CDP_DB_NAME') ? CDP_DB_NAME : '')) . '.ok';
        if (@is_file($marker)) {
            return;
        }
        $this->db->cdp_query("CREATE TABLE IF NOT EXISTS cdb_login_attempts (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            username VARCHAR(190) NOT NULL,
            ip VARCHAR(45) NOT NULL DEFAULT '',
            created_at DATETIME NOT NULL,
            KEY idx_login_attempt_user (username, created_at),
            KEY idx_login_attempt_ip (ip, created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        if ($this->db->cdp_execute()) {
            @file_put_contents($marker, date('c'));
        }
    }

    public function cdp_loginRecordFailure($username)
    {
        $this->cdp_loginAttemptsTable();
        $this->db->cdp_query('INSERT INTO cdb_login_attempts (username, ip, created_at) VALUES (:u, :ip, :t)');
        $this->db->bind(':u', $this->cdp_loginAttemptKey($username));
        $this->db->bind(':ip', $this->cdp_loginClientIp());
        $this->db->bind(':t', date('Y-m-d H:i:s'));
        $this->db->cdp_execute();

        // Keep the table small: rows older than a day are no longer needed.
        if (random_int(1, 50) === 1) {
            $this->db->cdp_query('DELETE FROM cdb_login_attempts WHERE created_at < :old');
            $this->db->bind(':old', date('Y-m-d H:i:s', time() - 86400));
            $this->db->cdp_execute();
        }
    }

    public function cdp_loginClearFailures($username)
    {
        $this->db->cdp_query('DELETE FROM cdb_login_attempts WHERE username = :u');
        $this->db->bind(':u', $this->cdp_loginAttemptKey($username));
        $this->db->cdp_execute();
    }

    /**
     * Users::cdp_checkStatus()
     */
    public function cdp_checkStatus($username, $password)
    {
        $username = trim($username);
        $password = (string) $password;

        $this->db->cdp_query('SELECT * FROM cdb_users WHERE username=:user OR email=:user');
        $this->db->bind(':user', $username);
        $this->db->cdp_execute();
        $user = $this->db->cdp_registro();
        $numrows = $this->db->cdp_rowCount();

        if ($numrows == 1) {
            // Exactly as typed first (passwords are stored untrimmed), then without
            // the space people often paste along with it.
            $trimmed = trim($password);
            if (password_verify($password, $user->password)
                || ($trimmed !== $password && password_verify($trimmed, $user->password))) {
                return $user->active == 1 ? 1 : 2;
            }
        } else {
            // Same work for an unknown name, so the answer time does not tell which accounts exist.
            password_hash($password, PASSWORD_DEFAULT);
        }
        return 0;
    }

    /**
     * Users::cdp_logout()
     */
    /**
     * End a session that may no longer be used (idle too long, password
     * changed elsewhere, account removed) without sending headers: the page
     * then treats the visitor as signed out and shows sign-in as usual.
     */
    private function cdp_endStaleSession($why = '')
    {
        us_end($why !== '' ? $why : 'ended');
        // The sign-in page says why, and after inactivity whose session it was (login.php).
        $ended = array('why' => $why, 'at' => time(), 'username' => $why === 'idle' && !us_viewingAs() ? (string) ($_SESSION['username'] ?? '') : '');
        $_SESSION = array('sl_ended' => $ended);
        if (session_status() === PHP_SESSION_ACTIVE && !headers_sent()) {
            session_regenerate_id(true);
        }
        $this->logged_in = false;
        $this->username = $_SESSION['username'] = "Guest";
        $this->userlevel = 0;
    }

    public function cdp_logout()
    {
        us_end('logout');
        // Clear all session variables
        $_SESSION = array();

        // Delete the session cookie
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params["path"], $params["domain"],
                $params["secure"], $params["httponly"]
            );
        }

        // Destroy the session
        session_destroy();

        // Clear instance variables
        $this->logged_in = false;
        $this->username = "Guest";
        $this->userlevel = 0;

        // Close database connection
        $this->db->cdp_cerrarConexion();
    }



    /**
     * Users::getUserPermissions()
     */
    public function cdp_getUserPermissions()
    {
        // Superadmin siempre tiene todos los permisos
        if ($this->userlevel == 9) {
            $this->permissions = ['*']; // Wildcard para superadmin
            return $this->permissions;
        }

        // Resolve the role's parent chain [self, parent, grandparent, ...].
        // Cycle-safe (visited set) and depth-capped. parent_role_id may be
        // absent on un-migrated envs → the chain is just [self].
        $chain = [];
        try {
            $visited = [];
            $current = (int)$this->userlevel;
            $depth = 0;
            while ($current && !isset($visited[$current]) && $depth < 20) {
                $visited[$current] = true;
                $chain[] = $current;
                $this->db->cdp_query("SELECT parent_role_id FROM cdb_user_roles WHERE role_id = :rid AND rol_active = 1");
                $this->db->bind(':rid', $current);
                $this->db->cdp_execute();
                $prow = $this->db->cdp_registro();
                $current = ($prow && !empty($prow->parent_role_id)) ? (int)$prow->parent_role_id : 0;
                $depth++;
            }
        } catch (Throwable $e) {
            $chain = [(int)$this->userlevel];
        }
        if (empty($chain)) {
            $chain = [(int)$this->userlevel];
        }

        // Fetch every explicit grant across the chain, then apply NEAREST-WINS:
        // walking child→ancestor, the first role that has an explicit row for
        // an action decides it (permitted=1 grants, permitted=0 blocks a
        // grant a further ancestor would give). Roles at the same distance are
        // the same role, so ordering within a level is irrelevant.
        $in = implode(',', array_map('intval', $chain));
        $sql = "
            SELECT rp.role_id, ma.action_name AS permission_name, rp.permitted
            FROM cdb_user_role_permissions rp
            JOIN cdb_user_roles r ON rp.role_id = r.role_id
            JOIN cdb_user_module_actions ma ON rp.module_action_id = ma.id
            WHERE rp.role_id IN ($in)
              AND r.rol_active = 1
        ";
        $this->db->cdp_query($sql);
        $this->db->cdp_execute();
        $rows = $this->db->cdp_registros();

        $rank = array_flip($chain); // role_id => distance (0 = self)
        $decided = []; // action_name => [distance, permitted]
        if ($rows) {
            foreach ($rows as $row) {
                if (empty($row->permission_name)) {
                    continue;
                }
                $name = $row->permission_name;
                $dist = $rank[(int)$row->role_id] ?? PHP_INT_MAX;
                if (!isset($decided[$name]) || $dist < $decided[$name][0]) {
                    $decided[$name] = [$dist, (int)$row->permitted];
                }
            }
        }
        $perms = [];
        foreach ($decided as $name => $info) {
            if ($info[1] === 1) {
                $perms[] = $name;
            }
        }

        // Department layer (cdb_departments): the user's department memberships
        // add/remove permissions on top of the role baseline. UNION across all
        // the user's departments, where ALLOW wins within this layer (a deny in
        // one department is overridden by an allow in another). Departments
        // override the role; individual overrides (below) then win over all.
        // try/catch: envs without the department tables keep working.
        try {
            $this->db->cdp_query("
                SELECT ma.action_name, dp.permitted
                FROM cdb_department_members dm
                JOIN cdb_department_permissions dp ON dp.department_id = dm.department_id
                JOIN cdb_user_module_actions ma ON ma.id = dp.module_action_id
                WHERE dm.user_id = :uid
            ");
            $this->db->bind(':uid', (int)$this->uid);
            $this->db->cdp_execute();
            $deptRows = $this->db->cdp_registros();
            if ($deptRows) {
                $deptAllow = [];
                $deptDeny = [];
                foreach ($deptRows as $dr) {
                    if ((int)$dr->permitted === 1) {
                        $deptAllow[$dr->action_name] = true;
                    } else {
                        $deptDeny[$dr->action_name] = true;
                    }
                }
                foreach ($deptAllow as $name => $_) {
                    $perms[] = $name;
                }
                foreach ($deptDeny as $name => $_) {
                    if (!isset($deptAllow[$name])) { // allow wins within the layer
                        $perms = array_diff($perms, [$name]);
                    }
                }
                $perms = array_values(array_unique($perms));
            }
        } catch (Throwable $e) {
            // department tables absent — role permissions only
        }

        // Per-user overrides (cdb_user_permission_overrides) on top of the role:
        // permitted=1 adds an action for this user, permitted=0 removes one the
        // role grants. try/catch: envs where the table doesn't exist yet must
        // keep working on role permissions alone.
        try {
            $this->db->cdp_query("
                SELECT ma.action_name, o.permitted
                FROM cdb_user_permission_overrides o
                JOIN cdb_user_module_actions ma ON ma.id = o.module_action_id
                WHERE o.user_id = :uid
            ");
            $this->db->bind(':uid', (int)$this->uid);
            $this->db->cdp_execute();
            $overrides = $this->db->cdp_registros();
            if ($overrides) {
                foreach ($overrides as $ov) {
                    if ((int)$ov->permitted === 1) {
                        $perms[] = $ov->action_name;
                    } else {
                        $perms = array_diff($perms, [$ov->action_name]);
                    }
                }
                $perms = array_values(array_unique($perms));
            }
        } catch (Throwable $e) {
            // overrides table absent — role permissions only
        }

        $this->permissions = $perms;
        return $this->permissions;
    }



    public function cdp_hasPermission(...$permissions)
    {
        if (count($permissions) === 1 && is_array($permissions[0])) {
            $permissions = $permissions[0];
        }

        // Financial module switched off (helpers/finance_switch.php): its
        // permissions are granted to no one, superadmin included.
        if (!cdp_financeEnabled()) {
            $permissions = array_values(array_filter($permissions, function ($p) {
                return !cdp_isFinancePermission($p);
            }));
            if (!$permissions) {
                return false;
            }
        }

        // Superadmin siempre tiene acceso
        if ($this->userlevel == 9 || in_array('*', $this->permissions)) {
            return true;
        }

        // Auto-load permissions if empty
        if (empty($this->permissions)) {
            $this->cdp_getUserPermissions();
        }

        // Verifica si el primer argumento es un array
        if (count($permissions) === 1 && is_array($permissions[0])) {
            $permissions = $permissions[0];
        }

        // Verifica si el usuario tiene al menos uno de los permisos especificados
        foreach ($permissions as $permission) {
            if (in_array($permission, $this->permissions)) {
                return true;
            }
        }

        return false;
    }



    /**
     * Users::cdp_clearBrowserCache()
     */
    private function cdp_clearBrowserCache()
    {
        header("Expires: Tue, 01 Jan 2000 00:00:00 GMT");
        header("Last-Modified: " . gmdate("D, d M Y H:i:s") . " GMT");
        header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
        header("Cache-Control: post-check=0, pre-check=0", false);
        header("Pragma: no-cache");
    }

    /**
     * Users::cdp_getUserInfo()
     */
    public function cdp_getUserInfo($username)
    {
        $username = trim($username);

        $this->db->cdp_query('SELECT * FROM cdb_users WHERE username=:user OR email=:user');

        $this->db->bind(':user', $username);

        $this->db->cdp_execute();
        return $user = $this->db->cdp_registro();
    } 


    /**
     * Users::cdp_getUserData()
     */
    public function cdp_getUserData()
    {

        $this->db->cdp_query("SELECT *,
                       DATE_FORMAT(created, '%a. %d, %M %Y') as cdate,
                        DATE_FORMAT(lastlogin, '%a. %d, %M %Y') as ldate
                       FROM cdb_users WHERE id=:uid");

        $this->db->bind(':uid', $this->uid);

        $this->db->cdp_execute();
        return $user = $this->db->cdp_registro();
    }

    /**
     * Users::cdp_usernameExists()
     */
    public function cdp_usernameExists($username)
    {
        $username = trim($username);
        if (strlen($username) < 4)
            return 1;

        $this->db->cdp_query("SELECT username FROM cdb_users where username = :user LIMIT 1");

        $this->db->bind(':user', $username);

        $this->db->cdp_execute();

        return $numrows = $this->db->cdp_rowCount();
    }

    /**
     * User::cdp_emailExists()
     */
    public function cdp_emailExists($email, $id = null)
    {

        // Security: $id often comes straight from $_POST; bind it as an int
        // instead of inlining it into the SQL (blind SQL injection).
        $where = '';
        if ($id != null) {

            $where = "and id != :exclude_id";
        }

        $this->db->cdp_query("SELECT email FROM cdb_users where email = :email $where LIMIT 1");

        $this->db->bind(':email', trim($email));
        if ($id != null) {
            $this->db->bind(':exclude_id', (int) $id);
        }

        $this->db->cdp_execute();


        if ($this->db->cdp_rowCount() == 1) {
            return true;
        } else {

            return false;
        }
    }



        /**
     * User::cdp_ccnumberExists()
     */
    public function cdp_ccnumberExists($document_number, $id = null)
    {

        // Security: $id often comes straight from $_POST; bind it as an int
        // instead of inlining it into the SQL (blind SQL injection).
        $where = '';
        if ($id != null) {

            $where = "and id != :exclude_id";
        }

        $this->db->cdp_query("SELECT document_number FROM cdb_users where document_number = :document_number $where LIMIT 1");

        $this->db->bind(':document_number', trim($document_number));
        if ($id != null) {
            $this->db->bind(':exclude_id', (int) $id);
        }

        $this->db->cdp_execute();


        if ($this->db->cdp_rowCount() == 1) {
            return true;
        } else {

            return false;
        }
    }



    public function cdp_emailExistsRecipients($email, $id = null)
    {

        // Security: $id often comes straight from $_POST; bind it as an int
        // instead of inlining it into the SQL (blind SQL injection).
        $where = '';
        if ($id != null) {

            $where = "and id != :exclude_id";
        }

        $this->db->cdp_query("SELECT email FROM cdb_recipients where email = :email $where LIMIT 1");

        $this->db->bind(':email', trim($email));
        if ($id != null) {
            $this->db->bind(':exclude_id', (int) $id);
        }

        $this->db->cdp_execute();


        if ($this->db->cdp_rowCount() == 1) {
            return true;
        } else {

            return false;
        }
    }


    /**
     * User::cdp_isValidEmail()
     */
    public function cdp_isValidEmail($email)
    {
        if (function_exists('filter_var')) {
            if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
                return true;
            } else
                return false;
        } else
            return preg_match('/^[a-zA-Z0-9._+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,4}$/', $email);
    }


    /**
     * Users::cdp_getUserLevels()
     * 
     */
    public function cdp_getUserLevels($langs, $level = false)
    {
        // Conectar a la base de datos
        $db = new Conexion();
        
        // Consultar los roles activos
        $db->cdp_query("SELECT role_id, role_name FROM cdb_user_roles WHERE rol_active = 1");
        $roles = $db->cdp_registros();

        $list = '';
        foreach ($roles as $role) {
            $role_id = $role->role_id;
            $role_name = $role->role_name;

            // Comprobar si el nivel coincide con el seleccionado
            $selected = ($role_id == $level) ? 'selected="selected"' : '';
            $list .= "<option $selected value=\"$role_id\">$role_name</option>\n";
        }

        return $list;
    }


    // used All Drivers
    public function cdp_userAllDriver()
    {

        // query to select all user records
        $sql = "SELECT * FROM cdb_users WHERE userlevel='3' AND active='1'";

        $this->db->cdp_query($sql);
        $this->db->cdp_execute();
        $row = $this->db->cdp_registros();

        return $row;
    }

    public function cdp_getUserIP() {
        if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
            return $_SERVER['HTTP_CLIENT_IP'];
        } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            // In case of multiple IPs, take the first one
            return explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'])[0];
        } else {
            return $_SERVER['REMOTE_ADDR'];
        }
    }
}
