<?php
namespace App\Models;

use App\Core\DB;

final class AttendanceCorrection {
  private static function pdo(): \PDO {
    return DB::pdo();
  }

  public static function create(array $d): int {
    $st = self::pdo()->prepare("INSERT INTO attendance_corrections
      (timesheet_id, employee_id, work_date,
       original_time_in, original_time_out,
       proposed_time_in, proposed_time_out,
       reason, status, requested_by, requested_at)
      VALUES (?,?,?,?,?,?,?,?, 'pending', ?, NOW())");
    $st->execute([
      $d['timesheet_id'],
      $d['employee_id'],
      $d['work_date'],
      $d['original_time_in'],
      $d['original_time_out'],
      $d['proposed_time_in'],
      $d['proposed_time_out'],
      $d['reason'],
      $d['requested_by'],
    ]);
    return (int)self::pdo()->lastInsertId();
  }

  public static function find(int $id): ?array {
    $st = self::pdo()->prepare("SELECT ac.*, 
        e.employee_no, e.first_name, e.last_name, e.position,
        u.name AS requested_by_name,
        ru.name AS reviewed_by_name
      FROM attendance_corrections ac
      JOIN employees e ON e.id = ac.employee_id
      LEFT JOIN users u ON u.id = ac.requested_by
      LEFT JOIN users ru ON ru.id = ac.reviewed_by
      WHERE ac.id=?");
    $st->execute([$id]);
    $r = $st->fetch();
    return $r ?: null;
  }

  public static function list(array $opts=[]): array {
    $status = $opts['status'] ?? null;
    $agencyId = $opts['agency_id'] ?? null;
    $requestedBy = $opts['requested_by'] ?? null;
    $from = $opts['from'] ?? null;
    $to = $opts['to'] ?? null;

    $sql = "SELECT ac.*, e.employee_no, e.first_name, e.last_name, e.position, a.name AS agency_name, b.name AS building_name,
              u.name AS requested_by_name, ru.name AS reviewed_by_name
            FROM attendance_corrections ac
            JOIN employees e ON e.id=ac.employee_id
            JOIN agencies a ON a.id=e.agency_id
            JOIN buildings b ON b.id=a.building_id
            LEFT JOIN users u ON u.id=ac.requested_by
            LEFT JOIN users ru ON ru.id=ac.reviewed_by
            WHERE 1=1";
    $params = [];

    if ($status) { $sql .= " AND ac.status=?"; $params[] = $status; }
    if ($agencyId) { $sql .= " AND e.agency_id=?"; $params[] = (int)$agencyId; }
    if ($requestedBy) { $sql .= " AND ac.requested_by=?"; $params[] = (int)$requestedBy; }
    if ($from) { $sql .= " AND ac.work_date>=?"; $params[] = $from; }
    if ($to) { $sql .= " AND ac.work_date<=?"; $params[] = $to; }

    $sql .= " ORDER BY ac.id DESC LIMIT 500";

    $st = self::pdo()->prepare($sql);
    $st->execute($params);
    return $st->fetchAll();
  }

  public static function setReviewed(int $id, string $status, int $reviewedBy, ?string $notes=null): void {
    $st = self::pdo()->prepare("UPDATE attendance_corrections
      SET status=?, reviewed_by=?, reviewed_at=NOW(), decision_notes=?
      WHERE id=?");
    $st->execute([$status, $reviewedBy, $notes, $id]);
  }

  public static function markApplied(int $id, array $applied): void {
    $st = self::pdo()->prepare("UPDATE attendance_corrections
      SET applied_at=NOW(),
          corrected_time_in=?,
          corrected_time_out=?,
          applied_minutes_worked=?,
          applied_minutes_late=?,
          applied_minutes_ut=?,
          applied_minutes_ot=?,
          applied_minutes_nd=?
      WHERE id=?");
    $st->execute([
      $applied['time_in'] ?? null,
      $applied['time_out'] ?? null,
      $applied['minutes_worked'] ?? 0,
      $applied['minutes_late'] ?? 0,
      $applied['minutes_ut'] ?? 0,
      $applied['minutes_ot'] ?? 0,
      $applied['minutes_nd'] ?? 0,
      $id
    ]);
  }
}
