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
$statusSeverity = static function (?string $value): int {
  $value = strtolower(trim((string)$value));
  if ($value === 'valid') {
    return 10;
  }
  if ($value === 'ot_pending_approval') {
    return 20;
  }
  if ($value === '' || $value === 'pending') {
    return 30;
  }
  if (str_starts_with($value, 'invalid')) {
    return 50;
  }

  return 40;
};
$renderDutyCell = static function (?string $status): string {
  $status = trim((string)$status);
  if ($status === '') {
    return '-';
  }

  $lines = array_values(array_filter(array_map('trim', explode("\n", $status))));
  if ($lines === []) {
    return '-';
  }

  $html = '';
  foreach ($lines as $line) {
    $html .= '<div style="white-space:nowrap;">' . e($line) . '</div>';
  }

  return $html;
};
$dailyDutyStatusCache = [];
$buildDutyStatuses = static function (array $log) use (&$dailyDutyStatusCache, $fmtDuration): array {
  $empty = ['duty1' => null, 'duty2' => null, 'duty3' => null];

  $cacheKey = implode('|', [
    (string)($log['employee_no'] ?? ''),
    (string)($log['schedule_work_date'] ?? ''),
    substr((string)($log['log_time'] ?? ''), 0, 10),
    (string)($log['daily_log_times'] ?? ''),
    (string)($log['sched_first_duty_in'] ?? ''),
    (string)($log['sched_first_duty_out'] ?? ''),
    (string)($log['sched_second_duty_in'] ?? ''),
    (string)($log['sched_second_duty_out'] ?? ''),
    (string)($log['sched_overtime_in'] ?? ''),
    (string)($log['sched_overtime_out'] ?? ''),
  ]);

  if (array_key_exists($cacheKey, $dailyDutyStatusCache)) {
    return $dailyDutyStatusCache[$cacheKey];
  }

  $scheduleWorkDate = trim((string)($log['schedule_work_date'] ?? ''));
  $logDate = $scheduleWorkDate !== '' ? $scheduleWorkDate : substr((string)($log['log_time'] ?? ''), 0, 10);
  if ($logDate === '') {
    $dailyDutyStatusCache[$cacheKey] = $empty;
    return $empty;
  }

  $buildSegment = static function (string $date, ?string $startValue, ?string $endValue, string $key): ?array {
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
      'key' => $key,
      'start' => $startTs,
      'end' => $endTs,
      'minutes' => (int) round(($endTs - $startTs) / 60),
    ];
  };

  $firstIn = trim((string)($log['sched_first_duty_in'] ?? ''));
  $firstOut = trim((string)($log['sched_first_duty_out'] ?? ''));
  $secondIn = trim((string)($log['sched_second_duty_in'] ?? ''));
  $secondOut = trim((string)($log['sched_second_duty_out'] ?? ''));
  $otIn = trim((string)($log['sched_overtime_in'] ?? ''));
  $otOut = trim((string)($log['sched_overtime_out'] ?? ''));
  $usesSplitOvernightDuty = $firstIn !== '' && $firstOut === '' && $secondIn === '' && $secondOut !== '';

  if ($usesSplitOvernightDuty) {
    $segments = array_values(array_filter([
      $buildSegment($logDate, $firstIn, $secondOut, 'duty1'),
    ]));
  } else {
    $segments = array_values(array_filter([
      $buildSegment($logDate, $firstIn, $firstOut, 'duty1'),
      $buildSegment($logDate, $secondIn, $secondOut, 'duty2'),
    ]));
  }

  $otSegment = $buildSegment($logDate, $otIn, $otOut, 'duty3');
  if ($otSegment !== null) {
    $segments[] = $otSegment;
  }

  if ($segments === []) {
    $dailyDutyStatusCache[$cacheKey] = $empty;
    return $empty;
  }

  $dailyLogTimes = trim((string)($log['daily_log_times'] ?? ''));
  $rawLogTimes = $dailyLogTimes !== ''
    ? array_values(array_filter(array_map('trim', explode('|', $dailyLogTimes))))
    : [];

  $logTimestamps = [];
  foreach ($rawLogTimes as $rawLogTime) {
    $ts = strtotime($rawLogTime);
    if ($ts !== false) {
      $logTimestamps[] = $ts;
    }
  }

  if ($logTimestamps === []) {
    $dailyDutyStatusCache[$cacheKey] = $empty;
    return $empty;
  }

  sort($logTimestamps);
  usort($segments, static fn(array $a, array $b): int => (int)$a['start'] <=> (int)$b['start']);
  $attendanceCfg = Config::get('payroll.attendance', []);
  $beforeSeconds = max(0, (int)($attendanceCfg['in_window_before_minutes'] ?? 240)) * 60;
  $afterSeconds = max(0, (int)($attendanceCfg['out_window_after_minutes'] ?? 240)) * 60;
  $latestPunch = max($logTimestamps);
  $nowTs = time();
  $statuses = $empty;
  $pairedPunchesBySegment = [];

  if (count($segments) > 1) {
    $boundaries = [];
    foreach ($segments as $index => $segment) {
      $boundaries[] = [
        'segment' => $index,
        'kind' => 'in',
        'ts' => (int)$segment['start'],
      ];
      $boundaries[] = [
        'segment' => $index,
        'kind' => 'out',
        'ts' => (int)$segment['end'],
      ];
    }

    $assignedBoundaries = [];
    foreach (array_values(array_unique($logTimestamps)) as $timestamp) {
      $bestIndex = null;
      $bestDistance = null;

      foreach ($boundaries as $boundaryIndex => $boundary) {
        if (isset($assignedBoundaries[$boundaryIndex])) {
          continue;
        }

        $distance = abs($timestamp - (int)$boundary['ts']);
        if ($bestDistance === null || $distance < $bestDistance) {
          $bestDistance = $distance;
          $bestIndex = $boundaryIndex;
        }
      }

      if ($bestIndex !== null) {
        $assignedBoundaries[$bestIndex] = $timestamp;
      }
    }

    foreach ($boundaries as $boundaryIndex => $boundary) {
      if (!isset($assignedBoundaries[$boundaryIndex])) {
        continue;
      }

      $segmentIndex = (int)$boundary['segment'];
      $kind = (string)$boundary['kind'];
      $pairedPunchesBySegment[$segmentIndex][$kind] = $assignedBoundaries[$boundaryIndex];
    }
  }

  foreach ($segments as $index => $segment) {
    $windowStart = (int)$segment['start'] - $beforeSeconds;
    $windowEnd = (int)$segment['end'] + $afterSeconds;
    $previousEnd = $index > 0 ? (int)($segments[$index - 1]['end'] ?? 0) : 0;
    $nextStart = isset($segments[$index + 1]) ? (int)($segments[$index + 1]['start'] ?? 0) : 0;

    if ($previousEnd > 0) {
      $gapMidpoint = intdiv($previousEnd + (int)$segment['start'], 2);
      if ($windowStart <= $gapMidpoint) {
        $windowStart = $gapMidpoint + 1;
      }
    }

    if ($nextStart > 0) {
      $gapMidpoint = intdiv((int)$segment['end'] + $nextStart, 2);
      if ($windowEnd >= $gapMidpoint) {
        $windowEnd = $gapMidpoint;
      }
    }

    $segmentPunches = count($segments) > 1
      ? array_values($pairedPunchesBySegment[$index] ?? [])
      : array_values(array_filter(
        $logTimestamps,
        static fn(int $ts): bool => $ts >= $windowStart && $ts <= $windowEnd
      ));

    if ($segmentPunches === []) {
      if ($nowTs < (int)$segment['start']) {
        continue;
      }
      $statuses[$segment['key']] = 'Missed (' . $fmtDuration((int)$segment['minutes']) . ' scheduled)';
      continue;
    }

    $pairedPunches = count($segments) > 1 ? ($pairedPunchesBySegment[$index] ?? []) : [];
    $segmentFirst = count($segments) > 1
      ? (int)($pairedPunches['in'] ?? 0)
      : min($segmentPunches);
    $segmentLast = count($segments) > 1
      ? (int)($pairedPunches['out'] ?? 0)
      : max($segmentPunches);
    $inLabel = 'In: ' . ($segmentFirst > 0 ? date('h:i A', $segmentFirst) : '-');
    $outLabel = 'Out: ' . ($segmentLast > 0 && $segmentLast !== $segmentFirst ? date('h:i A', $segmentLast) : '-');

    $lines = [];

    if ($segmentFirst <= 0) {
      $lines[] = 'Missing in';
    } elseif ($segmentFirst > $segment['start']) {
      $lateMinutes = intdiv((int)($segmentFirst - $segment['start']), 60);
      if ($lateMinutes > 0) {
        $lines[] = 'Late ' . $fmtDuration($lateMinutes);
      }
    }

    $isOpenSegment = $segmentLast > 0
      && $latestPunch === $segmentLast
      && $nowTs > $segmentLast
      && $nowTs < (int)$segment['end'];

    if ($segmentLast <= 0) {
      $lines[] = 'Missing out';
    } elseif (!$isOpenSegment && $segmentLast < $segment['end']) {
      $remainingMinutes = intdiv((int)($segment['end'] - $segmentLast), 60);
      if ($remainingMinutes > 0) {
        $lines[] = 'Left early ' . $fmtDuration($remainingMinutes);
      }
    }

    if ($lines === []) {
      $lines[] = 'On time';
    }

    array_unshift($lines, $outLabel);
    array_unshift($lines, $inLabel);

    $statuses[$segment['key']] = implode("\n", $lines);
  }

  $dailyDutyStatusCache[$cacheKey] = $statuses;
  return $statuses;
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

