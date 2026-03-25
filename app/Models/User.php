<?php
namespace App\Models;

final class User extends BaseModel {
  /**
   * Central list of allowed system roles.
   */
  public static function roles(): array {
    return [
      'admin',
      'operator',
      'employee',
      'finance',
      'agency',
      'bu_head',
    ];
  }

  public static function findByUsername(string $username): ?array {
    $st = self::pdo()->prepare(
      "SELECT u.*,
              GROUP_CONCAT(DISTINCT ub.building_id ORDER BY ub.building_id SEPARATOR ',') AS building_ids_csv,
              GROUP_CONCAT(DISTINCT b2.name ORDER BY b2.name SEPARATOR ', ') AS building_names
       FROM users u
       LEFT JOIN user_buildings ub ON ub.user_id = u.id
       LEFT JOIN buildings b2 ON b2.id = ub.building_id
       WHERE u.username = ?
       GROUP BY u.id
       LIMIT 1"
    );
    $st->execute([$username]);
    $row = $st->fetch();
    if (!$row) return null;

    $row['building_ids'] = self::csvToIntArray($row['building_ids_csv'] ?? null);
    return $row;
  }

  public static function findByEmployeeId(int $employeeId): ?array {
    $st = self::pdo()->prepare(
      "SELECT u.*,
              GROUP_CONCAT(DISTINCT ub.building_id ORDER BY ub.building_id SEPARATOR ',') AS building_ids_csv,
              GROUP_CONCAT(DISTINCT b2.name ORDER BY b2.name SEPARATOR ', ') AS building_names
       FROM users u
       LEFT JOIN user_buildings ub ON ub.user_id = u.id
       LEFT JOIN buildings b2 ON b2.id = ub.building_id
       WHERE u.employee_id = ?
       GROUP BY u.id
       LIMIT 1"
    );
    $st->execute([$employeeId]);
    $row = $st->fetch();
    if (!$row) return null;

    $row['building_ids'] = self::csvToIntArray($row['building_ids_csv'] ?? null);
    return $row;
  }

  public static function find(int $id): ?array {
    $st = self::pdo()->prepare(
      "SELECT u.*,
              a.name AS agency_name,
              b.name AS building_name,
              e.employee_no AS employee_no,
              CONCAT(e.last_name, ', ', e.first_name) AS employee_name,
              GROUP_CONCAT(DISTINCT ub.building_id ORDER BY ub.building_id SEPARATOR ',') AS building_ids_csv,
              GROUP_CONCAT(DISTINCT b2.name ORDER BY b2.name SEPARATOR ', ') AS multi_building_names
       FROM users u
       LEFT JOIN agencies a ON a.id = u.agency_id
       LEFT JOIN buildings b ON b.id = u.building_id
       LEFT JOIN employees e ON e.id = u.employee_id
       LEFT JOIN user_buildings ub ON ub.user_id = u.id
       LEFT JOIN buildings b2 ON b2.id = ub.building_id
       WHERE u.id = ?
       GROUP BY u.id
       LIMIT 1"
    );
    $st->execute([$id]);
    $row = $st->fetch();
    if (!$row) return null;

    $row['building_ids'] = self::csvToIntArray($row['building_ids_csv'] ?? null);
    $row['building_names'] = $row['multi_building_names'] ?: ($row['building_name'] ?? '');
    return $row;
  }

  public static function all(): array {
    $rows = self::pdo()->query(
      "SELECT u.*,
              a.name AS agency_name,
              b.name AS building_name,
              e.employee_no AS employee_no,
              CONCAT(e.last_name, ', ', e.first_name) AS employee_name,
              GROUP_CONCAT(DISTINCT ub.building_id ORDER BY ub.building_id SEPARATOR ',') AS building_ids_csv,
              GROUP_CONCAT(DISTINCT b2.name ORDER BY b2.name SEPARATOR ', ') AS multi_building_names
       FROM users u
       LEFT JOIN agencies a ON a.id = u.agency_id
       LEFT JOIN buildings b ON b.id = u.building_id
       LEFT JOIN employees e ON e.id = u.employee_id
       LEFT JOIN user_buildings ub ON ub.user_id = u.id
       LEFT JOIN buildings b2 ON b2.id = ub.building_id
       GROUP BY u.id
       ORDER BY u.id DESC"
    )->fetchAll();

    foreach ($rows as &$row) {
      $row['building_ids'] = self::csvToIntArray($row['building_ids_csv'] ?? null);
      $row['building_names'] = $row['multi_building_names'] ?: ($row['building_name'] ?? '');
    }
    unset($row);

    return $rows;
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
              CONCAT(e.last_name, ', ', e.first_name) AS employee_name,
              GROUP_CONCAT(DISTINCT ub.building_id ORDER BY ub.building_id SEPARATOR ',') AS building_ids_csv,
              GROUP_CONCAT(DISTINCT b2.name ORDER BY b2.name SEPARATOR ', ') AS multi_building_names
       FROM users u
       LEFT JOIN agencies a ON a.id = u.agency_id
       LEFT JOIN buildings b ON b.id = u.building_id
       LEFT JOIN employees e ON e.id = u.employee_id
       LEFT JOIN user_buildings ub ON ub.user_id = u.id
       LEFT JOIN buildings b2 ON b2.id = ub.building_id
       WHERE u.role = 'employee' AND e.agency_id = ?
       GROUP BY u.id
       ORDER BY u.id DESC"
    );
    $st->execute([$agencyId]);
    $rows = $st->fetchAll();

