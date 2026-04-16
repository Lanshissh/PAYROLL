-- PAYROLL REALISTIC DATA
-- Uses existing records from the current database:
-- Agency: 7 (CCS)
-- Employees: 57, 58, 59, 60
-- Users: 1 admin, 15 agency, 2 operator, 4 finance, 13 BU head, 14 treasury
--
-- This file creates current-year payroll vouchers using the real IDs above.

START TRANSACTION;

SET @payroll_year := YEAR(CURDATE());

-- ---------------------------------------------------------------------
-- Existing real IDs used by this payroll data set.
-- ---------------------------------------------------------------------
SET @agency_id := 7;
SET @employee_1 := 57;
SET @employee_2 := 58;
SET @employee_3 := 59;
SET @employee_4 := 60;

SET @admin_id := 1;
SET @agency_user_id := 15;
SET @operator_id := 2;
SET @finance_id := 4;
SET @bu_head_id := 13;
SET @treasury_id := 14;

SET @agency_rate := (
  SELECT agency_rate
  FROM agencies
  WHERE id = @agency_id
  LIMIT 1
);

-- Give workflow users access to the real agency building if needed.
INSERT INTO user_buildings (
  user_id,
  building_id,
  created_at
)
SELECT
  u.id,
  a.building_id,
  NOW()
FROM users u
CROSS JOIN agencies a
WHERE a.id = @agency_id
  AND u.id IN (@operator_id, @finance_id, @bu_head_id, @treasury_id)
  AND NOT EXISTS (
    SELECT 1
    FROM user_buildings ub
    WHERE ub.user_id = u.id
      AND ub.building_id = a.building_id
  );

-- ---------------------------------------------------------------------
-- Current-year payroll cutoffs.
-- These exact CCS cutoffs are replaced when this file is rerun.
-- ---------------------------------------------------------------------
SET @cutoff_1_start := STR_TO_DATE(CONCAT(@payroll_year, '-01-01'), '%Y-%m-%d');
SET @cutoff_1_end   := STR_TO_DATE(CONCAT(@payroll_year, '-01-15'), '%Y-%m-%d');
SET @cutoff_2_start := STR_TO_DATE(CONCAT(@payroll_year, '-01-16'), '%Y-%m-%d');
SET @cutoff_2_end   := STR_TO_DATE(CONCAT(@payroll_year, '-01-31'), '%Y-%m-%d');
SET @cutoff_3_start := STR_TO_DATE(CONCAT(@payroll_year, '-02-01'), '%Y-%m-%d');
SET @cutoff_3_end   := STR_TO_DATE(CONCAT(@payroll_year, '-02-14'), '%Y-%m-%d');
SET @cutoff_4_start := STR_TO_DATE(CONCAT(@payroll_year, '-02-15'), '%Y-%m-%d');
SET @cutoff_4_end   := STR_TO_DATE(CONCAT(@payroll_year, '-02-28'), '%Y-%m-%d');
SET @cutoff_5_start := STR_TO_DATE(CONCAT(@payroll_year, '-03-01'), '%Y-%m-%d');
SET @cutoff_5_end   := STR_TO_DATE(CONCAT(@payroll_year, '-03-15'), '%Y-%m-%d');
SET @cutoff_6_start := STR_TO_DATE(CONCAT(@payroll_year, '-04-01'), '%Y-%m-%d');
SET @cutoff_6_end   := STR_TO_DATE(CONCAT(@payroll_year, '-04-15'), '%Y-%m-%d');

DELETE FROM payroll_runs
WHERE agency_id = @agency_id
  AND (
    (cutoff_start = @cutoff_1_start AND cutoff_end = @cutoff_1_end)
    OR (cutoff_start = @cutoff_2_start AND cutoff_end = @cutoff_2_end)
    OR (cutoff_start = @cutoff_3_start AND cutoff_end = @cutoff_3_end)
    OR (cutoff_start = @cutoff_4_start AND cutoff_end = @cutoff_4_end)
    OR (cutoff_start = @cutoff_5_start AND cutoff_end = @cutoff_5_end)
    OR (cutoff_start = @cutoff_6_start AND cutoff_end = @cutoff_6_end)
  );

