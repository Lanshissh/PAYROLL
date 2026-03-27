<?php
namespace App\Models;

final class OvertimeRequest extends BaseModel {

  public static function upsertFromTimesheet(array $ts): void {
    $minutesOt = (int)($ts['minutes_ot'] ?? 0);
    if ($minutesOt <= 0) return;

    $timesheetId = (int)($ts['id'] ?? 0);
    $employeeId  = (int)($ts['employee_id'] ?? 0);
    $agencyId    = (int)($ts['agency_id'] ?? 0);
    $workDate    = (string)($ts['work_date'] ?? '');

    if ($timesheetId <= 0 || $employeeId <= 0 || $agencyId <= 0 || $workDate === '') {
      return;
    }

    $pdo = self::pdo();

    $st = $pdo->prepare("SELECT id, status, minutes_ot, approved_minutes
      FROM overtime_requests
      WHERE timesheet_id=? LIMIT 1");
    $st->execute([$timesheetId]);
    $existing = $st->fetch();

    if (!$existing) {
      $ins = $pdo->prepare("INSERT INTO overtime_requests
        (timesheet_id, employee_id, agency_id, work_date, minutes_ot, approved_minutes, status, needs_recheck, created_at, updated_at)
        VALUES (?,?,?,?,?,0,'pending_bu_head',0,NOW(),NOW())");
      $ins->execute([$timesheetId, $employeeId, $agencyId, $workDate, $minutesOt]);
      return;
    }

    $status = (string)($existing['status'] ?? '');

    if ($status === 'approved') {
      $approvedMinutes = (int)($existing['approved_minutes'] ?? 0);

      if ($minutesOt !== $approvedMinutes) {
        $up = $pdo->prepare("UPDATE overtime_requests
          SET minutes_ot=?, status='pending_bu_head', needs_recheck=1, updated_at=NOW()
          WHERE timesheet_id=?");
        $up->execute([$minutesOt, $timesheetId]);
      } else {
        $up = $pdo->prepare("UPDATE overtime_requests
          SET minutes_ot=?, needs_recheck=0, updated_at=NOW()
          WHERE timesheet_id=?");
        $up->execute([$minutesOt, $timesheetId]);
      }
      return;
    }

    $up = $pdo->prepare("UPDATE overtime_requests
      SET minutes_ot=?, status='pending_bu_head', needs_recheck=0, updated_at=NOW()
      WHERE timesheet_id=?");
    $up->execute([$minutesOt, $timesheetId]);
  }

  public static function createEmployeeRequest(array $data): int {
    $employeeId = (int)($data['employee_id'] ?? 0);
    $workDate   = trim((string)($data['work_date'] ?? ''));
    $startTime  = trim((string)($data['start_time'] ?? ''));
    $endTime    = trim((string)($data['end_time'] ?? ''));
    $minutes    = (int)($data['minutes'] ?? 0);
    $reason     = trim((string)($data['reason'] ?? ''));

    if ($employeeId <= 0 || $workDate === '' || $startTime === '' || $endTime === '' || $minutes <= 0) {
      return 0;
    }

    $agencyId = null;
    $stEmp = self::pdo()->prepare("SELECT agency_id FROM employees WHERE id=? LIMIT 1");
    $stEmp->execute([$employeeId]);
    $emp = $stEmp->fetch();
    if ($emp) {
      $agencyId = isset($emp['agency_id']) ? (int)$emp['agency_id'] : null;
    }

    $st = self::pdo()->prepare("INSERT INTO overtime_requests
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
      (NULL,?,?,?,?,0,'pending_bu_head',0,?,?,?, ?,NOW(),NOW())");

    $st->execute([
      $employeeId,
      $agencyId,
      $workDate,
      $minutes,
      null,
      $startTime,
      $endTime,
      $reason
    ]);

    return (int)self::pdo()->lastInsertId();
  }

  public static function syncAgencyRange(int $agencyId, string $from, string $to): int {
    $pdo = self::pdo();
    $st = $pdo->prepare("SELECT t.id, t.employee_id, t.work_date, t.minutes_ot, e.agency_id
      FROM timesheets t
      JOIN employees e ON e.id=t.employee_id
      WHERE e.agency_id=? AND t.work_date BETWEEN ? AND ?
        AND t.minutes_ot > 0
      ORDER BY t.work_date ASC");
    $st->execute([$agencyId, $from, $to]);

    $rows = $st->fetchAll();
    $count = 0;

    foreach ($rows as $r) {
      self::upsertFromTimesheet($r);
      $count++;
    }
    return $count;
  }

  public static function syncBuildingRange(array $buildingIds, string $from, string $to): int {
    $buildingIds = array_values(array_unique(array_filter(array_map('intval', $buildingIds), fn($id) => $id > 0)));
    if (empty($buildingIds)) {
      return 0;
    }

    $placeholders = implode(',', array_fill(0, count($buildingIds), '?'));
    $params = array_merge($buildingIds, [$from, $to]);

    $pdo = self::pdo();
    $st = $pdo->prepare("SELECT t.id, t.employee_id, t.work_date, t.minutes_ot, e.agency_id
      FROM timesheets t
      JOIN employees e ON e.id = t.employee_id
      JOIN agencies a ON a.id = e.agency_id
      WHERE a.building_id IN ($placeholders)
        AND t.work_date BETWEEN ? AND ?
        AND t.minutes_ot > 0
      ORDER BY t.work_date ASC");
    $st->execute($params);

    $rows = $st->fetchAll();
    $count = 0;

    foreach ($rows as $r) {
      self::upsertFromTimesheet($r);
      $count++;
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
        e.employee_no, e.first_name, e.last_name, e.position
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
      $placeholders = implode(',', array_fill(0, count($buildingIds), '?'));
      $sql .= " AND a.building_id IN ($placeholders)";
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
      if ($status === 'pending') {
        $sql .= " AND otr.status IN ('pending','pending_bu_head')";
      } else {
        $sql .= " AND otr.status=?";
        $params[] = $status;
      }
    }

    $sql .= " ORDER BY otr.work_date DESC, otr.id DESC LIMIT 500";

    $st = self::pdo()->prepare($sql);
    $st->execute($params);
    return $st->fetchAll();
  }

  public static function find(int $id): ?array {
    $st = self::pdo()->prepare("SELECT otr.*,
        e.employee_no, e.first_name, e.last_name, e.position
      FROM overtime_requests otr
      JOIN employees e ON e.id=otr.employee_id
      WHERE otr.id=? LIMIT 1");
    $st->execute([$id]);
    $r = $st->fetch();
    return $r ?: null;
  }

  public static function submitToBuHead(int $id, ?string $remarks=null): void {
    $st = self::pdo()->prepare("UPDATE overtime_requests
      SET status='pending_bu_head',
          remarks=?,
          updated_at=NOW()
      WHERE id=?");
    $st->execute([$remarks, $id]);
  }

  public static function approve(int $id, int $reviewedBy, ?string $remarks=null): void {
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
  }

  public static function decline(int $id, int $reviewedBy, ?string $remarks=null): void {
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
  }

  public static function approvedMinutesForEmployeeRange(int $employeeId, string $from, string $to): int {
    $st = self::pdo()->prepare("SELECT COALESCE(SUM(approved_minutes),0) AS m
      FROM overtime_requests
      WHERE employee_id=? AND work_date BETWEEN ? AND ?
        AND status='approved'");
    $st->execute([$employeeId, $from, $to]);
    $r = $st->fetch();
    return (int)($r['m'] ?? 0);
  }
}