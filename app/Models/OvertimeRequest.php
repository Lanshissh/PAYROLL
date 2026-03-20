<?php
namespace App\Models;

final class OvertimeRequest extends BaseModel {

  /**
   * Upsert OT request from a timesheet row.
   * Rules:
   * - If minutes_ot <= 0: do nothing (no OT row needed)
   * - If pending/declined: update minutes_ot
   * - If approved and minutes_ot changed: keep approved_minutes, set needs_recheck=1
   */
  public static function upsertFromTimesheet(array $ts): void {
    $minutesOt = (int)($ts['minutes_ot'] ?? 0);
    if ($minutesOt <= 0) return;

    $timesheetId = (int)$ts['id'];
    $employeeId  = (int)$ts['employee_id'];
    $agencyId    = (int)$ts['agency_id'];
    $workDate    = (string)$ts['work_date'];

    $pdo = self::pdo();

    // check existing
    $st = $pdo->prepare("SELECT id, status, minutes_ot, approved_minutes
      FROM overtime_requests
      WHERE timesheet_id=? LIMIT 1");
    $st->execute([$timesheetId]);
    $existing = $st->fetch();

    if (!$existing) {
      // create pending
      $ins = $pdo->prepare("INSERT INTO overtime_requests
        (timesheet_id, employee_id, agency_id, work_date, minutes_ot, approved_minutes, status, needs_recheck, created_at, updated_at)
        VALUES (?,?,?,?,?,0,'pending',0,NOW(),NOW())");
      $ins->execute([$timesheetId, $employeeId, $agencyId, $workDate, $minutesOt]);
      return;
    }

    $status = $existing['status'];

    if ($status === 'approved') {
      // OT changed after approval? mark for recheck
      $approvedMinutes = (int)$existing['approved_minutes'];
      if ($minutesOt !== $approvedMinutes) {
        $up = $pdo->prepare("UPDATE overtime_requests
          SET minutes_ot=?, needs_recheck=1, updated_at=NOW()
          WHERE timesheet_id=?");
        $up->execute([$minutesOt, $timesheetId]);
      } else {
        // keep clean
        $up = $pdo->prepare("UPDATE overtime_requests
          SET minutes_ot=?, needs_recheck=0, updated_at=NOW()
          WHERE timesheet_id=?");
        $up->execute([$minutesOt, $timesheetId]);
      }
      return;
    }

    // pending / declined: update minutes, keep status
    $up = $pdo->prepare("UPDATE overtime_requests
      SET minutes_ot=?, needs_recheck=0, updated_at=NOW()
      WHERE timesheet_id=?");
    $up->execute([$minutesOt, $timesheetId]);
  }

  /**
   * Sync all OT rows for an agency and date range based on timesheets.
   * (Creates pending rows for any timesheet with OT minutes > 0)
   */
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

  /**
   * List overtime requests.
   */
  public static function list(array $opts=[]): array {
    $agencyId = $opts['agency_id'] ?? null;
    $from = $opts['from'] ?? null;
    $to = $opts['to'] ?? null;
    $status = $opts['status'] ?? null;

    $sql = "SELECT otr.*,
        e.employee_no, e.first_name, e.last_name, e.position
      FROM overtime_requests otr
      JOIN employees e ON e.id=otr.employee_id
      WHERE 1=1";
    $params = [];

    if ($agencyId) { $sql .= " AND otr.agency_id=?"; $params[] = (int)$agencyId; }
    if ($from) { $sql .= " AND otr.work_date>=?"; $params[] = $from; }
    if ($to) { $sql .= " AND otr.work_date<=?"; $params[] = $to; }
    if ($status) { $sql .= " AND otr.status=?"; $params[] = $status; }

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

  /**
   * Payroll should use this: approved_minutes only.
   */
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