<?php
use App\Core\CSRF;
use App\Core\Response;

$u = current_user();
$run = $run ?? [];
$approval = $approval ?? [];
$items = $items ?? [];
$summary = $summary ?? [];
$workflowTimeline = $workflowTimeline ?? [];
$nextActionLabel = $nextActionLabel ?? '';
$sourceAttendanceRows = $sourceAttendanceRows ?? [];
$sourceScheduleRows = $sourceScheduleRows ?? [];
$sourceAttendanceLogRows = $sourceAttendanceLogRows ?? [];
$sourceHolidays = $sourceHolidays ?? [];
$sourceOvertimeRows = $sourceOvertimeRows ?? [];
$sourceRelieverRows = $sourceRelieverRows ?? [];
$sourceDayOffRows = $sourceDayOffRows ?? [];
$sourceConnectionCounts = $sourceConnectionCounts ?? [];

$status = (string)($run['status'] ?? 'draft');
$workflowStage = (string)($run['workflow_stage'] ?? 'draft');
$workflowLabel = (string)($run['workflow_label'] ?? ucfirst(str_replace('_', ' ', $workflowStage)));
$isReleased = $status === 'treasury_released';
$hasInvoice = !empty($run['invoice_path']) && !empty($run['invoice_uploaded_at']);
$hasPaymentProof = !empty($run['payment_proof_path']) && !empty($run['payment_uploaded_at']);
$invoiceUrl = $hasInvoice ? Response::url((string)$run['invoice_path']) : '';
$paymentProofUrl = $hasPaymentProof ? Response::url((string)$run['payment_proof_path']) : '';
$invoiceName = trim((string)($run['invoice_original_name'] ?? '')) !== '' ? (string)$run['invoice_original_name'] : 'Invoice file';
$paymentProofName = trim((string)($run['payment_proof_original_name'] ?? '')) !== '' ? (string)$run['payment_proof_original_name'] : 'Payment proof';

$canSubmit =
  is_role('agency') &&
  $status === 'draft';

$canFinanceApprove =
  is_role('finance') &&
  in_array($status, ['agency_submitted', 'operation_approved'], true) &&
  !empty($approval['submitted_at']) &&
  empty($approval['finance_ack_at']);

$canBuHeadApprove =
  is_role('bu_head', 'security_head') &&
  $status === 'finance_approved' &&
  !empty($approval['finance_ack_at']) &&
  empty($approval['bu_head_received_at']);

$canUploadInvoice =
  is_role('agency') &&
  $status === 'bu_head_approved' &&
  empty($approval['finalized_at']);

$canTreasuryRelease =
  is_role('treasury') &&
  $status === 'bu_head_approved' &&
  !empty($approval['bu_head_received_at']) &&
  empty($approval['finalized_at']) &&
  $hasInvoice;

$stageOrder = [
  'draft' => 0,
  'agency_submitted' => 1,
  'finance_approved' => 2,
  'bu_head_approved' => 3,
  'treasury_released' => 4,
  'operation_approved' => 1,
];

$stagePercentMap = [
  'draft' => 10,
  'agency_submitted' => 32,
  'finance_approved' => 58,
  'bu_head_approved' => 80,
  'treasury_released' => 100,
  'operation_approved' => 32,
];

$currentStageRank = $stageOrder[$workflowStage] ?? 0;
$currentStagePercent = $stagePercentMap[$workflowStage] ?? 8;

$fmt = static function ($value): string {
  return number_format((float)$value, 2);
};

$fmtRate = static function ($value): string {
  return number_format((float)$value, 4);
};

$fmtHours = static function ($minutes): string {
  $hours = max(0, (int)$minutes) / 60.0;
  return rtrim(rtrim(number_format($hours, 2, '.', ''), '0'), '.');
};

$decodePayrollCalculation = static function (array $item): array {
  $value = $item['calculation_data'] ?? null;
  if (is_array($value)) {
    return $value;
  }

  if (!is_string($value) || trim($value) === '') {
    return [];
  }

  $decoded = json_decode($value, true);
  return is_array($decoded) ? $decoded : [];
};

$payrollComponentLabels = [
  'regular' => 'Regular',
  'regular_ot' => 'Regular OT',
  'holiday' => 'Regular Holiday',
  'holiday_ot' => 'Holiday OT',
  'special_holiday' => 'Special Holiday',
  'special_holiday_ot' => 'Special Holiday OT',
  'sunday' => 'Sunday / Rest Day',
  'sunday_ot' => 'Sunday OT',
  'night_diff' => 'Night Differential',
];

$employeeCount = (int)($summary['employees'] ?? count($items));
$totalAmount = (float)($summary['total_amount'] ?? 0);
$totalGross = (float)($summary['gross'] ?? 0);
$totalHours = (float)($summary['hours'] ?? 0);
$totalDays = (int)($summary['days'] ?? 0);
$totalLate = (int)($summary['late_min'] ?? 0);
$totalUT = (int)($summary['ut_min'] ?? 0);
$totalOT = (int)($summary['ot_min'] ?? 0);
$totalND = (int)($summary['nd_min'] ?? 0);

$hasWorkflowAction =
  $canSubmit ||
  $canFinanceApprove ||
  $canBuHeadApprove ||
  $canTreasuryRelease;

$sourceQuery = [
  'from' => (string)($run['cutoff_start'] ?? ''),
  'to' => (string)($run['cutoff_end'] ?? ''),
  'agency_id' => (string)(int)($run['agency_id'] ?? 0),
  'building_id' => (string)(int)($run['building_id'] ?? 0),
];
$sourceQuery = array_filter($sourceQuery, static fn(string $value): bool => $value !== '' && $value !== '0');
$attendanceSourceUrl = Response::url('/attendance') . '?' . http_build_query($sourceQuery);
$scheduleSourceUrl = Response::url('/timekeeping') . '?' . http_build_query($sourceQuery);
$canViewSourceAttendance = is_role('admin', 'operation', 'agency', 'finance', 'bu_head', 'treasury', 'security_head');
$canOpenSourcePages = is_role('admin', 'operation', 'agency', 'bu_head', 'security_head');

$fmtSourceDate = static function (?string $value): string {
  $value = trim((string)$value);
  if ($value === '') {
    return '-';
  }

  $ts = strtotime($value);
  return $ts ? date('M d, Y', $ts) : $value;
};

$fmtSourceTime = static function (?string $value): string {
  $value = trim((string)$value);
  if ($value === '') {
    return '-';
  }

  $ts = strtotime($value);
  return $ts ? date('h:i A', $ts) : $value;
};

$fmtSourceMinutes = static function ($value): string {
  return number_format(max(0, (int)$value));
};

$sourceEmployeeName = static function (array $row): string {
  $lastName = trim((string)($row['last_name'] ?? ''));
  $firstName = trim((string)($row['first_name'] ?? ''));
  $name = trim($lastName . ($lastName !== '' && $firstName !== '' ? ', ' : '') . $firstName);
  return $name !== '' ? $name : 'Employee #' . (string)($row['employee_id'] ?? '-');
};

$sourceText = static function ($value): string {
  $value = trim((string)$value);
  return $value !== '' ? $value : '-';
};

$sourceStatusLabel = static function ($value): string {
  $value = trim((string)$value);
  return $value !== '' ? ucwords(str_replace('_', ' ', $value)) : '-';
};

$sourceTimeRange = static function ($start, $end) use ($fmtSourceTime): string {
  $startLabel = $fmtSourceTime($start);
  $endLabel = $fmtSourceTime($end);
  if ($startLabel === '-' && $endLabel === '-') {
    return '-';
  }

  return $startLabel . ' - ' . $endLabel;
};

$sourceDayType = static function (array $row): string {
  $labels = [];
  $holidayType = trim((string)($row['holiday_type'] ?? ''));
  if ($holidayType === 'regular') {
    $labels[] = 'Regular Holiday';
  } elseif ($holidayType === 'special') {
    $labels[] = 'Special Holiday';
  }

  if ((int)($row['is_rest_day'] ?? 0) === 1) {
    $labels[] = 'Rest Day';
  }

  return !empty($labels) ? implode(' / ', $labels) : 'Regular Day';
};

$relatedSourceCount =
  count($sourceHolidays)
  + count($sourceOvertimeRows)
  + count($sourceRelieverRows)
  + count($sourceDayOffRows);
$connectedSourceCount =
  count($sourceAttendanceRows)
  + count($sourceScheduleRows)
  + $relatedSourceCount;

$sourceCompareKey = static function (array $row): string {
  $date = trim((string)($row['work_date'] ?? ''));
  $employeeId = (int)($row['employee_id'] ?? 0);
  $employeeNo = trim((string)($row['employee_no'] ?? ''));
  $employeeKey = $employeeId > 0 ? 'id:' . $employeeId : 'no:' . $employeeNo;

  return $date . '|' . $employeeKey;
};

$sourceCompactSchedule = static function (array $row) use ($sourceTimeRange): string {
  $firstDuty = $sourceTimeRange($row['first_duty_in'] ?? null, $row['first_duty_out'] ?? null);
  $secondDuty = $sourceTimeRange($row['second_duty_in'] ?? null, $row['second_duty_out'] ?? null);
  $parts = array_values(array_filter([$firstDuty, $secondDuty], static fn(string $value): bool => $value !== '-'));

  return !empty($parts) ? implode(' / ', $parts) : 'No Duty';
};

$sourceCompactOvertime = static function (array $row) use ($sourceTimeRange): string {
  return $sourceTimeRange($row['overtime_in'] ?? null, $row['overtime_out'] ?? null);
};

