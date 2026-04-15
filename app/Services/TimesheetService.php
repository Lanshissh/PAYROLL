<?php
namespace App\Services;

use App\Core\Config;
use App\Core\DB;
use App\Models\Holiday;
use App\Models\Timesheet;

final class TimesheetService
{
    /**
     * Generate (or regenerate) timesheets for an agency over a date range.
     *
     * Improved strategy:
     * - Use employee shift_start / shift_end as the basis for attendance windows
     * - Normalize 12-hour and 24-hour shift formats safely
     * - Pick TIME IN from logs near scheduled start
     * - Pick TIME OUT from logs near scheduled end
     * - Avoid using random earliest/latest scans from the whole day
     * - Support cross-midnight shifts
     */
    public static function generateForAgency(int $agencyId, string $from, string $to): array
    {
        $pdo = DB::pdo();

        $empSt = $pdo->prepare("
            SELECT *
            FROM employees
            WHERE agency_id = ?
              AND status = 'active'
        ");
        $empSt->execute([$agencyId]);
        $employees = $empSt->fetchAll();

        $start = new \DateTimeImmutable($from);
        $end = new \DateTimeImmutable($to);

        $days = (int) $end->diff($start)->format('%a');
        $generated = 0;

        for ($i = 0; $i <= $days; $i++) {
            $date = $start->modify("+{$i} days")->format('Y-m-d');

            foreach ($employees as $e) {
                $shiftStartRaw = (string)($e['shift_start'] ?? '08:00');
                $shiftEndRaw = (string)($e['shift_end'] ?? '17:00');

                $shiftStart = self::normalizeShiftTime($shiftStartRaw, '08:00');
                $shiftEnd = self::normalizeShiftTime($shiftEndRaw, '17:00');

                $restDays = self::parseRestDays((string)($e['rest_days'] ?? '0'));
                $isRestDay = in_array((int)date('w', strtotime($date)), $restDays, true) ? 1 : 0;

                $crossesMidnight = self::crossesMidnight($shiftStart, $shiftEnd);

                $schedStartDt = new \DateTimeImmutable($date . ' ' . $shiftStart . ':00');
                $schedEndDt = new \DateTimeImmutable($date . ' ' . $shiftEnd . ':00');
                if ($crossesMidnight) {
                    $schedEndDt = $schedEndDt->modify('+1 day');
                }

                $attendanceCfg = Config::get('payroll.attendance', []);
                $inWindowBeforeMinutes = (int)($attendanceCfg['in_window_before_minutes'] ?? 240);
                $inWindowAfterMinutes = (int)($attendanceCfg['in_window_after_minutes'] ?? 360);
                $outWindowBeforeMinutes = (int)($attendanceCfg['out_window_before_minutes'] ?? 360);
                $outWindowAfterMinutes = (int)($attendanceCfg['out_window_after_minutes'] ?? 240);

                $overallWindowStart = $schedStartDt->modify('-' . max(0, $inWindowBeforeMinutes) . ' minutes');
                $overallWindowEnd = $schedEndDt->modify('+' . max(0, $outWindowAfterMinutes) . ' minutes');

                $logSt = $pdo->prepare("
                    SELECT log_time
                    FROM attendance_logs
                    WHERE (
                        employee_id = ?
                        OR (
                            employee_id IS NULL
                            AND biometrics_uid = ?
                        )
                    )
                      AND log_time BETWEEN ? AND ?
                    ORDER BY log_time ASC
                ");
                $logSt->execute([
                    (int)$e['id'],
                    $e['biometrics_uid'],
                    $overallWindowStart->format('Y-m-d H:i:s'),
                    $overallWindowEnd->format('Y-m-d H:i:s'),
                ]);
                $logs = $logSt->fetchAll();

                if (!$logs) {
                    continue;
                }

                $logTimes = array_map(
                    static fn(array $row): string => (string)$row['log_time'],
                    $logs
                );

                $timeIn = self::pickTimeIn(
                    $logTimes,
                    $schedStartDt,
                    $inWindowBeforeMinutes,
                    $inWindowAfterMinutes
                );

                $timeOut = self::pickTimeOut(
                    $logTimes,
                    $schedEndDt,
                    $outWindowBeforeMinutes,
                    $outWindowAfterMinutes
                );

                if ($timeIn === null && !empty($logTimes)) {
                    $timeIn = $logTimes[0];
                }

                if ($timeOut === null && !empty($logTimes)) {
                    $timeOut = $logTimes[count($logTimes) - 1];
                }

                if ($timeIn === null || $timeOut === null) {
                    continue;
                }

                if (strtotime($timeOut) < strtotime($timeIn)) {
                    $timeOut = $timeIn;
                }

                $workedMinutes = max(
                    0,
                    (int)round((strtotime($timeOut) - strtotime($timeIn)) / 60)
                );

                $schedStart = $schedStartDt->format('Y-m-d H:i:s');
                $schedEnd = $schedEndDt->format('Y-m-d H:i:s');

                $minutesLate = max(
                    0,
                    (int)round((strtotime($timeIn) - strtotime($schedStart)) / 60)
                );

                $minutesUT = max(
                    0,
                    (int)round((strtotime($schedEnd) - strtotime($timeOut)) / 60)
                );

                $minutesOT = max(
                    0,
                    (int)round((strtotime($timeOut) - strtotime($schedEnd)) / 60)
                );

                $grace = (int)Config::get('payroll.rounding.late_grace_minutes', 0);
                if ($grace > 0 && $minutesLate <= $grace) {
                    $minutesLate = 0;
                }

                $otMin = (int)Config::get('payroll.rounding.ot_minimum_minutes', 0);
                if ($otMin > 0 && $minutesOT < $otMin) {
                    $minutesOT = 0;
                }

                $minutesND = self::calcNightDiffMinutes($timeIn, $timeOut);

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

        return [
            'employees' => count($employees),
            'generated' => $generated,
        ];
    }

    private static function normalizeShiftTime(string $value, string $fallback): string
    {
        $value = trim($value);
        if ($value === '') {
            return $fallback;
        }

        $formats = [
            'H:i',
            'H:i:s',
            'h:i A',
            'h:iA',
            'g:i A',
            'g:iA',
            'h:i a',
            'g:i a',
        ];

        foreach ($formats as $format) {
            $dt = \DateTimeImmutable::createFromFormat($format, $value);
            if ($dt instanceof \DateTimeImmutable) {
                return $dt->format('H:i');
            }
        }

        $ts = strtotime($value);
        if ($ts !== false) {
            return date('H:i', $ts);
        }

        return $fallback;
    }

    private static function crossesMidnight(string $start, string $end): bool
    {
        return strtotime("1970-01-01 {$end}") <= strtotime("1970-01-01 {$start}");
    }

    /**
     * Rest days as weekday numbers matching PHP date('w'): 0=Sunday … 6=Saturday.
     * Comma-separated in DB; empty/invalid falls back to [0] (Sunday) per timesheet logic.
     */
    public static function parseRestDays(string $csv): array
    {
        $out = [];
        foreach (explode(',', $csv) as $p) {
            $p = trim($p);
            if ($p === '') {
                continue;
            }

            $n = (int)$p;
            if ($n >= 0 && $n <= 6) {
                $out[] = $n;
            }
        }

        return $out ?: [0];
    }

    private static function pickTimeIn(
        array $logTimes,
        \DateTimeImmutable $schedStartDt,
        int $beforeMinutes,
        int $afterMinutes
    ): ?string {
        $windowStart = $schedStartDt->modify('-' . max(0, $beforeMinutes) . ' minutes')->getTimestamp();
        $windowEnd = $schedStartDt->modify('+' . max(0, $afterMinutes) . ' minutes')->getTimestamp();

        $candidates = [];
        foreach ($logTimes as $logTime) {
            $ts = strtotime($logTime);
            if ($ts === false) {
                continue;
            }
            if ($ts >= $windowStart && $ts <= $windowEnd) {
                $candidates[] = $logTime;
            }
        }

        if (!empty($candidates)) {
            sort($candidates);
            return $candidates[0];
        }

        return null;
    }

    private static function pickTimeOut(
        array $logTimes,
        \DateTimeImmutable $schedEndDt,
        int $beforeMinutes,
        int $afterMinutes
    ): ?string {
        $windowStart = $schedEndDt->modify('-' . max(0, $beforeMinutes) . ' minutes')->getTimestamp();
        $windowEnd = $schedEndDt->modify('+' . max(0, $afterMinutes) . ' minutes')->getTimestamp();

        $candidates = [];
        foreach ($logTimes as $logTime) {
            $ts = strtotime($logTime);
            if ($ts === false) {
                continue;
            }
            if ($ts >= $windowStart && $ts <= $windowEnd) {
                $candidates[] = $logTime;
            }
        }

        if (!empty($candidates)) {
            sort($candidates);
            return $candidates[count($candidates) - 1];
        }

        return null;
    }

    private static function calcNightDiffMinutes(string $in, string $out): int
    {
        $rate = Config::get('payroll.night_diff', []);
        $startStr = $rate['start'] ?? '22:00';
        $endStr = $rate['end'] ?? '06:00';

        $inTs = strtotime($in);
        $outTs = strtotime($out);

        if ($inTs === false || $outTs === false || $outTs <= $inTs) {
            return 0;
        }

        $minutes = 0;
        $step = 300;

        for ($t = $inTs; $t < $outTs; $t += $step) {
            $t2 = min($outTs, $t + $step);

            $d = date('Y-m-d', $t);
            $ndStart = strtotime($d . ' ' . $startStr . ':00');
            $ndEnd = strtotime($d . ' ' . $endStr . ':00');

            if ($ndEnd <= $ndStart) {
                $ndEnd = strtotime('+1 day', $ndEnd);
            }

            $overlap = max(0, min($t2, $ndEnd) - max($t, $ndStart));
            $minutes += (int)floor($overlap / 60);
        }

        return $minutes;
    }
}
