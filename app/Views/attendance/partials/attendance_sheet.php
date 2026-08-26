<?php
use App\Services\AttendancePunchSlotService;

$timesheets = $timesheets ?? [];
$attendanceSchedules = $attendanceSchedules ?? [];
$logs = $logs ?? [];
$fromValue = trim((string)($from ?? ''));
$toValue = trim((string)($to ?? ''));

$parseDate = static function (string $value): ?DateTimeImmutable {
  if ($value === '') {
    return null;
  }

  $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
  return $date instanceof DateTimeImmutable ? $date : null;
};

$fromDate = $parseDate($fromValue);
$toDate = $parseDate($toValue);
if ($fromDate && $toDate && $toDate < $fromDate) {
  [$fromDate, $toDate] = [$toDate, $fromDate];
}

$fmtDate = static function (DateTimeImmutable $date): string {
  return $date->format('F j, Y (l)');
};

$fmtTime = static function (?string $value): string {
  $value = trim((string)$value);
  if ($value === '') {
    return '';
  }

  $ts = strtotime($value);
  if ($ts !== false) {
    return date('g:i A', $ts);
  }

  if (preg_match('/^(\d{1,2}):(\d{2})/', $value, $m) === 1) {
    $hour = (int)$m[1] % 12;
    if ($hour === 0) {
      $hour = 12;
    }
    return $hour . ':' . $m[2];
  }

  return $value;
};

$hasDutySchedule = static function (array $schedule): bool {
  foreach ([
    'first_duty_in',
    'first_duty_out',
    'second_duty_in',
    'second_duty_out',
    'overtime_in',
    'overtime_out',
  ] as $field) {
    if (trim((string)($schedule[$field] ?? '')) !== '') {
      return true;
    }
  }

  return false;
};

$employeeRows = [];
$timesheetByEmployeeDate = [];
$scheduleByEmployeeDate = [];
$logPunchesByEmployeeDate = [];

$rememberEmployee = static function (array $row) use (&$employeeRows): void {
  $employeeId = (int)($row['employee_id'] ?? 0);
  if ($employeeId <= 0 || isset($employeeRows[$employeeId])) {
    return;
  }

  $firstName = trim((string)($row['first_name'] ?? ''));
  $lastName = trim((string)($row['last_name'] ?? ''));
  $employeeName = trim($lastName . ($lastName !== '' && $firstName !== '' ? ', ' : '') . $firstName);

  $employeeRows[$employeeId] = [
    'employee_no' => trim((string)($row['employee_no'] ?? '')),
    'employee_name' => $employeeName !== '' ? $employeeName : 'Employee #' . $employeeId,
  ];
};

$addPunchTime = static function (int $employeeId, string $workDate, string $timestamp) use (&$logPunchesByEmployeeDate): void {
  $workDate = trim($workDate);
  $timestamp = trim($timestamp);
  if ($employeeId <= 0 || $workDate === '' || $timestamp === '') {
    return;
  }

  $ts = strtotime($timestamp);
  if ($ts === false) {
    return;
  }

  $key = $employeeId . '|' . $workDate;
  if (!isset($logPunchesByEmployeeDate[$key])) {
    $logPunchesByEmployeeDate[$key] = [];
  }

  $logPunchesByEmployeeDate[$key][$ts] = date('Y-m-d H:i:s', $ts);
};

foreach ($timesheets as $row) {
  $employeeId = (int)($row['employee_id'] ?? 0);
  $workDate = trim((string)($row['work_date'] ?? ''));
  if ($employeeId <= 0 || $workDate === '') {
    continue;
  }

  $rememberEmployee($row);
  $timesheetByEmployeeDate[$employeeId . '|' . $workDate] = $row;
}

foreach ($attendanceSchedules as $row) {
  $employeeId = (int)($row['employee_id'] ?? 0);
  $workDate = trim((string)($row['work_date'] ?? ''));
  if ($employeeId <= 0 || $workDate === '') {
    continue;
  }

  $rememberEmployee($row);
  $key = $employeeId . '|' . $workDate;
  if (!isset($scheduleByEmployeeDate[$key])) {
    $scheduleByEmployeeDate[$key] = $row;
  }
}

foreach ($logs as $log) {
  $employeeId = (int)($log['employee_id'] ?? 0);
  if ($employeeId <= 0) {
    continue;
  }

  $rememberEmployee($log);
  $workDate = trim((string)($log['schedule_work_date'] ?? ''));
  if ($workDate === '') {
    $logTime = trim((string)($log['log_time'] ?? ''));
    $workDate = $logTime !== '' ? substr($logTime, 0, 10) : '';
  }

  if ($workDate === '') {
    continue;
  }

  $dailyLogTimes = trim((string)($log['daily_log_times'] ?? ''));
  if ($dailyLogTimes !== '') {
    foreach (array_filter(array_map('trim', explode('|', $dailyLogTimes))) as $dailyLogTime) {
      $addPunchTime($employeeId, $workDate, $dailyLogTime);
    }
    continue;
  }

  $addPunchTime($employeeId, $workDate, (string)($log['log_time'] ?? ''));
}

