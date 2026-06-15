<?php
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
  return $date->format('F j, Y');
};

$fmtTime = static function (?string $value): string {
  $value = trim((string)$value);
  if ($value === '') {
    return '';
  }

  $ts = strtotime($value);
  if ($ts !== false) {
    return date('g:i', $ts);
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

$timeFields = [
  'first_duty_in',
  'first_duty_out',
  'second_duty_in',
  'second_duty_out',
  'overtime_in',
  'overtime_out',
];

$timeColumnCount = count($timeFields);
$rowTimes = static function (
  int $employeeId,
  string $workDate,
  ?array $schedule,
  ?array $timesheet
) use ($fmtTime, $timeFields, $timeColumnCount, $logPunchesByEmployeeDate): array {
  $times = [];
  $punches = $logPunchesByEmployeeDate[$employeeId . '|' . $workDate] ?? [];

  if (!empty($punches)) {
    foreach ($punches as $punch) {
      $times[] = $fmtTime($punch);
      if (count($times) >= $timeColumnCount) {
        break;
      }
    }
  } elseif ($schedule !== null) {
    foreach ($timeFields as $field) {
      $times[] = $fmtTime($schedule[$field] ?? null);
    }
  } elseif ($timesheet !== null) {
    $times[] = $fmtTime($timesheet['time_in'] ?? null);
    $times[] = $fmtTime($timesheet['time_out'] ?? null);
  }

  return array_pad(array_slice($times, 0, $timeColumnCount), $timeColumnCount, '');
};
?>
<div class="attendance-section-title">
  <div>
    <h2 style="margin:0 0 6px;">Attendance Sheet</h2>
    <div class="small">Employee view in ascending date order.</div>
  </div>
  <span class="attendance-step-chip gray"><?= e($periodLabel ?? 'No period selected') ?></span>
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
                <th>DATE</th>
                <?php for ($i = 1; $i <= $timeColumnCount; $i++): ?>
                  <th aria-label="<?= e('Time ' . $i) ?>"></th>
                <?php endfor; ?>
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
                ?>
                <tr<?= $isRestDay ? ' class="is-rest-day"' : '' ?>>
                  <td class="attendance-employee-date"><?= e($fmtDate($date)) ?></td>
                  <?php foreach ($times as $time): ?>
                    <td class="attendance-employee-time"><?= e($time) ?></td>
                  <?php endforeach; ?>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
