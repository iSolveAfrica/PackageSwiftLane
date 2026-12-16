<?php
/**
 * Developer console › Database & migrations (dev_database.php): a runner for the SQL migrations in
 * migrations/ and for .sql files uploaded by a developer (kept in the private folder outside the web
 * root, sl_ghPrivateDir()/migrations).
 *
 * Status of each file: applied (recorded in cdb_schema_migrations or cdb_dev_migrations), changed
 * (applied, but the file's checksum differs now), failed (last run stopped on an error), looks applied
 * (not recorded but every table it creates exists: modules that install themselves on first use),
 * pending. Running a migration: one at a time (GET_LOCK), optional automatic backup first
 * (sl_dbBackupNow), statement by statement on sl_dbPdo(), stop at the first error, every step in the
 * job log (cdb_dev_db_jobs, kind "migration"). MySQL commits DDL immediately, so a failed file can be
 * part-applied; the backup taken just before is the way back. The pure parts (dmg_tablesCreated,
 * dmg_classify, dmg_safeName, dmg_protectedHits) are tested in tests/dev_migrations_test.php.
 */

/* ===================================================================== pure */

/** Tables a migration creates: CREATE TABLE [IF NOT EXISTS] `name`. */
function dmg_tablesCreated(string $sql): array
{
    preg_match_all('/CREATE\s+TABLE\s+(?:IF\s+NOT\s+EXISTS\s+)?`?([A-Za-z0-9_]+)`?/i', $sql, $m);
    return array_values(array_unique($m[1]));
}

/** Count of statements (rough, for display): semicolons at line ends outside comments. */
function dmg_statementCount(string $sql): int
{
    $sql = preg_replace('~/\*.*?\*/~s', '', $sql);
    $n = 0;
    foreach (preg_split('/\R/', $sql) as $l) {
        $t = trim($l);
        if ($t === '' || str_starts_with($t, '--') || str_starts_with($t, '#')) continue;
        $n += substr_count($t, ';') > 0 && str_ends_with($t, ';') ? 1 : 0;
    }
    return $n;
}

/**
 * Status of one file. $rec: ['applied_at','checksum','status'] from cdb_dev_migrations or null;
 * $legacy: applied in cdb_schema_migrations; $missing: tables it creates that do not exist.
 */
function dmg_classify(string $checksum, ?array $rec, bool $legacy, array $created, array $missing): string
{
    if ($rec && ($rec['status'] ?? '') === 'failed') return 'failed';
    if ($rec && in_array($rec['status'] ?? '', ['applied', 'marked'], true)) return ($rec['checksum'] ?? '') !== '' && $rec['checksum'] !== $checksum ? 'changed' : 'applied';
    if ($legacy) return 'applied';
    if ($created && !$missing) return 'looks_applied';
    return 'pending';
}

/** A safe stored name for an uploaded migration: YYYY_MM_DD_slug.sql (today's date when missing). */
function dmg_safeName(string $original, ?string $today = null): string
{
    $base = strtolower(preg_replace('/\.sql$/i', '', basename($original)));
    $base = trim(preg_replace('/[^a-z0-9]+/', '_', $base), '_');
    if ($base === '') $base = 'migration';
    if (!preg_match('/^\d{4}_\d{2}_\d{2}_/', $base)) $base = ($today ?? date('Y_m_d')) . '_' . $base;
    return substr($base, 0, 120) . '.sql';
}

/** Tables an uploaded migration may never touch (the console's access, its jobs and the audit trail). */
function dmg_protectedHits(string $sql): array
{
    preg_match_all('/\b(?:INTO|UPDATE|TABLE|FROM|JOIN|DELETE\s+FROM|TRUNCATE(?:\s+TABLE)?|DROP\s+TABLE(?:\s+IF\s+EXISTS)?|ALTER\s+TABLE|RENAME\s+TABLE)\s+`?(cdb_dev_[A-Za-z0-9_]*|cdb_activity_log)`?/i', $sql, $m);
    return array_values(array_unique(array_map('strtolower', $m[1])));
}

/* ================================================================= database */

