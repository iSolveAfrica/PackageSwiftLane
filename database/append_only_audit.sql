-- Append-only audit trail and immutable posted journals.
-- Generated from helpers/security_controls.php (sc_appendOnlyTriggers); keep the two in step.
-- cron/security_controls.php installs these itself when the app's database account
-- has the TRIGGER privilege. Otherwise a database administrator runs this file once:
--   mysql -u <admin> <database> < database/append_only_audit.sql
-- Re-running is safe (each trigger is dropped and created again).

DELIMITER //
DROP TRIGGER IF EXISTS sc_activity_log_no_update//
CREATE TRIGGER sc_activity_log_no_update BEFORE UPDATE ON cdb_activity_log FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Audit trail is append-only: entries cannot be changed'//

DROP TRIGGER IF EXISTS sc_activity_log_no_delete//
CREATE TRIGGER sc_activity_log_no_delete BEFORE DELETE ON cdb_activity_log FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Audit trail is append-only: entries cannot be deleted'//

DROP TRIGGER IF EXISTS sc_acc_audit_no_update//
CREATE TRIGGER sc_acc_audit_no_update BEFORE UPDATE ON cdb_acc_audit FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Accounting audit trail is append-only'//

DROP TRIGGER IF EXISTS sc_acc_audit_no_delete//
CREATE TRIGGER sc_acc_audit_no_delete BEFORE DELETE ON cdb_acc_audit FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Accounting audit trail is append-only'//

DROP TRIGGER IF EXISTS sc_acc_journal_posted_update//
CREATE TRIGGER sc_acc_journal_posted_update BEFORE UPDATE ON cdb_acc_journals FOR EACH ROW BEGIN IF OLD.status = 'posted' AND (NEW.status <> OLD.status OR NEW.entry_date <> OLD.entry_date OR NEW.description <> OLD.description OR NEW.currency <> OLD.currency OR NEW.exchange_rate <> OLD.exchange_rate OR NOT (NEW.source_key <=> OLD.source_key) OR NOT (NEW.posted_by <=> OLD.posted_by) OR NOT (NEW.posted_at <=> OLD.posted_at)) THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Posted journals cannot be changed; post a reversal or adjustment'; END IF; END//

DROP TRIGGER IF EXISTS sc_acc_journal_posted_delete//
CREATE TRIGGER sc_acc_journal_posted_delete BEFORE DELETE ON cdb_acc_journals FOR EACH ROW BEGIN IF OLD.status = 'posted' THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Posted journals cannot be deleted; post a reversal'; END IF; END//

DROP TRIGGER IF EXISTS sc_acc_lines_posted_update//
CREATE TRIGGER sc_acc_lines_posted_update BEFORE UPDATE ON cdb_acc_lines FOR EACH ROW BEGIN IF (SELECT status FROM cdb_acc_journals WHERE id = OLD.journal_id) = 'posted' THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Lines of a posted journal cannot be changed; post a reversal or adjustment'; END IF; END//

DROP TRIGGER IF EXISTS sc_acc_lines_posted_delete//
CREATE TRIGGER sc_acc_lines_posted_delete BEFORE DELETE ON cdb_acc_lines FOR EACH ROW BEGIN IF (SELECT status FROM cdb_acc_journals WHERE id = OLD.journal_id) = 'posted' THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Lines of a posted journal cannot be deleted; post a reversal'; END IF; END//

DELIMITER ;
