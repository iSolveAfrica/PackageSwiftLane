<?php
/**
 * Live mirror: until staging becomes the live site, staging's business data follows live's database.
 *
 * Every run (cron/live_mirror.php every 15 minutes, a staff page as fallback, or "Run now") connects to
 * live's MySQL database read-only and, table by table, makes staging's rows equal to live's:
 *   - tables on both sides are compared by primary key and a fingerprint of the shared columns
 *     (CAST AS BINARY, so no collation mixing); only new, changed and removed rows are written;
 *   - columns only staging has keep their values (rows are updated, never replaced); live-only
 *     columns are ignored (run the migrations to get them);
 *   - tables only staging has, and the KEEP list (settings, keys, roles, staff, security, audit,
 *     developer and tool tables, caches), are never touched;
 *   - cdb_users: staging's staff accounts (roles flagged admin / staff / super admin, the console owner and
 *     everyone with console access) are never changed or removed; customers, drivers and agencies follow live.
 * Each table is written in its own transaction and rolled back on any error (the run goes on and
 * reports it). The first run after switching on takes a full backup first (sl_dbBackupNow).
 *
 * While the mirror is on, messages to customers are held (helpers/comms_gate.php asks sl_lmHoldActive):
 * staging must never text or email live customers. Staff messages and one-time codes still go out.
 *
 * It stops itself: when this app's address (CDP_APP_URL / site_url) is no longer the one it was switched
 * on at (the move to the live domain), at the optional stop time, or with "Final sync and stop". It also
 * refuses to read from this very database.
 *
 * State: cdb_dev_state 'live_mirror' (live's password sealed with sl_ghEncrypt, never shown or logged).
 * Runs: cdb_live_mirror_runs (newest 300 kept). Page: dev_mirror.php. Endpoint: ajax/sl/dev_mirror_ajax.php.
 */
