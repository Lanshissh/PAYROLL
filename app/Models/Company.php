<?php
namespace App\Models;

use PDO;

final class Company extends BaseModel {

  public static function all(): array {
    return self::pdo()->query("SELECT * FROM companies ORDER BY id DESC")->fetchAll();
  }

  public static function find(int $id): ?array {
    $st = self::pdo()->prepare("SELECT * FROM companies WHERE id = ?");
    $st->execute([$id]);
    $row = $st->fetch();
    return $row ?: null;
  }

  public static function create(array $data): int {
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
    $pdo = self::pdo();

    $st = $pdo->prepare("DELETE FROM company_buildings WHERE company_id = ?");
    $st->execute([$id]);

    $st = $pdo->prepare("DELETE FROM companies WHERE id = ?");
    $st->execute([$id]);
  }

  public static function getBuildingIds(int $companyId): array {
    $st = self::pdo()->prepare("
      SELECT building_id
      FROM company_buildings
      WHERE company_id = ?
      ORDER BY building_id ASC
    ");
    $st->execute([$companyId]);

    return array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
  }

  public static function isBuildingAssignedToAnotherCompany(int $buildingId, ?int $excludeCompanyId = null): bool {
    $sql = "
      SELECT COUNT(*)
      FROM company_buildings
      WHERE building_id = ?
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
}
