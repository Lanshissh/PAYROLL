<?php
namespace App\Models;

use App\Core\Config;

final class Holiday extends BaseModel {
  public static function all(): array {
    return self::pdo()->query("SELECT * FROM holidays ORDER BY holiday_date DESC")->fetchAll();
  }

  public static function find(int $id): ?array {
    $st = self::pdo()->prepare("SELECT * FROM holidays WHERE id=?");
    $st->execute([$id]);
    $row = $st->fetch();
    return $row ?: null;
  }

  public static function findByDate(string $date): ?array {
    $st = self::pdo()->prepare("SELECT * FROM holidays WHERE holiday_date=? LIMIT 1");
    $st->execute([$date]);
    $row = $st->fetch();
    return $row ?: null;
  }

  public static function create(array $d): int {
    $st = self::pdo()->prepare("INSERT INTO holidays (holiday_date, name, type, created_at) VALUES (?,?,?,NOW())");
    $st->execute([$d['holiday_date'], $d['name'], $d['type']]);
    return (int)self::pdo()->lastInsertId();
  }

  public static function update(int $id, array $d): void {
    $st = self::pdo()->prepare("UPDATE holidays SET holiday_date=?, name=?, type=? WHERE id=?");
    $st->execute([$d['holiday_date'], $d['name'], $d['type'], $id]);
  }

  public static function delete(int $id): void {
    $st = self::pdo()->prepare("DELETE FROM holidays WHERE id=?");
    $st->execute([$id]);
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