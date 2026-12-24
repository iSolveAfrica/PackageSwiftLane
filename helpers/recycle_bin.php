<?php
/**
 * ============================================================================
 * Recycle Bin — nothing deleted in Swift Lane is gone for good until someone
 * with admin rank empties it from the bin.
 *
 * How a deletion reaches the bin (docs/RECYCLE_BIN.md has the full picture):
 *
 *   1. DATABASE TRIGGERS (primary). Every business table gets a BEFORE DELETE
 *      trigger `rb_bd_<table>` that copies the row, as JSON, into
 *      cdb_recycle_bin. This catches every delete, whichever code path ran it
 *      (legacy AJAX, the Swift Lane screens, the API, raw PDO, cron jobs).
 *      rb_syncTriggers() installs them and re-creates a trigger whenever its
 *      table's columns change. cron/recycle_bin.php runs it; so does the bin page.
 *
 *   2. APPLICATION CAPTURE (fallback). When a table has no trigger (the
 *      database account lacks the TRIGGER privilege, or a table was added since
 *      the last sync), lib/Conexion.php hands the DELETE to rb_captureDelete()
 *      before running it. It copies the rows that statement is about to remove
 *      with an INSERT … SELECT using the same WHERE and the same bound values.
 *      If the copy fails the DELETE is refused, so nothing is lost silently.
 *
 *   3. SOFT DELETES. Shipments are "deleted" by flagging is_deleted = 1.
 *      rb_softDelete() files them in the bin so they are restored or purged
 *      from the same place.
 *
 * Who did it: lib/Conexion.php calls rb_sessionContext() which stores the
 * signed-in user, IP, page and a per-request batch id in MySQL session
 * variables (@sl_actor_id, …). The triggers read them, and every row deleted
 * by one request shares one batch, so "delete shipment" (order + items +
 * addresses + history) is one entry in the bin and restores as one.
 *
 * Restoring puts the rows back exactly (same ids). Permanently deleting
 * ("purging") needs admin rank: Developer, Super admin or Administrator
 * (rb_canPurge). A purged entry keeps its tombstone in cdb_recycle_bin (what,
 * who deleted it, who purged it, when, why) with the data removed, and every
 * delete, cancellation, restore and purge is written to the append-only
 * cdb_deletion_log.
 * ============================================================================
 */

if (!defined('RB_LOADED')) {
    define('RB_LOADED', true);
    /** Table name prefixes/patterns never captured: housekeeping, caches, tokens, logs, the bin itself. */
    define('RB_SKIP_PATTERNS', [
        '~^cdb_recycle_bin~', '~^cdb_deletion_log$~', '~^cdb_schema_migrations$~',
        '~(^|_)(tokens?|sessions?|otp|otp_challenges|locks?|attempts|cache|geocache|presence|pings|positions|heartbeat)$~',
        '~_edit_locks$~', '~_contacts_cache$~', '~_number_cache$~',
        '~(^|_)(log|logs|audit)$~', '~_request_log$~', '~_notify_log$~', '~_status_log$~', '~_rate_log$~', '~_cost_log$~',
        '~^cdb_activity_log$~', '~^cdb_message_log$~', '~^cdb_exchange_rate_log$~',
        '~_outbox$~', '~_queue$~', '~^cdb_cron_runs$~', '~^cdb_automation_runs$~', '~_rule_runs$~', '~_ai_runs$~',
        '~^cdb_dev_requests$~', '~^cdb_dev_request_daily$~', '~^cdb_dev_gh_~', '~^cdb_dev_unlock_attempts$~',
        '~^cdb_hm_~', '~^cdb_auth_rate_hits$~', '~^cdb_unique_ids$~', '~^cdb_password_reset_sessions$~', '~^cdb_notice_reads$~',
        '~^cdb_internal_chat_events$~', '~^cdb_cs_events$~', '~^cdb_customer_workspace_events$~',
        '~^cdb_package_pickup_aging$~', '~^cdb_comm_inapp_sent$~', '~^cm_alert_sent$~',
        // Rewritten wholesale on every save (delete all, insert again): not deletions anyone makes.
        // Permission changes are in the activity log with a before/after diff.
        '~^cdb_user_role_permissions$~', '~^cdb_department_permissions$~', '~^cdb_user_permission_overrides$~',
        '~^cdb_notifications_users$~', '~^cdb_user_details_update_check$~', '~^cdb_profile_phone_verified$~',
        '~_prefs$~', '~^cdb_user_preferences$~', '~^cdb_acc_source_state$~', '~^cdb_acc_kv$~', '~^cdb_shield_meta$~', '~^cdb_rp_activity$~',
        '~^cdb_rp_load$~', '~^cdb_hr_run_inputs$~', '~^cdb_dev_metrics$~', '~^cdb_dev_section_grants$~', '~^cdb_staff_branch_access$~',
        // Postal-number sync staging (helpers/postal_sync.php): cleared after every run.
        '~^cdb_postal_sync_(rows|runs)$~',
        // Live mirror run history (helpers/live_mirror.php): the oldest runs are trimmed after every run.
        '~^cdb_live_mirror_runs$~',
    ]);
}

// ---------------------------------------------------------------------------
// Vocabulary
// ---------------------------------------------------------------------------

/** Friendly names for the tables people actually delete from. Anything else is humanised. */
function rb_tableLabels(): array
{
    return [
        'cdb_add_order' => 'Shipment', 'cdb_add_order_item' => 'Shipment item', 'cdb_address_shipments' => 'Shipment address',
        'cdb_courier_track' => 'Tracking history', 'cdb_order_files' => 'Shipment file', 'cdb_order_user_history' => 'Shipment history',
        'cdb_charges_order' => 'Charge / payment', 'cdb_customers_packages' => 'Package', 'cdb_customers_packages_detail' => 'Package item',
        'cdb_customer_package_files' => 'Package file', 'cdb_consolidate' => 'Consolidation', 'cdb_consolidate_detail' => 'Consolidation item',
        'cdb_consolidate_packages' => 'Package consolidation', 'cdb_consolidate_packages_detail' => 'Package consolidation item',
        'cdb_pre_alert' => 'Pre-alert', 'cdb_users' => 'User / customer', 'cdb_users_multiple_addresses' => 'Customer address',
        'cdb_senders_addresses' => 'Sender address', 'cdb_recipients' => 'Recipient', 'cdb_recipients_addresses' => 'Recipient address',
        'cdb_driver_files' => 'Driver file', 'cdb_offices' => 'Office', 'cdb_branchoffices' => 'Branch office',
        'cdb_courier_com' => 'Courier company', 'cdb_shipping_mode' => 'Shipping mode', 'cdb_shipping_line' => 'Shipping line',
        'cdb_delivery_time' => 'Delivery time', 'cdb_packaging' => 'Packaging', 'cdb_category' => 'Category', 'cdb_incoterm' => 'Incoterm',
        'cdb_styles' => 'Status', 'cdb_met_payment' => 'Payment method', 'cdb_payment_methods' => 'Payment method',
        'cdb_shipping_fees' => 'Shipping rate', 'cdb_countries' => 'Country', 'cdb_states' => 'State', 'cdb_cities' => 'City',
        'cdb_user_roles' => 'Role', 'cdb_departments' => 'Department', 'cdb_notifications' => 'Notification',
        'cdb_fs_payments' => 'Payment', 'cdb_fs_discounts' => 'Discount', 'cdb_promos' => 'Promo', 'cdb_waybills' => 'Waybill',
        'cdb_pickup_codes' => 'Pickup code', 'cdb_delivery_requests' => 'Delivery request', 'cdb_tracking_disputes' => 'Tracking dispute',
        'cdb_fs_file' => 'Shared file', 'cdb_fs_folder' => 'Shared folder', 'cdb_cs_tickets' => 'Support ticket', 'cdb_news' => 'News post',
        'cdb_hr_employees' => 'Employee record', 'cdb_hr_leave_requests' => 'Leave request', 'cdb_notices' => 'Notice',
    ];
}

function rb_tableLabel(string $table): string
{
    $map = rb_tableLabels();
    if (isset($map[$table])) {
        return $map[$table];
    }
    $t = preg_replace('~^(cdb_|cm_)~', '', $table);
    return ucfirst(str_replace('_', ' ', $t));
}

/** Which row of a batch names the batch: the first table in this order that is present. */
function rb_mainTables(): array
{
    return ['cdb_add_order', 'cdb_customers_packages', 'cdb_consolidate', 'cdb_consolidate_packages', 'cdb_pre_alert', 'cdb_users',
        'cdb_recipients', 'cdb_delivery_requests', 'cdb_cs_tickets', 'cdb_fs_payments', 'cdb_charges_order'];
}

function rb_isSkipped(string $table): bool
{
    $t = strtolower($table);
    foreach (RB_SKIP_PATTERNS as $re) {
        if (preg_match($re, $t)) {
            return true;
        }
    }
    if (defined('CDP_RECYCLE_BIN_SKIP') && is_array(CDP_RECYCLE_BIN_SKIP) && in_array($t, CDP_RECYCLE_BIN_SKIP, true)) {
        return true;
    }
    return false;
}

// ---------------------------------------------------------------------------
// Schema
// ---------------------------------------------------------------------------

