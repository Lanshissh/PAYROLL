<?php
namespace App\Models;

final class Timesheet extends BaseModel {

  public static function upsert(array $d): void {
    $st = self::pdo()->prepare("INSERT INTO timesheets
      (employee_id, work_date, time_in, time_out, minutes_worked, minutes_late, minutes_ut, minutes_ot, minutes_nd, is_rest_day, holiday_type, created_at, updated_at)
      VALUES (?,?,?,?,?,?,?,?,?,?,?,NOW(),NOW())
      ON DUPLICATE KEY UPDATE
        time_in=VALUES(time_in),
        time_out=VALUES(time_out),
        minutes_worked=VALUES(minutes_worked),
        minutes_late=VALUES(minutes_late),
        minutes_ut=VALUES(minutes_ut),
        minutes_ot=VALUES(minutes_ot),
        minutes_nd=VALUES(minutes_nd),
        is_rest_day=VALUES(is_rest_day),
        holiday_type=VALUES(holiday_type),
        updated_at=NOW()");
    $st->execute([
      $d['employee_id'], $d['work_date'], $d['time_in'], $d['time_out'],
      $d['minutes_worked'], $d['minutes_late'], $d['minutes_ut'], $d['minutes_ot'], $d['minutes_nd'],
      $d['is_rest_day'], $d['holiday_type']
    ]);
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
      WHERE t.employee_id=? AND t.work_date=?");
    $st->execute([$employeeId, $workDate]);
    $r = $st->fetch();
    return $r ?: null;
  }

  public static function forEmployeeRange(int $employeeId, string $from, string $to): array {
    $st = self::pdo()->prepare("SELECT * FROM timesheets WHERE employee_id=? AND work_date BETWEEN ? AND ? ORDER BY work_date ASC");
    $st->execute([$employeeId, $from, $to]);
    return $st->fetchAll();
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

  public static function rangeForAgencyWithEmployee(int $agencyId, string $from, string $to): array {
    $st = self::pdo()->prepare("SELECT t.*, e.employee_no, e.first_name, e.last_name, e.position, e.agency_id
      FROM timesheets t
      JOIN employees e ON e.id=t.employee_id
      WHERE e.agency_id=? AND t.work_date BETWEEN ? AND ?
      ORDER BY t.work_date ASC, e.last_name ASC");
    $st->execute([$agencyId, $from, $to]);
    return $st->fetchAll();
  }

  public static function rangeForBuildingsWithEmployee(array $buildingIds, string $from, string $to): array {
    $buildingIds = array_values(array_unique(array_filter(array_map('intval', $buildingIds), fn($id) => $id > 0)));
    if (empty($buildingIds)) {
      return [];
    }

    $placeholders = implode(',', array_fill(0, count($buildingIds), '?'));
    $params = array_merge($buildingIds, [$from, $to]);

    $st = self::pdo()->prepare("SELECT t.*, e.employee_no, e.first_name, e.last_name, e.position, e.agency_id
      FROM timesheets t
      JOIN employees e ON e.id = t.employee_id
      JOIN agencies a ON a.id = e.agency_id
      WHERE a.building_id IN ($placeholders)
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

    $placeholders = implode(',', array_fill(0, count($buildingIds), '?'));
    $params = array_merge($buildingIds, [$from, $to]);

    $st = self::pdo()->prepare("SELECT t.*, e.employee_no, e.first_name, e.last_name, e.position
      FROM timesheets t
      JOIN employees e ON e.id = t.employee_id
      JOIN agencies a ON a.id = e.agency_id
      WHERE a.building_id IN ($placeholders)
        AND t.work_date BETWEEN ? AND ?
        AND (t.time_in IS NULL OR t.time_out IS NULL)
      ORDER BY t.work_date DESC, e.last_name ASC
      LIMIT 500");
    $st->execute($params);
    return $st->fetchAll();
  }

  public static function countByAgencyRange(int $agencyId, string $from, string $to): int {
    $st = self::pdo()->prepare("SELECT COUNT(*) AS cnt
      FROM timesheets t
      JOIN employees e ON e.id = t.employee_id
      WHERE e.agency_id = ?
        AND t.work_date BETWEEN ? AND ?");
    $st->execute([$agencyId, $from, $to]);
    return (int)($st->fetch()['cnt'] ?? 0);
  }

  public static function summaryByAgencyRange(int $agencyId, string $from, string $to): array {
    $st = self::pdo()->prepare("SELECT
        COUNT(*) AS rows_count,
        COUNT(DISTINCT t.employee_id) AS employees_count,
        SUM(t.minutes_worked) AS total_minutes_worked,
        SUM(t.minutes_late) AS total_minutes_late,
        SUM(t.minutes_ut) AS total_minutes_ut,
        SUM(t.minutes_ot) AS total_minutes_ot,
        SUM(t.minutes_nd) AS total_minutes_nd
      FROM timesheets t
      JOIN employees e ON e.id = t.employee_id
      WHERE e.agency_id = ?
        AND t.work_date BETWEEN ? AND ?");
    $st->execute([$agencyId, $from, $to]);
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
}