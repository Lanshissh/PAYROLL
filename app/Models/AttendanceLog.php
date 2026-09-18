<?php
namespace App\Models;

use App\Core\Config;

final class AttendanceLog extends BaseModel {
  private static bool $validationColumnsReady = false;

  private static function ensureValidationColumns(): void {
    if (self::$validationColumnsReady) {
      return;
    }

    $pdo = self::pdo();
    $pdo->exec("ALTER TABLE attendance_logs ADD COLUMN IF NOT EXISTS device_building_id int(11) DEFAULT NULL AFTER device_id");
    $pdo->exec("ALTER TABLE attendance_logs ADD COLUMN IF NOT EXISTS scheduled_building_id int(11) DEFAULT NULL AFTER device_building_id");
    $pdo->exec("ALTER TABLE attendance_logs ADD COLUMN IF NOT EXISTS validation_status varchar(40) NOT NULL DEFAULT 'pending' AFTER scheduled_building_id");
    $pdo->exec("ALTER TABLE attendance_logs ADD COLUMN IF NOT EXISTS validation_reason varchar(255) DEFAULT NULL AFTER validation_status");

    self::$validationColumnsReady = true;
  }

  public static function insertMany(array $rows): int {
    $result = self::insertManyDetailed($rows);
    return (int)($result['inserted'] ?? 0);
  }

