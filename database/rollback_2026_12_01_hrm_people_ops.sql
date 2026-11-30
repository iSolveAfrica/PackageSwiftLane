-- =============================================================================
-- Rollback of migrations/2026_12_01_hrm_people_ops.sql (HR part 2).
-- Removes only what that migration added: its tables and its five permission
-- rows (with their grants). Part 1 (2026_11_30_hrm_payroll) is left alone.
-- WARNING: deletes attendance, appraisals, training, cases and exit records.
-- =============================================================================
SET NAMES utf8mb4;
DROP TABLE IF EXISTS cdb_hr_exits, cdb_hr_cases, cdb_hr_training_attendees, cdb_hr_trainings, cdb_hr_appraisals, cdb_hr_appraisal_cycles,
    cdb_hr_attendance, cdb_hr_branch_geo;

DELETE p FROM cdb_user_role_permissions p JOIN cdb_user_module_actions a ON a.id = p.module_action_id
 WHERE a.action_name IN ('attendance_view','performance_manage','training_manage','cases_manage','exit_manage');
DELETE o FROM cdb_user_permission_overrides o JOIN cdb_user_module_actions a ON a.id = o.module_action_id
 WHERE a.action_name IN ('attendance_view','performance_manage','training_manage','cases_manage','exit_manage');
DELETE d FROM cdb_department_permissions d JOIN cdb_user_module_actions a ON a.id = d.module_action_id
 WHERE a.action_name IN ('attendance_view','performance_manage','training_manage','cases_manage','exit_manage');
DELETE FROM cdb_user_module_actions WHERE action_name IN ('attendance_view','performance_manage','training_manage','cases_manage','exit_manage');

DELETE FROM cdb_schema_migrations WHERE name = '2026_12_01_hrm_people_ops';
SELECT 'rollback done: 2026_12_01_hrm_people_ops' AS result;
