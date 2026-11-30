-- Riders: licence / vehicle profile and the indexes that make the Riders pages fast.
-- helpers/rider_profile.php and views/sl/data/riders.php also apply these on first use.

CREATE TABLE IF NOT EXISTS cdb_rider_profiles (
    user_id INT NOT NULL,
    licence_no VARCHAR(40) NOT NULL DEFAULT '',
    licence_ref VARCHAR(40) NOT NULL DEFAULT '',
    licence_classes VARCHAR(20) NOT NULL DEFAULT '',      -- e.g. "A,B"
    date_of_birth DATE NULL,
    issue_date DATE NULL,
    expiry_date DATE NULL,
    first_renewal DATE NULL,
    second_renewal DATE NULL,
    nationality VARCHAR(40) NOT NULL DEFAULT 'Ghanaian',
    restrictions VARCHAR(40) NOT NULL DEFAULT '',         -- auto,glasses
    licence_front VARCHAR(255) NULL,                      -- driver_files/...
    licence_back VARCHAR(255) NULL,
    vehicle_make VARCHAR(60) NOT NULL DEFAULT '',
    vehicle_colour VARCHAR(30) NOT NULL DEFAULT '',
    emergency_name VARCHAR(120) NOT NULL DEFAULT '',
    emergency_phone VARCHAR(40) NOT NULL DEFAULT '',
    updated_by INT NULL,
    updated_at DATETIME NULL,
    PRIMARY KEY (user_id),
    KEY idx_expiry (expiry_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- The rider job query looks up the latest shipping address by tracking number and the time the
-- final status was reached; without these each job scanned the whole table (35 s for 37k jobs).
-- Safe to run again: each index is added only when it is missing (works on MySQL 8 and MariaDB).
SET @ix := (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_address_shipments' AND INDEX_NAME = 'idx_as_track');
SET @sql := IF(@ix = 0, 'ALTER TABLE cdb_address_shipments ADD INDEX idx_as_track (order_track)', 'DO 0');
PREPARE st FROM @sql; EXECUTE st; DEALLOCATE PREPARE st;

SET @ix := (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_courier_track' AND INDEX_NAME = 'idx_track_order_status');
SET @sql := IF(@ix = 0, 'ALTER TABLE cdb_courier_track ADD INDEX idx_track_order_status (order_id, status_courier, t_date)', 'DO 0');
PREPARE st FROM @sql; EXECUTE st; DEALLOCATE PREPARE st;
