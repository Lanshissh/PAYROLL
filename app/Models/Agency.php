<?php
namespace App\Models;

use PDO;

final class Agency extends BaseModel {
  private static bool $buildingPivotReady = false;

  public static function all(): array {
    self::ensureBuildingPivotTable();

    $rows = self::pdo()->query("
      SELECT
        a.*,
        GROUP_CONCAT(DISTINCT ab.building_id ORDER BY ab.building_id SEPARATOR ',') AS building_ids_csv,
        COALESCE(
          NULLIF(GROUP_CONCAT(DISTINCT b.name ORDER BY b.name SEPARATOR ', '), ''),
          pb.name
        ) AS building_name
      FROM agencies a
      LEFT JOIN agency_buildings ab ON ab.agency_id = a.id
      LEFT JOIN buildings b ON b.id = ab.building_id
      LEFT JOIN buildings pb ON pb.id = a.building_id
      GROUP BY a.id
      ORDER BY a.id DESC
    ")->fetchAll();

    return self::hydrateRows($rows);
  }

  public static function find(int $id): ?array {
    self::ensureBuildingPivotTable();

    $st = self::pdo()->prepare("
      SELECT
        a.*,
        GROUP_CONCAT(DISTINCT ab.building_id ORDER BY ab.building_id SEPARATOR ',') AS building_ids_csv,
        COALESCE(
          NULLIF(GROUP_CONCAT(DISTINCT b.name ORDER BY b.name SEPARATOR ', '), ''),
          pb.name
        ) AS building_name
      FROM agencies a
      LEFT JOIN agency_buildings ab ON ab.agency_id = a.id
      LEFT JOIN buildings b ON b.id = ab.building_id
      LEFT JOIN buildings pb ON pb.id = a.building_id
      WHERE a.id = ?
      GROUP BY a.id
      LIMIT 1
    ");
    $st->execute([$id]);
    $row = $st->fetch();

    return $row ? self::hydrateAgency($row) : null;
  }

  public static function create(array $data): int {
    self::ensureBuildingPivotTable();

    $buildingIds = self::normalizeBuildingIds($data['building_ids'] ?? null, $data['building_id'] ?? null);
    $primaryBuildingId = self::primaryBuildingId($buildingIds, $data['building_id'] ?? null);

    $st = self::pdo()->prepare("INSERT INTO agencies (agency_code, building_id, name, contact_person, contact_number, agency_rate, created_at) VALUES (?,?,?,?,?,?,NOW())");
    $st->execute([
      $data['agency_code'],
      $primaryBuildingId,
      $data['name'],
      $data['contact_person'],
      $data['contact_number'],
      $data['agency_rate']
    ]);

    $agencyId = (int)self::pdo()->lastInsertId();
    self::syncBuildings($agencyId, $buildingIds);

    return $agencyId;
  }

  public static function update(int $id, array $data): void {
    self::ensureBuildingPivotTable();

    $buildingIds = self::normalizeBuildingIds($data['building_ids'] ?? null, $data['building_id'] ?? null);
    $primaryBuildingId = self::primaryBuildingId($buildingIds, $data['building_id'] ?? null);

    $st = self::pdo()->prepare("UPDATE agencies SET agency_code=?, building_id=?, name=?, contact_person=?, contact_number=?, agency_rate=? WHERE id=?");
    $st->execute([
      $data['agency_code'],
      $primaryBuildingId,
      $data['name'],
      $data['contact_person'],
      $data['contact_number'],
      $data['agency_rate'],
      $id
    ]);

    self::syncBuildings($id, $buildingIds);
  }

  public static function delete(int $id): void {
    self::ensureBuildingPivotTable();

    $pdo = self::pdo();
    $pdo->beginTransaction();

    try {
      $st = $pdo->prepare("DELETE FROM agency_buildings WHERE agency_id = ?");
      $st->execute([$id]);

      $st = $pdo->prepare("DELETE FROM agencies WHERE id = ?");
      $st->execute([$id]);

      $pdo->commit();
    } catch (\Throwable $e) {
      if ($pdo->inTransaction()) {
        $pdo->rollBack();
      }
      throw $e;
    }
  }

  public static function getBuildingIds(int $agencyId): array {
    self::ensureBuildingPivotTable();

    $st = self::pdo()->prepare("
      SELECT building_id
      FROM agency_buildings
      WHERE agency_id = ?
      ORDER BY building_id ASC
    ");
    $st->execute([$agencyId]);

    $ids = array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
    if (!empty($ids)) {
      return $ids;
    }

    $agency = self::find($agencyId);
    return $agency ? self::assignedBuildingIds($agency) : [];
  }

  public static function syncBuildings(int $agencyId, array $buildingIds): void {
    self::ensureBuildingPivotTable();

    $normalized = self::normalizeBuildingIds($buildingIds);
    $primaryBuildingId = self::primaryBuildingId($normalized, null);
    $pdo = self::pdo();
    $pdo->beginTransaction();

    try {
      $delete = $pdo->prepare("DELETE FROM agency_buildings WHERE agency_id = ?");
      $delete->execute([$agencyId]);

      if (!empty($normalized)) {
        $insert = $pdo->prepare("
          INSERT INTO agency_buildings (agency_id, building_id, created_at)
          VALUES (?, ?, NOW())
        ");

        foreach ($normalized as $buildingId) {
          $insert->execute([$agencyId, $buildingId]);
        }
      }

      $update = $pdo->prepare("UPDATE agencies SET building_id = ?, updated_at = NOW() WHERE id = ?");
      $update->execute([$primaryBuildingId, $agencyId]);

      $pdo->commit();
    } catch (\Throwable $e) {
      if ($pdo->inTransaction()) {
        $pdo->rollBack();
      }
      throw $e;
    }
  }

  public static function assignedBuildingIds(array $agency): array {
    $ids = [];

    if (isset($agency['building_ids']) && is_array($agency['building_ids'])) {
      $ids = array_map('intval', $agency['building_ids']);
    } elseif (isset($agency['building_ids_csv'])) {
      $ids = self::csvToIntArray($agency['building_ids_csv']);
    }

    $primaryBuildingId = (int)($agency['building_id'] ?? 0);
    if ($primaryBuildingId > 0) {
      $ids[] = $primaryBuildingId;
    }

    $ids = array_values(array_unique(array_filter(array_map('intval', $ids), static fn($id) => $id > 0)));
    sort($ids);

    return $ids;
  }

  public static function usesBuilding(array $agency, int $buildingId): bool {
    if ($buildingId <= 0) {
      return false;
    }

    return in_array($buildingId, self::assignedBuildingIds($agency), true);
  }

  public static function overlapsBuildings(array $agency, array $buildingIds): bool {
    $buildingIds = array_values(array_unique(array_filter(array_map('intval', $buildingIds), static fn($id) => $id > 0)));
    if (empty($buildingIds)) {
      return false;
    }

    foreach (self::assignedBuildingIds($agency) as $agencyBuildingId) {
      if (in_array($agencyBuildingId, $buildingIds, true)) {
        return true;
      }
    }

    return false;
  }

  public static function buildingExistsCondition(string $agencyAlias, int $buildingCount): string {
    self::ensureBuildingPivotTable();

    if ($buildingCount <= 0) {
      return '1 = 0';
    }

    $placeholders = implode(',', array_fill(0, $buildingCount, '?'));

    return "EXISTS (
      SELECT 1
      FROM agency_buildings ab
      WHERE ab.agency_id = {$agencyAlias}.id
        AND ab.building_id IN ({$placeholders})
    )";
  }

  public static function nextAgencyCode(): string {
    $rows = self::pdo()->query("
      SELECT agency_code
      FROM agencies
      WHERE agency_code LIKE 'AGY-%'
    ")->fetchAll();

    $usedNumbers = [];
    foreach ($rows as $row) {
      $code = (string)($row['agency_code'] ?? '');
      if (preg_match('/^AGY-(\d+)$/', $code, $matches)) {
        $usedNumbers[(int)$matches[1]] = true;
      }
    }

    $nextNumber = 1;
    while (isset($usedNumbers[$nextNumber])) {
      $nextNumber++;
    }

    return sprintf('AGY-%03d', $nextNumber);
  }

  public static function ensureBuildingPivotTable(): void {
    if (self::$buildingPivotReady) {
      return;
    }

    self::retryOnDisconnect(static function (\PDO $pdo): void {
      $existsSt = $pdo->prepare("SHOW TABLES LIKE 'agency_buildings'");
      $existsSt->execute();

      if (!$existsSt->fetch()) {
        $pdo->exec("
          CREATE TABLE agency_buildings (
            id INT(11) NOT NULL AUTO_INCREMENT,
            agency_id INT(11) NOT NULL,
            building_id INT(11) NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY uniq_agency_building (agency_id, building_id),
            KEY idx_ab_building (building_id),
            CONSTRAINT fk_ab_agency FOREIGN KEY (agency_id) REFERENCES agencies (id) ON DELETE CASCADE,
            CONSTRAINT fk_ab_building FOREIGN KEY (building_id) REFERENCES buildings (id) ON DELETE CASCADE
          ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
        ");
      }

      $pdo->exec("
        INSERT IGNORE INTO agency_buildings (agency_id, building_id, created_at)
        SELECT id, building_id, NOW()
        FROM agencies
        WHERE building_id IS NOT NULL
          AND building_id > 0
      ");
    });

    self::$buildingPivotReady = true;
  }

  private static function hydrateRows(array $rows): array {
    foreach ($rows as &$row) {
      $row = self::hydrateAgency($row);
    }
    unset($row);

    return $rows;
  }

  private static function hydrateAgency(array $row): array {
    $row['building_ids'] = self::assignedBuildingIds($row);
    $row['building_names'] = (string)($row['building_name'] ?? '');

    return $row;
  }

  private static function normalizeBuildingIds($buildingIds, $singleBuildingId = null): array {
    $normalized = [];

    if (is_array($buildingIds)) {
      foreach ($buildingIds as $buildingId) {
        $buildingId = (int)$buildingId;
        if ($buildingId > 0) {
          $normalized[] = $buildingId;
        }
      }
    }

    $singleBuildingId = (int)$singleBuildingId;
    if ($singleBuildingId > 0) {
      $normalized[] = $singleBuildingId;
    }

    $normalized = array_values(array_unique($normalized));
    sort($normalized);

    return $normalized;
  }

  private static function primaryBuildingId(array $buildingIds, $fallback): ?int {
    if (!empty($buildingIds)) {
      return (int)$buildingIds[0];
    }

    $fallback = (int)$fallback;
    return $fallback > 0 ? $fallback : null;
  }

  private static function csvToIntArray($csv): array {
    if (!is_string($csv) || trim($csv) === '') {
      return [];
    }

    $parts = array_filter(array_map('trim', explode(',', $csv)), static fn($value) => $value !== '');
    return array_values(array_map('intval', $parts));
  }
}
