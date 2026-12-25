<?php
/**
 * ApiAuth – stateless Bearer-token authentication for the REST API.
 *
 * Tokens are 64-byte hex strings. Only the SHA-256 hash is stored in the DB
 * so a compromised DB dump reveals nothing useful.
 *
 * Table: cdb_api_tokens (created automatically on first use)
 */
class ApiAuth
{
    /** Default token TTL in hours. */
    const DEFAULT_TTL_HOURS = 24;

    /** Max tokens per user (excess oldest ones are pruned on login). */
    const MAX_TOKENS_PER_USER = 10;

    private $db;

    public function __construct()
    {
        $this->db = new Conexion();
        $this->ensureTable();
    }

    // ── Table bootstrap ───────────────────────────────────────────────────────

    private function ensureTable(): void
    {
        $this->db->cdp_query("
            CREATE TABLE IF NOT EXISTS cdb_api_tokens (
                id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                user_id     INT NOT NULL,
                token_hash  VARCHAR(128) NOT NULL UNIQUE,
                name        VARCHAR(100) NULL,
                expires_at  DATETIME NOT NULL,
                last_used_at DATETIME NULL,
                created_at  DATETIME NOT NULL,
                revoked_at  DATETIME NULL,
                INDEX idx_token_hash (token_hash),
                INDEX idx_user_id    (user_id),
                INDEX idx_expires    (expires_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
        $this->db->cdp_execute();
    }

    // ── Token lifecycle ───────────────────────────────────────────────────────

    /**
     * Issue a new token for a user.
     *
     * @param int    $userId
     * @param int    $ttlHours
     * @param string $name    Optional human label (e.g. "mobile-app")
     * @return array{token: string, expires_at: string}
     */
    public function createToken(int $userId, int $ttlHours = self::DEFAULT_TTL_HOURS, string $name = ''): array
    {
        $this->pruneExpired();
        $this->pruneUserExcess($userId);

        $rawToken  = bin2hex(random_bytes(32)); // 64 hex chars
        $hash      = hash('sha256', $rawToken);
        $now       = date('Y-m-d H:i:s');
        $expiresAt = date('Y-m-d H:i:s', time() + $ttlHours * 3600);

        $this->db->cdp_query("
            INSERT INTO cdb_api_tokens (user_id, token_hash, name, expires_at, created_at)
            VALUES (:user_id, :token_hash, :name, :expires_at, :created_at)
        ");
        $this->db->bind(':user_id',    $userId);
        $this->db->bind(':token_hash', $hash);
        $this->db->bind(':name',       $name ?: null);
        $this->db->bind(':expires_at', $expiresAt);
        $this->db->bind(':created_at', $now);
        $this->db->cdp_execute();

        return ['token' => $rawToken, 'expires_at' => $expiresAt];
    }

    /**
     * Validate a raw token string.
     *
     * On success, periodically updates last_used_at and returns the user row from cdb_users.
     * Returns null on failure (not found / expired / revoked).
     *
     * @return object|null cdb_users row
     */
    public function validateToken(string $rawToken): ?object
    {
        if (empty($rawToken)) {
            return null;
        }

        $hash = hash('sha256', $rawToken);
        $now  = date('Y-m-d H:i:s');

        $this->db->cdp_query("
            SELECT t.id AS token_id, t.user_id, t.expires_at, t.revoked_at, t.last_used_at,
                   u.id, u.username, u.email, u.fname, u.lname,
                   u.userlevel, u.active, u.name_off, u.agency_id, u.phone, u.locker, u.created
            FROM cdb_api_tokens t
            INNER JOIN cdb_users u ON u.id = t.user_id
            WHERE t.token_hash = :hash
              AND t.expires_at  > :now
              AND t.revoked_at IS NULL
              AND u.active = 1
            LIMIT 1
        ");
        $this->db->bind(':hash', $hash);
        $this->db->bind(':now',  $now);
        $this->db->cdp_execute();
        $row = $this->db->cdp_registro();

        if (!$row) {
            return null;
        }

        // Keep activity approximate. Expiry, account status and revocation are checked on every request.
        $cutoff = date('Y-m-d H:i:s', time() - 300);
        if (empty($row->last_used_at) || $row->last_used_at <= $cutoff) {
            $this->db->cdp_query("UPDATE cdb_api_tokens SET last_used_at = :now
                WHERE id = :id AND revoked_at IS NULL AND (last_used_at IS NULL OR last_used_at <= :cutoff)");
            $this->db->bind(':now', $now);
            $this->db->bind(':cutoff', $cutoff);
            $this->db->bind(':id', (int) $row->token_id);
            $this->db->cdp_execute();
        }
        unset($row->last_used_at);
        return $row;
    }

    /**
     * Revoke a single token by raw value.
     */
    public function revokeToken(string $rawToken): bool
    {
        if (empty($rawToken)) {
            return false;
        }
        $hash = hash('sha256', $rawToken);
        $this->db->cdp_query("UPDATE cdb_api_tokens SET revoked_at = :now WHERE token_hash = :hash");
        $this->db->bind(':now',  date('Y-m-d H:i:s'));
        $this->db->bind(':hash', $hash);
        return (bool)$this->db->cdp_execute();
    }

    /**
     * Revoke all tokens for a user (e.g. on password change).
     */
    public function revokeAllForUser(int $userId): bool
    {
        $this->db->cdp_query("UPDATE cdb_api_tokens SET revoked_at = :now WHERE user_id = :uid AND revoked_at IS NULL");
        $this->db->bind(':now', date('Y-m-d H:i:s'));
        $this->db->bind(':uid', $userId);
        return (bool)$this->db->cdp_execute();
    }

    // ── Request helper ────────────────────────────────────────────────────────

    /**
     * Extract the Bearer token from the current HTTP request.
     * Returns empty string if absent or malformed.
     */
    public static function extractBearerToken(): string
    {
        $header = $_SERVER['HTTP_AUTHORIZATION']
            ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION']
            ?? '';

        if (empty($header) && function_exists('apache_request_headers')) {
            $headers = apache_request_headers();
            $header  = $headers['Authorization'] ?? $headers['authorization'] ?? '';
        }

        if (preg_match('/^Bearer\s+(\S+)$/i', $header, $m)) {
            return $m[1];
        }

        return '';
    }

    /**
     * Authenticate the current request.
     *
     * On success: fills $_SESSION in memory (for downstream helpers, never
     *             saved) and returns the user row.
     * On failure: sends a 401 JSON response and exits.
     *
     * @return object cdb_users row (never returns on failure)
     */
    public static function requireAuth(): object
    {
        $rawToken = self::extractBearerToken();
        if (empty($rawToken)) {
            ApiResponse::unauthorized('No API token provided. Use Authorization: Bearer <token>');
        }

        $auth = new self();
        $user = $auth->validateToken($rawToken);

        if (!$user) {
            ApiResponse::unauthorized('Invalid or expired API token.');
        }

        // Populate session so existing helper functions (cdp_getAgencyContext, etc.) work.
        self::memorySession([
            'userid'    => (int)$user->id,
            'username'  => $user->username,
            'email'     => $user->email,
            'userlevel' => $user->userlevel,
            'name_off'  => $user->name_off ?? '',
        ]);

        return $user;
    }

    /**
     * Security: an API call never owns a web session. The session loader.php
     * opened is dropped unsaved and its cookie is not sent; otherwise one call
     * with a token would leave a cookie that opens the whole web application
     * and outlives the token. $_SESSION then only lives in memory.
     */
    public static function memorySession(array $identity = []): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_abort();
        }
        $_SESSION = $identity;
        if (!headers_sent()) {
            header_remove('Set-Cookie');
        }
    }

    // ── Row scope ─────────────────────────────────────────────────────────────

    /**
     * SQL fragment (" AND ...") that keeps a query inside what the token's
     * account may see: customers their own rows, riders their jobs, agency
     * users and branch staff their agency (none on file = nothing), everyone
     * else all rows. Same rule as the web lists (cdp_ajaxListScopeSql). Pass
     * more than one agency column when any of them can tie a row to an agency.
     */
    public static function scopeSql(?string $ownerCol, ?string $driverCol, string ...$agencyCols): string
    {
        self::loadGuard();
        $any = [];
        foreach ($agencyCols as $col) {
            $any[] = '(1=1' . cdp_ajaxListScopeSql($ownerCol, $driverCol, $col) . ')';
        }
        return ' AND (' . ($any ? implode(' OR ', $any) : '1=0') . ')';
    }

    /** Role rank of the token's account: 0 customer, 1 rider or agency user, 2+ staff. */
    public static function rank(object $user): int
    {
        self::loadGuard();
        return cdp_roleRankById((int)$user->userlevel);
    }

    /** Answers 403 unless $sql (a SELECT 1 with :id and the scope already in it) finds the row. */
    public static function requireRow(string $sql, int $id): void
    {
        $db = new Conexion();
        $db->cdp_query($sql . ' LIMIT 1');
        $db->bind(':id', $id);
        if (!$db->cdp_registro()) {
            ApiResponse::forbidden('This record does not belong to your account or office.');
        }
    }

    /**
     * The agency a new row is filed under: the posted one when it is inside the
     * caller's scope, otherwise the caller's own. Unrestricted staff, riders and
     * customers keep what they posted.
     */
    public static function agencyForNew(object $user, int $posted): int
    {
        self::loadGuard();
        $rank = self::rank($user);
        if ($rank === 0 || ($rank === 1 && ((int)$user->userlevel === 3 || cdp_roleHasFlag((int)$user->userlevel, 'is_driver')))) {
            return $posted;
        }
        $scope = cdp_ajaxListScopeSql(null, null, 'x.agency');
        if ($scope === '') {
            return $posted;
        }
        $own = (int)(cdp_getAgencyContext()['agency_id'] ?? 0)
            ?: (int)cdp_getAgencyBranchIdForUser($user->name_off ?? '')
            ?: (int)($user->agency_id ?? 0);
        foreach ([$posted, $own] as $agency) {
            if ($agency <= 0) {
                continue;
            }
            $db = new Conexion();
            $db->cdp_query('SELECT x.agency FROM (SELECT ' . $agency . ' AS agency) x WHERE 1=1' . $scope);
            if ($db->cdp_registro()) {
                return $agency;
            }
        }
        ApiResponse::forbidden('Your account has no office on file. Ask an administrator to set it.');
        return 0;
    }

    /** helpers/ajax_guard.php holds the shared row scope; it reads the global $user. */
    private static function loadGuard(): void
    {
        global $user;
        if (!isset($user) || !($user instanceof User) || (int)$user->uid !== (int)($_SESSION['userid'] ?? 0)) {
            $user = self::userObject();
        }
        require_once __DIR__ . '/../../helpers/ajax_guard.php';
        require_once __DIR__ . '/../../helpers/rbac.php';
    }

    /** User object for the token's account (permissions with parent roles, departments and personal overrides). */
    private static function userObject(): User
    {
        $u = new User();
        $u->uid       = $u->userid = (int)($_SESSION['userid'] ?? 0);
        $u->username  = (string)($_SESSION['username'] ?? '');
        $u->userlevel = (int)($_SESSION['userlevel'] ?? 0);
        $u->name_off  = (string)($_SESSION['name_off'] ?? '');
        $u->logged_in = $u->uid > 0;
        $u->cdp_getUserPermissions();
        return $u;
    }

    /**
     * Require auth AND a specific permission.
     *
     * @param string|string[] $permission
     * @return object cdb_users row
     */
    public static function requirePermission($permission): object
    {
        $row = self::requireAuth();

        // Same answer as the web: role with its parents, departments, personal
        // allow / deny and the finance switch (User::cdp_hasPermission).
        $perms = (array)$permission;
        self::loadGuard();
        global $user;
        if (!$user->cdp_hasPermission($perms)) {
            ApiResponse::forbidden("Permission required: " . implode(' or ', $perms));
        }

        return $row;
    }

    // ── Internal maintenance ──────────────────────────────────────────────────

    private function pruneExpired(): void
    {
        $this->db->cdp_query("DELETE FROM cdb_api_tokens WHERE expires_at < :now");
        $this->db->bind(':now', date('Y-m-d H:i:s'));
        $this->db->cdp_execute();
    }

    private function pruneUserExcess(int $userId): void
    {
        $this->db->cdp_query("
            SELECT id FROM cdb_api_tokens
            WHERE user_id = :uid AND revoked_at IS NULL
            ORDER BY created_at ASC
        ");
        $this->db->bind(':uid', $userId);
        $this->db->cdp_execute();
        $rows = $this->db->cdp_registros();

        if (count($rows) >= self::MAX_TOKENS_PER_USER) {
            $excess = array_slice($rows, 0, count($rows) - self::MAX_TOKENS_PER_USER + 1);
            foreach ($excess as $r) {
                $this->db->cdp_query("DELETE FROM cdb_api_tokens WHERE id = :id");
                $this->db->bind(':id', (int)$r->id);
                $this->db->cdp_execute();
            }
        }
    }
}
