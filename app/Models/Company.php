<?php
namespace App\Models;

use PDO;

final class Company extends BaseModel {
  private static bool $deleteRestrictionReady = false;
  private static bool $activeColumnReady = false;

  public static function all(): array {
    self::ensureDeleteRestriction();
    self::ensureActiveColumn();

    return self::pdo()->query("
      SELECT *
      FROM companies
      WHERE is_active = 1
      ORDER BY id DESC
    ")->fetchAll();
  }

  public static function find(int $id): ?array {
    self::ensureDeleteRestriction();
    self::ensureActiveColumn();

    $st = self::pdo()->prepare("SELECT * FROM companies WHERE id = ?");
    $st->execute([$id]);
    $row = $st->fetch();
    return $row ?: null;
  }

  public static function create(array $data): int {
    self::ensureDeleteRestriction();
    self::ensureActiveColumn();

    $st = self::pdo()->prepare("
      INSERT INTO companies (company_code, name, created_at)
      VALUES (?, ?, NOW())
    ");
    $st->execute([
      $data['company_code'] ?? '',
      $data['name'] ?? ''
    ]);

    return (int) self::pdo()->lastInsertId();
  }

  public static function update(int $id, array $data): void {
    self::ensureDeleteRestriction();
    self::ensureActiveColumn();

    $st = self::pdo()->prepare("
      UPDATE companies
      SET company_code = ?, name = ?
      WHERE id = ?
    ");
    $st->execute([
      $data['company_code'] ?? '',
      $data['name'] ?? '',
      $id
    ]);
  }

  public static function delete(int $id): void {
    self::deactivate($id);
  }

  public static function deactivate(int $id): void {
    self::ensureDeleteRestriction();
    self::ensureActiveColumn();

    $st = self::pdo()->prepare("UPDATE companies SET is_active = 0, updated_at = NOW() WHERE id = ?");
    $st->execute([$id]);
  }

  public static function getBuildingIds(int $companyId): array {
    self::ensureDeleteRestriction();
    self::ensureActiveColumn();

    $st = self::pdo()->prepare("
      SELECT building_id
      FROM company_buildings
      WHERE company_id = ?
      ORDER BY building_id ASC
    ");
    $st->execute([$companyId]);

    return array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
  }

  public static function hasBuildings(int $companyId): bool {
    self::ensureDeleteRestriction();
    self::ensureActiveColumn();

    if ($companyId <= 0) {
      return false;
    }

    $st = self::pdo()->prepare("
      SELECT 1
      FROM company_buildings
      WHERE company_id = ?
      LIMIT 1
    ");
    $st->execute([$companyId]);

    return (bool) $st->fetchColumn();
  }

  public static function isBuildingAssignedToAnotherCompany(int $buildingId, ?int $excludeCompanyId = null): bool {
    self::ensureDeleteRestriction();
    self::ensureActiveColumn();

    $sql = "
      SELECT COUNT(*)
      FROM company_buildings
      JOIN companies c ON c.id = company_buildings.company_id
      WHERE company_buildings.building_id = ?
        AND c.is_active = 1
    ";

    $params = [$buildingId];

    if ($excludeCompanyId !== null && $excludeCompanyId > 0) {
      $sql .= " AND company_id <> ?";
      $params[] = $excludeCompanyId;
    }

    $st = self::pdo()->prepare($sql);
    $st->execute($params);

    return (int) $st->fetchColumn() > 0;
  }

  public static function syncBuildings(int $companyId, array $buildingIds): void {
    self::ensureDeleteRestriction();
    self::ensureActiveColumn();

    $pdo = self::pdo();

    $normalized = [];
    foreach ($buildingIds as $buildingId) {
      $buildingId = (int) $buildingId;
      if ($buildingId > 0) {
        $normalized[$buildingId] = $buildingId;
      }
    }

    $pdo->beginTransaction();

    try {
      $delete = $pdo->prepare("DELETE FROM company_buildings WHERE company_id = ?");
      $delete->execute([$companyId]);

      if (!empty($normalized)) {
        $insert = $pdo->prepare("
          INSERT INTO company_buildings (company_id, building_id)
          VALUES (?, ?)
        ");

        foreach ($normalized as $buildingId) {
          $insert->execute([$companyId, $buildingId]);
        }
      }

      $pdo->commit();
    } catch (\Throwable $e) {
      if ($pdo->inTransaction()) {
        $pdo->rollBack();
      }
      throw $e;
    }
  }

  public static function nextCompanyCode(): string {
    self::ensureDeleteRestriction();
    self::ensureActiveColumn();

    $rows = self::pdo()->query("
      SELECT company_code
      FROM companies
      WHERE company_code LIKE 'COMP-%'
    ")->fetchAll();

    $usedNumbers = [];
    foreach ($rows as $row) {
      $code = (string)($row['company_code'] ?? '');
      if (preg_match('/^COMP-(\d+)$/', $code, $matches)) {
        $usedNumbers[(int)$matches[1]] = true;
      }
    }

    $nextNumber = 1;
    while (isset($usedNumbers[$nextNumber])) {
      $nextNumber++;
    }

    return sprintf('COMP-%03d', $nextNumber);
  }

  private static function ensureActiveColumn(): void {
    if (self::$activeColumnReady) {
      return;
    }

    self::retryOnDisconnect(static function (PDO $pdo): void {
      $pdo->exec("
        ALTER TABLE companies
        ADD COLUMN IF NOT EXISTS is_active TINYINT(1) NOT NULL DEFAULT 1 AFTER name
      ");
      $pdo->exec("UPDATE companies SET is_active = 1 WHERE is_active IS NULL");
    });

    self::$activeColumnReady = true;
  }

  private static function ensureDeleteRestriction(): void {
    if (self::$deleteRestrictionReady) {
      return;
    }

    self::retryOnDisconnect(static function (PDO $pdo): void {
      $existsSt = $pdo->prepare("SHOW TABLES LIKE 'company_buildings'");
      $existsSt->execute();

      if (!$existsSt->fetch()) {
        return;
      }

      $constraintSt = $pdo->prepare("
        SELECT rc.CONSTRAINT_NAME, rc.DELETE_RULE
        FROM information_schema.REFERENTIAL_CONSTRAINTS rc
        JOIN information_schema.KEY_COLUMN_USAGE kcu
          ON kcu.CONSTRAINT_SCHEMA = rc.CONSTRAINT_SCHEMA
         AND kcu.CONSTRAINT_NAME = rc.CONSTRAINT_NAME
         AND kcu.TABLE_NAME = rc.TABLE_NAME
        WHERE rc.CONSTRAINT_SCHEMA = DATABASE()
          AND rc.TABLE_NAME = 'company_buildings'
          AND kcu.COLUMN_NAME = 'company_id'
          AND kcu.REFERENCED_TABLE_NAME = 'companies'
      ");
      $constraintSt->execute();

      $constraints = $constraintSt->fetchAll();
      $hasRestrict = false;

      foreach ($constraints as $constraint) {
        $name = (string)($constraint['CONSTRAINT_NAME'] ?? '');
        $deleteRule = strtoupper((string)($constraint['DELETE_RULE'] ?? ''));

        if ($deleteRule === 'RESTRICT') {
          $hasRestrict = true;
          continue;
        }

        if ($name === '') {
          continue;
        }

        $safeName = str_replace('`', '``', $name);
        $pdo->exec("ALTER TABLE company_buildings DROP FOREIGN KEY `{$safeName}`");
      }

      if ($hasRestrict) {
        return;
      }

      $pdo->exec("
        ALTER TABLE company_buildings
        ADD CONSTRAINT fk_cb_company
        FOREIGN KEY (company_id) REFERENCES companies (id)
        ON DELETE RESTRICT
      ");
    });

    self::$deleteRestrictionReady = true;
  }
}
