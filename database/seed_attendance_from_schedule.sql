-- =========================================
-- ATTENDANCE LOG SEED FROM EMPLOYEE SCHEDULES
-- =========================================
-- Creates biometric punches from employee_schedules.
-- Each schedule point becomes a punch:
--   - first_duty_in
--   - first_duty_out
--   - second_duty_in
--   - second_duty_out
--   - overtime_in
--   - overtime_out
--
-- Overnight punches are written on the next calendar day when needed,
-- but they still belong to the original schedule work_date.
-- This seed is intentionally limited to April 2026 only.
--
-- Re-runnable: matching generated punches are refreshed with
-- "Seeded from employee schedule".

START TRANSACTION;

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
  'valid',
  'Seeded from employee schedule',
  NOW()
FROM (
  SELECT
    schedule_rows.biometrics_uid,
    TIMESTAMP(schedule_rows.work_date, schedule_rows.first_duty_in) AS log_time,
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
    WHERE COALESCE(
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
      AND es.work_date BETWEEN '2026-04-01' AND '2026-04-30'
  ) AS schedule_rows
  WHERE schedule_rows.first_duty_in IS NOT NULL

  UNION ALL

  SELECT
    schedule_rows.biometrics_uid,
    CASE
      WHEN schedule_rows.first_duty_out <= schedule_rows.first_duty_in
        THEN TIMESTAMP(DATE_ADD(schedule_rows.work_date, INTERVAL 1 DAY), schedule_rows.first_duty_out)
      ELSE TIMESTAMP(schedule_rows.work_date, schedule_rows.first_duty_out)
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
    WHERE COALESCE(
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
      AND es.work_date BETWEEN '2026-04-01' AND '2026-04-30'
  ) AS schedule_rows
  WHERE schedule_rows.first_duty_in IS NOT NULL
    AND schedule_rows.first_duty_out IS NOT NULL

  UNION ALL

  SELECT
    schedule_rows.biometrics_uid,
    CASE
      WHEN schedule_rows.first_duty_in IS NOT NULL
       AND schedule_rows.second_duty_in <= schedule_rows.first_duty_in
        THEN TIMESTAMP(DATE_ADD(schedule_rows.work_date, INTERVAL 1 DAY), schedule_rows.second_duty_in)
      ELSE TIMESTAMP(schedule_rows.work_date, schedule_rows.second_duty_in)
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
      es.second_duty_in,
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
    WHERE COALESCE(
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
      AND es.work_date BETWEEN '2026-04-01' AND '2026-04-30'
  ) AS schedule_rows
  WHERE schedule_rows.second_duty_in IS NOT NULL

  UNION ALL

  SELECT
    schedule_rows.biometrics_uid,
    CASE
      WHEN schedule_rows.second_duty_out <= COALESCE(schedule_rows.second_duty_in, schedule_rows.first_duty_in)
        THEN TIMESTAMP(DATE_ADD(schedule_rows.work_date, INTERVAL 1 DAY), schedule_rows.second_duty_out)
      ELSE TIMESTAMP(schedule_rows.work_date, schedule_rows.second_duty_out)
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
      es.second_duty_in,
      es.second_duty_out,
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
    WHERE COALESCE(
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
      AND es.work_date BETWEEN '2026-04-01' AND '2026-04-30'
  ) AS schedule_rows
  WHERE schedule_rows.second_duty_out IS NOT NULL
    AND COALESCE(schedule_rows.second_duty_in, schedule_rows.first_duty_in) IS NOT NULL

  UNION ALL

  SELECT
    schedule_rows.biometrics_uid,
    CASE
      WHEN schedule_rows.overtime_in <= COALESCE(schedule_rows.second_duty_in, schedule_rows.first_duty_in)
        THEN TIMESTAMP(DATE_ADD(schedule_rows.work_date, INTERVAL 1 DAY), schedule_rows.overtime_in)
      ELSE TIMESTAMP(schedule_rows.work_date, schedule_rows.overtime_in)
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
      es.second_duty_in,
      es.overtime_in,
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
    WHERE COALESCE(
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
      AND es.work_date BETWEEN '2026-04-01' AND '2026-04-30'
  ) AS schedule_rows
  WHERE schedule_rows.overtime_in IS NOT NULL
    AND COALESCE(schedule_rows.second_duty_in, schedule_rows.first_duty_in) IS NOT NULL

  UNION ALL

  SELECT
    schedule_rows.biometrics_uid,
    CASE
      WHEN schedule_rows.overtime_out <= COALESCE(schedule_rows.overtime_in, schedule_rows.second_duty_in, schedule_rows.first_duty_in)
        THEN TIMESTAMP(DATE_ADD(schedule_rows.work_date, INTERVAL 1 DAY), schedule_rows.overtime_out)
      ELSE TIMESTAMP(schedule_rows.work_date, schedule_rows.overtime_out)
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
      es.second_duty_in,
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
    WHERE COALESCE(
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
      AND es.work_date BETWEEN '2026-04-01' AND '2026-04-30'
  ) AS schedule_rows
  WHERE schedule_rows.overtime_out IS NOT NULL
    AND COALESCE(schedule_rows.overtime_in, schedule_rows.second_duty_in, schedule_rows.first_duty_in) IS NOT NULL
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

-- Lance Cabe (EMP-001) needs April attendance too.
-- The current dump keeps his approved May schedules, but the April period was
-- already approved with these same regular duty hours plus approved OT on
-- Apr 02, Apr 09, Apr 15, Apr 20, and Apr 29. The approved day-off swap also
-- moved the rest day from Apr 30 to Apr 28, so Apr 30 is seeded as a duty day.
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
  '1',
  lance_punches.log_time,
  '192.168.100.65',
  1,
  4,
  4,
  57,
  'valid',
  'Seeded from approved April schedule',
  NOW()
FROM (
  SELECT '2026-04-01 08:00:00' AS log_time
  UNION ALL SELECT '2026-04-01 12:00:00'
  UNION ALL SELECT '2026-04-01 13:00:00'
  UNION ALL SELECT '2026-04-01 17:00:00'
  UNION ALL SELECT '2026-04-02 08:00:00'
  UNION ALL SELECT '2026-04-02 12:00:00'
  UNION ALL SELECT '2026-04-02 13:00:00'
  UNION ALL SELECT '2026-04-02 17:00:00'
  UNION ALL SELECT '2026-04-02 19:00:00'
  UNION ALL SELECT '2026-04-03 08:00:00'
  UNION ALL SELECT '2026-04-03 12:00:00'
  UNION ALL SELECT '2026-04-03 13:00:00'
  UNION ALL SELECT '2026-04-03 17:00:00'
  UNION ALL SELECT '2026-04-04 08:00:00'
  UNION ALL SELECT '2026-04-04 12:00:00'
  UNION ALL SELECT '2026-04-04 13:00:00'
  UNION ALL SELECT '2026-04-04 17:00:00'
  UNION ALL SELECT '2026-04-05 08:00:00'
  UNION ALL SELECT '2026-04-05 12:00:00'
  UNION ALL SELECT '2026-04-05 13:00:00'
  UNION ALL SELECT '2026-04-05 17:00:00'
  UNION ALL SELECT '2026-04-07 08:00:00'
  UNION ALL SELECT '2026-04-07 12:00:00'
  UNION ALL SELECT '2026-04-07 13:00:00'
  UNION ALL SELECT '2026-04-07 17:00:00'
  UNION ALL SELECT '2026-04-08 08:00:00'
  UNION ALL SELECT '2026-04-08 12:00:00'
  UNION ALL SELECT '2026-04-08 13:00:00'
  UNION ALL SELECT '2026-04-08 17:00:00'
  UNION ALL SELECT '2026-04-09 08:00:00'
  UNION ALL SELECT '2026-04-09 12:00:00'
  UNION ALL SELECT '2026-04-09 13:00:00'
  UNION ALL SELECT '2026-04-09 17:00:00'
  UNION ALL SELECT '2026-04-09 19:00:00'
  UNION ALL SELECT '2026-04-10 08:00:00'
  UNION ALL SELECT '2026-04-10 12:00:00'
  UNION ALL SELECT '2026-04-10 13:00:00'
  UNION ALL SELECT '2026-04-10 17:00:00'
  UNION ALL SELECT '2026-04-11 08:00:00'
  UNION ALL SELECT '2026-04-11 12:00:00'
  UNION ALL SELECT '2026-04-11 13:00:00'
  UNION ALL SELECT '2026-04-11 17:00:00'
  UNION ALL SELECT '2026-04-13 08:00:00'
  UNION ALL SELECT '2026-04-13 12:00:00'
  UNION ALL SELECT '2026-04-13 13:00:00'
  UNION ALL SELECT '2026-04-13 17:00:00'
  UNION ALL SELECT '2026-04-14 08:00:00'
  UNION ALL SELECT '2026-04-14 12:00:00'
  UNION ALL SELECT '2026-04-14 13:00:00'
  UNION ALL SELECT '2026-04-14 17:00:00'
  UNION ALL SELECT '2026-04-15 08:00:00'
  UNION ALL SELECT '2026-04-15 12:00:00'
  UNION ALL SELECT '2026-04-15 13:00:00'
  UNION ALL SELECT '2026-04-15 17:00:00'
  UNION ALL SELECT '2026-04-15 19:00:00'
  UNION ALL SELECT '2026-04-16 08:00:00'
  UNION ALL SELECT '2026-04-16 12:00:00'
  UNION ALL SELECT '2026-04-16 13:00:00'
  UNION ALL SELECT '2026-04-16 17:00:00'
  UNION ALL SELECT '2026-04-17 08:00:00'
  UNION ALL SELECT '2026-04-17 12:00:00'
  UNION ALL SELECT '2026-04-17 13:00:00'
  UNION ALL SELECT '2026-04-17 17:00:00'
  UNION ALL SELECT '2026-04-19 08:00:00'
  UNION ALL SELECT '2026-04-19 12:00:00'
  UNION ALL SELECT '2026-04-19 13:00:00'
  UNION ALL SELECT '2026-04-19 17:00:00'
  UNION ALL SELECT '2026-04-20 08:00:00'
  UNION ALL SELECT '2026-04-20 12:00:00'
  UNION ALL SELECT '2026-04-20 13:00:00'
  UNION ALL SELECT '2026-04-20 17:00:00'
  UNION ALL SELECT '2026-04-20 19:00:00'
  UNION ALL SELECT '2026-04-21 08:00:00'
  UNION ALL SELECT '2026-04-21 12:00:00'
  UNION ALL SELECT '2026-04-21 13:00:00'
  UNION ALL SELECT '2026-04-21 17:00:00'
  UNION ALL SELECT '2026-04-22 08:00:00'
  UNION ALL SELECT '2026-04-22 12:00:00'
  UNION ALL SELECT '2026-04-22 13:00:00'
  UNION ALL SELECT '2026-04-22 17:00:00'
  UNION ALL SELECT '2026-04-23 08:00:00'
  UNION ALL SELECT '2026-04-23 12:00:00'
  UNION ALL SELECT '2026-04-23 13:00:00'
  UNION ALL SELECT '2026-04-23 17:00:00'
  UNION ALL SELECT '2026-04-25 08:00:00'
  UNION ALL SELECT '2026-04-25 12:00:00'
  UNION ALL SELECT '2026-04-25 13:00:00'
  UNION ALL SELECT '2026-04-25 17:00:00'
  UNION ALL SELECT '2026-04-26 08:00:00'
  UNION ALL SELECT '2026-04-26 12:00:00'
  UNION ALL SELECT '2026-04-26 13:00:00'
  UNION ALL SELECT '2026-04-26 17:00:00'
  UNION ALL SELECT '2026-04-27 08:00:00'
  UNION ALL SELECT '2026-04-27 12:00:00'
  UNION ALL SELECT '2026-04-27 13:00:00'
  UNION ALL SELECT '2026-04-27 17:00:00'
  UNION ALL SELECT '2026-04-29 08:00:00'
  UNION ALL SELECT '2026-04-29 12:00:00'
  UNION ALL SELECT '2026-04-29 13:00:00'
  UNION ALL SELECT '2026-04-29 17:00:00'
  UNION ALL SELECT '2026-04-29 19:00:00'
  UNION ALL SELECT '2026-04-30 08:00:00'
  UNION ALL SELECT '2026-04-30 12:00:00'
  UNION ALL SELECT '2026-04-30 13:00:00'
  UNION ALL SELECT '2026-04-30 17:00:00'
) AS lance_punches
ON DUPLICATE KEY UPDATE
  device_ip = VALUES(device_ip),
  device_id = VALUES(device_id),
  device_building_id = VALUES(device_building_id),
  scheduled_building_id = VALUES(scheduled_building_id),
  employee_id = VALUES(employee_id),
  validation_status = VALUES(validation_status),
  validation_reason = VALUES(validation_reason);

COMMIT;