    foreach ($rows as &$row) {
      $row['building_ids'] = self::csvToIntArray($row['building_ids_csv'] ?? null);
      $row['building_names'] = $row['multi_building_names'] ?: ($row['building_name'] ?? '');
    }
    unset($row);

    return $rows;
  }

  public static function create(array $data): int {
    $buildingIds = self::normalizeBuildingIds($data['building_ids'] ?? null, $data['building_id'] ?? null);
    $primaryBuildingId = self::primaryBuildingId($buildingIds, $data['building_id'] ?? null);

    $st = self::pdo()->prepare(
      "INSERT INTO users (name, username, password_hash, role, agency_id, building_id, employee_id, is_active, created_at)
       VALUES (?,?,?,?,?,?,?,?,NOW())"
    );
    $st->execute([
      $data['name'],
      $data['username'],
      $data['password_hash'],
      $data['role'],
      self::nullableInt($data['agency_id'] ?? null),
      $primaryBuildingId,
      self::nullableInt($data['employee_id'] ?? null),
      (int)($data['is_active'] ?? 1),
    ]);

    $userId = (int)self::pdo()->lastInsertId();
    self::syncBuildings($userId, $buildingIds);

    return $userId;
  }

  public static function update(int $id, array $data): void {
    $buildingIds = self::normalizeBuildingIds($data['building_ids'] ?? null, $data['building_id'] ?? null);
    $primaryBuildingId = self::primaryBuildingId($buildingIds, $data['building_id'] ?? null);

    $st = self::pdo()->prepare(
      "UPDATE users
       SET name=?, username=?, role=?, agency_id=?, building_id=?, employee_id=?, is_active=?
       WHERE id=?"
    );
    $st->execute([
      $data['name'],
      $data['username'],
      $data['role'],
      self::nullableInt($data['agency_id'] ?? null),
      $primaryBuildingId,
      self::nullableInt($data['employee_id'] ?? null),
      (int)($data['is_active'] ?? 1),
      $id
    ]);

    self::syncBuildings($id, $buildingIds);
  }

  public static function updatePassword(int $id, string $hash): void {
    $st = self::pdo()->prepare("UPDATE users SET password_hash=? WHERE id=?");
    $st->execute([$hash, $id]);
  }

  public static function delete(int $id): void {
    $st = self::pdo()->prepare("DELETE FROM users WHERE id=?");
    $st->execute([$id]);
  }

  public static function buildingIds(int $userId): array {
    $st = self::pdo()->prepare("SELECT building_id FROM user_buildings WHERE user_id=? ORDER BY building_id ASC");
    $st->execute([$userId]);
    return array_map('intval', array_column($st->fetchAll(), 'building_id'));
  }

  public static function syncBuildings(int $userId, array $buildingIds): void {
    $pdo = self::pdo();
    $pdo->beginTransaction();

    try {
      $del = $pdo->prepare("DELETE FROM user_buildings WHERE user_id=?");
      $del->execute([$userId]);

      $ins = $pdo->prepare("INSERT INTO user_buildings (user_id, building_id, created_at) VALUES (?,?,NOW())");
      foreach ($buildingIds as $buildingId) {
        $ins->execute([$userId, $buildingId]);
      }

      $primaryBuildingId = $buildingIds[0] ?? null;
      $upd = $pdo->prepare("UPDATE users SET building_id=? WHERE id=?");
      $upd->execute([$primaryBuildingId, $userId]);

      $pdo->commit();
    } catch (\Throwable $e) {
      if ($pdo->inTransaction()) {
        $pdo->rollBack();
      }
      throw $e;
    }
  }

  private static function normalizeBuildingIds($buildingIds, $singleBuildingId = null): array {
    $result = [];

    if (is_array($buildingIds)) {
      foreach ($buildingIds as $id) {
        $id = (int)$id;
        if ($id > 0) $result[] = $id;
      }
    }

    $singleBuildingId = (int)$singleBuildingId;
    if ($singleBuildingId > 0) {
      $result[] = $singleBuildingId;
    }

    $result = array_values(array_unique($result));
    sort($result);

    return $result;
  }

  private static function primaryBuildingId(array $buildingIds, $fallback = null): ?int {
    if (!empty($buildingIds)) {
      return (int)$buildingIds[0];
    }

    $fallback = (int)$fallback;
    return $fallback > 0 ? $fallback : null;
  }

  private static function csvToIntArray(?string $csv): array {
    if (!$csv) return [];

    $parts = array_filter(array_map('trim', explode(',', $csv)), static fn($v) => $v !== '');
    return array_values(array_map('intval', $parts));
  }

  private static function nullableInt($value): ?int {
    if ($value === '' || $value === null) {
      return null;
    }

    $int = (int)$value;
    return $int > 0 ? $int : null;
  }
}