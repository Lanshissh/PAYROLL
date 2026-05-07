<?php
namespace App\Models;

final class Building extends BaseModel {
  private static bool $activeColumnReady = false;

  public static function all(): array {
    self::ensureActiveColumn();

    return self::pdo()->query("
      SELECT *
      FROM buildings
      WHERE is_active = 1
      ORDER BY id DESC
    ")->fetchAll();
  }

  public static function findByNameOrCode(string $value): ?array {
    self::ensureActiveColumn();

    $value = trim($value);
    if ($value === '') {
      return null;
    }

    $st = self::pdo()->prepare("
      SELECT *
      FROM buildings
      WHERE (
          LOWER(name) = LOWER(?)
          OR LOWER(building_code) = LOWER(?)
        )
        AND is_active = 1
      LIMIT 1
    ");
    $st->execute([$value, $value]);
    $row = $st->fetch();

    return $row ?: null;
  }

  public static function find(int $id): ?array {
    self::ensureActiveColumn();

    $st = self::pdo()->prepare("SELECT * FROM buildings WHERE id=?");
    $st->execute([$id]);
    $row = $st->fetch();
    return $row ?: null;
  }

  public static function create(array $data): int {
    self::ensureActiveColumn();

    $st = self::pdo()->prepare("
      INSERT INTO buildings (building_code, name, address, created_at)
      VALUES (?, ?, ?, NOW())
    ");
    $st->execute([
      $data['building_code'] ?? '',
      $data['name'] ?? '',
      $data['address'] ?? ''
    ]);
    return (int)self::pdo()->lastInsertId();
  }

  public static function update(int $id, array $data): void {
    self::ensureActiveColumn();

    $st = self::pdo()->prepare("
      UPDATE buildings
      SET building_code = ?, name = ?, address = ?
      WHERE id = ?
    ");
    $st->execute([
      $data['building_code'] ?? '',
      $data['name'] ?? '',
      $data['address'] ?? '',
      $id
    ]);
  }

  public static function delete(int $id): void {
    self::deactivate($id);
  }

  public static function deactivate(int $id): void {
    self::ensureActiveColumn();

    $st = self::pdo()->prepare("UPDATE buildings SET is_active = 0, updated_at = NOW() WHERE id=?");
    $st->execute([$id]);
  }

  public static function nextBuildingCode(): string {
    self::ensureActiveColumn();

    $rows = self::pdo()->query("
      SELECT building_code
      FROM buildings
      WHERE building_code LIKE 'BLDG-%'
    ")->fetchAll();

    $usedNumbers = [];
    foreach ($rows as $row) {
      $code = (string)($row['building_code'] ?? '');
      if (preg_match('/^BLDG-(\d+)$/', $code, $matches)) {
        $usedNumbers[(int)$matches[1]] = true;
      }
    }

    $nextNumber = 1;
    while (isset($usedNumbers[$nextNumber])) {
      $nextNumber++;
    }

    return sprintf('BLDG-%03d', $nextNumber);
  }

  private static function ensureActiveColumn(): void {
    if (self::$activeColumnReady) {
      return;
    }

    self::retryOnDisconnect(static function ($pdo): void {
      $pdo->exec("
        ALTER TABLE buildings
        ADD COLUMN IF NOT EXISTS is_active TINYINT(1) NOT NULL DEFAULT 1 AFTER address
      ");
      $pdo->exec("UPDATE buildings SET is_active = 1 WHERE is_active IS NULL");
    });

    self::$activeColumnReady = true;
  }
}
