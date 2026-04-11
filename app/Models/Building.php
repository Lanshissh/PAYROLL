<?php
namespace App\Models;

final class Building extends BaseModel {
  public static function all(): array {
    return self::pdo()->query("SELECT * FROM buildings ORDER BY id DESC")->fetchAll();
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
}