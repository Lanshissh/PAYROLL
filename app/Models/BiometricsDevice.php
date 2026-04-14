<?php
namespace App\Models;

final class BiometricsDevice extends BaseModel {
  public static function all(): array {
    return self::pdo()->query("
      SELECT bd.*, b.name AS building_name, b.building_code
      FROM biometrics_devices bd
      JOIN buildings b ON b.id = bd.building_id
      ORDER BY bd.id DESC
    ")->fetchAll();
  }

  public static function find(int $id): ?array {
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

  public static function create(array $data): int {
    $st = self::pdo()->prepare("
      INSERT INTO biometrics_devices (
        building_id,
        device_name,
        device_model,
        ip_address,
        port,
        serial_number,
        notes,
        is_active,
        created_at
      ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())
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
    ]);
    return (int)self::pdo()->lastInsertId();
  }

  public static function update(int $id, array $data): void {
    $st = self::pdo()->prepare("
      UPDATE biometrics_devices
      SET building_id = ?,
          device_name = ?,
          device_model = ?,
          ip_address = ?,
          port = ?,
          serial_number = ?,
          notes = ?,
          is_active = ?,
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
      $id,
    ]);
  }

  public static function delete(int $id): void {
    $st = self::pdo()->prepare("DELETE FROM biometrics_devices WHERE id = ?");
    $st->execute([$id]);
  }

  private static function nullIfBlank($value): ?string {
    $value = trim((string)$value);
    return $value === '' ? null : $value;
  }
}