$sourceLogPunchesByKey = [];
foreach ($sourceAttendanceLogRows as $logRow) {
  $employeeId = (int)($logRow['employee_id'] ?? 0);
  $workDate = trim((string)($logRow['schedule_work_date'] ?? ''));
  if ($workDate === '') {
    $logTime = trim((string)($logRow['log_time'] ?? ''));
    $workDate = $logTime !== '' ? substr($logTime, 0, 10) : '';
  }
  if ($employeeId <= 0 || $workDate === '') {
    continue;
  }

  $key = $workDate . '|id:' . $employeeId;
  if (!isset($sourceLogPunchesByKey[$key])) {
    $sourceLogPunchesByKey[$key] = [];
  }

  $dailyLogTimes = trim((string)($logRow['daily_log_times'] ?? ''));
  $logTimes = $dailyLogTimes !== ''
    ? array_filter(array_map('trim', explode('|', $dailyLogTimes)))
    : [trim((string)($logRow['log_time'] ?? ''))];

  foreach ($logTimes as $logTime) {
    $ts = strtotime((string)$logTime);
    if ($ts !== false) {
      $sourceLogPunchesByKey[$key][$ts] = date('Y-m-d H:i:s', $ts);
    }
  }
}

foreach ($sourceLogPunchesByKey as $key => $punches) {
  ksort($punches);
  $sourceLogPunchesByKey[$key] = array_values($punches);
}

$sourceScheduleSegments = static function (array $row): array {
  $segments = [];
  foreach ([
    ['first_duty_in', 'first_duty_out'],
    ['second_duty_in', 'second_duty_out'],
    ['overtime_in', 'overtime_out'],
  ] as $pair) {
    $start = trim((string)($row[$pair[0]] ?? ''));
    $end = trim((string)($row[$pair[1]] ?? ''));
    if ($start !== '' || $end !== '') {
      $segments[] = ['start' => $start, 'end' => $end];
    }
  }
  return $segments;
};

$sourceTimestampForScheduleTime = static function (string $workDate, string $time): int {
  $ts = strtotime($workDate . ' ' . $time);
  return $ts !== false ? $ts : 0;
};

$sourceOrdinalLabel = static function (int $index): string {
  return match ($index) {
    0 => '1st',
    1 => '2nd',
    2 => '3rd',
    default => (string)($index + 1) . 'th',
  };
};

$sourceAttendancePairLines = static function (int $index, int $inTs, int $outTs) use ($fmtSourceTime, $sourceOrdinalLabel): array {
  $label = $sourceOrdinalLabel($index);
  $lines = [
    $label . ' In: ' . ($inTs > 0 ? $fmtSourceTime(date('Y-m-d H:i:s', $inTs)) : '-'),
    $label . ' Out: ' . ($outTs > 0 ? $fmtSourceTime(date('Y-m-d H:i:s', $outTs)) : '-'),
  ];

  if ($inTs <= 0) {
    $lines[] = 'Missing in';
  }
  if ($outTs <= 0) {
    $lines[] = 'Missing out';
  }

  return $lines;
};

$sourceAttendanceFromTimesheet = static function ($start, $end) use ($sourceAttendancePairLines): string {
  $startTs = strtotime((string)$start);
  $endTs = strtotime((string)$end);
  if ($startTs === false && $endTs === false) {
    return '-';
  }

  return implode("\n", $sourceAttendancePairLines(
    0,
    $startTs !== false ? $startTs : 0,
    $endTs !== false ? $endTs : 0
  ));
};

$sourceAttendanceFromPunches = static function (array $scheduleRow, array $punches) use ($sourceScheduleSegments, $sourceTimestampForScheduleTime, $sourceAttendancePairLines): string {
  if (empty($punches)) {
    return '-';
  }

  $workDate = trim((string)($scheduleRow['work_date'] ?? ''));
  $punchTs = [];
  foreach ($punches as $punch) {
    $ts = strtotime((string)$punch);
    if ($ts !== false) {
      $minuteTs = $ts - (int)date('s', $ts);
      $punchTs[$minuteTs] = $minuteTs;
    }
  }
  $punchTs = array_values($punchTs);
  sort($punchTs);

  $segments = $sourceScheduleSegments($scheduleRow);
  if ($workDate === '' || empty($segments) || count($segments) === 1) {
    if (empty($punchTs)) {
      return '-';
    }

    $lines = [];
    $pairs = array_chunk($punchTs, 2);
    foreach ($pairs as $index => $pair) {
      $lines = array_merge($lines, $sourceAttendancePairLines($index, (int)($pair[0] ?? 0), (int)($pair[1] ?? 0)));
    }
    return implode("\n", $lines);
  }

  $segmentSlots = [];
  foreach ($segments as $index => $segment) {
    $startTs = $sourceTimestampForScheduleTime($workDate, (string)($segment['start'] ?? ''));
    $endTs = $sourceTimestampForScheduleTime($workDate, (string)($segment['end'] ?? ''));
    if ($startTs > 0 && $endTs > 0 && $endTs <= $startTs) {
      $endTs = strtotime('+1 day', $endTs) ?: $endTs;
    }

    $prevEnd = $index > 0 ? ($segmentSlots[$index - 1]['end_ts'] ?? 0) : 0;
    $nextStart = 0;
    if (isset($segments[$index + 1])) {
      $nextStart = $sourceTimestampForScheduleTime($workDate, (string)($segments[$index + 1]['start'] ?? ''));
      if ($nextStart > 0 && $startTs > 0 && $nextStart <= $startTs) {
        $nextStart = strtotime('+1 day', $nextStart) ?: $nextStart;
      }
    }

    $windowStart = $startTs > 0 ? $startTs - 14400 : 0;
    if ($prevEnd > 0 && $startTs > 0) {
      $windowStart = max($windowStart, intdiv($prevEnd + $startTs, 2));
    }

    $windowEnd = $endTs > 0 ? $endTs + 14400 : PHP_INT_MAX;
    if ($nextStart > 0 && $endTs > 0) {
      $windowEnd = min($windowEnd, intdiv($endTs + $nextStart, 2));
    }

    $segmentSlots[$index] = [
      'start_ts' => $startTs,
      'end_ts' => $endTs,
      'window_start' => $windowStart,
      'window_end' => $windowEnd,
      'in' => 0,
      'out' => 0,
    ];
  }

  foreach ($punchTs as $ts) {
    foreach ($segmentSlots as $index => $slot) {
      if ($ts < (int)$slot['window_start'] || $ts > (int)$slot['window_end']) {
        continue;
      }

      $startTs = (int)$slot['start_ts'];
      $endTs = (int)$slot['end_ts'];
      $assignToOut = $endTs > 0 && ($startTs <= 0 || abs($ts - $endTs) < abs($ts - $startTs));
      if ($assignToOut) {
        $segmentSlots[$index]['out'] = (int)$ts;
      } else {
        $segmentSlots[$index]['in'] = (int)$ts;
      }
      break;
    }
  }

  $lines = [];
  foreach ($segmentSlots as $index => $slot) {
    $inTs = (int)($slot['in'] ?? 0);
    $outTs = (int)($slot['out'] ?? 0);
    if ($inTs <= 0 && $outTs <= 0) {
      continue;
    }

    $lines = array_merge($lines, $sourceAttendancePairLines($index, $inTs, $outTs));
  }

  return !empty($lines) ? implode("\n", $lines) : '-';
};

