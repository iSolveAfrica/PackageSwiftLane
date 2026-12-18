-- Promotions shown to customers (ribbon, dashboard hero, calculator and new-shipment prices).
-- The app also creates this table on first use (helpers/promos.php, cdp_promoEnsure).
CREATE TABLE IF NOT EXISTS cdb_promos (
    id INT NOT NULL AUTO_INCREMENT,
    title VARCHAR(120) NOT NULL,
    headline VARCHAR(190) NOT NULL DEFAULT '',
    details TEXT NULL,
    kind VARCHAR(10) NOT NULL DEFAULT 'percent',
    value DECIMAL(12,2) NOT NULL DEFAULT 0,
    category_id INT NOT NULL DEFAULT 0,
    origin_id INT NOT NULL DEFAULT 0,
    destiny_id INT NOT NULL DEFAULT 0,
    starts_at DATETIME NOT NULL,
    ends_at DATETIME NOT NULL,
    theme VARCHAR(12) NOT NULL DEFAULT 'sunset',
    code VARCHAR(40) NOT NULL DEFAULT '',
    active TINYINT(1) NOT NULL DEFAULT 1,
    created_by INT NULL,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    KEY idx_live (active, starts_at, ends_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