INSERT INTO payroll_runs (
  agency_id,
  cutoff_start,
  cutoff_end,
  status,
  locked_at,
  locked_by,
  created_by,
  deactivated_at,
  created_at,
  updated_at
)
VALUES (
  @agency_id,
  @cutoff_1_start,
  @cutoff_1_end,
  'treasury_released',
  CONCAT(@payroll_year, '-01-20 15:00:00'),
  @treasury_id,
  @admin_id,
  NULL,
  CONCAT(@payroll_year, '-01-16 09:00:00'),
  CONCAT(@payroll_year, '-01-20 15:00:00')
);
SET @run_1 := LAST_INSERT_ID();

INSERT INTO payroll_runs (
  agency_id,
  cutoff_start,
  cutoff_end,
  status,
  locked_at,
  locked_by,
  created_by,
  deactivated_at,
  created_at,
  updated_at
)
VALUES (
  @agency_id,
  @cutoff_2_start,
  @cutoff_2_end,
  'bu_head_approved',
  NULL,
  NULL,
  @admin_id,
  NULL,
  CONCAT(@payroll_year, '-02-01 09:00:00'),
  CONCAT(@payroll_year, '-02-04 14:30:00')
);
SET @run_2 := LAST_INSERT_ID();

INSERT INTO payroll_runs (
  agency_id,
  cutoff_start,
  cutoff_end,
  status,
  locked_at,
  locked_by,
  created_by,
  deactivated_at,
  created_at,
  updated_at
)
VALUES (
  @agency_id,
  @cutoff_3_start,
  @cutoff_3_end,
  'finance_approved',
  NULL,
  NULL,
  @admin_id,
  NULL,
  CONCAT(@payroll_year, '-02-15 09:00:00'),
  CONCAT(@payroll_year, '-02-18 11:30:00')
);
SET @run_3 := LAST_INSERT_ID();

INSERT INTO payroll_runs (
  agency_id,
  cutoff_start,
  cutoff_end,
  status,
  locked_at,
  locked_by,
  created_by,
  deactivated_at,
  created_at,
  updated_at
)
VALUES (
  @agency_id,
  @cutoff_4_start,
  @cutoff_4_end,
  'operator_approved',
  NULL,
  NULL,
  @admin_id,
  NULL,
  CONCAT(@payroll_year, '-03-01 09:00:00'),
  CONCAT(@payroll_year, '-03-03 10:45:00')
);
SET @run_4 := LAST_INSERT_ID();

INSERT INTO payroll_runs (
  agency_id,
  cutoff_start,
  cutoff_end,
  status,
  locked_at,
  locked_by,
  created_by,
  deactivated_at,
  created_at,
  updated_at
)
VALUES (
  @agency_id,
  @cutoff_5_start,
  @cutoff_5_end,
  'agency_submitted',
  NULL,
  NULL,
  @admin_id,
  NULL,
  CONCAT(@payroll_year, '-03-16 09:00:00'),
  CONCAT(@payroll_year, '-03-17 10:00:00')
);
SET @run_5 := LAST_INSERT_ID();

INSERT INTO payroll_runs (
  agency_id,
  cutoff_start,
  cutoff_end,
  status,
  locked_at,
  locked_by,
  created_by,
  deactivated_at,
  created_at,
  updated_at
)
VALUES (
  @agency_id,
  @cutoff_6_start,
  @cutoff_6_end,
  'draft',
  NULL,
  NULL,
  @admin_id,
  NULL,
  CONCAT(@payroll_year, '-04-16 09:00:00'),
  CONCAT(@payroll_year, '-04-16 09:00:00')
);
SET @run_6 := LAST_INSERT_ID();

