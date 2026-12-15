-- Attendance module: ZKTeco ADMS devices, staff mapping, punches (device / app / manual),
-- shifts and rules, consolidated daily records and device commands.
CREATE TABLE IF NOT EXISTS cdb_att_devices (
 id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(120) NOT NULL, serial VARCHAR(64) NOT NULL,
 branch_id INT NULL, ip VARCHAR(64) NULL, firmware VARCHAR(120) NULL, active TINYINT NOT NULL DEFAULT 1,
 last_seen DATETIME NULL, last_log DATETIME NULL, created_by INT NULL, created_at DATETIME NOT NULL,
 UNIQUE KEY uq_serial (serial)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS cdb_att_unknown_devices (
 serial VARCHAR(64) PRIMARY KEY, ip VARCHAR(64) NULL, first_seen DATETIME NOT NULL, last_seen DATETIME NOT NULL, hits INT NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS cdb_att_device_users (
 device_id INT NOT NULL, pin VARCHAR(32) NOT NULL, name VARCHAR(120) NOT NULL DEFAULT '', privilege INT NOT NULL DEFAULT 0,
 card VARCHAR(64) NULL, updated_at DATETIME NOT NULL, PRIMARY KEY (device_id, pin)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS cdb_att_staff_map (
 user_id INT PRIMARY KEY, pin VARCHAR(32) NOT NULL, updated_by INT NULL, updated_at DATETIME NOT NULL,
 UNIQUE KEY uq_pin (pin)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS cdb_att_punches (
 id BIGINT AUTO_INCREMENT PRIMARY KEY, source VARCHAR(8) NOT NULL, source_key CHAR(40) NOT NULL,
 device_id INT NULL, pin VARCHAR(32) NULL, user_id INT NULL, punched_at DATETIME NOT NULL,
 direction VARCHAR(4) NOT NULL DEFAULT 'auto', verify VARCHAR(16) NULL,
 lat DECIMAL(10,7) NULL, lng DECIMAL(10,7) NULL, accuracy_m INT NULL, distance_m INT NULL, branch_id INT NULL,
 note VARCHAR(255) NULL, created_by INT NULL, created_at DATETIME NOT NULL, voided TINYINT NOT NULL DEFAULT 0,
 UNIQUE KEY uq_source (source_key), KEY idx_user_time (user_id, punched_at), KEY idx_pin_time (pin, punched_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS cdb_att_shifts (
 id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(80) NOT NULL, start_time TIME NOT NULL, end_time TIME NOT NULL,
 break_min INT NOT NULL DEFAULT 60, grace_late_min INT NOT NULL DEFAULT 10, grace_early_min INT NOT NULL DEFAULT 10,
 half_day_pct INT NOT NULL DEFAULT 50, workdays VARCHAR(20) NOT NULL DEFAULT '1,2,3,4,5', is_default TINYINT NOT NULL DEFAULT 0,
 created_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
INSERT INTO cdb_att_shifts (name, start_time, end_time, break_min, grace_late_min, grace_early_min, half_day_pct, workdays, is_default, created_at)
 SELECT 'Office day (8:00 – 17:00)', '08:00:00', '17:00:00', 60, 10, 10, 50, '1,2,3,4,5', 1, NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM cdb_att_shifts);
CREATE TABLE IF NOT EXISTS cdb_att_shift_assign (
 user_id INT PRIMARY KEY, shift_id INT NOT NULL, updated_by INT NULL, updated_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS cdb_att_daily (
 user_id INT NOT NULL, work_date DATE NOT NULL, shift_id INT NULL, first_in DATETIME NULL, last_out DATETIME NULL,
 punches INT NOT NULL DEFAULT 0, worked_min INT NOT NULL DEFAULT 0, expected_min INT NOT NULL DEFAULT 0,
 late_min INT NOT NULL DEFAULT 0, early_min INT NOT NULL DEFAULT 0, variance_min INT NOT NULL DEFAULT 0,
 status VARCHAR(12) NOT NULL, is_late TINYINT NOT NULL DEFAULT 0, is_early TINYINT NOT NULL DEFAULT 0,
 sources VARCHAR(40) NOT NULL DEFAULT '', computed_at DATETIME NOT NULL,
 PRIMARY KEY (user_id, work_date), KEY idx_date_status (work_date, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS cdb_att_commands (
 id INT AUTO_INCREMENT PRIMARY KEY, device_id INT NOT NULL, user_id INT NULL, command VARCHAR(500) NOT NULL, kind VARCHAR(20) NOT NULL,
 status VARCHAR(10) NOT NULL DEFAULT 'pending', return_code VARCHAR(20) NULL, created_by INT NULL, created_at DATETIME NOT NULL,
 sent_at DATETIME NULL, executed_at DATETIME NULL, failed_at DATETIME NULL, KEY idx_dev_status (device_id, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS cdb_att_audit (
 id BIGINT AUTO_INCREMENT PRIMARY KEY, actor INT NULL, action VARCHAR(40) NOT NULL, entity VARCHAR(40) NOT NULL, entity_id VARCHAR(64) NOT NULL,
 detail TEXT NULL, created_at DATETIME NOT NULL, KEY idx_entity (entity, entity_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS cdb_att_settings (
 k VARCHAR(60) PRIMARY KEY, v VARCHAR(255) NOT NULL, updated_by INT NULL, updated_at DATETIME NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
INSERT IGNORE INTO cdb_att_settings (k, v) VALUES ('app_checkin', '1'), ('radius_m', '20'), ('max_accuracy_m', '50'), ('allow_unassigned_office', '0'), ('min_gap_min', '2');
