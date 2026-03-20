<?php
namespace App\Models;

final class User extends BaseModel {
  public static function findByUsername(string $username): ?array {
    $st = self::pdo()->prepare("SELECT * FROM users WHERE username = ? LIMIT 1");
    $st->execute([$username]);
    $row = $st->fetch();
    return $row ?: null;
  }

  public static function findByEmployeeId(int $employeeId): ?array {
    $st = self::pdo()->prepare("SELECT * FROM users WHERE employee_id = ? LIMIT 1");
    $st->execute([$employeeId]);
    $row = $st->fetch();
    return $row ?: null;
  }

  public static function find(int $id): ?array {
    $st = self::pdo()->prepare("SELECT * FROM users WHERE id=?");
    $st->execute([$id]);
    $row = $st->fetch();
    return $row ?: null;
  }

  public static function all(): array {
    return self::pdo()->query(
      "SELECT u.*,
              a.name AS agency_name,
              b.name AS building_name,
              e.employee_no AS employee_no,
              CONCAT(e.last_name, ', ', e.first_name) AS employee_name
       FROM users u
       LEFT JOIN agencies a ON a.id=u.agency_id
       LEFT JOIN buildings b ON b.id=u.building_id
       LEFT JOIN employees e ON e.id=u.employee_id
       ORDER BY u.id DESC"
    )->fetchAll();
  }

  /**
   * Employees portal accounts under a specific agency (used by Agency role).
   */
  public static function allEmployeeAccountsByAgency(int $agencyId): array {
    $st = self::pdo()->prepare(
      "SELECT u.*,
              a.name AS agency_name,
              b.name AS building_name,
              e.employee_no AS employee_no,
              CONCAT(e.last_name, ', ', e.first_name) AS employee_name
       FROM users u
       LEFT JOIN agencies a ON a.id=u.agency_id
       LEFT JOIN buildings b ON b.id=u.building_id
       LEFT JOIN employees e ON e.id=u.employee_id
       WHERE u.role='employee' AND e.agency_id=?
       ORDER BY u.id DESC"
    );
    $st->execute([$agencyId]);
    return $st->fetchAll();
  }

  public static function create(array $data): int {
    $st = self::pdo()->prepare(
      "INSERT INTO users (name, username, password_hash, role, agency_id, building_id, employee_id, is_active, created_at)
       VALUES (?,?,?,?,?,?,?,?,NOW())"
    );
    $st->execute([
      $data['name'],
      $data['username'],
      $data['password_hash'],
      $data['role'],
      $data['agency_id'],
      $data['building_id'],
      $data['employee_id'],
      $data['is_active']
    ]);
    return (int)self::pdo()->lastInsertId();
  }

  public static function update(int $id, array $data): void {
    $st = self::pdo()->prepare(
      "UPDATE users
       SET name=?, username=?, role=?, agency_id=?, building_id=?, employee_id=?, is_active=?
       WHERE id=?"
    );
    $st->execute([
      $data['name'],
      $data['username'],
      $data['role'],
      $data['agency_id'],
      $data['building_id'],
      $data['employee_id'],
      $data['is_active'],
      $id
    ]);
  }

  public static function updatePassword(int $id, string $hash): void {
    $st = self::pdo()->prepare("UPDATE users SET password_hash=? WHERE id=?");
    $st->execute([$hash, $id]);
  }

  public static function delete(int $id): void {
    $st = self::pdo()->prepare("DELETE FROM users WHERE id=?");
    $st->execute([$id]);
  }
}