foreach ($logPunchesByEmployeeDate as $key => $punches) {
  ksort($punches);
  $logPunchesByEmployeeDate[$key] = array_values($punches);
}

uasort($employeeRows, static function (array $a, array $b): int {
  return strcasecmp(($a['employee_name'] ?? '') . ($a['employee_no'] ?? ''), ($b['employee_name'] ?? '') . ($b['employee_no'] ?? ''));
});

$dateRows = [];
if ($fromDate && $toDate) {
  for ($cursor = $fromDate; $cursor <= $toDate; $cursor = $cursor->modify('+1 day')) {
    $dateRows[] = $cursor;
  }
}

$punchSlotFields = [
  'first_in',
  'first_out',
  'second_in',
  'second_out',
  'third_in',
  'third_out',
];

$timeColumnCount = count($punchSlotFields);
$rowTimes = static function (
  int $employeeId,
  string $workDate,
  ?array $schedule,
  ?array $timesheet
) use ($fmtTime, $punchSlotFields, $timeColumnCount, $logPunchesByEmployeeDate): array {
  $punches = $logPunchesByEmployeeDate[$employeeId . '|' . $workDate] ?? [];

  if (empty($punches) && $timesheet !== null) {
    foreach (['time_in', 'time_out'] as $field) {
      $value = trim((string)($timesheet[$field] ?? ''));
      if ($value !== '') {
        $punches[] = $value;
      }
    }
  }

  if ($schedule !== null && !empty($punches)) {
    $matched = AttendancePunchSlotService::match($workDate, $schedule, $punches);
    return array_map(
      static fn(string $field): string => $fmtTime(
        isset($matched[$field]) && is_int($matched[$field])
          ? date('Y-m-d H:i:s', $matched[$field])
          : null
      ),
      $punchSlotFields
    );
  }

  $times = array_map($fmtTime, array_slice($punches, 0, $timeColumnCount));
  return array_pad($times, $timeColumnCount, '');
};

$renderSchedule = static function (?array $schedule) use ($fmtTime): array {
  if ($schedule === null) {
    return [];
  }

  $lines = [];
  foreach ([
    '1st Duty' => ['first_duty_in', 'first_duty_out'],
    '2nd Duty' => ['second_duty_in', 'second_duty_out'],
    'Overtime' => ['overtime_in', 'overtime_out'],
  ] as $label => [$inField, $outField]) {
    $in = $fmtTime($schedule[$inField] ?? null);
    $out = $fmtTime($schedule[$outField] ?? null);
    if ($in === '' && $out === '') {
      continue;
    }
    $lines[] = $label . ': ' . ($in !== '' ? $in : '—') . ' – ' . ($out !== '' ? $out : '—');
  }

  return $lines;
};

