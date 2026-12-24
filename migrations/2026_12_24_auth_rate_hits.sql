-- Limits on one-time codes, sign-ups and public checks (helpers/security_controls.php sc_limitHit / sc_limitReached).
-- One row per counted event; rows older than a day are removed by the code. Kept apart from cdb_login_attempts, which
-- the security screens report as failed sign-ins and which can block a password sign-in.
-- The code makes the table itself when it is missing.
CREATE TABLE IF NOT EXISTS cdb_auth_rate_hits (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    bucket VARCHAR(30) NOT NULL,
    who VARCHAR(64) NOT NULL,
    created_at DATETIME NOT NULL,
    KEY idx_auth_rate (bucket, who, created_at),
    KEY idx_auth_rate_age (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO cdb_schema_migrations (name, applied_at) SELECT '2026_12_24_auth_rate_hits', NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM cdb_schema_migrations WHERE name = '2026_12_24_auth_rate_hits');
