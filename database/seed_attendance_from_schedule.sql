-- =========================================
-- RECENT ATTENDANCE LOG SEED FROM SCHEDULES
-- =========================================
-- Creates Recent Logs from employee_schedules only.
--
-- Each non-empty schedule point becomes one biometric punch:
--   - first_duty_in
--   - first_duty_out
--   - second_duty_in
--   - second_duty_out
--   - overtime_in
--   - overtime_out
--
-- Blank schedule rows are treated as day off/rest day rows and do not create
-- punches. Overnight punches are written on the next calendar day when needed.
--
-- Re-runnable: the current schedule date window is refreshed in
-- attendance_logs, then timesheet generation validates the pending logs.

START TRANSACTION;

SET @seed_from = (SELECT MIN(work_date) FROM employee_schedules);
SET @seed_to = (SELECT MAX(work_date) FROM employee_schedules);

DELETE al
FROM attendance_logs al
JOIN (
  SELECT DISTINCT employee_id
  FROM employee_schedules
  WHERE employee_id IS NOT NULL
) seeded_employees
  ON seeded_employees.employee_id = al.employee_id
WHERE @seed_from IS NOT NULL
  AND @seed_to IS NOT NULL
  AND al.log_time >= TIMESTAMP(@seed_from, '00:00:00')
  AND al.log_time < TIMESTAMP(DATE_ADD(@seed_to, INTERVAL 2 DAY), '00:00:00');

INSERT INTO attendance_logs (
  biometrics_uid,
  log_time,
  device_ip,
  device_id,
  device_building_id,
  scheduled_building_id,
  employee_id,
  validation_status,
  validation_reason,
  created_at
)
SELECT
  punch_rows.biometrics_uid,
  punch_rows.log_time,
  COALESCE(punch_rows.device_ip, CONCAT('seed-building-', COALESCE(punch_rows.scheduled_building_id, 0))),
  punch_rows.device_id,
  punch_rows.device_building_id,
  punch_rows.scheduled_building_id,
  punch_rows.employee_id,
  'pending',
  NULL,
  NOW()