INSERT INTO payroll_approvals (
  payroll_run_id,
  submitted_by,
  submitted_at,
  operator_approved_by,
  operator_approved_at,
  agency_received_by,
  agency_received_at,
  finance_ack_by,
  finance_ack_at,
  finalized_by,
  finalized_at,
  bu_head_received_by,
  bu_head_received_at
)
VALUES
(
  @run_1,
  @agency_user_id,
  CONCAT(@payroll_year, '-01-16 10:00:00'),
  @operator_id,
  CONCAT(@payroll_year, '-01-17 10:00:00'),
  @agency_user_id,
  CONCAT(@payroll_year, '-01-17 16:30:00'),
  @finance_id,
  CONCAT(@payroll_year, '-01-18 11:00:00'),
  @treasury_id,
  CONCAT(@payroll_year, '-01-20 15:00:00'),
  @bu_head_id,
  CONCAT(@payroll_year, '-01-19 13:30:00')
),
(
  @run_2,
  @agency_user_id,
  CONCAT(@payroll_year, '-02-01 10:00:00'),
  @operator_id,
  CONCAT(@payroll_year, '-02-02 10:00:00'),
  NULL,
  NULL,
  @finance_id,
  CONCAT(@payroll_year, '-02-03 11:00:00'),
  NULL,
  NULL,
  @bu_head_id,
  CONCAT(@payroll_year, '-02-04 14:30:00')
),
(
  @run_3,
  @agency_user_id,
  CONCAT(@payroll_year, '-02-15 10:00:00'),
  @operator_id,
  CONCAT(@payroll_year, '-02-16 10:00:00'),
  NULL,
  NULL,
  @finance_id,
  CONCAT(@payroll_year, '-02-18 11:30:00'),
  NULL,
  NULL,
  NULL,
  NULL
),
(
  @run_4,
  @agency_user_id,
  CONCAT(@payroll_year, '-03-01 10:00:00'),
  @operator_id,
  CONCAT(@payroll_year, '-03-03 10:45:00'),
  NULL,
  NULL,
  NULL,
  NULL,
  NULL,
  NULL,
  NULL,
  NULL
),
(
  @run_5,
  @agency_user_id,
  CONCAT(@payroll_year, '-03-17 10:00:00'),
  NULL,
  NULL,
  NULL,
  NULL,
  NULL,
  NULL,
  NULL,
  NULL,
  NULL,
  NULL
),
(
  @run_6,
  NULL,
  NULL,
  NULL,
  NULL,
  NULL,
  NULL,
  NULL,
  NULL,
  NULL,
  NULL,
  NULL,
  NULL
);

DROP TEMPORARY TABLE IF EXISTS payroll_periods_real;
CREATE TEMPORARY TABLE payroll_periods_real (
  run_id int(11) NOT NULL,
  amount_factor decimal(10,4) NOT NULL,
  item_created_at datetime NOT NULL
);

INSERT INTO payroll_periods_real (run_id, amount_factor, item_created_at) VALUES
(@run_1, 1.0000, CONCAT(@payroll_year, '-01-16 09:05:00')),
(@run_2, 0.9600, CONCAT(@payroll_year, '-02-01 09:05:00')),
(@run_3, 1.0200, CONCAT(@payroll_year, '-02-15 09:05:00')),
(@run_4, 0.9800, CONCAT(@payroll_year, '-03-01 09:05:00')),
(@run_5, 1.0500, CONCAT(@payroll_year, '-03-16 09:05:00')),
(@run_6, 0.9400, CONCAT(@payroll_year, '-04-16 09:05:00'));

DROP TEMPORARY TABLE IF EXISTS payroll_employee_metrics_real;
CREATE TEMPORARY TABLE payroll_employee_metrics_real (
  employee_id int(11) NOT NULL,
  days_present int(11) NOT NULL,
  late_minutes int(11) NOT NULL,
  ut_minutes int(11) NOT NULL,
  ot_minutes int(11) NOT NULL,
  nd_minutes int(11) NOT NULL,
  regular_holiday_hours decimal(10,2) NOT NULL,
  regular_holiday_ot_hours decimal(10,2) NOT NULL,
  special_holiday_hours decimal(10,2) NOT NULL,
  special_holiday_ot_hours decimal(10,2) NOT NULL,
  sunday_hours decimal(10,2) NOT NULL,
  sunday_ot_hours decimal(10,2) NOT NULL,
  adjustments decimal(12,2) NOT NULL
);

INSERT INTO payroll_employee_metrics_real VALUES
(@employee_1, 12, 15,  0, 120,  60, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00,  -50.00),
(@employee_2, 11, 20, 15, 180, 120, 0.00, 0.00, 0.00, 0.00, 8.00, 1.00, -120.00),
(@employee_3, 12,  0,  0, 240, 180, 8.00, 2.00, 0.00, 0.00, 0.00, 0.00,  150.00),
(@employee_4, 10, 30, 20,  60,   0, 0.00, 0.00, 8.00, 1.50, 0.00, 0.00,  -85.00);

