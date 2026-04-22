<?php
namespace App\Models;

final class EmployeeSchedule extends BaseModel {

  public static function all(?int $agencyId = null, ?string $from = null, ?string $to = null, ?int $employeeId = null): array {
    $sql = "
      SELECT
        es.*,
        e.employee_no,
        e.first_name,
        e.last_name,
        e.position,
        a.name AS agency_name,
        b.name AS building_name
      FROM employee_schedules es
      JOIN employees e ON e.id = es.employee_id
      JOIN agencies a ON a.id = es.agency_id
      LEFT JOIN buildings b ON b.id = es.building_id
      WHERE 1=1
    ";

    $params = [];

    if ($agencyId !== null && $agencyId > 0) {
      $sql .= " AND es.agency_id = ? ";
      $params[] = $agencyId;
    }

    if ($from !== null && $from !== '') {
      $sql .= " AND es.work_date >= ? ";
      $params[] = $from;
    }

    if ($to !== null && $to !== '') {
      $sql .= " AND es.work_date <= ? ";
      $params[] = $to;
    }

    if ($employeeId !== null && $employeeId > 0) {
      $sql .= " AND es.employee_id = ? ";
      $params[] = $employeeId;
    }

    $sql .= " ORDER BY es.work_date DESC, e.last_name ASC, e.first_name ASC, es.id DESC ";

    $st = self::pdo()->prepare($sql);
    $st->execute($params);
    return $st->fetchAll();
  }

  public static function allForAgencies(array $agencyIds, ?string $from = null, ?string $to = null, ?int $employeeId = null): array {
    $agencyIds = array_values(array_unique(array_filter(array_map('intval', $agencyIds), static fn(int $id): bool => $id > 0)));
    if ($agencyIds === []) {
      return [];
    }

    $sql = "
      SELECT
        es.*,
        e.employee_no,
        e.first_name,
        e.last_name,
        e.position,
        a.name AS agency_name,
        b.name AS building_name
      FROM employee_schedules es
      JOIN employees e ON e.id = es.employee_id
      JOIN agencies a ON a.id = es.agency_id
      LEFT JOIN buildings b ON b.id = es.building_id
      WHERE es.agency_id IN (" . implode(',', array_fill(0, count($agencyIds), '?')) . ")
    ";

    $params = $agencyIds;

    if ($from !== null && $from !== '') {
      $sql .= " AND es.work_date >= ? ";
      $params[] = $from;
    }

    if ($to !== null && $to !== '') {
      $sql .= " AND es.work_date <= ? ";
      $params[] = $to;
    }

    if ($employeeId !== null && $employeeId > 0) {
      $sql .= " AND es.employee_id = ? ";
      $params[] = $employeeId;
    }

    $sql .= " ORDER BY a.name ASC, es.work_date DESC, e.last_name ASC, e.first_name ASC, es.id DESC ";

    $st = self::pdo()->prepare($sql);
    $st->execute($params);
    return $st->fetchAll();
  }

