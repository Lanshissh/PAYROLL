<?php
namespace App\Services;

use App\Core\Config;
use App\Core\DB;
use App\Models\Agency;
use App\Models\TaxSetting;
use App\Models\Timesheet;
use App\Models\Holiday;
use RuntimeException;

final class PayrollCalculator {

  public static function isLeapYear(int $year): bool {
    return $year > 0
      && (($year % 400) === 0 || (($year % 4) === 0 && ($year % 100) !== 0));
  }

  public static function annualWorkingDaysForYear(int $year): int {
    return self::isLeapYear($year) ? 314 : 313;
  }

  public static function rateYearFromDate(?string $effectiveDate = null): int {
    $value = trim((string)$effectiveDate);
    if ($value !== '' && preg_match('/^(\d{4})-\d{2}-\d{2}/', $value, $matches) === 1) {
      $year = (int)$matches[1];
      if ($year > 0) {
        return $year;
      }
    }

    return (int)date('Y');
  }

  public static function calculateBaseRates(
    float $monthlySalary,
    float $regularHoursPerDay,
    int $year
  ): array {
    $monthlySalary = max(0.0, $monthlySalary);
    $regularHoursPerDay = max(0.0, $regularHoursPerDay);
    $annualWorkingDays = self::annualWorkingDaysForYear($year);
    $dailyRate = $monthlySalary > 0
      ? ($monthlySalary * 12.0) / $annualWorkingDays
      : 0.0;
    $hourlyRate = $dailyRate > 0 && $regularHoursPerDay > 0
      ? $dailyRate / $regularHoursPerDay
      : 0.0;

    return [
      'rate_year' => $year,
      'annual_working_days' => $annualWorkingDays,
      'monthly_no_of_days' => $annualWorkingDays / 12.0,
      'daily_rate' => $dailyRate,
      'hourly_rate' => $hourlyRate,
    ];
  }

