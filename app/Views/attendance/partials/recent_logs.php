<?php
use App\Core\Config;
use App\Core\Response;

$logs = $logs ?? [];
$fmtDateTime = $fmtDateTime ?? static function (?string $value): string {
  if (!$value) {
    return '-';
  }
  $ts = strtotime($value);
  return $ts ? date('M d, Y h:i A', $ts) : $value;
};
$fmtDate = static function (?string $value): string {
  if (!$value) {
    return '-';
  }
  $ts = strtotime($value);
  return $ts ? date('M d, Y', $ts) : $value;
};
$fmtDuration = static function (int $minutes): string {
  $minutes = max(0, $minutes);
  if ($minutes <= 0) {
    return '0 min';
  }

  $hours = intdiv($minutes, 60);
  $remainingMinutes = $minutes % 60;
  $parts = [];

  if ($hours > 0) {
    $parts[] = $hours . ' hr' . ($hours === 1 ? '' : 's');
  }

  if ($remainingMinutes > 0) {
    $parts[] = $remainingMinutes . ' min';
  }

  return implode(' ', $parts);
};
$fmtStatus = static function (?string $value): string {
  $value = trim((string)$value);
  if ($value === '' || $value === 'pending') {
    return 'Pending Validation';
  }

  if ($value === 'invalid_no_overtime_approved') {
    return 'Invalid';
  }

  return ucwords(str_replace('_', ' ', $value));
};
$dailyTimingNoteCache = [];
$buildTimingNote = static function (array $log) use (&$dailyTimingNoteCache, $fmtDuration): ?string {
  $cacheKey = implode('|', [
    (string)($log['employee_no'] ?? ''),
    (string)($log['schedule_work_date'] ?? ''),
    substr((string)($log['log_time'] ?? ''), 0, 10),
    (string)($log['daily_log_times'] ?? ''),
    (string)($log['sched_first_duty_in'] ?? ''),
    (string)($log['sched_first_duty_out'] ?? ''),
    (string)($log['sched_second_duty_in'] ?? ''),
    (string)($log['sched_second_duty_out'] ?? ''),
  ]);

  if (array_key_exists($cacheKey, $dailyTimingNoteCache)) {
    return $dailyTimingNoteCache[$cacheKey];
  }

  $scheduleWorkDate = trim((string)($log['schedule_work_date'] ?? ''));
  $logDate = $scheduleWorkDate !== '' ? $scheduleWorkDate : substr((string)($log['log_time'] ?? ''), 0, 10);
  if ($logDate === '') {
    $dailyTimingNoteCache[$cacheKey] = null;
    return null;
  }

  $buildSegment = static function (string $date, ?string $startValue, ?string $endValue, string $label): ?array {
    $startValue = trim((string)$startValue);
    $endValue = trim((string)$endValue);
    if ($startValue === '' || $endValue === '') {
      return null;
    }

    $startTs = strtotime($date . ' ' . $startValue);
    $endTs = strtotime($date . ' ' . $endValue);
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
      'label' => $label,
      'start' => $startTs,
      'end' => $endTs,
      'minutes' => (int) round(($endTs - $startTs) / 60),
    ];
  };

  $firstIn = trim((string)($log['sched_first_duty_in'] ?? ''));
  $firstOut = trim((string)($log['sched_first_duty_out'] ?? ''));
  $secondIn = trim((string)($log['sched_second_duty_in'] ?? ''));
  $secondOut = trim((string)($log['sched_second_duty_out'] ?? ''));
  $usesSplitOvernightDuty = $firstIn !== '' && $firstOut === '' && $secondIn === '' && $secondOut !== '';

  if ($usesSplitOvernightDuty) {
    $segments = array_values(array_filter([
      $buildSegment($logDate, $firstIn, $secondOut, 'duty'),
    ]));
  } else {
    $segments = array_values(array_filter([
      $buildSegment($logDate, $firstIn, $firstOut, '1st duty'),
      $buildSegment($logDate, $secondIn, $secondOut, '2nd duty'),
    ]));
  }

  if ($segments === []) {
    $dailyTimingNoteCache[$cacheKey] = null;
    return null;
  }

  $dailyLogTimes = trim((string)($log['daily_log_times'] ?? ''));
  if ($dailyLogTimes === '') {
    $dailyTimingNoteCache[$cacheKey] = null;
    return null;
  }

  $rawLogTimes = array_values(array_filter(array_map('trim', explode('|', $dailyLogTimes))));
  if ($rawLogTimes === []) {
    $dailyTimingNoteCache[$cacheKey] = null;
    return null;
  }

  $logTimestamps = [];
  foreach ($rawLogTimes as $rawLogTime) {
    $ts = strtotime($rawLogTime);
    if ($ts !== false) {
      $logTimestamps[] = $ts;
    }
  }

  if ($logTimestamps === []) {
    $dailyTimingNoteCache[$cacheKey] = null;
    return null;
  }

  sort($logTimestamps);
  usort($segments, static fn(array $a, array $b): int => (int)$a['start'] <=> (int)$b['start']);
  $attendanceCfg = Config::get('payroll.attendance', []);
  $beforeSeconds = max(0, (int)($attendanceCfg['in_window_before_minutes'] ?? 240)) * 60;
  $afterSeconds = max(0, (int)($attendanceCfg['out_window_after_minutes'] ?? 240)) * 60;
  $hasOpenPunch = (count($logTimestamps) % 2) === 1;
  $latestPunch = max($logTimestamps);
  $nowTs = time();
  $notes = [];

  foreach ($segments as $index => $segment) {
    $windowStart = (int)$segment['start'] - $beforeSeconds;
    $windowEnd = (int)$segment['end'] + $afterSeconds;
    $previousEnd = $index > 0 ? (int)($segments[$index - 1]['end'] ?? 0) : 0;
    $nextStart = isset($segments[$index + 1]) ? (int)($segments[$index + 1]['start'] ?? 0) : 0;

    if ($previousEnd > 0 && $windowStart <= $previousEnd) {
      $windowStart = $previousEnd + 1;
    }

    if ($nextStart > 0 && $windowEnd >= $nextStart) {
      $windowEnd = $nextStart - 1;
    }

    $segmentPunches = array_values(array_filter(
      $logTimestamps,
      static fn(int $ts): bool => $ts >= $windowStart && $ts <= $windowEnd
    ));

    if ($segmentPunches === []) {
      $notes[] = 'Missed ' . $segment['label'] . ' ' . $fmtDuration((int)$segment['minutes']);
      continue;
    }

    $segmentFirst = min($segmentPunches);
    $segmentLast = max($segmentPunches);

    if ($segmentFirst > $segment['start']) {
      $notes[] = 'Late for ' . $segment['label'] . ' ' . $fmtDuration((int) round(($segmentFirst - $segment['start']) / 60));
    }

    $isOpenSegment = $hasOpenPunch
      && $latestPunch === $segmentLast
      && $nowTs > $segmentLast
      && $nowTs < (int)$segment['end'];

    if (!$isOpenSegment && $segmentLast < $segment['end']) {
      $remainingMinutes = (int) round(($segment['end'] - $segmentLast) / 60);
      if ($remainingMinutes > 0) {
        $notes[] = 'Left ' . $segment['label'] . ' early ' . $fmtDuration($remainingMinutes);
      }
    }
  }

  if ($notes === []) {
    $dailyTimingNoteCache[$cacheKey] = 'On time within the approved schedule.';
    return $dailyTimingNoteCache[$cacheKey];
  }

  $dailyTimingNoteCache[$cacheKey] = implode('. ', $notes) . '.';
  return $dailyTimingNoteCache[$cacheKey];
};
?>
<div class="attendance-section-title">
  <div>
    <h2 style="margin:0 0 6px;">Recent Logs</h2>
    <div class="small">Showing up to 500 logs within the selected date range.</div>
  </div>

  <div style="text-align:right;">
    <form method="get" action="<?= e(Response::url('/attendance')) ?>">
      <?php if (!empty($agencyId)): ?>
        <input type="hidden" name="agency_id" value="<?= e((string)$agencyId) ?>">
      <?php endif; ?>
      <input type="hidden" name="from" value="<?= e((string)($from ?? '')) ?>">
      <input type="hidden" name="to" value="<?= e((string)($to ?? '')) ?>">
      <button class="btn" type="submit">Refresh</button>
    </form>
  </div>
