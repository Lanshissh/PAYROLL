<?php
namespace App\Models;

final class User extends BaseModel {
  private static bool $passwordPolicyColumnsReady = false;
  private static bool $emailColumnReady = false;
  private static bool $operationRoleSchemaReady = false;

  /**
   * Central list of allowed system roles.
   */
  public static function roles(): array {
    return [
      'admin',
      'operation',
      'finance',
      'agency',
      'bu_head',
      'treasury',
    ];
  }

  public static function findByUsername(string $username): ?array {
    self::ensurePasswordPolicyColumns();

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

  public static function findByEmail(string $email): ?array {
    self::ensurePasswordPolicyColumns();

    $email = trim($email);
    if ($email === '') {
      return null;
    }

    $st = self::pdo()->prepare(
      "SELECT u.*,
              GROUP_CONCAT(DISTINCT ub.building_id ORDER BY ub.building_id SEPARATOR ',') AS building_ids_csv,
              GROUP_CONCAT(DISTINCT b2.name ORDER BY b2.name SEPARATOR ', ') AS building_names
       FROM users u
       LEFT JOIN user_buildings ub ON ub.user_id = u.id
       LEFT JOIN buildings b2 ON b2.id = ub.building_id
       WHERE u.email = ?
       GROUP BY u.id
       LIMIT 1"
    );
    $st->execute([$email]);
    $row = $st->fetch();
    if (!$row) return null;

    $row['building_ids'] = self::csvToIntArray($row['building_ids_csv'] ?? null);
    return $row;
  }

  public static function findByEmployeeId(int $employeeId): ?array {
    // Current users table does not have employee_id.
    // Keep method for backward compatibility and return null.
    return null;
  }

  public static function find(int $id): ?array {
    self::ensurePasswordPolicyColumns();

    $st = self::pdo()->prepare(
      "SELECT u.*,
              a.name AS agency_name,
              b.name AS building_name,
              GROUP_CONCAT(DISTINCT ub.building_id ORDER BY ub.building_id SEPARATOR ',') AS building_ids_csv,
              GROUP_CONCAT(DISTINCT b2.name ORDER BY b2.name SEPARATOR ', ') AS multi_building_names
       FROM users u
       LEFT JOIN agencies a ON a.id = u.agency_id
       LEFT JOIN buildings b ON b.id = u.building_id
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
    $row['employee_no'] = null;
    $row['employee_name'] = null;
    return $row;
  }

  public static function all(): array {
    self::ensurePasswordPolicyColumns();

    $rows = self::pdo()->query(
      "SELECT u.*,
              a.name AS agency_name,
              b.name AS building_name,
              GROUP_CONCAT(DISTINCT ub.building_id ORDER BY ub.building_id SEPARATOR ',') AS building_ids_csv,
              GROUP_CONCAT(DISTINCT b2.name ORDER BY b2.name SEPARATOR ', ') AS multi_building_names
       FROM users u
       LEFT JOIN agencies a ON a.id = u.agency_id
       LEFT JOIN buildings b ON b.id = u.building_id
       LEFT JOIN user_buildings ub ON ub.user_id = u.id
       LEFT JOIN buildings b2 ON b2.id = ub.building_id
       GROUP BY u.id
       ORDER BY u.id DESC"
    )->fetchAll();

    foreach ($rows as &$row) {
      $row['building_ids'] = self::csvToIntArray($row['building_ids_csv'] ?? null);
      $row['building_names'] = $row['multi_building_names'] ?: ($row['building_name'] ?? '');
      $row['employee_no'] = null;
      $row['employee_name'] = null;
    }
    unset($row);

    return $rows;
  }

  public static function create(array $data): int {
    self::ensurePasswordPolicyColumns();

    $isActive = (int)($data['is_active'] ?? 1);
    $deactivatedAt = $isActive === 1 ? null : self::now();
    $buildingIds = self::normalizeBuildingIds($data['building_ids'] ?? null, $data['building_id'] ?? null);
    $primaryBuildingId = self::primaryBuildingId($buildingIds, $data['building_id'] ?? null);

    $st = self::pdo()->prepare(
      "INSERT INTO users (user_code, name, username, email, password_hash, must_change_password, role, agency_id, building_id, is_active, deactivated_at, created_at)
       VALUES (?,?,?,?,?,?,?,?,?,?,?,NOW())"
    );
    $st->execute([
      $data['user_code'] ?? null,
      $data['name'],
      $data['username'],
      self::nullableString($data['email'] ?? null),
      $data['password_hash'],
      (int)($data['must_change_password'] ?? 0),
      $data['role'],
      self::nullableInt($data['agency_id'] ?? null),
      $primaryBuildingId,
      $isActive,
      $deactivatedAt,
    ]);

    $userId = (int)self::pdo()->lastInsertId();
    self::syncBuildings($userId, $buildingIds);

    return $userId;
  }

  public static function update(int $id, array $data): void {
    self::ensurePasswordPolicyColumns();

    $current = self::find($id);
    $isActive = (int)($data['is_active'] ?? 1);
    $deactivatedAt = self::resolveDeactivatedAt($current, $isActive);
    $buildingIds = self::normalizeBuildingIds($data['building_ids'] ?? null, $data['building_id'] ?? null);
    $primaryBuildingId = self::primaryBuildingId($buildingIds, $data['building_id'] ?? null);

    $st = self::pdo()->prepare(
      "UPDATE users
       SET user_code=?, name=?, username=?, email=?, role=?, agency_id=?, building_id=?, is_active=?, deactivated_at=?, updated_at=NOW()
       WHERE id=?"
    );
    $st->execute([
      $data['user_code'] ?? null,
      $data['name'],
      $data['username'],
      self::nullableString($data['email'] ?? null),
      $data['role'],
      self::nullableInt($data['agency_id'] ?? null),
      $primaryBuildingId,
      $isActive,
      $deactivatedAt,
      $id
    ]);

    self::syncBuildings($id, $buildingIds);
  }

  public static function updatePassword(int $id, string $hash, ?bool $mustChangePassword = null): void {
    self::ensurePasswordPolicyColumns();

    if ($mustChangePassword === null) {
      $st = self::pdo()->prepare("UPDATE users SET password_hash=?, updated_at=NOW() WHERE id=?");
      $st->execute([$hash, $id]);
      return;
    }

    $st = self::pdo()->prepare("UPDATE users SET password_hash=?, must_change_password=?, updated_at=NOW() WHERE id=?");
    $st->execute([$hash, $mustChangePassword ? 1 : 0, $id]);
  }

  public static function setActiveStatus(int $id, bool $isActive): void {
    $current = self::find($id);
    if (!$current) {
      return;
    }

    $activeValue = $isActive ? 1 : 0;
    $deactivatedAt = self::resolveDeactivatedAt($current, $activeValue);

    $st = self::pdo()->prepare("
      UPDATE users
      SET is_active = ?, deactivated_at = ?, updated_at = NOW()
      WHERE id = ?
    ");
    $st->execute([$activeValue, $deactivatedAt, $id]);
  }

  public static function delete(int $id): void {
    $st = self::pdo()->prepare("DELETE FROM users WHERE id=?");
    $st->execute([$id]);
  }

  public static function purgeExpiredDeactivated(int $days = 7): int {
    self::ensurePasswordPolicyColumns();

    $days = max(1, $days);
    $cutoff = date('Y-m-d H:i:s', strtotime("-{$days} days"));

    $st = self::pdo()->prepare("
      SELECT id, user_code, name, username, role, deactivated_at
      FROM users
      WHERE is_active = 0
        AND deactivated_at IS NOT NULL
        AND deactivated_at <= ?
      ORDER BY id ASC
    ");
    $st->execute([$cutoff]);
    $expiredUsers = $st->fetchAll();

    if (!$expiredUsers) {
      return 0;
    }

    foreach ($expiredUsers as $user) {
      self::delete((int)$user['id']);
      AuditLog::log(
        null,
        'auto_delete',
        "Automatically deleted deactivated user after {$days} days\n" .
        "User ID: " . (int)$user['id'] . "\n" .
        "User Code: " . (string)($user['user_code'] ?? '-') . "\n" .
        "Username: " . (string)($user['username'] ?? '-') . "\n" .
        "Name: " . (string)($user['name'] ?? '-') . "\n" .
        "Role: " . (string)($user['role'] ?? '-') . "\n" .
        "Deactivated At: " . (string)($user['deactivated_at'] ?? '-')
      );
    }

    return count($expiredUsers);
  }

  public static function nextUserCode(): string {
    $rows = self::pdo()->query("
      SELECT user_code
      FROM users
      WHERE user_code LIKE 'USR-%'
    ")->fetchAll();

    $usedNumbers = [];
    foreach ($rows as $row) {
      $code = (string)($row['user_code'] ?? '');
      if (preg_match('/^USR-(\d+)$/', $code, $matches)) {
        $usedNumbers[(int)$matches[1]] = true;
      }
    }

    $nextNumber = 1;
    while (isset($usedNumbers[$nextNumber])) {
      $nextNumber++;
    }

    return sprintf('USR-%03d', $nextNumber);
  }

  public static function buildingIds(int $userId): array {
    $st = self::pdo()->prepare("SELECT building_id FROM user_buildings WHERE user_id=? ORDER BY building_id ASC");
    $st->execute([$userId]);
    return array_map('intval', array_column($st->fetchAll(), 'building_id'));
  }

  public static function ensurePasswordPolicyColumns(): void {
    if (self::$passwordPolicyColumnsReady) {
      self::ensureEmailColumn();
      self::ensureOperationRoleSchema();
      return;
    }

    self::retryOnDisconnect(static function (\PDO $pdo): void {
      $st = $pdo->prepare("SHOW COLUMNS FROM users LIKE 'must_change_password'");
      $st->execute();

      if ($st->fetch()) {
        return;
      }

      $pdo->exec("
        ALTER TABLE users
        ADD COLUMN must_change_password tinyint(1) NOT NULL DEFAULT 0 AFTER password_hash
      ");
    });

    self::$passwordPolicyColumnsReady = true;
    self::ensureEmailColumn();
    self::ensureOperationRoleSchema();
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

  private static function nullableString($value): ?string {
    if ($value === null) {
      return null;
    }

    $value = trim((string)$value);
    return $value === '' ? null : $value;
  }

  private static function ensureEmailColumn(): void {
    if (self::$emailColumnReady) {
      return;
    }

    self::retryOnDisconnect(static function (\PDO $pdo): void {
      $st = $pdo->prepare("SHOW COLUMNS FROM users LIKE 'email'");
      $st->execute();

      if ($st->fetch()) {
        return;
      }

      $pdo->exec("
        ALTER TABLE users
        ADD COLUMN email varchar(160) DEFAULT NULL AFTER username
      ");
    });

    self::$emailColumnReady = true;
  }

  private static function ensureOperationRoleSchema(): void {
    if (self::$operationRoleSchemaReady) {
      return;
    }

    self::retryOnDisconnect(static function (\PDO $pdo): void {
      $legacyRole = 'oper' . 'ator';
      $legacyName = 'Oper' . 'ator';

      try {
        $pdo->exec("
          ALTER TABLE users
          MODIFY role enum('admin','{$legacyRole}','operation','agency','finance','bu_head','treasury') NOT NULL
        ");
      } catch (\Throwable $e) {
      }

      try {
        $st = $pdo->prepare("UPDATE users SET role = 'operation' WHERE role = ?");
        $st->execute([$legacyRole]);
      } catch (\Throwable $e) {
      }

      try {
        $exists = $pdo->prepare("SELECT id FROM users WHERE username = ? LIMIT 1");
        $exists->execute(['operation']);
        if (!$exists->fetch()) {
          $st = $pdo->prepare("UPDATE users SET username = 'operation' WHERE username = ?");
          $st->execute([$legacyRole]);
        }
      } catch (\Throwable $e) {
      }

      try {
        $st = $pdo->prepare("UPDATE users SET name = 'Operation' WHERE name = ?");
        $st->execute([$legacyName]);
      } catch (\Throwable $e) {
      }

      try {
        $pdo->exec("
          ALTER TABLE users
          MODIFY role enum('admin','operation','agency','finance','bu_head','treasury') NOT NULL
        ");
      } catch (\Throwable $e) {
      }
    });

    self::$operationRoleSchemaReady = true;
  }

  private static function resolveDeactivatedAt(?array $current, int $isActive): ?string {
    if ($isActive === 1) {
      return null;
    }

    $existing = $current['deactivated_at'] ?? null;
    if (is_string($existing) && trim($existing) !== '') {
      return $existing;
    }

    $wasActive = (int)($current['is_active'] ?? 1) === 1;
    return $wasActive ? self::now() : self::now();
  }

  private static function now(): string {
    return date('Y-m-d H:i:s');
  }
}
