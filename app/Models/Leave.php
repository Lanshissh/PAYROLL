<?php
namespace App\Models;

final class Leave extends BaseModel {

  public static function all(?int $agencyId=null): array {
    if ($agencyId) {
      $st = self::pdo()->prepare("SELECT l.*, e.first_name, e.last_name, a.name AS agency_name
        FROM leaves l
        JOIN employees e ON e.id=l.employee_id
        JOIN agencies a ON a.id=e.agency_id
        WHERE a.id=? ORDER BY l.id DESC");
      $st->execute([$agencyId]);
      return $st->fetchAll();
    }

    return self::pdo()->query("SELECT l.*, e.first_name, e.last_name, a.name AS agency_name
      FROM leaves l
      JOIN employees e ON e.id=l.employee_id
      JOIN agencies a ON a.id=e.agency_id
      ORDER BY l.id DESC")->fetchAll();
  }

  /**
   * ✅ NEW: For Employee Portal - view only this employee's leaves
   */
  public static function byEmployee(int $employeeId): array {
    $st = self::pdo()->prepare("SELECT l.*
      FROM leaves l
      WHERE l.employee_id=?
      ORDER BY l.id DESC");
    $st->execute([$employeeId]);
    return $st->fetchAll();
  }

  public static function find(int $id): ?array {
    $st = self::pdo()->prepare("SELECT l.*, e.first_name, e.last_name, e.agency_id, a.name AS agency_name
      FROM leaves l
      JOIN employees e ON e.id=l.employee_id
      JOIN agencies a ON a.id=e.agency_id
      WHERE l.id=? LIMIT 1");
    $st->execute([$id]);
    $row = $st->fetch();
    return $row ?: null;
  }

  public static function create(array $d): int {
    $st = self::pdo()->prepare("INSERT INTO leaves (leave_code, employee_id, start_date, end_date, leave_type, reason, status, created_at)
      VALUES (?,?,?,?,?,?,?,NOW())");
    $st->execute([$d['leave_code'], $d['employee_id'], $d['start_date'], $d['end_date'], $d['leave_type'], $d['reason'], 'pending']);
    return (int)self::pdo()->lastInsertId();
  }

  /**
   * ✅ NEW: For Employee Portal - submit leave using portal field names.
   * Expected keys:
   *  - employee_id
   *  - type
   *  - from_date
   *  - to_date
   *  - reason
   *
   * This maps to your existing columns:
   *  - start_date, end_date, leave_type
   */
  public static function createEmployeeRequest(array $d): int {
    $employeeId = (int)($d['employee_id'] ?? 0);
    $type = trim((string)($d['type'] ?? ''));
    $from = (string)($d['from_date'] ?? '');
    $to   = (string)($d['to_date'] ?? '');
    $reason = trim((string)($d['reason'] ?? ''));

    if ($employeeId <= 0 || $type === '' || $from === '' || $to === '' || $reason === '') {
      throw new \InvalidArgumentException("Invalid leave request.");
    }

    $st = self::pdo()->prepare("INSERT INTO leaves (leave_code, employee_id, start_date, end_date, leave_type, reason, status, created_at)
      VALUES (?,?,?,?,?,?,?,NOW())");
    $st->execute([self::nextLeaveCode(), $employeeId, $from, $to, $type, $reason, 'pending']);

    return (int)self::pdo()->lastInsertId();
  }

  /**
   * Only allow editing when still pending.
   */
  public static function update(int $id, array $d): void {
    $st = self::pdo()->prepare("UPDATE leaves
      SET leave_code=?, employee_id=?, start_date=?, end_date=?, leave_type=?, reason=?
      WHERE id=? AND status='pending'");
    $st->execute([
      $d['leave_code'],
      $d['employee_id'],
      $d['start_date'],
      $d['end_date'],
      $d['leave_type'],
      $d['reason'],
      $id
    ]);
  }

  public static function setStatus(int $id, string $status, int $actedBy): void {
    $st = self::pdo()->prepare("UPDATE leaves SET status=?, acted_by=?, acted_at=NOW() WHERE id=?");
    $st->execute([$status, $actedBy, $id]);
  }

  public static function delete(int $id): void {
    $st = self::pdo()->prepare("DELETE FROM leaves WHERE id=?");
    $st->execute([$id]);
  }

  public static function nextLeaveCode(): string {
    $rows = self::pdo()->query("
      SELECT leave_code
      FROM leaves
      WHERE leave_code LIKE 'LV-%'
    ")->fetchAll();

    $usedNumbers = [];
    foreach ($rows as $row) {
      $code = (string)($row['leave_code'] ?? '');
      if (preg_match('/^LV-(\d+)$/', $code, $matches)) {
        $usedNumbers[(int)$matches[1]] = true;
      }
    }

    $nextNumber = 1;
    while (isset($usedNumbers[$nextNumber])) {
      $nextNumber++;
    }

    return sprintf('LV-%03d', $nextNumber);
  }
}
