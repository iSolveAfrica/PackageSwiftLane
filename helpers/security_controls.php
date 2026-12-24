<?php
/**
 * Security, integrity and performance controls that run underneath the app
 * without changing any screen or workflow.
 * See docs/SECURITY_PERFORMANCE_CONTROLS.md for the full control register.
 *
 *   sc_sessionPasswordGuard()  a password change signs out the account's other sessions
 *   sc_writeRateLimit()        caps change requests per signed-in session (429 above it)
 *   sc_installAppendOnly()     database triggers: the audit trail cannot be edited or
 *                              deleted; posted journals and their lines cannot be changed
 *                              (corrections go through linked reversals, as today)
 *   sc_ensureIndexes()         indexes for the busiest shipment / user / accounting lookups
 *   sc_seedAlerts()            default Log Center alerts: repeated sign-in failures,
 *                              permission changes, bulk exports, deletion spikes, access denials
 *   sc_report()                evidence: the state of every control, for the check script
 *
 * Database changes (triggers, indexes, alert rules) are made only by
 * cron/security_controls.php or scripts/check_security_controls.php, never on a
 * page request, so no visitor ever waits on DDL.
 */

if (!function_exists('sc_db')) {

    function sc_db()
    {
        static $db = null;
        if ($db === null) {
            $db = new Conexion;
        }
        return $db;
    }

    /** All rows of a query (objects); [] on any failure. */
    function sc_rows($sql, array $bind = [])
    {
        try {
            $db = sc_db();
            $db->cdp_query($sql);
            foreach ($bind as $k => $v) {
                $db->bind($k, $v);
            }
            $r = $db->cdp_registros();
            return is_array($r) ? $r : [];
        } catch (Throwable $e) {
            return [];
        }
    }

    function sc_exec($sql, array $bind = [])
    {
        try {
            $db = sc_db();
            $db->cdp_query($sql);
            foreach ($bind as $k => $v) {
                $db->bind($k, $v);
            }
            return (bool) $db->cdp_execute();
        } catch (Throwable $e) {
            return false;
        }
    }

    function sc_tableExists($t)
    {
        return (bool) sc_rows("SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :t", [':t' => $t]);
    }

    function sc_columnsExist($t, array $cols)
    {
        $have = [];
        foreach (sc_rows("SELECT COLUMN_NAME AS c FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :t", [':t' => $t]) as $r) {
            $have[strtolower($r->c)] = true;
        }
        foreach ($cols as $c) {
            $c = strtolower(preg_replace('/\(.*$/', '', $c));
            if (empty($have[$c])) {
                return false;
            }
        }
        return true;
    }

    // -----------------------------------------------------------------------
    // Sessions: a password change ends the account's other sessions
    // -----------------------------------------------------------------------

    /** Short, non-reversible fingerprint of a stored password hash. */
    function sc_passwordFingerprint($hash)
    {
        return substr(hash('sha256', 'sl-pw|' . (string) $hash), 0, 24);
    }

    /**
     * Called by User::cdp_loginCheck() with the user's row (already loaded on
     * every request). Returns false when this session must end because the
     * password was changed after the session signed in.
     *
     * Sessions from before this control simply get the fingerprint stored, so
     * nobody is signed out by the upgrade. When the password changes during
     * this user's own POST (profile page, forced reset, an admin editing their
     * own account), the shutdown hook refreshes the fingerprint, so the person
     * who changed it stays signed in and only their OTHER sessions end.
     */
    function sc_sessionPasswordGuard($row)
    {
        if (!$row || !isset($row->password) || session_status() !== PHP_SESSION_ACTIVE) {
            return true;
        }
        // Keyed by user id: "View as" (view_as.php) switches the session to
        // another account and back, and each keeps its own baseline.
        $fp  = sc_passwordFingerprint($row->password);
        $key = (string) (int) ($row->id ?? 0);
        if (!isset($_SESSION['sc_pw_fp']) || !is_array($_SESSION['sc_pw_fp'])) {
            $_SESSION['sc_pw_fp'] = [];
        }
        if (empty($_SESSION['sc_pw_fp'][$key])) {
            $_SESSION['sc_pw_fp'][$key] = $fp;
        } elseif (!hash_equals((string) $_SESSION['sc_pw_fp'][$key], $fp)) {
            return false;
        }
        static $armed = false;
        if (!$armed && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && !empty($row->id)) {
            $armed = true;
            $uid = (int) $row->id;
            register_shutdown_function(function () use ($uid, $fp) {
                try {
                    $db = new Conexion;
                    $db->cdp_query('SELECT password FROM cdb_users WHERE id = :id LIMIT 1');
                    $db->bind(':id', $uid);
                    $now = $db->cdp_registro();
                    if (!$now) {
                        return;
                    }
                    $nfp = sc_passwordFingerprint($now->password);
                    if ($nfp === $fp || (int) ($_SESSION['userid'] ?? 0) !== $uid) {
                        return;
                    }
                    if (session_status() !== PHP_SESSION_ACTIVE) {
                        @session_start();
                    }
                    if (session_status() === PHP_SESSION_ACTIVE) {
                        $_SESSION['sc_pw_fp'][(string) $uid] = $nfp;
                    }
                } catch (Throwable $e) {
                    // never break the response
                }
            });
        }
        return true;
    }

    /** Store the fingerprint at sign-in (User::cdp_finalizeLogin). */
    function sc_sessionPasswordStart($row)
    {
        if ($row && isset($row->password) && session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION['sc_pw_fp'] = [(string) (int) $row->id => sc_passwordFingerprint($row->password)];
        }
    }

    // -----------------------------------------------------------------------
    // Limits on codes, sign-ups and public checks (cdb_auth_rate_hits)
    // -----------------------------------------------------------------------

    /** The caller's address as a limit key. Offices and mobile networks share one, so limits by address are generous. */
    function sc_limitIp()
    {
        return substr(trim((string) ($_SERVER['REMOTE_ADDR'] ?? '')), 0, 45);
    }

    /** Counts one event of $bucket for $who (an address, a user number or a hash; never an e-mail in plain text). */
    function sc_limitHit($bucket, $who)
    {
        $add = function () use ($bucket, $who) {
            return sc_exec('INSERT INTO cdb_auth_rate_hits (bucket, who, created_at) VALUES (:b, :w, :t)', [':b' => $bucket, ':w' => substr((string) $who, 0, 64), ':t' => date('Y-m-d H:i:s')]);
        };
        if (!$add()) {
            sc_exec('CREATE TABLE IF NOT EXISTS cdb_auth_rate_hits (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, bucket VARCHAR(30) NOT NULL, who VARCHAR(64) NOT NULL,
                created_at DATETIME NOT NULL, KEY idx_auth_rate (bucket, who, created_at), KEY idx_auth_rate_age (created_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
            $add();
        }
        if (random_int(1, 50) === 1) {
            sc_exec('DELETE FROM cdb_auth_rate_hits WHERE created_at < :o', [':o' => date('Y-m-d H:i:s', time() - 90000)]);
        }
    }

    /** Has $who reached $max events of $bucket in the last $seconds? */
    function sc_limitReached($bucket, $who, $max, $seconds)
    {
        $r = sc_rows('SELECT COUNT(*) AS c FROM cdb_auth_rate_hits WHERE bucket = :b AND who = :w AND created_at >= :s', [':b' => $bucket, ':w' => substr((string) $who, 0, 64), ':s' => date('Y-m-d H:i:s', time() - (int) $seconds)]);
        return $r && (int) $r[0]->c >= (int) $max;
    }

    /** Wrong one-time codes: 60 from one address in 15 minutes, 30 a day for one account and purpose. */
    function sc_codeLimited($purpose = '', $userId = 0)
    {
        return sc_limitReached('otp_fail_ip', sc_limitIp(), 60, 900)
            || ($userId > 0 && sc_limitReached('otp_fail', $purpose . ':' . (int) $userId, 30, 86400));
    }

    function sc_codeFailed($purpose = '', $userId = 0)
    {
        sc_limitHit('otp_fail_ip', sc_limitIp());
        if ($userId > 0) {
            sc_limitHit('otp_fail', $purpose . ':' . (int) $userId);
        }
    }

    /**
     * Call after a password was really changed. Remembered devices always stop skipping the code.
     * $recovery = true when the person may have lost control of the account (reset by e-mail, or changed by
     * someone else): API keys are revoked and fingerprint sign-in is removed too, since both work without the
     * password. A change by the owner keeps them, so shop connections and riders' fingerprint sign-in go on working.
     * Open web sessions end by themselves (sc_sessionPasswordGuard).
     */
    function sc_credentialsChanged($userId, $recovery)
    {
        $userId = (int) $userId;
        if ($userId <= 0) {
            return;
        }
        $bind = [':now' => date('Y-m-d H:i:s'), ':u' => $userId];
        // Each table is made on first use; a missing one means there is nothing to end.
        if (sc_tableExists('cdb_auth_trusted_devices')) {
            sc_exec('UPDATE cdb_auth_trusted_devices SET revoked_at = :now WHERE user_id = :u AND revoked_at IS NULL', $bind);
        }
        if (!$recovery) {
            return;
        }
        if (sc_tableExists('cdb_api_tokens')) {
            sc_exec('UPDATE cdb_api_tokens SET revoked_at = :now WHERE user_id = :u AND revoked_at IS NULL', $bind);
        }
        if (sc_tableExists('cdb_passkeys')) {
            sc_exec('DELETE FROM cdb_passkeys WHERE user_id = :u', [':u' => $userId]);
        }
    }

    /**
     * The person's own current password, for changes that decide who can sign in (same limit as
     * ajax/sl/protect_ajax.php: 5 wrong ones in 15 minutes). Returns '' when right, else what to tell them.
     */
    function sc_checkOwnPassword($password)
    {
        $tries = array_values(array_filter((array) ($_SESSION['sl_prot_fail'] ?? []), function ($t) { return $t > time() - 900; }));
        if (count($tries) >= 5) {
            return 'Too many wrong passwords. Wait 15 minutes, then try again.';
        }
        $forgot = ' If you do not know it, sign out and choose "Forgot password".';
        if (!is_string($password) || $password === '') {
            return 'Enter your current password.' . $forgot;
        }
        $r = sc_rows('SELECT password FROM cdb_users WHERE id = :id AND active = 1', [':id' => (int) ($_SESSION['userid'] ?? 0)]);
        if (!$r || !password_verify($password, (string) $r[0]->password)) {
            $tries[] = time();
            $_SESSION['sl_prot_fail'] = $tries;
            return 'That is not your current password.' . $forgot;
        }
        $_SESSION['sl_prot_fail'] = [];
        $_SESSION['sc_pw_ok'] = [(int) $_SESSION['userid'], time()];
        return '';
    }

    /** Did this person sign in or confirm their password in the last few minutes? */
    function sc_recentlyConfirmed($seconds = 600)
    {
        $uid = (int) ($_SESSION['userid'] ?? 0);
        $ok = $_SESSION['sc_pw_ok'] ?? null;
        return (is_array($ok) && (int) $ok[0] === $uid && time() - (int) $ok[1] < $seconds)
            || time() - (int) ($_SESSION['sl_sess']['at'] ?? 0) < $seconds;
    }

    /**
     * Stops a JSON request until the person has confirmed their password in the last few minutes. SL.post asks for it
     * and sends the request again. $signInCounts: having just signed in (fingerprint included) is enough.
     */
    function sc_requirePassword($signInCounts = false)
    {
        $ok = $_SESSION['sc_pw_ok'] ?? null;
        if ($signInCounts ? sc_recentlyConfirmed() : (is_array($ok) && (int) $ok[0] === (int) ($_SESSION['userid'] ?? 0) && time() - (int) $ok[1] < 600)) {
            return;
        }
        http_response_code(403);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => false, 'status' => 'error', 'need_password' => true, 'message' => 'Enter your current password to save this change.']);
        exit;
    }

    /**
     * Before a phone number is replaced: password-reset codes also go to it by WhatsApp, so whoever sets it can take the
     * account. Not through "View as", and on one's own account only after a recent sign-in or the current password.
     * Nothing is asked when the number stays the same or none was on file. ("0" and "+233" forms count as different.)
     */
    function sc_guardPhoneChange($old, $new, $self)
    {
        $d = function ($v) { return preg_replace('/\D/', '', (string) $v); };
        if ($d($old) === $d($new)) {
            return;
        }
        us_refuseWhileViewing();
        if ($self && $d($old) !== '') {
            sc_requirePassword(true);
        }
    }

    // -----------------------------------------------------------------------
    // Rate limit on change requests
    // -----------------------------------------------------------------------

    /**
     * Change requests (POST) per signed-in session per minute. Far above what a
     * person clicking can reach (bulk screens included); it stops scripts and
     * runaway loops from hammering the database. CDP_WRITE_RATE_LIMIT in
     * config/config.php overrides it; 0 switches it off.
     */
    function sc_writeRateLimitMax()
    {
        return defined('CDP_WRITE_RATE_LIMIT') ? max(0, (int) CDP_WRITE_RATE_LIMIT) : 600;
    }

    /** Returns true when the request may go on; false when over the limit. */
    function sc_writeRateLimit()
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || session_status() !== PHP_SESSION_ACTIVE) {
            return true;
        }
        $max = sc_writeRateLimitMax();
        if ($max <= 0) {
            return true;
        }
        $now = time();
        $w = $_SESSION['sc_wr'] ?? null;
        if (!is_array($w) || ($now - (int) $w[0]) >= 60) {
            $w = [$now, 0, 0];
        }
        $w[1]++;
        $over = $w[1] > $max;
        if ($over && empty($w[2])) {
            $w[2] = 1; // log once per window
            if (function_exists('cdp_activityLog')) {
                try {
                    cdp_activityLog(['module' => 'system', 'action' => 'security.rate_limit', 'action_label' => 'Too many requests',
                        'verb' => 'other', 'outcome' => 'denied',
                        'summary' => 'More than ' . $max . ' change requests in one minute; further requests refused for the rest of the minute']);
                } catch (Throwable $e) {
                }
            }
        }
        $_SESSION['sc_wr'] = $w;
        return !$over;
    }

    // -----------------------------------------------------------------------
    // Append-only audit trail and immutable posted accounting entries
    // -----------------------------------------------------------------------

    /**
     * name => [table, CREATE TRIGGER statement]. MySQL 5.7+/MariaDB 10.2+.
     * SIGNAL makes the database refuse the statement, whoever sends it (the app,
     * a script, or someone with database access through the app's account).
     */
    function sc_appendOnlyTriggers()
    {
        $deny = function ($msg) {
            return "SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '" . $msg . "'";
        };
        return [
            'sc_activity_log_no_update' => ['cdb_activity_log',
                "CREATE TRIGGER sc_activity_log_no_update BEFORE UPDATE ON cdb_activity_log FOR EACH ROW "
                . $deny('Audit trail is append-only: entries cannot be changed')],
            'sc_activity_log_no_delete' => ['cdb_activity_log',
                "CREATE TRIGGER sc_activity_log_no_delete BEFORE DELETE ON cdb_activity_log FOR EACH ROW "
                . $deny('Audit trail is append-only: entries cannot be deleted')],
            'sc_acc_audit_no_update' => ['cdb_acc_audit',
                "CREATE TRIGGER sc_acc_audit_no_update BEFORE UPDATE ON cdb_acc_audit FOR EACH ROW "
                . $deny('Accounting audit trail is append-only')],
            'sc_acc_audit_no_delete' => ['cdb_acc_audit',
                "CREATE TRIGGER sc_acc_audit_no_delete BEFORE DELETE ON cdb_acc_audit FOR EACH ROW "
                . $deny('Accounting audit trail is append-only')],
            // A posted journal keeps its date, text, currency, rate and status.
            // Linking its reversal (reversal_of) is the one change allowed.
            'sc_acc_journal_posted_update' => ['cdb_acc_journals',
                "CREATE TRIGGER sc_acc_journal_posted_update BEFORE UPDATE ON cdb_acc_journals FOR EACH ROW "
                . "BEGIN IF OLD.status = 'posted' AND (NEW.status <> OLD.status OR NEW.entry_date <> OLD.entry_date "
                . "OR NEW.description <> OLD.description OR NEW.currency <> OLD.currency OR NEW.exchange_rate <> OLD.exchange_rate "
                . "OR NOT (NEW.source_key <=> OLD.source_key) OR NOT (NEW.posted_by <=> OLD.posted_by) OR NOT (NEW.posted_at <=> OLD.posted_at)) THEN "
                . $deny('Posted journals cannot be changed; post a reversal or adjustment') . "; END IF; END"],
            'sc_acc_journal_posted_delete' => ['cdb_acc_journals',
                "CREATE TRIGGER sc_acc_journal_posted_delete BEFORE DELETE ON cdb_acc_journals FOR EACH ROW "
                . "BEGIN IF OLD.status = 'posted' THEN " . $deny('Posted journals cannot be deleted; post a reversal') . "; END IF; END"],
            'sc_acc_lines_posted_update' => ['cdb_acc_lines',
                "CREATE TRIGGER sc_acc_lines_posted_update BEFORE UPDATE ON cdb_acc_lines FOR EACH ROW "
                . "BEGIN IF (SELECT status FROM cdb_acc_journals WHERE id = OLD.journal_id) = 'posted' THEN "
                . $deny('Lines of a posted journal cannot be changed; post a reversal or adjustment') . "; END IF; END"],
            'sc_acc_lines_posted_delete' => ['cdb_acc_lines',
                "CREATE TRIGGER sc_acc_lines_posted_delete BEFORE DELETE ON cdb_acc_lines FOR EACH ROW "
                . "BEGIN IF (SELECT status FROM cdb_acc_journals WHERE id = OLD.journal_id) = 'posted' THEN "
                . $deny('Lines of a posted journal cannot be deleted; post a reversal') . "; END IF; END"],
            // No INSERT guard on lines: SwiftAccounting::journal() writes a
            // journal that is posted on creation and then its lines, inside one
            // transaction. Adding lines later goes through the same code, which
            // refuses to touch an existing journal (source_key idempotency).
        ];
    }

    /** Names of the triggers present in this database. */
    function sc_existingTriggers()
    {
        $out = [];
        foreach (sc_rows("SELECT TRIGGER_NAME AS n FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA = DATABASE()") as $r) {
            $out[$r->n] = true;
        }
        return $out;
    }

    /**
     * Create the missing triggers. Returns name => 'present' | 'created' |
     * 'no table' | 'failed: <reason>'. Needs the TRIGGER privilege (and, with
     * binary logging on, log_bin_trust_function_creators or SUPER); when the
     * app's database account lacks it, run migrations/2026_12_16_append_only_audit.sql
     * as a database administrator.
     */
    function sc_installAppendOnly()
    {
        $have = sc_existingTriggers();
        $out = [];
        foreach (sc_appendOnlyTriggers() as $name => [$table, $sql]) {
            if (isset($have[$name])) {
                $out[$name] = 'present';
                continue;
            }
            if (!sc_tableExists($table)) {
                $out[$name] = 'no table';
                continue;
            }
            try {
                $pdo = sc_pdo();
                $pdo->exec($sql);
                $out[$name] = 'created';
            } catch (Throwable $e) {
                $out[$name] = 'failed: ' . $e->getMessage();
            }
        }
        return $out;
    }

    /** A PDO handle that throws, for DDL (Conexion runs in silent mode). */
    function sc_pdo()
    {
        static $pdo = null;
        if ($pdo === null) {
            // Same host / port rules as lib/Conexion.php.
            $host = (string) CDP_DB_HOST;
            $port = defined('CDP_DB_PORT') ? (int) CDP_DB_PORT : 0;
            if (strpos($host, ':') !== false && strpos($host, '/') === false) {
                [$host, $p] = explode(':', $host, 2);
                $port = (int) $p;
            }
            $dsn = 'mysql:host=' . $host . ($port > 0 ? ';port=' . $port : '') . ';dbname=' . CDP_DB_NAME . ';charset=utf8mb4';
            $pdo = new PDO($dsn, CDP_DB_USER, CDP_DB_PASS, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        }
        return $pdo;
    }

    // -----------------------------------------------------------------------
    // Indexes for the busiest lookups
    // -----------------------------------------------------------------------

    /**
     * [table, index name, column list]. Only added when the table and columns
     * exist and no index with that name is there. Plain (non-unique) keys:
     * old data may hold duplicates, and uniqueness of numbers is enforced by
     * the number registry (helpers/unique_ids.php).
     */
    function sc_indexPlan()
    {
        return [
            // every request looks the signed-in user up by username
            ['cdb_users', 'idx_sc_users_username', ['username']],
            ['cdb_users', 'idx_sc_users_email', ['email']],
            ['cdb_users', 'idx_sc_users_level', ['userlevel']],
            // shipment / package / consolidation search by number and branch
            ['cdb_add_order', 'idx_sc_order_no', ['order_no']],
            ['cdb_add_order', 'idx_sc_order_agency', ['agency', 'order_date']],
            ['cdb_customers_packages', 'idx_sc_pkg_no', ['order_no']],
            ['cdb_customers_packages', 'idx_sc_pkg_agency', ['agency', 'order_date']],
            ['cdb_consolidate', 'idx_sc_cons_no', ['c_no']],
            ['cdb_consolidate_packages', 'idx_sc_cpkg_no', ['c_no']],
            // per-record detail lookups (items, history, charges) done on every view and list row
            ['cdb_add_order_item', 'idx_sc_item_order', ['order_id']],
            ['cdb_customers_packages_detail', 'idx_sc_pkgdet_order', ['order_id']],
            ['cdb_order_user_history', 'idx_sc_hist_order', ['order_id']],
            ['cdb_charges_order', 'idx_sc_charges_order', ['order_id']],
            // audit trail filtered by module/verb over time (Log Center, alerts)
            ['cdb_activity_log', 'idx_sc_log_verb', ['verb', 'created_at']],
        ];
    }

    function sc_existingIndexes($table)
    {
        $out = [];
        foreach (sc_rows("SELECT DISTINCT INDEX_NAME AS n FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :t", [':t' => $table]) as $r) {
            $out[$r->n] = true;
        }
        return $out;
    }

    /** Leading-column coverage: is there already an index starting with these columns? */
    function sc_indexCovered($table, array $cols)
    {
        $byIdx = [];
        foreach (sc_rows("SELECT INDEX_NAME AS n, SEQ_IN_INDEX AS s, COLUMN_NAME AS c FROM information_schema.STATISTICS
                WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :t ORDER BY INDEX_NAME, SEQ_IN_INDEX", [':t' => $table]) as $r) {
            $byIdx[$r->n][(int) $r->s] = strtolower($r->c);
        }
        foreach ($byIdx as $seq) {
            $ok = true;
            foreach (array_values($cols) as $i => $c) {
                if (($seq[$i + 1] ?? null) !== strtolower($c)) {
                    $ok = false;
                    break;
                }
            }
            if ($ok) {
                return true;
            }
        }
        return false;
    }

    /** Returns "table.index" => 'present' | 'covered' | 'created' | 'skipped: …' | 'failed: …'. */
    function sc_ensureIndexes($apply = true)
    {
        $out = [];
        foreach (sc_indexPlan() as [$table, $name, $cols]) {
            $key = $table . '.' . $name;
            if (!sc_tableExists($table)) {
                $out[$key] = 'skipped: no table';
                continue;
            }
            if (!sc_columnsExist($table, $cols)) {
                $out[$key] = 'skipped: column missing';
                continue;
            }
            if (isset(sc_existingIndexes($table)[$name])) {
                $out[$key] = 'present';
                continue;
            }
            if (sc_indexCovered($table, $cols)) {
                $out[$key] = 'covered';
                continue;
            }
            if (!$apply) {
                $out[$key] = 'missing';
                continue;
            }
            // Text columns longer than the index limit get a prefix.
            $parts = [];
            foreach ($cols as $c) {
                $t = sc_rows("SELECT DATA_TYPE AS d, CHARACTER_MAXIMUM_LENGTH AS l FROM information_schema.COLUMNS
                    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :t AND COLUMN_NAME = :c", [':t' => $table, ':c' => $c]);
                $len = $t ? (int) $t[0]->l : 0;
                $type = $t ? strtolower($t[0]->d) : '';
                $parts[] = '`' . $c . '`' . ((in_array($type, ['text', 'mediumtext', 'longtext'], true) || $len > 191) ? '(64)' : '');
            }
            try {
                sc_pdo()->exec("ALTER TABLE `$table` ADD INDEX `$name` (" . implode(', ', $parts) . ")");
                $out[$key] = 'created';
            } catch (Throwable $e) {
                $out[$key] = 'failed: ' . $e->getMessage();
            }
        }
        return $out;
    }

    // -----------------------------------------------------------------------
    // Default monitoring alerts (Log Center)
    // -----------------------------------------------------------------------

    /** name => [query, threshold, window]. Shared with every Log Center user. */
    function sc_alertPlan()
    {
        return [
            'Security: repeated sign-in failures' => ['verb:login outcome:failure', 20, '1h'],
            'Security: permission or role changed' => ['module:access', 1, '1h'],
            'Security: bulk data exports' => ['verb:export', 15, '1h'],
            'Integrity: many records deleted' => ['verb:delete', 30, '1h'],
            'Security: refused or denied actions' => ['outcome:denied', 50, '1h'],
            'Finance: payment changes' => ['module:finance verb:update|delete', 25, '1h'],
        ];
    }

    /** Insert the default alerts that are not there yet. Returns name => 'present' | 'created' | 'failed'. */
    function sc_seedAlerts()
    {
        $out = [];
        if (!sc_tableExists('cdb_log_saved_queries')) {
            if (is_file(__DIR__ . '/log_intel.php')) {
                require_once __DIR__ . '/log_intel.php';
                if (function_exists('li_tablesReady')) {
                    li_tablesReady();
                }
            }
            if (!sc_tableExists('cdb_log_saved_queries')) {
                foreach (array_keys(sc_alertPlan()) as $n) {
                    $out[$n] = 'skipped: Log Center not installed';
                }
                return $out;
            }
        }
        foreach (sc_alertPlan() as $name => [$q, $threshold, $window]) {
            if (sc_rows("SELECT id FROM cdb_log_saved_queries WHERE name = :n AND source = 'activity' LIMIT 1", [':n' => $name])) {
                $out[$name] = 'present';
                continue;
            }
            $ok = sc_exec("INSERT INTO cdb_log_saved_queries (user_id, source, name, query, shared, pinned, alert_threshold, alert_window, created_at, updated_at)
                VALUES (0, 'activity', :n, :q, 1, 0, :t, :w, NOW(), NOW())", [':n' => $name, ':q' => $q, ':t' => $threshold, ':w' => $window]);
            $out[$name] = $ok ? 'created' : 'failed';
        }
        return $out;
    }

    // -----------------------------------------------------------------------
    // Evidence
    // -----------------------------------------------------------------------

    /** Upload folders that are web-served: each must refuse to run scripts. */
    function sc_uploadDirs()
    {
        return ['order_files', 'files', 'pre_alert_files', 'assets/uploads', 'assets/payment_packages'];
    }

    /** The state of every automated control. Read-only. */
    function sc_report($root)
    {
        $r = [];
        $have = sc_existingTriggers();
        foreach (sc_appendOnlyTriggers() as $name => [$table, $sql]) {
            $r['append_only'][$name] = isset($have[$name]) ? 'present' : (sc_tableExists($table) ? 'MISSING' : 'no table');
        }
        $r['indexes'] = sc_ensureIndexes(false);
        foreach (sc_uploadDirs() as $d) {
            $f = rtrim($root, '/') . '/' . $d . '/.htaccess';
            $r['upload_no_exec'][$d] = (is_file($f) && stripos((string) file_get_contents($f), 'php') !== false) ? 'present' : 'MISSING';
        }
        $r['otp_enabled'] = function_exists('cdp_otpEnabled') ? (cdp_otpEnabled() ? 'on' : 'OFF') : 'unknown';
        $r['write_rate_limit_per_min'] = sc_writeRateLimitMax();
        $r['session_lifetime_s'] = defined('CDP_SESSION_LIFETIME') ? max(1440, (int) CDP_SESSION_LIFETIME) : 28800;
        $alerts = [];
        if (sc_tableExists('cdb_log_saved_queries')) {
            foreach (array_keys(sc_alertPlan()) as $n) {
                $alerts[$n] = sc_rows("SELECT id FROM cdb_log_saved_queries WHERE name = :n LIMIT 1", [':n' => $n]) ? 'present' : 'MISSING';
            }
        }
        $r['alerts'] = $alerts;
        return $r;
    }
}
