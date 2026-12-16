<?php
/**
 * Uniqueness guarantees for the human-facing identifiers the system generates:
 * shipment numbers (cdb_add_order.order_no), package numbers
 * (cdb_customers_packages.order_no), consolidation numbers (c_no on both
 * consolidation tables) and customer locker numbers (cdb_users.locker).
 *
 * Why this exists
 * ---------------
 * The legacy generators did `SELECT MAX(col)` on a VARCHAR column and trusted
 * whatever number the browser posted back. Two things broke that:
 *   1. Junk rows ("FFFFF9", "5.7E+264") made MAX() return a non-numeric string,
 *      so the "next" number collapsed to 000001 for every new shipment.
 *   2. The number was suggested at page-load and posted back later, so two
 *      people opening the same form got the same suggestion and both saved it.
 * The virtual-locker sequence table was empty, so every signup was offered the
 * same locker and the random mode never checked for collisions.
 *
 * How it works
 * ------------
 * cdb_unique_ids (scope, value) with a PRIMARY KEY is the arbiter. Claiming a
 * number = inserting that row; the database rejects the second claimer, so two
 * concurrent requests can never leave with the same number. The real table is
 * still consulted for numbers that pre-date the registry.
 *
 * Call cdp_uidClaim() immediately before the INSERT that stores the number and
 * use the value it returns — never the raw posted value.
 */

