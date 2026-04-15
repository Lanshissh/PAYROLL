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
     * Strategy:
     * - Prefer daily schedule blocks from employee_schedules when available
     * - Fall back to employee shift_start / shift_end when no daily schedule exists
     * - Pair biometric logs into actual presence intervals
     * - Compute worked, late, UT, OT, and ND from interval overlap with the scheduled blocks
     * - Support split duties and cross-midnight schedules
     */
    public static function generateForAgency(int $agencyId, string $from, string $to): array
    {
        $pdo = DB::pdo();
        $scheduleMap = self::loadScheduleMap($agencyId, $from, $to);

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
                $schedule = $scheduleMap[self::scheduleMapKey((int)($e['id'] ?? 0), $date)] ?? null;
                $regularSegments = self::buildRegularSegments($date, $schedule, $shiftStart, $shiftEnd);
                $overtimeSegments = self::buildOvertimeSegments($date, $schedule);
                $isExplicitDayOff = $schedule !== null && empty($regularSegments);
                $isRestDay = $isExplicitDayOff
                    ? 1
                    : (in_array((int)date('w', strtotime($date)), $restDays, true) ? 1 : 0);

                $attendanceCfg = Config::get('payroll.attendance', []);
                $inWindowBeforeMinutes = (int)($attendanceCfg['in_window_before_minutes'] ?? 240);
                $outWindowAfterMinutes = (int)($attendanceCfg['out_window_after_minutes'] ?? 240);

                [$overallWindowStart, $overallWindowEnd] = self::buildLogWindow(
                    $date,
                    $regularSegments,
                    $overtimeSegments,
                    $inWindowBeforeMinutes,
                    $outWindowAfterMinutes
                );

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
                $timeIn = $logTimes[0] ?? null;
                $timeOut = !empty($logTimes) ? $logTimes[count($logTimes) - 1] : null;

                if ($timeIn === null || $timeOut === null) {
                    continue;
                }

                if (strtotime($timeOut) < strtotime($timeIn)) {
                    $timeOut = $timeIn;
                }

                $presenceIntervals = self::buildPresenceIntervals($logTimes);
                if (empty($presenceIntervals)) {
                    continue;
                }

                if (!empty($regularSegments)) {
                    [$regularWorkedMinutes, $minutesLate, $minutesUT] = self::computeRegularMetrics(
                        $presenceIntervals,
                        $regularSegments
                    );
                    $minutesOT = self::computeOvertimeMinutes(
                        $presenceIntervals,
                        $regularSegments,
                        $overtimeSegments
                    );
                    $workedMinutes = $regularWorkedMinutes + $minutesOT;
                } else {
                    $workedMinutes = self::sumIntervalMinutes($presenceIntervals);
                    $minutesLate = 0;
                    $minutesUT = 0;
                    $minutesOT = !empty($overtimeSegments)
                        ? self::sumOverlapMinutes($presenceIntervals, $overtimeSegments)
                        : 0;
                }

                $grace = (int)Config::get('payroll.rounding.late_grace_minutes', 0);
                if ($grace > 0 && $minutesLate <= $grace) {
                    $minutesLate = 0;
                }

                $otMin = (int)Config::get('payroll.rounding.ot_minimum_minutes', 0);
                if ($otMin > 0 && $minutesOT < $otMin) {
                    $minutesOT = 0;
                }

                $minutesND = self::calcNightDiffMinutesForIntervals($presenceIntervals);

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

    private static function loadScheduleMap(int $agencyId, string $from, string $to): array
    {
        $pdo = DB::pdo();
        $st = $pdo->prepare("
            SELECT *
            FROM employee_schedules
            WHERE agency_id = ?
              AND work_date BETWEEN ? AND ?
        ");
        $st->execute([$agencyId, $from, $to]);

        $map = [];
        foreach ($st->fetchAll() as $row) {
            $employeeId = (int)($row['employee_id'] ?? 0);
            $workDate = (string)($row['work_date'] ?? '');
            if ($employeeId <= 0 || $workDate === '') {
                continue;
            }
            $map[self::scheduleMapKey($employeeId, $workDate)] = $row;
        }

        return $map;
    }

    private static function scheduleMapKey(int $employeeId, string $workDate): string
    {
        return $employeeId . '|' . $workDate;
    }

    private static function buildRegularSegments(string $date, ?array $schedule, string $shiftStart, string $shiftEnd): array
    {
        $segments = [];

        if ($schedule !== null) {
            $firstDuty = self::buildSegment(
                $date,
                (string)($schedule['first_duty_in'] ?? ''),
                (string)($schedule['first_duty_out'] ?? '')
            );
            if ($firstDuty !== null) {
                $segments[] = $firstDuty;
            }

            $secondDuty = self::buildSegment(
                $date,
                (string)($schedule['second_duty_in'] ?? ''),
                (string)($schedule['second_duty_out'] ?? '')
            );
            if ($secondDuty !== null) {
                $segments[] = $secondDuty;
            }
        }

        if (!empty($segments)) {
            usort($segments, static fn(array $a, array $b): int => $a['start'] <=> $b['start']);
            return $segments;
        }

        if ($schedule === null) {
            $fallback = self::buildSegment($date, $shiftStart, $shiftEnd);
            return $fallback !== null ? [$fallback] : [];
        }

        return [];
    }

    private static function buildOvertimeSegments(string $date, ?array $schedule): array
    {
        if ($schedule === null) {
            return [];
        }

        $segment = self::buildSegment(
            $date,
            (string)($schedule['overtime_in'] ?? ''),
            (string)($schedule['overtime_out'] ?? '')
        );

        return $segment !== null ? [$segment] : [];
    }

    private static function buildSegment(string $date, string $startTime, string $endTime): ?array
    {
        $startTime = trim($startTime);
        $endTime = trim($endTime);
        if ($startTime === '' || $endTime === '') {
            return null;
        }

        $startNormalized = self::normalizeShiftTime($startTime, '');
        $endNormalized = self::normalizeShiftTime($endTime, '');
        if ($startNormalized === '' || $endNormalized === '') {
            return null;
        }

        $startTs = strtotime($date . ' ' . $startNormalized . ':00');
        $endTs = strtotime($date . ' ' . $endNormalized . ':00');
        if ($startTs === false || $endTs === false) {
            return null;
        }

        if ($endTs <= $startTs) {
            $endTs = strtotime('+1 day', $endTs);
        }

        if ($endTs === false || $endTs <= $startTs) {
            return null;
        }

        return [
            'start' => $startTs,
            'end' => $endTs,
        ];
    }

    private static function buildLogWindow(
        string $date,
        array $regularSegments,
        array $overtimeSegments,
        int $beforeMinutes,
        int $afterMinutes
    ): array {
        $segments = array_merge($regularSegments, $overtimeSegments);
        if (empty($segments)) {
            $start = new \DateTimeImmutable($date . ' 00:00:00');
            $end = new \DateTimeImmutable($date . ' 23:59:59');
            return [$start, $end];
        }

        $startTs = min(array_column($segments, 'start'));
        $endTs = max(array_column($segments, 'end'));

        $windowStart = (new \DateTimeImmutable('@' . $startTs))
            ->setTimezone(new \DateTimeZone(date_default_timezone_get()))
            ->modify('-' . max(0, $beforeMinutes) . ' minutes');
        $windowEnd = (new \DateTimeImmutable('@' . $endTs))
            ->setTimezone(new \DateTimeZone(date_default_timezone_get()))
            ->modify('+' . max(0, $afterMinutes) . ' minutes');

        return [$windowStart, $windowEnd];
    }

    private static function buildPresenceIntervals(array $logTimes): array
    {
        $intervals = [];
        $count = count($logTimes);

        for ($i = 0; $i < $count; $i += 2) {
            $startTs = strtotime((string)$logTimes[$i]);
            if ($startTs === false) {
                continue;
            }

            $endSource = $logTimes[$i + 1] ?? $logTimes[$i];
            $endTs = strtotime((string)$endSource);
            if ($endTs === false || $endTs < $startTs) {
                $endTs = $startTs;
            }

            $intervals[] = [
                'start' => $startTs,
                'end' => $endTs,
            ];
        }

        return $intervals;
    }

    private static function computeRegularMetrics(array $presenceIntervals, array $regularSegments): array
    {
        $workedMinutes = self::sumOverlapMinutes($presenceIntervals, $regularSegments);
        $minutesLate = 0;
        $minutesUT = 0;

        foreach ($regularSegments as $segment) {
            $overlaps = self::intervalOverlapsForSegment($presenceIntervals, $segment);
            $segmentMinutes = max(0, (int)round(($segment['end'] - $segment['start']) / 60));

            if (empty($overlaps)) {
                $minutesUT += $segmentMinutes;
                continue;
            }

            $segmentFirst = min(array_column($overlaps, 'start'));
            $segmentLast = max(array_column($overlaps, 'end'));

            if ($segmentFirst > $segment['start']) {
                $minutesLate += (int)round(($segmentFirst - $segment['start']) / 60);
            }

            if ($segmentLast < $segment['end']) {
                $minutesUT += (int)round(($segment['end'] - $segmentLast) / 60);
            }
        }

        return [$workedMinutes, $minutesLate, $minutesUT];
    }

    private static function computeOvertimeMinutes(
        array $presenceIntervals,
        array $regularSegments,
        array $overtimeSegments
    ): int {
        if (!empty($overtimeSegments)) {
            return self::sumOverlapMinutes($presenceIntervals, $overtimeSegments);
        }

        if (empty($regularSegments)) {
            return 0;
        }

        $lastRegularEnd = max(array_column($regularSegments, 'end'));
        $minutes = 0;

        foreach ($presenceIntervals as $interval) {
            $start = max((int)$interval['start'], $lastRegularEnd);
            $end = (int)$interval['end'];
            if ($end > $start) {
                $minutes += (int)round(($end - $start) / 60);
            }
        }

        return $minutes;
    }

    private static function sumIntervalMinutes(array $presenceIntervals): int
    {
        $minutes = 0;

        foreach ($presenceIntervals as $interval) {
            $start = (int)($interval['start'] ?? 0);
            $end = (int)($interval['end'] ?? 0);
            if ($end > $start) {
                $minutes += (int)round(($end - $start) / 60);
            }
        }

        return $minutes;
    }

    private static function sumOverlapMinutes(array $presenceIntervals, array $segments): int
    {
        $minutes = 0;

        foreach ($segments as $segment) {
            foreach ($presenceIntervals as $interval) {
                $overlapStart = max((int)$interval['start'], (int)$segment['start']);
                $overlapEnd = min((int)$interval['end'], (int)$segment['end']);
                if ($overlapEnd > $overlapStart) {
                    $minutes += (int)round(($overlapEnd - $overlapStart) / 60);
                }
            }
        }

        return $minutes;
    }

    private static function intervalOverlapsForSegment(array $presenceIntervals, array $segment): array
    {
        $overlaps = [];

        foreach ($presenceIntervals as $interval) {
            $overlapStart = max((int)$interval['start'], (int)$segment['start']);
            $overlapEnd = min((int)$interval['end'], (int)$segment['end']);
            if ($overlapEnd > $overlapStart) {
                $overlaps[] = [
                    'start' => $overlapStart,
                    'end' => $overlapEnd,
                ];
            }
        }

        return $overlaps;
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

    private static function calcNightDiffMinutesForIntervals(array $presenceIntervals): int
    {
        $minutes = 0;
        foreach ($presenceIntervals as $interval) {
            $start = (int)($interval['start'] ?? 0);
            $end = (int)($interval['end'] ?? 0);
            if ($end <= $start) {
                continue;
            }
            $minutes += self::calcNightDiffMinutesForRange($start, $end);
        }

        return $minutes;
    }

    private static function calcNightDiffMinutesForRange(int $inTs, int $outTs): int
    {
        $rate = Config::get('payroll.night_diff', []);
        $startStr = $rate['start'] ?? '22:00';
        $endStr = $rate['end'] ?? '06:00';

        if ($outTs <= $inTs) {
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
