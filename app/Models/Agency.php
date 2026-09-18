<?php
namespace App\Models;

use PDO;

final class Agency extends BaseModel {
  private static bool $buildingPivotReady = false;
  private static bool $contractColumnsReady = false;
  private static bool $activeColumnReady = false;
  private static bool $categoryColumnReady = false;
  private static bool $taxColumnReady = false;

  public static function all(): array {
    self::ensureBuildingPivotTable();
    self::ensureContractColumns();
    self::ensureActiveColumn();
    self::ensureCategoryColumn();
    self::ensureTaxColumn();

    $rows = self::pdo()->query("
      SELECT
        a.*,
        ts.name AS tax_setting_name,
        ts.vat_rate AS agency_vat_rate,
        ts.withholding_rate AS agency_withholding_rate,
        GROUP_CONCAT(DISTINCT ab.building_id ORDER BY ab.building_id SEPARATOR ',') AS building_ids_csv,
        COALESCE(
          NULLIF(GROUP_CONCAT(DISTINCT b.name ORDER BY b.name SEPARATOR ', '), ''),
          pb.name
        ) AS building_name
      FROM agencies a
      LEFT JOIN agency_buildings ab ON ab.agency_id = a.id
      LEFT JOIN buildings b ON b.id = ab.building_id
      LEFT JOIN buildings pb ON pb.id = a.building_id
      LEFT JOIN tax_settings ts ON ts.id = a.tax_setting_id AND ts.is_active = 1
      WHERE a.is_active = 1
      GROUP BY a.id
      ORDER BY a.id DESC
    ")->fetchAll();

    return self::hydrateRows($rows);
  }

  public static function find(int $id): ?array {
    self::ensureBuildingPivotTable();
    self::ensureContractColumns();
    self::ensureActiveColumn();
    self::ensureCategoryColumn();
    self::ensureTaxColumn();

    $st = self::pdo()->prepare("
      SELECT
        a.*,
        ts.name AS tax_setting_name,
        ts.vat_rate AS agency_vat_rate,
        ts.withholding_rate AS agency_withholding_rate,
        GROUP_CONCAT(DISTINCT ab.building_id ORDER BY ab.building_id SEPARATOR ',') AS building_ids_csv,
        COALESCE(
          NULLIF(GROUP_CONCAT(DISTINCT b.name ORDER BY b.name SEPARATOR ', '), ''),
          pb.name
        ) AS building_name
      FROM agencies a
      LEFT JOIN agency_buildings ab ON ab.agency_id = a.id
      LEFT JOIN buildings b ON b.id = ab.building_id
      LEFT JOIN buildings pb ON pb.id = a.building_id
      LEFT JOIN tax_settings ts ON ts.id = a.tax_setting_id AND ts.is_active = 1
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
    self::ensureContractColumns();
    self::ensureActiveColumn();
    self::ensureCategoryColumn();
    self::ensureTaxColumn();

    $buildingIds = self::normalizeBuildingIds($data['building_ids'] ?? null, $data['building_id'] ?? null);
    $primaryBuildingId = self::primaryBuildingId($buildingIds, $data['building_id'] ?? null);

    $st = self::pdo()->prepare("
      INSERT INTO agencies (
        agency_code,
        building_id,
        name,
        category,
        contact_person,
        contact_number,
        agency_rate,
        tax_setting_id,
        tax_include_subtotal,
        contract_end_date,
        contract_path,
        contract_original_name,
        created_at
      ) VALUES (
        ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW()
      )
    ");
    $st->execute([
      $data['agency_code'],
      $primaryBuildingId,
      $data['name'],
      $data['category'] ?? null,
      $data['contact_person'],
      $data['contact_number'],
      $data['agency_rate'],
      self::normalizeTaxSettingId($data['tax_setting_id'] ?? null),
      !empty($data['tax_include_subtotal']) ? 1 : 0,
      $data['contract_end_date'] ?? null,
      $data['contract_path'] ?? null,
      $data['contract_original_name'] ?? null,
    ]);

    $agencyId = (int)self::pdo()->lastInsertId();
    self::syncBuildings($agencyId, $buildingIds);

    return $agencyId;
  }

  public static function update(int $id, array $data): void {
    self::ensureBuildingPivotTable();
    self::ensureContractColumns();
    self::ensureActiveColumn();
    self::ensureCategoryColumn();
    self::ensureTaxColumn();

    $buildingIds = self::normalizeBuildingIds($data['building_ids'] ?? null, $data['building_id'] ?? null);
    $primaryBuildingId = self::primaryBuildingId($buildingIds, $data['building_id'] ?? null);

    $st = self::pdo()->prepare("
      UPDATE agencies
      SET
        agency_code = ?,
        building_id = ?,
        name = ?,
        category = ?,
        contact_person = ?,
        contact_number = ?,
        agency_rate = ?,
        tax_setting_id = ?,
        tax_include_subtotal = ?,
        contract_end_date = ?,
        contract_path = ?,
        contract_original_name = ?,
        updated_at = NOW()
      WHERE id = ?
    ");
    $st->execute([
      $data['agency_code'],
      $primaryBuildingId,
      $data['name'],
      $data['category'] ?? null,
      $data['contact_person'],
      $data['contact_number'],
      $data['agency_rate'],
      self::normalizeTaxSettingId($data['tax_setting_id'] ?? null),
      !empty($data['tax_include_subtotal']) ? 1 : 0,
      $data['contract_end_date'] ?? null,
      $data['contract_path'] ?? null,
      $data['contract_original_name'] ?? null,
      $id
    ]);

    self::syncBuildings($id, $buildingIds);
  }

  public static function updateContract(int $id, ?string $contractPath, ?string $contractOriginalName, ?string $contractEndDate): void {
    self::ensureContractColumns();
    self::ensureActiveColumn();

    $st = self::pdo()->prepare("
      UPDATE agencies
      SET
        contract_path = ?,
        contract_original_name = ?,
        contract_end_date = ?,
        updated_at = NOW()
      WHERE id = ?
    ");
    $st->execute([
      $contractPath,
      $contractOriginalName,
      $contractEndDate,
      $id,
    ]);
  }

  public static function delete(int $id): void {
    self::deactivate($id);
  }

  public static function deactivate(int $id): void {
    self::ensureActiveColumn();

    $st = self::pdo()->prepare("UPDATE agencies SET is_active = 0, updated_at = NOW() WHERE id = ?");
    $st->execute([$id]);
  }

  public static function getBuildingIds(int $agencyId): array {
    self::ensureBuildingPivotTable();
    self::ensureActiveColumn();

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
    self::ensureActiveColumn();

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

  public static function ensureContractColumns(): void {
    if (self::$contractColumnsReady) {
      return;
    }

    self::retryOnDisconnect(static function (\PDO $pdo): void {
      $columns = [];
      $st = $pdo->query("SHOW COLUMNS FROM agencies");
      foreach ($st->fetchAll() as $row) {
        $field = (string)($row['Field'] ?? '');
        if ($field !== '') {
          $columns[$field] = true;
        }
      }

      $definitions = [
        'contract_end_date' => "ALTER TABLE agencies ADD COLUMN contract_end_date date DEFAULT NULL AFTER agency_rate",
        'contract_path' => "ALTER TABLE agencies ADD COLUMN contract_path varchar(255) DEFAULT NULL AFTER contract_end_date",
        'contract_original_name' => "ALTER TABLE agencies ADD COLUMN contract_original_name varchar(255) DEFAULT NULL AFTER contract_path",
      ];

      foreach ($definitions as $column => $sql) {
        if (!isset($columns[$column])) {
          $pdo->exec($sql);
        }
      }
    });

    self::$contractColumnsReady = true;
  }

  private static function ensureActiveColumn(): void {
    if (self::$activeColumnReady) {
      return;
    }

    self::retryOnDisconnect(static function (\PDO $pdo): void {
      $pdo->exec("
        ALTER TABLE agencies
        ADD COLUMN IF NOT EXISTS is_active TINYINT(1) NOT NULL DEFAULT 1 AFTER agency_rate
      ");
      $pdo->exec("UPDATE agencies SET is_active = 1 WHERE is_active IS NULL");
    });

    self::$activeColumnReady = true;
  }

  private static function ensureCategoryColumn(): void {
    if (self::$categoryColumnReady) {
      return;
    }

    self::retryOnDisconnect(static function (\PDO $pdo): void {
      $pdo->exec("
        ALTER TABLE agencies
        ADD COLUMN IF NOT EXISTS category varchar(50) DEFAULT NULL AFTER name
      ");
    });

    self::$categoryColumnReady = true;
  }

  public static function ensureTaxColumn(): void {
    if (self::$taxColumnReady) {
      return;
    }

    TaxSetting::current();

    self::retryOnDisconnect(static function (\PDO $pdo): void {
      $pdo->exec("
        ALTER TABLE agencies
        ADD COLUMN IF NOT EXISTS tax_setting_id int(11) DEFAULT NULL AFTER agency_rate
      ");
      $pdo->exec("
        ALTER TABLE agencies
        ADD COLUMN IF NOT EXISTS tax_include_subtotal TINYINT(1) NOT NULL DEFAULT 0 AFTER tax_setting_id
      ");

      $activeTaxId = (int)($pdo->query("
        SELECT id
        FROM tax_settings
        WHERE is_active = 1
        ORDER BY COALESCE(updated_at, created_at) DESC, id DESC
        LIMIT 1
      ")->fetchColumn() ?: 0);

      if ($activeTaxId > 0) {
        $pdo->exec("UPDATE agencies SET tax_setting_id = {$activeTaxId} WHERE tax_setting_id IS NULL OR tax_setting_id <= 0");
      }
    });

    self::$taxColumnReady = true;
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

  private static function normalizeTaxSettingId($taxSettingId): ?int {
    $taxSettingId = (int)$taxSettingId;
    if ($taxSettingId <= 0) {
      return null;
    }

    $st = self::pdo()->prepare("
      SELECT id
      FROM tax_settings
      WHERE id = ?
        AND is_active = 1
      LIMIT 1
    ");
    $st->execute([$taxSettingId]);

    return $st->fetch() ? $taxSettingId : null;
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