  public static function insertManyDetailed(array $rows): array {
    if (!$rows) {
      return [
        'inserted' => 0,
        'affected' => [],
      ];
    }

    self::ensureValidationColumns();

    $pdo = self::pdo();
    $deviceBuildingMap = self::deviceBuildingMap($rows);
    $pdo->beginTransaction();
    $st = $pdo->prepare("INSERT IGNORE INTO attendance_logs (biometrics_uid, log_time, device_ip, device_id, device_building_id, employee_id, validation_status, created_at) VALUES (?,?,?,?,?,?,?,NOW())");
    $existingDeviceLog = $pdo->prepare("
      SELECT id
      FROM attendance_logs
      WHERE device_id = ?
        AND biometrics_uid = ?
        AND log_time = ?
      LIMIT 1
    ");
    $count = 0;
    $affected = [];
    foreach ($rows as $r) {
      $deviceId = isset($r['device_id']) ? (int)$r['device_id'] : 0;
      $employeeId = isset($r['employee_id']) ? (int)$r['employee_id'] : 0;

      // A device can move from a private LAN address to a public NAT endpoint.
      // Treat its stable device ID, UID, and punch time as the attendance identity
      // so a network-address change cannot duplicate the terminal's full history.
      if ($deviceId > 0) {
        $existingDeviceLog->execute([
          $deviceId,
          (string)($r['biometrics_uid'] ?? ''),
          (string)($r['log_time'] ?? ''),
        ]);
        if ($existingDeviceLog->fetchColumn() !== false) {
          continue;
        }
      }

      $st->execute([
        $r['biometrics_uid'],
        $r['log_time'],
        $r['device_ip'],
        $deviceId > 0 ? $deviceId : null,
        $deviceId > 0 ? ($deviceBuildingMap[$deviceId] ?? null) : null,
        $employeeId > 0 ? $employeeId : null,
        $employeeId > 0 ? 'pending' : 'unmapped_uid',
      ]);
      $inserted = $st->rowCount();
      $count += $inserted;
      if ($inserted > 0) {
        self::appendAffectedRow($affected, $employeeId, (string)($r['log_time'] ?? ''));
      }
    }
    $pdo->commit();
    return [
      'inserted' => $count,
      'affected' => array_values($affected),
    ];
  }

  public static function remapDeviceRecordUids(array $rows): int {
    $result = self::remapDeviceRecordUidsDetailed($rows);
    return (int)($result['remapped'] ?? 0);
  }

  public static function remapDeviceRecordUidsDetailed(array $rows): array {
    if (!$rows) {
      return [
        'remapped' => 0,
        'affected' => [],
      ];
    }

    self::ensureValidationColumns();

    $pdo = self::pdo();
    $st = $pdo->prepare("
      UPDATE IGNORE attendance_logs
      SET biometrics_uid = ?,
          employee_id = ?,
          validation_status = ?
      WHERE device_ip = ?
        AND device_id <=> ?
        AND log_time = ?
        AND biometrics_uid = ?
        AND (employee_id IS NULL OR validation_status = 'unmapped_uid')
    ");

    $count = 0;
    $affected = [];
    $pdo->beginTransaction();
    foreach ($rows as $r) {
      $nextUid = trim((string)($r['biometrics_uid'] ?? ''));
      $recordUid = trim((string)($r['record_uid'] ?? ''));
      $userId = trim((string)($r['user_id'] ?? ''));
      $logTime = trim((string)($r['log_time'] ?? ''));
      $deviceIp = trim((string)($r['device_ip'] ?? ''));
      $deviceId = isset($r['device_id']) ? (int)$r['device_id'] : 0;
      $employeeId = isset($r['employee_id']) ? (int)$r['employee_id'] : 0;

      if ($nextUid === '' || $logTime === '' || $deviceIp === '') {
        continue;
      }

      $candidateUids = array_values(array_unique(array_filter([$nextUid, $recordUid, $userId], static fn($value): bool => trim((string)$value) !== '')));

      foreach ($candidateUids as $candidateUid) {
        $st->execute([
          $nextUid,
          $employeeId > 0 ? $employeeId : null,
          $employeeId > 0 ? 'pending' : 'unmapped_uid',
          $deviceIp,
          $deviceId > 0 ? $deviceId : null,
          $logTime,
          $candidateUid,
        ]);
        $remapped = $st->rowCount();
        $count += $remapped;
        if ($remapped > 0) {
          self::appendAffectedRow($affected, $employeeId, $logTime);
        }
      }
    }
    $pdo->commit();

    return [
      'remapped' => $count,
      'affected' => array_values($affected),
    ];
  }

  public static function range(
    string $from,
    string $to,
    ?int $agencyId = null,
    array $buildingIds = [],
    ?int $employeeId = null
  ): array {
    self::ensureValidationColumns();
    Agency::ensureBuildingPivotTable();

    $pdo = self::pdo();
    $attendanceCfg = Config::get('payroll.attendance', []);
    $inWindowBeforeMinutes = max(0, (int)($attendanceCfg['in_window_before_minutes'] ?? 240));
    $outWindowAfterMinutes = max(0, (int)($attendanceCfg['out_window_after_minutes'] ?? 240));
    $employeeFilterSql = $employeeId !== null && $employeeId > 0
      ? ' AND COALESCE(e.id, em.id) = ? '
      : '';
    $employeeFilterParams = $employeeFilterSql !== '' ? [$employeeId] : [];

    if ($agencyId) {
      $buildingIds = array_values(array_unique(array_filter(array_map('intval', $buildingIds), fn($id) => $id > 0)));
      $agencyBuildingFilterSql = '';
      $agencyBuildingFilterParams = [];

      if (!empty($buildingIds)) {
        $agencyBuildingFilterSql = " AND COALESCE(es.building_id, al.scheduled_building_id, al.device_building_id, bd.building_id) IN ("
          . implode(',', array_fill(0, count($buildingIds), '?'))
          . ") ";
        $agencyBuildingFilterParams = $buildingIds;
      }

      $st = $pdo->prepare("SELECT
          al.*,
          bd.device_name,
          COALESCE(al.device_building_id, bd.building_id) AS resolved_device_building_id,
          dbuild.name AS device_building_name,
          sbuild.name AS scheduled_building_name,
          COALESCE(e.first_name, em.first_name) AS first_name,
          COALESCE(e.last_name, em.last_name) AS last_name,
          COALESCE(e.biometrics_uid, em.biometrics_uid, al.biometrics_uid) AS display_biometrics_uid,
          al.biometrics_uid AS raw_biometrics_uid,
          COALESCE(e.employee_no, em.employee_no) AS employee_no,
          ts.time_in AS timesheet_time_in,
          ts.time_out AS timesheet_time_out,
          ts.minutes_late AS timesheet_minutes_late,
          ts.minutes_ut AS timesheet_minutes_ut,
          ts.validation_status AS timesheet_validation_status,
          es.first_duty_in AS sched_first_duty_in,
          es.first_duty_out AS sched_first_duty_out,
          es.second_duty_in AS sched_second_duty_in,
          es.second_duty_out AS sched_second_duty_out,
          es.overtime_in AS sched_overtime_in,
          es.overtime_out AS sched_overtime_out,
          es.work_date AS schedule_work_date,
          (
            SELECT GROUP_CONCAT(
              DATE_FORMAT(daylog.log_time, '%Y-%m-%d %H:%i:%s')
              ORDER BY daylog.log_time ASC
              SEPARATOR '|'
            )
            FROM attendance_logs daylog
            WHERE daylog.employee_id = COALESCE(e.id, em.id)
              AND (
                (
                  es.id IS NOT NULL
                  AND daylog.log_time >= DATE_SUB(TIMESTAMP(es.work_date, COALESCE(es.first_duty_in, es.second_duty_in, es.overtime_in)), INTERVAL {$inWindowBeforeMinutes} MINUTE)
                  AND daylog.log_time <= DATE_ADD(CASE
                    WHEN COALESCE(es.overtime_out, es.second_duty_out, es.first_duty_out) <= COALESCE(es.first_duty_in, es.second_duty_in, es.overtime_in)
                      THEN TIMESTAMP(DATE_ADD(es.work_date, INTERVAL 1 DAY), COALESCE(es.overtime_out, es.second_duty_out, es.first_duty_out))
                    ELSE TIMESTAMP(es.work_date, COALESCE(es.overtime_out, es.second_duty_out, es.first_duty_out))
                  END, INTERVAL {$outWindowAfterMinutes} MINUTE)
                )
                OR (
                  es.id IS NULL
                  AND DATE(daylog.log_time) = DATE(al.log_time)
                )
              )
          ) AS daily_log_times
        FROM attendance_logs al
        LEFT JOIN biometrics_devices bd ON bd.id = al.device_id
        LEFT JOIN buildings dbuild ON dbuild.id = COALESCE(al.device_building_id, bd.building_id)
        LEFT JOIN buildings sbuild ON sbuild.id = al.scheduled_building_id
        LEFT JOIN employees e ON e.id = al.employee_id
        LEFT JOIN employee_biometrics eb
          ON e.id IS NULL
         AND al.device_id IS NOT NULL
         AND eb.device_id = al.device_id
         AND eb.biometrics_uid = al.biometrics_uid
         AND eb.is_active = 1
        LEFT JOIN employees em ON em.id = eb.employee_id
        LEFT JOIN employee_schedules es
          ON es.id = (
            SELECT es2.id
            FROM employee_schedules es2
            WHERE es2.employee_id = COALESCE(e.id, em.id)
              AND COALESCE(es2.first_duty_in, es2.second_duty_in, es2.overtime_in) IS NOT NULL
              AND COALESCE(es2.overtime_out, es2.second_duty_out, es2.first_duty_out) IS NOT NULL
              AND al.log_time >= DATE_SUB(TIMESTAMP(es2.work_date, COALESCE(es2.first_duty_in, es2.second_duty_in, es2.overtime_in)), INTERVAL {$inWindowBeforeMinutes} MINUTE)
              AND al.log_time <= DATE_ADD(CASE
                WHEN COALESCE(es2.overtime_out, es2.second_duty_out, es2.first_duty_out) <= COALESCE(es2.first_duty_in, es2.second_duty_in, es2.overtime_in)
                  THEN TIMESTAMP(DATE_ADD(es2.work_date, INTERVAL 1 DAY), COALESCE(es2.overtime_out, es2.second_duty_out, es2.first_duty_out))
                ELSE TIMESTAMP(es2.work_date, COALESCE(es2.overtime_out, es2.second_duty_out, es2.first_duty_out))
              END, INTERVAL {$outWindowAfterMinutes} MINUTE)
            ORDER BY es2.work_date DESC, es2.id DESC
            LIMIT 1
          )
        LEFT JOIN timesheets ts
          ON ts.id = (
            SELECT ts2.id
            FROM timesheets ts2
            WHERE ts2.employee_id = COALESCE(e.id, em.id)
              AND ts2.work_date = COALESCE(es.work_date, DATE(al.log_time))
            ORDER BY CASE COALESCE(ts2.validation_status, 'valid')
                WHEN 'valid' THEN 0
                WHEN 'ot_pending_approval' THEN 1
                WHEN 'wrong_building' THEN 2
                WHEN 'no_schedule' THEN 3
                ELSE 4
              END,
              ts2.updated_at DESC,
              ts2.id DESC
            LIMIT 1
          )
        WHERE al.log_time BETWEEN ? AND ?
          AND (
            COALESCE(e.agency_id, em.agency_id) = ?
            OR (
              COALESCE(e.id, em.id) IS NULL
              AND EXISTS (
                SELECT 1
                FROM agency_buildings ab
                WHERE ab.agency_id = ?
                  AND ab.building_id = COALESCE(al.device_building_id, bd.building_id)
              )
            )
          )
          {$agencyBuildingFilterSql}
          {$employeeFilterSql}
        ORDER BY al.log_time DESC
        LIMIT 500");
      $st->execute(array_merge([
        $from . ' 00:00:00',
        $to . ' 23:59:59',
        $agencyId,
        $agencyId,
      ], $agencyBuildingFilterParams, $employeeFilterParams));
      return $st->fetchAll();
    }

    $buildingIds = array_values(array_unique(array_filter(array_map('intval', $buildingIds), fn($id) => $id > 0)));

    if (!empty($buildingIds)) {
      $placeholders = implode(',', array_fill(0, count($buildingIds), '?'));
      $params = array_merge(
        $buildingIds,
        $buildingIds,
        [$from . ' 00:00:00', $to . ' 23:59:59'],
        $employeeFilterParams
      );

      $st = $pdo->prepare("SELECT
          al.*,
          bd.device_name,
          COALESCE(al.device_building_id, bd.building_id) AS resolved_device_building_id,
          dbuild.name AS device_building_name,
          sbuild.name AS scheduled_building_name,
          COALESCE(e.first_name, em.first_name) AS first_name,
          COALESCE(e.last_name, em.last_name) AS last_name,
          COALESCE(e.biometrics_uid, em.biometrics_uid, al.biometrics_uid) AS display_biometrics_uid,
          al.biometrics_uid AS raw_biometrics_uid,
          COALESCE(e.employee_no, em.employee_no) AS employee_no,
          ts.time_in AS timesheet_time_in,
          ts.time_out AS timesheet_time_out,
          ts.minutes_late AS timesheet_minutes_late,
          ts.minutes_ut AS timesheet_minutes_ut,
          ts.validation_status AS timesheet_validation_status,
          es.first_duty_in AS sched_first_duty_in,
          es.first_duty_out AS sched_first_duty_out,
          es.second_duty_in AS sched_second_duty_in,
          es.second_duty_out AS sched_second_duty_out,
          es.overtime_in AS sched_overtime_in,
          es.overtime_out AS sched_overtime_out,
          es.work_date AS schedule_work_date,
          (
            SELECT GROUP_CONCAT(
              DATE_FORMAT(daylog.log_time, '%Y-%m-%d %H:%i:%s')
              ORDER BY daylog.log_time ASC
              SEPARATOR '|'
            )
            FROM attendance_logs daylog
            WHERE daylog.employee_id = COALESCE(e.id, em.id)
              AND (
                (
                  es.id IS NOT NULL
                  AND daylog.log_time >= DATE_SUB(TIMESTAMP(es.work_date, COALESCE(es.first_duty_in, es.second_duty_in, es.overtime_in)), INTERVAL {$inWindowBeforeMinutes} MINUTE)
                  AND daylog.log_time <= DATE_ADD(CASE
                    WHEN COALESCE(es.overtime_out, es.second_duty_out, es.first_duty_out) <= COALESCE(es.first_duty_in, es.second_duty_in, es.overtime_in)
                      THEN TIMESTAMP(DATE_ADD(es.work_date, INTERVAL 1 DAY), COALESCE(es.overtime_out, es.second_duty_out, es.first_duty_out))
                    ELSE TIMESTAMP(es.work_date, COALESCE(es.overtime_out, es.second_duty_out, es.first_duty_out))
                  END, INTERVAL {$outWindowAfterMinutes} MINUTE)
                )
                OR (
                  es.id IS NULL
                  AND DATE(daylog.log_time) = DATE(al.log_time)
                )
              )
          ) AS daily_log_times
        FROM attendance_logs al
        LEFT JOIN biometrics_devices bd ON bd.id = al.device_id
        LEFT JOIN buildings dbuild ON dbuild.id = COALESCE(al.device_building_id, bd.building_id)
        LEFT JOIN buildings sbuild ON sbuild.id = al.scheduled_building_id
        LEFT JOIN employees e ON e.id = al.employee_id
        LEFT JOIN employee_biometrics eb
          ON e.id IS NULL
         AND al.device_id IS NOT NULL
         AND eb.device_id = al.device_id
         AND eb.biometrics_uid = al.biometrics_uid
         AND eb.is_active = 1
        LEFT JOIN employees em ON em.id = eb.employee_id
        LEFT JOIN employee_schedules es
          ON es.id = (
            SELECT es2.id
            FROM employee_schedules es2
            WHERE es2.employee_id = COALESCE(e.id, em.id)
              AND COALESCE(es2.first_duty_in, es2.second_duty_in, es2.overtime_in) IS NOT NULL
              AND COALESCE(es2.overtime_out, es2.second_duty_out, es2.first_duty_out) IS NOT NULL
              AND al.log_time >= DATE_SUB(TIMESTAMP(es2.work_date, COALESCE(es2.first_duty_in, es2.second_duty_in, es2.overtime_in)), INTERVAL {$inWindowBeforeMinutes} MINUTE)
              AND al.log_time <= DATE_ADD(CASE
                WHEN COALESCE(es2.overtime_out, es2.second_duty_out, es2.first_duty_out) <= COALESCE(es2.first_duty_in, es2.second_duty_in, es2.overtime_in)
                  THEN TIMESTAMP(DATE_ADD(es2.work_date, INTERVAL 1 DAY), COALESCE(es2.overtime_out, es2.second_duty_out, es2.first_duty_out))
                ELSE TIMESTAMP(es2.work_date, COALESCE(es2.overtime_out, es2.second_duty_out, es2.first_duty_out))
              END, INTERVAL {$outWindowAfterMinutes} MINUTE)
            ORDER BY es2.work_date DESC, es2.id DESC
            LIMIT 1
          )
        LEFT JOIN timesheets ts
          ON ts.id = (
            SELECT ts2.id
            FROM timesheets ts2
            WHERE ts2.employee_id = COALESCE(e.id, em.id)
              AND ts2.work_date = COALESCE(es.work_date, DATE(al.log_time))
            ORDER BY CASE COALESCE(ts2.validation_status, 'valid')
                WHEN 'valid' THEN 0
                WHEN 'ot_pending_approval' THEN 1
                WHEN 'wrong_building' THEN 2
                WHEN 'no_schedule' THEN 3
                ELSE 4
              END,
              ts2.updated_at DESC,
              ts2.id DESC
            LIMIT 1
          )
        LEFT JOIN agencies a ON a.id = COALESCE(e.agency_id, em.agency_id)
        WHERE (
          bd.building_id IN ($placeholders)
          OR (
            (bd.building_id IS NULL OR bd.building_id = 0)
            AND " . Agency::buildingExistsCondition('a', count($buildingIds)) . "
          )
        )
          AND al.log_time BETWEEN ? AND ?
          {$employeeFilterSql}
        ORDER BY al.log_time DESC
        LIMIT 500");
      $st->execute($params);
      return $st->fetchAll();
    }

    $st = $pdo->prepare("SELECT
        al.*,
        bd.device_name,
        COALESCE(al.device_building_id, bd.building_id) AS resolved_device_building_id,
        dbuild.name AS device_building_name,
        sbuild.name AS scheduled_building_name,
        COALESCE(e.first_name, em.first_name) AS first_name,
        COALESCE(e.last_name, em.last_name) AS last_name,
        COALESCE(e.biometrics_uid, em.biometrics_uid, al.biometrics_uid) AS display_biometrics_uid,
        al.biometrics_uid AS raw_biometrics_uid,
        COALESCE(e.employee_no, em.employee_no) AS employee_no,
        ts.time_in AS timesheet_time_in,
        ts.time_out AS timesheet_time_out,
        ts.minutes_late AS timesheet_minutes_late,
        ts.minutes_ut AS timesheet_minutes_ut,
        ts.validation_status AS timesheet_validation_status,
        es.first_duty_in AS sched_first_duty_in,
        es.first_duty_out AS sched_first_duty_out,
        es.second_duty_in AS sched_second_duty_in,
        es.second_duty_out AS sched_second_duty_out,
        es.overtime_in AS sched_overtime_in,
        es.overtime_out AS sched_overtime_out,
        es.work_date AS schedule_work_date,
        (
          SELECT GROUP_CONCAT(
            DATE_FORMAT(daylog.log_time, '%Y-%m-%d %H:%i:%s')
            ORDER BY daylog.log_time ASC
            SEPARATOR '|'
          )
          FROM attendance_logs daylog
          WHERE daylog.employee_id = COALESCE(e.id, em.id)
            AND (
              (
                es.id IS NOT NULL
                AND daylog.log_time >= DATE_SUB(TIMESTAMP(es.work_date, COALESCE(es.first_duty_in, es.second_duty_in, es.overtime_in)), INTERVAL {$inWindowBeforeMinutes} MINUTE)
                AND daylog.log_time <= DATE_ADD(CASE
                  WHEN COALESCE(es.overtime_out, es.second_duty_out, es.first_duty_out) <= COALESCE(es.first_duty_in, es.second_duty_in, es.overtime_in)
                    THEN TIMESTAMP(DATE_ADD(es.work_date, INTERVAL 1 DAY), COALESCE(es.overtime_out, es.second_duty_out, es.first_duty_out))
                  ELSE TIMESTAMP(es.work_date, COALESCE(es.overtime_out, es.second_duty_out, es.first_duty_out))
                END, INTERVAL {$outWindowAfterMinutes} MINUTE)
              )
              OR (
                es.id IS NULL
                AND DATE(daylog.log_time) = DATE(al.log_time)
              )
            )
        ) AS daily_log_times
      FROM attendance_logs al
      LEFT JOIN biometrics_devices bd ON bd.id = al.device_id
      LEFT JOIN buildings dbuild ON dbuild.id = COALESCE(al.device_building_id, bd.building_id)
      LEFT JOIN buildings sbuild ON sbuild.id = al.scheduled_building_id
      LEFT JOIN employees e ON e.id = al.employee_id
      LEFT JOIN employee_biometrics eb
        ON e.id IS NULL
       AND al.device_id IS NOT NULL
       AND eb.device_id = al.device_id
       AND eb.biometrics_uid = al.biometrics_uid
       AND eb.is_active = 1
      LEFT JOIN employees em ON em.id = eb.employee_id
      LEFT JOIN employee_schedules es
        ON es.id = (
          SELECT es2.id
          FROM employee_schedules es2
          WHERE es2.employee_id = COALESCE(e.id, em.id)
            AND COALESCE(es2.first_duty_in, es2.second_duty_in, es2.overtime_in) IS NOT NULL
            AND COALESCE(es2.overtime_out, es2.second_duty_out, es2.first_duty_out) IS NOT NULL
            AND al.log_time >= DATE_SUB(TIMESTAMP(es2.work_date, COALESCE(es2.first_duty_in, es2.second_duty_in, es2.overtime_in)), INTERVAL {$inWindowBeforeMinutes} MINUTE)
            AND al.log_time <= DATE_ADD(CASE
              WHEN COALESCE(es2.overtime_out, es2.second_duty_out, es2.first_duty_out) <= COALESCE(es2.first_duty_in, es2.second_duty_in, es2.overtime_in)
                THEN TIMESTAMP(DATE_ADD(es2.work_date, INTERVAL 1 DAY), COALESCE(es2.overtime_out, es2.second_duty_out, es2.first_duty_out))
              ELSE TIMESTAMP(es2.work_date, COALESCE(es2.overtime_out, es2.second_duty_out, es2.first_duty_out))
            END, INTERVAL {$outWindowAfterMinutes} MINUTE)
          ORDER BY es2.work_date DESC, es2.id DESC
          LIMIT 1
        )
      LEFT JOIN timesheets ts
        ON ts.id = (
          SELECT ts2.id
          FROM timesheets ts2
          WHERE ts2.employee_id = COALESCE(e.id, em.id)
            AND ts2.work_date = COALESCE(es.work_date, DATE(al.log_time))
          ORDER BY CASE COALESCE(ts2.validation_status, 'valid')
              WHEN 'valid' THEN 0
              WHEN 'ot_pending_approval' THEN 1
              WHEN 'wrong_building' THEN 2
              WHEN 'no_schedule' THEN 3
              ELSE 4
            END,
            ts2.updated_at DESC,
            ts2.id DESC
          LIMIT 1
        )
      WHERE al.log_time BETWEEN ? AND ?
        {$employeeFilterSql}
      ORDER BY al.log_time DESC
      LIMIT 500");
    $st->execute(array_merge(
      [$from . ' 00:00:00', $to . ' 23:59:59'],
      $employeeFilterParams
    ));
    return $st->fetchAll();
  }

  public static function markIds(array $ids, string $status, ?string $reason = null, ?int $scheduledBuildingId = null): void {
    self::ensureValidationColumns();

    $ids = array_values(array_unique(array_filter(array_map('intval', $ids), static fn(int $id): bool => $id > 0)));
    if (empty($ids)) {
      return;
    }

    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $params = array_merge(
      [
        trim($status) !== '' ? trim($status) : 'pending',
        $reason !== null && trim($reason) !== '' ? trim($reason) : null,
        $scheduledBuildingId !== null && $scheduledBuildingId > 0 ? $scheduledBuildingId : null,
      ],
      $ids
    );

    $st = self::pdo()->prepare("UPDATE attendance_logs
      SET validation_status = ?,
          validation_reason = ?,
          scheduled_building_id = ?
      WHERE id IN ($placeholders)");
    $st->execute($params);
  }

  private static function deviceBuildingMap(array $rows): array {
    $deviceIds = array_values(array_unique(array_filter(array_map(
      static fn(array $row): int => (int)($row['device_id'] ?? 0),
      $rows
    ), static fn(int $id): bool => $id > 0)));

    if (empty($deviceIds)) {
      return [];
    }

    $placeholders = implode(',', array_fill(0, count($deviceIds), '?'));
    $st = self::pdo()->prepare("SELECT id, building_id FROM biometrics_devices WHERE id IN ($placeholders)");
    $st->execute($deviceIds);

    $map = [];
    foreach ($st->fetchAll() as $row) {
      $deviceId = (int)($row['id'] ?? 0);
      $buildingId = (int)($row['building_id'] ?? 0);
      if ($deviceId > 0 && $buildingId > 0) {
        $map[$deviceId] = $buildingId;
      }
    }

    return $map;
  }

  private static function appendAffectedRow(array &$affected, int $employeeId, string $logTime): void {
    if ($employeeId <= 0 || trim($logTime) === '') {
      return;
    }

    $ts = strtotime($logTime);
    if ($ts === false) {
      return;
    }

    $workDate = date('Y-m-d', $ts);
    $key = $employeeId . '|' . $workDate;
    $affected[$key] = [
      'employee_id' => $employeeId,
      'work_date' => $workDate,
    ];
  }
}
