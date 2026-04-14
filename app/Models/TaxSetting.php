<?php
namespace App\Models;

final class TaxSetting extends BaseModel {
  private static bool $tableReady = false;

  private static function ensureTable(): void {
    if (self::$tableReady) {
      return;
    }

    self::pdo()->exec("
      CREATE TABLE IF NOT EXISTS tax_settings (
        id int(11) NOT NULL AUTO_INCREMENT,
        vat_rate decimal(10,4) NOT NULL DEFAULT 0.0000,
        withholding_rate decimal(10,4) NOT NULL DEFAULT 0.0000,
        notes varchar(255) DEFAULT NULL,
        updated_by int(11) DEFAULT NULL,
        created_at datetime NOT NULL DEFAULT current_timestamp(),
        updated_at datetime DEFAULT NULL,
        PRIMARY KEY (id),
        KEY idx_tax_settings_updated_by (updated_by)
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
    ");

    self::pdo()->exec("ALTER TABLE tax_settings ADD COLUMN IF NOT EXISTS name varchar(120) DEFAULT NULL AFTER id");
    self::pdo()->exec("ALTER TABLE tax_settings ADD COLUMN IF NOT EXISTS description varchar(255) DEFAULT NULL AFTER name");

    self::$tableReady = true;
  }

  public static function all(): array {
    self::ensureTable();

    return self::pdo()->query("
      SELECT *
      FROM tax_settings
      ORDER BY id DESC
    ")->fetchAll();
  }

  public static function find(int $id): ?array {
    self::ensureTable();

    $st = self::pdo()->prepare("
      SELECT *
      FROM tax_settings
      WHERE id = ?
      LIMIT 1
    ");
    $st->execute([$id]);
    $row = $st->fetch();

    if ($row) {
      return $row;
    }

    return [
      'id' => null,
      'name' => '',
      'description' => '',
      'vat_rate' => '0.0000',
      'withholding_rate' => '0.0000',
      'notes' => '',
    ];
  }

  public static function current(): ?array {
    self::ensureTable();

    $row = self::pdo()->query("
      SELECT *
      FROM tax_settings
      ORDER BY COALESCE(updated_at, created_at) DESC, id DESC
      LIMIT 1
    ")->fetch();

    return is_array($row) ? $row : null;
  }

  public static function save(array $data): void {
    self::ensureTable();

    $id = (int)($data['id'] ?? 0);

    if ($id > 0) {
      $st = self::pdo()->prepare("
        UPDATE tax_settings
        SET name = ?,
            description = ?,
            vat_rate = ?,
            withholding_rate = ?,
            notes = ?,
            updated_by = ?,
            updated_at = NOW()
        WHERE id = ?
      ");
      $st->execute([
        $data['name'],
        $data['description'] !== '' ? $data['description'] : null,
        $data['vat_rate'],
        $data['withholding_rate'],
        $data['notes'] !== '' ? $data['notes'] : null,
        $data['updated_by'],
        $id,
      ]);
      return;
    }

    $st = self::pdo()->prepare("
      INSERT INTO tax_settings (
        name,
        description,
        vat_rate,
        withholding_rate,
        notes,
        updated_by,
        created_at,
        updated_at
      ) VALUES (?, ?, ?, ?, ?, ?, NOW(), NOW())
    ");
    $st->execute([
      $data['name'],
      $data['description'] !== '' ? $data['description'] : null,
      $data['vat_rate'],
      $data['withholding_rate'],
      $data['notes'] !== '' ? $data['notes'] : null,
      $data['updated_by'],
    ]);
  }

  public static function delete(int $id): void {
    self::ensureTable();

    $st = self::pdo()->prepare("
      DELETE FROM tax_settings
      WHERE id = ?
    ");
    $st->execute([$id]);
  }
}
