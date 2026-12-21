<?php
/**
 * Postal (courier) tracking numbers from the main database into this one, matched by Swift tracking number
 * AND shipment date.
 *
 * Why: main and this copy have both created shipments since the copy was made, so one order_id can be a
 * different shipment on each side, and because Swift numbers come from a counter (or are random) a number
 * handed out after the copy can also name a different shipment on each side. A shipment here is matched
 * with main's only when:
 *   - the Swift number is the same (order_prefix + order_no, spaces removed, upper case),
 *   - exactly one shipment here and exactly one shipment on main have that number, and
 *   - both have the same order date (same number, different date = a different shipment: reported, never applied).
 *
 * Sources (all end up as rows in cdb_postal_sync_rows, so nothing needs rights on a second database):
 *   - a direct, read-only connection to main's database (credentials used for that read only, never stored)
 *   - main's .sql / .sql.gz dump (only cdb_add_order and cdb_package_tracking_number are read; every INSERT
 *     is checked by sl_dbStrictInsert() before it is loaded into a work table)
 *   - a CSV of the export query (sl_psExportQuery()) run on main in phpMyAdmin
 * Each row: main's order_id, swift, order date, kind (postal = cdb_package_tracking_number, purchase =
 * cdb_add_order.tracking_purchase, legacy = cdb_add_order.tracking_num), value, eta.
 *
 * What applying does (preview first, same rules):
 *   - adds every postal number main has for a matched shipment that this shipment does not have yet (compared
 *     without case, spaces or control characters); legacy numbers too when this database has no tracking_num
 *     column, so the app still shows them
 *   - fills tracking_purchase / tracking_num here only where they are blank
 *   - values longer than the column here are skipped and counted, never cut
 * Nothing filled in here is overwritten or deleted. Every change is written to cdb_postal_sync_log, so a
 * run can be undone (only values that are still exactly what the run put there are taken back).
 * Reading, applying and undoing hold one lock (sl_psLock), so the work tables are never shared.
 */

