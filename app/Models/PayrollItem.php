<?php
namespace App\Models;

final class PayrollItem extends BaseModel {
  private static bool $calculationColumnsReady = false;

  public static function deleteByRun(int $runId): void {
    self::ensureCalculationColumns();

    $st = self::pdo()->prepare("DELETE FROM payroll_items WHERE payroll_run_id=?");
    $st->execute([$runId]);
  }

  public static function insertMany(int $runId, array $rows): void {
    if (!$rows) return;

    self::ensureCalculationColumns();

    $pdo = self::pdo();
    $pdo->beginTransaction();

    $st = $pdo->prepare("INSERT INTO payroll_items
      (
        payroll_run_id,
        employee_id,
        position_name,
        days_present,
        hours_worked,
        late_minutes,
        ut_minutes,
        ot_minutes,
        nd_minutes,
        regular_pay,
        regular_ot_pay,
        regular_holiday_pay,
        regular_holiday_ot_pay,
        special_holiday_pay,
        special_holiday_ot_pay,
        sunday_pay,
        sunday_ot_pay,
        night_diff_pay,
        subtotal_pay,
        admin_fee,
        total_amount,
        base_pay,
        holiday_pay,
        ot_pay,
        nd_pay,
        adjustments,
        gross_pay,
        calculation_data,
        created_at
      )
      VALUES
      (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,NOW())");

    foreach ($rows as $r) {
      $st->execute([
        $runId,
        $r['employee_id'],
        self::nullIfBlank($r['position_name'] ?? null),
        $r['days_present'],
        $r['hours_worked'],
        $r['late_minutes'],
        $r['ut_minutes'],
        $r['ot_minutes'],
        $r['nd_minutes'],
        $r['regular_pay'],
        $r['regular_ot_pay'],
        $r['regular_holiday_pay'],
        $r['regular_holiday_ot_pay'],
        $r['special_holiday_pay'],
        $r['special_holiday_ot_pay'],
        $r['sunday_pay'],
        $r['sunday_ot_pay'],
        $r['night_diff_pay'],
        $r['subtotal_pay'],
        $r['admin_fee'],
        $r['total_amount'],
        $r['base_pay'],
        $r['holiday_pay'],
        $r['ot_pay'],
        $r['nd_pay'],
        $r['adjustments'],
        $r['gross_pay'],
        self::encodeCalculationData($r['calculation_data'] ?? null),
      ]);
    }

    $pdo->commit();
  }

  public static function byRun(int $runId): array {
    self::ensureCalculationColumns();

    $st = self::pdo()->prepare("SELECT
        pi.*,
        e.employee_no,
        e.first_name,
        e.last_name,
        e.position
      FROM payroll_items pi
      JOIN employees e ON e.id = pi.employee_id
      WHERE pi.payroll_run_id = ?
      ORDER BY e.last_name, e.first_name");
    $st->execute([$runId]);
    return $st->fetchAll();
  }

  public static function findByRunAndEmployee(int $runId, int $employeeId): ?array {
    self::ensureCalculationColumns();

    $st = self::pdo()->prepare("SELECT
        pi.*,
        e.employee_no,
        e.first_name,
        e.last_name,
        e.position,
        e.daily_rate,
        e.hourly_rate,
        NULL AS shift_start,
        NULL AS shift_end,
        a.name AS agency_name,
        b.name AS building_name
      FROM payroll_items pi
      JOIN payroll_runs pr ON pr.id = pi.payroll_run_id
      JOIN employees e ON e.id = pi.employee_id
      JOIN agencies a ON a.id = e.agency_id
      JOIN buildings b ON b.id = pr.building_id
      WHERE pi.payroll_run_id = ? AND pi.employee_id = ?");
    $st->execute([$runId, $employeeId]);
    $row = $st->fetch();
    return $row ?: null;
  }

  private static function ensureCalculationColumns(): void {
    if (self::$calculationColumnsReady) {
      return;
    }

    self::pdo()->exec("
      ALTER TABLE payroll_items
      ADD COLUMN IF NOT EXISTS position_name varchar(150) DEFAULT NULL AFTER employee_id
    ");
    self::pdo()->exec("
      ALTER TABLE payroll_items
      ADD COLUMN IF NOT EXISTS calculation_data longtext DEFAULT NULL AFTER gross_pay
    ");

    self::$calculationColumnsReady = true;
  }

  private static function encodeCalculationData($value): ?string {
    if ($value === null || $value === '') {
      return null;
    }

    if (is_string($value)) {
      return $value;
    }

    $encoded = json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    return is_string($encoded) ? $encoded : null;
  }

  private static function nullIfBlank($value): ?string {
    $value = trim((string)$value);
    return $value !== '' ? $value : null;
  }
}