if (!function_exists('cdp_uidScopes')) {

    function cdp_uidScopes()
    {
        return [
            // Air shipments / pickups
            'order_no' => [
                'tables'  => ['cdb_add_order' => 'order_no'],
                'digits'  => 'track_digit',
            ],
            // Sea packages ("customer packages")
            'package_no' => [
                'tables'  => ['cdb_customers_packages' => 'order_no'],
                'digits'  => 'track_digit',
            ],
            // Consolidations share one sequence across air + sea tables (the
            // legacy generator always read cdb_consolidate for both).
            'consolidate_no' => [
                'tables'  => ['cdb_consolidate' => 'c_no', 'cdb_consolidate_packages' => 'c_no'],
                'digits'  => 'track_digit',
            ],
            // Customer locker digits. The column may hold "PREFIX 123456" or a
            // bare "123456"; uniqueness is on the digits.
            'locker' => [
                'tables'  => ['cdb_users' => 'locker'],
                'digits'  => 'digit_random_locker',
                'locker'  => true,
            ],
        ];
    }

    function cdp_uidDb()
    {
        static $db = null;
        if ($db === null) {
            $db = new Conexion;
        }
        return $db;
    }

    function cdp_uidEnsureTable()
    {
        static $done = false;
        if ($done) {
            return;
        }
        $done = true;
        $db = cdp_uidDb();
        $db->cdp_query("CREATE TABLE IF NOT EXISTS cdb_unique_ids (
            scope      VARCHAR(40) NOT NULL,
            value      VARCHAR(64) NOT NULL,
            created_at DATETIME    NOT NULL,
            held_by    INT         NULL,
            status     VARCHAR(10) NOT NULL DEFAULT 'used',
            status_at  DATETIME    NULL,
            PRIMARY KEY (scope, value),
            KEY idx_uid_held (scope, held_by, status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $db->cdp_execute();
        // Same shape as main (numbers issued per person: held_by, status, status_at), so main's rows load here.
        // An older registry gets the columns from migrations/2026_12_16_main_schema_parity.sql.

        // Upgrade a registry created before numbers were held per person.
        //   held_by   user the number was issued to when they opened the form
        //   status    held   = issued to held_by, not saved yet
        //             saving = a save is writing it right now
        //             used   = handed to a save (legacy rows are all 'used')
        //   status_at when status last changed
        // Whether a number is SAVED is always decided by the real tables, never
        // by status alone, so a crashed request can't make a number look saved.
        $db->cdp_query("SELECT COLUMN_NAME AS c FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_unique_ids'");
        $have = [];
        foreach ((array) $db->cdp_registros() as $r) {
            $have[strtolower($r->c)] = true;
        }
        $add = [
            'held_by'   => "ADD COLUMN held_by INT NULL",
            'status'    => "ADD COLUMN status VARCHAR(10) NOT NULL DEFAULT 'used'",
            'status_at' => "ADD COLUMN status_at DATETIME NULL",
        ];
        $alter = [];
        foreach ($add as $col => $sql) {
            if (empty($have[$col])) {
                $alter[] = $sql;
            }
        }
        if ($alter) {
            if (empty($have['held_by'])) {
                $alter[] = "ADD KEY idx_uid_held (scope, held_by, status)";
            }
            $db->cdp_query("ALTER TABLE cdb_unique_ids " . implode(', ', $alter));
            $db->cdp_execute();
        }
    }

    /** Number of digits configured for a scope (falls back to 6). */
    function cdp_uidDigits($scope)
    {
        static $settings = null;
        $scopes = cdp_uidScopes();
        if (!isset($scopes[$scope])) {
            return 6;
        }
        if ($settings === null) {
            $db = cdp_uidDb();
            $db->cdp_query("SELECT track_digit, digit_random_locker FROM cdb_settings LIMIT 1");
            $settings = $db->cdp_registro();
        }
        $key = $scopes[$scope]['digits'];
        $n = ($settings && isset($settings->$key)) ? (int) $settings->$key : 0;
        return ($n >= 1 && $n <= 12) ? $n : 6;
    }

    /**
     * Canonical form of a value for a scope: digits are zero-padded to the
     * configured width; anything else is trimmed as-is (custom alphanumeric
     * numbers are allowed but still checked for uniqueness).
     * For lockers a leading prefix ("SLL 123456") is stripped.
     */
    function cdp_uidNormalize($scope, $value)
    {
        $value = trim((string) $value);
        $scopes = cdp_uidScopes();
        if (!empty($scopes[$scope]['locker'])) {
            // keep only the trailing digit run
            if (preg_match('/(\d+)\s*$/', $value, $m)) {
                $value = $m[1];
            }
        }
        if ($value !== '' && ctype_digit($value)) {
            $width = cdp_uidDigits($scope);
            if (strlen($value) < $width) {
                $value = str_pad($value, $width, '0', STR_PAD_LEFT);
            }
        }
        return $value;
    }

    /** True when the value is already used in the real table(s) or reserved. */
    function cdp_uidExists($scope, $value)
    {
        $scopes = cdp_uidScopes();
        if (!isset($scopes[$scope])) {
            return false;
        }
        $value = cdp_uidNormalize($scope, $value);
        if ($value === '') {
            return false;
        }
        cdp_uidEnsureTable();
        $db = cdp_uidDb();

        $db->cdp_query("SELECT 1 FROM cdb_unique_ids WHERE scope = :s AND value = :v LIMIT 1");
        $db->bind(':s', $scope);
        $db->bind(':v', $value);
        if ($db->cdp_registro()) {
            return true;
        }

        foreach ($scopes[$scope]['tables'] as $table => $col) {
            if (!empty($scopes[$scope]['locker'])) {
                // "123456", "SLL 123456", "SLL123456" and un-padded "12345"
                $db->cdp_query("SELECT 1 FROM $table
                    WHERE $col = :v
                       OR $col LIKE :suffix
                       OR ($col REGEXP '^[0-9]+$' AND CAST($col AS UNSIGNED) = :n)
                    LIMIT 1");
                $db->bind(':v', $value);
                $db->bind(':suffix', '%' . $value);
                $db->bind(':n', (int) $value);
            } else {
                $db->cdp_query("SELECT 1 FROM $table WHERE $col = :v LIMIT 1");
                $db->bind(':v', $value);
            }
            if ($db->cdp_registro()) {
                return true;
            }
        }
        return false;
    }

    /**
     * Next sequential number for a scope (zero-padded). Only genuinely numeric
     * values that fit the configured width are considered, so junk rows can no
     * longer poison the sequence. Reserved-but-unused values count too.
     * This is a PEEK for pre-filling forms; it reserves nothing.
     */
    function cdp_uidNext($scope)
    {
        $scopes = cdp_uidScopes();
        if (!isset($scopes[$scope])) {
            return '';
        }
        cdp_uidEnsureTable();
        $db    = cdp_uidDb();
        $width = cdp_uidDigits($scope);
        $max   = 0;

        foreach ($scopes[$scope]['tables'] as $table => $col) {
            if (!empty($scopes[$scope]['locker'])) {
                // digits at the end of the stored value, with or without prefix
                $db->cdp_query("SELECT MAX(CAST(REGEXP_SUBSTR($col, '[0-9]+$') AS UNSIGNED)) AS m
                    FROM $table
                    WHERE $col REGEXP '[0-9]+$'
                      AND LENGTH(REGEXP_SUBSTR($col, '[0-9]+$')) <= :w");
            } else {
                $db->cdp_query("SELECT MAX(CAST($col AS UNSIGNED)) AS m
                    FROM $table
                    WHERE $col REGEXP '^[0-9]+$' AND LENGTH($col) <= :w");
            }
            $db->bind(':w', $width);
            $row = $db->cdp_registro();
            if ($row && (int) $row->m > $max) {
                $max = (int) $row->m;
            }
        }

        $db->cdp_query("SELECT MAX(CAST(value AS UNSIGNED)) AS m FROM cdb_unique_ids
            WHERE scope = :s AND value REGEXP '^[0-9]+$' AND LENGTH(value) <= :w");
        $db->bind(':s', $scope);
        $db->bind(':w', $width);
        $row = $db->cdp_registro();
        if ($row && (int) $row->m > $max) {
            $max = (int) $row->m;
        }

        return str_pad((string) ($max + 1), $width, '0', STR_PAD_LEFT);
    }

    /** Random candidate of the configured width (never all zeros). */
    function cdp_uidRandom($scope)
    {
        $width = cdp_uidDigits($scope);
        $n = random_int(1, (int) str_repeat('9', $width));
        return str_pad((string) $n, $width, '0', STR_PAD_LEFT);
    }

    /** Try to reserve one value. True only if this call won the row. */
    function cdp_uidReserve($scope, $value)
    {
        cdp_uidEnsureTable();
        $db = cdp_uidDb();
        // INSERT IGNORE + rowCount: a duplicate key affects 0 rows, no exception
        // under the wrapper's silent PDO mode.
        $db->cdp_query("INSERT IGNORE INTO cdb_unique_ids (scope, value, created_at) VALUES (:s, :v, NOW())");
        $db->bind(':s', $scope);
        $db->bind(':v', $value);
        $db->cdp_execute();
        return $db->cdp_rowCount() === 1;
    }

    /**
     * Does the system generate this kind of number randomly (true) or as a
     * running sequence (false)? Mirrors the add forms: shipments/packages/
     * consolidations are sequential only when cdb_settings.code_number = 1;
     * lockers are random when code_number_locker = 2.
     */
    function cdp_uidRandomMode($scope)
    {
        static $s = null;
        if ($s === null) {
            $db = cdp_uidDb();
            $db->cdp_query("SELECT code_number, code_number_locker FROM cdb_settings LIMIT 1");
            $s = $db->cdp_registro() ?: (object) ['code_number' => 0, 'code_number_locker' => 1];
        }
        $scopes = cdp_uidScopes();
        if (!empty($scopes[$scope]['locker'])) {
            return (int) $s->code_number_locker === 2;
        }
        return (int) $s->code_number !== 1;
    }

    /**
     * Claim a unique value for $scope and return it.
     *
     * $requested is what the caller would like (usually the number the form was
     * pre-filled with, possibly edited by the user). It is used when still free;
     * otherwise the next free value is allocated — randomly or sequentially
     * following the system's numbering mode ($random overrides when not null).
     *
     * The returned value is the one that MUST be stored.
     */
    function cdp_uidClaim($scope, $requested = '', $random = null)
    {
        $scopes = cdp_uidScopes();
        if (!isset($scopes[$scope])) {
            return cdp_uidNormalize($scope, $requested);
        }
        if ($random === null) {
            $random = cdp_uidRandomMode($scope);
        }

        $candidate = cdp_uidNormalize($scope, $requested);
        for ($i = 0; $i < 500; $i++) {
            if ($candidate !== '') {
                // The requested number may be held by an orphaned reservation:
                // an earlier save of this same form that claimed it and then
                // failed (tariff error, validation, insert error...). Without
                // this, the retry silently gets a DIFFERENT number than the one
                // on screen (e.g. form shows SAS618823, label prints SAS151223).
                if ($i === 0) {
                    cdp_uidReclaimOrphan($scope, $candidate);
                }
                if (cdp_uidReserve($scope, $candidate)) {
                    // Won the registry row; make sure a legacy row (pre-registry)
                    // does not already carry this value.
                    $tableHit = false;
                    foreach ($scopes[$scope]['tables'] as $table => $col) {
                        $db = cdp_uidDb();
                        if (!empty($scopes[$scope]['locker'])) {
                            $db->cdp_query("SELECT 1 FROM $table
                                WHERE $col = :v OR $col LIKE :suffix
                                   OR ($col REGEXP '^[0-9]+$' AND CAST($col AS UNSIGNED) = :n)
                                LIMIT 1");
                            $db->bind(':v', $candidate);
                            $db->bind(':suffix', '%' . $candidate);
                            $db->bind(':n', (int) $candidate);
                        } else {
                            $db->cdp_query("SELECT 1 FROM $table WHERE $col = :v LIMIT 1");
                            $db->bind(':v', $candidate);
                        }
                        if ($db->cdp_registro()) {
                            $tableHit = true;
                            break;
                        }
                    }
                    if (!$tableHit) {
                        return $candidate;
                    }
                    // keep the registry row: the value IS taken
                }
            }
            $candidate = $random ? cdp_uidRandom($scope) : cdp_uidNext($scope);
        }

        // Astronomically unlikely; fall back to a timestamp-based value so the
        // caller never stores an empty number.
        $fallback = substr((string) time(), -cdp_uidDigits($scope));
        cdp_uidReserve($scope, $fallback);
        return $fallback;
    }

    /**
     * Free a reservation that never turned into a real row: the value is in
     * the registry but in none of the scope's tables, and it was claimed long
     * enough ago that the request which claimed it has certainly finished.
     * A save holds its claim for a second or two, so the grace period is
     * generous. The DELETE is conditional, so two requests racing for the same
     * orphan still go through cdp_uidReserve() and only one of them wins.
     */
    function cdp_uidReclaimOrphan($scope, $value, $graceSeconds = 120)
    {
        $scopes = cdp_uidScopes();
        if (!isset($scopes[$scope]) || $value === '') {
            return;
        }
        cdp_uidEnsureTable();
        $db = cdp_uidDb();
        // A number issued to a person (held_by) is theirs for good: it is never
        // handed to anyone else, saved or not.
        $db->cdp_query("SELECT 1 FROM cdb_unique_ids
            WHERE scope = :s AND value = :v AND held_by IS NULL
              AND created_at < (NOW() - INTERVAL " . (int) $graceSeconds . " SECOND)
            LIMIT 1");
        $db->bind(':s', $scope);
        $db->bind(':v', $value);
        if (!$db->cdp_registro()) {
            return; // not reserved, or reserved just now by a save in progress
        }
        foreach ($scopes[$scope]['tables'] as $table => $col) {
            if (!empty($scopes[$scope]['locker'])) {
                $db->cdp_query("SELECT 1 FROM $table
                    WHERE $col = :v OR $col LIKE :suffix
                       OR ($col REGEXP '^[0-9]+$' AND CAST($col AS UNSIGNED) = :n)
                    LIMIT 1");
                $db->bind(':v', $value);
                $db->bind(':suffix', '%' . $value);
                $db->bind(':n', (int) $value);
            } else {
                $db->cdp_query("SELECT 1 FROM $table WHERE $col = :v LIMIT 1");
                $db->bind(':v', $value);
            }
            if ($db->cdp_registro()) {
                return; // genuinely in use
            }
        }
        $db->cdp_query("DELETE FROM cdb_unique_ids
            WHERE scope = :s AND value = :v AND held_by IS NULL
              AND created_at < (NOW() - INTERVAL " . (int) $graceSeconds . " SECOND)");
        $db->bind(':s', $scope);
        $db->bind(':v', $value);
        $db->cdp_execute();
    }

    /** Give a reserved value back (e.g. the INSERT that needed it failed). */
    function cdp_uidRelease($scope, $value)
    {
        cdp_uidEnsureTable();
        $db = cdp_uidDb();
        // A number issued to a person stays theirs (see cdp_uidUnsave).
        $db->cdp_query("DELETE FROM cdb_unique_ids WHERE scope = :s AND value = :v AND held_by IS NULL");
        $db->bind(':s', $scope);
        $db->bind(':v', cdp_uidNormalize($scope, $value));
        $db->cdp_execute();
    }

    /**
     * Locker helper: returns the unique DIGITS to store (caller prepends the
     * configured prefix). Honors the "random code" locker mode from settings
     * when nothing usable was requested.
     */
    function cdp_claimLockerDigits($requested = '')
    {
        return cdp_uidClaim('locker', $requested, cdp_uidRandomMode('locker'));
    }

    /* =====================================================================
     * Numbers held per person
     * ---------------------------------------------------------------------
     * When a staff member opens an "add" form, the number on that form is
     * issued to THEM and recorded in the registry (held_by = their user id).
     * From that moment:
     *   - nobody else can ever get that number;
     *   - opening the form again shows the same number until it is saved, so
     *     the number they wrote on the box stays theirs;
     *   - the save stores exactly that number, or refuses with the reason.
     *     It never silently switches to another number;
     *   - until a record is saved with it, the number reports as
     *     "issued to <person> on <date> - NOT SAVED in the system".
     * ===================================================================== */

    /** Is $value stored on a real record of $scope? */
    function cdp_uidInTables($scope, $value)
    {
        $scopes = cdp_uidScopes();
        if (!isset($scopes[$scope]) || $value === '') {
            return false;
        }
        $db = cdp_uidDb();
        foreach ($scopes[$scope]['tables'] as $table => $col) {
            if (!empty($scopes[$scope]['locker'])) {
                $db->cdp_query("SELECT 1 FROM $table
                    WHERE $col = :v OR $col LIKE :suffix
                       OR ($col REGEXP '^[0-9]+$' AND CAST($col AS UNSIGNED) = :n)
                    LIMIT 1");
                $db->bind(':v', $value);
                $db->bind(':suffix', '%' . $value);
                $db->bind(':n', (int) $value);
            } else {
                $db->cdp_query("SELECT 1 FROM $table WHERE $col = :v LIMIT 1");
                $db->bind(':v', $value);
            }
            if ($db->cdp_registro()) {
                return true;
            }
        }
        return false;
    }

    /** Registry row for a value (or null). */
    function cdp_uidRow($scope, $value)
    {
        cdp_uidEnsureTable();
        $db = cdp_uidDb();
        $db->cdp_query("SELECT u.scope, u.value, u.created_at, u.held_by, u.status, u.status_at,
                   TRIM(CONCAT(COALESCE(us.fname, ''), ' ', COALESCE(us.lname, ''))) AS held_by_name,
                   us.username AS held_by_username
              FROM cdb_unique_ids u
              LEFT JOIN cdb_users us ON us.id = u.held_by
             WHERE u.scope = :s AND u.value = :v LIMIT 1");
        $db->bind(':s', $scope);
        $db->bind(':v', $value);
        $row = $db->cdp_registro();
        return $row ?: null;
    }

    /** Display name for a registry row's holder. */
    function cdp_uidHolderName($row)
    {
        if (!$row || empty($row->held_by)) {
            return '';
        }
        $n = trim((string) ($row->held_by_name ?? ''));
        if ($n === '') {
            $n = (string) ($row->held_by_username ?? '');
        }
        return $n !== '' ? $n : ('user #' . (int) $row->held_by);
    }

    /**
     * Issue a brand-new number to $userId (random or sequential per settings)
     * and record it as held by them. Always a number nobody has, held or saved.
     */
    function cdp_uidHoldNew($scope, $userId)
    {
        $userId = (int) $userId;
        $scopes = cdp_uidScopes();
        if (!isset($scopes[$scope]) || $userId <= 0) {
            return cdp_uidNext($scope);
        }
        cdp_uidEnsureTable();
        $random = cdp_uidRandomMode($scope);
        $db = cdp_uidDb();
        for ($i = 0; $i < 500; $i++) {
            $candidate = $random ? cdp_uidRandom($scope) : cdp_uidNext($scope);
            if (cdp_uidInTables($scope, $candidate)) {
                // A legacy record already has it: register it as used so the
                // sequence moves past it, and try again.
                cdp_uidReserve($scope, $candidate);
                continue;
            }
            $db->cdp_query("INSERT IGNORE INTO cdb_unique_ids
                    (scope, value, created_at, held_by, status, status_at)
                VALUES (:s, :v, NOW(), :u, 'held', NOW())");
            $db->bind(':s', $scope);
            $db->bind(':v', $candidate);
            $db->bind(':u', $userId);
            $db->cdp_execute();
            if ($db->cdp_rowCount() === 1) {
                return $candidate;
            }
        }
        return cdp_uidClaim($scope, '');
    }

    /**
     * The number to show on $userId's add form.
     * If they already hold a number that has not been saved yet, they get that
     * same number back (it may already be written on a box). Otherwise a new
     * number is issued to them.
     */
    function cdp_uidHold($scope, $userId)
    {
        $unsaved = cdp_uidUnsavedFor($scope, $userId);
        if ($unsaved) {
            return $unsaved[0]->value; // most recently issued
        }
        return cdp_uidHoldNew($scope, $userId);
    }

    /**
     * Numbers issued to $userId (or to everyone when $userId is null) that no
     * record has been saved with. Newest first. Each row has value,
     * created_at, held_by, held_by_name.
     */
    function cdp_uidUnsavedFor($scope, $userId = null, $limit = 200)
    {
        cdp_uidEnsureTable();
        $scopes = cdp_uidScopes();
        if (!isset($scopes[$scope])) {
            return [];
        }
        $db = cdp_uidDb();
        $sql = "SELECT u.scope, u.value, u.created_at, u.held_by, u.status, u.status_at,
                       TRIM(CONCAT(COALESCE(us.fname, ''), ' ', COALESCE(us.lname, ''))) AS held_by_name,
                       us.username AS held_by_username
                  FROM cdb_unique_ids u
                  LEFT JOIN cdb_users us ON us.id = u.held_by
                 WHERE u.scope = :s AND u.held_by IS NOT NULL";
        foreach ($scopes[$scope]['tables'] as $table => $col) {
            $sql .= " AND NOT EXISTS (SELECT 1 FROM $table t WHERE t.$col = u.value)";
        }
        if ($userId !== null) {
            $sql .= " AND u.held_by = :u";
        }
        $sql .= " ORDER BY u.created_at DESC, u.value DESC LIMIT " . max(1, (int) $limit);
        $db->cdp_query($sql);
        $db->bind(':s', $scope);
        if ($userId !== null) {
            $db->bind(':u', (int) $userId);
        }
        $rows = $db->cdp_registros();
        return $rows ? $rows : [];
    }

    /**
     * Integrity check run by a save, immediately before the INSERT.
     *
     * Returns ['ok' => true, 'value' => <number to store>] or
     *         ['ok' => false, 'error' => <reason to show>, 'value' => <number>].
     *
     * The number on the form is stored exactly as it is, or the save is
     * refused. It is never swapped for another number.
     *   - held by this user, not saved yet         -> theirs, saved as is
     *   - held by another user                     -> refused (theirs)
     *   - already on a saved record                -> refused (no duplicates)
     *   - a save with it is in progress right now  -> refused (double click)
     *   - free (typed by hand, or a legacy left-over reservation)
     *                                              -> issued to this user and saved
     * Call cdp_uidSaved() after a successful INSERT, cdp_uidUnsave() if the
     * INSERT failed.
     */
    function cdp_uidClaimFor($scope, $requested, $userId, $label = '')
    {
        $userId = (int) $userId;
        $value  = cdp_uidNormalize($scope, $requested);
        $shown  = $label . $value;
        if ($value === '') {
            return ['ok' => false, 'value' => '', 'error' => 'The form has no number. Reload the page to get your number.'];
        }
        $scopes = cdp_uidScopes();
        if (!isset($scopes[$scope])) {
            return ['ok' => true, 'value' => $value];
        }
        cdp_uidEnsureTable();
        $db = cdp_uidDb();

        // A plain reservation left by an old failed save (no holder, no record)
        // is freed so the person who typed the number can have it.
        cdp_uidReclaimOrphan($scope, $value);

        // Unregistered number (typed by hand): issue it to this user first.
        $db->cdp_query("INSERT IGNORE INTO cdb_unique_ids
                (scope, value, created_at, held_by, status, status_at)
            VALUES (:s, :v, NOW(), :u, 'held', NOW())");
        $db->bind(':s', $scope);
        $db->bind(':v', $value);
        $db->bind(':u', $userId);
        $db->cdp_execute();

        $row = cdp_uidRow($scope, $value);
        if (!$row) {
            return ['ok' => false, 'value' => $value, 'error' => "Could not reserve $shown. Please try again."];
        }

        if ((int) $row->held_by !== $userId) {
            if (cdp_uidInTables($scope, $value)) {
                return ['ok' => false, 'value' => $value,
                    'error' => "$shown is already saved in the system. It cannot be used twice. Reload the page to get your own number."];
            }
            if (!empty($row->held_by)) {
                return ['ok' => false, 'value' => $value,
                    'error' => "$shown was issued to " . cdp_uidHolderName($row) . ' on ' . $row->created_at
                        . ". It is reserved for them and cannot be used by anyone else. Reload the page to get your own number."];
            }
            return ['ok' => false, 'value' => $value,
                'error' => "$shown is being saved by another request right now. Wait a moment and check the list before trying again."];
        }

        // Ours. Take the save lock atomically so two tabs / a double click of
        // the same person can never store the number twice.
        $db->cdp_query("UPDATE cdb_unique_ids SET status = 'saving', status_at = NOW()
             WHERE scope = :s AND value = :v AND held_by = :u
               AND (status = 'held' OR status_at IS NULL
                    OR status_at < (NOW() - INTERVAL 120 SECOND))");
        $db->bind(':s', $scope);
        $db->bind(':v', $value);
        $db->bind(':u', $userId);
        $db->cdp_execute();
        $won = $db->cdp_rowCount() === 1;

        if (cdp_uidInTables($scope, $value)) {
            cdp_uidSaved($scope, $value);
            return ['ok' => false, 'value' => $value,
                'error' => "$shown is already saved in the system (it was saved earlier, maybe by a double click). Open it from the list instead of saving it again."];
        }
        if (!$won) {
            return ['ok' => false, 'value' => $value,
                'error' => "$shown is being saved right now. Wait a moment and check the list before trying again."];
        }
        return ['ok' => true, 'value' => $value];
    }

    /** The record was stored: mark the number as used. */
    function cdp_uidSaved($scope, $value)
    {
        cdp_uidEnsureTable();
        $db = cdp_uidDb();
        $db->cdp_query("UPDATE cdb_unique_ids SET status = 'used', status_at = NOW()
            WHERE scope = :s AND value = :v");
        $db->bind(':s', $scope);
        $db->bind(':v', cdp_uidNormalize($scope, $value));
        $db->cdp_execute();
    }

    /**
     * The save failed: the number goes back to its holder, still unsaved, so
     * the retry keeps it. A number with no holder is released as before.
     */
    function cdp_uidUnsave($scope, $value)
    {
        cdp_uidEnsureTable();
        $value = cdp_uidNormalize($scope, $value);
        $db = cdp_uidDb();
        $db->cdp_query("UPDATE cdb_unique_ids SET status = 'held', status_at = NOW()
            WHERE scope = :s AND value = :v AND held_by IS NOT NULL");
        $db->bind(':s', $scope);
        $db->bind(':v', $value);
        $db->cdp_execute();
        cdp_uidRelease($scope, $value);
    }

    /**
     * What the system knows about a number:
     *   state = 'saved'   on a real record
     *           'unsaved' issued to someone, NOT saved in the system
     *           'reserved' registered without a holder and no record (legacy)
     *           'free'    never issued
     * plus held_by / held_by_name / issued_at, and a sentence in 'message'.
     */
    function cdp_uidStatus($scope, $value, $label = '')
    {
        $value = cdp_uidNormalize($scope, $value);
        $shown = $label . $value;
        $out = ['value' => $value, 'state' => 'free', 'held_by' => null,
                'held_by_name' => '', 'issued_at' => null, 'message' => ''];
        if ($value === '') {
            return $out;
        }
        $row = cdp_uidRow($scope, $value);
        if ($row) {
            $out['held_by']      = $row->held_by !== null ? (int) $row->held_by : null;
            $out['held_by_name'] = cdp_uidHolderName($row);
            $out['issued_at']    = $row->created_at;
        }
        if (cdp_uidInTables($scope, $value)) {
            $out['state']   = 'saved';
            $out['message'] = "$shown is saved in the system.";
        } elseif ($row && !empty($row->held_by)) {
            $out['state']   = 'unsaved';
            $out['message'] = "$shown was issued to {$out['held_by_name']} on {$row->created_at} but is NOT SAVED in the system.";
        } elseif ($row) {
            $out['state']   = 'reserved';
            $out['message'] = "$shown was handed out on {$row->created_at} but is NOT SAVED in the system.";
        } else {
            $out['message'] = "$shown has never been issued.";
        }
        return $out;
    }

    /**
     * For the add forms' live check: is this number unavailable to $userId?
     * Their own unsaved number is available to them; anything saved or held
     * by someone else is not.
     */
    function cdp_uidTakenFor($scope, $value, $userId)
    {
        $value = cdp_uidNormalize($scope, $value);
        if ($value === '') {
            return false;
        }
        if (cdp_uidInTables($scope, $value)) {
            return true;
        }
        $row = cdp_uidRow($scope, $value);
        if (!$row) {
            return false;
        }
        if (!empty($row->held_by)) {
            return (int) $row->held_by !== (int) $userId;
        }
        return true; // plain reservation: a save is (or was) using it
    }

    /**
     * Read the record back after the INSERT and confirm it carries exactly the
     * number that was claimed. This is what the success screen shows, so the
     * person sees the number the DATABASE holds, not the one the form sent.
     * Returns ['ok', 'track' (prefix+number as stored), 'order_no', 'prefix'].
     */
    function cdp_uidVerifySaved($scope, $recordId, $expected)
    {
        $tables = ['order_no' => 'cdb_add_order', 'package_no' => 'cdb_customers_packages'];
        $out = ['ok' => false, 'track' => '', 'order_no' => '', 'prefix' => ''];
        if (!isset($tables[$scope]) || (int) $recordId <= 0) {
            return $out;
        }
        $db = cdp_uidDb();
        $db->cdp_query("SELECT order_prefix, order_no FROM {$tables[$scope]} WHERE order_id = :id LIMIT 1");
        $db->bind(':id', (int) $recordId);
        $row = $db->cdp_registro();
        if (!$row) {
            return $out;
        }
        $out['prefix']   = (string) $row->order_prefix;
        $out['order_no'] = (string) $row->order_no;
        $out['track']    = $out['prefix'] . $out['order_no'];
        $out['ok']       = ($out['order_no'] === cdp_uidNormalize($scope, $expected));

        // Exactly one record may carry the number.
        $db->cdp_query("SELECT COUNT(*) AS n FROM {$tables[$scope]} WHERE order_no = :v");
        $db->bind(':v', $out['order_no']);
        $n = $db->cdp_registro();
        if ($n && (int) $n->n !== 1) {
            $out['ok'] = false;
        }
        if ($out['ok']) {
            cdp_uidSaved($scope, $out['order_no']);
        }
        return $out;
    }
}