$sourcePayableMinutesFromPunches = static function (array $scheduleRow, array $punches) use ($sourceScheduleSegments, $sourceTimestampForScheduleTime): ?int {
  if (empty($punches)) {
    return null;
  }

  $workDate = trim((string)($scheduleRow['work_date'] ?? ''));
  $punchTs = [];
  foreach ($punches as $punch) {
    $ts = strtotime((string)$punch);
    if ($ts !== false) {
      $minuteTs = $ts - (int)date('s', $ts);
      $punchTs[$minuteTs] = $minuteTs;
    }
  }
  $punchTs = array_values($punchTs);
  sort($punchTs);
  if ($workDate === '' || empty($punchTs)) {
    return null;
  }

  $segments = $sourceScheduleSegments($scheduleRow);
  if (empty($segments)) {
    return null;
  }

  if (count($segments) === 1) {
    $segment = $segments[0];
    $segmentStart = $sourceTimestampForScheduleTime($workDate, (string)($segment['start'] ?? ''));
    $segmentEnd = $sourceTimestampForScheduleTime($workDate, (string)($segment['end'] ?? ''));
    if ($segmentStart > 0 && $segmentEnd > 0 && $segmentEnd <= $segmentStart) {
      $segmentEnd = strtotime('+1 day', $segmentEnd) ?: $segmentEnd;
    }
    if ($segmentStart <= 0 || $segmentEnd <= $segmentStart) {
      return null;
    }

    $minutes = 0;
    foreach (array_chunk($punchTs, 2) as $pair) {
      $inTs = (int)($pair[0] ?? 0);
      $outTs = (int)($pair[1] ?? 0);
      if ($inTs <= 0 || $outTs <= 0 || $outTs <= $inTs) {
        continue;
      }
      $start = max($inTs, $segmentStart);
      $end = min($outTs, $segmentEnd);
      if ($end > $start) {
        $minutes += intdiv($end - $start, 60);
      }
    }

    return $minutes;
  }

  $segmentSlots = [];
  foreach ($segments as $index => $segment) {
    $startTs = $sourceTimestampForScheduleTime($workDate, (string)($segment['start'] ?? ''));
    $endTs = $sourceTimestampForScheduleTime($workDate, (string)($segment['end'] ?? ''));
    if ($startTs > 0 && $endTs > 0 && $endTs <= $startTs) {
      $endTs = strtotime('+1 day', $endTs) ?: $endTs;
    }

    $prevEnd = $index > 0 ? ($segmentSlots[$index - 1]['end_ts'] ?? 0) : 0;
    $nextStart = 0;
    if (isset($segments[$index + 1])) {
      $nextStart = $sourceTimestampForScheduleTime($workDate, (string)($segments[$index + 1]['start'] ?? ''));
      if ($nextStart > 0 && $startTs > 0 && $nextStart <= $startTs) {
        $nextStart = strtotime('+1 day', $nextStart) ?: $nextStart;
      }
    }

    $windowStart = $startTs > 0 ? $startTs - 14400 : 0;
    if ($prevEnd > 0 && $startTs > 0) {
      $windowStart = max($windowStart, intdiv($prevEnd + $startTs, 2));
    }

    $windowEnd = $endTs > 0 ? $endTs + 14400 : PHP_INT_MAX;
    if ($nextStart > 0 && $endTs > 0) {
      $windowEnd = min($windowEnd, intdiv($endTs + $nextStart, 2));
    }

    $segmentSlots[$index] = [
      'start_ts' => $startTs,
      'end_ts' => $endTs,
      'window_start' => $windowStart,
      'window_end' => $windowEnd,
      'in' => 0,
      'out' => 0,
    ];
  }

  foreach ($punchTs as $ts) {
    foreach ($segmentSlots as $index => $slot) {
      if ($ts < (int)$slot['window_start'] || $ts > (int)$slot['window_end']) {
        continue;
      }

      $startTs = (int)$slot['start_ts'];
      $endTs = (int)$slot['end_ts'];
      $assignToOut = $endTs > 0 && ($startTs <= 0 || abs($ts - $endTs) < abs($ts - $startTs));
      if ($assignToOut) {
        $segmentSlots[$index]['out'] = (int)$ts;
      } else {
        $segmentSlots[$index]['in'] = (int)$ts;
      }
      break;
    }
  }

  $minutes = 0;
  foreach ($segmentSlots as $slot) {
    $inTs = (int)($slot['in'] ?? 0);
    $outTs = (int)($slot['out'] ?? 0);
    $segmentStart = (int)($slot['start_ts'] ?? 0);
    $segmentEnd = (int)($slot['end_ts'] ?? 0);
    if ($inTs <= 0 || $outTs <= 0 || $outTs <= $inTs || $segmentStart <= 0 || $segmentEnd <= $segmentStart) {
      continue;
    }

    $start = max($inTs, $segmentStart);
    $end = min($outTs, $segmentEnd);
    if ($end > $start) {
      $minutes += intdiv($end - $start, 60);
    }
  }

  return $minutes;
};

$sourceFormatDuration = static function (int $minutes): string {
  $minutes = max(0, $minutes);
  $hours = intdiv($minutes, 60);
  $mins = $minutes % 60;

  if ($hours > 0 && $mins > 0) {
    return $hours . 'h ' . $mins . 'm';
  }
  if ($hours > 0) {
    return $hours . 'h';
  }
  return $mins . 'm';
};

$payrollItemsByEmployee = [];
foreach ($items as $itemRow) {
  $employeeId = (int)($itemRow['employee_id'] ?? 0);
  if ($employeeId > 0) {
    $payrollItemsByEmployee[$employeeId] = $itemRow;
  }
}

$sourcePayrollRatesByPosition = [];
$sourceRatesForPosition = static function ($position) use (&$sourcePayrollRatesByPosition): ?array {
  $position = trim((string)$position);
  if ($position === '') {
    return null;
  }

  if (!array_key_exists($position, $sourcePayrollRatesByPosition)) {
    $sourcePayrollRatesByPosition[$position] = \App\Services\PayrollCalculator::getRatesForPosition($position);
  }

  return is_array($sourcePayrollRatesByPosition[$position]) ? $sourcePayrollRatesByPosition[$position] : null;
};

$sourcePayableMinutesByKey = [];
foreach ($sourceScheduleRows as $row) {
  $key = $sourceCompareKey($row);
  $minutes = $sourcePayableMinutesFromPunches($row, $sourceLogPunchesByKey[$key] ?? []);
  if ($minutes !== null) {
    $sourcePayableMinutesByKey[$key] = $minutes;
  }
}

$dailyPaymentStatsByEmployee = [];
foreach ($sourceAttendanceRows as $row) {
  $employeeId = (int)($row['employee_id'] ?? 0);
  if ($employeeId <= 0) {
    continue;
  }

  if (!isset($dailyPaymentStatsByEmployee[$employeeId])) {
    $dailyPaymentStatsByEmployee[$employeeId] = [
      'worked_days' => 0,
      'base_minutes' => 0,
      'holiday_minutes' => 0,
      'ot_minutes' => 0,
      'nd_minutes' => 0,
    ];
  }

  $key = $sourceCompareKey($row);
  $workedMinutes = array_key_exists($key, $sourcePayableMinutesByKey)
    ? max(0, (int)$sourcePayableMinutesByKey[$key])
    : max(0, (int)($row['minutes_worked'] ?? 0));
  $otMinutes = max(0, (int)($row['minutes_ot'] ?? 0));
  $baseMinutes = max(0, $workedMinutes - min($workedMinutes, $otMinutes));
  $holidayType = trim((string)($row['holiday_type'] ?? ''));
  if ($workedMinutes > 0) {
    $dailyPaymentStatsByEmployee[$employeeId]['worked_days']++;
  }
  if (in_array($holidayType, ['regular', 'special'], true)) {
    $dailyPaymentStatsByEmployee[$employeeId]['holiday_minutes'] += $baseMinutes;
  } else {
    $dailyPaymentStatsByEmployee[$employeeId]['base_minutes'] += $baseMinutes;
  }
  $dailyPaymentStatsByEmployee[$employeeId]['ot_minutes'] += $otMinutes;
  $dailyPaymentStatsByEmployee[$employeeId]['nd_minutes'] += max(0, (int)($row['minutes_nd'] ?? 0));
}

$sourceDailyPaymentBreakdown = static function (array $row) use ($payrollItemsByEmployee, $dailyPaymentStatsByEmployee, $sourcePayableMinutesByKey, $sourceCompareKey, $sourceFormatDuration, $sourceRatesForPosition): array {
  $employeeId = (int)($row['employee_id'] ?? 0);
  $item = $employeeId > 0 ? ($payrollItemsByEmployee[$employeeId] ?? null) : null;
  if (!$item) {
    return [
      'has_payment' => false,
      'payable_minutes' => 0,
      'payable_time' => '0m',
      'base' => 0.0,
      'holiday' => 0.0,
      'ot' => 0.0,
      'nd' => 0.0,
      'fee_tax' => 0.0,
      'adjustments' => 0.0,
      'gross' => 0.0,
    ];
  }

  $stats = $dailyPaymentStatsByEmployee[$employeeId] ?? [];
  $key = $sourceCompareKey($row);
  $workedMinutes = array_key_exists($key, $sourcePayableMinutesByKey)
    ? max(0, (int)$sourcePayableMinutesByKey[$key])
    : max(0, (int)($row['minutes_worked'] ?? 0));
  $otMinutes = max(0, (int)($row['minutes_ot'] ?? 0));
  $ndMinutes = max(0, (int)($row['minutes_nd'] ?? 0));
  $holidayType = trim((string)($row['holiday_type'] ?? ''));
  $baseMinutes = max(0, $workedMinutes - min($workedMinutes, $otMinutes));
  $base = 0.0;
  if (!in_array($holidayType, ['regular', 'special'], true)) {
    $rates = $sourceRatesForPosition($item['position'] ?? '');
    $hourlyRate = max(0.0, (float)($rates['hourly_rate'] ?? 0));
    $regularMultiplier = max(0.0, (float)($rates['regular'] ?? 1));
    if ($hourlyRate > 0) {
      $base = $hourlyRate * ($baseMinutes / 60.0) * $regularMultiplier;
    } else {
      $baseTotalMinutes = max(1, (int)($stats['base_minutes'] ?? 0));
      $base = (float)($item['base_pay'] ?? 0) * ($baseMinutes / $baseTotalMinutes);
    }
  }
  $holiday = 0.0;
  if (in_array($holidayType, ['regular', 'special'], true)) {
    $holidayMinutes = max(1, (int)($stats['holiday_minutes'] ?? 0));
    $holiday = (float)($item['holiday_pay'] ?? 0) * ($baseMinutes / $holidayMinutes);
  }
  $otTotalMinutes = max(1, (int)($item['ot_minutes'] ?? 0), (int)($stats['ot_minutes'] ?? 0));
  $ndTotalMinutes = max(1, (int)($item['nd_minutes'] ?? 0), (int)($stats['nd_minutes'] ?? 0));
  $ot = (float)($item['ot_pay'] ?? 0) * ($otMinutes / $otTotalMinutes);
  $nd = (float)($item['nd_pay'] ?? 0) * ($ndMinutes / $ndTotalMinutes);
  $subtotal = $base + $holiday + $ot + $nd;
  $cutoffSubtotal = max(0.01, (float)($item['subtotal_pay'] ?? 0));
  $share = $subtotal > 0 ? min(1.0, $subtotal / $cutoffSubtotal) : 0.0;
  $feeTax = (
    (float)($item['admin_fee'] ?? 0)
    + (float)($item['vat_amount'] ?? 0)
    - (float)($item['withholding_tax'] ?? 0)
  ) * $share;
  $adjustments = (float)($item['adjustments'] ?? 0) * $share;
  $gross = max(0.0, $subtotal + $feeTax + $adjustments);

  return [
    'has_payment' => true,
    'payable_minutes' => $workedMinutes,
    'payable_time' => $sourceFormatDuration($workedMinutes),
    'base' => round($base, 2),
    'holiday' => round($holiday, 2),
    'ot' => round($ot, 2),
    'nd' => round($nd, 2),
    'fee_tax' => round($feeTax, 2),
    'adjustments' => round($adjustments, 2),
    'gross' => round($gross, 2),
  ];
};

