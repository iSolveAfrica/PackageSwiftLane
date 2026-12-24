<?php
/**
 * Guards for writes that must happen once and as a whole (payments, hand-overs,
 * consolidations, rider payouts).
 *
 *   cdp_txRun($db, fn)        run fn in one transaction; any exception undoes all of it
 *   cdp_mustExecute($db)      cdp_execute() that throws when the database refuses. The shared
 *                             connection is silent on purpose: many files read the false.
 *   cdp_lockTake($name)       one request at a time per name (MySQL GET_LOCK)
 *   cdp_onceClaim(...)        a form sent twice is saved once (cdb_request_tokens,
 *                             migrations/2026_12_24_money_guards.sql)
 *
 * Never create tables inside a transaction: CREATE TABLE commits it silently.
 */

/** A refusal with its own HTTP status; the message is written for the person at the screen. */
class CdpRefused extends RuntimeException
{
    public function __construct(string $message, int $status = 409)
    {
        parent::__construct($message, $status);
    }
}

/** Execute the prepared statement or throw. */
function cdp_mustExecute(Conexion $db): void
{
    if ($db->cdp_execute() === false) {
        throw new RuntimeException('Database write refused: ' . $db->cdp_error());
    }
}

/** Run $work in one transaction (joins the open one, never nests). */
function cdp_txRun(Conexion $db, callable $work)
{
    $pdo = $db->dbh;
    if ($pdo->inTransaction()) {
        return $work();
    }
    if (!$pdo->beginTransaction()) {
        throw new RuntimeException('Could not start the database transaction');
    }
    try {
        $out = $work();
        if (!$pdo->commit()) {
            throw new RuntimeException('Could not save the changes');
        }
        return $out;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

/**
 * Change a parcel's status only if it still has the status this request read, together with its
 * tracking entry. False = someone else changed it meanwhile: log and send nothing for it.
 * $record writes the tracking entry and returns false when that failed; nothing is kept then.
 *
 * @throws Throwable when the database refuses
 */
function cdp_statusMove(string $table, int $orderId, $from, int $to, callable $record): bool
{
    if (!in_array($table, ['cdb_add_order', 'cdb_customers_packages'], true)) {
        throw new InvalidArgumentException('Unknown parcel table');
    }
    $db = new Conexion;
    return cdp_txRun($db, function () use ($db, $table, $orderId, $from, $to, $record) {
        $db->cdp_query("UPDATE $table SET status_courier = :s WHERE order_id = :id AND status_courier <=> :was AND status_courier <> :s2");
        $db->bind(':s', $to);
        $db->bind(':s2', $to);
        $db->bind(':id', $orderId);
        $db->bind(':was', $from);
        cdp_mustExecute($db);
        if ($db->cdp_rowCount() !== 1) {
            return false;
        }
        if ($record() === false) {
            throw new RuntimeException('Tracking entry refused: ' . $db->cdp_error());
        }
        return true;
    });
}

/**
 * Staff confirmed that an air parcel is paid (or Accounts let it go): it may be handed over.
 * Every screen that confirms a payment calls this, otherwise a paid parcel stays refused at the counter.
 */
function cdp_clearForDelivery(int $orderId, int $by): void
{
    $db = new Conexion;
    $db->cdp_query('UPDATE cdb_add_order SET fs_cleared_for_delivery = 1, fs_cleared_at = NOW(), fs_cleared_by = :u WHERE order_id = :id AND COALESCE(fs_cleared_for_delivery, 0) <> 1');
    $db->bind(':u', $by);
    $db->bind(':id', $orderId);
    cdp_mustExecute($db);
}

/**
 * Put a parcel into a consolidation: only a parcel that is in none can be claimed, so two
 * staff members can never list the same parcel twice. Run it inside the transaction that adds
 * the packing-list row. False = it is already in a consolidation.
 */
function cdp_consolidateClaim(string $ordersTable, int $orderId): bool
{
    if (!in_array($ordersTable, ['cdb_add_order', 'cdb_customers_packages'], true)) {
        throw new InvalidArgumentException('Unknown parcel table');
    }
    $db = new Conexion;
    $db->cdp_query("UPDATE $ordersTable SET is_consolidate = 1 WHERE order_id = :id AND COALESCE(is_consolidate, 0) = 0");
    $db->bind(':id', $orderId);
    cdp_mustExecute($db);
    return $db->cdp_rowCount() === 1;
}

/** The sentence for a parcel that cdp_consolidateClaim() refused. */
function cdp_consolidateTakenText(string $tracking): string
{
    return $tracking . ' was put in another consolidation just now, or is listed twice. Reload the page, then pick again. Nothing was saved.';
}

/** What to tell the person when a guarded write failed; the technical text goes to the log only. */
function cdp_failText(Throwable $e, string $what): string
{
    if ($e instanceof CdpRefused) {
        return $e->getMessage();
    }
    error_log($what . ': ' . $e->getMessage());
    return 'Nothing was saved because of a system problem. Try again. If it happens again, tell your administrator.';
}

/** Database lock names are per server and at most 64 characters. */
function cdp_lockName(string $name): string
{
    return 'sl_' . md5(CDP_DB_NAME . '|' . $name);
}

/**
 * Wait up to $wait seconds for a named lock. The connection is persistent, so the lock
 * is also released at the end of the request, however it ends.
 */
function cdp_lockTake(string $name, int $wait = 15): bool
{
    $db = new Conexion;
    $pdo = $db->dbh;
    $key = cdp_lockName($name);
    $q = $pdo->prepare('SELECT GET_LOCK(?, ?)');
    if (!$q || !$q->execute([$key, $wait]) || (int) $q->fetchColumn() !== 1) {
        return false;
    }
    register_shutdown_function(function () use ($pdo, $key) {
        try {
            $r = $pdo->prepare('SELECT RELEASE_LOCK(?)');
            if ($r) {
                $r->execute([$key]);
                $r->closeCursor();
            }
        } catch (Throwable $e) {
            // connection gone: the server dropped the lock with it
        }
    });
    return true;
}

function cdp_lockDrop(string $name): void
{
    $db = new Conexion;
    $q = $db->dbh->prepare('SELECT RELEASE_LOCK(?)');
    if ($q) {
        $q->execute([cdp_lockName($name)]);
        $q->closeCursor();
    }
}

/** A new one-time value for a form's hidden "once" field. */
function cdp_onceToken(): string
{
    return bin2hex(random_bytes(16));
}

/**
 * Claim the form's one-time value inside the transaction that saves it.
 *
 * Returns null when this is the first time (go on and save), or the stored result of the
 * first time when the same form is sent again. A repeat waits for the first request to
 * finish; if that one failed, its claim is undone with it and the repeat may save.
 * A form without the value (a page opened before this existed) is saved as before.
 */
function cdp_onceClaim(Conexion $db, string $action, int $userId, string $token, array $fields = []): ?array
{
    static $ready = null;
    if (!preg_match('/^[A-Za-z0-9_-]{16,80}$/', $token)) {
        return null;
    }
    if ($ready === null) {
        $q = $db->dbh->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_request_tokens'");
        $ready = $q && (int) $q->fetchColumn() > 0;
    }
    if (!$ready) {
        return null;
    }
    $key = hash('sha256', $action . '|' . $userId . '|' . $token);
    $hash = hash('sha256', (string) json_encode($fields));
    $db->cdp_query('INSERT INTO cdb_request_tokens (token_key, action, user_id, fields_hash, created_at) VALUES (:k, :a, :u, :h, NOW())');
    $db->bind(':k', $key);
    $db->bind(':a', mb_substr($action, 0, 60));
    $db->bind(':u', $userId);
    $db->bind(':h', $hash);
    if ($db->cdp_execute() !== false) {
        return null;
    }
    if (stripos((string) $db->cdp_error(), 'Duplicate') === false) {
        throw new RuntimeException('Could not check for a repeated form: ' . $db->cdp_error());
    }
    // A shared locking read sees the row the other request has just committed, and two
    // repeats at once cannot block each other.
    $db->cdp_query('SELECT fields_hash, result FROM cdb_request_tokens WHERE token_key = :k LOCK IN SHARE MODE');
    $db->bind(':k', $key);
    $row = $db->cdp_registro();
    if (!$row || $row->fields_hash !== $hash) {
        throw new CdpRefused('This form was already saved once, with other details. Reload the page and check what was saved before you enter it again.');
    }
    $result = json_decode((string) $row->result, true);
    return is_array($result) ? $result : [];
}

/** The kept answer of an earlier save of the same form, or null. For checks that stop before the save. */
function cdp_onceSeen(Conexion $db, string $action, int $userId, string $token): ?array
{
    if (!preg_match('/^[A-Za-z0-9_-]{16,80}$/', $token)) {
        return null;
    }
    $db->cdp_query('SELECT result FROM cdb_request_tokens WHERE token_key = :k');
    $db->bind(':k', hash('sha256', $action . '|' . $userId . '|' . $token));
    $row = $db->cdp_execute() !== false ? $db->cdp_registro() : null;
    $result = $row ? json_decode((string) $row->result, true) : null;
    return is_array($result) ? $result : null;
}

/** Keep the answer of the first save, in the same transaction, for a repeat of the form. */
function cdp_onceKeep(Conexion $db, string $action, int $userId, string $token, array $result): void
{
    if (!preg_match('/^[A-Za-z0-9_-]{16,80}$/', $token)) {
        return;
    }
    $db->cdp_query('UPDATE cdb_request_tokens SET result = :r WHERE token_key = :k');
    $db->bind(':r', json_encode($result));
    $db->bind(':k', hash('sha256', $action . '|' . $userId . '|' . $token));
    $db->cdp_execute(); // table missing: nothing was claimed either
}