</div>

<?php if (!empty($logs)): ?>
  <div class="attendance-log-wrap">
    <table class="table responsive-table">
      <thead>
        <tr>
          <th>Time</th>
          <th>UID</th>
          <th>Employee</th>
          <th>Employee No</th>
          <th>Device</th>
          <th>Status</th>
          <th>Note</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($logs as $log): ?>
          <?php
            $firstName = trim((string)($log['first_name'] ?? ''));
            $lastName = trim((string)($log['last_name'] ?? ''));
            $employeeName = '';
            $validationStatus = trim((string)($log['validation_status'] ?? ''));
            $validationReason = trim((string)($log['validation_reason'] ?? ''));
            if (stripos($validationReason, 'Seeded from ') === 0) {
              $validationReason = '';
            }
            $timesheetLateMinutes = max(0, (int)($log['timesheet_minutes_late'] ?? 0));
            $timesheetUtMinutes = max(0, (int)($log['timesheet_minutes_ut'] ?? 0));
            $timesheetValidationStatus = trim((string)($log['timesheet_validation_status'] ?? ''));
            $shiftDate = trim((string)($log['schedule_work_date'] ?? ''));
            $logDateOnly = substr((string)($log['log_time'] ?? ''), 0, 10);
            $showShiftDate = $shiftDate !== '' && $logDateOnly !== '' && $shiftDate !== $logDateOnly;
            $hasGeneratedTimesheet =
              $timesheetValidationStatus !== '' ||
              !empty($log['timesheet_time_in']) ||
              !empty($log['timesheet_time_out']);

            if ($validationStatus === 'no_schedule' && $timesheetValidationStatus === 'valid' && $shiftDate !== '') {
              $validationStatus = 'valid';
              $validationReason = '';
            }

            if ($lastName !== '' && $firstName !== '') {
              $employeeName = $lastName . ', ' . $firstName;
            } elseif ($lastName !== '') {
              $employeeName = $lastName;
            } elseif ($firstName !== '') {
              $employeeName = $firstName;
            }

            if ($validationStatus === '' || $validationStatus === 'pending') {
              $validationReason = $hasGeneratedTimesheet
                ? 'Raw device log captured. Realtime validation will refresh schedule, day off, and building rules automatically.'
                : 'Raw device log captured. Realtime validation is queued for schedule, day off, and building rules.';
            } elseif ($validationReason === '' && $timesheetValidationStatus !== '') {
              $timingNote = $buildTimingNote($log);
              if ($timingNote !== null && $timingNote !== '') {
                $validationReason = $timingNote;
              } elseif ($timesheetLateMinutes > 0 || $timesheetUtMinutes > 0) {
                $timingNotes = [];

                if ($timesheetLateMinutes > 0) {
                  $timingNotes[] = 'Late ' . $fmtDuration($timesheetLateMinutes);
                }

                if ($timesheetUtMinutes > 0) {
                  $timingNotes[] = 'Undertime ' . $fmtDuration($timesheetUtMinutes);
                }

                $validationReason = implode('. ', $timingNotes) . '.';
              } elseif ($validationStatus === 'valid') {
                $validationReason = 'On time within the approved schedule.';
              }
            }
            $displayUid = trim((string)($log['display_biometrics_uid'] ?? ''));
            if ($displayUid === '') {
              $displayUid = trim((string)($log['biometrics_uid'] ?? ''));
            }

            $rawUid = trim((string)($log['raw_biometrics_uid'] ?? $log['biometrics_uid'] ?? ''));
            $uidTitle = $rawUid !== '' && $rawUid !== $displayUid
              ? 'Raw device UID: ' . $rawUid
              : '';
          ?>
          <tr>
            <td data-label="Time">
              <?= e($fmtDateTime($log['log_time'] ?? null)) ?>
              <?php if ($showShiftDate): ?>
                <div class="small">Shift Date: <?= e($fmtDate($shiftDate)) ?></div>
              <?php endif; ?>
            </td>
            <td data-label="UID"<?= $uidTitle !== '' ? ' title="' . e($uidTitle) . '"' : '' ?>><?= e($displayUid) ?></td>
            <td data-label="Employee"><?= e($employeeName !== '' ? $employeeName : 'Unmapped UID') ?></td>
            <td data-label="Employee No"><?= e(($log['employee_no'] ?? '') !== '' ? (string)$log['employee_no'] : '-') ?></td>
            <td data-label="Device">
              <?php
                $deviceLine = trim((string)($log['device_name'] ?? ''));
                if ($deviceLine === '') {
                  $deviceLine = trim((string)($log['device_ip'] ?? ''));
                }

                $buildingLine = trim((string)($log['device_building_name'] ?? ''));
              ?>
              <?= e($deviceLine !== '' ? $deviceLine : '-') ?>
              <?php if ($buildingLine !== ''): ?>
                <div class="small"><?= e($buildingLine) ?></div>
              <?php endif; ?>
            </td>
            <td data-label="Status"><?= e($fmtStatus($validationStatus)) ?></td>
            <td data-label="Note">
              <?= e($validationReason !== '' ? $validationReason : '-') ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php else: ?>
  <div class="attendance-empty">
    <div style="font-weight:800; margin-bottom:6px;">No attendance logs found</div>
    <div class="small">Try syncing the ZKTeco device first or adjust the selected date range.</div>
  </div>
<?php endif; ?>
