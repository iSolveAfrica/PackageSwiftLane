-- Append-only evidence revisions. Apply through the existing migration process.
CREATE TABLE IF NOT EXISTS cdb_dev_evidence (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    kind VARCHAR(20) NOT NULL,
    record_key VARCHAR(100) NOT NULL,
    title VARCHAR(190) NOT NULL,
    status VARCHAR(24) NOT NULL,
    severity VARCHAR(12) NOT NULL DEFAULT 'low',
    owner VARCHAR(120) NOT NULL,
    evidence_url VARCHAR(1000) NOT NULL,
    notes TEXT NOT NULL,
    measurements TEXT NOT NULL,
    observed_at DATETIME NOT NULL,
    review_on DATE NULL,
    actor_id INT NOT NULL,
    recorded_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    KEY idx_record (kind, record_key, id),
    KEY idx_observed (kind, observed_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
