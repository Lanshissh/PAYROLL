<?php
namespace App\Models;

final class Employee extends BaseModel {

  /**
   * Returns ALL employees (including inactive).
   * Used by admin/operator listing pages.
   */
  public static function all(?int $agencyId=null): array {
    if ($agencyId) {
      $st = self::pdo()->prepare("SELECT e.*, a.name AS agency_name, b.name AS building_name
        FROM employees e
        JOIN agencies a ON a.id=e.agency_id
        JOIN buildings b ON b.id=a.building_id
        WHERE e.agency_id=? ORDER BY e.id DESC");
      $st->execute([$agencyId]);
      return $st->fetchAll();
    }

    return self::pdo()->query("SELECT e.*, a.name AS agency_name, b.name AS building_name
      FROM employees e
      JOIN agencies a ON a.id=e.agency_id
      JOIN buildings b ON b.id=a.building_id
      ORDER BY e.id DESC")->fetchAll();
  }

  /**
   * Returns only ACTIVE employees.
   */
  public static function active(?int $agencyId=null): array {
    if ($agencyId) {
      $st = self::pdo()->prepare("SELECT e.*, a.name AS agency_name, b.name AS building_name
        FROM employees e
        JOIN agencies a ON a.id=e.agency_id
        JOIN buildings b ON b.id=a.building_id
        WHERE e.agency_id=? AND e.status='active'
        ORDER BY e.id DESC");
      $st->execute([$agencyId]);
      return $st->fetchAll();
    }

    $st = self::pdo()->prepare("SELECT e.*, a.name AS agency_name, b.name AS building_name
      FROM employees e
      JOIN agencies a ON a.id=e.agency_id
      JOIN buildings b ON b.id=a.building_id
      WHERE e.status='active'
      ORDER BY e.id DESC");
    $st->execute();
    return $st->fetchAll();
  }

  public static function find(int $id): ?array {
    $st = self::pdo()->prepare("SELECT e.*, a.name AS agency_name, b.name AS building_name
      FROM employees e
      JOIN agencies a ON a.id=e.agency_id
      JOIN buildings b ON b.id=a.building_id
      WHERE e.id=?");
    $st->execute([$id]);
    $row = $st->fetch();
    return $row ?: null;
  }

  /**
   * Generate the next employee number for an agency in the format EMP-001, EMP-002, ...
   * Starts at 001 per agency.
   */
  public static function nextEmployeeNo(int $agencyId): string {
    $st = self::pdo()->prepare("SELECT MAX(CAST(SUBSTRING(employee_no, 5) AS UNSIGNED)) AS max_no
      FROM employees
      WHERE agency_id=? AND employee_no LIKE 'EMP-%'");
    $st->execute([$agencyId]);
    $max = (int)($st->fetch()['max_no'] ?? 0);
    $next = $max + 1;

    return 'EMP-' . str_pad((string)$next, 3, '0', STR_PAD_LEFT);
  }

  public static function create(array $d): int {
    $bio = $d['biometrics_uid'] ?? null;
    if (is_string($bio) && trim($bio) === '') $bio = null;

    $shiftStart = $d['shift_start'] ?? null;
    if (is_string($shiftStart) && trim($shiftStart) === '') $shiftStart = null;

    $shiftEnd = $d['shift_end'] ?? null;
    if (is_string($shiftEnd) && trim($shiftEnd) === '') $shiftEnd = null;

    $restDays = $d['rest_days'] ?? null;
    if (is_array($restDays)) {
      $restDays = implode(',', array_map('trim', $restDays));
    }
    if (is_string($restDays) && trim($restDays) === '') $restDays = null;

    $st = self::pdo()->prepare("INSERT INTO employees
      (agency_id, employee_no, first_name, last_name, position, daily_rate, hourly_rate, biometrics_uid, shift_start, shift_end, rest_days, status, created_at)
      VALUES (?,?,?,?,?,?,?,?,?,?,?,?,NOW())");
    $st->execute([
      $d['agency_id'],
      $d['employee_no'],
      $d['first_name'],
      $d['last_name'],
      $d['position'],
      $d['daily_rate'],
      $d['hourly_rate'],
      $bio,
      $shiftStart,
      $shiftEnd,
      $restDays,
      $d['status']
    ]);
    return (int)self::pdo()->lastInsertId();
  }

  public static function update(int $id, array $d): void {
    $bio = $d['biometrics_uid'] ?? null;
    if (is_string($bio) && trim($bio) === '') $bio = null;

    $shiftStart = $d['shift_start'] ?? null;
    if (is_string($shiftStart) && trim($shiftStart) === '') $shiftStart = null;

    $shiftEnd = $d['shift_end'] ?? null;
    if (is_string($shiftEnd) && trim($shiftEnd) === '') $shiftEnd = null;

    $restDays = $d['rest_days'] ?? null;
    if (is_array($restDays)) {
      $restDays = implode(',', array_map('trim', $restDays));
    }
    if (is_string($restDays) && trim($restDays) === '') $restDays = null;

    $st = self::pdo()->prepare("UPDATE employees SET
      agency_id=?, employee_no=?, first_name=?, last_name=?, position=?, daily_rate=?, hourly_rate=?, biometrics_uid=?, shift_start=?, shift_end=?, rest_days=?, status=?
      WHERE id=?");
    $st->execute([
      $d['agency_id'],
      $d['employee_no'],
      $d['first_name'],
      $d['last_name'],
      $d['position'],
      $d['daily_rate'],
      $d['hourly_rate'],
      $bio,
      $shiftStart,
      $shiftEnd,
      $restDays,
      $d['status'],
      $id
    ]);
  }

  public static function updateRestDays(int $id, string|array|null $restDays): void {
    if (is_array($restDays)) {
      $restDays = implode(',', array_map('trim', $restDays));
    }

    if (is_string($restDays)) {
      $restDays = trim($restDays);
      if ($restDays === '') {
        $restDays = null;
      }
    }

    $st = self::pdo()->prepare("UPDATE employees
      SET rest_days=?
      WHERE id=?");
    $st->execute([$restDays, $id]);
  }

  /**
   * Option A support:
   * When deactivating, free biometrics_uid so it can be reused by a future employee.
   */
  public static function deactivate(int $id): void {
    $st = self::pdo()->prepare("UPDATE employees SET status='inactive', biometrics_uid=NULL WHERE id=?");
    $st->execute([$id]);
  }
}