function rb_schemaSql(): array
{
    return [
        'cdb_recycle_bin' => "CREATE TABLE IF NOT EXISTS cdb_recycle_bin (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            batch_id VARCHAR(40) NOT NULL,
            table_name VARCHAR(64) NOT NULL,
            row_pk VARCHAR(190) NULL,
            label VARCHAR(190) NULL,
            row_data LONGTEXT NULL,
            capture VARCHAR(10) NOT NULL DEFAULT 'trigger',
            status VARCHAR(10) NOT NULL DEFAULT 'binned',
            deleted_at DATETIME NOT NULL,
            deleted_by INT NULL,
            deleted_by_name VARCHAR(150) NULL,
            deleted_ip VARCHAR(45) NULL,
            deleted_uri VARCHAR(190) NULL,
            reason VARCHAR(500) NULL,
            restored_at DATETIME NULL, restored_by INT NULL, restored_by_name VARCHAR(150) NULL,
            purged_at DATETIME NULL, purged_by INT NULL, purged_by_name VARCHAR(150) NULL, purge_reason VARCHAR(500) NULL,
            PRIMARY KEY (id),
            KEY idx_rb_batch (batch_id),
            KEY idx_rb_status (status, deleted_at),
            KEY idx_rb_table (table_name, row_pk),
            KEY idx_rb_actor (deleted_by, deleted_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci",
        'cdb_deletion_log' => "CREATE TABLE IF NOT EXISTS cdb_deletion_log (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            created_at DATETIME NOT NULL,
            event VARCHAR(12) NOT NULL,
            module VARCHAR(60) NULL,
            entity_type VARCHAR(60) NULL,
            entity_id VARCHAR(64) NULL,
            entity_label VARCHAR(190) NULL,
            summary VARCHAR(500) NULL,
            batch_id VARCHAR(40) NULL,
            rows_count INT NOT NULL DEFAULT 0,
            actor_id INT NULL,
            actor_name VARCHAR(150) NULL,
            role_name VARCHAR(100) NULL,
            ip VARCHAR(45) NULL,
            endpoint VARCHAR(190) NULL,
            reason VARCHAR(500) NULL,
            details TEXT NULL,
            PRIMARY KEY (id),
            KEY idx_dl_event (event, created_at),
            KEY idx_dl_batch (batch_id),
            KEY idx_dl_actor (actor_id, created_at),
            KEY idx_dl_entity (entity_type, entity_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci",
        'cdb_recycle_bin_triggers' => "CREATE TABLE IF NOT EXISTS cdb_recycle_bin_triggers (
            table_name VARCHAR(64) NOT NULL,
            trigger_name VARCHAR(64) NOT NULL,
            signature CHAR(32) NOT NULL,
            installed_at DATETIME NOT NULL,
            PRIMARY KEY (table_name)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci",
    ];
}

/**
 * Make sure the bin tables exist. CREATE TABLE commits an open transaction in
 * MySQL, so inside a transaction this only checks and reports.
 */
function rb_ensureTables(?PDO $pdo = null): bool
{
    static $ok = null;
    if ($ok === true) {
        return true;
    }
    $pdo = $pdo ?: rb_pdo();
    if (!$pdo) {
        return false;
    }
    try {
        $have = [];
        $st = $pdo->query("SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN ('cdb_recycle_bin','cdb_deletion_log','cdb_recycle_bin_triggers')");
        foreach ($st ? $st->fetchAll(PDO::FETCH_COLUMN) : [] as $t) {
            $have[strtolower($t)] = true;
        }
        if (count($have) === 3) {
            return $ok = true;
        }
        if ($pdo->inTransaction()) {
            return false;
        }
        foreach (rb_schemaSql() as $t => $sql) {
            if (!isset($have[$t]) && $pdo->exec($sql) === false) {
                error_log('RECYCLE_BIN schema: could not create ' . $t);
                return false;
            }
        }
        return $ok = true;
    } catch (Throwable $e) {
        error_log('RECYCLE_BIN schema: ' . $e->getMessage());
        return false;
    }
}

/** The request's shared handle (lib/Conexion.php), so captures join the caller's transaction. */
function rb_pdo(): ?PDO
{
    if (!class_exists('Conexion')) {
        return null;
    }
    $c = new Conexion();
    return $c->dbh instanceof PDO ? $c->dbh : null;
}

/** A separate handle that throws, for DDL (CREATE TRIGGER commits, so never on the request's handle). */
function rb_ddlPdo(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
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

// ---------------------------------------------------------------------------
// Request context (who / where / which batch) — read by the triggers
// ---------------------------------------------------------------------------

/** One id for every row deleted in this request. */
function rb_batchId(): string
{
    if (empty($GLOBALS['rb_batch'])) {
        $GLOBALS['rb_batch'] = date('ymdHis') . '-' . bin2hex(random_bytes(6));
    }
    return $GLOBALS['rb_batch'];
}

/** Offset of the app's configured timezone ("+00:00"), so bin timestamps match the activity log's clock. */
function rb_tzOffset(): string
{
    static $tz = null;
    if ($tz === null) {
        $tz = '';
        try {
            $pdo = rb_pdo();
            $st = $pdo ? $pdo->query('SELECT timezone FROM cdb_settings LIMIT 1') : false;
            $tz = $st ? (string) $st->fetchColumn() : '';
        } catch (Throwable $e) {
            $tz = '';
        }
    }
    try {
        return (new DateTime('now', $tz !== '' ? new DateTimeZone($tz) : null))->format('P');
    } catch (Throwable $e) {
        return (new DateTime())->format('P');
    }
}

/** App-local "now" (Y-m-d H:i:s). */
function rb_now(): string
{
    if (function_exists('cdp_activityNow')) {
        return cdp_activityNow();
    }
    return date('Y-m-d H:i:s');
}

function rb_actor(bool $light = false): array
{
    if (!$light && function_exists('cdp_activityActor')) {
        $a = cdp_activityActor();
        return ['id' => (int) $a['user_id'], 'name' => (string) $a['name'], 'role' => (string) $a['role_name'], 'imp' => (int) $a['impersonated_by']];
    }
    $uid = (int) ($_SESSION['userid'] ?? 0);
    $name = trim((string) ($_SESSION['name'] ?? '')) ?: (string) ($_SESSION['username'] ?? '');
    return ['id' => $uid, 'name' => $name !== '' ? $name : ($uid > 0 ? 'User #' . $uid : (PHP_SAPI === 'cli' ? 'System (cron)' : 'Guest')), 'role' => '', 'imp' => 0];
}

function rb_ip(): string
{
    if (function_exists('cdp_activityIp')) {
        return (string) cdp_activityIp();
    }
    return (string) ($_SERVER['REMOTE_ADDR'] ?? (PHP_SAPI === 'cli' ? 'cli' : ''));
}

function rb_uri(): string
{
    $u = PHP_SAPI === 'cli' ? ('cli:' . basename((string) ($_SERVER['argv'][0] ?? 'php'))) : (string) ($_SERVER['REQUEST_URI'] ?? '');
    return mb_substr($u, 0, 190);
}

/**
 * Store who/where/batch in MySQL session variables on this connection. The
 * triggers read them. Conexion calls this in light mode when it opens the
 * request's handle (session data only, no queries; persistent connections
 * keep session variables between requests, so everything is reset there) and
 * in full mode just before each DELETE (the user may have signed in since).
 */
function rb_sessionContext(PDO $pdo, bool $light = false): void
{
    try {
        $a = rb_actor($light);
        $name = $a['name'];
        if (!empty($a['imp'])) {
            $name .= ' (via View as by #' . $a['imp'] . ')';
        }
        $sql = 'SET @sl_actor_id = ' . ((int) $a['id'] > 0 ? (int) $a['id'] : 'NULL')
            . ', @sl_actor_name = ' . $pdo->quote(mb_substr($name, 0, 150))
            . ', @sl_ip = ' . $pdo->quote(mb_substr(rb_ip(), 0, 45))
            . ', @sl_uri = ' . $pdo->quote(rb_uri())
            . ', @sl_batch = ' . $pdo->quote(rb_batchId());
        $sql .= $light ? ', @sl_tz = NULL, @sl_rb_off = 0' : ', @sl_tz = ' . $pdo->quote(rb_tzOffset());
        $pdo->exec($sql);
    } catch (Throwable $e) {
        error_log('RECYCLE_BIN context: ' . $e->getMessage());
    }
}

/**
 * Saving an edit rewrites a record's child rows (delete all items, insert the
 * new list). Those deletes are not deletions anyone made and restoring them
 * would duplicate items, so capture pauses around them. Always pair with
 * rb_resume(); the history of the change is in the activity log.
 */
function rb_pause(): void
{
    try {
        $pdo = rb_pdo();
        if ($pdo) {
            $pdo->exec('SET @sl_rb_off = 1');
        }
    } catch (Throwable $e) {
    }
}

function rb_resume(): void
{
    try {
        $pdo = rb_pdo();
        if ($pdo) {
            $pdo->exec('SET @sl_rb_off = 0');
        }
    } catch (Throwable $e) {
    }
}

// ---------------------------------------------------------------------------
// SQL builders shared by the triggers and the application capture
// ---------------------------------------------------------------------------

/** Columns of a table: [['name','type','key']] in ordinal order. */
function rb_columns(PDO $pdo, string $table): array
{
    $st = $pdo->prepare('SELECT COLUMN_NAME AS n, DATA_TYPE AS t, COLUMN_KEY AS k, EXTRA AS x FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? ORDER BY ORDINAL_POSITION');
    $st->execute([$table]);
    $out = [];
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $out[] = ['name' => (string) $r['n'], 'type' => strtolower((string) $r['t']), 'key' => (string) $r['k'], 'extra' => strtolower((string) $r['x'])];
    }
    return $out;
}

function rb_q(string $ident): string
{
    return '`' . str_replace('`', '``', $ident) . '`';
}

function rb_isBinaryType(string $t): bool
{
    return in_array($t, ['blob', 'tinyblob', 'mediumblob', 'longblob', 'binary', 'varbinary'], true);
}

function rb_isSpatialType(string $t): bool
{
    return in_array($t, ['geometry', 'point', 'linestring', 'polygon', 'multipoint', 'multilinestring', 'multipolygon', 'geometrycollection'], true);
}

/** Expression for a column value inside JSON_OBJECT. */
function rb_valueExpr(array $c, string $ref): string
{
    $col = $ref . rb_q($c['name']);
    if (rb_isBinaryType($c['type'])) {
        return 'TO_BASE64(' . $col . ')';
    }
    if (rb_isSpatialType($c['type'])) {
        return 'ST_AsText(' . $col . ')';
    }
    if ($c['type'] === 'bit') {
        return 'CAST(' . $col . ' AS UNSIGNED)';
    }
    return $col;
}

/** JSON_OBJECT(...) of every column, with __b64 / __geo listing columns that need decoding on restore. */
function rb_jsonExpr(array $cols, string $ref): string
{
    $parts = [];
    $b64 = [];
    $geo = [];
    foreach ($cols as $c) {
        $parts[] = "'" . str_replace("'", "''", $c['name']) . "', " . rb_valueExpr($c, $ref);
        if (rb_isBinaryType($c['type'])) {
            $b64[] = "'" . str_replace("'", "''", $c['name']) . "'";
        }
        if (rb_isSpatialType($c['type'])) {
            $geo[] = "'" . str_replace("'", "''", $c['name']) . "'";
        }
    }
    if ($b64) {
        $parts[] = "'__b64', JSON_ARRAY(" . implode(', ', $b64) . ')';
    }
    if ($geo) {
        $parts[] = "'__geo', JSON_ARRAY(" . implode(', ', $geo) . ')';
    }
    return 'JSON_OBJECT(' . implode(', ', $parts) . ')';
}

function rb_pkExpr(array $cols, string $ref): string
{
    $pk = [];
    foreach ($cols as $c) {
        if ($c['key'] === 'PRI') {
            $pk[] = 'CAST(' . $ref . rb_q($c['name']) . ' AS CHAR)';
        }
    }
    if (!$pk) {
        return 'NULL';
    }
    return count($pk) === 1 ? $pk[0] : "CONCAT_WS(',', " . implode(', ', $pk) . ')';
}

/** A short human label for the row, worked out from its columns when the trigger is generated. */
function rb_labelExpr(array $cols, string $ref): string
{
    $names = [];
    foreach ($cols as $c) {
        $names[strtolower($c['name'])] = $c['name'];
    }
    $r = function ($n) use ($ref, $names) {
        return $ref . rb_q($names[$n]);
    };
    $e = null;
    if (isset($names['order_no'])) {
        $e = isset($names['order_prefix']) ? "CONCAT(COALESCE({$r('order_prefix')}, ''), {$r('order_no')})" : $r('order_no');
    } elseif (isset($names['c_no'])) {
        $e = isset($names['c_prefix']) ? "CONCAT(COALESCE({$r('c_prefix')}, ''), {$r('c_no')})" : $r('c_no');
    } elseif (isset($names['fname']) && isset($names['lname'])) {
        $e = "NULLIF(TRIM(CONCAT_WS(' ', {$r('fname')}, {$r('lname')}" . (isset($names['username']) ? ", CONCAT('(', {$r('username')}, ')')" : '') . ")), '')";
    } else {
        foreach (['name', 'title', 'subject', 'username', 'email', 'order_track', 'tracking', 'code', 'file_name', 'filename', 'name_item', 'order_item_description', 'description', 'phone'] as $n) {
            if (isset($names[$n])) {
                $e = $r($n);
                break;
            }
        }
    }
    return $e === null ? 'NULL' : "LEFT(CAST($e AS CHAR), 190)";
}

/** The SELECT list (after "SELECT") that files rows of $table into cdb_recycle_bin. */
function rb_insertSelectList(array $cols, string $ref, string $table, string $capture): string
{
    return "COALESCE(@sl_batch, CONCAT('sql-', CONNECTION_ID(), '-', UNIX_TIMESTAMP())), '" . str_replace("'", "''", $table) . "', "
        . rb_pkExpr($cols, $ref) . ', ' . rb_labelExpr($cols, $ref) . ', ' . rb_jsonExpr($cols, $ref) . ", '$capture', 'binned', "
        . "COALESCE(CONVERT_TZ(NOW(), @@session.time_zone, @sl_tz), NOW()), @sl_actor_id, "
        . "COALESCE(@sl_actor_name, CONCAT('Database: ', CURRENT_USER())), @sl_ip, @sl_uri";
}

function rb_insertHead(): string
{
    return 'INSERT INTO cdb_recycle_bin (batch_id, table_name, row_pk, label, row_data, capture, status, deleted_at, deleted_by, deleted_by_name, deleted_ip, deleted_uri)';
}

// ---------------------------------------------------------------------------
// Triggers
// ---------------------------------------------------------------------------

function rb_triggerName(string $table): string
{
    $n = 'rb_bd_' . $table;
    return strlen($n) <= 64 ? $n : substr($n, 0, 55) . '_' . substr(md5($table), 0, 8);
}

function rb_signature(array $cols): string
{
    return md5(json_encode(array_map(function ($c) {
        return [$c['name'], $c['type'], $c['key']];
    }, $cols)) . '|v1');
}

function rb_triggerSql(string $table, array $cols): string
{
    return 'CREATE TRIGGER ' . rb_q(rb_triggerName($table)) . ' BEFORE DELETE ON ' . rb_q($table) . ' FOR EACH ROW '
        . 'IF COALESCE(@sl_rb_off, 0) = 0 THEN ' . rb_insertHead() . ' VALUES (' . rb_insertSelectList($cols, 'OLD.', $table, 'trigger') . '); END IF';
}

/** Append-only guards for the log (no update, no delete) and the bin (no delete: purges keep a tombstone). */
function rb_guardTriggers(): array
{
    return [
        'rb_deletion_log_no_update' => ['cdb_deletion_log', "CREATE TRIGGER rb_deletion_log_no_update BEFORE UPDATE ON cdb_deletion_log FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Deletion log is append-only: entries cannot be changed'"],
        'rb_deletion_log_no_delete' => ['cdb_deletion_log', "CREATE TRIGGER rb_deletion_log_no_delete BEFORE DELETE ON cdb_deletion_log FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Deletion log is append-only: entries cannot be deleted'"],
        'rb_recycle_bin_no_delete' => ['cdb_recycle_bin', "CREATE TRIGGER rb_recycle_bin_no_delete BEFORE DELETE ON cdb_recycle_bin FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Recycle bin entries are never removed; purging clears the data and keeps the record'"],
    ];
}

/** Names of the rb_ triggers present now, by table. */
function rb_installedTriggers(PDO $pdo): array
{
    $out = [];
    $st = $pdo->query("SELECT TRIGGER_NAME AS n, EVENT_OBJECT_TABLE AS t FROM information_schema.TRIGGERS
        WHERE TRIGGER_SCHEMA = DATABASE() AND TRIGGER_NAME LIKE 'rb\\_%'");
    foreach ($st ? $st->fetchAll(PDO::FETCH_ASSOC) : [] as $r) {
        $out[(string) $r['n']] = (string) $r['t'];
    }
    return $out;
}

/**
 * Install or refresh the capture triggers. Returns a report:
 *   ['tables' => n, 'created' => [...], 'updated' => [...], 'dropped' => [...], 'failed' => [table => error], 'skipped' => n, 'ok' => bool]
 */
function rb_syncTriggers(bool $apply = true): array
{
    $rep = ['tables' => 0, 'present' => 0, 'created' => [], 'updated' => [], 'dropped' => [], 'failed' => [], 'skipped' => 0, 'missing' => [], 'ok' => true];
    try {
        $pdo = rb_ddlPdo();
    } catch (Throwable $e) {
        $rep['ok'] = false;
        $rep['failed']['*'] = $e->getMessage();
        return $rep;
    }
    if (!rb_ensureTables($pdo)) {
        $rep['ok'] = false;
        $rep['failed']['*'] = 'The recycle bin tables could not be created.';
        return $rep;
    }
    $have = rb_installedTriggers($pdo);
    $sigs = [];
    foreach ($pdo->query('SELECT table_name, trigger_name, signature FROM cdb_recycle_bin_triggers')->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $sigs[$r['table_name']] = $r;
    }
    $tables = $pdo->query("SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_TYPE = 'BASE TABLE' ORDER BY TABLE_NAME")->fetchAll(PDO::FETCH_COLUMN);
    $wanted = [];
    foreach ($tables as $table) {
        if (rb_isSkipped($table)) {
            $rep['skipped']++;
            continue;
        }
        $rep['tables']++;
        $name = rb_triggerName($table);
        $wanted[$name] = true;
        $cols = rb_columns($pdo, $table);
        if (!$cols) {
            continue;
        }
        $sig = rb_signature($cols);
        $isThere = isset($have[$name]);
        if ($isThere && isset($sigs[$table]) && $sigs[$table]['signature'] === $sig) {
            $rep['present']++;
            continue;
        }
        if (!$apply) {
            $rep['missing'][] = $table;
            continue;
        }
        try {
            if ($isThere) {
                $pdo->exec('DROP TRIGGER IF EXISTS ' . rb_q($name));
            }
            $pdo->exec(rb_triggerSql($table, $cols));
            $st = $pdo->prepare('REPLACE INTO cdb_recycle_bin_triggers (table_name, trigger_name, signature, installed_at) VALUES (?, ?, ?, NOW())');
            $st->execute([$table, $name, $sig]);
            $rep[$isThere ? 'updated' : 'created'][] = $table;
        } catch (Throwable $e) {
            $rep['ok'] = false;
            $rep['failed'][$table] = $e->getMessage();
            // A table without a trigger is still protected by the application capture (rb_captureDelete).
            if (count($rep['failed']) >= 3 && stripos($e->getMessage(), 'denied') !== false) {
                $rep['failed']['*'] = 'The database account may not create triggers (TRIGGER privilege). Deletes are still captured by the application; ask the database administrator to grant TRIGGER, or to run the SQL printed by scripts/recycle_bin_triggers.php.';
                break;
            }
        }
    }
    if ($apply) {
        // Tables now on the skip list, or gone: remove their capture trigger.
        foreach ($have as $name => $table) {
            if (strpos($name, 'rb_bd_') === 0 && !isset($wanted[$name])) {
                try {
                    $pdo->exec('DROP TRIGGER IF EXISTS ' . rb_q($name));
                    $pdo->prepare('DELETE FROM cdb_recycle_bin_triggers WHERE trigger_name = ?')->execute([$name]);
                    $rep['dropped'][] = $table;
                } catch (Throwable $e) {
                    $rep['failed'][$table] = $e->getMessage();
                }
            }
        }
        foreach (rb_guardTriggers() as $name => [$table, $sql]) {
            if (isset($have[$name])) {
                continue;
            }
            try {
                $pdo->exec($sql);
            } catch (Throwable $e) {
                $rep['failed'][$name] = $e->getMessage();
            }
        }
    }
    rb_triggerCache(true);
    return $rep;
}

/** Tables that have a capture trigger (cached per request). */
function rb_triggerCache(bool $reset = false): array
{
    static $set = null;
    if ($reset) {
        $set = null;
        return [];
    }
    if ($set === null) {
        $set = [];
        try {
            $pdo = rb_pdo();
            if ($pdo) {
                foreach (rb_installedTriggers($pdo) as $name => $table) {
                    if (strpos($name, 'rb_bd_') === 0) {
                        $set[strtolower($table)] = true;
                    }
                }
            }
        } catch (Throwable $e) {
            $set = [];
        }
    }
    return $set;
}

// ---------------------------------------------------------------------------
// Application capture (fallback when a table has no trigger)
// ---------------------------------------------------------------------------

/** Is this SQL a DELETE statement? Cheap check used on every execute. */
function rb_isDelete(string $sql): bool
{
    $s = ltrim($sql);
    while (strncmp($s, '/*', 2) === 0 && ($p = strpos($s, '*/')) !== false) {
        $s = ltrim(substr($s, $p + 2));
    }
    return strncasecmp($s, 'DELETE', 6) === 0 && isset($s[6]) && !ctype_alnum($s[6]) && $s[6] !== '_';
}

/**
 * Parse a DELETE into its target tables and the FROM … WHERE … tail.
 *   single:  DELETE [LOW_PRIORITY|QUICK|IGNORE] FROM tbl [[AS] alias] [WHERE …] [ORDER BY …] [LIMIT …]
 *   multi:   DELETE t1[, t2] FROM <table references> WHERE …      |   DELETE FROM t1[, t2] USING <refs> WHERE …
 * Returns ['targets' => [[table, ref]], 'tail' => 'FROM … rest'] or null when it can't be understood.
 */
function rb_parseDelete(string $sql): ?array
{
    $s = trim($sql);
    $s = preg_replace('~^/\*.*?\*/\s*~s', '', $s);
    $s = rtrim($s, "; \t\r\n");
    $id = '`?[A-Za-z0-9_$]+`?';
    $unq = function ($x) {
        return trim($x, '` ');
    };
    if (!preg_match('~^DELETE\s+(?:(?:LOW_PRIORITY|QUICK|IGNORE)\s+)*(.*)$~is', $s, $m)) {
        return null;
    }
    $rest = $m[1];
    // DELETE FROM t1, t2 USING refs WHERE …
    if (preg_match('~^FROM\s+(' . $id . '(?:\s*,\s*' . $id . ')*)\s+USING\s+(.*)$~is', $rest, $u)) {
        $names = array_map($unq, preg_split('~\s*,\s*~', trim($u[1])));
        return rb_resolveTargets($names, 'FROM ' . $u[2]);
    }
    // DELETE FROM tbl [alias] WHERE …  (single table)
    if (preg_match('~^FROM\s+(' . $id . ')(?:\s+(?:AS\s+)?(?!WHERE\b|ORDER\b|LIMIT\b|PARTITION\b)(' . $id . '))?(\s+.*)?$~is', $rest, $f)) {
        $table = $unq($f[1]);
        $alias = isset($f[2]) && $f[2] !== '' ? $unq($f[2]) : '';
        $tail = 'FROM ' . rb_q($table) . ($alias !== '' ? ' ' . rb_q($alias) : '') . ($f[3] ?? '');
        if (preg_match('~^\s*,~', (string) ($f[3] ?? ''))) {
            return null;
        }
        return ['targets' => [[$table, $alias !== '' ? $alias : $table]], 'tail' => $tail, 'single' => true];
    }
    // DELETE t1[, t2] FROM refs WHERE …
    if (preg_match('~^(' . $id . '(?:\.\*)?(?:\s*,\s*' . $id . '(?:\.\*)?)*)\s+FROM\s+(.*)$~is', $rest, $mm)) {
        $names = array_map(function ($x) use ($unq) {
            return $unq(preg_replace('~\.\*$~', '', $x));
        }, preg_split('~\s*,\s*~', trim($mm[1])));
        return rb_resolveTargets($names, 'FROM ' . $mm[2]);
    }
    return null;
}

/** Map multi-table DELETE targets (names or aliases) to real tables using the FROM clause. */
function rb_resolveTargets(array $names, string $tail): ?array
{
    $aliases = [];
    // tbl [AS] alias, after FROM / JOIN / comma
    if (preg_match_all('~(?:FROM|JOIN|,)\s+`?([A-Za-z0-9_$]+)`?(?:\s+(?:AS\s+)?`?(?!ON\b|WHERE\b|INNER\b|LEFT\b|RIGHT\b|JOIN\b|STRAIGHT_JOIN\b|CROSS\b|USING\b|NATURAL\b)([A-Za-z0-9_$]+)`?)?~i', $tail, $all, PREG_SET_ORDER)) {
        foreach ($all as $a) {
            $aliases[strtolower($a[1])] = $a[1];
            if (!empty($a[2])) {
                $aliases[strtolower($a[2])] = $a[1];
            }
        }
    }
    $targets = [];
    foreach ($names as $n) {
        $real = $aliases[strtolower($n)] ?? null;
        if ($real === null) {
            return null;
        }
        $targets[] = [$real, $n];
    }
    return ['targets' => $targets, 'tail' => $tail, 'single' => false];
}

/**
 * Called by Conexion::cdp_execute() before a DELETE runs. Copies the rows the
 * statement will remove into the bin for every target table that has no
 * capture trigger. Returns false when a copy was needed and failed: the caller
 * then refuses the DELETE.
 *
 * When rows are copied, a guard is opened first (a transaction, or a savepoint
 * inside the caller's transaction) and handed back in $guard: the caller runs
 * the DELETE and then calls rb_endGuard(), which keeps the copy only if the
 * DELETE succeeded. So a DELETE that fails never leaves a phantom bin entry.
 *
 * @param array $binds list of [param, value, PDO type] exactly as bound on the DELETE
 */
function rb_captureDelete(PDO $pdo, string $sql, array $binds, ?array &$guard = null): bool
{
    $guard = null;
    try {
        $p = rb_parseDelete($sql);
        if ($p === null) {
            // Unknown shape: only a problem if it might touch a captured table.
            if (preg_match_all('~`?((?:cdb|cm)_[A-Za-z0-9_]+)`?~', $sql, $mm)) {
                foreach (array_unique($mm[1]) as $t) {
                    if (!rb_isSkipped($t) && !isset(rb_triggerCache()[strtolower($t)])) {
                        error_log('RECYCLE_BIN: DELETE not understood, rows of ' . $t . ' were not copied to the bin: ' . mb_substr(preg_replace('~\s+~', ' ', $sql), 0, 300));
                        break;
                    }
                }
            }
            return true;
        }
        $todo = [];
        foreach ($p['targets'] as [$table, $ref]) {
            if (rb_isSkipped($table) || isset(rb_triggerCache()[strtolower($table)])) {
                continue;
            }
            $todo[] = [$table, $ref];
        }
        if (!$todo) {
            return true;
        }
        if (!rb_ensureTables($pdo)) {
            error_log('RECYCLE_BIN: bin tables missing inside a transaction; DELETE refused. Run migrations/2026_12_21_recycle_bin.sql.');
            return false;
        }
        $off = $pdo->query('SELECT COALESCE(@sl_rb_off, 0)');
        if ($off && (int) $off->fetchColumn() === 1) {
            return true; // a purge is running: these rows are meant to go
        }
        $guard = rb_beginGuard($pdo);
        if ($guard === null) {
            error_log('RECYCLE_BIN: could not open a transaction for the capture; DELETE refused.');
            return false;
        }
        foreach ($todo as [$table, $ref]) {
            $cols = rb_columns($pdo, $table);
            if (!$cols) {
                continue;
            }
            $tail = $p['tail'];
            $distinct = $p['single'] ? '' : 'DISTINCT ';
            $ins = rb_insertHead() . ' SELECT ' . $distinct . rb_insertSelectList($cols, rb_q($ref) . '.', $table, 'app') . ' ' . $tail;
            $st = $pdo->prepare($ins);
            if (!$st) {
                error_log('RECYCLE_BIN: could not prepare capture for ' . $table);
                rb_endGuard($pdo, $guard, false);
                return false;
            }
            foreach ($binds as [$param, $value, $type]) {
                if (is_string($param) && strpos($ins, $param) === false) {
                    continue;
                }
                $st->bindValue($param, $value, $type);
            }
            if (!$st->execute()) {
                $err = $st->errorInfo();
                error_log('RECYCLE_BIN: capture failed for ' . $table . ': ' . ($err[2] ?? 'unknown') . '; DELETE refused.');
                rb_endGuard($pdo, $guard, false);
                return false;
            }
        }
        return true;
    } catch (Throwable $e) {
        error_log('RECYCLE_BIN: capture error, DELETE refused: ' . $e->getMessage());
        rb_endGuard($pdo, $guard, false);
        return false;
    }
}

/** Open a transaction, or a savepoint when the caller already has one. */
function rb_beginGuard(PDO $pdo): ?array
{
    static $n = 0;
    try {
        if ($pdo->inTransaction()) {
            $name = 'rb_guard_' . (++$n);
            if ($pdo->exec('SAVEPOINT ' . $name) === false) {
                return null;
            }
            return ['savepoint' => $name];
        }
        return $pdo->beginTransaction() ? ['tx' => true] : null;
    } catch (Throwable $e) {
        return null;
    }
}

/** Close a guard from rb_beginGuard(): keep the copy if the DELETE worked, drop it if not. */
function rb_endGuard(PDO $pdo, ?array &$guard, bool $ok): void
{
    if ($guard === null) {
        return;
    }
    try {
        if (isset($guard['savepoint'])) {
            $pdo->exec(($ok ? 'RELEASE SAVEPOINT ' : 'ROLLBACK TO SAVEPOINT ') . $guard['savepoint']);
        } elseif ($pdo->inTransaction()) {
            $ok ? $pdo->commit() : $pdo->rollBack();
        }
    } catch (Throwable $e) {
        error_log('RECYCLE_BIN guard: ' . $e->getMessage());
    }
    $guard = null;
}

// ---------------------------------------------------------------------------
// Soft deletes (shipments flagged is_deleted = 1)
// ---------------------------------------------------------------------------

/**
 * File a soft-deleted record in the bin. $prev holds what restoring must put
 * back (e.g. ['status_courier' => 3]).
 */
function rb_softDelete(string $table, $pk, string $label, array $prev = [], string $reason = ''): void
{
    try {
        $pdo = rb_pdo();
        if (!$pdo || !rb_ensureTables($pdo)) {
            return;
        }
        $a = rb_actor();
        $st = $pdo->prepare('INSERT INTO cdb_recycle_bin (batch_id, table_name, row_pk, label, row_data, capture, status, deleted_at, deleted_by, deleted_by_name, deleted_ip, deleted_uri, reason)
            VALUES (?, ?, ?, ?, ?, \'soft\', \'binned\', ?, ?, ?, ?, ?, ?)');
        $st->execute([rb_batchId(), $table, (string) $pk, mb_substr($label, 0, 190), json_encode(['__soft' => true, 'prev' => $prev], JSON_UNESCAPED_UNICODE),
            rb_now(), $a['id'] ?: null, mb_substr($a['name'], 0, 150), mb_substr(rb_ip(), 0, 45), rb_uri(), $reason !== '' ? mb_substr($reason, 0, 500) : null]);
    } catch (Throwable $e) {
        error_log('RECYCLE_BIN soft: ' . $e->getMessage());
    }
}

/** Shipments soft-deleted before the bin existed: file them once so they can be restored or purged too. */
function rb_backfillSoftDeleted(): int
{
    try {
        $pdo = rb_pdo();
        if (!$pdo || !rb_ensureTables($pdo) || $pdo->inTransaction()) {
            return 0;
        }
        $has = $pdo->query("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_add_order' AND COLUMN_NAME = 'is_deleted'");
        if (!$has || (int) $has->fetchColumn() === 0) {
            return 0;
        }
        return (int) $pdo->exec("INSERT INTO cdb_recycle_bin (batch_id, table_name, row_pk, label, row_data, capture, status, deleted_at, deleted_by_name, reason)
            SELECT CONCAT('legacy-', o.order_id), 'cdb_add_order', CAST(o.order_id AS CHAR), LEFT(CONCAT(COALESCE(o.order_prefix, ''), o.order_no), 190),
                   '{\"__soft\":true,\"prev\":{}}', 'soft', 'binned',
                   COALESCE((SELECT MAX(t.t_date) FROM cdb_courier_track t WHERE t.order_id = o.order_id), o.order_date, NOW()),
                   'Before the recycle bin', 'Deleted before the recycle bin was introduced'
            FROM cdb_add_order o
            WHERE o.is_deleted = 1
              AND NOT EXISTS (SELECT 1 FROM cdb_recycle_bin b WHERE b.table_name = 'cdb_add_order' AND b.row_pk = CAST(o.order_id AS CHAR) AND b.capture = 'soft' AND b.status = 'binned')");
    } catch (Throwable $e) {
        error_log('RECYCLE_BIN backfill: ' . $e->getMessage());
        return 0;
    }
}

// ---------------------------------------------------------------------------
// Deletion log (append-only)
// ---------------------------------------------------------------------------

/**
 * Write one event: deleted | cancelled | restored | purged.
 * $o: module, entity_type, entity_id, entity_label, summary, batch_id, rows, reason, details (array)
 */
function rb_logEvent(string $event, array $o = []): void
{
    try {
        $pdo = rb_pdo();
        if (!$pdo || !rb_ensureTables($pdo)) {
            return;
        }
        $a = rb_actor();
        $clip = function ($v, $n) {
            $v = (string) $v;
            return $v === '' ? null : mb_substr($v, 0, $n);
        };
        $endpoint = function_exists('cdp_activityEndpoint') ? cdp_activityEndpoint() : rb_uri();
        $st = $pdo->prepare('INSERT INTO cdb_deletion_log (created_at, event, module, entity_type, entity_id, entity_label, summary, batch_id, rows_count, actor_id, actor_name, role_name, ip, endpoint, reason, details)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $st->execute([rb_now(), $event, $clip($o['module'] ?? '', 60), $clip($o['entity_type'] ?? '', 60), $clip($o['entity_id'] ?? '', 64),
            $clip($o['entity_label'] ?? '', 190), $clip($o['summary'] ?? '', 500), $clip($o['batch_id'] ?? '', 40), (int) ($o['rows'] ?? 0),
            $a['id'] ?: null, $clip($a['name'], 150), $clip($a['role'], 100), $clip(rb_ip(), 45), $clip($endpoint, 190), $clip($o['reason'] ?? '', 500),
            !empty($o['details']) ? json_encode($o['details'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null]);
    } catch (Throwable $e) {
        error_log('RECYCLE_BIN log: ' . $e->getMessage());
    }
}

/**
 * Hook from cdp_activityLog(): every delete and every cancellation the app
 * records also lands in the deletion log, tied to this request's bin batch.
 */
function rb_fromActivity(array $o): void
{
    $verb = strtolower((string) ($o['verb'] ?? ''));
    $action = strtolower((string) ($o['action'] ?? ''));
    $status = strtolower((string) ($o['status_name'] ?? ''));
    $summary = (string) ($o['summary'] ?? '');
    $event = null;
    if ($verb === 'cancel' || preg_match('~(^|[._])(cancel|cancelled|void|voided)($|[._])~', $action) || strpos($status, 'cancel') !== false
        || preg_match('~^(cancel|void)~i', $summary)) {
        $event = 'cancelled';
    } elseif (in_array($verb, ['delete', 'remove'], true) || preg_match('~(^|[._])(delete|deleted|remove|removed|purge)($|[._])~', $action)) {
        $event = 'deleted';
    }
    if ($event === null || ($o['outcome'] ?? 'success') !== 'success' || strpos($action, 'recycle_bin.') === 0) {
        return;
    }
    rb_logEvent($event, [
        'module' => $o['module'] ?? '', 'entity_type' => $o['entity_type'] ?? '', 'entity_id' => (string) ($o['entity_id'] ?? ''),
        'entity_label' => $o['entity_label'] ?? '', 'summary' => $summary, 'batch_id' => $event === 'deleted' ? rb_batchId() : '',
        'reason' => (string) (($o['meta']['reason'] ?? '') ?: ($_POST['reason'] ?? $_POST['message'] ?? $_POST['reason_cancel'] ?? '')),
    ]);
}

// ---------------------------------------------------------------------------
// Who may do what
// ---------------------------------------------------------------------------

function rb_canView($user): bool
{
    return is_object($user) && !empty($user->logged_in) && $user->cdp_hasPermission('view_recycle_bin') && rb_isStaff($user);
}

function rb_canRestore($user): bool
{
    return rb_canView($user) && $user->cdp_hasPermission('restore_recycle_bin');
}

/**
 * Permanent deletion: admin rank only (Developer, Super admin, Administrator)
 * AND the purge permission, so a permission granted to a lower role by
 * mistake can never let it destroy data. Super admins always pass.
 */
function rb_canPurge($user): bool
{
    if (!rb_canView($user)) {
        return false;
    }
    if (!function_exists('cdp_roleRankById')) {
        require_once __DIR__ . '/rbac.php';
    }
    $rank = cdp_roleRankById((int) $user->userlevel);
    if ($rank >= 4) {
        return true;
    }
    return $rank >= 3 && $user->cdp_hasPermission('purge_recycle_bin');
}

function rb_isStaff($user): bool
{
    if (!function_exists('cdp_roleHasFlag')) {
        require_once __DIR__ . '/rbac.php';
    }
    $lvl = (int) $user->userlevel;
    return !(cdp_roleHasFlag($lvl, 'is_client') || $lvl === 1 || cdp_roleHasFlag($lvl, 'is_driver') || $lvl === 3);
}

/** Agency-restricted staff see only what they deleted themselves. */
function rb_scopeSql($user, string $alias = 'b'): string
{
    if (!function_exists('cdp_roleRankById')) {
        require_once __DIR__ . '/rbac.php';
    }
    if (cdp_roleRankById((int) $user->userlevel) >= 3) {
        return '';
    }
    return ' AND ' . $alias . '.deleted_by = ' . (int) $user->uid;
}

// ---------------------------------------------------------------------------
// Reading the bin
// ---------------------------------------------------------------------------

/**
 * Entries grouped by batch (one user action), newest first.
 * $f: status (binned|restored|purged|all), q, table, actor, from, to, page, per
 */
function rb_listBatches($user, array $f): array
{
    $pdo = rb_pdo();
    if (!$pdo || !rb_ensureTables($pdo)) {
        return ['rows' => [], 'total' => 0];
    }
    $where = ['1=1'];
    $bind = [];
    $status = $f['status'] ?? 'binned';
    if (in_array($status, ['binned', 'restored', 'purged'], true)) {
        $where[] = 'b.status = :st';
        $bind[':st'] = $status;
    }
    if (($f['q'] ?? '') !== '') {
        $where[] = '(b.label LIKE :q OR b.row_pk = :qe OR b.deleted_by_name LIKE :q OR b.reason LIKE :q OR b.batch_id = :qe)';
        $bind[':q'] = '%' . $f['q'] . '%';
        $bind[':qe'] = $f['q'];
    }
    if (($f['table'] ?? '') !== '') {
        $where[] = 'b.batch_id IN (SELECT x.batch_id FROM cdb_recycle_bin x WHERE x.table_name = :tb)';
        $bind[':tb'] = $f['table'];
    }
    if ((int) ($f['actor'] ?? 0) > 0) {
        $where[] = 'b.deleted_by = :ac';
        $bind[':ac'] = (int) $f['actor'];
    }
    if (($f['from'] ?? '') !== '') {
        $where[] = 'b.deleted_at >= :fr';
        $bind[':fr'] = $f['from'] . ' 00:00:00';
    }
    if (($f['to'] ?? '') !== '') {
        $where[] = 'b.deleted_at <= :to';
        $bind[':to'] = $f['to'] . ' 23:59:59';
    }
    $w = implode(' AND ', $where) . rb_scopeSql($user);
    $per = max(10, min(100, (int) ($f['per'] ?? 25)));
    $page = max(1, (int) ($f['page'] ?? 1));
    $st = $pdo->prepare("SELECT COUNT(DISTINCT b.batch_id, b.status) FROM cdb_recycle_bin b WHERE $w");
    $st->execute($bind);
    $total = (int) $st->fetchColumn();
    $st = $pdo->prepare("SELECT b.batch_id, b.status, COUNT(*) AS n, MIN(b.id) AS first_id, MAX(b.deleted_at) AS deleted_at,
            MAX(b.deleted_by) AS deleted_by, MAX(b.deleted_by_name) AS deleted_by_name, MAX(b.deleted_ip) AS deleted_ip, MAX(b.deleted_uri) AS deleted_uri,
            MAX(b.reason) AS reason, MAX(b.capture) AS capture,
            GROUP_CONCAT(DISTINCT b.table_name ORDER BY b.table_name SEPARATOR ',') AS tables,
            MAX(b.restored_at) AS restored_at, MAX(b.restored_by_name) AS restored_by_name,
            MAX(b.purged_at) AS purged_at, MAX(b.purged_by_name) AS purged_by_name, MAX(b.purge_reason) AS purge_reason
        FROM cdb_recycle_bin b WHERE $w
        GROUP BY b.batch_id, b.status ORDER BY MAX(b.deleted_at) DESC, MIN(b.id) DESC LIMIT $per OFFSET " . (($page - 1) * $per));
    $st->execute($bind);
    $rows = $st->fetchAll(PDO::FETCH_ASSOC);
    // Name each batch after its main record.
    $ids = array_column($rows, 'batch_id');
    $items = [];
    if ($ids) {
        $in = implode(',', array_fill(0, count($ids), '?'));
        $q = $pdo->prepare("SELECT id, batch_id, status, table_name, row_pk, label, capture FROM cdb_recycle_bin WHERE batch_id IN ($in) ORDER BY id");
        $q->execute($ids);
        foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $it) {
            $items[$it['batch_id'] . '|' . $it['status']][] = $it;
        }
    }
    $main = array_flip(rb_mainTables());
    foreach ($rows as &$r) {
        $list = $items[$r['batch_id'] . '|' . $r['status']] ?? [];
        usort($list, function ($a, $b) use ($main) {
            $pa = $main[$a['table_name']] ?? 999;
            $pb = $main[$b['table_name']] ?? 999;
            return $pa <=> $pb ?: ((int) $a['id'] <=> (int) $b['id']);
        });
        $head = $list[0] ?? null;
        $r['main_table'] = $head ? $head['table_name'] : '';
        $r['type'] = $head ? rb_tableLabel($head['table_name']) : '';
        $r['label'] = $head ? (($head['label'] ?? '') !== '' ? $head['label'] : ('#' . $head['row_pk'])) : '';
        $r['soft'] = $head && $head['capture'] === 'soft';
        $counts = [];
        foreach ($list as $it) {
            $counts[$it['table_name']] = ($counts[$it['table_name']] ?? 0) + 1;
        }
        $r['parts'] = [];
        foreach ($counts as $t => $n) {
            $r['parts'][] = ['table' => $t, 'label' => rb_tableLabel($t), 'n' => $n];
        }
    }
    unset($r);
    return ['rows' => $rows, 'total' => $total, 'page' => $page, 'per' => $per];
}

/** Every row of one batch, with its data decoded for display. */
function rb_batchDetail($user, string $batch, string $status = 'binned'): array
{
    $pdo = rb_pdo();
    if (!$pdo || !rb_ensureTables($pdo)) {
        return [];
    }
    $st = $pdo->prepare('SELECT * FROM cdb_recycle_bin b WHERE b.batch_id = ? AND b.status = ?' . rb_scopeSql($user) . ' ORDER BY b.id');
    $st->execute([$batch, $status]);
    $out = [];
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $data = $r['row_data'] !== null ? json_decode((string) $r['row_data'], true) : null;
        if (is_array($data)) {
            unset($data['__b64'], $data['__geo']);
            foreach ($data as $k => $v) {
                if (function_exists('cdp_activityIsSecret') && cdp_activityIsSecret($k)) {
                    $data[$k] = '••••••';
                } elseif (is_string($v) && mb_strlen($v) > 400) {
                    $data[$k] = mb_substr($v, 0, 400) . '…';
                } elseif (is_array($v)) {
                    $data[$k] = json_encode($v, JSON_UNESCAPED_UNICODE);
                }
            }
        }
        $out[] = ['id' => (int) $r['id'], 'table' => $r['table_name'], 'type' => rb_tableLabel($r['table_name']), 'pk' => $r['row_pk'],
            'label' => $r['label'], 'capture' => $r['capture'], 'data' => $data];
    }
    return $out;
}

// ---------------------------------------------------------------------------
// Restore
// ---------------------------------------------------------------------------

/** SQL expression reading column $col back out of cdb_recycle_bin.row_data. */
function rb_restoreExpr(string $col, string $type, bool $b64, bool $geo): string
{
    $path = "'$.\"" . str_replace(["'", '"', '\\'], ["''", '\\"', '\\\\'], $col) . "\"'";
    $v = "JSON_UNQUOTE(JSON_EXTRACT(row_data, $path))";
    $isNull = "(JSON_EXTRACT(row_data, $path) IS NULL OR JSON_TYPE(JSON_EXTRACT(row_data, $path)) = 'NULL')";
    if ($b64) {
        $v = "FROM_BASE64($v)";
    } elseif ($geo) {
        $v = "ST_GeomFromText($v)";
    }
    return "IF($isNull, NULL, $v)";
}

/**
 * Put every row of a batch back. All or nothing: if any row can't go back
 * (its id is in use again, its table is gone) nothing is restored.
 * Returns ['ok' => bool, 'message' => string, 'rows' => n]
 */
function rb_restoreBatch($user, string $batch): array
{
    if (!rb_canRestore($user)) {
        return ['ok' => false, 'message' => 'You do not have permission to restore from the recycle bin.'];
    }
    $pdo = rb_pdo();
    if (!$pdo || !rb_ensureTables($pdo)) {
        return ['ok' => false, 'message' => 'The recycle bin is not available.'];
    }
    $st = $pdo->prepare("SELECT * FROM cdb_recycle_bin b WHERE b.batch_id = ? AND b.status = 'binned'" . rb_scopeSql($user) . ' ORDER BY b.id');
    $st->execute([$batch]);
    $rows = $st->fetchAll(PDO::FETCH_ASSOC);
    if (!$rows) {
        return ['ok' => false, 'message' => 'Nothing to restore: the entry is no longer in the bin.'];
    }
    $prevErr = $pdo->getAttribute(PDO::ATTR_ERRMODE);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $a = rb_actor();
    $main = null;
    $mainRank = 999;
    try {
        $pdo->beginTransaction();
        $pdo->exec('SET @rb_fk = @@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS = 0');
        foreach ($rows as $r) {
            $table = (string) $r['table_name'];
            if ($r['capture'] === 'soft') {
                rb_restoreSoft($pdo, $r);
            } else {
                $cols = rb_columns($pdo, $table);
                if (!$cols) {
                    throw new RuntimeException(rb_tableLabel($table) . ': its table no longer exists.');
                }
                $data = json_decode((string) $r['row_data'], true);
                if (!is_array($data)) {
                    throw new RuntimeException(rb_tableLabel($table) . ' #' . $r['row_pk'] . ': the saved copy is unreadable.');
                }
                $b64 = array_flip((array) ($data['__b64'] ?? []));
                $geo = array_flip((array) ($data['__geo'] ?? []));
                $names = [];
                $exprs = [];
                foreach ($cols as $c) {
                    if (!array_key_exists($c['name'], $data) || strpos($c['extra'], 'generated') !== false) {
                        continue; // a column added since the delete keeps its default; generated columns compute themselves
                    }
                    $names[] = rb_q($c['name']);
                    $exprs[] = rb_restoreExpr($c['name'], $c['type'], isset($b64[$c['name']]), isset($geo[$c['name']]));
                }
                if (!$names) {
                    throw new RuntimeException(rb_tableLabel($table) . ': no matching columns to restore.');
                }
                try {
                    $ins = $pdo->prepare('INSERT INTO ' . rb_q($table) . ' (' . implode(', ', $names) . ') SELECT ' . implode(', ', $exprs) . ' FROM cdb_recycle_bin WHERE id = ?');
                    $ins->execute([(int) $r['id']]);
                } catch (PDOException $e) {
                    $msg = $e->getMessage();
                    if (strpos($msg, '1062') !== false || stripos($msg, 'Duplicate') !== false) {
                        throw new RuntimeException(rb_tableLabel($table) . ' ' . ($r['label'] ?: '#' . $r['row_pk']) . ' cannot be restored: a record with the same ID or number exists again.');
                    }
                    throw $e;
                }
            }
            $rank = array_search($table, rb_mainTables(), true);
            $rank = $rank === false ? 999 : $rank;
            if ($main === null || $rank < $mainRank) {
                $main = $r;
                $mainRank = $rank;
            }
        }
        $up = $pdo->prepare("UPDATE cdb_recycle_bin SET status = 'restored', restored_at = ?, restored_by = ?, restored_by_name = ? WHERE batch_id = ? AND status = 'binned'");
        $up->execute([rb_now(), $a['id'] ?: null, mb_substr($a['name'], 0, 150), $batch]);
        $pdo->exec('SET FOREIGN_KEY_CHECKS = COALESCE(@rb_fk, 1)');
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $pdo->exec('SET FOREIGN_KEY_CHECKS = COALESCE(@rb_fk, 1)');
        $pdo->setAttribute(PDO::ATTR_ERRMODE, $prevErr);
        $msg = $e instanceof RuntimeException ? $e->getMessage() : 'The entry could not be restored. Nothing was changed.';
        if (!($e instanceof RuntimeException)) {
            error_log('RECYCLE_BIN restore ' . $batch . ': ' . $e->getMessage());
        }
        return ['ok' => false, 'message' => $msg];
    }
    $pdo->setAttribute(PDO::ATTR_ERRMODE, $prevErr);
    $label = $main ? (rb_tableLabel($main['table_name']) . ' ' . ($main['label'] ?: '#' . $main['row_pk'])) : $batch;
    rb_logEvent('restored', ['module' => 'recycle_bin', 'entity_type' => $main['table_name'] ?? '', 'entity_id' => $main['row_pk'] ?? '',
        'entity_label' => $main['label'] ?? '', 'summary' => 'Restored ' . $label . (count($rows) > 1 ? ' and ' . (count($rows) - 1) . ' related row(s)' : ''),
        'batch_id' => $batch, 'rows' => count($rows),
        'details' => ['deleted_at' => $rows[0]['deleted_at'], 'deleted_by' => $rows[0]['deleted_by_name']]]);
    if (function_exists('cdp_activityLog')) {
        cdp_activityLog(['module' => 'system', 'verb' => 'restore', 'action' => 'recycle_bin.restore', 'label' => 'Recycle bin · Restore',
            'summary' => 'Restored ' . $label . ' from the recycle bin', 'entity_type' => $main['table_name'] ?? 'recycle_bin', 'entity_id' => (string) ($main['row_pk'] ?? ''),
            'entity_label' => (string) ($main['label'] ?? '')]);
    }
    return ['ok' => true, 'message' => 'Restored ' . $label . '.', 'rows' => count($rows)];
}

/** Undo a soft delete: clear is_deleted and put the status back. */
function rb_restoreSoft(PDO $pdo, array $r): void
{
    if ($r['table_name'] !== 'cdb_add_order') {
        throw new RuntimeException('Unknown soft-deleted record type.');
    }
    $id = (int) $r['row_pk'];
    $data = json_decode((string) $r['row_data'], true) ?: [];
    $prev = (int) ($data['prev']['status_courier'] ?? 0);
    if ($prev <= 0 || $prev === 21) {
        // Older entries: the last status before it was cancelled.
        $q = $pdo->prepare('SELECT status_courier FROM cdb_courier_track WHERE order_id = ? AND status_courier NOT IN (21) ORDER BY t_date DESC, id DESC LIMIT 1');
        try {
            $q->execute([$id]);
            $prev = (int) $q->fetchColumn();
        } catch (Throwable $e) {
            $prev = 0;
        }
    }
    $exists = $pdo->prepare('SELECT order_id FROM cdb_add_order WHERE order_id = ?');
    $exists->execute([$id]);
    if (!$exists->fetchColumn()) {
        throw new RuntimeException('Shipment ' . ($r['label'] ?: '#' . $id) . ' no longer exists and cannot be restored.');
    }
    if ($prev > 0) {
        $up = $pdo->prepare('UPDATE cdb_add_order SET is_deleted = 0, status_courier = ? WHERE order_id = ?');
        $up->execute([$prev, $id]);
    } else {
        $up = $pdo->prepare('UPDATE cdb_add_order SET is_deleted = 0 WHERE order_id = ?');
        $up->execute([$id]);
    }
}

// ---------------------------------------------------------------------------
// Permanent deletion
// ---------------------------------------------------------------------------

/**
 * Permanently delete a batch. The saved copy is cleared; the entry stays as a
 * record (what it was, who deleted it, who purged it, when and why).
 */
function rb_purgeBatch($user, string $batch, string $reason): array
{
    if (!rb_canPurge($user)) {
        return ['ok' => false, 'message' => 'Only a Developer, Super admin or Administrator can delete permanently.'];
    }
    $reason = trim($reason);
    if (mb_strlen($reason) < 3) {
        return ['ok' => false, 'message' => 'Give a reason for deleting permanently.'];
    }
    $pdo = rb_pdo();
    if (!$pdo || !rb_ensureTables($pdo)) {
        return ['ok' => false, 'message' => 'The recycle bin is not available.'];
    }
    $st = $pdo->prepare("SELECT * FROM cdb_recycle_bin b WHERE b.batch_id = ? AND b.status = 'binned' ORDER BY b.id");
    $st->execute([$batch]);
    $rows = $st->fetchAll(PDO::FETCH_ASSOC);
    if (!$rows) {
        return ['ok' => false, 'message' => 'Nothing to delete: the entry is no longer in the bin.'];
    }
    $a = rb_actor();
    $prevErr = $pdo->getAttribute(PDO::ATTR_ERRMODE);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    try {
        $pdo->beginTransaction();
        // Rows a purge removes are meant to go: the triggers stand down for this connection.
        $pdo->exec('SET @sl_rb_off = 1');
        foreach ($rows as $r) {
            if ($r['capture'] === 'soft') {
                rb_purgeSoft($pdo, $r);
            }
        }
        $up = $pdo->prepare("UPDATE cdb_recycle_bin SET status = 'purged', row_data = NULL, purged_at = ?, purged_by = ?, purged_by_name = ?, purge_reason = ?
            WHERE batch_id = ? AND status = 'binned'");
        $up->execute([rb_now(), $a['id'] ?: null, mb_substr($a['name'], 0, 150), mb_substr($reason, 0, 500), $batch]);
        $pdo->exec('SET @sl_rb_off = 0');
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $pdo->exec('SET @sl_rb_off = 0');
        $pdo->setAttribute(PDO::ATTR_ERRMODE, $prevErr);
        $msg = $e instanceof RuntimeException ? $e->getMessage() : 'The entry could not be deleted permanently. Nothing was changed.';
        if (!($e instanceof RuntimeException)) {
            error_log('RECYCLE_BIN purge ' . $batch . ': ' . $e->getMessage());
        }
        return ['ok' => false, 'message' => $msg];
    }
    $pdo->setAttribute(PDO::ATTR_ERRMODE, $prevErr);
    $mainT = array_flip(rb_mainTables());
    usort($rows, function ($x, $y) use ($mainT) {
        return ($mainT[$x['table_name']] ?? 999) <=> ($mainT[$y['table_name']] ?? 999);
    });
    $m = $rows[0];
    $label = rb_tableLabel($m['table_name']) . ' ' . ($m['label'] ?: '#' . $m['row_pk']);
    $tables = [];
    foreach ($rows as $r) {
        $tables[$r['table_name']] = ($tables[$r['table_name']] ?? 0) + 1;
    }
    rb_logEvent('purged', ['module' => 'recycle_bin', 'entity_type' => $m['table_name'], 'entity_id' => $m['row_pk'], 'entity_label' => $m['label'] ?? '',
        'summary' => 'Permanently deleted ' . $label . (count($rows) > 1 ? ' and ' . (count($rows) - 1) . ' related row(s)' : ''),
        'batch_id' => $batch, 'rows' => count($rows), 'reason' => $reason,
        'details' => ['deleted_at' => $m['deleted_at'], 'deleted_by' => $m['deleted_by_name'], 'tables' => $tables]]);
    if (function_exists('cdp_activityLog')) {
        cdp_activityLog(['module' => 'system', 'verb' => 'delete', 'action' => 'recycle_bin.purge', 'label' => 'Recycle bin · Delete permanently',
            'summary' => 'Permanently deleted ' . $label . ' from the recycle bin', 'entity_type' => $m['table_name'], 'entity_id' => (string) $m['row_pk'],
            'entity_label' => (string) ($m['label'] ?? ''), 'meta' => ['reason' => $reason, 'batch' => $batch]]);
    }
    return ['ok' => true, 'message' => 'Permanently deleted ' . $label . '.', 'rows' => count($rows)];
}

/** A soft-deleted shipment is removed for real (with its items, addresses, history and files). */
function rb_purgeSoft(PDO $pdo, array $r): void
{
    if ($r['table_name'] !== 'cdb_add_order') {
        return;
    }
    $id = (int) $r['row_pk'];
    $chk = $pdo->prepare('SELECT is_deleted FROM cdb_add_order WHERE order_id = ?');
    $chk->execute([$id]);
    $flag = $chk->fetchColumn();
    if ($flag === false) {
        return; // already gone
    }
    if ((int) $flag !== 1) {
        throw new RuntimeException('Shipment ' . ($r['label'] ?: '#' . $id) . ' is in use again and was not deleted.');
    }
    $tbl = function ($t) use ($pdo) {
        $s = $pdo->prepare('SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?');
        $s->execute([$t]);
        return (int) $s->fetchColumn() > 0;
    };
    if ($tbl('cdb_charges_order')) {
        $pay = $pdo->prepare('SELECT COUNT(*) FROM cdb_charges_order WHERE order_id = ?');
        $pay->execute([$id]);
        if ((int) $pay->fetchColumn() > 0) {
            throw new RuntimeException('Shipment ' . ($r['label'] ?: '#' . $id) . ' has payments recorded against it. Reverse them in Accounts Receivable first; it stays in the bin.');
        }
    }
    foreach (['cdb_add_order_item', 'cdb_address_shipments', 'cdb_courier_track', 'cdb_order_files', 'cdb_order_user_history'] as $t) {
        if ($tbl($t)) {
            $pdo->prepare('DELETE FROM ' . rb_q($t) . ' WHERE order_id = ?')->execute([$id]);
        }
    }
    $pdo->prepare('DELETE FROM cdb_add_order WHERE order_id = ? AND is_deleted = 1')->execute([$id]);
}

// ---------------------------------------------------------------------------
// Log + stats for the page
// ---------------------------------------------------------------------------

function rb_listLog($user, array $f): array
{
    $pdo = rb_pdo();
    if (!$pdo || !rb_ensureTables($pdo)) {
        return ['rows' => [], 'total' => 0];
    }
    $where = ['1=1'];
    $bind = [];
    if (in_array($f['event'] ?? '', ['deleted', 'cancelled', 'restored', 'purged'], true)) {
        $where[] = 'l.event = :ev';
        $bind[':ev'] = $f['event'];
    }
    if (($f['q'] ?? '') !== '') {
        $where[] = '(l.entity_label LIKE :q OR l.summary LIKE :q OR l.actor_name LIKE :q OR l.reason LIKE :q OR l.entity_id = :qe)';
        $bind[':q'] = '%' . $f['q'] . '%';
        $bind[':qe'] = $f['q'];
    }
    if (($f['from'] ?? '') !== '') {
        $where[] = 'l.created_at >= :fr';
        $bind[':fr'] = $f['from'] . ' 00:00:00';
    }
    if (($f['to'] ?? '') !== '') {
        $where[] = 'l.created_at <= :to';
        $bind[':to'] = $f['to'] . ' 23:59:59';
    }
    if (!function_exists('cdp_roleRankById')) {
        require_once __DIR__ . '/rbac.php';
    }
    if (cdp_roleRankById((int) $user->userlevel) < 3) {
        $where[] = 'l.actor_id = ' . (int) $user->uid;
    }
    $w = implode(' AND ', $where);
    $per = max(10, min(200, (int) ($f['per'] ?? 50)));
    $page = max(1, (int) ($f['page'] ?? 1));
    $st = $pdo->prepare("SELECT COUNT(*) FROM cdb_deletion_log l WHERE $w");
    $st->execute($bind);
    $total = (int) $st->fetchColumn();
    $st = $pdo->prepare("SELECT l.* FROM cdb_deletion_log l WHERE $w ORDER BY l.created_at DESC, l.id DESC LIMIT $per OFFSET " . (($page - 1) * $per));
    $st->execute($bind);
    return ['rows' => $st->fetchAll(PDO::FETCH_ASSOC), 'total' => $total, 'page' => $page, 'per' => $per];
}

function rb_stats($user): array
{
    $pdo = rb_pdo();
    $out = ['binned' => 0, 'binned_rows' => 0, 'restored' => 0, 'purged' => 0, 'cancelled_30' => 0, 'deleted_30' => 0, 'oldest' => null];
    if (!$pdo || !rb_ensureTables($pdo)) {
        return $out;
    }
    $sc = rb_scopeSql($user);
    foreach ($pdo->query("SELECT b.status, COUNT(DISTINCT b.batch_id) AS n, COUNT(*) AS r, MIN(b.deleted_at) AS o FROM cdb_recycle_bin b WHERE 1=1 $sc GROUP BY b.status")->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $out[$r['status']] = (int) $r['n'];
        if ($r['status'] === 'binned') {
            $out['binned_rows'] = (int) $r['r'];
            $out['oldest'] = $r['o'];
        }
    }
    $since = date('Y-m-d H:i:s', strtotime(rb_now()) - 30 * 86400);
    $st = $pdo->prepare("SELECT event, COUNT(*) FROM cdb_deletion_log WHERE created_at >= ? AND event IN ('cancelled','deleted') GROUP BY event");
    $st->execute([$since]);
    foreach ($st->fetchAll(PDO::FETCH_KEY_PAIR) as $ev => $n) {
        $out[$ev . '_30'] = (int) $n;
    }
    return $out;
}

/** Record types present in the bin, for the filter. */
function rb_tablesInBin($user): array
{
    $pdo = rb_pdo();
    if (!$pdo || !rb_ensureTables($pdo)) {
        return [];
    }
    $out = [];
    foreach ($pdo->query("SELECT DISTINCT b.table_name FROM cdb_recycle_bin b WHERE b.status = 'binned'" . rb_scopeSql($user) . ' ORDER BY b.table_name')->fetchAll(PDO::FETCH_COLUMN) as $t) {
        $out[$t] = rb_tableLabel($t);
    }
    asort($out);
    return $out;
}

/** Capture health for the banner: are triggers installed on the business tables? */
function rb_health(): array
{
    $pdo = rb_pdo();
    $h = ['tables' => 0, 'covered' => 0, 'uncovered' => []];
    if (!$pdo) {
        return $h;
    }
    try {
        $trig = rb_triggerCache();
        foreach ($pdo->query("SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_TYPE = 'BASE TABLE'")->fetchAll(PDO::FETCH_COLUMN) as $t) {
            if (rb_isSkipped($t)) {
                continue;
            }
            $h['tables']++;
            if (isset($trig[strtolower($t)])) {
                $h['covered']++;
            } else {
                $h['uncovered'][] = $t;
            }
        }
    } catch (Throwable $e) {
    }
    return $h;
}
