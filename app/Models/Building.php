<?php
namespace App\Models;

final class Building extends BaseModel {
  public static function all(): array {
    return self::pdo()->query("SELECT * FROM buildings ORDER BY id DESC")->fetchAll();
  }

  public static function findByNameOrCode(string $value): ?array {
    $value = trim($value);
    if ($value === '') {
      return null;
    }

    $st = self::pdo()->prepare("
      SELECT *
      FROM buildings
      WHERE LOWER(name) = LOWER(?)
         OR LOWER(building_code) = LOWER(?)
      LIMIT 1
    ");
    $st->execute([$value, $value]);
    $row = $st->fetch();

    return $row ?: null;
  }

  public static function find(int $id): ?array {
    $st = self::pdo()->prepare("SELECT * FROM buildings WHERE id=?");
    $st->execute([$id]);
    $row = $st->fetch();
    return $row ?: null;
  }

  public static function create(array $data): int {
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
    $st = self::pdo()->prepare("DELETE FROM buildings WHERE id=?");
    $st->execute([$id]);
  }

  public static function nextBuildingCode(): string {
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
}