$rowIndicators = static function (string $workDate, ?array $timesheet, ?array $schedule, array $times): array {
  $classes = array_fill(0, count($times), '');
  $displayTimes = $times;
  $labels = [];

  $lateIndexes = [];
  $undertimeIndexes = [];
  $overtimeMinimumMinutes = max(60, (int)\App\Core\Config::get('payroll.rounding.ot_minimum_minutes', 60));
  $recordedApprovedOvertime = max(0, (int)($timesheet['minutes_ot'] ?? 0));
  $recordedRawOvertime = max($recordedApprovedOvertime, (int)($timesheet['raw_minutes_ot'] ?? 0));
  $approvedOvertime = $recordedApprovedOvertime >= $overtimeMinimumMinutes
    ? $recordedApprovedOvertime
    : 0;
  $rawOvertime = $recordedRawOvertime >= $overtimeMinimumMinutes
    ? $recordedRawOvertime
    : 0;
  $validationStatus = strtolower(trim((string)($timesheet['validation_status'] ?? '')));
  $isUnapprovedOvertime = $rawOvertime >= $overtimeMinimumMinutes
    && (
      $rawOvertime > $approvedOvertime
      || in_array($validationStatus, ['ot_pending_approval', 'invalid_no_overtime_approved'], true)
    );

  $firstFilled = static function (array $indexes) use ($times): ?int {
    foreach ($indexes as $index) {
      if (trim((string)($times[$index] ?? '')) !== '') {
        return $index;
      }
    }
    return null;
  };

  if ($schedule !== null) {
    $firstIn = trim((string)($schedule['first_duty_in'] ?? ''));
    $firstOut = trim((string)($schedule['first_duty_out'] ?? ''));
    $secondIn = trim((string)($schedule['second_duty_in'] ?? ''));
    $secondOut = trim((string)($schedule['second_duty_out'] ?? ''));
    $combinedDuty = $firstIn !== '' && $firstOut === '' && $secondIn === '' && $secondOut !== '';
    $regularSegments = $combinedDuty
      ? [[0, 1, $firstIn, $secondOut]]
      : [
          [0, 1, $firstIn, $firstOut],
          [2, 3, $secondIn, $secondOut],
        ];

    $expectedSegments = $regularSegments;
    $expectedSegments[] = [
      4,
      5,
      trim((string)($schedule['overtime_in'] ?? '')),
      trim((string)($schedule['overtime_out'] ?? '')),
    ];

    foreach ($expectedSegments as [$inIndex, $outIndex, $scheduledInValue, $scheduledOutValue]) {
      if (
        $scheduledInValue !== ''
        && $scheduledOutValue !== ''
        && trim((string)($times[$inIndex] ?? '')) !== ''
        && trim((string)($times[$outIndex] ?? '')) === ''
      ) {
        $displayTimes[$outIndex] = 'MISSING OUT';
        $classes[$outIndex] = 'is-missing-out';
      }
    }

    $lateGraceSeconds = max(0, (int)\App\Core\Config::get('payroll.rounding.late_grace_minutes', 0)) * 60;
    foreach ($regularSegments as [$inIndex, $outIndex, $scheduledInValue, $scheduledOutValue]) {
      if ($scheduledInValue === '' || $scheduledOutValue === '') {
        continue;
      }

      $scheduledIn = strtotime($workDate . ' ' . $scheduledInValue);
      $scheduledOut = strtotime($workDate . ' ' . $scheduledOutValue);
      if ($scheduledIn === false || $scheduledOut === false) {
        continue;
      }
      if ($scheduledOut <= $scheduledIn) {
        $scheduledOut += 86400;
      }

      $actualInValue = trim((string)($times[$inIndex] ?? ''));
      if ($actualInValue !== '') {
        $actualIn = strtotime($workDate . ' ' . $actualInValue);
        if ($actualIn !== false && $actualIn < $scheduledIn - 43200) {
          $actualIn += 86400;
        }
        if ($actualIn !== false && $actualIn > $scheduledIn + $lateGraceSeconds) {
          $lateIndexes[] = $inIndex;
        }
      }

      $actualOutValue = trim((string)($times[$outIndex] ?? ''));
      if ($actualOutValue !== '') {
        $actualOut = strtotime($workDate . ' ' . $actualOutValue);
        if ($actualOut !== false && $actualOut < $scheduledIn) {
          $actualOut += 86400;
        }
        if ($actualOut !== false && $actualOut < $scheduledOut) {
          $undertimeIndexes[] = $outIndex;
        }
      }
    }
  } else {
    if ((int)($timesheet['minutes_late'] ?? 0) > 0) {
      $index = $firstFilled([0, 2]);
      if ($index !== null) {
        $lateIndexes[] = $index;
      }
    }
    if ((int)($timesheet['minutes_ut'] ?? 0) > 0) {
      $index = $firstFilled([3, 1]);
      if ($index !== null) {
        $undertimeIndexes[] = $index;
      }
    }
  }

  if ($lateIndexes !== []) {
    foreach (array_unique($lateIndexes) as $index) {
      $classes[$index] = 'is-attendance-alert';
    }
    $labels[] = ['class' => 'danger', 'text' => 'Late'];
  }

  if ($undertimeIndexes !== []) {
    foreach (array_unique($undertimeIndexes) as $index) {
      $classes[$index] = 'is-attendance-alert';
    }
    $labels[] = ['class' => 'danger', 'text' => 'Undertime'];
  }

  $breakMinutesDeducted = max(0, (int)($timesheet['break_minutes_deducted'] ?? 0));
  if ($breakMinutesDeducted > 0) {
    $labels[] = [
      'class' => 'info',
      'text' => $breakMinutesDeducted . 'm Unpaid Break Deducted',
    ];
  }

  if ($isUnapprovedOvertime) {
    $index = $firstFilled([5, 4, 3, 1]);
    if ($index !== null) {
      $classes[$index] = 'is-overtime-pending';
    }
    $labels[] = ['class' => 'pending', 'text' => 'OT Pending / Not Approved'];
  } elseif ($approvedOvertime > 0) {
    $highlighted = false;
    foreach ([4, 5] as $index) {
      if (trim((string)($times[$index] ?? '')) !== '') {
        $classes[$index] = 'is-overtime-approved';
        $highlighted = true;
      }
    }
    if (!$highlighted) {
      $index = $firstFilled([3, 1]);
      if ($index !== null) {
        $classes[$index] = 'is-overtime-approved';
      }
    }
    $labels[] = ['class' => 'success', 'text' => 'Approved OT'];
  }

  return ['classes' => $classes, 'labels' => $labels, 'display_times' => $displayTimes];
};
?>
<div class="attendance-section-title">
  <div>
    <h2 style="margin:0 0 6px;">Attendance &amp; Schedule Sheet</h2>
    <div class="small">Actual punches are aligned to the approved duty schedule in ascending date order.</div>
  </div>
  <span class="attendance-step-chip gray"><?= e($periodLabel ?? 'No period selected') ?></span>
