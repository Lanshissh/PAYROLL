<?php
namespace App\Services;

use App\Core\Config;

final class AttendancePunchSlotService
{
    /**
     * Match raw biometric punches to their approved duty slots.
     * Extra punches within a duty window are collapsed to its first In and
     * final Out. A lone punch is assigned to the nearest duty boundary.
     */
    public static function match(string $workDate, array $schedule, array $punchValues): array
    {
        $result = self::emptyResult();
        $workDate = trim($workDate);
        if ($workDate === '') {
            return $result;
        }

        $segments = self::segments($workDate, $schedule);
        if ($segments === []) {
            return $result;
        }

        $punches = [];
        foreach ($punchValues as $punchValue) {
            $timestamp = strtotime(trim((string)$punchValue));
            if ($timestamp !== false) {
                $punches[$timestamp] = $timestamp;
            }
        }
        if ($punches === []) {
            return $result;
        }

        $punches = array_values($punches);
        sort($punches);

        $attendanceConfig = Config::get('payroll.attendance', []);
        $beforeSeconds = max(0, (int)($attendanceConfig['in_window_before_minutes'] ?? 240)) * 60;
        $afterSeconds = max(0, (int)($attendanceConfig['out_window_after_minutes'] ?? 240)) * 60;

        foreach ($segments as $index => $segment) {
            $slot = (string)$segment['slot'];
            $windowStart = (int)$segment['start'] - $beforeSeconds;
            $windowEnd = (int)$segment['end'] + $afterSeconds;
            $previousEnd = $index > 0 ? (int)$segments[$index - 1]['end'] : 0;
            $nextStart = isset($segments[$index + 1]) ? (int)$segments[$index + 1]['start'] : 0;

            if ($previousEnd > 0) {
                $windowStart = max($windowStart, intdiv($previousEnd + (int)$segment['start'], 2) + 1);
            }
            if ($nextStart > 0) {
                $windowEnd = min($windowEnd, intdiv((int)$segment['end'] + $nextStart, 2));
            }

            $segmentPunches = array_values(array_filter(
                $punches,
                static fn(int $timestamp): bool => $timestamp >= $windowStart && $timestamp <= $windowEnd
            ));
            if ($segmentPunches === []) {
                continue;
            }

            $firstPunch = min($segmentPunches);
            $lastPunch = max($segmentPunches);
            if ($firstPunch === $lastPunch) {
                $distanceFromStart = abs($firstPunch - (int)$segment['start']);
                $distanceFromEnd = abs($firstPunch - (int)$segment['end']);
                $boundary = $distanceFromStart <= $distanceFromEnd ? 'in' : 'out';
                $result[$slot . '_' . $boundary] = $firstPunch;
                continue;
            }

            $result[$slot . '_in'] = $firstPunch;
            $result[$slot . '_out'] = $lastPunch;
            $creditedStart = max($firstPunch, (int)$segment['start']);
            $creditedEnd = min($lastPunch, (int)$segment['end']);
            if ($creditedEnd > $creditedStart) {
                $result[$slot . '_credited_minutes'] = (int)(($creditedEnd - $creditedStart) / 60);
            }
        }

        return $result;
    }

    private static function emptyResult(): array
    {
        $result = [];
        foreach (['first', 'second', 'third'] as $slot) {
            $result[$slot . '_in'] = null;
            $result[$slot . '_out'] = null;
            $result[$slot . '_credited_minutes'] = 0;
        }
        return $result;
    }

    private static function segments(string $workDate, array $schedule): array
    {
        $firstIn = trim((string)($schedule['first_duty_in'] ?? ''));
        $firstOut = trim((string)($schedule['first_duty_out'] ?? ''));
        $secondIn = trim((string)($schedule['second_duty_in'] ?? ''));
        $secondOut = trim((string)($schedule['second_duty_out'] ?? ''));
        $segments = [];

        if ($firstIn !== '' && $firstOut === '' && $secondIn === '' && $secondOut !== '') {
            $segment = self::segment($workDate, $firstIn, $secondOut, 'first');
            if ($segment !== null) {
                $segments[] = $segment;
            }
        } else {
            foreach ([[$firstIn, $firstOut, 'first'], [$secondIn, $secondOut, 'second']] as [$start, $end, $slot]) {
                $segment = self::segment($workDate, $start, $end, $slot);
                if ($segment !== null) {
                    $segments[] = $segment;
                }
            }
        }

        $overtime = self::segment(
            $workDate,
            $schedule['overtime_in'] ?? null,
            $schedule['overtime_out'] ?? null,
            'third'
        );
        if ($overtime !== null) {
            $scheduleDayEnd = strtotime($workDate . ' 23:59:59');
            foreach ($segments as $regularSegment) {
                if (
                    $scheduleDayEnd !== false
                    && (int)$regularSegment['end'] > $scheduleDayEnd
                    && (int)$overtime['start'] < (int)$regularSegment['start']
                ) {
                    $overtime['start'] += 86400;
                    $overtime['end'] += 86400;
                    break;
                }
            }

            $isContained = false;
            foreach ($segments as $regularSegment) {
                if (
                    (int)$overtime['start'] >= (int)$regularSegment['start']
                    && (int)$overtime['end'] <= (int)$regularSegment['end']
                ) {
                    $isContained = true;
                    break;
                }
            }
            if (!$isContained) {
                $segments[] = $overtime;
            }
        }

        usort($segments, static fn(array $left, array $right): int => (int)$left['start'] <=> (int)$right['start']);
        return $segments;
    }

    private static function segment(string $workDate, $startValue, $endValue, string $slot): ?array
    {
        $startValue = trim((string)$startValue);
        $endValue = trim((string)$endValue);
        if ($startValue === '' || $endValue === '') {
            return null;
        }

        $start = strtotime($workDate . ' ' . $startValue);
        $end = strtotime($workDate . ' ' . $endValue);
        if ($start === false || $end === false) {
            return null;
        }
        if ($end <= $start) {
            $end = strtotime('+1 day', $end);
        }
        if ($end === false || $end <= $start) {
            return null;
        }

        return ['slot' => $slot, 'start' => $start, 'end' => $end];
    }
}
