<?php
namespace App\Services;

use App\Core\Config;
use App\Core\DB;
use App\Models\Holiday;
use App\Models\Timesheet;

final class AttendanceCorrectionService {

  /**
   * Apply corrected IN/OUT to a timesheet and recompute minutes.
   * Returns array with computed fields.
   */
  public static function apply(int $timesheetId, int $employeeId, string $workDate, ?string $newTimeIn, ?string $newTimeOut): array {
    $pdo = DB::pdo();

    // load employee shift rules
    $st = $pdo->prepare("SELECT id, shift_start, shift_end, rest_days FROM employees WHERE id=?");
    $st->execute([$employeeId]);
    $emp = $st->fetch();
    if (!$emp) throw new \RuntimeException('Employee not found.');

    // load current timesheet (for original values)
    $tsSt = $pdo->prepare("SELECT * FROM timesheets WHERE id=?");
    $tsSt->execute([$timesheetId]);
    $ts = $tsSt->fetch();
    if (!$ts) throw new \RuntimeException('Timesheet not found.');

    $timeIn  = $newTimeIn  !== null && $newTimeIn !== '' ? self::normalizeDatetime($newTimeIn) : $ts['time_in'];
    $timeOut = $newTimeOut !== null && $newTimeOut !== '' ? self::normalizeDatetime($newTimeOut) : $ts['time_out'];

    if (!$timeIn || !$timeOut) {
      // still incomplete; set times but keep computed zeros
      $computed = [
        'time_in' => $timeIn,
        'time_out' => $timeOut,
        'minutes_worked' => 0,
        'minutes_late' => 0,
        'minutes_ut' => 0,
        'minutes_ot' => 0,
        'minutes_nd' => 0,
      ];
      Timesheet::updateComputed($timesheetId, $computed);
      return $computed;
    }

    $shiftStart = $emp['shift_start'] ?? '08:00';
    $shiftEnd   = $emp['shift_end'] ?? '17:00';

    $schedStart = $workDate . ' ' . $shiftStart . ':00';
    $schedEndDt = new \DateTimeImmutable($workDate . ' ' . $shiftEnd . ':00');
    if (self::crossesMidnight($shiftStart, $shiftEnd)) {
      $schedEndDt = $schedEndDt->modify('+1 day');
    }
    $schedEnd = $schedEndDt->format('Y-m-d H:i:s');

    $workedMinutes = max(0, (int)round((strtotime($timeOut) - strtotime($timeIn)) / 60));
    $minutesLate = max(0, (int)round((strtotime($timeIn) - strtotime($schedStart)) / 60));
    $minutesUT   = max(0, (int)round((strtotime($schedEnd) - strtotime($timeOut)) / 60));
    $minutesOT   = max(0, (int)round((strtotime($timeOut) - strtotime($schedEnd)) / 60));

    // rounding policy (same as TimesheetService)
    $grace = (int)Config::get('payroll.rounding.late_grace_minutes', 0);
    if ($grace > 0 && $minutesLate <= $grace) $minutesLate = 0;

    $otMin = (int)Config::get('payroll.rounding.ot_minimum_minutes', 0);
    if ($otMin > 0 && $minutesOT < $otMin) $minutesOT = 0;

    $minutesND = self::calcNightDiffMinutes($timeIn, $timeOut);

    $computed = [
      'time_in' => $timeIn,
      'time_out' => $timeOut,
      'minutes_worked' => $workedMinutes,
      'minutes_late' => $minutesLate,
      'minutes_ut' => $minutesUT,
      'minutes_ot' => $minutesOT,
      'minutes_nd' => $minutesND,
    ];

    Timesheet::updateComputed($timesheetId, $computed);

    return $computed;
  }

  private static function normalizeDatetime(string $v): string {
    // Accept 'YYYY-MM-DDTHH:MM' (datetime-local) or 'YYYY-MM-DD HH:MM:SS'
    $v = trim($v);
    if (strpos($v, 'T') !== false) {
      $v = str_replace('T', ' ', $v);
      if (strlen($v) === 16) $v .= ':00';
    }
    if (strlen($v) === 16) $v .= ':00';
    return $v;
  }

  private static function crossesMidnight(string $start, string $end): bool {
    return strtotime("1970-01-01 {$end}") <= strtotime("1970-01-01 {$start}");
  }

  private static function calcNightDiffMinutes(string $in, string $out): int {
    $rate = Config::get('payroll.night_diff', []);
    $startStr = $rate['start'] ?? '22:00';
    $endStr   = $rate['end'] ?? '06:00';

    $inTs = strtotime($in);
    $outTs = strtotime($out);
    if ($outTs <= $inTs) return 0;

    $minutes = 0;
    $step = 300; // 5 minutes
    for ($t = $inTs; $t < $outTs; $t += $step) {
      $t2 = min($outTs, $t + $step);

      $d = date('Y-m-d', $t);
      $ndStart = strtotime($d . ' ' . $startStr . ':00');
      $ndEnd = strtotime($d . ' ' . $endStr . ':00');
      if ($ndEnd <= $ndStart) $ndEnd = strtotime(date('Y-m-d', strtotime($d . ' +1 day')) . ' ' . $endStr . ':00');

      $overlapStart = max($t, $ndStart);
      $overlapEnd = min($t2, $ndEnd);
      if ($overlapEnd > $overlapStart) {
        $minutes += (int)round(($overlapEnd - $overlapStart)/60);
      }
    }
    return $minutes;
  }
}
