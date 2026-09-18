<?php
namespace App\Models;

use App\Core\Config;

final class Holiday extends BaseModel {
  private static bool $activeColumnReady = false;
  private static bool $groupTableReady = false;

  public static function all(?int $groupId = null): array {
    self::ensureActiveColumn();

    $groupId = self::normalizeGroupId((int)($groupId ?? 0));

    $sql = "
      SELECT h.*, hg.name AS holiday_group_name
      FROM holidays h
      LEFT JOIN holiday_groups hg ON hg.id = h.holiday_group_id
      WHERE h.is_active = 1
    ";
    $params = [$groupId];
    $sql .= " AND h.holiday_group_id = ?";

    $sql .= " ORDER BY h.holiday_date DESC, h.id DESC";

    $st = self::pdo()->prepare($sql);
    $st->execute($params);

    return $st->fetchAll();
  }

  public static function find(int $id): ?array {
    self::ensureActiveColumn();

    $st = self::pdo()->prepare("
      SELECT h.*, hg.name AS holiday_group_name
      FROM holidays h
      LEFT JOIN holiday_groups hg ON hg.id = h.holiday_group_id
      WHERE h.id=?
    ");
    $st->execute([$id]);
    $row = $st->fetch();
    return $row ?: null;
  }

  public static function findByDate(string $date): ?array {
    return self::findByDateInGroup($date, self::defaultGroupId());
  }

  public static function findByDateForBuilding(string $date, ?int $buildingId): ?array {
    return self::findByDateInGroup($date, self::groupIdForBuilding($buildingId));
  }

  private static function findByDateInGroup(string $date, int $groupId): ?array {
    self::ensureActiveColumn();

    $st = self::pdo()->prepare("
      SELECT h.*, hg.name AS holiday_group_name
      FROM holidays h
      LEFT JOIN holiday_groups hg ON hg.id = h.holiday_group_id
      WHERE h.holiday_date=?
        AND h.holiday_group_id=?
        AND h.is_active = 1
      LIMIT 1
    ");
    $st->execute([$date, $groupId]);
    $row = $st->fetch();
    return $row ?: null;
  }

  public static function create(array $d): int {
    self::ensureActiveColumn();

    $groupId = self::normalizeGroupId((int)($d['holiday_group_id'] ?? 0));

    $st = self::pdo()->prepare("
      INSERT INTO holidays (holiday_group_id, holiday_code, holiday_date, name, type, created_at)
      VALUES (?,?,?,?,?,NOW())
    ");
    $st->execute([
      $groupId,
      $d['holiday_code'],
      $d['holiday_date'],
      $d['name'],
      self::normalizeType((string)($d['type'] ?? 'regular')),
    ]);
    return (int)self::pdo()->lastInsertId();
  }

  public static function update(int $id, array $d): void {
    self::ensureActiveColumn();

    $groupId = self::normalizeGroupId((int)($d['holiday_group_id'] ?? 0));

    $st = self::pdo()->prepare("UPDATE holidays SET holiday_group_id=?, holiday_code=?, holiday_date=?, name=?, type=?, updated_at=NOW() WHERE id=?");
    $st->execute([
      $groupId,
      $d['holiday_code'],
      $d['holiday_date'],
      $d['name'],
      self::normalizeType((string)($d['type'] ?? 'regular')),
      $id,
    ]);
  }

  public static function delete(int $id): void {
    self::deactivate($id);
  }

  public static function deactivate(int $id): void {
    self::ensureActiveColumn();

    $st = self::pdo()->prepare("UPDATE holidays SET is_active = 0, updated_at = NOW() WHERE id=?");
    $st->execute([$id]);
  }

  public static function seedPhilippineRegularDefaults(int $year, ?int $groupId = null): array {
    self::ensureActiveColumn();

    if ($year < 1970 || $year > 2100) {
      $year = (int)date('Y');
    }

    $groupId = self::normalizeGroupId((int)($groupId ?? 0));
    $created = 0;
    $reactivated = 0;
    $skipped = 0;

    foreach (self::philippineRegularDefaults($year) as $holiday) {
      $existing = self::findAnyByDate((string)$holiday['holiday_date'], $groupId);

      if ($existing) {
        if ((int)($existing['is_active'] ?? 1) === 1) {
          $skipped++;
          continue;
        }

        $holidayCode = trim((string)($existing['holiday_code'] ?? ''));
        if ($holidayCode === '') {
          $holidayCode = self::nextHolidayCode();
        }

        $st = self::pdo()->prepare("
          UPDATE holidays
          SET holiday_group_id = ?, holiday_code = ?, name = ?, type = 'regular', is_active = 1, updated_at = NOW()
          WHERE id = ?
        ");
        $st->execute([$groupId, $holidayCode, $holiday['name'], (int)$existing['id']]);
        $reactivated++;
        continue;
      }

      self::create([
        'holiday_group_id' => $groupId,
        'holiday_code' => self::nextHolidayCode(),
        'holiday_date' => $holiday['holiday_date'],
        'name' => $holiday['name'],
        'type' => 'regular',
      ]);
      $created++;
    }

    return [
      'year' => $year,
      'created' => $created,
      'reactivated' => $reactivated,
      'skipped' => $skipped,
    ];
  }

  public static function groups(): array {
    self::ensureGroupTable();

    return self::pdo()->query("
      SELECT *
      FROM holiday_groups
      WHERE is_active = 1
      ORDER BY id ASC
    ")->fetchAll();
  }

  public static function findGroup(int $id): ?array {
    self::ensureGroupTable();

    $st = self::pdo()->prepare("SELECT * FROM holiday_groups WHERE id=? AND is_active=1 LIMIT 1");
    $st->execute([$id]);
    $row = $st->fetch();

    return $row ?: null;
  }

  public static function createGroup(string $name): int {
    self::ensureGroupTable();

    $name = trim($name);
    if ($name === '') {
      $name = self::nextGroupName();
    }

    $existing = self::pdo()->prepare("SELECT id FROM holiday_groups WHERE name = ? LIMIT 1");
    $existing->execute([$name]);
    $existingId = (int)($existing->fetchColumn() ?: 0);
    if ($existingId > 0) {
      self::pdo()->prepare("UPDATE holiday_groups SET is_active = 1, updated_at = NOW() WHERE id = ?")->execute([$existingId]);
      return $existingId;
    }

    $st = self::pdo()->prepare("
      INSERT INTO holiday_groups (name, created_at, updated_at)
      VALUES (?, NOW(), NOW())
    ");
    $st->execute([$name]);

    return (int)self::pdo()->lastInsertId();
  }

  public static function updateGroup(int $id, string $name): void {
    self::ensureGroupTable();

    $name = trim($name);
    if ($id <= 0 || $name === '') {
      return;
    }

    $existing = self::pdo()->prepare("SELECT id FROM holiday_groups WHERE name = ? AND id <> ? LIMIT 1");
    $existing->execute([$name, $id]);
    if ($existing->fetchColumn()) {
      return;
    }

    $st = self::pdo()->prepare("
      UPDATE holiday_groups
      SET name = ?, updated_at = NOW()
      WHERE id = ?
    ");
    $st->execute([$name, $id]);
  }

  public static function deactivateGroup(int $id): void {
    self::ensureGroupTable();

    if ($id <= 0 || $id === self::defaultGroupId()) {
      return;
    }

    $defaultGroupId = self::defaultGroupId();
    $pdo = self::pdo();
    $pdo->prepare("UPDATE buildings SET holiday_group_id = ? WHERE holiday_group_id = ?")->execute([$defaultGroupId, $id]);
    $pdo->prepare("UPDATE holiday_groups SET is_active = 0, updated_at = NOW() WHERE id = ?")->execute([$id]);
  }

  public static function philippineRegularDefaults(int $year): array {
    if ($year < 1970 || $year > 2100) {
      $year = (int)date('Y');
    }

    $nationalHeroesDay = self::lastMondayOfAugust($year);

    $holidays = [
      ['holiday_date' => sprintf('%04d-01-01', $year), 'name' => "New Year's Day"],
      ['holiday_date' => sprintf('%04d-04-09', $year), 'name' => 'Araw ng Kagitingan'],
      ['holiday_date' => sprintf('%04d-05-01', $year), 'name' => 'Labor Day'],
      ['holiday_date' => sprintf('%04d-06-12', $year), 'name' => 'Independence Day'],
      ['holiday_date' => $nationalHeroesDay->format('Y-m-d'), 'name' => 'National Heroes Day'],
      ['holiday_date' => sprintf('%04d-11-30', $year), 'name' => 'Bonifacio Day'],
      ['holiday_date' => sprintf('%04d-12-25', $year), 'name' => 'Christmas Day'],
      ['holiday_date' => sprintf('%04d-12-30', $year), 'name' => 'Rizal Day'],
    ];

    usort($holidays, static fn(array $a, array $b): int => strcmp((string)$a['holiday_date'], (string)$b['holiday_date']));

    return $holidays;
  }

  public static function nextHolidayCode(): string {
    self::ensureActiveColumn();

    $rows = self::pdo()->query("
      SELECT holiday_code
      FROM holidays
      WHERE holiday_code LIKE 'HLDY-%'
    ")->fetchAll();

    $usedNumbers = [];
    foreach ($rows as $row) {
      $code = (string)($row['holiday_code'] ?? '');
      if (preg_match('/^HLDY-(\d+)$/', $code, $matches)) {
        $usedNumbers[(int)$matches[1]] = true;
      }
    }

    $nextNumber = 1;
    while (isset($usedNumbers[$nextNumber])) {
      $nextNumber++;
    }

    return sprintf('HLDY-%03d', $nextNumber);
  }

  public static function defaultGroupId(): int {
    self::ensureGroupTable();

    $st = self::pdo()->prepare("
      SELECT id
      FROM holiday_groups
      WHERE is_active = 1
      ORDER BY id ASC
      LIMIT 1
    ");
    $st->execute();
    $id = (int)($st->fetchColumn() ?: 0);

    if ($id > 0) {
      return $id;
    }

    return self::createGroup('Holiday 1');
  }

  public static function groupIdForBuilding(?int $buildingId): int {
    self::ensureGroupTable();

    if ($buildingId !== null && $buildingId > 0) {
      $st = self::pdo()->prepare("
        SELECT b.holiday_group_id
        FROM buildings b
        LEFT JOIN holiday_groups hg ON hg.id = b.holiday_group_id
        WHERE b.id = ?
          AND (hg.is_active = 1 OR b.holiday_group_id IS NULL)
        LIMIT 1
      ");
      $st->execute([$buildingId]);
      $groupId = (int)($st->fetchColumn() ?: 0);
      if ($groupId > 0 && self::findGroup($groupId)) {
        return $groupId;
      }
    }

    return self::defaultGroupId();
  }

  public static function allForBuilding(?int $buildingId, ?string $from = null, ?string $to = null): array {
    self::ensureActiveColumn();

    $params = [];
    $sql = "
      SELECT h.*, hg.name AS holiday_group_name
      FROM holidays h
      LEFT JOIN holiday_groups hg ON hg.id = h.holiday_group_id
      WHERE h.is_active = 1
    ";

    if ($buildingId !== null && $buildingId > 0) {
      $sql .= " AND h.holiday_group_id = ?";
      $params[] = self::groupIdForBuilding($buildingId);
    }

    if ($from !== null && $from !== '') {
      $sql .= " AND h.holiday_date >= ?";
      $params[] = $from;
    }

    if ($to !== null && $to !== '') {
      $sql .= " AND h.holiday_date <= ?";
      $params[] = $to;
    }

    $sql .= " ORDER BY h.holiday_date ASC, h.id ASC";

    $st = self::pdo()->prepare($sql);
    $st->execute($params);

    return $st->fetchAll();
  }

  private static function findAnyByDate(string $date, int $groupId): ?array {
    self::ensureActiveColumn();

    $st = self::pdo()->prepare("SELECT * FROM holidays WHERE holiday_date=? AND holiday_group_id=? LIMIT 1");
    $st->execute([$date, $groupId]);
    $row = $st->fetch();
    return $row ?: null;
  }

  private static function lastMondayOfAugust(int $year): \DateTimeImmutable {
    $date = new \DateTimeImmutable(sprintf('%04d-08-31', $year));
    while ($date->format('N') !== '1') {
      $date = $date->modify('-1 day');
    }

    return $date;
  }

  private static function normalizeType(string $type): string {
    $type = strtolower(trim($type));
    return $type === 'special' ? 'special' : 'regular';
  }

  private static function normalizeGroupId(int $groupId): int {
    if ($groupId > 0 && self::findGroup($groupId)) {
      return $groupId;
    }

    return self::defaultGroupId();
  }

  private static function nextGroupName(): string {
    self::ensureGroupTable();

    $rows = self::pdo()->query("
      SELECT name
      FROM holiday_groups
      WHERE name LIKE 'Holiday %'
    ")->fetchAll();

    $usedNumbers = [];
    foreach ($rows as $row) {
      $name = (string)($row['name'] ?? '');
      if (preg_match('/^Holiday\s+(\d+)$/i', $name, $matches)) {
        $usedNumbers[(int)$matches[1]] = true;
      }
    }

    $nextNumber = 1;
    while (isset($usedNumbers[$nextNumber])) {
      $nextNumber++;
    }

    return 'Holiday ' . $nextNumber;
  }

  private static function ensureGroupTable(): void {
    if (self::$groupTableReady) {
      return;
    }

    self::retryOnDisconnect(static function ($pdo): void {
      $pdo->exec("
        CREATE TABLE IF NOT EXISTS holiday_groups (
          id int(11) NOT NULL AUTO_INCREMENT,
          name varchar(120) NOT NULL,
          is_active TINYINT(1) NOT NULL DEFAULT 1,
          created_at datetime NOT NULL DEFAULT current_timestamp(),
          updated_at datetime DEFAULT NULL,
          PRIMARY KEY (id),
          UNIQUE KEY uniq_holiday_groups_name (name)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
      ");
      $hasAnyGroup = (int)$pdo->query("SELECT COUNT(*) FROM holiday_groups")->fetchColumn() > 0;
      if (!$hasAnyGroup) {
        $pdo->exec("
          INSERT INTO holiday_groups (name, is_active, created_at, updated_at)
          VALUES ('Holiday 1', 1, NOW(), NOW())
        ");
      }
    });

    self::$groupTableReady = true;
  }

  private static function indexExists(\PDO $pdo, string $table, string $index): bool {
    $st = $pdo->prepare("
      SELECT COUNT(*)
      FROM information_schema.STATISTICS
      WHERE TABLE_SCHEMA = DATABASE()
        AND TABLE_NAME = ?
        AND INDEX_NAME = ?
    ");
    $st->execute([$table, $index]);

    return (int)$st->fetchColumn() > 0;
  }

  private static function ensureActiveColumn(): void {
    if (self::$activeColumnReady) {
      return;
    }

    self::ensureGroupTable();
    $defaultGroupId = self::defaultGroupId();

    self::retryOnDisconnect(static function ($pdo) use ($defaultGroupId): void {
      $pdo->exec("
        CREATE TABLE IF NOT EXISTS holidays (
          id int(11) NOT NULL AUTO_INCREMENT,
          holiday_group_id int(11) NOT NULL DEFAULT {$defaultGroupId},
          holiday_code varchar(20) DEFAULT NULL,
          holiday_date date NOT NULL,
          name varchar(200) NOT NULL,
          type enum('regular','special') NOT NULL DEFAULT 'regular',
          is_active TINYINT(1) NOT NULL DEFAULT 1,
          created_at datetime NOT NULL DEFAULT current_timestamp(),
          updated_at datetime DEFAULT NULL,
          PRIMARY KEY (id),
          UNIQUE KEY uniq_holiday_code (holiday_code)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
      ");
      $pdo->exec("
        ALTER TABLE holidays
        ADD COLUMN IF NOT EXISTS is_active TINYINT(1) NOT NULL DEFAULT 1 AFTER type
      ");
      $pdo->exec("
        ALTER TABLE holidays
        ADD COLUMN IF NOT EXISTS holiday_group_id int(11) NOT NULL DEFAULT {$defaultGroupId} AFTER id
      ");
      $pdo->exec("
        ALTER TABLE holidays
        MODIFY type enum('regular','special') NOT NULL DEFAULT 'regular'
      ");
      $pdo->exec("UPDATE holidays SET holiday_group_id = {$defaultGroupId} WHERE holiday_group_id IS NULL OR holiday_group_id <= 0");
      $pdo->exec("UPDATE holidays SET is_active = 1 WHERE is_active IS NULL");
      $pdo->exec("UPDATE holidays SET type = 'regular' WHERE type IS NULL OR type = ''");

      if (self::indexExists($pdo, 'holidays', 'holiday_date')) {
        $pdo->exec("ALTER TABLE holidays DROP INDEX holiday_date");
      }

      if (!self::indexExists($pdo, 'holidays', 'idx_holidays_group')) {
        $pdo->exec("ALTER TABLE holidays ADD KEY idx_holidays_group (holiday_group_id)");
      }

      if (!self::indexExists($pdo, 'holidays', 'uniq_holiday_group_date')) {
        $pdo->exec("ALTER TABLE holidays ADD UNIQUE KEY uniq_holiday_group_date (holiday_group_id, holiday_date)");
      }
    });

    self::$activeColumnReady = true;
  }

  /**
   * Returns holiday type for a date: 'regular', 'special', or null.
   * Uses holidays table "type" column.
   */
  public static function typeOnDate(string $date, ?int $buildingId = null): ?string {
    $h = $buildingId !== null && $buildingId > 0
      ? self::findByDateForBuilding($date, $buildingId)
      : self::findByDate($date);
    if (!$h) return null;

    $type = $h['type'] ?? null;
    if ($type === 'regular' || $type === 'special') return $type;

    return null;
  }

  /**
   * Day base multiplier for PH rules.
   * Defaults (can override via Config):
   * - Rest day base: 1.30
   * - Special holiday base: 1.30
   * - Special + rest day base: 1.50
   * - Regular holiday base: 2.00
   * - Regular + rest day base: 2.60
   */
  public static function baseMultiplier(?string $holidayType, bool $isRestDay): float {
    // Regular holiday
    if ($holidayType === 'regular') {
      if ($isRestDay) return (float)Config::get('payroll.multipliers.regular_holiday_restday_base', 2.60);
      return (float)Config::get('payroll.multipliers.regular_holiday_base', 2.00);
    }

    // Special holiday
    if ($holidayType === 'special') {
      if ($isRestDay) return (float)Config::get('payroll.multipliers.special_holiday_restday_base', 1.50);
      return (float)Config::get('payroll.multipliers.special_holiday_base', 1.30);
    }

    // No holiday
    if ($isRestDay) {
      return (float)Config::get('payroll.multipliers.rest_day_base', 1.30);
    }

    return 1.0;
  }
}