$sourceComparisonRows = [];
foreach ($sourceScheduleRows as $row) {
  $key = $sourceCompareKey($row);
  $logAttendance = $sourceAttendanceFromPunches($row, $sourceLogPunchesByKey[$key] ?? []);
  if (!isset($sourceComparisonRows[$key])) {
    $sourceComparisonRows[$key] = [
      'sort_date' => trim((string)($row['work_date'] ?? '')),
      'sort_employee' => $sourceEmployeeName($row),
      'date' => $fmtSourceDate((string)($row['work_date'] ?? '')),
      'employee' => $sourceEmployeeName($row),
      'employee_no' => $sourceText($row['employee_no'] ?? ''),
      'attendance' => $logAttendance,
      'schedule' => '-',
      'scheduled_ot' => '-',
      'payment_breakdown' => ['has_payment' => false],
      'has_schedule' => true,
    ];
  }

  $sourceComparisonRows[$key]['schedule'] = $sourceCompactSchedule($row);
  $sourceComparisonRows[$key]['scheduled_ot'] = $sourceCompactOvertime($row);
  if (($sourceComparisonRows[$key]['attendance'] ?? '-') === '-' && $logAttendance !== '-') {
    $sourceComparisonRows[$key]['attendance'] = $logAttendance;
  }
  $sourceComparisonRows[$key]['has_schedule'] = true;
}

foreach ($sourceAttendanceRows as $row) {
  $key = $sourceCompareKey($row);
  if (!isset($sourceComparisonRows[$key])) {
    $sourceComparisonRows[$key] = [
      'sort_date' => trim((string)($row['work_date'] ?? '')),
      'sort_employee' => $sourceEmployeeName($row),
      'date' => $fmtSourceDate((string)($row['work_date'] ?? '')),
      'employee' => $sourceEmployeeName($row),
      'employee_no' => $sourceText($row['employee_no'] ?? ''),
      'attendance' => '-',
      'schedule' => '-',
      'scheduled_ot' => '-',
      'payment_breakdown' => ['has_payment' => false],
      'has_schedule' => false,
    ];
  }

  $timesheetAttendance = $sourceAttendanceFromTimesheet($row['time_in'] ?? null, $row['time_out'] ?? null);
  if (($sourceComparisonRows[$key]['attendance'] ?? '-') === '-' && $timesheetAttendance !== '-') {
    $sourceComparisonRows[$key]['attendance'] = $timesheetAttendance;
  }
  $sourceComparisonRows[$key]['payment_breakdown'] = $sourceDailyPaymentBreakdown($row);
}

$sourceComparisonRows = array_values($sourceComparisonRows);
usort($sourceComparisonRows, static function (array $a, array $b): int {
  $dateA = strtotime((string)($a['sort_date'] ?? '')) ?: 0;
  $dateB = strtotime((string)($b['sort_date'] ?? '')) ?: 0;
  if ($dateA === $dateB) {
    return strcasecmp((string)($a['sort_employee'] ?? ''), (string)($b['sort_employee'] ?? ''));
  }

  return $dateA <=> $dateB;
});
?>

<style>
  .payroll-source-modal .modal{
    max-width:min(1420px, calc(100vw - 36px));
  }

  .payroll-source-modal .modal-body{
    padding:16px;
    overflow:auto;
  }

  .payroll-source-meta{
    display:flex;
    gap:8px;
    flex-wrap:wrap;
    margin:0 0 12px;
  }

  .payroll-source-meta .badge{
    background:#f8fafc;
  }

  .payroll-source-empty{
    padding:18px;
    text-align:center;
    border:1px dashed #cbd5e1;
    border-radius:12px;
    background:#f8fafc;
  }

  .payroll-source-summary{
    display:grid;
    grid-template-columns:repeat(auto-fit, minmax(140px, 1fr));
    gap:10px;
    margin:0 0 14px;
  }

  .payroll-source-summary-item{
    border:1px solid #dbe4f0;
    border-radius:8px;
    background:#f8fafc;
    padding:10px 12px;
  }

  .payroll-source-summary-item strong{
    display:block;
    font-size:1.3rem;
    line-height:1.1;
    margin-bottom:4px;
  }

  .payroll-source-section{
    margin-top:18px;
  }

  .payroll-source-section h4{
    margin:0 0 8px;
  }

  .payroll-source-section .payroll-source-empty{
    padding:12px;
    text-align:left;
    border-radius:8px;
  }

  .payroll-compare-employee{
    display:flex;
    flex-direction:column;
    gap:2px;
  }

  .payroll-compare-employee .small{
    font-size:.78rem;
  }

  .payroll-compare-attendance{
    white-space:pre-line;
    line-height:1.55;
  }

  .payroll-payment-breakdown{
    min-width:190px;
    display:grid;
    gap:4px;
    font-size:.82rem;
    color:#334155;
  }

  .payroll-payment-breakdown-row{
    display:flex;
    justify-content:space-between;
    gap:12px;
    white-space:nowrap;
  }

  .payroll-payment-breakdown-row span:first-child{
    color:#64748b;
  }

  .payroll-payment-breakdown-row strong{
    color:#0f172a;
  }

  .payroll-computation{
    margin-top:7px;
    min-width:290px;
  }

  .payroll-computation summary{
    cursor:pointer;
    color:#0b45c6;
    font-weight:700;
    font-size:.78rem;
  }

  .payroll-computation-panel{
    margin-top:7px;
    padding:9px 10px;
    border:1px solid #dbe4f0;
    border-radius:9px;
    background:#f8fafc;
    display:grid;
    gap:8px;
    color:#334155;
    font-size:.78rem;
    line-height:1.4;
  }

  .payroll-computation-position{
    padding-bottom:8px;
    border-bottom:1px solid #e2e8f0;
  }

  .payroll-computation-position:last-child{
    padding-bottom:0;
    border-bottom:0;
  }

  .payroll-computation-formula{
    display:flex;
    justify-content:space-between;
    gap:12px;
  }

  .payroll-computation-formula strong{
    color:#0f172a;
    white-space:nowrap;
  }
</style>

<h1>Payroll Voucher #<?= e((string)$run['id']) ?></h1>

<div class="card" style="margin-bottom:14px;">
  <div style="display:flex; justify-content:space-between; gap:12px; align-items:flex-start; flex-wrap:wrap;">
    <div>
      <div class="small" style="opacity:.8;">Agency: <b><?= e($run['agency_name'] ?? '-') ?></b></div>
      <div class="small" style="opacity:.8;">Building: <b><?= e($run['building_name'] ?? '-') ?></b></div>
      <div class="small" style="opacity:.8;">Cutoff: <b><?= e($run['cutoff_start'] ?? '-') ?> → <?= e($run['cutoff_end'] ?? '-') ?></b></div>
      <div style="margin-top:8px; display:flex; gap:8px; flex-wrap:wrap;">
        <span class="badge"><?= e($status) ?></span>
        <span class="badge"><?= e($workflowLabel) ?></span>
      </div>
    </div>

    <div style="min-width:260px; flex:1; max-width:420px;">
      <div class="small" style="margin-bottom:6px;">Workflow Progress</div>
      <div style="height:10px; background:#eef2f7; border-radius:999px; overflow:hidden;">
        <div style="height:100%; width:<?= e((string)$currentStagePercent) ?>%; background:#2563eb;"></div>
      </div>
      <div class="small" style="margin-top:8px;">
        <?= e((string)$currentStagePercent) ?>% complete • Next Action:
        <b><?= e($nextActionLabel !== '' ? $nextActionLabel : '—') ?></b>
      </div>
    </div>
  </div>

  <div style="height:12px"></div>

    <?php if ($isReleased): ?>
    <div style="padding:12px; border:1px solid #86efac; background:#ecfdf5; border-radius:10px;">
      <div style="font-weight:700; margin-bottom:4px;">BU Treasury Released</div>
      <div class="small">This payroll voucher has already been released by BU Treasury and is ready for payment processing.</div>
    </div>
  <?php else: ?>
    <div style="padding:12px; border:1px solid #bfdbfe; background:#eff6ff; border-radius:10px;">
      <div style="font-weight:700; margin-bottom:4px;">Voucher In Workflow</div>
      <div class="small">This payroll voucher is still moving through the approval chain.</div>
    </div>
  <?php endif; ?>

  <div style="height:12px"></div>

  <div class="actions">
    <?php if ($canViewSourceAttendance): ?>
      <button class="btn" type="button" data-open-modal="payrollAttendanceSourceModal">View Attendance &amp; Schedule</button>
      <button class="btn" type="button" data-open-modal="payrollRelatedSourceModal">View Connections</button>
    <?php endif; ?>
    <a class="btn" target="_blank" href="<?= e(Response::url('/payroll/export-pdf')) ?>?id=<?= e((string)$run['id']) ?>">Export PDF</a>
    <a class="btn" href="<?= e(Response::url('/payroll/export')) ?>?id=<?= e((string)$run['id']) ?>">Export CSV</a>
    <a class="btn" href="<?= e(Response::url('/payroll')) ?>">Back</a>
  </div>
</div>

