<?php
namespace App\Services;

use App\Core\Config;
use App\Core\DB;
use App\Models\Timesheet;
use App\Models\Holiday;

final class PayrollCalculator {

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

      if ($hourlyRate <= 0 && $dailyRate > 0) {
        $hourlyRate = $dailyRate / 8.0;
      }

      $daysPresent   = 0;
      $minutesWorked = 0;
      $late          = 0;
      $ut            = 0;
      $ot            = 0;
      $nd            = 0;

      // Minute buckets
      $regularMinutes          = 0;
      $regularOtMinutes        = 0;
      $holidayMinutes          = 0;
      $holidayOtMinutes        = 0;
      $specialHolidayMinutes   = 0;
      $specialHolidayOtMinutes = 0;
      $sundayMinutes           = 0;
      $sundayOtMinutes         = 0;
      $nightDiffMinutes        = 0;

      foreach ($ts as $t) {
        $worked = max(0, (int)($t['minutes_worked'] ?? 0));
        $lateMinutes = max(0, (int)($t['minutes_late'] ?? 0));
        $utMinutes = max(0, (int)($t['minutes_ut'] ?? 0));
        $otMinutes = max(0, (int)($t['minutes_ot'] ?? 0));
        $ndMinutes = max(0, (int)($t['minutes_nd'] ?? 0));

        if ($worked <= 0 && $lateMinutes <= 0 && $utMinutes <= 0 && $otMinutes <= 0 && $ndMinutes <= 0) {
          continue;
        }

        if ($worked > 0) {
          $daysPresent++;
        }

        $minutesWorked += $worked;
        $late += $lateMinutes;
        $ut += $utMinutes;
        $ot += $otMinutes;
        $nd += $ndMinutes;

        $holidayType = $t['holiday_type'] ?? null;
        if ($holidayType === '' || $holidayType === false) {
          $holidayType = null;
        }

        if ($holidayType === null) {
          $d = self::extractDate($t);
          if ($d) {
            $holidayType = Holiday::typeOnDate($d);
          }
        }

        $isRestDay = ((int)($t['is_rest_day'] ?? 0) === 1);

        $classifiedOtMinutes = min($worked, $otMinutes);
        $baseMinutes = max(0, $worked - $classifiedOtMinutes);

        if ($holidayType === 'regular') {
          $holidayMinutes += $baseMinutes;
          $holidayOtMinutes += $classifiedOtMinutes;
        } elseif ($holidayType === 'special') {
          $specialHolidayMinutes += $baseMinutes;
          $specialHolidayOtMinutes += $classifiedOtMinutes;
        } elseif ($isRestDay) {
          $sundayMinutes += $baseMinutes;
          $sundayOtMinutes += $classifiedOtMinutes;
        } else {
          $regularMinutes += $baseMinutes;
          $regularOtMinutes += $classifiedOtMinutes;
        }

        $nightDiffMinutes += $ndMinutes;
      }

      $regularPay = self::computeRegularBasePay($regularMinutes, $dailyRate, $hourlyRate);

      $regularOtPay = self::computeByMinutes(
        $hourlyRate,
        $regularOtMinutes,
        (float)Config::get('payroll.multipliers.regular_ot', 1.25)
      );

      $regularHolidayPay = self::computeByMinutes(
        $hourlyRate,
        $holidayMinutes,
        (float)Config::get('payroll.multipliers.holiday', 1.00)
      );

      $regularHolidayOtPay = self::computeByMinutes(
        $hourlyRate,
        $holidayOtMinutes,
        (float)Config::get('payroll.multipliers.holiday_ot', 2.60)
      );

      $specialHolidayPay = self::computeByMinutes(
        $hourlyRate,
        $specialHolidayMinutes,
        (float)Config::get('payroll.multipliers.special_holiday', 1.30)
      );

      $specialHolidayOtPay = self::computeByMinutes(
        $hourlyRate,
        $specialHolidayOtMinutes,
        (float)Config::get('payroll.multipliers.special_holiday_ot', 1.69)
      );

      $sundayPay = self::computeByMinutes(
        $hourlyRate,
        $sundayMinutes,
        (float)Config::get('payroll.multipliers.sunday', 1.30)
      );

      $sundayOtPay = self::computeByMinutes(
        $hourlyRate,
        $sundayOtMinutes,
        (float)Config::get('payroll.multipliers.sunday_ot', 1.69)
      );

      $nightDiffPay = self::computeByMinutes(
        $hourlyRate,
        $nightDiffMinutes,
        (float)Config::get('payroll.multipliers.ot_night_diff', 0.10)
      );

      $regularPay = max(0.0, $regularPay);
      $regularOtPay = max(0.0, $regularOtPay);
      $regularHolidayPay = max(0.0, $regularHolidayPay);
      $regularHolidayOtPay = max(0.0, $regularHolidayOtPay);
      $specialHolidayPay = max(0.0, $specialHolidayPay);
      $specialHolidayOtPay = max(0.0, $specialHolidayOtPay);
      $sundayPay = max(0.0, $sundayPay);
      $sundayOtPay = max(0.0, $sundayOtPay);
      $nightDiffPay = max(0.0, $nightDiffPay);

