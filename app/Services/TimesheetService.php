<?php
namespace App\Services;

use App\Core\Config;
use App\Core\DB;
use App\Models\AttendanceLog;
use App\Models\Holiday;
use App\Models\OvertimeRequest;
use App\Models\PositionApprovalRequest;
use App\Models\Timesheet;

final class TimesheetService
{
    /**
     * Generate (or regenerate) timesheets for an agency over a date range.
     *
     * Rules:
     * - Daily schedules in employee_schedules are the source of truth
     * - No schedule means no payable attendance for that date
     * - Punches from a different building than the scheduled building are blocked from payable attendance
     * - OT is captured as raw OT first, then routed through BU Head approval
     */
    public static function generateForAgency(int $agencyId, string $from, string $to): array
    {
        $pdo = DB::pdo();
        PositionApprovalRequest::ensureTable();
        $scheduleMap = self::loadScheduleMap(
            $agencyId,
            self::dateOffset($from, -1),
            self::dateOffset($to, 1)
        );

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

            foreach ($employees as $employee) {
                $employeeId = (int)($employee['id'] ?? 0);
                $schedule = $scheduleMap[self::scheduleMapKey($employeeId, $date)] ?? null;
                $regularSegments = self::buildRegularSegments($date, $schedule);
                $overtimeSegments = self::buildOvertimeSegments($date, $schedule, $regularSegments);
                $regularSegments = self::subtractOvertimeFromRegularSegments($regularSegments, $overtimeSegments);
                $scheduledBuildingId = !empty($schedule['building_id']) ? (int)$schedule['building_id'] : null;
                $hasApprovedSchedule = !empty($regularSegments) || !empty($overtimeSegments);
                $isRestDay = empty($regularSegments) ? 1 : 0;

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

                $calendarWindowStart = new \DateTimeImmutable($date . ' 00:00:00');
                $calendarWindowEnd = new \DateTimeImmutable($date . ' 23:59:59');
                $scanWindowStart = $overallWindowStart->getTimestamp() < $calendarWindowStart->getTimestamp()
                    ? $overallWindowStart
                    : $calendarWindowStart;
                $scanWindowEnd = $overallWindowEnd->getTimestamp() > $calendarWindowEnd->getTimestamp()
                    ? $overallWindowEnd
                    : $calendarWindowEnd;

                $logSt = $pdo->prepare("
                    SELECT
                        al.id,
                        al.log_time,
                        al.device_id,
                        al.validation_status,
                        COALESCE(al.device_building_id, bd.building_id) AS device_building_id
                    FROM attendance_logs al
                    LEFT JOIN biometrics_devices bd ON bd.id = al.device_id
                    WHERE (
                        al.employee_id = ?
                        OR (
                            al.employee_id IS NULL
                            AND al.biometrics_uid = ?
                        )
                    )
                      AND al.log_time BETWEEN ? AND ?
                    ORDER BY al.log_time ASC
                ");
                $logSt->execute([
                    $employeeId,
                    $employee['biometrics_uid'],
                    $scanWindowStart->format('Y-m-d H:i:s'),
                    $scanWindowEnd->format('Y-m-d H:i:s'),
                ]);
                $scannedLogs = $logSt->fetchAll();
                $logs = self::filterLogsInsideWindow($scannedLogs, $overallWindowStart, $overallWindowEnd);
                $outsideWindowLogs = self::filterSameDateLogsOutsideWindow(
                    $scannedLogs,
                    $date,
                    $overallWindowStart,
                    $overallWindowEnd
                );
                $outsideWindowLogs = self::filterLogsClaimedByOtherSchedules(
                    $outsideWindowLogs,
                    $scheduleMap,
                    $employeeId,
                    $date,
                    $inWindowBeforeMinutes,
                    $outWindowAfterMinutes
                );

                if (!$logs && !$outsideWindowLogs) {
                    continue;
                }

                [$eligibleLogs, $wrongBuildingLogs] = self::partitionLogsByBuilding($logs, $scheduledBuildingId);
                [$outsideEligibleLogs, $outsideWrongBuildingLogs] = self::partitionLogsByBuilding($outsideWindowLogs, $scheduledBuildingId);
                $holidayBuildingId = $scheduledBuildingId ?: self::resolveTimesheetBuildingId(null, $logs ?: $outsideWindowLogs);
                $holiday = Holiday::findByDateForBuilding($date, $holidayBuildingId);
                $holidayType = $holiday['type'] ?? null;

                if (!$hasApprovedSchedule) {
                    $logs = self::filterLogsClaimedByOtherSchedules(
                        $logs,
                        $scheduleMap,
                        $employeeId,
                        $date,
                        $inWindowBeforeMinutes,
                        $outWindowAfterMinutes
                    );
                    $outsideWindowLogs = self::filterLogsClaimedByOtherSchedules(
                        $outsideWindowLogs,
                        $scheduleMap,
                        $employeeId,
                        $date,
                        $inWindowBeforeMinutes,
                        $outWindowAfterMinutes
                    );
                    [$eligibleLogs, $wrongBuildingLogs] = self::partitionLogsByBuilding($logs, $scheduledBuildingId);
                    [$outsideEligibleLogs, $outsideWrongBuildingLogs] = self::partitionLogsByBuilding($outsideWindowLogs, $scheduledBuildingId);

                    if (!$logs && !$outsideWindowLogs) {
                        self::deleteStaleNoScheduleTimesheet($employeeId, $date);
                        continue;
                    }
                }

                if (!empty($wrongBuildingLogs)) {
                    AttendanceLog::markIds(
                        self::collectLogIds($wrongBuildingLogs),
                        'wrong_building',
                        'Punch came from a different building than the approved schedule.',
                        $scheduledBuildingId
                    );
                }

                if ($hasApprovedSchedule && !empty($outsideWindowLogs)) {
                    [$outsideOvertimeLogs, $outsideOtherScheduleLogs] = self::partitionLogsByOvertimeContext(
                        $outsideEligibleLogs,
                        $regularSegments,
                        $overtimeSegments
                    );

                    AttendanceLog::markIds(
                        self::collectLogIds(self::pendingLogs($outsideWrongBuildingLogs)),
                        'wrong_building',
                        'Punch came from a different building than the approved schedule.',
                        $scheduledBuildingId
                    );

                    AttendanceLog::markIds(
                        self::collectLogIds(self::pendingLogs($outsideOvertimeLogs)),
                        'invalid_no_overtime_approved',
                        'No overtime approved.',
                        $scheduledBuildingId
                    );

                    AttendanceLog::markIds(
                        self::collectLogIds(self::pendingLogs($outsideOtherScheduleLogs)),
                        'outside_schedule',
                        'Outside approved schedule.',
                        $scheduledBuildingId
                    );
                }

                if (!$logs) {
                    $observedLogs = !empty($outsideEligibleLogs) ? $outsideEligibleLogs : $outsideWrongBuildingLogs;
                    $observedLogTimes = self::extractLogTimes($observedLogs);
                    if (empty($observedLogTimes)) {
                        continue;
                    }

                    $presenceIntervals = self::buildPresenceIntervals($observedLogTimes);
                    $rawObservedWorked = self::sumIntervalMinutes($presenceIntervals);
                    [$outsideStatus, $outsideReason] = !empty($outsideEligibleLogs)
                        ? self::outsideScheduleValidationForLogs($outsideEligibleLogs, $regularSegments, $overtimeSegments)
                        : ['wrong_building', 'Punch came from a different building than the approved schedule.'];

                    Timesheet::upsert([
                        'employee_id' => $employeeId,
                        'building_id' => self::resolveTimesheetBuildingId($scheduledBuildingId, $observedLogs),
                        'work_date' => $date,
                        'time_in' => $observedLogTimes[0] ?? null,
                        'time_out' => !empty($observedLogTimes) ? $observedLogTimes[count($observedLogTimes) - 1] : null,
                        'minutes_worked' => 0,
                        'raw_minutes_worked' => $rawObservedWorked,
                        'minutes_late' => 0,
                        'minutes_ut' => 0,
                        'minutes_ot' => 0,
                        'raw_minutes_ot' => 0,
                        'minutes_nd' => 0,
                        'is_rest_day' => $isRestDay,
                        'holiday_type' => $holidayType,
                        'validation_status' => $outsideStatus,
                        'validation_reason' => $outsideReason,
                    ]);

                    $generated++;
                    continue;
                }

                if (!$hasApprovedSchedule) {
                    $observedLogs = !empty($eligibleLogs) ? $eligibleLogs : $logs;
                    $observedLogTimes = self::extractLogTimes($observedLogs);
                    if (empty($observedLogTimes)) {
                        continue;
                    }

                    $presenceIntervals = self::buildPresenceIntervals($observedLogTimes);
                    $rawObservedWorked = self::sumIntervalMinutes($presenceIntervals);

                    AttendanceLog::markIds(
                        self::collectLogIds($eligibleLogs),
                        'no_schedule',
                        'No approved duty schedule found for this date.',
                        $scheduledBuildingId
                    );

                    Timesheet::upsert([
                        'employee_id' => $employeeId,
                        'building_id' => self::resolveTimesheetBuildingId($scheduledBuildingId, $observedLogs),
                        'work_date' => $date,
                        'time_in' => $observedLogTimes[0] ?? null,
                        'time_out' => !empty($observedLogTimes) ? $observedLogTimes[count($observedLogTimes) - 1] : null,
                        'minutes_worked' => 0,
                        'raw_minutes_worked' => $rawObservedWorked,
                        'minutes_late' => 0,
                        'minutes_ut' => 0,
                        'minutes_ot' => 0,
                        'raw_minutes_ot' => 0,
                        'minutes_nd' => 0,
                        'is_rest_day' => 1,
                        'holiday_type' => $holidayType,
                        'validation_status' => 'no_schedule',
                        'validation_reason' => 'No approved duty schedule found for this date.',
                    ]);

                    $generated++;
                    continue;
                }

                if (empty($eligibleLogs)) {
                    $observedLogTimes = self::extractLogTimes($wrongBuildingLogs ?: $logs);
                    if (empty($observedLogTimes)) {
                        continue;
                    }

                    $presenceIntervals = self::buildPresenceIntervals($observedLogTimes);
                    $rawObservedWorked = self::sumIntervalMinutes($presenceIntervals);

                    Timesheet::upsert([
                        'employee_id' => $employeeId,
                        'building_id' => self::resolveTimesheetBuildingId($scheduledBuildingId, $logs),
                        'work_date' => $date,
                        'time_in' => $observedLogTimes[0] ?? null,
                        'time_out' => !empty($observedLogTimes) ? $observedLogTimes[count($observedLogTimes) - 1] : null,
                        'minutes_worked' => 0,
                        'raw_minutes_worked' => $rawObservedWorked,
                        'minutes_late' => 0,
                        'minutes_ut' => 0,
                        'minutes_ot' => 0,
                        'raw_minutes_ot' => 0,
                        'minutes_nd' => 0,
                        'is_rest_day' => $isRestDay,
                        'holiday_type' => $holidayType,
                        'validation_status' => 'wrong_building',
                        'validation_reason' => 'Punch came from a different building than the approved schedule.',
                    ]);

                    $generated++;
                    continue;
                }

                $eligibleLogIds = self::collectLogIds($eligibleLogs);
                $logTimes = self::extractLogTimes($eligibleLogs);
                if (empty($logTimes)) {
                    continue;
                }

                $timeIn = $logTimes[0] ?? null;
                $timeOut = !empty($logTimes) ? $logTimes[count($logTimes) - 1] : null;
                $hasOpenRegularShift = self::hasOpenRegularShiftInProgress($logTimes, $regularSegments);
                if ($hasOpenRegularShift) {
                    $timeOut = null;
                }
                if ($timeIn !== null && $timeOut !== null && strtotime($timeOut) < strtotime($timeIn)) {
                    $timeOut = $timeIn;
                }

                $presenceIntervals = self::buildScheduledPresenceIntervals(
                    $logTimes,
                    array_merge($regularSegments, $overtimeSegments),
                    $inWindowBeforeMinutes,
                    $outWindowAfterMinutes
                );
                $rawObservedWorked = self::sumIntervalMinutes($presenceIntervals);
                $rawRegularWorked = 0;
                $minutesLate = 0;
                $minutesUT = 0;
                $breakMinutesDeducted = 0;
                $rawMinutesOT = 0;

                if (!empty($regularSegments)) {
                    [$rawRegularWorked, $minutesLate, $minutesUT] = self::computeRegularMetrics(
                        $presenceIntervals,
                        $regularSegments
                    );
                    if ($hasOpenRegularShift) {
                        $minutesUT = 0;
                    }
                    $rawMinutesOT = self::computeOvertimeMinutes(
                        $presenceIntervals,
                        $regularSegments,
                        $overtimeSegments
                    );
                    $breakMinutesDeducted = self::automaticUnpaidBreakMinutes(
                        $schedule,
                        $regularSegments,
                        $rawRegularWorked
                    );
                    $rawRegularWorked = max(0, $rawRegularWorked - $breakMinutesDeducted);
                } elseif (!empty($overtimeSegments)) {
                    $rawMinutesOT = self::sumOverlapMinutes($presenceIntervals, $overtimeSegments);
                }

                $grace = (int)Config::get('payroll.rounding.late_grace_minutes', 0);
                if ($grace > 0 && $minutesLate <= $grace) {
                    $minutesLate = 0;
                }

                $otMin = (int)Config::get('payroll.rounding.ot_minimum_minutes', 0);
                if ($otMin > 0 && $rawMinutesOT < $otMin) {
                    $rawMinutesOT = 0;
                }

                $rawMinutesWorked = $rawRegularWorked + $rawMinutesOT;
                $workedMinutes = $rawRegularWorked;
                $regularNdIntervals = self::regularNightDiffPresenceIntervals($presenceIntervals, $regularSegments);
                $overtimeNdIntervals = self::overtimeNightDiffPresenceIntervals($presenceIntervals, $regularSegments, $overtimeSegments);
                $rawMinutesRegularND = self::calcNightDiffMinutesForIntervals($regularNdIntervals);
                $rawMinutesOTND = self::calcNightDiffMinutesForIntervals($overtimeNdIntervals);
                $minutesRegularND = $rawMinutesRegularND;
                $minutesOTND = 0;
                $minutesND = $minutesRegularND + $minutesOTND;
                $validationStatus = 'valid';
                $validationReason = null;

                if ($rawRegularWorked <= 0 && $rawMinutesOT <= 0 && $rawObservedWorked > 0) {
                    $workedMinutes = 0;
                    $rawMinutesWorked = $rawObservedWorked;
                    $minutesLate = 0;
                    $minutesUT = 0;
                    $rawMinutesRegularND = 0;
                    $rawMinutesOTND = 0;
                    $minutesRegularND = 0;
                    $minutesOTND = 0;
                    $minutesND = 0;
                    [$validationStatus, $validationReason] = self::outsideScheduleValidationForLogs(
                        $eligibleLogs,
                        $regularSegments,
                        $overtimeSegments
                    );
                }

                if ($validationStatus === 'valid') {
                    [$workedMinutes, $rawMinutesOT] = self::capDutyMinutes($rawRegularWorked, $rawMinutesOT);
                    $rawMinutesWorked = $workedMinutes + $rawMinutesOT;
                    $minutesRegularND = min($rawMinutesRegularND, $workedMinutes);
                    $minutesOTND = 0;
                    $minutesND = min($minutesRegularND + $minutesOTND, $rawMinutesWorked);
                }

                if ($validationStatus === 'valid') {
                    AttendanceLog::markIds($eligibleLogIds, 'valid', null, $scheduledBuildingId);
                } else {
                    AttendanceLog::markIds($eligibleLogIds, $validationStatus, $validationReason, $scheduledBuildingId);
                }

                Timesheet::upsert([
                    'employee_id' => $employeeId,
                    'building_id' => self::resolveTimesheetBuildingId($scheduledBuildingId, $eligibleLogs),
                    'work_date' => $date,
                    'time_in' => $timeIn,
                    'time_out' => $timeOut,
                    'minutes_worked' => $workedMinutes,
                    'raw_minutes_worked' => $rawMinutesWorked,
                    'minutes_late' => $minutesLate,
                    'minutes_ut' => $minutesUT,
                    'break_minutes_deducted' => $breakMinutesDeducted,
                    'minutes_ot' => 0,
                    'raw_minutes_ot' => $rawMinutesOT,
                    'minutes_nd' => $minutesND,
                    'minutes_regular_nd' => $minutesRegularND,
                    'minutes_ot_nd' => $minutesOTND,
                    'raw_minutes_regular_nd' => $rawMinutesRegularND,
                    'raw_minutes_ot_nd' => $rawMinutesOTND,
                    'is_rest_day' => $isRestDay,
                    'holiday_type' => $holidayType,
                    'validation_status' => $validationStatus,
                    'validation_reason' => $validationReason,
                ]);

                $generated++;
            }
        }

        $overtimeSynced = OvertimeRequest::syncAgencyRange($agencyId, $from, $to);

        return [
            'employees' => count($employees),
            'generated' => $generated,
            'overtime_synced' => $overtimeSynced,
        ];
    }

