-- Clean database except admin user (id=1)
-- WARNING: destructive. Make a backup before running.
-- Target DB: payroll_standard

SET FOREIGN_KEY_CHECKS = 0;

-- 1) Keep only the admin row
DELETE FROM users
WHERE id <> 1;

-- 2) Remove user<->building mappings
DELETE FROM user_buildings;

-- 3) Remove all audit / notifications that reference deleted users
DELETE FROM audit_logs;
DELETE FROM notifications;

-- 4) Remove all operational/transactional tables
DELETE FROM payroll_approvals;
DELETE FROM payroll_items;
DELETE FROM payroll_runs;
DELETE FROM attendance_approvals;
DELETE FROM attendance_logs;
DELETE FROM overtime_requests;
DELETE FROM reliever_posting_requests;
DELETE FROM timesheets;

DELETE FROM manpower_posting_requests;
DELETE FROM manpower_schedule_proposals;
DELETE FROM change_dayoff_requests;
DELETE FROM tax_setting_requests;
DELETE FROM payroll_multiplier_profile_requests;
DELETE FROM attendance_approvals;

-- 5) Remove biometric + employee data (employees depend on agencies)
DELETE FROM employee_schedules;
DELETE FROM employee_biometrics;

-- 6) Remove biometrics devices
DELETE FROM employee_schedules; -- (idempotent safety)
DELETE FROM biometrics_devices;

-- 7) Remove payroll configuration / master data
--    (agencies, buildings, companies, employees, holidays, rates, etc.)
DELETE FROM payroll_positions;
DELETE FROM payroll_multiplier_profiles;
DELETE FROM payroll_multiplier_profile_requests;
DELETE FROM payroll_multiplier_profiles;

DELETE FROM tax_settings;

DELETE FROM overtime_requests;
DELETE FROM reliever_posting_requests;

DELETE FROM employees;
DELETE FROM agencies;
DELETE FROM agency_buildings;

DELETE FROM companies;
DELETE FROM company_buildings;

DELETE FROM holidays;
DELETE FROM buildings;

-- 8) Reset auto-increment where applicable (optional but helpful)
--    If you want a full reset, add explicit ALTER TABLE ... AUTO_INCREMENT.

SET FOREIGN_KEY_CHECKS = 1;

-- Quick sanity checks
-- SELECT COUNT(*) FROM users;  -- should be 1
-- SELECT * FROM users;        -- admin only

