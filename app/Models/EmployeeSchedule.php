<?php
namespace App\Models;

use App\Core\Config;

final class EmployeeSchedule extends BaseModel {
  private static bool $relieverColumnsReady = false;

  public static function all(?int $agencyId = null, ?string $from = null, ?string $to = null, ?int $employeeId = null, ?int $buildingId = null): array {
    Employee::ensurePhotoSchema();
    self::ensureRelieverColumns();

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

    if ($buildingId !== null && $buildingId > 0) {
      $sql .= " AND es.building_id = ? ";
      $params[] = $buildingId;
    }

    $sql .= " ORDER BY es.work_date DESC, e.last_name ASC, e.first_name ASC, es.id DESC ";

    $st = self::pdo()->prepare($sql);
    $st->execute($params);
    return $st->fetchAll();
  }

  public static function allForAgencies(array $agencyIds, ?string $from = null, ?string $to = null, ?int $employeeId = null): array {
    Employee::ensurePhotoSchema();
    self::ensureRelieverColumns();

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

  public static function personnelDeploymentPositions(
    int $agencyId,
    int $buildingId,
    string $from,
    string $to
  ): array {
    self::ensureRelieverColumns();

    if ($agencyId <= 0 || $buildingId <= 0 || trim($from) === '' || trim($to) === '') {
      return [];
    }

    $st = self::pdo()->prepare("
      SELECT DISTINCT
        TRIM(COALESCE(NULLIF(es.position_name, ''), NULLIF(e.position, ''))) AS position_name
      FROM employee_schedules es
      JOIN employees e ON e.id = es.employee_id
      WHERE es.agency_id = ?
        AND es.building_id = ?
        AND es.work_date BETWEEN ? AND ?
        AND (
          es.first_duty_in IS NOT NULL
          OR es.first_duty_out IS NOT NULL
        )
        AND NOT (
          es.reliever_request_id IS NOT NULL
          AND es.reliever_employee_id = es.employee_id
          AND (es.reliever_name IS NULL OR TRIM(es.reliever_name) = '')
        )
      HAVING position_name IS NOT NULL AND position_name <> ''
      ORDER BY position_name ASC
    ");
    $st->execute([$agencyId, $buildingId, $from, $to]);

    return array_values(array_filter(
      array_map(
        static fn(array $row): string => trim((string)($row['position_name'] ?? '')),
        $st->fetchAll()
      ),
      static fn(string $position): bool => $position !== ''
    ));
  }

  public static function personnelDeploymentPositionOptions(
    array $agencyIds,
    string $from,
    string $to
  ): array {
    self::ensureRelieverColumns();

    $agencyIds = array_values(array_unique(array_filter(
      array_map('intval', $agencyIds),
      static fn(int $id): bool => $id > 0
    )));
    if ($agencyIds === [] || trim($from) === '' || trim($to) === '') {
      return [];
    }

    $st = self::pdo()->prepare("
      SELECT DISTINCT
        es.agency_id,
        es.building_id,
        TRIM(COALESCE(NULLIF(es.position_name, ''), NULLIF(e.position, ''))) AS position_name
      FROM employee_schedules es
      JOIN employees e ON e.id = es.employee_id
      WHERE es.agency_id IN (" . implode(',', array_fill(0, count($agencyIds), '?')) . ")
        AND es.work_date BETWEEN ? AND ?
        AND es.building_id IS NOT NULL
        AND (
          es.first_duty_in IS NOT NULL
          OR es.first_duty_out IS NOT NULL
        )
        AND NOT (
          es.reliever_request_id IS NOT NULL
          AND es.reliever_employee_id = es.employee_id
          AND (es.reliever_name IS NULL OR TRIM(es.reliever_name) = '')
        )
      HAVING position_name IS NOT NULL AND position_name <> ''
      ORDER BY es.agency_id ASC, es.building_id ASC, position_name ASC
    ");
    $st->execute(array_merge($agencyIds, [$from, $to]));

    return $st->fetchAll();
  }

  public static function personnelDeploymentRows(
    int $agencyId,
    int $buildingId,
    string $from,
    string $to,
    string $positionName
  ): array {
    self::ensureRelieverColumns();

    $positionName = trim($positionName);
    if ($agencyId <= 0 || $buildingId <= 0 || trim($from) === '' || trim($to) === '' || $positionName === '') {
      return [];
    }

    $st = self::pdo()->prepare("
      SELECT
        es.id,
        es.work_date,
        es.first_duty_in,
        es.first_duty_out,
        es.second_duty_in,
        es.second_duty_out,
        es.remarks,
        ts.time_in AS actual_duty_in,
        ts.time_out AS actual_duty_out,
        COALESCE(ts.validation_status, '') AS actual_validation_status,
        TRIM(COALESCE(NULLIF(es.position_name, ''), NULLIF(e.position, ''))) AS position_name,
        TRIM(CONCAT_WS(' ', NULLIF(e.first_name, ''), NULLIF(e.last_name, ''))) AS scheduled_employee_name,
        CASE
          WHEN es.reliever_approved_at IS NOT NULL
            AND es.reliever_name IS NOT NULL
            AND TRIM(es.reliever_name) <> ''
          THEN 1
          ELSE 0
        END AS is_reliever,
        CASE
          WHEN es.reliever_approved_at IS NOT NULL
            AND es.reliever_name IS NOT NULL
            AND TRIM(es.reliever_name) <> ''
          THEN COALESCE(
            NULLIF(TRIM(CONCAT_WS(' ', NULLIF(re.first_name, ''), NULLIF(re.last_name, ''))), ''),
            NULLIF(TRIM(es.reliever_name), '')
          )
          ELSE TRIM(CONCAT_WS(' ', NULLIF(e.first_name, ''), NULLIF(e.last_name, '')))
        END AS employee_on_duty,
        CASE
          WHEN es.reliever_approved_at IS NOT NULL
            AND es.reliever_name IS NOT NULL
            AND TRIM(es.reliever_name) <> ''
          THEN COALESCE(NULLIF(TRIM(re.position), ''), 'Reliever')
          ELSE ''
        END AS reliever_position
      FROM employee_schedules es
      JOIN employees e ON e.id = es.employee_id
      LEFT JOIN employees re ON re.id = es.reliever_employee_id
      LEFT JOIN timesheets ts ON ts.id = (
        SELECT ts2.id
        FROM timesheets ts2
        WHERE ts2.employee_id = CASE
            WHEN es.reliever_approved_at IS NOT NULL
              AND es.reliever_name IS NOT NULL
              AND TRIM(es.reliever_name) <> ''
            THEN re.id
            ELSE e.id
          END
          AND ts2.work_date = es.work_date
          AND (ts2.building_id = es.building_id OR ts2.building_id IS NULL)
        ORDER BY
          CASE WHEN ts2.building_id = es.building_id THEN 0 ELSE 1 END,
          CASE COALESCE(ts2.validation_status, 'valid')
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
      WHERE es.agency_id = ?
        AND es.building_id = ?
        AND es.work_date BETWEEN ? AND ?
        AND LOWER(TRIM(COALESCE(NULLIF(es.position_name, ''), NULLIF(e.position, '')))) = LOWER(?)
        AND (
          es.first_duty_in IS NOT NULL
          OR es.first_duty_out IS NOT NULL
        )
        AND NOT (
          es.reliever_request_id IS NOT NULL
          AND es.reliever_employee_id = es.employee_id
          AND (es.reliever_name IS NULL OR TRIM(es.reliever_name) = '')
        )
      ORDER BY es.work_date ASC, e.last_name ASC, e.first_name ASC, es.id ASC
    ");
    $st->execute([$agencyId, $buildingId, $from, $to, $positionName]);

    return $st->fetchAll();
  }

  public static function find(int $id): ?array {
    Employee::ensurePhotoSchema();
    self::ensureRelieverColumns();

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
    self::ensureRelieverColumns();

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

  public static function ensureSchema(): void {
    self::ensureRelieverColumns();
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
    if (!$existing || !self::rowHasDutyScheduleData($existing)) {
      return 0;
    }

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

    $remainingDutyMinutes = self::remainingDutyMinutesForOvertime($workDate, $existing);
    if ($remainingDutyMinutes <= 0) {
      return 0;
    }

    $overtimeMinutes = self::scheduleSegmentMinutes($workDate, $overtimeIn, $overtimeOut);
    if ($overtimeMinutes <= 0) {
      return 0;
    }

    if ($overtimeMinutes > $remainingDutyMinutes) {
      $overtimeOut = self::addMinutesToTime($overtimeIn, $remainingDutyMinutes);
      if ($overtimeOut === null || $overtimeOut === $overtimeIn) {
        return 0;
      }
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

  private static function remainingDutyMinutesForOvertime(string $workDate, ?array $schedule): int {
    $maxDutyMinutes = self::maxDutyMinutes();
    if ($maxDutyMinutes <= 0) {
      return PHP_INT_MAX;
    }

    return max(0, $maxDutyMinutes - self::regularDutyMinutes($workDate, $schedule));
  }

  private static function regularDutyMinutes(string $workDate, ?array $schedule): int {
    if (!$schedule) {
      return 0;
    }

    $firstIn = self::normalizeTimeOrNull($schedule['first_duty_in'] ?? null);
    $firstOut = self::normalizeTimeOrNull($schedule['first_duty_out'] ?? null);
    $secondIn = self::normalizeTimeOrNull($schedule['second_duty_in'] ?? null);
    $secondOut = self::normalizeTimeOrNull($schedule['second_duty_out'] ?? null);

    if ($firstIn !== null && $firstOut === null && $secondIn === null && $secondOut !== null) {
      return self::scheduleSegmentMinutes($workDate, $firstIn, $secondOut);
    }

    return self::scheduleSegmentMinutes($workDate, $firstIn, $firstOut)
      + self::scheduleSegmentMinutes($workDate, $secondIn, $secondOut);
  }

  private static function scheduleSegmentMinutes(string $workDate, ?string $startTime, ?string $endTime): int {
    if ($startTime === null || $endTime === null) {
      return 0;
    }

    $startTs = strtotime($workDate . ' ' . $startTime . ':00');
    $endTs = strtotime($workDate . ' ' . $endTime . ':00');
    if ($startTs === false || $endTs === false) {
      return 0;
    }

    if ($endTs <= $startTs) {
      $endTs = strtotime('+1 day', $endTs);
    }

    if ($endTs === false || $endTs <= $startTs) {
      return 0;
    }

    return max(0, (int)round(($endTs - $startTs) / 60));
  }

  private static function maxDutyMinutes(): int {
    $hours = (float)Config::get('payroll.period.max_duty_hours', 16);
    return $hours > 0 ? (int)round($hours * 60) : 0;
  }

  public static function create(array $data): int {
    self::ensureRelieverColumns();

    $d = self::normalizePayload($data);

    $st = self::pdo()->prepare("
      INSERT INTO employee_schedules (
        agency_id,
        building_id,
        employee_id,
        position_id,
        position_name,
        daily_rate,
        hourly_rate,
        pc_from,
        pc_to,
        work_date,
        first_duty_in,
        first_duty_out,
        second_duty_in,
        second_duty_out,
        overtime_in,
        overtime_out,
        remarks,
        created_at,
        updated_at
      ) VALUES (
        ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW()
      )
    ");

    $st->execute([
      $d['agency_id'],
      $d['building_id'],
      $d['employee_id'],
      $d['position_id'],
      $d['position_name'],
      $d['daily_rate'],
      $d['hourly_rate'],
      $d['pc_from'],
      $d['pc_to'],
      $d['work_date'],
      $d['first_duty_in'],
      $d['first_duty_out'],
      $d['second_duty_in'],
      $d['second_duty_out'],
      $d['overtime_in'],
      $d['overtime_out'],
      $d['remarks'],
    ]);

    return (int) self::pdo()->lastInsertId();
  }

  public static function update(int $id, array $data): void {
    self::ensureRelieverColumns();

    $d = self::normalizePayload($data);

    $st = self::pdo()->prepare("
      UPDATE employee_schedules
      SET
        agency_id = ?,
        building_id = ?,
        employee_id = ?,
        position_id = ?,
        position_name = ?,
        daily_rate = ?,
        hourly_rate = ?,
        pc_from = ?,
        pc_to = ?,
        work_date = ?,
        first_duty_in = ?,
        first_duty_out = ?,
        second_duty_in = ?,
        second_duty_out = ?,
        overtime_in = ?,
        overtime_out = ?,
        remarks = ?,
        updated_at = NOW()
      WHERE id = ?
    ");

    $st->execute([
      $d['agency_id'],
      $d['building_id'],
      $d['employee_id'],
      $d['position_id'],
      $d['position_name'],
      $d['daily_rate'],
      $d['hourly_rate'],
      $d['pc_from'],
      $d['pc_to'],
      $d['work_date'],
      $d['first_duty_in'],
      $d['first_duty_out'],
      $d['second_duty_in'],
      $d['second_duty_out'],
      $d['overtime_in'],
      $d['overtime_out'],
      $d['remarks'],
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

  public static function scheduleSummaryByAgency(int $agencyId, ?string $from = null, ?string $to = null, ?int $buildingId = null): array {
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

    if ($buildingId !== null && $buildingId > 0) {
      $sql .= " AND building_id = ? ";
      $params[] = $buildingId;
    }

    $st = self::pdo()->prepare($sql);
    $st->execute($params);
    $row = $st->fetch() ?: [];

    return [
      'total_rows' => (int)($row['total_rows'] ?? 0),
      'total_employees' => (int)($row['total_employees'] ?? 0),
    ];
  }

  public static function hasDutySchedule(int $employeeId, string $workDate, ?int $agencyId = null): bool {
    $employeeId = (int)$employeeId;
    $agencyId = (int)($agencyId ?? 0);
    $workDate = self::normalizeDateOrNull($workDate);

    if ($employeeId <= 0 || $workDate === null) {
      return false;
    }

    $agencySql = '';
    $params = [$employeeId, $workDate];
    if ($agencyId > 0) {
      $agencySql = ' AND agency_id = ?';
      $params[] = $agencyId;
    }

    $st = self::pdo()->prepare("
      SELECT 1
      FROM employee_schedules
      WHERE employee_id = ?
        AND work_date = ?
        {$agencySql}
        AND (
          first_duty_in IS NOT NULL
          OR first_duty_out IS NOT NULL
          OR second_duty_in IS NOT NULL
          OR second_duty_out IS NOT NULL
        )
      LIMIT 1
    ");
    $st->execute($params);

    return (bool)$st->fetchColumn();
  }

  public static function hasAnySchedule(int $employeeId, string $workDate): bool {
    $employeeId = (int)$employeeId;
    $workDate = self::normalizeDateOrNull($workDate);

    if ($employeeId <= 0 || $workDate === null) {
      return false;
    }

    return self::rowHasAnyScheduleData(self::findByEmployeeDate($employeeId, $workDate));
  }

  public static function applyApprovedReliever(
    int $employeeId,
    int $agencyId,
    string $dutyDate,
    int $relieverEmployeeId,
    string $relieverName,
    string $relieverContact,
    int $requestId
  ): int {
    self::ensureRelieverColumns();

    $employeeId = (int)$employeeId;
    $agencyId = (int)$agencyId;
    $relieverEmployeeId = (int)$relieverEmployeeId;
    $dutyDate = self::normalizeDateOrNull($dutyDate);
    $relieverName = trim($relieverName);
    $relieverContact = trim($relieverContact);
    $requestId = (int)$requestId;

    if ($employeeId <= 0 || $agencyId <= 0 || $dutyDate === null || $relieverName === '') {
      return 0;
    }

    $existing = self::findByEmployeeDate($employeeId, $dutyDate);
    if (!$existing || !self::rowHasDutyScheduleData($existing)) {
      return 0;
    }

    $st = self::pdo()->prepare("
      UPDATE employee_schedules
      SET
        reliever_request_id = ?,
        reliever_employee_id = ?,
        reliever_name = ?,
        reliever_contact = ?,
        reliever_approved_at = NOW(),
        updated_at = NOW()
      WHERE id = ?
    ");
    $st->execute([
      $requestId > 0 ? $requestId : null,
      $relieverEmployeeId > 0 ? $relieverEmployeeId : null,
      $relieverName,
      $relieverContact !== '' ? $relieverContact : null,
      (int)$existing['id'],
    ]);

    self::applyRelieverScheduleForPayroll($existing, $relieverEmployeeId, $requestId);

    return (int)$existing['id'];
  }

  private static function applyRelieverScheduleForPayroll(array $coveredSchedule, int $relieverEmployeeId, int $requestId): int {
    $relieverEmployeeId = (int)$relieverEmployeeId;
    $coveredEmployeeId = (int)($coveredSchedule['employee_id'] ?? 0);
    $agencyId = (int)($coveredSchedule['agency_id'] ?? 0);
    $dutyDate = self::normalizeDateOrNull((string)($coveredSchedule['work_date'] ?? ''));

    if ($relieverEmployeeId <= 0 || $coveredEmployeeId <= 0 || $relieverEmployeeId === $coveredEmployeeId || $agencyId <= 0 || $dutyDate === null) {
      return 0;
    }

    $relieverContext = self::employeeScheduleContext($relieverEmployeeId);
    if (!$relieverContext || (int)($relieverContext['agency_id'] ?? 0) !== $agencyId) {
      return 0;
    }

    $existing = self::findByEmployeeDate($relieverEmployeeId, $dutyDate);
    if ($existing && self::rowHasAnyScheduleData($existing)) {
      return 0;
    }

    $values = [
      'agency_id' => $agencyId,
      'building_id' => !empty($coveredSchedule['building_id']) ? (int)$coveredSchedule['building_id'] : null,
      'employee_id' => $relieverEmployeeId,
      'position_id' => self::nullableInt($coveredSchedule['position_id'] ?? null),
      'position_name' => self::nullableText($coveredSchedule['position_name'] ?? null),
      'daily_rate' => self::nullableRate($coveredSchedule['daily_rate'] ?? null),
      'hourly_rate' => self::nullableRate($coveredSchedule['hourly_rate'] ?? null),
      'pc_from' => self::normalizeDateOrNull((string)($coveredSchedule['pc_from'] ?? '')) ?? $dutyDate,
      'pc_to' => self::normalizeDateOrNull((string)($coveredSchedule['pc_to'] ?? '')) ?? $dutyDate,
      'work_date' => $dutyDate,
      'first_duty_in' => self::normalizeTimeOrNull($coveredSchedule['first_duty_in'] ?? null),
      'first_duty_out' => self::normalizeTimeOrNull($coveredSchedule['first_duty_out'] ?? null),
      'second_duty_in' => self::normalizeTimeOrNull($coveredSchedule['second_duty_in'] ?? null),
      'second_duty_out' => self::normalizeTimeOrNull($coveredSchedule['second_duty_out'] ?? null),
      'overtime_in' => self::normalizeTimeOrNull($coveredSchedule['overtime_in'] ?? null),
      'overtime_out' => self::normalizeTimeOrNull($coveredSchedule['overtime_out'] ?? null),
      'reliever_request_id' => $requestId > 0 ? $requestId : null,
      'reliever_employee_id' => $relieverEmployeeId,
    ];

    if ($existing) {
      $st = self::pdo()->prepare("
        UPDATE employee_schedules
        SET
          agency_id = ?,
          building_id = ?,
          position_id = ?,
          position_name = ?,
          daily_rate = ?,
          hourly_rate = ?,
          pc_from = ?,
          pc_to = ?,
          first_duty_in = ?,
          first_duty_out = ?,
          second_duty_in = ?,
          second_duty_out = ?,
          overtime_in = ?,
          overtime_out = ?,
          reliever_request_id = ?,
          reliever_employee_id = ?,
          reliever_approved_at = NOW(),
          updated_at = NOW()
        WHERE id = ?
      ");
      $st->execute([
        $values['agency_id'],
        $values['building_id'],
        $values['position_id'],
        $values['position_name'],
        $values['daily_rate'],
        $values['hourly_rate'],
        $values['pc_from'],
        $values['pc_to'],
        $values['first_duty_in'],
        $values['first_duty_out'],
        $values['second_duty_in'],
        $values['second_duty_out'],
        $values['overtime_in'],
        $values['overtime_out'],
        $values['reliever_request_id'],
        $values['reliever_employee_id'],
        (int)$existing['id'],
      ]);

      return (int)$existing['id'];
    }

    $st = self::pdo()->prepare("
      INSERT INTO employee_schedules (
        agency_id,
        building_id,
        employee_id,
        position_id,
        position_name,
        daily_rate,
        hourly_rate,
        pc_from,
        pc_to,
        work_date,
        first_duty_in,
        first_duty_out,
        second_duty_in,
        second_duty_out,
        overtime_in,
        overtime_out,
        reliever_request_id,
        reliever_employee_id,
        reliever_approved_at,
        created_at,
        updated_at
      ) VALUES (
        ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW(), NOW()
      )
    ");
    $st->execute([
      $values['agency_id'],
      $values['building_id'],
      $values['employee_id'],
      $values['position_id'],
      $values['position_name'],
      $values['daily_rate'],
      $values['hourly_rate'],
      $values['pc_from'],
      $values['pc_to'],
      $values['work_date'],
      $values['first_duty_in'],
      $values['first_duty_out'],
      $values['second_duty_in'],
      $values['second_duty_out'],
      $values['overtime_in'],
      $values['overtime_out'],
      $values['reliever_request_id'],
      $values['reliever_employee_id'],
    ]);

    return (int)self::pdo()->lastInsertId();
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

  public static function applyApprovedDayOffSwap(
    int $employeeId,
    int $agencyId,
    string $currentRestDate,
    string $newRestDate
  ): int {
    $employeeId = (int)$employeeId;
    $agencyId = (int)$agencyId;
    $currentRestDate = self::normalizeDateOrNull($currentRestDate);
    $newRestDate = self::normalizeDateOrNull($newRestDate);

    if ($employeeId <= 0 || $currentRestDate === null || $newRestDate === null || $currentRestDate === $newRestDate) {
      return 0;
    }

    $currentRow = self::findByEmployeeDate($employeeId, $currentRestDate);
    $newRow = self::findByEmployeeDate($employeeId, $newRestDate);
    $ctx = self::employeeScheduleContext($employeeId);

    if (!$newRow || !self::rowHasDutyScheduleData($newRow)) {
      return 0;
    }

    $effectiveAgencyId = $agencyId > 0
      ? $agencyId
      : (int)($newRow['agency_id'] ?? ($currentRow['agency_id'] ?? ($ctx['agency_id'] ?? 0)));

    if ($effectiveAgencyId <= 0) {
      return 0;
    }

    $buildingId = self::nullableInt($newRow['building_id'] ?? ($currentRow['building_id'] ?? ($ctx['building_id'] ?? null)));
    $pcFrom = self::normalizeDateOrNull($newRow['pc_from'] ?? ($currentRow['pc_from'] ?? $currentRestDate)) ?? $currentRestDate;
    $pcTo = self::normalizeDateOrNull($newRow['pc_to'] ?? ($currentRow['pc_to'] ?? $newRestDate)) ?? $newRestDate;

    $pdo = self::pdo();
    $pdo->beginTransaction();

    try {
      $upsertDuty = $pdo->prepare("
        INSERT INTO employee_schedules (
          agency_id,
          building_id,
          employee_id,
          position_id,
          position_name,
          daily_rate,
          hourly_rate,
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
          ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW()
        )
        ON DUPLICATE KEY UPDATE
          agency_id = VALUES(agency_id),
          building_id = VALUES(building_id),
          position_id = VALUES(position_id),
          position_name = VALUES(position_name),
          daily_rate = VALUES(daily_rate),
          hourly_rate = VALUES(hourly_rate),
          pc_from = VALUES(pc_from),
          pc_to = VALUES(pc_to),
          first_duty_in = VALUES(first_duty_in),
          first_duty_out = VALUES(first_duty_out),
          second_duty_in = VALUES(second_duty_in),
          second_duty_out = VALUES(second_duty_out),
          overtime_in = VALUES(overtime_in),
          overtime_out = VALUES(overtime_out),
          updated_at = NOW()
      ");
      $upsertDuty->execute([
        $effectiveAgencyId,
        $buildingId,
        $employeeId,
        self::nullableInt($newRow['position_id'] ?? null),
        self::nullableText($newRow['position_name'] ?? null),
        self::nullableRate($newRow['daily_rate'] ?? null),
        self::nullableRate($newRow['hourly_rate'] ?? null),
        $pcFrom,
        $pcTo,
        $currentRestDate,
        self::normalizeTimeOrNull($newRow['first_duty_in'] ?? null),
        self::normalizeTimeOrNull($newRow['first_duty_out'] ?? null),
        self::normalizeTimeOrNull($newRow['second_duty_in'] ?? null),
        self::normalizeTimeOrNull($newRow['second_duty_out'] ?? null),
        self::normalizeTimeOrNull($newRow['overtime_in'] ?? null),
        self::normalizeTimeOrNull($newRow['overtime_out'] ?? null),
      ]);

      $upsertRest = $pdo->prepare("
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
          building_id = VALUES(building_id),
          pc_from = VALUES(pc_from),
          pc_to = VALUES(pc_to),
          first_duty_in = NULL,
          first_duty_out = NULL,
          second_duty_in = NULL,
          second_duty_out = NULL,
          overtime_in = NULL,
          overtime_out = NULL,
          updated_at = NOW()
      ");
      $upsertRest->execute([
        $effectiveAgencyId,
        $buildingId,
        $employeeId,
        $pcFrom,
        $pcTo,
        $newRestDate,
      ]);

      $pdo->commit();
    } catch (\Throwable $e) {
      if ($pdo->inTransaction()) {
        $pdo->rollBack();
      }
      throw $e;
    }

    $row = self::findByEmployeeDate($employeeId, $newRestDate);
    return (int)($row['id'] ?? 0);
  }

  private static function normalizePayload(array $data): array {
    return [
      'agency_id' => (int)($data['agency_id'] ?? 0),
      'building_id' => self::nullableInt($data['building_id'] ?? null),
      'employee_id' => (int)($data['employee_id'] ?? 0),
      'position_id' => self::nullableInt($data['position_id'] ?? null),
      'position_name' => self::nullableText($data['position_name'] ?? null),
      'daily_rate' => self::nullableRate($data['daily_rate'] ?? null),
      'hourly_rate' => self::nullableRate($data['hourly_rate'] ?? null),
      'pc_from' => self::normalizeDateOrNull($data['pc_from'] ?? null),
      'pc_to' => self::normalizeDateOrNull($data['pc_to'] ?? null),
      'work_date' => self::normalizeDate($data['work_date'] ?? ''),
      'first_duty_in' => self::normalizeTimeOrNull($data['first_duty_in'] ?? null),
      'first_duty_out' => self::normalizeTimeOrNull($data['first_duty_out'] ?? null),
      'second_duty_in' => self::normalizeTimeOrNull($data['second_duty_in'] ?? null),
      'second_duty_out' => self::normalizeTimeOrNull($data['second_duty_out'] ?? null),
      'overtime_in' => self::normalizeTimeOrNull($data['overtime_in'] ?? null),
      'overtime_out' => self::normalizeTimeOrNull($data['overtime_out'] ?? null),
      'remarks' => self::nullableText($data['remarks'] ?? null),
    ];
  }

  private static function nullableText($value): ?string {
    if ($value === null) {
      return null;
    }

    $value = trim((string)$value);
    return $value !== '' ? $value : null;
  }

  private static function nullableInt($value): ?int {
    if ($value === null || $value === '') {
      return null;
    }

    $intVal = (int)$value;
    return $intVal > 0 ? $intVal : null;
  }

  private static function nullableRate($value): ?float {
    if ($value === null || $value === '') {
      return null;
    }

    return max(0.0, (float)$value);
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

  private static function ensureRelieverColumns(): void {
    if (self::$relieverColumnsReady) {
      return;
    }

    $pdo = self::pdo();
    $columns = [
      'position_id' => "ALTER TABLE employee_schedules ADD COLUMN position_id int(11) DEFAULT NULL AFTER employee_id",
      'position_name' => "ALTER TABLE employee_schedules ADD COLUMN position_name varchar(120) DEFAULT NULL AFTER position_id",
      'daily_rate' => "ALTER TABLE employee_schedules ADD COLUMN daily_rate decimal(18,13) DEFAULT NULL AFTER position_name",
      'hourly_rate' => "ALTER TABLE employee_schedules ADD COLUMN hourly_rate decimal(18,13) DEFAULT NULL AFTER daily_rate",
      'reliever_request_id' => "ALTER TABLE employee_schedules ADD COLUMN reliever_request_id int(11) DEFAULT NULL AFTER overtime_out",
      'reliever_employee_id' => "ALTER TABLE employee_schedules ADD COLUMN reliever_employee_id int(11) DEFAULT NULL AFTER reliever_request_id",
      'reliever_name' => "ALTER TABLE employee_schedules ADD COLUMN reliever_name varchar(255) DEFAULT NULL AFTER reliever_employee_id",
      'reliever_contact' => "ALTER TABLE employee_schedules ADD COLUMN reliever_contact varchar(255) DEFAULT NULL AFTER reliever_name",
      'reliever_approved_at' => "ALTER TABLE employee_schedules ADD COLUMN reliever_approved_at datetime DEFAULT NULL AFTER reliever_contact",
      'remarks' => "ALTER TABLE employee_schedules ADD COLUMN remarks text DEFAULT NULL AFTER reliever_approved_at",
    ];

    foreach ($columns as $column => $alterSql) {
      $st = $pdo->query("SHOW COLUMNS FROM employee_schedules LIKE " . $pdo->quote($column));
      if ($st && $st->fetch()) {
        continue;
      }

      $pdo->exec($alterSql);
    }

    $pdo->exec("
      UPDATE employee_schedules es
      JOIN employees e ON e.id = es.employee_id
      SET
        es.position_name = COALESCE(NULLIF(TRIM(es.position_name), ''), NULLIF(TRIM(e.position), '')),
        es.position_id = COALESCE(es.position_id, (
          SELECT p.id
          FROM payroll_positions p
          WHERE p.is_active = 1
            AND LOWER(TRIM(p.position_name)) = LOWER(TRIM(COALESCE(NULLIF(es.position_name, ''), e.position)))
            AND (p.agency_id = es.agency_id OR p.agency_id IS NULL)
          ORDER BY CASE WHEN p.agency_id = es.agency_id THEN 0 ELSE 1 END, p.id DESC
          LIMIT 1
        )),
        es.daily_rate = COALESCE(es.daily_rate, (
          SELECT CASE
            WHEN p.monthly_salary > 0 THEN
              (p.monthly_salary * 12) /
              CASE
                WHEN MOD(YEAR(es.work_date), 400) = 0
                  OR (MOD(YEAR(es.work_date), 4) = 0 AND MOD(YEAR(es.work_date), 100) <> 0)
                THEN 314
                ELSE 313
              END
            ELSE p.daily_rate
          END
          FROM payroll_positions p
          WHERE p.is_active = 1
            AND LOWER(TRIM(p.position_name)) = LOWER(TRIM(COALESCE(NULLIF(es.position_name, ''), e.position)))
            AND (p.agency_id = es.agency_id OR p.agency_id IS NULL)
          ORDER BY CASE WHEN p.agency_id = es.agency_id THEN 0 ELSE 1 END, p.id DESC
          LIMIT 1
        )),
        es.hourly_rate = COALESCE(es.hourly_rate, (
          SELECT CASE
            WHEN p.monthly_salary > 0 AND p.regular_hours_per_day > 0 THEN
              ((p.monthly_salary * 12) /
              CASE
                WHEN MOD(YEAR(es.work_date), 400) = 0
                  OR (MOD(YEAR(es.work_date), 4) = 0 AND MOD(YEAR(es.work_date), 100) <> 0)
                THEN 314
                ELSE 313
              END) / p.regular_hours_per_day
            ELSE p.hourly_rate
          END
          FROM payroll_positions p
          WHERE p.is_active = 1
            AND LOWER(TRIM(p.position_name)) = LOWER(TRIM(COALESCE(NULLIF(es.position_name, ''), e.position)))
            AND (p.agency_id = es.agency_id OR p.agency_id IS NULL)
          ORDER BY CASE WHEN p.agency_id = es.agency_id THEN 0 ELSE 1 END, p.id DESC
          LIMIT 1
        ))
      WHERE
        es.position_name IS NULL
        OR TRIM(es.position_name) = ''
        OR es.position_id IS NULL
        OR es.daily_rate IS NULL
        OR es.hourly_rate IS NULL
    ");

    self::$relieverColumnsReady = true;
  }

  private static function rowHasDutyScheduleData(?array $row): bool {
    if (!$row) {
      return false;
    }

    foreach ([
      'first_duty_in',
      'first_duty_out',
      'second_duty_in',
      'second_duty_out',
    ] as $field) {
      if (trim((string)($row[$field] ?? '')) !== '') {
        return true;
      }
    }

    return false;
  }

  private static function rowHasAnyScheduleData(?array $row): bool {
    if (!$row) {
      return false;
    }

    foreach ([
      'first_duty_in',
      'first_duty_out',
      'second_duty_in',
      'second_duty_out',
      'overtime_in',
      'overtime_out',
    ] as $field) {
      if (trim((string)($row[$field] ?? '')) !== '') {
        return true;
      }
    }

    return false;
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
