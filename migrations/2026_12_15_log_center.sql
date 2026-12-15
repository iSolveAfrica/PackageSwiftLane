-- Log Center (log_center.php): saved queries with optional alert thresholds, the AI run history,
-- and alerts fired by cron/log_center_alerts.php. helpers/log_intel.php also creates these on first use.
CREATE TABLE IF NOT EXISTS cdb_log_saved_queries (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT, user_id INT NOT NULL, source VARCHAR(20) NOT NULL, name VARCHAR(120) NOT NULL,
  query TEXT NOT NULL, shared TINYINT(1) NOT NULL DEFAULT 0, pinned TINYINT(1) NOT NULL DEFAULT 0,
  alert_threshold INT NULL, alert_window VARCHAR(10) NULL, alert_last_at DATETIME NULL, alert_last_value INT NULL,
  runs INT NOT NULL DEFAULT 0, last_run_at DATETIME NULL, created_at DATETIME NOT NULL, updated_at DATETIME NULL,
  PRIMARY KEY (id), KEY idx_user (user_id, source), KEY idx_shared (shared, source)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS cdb_log_ai_runs (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, user_id INT NOT NULL, source VARCHAR(20) NOT NULL, mode VARCHAR(12) NOT NULL,
  question TEXT NULL, queries TEXT NULL, answer MEDIUMTEXT NULL, ok TINYINT(1) NOT NULL DEFAULT 1, model VARCHAR(100) NULL,
  took_ms INT NULL, created_at DATETIME NOT NULL,
  PRIMARY KEY (id), KEY idx_user (user_id, created_at), KEY idx_source (source, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS cdb_log_alerts (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, query_id INT UNSIGNED NOT NULL, source VARCHAR(20) NOT NULL, name VARCHAR(120) NOT NULL,
  value INT NOT NULL, threshold INT NOT NULL, query TEXT NULL, seen TINYINT(1) NOT NULL DEFAULT 0, created_at DATETIME NOT NULL,
  PRIMARY KEY (id), KEY idx_query (query_id, created_at), KEY idx_seen (seen, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO cdb_schema_migrations(name,applied_at) SELECT '2026_12_15_log_center',NOW() FROM DUAL
 WHERE NOT EXISTS(SELECT 1 FROM cdb_schema_migrations WHERE name='2026_12_15_log_center');