<div class="card" style="margin-bottom:14px;">
  <h2>Invoice &amp; Payment</h2>
  <div class="grid grid-2">
    <div style="padding:12px; border:1px solid #e5e7eb; border-radius:10px; background:#f9fafb;">
      <div style="font-weight:700; margin-bottom:4px;">Agency Invoice</div>
      <?php if ($hasInvoice): ?>
        <div class="small" style="margin-bottom:8px;">Submitted: <?= e((string)$run['invoice_uploaded_at']) ?></div>
        <a class="btn" target="_blank" href="<?= e($invoiceUrl) ?>"><?= e($invoiceName) ?></a>
        <?php if ($canUploadInvoice): ?>
          <form method="post" action="<?= e(Response::url('/payroll/upload-invoice')) ?>" enctype="multipart/form-data" data-confirm="Replace the submitted invoice?">
            <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
            <input type="hidden" name="id" value="<?= e((string)$run['id']) ?>">
            <div style="height:10px"></div>
            <input class="input" type="file" name="invoice_file" accept="application/pdf,.pdf" required>
            <div style="height:10px"></div>
            <button class="btn primary" type="submit">Replace Invoice</button>
          </form>
        <?php endif; ?>
      <?php elseif ($canUploadInvoice): ?>
        <div class="small" style="margin-bottom:10px;">Upload the agency invoice so BU Treasury can review and release payment.</div>
        <form method="post" action="<?= e(Response::url('/payroll/upload-invoice')) ?>" enctype="multipart/form-data" data-confirm="Submit this invoice to BU Treasury?">
          <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
          <input type="hidden" name="id" value="<?= e((string)$run['id']) ?>">
          <input class="input" type="file" name="invoice_file" accept="application/pdf,.pdf" required>
          <div style="height:10px"></div>
          <button class="btn primary" type="submit">Upload Invoice</button>
        </form>
      <?php elseif ($status === 'bu_head_approved'): ?>
        <div class="small">Waiting for agency invoice upload.</div>
      <?php else: ?>
        <div class="small">Available after BU Head approval.</div>
      <?php endif; ?>
    </div>

    <div style="padding:12px; border:1px solid #e5e7eb; border-radius:10px; background:#f9fafb;">
      <div style="font-weight:700; margin-bottom:4px;">Treasury Payment Proof</div>
      <?php if ($hasPaymentProof): ?>
        <div class="small" style="margin-bottom:8px;">Released: <?= e((string)$run['payment_uploaded_at']) ?></div>
        <a class="btn" target="_blank" href="<?= e($paymentProofUrl) ?>"><?= e($paymentProofName) ?></a>
      <?php elseif ($hasInvoice && $status === 'bu_head_approved'): ?>
        <div class="small">Waiting for BU Treasury release and payment proof upload.</div>
      <?php else: ?>
        <div class="small">Available after the agency submits the invoice.</div>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php if ($canViewSourceAttendance): ?>
  <div class="modal-overlay payroll-source-modal" id="payrollAttendanceSourceModal" role="dialog" aria-modal="true" aria-hidden="true" aria-labelledby="payrollAttendanceSourceTitle" data-modal-static="false">
    <div class="modal" tabindex="-1">
      <div class="modal-header">
        <div>
          <h3 class="modal-title" id="payrollAttendanceSourceTitle">Attendance vs Schedule</h3>
          <div class="small" style="margin-top:4px; opacity:.8;">Quick date and time comparison for this voucher.</div>
        </div>
        <button class="modal-close" type="button" data-close-modal aria-label="Close attendance and schedule comparison">&times;</button>
      </div>

      <div class="modal-body">
        <div class="payroll-source-meta">
          <span class="badge"><?= e($run['agency_name'] ?? '-') ?></span>
          <span class="badge"><?= e($run['building_name'] ?? '-') ?></span>
          <span class="badge"><?= e($fmtSourceDate((string)($run['cutoff_start'] ?? ''))) ?> to <?= e($fmtSourceDate((string)($run['cutoff_end'] ?? ''))) ?></span>
          <span class="badge"><?= e((string)count($sourceComparisonRows)) ?> Rows</span>
        </div>

        <?php if (empty($sourceComparisonRows)): ?>
          <div class="payroll-source-empty">
            <div style="font-weight:800; margin-bottom:6px;">No attendance or schedule rows found</div>
            <div class="small">No matching rows were found for this agency, building, and cutoff.</div>
          </div>
        <?php else: ?>
          <div class="table-wrap">
            <table class="table responsive-table">
              <thead>
                <tr>
                  <th>Date</th>
                  <th>Employee</th>
                  <th>Attendance</th>
                  <th>Schedule</th>
                  <th>Sched OT</th>
                  <th>Pay/Day</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($sourceComparisonRows as $row): ?>
                  <tr>
                    <td data-label="Date"><?= e((string)$row['date']) ?></td>
                    <td data-label="Employee">
                      <div class="payroll-compare-employee">
                        <strong><?= e((string)$row['employee']) ?></strong>
                        <span class="small"><?= e((string)$row['employee_no']) ?></span>
                      </div>
                    </td>
                    <td data-label="Attendance" class="payroll-compare-attendance"><?= e((string)$row['attendance']) ?></td>
                    <td data-label="Schedule"><?= e((string)$row['schedule']) ?></td>
                    <td data-label="Sched OT"><?= e((string)$row['scheduled_ot']) ?></td>
                    <td data-label="Pay/Day">
                      <?php $paymentBreakdown = $row['payment_breakdown'] ?? ['has_payment' => false]; ?>
                      <?php if (!empty($paymentBreakdown['has_payment'])): ?>
                        <div class="payroll-payment-breakdown">
                          <div class="payroll-payment-breakdown-row">
                            <span>Payable Time</span>
                            <strong><?= e((string)($paymentBreakdown['payable_time'] ?? '0m')) ?></strong>
                          </div>
                          <div class="payroll-payment-breakdown-row">
                            <span>Base</span>
                            <strong><?= e($fmt($paymentBreakdown['base'] ?? 0)) ?></strong>
                          </div>
                          <div class="payroll-payment-breakdown-row">
                            <span>Holiday</span>
                            <strong><?= e($fmt($paymentBreakdown['holiday'] ?? 0)) ?></strong>
                          </div>
                          <div class="payroll-payment-breakdown-row">
                            <span>OT / ND</span>
                            <strong><?= e($fmt((float)($paymentBreakdown['ot'] ?? 0) + (float)($paymentBreakdown['nd'] ?? 0))) ?></strong>
                          </div>
                          <div class="payroll-payment-breakdown-row">
                            <span>Fee/VAT/Tax</span>
                            <strong><?= e($fmt($paymentBreakdown['fee_tax'] ?? 0)) ?></strong>
                          </div>
                          <div class="payroll-payment-breakdown-row">
                            <span>Adjustments</span>
                            <strong><?= e($fmt($paymentBreakdown['adjustments'] ?? 0)) ?></strong>
                          </div>
                          <div class="payroll-payment-breakdown-row">
                            <span>Gross</span>
                            <strong><?= e($fmt($paymentBreakdown['gross'] ?? 0)) ?></strong>
                          </div>
                        </div>
                      <?php else: ?>
                        <span class="small">-</span>
                      <?php endif; ?>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>

        <div class="actions" style="margin-top:12px;">
          <?php if ($canOpenSourcePages): ?>
            <a class="btn" href="<?= e($attendanceSourceUrl) ?>">Full Attendance</a>
            <a class="btn" href="<?= e($scheduleSourceUrl) ?>">Full Schedule</a>
          <?php endif; ?>
          <button class="btn" type="button" data-close-modal>Close</button>
        </div>
      </div>
    </div>
  </div>

  <div class="modal-overlay payroll-source-modal" id="payrollRelatedSourceModal" role="dialog" aria-modal="true" aria-hidden="true" aria-labelledby="payrollRelatedSourceTitle" data-modal-static="false">
    <div class="modal" tabindex="-1">
      <div class="modal-header">
        <div>
          <h3 class="modal-title" id="payrollRelatedSourceTitle">Connected Payroll Sources</h3>
          <div class="small" style="margin-top:4px; opacity:.8;">Holiday, OT, reliever, and change day-off records connected to this voucher scope.</div>
        </div>
        <button class="modal-close" type="button" data-close-modal aria-label="Close connected payroll sources">&times;</button>
      </div>

      <div class="modal-body">
        <div class="payroll-source-meta">
          <span class="badge"><?= e($run['agency_name'] ?? '-') ?></span>
          <span class="badge"><?= e($run['building_name'] ?? '-') ?></span>
          <span class="badge"><?= e($fmtSourceDate((string)($run['cutoff_start'] ?? ''))) ?> to <?= e($fmtSourceDate((string)($run['cutoff_end'] ?? ''))) ?></span>
          <span class="badge"><?= e((string)$connectedSourceCount) ?> Source Records</span>
        </div>

        <div class="payroll-source-summary">
          <?php
            $connectionCards = [
              'Attendance' => (int)($sourceConnectionCounts['attendance'] ?? count($sourceAttendanceRows)),
              'Schedule' => (int)($sourceConnectionCounts['schedule'] ?? count($sourceScheduleRows)),
              'Holidays' => (int)($sourceConnectionCounts['holidays'] ?? count($sourceHolidays)),
              'OT Requests' => (int)($sourceConnectionCounts['overtime'] ?? count($sourceOvertimeRows)),
              'Relievers' => (int)($sourceConnectionCounts['reliever'] ?? count($sourceRelieverRows)),
              'Day-Off Changes' => (int)($sourceConnectionCounts['dayoff'] ?? count($sourceDayOffRows)),
            ];
          ?>
          <?php foreach ($connectionCards as $label => $count): ?>
            <div class="payroll-source-summary-item">
              <strong><?= e((string)$count) ?></strong>
              <span class="small"><?= e($label) ?></span>
            </div>
          <?php endforeach; ?>
        </div>

        <?php if ($relatedSourceCount <= 0): ?>
          <div class="payroll-source-empty">
            <div style="font-weight:800; margin-bottom:6px;">No related source records found</div>
            <div class="small">Attendance and schedule may still exist, but no holiday, OT, reliever, or change day-off records matched this voucher scope.</div>
          </div>
        <?php endif; ?>

        <div class="payroll-source-section">
          <h4>Holidays</h4>
          <?php if (empty($sourceHolidays)): ?>
            <div class="payroll-source-empty small">No holidays fall inside this cutoff.</div>
          <?php else: ?>
            <div class="table-wrap">
              <table class="table responsive-table">
                <thead>
                  <tr>
                    <th>Date</th>
                    <th>Code</th>
                    <th>Name</th>
                    <th>Type</th>
                    <th>Payroll Use</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($sourceHolidays as $row): ?>
                    <?php
                      $holidayType = trim((string)($row['type'] ?? ''));
                      $holidayUse = $holidayType === 'regular'
                        ? 'Regular holiday pay / OT holiday'
                        : ($holidayType === 'special' ? 'Special holiday pay / OT special holiday' : '-');
                    ?>
                    <tr>
                      <td data-label="Date"><?= e($fmtSourceDate((string)($row['holiday_date'] ?? ''))) ?></td>
                      <td data-label="Code"><?= e($sourceText($row['holiday_code'] ?? '')) ?></td>
                      <td data-label="Name"><?= e($sourceText($row['name'] ?? '')) ?></td>
                      <td data-label="Type"><span class="badge"><?= e($sourceStatusLabel($holidayType)) ?></span></td>
                      <td data-label="Payroll Use"><?= e($holidayUse) ?></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>
        </div>

        <div class="payroll-source-section">
          <h4>Overtime Requests</h4>
          <?php if (empty($sourceOvertimeRows)): ?>
            <div class="payroll-source-empty small">No OT request records matched the voucher employees and cutoff.</div>
          <?php else: ?>
            <div class="table-wrap">
              <table class="table responsive-table">
                <thead>
                  <tr>
                    <th>Date</th>
                    <th>Emp No</th>
                    <th>Employee</th>
                    <th>Time</th>
                    <th>Requested</th>
                    <th>Approved</th>
                    <th>Status</th>
                    <th>Reason</th>
                    <th>Remarks</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($sourceOvertimeRows as $row): ?>
                    <tr>
                      <td data-label="Date"><?= e($fmtSourceDate((string)($row['work_date'] ?? ''))) ?></td>
                      <td data-label="Emp No"><?= e((string)($row['employee_no'] ?? '-')) ?></td>
                      <td data-label="Employee"><?= e($sourceEmployeeName($row)) ?></td>
                      <td data-label="Time"><?= e($sourceTimeRange($row['start_time'] ?? null, $row['end_time'] ?? null)) ?></td>
                      <td data-label="Requested"><?= e($fmtSourceMinutes($row['minutes_ot'] ?? 0)) ?> min</td>
                      <td data-label="Approved"><?= e($fmtSourceMinutes($row['approved_minutes'] ?? 0)) ?> min</td>
                      <td data-label="Status"><span class="badge"><?= e($sourceStatusLabel($row['status'] ?? '')) ?></span></td>
                      <td data-label="Reason"><?= e($sourceText($row['reason'] ?? '')) ?></td>
                      <td data-label="Remarks"><?= e($sourceText($row['remarks'] ?? '')) ?></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>
        </div>

        <div class="payroll-source-section">
          <h4>Reliever Postings</h4>
          <?php if (empty($sourceRelieverRows)): ?>
            <div class="payroll-source-empty small">No reliever posting records matched the voucher employees and cutoff.</div>
          <?php else: ?>
            <div class="table-wrap">
              <table class="table responsive-table">
                <thead>
                  <tr>
                    <th>Duty Date</th>
                    <th>Emp No</th>
                    <th>Employee</th>
                    <th>Reliever Employee</th>
                    <th>Reliever No</th>
                    <th>Status</th>
                    <th>Reason</th>
                    <th>Remarks</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($sourceRelieverRows as $row): ?>
                    <tr>
                      <td data-label="Duty Date"><?= e($fmtSourceDate((string)($row['duty_date'] ?? ''))) ?></td>
                      <td data-label="Emp No"><?= e((string)($row['employee_no'] ?? '-')) ?></td>
                      <td data-label="Employee"><?= e($sourceEmployeeName($row)) ?></td>
                      <td data-label="Reliever Employee"><?= e($sourceText(trim((string)($row['reliever_employee_name'] ?? '')) !== '' ? $row['reliever_employee_name'] : ($row['reliever_name'] ?? ''))) ?></td>
                      <td data-label="Reliever No"><?= e($sourceText(trim((string)($row['reliever_employee_no'] ?? '')) !== '' ? $row['reliever_employee_no'] : ($row['reliever_contact'] ?? ''))) ?></td>
                      <td data-label="Status"><span class="badge"><?= e($sourceStatusLabel($row['status'] ?? '')) ?></span></td>
                      <td data-label="Reason"><?= e($sourceText($row['reason'] ?? '')) ?></td>
                      <td data-label="Remarks"><?= e($sourceText($row['remarks'] ?? '')) ?></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>
        </div>

        <div class="payroll-source-section">
          <h4>Change Day-Off Requests</h4>
          <?php if (empty($sourceDayOffRows)): ?>
            <div class="payroll-source-empty small">No change day-off records matched the voucher employees and cutoff.</div>
          <?php else: ?>
            <div class="table-wrap">
              <table class="table responsive-table">
                <thead>
                  <tr>
                    <th>Current Rest Date</th>
                    <th>New Day Off</th>
                    <th>Emp No</th>
                    <th>Employee</th>
                    <th>Current Rest Days</th>
                    <th>Requested Rest Days</th>
                    <th>Status</th>
                    <th>Reason</th>
                    <th>Remarks</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($sourceDayOffRows as $row): ?>
                    <tr>
                      <td data-label="Current Rest Date"><?= e($fmtSourceDate((string)($row['current_rest_date'] ?? ''))) ?></td>
                      <td data-label="New Day Off"><?= e($fmtSourceDate((string)($row['effective_date'] ?? ''))) ?></td>
                      <td data-label="Emp No"><?= e((string)($row['employee_no'] ?? '-')) ?></td>
                      <td data-label="Employee"><?= e($sourceEmployeeName($row)) ?></td>
                      <td data-label="Current Rest Days"><?= e($sourceText($row['current_rest_days'] ?? '')) ?></td>
                      <td data-label="Requested Rest Days"><?= e($sourceText($row['requested_rest_days'] ?? '')) ?></td>
                      <td data-label="Status"><span class="badge"><?= e($sourceStatusLabel($row['status'] ?? '')) ?></span></td>
                      <td data-label="Reason"><?= e($sourceText($row['reason'] ?? '')) ?></td>
                      <td data-label="Remarks"><?= e($sourceText($row['remarks'] ?? '')) ?></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>
        </div>

        <div class="actions" style="margin-top:12px;">
          <button class="btn" type="button" data-close-modal>Close</button>
        </div>
      </div>
    </div>
  </div>
