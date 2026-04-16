-- ANALYTICS PAYROLL DATA
-- Adds payroll vouchers for existing non-CCS agencies so analytics reports
-- show monthly totals, agency ranking, job-title ranking, workflow stages,
-- and top contributors across multiple agencies.
--
-- Existing IDs used:
-- GLOCKE: agency_id 2, employees 65, 66, 67
-- GRANDIOSE: agency_id 8, employees 68, 69, 70
-- ALL AROUND: agency_id 9, employees 71, 72, 73

START TRANSACTION;

SET @payroll_year := YEAR(CURDATE());

SET @admin_id := 1;
SET @operator_id := 2;
SET @finance_id := 4;
SET @bu_head_id := 13;
SET @treasury_id := 14;

SET @glocke_agency_user_id := 8;
SET @grandiose_agency_user_id := 16;
SET @all_around_agency_user_id := NULL;

-- Make the seeded agencies visible to workflow roles that are scoped by building.
INSERT INTO user_buildings (
  user_id,
  building_id,
  created_at
)
SELECT
  DISTINCT
  u.id,
  a.building_id,
  NOW()
FROM users u
CROSS JOIN agencies a
WHERE u.id IN (@operator_id, @finance_id, @bu_head_id, @treasury_id)
  AND a.id IN (2, 8, 9)
  AND NOT EXISTS (
    SELECT 1
    FROM user_buildings ub
    WHERE ub.user_id = u.id
      AND ub.building_id = a.building_id
  );

-- Cutoffs are intentionally different from CCS to fill more analytics months.
SET @g1_start := STR_TO_DATE(CONCAT(@payroll_year, '-05-01'), '%Y-%m-%d');
SET @g1_end   := STR_TO_DATE(CONCAT(@payroll_year, '-05-15'), '%Y-%m-%d');
SET @g2_start := STR_TO_DATE(CONCAT(@payroll_year, '-05-16'), '%Y-%m-%d');
SET @g2_end   := STR_TO_DATE(CONCAT(@payroll_year, '-05-31'), '%Y-%m-%d');

SET @r1_start := STR_TO_DATE(CONCAT(@payroll_year, '-06-01'), '%Y-%m-%d');
SET @r1_end   := STR_TO_DATE(CONCAT(@payroll_year, '-06-15'), '%Y-%m-%d');
SET @r2_start := STR_TO_DATE(CONCAT(@payroll_year, '-06-16'), '%Y-%m-%d');
SET @r2_end   := STR_TO_DATE(CONCAT(@payroll_year, '-06-30'), '%Y-%m-%d');

SET @a1_start := STR_TO_DATE(CONCAT(@payroll_year, '-07-01'), '%Y-%m-%d');
SET @a1_end   := STR_TO_DATE(CONCAT(@payroll_year, '-07-15'), '%Y-%m-%d');
SET @a2_start := STR_TO_DATE(CONCAT(@payroll_year, '-07-16'), '%Y-%m-%d');
SET @a2_end   := STR_TO_DATE(CONCAT(@payroll_year, '-07-31'), '%Y-%m-%d');

