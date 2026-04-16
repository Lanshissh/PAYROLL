-- AGENCY EMPLOYEE DATA
-- Adds regular employee records to the existing non-CCS agencies.
-- Uses the current employees table format and existing payroll position rates.

START TRANSACTION;

-- GLOCKE, agency_id 2
INSERT INTO employees (
  agency_id,
  employee_no,
  first_name,
  last_name,
  position,
  daily_rate,
  hourly_rate,
  biometrics_uid,
  status,
  created_at,
  updated_at
)
SELECT
  2,
  'EMP-005',
  'Maria',
  'Lopez',
  p.position_name,
  p.daily_rate,
  p.hourly_rate,
  '5',
  'active',
  NOW(),
  NOW()
FROM payroll_positions p
WHERE p.position_name = 'Security Guard'
  AND NOT EXISTS (
    SELECT 1 FROM employees WHERE employee_no = 'EMP-005'
  );

INSERT INTO employees (
  agency_id,
  employee_no,
  first_name,
  last_name,
  position,
  daily_rate,
  hourly_rate,
  biometrics_uid,
  status,
  created_at,
  updated_at
)
SELECT
  2,
  'EMP-006',
  'Ramon',
  'Dela Cruz',
  p.position_name,
  p.daily_rate,
  p.hourly_rate,
  '6',
  'active',
  NOW(),
  NOW()
FROM payroll_positions p
WHERE p.position_name = 'Janitorial'
  AND NOT EXISTS (
    SELECT 1 FROM employees WHERE employee_no = 'EMP-006'
  );

INSERT INTO employees (
  agency_id,
  employee_no,
  first_name,
  last_name,
  position,
  daily_rate,
  hourly_rate,
  biometrics_uid,
  status,
  created_at,
  updated_at
)
SELECT
  2,
  'EMP-007',
  'Carla',
  'Mendoza',
  p.position_name,
  p.daily_rate,
  p.hourly_rate,
  '7',
  'active',
  NOW(),
  NOW()
FROM payroll_positions p
WHERE p.position_name = 'Supervisor'
  AND NOT EXISTS (
    SELECT 1 FROM employees WHERE employee_no = 'EMP-007'
  );

-- GRANDIOSE, agency_id 8
INSERT INTO employees (
  agency_id,
  employee_no,
  first_name,
  last_name,
  position,
  daily_rate,
  hourly_rate,
  biometrics_uid,
  status,
  created_at,
  updated_at
)
SELECT
  8,
  'EMP-008',
  'Joshua',
  'Aquino',
  p.position_name,
  p.daily_rate,
  p.hourly_rate,
  '8',
  'active',
  NOW(),
  NOW()
FROM payroll_positions p
WHERE p.position_name = 'Security Guard'
  AND NOT EXISTS (
    SELECT 1 FROM employees WHERE employee_no = 'EMP-008'
  );

INSERT INTO employees (
  agency_id,
  employee_no,
  first_name,
  last_name,
  position,
  daily_rate,
  hourly_rate,
  biometrics_uid,
  status,
  created_at,
  updated_at
)
SELECT
  8,
  'EMP-009',
  'Liza',
  'Torres',
  p.position_name,
  p.daily_rate,
  p.hourly_rate,
  '9',
  'active',
  NOW(),
  NOW()
FROM payroll_positions p
WHERE p.position_name = 'Janitorial'
  AND NOT EXISTS (
    SELECT 1 FROM employees WHERE employee_no = 'EMP-009'
  );

INSERT INTO employees (
  agency_id,
  employee_no,
  first_name,
  last_name,
  position,
  daily_rate,
  hourly_rate,
  biometrics_uid,
  status,
  created_at,
  updated_at
)
SELECT
  8,
  'EMP-010',
  'Miguel',
  'Ramos',
  p.position_name,
  p.daily_rate,
  p.hourly_rate,
  '10',
  'active',
  NOW(),
  NOW()
FROM payroll_positions p
WHERE p.position_name = 'Team Leader'
  AND NOT EXISTS (
    SELECT 1 FROM employees WHERE employee_no = 'EMP-010'
  );

-- ALL AROUND, agency_id 9
INSERT INTO employees (
  agency_id,
  employee_no,
  first_name,
  last_name,
  position,
  daily_rate,
  hourly_rate,
  biometrics_uid,
  status,
  created_at,
  updated_at
)
SELECT
  9,
  'EMP-011',
  'Grace',
  'Villanueva',
  p.position_name,
  p.daily_rate,
  p.hourly_rate,
  '11',
  'active',
  NOW(),
  NOW()
FROM payroll_positions p
WHERE p.position_name = 'Janitorial'
  AND NOT EXISTS (
    SELECT 1 FROM employees WHERE employee_no = 'EMP-011'
  );

INSERT INTO employees (
  agency_id,
  employee_no,
  first_name,
  last_name,
  position,
  daily_rate,
  hourly_rate,
  biometrics_uid,
  status,
  created_at,
  updated_at
)
SELECT
  9,
  'EMP-012',
  'Patrick',
  'Lim',
  p.position_name,
  p.daily_rate,
  p.hourly_rate,
  '12',
  'active',
  NOW(),
  NOW()
FROM payroll_positions p
WHERE p.position_name = 'Security Guard'
  AND NOT EXISTS (
    SELECT 1 FROM employees WHERE employee_no = 'EMP-012'
  );

INSERT INTO employees (
  agency_id,
  employee_no,
  first_name,
  last_name,
  position,
  daily_rate,
  hourly_rate,
  biometrics_uid,
  status,
  created_at,
  updated_at
)
SELECT
  9,
  'EMP-013',
  'Sofia',
  'Navarro',
  p.position_name,
  p.daily_rate,
  p.hourly_rate,
  '13',
  'active',
  NOW(),
  NOW()
FROM payroll_positions p
WHERE p.position_name = 'Supervisor'
  AND NOT EXISTS (
    SELECT 1 FROM employees WHERE employee_no = 'EMP-013'
  );

COMMIT;
