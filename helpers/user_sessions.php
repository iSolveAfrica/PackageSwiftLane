<?php
/**
 * Signed-in devices: one row per signed-in browser or app (cdb_user_sessions), so a person can see where their
 * account is open and end the others (sessions.php, ajax/sl/sessions_ajax.php).
 *
 *   us_start($user)   at sign-in (User::cdp_finalizeLogin): a random token in the PHP session, its hash in the table
 *   us_check($row)    on every request (User::cdp_loginCheck): false = this session was ended from another device
 *   us_end()          at sign-out
 *
 * Only the hash of the token is stored, never the PHP session id. All times in the table are UTC.
 * If the table cannot be used, sign-in works as before (no list, nothing to end).
 * "View as" (view_as.php) changes the account inside the session: the row stays with the person who signed in.
 */
if (!function_exists('us_check')) {

    function us_q(string $sql, array $bind = [], bool $write = false)
    {
        try {
            $db = new Conexion;
            $db->cdp_query($sql);
            foreach ($bind as $k => $v) $db->bind($k, $v);
            if ($write) return (bool) $db->cdp_execute();
            $r = $db->cdp_registros();
            return is_array($r) ? $r : [];
        } catch (Throwable $e) {
            return $write ? false : [];
        }
    }

    function us_ensure(): bool
    {
        static $ok = null;
        if ($ok !== null) return $ok;
        $ok = us_q('CREATE TABLE IF NOT EXISTS cdb_user_sessions (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            token_hash CHAR(64) NOT NULL,
            user_agent VARCHAR(255) NULL,
            ip VARCHAR(45) NULL,
            app VARCHAR(12) NULL,
            created_at DATETIME NOT NULL,
            last_seen_at DATETIME NOT NULL,
            ended_at DATETIME NULL,
            end_reason VARCHAR(20) NULL,
            UNIQUE KEY uq_us_token (token_hash),
            KEY idx_us_user (user_id, ended_at, last_seen_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4', [], true);
        return $ok;
    }

    function us_now(int $ago = 0): string { return gmdate('Y-m-d H:i:s', time() - $ago); }

    /** Command line jobs and the token API (api/) have no signed-in browser. */
    function us_skip(): bool { return PHP_SAPI === 'cli' || strpos((string) ($_SERVER['SCRIPT_NAME'] ?? ''), '/api/') !== false; }

    /** The person who really signed in (not the account being viewed). */
    function us_owner(int $uid): int
    {
        return !empty($_SESSION['imp_original_userid']) ? (int) $_SESSION['imp_original_userid'] : $uid;
    }

    /** Is an administrator looking at this account through "View as"? */
    function us_viewingAs(): bool { return !empty($_SESSION['imp_original_userid']); }

    /**
     * Is the person behind this session still allowed in? While viewing as someone the operator's own account is
     * tested, so support can still open a suspended customer, but a suspended operator is stopped.
     */
    function us_accountActive($row): bool
    {
        if (!us_viewingAs()) return (int) ($row->active ?? 0) === 1;
        static $ok = [];
        $id = us_owner((int) $row->id);
        if (!isset($ok[$id])) $ok[$id] = (bool) us_q('SELECT id FROM cdb_users WHERE id = :u AND active = 1', [':u' => $id]);
        return $ok[$id];
    }

    /**
     * Longest a sign-in may last however busy it is: 60 days for customers and riders, 14 days for everyone else
     * (CDP_SESSION_MAX_CUSTOMER / CDP_SESSION_MAX_STAFF in config/config.php, seconds; 0 = no limit). Only checked when a
     * page is opened, so nobody loses a half-filled form, an upload or a delivery in progress. Start unknown (0) never expires.
     */
    function us_tooOld($row): bool
    {
        $at = (int) ($_SESSION['sl_sess']['at'] ?? 0);
        if ($at <= 0 || us_skip() || ($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET' || us_background()) return false;
        $customer = defined('CDP_SESSION_MAX_CUSTOMER') ? (int) CDP_SESSION_MAX_CUSTOMER : 60 * 86400;
        $staff = defined('CDP_SESSION_MAX_STAFF') ? (int) CDP_SESSION_MAX_STAFF : 14 * 86400;
        $old = fn(int $max): bool => $max > 0 && time() - $at > $max;
        if (!$old($customer) && !$old($staff)) return false; // the usual case: no need to look at the role
        require_once __DIR__ . '/rbac.php';
        $level = (int) (us_viewingAs() ? ($_SESSION['imp_original_userlevel'] ?? 0) : ($row->userlevel ?? 0));
        return $old(cdp_roleRankById($level) === 0 || cdp_roleHasFlag($level, 'is_driver') ? $customer : $staff);
    }

    /** A GET to ajax/: usually a screen refreshing itself, not a person at the keyboard. */
    function us_background(): bool
    {
        return ($_SERVER['REQUEST_METHOD'] ?? '') === 'GET' && strpos((string) ($_SERVER['SCRIPT_NAME'] ?? ''), '/ajax/') !== false;
    }

    /**
     * Stops a request that would change how the viewed person signs in (password, fingerprint, API key, phone code).
     * Otherwise an operator could leave View as with a way to sign in as that person later.
     */
    function us_refuseWhileViewing(): void
    {
        if (!us_viewingAs()) return;
        http_response_code(403);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => false, 'status' => 'error', 'message' => us_viewingMessage()]);
        exit;
    }
    function us_viewingMessage(): string { return 'You are viewing someone else\'s account. Exit view first: only they can change how they sign in.'; }

    function us_ip(): string { return substr(trim((string) ($_SERVER['REMOTE_ADDR'] ?? '')), 0, 45); }
    function us_ua(): string { return substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255); }

    function us_insert(int $uid, string $hash): bool
    {
        $sql = 'INSERT INTO cdb_user_sessions (user_id, token_hash, user_agent, ip, app, created_at, last_seen_at) VALUES (:u, :t, :ua, :ip, :app, :c, :l)';
        $bind = [':u' => $uid, ':t' => $hash, ':ua' => us_ua(), ':ip' => us_ip(), ':app' => defined('SL_PWA_ROLE') ? SL_PWA_ROLE : '', ':c' => us_now(), ':l' => us_now()];
        return us_q($sql, $bind, true) || (us_ensure() && us_q($sql, $bind, true));
    }

    /** At sign-in, and for sessions that were already open when this list was added ($at = 0: start unknown). */
    function us_start($row, ?int $at = null): void
    {
        if (!$row || empty($row->id) || session_status() !== PHP_SESSION_ACTIVE || us_skip()) return;
        $t = bin2hex(random_bytes(32));
        $_SESSION['sl_sess'] = ['t' => $t, 'at' => $at ?? time(), 'seen' => time()];
        unset($_SESSION['sl_ended']);
        us_insert(us_owner((int) $row->id), hash('sha256', $t));
    }

    /** When this person last ended every other session (UTC time stamp), 0 = never. */
    function us_cutoff(int $uid): int
    {
        $r = us_q("SELECT pref_value AS v FROM cdb_user_preferences WHERE user_id = :u AND pref_key = 'sessions_cutoff'", [':u' => $uid]);
        return $r ? (int) $r[0]->v : 0;
    }

    /** false: this session was ended from another device. */
    function us_check($row): bool
    {
        static $done = [];
        if (!$row || empty($row->id) || session_status() !== PHP_SESSION_ACTIVE || us_skip()) return true;
        $s = $_SESSION['sl_sess'] ?? null;
        $uid = us_owner((int) $row->id);
        if (!is_array($s) || empty($s['t'])) {
            if (us_cutoff($uid) > 0) return false; // signed in before the list existed, and the person has since ended the others
            us_start($row, 0);
            return true;
        }
        $hash = hash('sha256', (string) $s['t']);
        if (isset($done[$hash])) return $done[$hash];
        $r = us_q('SELECT id, user_id, ended_at FROM cdb_user_sessions WHERE token_hash = :t', [':t' => $hash]);
        if (!$r) { // row missing: the table was unavailable at sign-in, or cleaned up
            if (us_cutoff($uid) >= max(1, (int) ($s['at'] ?? 0))) return $done[$hash] = false;
            us_insert($uid, $hash);
            return $done[$hash] = true;
        }
        if ((int) $r[0]->user_id !== $uid || $r[0]->ended_at !== null) return $done[$hash] = false;
        if (time() - (int) ($s['seen'] ?? 0) >= 60) {
            $_SESSION['sl_sess']['seen'] = time();
            us_q('UPDATE cdb_user_sessions SET last_seen_at = :l, ip = :ip WHERE id = :id AND ended_at IS NULL', [':l' => us_now(), ':ip' => us_ip(), ':id' => (int) $r[0]->id], true);
        }
        return $done[$hash] = true;
    }

    function us_currentHash(): string
    {
        $t = (string) ($_SESSION['sl_sess']['t'] ?? '');
        return $t !== '' ? hash('sha256', $t) : '';
    }

    function us_end(string $reason = 'logout'): void
    {
        $h = us_currentHash();
        if ($h !== '') us_q('UPDATE cdb_user_sessions SET ended_at = :e, end_reason = :r WHERE token_hash = :t AND ended_at IS NULL', [':e' => us_now(), ':r' => $reason, ':t' => $h], true);
    }

    /** Sessions of one account that can still be used, newest activity first. */
    function us_list(int $uid): array
    {
        require_once CDP_ROOT . '/views/sl/data/user_360.php';
        $me = us_currentHash();
        $rows = us_q('SELECT id, token_hash, user_agent, ip, app, created_at, last_seen_at FROM cdb_user_sessions WHERE user_id = :u AND ended_at IS NULL AND last_seen_at >= :c ORDER BY last_seen_at DESC LIMIT 60',
            [':u' => $uid, ':c' => us_now((int) ini_get('session.gc_maxlifetime') ?: 28800)]);
        $out = [];
        foreach ($rows as $r) {
            $ua = (string) $r->user_agent;
            $start = strtotime($r->created_at . ' UTC'); $seen = strtotime($r->last_seen_at . ' UTC');
            // "New": a sign-in of the last three days from an address this account had not signed in from before.
            $new = false;
            if ($start > time() - 3 * 86400 && (string) $r->ip !== '') {
                $b = [':u' => $uid, ':d' => $r->created_at, ':ip' => (string) $r->ip];
                $x = us_q('SELECT SUM(ip = :ip) AS same, COUNT(*) AS n FROM cdb_user_sessions WHERE user_id = :u AND created_at < :d', $b);
                $new = $x && (int) $x[0]->n > 0 && (int) $x[0]->same === 0;
            }
            $out[] = ['id' => (int) $r->id, 'here' => $me !== '' && hash_equals($me, (string) $r->token_hash), 'label' => sl_u360Device($ua) ?: 'Unknown device',
                'mobile' => (bool) preg_match('/iPhone|Android|iPad|Mobile/i', $ua), 'ip' => (string) $r->ip, 'app' => (string) $r->app, 'start' => $start, 'seen' => $seen, 'new' => $new];
        }
        return $out;
    }

    /** Ends one other session of this account. */
    function us_endOne(int $uid, int $id): bool
    {
        $r = us_q('SELECT token_hash FROM cdb_user_sessions WHERE id = :id AND user_id = :u AND ended_at IS NULL', [':id' => $id, ':u' => $uid]);
        if (!$r || hash_equals((string) $r[0]->token_hash, us_currentHash())) return false;
        return us_q("UPDATE cdb_user_sessions SET ended_at = :e, end_reason = 'other_device' WHERE id = :id AND user_id = :u AND ended_at IS NULL", [':e' => us_now(), ':id' => $id, ':u' => $uid], true);
    }

    /** Ends every other session of this account. Returns how many listed ones were ended, or -1 when it failed. */
    function us_endOthers(int $uid): int
    {
        $me = us_currentHash();
        if ($me === '' || !us_q('SELECT id FROM cdb_user_sessions WHERE token_hash = :t AND user_id = :u AND ended_at IS NULL', [':t' => $me, ':u' => $uid])) return -1;
        $n = count(array_filter(us_list($uid), fn($s) => !$s['here']));
        // The cut-off also ends sessions the list does not know (opened before it existed).
        $ok = us_q("INSERT INTO cdb_user_preferences (user_id, pref_key, pref_value, updated_at) VALUES (:u, 'sessions_cutoff', :v, NOW()) ON DUPLICATE KEY UPDATE pref_value = VALUES(pref_value), updated_at = NOW()", [':u' => $uid, ':v' => (string) time()], true)
            && us_q("UPDATE cdb_user_sessions SET ended_at = :e, end_reason = 'other_device' WHERE user_id = :u AND token_hash <> :t AND ended_at IS NULL", [':e' => us_now(), ':u' => $uid, ':t' => $me], true);
        // Keep the table small: rows of the last 90 days are enough.
        us_q('DELETE FROM cdb_user_sessions WHERE user_id = :u AND last_seen_at < :c AND ended_at IS NOT NULL', [':u' => $uid, ':c' => us_now(90 * 86400)], true);
        return $ok ? $n : -1;
    }
}