  public static function getPositionProfile(?string $position, ?int $agencyId = null): ?array {
    $position = trim((string)$position);
    if ($position === '') {
      return null;
    }

    DB::pdo()->exec("
      ALTER TABLE payroll_positions
      ADD COLUMN IF NOT EXISTS is_active TINYINT(1) NOT NULL DEFAULT 1 AFTER multiplier_profile_id
    ");

    DB::pdo()->exec("
      ALTER TABLE payroll_positions
      ADD COLUMN IF NOT EXISTS regular_hours_per_day DECIMAL(5,2) NOT NULL DEFAULT 8.00 AFTER monthly_no_of_days
    ");

    DB::pdo()->exec("
      ALTER TABLE payroll_positions
      ADD COLUMN IF NOT EXISTS auto_deduct_unpaid_break TINYINT(1) NOT NULL DEFAULT 0 AFTER regular_hours_per_day
    ");

    DB::pdo()->exec("
      ALTER TABLE payroll_positions
      ADD COLUMN IF NOT EXISTS compressed_workweek TINYINT(1) NOT NULL DEFAULT 0 AFTER auto_deduct_unpaid_break
    ");

    $st = DB::pdo()->prepare("
      SELECT
        p.id,
        p.position_name,
        p.shift_type,
        p.rates_description,
        p.monthly_salary,
        p.monthly_no_of_days,
        p.regular_hours_per_day,
        p.auto_deduct_unpaid_break,
        p.compressed_workweek,
        p.daily_rate,
        p.hourly_rate,
        p.multiplier_profile_id,
        m.name AS multiplier_name,
        m.description AS multiplier_description,
        m.regular,
        m.regular_ot,
        m.holiday,
        m.holiday_ot,
        m.special_holiday,
        m.special_holiday_ot,
        m.sunday,
        m.sunday_ot,
        m.ot_night_diff
      FROM payroll_positions p
      INNER JOIN payroll_multiplier_profiles m
        ON m.id = p.multiplier_profile_id
      WHERE p.position_name = ?
        AND (? IS NULL OR p.agency_id = ? OR p.agency_id IS NULL)
        AND p.is_active = 1
      ORDER BY CASE WHEN p.agency_id = ? THEN 0 ELSE 1 END, p.id DESC
      LIMIT 1
    ");
    $st->execute([$position, $agencyId, $agencyId, $agencyId]);
    $row = $st->fetch();

    return is_array($row) ? $row : null;
  }

  public static function getRatesForPosition(
    ?string $position,
    ?int $agencyId = null,
    ?string $effectiveDate = null
  ): ?array {
    $profile = self::getPositionProfile($position, $agencyId);
    if (!$profile) {
      return null;
    }

    $monthlySalary = max(0.0, (float)($profile['monthly_salary'] ?? 0));
    $regularHoursPerDay = max(0.0, (float)($profile['regular_hours_per_day'] ?? 8));
    $dailyRate = max(0.0, (float)($profile['daily_rate'] ?? 0));
    $hourlyRate = max(0.0, (float)($profile['hourly_rate'] ?? 0));
    $rateYear = self::rateYearFromDate($effectiveDate);
    $baseRates = self::calculateBaseRates($monthlySalary, $regularHoursPerDay, $rateYear);
    $monthlyDays = (float)$baseRates['monthly_no_of_days'];

    if ($monthlySalary > 0) {
      $dailyRate = (float)$baseRates['daily_rate'];
      $hourlyRate = (float)$baseRates['hourly_rate'];
    }

    if ($hourlyRate <= 0 && $dailyRate > 0 && $regularHoursPerDay > 0) {
      $hourlyRate = $dailyRate / $regularHoursPerDay;
    }

    return [
      'position_id' => (int)($profile['id'] ?? 0),
      'position_name' => (string)($profile['position_name'] ?? ''),
      'shift_type' => strtolower(trim((string)($profile['shift_type'] ?? 'day'))) === 'night' ? 'night' : 'day',
      'night_diff_included_in_salary' => strtolower(trim((string)($profile['shift_type'] ?? 'day'))) === 'night',
      'rates_description' => (string)($profile['rates_description'] ?? ''),
      'monthly_salary' => $monthlySalary,
      'monthly_no_of_days' => $monthlyDays,
      'rate_year' => $rateYear,
      'annual_working_days' => (int)$baseRates['annual_working_days'],
      'regular_hours_per_day' => $regularHoursPerDay,
      'auto_deduct_unpaid_break' => !empty($profile['auto_deduct_unpaid_break']),
      'compressed_workweek' => !empty($profile['compressed_workweek']),
      'daily_rate' => $dailyRate,
      'hourly_rate' => $hourlyRate,
      'multiplier_profile_id' => (int)($profile['multiplier_profile_id'] ?? 0),
      'multiplier_name' => (string)($profile['multiplier_name'] ?? ''),
      'multiplier_description' => (string)($profile['multiplier_description'] ?? ''),
      'regular' => max(0.0, (float)($profile['regular'] ?? 0)),
      'regular_ot' => max(0.0, (float)($profile['regular_ot'] ?? 0)),
      'holiday' => max(0.0, (float)($profile['holiday'] ?? 0)),
      'holiday_ot' => max(0.0, (float)($profile['holiday_ot'] ?? 0)),
      'special_holiday' => max(0.0, (float)($profile['special_holiday'] ?? 0)),
      'special_holiday_ot' => max(0.0, (float)($profile['special_holiday_ot'] ?? 0)),
      'sunday' => max(0.0, (float)($profile['sunday'] ?? 0)),
      'sunday_ot' => max(0.0, (float)($profile['sunday_ot'] ?? 0)),
      'ot_night_diff' => max(0.0, (float)($profile['ot_night_diff'] ?? 0)),
    ];
  }

  public static function getRatesForPositionOrFail(
    ?string $position,
    ?int $agencyId = null,
    ?string $effectiveDate = null
  ): array {
    $position = trim((string)$position);
    $rates = self::getRatesForPosition($position, $agencyId, $effectiveDate);

    if (!$rates) {
      throw new RuntimeException('No payroll position profile found for position/designation: ' . $position);
    }

    return $rates;
  }

  public static function computeForAgency(int $agencyId, string $from, string $to, ?int $buildingId = null): array {
    $pdo = DB::pdo();
    Agency::ensureTaxColumn();

    $st = $pdo->prepare("SELECT * FROM agencies WHERE id = ? LIMIT 1");
    $st->execute([$agencyId]);
    $agency = $st->fetch();

    if (!is_array($agency)) {
      throw new RuntimeException('Agency not found.');
    }

    $agencyAdminRate = self::normalizeTaxRate($agency['agency_rate'] ?? 0);

    $st = $pdo->prepare("SELECT * FROM employees WHERE agency_id = ? AND status = 'active'");
    $st->execute([$agencyId]);
    $employeesRaw = $st->fetchAll();

    $employees = [];
    if (is_array($employeesRaw)) {
      foreach ($employeesRaw as $row) {
        if (is_array($row)) {
          $employees[] = $row;
        }
      }
    }

    $taxSettingId = (int)($agency['tax_setting_id'] ?? 0);
    $taxSetting = $taxSettingId > 0 ? TaxSetting::find($taxSettingId) : TaxSetting::current();
    if (empty($taxSetting['id'])) {
      $taxSetting = TaxSetting::current();
    }
    $vatRate = self::normalizeTaxRate($taxSetting['vat_rate'] ?? 0);
    $withholdingRate = self::normalizeTaxRate($taxSetting['withholding_rate'] ?? 0);
    $taxIncludeSubtotal = (int)($agency['tax_include_subtotal'] ?? 0) === 1;

    $rows = [];
    $missingPositions = [];

    foreach ($employees as $e) {
      $employeeId = (int)($e['id'] ?? 0);
      $tsRaw = Timesheet::forEmployeeRange($employeeId, $from, $to, $buildingId);
      $ts = is_array($tsRaw) ? $tsRaw : [];
      if (empty($ts)) {
        continue;
      }

      $rateBuckets = [];
      $resolvedHourlyRates = [];

      $daysPresent   = 0;
      $minutesWorked = 0;
      $hoursWorked   = 0.0;
      $late          = 0;
      $ut            = 0;
      $ot            = 0;
      $nd            = 0;

      $regularMinutes          = 0;
      $regularOtMinutes        = 0;
      $holidayMinutes          = 0;
      $holidayOtMinutes        = 0;
      $specialHolidayMinutes   = 0;
      $specialHolidayOtMinutes = 0;
      $sundayMinutes           = 0;
      $sundayOtMinutes         = 0;
      $nightDiffMinutes        = 0;
      $regularNightDiffMinutes = 0;
      $otNightDiffMinutes      = 0;
      $nightDiffPay            = 0.0;

      foreach ($ts as $t) {
        if (!is_array($t)) {
          continue;
        }
        if (!self::isPayrollEligibleTimesheet($t)) {
          continue;
        }

        $position = trim((string)($t['schedule_position_name'] ?? ''));
        if ($position === '') {
          $missingPositions[] = 'Employee #' . $employeeId . ' has a schedule without a position/designation';
          continue;
        }

        $rates = self::getRatesForPosition(
          $position,
          $agencyId,
          (string)($t['work_date'] ?? $from)
        );
        if (!$rates) {
          $missingPositions[] = $position;
          continue;
        }

        $dailyRate = max(0.0, (float)($t['schedule_daily_rate'] ?? 0));
        $hourlyRate = max(0.0, (float)($t['schedule_hourly_rate'] ?? 0));
        if ($dailyRate <= 0 && $hourlyRate <= 0) {
          $missingPositions[] = $position . ' (schedule rate is missing)';
          continue;
        }
        $regularHoursPerDay = max(0.0, (float)($rates['regular_hours_per_day'] ?? 8));
        if ($hourlyRate <= 0 && $dailyRate > 0 && $regularHoursPerDay > 0) {
          $hourlyRate = $dailyRate / $regularHoursPerDay;
        }
        $resolvedHourlyRates[] = $hourlyRate;

        $bucketKey = implode('|', [
          (string)($rates['position_id'] ?? 0),
          number_format($dailyRate, 8, '.', ''),
          number_format($hourlyRate, 8, '.', ''),
        ]);
        if (!isset($rateBuckets[$bucketKey])) {
          $rateBuckets[$bucketKey] = [
            'position' => $position,
            'rates' => $rates,
            'daily_rate' => $dailyRate,
            'hourly_rate' => $hourlyRate,
            'days_present' => 0,
            'regular_minutes' => 0,
            'regular_ot_minutes' => 0,
            'holiday_minutes' => 0,
            'holiday_ot_minutes' => 0,
            'special_holiday_minutes' => 0,
            'special_holiday_ot_minutes' => 0,
            'sunday_minutes' => 0,
            'sunday_ot_minutes' => 0,
            'late_minutes' => 0,
            'ut_minutes' => 0,
          ];
        }
        $bucket =& $rateBuckets[$bucketKey];
        $nightDiffPremiumRate = self::nightDiffPremiumRate($rates);
        $regularNightDiffPremiumRate = !empty($rates['night_diff_included_in_salary'])
          ? 0.0
          : $nightDiffPremiumRate;

        $worked = max(0, (int)($t['minutes_worked'] ?? 0));
        $lateMinutes = max(0, (int)($t['minutes_late'] ?? 0));
        $utMinutes = max(0, (int)($t['minutes_ut'] ?? 0));
        $otMinutes = max(0, (int)($t['minutes_ot'] ?? 0));
        $ndMinutes = max(0, (int)($t['minutes_nd'] ?? 0));
        [$worked, $otMinutes] = self::capDutyMinutes($worked, $otMinutes);
        $ndMinutes = min($ndMinutes, $worked);

        if ($worked <= 0 && $lateMinutes <= 0 && $utMinutes <= 0 && $otMinutes <= 0 && $ndMinutes <= 0) {
          continue;
        }

        if ($worked > 0) {
          $daysPresent++;
          $bucket['days_present']++;
        }

        $minutesWorked += $worked;
        $hoursWorked = $minutesWorked / 60.0;
        $late += $lateMinutes;
        $ut += $utMinutes;
        $bucket['late_minutes'] += $lateMinutes;
        $bucket['ut_minutes'] += $utMinutes;

        $holidayType = $t['holiday_type'] ?? null;
        if ($holidayType === '' || $holidayType === false) {
          $holidayType = null;
        }

        if ($holidayType === null) {
          $d = self::extractDate($t);
          if ($d) {
            $buildingId = !empty($t['building_id']) ? (int)$t['building_id'] : null;
            $holidayType = Holiday::typeOnDate($d, $buildingId);
          }
        }

        $isRestDay = ((int)($t['is_rest_day'] ?? 0) === 1);

        // An approved schedule OT window is the maximum payable OT, but the
        // position profile determines when regular time actually ends. This
        // prevents a contained schedule marker such as 03:00-07:00 from
        // turning four hours into OT when the position has 11 regular hours.
        $dailyRegularMinutes = $regularHoursPerDay > 0
          ? (int)round($regularHoursPerDay * 60)
          : 0;
        $positionExcessMinutes = !empty($rates['compressed_workweek'])
          ? $otMinutes
          : ($dailyRegularMinutes > 0
          ? max(0, $worked - $dailyRegularMinutes)
          : $otMinutes);
        $classifiedOtMinutes = min($worked, $otMinutes, $positionExcessMinutes);
        $ot += $classifiedOtMinutes;
        $baseMinutes = max(0, $worked - $classifiedOtMinutes);
        [$baseNightDiffMinutes, $classifiedOtNightDiffMinutes] = self::splitNightDiffMinutes(
          $t,
          $ndMinutes,
          $baseMinutes,
          $classifiedOtMinutes
        );
        $ndMinutes = $baseNightDiffMinutes + $classifiedOtNightDiffMinutes;
        $nd += $ndMinutes;
        $regularNightDiffMinutes += $baseNightDiffMinutes;
        $otNightDiffMinutes += $classifiedOtNightDiffMinutes;

        if ($holidayType === 'regular') {
          $holidayMinutes += $baseMinutes;
          $holidayOtMinutes += $classifiedOtMinutes;
          $bucket['holiday_minutes'] += $baseMinutes;
          $bucket['holiday_ot_minutes'] += $classifiedOtMinutes;
          $nightDiffPay += self::computeByMinutes($hourlyRate, $baseNightDiffMinutes, (float)$rates['holiday'] * $regularNightDiffPremiumRate);
          $nightDiffPay += self::computeByMinutes($hourlyRate, $classifiedOtNightDiffMinutes, (float)$rates['holiday_ot'] * $nightDiffPremiumRate);
        } elseif ($holidayType === 'special') {
          $specialHolidayMinutes += $baseMinutes;
          $specialHolidayOtMinutes += $classifiedOtMinutes;
          $bucket['special_holiday_minutes'] += $baseMinutes;
          $bucket['special_holiday_ot_minutes'] += $classifiedOtMinutes;
          $nightDiffPay += self::computeByMinutes($hourlyRate, $baseNightDiffMinutes, (float)$rates['special_holiday'] * $regularNightDiffPremiumRate);
          $nightDiffPay += self::computeByMinutes($hourlyRate, $classifiedOtNightDiffMinutes, (float)$rates['special_holiday_ot'] * $nightDiffPremiumRate);
        } elseif ($isRestDay) {
          $sundayMinutes += $baseMinutes;
          $sundayOtMinutes += $classifiedOtMinutes;
          $bucket['sunday_minutes'] += $baseMinutes;
          $bucket['sunday_ot_minutes'] += $classifiedOtMinutes;
          $nightDiffPay += self::computeByMinutes($hourlyRate, $baseNightDiffMinutes, (float)$rates['sunday'] * $regularNightDiffPremiumRate);
          $nightDiffPay += self::computeByMinutes($hourlyRate, $classifiedOtNightDiffMinutes, (float)$rates['sunday_ot'] * $nightDiffPremiumRate);
        } else {
          $regularMinutes += $baseMinutes;
          $regularOtMinutes += $classifiedOtMinutes;
          $bucket['regular_minutes'] += $baseMinutes;
          $bucket['regular_ot_minutes'] += $classifiedOtMinutes;
          $nightDiffPay += self::computeByMinutes($hourlyRate, $baseNightDiffMinutes, (float)$rates['regular'] * $regularNightDiffPremiumRate);
          $nightDiffPay += self::computeByMinutes($hourlyRate, $classifiedOtNightDiffMinutes, (float)$rates['regular_ot'] * $nightDiffPremiumRate);
        }

        $nightDiffMinutes += $ndMinutes;
        unset($bucket);
      }

      if ($minutesWorked <= 0 && $late <= 0 && $ut <= 0 && $ot <= 0 && $nd <= 0) {
        continue;
      }

      $regularPay = 0.0;
      $regularOtPay = 0.0;
      $regularHolidayPay = 0.0;
      $regularHolidayOtPay = 0.0;
      $specialHolidayPay = 0.0;
      $specialHolidayOtPay = 0.0;
      $sundayPay = 0.0;
      $sundayOtPay = 0.0;
      $deductions = 0.0;
      $positionComputations = [];
      $singleRateBucket = count($rateBuckets) === 1;
      $scheduledDays = self::scheduledDaysForEmployee($employeeId, $from, $to, $buildingId);
      $periodDays = self::inclusivePeriodDays($from, $to);

      foreach ($rateBuckets as $bucket) {
        $bucketRates = $bucket['rates'];
        $bucketDailyRate = (float)$bucket['daily_rate'];
        $bucketHourlyRate = (float)$bucket['hourly_rate'];
        $regularMultiplier = (float)$bucketRates['regular'];
        $monthlySalary = max(0.0, (float)($bucketRates['monthly_salary'] ?? 0));
        $monthlyNoOfDays = max(0.0, (float)($bucketRates['monthly_no_of_days'] ?? 0));
        $usesMonthlySalaryBasis = $singleRateBucket
          && $monthlySalary > 0
          && $monthlyNoOfDays > 0
          && $periodDays >= (int)ceil($monthlyNoOfDays);
        $compressedShortfallMinutes = 0;
        if ($usesMonthlySalaryBasis && !empty($bucketRates['compressed_workweek'])) {
          $scheduledRegularMinutes = self::scheduledRegularMinutesForEmployeePosition(
            $employeeId,
            $from,
            $to,
            $buildingId,
            (string)($bucket['position'] ?? ''),
            !empty($bucketRates['auto_deduct_unpaid_break'])
          );
          $actualBaseMinutes = (int)$bucket['regular_minutes']
            + (int)$bucket['holiday_minutes']
            + (int)$bucket['special_holiday_minutes']
            + (int)$bucket['sunday_minutes'];
          $compressedShortfallMinutes = max(0, $scheduledRegularMinutes - $actualBaseMinutes);
        }

        if ($usesMonthlySalaryBasis) {
          if (!empty($bucketRates['compressed_workweek'])) {
            $regularPay += max(0.0, $monthlySalary * $regularMultiplier);
          } else {
            $absentDays = max(0, $scheduledDays - (int)$bucket['days_present']);
            $absenceDeduction = $bucketDailyRate * $absentDays * $regularMultiplier;
            $regularPay += max(0.0, ($monthlySalary * $regularMultiplier) - $absenceDeduction);
          }
        } else {
          $regularPay += self::computeRegularBasePay(
            (int)$bucket['regular_minutes'],
            $bucketDailyRate,
            $bucketHourlyRate,
            $regularMultiplier
          );
        }

        $regularOtPay += self::computeByMinutes($bucketHourlyRate, (int)$bucket['regular_ot_minutes'], (float)$bucketRates['regular_ot']);
        $holidayBaseMultiplier = $usesMonthlySalaryBasis
          ? max(0.0, (float)$bucketRates['holiday'] - $regularMultiplier)
          : (float)$bucketRates['holiday'];
        $specialHolidayBaseMultiplier = $usesMonthlySalaryBasis
          ? max(0.0, (float)$bucketRates['special_holiday'] - $regularMultiplier)
          : (float)$bucketRates['special_holiday'];
        $sundayBaseMultiplier = $usesMonthlySalaryBasis
          ? max(0.0, (float)$bucketRates['sunday'] - $regularMultiplier)
          : (float)$bucketRates['sunday'];
        $regularHolidayPay += self::computeByMinutes($bucketHourlyRate, (int)$bucket['holiday_minutes'], $holidayBaseMultiplier);
        $regularHolidayOtPay += self::computeByMinutes($bucketHourlyRate, (int)$bucket['holiday_ot_minutes'], (float)$bucketRates['holiday_ot']);
        $specialHolidayPay += self::computeByMinutes($bucketHourlyRate, (int)$bucket['special_holiday_minutes'], $specialHolidayBaseMultiplier);
        $specialHolidayOtPay += self::computeByMinutes($bucketHourlyRate, (int)$bucket['special_holiday_ot_minutes'], (float)$bucketRates['special_holiday_ot']);
        $sundayPay += self::computeByMinutes($bucketHourlyRate, (int)$bucket['sunday_minutes'], $sundayBaseMultiplier);
        $sundayOtPay += self::computeByMinutes($bucketHourlyRate, (int)$bucket['sunday_ot_minutes'], (float)$bucketRates['sunday_ot']);

        // Minute-based pay already excludes late and undertime from the
        // credited regular minutes. Deduct them separately only when regular
        // pay came from the full monthly-salary basis.
        if ($usesMonthlySalaryBasis && !empty($bucketRates['compressed_workweek'])) {
          $deductions += self::computeByMinutes(
            $bucketHourlyRate,
            $compressedShortfallMinutes,
            $regularMultiplier
          );
        } elseif ($usesMonthlySalaryBasis) {
          $bucketDeductMinutes = max(0, (int)$bucket['late_minutes'] + (int)$bucket['ut_minutes']);
          $bucketBaseMinutes = max(
            0,
            (int)$bucket['regular_minutes']
            + (int)$bucket['holiday_minutes']
            + (int)$bucket['special_holiday_minutes']
            + (int)$bucket['sunday_minutes']
          );
          $bucketDeductMinutes = $bucketBaseMinutes > 0 ? min($bucketDeductMinutes, $bucketBaseMinutes) : 0;
          $deductions += self::computeByMinutes($bucketHourlyRate, $bucketDeductMinutes, 1.0);
        }

        $bucketAbsentDays = $usesMonthlySalaryBasis
          ? (!empty($bucketRates['compressed_workweek']) && $regularHoursPerDay > 0
            ? $compressedShortfallMinutes / ($regularHoursPerDay * 60)
            : max(0, $scheduledDays - (int)$bucket['days_present']))
          : 0;
        $bucketRegularPay = $usesMonthlySalaryBasis
          ? max(0.0, ($monthlySalary * $regularMultiplier) - ($bucketDailyRate * $bucketAbsentDays * $regularMultiplier))
          : self::computeRegularBasePay(
              (int)$bucket['regular_minutes'],
              $bucketDailyRate,
              $bucketHourlyRate,
              $regularMultiplier
            );
        $semiMonthlyRequiredMinutes = (int)Config::get('payroll.period.regular_hours', 104) * 60;
        $semiMonthlyDayFactor = (float)Config::get('payroll.period.semimonthly_day_factor', 12);
        $usesSemiMonthlyDayFactor = !$usesMonthlySalaryBasis
          && (int)$bucket['regular_minutes'] === $semiMonthlyRequiredMinutes
          && $bucketDailyRate > 0;
        $bucketDeductionMinutes = 0;
        $bucketDeductionPay = 0.0;
        if ($usesMonthlySalaryBasis && !empty($bucketRates['compressed_workweek'])) {
          $bucketDeductionMinutes = $compressedShortfallMinutes;
          $bucketDeductionPay = self::computeByMinutes(
            $bucketHourlyRate,
            $bucketDeductionMinutes,
            $regularMultiplier
          );
        } elseif ($usesMonthlySalaryBasis) {
          $bucketDeductionMinutes = max(0, (int)$bucket['late_minutes'] + (int)$bucket['ut_minutes']);
          $bucketBaseMinutes = max(
            0,
            (int)$bucket['regular_minutes']
            + (int)$bucket['holiday_minutes']
            + (int)$bucket['special_holiday_minutes']
            + (int)$bucket['sunday_minutes']
          );
          $bucketDeductionMinutes = $bucketBaseMinutes > 0
            ? min($bucketDeductionMinutes, $bucketBaseMinutes)
            : 0;
          $bucketDeductionPay = self::computeByMinutes($bucketHourlyRate, $bucketDeductionMinutes, 1.0);
        }

        $positionComputations[] = [
          'position_name' => (string)($bucket['position'] ?? ''),
          'shift_type' => (string)($bucketRates['shift_type'] ?? 'day'),
          'night_diff_included_in_salary' => !empty($bucketRates['night_diff_included_in_salary']),
          'rate_year' => (int)($bucketRates['rate_year'] ?? 0),
          'annual_working_days' => (int)($bucketRates['annual_working_days'] ?? 0),
          'monthly_salary' => round($monthlySalary, 4),
          'monthly_no_of_days' => round($monthlyNoOfDays, 4),
          'regular_hours_per_day' => round((float)($bucketRates['regular_hours_per_day'] ?? 0), 4),
          'auto_deduct_unpaid_break' => !empty($bucketRates['auto_deduct_unpaid_break']),
          'compressed_workweek' => !empty($bucketRates['compressed_workweek']),
          'daily_rate' => round($bucketDailyRate, 6),
          'hourly_rate' => round($bucketHourlyRate, 6),
          'uses_monthly_salary_basis' => $usesMonthlySalaryBasis,
          'uses_semimonthly_day_factor' => $usesSemiMonthlyDayFactor,
          'semimonthly_day_factor' => round($semiMonthlyDayFactor, 4),
          'scheduled_days' => $scheduledDays,
          'days_present' => (int)$bucket['days_present'],
          'absent_days' => round((float)$bucketAbsentDays, 4),
          'late_minutes' => (int)$bucket['late_minutes'],
          'ut_minutes' => (int)$bucket['ut_minutes'],
          'deduction_minutes' => $bucketDeductionMinutes,
          'deduction_pay' => round($bucketDeductionPay, 2),
          'components' => [
            'regular' => [
              'minutes' => (int)$bucket['regular_minutes'],
              'multiplier' => round($regularMultiplier, 6),
              'pay' => round($bucketRegularPay, 2),
            ],
            'regular_ot' => [
              'minutes' => (int)$bucket['regular_ot_minutes'],
              'multiplier' => round((float)$bucketRates['regular_ot'], 6),
              'pay' => round(self::computeByMinutes($bucketHourlyRate, (int)$bucket['regular_ot_minutes'], (float)$bucketRates['regular_ot']), 2),
            ],
            'holiday' => [
              'minutes' => (int)$bucket['holiday_minutes'],
              'multiplier' => round($holidayBaseMultiplier, 6),
              'pay' => round(self::computeByMinutes($bucketHourlyRate, (int)$bucket['holiday_minutes'], $holidayBaseMultiplier), 2),
            ],
            'holiday_ot' => [
              'minutes' => (int)$bucket['holiday_ot_minutes'],
              'multiplier' => round((float)$bucketRates['holiday_ot'], 6),
              'pay' => round(self::computeByMinutes($bucketHourlyRate, (int)$bucket['holiday_ot_minutes'], (float)$bucketRates['holiday_ot']), 2),
            ],
            'special_holiday' => [
              'minutes' => (int)$bucket['special_holiday_minutes'],
              'multiplier' => round($specialHolidayBaseMultiplier, 6),
              'pay' => round(self::computeByMinutes($bucketHourlyRate, (int)$bucket['special_holiday_minutes'], $specialHolidayBaseMultiplier), 2),
            ],
            'special_holiday_ot' => [
              'minutes' => (int)$bucket['special_holiday_ot_minutes'],
              'multiplier' => round((float)$bucketRates['special_holiday_ot'], 6),
              'pay' => round(self::computeByMinutes($bucketHourlyRate, (int)$bucket['special_holiday_ot_minutes'], (float)$bucketRates['special_holiday_ot']), 2),
            ],
            'sunday' => [
              'minutes' => (int)$bucket['sunday_minutes'],
              'multiplier' => round($sundayBaseMultiplier, 6),
              'pay' => round(self::computeByMinutes($bucketHourlyRate, (int)$bucket['sunday_minutes'], $sundayBaseMultiplier), 2),
            ],
            'sunday_ot' => [
              'minutes' => (int)$bucket['sunday_ot_minutes'],
              'multiplier' => round((float)$bucketRates['sunday_ot'], 6),
              'pay' => round(self::computeByMinutes($bucketHourlyRate, (int)$bucket['sunday_ot_minutes'], (float)$bucketRates['sunday_ot']), 2),
            ],
          ],
        ];
      }

      $summaryBucket = reset($rateBuckets);
      $summaryRates = is_array($summaryBucket) ? (array)$summaryBucket['rates'] : [];
      $positionNames = array_values(array_unique(array_filter(array_map(
        static fn(array $calculation): string => trim((string)($calculation['position_name'] ?? '')),
        $positionComputations
      ))));
      $positionName = count($positionNames) === 1
        ? $positionNames[0]
        : implode(' / ', $positionNames);
      $hourlyRate = $resolvedHourlyRates !== []
        ? array_sum($resolvedHourlyRates) / count($resolvedHourlyRates)
        : 0.0;

      // Build invoice totals from the same two-decimal component values shown
      // in the voucher so row arithmetic and footer totals always reconcile.
      $regularPay = round($regularPay, 2);
      $regularOtPay = round($regularOtPay, 2);
      $regularHolidayPay = round($regularHolidayPay, 2);
      $regularHolidayOtPay = round($regularHolidayOtPay, 2);
      $specialHolidayPay = round($specialHolidayPay, 2);
      $specialHolidayOtPay = round($specialHolidayOtPay, 2);
      $sundayPay = round($sundayPay, 2);
      $sundayOtPay = round($sundayOtPay, 2);
      $nightDiffPay = round($nightDiffPay, 2);

      $subtotalPay = round(max(0.0,
        $regularPay
        + $regularOtPay
        + $regularHolidayPay
        + $regularHolidayOtPay
        + $specialHolidayPay
        + $specialHolidayOtPay
        + $sundayPay
        + $sundayOtPay
        + $nightDiffPay
      ), 2);

      $adminFee = round($subtotalPay * $agencyAdminRate, 2);
      $taxBase = $taxIncludeSubtotal ? ($subtotalPay + $adminFee) : $adminFee;
      $vatAmount = round($taxBase * $vatRate, 2);
      $withholdingTax = round($taxBase * $withholdingRate, 2);
      $totalAmount = round($subtotalPay + $adminFee + $vatAmount - $withholdingTax, 2);

      $baseEarnings = $regularPay + $regularHolidayPay + $specialHolidayPay + $sundayPay;
      if ($deductions > $baseEarnings) {
        $deductions = $baseEarnings;
      }

      $adjustments = round(-max(0.0, $deductions), 2);
      $grossPay = round(max(0.0, $totalAmount + $adjustments), 2);

      $basePay = $regularPay + $sundayPay;
      $holidayPay = $regularHolidayPay + $specialHolidayPay;
      $otPay = $regularOtPay + $regularHolidayOtPay + $specialHolidayOtPay + $sundayOtPay;
      $ndPay = $nightDiffPay;

      $rows[] = [
        'employee_id'                    => $employeeId,
        'position_name'                  => $positionName,
        'days_present'                   => $daysPresent,
        'hours_worked'                   => round($hoursWorked, 2),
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
        'regular_night_diff_minutes'     => $regularNightDiffMinutes,
        'ot_night_diff_minutes'          => $otNightDiffMinutes,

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
        'vat_rate'                       => round($vatRate, 4),
        'withholding_rate'               => round($withholdingRate, 4),
        'vat_amount'                     => round($vatAmount, 2),
        'withholding_tax'                => round($withholdingTax, 2),
        'agency_rate'                    => round($agencyAdminRate, 4),
        'total_amount'                   => round($totalAmount, 2),

        'base_pay'                       => round($basePay, 2),
        'holiday_pay'                    => round($holidayPay, 2),
        'ot_pay'                         => round($otPay, 2),
        'nd_pay'                         => round($ndPay, 2),
        'adjustments'                    => round($adjustments, 2),
        'gross_pay'                      => round($grossPay, 2),
        'hourly_rate'                    => round($hourlyRate, 6),
        'regular_ot_multiplier'          => round((float)($summaryRates['regular_ot'] ?? 0), 6),
        'calculation_data'               => [
          'version' => 1,
          'cutoff_from' => $from,
          'cutoff_to' => $to,
          'positions' => $positionComputations,
        ],
      ];
    }

    if (!empty($missingPositions)) {
      $missingPositions = array_values(array_unique($missingPositions));
      throw new RuntimeException(
        'Payroll cannot be created because some positions/designations do not have a saved position profile or linked multiplier profile yet: '
        . implode(', ', $missingPositions)
      );
    }

    return $rows;
  }

  private static function isPayrollEligibleTimesheet(array $timesheet): bool {
    $status = strtolower(trim((string)($timesheet['validation_status'] ?? 'valid')));
    if ($status === '') {
      $status = 'valid';
    }

    if (!in_array($status, ['valid', 'ot_pending_approval'], true)) {
      return false;
    }

    if (array_key_exists('has_payroll_schedule', $timesheet) && (int)$timesheet['has_payroll_schedule'] !== 1) {
      return false;
    }

    return true;
  }

  private static function computeRegularBasePay(int $minutes, float $dailyRate, float $hourlyRate, float $regularMultiplier): float {
    if ($minutes <= 0) {
      return 0.0;
    }

    $requiredHours = (int)Config::get('payroll.period.regular_hours', 104);
    $requiredMinutes = $requiredHours * 60;
    $semiMonthlyDayFactor = (float)Config::get('payroll.period.semimonthly_day_factor', 12);

    if ($minutes === $requiredMinutes && $dailyRate > 0) {
      return max(0.0, $dailyRate * $semiMonthlyDayFactor * $regularMultiplier);
    }

    return max(0.0, self::computeByMinutes($hourlyRate, $minutes, $regularMultiplier));
  }

  private static function scheduledRegularMinutesForEmployeePosition(
    int $employeeId,
    string $from,
    string $to,
    ?int $buildingId,
    string $position,
    bool $autoDeductUnpaidBreak
  ): int {
    $position = trim($position);
    if ($employeeId <= 0 || $from === '' || $to === '' || $position === '') {
      return 0;
    }

    $sql = "SELECT es.work_date, es.first_duty_in, es.first_duty_out, es.second_duty_in, es.second_duty_out
      FROM employee_schedules es
      JOIN employees e ON e.id = es.employee_id
      WHERE es.employee_id = ?
        AND es.work_date BETWEEN ? AND ?
        AND LOWER(TRIM(COALESCE(NULLIF(es.position_name, ''), e.position))) = LOWER(?)";
    $params = [$employeeId, $from, $to, $position];
    if ($buildingId !== null && $buildingId > 0) {
      $sql .= " AND es.building_id = ?";
      $params[] = $buildingId;
    }

    $st = DB::pdo()->prepare($sql);
    $st->execute($params);
    return self::scheduledRegularMinutesForRows($st->fetchAll(), $autoDeductUnpaidBreak);
  }

  private static function scheduledRegularMinutesForRows(array $rows, bool $autoDeductUnpaidBreak): int {
    $minutes = 0;

    foreach ($rows as $row) {
      if (!is_array($row)) {
        continue;
      }
      $date = (string)($row['work_date'] ?? '');
      $firstIn = trim((string)($row['first_duty_in'] ?? ''));
      $firstOut = trim((string)($row['first_duty_out'] ?? ''));
      $secondIn = trim((string)($row['second_duty_in'] ?? ''));
      $secondOut = trim((string)($row['second_duty_out'] ?? ''));
      $pairs = $firstIn !== '' && $firstOut === '' && $secondIn === '' && $secondOut !== ''
        ? [[$firstIn, $secondOut]]
        : [[$firstIn, $firstOut], [$secondIn, $secondOut]];
      $rowMinutes = 0;
      $segmentCount = 0;

      foreach ($pairs as [$startValue, $endValue]) {
        if ($startValue === '' || $endValue === '') {
          continue;
        }
        $start = strtotime($date . ' ' . $startValue);
        $end = strtotime($date . ' ' . $endValue);
        if ($start === false || $end === false) {
          continue;
        }
        if ($end <= $start) {
          $end += 86400;
        }
        $rowMinutes += max(0, (int)round(($end - $start) / 60));
        $segmentCount++;
      }

      if ($autoDeductUnpaidBreak && $segmentCount === 1 && $rowMinutes > 360) {
        $rowMinutes = max(0, $rowMinutes - 60);
      }
      $minutes += $rowMinutes;
    }

    return $minutes;
  }

  private static function scheduledDaysForEmployee(int $employeeId, string $from, string $to, ?int $buildingId): int {
    if ($employeeId <= 0 || $from === '' || $to === '') {
      return 0;
    }

    $sql = "
      SELECT COUNT(DISTINCT work_date)
      FROM employee_schedules
      WHERE employee_id = ?
        AND work_date BETWEEN ? AND ?
    ";
    $params = [$employeeId, $from, $to];

    if ($buildingId !== null && $buildingId > 0) {
      $sql .= " AND building_id = ?";
      $params[] = $buildingId;
    }

    $st = DB::pdo()->prepare($sql);
    $st->execute($params);
    return max(0, (int)$st->fetchColumn());
  }

  private static function inclusivePeriodDays(string $from, string $to): int {
    try {
      $start = new \DateTimeImmutable($from);
      $end = new \DateTimeImmutable($to);
    } catch (\Throwable $e) {
      return 0;
    }

    if ($end < $start) {
      return 0;
    }

    return (int)$start->diff($end)->days + 1;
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

  private static function splitNightDiffMinutes(array $timesheet, int $nightDiffMinutes, int $baseMinutes, int $otMinutes): array {
    $nightDiffMinutes = max(0, $nightDiffMinutes);
    $baseMinutes = max(0, $baseMinutes);
    $otMinutes = max(0, $otMinutes);

    if ($nightDiffMinutes <= 0) {
      return [0, 0];
    }

    $regularNight = max(0, (int)($timesheet['minutes_regular_nd'] ?? 0));
    $otNight = max(0, (int)($timesheet['minutes_ot_nd'] ?? 0));

    if (($regularNight + $otNight) <= 0) {
      $otNight = min($nightDiffMinutes, $otMinutes);
      $regularNight = max(0, $nightDiffMinutes - $otNight);
    }

    $regularNight = min($regularNight, $baseMinutes, $nightDiffMinutes);
    $remaining = max(0, $nightDiffMinutes - $regularNight);
    $otNight = min($otNight, $otMinutes, $remaining);

    return [$regularNight, $otNight];
  }

  private static function nightDiffPremiumRate(array $rates): float {
    $rate = max(0.0, (float)($rates['ot_night_diff'] ?? 0));

    if ($rate >= 1.0) {
      return max(0.0, $rate - 1.0);
    }

    return $rate;
  }

  private static function capDutyMinutes(int $workedMinutes, int $otMinutes): array {
    $workedMinutes = max(0, $workedMinutes);
    $otMinutes = min(max(0, $otMinutes), $workedMinutes);
    $maxDutyMinutes = self::maxDutyMinutes();

    if ($maxDutyMinutes <= 0 || $workedMinutes <= $maxDutyMinutes) {
      return [$workedMinutes, $otMinutes];
    }

    $baseMinutes = max(0, $workedMinutes - $otMinutes);
    $baseMinutes = min($baseMinutes, $maxDutyMinutes);
    $otMinutes = min($otMinutes, max(0, $maxDutyMinutes - $baseMinutes));

    return [$baseMinutes + $otMinutes, $otMinutes];
  }

  private static function maxDutyMinutes(): int {
    $hours = (float)Config::get('payroll.period.max_duty_hours', 16);
    return $hours > 0 ? (int)round($hours * 60) : 0;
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

  private static function normalizeTaxRate($value): float {
    $rate = max(0.0, (float)$value);

    if ($rate > 1) {
      $rate /= 100.0;
    }

    return $rate;
  }
}
