<?php
namespace App\Models;

use App\Core\Config;

final class Holiday extends BaseModel {
  private static bool $activeColumnReady = false;

  public static function all(): array {
    self::ensureActiveColumn();

    return self::pdo()->query("
      SELECT *
      FROM holidays
      WHERE is_active = 1
      ORDER BY holiday_date DESC
    ")->fetchAll();
  }

  public static function find(int $id): ?array {
    self::ensureActiveColumn();

    $st = self::pdo()->prepare("SELECT * FROM holidays WHERE id=?");
    $st->execute([$id]);
    $row = $st->fetch();
    return $row ?: null;
  }

  public static function findByDate(string $date): ?array {
    self::ensureActiveColumn();

    $st = self::pdo()->prepare("SELECT * FROM holidays WHERE holiday_date=? AND is_active = 1 LIMIT 1");
    $st->execute([$date]);
    $row = $st->fetch();
    return $row ?: null;
  }

  public static function create(array $d): int {
    self::ensureActiveColumn();

    $st = self::pdo()->prepare("INSERT INTO holidays (holiday_code, holiday_date, name, type, created_at) VALUES (?,?,?,?,NOW())");
    $st->execute([$d['holiday_code'], $d['holiday_date'], $d['name'], $d['type']]);
    return (int)self::pdo()->lastInsertId();
  }

  public static function update(int $id, array $d): void {
    self::ensureActiveColumn();

    $st = self::pdo()->prepare("UPDATE holidays SET holiday_code=?, holiday_date=?, name=?, type=?, updated_at=NOW() WHERE id=?");
    $st->execute([$d['holiday_code'], $d['holiday_date'], $d['name'], $d['type'], $id]);
  }

  public static function delete(int $id): void {
    self::deactivate($id);
  }

  public static function deactivate(int $id): void {
    self::ensureActiveColumn();

    $st = self::pdo()->prepare("UPDATE holidays SET is_active = 0, updated_at = NOW() WHERE id=?");
    $st->execute([$id]);
  }

  public static function seedPhilippineRegularDefaults(int $year): array {
    self::ensureActiveColumn();

    if ($year < 1970 || $year > 2100) {
      $year = (int)date('Y');
    }

    $created = 0;
    $reactivated = 0;
    $skipped = 0;

    foreach (self::philippineRegularDefaults($year) as $holiday) {
      $existing = self::findAnyByDate((string)$holiday['holiday_date']);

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
          SET holiday_code = ?, name = ?, type = 'regular', is_active = 1, updated_at = NOW()
          WHERE id = ?
        ");
        $st->execute([$holidayCode, $holiday['name'], (int)$existing['id']]);
        $reactivated++;
        continue;
      }

      self::create([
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

  public static function philippineRegularDefaults(int $year): array {
    if ($year < 1970 || $year > 2100) {
      $year = (int)date('Y');
    }

    $easter = self::gregorianEasterDate($year);
    $nationalHeroesDay = self::lastMondayOfAugust($year);

    $holidays = [
      ['holiday_date' => sprintf('%04d-01-01', $year), 'name' => "New Year's Day"],
      ['holiday_date' => $easter->modify('-3 days')->format('Y-m-d'), 'name' => 'Maundy Thursday'],
      ['holiday_date' => $easter->modify('-2 days')->format('Y-m-d'), 'name' => 'Good Friday'],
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

  private static function findAnyByDate(string $date): ?array {
    self::ensureActiveColumn();

    $st = self::pdo()->prepare("SELECT * FROM holidays WHERE holiday_date=? LIMIT 1");
    $st->execute([$date]);
    $row = $st->fetch();
    return $row ?: null;
  }

  private static function gregorianEasterDate(int $year): \DateTimeImmutable {
    $a = $year % 19;
    $b = intdiv($year, 100);
    $c = $year % 100;
    $d = intdiv($b, 4);
    $e = $b % 4;
    $f = intdiv($b + 8, 25);
    $g = intdiv($b - $f + 1, 3);
    $h = (19 * $a + $b - $d - $g + 15) % 30;
    $i = intdiv($c, 4);
    $k = $c % 4;
    $l = (32 + 2 * $e + 2 * $i - $h - $k) % 7;
    $m = intdiv($a + 11 * $h + 22 * $l, 451);
    $month = intdiv($h + $l - 7 * $m + 114, 31);
    $day = (($h + $l - 7 * $m + 114) % 31) + 1;

    return new \DateTimeImmutable(sprintf('%04d-%02d-%02d', $year, $month, $day));
  }

  private static function lastMondayOfAugust(int $year): \DateTimeImmutable {
    $date = new \DateTimeImmutable(sprintf('%04d-08-31', $year));
    while ($date->format('N') !== '1') {
      $date = $date->modify('-1 day');
    }

    return $date;
  }

  private static function ensureActiveColumn(): void {
    if (self::$activeColumnReady) {
      return;
    }

    self::retryOnDisconnect(static function ($pdo): void {
      $pdo->exec("
        ALTER TABLE holidays
        ADD COLUMN IF NOT EXISTS is_active TINYINT(1) NOT NULL DEFAULT 1 AFTER type
      ");
      $pdo->exec("UPDATE holidays SET is_active = 1 WHERE is_active IS NULL");
    });

    self::$activeColumnReady = true;
  }

  /**
   * Returns holiday type for a date: 'regular', 'special', or null.
   * Uses holidays table "type" column.
   */
  public static function typeOnDate(string $date): ?string {
    $h = self::findByDate($date);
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
