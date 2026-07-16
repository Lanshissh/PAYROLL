<?php
namespace App\Models;

final class OvertimeRequest extends BaseModel {
  private static bool $payrollVoucherColumnReady = false;


  public static function upsertFromTimesheet(array $ts): void {
    $timesheetId = (int)($ts['id'] ?? 0);
    $employeeId  = (int)($ts['employee_id'] ?? 0);
    $agencyId    = (int)($ts['agency_id'] ?? 0);
    $workDate    = (string)($ts['work_date'] ?? '');
    $minutesOt   = (int)($ts['minutes_ot'] ?? 0);

    if ($timesheetId <= 0 || $employeeId <= 0 || $agencyId <= 0 || $workDate === '') {
      return;
    }

    $pdo = self::pdo();

    $st = $pdo->prepare("SELECT id, status, minutes_ot, approved_minutes
      FROM overtime_requests
      WHERE timesheet_id=? LIMIT 1");
    $st->execute([$timesheetId]);
    $existing = $st->fetch();

    if ($minutesOt <= 0) {
      if ($existing) {
        $status = (string)($existing['status'] ?? '');
        $approvedMinutes = (int)($existing['approved_minutes'] ?? 0);

        if ($status === 'approved' && $approvedMinutes > 0) {
          $up = $pdo->prepare("UPDATE overtime_requests
            SET minutes_ot=0,
                approved_minutes=0,
                status='pending_bu_head',
                needs_recheck=1,
                updated_at=NOW()
            WHERE timesheet_id=?");
          $up->execute([$timesheetId]);
        } else {
          $del = $pdo->prepare("DELETE FROM overtime_requests WHERE timesheet_id=?");
          $del->execute([$timesheetId]);
        }
      }

      Timesheet::syncApprovedOvertime($timesheetId, 0);
      return;
    }

    $importedScheduleRequest = self::findImportedScheduleRequest($employeeId, $agencyId, $workDate);
    if ($importedScheduleRequest) {
      if ($existing) {
        $del = $pdo->prepare("DELETE FROM overtime_requests WHERE timesheet_id=?");
        $del->execute([$timesheetId]);
      }

      $importedApprovedMinutes = 0;
      if ((string)($importedScheduleRequest['status'] ?? '') === 'approved') {
        $importedApprovedMinutes = min(
          $minutesOt,
          max(0, (int)($importedScheduleRequest['approved_minutes'] ?? 0))
        );
      }

      Timesheet::syncApprovedOvertime($timesheetId, $importedApprovedMinutes);
      return;
    }

    $approvedManualRequest = self::findApprovedManualRequestForEmployeeDate($employeeId, $agencyId, $workDate);
    if ($approvedManualRequest) {
      if ($existing) {
        $del = $pdo->prepare("DELETE FROM overtime_requests WHERE timesheet_id=?");
        $del->execute([$timesheetId]);
      }

      $manualApprovedMinutes = min(
        $minutesOt,
        max(0, (int)($approvedManualRequest['approved_minutes'] ?? 0))
      );

      Timesheet::syncApprovedOvertime($timesheetId, $manualApprovedMinutes);
      return;
    }

    $approvedSchedule = self::approvedScheduleForOvertime($employeeId, $agencyId, $workDate);
    if ($approvedSchedule) {
      $reviewedBy = (int)($approvedSchedule['reviewed_by'] ?? 0);
      $approvalRemarks = trim((string)($approvedSchedule['approval_remarks'] ?? ''));
      if ($approvalRemarks === '') {
        $approvalRemarks = 'Approved with the finalized schedule period.';
      }

      if (!$existing) {
        $ins = $pdo->prepare("INSERT INTO overtime_requests
          (timesheet_id, employee_id, agency_id, work_date, minutes_ot, approved_minutes, status, needs_recheck, reviewed_by, reviewed_at, remarks, created_at, updated_at)
          VALUES (?,?,?,?,?,?,'approved',0,?,NOW(),?,NOW(),NOW())");
        $ins->execute([
          $timesheetId,
          $employeeId,
          $agencyId,
          $workDate,
          $minutesOt,
          $minutesOt,
          $reviewedBy > 0 ? $reviewedBy : null,
          $approvalRemarks,
        ]);
      } else {
        $up = $pdo->prepare("UPDATE overtime_requests
          SET minutes_ot = ?,
              approved_minutes = ?,
              status = 'approved',
              reviewed_by = ?,
              reviewed_at = NOW(),
              remarks = ?,
              needs_recheck = 0,
              updated_at = NOW()
          WHERE timesheet_id = ?");
        $up->execute([
          $minutesOt,
          $minutesOt,
          $reviewedBy > 0 ? $reviewedBy : null,
          $approvalRemarks,
          $timesheetId,
        ]);
      }

      Timesheet::syncApprovedOvertime($timesheetId, $minutesOt);
      return;
    }

    if (!$existing) {
      $ins = $pdo->prepare("INSERT INTO overtime_requests
        (timesheet_id, employee_id, agency_id, work_date, minutes_ot, approved_minutes, status, needs_recheck, created_at, updated_at)
        VALUES (?,?,?,?,?,0,'pending_bu_head',0,NOW(),NOW())");
      $ins->execute([$timesheetId, $employeeId, $agencyId, $workDate, $minutesOt]);
      Timesheet::syncApprovedOvertime($timesheetId, 0);
      return;
    }

    $status = (string)($existing['status'] ?? '');

    if ($status === 'approved') {
      $approvedMinutes = (int)($existing['approved_minutes'] ?? 0);

      if ($minutesOt !== $approvedMinutes) {
        if ($approvedMinutes > $minutesOt) {
          $up = $pdo->prepare("UPDATE overtime_requests
            SET minutes_ot=?, approved_minutes=?, needs_recheck=0, updated_at=NOW()
            WHERE timesheet_id=?");
          $up->execute([$minutesOt, $minutesOt, $timesheetId]);
          Timesheet::syncApprovedOvertime($timesheetId, $minutesOt);
          return;
        }

        $up = $pdo->prepare("UPDATE overtime_requests
          SET minutes_ot=?, status='pending_bu_head', needs_recheck=1, updated_at=NOW()
          WHERE timesheet_id=?");
        $up->execute([$minutesOt, $timesheetId]);
        Timesheet::syncApprovedOvertime($timesheetId, 0);
      } else {
        $up = $pdo->prepare("UPDATE overtime_requests
          SET minutes_ot=?, needs_recheck=0, updated_at=NOW()
          WHERE timesheet_id=?");
        $up->execute([$minutesOt, $timesheetId]);
        Timesheet::syncApprovedOvertime($timesheetId, $approvedMinutes);
      }
      return;
    }

    $up = $pdo->prepare("UPDATE overtime_requests
      SET minutes_ot=?, status='pending_bu_head', needs_recheck=0, updated_at=NOW()
      WHERE timesheet_id=?");
    $up->execute([$minutesOt, $timesheetId]);
    Timesheet::syncApprovedOvertime($timesheetId, 0);
  }

  private static function approvedImportedScheduleMinutes(int $employeeId, int $agencyId, string $workDate, int $minutesOt): int {
    if ($minutesOt <= 0) {
      return 0;
    }

    $imported = self::findImportedScheduleRequest($employeeId, $agencyId, $workDate);
    if (!$imported || (string)($imported['status'] ?? '') !== 'approved') {
      return 0;
    }

    $approved = max(0, (int)($imported['approved_minutes'] ?? 0));
    if ($approved <= 0) {
      return 0;
    }

    return min($minutesOt, $approved);
  }

  public static function createEmployeeRequest(array $data): int {
    $employeeId = (int)($data['employee_id'] ?? 0);
    $workDate   = trim((string)($data['work_date'] ?? ''));
    $startTime  = trim((string)($data['start_time'] ?? ''));
    $endTime    = trim((string)($data['end_time'] ?? ''));
    $minutes    = (int)($data['minutes'] ?? 0);
    $reason     = trim((string)($data['reason'] ?? ''));

    if ($minutes <= 0 && $startTime !== '' && $endTime !== '') {
      $minutes = self::calculateMinutesBetweenTimes($startTime, $endTime);
    }

    if ($employeeId <= 0 || $workDate === '' || $startTime === '' || $endTime === '' || $minutes <= 0) {
      return 0;
    }

    $pdo = self::pdo();
    $agencyId = null;
    $stEmp = $pdo->prepare("SELECT agency_id FROM employees WHERE id=? LIMIT 1");
    $stEmp->execute([$employeeId]);
    $emp = $stEmp->fetch();
    if ($emp) {
      $agencyId = isset($emp['agency_id']) ? (int)$emp['agency_id'] : null;
    }

    if (($agencyId ?? 0) <= 0) {
      return 0;
    }

    $startKey = self::normalizeTimeForSyntheticKey($startTime);
    $endKey = self::normalizeTimeForSyntheticKey($endTime);
    if ($startKey === '' || $endKey === '') {
      return 0;
    }

    $syntheticTimesheetId = self::makeSyntheticManualOvertimeTimesheetId(
      $employeeId,
      (int)($agencyId ?? 0),
      $workDate,
      $startKey,
      $endKey
    );

    $stExisting = $pdo->prepare("
      SELECT id, status, minutes_ot, approved_minutes
      FROM overtime_requests
      WHERE timesheet_id = ?
        OR (
          employee_id = ?
          AND agency_id = ?
          AND work_date = ?
          AND start_time IS NOT NULL
          AND end_time IS NOT NULL
          AND TIME_FORMAT(start_time, '%H:%i') = ?
          AND TIME_FORMAT(end_time, '%H:%i') = ?
          AND COALESCE(reason, '') <> 'Imported from scheduling template'
        )
      ORDER BY
        CASE WHEN timesheet_id = ? THEN 0 ELSE 1 END ASC,
        id DESC
      LIMIT 1
    ");
    $stExisting->execute([
      $syntheticTimesheetId,
      $employeeId,
      $agencyId,
      $workDate,
      $startKey,
      $endKey,
      $syntheticTimesheetId,
    ]);
    $existing = $stExisting->fetch();

    if ($existing) {
      $id = (int)($existing['id'] ?? 0);
      $status = (string)($existing['status'] ?? '');
      $existingMinutes = (int)($existing['minutes_ot'] ?? 0);
      $approvedMinutes = (int)($existing['approved_minutes'] ?? 0);

      if ($status === 'approved' && $existingMinutes === $minutes && $approvedMinutes === $minutes) {
        return $id;
      }

      $up = $pdo->prepare("UPDATE overtime_requests
        SET timesheet_id = ?,
            employee_id = ?,
            agency_id = ?,
            work_date = ?,
            minutes_ot = ?,
            approved_minutes = 0,
            status = 'pending_bu_head',
            reviewed_by = NULL,
            reviewed_at = NULL,
            remarks = NULL,
            start_time = ?,
            end_time = ?,
            reason = ?,
            needs_recheck = 0,
            updated_at = NOW()
        WHERE id = ?");
      $up->execute([
        $syntheticTimesheetId,
        $employeeId,
        $agencyId,
        $workDate,
        $minutes,
        $startTime,
        $endTime,
        $reason,
        $id,
      ]);

      return $id;
    }

    $st = $pdo->prepare("INSERT INTO overtime_requests
      (
        timesheet_id,
        employee_id,
        agency_id,
        work_date,
        minutes_ot,
        approved_minutes,
        status,
        needs_recheck,
        remarks,
        start_time,
        end_time,
        reason,
        created_at,
        updated_at
      )
      VALUES
      (?,?,?,?,?,0,'pending_bu_head',0,?,?,?, ?,NOW(),NOW())");

    $st->execute([
      $syntheticTimesheetId,
      $employeeId,
      $agencyId,
      $workDate,
      $minutes,
      null,
      $startTime,
      $endTime,
      $reason
    ]);

    return (int)$pdo->lastInsertId();
  }

  /**
   * Synchronize overtime from scheduling import.
   * Imported OT follows the schedule-period approval, so every import refresh
   * returns the OT row to pending until the schedule is approved again.
   */
  public static function syncFromScheduleImport(
    int $employeeId,
    int $agencyId,
    string $workDate,
    ?string $startTime,
    ?string $endTime,
    ?string $reason = null
  ): int {
    $employeeId = (int)$employeeId;
    $agencyId = (int)$agencyId;
    $workDate = trim($workDate);
    $startTime = $startTime !== null ? trim($startTime) : null;
    $endTime = $endTime !== null ? trim($endTime) : null;
    $reason = trim((string)($reason ?? 'Imported from scheduling template'));

    if ($employeeId <= 0 || $agencyId <= 0 || $workDate === '') {
      return 0;
    }

    $syntheticTimesheetId = self::makeSyntheticScheduleTimesheetId($employeeId, $agencyId, $workDate);

    if ($startTime === '' || $endTime === '' || $startTime === null || $endTime === null) {
      self::deleteImportedScheduleRequests($syntheticTimesheetId);
      return 0;
    }

    $minutes = self::calculateMinutesBetweenTimes($startTime, $endTime);
    if ($minutes <= 0) {
      self::deleteImportedScheduleRequests($syntheticTimesheetId);
      return 0;
    }

    $pdo = self::pdo();

    $st = $pdo->prepare("
      SELECT id, status, approved_minutes
      FROM overtime_requests
      WHERE timesheet_id = ?
      LIMIT 1
    ");
    $st->execute([$syntheticTimesheetId]);
    $existing = $st->fetch();

    if (!$existing) {
      $ins = $pdo->prepare("
        INSERT INTO overtime_requests
        (
          timesheet_id,
          employee_id,
          agency_id,
          work_date,
          minutes_ot,
          approved_minutes,
          status,
          needs_recheck,
          remarks,
          start_time,
          end_time,
          reason,
          created_at,
          updated_at
        )
        VALUES
        (?,?,?,?,?,0,'pending_bu_head',0,?,?,?, ?,NOW(),NOW())
      ");
      $ins->execute([
        $syntheticTimesheetId,
        $employeeId,
        $agencyId,
        $workDate,
        $minutes,
        'Imported from scheduling template',
        $startTime,
        $endTime,
        $reason
      ]);

      return (int)$pdo->lastInsertId();
    }

    $id = (int)($existing['id'] ?? 0);

    $up = $pdo->prepare("
      UPDATE overtime_requests
      SET employee_id = ?,
          agency_id = ?,
          work_date = ?,
          minutes_ot = ?,
          approved_minutes = 0,
          status = 'pending_bu_head',
          reviewed_by = NULL,
          reviewed_at = NULL,
          needs_recheck = 0,
          remarks = ?,
          start_time = ?,
          end_time = ?,
          reason = ?,
          updated_at = NOW()
      WHERE id = ?
    ");
    $up->execute([
      $employeeId,
      $agencyId,
      $workDate,
      $minutes,
      'Imported from scheduling template',
      $startTime,
      $endTime,
      $reason,
      $id
    ]);

    return $id;
  }

  public static function syncAgencyRange(int $agencyId, string $from, string $to): int {
    Timesheet::ensureValidationColumns();

    $pdo = self::pdo();
    $st = $pdo->prepare("SELECT
        t.id,
        t.employee_id,
        t.work_date,
        CASE
          WHEN es.overtime_in IS NOT NULL AND es.overtime_out IS NOT NULL
          THEN GREATEST(COALESCE(t.raw_minutes_ot, 0), COALESCE(t.minutes_ot, 0))
          ELSE 0
        END AS minutes_ot,
        e.agency_id
      FROM timesheets t
      JOIN employees e ON e.id=t.employee_id
      LEFT JOIN employee_schedules es
        ON es.employee_id = t.employee_id
       AND es.agency_id = e.agency_id
       AND es.work_date = t.work_date
      WHERE e.agency_id=? AND t.work_date BETWEEN ? AND ?
      ORDER BY t.work_date ASC");
    $st->execute([$agencyId, $from, $to]);

    $rows = $st->fetchAll();
    $count = 0;

    foreach ($rows as $r) {
      self::upsertFromTimesheet($r);
      if ((int)($r['minutes_ot'] ?? 0) > 0) {
        $count++;
      }
    }
    return $count;
  }

  public static function syncBuildingRange(array $buildingIds, string $from, string $to): int {
    Timesheet::ensureValidationColumns();

    $buildingIds = array_values(array_unique(array_filter(array_map('intval', $buildingIds), fn($id) => $id > 0)));
    if (empty($buildingIds)) {
      return 0;
    }

    $params = array_merge($buildingIds, [$from, $to]);

    $pdo = self::pdo();
    $st = $pdo->prepare("SELECT
        t.id,
        t.employee_id,
        t.work_date,
        CASE
          WHEN es.overtime_in IS NOT NULL AND es.overtime_out IS NOT NULL
          THEN GREATEST(COALESCE(t.raw_minutes_ot, 0), COALESCE(t.minutes_ot, 0))
          ELSE 0
        END AS minutes_ot,
        e.agency_id
      FROM timesheets t
      JOIN employees e ON e.id = t.employee_id
      JOIN agencies a ON a.id = e.agency_id
      LEFT JOIN employee_schedules es
        ON es.employee_id = t.employee_id
       AND es.agency_id = e.agency_id
       AND es.work_date = t.work_date
      WHERE " . Agency::buildingExistsCondition('a', count($buildingIds)) . "
        AND t.work_date BETWEEN ? AND ?
      ORDER BY t.work_date ASC");
    $st->execute($params);

    $rows = $st->fetchAll();
    $count = 0;

    foreach ($rows as $r) {
      self::upsertFromTimesheet($r);
      if ((int)($r['minutes_ot'] ?? 0) > 0) {
        $count++;
      }
    }
    return $count;
  }

  public static function byEmployee(int $employeeId): array {
    $st = self::pdo()->prepare("SELECT otr.*,
        e.employee_no, e.first_name, e.last_name, e.position
      FROM overtime_requests otr
      JOIN employees e ON e.id=otr.employee_id
      WHERE otr.employee_id=?
      ORDER BY otr.work_date DESC, otr.id DESC
      LIMIT 200");
    $st->execute([$employeeId]);
    return $st->fetchAll();
  }

  public static function list(array $opts=[]): array {
    $agencyId = $opts['agency_id'] ?? null;
    $buildingIds = $opts['building_ids'] ?? [];
    $from = $opts['from'] ?? null;
    $to = $opts['to'] ?? null;
    $status = $opts['status'] ?? null;

    $sql = "SELECT otr.*,
        " . self::dutyScheduleExistsSelectSql() . " AS has_duty_schedule,
        e.employee_no, e.first_name, e.last_name, e.position,
        reviewer.name AS reviewed_by_name
      FROM overtime_requests otr
      JOIN employees e ON e.id = otr.employee_id
      LEFT JOIN users reviewer ON reviewer.id = otr.reviewed_by
      JOIN agencies a ON a.id = e.agency_id
      WHERE 1=1";
    $params = [];

    if ($agencyId) {
      $sql .= " AND otr.agency_id=?";
      $params[] = (int)$agencyId;
    }

    $buildingIds = array_values(array_unique(array_filter(array_map('intval', $buildingIds), fn($id) => $id > 0)));
    if (!empty($buildingIds)) {
      $sql .= " AND " . Agency::buildingExistsCondition('a', count($buildingIds));
      $params = array_merge($params, $buildingIds);
    }

    if ($from) {
      $sql .= " AND otr.work_date>=?";
      $params[] = $from;
    }
    if ($to) {
      $sql .= " AND otr.work_date<=?";
      $params[] = $to;
    }
    if ($status) {
      $sql .= " AND otr.status=?";
      $params[] = $status;
    }

    $sql .= " ORDER BY otr.work_date DESC, otr.id DESC LIMIT 500";

    $st = self::pdo()->prepare($sql);
    $st->execute($params);
    return $st->fetchAll();
  }

  public static function statusCounts(array $opts=[]): array {
    $agencyId = $opts['agency_id'] ?? null;
    $buildingIds = $opts['building_ids'] ?? [];
    $from = $opts['from'] ?? null;
    $to = $opts['to'] ?? null;

    $sql = "SELECT otr.status, COUNT(*) AS request_count
      FROM overtime_requests otr
      JOIN employees e ON e.id = otr.employee_id
      JOIN agencies a ON a.id = e.agency_id
      WHERE 1=1";
    $params = [];

    if ($agencyId) {
      $sql .= " AND otr.agency_id=?";
      $params[] = (int)$agencyId;
    }

    $buildingIds = array_values(array_unique(array_filter(array_map('intval', $buildingIds), fn($id) => $id > 0)));
    if (!empty($buildingIds)) {
      $sql .= " AND " . Agency::buildingExistsCondition('a', count($buildingIds));
      $params = array_merge($params, $buildingIds);
    }

    if ($from) {
      $sql .= " AND otr.work_date>=?";
      $params[] = $from;
    }

    if ($to) {
      $sql .= " AND otr.work_date<=?";
      $params[] = $to;
    }

    $sql .= " GROUP BY otr.status";

    $st = self::pdo()->prepare($sql);
    $st->execute($params);

    $counts = [
      'total' => 0,
      'pending' => 0,
      'pending_bu_head' => 0,
      'approved' => 0,
      'declined' => 0,
    ];

    foreach ($st->fetchAll() as $row) {
      $status = trim((string)($row['status'] ?? ''));
      $count = (int)($row['request_count'] ?? 0);
      if ($status === '') {
        $status = 'unknown';
      }

      $counts[$status] = ($counts[$status] ?? 0) + $count;
      $counts['total'] += $count;
    }

    return $counts;
  }

  public static function liveState(array $opts = [], ?string $status = null): array {
    $scope = self::aggregateLiveState($opts);
    $visibleOpts = $opts;
    $status = trim((string)$status);

    if ($status !== '') {
      $visibleOpts['status'] = $status;
    } else {
      unset($visibleOpts['status']);
    }

    $visible = self::aggregateLiveState($visibleOpts);

    return [
      'total' => (int)($scope['total'] ?? 0),
      'pending' => (int)($scope['pending'] ?? 0),
      'pending_bu_head' => (int)($scope['pending_bu_head'] ?? 0),
      'approved' => (int)($scope['approved'] ?? 0),
      'declined' => (int)($scope['declined'] ?? 0),
      'scope_updated_ts' => (int)($scope['updated_ts'] ?? 0),
      'scope_latest_id' => (int)($scope['latest_id'] ?? 0),
      'visible_count' => (int)($visible['total'] ?? 0),
      'visible_updated_ts' => (int)($visible['updated_ts'] ?? 0),
      'visible_latest_id' => (int)($visible['latest_id'] ?? 0),
      'status' => $status,
    ];
  }

  private static function aggregateLiveState(array $opts = []): array {
    $agencyId = $opts['agency_id'] ?? null;
    $buildingIds = $opts['building_ids'] ?? [];
    $from = $opts['from'] ?? null;
    $to = $opts['to'] ?? null;
    $status = $opts['status'] ?? null;

    $sql = "SELECT
        COUNT(*) AS total,
        SUM(CASE WHEN otr.status = 'pending' THEN 1 ELSE 0 END) AS pending,
        SUM(CASE WHEN otr.status = 'pending_bu_head' THEN 1 ELSE 0 END) AS pending_bu_head,
        SUM(CASE WHEN otr.status = 'approved' THEN 1 ELSE 0 END) AS approved,
        SUM(CASE WHEN otr.status = 'declined' THEN 1 ELSE 0 END) AS declined,
        COALESCE(MAX(UNIX_TIMESTAMP(COALESCE(otr.updated_at, otr.created_at))), 0) AS updated_ts,
        COALESCE(MAX(otr.id), 0) AS latest_id
      FROM overtime_requests otr
      JOIN employees e ON e.id = otr.employee_id
      JOIN agencies a ON a.id = e.agency_id
      WHERE 1=1";
    $params = [];

    if ($agencyId) {
      $sql .= " AND otr.agency_id = ?";
      $params[] = (int)$agencyId;
    }

    $buildingIds = array_values(array_unique(array_filter(array_map('intval', $buildingIds), fn($id) => $id > 0)));
    if (!empty($buildingIds)) {
      $sql .= " AND " . Agency::buildingExistsCondition('a', count($buildingIds));
      $params = array_merge($params, $buildingIds);
    }

    if ($from) {
      $sql .= " AND otr.work_date >= ?";
      $params[] = $from;
    }

    if ($to) {
      $sql .= " AND otr.work_date <= ?";
      $params[] = $to;
    }

    if ($status) {
      $sql .= " AND otr.status = ?";
      $params[] = $status;
    }

    $st = self::pdo()->prepare($sql);
    $st->execute($params);

    return $st->fetch() ?: [
      'total' => 0,
      'pending' => 0,
      'pending_bu_head' => 0,
      'approved' => 0,
      'declined' => 0,
      'updated_ts' => 0,
      'latest_id' => 0,
    ];
  }

  public static function find(int $id): ?array {
    $st = self::pdo()->prepare("SELECT otr.*,
        " . self::dutyScheduleExistsSelectSql() . " AS has_duty_schedule,
        e.employee_no, e.first_name, e.last_name, e.position,
        reviewer.name AS reviewed_by_name
      FROM overtime_requests otr
      JOIN employees e ON e.id=otr.employee_id
      LEFT JOIN users reviewer ON reviewer.id = otr.reviewed_by
      WHERE otr.id=? LIMIT 1");
    $st->execute([$id]);
    $r = $st->fetch();
    return $r ?: null;
  }

  public static function findByEmployeeDate(int $employeeId, string $workDate): ?array {
    $st = self::pdo()->prepare("
      SELECT *
      FROM overtime_requests
      WHERE employee_id = ?
        AND work_date = ?
      ORDER BY
        CASE WHEN timesheet_id > 0 THEN 0 ELSE 1 END ASC,
        id DESC
      LIMIT 1
    ");
    $st->execute([$employeeId, $workDate]);
    $row = $st->fetch();

    return $row ?: null;
  }

  public static function findImportedScheduleRequest(int $employeeId, int $agencyId, string $workDate): ?array {
    $employeeId = (int)$employeeId;
    $agencyId = (int)$agencyId;
    $workDate = trim($workDate);

    if ($employeeId <= 0 || $agencyId <= 0 || $workDate === '') {
      return null;
    }

    $syntheticTimesheetId = self::makeSyntheticScheduleTimesheetId($employeeId, $agencyId, $workDate);
    $st = self::pdo()->prepare("
      SELECT *
      FROM overtime_requests
      WHERE timesheet_id = ?
        AND employee_id = ?
        AND agency_id = ?
        AND work_date = ?
        AND COALESCE(reason, '') = 'Imported from scheduling template'
      LIMIT 1
    ");
    $st->execute([$syntheticTimesheetId, $employeeId, $agencyId, $workDate]);
    $row = $st->fetch();

    return $row ?: null;
  }

  public static function submitToBuHead(int $id, ?string $remarks=null): void {
    $st = self::pdo()->prepare("UPDATE overtime_requests
      SET status='pending_bu_head',
          remarks=?,
          updated_at=NOW()
      WHERE id=?");
    $st->execute([$remarks, $id]);
  }

  public static function approve(int $id, int $reviewedBy, ?string $remarks=null): bool {
    $row = self::find($id);
    if (!$row || !EmployeeSchedule::hasDutySchedule(
      (int)($row['employee_id'] ?? 0),
      (string)($row['work_date'] ?? ''),
      (int)($row['agency_id'] ?? 0)
    )) {
      return false;
    }

    $st = self::pdo()->prepare("UPDATE overtime_requests
      SET status='approved',
          approved_minutes=minutes_ot,
          reviewed_by=?,
          reviewed_at=NOW(),
          remarks=?,
          needs_recheck=0,
          updated_at=NOW()
      WHERE id=?");
    $st->execute([$reviewedBy, $remarks, $id]);

    if ($row) {
      EmployeeSchedule::applyApprovedOvertime(
        (int)($row['employee_id'] ?? 0),
        (int)($row['agency_id'] ?? 0),
        (string)($row['work_date'] ?? ''),
        $row['start_time'] ?? null,
        $row['end_time'] ?? null,
        (int)($row['minutes_ot'] ?? 0),
        (int)($row['timesheet_id'] ?? 0)
      );
    }

    if ($row && (int)($row['timesheet_id'] ?? 0) > 0) {
      Timesheet::syncApprovedOvertime((int)$row['timesheet_id'], (int)($row['minutes_ot'] ?? 0));
    }

    return true;
  }

  public static function approveImportedScheduleRange(int $agencyId, string $from, string $to, int $reviewedBy, ?string $remarks = null, ?int $buildingId = null): int {
    $agencyId = (int)$agencyId;
    $buildingId = (int)($buildingId ?? 0);
    $from = trim($from);
    $to = trim($to);

    if ($agencyId <= 0 || $from === '' || $to === '') {
      return 0;
    }

    $buildingSql = '';
    $params = [$reviewedBy, $remarks, $agencyId, $from, $to];
    if ($buildingId > 0) {
      $buildingSql = " AND duty_es.building_id = ?";
      $params[] = $buildingId;
    }

    $st = self::pdo()->prepare("
      UPDATE overtime_requests
      SET status = 'approved',
          approved_minutes = minutes_ot,
          reviewed_by = ?,
          reviewed_at = NOW(),
          remarks = ?,
          needs_recheck = 0,
          updated_at = NOW()
      WHERE agency_id = ?
        AND work_date BETWEEN ? AND ?
        AND timesheet_id < 0
        AND minutes_ot > 0
        AND COALESCE(reason, '') = 'Imported from scheduling template'
        AND EXISTS (
          SELECT 1
          FROM employee_schedules duty_es
          WHERE duty_es.employee_id = overtime_requests.employee_id
            AND duty_es.agency_id = overtime_requests.agency_id
            AND duty_es.work_date = overtime_requests.work_date
            {$buildingSql}
            AND (
              duty_es.first_duty_in IS NOT NULL
              OR duty_es.first_duty_out IS NOT NULL
              OR duty_es.second_duty_in IS NOT NULL
              OR duty_es.second_duty_out IS NOT NULL
            )
        )
    ");
    $st->execute($params);

    $approvedCount = $st->rowCount();
    self::syncApprovedImportedScheduleOvertimeToTimekeeping($agencyId, $from, $to);
    self::syncAgencyRange($agencyId, $from, $to);

    return $approvedCount;
  }

  public static function decline(int $id, int $reviewedBy, ?string $remarks=null): void {
    $row = self::find($id);

    $st = self::pdo()->prepare("UPDATE overtime_requests
      SET status='declined',
          approved_minutes=0,
          reviewed_by=?,
          reviewed_at=NOW(),
          remarks=?,
          needs_recheck=0,
          updated_at=NOW()
      WHERE id=?");
    $st->execute([$reviewedBy, $remarks, $id]);

    if ($row && (int)($row['timesheet_id'] ?? 0) > 0) {
      Timesheet::syncApprovedOvertime((int)$row['timesheet_id'], 0);
    }
  }

  public static function approvedMinutesForEmployeeRange(int $employeeId, string $from, string $to, ?int $buildingId = null): int {
    $sql = "SELECT COALESCE(SUM(otr.approved_minutes),0) AS m
      FROM overtime_requests otr
      LEFT JOIN timesheets t ON t.id = otr.timesheet_id
      LEFT JOIN employee_schedules es ON es.employee_id = otr.employee_id AND es.work_date = otr.work_date
      WHERE otr.employee_id = ?
        AND otr.work_date BETWEEN ? AND ?
        AND otr.status = 'approved'";
    $params = [$employeeId, $from, $to];

    if ($buildingId !== null && $buildingId > 0) {
      $sql .= " AND COALESCE(t.building_id, es.building_id) = ?";
      $params[] = $buildingId;
    }

    $st = self::pdo()->prepare($sql);
    $st->execute($params);
    $r = $st->fetch();
    return (int)($r['m'] ?? 0);
  }

  public static function approvedUnpaidPayrollRequestsForEmployee(int $employeeId, int $agencyId, string $from, string $to, ?int $buildingId = null): array {
    self::ensurePayrollVoucherColumn();

    $employeeId = (int)$employeeId;
    $agencyId = (int)$agencyId;
    $from = trim($from);
    $to = trim($to);

    if ($employeeId <= 0 || $agencyId <= 0 || $from === '' || $to === '') {
      return [];
    }

    $sql = "
      SELECT
        otr.*,
        COALESCE(t.building_id, es.building_id) AS payroll_building_id,
        pr.id AS covering_payroll_run_id,
        pr.created_at AS covering_payroll_created_at
      FROM overtime_requests otr
      LEFT JOIN timesheets t ON t.id = otr.timesheet_id
      LEFT JOIN employee_schedules es
        ON es.employee_id = otr.employee_id
       AND es.agency_id = otr.agency_id
       AND es.work_date = otr.work_date
      LEFT JOIN payroll_runs pr
        ON pr.agency_id = otr.agency_id
       AND pr.building_id = COALESCE(t.building_id, es.building_id)
       AND pr.cutoff_start <= otr.work_date
       AND pr.cutoff_end >= otr.work_date
      WHERE otr.employee_id = ?
        AND otr.agency_id = ?
        AND otr.status = 'approved'
        AND otr.approved_minutes > 0
        AND otr.paid_payroll_run_id IS NULL
        AND otr.work_date <= ?
        AND (
          otr.work_date BETWEEN ? AND ?
          OR (
            pr.id IS NOT NULL
            AND pr.cutoff_end < ?
            AND COALESCE(otr.reviewed_at, otr.updated_at, otr.created_at) > pr.created_at
          )
        )
    ";
    $params = [$employeeId, $agencyId, $to, $from, $to, $from];

    if ($buildingId !== null && $buildingId > 0) {
      $sql .= " AND COALESCE(t.building_id, es.building_id) = ?";
      $params[] = $buildingId;
    }

    $sql .= " ORDER BY otr.work_date ASC, otr.id ASC";

    $st = self::pdo()->prepare($sql);
    $st->execute($params);
    return $st->fetchAll();
  }

  public static function markPaidByPayrollRun(array $ids, int $payrollRunId): int {
    self::ensurePayrollVoucherColumn();

    $ids = array_values(array_unique(array_filter(array_map('intval', $ids), static fn(int $id): bool => $id > 0)));
    $payrollRunId = (int)$payrollRunId;
    if (empty($ids) || $payrollRunId <= 0) {
      return 0;
    }

    $st = self::pdo()->prepare("
      UPDATE overtime_requests
      SET paid_payroll_run_id = ?,
          updated_at = NOW()
      WHERE id IN (" . implode(',', array_fill(0, count($ids), '?')) . ")
        AND paid_payroll_run_id IS NULL
    ");
    $st->execute(array_merge([$payrollRunId], $ids));

    return (int)$st->rowCount();
  }

  public static function approvedMinutesForEmployeeDate(int $employeeId, string $workDate): int {
    $st = self::pdo()->prepare("SELECT COALESCE(SUM(approved_minutes),0) AS m
      FROM overtime_requests
      WHERE employee_id=? AND work_date=?
        AND status='approved'");
    $st->execute([$employeeId, $workDate]);
    $r = $st->fetch();
    return (int)($r['m'] ?? 0);
  }

  private static function findApprovedManualRequestForEmployeeDate(int $employeeId, int $agencyId, string $workDate): ?array {
    $employeeId = (int)$employeeId;
    $agencyId = (int)$agencyId;
    $workDate = trim($workDate);

    if ($employeeId <= 0 || $agencyId <= 0 || $workDate === '') {
      return null;
    }

    $st = self::pdo()->prepare("
      SELECT *
      FROM overtime_requests
      WHERE employee_id = ?
        AND agency_id = ?
        AND work_date = ?
        AND status = 'approved'
        AND approved_minutes > 0
        AND timesheet_id < 0
        AND COALESCE(reason, '') <> 'Imported from scheduling template'
      ORDER BY reviewed_at DESC, id DESC
      LIMIT 1
    ");
    $st->execute([$employeeId, $agencyId, $workDate]);
    $row = $st->fetch();

    return $row ?: null;
  }

  private static function approvedScheduleForOvertime(int $employeeId, int $agencyId, string $workDate): ?array {
    $employeeId = (int)$employeeId;
    $agencyId = (int)$agencyId;
    $workDate = trim($workDate);

    if ($employeeId <= 0 || $agencyId <= 0 || $workDate === '') {
      return null;
    }

    $st = self::pdo()->prepare("
      SELECT
        COALESCE(
          aa.bu_head_approved_by,
          aa.reviewed_by,
          aa.operation_approved_by,
          aa.generated_by
        ) AS reviewed_by,
        COALESCE(
          NULLIF(TRIM(aa.final_approval_remarks), ''),
          NULLIF(TRIM(aa.remarks), ''),
          'Approved with the finalized schedule period.'
        ) AS approval_remarks
      FROM attendance_approvals aa
      JOIN employee_schedules es
        ON es.agency_id = aa.agency_id
       AND es.employee_id = ?
       AND es.work_date = ?
       AND (aa.building_id = 0 OR aa.building_id = es.building_id)
      WHERE aa.agency_id = ?
        AND aa.workflow_type = 'schedule'
        AND aa.status = 'bu_head_approved'
        AND aa.period_start <= ?
        AND aa.period_end >= ?
        AND es.overtime_in IS NOT NULL
        AND es.overtime_out IS NOT NULL
      ORDER BY aa.bu_head_approved_at DESC, aa.id DESC
      LIMIT 1
    ");
    $st->execute([$employeeId, $workDate, $agencyId, $workDate, $workDate]);
    $row = $st->fetch();

    return $row ?: null;
  }

  private static function ensurePayrollVoucherColumn(): void {
    if (self::$payrollVoucherColumnReady) {
      return;
    }

    $pdo = self::pdo();
    $pdo->exec("ALTER TABLE overtime_requests ADD COLUMN IF NOT EXISTS paid_payroll_run_id int(11) DEFAULT NULL AFTER approved_minutes");

    $idx = $pdo->prepare("SHOW INDEX FROM overtime_requests WHERE Key_name = ?");
    $idx->execute(['idx_overtime_paid_payroll_run']);
    if (!$idx->fetch()) {
      $pdo->exec("ALTER TABLE overtime_requests ADD KEY idx_overtime_paid_payroll_run (paid_payroll_run_id)");
    }

    self::$payrollVoucherColumnReady = true;
  }

  private static function dutyScheduleExistsSelectSql(): string {
    return "CASE WHEN EXISTS (
          SELECT 1
          FROM employee_schedules duty_es
          WHERE duty_es.employee_id = otr.employee_id
            AND duty_es.agency_id = otr.agency_id
            AND duty_es.work_date = otr.work_date
            AND (
              duty_es.first_duty_in IS NOT NULL
              OR duty_es.first_duty_out IS NOT NULL
              OR duty_es.second_duty_in IS NOT NULL
              OR duty_es.second_duty_out IS NOT NULL
            )
        ) THEN 1 ELSE 0 END";
  }

  private static function deleteImportedScheduleRequests(int $syntheticTimesheetId): void {
    $st = self::pdo()->prepare("
      DELETE FROM overtime_requests
      WHERE timesheet_id = ?
        AND COALESCE(reason, '') = 'Imported from scheduling template'
    ");
    $st->execute([$syntheticTimesheetId]);
  }

  private static function syncApprovedImportedScheduleOvertimeToTimekeeping(int $agencyId, string $from, string $to): int {
    $st = self::pdo()->prepare("
      SELECT
        employee_id,
        agency_id,
        work_date,
        start_time,
        end_time,
        minutes_ot,
        timesheet_id
      FROM overtime_requests
      WHERE agency_id = ?
        AND work_date BETWEEN ? AND ?
        AND timesheet_id < 0
        AND status = 'approved'
        AND approved_minutes > 0
        AND start_time IS NOT NULL
        AND end_time IS NOT NULL
        AND COALESCE(reason, '') = 'Imported from scheduling template'
    ");
    $st->execute([$agencyId, $from, $to]);

    $synced = 0;
    foreach ($st->fetchAll() as $row) {
      $scheduleId = EmployeeSchedule::applyApprovedOvertime(
        (int)($row['employee_id'] ?? 0),
        (int)($row['agency_id'] ?? 0),
        (string)($row['work_date'] ?? ''),
        $row['start_time'] ?? null,
        $row['end_time'] ?? null,
        (int)($row['minutes_ot'] ?? 0),
        (int)($row['timesheet_id'] ?? 0)
      );

      if ($scheduleId > 0) {
        $synced++;
      }
    }

    return $synced;
  }

  private static function calculateMinutesBetweenTimes(string $startTime, string $endTime): int {
    $startKey = self::normalizeTimeForSyntheticKey($startTime);
    $endKey = self::normalizeTimeForSyntheticKey($endTime);

    if ($startKey === '' || $endKey === '') {
      return 0;
    }

    $start = strtotime('1970-01-01 ' . $startKey . ':00');
    $end = strtotime('1970-01-01 ' . $endKey . ':00');

    if ($start === false || $end === false) {
      return 0;
    }

    if ($end <= $start) {
      $end = strtotime('+1 day', $end);
    }

    return max(0, (int)round(($end - $start) / 60));
  }

  private static function makeSyntheticScheduleTimesheetId(int $employeeId, int $agencyId, string $workDate): int {
    $key = 'sched|' . $agencyId . '|' . $employeeId . '|' . $workDate;
    $hash = crc32($key);

    if ($hash < 0) {
      $hash = $hash * -1;
    }

    $syntheticId = (int)$hash * -1;

    if ($syntheticId === 0) {
      $syntheticId = -1;
    }

    return $syntheticId;
  }

  private static function makeSyntheticManualOvertimeTimesheetId(
    int $employeeId,
    int $agencyId,
    string $workDate,
    string $startTime,
    string $endTime
  ): int {
    $key = 'manual-ot|' . $agencyId . '|' . $employeeId . '|' . $workDate . '|' . $startTime . '|' . $endTime;
    $hash = crc32($key);

    if ($hash < 0) {
      $hash = $hash * -1;
    }

    $syntheticId = (int)$hash * -1;

    if ($syntheticId === 0) {
      $syntheticId = -1;
    }

    return $syntheticId;
  }

  private static function normalizeTimeForSyntheticKey(string $value): string {
    $value = trim($value);
    if ($value === '') {
      return '';
    }

    $ts = strtotime('1970-01-01 ' . $value);
    if ($ts === false) {
      return '';
    }

    return date('H:i', $ts);
  }
}
