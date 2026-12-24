-- Indexes for the lookups that run on every signed-in request (cdb_users by username / email) and on every parcel,
-- load and address list. These tables had the primary key only, so each lookup read the whole table.
-- Ordinary indexes, never UNIQUE: live data can hold empty or repeated e-mails. An index that already leads with the
-- column, under any name, is left alone. Additive and re-runnable; run it at a quiet time.
SET NAMES utf8mb4;

SET @c := (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_users' AND COLUMN_NAME = 'username' AND SEQ_IN_INDEX = 1);
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_users ADD KEY idx_users_username (username(64))', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @c := (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_users' AND COLUMN_NAME = 'email' AND SEQ_IN_INDEX = 1);
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_users ADD KEY idx_users_email (email)', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @c := (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_add_order' AND COLUMN_NAME = 'order_no' AND SEQ_IN_INDEX = 1);
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_add_order ADD KEY idx_order_no (order_no(32))', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @c := (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_add_order' AND COLUMN_NAME = 'receiver_id' AND SEQ_IN_INDEX = 1);
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_add_order ADD KEY idx_order_receiver (receiver_id)', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @c := (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_add_order_item' AND COLUMN_NAME = 'order_id' AND SEQ_IN_INDEX = 1);
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_add_order_item ADD KEY idx_item_order (order_id)', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @c := (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_address_shipments' AND COLUMN_NAME = 'order_id' AND SEQ_IN_INDEX = 1);
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_address_shipments ADD KEY idx_as_order (order_id)', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @c := (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_customers_packages' AND COLUMN_NAME = 'order_no' AND SEQ_IN_INDEX = 1);
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_customers_packages ADD KEY idx_pkg_order_no (order_no(32))', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @c := (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_consolidate_detail' AND COLUMN_NAME = 'consolidate_id' AND SEQ_IN_INDEX = 1);
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_consolidate_detail ADD KEY idx_cd_consolidate (consolidate_id)', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @c := (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_consolidate_detail' AND COLUMN_NAME = 'order_id' AND SEQ_IN_INDEX = 1);
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_consolidate_detail ADD KEY idx_cd_order (order_id)', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @c := (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_consolidate_detail' AND COLUMN_NAME = 'order_no' AND SEQ_IN_INDEX = 1);
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_consolidate_detail ADD KEY idx_cd_order_no (order_no(32))', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @c := (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_consolidate_packages_detail' AND COLUMN_NAME = 'consolidate_id' AND SEQ_IN_INDEX = 1);
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_consolidate_packages_detail ADD KEY idx_cpd_consolidate (consolidate_id)', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @c := (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_consolidate_packages_detail' AND COLUMN_NAME = 'order_id' AND SEQ_IN_INDEX = 1);
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_consolidate_packages_detail ADD KEY idx_cpd_order (order_id)', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @c := (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_consolidate_packages_detail' AND COLUMN_NAME = 'order_no' AND SEQ_IN_INDEX = 1);
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_consolidate_packages_detail ADD KEY idx_cpd_order_no (order_no(32))', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @c := (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_recipients' AND COLUMN_NAME = 'sender_id' AND SEQ_IN_INDEX = 1);
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_recipients ADD KEY idx_rec_sender (sender_id)', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @c := (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_recipients_addresses' AND COLUMN_NAME = 'recipient_id' AND SEQ_IN_INDEX = 1);
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_recipients_addresses ADD KEY idx_ra_recipient (recipient_id)', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @c := (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_senders_addresses' AND COLUMN_NAME = 'user_id' AND SEQ_IN_INDEX = 1);
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_senders_addresses ADD KEY idx_sa_user (user_id)', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @c := (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_charges_order' AND COLUMN_NAME = 'order_id' AND SEQ_IN_INDEX = 1);
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_charges_order ADD KEY idx_co_order (order_id)', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @c := (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_order_user_history' AND COLUMN_NAME = 'order_id' AND SEQ_IN_INDEX = 1);
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_order_user_history ADD KEY idx_ouh_order (order_id)', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

INSERT INTO cdb_schema_migrations (name, applied_at) SELECT '2026_12_24_speed_indexes', NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM cdb_schema_migrations WHERE name = '2026_12_24_speed_indexes');
SELECT 'ok: 2026_12_24_speed_indexes' AS result;
