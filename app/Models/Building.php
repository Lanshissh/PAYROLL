<?php
namespace App\Models;

final class Building extends BaseModel {
  private static bool $activeColumnReady = false;

  public static function all(): array {
    self::ensureActiveColumn();

    return self::pdo()->query("
      SELECT b.*, hg.name AS holiday_group_name
      FROM buildings b
      LEFT JOIN holiday_groups hg ON hg.id = b.holiday_group_id
      WHERE b.is_active = 1
      ORDER BY b.id DESC
    ")->fetchAll();
  }

  public static function findByNameOrCode(string $value): ?array {
    self::ensureActiveColumn();

    $value = trim($value);
    if ($value === '') {
      return null;
    }

    $st = self::pdo()->prepare("
      SELECT b.*, hg.name AS holiday_group_name
      FROM buildings b
      LEFT JOIN holiday_groups hg ON hg.id = b.holiday_group_id
      WHERE (
          LOWER(b.name) = LOWER(?)
          OR LOWER(b.building_code) = LOWER(?)
        )
        AND b.is_active = 1
      LIMIT 1
    ");
    $st->execute([$value, $value]);
    $row = $st->fetch();

    return $row ?: null;
  }

  public static function find(int $id): ?array {
    self::ensureActiveColumn();

    $st = self::pdo()->prepare("
      SELECT b.*, hg.name AS holiday_group_name
      FROM buildings b
      LEFT JOIN holiday_groups hg ON hg.id = b.holiday_group_id
      WHERE b.id=?
    ");
    $st->execute([$id]);
    $row = $st->fetch();
    return $row ?: null;
  }

  public static function create(array $data): int {
    self::ensureActiveColumn();

    $st = self::pdo()->prepare("
      INSERT INTO buildings (building_code, name, address, holiday_group_id, created_at)
      VALUES (?, ?, ?, ?, NOW())
    ");
    $st->execute([
      $data['building_code'] ?? '',
      $data['name'] ?? '',
      $data['address'] ?? '',
      self::normalizeHolidayGroupId((int)($data['holiday_group_id'] ?? 0))
    ]);
    return (int)self::pdo()->lastInsertId();
  }

  public static function update(int $id, array $data): void {
    self::ensureActiveColumn();

    $st = self::pdo()->prepare("
      UPDATE buildings
      SET building_code = ?, name = ?, address = ?, holiday_group_id = ?
      WHERE id = ?
    ");
    $st->execute([
      $data['building_code'] ?? '',
      $data['name'] ?? '',
      $data['address'] ?? '',
      self::normalizeHolidayGroupId((int)($data['holiday_group_id'] ?? 0)),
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

    $defaultGroupId = Holiday::defaultGroupId();

    self::retryOnDisconnect(static function ($pdo): void {
      $pdo->exec("
        ALTER TABLE buildings
        ADD COLUMN IF NOT EXISTS is_active TINYINT(1) NOT NULL DEFAULT 1 AFTER address
      ");
    });

    self::retryOnDisconnect(static function ($pdo) use ($defaultGroupId): void {
      $pdo->exec("
        ALTER TABLE buildings
        ADD COLUMN IF NOT EXISTS holiday_group_id int(11) NOT NULL DEFAULT {$defaultGroupId} AFTER address
      ");
      $pdo->exec("UPDATE buildings SET holiday_group_id = {$defaultGroupId} WHERE holiday_group_id IS NULL OR holiday_group_id <= 0");
      $pdo->exec("UPDATE buildings SET is_active = 1 WHERE is_active IS NULL");
    });

    self::$activeColumnReady = true;
  }

  private static function normalizeHolidayGroupId(int $groupId): int {
    if ($groupId > 0 && Holiday::findGroup($groupId)) {
      return $groupId;
    }

    return Holiday::defaultGroupId();
  }
}