function dmg_ensure(): void
{
    cdp_devX("CREATE TABLE IF NOT EXISTS cdb_dev_migrations (
        name VARCHAR(190) NOT NULL PRIMARY KEY, source VARCHAR(10) NOT NULL DEFAULT 'repo', checksum CHAR(64) NOT NULL DEFAULT '',
        status VARCHAR(12) NOT NULL, statements_run INT NOT NULL DEFAULT 0, duration_ms INT NOT NULL DEFAULT 0, error TEXT NULL,
        job_id INT NULL, applied_by INT NULL, applied_at DATETIME NULL, note VARCHAR(255) NULL, updated_at DATETIME NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    cdp_devX("CREATE TABLE IF NOT EXISTS cdb_schema_migrations (name VARCHAR(190) NOT NULL, applied_at DATETIME NOT NULL, PRIMARY KEY (name)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}

function dmg_uploadDir(): string
{
    $d = sl_ghPrivateDir() . '/migrations';
    if (!is_dir($d)) @mkdir($d, 0700, true);
    return $d;
}

/** Every migration file: repository first, then uploads; sorted by name (dates first). */
function dmg_files(): array
{
    $out = [];
    foreach ([['repo', CDP_ROOT . '/migrations'], ['upload', dmg_uploadDir()]] as [$src, $dir]) {
        foreach (glob($dir . '/*.sql') ?: [] as $p) {
            $name = basename($p, '.sql');
            if (isset($out[$name])) continue;   // a repository file wins over an upload with the same name
            $sql = (string) file_get_contents($p);
            $out[$name] = ['name' => $name, 'source' => $src, 'path' => $p, 'bytes' => strlen($sql), 'mtime' => filemtime($p),
                'checksum' => hash('sha256', $sql), 'creates' => dmg_tablesCreated($sql), 'statements' => dmg_statementCount($sql)];
        }
    }
    ksort($out, SORT_STRING);
    return $out;
}

/** Files with their status, newest pending first in the list order the page shows. */
function dmg_list(): array
{
    dmg_ensure();
    $files = dmg_files();
    $legacy = array_flip(array_map(fn($r) => $r->name, cdp_devQ('SELECT name FROM cdb_schema_migrations')));
    $recs = [];
    foreach (cdp_devQ("SELECT m.*, CONCAT(u.fname,' ',u.lname) who FROM cdb_dev_migrations m LEFT JOIN cdb_users u ON u.id=m.applied_by") as $r) $recs[$r->name] = (array) $r;
    $tables = array_flip(array_map(fn($r) => strtolower((string) array_values((array) $r)[0]), cdp_devQ('SHOW TABLES')));
    foreach ($files as &$f) {
        $missing = array_values(array_filter($f['creates'], fn($t) => !isset($tables[strtolower($t)])));
        $rec = $recs[$f['name']] ?? null;
        $f['missing'] = $missing;
        $f['rec'] = $rec;
        $f['legacy'] = isset($legacy[$f['name']]);
        $f['status'] = dmg_classify($f['checksum'], $rec, $f['legacy'], $f['creates'], $missing);
    }
    unset($f);
    return $files;
}

/** Run statements of one migration on $pdo; stops at the first error. Returns [ok, count, error, failed statement]. */
function dmg_execute(PDO $pdo, string $path, callable $log): array
{
    $n = 0; $err = ''; $bad = '';
    try {
        cdp_import_statements($path, function (string $sql) use ($pdo, &$n, $log) {
            $n++;
            $head = strtoupper(substr(ltrim($sql), 0, 6));
            // EXECUTE of a prepared "IF(exists, 'SELECT 1', 'ALTER …')" returns a result set when the step is
            // skipped; it is read and closed here, or the next statement fails with "unbuffered queries active".
            if (in_array($head, ['SELECT', 'SHOW T', 'SHOW C', 'SHOW I', 'DESCRI', 'EXECUT'], true) || str_starts_with($head, 'SHOW')) {
                $q = $pdo->query($sql);
                do {
                    if ($q->columnCount() > 0) $q->fetchAll();
                } while ($q->nextRowset());
                $q->closeCursor();
            } else {
                $pdo->exec($sql);
            }
            $log('#' . $n . ' ok: ' . mb_strimwidth(preg_replace('/\s+/', ' ', $sql), 0, 140, '…'));
        });
    } catch (Throwable $e) {
        $err = $e->getMessage();
        $bad = '#' . ($n) . ($n ? '' : ' (before the first statement)');
        $log('#' . $n . ' FAILED: ' . $err);
        return [false, max(0, $n - 1), $err, $bad];
    }
    return [true, $n, '', ''];
}

/**
 * Run one migration file by name. $backup: take a database backup first.
 * Returns ['ok','message','job','statements','ms'].
 */
function dmg_run(string $name, int $uid, bool $backup = true, ?PDO $pdo = null): array
{
    dmg_ensure();
    $files = dmg_files();
    if (!isset($files[$name])) return ['ok' => false, 'message' => 'Migration ' . $name . ' was not found.'];
    $f = $files[$name];
    if ($f['source'] === 'upload' && ($hits = dmg_protectedHits((string) file_get_contents($f['path'])))) {
        return ['ok' => false, 'message' => 'Uploaded migrations may not touch ' . implode(', ', $hits) . '.'];
    }
    $pdo = $pdo ?? sl_dbPdo();
    if ((int) $pdo->query("SELECT GET_LOCK('cdp_dev_migrations', 2)")->fetchColumn() !== 1) return ['ok' => false, 'message' => 'Another migration is running. Try again in a moment.'];
    $job = sl_dbJobStart('migration', ['file_name' => $name . '.sql', 'file_bytes' => $f['bytes'], 'sha256' => $f['checksum'], 'user_id' => $uid, 'mode' => $f['source']]);
    $log = fn(string $l) => sl_dbJobLog($job, $l);
    $t0 = microtime(true);
    try {
        if ($backup) {
            $log('Backing up the database first…');
            $b = sl_dbBackupNow('before migration ' . $name, $job);
            if (empty($b['ok'])) {
                sl_dbJobEnd($job, 'failed', ['message' => 'Backup failed']);
                return ['ok' => false, 'message' => 'The backup before the migration failed, so nothing was run: ' . ($b['message'] ?? ''), 'job' => $job];
            }
            $log('Backup done: ' . ($b['message'] ?? 'ok'));
        }
        $log('Running ' . $name . '.sql (' . $f['statements'] . ' statements, ' . $f['source'] . ')');
        [$ok, $count, $err, $bad] = dmg_execute($pdo, $f['path'], $log);
        $ms = (int) round((microtime(true) - $t0) * 1000);
        cdp_devX('INSERT INTO cdb_dev_migrations (name, source, checksum, status, statements_run, duration_ms, error, job_id, applied_by, applied_at, updated_at) VALUES (:n,:s,:c,:st,:r,:ms,:e,:j,:u,:a,NOW())
            ON DUPLICATE KEY UPDATE source=VALUES(source), checksum=VALUES(checksum), status=VALUES(status), statements_run=VALUES(statements_run), duration_ms=VALUES(duration_ms), error=VALUES(error), job_id=VALUES(job_id), applied_by=VALUES(applied_by), applied_at=VALUES(applied_at), updated_at=NOW()',
            [':n' => $name, ':s' => $f['source'], ':c' => $f['checksum'], ':st' => $ok ? 'applied' : 'failed', ':r' => $count, ':ms' => $ms, ':e' => $ok ? null : 'Statement ' . $bad . ': ' . mb_substr($err, 0, 2000), ':j' => $job, ':u' => $uid ?: null, ':a' => $ok ? date('Y-m-d H:i:s') : null]);
        if ($ok) cdp_devX('INSERT IGNORE INTO cdb_schema_migrations (name, applied_at) VALUES (:n, NOW())', [':n' => $name]);
        sl_dbJobEnd($job, $ok ? 'done' : 'failed', ['message' => $ok ? 'Applied ' . $name : 'Failed at statement ' . $bad]);
        return ['ok' => $ok, 'job' => $job, 'statements' => $count, 'ms' => $ms,
            'message' => $ok ? $name . ' applied: ' . $count . ' statements in ' . number_format($ms / 1000, 1) . ' s.' : $name . ' stopped at statement ' . $bad . ': ' . mb_strimwidth($err, 0, 300, '…') . ($backup ? ' Earlier statements of this file are already applied; the backup taken just before can restore the database.' : '')];
    } finally {
        $pdo->query("SELECT RELEASE_LOCK('cdp_dev_migrations')")->fetchAll();
    }
}

/** Record a migration as applied without running it (the change is already in the database). */
function dmg_mark(string $name, int $uid, string $reason): array
{
    dmg_ensure();
    $files = dmg_files();
    if (!isset($files[$name])) return ['ok' => false, 'message' => 'Migration not found.'];
    cdp_devX('INSERT INTO cdb_dev_migrations (name, source, checksum, status, applied_by, applied_at, note, updated_at) VALUES (:n,:s,:c,\'marked\',:u,NOW(),:r,NOW())
        ON DUPLICATE KEY UPDATE checksum=VALUES(checksum), status=\'marked\', applied_by=VALUES(applied_by), applied_at=NOW(), note=VALUES(note), error=NULL, updated_at=NOW()',
        [':n' => $name, ':s' => $files[$name]['source'], ':c' => $files[$name]['checksum'], ':u' => $uid ?: null, ':r' => mb_substr($reason, 0, 255)]);
    cdp_devX('INSERT IGNORE INTO cdb_schema_migrations (name, applied_at) VALUES (:n, NOW())', [':n' => $name]);
    return ['ok' => true, 'message' => $name . ' recorded as applied (not run).'];
}

/** Store an uploaded .sql migration. Returns ['ok','message','name']. */
function dmg_upload(array $file): array
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'] ?? '')) return ['ok' => false, 'message' => 'Choose a .sql file to upload.'];
    if (!preg_match('/\.sql$/i', (string) $file['name'])) return ['ok' => false, 'message' => 'Only .sql files can be added as migrations. Full database dumps go through Database import.'];
    if ((int) $file['size'] > 5 * 1048576) return ['ok' => false, 'message' => 'A migration file can be up to 5 MB. Use Database import for dumps.'];
    $sql = (string) file_get_contents($file['tmp_name']);
    if (!mb_check_encoding($sql, 'UTF-8') || str_contains($sql, "\0")) return ['ok' => false, 'message' => 'The file is not plain UTF-8 SQL text.'];
    if (preg_match('/^\s*DELIMITER\b/mi', $sql)) return ['ok' => false, 'message' => 'DELIMITER blocks (triggers, procedures) are not supported by the runner.'];
    if ($hits = dmg_protectedHits($sql)) return ['ok' => false, 'message' => 'Migrations may not touch ' . implode(', ', $hits) . '.'];
    $name = dmg_safeName((string) $file['name']);
    if (is_file(CDP_ROOT . '/migrations/' . $name)) return ['ok' => false, 'message' => 'A repository migration is already called ' . $name . '. Rename your file.'];
    $dest = dmg_uploadDir() . '/' . $name;
    if (is_file($dest)) return ['ok' => false, 'message' => $name . ' was already uploaded. Delete it first or rename your file.'];
    if (!move_uploaded_file($file['tmp_name'], $dest)) return ['ok' => false, 'message' => 'The file could not be stored.'];
    @chmod($dest, 0600);
    return ['ok' => true, 'name' => basename($name, '.sql'), 'message' => 'Added ' . $name . '. It is pending: review it, then run it.'];
}

/** Delete an uploaded migration that has not been applied. */
function dmg_deleteUpload(string $name): array
{
    $files = dmg_list();
    $f = $files[$name] ?? null;
    if (!$f || $f['source'] !== 'upload') return ['ok' => false, 'message' => 'Only uploaded migrations can be deleted.'];
    if (in_array($f['status'], ['applied', 'changed'], true)) return ['ok' => false, 'message' => 'An applied migration stays on record and cannot be deleted.'];
    @unlink($f['path']);
    cdp_devX("DELETE FROM cdb_dev_migrations WHERE name=:n AND status<>'applied'", [':n' => $name]);
    return ['ok' => true, 'message' => $name . ' deleted.'];
}
