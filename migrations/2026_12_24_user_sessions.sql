-- Signed-in devices (helpers/user_sessions.php, sessions.php): one row per signed-in browser or app, so a person can
-- see where their account is open and sign the others out. Only a hash of the session's own token is kept.
-- Without this table sign-in works as before; the screen then has nothing to list.
CREATE TABLE IF NOT EXISTS cdb_user_sessions (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO cdb_schema_migrations (name, applied_at) SELECT '2026_12_24_user_sessions', NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM cdb_schema_migrations WHERE name = '2026_12_24_user_sessions');
