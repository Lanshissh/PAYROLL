<?php
namespace App\Models;

use App\Core\Config;

final class Timesheet extends BaseModel {
  private static bool $validationColumnsReady = false;

  private static function validationPrioritySql(string $alias): string {
    return "CASE COALESCE({$alias}.validation_status, 'valid')
      WHEN 'valid' THEN 0
      WHEN 'ot_pending_approval' THEN 1
      WHEN 'wrong_building' THEN 2
      WHEN 'no_schedule' THEN 3
      ELSE 4
    END";
  }

  private static function preferredIdsForEmployeeDate(int $employeeId, string $workDate): array {
    $prioritySql = self::validationPrioritySql('t');
    $st = self::pdo()->prepare("SELECT t.id
      FROM timesheets t
      WHERE t.employee_id = ? AND t.work_date = ?
      ORDER BY {$prioritySql}, t.updated_at DESC, t.id DESC");
    $st->execute([$employeeId, $workDate]);

    return array_map('intval', $st->fetchAll(\PDO::FETCH_COLUMN));
  }

  private static function deleteDuplicateIds(array $ids): void {
    $ids = array_values(array_filter(array_map('intval', $ids), static fn(int $id): bool => $id > 0));
    if (empty($ids)) {
      return;
    }

    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $st = self::pdo()->prepare("DELETE FROM timesheets WHERE id IN ({$placeholders})");
    $st->execute($ids);
  }

  public static function ensureValidationColumns(): void {
    if (self::$validationColumnsReady) {
      return;
    }

    $pdo = self::pdo();
    $pdo->exec("ALTER TABLE timesheets ADD COLUMN IF NOT EXISTS building_id int(11) DEFAULT NULL AFTER employee_id");
    $pdo->exec("ALTER TABLE timesheets ADD COLUMN IF NOT EXISTS raw_minutes_worked int(11) NOT NULL DEFAULT 0 AFTER minutes_worked");
    $pdo->exec("ALTER TABLE timesheets ADD COLUMN IF NOT EXISTS break_minutes_deducted int(11) NOT NULL DEFAULT 0 AFTER minutes_ut");
    $pdo->exec("ALTER TABLE timesheets ADD COLUMN IF NOT EXISTS raw_minutes_ot int(11) NOT NULL DEFAULT 0 AFTER minutes_ot");
    $pdo->exec("ALTER TABLE timesheets ADD COLUMN IF NOT EXISTS minutes_regular_nd int(11) NOT NULL DEFAULT 0 AFTER minutes_nd");
    $pdo->exec("ALTER TABLE timesheets ADD COLUMN IF NOT EXISTS minutes_ot_nd int(11) NOT NULL DEFAULT 0 AFTER minutes_regular_nd");
    $pdo->exec("ALTER TABLE timesheets ADD COLUMN IF NOT EXISTS raw_minutes_regular_nd int(11) NOT NULL DEFAULT 0 AFTER minutes_ot_nd");
    $pdo->exec("ALTER TABLE timesheets ADD COLUMN IF NOT EXISTS raw_minutes_ot_nd int(11) NOT NULL DEFAULT 0 AFTER raw_minutes_regular_nd");
    $pdo->exec("ALTER TABLE timesheets ADD COLUMN IF NOT EXISTS validation_status varchar(40) NOT NULL DEFAULT 'valid' AFTER holiday_type");
    $pdo->exec("ALTER TABLE timesheets ADD COLUMN IF NOT EXISTS validation_reason varchar(255) DEFAULT NULL AFTER validation_status");

    self::$validationColumnsReady = true;
  }

  public static function upsert(array $d): void {
    self::ensureValidationColumns();

    $minutesRegularNd = max(0, (int)($d['minutes_regular_nd'] ?? $d['minutes_nd'] ?? 0));
    $minutesOtNd = max(0, (int)($d['minutes_ot_nd'] ?? 0));
    $rawMinutesRegularNd = max(0, (int)($d['raw_minutes_regular_nd'] ?? $minutesRegularNd));
    $rawMinutesOtNd = max(0, (int)($d['raw_minutes_ot_nd'] ?? $minutesOtNd));
    $employeeId = (int)($d['employee_id'] ?? 0);
    $workDate = (string)($d['work_date'] ?? '');

    $values = [
      $employeeId,
      !empty($d['building_id']) ? (int)$d['building_id'] : null,
      $workDate,
      $d['time_in'],
      $d['time_out'],
      $d['minutes_worked'],
      $d['raw_minutes_worked'] ?? $d['minutes_worked'] ?? 0,
      $d['minutes_late'],
      $d['minutes_ut'],
      max(0, (int)($d['break_minutes_deducted'] ?? 0)),
      $d['minutes_ot'],
      $d['raw_minutes_ot'] ?? $d['minutes_ot'] ?? 0,
      $d['minutes_nd'],
      $minutesRegularNd,
      $minutesOtNd,
      $rawMinutesRegularNd,
      $rawMinutesOtNd,
      $d['is_rest_day'],
      $d['holiday_type'],
      $d['validation_status'] ?? 'valid',
      $d['validation_reason'] ?? null,
    ];

    if ($employeeId > 0 && $workDate !== '') {
      $existingIds = self::preferredIdsForEmployeeDate($employeeId, $workDate);
      if (!empty($existingIds)) {
        $keepId = (int)$existingIds[0];
        self::deleteDuplicateIds(array_slice($existingIds, 1));

        $up = self::pdo()->prepare("UPDATE timesheets
          SET employee_id=?,
              building_id=?,
              work_date=?,
              time_in=?,
              time_out=?,
              minutes_worked=?,
              raw_minutes_worked=?,
              minutes_late=?,
              minutes_ut=?,
              break_minutes_deducted=?,
              minutes_ot=?,
              raw_minutes_ot=?,
              minutes_nd=?,
              minutes_regular_nd=?,
              minutes_ot_nd=?,
              raw_minutes_regular_nd=?,
              raw_minutes_ot_nd=?,
              is_rest_day=?,
              holiday_type=?,
              validation_status=?,
              validation_reason=?,
              updated_at=NOW()
          WHERE id=?");
        $up->execute([...$values, $keepId]);
        return;
      }
    }

    $st = self::pdo()->prepare("INSERT INTO timesheets
      (employee_id, building_id, work_date, time_in, time_out, minutes_worked, raw_minutes_worked, minutes_late, minutes_ut, break_minutes_deducted, minutes_ot, raw_minutes_ot, minutes_nd, minutes_regular_nd, minutes_ot_nd, raw_minutes_regular_nd, raw_minutes_ot_nd, is_rest_day, holiday_type, validation_status, validation_reason, created_at, updated_at)
      VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,NOW(),NOW())
      ON DUPLICATE KEY UPDATE
        building_id=VALUES(building_id),
        time_in=VALUES(time_in),
        time_out=VALUES(time_out),
        minutes_worked=VALUES(minutes_worked),
        raw_minutes_worked=VALUES(raw_minutes_worked),
        minutes_late=VALUES(minutes_late),
        minutes_ut=VALUES(minutes_ut),
        break_minutes_deducted=VALUES(break_minutes_deducted),
        minutes_ot=VALUES(minutes_ot),
        raw_minutes_ot=VALUES(raw_minutes_ot),
        minutes_nd=VALUES(minutes_nd),
        minutes_regular_nd=VALUES(minutes_regular_nd),
        minutes_ot_nd=VALUES(minutes_ot_nd),
        raw_minutes_regular_nd=VALUES(raw_minutes_regular_nd),
        raw_minutes_ot_nd=VALUES(raw_minutes_ot_nd),
        is_rest_day=VALUES(is_rest_day),
        holiday_type=VALUES(holiday_type),
        validation_status=VALUES(validation_status),
        validation_reason=VALUES(validation_reason),
        updated_at=NOW()");
    $st->execute($values);
  }

  public static function findById(int $id): ?array {
    $st = self::pdo()->prepare("SELECT t.*, e.employee_no, e.first_name, e.last_name, e.position, e.agency_id
      FROM timesheets t
      JOIN employees e ON e.id=t.employee_id
      WHERE t.id=? LIMIT 1");
    $st->execute([$id]);
    $r = $st->fetch();
    return $r ?: null;
  }

  public static function findByEmployeeDate(int $employeeId, string $workDate): ?array {
    $st = self::pdo()->prepare("SELECT t.*, e.employee_no, e.first_name, e.last_name, e.position, e.agency_id,
        e.shift_start, e.shift_end, e.rest_days
      FROM timesheets t
      JOIN employees e ON e.id=t.employee_id
      WHERE t.employee_id=? AND t.work_date=?
      ORDER BY " . self::validationPrioritySql('t') . ", t.updated_at DESC, t.id DESC
      LIMIT 1");
    $st->execute([$employeeId, $workDate]);
    $r = $st->fetch();
    return $r ?: null;
  }

  public static function forEmployeeRange(int $employeeId, string $from, string $to, ?int $buildingId = null): array {
    self::ensureValidationColumns();

    $sql = "SELECT
        t.*,
        1 AS has_payroll_schedule,
        es.position_id AS schedule_position_id,
        es.position_name AS schedule_position_name,
        es.daily_rate AS schedule_daily_rate,
        es.hourly_rate AS schedule_hourly_rate
      FROM timesheets t
      INNER JOIN employee_schedules es ON es.employee_id = t.employee_id AND es.work_date = t.work_date
      INNER JOIN employees e ON e.id = t.employee_id
      WHERE t.employee_id = ?
        AND t.work_date BETWEEN ? AND ?
        " . self::payrollEligibleWhereSql('t', 'es');
    $params = [$employeeId, $from, $to];

    if ($buildingId !== null && $buildingId > 0) {
      $sql .= " AND COALESCE(t.building_id, es.building_id) = ?";
      $params[] = $buildingId;
    }

    $sql .= " ORDER BY t.work_date ASC";

    $st = self::pdo()->prepare($sql);
    $st->execute($params);
    return $st->fetchAll();
  }

  public static function payrollRangeForAgencyWithEmployee(int $agencyId, string $from, string $to, ?int $buildingId = null, array $employeeIds = []): array {
    self::ensureValidationColumns();

    $employeeIds = array_values(array_unique(array_filter(
      array_map('intval', $employeeIds),
      static fn(int $id): bool => $id > 0
    )));

    $sql = "SELECT t.*, e.employee_no, e.first_name, e.last_name, e.position, e.agency_id
      FROM timesheets t
      JOIN employees e ON e.id=t.employee_id
      INNER JOIN employee_schedules es ON es.employee_id = t.employee_id AND es.work_date = t.work_date
      WHERE e.agency_id=? AND t.work_date BETWEEN ? AND ?
        " . self::payrollEligibleWhereSql('t', 'es');
    $params = [$agencyId, $from, $to];

    if ($buildingId !== null && $buildingId > 0) {
      $sql .= " AND COALESCE(t.building_id, es.building_id) = ? ";
      $params[] = $buildingId;
    }

    if (!empty($employeeIds)) {
      $sql .= " AND t.employee_id IN (" . implode(',', array_fill(0, count($employeeIds), '?')) . ") ";
      $params = array_merge($params, $employeeIds);
    }

    $sql .= " ORDER BY t.work_date ASC, e.last_name ASC";

    $st = self::pdo()->prepare($sql);
    $st->execute($params);
    return $st->fetchAll();
  }

  public static function payrollSummaryByAgencyRange(int $agencyId, string $from, string $to, ?int $buildingId = null): array {
    self::ensureValidationColumns();

    $sql = "SELECT
        COUNT(*) AS rows_count,
        COUNT(DISTINCT t.employee_id) AS employees_count,
        SUM(t.minutes_worked) AS total_minutes_worked,
        SUM(t.minutes_late) AS total_minutes_late,
        SUM(t.minutes_ut) AS total_minutes_ut,
        SUM(t.minutes_ot) AS total_minutes_ot,
        SUM(t.minutes_nd) AS total_minutes_nd
      FROM timesheets t
      JOIN employees e ON e.id = t.employee_id
      INNER JOIN employee_schedules es ON es.employee_id = t.employee_id AND es.work_date = t.work_date
      WHERE e.agency_id = ?
        AND t.work_date BETWEEN ? AND ?
        " . self::payrollEligibleWhereSql('t', 'es');
    $params = [$agencyId, $from, $to];

    if ($buildingId !== null && $buildingId > 0) {
      $sql .= " AND COALESCE(t.building_id, es.building_id) = ? ";
      $params[] = $buildingId;
    }

    $st = self::pdo()->prepare($sql);
    $st->execute($params);
    $row = $st->fetch() ?: [];

    return [
      'rows_count' => (int)($row['rows_count'] ?? 0),
      'employees_count' => (int)($row['employees_count'] ?? 0),
      'total_minutes_worked' => (int)($row['total_minutes_worked'] ?? 0),
      'total_minutes_late' => (int)($row['total_minutes_late'] ?? 0),
      'total_minutes_ut' => (int)($row['total_minutes_ut'] ?? 0),
      'total_minutes_ot' => (int)($row['total_minutes_ot'] ?? 0),
      'total_minutes_nd' => (int)($row['total_minutes_nd'] ?? 0),
    ];
  }

  public static function byEmployeeRange(int $employeeId, string $from, string $to): array {
    $st = self::pdo()->prepare("SELECT
        t.*,
        t.minutes_late AS late_minutes,
        t.minutes_ut   AS ut_minutes,
        t.minutes_ot   AS ot_minutes,
        t.minutes_nd   AS nd_minutes
      FROM timesheets t
      WHERE t.employee_id=? AND t.work_date BETWEEN ? AND ?
      ORDER BY t.work_date ASC");
    $st->execute([$employeeId, $from, $to]);
    return $st->fetchAll();
  }

  public static function recentByEmployee(int $employeeId, int $days = 14): array {
    $days = max(1, min($days, 90));
    $st = self::pdo()->prepare("SELECT
        t.*,
        t.minutes_late AS late_minutes,
        t.minutes_ut   AS ut_minutes,
        t.minutes_ot   AS ot_minutes,
        t.minutes_nd   AS nd_minutes
      FROM timesheets t
      WHERE t.employee_id=? AND t.work_date >= DATE_SUB(CURDATE(), INTERVAL ? DAY)
      ORDER BY t.work_date DESC");
    $st->execute([$employeeId, $days]);
    return $st->fetchAll();
  }

  public static function rangeByAgency(int $agencyId, string $from, string $to): array {
    $st = self::pdo()->prepare("SELECT t.*, e.employee_no, e.first_name, e.last_name
      FROM timesheets t
      JOIN employees e ON e.id=t.employee_id
      WHERE e.agency_id=? AND t.work_date BETWEEN ? AND ?
      ORDER BY e.last_name, t.work_date");
    $st->execute([$agencyId, $from, $to]);
    return $st->fetchAll();
  }

  public static function rangeForAgencyWithEmployee(int $agencyId, string $from, string $to, ?int $buildingId = null): array {
    $sql = "SELECT t.*, e.employee_no, e.first_name, e.last_name, e.position, e.agency_id
      FROM timesheets t
      JOIN employees e ON e.id=t.employee_id
      LEFT JOIN employee_schedules es ON es.employee_id = t.employee_id AND es.work_date = t.work_date
      WHERE e.agency_id=? AND t.work_date BETWEEN ? AND ?
    ";
    $params = [$agencyId, $from, $to];

    if ($buildingId !== null && $buildingId > 0) {
      $sql .= " AND COALESCE(t.building_id, es.building_id) = ? ";
      $params[] = $buildingId;
    }

    $sql .= " ORDER BY t.work_date ASC, e.last_name ASC";

    $st = self::pdo()->prepare($sql);
    $st->execute($params);
    return $st->fetchAll();
  }

  public static function rangeForBuildingsWithEmployee(array $buildingIds, string $from, string $to): array {
    $buildingIds = array_values(array_unique(array_filter(array_map('intval', $buildingIds), fn($id) => $id > 0)));
    if (empty($buildingIds)) {
      return [];
    }

    $params = array_merge($buildingIds, [$from, $to]);

    $st = self::pdo()->prepare("SELECT t.*, e.employee_no, e.first_name, e.last_name, e.position, e.agency_id
      FROM timesheets t
      JOIN employees e ON e.id = t.employee_id
      JOIN agencies a ON a.id = e.agency_id
      WHERE " . Agency::buildingExistsCondition('a', count($buildingIds)) . "
        AND t.work_date BETWEEN ? AND ?
      ORDER BY t.work_date ASC, e.last_name ASC");
    $st->execute($params);
    return $st->fetchAll();
  }

  public static function exceptionsByAgency(int $agencyId, string $from, string $to): array {
    $st = self::pdo()->prepare("SELECT t.*, e.employee_no, e.first_name, e.last_name, e.position
      FROM timesheets t
      JOIN employees e ON e.id=t.employee_id
      WHERE e.agency_id=? AND t.work_date BETWEEN ? AND ?
        AND (t.time_in IS NULL OR t.time_out IS NULL)
      ORDER BY t.work_date DESC, e.last_name ASC
      LIMIT 500");
    $st->execute([$agencyId, $from, $to]);
    return $st->fetchAll();
  }

  public static function exceptionsByBuildings(array $buildingIds, string $from, string $to): array {
    $buildingIds = array_values(array_unique(array_filter(array_map('intval', $buildingIds), fn($id) => $id > 0)));
    if (empty($buildingIds)) {
      return [];
    }

    $params = array_merge($buildingIds, [$from, $to]);

    $st = self::pdo()->prepare("SELECT t.*, e.employee_no, e.first_name, e.last_name, e.position
      FROM timesheets t
      JOIN employees e ON e.id = t.employee_id
      JOIN agencies a ON a.id = e.agency_id
      WHERE " . Agency::buildingExistsCondition('a', count($buildingIds)) . "
        AND t.work_date BETWEEN ? AND ?
        AND (t.time_in IS NULL OR t.time_out IS NULL)
      ORDER BY t.work_date DESC, e.last_name ASC
      LIMIT 500");
    $st->execute($params);
    return $st->fetchAll();
  }

  public static function countByAgencyRange(int $agencyId, string $from, string $to, ?int $buildingId = null): int {
    $sql = "SELECT COUNT(*) AS cnt
      FROM timesheets t
      JOIN employees e ON e.id = t.employee_id
      LEFT JOIN employee_schedules es ON es.employee_id = t.employee_id AND es.work_date = t.work_date
      WHERE e.agency_id = ?
        AND t.work_date BETWEEN ? AND ?";
    $params = [$agencyId, $from, $to];

    if ($buildingId !== null && $buildingId > 0) {
      $sql .= " AND COALESCE(t.building_id, es.building_id) = ? ";
      $params[] = $buildingId;
    }

    $st = self::pdo()->prepare($sql);
    $st->execute($params);
    return (int)($st->fetch()['cnt'] ?? 0);
  }

  public static function summaryByAgencyRange(int $agencyId, string $from, string $to, ?int $buildingId = null): array {
    $sql = "SELECT
        COUNT(*) AS rows_count,
        COUNT(DISTINCT t.employee_id) AS employees_count,
        SUM(t.minutes_worked) AS total_minutes_worked,
        SUM(t.minutes_late) AS total_minutes_late,
        SUM(t.minutes_ut) AS total_minutes_ut,
        SUM(t.minutes_ot) AS total_minutes_ot,
        SUM(t.minutes_nd) AS total_minutes_nd
      FROM timesheets t
      JOIN employees e ON e.id = t.employee_id
      LEFT JOIN employee_schedules es ON es.employee_id = t.employee_id AND es.work_date = t.work_date
      WHERE e.agency_id = ?
        AND t.work_date BETWEEN ? AND ?";
    $params = [$agencyId, $from, $to];

    if ($buildingId !== null && $buildingId > 0) {
      $sql .= " AND COALESCE(t.building_id, es.building_id) = ? ";
      $params[] = $buildingId;
    }

    $st = self::pdo()->prepare($sql);
    $st->execute($params);
    $row = $st->fetch() ?: [];

    return [
      'rows_count' => (int)($row['rows_count'] ?? 0),
      'employees_count' => (int)($row['employees_count'] ?? 0),
      'total_minutes_worked' => (int)($row['total_minutes_worked'] ?? 0),
      'total_minutes_late' => (int)($row['total_minutes_late'] ?? 0),
      'total_minutes_ut' => (int)($row['total_minutes_ut'] ?? 0),
      'total_minutes_ot' => (int)($row['total_minutes_ot'] ?? 0),
      'total_minutes_nd' => (int)($row['total_minutes_nd'] ?? 0),
    ];
  }

  public static function updateComputed(int $timesheetId, array $d): void {
    $st = self::pdo()->prepare("UPDATE timesheets
      SET time_in=?, time_out=?,
          minutes_worked=?, minutes_late=?, minutes_ut=?, minutes_ot=?, minutes_nd=?,
          updated_at=NOW()
      WHERE id=?");
    $st->execute([
      $d['time_in'], $d['time_out'],
      $d['minutes_worked'], $d['minutes_late'], $d['minutes_ut'], $d['minutes_ot'], $d['minutes_nd'],
      $timesheetId
    ]);
  }

  public static function syncApprovedOvertime(int $timesheetId, int $approvedMinutes): void {
    self::ensureValidationColumns();

    $timesheetId = (int)$timesheetId;
    if ($timesheetId <= 0) {
      return;
    }

    $st = self::pdo()->prepare("SELECT id, minutes_worked, minutes_ot, raw_minutes_worked, raw_minutes_ot, minutes_nd, minutes_regular_nd, minutes_ot_nd, raw_minutes_regular_nd, raw_minutes_ot_nd, validation_status, validation_reason
      FROM timesheets
      WHERE id=?
      LIMIT 1");
    $st->execute([$timesheetId]);
    $row = $st->fetch();

    if (!$row) {
      return;
    }

    $approvedMinutes = max(0, $approvedMinutes);
    $requestedApprovedMinutes = $approvedMinutes;
    $rawWorked = max(0, (int)($row['raw_minutes_worked'] ?? $row['minutes_worked'] ?? 0));
    $rawOt = max(0, (int)($row['raw_minutes_ot'] ?? $row['minutes_ot'] ?? 0));
    $rawRegularNd = max(0, (int)($row['raw_minutes_regular_nd'] ?? $row['minutes_regular_nd'] ?? 0));
    $rawOtNd = max(0, (int)($row['raw_minutes_ot_nd'] ?? $row['minutes_ot_nd'] ?? 0));

    if ($rawOt > 0 && $approvedMinutes > $rawOt) {
      $approvedMinutes = $rawOt;
    }

    $baseWorked = max(0, $rawWorked - $rawOt);
    $maxDutyMinutes = self::maxDutyMinutes();
    if ($maxDutyMinutes > 0) {
      $baseWorked = min($baseWorked, $maxDutyMinutes);
      $approvedMinutes = min($approvedMinutes, max(0, $maxDutyMinutes - $baseWorked));
    }

    $newWorked = $baseWorked + $approvedMinutes;
    $minutesRegularNd = min($rawRegularNd, $baseWorked);
    $minutesOtNd = $approvedMinutes > 0 ? min($rawOtNd, $approvedMinutes) : 0;
    $minutesNd = $minutesRegularNd + $minutesOtNd;
    $pendingReason = 'Overtime captured and waiting BU Head approval.';

    $status = (string)($row['validation_status'] ?? 'valid');
    $reason = $row['validation_reason'] ?? null;

    if ($rawOt > 0) {
      if ($approvedMinutes > 0 || $requestedApprovedMinutes > 0) {
        $status = 'valid';
        if ((string)$reason === $pendingReason) {
          $reason = null;
        }
      } elseif (!in_array($status, ['wrong_building', 'no_schedule'], true)) {
        $status = 'ot_pending_approval';
        $reason = $pendingReason;
      }
    }

    $up = self::pdo()->prepare("UPDATE timesheets
      SET minutes_worked=?,
          minutes_ot=?,
          minutes_nd=?,
          minutes_regular_nd=?,
          minutes_ot_nd=?,
          validation_status=?,
          validation_reason=?,
          updated_at=NOW()
      WHERE id=?");
    $up->execute([
      $newWorked,
      $approvedMinutes,
      $minutesNd,
      $minutesRegularNd,
      $minutesOtNd,
      $status,
      $reason,
      $timesheetId,
    ]);
  }

  private static function payrollEligibleWhereSql(string $timesheetAlias, string $scheduleAlias): string {
    return "
        AND COALESCE({$timesheetAlias}.validation_status, 'valid') IN ('valid', 'ot_pending_approval')
        AND (
          ({$scheduleAlias}.first_duty_in IS NOT NULL AND {$scheduleAlias}.first_duty_out IS NOT NULL)
          OR ({$scheduleAlias}.second_duty_in IS NOT NULL AND {$scheduleAlias}.second_duty_out IS NOT NULL)
          OR (
            {$scheduleAlias}.first_duty_in IS NOT NULL
            AND {$scheduleAlias}.first_duty_out IS NULL
            AND {$scheduleAlias}.second_duty_in IS NULL
            AND {$scheduleAlias}.second_duty_out IS NOT NULL
          )
          OR ({$scheduleAlias}.overtime_in IS NOT NULL AND {$scheduleAlias}.overtime_out IS NOT NULL)
        )
        AND (
          COALESCE({$timesheetAlias}.minutes_worked, 0) > 0
          OR COALESCE({$timesheetAlias}.minutes_ot, 0) > 0
          OR COALESCE({$timesheetAlias}.minutes_nd, 0) > 0
        )";
  }

  private static function maxDutyMinutes(): int {
    $hours = (float)Config::get('payroll.period.max_duty_hours', 16);
    return $hours > 0 ? (int)round($hours * 60) : 0;
  }
}