</div>

<div class="attendance-sheet-legend" aria-label="Attendance color legend">
  <span class="attendance-sheet-legend-title">Legend</span>
  <span class="attendance-sheet-legend-item danger"><i aria-hidden="true"></i>Late / Undertime / Missing Out</span>
  <span class="attendance-sheet-legend-item success"><i aria-hidden="true"></i>Approved Overtime</span>
  <span class="attendance-sheet-legend-item pending"><i aria-hidden="true"></i>Overtime Pending / No Request</span>
</div>

<?php if (!$fromDate || !$toDate || empty($employeeRows) || empty($dateRows)): ?>
  <div class="attendance-empty">
    <div style="font-weight:800; margin-bottom:6px;">No attendance sheet available</div>
    <div class="small">Select a building and date range, then refresh or view attendance.</div>
  </div>
<?php else: ?>
  <div class="attendance-sheet-wrap">
    <?php foreach ($employeeRows as $employeeId => $employee): ?>
      <div class="attendance-employee-block">
        <div class="attendance-employee-title">
          <div>
            <div><?= e((string)$employee['employee_name']) ?></div>
            <?php if (($employee['employee_no'] ?? '') !== ''): ?>
              <div class="small"><?= e((string)$employee['employee_no']) ?></div>
            <?php endif; ?>
          </div>
          <span class="small"><?= e($selectedAgencyName ?? '-') ?></span>
        </div>

        <div class="attendance-employee-sheet-scroll">
          <table class="attendance-employee-sheet-table">
            <thead>
              <tr>
                <th rowspan="2">DATE</th>
                <th colspan="2">1ST DUTY</th>
                <th colspan="2">2ND DUTY</th>
                <th colspan="2">OVERTIME</th>
                <th rowspan="2" class="attendance-schedule-cell">APPROVED SCHEDULE</th>
              </tr>
              <tr>
                <th>IN</th>
                <th>OUT</th>
                <th>IN</th>
                <th>OUT</th>
                <th>IN</th>
                <th>OUT</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($dateRows as $date): ?>
                <?php
                  $dateKey = $date->format('Y-m-d');
                  $lookupKey = $employeeId . '|' . $dateKey;
                  $timesheet = $timesheetByEmployeeDate[$lookupKey] ?? null;
                  $schedule = $scheduleByEmployeeDate[$lookupKey] ?? null;
                  $isRestDay = (
                    is_array($schedule) &&
                    !$hasDutySchedule($schedule)
                  ) || (
                    is_array($timesheet) &&
                    (int)($timesheet['is_rest_day'] ?? 0) === 1
                  );
                  $times = $rowTimes(
                    (int)$employeeId,
                    $dateKey,
                    is_array($schedule) ? $schedule : null,
                    is_array($timesheet) ? $timesheet : null
                  );
                  $scheduleLines = $renderSchedule(is_array($schedule) ? $schedule : null);
                  $indicators = $rowIndicators(
                    $dateKey,
                    is_array($timesheet) ? $timesheet : null,
                    is_array($schedule) ? $schedule : null,
                    $times
                  );
                ?>
                <tr<?= $isRestDay ? ' class="is-rest-day"' : '' ?>>
                  <td class="attendance-employee-date">
                    <div><?= e($fmtDate($date)) ?></div>
                    <?php if ($indicators['labels'] !== []): ?>
                      <div class="attendance-row-indicators">
                        <?php foreach ($indicators['labels'] as $label): ?>
                          <span class="attendance-row-indicator <?= e($label['class']) ?>"><?= e($label['text']) ?></span>
                        <?php endforeach; ?>
                      </div>
                    <?php endif; ?>
                  </td>
                  <?php foreach ($indicators['display_times'] as $timeIndex => $time): ?>
                    <td class="attendance-employee-time<?= $indicators['classes'][$timeIndex] !== '' ? ' ' . e($indicators['classes'][$timeIndex]) : '' ?>"><?= e($time !== '' ? $time : '-') ?></td>
                  <?php endforeach; ?>
                  <td class="attendance-schedule-cell">
                    <?php if ($scheduleLines !== []): ?>
                      <?php foreach ($scheduleLines as $scheduleLine): ?>
                        <div><?= e($scheduleLine) ?></div>
                      <?php endforeach; ?>
                    <?php else: ?>
                      <span class="small"><?= $isRestDay ? 'DAY OFF' : 'No approved schedule' ?></span>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
