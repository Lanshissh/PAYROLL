<?php
namespace App\Services;

use App\Core\Config;
use App\Core\DB;
use App\Models\Holiday;
use App\Models\Timesheet;

final class TimesheetService {

  /**
   * Generate (or regenerate) timesheets for an agency over a date range.
   * Strategy:
   * - For each employee with biometrics_uid:
   *   - For each day in range, find earliest log as IN, latest log as OUT
   *   - For night shifts, OUT may be after midnight: we also look up to +12h into next day if shift_end < shift_start
   */
  public static function generateForAgency(int $agencyId, string $from, string $to): array {
    $pdo = DB::pdo();
    $empSt = $pdo->prepare("SELECT * FROM employees WHERE agency_id=? AND status='active' AND biometrics_uid IS NOT NULL AND biometrics_uid<>''");
    $empSt->execute([$agencyId]);
    $employees = $empSt->fetchAll();

    $start = new \DateTimeImmutable($from);
    $end = new \DateTimeImmutable($to);

    $days = (int)$end->diff($start)->format('%a');
    $generated = 0;

    for ($i=0; $i <= $days; $i++) {
      $date = $start->modify("+{$i} days")->format('Y-m-d');

      foreach ($employees as $e) {
        $shiftStart = $e['shift_start'] ?? '08:00';
        $shiftEnd   = $e['shift_end'] ?? '17:00';
        $restDays   = self::parseRestDays($e['rest_days'] ?? '0'); // default Sunday

        $isRestDay = in_array((int)date('w', strtotime($date)), $restDays, true) ? 1 : 0;

        $windowStart = $date . " 00:00:00";
        $windowEnd   = $date . " 23:59:59";

        // If shift crosses midnight, extend end window into next day
        if (self::crossesMidnight($shiftStart, $shiftEnd)) {
          $windowEnd = (new \DateTimeImmutable($date . ' 23:59:59'))->modify('+12 hours')->format('Y-m-d H:i:s');
        }

        $logSt = $pdo->prepare("SELECT log_time FROM attendance_logs WHERE biometrics_uid=? AND log_time BETWEEN ? AND ? ORDER BY log_time ASC");
        $logSt->execute([$e['biometrics_uid'], $windowStart, $windowEnd]);
        $logs = $logSt->fetchAll();

        if (!$logs) {
          // No logs -> skip upsert (keeps existing)
          continue;
        }

        $timeIn = $logs[0]['log_time'];
        $timeOut = $logs[count($logs)-1]['log_time'];

        $workedMinutes = max(0, (int)round((strtotime($timeOut) - strtotime($timeIn)) / 60));

        // scheduled start/end datetime
        $schedStart = $date . ' ' . $shiftStart . ':00';
        $schedEndDt = new \DateTimeImmutable($date . ' ' . $shiftEnd . ':00');
        if (self::crossesMidnight($shiftStart, $shiftEnd)) {
          $schedEndDt = $schedEndDt->modify('+1 day');
        }
        $schedEnd = $schedEndDt->format('Y-m-d H:i:s');

        $minutesLate = max(0, (int)round((strtotime($timeIn) - strtotime($schedStart)) / 60));
        $minutesUT   = max(0, (int)round((strtotime($schedEnd) - strtotime($timeOut)) / 60));
        $minutesOT   = max(0, (int)round((strtotime($timeOut) - strtotime($schedEnd)) / 60));

        // Apply rounding policy
        $grace = (int)Config::get('payroll.rounding.late_grace_minutes', 0);
        if ($grace > 0 && $minutesLate <= $grace) $minutesLate = 0;

        $otMin = (int)Config::get('payroll.rounding.ot_minimum_minutes', 0);
        if ($otMin > 0 && $minutesOT < $otMin) $minutesOT = 0;

        // Night differential minutes
        $minutesND = self::calcNightDiffMinutes($timeIn, $timeOut);

        // Holiday
        $holiday = Holiday::findByDate($date);
        $holidayType = $holiday['type'] ?? null;

        Timesheet::upsert([
          'employee_id' => (int)$e['id'],
          'work_date' => $date,
          'time_in' => $timeIn,
          'time_out' => $timeOut,
          'minutes_worked' => $workedMinutes,
          'minutes_late' => $minutesLate,
          'minutes_ut' => $minutesUT,
          'minutes_ot' => $minutesOT,
          'minutes_nd' => $minutesND,
          'is_rest_day' => $isRestDay,
          'holiday_type' => $holidayType,
        ]);
        $generated++;
      }
    }

    return ['employees' => count($employees), 'generated' => $generated];
  }

  private static function crossesMidnight(string $start, string $end): bool {
    return strtotime("1970-01-01 {$end}") <= strtotime("1970-01-01 {$start}");
  }

  private static function parseRestDays(string $csv): array {
    $out = [];
    foreach (explode(',', $csv) as $p) {
      $p = trim($p);
      if ($p === '') continue;
      $n = (int)$p;
      if ($n>=0 && $n<=6) $out[] = $n;
    }
    return $out ?: [0];
  }

  private static function calcNightDiffMinutes(string $in, string $out): int {
    $rate = Config::get('payroll.night_diff', []);
    $startStr = $rate['start'] ?? '22:00';
    $endStr   = $rate['end'] ?? '06:00';

    $inTs = strtotime($in);
    $outTs = strtotime($out);
    if ($outTs <= $inTs) return 0;

    $minutes = 0;

    // iterate minute blocks with overlap windows (efficient enough for payroll cutoffs)
    // We do it in 5-minute chunks to reduce loops.
    $step = 300; // 5 min
    for ($t = $inTs; $t < $outTs; $t += $step) {
      $t2 = min($outTs, $t + $step);

      // Determine ND window for the date of $t (could cross midnight)
      $d = date('Y-m-d', $t);
      $ndStart = strtotime($d . ' ' . $startStr . ':00');
      $ndEnd = strtotime($d . ' ' . $endStr . ':00');
      if ($ndEnd <= $ndStart) $ndEnd = strtotime('+1 day', $ndEnd);

      $overlap = max(0, min($t2, $ndEnd) - max($t, $ndStart));
      $minutes += (int)floor($overlap / 60);
    }

    return $minutes;
  }
}