  public static function find(int $id): ?array {
    $st = self::pdo()->prepare("
      SELECT
        es.*,
        e.employee_no,
        e.first_name,
        e.last_name,
        e.position,
        a.name AS agency_name,
        b.name AS building_name
      FROM employee_schedules es
      JOIN employees e ON e.id = es.employee_id
      JOIN agencies a ON a.id = es.agency_id
      LEFT JOIN buildings b ON b.id = es.building_id
      WHERE es.id = ?
      LIMIT 1
    ");
    $st->execute([$id]);
    $row = $st->fetch();
    return $row ?: null;
  }

  public static function findByEmployeeDate(int $employeeId, string $workDate): ?array {
    $st = self::pdo()->prepare("
      SELECT
        es.*,
        e.employee_no,
        e.first_name,
        e.last_name,
        e.position,
        a.name AS agency_name,
        b.name AS building_name
      FROM employee_schedules es
      JOIN employees e ON e.id = es.employee_id
      JOIN agencies a ON a.id = es.agency_id
      LEFT JOIN buildings b ON b.id = es.building_id
      WHERE es.employee_id = ?
        AND es.work_date = ?
      LIMIT 1
    ");
    $st->execute([$employeeId, $workDate]);
    $row = $st->fetch();
    return $row ?: null;
  }

  public static function create(array $data): int {
    $d = self::normalizePayload($data);

    $st = self::pdo()->prepare("
      INSERT INTO employee_schedules (
        agency_id,
        building_id,
        employee_id,
        pc_from,
        pc_to,
        work_date,
        first_duty_in,
        first_duty_out,
        second_duty_in,
        second_duty_out,
        overtime_in,
        overtime_out,
        created_at,
        updated_at
      ) VALUES (
        ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW()
      )
    ");

    $st->execute([
      $d['agency_id'],
      $d['building_id'],
      $d['employee_id'],
      $d['pc_from'],
      $d['pc_to'],
      $d['work_date'],
      $d['first_duty_in'],
      $d['first_duty_out'],
      $d['second_duty_in'],
      $d['second_duty_out'],
      $d['overtime_in'],
      $d['overtime_out'],
    ]);

    return (int) self::pdo()->lastInsertId();
  }

  public static function update(int $id, array $data): void {
    $d = self::normalizePayload($data);

    $st = self::pdo()->prepare("
      UPDATE employee_schedules
      SET
        agency_id = ?,
        building_id = ?,
        employee_id = ?,
        pc_from = ?,
        pc_to = ?,
        work_date = ?,
        first_duty_in = ?,
        first_duty_out = ?,
        second_duty_in = ?,
        second_duty_out = ?,
        overtime_in = ?,
        overtime_out = ?,
        updated_at = NOW()
      WHERE id = ?
    ");

    $st->execute([
      $d['agency_id'],
      $d['building_id'],
      $d['employee_id'],
      $d['pc_from'],
      $d['pc_to'],
      $d['work_date'],
      $d['first_duty_in'],
      $d['first_duty_out'],
      $d['second_duty_in'],
      $d['second_duty_out'],
      $d['overtime_in'],
      $d['overtime_out'],
      $id,
    ]);
  }

  public static function delete(int $id): void {
    $st = self::pdo()->prepare("DELETE FROM employee_schedules WHERE id = ?");
    $st->execute([$id]);
  }

  public static function employeesForAgency(int $agencyId): array {
    $st = self::pdo()->prepare("
      SELECT
        e.id,
        e.employee_no,
        e.first_name,
        e.last_name,
        e.position,
        e.agency_id,
        a.name AS agency_name,
        a.building_id,
        b.name AS building_name
      FROM employees e
      JOIN agencies a ON a.id = e.agency_id
      LEFT JOIN buildings b ON b.id = a.building_id
      WHERE e.agency_id = ?
        AND e.status = 'active'
      ORDER BY e.last_name ASC, e.first_name ASC, e.id ASC
    ");
    $st->execute([$agencyId]);
    return $st->fetchAll();
  }

  public static function scheduleSummaryByAgency(int $agencyId, ?string $from = null, ?string $to = null): array {
    $sql = "
      SELECT
        COUNT(*) AS total_rows,
        COUNT(DISTINCT employee_id) AS total_employees
      FROM employee_schedules
      WHERE agency_id = ?
    ";

    $params = [$agencyId];

    if ($from !== null && $from !== '') {
      $sql .= " AND work_date >= ? ";
      $params[] = $from;
    }

    if ($to !== null && $to !== '') {
      $sql .= " AND work_date <= ? ";
      $params[] = $to;
    }

    $st = self::pdo()->prepare($sql);
    $st->execute($params);
    $row = $st->fetch() ?: [];

    return [
      'total_rows' => (int)($row['total_rows'] ?? 0),
      'total_employees' => (int)($row['total_employees'] ?? 0),
    ];
  }

  private static function normalizePayload(array $data): array {
    return [
      'agency_id' => (int)($data['agency_id'] ?? 0),
      'building_id' => self::nullableInt($data['building_id'] ?? null),
      'employee_id' => (int)($data['employee_id'] ?? 0),
      'pc_from' => self::normalizeDateOrNull($data['pc_from'] ?? null),
      'pc_to' => self::normalizeDateOrNull($data['pc_to'] ?? null),
      'work_date' => self::normalizeDate($data['work_date'] ?? ''),
      'first_duty_in' => self::normalizeTimeOrNull($data['first_duty_in'] ?? null),
      'first_duty_out' => self::normalizeTimeOrNull($data['first_duty_out'] ?? null),
      'second_duty_in' => self::normalizeTimeOrNull($data['second_duty_in'] ?? null),
      'second_duty_out' => self::normalizeTimeOrNull($data['second_duty_out'] ?? null),
      'overtime_in' => self::normalizeTimeOrNull($data['overtime_in'] ?? null),
      'overtime_out' => self::normalizeTimeOrNull($data['overtime_out'] ?? null),
    ];
  }

  private static function nullableInt($value): ?int {
    if ($value === null || $value === '') {
      return null;
    }

    $intVal = (int)$value;
    return $intVal > 0 ? $intVal : null;
  }

  private static function normalizeDate($value): string {
    $value = trim((string)$value);
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
      return $value;
    }

    $ts = strtotime(str_replace('/', '-', $value));
    return $ts ? date('Y-m-d', $ts) : date('Y-m-d');
  }

  private static function normalizeDateOrNull($value): ?string {
    if ($value === null) {
      return null;
    }

    $value = trim((string)$value);
    if ($value === '') {
      return null;
    }

    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
      return $value;
    }

    $ts = strtotime(str_replace('/', '-', $value));
    return $ts ? date('Y-m-d', $ts) : null;
  }

  private static function normalizeTimeOrNull($value): ?string {
    if ($value === null) {
      return null;
    }

    $value = trim((string)$value);
    if ($value === '') {
      return null;
    }

    if (preg_match('/^\d{2}:\d{2}$/', $value)) {
      return $value;
    }

    $ts = strtotime($value);
    return $ts ? date('H:i', $ts) : null;
  }
}
