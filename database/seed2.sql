-- =========================================
-- PAYROLL TEST SEED
-- =========================================

START TRANSACTION;

-- =========================================
-- 1) CREATE / REUSE TEST BUILDING
-- =========================================
INSERT INTO buildings (
  building_code,
  name,
  address,
  created_at
)
SELECT
  'BLDG-TEST-PAY',
  'TEST BUILDING',
  'Seeded for payroll computation test',
  NOW()
WHERE NOT EXISTS (
  SELECT 1
  FROM buildings
  WHERE building_code = 'BLDG-TEST-PAY'
);

-- =========================================
-- 2) CREATE / REUSE TEST AGENCY
-- =========================================
INSERT INTO agencies (
  agency_code,
  building_id,
  name,
  contact_person,
  contact_number,
  created_at
)
SELECT
  'AGY-TEST-PAY',
  b.id,
  'TEST AGENCY',
  'SYSTEM',
  '00000000000',
  NOW()
FROM buildings b
WHERE b.building_code = 'BLDG-TEST-PAY'
  AND NOT EXISTS (
    SELECT 1
    FROM agencies
    WHERE agency_code = 'AGY-TEST-PAY'
  );

-- =========================================
-- 3) CLEAN OLD TEST TIMESHEETS
-- =========================================
DELETE FROM timesheets
WHERE employee_id IN (
  SELECT id
  FROM employees
  WHERE employee_no IN (
    'EMP001','EMP002','EMP003','EMP004','EMP005',
    'EMP006','EMP007','EMP008','EMP009','EMP010'
  )
);

-- =========================================
-- 4) CLEAN OLD TEST EMPLOYEES
-- =========================================
DELETE FROM employees
WHERE employee_no IN (
  'EMP001','EMP002','EMP003','EMP004','EMP005',
  'EMP006','EMP007','EMP008','EMP009','EMP010'
);

-- =========================================
-- 5) INSERT TEST EMPLOYEES
-- =========================================
INSERT INTO employees (
  agency_id,
  employee_no,
  first_name,
  last_name,
  position,
  daily_rate,
  hourly_rate,
  biometrics_uid,
  shift_start,
  shift_end,
  rest_days,
  status,
  created_at
)
SELECT
  a.id,
  'EMP001',
  'REGULAR_ONLY',
  'TEST',
  'Guard',
  1541.67,
  192.71,
  'TEST-EMP001',
  '08:00',
  '17:00',
  '0',
  'active',
  NOW()
FROM agencies a
WHERE a.agency_code = 'AGY-TEST-PAY';

INSERT INTO employees (
  agency_id,
  employee_no,
  first_name,
  last_name,
  position,
  daily_rate,
  hourly_rate,
  biometrics_uid,
  shift_start,
  shift_end,
  rest_days,
  status,
  created_at
)
SELECT
  a.id,
  'EMP002',
  'REG_OT',
  'TEST',
  'Guard',
  1541.67,
  192.71,
  'TEST-EMP002',
  '08:00',
  '17:00',
  '0',
  'active',
  NOW()
FROM agencies a
WHERE a.agency_code = 'AGY-TEST-PAY';

INSERT INTO employees (
  agency_id,
  employee_no,
  first_name,
  last_name,
  position,
  daily_rate,
  hourly_rate,
  biometrics_uid,
  shift_start,
  shift_end,
  rest_days,
  status,
  created_at
)
SELECT
  a.id,
  'EMP003',
  'HOLIDAY',
  'TEST',
  'Guard',
  1541.67,
  192.71,
  'TEST-EMP003',
  '08:00',
  '17:00',
  '0',
  'active',
  NOW()
FROM agencies a
WHERE a.agency_code = 'AGY-TEST-PAY';

INSERT INTO employees (
  agency_id,
  employee_no,
  first_name,
  last_name,
  position,
  daily_rate,
  hourly_rate,
  biometrics_uid,
  shift_start,
  shift_end,
  rest_days,
  status,
  created_at
)
SELECT
  a.id,
  'EMP004',
  'HOLIDAY_OT',
  'TEST',
  'Guard',
  1541.67,
  192.71,
  'TEST-EMP004',
  '08:00',
  '17:00',
  '0',
  'active',
  NOW()
FROM agencies a
WHERE a.agency_code = 'AGY-TEST-PAY';

INSERT INTO employees (
  agency_id,
  employee_no,
  first_name,
  last_name,
  position,
  daily_rate,
  hourly_rate,
  biometrics_uid,
  shift_start,
  shift_end,
  rest_days,
  status,
  created_at
)
SELECT
  a.id,
  'EMP005',
  'SPECIAL',
  'TEST',
  'Guard',
  1541.67,
  192.71,
  'TEST-EMP005',
  '08:00',
  '17:00',
  '0',
  'active',
  NOW()
FROM agencies a
WHERE a.agency_code = 'AGY-TEST-PAY';