    private static function loadScheduleMap(int $agencyId, string $from, string $to): array
    {
        $pdo = DB::pdo();
        $st = $pdo->prepare("
            SELECT
              es.*,
              COALESCE((
                SELECT p.auto_deduct_unpaid_break
                FROM payroll_positions p
                WHERE p.is_active = 1
                  AND LOWER(TRIM(p.position_name)) = LOWER(TRIM(COALESCE(NULLIF(es.position_name, ''), e.position)))
                  AND (p.agency_id = es.agency_id OR p.agency_id IS NULL)
                ORDER BY CASE WHEN p.agency_id = es.agency_id THEN 0 ELSE 1 END, p.id DESC
                LIMIT 1
              ), 0) AS position_auto_deduct_unpaid_break,
              COALESCE((
                SELECT p.compressed_workweek
                FROM payroll_positions p
                WHERE p.is_active = 1
                  AND LOWER(TRIM(p.position_name)) = LOWER(TRIM(COALESCE(NULLIF(es.position_name, ''), e.position)))
                  AND (p.agency_id = es.agency_id OR p.agency_id IS NULL)
                ORDER BY CASE WHEN p.agency_id = es.agency_id THEN 0 ELSE 1 END, p.id DESC
                LIMIT 1
              ), 0) AS position_compressed_workweek
            FROM employee_schedules es
            JOIN employees e ON e.id = es.employee_id
            WHERE es.agency_id = ?
              AND es.work_date BETWEEN ? AND ?
            ORDER BY es.employee_id ASC, es.work_date ASC, es.id ASC
        ");
        $st->execute([$agencyId, $from, $to]);

        $map = [];
        foreach ($st->fetchAll() as $row) {
            $employeeId = (int)($row['employee_id'] ?? 0);
            $workDate = (string)($row['work_date'] ?? '');
            if ($employeeId <= 0 || $workDate === '') {
                continue;
            }

            $key = self::scheduleMapKey($employeeId, $workDate);
            if (
                !isset($map[$key])
                || self::scheduleCompletenessScore($row) >= self::scheduleCompletenessScore($map[$key])
            ) {
                $map[$key] = $row;
            }
        }

        return $map;
    }

    private static function scheduleCompletenessScore(array $row): int
    {
        $score = 0;
        $pairs = [
            ['first_duty_in', 'first_duty_out'],
            ['second_duty_in', 'second_duty_out'],
            ['third_duty_in', 'third_duty_out'],
            ['overtime_in', 'overtime_out'],
        ];

        foreach ($pairs as [$inKey, $outKey]) {
            $in = trim((string)($row[$inKey] ?? ''));
            $out = trim((string)($row[$outKey] ?? ''));

            if ($in !== '' && $out !== '') {
                $score += 10;
            } elseif ($in !== '' || $out !== '') {
                $score += 3;
            }
        }

        if ((int)($row['building_id'] ?? 0) > 0) {
            $score += 1;
        }

        return $score;
    }

    private static function scheduleMapKey(int $employeeId, string $workDate): string
    {
        return $employeeId . '|' . $workDate;
    }

    private static function deleteStaleNoScheduleTimesheet(int $employeeId, string $workDate): void
    {
        if ($employeeId <= 0 || $workDate === '') {
            return;
        }

        $st = DB::pdo()->prepare("
            DELETE FROM timesheets
            WHERE employee_id = ?
              AND work_date = ?
              AND validation_status = 'no_schedule'
        ");
        $st->execute([$employeeId, $workDate]);
    }

    private static function dateOffset(string $date, int $days): string
    {
        try {
            $dt = new \DateTimeImmutable($date);
        } catch (\Throwable $e) {
            return $date;
        }

        if ($days === 0) {
            return $dt->format('Y-m-d');
        }

        $modifier = ($days > 0 ? '+' : '') . $days . ' days';
        return $dt->modify($modifier)->format('Y-m-d');
    }

    private static function filterLogsClaimedByOtherSchedules(
        array $logs,
        array $scheduleMap,
        int $employeeId,
        string $currentDate,
        int $beforeMinutes,
        int $afterMinutes
    ): array {
        if (empty($logs)) {
            return [];
        }

        $candidateDates = [
            self::dateOffset($currentDate, -1),
            self::dateOffset($currentDate, 1),
        ];

        return array_values(array_filter($logs, static function (array $log) use (
            $scheduleMap,
            $employeeId,
            $candidateDates,
            $beforeMinutes,
            $afterMinutes
        ): bool {
            $logTs = strtotime((string)($log['log_time'] ?? ''));
            if ($logTs === false) {
                return true;
            }

            foreach ($candidateDates as $candidateDate) {
                $schedule = $scheduleMap[self::scheduleMapKey($employeeId, $candidateDate)] ?? null;
                if ($schedule === null) {
                    continue;
                }

                if (self::timestampFallsInScheduleWindow(
                    $logTs,
                    $candidateDate,
                    $schedule,
                    $beforeMinutes,
                    $afterMinutes
                )) {
                    return false;
                }
            }

            return true;
        }));
    }

    private static function timestampFallsInScheduleWindow(
        int $timestamp,
        string $date,
        ?array $schedule,
        int $beforeMinutes,
        int $afterMinutes
    ): bool {
        $regularSegments = self::buildRegularSegments($date, $schedule);
        $overtimeSegments = self::buildOvertimeSegments($date, $schedule, $regularSegments);
        $segments = array_merge($regularSegments, $overtimeSegments);

        if (empty($segments)) {
            return false;
        }

        [$windowStart, $windowEnd] = self::buildLogWindow(
            $date,
            $regularSegments,
            $overtimeSegments,
            $beforeMinutes,
            $afterMinutes
        );

        return $timestamp >= $windowStart->getTimestamp()
            && $timestamp <= $windowEnd->getTimestamp();
    }

    private static function buildRegularSegments(string $date, ?array $schedule): array
    {
        if ($schedule === null) {
            return [];
        }

        $segments = [];
        $firstIn = trim((string)($schedule['first_duty_in'] ?? ''));
        $firstOut = trim((string)($schedule['first_duty_out'] ?? ''));
        $secondIn = trim((string)($schedule['second_duty_in'] ?? ''));
        $secondOut = trim((string)($schedule['second_duty_out'] ?? ''));

        if ($firstIn !== '' && $firstOut === '' && $secondIn === '' && $secondOut !== '') {
            $combinedDuty = self::buildSegment($date, $firstIn, $secondOut);
            if ($combinedDuty !== null) {
                $combinedDuty['duty_kind'] = 'regular';
            }
            return $combinedDuty !== null ? [$combinedDuty] : [];
        }

        $firstDuty = self::buildSegment(
            $date,
            $firstIn,
            $firstOut
        );
        if ($firstDuty !== null) {
            $firstDuty['duty_kind'] = 'regular';
            $segments[] = $firstDuty;
        }

        $secondDuty = self::buildSegment(
            $date,
            $secondIn,
            $secondOut
        );
        if ($secondDuty !== null) {
            $secondDuty['duty_kind'] = 'regular';
            $segments[] = $secondDuty;
        }

        if (!empty($segments)) {
            usort($segments, static fn(array $a, array $b): int => $a['start'] <=> $b['start']);
        }

        return $segments;
    }

    private static function buildOvertimeSegments(string $date, ?array $schedule, array $regularSegments = []): array
    {
        if ($schedule === null) {
            return [];
        }

        $segment = self::buildSegment(
            $date,
            (string)($schedule['overtime_in'] ?? ''),
            (string)($schedule['overtime_out'] ?? '')
        );

        if ($segment === null) {
            return [];
        }

        $segment['duty_kind'] = 'overtime';

        if (!empty($regularSegments)) {
            usort($regularSegments, static fn(array $a, array $b): int => (int)$a['start'] <=> (int)$b['start']);
            $firstRegularStart = (int)($regularSegments[0]['start'] ?? 0);
            $lastRegularEnd = max(array_map(static fn(array $row): int => (int)($row['end'] ?? 0), $regularSegments));
            $dayEnd = strtotime($date . ' 23:59:59');

            if (
                $firstRegularStart > 0
                && $lastRegularEnd > 0
                && $dayEnd !== false
                && $lastRegularEnd > $dayEnd
                && (int)$segment['start'] < $firstRegularStart
            ) {
                $segment['start'] += 86400;
                $segment['end'] += 86400;
            }
        }

        return [$segment];
    }

    /**
     * A schedule may store the full duty span as regular (for example 19:00-07:00)
     * and also identify its final portion as overtime (03:00-07:00). Keep those
     * buckets mutually exclusive so the same punched minutes are never counted
     * as both regular time and overtime.
     */
    private static function subtractOvertimeFromRegularSegments(array $regularSegments, array $overtimeSegments): array
    {
        if (empty($regularSegments) || empty($overtimeSegments)) {
            return $regularSegments;
        }

        $result = [];
        foreach ($regularSegments as $regular) {
            $pieces = [$regular];

            foreach ($overtimeSegments as $overtime) {
                $overtimeStart = (int)($overtime['start'] ?? 0);
                $overtimeEnd = (int)($overtime['end'] ?? 0);
                if ($overtimeStart <= 0 || $overtimeEnd <= $overtimeStart) {
                    continue;
                }

                $nextPieces = [];
                foreach ($pieces as $piece) {
                    $pieceStart = (int)($piece['start'] ?? 0);
                    $pieceEnd = (int)($piece['end'] ?? 0);

                    if ($overtimeEnd <= $pieceStart || $overtimeStart >= $pieceEnd) {
                        $nextPieces[] = $piece;
                        continue;
                    }

                    if ($overtimeStart > $pieceStart) {
                        $nextPieces[] = [
                            'start' => $pieceStart,
                            'end' => min($overtimeStart, $pieceEnd),
                            'duty_kind' => 'regular',
                        ];
                    }
                    if ($overtimeEnd < $pieceEnd) {
                        $nextPieces[] = [
                            'start' => max($overtimeEnd, $pieceStart),
                            'end' => $pieceEnd,
                            'duty_kind' => 'regular',
                        ];
                    }
                }
                $pieces = $nextPieces;
            }

            foreach ($pieces as $piece) {
                if ((int)($piece['end'] ?? 0) > (int)($piece['start'] ?? 0)) {
                    $result[] = $piece;
                }
            }
        }

        usort($result, static fn(array $a, array $b): int => (int)$a['start'] <=> (int)$b['start']);
        return $result;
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
            $startTs = self::logTimeToMinuteTimestamp((string)$logTimes[$i]);
            if ($startTs === false) {
                continue;
            }

            $endSource = $logTimes[$i + 1] ?? $logTimes[$i];
            $endTs = self::logTimeToMinuteTimestamp((string)$endSource);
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

    private static function buildScheduledPresenceIntervals(
        array $logTimes,
        array $segments,
        int $beforeMinutes,
        int $afterMinutes
    ): array {
        if (empty($segments)) {
            return self::buildPresenceIntervals($logTimes);
        }

        $timestamps = [];
        foreach ($logTimes as $logTime) {
            $ts = strtotime((string)$logTime);
            if ($ts !== false) {
                $timestamps[] = $ts;
            }
        }

        if (empty($timestamps)) {
            return [];
        }

        sort($timestamps);
        $segments = array_values(array_filter($segments, static function (array $segment): bool {
            $start = (int)($segment['start'] ?? 0);
            $end = (int)($segment['end'] ?? 0);
            return $start > 0 && $end > $start;
        }));
        usort($segments, static fn(array $a, array $b): int => (int)$a['start'] <=> (int)$b['start']);

        $beforeSeconds = max(0, $beforeMinutes) * 60;
        $afterSeconds = max(0, $afterMinutes) * 60;
        $windowStart = (int)($segments[0]['start'] ?? 0) - $beforeSeconds;
        $windowEnd = (int)($segments[count($segments) - 1]['end'] ?? 0) + $afterSeconds;

        if ($windowStart <= 0 || $windowEnd <= $windowStart) {
            return [];
        }

        $candidates = array_values(array_filter(
            $timestamps,
            static fn(int $ts): bool => $ts >= $windowStart && $ts <= $windowEnd
        ));

        if (empty($candidates)) {
            return [];
        }

        if (count($segments) > 1 && !self::segmentsFormContinuousDuty($segments)) {
            return self::buildSegmentMatchedPresenceIntervals($candidates, $segments);
        }

        $start = min($candidates);
        $end = max($candidates);
        $lastSegmentEnd = max(array_column($segments, 'end'));
        $now = time();

        if ((count($candidates) % 2) === 1 && $now > $end && $now < $lastSegmentEnd) {
            $end = $now;
        }

        return [[
            'start' => $start,
            'end' => $end,
            'duty_kind' => (string)($segments[0]['duty_kind'] ?? ''),
        ]];
    }

    private static function segmentsFormContinuousDuty(array $segments): bool
    {
        if (count($segments) < 2) {
            return true;
        }

        usort($segments, static fn(array $a, array $b): int => (int)$a['start'] <=> (int)$b['start']);
        $coveredUntil = (int)($segments[0]['end'] ?? 0);

        foreach (array_slice($segments, 1) as $segment) {
            $start = (int)($segment['start'] ?? 0);
            $end = (int)($segment['end'] ?? 0);
            if ($start > $coveredUntil) {
                return false;
            }
            $coveredUntil = max($coveredUntil, $end);
        }

        return true;
    }

    private static function buildSegmentMatchedPresenceIntervals(array $timestamps, array $segments): array
    {
        $timestamps = array_values(array_unique(array_map('intval', $timestamps)));
        sort($timestamps);
        usort($segments, static fn(array $a, array $b): int => (int)$a['start'] <=> (int)$b['start']);

        $intervals = [];
        foreach ($segments as $index => $segment) {
            $segmentStart = (int)($segment['start'] ?? 0);
            $segmentEnd = (int)($segment['end'] ?? 0);
            $windowStart = PHP_INT_MIN;
            $windowEnd = PHP_INT_MAX;

            if ($index > 0) {
                $previousEnd = (int)($segments[$index - 1]['end'] ?? 0);
                $windowStart = intdiv($previousEnd + $segmentStart, 2) + 1;
            }

            if (isset($segments[$index + 1])) {
                $nextStart = (int)($segments[$index + 1]['start'] ?? 0);
                $windowEnd = intdiv($segmentEnd + $nextStart, 2);
            }

            $segmentPunches = array_values(array_filter(
                $timestamps,
                static fn(int $timestamp): bool => $timestamp >= $windowStart && $timestamp <= $windowEnd
            ));

            if (count($segmentPunches) < 2) {
                continue;
            }

            $start = min($segmentPunches);
            $end = max($segmentPunches);

            if ($start <= 0 || $end <= 0 || $end <= $start || $segmentEnd <= $segmentStart) {
                continue;
            }

            if ($end <= $segmentStart || $start >= $segmentEnd) {
                continue;
            }

            $intervals[] = [
                'start' => $start,
                'end' => $end,
                'duty_kind' => (string)($segment['duty_kind'] ?? ''),
            ];
        }

        return $intervals;
    }

    private static function hasOpenRegularShiftInProgress(array $logTimes, array $regularSegments): bool
    {
        if (empty($logTimes) || empty($regularSegments) || (count($logTimes) % 2) === 0) {
            return false;
        }

        $timestamps = [];
        foreach ($logTimes as $logTime) {
            $ts = self::logTimeToMinuteTimestamp((string)$logTime);
            if ($ts !== false) {
                $timestamps[] = $ts;
            }
        }

        if (empty($timestamps)) {
            return false;
        }

        $lastPunch = max($timestamps);
        $lastRegularEnd = max(array_column($regularSegments, 'end'));
        $now = time();

        return $lastPunch <= $now && $now < $lastRegularEnd;
    }

    private static function logTimeToMinuteTimestamp(string $logTime)
    {
        $ts = strtotime($logTime);
        if ($ts === false) {
            return false;
        }

        return $ts - ((int)date('s', $ts));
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

    private static function automaticUnpaidBreakMinutes(
        ?array $schedule,
        array $regularSegments,
        int $rawRegularWorked
    ): int {
        if (
            $schedule === null
            || (int)($schedule['position_auto_deduct_unpaid_break'] ?? 0) !== 1
            || count($regularSegments) !== 1
            || $rawRegularWorked <= 360
        ) {
            return 0;
        }

        $segment = $regularSegments[0] ?? [];
        $scheduledMinutes = max(0, (int)round(
            ((int)($segment['end'] ?? 0) - (int)($segment['start'] ?? 0)) / 60
        ));

        return $scheduledMinutes > 360 ? min(60, $rawRegularWorked) : 0;
    }

    private static function computeOvertimeMinutes(
        array $presenceIntervals,
        array $regularSegments,
        array $overtimeSegments
    ): int {
        if (!empty($overtimeSegments)) {
            return self::sumOverlapMinutes($presenceIntervals, $overtimeSegments);
        }

        return 0;
    }

    private static function capDutyMinutes(int $regularMinutes, int $overtimeMinutes): array
    {
        $regularMinutes = max(0, $regularMinutes);
        $overtimeMinutes = max(0, $overtimeMinutes);
        $maxDutyMinutes = self::maxDutyMinutes();

        if ($maxDutyMinutes <= 0) {
            return [$regularMinutes, $overtimeMinutes];
        }

        $regularMinutes = min($regularMinutes, $maxDutyMinutes);
        $overtimeMinutes = min($overtimeMinutes, max(0, $maxDutyMinutes - $regularMinutes));

        return [$regularMinutes, $overtimeMinutes];
    }

    private static function maxDutyMinutes(): int
    {
        $hours = (float)Config::get('payroll.period.max_duty_hours', 16);
        return $hours > 0 ? (int)round($hours * 60) : 0;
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

    private static function sumIntervalMinutesForKind(array $presenceIntervals, string $dutyKind): int
    {
        $minutes = 0;

        foreach ($presenceIntervals as $interval) {
            if ((string)($interval['duty_kind'] ?? '') !== $dutyKind) {
                continue;
            }

            $start = (int)($interval['start'] ?? 0);
            $end = (int)($interval['end'] ?? 0);
            if ($end > $start) {
                $minutes += (int)(($end - $start) / 60);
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

    /**
     * Rest days as weekday numbers matching PHP date('w'): 0=Sunday to 6=Saturday.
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

    private static function regularNightDiffPresenceIntervals(array $presenceIntervals, array $regularSegments): array
    {
        return self::presenceSegmentOverlaps($presenceIntervals, $regularSegments);
    }

    private static function overtimeNightDiffPresenceIntervals(array $presenceIntervals, array $regularSegments, array $overtimeSegments): array
    {
        if (!empty($overtimeSegments)) {
            return self::presenceSegmentOverlaps($presenceIntervals, $overtimeSegments);
        }

        if (empty($regularSegments)) {
            return [];
        }

        $lastRegularEnd = max(array_column($regularSegments, 'end'));
        $intervals = [];

        foreach ($presenceIntervals as $interval) {
            $start = max((int)($interval['start'] ?? 0), (int)$lastRegularEnd);
            $end = (int)($interval['end'] ?? 0);
            if ($end > $start) {
                $intervals[] = [
                    'start' => $start,
                    'end' => $end,
                ];
            }
        }

        return $intervals;
    }

    private static function presenceSegmentOverlaps(array $presenceIntervals, array $segments): array
    {
        $intervals = [];

        foreach ($segments as $segment) {
            $segmentStart = (int)($segment['start'] ?? 0);
            $segmentEnd = (int)($segment['end'] ?? 0);
            if ($segmentEnd <= $segmentStart) {
                continue;
            }

            foreach ($presenceIntervals as $presence) {
                $start = max((int)($presence['start'] ?? 0), $segmentStart);
                $end = min((int)($presence['end'] ?? 0), $segmentEnd);
                if ($end > $start) {
                    $intervals[] = [
                        'start' => $start,
                        'end' => $end,
                    ];
                }
            }
        }

        return $intervals;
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
        $firstDay = strtotime(date('Y-m-d 00:00:00', $inTs) . ' -1 day');
        $lastDay = strtotime(date('Y-m-d 00:00:00', $outTs));

        for ($day = $firstDay; $day <= $lastDay; $day = strtotime('+1 day', $day)) {
            $d = date('Y-m-d', $day);
            $ndStart = strtotime($d . ' ' . $startStr . ':00');
            $ndEnd = strtotime($d . ' ' . $endStr . ':00');

            if ($ndStart === false || $ndEnd === false) {
                continue;
            }

            if ($ndEnd <= $ndStart) {
                $ndEnd = strtotime('+1 day', $ndEnd);
            }

            $overlap = max(0, min($outTs, $ndEnd) - max($inTs, $ndStart));
            $minutes += (int)floor($overlap / 60);
        }

        return $minutes;
    }

    private static function partitionLogsByBuilding(array $logs, ?int $scheduledBuildingId): array
    {
        if ($scheduledBuildingId === null || $scheduledBuildingId <= 0) {
            return [$logs, []];
        }

        $eligible = [];
        $wrong = [];

        foreach ($logs as $log) {
            $deviceBuildingId = (int)($log['device_building_id'] ?? 0);
            if ($deviceBuildingId > 0 && $deviceBuildingId !== $scheduledBuildingId) {
                $wrong[] = $log;
                continue;
            }

            $eligible[] = $log;
        }

        return [$eligible, $wrong];
    }

    private static function filterLogsInsideWindow(
        array $logs,
        \DateTimeImmutable $windowStart,
        \DateTimeImmutable $windowEnd
    ): array {
        $startTs = $windowStart->getTimestamp();
        $endTs = $windowEnd->getTimestamp();

        return array_values(array_filter($logs, static function (array $log) use ($startTs, $endTs): bool {
            $logTs = strtotime((string)($log['log_time'] ?? ''));
            return $logTs !== false && $logTs >= $startTs && $logTs <= $endTs;
        }));
    }

    private static function filterSameDateLogsOutsideWindow(
        array $logs,
        string $date,
        \DateTimeImmutable $windowStart,
        \DateTimeImmutable $windowEnd
    ): array {
        $startTs = $windowStart->getTimestamp();
        $endTs = $windowEnd->getTimestamp();

        return array_values(array_filter($logs, static function (array $log) use ($date, $startTs, $endTs): bool {
            $logTime = (string)($log['log_time'] ?? '');
            if (substr($logTime, 0, 10) !== $date) {
                return false;
            }

            $logTs = strtotime($logTime);
            return $logTs !== false && ($logTs < $startTs || $logTs > $endTs);
        }));
    }

    private static function outsideScheduleValidationForLogs(
        array $logs,
        array $regularSegments,
        array $overtimeSegments
    ): array {
        return self::logsAreInOvertimeContext($logs, $regularSegments, $overtimeSegments)
            ? ['invalid_no_overtime_approved', 'No overtime approved.']
            : ['outside_schedule', 'Outside approved schedule.'];
    }

    private static function partitionLogsByOvertimeContext(
        array $logs,
        array $regularSegments,
        array $overtimeSegments
    ): array {
        $overtimeLogs = [];
        $otherLogs = [];

        foreach ($logs as $log) {
            $logTs = strtotime((string)($log['log_time'] ?? ''));
            if ($logTs !== false && self::isOvertimeContextTimestamp($logTs, $regularSegments, $overtimeSegments)) {
                $overtimeLogs[] = $log;
                continue;
            }

            $otherLogs[] = $log;
        }

        return [$overtimeLogs, $otherLogs];
    }

    private static function logsAreInOvertimeContext(
        array $logs,
        array $regularSegments,
        array $overtimeSegments
    ): bool {
        foreach ($logs as $log) {
            $logTs = strtotime((string)($log['log_time'] ?? ''));
            if ($logTs !== false && self::isOvertimeContextTimestamp($logTs, $regularSegments, $overtimeSegments)) {
                return true;
            }
        }

        return false;
    }

    private static function isOvertimeContextTimestamp(
        int $logTs,
        array $regularSegments,
        array $overtimeSegments
    ): bool {
        if (empty($overtimeSegments)) {
            return false;
        }

        foreach ($overtimeSegments as $segment) {
            $start = (int)($segment['start'] ?? 0);
            $end = (int)($segment['end'] ?? 0);
            if ($start > 0 && $end > 0 && $logTs >= $start && $logTs <= $end) {
                return true;
            }
        }

        return false;
    }

    private static function pendingLogs(array $logs): array
    {
        return array_values(array_filter($logs, static function (array $log): bool {
            $status = trim((string)($log['validation_status'] ?? ''));
            return $status === ''
                || $status === 'pending'
                || $status === 'valid'
                || $status === 'outside_schedule'
                || $status === 'invalid_no_overtime_approved';
        }));
    }

    private static function extractLogTimes(array $logs): array
    {
        return array_values(array_filter(array_map(
            static fn(array $row): string => (string)($row['log_time'] ?? ''),
            $logs
        ), static fn(string $value): bool => $value !== ''));
    }

    private static function collectLogIds(array $logs): array
    {
        return array_values(array_unique(array_filter(array_map(
            static fn(array $row): int => (int)($row['id'] ?? 0),
            $logs
        ), static fn(int $id): bool => $id > 0)));
    }

    private static function resolveTimesheetBuildingId(?int $scheduledBuildingId, array $logs): ?int
    {
        if ($scheduledBuildingId !== null && $scheduledBuildingId > 0) {
            return $scheduledBuildingId;
        }

        foreach ($logs as $log) {
            $deviceBuildingId = (int)($log['device_building_id'] ?? 0);
            if ($deviceBuildingId > 0) {
                return $deviceBuildingId;
            }
        }

        return null;
    }

}
