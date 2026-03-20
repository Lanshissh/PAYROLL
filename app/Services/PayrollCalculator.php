<?php
namespace App\Services;

use App\Core\Config;
use App\Core\DB;
use App\Models\Timesheet;
use App\Models\Holiday;

final class PayrollCalculator {

  /**
   * PH-compliance-aware computation (no gov deductions yet).
   *
   * Rules implemented (configurable via Config::get defaults):
   * - Rest day work base multiplier (default 1.30)
   * - Special holiday base multiplier (default 1.30)
   * - Special holiday + rest day base multiplier (default 1.50)
   * - Regular holiday base multiplier (default 2.00)
   * - Regular holiday + rest day base multiplier (default 2.60)
   * - OT computed as: hourlyRate * OT_hours * dayBaseMultiplier * dayOTPremium
   *   - Regular day OT premium default 1.25
   *   - Rest day OT premium default 1.30
   *   - Special holiday OT premium default 1.30
   *   - Regular holiday OT premium default 1.30
   * - Night diff computed as additional 10% (default) on the *day rate*:
   *   hourlyRate * ND_hours * ndRate * dayBaseMultiplier
   */
  public static function computeForAgency(int $agencyId, string $from, string $to): array {
    $pdo = DB::pdo();

    $st = $pdo->prepare("SELECT * FROM employees WHERE agency_id=? AND status='active'");
    $st->execute([$agencyId]);
    $employees = $st->fetchAll();

    $rows = [];

    foreach ($employees as $e) {
      $ts = Timesheet::forEmployeeRange((int)$e['id'], $from, $to);

      $dailyRate  = (float)($e['daily_rate'] ?? 0);
      $hourlyRate = (float)($e['hourly_rate'] ?? 0);

      // Fallback hourly if not set
      if ($hourlyRate <= 0 && $dailyRate > 0) $hourlyRate = $dailyRate / 8.0;

      $daysPresent = 0;
      $minutesWorked = 0;

      $late = 0; $ut = 0; $ot = 0; $nd = 0;

      $basePay = 0.0;
      $holidayPay = 0.0;
      $otPay = 0.0;
      $ndPay = 0.0;

      foreach ($ts as $t) {
        $worked = (int)($t['minutes_worked'] ?? 0);
        if ($worked <= 0) continue;

        $daysPresent++;
        $minutesWorked += $worked;

        $late += (int)($t['minutes_late'] ?? 0);
        $ut   += (int)($t['minutes_ut'] ?? 0);
        $ot   += (int)($t['minutes_ot'] ?? 0);
        $nd   += (int)($t['minutes_nd'] ?? 0);

        // Prefer timesheet-provided flags; otherwise fallback using holidays table
        $holidayType = $t['holiday_type'] ?? null; // null|regular|special
        if ($holidayType === '' || $holidayType === false) $holidayType = null;

        if ($holidayType === null) {
          $d = self::extractDate($t);
          if ($d) $holidayType = Holiday::typeOnDate($d); // null|regular|special
        }

        $isRestDay = ((int)($t['is_rest_day'] ?? 0) === 1);

        // Day base multiplier (PH rules)
        $dayBaseMult = Holiday::baseMultiplier($holidayType, $isRestDay);

        // OT premium multiplier (applied on top of dayBaseMult)
        $otPremium = self::otPremium($holidayType, $isRestDay);

        // Night diff additional rate
        $ndRate = (float)Config::get('payroll.night_diff.rate', 0.10);

        // Base minutes exclude OT minutes so OT paid separately
        $otMinutes = (int)($t['minutes_ot'] ?? 0);
        $baseMinutes = max(0, $worked - $otMinutes);

        $baseHours = $baseMinutes / 60.0;
        $dayBasePay = $hourlyRate * $baseHours * $dayBaseMult;

        // Bucket: holiday vs base (rest day remains in base bucket)
        if ($holidayType) $holidayPay += $dayBasePay;
        else $basePay += $dayBasePay;

        // OT Pay (PH-style): hourly * OT_hours * dayBaseMult * otPremium
        if ($otMinutes > 0) {
          $otHours = $otMinutes / 60.0;
          $otPay += $hourlyRate * $otHours * $dayBaseMult * $otPremium;
        }

        // Night Diff: additional 10% of the "day hourly" (holiday/rest included)
        $ndMinutes = (int)($t['minutes_nd'] ?? 0);
        if ($ndMinutes > 0) {
          $ndHours = $ndMinutes / 60.0;
          $ndPay += $hourlyRate * $ndHours * $ndRate * $dayBaseMult;
        }
      }

      // Deductions for late/ut (simple hourly deduction)
      $deductions = 0.0;
      $deductMinutes = $late + $ut;
      if ($deductMinutes > 0 && $hourlyRate > 0) {
        $deductions = $hourlyRate * ($deductMinutes / 60.0);
      }

      $gross = ($basePay + $holidayPay + $otPay + $ndPay) - $deductions;

      $rows[] = [
        'employee_id'   => (int)$e['id'],
        'days_present'  => $daysPresent,
        'hours_worked'  => round($minutesWorked / 60.0, 2),
        'late_minutes'  => $late,
        'ut_minutes'    => $ut,
        'ot_minutes'    => $ot,
        'nd_minutes'    => $nd,
        'base_pay'      => round($basePay, 2),
        'holiday_pay'   => round($holidayPay, 2),
        'ot_pay'        => round($otPay, 2),
        'nd_pay'        => round($ndPay, 2),
        'adjustments'   => round(-$deductions, 2),
        'gross_pay'     => round($gross, 2),
      ];
    }

    return $rows;
  }

  /**
   * OT premium based on PH rules.
   * We compute OT as: dayBaseMult * otPremium.
   * Defaults:
   * - regular day OT: 1.25
   * - rest day OT: 1.30
   * - special holiday OT: 1.30
   * - regular holiday OT: 1.30
   */
  private static function otPremium(?string $holidayType, bool $isRestDay): float {
    if ($holidayType === 'regular') {
      return (float)Config::get('payroll.multipliers.ot_regular_holiday', 1.30);
    }
    if ($holidayType === 'special') {
      return (float)Config::get('payroll.multipliers.ot_special_holiday', 1.30);
    }
    if ($isRestDay) {
      return (float)Config::get('payroll.multipliers.ot_rest_day', 1.30);
    }
    return (float)Config::get('payroll.multipliers.ot_regular_day', 1.25);
  }

  /**
   * Extract date from common timesheet keys.
   * Supports: work_date, date, log_date, attendance_date
   */
  private static function extractDate(array $t): ?string {
    $keys = ['work_date', 'date', 'log_date', 'attendance_date'];
    foreach ($keys as $k) {
      if (!empty($t[$k])) return (string)$t[$k];
    }
    return null;
  }
}