INSERT INTO employees (
  agency_id,
  employee_no,
  first_name,
  last_name,
  position,
  daily_rate,
  hourly_rate,
  biometrics_uid,
  shift_start,
  shift_end,
  rest_days,
  status,
  created_at
)
SELECT
  a.id,
  'EMP006',
  'SPECIAL_OT',
  'TEST',
  'Guard',
  1541.67,
  192.71,
  'TEST-EMP006',
  '08:00',
  '17:00',
  '0',
  'active',
  NOW()
FROM agencies a
WHERE a.agency_code = 'AGY-TEST-PAY';

INSERT INTO employees (
  agency_id,
  employee_no,
  first_name,
  last_name,
  position,
  daily_rate,
  hourly_rate,
  biometrics_uid,
  shift_start,
  shift_end,
  rest_days,
  status,
  created_at
)
SELECT
  a.id,
  'EMP007',
  'SUNDAY',
  'TEST',
  'Guard',
  1541.67,
  192.71,
  'TEST-EMP007',
  '08:00',
  '17:00',
  '1',
  'active',
  NOW()
FROM agencies a
WHERE a.agency_code = 'AGY-TEST-PAY';

INSERT INTO employees (
  agency_id,
  employee_no,
  first_name,
  last_name,
  position,
  daily_rate,
  hourly_rate,
  biometrics_uid,
  shift_start,
  shift_end,
  rest_days,
  status,
  created_at
)
SELECT
  a.id,
  'EMP008',
  'SUNDAY_OT',
  'TEST',
  'Guard',
  1541.67,
  192.71,
  'TEST-EMP008',
  '08:00',
  '17:00',
  '1',
  'active',
  NOW()
FROM agencies a
WHERE a.agency_code = 'AGY-TEST-PAY';

INSERT INTO employees (
  agency_id,
  employee_no,
  first_name,
  last_name,
  position,
  daily_rate,
  hourly_rate,
  biometrics_uid,
  shift_start,
  shift_end,
  rest_days,
  status,
  created_at
)
SELECT
  a.id,
  'EMP009',
  'ND_ONLY',
  'TEST',
  'Guard',
  1541.67,
  192.71,
  'TEST-EMP009',
  '22:00',
  '06:00',
  '0',
  'active',
  NOW()
FROM agencies a
WHERE a.agency_code = 'AGY-TEST-PAY';

INSERT INTO employees (
  agency_id,
  employee_no,
  first_name,
  last_name,
  position,
  daily_rate,
  hourly_rate,
  biometrics_uid,
  shift_start,
  shift_end,
  rest_days,
  status,
  created_at
)
SELECT
  a.id,
  'EMP010',
  'MIXED_ALL',
  'TEST',
  'Guard',
  1541.67,
  192.71,
  'TEST-EMP010',
  '08:00',
  '17:00',
  '1',
  'active',
  NOW()
FROM agencies a
WHERE a.agency_code = 'AGY-TEST-PAY';

-- =========================================
-- 6) INSERT TIMESHEETS
-- =========================================

-- EMP001: Regular only (104 hrs total, semimonthly trigger)
INSERT INTO timesheets (
  employee_id,
  work_date,
  time_in,
  time_out,
  minutes_worked,
  minutes_late,
  minutes_ut,
  minutes_ot,
  minutes_nd,
  is_rest_day,
  holiday_type,
  created_at
)
SELECT
  e.id,
  '2026-03-01',
  NULL,
  NULL,
  6240,
  0,
  0,
  0,
  0,
  0,
  NULL,
  NOW()
FROM employees e
WHERE e.employee_no = 'EMP001';

-- EMP002: Regular + 2 hrs OT
INSERT INTO timesheets (
  employee_id,
  work_date,
  time_in,
  time_out,
  minutes_worked,
  minutes_late,
  minutes_ut,
  minutes_ot,
  minutes_nd,
  is_rest_day,
  holiday_type,
  created_at
)
SELECT
  e.id,
  '2026-03-01',
  NULL,
  NULL,
  480,
  0,
  0,
  120,
  0,
  0,
  NULL,
  NOW()
FROM employees e
WHERE e.employee_no = 'EMP002';

-- EMP003: Holiday only
INSERT INTO timesheets (
  employee_id,
  work_date,
  time_in,
  time_out,
  minutes_worked,
  minutes_late,
  minutes_ut,
  minutes_ot,
  minutes_nd,
  is_rest_day,
  holiday_type,
  created_at
)
SELECT
  e.id,
  '2026-03-01',
  NULL,
  NULL,
  480,
  0,
  0,
  0,
  0,
  0,
  'regular',
  NOW()
FROM employees e
WHERE e.employee_no = 'EMP003';

-- EMP004: Holiday + 2 hrs OT
INSERT INTO timesheets (
  employee_id,
  work_date,
  time_in,
  time_out,
  minutes_worked,
  minutes_late,
  minutes_ut,
  minutes_ot,
  minutes_nd,
  is_rest_day,
  holiday_type,
  created_at
)
SELECT
  e.id,
  '2026-03-01',
  NULL,
  NULL,
  480,
  0,
  0,
  120,
  0,
  0,
  'regular',
  NOW()