if (!function_exists('sl_psEnsure')) {

    if (!defined('SL_PS_COLL')) define('SL_PS_COLL', 'utf8mb4_general_ci');

    /** A column of another table, compared with this tool's utf8mb4 columns whatever its own character set. */
    function sl_psU(string $expr): string
    {
        return "CONVERT($expr USING utf8mb4) COLLATE " . SL_PS_COLL;
    }

    /** SQL for the Swift key of a shipment: prefix + number, spaces removed, upper case. */
    function sl_psKeySql(string $prefix, string $no): string
    {
        return 'UPPER(REPLACE(TRIM(' . sl_psU("CONCAT(COALESCE($prefix, ''), COALESCE($no, ''))") . "), ' ', ''))";
    }

    /** SQL: the shipment has a Swift number that fits the 160-character key columns (a longer one is not real). */
    function sl_psKeyOkSql(string $prefix, string $no): string
    {
        return "COALESCE(TRIM($no), '') <> '' AND CHAR_LENGTH(CONCAT(COALESCE($prefix, ''), COALESCE($no, ''))) <= 160";
    }

    /** The same key in PHP (sl_psKeySql). */
    function sl_psKey(string $swift): string
    {
        return strtoupper(str_replace(' ', '', trim($swift)));
    }

    /** SQL for the compare key of a tracking value: upper case, without spaces, tabs or line breaks (sl_psNkey). */
    function sl_psNkeySql(string $expr): string
    {
        return 'UPPER(REPLACE(REPLACE(REPLACE(REPLACE(' . sl_psU($expr) . ", ' ', ''), CHAR(9), ''), CHAR(13), ''), CHAR(10), ''))";
    }

    function sl_psNkey(string $v): string
    {
        return strtoupper(str_replace([' ', "\t", "\r", "\n"], '', $v));
    }

    /** SQL for a shipment's order date here (NULL for empty / zero dates), comparable with sl_psDate(). */
    function sl_psDateSql(string $expr): string
    {
        return "IF(YEAR($expr) > 1900, DATE($expr), NULL)";
    }

    /** A tracking value worth keeping ('' for blank or '0'); other control characters become spaces. */
    function sl_psClean($v): string
    {
        $v = trim(str_replace(["\t", "\r", "\n"], ' ', (string) $v));
        $v = trim(preg_replace('/[\x00-\x1F\x7F]/', '', $v));
        return ($v === '' || $v === '0') ? '' : mb_substr($v, 0, 1000);
    }

    /** A real calendar date (Y-m-d, also from a datetime) or null. */
    function sl_psDate($v): ?string
    {
        $v = trim((string) $v);
        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $v, $m)) return null;
        return checkdate((int) $m[2], (int) $m[3], (int) $m[1]) && (int) $m[1] > 1900 ? "$m[1]-$m[2]-$m[3]" : null;
    }

    /** [column => nullable] of a table in the connected database. */
    function sl_psColumns(PDO $pdo, string $table): array
    {
        $st = $pdo->prepare('SELECT COLUMN_NAME, IS_NULLABLE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? ORDER BY ORDINAL_POSITION');
        $st->execute([$table]);
        $out = [];
        foreach ($st->fetchAll(PDO::FETCH_NUM) as [$c, $n]) $out[$c] = $n === 'YES';
        return $out;
    }

    /** Longest text a column takes (characters), or 0 when it is not a text column / unknown. */
    function sl_psMaxLen(PDO $pdo, string $table, string $col): int
    {
        $st = $pdo->prepare('SELECT CHARACTER_MAXIMUM_LENGTH FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?');
        $st->execute([$table, $col]);
        return (int) min(65535, (int) $st->fetchColumn());
    }

    /** The tool's own tables (idempotent DDL: call before any transaction). */
    function sl_psEnsure(PDO $pdo): void
    {
        static $done = false;
        if ($done) return;
        $tail = ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=' . SL_PS_COLL;
        $pdo->exec("CREATE TABLE IF NOT EXISTS cdb_postal_sync_runs (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            source VARCHAR(16) NOT NULL,
            source_label VARCHAR(190) NOT NULL DEFAULT '',
            status VARCHAR(12) NOT NULL DEFAULT 'loading',
            rows_n INT NOT NULL DEFAULT 0,
            report MEDIUMTEXT NULL,
            created_at DATETIME NOT NULL,
            applied_at DATETIME NULL,
            undone_at DATETIME NULL,
            KEY idx_user_status (user_id, status)
        )$tail");
        // staged rows only (removed once a run is applied, discarded or expired): an older layout is rebuilt
        $rc = sl_psColumns($pdo, 'cdb_postal_sync_rows');
        if ($rc && !isset($rc['mid'], $rc['odate'], $rc['nkey'])) $pdo->exec('DROP TABLE cdb_postal_sync_rows');
        $pdo->exec("CREATE TABLE IF NOT EXISTS cdb_postal_sync_rows (
            run_id INT UNSIGNED NOT NULL,
            mid BIGINT NULL,
            swift VARCHAR(160) NOT NULL,
            odate DATE NULL,
            kind VARCHAR(10) NOT NULL,
            value VARCHAR(1000) NOT NULL,
            nkey VARCHAR(1000) NOT NULL,
            eta DATE NULL,
            KEY idx_run_swift (run_id, swift)
        )$tail");
        $pdo->exec("CREATE TABLE IF NOT EXISTS cdb_postal_sync_log (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            run_id INT UNSIGNED NOT NULL,
            order_id BIGINT NOT NULL,
            kind VARCHAR(20) NOT NULL,
            value VARCHAR(1000) NOT NULL,
            ptn_id BIGINT NULL,
            KEY idx_run (run_id)
        )$tail");
        $done = true;
    }

    /** One postal sync at a time (reading, applying, undoing): the work tables are never shared. */
    function sl_psLock(PDO $pdo, int $wait = 5): bool
    {
        return (bool) $pdo->query("SELECT GET_LOCK('swiftlane_postal_sync', " . (int) $wait . ')')->fetchColumn();
    }

    function sl_psUnlock(PDO $pdo): void
    {
        try { $pdo->query("SELECT RELEASE_LOCK('swiftlane_postal_sync')"); } catch (Throwable $e) { /* connection gone: released anyway */ }
    }

    /** Staged rows of finished or abandoned runs are removed (the log of applied runs stays). */
    function sl_psTidy(PDO $pdo): void
    {
        $pdo->exec("UPDATE cdb_postal_sync_runs SET status = 'expired' WHERE status IN ('loading', 'staged') AND created_at < NOW() - INTERVAL 2 DAY");
        $pdo->exec("DELETE r FROM cdb_postal_sync_rows r JOIN cdb_postal_sync_runs u ON u.id = r.run_id WHERE u.status NOT IN ('loading', 'staged')");
    }

    /** New run for this user; their earlier staged run is discarded. Call while holding sl_psLock(). */
    function sl_psBegin(PDO $pdo, int $uid, string $source, string $label): int
    {
        sl_psEnsure($pdo);
        $pdo->prepare("UPDATE cdb_postal_sync_runs SET status = 'discarded' WHERE user_id = ? AND status IN ('loading', 'staged')")->execute([$uid]);
        sl_psTidy($pdo);
        sl_psDropLeftovers($pdo);
        $pdo->prepare("INSERT INTO cdb_postal_sync_runs (user_id, source, source_label, status, created_at) VALUES (?, ?, ?, 'loading', NOW())")
            ->execute([$uid, $source, mb_substr($label, 0, 190)]);
        return (int) $pdo->lastInsertId();
    }

    /** Add [swift, kind, value, eta, main order_id, order date] rows to a run (cleaned; blank ones skipped). Returns how many were kept. */
    function sl_psAddRows(PDO $pdo, int $run, array $rows): int
    {
        $vals = [];
        foreach ($rows as $r) {
            $swift = sl_psKey((string) ($r[0] ?? ''));
            $kind = strtolower(trim((string) ($r[1] ?? '')));
            $value = sl_psClean($r[2] ?? '');
            if ($swift === '' || $value === '' || !in_array($kind, ['postal', 'purchase', 'legacy'], true) || strlen($swift) > 160) continue;
            $mid = isset($r[4]) && is_numeric($r[4]) ? (int) $r[4] : null;
            $vals[] = [$mid, $swift, sl_psDate($r[5] ?? null), $kind, $value, sl_psNkey($value), sl_psDate($r[3] ?? null)];
        }
        foreach (array_chunk($vals, 500) as $chunk) {
            $sql = 'INSERT INTO cdb_postal_sync_rows (run_id, mid, swift, odate, kind, value, nkey, eta) VALUES ' . implode(', ', array_fill(0, count($chunk), '(?, ?, ?, ?, ?, ?, ?, ?)'));
            $args = [];
            foreach ($chunk as $v) array_push($args, $run, ...$v);
            $pdo->prepare($sql)->execute($args);
        }
        return count($vals);
    }

    /* ------------------------------------------------------------------ work tables */

    /**
     * Work table: TEMPORARY when the account may, otherwise a plain table. Either way it is dropped by
     * sl_psDropWork(), at the end of the request (also after a timeout), and by sl_psDropLeftovers().
     * Call outside transactions (a plain CREATE TABLE commits).
     */
    function sl_psWorkTable(PDO $pdo, string $name, string $body, array &$made): string
    {
        $pdo->exec("DROP TEMPORARY TABLE IF EXISTS `$name`");
        $pdo->exec("DROP TABLE IF EXISTS `$name`");
        $ddl = "CREATE TABLE `$name` ($body) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=" . SL_PS_COLL;
        try {
            $pdo->exec(str_replace('CREATE TABLE', 'CREATE TEMPORARY TABLE', $ddl));
            $made[$name] = true;
        } catch (Throwable $e) {
            $pdo->exec($ddl);
            $made[$name] = false;
        }
        sl_psShutdownDrop($pdo, $name, $made[$name]);
        return $name;
    }

    /** Remember a work table so it is dropped even when the request is stopped (time limit, fatal error). */
    function sl_psShutdownDrop(PDO $pdo, ?string $name = null, bool $tmp = true, bool $forget = false): void
    {
        static $open = [];
        static $hooked = false;
        if ($name !== null) {
            if ($forget) unset($open[$name]); else $open[$name] = $tmp;
        }
        if (!$hooked) {
            $hooked = true;
            register_shutdown_function(function () use ($pdo, &$open) {
                foreach ($open as $n => $t) {
                    try { $pdo->exec(($t ? 'DROP TEMPORARY TABLE IF EXISTS `' : 'DROP TABLE IF EXISTS `') . $n . '`'); } catch (Throwable $e) { /* best effort */ }
                }
            });
        }
    }

    function sl_psDropWork(PDO $pdo, array $made): void
    {
        foreach ($made as $name => $tmp) {
            try { $pdo->exec(($tmp ? 'DROP TEMPORARY TABLE IF EXISTS `' : 'DROP TABLE IF EXISTS `') . $name . '`'); } catch (Throwable $e) { /* best effort */ }
            sl_psShutdownDrop($pdo, $name, $tmp, true);
        }
    }

    /** Plain work tables a stopped server process left behind (only while holding sl_psLock). */
    function sl_psDropLeftovers(PDO $pdo): void
    {
        foreach ($pdo->query("SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME LIKE '\\_ps\\_%'")->fetchAll(PDO::FETCH_COLUMN) as $t) {
            if (preg_match('/^_ps_(here|one|dup|mdup|match|add|fill|src_order|src_ptn|src_map)$/', (string) $t)) $pdo->exec("DROP TABLE IF EXISTS `$t`");
        }
    }

    /* ------------------------------------------------------------------ sources */

    /** The query to run on main (phpMyAdmin > SQL, then Export > CSV). Columns: order_id, swift, order_date, kind, value, eta. */
    function sl_psExportQuery(bool $legacy = true, bool $eta = true): string
    {
        $u = fn($e) => "CONVERT($e USING utf8mb4) COLLATE utf8mb4_general_ci";
        $q = "SELECT a.order_id, " . $u("CONCAT(COALESCE(a.order_prefix, ''), COALESCE(a.order_no, ''))") . " AS swift, DATE(a.order_date) AS order_date, 'postal' AS kind,\n"
            . '  ' . $u('TRIM(p.tracking_number)') . ' AS value, ' . ($eta ? 'p.estimated_eta' : 'NULL') . " AS eta\n"
            . "FROM cdb_package_tracking_number p JOIN cdb_add_order a ON a.order_id = p.order_id\n"
            . "WHERE COALESCE(TRIM(p.tracking_number), '') NOT IN ('', '0') AND " . sl_psKeyOkSql('a.order_prefix', 'a.order_no') . "\n"
            . "UNION ALL\n"
            . "SELECT order_id, " . $u("CONCAT(COALESCE(order_prefix, ''), COALESCE(order_no, ''))") . ", DATE(order_date), 'purchase', " . $u('TRIM(tracking_purchase)') . ", NULL\n"
            . "FROM cdb_add_order WHERE COALESCE(TRIM(tracking_purchase), '') NOT IN ('', '0') AND " . sl_psKeyOkSql('order_prefix', 'order_no');
        if ($legacy) {
            $q .= "\nUNION ALL\nSELECT order_id, " . $u("CONCAT(COALESCE(order_prefix, ''), COALESCE(order_no, ''))") . ", DATE(order_date), 'legacy', " . $u('TRIM(tracking_num)') . ", NULL\n"
                . "FROM cdb_add_order WHERE COALESCE(TRIM(tracking_num), '') NOT IN ('', '0') AND " . sl_psKeyOkSql('order_prefix', 'order_no');
        }
        return $q . ';';
    }

    /**
     * Read main directly. $c: host, port, database, username, password. Read-only session, chunked reads.
     * Returns rows kept. Throws RuntimeException with a message safe to show (never the password).
     */
    function sl_psReadMainDb(PDO $here, int $run, array $c): int
    {
        $host = trim((string) ($c['host'] ?? ''));
        $port = (int) ($c['port'] ?? 3306);
        $db = trim((string) ($c['database'] ?? ''));
        $user = trim((string) ($c['username'] ?? ''));
        if (!preg_match('/^[A-Za-z0-9.\-]{1,253}$/', $host)) throw new RuntimeException('Enter the database host (for example localhost).');
        if ($port < 1 || $port > 65535) throw new RuntimeException('The port must be a number between 1 and 65535.');
        if (!preg_match('/^[A-Za-z0-9_$\-]{1,64}$/', $db)) throw new RuntimeException('Enter main\'s database name.');
        if (!preg_match('/^[A-Za-z0-9_.@\-]{1,80}$/', $user)) throw new RuntimeException('Enter main\'s database user name.');
        try {
            $main = new PDO("mysql:host=$host;port=$port;dbname=$db;charset=utf8mb4", $user, (string) ($c['password'] ?? ''), [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 10, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_NUM,
            ]);
        } catch (Throwable $e) {
            $code = $e instanceof PDOException ? (string) ($e->errorInfo[1] ?? $e->getCode()) : '';
            $why = ['1045' => 'user name or password not accepted', '1044' => 'this user may not open that database', '1049' => 'no database with that name',
                '2002' => 'cannot reach that host', '2005' => 'unknown host', '2006' => 'the server closed the connection'][$code] ?? 'connection refused';
            throw new RuntimeException('Could not connect to main\'s database: ' . $why . '.');
        }
        try { $main->exec('SET SESSION TRANSACTION READ ONLY'); } catch (Throwable $e) { /* older servers: the tool only SELECTs anyway */ }
        try { $main->exec('SET SESSION MAX_EXECUTION_TIME = 120000'); } catch (Throwable $e) { /* MariaDB / older MySQL */ }
        $id = fn(PDO $p) => implode('|', array_map('strval', $p->query('SELECT @@hostname, @@port, DATABASE()')->fetch(PDO::FETCH_NUM)));
        if ($id($main) === $id($here)) throw new RuntimeException('That is this database, not main. Enter main\'s database details.');
        $oc = sl_psColumns($main, 'cdb_add_order');
        $pc = sl_psColumns($main, 'cdb_package_tracking_number');
        if (!isset($oc['order_id'], $oc['order_no'])) throw new RuntimeException('Main\'s database has no shipments table (cdb_add_order).');
        $pre = isset($oc['order_prefix']) ? 'a.order_prefix' : "''";
        $odate = isset($oc['order_date']) ? 'a.order_date' : 'NULL';
        $kept = 0;
        if (isset($pc['order_id'], $pc['tracking_number'])) {
            $eta = isset($pc['estimated_eta']) ? 'p.estimated_eta' : 'NULL';
            $byId = isset($pc['id']);
            $last = 0;
            $off = 0;
            while (true) {
                $sql = "SELECT " . ($byId ? 'p.id' : '0') . ", $pre, a.order_no, p.tracking_number, $eta, a.order_id, $odate FROM cdb_package_tracking_number p JOIN cdb_add_order a ON a.order_id = p.order_id
                    WHERE COALESCE(TRIM(p.tracking_number), '') NOT IN ('', '0')" . ($byId ? ' AND p.id > ' . (int) $last . ' ORDER BY p.id LIMIT 5000' : ' ORDER BY p.order_id, p.tracking_number LIMIT 5000 OFFSET ' . (int) $off);
                $rows = $main->query($sql)->fetchAll();
                if (!$rows) break;
                $kept += sl_psAddRows($here, $run, array_map(fn($r) => [(string) $r[1] . (string) $r[2], 'postal', $r[3], $r[4], $r[5], $r[6]], $rows));
                $last = (int) end($rows)[0];
                $off += count($rows);
                if (count($rows) < 5000) break;
            }
        }
        $names = array_values(array_filter(['tracking_purchase', 'tracking_num'], fn($k) => isset($oc[$k])));
        $kinds = ['tracking_purchase' => 'purchase', 'tracking_num' => 'legacy'];
        if ($names) {
            $any = implode(' OR ', array_map(fn($f) => "COALESCE(TRIM(a.$f), '') NOT IN ('', '0')", $names));
            $last = 0;
            while (true) {
                $rows = $main->query("SELECT a.order_id, $pre, a.order_no, $odate, " . implode(', ', array_map(fn($f) => "a.$f", $names)) . " FROM cdb_add_order a WHERE a.order_id > " . (int) $last . " AND ($any) ORDER BY a.order_id LIMIT 5000")->fetchAll();
                if (!$rows) break;
                $out = [];
                foreach ($rows as $r) {
                    foreach ($names as $i => $f) $out[] = [(string) $r[1] . (string) $r[2], $kinds[$f], $r[4 + $i], null, $r[0], $r[3]];
                }
                $kept += sl_psAddRows($here, $run, $out);
                $last = (int) end($rows)[0];
                if (count($rows) < 5000) break;
            }
        }
        return $kept;
    }

    /** Read a CSV made with sl_psExportQuery() (header row expected; comma, semicolon or tab). */
    function sl_psReadCsv(PDO $here, int $run, string $path): int
    {
        $fh = fopen($path, 'rb');
        if (!$fh) throw new RuntimeException('Cannot read the uploaded file.');
        $first = preg_replace('/^\xEF\xBB\xBF/', '', (string) fgets($fh, 65536));
        $counts = [',' => substr_count($first, ','), ';' => substr_count($first, ';'), "\t" => substr_count($first, "\t")];
        arsort($counts);
        $sep = (string) array_key_first($counts);
        rewind($fh);
        if (fread($fh, 3) !== "\xEF\xBB\xBF") rewind($fh);
        $cols = ['order_id', 'swift', 'order_date', 'kind', 'value', 'eta'];
        $map = array_flip($cols); // no header: the export query's column order
        $kept = 0;
        $buf = [];
        $line = 0;
        try {
            while (($r = fgetcsv($fh, 0, $sep, '"', '\\')) !== false) {
                $line++;
                if ($r === [null]) continue;
                if ($line === 1) {
                    $low = array_map(fn($x) => strtolower(trim((string) $x, " \t\"'`")), $r);
                    if (in_array('swift', $low, true)) {
                        $map = [];
                        foreach ($cols as $c) $map[$c] = array_search($c, $low, true);
                        if ($map['value'] === false || $map['kind'] === false || $map['order_date'] === false) {
                            throw new RuntimeException('This CSV is from an older export: it needs the columns order_id, swift, order_date, kind, value (eta optional). Run the query shown here on main again and export that.');
                        }
                        continue;
                    }
                    if (count($r) < 5) throw new RuntimeException('The CSV needs the columns order_id, swift, order_date, kind, value, eta: run the query shown here on main and tick "Put columns names in the first row" when exporting.');
                }
                $g = fn($k) => $map[$k] === false ? null : ($r[$map[$k]] ?? null);
                $buf[] = [(string) $g('swift'), (string) $g('kind'), (string) $g('value'), $g('eta'), $g('order_id'), $g('order_date')];
                if (count($buf) >= 2000) { $kept += sl_psAddRows($here, $run, $buf); $buf = []; }
            }
            if ($buf) $kept += sl_psAddRows($here, $run, $buf);
        } finally {
            fclose($fh);
        }
        return $kept;
    }

    /**
     * Read main's .sql / .sql.gz dump: only cdb_add_order and cdb_package_tracking_number. Each of their INSERTs
     * must pass sl_dbStrictInsert() (plain values only) and is loaded into a work table; nothing else runs.
     * INSERTs without a column list need the table's CREATE TABLE in the same file (columns are never guessed).
     */
    function sl_psReadDump(PDO $here, int $run, string $path, bool $gz): int
    {
        if (!function_exists('sl_dbStrictInsert')) require_once CDP_ROOT . '/helpers/dev_github.php';
        require_once CDP_ROOT . '/helpers/database_import.php';
        $want = ['cdb_add_order' => '_ps_src_order', 'cdb_package_tracking_number' => '_ps_src_ptn'];
        $made = [];
        $defs = [];
        $cols = [];
        $q = fn($c) => '`' . str_replace('`', '', $c) . '`';
        try {
            cdp_import_statements(($gz ? 'compress.zlib://' : '') . $path, function ($sql) use ($here, $want, &$made, &$defs, &$cols, $q) {
                if (preg_match('/^CREATE\s+TABLE\s+(?:IF\s+NOT\s+EXISTS\s+)?`?([A-Za-z0-9_]+)`?/i', $sql, $m)) {
                    if (isset($want[$m[1]])) $defs[$m[1]] = array_keys(cdp_import_column_defs($sql));
                    return;
                }
                if (!preg_match('/^INSERT\s+(?:IGNORE\s+)?INTO\s+`?([A-Za-z0-9_]+)`?/i', $sql, $m) || !isset($want[$m[1]])) return;
                $t = $m[1];
                $sql = preg_replace('/^INSERT\s+IGNORE\s+INTO/i', 'INSERT INTO', $sql, 1);
                [, $explicit] = sl_dbStrictInsert($sql);
                $c = $explicit ?: ($defs[$t] ?? null);
                if (!$c) throw new RuntimeException("The file has INSERTs into $t without column names and without that table's CREATE TABLE. Export with the table structure, or with complete INSERTs (column names).");
                if (array_filter($c, fn($x) => !preg_match('/^[A-Za-z0-9_]{1,64}$/', $x))) throw new RuntimeException("Cannot tell the columns of $t in this file.");
                if (!isset($cols[$t])) {
                    sl_psWorkTable($here, $want[$t], implode(', ', array_map(fn($x) => $q($x) . ' LONGTEXT NULL', $c)), $made);
                    $cols[$t] = $c;
                } elseif ($c !== $cols[$t]) {
                    throw new RuntimeException("The INSERTs of $t in this file do not all have the same columns.");
                }
                $here->exec(preg_replace('/^INSERT\s+INTO\s+`?[A-Za-z0-9_]+`?\s*(?:\([^)]*\))?\s*VALUES/i',
                    'INSERT INTO ' . $q($want[$t]) . ' (' . implode(', ', array_map($q, $c)) . ') VALUES', $sql, 1));
            });
            $oc = array_flip($cols['cdb_add_order'] ?? []);
            if (!isset($oc['order_id'], $oc['order_no'])) throw new RuntimeException('The file has no shipment rows (INSERT INTO cdb_add_order).');
            $pre = isset($oc['order_prefix']) ? 'o.order_prefix' : "''";
            $odate = isset($oc['order_date']) ? 'o.order_date' : 'NULL';
            $kept = 0;
            $pc = array_flip($cols['cdb_package_tracking_number'] ?? []);
            if (isset($pc['order_id'], $pc['tracking_number'])) {
                // an indexed id -> shipment map first: the LONGTEXT work tables have no index to join on
                sl_psWorkTable($here, '_ps_src_map', 'oid VARCHAR(40) NOT NULL PRIMARY KEY, pre LONGTEXT NULL, no LONGTEXT NULL, odate VARCHAR(40) NULL', $made);
                $here->exec("INSERT IGNORE INTO _ps_src_map (oid, pre, no, odate) SELECT LEFT(TRIM(o.order_id), 40), $pre, o.order_no, LEFT($odate, 40) FROM _ps_src_order o");
                $st = $here->query("SELECT m.pre, m.no, p.tracking_number, " . (isset($pc['estimated_eta']) ? 'p.estimated_eta' : 'NULL') . ", m.oid, m.odate
                    FROM _ps_src_ptn p JOIN _ps_src_map m ON m.oid = LEFT(TRIM(p.order_id), 40) WHERE COALESCE(TRIM(p.tracking_number), '') NOT IN ('', '0')");
                $buf = [];
                while ($r = $st->fetch(PDO::FETCH_NUM)) {
                    $buf[] = [(string) $r[0] . (string) $r[1], 'postal', $r[2], $r[3], $r[4], $r[5]];
                    if (count($buf) >= 2000) { $kept += sl_psAddRows($here, $run, $buf); $buf = []; }
                }
                if ($buf) $kept += sl_psAddRows($here, $run, $buf);
            }
            foreach (['tracking_purchase' => 'purchase', 'tracking_num' => 'legacy'] as $f => $kind) {
                if (!isset($oc[$f])) continue;
                $st = $here->query("SELECT $pre, o.order_no, o.$f, o.order_id, $odate FROM _ps_src_order o WHERE COALESCE(TRIM(o.$f), '') NOT IN ('', '0')");
                $buf = [];
                while ($r = $st->fetch(PDO::FETCH_NUM)) {
                    $buf[] = [(string) $r[0] . (string) $r[1], $kind, $r[2], null, $r[3], $r[4]];
                    if (count($buf) >= 2000) { $kept += sl_psAddRows($here, $run, $buf); $buf = []; }
                }
                if ($buf) $kept += sl_psAddRows($here, $run, $buf);
            }
            return $kept;
        } finally {
            sl_psDropWork($here, $made);
        }
    }

    /* ------------------------------------------------------------------ compare / apply / undo */

    /**
     * Compare a staged run with this database; with $apply, write the changes in one transaction and log them.
     * Returns the report (counts and examples). Call while holding sl_psLock().
     */
    function sl_psRun(PDO $pdo, int $run, bool $apply = false, int $uid = 0): array
    {
        sl_psEnsure($pdo);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $oc = sl_psColumns($pdo, 'cdb_add_order');
        $pc = sl_psColumns($pdo, 'cdb_package_tracking_number');
        if (!isset($oc['order_id'], $oc['order_no'])) throw new RuntimeException('This database has no cdb_add_order table.');
        if (!isset($pc['order_id'], $pc['tracking_number'])) throw new RuntimeException('This database has no cdb_package_tracking_number table.');
        $hasPurchase = isset($oc['tracking_purchase']);
        $hasLegacy = isset($oc['tracking_num']);
        $pre = isset($oc['order_prefix']) ? 'a.order_prefix' : 'NULL';
        $odate = isset($oc['order_date']) ? sl_psDateSql('a.order_date') : 'NULL';
        $lenPtn = sl_psMaxLen($pdo, 'cdb_package_tracking_number', 'tracking_number') ?: 120;
        $lenFill = ['tracking_purchase' => $hasPurchase ? (sl_psMaxLen($pdo, 'cdb_add_order', 'tracking_purchase') ?: 300) : 0,
            'tracking_num' => $hasLegacy ? (sl_psMaxLen($pdo, 'cdb_add_order', 'tracking_num') ?: 100) : 0];
        $blank = fn($e) => "COALESCE(TRIM($e), '') IN ('', '0')";
        $made = [];
        $r = ['legacyMode' => $hasLegacy ? 'column' : 'postal'];
        $one = function (string $sql, array $a = []) use ($pdo) { $st = $pdo->prepare($sql); $st->execute($a); return (int) $st->fetchColumn(); };
        try {
            sl_psWorkTable($pdo, '_ps_here', 'swift VARCHAR(160) NOT NULL, id BIGINT NOT NULL, odate DATE NULL, KEY (swift)', $made);
            sl_psWorkTable($pdo, '_ps_one', 'swift VARCHAR(160) NOT NULL PRIMARY KEY, id BIGINT NOT NULL, odate DATE NULL, KEY (id)', $made);
            sl_psWorkTable($pdo, '_ps_dup', 'swift VARCHAR(160) NOT NULL PRIMARY KEY', $made);
            sl_psWorkTable($pdo, '_ps_mdup', 'swift VARCHAR(160) NOT NULL PRIMARY KEY', $made);
            sl_psWorkTable($pdo, '_ps_match', 'swift VARCHAR(160) NOT NULL PRIMARY KEY, id BIGINT NOT NULL, KEY (id)', $made);
            sl_psWorkTable($pdo, '_ps_add', 'order_id BIGINT NOT NULL, nkey VARCHAR(400) NOT NULL, value VARCHAR(1000) NOT NULL, eta DATE NULL, PRIMARY KEY (order_id, nkey)', $made);
            sl_psWorkTable($pdo, '_ps_fill', 'order_id BIGINT NOT NULL, field VARCHAR(20) NOT NULL, value VARCHAR(1000) NOT NULL, PRIMARY KEY (order_id, field)', $made);
            // shipments here by Swift number; numbers used twice here or on main are skipped
            $pdo->exec('INSERT INTO _ps_here (swift, id, odate) SELECT ' . sl_psKeySql($pre, 'a.order_no') . ", a.order_id, $odate FROM cdb_add_order a WHERE " . sl_psKeyOkSql($pre, 'a.order_no'));
            $pdo->exec('INSERT INTO _ps_one (swift, id, odate) SELECT swift, MIN(id), MIN(odate) FROM _ps_here GROUP BY swift HAVING COUNT(*) = 1');
            $pdo->exec('INSERT INTO _ps_dup (swift) SELECT swift FROM _ps_here GROUP BY swift HAVING COUNT(*) > 1');
            $pdo->prepare('INSERT INTO _ps_mdup (swift) SELECT swift FROM cdb_postal_sync_rows WHERE run_id = ? AND mid IS NOT NULL GROUP BY swift HAVING COUNT(DISTINCT mid) > 1')->execute([$run]);
            // same number AND same order date: the same shipment (one main shipment per number, see _ps_mdup)
            $pdo->prepare('INSERT IGNORE INTO _ps_match (swift, id) SELECT o.swift, o.id FROM cdb_postal_sync_rows s JOIN _ps_one o ON o.swift = s.swift AND o.odate <=> s.odate
                WHERE s.run_id = ? AND NOT EXISTS (SELECT 1 FROM _ps_mdup d WHERE d.swift = s.swift)')->execute([$run]);
            $r['rows'] = $one('SELECT COUNT(*) FROM cdb_postal_sync_rows WHERE run_id = ?', [$run]);
            $r['swifts'] = $one('SELECT COUNT(DISTINCT swift) FROM cdb_postal_sync_rows WHERE run_id = ?', [$run]);
            $r['matched'] = $one('SELECT COUNT(*) FROM _ps_match');
            $r['ambiguous'] = $one('SELECT COUNT(DISTINCT s.swift) FROM cdb_postal_sync_rows s JOIN _ps_dup d ON d.swift = s.swift WHERE s.run_id = ?', [$run]);
            $r['mainDup'] = $one('SELECT COUNT(*) FROM _ps_mdup');
            $r['notHere'] = $one('SELECT COUNT(DISTINCT s.swift) FROM cdb_postal_sync_rows s WHERE s.run_id = ? AND NOT EXISTS (SELECT 1 FROM _ps_here h WHERE h.swift = s.swift)', [$run]);
            $st = $pdo->prepare('SELECT DISTINCT s.swift FROM cdb_postal_sync_rows s WHERE s.run_id = ? AND NOT EXISTS (SELECT 1 FROM _ps_here h WHERE h.swift = s.swift) ORDER BY s.swift DESC LIMIT 12');
            $st->execute([$run]);
            $r['notHereSamples'] = $st->fetchAll(PDO::FETCH_COLUMN);
            // same number, different date: a different shipment on each side
            $r['conflict'] = $one('SELECT COUNT(DISTINCT s.swift) FROM cdb_postal_sync_rows s JOIN _ps_one o ON o.swift = s.swift WHERE s.run_id = ? AND NOT (o.odate <=> s.odate)', [$run]);
            $st = $pdo->prepare('SELECT s.swift, MIN(s.odate), MIN(o.odate) FROM cdb_postal_sync_rows s JOIN _ps_one o ON o.swift = s.swift WHERE s.run_id = ? AND NOT (o.odate <=> s.odate) GROUP BY s.swift ORDER BY s.swift DESC LIMIT 12');
            $st->execute([$run]);
            $r['conflictSamples'] = array_map(fn($x) => ['swift' => (string) $x[0], 'main' => (string) ($x[1] ?? 'no date'), 'here' => (string) ($x[2] ?? 'no date')], $st->fetchAll(PDO::FETCH_NUM));
            // postal numbers this shipment does not have yet (legacy ones too when there is no tracking_num column here)
            $kinds = $hasLegacy ? "('postal')" : "('postal', 'legacy')";
            $r['tooLong'] = $one("SELECT COUNT(*) FROM cdb_postal_sync_rows s JOIN _ps_match m ON m.swift = s.swift WHERE s.run_id = ? AND s.kind IN $kinds AND CHAR_LENGTH(s.value) > $lenPtn", [$run]);
            $pdo->prepare("INSERT IGNORE INTO _ps_add (order_id, nkey, value, eta)
                SELECT m.id, LEFT(s.nkey, 400), s.value, s.eta FROM cdb_postal_sync_rows s JOIN _ps_match m ON m.swift = s.swift
                WHERE s.run_id = ? AND s.kind IN $kinds AND CHAR_LENGTH(s.value) <= $lenPtn
                AND NOT EXISTS (SELECT 1 FROM cdb_package_tracking_number t WHERE t.order_id = m.id AND " . sl_psNkeySql('t.tracking_number') . " = s.nkey)
                ORDER BY s.kind = 'postal' DESC, s.eta IS NULL")->execute([$run]);
            foreach (array_filter(['tracking_purchase' => $hasPurchase ? 'purchase' : null, 'tracking_num' => $hasLegacy ? 'legacy' : null]) as $field => $kind) {
                $max = (int) $lenFill[$field];
                $r['tooLong'] += $one("SELECT COUNT(*) FROM cdb_postal_sync_rows s JOIN _ps_match m ON m.swift = s.swift WHERE s.run_id = ? AND s.kind = '$kind' AND CHAR_LENGTH(s.value) > $max", [$run]);
                $pdo->prepare("INSERT IGNORE INTO _ps_fill (order_id, field, value)
                    SELECT m.id, '$field', MIN(s.value) FROM cdb_postal_sync_rows s JOIN _ps_match m ON m.swift = s.swift JOIN cdb_add_order a ON a.order_id = m.id
                    WHERE s.run_id = ? AND s.kind = '$kind' AND CHAR_LENGTH(s.value) <= $max AND " . $blank("a.$field") . ' GROUP BY m.id')->execute([$run]);
            }
            $r['add'] = $one('SELECT COUNT(*) FROM _ps_add');
            $r['addShipments'] = $one('SELECT COUNT(DISTINCT order_id) FROM _ps_add');
            $r['hadOther'] = $one("SELECT COUNT(DISTINCT a.order_id) FROM _ps_add a WHERE EXISTS (SELECT 1 FROM cdb_package_tracking_number t WHERE t.order_id = a.order_id AND COALESCE(TRIM(t.tracking_number), '') NOT IN ('', '0'))");
            $r['fillPurchase'] = $one("SELECT COUNT(*) FROM _ps_fill WHERE field = 'tracking_purchase'");
            $r['fillLegacy'] = $one("SELECT COUNT(*) FROM _ps_fill WHERE field = 'tracking_num'");
            $noNumber = "NOT EXISTS (SELECT 1 FROM cdb_package_tracking_number t WHERE t.order_id = a.order_id AND COALESCE(TRIM(t.tracking_number), '') NOT IN ('', '0'))"
                . ($hasPurchase ? ' AND ' . $blank('a.tracking_purchase') : '') . ($hasLegacy ? ' AND ' . $blank('a.tracking_num') : '');
            $r['missingBefore'] = $one("SELECT COUNT(*) FROM cdb_add_order a WHERE $noNumber");
            $helped = $one("SELECT COUNT(*) FROM cdb_add_order a WHERE $noNumber AND (EXISTS (SELECT 1 FROM _ps_add x WHERE x.order_id = a.order_id) OR EXISTS (SELECT 1 FROM _ps_fill f WHERE f.order_id = a.order_id))");
            $r['missingAfter'] = $r['missingBefore'] - $helped;
            $r['samples'] = [];
            foreach ($pdo->query("SELECT CONCAT(COALESCE($pre, ''), a.order_no), x.value FROM _ps_add x JOIN cdb_add_order a ON a.order_id = x.order_id ORDER BY x.order_id DESC LIMIT 40")->fetchAll(PDO::FETCH_NUM) as [$s, $v]) {
                $r['samples'][] = ['swift' => (string) $s, 'what' => 'Postal number', 'value' => (string) $v];
            }
            foreach ($pdo->query("SELECT CONCAT(COALESCE($pre, ''), a.order_no), f.field, f.value FROM _ps_fill f JOIN cdb_add_order a ON a.order_id = f.order_id ORDER BY f.order_id DESC LIMIT 20")->fetchAll(PDO::FETCH_NUM) as [$s, $f, $v]) {
                $r['samples'][] = ['swift' => (string) $s, 'what' => $f === 'tracking_num' ? 'Old-system postal field (blank here)' : 'Purchase tracking (blank here)', 'value' => (string) $v];
            }
            if ($apply) {
                $r['applied'] = sl_psWrite($pdo, $run, $uid, $pc, $oc);
            }
            return $r;
        } finally {
            sl_psDropWork($pdo, $made);
        }
    }

    /** Writes _ps_add / _ps_fill (made by sl_psRun) and logs every change, in one transaction. */
    function sl_psWrite(PDO $pdo, int $run, int $uid, array $pc, array $oc): array
    {
        $out = ['postal' => 0, 'fields' => 0];
        $pdo->beginTransaction();
        try {
            $hasId = isset($pc['id']);
            $max = $hasId ? (int) $pdo->query('SELECT COALESCE(MAX(id), 0) FROM cdb_package_tracking_number')->fetchColumn() : 0;
            $cols = ['order_id', 'tracking_number'];
            $sel = ['x.order_id', 'x.value'];
            if (isset($pc['user_id'])) { $cols[] = 'user_id'; $sel[] = (int) $uid; }
            if (isset($pc['estimated_eta'])) { $cols[] = 'estimated_eta'; $sel[] = 'x.eta'; }
            $out['postal'] = (int) $pdo->exec('INSERT INTO cdb_package_tracking_number (' . implode(', ', $cols) . ') SELECT ' . implode(', ', $sel) . ' FROM _ps_add x ORDER BY x.order_id');
            $pdo->prepare('INSERT INTO cdb_postal_sync_log (run_id, order_id, kind, value, ptn_id)
                SELECT ?, x.order_id, \'postal\', x.value, ' . ($hasId ? 't.id' : 'NULL') . ' FROM _ps_add x' . ($hasId
                    ? ' JOIN cdb_package_tracking_number t ON t.order_id = x.order_id AND t.id > ' . $max . ' AND ' . sl_psU('t.tracking_number') . ' = x.value'
                    : ''))->execute([$run]);
            foreach (['tracking_purchase', 'tracking_num'] as $f) {
                if (!isset($oc[$f])) continue;
                $cond = "COALESCE(TRIM(a.$f), '') IN ('', '0')";
                $pdo->prepare("INSERT INTO cdb_postal_sync_log (run_id, order_id, kind, value) SELECT ?, f.order_id, '$f', f.value FROM _ps_fill f JOIN cdb_add_order a ON a.order_id = f.order_id WHERE f.field = '$f' AND $cond")->execute([$run]);
                $out['fields'] += (int) $pdo->exec("UPDATE cdb_add_order a JOIN _ps_fill f ON f.order_id = a.order_id AND f.field = '$f' SET a.$f = f.value WHERE $cond");
            }
            $pdo->prepare("UPDATE cdb_postal_sync_runs SET status = 'applied', applied_at = NOW() WHERE id = ?")->execute([$run]);
            $pdo->prepare('DELETE FROM cdb_postal_sync_rows WHERE run_id = ?')->execute([$run]);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }
        return $out;
    }

    /** Take back what a run added: only values that are still exactly what the run wrote. Call while holding sl_psLock(). */
    function sl_psUndo(PDO $pdo, int $run): array
    {
        sl_psEnsure($pdo);
        $oc = sl_psColumns($pdo, 'cdb_add_order');
        $pc = sl_psColumns($pdo, 'cdb_package_tracking_number');
        $out = ['postal' => 0, 'fields' => 0];
        $pdo->beginTransaction();
        try {
            if (isset($pc['id'])) {
                $out['postal'] += (int) $pdo->exec('DELETE t FROM cdb_package_tracking_number t JOIN cdb_postal_sync_log l ON l.order_id = t.order_id AND l.ptn_id = t.id
                    WHERE l.run_id = ' . (int) $run . " AND l.kind = 'postal' AND " . sl_psU('t.tracking_number') . ' = l.value');
            }
            // rows logged without an id (a table without one): matched by shipment and exact value
            $out['postal'] += (int) $pdo->exec('DELETE t FROM cdb_package_tracking_number t JOIN cdb_postal_sync_log l ON l.order_id = t.order_id AND l.ptn_id IS NULL
                WHERE l.run_id = ' . (int) $run . " AND l.kind = 'postal' AND " . sl_psU('t.tracking_number') . ' = l.value');
            foreach (['tracking_purchase', 'tracking_num'] as $f) {
                if (!isset($oc[$f])) continue;
                $to = $oc[$f] ? 'NULL' : "''";
                $out['fields'] += (int) $pdo->exec("UPDATE cdb_add_order a JOIN cdb_postal_sync_log l ON l.order_id = a.order_id AND l.kind = '$f' SET a.$f = $to
                    WHERE l.run_id = " . (int) $run . ' AND ' . sl_psU("a.$f") . ' = l.value');
            }
            $pdo->prepare("UPDATE cdb_postal_sync_runs SET status = 'undone', undone_at = NOW() WHERE id = ?")->execute([$run]);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }
        return $out;
    }

    /** For the Deployments page: this user's staged run (with its report) and the latest runs. */
    function sl_psPageData(PDO $pdo, int $uid): array
    {
        try {
            sl_psEnsure($pdo);
        } catch (Throwable $e) {
            return ['error' => 'The postal sync tables could not be created: ' . $e->getMessage(), 'staged' => null, 'runs' => []];
        }
        $st = $pdo->prepare("SELECT * FROM cdb_postal_sync_runs WHERE user_id = ? AND status = 'staged' AND created_at >= NOW() - INTERVAL 2 DAY ORDER BY id DESC LIMIT 1");
        $st->execute([$uid]);
        $staged = $st->fetch(PDO::FETCH_ASSOC) ?: null;
        if ($staged) $staged['report'] = json_decode((string) $staged['report'], true) ?: [];
        $runs = $pdo->query("SELECT r.*, CONCAT_WS(' ', u.fname, u.lname) AS who FROM cdb_postal_sync_runs r LEFT JOIN cdb_users u ON u.id = r.user_id
            WHERE r.status IN ('applied', 'undone') ORDER BY r.id DESC LIMIT 8")->fetchAll(PDO::FETCH_ASSOC);
        foreach ($runs as &$x) $x['report'] = json_decode((string) $x['report'], true) ?: [];
        unset($x);
        return ['error' => '', 'staged' => $staged, 'runs' => $runs];
    }
}