FROM (
  SELECT
    schedule_rows.biometrics_uid,
    CASE punch_points.punch_name
      WHEN 'first_duty_in' THEN
        TIMESTAMP(schedule_rows.work_date, schedule_rows.first_duty_in)

      WHEN 'first_duty_out' THEN
        CASE
          WHEN schedule_rows.first_duty_out <= schedule_rows.first_duty_in
            THEN TIMESTAMP(DATE_ADD(schedule_rows.work_date, INTERVAL 1 DAY), schedule_rows.first_duty_out)
          ELSE TIMESTAMP(schedule_rows.work_date, schedule_rows.first_duty_out)
        END

      WHEN 'second_duty_in' THEN
        CASE
          WHEN schedule_rows.first_duty_in IS NOT NULL
           AND schedule_rows.second_duty_in <= schedule_rows.first_duty_in
            THEN TIMESTAMP(DATE_ADD(schedule_rows.work_date, INTERVAL 1 DAY), schedule_rows.second_duty_in)
          ELSE TIMESTAMP(schedule_rows.work_date, schedule_rows.second_duty_in)
        END

      WHEN 'second_duty_out' THEN
        CASE
          WHEN schedule_rows.second_duty_out <= COALESCE(schedule_rows.second_duty_in, schedule_rows.first_duty_in)
            THEN TIMESTAMP(DATE_ADD(schedule_rows.work_date, INTERVAL 1 DAY), schedule_rows.second_duty_out)
          ELSE TIMESTAMP(schedule_rows.work_date, schedule_rows.second_duty_out)
        END

      WHEN 'overtime_in' THEN
        CASE
          WHEN schedule_rows.overtime_in <= COALESCE(schedule_rows.second_duty_in, schedule_rows.first_duty_in)
            THEN TIMESTAMP(DATE_ADD(schedule_rows.work_date, INTERVAL 1 DAY), schedule_rows.overtime_in)
          ELSE TIMESTAMP(schedule_rows.work_date, schedule_rows.overtime_in)
        END

      WHEN 'overtime_out' THEN
        CASE
          WHEN (
            schedule_rows.first_duty_in IS NOT NULL
            AND (
              schedule_rows.overtime_out <= schedule_rows.first_duty_in
              OR (
                schedule_rows.overtime_in IS NOT NULL
                AND schedule_rows.overtime_in <= schedule_rows.first_duty_in
              )
            )
          )
          OR schedule_rows.overtime_out <= COALESCE(schedule_rows.overtime_in, schedule_rows.second_duty_in, schedule_rows.first_duty_in)
            THEN TIMESTAMP(DATE_ADD(schedule_rows.work_date, INTERVAL 1 DAY), schedule_rows.overtime_out)
          ELSE TIMESTAMP(schedule_rows.work_date, schedule_rows.overtime_out)
        END

      ELSE NULL
    END AS log_time,
    schedule_rows.device_ip,
    schedule_rows.device_id,
    schedule_rows.device_building_id,
    schedule_rows.scheduled_building_id,
    schedule_rows.employee_id
  FROM (
    SELECT
      es.work_date,
      es.first_duty_in,
      es.first_duty_out,
      es.second_duty_in,
      es.second_duty_out,
      es.overtime_in,
      es.overtime_out,
      COALESCE(
        NULLIF((
          SELECT eb_match.biometrics_uid
          FROM employee_biometrics eb_match
          WHERE eb_match.employee_id = e.id
            AND eb_match.is_active = 1
          ORDER BY eb_match.id ASC
          LIMIT 1
        ), ''),
        NULLIF(e.biometrics_uid, '')
      ) AS biometrics_uid,
      d.ip_address AS device_ip,
      d.id AS device_id,
      COALESCE(d.building_id, es.building_id) AS device_building_id,
      es.building_id AS scheduled_building_id,
      e.id AS employee_id
    FROM employee_schedules es
    JOIN employees e
      ON e.id = es.employee_id
     AND e.status = 'active'
    LEFT JOIN biometrics_devices d
      ON d.id = COALESCE(
        (
          SELECT bd_match.id
          FROM biometrics_devices bd_match
          WHERE bd_match.is_active = 1
            AND bd_match.building_id = es.building_id
          ORDER BY bd_match.is_enrollment_device DESC, bd_match.id ASC
          LIMIT 1
        ),
        (
          SELECT bd_any.id
          FROM biometrics_devices bd_any
          WHERE bd_any.is_active = 1
          ORDER BY bd_any.is_enrollment_device DESC, bd_any.id ASC
          LIMIT 1
        )
      )
    WHERE @seed_from IS NOT NULL
      AND @seed_to IS NOT NULL
      AND es.work_date BETWEEN @seed_from AND @seed_to
      AND COALESCE(
        NULLIF((
          SELECT eb_match.biometrics_uid
          FROM employee_biometrics eb_match
          WHERE eb_match.employee_id = e.id
            AND eb_match.is_active = 1
          ORDER BY eb_match.id ASC
          LIMIT 1
        ), ''),
        NULLIF(e.biometrics_uid, '')
      ) IS NOT NULL
  ) AS schedule_rows
  CROSS JOIN (
    SELECT 'first_duty_in' AS punch_name
    UNION ALL SELECT 'first_duty_out'
    UNION ALL SELECT 'second_duty_in'
    UNION ALL SELECT 'second_duty_out'
    UNION ALL SELECT 'overtime_in'
    UNION ALL SELECT 'overtime_out'
  ) AS punch_points
  WHERE
    (punch_points.punch_name = 'first_duty_in'
      AND schedule_rows.first_duty_in IS NOT NULL)
    OR (punch_points.punch_name = 'first_duty_out'
      AND schedule_rows.first_duty_in IS NOT NULL
      AND schedule_rows.first_duty_out IS NOT NULL)
    OR (punch_points.punch_name = 'second_duty_in'
      AND schedule_rows.second_duty_in IS NOT NULL)
    OR (punch_points.punch_name = 'second_duty_out'
      AND schedule_rows.second_duty_out IS NOT NULL
      AND COALESCE(schedule_rows.second_duty_in, schedule_rows.first_duty_in) IS NOT NULL)
    OR (punch_points.punch_name = 'overtime_in'
      AND schedule_rows.overtime_in IS NOT NULL
      AND COALESCE(schedule_rows.second_duty_in, schedule_rows.first_duty_in) IS NOT NULL)
    OR (punch_points.punch_name = 'overtime_out'
      AND schedule_rows.overtime_out IS NOT NULL
      AND COALESCE(schedule_rows.overtime_in, schedule_rows.second_duty_in, schedule_rows.first_duty_in) IS NOT NULL)
) AS punch_rows
WHERE punch_rows.log_time IS NOT NULL
ON DUPLICATE KEY UPDATE
  device_ip = VALUES(device_ip),
  device_id = VALUES(device_id),
  device_building_id = VALUES(device_building_id),
  scheduled_building_id = VALUES(scheduled_building_id),
  employee_id = VALUES(employee_id),
  validation_status = VALUES(validation_status),
  validation_reason = VALUES(validation_reason);

COMMIT;
  