      $subtotalPay = $regularPay
        + $regularOtPay
        + $regularHolidayPay
        + $regularHolidayOtPay
        + $specialHolidayPay
        + $specialHolidayOtPay
        + $sundayPay
        + $sundayOtPay
        + $nightDiffPay;

      $subtotalPay = max(0.0, $subtotalPay);

      $adminRate = (float)Config::get('payroll.fees.admin_rate', 0.15);
      if ($adminRate < 0) {
        $adminRate = 0.0;
      }

      $adminFee = $subtotalPay * $adminRate;
      $totalAmount = $subtotalPay + $adminFee;

      // Deductions should only apply against payable base minutes, never exceed payable base earnings.
      $deductMinutes = max(0, $late + $ut);
      $payableBaseMinutes = max(0, $regularMinutes + $holidayMinutes + $specialHolidayMinutes + $sundayMinutes);

      if ($payableBaseMinutes > 0) {
        $deductMinutes = min($deductMinutes, $payableBaseMinutes);
      } else {
        $deductMinutes = 0;
      }

      $deductions = 0.0;
      if ($deductMinutes > 0 && $hourlyRate > 0) {
        $deductions = $hourlyRate * ($deductMinutes / 60.0);
      }

      $baseEarnings = $regularPay + $regularHolidayPay + $specialHolidayPay + $sundayPay;
      if ($deductions > $baseEarnings) {
        $deductions = $baseEarnings;
      }

      $adjustments = -max(0.0, $deductions);
      $grossPay = $totalAmount + $adjustments;

      if ($grossPay < 0) {
        $grossPay = 0.0;
      }

      $basePay = $regularPay + $sundayPay;
      $holidayPay = $regularHolidayPay + $specialHolidayPay;
      $otPay = $regularOtPay + $regularHolidayOtPay + $specialHolidayOtPay + $sundayOtPay;
      $ndPay = $nightDiffPay;

      $rows[] = [
        'employee_id'                    => (int)$e['id'],
        'days_present'                   => $daysPresent,
        'hours_worked'                   => round($minutesWorked / 60.0, 2),
        'late_minutes'                   => $late,
        'ut_minutes'                     => $ut,
        'ot_minutes'                     => $ot,
        'nd_minutes'                     => $nd,

        'regular_minutes'                => $regularMinutes,
        'regular_ot_minutes'             => $regularOtMinutes,
        'regular_holiday_minutes'        => $holidayMinutes,
        'regular_holiday_ot_minutes'     => $holidayOtMinutes,
        'special_holiday_minutes'        => $specialHolidayMinutes,
        'special_holiday_ot_minutes'     => $specialHolidayOtMinutes,
        'sunday_minutes'                 => $sundayMinutes,
        'sunday_ot_minutes'              => $sundayOtMinutes,
        'night_diff_minutes'             => $nightDiffMinutes,

        'regular_pay'                    => round($regularPay, 2),
        'regular_ot_pay'                 => round($regularOtPay, 2),
        'regular_holiday_pay'            => round($regularHolidayPay, 2),
        'regular_holiday_ot_pay'         => round($regularHolidayOtPay, 2),
        'special_holiday_pay'            => round($specialHolidayPay, 2),
        'special_holiday_ot_pay'         => round($specialHolidayOtPay, 2),
        'sunday_pay'                     => round($sundayPay, 2),
        'sunday_ot_pay'                  => round($sundayOtPay, 2),
        'night_diff_pay'                 => round($nightDiffPay, 2),
        'subtotal_pay'                   => round($subtotalPay, 2),
        'admin_fee'                      => round($adminFee, 2),
        'total_amount'                   => round($totalAmount, 2),

        'base_pay'                       => round($basePay, 2),
        'holiday_pay'                    => round($holidayPay, 2),
        'ot_pay'                         => round($otPay, 2),
        'nd_pay'                         => round($ndPay, 2),
        'adjustments'                    => round($adjustments, 2),
        'gross_pay'                      => round($grossPay, 2),
      ];
    }

    return $rows;
  }

  private static function computeRegularBasePay(int $minutes, float $dailyRate, float $hourlyRate): float {
    if ($minutes <= 0) {
      return 0.0;
    }

    $requiredHours = (int)Config::get('payroll.period.regular_hours', 104);
    $requiredMinutes = $requiredHours * 60;
    $semiMonthlyDayFactor = (float)Config::get('payroll.period.semimonthly_day_factor', 12);
    $regularMultiplier = (float)Config::get('payroll.multipliers.regular', 1.00);

    if ($minutes === $requiredMinutes && $dailyRate > 0) {
      return max(0.0, $dailyRate * $semiMonthlyDayFactor * $regularMultiplier);
    }

    return max(0.0, self::computeByMinutes($hourlyRate, $minutes, $regularMultiplier));
  }

  private static function computeByMinutes(float $hourlyRate, int $minutes, float $multiplier): float {
    if ($hourlyRate <= 0 || $minutes <= 0) {
      return 0.0;
    }

    if ($multiplier < 0) {
      $multiplier = 0.0;
    }

    return max(0.0, $hourlyRate * ($minutes / 60.0) * $multiplier);
  }

  private static function extractDate(array $t): ?string {
    $keys = ['work_date', 'date', 'log_date', 'attendance_date'];
    foreach ($keys as $k) {
      if (!empty($t[$k])) {
        return (string)$t[$k];
      }
    }
    return null;
  }
}