FROM employees e
WHERE e.employee_no = 'EMP004';

-- EMP005: Special holiday only
INSERT INTO timesheets (
  employee_id,
  work_date,
  time_in,
  time_out,
  minutes_worked,
  minutes_late,
  minutes_ut,
  minutes_ot,
  minutes_nd,
  is_rest_day,
  holiday_type,
  created_at
)
SELECT
  e.id,
  '2026-03-01',
  NULL,
  NULL,
  480,
  0,
  0,
  0,
  0,
  0,
  'special',
  NOW()
FROM employees e
WHERE e.employee_no = 'EMP005';

-- EMP006: Special holiday + 2 hrs OT
INSERT INTO timesheets (
  employee_id,
  work_date,
  time_in,
  time_out,
  minutes_worked,
  minutes_late,
  minutes_ut,
  minutes_ot,
  minutes_nd,
  is_rest_day,
  holiday_type,
  created_at
)
SELECT
  e.id,
  '2026-03-01',
  NULL,
  NULL,
  480,
  0,
  0,
  120,
  0,
  0,
  'special',
  NOW()
FROM employees e
WHERE e.employee_no = 'EMP006';

-- EMP007: Sunday only
INSERT INTO timesheets (
  employee_id,
  work_date,
  time_in,
  time_out,
  minutes_worked,
  minutes_late,
  minutes_ut,
  minutes_ot,
  minutes_nd,
  is_rest_day,
  holiday_type,
  created_at
)
SELECT
  e.id,
  '2026-03-01',
  NULL,
  NULL,
  480,
  0,
  0,
  0,
  0,
  1,
  NULL,
  NOW()
FROM employees e
WHERE e.employee_no = 'EMP007';

-- EMP008: Sunday + 2 hrs OT
INSERT INTO timesheets (
  employee_id,
  work_date,
  time_in,
  time_out,
  minutes_worked,
  minutes_late,
  minutes_ut,
  minutes_ot,
  minutes_nd,
  is_rest_day,
  holiday_type,
  created_at
)
SELECT
  e.id,
  '2026-03-01',
  NULL,
  NULL,
  480,
  0,
  0,
  120,
  0,
  1,
  NULL,
  NOW()
FROM employees e
WHERE e.employee_no = 'EMP008';

-- EMP009: Night differential only (4 hrs ND)
INSERT INTO timesheets (
  employee_id,
  work_date,
  time_in,
  time_out,
  minutes_worked,
  minutes_late,
  minutes_ut,
  minutes_ot,
  minutes_nd,
  is_rest_day,
  holiday_type,
  created_at
)
SELECT
  e.id,
  '2026-03-01',
  NULL,
  NULL,
  480,
  0,
  0,
  0,
  240,
  0,
  NULL,
  NOW()
FROM employees e
WHERE e.employee_no = 'EMP009';

-- EMP010: Mixed regular + OT + ND
INSERT INTO timesheets (
  employee_id,
  work_date,
  time_in,
  time_out,
  minutes_worked,
  minutes_late,
  minutes_ut,
  minutes_ot,
  minutes_nd,
  is_rest_day,
  holiday_type,
  created_at
)
SELECT
  e.id,
  '2026-03-01',
  NULL,
  NULL,
  480,
  0,
  0,
  120,
  120,
  0,
  NULL,
  NOW()
FROM employees e
WHERE e.employee_no = 'EMP010';

-- EMP010: Mixed holiday + OT
INSERT INTO timesheets (
  employee_id,
  work_date,
  time_in,
  time_out,
  minutes_worked,
  minutes_late,
  minutes_ut,
  minutes_ot,
  minutes_nd,
  is_rest_day,
  holiday_type,
  created_at
)
SELECT
  e.id,
  '2026-03-02',
  NULL,
  NULL,
  480,
  0,
  0,
  120,
  0,
  0,
  'regular',
  NOW()
FROM employees e
WHERE e.employee_no = 'EMP010';

-- EMP010: Mixed special holiday + OT
INSERT INTO timesheets (
  employee_id,
  work_date,
  time_in,
  time_out,
  minutes_worked,
  minutes_late,
  minutes_ut,
  minutes_ot,
  minutes_nd,
  is_rest_day,
  holiday_type,
  created_at
)
SELECT
  e.id,
  '2026-03-03',
  NULL,
  NULL,
  480,
  0,
  0,
  120,
  0,
  0,
  'special',
  NOW()
FROM employees e
WHERE e.employee_no = 'EMP010';

-- EMP010: Mixed Sunday + OT
INSERT INTO timesheets (
  employee_id,
  work_date,
  time_in,
  time_out,
  minutes_worked,
  minutes_late,
  minutes_ut,
  minutes_ot,
  minutes_nd,
  is_rest_day,
  holiday_type,
  created_at
)
SELECT
  e.id,
  '2026-03-04',
  NULL,
  NULL,
  480,
  0,
  0,
  120,
  0,
  1,
  NULL,
  NOW()
FROM employees e
WHERE e.employee_no = 'EMP010';

COMMIT;