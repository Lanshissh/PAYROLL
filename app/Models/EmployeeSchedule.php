<?php
namespace App\Models;

final class EmployeeSchedule extends BaseModel {

  public static function all(?int $agencyId = null, ?string $from = null, ?string $to = null, ?int $employeeId = null): array {
    Employee::ensurePhotoSchema();

    $sql = "
      SELECT
        es.*,
        e.employee_no,
        e.first_name,
        e.last_name,
        e.position,
        e.photo_path,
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
    Employee::ensurePhotoSchema();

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
        e.photo_path,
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
    Employee::ensurePhotoSchema();

    $st = self::pdo()->prepare("
      SELECT
        es.*,
        e.employee_no,
        e.first_name,
        e.last_name,
        e.position,
        e.photo_path,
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
    Employee::ensurePhotoSchema();

    $st = self::pdo()->prepare("
      SELECT
        es.*,
        e.employee_no,
        e.first_name,
        e.last_name,
        e.position,
        e.photo_path,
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

  public static function applyApprovedOvertime(
    int $employeeId,
    int $agencyId,
    string $workDate,
    ?string $startTime,
    ?string $endTime,
    int $minutes = 0,
    int $timesheetId = 0
  ): int {
    $employeeId = (int)$employeeId;
    $agencyId = (int)$agencyId;
    $workDate = self::normalizeDateOrNull($workDate);
    $minutes = max(0, (int)$minutes);

    if ($employeeId <= 0 || $workDate === null) {
      return 0;
    }

    $existing = self::findByEmployeeDate($employeeId, $workDate);
    $ctx = self::employeeScheduleContext($employeeId);

    $overtimeIn = self::normalizeTimeOrNull($startTime);
    $overtimeOut = self::normalizeTimeOrNull($endTime);

    if ($minutes > 0 && ($overtimeIn === null || $overtimeOut === null)) {
      if ($overtimeIn !== null && $overtimeOut === null) {
        $overtimeOut = self::addMinutesToTime($overtimeIn, $minutes);
      } elseif ($overtimeIn === null && $overtimeOut !== null) {
        $overtimeIn = self::addMinutesToTime($overtimeOut, -$minutes);
      } else {
        $derivedStart = self::deriveOvertimeStartFromSchedule($existing);
        if ($derivedStart !== null) {
          $overtimeIn = $derivedStart;
          $overtimeOut = self::addMinutesToTime($derivedStart, $minutes);
        } else {
          $derivedEnd = self::timesheetEndTime($timesheetId);
          if ($derivedEnd !== null) {
            $overtimeOut = $derivedEnd;
            $overtimeIn = self::addMinutesToTime($derivedEnd, -$minutes);
          }
        }
      }
    }

    if ($overtimeIn === null || $overtimeOut === null || $overtimeIn === $overtimeOut) {
      return 0;
    }

    $effectiveAgencyId = $agencyId > 0
      ? $agencyId
      : (int)($existing['agency_id'] ?? ($ctx['agency_id'] ?? 0));

    if ($effectiveAgencyId <= 0) {
      return 0;
    }

    $existingBuildingId = self::nullableInt($existing['building_id'] ?? null);
    $contextBuildingId = self::nullableInt($ctx['building_id'] ?? null);
    $buildingId = $existingBuildingId ?? $contextBuildingId;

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
        ?, ?, ?, ?, ?, ?, NULL, NULL, NULL, NULL, ?, ?, NOW(), NOW()
      )
      ON DUPLICATE KEY UPDATE
        agency_id = VALUES(agency_id),
        building_id = COALESCE(employee_schedules.building_id, VALUES(building_id)),
        pc_from = COALESCE(employee_schedules.pc_from, VALUES(pc_from)),
        pc_to = COALESCE(employee_schedules.pc_to, VALUES(pc_to)),
        overtime_in = VALUES(overtime_in),
        overtime_out = VALUES(overtime_out),
        updated_at = NOW()
    ");

    $st->execute([
      $effectiveAgencyId,
      $buildingId,
      $employeeId,
      $workDate,
      $workDate,
      $workDate,
      $overtimeIn,
      $overtimeOut,
    ]);

    $row = self::findByEmployeeDate($employeeId, $workDate);
    return (int)($row['id'] ?? 0);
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
    Employee::ensurePhotoSchema();

    $st = self::pdo()->prepare("
      SELECT
        e.id,
        e.employee_no,
        e.first_name,
        e.last_name,
        e.position,
        e.photo_path,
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

  public static function hasDutySchedule(int $employeeId, string $workDate): bool {
    $employeeId = (int)$employeeId;
    $workDate = self::normalizeDateOrNull($workDate);

    if ($employeeId <= 0 || $workDate === null) {
      return false;
    }

    $st = self::pdo()->prepare("
      SELECT 1
      FROM employee_schedules
      WHERE employee_id = ?
        AND work_date = ?
        AND (
          first_duty_in IS NOT NULL
          OR first_duty_out IS NOT NULL
          OR second_duty_in IS NOT NULL
          OR second_duty_out IS NOT NULL
        )
      LIMIT 1
    ");
    $st->execute([$employeeId, $workDate]);

    return (bool)$st->fetchColumn();
  }

  public static function applyApprovedDayOff(
    int $employeeId,
    int $agencyId,
    string $workDate,
    ?string $requestedRestDays = null
  ): int {
    $employeeId = (int)$employeeId;
    $agencyId = (int)$agencyId;
    $workDate = self::normalizeDateOrNull($workDate);

    if ($employeeId <= 0 || $workDate === null) {
      return 0;
    }

    $existing = self::findByEmployeeDate($employeeId, $workDate);
    $ctx = self::employeeScheduleContext($employeeId);

    if (!self::requestedRestDaysApplyToDate($requestedRestDays, $workDate)) {
      return (int)($existing['id'] ?? 0);
    }

    if ($existing) {
      $st = self::pdo()->prepare("
        UPDATE employee_schedules
        SET
          first_duty_in = NULL,
          first_duty_out = NULL,
          second_duty_in = NULL,
          second_duty_out = NULL,
          overtime_in = NULL,
          overtime_out = NULL,
          updated_at = NOW()
        WHERE id = ?
      ");
      $st->execute([(int)$existing['id']]);

      return (int)$existing['id'];
    }

    $effectiveAgencyId = $agencyId > 0
      ? $agencyId
      : (int)($ctx['agency_id'] ?? 0);

    if ($effectiveAgencyId <= 0) {
      return 0;
    }

    $buildingId = self::nullableInt($ctx['building_id'] ?? null);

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
        ?, ?, ?, ?, ?, ?, NULL, NULL, NULL, NULL, NULL, NULL, NOW(), NOW()
      )
      ON DUPLICATE KEY UPDATE
        agency_id = VALUES(agency_id),
        building_id = COALESCE(employee_schedules.building_id, VALUES(building_id)),
        pc_from = COALESCE(employee_schedules.pc_from, VALUES(pc_from)),
        pc_to = COALESCE(employee_schedules.pc_to, VALUES(pc_to)),
        first_duty_in = NULL,
        first_duty_out = NULL,
        second_duty_in = NULL,
        second_duty_out = NULL,
        overtime_in = NULL,
        overtime_out = NULL,
        updated_at = NOW()
    ");
    $st->execute([
      $effectiveAgencyId,
      $buildingId,
      $employeeId,
      $workDate,
      $workDate,
      $workDate,
    ]);

    $row = self::findByEmployeeDate($employeeId, $workDate);
    return (int)($row['id'] ?? 0);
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

  private static function employeeScheduleContext(int $employeeId): ?array {
    $st = self::pdo()->prepare("
      SELECT
        e.agency_id,
        a.building_id
      FROM employees e
      LEFT JOIN agencies a ON a.id = e.agency_id
      WHERE e.id = ?
      LIMIT 1
    ");
    $st->execute([$employeeId]);
    $row = $st->fetch();

    return $row ?: null;
  }

  private static function requestedRestDaysApplyToDate(?string $requestedRestDays, string $workDate): bool {
    $requestedRestDays = trim((string)($requestedRestDays ?? ''));
    if ($requestedRestDays === '') {
      return true;
    }

    $weekday = (int)date('w', strtotime($workDate));
    $tokens = preg_split('/[\s,\/|;-]+/', $requestedRestDays) ?: [];

    $map = [
      '0' => 0,
      'sun' => 0,
      'sunday' => 0,
      '1' => 1,
      'mon' => 1,
      'monday' => 1,
      '2' => 2,
      'tue' => 2,
      'tues' => 2,
      'tuesday' => 2,
      '3' => 3,
      'wed' => 3,
      'wednesday' => 3,
      '4' => 4,
      'thu' => 4,
      'thur' => 4,
      'thurs' => 4,
      'thursday' => 4,
      '5' => 5,
      'fri' => 5,
      'friday' => 5,
      '6' => 6,
      'sat' => 6,
      'saturday' => 6,
    ];

    $matchedDays = [];
    foreach ($tokens as $token) {
      $key = strtolower(trim($token));
      if ($key === '' || !array_key_exists($key, $map)) {
        continue;
      }

      $matchedDays[] = $map[$key];
    }

    if ($matchedDays === []) {
      return true;
    }

    return in_array($weekday, $matchedDays, true);
  }

  private static function deriveOvertimeStartFromSchedule(?array $schedule): ?string {
    if (!$schedule) {
      return null;
    }

    $secondDutyOut = self::normalizeTimeOrNull($schedule['second_duty_out'] ?? null);
    if ($secondDutyOut !== null) {
      return $secondDutyOut;
    }

    return self::normalizeTimeOrNull($schedule['first_duty_out'] ?? null);
  }

  private static function timesheetEndTime(int $timesheetId): ?string {
    $timesheetId = (int)$timesheetId;
    if ($timesheetId <= 0) {
      return null;
    }

    $st = self::pdo()->prepare("SELECT time_out FROM timesheets WHERE id = ? LIMIT 1");
    $st->execute([$timesheetId]);
    $row = $st->fetch();

    return self::normalizeTimeOrNull($row['time_out'] ?? null);
  }

  private static function addMinutesToTime(string $time, int $minutes): ?string {
    $time = self::normalizeTimeOrNull($time);
    if ($time === null) {
      return null;
    }

    $ts = strtotime('1970-01-01 ' . $time . ':00');
    if ($ts === false) {
      return null;
    }

    return date('H:i', $ts + ($minutes * 60));
  }
}