<?php endif; ?>

<div class="grid grid-2">
  <div class="card">
    <h2>Approval Workflow</h2>

    <div class="small" style="margin-bottom:10px;">
      Current Stage: <b><?= e($workflowLabel) ?></b>
    </div>

    <div style="display:grid; gap:10px;">
      <?php foreach ($workflowTimeline as $index => $step): ?>
        <?php
          $rank = $stageOrder[$step['key']] ?? $index;
          $isDone = !empty($step['done']);
          $isActive = $currentStageRank === $rank;
          $bg = $isDone ? '#ecfdf5' : ($isActive ? '#eff6ff' : '#f9fafb');
          $border = $isDone ? '#86efac' : ($isActive ? '#93c5fd' : '#e5e7eb');
        ?>
        <div style="padding:10px 12px; border:1px solid <?= e($border) ?>; border-radius:10px; background:<?= e($bg) ?>;">
          <div style="font-weight:700;"><?= e($step['label']) ?></div>
          <div class="small">
            <?php if (!empty($step['time'])): ?>
              Completed: <?= e((string)$step['time']) ?>
            <?php elseif ($isActive): ?>
              Current stage
            <?php else: ?>
              Waiting
            <?php endif; ?>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>

  <div class="card">
    <h2>Available Action</h2>

    <?php if ($hasWorkflowAction): ?>
      <div class="small" style="margin-bottom:12px; opacity:.85;">
        Only the correct role at the correct workflow stage can continue this payroll voucher.
      </div>

      <div class="actions">
        <?php if ($canSubmit): ?>
          <form method="post" action="<?= e(Response::url('/payroll/submit')) ?>" data-confirm="Submit payroll voucher to BU Finance?">
            <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
            <input type="hidden" name="id" value="<?= e((string)$run['id']) ?>">
            <button class="btn primary" type="submit">Submit to BU Finance</button>
          </form>
        <?php endif; ?>

        <?php if ($canFinanceApprove): ?>
          <form method="post" action="<?= e(Response::url('/payroll/finance-approve')) ?>" data-confirm="Approve payroll voucher in BU Finance?">
            <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
            <input type="hidden" name="id" value="<?= e((string)$run['id']) ?>">
            <button class="btn primary" type="submit">Approve (BU Finance)</button>
          </form>
        <?php endif; ?>

        <?php if ($canBuHeadApprove): ?>
          <form method="post" action="<?= e(Response::url('/payroll/bu-head-approve')) ?>" data-confirm="Approve payroll voucher as BU Head?">
            <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
            <input type="hidden" name="id" value="<?= e((string)$run['id']) ?>">
            <button class="btn primary" type="submit">Approve (BU Head)</button>
          </form>
        <?php endif; ?>

        <?php if ($canTreasuryRelease): ?>
          <form method="post" action="<?= e(Response::url('/payroll/treasury-release')) ?>" enctype="multipart/form-data" data-confirm="Upload payment proof and release payroll as BU Treasury?">
            <input type="hidden" name="_csrf" value="<?= e(CSRF::token()) ?>">
            <input type="hidden" name="id" value="<?= e((string)$run['id']) ?>">
            <input type="file" name="payment_file" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx" required>
            <button class="btn danger" type="submit">Upload Payment &amp; Release</button>
          </form>
        <?php endif; ?>
      </div>
    <?php else: ?>
      <div style="padding:12px; border:1px solid #e5e7eb; background:#f9fafb; border-radius:10px;">
        <div style="font-weight:700; margin-bottom:4px;">No Available Action</div>
        <div class="small" style="opacity:.85;">
          No workflow action is available for your role at this stage.
        </div>
      </div>
    <?php endif; ?>

    <div style="height:12px"></div>

    <div class="small" style="opacity:.85;">
      Workflow order: Draft → Agency Submission → BU Finance Approval → BU Head Approval → BU Treasury Release
    </div>
  </div>
