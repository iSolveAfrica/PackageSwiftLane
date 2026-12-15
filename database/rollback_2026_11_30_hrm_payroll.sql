-- =============================================================================
-- Rollback of migrations/2026_11_30_hrm_payroll.sql (HR & Payroll).
--
-- The migration only ADDED tables and rows, so the rollback removes exactly
-- those: the cdb_hr_* tables, the HRM_PAYROLL permission rows and their role
-- grants, the module's settings namespace and the ledger row. No existing
-- table, column or row is touched (cdb_users, cdb_staff_*, cdb_departments
-- are left as they were).
--
-- WARNING: dropping the tables deletes every HR record, leave request, payroll
-- run and payslip entered since the upgrade. Export what you need first
-- (HR & Payroll > Reports), or restore from a backup instead.
-- =============================================================================
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;
-- part 2 (2026_12_01_hrm_people_ops) depends on part 1, so it goes too
DROP TABLE IF EXISTS cdb_hr_exits, cdb_hr_cases, cdb_hr_training_attendees, cdb_hr_trainings, cdb_hr_appraisals, cdb_hr_appraisal_cycles,
    cdb_hr_attendance, cdb_hr_branch_geo;
DROP TABLE IF EXISTS cdb_hr_loan_repayments, cdb_hr_loans, cdb_hr_payslips, cdb_hr_run_inputs, cdb_hr_payroll_runs,
    cdb_hr_holidays, cdb_hr_leave_adjustments, cdb_hr_leave_requests, cdb_hr_leave_types, cdb_hr_timesheets, cdb_hr_branch_rates,
    cdb_hr_employee_elements, cdb_hr_pay_elements, cdb_hr_pay_groups, cdb_hr_statutory_rates, cdb_hr_tax_bands,
    cdb_hr_change_requests, cdb_hr_history, cdb_hr_documents, cdb_hr_positions, cdb_hr_employees;
SET FOREIGN_KEY_CHECKS = 1;

DELETE p FROM cdb_user_role_permissions p JOIN cdb_user_module_actions a ON a.id = p.module_action_id
 JOIN cdb_user_module_permissions m ON m.id = a.module_id WHERE m.module_name = 'HRM_PAYROLL';
DELETE o FROM cdb_user_permission_overrides o JOIN cdb_user_module_actions a ON a.id = o.module_action_id
 JOIN cdb_user_module_permissions m ON m.id = a.module_id WHERE m.module_name = 'HRM_PAYROLL';
DELETE d FROM cdb_department_permissions d JOIN cdb_user_module_actions a ON a.id = d.module_action_id
 JOIN cdb_user_module_permissions m ON m.id = a.module_id WHERE m.module_name = 'HRM_PAYROLL';
DELETE a FROM cdb_user_module_actions a JOIN cdb_user_module_permissions m ON m.id = a.module_id WHERE m.module_name = 'HRM_PAYROLL';
DELETE FROM cdb_user_module_permissions WHERE module_name = 'HRM_PAYROLL';

SET @t := (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_ops_settings');
SET @sql := IF(@t > 0, 'DELETE FROM cdb_ops_settings WHERE ns = ''hrm''', 'DO 0');
PREPARE st FROM @sql; EXECUTE st; DEALLOCATE PREPARE st;

DELETE FROM cdb_schema_migrations WHERE name IN ('2026_11_30_hrm_payroll', '2026_12_01_hrm_people_ops');
SELECT 'rollback done: 2026_11_30_hrm_payroll' AS result;