<?php
  $logGroups = [];
  $logGroupOrder = [];
  foreach ($logs as $log) {
    $groupEmployeeNo = trim((string)($log['employee_no'] ?? ''));
    $groupWorkDate = trim((string)($log['schedule_work_date'] ?? ''));
    if ($groupWorkDate === '') {
      $groupWorkDate = substr((string)($log['log_time'] ?? ''), 0, 10);
    }
    $groupKey = ($groupEmployeeNo !== '' ? 'emp:' . $groupEmployeeNo : 'uid:' . trim((string)($log['biometrics_uid'] ?? ''))) . '|' . $groupWorkDate;

    if (!isset($logGroups[$groupKey])) {
      $logGroups[$groupKey] = [
        'log' => $log,
        'punches' => [],
      ];
      $logGroupOrder[] = $groupKey;
    }

    $logGroups[$groupKey]['punches'][] = $log;
  }
?>
<?php if (!empty($logs)): ?>
  <div class="attendance-log-wrap">
    <table class="table responsive-table">
      <thead>
        <tr>
          <th>Date</th>
          <th>Employee</th>
          <th>Employee No</th>
          <th>Device</th>
          <th>Status</th>
          <th>1st Duty</th>
          <th>2nd Duty</th>
          <th>3rd Duty</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($logGroupOrder as $groupKey): ?>
          <?php
            $group = $logGroups[$groupKey];
            $repLog = $group['log'];
            $punches = $group['punches'];
            usort($punches, static fn(array $a, array $b): int => strcmp((string)($a['log_time'] ?? ''), (string)($b['log_time'] ?? '')));
            foreach ($punches as $punch) {
              if (trim((string)($punch['schedule_work_date'] ?? '')) !== '') {
                $repLog = $punch;
                break;
              }
            }

            $firstName = trim((string)($repLog['first_name'] ?? ''));
            $lastName = trim((string)($repLog['last_name'] ?? ''));
            $employeeName = '';
            if ($lastName !== '' && $firstName !== '') {
              $employeeName = $lastName . ', ' . $firstName;
            } elseif ($lastName !== '') {
              $employeeName = $lastName;
            } elseif ($firstName !== '') {
              $employeeName = $firstName;
            }

            $shiftDate = trim((string)($repLog['schedule_work_date'] ?? ''));
            $dutyStatuses = $buildDutyStatuses($repLog);
          ?>
          <tr>
            <?php
              $displayDate = $shiftDate !== ''
                ? $fmtDate($shiftDate)
                : ($punches !== [] ? $fmtDate($punches[0]['log_time'] ?? null) : '-');
            ?>
            <td data-label="Date">
              <div style="white-space:nowrap;"><?= e($displayDate) ?></div>
            </td>
            <td data-label="Employee"><?= e($employeeName !== '' ? $employeeName : 'Unmapped UID') ?></td>
            <td data-label="Employee No"><?= e(($repLog['employee_no'] ?? '') !== '' ? (string)$repLog['employee_no'] : '-') ?></td>
            <?php
              $deviceLines = [];
              foreach ($punches as $punch) {
                $deviceLine = trim((string)($punch['device_name'] ?? ''));
                if ($deviceLine === '') {
                  $deviceLine = trim((string)($punch['device_ip'] ?? ''));
                }

                $buildingLine = trim((string)($punch['device_building_name'] ?? ''));
                $deviceHtml = e($deviceLine !== '' ? $deviceLine : '-');
                if ($buildingLine !== '') {
                  $deviceHtml .= ' <span class="small">(' . e($buildingLine) . ')</span>';
                }

                $deviceLines[$deviceHtml] = true;
              }

              $statusLines = [];
              $bestStatus = '';
              $bestStatusSeverity = -1;
              $groupHasOvertimeSchedule = false;
              foreach ($punches as $punch) {
                if (
                  trim((string)($punch['sched_overtime_in'] ?? '')) !== ''
                  && trim((string)($punch['sched_overtime_out'] ?? '')) !== ''
                ) {
                  $groupHasOvertimeSchedule = true;
                  break;
                }
              }

              foreach ($punches as $punch) {
                $punchStatus = trim((string)($punch['validation_status'] ?? ''));
                $punchTimesheetStatus = trim((string)($punch['timesheet_validation_status'] ?? ''));
                $punchShiftDate = trim((string)($punch['schedule_work_date'] ?? ''));
                if ($punchStatus === 'no_schedule' && $punchTimesheetStatus === 'valid' && $punchShiftDate !== '') {
                  $punchStatus = 'valid';
                }
                if ($punchStatus === 'invalid_no_overtime_approved' && !$groupHasOvertimeSchedule) {
                  $punchStatus = 'outside_schedule';
                }

                $severity = $statusSeverity($punchStatus);
                if ($severity >= $bestStatusSeverity) {
                  $bestStatus = $punchStatus;
                  $bestStatusSeverity = $severity;
                }
              }

              if ($bestStatusSeverity >= 0) {
                $statusLines[$fmtStatus($bestStatus)] = true;
              }
            ?>
            <td data-label="Device">
              <?php foreach (array_keys($deviceLines) as $deviceHtml): ?>
                <div style="white-space:nowrap;"><?= $deviceHtml ?></div>
              <?php endforeach; ?>
            </td>
            <td data-label="Status">
              <?php foreach (array_keys($statusLines) as $statusText): ?>
                <div style="white-space:nowrap;"><?= e($statusText) ?></div>
              <?php endforeach; ?>
            </td>
            <td data-label="1st Duty"><?= $renderDutyCell($dutyStatuses['duty1']) ?></td>
            <td data-label="2nd Duty"><?= $renderDutyCell($dutyStatuses['duty2']) ?></td>
            <td data-label="3rd Duty"><?= $renderDutyCell($dutyStatuses['duty3']) ?></td>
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