</div>

<div style="height:14px"></div>

<div class="card">
  <h2>Agency Payroll Summary</h2>

  <div class="grid" style="grid-template-columns:repeat(auto-fit,minmax(180px,1fr)); gap:12px;">
    <div>
      <div class="small">Employees</div>
      <div style="font-size:22px; font-weight:700"><?= e((string)$employeeCount) ?></div>
    </div>

    <div>
      <div class="small">Total Amount</div>
      <div style="font-size:22px; font-weight:800"><?= e($fmt($totalAmount)) ?></div>
    </div>

    <div>
      <div class="small">Total Gross</div>
      <div style="font-size:22px; font-weight:800"><?= e($fmt($totalGross)) ?></div>
    </div>

    <div>
      <div class="small">Total Hours</div>
      <div style="font-size:22px; font-weight:700"><?= e($fmt($totalHours)) ?></div>
    </div>
  </div>

  <div style="height:12px"></div>

  <div class="table-wrap">
    <table class="table responsive-table">
      <thead>
        <tr>
          <th style="min-width:190px;">Component</th>
          <th style="width:180px;">Amount</th>
          <th style="min-width:220px;">Notes</th>
        </tr>
      </thead>
      <tbody>
        <tr>
          <td data-label="Component">Regular Pay</td>
          <td data-label="Amount"><b><?= e($fmt($summary['regular_pay'] ?? 0)) ?></b></td>
          <td data-label="Notes" class="small">Full-month salary less scheduled absences; partial periods use regular hours</td>
        </tr>
        <tr>
          <td data-label="Component">OT Pay</td>
          <td data-label="Amount"><b><?= e($fmt($summary['regular_ot_pay'] ?? 0)) ?></b></td>
          <td data-label="Notes" class="small">Regular OT minutes: <?= e((string)$totalOT) ?> min total</td>
        </tr>
        <tr>
          <td data-label="Component">Holiday</td>
          <td data-label="Amount"><b><?= e($fmt($summary['regular_holiday_pay'] ?? 0)) ?></b></td>
          <td data-label="Notes" class="small">Regular holiday base computation</td>
        </tr>
        <tr>
          <td data-label="Component">OT Holiday</td>
          <td data-label="Amount"><b><?= e($fmt($summary['regular_holiday_ot_pay'] ?? 0)) ?></b></td>
          <td data-label="Notes" class="small">Holiday OT computation</td>
        </tr>
        <tr>
          <td data-label="Component">Special Holiday</td>
          <td data-label="Amount"><b><?= e($fmt($summary['special_holiday_pay'] ?? 0)) ?></b></td>
          <td data-label="Notes" class="small">Special holiday base computation</td>
        </tr>
        <tr>
          <td data-label="Component">OT Special Holiday</td>
          <td data-label="Amount"><b><?= e($fmt($summary['special_holiday_ot_pay'] ?? 0)) ?></b></td>
          <td data-label="Notes" class="small">Special holiday OT computation</td>
        </tr>
        <tr>
          <td data-label="Component">Sunday</td>
          <td data-label="Amount"><b><?= e($fmt($summary['sunday_pay'] ?? 0)) ?></b></td>
          <td data-label="Notes" class="small">Rest day / Sunday base computation</td>
        </tr>
        <tr>
          <td data-label="Component">OT Sunday</td>
          <td data-label="Amount"><b><?= e($fmt($summary['sunday_ot_pay'] ?? 0)) ?></b></td>
          <td data-label="Notes" class="small">Rest day / Sunday OT computation</td>
        </tr>
        <tr>
          <td data-label="Component">OT Night Differential</td>
          <td data-label="Amount"><b><?= e($fmt($summary['night_diff_pay'] ?? 0)) ?></b></td>
          <td data-label="Notes" class="small">ND minutes: <?= e((string)$totalND) ?> min</td>
        </tr>
        <tr>
          <td data-label="Component">Subtotal</td>
          <td data-label="Amount"><b><?= e($fmt($summary['subtotal_pay'] ?? 0)) ?></b></td>
          <td data-label="Notes" class="small">Sum of all payroll components before fee and adjustments</td>
        </tr>
        <tr>
          <td data-label="Component">Agency Fee</td>
          <td data-label="Amount"><b><?= e($fmt($summary['admin_fee'] ?? 0)) ?></b></td>
          <td data-label="Notes" class="small">Subtotal multiplied by agency rate</td>
        </tr>
        <tr>
          <td data-label="Component">VAT</td>
          <td data-label="Amount"><b><?= e($fmt($summary['vat_amount'] ?? 0)) ?></b></td>
          <td data-label="Notes" class="small">Agency fee multiplied by VAT rate</td>
        </tr>
        <tr>
          <td data-label="Component">Withholding Tax</td>
          <td data-label="Amount"><b><?= e($fmt($summary['withholding_tax'] ?? 0)) ?></b></td>
          <td data-label="Notes" class="small">Agency fee multiplied by withholding tax rate</td>
        </tr>
        <tr>
          <td data-label="Component">Total Amount</td>
          <td data-label="Amount"><b><?= e($fmt($summary['total_amount'] ?? 0)) ?></b></td>
          <td data-label="Notes" class="small">Subtotal + agency fee + VAT - withholding tax</td>
        </tr>
        <tr>
          <td data-label="Component">Adjustments</td>
          <td data-label="Amount"><b><?= e($fmt($summary['adjustments'] ?? 0)) ?></b></td>
          <td data-label="Notes" class="small">Late and undertime deductions / manual adjustments</td>
        </tr>
      </tbody>
      <tfoot>
        <tr>
          <th style="text-align:right">Grand Total</th>
          <th><?= e($fmt($summary['gross'] ?? 0)) ?></th>
          <th></th>
        </tr>
      </tfoot>
    </table>
  </div>

  <div class="small" style="margin-top:10px; opacity:.85">
    Quick stats: Days <?= e((string)$totalDays) ?> • Late <?= e((string)$totalLate) ?> min • Undertime <?= e((string)$totalUT) ?> min
  </div>
</div>

<div style="height:14px"></div>

