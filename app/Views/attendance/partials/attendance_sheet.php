<?php
$timesheets = is_array($timesheets ?? null) ? $timesheets : [];
$attendanceSchedules = is_array($attendanceSchedules ?? null) ? $attendanceSchedules : [];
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
  return $date->format('M d');
};

$fmtTime = static function (?string $value): string {
  $value = trim((string)$value);
  if ($value === '') {
    return '-';
  }

  $ts = strtotime($value);
  return $ts ? date('h:i A', $ts) : $value;
};

$fmtMinutes = static function (int $minutes): string {
  $minutes = max(0, $minutes);
  if ($minutes <= 0) {
    return '0m';
  }

  $hours = intdiv($minutes, 60);
  $remaining = $minutes % 60;
  $parts = [];
  if ($hours > 0) {
    $parts[] = $hours . 'h';
  }
  if ($remaining > 0) {
    $parts[] = $remaining . 'm';
  }

  return implode(' ', $parts);
};

$statusLabel = static function (?string $status): string {
  $status = trim((string)$status);
  if ($status === '' || $status === 'valid') {
    return 'Present';
  }
  if ($status === 'invalid_no_overtime_approved') {
    return 'Invalid OT';
  }

  return ucwords(str_replace('_', ' ', $status));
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

uasort($employeeRows, static function (array $a, array $b): int {
  return strcasecmp(($a['employee_name'] ?? '') . ($a['employee_no'] ?? ''), ($b['employee_name'] ?? '') . ($b['employee_no'] ?? ''));
});

$weekBlocks = [];
if ($fromDate && $toDate) {
  $cursor = $fromDate->modify('monday this week');
  $lastWeek = $toDate->modify('monday this week');
  while ($cursor <= $lastWeek) {
    $weekDates = [];
    for ($i = 0; $i < 7; $i++) {
      $date = $cursor->modify('+' . $i . ' days');
      if ($date < $fromDate || $date > $toDate) {
        continue;
      }

      $weekDates[] = $date;
    }

    if (!empty($weekDates)) {
      $weekBlocks[] = $weekDates;
    }

    $cursor = $cursor->modify('+1 week');
  }
}
?>
<div class="attendance-section-title">
  <div>
    <h2 style="margin:0 0 6px;">Attendance Sheet</h2>
    <div class="small">Weekly view in ascending date order, including scheduled day off entries.</div>
  </div>
  <span class="attendance-step-chip gray"><?= e($periodLabel ?? 'No period selected') ?></span>
</div>

<?php if (!$fromDate || !$toDate || empty($employeeRows) || empty($weekBlocks)): ?>
  <div class="attendance-empty">
    <div style="font-weight:800; margin-bottom:6px;">No attendance sheet available</div>
    <div class="small">Select a building and date range, then refresh or view attendance.</div>
  </div>
<?php else: ?>
  <div class="attendance-sheet-wrap">
    <?php foreach ($weekBlocks as $weekDates): ?>
      <?php
        $weekStart = $weekDates[0];
        $weekEnd = $weekDates[count($weekDates) - 1];
      ?>
      <div class="attendance-week-block">
        <div class="attendance-week-title">
          <span><?= e($weekStart->format('M d, Y')) ?> to <?= e($weekEnd->format('M d, Y')) ?></span>
          <span class="small"><?= e($selectedAgencyName ?? '-') ?></span>
        </div>

        <div style="overflow:auto;">
          <table class="attendance-sheet-table">
            <thead>
              <tr>
                <th>Employee</th>
                <?php foreach ($weekDates as $date): ?>
                  <th>
                    <div><?= e($date->format('l')) ?></div>
                    <div class="small"><?= e($fmtDate($date)) ?></div>
                  </th>
                <?php endforeach; ?>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($employeeRows as $employeeId => $employee): ?>
                <tr>
                  <td class="attendance-sheet-employee">
                    <?= e($employee['employee_name']) ?>
                    <?php if (($employee['employee_no'] ?? '') !== ''): ?>
                      <div class="small"><?= e($employee['employee_no']) ?></div>
                    <?php endif; ?>
                  </td>

                  <?php foreach ($weekDates as $date): ?>
                    <?php
                      $dateKey = $date->format('Y-m-d');
                      $isOutside = $date < $fromDate || $date > $toDate;
                      $lookupKey = $employeeId . '|' . $dateKey;
                      $timesheet = $timesheetByEmployeeDate[$lookupKey] ?? null;
                      $schedule = $scheduleByEmployeeDate[$lookupKey] ?? null;
                      $hasSchedule = is_array($schedule);
                      $hasTimesheet = is_array($timesheet);
                      $hasDuty = $hasSchedule ? $hasDutySchedule($schedule) : false;
                      $isDayOff = ($hasSchedule && !$hasDuty) || ($hasTimesheet && (int)($timesheet['is_rest_day'] ?? 0) === 1);
                      $hasPunch = $hasTimesheet && (trim((string)($timesheet['time_in'] ?? '')) !== '' || trim((string)($timesheet['time_out'] ?? '')) !== '');
                      $statusClass = '';
                      $statusText = '-';

                      if ($isOutside) {
                        $statusText = '';
                      } elseif ($isDayOff && !$hasPunch) {
                        $statusText = 'Day Off';
                        $statusClass = 'off';
                      } elseif ($isDayOff && $hasPunch) {
                        $statusText = 'Day Off Work';
                        $statusClass = 'warn';
                      } elseif ($hasTimesheet) {
                        $statusText = $statusLabel($timesheet['validation_status'] ?? '');
                        $statusClass = (string)($timesheet['validation_status'] ?? '') === 'valid' ? '' : 'bad';
                      } elseif ($hasDuty) {
                        $statusText = 'No Punch';
                        $statusClass = 'warn';
                      }
                    ?>
                    <td>
                      <div class="attendance-day-cell<?= $isOutside ? ' is-outside' : '' ?>">
                        <?php if ($statusText !== ''): ?>
                          <span class="attendance-day-status<?= $statusClass !== '' ? ' ' . e($statusClass) : '' ?>"><?= e($statusText) ?></span>
                        <?php endif; ?>

                        <?php if (!$isOutside && $hasTimesheet && $hasPunch): ?>
                          <div class="attendance-day-times">
                            In <?= e($fmtTime($timesheet['time_in'] ?? null)) ?><br>
                            Out <?= e($fmtTime($timesheet['time_out'] ?? null)) ?>
                          </div>
                          <div class="attendance-day-metrics">
                            Work <?= e($fmtMinutes((int)($timesheet['minutes_worked'] ?? 0))) ?>
                            <?php if ((int)($timesheet['minutes_ot'] ?? 0) > 0): ?>
                              <br>OT <?= e($fmtMinutes((int)($timesheet['minutes_ot'] ?? 0))) ?>
                            <?php endif; ?>
                            <?php if ((int)($timesheet['minutes_late'] ?? 0) > 0): ?>
                              <br>Late <?= e($fmtMinutes((int)($timesheet['minutes_late'] ?? 0))) ?>
                            <?php endif; ?>
                            <?php if ((int)($timesheet['minutes_ut'] ?? 0) > 0): ?>
                              <br>UT <?= e($fmtMinutes((int)($timesheet['minutes_ut'] ?? 0))) ?>
                            <?php endif; ?>
                          </div>
                        <?php elseif (!$isOutside && $isDayOff): ?>
                          <div class="attendance-day-times">Scheduled rest day</div>
                        <?php elseif (!$isOutside && $hasDuty): ?>
                          <div class="attendance-day-times">Scheduled duty</div>
                        <?php endif; ?>
                      </div>
                    </td>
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