-- Replace only these analytics-focused payroll cutoffs when rerun.
DELETE FROM payroll_runs
WHERE (
    agency_id = 2
    AND (
      (cutoff_start = @g1_start AND cutoff_end = @g1_end)
      OR (cutoff_start = @g2_start AND cutoff_end = @g2_end)
    )
  )
  OR (
    agency_id = 8
    AND (
      (cutoff_start = @r1_start AND cutoff_end = @r1_end)
      OR (cutoff_start = @r2_start AND cutoff_end = @r2_end)
    )
  )
  OR (
    agency_id = 9
    AND (
      (cutoff_start = @a1_start AND cutoff_end = @a1_end)
      OR (cutoff_start = @a2_start AND cutoff_end = @a2_end)
    )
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
  2,
  @g1_start,
  @g1_end,
  'treasury_released',
  CONCAT(@payroll_year, '-05-20 15:00:00'),
  @treasury_id,
  @admin_id,
  NULL,
  CONCAT(@payroll_year, '-05-16 09:00:00'),
  CONCAT(@payroll_year, '-05-20 15:00:00')
);
SET @run_glocke_1 := LAST_INSERT_ID();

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
  2,
  @g2_start,
  @g2_end,
  'finance_approved',
  NULL,
  NULL,
  @admin_id,
  NULL,
  CONCAT(@payroll_year, '-06-01 09:00:00'),
  CONCAT(@payroll_year, '-06-03 11:00:00')
);
SET @run_glocke_2 := LAST_INSERT_ID();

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
  8,
  @r1_start,
  @r1_end,
  'bu_head_approved',
  NULL,
  NULL,
  @admin_id,
  NULL,
  CONCAT(@payroll_year, '-06-16 09:00:00'),
  CONCAT(@payroll_year, '-06-19 13:30:00')
);
SET @run_grandiose_1 := LAST_INSERT_ID();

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
  8,
  @r2_start,
  @r2_end,
  'operator_approved',
  NULL,
  NULL,
  @admin_id,
  NULL,
  CONCAT(@payroll_year, '-07-01 09:00:00'),
  CONCAT(@payroll_year, '-07-03 10:30:00')
);
SET @run_grandiose_2 := LAST_INSERT_ID();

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
  9,
  @a1_start,
  @a1_end,
  'agency_submitted',
  NULL,
  NULL,
  @admin_id,
  NULL,
  CONCAT(@payroll_year, '-07-16 09:00:00'),
  CONCAT(@payroll_year, '-07-17 10:00:00')
);
SET @run_allaround_1 := LAST_INSERT_ID();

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
  9,
  @a2_start,
  @a2_end,
  'draft',
  NULL,
  NULL,
  @admin_id,
  NULL,
  CONCAT(@payroll_year, '-08-01 09:00:00'),
  CONCAT(@payroll_year, '-08-01 09:00:00')
);
SET @run_allaround_2 := LAST_INSERT_ID();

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
  @run_glocke_1,
  @glocke_agency_user_id,
  CONCAT(@payroll_year, '-05-16 10:00:00'),
  @operator_id,
  CONCAT(@payroll_year, '-05-17 10:00:00'),
  @glocke_agency_user_id,
  CONCAT(@payroll_year, '-05-17 16:00:00'),
  @finance_id,
  CONCAT(@payroll_year, '-05-18 11:00:00'),
  @treasury_id,
  CONCAT(@payroll_year, '-05-20 15:00:00'),
  @bu_head_id,
  CONCAT(@payroll_year, '-05-19 13:30:00')
),
(
  @run_glocke_2,
  @glocke_agency_user_id,
  CONCAT(@payroll_year, '-06-01 10:00:00'),
  @operator_id,
  CONCAT(@payroll_year, '-06-02 10:00:00'),
  NULL,
  NULL,
  @finance_id,
  CONCAT(@payroll_year, '-06-03 11:00:00'),
  NULL,
  NULL,
  NULL,
  NULL
),
(
  @run_grandiose_1,
  @grandiose_agency_user_id,
  CONCAT(@payroll_year, '-06-16 10:00:00'),
  @operator_id,
  CONCAT(@payroll_year, '-06-17 10:00:00'),
  NULL,
  NULL,
  @finance_id,
  CONCAT(@payroll_year, '-06-18 11:00:00'),
  NULL,
  NULL,
  @bu_head_id,
  CONCAT(@payroll_year, '-06-19 13:30:00')
),
(
  @run_grandiose_2,
  @grandiose_agency_user_id,
  CONCAT(@payroll_year, '-07-01 10:00:00'),
  @operator_id,
  CONCAT(@payroll_year, '-07-03 10:30:00'),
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
  @run_allaround_1,
  @all_around_agency_user_id,
  CONCAT(@payroll_year, '-07-17 10:00:00'),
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
  @run_allaround_2,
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

DROP TEMPORARY TABLE IF EXISTS analytics_payroll_periods;
CREATE TEMPORARY TABLE analytics_payroll_periods (
  run_id int(11) NOT NULL,
  agency_id int(11) NOT NULL,
  amount_factor decimal(10,4) NOT NULL,
  item_created_at datetime NOT NULL
);

INSERT INTO analytics_payroll_periods (run_id, agency_id, amount_factor, item_created_at) VALUES
(@run_glocke_1, 2, 1.0700, CONCAT(@payroll_year, '-05-16 09:05:00')),
(@run_glocke_2, 2, 0.9900, CONCAT(@payroll_year, '-06-01 09:05:00')),
(@run_grandiose_1, 8, 1.1200, CONCAT(@payroll_year, '-06-16 09:05:00')),
(@run_grandiose_2, 8, 1.0300, CONCAT(@payroll_year, '-07-01 09:05:00')),
(@run_allaround_1, 9, 0.9500, CONCAT(@payroll_year, '-07-16 09:05:00')),
(@run_allaround_2, 9, 1.0100, CONCAT(@payroll_year, '-08-01 09:05:00'));

DROP TEMPORARY TABLE IF EXISTS analytics_employee_metrics;
CREATE TEMPORARY TABLE analytics_employee_metrics (
  employee_id int(11) NOT NULL,
  agency_id int(11) NOT NULL,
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

INSERT INTO analytics_employee_metrics VALUES
(65, 2, 12,  5,  0, 180,  90, 4.00, 1.00, 0.00, 0.00, 0.00, 0.00,   75.00),
(66, 2, 11, 10, 15,  90,  30, 0.00, 0.00, 8.00, 1.00, 0.00, 0.00,  -60.00),
(67, 2, 12,  0,  0, 240, 120, 0.00, 0.00, 0.00, 0.00, 8.00, 1.50,  125.00),
(68, 8, 12,  0,  0, 150,  60, 8.00, 1.00, 0.00, 0.00, 0.00, 0.00,  100.00),
(69, 8, 11, 20, 10, 120,  45, 0.00, 0.00, 8.00, 0.50, 0.00, 0.00,  -80.00),
(70, 8, 12, 10,  0, 210, 150, 0.00, 0.00, 0.00, 0.00, 8.00, 2.00,  150.00),
(71, 9, 10, 30, 20,  60,  30, 0.00, 0.00, 8.00, 1.00, 0.00, 0.00, -100.00),
(72, 9, 11, 15,  0, 180,  90, 4.00, 1.00, 0.00, 0.00, 0.00, 0.00,   50.00),
(73, 9, 12,  0,  0, 240, 120, 0.00, 0.00, 0.00, 0.00, 8.00, 1.00,  125.00);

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
  ROUND(p.subtotal_pay * a.agency_rate, 2) AS admin_fee,
  ROUND(p.subtotal_pay + (p.subtotal_pay * a.agency_rate), 2) AS total_amount,
  ROUND(p.regular_pay + p.sunday_pay, 2) AS base_pay,
  ROUND(p.regular_holiday_pay + p.special_holiday_pay, 2) AS holiday_pay,
  ROUND(p.regular_ot_pay + p.regular_holiday_ot_pay + p.special_holiday_ot_pay + p.sunday_ot_pay, 2) AS ot_pay,
  p.night_diff_pay AS nd_pay,
  p.adjustments,
  ROUND(p.subtotal_pay + (p.subtotal_pay * a.agency_rate) + p.adjustments, 2) AS gross_pay,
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
      periods.agency_id,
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
    FROM analytics_payroll_periods periods
    JOIN analytics_employee_metrics metrics ON metrics.agency_id = periods.agency_id
    JOIN employees e ON e.id = metrics.employee_id
      AND e.agency_id = periods.agency_id
  ) x
) p
JOIN agencies a ON a.id = p.agency_id;

DROP TEMPORARY TABLE IF EXISTS analytics_employee_metrics;
DROP TEMPORARY TABLE IF EXISTS analytics_payroll_periods;

COMMIT;