<div class="card">
  <div style="display:flex; justify-content:space-between; gap:12px; align-items:flex-start; flex-wrap:wrap; margin-bottom:12px;">
    <div>
      <h2 style="margin-bottom:6px;">Payroll Items</h2>
      <div class="small" style="opacity:.85">Employee payroll rows for this voucher.</div>
    </div>

    <div class="small" style="opacity:.8;">
      Employees: <?= e((string)$employeeCount) ?> • OT <?= e((string)$totalOT) ?> min • ND <?= e((string)$totalND) ?> min
    </div>
  </div>

  <?php if (empty($items)): ?>
    <div style="padding:20px; text-align:center; border:1px dashed #d1d5db; border-radius:12px; background:#f9fafb;">
      <div style="font-weight:700; margin-bottom:6px;">No payroll items found.</div>
      <div class="small" style="opacity:.85;">This voucher currently has no employee payroll rows.</div>
    </div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="table responsive-table">
        <thead>
          <tr>
            <th style="min-width:110px;">Emp No</th>
            <th style="min-width:180px;">Name</th>
            <th style="min-width:120px;">Attendance Days</th>
            <th style="width:70px;">Days</th>
            <th style="width:80px;">Hours</th>
            <th style="width:70px;">Late</th>
            <th style="width:70px;">UT</th>
            <th style="width:70px;">OT</th>
            <th style="width:70px;">ND</th>
            <th style="width:110px;">Regular</th>
            <th style="width:110px;">OT</th>
            <th style="width:110px;">Holiday</th>
            <th style="width:110px;">OT Holiday</th>
            <th style="width:120px;">Special Holiday</th>
            <th style="width:130px;">OT Special Holiday</th>
            <th style="width:100px;">Sunday</th>
            <th style="width:110px;">OT Sunday</th>
            <th style="width:100px;">OT ND</th>
            <th style="width:110px;">Subtotal</th>
            <th style="width:100px;">Agency Fee</th>
            <th style="width:90px;">VAT</th>
            <th style="width:120px;">Withholding</th>
            <th style="width:120px;">Total Amount</th>
            <th style="width:90px;">Adj</th>
            <th style="width:120px;">Gross</th>
          </tr>
        </thead>

        <tbody>
          <?php
            $totSubtotal = 0.0;
            $totAdminFee = 0.0;
            $totAmount = 0.0;
            $totGross = 0.0;
          ?>
          <?php foreach ($items as $it): ?>
            <?php
            $totSubtotal += (float)($it['subtotal_pay'] ?? 0);
            $totAdminFee += (float)($it['admin_fee'] ?? 0);
            $totVat = ($totVat ?? 0) + (float)($it['vat_amount'] ?? 0);
            $totWithholding = ($totWithholding ?? 0) + (float)($it['withholding_tax'] ?? 0);
            $totAmount += (float)($it['total_amount'] ?? 0);
            $totGross += (float)($it['gross_pay'] ?? 0);
            $calculationData = $decodePayrollCalculation($it);
            $positionCalculations = is_array($calculationData['positions'] ?? null)
              ? $calculationData['positions']
              : [];
            $finalComponents = is_array($calculationData['final_components'] ?? null)
              ? $calculationData['final_components']
              : [];
            $singlePositionCalculation = count($positionCalculations) === 1
              ? $positionCalculations[0]
              : null;
            $displayPosition = trim((string)($it['position_name'] ?? ''));
            if ($displayPosition === '') {
              $displayPosition = trim((string)($it['position'] ?? ''));
            }
            ?>
            <tr>
              <td data-label="Emp No"><?= e($it['employee_no'] ?? '') ?></td>
              <td data-label="Name">
                <div><?= e(($it['last_name'] ?? '') . ', ' . ($it['first_name'] ?? '')) ?></div>
                <?php if ($displayPosition !== ''): ?>
                  <div class="small" style="margin-top:3px; opacity:.8;"><?= e($displayPosition) ?></div>
                <?php endif; ?>

                <?php if ($positionCalculations !== []): ?>
                  <details class="payroll-computation">
                    <summary>View position computation</summary>
                    <div class="payroll-computation-panel">
                      <?php foreach ($positionCalculations as $positionCalculation): ?>
                        <?php
                          $positionLabel = trim((string)($positionCalculation['position_name'] ?? ''));
                          $monthlySalary = (float)($positionCalculation['monthly_salary'] ?? 0);
                          $annualWorkingDays = (int)($positionCalculation['annual_working_days'] ?? 0);
                          $dailyRate = (float)($positionCalculation['daily_rate'] ?? 0);
                          $hourlyRate = (float)($positionCalculation['hourly_rate'] ?? 0);
                          $regularHoursPerDay = (float)($positionCalculation['regular_hours_per_day'] ?? 0);
                        ?>
                        <div class="payroll-computation-position">
                          <strong><?= e($positionLabel !== '' ? $positionLabel : 'Position rate') ?></strong>
                          <?php if ($monthlySalary > 0 && $annualWorkingDays > 0): ?>
                            <div>Daily: <?= e($fmt($monthlySalary)) ?> &times; 12 &divide; <?= e((string)$annualWorkingDays) ?> = <strong><?= e($fmt($dailyRate)) ?></strong></div>
                          <?php endif; ?>
                          <?php if ($dailyRate > 0 && $regularHoursPerDay > 0): ?>
                            <div>Hourly: <?= e($fmt($dailyRate)) ?> &divide; <?= e(rtrim(rtrim(number_format($regularHoursPerDay, 2, '.', ''), '0'), '.')) ?> = <strong><?= e($fmtRate($hourlyRate)) ?></strong></div>
                          <?php endif; ?>
                        </div>
                      <?php endforeach; ?>

                      <?php if ($finalComponents !== []): ?>
                        <?php foreach ($payrollComponentLabels as $componentKey => $componentLabel): ?>
                          <?php
                            $component = is_array($finalComponents[$componentKey] ?? null)
                              ? $finalComponents[$componentKey]
                              : [];
                            $componentMinutes = (int)($component['minutes'] ?? 0);
                            $componentPay = (float)($component['pay'] ?? 0);
                            if ($componentMinutes <= 0 && abs($componentPay) < 0.005) {
                              continue;
                            }
                            $basisComponent = is_array($singlePositionCalculation['components'][$componentKey] ?? null)
                              ? $singlePositionCalculation['components'][$componentKey]
                              : [];
                            $componentMultiplier = (float)($basisComponent['multiplier'] ?? 0);
                          ?>
                          <div class="payroll-computation-formula">
                            <span>
                              <?= e($componentLabel) ?>:
                              <?php if ($componentKey === 'regular' && !empty($singlePositionCalculation['uses_monthly_salary_basis'])): ?>
                                Monthly <?= e($fmt($singlePositionCalculation['monthly_salary'] ?? 0)) ?> less <?= e((string)($singlePositionCalculation['absent_days'] ?? 0)) ?> absence day(s)
                              <?php elseif ($componentKey === 'regular' && !empty($singlePositionCalculation['uses_semimonthly_day_factor'])): ?>
                                <?= e(rtrim(rtrim(number_format((float)($singlePositionCalculation['semimonthly_day_factor'] ?? 0), 2, '.', ''), '0'), '.')) ?> days &times; <?= e($fmt($singlePositionCalculation['daily_rate'] ?? 0)) ?> &times; <?= e($fmtRate($componentMultiplier)) ?>
                              <?php elseif ($singlePositionCalculation !== null && $componentKey !== 'night_diff'): ?>
                                <?= e($fmtHours($componentMinutes)) ?> hrs &times; <?= e($fmtRate($singlePositionCalculation['hourly_rate'] ?? 0)) ?> &times; <?= e($fmtRate($componentMultiplier)) ?>
                              <?php else: ?>
                                <?= e($fmtHours($componentMinutes)) ?> hrs
                              <?php endif; ?>
                            </span>
                            <strong><?= e($fmt($componentPay)) ?></strong>
                          </div>
                        <?php endforeach; ?>
                      <?php endif; ?>

                      <div class="payroll-computation-formula"><span>Payroll subtotal</span><strong><?= e($fmt($it['subtotal_pay'] ?? 0)) ?></strong></div>
                      <div class="payroll-computation-formula"><span>Agency fee</span><strong><?= e($fmt($it['admin_fee'] ?? 0)) ?></strong></div>
                      <div class="payroll-computation-formula"><span>VAT less withholding</span><strong><?= e($fmt((float)($it['vat_amount'] ?? 0) - (float)($it['withholding_tax'] ?? 0))) ?></strong></div>
                      <div class="payroll-computation-formula"><span>Adjustments</span><strong><?= e($fmt($it['adjustments'] ?? 0)) ?></strong></div>
                      <div class="payroll-computation-formula"><span>Gross pay</span><strong><?= e($fmt($it['gross_pay'] ?? 0)) ?></strong></div>
                    </div>
                  </details>
                <?php endif; ?>
              </td>
              <td data-label="Attendance Days" class="small"><?= e((string)($it['attendance_times'] ?? '-')) ?></td>
              <td data-label="Days"><?= e((string)($it['days_present'] ?? '0')) ?></td>
              <td data-label="Hours"><?= e($fmt($it['hours_worked'] ?? 0)) ?></td>
              <td data-label="Late"><?= e((string)($it['late_minutes'] ?? '0')) ?></td>
              <td data-label="UT"><?= e((string)($it['ut_minutes'] ?? '0')) ?></td>
              <td data-label="OT"><?= e((string)($it['ot_minutes'] ?? '0')) ?></td>
              <td data-label="ND"><?= e((string)($it['nd_minutes'] ?? '0')) ?></td>

              <td data-label="Regular"><?= e($fmt($it['regular_pay'] ?? 0)) ?></td>
              <td data-label="OT"><?= e($fmt($it['regular_ot_pay'] ?? 0)) ?></td>
              <td data-label="Holiday"><?= e($fmt($it['regular_holiday_pay'] ?? 0)) ?></td>
              <td data-label="OT Holiday"><?= e($fmt($it['regular_holiday_ot_pay'] ?? 0)) ?></td>
              <td data-label="Special Holiday"><?= e($fmt($it['special_holiday_pay'] ?? 0)) ?></td>
              <td data-label="OT Special Holiday"><?= e($fmt($it['special_holiday_ot_pay'] ?? 0)) ?></td>
              <td data-label="Sunday"><?= e($fmt($it['sunday_pay'] ?? 0)) ?></td>
              <td data-label="OT Sunday"><?= e($fmt($it['sunday_ot_pay'] ?? 0)) ?></td>
              <td data-label="OT ND"><?= e($fmt($it['night_diff_pay'] ?? 0)) ?></td>
              <td data-label="Subtotal"><?= e($fmt($it['subtotal_pay'] ?? 0)) ?></td>
              <td data-label="Agency Fee"><?= e($fmt($it['admin_fee'] ?? 0)) ?></td>
              <td data-label="VAT"><?= e($fmt($it['vat_amount'] ?? 0)) ?></td>
              <td data-label="Withholding"><?= e($fmt($it['withholding_tax'] ?? 0)) ?></td>
              <td data-label="Total Amount"><?= e($fmt($it['total_amount'] ?? 0)) ?></td>
              <td data-label="Adj"><?= e($fmt($it['adjustments'] ?? 0)) ?></td>
              <td data-label="Gross"><b><?= e($fmt($it['gross_pay'] ?? 0)) ?></b></td>
            </tr>
          <?php endforeach; ?>
        </tbody>

        <tfoot>
          <tr>
            <th colspan="18" style="text-align:right">Totals</th>
            <th><?= e($fmt($totSubtotal)) ?></th>
            <th><?= e($fmt($totAdminFee)) ?></th>
            <th><?= e($fmt($totVat ?? 0)) ?></th>
            <th><?= e($fmt($totWithholding ?? 0)) ?></th>
            <th><?= e($fmt($totAmount)) ?></th>
            <th></th>
            <th><?= e($fmt($totGross)) ?></th>
            <th></th>
          </tr>
        </tfoot>
      </table>
    </div>
  <?php endif; ?>
</div>