if (!function_exists('sl_lmState')) {

    define('SL_LM_KEY', 'live_mirror');
    define('SL_LM_EVERY', 900);

    function sl_lmBoot(): void
    {
        require_once CDP_ROOT . '/helpers/devops.php';
        require_once CDP_ROOT . '/helpers/dev_github.php';
        require_once CDP_ROOT . '/helpers/ops_db.php';
    }

    function sl_lmState(): array
    {
        sl_lmBoot();
        $s = cdp_devTableExists('cdb_dev_state') ? cdp_devState(SL_LM_KEY, []) : [];
        return (is_array($s) ? $s : []) + ['enabled' => false, 'host' => 'localhost', 'port' => 3306, 'database' => '', 'username' => '', 'pass' => '',
            'tables' => [], 'appUrl' => '', 'enabledAt' => '', 'enabledBy' => 0, 'stopAt' => '', 'needBackup' => true,
            'stopped' => '', 'last' => []];
    }

    function sl_lmSave(array $s): void
    {
        sl_lmBoot();
        unset($s['plan'], $s['planAt']);
        cdp_devStateSet(SL_LM_KEY, $s);
    }

    /** The last table plan shown on the page: ['at' => ..., 'tables' => [t => [action, why, liveRows, hereRows]]] (MEDIUMTEXT setting). */
    function sl_lmPlanGet(): array
    {
        sl_lmBoot();
        $p = json_decode((string) cdp_opsSetting('live_mirror', 'plan', ''), true);
        return is_array($p) ? $p + ['at' => '', 'tables' => []] : ['at' => '', 'tables' => []];
    }

    function sl_lmPlanPut(array $plan): array
    {
        sl_lmBoot();
        $p = ['at' => date('Y-m-d H:i:s'), 'tables' => array_map(fn($x) => array_intersect_key($x, array_flip(['action', 'why', 'liveRows', 'hereRows'])), $plan)];
        cdp_opsSettingSet('live_mirror', 'plan', json_encode($p, JSON_INVALID_UTF8_SUBSTITUTE));
        return $p;
    }

    /** Messages to customers held while the mirror is on (helpers/comms_gate.php cdp_commHeld; fails closed). */
    function sl_lmHoldActive(): bool
    {
        require_once CDP_ROOT . '/helpers/comms_gate.php';
        return cdp_commMirrorHold();
    }

    /** The hold stores this app's address: copied to another address (the move), it no longer holds. */
    function sl_lmSetHold(bool $on, int $uid = 0): void
    {
        sl_lmBoot();
        require_once CDP_ROOT . '/helpers/comms_gate.php';
        $addr = sl_lmAppUrl();
        cdp_opsSettingSet('live_mirror', 'hold', $on ? ($addr !== '' ? $addr : '1') : '0', $uid ?: null);
        foreach (cdp_commHoldFiles() as $f) {
            if (!$on) { @unlink($f); continue; }
            if (is_dir(dirname($f)) && @file_put_contents($f, $addr) !== false) { @chmod($f, 0600); break; }
        }
    }

    /** Server-wide MySQL lock name for database jobs on THIS database (imports and the mirror). */
    function sl_lmLockName(): string
    {
        return substr('swiftlane_db_import:' . (defined('CDP_DB_NAME') ? CDP_DB_NAME : ''), 0, 64);
    }

    /** The host this request came in on (web only), lower case, without port. */
    function sl_lmRequestHost(): string
    {
        if (PHP_SAPI === 'cli') return '';
        return strtolower(preg_replace('/:\d+$/', '', (string) ($_SERVER['HTTP_HOST'] ?? '')));
    }

    /**
     * Has this copy been moved since the mirror was switched on? '' when not, else why. Compares the app address
     * (CDP_APP_URL / site_url) and, on web requests, the host the request came in on.
     */
    /** The site address saved in Settings (site_url), normalised like sl_lmAppUrl. */
    function sl_lmSiteUrl(): string
    {
        try { $u = (string) (cdp_opsOne('SELECT site_url FROM cdb_settings LIMIT 1')->site_url ?? ''); } catch (Throwable $e) { $u = ''; }
        return strtolower(rtrim(preg_replace('#^https?://#i', '', trim($u)), '/'));
    }

    function sl_lmMovedWhy(array $s): string
    {
        if (!empty($s['moved'])) return (string) $s['moved'];
        $was = (string) $s['appUrl'];
        if ($was === '') return '';
        $now = sl_lmAppUrl();
        if ($now !== '' && $now !== $was) return 'this app now runs at ' . $now . ' (was ' . $was . ')';
        $site = sl_lmSiteUrl();
        if (!empty($s['siteUrl']) && $site !== '' && $site !== $s['siteUrl']) return 'the site address in Settings is now ' . $site . ' (was ' . $s['siteUrl'] . ')';
        $host = sl_lmRequestHost();
        $wasHost = strtolower(preg_replace('/:\d+$/', '', explode('/', $was)[0]));
        if ($host !== '' && $wasHost !== '' && $host !== $wasHost && $host !== 'www.' . $wasHost && 'www.' . $host !== $wasHost) {
            return 'this app is now opened at ' . $host . ' (it was switched on at ' . $wasHost . ')';
        }
        return '';
    }

    /** This app's address now (the move to the live domain changes it). */
    function sl_lmAppUrl(): string
    {
        $u = defined('CDP_APP_URL') ? (string) CDP_APP_URL : '';
        if ($u === '') {
            try { $u = (string) (cdp_opsOne('SELECT site_url FROM cdb_settings LIMIT 1')->site_url ?? ''); } catch (Throwable $e) { $u = ''; }
        }
        return strtolower(rtrim(preg_replace('#^https?://#i', '', trim($u)), '/'));
    }

    function sl_lmEnsure(PDO $pdo): void
    {
        $pdo->exec("CREATE TABLE IF NOT EXISTS cdb_live_mirror_runs (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, trigger_by VARCHAR(12) NOT NULL, user_id INT NULL,
            started_at DATETIME NOT NULL, finished_at DATETIME NULL, status VARCHAR(12) NOT NULL DEFAULT 'running',
            tables_n INT NOT NULL DEFAULT 0, inserted INT NOT NULL DEFAULT 0, updated INT NOT NULL DEFAULT 0, deleted INT NOT NULL DEFAULT 0,
            kept INT NOT NULL DEFAULT 0, errors INT NOT NULL DEFAULT 0, message VARCHAR(500) NULL, detail MEDIUMTEXT NULL, KEY (started_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
    }

    /** Why a table always stays staging's own, or '' (mirrored when live has it too). */
    function sl_lmKeepReason(string $t): string
    {
        $rules = [
            'developer, security and audit data' => '/^(cdb_dev_|cdb_shield_|cdb_hm_|cdb_postal_sync_|cdb_live_mirror_|cdb_auth_|cdb_unlock|cdb_secops_|cdb_iso_|cdb_soc_|cdb_recycle_bin|cdb_deletion_log)|^(cdb_schema_migrations|cdb_cron_runs|cdb_activity_log|cdb_api_request_log|cdb_passkeys|cdb_password_reset_sessions|cdb_login_attempts|cdb_api_tokens|cdb_api_user_tokens)$/',
            'settings, addresses and keys of this site' => '/_settings$|^(cdb_settings|cdb_sl_settings|cdb_met_payment|cdb_payments_gateway|cdb_cors_origins|cdb_styles|cdb_meta_seo|cdb_news|cdb_api_connections|cdb_delivery_config|cdb_info_ship_default|cdb_package_status_webhooks|cdb_exchange_rate_log|cdb_ops_settings)$/',
            'message templates and rules' => '/template|^cdb_notification_rules$/',
            'roles, permissions and staff' => '/^(cdb_user_roles|cdb_user_role_permissions|cdb_user_permission_overrides|cdb_user_preferences|cdb_user_notification_prefs)$|^(cdb_user_module_|cdb_department|cdb_staff_)/',
            'devices, caches and locks' => '/push|cache$|^cdb_package_edit_locks$/',
            'message queues, campaigns and automations (never re-sent from staging)' => '/outbox|queue|_jobs?$|^(cdb_comm_campaigns?|cdb_comm_|cdb_automation|cdb_newsletter|cdb_webhook)/',
        ];
        foreach ($rules as $why => $re) {
            if (preg_match($re, $t)) return $why;
        }
        return '';
    }

    function sl_lmQ(string $n): string
    {
        return '`' . str_replace('`', '', $n) . '`';
    }

    /** Connect to live read-only. $c: host, port, database, username, password. */
    function sl_lmConnect(array $c, PDO $here): PDO
    {
        $host = trim((string) ($c['host'] ?? ''));
        $port = (int) ($c['port'] ?? 3306);
        $db = trim((string) ($c['database'] ?? ''));
        $user = trim((string) ($c['username'] ?? ''));
        if (!preg_match('/^[A-Za-z0-9.\-]{1,253}$/', $host)) throw new RuntimeException('Enter live\'s database host (on the same Cloudways server: localhost).');
        if ($port < 1 || $port > 65535) throw new RuntimeException('The port must be a number between 1 and 65535.');
        if (!preg_match('/^[A-Za-z0-9_$\-]{1,64}$/', $db)) throw new RuntimeException('Enter live\'s database name.');
        if (!preg_match('/^[A-Za-z0-9_.@\-]{1,80}$/', $user)) throw new RuntimeException('Enter live\'s database user name.');
        try {
            $live = new PDO("mysql:host=$host;port=$port;dbname=$db;charset=utf8mb4", $user, (string) ($c['password'] ?? ''), [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 10, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_NUM,
                PDO::MYSQL_ATTR_MULTI_STATEMENTS => false,
            ]);
        } catch (Throwable $e) {
            $code = $e instanceof PDOException ? (string) ($e->errorInfo[1] ?? $e->getCode()) : '';
            $why = ['1045' => 'user name or password not accepted', '1044' => 'this user may not open that database', '1049' => 'no database with that name',
                '2002' => 'cannot reach that host', '2005' => 'unknown host', '2006' => 'the server closed the connection'][$code] ?? 'connection refused';
            throw new RuntimeException('Could not connect to live\'s database: ' . $why . '.');
        }
        try { $live->exec('SET SESSION TRANSACTION READ ONLY'); } catch (Throwable $e) { /* older servers: only SELECTs are sent anyway */ }
        $id = fn(PDO $p) => implode('|', array_map('strval', $p->query('SELECT @@hostname, @@port, DATABASE()')->fetch(PDO::FETCH_NUM)));
        if ($id($live) === $id($here)) throw new RuntimeException('That is this database, not live\'s. Enter the live application\'s database details.');
        return $live;
    }

    /** Live's connection from the saved settings. */
    function sl_lmConnectSaved(array $s, PDO $here): PDO
    {
        if ($s['database'] === '' || $s['username'] === '') throw new RuntimeException('Live\'s database is not set up yet.');
        $pass = $s['pass'] !== '' ? sl_ghDecrypt($s['pass']) : '';
        if ($pass === null) throw new RuntimeException('The saved password of live\'s database cannot be read on this server (the key changed). Save the connection again.');
        return sl_lmConnect(['host' => $s['host'], 'port' => $s['port'], 'database' => $s['database'], 'username' => $s['username'], 'password' => $pass], $here);
    }

    /** Base tables of a connection: [name => ['cols' => [name => [nullable, default?, auto]], 'pk' => [...], 'uniq' => bool, 'rows' => n]]. */
    function sl_lmTables(PDO $p): array
    {
        $out = [];
        foreach ($p->query("SELECT TABLE_NAME, TABLE_ROWS FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_TYPE = 'BASE TABLE'")->fetchAll(PDO::FETCH_NUM) as [$t, $n]) {
            $out[$t] = ['cols' => [], 'pk' => [], 'uniq' => false, 'rows' => (int) $n];
        }
        foreach ($p->query("SELECT TABLE_NAME, COLUMN_NAME, IS_NULLABLE, COLUMN_DEFAULT IS NOT NULL OR IS_NULLABLE = 'YES', EXTRA, GENERATION_EXPRESSION FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() ORDER BY TABLE_NAME, ORDINAL_POSITION")->fetchAll(PDO::FETCH_NUM) as $r) {
            if (!isset($out[$r[0]])) continue;
            $gen = stripos((string) $r[4], 'GENERATED') !== false || trim((string) ($r[5] ?? '')) !== '';
            $out[$r[0]]['cols'][$r[1]] = ['null' => $r[2] === 'YES', 'def' => (bool) $r[3], 'auto' => stripos((string) $r[4], 'auto_increment') !== false, 'gen' => $gen];
        }
        foreach ($p->query("SELECT TABLE_NAME, INDEX_NAME, COLUMN_NAME FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND NON_UNIQUE = 0 ORDER BY TABLE_NAME, INDEX_NAME, SEQ_IN_INDEX")->fetchAll(PDO::FETCH_NUM) as [$t, $i, $c]) {
            if (!isset($out[$t])) continue;
            if ($i === 'PRIMARY') $out[$t]['pk'][] = $c;
            else $out[$t]['uniq'] = true;
        }
        return $out;
    }

    /**
     * What each table gets: [table => ['action' => mirror|keep|here|live|blocked, 'why', 'cols' (shared), 'pk', 'uniq',
     * 'liveRows', 'hereRows']]. Overrides from the page ($s['tables'][t] = 'keep' | 'mirror') win over the KEEP list.
     */
    function sl_lmPlan(PDO $here, PDO $live, array $s): array
    {
        $H = sl_lmTables($here);
        $L = sl_lmTables($live);
        $plan = [];
        foreach (array_unique(array_merge(array_keys($H), array_keys($L))) as $t) {
            $h = $H[$t] ?? null;
            $l = $L[$t] ?? null;
            $row = ['action' => 'mirror', 'why' => '', 'cols' => [], 'pk' => [], 'uniq' => false, 'liveRows' => $l['rows'] ?? null, 'hereRows' => $h['rows'] ?? null];
            if (!$l) { $plan[$t] = ['action' => 'here', 'why' => 'only on staging: not touched'] + $row; continue; }
            if (!$h) { $plan[$t] = ['action' => 'live', 'why' => 'only on live: run the database migrations on staging to get it'] + $row; continue; }
            $keep = sl_lmKeepReason($t);
            $ovr = $s['tables'][$t] ?? '';
            if (($keep !== '' && $ovr !== 'mirror') || $ovr === 'keep') {
                $plan[$t] = ['action' => 'keep', 'why' => $ovr === 'keep' ? 'kept: set on this page' : 'kept: ' . $keep] + $row;
                continue;
            }
            $cols = array_values(array_filter(array_keys($l['cols']), fn($c) => isset($h['cols'][$c]) && !$h['cols'][$c]['gen'] && !$l['cols'][$c]['gen']));
            $pk = $h['pk'];
            $row = ['cols' => $cols, 'pk' => $pk, 'uniq' => $h['uniq']] + $row;
            $why = '';
            if (!$cols) {
                $why = 'no columns in common';
            } elseif (!$pk) {
                if (($l['rows'] ?? 0) > 20000) $why = 'no primary key and too many rows to copy whole every run';
            } elseif (array_diff($pk, $cols)) {
                $why = 'its primary key (' . implode(', ', $pk) . ') is not on live';
            } elseif ($pk !== $l['pk']) {
                $why = 'the primary key differs between live (' . (implode(', ', $l['pk']) ?: 'none') . ') and staging (' . implode(', ', $pk) . ')';
            }
            if ($why === '') {
                $need = array_keys(array_filter($h['cols'], fn($i, $c) => !in_array($c, $cols, true) && !$i['null'] && !$i['def'] && !$i['auto'] && !$i['gen'], ARRAY_FILTER_USE_BOTH));
                if ($need) $why = 'staging requires ' . implode(', ', $need) . ', which live does not have (give ' . (count($need) === 1 ? 'it' : 'them') . ' a default)';
            }
            if ($why !== '') { $plan[$t] = ['action' => 'blocked', 'why' => $why] + $row; continue; }
            $plan[$t] = ['why' => $t === 'cdb_users' ? 'customers, drivers and agencies follow live; staging\'s staff accounts are kept' : ($pk ? 'new, changed and removed rows' : 'copied whole (no primary key)')] + $row;
        }
        ksort($plan);
        return $plan;
    }

    /** Key expression and fingerprint expression over $cols. */
    function sl_lmExprs(array $pk, array $cols): array
    {
        $b = fn($c) => 'CAST(' . sl_lmQ($c) . ' AS BINARY)';
        $key = count($pk) === 1 ? $b($pk[0]) : 'CONCAT_WS(0x1f, ' . implode(', ', array_map($b, $pk)) . ')';
        $fp = 'MD5(CONCAT_WS(0x1e, ' . implode(', ', array_map(fn($c) => 'IFNULL(' . $b($c) . ', 0x00)', $cols)) . '))';
        return [$key, $fp];
    }

    /** WHERE part matching $n keys (the primary key column itself when it is one column, so its index is used). */
    function sl_lmKeyIn(array $pk, array $cols, int $n): string
    {
        $in = ' IN (' . implode(',', array_fill(0, $n, '?')) . ')';
        return count($pk) === 1 ? sl_lmQ($pk[0]) . $in : sl_lmExprs($pk, $cols)[0] . $in;
    }

    /** [key => fingerprint] of a table. */
    function sl_lmPrints(PDO $p, string $t, array $pk, array $cols): array
    {
        [$key, $fp] = sl_lmExprs($pk, $cols);
        $out = [];
        $st = $p->query("SELECT $key, $fp FROM " . sl_lmQ($t));
        while ($r = $st->fetch(PDO::FETCH_NUM)) $out[(string) $r[0]] = $r[1];
        return $out;
    }

    /** Roles of a connection: [role_id => staff rank 0..4] (flags walked up the parent chain). */
    function sl_lmRoleRanks(PDO $p): array
    {
        $roles = [];
        try {
            foreach ($p->query('SELECT * FROM cdb_user_roles')->fetchAll(PDO::FETCH_ASSOC) as $r) $roles[(int) $r['role_id']] = $r;
        } catch (Throwable $e) {
            return [9 => 4, 2 => 3, 4 => 2, 3 => 1, 6 => 1, 1 => 0];
        }
        // same rule as rbac's cdp_effectiveRoleRow: the first role up the chain with any type flag decides
        $flags = ['is_superadmin', 'is_admin', 'is_staff', 'is_client', 'is_driver', 'is_agency'];
        $rank = [];
        foreach ($roles as $id => $r) {
            if (!array_key_exists('is_superadmin', $r)) { $rank[$id] = [9 => 4, 2 => 3, 4 => 2][$id] ?? 0; continue; }
            $seen = [];
            $x = $r;
            while ($x && !isset($seen[(int) $x['role_id']])) {
                $seen[(int) $x['role_id']] = true;
                $typed = false;
                foreach ($flags as $f) if (!empty($x[$f])) $typed = true;
                if ($typed) break;
                $x = $roles[(int) ($x['parent_role_id'] ?? 0)] ?? null;
            }
            $x = $x ?: $r;
            $rank[$id] = !empty($x['is_superadmin']) ? 4 : (!empty($x['is_admin']) ? 3 : (!empty($x['is_staff']) ? 2 : 0));
        }
        return $rank;
    }

    /**
     * Staging's staff accounts in cdb_users (never changed or removed by the mirror): every role ranked staff or
     * above (parents included), console access, the console owner, plus the list saved when the mirror was
     * switched on ($s['staff']), so a staff account stays staff here whatever live's rows say.
     */
    function sl_lmStaffIds(PDO $here, array $s = []): array
    {
        $ids = [];
        foreach ((array) ($s['staff'] ?? []) as $i) $ids[(string) (int) $i] = true;
        $rank = sl_lmRoleRanks($here);
        $staffRoles = array_keys(array_filter($rank, fn($r) => $r >= 2));
        if ($staffRoles) {
            foreach ($here->query('SELECT id FROM cdb_users WHERE userlevel IN (' . implode(',', array_map('intval', $staffRoles)) . ')')->fetchAll(PDO::FETCH_COLUMN) as $i) $ids[(string) $i] = true;
        }
        try { foreach ($here->query('SELECT user_id FROM cdb_dev_access')->fetchAll(PDO::FETCH_COLUMN) as $i) $ids[(string) $i] = true; } catch (Throwable $e) { /* no console access table */ }
        try { $o = (int) (json_decode((string) $here->query("SELECT v FROM cdb_dev_state WHERE k = 'owner_uid'")->fetchColumn(), true)['uid'] ?? 0); if ($o) $ids[(string) $o] = true; } catch (Throwable $e) { /* none */ }
        unset($ids['0']);
        return $ids;
    }

    /**
     * Sign-in data kept on staging but keyed by user id (passkeys, tokens, trusted devices, reset links, own
     * permissions): once ids follow live, a row of a former staging account would belong to a live person.
     * Rows of every account that is not staff are removed. Returns rows removed.
     */
    function sl_lmPurgeAuth(PDO $here, array $staff): int
    {
        $n = 0;
        $tables = $here->query("SELECT TABLE_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND COLUMN_NAME = 'user_id'
            AND (TABLE_NAME IN ('cdb_passkeys', 'cdb_password_reset_sessions', 'cdb_api_tokens', 'cdb_api_user_tokens', 'cdb_user_permission_overrides')
              OR TABLE_NAME LIKE 'cdb\\_auth\\_%' OR TABLE_NAME LIKE 'cdb\\_user\\_module\\_%')")->fetchAll(PDO::FETCH_COLUMN);
        $keep = array_map('intval', array_keys($staff));
        $not = $keep ? ' AND user_id NOT IN (' . implode(',', $keep) . ')' : '';
        foreach ($tables as $t) {
            try { $n += (int) $here->exec('DELETE FROM ' . sl_lmQ($t) . ' WHERE user_id IS NOT NULL AND user_id <> 0' . $not); } catch (Throwable $e) { error_log('[live mirror] purge ' . $t . ': ' . $e->getMessage()); }
        }
        return $n;
    }

    /** Rows of $t on live for these keys, as [key => [col => value]]. */
    function sl_lmFetch(PDO $live, string $t, array $pk, array $cols, array $keys): array
    {
        $out = [];
        [$key] = sl_lmExprs($pk, $cols);
        $sel = implode(', ', array_map('sl_lmQ', $cols));
        foreach (array_chunk($keys, 500) as $chunk) {
            $st = $live->prepare("SELECT $key AS __k, $sel FROM " . sl_lmQ($t) . ' WHERE ' . sl_lmKeyIn($pk, $cols, count($chunk)));
            $st->execute(array_map('strval', $chunk));
            while ($r = $st->fetch(PDO::FETCH_ASSOC)) { $k = (string) $r['__k']; unset($r['__k']); $out[$k] = $r; }
        }
        return $out;
    }

    /** Multi-row INSERT (ON DUPLICATE KEY UPDATE when $upsert), batched by placeholders and bytes. */
    function sl_lmInsert(PDO $here, string $t, array $cols, array $rows, bool $upsert): int
    {
        if (!$rows) return 0;
        $ins = 'INSERT INTO ' . sl_lmQ($t) . ' (' . implode(', ', array_map('sl_lmQ', $cols)) . ') VALUES ';
        $tail = $upsert ? ' ON DUPLICATE KEY UPDATE ' . implode(', ', array_map(fn($c) => sl_lmQ($c) . ' = VALUES(' . sl_lmQ($c) . ')', $cols)) : '';
        $one = '(' . implode(',', array_fill(0, count($cols), '?')) . ')';
        $max = max(1, min(300, intdiv(30000, max(1, count($cols)))));
        $n = 0;
        $batch = [];
        $bytes = 0;
        $flush = function () use (&$batch, &$bytes, &$n, $here, $ins, $tail, $one) {
            if (!$batch) return;
            $args = [];
            foreach ($batch as $r) foreach ($r as $v) $args[] = $v;
            $here->prepare($ins . implode(',', array_fill(0, count($batch), $one)) . $tail)->execute($args);
            $n += count($batch);
            $batch = [];
            $bytes = 0;
        };
        foreach ($rows as $r) {
            $vals = [];
            foreach ($cols as $c) { $vals[] = $r[$c]; $bytes += strlen((string) $r[$c]); }
            $batch[] = $vals;
            if (count($batch) >= $max || $bytes > 2000000) $flush();
        }
        $flush();
        return $n;
    }

    /**
     * Make one staging table equal to live's. Returns ['ins', 'upd', 'del', 'kept', 'conflicts', 'samples', 'error', 'ms'].
     * One transaction; rolled back on error.
     */
    function sl_lmSyncTable(PDO $here, PDO $live, string $t, array $p, array $staff = [], array $ranks = []): array
    {
        $t0 = microtime(true);
        $r = ['ins' => 0, 'upd' => 0, 'del' => 0, 'kept' => 0, 'conflicts' => 0, 'samples' => [], 'error' => '', 'ms' => 0];
        $cols = $p['cols'];
        $pk = $p['pk'];
        $Q = sl_lmQ($t);
        try {
            if (!$pk) {
                // no primary key: copy whole when anything differs
                $fp = sl_lmExprs([$cols[0]], $cols)[1];
                $sig = fn(PDO $x) => implode('|', array_map('strval', $x->query("SELECT COUNT(*), IFNULL(SUM(CRC32($fp)), 0) FROM $Q")->fetch(PDO::FETCH_NUM)));
                if ($sig($live) === $sig($here)) { $r['ms'] = (int) ((microtime(true) - $t0) * 1000); return $r; }
                $rows = $live->query('SELECT ' . implode(', ', array_map('sl_lmQ', $cols)) . ' FROM ' . $Q)->fetchAll(PDO::FETCH_ASSOC);
                $here->beginTransaction();
                $r['del'] = (int) $here->exec('DELETE FROM ' . $Q);
                $r['ins'] = sl_lmInsert($here, $t, $cols, $rows, false);
                $here->commit();
                $r['ms'] = (int) ((microtime(true) - $t0) * 1000);
                return $r;
            }
            $L = sl_lmPrints($live, $t, $pk, $cols);
            $H = sl_lmPrints($here, $t, $pk, $cols);
            $del = [];
            foreach ($H as $k => $f) {
                if (isset($L[$k])) continue;
                if (isset($staff[$k])) { $r['kept']++; continue; }
                $del[] = $k;
            }
            $new = [];
            $chg = [];
            $staffDiff = [];
            foreach ($L as $k => $f) {
                if (!isset($H[$k])) $new[] = $k;
                elseif ($H[$k] !== $f) {
                    if (isset($staff[$k])) { $staffDiff[] = $k; continue; }
                    $chg[] = $k;
                }
            }
            unset($L, $H);
            if ($staffDiff) {
                // a staff account here: kept as it is. Only a different account under the same id on live is a clash.
                $same = [];
                if (in_array('username', $cols, true)) {
                    $lu = sl_lmFetch($live, $t, $pk, ['username'], $staffDiff);
                    $hu = sl_lmFetch($here, $t, $pk, ['username'], $staffDiff);
                    foreach ($staffDiff as $k) if (isset($lu[$k], $hu[$k]) && strcasecmp(trim((string) $lu[$k]['username']), trim((string) $hu[$k]['username'])) === 0) $same[$k] = true;
                }
                foreach ($staffDiff as $k) {
                    if (isset($same[$k])) { $r['kept']++; continue; }
                    $r['conflicts']++;
                    if (count($r['samples']) < 5) $r['samples'][] = "id $k: a staff account here, a different account on live (live's not copied)";
                }
            }
            if (!$del && !$new && !$chg) { $r['ms'] = (int) ((microtime(true) - $t0) * 1000); return $r; }
            $here->beginTransaction();
            $here->exec('SET FOREIGN_KEY_CHECKS = 0');
            foreach (array_chunk($del, 500) as $chunk) {
                $st = $here->prepare("DELETE FROM $Q WHERE " . sl_lmKeyIn($pk, $cols, count($chunk)));
                $st->execute(array_map('strval', $chunk));
                $r['del'] += $st->rowCount();
            }
            $isNew = array_flip(array_map('strval', $new));
            foreach (array_chunk(array_merge($new, $chg), 2000) as $keys) {
            $rows = sl_lmFetch($live, $t, $pk, $cols, $keys);
            if ($t === 'cdb_users' && $ranks && in_array('userlevel', $cols, true)) {
                // a live account whose role id is a staff role HERE would sign in as staff: not copied
                foreach ($rows as $k => $row) {
                    if (($ranks[(int) $row['userlevel']] ?? 0) < 2) continue;
                    unset($rows[$k]);
                    $r['conflicts']++;
                    if (count($r['samples']) < 5) $r['samples'][] = "id $k: live's role " . (int) $row['userlevel'] . ' is a staff role on staging (not copied)';
                }
            }
            $newRows = array_values(array_intersect_key($rows, $isNew));
            $chgRows = array_values(array_diff_key($rows, $isNew));
            if (!$p['uniq']) {
                // only the primary key is unique: one batched upsert for new and changed rows
                $r['ins'] += sl_lmInsert($here, $t, $cols, $newRows, true);
                $r['upd'] += sl_lmInsert($here, $t, $cols, $chgRows, true);
            } else {
                // other unique keys too: update by primary key, insert row by row on a clash, never overwrite another row
                $set = array_values(array_diff($cols, $pk));
                if ($set) {
                    $up = $here->prepare("UPDATE $Q SET " . implode(', ', array_map(fn($c) => sl_lmQ($c) . ' = ?', $set)) . ' WHERE ' . implode(' AND ', array_map(fn($c) => sl_lmQ($c) . ' = ?', $pk)));
                    foreach ($chgRows as $row) {
                        try {
                            $up->execute(array_merge(array_map(fn($c) => $row[$c], $set), array_map(fn($c) => $row[$c], $pk)));
                            $r['upd']++;
                        } catch (PDOException $e) {
                            if ((int) ($e->errorInfo[1] ?? 0) !== 1062) throw $e;
                            $r['conflicts']++;
                            if (count($r['samples']) < 5) $r['samples'][] = 'row ' . implode('/', array_map(fn($c) => $row[$c], $pk)) . ': a unique value is used by another row here';
                        }
                    }
                }
                foreach (array_chunk($newRows, max(1, min(300, intdiv(30000, max(1, count($cols)))))) as $batchRows) {
                try {
                    $r['ins'] += sl_lmInsert($here, $t, $cols, $batchRows, false);
                } catch (PDOException $e) {
                    // the failed statement inserted nothing: retry this batch row by row
                    if ((int) ($e->errorInfo[1] ?? 0) !== 1062) throw $e;
                    foreach ($batchRows as $row) {
                        try {
                            $r['ins'] += sl_lmInsert($here, $t, $cols, [$row], false);
                        } catch (PDOException $e2) {
                            if ((int) ($e2->errorInfo[1] ?? 0) !== 1062) throw $e2;
                            $r['conflicts']++;
                            if (count($r['samples']) < 5) $r['samples'][] = 'new row ' . implode('/', array_map(fn($c) => $row[$c], $pk)) . ': a unique value is used by another row here';
                        }
                    }
                }
                }
            }
            }
            $here->exec('SET FOREIGN_KEY_CHECKS = 1');
            $here->commit();
        } catch (Throwable $e) {
            if ($here->inTransaction()) $here->rollBack();
            try { $here->exec('SET FOREIGN_KEY_CHECKS = 1'); } catch (Throwable $e2) { /* connection gone */ }
            $r = ['ins' => 0, 'upd' => 0, 'del' => 0, 'kept' => $r['kept'], 'conflicts' => 0, 'samples' => [], 'error' => mb_substr(preg_replace('/\s+/', ' ', $e->getMessage()), 0, 300)];
        }
        $r['ms'] = (int) ((microtime(true) - $t0) * 1000);
        return $r;
    }

    /**
     * Switch off, with the reason shown on the page. Live customers' data stays here, so the message hold stays
     * on (lifted only by "Let messages go out" on the page, or by the move: then this copy is the live site).
     */
    function sl_lmStop(string $why, int $uid = 0, string $moved = ''): void
    {
        $s = sl_lmState();
        $s['enabled'] = false;
        if ($moved !== '') $s['moved'] = $moved;
        $s['stopped'] = $why . ' · ' . date('Y-m-d H:i');
        sl_lmSave($s);
        if ($moved !== '') sl_lmSetHold(false, $uid);
    }

    /**
     * One run. $trigger: cron | page | manual | final. Returns ['ok', 'skipped'?, 'message', 'run'?].
     * Takes the database-tools lock, so it never overlaps itself, an import, or a run from another trigger.
     */
    function sl_lmRun(string $trigger, int $uid = 0): array
    {
        sl_lmBoot();
        @set_time_limit(3000);
        @ini_set('memory_limit', '1024M');
        $s = sl_lmState();
        if (!$s['enabled'] && !in_array($trigger, ['manual', 'final'], true)) return ['ok' => true, 'skipped' => true, 'message' => 'The live mirror is off.'];
        $moved = sl_lmMovedWhy($s);
        if ($moved !== '') {
            // never write live's data over a copy that has become the live site (manual and final runs included)
            if ($s['enabled'] || empty($s['moved'])) sl_lmStop('Stopped by itself: ' . $moved . ', so it has been moved', 0, $moved);
            return ['ok' => false, 'message' => 'This copy has been moved (' . $moved . '), so the live mirror does not run here any more.'];
        }
        if ($s['enabled'] && $s['stopAt'] !== '' && strtotime($s['stopAt']) && time() >= strtotime($s['stopAt']) && $trigger !== 'final') {
            sl_lmStop('Stopped at the stop time set on the page');
            return ['ok' => true, 'skipped' => true, 'message' => 'The stop time has passed; the live mirror is off.'];
        }
        $here = sl_dbPdo();
        sl_lmEnsure($here);
        $lock = sl_lmLockName();
        $wait = in_array($trigger, ['manual', 'final'], true) ? 120 : 0;
        if ((int) $here->query('SELECT GET_LOCK(' . $here->quote($lock) . ", $wait)")->fetchColumn() !== 1) {
            if ($wait) {
                $here->prepare("INSERT INTO cdb_live_mirror_runs (trigger_by, user_id, started_at, finished_at, status, message) VALUES (?, ?, NOW(), NOW(), 'busy', ?)")
                    ->execute([$trigger, $uid ?: null, 'Another database job (an import, a restore or a mirror run) was still running after 2 minutes. Nothing was changed; try again.']);
            }
            return ['ok' => !$wait, 'skipped' => true, 'message' => 'Another database job is running; the mirror will try again next time.'];
        }
        // we hold the lock: a run still marked running died before it finished
        $here->exec("UPDATE cdb_live_mirror_runs SET status = 'failed', finished_at = NOW(), message = 'Stopped before it finished (the server ended it).' WHERE status = 'running'");
        // live customers' data is about to be here: hold their messages, whatever started this run
        if (!sl_lmHoldActive()) sl_lmSetHold(true, $uid);
        $here->prepare('INSERT INTO cdb_live_mirror_runs (trigger_by, user_id, started_at) VALUES (?, ?, NOW())')->execute([$trigger, $uid ?: null]);
        $run = (int) $here->lastInsertId();
        $sum = ['tables' => 0, 'ins' => 0, 'upd' => 0, 'del' => 0, 'kept' => 0, 'errors' => 0, 'conflicts' => 0];
        $detail = [];
        $status = 'ok';
        $msg = '';
        try {
            $live = sl_lmConnectSaved($s, $here);
            // live accepted its own values (zero dates, loose types): write them with live's rules
            $mode = (string) $live->query('SELECT @@SESSION.sql_mode')->fetchColumn();
            $mode = implode(',', array_filter(explode(',', $mode), fn($m) => !in_array(strtoupper(trim($m)), ['', 'NO_BACKSLASH_ESCAPES', 'ANSI_QUOTES', 'ANSI'], true)));
            $here->exec('SET SESSION sql_mode = ' . $here->quote($mode));
            // rows removed to follow live are not deletions anyone made: keep them out of the recycle bin (helpers/recycle_bin.php)
            $here->exec('SET @sl_rb_off = 1');
            try { $live->exec('SET SESSION MAX_EXECUTION_TIME = 600000'); } catch (Throwable $e) { /* MariaDB / older MySQL */ }
            $plan = sl_lmPlan($here, $live, $s);
            if (!empty($s['needBackup'])) {
                $b = sl_dbBackupNow('Before the live mirror');
                if (empty($b['ok'])) throw new RuntimeException('A full backup is taken before the first run, and it failed: ' . ($b['message'] ?? 'unknown error') . '. Nothing was changed.');
                // keep a copy outside the console's rotation (newest 10), so staging as it was before the mirror is never lost
                $src = (string) ($b['file'] ?? '');
                $src = $src !== '' && !is_file($src) ? sl_dbBackupDir() . '/' . basename($src) : $src;
                $kept = false;
                $s = sl_lmState();
                if (empty($s['firstBackup'])) {
                    $keep = sl_dbBackupDir() . '/before_live_mirror_' . date('Y-m-d_His') . '.sql';
                    $kept = $src !== '' && is_file($src) && (@link($src, $keep) || @copy($src, $keep));
                    if ($kept) { @chmod($keep, 0600); $s['firstBackup'] = ['file' => basename($keep), 'at' => date('Y-m-d H:i:s')]; }
                }
                $s['needBackup'] = false;
                sl_lmSave($s);
                $detail['_backup'] = ['file' => basename($src)] + ($kept ? ['kept' => basename($keep)] : []);
            }
            $users = isset($plan['cdb_users']) && $plan['cdb_users']['action'] === 'mirror';
            $staff = $users ? sl_lmStaffIds($here, $s) : [];
            $ranks = $users ? sl_lmRoleRanks($here) : [];
            foreach ($plan as $t => $p) {
                if ($p['action'] !== 'mirror') continue;
                $r = sl_lmSyncTable($here, $live, $t, $p, $t === 'cdb_users' ? $staff : [], $t === 'cdb_users' ? $ranks : []);
                if ($t === 'cdb_users' && $r['error'] === '') {
                    $gone = sl_lmPurgeAuth($here, $staff);
                    if ($gone) $detail['_auth'] = ['removed' => $gone];
                }
                $sum['tables']++;
                $sum['ins'] += $r['ins']; $sum['upd'] += $r['upd']; $sum['del'] += $r['del']; $sum['kept'] += $r['kept']; $sum['conflicts'] += $r['conflicts'];
                if ($r['error'] !== '') $sum['errors']++;
                if ($r['ins'] || $r['upd'] || $r['del'] || $r['error'] !== '' || $r['conflicts'] || $r['kept']) $detail[$t] = $r;
            }
            sl_lmPlanPut($plan);
            $status = $sum['errors'] ? 'partial' : 'ok';
            $msg = number_format($sum['tables']) . ' tables compared: ' . number_format($sum['ins']) . ' added, ' . number_format($sum['upd']) . ' updated, '
                . number_format($sum['del']) . ' removed' . ($sum['errors'] ? ', ' . $sum['errors'] . ' table' . ($sum['errors'] === 1 ? '' : 's') . ' failed (rolled back)' : '')
                . ($sum['conflicts'] ? ', ' . number_format($sum['conflicts']) . ' rows not copied (clash)' : '') . '.';
        } catch (Throwable $e) {
            $status = 'failed';
            $msg = mb_substr(preg_replace('/\s+/', ' ', $e->getMessage()), 0, 480);
        }
        try { $here->exec('SET FOREIGN_KEY_CHECKS = 1, @sl_rb_off = 1'); } catch (Throwable $e) { /* best effort */ }
        $here->prepare('UPDATE cdb_live_mirror_runs SET finished_at = NOW(), status = ?, tables_n = ?, inserted = ?, updated = ?, deleted = ?, kept = ?, errors = ?, message = ?, detail = ? WHERE id = ?')
            ->execute([$status, $sum['tables'], $sum['ins'], $sum['upd'], $sum['del'], $sum['kept'], $sum['errors'] + ($status === 'failed' ? 1 : 0), mb_substr($msg, 0, 500), json_encode($detail, JSON_INVALID_UTF8_SUBSTITUTE), $run]);
        try { $here->exec('DELETE FROM cdb_live_mirror_runs WHERE id <= ' . ($run - 300)); } catch (Throwable $e) { /* best effort */ }
        try { $here->exec('SET @sl_rb_off = 0'); } catch (Throwable $e) { /* best effort */ }
        $s = sl_lmState();
        $s['last'] = ['run' => $run, 'at' => date('Y-m-d H:i:s'), 'status' => $status, 'message' => $msg];
        sl_lmSave($s);
        $here->query('SELECT RELEASE_LOCK(' . $here->quote($lock) . ')');
        if ($trigger === 'final' && $status === 'ok') sl_lmStop('Final sync done, switched off', $uid);
        elseif ($trigger === 'final') $msg .= ' The final sync did not finish cleanly, so the mirror stays as it was: fix what failed and run the final sync again.';
        return ['ok' => $status !== 'failed', 'message' => $msg, 'run' => $run, 'status' => $status];
    }

    /** Fallback without cron: after a staff page, at most every 15 minutes, only when cron has not run it lately. */
    function sl_lmTick(): void
    {
        try {
            $s = sl_lmState();
            // a staff page at another address after the move: stop for good and lift the hold (this is the live site now)
            if (($s['enabled'] || sl_lmHoldActive()) && empty($s['moved']) && ($why = sl_lmMovedWhy($s)) !== '') {
                sl_lmStop('Stopped by itself: ' . $why . ', so it has been moved', 0, $why);
                return;
            }
            if (!$s['enabled']) return;
            $last = strtotime((string) ($s['last']['at'] ?? '')) ?: 0;
            if (time() - $last < SL_LM_EVERY + 60) return;
            $f = rtrim(sys_get_temp_dir(), '/') . '/swiftlane_live_mirror_' . substr(md5(CDP_ROOT), 0, 8) . '.tick';
            $t = @filemtime($f);
            if ($t && time() - $t < SL_LM_EVERY) return;
            @touch($f);
            register_shutdown_function(function () {
                if (function_exists('fastcgi_finish_request')) @fastcgi_finish_request();
                ignore_user_abort(true);
                try { sl_lmRun('page'); } catch (Throwable $e) { error_log('[live mirror] ' . $e->getMessage()); }
            });
        } catch (Throwable $e) {
            error_log('[live mirror tick] ' . $e->getMessage());
        }
    }

    /** Page data (dev_mirror.php). */
    function sl_lmPageData(): array
    {
        $s = sl_lmState();
        $pdo = sl_dbPdo();
        sl_lmEnsure($pdo);
        $runs = $pdo->query('SELECT r.*, TRIM(CONCAT(COALESCE(u.fname, \'\'), \' \', COALESCE(u.lname, \'\'))) AS who FROM cdb_live_mirror_runs r LEFT JOIN cdb_users u ON u.id = r.user_id ORDER BY r.id DESC LIMIT 25')->fetchAll(PDO::FETCH_ASSOC);
        foreach ($runs as &$r) $r['detail'] = json_decode((string) $r['detail'], true) ?: [];
        unset($r);
        $cron = null;
        try { $cron = $pdo->query("SELECT started_at, status FROM cdb_cron_runs WHERE job = 'live_mirror' ORDER BY id DESC LIMIT 1")->fetch(PDO::FETCH_ASSOC) ?: null; } catch (Throwable $e) { /* no ledger */ }
        $pg = sl_lmPlanGet();
        $plan = $pg['tables'];
        $counts = array_count_values(array_column($plan, 'action'));
        return [
            'state' => array_diff_key($s, ['pass' => 1]) + ['hasPass' => $s['pass'] !== ''],
            'hold' => sl_lmHoldActive(),
            'appUrl' => sl_lmAppUrl(),
            'runs' => $runs,
            'running' => (bool) array_filter($runs, fn($r) => $r['status'] === 'running' && strtotime($r['started_at']) > time() - 3600),
            'cron' => $cron,
            'cronLine' => '*/15 * * * * php ' . CDP_ROOT . '/cron/live_mirror.php >/dev/null 2>&1',
            'plan' => $plan,
            'planAt' => $pg['at'],
            'counts' => $counts,
            'canSeal' => function_exists('sodium_crypto_secretbox') && sl_ghEncrypt('x') !== null,
            'dbName' => CDP_DB_NAME,
        ];
    }
}