INSERT INTO payroll_items (
  payroll_run_id,
  employee_id,
  days_present,
  hours_worked,
  late_minutes,
  ut_minutes,
  ot_minutes,
  nd_minutes,
  regular_pay,
  regular_ot_pay,
  regular_holiday_pay,
  regular_holiday_ot_pay,
  special_holiday_pay,
  special_holiday_ot_pay,
  sunday_pay,
  sunday_ot_pay,
  night_diff_pay,
  subtotal_pay,
  admin_fee,
  total_amount,
  base_pay,
  holiday_pay,
  ot_pay,
  nd_pay,
  adjustments,
  gross_pay,
  created_at
)
SELECT
  p.run_id,
  p.employee_id,
  p.days_present,
  p.hours_worked,
  p.late_minutes,
  p.ut_minutes,
  p.ot_minutes,
  p.nd_minutes,
  p.regular_pay,
  p.regular_ot_pay,
  p.regular_holiday_pay,
  p.regular_holiday_ot_pay,
  p.special_holiday_pay,
  p.special_holiday_ot_pay,
  p.sunday_pay,
  p.sunday_ot_pay,
  p.night_diff_pay,
  p.subtotal_pay,
  ROUND(p.subtotal_pay * @agency_rate, 2) AS admin_fee,
  ROUND(p.subtotal_pay + (p.subtotal_pay * @agency_rate), 2) AS total_amount,
  ROUND(p.regular_pay + p.sunday_pay, 2) AS base_pay,
  ROUND(p.regular_holiday_pay + p.special_holiday_pay, 2) AS holiday_pay,
  ROUND(p.regular_ot_pay + p.regular_holiday_ot_pay + p.special_holiday_ot_pay + p.sunday_ot_pay, 2) AS ot_pay,
  p.night_diff_pay AS nd_pay,
  p.adjustments,
  ROUND(p.subtotal_pay + (p.subtotal_pay * @agency_rate) + p.adjustments, 2) AS gross_pay,
  p.item_created_at
FROM (
  SELECT
    x.*,
    ROUND(
      x.regular_pay
      + x.regular_ot_pay
      + x.regular_holiday_pay
      + x.regular_holiday_ot_pay
      + x.special_holiday_pay
      + x.special_holiday_ot_pay
      + x.sunday_pay
      + x.sunday_ot_pay
      + x.night_diff_pay,
      2
    ) AS subtotal_pay
  FROM (
    SELECT
      periods.run_id,
      e.id AS employee_id,
      metrics.days_present,
      ROUND((metrics.days_present * 8.00) + (metrics.ot_minutes / 60.00), 2) AS hours_worked,
      metrics.late_minutes,
      metrics.ut_minutes,
      metrics.ot_minutes,
      metrics.nd_minutes,
      ROUND(e.daily_rate * metrics.days_present * periods.amount_factor, 2) AS regular_pay,
      ROUND(e.hourly_rate * (metrics.ot_minutes / 60.00) * 1.2500 * periods.amount_factor, 2) AS regular_ot_pay,
      ROUND(e.hourly_rate * metrics.regular_holiday_hours * 2.0000 * periods.amount_factor, 2) AS regular_holiday_pay,
      ROUND(e.hourly_rate * metrics.regular_holiday_ot_hours * 2.6000 * periods.amount_factor, 2) AS regular_holiday_ot_pay,
      ROUND(e.hourly_rate * metrics.special_holiday_hours * 1.3000 * periods.amount_factor, 2) AS special_holiday_pay,
      ROUND(e.hourly_rate * metrics.special_holiday_ot_hours * 1.6900 * periods.amount_factor, 2) AS special_holiday_ot_pay,
      ROUND(e.hourly_rate * metrics.sunday_hours * 1.3000 * periods.amount_factor, 2) AS sunday_pay,
      ROUND(e.hourly_rate * metrics.sunday_ot_hours * 1.6900 * periods.amount_factor, 2) AS sunday_ot_pay,
      ROUND(e.hourly_rate * (metrics.nd_minutes / 60.00) * 0.1000 * periods.amount_factor, 2) AS night_diff_pay,
      metrics.adjustments,
      periods.item_created_at
    FROM payroll_periods_real periods
    CROSS JOIN payroll_employee_metrics_real metrics
    JOIN employees e ON e.id = metrics.employee_id
    WHERE e.agency_id = @agency_id
  ) x
) p;

DROP TEMPORARY TABLE IF EXISTS payroll_employee_metrics_real;
DROP TEMPORARY TABLE IF EXISTS payroll_periods_real;

COMMIT;
