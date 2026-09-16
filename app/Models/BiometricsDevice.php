<?php
namespace App\Models;

use PDO;

final class BiometricsDevice extends BaseModel {
  private static bool $enrollmentColumnReady = false;

  public static function all(): array {
    self::ensureEnrollmentColumn();

    return self::pdo()->query("
      SELECT bd.*, b.name AS building_name, b.building_code
      FROM biometrics_devices bd
      JOIN buildings b ON b.id = bd.building_id
      ORDER BY bd.is_enrollment_device DESC, bd.id DESC
    ")->fetchAll();
  }

  public static function find(int $id): ?array {
    self::ensureEnrollmentColumn();

    $st = self::pdo()->prepare("
      SELECT bd.*, b.name AS building_name, b.building_code
      FROM biometrics_devices bd
      JOIN buildings b ON b.id = bd.building_id
      WHERE bd.id = ?
      LIMIT 1
    ");
    $st->execute([$id]);
    $row = $st->fetch();
    return $row ?: null;
  }

  public static function findByNetworkAddress(string $ipAddress, int $port = 4370): ?array {
    self::ensureEnrollmentColumn();

    $st = self::pdo()->prepare("
      SELECT bd.*, b.name AS building_name, b.building_code
      FROM biometrics_devices bd
      JOIN buildings b ON b.id = bd.building_id
      WHERE bd.ip_address = ?
        AND bd.port = ?
      LIMIT 1
    ");
    $st->execute([trim($ipAddress), (int)$port]);
    $row = $st->fetch();
    return $row ?: null;
  }

  public static function activeByBuilding(int $buildingId): array {
    self::ensureEnrollmentColumn();

    if ($buildingId <= 0) {
      return [];
    }

    $st = self::pdo()->prepare("
      SELECT bd.*, b.name AS building_name, b.building_code
      FROM biometrics_devices bd
      JOIN buildings b ON b.id = bd.building_id
      WHERE bd.building_id = ?
        AND bd.is_active = 1
      ORDER BY bd.is_enrollment_device DESC, bd.id ASC
    ");
    $st->execute([$buildingId]);
    return $st->fetchAll();
  }

  public static function create(array $data): int {
    self::ensureEnrollmentColumn();

    $pdo = self::pdo();
    $pdo->beginTransaction();

    try {
      $st = $pdo->prepare("
        INSERT INTO biometrics_devices (
          building_id,
          device_name,
          device_model,
          ip_address,
          port,
          serial_number,
          notes,
          is_active,
          is_enrollment_device,
          created_at
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
      ");
      $st->execute([
        (int)($data['building_id'] ?? 0),
        trim((string)($data['device_name'] ?? '')),
        trim((string)($data['device_model'] ?? 'K40')),
        trim((string)($data['ip_address'] ?? '')),
        (int)($data['port'] ?? 4370),
        self::nullIfBlank($data['serial_number'] ?? null),
        self::nullIfBlank($data['notes'] ?? null),
        !empty($data['is_active']) ? 1 : 0,
        !empty($data['is_enrollment_device']) ? 1 : 0,
      ]);

      $id = (int)$pdo->lastInsertId();
      if (!empty($data['is_enrollment_device'])) {
        self::setEnrollmentDeviceForBuilding($pdo, (int)($data['building_id'] ?? 0), $id);
      }

      $pdo->commit();
      return $id;
    } catch (\Throwable $e) {
      if ($pdo->inTransaction()) {
        $pdo->rollBack();
      }
      throw $e;
    }
  }

  public static function update(int $id, array $data): void {
    self::ensureEnrollmentColumn();

    $existing = self::find($id);
    if (!$existing) {
      return;
    }

    $pdo = self::pdo();
    $pdo->beginTransaction();

    try {
      $st = $pdo->prepare("
        UPDATE biometrics_devices
        SET building_id = ?,
            device_name = ?,
            device_model = ?,
            ip_address = ?,
            port = ?,
            serial_number = ?,
            notes = ?,
            is_active = ?,
            is_enrollment_device = ?,
            updated_at = NOW()
        WHERE id = ?
      ");
      $st->execute([
        (int)($data['building_id'] ?? 0),
        trim((string)($data['device_name'] ?? '')),
        trim((string)($data['device_model'] ?? 'K40')),
        trim((string)($data['ip_address'] ?? '')),
        (int)($data['port'] ?? 4370),
        self::nullIfBlank($data['serial_number'] ?? null),
        self::nullIfBlank($data['notes'] ?? null),
        !empty($data['is_active']) ? 1 : 0,
        !empty($data['is_enrollment_device']) ? 1 : 0,
        $id,
      ]);

      if (!empty($data['is_enrollment_device'])) {
        self::setEnrollmentDeviceForBuilding($pdo, (int)($data['building_id'] ?? 0), $id);
      } elseif ((int)($existing['building_id'] ?? 0) !== (int)($data['building_id'] ?? 0) && !empty($existing['is_enrollment_device'])) {
        $clear = $pdo->prepare("
          UPDATE biometrics_devices
          SET is_enrollment_device = 0,
              updated_at = NOW()
          WHERE id = ?
        ");
        $clear->execute([$id]);
      }

      $pdo->commit();
    } catch (\Throwable $e) {
      if ($pdo->inTransaction()) {
        $pdo->rollBack();
      }
      throw $e;
    }
  }

  public static function delete(int $id): void {
    self::deactivate($id);
  }

  public static function deactivate(int $id): void {
    self::ensureEnrollmentColumn();

    $st = self::pdo()->prepare("
      UPDATE biometrics_devices
      SET is_active = 0,
          is_enrollment_device = 0,
          updated_at = NOW()
      WHERE id = ?
    ");
    $st->execute([$id]);
  }

  public static function updateIpAddress(int $id, string $ipAddress): bool {
    $ipAddress = trim($ipAddress);
    if ($id <= 0 || filter_var($ipAddress, FILTER_VALIDATE_IP) === false) {
      return false;
    }

    $st = self::pdo()->prepare("
      UPDATE biometrics_devices
      SET ip_address = ?,
          updated_at = NOW()
      WHERE id = ?
    ");
    $st->execute([$ipAddress, $id]);

    return $st->rowCount() > 0;
  }

  private static function ensureEnrollmentColumn(): void {
    if (self::$enrollmentColumnReady) {
      return;
    }

    self::retryOnDisconnect(static function (PDO $pdo): void {
      $existsSt = $pdo->prepare("SHOW COLUMNS FROM biometrics_devices LIKE 'is_enrollment_device'");
      $existsSt->execute();

      $columnWasCreated = false;
      if (!$existsSt->fetch()) {
        $pdo->exec("
          ALTER TABLE biometrics_devices
          ADD COLUMN is_enrollment_device TINYINT(1) NOT NULL DEFAULT 0 AFTER is_active
        ");
        $columnWasCreated = true;
      }

      if ($columnWasCreated) {
        $buildingIds = $pdo->query("
          SELECT building_id
          FROM biometrics_devices
          GROUP BY building_id
          HAVING SUM(CASE WHEN is_enrollment_device = 1 THEN 1 ELSE 0 END) = 0
        ")->fetchAll(PDO::FETCH_COLUMN);

        $pickEnrollment = $pdo->prepare("
          UPDATE biometrics_devices
          SET is_enrollment_device = 1,
              updated_at = NOW()
          WHERE id = (
            SELECT id
            FROM (
              SELECT id
              FROM biometrics_devices
              WHERE building_id = ?
              ORDER BY is_active DESC, id ASC
              LIMIT 1
            ) picked
          )
        ");

        foreach ($buildingIds as $buildingId) {
          $pickEnrollment->execute([(int)$buildingId]);
        }
      }
    });

    self::$enrollmentColumnReady = true;
  }

  private static function setEnrollmentDeviceForBuilding(PDO $pdo, int $buildingId, int $deviceId): void {
    if ($buildingId <= 0 || $deviceId <= 0) {
      return;
    }

    $clear = $pdo->prepare("
      UPDATE biometrics_devices
      SET is_enrollment_device = 0,
          updated_at = NOW()
      WHERE building_id = ?
        AND id <> ?
    ");
    $clear->execute([$buildingId, $deviceId]);

    $mark = $pdo->prepare("
      UPDATE biometrics_devices
      SET is_enrollment_device = 1,
          updated_at = NOW()
      WHERE id = ?
    ");
    $mark->execute([$deviceId]);
  }

  private static function nullIfBlank($value): ?string {
    $value = trim((string)$value);
    return $value === '' ? null : $value;
  }
}
